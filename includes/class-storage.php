<?php
/**
 * Storage Layer
 *
 * Handles persistence of affiliate rules using WordPress Options API
 * with object caching for performance.
 *
 * @package AffiliateLink
 */

namespace AffiliateLink;

/**
 * Class Storage
 *
 * CRUD operations for affiliate rules and plugin settings with caching.
 */
class Storage {

	/**
	 * Option key for storing rules.
	 *
	 * @var string
	 */
	const RULES_OPTION = 'affiliate_link_rules';

	/**
	 * Option key for plugin settings.
	 *
	 * @var string
	 */
	const SETTINGS_OPTION = 'affiliate_link_settings';

	/**
	 * Cache group for object caching.
	 *
	 * @var string
	 */
	const CACHE_GROUP = 'affiliate_link_injector';

	/**
	 * Cache TTL in seconds (1 hour).
	 *
	 * @var int
	 */
	const CACHE_TTL = 3600;

	/**
	 * Get all rules with caching.
	 *
	 * @return array<Rule> Array of Rule objects.
	 */
	public function get_all_rules(): array {
		$cache_key = 'all_rules';
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false !== $cached ) {
			return array_map(
				fn( array $data ) => new Rule( $data ),
				$cached
			);
		}

		$raw_rules = get_option( self::RULES_OPTION, [] );

		if ( ! is_array( $raw_rules ) ) {
			$raw_rules = [];
		}

		wp_cache_set( $cache_key, $raw_rules, self::CACHE_GROUP, self::CACHE_TTL );

