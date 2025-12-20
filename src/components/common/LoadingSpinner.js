/**
 * Loading spinner component.
 */
import { Spinner } from '@wordpress/components';

/**
 * Centered loading spinner.
 *
 * @param {Object} props           Component props.
 * @param {string} props.className Additional CSS class.
 * @return {JSX.Element} Spinner component.
 */
export function LoadingSpinner( { className = '' } ) {
	return (
		<div className={ `ali-loading-spinner ${ className }`.trim() }>
			<Spinner />
		</div>
	);
}
