/* eslint-env jest */

/**
 * External dependencies
 */
import { act, createElement, useRef } from 'react';
import { createRoot } from 'react-dom/client';

/**
 * Internal dependencies
 */
import useClientWidth from '../use-client-width';

const ORIGINAL_RESIZE_OBSERVER = window.ResizeObserver;

let container;
let root;
let observers;
let elementWidth;
let reportedWidth;

/**
 * A `ResizeObserver` that never fires by itself, so a test decides when the observed element resized.
 *
 * @since 3.9.5
 */
class FakeResizeObserver {
	constructor(callback) {
		this.callback = callback;
		this.elements = [];
		this.disconnected = false;
		observers.push(this);
	}

	observe(element) {
		this.elements.push(element);
	}

	disconnect() {
		this.disconnected = true;
	}
}

/**
 * Renders the hook against a plain div and records the width it reports.
 *
 * @param {Object} props           The component props.
 * @param {string} props.dependent A value the hook re-measures on, as the block's alignment is.
 *
 * @since 3.9.5
 *
 * @return {Object} A React element wrapping the div the hook measures.
 */
function Probe({ dependent }) {
	const ref = useRef(null);
	reportedWidth = useClientWidth(ref, [dependent]);

	return createElement('div', { ref });
}

beforeEach(() => {
	global.IS_REACT_ACT_ENVIRONMENT = true;
	observers = [];
	elementWidth = 0;
	reportedWidth = undefined;
	window.ResizeObserver = FakeResizeObserver;
	Object.defineProperty(HTMLElement.prototype, 'clientWidth', {
		configurable: true,
		get: () => elementWidth,
	});
	container = document.createElement('div');
	document.body.appendChild(container);
	root = createRoot(container);
});

afterEach(() => {
	act(() => root.unmount());
	container.remove();
	if (undefined === ORIGINAL_RESIZE_OBSERVER) {
		delete window.ResizeObserver;
	} else {
		window.ResizeObserver = ORIGINAL_RESIZE_OBSERVER;
	}
	// `clientWidth` is defined on Element.prototype, so deleting the test's own property restores it.
	delete HTMLElement.prototype.clientWidth;
	delete global.IS_REACT_ACT_ENVIRONMENT;
});

describe('useClientWidth', () => {
	/**
	 * A saved post's block can mount before the editor canvas applies its content width, so the width
	 * measured on mount is stale. The element changes size without the window resizing, and the hook
	 * has to follow it.
	 *
	 * @return {void}
	 */
	it('follows the element when it resizes without a window resize', () => {
		const mountedWidth = 1120;
		const settledWidth = 645;
		elementWidth = mountedWidth;

		act(() => root.render(createElement(Probe, { dependent: 'none' })));
		expect(reportedWidth).toBe(mountedWidth);
		expect(observers).toHaveLength(1);

		elementWidth = settledWidth;
		act(() => observers[0].callback());

		expect(reportedWidth).toBe(settledWidth);
	});

	/**
	 * The observer watches the element the hook measures, not the page.
	 *
	 * @return {void}
	 */
	it('observes the measured element', () => {
		act(() => root.render(createElement(Probe, { dependent: 'none' })));

		expect(observers[0].elements).toEqual([container.firstChild]);
	});

	/**
	 * A leaked observer would keep calling into a component that is gone.
	 *
	 * @return {void}
	 */
	it('stops observing when the component unmounts', () => {
		act(() => root.render(createElement(Probe, { dependent: 'none' })));
		act(() => root.render(null));

		expect(observers[0].disconnected).toBe(true);
	});

	/**
	 * The block's alignment is a dependency, so changing it measures again.
	 *
	 * @return {void}
	 */
	it('measures again when a dependency changes', () => {
		const firstWidth = 800;
		const secondWidth = 500;
		elementWidth = firstWidth;
		act(() => root.render(createElement(Probe, { dependent: 'left' })));
		expect(reportedWidth).toBe(firstWidth);

		elementWidth = secondWidth;
		act(() => root.render(createElement(Probe, { dependent: 'wide' })));

		expect(reportedWidth).toBe(secondWidth);
	});

	/**
	 * Without a `ResizeObserver` the hook still measures on mount and must not throw.
	 *
	 * @return {void}
	 */
	it('still measures on mount when the browser has no ResizeObserver', () => {
		const mountedWidth = 700;
		delete window.ResizeObserver;
		elementWidth = mountedWidth;

		act(() => root.render(createElement(Probe, { dependent: 'none' })));

		expect(reportedWidth).toBe(mountedWidth);
	});
});
