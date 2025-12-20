/**
 * Active Filters Bar - Shows active filters as dismissible chips.
 */
import { Button } from '@wordpress/components';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Single filter chip component.
 *
 * @param {Object}   props         Component props.
 * @param {string}   props.label   Chip label.
 * @param {Function} props.onRemove Remove callback.
 * @return {JSX.Element} Filter chip.
 */
function FilterChip( { label, onRemove } ) {
	return (
		<span className="ali-filter-chip">
			{ label }
			<button
				type="button"
				className="ali-filter-chip__remove"
				onClick={ onRemove }
				aria-label={ `Remove ${ label } filter` }
			>
				<span className="dashicons dashicons-no-alt" aria-hidden="true" />
			</button>
		</span>
	);
}

/**
 * Active filters bar showing filter chips.
 *
 * @param {Object}        props                       Component props.
 * @param {boolean|null}  props.enabledFilter         Current enabled filter.
 * @param {string|null}   props.tagFilter             Current tag filter.
 * @param {Function}      props.onEnabledFilterChange Enabled filter change callback.
 * @param {Function}      props.onTagFilterChange     Tag filter change callback.
 * @param {Function}      props.onClearAll            Clear all filters callback.
 * @return {JSX.Element|null} Active filters bar or null if no active filters.
 */
export function ActiveFiltersBar( {
	enabledFilter,
	tagFilter,
	onEnabledFilterChange,
	onTagFilterChange,
	onClearAll,
} ) {
	const hasFilters = enabledFilter !== null || tagFilter !== null;

	if ( ! hasFilters ) {
		return null;
	}

	/**
	 * Get status filter label.
	 *
	 * @return {string|null} Status label or null.
	 */
	const getStatusLabel = () => {
		if ( enabledFilter === true ) {
			return i18n?.enabled || 'Enabled';
		}
		if ( enabledFilter === false ) {
			return i18n?.disabled || 'Disabled';
		}
		return null;
	};

	const statusLabel = getStatusLabel();

	return (
		<div className="ali-active-filters">
			<span className="ali-active-filters__label">
				{ i18n?.activeFilters || 'Active:' }
			</span>
			<div className="ali-active-filters__chips">
				{ statusLabel && (
					<FilterChip
						label={ statusLabel }
						onRemove={ () => onEnabledFilterChange( null ) }
					/>
				) }
				{ tagFilter && (
					<FilterChip
						label={ tagFilter }
						onRemove={ () => onTagFilterChange( null ) }
					/>
				) }
			</div>
			<Button
				variant="link"
				size="small"
				onClick={ onClearAll }
				className="ali-active-filters__clear"
			>
				{ i18n?.clearAll || 'Clear all' }
			</Button>
		</div>
	);
}
