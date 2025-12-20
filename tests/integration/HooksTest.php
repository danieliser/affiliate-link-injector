<?php
/**
 * Integration tests for Hooks class
 *
 * @package AffiliateLink
 */

namespace AffiliateLink\Tests\Integration;

use AffiliateLink\Hooks;
use AffiliateLink\Processor;
use AffiliateLink\Rule;
use AffiliateLink\Storage;
use PHPUnit\Framework\TestCase;

/**
 * Class HooksTest
 *
 * Integration tests for the Hooks registration system.
 * Note: For full WordPress integration tests, consider using wp-env with WP_PHPUnit.
 */
class HooksTest extends TestCase {

	/**
	 * Storage instance
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Processor instance
	 *
	 * @var Processor
	 */
	private Processor $processor;

	/**
	 * Hooks instance
	 *
	 * @var Hooks
	 */
	private Hooks $hooks;

	/**
	 * Set up before each test
	 */
	protected function setUp(): void {
		global $wp_test_options, $wp_test_filters, $wp_test_actions, $wp_test_cache;
		$wp_test_options = [];
		$wp_test_filters = [];
		$wp_test_actions = [];
		$wp_test_cache   = [];

		$this->storage   = new Storage();
		$this->processor = new Processor( $this->storage );
		$this->hooks     = new Hooks( $this->processor, $this->storage );
	}

	/**
	 * Test hooks register correctly
	 */
	public function test_hooks_register_correctly(): void {
		global $wp_test_filters, $wp_test_actions;

		$this->hooks->register();

		// Check that filters were registered
		$this->assertArrayHasKey( 'render_block', $wp_test_filters );
		$this->assertArrayHasKey( 'the_content', $wp_test_filters );
		$this->assertArrayHasKey( 'widget_text', $wp_test_filters );
		$this->assertArrayHasKey( 'the_excerpt', $wp_test_filters );
		$this->assertArrayHasKey( 'comment_text', $wp_test_filters );
		$this->assertArrayHasKey( 'rest_prepare_post', $wp_test_filters );
		$this->assertArrayHasKey( 'bricks/frontend/render_data', $wp_test_filters );

		// Check that template_redirect action was registered
		$this->assertArrayHasKey( 'template_redirect', $wp_test_actions );
	}

	/**
	 * Test process_content method works
	 */
	public function test_process_content_method_works(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="https://example.com/page">Link</a>.</p>';

		$result = $this->hooks->process_content( $content );

		$this->assertStringContainsString( 'ref/95', $result );
	}

	/**
	 * Test process_block method
	 */
	public function test_process_block_method(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="https://example.com/page">Link</a>.</p>';
		$block   = [ 'blockName' => 'core/paragraph' ];

		$result = $this->hooks->process_block( $content, $block );

		$this->assertStringContainsString( 'ref/95', $result );
	}

	/**
	 * Test process_widget method
	 */
	public function test_process_widget_method(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'query',
				'query_params'   => [ 'ref' => '95' ],
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="https://example.com/page">Widget link</a>.</p>';

		$result = $this->hooks->process_widget( $content );

		$this->assertStringContainsString( 'ref=95', $result );
	}

	/**
	 * Test process_comment method
	 */
	public function test_process_comment_method(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = 'Check out <a href="https://example.com/page">this link</a>.';

		$result = $this->hooks->process_comment( $content );

		$this->assertStringContainsString( 'ref/95', $result );
	}

	/**
	 * Test loop prevention with is_processing flag
	 */
	public function test_loop_prevention(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="https://example.com/page">Link</a>.</p>';

		// First call should process
		$result1 = $this->hooks->process_content( $content );
		$this->assertStringContainsString( 'ref/95', $result1 );

		// Multiple sequential calls should still work (is_processing flag reset)
		$result2 = $this->hooks->process_content( $content );
		$this->assertStringContainsString( 'ref/95', $result2 );
	}

	/**
	 * Test maybe_start_output_buffer only starts when enabled
	 */
	public function test_maybe_start_output_buffer_when_disabled(): void {
		// Output buffer disabled by default
		$before_ob_level = ob_get_level();

		$this->hooks->maybe_start_output_buffer();

		$after_ob_level = ob_get_level();

		$this->assertEquals( $before_ob_level, $after_ob_level );
	}

	/**
	 * Test maybe_start_output_buffer starts when enabled
	 */
	public function test_maybe_start_output_buffer_when_enabled(): void {
		$this->storage->update_settings( [ 'output_buffer_enabled' => true ] );

		$before_ob_level = ob_get_level();

		$this->hooks->maybe_start_output_buffer();

		$after_ob_level = ob_get_level();

		$this->assertGreaterThan( $before_ob_level, $after_ob_level );

		// Clean up output buffer
		if ( ob_get_level() > $before_ob_level ) {
			ob_end_clean();
		}
	}

	/**
	 * Test process_output_buffer processes HTML
	 */
	public function test_process_output_buffer_processes_html(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$buffer = '<html><body><p><a href="https://example.com/page">Link</a>.</p></body></html>';

		$result = $this->hooks->process_output_buffer( $buffer );

		$this->assertStringContainsString( 'ref/95', $result );
	}
}
