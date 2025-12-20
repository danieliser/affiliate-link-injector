<?php
/**
 * Tests for Processor class
 *
 * @package AffiliateLink
 */

namespace AffiliateLink\Tests\Unit;

use AffiliateLink\Processor;
use AffiliateLink\Rule;
use AffiliateLink\Storage;
use PHPUnit\Framework\TestCase;

/**
 * Class ProcessorTest
 *
 * Tests for the link processing engine.
 */
class ProcessorTest extends TestCase {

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
	 * Set up before each test
	 */
	protected function setUp(): void {
		global $wp_test_options;
		$wp_test_options = [];
		$this->storage   = new Storage();
		$this->processor = new Processor( $this->storage );
	}

	/**
	 * Test process_content with no links returns unchanged
	 */
	public function test_process_content_no_links_returns_unchanged(): void {
		$content = '<p>This is plain text with no links.</p>';

		$result = $this->processor->process_content( $content );

		$this->assertEquals( $content, $result );
	}

	/**
	 * Test process_content with no rules returns unchanged
	 */
	public function test_process_content_no_rules_returns_unchanged(): void {
		$content = '<p>Check out <a href="https://example.com">this link</a>.</p>';

		$result = $this->processor->process_content( $content );

		$this->assertEquals( $content, $result );
	}

