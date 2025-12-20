/**
 * Import modal component.
 */
import { useState } from '@wordpress/element';
import { Modal, Button, RadioControl, Spinner } from '@wordpress/components';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Modal for importing rules from JSON file.
 *
 * @param {Object}   props           Component props.
 * @param {boolean}  props.isOpen    Whether modal is open.
 * @param {boolean}  props.isSaving  Whether import is in progress.
 * @param {Function} props.onImport  Callback to import rules.
 * @param {Function} props.onClose   Callback to close modal.
 * @return {JSX.Element|null} Modal component or null if closed.
 */
export function ImportModal( { isOpen, isSaving, onImport, onClose } ) {
	const [ file, setFile ] = useState( null );
	const [ mergeMode, setMergeMode ] = useState( 'merge' );
	const [ error, setError ] = useState( '' );
	const [ preview, setPreview ] = useState( null );

	/**
	 * Handle file selection.
	 *
	 * @param {Event} event File input change event.
	 */
	const handleFileChange = ( event ) => {
		const selectedFile = event.target.files?.[ 0 ];
		setError( '' );
		setPreview( null );

		if ( ! selectedFile ) {
			setFile( null );
			return;
		}

		if ( selectedFile.type !== 'application/json' && ! selectedFile.name.endsWith( '.json' ) ) {
			setError( 'Please select a JSON file.' );
			setFile( null );
			return;
		}

		setFile( selectedFile );

		// Read and preview file contents.
		const reader = new FileReader();
		reader.onload = ( e ) => {
			try {
				const data = JSON.parse( e.target.result );
				const rules = Array.isArray( data ) ? data : data.rules;

				if ( ! Array.isArray( rules ) ) {
					setError( 'Invalid file format. Expected an array of rules.' );
					setFile( null );
					return;
				}

				setPreview( {
					count: rules.length,
					rules,
				} );
			} catch ( err ) {
				setError( 'Invalid JSON file. Please check the file format.' );
				setFile( null );
			}
		};
		reader.readAsText( selectedFile );
	};

	/**
	 * Handle import submission.
	 */
	const handleImport = async () => {
		if ( ! preview?.rules ) {
			setError( 'No rules to import.' );
			return;
		}

		const success = await onImport( preview.rules, mergeMode === 'merge' );

		if ( success ) {
			handleClose();
		}
	};

	/**
	 * Reset and close modal.
	 */
	const handleClose = () => {
		setFile( null );
		setPreview( null );
		setError( '' );
		setMergeMode( 'merge' );
		onClose();
	};

	if ( ! isOpen ) {
		return null;
	}

	return (
		<Modal
			title={ i18n?.importRules || 'Import Rules' }
			onRequestClose={ handleClose }
			className="ali-import-modal"
			shouldCloseOnClickOutside={ false }
		>
			<div className="ali-import-modal__body">
				<p>{ i18n?.selectFile || 'Select a JSON file to import' }</p>

				<input
					type="file"
					accept=".json,application/json"
					onChange={ handleFileChange }
					className="ali-import-modal__file-input"
				/>

				{ error && (
					<p className="ali-error">{ error }</p>
				) }

				{ preview && (
					<div className="ali-import-modal__preview">
						<p>
							<strong>{ preview.count }</strong> rule{ preview.count !== 1 ? 's' : '' } found in file.
						</p>
					</div>
				) }

				{ preview && (
					<RadioControl
						label="Import Mode"
						selected={ mergeMode }
						options={ [
							{
								label: i18n?.mergeRules || 'Merge with existing rules',
								value: 'merge',
							},
							{
								label: i18n?.replaceRules || 'Replace all rules',
								value: 'replace',
							},
						] }
						onChange={ setMergeMode }
					/>
				) }
			</div>

			<div className="ali-import-modal__footer">
				<Button variant="secondary" onClick={ handleClose } disabled={ isSaving }>
					{ i18n?.cancel || 'Cancel' }
				</Button>
				<Button
					variant="primary"
					onClick={ handleImport }
					disabled={ ! preview || isSaving }
				>
					{ isSaving ? (
						<>
							<Spinner /> Importing...
						</>
					) : (
						i18n?.import || 'Import'
					) }
				</Button>
			</div>
		</Modal>
	);
}
