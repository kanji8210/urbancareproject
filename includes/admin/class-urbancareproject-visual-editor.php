<?php
/**
 * Full Frontend & Backend Visual Page Editor Controller and REST Endpoints.
 *
 * Provides:
 * - Signed short-lived HMAC session tokens for authenticated WP Admins/Editors
 *   to launch in-place Visual Edit Mode on the Next.js frontend.
 * - WP Admin Bar & edit screen "Edit Visually on Site" links.
 * - Global Site Copy (`urbancare_site_copy`) storage and REST endpoint (`/site-copy`).
 * - Authenticated `POST /wp-json/urbancare/v1/visual-update` endpoint with full
 *   WordPress Revision support and instant Next.js revalidation.
 * - Authenticated `GET/POST /wp-json/urbancare/v1/media` endpoint for the frontend
 *   visual gallery drawer with Home Hero Slideshow deduplication badges.
 * - Authenticated `POST /wp-json/urbancare/v1/quick-create` delegating to
 *   `UrbanCareProject_Post_Studio::save_post_data()`.
 *
 * @package UrbanCareProject
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UrbanCareProject_Visual_Editor {
	const SITE_COPY_OPTION = 'urbancare_site_copy';
	const TOKEN_TTL        = 14400; // 4 hours.

	/**
	 * Default Global Site Copy (matches current Next.js fallbacks verbatim).
	 *
	 * @return array
	 */
	public static function default_site_copy() {
		return array(
			'brandName'              => 'Urban Care',
			'headerCtaLabel'         => 'Explore project',
			'headerCtaUrl'           => '/research',
			'partnerPinnedFirstSlug' => 'institut-de-recherche-pour-le-developpement',
			'navLabels'              => array(
				'/activities'      => 'Research Activities',
				'/research'        => 'Research',
				'/observatory'     => 'Observatory',
				'/public-policies' => 'Public Policies',
				'/citizen-science' => 'Citizen Science',
				'/field-stories'   => 'Field Stories',
				'/team-partners'   => 'Team & Partners',
			),
			'homeSignals'            => array(
				array(
					'number' => '01',
					'title'  => 'Three work packages',
					'detail' => 'Urbanization, environment, and health',
					'href'   => '/research/methods',
				),
				array(
					'number' => '02',
					'title'  => 'Research issues',
					'detail' => 'Land, services, pollution, biodiversity, and wellbeing',
					'href'   => '/research/objectives',
				),
				array(
					'number' => '03',
					'title'  => 'Collaborative practice',
					'detail' => 'Knowledge produced with residents, schools, and institutions',
					'href'   => '/citizen-science',
				),
				array(
					'number' => '04',
					'title'  => 'Interdisciplinary team',
					'detail' => 'Scientists, practitioners, and artists working together',
					'href'   => '/team-partners',
				),
			),
			'homeGateways'           => array(
				'researchEyebrow' => 'Understand the project',
				'researchTitle'   => 'Research',
				'pathsEyebrow'    => 'From evidence to action',
				'policiesTitle'   => 'Public Policies',
				'citizenTitle'    => 'Citizen Science',
				'storiesEyebrow'  => 'Follow the work',
				'storiesTitle'    => 'Field Stories',
			),
			'measurableConsequences' => array(
				array(
					'code'   => '01',
					'tag'    => 'SURVEY EVIDENCE',
					'value'  => '700+',
					'label'  => 'Health questionnaires',
					'detail' => 'Documenting reported risks, perceptions, and everyday responses to pollution exposure.',
					'color'  => '#de5751',
				),
				array(
					'code'   => '02',
					'tag'    => 'SENSOR NETWORK',
					'value'  => '4',
					'label'  => 'Fixed monitoring locations',
					'detail' => 'Air-quality sensors near a school, main roads, and an expanding peri-urban neighborhood, supported by mobile measurements.',
					'color'  => '#52b8c7',
				),
				array(
					'code'   => '03',
					'tag'    => 'SCHOOL COLLABORATIONS',
					'value'  => '2',
					'label'  => 'School partnerships',
					'detail' => 'Connecting air-quality monitoring with teachers, students, science clubs, and hands-on field methods.',
					'color'  => '#e4b64f',
				),
				array(
					'code'   => '04',
					'tag'    => 'POLICY ROADMAP',
					'value'  => '1',
					'label'  => 'Municipal research roadmap',
					'detail' => 'Validated with teams working across environment, climate, health, planning, and citizen participation.',
					'color'  => '#65b988',
				),
			),
			'footer'                 => array(
				'observatoryTag'         => '[ 01 • OBSERVATORY ]',
				'observatoryDescription' => 'Urban CARE is a transdisciplinary research observatory investigating land-use transformations, environmental pollution, and community health across Kitengela, Kenya.',
				'coordinatesText'        => 'COORD: 01°30′S 36°58′E • ELEV: +1480M',
				'programmesTag'          => '[ 02 • PROGRAMMES ]',
				'archiveTag'             => '[ 03 • ARCHIVE & DISSEMINATION ]',
				'consortiumTag'          => '[ 04 • CONSORTIUM ]',
				'institutionText'        => 'Produced in collaboration between academic researchers, local institutions, and the residents of Kitengela.',
				'locationTag'            => 'KAJIADO COUNTY • REPUBLIC OF KENYA',
				'brandFooterLabel'       => 'Urban CARE • Observatory',
				'copyrightText'          => '© Urban CARE Project · Kitengela, Kenya',
				'repositoryTag'          => 'DATA INTEGRITY: OPEN RESEARCH REPOSITORY',
			),
		);
	}

	/**
	 * Retrieve merged Global Site Copy.
	 *
	 * @return array
	 */
	public static function get_site_copy() {
		$defaults = self::default_site_copy();
		$stored   = get_option( self::SITE_COPY_OPTION, array() );
		if ( ! is_array( $stored ) ) {
			return $defaults;
		}
		return self::deep_merge( $defaults, $stored );
	}

	/**
	 * Recursive merge preserving associative arrays while replacing indexed lists cleanly.
	 *
	 * @param array $base     Defaults.
	 * @param array $override Stored overrides.
	 * @return array
	 */
	private static function deep_merge( array $base, array $override ) {
		foreach ( $override as $key => $value ) {
			if ( is_array( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] ) && ! array_is_list( $value ) && ! array_is_list( $base[ $key ] ) ) {
				$base[ $key ] = self::deep_merge( $base[ $key ], $value );
			} else {
				$base[ $key ] = $value;
			}
		}
		return $base;
	}

	/**
	 * Map a WP_Post to its public Next.js frontend route.
	 *
	 * @param WP_Post|null $post Post object.
	 * @return string
	 */
	public static function route_for_post( $post ) {
		if ( ! $post instanceof WP_Post ) {
			return '/';
		}
		if ( 'ucp_page' === $post->post_type ) {
			return 'home' === $post->post_name ? '/' : '/' . ltrim( $post->post_name, '/' );
		}
		if ( 'ucp_field_story' === $post->post_type ) {
			return '/field-stories/' . $post->post_name;
		}
		if ( 'ucp_activity' === $post->post_type ) {
			return '/activities/' . $post->post_name;
		}
		if ( 'ucp_project' === $post->post_type ) {
			return '/urban-care-here';
		}
		if ( 'ucp_partner' === $post->post_type ) {
			return '/partners/' . $post->post_name;
		}
		if ( 'ucp_team' === $post->post_type ) {
			return '/team/' . $post->post_name;
		}
		if ( 'ucp_publication' === $post->post_type ) {
			return '/research';
		}
		return '/';
	}

	/**
	 * Build an admin-post launch URL that mints a fresh signed token and redirects to the Next.js site.
	 *
	 * @param string $route   Target frontend path.
	 * @param int    $post_id Optional WP post ID.
	 * @return string
	 */
	public static function launch_url( $route = '/', $post_id = 0 ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'  => 'ucp_launch_visual_editor',
					'route'   => $route,
					'post_id' => absint( $post_id ),
				),
				admin_url( 'admin-post.php' )
			),
			'ucp_launch_visual_editor'
		);
	}

	/**
	 * Check whether a user has administrator or editor privileges.
	 *
	 * @param WP_User|int $user User object or ID.
	 * @return bool
	 */
	public static function is_authorized_editor( $user ) {
		if ( is_int( $user ) ) {
			$user = get_userdata( $user );
		}
		if ( ! $user || ! is_object( $user ) || empty( $user->ID ) ) {
			return false;
		}
		$roles = isset( $user->roles ) && is_array( $user->roles ) ? $user->roles : array();
		$has_role = in_array( 'administrator', $roles, true ) || in_array( 'editor', $roles, true );
		return $has_role && user_can( $user, 'edit_pages' );
	}

	/**
	 * Mint a signed HMAC-SHA256 token for frontend visual edit sessions.
	 *
	 * @param WP_User $user Authenticated admin/editor user.
	 * @param int     $ttl  Lifetime in seconds.
	 * @return string|WP_Error
	 */
	public static function mint_token( $user, $ttl = self::TOKEN_TTL ) {
		$secret = (string) get_option( 'ucp_revalidate_secret', '' );
		if ( '' === trim( $secret ) ) {
			return new WP_Error( 'ucp_missing_secret', __( 'Configure the Revalidation Secret in Urban Care → Settings before launching Visual Edit Mode.', 'urbancareproject' ) );
		}

		$payload = array(
			'uid'   => (int) $user->ID,
			'name'  => $user->display_name ? $user->display_name : $user->user_login,
			'roles' => array_values( (array) $user->roles ),
			'wpUrl' => untrailingslashit( admin_url() ),
			'iat'   => time(),
			'exp'   => time() + max( 60, (int) $ttl ),
		);

		$encoded   = self::base64url_encode( wp_json_encode( $payload ) );
		$signature = self::base64url_encode( hash_hmac( 'sha256', $encoded, $secret, true ) );
		return $encoded . '.' . $signature;
	}

	/**
	 * Verify a signed HMAC-SHA256 token (used by REST API requests proxied from Next.js).
	 *
	 * @param string $token Signed token string.
	 * @return array|WP_Error Decoded payload or WP_Error.
	 */
	public static function verify_token( $token ) {
		$secret = (string) get_option( 'ucp_revalidate_secret', '' );
		if ( '' === trim( $secret ) || ! is_string( $token ) || false === strpos( $token, '.' ) ) {
			return new WP_Error( 'ucp_invalid_token', __( 'Invalid or unconfigured visual editor token.', 'urbancareproject' ), array( 'status' => 401 ) );
		}

		$parts = explode( '.', trim( $token ), 2 );
		if ( 2 !== count( $parts ) ) {
			return new WP_Error( 'ucp_malformed_token', __( 'Malformed token.', 'urbancareproject' ), array( 'status' => 401 ) );
		}

		$expected = self::base64url_encode( hash_hmac( 'sha256', $parts[0], $secret, true ) );
		if ( ! hash_equals( $expected, $parts[1] ) ) {
			return new WP_Error( 'ucp_bad_signature', __( 'Token signature mismatch.', 'urbancareproject' ), array( 'status' => 401 ) );
		}

		$payload = json_decode( self::base64url_decode( $parts[0] ), true );
		if ( ! is_array( $payload ) || empty( $payload['uid'] ) || empty( $payload['exp'] ) ) {
			return new WP_Error( 'ucp_bad_payload', __( 'Invalid token payload.', 'urbancareproject' ), array( 'status' => 401 ) );
		}

		if ( time() > (int) $payload['exp'] ) {
			return new WP_Error( 'ucp_token_expired', __( 'Visual editor session expired. Re-launch from WP Admin.', 'urbancareproject' ), array( 'status' => 401 ) );
		}

		return $payload;
	}

	/**
	 * Add "Edit Visually on Site" button to WP Admin Bar for Admins & Editors.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 */
	public function add_admin_bar_button( $wp_admin_bar ) {
		$user = wp_get_current_user();
		if ( ! self::is_authorized_editor( $user ) ) {
			return;
		}
		$frontend_url = get_option( 'ucp_nextjs_url', '' );
		if ( ! $frontend_url ) {
			return;
		}

		$route   = '/';
		$post_id = 0;
		if ( is_admin() && isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$post = get_post( absint( $_GET['post'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( $post ) {
				$route   = self::route_for_post( $post );
				$post_id = (int) $post->ID;
			}
		}

		$wp_admin_bar->add_node(
			array(
				'id'    => 'ucp-edit-visually',
				'title' => '<span class="ab-icon dashicons dashicons-welcome-view-site" style="top:2px;"></span> ' . esc_html__( 'Edit Visually on Site', 'urbancareproject' ),
				'href'  => self::launch_url( $route, $post_id ),
				'meta'  => array(
					'target' => '_blank',
					'title'  => __( 'Open the live Next.js site with Visual Edit Mode active', 'urbancareproject' ),
				),
			)
		);
	}

	/**
	 * Add "Edit Visually on Site" row action to Editorial Pages (`ucp_page`).
	 *
	 * @param array   $actions Row actions.
	 * @param WP_Post $post    Current post.
	 * @return array
	 */
	public function add_page_row_actions( $actions, $post ) {
		if ( ! $post instanceof WP_Post || 'ucp_page' !== $post->post_type ) {
			return $actions;
		}
		if ( ! self::is_authorized_editor( wp_get_current_user() ) ) {
			return $actions;
		}
		$url = self::launch_url( self::route_for_post( $post ), $post->ID );
		$actions['ucp_visual_edit'] = sprintf(
			'<a href="%1$s" target="_blank" style="font-weight:600;color:#168653;">%2$s</a>',
			esc_url( $url ),
			esc_html__( 'Edit Visually on Site ↗', 'urbancareproject' )
		);
		return $actions;
	}

	/**
	 * Handle admin-post redirect to launch Visual Edit Mode on Next.js with signed token.
	 */
	public function handle_launch_visual_editor() {
		$user = wp_get_current_user();
		if ( ! self::is_authorized_editor( $user ) ) {
			wp_die( esc_html__( 'Only Administrators and Editors can launch Visual Edit Mode.', 'urbancareproject' ) );
		}
		check_admin_referer( 'ucp_launch_visual_editor' );

		$frontend_url = untrailingslashit( (string) get_option( 'ucp_nextjs_url', '' ) );
		if ( '' === $frontend_url || ! wp_http_validate_url( $frontend_url ) ) {
			wp_die( esc_html__( 'Configure the Frontend Site URL in Urban Care → Settings first.', 'urbancareproject' ) );
		}

		$token = self::mint_token( $user );
		if ( is_wp_error( $token ) ) {
			wp_die( esc_html( $token->get_error_message() ) );
		}

		$route   = isset( $_GET['route'] ) ? sanitize_text_field( wp_unslash( $_GET['route'] ) ) : '/';
		$post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
		if ( $post_id > 0 ) {
			$post = get_post( $post_id );
			if ( $post ) {
				$route = self::route_for_post( $post );
			}
		}
		if ( '' === $route || '/' !== substr( $route, 0, 1 ) ) {
			$route = '/';
		}

		$target = add_query_arg(
			array(
				'token'    => $token,
				'redirect' => $route,
			),
			$frontend_url . '/api/visual-editor/session'
		);

		// Redirect externally to the configured Next.js origin.
		wp_redirect( $target ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		exit;
	}

	/**
	 * Register REST API routes for Visual Editor, Site Copy, Media Library, and Quick Create.
	 */
	public function register_rest_routes() {
		$namespaces = array( 'urbancare/v1', 'urbancareproject/v1' );

		foreach ( $namespaces as $ns ) {
			register_rest_route(
				$ns,
				'/site-copy',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'rest_get_site_copy' ),
					'permission_callback' => '__return_true',
				)
			);

			register_rest_route(
				$ns,
				'/visual-update',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'rest_visual_update' ),
					'permission_callback' => array( $this, 'rest_permission_check' ),
				)
			);

			register_rest_route(
				$ns,
				'/media',
				array(
					array(
						'methods'             => WP_REST_Server::READABLE,
						'callback'            => array( $this, 'rest_get_media' ),
						'permission_callback' => array( $this, 'rest_permission_check' ),
					),
					array(
						'methods'             => WP_REST_Server::CREATABLE,
						'callback'            => array( $this, 'rest_upload_or_update_media' ),
						'permission_callback' => array( $this, 'rest_permission_check' ),
					),
				)
			);

			register_rest_route(
				$ns,
				'/quick-create',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'rest_quick_create' ),
					'permission_callback' => array( $this, 'rest_permission_check' ),
				)
			);
		}

		// Mirror `/pages/<slug>` on `urbancare/v1` for complete parity with `urbancareproject/v1`.
		register_rest_route(
			'urbancare/v1',
			'/pages/(?P<slug>[a-z0-9-]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'rest_get_page_by_slug' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Authenticate REST requests via either:
	 * 1. Signed `X-UrbanCare-Visual-Token` header (proxied from Next.js authenticated editor session), OR
	 * 2. Native WordPress Cookie/Nonce or Application Password authentication.
	 *
	 * Always verifies `administrator` or `editor` role + `edit_pages` capability.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return bool|WP_Error
	 */
	public function rest_permission_check( $request ) {
		$token_header = $request->get_header( 'x-urbancare-visual-token' );
		if ( ! empty( $token_header ) ) {
			$payload = self::verify_token( $token_header );
			if ( is_wp_error( $payload ) ) {
				return $payload;
			}
			$user = get_userdata( absint( $payload['uid'] ) );
			if ( ! self::is_authorized_editor( $user ) ) {
				return new WP_Error( 'ucp_forbidden', __( 'Editor or Administrator role required.', 'urbancareproject' ), array( 'status' => 403 ) );
			}
			wp_set_current_user( $user->ID );
			return true;
		}

		$current = wp_get_current_user();
		if ( self::is_authorized_editor( $current ) ) {
			return true;
		}

		return new WP_Error( 'ucp_unauthorized', __( 'Authentication as Administrator or Editor is required.', 'urbancareproject' ), array( 'status' => 401 ) );
	}

	/**
	 * GET /site-copy
	 */
	public function rest_get_site_copy() {
		return rest_ensure_response( self::get_site_copy() );
	}

	/**
	 * GET /urbancare/v1/pages/<slug>
	 */
	public function rest_get_page_by_slug( $request ) {
		$slug = sanitize_title( $request->get_param( 'slug' ) );
		$post = get_page_by_path( $slug, OBJECT, 'ucp_page' );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return new WP_Error( 'ucp_page_not_found', __( 'Editorial page not found.', 'urbancareproject' ), array( 'status' => 404 ) );
		}
		$serializer = new UrbanCareProject_Serializer();
		return rest_ensure_response( $serializer->serialize( $post ) );
	}

	/**
	 * POST /visual-update
	 *
	 * Accepts structured batch updates for:
	 * - `page`: `{ slug, title?, excerpt?, content?, heroEyebrow?, heroCtaLabel?, heroCtaUrl?, featuredImageId?, galleryIds?, visualSections? }`
	 * - `siteCopy`: partial deep-merged updates into `urbancare_site_copy` (footer, navLabels, homeSignals, homeGateways, measurableConsequences)
	 *
	 * Automatically creates a standard WordPress Revision on `ucp_page` updates so editors
	 * can roll back anytime in WP Admin → Revisions.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_visual_update( $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			return new WP_Error( 'ucp_invalid_body', __( 'Expected JSON body.', 'urbancareproject' ), array( 'status' => 400 ) );
		}

		$result = self::apply_visual_update( $params );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		// Trigger Next.js on-demand revalidation.
		$sync = new UrbanCareProject_Frontend_Sync();
		if ( ! empty( $result['page_slug'] ) ) {
			$sync->revalidate_unified_post( '', 'ucp_page', $result['page_slug'], 'citizen-science' === $result['page_slug'], 'home' === $result['page_slug'] );
		}
		if ( ! empty( $result['site_copy_updated'] ) ) {
			$sync->revalidate_unified_post( '', 'ucp_page', '', true, true );
		}

		return rest_ensure_response( $result );
	}

	/**
	 * Pure testable visual update logic (creates WP revisions, updates meta & site copy).
	 *
	 * @param array $params Decoded JSON payload.
	 * @return array|WP_Error
	 */
	public static function apply_visual_update( array $params ) {
		$updated_page_id   = 0;
		$updated_page_slug = '';
		$revision_created  = false;
		$site_copy_updated = false;

		if ( ! empty( $params['page'] ) && is_array( $params['page'] ) ) {
			$page_data = $params['page'];
			$slug      = isset( $page_data['slug'] ) ? sanitize_title( $page_data['slug'] ) : '';
			$post_id   = isset( $page_data['postId'] ) ? absint( $page_data['postId'] ) : 0;

			$post = $post_id > 0 ? get_post( $post_id ) : ( $slug ? get_page_by_path( $slug, OBJECT, 'ucp_page' ) : null );
			if ( ! $post ) {
				return new WP_Error( 'ucp_page_not_found', __( 'Target page record was not found in WordPress.', 'urbancareproject' ), array( 'status' => 404 ) );
			}

			$update_args = array( 'ID' => $post->ID );
			$dirty_post  = false;

			if ( array_key_exists( 'title', $page_data ) ) {
				$update_args['post_title'] = sanitize_text_field( (string) $page_data['title'] );
				$dirty_post                = true;
			}
			if ( array_key_exists( 'excerpt', $page_data ) ) {
				$update_args['post_excerpt'] = sanitize_textarea_field( (string) $page_data['excerpt'] );
				$dirty_post                  = true;
			}

			// Sync visual sections to both `_ucp_visual_sections` AND `post_content` (preserves revisions & legacy HTML).
			if ( array_key_exists( 'visualSections', $page_data ) && is_array( $page_data['visualSections'] ) ) {
				$sanitized_sections = UrbanCareProject_Metadata::sanitize_visual_sections( $page_data['visualSections'] );
				update_post_meta( $post->ID, '_ucp_visual_sections', $sanitized_sections );
				$compiled_html = self::compile_sections_to_html( $sanitized_sections );
				if ( '' !== $compiled_html ) {
					$update_args['post_content'] = $compiled_html;
					$dirty_post                  = true;
				}
			} elseif ( array_key_exists( 'content', $page_data ) ) {
				$update_args['post_content'] = wp_kses_post( (string) $page_data['content'] );
				$dirty_post                  = true;
			} elseif ( array_key_exists( 'sectionEdits', $page_data ) && is_array( $page_data['sectionEdits'] ) ) {
				// Patch specific sections/blocks inside existing post_content HTML cleanly.
				$patched = self::patch_page_sections( $post, $page_data['sectionEdits'] );
				if ( null !== $patched ) {
					$update_args['post_content'] = $patched;
					$dirty_post                  = true;
				}
			}

			if ( $dirty_post ) {
				$res = wp_update_post( $update_args, true );
				if ( is_wp_error( $res ) ) {
					return $res;
				}
				$revision_created = true;
			}

			if ( array_key_exists( 'heroEyebrow', $page_data ) ) {
				update_post_meta( $post->ID, '_ucp_hero_eyebrow', UrbanCareProject_Metadata::sanitize_text( $page_data['heroEyebrow'] ) );
			}
			if ( array_key_exists( 'heroCtaLabel', $page_data ) ) {
				update_post_meta( $post->ID, '_ucp_hero_cta_label', UrbanCareProject_Metadata::sanitize_text( $page_data['heroCtaLabel'] ) );
			}
			if ( array_key_exists( 'heroCtaUrl', $page_data ) ) {
				update_post_meta( $post->ID, '_ucp_hero_cta_url', UrbanCareProject_Metadata::sanitize_relative_or_url( $page_data['heroCtaUrl'] ) );
			}
			if ( array_key_exists( 'featuredImageId', $page_data ) ) {
				$thumb_id = absint( $page_data['featuredImageId'] );
				if ( $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) ) {
					set_post_thumbnail( $post->ID, $thumb_id );
				} else {
					delete_post_thumbnail( $post->ID );
				}
			}
			if ( array_key_exists( 'galleryIds', $page_data ) ) {
				$gallery_ids = UrbanCareProject_Metadata::sanitize_image_id_array( $page_data['galleryIds'] );
				update_post_meta( $post->ID, '_ucp_gallery_ids', $gallery_ids );
			}

			// Ensure a revision is saved even if only meta changed.
			if ( ! $revision_created && function_exists( 'wp_save_post_revision' ) ) {
				wp_save_post_revision( $post->ID );
				$revision_created = true;
			}

			$updated_page_id   = (int) $post->ID;
			$updated_page_slug = $post->post_name;
		}

		if ( ! empty( $params['siteCopy'] ) && is_array( $params['siteCopy'] ) ) {
			$current   = self::get_site_copy();
			$sanitized = self::sanitize_site_copy_patch( $params['siteCopy'] );
			$merged    = self::deep_merge( $current, $sanitized );
			// Always keep IRD pinned first unless explicitly preserved.
			if ( empty( $merged['partnerPinnedFirstSlug'] ) ) {
				$merged['partnerPinnedFirstSlug'] = 'institut-de-recherche-pour-le-developpement';
			}
			update_option( self::SITE_COPY_OPTION, $merged );
			$site_copy_updated = true;
		}

		return array(
			'saved'             => true,
			'page_id'           => $updated_page_id,
			'page_slug'         => $updated_page_slug,
			'revision_created'  => $revision_created,
			'site_copy_updated' => $site_copy_updated,
		);
	}

	/**
	 * Compile ordered `_ucp_visual_sections` into clean semantic HTML for `post_content`.
	 *
	 * @param array $sections Sanitized sections array.
	 * @return string
	 */
	public static function compile_sections_to_html( array $sections ) {
		$chunks = array();
		foreach ( $sections as $section ) {
			if ( ! empty( $section['hidden'] ) ) {
				continue;
			}
			if ( ! empty( $section['heading'] ) ) {
				$chunks[] = '<h2>' . esc_html( $section['heading'] ) . '</h2>';
			}
			if ( ! empty( $section['subheading'] ) ) {
				$chunks[] = '<h3>' . esc_html( $section['subheading'] ) . '</h3>';
			}
			if ( ! empty( $section['introduction'] ) ) {
				$chunks[] = '<p>' . esc_html( $section['introduction'] ) . '</p>';
			}
			if ( ! empty( $section['body'] ) ) {
				$body = trim( (string) $section['body'] );
				if ( '' !== $body && false === strpos( $body, '<p' ) && false === strpos( $body, '<ul' ) && false === strpos( $body, '<ol' ) ) {
					$lines = preg_split( '/\r\n|\r|\n/', $body );
					foreach ( $lines as $line ) {
						$line = trim( $line );
						if ( '' !== $line ) {
							$chunks[] = '<p>' . esc_html( $line ) . '</p>';
						}
					}
				} else {
					$chunks[] = $body;
				}
			}
			if ( ! empty( $section['quote'] ) ) {
				$chunks[] = '<blockquote>' . esc_html( $section['quote'] ) . '</blockquote>';
			}
		}
		return implode( "\n\n", $chunks );
	}

	/**
	 * Patch heading/paragraph text inside an editorial page's `post_content` (and `_ucp_visual_sections` if present).
	 *
	 * @param WP_Post $post  Target post.
	 * @param array   $edits Map of section_id => { heading?, body? }.
	 * @return string|null
	 */
	private static function patch_page_sections( $post, array $edits ) {
		$visual = get_post_meta( $post->ID, '_ucp_visual_sections', true );
		if ( is_array( $visual ) && ! empty( $visual ) ) {
			foreach ( $visual as $idx => $sec ) {
				$sid = isset( $sec['id'] ) ? $sec['id'] : '';
				if ( $sid && isset( $edits[ $sid ] ) && is_array( $edits[ $sid ] ) ) {
					if ( isset( $edits[ $sid ]['heading'] ) ) {
						$visual[ $idx ]['heading'] = sanitize_text_field( $edits[ $sid ]['heading'] );
					}
					if ( isset( $edits[ $sid ]['introduction'] ) ) {
						$visual[ $idx ]['introduction'] = sanitize_textarea_field( $edits[ $sid ]['introduction'] );
					}
					if ( isset( $edits[ $sid ]['body'] ) ) {
						$visual[ $idx ]['body'] = wp_kses_post( $edits[ $sid ]['body'] );
					}
				}
			}
			update_post_meta( $post->ID, '_ucp_visual_sections', $visual );
			return self::compile_sections_to_html( $visual );
		}

		// Patch raw HTML `<h2>` chapter titles and paragraphs when `_ucp_visual_sections` hasn't been used yet.
		$html = (string) $post->post_content;
		foreach ( $edits as $sid => $patch ) {
			if ( ! is_array( $patch ) ) {
				continue;
			}
			if ( isset( $patch['oldHeading'], $patch['heading'] ) && '' !== $patch['oldHeading'] ) {
				$old_escaped = preg_quote( $patch['oldHeading'], '/' );
				$html        = preg_replace( '/(<h2[^>]*>)\s*' . $old_escaped . '\s*(<\/h2>)/i', '$1' . esc_html( $patch['heading'] ) . '$2', $html, 1 );
			}
			if ( isset( $patch['oldText'], $patch['text'] ) && '' !== $patch['oldText'] ) {
				$old_text = preg_quote( $patch['oldText'], '/' );
				$html     = preg_replace( '/' . $old_text . '/u', esc_html( $patch['text'] ), $html, 1 );
			}
		}
		return $html;
	}

	/**
	 * Sanitize incoming `siteCopy` partial patches.
	 *
	 * @param array $patch Raw patch.
	 * @return array
	 */
	private static function sanitize_site_copy_patch( array $patch ) {
		$clean = array();
		foreach ( $patch as $key => $value ) {
			$safe_key = sanitize_text_field( (string) $key );
			if ( is_array( $value ) ) {
				$clean[ $safe_key ] = self::sanitize_site_copy_patch( $value );
			} else {
				$clean[ $safe_key ] = sanitize_textarea_field( (string) $value );
			}
		}
		return $clean;
	}

	/**
	 * GET /media — Return WordPress Media Library images with Image Usage & Home Hero deduplication badges.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function rest_get_media( $request ) {
		$search   = sanitize_text_field( (string) $request->get_param( 'search' ) );
		$per_page = min( 60, max( 1, (int) ( $request->get_param( 'per_page' ) ?: 30 ) ) );
		$exclude  = absint( $request->get_param( 'exclude_post_id' ) );

		$query = new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'posts_per_page' => $per_page,
				's'              => $search,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$usage_data = UrbanCareProject_Post_Studio::get_image_usage_map( $exclude );
		$hero_ids   = $usage_data['home_hero_ids'];
		$usage_map  = $usage_data['usage_map'];
		$items      = array();

		foreach ( $query->posts as $att ) {
			$id   = (int) $att->ID;
			$url  = wp_get_attachment_url( $id );
			$meta = wp_get_attachment_metadata( $id );
			$items[] = array(
				'id'         => $id,
				'url'        => $url,
				'thumb'      => wp_get_attachment_image_url( $id, 'medium' ) ?: $url,
				'alt'        => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
				'caption'    => wp_get_attachment_caption( $id ),
				'credit'     => (string) get_post_meta( $id, '_ucp_image_credit', true ),
				'width'      => isset( $meta['width'] ) ? (int) $meta['width'] : 1200,
				'height'     => isset( $meta['height'] ) ? (int) $meta['height'] : 800,
				'inHomeHero' => in_array( $id, $hero_ids, true ),
				'usedIn'     => isset( $usage_map[ $id ]['others'] ) ? $usage_map[ $id ]['others'] : array(),
			);
		}

		return rest_ensure_response( $items );
	}

	/**
	 * POST /media — Upload a new image to WP Media Library OR update alt/caption/credit on an existing attachment.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_upload_or_update_media( $request ) {
		$files = $request->get_file_params();

		if ( ! empty( $files['file'] ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';

			$attachment_id = media_handle_upload( 'file', 0 );
			if ( is_wp_error( $attachment_id ) ) {
				return $attachment_id;
			}
			$alt     = sanitize_text_field( (string) $request->get_param( 'alt' ) );
			$caption = sanitize_textarea_field( (string) $request->get_param( 'caption' ) );
			$credit  = sanitize_text_field( (string) $request->get_param( 'credit' ) );

			if ( $alt ) {
				update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );
			}
			if ( $credit ) {
				update_post_meta( $attachment_id, '_ucp_image_credit', $credit );
			}
			if ( $caption ) {
				wp_update_post( array( 'ID' => $attachment_id, 'post_excerpt' => $caption ) );
			}

			$url  = wp_get_attachment_url( $attachment_id );
			$meta = wp_get_attachment_metadata( $attachment_id );

			return rest_ensure_response(
				array(
					'id'         => (int) $attachment_id,
					'url'        => $url,
					'thumb'      => wp_get_attachment_image_url( $attachment_id, 'medium' ) ?: $url,
					'alt'        => $alt,
					'caption'    => $caption,
					'credit'     => $credit,
					'width'      => isset( $meta['width'] ) ? (int) $meta['width'] : 1200,
					'height'     => isset( $meta['height'] ) ? (int) $meta['height'] : 800,
					'inHomeHero' => false,
					'usedIn'     => array(),
				)
			);
		}

		// Metadata update mode for existing attachment.
		$params = $request->get_json_params();
		$att_id = is_array( $params ) && isset( $params['id'] ) ? absint( $params['id'] ) : 0;
		if ( ! $att_id || 'attachment' !== get_post_type( $att_id ) ) {
			return new WP_Error( 'ucp_invalid_attachment', __( 'Valid attachment ID or file upload is required.', 'urbancareproject' ), array( 'status' => 400 ) );
		}

		if ( array_key_exists( 'alt', $params ) ) {
			update_post_meta( $att_id, '_wp_attachment_image_alt', sanitize_text_field( (string) $params['alt'] ) );
		}
		if ( array_key_exists( 'credit', $params ) ) {
			update_post_meta( $att_id, '_ucp_image_credit', sanitize_text_field( (string) $params['credit'] ) );
		}
		if ( array_key_exists( 'caption', $params ) ) {
			wp_update_post( array( 'ID' => $att_id, 'post_excerpt' => sanitize_textarea_field( (string) $params['caption'] ) ) );
		}

		return rest_ensure_response( array( 'updated' => true, 'id' => $att_id ) );
	}

	/**
	 * POST /quick-create — Create a new unified post right from the frontend Visual Editor Bar.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_quick_create( $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			return new WP_Error( 'ucp_invalid_body', __( 'Expected JSON body.', 'urbancareproject' ), array( 'status' => 400 ) );
		}

		$result = UrbanCareProject_Post_Studio::save_post_data( $params );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$sync = new UrbanCareProject_Frontend_Sync();
		$sync->revalidate_unified_post(
			$result['old_post_type'],
			$result['new_post_type'],
			$result['slug'],
			$result['involves_citizen_science'],
			$result['featured_grid_affected']
		);

		$post = get_post( $result['post_id'] );
		$result['route']      = self::route_for_post( $post );
		$result['studio_url'] = UrbanCareProject_Post_Studio::edit_url( $result['post_id'] );

		return rest_ensure_response( $result );
	}

	private static function base64url_encode( $data ) {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}

	private static function base64url_decode( $data ) {
		$remainder = strlen( $data ) % 4;
		if ( $remainder ) {
			$data .= str_repeat( '=', 4 - $remainder );
		}
		return base64_decode( strtr( $data, '-_', '+/' ) );
	}
}
