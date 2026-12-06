/* eslint-env jest */
// cspell:ignore formaction
/**
 * Tests for which attributes the lazy loader restores when an element enters the viewport.
 */
const SCRIPT = '../../../../includes/resources/Optimizer/Lazy_Load/assets/js/lazy-loader/lazy-loader.js';
const HANDLER = 'window.__probe=1';

let enterViewport;

/**
 * Render markup, load the script, and start observing the lazy elements.
 *
 * Captures the observer callback so a test can report elements as visible.
 *
 * @param {string} html The page markup.
 *
 * @since 3.9.2.1
 *
 * @return {HTMLElement[]} The lazy elements found in the markup.
 */
function observeLazyElements(html) {
	document.body.innerHTML = html;
	global.IntersectionObserver = jest.fn((callback) => {
		enterViewport = (elements) => callback(elements.map((target) => ({ isIntersecting: true, target })));

		return { observe: jest.fn(), unobserve: jest.fn() };
	});
	jest.isolateModules(() => {
		const { createLazyLoader } = require(SCRIPT);
		createLazyLoader().observeElements();
	});

	return [...document.querySelectorAll("[data-kadence-lazy-trigger='viewport']")];
}

/**
 * Build a lazy element the way the PHP lazy loaders render it.
 *
 * @param {string} attrs The names listed in the attribute list.
 * @param {string} values The lazy data attributes carrying the deferred values.
 *
 * @since 3.9.2.1
 *
 * @return {string} The element markup.
 */
function lazyElement(attrs, values) {
	return `<div data-kadence-lazy-trigger="viewport" data-kadence-lazy-attrs="${attrs}" ${values}></div>`;
}

describe('lazy-loader', () => {
	afterEach(() => {
		enterViewport = null;
		delete global.IntersectionObserver;
	});

	it('restores class, style and poster from the lazy data attributes', () => {
		const [el] = observeLazyElements(
			'<video class="a" data-kadence-lazy-trigger="viewport" data-kadence-lazy-attrs="class,style,poster" ' +
				'data-kadence-lazy-class="b c" data-kadence-lazy-style="color: red;" ' +
				'data-kadence-lazy-poster="https://example.com/p.jpg"></video>'
		);

		enterViewport([el]);

		expect([...el.classList]).toEqual(['a', 'b', 'c']);
		expect(el.getAttribute('style')).toBe('color: red;');
		expect(el.getAttribute('poster')).toBe('https://example.com/p.jpg');
	});

	it.each(['onerror', 'onclick', 'onmouseover', 'onload', 'src', 'srcset', 'href', 'formaction'])(
		'does not restore the %s attribute because it is not on the allow list',
		(name) => {
			const [el] = observeLazyElements(lazyElement(name, `data-kadence-lazy-${name}="${HANDLER}"`));

			enterViewport([el]);

			expect(el.hasAttribute(name)).toBe(false);
		}
	);

	it('restores the allowed attributes listed alongside a disallowed one', () => {
		const [el] = observeLazyElements(
			lazyElement('onerror,style', `data-kadence-lazy-onerror="${HANDLER}" data-kadence-lazy-style="color: red;"`)
		);

		enterViewport([el]);

		expect(el.hasAttribute('onerror')).toBe(false);
		expect(el.getAttribute('style')).toBe('color: red;');
	});

	it.each([[' style '], ['STYLE'], [' Style']])('normalizes the listed name %j before restoring it', (listed) => {
		const [el] = observeLazyElements(lazyElement(listed, 'data-kadence-lazy-style="color: red;"'));

		enterViewport([el]);

		expect(el.getAttribute('style')).toBe('color: red;');
	});

	it('removes every lazy data attribute after restoring', () => {
		const [el] = observeLazyElements(
			lazyElement('style,onerror', `data-kadence-lazy-style="color: red;" data-kadence-lazy-onerror="${HANDLER}"`)
		);

		enterViewport([el]);

		expect([...el.attributes].some(({ name }) => name.startsWith('data-kadence-lazy'))).toBe(false);
	});

	it('dispatches the lazy loaded event with the restored element', () => {
		const [el] = observeLazyElements(lazyElement('style', 'data-kadence-lazy-style="color: red;"'));
		const listener = jest.fn();
		window.addEventListener('kadence-lazy-loaded', listener);

		enterViewport([el]);
		window.removeEventListener('kadence-lazy-loaded', listener);

		expect(listener).toHaveBeenCalledTimes(1);
		expect(listener.mock.calls[0][0].detail.element).toBe(el);
	});

	it('keeps restoring the other elements in a batch after a blank class value', () => {
		const [first, second] = observeLazyElements(
			lazyElement('class', 'data-kadence-lazy-class="   "') +
				lazyElement('style', 'data-kadence-lazy-style="color: red;"')
		);

		expect(() => enterViewport([first, second])).not.toThrow();
		expect(second.getAttribute('style')).toBe('color: red;');
	});
});
