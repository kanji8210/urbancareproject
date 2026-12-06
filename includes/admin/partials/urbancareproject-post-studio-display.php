<?php
/**
 * Admin partial for the Urban Care Dynamic Unified Post Studio.
 *
 * Supports creating new posts, editing existing posts, and safely reclassifying
 * posts across Field Stories, Project Activity, Citizens and Science, and Publications.
 *
 * @package UrbanCareProject
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'edit_posts' ) ) {
	wp_die( esc_html__( 'You do not have permission to access this page.', 'urbancareproject' ) );
}

$post_id      = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$editing_post = $post_id > 0 ? get_post( $post_id ) : null;

if ( $post_id > 0 && ( ! $editing_post || ! in_array( $editing_post->post_type, UrbanCareProject_Post_Studio::SUPPORTED_POST_TYPES, true ) ) ) {
	$editing_post = null;
	$post_id      = 0;
}

$requested_mode = isset( $_GET['mode'] ) ? sanitize_key( $_GET['mode'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$initial_type   = $editing_post
	? UrbanCareProject_Post_Studio::detect_studio_type( $editing_post )
	: ( isset( UrbanCareProject_Post_Studio::STUDIO_TYPES[ $requested_mode ] ) ? $requested_mode : 'field_story' );

// Shared values.
$post_title        = $editing_post ? $editing_post->post_title : '';
$post_content      = $editing_post ? $editing_post->post_content : '';
$post_excerpt      = $editing_post ? $editing_post->post_excerpt : '';
$post_status       = $editing_post ? $editing_post->post_status : 'publish';
$featured_image_id = $editing_post ? (int) get_post_thumbnail_id( $editing_post->ID ) : 0;
$featured_img_url  = $featured_image_id ? wp_get_attachment_image_url( $featured_image_id, 'medium' ) : '';

$featured_grid_ids = get_option( 'urbancare_featured_grid_ids', array() );
if ( ! is_array( $featured_grid_ids ) ) {
	$featured_grid_ids = array();
}
$featured_grid_ids  = array_values( array_filter( array_map( 'absint', $featured_grid_ids ) ) );
$featured_grid_pos  = $post_id > 0 ? array_search( $post_id, $featured_grid_ids, true ) : false;
$is_in_featured     = false !== $featured_grid_pos;

// Gallery & deduplication data.
$gallery_ids = $editing_post ? get_post_meta( $editing_post->ID, '_ucp_gallery_ids', true ) : array();
$gallery_ids = is_array( $gallery_ids ) ? array_values( array_filter( array_map( 'absint', $gallery_ids ) ) ) : array();
$usage_data  = UrbanCareProject_Post_Studio::get_image_usage_map( $post_id );
$hero_ids    = $usage_data['home_hero_ids'];
$usage_map   = $usage_data['usage_map'];

// Location, Study Sites, Coordinates.
$related_site_ids = $editing_post ? get_post_meta( $editing_post->ID, '_ucp_related_site_ids', true ) : array();
$primary_site_id  = ( is_array( $related_site_ids ) && ! empty( $related_site_ids ) ) ? absint( $related_site_ids[0] ) : 0;
$location_val     = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_location', true ) : '';
$latitude_val     = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_latitude', true ) : '';
$longitude_val    = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_longitude', true ) : '';

// Field Stories specific.
$audio_id         = $editing_post ? absint( get_post_meta( $editing_post->ID, '_ucp_audio_attachment_id', true ) ) : 0;
$audio_url        = $audio_id ? wp_get_attachment_url( $audio_id ) : '';
$audio_filename   = $audio_url ? wp_basename( $audio_url ) : '';
$audio_transcript = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_audio_transcript', true ) : '';
$video_url        = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_video_url', true ) : '';
$creator_credit   = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_creator_credit', true ) : '';
$closing_stmt     = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_closing_statement', true ) : '';

// Activity & Citizens and Science specific.
$start_date  = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_start_date', true ) : '';
$end_date    = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_end_date', true ) : '';
$is_ongoing  = $editing_post ? (bool) get_post_meta( $editing_post->ID, '_ucp_ongoing', true ) : false;
$cs_category = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_citizen_science_category', true ) : '';

// Themes (existing WP terms + canonical Urbanization Dynamics / Environment / Health).
$assigned_themes = $editing_post ? wp_get_object_terms( $editing_post->ID, 'ucp_theme', array( 'fields' => 'slugs' ) ) : array();
if ( is_wp_error( $assigned_themes ) || ! is_array( $assigned_themes ) ) {
	$assigned_themes = array();
}
$wp_theme_terms = get_terms( array( 'taxonomy' => 'ucp_theme', 'hide_empty' => false ) );
$theme_options  = UrbanCareProject_Post_Studio::CANONICAL_THEMES;
if ( ! is_wp_error( $wp_theme_terms ) && is_array( $wp_theme_terms ) ) {
	foreach ( $wp_theme_terms as $term ) {
		if ( ! isset( $theme_options[ $term->slug ] ) ) {
			$theme_options[ $term->slug ] = $term->name;
		}
	}
}

// Publications specific.
$pub_team_ids = $editing_post ? get_post_meta( $editing_post->ID, '_ucp_related_team_ids', true ) : array();
$pub_team_ids = is_array( $pub_team_ids ) ? array_values( array_filter( array_map( 'absint', $pub_team_ids ) ) ) : array();
$pub_authors  = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_author_display', true ) : '';
$pub_year     = $editing_post ? absint( get_post_meta( $editing_post->ID, '_ucp_publication_year', true ) ) : 0;
if ( 0 === $pub_year && $editing_post ) {
	$legacy_pub_date = (string) get_post_meta( $editing_post->ID, '_ucp_publication_date', true );
	if ( preg_match( '/^(\d{4})/', $legacy_pub_date, $matches ) ) {
		$pub_year = (int) $matches[1];
	}
}
$pub_journal  = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_journal', true ) : '';
$pub_type     = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_publication_type', true ) : 'journal-article';
$pub_doi_url  = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_doi_url', true ) : '';
$pub_pdf_id   = $editing_post ? absint( get_post_meta( $editing_post->ID, '_ucp_pdf_attachment_id', true ) ) : 0;
$pub_pdf_url  = $pub_pdf_id ? wp_get_attachment_url( $pub_pdf_id ) : '';
$pub_pdf_name = $pub_pdf_url ? wp_basename( $pub_pdf_url ) : '';

// Lookups.
$study_sites  = UrbanCareProject_Post_Studio::get_study_sites_data();
$team_members = get_posts(
	array(
		'post_type'      => 'ucp_team',
		'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	)
);
$recent_posts = get_posts(
	array(
		'post_type'      => UrbanCareProject_Post_Studio::SUPPORTED_POST_TYPES,
		'post_status'    => array( 'publish', 'draft', 'pending' ),
		'posts_per_page' => 100,
		'orderby'        => 'modified',
		'order'          => 'DESC',
	)
);

// Status banner from redirect.
$status_flag   = isset( $_GET['ucp_studio_status'] ) ? sanitize_key( $_GET['ucp_studio_status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$status_msg    = isset( $_GET['ucp_studio_msg'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['ucp_studio_msg'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$reclassified  = ! empty( $_GET['ucp_studio_reclassified'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$old_type_key  = isset( $_GET['ucp_studio_old_type'] ) ? sanitize_key( $_GET['ucp_studio_old_type'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$new_type_key  = isset( $_GET['ucp_studio_new_type'] ) ? sanitize_key( $_GET['ucp_studio_new_type'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>

<div class="wrap ucp-studio-wrap" data-ucp-studio data-initial-type="<?php echo esc_attr( $initial_type ); ?>" data-editing-id="<?php echo esc_attr( $post_id ); ?>">
	<div class="ucp-studio-topbar">
		<div>
			<p class="ucp-studio-eyebrow">[ URBAN CARE &bull; UNIFIED EDITORIAL STUDIO ]</p>
			<h1 class="wp-heading-inline">
				<?php
				echo $editing_post
					? esc_html( sprintf( __( 'Edit Post #%d: %s', 'urbancareproject' ), $editing_post->ID, $editing_post->post_title ) )
					: esc_html__( 'Create / Edit Unified Post', 'urbancareproject' );
				?>
			</h1>
		</div>
		<div class="ucp-studio-topbar-actions">
			<label for="ucp-quick-jump" class="screen-reader-text"><?php esc_html_e( 'Open an existing post to edit or reclassify', 'urbancareproject' ); ?></label>
			<select id="ucp-quick-jump" class="ucp-studio-jump" data-ucp-quick-jump>
				<option value="<?php echo esc_url( UrbanCareProject_Post_Studio::edit_url( 0 ) ); ?>">
					<?php esc_html_e( '— Open existing post to edit / reclassify —', 'urbancareproject' ); ?>
				</option>
				<?php foreach ( $recent_posts as $rp ) :
					$rp_type  = UrbanCareProject_Post_Studio::detect_studio_type( $rp );
					$rp_label = UrbanCareProject_Post_Studio::STUDIO_TYPES[ $rp_type ]['label'];
				?>
					<option value="<?php echo esc_url( UrbanCareProject_Post_Studio::edit_url( $rp->ID ) ); ?>" <?php selected( $post_id, (int) $rp->ID ); ?>>
						<?php echo esc_html( sprintf( '[%s] %s (#%d)', $rp_label, $rp->post_title, $rp->ID ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<?php if ( $editing_post ) : ?>
				<a href="<?php echo esc_url( UrbanCareProject_Post_Studio::edit_url( 0 ) ); ?>" class="button">
					+ <?php esc_html_e( 'New Post', 'urbancareproject' ); ?>
				</a>
				<a href="<?php echo esc_url( get_edit_post_link( $editing_post->ID ) ); ?>" class="button" target="_blank">
					<?php esc_html_e( 'Classic WP Editor ↗', 'urbancareproject' ); ?>
				</a>
			<?php endif; ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=urbancare-featured-grid' ) ); ?>" class="button">
				<?php esc_html_e( 'Featured Grid', 'urbancareproject' ); ?>
			</a>
		</div>
	</div>

	<hr class="wp-header-end" />

	<?php if ( 'success' === $status_flag ) : ?>
		<div class="notice notice-success is-dismissible ucp-studio-notice">
			<p>
				<?php if ( $reclassified && isset( UrbanCareProject_Post_Studio::STUDIO_TYPES[ $old_type_key ], UrbanCareProject_Post_Studio::STUDIO_TYPES[ $new_type_key ] ) ) : ?>
					<strong><?php esc_html_e( 'Post reclassified and published!', 'urbancareproject' ); ?></strong>
					<?php
					echo esc_html(
						sprintf(
							__( 'Moved safely from %1$s to %2$s (Post #%3$d preserved with its slug, content, gallery, and Featured Grid slot). Next.js on-demand revalidation triggered.', 'urbancareproject' ),
							UrbanCareProject_Post_Studio::STUDIO_TYPES[ $old_type_key ]['label'],
							UrbanCareProject_Post_Studio::STUDIO_TYPES[ $new_type_key ]['label'],
							$post_id
						)
					);
					?>
				<?php else : ?>
					<strong><?php esc_html_e( 'Post saved successfully!', 'urbancareproject' ); ?></strong>
					<?php esc_html_e( 'All fields, taxonomies, and Featured Grid settings have been updated and Vercel on-demand revalidation was triggered.', 'urbancareproject' ); ?>
				<?php endif; ?>
			</p>
		</div>
	<?php elseif ( 'error' === $status_flag ) : ?>
		<div class="notice notice-error is-dismissible ucp-studio-notice">
			<p><?php echo esc_html( $status_msg ? $status_msg : __( 'Could not save the post. Please check required fields.', 'urbancareproject' ) ); ?></p>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="ucp-unified-studio-form" class="ucp-studio-form">
		<input type="hidden" name="action" value="ucp_save_unified_post" />
		<input type="hidden" name="ucp_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
		<input type="hidden" name="ucp_themes_present" value="1" />
		<input type="hidden" name="ucp_timing_present" value="1" />
		<input type="hidden" name="ucp_pub_team_present" value="1" />
		<?php wp_nonce_field( UrbanCareProject_Post_Studio::NONCE_ACTION, UrbanCareProject_Post_Studio::NONCE_NAME ); ?>

		<!-- STEP 1: Dynamic Post-Type Selector -->
		<section class="ucp-studio-card-section">
			<div class="ucp-studio-section-head">
				<span class="ucp-studio-step">STEP 01</span>
				<h2><?php esc_html_e( 'Choose Content Classification', 'urbancareproject' ); ?></h2>
				<p class="description">
					<?php
					echo $editing_post
						? esc_html__( 'Switch cards below to safely reclassify this post into another section without losing your title, narrative, gallery, or Featured Grid placement.', 'urbancareproject' )
						: esc_html__( 'Select where this post belongs. Form fields below will adapt automatically while keeping all shared inputs intact.', 'urbancareproject' );
					?>
				</p>
			</div>

			<div class="ucp-type-cards" role="radiogroup" aria-label="<?php esc_attr_e( 'Content classification', 'urbancareproject' ); ?>">
				<?php foreach ( UrbanCareProject_Post_Studio::STUDIO_TYPES as $type_key => $type_def ) : ?>
					<label class="ucp-type-card<?php echo $initial_type === $type_key ? ' is-selected' : ''; ?>" data-ucp-type-card="<?php echo esc_attr( $type_key ); ?>" style="--ucp-accent: <?php echo esc_attr( $type_def['color'] ); ?>;">
						<input
							type="radio"
							name="ucp_studio_type"
							value="<?php echo esc_attr( $type_key ); ?>"
							<?php checked( $initial_type, $type_key ); ?>
							data-ucp-type-radio
						/>
						<span class="ucp-type-card__bar"></span>
						<span class="ucp-type-card__head">
							<strong><?php echo esc_html( $type_def['label'] ); ?></strong>
							<?php if ( $editing_post && $initial_type === $type_key ) : ?>
								<span class="ucp-type-card__current"><?php esc_html_e( 'Current', 'urbancareproject' ); ?></span>
							<?php endif; ?>
						</span>
						<span class="ucp-type-card__route"><?php echo esc_html( $type_def['route'] ); ?></span>
						<span class="ucp-type-card__desc"><?php echo esc_html( $type_def['description'] ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>

			<?php if ( $editing_post ) : ?>
				<div class="ucp-reclassify-banner" data-ucp-reclassify-banner hidden>
					<strong><?php esc_html_e( 'Reclassification Ready:', 'urbancareproject' ); ?></strong>
					<span data-ucp-reclassify-text></span>
				</div>
			<?php endif; ?>
		</section>

		<div class="ucp-studio-grid">
			<!-- MAIN COLUMN -->
			<div class="ucp-studio-main">
				<!-- SHARED EDITORIAL FIELDS (Always Visible) -->
				<section class="ucp-studio-panel">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">STEP 02</span>
						<h2><?php esc_html_e( 'Core Editorial Content', 'urbancareproject' ); ?></h2>
					</div>

					<div class="ucp-field-group">
						<label for="ucp_post_title" class="ucp-field-label" data-ucp-title-label>
							<?php echo 'publication' === $initial_type ? esc_html__( 'Full Bibliographic Citation / Publication Title', 'urbancareproject' ) : esc_html__( 'Post Title', 'urbancareproject' ); ?>
							<span class="ucp-required">*</span>
						</label>
						<input
							type="text"
							id="ucp_post_title"
							name="ucp_post_title"
							class="widefat ucp-title-input"
							required
							value="<?php echo esc_attr( $post_title ); ?>"
							placeholder="<?php esc_attr_e( 'Enter the complete title or citation...', 'urbancareproject' ); ?>"
							data-ucp-title-input
						/>
					</div>

					<div class="ucp-field-group">
						<label for="ucp_post_content" class="ucp-field-label">
							<?php esc_html_e( 'Verbatim Narrative / Body Copy', 'urbancareproject' ); ?>
						</label>
						<p class="description" style="margin-top: 0;">
							<?php esc_html_e( 'Clean paste is enabled to strip messy Word/Google Docs formatting while preserving headings, lists, and blockquotes.', 'urbancareproject' ); ?>
						</p>
						<?php
						wp_editor(
							$post_content,
							'ucp_post_content',
							array(
								'textarea_name' => 'ucp_post_content',
								'textarea_rows' => 12,
								'media_buttons' => true,
								'tinymce'       => array(
									'paste_as_text' => true,
								),
							)
						);
						?>
					</div>

					<div class="ucp-field-group">
						<label for="ucp_post_excerpt" class="ucp-field-label">
							<?php esc_html_e( 'Excerpt / Short Summary', 'urbancareproject' ); ?>
						</label>
						<textarea
							id="ucp_post_excerpt"
							name="ucp_post_excerpt"
							class="widefat"
							rows="3"
							placeholder="<?php esc_attr_e( 'Concise unabridged summary displayed on cards, archives, and the Homepage Featured Grid...', 'urbancareproject' ); ?>"
						><?php echo esc_textarea( $post_excerpt ); ?></textarea>
					</div>
				</section>

				<!-- CONDITIONAL: DIRECT PAGE GALLERY (Field Stories, Project Activity, Citizens & Science) -->
				<section class="ucp-studio-panel" data-studio-types="field_story,activity,citizen_science">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">MEDIA</span>
						<h2><?php esc_html_e( 'Direct Page Gallery & Image Deduplication', 'urbancareproject' ); ?></h2>
					</div>

					<div class="ucp-activity-photo-prompt" data-ucp-activity-photo-prompt data-studio-types="activity">
						<span data-ucp-activity-photo-status></span>
					</div>

					<p class="description">
						<?php esc_html_e( 'Stored in _ucp_gallery_ids. Images already used on the Home Hero Slideshow are flagged automatically to prevent visual duplication.', 'urbancareproject' ); ?>
					</p>

					<div class="ucp-studio-gallery" data-ucp-studio-gallery>
						<input
							type="hidden"
							name="_ucp_gallery_ids"
							value="<?php echo esc_attr( implode( ',', $gallery_ids ) ); ?>"
							data-ucp-studio-gallery-ids
						/>
						<div class="ucp-studio-gallery__list" data-ucp-studio-gallery-list>
							<?php foreach ( $gallery_ids as $img_id ) :
								$thumb_url = wp_get_attachment_image_url( $img_id, 'medium' );
								if ( ! $thumb_url ) {
									continue;
								}
								$in_hero    = in_array( $img_id, $hero_ids, true );
								$other_uses = isset( $usage_map[ $img_id ]['others'] ) ? $usage_map[ $img_id ]['others'] : array();
							?>
								<div class="ucp-studio-gallery__item<?php echo $in_hero ? ' is-hero-dup' : ''; ?>" data-ucp-gallery-item data-id="<?php echo esc_attr( $img_id ); ?>">
									<img src="<?php echo esc_url( $thumb_url ); ?>" alt="" />
									<div class="ucp-studio-gallery__badges">
										<?php if ( $in_hero ) : ?>
											<span class="ucp-dedup-badge ucp-dedup-badge--danger" title="<?php esc_attr_e( 'This image is already used on the Home Hero Slideshow.', 'urbancareproject' ); ?>">
												&#9888; <?php esc_html_e( 'Home Hero Slideshow', 'urbancareproject' ); ?>
											</span>
										<?php elseif ( ! empty( $other_uses ) ) : ?>
											<span class="ucp-dedup-badge ucp-dedup-badge--warn" title="<?php echo esc_attr( implode( ', ', $other_uses ) ); ?>">
												<?php echo esc_html( sprintf( _n( 'Used in %d other post', 'Used in %d other posts', count( $other_uses ), 'urbancareproject' ), count( $other_uses ) ) ); ?>
											</span>
										<?php else : ?>
											<span class="ucp-dedup-badge ucp-dedup-badge--ok">
												&#10003; <?php esc_html_e( 'Unique', 'urbancareproject' ); ?>
											</span>
										<?php endif; ?>
									</div>
									<div class="ucp-studio-gallery__controls">
										<button type="button" class="button-link" data-ucp-gal-up><?php esc_html_e( 'Earlier', 'urbancareproject' ); ?></button>
										<button type="button" class="button-link" data-ucp-gal-down><?php esc_html_e( 'Later', 'urbancareproject' ); ?></button>
										<button type="button" class="button-link-delete" data-ucp-gal-remove><?php esc_html_e( 'Remove', 'urbancareproject' ); ?></button>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
						<button type="button" class="button button-secondary" data-ucp-studio-gallery-add>
							+ <?php esc_html_e( 'Choose Gallery Images', 'urbancareproject' ); ?>
						</button>
					</div>
				</section>

				<!-- CONDITIONAL: FIELD STORIES AUDIO & VIDEO -->
				<section class="ucp-studio-panel" data-studio-types="field_story">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">FIELD MEDIA</span>
						<h2><?php esc_html_e( 'Field Audio, Transcript & Geolocated Video', 'urbancareproject' ); ?></h2>
					</div>

					<div class="ucp-field-row-2">
						<div class="ucp-field-group">
							<label class="ucp-field-label"><?php esc_html_e( 'Field Audio File (.mp3 / .wav)', 'urbancareproject' ); ?></label>
							<div class="ucp-media-picker" data-ucp-audio-picker>
								<input type="hidden" name="_ucp_audio_attachment_id" value="<?php echo esc_attr( $audio_id ); ?>" data-ucp-audio-id />
								<div class="ucp-audio-preview" data-ucp-audio-preview>
									<?php if ( $audio_url ) : ?>
										<div class="ucp-file-chip"><?php echo esc_html( $audio_filename ); ?></div>
										<audio controls preload="metadata" src="<?php echo esc_url( $audio_url ); ?>" style="width:100%;margin-top:6px;"></audio>
									<?php endif; ?>
								</div>
								<div class="ucp-media-picker__actions">
									<button type="button" class="button" data-ucp-audio-select><?php esc_html_e( 'Upload / Choose Audio', 'urbancareproject' ); ?></button>
									<button type="button" class="button-link-delete" data-ucp-audio-remove<?php echo $audio_id ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'urbancareproject' ); ?></button>
								</div>
							</div>
						</div>

						<div class="ucp-field-group">
							<label for="_ucp_video_url" class="ucp-field-label"><?php esc_html_e( 'Geolocated Video URL (YouTube / Vimeo)', 'urbancareproject' ); ?></label>
							<input
								type="url"
								id="_ucp_video_url"
								name="_ucp_video_url"
								class="widefat"
								value="<?php echo esc_attr( $video_url ); ?>"
								placeholder="https://www.youtube.com/watch?v=... or https://vimeo.com/..."
							/>
							<p class="description"><?php esc_html_e( 'Paste a YouTube or Vimeo link for field video evidence.', 'urbancareproject' ); ?></p>
						</div>
					</div>

					<div class="ucp-field-group">
						<label for="_ucp_audio_transcript" class="ucp-field-label"><?php esc_html_e( 'Audio Transcript / Caption', 'urbancareproject' ); ?></label>
						<textarea
							id="_ucp_audio_transcript"
							name="_ucp_audio_transcript"
							class="widefat"
							rows="3"
							placeholder="<?php esc_attr_e( 'Transcript, speaker context, or field recording caption...', 'urbancareproject' ); ?>"
						><?php echo esc_textarea( $audio_transcript ); ?></textarea>
					</div>

					<div class="ucp-field-row-2">
						<div class="ucp-field-group">
							<label for="_ucp_creator_credit" class="ucp-field-label"><?php esc_html_e( 'Photographer / Creator Credit', 'urbancareproject' ); ?></label>
							<input type="text" id="_ucp_creator_credit" name="_ucp_creator_credit" class="widefat" value="<?php echo esc_attr( $creator_credit ); ?>" />
						</div>
						<div class="ucp-field-group">
							<label for="_ucp_closing_statement" class="ucp-field-label"><?php esc_html_e( 'Closing Statement (Optional)', 'urbancareproject' ); ?></label>
							<input type="text" id="_ucp_closing_statement" name="_ucp_closing_statement" class="widefat" value="<?php echo esc_attr( $closing_stmt ); ?>" />
						</div>
					</div>
				</section>

				<!-- CONDITIONAL: CITIZENS AND SCIENCE SUB-CATEGORY -->
				<section class="ucp-studio-panel" data-studio-types="citizen_science">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">CITIZENS &amp; SCIENCE</span>
						<h2><?php esc_html_e( 'Participatory Classification', 'urbancareproject' ); ?></h2>
					</div>

					<div class="ucp-field-group">
						<label for="_ucp_citizen_science_category" class="ucp-field-label"><?php esc_html_e( 'Activity Sub-Category', 'urbancareproject' ); ?></label>
						<select id="_ucp_citizen_science_category" name="_ucp_citizen_science_category" class="widefat">
							<?php foreach ( UrbanCareProject_Metadata::citizen_science_categories() as $cat_key => $cat_label ) : ?>
								<option value="<?php echo esc_attr( $cat_key ); ?>" <?php selected( $cs_category, $cat_key ); ?>>
									<?php echo esc_html( $cat_label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'Automatically tags this post with citizen-science in ucp_activity_type so it surfaces cleanly on /activities and /wp-json/urbancare/v1/citizen-science.', 'urbancareproject' ); ?>
						</p>
					</div>
				</section>

				<!-- CONDITIONAL: STUDY SITE & GEOLOCATION (Field Stories, Citizens & Science, Project Activity) -->
				<section class="ucp-studio-panel" data-studio-types="field_story,citizen_science,activity">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">SPATIAL</span>
						<h2 data-ucp-site-heading><?php esc_html_e( 'Study Site & Geolocation', 'urbancareproject' ); ?></h2>
					</div>

					<div class="ucp-field-row-2">
						<div class="ucp-field-group">
							<label for="ucp_study_site_id" class="ucp-field-label" data-ucp-site-label>
								<?php esc_html_e( 'Study Site Selector', 'urbancareproject' ); ?>
							</label>
							<select id="ucp_study_site_id" name="ucp_study_site_id" class="widefat" data-ucp-study-site-select>
								<option value="0"><?php esc_html_e( '— Select Study Site / School Marker —', 'urbancareproject' ); ?></option>
								<?php foreach ( $study_sites as $site ) : ?>
									<option
										value="<?php echo esc_attr( $site['id'] ); ?>"
										data-location="<?php echo esc_attr( $site['location'] ); ?>"
										data-lat="<?php echo esc_attr( $site['lat'] ); ?>"
										data-lng="<?php echo esc_attr( $site['lng'] ); ?>"
										<?php selected( $primary_site_id, (int) $site['id'] ); ?>
									>
										<?php echo esc_html( $site['title'] . ( $site['location'] && $site['location'] !== $site['title'] ? ' — ' . $site['location'] : '' ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="ucp-field-group">
							<label for="_ucp_location" class="ucp-field-label"><?php esc_html_e( 'Location Display Label (Shown on Homepage Grid)', 'urbancareproject' ); ?></label>
							<input
								type="text"
								id="_ucp_location"
								name="_ucp_location"
								class="widefat"
								value="<?php echo esc_attr( $location_val ); ?>"
								placeholder="e.g. Noonkopir, Kitengela"
								data-ucp-location-input
							/>
						</div>
					</div>

					<div class="ucp-field-row-2" data-studio-types="field_story,citizen_science">
						<div class="ucp-field-group">
							<label for="_ucp_latitude" class="ucp-field-label"><?php esc_html_e( 'Latitude (Optional)', 'urbancareproject' ); ?></label>
							<input type="number" step="any" id="_ucp_latitude" name="_ucp_latitude" class="widefat" value="<?php echo esc_attr( $latitude_val ); ?>" placeholder="-1.4731" data-ucp-lat-input />
						</div>
						<div class="ucp-field-group">
							<label for="_ucp_longitude" class="ucp-field-label"><?php esc_html_e( 'Longitude (Optional)', 'urbancareproject' ); ?></label>
							<input type="number" step="any" id="_ucp_longitude" name="_ucp_longitude" class="widefat" value="<?php echo esc_attr( $longitude_val ); ?>" placeholder="36.9602" data-ucp-lng-input />
						</div>
					</div>
				</section>

				<!-- CONDITIONAL: ACTIVITY TIMING (Project Activity & Citizens & Science) -->
				<section class="ucp-studio-panel" data-studio-types="activity,citizen_science">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">TIMELINE</span>
						<h2><?php esc_html_e( 'Activity Schedule', 'urbancareproject' ); ?></h2>
					</div>
					<div class="ucp-field-row-3">
						<div class="ucp-field-group">
							<label for="_ucp_start_date" class="ucp-field-label"><?php esc_html_e( 'Start Date', 'urbancareproject' ); ?></label>
							<input type="date" id="_ucp_start_date" name="_ucp_start_date" class="widefat" value="<?php echo esc_attr( $start_date ); ?>" />
						</div>
						<div class="ucp-field-group">
							<label for="_ucp_end_date" class="ucp-field-label"><?php esc_html_e( 'End Date', 'urbancareproject' ); ?></label>
							<input type="date" id="_ucp_end_date" name="_ucp_end_date" class="widefat" value="<?php echo esc_attr( $end_date ); ?>" />
						</div>
						<div class="ucp-field-group ucp-field-group--checkbox">
							<label>
								<input type="checkbox" name="_ucp_ongoing" value="1" <?php checked( $is_ongoing ); ?> />
								<strong><?php esc_html_e( 'Ongoing Programme', 'urbancareproject' ); ?></strong>
							</label>
						</div>
					</div>
				</section>

				<!-- CONDITIONAL: PUBLICATION METADATA -->
				<section class="ucp-studio-panel" data-studio-types="publication">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">PUBLICATION</span>
						<h2><?php esc_html_e( 'Bibliographic Metadata, Authors & PDF', 'urbancareproject' ); ?></h2>
					</div>

					<div class="ucp-field-row-2">
						<div class="ucp-field-group">
							<label for="ucp_pub_team_ids" class="ucp-field-label"><?php esc_html_e( 'Urban Care Team Authors', 'urbancareproject' ); ?></label>
							<input type="search" class="widefat ucp-inline-filter" placeholder="<?php esc_attr_e( 'Filter team members...', 'urbancareproject' ); ?>" data-ucp-team-filter />
							<div class="ucp-checklist-box" data-ucp-team-list>
								<?php foreach ( $team_members as $member ) : ?>
									<label class="ucp-check-row" data-search-text="<?php echo esc_attr( strtolower( $member->post_title ) ); ?>">
										<input
											type="checkbox"
											name="_ucp_related_team_ids[]"
											value="<?php echo esc_attr( $member->ID ); ?>"
											<?php checked( in_array( (int) $member->ID, $pub_team_ids, true ) ); ?>
										/>
										<span><?php echo esc_html( $member->post_title ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</div>

						<div class="ucp-field-group">
							<label for="_ucp_author_display" class="ucp-field-label"><?php esc_html_e( 'External Co-Authors / Full Author Line', 'urbancareproject' ); ?></label>
							<input
								type="text"
								id="_ucp_author_display"
								name="_ucp_author_display"
								class="widefat"
								value="<?php echo esc_attr( $pub_authors ); ?>"
								placeholder="e.g. Bon, B., Njogu, P. M., &amp; External Co-Author"
							/>

							<div class="ucp-field-row-2" style="margin-top:14px;">
								<div>
									<label for="_ucp_publication_year" class="ucp-field-label"><?php esc_html_e( 'Publication Year', 'urbancareproject' ); ?></label>
									<input
										type="number"
										id="_ucp_publication_year"
										name="_ucp_publication_year"
										class="widefat"
										min="1900"
										max="<?php echo esc_attr( (int) gmdate( 'Y' ) + 2 ); ?>"
										value="<?php echo esc_attr( $pub_year ? $pub_year : '' ); ?>"
										placeholder="<?php echo esc_attr( gmdate( 'Y' ) ); ?>"
									/>
								</div>
								<div>
									<label for="_ucp_publication_type" class="ucp-field-label"><?php esc_html_e( 'Publication Type', 'urbancareproject' ); ?></label>
									<select id="_ucp_publication_type" name="_ucp_publication_type" class="widefat">
										<?php foreach ( UrbanCareProject_Metadata::publication_types() as $pt_key => $pt_label ) : ?>
											<option value="<?php echo esc_attr( $pt_key ); ?>" <?php selected( $pub_type, $pt_key ); ?>>
												<?php echo esc_html( $pt_label ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>

							<div style="margin-top:14px;">
								<label for="_ucp_journal" class="ucp-field-label"><?php esc_html_e( 'Journal / Publisher', 'urbancareproject' ); ?></label>
								<input
									type="text"
									id="_ucp_journal"
									name="_ucp_journal"
									class="widefat"
									value="<?php echo esc_attr( $pub_journal ); ?>"
									placeholder="e.g. Urban Studies, IRD Editions"
								/>
							</div>
						</div>
					</div>

					<div class="ucp-field-row-2">
						<div class="ucp-field-group">
							<label for="_ucp_doi_url" class="ucp-field-label"><?php esc_html_e( 'DOI / External Publication URL', 'urbancareproject' ); ?></label>
							<input
								type="url"
								id="_ucp_doi_url"
								name="_ucp_doi_url"
								class="widefat"
								value="<?php echo esc_attr( $pub_doi_url ); ?>"
								placeholder="https://doi.org/10.xxxx/..."
							/>
						</div>

						<div class="ucp-field-group">
							<label class="ucp-field-label"><?php esc_html_e( 'Optional PDF Document Upload', 'urbancareproject' ); ?></label>
							<div class="ucp-media-picker" data-ucp-pdf-picker>
								<input type="hidden" name="_ucp_pdf_attachment_id" value="<?php echo esc_attr( $pub_pdf_id ); ?>" data-ucp-pdf-id />
								<div class="ucp-pdf-preview" data-ucp-pdf-preview>
									<?php if ( $pub_pdf_url ) : ?>
										<a href="<?php echo esc_url( $pub_pdf_url ); ?>" target="_blank" class="ucp-file-chip">
											&#128196; <?php echo esc_html( $pub_pdf_name ); ?> ↗
										</a>
									<?php endif; ?>
								</div>
								<div class="ucp-media-picker__actions">
									<button type="button" class="button" data-ucp-pdf-select><?php esc_html_e( 'Upload / Choose PDF', 'urbancareproject' ); ?></button>
									<button type="button" class="button-link-delete" data-ucp-pdf-remove<?php echo $pub_pdf_id ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'urbancareproject' ); ?></button>
								</div>
							</div>
						</div>
					</div>
				</section>
			</div>

			<!-- SIDEBAR COLUMN -->
			<aside class="ucp-studio-sidebar">
				<!-- PUBLISHING & FEATURED GRID -->
				<section class="ucp-studio-panel ucp-studio-panel--sticky">
					<h3><?php esc_html_e( 'Publishing & Homepage Grid', 'urbancareproject' ); ?></h3>

					<div class="ucp-field-group">
						<label for="ucp_post_status" class="ucp-field-label"><?php esc_html_e( 'Status', 'urbancareproject' ); ?></label>
						<select id="ucp_post_status" name="ucp_post_status" class="widefat">
							<option value="publish" <?php selected( $post_status, 'publish' ); ?>><?php esc_html_e( 'Published (Live on Next.js)', 'urbancareproject' ); ?></option>
							<option value="draft" <?php selected( $post_status, 'draft' ); ?>><?php esc_html_e( 'Draft (Hidden)', 'urbancareproject' ); ?></option>
							<option value="pending" <?php selected( $post_status, 'pending' ); ?>><?php esc_html_e( 'Pending Review', 'urbancareproject' ); ?></option>
						</select>
					</div>

					<div class="ucp-featured-toggle-box">
						<label>
							<input type="checkbox" name="ucp_in_featured_grid" value="1" <?php checked( $is_in_featured ); ?> />
							<span>
								<strong><?php esc_html_e( 'Feature on Homepage Grid', 'urbancareproject' ); ?></strong>
								<small>
									<?php
									if ( $is_in_featured ) {
										echo esc_html( sprintf( __( 'Currently active at slot #%02d in urbancare-featured-grid.', 'urbancareproject' ), $featured_grid_pos + 1 ) );
									} else {
										esc_html_e( 'Adds this post directly to the Forensic Architecture homepage grid.', 'urbancareproject' );
									}
									?>
								</small>
							</span>
						</label>
					</div>

					<div class="ucp-submit-wrap">
						<button type="submit" class="button button-primary button-hero ucp-submit-btn" data-ucp-submit-btn>
							<?php echo $editing_post ? esc_html__( 'Save & Revalidate Post', 'urbancareproject' ) : esc_html__( 'Publish Unified Post', 'urbancareproject' ); ?>
						</button>
						<p class="description" style="text-align:center;margin-top:8px;">
							<?php esc_html_e( 'Automatically triggers Vercel on-demand revalidation.', 'urbancareproject' ); ?>
						</p>
					</div>
				</section>

				<!-- LEAD / FEATURED IMAGE -->
				<section class="ucp-studio-panel">
					<h3><?php esc_html_e( 'Lead / Featured Image', 'urbancareproject' ); ?></h3>
					<p class="description"><?php esc_html_e( 'Used as the card thumbnail on the Homepage Featured Grid and page hero.', 'urbancareproject' ); ?></p>
					<div class="ucp-lead-image" data-ucp-lead-image>
						<input type="hidden" name="ucp_featured_image_id" value="<?php echo esc_attr( $featured_image_id ); ?>" data-ucp-lead-id />
						<div class="ucp-lead-image__preview" data-ucp-lead-preview>
							<?php if ( $featured_img_url ) : ?>
								<img src="<?php echo esc_url( $featured_img_url ); ?>" alt="" />
							<?php endif; ?>
						</div>
						<div class="ucp-lead-image__badge" data-ucp-lead-badge>
							<?php if ( $featured_image_id && in_array( $featured_image_id, $hero_ids, true ) ) : ?>
								<span class="ucp-dedup-badge ucp-dedup-badge--danger">&#9888; <?php esc_html_e( 'Used in Home Hero Slideshow', 'urbancareproject' ); ?></span>
							<?php elseif ( $featured_image_id ) : ?>
								<span class="ucp-dedup-badge ucp-dedup-badge--ok">&#10003; <?php esc_html_e( 'Not on Home Hero', 'urbancareproject' ); ?></span>
							<?php endif; ?>
						</div>
						<div class="ucp-media-picker__actions">
							<button type="button" class="button" data-ucp-lead-select><?php esc_html_e( 'Choose Lead Image', 'urbancareproject' ); ?></button>
							<button type="button" class="button-link-delete" data-ucp-lead-remove<?php echo $featured_image_id ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'urbancareproject' ); ?></button>
						</div>
					</div>
				</section>

				<!-- THEME TAXONOMY SELECTOR -->
				<section class="ucp-studio-panel" data-studio-types="activity,citizen_science,field_story">
					<h3><?php esc_html_e( 'Research Theme (ucp_theme)', 'urbancareproject' ); ?></h3>
					<p class="description"><?php esc_html_e( 'Sets the FOCUS tag underneath Homepage Featured Grid cards and filters archive views.', 'urbancareproject' ); ?></p>
					<div class="ucp-theme-pills">
						<?php foreach ( $theme_options as $theme_slug => $theme_name ) : ?>
							<label class="ucp-theme-pill">
								<input
									type="checkbox"
									name="ucp_themes[]"
									value="<?php echo esc_attr( $theme_slug ); ?>"
									<?php checked( in_array( $theme_slug, $assigned_themes, true ) ); ?>
								/>
								<span><?php echo esc_html( $theme_name ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</section>
			</aside>
		</div>
	</form>
</div>
