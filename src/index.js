/**
 * Affiliate Link Injector - Admin UI Entry Point
 *
 * This is the main entry point for the React-based admin settings page.
 */
import { createRoot } from '@wordpress/element';
import { App } from './App';

// Import styles (will be extracted by wp-scripts build).
import './styles/admin.scss';

/**
 * Initialize the application when DOM is ready.
 */
document.addEventListener( 'DOMContentLoaded', () => {
	const container = document.getElementById( 'ali-app-root' );

	if ( container ) {
		const root = createRoot( container );
		root.render( <App /> );
	}
} );
