<?php
/**
 * Admin Settings Page Controller
 *
 * Handles the admin interface for managing affiliate rules and plugin settings.
 *
 * @package AffiliateLink
 */

namespace AffiliateLink;

/**
 * Class Admin
 *
 * Settings page registration and AJAX handlers for rule management.
 */
class Admin {

	/**
	 * Storage instance.
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Admin page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'affiliate-link-injector';

	/**
	 * Constructor.
	 *
	 * @param Storage $storage Storage instance.
	 */
	public function __construct( Storage $storage ) {
		$this->storage = $storage;
	}

	/**
	 * Initialize admin functionality.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_menu', [ $this, 'register_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );

		// AJAX handlers.
		add_action( 'wp_ajax_ali_save_rule', [ $this, 'ajax_save_rule' ] );
		add_action( 'wp_ajax_ali_delete_rule', [ $this, 'ajax_delete_rule' ] );
		add_action( 'wp_ajax_ali_toggle_rule', [ $this, 'ajax_toggle_rule' ] );
		add_action( 'wp_ajax_ali_export_rules', [ $this, 'ajax_export_rules' ] );
		add_action( 'wp_ajax_ali_import_rules', [ $this, 'ajax_import_rules' ] );
		add_action( 'wp_ajax_ali_save_settings', [ $this, 'ajax_save_settings' ] );
	}

	/**
	 * Register admin menu page.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		add_options_page(
			__( 'Affiliate Link Injector', 'affiliate-link-injector' ),
			__( 'Affiliate Links', 'affiliate-link-injector' ),
			'manage_options',
			self::PAGE_SLUG,
			[ $this, 'render_page' ]
		);
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( string $hook ): void {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'affiliate-link-admin',
			AFFILIATE_LINK_URL . 'admin/css/admin.css',
			[],
			AFFILIATE_LINK_VERSION
		);

		wp_enqueue_script(
			'affiliate-link-admin',
			AFFILIATE_LINK_URL . 'admin/js/admin.js',
			[ 'jquery' ],
			AFFILIATE_LINK_VERSION,
			true
		);

		wp_localize_script(
			'affiliate-link-admin',
			'affiliateLinkAdmin',
			[
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'affiliate_link_admin' ),
				'i18n'    => [
					'confirmDelete'  => __( 'Are you sure you want to delete this rule?', 'affiliate-link-injector' ),
					'saving'         => __( 'Saving...', 'affiliate-link-injector' ),
					'saved'          => __( 'Saved!', 'affiliate-link-injector' ),
					'error'          => __( 'An error occurred. Please try again.', 'affiliate-link-injector' ),
					'importSuccess'  => __( 'Rules imported successfully!', 'affiliate-link-injector' ),
					'exportReady'    => __( 'Export ready for download.', 'affiliate-link-injector' ),
				],
			]
		);
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$rules    = $this->storage->get_all_rules();
		$settings = $this->storage->get_settings();

		include AFFILIATE_LINK_PATH . 'admin/views/settings-page.php';
	}

	/**
	 * AJAX: Save a rule.
	 *
	 * @return void
	 */
	public function ajax_save_rule(): void {
		$this->verify_ajax_request();

		$rule_data = [
			'id'                 => sanitize_text_field( $_POST['id'] ?? '' ),
			'domain'             => sanitize_text_field( $_POST['domain'] ?? '' ),
			'label'              => sanitize_text_field( $_POST['label'] ?? '' ),
			'format'             => sanitize_text_field( $_POST['format'] ?? 'path' ),
			'affiliate_path'     => sanitize_text_field( $_POST['affiliate_path'] ?? '' ),
			'query_params'       => $this->parse_query_params( $_POST['query_params'] ?? '' ),
			'enabled'            => filter_var( $_POST['enabled'] ?? true, FILTER_VALIDATE_BOOLEAN ),
			'exclude_paths'      => $this->parse_paths( $_POST['exclude_paths'] ?? '' ),
			'include_subdomains' => filter_var( $_POST['include_subdomains'] ?? true, FILTER_VALIDATE_BOOLEAN ),
		];

		// Generate new ID if empty (new rule).
		if ( empty( $rule_data['id'] ) ) {
			$rule_data['id'] = wp_generate_uuid4();
		}

		$rule   = new Rule( $rule_data );
		$errors = $rule->validate();

		if ( ! empty( $errors ) ) {
			wp_send_json_error( [ 'errors' => $errors ] );
		}

		$saved = $this->storage->save_rule( $rule );

		if ( $saved ) {
			wp_send_json_success( [ 'rule' => $rule->to_array() ] );
		} else {
			wp_send_json_error( [ 'message' => __( 'Failed to save rule.', 'affiliate-link-injector' ) ] );
		}
	}

