/**
 * Tests for RuleForm component.
 */
import { render, screen, fireEvent } from '@testing-library/react';
import { RuleForm } from '../../src/components/RuleEditor/RuleForm';

describe( 'RuleForm', () => {
	const defaultRule = {
		domain: 'example.com',
		label: 'Test Rule',
		format: 'path',
		affiliate_path: '/ref/12345',
		enabled: true,
		include_subdomains: true,
		exclude_paths: [ '/cart', '/checkout' ],
		tags: [ 'affiliate', 'test' ],
	};

	const mockOnChange = jest.fn();

	beforeEach( () => {
		mockOnChange.mockClear();
	} );

	it( 'renders all form fields', () => {
		render( <RuleForm rule={ defaultRule } onChange={ mockOnChange } /> );

		// Check main fields are present using placeholder or text content
		expect( screen.getByPlaceholderText( 'My Affiliate Program' ) ).toBeInTheDocument(); // Label
		expect( screen.getByPlaceholderText( 'example.com' ) ).toBeInTheDocument(); // Domain
		expect( screen.getByText( 'Path' ) ).toBeInTheDocument(); // Format select option
		expect( screen.getByLabelText( /Include Subdomains/i ) ).toBeInTheDocument();
		expect( screen.getByLabelText( /Enabled/i ) ).toBeInTheDocument();
		expect( screen.getByPlaceholderText( /\/cart/ ) ).toBeInTheDocument(); // Exclude Paths
		expect( screen.getByLabelText( /Tags/i ) ).toBeInTheDocument();
	} );

	it( 'displays current rule values', () => {
		render( <RuleForm rule={ defaultRule } onChange={ mockOnChange } /> );

		expect( screen.getByDisplayValue( 'Test Rule' ) ).toBeInTheDocument();
		expect( screen.getByDisplayValue( 'example.com' ) ).toBeInTheDocument();
		// Exclude paths textarea - check for individual path values in the document
		const excludePathsTextarea = screen.getByPlaceholderText( /\/cart/ );
		expect( excludePathsTextarea ).toHaveValue( '/cart\n/checkout' );
	} );

	it( 'calls onChange when label is updated', () => {
		render( <RuleForm rule={ defaultRule } onChange={ mockOnChange } /> );

		const labelInput = screen.getByLabelText( /Label/i );
		fireEvent.change( labelInput, { target: { value: 'Updated Label' } } );

		expect( mockOnChange ).toHaveBeenCalledWith( {
			...defaultRule,
			label: 'Updated Label',
		} );
	} );

	it( 'calls onChange when domain is updated', () => {
		render( <RuleForm rule={ defaultRule } onChange={ mockOnChange } /> );

		const domainInput = screen.getByDisplayValue( 'example.com' );
		fireEvent.change( domainInput, { target: { value: 'newdomain.com' } } );

		expect( mockOnChange ).toHaveBeenCalledWith( {
			...defaultRule,
			domain: 'newdomain.com',
		} );
	} );

	it( 'calls onChange when format is changed', () => {
		render( <RuleForm rule={ defaultRule } onChange={ mockOnChange } /> );

		const formatSelect = screen.getByLabelText( /Format/i );
		fireEvent.change( formatSelect, { target: { value: 'query' } } );

		expect( mockOnChange ).toHaveBeenCalledWith( {
			...defaultRule,
			format: 'query',
		} );
	} );

	it( 'calls onChange when enabled toggle is clicked', () => {
		render( <RuleForm rule={ defaultRule } onChange={ mockOnChange } /> );

		const enabledToggle = screen.getByLabelText( /Enabled/i );
		fireEvent.click( enabledToggle );

		expect( mockOnChange ).toHaveBeenCalledWith( {
			...defaultRule,
			enabled: false,
		} );
	} );

	it( 'calls onChange when include_subdomains toggle is clicked', () => {
		render( <RuleForm rule={ defaultRule } onChange={ mockOnChange } /> );

		const subdomainsToggle = screen.getByLabelText( /Include Subdomains/i );
		fireEvent.click( subdomainsToggle );

		expect( mockOnChange ).toHaveBeenCalledWith( {
			...defaultRule,
			include_subdomains: false,
		} );
	} );

	it( 'parses exclude paths from textarea correctly', () => {
		render( <RuleForm rule={ defaultRule } onChange={ mockOnChange } /> );

		const excludePathsTextarea = screen.getByLabelText( /Exclude Paths/i );
		fireEvent.change( excludePathsTextarea, {
			target: { value: '/new-path-1\n/new-path-2\n/new-path-3' },
		} );

		expect( mockOnChange ).toHaveBeenCalledWith( {
			...defaultRule,
			exclude_paths: [ '/new-path-1', '/new-path-2', '/new-path-3' ],
		} );
	} );

	it( 'handles comma-separated exclude paths', () => {
		render( <RuleForm rule={ defaultRule } onChange={ mockOnChange } /> );

		const excludePathsTextarea = screen.getByLabelText( /Exclude Paths/i );
		fireEvent.change( excludePathsTextarea, {
			target: { value: '/path1, /path2, /path3' },
		} );

		expect( mockOnChange ).toHaveBeenCalledWith( {
			...defaultRule,
			exclude_paths: [ '/path1', '/path2', '/path3' ],
		} );
	} );

	it( 'filters out empty lines in exclude paths', () => {
		render( <RuleForm rule={ defaultRule } onChange={ mockOnChange } /> );

		const excludePathsTextarea = screen.getByLabelText( /Exclude Paths/i );
		fireEvent.change( excludePathsTextarea, {
			target: { value: '/path1\n\n\n/path2\n  \n/path3' },
		} );

		expect( mockOnChange ).toHaveBeenCalledWith( {
			...defaultRule,
			exclude_paths: [ '/path1', '/path2', '/path3' ],
		} );
	} );

	it( 'shows PathFields when format is path', () => {
		render(
			<RuleForm
				rule={ { ...defaultRule, format: 'path' } }
				onChange={ mockOnChange }
			/>
		);

		// PathFields component should be rendered - check for affiliate path placeholder
		expect( screen.getByPlaceholderText( 'ref/123' ) ).toBeInTheDocument();
		// Path format should show affiliate path value
		expect( screen.getByDisplayValue( '/ref/12345' ) ).toBeInTheDocument();
	} );

	it( 'shows QueryFields when format is query', () => {
		render(
			<RuleForm
				rule={ { ...defaultRule, format: 'query', query_params: { ref: '123' } } }
				onChange={ mockOnChange }
			/>
		);

		// QueryFields component should be rendered - check for query params placeholder
		expect( screen.getByPlaceholderText( 'ref=123&source=plugin' ) ).toBeInTheDocument();
		// Query format should show the formatted query params
		expect( screen.getByDisplayValue( 'ref=123' ) ).toBeInTheDocument();
	} );

	it( 'renders with empty rule', () => {
		const emptyRule = {
			domain: '',
			label: '',
			format: 'path',
		};

		render( <RuleForm rule={ emptyRule } onChange={ mockOnChange } /> );

		// Use placeholder to find the inputs when they have empty values
		expect( screen.getByPlaceholderText( 'My Affiliate Program' ) ).toHaveValue( '' );
		expect( screen.getByPlaceholderText( 'example.com' ) ).toHaveValue( '' );
	} );

	it( 'renders with availableTags prop', () => {
		const availableTags = [ 'tag1', 'tag2', 'tag3' ];

		render(
			<RuleForm
				rule={ defaultRule }
				onChange={ mockOnChange }
				availableTags={ availableTags }
			/>
		);

		// Tags field should be present
		expect( screen.getByLabelText( /Tags/i ) ).toBeInTheDocument();
	} );
} );
