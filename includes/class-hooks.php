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
	 * Whether we're currently processing (prevents infinite loops).
	 *
	 * @var bool
	 */
	private bool $is_processing = false;

	/**
	 * Constructor.
	 *
	 * @param Processor $processor Processor instance.
	 */
	public function __construct( Processor $processor ) {
		$this->processor = $processor;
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
		add_filter( 'render_block', [ $this, 'process_block' ], 999, 2 );

		// === BRICKS BUILDER ===
		// Process Bricks rendered content.
		add_filter( 'bricks/frontend/render_data', [ $this, 'process_bricks' ], 999, 3 );

		// === CLASSIC EDITOR / GENERAL CONTENT ===
		// Process the_content (after shortcodes, priority 15).
		add_filter( 'the_content', [ $this, 'process_content' ], 15 );

		// === WIDGETS ===
		add_filter( 'widget_text', [ $this, 'process_widget' ], 15 );
		add_filter( 'widget_text_content', [ $this, 'process_widget' ], 15 );
		add_filter( 'widget_block_content', [ $this, 'process_widget' ], 15 );

		// === EXCERPTS ===
		add_filter( 'the_excerpt', [ $this, 'process_content' ], 15 );
		add_filter( 'get_the_excerpt', [ $this, 'process_content' ], 15 );

		// === COMMENTS ===
		add_filter( 'comment_text', [ $this, 'process_comment' ], 15 );

		// === REST API ===
		add_filter( 'rest_prepare_post', [ $this, 'process_rest_post' ], 15, 3 );
		add_filter( 'rest_prepare_page', [ $this, 'process_rest_post' ], 15, 3 );

		// === OUTPUT BUFFER (Optional fallback) ===
		// This catches anything not processed by specific hooks.
		add_action( 'template_redirect', [ $this, 'maybe_start_output_buffer' ] );
	}

	/**
	 * Process Gutenberg block content.
	 *
	 * @param string $content Block HTML content.
	 * @param array  $block   Block data array.
	 * @return string Processed content.
	 */
	public function process_block( string $content, array $block ): string {
		// Skip in admin context.
		if ( $this->should_skip() ) {
			return $content;
		}

		return $this->safe_process( $content );
	}

	/**
	 * Process Bricks Builder content.
	 *
	 * @param string  $content Rendered content.
	 * @param WP_Post $post    Current post object.
	 * @param string  $area    Area being rendered (header, content, footer).
	 * @return string Processed content.
	 */
	public function process_bricks( string $content, WP_Post $post, string $area ): string {
		return $this->safe_process( $content );
	}

	/**
	 * Process the_content filter.
	 *
	 * @param string $content Post content.
	 * @return string Processed content.
	 */
	public function process_content( string $content ): string {
		if ( $this->should_skip() ) {
			return $content;
		}

		return $this->safe_process( $content );
	}

	/**
	 * Process widget content.
	 *
	 * @param string $content Widget content.
	 * @return string Processed content.
	 */
	public function process_widget( string $content ): string {
		return $this->safe_process( $content );
	}

	/**
	 * Process comment content.
	 *
	 * @param string $content Comment content.
	 * @return string Processed content.
	 */
	public function process_comment( string $content ): string {
		return $this->safe_process( $content );
	}

	/**
	 * Process REST API post response.
	 *
	 * @param WP_REST_Response $response Response object.
	 * @param WP_Post          $post     Post object.
	 * @param WP_REST_Request  $request  Request object.
	 * @return WP_REST_Response Modified response.
	 */
	public function process_rest_post( WP_REST_Response $response, WP_Post $post, WP_REST_Request $request ): WP_REST_Response {
		$data = $response->get_data();

		// Process content field.
		if ( isset( $data['content']['rendered'] ) ) {
			$data['content']['rendered'] = $this->safe_process( $data['content']['rendered'] );
		}

		// Process excerpt field.
		if ( isset( $data['excerpt']['rendered'] ) ) {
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
		$storage = new Storage();

		if ( ! $storage->is_output_buffer_enabled() ) {
			return;
		}

		// Don't buffer admin, AJAX, or REST requests.
		if ( is_admin() || wp_doing_ajax() || defined( 'REST_REQUEST' ) ) {
			return;
		}

		ob_start( [ $this, 'process_output_buffer' ] );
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
		$result = $this->processor->process_content( $content );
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

		// Skip for logged in admin users in preview mode (optional).
		// Uncomment to allow admins to see original links.
		// if ( current_user_can( 'manage_options' ) && is_preview() ) {
		//     return true;
		// }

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
