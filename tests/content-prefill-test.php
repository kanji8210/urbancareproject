<?php

define( 'ABSPATH', __DIR__ );
define( 'URBANCAREPROJECT_PATH', dirname( __DIR__ ) . '/' );
define( 'OBJECT', 'OBJECT' );

class WP_Error {
	private $message;

	public function __construct( $message ) {
		$this->message = $message;
	}

	public function get_error_message() {
		return $this->message;
	}
}

$GLOBALS['ucp_prefill_options'] = array( 'ucp_canonical_project_id' => 1 );
$GLOBALS['ucp_prefill_posts'] = array(
	1 => array(
		'ID'           => 1,
		'post_type'    => 'ucp_project',
		'post_name'    => 'urban-care-here',
		'post_title'   => 'Existing Project',
		'post_excerpt' => 'Existing introduction',
		'post_content' => '<p>Existing Project content.</p>',
		'post_status'  => 'draft',
	),
	2 => array(
		'ID'           => 2,
		'post_type'    => 'ucp_page',
		'post_name'    => 'home',
		'post_title'   => 'Existing Home',
		'post_content' => '<p>Existing Home content.</p>',
		'post_status'  => 'publish',
	),
	3 => array(
		'ID'           => 3,
		'post_type'    => 'ucp_activity',
		'post_name'    => 'land-use-change-and-land-markets',
		'post_title'   => 'Existing Activity',
		'post_content' => '<p>Existing Activity content.</p>',
		'post_status'  => 'publish',
	),
);
$GLOBALS['ucp_prefill_meta'] = array();
$GLOBALS['ucp_prefill_terms'] = array();
$GLOBALS['ucp_prefill_revisions'] = array();
$GLOBALS['ucp_prefill_next_id'] = 10;
$GLOBALS['ucp_prefill_next_revision_id'] = 900;
$GLOBALS['ucp_prefill_fail_source_key'] = 'ucp_team:berenice-bon';

function __( $text ) {
	return $text;
}

