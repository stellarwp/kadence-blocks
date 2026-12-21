/* eslint-env jest */
// cSpell:ignore grecaptcha msgbox
/**
 * Tests for the classic Form block front-end script's reCAPTCHA v3 token handling.
 */
const SCRIPT = '../kb-form-block.js';

/**
 * Render a classic form, load the script, and capture outgoing requests.
 *
 * @param {Object|undefined} grecaptcha The grecaptcha mock, or undefined for none.
 * @param {string}           tokenField The hidden token field markup.
 *
 * @since 3.9.3
 *
 * @return {Object} The form and the list of sent request bodies.
 */
function setup(
	grecaptcha,
	tokenField = '<input type="hidden" name="recaptcha_response" class="kb_recaptcha_response kb_recaptcha_1" value="stale-token" />'
) {
	document.body.innerHTML = `
		<form class="kb-form">
			<input type="text" name="kb_field_0" data-type="text" data-required="yes" value="Jane" />
			${tokenField}
			<button type="submit" class="kb-forms-submit">Submit</button>
		</form>`;

	const sent = [];
	window.XMLHttpRequest = jest.fn().mockImplementation(() => ({
		open: jest.fn(),
		setRequestHeader: jest.fn(),
		send(body) {
			sent.push(new URLSearchParams(body));
		},
	}));
	window.kadence_blocks_form_params = {
		ajaxurl: '/wp-admin/admin-ajax.php',
		nonce: 'nonce',
		recaptcha_site_key: 'site-key',
	};
	if (grecaptcha) {
		window.grecaptcha = grecaptcha;
	}
	jest.isolateModules(() => require(SCRIPT));

	return { form: document.querySelector('form'), sent };
}

/**
 * Submit a form and let pending promises settle.
 *
 * @param {HTMLFormElement} form The form to submit.
 *
 * @since 3.9.3
 *
 * @return {Promise} Resolves once the submit handler has finished.
 */
async function submit(form) {
	form.dispatchEvent(new Event('submit', { cancelable: true }));
	await new Promise((resolve) => setTimeout(resolve, 0));
}

describe('kb-form-block reCAPTCHA v3', () => {
	afterEach(() => {
		delete window.kadenceForm;
		delete window.grecaptcha;
		delete window.kadence_blocks_form_params;
	});

	it('requests a fresh token at submit time and sends it', async () => {
		const grecaptcha = {
			ready: jest.fn((callback) => callback()),
			execute: jest.fn(() => Promise.resolve('fresh-token')),
		};
		const { form, sent } = setup(grecaptcha);

		await submit(form);

		expect(grecaptcha.execute).toHaveBeenCalledWith('site-key', { action: 'kb_form' });
		expect(sent).toHaveLength(1);
		expect(sent[0].get('recaptcha_response')).toBe('fresh-token');
	});

	it('refreshes the id-only token field from older saved forms', async () => {
		const grecaptcha = {
			ready: jest.fn((callback) => callback()),
			execute: jest.fn(() => Promise.resolve('fresh-token')),
		};
		const { form, sent } = setup(
			grecaptcha,
			'<input type="hidden" name="recaptcha_response" id="kb_recaptcha_response" value="stale-token" />'
		);

		await submit(form);

		expect(sent[0].get('recaptcha_response')).toBe('fresh-token');
	});

	it('gets a new token for each submission', async () => {
		let count = 0;
		const grecaptcha = {
			ready: jest.fn((callback) => callback()),
			execute: jest.fn(() => Promise.resolve('token-' + ++count)),
		};
		const { form, sent } = setup(grecaptcha);

		await submit(form);
		form.querySelector('.kb-forms-submit').removeAttribute('disabled');
		await submit(form);

		expect(sent.map((body) => body.get('recaptcha_response'))).toEqual(['token-1', 'token-2']);
	});

	it('falls back to the existing token when execute fails', async () => {
		const grecaptcha = {
			ready: jest.fn((callback) => callback()),
			execute: jest.fn(() => Promise.reject(new Error('network'))),
		};
		const { form, sent } = setup(grecaptcha);

		await submit(form);

		expect(sent).toHaveLength(1);
		expect(sent[0].get('recaptcha_response')).toBe('stale-token');
	});

	it('sends the existing token when reCAPTCHA never answers', async () => {
		jest.useFakeTimers();
		const grecaptcha = {
			ready: jest.fn((callback) => callback()),
			execute: jest.fn(() => new Promise(() => {})),
		};
		const { form, sent } = setup(grecaptcha);

		form.dispatchEvent(new Event('submit', { cancelable: true }));
		await jest.advanceTimersByTimeAsync(5000);
		jest.useRealTimers();

		expect(sent).toHaveLength(1);
		expect(sent[0].get('recaptcha_response')).toBe('stale-token');
	});

	it('skips the refresh for forms without a v3 token field', async () => {
		const grecaptcha = {
			ready: jest.fn((callback) => callback()),
			execute: jest.fn(() => Promise.resolve('fresh-token')),
		};
		const { form, sent } = setup(grecaptcha, '');

		await submit(form);

		expect(grecaptcha.execute).not.toHaveBeenCalled();
		expect(sent).toHaveLength(1);
		expect(sent[0].has('recaptcha_response')).toBe(false);
	});

	it('submits without reCAPTCHA when the library is not loaded', async () => {
		const { form, sent } = setup();

		await submit(form);

		expect(sent).toHaveLength(1);
		expect(sent[0].get('recaptcha_response')).toBe('stale-token');
	});

	it('does not call reCAPTCHA when validation fails', async () => {
		const grecaptcha = {
			ready: jest.fn((callback) => callback()),
			execute: jest.fn(() => Promise.resolve('fresh-token')),
		};
		const { form, sent } = setup(grecaptcha);
		form.querySelector('[name="kb_field_0"]').value = '';

		await submit(form);

		expect(grecaptcha.execute).not.toHaveBeenCalled();
		expect(sent).toHaveLength(0);
	});
});

