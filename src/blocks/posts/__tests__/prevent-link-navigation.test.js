/* eslint-env jest */
import preventLinkNavigation from '../prevent-link-navigation';

/**
 * Builds a post card with the same links the Posts block preview renders.
 *
 * @since 3.9.4
 *
 * @return {HTMLElement} The article element, with its click handler attached.
 */
function renderArticle() {
	const article = document.createElement('article');
	article.innerHTML =
		'<a class="post-thumbnail" href="#"><div><img alt="" /></div></a>' +
		'<h2><a class="title" href="#">Title</a></h2>' +
		'<p class="excerpt">Excerpt</p>';
	article.addEventListener('click', preventLinkNavigation);
	document.body.appendChild(article);
	return article;
}

/**
 * Clicks an element and reports whether the click was left uncancelled.
 *
 * @param {Element} element The element to click.
 *
 * @since 3.9.4
 *
 * @return {boolean} True when the default action was not prevented.
 */
function click(element) {
	return element.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
}

describe('preventLinkNavigation', () => {
	afterEach(() => {
		document.body.innerHTML = '';
	});

	it.each([
		['the featured image link', '.post-thumbnail'],
		['the image inside the link', '.post-thumbnail img'],
		['the title link', '.title'],
	])('prevents navigation when %s is clicked', (name, selector) => {
		const article = renderArticle();

		expect(click(article.querySelector(selector))).toBe(false);
	});

	it('leaves clicks outside a link alone', () => {
		const article = renderArticle();

		expect(click(article.querySelector('.excerpt'))).toBe(true);
	});

	it('lets the click bubble so the block is selected', () => {
		const article = renderArticle();
		const onBlockClick = jest.fn();
		document.body.addEventListener('click', onBlockClick);

		click(article.querySelector('.post-thumbnail'));

		expect(onBlockClick).toHaveBeenCalledTimes(1);
		document.body.removeEventListener('click', onBlockClick);
	});
});
