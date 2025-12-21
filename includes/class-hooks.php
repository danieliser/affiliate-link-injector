<?php
/**
 * Hook Integration Layer
 *
 * Registers WordPress hooks to process content across all rendering contexts.
 *
 * @package AffiliateLink
 */

namespace AffiliateLink;

use WP_Post;
use WP_REST_Response;
use WP_REST_Request;

/**
 * Class Hooks
 *
 * Integrates the link processor with WordPress content filters.
 */
class Hooks {

	/**
	 * Processor instance.
	 *
	 * @var Processor
	 */
	private Processor $processor;

	/**
	 * Storage instance.
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Whether we're currently processing (prevents infinite loops).
	 *
	 * @var bool
	 */
	private bool $is_processing = false;

	/**
	 * Constructor.
	 *
	 * @param Processor $processor Processor instance.
	 * @param Storage   $storage   Storage instance.
	 */
	public function __construct( Processor $processor, Storage $storage ) {
		$this->processor = $processor;
		$this->storage   = $storage;
	}

	/**
	 * Register all content processing hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		// Only register on frontend.
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		// === GUTENBERG BLOCKS ===
		// Process all block output (priority 999 = late, after other filters).
		add_filter( 'render_block', array( $this, 'process_block' ), 999, 2 );

		// === BRICKS BUILDER ===
		// Process Bricks rendered content.
		add_filter( 'bricks/frontend/render_data', array( $this, 'process_bricks' ), 999, 3 );

		// === CLASSIC EDITOR / GENERAL CONTENT ===
		// Process the_content (after shortcodes, priority 15).
		add_filter( 'the_content', array( $this, 'process_content' ), 15 );

		// === WIDGETS ===
		add_filter( 'widget_text', array( $this, 'process_widget' ), 15 );
		add_filter( 'widget_text_content', array( $this, 'process_widget' ), 15 );
		add_filter( 'widget_block_content', array( $this, 'process_widget' ), 15 );

		// === EXCERPTS ===
		add_filter( 'the_excerpt', array( $this, 'process_content' ), 15 );
		add_filter( 'get_the_excerpt', array( $this, 'process_content' ), 15 );

		// === COMMENTS ===
		add_filter( 'comment_text', array( $this, 'process_comment' ), 15 );

		// === REST API ===
		add_filter( 'rest_prepare_post', array( $this, 'process_rest_post' ), 15, 3 );
		add_filter( 'rest_prepare_page', array( $this, 'process_rest_post' ), 15, 3 );

		// === OUTPUT BUFFER (Optional fallback) ===
		// This catches anything not processed by specific hooks.
		add_action( 'template_redirect', array( $this, 'maybe_start_output_buffer' ) );
	}

	/**
	 * Process Gutenberg block content.
	 *
	 * Uses defensive typing for WordPress ecosystem compatibility.
	 *
	 * @param mixed $content Block HTML content.
	 * @param mixed $block   Block data array.
	 * @return string Processed content.
	 */
	public function process_block( $content, $block = array() ): string {
		// Defensive: ensure we have a string.
		if ( ! is_string( $content ) ) {
			return is_scalar( $content ) ? (string) $content : '';
		}

		// Skip in admin context.
		if ( $this->should_skip() ) {
			return $content;
		}

		return $this->safe_process( $content );
	}

	/**
	 * Process Bricks Builder content.
	 *
	 * Uses defensive typing for WordPress ecosystem compatibility.
	 *
	 * @param mixed $content Rendered content.
	 * @param mixed $post    Current post object (may be null for headers/footers).
	 * @param mixed $area    Area being rendered (header, content, footer).
	 * @return string Processed content.
	 */
	public function process_bricks( $content, $post = null, $area = '' ): string {
		// Defensive: ensure we have a string.
		if ( ! is_string( $content ) ) {
			return is_scalar( $content ) ? (string) $content : '';
		}

		return $this->safe_process( $content );
	}

	/**
	 * Process the_content filter.
	 *
	 * Uses defensive typing for WordPress ecosystem compatibility.
	 *
	 * @param mixed $content Post content.
	 * @return string Processed content.
	 */
	public function process_content( $content ): string {
		// Defensive: ensure we have a string.
		if ( ! is_string( $content ) ) {
			return is_scalar( $content ) ? (string) $content : '';
		}

		if ( $this->should_skip() ) {
			return $content;
		}

		return $this->safe_process( $content );
	}

