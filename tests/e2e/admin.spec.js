// @ts-check
const { test, expect } = require( '@playwright/test' );

/**
 * Admin E2E tests for Affiliate Link Injector.
 *
 * These tests verify the React-based admin settings page functionality.
 */

// Run admin tests serially to avoid login race conditions.
test.describe.configure( { mode: 'serial' } );

test.describe( 'Admin Settings Page', () => {
	test.beforeEach( async ( { page } ) => {
		// Log in to WordPress admin.
		await page.goto( '/wp-login.php' );
		await page.waitForLoadState( 'networkidle' );

		// Clear any pre-filled values and fill credentials.
		const usernameField = page.locator( '#user_login' );
		const passwordField = page.locator( '#user_pass' );

		await usernameField.fill( '' );
		await usernameField.fill( 'admin' );
		await passwordField.fill( '' );
		await passwordField.fill( 'password' );

		// Click login and wait for navigation.
		await page.locator( '#wp-submit' ).click();
		await page.waitForLoadState( 'networkidle' );

		// Verify we're logged in.
		await page.waitForSelector( '#wpadminbar', { timeout: 20000 } );
	} );

	test( 'should access settings page via menu', async ( { page } ) => {
		await page.goto( '/wp-admin/options-general.php?page=affiliate-link-injector' );

		// Wait for React app to load.
		await page.waitForSelector( '#ali-app-root .ali-app', { timeout: 10000 } );

		// Verify app header brand is visible.
		await expect( page.locator( '.ali-app-header__brand' ) ).toContainText( 'Affiliate Link' );
	} );

	test( 'should display existing rules', async ( { page } ) => {
		await page.goto( '/wp-admin/options-general.php?page=affiliate-link-injector' );

		// Wait for React app and rules to load.
		await page.waitForSelector( '.ali-data-table', { timeout: 10000 } );

		// Check that seeded rules are displayed.
		await expect( page.locator( 'text="WP Fusion"' ).first() ).toBeVisible( { timeout: 10000 } );
		await expect( page.locator( 'text="ConvertKit"' ).first() ).toBeVisible();
	} );

	test( 'should open add rule modal', async ( { page } ) => {
		await page.goto( '/wp-admin/options-general.php?page=affiliate-link-injector' );
		await page.waitForSelector( '.ali-rules-section', { timeout: 10000 } );

		// Click add new rule button.
		await page.click( 'button:has-text("Add New Rule")' );

		// Wait for modal to be visible (using WordPress Modal component).
		await expect( page.locator( '.components-modal__frame' ) ).toBeVisible( { timeout: 5000 } );
		await expect( page.locator( '.components-modal__header-heading' ) ).toContainText( 'Add New Rule' );
	} );

	test( 'should toggle rule enabled state', async ( { page } ) => {
		await page.goto( '/wp-admin/options-general.php?page=affiliate-link-injector' );
		await page.waitForSelector( '.ali-data-table', { timeout: 10000 } );

		// Find toggle for a rule (using WordPress ToggleControl).
		const toggle = page.locator( '.ali-data-table tbody tr .components-form-toggle__input' ).first();

		if ( ( await toggle.count() ) > 0 ) {
			const initialState = await toggle.isChecked();
			await toggle.click();

			// Wait for API request to complete.
			await page.waitForTimeout( 1000 );

			// Verify state changed.
			const newState = await toggle.isChecked();
			expect( newState ).not.toBe( initialState );
		}
	} );

	test( 'should delete a rule', async ( { page } ) => {
		await page.goto( '/wp-admin/options-general.php?page=affiliate-link-injector' );
		await page.waitForSelector( '.ali-data-table', { timeout: 10000 } );

		// Count initial rules.
		const initialRuleCount = await page.locator( '.ali-data-table tbody tr' ).count();

		if ( initialRuleCount > 0 ) {
			// Find and click delete button for a rule.
			await page.locator( '.ali-data-table tbody tr .ali-row-actions button:has-text("Delete")' ).first().click();

			// Wait for delete confirmation modal and click confirm.
			await page.waitForSelector( '.ali-delete-modal', { timeout: 5000 } );
			await page.locator( '.ali-delete-modal button:has-text("Delete")' ).click();

			// Wait for API and verify rule count decreased.
			await page.waitForTimeout( 1000 );
			const newRuleCount = await page.locator( '.ali-data-table tbody tr' ).count();
			expect( newRuleCount ).toBeLessThan( initialRuleCount );
		}
	} );

	test( 'should create a new rule', async ( { page } ) => {
		await page.goto( '/wp-admin/options-general.php?page=affiliate-link-injector' );
		await page.waitForSelector( '.ali-rules-section', { timeout: 10000 } );

		// Count initial rules.
		const initialRuleCount = await page.locator( '.ali-data-table tbody tr' ).count();

		// Open add rule modal.
		await page.click( 'button:has-text("Add New Rule")' );
		await page.waitForSelector( '.components-modal__frame', { timeout: 5000 } );

		// Fill in rule form.
		await page.fill( 'input[placeholder="My Affiliate Program"]', 'Test Rule' );
		await page.fill( 'input[placeholder="example.com"]', 'testrule.com' );
		await page.fill( 'input[placeholder="ref/123"]', 'aff/test123' );

		// Save the rule.
		await page.click( '.components-modal__frame button:has-text("Save")' );

		// Wait for modal to close and rule to appear.
		await page.waitForSelector( '.components-modal__frame', { state: 'hidden', timeout: 5000 } );
		await page.waitForTimeout( 500 );

		// Verify rule was added.
		const newRuleCount = await page.locator( '.ali-data-table tbody tr' ).count();
		expect( newRuleCount ).toBeGreaterThan( initialRuleCount );
		await expect( page.locator( 'text="Test Rule"' ) ).toBeVisible();
	} );
} );

