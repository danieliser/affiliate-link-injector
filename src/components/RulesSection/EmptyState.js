/**
 * Empty state component when no rules exist.
 */
import { Button } from '@wordpress/components';

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Display empty state with call to action.
 *
 * @param {Object}   props           Component props.
 * @param {Function} props.onAddRule Callback to add first rule.
 * @return {JSX.Element} Empty state component.
 */
export function EmptyState( { onAddRule } ) {
	return (
		<div className="ali-empty-state">
			<div className="ali-empty-state__icon">
				<span className="dashicons dashicons-admin-links"></span>
			</div>
			<h3>{ i18n?.noRules || 'No rules configured yet.' }</h3>
			<p>
				Create your first affiliate link rule to automatically add tracking parameters to outbound links.
			</p>
			<Button variant="primary" onClick={ onAddRule }>
				{ i18n?.addNewRule || 'Add New Rule' }
			</Button>
		</div>
	);
}
