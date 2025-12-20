/**
 * Filter Bar - Search and filter controls.
 */
import { useState } from '@wordpress/element';
import {
	SearchControl,
	Button,
	Dropdown,
	MenuGroup,
	MenuItem,
	CheckboxControl,
	TextControl,
} from '@wordpress/components';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Filter bar with search and dropdown filters.
 *
 * @param {Object}        props                      Component props.
 * @param {string}        props.search               Current search query.
 * @param {Function}      props.onSearchChange       Search change callback.
 * @param {boolean|null}  props.enabledFilter        Enabled filter value.
 * @param {Function}      props.onEnabledFilterChange Filter change callback.
 * @param {string|null}   props.tagFilter            Current tag filter.
 * @param {Function}      props.onTagFilterChange    Tag filter change callback.
 * @param {Array}         props.availableTags        Available tags for filtering.
 * @return {JSX.Element} Filter bar component.
 */
export function FilterBar( {
	search,
	onSearchChange,
	enabledFilter,
	onEnabledFilterChange,
	tagFilter,
	onTagFilterChange,
	availableTags = [],
} ) {
	const [ tagSearch, setTagSearch ] = useState( '' );
	const activeFilterCount = ( enabledFilter !== null ? 1 : 0 ) + ( tagFilter ? 1 : 0 );
	const hasActiveFilters = activeFilterCount > 0;

	// Filter tags based on search.
	const filteredTags = tagSearch
		? availableTags.filter( ( tag ) =>
				tag.toLowerCase().includes( tagSearch.toLowerCase() )
		  )
		: availableTags;

	/**
	 * Clear all filters.
	 */
	const clearFilters = () => {
		onEnabledFilterChange( null );
		onTagFilterChange?.( null );
	};

	return (
		<div className="ali-filter-bar">
			<div className="ali-filter-bar__search">
				<SearchControl
					value={ search }
					onChange={ onSearchChange }
					placeholder={ i18n?.searchRules || 'Search rules...' }
				/>
			</div>
			<div className="ali-filter-bar__actions">
				<Dropdown
					popoverProps={ { placement: 'bottom-end' } }
					renderToggle={ ( { isOpen, onToggle } ) => (
						<button
							type="button"
							className={ `ali-filter-button ${ hasActiveFilters ? 'ali-filter-button--active' : '' }` }
							onClick={ onToggle }
							aria-expanded={ isOpen }
						>
							<span
								className="dashicons dashicons-filter"
								aria-hidden="true"
							/>
							{ i18n?.filters || 'Filters' }
							{ hasActiveFilters && (
								<span className="ali-filter-button__badge">{ activeFilterCount }</span>
							) }
						</button>
					) }
					renderContent={ ( { onClose } ) => (
						<div className="ali-filter-dropdown">
							<MenuGroup label={ i18n?.status || 'Status' }>
								<MenuItem
									onClick={ () => {
										onEnabledFilterChange( null );
									} }
									isSelected={ enabledFilter === null }
								>
									{ i18n?.allRules || 'All rules' }
								</MenuItem>
								<MenuItem
									onClick={ () => {
										onEnabledFilterChange( true );
									} }
									isSelected={ enabledFilter === true }
								>
									{ i18n?.enabledOnly || 'Enabled only' }
								</MenuItem>
								<MenuItem
									onClick={ () => {
										onEnabledFilterChange( false );
									} }
									isSelected={ enabledFilter === false }
								>
									{ i18n?.disabledOnly || 'Disabled only' }
								</MenuItem>
							</MenuGroup>
							{ availableTags.length > 0 && (
								<MenuGroup label={ i18n?.tags || 'Tags' }>
									{ availableTags.length > 5 && (
										<div className="ali-filter-dropdown__search">
											<TextControl
												value={ tagSearch }
												onChange={ setTagSearch }
												placeholder={ i18n?.searchTags || 'Search tags...' }
												__nextHasNoMarginBottom
											/>
										</div>
									) }
									<div className="ali-filter-dropdown__tags-list">
										<MenuItem
											onClick={ () => {
												onTagFilterChange?.( null );
												setTagSearch( '' );
											} }
											isSelected={ tagFilter === null }
										>
											{ i18n?.allTags || 'All tags' }
										</MenuItem>
										{ filteredTags.map( ( tag ) => (
											<MenuItem
												key={ tag }
												onClick={ () => {
													onTagFilterChange?.( tag );
													setTagSearch( '' );
												} }
												isSelected={ tagFilter === tag }
											>
												{ tag }
											</MenuItem>
										) ) }
										{ filteredTags.length === 0 && tagSearch && (
											<div className="ali-filter-dropdown__no-results">
												{ i18n?.noTagsFound || 'No tags found' }
											</div>
										) }
									</div>
								</MenuGroup>
							) }
							{ hasActiveFilters && (
								<MenuGroup>
									<MenuItem
										onClick={ () => {
											clearFilters();
											onClose();
										} }
										isDestructive
									>
										{ i18n?.clearFilters || 'Clear filters' }
									</MenuItem>
								</MenuGroup>
							) }
						</div>
					) }
				/>
			</div>
		</div>
	);
}
