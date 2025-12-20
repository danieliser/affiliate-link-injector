/**
 * Delete confirmation modal component.
 */
import { Modal, Button } from '@wordpress/components';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Display a confirmation modal for delete actions.
 *
 * @param {Object}   props           Component props.
 * @param {boolean}  props.isOpen    Whether the modal is open.
 * @param {string}   props.itemName  Name of the item being deleted.
 * @param {Function} props.onConfirm Callback when delete is confirmed.
 * @param {Function} props.onCancel  Callback when delete is cancelled.
 * @return {JSX.Element|null} Modal component or null if not open.
 */
export function DeleteConfirmModal( { isOpen, itemName, onConfirm, onCancel } ) {
	if ( ! isOpen ) {
		return null;
	}

	return (
		<Modal
			title={ i18n?.deleteRule || 'Delete Rule' }
			onRequestClose={ onCancel }
			className="ali-delete-modal"
		>
			<div className="ali-delete-modal__body">
				<p className="ali-delete-modal__message">
					{ i18n?.confirmDeleteMessage || 'Are you sure you want to delete' }{ ' ' }
					<strong>"{ itemName }"</strong>?
				</p>
				<p className="ali-delete-modal__warning">
					{ i18n?.deleteWarning || 'This action cannot be undone.' }
				</p>
			</div>
			<div className="ali-delete-modal__footer">
				<Button variant="secondary" onClick={ onCancel }>
					{ i18n?.cancel || 'Cancel' }
				</Button>
				<Button variant="primary" isDestructive onClick={ onConfirm }>
					{ i18n?.delete || 'Delete' }
				</Button>
			</div>
		</Modal>
	);
}
