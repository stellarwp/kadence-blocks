/* eslint-env jest */
/**
 * Tests for the header height the Advanced Header exports to --kb-header-height.
 */
const SCRIPT = '../kb-header-block.js';

/* The breakpoints the plugin localizes as kadenceHeaderConfig. */
const BREAKPOINTS = { desktop: 1024, tablet: 768 };

const TRANSPARENT_EVERYWHERE =
	'data-transparent="1" data-transparent-tablet="1" data-transparent-mobile="1" data-auto-transparent-spacing="1"';

let resizeObservers;
let windowListeners;

/**
 * Render a header with a desktop and a tablet container, and the element under it, then load the header script.
 *
 * Only the container the viewport shows has a height, as on the front end where the other
 * one is display:none. An inline display set by the script (custom mobile breakpoint) wins
 * over the stylesheet's breakpoint, as it does in a browser.
 *
 * @param {number} viewportWidth   The window width while the script loads.
 * @param {Object} heights         The height of each container when it is shown. Change it later to simulate a resize.
 * @param {number} heights.desktop The desktop container height.
 * @param {number} heights.tablet  The tablet container height.
 * @param {string} dataAttributes  The header's data attributes.
 *
 * @since TBD
 *
 * @return {Object} The header's desktop and tablet containers, and the padding last applied to the element under it.
 */
function loadHeader(viewportWidth, heights, dataAttributes = TRANSPARENT_EVERYWHERE) {
	document.body.innerHTML =
		`<header class="wp-block-kadence-header" ${dataAttributes}>` +
		'<div class="wp-block-kadence-header-desktop"></div>' +
		'<div class="wp-block-kadence-header-tablet"></div>' +
		'</header>' +
		'<main></main>';

	const desktop = document.querySelector('.wp-block-kadence-header-desktop');
	const tablet = document.querySelector('.wp-block-kadence-header-tablet');
	/**
	 * Whether a header container is shown at the current window width.
	 *
	 * @param {Object} container The header container element.
	 * @param {string} size      The size the container serves: 'desktop' or 'tablet'.
	 *
	 * @since TBD
	 *
	 * @return {boolean} True when the container is visible.
	 */
	const isShown = (container, size) => {
		if (container.style.display) {
			return 'none' !== container.style.display;
		}

		return size === (window.innerWidth > BREAKPOINTS.desktop ? 'desktop' : 'tablet');
	};
	Object.defineProperty(desktop, 'clientHeight', {
		get: () => (isShown(desktop, 'desktop') ? heights.desktop : 0),
	});
	Object.defineProperty(tablet, 'clientHeight', {
		get: () => (isShown(tablet, 'tablet') ? heights.tablet : 0),
	});

	/* jsdom drops `var()` values set through style.paddingTop, so record what the script sets. */
	const padding = { value: null };
	Object.defineProperty(document.querySelector('main').style, 'paddingTop', {
		configurable: true,
		get: () => padding.value,
		set: (value) => {
			padding.value = value;
		},
	});

	window.innerWidth = viewportWidth;
	jest.isolateModules(() => require(SCRIPT));

	return { desktop, tablet, padding };
}

/**
 * Find the ResizeObserver that watches both header containers.
 *
 * @param {Object} containers         The header's containers.
 * @param {Object} containers.desktop The desktop container.
 * @param {Object} containers.tablet  The tablet container.
 *
 * @since TBD
 *
 * @return {Object} The mocked observer, with the callback the script registered.
 */
