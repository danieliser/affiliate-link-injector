/**
 * Settings section component.
 */
import { Button, ToggleControl, Spinner } from '@wordpress/components';
import { PageHeader, Card } from '../layout';
import { LoadingSpinner } from '../common';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Plugin settings management section.
 *
 * @param {Object}   props              Component props.
 * @param {Object}   props.settings     Current settings object.
 * @param {boolean}  props.isLoading    Whether settings are loading.
 * @param {boolean}  props.isSaving     Whether save is in progress.
 * @param {Function} props.onUpdate     Callback to update a setting.
 * @param {Function} props.onSave       Callback to save all settings.
 * @return {JSX.Element} Settings section component.
 */
export function SettingsSection( {
	settings,
	isLoading,
	isSaving,
	onUpdate,
	onSave,
} ) {
	if ( isLoading ) {
		return <LoadingSpinner />;
	}

	return (
		<div className="ali-settings-section">
			<PageHeader title={ i18n?.settings || 'Settings' }>
				<Button
					variant="primary"
					onClick={ onSave }
					disabled={ isSaving }
					isBusy={ isSaving }
				>
					{ isSaving
						? i18n?.saving || 'Saving...'
						: i18n?.saveSettings || 'Save Settings' }
				</Button>
			</PageHeader>

			<Card
				title={ i18n?.processingOptions || 'Processing Options' }
				icon="dashicons-admin-generic"
			>
				<div className="ali-settings-section__options">
					<div className="ali-settings-section__option">
						<ToggleControl
							checked={ settings.output_buffer_enabled }
							onChange={ ( value ) =>
								onUpdate( 'output_buffer_enabled', value )
							}
							__nextHasNoMarginBottom
						/>
						<div className="ali-settings-section__option-content">
							<div className="ali-settings-section__option-label">
								{ i18n?.outputBuffer || 'Enable Output Buffer' }
							</div>
							<p className="ali-settings-section__option-description">
								{ i18n?.outputBufferDesc ||
									'Process all page output. Use only if links are not being modified.' }
							</p>
						</div>
					</div>

					<div className="ali-settings-section__option">
						<ToggleControl
							checked={ settings.debug_mode }
							onChange={ ( value ) =>
								onUpdate( 'debug_mode', value )
							}
							__nextHasNoMarginBottom
						/>
						<div className="ali-settings-section__option-content">
							<div className="ali-settings-section__option-label">
								{ i18n?.debugMode || 'Debug Mode' }
							</div>
							<p className="ali-settings-section__option-description">
								{ i18n?.debugModeDesc ||
									'Log processing details for troubleshooting.' }
							</p>
						</div>
					</div>
				</div>
			</Card>
		</div>
	);
}
