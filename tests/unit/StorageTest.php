<?php
/**
 * Tests for Storage class
 *
 * @package AffiliateLink
 */

namespace AffiliateLink\Tests\Unit;

use AffiliateLink\Rule;
use AffiliateLink\Storage;
use PHPUnit\Framework\TestCase;

/**
 * Class StorageTest
 *
 * Tests for the Storage persistence layer.
 */
class StorageTest extends TestCase {

	/**
	 * Storage instance
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Set up before each test
	 */
	protected function setUp(): void {
		global $wp_test_options, $wp_test_cache;
		$wp_test_options = []; // Reset options
		$wp_test_cache = [];   // Reset cache
		$this->storage = new Storage();
	}

	/**
	 * Test get_all_rules returns empty array initially
	 */
	public function test_get_all_rules_empty_initially(): void {
		$rules = $this->storage->get_all_rules();

		$this->assertIsArray( $rules );
		$this->assertEmpty( $rules );
	}

	/**
	 * Test get_all_rules returns Rule objects
	 */
	public function test_get_all_rules_returns_rule_objects(): void {
		global $wp_test_options;
		$wp_test_options[ Storage::RULES_OPTION ] = [
			[
				'id'             => 'test-1',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
			],
		];

		$rules = $this->storage->get_all_rules();

		$this->assertCount( 1, $rules );
		$this->assertInstanceOf( Rule::class, $rules[0] );
		$this->assertEquals( 'test-1', $rules[0]->get_id() );
	}

	/**
	 * Test get_enabled_rules filters correctly
	 */
	public function test_get_enabled_rules_filters_correctly(): void {
		global $wp_test_options;
		$wp_test_options[ Storage::RULES_OPTION ] = [
			[
				'id'             => 'enabled-1',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			],
			[
				'id'             => 'disabled-1',
				'domain'         => 'test.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/100',
				'enabled'        => false,
			],
			[
				'id'             => 'enabled-2',
				'domain'         => 'another.com',
				'format'         => 'query',
				'query_params'   => [ 'ref' => '200' ],
				'enabled'        => true,
			],
		];

		$enabled_rules = $this->storage->get_enabled_rules();

		$this->assertCount( 2, $enabled_rules );
		foreach ( $enabled_rules as $rule ) {
			$this->assertTrue( $rule->is_enabled() );
		}
	}

	/**
	 * Test get_rule finds by ID
	 */
	public function test_get_rule_finds_by_id(): void {
		global $wp_test_options;
		$wp_test_options[ Storage::RULES_OPTION ] = [
			[
				'id'             => 'test-123',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
			],
		];

		$rule = $this->storage->get_rule( 'test-123' );

		$this->assertInstanceOf( Rule::class, $rule );
		$this->assertEquals( 'test-123', $rule->get_id() );
	}

	/**
	 * Test get_rule returns null for non-existent ID
	 */
	public function test_get_rule_returns_null_for_nonexistent(): void {
		$rule = $this->storage->get_rule( 'nonexistent-id' );

		$this->assertNull( $rule );
	}

	/**
	 * Test save_rule creates new rule
	 */
	public function test_save_rule_creates_new(): void {
		$rule = new Rule(
			[
				'id'             => 'new-rule',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
			]
		);

		$result = $this->storage->save_rule( $rule );

		$this->assertTrue( $result );

		$rules = $this->storage->get_all_rules();
		$this->assertCount( 1, $rules );
		$this->assertEquals( 'new-rule', $rules[0]->get_id() );
	}

	/**
	 * Test save_rule updates existing rule
	 */
	public function test_save_rule_updates_existing(): void {
		$original = new Rule(
			[
				'id'             => 'existing',
				'domain'         => 'example.com',
				'label'          => 'Original',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
			]
		);
		$this->storage->save_rule( $original );

		$updated = $original->with( [ 'label' => 'Updated' ] );
		$this->storage->save_rule( $updated );

		$rules = $this->storage->get_all_rules();
		$this->assertCount( 1, $rules ); // Still only one rule
		$this->assertEquals( 'Updated', $rules[0]->get_label() );
	}

