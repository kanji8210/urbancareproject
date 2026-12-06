<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UrbanCareProject {
	protected $loader;
	protected $plugin_name;
	protected $version;

	public function __construct() {
		$this->plugin_name = 'urbancareproject';
		$this->version     = URBANCAREPROJECT_VERSION;

		$this->load_dependencies();
		$this->define_admin_hooks();
		$this->define_api_hooks();
	}

	private function load_dependencies() {
		require_once URBANCAREPROJECT_PATH . 'includes/class-urbancareproject-loader.php';
		require_once URBANCAREPROJECT_PATH . 'includes/content/class-urbancareproject-content-types.php';
		require_once URBANCAREPROJECT_PATH . 'includes/content/class-urbancareproject-metadata.php';
		require_once URBANCAREPROJECT_PATH . 'includes/content/class-urbancareproject-seeder.php';
		require_once URBANCAREPROJECT_PATH . 'includes/content/class-urbancareproject-prefill.php';
		require_once URBANCAREPROJECT_PATH . 'includes/admin/class-urbancareproject-admin.php';
		require_once URBANCAREPROJECT_PATH . 'includes/admin/class-urbancareproject-fields.php';
		require_once URBANCAREPROJECT_PATH . 'includes/admin/class-urbancareproject-post-studio.php';
		require_once URBANCAREPROJECT_PATH . 'includes/admin/class-urbancareproject-visual-editor.php';
		require_once URBANCAREPROJECT_PATH . 'includes/api/class-urbancareproject-serializer.php';
		require_once URBANCAREPROJECT_PATH . 'includes/api/class-urbancareproject-rest-api.php';
		require_once URBANCAREPROJECT_PATH . 'includes/integration/class-urbancareproject-frontend-sync.php';

		$this->loader = new UrbanCareProject_Loader();
	}

	private function define_admin_hooks() {
		$content_types = new UrbanCareProject_Content_Types();
		$metadata      = new UrbanCareProject_Metadata();
		$seeder        = new UrbanCareProject_Seeder();
		$prefill       = new UrbanCareProject_Prefill();
		$admin = new UrbanCareProject_Admin( $this->plugin_name, $this->version );
		$fields = new UrbanCareProject_Fields();
		$post_studio = new UrbanCareProject_Post_Studio();
		$visual_editor = new UrbanCareProject_Visual_Editor();
		$frontend_sync = new UrbanCareProject_Frontend_Sync();

		$this->loader->add_action( 'init', $content_types, 'register' );
		$this->loader->add_action( 'init', $metadata, 'register' );
		$this->loader->add_action( 'admin_init', $metadata, 'maybe_migrate_activity_dates' );
		$this->loader->add_action( 'admin_init', $seeder, 'maybe_seed' );
		$this->loader->add_action( 'admin_init', $prefill, 'maybe_seed' );
		$this->loader->add_action( 'admin_notices', $prefill, 'admin_notice' );
		$this->loader->add_filter( 'wp_insert_post_empty_content', $seeder, 'prevent_additional_project', 10, 2 );
		$this->loader->add_action( 'admin_menu', $admin, 'add_plugin_admin_menu' );
		$this->loader->add_action( 'admin_menu', $post_studio, 'add_admin_menu', 20 );
		$this->loader->add_action( 'admin_menu', $admin, 'organize_admin_menu', 999 );
		$this->loader->add_action( 'admin_enqueue_scripts', $post_studio, 'enqueue_assets' );
		$this->loader->add_action( 'admin_post_ucp_save_unified_post', $post_studio, 'handle_save' );
		$this->loader->add_filter( 'post_row_actions', $post_studio, 'add_row_actions', 10, 2 );
		$this->loader->add_filter( 'get_edit_post_link', $post_studio, 'filter_edit_post_link', 10, 3 );
		$this->loader->add_action( 'load-post.php', $post_studio, 'redirect_default_edit_screen' );
		$this->loader->add_action( 'load-post-new.php', $post_studio, 'redirect_default_new_screen' );
		$this->loader->add_action( 'admin_bar_menu', $visual_editor, 'add_admin_bar_button', 95 );
		$this->loader->add_filter( 'post_row_actions', $visual_editor, 'add_page_row_actions', 10, 2 );
		$this->loader->add_action( 'admin_post_ucp_launch_visual_editor', $visual_editor, 'handle_launch_visual_editor' );
		$this->loader->add_action( 'admin_init', $admin, 'register_settings' );
		$this->loader->add_action( 'add_meta_boxes', $fields, 'add_meta_boxes' );
		$this->loader->add_action( 'save_post', $fields, 'save', 10, 2 );
		$this->loader->add_action( 'admin_enqueue_scripts', $fields, 'enqueue_assets' );
		$this->loader->add_action( 'wp_ajax_ucp_create_study_site', $fields, 'create_study_site' );
		$this->loader->add_filter( 'enter_title_here', $fields, 'title_placeholder', 10, 2 );
		$this->loader->add_filter( 'attachment_fields_to_edit', $fields, 'attachment_fields_to_edit', 10, 2 );
		$this->loader->add_filter( 'attachment_fields_to_save', $fields, 'attachment_fields_to_save', 10, 2 );
		$this->loader->add_action( 'transition_post_status', $frontend_sync, 'content_status_changed', 10, 3 );
		$this->loader->add_action( 'save_post', $frontend_sync, 'content_saved', 20, 2 );
		$this->loader->add_action( 'admin_post_ucp_test_revalidation', $frontend_sync, 'test_revalidation' );
		$this->loader->add_action( 'admin_post_ucp_trigger_deploy', $frontend_sync, 'trigger_deploy' );
		$this->loader->add_action( 'add_option_ucp_google_maps_api_key', $frontend_sync, 'map_settings_saved' );
		$this->loader->add_action( 'update_option_ucp_google_maps_api_key', $frontend_sync, 'map_settings_saved' );
		$this->loader->add_action( 'add_option_urbancare_featured_grid_ids', $frontend_sync, 'featured_grid_saved' );
		$this->loader->add_action( 'update_option_urbancare_featured_grid_ids', $frontend_sync, 'featured_grid_saved' );
	}

	private function define_api_hooks() {
		$api           = new UrbanCareProject_REST_API();
		$visual_editor = new UrbanCareProject_Visual_Editor();
		$this->loader->add_action( 'rest_api_init', $api, 'register_routes' );
		$this->loader->add_action( 'rest_api_init', $visual_editor, 'register_rest_routes' );
	}

	public function run() {
		$this->loader->run();
	}
}
