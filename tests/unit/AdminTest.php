<?php
/**
 * Tests for Admin class
 *
 * @package AffiliateLink
 */

namespace AffiliateLink\Tests\Unit;

use AffiliateLink\Admin;
use AffiliateLink\Storage;
use PHPUnit\Framework\TestCase;

/**
 * Class AdminTest
 *
 * Tests for the admin settings page controller.
 */
class AdminTest extends TestCase {

	/**
	 * Storage instance
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Admin instance
	 *
	 * @var Admin
	 */
	private Admin $admin;

	/**
	 * Set up before each test
	 */
	protected function setUp(): void {
		global $wp_test_options, $wp_test_actions, $wp_test_admin_pages, $wp_test_enqueued_styles, $wp_test_enqueued_scripts, $wp_test_current_user_can;

		// Reset global state
		$wp_test_options          = [];
		$wp_test_actions          = [];
		$wp_test_admin_pages      = [];
		$wp_test_enqueued_styles  = [];
		$wp_test_enqueued_scripts = [];
		$wp_test_current_user_can = true;

		// Create instances
		$this->storage = new Storage();
		$this->admin   = new Admin( $this->storage );

		// Define plugin constants needed for admin
		if ( ! defined( 'AFFILIATE_LINK_PATH' ) ) {
			define( 'AFFILIATE_LINK_PATH', dirname( dirname( __DIR__ ) ) . '/' );
		}
		if ( ! defined( 'AFFILIATE_LINK_URL' ) ) {
			define( 'AFFILIATE_LINK_URL', 'http://example.com/wp-content/plugins/affiliate-link-injector/' );
		}
		if ( ! defined( 'AFFILIATE_LINK_VERSION' ) ) {
			define( 'AFFILIATE_LINK_VERSION', '1.0.2' );
		}
	}

	/**
	 * Test constructor stores storage instance
	 */
	public function test_constructor_stores_storage_instance(): void {
		$storage = new Storage();
		$admin   = new Admin( $storage );

		// Use reflection to verify private property
		$reflection = new \ReflectionClass( $admin );
		$property   = $reflection->getProperty( 'storage' );
		$property->setAccessible( true );

		$this->assertSame( $storage, $property->getValue( $admin ) );
	}

	/**
	 * Test init registers correct hooks
	 */
	public function test_init_registers_correct_hooks(): void {
		global $wp_test_actions;

		$this->admin->init();

		// Verify admin_menu hook was registered
		$this->assertArrayHasKey( 'admin_menu', $wp_test_actions );
		$this->assertCount( 1, $wp_test_actions['admin_menu'] );
		$this->assertSame( [ $this->admin, 'register_menu' ], $wp_test_actions['admin_menu'][0]['function'] );

		// Verify admin_enqueue_scripts hook was registered
		$this->assertArrayHasKey( 'admin_enqueue_scripts', $wp_test_actions );
		$this->assertCount( 1, $wp_test_actions['admin_enqueue_scripts'] );
		$this->assertSame( [ $this->admin, 'enqueue_assets' ], $wp_test_actions['admin_enqueue_scripts'][0]['function'] );
	}

	/**
	 * Test register_menu calls add_options_page with correct parameters
	 */
	public function test_register_menu_calls_add_options_page_correctly(): void {
		global $wp_test_admin_pages;

		$this->admin->register_menu();

		// Verify page was registered
		$this->assertCount( 1, $wp_test_admin_pages );
		$page = $wp_test_admin_pages[0];

		// Verify parameters
		$this->assertSame( 'Affiliate Link Injector', $page['page_title'] );
		$this->assertSame( 'Affiliate Links', $page['menu_title'] );
		$this->assertSame( 'manage_options', $page['capability'] );
		$this->assertSame( 'affiliate-link-injector', $page['menu_slug'] );
		$this->assertSame( [ $this->admin, 'render_page' ], $page['callback'] );
	}