	/**
	 * Test delete_rule removes correctly
	 */
	public function test_delete_rule_removes_correctly(): void {
		$rule = new Rule(
			[
				'id'             => 'to-delete',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
			]
		);
		$this->storage->save_rule( $rule );

		$result = $this->storage->delete_rule( 'to-delete' );

		$this->assertTrue( $result );
		$this->assertEmpty( $this->storage->get_all_rules() );
	}

	/**
	 * Test delete_rule returns false for non-existent ID
	 */
	public function test_delete_rule_returns_false_for_nonexistent(): void {
		$result = $this->storage->delete_rule( 'nonexistent' );

		$this->assertFalse( $result );
	}

	/**
	 * Test toggle_rule changes enabled status
	 */
	public function test_toggle_rule_changes_enabled_status(): void {
		$rule = new Rule(
			[
				'id'             => 'toggle-test',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => true,
			]
		);
		$this->storage->save_rule( $rule );

		$result = $this->storage->toggle_rule( 'toggle-test', false );

		$this->assertTrue( $result );
		$updated_rule = $this->storage->get_rule( 'toggle-test' );
		$this->assertFalse( $updated_rule->is_enabled() );
	}

	/**
	 * Test toggle_rule returns false for non-existent ID
	 */
	public function test_toggle_rule_returns_false_for_nonexistent(): void {
		$result = $this->storage->toggle_rule( 'nonexistent', true );

		$this->assertFalse( $result );
	}

	/**
	 * Test import_rules with merge mode
	 */
	public function test_import_rules_merge_mode(): void {
		// Create existing rule
		$existing = new Rule(
			[
				'id'             => 'existing',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
			]
		);
		$this->storage->save_rule( $existing );

		// Import new and updated rules
		$import_data = [
			[
				'id'             => 'existing',
				'domain'         => 'example.com',
				'format'         => 'query',
				'query_params'   => [ 'ref' => '95' ], // Changed format
			],
			[
				'id'             => 'new-rule',
				'domain'         => 'newdomain.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/100',
			],
		];

		$result = $this->storage->import_rules( $import_data, true );

		$this->assertIsArray( $result );
		$this->assertEquals( 2, $result['imported'] );
		$this->assertEquals( 0, $result['skipped'] );
		$rules = $this->storage->get_all_rules();
		$this->assertCount( 2, $rules );

		$updated = $this->storage->get_rule( 'existing' );
		$this->assertEquals( 'query', $updated->get_format() );
	}

	/**
	 * Test import_rules with replace mode
	 */
	public function test_import_rules_replace_mode(): void {
		// Create existing rule
		$existing = new Rule(
			[
				'id'             => 'existing',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
			]
		);
		$this->storage->save_rule( $existing );

		// Import with replace
		$import_data = [
			[
				'id'             => 'new-rule',
				'domain'         => 'newdomain.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/100',
			],
		];

		$result = $this->storage->import_rules( $import_data, false );

		$this->assertIsArray( $result );
		$this->assertEquals( 1, $result['imported'] );
		$rules = $this->storage->get_all_rules();
		$this->assertCount( 1, $rules );
		$this->assertEquals( 'new-rule', $rules[0]->get_id() );
		$this->assertNull( $this->storage->get_rule( 'existing' ) );
	}

	/**
	 * Test import_rules skips invalid rules
	 */
	public function test_import_rules_skips_invalid(): void {
		$import_data = [
			[
				'id'             => 'valid',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
			],
			[
				'id'     => 'invalid',
				'domain' => '', // Invalid: empty domain
				'format' => 'path',
			],
			'not-an-array', // Invalid: not an array
		];

		$result = $this->storage->import_rules( $import_data, false );

		$this->assertIsArray( $result );
		$this->assertEquals( 1, $result['imported'] );
		$this->assertEquals( 2, $result['skipped'] );
		$this->assertNotEmpty( $result['errors'] );
		$rules = $this->storage->get_all_rules();
		$this->assertCount( 1, $rules );
		$this->assertEquals( 'valid', $rules[0]->get_id() );
	}

