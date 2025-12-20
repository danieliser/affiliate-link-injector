<?php
/**
 * Rule Data Model
 *
 * Represents an affiliate link injection rule configuration.
 *
 * @package AffiliateLink
 */

namespace AffiliateLink;

/**
 * Class Rule
 *
 * Immutable data object representing a single affiliate rule.
 */
class Rule {

	/**
	 * Unique rule identifier.
	 *
	 * @var string
	 */
	private string $id;

	/**
	 * Target domain to match (e.g., 'wpfusion.com').
	 *
	 * @var string
	 */
	private string $domain;

	/**
	 * Human-readable label for the rule.
	 *
	 * @var string
	 */
	private string $label;

	/**
	 * Tracking format: 'path' or 'query'.
	 *
	 * @var string
	 */
	private string $format;

	/**
	 * Path segment to append (for path format, e.g., 'ref/95').
	 *
	 * @var string
	 */
	private string $affiliate_path;

	/**
	 * Query parameters to add (for query format).
	 *
	 * @var array<string, string>
	 */
	private array $query_params;

	/**
	 * Whether the rule is active.
	 *
	 * @var bool
	 */
	private bool $enabled;

	/**
	 * Paths to exclude from tracking.
	 *
	 * @var array<string>
	 */
	private array $exclude_paths;

	/**
	 * Whether to match subdomains of the target domain.
	 *
	 * @var bool
	 */
	private bool $include_subdomains;

	/**
	 * Tags for categorizing rules.
	 *
	 * @var array<string>
	 */
	private array $tags;

	/**
	 * Constructor.
	 *
	 * @param array $data Rule configuration data.
	 */
	public function __construct( array $data ) {
		$this->id                 = $data['id'] ?? wp_generate_uuid4();
		$this->domain             = $this->sanitize_domain( $data['domain'] ?? '' );
		$this->label              = sanitize_text_field( $data['label'] ?? $this->domain );
		$this->format             = in_array( $data['format'] ?? 'path', [ 'path', 'query' ], true ) ? ( $data['format'] ?? 'path' ) : 'path';
		$this->affiliate_path     = sanitize_text_field( $data['affiliate_path'] ?? '' );
		$this->query_params       = $this->sanitize_query_params( $data['query_params'] ?? [] );
		$this->enabled            = (bool) ( $data['enabled'] ?? true );
		$this->exclude_paths      = $this->sanitize_paths( $data['exclude_paths'] ?? [] );
		$this->include_subdomains = (bool) ( $data['include_subdomains'] ?? true );
		$this->tags               = $this->sanitize_tags( $data['tags'] ?? [] );
	}

	/**
	 * Get rule ID.
	 *
	 * @return string
	 */
	public function get_id(): string {
		return $this->id;
	}

	/**
	 * Get target domain.
	 *
	 * @return string
	 */
	public function get_domain(): string {
		return $this->domain;
	}

	/**
	 * Get rule label.
	 *
	 * @return string
	 */
	public function get_label(): string {
		return $this->label;
	}

	/**
	 * Get tracking format.
	 *
	 * @return string 'path' or 'query'
	 */
	public function get_format(): string {
		return $this->format;
	}

	/**
	 * Get affiliate path segment.
	 *
	 * @return string
	 */
	public function get_affiliate_path(): string {
		return $this->affiliate_path;
	}

	/**
	 * Get query parameters.
	 *
	 * @return array<string, string>
	 */
	public function get_query_params(): array {
		return $this->query_params;
	}

	/**
	 * Check if rule is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled(): bool {
		return $this->enabled;
	}

	/**
	 * Get excluded paths.
	 *
	 * @return array<string>
	 */
	public function get_exclude_paths(): array {
		return $this->exclude_paths;
	}

	/**
	 * Check if subdomains should be matched.
	 *
	 * @return bool
	 */
	public function includes_subdomains(): bool {
		return $this->include_subdomains;
	}

	/**
	 * Get rule tags.
	 *
	 * @return array<string>
	 */
	public function get_tags(): array {
		return $this->tags;
	}

	/**
	 * Check if rule has a specific tag.
	 *
	 * @param string $tag Tag to check.
	 * @return bool
	 */
	public function has_tag( string $tag ): bool {
		return in_array( strtolower( $tag ), array_map( 'strtolower', $this->tags ), true );
	}

