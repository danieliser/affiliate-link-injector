<?php
/**
 * Admin Settings Page Template
 *
 * This template provides the mount point for the React admin UI.
 *
 * @package AffiliateLink
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Affiliate Link Injector', 'affiliate-link-injector' ); ?></h1>

	<div id="ali-app-root">
		<!-- React app mounts here -->
		<div class="ali-loading-fallback">
			<p><?php esc_html_e( 'Loading...', 'affiliate-link-injector' ); ?></p>
		</div>
	</div>
</div>
