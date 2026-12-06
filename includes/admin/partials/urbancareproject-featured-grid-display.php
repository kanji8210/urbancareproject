<?php
/**
 * Admin partial for Homepage Featured Grid management.
 *
 * @package UrbanCareProject
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'edit_posts' ) ) {
	wp_die( esc_html__( 'You do not have permission to access this page.', 'urbancareproject' ) );
}

$notice_message = '';
$notice_type    = '';

if ( isset( $_POST['ucp_featured_grid_save'] ) && check_admin_referer( 'ucp_save_featured_grid', 'ucp_featured_grid_nonce' ) ) {
	$raw_ids = isset( $_POST['featured_post_ids'] ) ? (array) $_POST['featured_post_ids'] : array();
	$ids     = array_values( array_unique( array_filter( array_map( 'absint', $raw_ids ) ) ) );

	update_option( 'urbancare_featured_grid_ids', $ids );

	// Trigger frontend sync directly if configured.
	$frontend_sync = new UrbanCareProject_Frontend_Sync();
	$frontend_sync->featured_grid_saved();

	$notice_message = sprintf( __( 'Homepage Featured Grid updated successfully with %d item(s). Next.js on-demand revalidation was triggered.', 'urbancareproject' ), count( $ids ) );
	$notice_type    = 'success';
}

$selected_ids = get_option( 'urbancare_featured_grid_ids', array() );
if ( ! is_array( $selected_ids ) ) {
	$selected_ids = array();
}
$selected_ids = array_values( array_filter( array_map( 'absint', $selected_ids ) ) );

// Fetch selected posts preserving exact order.
$selected_posts = array();
if ( ! empty( $selected_ids ) ) {
	$selected_query = new WP_Query(
		array(
			'post_type'      => 'any',
			'post_status'    => 'publish',
			'post__in'       => $selected_ids,
			'orderby'        => 'post__in',
			'posts_per_page' => count( $selected_ids ),
		)
	);
	$selected_posts = $selected_query->posts;
	wp_reset_postdata();
}

// Fetch all available published project content.
$allowed_types   = array( 'ucp_field_story', 'ucp_activity', 'ucp_page', 'ucp_publication', 'ucp_study_site', 'ucp_partner', 'post' );
$available_query = new WP_Query(
	array(
		'post_type'      => $allowed_types,
		'post_status'    => 'publish',
		'posts_per_page' => 150,
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);
$available_posts = $available_query->posts;
wp_reset_postdata();

function ucp_get_type_badge( $post_type ) {
	$badges = array(
		'ucp_field_story' => array( 'label' => 'Field Story', 'color' => '#168653' ),
		'ucp_activity'    => array( 'label' => 'Activity', 'color' => '#0e7090' ),
		'ucp_page'        => array( 'label' => 'Editorial Page', 'color' => '#4338ca' ),
		'ucp_publication' => array( 'label' => 'Publication', 'color' => '#b45309' ),
		'ucp_study_site'  => array( 'label' => 'Study Site', 'color' => '#b91c1c' ),
		'ucp_partner'     => array( 'label' => 'Partner', 'color' => '#475569' ),
		'post'            => array( 'label' => 'Post', 'color' => '#334155' ),
	);
	return isset( $badges[ $post_type ] ) ? $badges[ $post_type ] : array( 'label' => ucfirst( $post_type ), 'color' => '#64748b' );
}
?>

<div class="wrap ucp-featured-grid-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Homepage Featured Grid — Forensic Architecture Curator', 'urbancareproject' ); ?></h1>
	<p class="description">
		<?php esc_html_e( 'Curate the exact articles, field stories, and activities displayed on the high-contrast Forensic Architecture homepage grid. Items appear in the precise order listed below.', 'urbancareproject' ); ?>
	</p>
	<hr class="wp-header-end" />

	<?php if ( $notice_message ) : ?>
		<div class="notice notice-<?php echo esc_attr( $notice_type ); ?> is-dismissible">
			<p><?php echo esc_html( $notice_message ); ?></p>
		</div>
	<?php endif; ?>

	<style>
		.ucp-featured-grid-wrap { max-width: 1300px; }
		.ucp-grid-layout { display: grid; grid-template-columns: 1.15fr 0.85fr; gap: 24px; margin-top: 20px; }
		@media (max-width: 900px) { .ucp-grid-layout { grid-template-columns: 1fr; } }
		.ucp-panel { background: #fff; border: 1px solid #ccd0d4; padding: 20px; box-shadow: 0 1px 1px rgba(0,0,0,.04); }
		.ucp-panel h2 { margin-top: 0; font-size: 16px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
		.ucp-list { list-style: none; margin: 0; padding: 0; min-height: 80px; }
		.ucp-item { display: grid; grid-template-columns: 36px 54px 1fr auto; align-items: center; gap: 12px; padding: 10px 12px; border: 1px solid #e2e8f0; margin-bottom: 8px; background: #fafafa; border-radius: 2px; }
		.ucp-item:hover { background: #f0fdf4; border-color: #86efac; }
		.ucp-order-num { font-family: monospace; font-size: 13px; font-weight: 700; color: #475569; text-align: center; }
		.ucp-thumb { width: 54px; height: 36px; object-fit: cover; background: #e2e8f0; border: 1px solid #cbd5e1; }
		.ucp-title { font-weight: 600; font-size: 13px; color: #0f172a; line-height: 1.3; }
		.ucp-badge { display: inline-block; font-size: 10px; font-weight: 700; text-transform: uppercase; padding: 2px 6px; border-radius: 3px; color: #fff; margin-top: 4px; }
		.ucp-actions { display: flex; gap: 4px; }
		.ucp-btn-icon { background: #fff; border: 1px solid #cbd5e1; border-radius: 3px; cursor: pointer; padding: 3px 6px; font-size: 12px; }
		.ucp-btn-icon:hover { background: #e2e8f0; }
		.ucp-btn-remove { color: #dc2626; border-color: #fca5a5; }
		.ucp-btn-remove:hover { background: #fee2e2; }
		.ucp-search-box { width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 3px; margin-bottom: 14px; box-sizing: border-box; }
		.ucp-available-scroll { max-height: 580px; overflow-y: auto; padding-right: 6px; }
		.ucp-empty-state { text-align: center; padding: 30px 15px; color: #64748b; font-style: italic; border: 2px dashed #cbd5e1; }
	</style>

	<form method="post" action="" id="ucp-featured-grid-form">
		<?php wp_nonce_field( 'ucp_save_featured_grid', 'ucp_featured_grid_nonce' ); ?>

		<div class="ucp-grid-layout">
			<!-- Selected Items Column -->
			<div class="ucp-panel">
				<h2>
					<span><?php esc_html_e( 'Selected Featured Grid Articles', 'urbancareproject' ); ?></span>
					<span id="ucp-selected-count" style="font-size: 12px; font-weight: normal; color: #64748b;">(<?php echo count( $selected_posts ); ?> <?php esc_html_e( 'items', 'urbancareproject' ); ?>)</span>
				</h2>
				<p class="description" style="margin-bottom: 14px;">
					<?php esc_html_e( 'Items in this column are published to the homepage. Use the ▲ / ▼ arrows or drag to change their order.', 'urbancareproject' ); ?>
				</p>

				<ul id="ucp-selected-list" class="ucp-list">
					<?php if ( empty( $selected_posts ) ) : ?>
						<li class="ucp-empty-state" id="ucp-empty-placeholder">
							<?php esc_html_e( 'No items selected yet. Choose articles from the right column to feature on the homepage.', 'urbancareproject' ); ?>
						</li>
					<?php else : ?>
						<?php foreach ( $selected_posts as $index => $item ) :
							$thumb_id  = get_post_thumbnail_id( $item->ID );
							$thumb_url = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'thumbnail' ) : '';
							$badge     = ucp_get_type_badge( $item->post_type );
							$edit_url  = get_edit_post_link( $item->ID );

							$loc_meta  = get_post_meta( $item->ID, '_ucp_location', true );
							if ( empty( $loc_meta ) && 'ucp_study_site' === $item->post_type ) {
								$loc_meta = get_the_title( $item );
							}
							if ( empty( $loc_meta ) ) {
								$site_ids = get_post_meta( $item->ID, '_ucp_related_site_ids', true );
								if ( ! empty( $site_ids ) && is_array( $site_ids ) ) {
									$first_site = get_post( absint( $site_ids[0] ) );
									if ( $first_site && ! empty( $first_site->post_title ) ) {
										$loc_meta = $first_site->post_title;
									}
								}
							}
							if ( empty( $loc_meta ) ) {
								$loc_meta = 'Kitengela, Kenya';
							}

							$themes_terms = wp_get_object_terms( $item->ID, 'ucp_theme', array( 'fields' => 'names' ) );
							$focus_meta   = ( ! is_wp_error( $themes_terms ) && ! empty( $themes_terms ) ) ? $themes_terms[0] : '';
						?>
							<li class="ucp-item" data-id="<?php echo esc_attr( $item->ID ); ?>">
								<span class="ucp-order-num"><?php echo esc_html( sprintf( '%02d', $index + 1 ) ); ?></span>
								<?php if ( $thumb_url ) : ?>
									<img class="ucp-thumb" src="<?php echo esc_url( $thumb_url ); ?>" alt="" />
								<?php else : ?>
									<div class="ucp-thumb" style="display:flex;align-items:center;justify-content:center;font-size:10px;color:#94a3b8;">NO IMG</div>
								<?php endif; ?>
								<div class="ucp-item-content">
									<div class="ucp-title"><?php echo esc_html( get_the_title( $item ) ); ?></div>
									<div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-top: 4px;">
										<span class="ucp-badge" style="background-color: <?php echo esc_attr( $badge['color'] ); ?>;"><?php echo esc_html( $badge['label'] ); ?></span>
										<span style="font-size: 11px; color: #475569; font-family: monospace;">📍 <?php echo esc_html( $loc_meta ); ?></span>
										<?php if ( $focus_meta ) : ?>
											<span style="font-size: 11px; color: #64748b; font-family: monospace;">&bull; 🎯 <?php echo esc_html( $focus_meta ); ?></span>
										<?php endif; ?>
									</div>
								</div>
								<div class="ucp-actions" style="display: flex; align-items: center; gap: 4px;">
									<?php if ( in_array( $item->post_type, UrbanCareProject_Post_Studio::SUPPORTED_POST_TYPES, true ) ) : ?>
										<a href="<?php echo esc_url( UrbanCareProject_Post_Studio::edit_url( $item->ID ) ); ?>" class="button button-small" style="font-size: 11px; height: 26px; line-height: 24px; padding: 0 8px; border-color: #0e7090; color: #0e7090;" title="<?php esc_attr_e( 'Edit or reclassify in Unified Post Studio', 'urbancareproject' ); ?>">
											<?php esc_html_e( 'Studio', 'urbancareproject' ); ?>
										</a>
									<?php endif; ?>
									<?php if ( $edit_url ) : ?>
										<a href="<?php echo esc_url( $edit_url ); ?>" target="_blank" class="button button-small ucp-edit-link" style="font-size: 11px; height: 26px; line-height: 24px; padding: 0 8px;" title="<?php esc_attr_e( 'Edit this content in a new tab', 'urbancareproject' ); ?>">
											✏️ <?php esc_html_e( 'Edit Content ↗', 'urbancareproject' ); ?>
										</a>
									<?php endif; ?>
									<input type="hidden" name="featured_post_ids[]" value="<?php echo esc_attr( $item->ID ); ?>" />
									<button type="button" class="ucp-btn-icon ucp-move-up" title="<?php esc_attr_e( 'Move Up', 'urbancareproject' ); ?>">▲</button>
									<button type="button" class="ucp-btn-icon ucp-move-down" title="<?php esc_attr_e( 'Move Down', 'urbancareproject' ); ?>">▼</button>
									<button type="button" class="ucp-btn-icon ucp-btn-remove" title="<?php esc_attr_e( 'Remove from Grid', 'urbancareproject' ); ?>">✕</button>
								</div>
							</li>
						<?php endforeach; ?>
					<?php endif; ?>
				</ul>

				<p class="submit" style="margin-top: 24px; padding-top: 14px; border-top: 1px solid #e2e8f0;">
					<button type="submit" name="ucp_featured_grid_save" class="button button-primary button-hero">
						<?php esc_html_e( 'Save & Publish Featured Grid', 'urbancareproject' ); ?>
					</button>
				</p>
			</div>

			<!-- Available Content Column -->
			<div class="ucp-panel">
				<h2>
					<span><?php esc_html_e( 'Available Project Articles & Stories', 'urbancareproject' ); ?></span>
					<span style="font-size: 12px; font-weight: normal; color: #64748b;">(<?php echo count( $available_posts ); ?>)</span>
				</h2>

				<input type="text" id="ucp-search-input" class="ucp-search-box" placeholder="<?php esc_attr_e( 'Filter by title or type...', 'urbancareproject' ); ?>" />

				<div class="ucp-available-scroll">
					<ul id="ucp-available-list" class="ucp-list">
						<?php foreach ( $available_posts as $item ) :
							$is_selected = in_array( (int) $item->ID, $selected_ids, true );
							$thumb_id    = get_post_thumbnail_id( $item->ID );
							$thumb_url   = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'thumbnail' ) : '';
							$badge       = ucp_get_type_badge( $item->post_type );
							$edit_url    = get_edit_post_link( $item->ID );

							$loc_meta  = get_post_meta( $item->ID, '_ucp_location', true );
							if ( empty( $loc_meta ) && 'ucp_study_site' === $item->post_type ) {
								$loc_meta = get_the_title( $item );
							}
							if ( empty( $loc_meta ) ) {
								$site_ids = get_post_meta( $item->ID, '_ucp_related_site_ids', true );
								if ( ! empty( $site_ids ) && is_array( $site_ids ) ) {
									$first_site = get_post( absint( $site_ids[0] ) );
									if ( $first_site && ! empty( $first_site->post_title ) ) {
										$loc_meta = $first_site->post_title;
									}
								}
							}
							if ( empty( $loc_meta ) ) {
								$loc_meta = 'Kitengela, Kenya';
							}

							$themes_terms = wp_get_object_terms( $item->ID, 'ucp_theme', array( 'fields' => 'names' ) );
							$focus_meta   = ( ! is_wp_error( $themes_terms ) && ! empty( $themes_terms ) ) ? $themes_terms[0] : '';
						?>
							<li class="ucp-item ucp-avail-item" data-id="<?php echo esc_attr( $item->ID ); ?>" data-title="<?php echo esc_attr( strtolower( get_the_title( $item ) ) ); ?>" data-type="<?php echo esc_attr( strtolower( $badge['label'] ) ); ?>">
								<span style="color:#94a3b8;font-size:11px;">#<?php echo esc_html( $item->ID ); ?></span>
								<?php if ( $thumb_url ) : ?>
									<img class="ucp-thumb" src="<?php echo esc_url( $thumb_url ); ?>" alt="" />
								<?php else : ?>
									<div class="ucp-thumb" style="display:flex;align-items:center;justify-content:center;font-size:10px;color:#94a3b8;">NO IMG</div>
								<?php endif; ?>
								<div class="ucp-item-content">
									<div class="ucp-title"><?php echo esc_html( get_the_title( $item ) ); ?></div>
									<div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-top: 4px;">
										<span class="ucp-badge" style="background-color: <?php echo esc_attr( $badge['color'] ); ?>;"><?php echo esc_html( $badge['label'] ); ?></span>
										<span style="font-size: 11px; color: #475569; font-family: monospace;">📍 <?php echo esc_html( $loc_meta ); ?></span>
										<?php if ( $focus_meta ) : ?>
											<span style="font-size: 11px; color: #64748b; font-family: monospace;">&bull; 🎯 <?php echo esc_html( $focus_meta ); ?></span>
										<?php endif; ?>
									</div>
								</div>
								<div style="display: flex; align-items: center; gap: 6px;">
									<?php if ( $edit_url ) : ?>
										<a href="<?php echo esc_url( $edit_url ); ?>" target="_blank" class="button button-small ucp-edit-link" style="font-size: 11px; height: 26px; line-height: 24px; padding: 0 8px;" title="<?php esc_attr_e( 'Edit this content in a new tab', 'urbancareproject' ); ?>">
											✏️ <?php esc_html_e( 'Edit', 'urbancareproject' ); ?>
										</a>
									<?php endif; ?>
									<button type="button" class="button button-small ucp-add-btn" <?php echo $is_selected ? 'disabled' : ''; ?>>
										<?php echo $is_selected ? esc_html__( 'Added', 'urbancareproject' ) : esc_html__( '+ Add to Grid', 'urbancareproject' ); ?>
									</button>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</div>
	</form>
</div>

<script>
(function() {
	var selectedList = document.getElementById('ucp-selected-list');
	var availableList = document.getElementById('ucp-available-list');
	var searchInput = document.getElementById('ucp-search-input');
	var countSpan = document.getElementById('ucp-selected-count');

	function updateIndexes() {
		var items = selectedList.querySelectorAll('.ucp-item');
		var emptyPlaceholder = document.getElementById('ucp-empty-placeholder');
		if (items.length === 0) {
			if (!emptyPlaceholder) {
				var empty = document.createElement('li');
				empty.id = 'ucp-empty-placeholder';
				empty.className = 'ucp-empty-state';
				empty.textContent = 'No items selected yet. Choose articles from the right column.';
				selectedList.appendChild(empty);
			}
		} else if (emptyPlaceholder) {
			emptyPlaceholder.remove();
		}

		items.forEach(function(item, idx) {
			var num = item.querySelector('.ucp-order-num');
			if (num) {
				num.textContent = (idx + 1 < 10 ? '0' : '') + (idx + 1);
			}
		});

		if (countSpan) {
			countSpan.textContent = '(' + items.length + ' items)';
		}
	}

	function syncAvailableButtons() {
		var selectedIds = Array.from(selectedList.querySelectorAll('input[name="featured_post_ids[]"]')).map(function(input) {
			return input.value;
		});

		availableList.querySelectorAll('.ucp-avail-item').forEach(function(row) {
			var id = row.getAttribute('data-id');
			var btn = row.querySelector('.ucp-add-btn');
			if (selectedIds.indexOf(id) !== -1) {
				btn.disabled = true;
				btn.textContent = 'Added';
			} else {
				btn.disabled = false;
				btn.textContent = '+ Add to Grid';
			}
		});
	}

	selectedList.addEventListener('click', function(e) {
		var target = e.target;
		var item = target.closest('.ucp-item');
		if (!item) return;

		if (target.classList.contains('ucp-btn-remove')) {
			item.remove();
			updateIndexes();
			syncAvailableButtons();
		} else if (target.classList.contains('ucp-move-up')) {
			var prev = item.previousElementSibling;
			if (prev && prev.classList.contains('ucp-item')) {
				selectedList.insertBefore(item, prev);
				updateIndexes();
			}
		} else if (target.classList.contains('ucp-move-down')) {
			var next = item.nextElementSibling;
			if (next && next.classList.contains('ucp-item')) {
				selectedList.insertBefore(next, item);
				updateIndexes();
			}
		}
	});

	availableList.addEventListener('click', function(e) {
		var btn = e.target.closest('.ucp-add-btn');
		if (!btn || btn.disabled) return;

		var row = btn.closest('.ucp-avail-item');
		if (!row) return;

		var id = row.getAttribute('data-id');
		var thumb = row.querySelector('.ucp-thumb').cloneNode(true);
		var contentCol = row.querySelector('.ucp-item-content').cloneNode(true);
		var editLink = row.querySelector('.ucp-edit-link');

		var newItem = document.createElement('li');
		newItem.className = 'ucp-item';
		newItem.setAttribute('data-id', id);

		var orderSpan = document.createElement('span');
		orderSpan.className = 'ucp-order-num';
		orderSpan.textContent = '00';

		var actionsDiv = document.createElement('div');
		actionsDiv.className = 'ucp-actions';
		actionsDiv.style.display = 'flex';
		actionsDiv.style.alignItems = 'center';
		actionsDiv.style.gap = '4px';

		var editHtml = '';
		if (editLink) {
			editHtml = '<a href="' + editLink.href + '" target="_blank" class="button button-small ucp-edit-link" style="font-size: 11px; height: 26px; line-height: 24px; padding: 0 8px;" title="Edit this content in a new tab">✏️ Edit Content ↗</a>';
		}

		actionsDiv.innerHTML = editHtml +
			'<input type="hidden" name="featured_post_ids[]" value="' + id + '" />' +
			'<button type="button" class="ucp-btn-icon ucp-move-up" title="Move Up">▲</button>' +
			'<button type="button" class="ucp-btn-icon ucp-move-down" title="Move Down">▼</button>' +
			'<button type="button" class="ucp-btn-icon ucp-btn-remove" title="Remove from Grid">✕</button>';

		newItem.appendChild(orderSpan);
		newItem.appendChild(thumb);
		newItem.appendChild(contentCol);
		newItem.appendChild(actionsDiv);

		var emptyPlaceholder = document.getElementById('ucp-empty-placeholder');
		if (emptyPlaceholder) emptyPlaceholder.remove();

		selectedList.appendChild(newItem);
		updateIndexes();
		syncAvailableButtons();
	});

	if (searchInput) {
		searchInput.addEventListener('input', function() {
			var query = searchInput.value.toLowerCase().trim();
			availableList.querySelectorAll('.ucp-avail-item').forEach(function(row) {
				var title = row.getAttribute('data-title') || '';
				var type = row.getAttribute('data-type') || '';
				if (!query || title.indexOf(query) !== -1 || type.indexOf(query) !== -1) {
					row.style.display = 'grid';
				} else {
					row.style.display = 'none';
				}
			});
		});
	}
})();
</script>
