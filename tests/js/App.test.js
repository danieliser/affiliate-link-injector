/**
 * Tests for App component.
 */
import { render, screen, fireEvent } from '@testing-library/react';
import { App } from '../../src/App';

// Mock the hooks
jest.mock( '../../src/hooks/useRules', () => ( {
	useRules: () => ( {
		rules: [],
		isLoading: false,
		isSaving: false,
		saveRule: jest.fn(),
		removeRule: jest.fn(),
		toggleRuleEnabled: jest.fn(),
		importRulesData: jest.fn(),
		exportRulesData: jest.fn(),
		pagination: {
			currentPage: 1,
			totalPages: 1,
			totalItems: 0,
			perPage: 25,
		},
		setPage: jest.fn(),
		setPerPage: jest.fn(),
		search: '',
		updateSearch: jest.fn(),
		enabledFilter: 'all',
		updateEnabledFilter: jest.fn(),
		tagFilter: '',
		updateTagFilter: jest.fn(),
		availableTags: [],
		selectedIds: [],
		setSelectedIds: jest.fn(),
		isBulkLoading: false,
		bulkEnable: jest.fn(),
		bulkDisable: jest.fn(),
		bulkDelete: jest.fn(),
		reloadTags: jest.fn(),
	} ),
} ) );

jest.mock( '../../src/hooks/useSettings', () => ( {
	useSettings: () => ( {
		settings: {},
		isLoading: false,
		isSaving: false,
		saveSettings: jest.fn(),
		updateSetting: jest.fn(),
	} ),
} ) );

jest.mock( '../../src/hooks/useNotices', () => ( {
	useNotices: () => ( {
		notices: [],
		success: jest.fn(),
		error: jest.fn(),
		removeNotice: jest.fn(),
	} ),
} ) );

// Mock child components to simplify testing
jest.mock( '../../src/components/RulesSection', () => ( {
	RulesSection: ( { onAddRule } ) => (
		<div data-testid="rules-section">
			<button onClick={ onAddRule }>Add Rule</button>
		</div>
	),
} ) );

jest.mock( '../../src/components/Settings', () => ( {
	SettingsSection: () => <div data-testid="settings-section">Settings</div>,
} ) );

jest.mock( '../../src/components/RuleEditor', () => ( {
	RuleEditorModal: ( { isOpen, onClose, onSave } ) =>
		isOpen ? (
			<div data-testid="rule-editor-modal">
				<button onClick={ onClose }>Close</button>
				<button onClick={ () => onSave( { domain: 'test.com' } ) }>
					Save Rule
				</button>
			</div>
		) : null,
} ) );

jest.mock( '../../src/components/ImportExport', () => ( {
	ImportModal: ( { isOpen, onClose } ) =>
		isOpen ? (
			<div data-testid="import-modal">
				<button onClick={ onClose }>Close Import</button>
			</div>
		) : null,
} ) );

jest.mock( '../../src/components/common', () => ( {
	NoticeList: () => <div data-testid="notice-list">Notices</div>,
} ) );

jest.mock( '../../src/components/layout', () => ( {
	AppShell: ( { children, activeTab, onTabChange } ) => (
		<div data-testid="app-shell">
			<nav>
				<button onClick={ () => onTabChange( 'rules' ) }>Rules Tab</button>
				<button onClick={ () => onTabChange( 'settings' ) }>
					Settings Tab
				</button>
			</nav>
			<div>Active Tab: { activeTab }</div>
			{ children }
		</div>
	),
} ) );

