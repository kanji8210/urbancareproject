<?php
/**
 * Custom Unified Editorial & Record Form for ALL Urban Care Post Types.
 *
 * Replaces the default WordPress post editor (`post.php` / `post-new.php`) for every
 * Urban Care custom post type so editors work exclusively in our tailored, distraction-free
 * custom form while preserving 100% of WordPress CPTs, meta keys, revisions, and REST APIs.
 *
 * Reclassifiable Post Types (4-card switcher):
 * - Field Stories (`ucp_field_story`)
 * - Project Activity (`ucp_activity`)
 * - Citizens and Science (`ucp_activity` + `ucp_activity_type` term `citizen-science`)
 * - Publication (`ucp_publication`)
 *
 * Structured Urban Care Record Types (dedicated custom form views):
 * - Study Site (`ucp_study_site`)
 * - Team Member (`ucp_team`)
 * - Partner (`ucp_partner`)
 * - Reusable Gallery (`ucp_gallery`)
 * - Editorial Page (`ucp_page`)
 * - Canonical Project (`ucp_project`)
 *
 * @package UrbanCareProject
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UrbanCareProject_Post_Studio {
	const PAGE_SLUG    = 'urbancare-post-studio';
	const NONCE_ACTION = 'ucp_save_unified_post';
	const NONCE_NAME   = 'ucp_studio_nonce';
	const CS_TERM_SLUG = 'citizen-science';
	const CS_TERM_NAME = 'Citizens and Science';

	const RECLASSIFIABLE_POST_TYPES = array(
		'ucp_field_story',
		'ucp_activity',
		'ucp_publication',
	);

	const SUPPORTED_POST_TYPES = array(
		'ucp_field_story',
		'ucp_activity',
		'ucp_publication',
		'ucp_study_site',
		'ucp_team',
		'ucp_partner',
		'ucp_gallery',
		'ucp_page',
		'ucp_project',
	);

	const STUDIO_TYPES = array(
		'field_story'     => array(
			'label'       => 'Field Stories',
			'post_type'   => 'ucp_field_story',
			'route'       => '/field-stories',
			'color'       => '#168653',
			'description' => 'Visual narratives, geolocated field audio/video, and place-based storytelling.',
		),
		'activity'        => array(
			'label'       => 'Project Activity',
			'post_type'   => 'ucp_activity',
			'route'       => '/activities',
			'color'       => '#0e7090',
			'description' => 'Research programme strands, fieldwork, surveys, and institutional workshops.',
		),
		'citizen_science' => array(
			'label'       => 'Citizens and Science',
			'post_type'   => 'ucp_activity',
			'route'       => '/activities & /citizen-science',
			'color'       => '#7c3aed',
			'description' => 'School workshops, participatory sampling, science-society dialogues, and artistic approaches.',
		),
		'publication'     => array(
			'label'       => 'Publication',
			'post_type'   => 'ucp_publication',
			'route'       => '/research#publications',
			'color'       => '#b45309',
			'description' => 'Peer-reviewed articles, policy briefs, reports, DOIs, and downloadable PDFs.',
		),
	);

	const RECORD_TYPES = array(
		'study_site' => array(
			'label'       => 'Study Site',
			'post_type'   => 'ucp_study_site',
			'route'       => '/observatory',
			'color'       => '#b91c1c',
			'description' => 'Geolocated field site marker shown on the Kitengela Observatory map.',
		),
		'team'       => array(
			'label'       => 'Team Member',
			'post_type'   => 'ucp_team',
			'route'       => '/team-partners',
			'color'       => '#0f766e',
			'description' => 'Researcher, practitioner, or artist profile with portrait and academic links.',
		),
		'partner'    => array(
			'label'       => 'Partner',
			'post_type'   => 'ucp_partner',
			'route'       => '/team-partners',
			'color'       => '#334155',
			'description' => 'Institutional or individual partner organization with logo and project role.',
		),
		'gallery'    => array(
			'label'       => 'Reusable Gallery',
			'post_type'   => 'ucp_gallery',
			'route'       => '/ (Hero & Pages)',
			'color'       => '#4f46e5',
			'description' => 'Ordered image set reusable across the Homepage Hero Slideshow and Editorial Pages.',
		),
		'page'       => array(
			'label'       => 'Editorial Page',
			'post_type'   => 'ucp_page',
			'route'       => 'Live Route',
			'color'       => '#1d4ed8',
			'description' => 'Hero framing, narrative chapters, galleries, and live split-screen preview.',
		),
		'project'    => array(
			'label'       => 'Project Content',
			'post_type'   => 'ucp_project',
			'route'       => '/urban-care-here',
			'color'       => '#0369a1',
			'description' => 'Canonical Urban Care Here project framing, funding, objectives, and methodology.',
		),
	);

	const CANONICAL_THEMES = array(
		'urbanization-dynamics' => 'Urbanization Dynamics',
		'environment'           => 'Environment',
		'health'                => 'Health',
	);

	/**
	 * Return combined type definitions across both reclassifiable posts and structured records.
	 *
	 * @return array
	 */
	public static function all_types() {
		return array_merge( self::STUDIO_TYPES, self::RECORD_TYPES );
	}

	/**
	 * Register the submenu page under Urban Care.
	 */
	public function add_admin_menu() {
		add_submenu_page(
			'urbancareproject-settings',
			__( 'Create / Edit Unified Post', 'urbancareproject' ),
			__( 'Create / Edit Post', 'urbancareproject' ),
			'edit_posts',
			self::PAGE_SLUG,
			array( $this, 'render_page' ),
			1
		);
	}

	/**
	 * Filter `get_edit_post_link` so EVERY Urban Care post opens in our custom form
	 * instead of the default WordPress editor.
	 *
	 * @param string $link    Default WP edit link.
	 * @param int    $post_id Post ID.
	 * @param string $context Link context.
	 * @return string
	 */
	public function filter_edit_post_link( $link, $post_id, $context = 'display' ) {
		$post_type = get_post_type( $post_id );
		if ( ! $post_type || ! in_array( $post_type, self::SUPPORTED_POST_TYPES, true ) ) {
			return $link;
		}
		if ( isset( $_GET['ucp_classic'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return $link;
		}

		$studio_url = self::edit_url( (int) $post_id );
		return 'display' === $context ? esc_url( $studio_url ) : $studio_url;
	}

	/**
	 * Intercept direct visits to `post.php?post=<ID>&action=edit` for Urban Care post types
	 * and redirect seamlessly into our custom Urban Care form.
	 */
	public function redirect_default_edit_screen() {
		if ( isset( $_GET['ucp_classic'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$action  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'edit' !== $action || $post_id <= 0 ) {
			return;
		}
		$post_type = get_post_type( $post_id );
		if ( ! $post_type || ! in_array( $post_type, self::SUPPORTED_POST_TYPES, true ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		wp_safe_redirect( self::edit_url( $post_id ) );
		exit;
	}

	/**
	 * Intercept direct visits to `post-new.php?post_type=ucp_*` and redirect into our custom form
	 * pre-selected for that post type.
	 */
	public function redirect_default_new_screen() {
		if ( isset( $_GET['ucp_classic'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $post_type || ! in_array( $post_type, self::SUPPORTED_POST_TYPES, true ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$mode = self::post_type_to_mode( $post_type );
		wp_safe_redirect( self::create_url( $mode ) );
		exit;
	}

	/**
	 * Ensure row actions on Urban Care CPT list tables cleanly link to our custom form.
	 *
	 * @param array   $actions Existing row actions.
	 * @param WP_Post $post    Current post.
	 * @return array
	 */
	public function add_row_actions( $actions, $post ) {
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, self::SUPPORTED_POST_TYPES, true ) ) {
			return $actions;
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}

		$studio_url      = self::edit_url( $post->ID );
		$actions['edit'] = sprintf(
			'<a href="%1$s" style="font-weight:600;color:#0e7090;">%2$s</a>',
			esc_url( $studio_url ),
			esc_html__( 'Edit in Urban Care Form', 'urbancareproject' )
		);

		return $actions;
	}

	/**
	 * Helper URL to open a post in our custom form.
	 *
	 * @param int $post_id Post ID (0 for new post).
	 * @return string
	 */
	public static function edit_url( $post_id = 0 ) {
		$args = array( 'page' => self::PAGE_SLUG );
		if ( $post_id > 0 ) {
			$args['post_id'] = absint( $post_id );
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Helper URL to create a new post of a given studio mode.
	 *
	 * @param string $mode Studio mode key.
	 * @return string
	 */
	public static function create_url( $mode = 'field_story' ) {
		return add_query_arg(
			array(
				'page' => self::PAGE_SLUG,
				'mode' => sanitize_key( $mode ),
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Enqueue styles, scripts, and WP Media Library only on the Studio screen.
	 *
	 * @param string $hook Current admin hook suffix.
	 */
	public function enqueue_assets( $hook ) {
		if ( false === strpos( (string) $hook, self::PAGE_SLUG ) ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'urbancareproject-post-studio',
			URBANCAREPROJECT_URL . 'includes/admin/css/urbancareproject-post-studio.css',
			array(),
			URBANCAREPROJECT_VERSION
		);

		wp_enqueue_script(
			'urbancareproject-post-studio',
			URBANCAREPROJECT_URL . 'includes/admin/js/urbancareproject-post-studio.js',
			array(),
			URBANCAREPROJECT_VERSION,
			true
		);

		$post_id    = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$usage_data = self::get_image_usage_map( $post_id );

		wp_localize_script(
			'urbancareproject-post-studio',
			'ucpPostStudio',
			array(
				'homeHeroIds' => $usage_data['home_hero_ids'],
				'usageMap'    => $usage_data['usage_map'],
				'studySites'  => self::get_study_sites_data(),
				'studioTypes' => self::all_types(),
			)
		);
	}

	/**
	 * Map a WP CPT slug to its default studio mode.
	 *
	 * @param string $post_type WP CPT slug.
	 * @return string
	 */
	public static function post_type_to_mode( $post_type ) {
		$map = array(
			'ucp_field_story' => 'field_story',
			'ucp_activity'    => 'activity',
			'ucp_publication' => 'publication',
			'ucp_study_site'  => 'study_site',
			'ucp_team'        => 'team',
			'ucp_partner'     => 'partner',
			'ucp_gallery'     => 'gallery',
			'ucp_page'        => 'page',
			'ucp_project'     => 'project',
		);
		return isset( $map[ $post_type ] ) ? $map[ $post_type ] : 'field_story';
	}

	/**
	 * Detect which studio classification a WP_Post currently belongs to.
	 *
	 * @param WP_Post|null $post Post object.
	 * @return string
	 */
	public static function detect_studio_type( $post ) {
		if ( ! $post instanceof WP_Post ) {
			return 'field_story';
		}
		if ( 'ucp_activity' === $post->post_type ) {
			$has_cs_term = function_exists( 'has_term' ) && has_term( self::CS_TERM_SLUG, 'ucp_activity_type', $post );
			return $has_cs_term ? 'citizen_science' : 'activity';
		}
		return self::post_type_to_mode( $post->post_type );
	}

	/**
	 * Resolve a studio type key to its WordPress CPT slug.
	 *
	 * @param string $studio_type Studio type key.
	 * @return string
	 */
	public static function studio_type_to_post_type( $studio_type ) {
		$all = self::all_types();
		return isset( $all[ $studio_type ]['post_type'] )
			? $all[ $studio_type ]['post_type']
			: 'ucp_field_story';
	}

	/**
	 * Return all attachment IDs currently used on the Home Hero Slideshow.
	 *
	 * @return int[]
	 */
	public static function get_home_hero_image_ids() {
		$ids       = array();
		$home_page = get_page_by_path( 'home', OBJECT, 'ucp_page' );
		if ( ! $home_page ) {
			return $ids;
		}

		$thumb_id = get_post_thumbnail_id( $home_page->ID );
		if ( $thumb_id ) {
			$ids[] = absint( $thumb_id );
		}

		$direct = get_post_meta( $home_page->ID, '_ucp_gallery_ids', true );
		if ( is_array( $direct ) ) {
			foreach ( $direct as $img_id ) {
				if ( absint( $img_id ) ) {
					$ids[] = absint( $img_id );
				}
			}
		}

		$related_galleries = get_post_meta( $home_page->ID, '_ucp_related_gallery_ids', true );
		if ( is_array( $related_galleries ) ) {
			foreach ( $related_galleries as $gallery_id ) {
				$gallery_imgs = get_post_meta( absint( $gallery_id ), '_ucp_gallery_ids', true );
				if ( is_array( $gallery_imgs ) ) {
					foreach ( $gallery_imgs as $img_id ) {
						if ( absint( $img_id ) ) {
							$ids[] = absint( $img_id );
						}
					}
				}
			}
		}

		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * Build an image usage & deduplication map across Home Hero Slideshow and all Urban Care posts.
	 *
	 * @param int $exclude_post_id Current post ID being edited.
	 * @return array{home_hero_ids: int[], usage_map: array<int, array{home_hero: bool, others: string[]}>}
	 */
	public static function get_image_usage_map( $exclude_post_id = 0 ) {
		$home_hero_ids = self::get_home_hero_image_ids();
		$usage_map     = array();

		foreach ( $home_hero_ids as $att_id ) {
			$usage_map[ $att_id ] = array(
				'home_hero' => true,
				'others'    => array(),
			);
		}

		$posts = get_posts(
			array(
				'post_type'      => array( 'ucp_field_story', 'ucp_activity', 'ucp_page', 'ucp_study_site', 'ucp_gallery' ),
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 250,
				'no_found_rows'  => true,
			)
		);

		foreach ( $posts as $item ) {
			if ( (int) $item->ID === (int) $exclude_post_id ) {
				continue;
			}
			$att_ids  = array();
			$thumb_id = get_post_thumbnail_id( $item->ID );
			if ( $thumb_id ) {
				$att_ids[] = absint( $thumb_id );
			}
			$gallery_ids = get_post_meta( $item->ID, '_ucp_gallery_ids', true );
			if ( is_array( $gallery_ids ) ) {
				foreach ( $gallery_ids as $gid ) {
					if ( absint( $gid ) ) {
						$att_ids[] = absint( $gid );
					}
				}
			}
			$att_ids = array_unique( $att_ids );
			$label   = get_the_title( $item );
			foreach ( $att_ids as $att_id ) {
				if ( ! isset( $usage_map[ $att_id ] ) ) {
					$usage_map[ $att_id ] = array(
						'home_hero' => false,
						'others'    => array(),
					);
				}
				if ( ! in_array( $label, $usage_map[ $att_id ]['others'], true ) ) {
					$usage_map[ $att_id ]['others'][] = $label;
				}
			}
		}

		return array(
			'home_hero_ids' => $home_hero_ids,
			'usage_map'     => $usage_map,
		);
	}

	/**
	 * Fetch all Study Sites with coordinates for selector and JS auto-fill.
	 *
	 * @return array
	 */
	public static function get_study_sites_data() {
		$sites = get_posts(
			array(
				'post_type'      => 'ucp_study_site',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$result = array();
		foreach ( $sites as $site ) {
			$location = get_post_meta( $site->ID, '_ucp_location_name', true );
			$lat      = get_post_meta( $site->ID, '_ucp_latitude', true );
			$lng      = get_post_meta( $site->ID, '_ucp_longitude', true );
			$result[] = array(
				'id'       => (int) $site->ID,
				'title'    => get_the_title( $site ),
				'location' => is_string( $location ) && '' !== trim( $location ) ? trim( $location ) : get_the_title( $site ),
				'lat'      => is_numeric( $lat ) ? (string) $lat : '',
				'lng'      => is_numeric( $lng ) ? (string) $lng : '',
			);
		}
		return $result;
	}

	/**
	 * Render the custom Urban Care Post Studio screen.
	 */
	public function render_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'urbancareproject' ) );
		}

		include URBANCAREPROJECT_PATH . 'includes/admin/partials/urbancareproject-post-studio-display.php';
	}

	/**
	 * Handle admin-post form submission for creating, updating, or reclassifying any Urban Care post.
	 */
	public function handle_save() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to save Urban Care posts.', 'urbancareproject' ) );
		}

		check_admin_referer( self::NONCE_ACTION, self::NONCE_NAME );

		$post_id = isset( $_POST['ucp_post_id'] ) ? absint( wp_unslash( $_POST['ucp_post_id'] ) ) : 0;
		if ( $post_id > 0 && ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You are not allowed to edit this post.', 'urbancareproject' ) );
		}

		$result = self::save_post_data( wp_unslash( $_POST ) );

		if ( is_wp_error( $result ) ) {
			$redirect = add_query_arg(
				array(
					'page'              => self::PAGE_SLUG,
					'post_id'           => $post_id > 0 ? $post_id : null,
					'ucp_studio_status' => 'error',
					'ucp_studio_msg'    => rawurlencode( $result->get_error_message() ),
				),
				admin_url( 'admin.php' )
			);
			wp_safe_redirect( $redirect );
			exit;
		}

		$frontend_sync = new UrbanCareProject_Frontend_Sync();
		$frontend_sync->revalidate_unified_post(
			$result['old_post_type'],
			$result['new_post_type'],
			$result['slug'],
			$result['involves_citizen_science'],
			$result['featured_grid_affected']
		);

		$redirect = add_query_arg(
			array(
				'page'                    => self::PAGE_SLUG,
				'post_id'                 => $result['post_id'],
				'ucp_studio_status'       => 'success',
				'ucp_studio_reclassified' => $result['reclassified'] ? '1' : '0',
				'ucp_studio_old_type'     => $result['old_studio_type'],
				'ucp_studio_new_type'     => $result['new_studio_type'],
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Core save & safe reclassification routine for all 9 Urban Care post types.
	 *
	 * @param array $input Raw unslashed form input.
	 * @return array|WP_Error
	 */
	public static function save_post_data( array $input ) {
		$all_types   = self::all_types();
		$studio_type = isset( $input['ucp_studio_type'] ) ? sanitize_key( $input['ucp_studio_type'] ) : 'field_story';
		if ( ! isset( $all_types[ $studio_type ] ) ) {
			$studio_type = 'field_story';
		}
		$target_post_type = self::studio_type_to_post_type( $studio_type );

		$title = isset( $input['ucp_post_title'] ) ? sanitize_text_field( $input['ucp_post_title'] ) : '';
		if ( '' === trim( $title ) ) {
			return new WP_Error( 'ucp_missing_title', __( 'A title (or bibliographic citation) is required.', 'urbancareproject' ) );
		}

		$content     = isset( $input['ucp_post_content'] ) ? wp_kses_post( $input['ucp_post_content'] ) : '';
		$excerpt     = isset( $input['ucp_post_excerpt'] ) ? sanitize_textarea_field( $input['ucp_post_excerpt'] ) : '';
		$post_status = isset( $input['ucp_post_status'] ) && in_array( $input['ucp_post_status'], array( 'publish', 'draft', 'pending' ), true )
			? $input['ucp_post_status']
			: 'publish';

		$post_id         = isset( $input['ucp_post_id'] ) ? absint( $input['ucp_post_id'] ) : 0;
		$old_post_type   = '';
		$old_studio_type = '';
		$reclassified    = false;

		if ( $post_id > 0 ) {
			$existing = get_post( $post_id );
			if ( ! $existing ) {
				return new WP_Error( 'ucp_not_found', __( 'The post you attempted to edit no longer exists.', 'urbancareproject' ) );
			}
			$old_post_type   = $existing->post_type;
			$old_studio_type = self::detect_studio_type( $existing );

			// Allow safe in-place reclassification across the 4 editorial article types.
			$can_reclassify = in_array( $old_post_type, self::RECLASSIFIABLE_POST_TYPES, true )
				&& in_array( $target_post_type, self::RECLASSIFIABLE_POST_TYPES, true );

			if ( $can_reclassify && $old_post_type !== $target_post_type ) {
				set_post_type( $post_id, $target_post_type );
				$reclassified = true;
			} elseif ( $can_reclassify && $old_studio_type !== $studio_type ) {
				$reclassified = true;
			} else {
				// Keep non-reclassifiable record types (page, study_site, team, partner, gallery, project) locked to their CPT.
				$target_post_type = $old_post_type;
				$studio_type      = self::post_type_to_mode( $old_post_type );
				if ( 'ucp_activity' === $old_post_type && isset( $input['ucp_studio_type'] ) && 'citizen_science' === sanitize_key( $input['ucp_studio_type'] ) ) {
					$studio_type = 'citizen_science';
				}
			}

			$updated = wp_update_post(
				array(
					'ID'           => $post_id,
					'post_title'   => $title,
					'post_content' => $content,
					'post_excerpt' => $excerpt,
					'post_status'  => $post_status,
				),
				true
			);
			if ( is_wp_error( $updated ) ) {
				return $updated;
			}
		} else {
			if ( in_array( $target_post_type, array( 'ucp_page', 'ucp_project' ), true ) ) {
				return new WP_Error( 'ucp_fixed_record', __( 'Editorial Pages and Project Content are fixed records and cannot be duplicated.', 'urbancareproject' ) );
			}

			$created = wp_insert_post(
				array(
					'post_type'    => $target_post_type,
					'post_title'   => $title,
					'post_content' => $content,
					'post_excerpt' => $excerpt,
					'post_status'  => $post_status,
				),
				true
			);
			if ( is_wp_error( $created ) ) {
				return $created;
			}
			$post_id         = (int) $created;
			$old_post_type   = '';
			$old_studio_type = $studio_type;
		}

		// 1. Lead / Featured Image / Portrait (shared).
		if ( array_key_exists( 'ucp_featured_image_id', $input ) ) {
			$thumb_id = absint( $input['ucp_featured_image_id'] );
			if ( $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) ) {
				set_post_thumbnail( $post_id, $thumb_id );
			} else {
				delete_post_thumbnail( $post_id );
			}
		}

		// 2. Direct Page Gallery (field_story, activity, citizen_science, study_site, gallery, page).
		if ( in_array( $studio_type, array( 'field_story', 'activity', 'citizen_science', 'study_site', 'gallery', 'page' ), true ) && array_key_exists( '_ucp_gallery_ids', $input ) ) {
			$gallery_ids = UrbanCareProject_Metadata::sanitize_image_id_array( $input['_ucp_gallery_ids'] );
			update_post_meta( $post_id, '_ucp_gallery_ids', $gallery_ids );
		}

		// 3. Shared Study Site, Location, and Coordinates (field_story, activity, citizen_science).
		if ( in_array( $studio_type, array( 'field_story', 'activity', 'citizen_science' ), true ) ) {
			$study_site_id = isset( $input['ucp_study_site_id'] ) ? absint( $input['ucp_study_site_id'] ) : 0;
			if ( $study_site_id > 0 && 'ucp_study_site' === get_post_type( $study_site_id ) ) {
				$existing_sites = get_post_meta( $post_id, '_ucp_related_site_ids', true );
				$existing_sites = is_array( $existing_sites ) ? array_values( array_filter( array_map( 'absint', $existing_sites ) ) ) : array();
				$merged_sites   = array_values( array_unique( array_merge( array( $study_site_id ), $existing_sites ) ) );
				update_post_meta( $post_id, '_ucp_related_site_ids', $merged_sites );
			} elseif ( array_key_exists( 'ucp_study_site_id', $input ) && 0 === $study_site_id ) {
				update_post_meta( $post_id, '_ucp_related_site_ids', array() );
			}

			$location = isset( $input['_ucp_location'] ) ? UrbanCareProject_Metadata::sanitize_text( $input['_ucp_location'] ) : '';
			if ( '' === $location && $study_site_id > 0 ) {
				$site_loc = get_post_meta( $study_site_id, '_ucp_location_name', true );
				$location = $site_loc ? $site_loc : get_the_title( $study_site_id );
			}
			if ( '' !== $location || array_key_exists( '_ucp_location', $input ) ) {
				update_post_meta( $post_id, '_ucp_location', $location );
			}

			if ( array_key_exists( '_ucp_latitude', $input ) ) {
				$lat = UrbanCareProject_Metadata::sanitize_latitude( $input['_ucp_latitude'] );
				update_post_meta( $post_id, '_ucp_latitude', null === $lat ? '' : $lat );
			}
			if ( array_key_exists( '_ucp_longitude', $input ) ) {
				$lng = UrbanCareProject_Metadata::sanitize_longitude( $input['_ucp_longitude'] );
				update_post_meta( $post_id, '_ucp_longitude', null === $lng ? '' : $lng );
			}
			if ( array_key_exists( '_ucp_video_url', $input ) ) {
				update_post_meta( $post_id, '_ucp_video_url', UrbanCareProject_Metadata::sanitize_url( $input['_ucp_video_url'] ) );
			}
		}

		// 4. Shared Theme Taxonomy (`ucp_theme` on field_story, activity, citizen_science, team).
		if ( in_array( $studio_type, array( 'field_story', 'activity', 'citizen_science', 'team' ), true ) && array_key_exists( 'ucp_themes_present', $input ) ) {
			$raw_themes = isset( $input['ucp_themes'] ) && is_array( $input['ucp_themes'] ) ? $input['ucp_themes'] : array();
			$term_slugs = array();
			foreach ( $raw_themes as $raw_slug ) {
				$slug = sanitize_title( $raw_slug );
				if ( '' === $slug ) {
					continue;
				}
				if ( ! term_exists( $slug, 'ucp_theme' ) && isset( self::CANONICAL_THEMES[ $slug ] ) ) {
					wp_insert_term( self::CANONICAL_THEMES[ $slug ], 'ucp_theme', array( 'slug' => $slug ) );
				}
				if ( term_exists( $slug, 'ucp_theme' ) ) {
					$term_slugs[] = $slug;
				}
			}
			wp_set_object_terms( $post_id, array_values( array_unique( $term_slugs ) ), 'ucp_theme', false );
		}

		// 5. Type-specific metadata handlers.
		if ( 'field_story' === $studio_type ) {
			if ( array_key_exists( '_ucp_audio_attachment_id', $input ) ) {
				update_post_meta( $post_id, '_ucp_audio_attachment_id', absint( $input['_ucp_audio_attachment_id'] ) );
			}
			if ( array_key_exists( '_ucp_audio_transcript', $input ) ) {
				update_post_meta( $post_id, '_ucp_audio_transcript', UrbanCareProject_Metadata::sanitize_textarea( $input['_ucp_audio_transcript'] ) );
			}
			if ( array_key_exists( '_ucp_creator_credit', $input ) ) {
				update_post_meta( $post_id, '_ucp_creator_credit', UrbanCareProject_Metadata::sanitize_text( $input['_ucp_creator_credit'] ) );
			}
			if ( array_key_exists( '_ucp_closing_statement', $input ) ) {
				update_post_meta( $post_id, '_ucp_closing_statement', UrbanCareProject_Metadata::sanitize_textarea( $input['_ucp_closing_statement'] ) );
			}
		}

		if ( 'activity' === $studio_type || 'citizen_science' === $studio_type ) {
			if ( array_key_exists( '_ucp_start_date', $input ) ) {
				$start_date = UrbanCareProject_Metadata::sanitize_date( $input['_ucp_start_date'] );
				update_post_meta( $post_id, '_ucp_start_date', $start_date );
			}
			$ongoing = ! empty( $input['_ucp_ongoing'] );
			if ( array_key_exists( 'ucp_timing_present', $input ) ) {
				update_post_meta( $post_id, '_ucp_ongoing', $ongoing );
			}
			if ( array_key_exists( '_ucp_end_date', $input ) ) {
				$end_date   = UrbanCareProject_Metadata::sanitize_date( $input['_ucp_end_date'] );
				$start_date = isset( $start_date ) ? $start_date : get_post_meta( $post_id, '_ucp_start_date', true );
				if ( $ongoing || ( $start_date && $end_date && $end_date < $start_date ) ) {
					$end_date = '';
				}
				update_post_meta( $post_id, '_ucp_end_date', $end_date );
			}

			$existing_types = wp_get_object_terms( $post_id, 'ucp_activity_type', array( 'fields' => 'slugs' ) );
			if ( is_wp_error( $existing_types ) || ! is_array( $existing_types ) ) {
				$existing_types = array();
			}

			if ( 'citizen_science' === $studio_type ) {
				if ( ! term_exists( self::CS_TERM_SLUG, 'ucp_activity_type' ) ) {
					wp_insert_term( self::CS_TERM_NAME, 'ucp_activity_type', array( 'slug' => self::CS_TERM_SLUG ) );
				}
				if ( ! in_array( self::CS_TERM_SLUG, $existing_types, true ) ) {
					$existing_types[] = self::CS_TERM_SLUG;
				}
				wp_set_object_terms( $post_id, array_values( array_unique( $existing_types ) ), 'ucp_activity_type', false );

				if ( array_key_exists( '_ucp_citizen_science_category', $input ) ) {
					$cs_category = UrbanCareProject_Metadata::sanitize_citizen_science_category( $input['_ucp_citizen_science_category'] );
					update_post_meta( $post_id, '_ucp_citizen_science_category', $cs_category );
				}
			} else {
				$filtered_types = array_values( array_diff( $existing_types, array( self::CS_TERM_SLUG ) ) );
				if ( empty( $filtered_types ) && term_exists( 'fieldwork', 'ucp_activity_type' ) ) {
					$filtered_types = array( 'fieldwork' );
				}
				wp_set_object_terms( $post_id, $filtered_types, 'ucp_activity_type', false );
			}
		}

		if ( 'publication' === $studio_type ) {
			if ( array_key_exists( 'ucp_pub_team_present', $input ) ) {
				$team_ids = isset( $input['_ucp_related_team_ids'] ) ? UrbanCareProject_Metadata::sanitize_team_id_array( $input['_ucp_related_team_ids'] ) : array();
				update_post_meta( $post_id, '_ucp_related_team_ids', $team_ids );
			}
			if ( array_key_exists( '_ucp_author_display', $input ) ) {
				update_post_meta( $post_id, '_ucp_author_display', UrbanCareProject_Metadata::sanitize_text( $input['_ucp_author_display'] ) );
			}
			if ( array_key_exists( '_ucp_publication_year', $input ) ) {
				$year = UrbanCareProject_Metadata::sanitize_publication_year( $input['_ucp_publication_year'] );
				update_post_meta( $post_id, '_ucp_publication_year', $year );
				$existing_date = get_post_meta( $post_id, '_ucp_publication_date', true );
				if ( $year > 0 && ( empty( $existing_date ) || (int) substr( (string) $existing_date, 0, 4 ) !== $year ) ) {
					update_post_meta( $post_id, '_ucp_publication_date', sprintf( '%04d-01-01', $year ) );
				}
			}
			if ( array_key_exists( '_ucp_journal', $input ) ) {
				update_post_meta( $post_id, '_ucp_journal', UrbanCareProject_Metadata::sanitize_text( $input['_ucp_journal'] ) );
			}
			if ( array_key_exists( '_ucp_publication_type', $input ) ) {
				update_post_meta( $post_id, '_ucp_publication_type', UrbanCareProject_Metadata::sanitize_publication_type( $input['_ucp_publication_type'] ) );
			}
			if ( array_key_exists( '_ucp_doi_url', $input ) ) {
				update_post_meta( $post_id, '_ucp_doi_url', UrbanCareProject_Metadata::sanitize_url( $input['_ucp_doi_url'] ) );
			}
			if ( array_key_exists( '_ucp_pdf_attachment_id', $input ) ) {
				update_post_meta( $post_id, '_ucp_pdf_attachment_id', absint( $input['_ucp_pdf_attachment_id'] ) );
			}
		}

		if ( 'study_site' === $studio_type ) {
			if ( array_key_exists( '_ucp_location_name', $input ) ) {
				update_post_meta( $post_id, '_ucp_location_name', UrbanCareProject_Metadata::sanitize_text( $input['_ucp_location_name'] ) );
			}
			if ( array_key_exists( '_ucp_site_category', $input ) ) {
				update_post_meta( $post_id, '_ucp_site_category', UrbanCareProject_Metadata::sanitize_text( $input['_ucp_site_category'] ) );
			}
			if ( array_key_exists( '_ucp_latitude', $input ) ) {
				$lat = UrbanCareProject_Metadata::sanitize_latitude( $input['_ucp_latitude'] );
				update_post_meta( $post_id, '_ucp_latitude', null === $lat ? '' : $lat );
			}
			if ( array_key_exists( '_ucp_longitude', $input ) ) {
				$lng = UrbanCareProject_Metadata::sanitize_longitude( $input['_ucp_longitude'] );
				update_post_meta( $post_id, '_ucp_longitude', null === $lng ? '' : $lng );
			}
			if ( array_key_exists( 'ucp_site_meta_present', $input ) ) {
				update_post_meta( $post_id, '_ucp_coordinates_verified', ! empty( $input['_ucp_coordinates_verified'] ) );
			}
		}

		if ( 'team' === $studio_type ) {
			$team_text_keys = array( '_ucp_role', '_ucp_institutional_affiliation' );
			foreach ( $team_text_keys as $k ) {
				if ( array_key_exists( $k, $input ) ) {
					update_post_meta( $post_id, $k, UrbanCareProject_Metadata::sanitize_text( $input[ $k ] ) );
				}
			}
			$team_url_keys = array( '_ucp_orcid_url', '_ucp_google_scholar_url', '_ucp_researchgate_url', '_ucp_portfolio_url', '_ucp_linkedin_url' );
			foreach ( $team_url_keys as $k ) {
				if ( array_key_exists( $k, $input ) ) {
					update_post_meta( $post_id, $k, UrbanCareProject_Metadata::sanitize_url( $input[ $k ] ) );
				}
			}
			if ( array_key_exists( '_ucp_public_email', $input ) ) {
				update_post_meta( $post_id, '_ucp_public_email', UrbanCareProject_Metadata::sanitize_email_value( $input['_ucp_public_email'] ) );
			}
			if ( array_key_exists( 'ucp_team_meta_present', $input ) ) {
				update_post_meta( $post_id, '_ucp_show_email', ! empty( $input['_ucp_show_email'] ) );
			}
			if ( array_key_exists( '_ucp_display_order', $input ) ) {
				update_post_meta( $post_id, '_ucp_display_order', UrbanCareProject_Metadata::sanitize_integer( $input['_ucp_display_order'] ) );
			}
		}

		if ( 'partner' === $studio_type ) {
			if ( array_key_exists( '_ucp_partner_type', $input ) ) {
				update_post_meta( $post_id, '_ucp_partner_type', UrbanCareProject_Metadata::sanitize_partner_type( $input['_ucp_partner_type'] ) );
			}
			if ( array_key_exists( '_ucp_project_role', $input ) ) {
				update_post_meta( $post_id, '_ucp_project_role', UrbanCareProject_Metadata::sanitize_textarea( $input['_ucp_project_role'] ) );
			}
			if ( array_key_exists( '_ucp_about', $input ) ) {
				update_post_meta( $post_id, '_ucp_about', UrbanCareProject_Metadata::sanitize_textarea( $input['_ucp_about'] ) );
			}
			if ( array_key_exists( '_ucp_website_url', $input ) ) {
				update_post_meta( $post_id, '_ucp_website_url', UrbanCareProject_Metadata::sanitize_url( $input['_ucp_website_url'] ) );
			}
			if ( array_key_exists( '_ucp_media_id', $input ) ) {
				$logo_id = absint( $input['_ucp_media_id'] );
				update_post_meta( $post_id, '_ucp_media_id', $logo_id );
				if ( $logo_id > 0 && wp_attachment_is_image( $logo_id ) ) {
					set_post_thumbnail( $post_id, $logo_id );
				}
			}
		}

		if ( 'page' === $studio_type ) {
			if ( array_key_exists( '_ucp_hero_eyebrow', $input ) ) {
				update_post_meta( $post_id, '_ucp_hero_eyebrow', UrbanCareProject_Metadata::sanitize_text( $input['_ucp_hero_eyebrow'] ) );
			}
			if ( array_key_exists( '_ucp_hero_cta_label', $input ) ) {
				update_post_meta( $post_id, '_ucp_hero_cta_label', UrbanCareProject_Metadata::sanitize_text( $input['_ucp_hero_cta_label'] ) );
			}
			if ( array_key_exists( '_ucp_hero_cta_url', $input ) ) {
				update_post_meta( $post_id, '_ucp_hero_cta_url', UrbanCareProject_Metadata::sanitize_relative_or_url( $input['_ucp_hero_cta_url'] ) );
			}
			if ( array_key_exists( '_ucp_seo_title', $input ) ) {
				update_post_meta( $post_id, '_ucp_seo_title', UrbanCareProject_Metadata::sanitize_text( $input['_ucp_seo_title'] ) );
			}
			if ( array_key_exists( '_ucp_seo_description', $input ) ) {
				update_post_meta( $post_id, '_ucp_seo_description', UrbanCareProject_Metadata::sanitize_textarea( $input['_ucp_seo_description'] ) );
			}
			if ( array_key_exists( 'ucp_page_galleries_present', $input ) ) {
				$rel_galleries = isset( $input['_ucp_related_gallery_ids'] ) ? UrbanCareProject_Metadata::sanitize_gallery_id_array( $input['_ucp_related_gallery_ids'] ) : array();
				update_post_meta( $post_id, '_ucp_related_gallery_ids', $rel_galleries );
			}
		}

		if ( 'project' === $studio_type ) {
			if ( array_key_exists( '_ucp_hero_eyebrow', $input ) ) {
				update_post_meta( $post_id, '_ucp_hero_eyebrow', UrbanCareProject_Metadata::sanitize_text( $input['_ucp_hero_eyebrow'] ) );
			}
			foreach ( array( '_ucp_funding_statement', '_ucp_methodology_summary', '_ucp_participation_summary', '_ucp_study_area_overview', '_ucp_seo_description' ) as $k ) {
				if ( array_key_exists( $k, $input ) ) {
					update_post_meta( $post_id, $k, UrbanCareProject_Metadata::sanitize_textarea( $input[ $k ] ) );
				}
			}
			if ( array_key_exists( '_ucp_objectives', $input ) ) {
				update_post_meta( $post_id, '_ucp_objectives', UrbanCareProject_Metadata::sanitize_text_array( $input['_ucp_objectives'] ) );
			}
			if ( array_key_exists( '_ucp_seo_title', $input ) ) {
				update_post_meta( $post_id, '_ucp_seo_title', UrbanCareProject_Metadata::sanitize_text( $input['_ucp_seo_title'] ) );
			}
		}

		// 6. Homepage Featured Grid Toggle (`urbancare_featured_grid_ids`).
		$featured_ids = get_option( 'urbancare_featured_grid_ids', array() );
		if ( ! is_array( $featured_ids ) ) {
			$featured_ids = array();
		}
		$featured_ids = array_values( array_unique( array_filter( array_map( 'absint', $featured_ids ) ) ) );
		$was_in_grid  = in_array( $post_id, $featured_ids, true );
		$want_in_grid = ! empty( $input['ucp_in_featured_grid'] );
		$grid_changed = false;

		if ( array_key_exists( 'ucp_featured_grid_present', $input ) || $want_in_grid ) {
			if ( $want_in_grid && ! $was_in_grid ) {
				$featured_ids[] = $post_id;
				update_option( 'urbancare_featured_grid_ids', $featured_ids );
				$grid_changed = true;
			} elseif ( ! $want_in_grid && $was_in_grid && array_key_exists( 'ucp_featured_grid_present', $input ) ) {
				$featured_ids = array_values( array_diff( $featured_ids, array( $post_id ) ) );
				update_option( 'urbancare_featured_grid_ids', $featured_ids );
				$grid_changed = true;
			}
		}

		$saved_post = get_post( $post_id );

		return array(
			'post_id'                  => $post_id,
			'slug'                     => $saved_post ? $saved_post->post_name : '',
			'old_post_type'            => $old_post_type,
			'new_post_type'            => $target_post_type,
			'old_studio_type'          => $old_studio_type,
			'new_studio_type'          => $studio_type,
			'reclassified'             => $reclassified,
			'involves_citizen_science' => 'citizen_science' === $old_studio_type || 'citizen_science' === $studio_type,
			'featured_grid_affected'   => $grid_changed || $was_in_grid || $want_in_grid || 'gallery' === $studio_type || 'page' === $studio_type,
		);
	}
}
