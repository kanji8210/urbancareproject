<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UrbanCareProject_Admin {
	private $plugin_name;
	private $version;

	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	public function add_plugin_admin_menu() {
		add_menu_page(
			__( 'Urban Care Project', 'urbancareproject' ),
			__( 'Urban Care', 'urbancareproject' ),
			'edit_posts',
			'urbancareproject-settings',
			array( $this, 'display_plugin_setup_page' ),
			'dashicons-location-alt',
			3
		);

		// Quick Create shortcuts for every Urban Care content type under the Urban Care menu.
		add_submenu_page(
			'urbancareproject-settings',
			__( 'Add Field Story', 'urbancareproject' ),
			__( '↳ Add Field Story', 'urbancareproject' ),
			'edit_posts',
			'admin.php?page=urbancare-post-studio&mode=field_story'
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Add Project Activity', 'urbancareproject' ),
			__( '↳ Add Project Activity', 'urbancareproject' ),
			'edit_posts',
			'admin.php?page=urbancare-post-studio&mode=activity'
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Add Citizens & Science', 'urbancareproject' ),
			__( '↳ Add Citizens & Science', 'urbancareproject' ),
			'edit_posts',
			'admin.php?page=urbancare-post-studio&mode=citizen_science'
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Add Publication', 'urbancareproject' ),
			__( '↳ Add Publication', 'urbancareproject' ),
			'edit_posts',
			'admin.php?page=urbancare-post-studio&mode=publication'
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Edit Visually on Site', 'urbancareproject' ),
			__( 'Edit Visually on Site ↗', 'urbancareproject' ),
			'edit_pages',
			'urbancare-launch-visual',
			array( $this, 'redirect_to_visual_editor' )
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Homepage Featured Grid', 'urbancareproject' ),
			__( 'Featured Grid', 'urbancareproject' ),
			'edit_posts',
			'urbancare-featured-grid',
			array( $this, 'display_featured_grid_page' )
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Site Copy & Global UI', 'urbancareproject' ),
			__( 'Site Copy & Global UI', 'urbancareproject' ),
			'edit_pages',
			'urbancare-site-copy',
			array( $this, 'display_site_copy_page' )
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Citizens & Science', 'urbancareproject' ),
			__( 'Citizens & Science', 'urbancareproject' ),
			'edit_posts',
			'edit.php?post_type=ucp_activity&ucp_activity_type=citizen-science'
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Add Study Site', 'urbancareproject' ),
			__( '↳ Add Study Site', 'urbancareproject' ),
			'edit_posts',
			'admin.php?page=urbancare-post-studio&mode=study_site'
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Add Team Member', 'urbancareproject' ),
			__( '↳ Add Team Member', 'urbancareproject' ),
			'edit_posts',
			'admin.php?page=urbancare-post-studio&mode=team'
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Add Partner', 'urbancareproject' ),
			__( '↳ Add Partner', 'urbancareproject' ),
			'edit_posts',
			'admin.php?page=urbancare-post-studio&mode=partner'
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Add Gallery', 'urbancareproject' ),
			__( '↳ Add Gallery', 'urbancareproject' ),
			'edit_posts',
			'admin.php?page=urbancare-post-studio&mode=gallery'
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Project Content', 'urbancareproject' ),
			__( 'Project Content', 'urbancareproject' ),
			'edit_posts',
			'ucp-project-content',
			array( $this, 'open_project_content' )
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Overview & Settings', 'urbancareproject' ),
			__( 'Settings', 'urbancareproject' ),
			'edit_posts',
			'urbancareproject-settings',
			array( $this, 'display_plugin_setup_page' )
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Stats & Logs', 'urbancareproject' ),
			__( 'Stats & Logs', 'urbancareproject' ),
			'manage_options',
			'urbancareproject-stats',
			array( $this, 'display_stats_page' )
		);
	}

	/**
	 * Deduplicate and logically group all Urban Care submenu items.
	 */
	public function organize_admin_menu() {
		global $submenu;
		$parent = 'urbancareproject-settings';
		if ( empty( $submenu[ $parent ] ) || ! is_array( $submenu[ $parent ] ) ) {
			return;
		}

		$ordered_slugs = array(
			'urbancare-post-studio',
			'admin.php?page=urbancare-post-studio&mode=field_story',
			'admin.php?page=urbancare-post-studio&mode=activity',
			'admin.php?page=urbancare-post-studio&mode=citizen_science',
			'admin.php?page=urbancare-post-studio&mode=publication',
			'urbancare-launch-visual',
			'edit.php?post_type=ucp_page',
			'urbancare-featured-grid',
			'urbancare-site-copy',
			'edit.php?post_type=ucp_field_story',
			'edit.php?post_type=ucp_activity',
			'edit.php?post_type=ucp_activity&ucp_activity_type=citizen-science',
			'edit.php?post_type=ucp_publication',
			'edit.php?post_type=ucp_study_site',
			'admin.php?page=urbancare-post-studio&mode=study_site',
			'edit.php?post_type=ucp_team',
			'admin.php?page=urbancare-post-studio&mode=team',
			'edit.php?post_type=ucp_partner',
			'admin.php?page=urbancare-post-studio&mode=partner',
			'edit.php?post_type=ucp_gallery',
			'admin.php?page=urbancare-post-studio&mode=gallery',
			'ucp-project-content',
			'urbancareproject-settings',
			'urbancareproject-stats',
		);

		// Hide redundant auto-registered singleton CPT entries (`ucp_project` is linked via `ucp-project-content`).
		$hidden_slugs = array(
			'edit.php?post_type=ucp_project',
			'edit.php?post_type=ucp_site_content',
		);

		$by_slug   = array();
		$remaining = array();
		foreach ( $submenu[ $parent ] as $item ) {
			$slug = isset( $item[2] ) ? $item[2] : '';
			if ( in_array( $slug, $hidden_slugs, true ) ) {
				continue;
			}
			if ( isset( $by_slug[ $slug ] ) ) {
				continue;
			}
			$by_slug[ $slug ] = $item;
		}

		$sorted = array();
		foreach ( $ordered_slugs as $slug ) {
			if ( isset( $by_slug[ $slug ] ) ) {
				$sorted[] = $by_slug[ $slug ];
				unset( $by_slug[ $slug ] );
			}
		}
		foreach ( $by_slug as $leftover ) {
			$remaining[] = $leftover;
		}

		$submenu[ $parent ] = array_merge( $sorted, $remaining ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	public function redirect_to_visual_editor() {
		if ( ! class_exists( 'UrbanCareProject_Visual_Editor' ) || ! UrbanCareProject_Visual_Editor::is_authorized_editor( wp_get_current_user() ) ) {
			wp_die( esc_html__( 'Only Administrators and Editors can launch Visual Edit Mode.', 'urbancareproject' ) );
		}
		wp_safe_redirect( UrbanCareProject_Visual_Editor::launch_url( '/' ) );
		exit;
	}

	public function open_project_content() {
		$project_id = UrbanCareProject_Seeder::canonical_project_id();
		if ( $project_id ) {
			wp_safe_redirect( UrbanCareProject_Post_Studio::edit_url( $project_id ) );
			exit;
		}
		wp_die( esc_html__( 'The canonical Project record is unavailable. Reactivate the plugin to create it.', 'urbancareproject' ) );
	}

	public function register_settings() {
		register_setting(
			'urbancareproject_options_group',
			'ucp_nextjs_url',
			array( 'sanitize_callback' => array( $this, 'sanitize_frontend_url' ) )
		);
		register_setting(
			'urbancareproject_options_group',
			'ucp_revalidate_secret',
			array( 'sanitize_callback' => array( $this, 'sanitize_secret' ) )
		);
		register_setting(
			'urbancareproject_options_group',
			'ucp_vercel_deploy_webhook',
			array( 'sanitize_callback' => array( $this, 'sanitize_webhook_url' ) )
		);
		register_setting(
			'urbancareproject_options_group',
			'ucp_google_maps_api_key',
			array( 'sanitize_callback' => array( $this, 'sanitize_map_api_key' ) )
		);
		register_setting(
			'urbancareproject_options_group',
			'urbancare_featured_grid_ids',
			array( 'sanitize_callback' => array( $this, 'sanitize_featured_grid_ids' ) )
		);
	}

	public function sanitize_featured_grid_ids( $value ) {
		if ( empty( $value ) ) {
			return array();
		}
		if ( is_string( $value ) ) {
			$value = explode( ',', $value );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}
		return array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) );
	}

	public function sanitize_map_api_key( $value ) {
		$value = trim( sanitize_text_field( $value ) );
		if ( '' === $value ) {
			return '';
		}
		if ( ! preg_match( '/^[A-Za-z0-9_\-]{20,100}$/', $value ) ) {
			add_settings_error( 'ucp_google_maps_api_key', 'ucp_google_maps_api_key_invalid', __( 'The Google Maps API key looks invalid and was not saved.', 'urbancareproject' ) );
			return get_option( 'ucp_google_maps_api_key', '' );
		}
		return $value;
	}

	public function sanitize_frontend_url( $value ) {
		return untrailingslashit( esc_url_raw( $value ) );
	}

	public function sanitize_secret( $value ) {
		if ( isset( $_POST['ucp_clear_revalidate_secret'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return '';
		}
		$value = sanitize_text_field( $value );
		return '' === $value ? get_option( 'ucp_revalidate_secret', '' ) : $value;
	}

	public function sanitize_webhook_url( $value ) {
		if ( isset( $_POST['ucp_clear_vercel_deploy_webhook'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return '';
		}
		if ( '' === $value ) {
			return get_option( 'ucp_vercel_deploy_webhook', '' );
		}
		$url = esc_url_raw( $value );
		if ( 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) ) {
			add_settings_error( 'ucp_vercel_deploy_webhook', 'ucp_webhook_https', __( 'The Vercel deploy webhook must use HTTPS.', 'urbancareproject' ) );
			return get_option( 'ucp_vercel_deploy_webhook', '' );
		}
		return $url;
	}

	public function display_plugin_setup_page() {
		include URBANCAREPROJECT_PATH . 'includes/admin/partials/urbancareproject-admin-display.php';
	}

	public function display_stats_page() {
		include URBANCAREPROJECT_PATH . 'includes/admin/partials/urbancareproject-stats-display.php';
	}

	public function display_featured_grid_page() {
		include URBANCAREPROJECT_PATH . 'includes/admin/partials/urbancareproject-featured-grid-display.php';
	}

	public function display_site_copy_page() {
		include URBANCAREPROJECT_PATH . 'includes/admin/partials/urbancareproject-site-copy-display.php';
	}
}
