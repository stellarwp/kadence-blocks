/* eslint-env jest */
// cSpell:ignore msgbox
/**
 * Tests for the Advanced Form block front-end script's redirect after a submit.
 */
const SCRIPT = '../kb-advanced-form-block.js';

/**
 * Render an Advanced Form, load the script, submit it, and answer the request with a successful response.
 *
 * @param {string} redirect The redirect the server sends back.
 *
 * @since TBD
 *
 * @return {Promise<Object>} The replace spy and the location object that was replaced for the test.
 */
async function submitWithRedirect(redirect) {
	document.body.innerHTML = `
		<form class="kb-advanced-form">
			<input type="text" name="field" data-type="text" data-required="yes" value="Jane" />
			<button type="submit" class="kb-adv-form-submit-button">Submit</button>
		</form>`;

	window.kb_adv_form_params = { ajaxurl: '/wp-admin/admin-ajax.php' };
	window.fetch = jest.fn(() =>
		Promise.resolve({
			status: 200,
			json: () =>
				Promise.resolve({
					success: true,
					redirect,
					html: '<div class="kb-adv-form-message kb-adv-form-success">Thanks</div>',
				}),
		})
	);

	const original = window.location;
	const replace = jest.fn();
	delete window.location;
	window.location = { href: 'http://localhost/', replace };
	jest.isolateModules(() => require(SCRIPT));

	document.querySelector('form').dispatchEvent(new Event('submit', { cancelable: true }));
	await new Promise((resolve) => setTimeout(resolve, 0));

	return { replace, original };
}

describe('kb-advanced-form-block redirect', () => {
	let original;

	afterEach(() => {
		window.location = original;
		delete window.kadenceAdvancedForm;
		delete window.kb_adv_form_params;
	});

	it.each([
		['https', 'https://example.test/thanks/'],
		['another site', 'http://other.example.test/page?x=1#y'],
		['path from the site root', '/thank-you/'],
		['path without a leading slash', 'thank-you/'],
	])('sends the visitor to an allowed redirect: %s', async (name, redirect) => {
		const result = await submitWithRedirect(redirect);
		original = result.original;

		expect(result.replace).toHaveBeenCalledWith(redirect);
	});

	it.each([
		['javascript', 'javascript:alert(1)'],
		['mixed case javascript', 'JaVaScRiPt:alert(1)'],
		['javascript with a tab in the scheme', 'java\tscript:alert(1)'],
		['javascript after a space', '  javascript:alert(1)'],
		['data', 'data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg=='],
		['vbscript', 'vbscript:msgbox(1)'],
	])('ignores a redirect that is not a web page: %s', async (name, redirect) => {
		const result = await submitWithRedirect(redirect);
		original = result.original;

		expect(result.replace).not.toHaveBeenCalled();
		expect(document.querySelector('.kb-adv-form-success')).not.toBeNull();
	});
});
