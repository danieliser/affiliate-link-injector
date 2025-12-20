/**
 * Notice list component for displaying notifications.
 */
import { Notice } from '@wordpress/components';

/**
 * Display a list of notices.
 *
 * @param {Object}   props              Component props.
 * @param {Array}    props.notices      Array of notice objects.
 * @param {Function} props.onRemove     Callback when notice is dismissed.
 * @return {JSX.Element} Notice list.
 */
export function NoticeList( { notices, onRemove } ) {
	if ( ! notices.length ) {
		return null;
	}

	return (
		<div className="ali-notice-list">
			{ notices.map( ( notice ) => (
				<Notice
					key={ notice.id }
					status={ notice.type }
					onRemove={ () => onRemove( notice.id ) }
					isDismissible
				>
					{ notice.message }
				</Notice>
			) ) }
		</div>
	);
}
