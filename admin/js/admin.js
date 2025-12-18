/**
 * Affiliate Link Injector - Admin JavaScript
 *
 * Handles rule management AJAX operations and UI interactions.
 *
 * @package AffiliateLink
 */

(function($) {
	'use strict';

	const ALI = {
		/**
		 * Initialize the admin interface.
		 */
		init: function() {
			this.bindEvents();
			this.initFormatToggle();
		},

		/**
		 * Bind event handlers.
		 */
		bindEvents: function() {
			// Rule management
			$('#ali-add-rule').on('click', this.openAddModal.bind(this));
			$(document).on('click', '.ali-edit-rule', this.openEditModal.bind(this));
			$(document).on('click', '.ali-delete-rule', this.deleteRule.bind(this));
			$(document).on('change', '.ali-toggle-rule', this.toggleRule.bind(this));

			// Modal controls
			$('.ali-modal-close, .ali-modal-backdrop, #ali-modal-cancel, #ali-import-cancel').on('click', this.closeModals.bind(this));
			$('#ali-modal-save').on('click', this.saveRule.bind(this));
			$('#ali-rule-format').on('change', this.toggleFormatFields.bind(this));

			// Import/Export
			$('#ali-export-rules').on('click', this.exportRules.bind(this));
			$('#ali-import-rules').on('click', this.openImportModal.bind(this));
			$('#ali-import-submit').on('click', this.importRules.bind(this));

			// Settings
			$('#ali-save-settings').on('click', this.saveSettings.bind(this));

			// Close modal on escape key
			$(document).on('keydown', function(e) {
				if (e.key === 'Escape') {
					ALI.closeModals();
				}
			});
		},

		/**
		 * Initialize format field toggle based on current selection.
		 */
		initFormatToggle: function() {
			this.toggleFormatFields();
		},

		/**
		 * Toggle visibility of path/query fields based on format selection.
		 */
		toggleFormatFields: function() {
			const format = $('#ali-rule-format').val();

			if (format === 'path') {
				$('.ali-format-path').show();
				$('.ali-format-query').hide();
			} else {
				$('.ali-format-path').hide();
				$('.ali-format-query').show();
			}
		},

		/**
		 * Open modal for adding a new rule.
		 */
		openAddModal: function() {
			$('#ali-modal-title').text('Add New Rule');
			$('#ali-rule-form')[0].reset();
			$('#ali-rule-id').val('');
			$('#ali-rule-enabled').prop('checked', true);
			$('#ali-rule-subdomains').prop('checked', true);
			$('#ali-rule-format').val('path');
			this.toggleFormatFields();
			$('#ali-rule-modal').show();
			$('#ali-rule-domain').focus();
		},

		/**
		 * Open modal for editing an existing rule.
		 */
		openEditModal: function(e) {
			const $row = $(e.target).closest('tr');
			const ruleId = $row.data('rule-id');

			// Get rule data from the row
			const rule = this.getRuleFromRow($row);

			// Populate form
			$('#ali-modal-title').text('Edit Rule');
			$('#ali-rule-id').val(rule.id);
			$('#ali-rule-label').val(rule.label);
			$('#ali-rule-domain').val(rule.domain);
			$('#ali-rule-format').val(rule.format);
			$('#ali-rule-path').val(rule.affiliate_path || '');
			$('#ali-rule-params').val(rule.query_params_string || '');
			$('#ali-rule-enabled').prop('checked', rule.enabled);
			$('#ali-rule-subdomains').prop('checked', rule.include_subdomains);
			$('#ali-rule-excludes').val(rule.exclude_paths || '');

			this.toggleFormatFields();
			$('#ali-rule-modal').show();
		},

		/**
		 * Extract rule data from a table row.
		 */
		getRuleFromRow: function($row) {
			const id = $row.data('rule-id');
			const label = $row.find('.column-label strong').text();
			const domain = $row.find('.column-domain code').first().text();
			const format = $row.find('.column-format').text().trim().toLowerCase();
			const tracking = $row.find('.column-tracking code').text();
			const enabled = $row.find('.ali-toggle-rule').is(':checked');
			const include_subdomains = $row.find('.ali-badge').length > 0;

			return {
				id: id,
				label: label,
				domain: domain,
				format: format,
				affiliate_path: format === 'path' ? tracking.replace(/^\//, '') : '',
				query_params_string: format === 'query' ? tracking : '',
				enabled: enabled,
				include_subdomains: include_subdomains,
				exclude_paths: '' // Not stored in row, will be empty for edit
			};
		},

		/**
		 * Close all modals.
		 */
		closeModals: function() {
			$('.ali-modal').hide();
		},

		/**
		 * Save a rule via AJAX.
		 */
		saveRule: function() {
			const $btn = $('#ali-modal-save');
			const $form = $('#ali-rule-form');

			// Validate required fields
			const domain = $('#ali-rule-domain').val().trim();
			const format = $('#ali-rule-format').val();

			if (!domain) {
				this.showError('Domain is required.');
				$('#ali-rule-domain').focus();
				return;
			}

			if (format === 'path' && !$('#ali-rule-path').val().trim()) {
				this.showError('Affiliate path is required for path format.');
				$('#ali-rule-path').focus();
				return;
			}

			if (format === 'query' && !$('#ali-rule-params').val().trim()) {
				this.showError('Query parameters are required for query format.');
				$('#ali-rule-params').focus();
				return;
			}

			$btn.prop('disabled', true).text(affiliateLinkAdmin.i18n.saving);

			$.ajax({
				url: affiliateLinkAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'ali_save_rule',
					nonce: affiliateLinkAdmin.nonce,
					id: $('#ali-rule-id').val(),
					label: $('#ali-rule-label').val(),
					domain: domain,
					format: format,
					affiliate_path: $('#ali-rule-path').val(),
					query_params: $('#ali-rule-params').val(),
					enabled: $('#ali-rule-enabled').is(':checked'),
					include_subdomains: $('#ali-rule-subdomains').is(':checked'),
					exclude_paths: $('#ali-rule-excludes').val()
				},
				success: function(response) {
					if (response.success) {
						ALI.updateRuleRow(response.data.rule);
						ALI.closeModals();
						ALI.showSuccess(affiliateLinkAdmin.i18n.saved);
					} else {
						ALI.showError(response.data.errors ? response.data.errors.join('<br>') : response.data.message);
					}
				},
				error: function() {
					ALI.showError(affiliateLinkAdmin.i18n.error);
				},
				complete: function() {
					$btn.prop('disabled', false).text('Save Rule');
				}
			});
		},

		/**
		 * Update or add a rule row in the table.
		 */
		updateRuleRow: function(rule) {
			const $existing = $('tr[data-rule-id="' + rule.id + '"]');

			// Build query params string for display
			if (rule.query_params && typeof rule.query_params === 'object') {
				rule.query_params_string = $.param(rule.query_params);
			}

			const template = wp.template('ali-rule-row');
			const $newRow = $(template(rule));

			if ($existing.length) {
				$existing.replaceWith($newRow);
			} else {
				// Remove "no rules" message if present
				$('.ali-no-rules').remove();
				$('#ali-rules-list').append($newRow);
			}

			$newRow.addClass('ali-updated');
		},

		/**
		 * Delete a rule.
		 */
		deleteRule: function(e) {
			if (!confirm(affiliateLinkAdmin.i18n.confirmDelete)) {
				return;
			}

			const $row = $(e.target).closest('tr');
			const ruleId = $row.data('rule-id');

			$row.addClass('ali-loading');

			$.ajax({
				url: affiliateLinkAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'ali_delete_rule',
					nonce: affiliateLinkAdmin.nonce,
					id: ruleId
				},
				success: function(response) {
					if (response.success) {
						$row.fadeOut(300, function() {
							$(this).remove();

							// Show "no rules" message if table is empty
							if ($('#ali-rules-list tr').length === 0) {
								$('#ali-rules-list').append(
									'<tr class="ali-no-rules"><td colspan="6">No rules configured yet. Click "Add New Rule" to create one.</td></tr>'
								);
							}
						});
					} else {
						ALI.showError(response.data.message);
						$row.removeClass('ali-loading');
					}
				},
				error: function() {
					ALI.showError(affiliateLinkAdmin.i18n.error);
					$row.removeClass('ali-loading');
				}
			});
		},

		/**
		 * Toggle rule enabled status.
		 */
		toggleRule: function(e) {
			const $toggle = $(e.target);
			const $row = $toggle.closest('tr');
			const ruleId = $row.data('rule-id');
			const enabled = $toggle.is(':checked');

			$.ajax({
				url: affiliateLinkAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'ali_toggle_rule',
					nonce: affiliateLinkAdmin.nonce,
					id: ruleId,
					enabled: enabled
				},
				success: function(response) {
					if (!response.success) {
						// Revert toggle
						$toggle.prop('checked', !enabled);
						ALI.showError(response.data.message);
					}
				},
				error: function() {
					$toggle.prop('checked', !enabled);
					ALI.showError(affiliateLinkAdmin.i18n.error);
				}
			});
		},

		/**
		 * Export rules as JSON.
		 */
		exportRules: function() {
			$.ajax({
				url: affiliateLinkAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'ali_export_rules',
					nonce: affiliateLinkAdmin.nonce
				},
				success: function(response) {
					if (response.success) {
						// Create download
						const data = JSON.stringify(response.data.rules, null, 2);
						const blob = new Blob([data], { type: 'application/json' });
						const url = URL.createObjectURL(blob);
						const a = document.createElement('a');
						a.href = url;
						a.download = response.data.filename;
						document.body.appendChild(a);
						a.click();
						document.body.removeChild(a);
						URL.revokeObjectURL(url);
					}
				},
				error: function() {
					ALI.showError(affiliateLinkAdmin.i18n.error);
				}
			});
		},

		/**
		 * Open import modal.
		 */
		openImportModal: function() {
			$('#ali-import-data').val('');
			$('#ali-import-merge').prop('checked', true);
			$('#ali-import-modal').show();
			$('#ali-import-data').focus();
		},

		/**
		 * Import rules from JSON.
		 */
		importRules: function() {
			const jsonData = $('#ali-import-data').val().trim();

			if (!jsonData) {
				this.showError('Please paste JSON data to import.');
				return;
			}

			// Validate JSON
			try {
				JSON.parse(jsonData);
			} catch (e) {
				this.showError('Invalid JSON data. Please check the format.');
				return;
			}

			const $btn = $('#ali-import-submit');
			$btn.prop('disabled', true).text('Importing...');

			$.ajax({
				url: affiliateLinkAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'ali_import_rules',
					nonce: affiliateLinkAdmin.nonce,
					rules: jsonData,
					merge: $('#ali-import-merge').is(':checked')
				},
				success: function(response) {
					if (response.success) {
						// Refresh page to show imported rules
						location.reload();
					} else {
						ALI.showError(response.data.message);
					}
				},
				error: function() {
					ALI.showError(affiliateLinkAdmin.i18n.error);
				},
				complete: function() {
					$btn.prop('disabled', false).text('Import');
				}
			});
		},

		/**
		 * Save plugin settings.
		 */
		saveSettings: function() {
			const $btn = $('#ali-save-settings');
			$btn.prop('disabled', true).text(affiliateLinkAdmin.i18n.saving);

			$.ajax({
				url: affiliateLinkAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'ali_save_settings',
					nonce: affiliateLinkAdmin.nonce,
					output_buffer_enabled: $('#ali-output-buffer').is(':checked'),
					debug_mode: $('#ali-debug-mode').is(':checked')
				},
				success: function(response) {
					if (response.success) {
						ALI.showSuccess(affiliateLinkAdmin.i18n.saved);
					} else {
						ALI.showError(response.data.message);
					}
				},
				error: function() {
					ALI.showError(affiliateLinkAdmin.i18n.error);
				},
				complete: function() {
					$btn.prop('disabled', false).text('Save Settings');
				}
			});
		},

		/**
		 * Show success notice.
		 */
		showSuccess: function(message) {
			$('#ali-success-notice').find('p').html(message);
			$('#ali-success-notice').show();
			$('#ali-error-notice').hide();

			setTimeout(function() {
				$('#ali-success-notice').fadeOut();
			}, 3000);
		},

		/**
		 * Show error notice.
		 */
		showError: function(message) {
			$('#ali-error-notice').find('p').html(message);
			$('#ali-error-notice').show();
			$('#ali-success-notice').hide();
		}
	};

	// Initialize on document ready
	$(document).ready(function() {
		ALI.init();
	});

})(jQuery);
