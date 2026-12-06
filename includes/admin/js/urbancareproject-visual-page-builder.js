(function () {
	'use strict';

	var builder = document.querySelector('[data-ucp-visual-builder]');
	if (!builder) {
		return;
	}

	var config = window.ucpVisualPageBuilder || { homeHeroIds: [], usageMap: {} };
	var homeHeroSet = new Set((config.homeHeroIds || []).map(function (id) { return Number(id); }));
	var jsonInput = builder.querySelector('[data-ucp-vpb-json]');
	var listEl = builder.querySelector('[data-ucp-vpb-list]');
	var addBtn = builder.querySelector('[data-ucp-vpb-add]');
	var importBtn = builder.querySelector('[data-ucp-vpb-import]');
	var previewToggle = builder.querySelector('[data-ucp-preview-toggle]');
	var previewPanel = builder.querySelector('[data-ucp-preview-panel]');
	var previewIframe = builder.querySelector('[data-ucp-preview-iframe]');
	var previewReload = builder.querySelector('[data-ucp-preview-reload]');
	var viewportBtns = Array.prototype.slice.call(builder.querySelectorAll('[data-ucp-vp]'));
	var pageSlug = builder.getAttribute('data-page-slug') || '';

	var sections = [];
	try {
		var parsed = JSON.parse(jsonInput ? jsonInput.value : '[]');
		if (Array.isArray(parsed)) {
			sections = parsed;
		}
	} catch (e) {
		sections = [];
	}

	function slugify(str) {
		return (str || '')
			.toLowerCase()
			.replace(/[^a-z0-9]+/g, '-')
			.replace(/^-|-$/g, '') || 'section';
	}

	function syncJsonAndPreview() {
		if (jsonInput) {
			jsonInput.value = JSON.stringify(sections);
		}
		pushLivePreview();
	}

	function pushLivePreview() {
		if (!previewIframe || !previewPanel || previewPanel.hidden || !previewIframe.contentWindow) {
			return;
		}
		var titleEl = document.getElementById('title');
		var excerptEl = document.getElementById('excerpt');
		var eyebrowEl = document.getElementById('ucp_hero_eyebrow');
		var ctaLabelEl = document.getElementById('ucp_hero_cta_label');
		var ctaUrlEl = document.getElementById('ucp_hero_cta_url');

		previewIframe.contentWindow.postMessage(
			{
				type: 'UCP_LIVE_PREVIEW_UPDATE',
				pageSlug: pageSlug,
				payload: {
					title: titleEl ? titleEl.value : undefined,
					excerpt: excerptEl ? excerptEl.value : undefined,
					heroEyebrow: eyebrowEl ? eyebrowEl.value : undefined,
					heroCtaLabel: ctaLabelEl ? ctaLabelEl.value : undefined,
					heroCtaUrl: ctaUrlEl ? ctaUrlEl.value : undefined,
					visualSections: sections
				}
			},
			'*'
		);
	}

	// Wire live preview panel controls.
	if (previewToggle && previewPanel && previewIframe) {
		previewToggle.addEventListener('click', function () {
			var opening = previewPanel.hidden;
			previewPanel.hidden = !opening;
			previewToggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
			if (opening && previewIframe.getAttribute('src') === 'about:blank') {
				previewIframe.setAttribute('src', previewIframe.getAttribute('data-src') || '');
			}
		});
		previewIframe.addEventListener('load', function () {
			pushLivePreview();
		});
	}

	if (previewReload && previewIframe) {
		previewReload.addEventListener('click', function () {
			var url = previewIframe.getAttribute('data-src') || previewIframe.src;
			previewIframe.src = url + (url.indexOf('?') === -1 ? '?' : '&') + '_preview=' + Date.now();
		});
	}

	viewportBtns.forEach(function (btn) {
		btn.addEventListener('click', function () {
			viewportBtns.forEach(function (b) { b.classList.remove('is-active'); });
			btn.classList.add('is-active');
			if (previewIframe) {
				previewIframe.style.width = btn.getAttribute('data-ucp-vp') || '100%';
			}
		});
	});

	['title', 'excerpt', 'ucp_hero_eyebrow', 'ucp_hero_cta_label', 'ucp_hero_cta_url'].forEach(function (id) {
		var el = document.getElementById(id);
		if (el) {
			el.addEventListener('input', pushLivePreview);
		}
	});

	function createSectionCard(sec, index) {
		var item = document.createElement('div');
		item.className = 'ucp-vpb-item' + (sec.hidden ? ' is-hidden-section' : '');
		item.draggable = true;
		item.setAttribute('data-index', String(index));

		var head = document.createElement('div');
		head.className = 'ucp-vpb-item__header';
		head.innerHTML =
			'<span class="ucp-vpb-item__title">&#9776; ' +
				String(index + 1).padStart(2, '0') + '. ' +
				(sec.heading ? sec.heading.replace(/</g, '&lt;') : 'Untitled Section') +
				(sec.hidden ? ' (Hidden)' : '') +
			'</span>' +
			'<div class="ucp-vpb-item__controls">' +
				'<label style="font-size:11px;"><input type="checkbox" data-act="hide" ' + (sec.hidden ? 'checked' : '') + ' /> Hide</label>' +
				'<button type="button" class="button button-small" data-act="up">&#9650;</button>' +
				'<button type="button" class="button button-small" data-act="down">&#9660;</button>' +
				'<button type="button" class="button-link-delete" data-act="remove">Remove</button>' +
			'</div>';

		var body = document.createElement('div');
		body.className = 'ucp-vpb-item__body';
		body.innerHTML =
			'<div class="ucp-vpb-row-2">' +
				'<div><label><strong>Section Eyebrow</strong><input type="text" class="widefat" data-prop="eyebrow" value="' + (sec.eyebrow || '').replace(/"/g, '&quot;') + '" /></label></div>' +
				'<div><label><strong>Layout</strong>' +
					'<select class="widefat" data-prop="layout">' +
						'<option value="narrative"' + (sec.layout === 'narrative' ? ' selected' : '') + '>Narrative</option>' +
						'<option value="objectives"' + (sec.layout === 'objectives' ? ' selected' : '') + '>Objectives Cards</option>' +
						'<option value="pillars"' + (sec.layout === 'pillars' ? ' selected' : '') + '>Measurable Pillars</option>' +
						'<option value="gallery-2"' + (sec.layout === 'gallery-2' ? ' selected' : '') + '>2-Column Gallery</option>' +
						'<option value="gallery-3"' + (sec.layout === 'gallery-3' ? ' selected' : '') + '>3-Column Gallery</option>' +
						'<option value="gallery-4"' + (sec.layout === 'gallery-4' ? ' selected' : '') + '>4-Column Gallery</option>' +
					'</select>' +
				'</label></div>' +
			'</div>' +
			'<div class="ucp-vpb-row-2">' +
				'<div><label><strong>Heading (H2)</strong><input type="text" class="widefat" data-prop="heading" value="' + (sec.heading || '').replace(/"/g, '&quot;') + '" /></label></div>' +
				'<div><label><strong>Subheading (H3, optional)</strong><input type="text" class="widefat" data-prop="subheading" value="' + (sec.subheading || '').replace(/"/g, '&quot;') + '" /></label></div>' +
			'</div>' +
			'<div><label><strong>Section Introduction</strong><textarea class="widefat" rows="2" data-prop="introduction">' + (sec.introduction || '').replace(/</g, '&lt;') + '</textarea></label></div>' +
			'<div><label><strong>Narrative Copy (HTML or Plain Paragraphs)</strong><textarea class="widefat" rows="4" data-prop="body">' + (sec.body || '').replace(/</g, '&lt;') + '</textarea></label></div>' +
			'<div><label><strong>Callout Quote (Optional)</strong><input type="text" class="widefat" data-prop="quote" value="' + (sec.quote || '').replace(/"/g, '&quot;') + '" /></label></div>' +
			'<div data-sec-gallery>' +
				'<strong>Section Gallery (' + ((sec.galleryIds || []).length) + ' images)</strong>' +
				'<div class="ucp-vpb-thumbs" data-sec-thumbs></div>' +
				'<button type="button" class="button button-small" data-act="pick-gallery">+ Choose Section Images</button>' +
			'</div>' +
			'<div class="ucp-vpb-cards" data-sec-cards>' +
				'<div style="display:flex;justify-content:space-between;align-items:center;"><strong>Structured Cards (Objectives / Work Packages / Pillars)</strong><button type="button" class="button button-small" data-act="add-card">+ Add Card</button></div>' +
				'<div data-sec-card-list></div>' +
			'</div>';

		// Render gallery thumbs.
		var thumbsWrap = body.querySelector('[data-sec-thumbs]');
		(sec.galleryIds || []).forEach(function (attId, gIdx) {
			var box = document.createElement('div');
			box.className = 'ucp-vpb-thumb';
			var isHero = homeHeroSet.has(Number(attId));
			box.innerHTML =
				'<div style="font-family:monospace;">IMG #' + attId + '</div>' +
				(isHero ? '<span class="ucp-vpb-dup">&#9888; Home Hero</span>' : '') +
				'<button type="button" class="button-link-delete" data-act="rm-img" data-gidx="' + gIdx + '">Remove</button>';
			thumbsWrap.appendChild(box);
		});

		// Render structured cards.
		var cardList = body.querySelector('[data-sec-card-list]');
		(sec.cards || []).forEach(function (card, cIdx) {
			var row = document.createElement('div');
			row.className = 'ucp-vpb-card-row';
			row.innerHTML =
				'<input type="text" placeholder="01" data-cidx="' + cIdx + '" data-cprop="code" value="' + (card.code || '').replace(/"/g, '&quot;') + '" />' +
				'<input type="text" placeholder="TAG" data-cidx="' + cIdx + '" data-cprop="tag" value="' + (card.tag || '').replace(/"/g, '&quot;') + '" />' +
				'<input type="text" placeholder="700+" data-cidx="' + cIdx + '" data-cprop="value" value="' + (card.value || '').replace(/"/g, '&quot;') + '" />' +
				'<input type="text" placeholder="Title / Label" data-cidx="' + cIdx + '" data-cprop="title" value="' + (card.title || '').replace(/"/g, '&quot;') + '" />' +
				'<input type="text" placeholder="Detail description" data-cidx="' + cIdx + '" data-cprop="detail" value="' + (card.detail || '').replace(/"/g, '&quot;') + '" />' +
				'<button type="button" class="button-link-delete" data-act="rm-card" data-cidx="' + cIdx + '">&times;</button>';
			cardList.appendChild(row);
		});

		// Input listeners.
		body.addEventListener('input', function (e) {
			var t = e.target;
			var prop = t.getAttribute('data-prop');
			if (prop) {
				sec[prop] = t.value;
				if (prop === 'heading') {
					sec.id = sec.id || slugify(t.value);
					head.querySelector('.ucp-vpb-item__title').textContent = '☰ ' + String(index + 1).padStart(2, '0') + '. ' + (t.value || 'Untitled Section');
				}
				syncJsonAndPreview();
			}
			var cprop = t.getAttribute('data-cprop');
			if (cprop) {
				var cIdx = parseInt(t.getAttribute('data-cidx'), 10);
				if (sec.cards && sec.cards[cIdx]) {
					sec.cards[cIdx][cprop] = t.value;
					syncJsonAndPreview();
				}
			}
		});

		body.addEventListener('change', function (e) {
			var prop = e.target.getAttribute('data-prop');
			if (prop) {
				sec[prop] = e.target.value;
				syncJsonAndPreview();
			}
		});

		item.addEventListener('click', function (e) {
			var act = e.target.getAttribute('data-act');
			if (!act) return;
			if (act === 'remove') {
				sections.splice(index, 1);
				render();
			} else if (act === 'up' && index > 0) {
				var tmp = sections[index - 1];
				sections[index - 1] = sections[index];
				sections[index] = tmp;
				render();
			} else if (act === 'down' && index < sections.length - 1) {
				var next = sections[index + 1];
				sections[index + 1] = sections[index];
				sections[index] = next;
				render();
			} else if (act === 'add-card') {
				sec.cards = sec.cards || [];
				sec.cards.push({ code: String(sec.cards.length + 1).padStart(2, '0'), tag: '', value: '', title: '', detail: '', color: '#0e7090' });
				render();
			} else if (act === 'rm-card') {
				var cIdx = parseInt(e.target.getAttribute('data-cidx'), 10);
				sec.cards.splice(cIdx, 1);
				render();
			} else if (act === 'rm-img') {
				var gIdx = parseInt(e.target.getAttribute('data-gidx'), 10);
				sec.galleryIds.splice(gIdx, 1);
				render();
			} else if (act === 'pick-gallery' && window.wp && window.wp.media) {
				var frame = window.wp.media({ title: 'Select Section Images', button: { text: 'Use Images' }, library: { type: 'image' }, multiple: true });
				frame.on('select', function () {
					sec.galleryIds = sec.galleryIds || [];
					frame.state().get('selection').toJSON().forEach(function (att) {
						if (sec.galleryIds.indexOf(att.id) === -1) {
							sec.galleryIds.push(att.id);
						}
					});
					render();
				});
				frame.open();
			}
		});

		head.addEventListener('change', function (e) {
			if (e.target.getAttribute('data-act') === 'hide') {
				sec.hidden = e.target.checked;
				render();
			}
		});

		// Drag-and-drop reordering.
		item.addEventListener('dragstart', function (e) {
			e.dataTransfer.setData('text/plain', String(index));
		});
		item.addEventListener('dragover', function (e) {
			e.preventDefault();
		});
		item.addEventListener('drop', function (e) {
			e.preventDefault();
			var from = parseInt(e.dataTransfer.getData('text/plain'), 10);
			if (!isNaN(from) && from !== index) {
				var moved = sections.splice(from, 1)[0];
				sections.splice(index, 0, moved);
				render();
			}
		});

		item.appendChild(head);
		item.appendChild(body);
		return item;
	}

	function render() {
		if (!listEl) return;
		listEl.innerHTML = '';
		sections.forEach(function (sec, idx) {
			listEl.appendChild(createSectionCard(sec, idx));
		});
		syncJsonAndPreview();
	}

	if (addBtn) {
		addBtn.addEventListener('click', function () {
			sections.push({
				id: 'section-' + (sections.length + 1),
				eyebrow: '',
				heading: '',
				subheading: '',
				introduction: '',
				body: '',
				quote: '',
				layout: 'narrative',
				hidden: false,
				galleryIds: [],
				cards: []
			});
			render();
		});
	}

	if (importBtn) {
		importBtn.addEventListener('click', function () {
			var editorHtml = '';
			if (window.tinymce && window.tinymce.get('content')) {
				editorHtml = window.tinymce.get('content').getContent();
			} else {
				var ta = document.getElementById('content');
				editorHtml = ta ? ta.value : '';
			}
			if (!editorHtml.trim()) return;
			var container = document.createElement('div');
			container.innerHTML = editorHtml;
			var imported = [];
			var current = null;
			Array.prototype.slice.call(container.children).forEach(function (node) {
				if (node.tagName === 'H2') {
					if (current) imported.push(current);
					var heading = node.textContent.trim();
					current = { id: slugify(heading), eyebrow: '', heading: heading, subheading: '', introduction: '', body: '', quote: '', layout: 'narrative', hidden: false, galleryIds: [], cards: [] };
				} else {
					if (!current) {
						current = { id: 'overview', eyebrow: '', heading: 'Overview', subheading: '', introduction: '', body: '', quote: '', layout: 'narrative', hidden: false, galleryIds: [], cards: [] };
					}
					if (node.tagName === 'BLOCKQUOTE') {
						current.quote = node.textContent.trim();
					} else {
						current.body += node.outerHTML + '\n';
					}
				}
			});
			if (current) imported.push(current);
			if (imported.length) {
				sections = imported;
				render();
			}
		});
	}

	render();
})();
