<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UrbanCareProject_Prefill {
	const VERSION_OPTION = 'ucp_content_prefill_version';
	const VERSION = '1';
	const ERROR_OPTION = 'ucp_content_prefill_errors';
	const SOURCE_KEY_META = '_ucp_prefill_source_key';
	const COMPLETE_META = '_ucp_prefill_complete';
	const PROJECT_COMPLETE_META = '_ucp_prefill_project_complete';
	const PROJECT_REVISION_META = '_ucp_prefill_project_revision_id';

	public function maybe_seed() {
		if ( self::VERSION === get_option( self::VERSION_OPTION, '' ) ) {
			return;
		}

		$this->seed();
	}

	public function seed() {
		if ( self::VERSION === get_option( self::VERSION_OPTION, '' ) ) {
			return true;
		}

		$data = require URBANCAREPROJECT_PATH . 'includes/content/prefill-data.php';
		if ( ! is_array( $data ) ) {
			$this->save_errors(
				array(
					array(
						'source_key' => 'prefill-data',
						'message'    => __( 'The prefill snapshot is invalid.', 'urbancareproject' ),
					),
				)
			);
			return false;
		}

		$project_id = UrbanCareProject_Seeder::canonical_project_id();
		$errors     = array();
		if ( $project_id ) {
			$this->seed_project( $data['project'], $project_id, $errors );
		} else {
			$errors[] = array(
				'source_key' => 'ucp_project:urban-care-here',
				'message'    => __( 'The canonical Project record was not found.', 'urbancareproject' ),
			);
		}

		$records = $this->build_records( $data );
		$post_ids = array(
			'ucp_project:urban-care-here' => $project_id,
		);
		$pending = array();

		foreach ( $records as $record ) {
			$seed_result = $this->seed_record( $record, $errors );
			$post_id     = $seed_result ? $seed_result['post_id'] : 0;
			if ( $post_id ) {
				$post_ids[ $record['source_key'] ] = $post_id;
				if ( empty( $seed_result['complete'] ) ) {
					$pending[ $record['source_key'] ] = $record;
				}
			}
		}

		foreach ( $pending as $source_key => $record ) {
			$post_id = $post_ids[ $source_key ];
			$this->seed_relations( $post_id, $record, $post_ids, $errors );
			if ( ! $this->has_source_error( $source_key, $errors ) ) {
				update_post_meta( $post_id, self::COMPLETE_META, self::VERSION );
			}
		}

		if ( $errors ) {
			$this->save_errors( $errors );
			return false;
		}

		update_option( self::VERSION_OPTION, self::VERSION, false );
		delete_option( self::ERROR_OPTION );
		return true;
	}

	public function admin_notice() {
		$errors = get_option( self::ERROR_OPTION, array() );
		if ( ! current_user_can( 'manage_options' ) || ! is_array( $errors ) || ! $errors ) {
			return;
		}
		?>
		<div class="notice notice-error">
			<p><strong><?php esc_html_e( 'Urban Care content prefill is incomplete.', 'urbancareproject' ); ?></strong></p>
			<ul>
				<?php foreach ( $errors as $error ) : ?>
					<li><?php echo esc_html( $error['source_key'] . ': ' . $error['message'] ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p><?php esc_html_e( 'The plugin will retry the incomplete prefill on a later admin request.', 'urbancareproject' ); ?></p>
		</div>
		<?php
	}

	private function seed_project( $project, $project_id, &$errors ) {
		if ( self::VERSION === get_post_meta( $project_id, self::PROJECT_COMPLETE_META, true ) ) {
			return;
		}

		$revision_id = absint( get_post_meta( $project_id, self::PROJECT_REVISION_META, true ) );
		if ( ! $revision_id ) {
			$revision_id = wp_save_post_revision( $project_id );
			if ( is_wp_error( $revision_id ) || ! $revision_id ) {
				$errors[] = array(
					'source_key' => 'ucp_project:urban-care-here',
					'message'    => __( 'A revision of the existing Project could not be created.', 'urbancareproject' ),
				);
				return;
			}
			update_post_meta( $project_id, self::PROJECT_REVISION_META, absint( $revision_id ) );
		}

		$updated = wp_update_post(
			array(
				'ID'           => $project_id,
				'post_title'   => $project['heroTitle'],
				'post_excerpt' => $project['heroIntroduction'],
				'post_content' => $this->project_content( $project ),
			),
			true
		);
		if ( is_wp_error( $updated ) || ! $updated ) {
			$errors[] = array(
				'source_key' => 'ucp_project:urban-care-here',
				'message'    => is_wp_error( $updated ) ? $updated->get_error_message() : __( 'The Project content could not be updated.', 'urbancareproject' ),
			);
			return;
		}

		$metadata = array(
			'_ucp_hero_eyebrow'        => $project['heroEyebrow'],
			'_ucp_media_notes'         => $this->media_notes( $project ),
			'_ucp_objectives'          => $project['objectives'],
			'_ucp_methodology_summary' => $project['methodsIntroduction'],
			'_ucp_study_area_overview' => $project['sitesIntroduction'],
			'_ucp_seo_title'           => $project['seoTitle'],
			'_ucp_seo_description'     => $project['seoDescription'],
		);
		$this->write_metadata( $project_id, 'ucp_project', $metadata, 'ucp_project:urban-care-here', $errors );
		if ( ! $this->has_source_error( 'ucp_project:urban-care-here', $errors ) ) {
			update_post_meta( $project_id, self::PROJECT_COMPLETE_META, self::VERSION );
		}
	}

	private function build_records( $data ) {
		$records = array();
		$home    = $data['home'];
		$records[] = $this->record(
			'ucp_page',
			'home',
			$home['heroTitle'],
			$home['heroIntroduction'],
			$this->home_content( $home ),
			array(
				'_ucp_hero_eyebrow'   => $home['heroEyebrow'],
				'_ucp_hero_cta_label' => $home['heroCtaLabel'],
				'_ucp_section_summaries' => array(
					$home['summaryText'],
					$home['aboutHeading'],
					$home['featuredIntroduction'],
					$home['observatoryDescription'],
				),
				'_ucp_media_notes' => $this->merge_media_notes(
					$this->media_notes( $home ),
					$this->media_notes( $data['homeHeroSlides'], __( 'Hero slide', 'urbancareproject' ) )
				),
			)
		);

		foreach ( $data['editorialPages'] as $page ) {
			$summaries = array();
			foreach ( $page['sections'] as $section ) {
				if ( ! empty( $section['introduction'] ) ) {
					$summaries[] = $section['introduction'];
				}
			}
			$records[] = $this->record(
				'ucp_page',
				$page['slug'],
				$page['heroTitle'],
				$page['heroIntroduction'],
				$this->editorial_content( $page ),
				array(
					'_ucp_hero_eyebrow'      => $page['heroEyebrow'],
					'_ucp_media_notes'       => $this->media_notes( $page ),
					'_ucp_section_summaries' => $summaries,
					'_ucp_seo_title'         => $page['seoTitle'],
					'_ucp_seo_description'   => $page['seoDescription'],
				)
			);
		}

		$records[] = $this->record(
			'ucp_site_content',
			'site-footer',
			__( 'Site Footer', 'urbancareproject' ),
			$data['footer']['introduction'],
			$this->footer_content( $data['footer'] ),
			array()
		);

		foreach ( $data['activities'] as $activity ) {
			$metadata = array(
				'_ucp_start_date'          => isset( $activity['startDate'] ) ? $activity['startDate'] : '',
				'_ucp_end_date'            => isset( $activity['endDate'] ) ? $activity['endDate'] : '',
				'_ucp_ongoing'             => ! empty( $activity['ongoing'] ),
				'_ucp_location'            => isset( $activity['location'] ) ? $activity['location'] : '',
				'_ucp_activity_phases'     => isset( $activity['phases'] ) ? $activity['phases'] : array(),
				'_ucp_display_order'       => isset( $activity['displayOrder'] ) ? $activity['displayOrder'] : 0,
				'_ucp_featured'            => ! empty( $activity['featured'] ),
				'_ucp_media_notes'         => $this->media_notes( $activity ),
			);
			$records[] = $this->record(
				'ucp_activity',
				$activity['slug'],
				$activity['title'],
				$activity['excerpt'],
				$this->paragraphs_content( $activity['body'] ),
				$metadata,
				array(
					'ucp_theme'        => $activity['themes'],
					'ucp_method'       => $activity['methods'],
					'ucp_activity_type' => $activity['activityTypes'],
				),
				$this->relation_map( $activity, array( 'relatedTeam', 'relatedPartners', 'relatedSites' ) )
			);
		}

		foreach ( $data['teamMembers'] as $member ) {
			$profile_links = $this->profile_link_metadata( $member['profileLinks'] );
			$metadata      = array_merge(
				array(
					'_ucp_role'                      => $member['role'],
					'_ucp_institutional_affiliation' => isset( $member['affiliation'] ) ? $member['affiliation'] : '',
					'_ucp_media_notes'               => $this->media_notes( $member ),
					'_ucp_selected_publications'     => $member['selectedPublications'],
					'_ucp_related_publication_ids'   => array(),
					'_ucp_display_order'             => $member['displayOrder'],
					'_ucp_public_email'              => isset( $member['publicEmail'] ) ? $member['publicEmail'] : '',
				),
				$profile_links
			);
			$records[] = $this->record(
				'ucp_team',
				$member['slug'],
				$member['name'],
				$member['excerpt'],
				$this->paragraphs_content( $member['biography'] ),
				$metadata,
				array( 'ucp_theme' => $member['themes'] )
			);
		}

		foreach ( $data['partners'] as $partner ) {
			$records[] = $this->record(
				'ucp_partner',
				$partner['slug'],
				$partner['name'],
				$partner['role'],
				$this->paragraphs_content( array( $partner['about'] ) ),
				array(
					'_ucp_partner_type' => $partner['type'],
					'_ucp_media_notes' => $this->media_notes( $partner ),
					'_ucp_project_role' => $partner['role'],
					'_ucp_about'        => $partner['about'],
					'_ucp_website_url'  => isset( $partner['websiteUrl'] ) ? $partner['websiteUrl'] : '',
				)
			);
		}

		foreach ( $data['studySites'] as $site ) {
			$records[] = $this->record(
				'ucp_study_site',
				$site['slug'],
				$site['title'],
				$site['description'],
				$this->paragraphs_content( array( $site['description'] ) ),
				array(
					'_ucp_location_name' => $site['locationName'],
					'_ucp_site_category' => $site['category'],
					'_ucp_media_notes'  => $this->media_notes( $site ),
				)
			);
		}

		foreach ( $data['fieldStories'] as $story ) {
			$records[] = $this->record(
				'ucp_field_story',
				$story['slug'],
				$story['title'],
				$story['excerpt'],
				$this->rich_content( $story['body'] ),
				array(
					'_ucp_story_lenses'      => $story['lenses'],
					'_ucp_media_notes'       => $this->media_notes( $story ),
					'_ucp_creator_credit'    => isset( $story['creatorCredit'] ) ? $story['creatorCredit'] : '',
					'_ucp_closing_statement' => $story['closingStatement'],
					'_ucp_featured'          => ! empty( $story['featured'] ),
					'_ucp_display_order'     => $story['displayOrder'],
				),
				array(
					'ucp_theme'  => $story['themes'],
					'ucp_method' => $story['methods'],
				),
				$this->relation_map( $story, array( 'relatedSites', 'relatedTeam', 'relatedActivities' ) ),
				isset( $story['publishedAt'] ) ? $story['publishedAt'] : ''
			);
		}

		return $records;
	}

	private function record( $post_type, $slug, $title, $excerpt, $content, $metadata, $taxonomies = array(), $relations = array(), $post_date = '' ) {
		return array(
			'source_key' => $post_type . ':' . $slug,
			'post_type'  => $post_type,
			'slug'       => $slug,
			'title'      => $title,
			'excerpt'    => $excerpt,
			'content'    => $content,
			'metadata'   => $metadata,
			'taxonomies' => $taxonomies,
			'relations'  => $relations,
			'post_date'  => $post_date,
		);
	}

	private function seed_record( $record, &$errors ) {
		$source_key = $record['source_key'];
		$post_id    = $this->find_source_post( $source_key );
		if ( $post_id && self::VERSION === get_post_meta( $post_id, self::COMPLETE_META, true ) ) {
			return array(
				'post_id'  => $post_id,
				'complete' => true,
			);
		}

		if ( ! $post_id ) {
			$post_data = array(
				'post_type'    => $record['post_type'],
				'post_status'  => 'draft',
				'post_name'    => 'prefill-' . sanitize_title( $record['slug'] ),
				'post_title'   => $record['title'],
				'post_excerpt' => $record['excerpt'],
				'post_content' => $record['content'],
				'meta_input'   => array(
					self::SOURCE_KEY_META => $source_key,
				),
			);
			if ( $record['post_date'] ) {
				$timestamp = strtotime( $record['post_date'] );
				if ( $timestamp ) {
					$post_data['post_date'] = gmdate( 'Y-m-d H:i:s', $timestamp );
				}
			}
			$post_id = wp_insert_post( $post_data, true );
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				$errors[] = array(
					'source_key' => $source_key,
					'message'    => is_wp_error( $post_id ) ? $post_id->get_error_message() : __( 'The draft could not be created.', 'urbancareproject' ),
				);
				return false;
			}
			$post_id = absint( $post_id );
		}

		$updated = wp_update_post(
			array(
				'ID'           => $post_id,
				'post_title'   => $record['title'],
				'post_excerpt' => $record['excerpt'],
				'post_content' => $record['content'],
				'post_status'  => 'draft',
			),
			true
		);
		if ( is_wp_error( $updated ) || ! $updated ) {
			$errors[] = array(
				'source_key' => $source_key,
				'message'    => is_wp_error( $updated ) ? $updated->get_error_message() : __( 'The draft content could not be saved.', 'urbancareproject' ),
			);
			return false;
		}

		$this->write_metadata( $post_id, $record['post_type'], $record['metadata'], $source_key, $errors );
		return array(
			'post_id'  => $post_id,
			'complete' => false,
		);
	}

	private function seed_relations( $post_id, $record, $post_ids, &$errors ) {
		foreach ( $record['taxonomies'] as $taxonomy => $terms ) {
			$slugs = array();
			foreach ( $terms as $term ) {
				if ( ! empty( $term['slug'] ) ) {
					$slugs[] = $term['slug'];
				}
			}
			$result = wp_set_object_terms( $post_id, $slugs, $taxonomy );
			if ( is_wp_error( $result ) ) {
				$errors[] = array(
					'source_key' => $record['source_key'],
					'message'    => $result->get_error_message(),
				);
			}
		}

		foreach ( $record['relations'] as $field => $relations ) {
			$ids = array();
			foreach ( $relations as $relation ) {
				$target_key = $relation['type'] . ':' . $relation['slug'];
				if ( empty( $post_ids[ $target_key ] ) ) {
					$errors[] = array(
						'source_key' => $record['source_key'],
						'message'    => sprintf( __( 'Related content %s was not imported.', 'urbancareproject' ), $target_key ),
					);
					continue;
				}
				$ids[] = absint( $post_ids[ $target_key ] );
			}
			$this->write_metadata( $post_id, $record['post_type'], array( $field => $ids ), $record['source_key'], $errors );
		}
	}

	private function write_metadata( $post_id, $post_type, $metadata, $source_key, &$errors ) {
		$all_fields = UrbanCareProject_Metadata::fields();
		$fields     = isset( $all_fields[ $post_type ] ) ? $all_fields[ $post_type ] : array();
		foreach ( $metadata as $key => $value ) {
			if ( ! isset( $fields[ $key ] ) ) {
				$errors[] = array(
					'source_key' => $source_key,
					'message'    => sprintf( __( 'Metadata field %s is not registered for %s.', 'urbancareproject' ), $key, $post_type ),
				);
				continue;
			}

			$sanitizer = array( 'UrbanCareProject_Metadata', $fields[ $key ]['sanitize'] );
			$value     = call_user_func( $sanitizer, $value );
			update_post_meta( $post_id, $key, $value );
			$saved = get_post_meta( $post_id, $key, true );
			$matches = $this->metadata_matches( $fields[ $key ], $saved, $value );
			if ( ! $matches ) {
				$errors[] = array(
					'source_key' => $source_key,
					'message'    => sprintf( __( 'Metadata field %s could not be saved.', 'urbancareproject' ), $key ),
				);
			}
		}
	}

	private function metadata_matches( $field, $saved, $expected ) {
		switch ( $field['type'] ) {
			case 'array':
				return is_array( $saved ) && $saved === $expected;
			case 'boolean':
				return (bool) $saved === (bool) $expected;
			case 'integer':
				return absint( $saved ) === absint( $expected );
			case 'number':
				return is_numeric( $saved ) && is_numeric( $expected ) && (float) $saved === (float) $expected;
			default:
				return (string) $saved === (string) $expected;
		}
	}

	private function find_source_post( $source_key ) {
		$posts = get_posts(
			array(
				'post_type'      => array(
					'ucp_page',
					'ucp_site_content',
					'ucp_activity',
					'ucp_team',
					'ucp_partner',
					'ucp_study_site',
					'ucp_field_story',
				),
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::SOURCE_KEY_META,
				'meta_value'     => $source_key,
			)
		);
		return empty( $posts ) ? 0 : absint( $posts[0] );
	}

	private function relation_map( $record, $fields ) {
		$relations = array();
		$meta_keys = array(
			'relatedTeam'      => '_ucp_related_team_ids',
			'relatedPartners'  => '_ucp_related_partner_ids',
			'relatedSites'     => '_ucp_related_site_ids',
			'relatedActivities' => '_ucp_related_activity_ids',
		);
		foreach ( $fields as $field ) {
			$relations[ $meta_keys[ $field ] ] = isset( $record[ $field ] ) ? $record[ $field ] : array();
		}
		return $relations;
	}

	private function profile_link_metadata( $profile_links ) {
		$fields = array(
			'ORCID'          => '_ucp_orcid_url',
			'Google Scholar' => '_ucp_google_scholar_url',
			'ResearchGate'   => '_ucp_researchgate_url',
			'Portfolio'      => '_ucp_portfolio_url',
			'LinkedIn'       => '_ucp_linkedin_url',
			'Profile'        => '_ucp_profile_url',
		);
		$metadata = array(
			'_ucp_orcid_url'        => '',
			'_ucp_google_scholar_url' => '',
			'_ucp_researchgate_url' => '',
			'_ucp_portfolio_url'    => '',
			'_ucp_linkedin_url'     => '',
			'_ucp_profile_url'      => '',
			'_ucp_additional_links' => array(),
		);
		foreach ( $profile_links as $link ) {
			$label = isset( $link['label'] ) ? $link['label'] : '';
			$url   = isset( $link['url'] ) ? $link['url'] : '';
			if ( isset( $fields[ $label ] ) ) {
				$metadata[ $fields[ $label ] ] = $url;
			} elseif ( $url ) {
				$metadata['_ucp_additional_links'][] = $url;
			}
		}
		return $metadata;
	}

	private function media_notes( $value, $context = '' ) {
		if ( ! is_array( $value ) ) {
			return array();
		}
		if ( array_key_exists( 'alt', $value ) || array_key_exists( 'caption', $value ) || array_key_exists( 'credit', $value ) ) {
			if ( empty( $value['alt'] ) && empty( $value['caption'] ) && empty( $value['credit'] ) ) {
				return array();
			}
			$parts = array();
			if ( $context ) {
				$parts[] = $context;
			}
			if ( ! empty( $value['alt'] ) ) {
				$parts[] = sprintf( __( 'Alt text: %s', 'urbancareproject' ), $value['alt'] );
			}
			if ( ! empty( $value['caption'] ) ) {
				$parts[] = sprintf( __( 'Caption: %s', 'urbancareproject' ), $value['caption'] );
			}
			if ( ! empty( $value['credit'] ) ) {
				$parts[] = sprintf( __( 'Credit: %s', 'urbancareproject' ), $value['credit'] );
			}
			return $parts ? array( implode( ' — ', $parts ) ) : array();
		}

		$notes = array();
		foreach ( $value as $key => $nested ) {
			if ( ! is_array( $nested ) ) {
				continue;
			}
			$label = is_string( $key ) ? ucwords( preg_replace( '/([a-z])([A-Z])/', '$1 $2', str_replace( array( '_', '-' ), ' ', $key ) ) ) : '';
			$label = $context && $label ? $context . ' / ' . $label : ( $label ? $label : $context );
			$notes = array_merge( $notes, $this->media_notes( $nested, $label ) );
		}
		return $this->merge_media_notes( array(), $notes );
	}

	private function merge_media_notes( $first, $second ) {
		$notes = array();
		$seen  = array();
		foreach ( array_merge( $first, $second ) as $note ) {
			$key = preg_replace( '/^.*? — (?=(Alt text:|Caption:|Credit:))/', '', $note );
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$notes[] = $note;
		}
		return $notes;
	}

	private function home_content( $home ) {
		$html  = $this->heading( 2, $home['summaryLabel'] );
		$html .= $this->heading( 3, $home['summaryHeading'] );
		$html .= $this->paragraph( $home['summaryText'] );
		foreach ( $home['researchPillars'] as $pillar ) {
			$html .= $this->heading( 3, $pillar['title'] );
			$html .= $this->paragraph( $pillar['description'] );
		}
		$html .= $this->heading( 2, $home['aboutEyebrow'] );
		$html .= $this->heading( 3, $home['aboutHeading'] );
		$html .= $this->rich_content( $home['aboutBody'] );
		$html .= $this->paragraph( $home['aboutCtaLabel'] );
		$html .= $this->heading( 2, $home['featuredEyebrow'] );
		$html .= $this->heading( 3, $home['featuredHeading'] );
		$html .= $this->paragraph( $home['featuredIntroduction'] );
		if ( ! empty( $home['featuredPublicationType'] ) ) {
			$html .= $this->paragraph( $home['featuredPublicationType'] );
		}
		foreach ( $home['featuredPublications'] as $publication ) {
			$html .= $this->heading( 4, $publication['title'] );
			$html .= $this->paragraph( $publication['abstract'] );
		}
		$html .= $this->heading( 2, $home['observatoryEyebrow'] );
		$html .= $this->heading( 3, $home['observatoryHeading'] );
		$html .= $this->paragraph( $home['observatoryDescription'] );
		$html .= $this->paragraph( $home['mapCaption'] );
		return $html;
	}

	private function project_content( $project ) {
		$html = $this->heading( 2, $project['summaryHeading'] );
		$html .= $this->rich_content( $project['summaryBody'] );
		$html .= $this->heading( 2, $project['objectivesEyebrow'] );
		$html .= $this->heading( 3, $project['objectivesHeading'] );
		$html .= $this->paragraph( $project['objectivesIntroduction'] );
		$html .= $this->list_content( $project['objectives'] );
		$html .= $this->heading( 2, $project['careEyebrow'] );
		$html .= $this->heading( 3, $project['careHeading'] );
		$html .= $this->rich_content( $project['careBody'] );
		if ( ! empty( $project['carePullQuote'] ) ) {
			$html .= '<!-- wp:quote --><blockquote class="wp-block-quote"><p>' . esc_html( $project['carePullQuote'] ) . '</p></blockquote><!-- /wp:quote -->';
		}
		$html .= $this->heading( 2, $project['approachEyebrow'] );
		$html .= $this->heading( 3, $project['approachHeading'] );
		$html .= $this->rich_content( $project['approachBody'] );
		$html .= $this->heading( 2, $project['methodsEyebrow'] );
		$html .= $this->heading( 3, $project['methodsHeading'] );
		$html .= $this->paragraph( $project['methodsIntroduction'] );
		foreach ( $project['methodologies'] as $method ) {
			$html .= $this->heading( 4, $method['code'] . ' — ' . $method['title'] );
			$html .= $this->paragraph( $method['description'] );
		}
		$html .= $this->heading( 2, $project['sitesEyebrow'] );
		$html .= $this->heading( 3, $project['sitesHeading'] );
		$html .= $this->paragraph( $project['sitesIntroduction'] );
		foreach ( $project['studySites'] as $site ) {
			$html .= $this->heading( 4, $site['title'] );
			$html .= $this->paragraph( $site['description'] );
		}
		$html .= $this->heading( 2, $project['closingEyebrow'] );
		$html .= $this->heading( 3, $project['closingHeading'] );
		$html .= $this->paragraph( $project['closingText'] );
		$html .= $this->paragraph( $project['closingCtaLabel'] . ' — ' . $project['closingCtaDestination'] );
		return $html;
	}

	private function editorial_content( $page ) {
		$html = '';
		foreach ( $page['sections'] as $section ) {
			if ( ! empty( $section['eyebrow'] ) ) {
				$html .= $this->paragraph( $section['eyebrow'] );
			}
			$html .= $this->heading( 2, $section['title'] );
			if ( ! empty( $section['introduction'] ) ) {
				$html .= $this->paragraph( $section['introduction'] );
			}
			$html .= $this->rich_content( $section['body'] );
		}
		return $html;
	}

	private function footer_content( $footer ) {
		$html  = $this->paragraph( $footer['eyebrow'] );
		$html .= $this->heading( 2, $footer['heading'] );
		$html .= $this->paragraph( $footer['introduction'] );
		foreach ( $footer['evidence'] as $evidence ) {
			$html .= $this->heading( 3, $evidence['value'] . ' — ' . $evidence['label'] );
			$html .= $this->paragraph( $evidence['detail'] );
		}
		$html .= $this->paragraph( $footer['institutionText'] );
		$html .= $this->paragraph( $footer['copyrightText'] );
		return $html;
	}

	private function paragraphs_content( $paragraphs ) {
		$html = '';
		foreach ( $paragraphs as $paragraph ) {
			$html .= $this->paragraph( $paragraph );
		}
		return $html;
	}

	private function rich_content( $blocks ) {
		$html = '';
		foreach ( $blocks as $block ) {
			$content = isset( $block['content'] ) ? $this->inline_content( $block['content'] ) : '';
			switch ( $block['type'] ) {
				case 'heading':
					$level = absint( $block['level'] );
					$html .= '<!-- wp:heading {"level":' . $level . '} --><h' . $level . ' class="wp-block-heading">' . $content . '</h' . $level . '><!-- /wp:heading -->';
					break;
				case 'blockquote':
					$html .= '<!-- wp:quote --><blockquote class="wp-block-quote"><p>' . $content . '</p></blockquote><!-- /wp:quote -->';
					break;
				case 'list':
					$tag   = 'number' === $block['style'] ? 'ol' : 'ul';
					$attrs = 'ol' === $tag ? ' {"ordered":true}' : '';
					$html .= '<!-- wp:list' . $attrs . ' --><' . $tag . ' class="wp-block-list">';
					foreach ( $block['items'] as $item ) {
						$html .= '<!-- wp:list-item --><li>' . $this->inline_content( $item ) . '</li><!-- /wp:list-item -->';
					}
					$html .= '</' . $tag . '><!-- /wp:list -->';
					break;
				case 'paragraph':
					$html .= $this->paragraph_block( $content );
					break;
			}
		}
		return $html;
	}

	private function inline_content( $inlines ) {
		$html = '';
		foreach ( $inlines as $inline ) {
			$text = esc_html( $inline['text'] );
			foreach ( isset( $inline['marks'] ) ? $inline['marks'] : array() as $mark ) {
				if ( in_array( $mark, array( 'strong', 'em' ), true ) ) {
					$text = '<' . $mark . '>' . $text . '</' . $mark . '>';
				}
			}
			if ( ! empty( $inline['href'] ) ) {
				$text = '<a href="' . esc_url( $inline['href'] ) . '">' . $text . '</a>';
			}
			$html .= $text;
		}
		return $html;
	}

	private function heading( $level, $text ) {
		$level = absint( $level );
		return '<!-- wp:heading {"level":' . $level . '} --><h' . $level . ' class="wp-block-heading">' . esc_html( $text ) . '</h' . $level . '><!-- /wp:heading -->';
	}

	private function paragraph( $text ) {
		return $this->paragraph_block( esc_html( $text ) );
	}

	private function paragraph_block( $content ) {
		return '<!-- wp:paragraph --><p>' . $content . '</p><!-- /wp:paragraph -->';
	}

	private function list_content( $items ) {
		$html = '<!-- wp:list --><ul class="wp-block-list">';
		foreach ( $items as $item ) {
			$html .= '<!-- wp:list-item --><li>' . esc_html( $item ) . '</li><!-- /wp:list-item -->';
		}
		return $html . '</ul><!-- /wp:list -->';
	}

	private function save_errors( $errors ) {
		update_option( self::ERROR_OPTION, $errors, false );
	}

	private function has_source_error( $source_key, $errors ) {
		foreach ( $errors as $error ) {
			if ( $source_key === $error['source_key'] ) {
				return true;
			}
		}
		return false;
	}
}
