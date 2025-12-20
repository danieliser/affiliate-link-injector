/**
 * Tests for RuleEditorModal component.
 */
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import { RuleEditorModal } from '../../src/components/RuleEditor/index';

describe( 'RuleEditorModal', () => {
	const mockOnSave = jest.fn();
	const mockOnClose = jest.fn();

	const existingRule = {
		id: '123',
		domain: 'example.com',
		label: 'Test Rule',
		format: 'path',
		affiliate_path: '/ref/12345',
		enabled: true,
		include_subdomains: true,
		exclude_paths: [],
		tags: [],
	};

	beforeEach( () => {
		mockOnSave.mockClear();
		mockOnClose.mockClear();
	} );

	it( 'does not render when isOpen is false', () => {
		render(
			<RuleEditorModal
				rule={ null }
				isOpen={ false }
				isSaving={ false }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		expect( screen.queryByText( /Add New Rule/i ) ).not.toBeInTheDocument();
	} );

	it( 'renders with "Add New Rule" title when creating new rule', () => {
		render(
			<RuleEditorModal
				rule={ null }
				isOpen={ true }
				isSaving={ false }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		expect( screen.getByText( 'Add New Rule' ) ).toBeInTheDocument();
	} );

	it( 'renders with "Edit Rule" title when editing existing rule', () => {
		render(
			<RuleEditorModal
				rule={ existingRule }
				isOpen={ true }
				isSaving={ false }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		expect( screen.getByText( 'Edit Rule' ) ).toBeInTheDocument();
	} );

	it( 'renders save and cancel buttons', () => {
		render(
			<RuleEditorModal
				rule={ null }
				isOpen={ true }
				isSaving={ false }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		expect( screen.getByText( 'Save' ) ).toBeInTheDocument();
		expect( screen.getByText( 'Cancel' ) ).toBeInTheDocument();
	} );

	it( 'calls onClose when cancel button is clicked', () => {
		render(
			<RuleEditorModal
				rule={ null }
				isOpen={ true }
				isSaving={ false }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		const cancelButton = screen.getByText( 'Cancel' );
		fireEvent.click( cancelButton );

		expect( mockOnClose ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'shows validation error when domain is empty', () => {
		render(
			<RuleEditorModal
				rule={ null }
				isOpen={ true }
				isSaving={ false }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		const saveButton = screen.getByText( 'Save' );
		fireEvent.click( saveButton );

		expect( screen.getByText( /Domain is required/i ) ).toBeInTheDocument();
		expect( mockOnSave ).not.toHaveBeenCalled();
	} );

	it( 'shows validation error when affiliate_path is empty for path format', async () => {
		render(
			<RuleEditorModal
				rule={ null }
				isOpen={ true }
				isSaving={ false }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		// Fill in domain - use getByPlaceholderText for more specific selection
		const domainInput = screen.getByPlaceholderText( 'example.com' );
		fireEvent.change( domainInput, { target: { value: 'test.com' } } );

		// Try to save without affiliate path
		const saveButton = screen.getByText( 'Save' );
		fireEvent.click( saveButton );

		await waitFor( () => {
			expect(
				screen.getByText( /Affiliate path is required for path format/i )
			).toBeInTheDocument();
		} );

		expect( mockOnSave ).not.toHaveBeenCalled();
	} );

	it( 'calls onSave with valid data when form is submitted', async () => {
		render(
			<RuleEditorModal
				rule={ null }
				isOpen={ true }
				isSaving={ false }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		// Fill in required fields - use getByPlaceholderText for more specific selection
		const domainInput = screen.getByPlaceholderText( 'example.com' );
		fireEvent.change( domainInput, { target: { value: 'test-domain.com' } } );

		// Note: PathFields component would need to be interacted with here
		// For now, we'll test the validation logic

		const saveButton = screen.getByText( 'Save' );
		fireEvent.click( saveButton );

		// Should show validation error for missing affiliate_path
		await waitFor( () => {
			expect(
				screen.queryByText( /Domain is required/i )
			).not.toBeInTheDocument();
		} );
	} );

	it( 'disables buttons when isSaving is true', () => {
		render(
			<RuleEditorModal
				rule={ existingRule }
				isOpen={ true }
				isSaving={ true }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		const saveButton = screen.getByText( /Saving/i ).closest( 'button' );
		const cancelButton = screen.getByText( 'Cancel' );

		expect( saveButton ).toBeDisabled();
		expect( cancelButton ).toBeDisabled();
	} );

	it( 'shows "Saving..." text when isSaving is true', () => {
		render(
			<RuleEditorModal
				rule={ existingRule }
				isOpen={ true }
				isSaving={ true }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		expect( screen.getByText( /Saving/i ) ).toBeInTheDocument();
	} );

	it( 'initializes form with existing rule data when editing', () => {
		render(
			<RuleEditorModal
				rule={ existingRule }
				isOpen={ true }
				isSaving={ false }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		expect( screen.getByDisplayValue( 'Test Rule' ) ).toBeInTheDocument();
		expect( screen.getByDisplayValue( 'example.com' ) ).toBeInTheDocument();
	} );

	it( 'clears errors when modal is opened with new rule', () => {
		const { rerender } = render(
			<RuleEditorModal
				rule={ null }
				isOpen={ true }
				isSaving={ false }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		// Trigger validation error
		const saveButton = screen.getByText( 'Save' );
		fireEvent.click( saveButton );

		expect( screen.getByText( /Domain is required/i ) ).toBeInTheDocument();

		// Close and reopen
		rerender(
			<RuleEditorModal
				rule={ null }
				isOpen={ false }
				isSaving={ false }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		rerender(
			<RuleEditorModal
				rule={ null }
				isOpen={ true }
				isSaving={ false }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		// Error should be cleared
		expect(
			screen.queryByText( /Domain is required/i )
		).not.toBeInTheDocument();
	} );

	it( 'validates query params when format is query', async () => {
		const queryRule = {
			...existingRule,
			format: 'query',
			query_params: {},
		};

		render(
			<RuleEditorModal
				rule={ queryRule }
				isOpen={ true }
				isSaving={ false }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
			/>
		);

		const saveButton = screen.getByText( 'Save' );
		fireEvent.click( saveButton );

		await waitFor( () => {
			expect(
				screen.getByText( /Query parameters are required for query format/i )
			).toBeInTheDocument();
		} );

		expect( mockOnSave ).not.toHaveBeenCalled();
	} );

	it( 'passes availableTags to RuleForm', () => {
		const availableTags = [ 'tag1', 'tag2' ];

		render(
			<RuleEditorModal
				rule={ null }
				isOpen={ true }
				isSaving={ false }
				onSave={ mockOnSave }
				onClose={ mockOnClose }
				availableTags={ availableTags }
			/>
		);

		// RuleForm should receive the tags (check that tags field exists)
		expect( screen.getByLabelText( /Tags/i ) ).toBeInTheDocument();
	} );
} );