	/**
	 * Test get_settings returns defaults
	 */
	public function test_get_settings_returns_defaults(): void {
		$settings = $this->storage->get_settings();

		$this->assertIsArray( $settings );
		$this->assertArrayHasKey( 'output_buffer_enabled', $settings );
		$this->assertArrayHasKey( 'debug_mode', $settings );
		$this->assertFalse( $settings['output_buffer_enabled'] );
		$this->assertFalse( $settings['debug_mode'] );
	}

	/**
	 * Test update_settings updates correctly
	 */
	public function test_update_settings_updates_correctly(): void {
		$result = $this->storage->update_settings(
			[
				'output_buffer_enabled' => true,
				'debug_mode'            => true,
			]
		);

		$this->assertTrue( $result );

		$settings = $this->storage->get_settings();
		$this->assertTrue( $settings['output_buffer_enabled'] );
		$this->assertTrue( $settings['debug_mode'] );
	}

	/**
	 * Test update_settings merges with defaults
	 */
	public function test_update_settings_merges_with_defaults(): void {
		$this->storage->update_settings( [ 'output_buffer_enabled' => true ] );

		$settings = $this->storage->get_settings();
		$this->assertTrue( $settings['output_buffer_enabled'] );
		$this->assertFalse( $settings['debug_mode'] ); // Still has default
	}

	/**
	 * Test get_setting retrieves specific value
	 */
	public function test_get_setting_retrieves_specific_value(): void {
		$this->storage->update_settings( [ 'debug_mode' => true ] );

		$value = $this->storage->get_setting( 'debug_mode' );

		$this->assertTrue( $value );
	}

	/**
	 * Test get_setting returns default for non-existent key
	 */
	public function test_get_setting_returns_default_for_nonexistent(): void {
		$value = $this->storage->get_setting( 'nonexistent_key', 'default_value' );

		$this->assertEquals( 'default_value', $value );
	}

	/**
	 * Test is_output_buffer_enabled
	 */
	public function test_is_output_buffer_enabled(): void {
		$this->assertFalse( $this->storage->is_output_buffer_enabled() );

		$this->storage->update_settings( [ 'output_buffer_enabled' => true ] );

		$this->assertTrue( $this->storage->is_output_buffer_enabled() );
	}

	/**
	 * Test is_debug_mode
	 */
	public function test_is_debug_mode(): void {
		$this->assertFalse( $this->storage->is_debug_mode() );

		$this->storage->update_settings( [ 'debug_mode' => true ] );

		$this->assertTrue( $this->storage->is_debug_mode() );
	}

	/**
	 * Test clear_all_rules
	 */
	public function test_clear_all_rules(): void {
		// Add some rules
		$this->storage->save_rule(
			new Rule(
				[
					'domain'         => 'example.com',
					'format'         => 'path',
					'affiliate_path' => 'ref/95',
				]
			)
		);

		$this->assertNotEmpty( $this->storage->get_all_rules() );

		$result = $this->storage->clear_all_rules();

		$this->assertTrue( $result );
		$this->assertEmpty( $this->storage->get_all_rules() );
	}

	/**
	 * Test get_rules_raw returns array data
	 */
	public function test_get_rules_raw_returns_array_data(): void {
		$rule = new Rule(
			[
				'id'             => 'test',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
			]
		);
		$this->storage->save_rule( $rule );

		$raw_rules = $this->storage->get_rules_raw();

		$this->assertIsArray( $raw_rules );
		$this->assertCount( 1, $raw_rules );
		$this->assertIsArray( $raw_rules[0] );
		$this->assertEquals( 'test', $raw_rules[0]['id'] );
	}
}
