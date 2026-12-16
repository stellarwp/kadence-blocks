/**
 * WordPress dependencies
 */
import { useState, useEffect } from '@wordpress/element';

/**
 * Tracks the width of the element a ref points at.
 *
 * The width is measured on mount, when a dependency changes, and when the element or its window
 * resizes. A saved post's block can mount before the editor canvas applies its content width, so
 * the mount measurement can be stale until the element's own size changes.
 *
 * @param {Object} ref          The ref of the element to measure.
 * @param {Array}  dependencies Values that trigger a new measurement when they change.
 *
 * @since 3.9.5 Follows the element's own size with a ResizeObserver, not only the window's.
 *
 * @return {number|undefined} The element's client width, undefined until it has been measured.
 */
export default function useClientWidth(ref, dependencies) {
	const [clientWidth, setClientWidth] = useState();

	function calculateClientWidth() {
		setClientWidth(ref.current.clientWidth);
	}

	useEffect(calculateClientWidth, dependencies);
	useEffect(() => {
		const { defaultView } = ref.current.ownerDocument;
		/*
		 * Not `useResizeObserver` from `@wordpress/compose`: it needs a listener element rendered inside
		 * the measured one, and this hook measures a ref it does not own. The observer also has to come
		 * from the element's own window, because the editor canvas is an iframe.
		 */
		const observer = defaultView.ResizeObserver ? new defaultView.ResizeObserver(calculateClientWidth) : null;

		defaultView.addEventListener('resize', calculateClientWidth);
		observer?.observe(ref.current);

		return () => {
			defaultView.removeEventListener('resize', calculateClientWidth);
			observer?.disconnect();
		};
	}, []);

	return clientWidth;
}