function esc_html__( $text ) {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html_e( $text ) {
	echo esc_html__( $text );
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_url( $url ) {
	return filter_var( $url, FILTER_VALIDATE_URL ) ? $url : '';
}

function sanitize_text_field( $value ) {
	return trim( strip_tags( (string) $value ) );
}

function sanitize_textarea_field( $value ) {
	return sanitize_text_field( $value );
}

function sanitize_email( $value ) {
	return filter_var( $value, FILTER_SANITIZE_EMAIL );
}

function sanitize_key( $value ) {
	return strtolower( preg_replace( '/[^a-z0-9_-]/', '', (string) $value ) );
}

function esc_url_raw( $value ) {
	return filter_var( trim( (string) $value ), FILTER_VALIDATE_URL ) ? trim( (string) $value ) : '';
}

function sanitize_title( $value ) {
	$value = strtolower( trim( (string) $value ) );
	$value = preg_replace( '/[^a-z0-9]+/', '-', $value );
	return trim( $value, '-' );
}

function absint( $value ) {
	return abs( (int) $value );
}

function current_user_can() {
	return true;
}

function get_option( $key, $default = '' ) {
	return isset( $GLOBALS['ucp_prefill_options'][ $key ] ) ? $GLOBALS['ucp_prefill_options'][ $key ] : $default;
}

function update_option( $key, $value ) {
	$GLOBALS['ucp_prefill_options'][ $key ] = $value;
	return true;
}

function delete_option( $key ) {
	unset( $GLOBALS['ucp_prefill_options'][ $key ] );
	return true;
}

function get_post_type( $post_id ) {
	return isset( $GLOBALS['ucp_prefill_posts'][ $post_id ] ) ? $GLOBALS['ucp_prefill_posts'][ $post_id ]['post_type'] : false;
}

function get_post( $post_id ) {
	return isset( $GLOBALS['ucp_prefill_posts'][ $post_id ] ) ? (object) $GLOBALS['ucp_prefill_posts'][ $post_id ] : null;
}

function get_post_meta( $post_id, $key, $single = false ) {
	if ( isset( $GLOBALS['ucp_prefill_meta'][ $post_id ][ $key ] ) ) {
		return $GLOBALS['ucp_prefill_meta'][ $post_id ][ $key ];
	}
	return '';
}

function update_post_meta( $post_id, $key, $value ) {
	$GLOBALS['ucp_prefill_meta'][ $post_id ][ $key ] = $value;
	return true;
}

function get_posts( $args ) {
	$matches = array();
	foreach ( $GLOBALS['ucp_prefill_posts'] as $post ) {
		$post_types = isset( $args['post_type'] ) ? (array) $args['post_type'] : array();
		if ( $post_types && ! in_array( $post['post_type'], $post_types, true ) ) {
			continue;
		}
		if ( isset( $args['name'] ) && $post['post_name'] !== $args['name'] ) {
			continue;
		}
		if ( isset( $args['meta_key'] ) && ( get_post_meta( $post['ID'], $args['meta_key'], true ) !== $args['meta_value'] ) ) {
			continue;
		}
		$matches[] = 'ids' === ( isset( $args['fields'] ) ? $args['fields'] : '' ) ? $post['ID'] : (object) $post;
	}
	return array_slice( $matches, 0, isset( $args['posts_per_page'] ) && $args['posts_per_page'] > 0 ? $args['posts_per_page'] : null );
}

function wp_insert_post( $data, $wp_error = false ) {
	$source_key = isset( $data['meta_input'][ UrbanCareProject_Prefill::SOURCE_KEY_META ] ) ? $data['meta_input'][ UrbanCareProject_Prefill::SOURCE_KEY_META ] : '';
	if ( $source_key && $source_key === $GLOBALS['ucp_prefill_fail_source_key'] ) {
		$GLOBALS['ucp_prefill_fail_source_key'] = '';
		return new WP_Error( 'Simulated insert failure.' );
	}

	$id = $GLOBALS['ucp_prefill_next_id']++;
	$GLOBALS['ucp_prefill_posts'][ $id ] = array_merge(
		array(
			'ID'           => $id,
			'post_type'    => '',
			'post_name'    => '',
			'post_title'   => '',
			'post_excerpt' => '',
			'post_content' => '',
			'post_status'  => 'draft',
		),
		$data
	);
	unset( $GLOBALS['ucp_prefill_posts'][ $id ]['meta_input'] );
	foreach ( isset( $data['meta_input'] ) ? $data['meta_input'] : array() as $key => $value ) {
		update_post_meta( $id, $key, $value );
	}
	return $id;
}

function wp_update_post( $data, $wp_error = false ) {
	$id = absint( $data['ID'] );
	if ( ! isset( $GLOBALS['ucp_prefill_posts'][ $id ] ) ) {
		return new WP_Error( 'Post does not exist.' );
	}
	$GLOBALS['ucp_prefill_posts'][ $id ] = array_merge( $GLOBALS['ucp_prefill_posts'][ $id ], $data );
	return $id;
}

function wp_save_post_revision( $post_id ) {
	$revision_id = $GLOBALS['ucp_prefill_next_revision_id']++;
	$GLOBALS['ucp_prefill_revisions'][ $revision_id ] = $GLOBALS['ucp_prefill_posts'][ $post_id ];
	return $revision_id;
}

function is_wp_error( $value ) {
	return $value instanceof WP_Error;
}

function wp_set_object_terms( $post_id, $terms, $taxonomy ) {
	$GLOBALS['ucp_prefill_terms'][ $post_id ][ $taxonomy ] = $terms;
	return true;
}

function wp_attachment_is_image( $post_id ) {
	return false;
}

require dirname( __DIR__ ) . '/includes/content/class-urbancareproject-metadata.php';
require dirname( __DIR__ ) . '/includes/content/class-urbancareproject-seeder.php';
require dirname( __DIR__ ) . '/includes/content/class-urbancareproject-prefill.php';

$snapshot = file_get_contents( dirname( __DIR__ ) . '/includes/content/prefill-data.php' );
if ( false === $snapshot || false !== strpos( $snapshot, '"src"' ) || false !== strpos( $snapshot, '"width"' ) || false !== strpos( $snapshot, '"height"' ) ) {
	throw new RuntimeException( 'The prefill snapshot contains media source files or presentation dimensions.' );
}

$prefill = new UrbanCareProject_Prefill();
$existing_home = $GLOBALS['ucp_prefill_posts'][2];
$existing_activity = $GLOBALS['ucp_prefill_posts'][3];
if ( $prefill->seed() ) {
	throw new RuntimeException( 'The simulated failed record did not keep the prefill incomplete.' );
}
if ( UrbanCareProject_Prefill::VERSION === get_option( UrbanCareProject_Prefill::VERSION_OPTION ) ) {
	throw new RuntimeException( 'The prefill marker was set despite an incomplete import.' );
}
if ( empty( get_option( UrbanCareProject_Prefill::ERROR_OPTION ) ) || 'ucp_team:berenice-bon' !== get_option( UrbanCareProject_Prefill::ERROR_OPTION )[0]['source_key'] ) {
	throw new RuntimeException( 'The failed source key was not reported for retry.' );
}
if ( ! $prefill->seed() ) {
	throw new RuntimeException( 'The failed prefill could not be retried successfully.' );
}
if ( $GLOBALS['ucp_prefill_posts'][2] !== $existing_home || $GLOBALS['ucp_prefill_posts'][3] !== $existing_activity ) {
	throw new RuntimeException( 'An existing matching post was changed.' );
}

$source_posts = array();
foreach ( $GLOBALS['ucp_prefill_posts'] as $post_id => $post ) {
	$source_key = get_post_meta( $post_id, UrbanCareProject_Prefill::SOURCE_KEY_META, true );
	if ( $source_key ) {
		$source_posts[ $source_key ] = $post_id;
		if ( 'draft' !== $post['post_status'] ) {
			throw new RuntimeException( 'An imported record was not kept as a draft: ' . $source_key );
		}
		if ( false !== strpos( $post['post_content'], '<img' ) ) {
			throw new RuntimeException( 'A media element was included in the text-only prefill.' );
		}
	}
}

if ( 41 !== count( $source_posts ) ) {
	throw new RuntimeException( 'The prefill did not create all 41 separate editorial drafts.' );
}
if ( ! isset( $GLOBALS['ucp_prefill_options'][ UrbanCareProject_Prefill::VERSION_OPTION ] ) ) {
	throw new RuntimeException( 'The completed prefill version was not stored.' );
}
if ( isset( $GLOBALS['ucp_prefill_options'][ UrbanCareProject_Prefill::ERROR_OPTION ] ) ) {
	throw new RuntimeException( 'The successful retry did not clear the prefill error.' );
}

$home_id = $source_posts['ucp_page:home'];
if ( 'Urban CARE' !== $GLOBALS['ucp_prefill_posts'][ $home_id ]['post_title'] || false === strpos( $GLOBALS['ucp_prefill_posts'][ $home_id ]['post_content'], 'Changing land, infrastructure, and settlement patterns' ) ) {
	throw new RuntimeException( 'The Home editor record is missing its prefilled title or research pillar copy.' );
}
if ( false === strpos( $GLOBALS['ucp_prefill_posts'][ $home_id ]['post_content'], '<!-- wp:heading' ) || false === strpos( $GLOBALS['ucp_prefill_posts'][ $home_id ]['post_content'], '<!-- wp:paragraph' ) ) {
	throw new RuntimeException( 'Home text was not serialized as native Gutenberg blocks.' );
}
if ( 'Explore the observatory' !== get_post_meta( $home_id, '_ucp_hero_cta_label', true ) ) {
	throw new RuntimeException( 'The Home hero CTA label was not prefilled.' );
}
$home_media_notes = get_post_meta( $home_id, '_ucp_media_notes', true );
if ( 3 !== count( $home_media_notes ) || false === strpos( implode( "\n", $home_media_notes ), 'Kitengela\'s expanding urban landscape' ) ) {
	throw new RuntimeException( 'Home image text notes were not preserved without media files.' );
}

$research_id = $source_posts['ucp_page:research'];
if ( 'The Urban CARE project' !== get_post_meta( $research_id, '_ucp_hero_eyebrow', true ) || false === strpos( $GLOBALS['ucp_prefill_posts'][ $research_id ]['post_content'], 'Rapid growth is reshaping land, livelihoods, and health.' ) ) {
	throw new RuntimeException( 'The Research page hero or section copy was not prefilled.' );
}

$member_id = $source_posts['ucp_team:berenice-bon'];
if ( false === strpos( $GLOBALS['ucp_prefill_posts'][ $member_id ]['post_content'], 'Dr. Bérénice Bon is a geographer' ) ) {
	throw new RuntimeException( 'Team biography copy was not prefilled.' );
}
if ( false === strpos( implode( "\n", get_post_meta( $member_id, '_ucp_media_notes', true ) ), 'Portrait of Dr. Bérénice Bon' ) ) {
	throw new RuntimeException( 'Team portrait alternative text was not preserved as an editable note.' );
}

$partner_id = $source_posts['ucp_partner:institut-de-recherche-pour-le-developpement'];
if ( false === strpos( get_post_meta( $partner_id, '_ucp_about', true ), 'French public research institution' ) ) {
	throw new RuntimeException( 'Partner profile copy was not prefilled.' );
}

$site_description_id = $source_posts['ucp_study_site:noonkopir'];
if ( false === strpos( $GLOBALS['ucp_prefill_posts'][ $site_description_id ]['post_content'], 'environmental and health fieldwork' ) ) {
	throw new RuntimeException( 'Study Site description copy was not prefilled.' );
}

$footer_id = $source_posts['ucp_site_content:site-footer'];
if ( false === strpos( $GLOBALS['ucp_prefill_posts'][ $footer_id ]['post_content'], 'Health questionnaires' ) ) {
	throw new RuntimeException( 'The Site Footer editor record is missing its evidence copy.' );
}

$study_site_id = $source_posts['ucp_study_site:kitengela'];
$activity_id   = $source_posts['ucp_activity:pollution-and-environmental-transformations'];
$story_id      = $source_posts['ucp_field_story:from-the-plot-to-the-particle'];
if ( array( $study_site_id ) !== get_post_meta( $story_id, '_ucp_related_site_ids', true ) || array( $activity_id ) !== get_post_meta( $story_id, '_ucp_related_activity_ids', true ) ) {
	throw new RuntimeException( 'Field Story relations were not resolved to the imported drafts.' );
}
if ( empty( get_post_meta( $story_id, '_ucp_media_notes', true ) ) ) {
	throw new RuntimeException( 'Field Story image text notes were not preserved as editable metadata.' );
}
if ( array( 'environmental-health' ) !== $GLOBALS['ucp_prefill_terms'][ $story_id ]['ucp_theme'] ) {
	throw new RuntimeException( 'Field Story research themes were not assigned.' );
}

$project = $GLOBALS['ucp_prefill_posts'][1];
if ( 'Urban Care Here' !== $project['post_title'] || false === strpos( $project['post_content'], 'From shared knowledge to practical action.' ) ) {
	throw new RuntimeException( 'The canonical Project did not receive its complete local content.' );
}
if ( 1 !== count( $GLOBALS['ucp_prefill_revisions'] ) || $GLOBALS['ucp_prefill_revisions'][900]['post_content'] !== '<p>Existing Project content.</p>' ) {
	throw new RuntimeException( 'The previous canonical Project content was not preserved as a revision.' );
}

$post_count = count( $GLOBALS['ucp_prefill_posts'] );
if ( ! $prefill->seed() || $post_count !== count( $GLOBALS['ucp_prefill_posts'] ) || 1 !== count( $GLOBALS['ucp_prefill_revisions'] ) ) {
	throw new RuntimeException( 'A repeated prefill created duplicate drafts or Project revisions.' );
}

echo "WordPress content prefill contract passed\n";
