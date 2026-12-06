<?php
/**
 * Contract test for Urban Care Admin Menu structure:
 * - Top-level menu accessible to editors (`edit_posts`).
 * - Includes Unified Post Studio, all "Add New" post-type shortcuts, Citizens & Science,
 *   Edit Visually on Site, Featured Grid, Site Copy & Global UI, Editorial Pages, and CPT archives.
 * - Deduplicates singleton CPT entries (`ucp_project`, `ucp_site_content`) and orders cleanly.
 */

define( 'ABSPATH', __DIR__ );

$GLOBALS['menu']    = array();
$GLOBALS['submenu'] = array();

function __( $t ) { return $t; }

function add_menu_page( $page_title, $menu_title, $capability, $menu_slug ) {
	$GLOBALS['menu'][] = array( $menu_title, $capability, $menu_slug, $page_title );
}

function add_submenu_page( $parent_slug, $page_title, $menu_title, $capability, $menu_slug ) {
	$GLOBALS['submenu'][ $parent_slug ][] = array( $menu_title, $capability, $menu_slug, $page_title );
}

require dirname( __DIR__ ) . '/includes/admin/class-urbancareproject-admin.php';
require dirname( __DIR__ ) . '/includes/admin/class-urbancareproject-post-studio.php';

$admin  = new UrbanCareProject_Admin( 'urbancareproject', '1.6.1' );
$studio = new UrbanCareProject_Post_Studio();

$admin->add_plugin_admin_menu();
$studio->add_admin_menu();

// Simulate WordPress auto-adding CPT submenus with show_in_menu => urbancareproject-settings.
foreach ( array( 'ucp_page', 'ucp_gallery', 'ucp_project', 'ucp_site_content', 'ucp_activity', 'ucp_publication', 'ucp_team', 'ucp_partner', 'ucp_study_site', 'ucp_field_story' ) as $pt ) {
	add_submenu_page( 'urbancareproject-settings', $pt, $pt, 'edit_posts', 'edit.php?post_type=' . $pt );
}

$admin->organize_admin_menu();

if ( 'edit_posts' !== $GLOBALS['menu'][0][1] ) {
	throw new RuntimeException( 'Top-level Urban Care menu must allow edit_posts for Editors.' );
}

$slugs = array_map( function ( $item ) { return $item[2]; }, $GLOBALS['submenu']['urbancareproject-settings'] );

$required = array(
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

if ( $slugs !== $required ) {
	throw new RuntimeException( 'Admin menu order/items mismatch: ' . json_encode( $slugs ) );
}

echo "WordPress Admin Menu contract passed\n";
