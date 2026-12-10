/* eslint-env jest */
/**
 * Tests for the header height the Advanced Header exports to --kb-header-height.
 */
const SCRIPT = '../kb-header-block.js';

/* The breakpoints the plugin localizes as kadenceHeaderConfig. */
const BREAKPOINTS = { desktop: 1024, tablet: 768 };

let resizeObservers;

/**
 * Render a header with a desktop and a tablet container and load the header script.
 *
 * Only the container the viewport shows has a height, as on the front end where the other
 * one is display:none.
 *
 * @param {number} viewportWidth   The window width while the script loads.
 * @param {Object} heights         The height of each container when it is shown.
 * @param {number} heights.desktop The desktop container height.
 * @param {number} heights.tablet  The tablet container height.
 *
 * @since TBD
 *
 * @return {Object} The header's desktop and tablet containers.
 */
function loadHeader(viewportWidth, heights) {
	document.body.innerHTML =
		'<header class="wp-block-kadence-header" data-transparent="1" data-transparent-tablet="1" data-transparent-mobile="1" data-auto-transparent-spacing="1">' +
		'<div class="wp-block-kadence-header-desktop"></div>' +
		'<div class="wp-block-kadence-header-tablet"></div>' +
		'</header>';

	const desktop = document.querySelector('.wp-block-kadence-header-desktop');
	const tablet = document.querySelector('.wp-block-kadence-header-tablet');
	const shown = () => (window.innerWidth > BREAKPOINTS.desktop ? 'desktop' : 'tablet');
	Object.defineProperty(desktop, 'clientHeight', {
		get: () => ('desktop' === shown() ? heights.desktop : 0),
	});
	Object.defineProperty(tablet, 'clientHeight', {
		get: () => ('tablet' === shown() ? heights.tablet : 0),
	});

	window.innerWidth = viewportWidth;
	jest.isolateModules(() => require(SCRIPT));

	return { desktop, tablet };
}

/**
 * Read --kb-header-height from the document element, where the front end reads it.
 *
 * @since TBD
 *
 * @return {string} The value of --kb-header-height on the root element.
 */
function exportedHeight() {
	return document.documentElement.style.getPropertyValue('--kb-header-height');
}

describe('kb-header-block header height export', () => {
	beforeEach(() => {
		resizeObservers = [];
		global.kadenceHeaderConfig = { breakPoints: BREAKPOINTS };
		global.ResizeObserver = jest.fn((callback) => {
			const observer = { callback, targets: [], observe: jest.fn((target) => observer.targets.push(target)) };
			resizeObservers.push(observer);

			return observer;
		});
		document.documentElement.style.removeProperty('--kb-header-height');
	});

	it('exports the desktop container height on a desktop viewport', () => {
		loadHeader(1280, { desktop: 48, tablet: 64 });

		expect(exportedHeight()).toBe('48px');
	});

	it.each([
		['tablet', 800],
		['mobile', 375],
	])('exports the tablet container height on a %s viewport without sticky or a mobile breakpoint', (size, width) => {
		loadHeader(width, { desktop: 48, tablet: 64 });

		expect(exportedHeight()).toBe('64px');
	});

	it('updates the height when the viewport crosses the desktop breakpoint', () => {
		const { desktop, tablet } = loadHeader(1280, { desktop: 48, tablet: 64 });
		const observer = resizeObservers.find((o) => o.targets.includes(desktop) && o.targets.includes(tablet));

		window.innerWidth = 800;
		observer.callback([]);

		expect(exportedHeight()).toBe('64px');
	});
});