describe( 'App', () => {
	it( 'renders without crashing', () => {
		render( <App /> );
		expect( screen.getByTestId( 'app-shell' ) ).toBeInTheDocument();
	} );

	it( 'renders with rules tab active by default', () => {
		render( <App /> );
		expect( screen.getByText( /Active Tab: rules/i ) ).toBeInTheDocument();
		expect( screen.getByTestId( 'rules-section' ) ).toBeInTheDocument();
	} );

	it( 'switches to settings tab when clicked', () => {
		render( <App /> );

		const settingsTab = screen.getByText( 'Settings Tab' );
		fireEvent.click( settingsTab );

		expect( screen.getByText( /Active Tab: settings/i ) ).toBeInTheDocument();
		expect( screen.getByTestId( 'settings-section' ) ).toBeInTheDocument();
	} );

	it( 'switches back to rules tab when clicked', () => {
		render( <App /> );

		// Switch to settings
		const settingsTab = screen.getByText( 'Settings Tab' );
		fireEvent.click( settingsTab );
		expect( screen.getByTestId( 'settings-section' ) ).toBeInTheDocument();

		// Switch back to rules
		const rulesTab = screen.getByText( 'Rules Tab' );
		fireEvent.click( rulesTab );
		expect( screen.getByTestId( 'rules-section' ) ).toBeInTheDocument();
	} );

	it( 'renders notice list component', () => {
		render( <App /> );
		expect( screen.getByTestId( 'notice-list' ) ).toBeInTheDocument();
	} );

	it( 'opens rule editor modal when add rule is clicked', () => {
		render( <App /> );

		const addButton = screen.getByText( 'Add Rule' );
		fireEvent.click( addButton );

		expect( screen.getByTestId( 'rule-editor-modal' ) ).toBeInTheDocument();
	} );

	it( 'closes rule editor modal when close is clicked', () => {
		render( <App /> );

		// Open modal
		const addButton = screen.getByText( 'Add Rule' );
		fireEvent.click( addButton );
		expect( screen.getByTestId( 'rule-editor-modal' ) ).toBeInTheDocument();

		// Close modal
		const closeButton = screen.getByText( 'Close' );
		fireEvent.click( closeButton );
		expect(
			screen.queryByTestId( 'rule-editor-modal' )
		).not.toBeInTheDocument();
	} );

	it( 'editor modal is not visible by default', () => {
		render( <App /> );
		expect(
			screen.queryByTestId( 'rule-editor-modal' )
		).not.toBeInTheDocument();
	} );

	it( 'import modal is not visible by default', () => {
		render( <App /> );
		expect( screen.queryByTestId( 'import-modal' ) ).not.toBeInTheDocument();
	} );

	it( 'hides rules section when settings tab is active', () => {
		render( <App /> );

		const settingsTab = screen.getByText( 'Settings Tab' );
		fireEvent.click( settingsTab );

		expect(
			screen.queryByTestId( 'rules-section' )
		).not.toBeInTheDocument();
	} );

	it( 'hides settings section when rules tab is active', () => {
		render( <App /> );

		// Should be on rules tab by default
		expect(
			screen.queryByTestId( 'settings-section' )
		).not.toBeInTheDocument();
		expect( screen.getByTestId( 'rules-section' ) ).toBeInTheDocument();
	} );

	it( 'maintains tab state when modals are opened and closed', () => {
		render( <App /> );

		// Switch to settings tab
		const settingsTab = screen.getByText( 'Settings Tab' );
		fireEvent.click( settingsTab );
		expect( screen.getByTestId( 'settings-section' ) ).toBeInTheDocument();

		// Switch back to rules and open modal
		const rulesTab = screen.getByText( 'Rules Tab' );
		fireEvent.click( rulesTab );

		const addButton = screen.getByText( 'Add Rule' );
		fireEvent.click( addButton );
		expect( screen.getByTestId( 'rule-editor-modal' ) ).toBeInTheDocument();

		// Tab should still be rules
		expect( screen.getByText( /Active Tab: rules/i ) ).toBeInTheDocument();

		// Close modal
		const closeButton = screen.getByText( 'Close' );
		fireEvent.click( closeButton );

		// Should still be on rules tab
		expect( screen.getByText( /Active Tab: rules/i ) ).toBeInTheDocument();
	} );
} );
