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

		try {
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

				// Check for exclusion class.
				$class = $processor->get_attribute( 'class' ) ?? '';
				if ( $this->has_exclusion_class( $class ) ) {
					continue;
				}

				$modified_url = $this->maybe_modify_url( $href, $rules );

				if ( $modified_url !== $href ) {
					$processor->set_attribute( 'href', $modified_url );
				}
			}

			return $processor->get_updated_html();
		} catch ( \Exception $e ) {
			// Log error but don't break the page.
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Affiliate Link Injector: ' . $e->getMessage() );
			}
			return $content; // Return original content on failure.
		}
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
	 * Uses first-match-wins precedence: rules are evaluated in storage order
	 * and the first matching rule is applied. To control precedence, reorder
	 * rules in the admin interface.
	 *
	 * @param string      $url   The URL to check.
	 * @param array<Rule> $rules Array of Rule objects in precedence order.
	 * @return string Modified URL or original if no match.
	 */
	private function maybe_modify_url( string $url, array $rules ): string {
		// Security: Skip potentially dangerous URL schemes.
		if ( $this->is_unsafe_url( $url ) ) {
			return $url;
		}

		$parsed = wp_parse_url( $url );

		// Skip relative URLs, anchors, mailto, tel, etc.
		if ( empty( $parsed['host'] ) ) {
			return $url;
		}

		/**
		 * Filter whether to process this link.
		 *
		 * @param bool   $should_process Whether to process the link.
		 * @param string $url            The URL being checked.
		 * @param array  $parsed         Parsed URL components.
		 */
		$should_process = apply_filters( 'affiliate_link_injector/should_process_link', true, $url, $parsed );
		if ( ! $should_process ) {
			return $url;
		}

		foreach ( $rules as $rule ) {
			$port = isset( $parsed['port'] ) ? (int) $parsed['port'] : null;
			if ( $this->domain_matches( $parsed['host'], $rule, $port ) ) {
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
	 * @param string   $host   URL host (without port).
	 * @param Rule     $rule   Rule to match against.
	 * @param int|null $port   URL port (optional).
	 * @return bool True if matches.
	 */
	private function domain_matches( string $host, Rule $rule, ?int $port = null ): bool {
		$target_domain = $rule->get_domain();

		// Build host with port for comparison if port exists.
		$host_with_port = $port ? $host . ':' . $port : $host;

		// Exact match (with or without port).
		if ( $host_with_port === $target_domain || $host === $target_domain ) {
			return true;
		}

		// Strip port from target domain for subdomain matching.
		$target_host = preg_replace( '/:\d+$/', '', $target_domain );

		// Subdomain match (e.g., docs.wpfusion.com matches wpfusion.com).
		if ( $rule->includes_subdomains() && str_ends_with( $host, '.' . $target_host ) ) {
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
			$exclusion  = '/' . trim( $exclusion, '/' );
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

		$format   = $rule->get_format();
		$modified = $url;

		switch ( $format ) {
			case 'path':
				$modified = $this->append_path_affiliate( $parsed, $rule );
				break;

			case 'query':
				$modified = $this->append_query_affiliate( $url, $rule );
				break;

			default:
				/**
				 * Filter for custom affiliate format handlers.
				 *
				 * @param string $url    Original URL.
				 * @param array  $parsed Parsed URL components.
				 * @param Rule   $rule   Rule configuration.
				 */
				$modified = apply_filters(
					'affiliate_link_injector/custom_format',
					$url,
					$parsed,
					$rule
				);
		}

		/**
		 * Filter the modified URL before returning.
		 *
		 * @param string $modified Modified URL with affiliate data.
		 * @param string $url      Original URL.
		 * @param Rule   $rule     Rule configuration.
		 */
		$modified = apply_filters( 'affiliate_link_injector/modified_url', $modified, $url, $rule );

		/**
		 * Action fired after a link has been processed.
		 *
		 * @param string $url      Original URL.
		 * @param string $modified Modified URL with affiliate data.
		 * @param Rule   $rule     Rule configuration.
		 */
		do_action( 'affiliate_link_injector/link_processed', $url, $modified, $rule );

		return $modified;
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
	 * Check if link has an exclusion class.
	 *
	 * @param string $class Class attribute value.
	 * @return bool True if link should be excluded.
	 */
	private function has_exclusion_class( string $class ): bool {
		/**
		 * Filter the list of CSS classes that prevent affiliate link injection.
		 *
		 * @param array $exclusion_classes Array of class names to exclude.
		 */
		$exclusion_classes = apply_filters(
			'affiliate_link_injector/exclusion_classes',
			[ 'no-affiliate', 'ali-skip' ]
		);

		$link_classes = array_filter( explode( ' ', $class ) );

		return ! empty( array_intersect( $link_classes, $exclusion_classes ) );
	}

	/**
	 * Check if URL uses an unsafe scheme that should not be processed.
	 *
	 * Protects against XSS and other injection attacks by rejecting
	 * dangerous URL schemes before processing.
	 *
	 * @param string $url URL to check.
	 * @return bool True if URL is unsafe and should be skipped.
	 */
	private function is_unsafe_url( string $url ): bool {
		// Empty or whitespace-only URLs.
		if ( empty( trim( $url ) ) ) {
			return true;
		}

		// URLs that are too long (potential DoS).
		if ( strlen( $url ) > 2048 ) {
			return true;
		}

		/**
		 * Filter the list of unsafe URL schemes to skip.
		 *
		 * @param array $unsafe_schemes Array of scheme prefixes to block.
		 */
		$unsafe_schemes = apply_filters(
			'affiliate_link_injector/unsafe_schemes',
			[
				'javascript:',
				'data:',
				'vbscript:',
				'file:',
				'blob:',
			]
		);

		$url_lower = strtolower( trim( $url ) );

		foreach ( $unsafe_schemes as $scheme ) {
			if ( str_starts_with( $url_lower, $scheme ) ) {
				return true;
			}
		}

		// Check for encoded javascript (common XSS bypass).
		$decoded = urldecode( $url_lower );
		if ( preg_match( '/^(javascript|data|vbscript):/i', $decoded ) ) {
			return true;
		}

		return false;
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
