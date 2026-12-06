<?php
/**
 * Contract test for UrbanCareProject_Post_Studio:
 * - Creating a Field Story with audio, video, gallery, study site, coordinates, Featured Grid toggle.
 * - Safe in-place reclassification: Field Story -> Citizens & Science -> Project Activity -> Publication
 *   preserving post ID, slug, title, content, gallery, Featured Grid slot, and orphaned metadata.
 * - Image Usage & Home Hero Slideshow deduplication detection.
 */

define( 'ABSPATH', __DIR__ );
define( 'OBJECT', 'OBJECT' );

class WP_Post {
	public $ID;
	public $post_type;
	public $post_status;
	public $post_title;
	public $post_content;
	public $post_excerpt;
	public $post_name;

	public function __construct( $data ) {
		foreach ( $data as $k => $v ) {
			$this->$k = $v;
		}
	}
}

class WP_Error {
	private $message;
	public function __construct( $code = '', $message = '' ) {
		$this->message = $message;
	}
	public function get_error_message() {
		return $this->message;
	}
}

$GLOBALS['ucp_posts']    = array();
$GLOBALS['ucp_meta']     = array();
$GLOBALS['ucp_terms']    = array(
	'ucp_theme'         => array( 'urbanization', 'environmental-health' ),
	'ucp_activity_type' => array( 'fieldwork', 'workshop', 'citizen-science' ),
);
$GLOBALS['ucp_obj_terms'] = array();
$GLOBALS['ucp_options']   = array( 'urbancare_featured_grid_ids' => array( 99 ) );
$GLOBALS['ucp_next_id']   = 100;

// Seed a Study Site (ID 50) and Home Page (ID 10) + Hero Gallery (ID 20).
$GLOBALS['ucp_posts'][10] = new WP_Post( array( 'ID' => 10, 'post_type' => 'ucp_page', 'post_status' => 'publish', 'post_title' => 'Home', 'post_name' => 'home', 'post_content' => '', 'post_excerpt' => '' ) );
$GLOBALS['ucp_meta'][10]  = array( '_thumbnail_id' => 501, '_ucp_gallery_ids' => array( 502 ), '_ucp_related_gallery_ids' => array( 20 ) );

$GLOBALS['ucp_posts'][20] = new WP_Post( array( 'ID' => 20, 'post_type' => 'ucp_gallery', 'post_status' => 'publish', 'post_title' => 'Hero Gallery', 'post_name' => 'hero-gallery', 'post_content' => '', 'post_excerpt' => '' ) );
$GLOBALS['ucp_meta'][20]  = array( '_ucp_gallery_ids' => array( 503 ) );

$GLOBALS['ucp_posts'][50] = new WP_Post( array( 'ID' => 50, 'post_type' => 'ucp_study_site', 'post_status' => 'publish', 'post_title' => 'Noonkopir', 'post_name' => 'noonkopir', 'post_content' => '', 'post_excerpt' => '' ) );
$GLOBALS['ucp_meta'][50]  = array( '_ucp_location_name' => 'Noonkopir, Kitengela', '_ucp_latitude' => -1.4731, '_ucp_longitude' => 36.9602 );

$GLOBALS['ucp_posts'][60] = new WP_Post( array( 'ID' => 60, 'post_type' => 'ucp_team', 'post_status' => 'publish', 'post_title' => 'Berenice Bon', 'post_name' => 'berenice-bon', 'post_content' => '', 'post_excerpt' => '' ) );

function __( $text ) { return $text; }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function absint( $v ) { return abs( (int) $v ); }
function sanitize_key( $v ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $v ) ); }
function sanitize_title( $v ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $v ) ), '-' ); }
function sanitize_text_field( $v ) { return trim( strip_tags( (string) $v ) ); }
function sanitize_textarea_field( $v ) { return trim( strip_tags( (string) $v ) ); }
function esc_url_raw( $v ) { return filter_var( (string) $v, FILTER_VALIDATE_URL ) ? (string) $v : ''; }
function sanitize_email( $v ) { return filter_var( (string) $v, FILTER_VALIDATE_EMAIL ) ? (string) $v : ''; }
function esc_url( $v ) { return (string) $v; }
function admin_url( $path = '' ) { return 'https://cms.example/wp-admin/' . ltrim( $path, '/' ); }
function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( $args ); }
function wp_kses_post( $v ) { return (string) $v; }
function wp_attachment_is_image( $id ) { return $id >= 500 && $id < 600; }

