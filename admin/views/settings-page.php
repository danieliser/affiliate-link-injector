<?php
/**
 * Admin Settings Page Template
 *
 * @package AffiliateLink
 *
 * @var array<\AffiliateLink\Rule> $rules    Array of Rule objects.
 * @var array<string, mixed>        $settings Plugin settings.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap ali-settings">
	<h1><?php esc_html_e( 'Affiliate Link Injector', 'affiliate-link-injector' ); ?></h1>

	<div class="ali-notice ali-notice-success" id="ali-success-notice" style="display: none;">
		<p></p>
	</div>
	<div class="ali-notice ali-notice-error" id="ali-error-notice" style="display: none;">
		<p></p>
	</div>

	<!-- Rules Section -->
	<div class="ali-section">
		<h2><?php esc_html_e( 'Domain Rules', 'affiliate-link-injector' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Configure affiliate tracking for specific domains. Links to these domains will automatically have tracking data appended.', 'affiliate-link-injector' ); ?>
		</p>

		<div class="ali-rules-toolbar">
			<button type="button" class="button button-primary" id="ali-add-rule">
				<?php esc_html_e( 'Add New Rule', 'affiliate-link-injector' ); ?>
			</button>
			<button type="button" class="button" id="ali-import-rules">
				<?php esc_html_e( 'Import', 'affiliate-link-injector' ); ?>
			</button>
			<button type="button" class="button" id="ali-export-rules">
				<?php esc_html_e( 'Export', 'affiliate-link-injector' ); ?>
			</button>
		</div>

		<table class="wp-list-table widefat fixed striped ali-rules-table" id="ali-rules-table">
			<thead>
				<tr>
					<th class="column-enabled"><?php esc_html_e( 'Enabled', 'affiliate-link-injector' ); ?></th>
					<th class="column-label"><?php esc_html_e( 'Label', 'affiliate-link-injector' ); ?></th>
					<th class="column-domain"><?php esc_html_e( 'Domain', 'affiliate-link-injector' ); ?></th>
					<th class="column-format"><?php esc_html_e( 'Format', 'affiliate-link-injector' ); ?></th>
					<th class="column-tracking"><?php esc_html_e( 'Tracking Data', 'affiliate-link-injector' ); ?></th>
					<th class="column-actions"><?php esc_html_e( 'Actions', 'affiliate-link-injector' ); ?></th>
				</tr>
			</thead>
			<tbody id="ali-rules-list">
				<?php if ( empty( $rules ) ) : ?>
					<tr class="ali-no-rules">
						<td colspan="6">
							<?php esc_html_e( 'No rules configured yet. Click "Add New Rule" to create one.', 'affiliate-link-injector' ); ?>
						</td>
					</tr>
				<?php else : ?>
					<?php foreach ( $rules as $rule ) : ?>
						<tr data-rule-id="<?php echo esc_attr( $rule->get_id() ); ?>">
							<td class="column-enabled">
								<label class="ali-toggle">
									<input type="checkbox" class="ali-toggle-rule" <?php checked( $rule->is_enabled() ); ?>>
									<span class="ali-toggle-slider"></span>
								</label>
							</td>
							<td class="column-label">
								<strong><?php echo esc_html( $rule->get_label() ); ?></strong>
							</td>
							<td class="column-domain">
								<code><?php echo esc_html( $rule->get_domain() ); ?></code>
								<?php if ( $rule->includes_subdomains() ) : ?>
									<span class="ali-badge"><?php esc_html_e( '+ subdomains', 'affiliate-link-injector' ); ?></span>
								<?php endif; ?>
							</td>
							<td class="column-format">
								<?php echo esc_html( ucfirst( $rule->get_format() ) ); ?>
							</td>
							<td class="column-tracking">
								<?php if ( 'path' === $rule->get_format() ) : ?>
									<code>/<?php echo esc_html( $rule->get_affiliate_path() ); ?></code>
								<?php else : ?>
									<code><?php echo esc_html( http_build_query( $rule->get_query_params() ) ); ?></code>
								<?php endif; ?>
							</td>
							<td class="column-actions">
								<button type="button" class="button button-small ali-edit-rule">
									<?php esc_html_e( 'Edit', 'affiliate-link-injector' ); ?>
								</button>
								<button type="button" class="button button-small button-link-delete ali-delete-rule">
									<?php esc_html_e( 'Delete', 'affiliate-link-injector' ); ?>
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<!-- Settings Section -->
	<div class="ali-section">
		<h2><?php esc_html_e( 'Settings', 'affiliate-link-injector' ); ?></h2>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="ali-output-buffer"><?php esc_html_e( 'Output Buffer Fallback', 'affiliate-link-injector' ); ?></label>
				</th>
				<td>
					<label>
						<input type="checkbox" id="ali-output-buffer" name="output_buffer_enabled" <?php checked( $settings['output_buffer_enabled'] ?? false ); ?>>
						<?php esc_html_e( 'Enable output buffer for maximum compatibility', 'affiliate-link-injector' ); ?>
					</label>
					<p class="description">
						<?php esc_html_e( 'Catches links from page builders like Elementor and Divi that may not use standard filters. May slightly impact performance on high-traffic sites.', 'affiliate-link-injector' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="ali-debug-mode"><?php esc_html_e( 'Debug Mode', 'affiliate-link-injector' ); ?></label>
				</th>
				<td>
					<label>
						<input type="checkbox" id="ali-debug-mode" name="debug_mode" <?php checked( $settings['debug_mode'] ?? false ); ?>>
						<?php esc_html_e( 'Enable debug mode (logs processing to browser console)', 'affiliate-link-injector' ); ?>
					</label>
				</td>
			</tr>
		</table>

		<p class="submit">
			<button type="button" class="button button-primary" id="ali-save-settings">
				<?php esc_html_e( 'Save Settings', 'affiliate-link-injector' ); ?>
			</button>
		</p>
	</div>
</div>

<!-- Rule Editor Modal -->
<div class="ali-modal" id="ali-rule-modal" style="display: none;">
	<div class="ali-modal-backdrop"></div>
	<div class="ali-modal-content">
		<div class="ali-modal-header">
			<h2 id="ali-modal-title"><?php esc_html_e( 'Add New Rule', 'affiliate-link-injector' ); ?></h2>
			<button type="button" class="ali-modal-close">&times;</button>
		</div>
		<div class="ali-modal-body">
			<form id="ali-rule-form">
				<input type="hidden" name="id" id="ali-rule-id">

				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="ali-rule-label"><?php esc_html_e( 'Label', 'affiliate-link-injector' ); ?></label>
						</th>
						<td>
							<input type="text" id="ali-rule-label" name="label" class="regular-text" placeholder="<?php esc_attr_e( 'e.g., WP Fusion', 'affiliate-link-injector' ); ?>">
							<p class="description"><?php esc_html_e( 'A friendly name for this rule.', 'affiliate-link-injector' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="ali-rule-domain"><?php esc_html_e( 'Domain', 'affiliate-link-injector' ); ?> <span class="required">*</span></label>
						</th>
						<td>
							<input type="text" id="ali-rule-domain" name="domain" class="regular-text" required placeholder="<?php esc_attr_e( 'e.g., wpfusion.com', 'affiliate-link-injector' ); ?>">
							<p class="description"><?php esc_html_e( 'The domain to match (without protocol).', 'affiliate-link-injector' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="ali-rule-format"><?php esc_html_e( 'Tracking Format', 'affiliate-link-injector' ); ?></label>
						</th>
						<td>
							<select id="ali-rule-format" name="format" class="ali-format-select">
								<option value="path"><?php esc_html_e( 'Path (e.g., /ref/123/)', 'affiliate-link-injector' ); ?></option>
								<option value="query"><?php esc_html_e( 'Query String (e.g., ?ref=123)', 'affiliate-link-injector' ); ?></option>
							</select>
						</td>
					</tr>
					<tr class="ali-format-path">
						<th scope="row">
							<label for="ali-rule-path"><?php esc_html_e( 'Affiliate Path', 'affiliate-link-injector' ); ?> <span class="required">*</span></label>
						</th>
						<td>
							<input type="text" id="ali-rule-path" name="affiliate_path" class="regular-text" placeholder="<?php esc_attr_e( 'e.g., ref/95', 'affiliate-link-injector' ); ?>">
							<p class="description"><?php esc_html_e( 'Path segment to append (without leading/trailing slashes).', 'affiliate-link-injector' ); ?></p>
						</td>
					</tr>
					<tr class="ali-format-query" style="display: none;">
						<th scope="row">
							<label for="ali-rule-params"><?php esc_html_e( 'Query Parameters', 'affiliate-link-injector' ); ?> <span class="required">*</span></label>
						</th>
						<td>
							<input type="text" id="ali-rule-params" name="query_params" class="regular-text" placeholder="<?php esc_attr_e( 'e.g., ref=123&source=popup', 'affiliate-link-injector' ); ?>">
							<p class="description"><?php esc_html_e( 'Query parameters to add (key=value pairs, separated by &).', 'affiliate-link-injector' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="ali-rule-subdomains"><?php esc_html_e( 'Options', 'affiliate-link-injector' ); ?></label>
						</th>
						<td>
							<label>
								<input type="checkbox" id="ali-rule-subdomains" name="include_subdomains" checked>
								<?php esc_html_e( 'Include subdomains (e.g., docs.wpfusion.com)', 'affiliate-link-injector' ); ?>
							</label>
							<br><br>
							<label>
								<input type="checkbox" id="ali-rule-enabled" name="enabled" checked>
								<?php esc_html_e( 'Enable this rule', 'affiliate-link-injector' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="ali-rule-excludes"><?php esc_html_e( 'Exclude Paths', 'affiliate-link-injector' ); ?></label>
						</th>
						<td>
							<textarea id="ali-rule-excludes" name="exclude_paths" rows="3" class="regular-text" placeholder="<?php esc_attr_e( '/cart&#10;/checkout&#10;/my-account', 'affiliate-link-injector' ); ?>"></textarea>
							<p class="description"><?php esc_html_e( 'Paths to exclude from tracking (one per line). Links to these paths will not have affiliate data added.', 'affiliate-link-injector' ); ?></p>
						</td>
					</tr>
				</table>
			</form>
		</div>
		<div class="ali-modal-footer">
			<button type="button" class="button" id="ali-modal-cancel"><?php esc_html_e( 'Cancel', 'affiliate-link-injector' ); ?></button>
			<button type="button" class="button button-primary" id="ali-modal-save"><?php esc_html_e( 'Save Rule', 'affiliate-link-injector' ); ?></button>
		</div>
	</div>
</div>

<!-- Import Modal -->
<div class="ali-modal" id="ali-import-modal" style="display: none;">
	<div class="ali-modal-backdrop"></div>
	<div class="ali-modal-content ali-modal-small">
		<div class="ali-modal-header">
			<h2><?php esc_html_e( 'Import Rules', 'affiliate-link-injector' ); ?></h2>
			<button type="button" class="ali-modal-close">&times;</button>
		</div>
		<div class="ali-modal-body">
			<p><?php esc_html_e( 'Paste your exported JSON data below:', 'affiliate-link-injector' ); ?></p>
			<textarea id="ali-import-data" rows="10" class="large-text code"></textarea>
			<br><br>
			<label>
				<input type="checkbox" id="ali-import-merge" checked>
				<?php esc_html_e( 'Merge with existing rules (uncheck to replace all)', 'affiliate-link-injector' ); ?>
			</label>
		</div>
		<div class="ali-modal-footer">
			<button type="button" class="button" id="ali-import-cancel"><?php esc_html_e( 'Cancel', 'affiliate-link-injector' ); ?></button>
			<button type="button" class="button button-primary" id="ali-import-submit"><?php esc_html_e( 'Import', 'affiliate-link-injector' ); ?></button>
		</div>
	</div>
</div>

<!-- Hidden template for new rule row -->
<script type="text/html" id="tmpl-ali-rule-row">
<tr data-rule-id="{{ data.id }}">
	<td class="column-enabled">
		<label class="ali-toggle">
			<input type="checkbox" class="ali-toggle-rule" {{ data.enabled ? 'checked' : '' }}>
			<span class="ali-toggle-slider"></span>
		</label>
	</td>
	<td class="column-label">
		<strong>{{ data.label || data.domain }}</strong>
	</td>
	<td class="column-domain">
		<code>{{ data.domain }}</code>
		<# if ( data.include_subdomains ) { #>
			<span class="ali-badge"><?php esc_html_e( '+ subdomains', 'affiliate-link-injector' ); ?></span>
		<# } #>
	</td>
	<td class="column-format">
		{{ data.format.charAt(0).toUpperCase() + data.format.slice(1) }}
	</td>
	<td class="column-tracking">
		<# if ( data.format === 'path' ) { #>
			<code>/{{ data.affiliate_path }}</code>
		<# } else { #>
			<code>{{ data.query_params_string || '' }}</code>
		<# } #>
	</td>
	<td class="column-actions">
		<button type="button" class="button button-small ali-edit-rule">
			<?php esc_html_e( 'Edit', 'affiliate-link-injector' ); ?>
		</button>
		<button type="button" class="button button-small button-link-delete ali-delete-rule">
			<?php esc_html_e( 'Delete', 'affiliate-link-injector' ); ?>
		</button>
	</td>
</tr>
</script>