	/**
	 * Test process_content with no matching domains returns unchanged
	 */
	public function test_process_content_no_matching_domains_returns_unchanged(): void {
		$rule = new Rule(
			[
				'domain'         => 'wpfusion.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p>Check out <a href="https://example.com">this link</a>.</p>';

		$result = $this->processor->process_content( $content );

		$this->assertEquals( $content, $result );
	}

	/**
	 * Test path-based affiliate injection works
	 */
	public function test_path_affiliate_injection_works(): void {
		$rule = new Rule(
			[
				'domain'         => 'wpfusion.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p>Check out <a href="https://wpfusion.com/docs">WP Fusion</a>.</p>';

		$result = $this->processor->process_content( $content );

		$this->assertStringContainsString( 'https://wpfusion.com/docs/ref/95', $result );
	}

	/**
	 * Test query-based affiliate injection works
	 */
	public function test_query_affiliate_injection_works(): void {
		$rule = new Rule(
			[
				'domain'       => 'example.com',
				'format'       => 'query',
				'query_params' => [ 'ref' => '95', 'campaign' => 'test' ],
				'enabled'      => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p>Check out <a href="https://example.com/page">Example</a>.</p>';

		$result = $this->processor->process_content( $content );

		$this->assertStringContainsString( 'ref=95', $result );
		$this->assertStringContainsString( 'campaign=test', $result );
	}

	/**
	 * Test duplicate detection prevents double-append
	 */
	public function test_duplicate_detection_prevents_double_append(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="https://example.com/page/ref/95">Already has affiliate</a>.</p>';

		$result = $this->processor->process_content( $content );

		// Should only have one occurrence of ref/95
		$this->assertEquals( 1, substr_count( $result, 'ref/95' ) );
	}

	/**
	 * Test fragment preservation
	 */
	public function test_fragment_preservation(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="https://example.com/page#section">Link with anchor</a>.</p>';

		$result = $this->processor->process_content( $content );

		$this->assertStringContainsString( 'ref/95#section', $result );
	}

	/**
	 * Test query string preservation with path format
	 */
	public function test_query_string_preservation_with_path_format(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="https://example.com/page?existing=param">Link with query</a>.</p>';

		$result = $this->processor->process_content( $content );

		$this->assertStringContainsString( 'ref/95?existing=param', $result );
	}

	/**
	 * Test query string preservation with query format
	 */
	public function test_query_string_preservation_with_query_format(): void {
		$rule = new Rule(
			[
				'domain'       => 'example.com',
				'format'       => 'query',
				'query_params' => [ 'ref' => '95' ],
				'enabled'      => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="https://example.com/page?existing=param">Link</a>.</p>';

		$result = $this->processor->process_content( $content );

		$this->assertStringContainsString( 'existing=param', $result );
		$this->assertStringContainsString( 'ref=95', $result );
	}

	/**
	 * Test excluded paths are skipped
	 */
	public function test_excluded_paths_are_skipped(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'exclude_paths'  => [ '/docs', '/changelog' ],
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p>
			<a href="https://example.com/docs/guide">Docs</a>
			<a href="https://example.com/changelog">Changelog</a>
			<a href="https://example.com/products">Products</a>
		</p>';

		$result = $this->processor->process_content( $content );

		// Docs and changelog should not have affiliate
		$this->assertStringContainsString( 'https://example.com/docs/guide"', $result );
		$this->assertStringContainsString( 'https://example.com/changelog"', $result );
		// Products should have affiliate
		$this->assertStringContainsString( 'https://example.com/products/ref/95', $result );
	}

	/**
	 * Test subdomain matching when enabled
	 */
	public function test_subdomain_matching_when_enabled(): void {
		$rule = new Rule(
			[
				'domain'             => 'example.com',
				'format'             => 'path',
				'affiliate_path'     => 'ref/95',
				'include_subdomains' => true,
				'enabled'            => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p>
			<a href="https://example.com/page">Main</a>
			<a href="https://docs.example.com/guide">Subdomain</a>
		</p>';

		$result = $this->processor->process_content( $content );

		$this->assertStringContainsString( 'https://example.com/page/ref/95', $result );
		$this->assertStringContainsString( 'https://docs.example.com/guide/ref/95', $result );
	}

	/**
	 * Test subdomain not matched when disabled
	 */
	public function test_subdomain_not_matched_when_disabled(): void {
		$rule = new Rule(
			[
				'domain'             => 'example.com',
				'format'             => 'path',
				'affiliate_path'     => 'ref/95',
				'include_subdomains' => false,
				'enabled'            => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p>
			<a href="https://example.com/page">Main</a>
			<a href="https://docs.example.com/guide">Subdomain</a>
		</p>';

		$result = $this->processor->process_content( $content );

		$this->assertStringContainsString( 'https://example.com/page/ref/95', $result );
		$this->assertStringContainsString( 'https://docs.example.com/guide"', $result ); // Unchanged
	}

	/**
	 * Test relative URLs are skipped
	 */
	public function test_relative_urls_are_skipped(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p>
			<a href="/relative/path">Relative</a>
			<a href="#anchor">Anchor</a>
			<a href="mailto:test@example.com">Email</a>
			<a href="tel:+1234567890">Phone</a>
		</p>';

		$result = $this->processor->process_content( $content );

		$this->assertEquals( $content, $result );
	}

	/**
	 * Test multiple rules applied correctly
	 */
	public function test_multiple_rules_applied_correctly(): void {
		$rule1 = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$rule2 = new Rule(
			[
				'domain'       => 'test.com',
				'format'       => 'query',
				'query_params' => [ 'affiliate' => '100' ],
				'enabled'      => true,
			]
		);
		$this->storage->save_rule( $rule1 );
		$this->storage->save_rule( $rule2 );

		$content = '<p>
			<a href="https://example.com/page">Example</a>
			<a href="https://test.com/page">Test</a>
		</p>';

		$result = $this->processor->process_content( $content );

		$this->assertStringContainsString( 'https://example.com/page/ref/95', $result );
		$this->assertStringContainsString( 'test.com/page?affiliate=100', $result );
	}

	/**
	 * Test disabled rules are not applied
	 */
	public function test_disabled_rules_not_applied(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => false,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="https://example.com/page">Example</a>.</p>';

		$result = $this->processor->process_content( $content );

		$this->assertEquals( $content, $result );
	}

	/**
	 * Test clear_cache resets rules cache
	 */
	public function test_clear_cache_resets_rules_cache(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="https://example.com/page">Example</a>.</p>';

		// First process
		$result1 = $this->processor->process_content( $content );
		$this->assertStringContainsString( 'ref/95', $result1 );

		// Disable the rule
		$this->storage->toggle_rule( $rule->get_id(), false );

		// Without clearing cache, still uses cached enabled rule
		// But after clearing cache, should use updated rules
		$this->processor->clear_cache();

		$result2 = $this->processor->process_content( $content );
		$this->assertEquals( $content, $result2 );
	}

	/**
	 * Test complex HTML with multiple links
	 */
	public function test_complex_html_with_multiple_links(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '
		<div class="content">
			<h1>Welcome</h1>
			<p>Check out <a href="https://example.com/product1" class="link">Product 1</a> and
			<a href="https://example.com/product2" target="_blank">Product 2</a>.</p>
			<ul>
				<li><a href="https://example.com/feature1">Feature 1</a></li>
				<li><a href="https://other.com/page">Other Site</a></li>
			</ul>
		</div>';

		$result = $this->processor->process_content( $content );

		// Should modify example.com links
		$this->assertStringContainsString( 'example.com/product1/ref/95', $result );
		$this->assertStringContainsString( 'example.com/product2/ref/95', $result );
		$this->assertStringContainsString( 'example.com/feature1/ref/95', $result );
		// Should not modify other.com link
		$this->assertStringContainsString( 'https://other.com/page"', $result );
	}

	/**
	 * Test URL with port number
	 */
	public function test_url_with_port_number(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com:8080',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="https://example.com:8080/page">Link</a>.</p>';

		$result = $this->processor->process_content( $content );

		$this->assertStringContainsString( 'example.com:8080/page/ref/95', $result );
	}

	/**
	 * Test path with trailing slash
	 */
	public function test_path_with_trailing_slash(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="https://example.com/page/">Link with trailing slash</a>.</p>';

		$result = $this->processor->process_content( $content );

		$this->assertStringContainsString( 'example.com/page/ref/95', $result );
	}

	/**
	 * Test root domain URL
	 */
	public function test_root_domain_url(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="https://example.com">Root domain</a>.</p>';

		$result = $this->processor->process_content( $content );

		$this->assertStringContainsString( 'example.com/ref/95', $result );
	}

	/**
	 * Test javascript: URLs are blocked (XSS protection)
	 */
	public function test_javascript_urls_are_blocked(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="javascript:alert(1)">XSS attempt</a></p>';

		$result = $this->processor->process_content( $content );

		// Should remain unchanged - no processing of dangerous URLs
		$this->assertStringContainsString( 'javascript:alert(1)', $result );
		$this->assertStringNotContainsString( 'ref/95', $result );
	}

	/**
	 * Test data: URLs are blocked (XSS protection)
	 */
	public function test_data_urls_are_blocked(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="data:text/html,<script>alert(1)</script>">Data URL</a></p>';

		$result = $this->processor->process_content( $content );

		// Should remain unchanged
		$this->assertStringNotContainsString( 'ref/95', $result );
	}

	/**
	 * Test encoded javascript: URLs are blocked (XSS bypass attempt)
	 */
	public function test_encoded_javascript_urls_are_blocked(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		// URL-encoded javascript:
		$content = '<p><a href="javascript%3Aalert(1)">Encoded XSS</a></p>';

		$result = $this->processor->process_content( $content );

		// Should remain unchanged
		$this->assertStringNotContainsString( 'ref/95', $result );
	}

	/**
	 * Test vbscript: URLs are blocked
	 */
	public function test_vbscript_urls_are_blocked(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="vbscript:msgbox(1)">VBScript</a></p>';

		$result = $this->processor->process_content( $content );

		$this->assertStringNotContainsString( 'ref/95', $result );
	}

	/**
	 * Test extremely long URLs are blocked (DoS protection)
	 */
	public function test_extremely_long_urls_are_blocked(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		// URL longer than 2048 characters
		$long_path = str_repeat( 'a', 2500 );
		$content = '<p><a href="https://example.com/' . $long_path . '">Long URL</a></p>';

		$result = $this->processor->process_content( $content );

		// Should remain unchanged - too long to process
		$this->assertStringNotContainsString( 'ref/95', $result );
	}

	/**
	 * Test first-match-wins rule precedence
	 */
	public function test_first_match_wins_rule_precedence(): void {
		// Create two rules for the same domain - first should win
		$rule1 = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/FIRST',
				'enabled'        => true,
			]
		);
		$rule2 = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/SECOND',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule1 );
		$this->storage->save_rule( $rule2 );

		$content = '<p><a href="https://example.com/page">Link</a></p>';

		$result = $this->processor->process_content( $content );

		// First rule should win
		$this->assertStringContainsString( 'ref/FIRST', $result );
		$this->assertStringNotContainsString( 'ref/SECOND', $result );
	}

	/**
	 * Test exclusion class prevents affiliate injection
	 */
	public function test_exclusion_class_prevents_injection(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p>
			<a href="https://example.com/page1" class="no-affiliate">Skip this</a>
			<a href="https://example.com/page2" class="ali-skip">Skip this too</a>
			<a href="https://example.com/page3" class="normal-class">Process this</a>
		</p>';

		$result = $this->processor->process_content( $content );

		// no-affiliate and ali-skip should be unchanged
		$this->assertStringContainsString( 'example.com/page1"', $result );
		$this->assertStringContainsString( 'example.com/page2"', $result );
		// normal-class should have affiliate
		$this->assertStringContainsString( 'example.com/page3/ref/95', $result );
	}

	/**
	 * Test empty href is skipped
	 */
	public function test_empty_href_is_skipped(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="">Empty href</a> <a href="   ">Whitespace href</a></p>';

		$result = $this->processor->process_content( $content );

		// Should remain unchanged
		$this->assertEquals( $content, $result );
	}

	/**
	 * Test file: URLs are blocked
	 */
	public function test_file_urls_are_blocked(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="file:///etc/passwd">File URL</a></p>';

		$result = $this->processor->process_content( $content );

		$this->assertStringNotContainsString( 'ref/95', $result );
	}

	/**
	 * Test blob: URLs are blocked
	 */
	public function test_blob_urls_are_blocked(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$content = '<p><a href="blob:https://example.com/uuid">Blob URL</a></p>';

		$result = $this->processor->process_content( $content );

		$this->assertStringNotContainsString( 'ref/95', $result );
	}
}
