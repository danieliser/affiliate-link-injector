<?php
/**
 * Tests for REST_Controller class
 *
 * @package AffiliateLink
 */

namespace AffiliateLink\Tests\Unit;

use AffiliateLink\REST_Controller;
use AffiliateLink\Rule;
use AffiliateLink\Storage;
use PHPUnit\Framework\TestCase;

/**
 * Class RESTControllerTest
 *
 * Tests for the REST API controller.
 */
class RESTControllerTest extends TestCase {

	/**
	 * REST Controller instance
	 *
	 * @var REST_Controller
	 */
	private REST_Controller $controller;

	/**
	 * Mock Storage instance
	 *
	 * @var Storage|\PHPUnit\Framework\MockObject\MockObject
	 */
	private $storage_mock;

	/**
	 * Set up before each test
	 */
	protected function setUp(): void {
		global $wp_test_options, $wp_test_cache, $wp_test_current_user_can;
		$wp_test_options          = [];
		$wp_test_cache            = [];
		$wp_test_current_user_can = true; // Default: user has admin permission

		// Create mock storage
		$this->storage_mock = $this->createMock( Storage::class );
		$this->controller   = new REST_Controller( $this->storage_mock );
	}

	/**
	 * Test permission callback allows admin
	 */
	public function test_check_admin_permission_allows_admin(): void {
		global $wp_test_current_user_can;
		$wp_test_current_user_can = true;

		$result = $this->controller->check_admin_permission();

		$this->assertTrue( $result );
	}

	/**
	 * Test permission callback denies non-admin
	 */
	public function test_check_admin_permission_denies_non_admin(): void {
		global $wp_test_current_user_can;
		$wp_test_current_user_can = false;

		$result = $this->controller->check_admin_permission();

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertEquals( 'rest_forbidden', $result->get_error_code() );
		$this->assertEquals( 403, $result->get_error_data()['status'] );
	}

