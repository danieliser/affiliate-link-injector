<?php
/**
 * Seed test data for E2E tests.
 *
 * Run via: wp eval-file tests/e2e/seed-test-data.php
 *
 * @package AffiliateLink_Injector
 */

// Create test affiliate rules.
$test_rules = [
	[
		'id'                 => 'wpfusion-e2e',
		'label'              => 'WP Fusion',
		'domain'             => 'wpfusion.com',
		'format'             => 'path',
		'affiliate_path'     => 'ref/95',
		'query_params'       => [],
		'enabled'            => true,
		'exclude_paths'      => [ '/cart', '/checkout' ],
		'include_subdomains' => true,
	],
	[
		'id'                 => 'convertkit-e2e',
		'label'              => 'ConvertKit',
		'domain'             => 'convertkit.com',
		'format'             => 'query',
		'affiliate_path'     => '',
		'query_params'       => [ 'lmref' => 'abc123' ],
		'enabled'            => true,
		'exclude_paths'      => [],
		'include_subdomains' => true,
	],
	[
		'id'                 => 'disabled-e2e',
		'label'              => 'Disabled Rule',
		'domain'             => 'disabled-example.com',
		'format'             => 'path',
		'affiliate_path'     => 'ref/999',
		'query_params'       => [],
		'enabled'            => false,
		'exclude_paths'      => [],
		'include_subdomains' => false,
	],
];

// Save rules to WordPress option.
update_option( 'affiliate_link_rules', $test_rules );
echo "✓ Created affiliate rules\n";

// Test page content with various link scenarios.
$test_page_content = '
<!-- wp:heading -->
<h2>Affiliate Link E2E Test Page</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>This page tests affiliate link injection across various scenarios.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3>Path Format Links (WP Fusion)</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Basic link: <a href="https://wpfusion.com/">WP Fusion Homepage</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>With path: <a href="https://wpfusion.com/documentation/">WP Fusion Docs</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Subdomain: <a href="https://docs.wpfusion.com/getting-started/">Docs Subdomain</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Excluded path: <a href="https://wpfusion.com/cart/">WP Fusion Cart</a> (should NOT be modified)</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3>Query Format Links (ConvertKit)</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Basic link: <a href="https://convertkit.com/">ConvertKit Homepage</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>With existing query: <a href="https://convertkit.com/pricing?plan=creator">ConvertKit Pricing</a></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3>Links That Should NOT Be Modified</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>No matching rule: <a href="https://wordpress.org/">WordPress.org</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Disabled rule: <a href="https://disabled-example.com/page/">Disabled Example</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Exclusion class: <a href="https://wpfusion.com/special/" class="no-affiliate">No Affiliate Link</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Relative link: <a href="/about/">About Page</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Anchor link: <a href="#section">Jump to Section</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Already has affiliate: <a href="https://wpfusion.com/ref/95/">Pre-Affiliate Link</a></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3>Edge Cases</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>With fragment: <a href="https://wpfusion.com/docs/#install">Docs with Anchor</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>With query and fragment: <a href="https://convertkit.com/features?tab=email#automations">Features Tab</a></p>
<!-- /wp:paragraph -->
';

// Delete existing test page if it exists.
$existing_page = get_page_by_path( 'affiliate-link-test' );
if ( $existing_page ) {
	wp_delete_post( $existing_page->ID, true );
}

// Create test page.
$page_id = wp_insert_post(
	[
		'post_type'    => 'page',
		'post_title'   => 'Affiliate Link Test',
		'post_name'    => 'affiliate-link-test',
		'post_status'  => 'publish',
		'post_content' => $test_page_content,
	]
);
echo "✓ Created test page (ID: {$page_id})\n";

// Test post content.
$test_post_content = '
<!-- wp:paragraph -->
<p>This is a test blog post with affiliate links.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Check out <a href="https://wpfusion.com/">WP Fusion</a> for CRM integrations and <a href="https://convertkit.com/">ConvertKit</a> for email marketing.</p>
<!-- /wp:paragraph -->
';

// Delete existing test post if it exists.
$existing_posts = get_posts(
	[
		'post_type'   => 'post',
		'title'       => 'Test Post with Affiliate Links',
		'numberposts' => 1,
	]
);
if ( ! empty( $existing_posts ) ) {
	wp_delete_post( $existing_posts[0]->ID, true );
}

// Create test post.
$post_id = wp_insert_post(
	[
		'post_type'    => 'post',
		'post_title'   => 'Test Post with Affiliate Links',
		'post_status'  => 'publish',
		'post_content' => $test_post_content,
	]
);
echo "✓ Created test post (ID: {$post_id})\n";

echo "\n✓ Test data seeding complete!\n";
echo "Test page URL: " . get_permalink( $page_id ) . "\n";
echo "Test post URL: " . get_permalink( $post_id ) . "\n";
