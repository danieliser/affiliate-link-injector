/**
 * App Header - Header bar with branding and navigation.
 */

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Tab configuration.
 */
const TABS = [
	{ id: 'rules', label: 'Rules' },
	{ id: 'settings', label: 'Settings' },
];

/**
 * Application header with branding and tabs.
 *
 * @param {Object}   props             Component props.
 * @param {string}   props.activeTab   Currently active tab ID.
 * @param {Function} props.onTabChange Callback when tab is clicked.
 * @return {JSX.Element} App header component.
 */
export function AppHeader( { activeTab, onTabChange } ) {
	return (
		<header className="ali-app-header">
			<div className="ali-app-header__brand">
				<span className="ali-app-header__logo">
					<span
						className="dashicons dashicons-admin-links"
						aria-hidden="true"
					/>
					{ i18n?.pluginName || 'Affiliate Link Injector' }
				</span>
				<nav className="ali-app-header__nav">
					{ TABS.map( ( tab ) => (
						<button
							key={ tab.id }
							type="button"
							className={ `ali-tab-button ${
								activeTab === tab.id
									? 'ali-tab-button--active'
									: ''
							}` }
							onClick={ () => onTabChange?.( tab.id ) }
							aria-current={ activeTab === tab.id ? 'page' : undefined }
						>
							{ i18n?.[ tab.id ] || tab.label }
						</button>
					) ) }
				</nav>
			</div>
			<div className="ali-app-header__actions">
				{ /* Future: Upgrade to Pro CTA, settings icon, etc. */ }
			</div>
		</header>
	);
}