	/**
	 * Test get_rules with empty results
	 */
	public function test_get_rules_empty(): void {
		$this->storage_mock->method( 'get_all_rules' )->willReturn( [] );

		$request = new MockWPRESTRequest();
		$request->set_param( 'page', 1 );
		$request->set_param( 'per_page', 10 );

		$response = $this->controller->get_rules( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
		$this->assertEquals( [], $response->get_data() );
		$this->assertEquals( 0, $response->get_headers()['X-WP-Total'] );
		$this->assertEquals( 0, $response->get_headers()['X-WP-TotalPages'] );
	}

	/**
	 * Test get_rules with pagination
	 */
	public function test_get_rules_with_pagination(): void {
		$rules = [];
		for ( $i = 1; $i <= 25; $i++ ) {
			$rules[] = new Rule(
				[
					'id'             => "rule-$i",
					'domain'         => "example$i.com",
					'format'         => 'path',
					'affiliate_path' => "ref/$i",
				]
			);
		}

		$this->storage_mock->method( 'get_all_rules' )->willReturn( $rules );

		// Test page 1
		$request = new MockWPRESTRequest();
		$request->set_param( 'page', 1 );
		$request->set_param( 'per_page', 10 );

		$response = $this->controller->get_rules( $request );
		$data     = $response->get_data();

		$this->assertCount( 10, $data );
		$this->assertEquals( 'rule-1', $data[0]['id'] );
		$this->assertEquals( 'rule-10', $data[9]['id'] );
		$this->assertEquals( 25, $response->get_headers()['X-WP-Total'] );
		$this->assertEquals( 3, $response->get_headers()['X-WP-TotalPages'] );

		// Test page 2
		$request->set_param( 'page', 2 );
		$response = $this->controller->get_rules( $request );
		$data     = $response->get_data();

		$this->assertCount( 10, $data );
		$this->assertEquals( 'rule-11', $data[0]['id'] );

		// Test page 3 (partial)
		$request->set_param( 'page', 3 );
		$response = $this->controller->get_rules( $request );
		$data     = $response->get_data();

		$this->assertCount( 5, $data );
		$this->assertEquals( 'rule-21', $data[0]['id'] );
	}

	/**
	 * Test get_rules with enabled filter
	 */
	public function test_get_rules_filter_by_enabled(): void {
		$rules = [
			new Rule(
				[
					'id'             => 'enabled-1',
					'domain'         => 'example.com',
					'format'         => 'path',
					'affiliate_path' => 'ref/1',
					'enabled'        => true,
				]
			),
			new Rule(
				[
					'id'             => 'disabled-1',
					'domain'         => 'test.com',
					'format'         => 'path',
					'affiliate_path' => 'ref/2',
					'enabled'        => false,
				]
			),
		];

		$this->storage_mock->method( 'get_all_rules' )->willReturn( $rules );

		$request = new MockWPRESTRequest();
		$request->set_param( 'page', 1 );
		$request->set_param( 'per_page', 10 );
		$request->set_param( 'enabled', true );

		$response = $this->controller->get_rules( $request );
		$data     = $response->get_data();

		$this->assertCount( 1, $data );
		$this->assertEquals( 'enabled-1', $data[0]['id'] );
		$this->assertTrue( $data[0]['enabled'] );
	}

	/**
	 * Test get_rules with tag filter
	 */
	public function test_get_rules_filter_by_tag(): void {
		$rules = [
			new Rule(
				[
					'id'             => 'tagged-1',
					'domain'         => 'example.com',
					'format'         => 'path',
					'affiliate_path' => 'ref/1',
					'tags'           => [ 'affiliate', 'important' ],
				]
			),
			new Rule(
				[
					'id'             => 'tagged-2',
					'domain'         => 'test.com',
					'format'         => 'path',
					'affiliate_path' => 'ref/2',
					'tags'           => [ 'partner' ],
				]
			),
		];

		$this->storage_mock->method( 'get_all_rules' )->willReturn( $rules );

		$request = new MockWPRESTRequest();
		$request->set_param( 'page', 1 );
		$request->set_param( 'per_page', 10 );
		$request->set_param( 'tag', 'important' );

		$response = $this->controller->get_rules( $request );
		$data     = $response->get_data();

		$this->assertCount( 1, $data );
		$this->assertEquals( 'tagged-1', $data[0]['id'] );
	}

	/**
	 * Test get_rules with search
	 */
	public function test_get_rules_with_search(): void {
		$rules = [
			new Rule(
				[
					'id'             => 'rule-1',
					'domain'         => 'wpfusion.com',
					'label'          => 'WP Fusion',
					'format'         => 'path',
					'affiliate_path' => 'ref/1',
				]
			),
			new Rule(
				[
					'id'             => 'rule-2',
					'domain'         => 'example.com',
					'label'          => 'Example Site',
					'format'         => 'path',
					'affiliate_path' => 'ref/2',
				]
			),
		];

		$this->storage_mock->method( 'get_all_rules' )->willReturn( $rules );

		$request = new MockWPRESTRequest();
		$request->set_param( 'page', 1 );
		$request->set_param( 'per_page', 10 );
		$request->set_param( 'search', 'fusion' );

		$response = $this->controller->get_rules( $request );
		$data     = $response->get_data();

		$this->assertCount( 1, $data );
		$this->assertEquals( 'rule-1', $data[0]['id'] );
	}

	/**
	 * Test get_rule success
	 */
	public function test_get_rule_success(): void {
		$rule = new Rule(
			[
				'id'             => 'test-rule',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
			]
		);

		$this->storage_mock->method( 'get_rule' )
			->with( 'test-rule' )
			->willReturn( $rule );

		$request = new MockWPRESTRequest();
		$request->set_param( 'id', 'test-rule' );

		$response = $this->controller->get_rule( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
		$data = $response->get_data();
		$this->assertEquals( 'test-rule', $data['id'] );
		$this->assertEquals( 'example.com', $data['domain'] );
	}

	/**
	 * Test get_rule not found
	 */
	public function test_get_rule_not_found(): void {
		$this->storage_mock->method( 'get_rule' )
			->with( 'nonexistent' )
			->willReturn( null );

		$request = new MockWPRESTRequest();
		$request->set_param( 'id', 'nonexistent' );

		$response = $this->controller->get_rule( $request );

		$this->assertInstanceOf( \WP_Error::class, $response );
		$this->assertEquals( 'rest_rule_not_found', $response->get_error_code() );
		$this->assertEquals( 404, $response->get_error_data()['status'] );
	}

	/**
	 * Test create_rule success
	 */
	public function test_create_rule_success(): void {
		$this->storage_mock->method( 'save_rule' )->willReturn( true );

		$request = new MockWPRESTRequest();
		$request->set_param( 'domain', 'example.com' );
		$request->set_param( 'format', 'path' );
		$request->set_param( 'affiliate_path', 'ref/95' );

		$response = $this->controller->create_rule( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
		$data = $response->get_data();
		$this->assertEquals( 'example.com', $data['domain'] );
		$this->assertEquals( 'path', $data['format'] );
	}

	/**
	 * Test create_rule validation failure
	 */
	public function test_create_rule_validation_failure(): void {
		$request = new MockWPRESTRequest();
		$request->set_param( 'domain', '' ); // Invalid: empty domain
		$request->set_param( 'format', 'path' );

		$response = $this->controller->create_rule( $request );

		$this->assertInstanceOf( \WP_Error::class, $response );
		$this->assertEquals( 'rest_invalid_rule', $response->get_error_code() );
		$this->assertEquals( 400, $response->get_error_data()['status'] );
	}

	/**
	 * Test create_rule save failure
	 */
	public function test_create_rule_save_failure(): void {
		$this->storage_mock->method( 'save_rule' )->willReturn( false );

		$request = new MockWPRESTRequest();
		$request->set_param( 'domain', 'example.com' );
		$request->set_param( 'format', 'path' );
		$request->set_param( 'affiliate_path', 'ref/95' );

		$response = $this->controller->create_rule( $request );

		$this->assertInstanceOf( \WP_Error::class, $response );
		$this->assertEquals( 'rest_save_failed', $response->get_error_code() );
		$this->assertEquals( 500, $response->get_error_data()['status'] );
	}

	/**
	 * Test update_rule success
	 */
	public function test_update_rule_success(): void {
		$existing_rule = new Rule(
			[
				'id'             => 'existing',
				'domain'         => 'example.com',
				'label'          => 'Old Label',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
			]
		);

		$this->storage_mock->method( 'get_rule' )
			->with( 'existing' )
			->willReturn( $existing_rule );

		$this->storage_mock->method( 'save_rule' )->willReturn( true );

		$request = new MockWPRESTRequest();
		$request->set_param( 'id', 'existing' );
		$request->set_param( 'label', 'New Label' );

		$response = $this->controller->update_rule( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
		$data = $response->get_data();
		$this->assertEquals( 'existing', $data['id'] );
		$this->assertEquals( 'New Label', $data['label'] );
	}

	/**
	 * Test update_rule not found
	 */
	public function test_update_rule_not_found(): void {
		$this->storage_mock->method( 'get_rule' )
			->with( 'nonexistent' )
			->willReturn( null );

		$request = new MockWPRESTRequest();
		$request->set_param( 'id', 'nonexistent' );
		$request->set_param( 'label', 'New Label' );

		$response = $this->controller->update_rule( $request );

		$this->assertInstanceOf( \WP_Error::class, $response );
		$this->assertEquals( 'rest_rule_not_found', $response->get_error_code() );
		$this->assertEquals( 404, $response->get_error_data()['status'] );
	}

	/**
	 * Test delete_rule success
	 */
	public function test_delete_rule_success(): void {
		$this->storage_mock->method( 'delete_rule' )
			->with( 'test-rule' )
			->willReturn( true );

		$request = new MockWPRESTRequest();
		$request->set_param( 'id', 'test-rule' );

		$response = $this->controller->delete_rule( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
		$data = $response->get_data();
		$this->assertTrue( $data['deleted'] );
	}

	/**
	 * Test delete_rule not found
	 */
	public function test_delete_rule_not_found(): void {
		$this->storage_mock->method( 'delete_rule' )
			->with( 'nonexistent' )
			->willReturn( false );

		$request = new MockWPRESTRequest();
		$request->set_param( 'id', 'nonexistent' );

		$response = $this->controller->delete_rule( $request );

		$this->assertInstanceOf( \WP_Error::class, $response );
		$this->assertEquals( 'rest_delete_failed', $response->get_error_code() );
		$this->assertEquals( 404, $response->get_error_data()['status'] );
	}

	/**
	 * Test toggle_rule success
	 */
	public function test_toggle_rule_success(): void {
		$toggled_rule = new Rule(
			[
				'id'             => 'test-rule',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/95',
				'enabled'        => false,
			]
		);

		$this->storage_mock->method( 'toggle_rule' )
			->with( 'test-rule', false )
			->willReturn( true );

		$this->storage_mock->method( 'get_rule' )
			->with( 'test-rule' )
			->willReturn( $toggled_rule );

		$request = new MockWPRESTRequest();
		$request->set_param( 'id', 'test-rule' );
		$request->set_param( 'enabled', false );

		$response = $this->controller->toggle_rule( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
		$data = $response->get_data();
		$this->assertFalse( $data['enabled'] );
	}

	/**
	 * Test toggle_rule not found
	 */
	public function test_toggle_rule_not_found(): void {
		$this->storage_mock->method( 'toggle_rule' )
			->with( 'nonexistent', true )
			->willReturn( false );

		$request = new MockWPRESTRequest();
		$request->set_param( 'id', 'nonexistent' );
		$request->set_param( 'enabled', true );

		$response = $this->controller->toggle_rule( $request );

		$this->assertInstanceOf( \WP_Error::class, $response );
		$this->assertEquals( 'rest_toggle_failed', $response->get_error_code() );
		$this->assertEquals( 404, $response->get_error_data()['status'] );
	}

	/**
	 * Test bulk_delete_rules success
	 */
	public function test_bulk_delete_rules_success(): void {
		$this->storage_mock->method( 'delete_rule' )
			->willReturnCallback(
				function ( $id ) {
					return $id !== 'failed-id';
				}
			);

		$request = new MockWPRESTRequest();
		$request->set_param( 'ids', [ 'rule-1', 'rule-2', 'failed-id' ] );

		$response = $this->controller->bulk_delete_rules( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
		$data = $response->get_data();
		$this->assertEquals( 2, $data['deleted'] );
		$this->assertEquals( [ 'failed-id' ], $data['failed'] );
	}

	/**
	 * Test bulk_toggle_rules success
	 */
	public function test_bulk_toggle_rules_success(): void {
		$this->storage_mock->method( 'toggle_rule' )
			->willReturnCallback(
				function ( $id, $enabled ) {
					return $id !== 'failed-id';
				}
			);

		$request = new MockWPRESTRequest();
		$request->set_param( 'ids', [ 'rule-1', 'rule-2', 'failed-id' ] );
		$request->set_param( 'enabled', true );

		$response = $this->controller->bulk_toggle_rules( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
		$data = $response->get_data();
		$this->assertEquals( 2, $data['toggled'] );
		$this->assertTrue( $data['enabled'] );
		$this->assertEquals( [ 'failed-id' ], $data['failed'] );
	}

	/**
	 * Test get_all_tags
	 */
	public function test_get_all_tags(): void {
		$rules = [
			new Rule(
				[
					'domain'         => 'example.com',
					'format'         => 'path',
					'affiliate_path' => 'ref/1',
					'tags'           => [ 'affiliate', 'important' ],
				]
			),
			new Rule(
				[
					'domain'         => 'test.com',
					'format'         => 'path',
					'affiliate_path' => 'ref/2',
					'tags'           => [ 'partner', 'affiliate' ],
				]
			),
		];

		$this->storage_mock->method( 'get_all_rules' )->willReturn( $rules );

		$request  = new MockWPRESTRequest();
		$response = $this->controller->get_all_tags( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
		$data = $response->get_data();

		$this->assertCount( 3, $data );
		$this->assertContains( 'affiliate', $data );
		$this->assertContains( 'important', $data );
		$this->assertContains( 'partner', $data );
		// Check alphabetical order
		$this->assertEquals( 'affiliate', $data[0] );
		$this->assertEquals( 'important', $data[1] );
		$this->assertEquals( 'partner', $data[2] );
	}

	/**
	 * Test import_rules with merge mode
	 */
	public function test_import_rules_merge_mode(): void {
		$import_result = [
			'imported' => 2,
			'skipped'  => 0,
			'errors'   => [],
		];

		$this->storage_mock->method( 'import_rules' )
			->willReturn( $import_result );

		$this->storage_mock->method( 'get_all_rules' )
			->willReturn( [] );

		$request = new MockWPRESTRequest();
		$request->set_param( 'rules', [
			[
				'id'             => 'imported-1',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/1',
			],
		] );
		$request->set_param( 'merge', true );
		$request->set_param( 'version', '1.0' );

		$response = $this->controller->import_rules( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
		$data = $response->get_data();
		$this->assertEquals( 2, $data['imported'] );
		$this->assertEquals( REST_Controller::SCHEMA_VERSION, $data['schema_version'] );
	}

	/**
	 * Test import_rules with invalid data
	 */
	public function test_import_rules_invalid_data(): void {
		$request = new MockWPRESTRequest();
		$request->set_param( 'rules', 'not-an-array' );

		$response = $this->controller->import_rules( $request );

		$this->assertInstanceOf( \WP_Error::class, $response );
		$this->assertEquals( 'rest_invalid_import', $response->get_error_code() );
		$this->assertEquals( 400, $response->get_error_data()['status'] );
	}

	/**
	 * Test schema migration from 1.0 to 1.1
	 */
	public function test_import_rules_schema_migration_1_0_to_1_1(): void {
		$rules_v1_0 = [
			[
				'id'             => 'old-rule',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/1',
				// Missing include_subdomains field
			],
		];

		$this->storage_mock->method( 'import_rules' )
			->willReturnCallback(
				function ( $rules, $merge ) {
					// Verify include_subdomains was added
					$this->assertArrayHasKey( 'include_subdomains', $rules[0] );
					$this->assertTrue( $rules[0]['include_subdomains'] );
					return [
						'imported' => 1,
						'skipped'  => 0,
						'errors'   => [],
					];
				}
			);

		$this->storage_mock->method( 'get_all_rules' )->willReturn( [] );

		$request = new MockWPRESTRequest();
		$request->set_param( 'rules', $rules_v1_0 );
		$request->set_param( 'merge', true );
		$request->set_param( 'version', '1.0' );

		$response = $this->controller->import_rules( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
	}

	/**
	 * Test schema migration from 1.1 to 1.2
	 */
	public function test_import_rules_schema_migration_1_1_to_1_2(): void {
		$rules_v1_1 = [
			[
				'id'                 => 'old-rule',
				'domain'             => 'example.com',
				'format'             => 'path',
				'affiliate_path'     => 'ref/1',
				'include_subdomains' => true,
				// Missing tags field
			],
		];

		$this->storage_mock->method( 'import_rules' )
			->willReturnCallback(
				function ( $rules, $merge ) {
					// Verify tags was added
					$this->assertArrayHasKey( 'tags', $rules[0] );
					$this->assertEquals( [], $rules[0]['tags'] );
					return [
						'imported' => 1,
						'skipped'  => 0,
						'errors'   => [],
					];
				}
			);

		$this->storage_mock->method( 'get_all_rules' )->willReturn( [] );

		$request = new MockWPRESTRequest();
		$request->set_param( 'rules', $rules_v1_1 );
		$request->set_param( 'merge', true );
		$request->set_param( 'version', '1.1' );

		$response = $this->controller->import_rules( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
	}

	/**
	 * Test schema migration from 1.0 directly to 1.2
	 */
	public function test_import_rules_schema_migration_1_0_to_1_2(): void {
		$rules_v1_0 = [
			[
				'id'             => 'old-rule',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/1',
				// Missing both include_subdomains and tags
			],
		];

		$this->storage_mock->method( 'import_rules' )
			->willReturnCallback(
				function ( $rules, $merge ) {
					// Verify both fields were added
					$this->assertArrayHasKey( 'include_subdomains', $rules[0] );
					$this->assertTrue( $rules[0]['include_subdomains'] );
					$this->assertArrayHasKey( 'tags', $rules[0] );
					$this->assertEquals( [], $rules[0]['tags'] );
					return [
						'imported' => 1,
						'skipped'  => 0,
						'errors'   => [],
					];
				}
			);

		$this->storage_mock->method( 'get_all_rules' )->willReturn( [] );

		$request = new MockWPRESTRequest();
		$request->set_param( 'rules', $rules_v1_0 );
		$request->set_param( 'merge', true );
		$request->set_param( 'version', '1.0' );

		$response = $this->controller->import_rules( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
	}

	/**
	 * Test export_rules
	 */
	public function test_export_rules(): void {
		$raw_rules = [
			[
				'id'             => 'rule-1',
				'domain'         => 'example.com',
				'format'         => 'path',
				'affiliate_path' => 'ref/1',
			],
		];

		$this->storage_mock->method( 'get_rules_raw' )->willReturn( $raw_rules );

		$request  = new MockWPRESTRequest();
		$response = $this->controller->export_rules( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
		$data = $response->get_data();
		$this->assertEquals( REST_Controller::SCHEMA_VERSION, $data['version'] );
		$this->assertEquals( $raw_rules, $data['rules'] );
	}

	/**
	 * Test get_settings
	 */
	public function test_get_settings(): void {
		$settings = [
			'output_buffer_enabled' => false,
			'debug_mode'            => true,
		];

		$this->storage_mock->method( 'get_settings' )->willReturn( $settings );

		$request  = new MockWPRESTRequest();
		$response = $this->controller->get_settings( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
		$this->assertEquals( $settings, $response->get_data() );
	}

	/**
	 * Test update_settings success
	 */
	public function test_update_settings_success(): void {
		$updated_settings = [
			'output_buffer_enabled' => true,
			'debug_mode'            => true,
		];

		$this->storage_mock->method( 'update_settings' )->willReturn( true );
		$this->storage_mock->method( 'get_settings' )->willReturn( $updated_settings );

		$request = new MockWPRESTRequest();
		$request->set_param( 'output_buffer_enabled', true );
		$request->set_param( 'debug_mode', true );

		$response = $this->controller->update_settings( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
		$data = $response->get_data();
		$this->assertTrue( $data['output_buffer_enabled'] );
		$this->assertTrue( $data['debug_mode'] );
	}

	/**
	 * Test update_settings failure
	 */
	public function test_update_settings_failure(): void {
		$this->storage_mock->method( 'update_settings' )->willReturn( false );

		$request = new MockWPRESTRequest();
		$request->set_param( 'debug_mode', true );

		$response = $this->controller->update_settings( $request );

		$this->assertInstanceOf( \WP_Error::class, $response );
		$this->assertEquals( 'rest_settings_failed', $response->get_error_code() );
		$this->assertEquals( 500, $response->get_error_data()['status'] );
	}

	/**
	 * Test get_health
	 */
	public function test_get_health(): void {
		$health_data = [
			'rules_count'   => 10,
			'enabled_count' => 8,
			'cache_active'  => true,
			'storage_type'  => 'options',
		];

		$this->storage_mock->method( 'get_health' )->willReturn( $health_data );

		// Mock AFFILIATE_LINK_VERSION constant
		if ( ! defined( 'AFFILIATE_LINK_VERSION' ) ) {
			define( 'AFFILIATE_LINK_VERSION', '1.0.2' );
		}

		$request  = new MockWPRESTRequest();
		$response = $this->controller->get_health( $request );

		$this->assertInstanceOf( \WP_REST_Response::class, $response );
		$data = $response->get_data();

		$this->assertEquals( 'healthy', $data['status'] );
		$this->assertEquals( AFFILIATE_LINK_VERSION, $data['version'] );
		$this->assertEquals( 10, $data['rules_count'] );
		$this->assertEquals( 8, $data['enabled_count'] );
		$this->assertTrue( $data['cache_active'] );
		$this->assertEquals( 'options', $data['storage_type'] );
		$this->assertEquals( PHP_VERSION, $data['php_version'] );
	}
}

/**
 * Mock WP_REST_Request class for testing
 */
class MockWPRESTRequest extends \WP_REST_Request {
	/**
	 * Request parameters
	 *
	 * @var array
	 */
	private array $params = [];

	/**
	 * Set a request parameter
	 *
	 * @param string $key   Parameter name.
	 * @param mixed  $value Parameter value.
	 */
	public function set_param( string $key, $value ): void {
		$this->params[ $key ] = $value;
	}

	/**
	 * Get a request parameter
	 *
	 * @param string $key Parameter name.
	 * @return mixed|null Parameter value or null.
	 */
	public function get_param( string $key ) {
		return $this->params[ $key ] ?? null;
	}

	/**
	 * Check if parameter exists
	 *
	 * @param string $key Parameter name.
	 * @return bool
	 */
	public function has_param( string $key ): bool {
		return isset( $this->params[ $key ] );
	}
}
