<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UrbanCareProject_Seeder {
	const PROJECT_ID_OPTION = 'ucp_canonical_project_id';
	const SEED_VERSION_OPTION = 'ucp_content_seed_version';
	const SEED_VERSION = '6';

	public function seed() {
		$this->seed_terms();
		$this->seed_project();
		$this->seed_pages();
		$this->seed_field_stories();
		update_option( self::SEED_VERSION_OPTION, self::SEED_VERSION, false );
	}

	public function maybe_seed() {
		if ( self::SEED_VERSION !== get_option( self::SEED_VERSION_OPTION, '' ) ) {
			$this->seed();
		}
	}

	public function prevent_additional_project( $maybe_empty, $postarr ) {
		if ( 'ucp_project' !== ( isset( $postarr['post_type'] ) ? $postarr['post_type'] : '' ) ) {
			return $maybe_empty;
		}

		$canonical_id = self::canonical_project_id();
		$post_id      = isset( $postarr['ID'] ) ? absint( $postarr['ID'] ) : 0;
		return $canonical_id && $canonical_id !== $post_id ? true : $maybe_empty;
	}

	public static function canonical_project_id() {
		$project_id = absint( get_option( self::PROJECT_ID_OPTION, 0 ) );
		if ( $project_id && 'ucp_project' === get_post_type( $project_id ) ) {
			return $project_id;
		}

		$projects = get_posts(
			array(
				'post_type'      => 'ucp_project',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		return empty( $projects ) ? 0 : absint( $projects[0] );
	}

	private function seed_terms() {
		$terms = array(
			'ucp_theme' => array(
				'urbanization'         => 'Urbanization and land-use change',
				'environmental-health' => 'Environment and health',
				'biodiversity'         => 'Biodiversity and ecological functions',
				'public-policy'        => 'Public policy and urban planning',
			),
			'ucp_method' => array(
				'remote-sensing'       => 'Remote sensing and spatial analysis',
				'household-surveys'    => 'Household surveys',
				'interviews'           => 'Interviews and qualitative research',
				'pollution-monitoring' => 'Pollution monitoring',
				'ecological-surveys'   => 'Ecological surveys',
				'participatory'        => 'Participatory research',
			),
			'ucp_activity_type' => array(
				'fieldwork'          => 'Fieldwork',
				'workshop'           => 'Workshop',
				'community-meeting'  => 'Community meeting',
				'training'           => 'Training',
				'public-engagement'  => 'Public engagement',
			),
		);

		foreach ( $terms as $taxonomy => $taxonomy_terms ) {
			foreach ( $taxonomy_terms as $slug => $name ) {
				if ( ! term_exists( $slug, $taxonomy ) ) {
					wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
				}
			}
		}
	}

	private function seed_project() {
		$project_id = self::canonical_project_id();
		if ( $project_id ) {
			update_option( self::PROJECT_ID_OPTION, $project_id, false );
			if ( 'publish' !== get_post_status( $project_id ) ) {
				wp_update_post(
					array(
						'ID'          => $project_id,
						'post_status' => 'publish',
					)
				);
			}
			return;
		}

		$project_id = wp_insert_post(
			array(
				'post_type'    => 'ucp_project',
				'post_status'  => 'publish',
				'post_title'   => 'Urban Care Here',
				'post_excerpt' => 'A multidisciplinary and participatory research initiative studying how rapid urban growth transforms land, environments, health, and everyday life, beginning in Kitengela.',
				'post_content' => '<p>Small towns such as Kitengela are growing rapidly in population and area. Agricultural land, pasture, and natural areas are being converted into residential plots, reshaping landscapes, livelihoods, access to services, and patterns of environmental exposure.</p><p>Urban Care brings environmental science, social science, spatial analysis, and public health together at the territorial scale. The project combines long-term research with the knowledge of residents, schools, clinics, NGOs, and public authorities.</p><p>Urban Care approaches care in two connected ways: paying close attention to the conditions that make a place habitable, and acting to maintain those conditions over time.</p>',
			),
			true
		);

		if ( is_wp_error( $project_id ) ) {
			return;
		}

		$metadata = array(
			'_ucp_funding_statement' => 'Urban Care is an international, multidisciplinary research initiative focused on urbanization, environment, health, and everyday life in Kenya.',
			'_ucp_objectives' => array(
				'Build lasting dialogue between science, society, and public policy.',
				'Measure land-use change, access to services, pollution, biodiversity, and ecological functions.',
				'Understand how residents experience environmental change and urbanization-related risks.',
				'Provide open data and tools for evidence-based planning, land governance, and public-health strategies.',
				'Develop indicators, dashboards, and accessible ways of sharing scientific knowledge.',
			),
			'_ucp_methodology_summary' => 'The project combines remote sensing, cadastral and field observation, household surveys, interviews, environmental monitoring, biodiversity inventories, health questionnaires, and participatory research.',
			'_ucp_participation_summary' => 'Residents and neighborhood associations help shape research protocols and field surveys. Schools, clinics, NGOs, and municipal teams contribute to monitoring, health research, and public-policy dialogue.',
			'_ucp_study_area_overview' => 'The first case study follows a gradient across Kitengela from dense central neighborhoods to rapidly subdividing rural edges, including Noonkopir, New Valley, Milimani, Acacia, Enkasiti, and Isinya.',
			'_ucp_seo_description' => 'Discover how Urban Care studies urbanization, environmental change, and health with communities and research partners in Kitengela, Kenya.',
		);

		foreach ( $metadata as $key => $value ) {
			update_post_meta( $project_id, $key, $value );
		}
		update_option( self::PROJECT_ID_OPTION, $project_id, false );
	}

	private function seed_pages() {
		$pages = array(
			'research' => array(
				'title'   => 'Researching urban change as a living system.',
				'excerpt' => 'A multidisciplinary and participatory initiative focused on small towns and peri-urban areas in Kenya, beginning in Kitengela, Kajiado County.',
				'meta'    => array(
					'_ucp_hero_eyebrow'    => 'The Urban CARE project',
					'_ucp_seo_title'       => 'Research | Urban CARE',
					'_ucp_seo_description' => 'Explore Urban CARE\'s complete research context, objectives, methods, work packages, and study sites in Kitengela, Kenya.',
				),
				'content' => '<h2>Context</h2>' .
					'<p>Urban CARE is a multidisciplinary and participatory research initiative focused on small towns and peri-urban areas in Kenya, with a first case study in Kitengela town, Kajiado County. The project is funded by Institut de recherche pour le développement (IRD), the French National Research Institute for Sustainable Development.</p>' .
					'<p>Small towns like Kitengela are experiencing very rapid spatial and demographic growth, accompanied by massive land-use changes. Agricultural lands, pastures, and natural areas are increasingly converted into residential plots, reshaping local landscapes and livelihoods.</p>' .
					'<p>The project is centred on three main themes: urbanization dynamics, environment, and health. It focuses on areas that remain rural yet face strong urban pressure, exploring the future of urban life and the habitability of these rapidly changing landscapes.</p>' .
					'<p>The concept of care draws on geographer Michel Lussault\'s work, who defines it in two ways: to care about, by paying attention to something, and to take care of, by maintaining and managing it sustainably. Urbanization creates living environments where humans, plants, and animals coexist, but these spaces often face serious threats to their habitability.</p>' .
					'<p>Environmental concerns such as biodiversity protection, vegetation preservation, and restoration of permeable soils, wetlands, and watercourses, as well as living conditions and health, are frequently overlooked or inadequately addressed by authorities. The ecological functions of soil, including its biological, hydrological, and climatic roles, are rarely considered in urban planning.</p>' .
					'<p>Most studies of urbanization dynamics are mono-disciplinary and do not consider these processes systemically at the territorial level. They address questions such as access to services, agricultural markets, drivers of land sales, or pollution, but rarely adopt a long-term, longitudinal perspective. Scientific outputs are also often limited to written reports, with little exploration of photography, video, or sound as forms of dissemination.</p>' .
					'<h2>Main objectives</h2>' .
					'<p>Urban CARE adopts a systemic approach to study the specific environments where land-use changes occur, bringing together expertise in environmental sciences, social sciences, and public health. The project actively involves local actors, including residents, schools, health clinics, and NGOs.</p>' .
					'<ul>' .
					'<li>Build science-society and public-policy dialogues.</li>' .
					'<li>Measure environmental transformations, including land-use changes, access to services, pollution in air, water, soil, and dust, biodiversity, and the ecological functions of soils and wetlands in fast-growing urban environments.</li>' .
					'<li>Assess the social dimensions of environmental change and local experiences of urbanization-related risks.</li>' .
					'<li>Provide tools and open-access data to support evidence-based urban planning, land governance, and public-health strategies.</li>' .
					'<li>Develop indicators and dashboards aligned with Sustainable Development Goals 1, 2, 6, 9, and 11 to guide decisions on urban growth, environmental sustainability, and territorial management.</li>' .
					'<li>Develop innovative ways of sharing scientific data.</li>' .
					'</ul>' .
					'<h2>Methodology</h2>' .
					'<p>Quantitative, qualitative, environmental, and spatial approaches are designed to work together.</p>' .
					'<h3>Land cover and land-use changes</h3>' .
					'<p>Spatial analyses integrate remote-sensing data, manual interpretation of Google Earth imagery, and cadastral maps to track land-use changes over time.</p>' .
					'<h3>Land markets and access to services</h3>' .
					'<p>Household surveys use structured questionnaires to analyse access to electricity, water, waste management, and sanitation. Qualitative interviews explore residential mobility, land-market dynamics, and local perceptions of environmental change.</p>' .
					'<h3>Pollution and environmental transformations</h3>' .
					'<p>Environmental quality is measured through targeted monitoring of air, water, and soil. Portable devices assess air pollution across multiple sampling points, while the project also examines surface dust. AERMOD dispersion modelling simulates the spread of pollutants under different conditions. Water analyses address microbial contamination in boreholes and major water bodies, including the Athi River, Kisuju, Green Valley, and Ilkeek Lemedungi. Soil sampling targets quarries, industrial yards, roadside corridors, dumpsites, and residential edges, using composite topsoil samples from 0 to 15 centimetres where atmospheric deposition and surface runoff accumulate.</p>' .
					'<h3>Biodiversity</h3>' .
					'<p>Biodiversity assessments use transect methods to inventory plants and trees, alongside interviews with residents about local ecological knowledge and practices.</p>' .
					'<h3>Human health and environmental interactions</h3>' .
					'<p>Questionnaires collect information on reported pathologies, places of residence, household waste-management practices, and water consumption. In-depth interviews document residents\' daily interactions with environmental hazards and their perceptions, knowledge, and adaptive strategies. Together these approaches provide quantitative and qualitative insight into the health impacts of environmental change.</p>' .
					'<h2>Work packages</h2>' .
					'<p>Research is structured into four complementary work packages.</p>' .
					'<h3>WP1 — Urban dynamics, land-use change, and environmental transformations</h3>' .
					'<p>Analyses land-use changes, spatial expansion, land markets, and environmental transformations through remote sensing, cadastral analysis, and field surveys.</p>' .
					'<h3>WP2 — Environmental pollution, soil functions, and ecological monitoring</h3>' .
					'<p>Quantifies air, water, and soil quality, models pollutant dispersion, and assesses ecological functions and biodiversity in rapidly changing peri-urban environments.</p>' .
					'<h3>WP3 — Public health, lived experience, and risk perception</h3>' .
					'<p>Investigates environmental health risks, disease patterns, lived experiences, and community adaptive strategies through epidemiological surveys and qualitative research.</p>' .
					'<h3>WP4 — Science-society dialogue, open data, and public policy</h3>' .
					'<p>Facilitates co-production of knowledge, open-access tools, and policy dialogues with municipal authorities, community groups, and educational institutions.</p>' .
					'<h2>Study sites</h2>' .
					'<p>Kitengela represents an exceptional setting for investigating the intersection of rapid urbanization, environmental change, and human health. Research sites include Noonkopir, New Valley, Milimani, Acacia, Enkasiti, and Isinya, providing comparative gradients across industrial corridors, community boreholes, school sites, and agricultural zones.</p>',
			),
			'citizen-science' => array(
				'title'   => 'Citizen Science & Community Participation',
				'excerpt' => 'Co-producing environmental and spatial knowledge with residents, schools, clinics, and community associations across Kitengela.',
				'meta'    => array(
					'_ucp_hero_eyebrow'    => 'Participatory observation',
					'_ucp_seo_title'       => 'Citizen Science | Urban CARE',
					'_ucp_seo_description' => 'Explore how Urban CARE works with residents, schools, and communities across Kitengela to produce participatory scientific evidence.',
				),
				'content' => '<h2>Community engagement</h2>' .
					'<p>Urban CARE actively engages residents, neighbourhood associations, and community leaders in research design and environmental observation. Through participatory mapping and community dialogues, residents document local environmental changes, infrastructure challenges, and historical transformations in their neighbourhoods.</p>' .
					'<p>Community walk-throughs and transect walks allow researchers and local participants to jointly examine spatial dynamics, identify local environmental hazards, and share traditional ecological knowledge.</p>' .
					'<h2>Schools and educational initiatives</h2>' .
					'<p>Schools in Kitengela, including Noonkopir Primary School, serve as key monitoring hubs for air quality and weather conditions. Students and teachers participate in environmental science clubs, learning to interpret sensor data and observe local ecological patterns.</p>' .
					'<p>Educational workshops empower youth as environmental ambassadors, bridging classroom science with neighbourhood stewardship and community awareness.</p>' .
					'<h2>Co-produced knowledge and artistic expression</h2>' .
					'<p>Scientific evidence is complemented by visual and sensory methods, including participatory photography exhibitions, video documentation, and soundscape recordings. These creative practices make complex environmental data intuitive, emotional, and accessible to diverse audiences.</p>' .
					'<p>Collaborative storytelling allows residents to articulate their lived experiences, fears, and hopes for Kitengela\'s urban future.</p>' .
					'<h2>Research with measurable consequence</h2>' .
					'<p>Every research package produces actionable findings, community tools, and policy instruments.</p>' .
					'<p>50+ community observers across Kitengela ward documenting environmental and infrastructure conditions.</p>' .
					'<p>12 low-cost air quality sensors hosted in schools, health centres, and community locations across the urban gradient.</p>' .
					'<p>100% open-access spatial datasets, environmental sensor records, and cartographic layers available for local planning.</p>' .
					'<p>4 policy briefs delivered to municipal authorities and county planning departments to guide sustainable territorial governance.</p>',
			),
			'public-policies' => array(
				'title'   => 'Public Policies & Territorial Governance',
				'excerpt' => 'Connecting scientific evidence with municipal planning, environmental regulations, and land-use governance in Kajiado County.',
				'meta'    => array(
					'_ucp_hero_eyebrow'    => 'Evidence for action',
					'_ucp_seo_title'       => 'Public Policies | Urban CARE',
					'_ucp_seo_description' => 'Discover how Urban CARE translates field research and spatial observations into concrete policy instruments for municipal authorities.',
				),
				'content' => '<h2>Institutional framework</h2>' .
					'<p>Urban CARE collaborates directly with the Kitengela Municipality, the County Government of Kajiado, and national regulatory bodies such as NEMA (National Environment Management Authority). The goal is to embed spatial evidence, environmental monitoring, and community inputs directly into urban development frameworks.</p>' .
					'<p>Research findings inform spatial planning documents, infrastructure prioritization, and municipal zoning regulations to protect vulnerable ecosystems, agricultural land, and public health.</p>' .
					'<h2>Dialogue and collaboration</h2>' .
					'<p>Regular policy roundtables, technical workshops, and consultative forums bring together municipal planners, public health officers, environmental experts, and community representatives. These sessions translate empirical research on air quality, groundwater contamination, and land subdivision into shared problem formulations.</p>' .
					'<p>Joint field visits allow policymakers to observe environmental challenges firsthand alongside community members and scientific researchers.</p>' .
					'<h2>Policy briefs and recommendations</h2>' .
					'<p>Urban CARE develops concise, rigorous policy briefs addressing critical urban management challenges in peri-urban Kenya:</p>' .
					'<ul>' .
					'<li>Groundwater safety and microbial protection protocols for community boreholes in dense peri-urban settlements.</li>' .
					'<li>Dust mitigation and industrial buffer zones along major transport corridors and quarries.</li>' .
					'<li>Preservation of permeable soils, seasonal stream corridors, and natural drainage paths to prevent catastrophic flash flooding.</li>' .
					'<li>Participatory land-use planning guidelines balancing urban expansion with food security and pastoral livelihoods.</li>' .
					'</ul>' .
					'<h2>Action agenda</h2>' .
					'<p>A multi-year roadmap for municipal and county authorities to institutionalize environmental monitoring, community-led data collection, and responsive planning in fast-growing towns across Kenya.</p>',
			),
			'observatory' => array(
				'title'   => 'The Urban Health Observatory',
				'excerpt' => 'A spatial research platform connecting study sites, field activities, environmental evidence, and changing landscapes across Kitengela.',
				'meta'    => array(
					'_ucp_hero_eyebrow'    => 'A spatial research platform',
					'_ucp_seo_title'       => 'Observatory | Urban CARE',
					'_ucp_seo_description' => 'Explore the Kitengela study area, Urban CARE research layers, and the complete From the Plot to the Particle field account.',
				),
				'content' => '<h2>Spatial framework</h2>' .
					'<p>The Urban Health Observatory integrates satellite imagery, drone orthomosaics, cadastral boundaries, and on-the-ground environmental observations into an open, interactive spatial platform.</p>' .
					'<p>By mapping the spatial distribution of schools, boreholes, industrial yards, quarries, and residential zones, the observatory reveals the spatial inequalities in exposure to environmental hazards and access to essential urban services.</p>' .
					'<h2>From the Plot to the Particle</h2>' .
					'<p>Our longitudinal spatial narrative connects high-resolution satellite imagery with micro-level field observations. Explore how individual plot subdivisions aggregate into transformative territorial changes, affecting water run-off, air currents, and community well-being.</p>',
			),
			'urban-care-here' => array(
				'title'   => 'Urban Care Here',
				'excerpt' => 'A multidisciplinary and participatory research initiative studying how rapid urban growth transforms land, environments, health, and everyday life, beginning in Kitengela.',
				'meta'    => array(
					'_ucp_hero_eyebrow'    => 'Urbanization, environment and health in Kenya',
					'_ucp_seo_title'       => 'Urban Care Here | Urban CARE',
					'_ucp_seo_description' => 'Discover how Urban Care studies urbanization, environmental change, and health with communities and research partners in Kitengela, Kenya.',
				),
				'content' => '<h2>Understanding change from the ground up</h2>' .
					'<p>Small towns such as Kitengela are growing rapidly in population and area. Agricultural land, pasture, and natural areas are being converted into residential plots, reshaping landscapes, livelihoods, access to services, and patterns of environmental exposure.</p>' .
					'<p>Urban Care brings environmental science, social science, spatial analysis, and public health together at the territorial scale. The project combines long-term research with the knowledge of residents, schools, clinics, NGOs, and public authorities.</p>' .
					'<p>Study areas follow a gradient from dense central neighborhoods to rapidly subdividing rural edges, including Noonkopir, New Valley, Milimani, Acacia, Enkasiti, and Isinya. This allows researchers to compare how roads, settlement, industry, and access to services shape environmental conditions.</p>' .
					'<h2>Project objectives</h2>' .
					'<p>The programme connects measurement, lived experience, public dialogue, and open tools for decision-making.</p>' .
					'<ul>' .
					'<li>Build lasting dialogue between science, society, and public policy.</li>' .
					'<li>Measure land-use change, access to services, air, water and soil pollution, biodiversity, and ecological functions.</li>' .
					'<li>Understand the social dimensions of environmental change and how residents experience urbanization-related risks.</li>' .
					'<li>Provide open data and tools for evidence-based urban planning, land governance, and public-health strategies.</li>' .
					'<li>Develop indicators, dashboards, and new ways of sharing scientific knowledge aligned with the Sustainable Development Goals.</li>' .
					'</ul>' .
					'<h2>Concept of care</h2>' .
					'<p>Urban Care approaches care in two connected ways: paying close attention to the conditions that make a place habitable, and acting to maintain those conditions over time. Clean air and water, living soils, biodiversity, wetlands, public services, and human health are part of the same urban system.</p>' .
					'<blockquote>Habitability is not only planned. It is observed, negotiated, maintained, and shared.</blockquote>' .
					'<h2>Science and society</h2>' .
					'<p>Residents and neighborhood associations help shape research protocols, support field surveys, and connect researchers with local knowledge. Schools host air-quality sensors and science clubs, while clinics, NGOs, and municipal teams contribute to health research and public-policy dialogue.</p>' .
					'<p>Photography, illustration, video, sound, maps, and public forums complement formal scientific publications. These methods make evidence accessible and create space for different accounts of urban change.</p>' .
					'<h2>Research practice</h2>' .
					'<h3>M1 — Land-use change</h3>' .
					'<p>Combine remote sensing, Google Earth imagery, cadastral maps, and field observation to track settlement and land transformation over time.</p>' .
					'<h3>M2 — Land markets and services</h3>' .
					'<p>Use household surveys and interviews to study land transactions, residential mobility, and access to water, sanitation, energy, and waste services.</p>' .
					'<h3>M3 — Pollution monitoring</h3>' .
					'<p>Measure air, surface dust, water, and soil across roads, boreholes, industrial areas, quarries, dumpsites, and residential edges.</p>' .
					'<h3>M4 — Biodiversity</h3>' .
					'<p>Inventory plants and trees through transects and connect ecological observation with residents\' knowledge and practices.</p>' .
					'<h3>M5 — Health and lived experience</h3>' .
					'<p>Combine questionnaires and interviews to connect environmental hazards with reported health, risk perception, and everyday adaptation.</p>',
			),
			'home' => array(
				'title'   => 'Urban CARE',
				'excerpt' => 'Urban Care studies how rapid urban growth, land-use change, and environmental transformation shape health and everyday life in Kenya\'s small towns and peri-urban areas.',
				'meta'    => array(
					'_ucp_hero_eyebrow'    => 'A transdisciplinary observatory on urbanization, environment and health in Kenya',
					'_ucp_hero_cta_label'  => 'Explore the observatory',
					'_ucp_seo_title'       => 'Urban CARE | Urbanization, Environment & Health',
					'_ucp_seo_description' => 'A transdisciplinary observatory on urbanization, environment and health in Kenya.',
				),
				'content' => '<h2>Overview</h2>' .
					'<p>Urban Care studies how rapid urban growth, land-use change, and environmental transformation shape health and everyday life in Kenya\'s small towns and peri-urban areas.</p>' .
					'<p>Environmental scientists, social scientists, and public-health researchers work with residents, schools, clinics, NGOs, and public authorities. Together, they connect long-term field research with photography, video, sound, open data, and practical tools for planning and health.</p>',
			),
		);

		foreach ( $pages as $slug => $definition ) {
			$page = get_page_by_path( $slug, OBJECT, 'ucp_page' );
			if ( ! $page ) {
				$new_id = wp_insert_post(
					array(
						'post_type'    => 'ucp_page',
						'post_status'  => 'publish',
						'post_name'    => $slug,
						'post_title'   => $definition['title'],
						'post_excerpt' => $definition['excerpt'],
						'post_content' => $definition['content'],
					),
					true
				);
				if ( ! is_wp_error( $new_id ) && ! empty( $definition['meta'] ) ) {
					foreach ( $definition['meta'] as $k => $v ) {
						update_post_meta( $new_id, $k, $v );
					}
				}
				continue;
			}

			$update_args  = array( 'ID' => $page->ID );
			$needs_update = false;

			if ( 'publish' !== $page->post_status ) {
				$update_args['post_status'] = 'publish';
				$needs_update = true;
			}

			if ( strlen( trim( $page->post_content ) ) < 250 ) {
				$update_args['post_content'] = $definition['content'];
				if ( empty( $page->post_excerpt ) ) {
					$update_args['post_excerpt'] = $definition['excerpt'];
				}
				$needs_update = true;
			}

			if ( $needs_update ) {
				wp_update_post( $update_args );
			}

			if ( ! empty( $definition['meta'] ) ) {
				foreach ( $definition['meta'] as $k => $v ) {
					if ( ! get_post_meta( $page->ID, $k, true ) ) {
						update_post_meta( $page->ID, $k, $v );
					}
				}
			}
		}
	}

	private function seed_field_stories() {
		foreach ( $this->field_story_definitions() as $story ) {
			$existing = get_page_by_path( $story['slug'], OBJECT, 'ucp_field_story' );
			if ( $existing ) {
				if ( isset( $story['legacy_content'] ) && isset( $existing->post_content ) && $story['legacy_content'] === $existing->post_content ) {
					wp_update_post(
						array(
							'ID'           => $existing->ID,
							'post_content' => $story['content'],
						)
					);
				}
				continue;
			}

			$story_id = wp_insert_post(
				array(
					'post_type'    => 'ucp_field_story',
					'post_status'  => 'publish',
					'post_name'    => $story['slug'],
					'post_title'   => $story['title'],
					'post_excerpt' => $story['excerpt'],
					'post_content' => $story['content'],
				),
				true
			);
			if ( is_wp_error( $story_id ) ) {
				continue;
			}

			$gallery_ids = array();
			foreach ( $story['images'] as $asset ) {
				$attachment_id = $this->import_seed_image( $story_id, $asset );
				if ( $attachment_id ) {
					$gallery_ids[] = $attachment_id;
				}
			}

			$metadata = array(
				'_ucp_gallery_ids'          => $gallery_ids,
				'_ucp_story_lenses'         => $story['lenses'],
				'_ucp_creator_credit'       => $story['creator_credit'],
				'_ucp_closing_statement'    => $story['closing_statement'],
				'_ucp_related_site_ids'     => $this->resolve_post_ids( 'ucp_study_site', $story['related_sites'] ),
				'_ucp_related_team_ids'     => $this->resolve_post_ids( 'ucp_team', $story['related_team'] ),
				'_ucp_related_activity_ids' => $this->resolve_post_ids( 'ucp_activity', $story['related_activities'] ),
				'_ucp_featured'             => $story['featured'],
				'_ucp_display_order'        => $story['display_order'],
			);
			foreach ( $metadata as $key => $value ) {
				update_post_meta( $story_id, $key, $value );
			}
			if ( $gallery_ids ) {
				set_post_thumbnail( $story_id, $gallery_ids[0] );
			}
			wp_set_object_terms( $story_id, $story['themes'], 'ucp_theme' );
			wp_set_object_terms( $story_id, $story['methods'], 'ucp_method' );
		}
	}

	private function resolve_post_ids( $post_type, $slugs ) {
		$ids = array();
		foreach ( $slugs as $slug ) {
			$post = get_page_by_path( $slug, OBJECT, $post_type );
			if ( $post ) {
				$ids[] = (int) $post->ID;
			}
		}
		return $ids;
	}

	protected function import_seed_image( $story_id, $asset ) {
		$existing = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_ucp_seed_asset_key',
				'meta_value'     => $asset['key'],
			)
		);
		if ( $existing ) {
			return (int) $existing[0];
		}

		$source = URBANCAREPROJECT_PATH . 'assets/field-stories/' . $asset['file'];
		if ( ! is_readable( $source ) ) {
			error_log( 'Urban Care Field Story seed image is unavailable: ' . $asset['file'] ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			return 0;
		}

		$uploads = wp_upload_dir();
		if ( ! empty( $uploads['error'] ) ) {
			error_log( 'Urban Care Field Story image upload failed: ' . $uploads['error'] ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			return 0;
		}
		$filename    = wp_unique_filename( $uploads['path'], basename( $source ) );
		$destination = trailingslashit( $uploads['path'] ) . $filename;
		if ( ! copy( $source, $destination ) ) {
			error_log( 'Urban Care Field Story image could not be copied: ' . $asset['file'] ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			return 0;
		}

		$filetype      = wp_check_filetype( $filename );
		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => $filetype['type'],
				'post_title'     => $asset['title'],
				'post_content'   => '',
				'post_status'    => 'inherit',
			),
			$destination,
			$story_id,
			true
		);
		if ( is_wp_error( $attachment_id ) ) {
			@unlink( $destination );
			return 0;
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $destination ) );
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', $asset['alt'] );
		update_post_meta( $attachment_id, '_ucp_seed_asset_key', $asset['key'] );
		return (int) $attachment_id;
	}

	private function field_story_definitions() {
		return array(
			array(
				'slug'              => 'research-in-action-across-kitengela',
				'title'             => 'Research in action across Kitengela',
				'excerpt'           => 'Across Kitengela, Urban Care works with residents while surveying community water points and monitoring air quality near schools and waste sites.',
				'legacy_content'   => '<p>Urban Care combines environmental science, social science, and public health through fieldwork carried out with local residents and neighborhood associations. Community collaborators help researchers navigate changing neighborhoods, conduct surveys, and connect scientific questions with everyday experience.</p><p>At community boreholes, surveys and water-quality work examine access, use, and possible contamination. In Noonkopir, portable sensors extend this environmental monitoring to the air near a school and a dumpsite, helping the team understand how settlement, roads, waste, and pollution shape exposure.</p><p>These encounters are part of a wider science-society approach: evidence is produced through shared observation, dialogue, and practical work across the places where urban change is unfolding.</p>',
				'content'           => $this->full_collective_fieldwork_content(),
				'lenses'            => array(
					array( 'title' => 'Working with residents', 'description' => 'Local residents and neighborhood associations help shape field surveys, communication, and knowledge exchange.' ),
					array( 'title' => 'Surveying community boreholes', 'description' => 'Field teams connect water-quality sampling with questions about access, use, and everyday health.' ),
					array( 'title' => 'Monitoring air near Noonkopir school', 'description' => 'Portable sensors document environmental conditions where children learn and communities live.' ),
					array( 'title' => 'Monitoring air near the dumpsite', 'description' => 'Measurements near waste sites help trace how pollution sources affect surrounding neighborhoods.' ),
				),
				'creator_credit'    => 'Text source: Bérénice Bon',
				'closing_statement' => 'Shared fieldwork connects environmental change with everyday life.',
				'related_sites'     => array( 'kitengela', 'noonkopir' ),
				'related_team'      => array( 'berenice-bon' ),
				'related_activities' => array( 'engagement-with-residents-associations', 'public-health-surveys', 'pollution-and-environmental-transformations', 'collaboration-with-schools' ),
				'themes'            => array( 'environmental-health' ),
				'methods'           => array( 'participatory', 'household-surveys', 'pollution-monitoring' ),
				'featured'          => true,
				'display_order'     => 0,
				'images'            => array(
					array( 'key' => 'fieldwork-residents', 'file' => 'research-in-action-across-kitengela/1_interacting with residents.jpeg', 'title' => 'Interacting with residents', 'alt' => 'Urban Care researchers meeting residents in Kitengela' ),
					array( 'key' => 'fieldwork-borehole', 'file' => 'research-in-action-across-kitengela/2_surveys on community borehole.jpeg', 'title' => 'Community borehole survey', 'alt' => 'Field researchers conducting a survey at a community borehole' ),
					array( 'key' => 'fieldwork-noonkopir-school', 'file' => 'research-in-action-across-kitengela/3_installing a sensor near a school at noonkopir kitengela.jpeg', 'title' => 'Sensor installation near Noonkopir school', 'alt' => 'Installing an environmental sensor near a school in Noonkopir, Kitengela' ),
					array( 'key' => 'fieldwork-dumpsite', 'file' => 'research-in-action-across-kitengela/4_installing a sensor near dumping site.jpeg', 'title' => 'Monitoring near a dumpsite', 'alt' => 'Field researchers working with a monitoring sensor near a dumpsite' ),
				),
			),
			array(
				'slug'              => 'from-the-plot-to-the-particle',
				'title'             => 'From the plot to the particle',
				'excerpt'           => 'In Kitengela, dust enters homes, coats plants and vehicles, fills school buses, and makes breathing difficult when the air is dry and hot.',
				'content'           => '<p>Urban Care follows dust in motion and at rest. Mobile sensors trace particles and metals in the air, while samples from soil, leaves, rooftops, and vehicles reveal its composition, origin, and persistence. Satellite imagery helps connect these observations across the landscape.</p><p>The research also asks how vegetation captures dust and how people adapt to an omnipresent veil stirred by wind, drought, unpaved roads, and quarry trucks. Photography and sound make these often-overlooked exposures tangible again.</p>',
				'lenses'            => array(
					array( 'title' => 'In the air', 'description' => 'Mobile sensors trace real-time concentrations of particles and metals.' ),
					array( 'title' => 'On surfaces', 'description' => 'Dust collected from soil, leaves, rooftops, and vehicles reveals what settles.' ),
					array( 'title' => 'Through ecology', 'description' => 'Trees and plants show how dust is captured, retained, or resisted.' ),
					array( 'title' => 'In everyday life', 'description' => 'Residents describe how they avoid, adapt to, or live with constant exposure.' ),
				),
				'creator_credit'    => '',
				'closing_statement' => 'It moves. It settles. It shapes life.',
				'related_sites'     => array( 'kitengela' ),
				'related_team'      => array(),
				'related_activities' => array( 'pollution-and-environmental-transformations' ),
				'themes'            => array( 'environmental-health' ),
				'methods'           => array( 'pollution-monitoring', 'remote-sensing' ),
				'featured'          => false,
				'display_order'     => 10,
				'images'            => array(
					array( 'key' => 'dust-everyday-life', 'file' => 'from-the-plot-to-the-particle/dust-everyday-life.webp', 'title' => 'Dust in everyday life', 'alt' => 'People walking through a dusty commercial street in Kitengela' ),
					array( 'key' => 'dust-landscape', 'file' => 'from-the-plot-to-the-particle/dust-landscape.webp', 'title' => 'Dust across the landscape', 'alt' => 'Dust hanging over a green peri-urban landscape in Kitengela' ),
					array( 'key' => 'dust-in-motion', 'file' => 'from-the-plot-to-the-particle/dust-in-motion.webp', 'title' => 'Dust in motion', 'alt' => 'A dusty road reflected in a roadside surface in Kitengela' ),
				),
			),
		);
	}

	private function full_collective_fieldwork_content() {
		return <<<'HTML'
<p>All these surveys were implemented in close collaboration with the residents' associations of the neighborhoods concerned.</p>
<h2>Land-use change and land-market surveys</h2>
<h3>Longitudinal analysis of land markets</h3>
<p>Kitengela is a small town that is rapidly growing both demographically and spatially, attracting residents from Nairobi as well as inhabitants of nearby towns and villages. When the country gained independence, the land surrounding Kitengela was allocated to the Maasai community, who formed ranches, or management groups, to govern it. Today, Maasai families possess individual private land titles as the result of a gradual process of land fragmentation that began in the 1980s.</p>
<p>We conduct in-depth, long-term interviews within the peri-urban study sites to analyze the evolution of land markets over time. After identifying the main drivers and actors involved, we examine these areas through the lens of the formalization of land rights. This process has progressively individualized relationships to land, increased its market value, contributed to socially selective dynamics, and fueled intense resale activity in the form of small residential plots.</p>
<p>This transformation is visible on the ground through the systematic marking of future subdivisions: pegs, beacons, live fences, and concrete-block walls increasingly replace the isolated trees and symbolic markers that previously defined customary communal land rights.</p>
<p>Our objective is to better understand the choices, strategies, and constraints shaping these peri-urban land markets. The research focuses on three interrelated dimensions of change:</p>
<ul>
	<li>Changes in property ownership: the shift toward more individualized land rights and the gradual registration of titles, calling for a sociological understanding of property and tenure transitions.</li>
	<li>Changes in land use: the economic valorization of land through self-construction and real-estate promotion, or its withdrawal from agriculture without immediate construction, resulting in long-term fallow plots.</li>
	<li>Changes in land size and configuration: the fragmentation of rural holdings into smaller residential parcels that often enter chains of transactions before being built upon.</li>
</ul>
<p>Upstream, we examine the redistribution of customary land rights, the individualization of ownership through mother titles, intra-family subdivisions, the factors driving land sales, and the reinvestment of land proceeds. At the intermediate stage, we analyze the division of mother titles, sources of capital, plot-level investments, and links with commercial activities. Downstream, we focus on plot sales, the sources of capital mobilized by buyers, investments on plots, and investments in infrastructure and services.</p>
<p>Where available, cadastral sources are also used. We distinguish between:</p>
<ul>
	<li>Registered properties resulting from new administrative cessions on the rural peripheries of the metropolis, known as mother titles.</li>
	<li>The massive supply of small titled plots intended for housing, generated through the private subdivision of titles previously established on agricultural land.</li>
</ul>
<p>We digitize the maps and update information extracted from cadastral maps to measure the areas of land built or subdivided over the years. Statistical and cartographic analyses are complemented by surveys of new residential plots and land subdivisions, both formal and informal, using Google Earth imagery.</p>
<h2>Service access and residential mobility surveys</h2>
<p>We also conduct structured questionnaire surveys in the study sites to assess access to services and residential mobility patterns. Data are collected using KoboToolbox and analyzed statistically and spatially.</p>
<p>We investigate whether subdivision processes are accompanied by housing investments and turnkey developments, as well as the architectural innovations they introduce. We further examine the needs and expectations of new residents in terms of public services and facilities. To what extent do land operators and real-estate developers provide basic services within their estates? Do they integrate local infrastructure, plan connections to existing technical networks, or develop autonomous systems?</p>
<p>Where public networks are absent or delayed, we analyze whether residents' associations step in to manage local networks, invest in alternative infrastructure such as boreholes, deep wastewater reinjection, and hybrid energy solutions, or develop other forms of service provision. Finally, we explore daily mobility patterns: how residents commute to workplaces, and how these metropolitan peripheries are connected to places of education, healthcare, and social life.</p>
<h2>Pollution and environmental transformation surveys</h2>
<p>Air pollution is assessed using monitoring devices deployed across several sampling points. Sensors are installed in collaboration with local residents and the municipal team, with explanations about their operation, maintenance, and data-collection procedures. A sensor in the courtyard of a school about 100 metres from Kitengela's main dumpsite operated for several months, archiving data across seasons and under varying temperature and humidity conditions, as well as according to activities at the dumpsite during the day and at night. Two other sensors were installed in Kitengela town near the main road, and another on the outskirts in the gradually growing Enkasiti neighborhood. Portable sensors were also used along the main roads.</p>
<p>Water-quality analyses focus on microbial contamination and heavy metals in boreholes and major water bodies, including the Athi River, Kisuju, Green Valley, and Ilkeek Lemedungi.</p>
<p>Water-sampling fieldwork brought the social-science and environmental-science teams together to select boreholes representative of different neighborhoods. These ranged from highly urbanized parts of Kitengela and its urban periphery to largely rural, sparsely populated areas where land markets are already highly active.</p>
<p>Water samples were collected directly from boreholes and placed in separate containers for microbiological and heavy-metal analyses, since their protocols differ. Residents were informed during sampling, and managers of community boreholes accompanied the scientific team.</p>
<p>Soil sampling targets places affected by human activity, including quarries, industrial yards, roadside corridors, dumpsites, and residential edges. Composite topsoil samples are collected because this layer typically reflects the highest accumulation of pollutants from atmospheric deposition and surface runoff. Sites were selected through a process similar to that used for the boreholes.</p>
<h2>Public health surveys</h2>
<p>For the health surveys, more than 700 questionnaires were first administered across different study sites to assess residents' health risks, their perception of those risks, and the everyday adjustments made in response to pollution exposure.</p>
<p>One of Kitengela's major challenges is residents' long-term exposure to dust, which has been linked to significant health problems and is very frequently reported among children.</p>
HTML;
	}
}