function get_post( $id ) {
	if ( $id instanceof WP_Post ) { return $id; }
	return isset( $GLOBALS['ucp_posts'][ $id ] ) ? $GLOBALS['ucp_posts'][ $id ] : null;
}
function get_post_type( $id ) {
	$p = get_post( $id );
	return $p ? $p->post_type : false;
}
function get_the_title( $id ) {
	$p = get_post( $id );
	return $p ? $p->post_title : '';
}
function get_page_by_path( $slug, $output = 'OBJECT', $post_type = 'page' ) {
	foreach ( $GLOBALS['ucp_posts'] as $p ) {
		if ( $p->post_name === $slug && $p->post_type === $post_type ) {
			return $p;
		}
	}
	return null;
}
function get_posts( $args ) {
	$types = (array) $args['post_type'];
	return array_values( array_filter( $GLOBALS['ucp_posts'], function ( $p ) use ( $types ) {
		return in_array( $p->post_type, $types, true );
	} ) );
}
function get_post_meta( $post_id, $key, $single = true ) {
	return isset( $GLOBALS['ucp_meta'][ $post_id ][ $key ] ) ? $GLOBALS['ucp_meta'][ $post_id ][ $key ] : '';
}
function update_post_meta( $post_id, $key, $value ) {
	$GLOBALS['ucp_meta'][ $post_id ][ $key ] = $value;
	return true;
}
function get_post_thumbnail_id( $post_id ) {
	return isset( $GLOBALS['ucp_meta'][ $post_id ]['_thumbnail_id'] ) ? (int) $GLOBALS['ucp_meta'][ $post_id ]['_thumbnail_id'] : 0;
}
function set_post_thumbnail( $post_id, $thumb_id ) {
	$GLOBALS['ucp_meta'][ $post_id ]['_thumbnail_id'] = (int) $thumb_id;
}
function delete_post_thumbnail( $post_id ) {
	unset( $GLOBALS['ucp_meta'][ $post_id ]['_thumbnail_id'] );
}
function get_option( $key, $default = '' ) {
	return isset( $GLOBALS['ucp_options'][ $key ] ) ? $GLOBALS['ucp_options'][ $key ] : $default;
}
function update_option( $key, $val ) {
	$GLOBALS['ucp_options'][ $key ] = $val;
	return true;
}
function term_exists( $slug, $taxonomy ) {
	return isset( $GLOBALS['ucp_terms'][ $taxonomy ] ) && in_array( $slug, $GLOBALS['ucp_terms'][ $taxonomy ], true );
}
function wp_insert_term( $name, $taxonomy, $args = array() ) {
	$slug = isset( $args['slug'] ) ? $args['slug'] : sanitize_title( $name );
	$GLOBALS['ucp_terms'][ $taxonomy ][] = $slug;
	return array( 'term_id' => count( $GLOBALS['ucp_terms'][ $taxonomy ] ) );
}
function wp_set_object_terms( $post_id, $terms, $taxonomy ) {
	$GLOBALS['ucp_obj_terms'][ $post_id ][ $taxonomy ] = array_values( (array) $terms );
}
function wp_get_object_terms( $post_id, $taxonomy ) {
	return isset( $GLOBALS['ucp_obj_terms'][ $post_id ][ $taxonomy ] ) ? $GLOBALS['ucp_obj_terms'][ $post_id ][ $taxonomy ] : array();
}
function has_term( $slug, $taxonomy, $post ) {
	$id = $post instanceof WP_Post ? $post->ID : (int) $post;
	return in_array( $slug, wp_get_object_terms( $id, $taxonomy ), true );
}
function wp_insert_post( $arr ) {
	$id = ++$GLOBALS['ucp_next_id'];
	$GLOBALS['ucp_posts'][ $id ] = new WP_Post(
		array(
			'ID'           => $id,
			'post_type'    => $arr['post_type'],
			'post_status'  => $arr['post_status'],
			'post_title'   => $arr['post_title'],
			'post_content' => $arr['post_content'],
			'post_excerpt' => $arr['post_excerpt'],
			'post_name'    => sanitize_title( $arr['post_title'] ),
		)
	);
	return $id;
}
function wp_update_post( $arr ) {
	$p = $GLOBALS['ucp_posts'][ $arr['ID'] ];
	foreach ( array( 'post_title', 'post_content', 'post_excerpt', 'post_status' ) as $k ) {
		if ( isset( $arr[ $k ] ) ) {
			$p->$k = $arr[ $k ];
		}
	}
	return $arr['ID'];
}
function set_post_type( $post_id, $post_type ) {
	$GLOBALS['ucp_posts'][ $post_id ]->post_type = $post_type;
	return 1;
}

