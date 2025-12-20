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
 * Settings page registration and React UI integration.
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

		// Get the asset file for dependency and version info.
		$asset_file = AFFILIATE_LINK_PATH . 'build/index.asset.php';

		if ( file_exists( $asset_file ) ) {
			$asset = include $asset_file;
		} else {
			$asset = [
				'dependencies' => [ 'wp-element', 'wp-components', 'wp-api-fetch', 'wp-i18n', 'wp-notices' ],
				'version'      => AFFILIATE_LINK_VERSION,
			];
		}

		// Enqueue WordPress components styles.
		wp_enqueue_style( 'wp-components' );

		// Enqueue our admin styles (built from src/styles/admin.scss).
		wp_enqueue_style(
			'affiliate-link-admin',
			AFFILIATE_LINK_URL . 'build/index.css',
			[ 'wp-components' ],
			$asset['version']
		);

		// Enqueue the React app.
		wp_enqueue_script(
			'affiliate-link-admin',
			AFFILIATE_LINK_URL . 'build/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		// Pass initial data to the React app.
		wp_localize_script(
			'affiliate-link-admin',
			'affiliateLinkAdmin',
			[
				'restUrl'   => rest_url( 'affiliate-link-injector/v1/' ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'pluginUrl' => AFFILIATE_LINK_URL,
				'i18n'      => [
					'confirmDelete'     => __( 'Are you sure you want to delete this rule?', 'affiliate-link-injector' ),
					'saving'            => __( 'Saving...', 'affiliate-link-injector' ),
					'saved'             => __( 'Saved!', 'affiliate-link-injector' ),
					'error'             => __( 'An error occurred. Please try again.', 'affiliate-link-injector' ),
					'importSuccess'     => __( 'Rules imported successfully!', 'affiliate-link-injector' ),
					'exportReady'       => __( 'Export ready for download.', 'affiliate-link-injector' ),
					'addNewRule'        => __( 'Add New Rule', 'affiliate-link-injector' ),
					'editRule'          => __( 'Edit Rule', 'affiliate-link-injector' ),
					'domain'            => __( 'Domain', 'affiliate-link-injector' ),
					'label'             => __( 'Label', 'affiliate-link-injector' ),
					'format'            => __( 'Format', 'affiliate-link-injector' ),
					'path'              => __( 'Path', 'affiliate-link-injector' ),
					'query'             => __( 'Query', 'affiliate-link-injector' ),
					'affiliatePath'     => __( 'Affiliate Path', 'affiliate-link-injector' ),
					'queryParams'       => __( 'Query Parameters', 'affiliate-link-injector' ),
					'enabled'           => __( 'Enabled', 'affiliate-link-injector' ),
					'includeSubdomains' => __( 'Include Subdomains', 'affiliate-link-injector' ),
					'excludePaths'      => __( 'Exclude Paths', 'affiliate-link-injector' ),
					'save'              => __( 'Save', 'affiliate-link-injector' ),
					'cancel'            => __( 'Cancel', 'affiliate-link-injector' ),
					'delete'            => __( 'Delete', 'affiliate-link-injector' ),
					'edit'              => __( 'Edit', 'affiliate-link-injector' ),
					'import'            => __( 'Import', 'affiliate-link-injector' ),
					'export'            => __( 'Export', 'affiliate-link-injector' ),
					'settings'          => __( 'Settings', 'affiliate-link-injector' ),
					'rules'             => __( 'Rules', 'affiliate-link-injector' ),
					'noRules'           => __( 'No rules configured yet.', 'affiliate-link-injector' ),
					'outputBuffer'      => __( 'Enable Output Buffer', 'affiliate-link-injector' ),
					'outputBufferDesc'  => __( 'Process all page output. Use only if links are not being modified.', 'affiliate-link-injector' ),
					'debugMode'         => __( 'Debug Mode', 'affiliate-link-injector' ),
					'debugModeDesc'     => __( 'Log processing details for troubleshooting.', 'affiliate-link-injector' ),
					'saveSettings'      => __( 'Save Settings', 'affiliate-link-injector' ),
					'mergeRules'        => __( 'Merge with existing rules', 'affiliate-link-injector' ),
					'replaceRules'      => __( 'Replace all rules', 'affiliate-link-injector' ),
					'selectFile'        => __( 'Select JSON file to import', 'affiliate-link-injector' ),
					'importRules'       => __( 'Import Rules', 'affiliate-link-injector' ),
				],
			]
		);

		// Set script translations for @wordpress/i18n.
		wp_set_script_translations(
			'affiliate-link-admin',
			'affiliate-link-injector',
			AFFILIATE_LINK_PATH . 'languages'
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

		// Simple container for React to mount into.
		include AFFILIATE_LINK_PATH . 'admin/views/settings-page.php';
	}
}
