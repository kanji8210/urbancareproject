<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap" style="max-width:1160px;">
	<h1><?php esc_html_e( 'Urban Care Project — Control Center', 'urbancareproject' ); ?></h1>

	<!-- Quick Create & Editorial Workspace Cards -->
	<div style="background:#fff;border:1px solid #cbd5e1;padding:18px 20px;margin:16px 0 22px;">
		<p style="margin:0 0 12px;font-family:monospace;font-size:11px;font-weight:700;color:#0e7090;letter-spacing:0.06em;">
			[ QUICK CREATE &amp; VISUAL EDITING WORKSPACE ]
		</p>
		<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:10px;">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=urbancare-post-studio&mode=field_story' ) ); ?>" class="button button-primary" style="text-align:center;padding:6px 10px;height:auto;">+ <?php esc_html_e( 'Add Field Story', 'urbancareproject' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=urbancare-post-studio&mode=activity' ) ); ?>" class="button button-primary" style="text-align:center;padding:6px 10px;height:auto;">+ <?php esc_html_e( 'Add Project Activity', 'urbancareproject' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=urbancare-post-studio&mode=citizen_science' ) ); ?>" class="button button-primary" style="text-align:center;padding:6px 10px;height:auto;">+ <?php esc_html_e( 'Add Citizens & Science', 'urbancareproject' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=urbancare-post-studio&mode=publication' ) ); ?>" class="button button-primary" style="text-align:center;padding:6px 10px;height:auto;">+ <?php esc_html_e( 'Add Publication', 'urbancareproject' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=urbancare-post-studio&mode=study_site' ) ); ?>" class="button" style="text-align:center;padding:6px 10px;height:auto;">+ <?php esc_html_e( 'Add Study Site', 'urbancareproject' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=urbancare-post-studio&mode=team' ) ); ?>" class="button" style="text-align:center;padding:6px 10px;height:auto;">+ <?php esc_html_e( 'Add Team Member', 'urbancareproject' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=urbancare-post-studio&mode=partner' ) ); ?>" class="button" style="text-align:center;padding:6px 10px;height:auto;">+ <?php esc_html_e( 'Add Partner', 'urbancareproject' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=urbancare-post-studio&mode=gallery' ) ); ?>" class="button" style="text-align:center;padding:6px 10px;height:auto;">+ <?php esc_html_e( 'Add Gallery', 'urbancareproject' ); ?></a>
		</div>
		<div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;padding-top:12px;border-top:1px solid #e2e8f0;">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=urbancare-post-studio' ) ); ?>" class="button"><?php esc_html_e( 'Open Unified Post Studio', 'urbancareproject' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=ucp_page' ) ); ?>" class="button"><?php esc_html_e( 'Editorial Pages (Visual Builder)', 'urbancareproject' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=urbancare-featured-grid' ) ); ?>" class="button"><?php esc_html_e( 'Homepage Featured Grid', 'urbancareproject' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=urbancare-site-copy' ) ); ?>" class="button"><?php esc_html_e( 'Site Copy & Global UI', 'urbancareproject' ); ?></a>
			<?php if ( class_exists( 'UrbanCareProject_Visual_Editor' ) && UrbanCareProject_Visual_Editor::is_authorized_editor( wp_get_current_user() ) ) : ?>
				<a href="<?php echo esc_url( UrbanCareProject_Visual_Editor::launch_url( '/' ) ); ?>" target="_blank" class="button button-primary" style="background:#168653;border-color:#168653;">
					<?php esc_html_e( 'Edit Visually on Live Site ↗', 'urbancareproject' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( ! current_user_can( 'manage_options' ) ) : ?>
		</div>
		<?php return; ?>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Frontend Integration & API Settings', 'urbancareproject' ); ?></h2>
	<?php settings_errors(); ?>
	<?php
	$sync_status  = isset( $_GET['ucp_sync_status'] ) ? sanitize_key( wp_unslash( $_GET['ucp_sync_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$sync_action  = isset( $_GET['ucp_sync_action'] ) ? sanitize_key( wp_unslash( $_GET['ucp_sync_action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$sync_message = isset( $_GET['ucp_sync_message'] ) ? sanitize_text_field( wp_unslash( $_GET['ucp_sync_message'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $sync_status ) :
		$is_success = 'success' === $sync_status;
		$label      = 'deploy' === $sync_action ? __( 'Vercel deployment', 'urbancareproject' ) : __( 'Frontend revalidation', 'urbancareproject' );
		?>
		<div class="notice <?php echo $is_success ? 'notice-success' : 'notice-error'; ?> is-dismissible"><p>
			<?php echo esc_html( $is_success ? sprintf( __( '%s request completed successfully.', 'urbancareproject' ), $label ) : $sync_message ); ?>
		</p></div>
	<?php endif; ?>
	<form method="post" action="options.php">
		<?php settings_fields( 'urbancareproject_options_group' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="ucp_nextjs_url"><?php esc_html_e( 'Next.js frontend URL', 'urbancareproject' ); ?></label></th>
				<td>
					<input id="ucp_nextjs_url" class="regular-text" type="url" name="ucp_nextjs_url" value="<?php echo esc_attr( get_option( 'ucp_nextjs_url', '' ) ); ?>" />
					<p class="description"><?php esc_html_e( 'Public frontend origin, for example https://urbancare.example.', 'urbancareproject' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ucp_revalidate_secret"><?php esc_html_e( 'Revalidation secret', 'urbancareproject' ); ?></label></th>
				<td>
					<input id="ucp_revalidate_secret" class="regular-text" type="password" name="ucp_revalidate_secret" value="" placeholder="<?php echo get_option( 'ucp_revalidate_secret', '' ) ? esc_attr__( 'Configured - enter a value to replace', 'urbancareproject' ) : ''; ?>" autocomplete="new-password" />
					<p class="description"><?php esc_html_e( 'Must match REVALIDATION_SECRET in the Next.js deployment environment.', 'urbancareproject' ); ?></p>
					<?php if ( get_option( 'ucp_revalidate_secret', '' ) ) : ?><label><input type="checkbox" name="ucp_clear_revalidate_secret" value="1" /> <?php esc_html_e( 'Clear saved secret', 'urbancareproject' ); ?></label><?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ucp_vercel_deploy_webhook"><?php esc_html_e( 'Vercel deploy webhook URL', 'urbancareproject' ); ?></label></th>
				<td>
					<input id="ucp_vercel_deploy_webhook" class="regular-text" type="password" name="ucp_vercel_deploy_webhook" value="" placeholder="<?php echo get_option( 'ucp_vercel_deploy_webhook', '' ) ? esc_attr__( 'Configured - enter a URL to replace', 'urbancareproject' ) : 'https://api.vercel.com/v1/integrations/deploy/...'; ?>" autocomplete="off" />
					<p class="description"><?php esc_html_e( 'Optional HTTPS deploy hook. It is triggered only with the manual button below.', 'urbancareproject' ); ?></p>
					<?php if ( get_option( 'ucp_vercel_deploy_webhook', '' ) ) : ?><label><input type="checkbox" name="ucp_clear_vercel_deploy_webhook" value="1" /> <?php esc_html_e( 'Clear saved webhook', 'urbancareproject' ); ?></label><?php endif; ?>
				</td>
			</tr>
		</table>
		<h2><?php esc_html_e( 'Map', 'urbancareproject' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="ucp_google_maps_api_key"><?php esc_html_e( 'Google Maps API key', 'urbancareproject' ); ?></label></th>
				<td>
					<input id="ucp_google_maps_api_key" class="regular-text" type="text" name="ucp_google_maps_api_key" value="<?php echo esc_attr( get_option( 'ucp_google_maps_api_key', '' ) ); ?>" autocomplete="off" spellcheck="false" />
					<p class="description"><?php esc_html_e( 'Enables Google satellite imagery on the website map. Leave empty to use the default OpenStreetMap basemap. Enable the "Map Tiles API" for this key in Google Cloud.', 'urbancareproject' ); ?></p>
					<p class="description"><?php esc_html_e( 'This key is used in visitors\' browsers, so it is publicly visible. In Google Cloud, restrict it to the website domains (HTTP referrers) and to the Map Tiles API only.', 'urbancareproject' ); ?></p>
				</td>
			</tr>
		</table>
		<?php submit_button(); ?>
	</form>
	<hr />
	<h2><?php esc_html_e( 'Connection actions', 'urbancareproject' ); ?></h2>
	<p><?php esc_html_e( 'Test on-demand revalidation after saving the settings. Trigger a full deployment only when revalidation is insufficient.', 'urbancareproject' ); ?></p>
	<div style="display:flex;gap:8px;align-items:center;">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ucp_test_revalidation" />
			<?php wp_nonce_field( 'ucp_test_revalidation' ); ?>
			<?php submit_button( __( 'Test frontend revalidation', 'urbancareproject' ), 'secondary', 'submit', false ); ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ucp_trigger_deploy" />
			<?php wp_nonce_field( 'ucp_trigger_deploy' ); ?>
			<?php submit_button( __( 'Trigger Vercel deployment', 'urbancareproject' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
</div>