require dirname( __DIR__ ) . '/includes/content/class-urbancareproject-metadata.php';
require dirname( __DIR__ ) . '/includes/admin/class-urbancareproject-post-studio.php';

// 1. Test Home Hero Slideshow Deduplication Detection.
$hero_ids = UrbanCareProject_Post_Studio::get_home_hero_image_ids();
if ( $hero_ids !== array( 501, 502, 503 ) ) {
	throw new RuntimeException( 'Home Hero image deduplication list mismatch: ' . json_encode( $hero_ids ) );
}

// 2. Test Creating a Field Story via Unified Studio.
$create = UrbanCareProject_Post_Studio::save_post_data(
	array(
		'ucp_studio_type'        => 'field_story',
		'ucp_post_title'         => 'Dust Monitoring in Noonkopir',
		'ucp_post_content'       => '<p>Verbatim field narrative.</p>',
		'ucp_post_excerpt'       => 'Short summary of dust monitoring.',
		'ucp_post_status'        => 'publish',
		'ucp_featured_image_id'  => '510',
		'_ucp_gallery_ids'       => '511,512',
		'ucp_study_site_id'      => '50',
		'_ucp_location'          => 'Noonkopir, Kitengela',
		'_ucp_latitude'          => '-1.4731',
		'_ucp_longitude'         => '36.9602',
		'_ucp_audio_attachment_id' => '701',
		'_ucp_audio_transcript'  => 'Interview with school teacher.',
		'_ucp_video_url'         => 'https://www.youtube.com/watch?v=abc123',
		'ucp_themes_present'     => '1',
		'ucp_themes'             => array( 'environment', 'health' ),
		'ucp_in_featured_grid'   => '1',
	)
);
if ( is_wp_error( $create ) ) {
	throw new RuntimeException( 'Create failed: ' . $create->get_error_message() );
}
$pid  = $create['post_id'];
$slug = $create['slug'];
if ( 'ucp_field_story' !== get_post_type( $pid ) || array( 511, 512 ) !== get_post_meta( $pid, '_ucp_gallery_ids', true ) ) {
	throw new RuntimeException( 'Created Field Story CPT or gallery mismatch.' );
}
if ( ! in_array( $pid, get_option( 'urbancare_featured_grid_ids' ), true ) ) {
	throw new RuntimeException( 'Featured Grid toggle failed to add new post.' );
}

// 3. Test Safe Reclassification: Field Story -> Citizens and Science (same ID & slug, preserves audio/video meta!).
$reclass_cs = UrbanCareProject_Post_Studio::save_post_data(
	array(
		'ucp_post_id'                   => $pid,
		'ucp_studio_type'               => 'citizen_science',
		'ucp_post_title'                => 'Dust Monitoring in Noonkopir',
		'ucp_post_content'              => '<p>Verbatim field narrative.</p>',
		'ucp_post_excerpt'              => 'Short summary of dust monitoring.',
		'ucp_post_status'               => 'publish',
		'ucp_featured_image_id'         => '510',
		'_ucp_gallery_ids'              => '511,512',
		'ucp_study_site_id'             => '50',
		'_ucp_location'                 => 'Noonkopir, Kitengela',
		'_ucp_citizen_science_category' => 'school-workshop',
		'ucp_themes_present'            => '1',
		'ucp_themes'                    => array( 'environment' ),
		'ucp_in_featured_grid'          => '1',
	)
);
if ( ! $reclass_cs['reclassified'] || 'ucp_activity' !== get_post_type( $pid ) || $slug !== get_post( $pid )->post_name ) {
	throw new RuntimeException( 'Reclassification to Citizens & Science failed to preserve ID/slug or update CPT.' );
}
if ( 'citizen_science' !== UrbanCareProject_Post_Studio::detect_studio_type( get_post( $pid ) ) ) {
	throw new RuntimeException( 'detect_studio_type failed to identify reclassified Citizens & Science post.' );
}
if ( 'https://www.youtube.com/watch?v=abc123' !== get_post_meta( $pid, '_ucp_video_url', true ) ) {
	throw new RuntimeException( 'Orphaned Field Story meta was unexpectedly deleted during reclassification.' );
}
if ( array( 99, $pid ) !== get_option( 'urbancare_featured_grid_ids' ) ) {
	throw new RuntimeException( 'Featured Grid slot was not preserved in-place during reclassification.' );
}