/**
 * Render a classic form, load the script, submit it, and answer the request with a successful response.
 *
 * @param {string} redirect The redirect the server sends back.
 *
 * @since TBD
 *
 * @return {Promise<Object>} The location object that was replaced for the test.
 */
async function submitWithRedirect(redirect) {
	document.body.innerHTML = `
		<form class="kb-form">
			<input type="text" name="kb_field_0" data-type="text" data-required="yes" value="Jane" />
			<button type="submit" class="kb-forms-submit">Submit</button>
		</form>`;

	window.XMLHttpRequest = jest.fn().mockImplementation(() => {
		const request = {
			open: jest.fn(),
			setRequestHeader: jest.fn(),
			send() {
				request.status = 200;
				request.response = JSON.stringify({
					success: true,
					redirect,
					html: '<div class="kadence-blocks-form-message kadence-blocks-form-success">Thanks</div>',
				});
				request.onload();
			},
		};
		return request;
	});
	window.kadence_blocks_form_params = { ajaxurl: '/wp-admin/admin-ajax.php', nonce: 'nonce' };

	const original = window.location;
	delete window.location;
	const placeholder = { href: 'http://localhost/' };
	window.location = placeholder;
	jest.isolateModules(() => require(SCRIPT));

	await submit(document.querySelector('form'));

	return { placeholder, original };
}

describe('kb-form-block redirect', () => {
	let original;

	afterEach(() => {
		window.location = original;
		delete window.kadenceForm;
		delete window.kadence_blocks_form_params;
	});

	it.each([
		['https', 'https://example.test/thanks/'],
		['another site', 'http://other.example.test/page?x=1#y'],
		['path from the site root', '/thank-you/'],
		['path without a leading slash', 'thank-you/'],
	])('sends the visitor to an allowed redirect: %s', async (name, redirect) => {
		const result = await submitWithRedirect(redirect);
		original = result.original;

		expect(window.location).toBe(redirect);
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

		expect(window.location).toBe(result.placeholder);
		expect(document.querySelector('.kadence-blocks-form-success')).not.toBeNull();
	});
});
