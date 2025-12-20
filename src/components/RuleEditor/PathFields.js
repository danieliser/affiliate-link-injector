/**
 * Path format fields for rule editor.
 */
import { TextControl } from '@wordpress/components';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Fields for path-based affiliate tracking.
 *
 * @param {Object}   props             Component props.
 * @param {string}   props.value       Current affiliate path value.
 * @param {Function} props.onChange    Callback when path changes.
 * @return {JSX.Element} Path fields component.
 */
export function PathFields( { value, onChange } ) {
	return (
		<TextControl
			label={ i18n?.affiliatePath || 'Affiliate Path' }
			help="Path segment to append (e.g., 'ref/123' or 'partner/abc')"
			value={ value }
			onChange={ onChange }
			placeholder="ref/123"
			__nextHasNoMarginBottom
			__next40pxDefaultSize
		/>
	);
}
