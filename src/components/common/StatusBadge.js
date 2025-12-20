/**
 * Status Badge - Visual status indicator.
 */

const { i18n } = window.affiliateLinkAdmin || {};

/**
 * Status badge component.
 *
 * @param {Object}  props         Component props.
 * @param {boolean} props.enabled Whether the item is enabled.
 * @return {JSX.Element} Status badge component.
 */
export function StatusBadge( { enabled } ) {
	const statusClass = enabled
		? 'ali-status-badge--enabled'
		: 'ali-status-badge--disabled';

	const label = enabled
		? i18n?.enabled || 'Enabled'
		: i18n?.disabled || 'Disabled';

	return <span className={ `ali-status-badge ${ statusClass }` }>{ label }</span>;
}
