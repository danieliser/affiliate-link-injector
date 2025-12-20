# Jest Testing for Affiliate Link Injector

This directory contains JavaScript/React unit tests using Jest and React Testing Library.

## Running Tests

```bash
# Run all tests once
npm run test:js

# Run tests in watch mode (re-runs on file changes)
npm run test:js:watch

# Run tests with coverage report
npm run test:js -- --coverage
```

## Test Structure

- `setup.js` - Global test setup, runs before all tests
- `__mocks__/` - Mock files for CSS/assets
- `*.test.js` - Test files for components

## Test Files

### RuleForm.test.js
Tests the RuleForm component:
- Form field rendering
- Field value updates
- onChange callbacks
- Validation display
- Format switching (path vs query)
- Exclude paths parsing

### RuleEditorModal.test.js
Tests the RuleEditorModal component:
- Modal open/close behavior
- Create vs edit modes
- Form validation
- Save/cancel actions
- Loading states
- Error display

### App.test.js
Tests the main App component:
- Tab switching (Rules vs Settings)
- Basic rendering
- Modal state management
- Component integration

## Writing New Tests

Follow the existing patterns:

```javascript
import { render, screen, fireEvent } from '@testing-library/react';
import { MyComponent } from '../../src/components/MyComponent';

describe( 'MyComponent', () => {
  it( 'renders correctly', () => {
    render( <MyComponent /> );
    expect( screen.getByText( 'Expected Text' ) ).toBeInTheDocument();
  } );

  it( 'handles user interaction', () => {
    const mockHandler = jest.fn();
    render( <MyComponent onClick={ mockHandler } /> );

    fireEvent.click( screen.getByRole( 'button' ) );
    expect( mockHandler ).toHaveBeenCalled();
  } );
} );
```

## Test Utilities

### @testing-library/react
- `render()` - Render components
- `screen` - Query rendered elements
- `fireEvent` - Simulate user interactions
- `waitFor()` - Wait for async updates

### @testing-library/jest-dom
Custom matchers:
- `toBeInTheDocument()`
- `toHaveValue()`
- `toBeDisabled()`
- `toHaveTextContent()`

## Mocking

### Global Mocks (setup.js)
- `window.affiliateLinkAdmin` - Plugin global data
- `window.wp.apiFetch` - WordPress API fetch

### Component Mocks
See App.test.js for examples of mocking child components.

### Hook Mocks
```javascript
jest.mock( '../../src/hooks/useRules', () => ({
  useRules: () => ({
    rules: [],
    // ... mock implementation
  })
}));
```

## Coverage

Coverage reports are generated in `coverage/` directory when running tests with `--coverage` flag.

Target thresholds (configured in jest.config.js):
- Branches: 50%
- Functions: 50%
- Lines: 50%
- Statements: 50%

## Troubleshooting

### Tests fail with "Cannot find module"
Run `npm install` to ensure all dependencies are installed.

### Tests fail with style import errors
Check that `jest.config.js` includes the styleMock mapper.

### Component not rendering
Check that all required props are provided and global mocks are set up in setup.js.

### Async test timeouts
Use `waitFor()` from @testing-library/react for async operations.
