<?php
/**
 * Plugin Name:       Affiliate Link Injector
 * Plugin URI:        https://github.com/code-atlantic/affiliate-link-injector
 * Description:       Automatically appends affiliate tracking parameters to links targeting specific domains across all content contexts (Gutenberg, Bricks Builder, widgets, etc.).
 * Version:           1.0.1
 * Requires at least: 6.2
 * Requires PHP:      8.0
 * Author:            Daniel Iser
 * Author URI:        https://danieliser.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       affiliate-link-injector
 *
 * GitHub Plugin URI: https://github.com/code-atlantic/affiliate-link-injector
 * GitHub Branch:     main
 * Primary Branch:    main
 * Release Asset:     true
 *
 * @package AffiliateLink
 */

namespace AffiliateLink;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'AFFILIATE_LINK_VERSION', '1.0.1' );
define( 'AFFILIATE_LINK_FILE', __FILE__ );
define( 'AFFILIATE_LINK_PATH', plugin_dir_path( __FILE__ ) );
define( 'AFFILIATE_LINK_URL', plugin_dir_url( __FILE__ ) );

/**
 * Autoloader for plugin classes.
 *
 * @param string $class_name The fully-qualified class name.
 */
spl_autoload_register(
	function ( string $class_name ): void {
		// Only handle our namespace.
		if ( ! str_starts_with( $class_name, 'AffiliateLink\\' ) ) {
			return;
		}

		// Remove namespace prefix.
		$relative_class = substr( $class_name, strlen( 'AffiliateLink\\' ) );

		// Convert namespace separators to directory separators.
		$relative_path = str_replace( '\\', '/', $relative_class );

		// Build file path: class-{name}.php format.
		$parts      = explode( '/', $relative_path );
		$class_file = 'class-' . strtolower( str_replace( '_', '-', array_pop( $parts ) ) ) . '.php';

		if ( ! empty( $parts ) ) {
			$file = AFFILIATE_LINK_PATH . strtolower( implode( '/', $parts ) ) . '/' . $class_file;
		} else {
			$file = AFFILIATE_LINK_PATH . 'includes/' . $class_file;
		}

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
);

/**
 * Initialize the plugin.
 *
 * @return void
 */
function init(): void {
	// Load text domain.
	load_plugin_textdomain( 'affiliate-link-injector', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	// Initialize storage first (needed by other components).
	$storage = new Storage();

	// Initialize the link processor.
	$processor = new Processor( $storage );

	// Register hooks for content filtering.
	$hooks = new Hooks( $processor, $storage );
	$hooks->register();

	// Register REST API routes (must be registered for both admin and frontend).
	add_action(
		'rest_api_init',
		function () use ( $storage ) {
			$controller = new REST_Controller( $storage );
			$controller->register_routes();
		}
	);

	// Initialize admin interface (only in admin context).
	if ( is_admin() ) {
		$admin = new Admin( $storage );
		$admin->init();
	}
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\\init' );

/**
 * Plugin activation hook.
 *
 * @return void
 */
function activate(): void {
	// Set default options if not exists.
	if ( false === get_option( 'affiliate_link_rules' ) ) {
		update_option( 'affiliate_link_rules', [] );
	}

	if ( false === get_option( 'affiliate_link_settings' ) ) {
		update_option(
			'affiliate_link_settings',
			[
				'output_buffer_enabled' => false,
				'debug_mode'            => false,
			]
		);
	}
}
register_activation_hook( __FILE__, __NAMESPACE__ . '\\activate' );

/**
 * Plugin deactivation hook.
 *
 * @return void
 */
function deactivate(): void {
	// Clean up transients if any.
	delete_transient( 'affiliate_link_cache' );
}
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\\deactivate' );
