/**
 * Card - Container component for grouped content.
 */

/**
 * Card container with optional header.
 *
 * @param {Object}      props           Component props.
 * @param {string}      props.title     Optional card header title.
 * @param {string}      props.icon      Optional dashicon class name.
 * @param {JSX.Element} props.actions   Optional header actions.
 * @param {boolean}     props.flush     If true, removes body padding.
 * @param {string}      props.className Additional CSS classes.
 * @param {JSX.Element} props.children  Card content.
 * @return {JSX.Element} Card component.
 */
export function Card( {
	title,
	icon,
	actions,
	flush = false,
	className = '',
	children,
} ) {
	const cardClasses = [
		'ali-card',
		flush && 'ali-card--flush',
		className,
	]
		.filter( Boolean )
		.join( ' ' );

	return (
		<div className={ cardClasses }>
			{ title && (
				<div className="ali-card__header">
					<h3 className="ali-card__header-title">
						{ icon && (
							<span
								className={ `dashicons ${ icon }` }
								aria-hidden="true"
							/>
						) }
						{ title }
					</h3>
					{ actions && (
						<div className="ali-card__header-actions">
							{ actions }
						</div>
					) }
				</div>
			) }
			<div className="ali-card__body">{ children }</div>
		</div>
	);
}
