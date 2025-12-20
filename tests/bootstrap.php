<?php
/**
 * PHPUnit Bootstrap
 */

// Load WordPress test environment if available (for integration tests)
// For unit tests, we mock WordPress functions

if ( ! defined( 'ALI_TESTING' ) ) {
	define( 'ALI_TESTING', true );
}

// Define ABSPATH for WordPress compatibility
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}

// Mock WordPress functions for unit tests
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $str ) {
		return trim( strip_tags( $str ) );
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) );
	}
}

if ( ! function_exists( 'wp_generate_uuid4' ) ) {
	function wp_generate_uuid4() {
		return sprintf(
			'%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
			mt_rand( 0, 0xffff ), mt_rand( 0, 0xffff ),
			mt_rand( 0, 0xffff ),
			mt_rand( 0, 0x0fff ) | 0x4000,
			mt_rand( 0, 0x3fff ) | 0x8000,
			mt_rand( 0, 0xffff ), mt_rand( 0, 0xffff ), mt_rand( 0, 0xffff )
		);
	}
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		return $text;
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $text, $domain = 'default' ) {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_html_e' ) ) {
	function esc_html_e( $text, $domain = 'default' ) {
		echo htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'wp_parse_args' ) ) {
	function wp_parse_args( $args, $defaults = array() ) {
		return array_merge( $defaults, $args );
	}
}

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $option, $default = false ) {
		global $wp_test_options;
		return $wp_test_options[$option] ?? $default;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	function update_option( $option, $value ) {
		global $wp_test_options;
		$wp_test_options[$option] = $value;
		return true;
	}
}

if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( $url, $component );
	}
}

if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( $args, $url ) {
		$parsed = parse_url( $url );
		$query = [];
		if ( isset( $parsed['query'] ) ) {
			parse_str( $parsed['query'], $query );
		}
		$query = array_merge( $query, $args );

		$result = $parsed['scheme'] . '://' . $parsed['host'];
		if ( isset( $parsed['port'] ) ) {
			$result .= ':' . $parsed['port'];
		}
		if ( isset( $parsed['path'] ) ) {
			$result .= $parsed['path'];
		}
		if ( ! empty( $query ) ) {
			$result .= '?' . http_build_query( $query );
		}
		if ( isset( $parsed['fragment'] ) ) {
			$result .= '#' . $parsed['fragment'];
		}
		return $result;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $value, ...$args ) {
		return $value;
	}
}

if ( ! function_exists( 'do_action' ) ) {
	function do_action( $tag, ...$args ) {
		// No-op for tests
	}
}

// Initialize test options storage
global $wp_test_options;
$wp_test_options = [];

// Mock additional WordPress functions needed by the plugin

if ( ! function_exists( 'plugin_dir_path' ) ) {
	function plugin_dir_path( $file ) {
		return dirname( $file ) . '/';
	}
}

if ( ! function_exists( 'plugin_dir_url' ) ) {
	function plugin_dir_url( $file ) {
		return 'http://example.com/wp-content/plugins/' . basename( dirname( $file ) ) . '/';
	}
}

if ( ! function_exists( 'plugin_basename' ) ) {
	function plugin_basename( $file ) {
		return basename( dirname( $file ) ) . '/' . basename( $file );
	}
}

if ( ! function_exists( 'load_plugin_textdomain' ) ) {
	function load_plugin_textdomain( $domain, $deprecated = false, $plugin_rel_path = false ) {
		return true;
	}
}

if ( ! function_exists( 'is_admin' ) ) {
	function is_admin() {
		return false;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
		global $wp_test_actions;
		if ( ! isset( $wp_test_actions ) ) {
			$wp_test_actions = [];
		}
		$wp_test_actions[ $tag ][] = [
			'function' => $callback,
			'priority' => $priority,
			'args'     => $accepted_args,
		];
		// For testing, immediately call plugins_loaded action
		if ( $tag === 'plugins_loaded' && is_callable( $callback ) ) {
			call_user_func( $callback );
		}
		return true;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
		global $wp_test_filters;
		if ( ! isset( $wp_test_filters ) ) {
			$wp_test_filters = [];
		}
		$wp_test_filters[ $tag ][] = [
			'function' => $callback,
			'priority' => $priority,
			'args'     => $accepted_args,
		];
		return true;
	}
}

if ( ! function_exists( 'register_activation_hook' ) ) {
	function register_activation_hook( $file, $callback ) {
		return true;
	}
}

