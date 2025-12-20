/**
 * Rule editor modal component.
 */
import { useState, useEffect } from '@wordpress/element';
import { Modal, Button, Spinner } from '@wordpress/components';
import { RuleForm } from './RuleForm';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Default empty rule for creating new rules.
 */
const DEFAULT_RULE = {
	domain: '',
	label: '',
	format: 'path',
	affiliate_path: '',
	query_params: {},
	enabled: true,
	include_subdomains: true,
	exclude_paths: [],
	tags: [],
};

/**
 * Modal for creating and editing rules.
 *
 * @param {Object}      props               Component props.
 * @param {Object|null} props.rule          Rule to edit (null for new rule).
 * @param {boolean}     props.isOpen        Whether modal is open.
 * @param {boolean}     props.isSaving      Whether save is in progress.
 * @param {Function}    props.onSave        Callback to save rule.
 * @param {Function}    props.onClose       Callback to close modal.
 * @param {Array}       props.availableTags Available tags for suggestions.
 * @return {JSX.Element|null} Modal component or null if closed.
 */
export function RuleEditorModal( { rule, isOpen, isSaving, onSave, onClose, availableTags = [] } ) {
	const [ formData, setFormData ] = useState( DEFAULT_RULE );
	const [ errors, setErrors ] = useState( [] );

	// Update form data when rule changes.
	useEffect( () => {
		if ( rule ) {
			setFormData( { ...DEFAULT_RULE, ...rule } );
		} else {
			setFormData( DEFAULT_RULE );
		}
		setErrors( [] );
	}, [ rule, isOpen ] );

	/**
	 * Validate form data.
	 *
	 * @return {boolean} True if valid.
	 */
	const validate = () => {
		const newErrors = [];

		if ( ! formData.domain?.trim() ) {
			newErrors.push( 'Domain is required.' );
		}

		if ( formData.format === 'path' && ! formData.affiliate_path?.trim() ) {
			newErrors.push( 'Affiliate path is required for path format.' );
		}

		if ( formData.format === 'query' ) {
			const hasParams = formData.query_params && Object.keys( formData.query_params ).length > 0;
			if ( ! hasParams ) {
				newErrors.push( 'Query parameters are required for query format.' );
			}
		}

		setErrors( newErrors );
		return newErrors.length === 0;
	};

	/**
	 * Handle form submission.
	 */
	const handleSubmit = () => {
		if ( validate() ) {
			onSave( formData );
		}
	};

	if ( ! isOpen ) {
		return null;
	}

	const isEditing = Boolean( rule?.id );
	const title = isEditing
		? ( i18n?.editRule || 'Edit Rule' )
		: ( i18n?.addNewRule || 'Add New Rule' );

	return (
		<Modal
			title={ title }
			onRequestClose={ onClose }
			className="ali-rule-modal"
			shouldCloseOnClickOutside={ false }
		>
			<div className="ali-rule-modal__body">
				{ errors.length > 0 && (
					<div className="ali-rule-modal__errors">
						{ errors.map( ( error, index ) => (
							<p key={ index } className="ali-error">{ error }</p>
						) ) }
					</div>
				) }

				<RuleForm
					rule={ formData }
					onChange={ setFormData }
					availableTags={ availableTags }
				/>
			</div>

			<div className="ali-rule-modal__footer">
				<Button variant="secondary" onClick={ onClose } disabled={ isSaving }>
					{ i18n?.cancel || 'Cancel' }
				</Button>
				<Button variant="primary" onClick={ handleSubmit } disabled={ isSaving }>
					{ isSaving ? (
						<>
							<Spinner /> { i18n?.saving || 'Saving...' }
						</>
					) : (
						i18n?.save || 'Save'
					) }
				</Button>
			</div>
		</Modal>
	);
}
