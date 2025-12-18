<?php
/**
 * Link Processor Engine
 *
 * Uses WP_HTML_Tag_Processor to safely and efficiently modify links
 * in HTML content, appending affiliate tracking data.
 *
 * @package AffiliateLink
 */

namespace AffiliateLink;

use WP_HTML_Tag_Processor;

/**
 * Class Processor
 *
 * Core engine for processing HTML content and modifying matching links.
 */
class Processor {

	/**
	 * Storage instance for retrieving rules.
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Cached active rules for current request.
	 *
	 * @var array<int, Rule>|null
	 */
	private ?array $rules_cache = null;

	/**
	 * Constructor.
	 *
	 * @param Storage $storage Storage instance.
	 */
	public function __construct( Storage $storage ) {
		$this->storage = $storage;
	}

	/**
	 * Process HTML content and append affiliate params to matching domain links.
	 *
	 * @param string $content HTML content to process.
	 * @return string Modified HTML content.
	 */
	public function process_content( string $content ): string {
		// Early bail if no links present.
		if ( strpos( $content, '<a' ) === false ) {
			return $content;
		}

		$rules = $this->get_active_rules();
		if ( empty( $rules ) ) {
			return $content;
		}

		// Optimization: Check if any target domains exist in content.
		$domains_found = false;
		foreach ( $rules as $rule ) {
			if ( strpos( $content, $rule->get_domain() ) !== false ) {
				$domains_found = true;
				break;
			}
		}

		if ( ! $domains_found ) {
			return $content;
		}

		// Use WordPress HTML API for safe, efficient processing.
		$processor = new WP_HTML_Tag_Processor( $content );

		while ( $processor->next_tag( 'a' ) ) {
			$href = $processor->get_attribute( 'href' );

			if ( empty( $href ) || ! is_string( $href ) ) {
				continue;
			}

			$modified_url = $this->maybe_modify_url( $href, $rules );

			if ( $modified_url !== $href ) {
				$processor->set_attribute( 'href', $modified_url );
			}
		}

		return $processor->get_updated_html();
	}

	/**
	 * Get active rules (cached for request lifecycle).
	 *
	 * @return array<int, Rule> Array of active Rule objects.
	 */
	private function get_active_rules(): array {
		if ( null === $this->rules_cache ) {
			$this->rules_cache = $this->storage->get_enabled_rules();
		}

		return $this->rules_cache;
	}

	/**
	 * Check URL against rules and modify if matching.
	 *
	 * @param string        $url   The URL to check.
	 * @param array<Rule>   $rules Array of Rule objects.
	 * @return string Modified URL or original if no match.
	 */
	private function maybe_modify_url( string $url, array $rules ): string {
		$parsed = wp_parse_url( $url );

		// Skip relative URLs, anchors, mailto, tel, etc.
		if ( empty( $parsed['host'] ) ) {
			return $url;
		}

		foreach ( $rules as $rule ) {
			if ( $this->domain_matches( $parsed['host'], $rule ) ) {
				// Check for path exclusions.
				if ( $this->is_excluded_path( $parsed['path'] ?? '', $rule ) ) {
					continue;
				}

				return $this->append_affiliate_data( $url, $parsed, $rule );
			}
		}

		return $url;
	}

