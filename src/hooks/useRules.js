/**
 * Custom hook for managing affiliate link rules.
 */
import { useState, useEffect, useCallback, useRef } from '@wordpress/element';
import * as api from '../api';

/**
 * Default pagination settings.
 */
const DEFAULT_PAGINATION = {
	page: 1,
	perPage: 10,
	total: 0,
	totalPages: 0,
};

/**
 * Debounce delay for search in ms.
 */
const SEARCH_DEBOUNCE_MS = 300;

/**
 * Hook for CRUD operations on rules.
 *
 * @return {Object} Rules state and operations.
 */
export function useRules() {
	const [ rules, setRules ] = useState( [] );
	const [ isLoading, setIsLoading ] = useState( true );
	const [ error, setError ] = useState( null );
	const [ isSaving, setIsSaving ] = useState( false );

	// Pagination state.
	const [ pagination, setPagination ] = useState( DEFAULT_PAGINATION );

	// Filter state.
	const [ search, setSearch ] = useState( '' );
	const [ enabledFilter, setEnabledFilter ] = useState( null );
	const [ tagFilter, setTagFilter ] = useState( null );
	const [ availableTags, setAvailableTags ] = useState( [] );

	// Selection state.
	const [ selectedIds, setSelectedIds ] = useState( [] );
	const [ isBulkLoading, setIsBulkLoading ] = useState( false );

	// Track if this is initial load vs search/filter refresh.
	const isInitialLoadRef = useRef( true );

	// Debounce timer ref.
	const searchTimerRef = useRef( null );

	/**
	 * Load rules with current pagination and filters.
	 *
	 * @param {Object} overrides Optional parameter overrides.
	 */
	const loadRules = useCallback( async ( overrides = {} ) => {
		// Only show loading spinner on initial load, not during search/filter.
		if ( isInitialLoadRef.current ) {
			setIsLoading( true );
		}
		setError( null );

		const params = {
			page: overrides.page ?? pagination.page,
			per_page: overrides.perPage ?? pagination.perPage,
			search: overrides.search ?? search,
			enabled: overrides.enabled !== undefined ? overrides.enabled : enabledFilter,
			tag: overrides.tag !== undefined ? overrides.tag : tagFilter,
		};

		// Remove null/undefined/empty values.
		if ( ! params.search ) {
			delete params.search;
		}
		if ( params.enabled === null ) {
			delete params.enabled;
		}
		if ( ! params.tag ) {
			delete params.tag;
		}

		try {
			const data = await api.fetchRules( params );
			setRules( data.rules );
			setPagination( ( prev ) => ( {
				...prev,
				page: params.page,
				perPage: params.per_page,
				total: data.total,
				totalPages: data.totalPages,
			} ) );
		} catch ( err ) {
			setError( err.message || 'Failed to load rules' );
		} finally {
			setIsLoading( false );
			isInitialLoadRef.current = false;
		}
	}, [ pagination.page, pagination.perPage, search, enabledFilter, tagFilter ] );

	/**
	 * Change current page.
	 *
	 * @param {number} newPage New page number.
	 */
	const setPage = useCallback( ( newPage ) => {
		loadRules( { page: newPage } );
	}, [ loadRules ] );

	/**
	 * Change items per page.
	 *
	 * @param {number} newPerPage New per-page value.
	 */
	const setPerPage = useCallback( ( newPerPage ) => {
		loadRules( { perPage: newPerPage, page: 1 } );
	}, [ loadRules ] );

	/**
	 * Update search query with debounce.
	 *
	 * @param {string} query New search query.
	 */
	const updateSearch = useCallback( ( query ) => {
		setSearch( query );

		// Clear existing timer.
		if ( searchTimerRef.current ) {
			clearTimeout( searchTimerRef.current );
		}

		// Debounce the API call.
		searchTimerRef.current = setTimeout( () => {
			loadRules( { search: query, page: 1 } );
		}, SEARCH_DEBOUNCE_MS );
	}, [ loadRules ] );

	/**
	 * Update enabled filter.
	 *
	 * @param {boolean|null} enabled Filter value.
	 */
	const updateEnabledFilter = useCallback( ( enabled ) => {
		setEnabledFilter( enabled );
		loadRules( { enabled, page: 1 } );
	}, [ loadRules ] );

	/**
	 * Update tag filter.
	 *
	 * @param {string|null} tag Filter value.
	 */
	const updateTagFilter = useCallback( ( tag ) => {
		setTagFilter( tag );
		loadRules( { tag, page: 1 } );
	}, [ loadRules ] );

	/**
	 * Load available tags from all rules.
	 */
	const loadTags = useCallback( async () => {
		try {
			const tags = await api.fetchTags();
			setAvailableTags( tags );
		} catch ( err ) {
			// Silently fail - tags are not critical.
			setAvailableTags( [] );
		}
	}, [] );

	/**
	 * Bulk enable selected rules.
	 *
	 * @return {Promise<boolean>} True if successful.
	 */
	const bulkEnable = useCallback( async () => {
		if ( selectedIds.length === 0 ) {
			return false;
		}

		setIsBulkLoading( true );
		setError( null );

		try {
			await api.bulkToggleRules( selectedIds, true );
			setSelectedIds( [] );
			await loadRules();
			await loadTags();
			return true;
		} catch ( err ) {
			setError( err.message || 'Failed to enable rules' );
			return false;
		} finally {
			setIsBulkLoading( false );
		}
	}, [ selectedIds, loadRules, loadTags ] );

	/**
	 * Bulk disable selected rules.
	 *
	 * @return {Promise<boolean>} True if successful.
	 */
	const bulkDisable = useCallback( async () => {
		if ( selectedIds.length === 0 ) {
			return false;
		}

		setIsBulkLoading( true );
		setError( null );

		try {
			await api.bulkToggleRules( selectedIds, false );
			setSelectedIds( [] );
			await loadRules();
			await loadTags();
			return true;
		} catch ( err ) {
			setError( err.message || 'Failed to disable rules' );
			return false;
		} finally {
			setIsBulkLoading( false );
		}
	}, [ selectedIds, loadRules, loadTags ] );

	/**
	 * Bulk delete selected rules.
	 *
	 * @return {Promise<boolean>} True if successful.
	 */
	const bulkDelete = useCallback( async () => {
		if ( selectedIds.length === 0 ) {
			return false;
		}

		setIsBulkLoading( true );
		setError( null );

		try {
			await api.bulkDeleteRules( selectedIds );
			setSelectedIds( [] );
			await loadRules();
			await loadTags();
			return true;
		} catch ( err ) {
			setError( err.message || 'Failed to delete rules' );
			return false;
		} finally {
			setIsBulkLoading( false );
		}
	}, [ selectedIds, loadRules, loadTags ] );

	/**
	 * Save a rule (create or update).
	 *
	 * @param {Object} ruleData Rule data to save.
	 * @return {Promise<Object|null>} Saved rule or null on error.
	 */
	const saveRule = useCallback( async ( ruleData ) => {
		setIsSaving( true );
		setError( null );

		try {
			let savedRule;

			if ( ruleData.id ) {
				// Update existing rule.
				savedRule = await api.updateRule( ruleData.id, ruleData );
				setRules( ( prev ) =>
					prev.map( ( r ) => ( r.id === savedRule.id ? savedRule : r ) )
				);
			} else {
				// Create new rule.
				savedRule = await api.createRule( ruleData );
				setRules( ( prev ) => [ ...prev, savedRule ] );
			}

			return savedRule;
		} catch ( err ) {
			setError( err.message || 'Failed to save rule' );
			return null;
		} finally {
			setIsSaving( false );
		}
	}, [] );

	/**
	 * Delete a rule.
	 *
	 * @param {string} id Rule ID to delete.
	 * @return {Promise<boolean>} True if deleted successfully.
	 */
	const removeRule = useCallback( async ( id ) => {
		setError( null );

		try {
			await api.deleteRule( id );
			setRules( ( prev ) => prev.filter( ( r ) => r.id !== id ) );
			return true;
		} catch ( err ) {
			setError( err.message || 'Failed to delete rule' );
			return false;
		}
	}, [] );

	/**
	 * Toggle rule enabled status.
	 *
	 * @param {string}  id      Rule ID.
	 * @param {boolean} enabled New enabled status.
	 * @return {Promise<boolean>} True if toggled successfully.
	 */
	const toggleRuleEnabled = useCallback( async ( id, enabled ) => {
		setError( null );

		try {
			const updatedRule = await api.toggleRule( id, enabled );
			setRules( ( prev ) =>
				prev.map( ( r ) => ( r.id === updatedRule.id ? updatedRule : r ) )
			);
			return true;
		} catch ( err ) {
			setError( err.message || 'Failed to toggle rule' );
			return false;
		}
	}, [] );

	/**
	 * Import rules from JSON data.
	 *
	 * @param {Array}   rulesData Array of rule objects.
	 * @param {boolean} merge     Whether to merge with existing.
	 * @return {Promise<number|null>} Number imported or null on error.
	 */
	const importRulesData = useCallback( async ( rulesData, merge = true ) => {
		setIsSaving( true );
		setError( null );

		try {
			const result = await api.importRules( rulesData, merge );
			setRules( result.rules );
			return result.imported;
		} catch ( err ) {
			setError( err.message || 'Failed to import rules' );
			return null;
		} finally {
			setIsSaving( false );
		}
	}, [] );

	/**
	 * Export rules as JSON data.
	 *
	 * @return {Promise<Object|null>} Export data or null on error.
	 */
	const exportRulesData = useCallback( async () => {
		setError( null );

		try {
			return await api.exportRules();
		} catch ( err ) {
			setError( err.message || 'Failed to export rules' );
			return null;
		}
	}, [] );

	// Load rules and tags on mount.
	useEffect( () => {
		loadRules();
		loadTags();
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [] );

	// Cleanup debounce timer on unmount.
	useEffect( () => {
		return () => {
			if ( searchTimerRef.current ) {
				clearTimeout( searchTimerRef.current );
			}
		};
	}, [] );

	return {
		// Data.
		rules,
		isLoading,
		isSaving,
		error,

		// Pagination.
		pagination,
		setPage,
		setPerPage,

		// Filters.
		search,
		updateSearch,
		enabledFilter,
		updateEnabledFilter,
		tagFilter,
		updateTagFilter,
		availableTags,

		// Selection and bulk actions.
		selectedIds,
		setSelectedIds,
		isBulkLoading,
		bulkEnable,
		bulkDisable,
		bulkDelete,

		// CRUD operations.
		saveRule,
		removeRule,
		toggleRuleEnabled,
		importRulesData,
		exportRulesData,
		reloadRules: loadRules,
		reloadTags: loadTags,
	};
}
