/**
 * Export button component.
 */
import { Button } from '@wordpress/components';
import { useState } from '@wordpress/element';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Button to export rules as JSON file.
 *
 * @param {Object}   props           Component props.
 * @param {Function} props.onExport  Async function to get export data.
 * @param {boolean}  props.disabled  Whether button is disabled.
 * @return {JSX.Element} Export button component.
 */
export function ExportButton( { onExport, disabled } ) {
	const [ isExporting, setIsExporting ] = useState( false );

	/**
	 * Handle export click.
	 */
	const handleExport = async () => {
		setIsExporting( true );

		try {
			const data = await onExport();

			if ( data ) {
				// Create and download JSON file.
				const json = JSON.stringify( data.rules, null, 2 );
				const blob = new Blob( [ json ], { type: 'application/json' } );
				const url = URL.createObjectURL( blob );
				const date = new Date().toISOString().split( 'T' )[ 0 ];
				const filename = `affiliate-link-rules-${ date }.json`;

				const link = document.createElement( 'a' );
				link.href = url;
				link.download = filename;
				document.body.appendChild( link );
				link.click();
				document.body.removeChild( link );
				URL.revokeObjectURL( url );
			}
		} finally {
			setIsExporting( false );
		}
	};

	return (
		<Button
			variant="secondary"
			onClick={ handleExport }
			disabled={ disabled || isExporting }
			isBusy={ isExporting }
		>
			{ i18n?.export || 'Export' }
		</Button>
	);
}
