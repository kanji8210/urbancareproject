<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UrbanCareProject_Serializer {
	private const RELATION_FIELDS = array(
		'_ucp_related_site_ids',
		'_ucp_related_partner_ids',
		'_ucp_related_team_ids',
		'_ucp_related_activity_ids',
		'_ucp_related_publication_ids',
		'_ucp_related_story_ids',
	);

	public function serialize( $post ) {
		$post = get_post( $post );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return null;
		}

		return array(
			'id'            => (int) $post->ID,
			'type'          => $post->post_type,
			'slug'          => $post->post_name,
			'title'         => get_the_title( $post ),
			'excerpt'       => apply_filters( 'the_excerpt', get_the_excerpt( $post ) ),
			'content'       => apply_filters( 'the_content', $post->post_content ),
			'publishedAt'   => get_post_time( DATE_ATOM, true, $post ),
			'modifiedAt'    => get_post_modified_time( DATE_ATOM, true, $post ),
			'featuredImage' => $this->serialize_attachment( get_post_thumbnail_id( $post ) ),
			'taxonomies'    => $this->serialize_taxonomies( $post ),
			'meta'          => $this->serialize_meta( $post ),
		);
	}

	private function serialize_meta( $post ) {
		$schemas = UrbanCareProject_Metadata::fields();
		$fields  = isset( $schemas[ $post->post_type ] ) ? $schemas[ $post->post_type ] : array();
		$data    = array();

		foreach ( $fields as $key => $field ) {
			if ( '_ucp_public_email' === $key && ! get_post_meta( $post->ID, '_ucp_show_email', true ) ) {
				continue;
			}
			if ( in_array( $key, array( '_ucp_show_email', '_ucp_coordinates_verified' ), true ) ) {
				continue;
			}
			if ( 'ucp_study_site' === $post->post_type && in_array( $key, array( '_ucp_latitude', '_ucp_longitude' ), true ) && ! get_post_meta( $post->ID, '_ucp_coordinates_verified', true ) ) {
				continue;
			}

			$value      = get_post_meta( $post->ID, $key, true );
			$public_key = lcfirst( str_replace( ' ', '', ucwords( str_replace( '_', ' ', substr( $key, 5 ) ) ) ) );
			if ( '_ucp_gallery_ids' === $key ) {
				$data['gallery'] = array_values( array_filter( array_map( array( $this, 'serialize_attachment' ), (array) $value ) ) );
				continue;
			}
			if ( '_ucp_related_gallery_ids' === $key ) {
				$data['galleries'] = array_values( array_filter( array_map( array( $this, 'serialize_gallery' ), (array) $value ) ) );
				continue;
			}
			if ( '_ucp_pdf_attachment_id' === $key ) {
				$data['pdfAttachment'] = $this->serialize_attachment( $value );
				continue;
			}
			if ( '_ucp_audio_attachment_id' === $key ) {
				$data['audioAttachment'] = $this->serialize_attachment( $value );
				continue;
			}
			if ( '_ucp_media_id' === $key ) {
				$data['media'] = $this->serialize_attachment( $value );
				continue;
			}
			if ( '_ucp_activity_phases' === $key ) {
				$data[ $public_key ] = array_map( array( $this, 'serialize_activity_phase' ), (array) $value );
				continue;
			}
			if ( '_ucp_visual_sections' === $key ) {
				$data[ $public_key ] = array_values( array_filter( array_map( array( $this, 'serialize_visual_section' ), (array) $value ) ) );
				continue;
			}
			if ( in_array( $key, self::RELATION_FIELDS, true ) ) {
				$data[ $public_key ] = array_values( array_filter( array_map( array( $this, 'serialize_relation' ), (array) $value ) ) );
				continue;
			}

			$data[ $public_key ] = $value;
		}

		return $data;
	}

	private function serialize_activity_phase( $phase ) {
		if ( ! is_array( $phase ) ) {
			return array();
		}

		return array(
			'title'     => isset( $phase['title'] ) ? $phase['title'] : '',
			'startDate' => isset( $phase['startDate'] ) ? $phase['startDate'] : '',
			'endDate'   => isset( $phase['endDate'] ) ? $phase['endDate'] : '',
			'ongoing'   => ! empty( $phase['ongoing'] ),
			'summary'   => isset( $phase['summary'] ) ? $phase['summary'] : '',
			'image'     => $this->serialize_attachment( isset( $phase['imageId'] ) ? $phase['imageId'] : 0 ),
		);
	}

	private function serialize_visual_section( $section ) {
		if ( ! is_array( $section ) ) {
			return null;
		}
		$gallery_ids = isset( $section['galleryIds'] ) && is_array( $section['galleryIds'] ) ? $section['galleryIds'] : array();
		return array(
			'id'           => isset( $section['id'] ) ? (string) $section['id'] : '',
			'eyebrow'      => isset( $section['eyebrow'] ) ? (string) $section['eyebrow'] : '',
			'heading'      => isset( $section['heading'] ) ? (string) $section['heading'] : '',
			'subheading'   => isset( $section['subheading'] ) ? (string) $section['subheading'] : '',
			'introduction' => isset( $section['introduction'] ) ? (string) $section['introduction'] : '',
			'body'         => isset( $section['body'] ) ? apply_filters( 'the_content', (string) $section['body'] ) : '',
			'rawBody'      => isset( $section['body'] ) ? (string) $section['body'] : '',
			'quote'        => isset( $section['quote'] ) ? (string) $section['quote'] : '',
			'layout'       => isset( $section['layout'] ) ? (string) $section['layout'] : 'narrative',
			'hidden'       => ! empty( $section['hidden'] ),
			'galleryIds'   => array_values( array_map( 'absint', $gallery_ids ) ),
			'gallery'      => array_values( array_filter( array_map( array( $this, 'serialize_attachment' ), $gallery_ids ) ) ),
			'cards'        => isset( $section['cards'] ) && is_array( $section['cards'] ) ? array_values( $section['cards'] ) : array(),
		);
	}

	private function serialize_taxonomies( $post ) {
		$data = array();
		foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
			$terms = get_the_terms( $post, $taxonomy );
			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				continue;
			}
			$data[ $taxonomy ] = array_map(
				function ( $term ) {
					return array( 'id' => (int) $term->term_id, 'name' => $term->name, 'slug' => $term->slug );
				},
				$terms
			);
		}
		return $data;
	}

	public function serialize_relation( $post_id ) {
		$post = get_post( absint( $post_id ) );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return null;
		}
		return array( 'id' => (int) $post->ID, 'type' => $post->post_type, 'slug' => $post->post_name, 'title' => get_the_title( $post ) );
	}

	private function serialize_gallery( $post_id ) {
		$post = get_post( absint( $post_id ) );
		if ( ! $post || 'ucp_gallery' !== $post->post_type || 'publish' !== $post->post_status ) {
			return null;
		}
		return array(
			'id'          => (int) $post->ID,
			'slug'        => $post->post_name,
			'title'       => get_the_title( $post ),
			'description' => apply_filters( 'the_content', $post->post_content ),
			'images'      => array_values( array_filter( array_map( array( $this, 'serialize_attachment' ), (array) get_post_meta( $post->ID, '_ucp_gallery_ids', true ) ) ) ),
		);
	}

	private function serialize_attachment( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		$url           = $attachment_id ? wp_get_attachment_url( $attachment_id ) : false;
		if ( ! $url ) {
			return null;
		}
		$metadata = wp_get_attachment_metadata( $attachment_id );
		return array(
			'id'       => $attachment_id,
			'url'      => $url,
			'alt'      => get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ),
			'caption'  => wp_get_attachment_caption( $attachment_id ),
			'credit'   => get_post_meta( $attachment_id, '_ucp_image_credit', true ),
			'mimeType' => get_post_mime_type( $attachment_id ) ?: null,
			'filename' => wp_basename( $url ),
			'width'    => isset( $metadata['width'] ) ? (int) $metadata['width'] : null,
			'height'   => isset( $metadata['height'] ) ? (int) $metadata['height'] : null,
		);
	}
}