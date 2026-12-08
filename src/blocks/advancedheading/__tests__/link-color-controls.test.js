/* eslint-env jest */
/**
 * @since 3.9.3
 */

/**
 * External dependencies
 */
import { act, createElement } from 'react';
import { createRoot } from 'react-dom/client';

/**
 * Internal dependencies
 */
import { LinkColorControls } from '../link-color-controls';

/*
 * The stand-in records the props `LinkColorControls` hands each color control, keyed by label, so a test
 * asserts on the wiring (the groups, the writes) without rendering the real popover.
 */
const mockControls = {};

jest.mock('../../../token-controls', () => ({
	ColorControl: (props) => {
		mockControls[props.label] = props;

		return <div data-testid={props.label} />;
	},
}));

jest.mock('../../../extension/design-tokens/components/EditorColorControlGroup', () => ({
	EditorColorControlGroup: ({ children }) => <div>{children}</div>,
}));

jest.mock('../../../extension/design-tokens/color-literal', () => ({
	resolveColorLiteral: jest.fn(),
}));

jest.mock('@wordpress/i18n', () => ({
	__: (text) => text,
}));

const GROUPS = [
	{
		id: 'library',
		label: 'Library',
		swatches: [
			{
				id: 'semantic.color.accent',
				label: 'Accent',
				value: '',
				alias: '{semantic.color.accent}',
			},
		],
	},
];

let container;
let root;

beforeEach(() => {
	global.IS_REACT_ACT_ENVIRONMENT = true;
	container = document.createElement('div');
	document.body.appendChild(container);
	root = createRoot(container);
	Object.keys(mockControls).forEach((key) => delete mockControls[key]);
});

afterEach(() => {
	act(() => root.unmount());
	container.remove();
	delete global.IS_REACT_ACT_ENVIRONMENT;
});

/**
 * Render the component and return the `setAttributes` spy it writes through.
 *
 * @param {Object} props The component props, merged over the defaults.
 *
 * @since 3.9.3
 *
 * @return {jest.Mock} The `setAttributes` spy the component writes through.
 */
function render(props = {}) {
	const setAttributes = jest.fn();

	act(() =>
		root.render(
			createElement(LinkColorControls, {
				linkColor: '',
				linkHoverColor: '',
				colorGroups: GROUPS,
				setAttributes,
				...props,
			})
		)
	);

	return setAttributes;
}

describe('LinkColorControls', () => {
	/**
	 * Both link fields list the Style Library groups the block's Color field lists, which is the bug:
	 * the old picker only knew the editor palette.
	 *
	 * @return {void}
	 */
	it('gives Link Color and Hover Color the same Style Library groups', () => {
		render();

		expect(mockControls['Link Color'].groups).toBe(GROUPS);
		expect(mockControls['Hover Color'].groups).toBe(GROUPS);
	});

	/**
	 * A picked Style Library color is stored as its alias, so the link follows later edits to that
	 * color, and each field writes its own attribute.
	 *
	 * @return {void}
	 */
	it('stores a picked alias in the attribute of the field it was picked in', () => {
		const setAttributes = render();

		act(() => mockControls['Link Color'].onPick('{semantic.color.accent}'));
		act(() => mockControls['Hover Color'].onPick('{semantic.color.accent}'));

		expect(setAttributes).toHaveBeenNthCalledWith(1, { linkColor: '{semantic.color.accent}' });
		expect(setAttributes).toHaveBeenNthCalledWith(2, { linkHoverColor: '{semantic.color.accent}' });
	});

	/**
	 * A custom value is stored raw, not as an alias, so it does not follow the Style Library.
	 *
	 * @return {void}
	 */
	it('stores a custom value as a literal', () => {
		const setAttributes = render();

		act(() => mockControls['Link Color'].onCustom('#3182CE'));
		act(() => mockControls['Hover Color'].onCustom('#2B6CB0'));

		expect(setAttributes).toHaveBeenNthCalledWith(1, { linkColor: '#3182CE' });
		expect(setAttributes).toHaveBeenNthCalledWith(2, { linkHoverColor: '#2B6CB0' });
	});

	/**
	 * Clearing one field leaves the other field's attribute untouched.
	 *
	 * @return {void}
	 */
	it('clears only the field that was cleared', () => {
		const setAttributes = render({ linkColor: '#3182CE', linkHoverColor: '#2B6CB0' });

		act(() => mockControls['Hover Color'].onClear());

		expect(setAttributes).toHaveBeenCalledTimes(1);
		expect(setAttributes).toHaveBeenCalledWith({ linkHoverColor: '' });
	});

	/**
	 * Values already stored by an older version (a hex, or a legacy `paletteN` slug) reach the control
	 * unchanged. This pins the pass-through only, not how the control paints a `paletteN` slug.
	 *
	 * @return {void}
	 */
	it('passes an existing stored value to the control unchanged', () => {
		render({ linkColor: 'palette3', linkHoverColor: '#2B6CB0' });

		expect(mockControls['Link Color'].value).toBe('palette3');
		expect(mockControls['Hover Color'].value).toBe('#2B6CB0');
	});

	/**
	 * An unset attribute reaches the control as an empty string, never `undefined`.
	 *
	 * @return {void}
	 */
	it('passes an empty string for an unset value', () => {
		render({ linkColor: undefined, linkHoverColor: undefined });

		expect(mockControls['Link Color'].value).toBe('');
		expect(mockControls['Hover Color'].value).toBe('');
	});
});