test.describe( 'Admin Global Settings', () => {
	test.beforeEach( async ( { page } ) => {
		// Log in to WordPress admin.
		await page.goto( '/wp-login.php' );
		await page.waitForLoadState( 'networkidle' );

		const usernameField = page.locator( '#user_login' );
		const passwordField = page.locator( '#user_pass' );

		await usernameField.fill( '' );
		await usernameField.fill( 'admin' );
		await passwordField.fill( '' );
		await passwordField.fill( 'password' );

		await page.locator( '#wp-submit' ).click();
		await page.waitForLoadState( 'networkidle' );
		await page.waitForSelector( '#wpadminbar', { timeout: 20000 } );
	} );

	test( 'should have export button', async ( { page } ) => {
		await page.goto( '/wp-admin/options-general.php?page=affiliate-link-injector' );
		await page.waitForSelector( '.ali-rules-section', { timeout: 10000 } );

		const exportButton = page.locator( '.ali-page-header__actions button:has-text("Export")' );
		await expect( exportButton ).toBeVisible( { timeout: 10000 } );
	} );

	test( 'should have import button', async ( { page } ) => {
		await page.goto( '/wp-admin/options-general.php?page=affiliate-link-injector' );
		await page.waitForSelector( '.ali-rules-section', { timeout: 10000 } );

		const importButton = page.locator( '.ali-page-header__actions button:has-text("Import")' );
		await expect( importButton ).toBeVisible( { timeout: 10000 } );
	} );

	test( 'should display settings section', async ( { page } ) => {
		await page.goto( '/wp-admin/options-general.php?page=affiliate-link-injector' );
		await page.waitForSelector( '.ali-app', { timeout: 10000 } );

		// Click the Settings tab.
		await page.click( '.ali-tab-button:has-text("Settings")' );
		await page.waitForSelector( '.ali-settings-section', { timeout: 10000 } );

		// Verify settings toggles exist.
		await expect( page.locator( 'text="Enable Output Buffer"' ).first() ).toBeVisible();
		await expect( page.locator( 'text="Debug Mode"' ).first() ).toBeVisible();
		await expect( page.locator( 'button:has-text("Save Settings")' ) ).toBeVisible();
	} );

	test( 'should save settings', async ( { page } ) => {
		await page.goto( '/wp-admin/options-general.php?page=affiliate-link-injector' );
		await page.waitForSelector( '.ali-app', { timeout: 10000 } );

		// Click the Settings tab.
		await page.click( '.ali-tab-button:has-text("Settings")' );
		await page.waitForSelector( '.ali-settings-section', { timeout: 10000 } );

		// Click save settings button.
		await page.click( 'button:has-text("Save Settings")' );

		// Verify success notification appears.
		await expect( page.locator( '.components-notice.is-success' ) ).toBeVisible( { timeout: 5000 } );
	} );
} );
