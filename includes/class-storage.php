<?php
/**
 * Storage Layer
 *
 * Handles persistence of affiliate rules using WordPress Options API.
 *
 * @package AffiliateLink
 */

namespace AffiliateLink;

/**
 * Class Storage
 *
 * CRUD operations for affiliate rules and plugin settings.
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
	 * Get all rules.
	 *
	 * @return array<Rule> Array of Rule objects.
	 */
	public function get_all_rules(): array {
		$raw_rules = get_option( self::RULES_OPTION, [] );

		if ( ! is_array( $raw_rules ) ) {
			return [];
		}

		return array_map(
			fn( array $data ) => new Rule( $data ),
			$raw_rules
		);
	}

	/**
	 * Get only enabled rules.
	 *
	 * @return array<Rule> Array of enabled Rule objects.
	 */
	public function get_enabled_rules(): array {
		return array_filter(
			$this->get_all_rules(),
			fn( Rule $rule ) => $rule->is_enabled()
		);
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

		return update_option( self::RULES_OPTION, $raw_rules );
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

		return update_option( self::RULES_OPTION, $raw_rules );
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
		return get_option( self::RULES_OPTION, [] );
	}

	/**
	 * Import rules from raw array data.
	 *
	 * @param array $raw_rules Array of rule data.
	 * @param bool  $merge     Whether to merge with existing rules (true) or replace (false).
	 * @return int Number of rules imported.
	 */
	public function import_rules( array $raw_rules, bool $merge = true ): int {
		$valid_rules = [];

		foreach ( $raw_rules as $data ) {
			if ( ! is_array( $data ) ) {
				continue;
			}

			$rule = new Rule( $data );

			if ( $rule->is_valid() ) {
				$valid_rules[] = $rule->to_array();
			}
		}

		if ( $merge ) {
			$existing = get_option( self::RULES_OPTION, [] );
			$existing_ids = array_column( $existing, 'id' );

			foreach ( $valid_rules as $rule_data ) {
				$index = array_search( $rule_data['id'], $existing_ids, true );
				if ( false !== $index ) {
					// Update existing.
					$existing[ $index ] = $rule_data;
				} else {
					// Add new.
					$existing[] = $rule_data;
				}
			}

			$valid_rules = $existing;
		}

		update_option( self::RULES_OPTION, $valid_rules );

		return count( $valid_rules );
	}

	/**
	 * Get plugin settings.
	 *
	 * @return array<string, mixed> Settings array.
	 */
	public function get_settings(): array {
		$defaults = [
			'output_buffer_enabled' => false,
			'debug_mode'            => false,
		];

		$settings = get_option( self::SETTINGS_OPTION, [] );

		return wp_parse_args( $settings, $defaults );
	}

	/**
	 * Update plugin settings.
	 *
	 * @param array $settings Settings to update.
	 * @return bool True on success.
	 */
	public function update_settings( array $settings ): bool {
		$current  = $this->get_settings();
		$updated  = wp_parse_args( $settings, $current );

		return update_option( self::SETTINGS_OPTION, $updated );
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
		return update_option( self::RULES_OPTION, [] );
	}
}
