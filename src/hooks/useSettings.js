/**
 * Custom hook for managing plugin settings.
 */
import { useState, useEffect, useCallback } from '@wordpress/element';
import * as api from '../api';

/**
 * Hook for settings operations.
 *
 * @return {Object} Settings state and operations.
 */
export function useSettings() {
	const [ settings, setSettings ] = useState( {
		output_buffer_enabled: false,
		debug_mode: false,
	} );
	const [ isLoading, setIsLoading ] = useState( true );
	const [ isSaving, setIsSaving ] = useState( false );
	const [ error, setError ] = useState( null );

	/**
	 * Load settings.
	 */
	const loadSettings = useCallback( async () => {
		setIsLoading( true );
		setError( null );

		try {
			const data = await api.fetchSettings();
			setSettings( data );
		} catch ( err ) {
			setError( err.message || 'Failed to load settings' );
		} finally {
			setIsLoading( false );
		}
	}, [] );

	/**
	 * Update settings.
	 *
	 * @param {Object} newSettings Settings to update.
	 * @return {Promise<boolean>} True if saved successfully.
	 */
	const saveSettings = useCallback( async ( newSettings ) => {
		setIsSaving( true );
		setError( null );

		try {
			const updated = await api.updateSettings( newSettings );
			setSettings( updated );
			return true;
		} catch ( err ) {
			setError( err.message || 'Failed to save settings' );
			return false;
		} finally {
			setIsSaving( false );
		}
	}, [] );

	/**
	 * Update a single setting locally (before saving).
	 *
	 * @param {string} key   Setting key.
	 * @param {*}      value Setting value.
	 */
	const updateSetting = useCallback( ( key, value ) => {
		setSettings( ( prev ) => ( { ...prev, [ key ]: value } ) );
	}, [] );

	// Load settings on mount.
	useEffect( () => {
		loadSettings();
	}, [ loadSettings ] );

	return {
		settings,
		isLoading,
		isSaving,
		error,
		saveSettings,
		updateSetting,
		reloadSettings: loadSettings,
	};
}