	/**
	 * Check if URL host matches target domain.
	 *
	 * @param string $host URL host.
	 * @param Rule   $rule Rule to match against.
	 * @return bool True if matches.
	 */
	private function domain_matches( string $host, Rule $rule ): bool {
		$target_domain = $rule->get_domain();

		// Exact match.
		if ( $host === $target_domain ) {
			return true;
		}

		// Subdomain match (e.g., docs.wpfusion.com matches wpfusion.com).
		if ( $rule->includes_subdomains() && str_ends_with( $host, '.' . $target_domain ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Check if path is excluded from affiliate tracking.
	 *
	 * @param string $path URL path.
	 * @param Rule   $rule Rule with exclusion patterns.
	 * @return bool True if path should be excluded.
	 */
	private function is_excluded_path( string $path, Rule $rule ): bool {
		$exclusions = $rule->get_exclude_paths();

		if ( empty( $exclusions ) ) {
			return false;
		}

		foreach ( $exclusions as $exclusion ) {
			// Normalize paths for comparison.
			$exclusion = '/' . trim( $exclusion, '/' );
			$check_path = '/' . trim( $path, '/' );

			// Exact match or starts with exclusion path.
			if ( $check_path === $exclusion || str_starts_with( $check_path, $exclusion . '/' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Append affiliate tracking to URL.
	 *
	 * @param string $url    Original URL.
	 * @param array  $parsed Parsed URL components.
	 * @param Rule   $rule   Rule with affiliate data.
	 * @return string Modified URL.
	 */
	private function append_affiliate_data( string $url, array $parsed, Rule $rule ): string {
		// Don't double-append if already present.
		if ( $this->has_affiliate_data( $url, $rule ) ) {
			return $url;
		}

		$format = $rule->get_format();

		switch ( $format ) {
			case 'path':
				return $this->append_path_affiliate( $parsed, $rule );

			case 'query':
				return $this->append_query_affiliate( $url, $rule );

			default:
				/**
				 * Filter for custom affiliate format handlers.
				 *
				 * @param string $url    Original URL.
				 * @param array  $parsed Parsed URL components.
				 * @param Rule   $rule   Rule configuration.
				 */
				return apply_filters(
					'affiliate_link_injector/custom_format',
					$url,
					$parsed,
					$rule
				);
		}
	}

	/**
	 * Check if URL already contains affiliate data.
	 *
	 * @param string $url  URL to check.
	 * @param Rule   $rule Rule with affiliate identifiers.
	 * @return bool True if affiliate data already present.
	 */
	private function has_affiliate_data( string $url, Rule $rule ): bool {
		$format = $rule->get_format();

		if ( 'path' === $format ) {
			$affiliate_path = $rule->get_affiliate_path();
			// Check if path segment exists in URL.
			return strpos( $url, '/' . trim( $affiliate_path, '/' ) ) !== false;
		}

		if ( 'query' === $format ) {
			$params = $rule->get_query_params();
			// Check if any of the query params already exist.
			foreach ( array_keys( $params ) as $key ) {
				if ( strpos( $url, $key . '=' ) !== false ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Append path-based affiliate data (e.g., /ref/95/).
	 *
	 * @param array $parsed Parsed URL components.
	 * @param Rule  $rule   Rule with path configuration.
	 * @return string Modified URL.
	 */
	private function append_path_affiliate( array $parsed, Rule $rule ): string {
		$path           = rtrim( $parsed['path'] ?? '', '/' );
		$affiliate_path = '/' . trim( $rule->get_affiliate_path(), '/' );

		// Build URL from components.
		$scheme = $parsed['scheme'] ?? 'https';
		$host   = $parsed['host'];
		$port   = isset( $parsed['port'] ) ? ':' . $parsed['port'] : '';

		$new_url = $scheme . '://' . $host . $port . $path . $affiliate_path;

		// Preserve query string.
		if ( ! empty( $parsed['query'] ) ) {
			$new_url .= '?' . $parsed['query'];
		}

		// Preserve fragment.
		if ( ! empty( $parsed['fragment'] ) ) {
			$new_url .= '#' . $parsed['fragment'];
		}

		return $new_url;
	}

	/**
	 * Append query-based affiliate data (e.g., ?ref=95).
	 *
	 * @param string $url  Original URL.
	 * @param Rule   $rule Rule with query parameters.
	 * @return string Modified URL.
	 */
	private function append_query_affiliate( string $url, Rule $rule ): string {
		$params = $rule->get_query_params();

		return add_query_arg( $params, $url );
	}

	/**
	 * Clear the rules cache.
	 *
	 * Useful when rules are updated during the same request.
	 *
	 * @return void
	 */
	public function clear_cache(): void {
		$this->rules_cache = null;
	}
}
