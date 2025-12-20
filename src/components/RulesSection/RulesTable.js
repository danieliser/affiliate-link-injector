/**
 * Rules table component.
 */
import { CheckboxControl } from '@wordpress/components';
import { RuleRow } from './RuleRow';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Display rules in a modern data table format.
 *
 * @param {Object}   props                  Component props.
 * @param {Array}    props.rules            Array of rule objects.
 * @param {Function} props.onEdit           Callback to edit a rule.
 * @param {Function} props.onDelete         Callback to delete a rule.
 * @param {Function} props.onToggle         Callback to toggle rule enabled status.
 * @param {Array}    props.selectedIds      Array of selected rule IDs.
 * @param {Function} props.onSelectionChange Callback when selection changes.
 * @return {JSX.Element} Rules table component.
 */
export function RulesTable( {
	rules,
	onEdit,
	onDelete,
	onToggle,
	selectedIds = [],
	onSelectionChange,
} ) {
	const allSelected = rules.length > 0 && selectedIds.length === rules.length;
	const someSelected = selectedIds.length > 0 && selectedIds.length < rules.length;

	/**
	 * Toggle select all.
	 */
	const handleSelectAll = () => {
		if ( allSelected ) {
			onSelectionChange?.( [] );
		} else {
			onSelectionChange?.( rules.map( ( r ) => r.id ) );
		}
	};

	/**
	 * Toggle single row selection.
	 *
	 * @param {string}  id       Rule ID.
	 * @param {boolean} selected Whether to select.
	 */
	const handleRowSelect = ( id, selected ) => {
		if ( selected ) {
			onSelectionChange?.( [ ...selectedIds, id ] );
		} else {
			onSelectionChange?.( selectedIds.filter( ( i ) => i !== id ) );
		}
	};

	return (
		<table className="ali-data-table">
			<thead>
				<tr>
					<th className="ali-data-table__col-checkbox">
						<CheckboxControl
							checked={ allSelected }
							indeterminate={ someSelected }
							onChange={ handleSelectAll }
							__nextHasNoMarginBottom
						/>
					</th>
					<th className="ali-data-table__col-toggle">
						{ /* Empty - for toggle */ }
					</th>
					<th className="ali-data-table__col-name">
						{ i18n?.name || 'Name' }
					</th>
					<th className="ali-data-table__col-format">
						{ i18n?.format || 'Format' }
					</th>
					<th className="ali-data-table__col-tracking">
						{ i18n?.tracking || 'Tracking' }
					</th>
					<th className="ali-data-table__col-status">
						{ i18n?.status || 'Status' }
					</th>
					<th className="ali-data-table__col-actions">
						{ /* Empty - for actions */ }
					</th>
				</tr>
			</thead>
			<tbody>
				{ rules.map( ( rule ) => (
					<RuleRow
						key={ rule.id }
						rule={ rule }
						onEdit={ onEdit }
						onDelete={ onDelete }
						onToggle={ onToggle }
						selected={ selectedIds.includes( rule.id ) }
						onSelect={ handleRowSelect }
					/>
				) ) }
			</tbody>
		</table>
	);
}
