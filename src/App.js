/**
 * Main application component for Affiliate Link Injector admin.
 */
import { useState } from '@wordpress/element';
import { AppShell } from './components/layout';
import { RulesSection } from './components/RulesSection';
import { RuleEditorModal } from './components/RuleEditor';
import { ImportModal } from './components/ImportExport';
import { SettingsSection } from './components/Settings';
import { NoticeList } from './components/common';
import { useRules } from './hooks/useRules';
import { useSettings } from './hooks/useSettings';
import { useNotices } from './hooks/useNotices';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Main application component.
 *
 * @return {JSX.Element} Application component.
 */
export function App() {
	// Active tab state.
	const [ activeTab, setActiveTab ] = useState( 'rules' );

	// State hooks.
	const {
		rules,
		isLoading: rulesLoading,
		isSaving: rulesSaving,
		saveRule,
		removeRule,
		toggleRuleEnabled,
		importRulesData,
		exportRulesData,
		// Pagination.
		pagination,
		setPage,
		setPerPage,
		// Filters.
		search,
		updateSearch,
		enabledFilter,
		updateEnabledFilter,
		tagFilter,
		updateTagFilter,
		availableTags,
		// Selection and bulk actions.
		selectedIds,
		setSelectedIds,
		isBulkLoading,
		bulkEnable,
		bulkDisable,
		bulkDelete,
		reloadTags,
	} = useRules();

	const {
		settings,
		isLoading: settingsLoading,
		isSaving: settingsSaving,
		saveSettings,
		updateSetting,
	} = useSettings();

	const { notices, success, error, removeNotice } = useNotices();

	// Modal states.
	const [ editorOpen, setEditorOpen ] = useState( false );
	const [ editingRule, setEditingRule ] = useState( null );
	const [ importOpen, setImportOpen ] = useState( false );

	/**
	 * Open editor for new rule.
	 */
	const handleAddRule = () => {
		setEditingRule( null );
		setEditorOpen( true );
	};

	/**
	 * Open editor for existing rule.
	 *
	 * @param {Object} rule Rule to edit.
	 */
	const handleEditRule = ( rule ) => {
		setEditingRule( rule );
		setEditorOpen( true );
	};

	/**
	 * Save rule from editor.
	 *
	 * @param {Object} ruleData Rule data to save.
	 */
	const handleSaveRule = async ( ruleData ) => {
		const saved = await saveRule( ruleData );

		if ( saved ) {
			setEditorOpen( false );
			setEditingRule( null );
			success( i18n?.saved || 'Saved!' );
		} else {
			error( i18n?.error || 'An error occurred. Please try again.' );
		}
	};

	/**
	 * Delete a rule.
	 *
	 * @param {string} id Rule ID to delete.
	 */
	const handleDeleteRule = async ( id ) => {
		const deleted = await removeRule( id );

		if ( deleted ) {
			success( 'Rule deleted.' );
		} else {
			error( i18n?.error || 'An error occurred. Please try again.' );
		}
	};

	/**
	 * Toggle rule enabled status.
	 *
	 * @param {string}  id      Rule ID.
	 * @param {boolean} enabled New enabled status.
	 */
	const handleToggleRule = async ( id, enabled ) => {
		await toggleRuleEnabled( id, enabled );
	};

	/**
	 * Bulk enable selected rules.
	 */
	const handleBulkEnable = async () => {
		const result = await bulkEnable();
		if ( result ) {
			success( i18n?.bulkEnabled || 'Rules enabled.' );
		} else {
			error( i18n?.error || 'An error occurred. Please try again.' );
		}
	};

	/**
	 * Bulk disable selected rules.
	 */
	const handleBulkDisable = async () => {
		const result = await bulkDisable();
		if ( result ) {
			success( i18n?.bulkDisabled || 'Rules disabled.' );
		} else {
			error( i18n?.error || 'An error occurred. Please try again.' );
		}
	};

	/**
	 * Bulk delete selected rules.
	 */
	const handleBulkDelete = async () => {
		const result = await bulkDelete();
		if ( result ) {
			success( i18n?.bulkDeleted || 'Rules deleted.' );
		} else {
			error( i18n?.error || 'An error occurred. Please try again.' );
		}
	};

	/**
	 * Import rules from file.
	 *
	 * @param {Array}   rulesData Array of rules.
	 * @param {boolean} merge     Whether to merge with existing.
	 * @return {boolean} True if import succeeded.
	 */
	const handleImport = async ( rulesData, merge ) => {
		const count = await importRulesData( rulesData, merge );

		if ( count !== null ) {
			setImportOpen( false );
			success( i18n?.importSuccess || 'Rules imported successfully!' );
			return true;
		}

		error( i18n?.error || 'An error occurred. Please try again.' );
		return false;
	};

	/**
	 * Export rules to file.
	 */
	const handleExport = async () => {
		return await exportRulesData();
	};

	/**
	 * Save settings.
	 */
	const handleSaveSettings = async () => {
		const saved = await saveSettings( settings );

		if ( saved ) {
			success( i18n?.saved || 'Saved!' );
		} else {
			error( i18n?.error || 'An error occurred. Please try again.' );
		}
	};

	return (
		<AppShell activeTab={ activeTab } onTabChange={ setActiveTab }>
			<NoticeList notices={ notices } onRemove={ removeNotice } />

			{ activeTab === 'rules' && (
				<RulesSection
					rules={ rules }
					isLoading={ rulesLoading }
					onAddRule={ handleAddRule }
					onEditRule={ handleEditRule }
					onDeleteRule={ handleDeleteRule }
					onToggleRule={ handleToggleRule }
					onImport={ () => setImportOpen( true ) }
					onExport={ handleExport }
					pagination={ pagination }
					onPageChange={ setPage }
					onPerPageChange={ setPerPage }
					search={ search }
					onSearchChange={ updateSearch }
					enabledFilter={ enabledFilter }
					onEnabledFilterChange={ updateEnabledFilter }
					tagFilter={ tagFilter }
					onTagFilterChange={ updateTagFilter }
					availableTags={ availableTags }
					selectedIds={ selectedIds }
					onSelectionChange={ setSelectedIds }
					onBulkEnable={ handleBulkEnable }
					onBulkDisable={ handleBulkDisable }
					onBulkDelete={ handleBulkDelete }
					isBulkLoading={ isBulkLoading }
				/>
			) }

			{ activeTab === 'settings' && (
				<SettingsSection
					settings={ settings }
					isLoading={ settingsLoading }
					isSaving={ settingsSaving }
					onUpdate={ updateSetting }
					onSave={ handleSaveSettings }
				/>
			) }

			<RuleEditorModal
				rule={ editingRule }
				isOpen={ editorOpen }
				isSaving={ rulesSaving }
				onSave={ handleSaveRule }
				onClose={ () => {
					setEditorOpen( false );
					setEditingRule( null );
				} }
				availableTags={ availableTags }
			/>

			<ImportModal
				isOpen={ importOpen }
				isSaving={ rulesSaving }
				onImport={ handleImport }
				onClose={ () => setImportOpen( false ) }
			/>
		</AppShell>
	);
}