if ( ! function_exists( 'register_deactivation_hook' ) ) {
	function register_deactivation_hook( $file, $callback ) {
		return true;
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( $transient ) {
		return true;
	}
}

// Mock wp_cache functions for object caching tests
global $wp_test_cache;
$wp_test_cache = [];

if ( ! function_exists( 'wp_cache_get' ) ) {
	function wp_cache_get( $key, $group = '', $force = false, &$found = null ) {
		global $wp_test_cache;
		$cache_key = $group . ':' . $key;
		$found = isset( $wp_test_cache[ $cache_key ] );
		return $found ? $wp_test_cache[ $cache_key ] : false;
	}
}

if ( ! function_exists( 'wp_cache_set' ) ) {
	function wp_cache_set( $key, $data, $group = '', $expire = 0 ) {
		global $wp_test_cache;
		$cache_key = $group . ':' . $key;
		$wp_test_cache[ $cache_key ] = $data;
		return true;
	}
}

if ( ! function_exists( 'wp_cache_delete' ) ) {
	function wp_cache_delete( $key, $group = '' ) {
		global $wp_test_cache;
		$cache_key = $group . ':' . $key;
		unset( $wp_test_cache[ $cache_key ] );
		return true;
	}
}

if ( ! function_exists( 'wp_doing_ajax' ) ) {
	function wp_doing_ajax() {
		return false;
	}
}

if ( ! function_exists( 'is_feed' ) ) {
	function is_feed() {
		return false;
	}
}

if ( ! function_exists( 'is_robots' ) ) {
	function is_robots() {
		return false;
	}
}

if ( ! function_exists( 'is_favicon' ) ) {
	function is_favicon() {
		return false;
	}
}

if ( ! function_exists( 'headers_list' ) ) {
	function headers_list() {
		return [ 'Content-Type: text/html; charset=UTF-8' ];
	}
}

/**
 * Mock WP_HTML_Tag_Processor for testing
 *
 * This is a simplified mock of the WordPress HTML Tag Processor.
 */
if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
	class WP_HTML_Tag_Processor {
		private string $html;
		private int $position = 0;
		private array $matches = [];
		private int $current_match = -1;
		private array $attribute_updates = [];

		public function __construct( string $html ) {
			$this->html = $html;
			// Find all anchor tags
			preg_match_all( '/<a\s[^>]*>/i', $html, $this->matches, PREG_OFFSET_CAPTURE );
		}

		public function next_tag( ?string $tag = null ): bool {
			$this->current_match++;
			return isset( $this->matches[0][ $this->current_match ] );
		}

		public function get_attribute( string $name ): ?string {
			if ( ! isset( $this->matches[0][ $this->current_match ] ) ) {
				return null;
			}
			$tag = $this->matches[0][ $this->current_match ][0];

			// Extract attribute value
			if ( preg_match( '/' . preg_quote( $name, '/' ) . '=["\']([^"\']*)["\']/', $tag, $match ) ) {
				return $match[1];
			}
			return null;
		}

		public function set_attribute( string $name, string $value ): void {
			if ( ! isset( $this->matches[0][ $this->current_match ] ) ) {
				return;
			}
			$this->attribute_updates[ $this->current_match ] = [
				'name'  => $name,
				'value' => $value,
			];
		}

		public function get_updated_html(): string {
			$html   = $this->html;
			$offset = 0;

			foreach ( $this->attribute_updates as $match_index => $update ) {
				if ( ! isset( $this->matches[0][ $match_index ] ) ) {
					continue;
				}
				$tag       = $this->matches[0][ $match_index ][0];
				$position  = $this->matches[0][ $match_index ][1] + $offset;
				$attr_name = $update['name'];
				$new_value = $update['value'];

				// Replace the attribute in the tag
				$new_tag = preg_replace(
					'/' . preg_quote( $attr_name, '/' ) . '=["\'][^"\']*["\']/',
					$attr_name . '="' . htmlspecialchars( $new_value, ENT_QUOTES ) . '"',
					$tag
				);

				$html    = substr_replace( $html, $new_tag, $position, strlen( $tag ) );
				$offset += strlen( $new_tag ) - strlen( $tag );
			}

			return $html;
		}
	}
}

// Mock admin functions for Admin class tests
if ( ! function_exists( 'add_options_page' ) ) {
	function add_options_page( $page_title, $menu_title, $capability, $menu_slug, $callback ) {
		global $wp_test_admin_pages;
		if ( ! isset( $wp_test_admin_pages ) ) {
			$wp_test_admin_pages = [];
		}
		$wp_test_admin_pages[] = [
			'page_title' => $page_title,
			'menu_title' => $menu_title,
			'capability' => $capability,
			'menu_slug'  => $menu_slug,
			'callback'   => $callback,
		];
		return true;
	}
}

