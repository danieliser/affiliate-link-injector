/**
 * Seed test data for E2E tests.
 *
 * This script runs a PHP seeder file via WP-CLI to set up test content.
 * Exports a function as required by Playwright's globalSetup.
 */
const { execSync } = require( 'child_process' );

/**
 * Global setup function to seed test data.
 *
 * @return {Promise<void>}
 */
module.exports = async function globalSetup() {
	console.log( 'Seeding test data for E2E tests...\n' );

	try {
		// Run the PHP seeder file via wp-env.
		const result = execSync(
			'npx wp-env run cli wp eval-file /var/www/html/wp-content/plugins/affiliate-link-injector/tests/e2e/seed-test-data.php',
			{
				encoding: 'utf-8',
				stdio: [ 'pipe', 'pipe', 'pipe' ],
				cwd: process.cwd(),
			}
		);
		console.log( result );
	} catch ( error ) {
		console.error( 'Seeding error:', error.message );
		if ( error.stdout ) {
			console.log( 'stdout:', error.stdout );
		}
		if ( error.stderr ) {
			console.error( 'stderr:', error.stderr );
		}
		throw error;
	}
};
