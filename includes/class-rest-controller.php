<?php
/**
 * REST API Controller
 *
 * Provides REST endpoints for managing affiliate rules and settings.
 *
 * @package AffiliateLink
 */

namespace AffiliateLink;

use WP_REST_Controller;
use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Class REST_Controller
 *
 * Handles all REST API endpoints for the plugin.
 */
class REST_Controller extends WP_REST_Controller {

	/**
	 * REST namespace.
	 *
	 * @var string
	 */
	protected $namespace = 'affiliate-link-injector/v1';

	/**
	 * Current schema version for import/export.
	 *
	 * Increment when rule structure changes to enable migrations.
	 *
	 * @var string
	 */
	const SCHEMA_VERSION = '1.2';

	/**
	 * Storage instance.
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Constructor.
	 *
	 * @param Storage|null $storage Optional storage instance for dependency injection.
	 */
	public function __construct( ?Storage $storage = null ) {
		$this->storage = $storage ?? new Storage();
	}

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		// Rules collection routes.
		register_rest_route(
			$this->namespace,
			'/rules',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_rules' ],
					'permission_callback' => [ $this, 'check_admin_permission' ],
					'args'                => [
						'page'     => [
							'type'              => 'integer',
							'default'           => 1,
							'minimum'           => 1,
							'sanitize_callback' => 'absint',
						],
						'per_page' => [
							'type'              => 'integer',
							'default'           => 10,
							'minimum'           => 1,
							'maximum'           => 100,
							'sanitize_callback' => 'absint',
						],
						'search'   => [
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
						],
						'enabled'  => [
							'type' => 'boolean',
						],
						'tag'      => [
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
							'description'       => 'Filter rules by tag.',
						],
					],
				],
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'create_rule' ],
					'permission_callback' => [ $this, 'check_admin_permission' ],
					'args'                => $this->get_rule_args(),
				],
			]
		);

		// Import rules - MUST be registered before single rule routes.
		register_rest_route(
			$this->namespace,
			'/rules/import',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'import_rules' ],
				'permission_callback' => [ $this, 'check_admin_permission' ],
				'args'                => [
					'rules'   => [
						'required' => true,
						'type'     => 'array',
					],
					'merge'   => [
						'type'    => 'boolean',
						'default' => true,
					],
					'version' => [
						'type'              => 'string',
						'default'           => '1.0',
						'sanitize_callback' => 'sanitize_text_field',
					],
				],
			]
		);

		// Export rules - MUST be registered before single rule routes.
		register_rest_route(
			$this->namespace,
			'/rules/export',
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'export_rules' ],
				'permission_callback' => [ $this, 'check_admin_permission' ],
			]
		);

		// Bulk delete rules - MUST be registered before single rule routes.
		register_rest_route(
			$this->namespace,
			'/rules/bulk/delete',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'bulk_delete_rules' ],
				'permission_callback' => [ $this, 'check_admin_permission' ],
				'args'                => [
					'ids' => [
						'required'    => true,
						'type'        => 'array',
						'items'       => [ 'type' => 'string' ],
						'description' => 'Array of rule IDs to delete.',
					],
				],
			]
		);

		// Bulk toggle rules - MUST be registered before single rule routes.
		register_rest_route(
			$this->namespace,
			'/rules/bulk/toggle',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'bulk_toggle_rules' ],
				'permission_callback' => [ $this, 'check_admin_permission' ],
				'args'                => [
					'ids'     => [
						'required'    => true,
						'type'        => 'array',
						'items'       => [ 'type' => 'string' ],
						'description' => 'Array of rule IDs to toggle.',
					],
					'enabled' => [
						'required'    => true,
						'type'        => 'boolean',
						'description' => 'New enabled state for all rules.',
					],
				],
			]
		);

		// Get all unique tags - MUST be registered before single rule routes.
		register_rest_route(
			$this->namespace,
			'/rules/tags',
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'get_all_tags' ],
				'permission_callback' => [ $this, 'check_admin_permission' ],
			]
		);

		// Single rule routes - registered after import/export/bulk/tags to avoid matching them as IDs.
		register_rest_route(
			$this->namespace,
			'/rules/(?P<id>[a-zA-Z0-9-]+)',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_rule' ],
					'permission_callback' => [ $this, 'check_admin_permission' ],
					'args'                => [
						'id' => [
							'required'          => true,
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
						],
					],
				],
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ $this, 'update_rule' ],
					'permission_callback' => [ $this, 'check_admin_permission' ],
					'args'                => $this->get_rule_args( false ),
				],
				[
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => [ $this, 'delete_rule' ],
					'permission_callback' => [ $this, 'check_admin_permission' ],
					'args'                => [
						'id' => [
							'required'          => true,
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
						],
					],
				],
			]
		);

		// Toggle rule enabled status (PATCH for partial update).
		register_rest_route(
			$this->namespace,
			'/rules/(?P<id>[a-zA-Z0-9-]+)/toggle',
			[
				'methods'             => WP_REST_Server::EDITABLE, // Accepts PATCH.
				'callback'            => [ $this, 'toggle_rule' ],
				'permission_callback' => [ $this, 'check_admin_permission' ],
				'args'                => [
					'id'      => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					],
					'enabled' => [
						'required' => true,
						'type'     => 'boolean',
					],
				],
			]
		);

		// Settings routes.
		register_rest_route(
			$this->namespace,
			'/settings',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_settings' ],
					'permission_callback' => [ $this, 'check_admin_permission' ],
				],
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ $this, 'update_settings' ],
					'permission_callback' => [ $this, 'check_admin_permission' ],
					'args'                => [
						'output_buffer_enabled' => [
							'type' => 'boolean',
						],
						'debug_mode'            => [
							'type' => 'boolean',
						],
					],
				],
			]
		);

		// Health check endpoint.
		register_rest_route(
			$this->namespace,
			'/health',
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'get_health' ],
				'permission_callback' => [ $this, 'check_admin_permission' ],
			]
		);
	}

	/**
	 * Check if current user has admin permission.
	 *
	 * @return bool|WP_Error True if has permission, WP_Error otherwise.
	 */
	public function check_admin_permission() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to access this resource.', 'affiliate-link-injector' ),
				[ 'status' => 403 ]
			);
		}

		return true;
	}

	/**
	 * Get rules with pagination support.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_rules( WP_REST_Request $request ): WP_REST_Response {
		$page     = $request->get_param( 'page' );
		$per_page = $request->get_param( 'per_page' );
		$search   = $request->get_param( 'search' );
		$enabled  = $request->get_param( 'enabled' );
		$tag      = $request->get_param( 'tag' );

		$rules = $this->storage->get_all_rules();

		// Filter by enabled status if specified.
		if ( null !== $enabled ) {
			$rules = array_filter(
				$rules,
				fn( Rule $rule ) => $rule->is_enabled() === $enabled
			);
		}

		// Filter by tag if specified.
		if ( ! empty( $tag ) ) {
			$rules = array_filter(
				$rules,
				fn( Rule $rule ) => $rule->has_tag( $tag )
			);
		}

		// Filter by search term (matches domain, label, or tags).
		if ( ! empty( $search ) ) {
			$search_lower = strtolower( $search );
			$rules        = array_filter(
				$rules,
				function ( Rule $rule ) use ( $search_lower ) {
					// Match domain or label.
					if ( str_contains( strtolower( $rule->get_domain() ), $search_lower )
						|| str_contains( strtolower( $rule->get_label() ), $search_lower ) ) {
						return true;
					}
					// Match any tag.
					foreach ( $rule->get_tags() as $rule_tag ) {
						if ( str_contains( strtolower( $rule_tag ), $search_lower ) ) {
							return true;
						}
					}
					return false;
				}
			);
		}

		// Re-index after filtering.
		$rules = array_values( $rules );
		$total = count( $rules );

		// Calculate pagination.
		$total_pages = (int) ceil( $total / $per_page );
		$offset      = ( $page - 1 ) * $per_page;

		// Slice for current page.
		$paged_rules = array_slice( $rules, $offset, $per_page );

		$data = array_map(
			fn( Rule $rule ) => $rule->to_array(),
			$paged_rules
		);

		$response = rest_ensure_response( $data );

		// Add pagination headers (WordPress REST API standard).
		$response->header( 'X-WP-Total', $total );
		$response->header( 'X-WP-TotalPages', $total_pages );

		return $response;
	}

	/**
	 * Get a single rule.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_rule( WP_REST_Request $request ) {
		$id   = $request->get_param( 'id' );
		$rule = $this->storage->get_rule( $id );

		if ( null === $rule ) {
			return new WP_Error(
				'rest_rule_not_found',
				__( 'Rule not found.', 'affiliate-link-injector' ),
				[ 'status' => 404 ]
			);
		}

		return rest_ensure_response( $rule->to_array() );
	}

	/**
	 * Create a new rule.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_rule( WP_REST_Request $request ) {
		$data = $this->prepare_rule_data( $request );
		$rule = new Rule( $data );

		$errors = $rule->validate();
		if ( ! empty( $errors ) ) {
			return new WP_Error(
				'rest_invalid_rule',
				implode( ' ', $errors ),
				[ 'status' => 400 ]
			);
		}

		$saved = $this->storage->save_rule( $rule );

		if ( ! $saved ) {
			return new WP_Error(
				'rest_save_failed',
				__( 'Failed to save rule.', 'affiliate-link-injector' ),
				[ 'status' => 500 ]
			);
		}

		return rest_ensure_response( $rule->to_array() );
	}

	/**
	 * Update an existing rule.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_rule( WP_REST_Request $request ) {
		$id            = $request->get_param( 'id' );
		$existing_rule = $this->storage->get_rule( $id );

		if ( null === $existing_rule ) {
			return new WP_Error(
				'rest_rule_not_found',
				__( 'Rule not found.', 'affiliate-link-injector' ),
				[ 'status' => 404 ]
			);
		}

		$data         = $this->prepare_rule_data( $request );
		$data['id']   = $id; // Preserve original ID.
		$updated_rule = new Rule( array_merge( $existing_rule->to_array(), $data ) );

		$errors = $updated_rule->validate();
		if ( ! empty( $errors ) ) {
			return new WP_Error(
				'rest_invalid_rule',
				implode( ' ', $errors ),
				[ 'status' => 400 ]
			);
		}

		$saved = $this->storage->save_rule( $updated_rule );

		if ( ! $saved ) {
			return new WP_Error(
				'rest_save_failed',
				__( 'Failed to update rule.', 'affiliate-link-injector' ),
				[ 'status' => 500 ]
			);
		}

		return rest_ensure_response( $updated_rule->to_array() );
	}

	/**
	 * Delete a rule.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_rule( WP_REST_Request $request ) {
		$id      = $request->get_param( 'id' );
		$deleted = $this->storage->delete_rule( $id );

		if ( ! $deleted ) {
			return new WP_Error(
				'rest_delete_failed',
				__( 'Rule not found or could not be deleted.', 'affiliate-link-injector' ),
				[ 'status' => 404 ]
			);
		}

		return rest_ensure_response( [ 'deleted' => true ] );
	}

	/**
	 * Toggle rule enabled status.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function toggle_rule( WP_REST_Request $request ) {
		$id      = $request->get_param( 'id' );
		$enabled = $request->get_param( 'enabled' );
		$toggled = $this->storage->toggle_rule( $id, $enabled );

		if ( ! $toggled ) {
			return new WP_Error(
				'rest_toggle_failed',
				__( 'Rule not found or could not be toggled.', 'affiliate-link-injector' ),
				[ 'status' => 404 ]
			);
		}

		$rule = $this->storage->get_rule( $id );

		return rest_ensure_response( $rule->to_array() );
	}

	/**
	 * Bulk delete multiple rules.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function bulk_delete_rules( WP_REST_Request $request ) {
		$ids     = $request->get_param( 'ids' );
		$deleted = 0;
		$failed  = [];

		foreach ( $ids as $id ) {
			if ( $this->storage->delete_rule( $id ) ) {
				++$deleted;
			} else {
				$failed[] = $id;
			}
		}

		return rest_ensure_response(
			[
				'deleted' => $deleted,
				'failed'  => $failed,
			]
		);
	}

	/**
	 * Bulk toggle multiple rules.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function bulk_toggle_rules( WP_REST_Request $request ) {
		$ids     = $request->get_param( 'ids' );
		$enabled = $request->get_param( 'enabled' );
		$toggled = 0;
		$failed  = [];

		foreach ( $ids as $id ) {
			if ( $this->storage->toggle_rule( $id, $enabled ) ) {
				++$toggled;
			} else {
				$failed[] = $id;
			}
		}

		return rest_ensure_response(
			[
				'toggled' => $toggled,
				'enabled' => $enabled,
				'failed'  => $failed,
			]
		);
	}

	/**
	 * Get all unique tags from all rules.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_all_tags( WP_REST_Request $request ): WP_REST_Response {
		$rules = $this->storage->get_all_rules();
		$tags  = [];

		foreach ( $rules as $rule ) {
			$tags = array_merge( $tags, $rule->get_tags() );
		}

		// Get unique tags and sort alphabetically.
		$tags = array_values( array_unique( $tags ) );
		sort( $tags, SORT_STRING | SORT_FLAG_CASE );

		return rest_ensure_response( $tags );
	}

	/**
	 * Import rules with schema version handling.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function import_rules( WP_REST_Request $request ) {
		$rules   = $request->get_param( 'rules' );
		$merge   = $request->get_param( 'merge' );
		$version = $request->get_param( 'version' );

		if ( ! is_array( $rules ) ) {
			return new WP_Error(
				'rest_invalid_import',
				__( 'Invalid import data format.', 'affiliate-link-injector' ),
				[ 'status' => 400 ]
			);
		}

		// Apply schema migrations if needed.
		$rules = $this->migrate_rules_schema( $rules, $version );

		$result = $this->storage->import_rules( $rules, $merge );

		return rest_ensure_response(
			[
				'imported'       => $result['imported'],
				'skipped'        => $result['skipped'],
				'errors'         => $result['errors'],
				'schema_version' => self::SCHEMA_VERSION,
				'rules'          => array_map(
					fn( Rule $rule ) => $rule->to_array(),
					$this->storage->get_all_rules()
				),
			]
		);
	}

	/**
	 * Migrate rules from older schema versions.
	 *
	 * @param array  $rules   Raw rules data.
	 * @param string $version Source schema version.
	 * @return array Migrated rules data.
	 */
	private function migrate_rules_schema( array $rules, string $version ): array {
		// Version 1.0 → 1.1: Add include_subdomains default.
		if ( version_compare( $version, '1.1', '<' ) ) {
			$rules = array_map(
				function ( $rule ) {
					if ( is_array( $rule ) && ! isset( $rule['include_subdomains'] ) ) {
						$rule['include_subdomains'] = true;
					}
					return $rule;
				},
				$rules
			);
		}

		// Version 1.1 → 1.2: Add tags array.
		if ( version_compare( $version, '1.2', '<' ) ) {
			$rules = array_map(
				function ( $rule ) {
					if ( is_array( $rule ) && ! isset( $rule['tags'] ) ) {
						$rule['tags'] = [];
					}
					return $rule;
				},
				$rules
			);
		}

		return $rules;
	}

	/**
	 * Export rules with schema version.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function export_rules( WP_REST_Request $request ): WP_REST_Response {
		$rules = $this->storage->get_rules_raw();

		return rest_ensure_response(
			[
				'version' => self::SCHEMA_VERSION,
				'rules'   => $rules,
			]
		);
	}

	/**
	 * Get plugin settings.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_settings( WP_REST_Request $request ): WP_REST_Response {
		return rest_ensure_response( $this->storage->get_settings() );
	}

	/**
	 * Update plugin settings.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_settings( WP_REST_Request $request ) {
		$settings = [];

		if ( $request->has_param( 'output_buffer_enabled' ) ) {
			$settings['output_buffer_enabled'] = (bool) $request->get_param( 'output_buffer_enabled' );
		}

		if ( $request->has_param( 'debug_mode' ) ) {
			$settings['debug_mode'] = (bool) $request->get_param( 'debug_mode' );
		}

		$updated = $this->storage->update_settings( $settings );

		if ( ! $updated ) {
			return new WP_Error(
				'rest_settings_failed',
				__( 'Failed to update settings.', 'affiliate-link-injector' ),
				[ 'status' => 500 ]
			);
		}

		return rest_ensure_response( $this->storage->get_settings() );
	}

	/**
	 * Get plugin health status.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_health( WP_REST_Request $request ): WP_REST_Response {
		$health = $this->storage->get_health();

		return rest_ensure_response(
			[
				'status'        => 'healthy',
				'version'       => defined( 'AFFILIATE_LINK_VERSION' ) ? AFFILIATE_LINK_VERSION : 'unknown',
				'rules_count'   => $health['rules_count'],
				'enabled_count' => $health['enabled_count'],
				'cache_active'  => $health['cache_active'],
				'storage_type'  => $health['storage_type'],
				'php_version'   => PHP_VERSION,
				'wp_version'    => get_bloginfo( 'version' ),
			]
		);
	}

	/**
	 * Get rule endpoint arguments.
	 *
	 * @param bool $require_domain Whether domain is required.
	 * @return array<string, array> Endpoint arguments.
	 */
	private function get_rule_args( bool $require_domain = true ): array {
		return [
			'domain'             => [
				'required'          => $require_domain,
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			],
			'label'              => [
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			],
			'format'             => [
				'type'              => 'string',
				'enum'              => [ 'path', 'query' ],
				'sanitize_callback' => 'sanitize_text_field',
			],
			'affiliate_path'     => [
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			],
			'query_params'       => [
				'type'    => 'object',
				'default' => [],
			],
			'enabled'            => [
				'type'    => 'boolean',
				'default' => true,
			],
			'exclude_paths'      => [
				'type'    => 'array',
				'default' => [],
				'items'   => [
					'type' => 'string',
				],
			],
			'include_subdomains' => [
				'type'    => 'boolean',
				'default' => true,
			],
			'tags'               => [
				'type'    => 'array',
				'default' => [],
				'items'   => [
					'type' => 'string',
				],
			],
		];
	}

	/**
	 * Prepare rule data from request.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return array<string, mixed> Rule data.
	 */
	private function prepare_rule_data( WP_REST_Request $request ): array {
		$data = [];

		$fields = [
			'domain',
			'label',
			'format',
			'affiliate_path',
			'query_params',
			'enabled',
			'exclude_paths',
			'include_subdomains',
			'tags',
		];

		foreach ( $fields as $field ) {
			if ( $request->has_param( $field ) ) {
				$data[ $field ] = $request->get_param( $field );
			}
		}

		return $data;
	}
}