	/**
	 * Test enqueue_assets does nothing on wrong hook
	 */
	public function test_enqueue_assets_does_nothing_on_wrong_hook(): void {
		global $wp_test_enqueued_styles, $wp_test_enqueued_scripts;

		// Call with wrong hook
		$this->admin->enqueue_assets( 'index.php' );

		// Verify nothing was enqueued
		$this->assertEmpty( $wp_test_enqueued_styles );
		$this->assertEmpty( $wp_test_enqueued_scripts );
	}

	/**
	 * Test enqueue_assets enqueues styles and scripts on correct hook
	 */
	public function test_enqueue_assets_enqueues_on_correct_hook(): void {
		global $wp_test_enqueued_styles, $wp_test_enqueued_scripts, $wp_test_localized_scripts;

		// Call with correct hook
		$this->admin->enqueue_assets( 'settings_page_affiliate-link-injector' );

		// Verify wp-components style was enqueued
		$this->assertArrayHasKey( 'wp-components', $wp_test_enqueued_styles );

		// Verify admin style was enqueued
		$this->assertArrayHasKey( 'affiliate-link-admin', $wp_test_enqueued_styles );
		$style = $wp_test_enqueued_styles['affiliate-link-admin'];
		$this->assertStringContainsString( 'build/index.css', $style['src'] );
		$this->assertContains( 'wp-components', $style['deps'] );
		// Version comes from asset file or constant - just verify it exists
		$this->assertNotEmpty( $style['version'] );

		// Verify admin script was enqueued
		$this->assertArrayHasKey( 'affiliate-link-admin', $wp_test_enqueued_scripts );
		$script = $wp_test_enqueued_scripts['affiliate-link-admin'];
		$this->assertStringContainsString( 'build/index.js', $script['src'] );
		$this->assertTrue( $script['in_footer'] );

		// Verify script was localized with correct data
		$this->assertArrayHasKey( 'affiliate-link-admin', $wp_test_localized_scripts );
		$localized = $wp_test_localized_scripts['affiliate-link-admin'];
		$this->assertSame( 'affiliateLinkAdmin', $localized['object_name'] );
		$this->assertArrayHasKey( 'restUrl', $localized['data'] );
		$this->assertArrayHasKey( 'nonce', $localized['data'] );
		$this->assertArrayHasKey( 'pluginUrl', $localized['data'] );
		$this->assertArrayHasKey( 'i18n', $localized['data'] );

		// Verify i18n strings are present
		$i18n = $localized['data']['i18n'];
		$this->assertArrayHasKey( 'confirmDelete', $i18n );
		$this->assertArrayHasKey( 'saving', $i18n );
		$this->assertArrayHasKey( 'saved', $i18n );
		$this->assertArrayHasKey( 'error', $i18n );
	}

	/**
	 * Test enqueue_assets uses fallback dependencies when asset file doesn't exist
	 */
	public function test_enqueue_assets_uses_fallback_dependencies(): void {
		global $wp_test_enqueued_scripts;

		// Ensure asset file doesn't exist for this test
		$asset_file = AFFILIATE_LINK_PATH . 'build/index.asset.php';
		$backup     = null;
		if ( file_exists( $asset_file ) ) {
			$backup = file_get_contents( $asset_file );
			unlink( $asset_file );
		}

		try {
			// Call enqueue
			$this->admin->enqueue_assets( 'settings_page_affiliate-link-injector' );

			// Verify script was enqueued with fallback dependencies
			$this->assertArrayHasKey( 'affiliate-link-admin', $wp_test_enqueued_scripts );
			$script = $wp_test_enqueued_scripts['affiliate-link-admin'];

			// Fallback dependencies should include WordPress components
			$this->assertIsArray( $script['deps'] );
			$this->assertContains( 'wp-element', $script['deps'] );
			$this->assertContains( 'wp-components', $script['deps'] );
			$this->assertContains( 'wp-api-fetch', $script['deps'] );
			$this->assertContains( 'wp-i18n', $script['deps'] );
			$this->assertContains( 'wp-notices', $script['deps'] );
		} finally {
			// Restore asset file if it existed
			if ( $backup !== null ) {
				file_put_contents( $asset_file, $backup );
			}
		}
	}

