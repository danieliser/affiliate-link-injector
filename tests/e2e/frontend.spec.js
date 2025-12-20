// @ts-check
const { test, expect } = require( '@playwright/test' );

/**
 * Frontend E2E tests for Affiliate Link Injector.
 *
 * These tests verify that affiliate links are correctly modified
 * in the frontend HTML output.
 */

test.describe( 'Frontend Link Modification', () => {
	test.beforeEach( async ( { page } ) => {
		// Navigate to the test page using pretty permalink.
		await page.goto( '/affiliate-link-test/' );
		// Wait for content to load.
		await page.waitForSelector( 'h2:has-text("Affiliate Link")', { timeout: 10000 } );
	} );

	test.describe( 'Path Format (WP Fusion)', () => {
		test( 'should append affiliate path to basic link', async ( { page } ) => {
			const link = page.locator( 'a[href*="wpfusion.com"]:has-text("WP Fusion Homepage")' );
			await expect( link ).toHaveAttribute( 'href', /wpfusion\.com\/ref\/95\/?$/ );
		} );

		test( 'should append affiliate path after existing path', async ( { page } ) => {
			const link = page.locator( 'a:has-text("WP Fusion Docs")' );
			await expect( link ).toHaveAttribute( 'href', /wpfusion\.com\/documentation\/ref\/95\/?$/ );
		} );

		test( 'should handle subdomain links', async ( { page } ) => {
			const link = page.locator( 'a:has-text("Docs Subdomain")' );
			await expect( link ).toHaveAttribute( 'href', /docs\.wpfusion\.com\/getting-started\/ref\/95\/?$/ );
		} );

		test( 'should NOT modify excluded paths', async ( { page } ) => {
			const link = page.locator( 'a:has-text("WP Fusion Cart")' );
			await expect( link ).toHaveAttribute( 'href', 'https://wpfusion.com/cart/' );
		} );

		test( 'should preserve fragment in URL', async ( { page } ) => {
			const link = page.locator( 'a:has-text("Docs with Anchor")' );
			const href = await link.getAttribute( 'href' );
			expect( href ).toContain( 'ref/95' );
			expect( href ).toContain( '#install' );
		} );
	} );

	test.describe( 'Query Format (ConvertKit)', () => {
		test( 'should append query parameter to basic link', async ( { page } ) => {
			const link = page.locator( 'a[href*="convertkit.com"]:has-text("ConvertKit Homepage")' );
			await expect( link ).toHaveAttribute( 'href', /convertkit\.com\/?\?lmref=abc123$/ );
		} );

		test( 'should append to existing query string', async ( { page } ) => {
			const link = page.locator( 'a:has-text("ConvertKit Pricing")' );
			const href = await link.getAttribute( 'href' );
			expect( href ).toContain( 'plan=creator' );
			expect( href ).toContain( 'lmref=abc123' );
		} );

		test( 'should preserve fragment with query params', async ( { page } ) => {
			const link = page.locator( 'a:has-text("Features Tab")' );
			const href = await link.getAttribute( 'href' );
			expect( href ).toContain( 'lmref=abc123' );
			expect( href ).toContain( '#automations' );
		} );
	} );

	test.describe( 'Links That Should NOT Be Modified', () => {
		test( 'should NOT modify links without matching rules', async ( { page } ) => {
			const link = page.locator( 'a:has-text("WordPress.org")' );
			await expect( link ).toHaveAttribute( 'href', 'https://wordpress.org/' );
		} );

		test( 'should NOT modify links for disabled rules', async ( { page } ) => {
			const link = page.locator( 'a:has-text("Disabled Example")' );
			await expect( link ).toHaveAttribute( 'href', 'https://disabled-example.com/page/' );
		} );

		test( 'should NOT modify links with exclusion class', async ( { page } ) => {
			const link = page.locator( 'a.no-affiliate' );
			await expect( link ).toHaveAttribute( 'href', 'https://wpfusion.com/special/' );
		} );

		test( 'should NOT modify relative links', async ( { page } ) => {
			const link = page.locator( 'a:has-text("About Page")' );
			await expect( link ).toHaveAttribute( 'href', '/about/' );
		} );

		test( 'should NOT modify anchor links', async ( { page } ) => {
			const link = page.locator( 'a:has-text("Jump to Section")' );
			await expect( link ).toHaveAttribute( 'href', '#section' );
		} );

		test( 'should NOT double-append affiliate data', async ( { page } ) => {
			const link = page.locator( 'a:has-text("Pre-Affiliate Link")' );
			const href = await link.getAttribute( 'href' );
			// Should only have one instance of ref/95.
			const matches = href.match( /ref\/95/g );
			expect( matches ).toHaveLength( 1 );
		} );
	} );
} );

test.describe( 'Blog Post Link Modification', () => {
	test( 'should modify links in blog post content', async ( { page } ) => {
		// Navigate to test post using pretty permalink.
		await page.goto( '/test-post-with-affiliate-links/' );
		await page.waitForSelector( '.entry-content, .post-content, article', { timeout: 10000 } );

		const wpfusionLink = page.locator( 'a[href*="wpfusion.com"]' ).first();
		await expect( wpfusionLink ).toHaveAttribute( 'href', /ref\/95/ );

		const convertkitLink = page.locator( 'a[href*="convertkit.com"]' ).first();
		await expect( convertkitLink ).toHaveAttribute( 'href', /lmref=abc123/ );
	} );
} );
