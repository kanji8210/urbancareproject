<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UrbanCareProject_Activator {
	public static function activate() {
		require_once URBANCAREPROJECT_PATH . 'includes/content/class-urbancareproject-content-types.php';
		require_once URBANCAREPROJECT_PATH . 'includes/content/class-urbancareproject-metadata.php';
		require_once URBANCAREPROJECT_PATH . 'includes/content/class-urbancareproject-seeder.php';
		require_once URBANCAREPROJECT_PATH . 'includes/content/class-urbancareproject-prefill.php';

		$content_types = new UrbanCareProject_Content_Types();
		$content_types->register();
		$seeder = new UrbanCareProject_Seeder();
		$seeder->seed();
		$prefill = new UrbanCareProject_Prefill();
		$prefill->seed();
		flush_rewrite_rules();
	}
}