	/**
	 * Convert rule to array for storage.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return [
			'id'                 => $this->id,
			'domain'             => $this->domain,
			'label'              => $this->label,
			'format'             => $this->format,
			'affiliate_path'     => $this->affiliate_path,
			'query_params'       => $this->query_params,
			'enabled'            => $this->enabled,
			'exclude_paths'      => $this->exclude_paths,
			'include_subdomains' => $this->include_subdomains,
			'tags'               => $this->tags,
		];
	}

	/**
	 * Create a new Rule with updated properties.
	 *
	 * @param array $updates Properties to update.
	 * @return Rule New Rule instance.
	 */
	public function with( array $updates ): Rule {
		return new self( array_merge( $this->to_array(), $updates ) );
	}

	/**
	 * Validate the rule configuration.
	 *
	 * @return array<string> Array of validation error messages.
	 */
	public function validate(): array {
		$errors = [];

		if ( empty( $this->domain ) ) {
			$errors[] = __( 'Domain is required.', 'affiliate-link-injector' );
		} elseif ( ! $this->is_valid_domain( $this->domain ) ) {
			$errors[] = __( 'Invalid domain format.', 'affiliate-link-injector' );
		}

		if ( 'path' === $this->format && empty( $this->affiliate_path ) ) {
			$errors[] = __( 'Affiliate path is required for path format.', 'affiliate-link-injector' );
		}

		if ( 'query' === $this->format && empty( $this->query_params ) ) {
			$errors[] = __( 'Query parameters are required for query format.', 'affiliate-link-injector' );
		}

		return $errors;
	}

	/**
	 * Check if rule is valid.
	 *
	 * @return bool
	 */
	public function is_valid(): bool {
		return empty( $this->validate() );
	}

	/**
	 * Check if domain format is valid.
	 *
	 * @param string $domain Domain to validate.
	 * @return bool True if valid domain format.
	 */
	private function is_valid_domain( string $domain ): bool {
		// Allow domains like: example.com, sub.example.com, example.co.uk, example.com:8080.
		return (bool) preg_match( '/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}(:\d+)?$/i', $domain );
	}

	/**
	 * Sanitize domain input.
	 *
	 * @param string $domain Raw domain input.
	 * @return string Sanitized domain.
	 */
	private function sanitize_domain( string $domain ): string {
		// Remove protocol if present.
		$domain = preg_replace( '#^https?://#i', '', $domain );
		// Remove trailing slashes and paths.
		$domain = preg_replace( '#/.*$#', '', $domain );
		// Note: www. prefix removal is commented out - could be made configurable.
		// phpcs:ignore Squiz.Commenting.InlineComment.InvalidEndChar
		// $domain = preg_replace( '#^www\.#i', '', $domain );

		return strtolower( trim( $domain ) );
	}

	/**
	 * Sanitize query parameters.
	 *
	 * @param array $params Raw parameters.
	 * @return array<string, string> Sanitized parameters.
	 */
	private function sanitize_query_params( array $params ): array {
		$sanitized = [];

		foreach ( $params as $key => $value ) {
			$key = sanitize_key( $key );
			if ( ! empty( $key ) ) {
				$sanitized[ $key ] = sanitize_text_field( $value );
			}
		}

		return $sanitized;
	}

	/**
	 * Sanitize path list.
	 *
	 * @param array $paths Raw paths.
	 * @return array<string> Sanitized paths.
	 */
	private function sanitize_paths( array $paths ): array {
		return array_values(
			array_filter(
				array_map(
					function ( $path ) {
						$sanitized = trim( sanitize_text_field( $path ), '/' );
						return ! empty( $sanitized ) ? '/' . $sanitized : '';
					},
					$paths
				)
			)
		);
	}

	/**
	 * Sanitize tag list.
	 *
	 * @param array $tags Raw tags.
	 * @return array<string> Sanitized unique tags.
	 */
	private function sanitize_tags( array $tags ): array {
		$sanitized = array_map(
			function ( $tag ) {
				return trim( sanitize_text_field( $tag ) );
			},
			$tags
		);

		// Remove empty and duplicate tags.
		return array_values( array_unique( array_filter( $sanitized ) ) );
	}
}
