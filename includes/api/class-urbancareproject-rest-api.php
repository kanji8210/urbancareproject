<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UrbanCareProject_REST_API extends WP_REST_Controller {
	private const COLLECTIONS = array(
		'pages'         => 'ucp_page',
		'galleries'     => 'ucp_gallery',
		'activities'    => 'ucp_activity',
		'publications'  => 'ucp_publication',
		'team'          => 'ucp_team',
		'partners'      => 'ucp_partner',
		'study-sites'   => 'ucp_study_site',
		'field-stories' => 'ucp_field_story',
	);

	private $serializer;

	public function __construct() {
		$this->namespace  = 'urbancareproject/v1';
		$this->serializer = new UrbanCareProject_Serializer();
	}

	public function register_routes() {
		foreach ( self::COLLECTIONS as $route => $post_type ) {
			$collection_args               = $this->collection_args();
			$collection_args['post_type'] = array( 'default' => $post_type );
			register_rest_route(
				$this->namespace,
				'/' . $route,
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_collection' ),
					'permission_callback' => '__return_true',
					'args'                => $collection_args,
				)
			);
			register_rest_route(
				$this->namespace,
				'/' . $route . '/(?P<slug>[a-z0-9-]+)',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					'permission_callback' => '__return_true',
					'args'                => array(
						'slug'      => array( 'required' => true, 'sanitize_callback' => 'sanitize_title' ),
						'post_type' => array( 'default' => $post_type ),
					),
				)
			);
		}

		register_rest_route(
			$this->namespace,
			'/settings/map',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_map_settings' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			$this->namespace,
			'/project',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_project' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'urbancare/v1',
			'/featured-grid',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_featured_grid' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			$this->namespace,
			'/featured-grid',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_featured_grid' ),
				'permission_callback' => '__return_true',
			)
		);

		$citizen_science_args                  = $this->collection_args();
		$citizen_science_args['post_type']     = array( 'default' => 'ucp_activity' );
		$citizen_science_args['activity_type'] = array( 'default' => 'citizen-science', 'sanitize_callback' => 'sanitize_title' );

		register_rest_route(
			$this->namespace,
			'/citizen-science',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_collection' ),
				'permission_callback' => '__return_true',
				'args'                => $citizen_science_args,
			)
		);

		register_rest_route(
			'urbancare/v1',
			'/citizen-science',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_collection' ),
				'permission_callback' => '__return_true',
				'args'                => $citizen_science_args,
			)
		);
	}

	public function get_collection( $request ) {
		$post_type = $this->resolve_post_type( $request );
		if ( ! $post_type ) {
			return new WP_Error( 'ucp_invalid_collection', __( 'Unknown content collection.', 'urbancareproject' ), array( 'status' => 400 ) );
		}

		$args = array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'paged'          => max( 1, (int) $request->get_param( 'page' ) ),
			'posts_per_page' => min( 50, max( 1, (int) $request->get_param( 'per_page' ) ) ),
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( 'ucp_team' === $post_type ) {
			$args['meta_query'][] = array(
				'relation'                   => 'OR',
				'team_display_order'         => array( 'key' => '_ucp_display_order', 'compare' => 'EXISTS', 'type' => 'NUMERIC' ),
				'team_display_order_missing' => array( 'key' => '_ucp_display_order', 'compare' => 'NOT EXISTS' ),
			);
			$args['orderby'] = array( 'team_display_order' => 'ASC', 'title' => 'ASC' );
			$args['order']   = 'ASC';
		}
		if ( 'ucp_activity' === $post_type ) {
			$args['meta_query'][] = array(
				'relation' => 'AND',
				array(
					'relation'                       => 'OR',
					'activity_display_order'         => array( 'key' => '_ucp_display_order', 'compare' => 'EXISTS', 'type' => 'NUMERIC' ),
					'activity_display_order_missing' => array( 'key' => '_ucp_display_order', 'compare' => 'NOT EXISTS' ),
				),
				array(
					'relation'                    => 'OR',
					'activity_start_date'         => array( 'key' => '_ucp_start_date', 'compare' => 'EXISTS', 'type' => 'DATE' ),
					'activity_start_date_missing' => array( 'key' => '_ucp_start_date', 'compare' => 'NOT EXISTS' ),
				),
			);
			$args['orderby'] = array( 'activity_display_order' => 'ASC', 'activity_start_date' => 'DESC', 'title' => 'ASC' );
			$args['order']   = 'ASC';
		}
		if ( 'ucp_field_story' === $post_type ) {
			$args['meta_query'][] = array(
				'relation'                          => 'OR',
				'field_story_display_order'         => array( 'key' => '_ucp_display_order', 'compare' => 'EXISTS', 'type' => 'NUMERIC' ),
				'field_story_display_order_missing' => array( 'key' => '_ucp_display_order', 'compare' => 'NOT EXISTS' ),
			);
			$args['orderby'] = array( 'field_story_display_order' => 'ASC', 'date' => 'DESC', 'title' => 'ASC' );
			$args['order']   = 'ASC';
		}
		$this->apply_filters( $args, $request );
		$query = new WP_Query( $args );
		$data  = array_values( array_filter( array_map( array( $this->serializer, 'serialize' ), $query->posts ) ) );

		$response = rest_ensure_response( $data );
		$response->header( 'X-WP-Total', (int) $query->found_posts );
		$response->header( 'X-WP-TotalPages', (int) $query->max_num_pages );
		return $response;
	}

	public function get_item( $request ) {
		$post_type = $this->resolve_post_type( $request );
		$post      = $post_type ? get_page_by_path( $request->get_param( 'slug' ), OBJECT, $post_type ) : null;
		if ( ! $post || 'publish' !== $post->post_status ) {
			return new WP_Error( 'ucp_content_not_found', __( 'Published content was not found.', 'urbancareproject' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( $this->serializer->serialize( $post ) );
	}

	public function get_map_settings() {
		$key = get_option( 'ucp_google_maps_api_key', '' );
		$key = is_string( $key ) ? trim( $key ) : '';

		return rest_ensure_response(
			array(
				'provider'        => '' === $key ? 'default' : 'google',
				'googleMapsApiKey' => $key,
			)
		);
	}

	public function get_project() {
		$project_id = UrbanCareProject_Seeder::canonical_project_id();
		$data       = $project_id ? $this->serializer->serialize( $project_id ) : null;
		if ( ! $data ) {
			return new WP_Error( 'ucp_project_not_found', __( 'The published Project record was not found.', 'urbancareproject' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( $data );
	}

	private function resolve_post_type( $request ) {
		$post_type = $request->get_param( 'post_type' );
		return in_array( $post_type, self::COLLECTIONS, true ) ? $post_type : null;
	}

	private function collection_args() {
		return array(
			'page'             => array( 'default' => 1, 'sanitize_callback' => 'absint' ),
			'per_page'         => array( 'default' => 10, 'sanitize_callback' => 'absint' ),
			'theme'            => array( 'sanitize_callback' => 'sanitize_title' ),
			'method'           => array( 'sanitize_callback' => 'sanitize_title' ),
			'activity_type'    => array( 'sanitize_callback' => 'sanitize_title' ),
			'publication_type' => array( 'sanitize_callback' => 'sanitize_key' ),
			'featured'         => array( 'sanitize_callback' => 'rest_sanitize_boolean' ),
			'after'            => array( 'sanitize_callback' => array( 'UrbanCareProject_Metadata', 'sanitize_date' ) ),
			'before'           => array( 'sanitize_callback' => array( 'UrbanCareProject_Metadata', 'sanitize_date' ) ),
			'related_site'     => array( 'sanitize_callback' => 'absint' ),
			'related_partner'  => array( 'sanitize_callback' => 'absint' ),
			'related_team'     => array( 'sanitize_callback' => 'absint' ),
			'related_activity' => array( 'sanitize_callback' => 'absint' ),
		);
	}

	private function apply_filters( &$args, $request ) {
		$taxonomy_filters = array( 'theme' => 'ucp_theme', 'method' => 'ucp_method', 'activity_type' => 'ucp_activity_type' );
		foreach ( $taxonomy_filters as $parameter => $taxonomy ) {
			$value = $request->get_param( $parameter );
			if ( $value ) {
				$args['tax_query'][] = array( 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => $value );
			}
		}

		$meta_filters = array(
			'publication_type' => '_ucp_publication_type',
			'related_site'     => '_ucp_related_site_ids',
			'related_partner'  => '_ucp_related_partner_ids',
			'related_team'     => '_ucp_related_team_ids',
			'related_activity' => '_ucp_related_activity_ids',
		);
		foreach ( $meta_filters as $parameter => $meta_key ) {
			$value = $request->get_param( $parameter );
			if ( $value ) {
				$args['meta_query'][] = array( 'key' => $meta_key, 'value' => is_numeric( $value ) ? 'i:' . (int) $value . ';' : $value, 'compare' => 'LIKE' );
			}
		}
		if ( null !== $request->get_param( 'featured' ) ) {
			$args['meta_query'][] = array( 'key' => '_ucp_featured', 'value' => $request->get_param( 'featured' ) ? '1' : '', 'compare' => '=' );
		}
		if ( $request->get_param( 'after' ) || $request->get_param( 'before' ) ) {
			$args['date_query'][] = array( 'after' => $request->get_param( 'after' ), 'before' => $request->get_param( 'before' ), 'inclusive' => true );
		}
	}

	public function get_featured_grid( $request ) {
		$post_ids = get_option( 'urbancare_featured_grid_ids', array() );
		if ( ! is_array( $post_ids ) ) {
			$post_ids = array();
		}
		$post_ids = array_values( array_filter( array_map( 'absint', $post_ids ) ) );

		$args = array(
			'post_type'      => array( 'ucp_field_story', 'ucp_activity', 'ucp_page', 'ucp_publication', 'ucp_study_site', 'ucp_partner', 'post' ),
			'post_status'    => 'publish',
			'posts_per_page' => ! empty( $post_ids ) ? count( $post_ids ) : 6,
		);

		if ( ! empty( $post_ids ) ) {
			$args['post__in'] = $post_ids;
			$args['orderby']  = 'post__in';
		} else {
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
		}

		$query = new WP_Query( $args );
		$items = array();

		if ( $query->have_posts() ) {
			foreach ( $query->posts as $post ) {
				$items[] = $this->serialize_featured_item( $post );
			}
		}

		return rest_ensure_response( $items );
	}

	private function serialize_featured_item( $post ) {
		$section_label   = $this->resolve_section_label( $post );
		$route_path      = $this->resolve_route_path( $post );
		$excerpt         = $this->resolve_unabridged_excerpt( $post );
		$image           = $this->resolve_featured_image( $post );
		$location        = $this->resolve_location( $post );
		$research_lenses = $this->resolve_research_lenses( $post );
		$focus           = $this->resolve_focus( $post );
		$video_url       = trim( (string) get_post_meta( $post->ID, '_ucp_video_url', true ) );

		return array(
			'id'              => (int) $post->ID,
			'title'           => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'slug'            => $post->post_name,
			'post_type'       => $post->post_type,
			'section_label'   => $section_label,
			'route_path'      => $route_path,
			'location'        => $location,
			'research_lenses' => $research_lenses,
			'focus'           => $focus,
			'excerpt'         => $excerpt,
			'featured_image'  => $image,
			'media_type'      => ( ! empty( $image['type'] ) ? $image['type'] : 'image' ),
			'video_url'       => $video_url,
			'date'            => get_the_date( 'c', $post ),
		);
	}

	private function resolve_research_lenses( $post ) {
		$lenses = get_post_meta( $post->ID, '_ucp_story_lenses', true );
		if ( is_array( $lenses ) && ! empty( $lenses ) ) {
			$titles = array();
			foreach ( $lenses as $lens ) {
				if ( is_array( $lens ) && ! empty( $lens['title'] ) ) {
					$titles[] = trim( (string) $lens['title'] );
				}
			}
			if ( ! empty( $titles ) ) {
				return implode( ', ', array_slice( $titles, 0, 2 ) );
			}
		}

		$methods = wp_get_object_terms( $post->ID, 'ucp_method', array( 'fields' => 'names' ) );
		if ( ! is_wp_error( $methods ) && ! empty( $methods ) && is_array( $methods ) ) {
			return implode( ', ', array_slice( array_map( 'trim', $methods ), 0, 2 ) );
		}

		$activity_types = wp_get_object_terms( $post->ID, 'ucp_activity_type', array( 'fields' => 'names' ) );
		if ( ! is_wp_error( $activity_types ) && ! empty( $activity_types ) && is_array( $activity_types ) ) {
			return implode( ', ', array_slice( array_map( 'trim', $activity_types ), 0, 2 ) );
		}

		switch ( $post->post_type ) {
			case 'ucp_field_story':
				return 'Field Observation & Visual Inquiry';
			case 'ucp_activity':
				return 'Participatory Fieldwork';
			case 'ucp_publication':
				return 'Peer-Reviewed Analysis';
			default:
				return 'Urbanization, Environment & Health';
		}
	}

	private function resolve_location( $post ) {
		$location = get_post_meta( $post->ID, '_ucp_location', true );
		if ( ! empty( $location ) && is_string( $location ) ) {
			return trim( $location );
		}

		if ( 'ucp_study_site' === $post->post_type ) {
			return get_the_title( $post );
		}

		$site_ids = get_post_meta( $post->ID, '_ucp_related_site_ids', true );
		if ( ! empty( $site_ids ) && is_array( $site_ids ) ) {
			$first_site = get_post( absint( $site_ids[0] ) );
			if ( $first_site && ! empty( $first_site->post_title ) ) {
				return trim( $first_site->post_title );
			}
		}

		return 'Kitengela, Kenya';
	}

	private function resolve_focus( $post ) {
		$themes = wp_get_object_terms( $post->ID, 'ucp_theme', array( 'fields' => 'names' ) );
		if ( ! is_wp_error( $themes ) && ! empty( $themes ) && is_array( $themes ) ) {
			return trim( $themes[0] );
		}

		$methods = wp_get_object_terms( $post->ID, 'ucp_method', array( 'fields' => 'names' ) );
		if ( ! is_wp_error( $methods ) && ! empty( $methods ) && is_array( $methods ) ) {
			return trim( $methods[0] );
		}

		$cats = wp_get_object_terms( $post->ID, 'category', array( 'fields' => 'names' ) );
		if ( ! is_wp_error( $cats ) && ! empty( $cats ) && is_array( $cats ) && 'Uncategorized' !== $cats[0] ) {
			return trim( $cats[0] );
		}

		switch ( $post->post_type ) {
			case 'ucp_field_story':
				return 'Field Research & Spatial Analysis';
			case 'ucp_activity':
				if ( has_term( 'citizen-science', 'ucp_activity_type', $post ) ) {
					$cs_cat = get_post_meta( $post->ID, '_ucp_citizen_science_category', true );
					$cs_map = UrbanCareProject_Metadata::citizen_science_categories();
					if ( $cs_cat && isset( $cs_map[ $cs_cat ] ) ) {
						return $cs_map[ $cs_cat ];
					}
					return 'Citizens and Science';
				}
				return 'Community Fieldwork';
			case 'ucp_publication':
				return 'Scientific Evidence';
			case 'ucp_study_site':
				return 'Observatory Site';
			case 'ucp_page':
				switch ( $post->post_name ) {
					case 'public-policies':
						return 'Territorial Governance';
					case 'citizen-science':
						return 'Participatory Science';
					case 'observatory':
						return 'Spatial Cartography';
					case 'urban-care-here':
						return 'Territorial Observatory';
					case 'research':
					default:
						return 'Urban Dynamics & Systems';
				}
			default:
				return 'Urban CARE Research';
		}
	}

	private function resolve_section_label( $post ) {
		if ( 'ucp_page' === $post->post_type ) {
			switch ( $post->post_name ) {
				case 'public-policies':
					return 'Public Policies';
				case 'citizen-science':
					return 'Citizen Science';
				case 'observatory':
					return 'Observatory';
				case 'research':
				default:
					return 'Research';
			}
		}

		if ( 'ucp_activity' === $post->post_type && has_term( 'citizen-science', 'ucp_activity_type', $post ) ) {
			return 'Citizens & Science';
		}

		$labels = array(
			'ucp_field_story' => 'Field Story',
			'ucp_activity'    => 'Activity',
			'ucp_publication' => 'Publication',
			'ucp_study_site'  => 'Study Site',
			'ucp_team'        => 'Team',
			'ucp_partner'     => 'Partner',
			'post'            => 'Article',
		);

		return isset( $labels[ $post->post_type ] ) ? $labels[ $post->post_type ] : 'Research';
	}

	private function resolve_route_path( $post ) {
		if ( 'ucp_page' === $post->post_type ) {
			return '/' . ltrim( $post->post_name, '/' );
		}

		$paths = array(
			'ucp_field_story' => '/field-stories/' . $post->post_name,
			'ucp_activity'    => '/activities/' . $post->post_name,
			'ucp_publication' => '/research',
			'ucp_study_site'  => '/map',
			'ucp_team'        => '/team-partners',
			'ucp_partner'     => '/partners/' . $post->post_name,
			'post'            => '/field-stories/' . $post->post_name,
		);

		return isset( $paths[ $post->post_type ] ) ? $paths[ $post->post_type ] : '/' . $post->post_name;
	}

	private function resolve_unabridged_excerpt( $post ) {
		if ( ! empty( $post->post_excerpt ) ) {
			return html_entity_decode( trim( $post->post_excerpt ), ENT_QUOTES, 'UTF-8' );
		}
		$content = strip_tags( $post->post_content );
		$content = preg_replace( '/\s+/', ' ', $content );
		return html_entity_decode( trim( $content ), ENT_QUOTES, 'UTF-8' );
	}

	private function resolve_featured_image( $post ) {
		$thumb_id = get_post_thumbnail_id( $post->ID );
		$poster   = '';
		$alt      = get_the_title( $post );

		if ( $thumb_id ) {
			$url  = wp_get_attachment_image_url( $thumb_id, 'full' );
			$meta_alt = get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
			if ( $meta_alt ) {
				$alt = $meta_alt;
			}
			if ( $url ) {
				$poster = $url;
			}
		}

		$video_url = trim( (string) get_post_meta( $post->ID, '_ucp_video_url', true ) );
		if ( '' !== $video_url && preg_match( '/\.(mp4|webm|mov|m4v|ogv|ogg)(\?|#|$)/i', $video_url ) ) {
			return array(
				'url'    => $video_url,
				'alt'    => $alt,
				'type'   => 'video',
				'poster' => $poster ? $poster : '/images/urbancare/home/field-stories-gateway.webp',
			);
		}

		if ( $poster ) {
			return array(
				'url'  => $poster,
				'alt'  => $alt,
				'type' => 'image',
			);
		}

		$media_id = get_post_meta( $post->ID, '_ucp_media_id', true );
		if ( $media_id ) {
			$url = wp_get_attachment_image_url( $media_id, 'full' );
			if ( $url ) {
				return array(
					'url'  => $url,
					'alt'  => get_the_title( $post ),
					'type' => 'image',
				);
			}
		}

		return array(
			'url'  => '/images/urbancare/home/field-stories-gateway.webp',
			'alt'  => get_the_title( $post ),
			'type' => 'image',
		);
	}
}
