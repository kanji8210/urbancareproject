(function () {
	'use strict';

	var root = document.querySelector('[data-ucp-studio]');
	if (!root) {
		return;
	}

	var config = window.ucpPostStudio || {
		homeHeroIds: [],
		usageMap: {},
		studySites: [],
		studioTypes: {}
	};

	var initialType = root.getAttribute('data-initial-type') || 'field_story';
	var editingId = parseInt(root.getAttribute('data-editing-id') || '0', 10);
	var homeHeroSet = new Set((config.homeHeroIds || []).map(function (id) { return Number(id); }));
	var usageMap = config.usageMap || {};

	// 1. Quick-Jump Selector to open any existing post.
	var quickJump = root.querySelector('[data-ucp-quick-jump]');
	if (quickJump) {
		quickJump.addEventListener('change', function () {
			if (quickJump.value) {
				window.location.href = quickJump.value;
			}
		});
	}

	// 2. Dynamic Post-Type Switcher (Vanilla JS, preserves all shared fields).
	var radios = Array.prototype.slice.call(root.querySelectorAll('[data-ucp-type-radio]'));
	var cards = Array.prototype.slice.call(root.querySelectorAll('[data-ucp-type-card]'));
	var conditionalNodes = Array.prototype.slice.call(root.querySelectorAll('[data-studio-types]'));
	var titleLabel = root.querySelector('[data-ucp-title-label]');
	var titleInput = root.querySelector('[data-ucp-title-input]');
	var siteHeading = root.querySelector('[data-ucp-site-heading]');
	var siteLabel = root.querySelector('[data-ucp-site-label]');
	var reclassifyBanner = root.querySelector('[data-ucp-reclassify-banner]');
	var reclassifyText = root.querySelector('[data-ucp-reclassify-text]');
	var submitBtn = root.querySelector('[data-ucp-submit-btn]');

	function getSelectedType() {
		for (var i = 0; i < radios.length; i++) {
			if (radios[i].checked) {
				return radios[i].value;
			}
		}
		return initialType;
	}

	function applyStudioType(activeType) {
		cards.forEach(function (card) {
			var cardType = card.getAttribute('data-ucp-type-card');
			card.classList.toggle('is-selected', cardType === activeType);
		});

		conditionalNodes.forEach(function (node) {
			var allowed = (node.getAttribute('data-studio-types') || '')
				.split(',')
				.map(function (s) { return s.trim(); })
				.filter(Boolean);
			node.hidden = allowed.indexOf(activeType) === -1;
		});

		if (titleLabel && radios.length > 0) {
			if (activeType === 'publication') {
				titleLabel.innerHTML = 'Full Bibliographic Citation / Publication Title <span class="ucp-required">*</span>';
				if (titleInput) {
					titleInput.placeholder = 'e.g. Bon, B. et al. (2025). Urbanization and environmental health in Kitengela...';
				}
			} else {
				titleLabel.innerHTML = 'Post Title <span class="ucp-required">*</span>';
				if (titleInput) {
					titleInput.placeholder = 'Enter the complete post title...';
				}
			}
		}

		if (siteHeading && siteLabel) {
			if (activeType === 'citizen_science') {
				siteHeading.textContent = 'Linked Study Site / School Marker & Geolocation';
				siteLabel.textContent = 'Linked Study Site / School Marker';
			} else if (activeType === 'field_story') {
				siteHeading.textContent = 'Study Site & Geolocation';
				siteLabel.textContent = 'Study Site Selector';
			} else {
				siteHeading.textContent = 'Study Site & Primary Location';
				siteLabel.textContent = 'Study Site Selector';
			}
		}

		if (editingId > 0 && reclassifyBanner && reclassifyText) {
			if (activeType !== initialType) {
				var oldLabel = (config.studioTypes[initialType] && config.studioTypes[initialType].label) || initialType;
				var newLabel = (config.studioTypes[activeType] && config.studioTypes[activeType].label) || activeType;
				reclassifyText.textContent = ' Saving will safely reclassify Post #' + editingId + ' from "' + oldLabel + '" to "' + newLabel + '" while keeping its ID, slug, title, narrative, gallery, and Featured Grid placement.';
				reclassifyBanner.hidden = false;
				if (submitBtn) {
					submitBtn.textContent = 'Reclassify & Save Post';
				}
			} else {
				reclassifyBanner.hidden = true;
				if (submitBtn) {
					submitBtn.textContent = 'Save & Revalidate Post';
				}
			}
		}

		updateActivityPhotoGuidance();
	}

	radios.forEach(function (radio) {
		radio.addEventListener('change', function () {
			applyStudioType(getSelectedType());
		});
	});

	// 3. Deduplication Badge Helper.
	function createDedupBadgeHTML(attachmentId) {
		var id = Number(attachmentId);
		var info = usageMap[id] || usageMap[String(id)];
		if (homeHeroSet.has(id) || (info && info.home_hero)) {
			return '<span class="ucp-dedup-badge ucp-dedup-badge--danger" title="This image is already used on the Home Hero Slideshow.">&#9888; Home Hero Slideshow</span>';
		}
		if (info && Array.isArray(info.others) && info.others.length > 0) {
			var count = info.others.length;
			var title = info.others.join(', ').replace(/"/g, '&quot;');
			return '<span class="ucp-dedup-badge ucp-dedup-badge--warn" title="' + title + '">Used in ' + count + ' other post' + (count === 1 ? '' : 's') + '</span>';
		}
		return '<span class="ucp-dedup-badge ucp-dedup-badge--ok">&#10003; Unique</span>';
	}

	function isImageDuplicated(attachmentId) {
		var id = Number(attachmentId);
		var info = usageMap[id] || usageMap[String(id)];
		return homeHeroSet.has(id) || Boolean(info && (info.home_hero || (Array.isArray(info.others) && info.others.length > 0)));
	}

	// 4. Direct Page Gallery Picker + Reorder + Deduplication + Activity >= 2 Unique Prompt.
	var galleryWrap = root.querySelector('[data-ucp-studio-gallery]');
	var galleryList = galleryWrap ? galleryWrap.querySelector('[data-ucp-studio-gallery-list]') : null;
	var galleryInput = galleryWrap ? galleryWrap.querySelector('[data-ucp-studio-gallery-ids]') : null;
	var galleryAddBtn = galleryWrap ? galleryWrap.querySelector('[data-ucp-studio-gallery-add]') : null;
	var photoPrompt = root.querySelector('[data-ucp-activity-photo-prompt]');
	var photoStatus = root.querySelector('[data-ucp-activity-photo-status]');

	function updateActivityPhotoGuidance() {
		if (!photoPrompt || !photoStatus || !galleryList) {
			return;
		}
		var items = Array.prototype.slice.call(galleryList.querySelectorAll('[data-ucp-gallery-item]'));
		var uniqueCount = 0;
		var heroDupCount = 0;
		items.forEach(function (item) {
			var id = Number(item.getAttribute('data-id'));
			if (homeHeroSet.has(id)) {
				heroDupCount++;
			}
			if (!isImageDuplicated(id)) {
				uniqueCount++;
			}
		});

		photoPrompt.classList.remove('is-warning', 'is-ok');
		if (uniqueCount >= 2 && heroDupCount === 0) {
			photoPrompt.classList.add('is-ok');
			photoStatus.textContent = '✓ Gallery ready: ' + uniqueCount + ' non-duplicated photos selected (meets the ≥ 2 unique photos recommendation for Project Activities).';
		} else {
			photoPrompt.classList.add('is-warning');
			var msg = 'Recommendation for Project Activities: select at least 2 non-duplicated photos (currently ' + uniqueCount + ' unique';
			if (heroDupCount > 0) {
				msg += ', ' + heroDupCount + ' duplicated from Home Hero Slideshow';
			}
			msg += ').';
			photoStatus.textContent = msg;
		}
	}

	function syncGalleryIds() {
		if (!galleryList || !galleryInput) {
			return;
		}
		var ids = Array.prototype.slice.call(galleryList.querySelectorAll('[data-ucp-gallery-item]'))
			.map(function (el) { return el.getAttribute('data-id'); })
			.filter(Boolean);
		galleryInput.value = ids.join(',');
		updateActivityPhotoGuidance();
	}

	if (galleryAddBtn && galleryList) {
		galleryAddBtn.addEventListener('click', function () {
			if (!window.wp || !window.wp.media) {
				return;
			}
			var frame = window.wp.media({
				title: 'Choose Direct Page Gallery Images',
				button: { text: 'Add to Gallery' },
				library: { type: 'image' },
				multiple: true
			});
			frame.on('select', function () {
				var selection = frame.state().get('selection').toJSON();
				selection.forEach(function (att) {
					if (galleryList.querySelector('[data-id="' + att.id + '"]')) {
						return;
					}
					var thumb = (att.sizes && att.sizes.medium ? att.sizes.medium.url : att.url);
					var item = document.createElement('div');
					item.className = 'ucp-studio-gallery__item' + (homeHeroSet.has(Number(att.id)) ? ' is-hero-dup' : '');
					item.setAttribute('data-ucp-gallery-item', '');
					item.setAttribute('data-id', String(att.id));
					item.innerHTML =
						'<img src="' + thumb + '" alt="" />' +
						'<div class="ucp-studio-gallery__badges">' + createDedupBadgeHTML(att.id) + '</div>' +
						'<div class="ucp-studio-gallery__controls">' +
							'<button type="button" class="button-link" data-ucp-gal-up>Earlier</button>' +
							'<button type="button" class="button-link" data-ucp-gal-down>Later</button>' +
							'<button type="button" class="button-link-delete" data-ucp-gal-remove>Remove</button>' +
						'</div>';
					galleryList.appendChild(item);
				});
				syncGalleryIds();
			});
			frame.open();
		});

		galleryList.addEventListener('click', function (e) {
			var target = e.target;
			var item = target.closest('[data-ucp-gallery-item]');
			if (!item) {
				return;
			}
			if (target.hasAttribute('data-ucp-gal-remove')) {
				item.remove();
				syncGalleryIds();
			} else if (target.hasAttribute('data-ucp-gal-up') && item.previousElementSibling) {
				galleryList.insertBefore(item, item.previousElementSibling);
				syncGalleryIds();
			} else if (target.hasAttribute('data-ucp-gal-down') && item.nextElementSibling) {
				galleryList.insertBefore(item.nextElementSibling, item);
				syncGalleryIds();
			}
		});
	}

	// 5. Lead / Featured Image Picker.
	var leadWrap = root.querySelector('[data-ucp-lead-image]');
	if (leadWrap) {
		var leadInput = leadWrap.querySelector('[data-ucp-lead-id]');
		var leadPreview = leadWrap.querySelector('[data-ucp-lead-preview]');
		var leadBadge = leadWrap.querySelector('[data-ucp-lead-badge]');
		var leadSelectBtn = leadWrap.querySelector('[data-ucp-lead-select]');
		var leadRemoveBtn = leadWrap.querySelector('[data-ucp-lead-remove]');

		leadSelectBtn.addEventListener('click', function () {
			if (!window.wp || !window.wp.media) {
				return;
			}
			var frame = window.wp.media({
				title: 'Choose Lead / Featured Image',
				button: { text: 'Use Image' },
				library: { type: 'image' },
				multiple: false
			});
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				var src = att.sizes && att.sizes.medium ? att.sizes.medium.url : att.url;
				leadInput.value = String(att.id);
				leadPreview.innerHTML = '<img src="' + src + '" alt="" />';
				leadBadge.innerHTML = createDedupBadgeHTML(att.id);
				leadRemoveBtn.hidden = false;
			});
			frame.open();
		});

		leadRemoveBtn.addEventListener('click', function () {
			leadInput.value = '0';
			leadPreview.innerHTML = '';
			leadBadge.innerHTML = '';
			leadRemoveBtn.hidden = true;
		});
	}

	// 6. Field Audio File Picker (.mp3 / .wav).
	var audioWrap = root.querySelector('[data-ucp-audio-picker]');
	if (audioWrap) {
		var audioInput = audioWrap.querySelector('[data-ucp-audio-id]');
		var audioPreview = audioWrap.querySelector('[data-ucp-audio-preview]');
		var audioSelectBtn = audioWrap.querySelector('[data-ucp-audio-select]');
		var audioRemoveBtn = audioWrap.querySelector('[data-ucp-audio-remove]');

		audioSelectBtn.addEventListener('click', function () {
			if (!window.wp || !window.wp.media) {
				return;
			}
			var frame = window.wp.media({
				title: 'Choose Field Audio Recording (.mp3 / .wav)',
				button: { text: 'Use Audio File' },
				library: { type: 'audio' },
				multiple: false
			});
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				audioInput.value = String(att.id);
				audioPreview.innerHTML = '';
				var chip = document.createElement('div');
				chip.className = 'ucp-file-chip';
				chip.textContent = att.filename || att.title || 'Audio file #' + att.id;
				var player = document.createElement('audio');
				player.controls = true;
				player.preload = 'metadata';
				player.src = att.url;
				player.style.width = '100%';
				player.style.marginTop = '6px';
				audioPreview.appendChild(chip);
				audioPreview.appendChild(player);
				audioRemoveBtn.hidden = false;
			});
			frame.open();
		});

		audioRemoveBtn.addEventListener('click', function () {
			audioInput.value = '0';
			audioPreview.innerHTML = '';
			audioRemoveBtn.hidden = true;
		});
	}

	// 7. Publication PDF Upload Picker.
	var pdfWrap = root.querySelector('[data-ucp-pdf-picker]');
	if (pdfWrap) {
		var pdfInput = pdfWrap.querySelector('[data-ucp-pdf-id]');
		var pdfPreview = pdfWrap.querySelector('[data-ucp-pdf-preview]');
		var pdfSelectBtn = pdfWrap.querySelector('[data-ucp-pdf-select]');
		var pdfRemoveBtn = pdfWrap.querySelector('[data-ucp-pdf-remove]');

		pdfSelectBtn.addEventListener('click', function () {
			if (!window.wp || !window.wp.media) {
				return;
			}
			var frame = window.wp.media({
				title: 'Choose Publication PDF',
				button: { text: 'Attach PDF' },
				library: { type: 'application/pdf' },
				multiple: false
			});
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				pdfInput.value = String(att.id);
				pdfPreview.innerHTML = '';
				var link = document.createElement('a');
				link.href = att.url;
				link.target = '_blank';
				link.className = 'ucp-file-chip';
				link.textContent = '📄 ' + (att.filename || att.title || 'Document #' + att.id) + ' ↗';
				pdfPreview.appendChild(link);
				pdfRemoveBtn.hidden = false;
			});
			frame.open();
		});

		pdfRemoveBtn.addEventListener('click', function () {
			pdfInput.value = '0';
			pdfPreview.innerHTML = '';
			pdfRemoveBtn.hidden = true;
		});
	}

	// 8. Study Site Selection -> Auto-fill Location & Coordinates if blank or synced.
	var siteSelect = root.querySelector('[data-ucp-study-site-select]');
	var locationInput = root.querySelector('[data-ucp-location-input]');
	var latInput = root.querySelector('[data-ucp-lat-input]');
	var lngInput = root.querySelector('[data-ucp-lng-input]');

	if (siteSelect) {
		siteSelect.addEventListener('change', function () {
			var opt = siteSelect.options[siteSelect.selectedIndex];
			if (!opt || !opt.value || opt.value === '0') {
				return;
			}
			var siteLoc = opt.getAttribute('data-location') || '';
			var siteLat = opt.getAttribute('data-lat') || '';
			var siteLng = opt.getAttribute('data-lng') || '';

			if (locationInput && siteLoc) {
				locationInput.value = siteLoc;
			}
			if (latInput && siteLat && (!latInput.value || latInput.dataset.autoFilled === '1')) {
				latInput.value = siteLat;
				latInput.dataset.autoFilled = '1';
			}
			if (lngInput && siteLng && (!lngInput.value || lngInput.dataset.autoFilled === '1')) {
				lngInput.value = siteLng;
				lngInput.dataset.autoFilled = '1';
			}
		});
	}

	if (latInput) {
		latInput.addEventListener('input', function () { delete latInput.dataset.autoFilled; });
	}
	if (lngInput) {
		lngInput.addEventListener('input', function () { delete lngInput.dataset.autoFilled; });
	}

	// 9. Filter Team Members Checklist (Publication Authors).
	var teamFilter = root.querySelector('[data-ucp-team-filter]');
	var teamList = root.querySelector('[data-ucp-team-list]');
	if (teamFilter && teamList) {
		teamFilter.addEventListener('input', function () {
			var q = teamFilter.value.toLowerCase().trim();
			Array.prototype.slice.call(teamList.querySelectorAll('.ucp-check-row')).forEach(function (row) {
				var txt = row.getAttribute('data-search-text') || '';
				row.style.display = (!q || txt.indexOf(q) !== -1) ? 'flex' : 'none';
			});
		});
	}

	// 10. Partner Logo Picker.
	var logoWrap = root.querySelector('[data-ucp-partner-logo]');
	if (logoWrap) {
		var logoInput = logoWrap.querySelector('[data-ucp-logo-id]');
		var logoPreview = logoWrap.querySelector('[data-ucp-logo-preview]');
		var logoSelectBtn = logoWrap.querySelector('[data-ucp-logo-select]');
		var logoRemoveBtn = logoWrap.querySelector('[data-ucp-logo-remove]');

		logoSelectBtn.addEventListener('click', function () {
			if (!window.wp || !window.wp.media) return;
			var frame = window.wp.media({ title: 'Choose Partner Logo', button: { text: 'Use Logo' }, library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				var src = att.sizes && att.sizes.medium ? att.sizes.medium.url : att.url;
				logoInput.value = String(att.id);
				logoPreview.innerHTML = '<img src="' + src + '" alt="" style="object-fit:contain;background:#fff;padding:8px;max-width:240px;" />';
				logoRemoveBtn.hidden = false;
			});
			frame.open();
		});

		logoRemoveBtn.addEventListener('click', function () {
			logoInput.value = '0';
			logoPreview.innerHTML = '';
			logoRemoveBtn.hidden = true;
		});
	}

	// 11. Editorial Page / Project Live Preview Toggle.
	var studioPrevToggle = root.querySelector('[data-ucp-studio-preview-toggle]');
	var studioPrevPanel = root.querySelector('[data-ucp-studio-preview-panel]');
	var studioPrevIframe = root.querySelector('[data-ucp-studio-preview-iframe]');
	if (studioPrevToggle && studioPrevPanel && studioPrevIframe) {
		studioPrevToggle.addEventListener('click', function () {
			var opening = studioPrevPanel.hidden;
			studioPrevPanel.hidden = !opening;
			studioPrevToggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
			if (opening && studioPrevIframe.getAttribute('src') === 'about:blank') {
				studioPrevIframe.setAttribute('src', studioPrevIframe.getAttribute('data-src') || '');
			}
		});
		Array.prototype.slice.call(root.querySelectorAll('[data-ucp-studio-vp]')).forEach(function (btn) {
			btn.addEventListener('click', function () {
				studioPrevIframe.style.width = btn.getAttribute('data-ucp-studio-vp') || '100%';
			});
		});
	}

	// Initialize UI state on page load.
	applyStudioType(getSelectedType());
})();
