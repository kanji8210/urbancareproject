<?php
/**
 * Custom Urban Care Editorial & Record Form (replaces default WP editor for all Urban Care CPTs).
 *
 * @package UrbanCareProject
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'edit_posts' ) ) {
	wp_die( esc_html__( 'You do not have permission to access this page.', 'urbancareproject' ) );
}

$all_types    = UrbanCareProject_Post_Studio::all_types();
$post_id      = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$editing_post = $post_id > 0 ? get_post( $post_id ) : null;

if ( $post_id > 0 && ( ! $editing_post || ! in_array( $editing_post->post_type, UrbanCareProject_Post_Studio::SUPPORTED_POST_TYPES, true ) ) ) {
	$editing_post = null;
	$post_id      = 0;
}

$requested_mode    = isset( $_GET['mode'] ) ? sanitize_key( $_GET['mode'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$initial_type      = $editing_post
	? UrbanCareProject_Post_Studio::detect_studio_type( $editing_post )
	: ( isset( $all_types[ $requested_mode ] ) ? $requested_mode : 'field_story' );
$is_reclassifiable = isset( UrbanCareProject_Post_Studio::STUDIO_TYPES[ $initial_type ] );
$active_type_def   = isset( $all_types[ $initial_type ] ) ? $all_types[ $initial_type ] : UrbanCareProject_Post_Studio::STUDIO_TYPES['field_story'];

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
$featured_grid_ids = array_values( array_filter( array_map( 'absint', $featured_grid_ids ) ) );
$featured_grid_pos = $post_id > 0 ? array_search( $post_id, $featured_grid_ids, true ) : false;
$is_in_featured    = false !== $featured_grid_pos;

// Gallery & deduplication.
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

// Field Story fields.
$audio_id         = $editing_post ? absint( get_post_meta( $editing_post->ID, '_ucp_audio_attachment_id', true ) ) : 0;
$audio_url        = $audio_id ? wp_get_attachment_url( $audio_id ) : '';
$audio_filename   = $audio_url ? wp_basename( $audio_url ) : '';
$audio_transcript = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_audio_transcript', true ) : '';
$video_url        = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_video_url', true ) : '';
$creator_credit   = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_creator_credit', true ) : '';
$closing_stmt     = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_closing_statement', true ) : '';

// Activity & Citizens and Science.
$start_date  = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_start_date', true ) : '';
$end_date    = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_end_date', true ) : '';
$is_ongoing  = $editing_post ? (bool) get_post_meta( $editing_post->ID, '_ucp_ongoing', true ) : false;
$cs_category = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_citizen_science_category', true ) : '';

// Themes.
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

// Publication fields.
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

// Study Site fields.
$site_location_name = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_location_name', true ) : '';
$site_category      = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_site_category', true ) : '';
$site_verified      = $editing_post ? (bool) get_post_meta( $editing_post->ID, '_ucp_coordinates_verified', true ) : true;

// Team Member fields.
$team_role        = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_role', true ) : '';
$team_affiliation = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_institutional_affiliation', true ) : '';
$team_email       = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_public_email', true ) : '';
$team_show_email  = $editing_post ? (bool) get_post_meta( $editing_post->ID, '_ucp_show_email', true ) : false;
$team_orcid       = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_orcid_url', true ) : '';
$team_scholar     = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_google_scholar_url', true ) : '';
$team_rg          = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_researchgate_url', true ) : '';
$team_portfolio   = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_portfolio_url', true ) : '';
$team_linkedin    = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_linkedin_url', true ) : '';
$team_order       = $editing_post ? (int) get_post_meta( $editing_post->ID, '_ucp_display_order', true ) : 0;

// Partner fields.
$partner_type    = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_partner_type', true ) : 'institutional';
$partner_role    = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_project_role', true ) : '';
$partner_about   = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_about', true ) : '';
$partner_website = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_website_url', true ) : '';
$partner_logo_id = $editing_post ? absint( get_post_meta( $editing_post->ID, '_ucp_media_id', true ) ) : 0;
$partner_logo_url = $partner_logo_id ? wp_get_attachment_image_url( $partner_logo_id, 'medium' ) : '';

// Editorial Page & Project fields.
$page_eyebrow       = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_hero_eyebrow', true ) : '';
$page_cta_label     = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_hero_cta_label', true ) : '';
$page_cta_url       = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_hero_cta_url', true ) : '';
$page_seo_title     = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_seo_title', true ) : '';
$page_seo_desc      = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_seo_description', true ) : '';
$page_rel_galleries = $editing_post ? get_post_meta( $editing_post->ID, '_ucp_related_gallery_ids', true ) : array();
$page_rel_galleries = is_array( $page_rel_galleries ) ? array_values( array_filter( array_map( 'absint', $page_rel_galleries ) ) ) : array();

$proj_funding       = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_funding_statement', true ) : '';
$proj_objectives    = $editing_post ? get_post_meta( $editing_post->ID, '_ucp_objectives', true ) : array();
$proj_objectives    = is_array( $proj_objectives ) ? implode( "\n", $proj_objectives ) : (string) $proj_objectives;
$proj_methodology   = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_methodology_summary', true ) : '';
$proj_participation = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_participation_summary', true ) : '';
$proj_study_area    = $editing_post ? (string) get_post_meta( $editing_post->ID, '_ucp_study_area_overview', true ) : '';

// Lookups.
$study_sites  = UrbanCareProject_Post_Studio::get_study_sites_data();
$team_members = get_posts( array( 'post_type' => 'ucp_team', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
$all_galleries = get_posts( array( 'post_type' => 'ucp_gallery', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
$recent_posts = get_posts( array( 'post_type' => UrbanCareProject_Post_Studio::SUPPORTED_POST_TYPES, 'post_status' => array( 'publish', 'draft', 'pending' ), 'posts_per_page' => 150, 'orderby' => 'modified', 'order' => 'DESC' ) );

// Live visual editor launch URL for this post.
$frontend_url    = untrailingslashit( (string) get_option( 'ucp_nextjs_url', '' ) );
$live_route      = ( $editing_post && class_exists( 'UrbanCareProject_Visual_Editor' ) ) ? UrbanCareProject_Visual_Editor::route_for_post( $editing_post ) : '/';
$visual_edit_url = ( $editing_post && $frontend_url && class_exists( 'UrbanCareProject_Visual_Editor' ) && UrbanCareProject_Visual_Editor::is_authorized_editor( wp_get_current_user() ) )
	? UrbanCareProject_Visual_Editor::launch_url( $live_route, $editing_post->ID )
	: '';
$preview_url     = ( $editing_post && $frontend_url ) ? $frontend_url . $live_route : '';
$list_table_url  = admin_url( 'edit.php?post_type=' . $active_type_def['post_type'] );

// Status banner.
$status_flag  = isset( $_GET['ucp_studio_status'] ) ? sanitize_key( $_GET['ucp_studio_status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$status_msg   = isset( $_GET['ucp_studio_msg'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['ucp_studio_msg'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$reclassified = ! empty( $_GET['ucp_studio_reclassified'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$old_type_key = isset( $_GET['ucp_studio_old_type'] ) ? sanitize_key( $_GET['ucp_studio_old_type'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$new_type_key = isset( $_GET['ucp_studio_new_type'] ) ? sanitize_key( $_GET['ucp_studio_new_type'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>

<div class="wrap ucp-studio-wrap" data-ucp-studio data-initial-type="<?php echo esc_attr( $initial_type ); ?>" data-editing-id="<?php echo esc_attr( $post_id ); ?>">
	<div class="ucp-studio-topbar">
		<div>
			<p class="ucp-studio-eyebrow">[ URBAN CARE &bull; CUSTOM EDITORIAL FORM ]</p>
			<h1 class="wp-heading-inline">
				<?php
				echo $editing_post
					? esc_html( sprintf( __( 'Edit %1$s #%2$d: %3$s', 'urbancareproject' ), $active_type_def['label'], $editing_post->ID, $editing_post->post_title ) )
					: esc_html( sprintf( __( 'Create New %s', 'urbancareproject' ), $active_type_def['label'] ) );
				?>
			</h1>
		</div>
		<div class="ucp-studio-topbar-actions">
			<label for="ucp-quick-jump" class="screen-reader-text"><?php esc_html_e( 'Open an existing Urban Care record', 'urbancareproject' ); ?></label>
			<select id="ucp-quick-jump" class="ucp-studio-jump" data-ucp-quick-jump>
				<option value="<?php echo esc_url( UrbanCareProject_Post_Studio::edit_url( 0 ) ); ?>">
					<?php esc_html_e( '— Jump to any Urban Care record —', 'urbancareproject' ); ?>
				</option>
				<?php foreach ( $recent_posts as $rp ) :
					$rp_type  = UrbanCareProject_Post_Studio::detect_studio_type( $rp );
					$rp_label = isset( $all_types[ $rp_type ]['label'] ) ? $all_types[ $rp_type ]['label'] : $rp->post_type;
				?>
					<option value="<?php echo esc_url( UrbanCareProject_Post_Studio::edit_url( $rp->ID ) ); ?>" <?php selected( $post_id, (int) $rp->ID ); ?>>
						<?php echo esc_html( sprintf( '[%s] %s (#%d)', $rp_label, $rp->post_title, $rp->ID ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<a href="<?php echo esc_url( $list_table_url ); ?>" class="button">
				&larr; <?php echo esc_html( sprintf( __( 'All %s', 'urbancareproject' ), $active_type_def['label'] ) ); ?>
			</a>
			<?php if ( $editing_post && ! in_array( $initial_type, array( 'page', 'project' ), true ) ) : ?>
				<a href="<?php echo esc_url( UrbanCareProject_Post_Studio::create_url( $initial_type ) ); ?>" class="button">
					+ <?php echo esc_html( sprintf( __( 'New %s', 'urbancareproject' ), $active_type_def['label'] ) ); ?>
				</a>
			<?php endif; ?>
			<?php if ( $visual_edit_url ) : ?>
				<a href="<?php echo esc_url( $visual_edit_url ); ?>" target="_blank" class="button button-primary" style="background:#168653;border-color:#168653;">
					<?php esc_html_e( 'Edit Visually on Live Site ↗', 'urbancareproject' ); ?>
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
				<?php if ( $reclassified && isset( $all_types[ $old_type_key ], $all_types[ $new_type_key ] ) ) : ?>
					<strong><?php esc_html_e( 'Post reclassified and published!', 'urbancareproject' ); ?></strong>
					<?php
					echo esc_html(
						sprintf(
							__( 'Moved safely from %1$s to %2$s (Post #%3$d preserved with its slug, content, gallery, and Featured Grid slot). Next.js on-demand revalidation triggered.', 'urbancareproject' ),
							$all_types[ $old_type_key ]['label'],
							$all_types[ $new_type_key ]['label'],
							$post_id
						)
					);
					?>
				<?php else : ?>
					<strong><?php esc_html_e( 'Saved successfully!', 'urbancareproject' ); ?></strong>
					<?php esc_html_e( 'All fields, media, and settings have been saved (WordPress Revision recorded) and Vercel on-demand revalidation was triggered.', 'urbancareproject' ); ?>
				<?php endif; ?>
			</p>
		</div>
	<?php elseif ( 'error' === $status_flag ) : ?>
		<div class="notice notice-error is-dismissible ucp-studio-notice">
			<p><?php echo esc_html( $status_msg ? $status_msg : __( 'Could not save. Please check required fields.', 'urbancareproject' ) ); ?></p>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="ucp-unified-studio-form" class="ucp-studio-form">
		<input type="hidden" name="action" value="ucp_save_unified_post" />
		<input type="hidden" name="ucp_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
		<input type="hidden" name="ucp_themes_present" value="1" />
		<input type="hidden" name="ucp_timing_present" value="1" />
		<input type="hidden" name="ucp_pub_team_present" value="1" />
		<input type="hidden" name="ucp_site_meta_present" value="1" />
		<input type="hidden" name="ucp_team_meta_present" value="1" />
		<input type="hidden" name="ucp_page_galleries_present" value="1" />
		<input type="hidden" name="ucp_featured_grid_present" value="1" />
		<?php wp_nonce_field( UrbanCareProject_Post_Studio::NONCE_ACTION, UrbanCareProject_Post_Studio::NONCE_NAME ); ?>

		<?php if ( $is_reclassifiable ) : ?>
			<!-- STEP 1: Dynamic Post-Type Selector (Reclassifiable Article Types) -->
			<section class="ucp-studio-card-section">
				<div class="ucp-studio-section-head">
					<span class="ucp-studio-step">STEP 01</span>
					<h2><?php esc_html_e( 'Choose Content Classification', 'urbancareproject' ); ?></h2>
					<p class="description">
						<?php
						echo $editing_post
							? esc_html__( 'Switch cards below to safely reclassify this post into another section without losing your title, narrative, gallery, or Featured Grid placement.', 'urbancareproject' )
							: esc_html__( 'Select where this post belongs. Form fields below adapt automatically while keeping all shared inputs intact.', 'urbancareproject' );
						?>
					</p>
				</div>

				<div class="ucp-type-cards" role="radiogroup" aria-label="<?php esc_attr_e( 'Content classification', 'urbancareproject' ); ?>">
					<?php foreach ( UrbanCareProject_Post_Studio::STUDIO_TYPES as $type_key => $type_def ) : ?>
						<label class="ucp-type-card<?php echo $initial_type === $type_key ? ' is-selected' : ''; ?>" data-ucp-type-card="<?php echo esc_attr( $type_key ); ?>" style="--ucp-accent: <?php echo esc_attr( $type_def['color'] ); ?>;">
							<input type="radio" name="ucp_studio_type" value="<?php echo esc_attr( $type_key ); ?>" <?php checked( $initial_type, $type_key ); ?> data-ucp-type-radio />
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
		<?php else : ?>
			<!-- Fixed Record Type Header Banner (Study Site, Team, Partner, Gallery, Page, Project) -->
			<input type="hidden" name="ucp_studio_type" value="<?php echo esc_attr( $initial_type ); ?>" />
			<section class="ucp-studio-card-section" style="border-left: 4px solid <?php echo esc_attr( $active_type_def['color'] ); ?>;">
				<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
					<div>
						<span class="ucp-studio-step" style="background:<?php echo esc_attr( $active_type_def['color'] ); ?>;"><?php echo esc_html( strtoupper( $active_type_def['label'] ) ); ?></span>
						<h2 style="margin:4px 0 2px;"><?php echo esc_html( $active_type_def['description'] ); ?></h2>
						<p class="description" style="margin:0;">
							<?php echo esc_html( sprintf( __( 'Frontend route: %s', 'urbancareproject' ), $live_route ) ); ?>
						</p>
					</div>
					<?php if ( $preview_url && in_array( $initial_type, array( 'page', 'project' ), true ) ) : ?>
						<button type="button" class="button" data-ucp-studio-preview-toggle aria-expanded="false">
							<?php esc_html_e( 'Toggle Live Page Preview', 'urbancareproject' ); ?>
						</button>
					<?php endif; ?>
				</div>

				<?php if ( $preview_url && in_array( $initial_type, array( 'page', 'project' ), true ) ) : ?>
					<div style="margin-top:14px;border:1px solid #94a3b8;background:#1e293b;" data-ucp-studio-preview-panel hidden>
						<div style="display:flex;justify-content:space-between;align-items:center;padding:8px 12px;background:#0f172a;color:#cbd5e1;font-family:monospace;font-size:11px;">
							<span><?php echo esc_html( $preview_url ); ?></span>
							<div style="display:flex;gap:4px;">
								<button type="button" class="button button-small" data-ucp-studio-vp="100%"><?php esc_html_e( 'Desktop', 'urbancareproject' ); ?></button>
								<button type="button" class="button button-small" data-ucp-studio-vp="768px"><?php esc_html_e( 'Tablet', 'urbancareproject' ); ?></button>
								<button type="button" class="button button-small" data-ucp-studio-vp="390px"><?php esc_html_e( 'Mobile', 'urbancareproject' ); ?></button>
							</div>
						</div>
						<div style="padding:12px;display:flex;justify-content:center;background:#334155;">
							<iframe src="about:blank" data-src="<?php echo esc_url( $preview_url ); ?>" style="width:100%;height:500px;border:1px solid #475569;background:#fff;transition:width 200ms ease;" data-ucp-studio-preview-iframe></iframe>
						</div>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<div class="ucp-studio-grid">
			<!-- MAIN COLUMN -->
			<div class="ucp-studio-main">
				<!-- CORE TITLE & NARRATIVE -->
				<section class="ucp-studio-panel">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">CORE</span>
						<h2><?php esc_html_e( 'Title & Narrative Content', 'urbancareproject' ); ?></h2>
					</div>

					<div class="ucp-field-group">
						<label for="ucp_post_title" class="ucp-field-label" data-ucp-title-label>
							<?php
							if ( 'publication' === $initial_type ) {
								esc_html_e( 'Full Bibliographic Citation / Publication Title', 'urbancareproject' );
							} elseif ( 'team' === $initial_type ) {
								esc_html_e( 'Team Member Full Name', 'urbancareproject' );
							} elseif ( 'partner' === $initial_type ) {
								esc_html_e( 'Partner / Institution Name', 'urbancareproject' );
							} elseif ( 'study_site' === $initial_type ) {
								esc_html_e( 'Study Site Name', 'urbancareproject' );
							} elseif ( 'gallery' === $initial_type ) {
								esc_html_e( 'Gallery Name', 'urbancareproject' );
							} else {
								esc_html_e( 'Post / Page Title', 'urbancareproject' );
							}
							?>
							<span class="ucp-required">*</span>
						</label>
						<input
							type="text"
							id="ucp_post_title"
							name="ucp_post_title"
							class="widefat ucp-title-input"
							required
							value="<?php echo esc_attr( $post_title ); ?>"
							data-ucp-title-input
						/>
					</div>

					<?php if ( 'partner' !== $initial_type ) : ?>
						<div class="ucp-field-group">
							<label for="ucp_post_content" class="ucp-field-label">
								<?php
								if ( 'page' === $initial_type ) {
									esc_html_e( 'Editorial Page Chapters & Narrative (Use Heading 2 for each chapter)', 'urbancareproject' );
								} elseif ( 'team' === $initial_type ) {
									esc_html_e( 'Full Biography', 'urbancareproject' );
								} elseif ( 'gallery' === $initial_type ) {
									esc_html_e( 'Optional Gallery Description', 'urbancareproject' );
								} else {
									esc_html_e( 'Verbatim Narrative / Body Copy', 'urbancareproject' );
								}
								?>
							</label>
							<?php
							wp_editor(
								$post_content,
								'ucp_post_content',
								array(
									'textarea_name' => 'ucp_post_content',
									'textarea_rows' => 'gallery' === $initial_type ? 5 : 12,
									'media_buttons' => true,
									'tinymce'       => array( 'paste_as_text' => true ),
								)
							);
							?>
						</div>
					<?php endif; ?>

					<?php if ( ! in_array( $initial_type, array( 'partner', 'gallery' ), true ) ) : ?>
						<div class="ucp-field-group">
							<label for="ucp_post_excerpt" class="ucp-field-label">
								<?php echo 'page' === $initial_type ? esc_html__( 'Hero Introduction / Excerpt', 'urbancareproject' ) : esc_html__( 'Excerpt / Short Summary', 'urbancareproject' ); ?>
							</label>
							<textarea id="ucp_post_excerpt" name="ucp_post_excerpt" class="widefat" rows="3"><?php echo esc_textarea( $post_excerpt ); ?></textarea>
						</div>
					<?php endif; ?>
				</section>

				<!-- CONDITIONAL: DIRECT PAGE GALLERY (field_story, activity, citizen_science, study_site, gallery, page) -->
				<section class="ucp-studio-panel" data-studio-types="field_story,activity,citizen_science,study_site,gallery,page">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">MEDIA</span>
						<h2><?php echo 'gallery' === $initial_type ? esc_html__( 'Reusable Gallery Images', 'urbancareproject' ) : esc_html__( 'Direct Page Gallery & Image Deduplication', 'urbancareproject' ); ?></h2>
					</div>

					<div class="ucp-activity-photo-prompt" data-ucp-activity-photo-prompt data-studio-types="activity">
						<span data-ucp-activity-photo-status></span>
					</div>

					<p class="description">
						<?php esc_html_e( 'Images already used on the Home Hero Slideshow are flagged automatically to prevent visual duplication.', 'urbancareproject' ); ?>
					</p>

					<div class="ucp-studio-gallery" data-ucp-studio-gallery>
						<input type="hidden" name="_ucp_gallery_ids" value="<?php echo esc_attr( implode( ',', $gallery_ids ) ); ?>" data-ucp-studio-gallery-ids />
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
											<span class="ucp-dedup-badge ucp-dedup-badge--danger">&#9888; <?php esc_html_e( 'Home Hero Slideshow', 'urbancareproject' ); ?></span>
										<?php elseif ( ! empty( $other_uses ) ) : ?>
											<span class="ucp-dedup-badge ucp-dedup-badge--warn" title="<?php echo esc_attr( implode( ', ', $other_uses ) ); ?>"><?php echo esc_html( sprintf( _n( 'Used in %d other post', 'Used in %d other posts', count( $other_uses ), 'urbancareproject' ), count( $other_uses ) ) ); ?></span>
										<?php else : ?>
											<span class="ucp-dedup-badge ucp-dedup-badge--ok">&#10003; <?php esc_html_e( 'Unique', 'urbancareproject' ); ?></span>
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

				<!-- CONDITIONAL: FIELD STORIES AUDIO & CREDITS -->
				<section class="ucp-studio-panel" data-studio-types="field_story">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">FIELD MEDIA</span>
						<h2><?php esc_html_e( 'Field Audio, Transcript & Story Credits', 'urbancareproject' ); ?></h2>
					</div>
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
						<label for="_ucp_audio_transcript" class="ucp-field-label"><?php esc_html_e( 'Audio Transcript / Caption', 'urbancareproject' ); ?></label>
						<textarea id="_ucp_audio_transcript" name="_ucp_audio_transcript" class="widefat" rows="3"><?php echo esc_textarea( $audio_transcript ); ?></textarea>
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
								<option value="<?php echo esc_attr( $cat_key ); ?>" <?php selected( $cs_category, $cat_key ); ?>><?php echo esc_html( $cat_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</section>

				<!-- CONDITIONAL: STUDY SITE & GEOLOCATION (field_story, citizen_science, activity) -->
				<section class="ucp-studio-panel" data-studio-types="field_story,citizen_science,activity">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">SPATIAL</span>
						<h2 data-ucp-site-heading><?php esc_html_e( 'Study Site & Geolocation', 'urbancareproject' ); ?></h2>
					</div>
					<div class="ucp-field-row-2">
						<div class="ucp-field-group">
							<label for="ucp_study_site_id" class="ucp-field-label" data-ucp-site-label><?php esc_html_e( 'Study Site Selector', 'urbancareproject' ); ?></label>
							<select id="ucp_study_site_id" name="ucp_study_site_id" class="widefat" data-ucp-study-site-select>
								<option value="0"><?php esc_html_e( '— Select Study Site / School Marker —', 'urbancareproject' ); ?></option>
								<?php foreach ( $study_sites as $site ) : ?>
									<option value="<?php echo esc_attr( $site['id'] ); ?>" data-location="<?php echo esc_attr( $site['location'] ); ?>" data-lat="<?php echo esc_attr( $site['lat'] ); ?>" data-lng="<?php echo esc_attr( $site['lng'] ); ?>" <?php selected( $primary_site_id, (int) $site['id'] ); ?>>
										<?php echo esc_html( $site['title'] . ( $site['location'] && $site['location'] !== $site['title'] ? ' — ' . $site['location'] : '' ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="ucp-field-group">
							<label for="_ucp_location" class="ucp-field-label"><?php esc_html_e( 'Location Display Label (Shown on Homepage Grid)', 'urbancareproject' ); ?></label>
							<input type="text" id="_ucp_location" name="_ucp_location" class="widefat" value="<?php echo esc_attr( $location_val ); ?>" placeholder="e.g. Noonkopir, Kitengela" data-ucp-location-input />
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

				<!-- CONDITIONAL: ACTIVITY TIMING -->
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
							<label><input type="checkbox" name="_ucp_ongoing" value="1" <?php checked( $is_ongoing ); ?> /> <strong><?php esc_html_e( 'Ongoing Programme', 'urbancareproject' ); ?></strong></label>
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
							<label class="ucp-field-label"><?php esc_html_e( 'Urban Care Team Authors', 'urbancareproject' ); ?></label>
							<input type="search" class="widefat ucp-inline-filter" placeholder="<?php esc_attr_e( 'Filter team members...', 'urbancareproject' ); ?>" data-ucp-team-filter />
							<div class="ucp-checklist-box" data-ucp-team-list>
								<?php foreach ( $team_members as $member ) : ?>
									<label class="ucp-check-row" data-search-text="<?php echo esc_attr( strtolower( $member->post_title ) ); ?>">
										<input type="checkbox" name="_ucp_related_team_ids[]" value="<?php echo esc_attr( $member->ID ); ?>" <?php checked( in_array( (int) $member->ID, $pub_team_ids, true ) ); ?> />
										<span><?php echo esc_html( $member->post_title ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</div>
						<div class="ucp-field-group">
							<label for="_ucp_author_display" class="ucp-field-label"><?php esc_html_e( 'External Co-Authors / Full Author Line', 'urbancareproject' ); ?></label>
							<input type="text" id="_ucp_author_display" name="_ucp_author_display" class="widefat" value="<?php echo esc_attr( $pub_authors ); ?>" />
							<div class="ucp-field-row-2" style="margin-top:14px;">
								<div>
									<label for="_ucp_publication_year" class="ucp-field-label"><?php esc_html_e( 'Publication Year', 'urbancareproject' ); ?></label>
									<input type="number" id="_ucp_publication_year" name="_ucp_publication_year" class="widefat" min="1900" max="<?php echo esc_attr( (int) gmdate( 'Y' ) + 2 ); ?>" value="<?php echo esc_attr( $pub_year ? $pub_year : '' ); ?>" />
								</div>
								<div>
									<label for="_ucp_publication_type" class="ucp-field-label"><?php esc_html_e( 'Publication Type', 'urbancareproject' ); ?></label>
									<select id="_ucp_publication_type" name="_ucp_publication_type" class="widefat">
										<?php foreach ( UrbanCareProject_Metadata::publication_types() as $pt_key => $pt_label ) : ?>
											<option value="<?php echo esc_attr( $pt_key ); ?>" <?php selected( $pub_type, $pt_key ); ?>><?php echo esc_html( $pt_label ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>
							<div style="margin-top:14px;">
								<label for="_ucp_journal" class="ucp-field-label"><?php esc_html_e( 'Journal / Publisher', 'urbancareproject' ); ?></label>
								<input type="text" id="_ucp_journal" name="_ucp_journal" class="widefat" value="<?php echo esc_attr( $pub_journal ); ?>" />
							</div>
						</div>
					</div>
					<div class="ucp-field-row-2">
						<div class="ucp-field-group">
							<label for="_ucp_doi_url" class="ucp-field-label"><?php esc_html_e( 'DOI / External Publication URL', 'urbancareproject' ); ?></label>
							<input type="url" id="_ucp_doi_url" name="_ucp_doi_url" class="widefat" value="<?php echo esc_attr( $pub_doi_url ); ?>" placeholder="https://doi.org/10.xxxx/..." />
						</div>
						<div class="ucp-field-group">
							<label class="ucp-field-label"><?php esc_html_e( 'Optional PDF Document Upload', 'urbancareproject' ); ?></label>
							<div class="ucp-media-picker" data-ucp-pdf-picker>
								<input type="hidden" name="_ucp_pdf_attachment_id" value="<?php echo esc_attr( $pub_pdf_id ); ?>" data-ucp-pdf-id />
								<div class="ucp-pdf-preview" data-ucp-pdf-preview>
									<?php if ( $pub_pdf_url ) : ?>
										<a href="<?php echo esc_url( $pub_pdf_url ); ?>" target="_blank" class="ucp-file-chip">&#128196; <?php echo esc_html( $pub_pdf_name ); ?> ↗</a>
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

				<!-- CONDITIONAL: STUDY SITE DETAILS -->
				<section class="ucp-studio-panel" data-studio-types="study_site">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">STUDY SITE</span>
						<h2><?php esc_html_e( 'Site Coordinates & Category', 'urbancareproject' ); ?></h2>
					</div>
					<div class="ucp-field-row-2">
						<div class="ucp-field-group">
							<label for="_ucp_location_name" class="ucp-field-label"><?php esc_html_e( 'Location Name', 'urbancareproject' ); ?></label>
							<input type="text" id="_ucp_location_name" name="_ucp_location_name" class="widefat" value="<?php echo esc_attr( $site_location_name ); ?>" placeholder="e.g. Noonkopir, Kitengela" />
						</div>
						<div class="ucp-field-group">
							<label for="_ucp_site_category" class="ucp-field-label"><?php esc_html_e( 'Site Category', 'urbancareproject' ); ?></label>
							<input type="text" id="_ucp_site_category" name="_ucp_site_category" class="widefat" value="<?php echo esc_attr( $site_category ); ?>" placeholder="e.g. School Sensor, Industrial Edge, Residential" />
						</div>
					</div>
					<div class="ucp-field-row-3">
						<div class="ucp-field-group">
							<label for="ucp_site_lat" class="ucp-field-label"><?php esc_html_e( 'Latitude', 'urbancareproject' ); ?></label>
							<input type="number" step="any" id="ucp_site_lat" name="_ucp_latitude" class="widefat" value="<?php echo esc_attr( $latitude_val ); ?>" />
						</div>
						<div class="ucp-field-group">
							<label for="ucp_site_lng" class="ucp-field-label"><?php esc_html_e( 'Longitude', 'urbancareproject' ); ?></label>
							<input type="number" step="any" id="ucp_site_lng" name="_ucp_longitude" class="widefat" value="<?php echo esc_attr( $longitude_val ); ?>" />
						</div>
						<div class="ucp-field-group ucp-field-group--checkbox">
							<label><input type="checkbox" name="_ucp_coordinates_verified" value="1" <?php checked( $site_verified ); ?> /> <strong><?php esc_html_e( 'Coordinates Verified (Show on Map)', 'urbancareproject' ); ?></strong></label>
						</div>
					</div>
				</section>

				<!-- CONDITIONAL: TEAM MEMBER PROFILE -->
				<section class="ucp-studio-panel" data-studio-types="team">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">TEAM PROFILE</span>
						<h2><?php esc_html_e( 'Role, Affiliation & Academic Links', 'urbancareproject' ); ?></h2>
					</div>
					<div class="ucp-field-row-2">
						<div class="ucp-field-group">
							<label for="_ucp_role" class="ucp-field-label"><?php esc_html_e( 'Project Role / Title', 'urbancareproject' ); ?></label>
							<input type="text" id="_ucp_role" name="_ucp_role" class="widefat" value="<?php echo esc_attr( $team_role ); ?>" />
						</div>
						<div class="ucp-field-group">
							<label for="_ucp_institutional_affiliation" class="ucp-field-label"><?php esc_html_e( 'Institutional Affiliation', 'urbancareproject' ); ?></label>
							<input type="text" id="_ucp_institutional_affiliation" name="_ucp_institutional_affiliation" class="widefat" value="<?php echo esc_attr( $team_affiliation ); ?>" />
						</div>
					</div>
					<div class="ucp-field-row-3">
						<div class="ucp-field-group">
							<label for="_ucp_public_email" class="ucp-field-label"><?php esc_html_e( 'Public Email', 'urbancareproject' ); ?></label>
							<input type="email" id="_ucp_public_email" name="_ucp_public_email" class="widefat" value="<?php echo esc_attr( $team_email ); ?>" />
						</div>
						<div class="ucp-field-group ucp-field-group--checkbox">
							<label><input type="checkbox" name="_ucp_show_email" value="1" <?php checked( $team_show_email ); ?> /> <strong><?php esc_html_e( 'Show Email Publicly', 'urbancareproject' ); ?></strong></label>
						</div>
						<div class="ucp-field-group">
							<label for="_ucp_display_order" class="ucp-field-label"><?php esc_html_e( 'Directory Order', 'urbancareproject' ); ?></label>
							<input type="number" min="0" id="_ucp_display_order" name="_ucp_display_order" class="widefat" value="<?php echo esc_attr( $team_order ); ?>" />
						</div>
					</div>
					<div class="ucp-field-row-2">
						<div class="ucp-field-group"><label class="ucp-field-label">ORCID URL<input type="url" name="_ucp_orcid_url" class="widefat" value="<?php echo esc_attr( $team_orcid ); ?>" /></label></div>
						<div class="ucp-field-group"><label class="ucp-field-label">Google Scholar URL<input type="url" name="_ucp_google_scholar_url" class="widefat" value="<?php echo esc_attr( $team_scholar ); ?>" /></label></div>
						<div class="ucp-field-group"><label class="ucp-field-label">ResearchGate URL<input type="url" name="_ucp_researchgate_url" class="widefat" value="<?php echo esc_attr( $team_rg ); ?>" /></label></div>
						<div class="ucp-field-group"><label class="ucp-field-label">LinkedIn / Portfolio URL<input type="url" name="_ucp_linkedin_url" class="widefat" value="<?php echo esc_attr( $team_linkedin ); ?>" /></label></div>
					</div>
				</section>

				<!-- CONDITIONAL: PARTNER DETAILS -->
				<section class="ucp-studio-panel" data-studio-types="partner">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">PARTNER</span>
						<h2><?php esc_html_e( 'Institution Details & Logo', 'urbancareproject' ); ?></h2>
					</div>
					<div class="ucp-field-row-2">
						<div class="ucp-field-group">
							<label for="_ucp_partner_type" class="ucp-field-label"><?php esc_html_e( 'Partner Type', 'urbancareproject' ); ?></label>
							<select id="_ucp_partner_type" name="_ucp_partner_type" class="widefat">
								<?php foreach ( UrbanCareProject_Metadata::partner_types() as $k => $lbl ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $partner_type, $k ); ?>><?php echo esc_html( $lbl ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="ucp-field-group">
							<label for="_ucp_website_url" class="ucp-field-label"><?php esc_html_e( 'Website URL', 'urbancareproject' ); ?></label>
							<input type="url" id="_ucp_website_url" name="_ucp_website_url" class="widefat" value="<?php echo esc_attr( $partner_website ); ?>" />
						</div>
					</div>
					<div class="ucp-field-group">
						<label class="ucp-field-label"><?php esc_html_e( 'Partner Logo', 'urbancareproject' ); ?></label>
						<div class="ucp-lead-image" data-ucp-partner-logo>
							<input type="hidden" name="_ucp_media_id" value="<?php echo esc_attr( $partner_logo_id ); ?>" data-ucp-logo-id />
							<div class="ucp-lead-image__preview" data-ucp-logo-preview>
								<?php if ( $partner_logo_url ) : ?>
									<img src="<?php echo esc_url( $partner_logo_url ); ?>" alt="" style="object-fit:contain;background:#fff;padding:8px;max-width:240px;" />
								<?php endif; ?>
							</div>
							<div class="ucp-media-picker__actions">
								<button type="button" class="button" data-ucp-logo-select><?php esc_html_e( 'Choose Logo', 'urbancareproject' ); ?></button>
								<button type="button" class="button-link-delete" data-ucp-logo-remove<?php echo $partner_logo_id ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'urbancareproject' ); ?></button>
							</div>
						</div>
					</div>
					<div class="ucp-field-group">
						<label for="_ucp_project_role" class="ucp-field-label"><?php esc_html_e( 'Role in the Project', 'urbancareproject' ); ?></label>
						<textarea id="_ucp_project_role" name="_ucp_project_role" class="widefat" rows="3"><?php echo esc_textarea( $partner_role ); ?></textarea>
					</div>
					<div class="ucp-field-group">
						<label for="_ucp_about" class="ucp-field-label"><?php esc_html_e( 'About the Institution', 'urbancareproject' ); ?></label>
						<textarea id="_ucp_about" name="_ucp_about" class="widefat" rows="4"><?php echo esc_textarea( $partner_about ); ?></textarea>
					</div>
				</section>

				<!-- CONDITIONAL: EDITORIAL PAGE HERO, REUSABLE GALLERIES & SEO -->
				<section class="ucp-studio-panel" data-studio-types="page">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">PAGE SETTINGS</span>
						<h2><?php esc_html_e( 'Hero Framing, Slideshow Galleries & SEO', 'urbancareproject' ); ?></h2>
					</div>
					<div class="ucp-field-row-3">
						<div class="ucp-field-group">
							<label for="_ucp_hero_eyebrow" class="ucp-field-label"><?php esc_html_e( 'Hero Eyebrow', 'urbancareproject' ); ?></label>
							<input type="text" id="_ucp_hero_eyebrow" name="_ucp_hero_eyebrow" class="widefat" value="<?php echo esc_attr( $page_eyebrow ); ?>" />
						</div>
						<div class="ucp-field-group">
							<label for="_ucp_hero_cta_label" class="ucp-field-label"><?php esc_html_e( 'Hero CTA Label', 'urbancareproject' ); ?></label>
							<input type="text" id="_ucp_hero_cta_label" name="_ucp_hero_cta_label" class="widefat" value="<?php echo esc_attr( $page_cta_label ); ?>" />
						</div>
						<div class="ucp-field-group">
							<label for="_ucp_hero_cta_url" class="ucp-field-label"><?php esc_html_e( 'Hero CTA Target URL', 'urbancareproject' ); ?></label>
							<input type="text" id="_ucp_hero_cta_url" name="_ucp_hero_cta_url" class="widefat" value="<?php echo esc_attr( $page_cta_url ); ?>" placeholder="/observatory" />
						</div>
					</div>
					<div class="ucp-field-group">
						<label class="ucp-field-label"><?php esc_html_e( 'Linked Reusable Galleries (Supplies Homepage Hero Slideshow on Home)', 'urbancareproject' ); ?></label>
						<div class="ucp-checklist-box">
							<?php foreach ( $all_galleries as $gal ) : ?>
								<label class="ucp-check-row">
									<input type="checkbox" name="_ucp_related_gallery_ids[]" value="<?php echo esc_attr( $gal->ID ); ?>" <?php checked( in_array( (int) $gal->ID, $page_rel_galleries, true ) ); ?> />
									<span><?php echo esc_html( $gal->post_title ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
					<div class="ucp-field-row-2">
						<div class="ucp-field-group">
							<label for="_ucp_seo_title" class="ucp-field-label"><?php esc_html_e( 'SEO Title', 'urbancareproject' ); ?></label>
							<input type="text" id="_ucp_seo_title" name="_ucp_seo_title" class="widefat" value="<?php echo esc_attr( $page_seo_title ); ?>" />
						</div>
						<div class="ucp-field-group">
							<label for="_ucp_seo_description" class="ucp-field-label"><?php esc_html_e( 'SEO Description', 'urbancareproject' ); ?></label>
							<input type="text" id="_ucp_seo_description" name="_ucp_seo_description" class="widefat" value="<?php echo esc_attr( $page_seo_desc ); ?>" />
						</div>
					</div>
				</section>

				<!-- CONDITIONAL: CANONICAL PROJECT DETAILS -->
				<section class="ucp-studio-panel" data-studio-types="project">
					<div class="ucp-studio-section-head">
						<span class="ucp-studio-step">PROJECT</span>
						<h2><?php esc_html_e( 'Urban Care Here Project Details', 'urbancareproject' ); ?></h2>
					</div>
					<div class="ucp-field-group">
						<label class="ucp-field-label"><?php esc_html_e( 'Hero Eyebrow', 'urbancareproject' ); ?><input type="text" name="_ucp_hero_eyebrow" class="widefat" value="<?php echo esc_attr( $page_eyebrow ); ?>" /></label>
					</div>
					<div class="ucp-field-group">
						<label class="ucp-field-label"><?php esc_html_e( 'Funding Statement', 'urbancareproject' ); ?><textarea name="_ucp_funding_statement" class="widefat" rows="2"><?php echo esc_textarea( $proj_funding ); ?></textarea></label>
					</div>
					<div class="ucp-field-group">
						<label class="ucp-field-label"><?php esc_html_e( 'Objectives (One per line)', 'urbancareproject' ); ?><textarea name="_ucp_objectives" class="widefat" rows="5"><?php echo esc_textarea( $proj_objectives ); ?></textarea></label>
					</div>
					<div class="ucp-field-group">
						<label class="ucp-field-label"><?php esc_html_e( 'Methodology Summary', 'urbancareproject' ); ?><textarea name="_ucp_methodology_summary" class="widefat" rows="3"><?php echo esc_textarea( $proj_methodology ); ?></textarea></label>
					</div>
					<div class="ucp-field-group">
						<label class="ucp-field-label"><?php esc_html_e( 'Participation Summary', 'urbancareproject' ); ?><textarea name="_ucp_participation_summary" class="widefat" rows="3"><?php echo esc_textarea( $proj_participation ); ?></textarea></label>
					</div>
					<div class="ucp-field-group">
						<label class="ucp-field-label"><?php esc_html_e( 'Study-Area Overview', 'urbancareproject' ); ?><textarea name="_ucp_study_area_overview" class="widefat" rows="3"><?php echo esc_textarea( $proj_study_area ); ?></textarea></label>
					</div>
				</section>
			</div>

			<!-- SIDEBAR COLUMN -->
			<aside class="ucp-studio-sidebar">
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

					<?php if ( ! in_array( $initial_type, array( 'gallery', 'team', 'project' ), true ) ) : ?>
						<div class="ucp-featured-toggle-box">
							<label>
								<input type="checkbox" name="ucp_in_featured_grid" value="1" <?php checked( $is_in_featured ); ?> />
								<span>
									<strong><?php esc_html_e( 'Feature on Homepage Grid', 'urbancareproject' ); ?></strong>
									<small>
										<?php
										echo $is_in_featured
											? esc_html( sprintf( __( 'Active at slot #%02d in urbancare-featured-grid.', 'urbancareproject' ), $featured_grid_pos + 1 ) )
											: esc_html__( 'Displays this item on the Forensic Architecture homepage grid.', 'urbancareproject' );
										?>
									</small>
								</span>
							</label>
						</div>
					<?php endif; ?>

					<div class="ucp-submit-wrap">
						<button type="submit" class="button button-primary button-hero ucp-submit-btn" data-ucp-submit-btn>
							<?php echo $editing_post ? esc_html__( 'Save & Revalidate Live', 'urbancareproject' ) : esc_html__( 'Publish Live', 'urbancareproject' ); ?>
						</button>
						<p class="description" style="text-align:center;margin-top:8px;">
							<?php esc_html_e( 'Saves a WordPress Revision and revalidates Next.js immediately.', 'urbancareproject' ); ?>
						</p>
					</div>
				</section>

				<!-- LEAD / FEATURED IMAGE OR VIDEO (BOTH OPTIONS) -->
				<?php if ( ! in_array( $initial_type, array( 'gallery', 'partner' ), true ) ) : ?>
					<section class="ucp-studio-panel">
						<h3><?php echo 'team' === $initial_type ? esc_html__( 'Portrait Photo', 'urbancareproject' ) : esc_html__( 'Lead Media: Featured Image & Video', 'urbancareproject' ); ?></h3>
						<div class="ucp-lead-image" data-ucp-lead-image>
							<p class="ucp-field-label" style="margin-top:0;"><?php echo 'team' === $initial_type ? esc_html__( 'Portrait Image', 'urbancareproject' ) : esc_html__( 'Option 1: Featured Image', 'urbancareproject' ); ?></p>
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
								<button type="button" class="button" data-ucp-lead-select><?php esc_html_e( 'Choose Image', 'urbancareproject' ); ?></button>
								<button type="button" class="button-link-delete" data-ucp-lead-remove<?php echo $featured_image_id ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'urbancareproject' ); ?></button>
							</div>
						</div>

						<div class="ucp-field-group" data-studio-types="field_story,activity,citizen_science" style="margin-top:16px;padding-top:14px;border-top:1px solid #e2e8f0;">
							<label for="_ucp_video_url" class="ucp-field-label">
								<?php esc_html_e( 'Option 2: YouTube / Vimeo / MP4 Video URL', 'urbancareproject' ); ?>
							</label>
							<input
								type="url"
								id="_ucp_video_url"
								name="_ucp_video_url"
								class="widefat"
								value="<?php echo esc_attr( $video_url ); ?>"
								placeholder="https://www.youtube.com/watch?v=... or .mp4"
							/>
							<p class="description" style="margin-top:5px;">
								<?php esc_html_e( 'Optional alternative to Featured Image. Plays on card hover on the grid (keeping the Featured Image above as poster thumbnail if both are set).', 'urbancareproject' ); ?>
							</p>
						</div>
					</section>
				<?php endif; ?>

				<!-- THEME TAXONOMY SELECTOR -->
				<section class="ucp-studio-panel" data-studio-types="activity,citizen_science,field_story,team">
					<h3><?php esc_html_e( 'Research Theme (ucp_theme)', 'urbancareproject' ); ?></h3>
					<p class="description"><?php esc_html_e( 'Sets the FOCUS tag underneath Homepage Featured Grid cards and filters archive views.', 'urbancareproject' ); ?></p>
					<div class="ucp-theme-pills">
						<?php foreach ( $theme_options as $theme_slug => $theme_name ) : ?>
							<label class="ucp-theme-pill">
								<input type="checkbox" name="ucp_themes[]" value="<?php echo esc_attr( $theme_slug ); ?>" <?php checked( in_array( $theme_slug, $assigned_themes, true ) ); ?> />
								<span><?php echo esc_html( $theme_name ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</section>
			</aside>
		</div>
	</form>
</div>
