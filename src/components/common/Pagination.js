/**
 * Pagination component for navigating through paged results.
 */
import { Button, SelectControl } from '@wordpress/components';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Display pagination controls.
 *
 * @param {Object}   props              Component props.
 * @param {number}   props.page         Current page number.
 * @param {number}   props.totalPages   Total number of pages.
 * @param {number}   props.perPage      Items per page.
 * @param {number}   props.total        Total number of items.
 * @param {Function} props.onPageChange Callback when page changes.
 * @param {Function} props.onPerPageChange Callback when per-page changes.
 * @return {JSX.Element|null} Pagination component or null if not needed.
 */
export function Pagination( {
	page,
	totalPages,
	perPage,
	total,
	onPageChange,
	onPerPageChange,
} ) {
	// Don't show pagination if there's only one page or no items.
	if ( totalPages <= 1 || total === 0 ) {
		return null;
	}

	const startItem = ( page - 1 ) * perPage + 1;
	const endItem = Math.min( page * perPage, total );

	return (
		<div className="ali-pagination">
			<span className="ali-pagination__info">
				{ i18n?.showingItems || 'Showing' } { startItem }-{ endItem } { i18n?.of || 'of' } { total }
			</span>
			<div className="ali-pagination__controls">
				<Button
					variant="secondary"
					size="small"
					disabled={ page <= 1 }
					onClick={ () => onPageChange( page - 1 ) }
				>
					{ i18n?.previous || 'Previous' }
				</Button>
				<span className="ali-pagination__current">
					{ i18n?.page || 'Page' } { page } { i18n?.of || 'of' } { totalPages }
				</span>
				<Button
					variant="secondary"
					size="small"
					disabled={ page >= totalPages }
					onClick={ () => onPageChange( page + 1 ) }
				>
					{ i18n?.next || 'Next' }
				</Button>
			</div>
			<SelectControl
				className="ali-pagination__per-page"
				value={ perPage.toString() }
				options={ [
					{ label: '10 ' + ( i18n?.perPage || 'per page' ), value: '10' },
					{ label: '25 ' + ( i18n?.perPage || 'per page' ), value: '25' },
					{ label: '50 ' + ( i18n?.perPage || 'per page' ), value: '50' },
				] }
				onChange={ ( value ) => onPerPageChange( parseInt( value, 10 ) ) }
				__nextHasNoMarginBottom
			/>
		</div>
	);
}
