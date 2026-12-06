<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UrbanCareProject_Metadata {
	const ACTIVITY_DATE_MIGRATION_OPTION  = 'ucp_activity_date_migration_version';
	const ACTIVITY_DATE_MIGRATION_VERSION = '1';

	public function register() {
		foreach ( self::fields() as $post_type => $fields ) {
			foreach ( $fields as $key => $field ) {
				$args = array(
					'single'            => true,
					'type'              => $field['type'],
					'default'           => $field['default'],
					'sanitize_callback' => array( __CLASS__, $field['sanitize'] ),
					'auth_callback'     => function () {
						return current_user_can( 'edit_posts' );
					},
					'show_in_rest'      => self::rest_schema( $field ),
				);

				register_post_meta( $post_type, $key, $args );
			}
		}
	}

	public function maybe_migrate_activity_dates() {
		if ( self::ACTIVITY_DATE_MIGRATION_VERSION === get_option( self::ACTIVITY_DATE_MIGRATION_OPTION, '' ) ) {
			return;
		}

		$activity_ids = get_posts(
			array(
				'post_type'      => 'ucp_activity',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		foreach ( $activity_ids as $activity_id ) {
			if ( get_post_meta( $activity_id, '_ucp_start_date', true ) ) {
				continue;
			}
			$legacy_date = self::sanitize_date( get_post_meta( $activity_id, '_ucp_activity_date', true ) );
			if ( $legacy_date ) {
				update_post_meta( $activity_id, '_ucp_start_date', $legacy_date );
			}
		}

		update_option( self::ACTIVITY_DATE_MIGRATION_OPTION, self::ACTIVITY_DATE_MIGRATION_VERSION, false );
	}

	public static function fields() {
		return array(
			'ucp_page'        => array(
				'_ucp_hero_eyebrow'         => self::field( 'Hero eyebrow' ),
				'_ucp_hero_cta_label'       => self::field( 'Hero CTA label' ),
				'_ucp_hero_cta_url'         => self::field( 'Hero CTA target URL', 'text', 'string', '', 'sanitize_relative_or_url' ),
				'_ucp_visual_sections'      => self::visual_sections_array_field(),
				'_ucp_media_notes'          => self::array_field( 'Image text notes', 'One note per image: alternative text, caption, and credit. Media files are not included in this prefill.' ),
				'_ucp_gallery_ids'          => self::typed_id_array_field( 'Gallery', 'gallery', 'sanitize_image_id_array' ),
				'_ucp_related_gallery_ids'  => self::typed_id_array_field( 'Reusable galleries', 'gallery_select', 'sanitize_gallery_id_array' ),
				'_ucp_section_summaries'    => self::array_field( 'Section summaries', 'One summary per line.' ),
				'_ucp_related_activity_ids' => self::typed_id_array_field( 'Activities', 'activity_select', 'sanitize_activity_id_array' ),
				'_ucp_related_team_ids'     => self::typed_id_array_field( 'Team members', 'team_select', 'sanitize_team_id_array' ),
				'_ucp_related_partner_ids'  => self::typed_id_array_field( 'Partners', 'partner_multi_select', 'sanitize_partner_id_array' ),
				'_ucp_related_site_ids'     => self::typed_id_array_field( 'Study sites', 'study_site_select', 'sanitize_study_site_id_array' ),
				'_ucp_related_story_ids'    => self::typed_id_array_field( 'Field stories', 'field_story_select', 'sanitize_field_story_id_array' ),
				'_ucp_seo_title'            => self::field( 'SEO title' ),
				'_ucp_seo_description'      => self::field( 'SEO description', 'textarea' ),
			),
			'ucp_gallery'     => array(
				'_ucp_gallery_ids' => self::typed_id_array_field( 'Gallery images', 'gallery', 'sanitize_image_id_array' ),
			),
			'ucp_project'     => array(
				'_ucp_hero_eyebrow'        => self::field( 'Hero eyebrow' ),
				'_ucp_media_notes'         => self::array_field( 'Image text notes', 'One note per image: alternative text, caption, and credit. Media files are not included in this prefill.' ),
				'_ucp_funding_statement'   => self::field( 'Funding statement', 'textarea' ),
				'_ucp_objectives'          => self::array_field( 'Objectives', 'One objective per line.' ),
				'_ucp_methodology_summary' => self::field( 'Methodology summary', 'textarea' ),
				'_ucp_participation_summary' => self::field( 'Participation summary', 'textarea' ),
				'_ucp_study_area_overview' => self::field( 'Study-area overview', 'textarea' ),
				'_ucp_seo_title'           => self::field( 'SEO title' ),
				'_ucp_seo_description'     => self::field( 'SEO description', 'textarea' ),
			),
			'ucp_activity'    => array(
				'_ucp_start_date'          => self::field( 'Start date', 'date', 'string', '', 'sanitize_date' ),
				'_ucp_end_date'            => self::field( 'End date', 'date', 'string', '', 'sanitize_date' ),
				'_ucp_media_notes'         => self::array_field( 'Image text notes', 'One note per image: alternative text, caption, and credit. Media files are not included in this prefill.' ),
				'_ucp_ongoing'             => self::field( 'Ongoing programme', 'checkbox', 'boolean', false, 'sanitize_boolean' ),
				'_ucp_location'            => self::field( 'Location / field site', 'study_site_location_select' ),
				'_ucp_activity_phases'     => self::activity_phase_array_field(),
				'_ucp_gallery_ids'         => self::typed_id_array_field( 'Gallery', 'gallery', 'sanitize_image_id_array' ),
				'_ucp_related_gallery_ids' => self::typed_id_array_field( 'Reusable galleries', 'gallery_select', 'sanitize_gallery_id_array' ),
				'_ucp_related_team_ids'    => self::typed_id_array_field( 'Team members', 'team_select', 'sanitize_team_id_array' ),
				'_ucp_related_partner_ids' => self::typed_id_array_field( 'Partners', 'partner_multi_select', 'sanitize_partner_id_array' ),
				'_ucp_related_site_ids'    => self::typed_id_array_field( 'Study sites', 'study_site_select', 'sanitize_study_site_id_array' ),
				'_ucp_display_order'       => self::field( 'Display order', 'number', 'integer', 0, 'sanitize_integer', 'min="0"' ),
				'_ucp_featured'            => self::field( 'Featured activity', 'checkbox', 'boolean', false, 'sanitize_boolean' ),
				'_ucp_citizen_science_category' => self::field( 'Citizens & Science category', 'select', 'string', '', 'sanitize_citizen_science_category', '', self::citizen_science_categories() ),
				'_ucp_video_url'           => self::field( 'Lead / activity video URL', 'url', 'string', '', 'sanitize_url' ),
				'_ucp_latitude'            => self::field( 'Latitude', 'number', 'number', null, 'sanitize_latitude', 'step="any"' ),
				'_ucp_longitude'           => self::field( 'Longitude', 'number', 'number', null, 'sanitize_longitude', 'step="any"' ),
				'_ucp_activity_date'       => self::legacy_field( 'Activity date', 'date', 'string', '', 'sanitize_date' ),
			),
			'ucp_publication' => array(
				'_ucp_author_display'   => self::field( 'Authors' ),
				'_ucp_publication_date' => self::field( 'Publication date', 'date', 'string', '', 'sanitize_date' ),
				'_ucp_publication_year' => self::field( 'Publication year', 'number', 'integer', 0, 'sanitize_publication_year', 'min="1900" max="2100"' ),
				'_ucp_publication_type' => self::field( 'Publication type', 'select', 'string', 'other', 'sanitize_publication_type', '', self::publication_types() ),
				'_ucp_journal'          => self::field( 'Journal / publisher' ),
				'_ucp_doi_url'          => self::field( 'DOI URL', 'url', 'string', '', 'sanitize_url' ),
				'_ucp_pdf_attachment_id' => self::field( 'PDF attachment ID', 'number', 'integer', 0, 'sanitize_integer' ),
				'_ucp_pdf_url'          => self::field( 'External PDF URL', 'url', 'string', '', 'sanitize_url' ),
				'_ucp_related_team_ids' => self::id_array_field( 'Related team-member IDs' ),
				'_ucp_featured'         => self::field( 'Featured publication', 'checkbox', 'boolean', false, 'sanitize_boolean' ),
			),
			'ucp_team'        => array(
				'_ucp_role'                      => self::field( 'Project role / title' ),
				'_ucp_institutional_affiliation' => self::field( 'Institutional affiliation' ),
				'_ucp_media_notes'               => self::array_field( 'Image text notes', 'One note per image: alternative text, caption, and credit. Media files are not included in this prefill.' ),
				'_ucp_selected_publications'     => self::publication_array_field(),
				'_ucp_related_publication_ids'   => self::publication_id_array_field(),
				'_ucp_orcid_url'                  => self::field( 'ORCID iD', 'url', 'string', '', 'sanitize_url' ),
				'_ucp_google_scholar_url'         => self::field( 'Google Scholar profile', 'url', 'string', '', 'sanitize_url' ),
				'_ucp_researchgate_url'           => self::field( 'ResearchGate profile', 'url', 'string', '', 'sanitize_url' ),
				'_ucp_portfolio_url'              => self::field( 'Portfolio / media profile', 'url', 'string', '', 'sanitize_url' ),
				'_ucp_linkedin_url'               => self::field( 'LinkedIn profile', 'url', 'string', '', 'sanitize_url' ),
				'_ucp_public_email'               => self::field( 'Public email', 'email', 'string', '', 'sanitize_email_value' ),
				'_ucp_show_email'                 => self::field( 'Show email publicly', 'checkbox', 'boolean', false, 'sanitize_boolean' ),
				'_ucp_display_order'              => self::field( 'Display order', 'number', 'integer', 0, 'sanitize_integer' ),
				'_ucp_partner_id'                 => self::legacy_field( 'Institution / partner', 'partner_select', 'integer', 0, 'sanitize_integer' ),
				'_ucp_profile_url'                => self::legacy_field( 'Profile URL', 'url', 'string', '', 'sanitize_url' ),
				'_ucp_additional_links'           => self::legacy_array_field( 'Additional links', 'sanitize_url_array' ),
			),
			'ucp_partner'     => array(
				'_ucp_partner_type' => self::field( 'Partner type', 'select', 'string', 'institutional', 'sanitize_partner_type', '', self::partner_types() ),
				'_ucp_media_notes' => self::array_field( 'Image text notes', 'One note per image: alternative text, caption, and credit. Media files are not included in this prefill.' ),
				'_ucp_media_id'     => self::field( 'Logo', 'media', 'integer', 0, 'sanitize_integer' ),
				'_ucp_project_role' => self::field( 'Role in the project', 'textarea' ),
				'_ucp_about'        => self::field( 'About the institution', 'textarea' ),
				'_ucp_website_url'  => self::field( 'Website or profile URL', 'url', 'string', '', 'sanitize_url' ),
			),
			'ucp_study_site'  => array(
				'_ucp_location_name'       => self::field( 'Location', 'text', 'string', '', 'sanitize_text', '', array() ),
				'_ucp_site_category'       => self::field( 'Site category' ),
				'_ucp_media_notes'         => self::array_field( 'Image text notes', 'One note per image: alternative text, caption, and credit. Media files are not included in this prefill.' ),
				'_ucp_latitude'            => self::field( 'Latitude', 'number', 'number', null, 'sanitize_latitude', 'step="any"' ),
				'_ucp_longitude'           => self::field( 'Longitude', 'number', 'number', null, 'sanitize_longitude', 'step="any"' ),
				'_ucp_coordinates_verified' => self::field( 'Coordinates verified', 'checkbox', 'boolean', false, 'sanitize_boolean' ),
				'_ucp_gallery_ids'         => self::typed_id_array_field( 'Gallery images', 'gallery', 'sanitize_image_id_array' ),
				'_ucp_related_gallery_ids' => self::typed_id_array_field( 'Reusable galleries', 'gallery_select', 'sanitize_gallery_id_array' ),
				'_ucp_related_activity_ids' => self::typed_id_array_field( 'Related activities', 'activity_select', 'sanitize_activity_id_array' ),
			),
			'ucp_field_story' => array(
				'_ucp_media_notes'       => self::array_field( 'Image text notes', 'One note per image: alternative text, caption, and credit. Media files are not included in this prefill.' ),
				'_ucp_gallery_ids'       => self::typed_id_array_field( 'Gallery', 'gallery', 'sanitize_image_id_array' ),
				'_ucp_related_gallery_ids' => self::typed_id_array_field( 'Reusable galleries', 'gallery_select', 'sanitize_gallery_id_array' ),
				'_ucp_story_lenses'      => self::story_lens_array_field(),
				'_ucp_location'          => self::field( 'Location / field site', 'text', 'string', 'Kitengela, Kenya', 'sanitize_text' ),
				'_ucp_audio_attachment_id' => self::field( 'Field audio file', 'number', 'integer', 0, 'sanitize_integer' ),
				'_ucp_audio_transcript'  => self::field( 'Audio transcript / caption', 'textarea', 'string', '', 'sanitize_textarea' ),
				'_ucp_video_url'         => self::field( 'Geolocated video URL', 'url', 'string', '', 'sanitize_url' ),
				'_ucp_latitude'          => self::field( 'Latitude', 'number', 'number', null, 'sanitize_latitude', 'step="any"' ),
				'_ucp_longitude'         => self::field( 'Longitude', 'number', 'number', null, 'sanitize_longitude', 'step="any"' ),
				'_ucp_creator_credit'    => self::field( 'Photographer / creator credit' ),
				'_ucp_closing_statement' => self::field( 'Closing statement', 'textarea' ),
				'_ucp_related_site_ids'  => self::typed_id_array_field( 'Study sites', 'study_site_select', 'sanitize_study_site_id_array' ),
				'_ucp_related_team_ids'  => self::typed_id_array_field( 'Team members', 'team_select', 'sanitize_team_id_array' ),
				'_ucp_related_activity_ids' => self::typed_id_array_field( 'Activities', 'activity_select', 'sanitize_activity_id_array' ),
				'_ucp_featured'          => self::field( 'Feature on homepage', 'checkbox', 'boolean', false, 'sanitize_boolean' ),
				'_ucp_display_order'     => self::field( 'Display order', 'number', 'integer', 0, 'sanitize_nonnegative_integer', 'min="0"' ),
			),
		);
	}

	public static function publication_types() {
		return array(
			'journal-article'  => 'Journal article',
			'book-chapter'     => 'Book chapter',
			'report'           => 'Report',
			'working-paper'    => 'Working paper',
			'policy-brief'     => 'Policy brief',
			'conference-paper' => 'Conference paper',
			'other'            => 'Other',
		);
	}

	public static function partner_types() {
		return array(
			'institutional' => 'Institutional',
			'individual'    => 'Individual',
		);
	}

	public static function citizen_science_categories() {
		return array(
			''                         => 'Select sub-category',
			'school-workshop'          => 'School Workshop',
			'participatory-sampling'   => 'Participatory Air/Water/Soil Sampling',
			'dialogue-science-society' => 'Dialogue Science Society',
			'artistic-approaches'      => 'Artistic Approaches',
		);
	}

	private static function field( $label, $input = 'text', $type = 'string', $default = '', $sanitize = 'sanitize_text', $attributes = '', $options = array() ) {
		return compact( 'label', 'input', 'type', 'default', 'sanitize', 'attributes', 'options' );
	}

	private static function array_field( $label, $description = '', $sanitize = 'sanitize_text_array' ) {
		$field                = self::field( $label, 'lines', 'array', array(), $sanitize );
		$field['description'] = $description;
		$field['items_type']  = 'string';
		return $field;
	}

	private static function id_array_field( $label, $input = 'ids' ) {
		$field                = self::array_field( $label, 'Comma-separated WordPress IDs.', 'sanitize_id_array' );
		$field['input']       = $input;
		$field['items_type']  = 'integer';
		return $field;
	}

	private static function publication_array_field() {
		$field                 = self::field( 'Selected publications', 'publications', 'array', array(), 'sanitize_publications' );
		$field['items_type']   = 'object';
		$field['items_schema'] = array(
			'type'                 => 'object',
			'additionalProperties' => false,
			'properties'           => array(
				'title'    => array( 'type' => 'string' ),
				'citation' => array( 'type' => 'string' ),
				'year'     => array( 'type' => array( 'integer', 'null' ) ),
				'url'      => array( 'type' => 'string', 'format' => 'uri' ),
			),
		);
		return $field;
	}

	private static function publication_id_array_field() {
		$field             = self::id_array_field( 'Related CMS publications', 'publication_select' );
		$field['sanitize'] = 'sanitize_publication_id_array';
		return $field;
	}

	private static function activity_phase_array_field() {
		$field                 = self::field( 'Programme phases', 'activity_phases', 'array', array(), 'sanitize_activity_phases' );
		$field['items_type']   = 'object';
		$field['items_schema'] = array(
			'type'                 => 'object',
			'additionalProperties' => false,
			'properties'           => array(
				'title'     => array( 'type' => 'string' ),
				'startDate' => array( 'type' => 'string' ),
				'endDate'   => array( 'type' => 'string' ),
				'ongoing'   => array( 'type' => 'boolean' ),
				'summary'   => array( 'type' => 'string' ),
				'imageId'   => array( 'type' => 'integer' ),
			),
		);
		return $field;
	}

	private static function story_lens_array_field() {
		$field                 = self::field( 'Research lenses', 'story_lenses', 'array', array(), 'sanitize_story_lenses' );
		$field['items_type']   = 'object';
		$field['items_schema'] = array(
			'type'                 => 'object',
			'additionalProperties' => false,
			'properties'           => array(
				'title'       => array( 'type' => 'string' ),
				'description' => array( 'type' => 'string' ),
			),
		);
		return $field;
	}

	private static function visual_sections_array_field() {
		$field                 = self::field( 'Ordered visual sections', 'visual_sections', 'array', array(), 'sanitize_visual_sections' );
		$field['items_type']   = 'object';
		$field['items_schema'] = array(
			'type'                 => 'object',
			'additionalProperties' => true,
			'properties'           => array(
				'id'           => array( 'type' => 'string' ),
				'eyebrow'      => array( 'type' => 'string' ),
				'heading'      => array( 'type' => 'string' ),
				'subheading'   => array( 'type' => 'string' ),
				'introduction' => array( 'type' => 'string' ),
				'body'         => array( 'type' => 'string' ),
				'quote'        => array( 'type' => 'string' ),
				'layout'       => array( 'type' => 'string' ),
				'hidden'       => array( 'type' => 'boolean' ),
				'galleryIds'   => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
				'cards'        => array( 'type' => 'array' ),
			),
		);
		return $field;
	}

	private static function typed_id_array_field( $label, $input, $sanitize ) {
		$field             = self::id_array_field( $label, $input );
		$field['sanitize'] = $sanitize;
		return $field;
	}

	private static function legacy_field( $label, $input, $type, $default, $sanitize ) {
		$field          = self::field( $label, $input, $type, $default, $sanitize );
		$field['legacy'] = true;
		return $field;
	}

	private static function legacy_array_field( $label, $sanitize ) {
		$field           = self::array_field( $label, '', $sanitize );
		$field['legacy'] = true;
		return $field;
	}

	private static function rest_schema( $field ) {
		if ( 'array' !== $field['type'] ) {
			return true;
		}

		return array(
			'schema' => array(
				'type'  => 'array',
				'items' => isset( $field['items_schema'] ) ? $field['items_schema'] : array( 'type' => $field['items_type'] ),
			),
		);
	}

	public static function sanitize_text( $value ) {
		return sanitize_text_field( $value );
	}

	public static function sanitize_textarea( $value ) {
		return sanitize_textarea_field( $value );
	}

	public static function sanitize_url( $value ) {
		return esc_url_raw( $value );
	}

	public static function sanitize_relative_or_url( $value ) {
		$value = trim( sanitize_text_field( (string) $value ) );
		if ( '' === $value ) {
			return '';
		}
		if ( '/' === substr( $value, 0, 1 ) || '#' === substr( $value, 0, 1 ) ) {
			return preg_replace( '/[^A-Za-z0-9\/_\-#\?=&.%]/', '', $value );
		}
		return esc_url_raw( $value );
	}

	public static function sanitize_visual_sections( $value ) {
		if ( is_string( $value ) && '' !== trim( $value ) ) {
			$decoded = json_decode( $value, true );
			if ( is_array( $decoded ) ) {
				$value = $decoded;
			}
		}
		if ( ! is_array( $value ) ) {
			return array();
		}

		$allowed_layouts = array( 'narrative', 'objectives', 'pillars', 'gallery-2', 'gallery-3', 'gallery-4' );
		$sections        = array();

		foreach ( $value as $index => $section ) {
			if ( ! is_array( $section ) ) {
				continue;
			}
			$heading = sanitize_text_field( isset( $section['heading'] ) ? $section['heading'] : '' );
			$body    = isset( $section['body'] ) ? wp_kses_post( $section['body'] ) : '';
			$quote   = sanitize_textarea_field( isset( $section['quote'] ) ? $section['quote'] : '' );
			$cards   = array();
			if ( isset( $section['cards'] ) && is_array( $section['cards'] ) ) {
				foreach ( $section['cards'] as $card ) {
					if ( ! is_array( $card ) ) {
						continue;
					}
					$card_title  = sanitize_text_field( isset( $card['title'] ) ? $card['title'] : '' );
					$card_detail = sanitize_textarea_field( isset( $card['detail'] ) ? $card['detail'] : '' );
					if ( '' === $card_title && '' === $card_detail ) {
						continue;
					}
					$cards[] = array(
						'code'   => sanitize_text_field( isset( $card['code'] ) ? $card['code'] : '' ),
						'tag'    => sanitize_text_field( isset( $card['tag'] ) ? $card['tag'] : '' ),
						'value'  => sanitize_text_field( isset( $card['value'] ) ? $card['value'] : '' ),
						'title'  => $card_title,
						'detail' => $card_detail,
						'color'  => sanitize_text_field( isset( $card['color'] ) ? $card['color'] : '' ),
					);
				}
			}

			$gallery_ids = isset( $section['galleryIds'] ) ? self::sanitize_image_id_array( $section['galleryIds'] ) : array();
			if ( '' === $heading && '' === trim( wp_strip_all_tags( $body ) ) && empty( $cards ) && empty( $gallery_ids ) ) {
				continue;
			}

			$raw_id = isset( $section['id'] ) && '' !== trim( (string) $section['id'] )
				? sanitize_title( $section['id'] )
				: ( $heading ? sanitize_title( $heading ) : 'section-' . ( $index + 1 ) );
			$layout = isset( $section['layout'] ) ? sanitize_key( $section['layout'] ) : 'narrative';
			if ( ! in_array( $layout, $allowed_layouts, true ) ) {
				$layout = 'narrative';
			}

			$sections[] = array(
				'id'           => $raw_id,
				'eyebrow'      => sanitize_text_field( isset( $section['eyebrow'] ) ? $section['eyebrow'] : '' ),
				'heading'      => $heading,
				'subheading'   => sanitize_text_field( isset( $section['subheading'] ) ? $section['subheading'] : '' ),
				'introduction' => sanitize_textarea_field( isset( $section['introduction'] ) ? $section['introduction'] : '' ),
				'body'         => $body,
				'quote'        => $quote,
				'layout'       => $layout,
				'hidden'       => self::sanitize_boolean( isset( $section['hidden'] ) ? $section['hidden'] : false ),
				'galleryIds'   => $gallery_ids,
				'cards'        => $cards,
			);
		}

		return $sections;
	}

	public static function sanitize_email_value( $value ) {
		return sanitize_email( $value );
	}

	public static function sanitize_integer( $value ) {
		return absint( $value );
	}

	public static function sanitize_nonnegative_integer( $value ) {
		return is_numeric( $value ) && (int) $value >= 0 ? (int) $value : 0;
	}

	public static function sanitize_boolean( $value ) {
		return filter_var( $value, FILTER_VALIDATE_BOOLEAN );
	}

	public static function sanitize_date( $value ) {
		$value = sanitize_text_field( $value );
		$date  = DateTime::createFromFormat( '!Y-m-d', $value );
		return $date && $date->format( 'Y-m-d' ) === $value ? $value : '';
	}

	public static function sanitize_latitude( $value ) {
		return self::sanitize_coordinate( $value, -90, 90 );
	}

	public static function sanitize_longitude( $value ) {
		return self::sanitize_coordinate( $value, -180, 180 );
	}

	private static function sanitize_coordinate( $value, $minimum, $maximum ) {
		if ( '' === $value || null === $value || ! is_numeric( $value ) ) {
			return null;
		}
		$value = (float) $value;
		return $value >= $minimum && $value <= $maximum ? $value : null;
	}

	public static function sanitize_text_array( $value ) {
		return self::sanitize_array( $value, 'sanitize_text_field' );
	}

	public static function sanitize_url_array( $value ) {
		return self::sanitize_array( $value, 'esc_url_raw' );
	}

	public static function sanitize_id_array( $value ) {
		$values = is_array( $value ) ? $value : preg_split( '/[\s,]+/', (string) $value );
		$values = array_filter( array_map( 'absint', $values ) );
		return array_values( array_unique( $values ) );
	}

	public static function sanitize_publication_id_array( $value ) {
		return array_values(
			array_filter(
				self::sanitize_id_array( $value ),
				function ( $post_id ) {
					return 'ucp_publication' === get_post_type( $post_id );
				}
			)
		);
	}

	public static function sanitize_publications( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$publications = array();
		$maximum_year = (int) gmdate( 'Y' ) + 1;
		foreach ( $value as $publication ) {
			if ( ! is_array( $publication ) ) {
				continue;
			}

			$title = sanitize_text_field( isset( $publication['title'] ) ? $publication['title'] : '' );
			if ( '' === $title ) {
				continue;
			}

			$year = isset( $publication['year'] ) ? absint( $publication['year'] ) : 0;
			$publications[] = array(
				'title'    => $title,
				'citation' => sanitize_textarea_field( isset( $publication['citation'] ) ? $publication['citation'] : '' ),
				'year'     => $year >= 1000 && $year <= $maximum_year ? $year : null,
				'url'      => esc_url_raw( isset( $publication['url'] ) ? $publication['url'] : '' ),
			);
		}

		return $publications;
	}

	public static function sanitize_activity_phases( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$phases = array();
		foreach ( $value as $phase ) {
			if ( ! is_array( $phase ) ) {
				continue;
			}

			$title = sanitize_text_field( isset( $phase['title'] ) ? $phase['title'] : '' );
			if ( '' === $title ) {
				continue;
			}

			$start_date = self::sanitize_date( isset( $phase['startDate'] ) ? $phase['startDate'] : '' );
			$end_date   = self::sanitize_date( isset( $phase['endDate'] ) ? $phase['endDate'] : '' );
			$ongoing    = self::sanitize_boolean( isset( $phase['ongoing'] ) ? $phase['ongoing'] : false );
			if ( $ongoing || ( $start_date && $end_date && $end_date < $start_date ) ) {
				$end_date = '';
			}

			$image_id = isset( $phase['imageId'] ) ? absint( $phase['imageId'] ) : 0;
			$phases[] = array(
				'title'     => $title,
				'startDate' => $start_date,
				'endDate'   => $end_date,
				'ongoing'   => $ongoing,
				'summary'   => sanitize_textarea_field( isset( $phase['summary'] ) ? $phase['summary'] : '' ),
				'imageId'   => $image_id && wp_attachment_is_image( $image_id ) ? $image_id : 0,
			);
		}

		return $phases;
	}

	public static function sanitize_story_lenses( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$lenses = array();
		foreach ( $value as $lens ) {
			if ( ! is_array( $lens ) ) {
				continue;
			}
			$title = sanitize_text_field( isset( $lens['title'] ) ? $lens['title'] : '' );
			if ( '' === $title ) {
				continue;
			}
			$lenses[] = array(
				'title'       => $title,
				'description' => sanitize_textarea_field( isset( $lens['description'] ) ? $lens['description'] : '' ),
			);
		}
		return $lenses;
	}

	public static function sanitize_image_id_array( $value ) {
		return array_values( array_filter( self::sanitize_id_array( $value ), 'wp_attachment_is_image' ) );
	}

	public static function sanitize_team_id_array( $value ) {
		return self::sanitize_post_type_id_array( $value, 'ucp_team' );
	}

	public static function sanitize_partner_id_array( $value ) {
		return self::sanitize_post_type_id_array( $value, 'ucp_partner' );
	}

	public static function sanitize_study_site_id_array( $value ) {
		return self::sanitize_post_type_id_array( $value, 'ucp_study_site' );
	}

	public static function sanitize_activity_id_array( $value ) {
		return self::sanitize_post_type_id_array( $value, 'ucp_activity' );
	}

	public static function sanitize_field_story_id_array( $value ) {
		return self::sanitize_post_type_id_array( $value, 'ucp_field_story' );
	}

	public static function sanitize_gallery_id_array( $value ) {
		return self::sanitize_post_type_id_array( $value, 'ucp_gallery' );
	}

	public static function sanitize_publication_type( $value ) {
		$value = sanitize_key( $value );
		return array_key_exists( $value, self::publication_types() ) ? $value : 'other';
	}

	public static function sanitize_partner_type( $value ) {
		$value = sanitize_key( $value );
		return array_key_exists( $value, self::partner_types() ) ? $value : 'institutional';
	}

	public static function sanitize_citizen_science_category( $value ) {
		$value = sanitize_key( $value );
		return array_key_exists( $value, self::citizen_science_categories() ) ? $value : '';
	}

	public static function sanitize_publication_year( $value ) {
		$year = absint( $value );
		$max  = (int) gmdate( 'Y' ) + 2;
		return $year >= 1900 && $year <= $max ? $year : 0;
	}

	private static function sanitize_array( $value, $callback ) {
		$values = is_array( $value ) ? $value : preg_split( '/\r\n|\r|\n/', (string) $value );
		$values = array_filter( array_map( $callback, $values ) );
		return array_values( array_unique( $values ) );
	}

	private static function sanitize_post_type_id_array( $value, $post_type ) {
		return array_values(
			array_filter(
				self::sanitize_id_array( $value ),
				function ( $post_id ) use ( $post_type ) {
					return $post_type === get_post_type( $post_id );
				}
			)
		);
	}
}