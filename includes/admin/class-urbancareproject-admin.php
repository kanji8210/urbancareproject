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
			'manage_options',
			'urbancareproject-settings',
			array( $this, 'display_plugin_setup_page' ),
			'dashicons-location-alt',
			3
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Editorial Pages', 'urbancareproject' ),
			__( 'Editorial Pages', 'urbancareproject' ),
			'edit_posts',
			'edit.php?post_type=ucp_page'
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
			__( 'Homepage Featured Grid', 'urbancareproject' ),
			__( 'Featured Grid', 'urbancareproject' ),
			'edit_posts',
			'urbancare-featured-grid',
			array( $this, 'display_featured_grid_page' )
		);

		add_submenu_page(
			'urbancareproject-settings',
			__( 'Settings', 'urbancareproject' ),
			__( 'Settings', 'urbancareproject' ),
			'manage_options',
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

	public function open_project_content() {
		$project_id = UrbanCareProject_Seeder::canonical_project_id();
		if ( $project_id ) {
			wp_safe_redirect( admin_url( 'post.php?post=' . $project_id . '&action=edit' ) );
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
}