	/**
	 * Process widget content.
	 *
	 * Uses defensive typing for WordPress ecosystem compatibility.
	 *
	 * @param mixed $content Widget content.
	 * @return string Processed content.
	 */
	public function process_widget( $content ): string {
		// Defensive: ensure we have a string.
		if ( ! is_string( $content ) ) {
			return is_scalar( $content ) ? (string) $content : '';
		}

		return $this->safe_process( $content );
	}

	/**
	 * Process comment content.
	 *
	 * Uses defensive typing for WordPress ecosystem compatibility.
	 *
	 * @param mixed $content Comment content.
	 * @return string Processed content.
	 */
	public function process_comment( $content ): string {
		// Defensive: ensure we have a string.
		if ( ! is_string( $content ) ) {
			return is_scalar( $content ) ? (string) $content : '';
		}

		return $this->safe_process( $content );
	}

	/**
	 * Process REST API post response.
	 *
	 * Uses defensive typing for WordPress ecosystem compatibility.
	 *
	 * @param mixed $response Response object.
	 * @param mixed $post     Post object.
	 * @param mixed $request  Request object.
	 * @return WP_REST_Response|mixed Modified response or original if invalid.
	 */
	public function process_rest_post( $response, $post = null, $request = null ) {
		// Defensive: ensure we have the expected types.
		if ( ! $response instanceof WP_REST_Response ) {
			return $response;
		}

		$data = $response->get_data();

		// Process content field.
		if ( isset( $data['content']['rendered'] ) && is_string( $data['content']['rendered'] ) ) {
			$data['content']['rendered'] = $this->safe_process( $data['content']['rendered'] );
		}

		// Process excerpt field.
		if ( isset( $data['excerpt']['rendered'] ) && is_string( $data['excerpt']['rendered'] ) ) {
			$data['excerpt']['rendered'] = $this->safe_process( $data['excerpt']['rendered'] );
		}

		$response->set_data( $data );

		return $response;
	}

	/**
	 * Maybe start output buffer for comprehensive fallback.
	 *
	 * @return void
	 */
	public function maybe_start_output_buffer(): void {
		// Check if output buffer is enabled in settings.
		if ( ! $this->storage->is_output_buffer_enabled() ) {
			return;
		}

		// Don't buffer admin, AJAX, or REST requests.
		if ( is_admin() || wp_doing_ajax() || defined( 'REST_REQUEST' ) ) {
			return;
		}

		ob_start( array( $this, 'process_output_buffer' ) );
	}

	/**
	 * Process output buffer content.
	 *
	 * @param string $buffer Output buffer content.
	 * @return string Processed content.
	 */
	public function process_output_buffer( string $buffer ): string {
		// Only process HTML responses.
		if ( ! $this->is_html_response() ) {
			return $buffer;
		}

		return $this->safe_process( $buffer );
	}

	/**
	 * Safely process content with loop prevention.
	 *
	 * @param string $content Content to process.
	 * @return string Processed content.
	 */
	private function safe_process( string $content ): string {
		// Prevent infinite loops from nested filter calls.
		if ( $this->is_processing ) {
			return $content;
		}

		$this->is_processing = true;
		$result              = $this->processor->process_content( $content );
		$this->is_processing = false;

		return $result;
	}

	/**
	 * Check if processing should be skipped.
	 *
	 * @return bool True if should skip processing.
	 */
	private function should_skip(): bool {
		// Skip in admin (unless AJAX).
		if ( is_admin() && ! wp_doing_ajax() ) {
			return true;
		}

		// Skip feed requests.
		if ( is_feed() ) {
			return true;
		}

		// Skip robots.txt and similar.
		if ( is_robots() || is_favicon() ) {
			return true;
		}

		/**
		 * Filter whether to skip affiliate link processing.
		 *
		 * @param bool $skip Whether to skip processing.
		 */
		return apply_filters( 'affiliate_link_injector/skip_processing', false );
	}

	/**
	 * Check if current response is HTML.
	 *
	 * @return bool True if HTML response.
	 */
	private function is_html_response(): bool {
		$headers = headers_list();

		foreach ( $headers as $header ) {
			if ( stripos( $header, 'content-type:' ) === 0 ) {
				return stripos( $header, 'text/html' ) !== false;
			}
		}

		// Default to true if no content-type header found.
		return true;
	}
}
