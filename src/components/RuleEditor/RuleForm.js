/**
 * Rule form component for editing rule data.
 */
import {
	TextControl,
	SelectControl,
	ToggleControl,
	TextareaControl,
	FormTokenField,
} from '@wordpress/components';
import { PathFields } from './PathFields';
import { QueryFields } from './QueryFields';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Form for editing a rule's data.
 *
 * @param {Object}   props               Component props.
 * @param {Object}   props.rule          Current rule data.
 * @param {Function} props.onChange      Callback when any field changes.
 * @param {Array}    props.availableTags Available tags for suggestions.
 * @return {JSX.Element} Rule form component.
 */
export function RuleForm( { rule, onChange, availableTags = [] } ) {
	/**
	 * Update a single field.
	 *
	 * @param {string} field Field name.
	 * @param {*}      value New value.
	 */
	const updateField = ( field, value ) => {
		onChange( { ...rule, [ field ]: value } );
	};

	/**
	 * Convert exclude paths array to textarea string.
	 *
	 * @return {string} Paths separated by newlines.
	 */
	const excludePathsToString = () => {
		if ( ! Array.isArray( rule.exclude_paths ) ) {
			return '';
		}
		return rule.exclude_paths.join( '\n' );
	};

	/**
	 * Parse textarea string to paths array.
	 *
	 * @param {string} input Newline-separated paths.
	 */
	const handleExcludePathsChange = ( input ) => {
		const paths = input
			.split( /[\n,]+/ )
			.map( ( p ) => p.trim() )
			.filter( Boolean );
		updateField( 'exclude_paths', paths );
	};

	return (
		<div className="ali-rule-form">
			<TextControl
				label={ i18n?.label || 'Label' }
				help="A descriptive name for this rule"
				value={ rule.label || '' }
				onChange={ ( value ) => updateField( 'label', value ) }
				placeholder="My Affiliate Program"
				__nextHasNoMarginBottom
				__next40pxDefaultSize
			/>

			<TextControl
				label={ i18n?.domain || 'Domain' }
				help="Target domain without protocol (e.g., 'example.com')"
				value={ rule.domain || '' }
				onChange={ ( value ) => updateField( 'domain', value ) }
				placeholder="example.com"
				required
				__nextHasNoMarginBottom
				__next40pxDefaultSize
			/>

			<SelectControl
				label={ i18n?.format || 'Format' }
				help="How to add affiliate tracking to URLs"
				value={ rule.format || 'path' }
				options={ [
					{ label: i18n?.path || 'Path', value: 'path' },
					{ label: i18n?.query || 'Query', value: 'query' },
				] }
				onChange={ ( value ) => updateField( 'format', value ) }
				__nextHasNoMarginBottom
			/>

			{ rule.format === 'path' ? (
				<PathFields
					value={ rule.affiliate_path || '' }
					onChange={ ( value ) => updateField( 'affiliate_path', value ) }
				/>
			) : (
				<QueryFields
					value={ rule.query_params || {} }
					onChange={ ( value ) => updateField( 'query_params', value ) }
				/>
			) }

			<ToggleControl
				label={ i18n?.includeSubdomains || 'Include Subdomains' }
				help="Also match subdomains (e.g., docs.example.com)"
				checked={ rule.include_subdomains !== false }
				onChange={ ( value ) => updateField( 'include_subdomains', value ) }
				__nextHasNoMarginBottom
			/>

			<ToggleControl
				label={ i18n?.enabled || 'Enabled' }
				help="Enable or disable this rule"
				checked={ rule.enabled !== false }
				onChange={ ( value ) => updateField( 'enabled', value ) }
				__nextHasNoMarginBottom
			/>

			<TextareaControl
				label={ i18n?.excludePaths || 'Exclude Paths' }
				help="Paths to exclude from tracking (one per line, e.g., '/cart', '/checkout')"
				value={ excludePathsToString() }
				onChange={ handleExcludePathsChange }
				rows={ 3 }
				placeholder="/cart&#10;/checkout&#10;/my-account"
				__nextHasNoMarginBottom
			/>

			<FormTokenField
				label={ i18n?.tags || 'Tags' }
				value={ rule.tags || [] }
				suggestions={ availableTags }
				onChange={ ( value ) => updateField( 'tags', value ) }
				__experimentalExpandOnFocus
				__experimentalShowHowTo={ false }
				__next40pxDefaultSize
				__nextHasNoMarginBottom
			/>
			<p className="components-base-control__help">
				{ i18n?.tagsHelp || 'Add tags to organize and filter rules' }
			</p>
		</div>
	);
}
