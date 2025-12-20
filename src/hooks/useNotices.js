/**
 * Custom hook for managing notices/notifications.
 */
import { useState, useCallback, useRef } from '@wordpress/element';

/**
 * Maximum number of notices to display at once.
 */
const MAX_NOTICES = 3;

/**
 * Time window in ms for deduplication.
 */
const DEDUPE_WINDOW_MS = 2000;

/**
 * Hook for displaying temporary notifications.
 *
 * @return {Object} Notices state and operations.
 */
export function useNotices() {
	const [ notices, setNotices ] = useState( [] );
	const recentMessagesRef = useRef( new Map() );

	/**
	 * Check if a message was recently shown (deduplication).
	 *
	 * @param {string} message Message to check.
	 * @return {boolean} True if duplicate.
	 */
	const isDuplicate = useCallback( ( message ) => {
		const now = Date.now();
		const lastShown = recentMessagesRef.current.get( message );

		if ( lastShown && now - lastShown < DEDUPE_WINDOW_MS ) {
			return true;
		}

		recentMessagesRef.current.set( message, now );

		// Clean old entries from the map.
		for ( const [ msg, timestamp ] of recentMessagesRef.current.entries() ) {
			if ( now - timestamp > DEDUPE_WINDOW_MS ) {
				recentMessagesRef.current.delete( msg );
			}
		}

		return false;
	}, [] );

	/**
	 * Add a notice.
	 *
	 * @param {string} message Notice message.
	 * @param {string} type    Notice type: 'success', 'error', 'warning', 'info'.
	 * @param {number} timeout Auto-dismiss timeout in ms (0 = no auto-dismiss).
	 */
	const addNotice = useCallback( ( message, type = 'info', timeout = 5000 ) => {
		// Skip duplicate messages within time window.
		if ( isDuplicate( message ) ) {
			return null;
		}

		const id = Date.now().toString();

		setNotices( ( prev ) => {
			const newNotices = [ ...prev, { id, message, type, timestamp: Date.now() } ];
			// Keep only the last MAX_NOTICES.
			return newNotices.slice( -MAX_NOTICES );
		} );

		if ( timeout > 0 ) {
			setTimeout( () => {
				removeNotice( id );
			}, timeout );
		}

		return id;
	}, [ isDuplicate ] );

	/**
	 * Remove a notice by ID.
	 *
	 * @param {string} id Notice ID to remove.
	 */
	const removeNotice = useCallback( ( id ) => {
		setNotices( ( prev ) => prev.filter( ( n ) => n.id !== id ) );
	}, [] );

	/**
	 * Add a success notice.
	 *
	 * @param {string} message Notice message.
	 */
	const success = useCallback( ( message ) => {
		return addNotice( message, 'success' );
	}, [ addNotice ] );

	/**
	 * Add an error notice.
	 *
	 * @param {string} message Notice message.
	 */
	const error = useCallback( ( message ) => {
		return addNotice( message, 'error', 10000 );
	}, [ addNotice ] );

	/**
	 * Add a warning notice.
	 *
	 * @param {string} message Notice message.
	 */
	const warning = useCallback( ( message ) => {
		return addNotice( message, 'warning', 7000 );
	}, [ addNotice ] );

	/**
	 * Clear all notices.
	 */
	const clearAll = useCallback( () => {
		setNotices( [] );
	}, [] );

	return {
		notices,
		addNotice,
		removeNotice,
		success,
		error,
		warning,
		clearAll,
	};
}
