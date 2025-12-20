/**
 * Single rule row component.
 */
import { useState } from '@wordpress/element';
import { ToggleControl, CheckboxControl } from '@wordpress/components';
import { StatusBadge, DeleteConfirmModal } from '../common';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Display a single rule in the data table.
 *
 * @param {Object}   props          Component props.
 * @param {Object}   props.rule     Rule data object.
 * @param {Function} props.onEdit   Callback to edit rule.
 * @param {Function} props.onDelete Callback to delete rule.
 * @param {Function} props.onToggle Callback to toggle enabled status.
 * @param {boolean}  props.selected Whether row is selected.
 * @param {Function} props.onSelect Callback when selection changes.
 * @return {JSX.Element} Rule row component.
 */
export function RuleRow( { rule, onEdit, onDelete, onToggle, selected, onSelect } ) {
	const [ deleteModalOpen, setDeleteModalOpen ] = useState( false );

	/**
	 * Format the tracking info for display.
	 *
	 * @return {string} Formatted tracking info.
	 */
	const getTrackingInfo = () => {
		if ( rule.format === 'path' ) {
			return `/${ rule.affiliate_path.replace( /^\//, '' ) }`;
		}

		if ( rule.format === 'query' && rule.query_params ) {
			const params = Object.entries( rule.query_params )
				.map( ( [ key, value ] ) => `${ key }=${ value }` )
				.join( '&' );
			return `?${ params }`;
		}

		return '-';
	};

	/**
	 * Handle delete confirmation.
	 */
	const handleDeleteConfirm = () => {
		setDeleteModalOpen( false );
		onDelete( rule.id );
	};

	return (
		<tr className={ selected ? 'ali-row-selected' : '' }>
			<td>
				<CheckboxControl
					checked={ selected }
					onChange={ ( checked ) => onSelect?.( rule.id, checked ) }
					__nextHasNoMarginBottom
				/>
			</td>
			<td>
				<ToggleControl
					checked={ rule.enabled }
					onChange={ ( enabled ) => onToggle( rule.id, enabled ) }
					__nextHasNoMarginBottom
				/>
			</td>
			<td>
				<div className="ali-table-name">
					<span
						className="ali-table-name__primary"
						onClick={ () => onEdit( rule ) }
						onKeyDown={ ( e ) => {
							if ( e.key === 'Enter' || e.key === ' ' ) {
								onEdit( rule );
							}
						} }
						role="button"
						tabIndex={ 0 }
					>
						{ rule.label || 'Unnamed Rule' }
					</span>
					<span className="ali-table-name__secondary">
						{ rule.domain }
						{ rule.include_subdomains && ' (+ subdomains)' }
					</span>
					{ rule.tags?.length > 0 && (
						<div className="ali-table-tags">
							{ rule.tags.map( ( tag ) => (
								<span key={ tag } className="ali-tag">
									{ tag }
								</span>
							) ) }
						</div>
					) }
				</div>
			</td>
			<td>
				<code>{ rule.format }</code>
			</td>
			<td>
				<code>{ getTrackingInfo() }</code>
			</td>
			<td>
				<StatusBadge enabled={ rule.enabled } />
			</td>
			<td>
				<div className="ali-row-actions">
					<button
						type="button"
						onClick={ () => onEdit( rule ) }
					>
						{ i18n?.edit || 'Edit' }
					</button>
					<span className="ali-row-actions__separator">|</span>
					<button
						type="button"
						className="ali-row-actions--danger"
						onClick={ () => setDeleteModalOpen( true ) }
					>
						{ i18n?.delete || 'Delete' }
					</button>
				</div>
			</td>

			<DeleteConfirmModal
				isOpen={ deleteModalOpen }
				itemName={ rule.label || rule.domain }
				onConfirm={ handleDeleteConfirm }
				onCancel={ () => setDeleteModalOpen( false ) }
			/>
		</tr>
	);
}