	/**
	 * AJAX: Delete a rule.
	 *
	 * @return void
	 */
	public function ajax_delete_rule(): void {
		$this->verify_ajax_request();

		$id = sanitize_text_field( $_POST['id'] ?? '' );

		if ( empty( $id ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid rule ID.', 'affiliate-link-injector' ) ] );
		}

		$deleted = $this->storage->delete_rule( $id );

		if ( $deleted ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( [ 'message' => __( 'Failed to delete rule.', 'affiliate-link-injector' ) ] );
		}
	}

	/**
	 * AJAX: Toggle rule enabled status.
	 *
	 * @return void
	 */
	public function ajax_toggle_rule(): void {
		$this->verify_ajax_request();

		$id      = sanitize_text_field( $_POST['id'] ?? '' );
		$enabled = filter_var( $_POST['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN );

		if ( empty( $id ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid rule ID.', 'affiliate-link-injector' ) ] );
		}

		$toggled = $this->storage->toggle_rule( $id, $enabled );

		if ( $toggled ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( [ 'message' => __( 'Failed to update rule.', 'affiliate-link-injector' ) ] );
		}
	}

	/**
	 * AJAX: Export rules as JSON.
	 *
	 * @return void
	 */
	public function ajax_export_rules(): void {
		$this->verify_ajax_request();

		$rules = $this->storage->get_rules_raw();

		wp_send_json_success( [
			'rules'    => $rules,
			'filename' => 'affiliate-link-rules-' . gmdate( 'Y-m-d' ) . '.json',
		] );
	}

	/**
	 * AJAX: Import rules from JSON.
	 *
	 * @return void
	 */
	public function ajax_import_rules(): void {
		$this->verify_ajax_request();

		$json_data = stripslashes( $_POST['rules'] ?? '' );
		$rules     = json_decode( $json_data, true );

		if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $rules ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid JSON data.', 'affiliate-link-injector' ) ] );
		}

		$merge    = filter_var( $_POST['merge'] ?? true, FILTER_VALIDATE_BOOLEAN );
		$imported = $this->storage->import_rules( $rules, $merge );

		wp_send_json_success( [
			'imported' => $imported,
			'rules'    => $this->storage->get_rules_raw(),
		] );
	}

	/**
	 * AJAX: Save plugin settings.
	 *
	 * @return void
	 */
	public function ajax_save_settings(): void {
		$this->verify_ajax_request();

		$settings = [
			'output_buffer_enabled' => filter_var( $_POST['output_buffer_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN ),
			'debug_mode'            => filter_var( $_POST['debug_mode'] ?? false, FILTER_VALIDATE_BOOLEAN ),
		];

		$saved = $this->storage->update_settings( $settings );

		if ( $saved ) {
			wp_send_json_success( [ 'settings' => $settings ] );
		} else {
			wp_send_json_error( [ 'message' => __( 'Failed to save settings.', 'affiliate-link-injector' ) ] );
		}
	}

	/**
	 * Verify AJAX request authentication.
	 *
	 * @return void
	 */
	private function verify_ajax_request(): void {
		if ( ! check_ajax_referer( 'affiliate_link_admin', 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => __( 'Security check failed.', 'affiliate-link-injector' ) ] );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'affiliate-link-injector' ) ] );
		}
	}

	/**
	 * Parse query params string to array.
	 *
	 * Accepts formats like: "ref=123&source=plugin" or "ref=123, source=plugin"
	 *
	 * @param string $input Input string.
	 * @return array<string, string> Parsed parameters.
	 */
	private function parse_query_params( string $input ): array {
		$params = [];

		if ( empty( $input ) ) {
			return $params;
		}

		// Support both & and comma as separators.
		$pairs = preg_split( '/[&,]\s*/', $input );

		foreach ( $pairs as $pair ) {
			$parts = explode( '=', $pair, 2 );
			if ( count( $parts ) === 2 ) {
				$key   = trim( $parts[0] );
				$value = trim( $parts[1] );
				if ( ! empty( $key ) ) {
					$params[ $key ] = $value;
				}
			}
		}

		return $params;
	}

	/**
	 * Parse paths string to array.
	 *
	 * Accepts newline or comma-separated paths.
	 *
	 * @param string $input Input string.
	 * @return array<string> Parsed paths.
	 */
	private function parse_paths( string $input ): array {
		if ( empty( $input ) ) {
			return [];
		}

		// Support newlines, commas, or both.
		$paths = preg_split( '/[\n,]+/', $input );

		return array_filter(
			array_map( 'trim', $paths )
		);
	}
}
