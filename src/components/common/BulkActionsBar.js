/**
 * Bulk actions bar component.
 */
import { useState } from '@wordpress/element';
import { Button, Spinner } from '@wordpress/components';
import { DeleteConfirmModal } from './DeleteConfirmModal';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Bar showing bulk action buttons when items are selected.
 *
 * @param {Object}   props                Component props.
 * @param {number}   props.count          Number of selected items.
 * @param {boolean}  props.isLoading      Whether an action is in progress.
 * @param {Function} props.onEnable       Callback to enable selected items.
 * @param {Function} props.onDisable      Callback to disable selected items.
 * @param {Function} props.onDelete       Callback to delete selected items.
 * @param {Function} props.onClearSelection Callback to clear selection.
 * @return {JSX.Element|null} Bulk actions bar or null if no selection.
 */
export function BulkActionsBar( {
	count,
	isLoading,
	onEnable,
	onDisable,
	onDelete,
	onClearSelection,
} ) {
	const [ deleteModalOpen, setDeleteModalOpen ] = useState( false );

	if ( count === 0 ) {
		return null;
	}

	/**
	 * Handle delete confirmation.
	 */
	const handleDeleteConfirm = () => {
		setDeleteModalOpen( false );
		onDelete();
	};

	return (
		<div className="ali-bulk-actions">
			<span className="ali-bulk-actions__count">
				{ count } { count === 1 ? ( i18n?.itemSelected || 'item selected' ) : ( i18n?.itemsSelected || 'items selected' ) }
			</span>
			<div className="ali-bulk-actions__buttons">
				{ isLoading ? (
					<Spinner />
				) : (
					<>
						<Button
							variant="secondary"
							size="small"
							onClick={ onEnable }
						>
							{ i18n?.enableAll || 'Enable' }
						</Button>
						<Button
							variant="secondary"
							size="small"
							onClick={ onDisable }
						>
							{ i18n?.disableAll || 'Disable' }
						</Button>
						<Button
							variant="secondary"
							size="small"
							isDestructive
							onClick={ () => setDeleteModalOpen( true ) }
						>
							{ i18n?.deleteSelected || 'Delete' }
						</Button>
					</>
				) }
			</div>
			<Button
				variant="link"
				size="small"
				onClick={ onClearSelection }
			>
				{ i18n?.clearSelection || 'Clear selection' }
			</Button>

			<DeleteConfirmModal
				isOpen={ deleteModalOpen }
				itemName={ `${ count } ${ count === 1 ? 'rule' : 'rules' }` }
				onConfirm={ handleDeleteConfirm }
				onCancel={ () => setDeleteModalOpen( false ) }
			/>
		</div>
	);
}
