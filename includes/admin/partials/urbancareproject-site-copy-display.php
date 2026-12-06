<?php
/**
 * Admin partial for Global Site Copy & UI Microcopy management (`urbancare_site_copy`).
 *
 * Synchronizes bi-directionally with the Next.js live Visual Editor and
 * `/wp-json/urbancare/v1/site-copy`.
 *
 * @package UrbanCareProject
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'edit_pages' ) ) {
	wp_die( esc_html__( 'You do not have permission to edit Site Copy.', 'urbancareproject' ) );
}

$notice_msg  = '';
$notice_type = '';

if ( isset( $_POST['ucp_site_copy_save'] ) && check_admin_referer( 'ucp_save_site_copy', 'ucp_site_copy_nonce' ) ) {
	$raw_copy = isset( $_POST['site_copy'] ) && is_array( $_POST['site_copy'] ) ? wp_unslash( $_POST['site_copy'] ) : array();
	$res      = UrbanCareProject_Visual_Editor::apply_visual_update(
		array(
			'siteCopy' => $raw_copy,
		)
	);

	if ( is_wp_error( $res ) ) {
		$notice_msg  = $res->get_error_message();
		$notice_type = 'error';
	} else {
		$sync = new UrbanCareProject_Frontend_Sync();
		$sync->revalidate_unified_post( '', 'ucp_page', '', true, true );
		$notice_msg  = __( 'Global Site Copy saved and Next.js on-demand revalidation triggered.', 'urbancareproject' );
		$notice_type = 'success';
	}
}

$copy = UrbanCareProject_Visual_Editor::get_site_copy();
?>

<div class="wrap" style="max-width:1100px;">
	<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
		<div>
			<p style="margin:0 0 4px;font-family:monospace;font-size:11px;font-weight:700;color:#0e7090;letter-spacing:0.06em;">[ GLOBAL SITE COPY &amp; UI MICROCOPY ]</p>
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Site Copy & Global UI', 'urbancareproject' ); ?></h1>
		</div>
		<div>
			<a href="<?php echo esc_url( UrbanCareProject_Visual_Editor::launch_url( '/' ) ); ?>" target="_blank" class="button button-primary">
				<?php esc_html_e( 'Edit Visually on Live Site ↗', 'urbancareproject' ); ?>
			</a>
		</div>
	</div>
	<p class="description">
		<?php esc_html_e( 'Manage navigation labels, homepage signal cards, Measurable Consequences pillars, and footer copy. Changes sync immediately with the Next.js frontend and Visual Edit Mode.', 'urbancareproject' ); ?>
	</p>
	<hr class="wp-header-end" />

	<?php if ( $notice_msg ) : ?>
		<div class="notice notice-<?php echo esc_attr( $notice_type ); ?> is-dismissible"><p><?php echo esc_html( $notice_msg ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="">
		<?php wp_nonce_field( 'ucp_save_site_copy', 'ucp_site_copy_nonce' ); ?>

		<div style="background:#fff;border:1px solid #cbd5e1;padding:20px;margin:16px 0;">
			<h2 style="margin-top:0;border-bottom:1px solid #e2e8f0;padding-bottom:8px;"><?php esc_html_e( 'Header, Navigation & Partner Strip', 'urbancareproject' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="sc_brand"><?php esc_html_e( 'Brand Name', 'urbancareproject' ); ?></label></th>
					<td><input id="sc_brand" type="text" class="regular-text" name="site_copy[brandName]" value="<?php echo esc_attr( $copy['brandName'] ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="sc_cta_label"><?php esc_html_e( 'Header CTA Label', 'urbancareproject' ); ?></label></th>
					<td><input id="sc_cta_label" type="text" class="regular-text" name="site_copy[headerCtaLabel]" value="<?php echo esc_attr( $copy['headerCtaLabel'] ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="sc_cta_url"><?php esc_html_e( 'Header CTA URL', 'urbancareproject' ); ?></label></th>
					<td><input id="sc_cta_url" type="text" class="regular-text" name="site_copy[headerCtaUrl]" value="<?php echo esc_attr( $copy['headerCtaUrl'] ); ?>" /></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Navigation Labels', 'urbancareproject' ); ?></th>
					<td>
						<div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;max-width:720px;">
							<?php foreach ( $copy['navLabels'] as $route => $label ) : ?>
								<label style="display:block;">
									<span style="display:block;font-family:monospace;font-size:11px;color:#475569;"><?php echo esc_html( $route ); ?></span>
									<input type="text" class="widefat" name="site_copy[navLabels][<?php echo esc_attr( $route ); ?>]" value="<?php echo esc_attr( $label ); ?>" />
								</label>
							<?php endforeach; ?>
						</div>
					</td>
				</tr>
				<tr>
					<th><label for="sc_ird"><?php esc_html_e( 'Pinned First Partner Slug', 'urbancareproject' ); ?></label></th>
					<td>
						<input id="sc_ird" type="text" class="regular-text" name="site_copy[partnerPinnedFirstSlug]" value="<?php echo esc_attr( $copy['partnerPinnedFirstSlug'] ); ?>" />
						<p class="description"><?php esc_html_e( 'Keeps IRD pinned first in partner lists and header/footer branding.', 'urbancareproject' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<div style="background:#fff;border:1px solid #cbd5e1;padding:20px;margin:16px 0;">
			<h2 style="margin-top:0;border-bottom:1px solid #e2e8f0;padding-bottom:8px;"><?php esc_html_e( 'Measurable Consequences Pillars (Citizen Science)', 'urbancareproject' ); ?></h2>
			<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;">
				<?php foreach ( $copy['measurableConsequences'] as $idx => $pillar ) : ?>
					<div style="border:1px solid #cbd5e1;border-top:3px solid <?php echo esc_attr( $pillar['color'] ); ?>;padding:12px;background:#f8fafc;">
						<input type="hidden" name="site_copy[measurableConsequences][<?php echo esc_attr( $idx ); ?>][code]" value="<?php echo esc_attr( $pillar['code'] ); ?>" />
						<input type="hidden" name="site_copy[measurableConsequences][<?php echo esc_attr( $idx ); ?>][color]" value="<?php echo esc_attr( $pillar['color'] ); ?>" />
						<p style="margin:0 0 8px;">
							<label><strong><?php echo esc_html( sprintf( '#%s Tag', $pillar['code'] ) ); ?></strong><br />
							<input type="text" class="widefat" name="site_copy[measurableConsequences][<?php echo esc_attr( $idx ); ?>][tag]" value="<?php echo esc_attr( $pillar['tag'] ); ?>" /></label>
						</p>
						<div style="display:grid;grid-template-columns:110px 1fr;gap:8px;margin-bottom:8px;">
							<label><strong><?php esc_html_e( 'Value', 'urbancareproject' ); ?></strong><br />
							<input type="text" class="widefat" name="site_copy[measurableConsequences][<?php echo esc_attr( $idx ); ?>][value]" value="<?php echo esc_attr( $pillar['value'] ); ?>" /></label>
							<label><strong><?php esc_html_e( 'Label', 'urbancareproject' ); ?></strong><br />
							<input type="text" class="widefat" name="site_copy[measurableConsequences][<?php echo esc_attr( $idx ); ?>][label]" value="<?php echo esc_attr( $pillar['label'] ); ?>" /></label>
						</div>
						<p style="margin:0;">
							<label><strong><?php esc_html_e( 'Detail', 'urbancareproject' ); ?></strong><br />
							<textarea rows="2" class="widefat" name="site_copy[measurableConsequences][<?php echo esc_attr( $idx ); ?>][detail]"><?php echo esc_textarea( $pillar['detail'] ); ?></textarea></label>
						</p>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<div style="background:#fff;border:1px solid #cbd5e1;padding:20px;margin:16px 0;">
			<h2 style="margin-top:0;border-bottom:1px solid #e2e8f0;padding-bottom:8px;"><?php esc_html_e( 'Footer Copy & Credits', 'urbancareproject' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="ft_obs_desc"><?php esc_html_e( 'Observatory Description', 'urbancareproject' ); ?></label></th>
					<td><textarea id="ft_obs_desc" rows="3" class="large-text" name="site_copy[footer][observatoryDescription]"><?php echo esc_textarea( $copy['footer']['observatoryDescription'] ); ?></textarea></td>
				</tr>
				<tr>
					<th><label for="ft_coords"><?php esc_html_e( 'Coordinates Line', 'urbancareproject' ); ?></label></th>
					<td><input id="ft_coords" type="text" class="regular-text" name="site_copy[footer][coordinatesText]" value="<?php echo esc_attr( $copy['footer']['coordinatesText'] ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="ft_inst"><?php esc_html_e( 'Consortium Statement', 'urbancareproject' ); ?></label></th>
					<td><textarea id="ft_inst" rows="2" class="large-text" name="site_copy[footer][institutionText]"><?php echo esc_textarea( $copy['footer']['institutionText'] ); ?></textarea></td>
				</tr>
				<tr>
					<th><label for="ft_loc"><?php esc_html_e( 'Location Tag', 'urbancareproject' ); ?></label></th>
					<td><input id="ft_loc" type="text" class="regular-text" name="site_copy[footer][locationTag]" value="<?php echo esc_attr( $copy['footer']['locationTag'] ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="ft_copy"><?php esc_html_e( 'Copyright Text', 'urbancareproject' ); ?></label></th>
					<td><input id="ft_copy" type="text" class="regular-text" name="site_copy[footer][copyrightText]" value="<?php echo esc_attr( $copy['footer']['copyrightText'] ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="ft_repo"><?php esc_html_e( 'Repository Tag', 'urbancareproject' ); ?></label></th>
					<td><input id="ft_repo" type="text" class="regular-text" name="site_copy[footer][repositoryTag]" value="<?php echo esc_attr( $copy['footer']['repositoryTag'] ); ?>" /></td>
				</tr>
			</table>
		</div>

		<p class="submit">
			<button type="submit" name="ucp_site_copy_save" class="button button-primary button-hero">
				<?php esc_html_e( 'Save Global Site Copy & Revalidate', 'urbancareproject' ); ?>
			</button>
		</p>
	</form>
</div>