		return array_map(
			fn( array $data ) => new Rule( $data ),
			$raw_rules
		);
	}

	/**
	 * Get only enabled rules.
	 *
	 * Rules are returned in storage order. When processing links,
	 * the first matching rule wins (first-match precedence).
	 *
	 * @return array<Rule> Array of enabled Rule objects in precedence order.
	 */
	public function get_enabled_rules(): array {
		$cache_key = 'enabled_rules';
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false !== $cached ) {
			return array_map(
				fn( array $data ) => new Rule( $data ),
				$cached
			);
		}

		$enabled = array_filter(
			$this->get_all_rules(),
			fn( Rule $rule ) => $rule->is_enabled()
		);

		// Re-index to ensure consistent array keys.
		$enabled = array_values( $enabled );

		// Cache raw data for enabled rules.
		$raw_enabled = array_map(
			fn( Rule $rule ) => $rule->to_array(),
			$enabled
		);

		wp_cache_set( $cache_key, $raw_enabled, self::CACHE_GROUP, self::CACHE_TTL );

		return $enabled;
	}

	/**
	 * Get a single rule by ID.
	 *
	 * @param string $id Rule ID.
	 * @return Rule|null Rule object or null if not found.
	 */
	public function get_rule( string $id ): ?Rule {
		$rules = $this->get_all_rules();

		foreach ( $rules as $rule ) {
			if ( $rule->get_id() === $id ) {
				return $rule;
			}
		}

		return null;
	}

	/**
	 * Save a rule (create or update).
	 *
	 * @param Rule $rule Rule to save.
	 * @return bool True on success.
	 */
	public function save_rule( Rule $rule ): bool {
		$raw_rules = get_option( self::RULES_OPTION, [] );

		if ( ! is_array( $raw_rules ) ) {
			$raw_rules = [];
		}

		// Find existing rule index.
		$existing_index = null;
		foreach ( $raw_rules as $index => $data ) {
			if ( ( $data['id'] ?? '' ) === $rule->get_id() ) {
				$existing_index = $index;
				break;
			}
		}

		if ( null !== $existing_index ) {
			// Update existing.
			$raw_rules[ $existing_index ] = $rule->to_array();
		} else {
			// Add new.
			$raw_rules[] = $rule->to_array();
		}

		$result = update_option( self::RULES_OPTION, $raw_rules );

		if ( $result ) {
			$this->invalidate_cache();
		}

		return $result;
	}

	/**
	 * Delete a rule by ID.
	 *
	 * @param string $id Rule ID to delete.
	 * @return bool True if rule was deleted.
	 */
	public function delete_rule( string $id ): bool {
		$raw_rules = get_option( self::RULES_OPTION, [] );

		if ( ! is_array( $raw_rules ) ) {
			return false;
		}

		$initial_count = count( $raw_rules );

		$raw_rules = array_filter(
			$raw_rules,
			fn( array $data ) => ( $data['id'] ?? '' ) !== $id
		);

		// Re-index array.
		$raw_rules = array_values( $raw_rules );

		if ( count( $raw_rules ) === $initial_count ) {
			return false; // Nothing was deleted.
		}

		$result = update_option( self::RULES_OPTION, $raw_rules );

		if ( $result ) {
			$this->invalidate_cache();
		}

		return $result;
	}

	/**
	 * Toggle rule enabled status.
	 *
	 * @param string $id      Rule ID.
	 * @param bool   $enabled New enabled status.
	 * @return bool True on success.
	 */
	public function toggle_rule( string $id, bool $enabled ): bool {
		$rule = $this->get_rule( $id );

		if ( null === $rule ) {
			return false;
		}

		$updated_rule = $rule->with( [ 'enabled' => $enabled ] );

		return $this->save_rule( $updated_rule );
	}

	/**
	 * Get all rules as raw array data.
	 *
	 * Useful for export functionality.
	 *
	 * @return array<array> Raw rule data.
	 */
	public function get_rules_raw(): array {
		$raw = get_option( self::RULES_OPTION, [] );
		return is_array( $raw ) ? $raw : [];
	}

	/**
	 * Import rules from raw array data with transaction safety.
	 *
	 * Uses atomic update - either all valid rules are imported or none.
	 * Invalid rules are silently skipped; use validate_import() first
	 * to get detailed validation results.
	 *
	 * @param array $raw_rules Array of rule data.
	 * @param bool  $merge     Whether to merge with existing rules (true) or replace (false).
	 * @return array{imported: int, skipped: int, errors: array<string>} Import results.
	 * @throws \RuntimeException If rules cannot be saved to database.
	 */
	public function import_rules( array $raw_rules, bool $merge = true ): array {
		$valid_rules = [];
		$errors      = [];
		$skipped     = 0;

		foreach ( $raw_rules as $index => $data ) {
			if ( ! is_array( $data ) ) {
				++$skipped;
				$errors[] = sprintf( 'Rule %d: Invalid data format', $index );
				continue;
			}

			$rule              = new Rule( $data );
			$validation_errors = $rule->validate();

			if ( ! empty( $validation_errors ) ) {
				++$skipped;
				$errors[] = sprintf(
					'Rule %d (%s): %s',
					$index,
					$data['label'] ?? $data['domain'] ?? 'unknown',
					implode( ', ', $validation_errors )
				);
				continue;
			}

			$valid_rules[] = $rule->to_array();
		}

		// Backup current state for potential rollback.
		$backup = get_option( self::RULES_OPTION, [] );

		try {
			$final_rules = $valid_rules;

			if ( $merge && ! empty( $backup ) ) {
				$existing_ids = array_column( $backup, 'id' );

				foreach ( $valid_rules as $rule_data ) {
					$index = array_search( $rule_data['id'], $existing_ids, true );
					if ( false !== $index ) {
						// Update existing.
						$backup[ $index ] = $rule_data;
					} else {
						// Add new.
						$backup[] = $rule_data;
					}
				}

				$final_rules = $backup;
			}

			$result = update_option( self::RULES_OPTION, $final_rules );

			if ( ! $result ) {
				// Check if it's because nothing changed.
				$current = get_option( self::RULES_OPTION, [] );
				if ( $current !== $final_rules ) {
					throw new \RuntimeException( 'Failed to save rules to database' );
				}
			}

			$this->invalidate_cache();

			return [
				'imported' => count( $valid_rules ),
				'skipped'  => $skipped,
				'errors'   => $errors,
			];

		} catch ( \Exception $e ) {
			// Rollback on failure.
			update_option( self::RULES_OPTION, $backup );
			$this->invalidate_cache();

			return [
				'imported' => 0,
				'skipped'  => count( $raw_rules ),
				'errors'   => [ $e->getMessage() ],
			];
		}
	}

	/**
	 * Get plugin settings with caching.
	 *
	 * @return array<string, mixed> Settings array.
	 */
	public function get_settings(): array {
		$defaults = [
			'output_buffer_enabled' => false,
			'debug_mode'            => false,
		];

		$cache_key = 'settings';
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false !== $cached ) {
			return wp_parse_args( $cached, $defaults );
		}

		$settings = get_option( self::SETTINGS_OPTION, [] );
		$settings = wp_parse_args( $settings, $defaults );

		wp_cache_set( $cache_key, $settings, self::CACHE_GROUP, self::CACHE_TTL );

		return $settings;
	}

	/**
	 * Update plugin settings.
	 *
	 * @param array $settings Settings to update.
	 * @return bool True on success (or if nothing changed).
	 */
	public function update_settings( array $settings ): bool {
		$current = $this->get_settings();
		$updated = wp_parse_args( $settings, $current );

		// Check if anything actually changed.
		if ( $current === $updated ) {
			return true; // Nothing changed, but that's not an error.
		}

		$result = update_option( self::SETTINGS_OPTION, $updated );

		if ( $result ) {
			wp_cache_delete( 'settings', self::CACHE_GROUP );
		}

		return $result;
	}

	/**
	 * Get a specific setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value if not set.
	 * @return mixed Setting value.
	 */
	public function get_setting( string $key, $default = null ) {
		$settings = $this->get_settings();

		return $settings[ $key ] ?? $default;
	}

	/**
	 * Check if output buffer is enabled.
	 *
	 * @return bool
	 */
	public function is_output_buffer_enabled(): bool {
		return (bool) $this->get_setting( 'output_buffer_enabled', false );
	}

	/**
	 * Check if debug mode is enabled.
	 *
	 * @return bool
	 */
	public function is_debug_mode(): bool {
		return (bool) $this->get_setting( 'debug_mode', false );
	}

	/**
	 * Clear all rules.
	 *
	 * @return bool True on success.
	 */
	public function clear_all_rules(): bool {
		$result = update_option( self::RULES_OPTION, [] );

		if ( $result ) {
			$this->invalidate_cache();
		}

		return $result;
	}

	/**
	 * Get storage health information.
	 *
	 * @return array{rules_count: int, enabled_count: int, cache_active: bool, last_modified: string|null}
	 */
	public function get_health(): array {
		$all_rules     = $this->get_all_rules();
		$enabled_rules = array_filter( $all_rules, fn( Rule $r ) => $r->is_enabled() );

		// Check if object caching is working.
		$test_key = 'health_check_' . time();
		wp_cache_set( $test_key, true, self::CACHE_GROUP, 60 );
		$cache_active = wp_cache_get( $test_key, self::CACHE_GROUP ) === true;
		wp_cache_delete( $test_key, self::CACHE_GROUP );

		return [
			'rules_count'   => count( $all_rules ),
			'enabled_count' => count( $enabled_rules ),
			'cache_active'  => $cache_active,
			'storage_type'  => 'wp_options',
		];
	}

	/**
	 * Invalidate all rule caches.
	 *
	 * @return void
	 */
	public function invalidate_cache(): void {
		wp_cache_delete( 'all_rules', self::CACHE_GROUP );
		wp_cache_delete( 'enabled_rules', self::CACHE_GROUP );
	}
}