// 4. Test Safe Reclassification: Citizens & Science -> Project Activity (removes citizen-science term).
$reclass_act = UrbanCareProject_Post_Studio::save_post_data(
	array(
		'ucp_post_id'           => $pid,
		'ucp_studio_type'       => 'activity',
		'ucp_post_title'        => 'Dust Monitoring in Noonkopir',
		'ucp_post_content'      => '<p>Verbatim field narrative.</p>',
		'ucp_post_excerpt'      => 'Short summary of dust monitoring.',
		'ucp_post_status'       => 'publish',
		'ucp_featured_image_id' => '510',
		'_ucp_gallery_ids'      => '511,512',
		'ucp_in_featured_grid'  => '1',
	)
);
if ( ! $reclass_act['reclassified'] || has_term( 'citizen-science', 'ucp_activity_type', $pid ) || 'activity' !== UrbanCareProject_Post_Studio::detect_studio_type( get_post( $pid ) ) ) {
	throw new RuntimeException( 'Reclassification from Citizens & Science to Project Activity did not cleanly switch classification.' );
}
if ( 'school-workshop' !== get_post_meta( $pid, '_ucp_citizen_science_category', true ) ) {
	throw new RuntimeException( 'Orphaned Citizens & Science category meta was not safely retained.' );
}

// 5. Test Safe Reclassification: Project Activity -> Publication (retains gallery meta safely!).
$reclass_pub = UrbanCareProject_Post_Studio::save_post_data(
	array(
		'ucp_post_id'           => $pid,
		'ucp_studio_type'       => 'publication',
		'ucp_post_title'        => 'Bon, B. (2026). Dust Monitoring in Kitengela.',
		'ucp_post_content'      => '<p>Abstract text.</p>',
		'ucp_post_excerpt'      => 'Abstract summary.',
		'ucp_post_status'       => 'publish',
		'ucp_pub_team_present'  => '1',
		'_ucp_related_team_ids' => array( '60' ),
		'_ucp_author_display'   => 'Berenice Bon, External Author',
		'_ucp_publication_year' => '2026',
		'_ucp_journal'          => 'Urban Studies',
		'_ucp_doi_url'          => 'https://doi.org/10.1234/ucp',
		'_ucp_pdf_attachment_id' => '801',
		'ucp_in_featured_grid'  => '1',
	)
);
if ( 'ucp_publication' !== get_post_type( $pid ) || array( 511, 512 ) !== get_post_meta( $pid, '_ucp_gallery_ids', true ) || 2026 !== get_post_meta( $pid, '_ucp_publication_year', true ) || '2026-01-01' !== get_post_meta( $pid, '_ucp_publication_date', true ) ) {
	throw new RuntimeException( 'Reclassification to Publication failed to preserve gallery or sync year/date.' );
}

// 6. Test saving structured Urban Care record types (Study Site, Team, Partner) and edit link override.
$site_create = UrbanCareProject_Post_Studio::save_post_data(
	array(
		'ucp_studio_type'          => 'study_site',
		'ucp_post_title'           => 'Milimani Station',
		'ucp_post_content'         => '<p>Sensor station.</p>',
		'ucp_post_excerpt'         => 'Milimani',
		'_ucp_location_name'       => 'Milimani, Kitengela',
		'_ucp_site_category'       => 'Sensor',
		'_ucp_latitude'            => '-1.48',
		'_ucp_longitude'           => '36.95',
		'ucp_site_meta_present'    => '1',
		'_ucp_coordinates_verified' => '1',
	)
);
if ( is_wp_error( $site_create ) || 'ucp_study_site' !== get_post_type( $site_create['post_id'] ) || 'Milimani, Kitengela' !== get_post_meta( $site_create['post_id'], '_ucp_location_name', true ) ) {
	throw new RuntimeException( 'Creating Study Site via custom form failed.' );
}

$studio_instance = new UrbanCareProject_Post_Studio();
$intercepted_url = $studio_instance->filter_edit_post_link( 'https://cms.example/wp-admin/post.php?post=' . $site_create['post_id'] . '&action=edit', $site_create['post_id'], 'raw' );
if ( false === strpos( $intercepted_url, 'page=urbancare-post-studio&post_id=' . $site_create['post_id'] ) ) {
	throw new RuntimeException( 'get_edit_post_link did not route Urban Care post to custom form: ' . $intercepted_url );
}

echo "WordPress Unified Post Studio contract passed\n";
