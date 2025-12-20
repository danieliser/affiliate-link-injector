/**
 * Search and filter controls for rules list.
 */
import { SearchControl, SelectControl } from '@wordpress/components';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Display search input and filter controls.
 *
 * @param {Object}        props                     Component props.
 * @param {string}        props.search              Current search query.
 * @param {Function}      props.onSearchChange      Callback when search changes.
 * @param {boolean|null}  props.enabledFilter       Enabled filter value.
 * @param {Function}      props.onEnabledFilterChange Callback when filter changes.
 * @return {JSX.Element} Search and filter component.
 */
export function SearchFilter( {
	search,
	onSearchChange,
	enabledFilter,
	onEnabledFilterChange,
} ) {
	return (
		<div className="ali-search-filter">
			<SearchControl
				className="ali-search-filter__search"
				value={ search }
				onChange={ onSearchChange }
				placeholder={ i18n?.searchRules || 'Search rules...' }
				__nextHasNoMarginBottom
			/>
			<SelectControl
				className="ali-search-filter__status"
				value={ enabledFilter === null ? '' : enabledFilter.toString() }
				options={ [
					{ label: i18n?.allRules || 'All rules', value: '' },
					{ label: i18n?.enabledOnly || 'Enabled only', value: 'true' },
					{ label: i18n?.disabledOnly || 'Disabled only', value: 'false' },
				] }
				onChange={ ( value ) =>
					onEnabledFilterChange( value === '' ? null : value === 'true' )
				}
				__nextHasNoMarginBottom
			/>
		</div>
	);
}
