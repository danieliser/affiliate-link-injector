/**
 * Query format fields for rule editor.
 */
import { TextControl } from '@wordpress/components';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Fields for query-based affiliate tracking.
 *
 * @param {Object}   props          Component props.
 * @param {Object}   props.value    Current query params object.
 * @param {Function} props.onChange Callback when params change.
 * @return {JSX.Element} Query fields component.
 */
export function QueryFields( { value, onChange } ) {
	/**
	 * Convert params object to string format.
	 *
	 * @return {string} Formatted params string.
	 */
	const paramsToString = () => {
		if ( ! value || typeof value !== 'object' ) {
			return '';
		}
		return Object.entries( value )
			.map( ( [ key, val ] ) => `${ key }=${ val }` )
			.join( '&' );
	};

	/**
	 * Parse string input to params object.
	 *
	 * @param {string} input Input string.
	 */
	const handleChange = ( input ) => {
		const params = {};

		if ( input.trim() ) {
			// Support both & and comma as separators.
			const pairs = input.split( /[&,]\s*/ );

			pairs.forEach( ( pair ) => {
				const [ key, val ] = pair.split( '=' ).map( ( s ) => s.trim() );
				if ( key ) {
					params[ key ] = val || '';
				}
			} );
		}

		onChange( params );
	};

	return (
		<TextControl
			label={ i18n?.queryParams || 'Query Parameters' }
			help="Parameters to add (e.g., 'ref=123&source=plugin' or 'ref=123, source=plugin')"
			value={ paramsToString() }
			onChange={ handleChange }
			placeholder="ref=123&source=plugin"
			__nextHasNoMarginBottom
			__next40pxDefaultSize
		/>
	);
}