function containerObserver({ desktop, tablet }) {
	return resizeObservers.find((o) => o.targets.includes(desktop) && o.targets.includes(tablet));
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

beforeEach(() => {
	resizeObservers = [];
	global.kadenceHeaderConfig = { breakPoints: BREAKPOINTS };
	global.ResizeObserver = jest.fn((callback) => {
		const observer = { callback, targets: [], observe: jest.fn((target) => observer.targets.push(target)) };
		resizeObservers.push(observer);

		return observer;
	});
	document.documentElement.style.removeProperty('--kb-header-height');
	Object.defineProperty(window, 'scrollY', { configurable: true, value: 0 });

	/* Each test loads a new header; drop the window listeners the previous ones left behind. */
	windowListeners = [];
	const addEventListener = window.addEventListener.bind(window);
	jest.spyOn(window, 'addEventListener').mockImplementation((...args) => {
		windowListeners.push(args);
		addEventListener(...args);
	});
});

afterEach(() => {
	window.addEventListener.mockRestore();
	windowListeners.forEach(([type, listener, options]) => window.removeEventListener(type, listener, options));
});

describe('kb-header-block header height export', () => {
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
		const header = loadHeader(1280, { desktop: 48, tablet: 64 });

		window.innerWidth = 800;
		containerObserver(header).callback([]);

		expect(exportedHeight()).toBe('64px');
	});

	it('keeps the exported height while a scrolled transparent sticky header shrinks', () => {
		const heights = { desktop: 80, tablet: 64 };
		const header = loadHeader(1280, heights, `${TRANSPARENT_EVERYWHERE} data-sticky="1" data-shrink-main="1"`);

		Object.defineProperty(window, 'scrollY', { configurable: true, value: 60 });
		heights.desktop = 40;
		containerObserver(header).callback([]);

		expect(exportedHeight()).toBe('80px');
	});

	it('follows the height of a transparent header that grows without crossing a breakpoint', () => {
		const heights = { desktop: 48, tablet: 64 };
		const header = loadHeader(1280, heights);

		heights.desktop = 72;
		containerObserver(header).callback([]);

		expect(exportedHeight()).toBe('72px');
	});

	it('follows the height of a header that is not transparent at the active size', () => {
		const heights = { desktop: 80, tablet: 64 };
		const header = loadHeader(1280, heights, 'data-transparent-tablet="1"');

		heights.desktop = 40;
		containerObserver(header).callback([]);

		expect(exportedHeight()).toBe('40px');
	});

	it('measures the visible container on load when a custom mobile breakpoint is above the viewport', () => {
		loadHeader(1100, { desktop: 48, tablet: 64 }, `${TRANSPARENT_EVERYWHERE} data-mobile-breakpoint="1200"`);

		expect(exportedHeight()).toBe('64px');
	});
});

describe('kb-header-block auto transparent spacing', () => {
	const DESKTOP_ONLY = 'data-transparent="1" data-auto-transparent-spacing="1"';

	it.each([
		['desktop', 1280],
		['tablet', 800],
		['mobile', 375],
	])('pads the element under a header transparent on every size on %s', (size, width) => {
		const { padding } = loadHeader(width, { desktop: 48, tablet: 64 });

		expect(padding.value).toBe('var(--kb-header-height)');
	});

	it('pads the element under a desktop-only transparent header on desktop', () => {
		const { padding } = loadHeader(1280, { desktop: 48, tablet: 64 }, DESKTOP_ONLY);

		expect(padding.value).toBe('var(--kb-header-height)');
	});

	it.each([
		['tablet', 800],
		['mobile', 375],
	])('does not pad the element under a desktop-only transparent header on %s', (size, width) => {
		const { padding } = loadHeader(width, { desktop: 48, tablet: 64 }, DESKTOP_ONLY);

		expect(padding.value).toBe('');
	});

	it('updates the padding of a desktop-only transparent header when the viewport crosses the breakpoint', () => {
		const header = loadHeader(1280, { desktop: 48, tablet: 64 }, DESKTOP_ONLY);
		const observer = containerObserver(header);

		window.innerWidth = 800;
		window.dispatchEvent(new Event('resize'));
		observer.callback([]);
		const onTablet = header.padding.value;

		window.innerWidth = 1280;
		window.dispatchEvent(new Event('resize'));
		observer.callback([]);

		expect(onTablet).toBe('');
		expect(header.padding.value).toBe('var(--kb-header-height)');
	});

	/*
	 * The stylesheet applies the tablet transparent styles from 720px, while the script's tablet
	 * size starts at 768px; 750 and 700 sit on either side of 720 inside that gap.
	 */
	const DESKTOP_AND_TABLET = 'data-transparent="1" data-transparent-tablet="1" data-auto-transparent-spacing="1"';

	it('pads the element under a header the stylesheet makes transparent between 720px and 768px', () => {
		const { padding } = loadHeader(750, { desktop: 48, tablet: 64 }, DESKTOP_AND_TABLET);

		expect(padding.value).toBe('var(--kb-header-height)');
	});

	it('removes the padding when the viewport narrows below 720px into a size that is not transparent', () => {
		const header = loadHeader(750, { desktop: 48, tablet: 64 }, DESKTOP_AND_TABLET);

		window.innerWidth = 700;
		window.dispatchEvent(new Event('resize'));

		expect(header.padding.value).toBe('');
	});
});
