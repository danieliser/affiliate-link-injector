// @ts-check
const { defineConfig, devices } = require( '@playwright/test' );

/**
 * Playwright configuration for Affiliate Link Injector E2E tests.
 *
 * @see https://playwright.dev/docs/test-configuration
 */
module.exports = defineConfig( {
	testDir: './tests/e2e',
	fullyParallel: true,
	forbidOnly: !! process.env.CI,
	retries: process.env.CI ? 2 : 0,
	workers: process.env.CI ? 1 : undefined,
	reporter: 'html',
	timeout: 30000,

	/* Global setup to seed test data before all tests */
	globalSetup: './tests/e2e/seed-test-data.js',

	use: {
		baseURL: 'http://localhost:8890',
		trace: 'on-first-retry',
		screenshot: 'only-on-failure',
	},

	projects: [
		{
			name: 'chromium',
			use: { ...devices[ 'Desktop Chrome' ] },
		},
	],

	/* Run wp-env before starting the tests */
	webServer: {
		command: 'npm run env:start',
		url: 'http://localhost:8890',
		reuseExistingServer: ! process.env.CI,
		timeout: 120000,
	},
} );
