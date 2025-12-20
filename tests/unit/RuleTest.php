<?php
/**
 * Tests for Rule class
 *
 * @package AffiliateLink
 */

namespace AffiliateLink\Tests\Unit;

use AffiliateLink\Rule;
use PHPUnit\Framework\TestCase;

/**
 * Class RuleTest
 *
 * Comprehensive tests for the Rule data model.
 */
class RuleTest extends TestCase {

	/**
	 * Test constructor with minimal data
	 */
	public function test_constructor_with_minimal_data(): void {
		$rule = new Rule( [ 'domain' => 'example.com' ] );

		$this->assertInstanceOf( Rule::class, $rule );
		$this->assertEquals( 'example.com', $rule->get_domain() );
		$this->assertEquals( 'example.com', $rule->get_label() ); // Default label is domain
		$this->assertEquals( 'path', $rule->get_format() ); // Default format
		$this->assertTrue( $rule->is_enabled() ); // Default enabled
		$this->assertTrue( $rule->includes_subdomains() ); // Default includes subdomains
		$this->assertNotEmpty( $rule->get_id() ); // ID should be generated
	}

	/**
	 * Test constructor with complete data
	 */
	public function test_constructor_with_complete_data(): void {
		$data = [
			'id'                 => 'test-id-123',
			'domain'             => 'wpfusion.com',
			'label'              => 'WP Fusion',
			'format'             => 'query',
			'affiliate_path'     => 'ref/95',
			'query_params'       => [ 'ref' => '95', 'campaign' => 'test' ],
			'enabled'            => false,
			'exclude_paths'      => [ '/docs', '/changelog' ],
			'include_subdomains' => false,
		];

		$rule = new Rule( $data );

		$this->assertEquals( 'test-id-123', $rule->get_id() );
		$this->assertEquals( 'wpfusion.com', $rule->get_domain() );
		$this->assertEquals( 'WP Fusion', $rule->get_label() );
		$this->assertEquals( 'query', $rule->get_format() );
		$this->assertEquals( 'ref/95', $rule->get_affiliate_path() );
		$this->assertEquals( [ 'ref' => '95', 'campaign' => 'test' ], $rule->get_query_params() );
		$this->assertFalse( $rule->is_enabled() );
		$this->assertEquals( [ '/docs', '/changelog' ], $rule->get_exclude_paths() );
		$this->assertFalse( $rule->includes_subdomains() );
	}

	/**
	 * Data provider for domain sanitization tests
	 *
	 * @return array
	 */
	public function domain_sanitization_provider(): array {
		return [
			'with_https'      => [ 'https://example.com', 'example.com' ],
			'with_http'       => [ 'http://example.com', 'example.com' ],
			'with_path'       => [ 'example.com/path/to/page', 'example.com' ],
			'with_trailing'   => [ 'example.com/', 'example.com' ],
			'uppercase'       => [ 'EXAMPLE.COM', 'example.com' ],
			'mixed_case'      => [ 'Example.Com', 'example.com' ],
			'with_subdomain'  => [ 'docs.example.com', 'docs.example.com' ],
			'with_port'       => [ 'example.com:8080', 'example.com:8080' ],
		];
	}

	/**
	 * Test domain sanitization
	 *
	 * @dataProvider domain_sanitization_provider
	 * @param string $input    Input domain
	 * @param string $expected Expected sanitized domain
	 */
	public function test_domain_sanitization( string $input, string $expected ): void {
		$rule = new Rule( [ 'domain' => $input ] );
		$this->assertEquals( $expected, $rule->get_domain() );
	}

	/**
	 * Test query params sanitization
	 */
	public function test_query_params_sanitization(): void {
		$rule = new Rule(
			[
				'domain'       => 'example.com',
				'query_params' => [
					'valid_key'    => 'value1',
					'UPPER-KEY'    => 'value2',
					'key with space' => 'value3',
					'<script>bad</script>' => 'value4',
					''             => 'empty_key',
				],
			]
		);

		$params = $rule->get_query_params();

		$this->assertArrayHasKey( 'valid_key', $params );
		$this->assertArrayHasKey( 'upper-key', $params ); // Lowercase
		$this->assertArrayNotHasKey( 'key with space', $params ); // Invalid key removed
		$this->assertArrayNotHasKey( '<script>bad</script>', $params ); // Script removed
		$this->assertArrayNotHasKey( '', $params ); // Empty key removed
	}

	/**
	 * Test path sanitization
	 */
	public function test_path_sanitization(): void {
		$rule = new Rule(
			[
				'domain'        => 'example.com',
				'exclude_paths' => [
					'docs',
					'/changelog/',
					'//blog//',
					'',
				],
			]
		);

		$paths = $rule->get_exclude_paths();

		$this->assertEquals( [ '/docs', '/changelog', '/blog' ], $paths );
	}

	/**
	 * Test format validation defaults to 'path'
	 */
	public function test_invalid_format_defaults_to_path(): void {
		$rule = new Rule(
			[
				'domain' => 'example.com',
				'format' => 'invalid-format',
			]
		);

		$this->assertEquals( 'path', $rule->get_format() );
	}

