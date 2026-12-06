<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UrbanCareProject_Fields {
	const NONCE_ACTION = 'ucp_save_structured_fields';
	const NONCE_NAME   = 'ucp_structured_fields_nonce';

	public function add_meta_boxes() {
		foreach ( UrbanCareProject_Metadata::fields() as $post_type => $fields ) {
			if ( empty( $fields ) || in_array( $post_type, array( 'ucp_page', 'ucp_gallery', 'ucp_activity', 'ucp_partner', 'ucp_team', 'ucp_field_story' ), true ) ) {
				continue;
			}
			add_meta_box( 'ucp_structured_fields', __( 'Urban Care Details', 'urbancareproject' ), array( $this, 'render' ), $post_type, 'normal', 'high' );
		}

		add_meta_box( 'ucp_activity_details', __( 'Activity Details', 'urbancareproject' ), array( $this, 'render_activity' ), 'ucp_activity', 'normal', 'high' );
		add_meta_box( 'ucp_page_details', __( 'Editorial Page Content', 'urbancareproject' ), array( $this, 'render_page' ), 'ucp_page', 'normal', 'high' );
		add_meta_box( 'ucp_gallery_details', __( 'Gallery Images', 'urbancareproject' ), array( $this, 'render_gallery' ), 'ucp_gallery', 'normal', 'high' );
		add_meta_box( 'ucp_partner_details', __( 'Partner Details', 'urbancareproject' ), array( $this, 'render_partner' ), 'ucp_partner', 'normal', 'high' );
		add_meta_box( 'ucp_team_details', __( 'Team Member Details', 'urbancareproject' ), array( $this, 'render_team' ), 'ucp_team', 'normal', 'high' );
		add_meta_box( 'ucp_field_story_details', __( 'Field Story Details', 'urbancareproject' ), array( $this, 'render_field_story' ), 'ucp_field_story', 'normal', 'high' );
		remove_meta_box( 'postimagediv', 'ucp_page', 'side' );
		remove_meta_box( 'postimagediv', 'ucp_team', 'side' );
	}

	public function render( $post ) {
		$this->render_schema_fields( $post );
	}

	public function render_page( $post ) {
		$fields          = UrbanCareProject_Metadata::fields()['ucp_page'];
		$hero_id         = get_post_thumbnail_id( $post );
		$hero_alt        = $hero_id ? trim( get_post_meta( $hero_id, '_wp_attachment_image_alt', true ) ) : '';
		$frontend_url    = untrailingslashit( (string) get_option( 'ucp_nextjs_url', '' ) );
		$route           = class_exists( 'UrbanCareProject_Visual_Editor' ) ? UrbanCareProject_Visual_Editor::route_for_post( $post ) : '/';
		$preview_url     = $frontend_url ? $frontend_url . $route : '';
		$visual_edit_url = class_exists( 'UrbanCareProject_Visual_Editor' ) ? UrbanCareProject_Visual_Editor::launch_url( $route, $post->ID ) : '';
		$visual_sections = get_post_meta( $post->ID, '_ucp_visual_sections', true );
		$visual_sections = is_array( $visual_sections ) ? $visual_sections : array();
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="ucp-field-story-editor ucp-visual-page-editor" data-ucp-visual-builder data-preview-url="<?php echo esc_url( $preview_url ); ?>" data-page-slug="<?php echo esc_attr( $post->post_name ); ?>">
			<div class="ucp-vpb-toolbar">
				<div>
					<span class="ucp-vpb-badge">[ <?php esc_html_e( 'VISUAL PAGE BUILDER & LIVE PREVIEW', 'urbancareproject' ); ?> ]</span>
					<p class="description" style="margin:4px 0 0;">
						<?php esc_html_e( 'Edit hero copy, reorder structured sections, or launch live click-to-edit mode directly on the Next.js site. Every save creates a WordPress Revision.', 'urbancareproject' ); ?>
					</p>
				</div>
				<div class="ucp-vpb-toolbar__actions">
					<?php if ( $preview_url ) : ?>
						<button type="button" class="button" data-ucp-preview-toggle aria-expanded="false">
							<?php esc_html_e( 'Toggle Live Preview', 'urbancareproject' ); ?>
						</button>
					<?php endif; ?>
					<?php if ( $visual_edit_url && $frontend_url ) : ?>
						<a href="<?php echo esc_url( $visual_edit_url ); ?>" target="_blank" class="button button-primary">
							<?php esc_html_e( 'Edit Visually on Live Site ↗', 'urbancareproject' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( $preview_url ) : ?>
				<div class="ucp-vpb-preview-panel" data-ucp-preview-panel hidden>
					<div class="ucp-vpb-preview-bar">
						<span class="ucp-vpb-preview-url"><?php echo esc_html( $preview_url ); ?></span>
						<div class="ucp-vpb-viewport-btns">
							<button type="button" class="button button-small is-active" data-ucp-vp="100%"><?php esc_html_e( 'Desktop', 'urbancareproject' ); ?></button>
							<button type="button" class="button button-small" data-ucp-vp="768px"><?php esc_html_e( 'Tablet', 'urbancareproject' ); ?></button>
							<button type="button" class="button button-small" data-ucp-vp="390px"><?php esc_html_e( 'Mobile', 'urbancareproject' ); ?></button>
							<button type="button" class="button button-small" data-ucp-preview-reload><?php esc_html_e( 'Reload', 'urbancareproject' ); ?></button>
						</div>
					</div>
					<div class="ucp-vpb-preview-stage">
						<iframe src="about:blank" data-src="<?php echo esc_url( $preview_url ); ?>" title="<?php esc_attr_e( 'Live page preview', 'urbancareproject' ); ?>" data-ucp-preview-iframe></iframe>
					</div>
				</div>
			<?php endif; ?>

			<section class="ucp-field-story-section">
				<h3><?php esc_html_e( 'Hero Block & Primary Call to Action', 'urbancareproject' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Controls the hero eyebrow, primary CTA button label & target URL, and lead background image.', 'urbancareproject' ); ?></p>
				<div class="ucp-field-story-grid">
					<?php foreach ( array( '_ucp_hero_eyebrow', '_ucp_hero_cta_label', '_ucp_hero_cta_url' ) as $key ) : ?>
						<?php $this->render_field( $key, $fields[ $key ], get_post_meta( $post->ID, $key, true ) ); ?>
					<?php endforeach; ?>
				</div>
				<?php $this->render_media_field( '_ucp_page_hero_id', __( 'Hero image', 'urbancareproject' ), $hero_id, __( 'Choose hero image', 'urbancareproject' ) ); ?>
				<?php if ( $hero_id ) : ?>
					<p class="ucp-image-status <?php echo $hero_alt ? 'ucp-image-status--ready' : 'ucp-image-status--warning'; ?>">
						<?php echo $hero_alt ? esc_html( sprintf( __( 'Alternative text: %s', 'urbancareproject' ), $hero_alt ) ) : esc_html__( 'Alternative text is missing. Edit this image in the Media Library before publishing.', 'urbancareproject' ); ?>
					</p>
				<?php endif; ?>
			</section>

			<section class="ucp-field-story-section ucp-vpb-sections">
				<div class="ucp-vpb-sections__head">
					<div>
						<h3><?php esc_html_e( 'Ordered Content Sections (Visual Builder)', 'urbancareproject' ); ?></h3>
						<p class="description"><?php esc_html_e( 'Add, drag/reorder, edit, or hide structured sections. Leave empty to continue rendering chapters automatically from the classic editor above.', 'urbancareproject' ); ?></p>
					</div>
					<div class="ucp-vpb-sections__actions">
						<button type="button" class="button" data-ucp-vpb-import><?php esc_html_e( 'Import Chapters from Editor', 'urbancareproject' ); ?></button>
						<button type="button" class="button button-primary" data-ucp-vpb-add>+ <?php esc_html_e( 'Add Section', 'urbancareproject' ); ?></button>
					</div>
				</div>
				<input type="hidden" name="_ucp_visual_sections" value="<?php echo esc_attr( wp_json_encode( $visual_sections ) ); ?>" data-ucp-vpb-json />
				<div class="ucp-vpb-list" data-ucp-vpb-list></div>
			</section>
			<section class="ucp-field-story-section">
				<h3><?php esc_html_e( 'Direct page gallery', 'urbancareproject' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Choose images used only on this page and arrange them in display order.', 'urbancareproject' ); ?></p>
				<?php $this->render_field( '_ucp_gallery_ids', $fields['_ucp_gallery_ids'], get_post_meta( $post->ID, '_ucp_gallery_ids', true ) ); ?>
			</section>
			<section class="ucp-field-story-section">
				<h3><?php esc_html_e( 'Image text notes', 'urbancareproject' ); ?></h3>
				<?php $this->render_field( '_ucp_media_notes', $fields['_ucp_media_notes'], get_post_meta( $post->ID, '_ucp_media_notes', true ) ); ?>
			</section>
			<section class="ucp-field-story-section">
				<h3><?php esc_html_e( 'Reusable galleries', 'urbancareproject' ); ?></h3>
				<?php if ( isset( $post->post_name ) && 'home' === $post->post_name ) : ?>
					<p class="description"><?php esc_html_e( 'Selected published galleries supply the homepage hero slideshow in gallery and image order. If none are selected, the featured image and direct page gallery are used.', 'urbancareproject' ); ?></p>
				<?php else : ?>
					<p class="description"><?php esc_html_e( 'Select published gallery records to display before the direct page gallery.', 'urbancareproject' ); ?></p>
				<?php endif; ?>
				<?php $this->render_field( '_ucp_related_gallery_ids', $fields['_ucp_related_gallery_ids'], get_post_meta( $post->ID, '_ucp_related_gallery_ids', true ) ); ?>
			</section>
			<section class="ucp-field-story-section">
				<h3><?php esc_html_e( 'Page navigation and search', 'urbancareproject' ); ?></h3>
				<p class="description"><?php esc_html_e( 'These fields describe existing content; they do not change the page layout.', 'urbancareproject' ); ?></p>
				<?php foreach ( array( '_ucp_section_summaries', '_ucp_seo_title', '_ucp_seo_description' ) as $key ) : ?>
					<?php $this->render_field( $key, $fields[ $key ], get_post_meta( $post->ID, $key, true ) ); ?>
				<?php endforeach; ?>
			</section>
			<section class="ucp-field-story-section">
				<h3><?php esc_html_e( 'Related content', 'urbancareproject' ); ?></h3>
				<div class="ucp-field-story-grid">
					<?php foreach ( array( '_ucp_related_activity_ids', '_ucp_related_team_ids', '_ucp_related_partner_ids', '_ucp_related_site_ids', '_ucp_related_story_ids' ) as $key ) : ?>
						<?php $this->render_field( $key, $fields[ $key ], get_post_meta( $post->ID, $key, true ) ); ?>
					<?php endforeach; ?>
				</div>
			</section>
		</div>
		<?php
	}

	public function render_gallery( $post ) {
		$fields = UrbanCareProject_Metadata::fields()['ucp_gallery'];
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="ucp-field-story-editor">
			<section class="ucp-field-story-section">
				<h3><?php esc_html_e( 'Reusable gallery', 'urbancareproject' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Choose and order images. Use the main editor for an optional gallery description.', 'urbancareproject' ); ?></p>
				<?php $this->render_field( '_ucp_gallery_ids', $fields['_ucp_gallery_ids'], get_post_meta( $post->ID, '_ucp_gallery_ids', true ) ); ?>
			</section>
		</div>
		<?php
	}

	public function render_activity( $post ) {
		$fields = UrbanCareProject_Metadata::fields()['ucp_activity'];
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="ucp-activity-editor">
			<section class="ucp-activity-section">
				<h3><?php esc_html_e( 'Programme timing', 'urbancareproject' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Set the overall period and primary place for this programme strand.', 'urbancareproject' ); ?></p>
				<div class="ucp-activity-grid">
					<?php foreach ( array( '_ucp_start_date', '_ucp_end_date', '_ucp_ongoing', '_ucp_location', '_ucp_video_url', '_ucp_display_order', '_ucp_featured' ) as $key ) : ?>
						<?php $this->render_field( $key, $fields[ $key ], get_post_meta( $post->ID, $key, true ) ); ?>
					<?php endforeach; ?>
				</div>
			</section>
			<section class="ucp-activity-section">
				<h3><?php esc_html_e( 'Programme phases', 'urbancareproject' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Add the distinct stages, collaborations, or fieldwork streams within this activity.', 'urbancareproject' ); ?></p>
				<?php $this->render_field( '_ucp_activity_phases', $fields['_ucp_activity_phases'], get_post_meta( $post->ID, '_ucp_activity_phases', true ) ); ?>
			</section>
			<section class="ucp-activity-section">
				<h3><?php esc_html_e( 'Media gallery', 'urbancareproject' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Choose supporting images and reusable galleries, then arrange them in display order.', 'urbancareproject' ); ?></p>
				<?php $this->render_field( '_ucp_media_notes', $fields['_ucp_media_notes'], get_post_meta( $post->ID, '_ucp_media_notes', true ) ); ?>
				<?php $this->render_field( '_ucp_gallery_ids', $fields['_ucp_gallery_ids'], get_post_meta( $post->ID, '_ucp_gallery_ids', true ) ); ?>
				<?php $this->render_field( '_ucp_related_gallery_ids', $fields['_ucp_related_gallery_ids'], get_post_meta( $post->ID, '_ucp_related_gallery_ids', true ) ); ?>
			</section>
			<section class="ucp-activity-section">
				<h3><?php esc_html_e( 'People and places', 'urbancareproject' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Connect this activity to existing profiles and study locations.', 'urbancareproject' ); ?></p>
				<div class="ucp-activity-grid">
					<?php foreach ( array( '_ucp_related_team_ids', '_ucp_related_partner_ids', '_ucp_related_site_ids' ) as $key ) : ?>
						<?php $this->render_field( $key, $fields[ $key ], get_post_meta( $post->ID, $key, true ) ); ?>
					<?php endforeach; ?>
				</div>
			</section>
		</div>
		<?php
	}

	public function render_partner( $post ) {
		$this->render_schema_fields( $post );
	}

	public function render_team( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		$this->render_media_field( '_ucp_team_portrait_id', __( 'Portrait', 'urbancareproject' ), get_post_thumbnail_id( $post ), __( 'Choose portrait', 'urbancareproject' ) );
		$this->render_schema_fields( $post, false );
	}

	public function render_field_story( $post ) {
		$fields = UrbanCareProject_Metadata::fields()['ucp_field_story'];
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="ucp-field-story-editor">
			<div class="notice notice-info inline" style="margin: 0 0 20px 0; padding: 12px 16px; background: #f8fafc; border: 1px solid #cbd5e1; border-left: 4px solid #0284c7; border-radius: 2px;">
				<h4 style="margin: 0 0 6px 0; font-size: 13px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.05em; font-family: monospace;">[ <?php esc_html_e( 'Homepage Featured Grid Metadata', 'urbancareproject' ); ?> ]</h4>
				<p style="margin: 0; font-size: 13px; color: #334155;">
					<?php esc_html_e( 'When featured on the homepage, this story displays its Location (below) and primary Research Theme (assigned on the right sidebar) directly underneath the photo.', 'urbancareproject' ); ?>
				</p>
			</div>
			<section class="ucp-field-story-section">
				<h3><?php esc_html_e( 'Story framing & location', 'urbancareproject' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Set the location (e.g. Noonkopir, Kitengela), public credit, closing line, homepage priority, and directory order.', 'urbancareproject' ); ?></p>
				<div class="ucp-field-story-grid">
					<?php foreach ( array( '_ucp_location', '_ucp_creator_credit', '_ucp_closing_statement', '_ucp_featured', '_ucp_display_order' ) as $key ) : ?>
						<?php $this->render_field( $key, $fields[ $key ], get_post_meta( $post->ID, $key, true ) ); ?>
					<?php endforeach; ?>
				</div>
			</section>
			<section class="ucp-field-story-section">
				<h3><?php esc_html_e( 'Visual narrative', 'urbancareproject' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Use the Featured image panel for the lead image, then arrange supporting images and reusable galleries here.', 'urbancareproject' ); ?></p>
				<?php $this->render_field( '_ucp_media_notes', $fields['_ucp_media_notes'], get_post_meta( $post->ID, '_ucp_media_notes', true ) ); ?>
				<?php $this->render_field( '_ucp_gallery_ids', $fields['_ucp_gallery_ids'], get_post_meta( $post->ID, '_ucp_gallery_ids', true ) ); ?>
				<?php $this->render_field( '_ucp_related_gallery_ids', $fields['_ucp_related_gallery_ids'], get_post_meta( $post->ID, '_ucp_related_gallery_ids', true ) ); ?>
			</section>
			<section class="ucp-field-story-section">
				<h3><?php esc_html_e( 'Research lenses', 'urbancareproject' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Add optional thematic steps. Their public numbers follow this order.', 'urbancareproject' ); ?></p>
				<?php $this->render_field( '_ucp_story_lenses', $fields['_ucp_story_lenses'], get_post_meta( $post->ID, '_ucp_story_lenses', true ) ); ?>
			</section>
			<section class="ucp-field-story-section">
				<h3><?php esc_html_e( 'People, places, and work', 'urbancareproject' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Connect this story to existing public records.', 'urbancareproject' ); ?></p>
				<div class="ucp-field-story-grid">
					<?php foreach ( array( '_ucp_related_site_ids', '_ucp_related_team_ids', '_ucp_related_activity_ids' ) as $key ) : ?>
						<?php $this->render_field( $key, $fields[ $key ], get_post_meta( $post->ID, $key, true ) ); ?>
					<?php endforeach; ?>
				</div>
			</section>
		</div>
		<?php
	}

	private function render_schema_fields( $post, $include_nonce = true ) {
		$schemas = UrbanCareProject_Metadata::fields();
		$fields  = isset( $schemas[ $post->post_type ] ) ? $schemas[ $post->post_type ] : array();
		if ( $include_nonce ) {
			wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		}

		foreach ( $fields as $key => $field ) {
			if ( ! empty( $field['legacy'] ) ) {
				continue;
			}
			$value = get_post_meta( $post->ID, $key, true );
			$this->render_field( $key, $field, $value );
		}
	}

	public function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$schemas = UrbanCareProject_Metadata::fields();
		if ( ! isset( $schemas[ $post->post_type ] ) ) {
			return;
		}

		if ( 'ucp_team' === $post->post_type ) {
			$portrait_id = isset( $_POST['_ucp_team_portrait_id'] ) ? absint( wp_unslash( $_POST['_ucp_team_portrait_id'] ) ) : 0;
			if ( $portrait_id ) {
				set_post_thumbnail( $post_id, $portrait_id );
			} else {
				delete_post_thumbnail( $post_id );
			}
		}
		if ( 'ucp_page' === $post->post_type ) {
			$hero_id = isset( $_POST['_ucp_page_hero_id'] ) ? absint( wp_unslash( $_POST['_ucp_page_hero_id'] ) ) : 0;
			if ( $hero_id && wp_attachment_is_image( $hero_id ) ) {
				set_post_thumbnail( $post_id, $hero_id );
			} else {
				delete_post_thumbnail( $post_id );
			}
		}

		foreach ( $schemas[ $post->post_type ] as $key => $field ) {
			if ( ! empty( $field['legacy'] ) && ! isset( $_POST[ $key ] ) ) {
				continue;
			}
			$raw   = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ( 'checkbox' === $field['input'] ? false : $field['default'] );
			$value = call_user_func( array( 'UrbanCareProject_Metadata', $field['sanitize'] ), $raw );
			if ( 'ucp_activity' === $post->post_type && '_ucp_end_date' === $key ) {
				$start_date = UrbanCareProject_Metadata::sanitize_date( isset( $_POST['_ucp_start_date'] ) ? wp_unslash( $_POST['_ucp_start_date'] ) : '' );
				$ongoing    = UrbanCareProject_Metadata::sanitize_boolean( isset( $_POST['_ucp_ongoing'] ) ? wp_unslash( $_POST['_ucp_ongoing'] ) : false );
				if ( $ongoing || ( $start_date && $value && $value < $start_date ) ) {
					$value = '';
				}
			}
			update_post_meta( $post_id, $key, $value );
		}
	}

	public function enqueue_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! in_array( $screen->post_type, array( 'ucp_page', 'ucp_gallery', 'ucp_activity', 'ucp_study_site', 'ucp_partner', 'ucp_team', 'ucp_field_story' ), true ) ) {
			return;
		}

		wp_enqueue_media();
		$assets = array(
			'ucp_page'        => 'field_story',
			'ucp_gallery'     => 'field_story',
			'ucp_activity'    => 'activity',
			'ucp_study_site'  => 'field_story',
			'ucp_partner'     => 'partner',
			'ucp_team'        => 'team',
			'ucp_field_story' => 'field_story',
		);
		$asset = isset( $assets[ $screen->post_type ] ) ? $assets[ $screen->post_type ] : '';
		if ( $asset ) {
			wp_enqueue_script(
				'urbancareproject-' . $asset . '-fields',
				URBANCAREPROJECT_URL . 'includes/admin/js/urbancareproject-' . $asset . '-fields.js',
				array( 'jquery' ),
				URBANCAREPROJECT_VERSION,
				true
			);
		}
		if ( 'ucp_activity' === $screen->post_type ) {
			wp_enqueue_script(
				'urbancareproject-gallery-relations',
				URBANCAREPROJECT_URL . 'includes/admin/js/urbancareproject-gallery-relations.js',
				array( 'jquery' ),
				URBANCAREPROJECT_VERSION,
				true
			);
		}
		if ( 'activity' === $asset ) {
			wp_localize_script(
				'urbancareproject-activity-fields',
				'ucpActivityFields',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'ucp_create_study_site' ),
				)
			);
			wp_enqueue_style(
				'urbancareproject-activity-fields',
				URBANCAREPROJECT_URL . 'includes/admin/css/urbancareproject-activity-fields.css',
				array(),
				URBANCAREPROJECT_VERSION
			);
		}
		if ( 'field_story' === $asset || in_array( $screen->post_type, array( 'ucp_activity', 'ucp_study_site' ), true ) ) {
			wp_enqueue_style(
				'urbancareproject-field-story-fields',
				URBANCAREPROJECT_URL . 'includes/admin/css/urbancareproject-field-story-fields.css',
				array(),
				URBANCAREPROJECT_VERSION
			);
		}
		if ( 'ucp_page' === $screen->post_type ) {
			wp_enqueue_style(
				'urbancareproject-visual-page-builder',
				URBANCAREPROJECT_URL . 'includes/admin/css/urbancareproject-visual-page-builder.css',
				array(),
				URBANCAREPROJECT_VERSION
			);
			wp_enqueue_script(
				'urbancareproject-visual-page-builder',
				URBANCAREPROJECT_URL . 'includes/admin/js/urbancareproject-visual-page-builder.js',
				array(),
				URBANCAREPROJECT_VERSION,
				true
			);
			$post_id    = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$usage_data = class_exists( 'UrbanCareProject_Post_Studio' ) ? UrbanCareProject_Post_Studio::get_image_usage_map( $post_id ) : array( 'home_hero_ids' => array(), 'usage_map' => array() );
			wp_localize_script(
				'urbancareproject-visual-page-builder',
				'ucpVisualPageBuilder',
				array(
					'homeHeroIds' => $usage_data['home_hero_ids'],
					'usageMap'    => $usage_data['usage_map'],
				)
			);
		}
	}

	public function title_placeholder( $placeholder, $post ) {
		if ( 'ucp_gallery' === $post->post_type ) {
			return __( 'Gallery name', 'urbancareproject' );
		}
		if ( 'ucp_partner' === $post->post_type ) {
			return __( 'Partner name', 'urbancareproject' );
		}
		if ( 'ucp_study_site' === $post->post_type ) {
			return __( 'Study site name', 'urbancareproject' );
		}
		if ( 'ucp_activity' === $post->post_type ) {
			return __( 'Programme strand title', 'urbancareproject' );
		}
		if ( 'ucp_field_story' === $post->post_type ) {
			return __( 'Field story title', 'urbancareproject' );
		}
		return 'ucp_team' === $post->post_type ? __( 'Team member name', 'urbancareproject' ) : $placeholder;
	}

	public function attachment_fields_to_edit( $form_fields, $post ) {
		$form_fields['ucp_image_credit'] = array(
			'label' => __( 'Image credit', 'urbancareproject' ),
			'input' => 'text',
			'value' => get_post_meta( $post->ID, '_ucp_image_credit', true ),
			'helps' => __( 'Photographer, artist, or source credited on the public site.', 'urbancareproject' ),
		);
		return $form_fields;
	}

	public function attachment_fields_to_save( $post, $attachment ) {
		if ( isset( $attachment['ucp_image_credit'] ) ) {
			update_post_meta( $post['ID'], '_ucp_image_credit', sanitize_text_field( $attachment['ucp_image_credit'] ) );
		}
		return $post;
	}

	public function create_study_site() {
		check_ajax_referer( 'ucp_create_study_site', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to create Study Sites.', 'urbancareproject' ) ), 403 );
		}

		$title    = sanitize_text_field( isset( $_POST['title'] ) ? wp_unslash( $_POST['title'] ) : '' );
		$location = UrbanCareProject_Metadata::sanitize_text( isset( $_POST['location'] ) ? wp_unslash( $_POST['location'] ) : '' );
		if ( ! $title || ! $location ) {
			wp_send_json_error( array( 'message' => __( 'Study Site name and location are required.', 'urbancareproject' ) ), 400 );
		}

		$existing = get_posts(
			array(
				'post_type'      => 'ucp_study_site',
				'post_status'    => 'any',
				'title'          => $title,
				'posts_per_page' => 1,
			)
		);
		if ( $existing ) {
			wp_send_json_error( array( 'message' => __( 'A Study Site with this name already exists.', 'urbancareproject' ) ), 409 );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => 'ucp_study_site',
				'post_status' => 'draft',
				'post_title'  => $title,
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			wp_send_json_error( array( 'message' => $post_id->get_error_message() ), 500 );
		}

		update_post_meta( $post_id, '_ucp_location_name', $location );
		wp_send_json_success(
			array(
				'id'       => (int) $post_id,
				'title'    => $title,
				'location' => $location,
				'label'    => sprintf( '%1$s - %2$s', $title, $location ),
			)
		);
	}

	private function render_field( $key, $field, $value ) {
		$id          = ltrim( $key, '_' );
		$description = isset( $field['description'] ) ? $field['description'] : '';
		?>
		<p class="ucp-field ucp-field--<?php echo esc_attr( $field['input'] ); ?>">
			<label for="<?php echo esc_attr( $id ); ?>"<?php echo '_ucp_media_id' === $key ? ' data-ucp-media-label' : ''; ?>><strong><?php echo esc_html( $field['label'] ); ?></strong></label><br />
			<?php if ( 'textarea' === $field['input'] || 'lines' === $field['input'] ) : ?>
				<textarea class="widefat" rows="5" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>"><?php echo esc_textarea( is_array( $value ) ? implode( "\n", $value ) : $value ); ?></textarea>
			<?php elseif ( 'ids' === $field['input'] ) : ?>
				<input class="widefat" type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( is_array( $value ) ? implode( ', ', $value ) : $value ); ?>" />
			<?php elseif ( 'select' === $field['input'] ) : ?>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>">
					<?php foreach ( $field['options'] as $option_value => $label ) : ?>
						<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $value, $option_value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php elseif ( 'partner_select' === $field['input'] ) : ?>
				<?php $partners = get_posts( array( 'post_type' => 'ucp_partner', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ); ?>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>">
					<option value="0"><?php esc_html_e( 'No institution selected', 'urbancareproject' ); ?></option>
					<?php foreach ( $partners as $partner ) : ?>
						<option value="<?php echo esc_attr( $partner->ID ); ?>" <?php selected( (int) $value, (int) $partner->ID ); ?>><?php echo esc_html( get_the_title( $partner ) ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php elseif ( 'publication_select' === $field['input'] ) : ?>
				<?php $publications = get_posts( array( 'post_type' => 'ucp_publication', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ); ?>
				<select class="widefat" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>[]" multiple size="8">
					<?php foreach ( $publications as $publication ) : ?>
						<option value="<?php echo esc_attr( $publication->ID ); ?>" <?php selected( in_array( (int) $publication->ID, array_map( 'absint', (array) $value ), true ) ); ?>><?php echo esc_html( get_the_title( $publication ) ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php elseif ( 'publications' === $field['input'] ) : ?>
				<?php $this->render_publications_field( $key, (array) $value ); ?>
			<?php elseif ( 'study_site_location_select' === $field['input'] ) : ?>
				<?php $this->render_study_site_location_field( $key, $value ); ?>
			<?php elseif ( 'activity_phases' === $field['input'] ) : ?>
				<?php $this->render_activity_phases_field( $key, (array) $value ); ?>
			<?php elseif ( 'story_lenses' === $field['input'] ) : ?>
				<?php $this->render_story_lenses_field( $key, (array) $value ); ?>
			<?php elseif ( 'gallery' === $field['input'] ) : ?>
				<?php $this->render_gallery_field( $key, (array) $value ); ?>
			<?php elseif ( 'gallery_select' === $field['input'] ) : ?>
				<?php $this->render_gallery_relation_field( $key, (array) $value ); ?>
			<?php elseif ( in_array( $field['input'], array( 'team_select', 'partner_multi_select', 'study_site_select', 'activity_select', 'field_story_select' ), true ) ) : ?>
				<?php
				$post_types = array(
					'team_select'          => 'ucp_team',
					'partner_multi_select' => 'ucp_partner',
					'study_site_select'    => 'ucp_study_site',
					'activity_select'      => 'ucp_activity',
					'field_story_select'   => 'ucp_field_story',
				);
				$this->render_relation_field( $key, $post_types[ $field['input'] ], (array) $value );
				?>
			<?php elseif ( 'checkbox' === $field['input'] ) : ?>
				<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" value="1" <?php checked( (bool) $value ); ?> />
			<?php elseif ( 'media' === $field['input'] ) : ?>
				<?php $this->render_media_control( $key, $value, __( 'Choose media', 'urbancareproject' ) ); ?>
			<?php else : ?>
				<input class="widefat" type="<?php echo esc_attr( $field['input'] ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php echo $field['attributes']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> />
			<?php endif; ?>
			<?php if ( $description ) : ?><span class="description"><?php echo esc_html( $description ); ?></span><?php endif; ?>
		</p>
		<?php
	}

	private function render_publications_field( $key, $publications ) {
		?>
		<div data-ucp-publications>
			<div data-ucp-publication-list>
				<?php foreach ( $publications as $index => $publication ) : ?>
					<?php $this->render_publication_row( $key, $index, $publication ); ?>
				<?php endforeach; ?>
			</div>
			<template data-ucp-publication-template><?php $this->render_publication_row( $key, '__INDEX__', array() ); ?></template>
			<button type="button" class="button" data-ucp-publication-add><?php esc_html_e( 'Add publication', 'urbancareproject' ); ?></button>
		</div>
		<?php
	}

	private function render_activity_phases_field( $key, $phases ) {
		?>
		<div data-ucp-phases data-field-name="<?php echo esc_attr( $key ); ?>">
			<div data-ucp-phase-list>
				<?php foreach ( $phases as $index => $phase ) : ?>
					<?php $this->render_activity_phase_row( $key, $index, $phase ); ?>
				<?php endforeach; ?>
			</div>
			<template data-ucp-phase-template><?php $this->render_activity_phase_row( $key, '__INDEX__', array() ); ?></template>
			<button type="button" class="button button-secondary" data-ucp-phase-add><?php esc_html_e( 'Add programme phase', 'urbancareproject' ); ?></button>
		</div>
		<?php
	}

	private function render_activity_phase_row( $key, $index, $phase ) {
		$name     = $key . '[' . $index . ']';
		$image_id = isset( $phase['imageId'] ) ? absint( $phase['imageId'] ) : 0;
		$preview  = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';
		?>
		<fieldset class="ucp-phase" data-ucp-phase-row>
			<legend><?php esc_html_e( 'Programme phase', 'urbancareproject' ); ?></legend>
			<div class="ucp-activity-grid">
				<p><label><strong><?php esc_html_e( 'Phase title', 'urbancareproject' ); ?></strong><br /><input class="widefat" type="text" name="<?php echo esc_attr( $name . '[title]' ); ?>" value="<?php echo esc_attr( isset( $phase['title'] ) ? $phase['title'] : '' ); ?>" /></label></p>
				<p><label><strong><?php esc_html_e( 'Start date', 'urbancareproject' ); ?></strong><br /><input type="date" name="<?php echo esc_attr( $name . '[startDate]' ); ?>" value="<?php echo esc_attr( isset( $phase['startDate'] ) ? $phase['startDate'] : '' ); ?>" /></label></p>
				<p><label><strong><?php esc_html_e( 'End date', 'urbancareproject' ); ?></strong><br /><input type="date" name="<?php echo esc_attr( $name . '[endDate]' ); ?>" value="<?php echo esc_attr( isset( $phase['endDate'] ) ? $phase['endDate'] : '' ); ?>" data-ucp-phase-end /></label></p>
				<p><label><input type="checkbox" name="<?php echo esc_attr( $name . '[ongoing]' ); ?>" value="1" <?php checked( ! empty( $phase['ongoing'] ) ); ?> data-ucp-phase-ongoing /> <strong><?php esc_html_e( 'Ongoing phase', 'urbancareproject' ); ?></strong></label></p>
			</div>
			<p><label><strong><?php esc_html_e( 'Short summary', 'urbancareproject' ); ?></strong><br /><textarea class="widefat" rows="4" name="<?php echo esc_attr( $name . '[summary]' ); ?>"><?php echo esc_textarea( isset( $phase['summary'] ) ? $phase['summary'] : '' ); ?></textarea></label></p>
			<div class="ucp-phase__media" data-ucp-phase-media>
				<strong><?php esc_html_e( 'Phase image', 'urbancareproject' ); ?></strong>
				<span data-ucp-phase-preview><?php if ( $preview ) : ?><img src="<?php echo esc_url( $preview ); ?>" alt="" /><?php endif; ?></span>
				<input type="hidden" name="<?php echo esc_attr( $name . '[imageId]' ); ?>" value="<?php echo esc_attr( $image_id ); ?>" data-ucp-phase-image-id />
				<button type="button" class="button" data-ucp-phase-image-select><?php esc_html_e( 'Choose image', 'urbancareproject' ); ?></button>
				<button type="button" class="button-link-delete" data-ucp-phase-image-remove<?php echo $image_id ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove image', 'urbancareproject' ); ?></button>
			</div>
			<div class="ucp-phase__actions">
				<button type="button" class="button" data-ucp-phase-up><?php esc_html_e( 'Move up', 'urbancareproject' ); ?></button>
				<button type="button" class="button" data-ucp-phase-down><?php esc_html_e( 'Move down', 'urbancareproject' ); ?></button>
				<button type="button" class="button-link-delete" data-ucp-phase-remove><?php esc_html_e( 'Remove phase', 'urbancareproject' ); ?></button>
			</div>
		</fieldset>
		<?php
	}

	private function render_story_lenses_field( $key, $lenses ) {
		?>
		<div data-ucp-story-lenses data-field-name="<?php echo esc_attr( $key ); ?>">
			<div data-ucp-story-lens-list>
				<?php foreach ( $lenses as $index => $lens ) : ?>
					<?php $this->render_story_lens_row( $key, $index, $lens ); ?>
				<?php endforeach; ?>
			</div>
			<template data-ucp-story-lens-template><?php $this->render_story_lens_row( $key, '__INDEX__', array() ); ?></template>
			<button type="button" class="button button-secondary" data-ucp-story-lens-add><?php esc_html_e( 'Add research lens', 'urbancareproject' ); ?></button>
		</div>
		<?php
	}

	private function render_story_lens_row( $key, $index, $lens ) {
		$name = $key . '[' . $index . ']';
		?>
		<fieldset class="ucp-story-lens" data-ucp-story-lens-row>
			<legend><?php esc_html_e( 'Research lens', 'urbancareproject' ); ?></legend>
			<p><label><strong><?php esc_html_e( 'Title', 'urbancareproject' ); ?></strong><br /><input class="widefat" type="text" name="<?php echo esc_attr( $name . '[title]' ); ?>" value="<?php echo esc_attr( isset( $lens['title'] ) ? $lens['title'] : '' ); ?>" /></label></p>
			<p><label><strong><?php esc_html_e( 'Description', 'urbancareproject' ); ?></strong><br /><textarea class="widefat" rows="3" name="<?php echo esc_attr( $name . '[description]' ); ?>"><?php echo esc_textarea( isset( $lens['description'] ) ? $lens['description'] : '' ); ?></textarea></label></p>
			<div class="ucp-story-lens__actions">
				<button type="button" class="button" data-ucp-story-lens-up><?php esc_html_e( 'Move up', 'urbancareproject' ); ?></button>
				<button type="button" class="button" data-ucp-story-lens-down><?php esc_html_e( 'Move down', 'urbancareproject' ); ?></button>
				<button type="button" class="button-link-delete" data-ucp-story-lens-remove><?php esc_html_e( 'Remove lens', 'urbancareproject' ); ?></button>
			</div>
		</fieldset>
		<?php
	}

	private function render_gallery_field( $key, $image_ids ) {
		?>
		<div class="ucp-gallery" data-ucp-gallery>
			<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( implode( ',', array_map( 'absint', $image_ids ) ) ); ?>" data-ucp-gallery-ids />
			<div class="ucp-gallery__list" data-ucp-gallery-list>
				<?php foreach ( $image_ids as $image_id ) : ?>
					<?php $preview = wp_get_attachment_image_url( $image_id, 'thumbnail' ); ?>
					<?php if ( $preview ) : ?>
						<div class="ucp-gallery__item" data-ucp-gallery-item data-id="<?php echo esc_attr( $image_id ); ?>">
							<img src="<?php echo esc_url( $preview ); ?>" alt="" />
							<div><button type="button" class="button-link" data-ucp-gallery-up><?php esc_html_e( 'Earlier', 'urbancareproject' ); ?></button><button type="button" class="button-link" data-ucp-gallery-down><?php esc_html_e( 'Later', 'urbancareproject' ); ?></button><button type="button" class="button-link-delete" data-ucp-gallery-remove><?php esc_html_e( 'Remove', 'urbancareproject' ); ?></button></div>
						</div>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
			<button type="button" class="button button-secondary" data-ucp-gallery-add><?php esc_html_e( 'Choose gallery images', 'urbancareproject' ); ?></button>
		</div>
		<?php
	}

	private function render_gallery_relation_field( $key, $gallery_ids ) {
		$galleries = get_posts( array( 'post_type' => 'ucp_gallery', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
		$by_id     = array();
		foreach ( $galleries as $gallery ) {
			$by_id[ (int) $gallery->ID ] = $gallery;
		}
		$gallery_ids = array_values( array_filter( array_map( 'absint', $gallery_ids ), function ( $gallery_id ) use ( $by_id ) { return isset( $by_id[ $gallery_id ] ); } ) );
		?>
		<div class="ucp-gallery-relations" data-ucp-gallery-relations>
			<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( implode( ',', $gallery_ids ) ); ?>" data-ucp-gallery-relation-ids />
			<div class="ucp-gallery-relations__picker">
				<select id="<?php echo esc_attr( ltrim( $key, '_' ) ); ?>" data-ucp-gallery-relation-picker>
					<option value=""><?php esc_html_e( 'Select a published gallery', 'urbancareproject' ); ?></option>
					<?php foreach ( $galleries as $gallery ) : ?>
						<option value="<?php echo esc_attr( $gallery->ID ); ?>" data-title="<?php echo esc_attr( get_the_title( $gallery ) ); ?>"><?php echo esc_html( get_the_title( $gallery ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="button" class="button" data-ucp-gallery-relation-add><?php esc_html_e( 'Add gallery', 'urbancareproject' ); ?></button>
			</div>
			<div class="ucp-gallery-relations__list" data-ucp-gallery-relation-list>
				<?php foreach ( $gallery_ids as $gallery_id ) : ?>
					<div class="ucp-gallery-relation" data-ucp-gallery-relation data-id="<?php echo esc_attr( $gallery_id ); ?>">
						<strong><?php echo esc_html( get_the_title( $by_id[ $gallery_id ] ) ); ?></strong>
						<div><button type="button" class="button-link" data-ucp-gallery-relation-up><?php esc_html_e( 'Earlier', 'urbancareproject' ); ?></button><button type="button" class="button-link" data-ucp-gallery-relation-down><?php esc_html_e( 'Later', 'urbancareproject' ); ?></button><button type="button" class="button-link-delete" data-ucp-gallery-relation-remove><?php esc_html_e( 'Remove', 'urbancareproject' ); ?></button></div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	private function render_relation_field( $key, $post_type, $value ) {
		$posts = get_posts( array( 'post_type' => $post_type, 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
		?>
		<input class="widefat ucp-relation-search" type="search" placeholder="<?php esc_attr_e( 'Search available records', 'urbancareproject' ); ?>" aria-label="<?php esc_attr_e( 'Search available records', 'urbancareproject' ); ?>" data-ucp-relation-search />
		<select class="widefat ucp-relation-select" id="<?php echo esc_attr( ltrim( $key, '_' ) ); ?>" name="<?php echo esc_attr( $key ); ?>[]" multiple size="8">
			<?php foreach ( $posts as $related_post ) : ?>
				<option value="<?php echo esc_attr( $related_post->ID ); ?>" <?php selected( in_array( (int) $related_post->ID, array_map( 'absint', $value ), true ) ); ?>><?php echo esc_html( get_the_title( $related_post ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<span class="description"><?php esc_html_e( 'Hold Ctrl (Windows) or Command (Mac) to select multiple records.', 'urbancareproject' ); ?></span>
		<?php
	}

	private function render_study_site_location_field( $key, $value ) {
		$study_sites = get_posts( array( 'post_type' => 'ucp_study_site', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
		$has_value   = false;
		?>
		<input class="widefat ucp-relation-search" type="search" placeholder="<?php esc_attr_e( 'Search Study Site locations', 'urbancareproject' ); ?>" aria-label="<?php esc_attr_e( 'Search Study Site locations', 'urbancareproject' ); ?>" data-ucp-location-search />
		<select class="widefat" id="<?php echo esc_attr( ltrim( $key, '_' ) ); ?>" name="<?php echo esc_attr( $key ); ?>" data-ucp-location-select>
			<option value=""><?php esc_html_e( 'Select a Study Site location', 'urbancareproject' ); ?></option>
			<?php foreach ( $study_sites as $study_site ) : ?>
				<?php $location = get_post_meta( $study_site->ID, '_ucp_location_name', true ); ?>
				<?php if ( ! $location ) { continue; } ?>
				<?php $selected = (string) $value === (string) $location; $has_value = $has_value || $selected; ?>
				<option value="<?php echo esc_attr( $location ); ?>" data-site-id="<?php echo esc_attr( $study_site->ID ); ?>" <?php selected( $selected ); ?>><?php echo esc_html( sprintf( '%1$s - %2$s', get_the_title( $study_site ), $location ) ); ?></option>
			<?php endforeach; ?>
			<?php if ( $value && ! $has_value ) : ?><option value="<?php echo esc_attr( $value ); ?>" selected><?php echo esc_html( $value ); ?></option><?php endif; ?>
		</select>
		<button type="button" class="button button-secondary ucp-study-site-add" data-ucp-study-site-toggle aria-expanded="false"><?php esc_html_e( 'Add new Study Site', 'urbancareproject' ); ?></button>
		<div class="ucp-study-site-quick-create" data-ucp-study-site-form hidden>
			<input class="widefat" type="text" placeholder="<?php esc_attr_e( 'Study Site name', 'urbancareproject' ); ?>" data-ucp-study-site-title />
			<input class="widefat" type="text" placeholder="<?php esc_attr_e( 'Location', 'urbancareproject' ); ?>" data-ucp-study-site-location />
			<button type="button" class="button button-primary" data-ucp-study-site-save><?php esc_html_e( 'Create Study Site', 'urbancareproject' ); ?></button>
			<button type="button" class="button-link" data-ucp-study-site-cancel><?php esc_html_e( 'Cancel', 'urbancareproject' ); ?></button>
			<span class="description" data-ucp-study-site-status aria-live="polite"></span>
		</div>
		<?php
	}

	private function render_publication_row( $key, $index, $publication ) {
		$name = $key . '[' . $index . ']';
		?>
		<fieldset data-ucp-publication-row style="border:1px solid #dcdcde;padding:12px;margin:0 0 12px;">
			<legend class="screen-reader-text"><?php esc_html_e( 'Selected publication', 'urbancareproject' ); ?></legend>
			<p><label><strong><?php esc_html_e( 'Title', 'urbancareproject' ); ?></strong><br /><input class="widefat" type="text" name="<?php echo esc_attr( $name . '[title]' ); ?>" value="<?php echo esc_attr( isset( $publication['title'] ) ? $publication['title'] : '' ); ?>" /></label></p>
			<p><label><strong><?php esc_html_e( 'Citation / journal details', 'urbancareproject' ); ?></strong><br /><textarea class="widefat" rows="3" name="<?php echo esc_attr( $name . '[citation]' ); ?>"><?php echo esc_textarea( isset( $publication['citation'] ) ? $publication['citation'] : '' ); ?></textarea></label></p>
			<p><label><strong><?php esc_html_e( 'Publication year', 'urbancareproject' ); ?></strong><br /><input type="number" min="1000" max="<?php echo esc_attr( (int) gmdate( 'Y' ) + 1 ); ?>" name="<?php echo esc_attr( $name . '[year]' ); ?>" value="<?php echo esc_attr( isset( $publication['year'] ) ? $publication['year'] : '' ); ?>" /></label></p>
			<p><label><strong><?php esc_html_e( 'External link / DOI', 'urbancareproject' ); ?></strong><br /><input class="widefat" type="url" name="<?php echo esc_attr( $name . '[url]' ); ?>" value="<?php echo esc_attr( isset( $publication['url'] ) ? $publication['url'] : '' ); ?>" /></label></p>
			<p>
				<button type="button" class="button" data-ucp-publication-up><?php esc_html_e( 'Move up', 'urbancareproject' ); ?></button>
				<button type="button" class="button" data-ucp-publication-down><?php esc_html_e( 'Move down', 'urbancareproject' ); ?></button>
				<button type="button" class="button-link-delete" data-ucp-publication-remove><?php esc_html_e( 'Remove', 'urbancareproject' ); ?></button>
			</p>
		</fieldset>
		<?php
	}

	private function render_media_field( $key, $label, $value, $button_label ) {
		?>
		<p class="ucp-field ucp-field--media">
			<label for="<?php echo esc_attr( ltrim( $key, '_' ) ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label><br />
			<?php $this->render_media_control( $key, $value, $button_label ); ?>
		</p>
		<?php
	}

	private function render_media_control( $key, $value, $button_label ) {
		$id          = ltrim( $key, '_' );
		$preview_url = $value ? wp_get_attachment_image_url( $value, 'medium' ) : '';
		?>
		<span class="ucp-media-field" data-ucp-media-field data-ucp-media-title="<?php echo esc_attr( $button_label ); ?>">
			<span class="ucp-media-preview" data-ucp-media-preview>
				<?php if ( $preview_url ) : ?><img src="<?php echo esc_url( $preview_url ); ?>" alt="" style="display:block;max-width:240px;max-height:160px;margin:8px 0;object-fit:contain;background:#fff;border:1px solid #dcdcde;padding:8px;" /><?php endif; ?>
			</span>
			<input type="hidden" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>" data-ucp-media-id />
			<button type="button" class="button" data-ucp-media-select><?php echo esc_html( $button_label ); ?></button>
			<button type="button" class="button-link-delete" data-ucp-media-remove<?php echo $value ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'urbancareproject' ); ?></button>
		</span>
		<?php
	}
}