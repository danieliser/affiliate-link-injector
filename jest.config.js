/**
 * Jest configuration for Affiliate Link Injector.
 *
 * Extends @wordpress/scripts default config with custom setup.
 */
const defaultConfig = require( '@wordpress/scripts/config/jest-unit.config.js' );

module.exports = {
	...defaultConfig,
	// Setup files to run before tests
	setupFilesAfterEnv: [
		'@wordpress/jest-preset-default/scripts/setup-test-framework.js',
		'<rootDir>/tests/js/setup.js',
	],
	// Test match patterns
	testMatch: [
		'<rootDir>/tests/js/**/*.test.[jt]s?(x)',
		'<rootDir>/src/**/__tests__/**/*.[jt]s?(x)',
	],
	// Module name mapper for styles and assets
	moduleNameMapper: {
		'\\.(scss|css)$': '<rootDir>/tests/js/__mocks__/styleMock.js',
	},
	// Collect coverage from src directory
	collectCoverageFrom: [
		'src/**/*.{js,jsx}',
		'!src/index.js',
		'!src/**/__tests__/**',
	],
	// Coverage thresholds (optional, can be adjusted)
	coverageThreshold: {
		global: {
			branches: 50,
			functions: 50,
			lines: 50,
			statements: 50,
		},
	},
	// Test environment
	testEnvironment: 'jsdom',
};