	/**
	 * Test valid formats are preserved
	 */
	public function test_valid_formats_preserved(): void {
		$path_rule = new Rule(
			[
				'domain' => 'example.com',
				'format' => 'path',
			]
		);
		$this->assertEquals( 'path', $path_rule->get_format() );

		$query_rule = new Rule(
			[
				'domain' => 'example.com',
				'format' => 'query',
			]
		);
		$this->assertEquals( 'query', $query_rule->get_format() );
	}

	/**
	 * Test to_array() serialization
	 */
	public function test_to_array(): void {
		$data = [
			'id'                 => 'test-123',
			'domain'             => 'example.com',
			'label'              => 'Example',
			'format'             => 'query',
			'affiliate_path'     => 'ref/95',
			'query_params'       => [ 'ref' => '95' ],
			'enabled'            => true,
			'exclude_paths'      => [ '/docs' ],
			'include_subdomains' => false,
			'tags'               => [],
		];

		$rule  = new Rule( $data );
		$array = $rule->to_array();

		$this->assertEquals( $data, $array );
	}

	/**
	 * Test with() immutability pattern
	 */
	public function test_with_creates_new_instance(): void {
		$original = new Rule(
			[
				'domain'  => 'example.com',
				'enabled' => true,
			]
		);

		$updated = $original->with( [ 'enabled' => false ] );

		$this->assertInstanceOf( Rule::class, $updated );
		$this->assertNotSame( $original, $updated ); // Different instances
		$this->assertTrue( $original->is_enabled() ); // Original unchanged
		$this->assertFalse( $updated->is_enabled() ); // Updated has change
	}

	/**
	 * Test with() preserves other properties
	 */
	public function test_with_preserves_other_properties(): void {
		$original = new Rule(
			[
				'domain' => 'example.com',
				'label'  => 'Original Label',
				'format' => 'path',
			]
		);

		$updated = $original->with( [ 'label' => 'Updated Label' ] );

		$this->assertEquals( 'example.com', $updated->get_domain() );
		$this->assertEquals( 'Updated Label', $updated->get_label() );
		$this->assertEquals( 'path', $updated->get_format() );
	}

	/**
	 * Data provider for validation tests
	 *
	 * @return array
	 */
	public function validation_provider(): array {
		return [
			'valid_path_rule'         => [
				[
					'domain'         => 'example.com',
					'format'         => 'path',
					'affiliate_path' => 'ref/95',
				],
				true,
			],
			'valid_query_rule'        => [
				[
					'domain'       => 'example.com',
					'format'       => 'query',
					'query_params' => [ 'ref' => '95' ],
				],
				true,
			],
			'missing_domain'          => [
				[
					'format'         => 'path',
					'affiliate_path' => 'ref/95',
				],
				false,
			],
			'empty_domain'            => [
				[
					'domain'         => '',
					'format'         => 'path',
					'affiliate_path' => 'ref/95',
				],
				false,
			],
			'path_without_affiliate'  => [
				[
					'domain' => 'example.com',
					'format' => 'path',
				],
				false,
			],
			'query_without_params'    => [
				[
					'domain' => 'example.com',
					'format' => 'query',
				],
				false,
			],
		];
	}

	/**
	 * Test validation
	 *
	 * @dataProvider validation_provider
	 * @param array $data     Rule data
	 * @param bool  $expected Expected validation result
	 */
	public function test_validation( array $data, bool $expected ): void {
		$rule = new Rule( $data );
		$this->assertEquals( $expected, $rule->is_valid() );
	}

	/**
	 * Test validate() returns error messages for invalid rules
	 */
	public function test_validate_returns_error_messages(): void {
		$rule   = new Rule( [ 'format' => 'path' ] );
		$errors = $rule->validate();

		$this->assertIsArray( $errors );
		$this->assertNotEmpty( $errors );
		$this->assertContains( 'Domain is required.', $errors );
		$this->assertContains( 'Affiliate path is required for path format.', $errors );
	}

	/**
	 * Test validate() returns empty array for valid rules
	 */
	public function test_validate_returns_empty_for_valid(): void {
		$rule = new Rule(
			[
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
			]
		);

		$errors = $rule->validate();
		$this->assertIsArray( $errors );
		$this->assertEmpty( $errors );
	}

	/**
	 * Test getter methods return correct types
	 */
	public function test_getters_return_correct_types(): void {
		$rule = new Rule(
			[
				'domain'             => 'example.com',
				'label'              => 'Example',
				'format'             => 'query',
				'affiliate_path'     => 'ref/95',
				'query_params'       => [ 'ref' => '95' ],
				'enabled'            => true,
				'exclude_paths'      => [ '/docs' ],
				'include_subdomains' => false,
			]
		);

		$this->assertIsString( $rule->get_id() );
		$this->assertIsString( $rule->get_domain() );
		$this->assertIsString( $rule->get_label() );
		$this->assertIsString( $rule->get_format() );
		$this->assertIsString( $rule->get_affiliate_path() );
		$this->assertIsArray( $rule->get_query_params() );
		$this->assertIsBool( $rule->is_enabled() );
		$this->assertIsArray( $rule->get_exclude_paths() );
		$this->assertIsBool( $rule->includes_subdomains() );
	}
}
