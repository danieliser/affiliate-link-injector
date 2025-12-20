/**
 * Page Header - Title row with item count and actions.
 */

/**
 * Page header with title, item count, and action buttons.
 *
 * @param {Object}      props          Component props.
 * @param {string}      props.title    Page title.
 * @param {number}      props.count    Optional item count to display.
 * @param {JSX.Element} props.children Action buttons or other content.
 * @return {JSX.Element} Page header component.
 */
export function PageHeader( { title, count, children } ) {
	return (
		<div className="ali-page-header">
			<div className="ali-page-header__title">
				<h1>{ title }</h1>
				{ typeof count === 'number' && (
					<span className="ali-page-header__count">
						{ count } { count === 1 ? 'item' : 'items' }
					</span>
				) }
			</div>
			{ children && (
				<div className="ali-page-header__actions">{ children }</div>
			) }
		</div>
	);
}
