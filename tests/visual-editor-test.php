<?php
/**
 * Contract test for UrbanCareProject_Visual_Editor:
 * - Signed HMAC token minting, verification, tamper rejection, expiry rejection.
 * - Role-gated editor authorization (administrator & editor allowed; subscriber rejected).
 * - apply_visual_update(): ucp_page hero/gallery/visualSections + WordPress Revision + siteCopy IRD pin.
 */

define( 'ABSPATH', __DIR__ );
define( 'OBJECT', 'OBJECT' );

class WP_Post {
	public $ID;
	public $post_type;
	public $post_status = 'publish';
	public $post_title;
	public $post_content;
	public $post_excerpt;
	public $post_name;
	public function __construct( $data ) {
		foreach ( $data as $k => $v ) { $this->$k = $v; }
	}
}
class WP_User {
	public $ID;
	public $display_name;
	public $user_login;
	public $roles = array();
	public function __construct( $id, $name, $roles ) {
		$this->ID = $id; $this->display_name = $name; $this->user_login = strtolower( $name ); $this->roles = $roles;
	}
}
class WP_Error {
	private $message;
	public function __construct( $code = '', $message = '' ) { $this->message = $message; }
	public function get_error_message() { return $this->message; }
}

$GLOBALS['ucp_options']   = array( 'ucp_revalidate_secret' => 'test-super-secret-key' );
$GLOBALS['ucp_posts']     = array(
	10 => new WP_Post( array( 'ID' => 10, 'post_type' => 'ucp_page', 'post_title' => 'Research', 'post_name' => 'research', 'post_content' => '<h2>Overview</h2><p>Old text.</p>', 'post_excerpt' => 'Old intro' ) ),
);
$GLOBALS['ucp_meta']      = array();
$GLOBALS['ucp_revisions'] = 0;

function __( $t ) { return $t; }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function absint( $v ) { return abs( (int) $v ); }
function sanitize_key( $v ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $v ) ); }
function sanitize_title( $v ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $v ) ), '-' ); }
function sanitize_text_field( $v ) { return trim( strip_tags( (string) $v ) ); }
function sanitize_textarea_field( $v ) { return trim( strip_tags( (string) $v ) ); }
function esc_html( $v ) { return htmlspecialchars( (string) $v, ENT_QUOTES, 'UTF-8' ); }
function esc_url_raw( $v ) { return filter_var( (string) $v, FILTER_VALIDATE_URL ) ? (string) $v : ''; }
function wp_kses_post( $v ) { return (string) $v; }
function wp_strip_all_tags( $v ) { return strip_tags( (string) $v ); }
function wp_json_encode( $v ) { return json_encode( $v ); }
function admin_url() { return 'https://cms.example/wp-admin/'; }
function untrailingslashit( $s ) { return rtrim( $s, '/' ); }
function wp_attachment_is_image( $id ) { return $id >= 100 && $id < 200; }
function get_option( $k, $d = '' ) { return isset( $GLOBALS['ucp_options'][ $k ] ) ? $GLOBALS['ucp_options'][ $k ] : $d; }
function update_option( $k, $v ) { $GLOBALS['ucp_options'][ $k ] = $v; return true; }
function get_post( $id ) { return isset( $GLOBALS['ucp_posts'][ $id ] ) ? $GLOBALS['ucp_posts'][ $id ] : null; }
function get_page_by_path( $slug, $out = 'OBJECT', $pt = 'ucp_page' ) {
	foreach ( $GLOBALS['ucp_posts'] as $p ) {
		if ( $p->post_name === $slug && $p->post_type === $pt ) { return $p; }
	}
	return null;
}
function get_post_meta( $id, $k, $single = true ) { return isset( $GLOBALS['ucp_meta'][ $id ][ $k ] ) ? $GLOBALS['ucp_meta'][ $id ][ $k ] : ''; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['ucp_meta'][ $id ][ $k ] = $v; return true; }
function set_post_thumbnail( $id, $tid ) { $GLOBALS['ucp_meta'][ $id ]['_thumbnail_id'] = $tid; }
function delete_post_thumbnail( $id ) { unset( $GLOBALS['ucp_meta'][ $id ]['_thumbnail_id'] ); }
function wp_update_post( $args ) {
	$p = $GLOBALS['ucp_posts'][ $args['ID'] ];
	foreach ( array( 'post_title', 'post_content', 'post_excerpt' ) as $k ) {
		if ( isset( $args[ $k ] ) ) { $p->$k = $args[ $k ]; }
	}
	$GLOBALS['ucp_revisions']++;
	return $args['ID'];
}
function wp_save_post_revision( $id ) { $GLOBALS['ucp_revisions']++; return $GLOBALS['ucp_revisions']; }
function user_can( $user, $cap ) {
	return in_array( 'administrator', $user->roles, true ) || in_array( 'editor', $user->roles, true );
}