	/**
	 * Test render_page returns early without manage_options capability
	 */
	public function test_render_page_returns_early_without_capability(): void {
		global $wp_test_current_user_can;

		// Set user as not having manage_options
		$wp_test_current_user_can = false;

		// Capture output
		ob_start();
		$this->admin->render_page();
		$output = ob_get_clean();

		// Verify template was NOT included (no output when user lacks capability)
		$this->assertEmpty( $output, 'render_page should produce no output without manage_options capability' );
	}

	/**
	 * Test render_page includes template file with capability
	 */
	public function test_render_page_includes_template_with_capability(): void {
		global $wp_test_current_user_can;

		// Set user as having manage_options
		$wp_test_current_user_can = true;

		// Capture output
		ob_start();
		$this->admin->render_page();
		$output = ob_get_clean();

		// Verify template was included - check for expected content from settings-page.php
		// The real template contains these elements
		$this->assertStringContainsString( 'ali-app-root', $output, 'Template should include React mount point' );
		$this->assertNotEmpty( $output, 'render_page should produce output with manage_options capability' );
	}

	/**
	 * Test PAGE_SLUG constant is correctly defined
	 */
	public function test_page_slug_constant_is_defined(): void {
		$this->assertSame( 'affiliate-link-injector', Admin::PAGE_SLUG );
	}

	/**
	 * Test enqueue_assets creates correct REST URL
	 */
	public function test_enqueue_assets_creates_correct_rest_url(): void {
		global $wp_test_localized_scripts;

		$this->admin->enqueue_assets( 'settings_page_affiliate-link-injector' );

		$localized = $wp_test_localized_scripts['affiliate-link-admin'];
		$this->assertStringContainsString( 'affiliate-link-injector/v1/', $localized['data']['restUrl'] );
	}

	/**
	 * Test enqueue_assets sets correct plugin URL
	 */
	public function test_enqueue_assets_sets_correct_plugin_url(): void {
		global $wp_test_localized_scripts;

		$this->admin->enqueue_assets( 'settings_page_affiliate-link-injector' );

		$localized = $wp_test_localized_scripts['affiliate-link-admin'];
		$this->assertSame( AFFILIATE_LINK_URL, $localized['data']['pluginUrl'] );
	}

	/**
	 * Test enqueue_assets creates nonce for REST API
	 */
	public function test_enqueue_assets_creates_nonce(): void {
		global $wp_test_localized_scripts;

		$this->admin->enqueue_assets( 'settings_page_affiliate-link-injector' );

		$localized = $wp_test_localized_scripts['affiliate-link-admin'];
		$this->assertNotEmpty( $localized['data']['nonce'] );
		$this->assertIsString( $localized['data']['nonce'] );
	}

	/**
	 * Test all required i18n strings are present
	 */
	public function test_all_required_i18n_strings_are_present(): void {
		global $wp_test_localized_scripts;

		$this->admin->enqueue_assets( 'settings_page_affiliate-link-injector' );

		$i18n = $wp_test_localized_scripts['affiliate-link-admin']['data']['i18n'];

		// Required strings for functionality
		$required_strings = [
			'confirmDelete',
			'saving',
			'saved',
			'error',
			'importSuccess',
			'exportReady',
			'addNewRule',
			'editRule',
			'domain',
			'label',
			'format',
			'path',
			'query',
			'affiliatePath',
			'queryParams',
			'enabled',
			'includeSubdomains',
			'excludePaths',
			'save',
			'cancel',
			'delete',
			'edit',
			'import',
			'export',
			'settings',
			'rules',
			'noRules',
			'outputBuffer',
			'outputBufferDesc',
			'debugMode',
			'debugModeDesc',
			'saveSettings',
			'mergeRules',
			'replaceRules',
			'selectFile',
			'importRules',
		];

		foreach ( $required_strings as $string ) {
			$this->assertArrayHasKey( $string, $i18n, "Missing i18n string: {$string}" );
			$this->assertNotEmpty( $i18n[ $string ], "Empty i18n string: {$string}" );
		}
	}
}
