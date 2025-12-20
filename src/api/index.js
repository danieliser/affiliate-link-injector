/**
 * API client for affiliate link rules.
 *
 * Uses @wordpress/api-fetch for authenticated REST API requests.
 */
import apiFetch from '@wordpress/api-fetch';

// Configure the API fetch to use the REST nonce.
apiFetch.use( apiFetch.createNonceMiddleware( window.affiliateLinkAdmin?.nonce ) );

/**
 * Base path for the REST API.
 */
const BASE_PATH = '/affiliate-link-injector/v1';

/**
 * Fetch rules with optional pagination and filters.
 *
 * @param {Object} params             Query parameters.
 * @param {number} params.page        Page number (default: 1).
 * @param {number} params.per_page    Items per page (default: 10).
 * @param {string} params.search      Search query.
 * @param {boolean} params.enabled    Filter by enabled status.
 * @return {Promise<Object>} Object with rules array and pagination info.
 */
export async function fetchRules( params = {} ) {
	const queryParams = new URLSearchParams();

	if ( params.page ) {
		queryParams.set( 'page', params.page.toString() );
	}
	if ( params.per_page ) {
		queryParams.set( 'per_page', params.per_page.toString() );
	}
	if ( params.search ) {
		queryParams.set( 'search', params.search );
	}
	if ( typeof params.enabled === 'boolean' ) {
		queryParams.set( 'enabled', params.enabled.toString() );
	}
	if ( params.tag ) {
		queryParams.set( 'tag', params.tag );
	}

	const queryString = queryParams.toString();
	const path = queryString
		? `${ BASE_PATH }/rules?${ queryString }`
		: `${ BASE_PATH }/rules`;

	const response = await apiFetch( {
		path,
		parse: false, // Get full response for headers.
	} );

	const rules = await response.json();
	const total = parseInt( response.headers.get( 'X-WP-Total' ) || '0', 10 );
	const totalPages = parseInt( response.headers.get( 'X-WP-TotalPages' ) || '1', 10 );

	return {
		rules,
		total,
		totalPages,
	};
}

/**
 * Fetch a single rule by ID.
 *
 * @param {string} id Rule ID.
 * @return {Promise<Object>} Rule object.
 */
export async function fetchRule( id ) {
	return apiFetch( { path: `${ BASE_PATH }/rules/${ id }` } );
}

/**
 * Create a new rule.
 *
 * @param {Object} ruleData Rule data.
 * @return {Promise<Object>} Created rule object.
 */
export async function createRule( ruleData ) {
	return apiFetch( {
		path: `${ BASE_PATH }/rules`,
		method: 'POST',
		data: ruleData,
	} );
}

/**
 * Update an existing rule.
 *
 * @param {string} id       Rule ID.
 * @param {Object} ruleData Rule data to update.
 * @return {Promise<Object>} Updated rule object.
 */
export async function updateRule( id, ruleData ) {
	return apiFetch( {
		path: `${ BASE_PATH }/rules/${ id }`,
		method: 'PUT',
		data: ruleData,
	} );
}

/**
 * Delete a rule.
 *
 * @param {string} id Rule ID.
 * @return {Promise<Object>} Deletion confirmation.
 */
export async function deleteRule( id ) {
	return apiFetch( {
		path: `${ BASE_PATH }/rules/${ id }`,
		method: 'DELETE',
	} );
}

/**
 * Toggle rule enabled status.
 *
 * @param {string}  id      Rule ID.
 * @param {boolean} enabled New enabled status.
 * @return {Promise<Object>} Updated rule object.
 */
export async function toggleRule( id, enabled ) {
	return apiFetch( {
		path: `${ BASE_PATH }/rules/${ id }/toggle`,
		method: 'POST',
		data: { enabled },
	} );
}

/**
 * Import rules.
 *
 * @param {Array}   rules Array of rule objects.
 * @param {boolean} merge Whether to merge with existing rules.
 * @return {Promise<Object>} Import result with count and updated rules.
 */
export async function importRules( rules, merge = true ) {
	return apiFetch( {
		path: `${ BASE_PATH }/rules/import`,
		method: 'POST',
		data: { rules, merge },
	} );
}

/**
 * Export rules.
 *
 * @return {Promise<Object>} Export data with version and rules.
 */
export async function exportRules() {
	return apiFetch( { path: `${ BASE_PATH }/rules/export` } );
}

/**
 * Bulk delete rules.
 *
 * @param {Array<string>} ids Array of rule IDs to delete.
 * @return {Promise<Object>} Deletion result with count.
 */
export async function bulkDeleteRules( ids ) {
	return apiFetch( {
		path: `${ BASE_PATH }/rules/bulk/delete`,
		method: 'POST',
		data: { ids },
	} );
}

/**
 * Bulk toggle rules enabled status.
 *
 * @param {Array<string>} ids     Array of rule IDs to toggle.
 * @param {boolean}       enabled New enabled status.
 * @return {Promise<Object>} Toggle result with count.
 */
export async function bulkToggleRules( ids, enabled ) {
	return apiFetch( {
		path: `${ BASE_PATH }/rules/bulk/toggle`,
		method: 'POST',
		data: { ids, enabled },
	} );
}

/**
 * Fetch all unique tags from rules.
 *
 * @return {Promise<Array<string>>} Array of unique tags.
 */
export async function fetchTags() {
	return apiFetch( { path: `${ BASE_PATH }/rules/tags` } );
}

/**
 * Fetch settings.
 *
 * @return {Promise<Object>} Settings object.
 */
export async function fetchSettings() {
	return apiFetch( { path: `${ BASE_PATH }/settings` } );
}

/**
 * Update settings.
 *
 * @param {Object} settings Settings to update.
 * @return {Promise<Object>} Updated settings object.
 */
export async function updateSettings( settings ) {
	return apiFetch( {
		path: `${ BASE_PATH }/settings`,
		method: 'PUT',
		data: settings,
	} );
}