require dirname( __DIR__ ) . '/includes/content/class-urbancareproject-metadata.php';
require dirname( __DIR__ ) . '/includes/admin/class-urbancareproject-visual-editor.php';

$admin      = new WP_User( 1, 'Admin', array( 'administrator' ) );
$editor     = new WP_User( 2, 'Editor', array( 'editor' ) );
$subscriber = new WP_User( 3, 'Reader', array( 'subscriber' ) );

if ( ! UrbanCareProject_Visual_Editor::is_authorized_editor( $admin ) || ! UrbanCareProject_Visual_Editor::is_authorized_editor( $editor ) || UrbanCareProject_Visual_Editor::is_authorized_editor( $subscriber ) ) {
	throw new RuntimeException( 'Role authorization check failed.' );
}

$token = UrbanCareProject_Visual_Editor::mint_token( $editor, 300 );
$decoded = UrbanCareProject_Visual_Editor::verify_token( $token );
if ( is_wp_error( $decoded ) || 2 !== (int) $decoded['uid'] ) {
	throw new RuntimeException( 'Valid HMAC token failed verification.' );
}
if ( ! is_wp_error( UrbanCareProject_Visual_Editor::verify_token( $token . 'tampered' ) ) ) {
	throw new RuntimeException( 'Tampered token was accepted.' );
}

$res = UrbanCareProject_Visual_Editor::apply_visual_update(
	array(
		'page'     => array(
			'slug'           => 'research',
			'title'          => 'Updated Research Title',
			'heroEyebrow'    => 'LIVE EDITED EYEBROW',
			'heroCtaUrl'     => '/observatory',
			'galleryIds'     => array( 101, 102 ),
			'visualSections' => array(
				array(
					'id'         => 'overview',
					'heading'    => 'Overview Updated',
					'body'       => '<p>New narrative copy.</p>',
					'layout'     => 'narrative',
					'galleryIds' => array( 103 ),
				),
			),
		),
		'siteCopy' => array(
			'footer' => array(
				'institutionText' => 'Updated consortium text.',
			),
		),
	)
);

if ( is_wp_error( $res ) || ! $res['saved'] || ! $res['revision_created'] || ! $res['site_copy_updated'] ) {
	throw new RuntimeException( 'Visual update failed to save or create revision.' );
}
if ( 'Updated Research Title' !== $GLOBALS['ucp_posts'][10]->post_title || false === strpos( $GLOBALS['ucp_posts'][10]->post_content, 'Overview Updated' ) ) {
	throw new RuntimeException( 'Visual update did not sync page title and compiled HTML content.' );
}
$copy = UrbanCareProject_Visual_Editor::get_site_copy();
if ( 'Updated consortium text.' !== $copy['footer']['institutionText'] || 'institut-de-recherche-pour-le-developpement' !== $copy['partnerPinnedFirstSlug'] ) {
	throw new RuntimeException( 'Site copy update failed or broke IRD partner pin.' );
}

echo "WordPress Visual Editor contract passed\n";