if ( ! function_exists( 'wp_enqueue_style' ) ) {
	function wp_enqueue_style( $handle, $src = '', $deps = [], $ver = false, $media = 'all' ) {
		global $wp_test_enqueued_styles;
		if ( ! isset( $wp_test_enqueued_styles ) ) {
			$wp_test_enqueued_styles = [];
		}
		$wp_test_enqueued_styles[ $handle ] = [
			'src'     => $src,
			'deps'    => $deps,
			'version' => $ver,
			'media'   => $media,
		];
		return true;
	}
}

if ( ! function_exists( 'wp_enqueue_script' ) ) {
	function wp_enqueue_script( $handle, $src = '', $deps = [], $ver = false, $in_footer = false ) {
		global $wp_test_enqueued_scripts;
		if ( ! isset( $wp_test_enqueued_scripts ) ) {
			$wp_test_enqueued_scripts = [];
		}
		$wp_test_enqueued_scripts[ $handle ] = [
			'src'       => $src,
			'deps'      => $deps,
			'version'   => $ver,
			'in_footer' => $in_footer,
		];
		return true;
	}
}

if ( ! function_exists( 'wp_localize_script' ) ) {
	function wp_localize_script( $handle, $object_name, $data ) {
		global $wp_test_localized_scripts;
		if ( ! isset( $wp_test_localized_scripts ) ) {
			$wp_test_localized_scripts = [];
		}
		$wp_test_localized_scripts[ $handle ] = [
			'object_name' => $object_name,
			'data'        => $data,
		];
		return true;
	}
}

if ( ! function_exists( 'wp_set_script_translations' ) ) {
	function wp_set_script_translations( $handle, $domain, $path ) {
		return true;
	}
}

if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $capability ) {
		global $wp_test_current_user_can;
		return $wp_test_current_user_can ?? true;
	}
}

if ( ! function_exists( 'rest_url' ) ) {
	function rest_url( $path = '' ) {
		return 'http://example.com/wp-json/' . ltrim( $path, '/' );
	}
}

if ( ! function_exists( 'wp_create_nonce' ) ) {
	function wp_create_nonce( $action ) {
		return 'test_nonce_' . md5( $action );
	}
}

/**
 * Mock WP_Error class for testing
 */
if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private string $code;
		private string $message;
		private $data;

		public function __construct( string $code = '', string $message = '', $data = '' ) {
			$this->code    = $code;
			$this->message = $message;
			$this->data    = $data;
		}

		public function get_error_code(): string {
			return $this->code;
		}

		public function get_error_message(): string {
			return $this->message;
		}

		public function get_error_data() {
			return $this->data;
		}
	}
}

/**
 * Mock WP_REST_Request class for testing
 */
if ( ! class_exists( 'WP_REST_Request' ) ) {
	class WP_REST_Request {
		// Base class for MockWPRESTRequest to extend
	}
}

/**
 * Mock WP_REST_Response class for testing
 */
if ( ! class_exists( 'WP_REST_Response' ) ) {
	class WP_REST_Response {
		private $data;
		private array $headers = [];

		public function __construct( $data = null ) {
			$this->data = $data;
		}

		public function get_data() {
			return $this->data;
		}

		public function header( string $key, $value ): void {
			$this->headers[ $key ] = $value;
		}

		public function get_headers(): array {
			return $this->headers;
		}
	}
}

/**
 * Mock WP_REST_Controller class for testing
 */
if ( ! class_exists( 'WP_REST_Controller' ) ) {
	class WP_REST_Controller {
		// Base class for REST_Controller to extend
	}
}

/**
 * Mock WP_REST_Server class for testing
 */
if ( ! class_exists( 'WP_REST_Server' ) ) {
	class WP_REST_Server {
		const READABLE   = 'GET';
		const CREATABLE  = 'POST';
		const EDITABLE   = 'PUT,PATCH,POST';
		const DELETABLE  = 'DELETE';
		const ALLMETHODS = 'GET,POST,PUT,PATCH,DELETE';
	}
}

if ( ! function_exists( 'rest_ensure_response' ) ) {
	function rest_ensure_response( $response ) {
		if ( $response instanceof WP_REST_Response ) {
			return $response;
		}
		return new WP_REST_Response( $response );
	}
}

if ( ! function_exists( 'register_rest_route' ) ) {
	function register_rest_route( string $namespace, string $route, array $args = [], bool $override = false ): bool {
		// Mock implementation - just return true
		return true;
	}
}

if ( ! function_exists( 'get_bloginfo' ) ) {
	function get_bloginfo( string $show = '' ) {
		if ( $show === 'version' ) {
			return '6.4.0';
		}
		return '';
	}
}

// Autoload plugin classes
require_once dirname( __DIR__ ) . '/affiliate-link-injector.php';
