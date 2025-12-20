/**
 * App Shell - Main application wrapper with header and navigation.
 */
import { useState } from '@wordpress/element';
import { AppHeader } from './AppHeader';

/**
 * Main application shell wrapper.
 *
 * @param {Object}   props             Component props.
 * @param {Object}   props.children    Child components.
 * @param {string}   props.activeTab   Currently active tab.
 * @param {Function} props.onTabChange Callback when tab changes.
 * @return {JSX.Element} App shell component.
 */
export function AppShell( { children, activeTab = 'rules', onTabChange } ) {
	return (
		<div className="ali-app">
			<AppHeader activeTab={ activeTab } onTabChange={ onTabChange } />
			<div className="ali-app-content">{ children }</div>
		</div>
	);
}
