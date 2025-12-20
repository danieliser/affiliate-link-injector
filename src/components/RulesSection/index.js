/**
 * Rules section component - main rules management UI.
 */
import { Button } from '@wordpress/components';
import { PageHeader, Card } from '../layout';
import { RulesTable } from './RulesTable';
import { EmptyState } from './EmptyState';
import { LoadingSpinner, Pagination, FilterBar, ActiveFiltersBar, BulkActionsBar } from '../common';
import { ExportButton } from '../ImportExport';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Main rules section with page header and data card.
 *
 * @param {Object}        props                       Component props.
 * @param {Array}         props.rules                 Array of rule objects.
 * @param {boolean}       props.isLoading             Whether rules are loading.
 * @param {Function}      props.onAddRule             Callback to add new rule.
 * @param {Function}      props.onEditRule            Callback to edit a rule.
 * @param {Function}      props.onDeleteRule          Callback to delete a rule.
 * @param {Function}      props.onToggleRule          Callback to toggle rule enabled.
 * @param {Function}      props.onImport              Callback to open import modal.
 * @param {Function}      props.onExport              Callback to export rules.
 * @param {Object}        props.pagination            Pagination state.
 * @param {Function}      props.onPageChange          Callback when page changes.
 * @param {Function}      props.onPerPageChange       Callback when per-page changes.
 * @param {string}        props.search                Current search query.
 * @param {Function}      props.onSearchChange        Callback when search changes.
 * @param {boolean|null}  props.enabledFilter         Enabled filter value.
 * @param {Function}      props.onEnabledFilterChange Callback when filter changes.
 * @param {string|null}   props.tagFilter             Current tag filter.
 * @param {Function}      props.onTagFilterChange     Callback when tag filter changes.
 * @param {Array}         props.availableTags         Available tags for filtering.
 * @param {Array}         props.selectedIds           Selected rule IDs.
 * @param {Function}      props.onSelectionChange     Callback when selection changes.
 * @param {Function}      props.onBulkEnable          Callback to enable selected rules.
 * @param {Function}      props.onBulkDisable         Callback to disable selected rules.
 * @param {Function}      props.onBulkDelete          Callback to delete selected rules.
 * @param {boolean}       props.isBulkLoading         Whether bulk action is in progress.
 * @return {JSX.Element} Rules section component.
 */
export function RulesSection( {
	rules,
	isLoading,
	onAddRule,
	onEditRule,
	onDeleteRule,
	onToggleRule,
	onImport,
	onExport,
	pagination,
	onPageChange,
	onPerPageChange,
	search,
	onSearchChange,
	enabledFilter,
	onEnabledFilterChange,
	tagFilter,
	onTagFilterChange,
	availableTags = [],
	selectedIds = [],
	onSelectionChange,
	onBulkEnable,
	onBulkDisable,
	onBulkDelete,
	isBulkLoading,
} ) {
	const hasRules = rules.length > 0;
	const hasFilters = search || enabledFilter !== null || tagFilter !== null;
	const showEmptyState = ! hasRules && ! hasFilters && ! isLoading;
	const totalCount = pagination?.total || 0;

	return (
		<div className="ali-rules-section">
			<PageHeader title={ i18n?.rules || 'Rules' } count={ totalCount }>
				<Button variant="secondary" onClick={ onImport }>
					{ i18n?.import || 'Import' }
				</Button>
				<ExportButton
					onExport={ onExport }
					disabled={ totalCount === 0 }
				/>
				<Button variant="primary" onClick={ onAddRule }>
					{ i18n?.addNewRule || 'Add New Rule' }
				</Button>
			</PageHeader>

			<Card flush>
				<FilterBar
					search={ search }
					onSearchChange={ onSearchChange }
					enabledFilter={ enabledFilter }
					onEnabledFilterChange={ onEnabledFilterChange }
					tagFilter={ tagFilter }
					onTagFilterChange={ onTagFilterChange }
					availableTags={ availableTags }
				/>

				<ActiveFiltersBar
					enabledFilter={ enabledFilter }
					tagFilter={ tagFilter }
					onEnabledFilterChange={ onEnabledFilterChange }
					onTagFilterChange={ onTagFilterChange }
					onClearAll={ () => {
						onEnabledFilterChange( null );
						onTagFilterChange?.( null );
					} }
				/>

				<BulkActionsBar
					count={ selectedIds.length }
					isLoading={ isBulkLoading }
					onEnable={ onBulkEnable }
					onDisable={ onBulkDisable }
					onDelete={ onBulkDelete }
					onClearSelection={ () => onSelectionChange?.( [] ) }
				/>

				{ isLoading ? (
					<LoadingSpinner />
				) : showEmptyState ? (
					<EmptyState onAddRule={ onAddRule } />
				) : hasRules ? (
					<>
						<RulesTable
							rules={ rules }
							onEdit={ onEditRule }
							onDelete={ onDeleteRule }
							onToggle={ onToggleRule }
							selectedIds={ selectedIds }
							onSelectionChange={ onSelectionChange }
						/>
						<Pagination
							page={ pagination?.page || 1 }
							totalPages={ pagination?.totalPages || 1 }
							perPage={ pagination?.perPage || 10 }
							total={ totalCount }
							onPageChange={ onPageChange }
							onPerPageChange={ onPerPageChange }
						/>
					</>
				) : (
					<div className="ali-no-results">
						<p>
							{ i18n?.noResults ||
								'No rules found matching your filters.' }
						</p>
					</div>
				) }
			</Card>
		</div>
	);
}
