/**
 * Jest test setup file.
 *
 * Runs before each test file to configure global test environment.
 */
import '@testing-library/jest-dom';

// Mock window.affiliateLinkAdmin global
global.affiliateLinkAdmin = {
	i18n: {
		// Common strings
		label: 'Label',
		domain: 'Domain',
		format: 'Format',
		path: 'Path',
		query: 'Query',
		includeSubdomains: 'Include Subdomains',
		enabled: 'Enabled',
		excludePaths: 'Exclude Paths',
		tags: 'Tags',
		tagsHelp: 'Add tags to organize and filter rules',
		// Modal strings
		addNewRule: 'Add New Rule',
		editRule: 'Edit Rule',
		cancel: 'Cancel',
		save: 'Save',
		saving: 'Saving...',
		saved: 'Saved!',
		error: 'An error occurred. Please try again.',
	},
	apiRoot: 'http://example.com/wp-json/',
	nonce: 'test-nonce',
};

// Mock window.wp if needed by components
global.wp = {
	apiFetch: jest.fn(),
};

// Suppress console errors during tests (optional)
// global.console.error = jest.fn();
