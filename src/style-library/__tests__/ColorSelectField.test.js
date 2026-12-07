/* eslint-env jest */
/**
 * External dependencies
 */
import { act, createElement } from 'react';
import { createRoot } from 'react-dom/client';

/**
 * Internal dependencies
 */
import { ColorSelectField } from '../components/molecules/fields/ColorSelectField';
import { resolveLiteral, toControlValue, toStoredValue } from '../helpers/color-values';
import { getDesignTokensFeed, resolvedTokenValue } from '../helpers/tokens';

const NAMESPACE = 'kb-design-tokens/v1';
const SLUG = 'default';

const LISTING = {
	defaultId: 'default',
	currentId: 'default',
	userCreated: [],
	palettes: [
		{
			id: 'default',
			label: 'Default',
			groups: [
				{
					id: 'accent',
					label: 'Accent',
					swatches: [{ token: 'semantic.color.accent.main', label: 'Main', $value: '#3182ce' }],
				},
			],
		},
		{
			id: 'sunset',
			label: 'Sunset',
			groups: [],
		},
	],
};

// A factory, not automock: `helpers/tokens.js` reaches the localized feed, and this test only
// cares about the namespace/slug the field hands the store selector.
jest.mock('../helpers/tokens', () => ({
	getDesignTokensFeed: jest.fn(),
	resolvedTokenValue: jest.fn(),
}));

let capturedProps = null;

// Captures the props `ColorControl` receives rather than rendering the real control (already
// covered by `ColorControl.test.js`) — this test is only about the adapter's own bridging.
jest.mock('../../token-controls', () => ({
	ColorControl: (props) => {
		capturedProps = props;
		return null;
	},
	isTokenId: (value) =>
		typeof value === 'string' && (value.startsWith('primitive.') || value.startsWith('semantic.')),
	mapPaletteToColorControlGroups: (palette) =>
		palette
			? palette.groups.map((group) => ({
					id: group.id,
					label: group.label,
					swatches: group.swatches.map((swatch) => ({
						id: swatch.token,
						label: swatch.label,
						value: swatch.$value,
						alias: `{${swatch.token}}`,
					})),
				}))
			: [],
}));

const mockGetPaletteListing = jest.fn();

jest.mock('@wordpress/data', () => ({
	useSelect: (fn) => fn(() => ({ getPaletteListing: mockGetPaletteListing })),
}));

beforeEach(() => {
	jest.clearAllMocks();
	capturedProps = null;
	mockGetPaletteListing.mockReturnValue(LISTING);
	getDesignTokensFeed.mockReturnValue({ slug: SLUG, rest: { namespace: NAMESPACE } });
	resolvedTokenValue.mockImplementation((id) => (id === 'semantic.color.button-text' ? '#ffffff' : ''));
	global.IS_REACT_ACT_ENVIRONMENT = true;
});

afterEach(() => {
	delete global.IS_REACT_ACT_ENVIRONMENT;
});

/**
 * Render `ColorSelectField` with the given props.
 *
 * @param {Object} props The component props.
 *
 * @since 3.8.0
 *
 * @return {void}
 */
function render(props = {}) {
	const container = document.createElement('div');
	document.body.appendChild(container);
	const root = createRoot(container);

	act(() =>
		root.render(
			createElement(ColorSelectField, {
				field: { label: 'Text' },
				value: '',
				onChange: jest.fn(),
				...props,
			})
		)
	);

	act(() => root.unmount());
	container.remove();
}

describe('ColorSelectField gradient chip', () => {
	const GRADIENT = 'linear-gradient(135deg,#000 0%,#fff 100%)';

	/**
	 * Render the field and keep it mounted so the DOM can be read, then unmount.
	 *
	 * @param {Object} props The component props.
	 *
	 * @since 3.8.0
	 *
	 * @return {string} The rendered markup.
	 */
	function renderMarkup(props) {
		const container = document.createElement('div');
		document.body.appendChild(container);
		const root = createRoot(container);

		act(() =>
			root.render(
				createElement(ColorSelectField, {
					field: { label: 'Background' },
					value: '',
					onChange: jest.fn(),
					...props,
				})
			)
		);

		const html = container.innerHTML;

		act(() => root.unmount());
		container.remove();

		return html;
	}

	/**
	 * A gradient default renders as a gradient chip in the control's place, not as a black swatch.
	 *
	 * @return {void}
	 */
	it('renders a read-only gradient chip when the row falls back to a gradient', () => {
		const html = renderMarkup({ field: { label: 'Background', defaultValue: GRADIENT } });

		expect(html).toContain('kadence-blocks-style-library__gradient-chip');
		expect(html).toContain('From theme');
		expect(capturedProps).toBeNull();
	});

	/**
	 * A gradient the row itself stores is a saved override, so it keeps the color control (which can
	 * change or clear it) instead of the read-only chip.
	 *
	 * @return {void}
	 */
	it('keeps the color control for a stored gradient value', () => {
		const html = renderMarkup({ value: GRADIENT });

		expect(html).not.toContain('kadence-blocks-style-library__gradient-chip');
		expect(capturedProps.value).toBe(GRADIENT);
	});

	/**
	 * A stored gradient stays editable even when the row would fall back to a gradient once cleared.
	 *
	 * @return {void}
	 */
	it('keeps the color control for a stored gradient over a gradient default', () => {
		const onChange = jest.fn();
		const html = renderMarkup({
			field: { label: 'Background', defaultValue: 'linear-gradient(90deg,#111 0%,#222 100%)' },
			value: GRADIENT,
			onChange,
		});

		expect(html).not.toContain('kadence-blocks-style-library__gradient-chip');
		expect(capturedProps.value).toBe(GRADIENT);

		capturedProps.onClear();

		expect(onChange).toHaveBeenCalledWith('');
	});

	/**
	 * A solid default keeps the color control.
	 *
	 * @return {void}
	 */
	it('keeps the color control for a solid default', () => {
		const html = renderMarkup({ field: { label: 'Background', defaultValue: '#2B6CB0' } });

		expect(html).not.toContain('kadence-blocks-style-library__gradient-chip');
		expect(capturedProps.defaultValue).toBe('#2B6CB0');
	});
});

describe('toControlValue', () => {
	it('wraps a bare token id into the bracket alias ColorControl expects', () => {
		expect(toControlValue('semantic.color.accent.main')).toBe('{semantic.color.accent.main}');
		expect(toControlValue('primitive.color.brand.primary')).toBe('{primitive.color.brand.primary}');
	});

	it('passes a raw literal through unchanged', () => {
		expect(toControlValue('#3182ce')).toBe('#3182ce');
	});

	it('reads an unset value as unset', () => {
		expect(toControlValue('')).toBe('');
		expect(toControlValue(undefined)).toBe('');
	});
});

describe('toStoredValue', () => {
	it('unwraps a bracket alias back to the bare id this field stores', () => {
		expect(toStoredValue('{semantic.color.accent.main}')).toBe('semantic.color.accent.main');
	});

	/**
	 * A theme color's CSS variable reference is stored as it is, not trimmed like a bracket alias.
	 *
	 * @return {void}
	 */
	it('keeps a CSS variable reference unchanged', () => {
		expect(toStoredValue('var(--wp--preset--color--theme-palette1)')).toBe(
			'var(--wp--preset--color--theme-palette1)'
		);
	});
});

describe('resolveLiteral', () => {
	it("reads an entry's own resolved value with no CSS-variable lookup", () => {
		expect(resolveLiteral({ value: '#3182ce' })).toBe('#3182ce');
	});
});

describe('ColorSelectField', () => {
	/**
	 * The field reads the store's palette listing for the feed's namespace/slug and maps the row
	 * whose id matches `listing.currentId` — the site's active palette — never the row a sibling
	 * screen happens to be editing.
	 *
	 * @return {void}
	 */
	it("passes the active palette's groups, not any other row", () => {
		render();

		expect(capturedProps.groups).toEqual([
			{
				id: 'accent',
				label: 'Accent',
				swatches: [
					{
						id: 'semantic.color.accent.main',
						label: 'Main',
						value: '#3182ce',
						alias: '{semantic.color.accent.main}',
					},
				],
			},
		]);
	});

	/**
	 * A bare stored token id arrives at `ColorControl` as a bracket alias.
	 *
	 * @return {void}
	 */
	it('bridges a bare stored token id into a bracket alias', () => {
		render({ value: 'semantic.color.accent.main' });

		expect(capturedProps.value).toBe('{semantic.color.accent.main}');
	});

	/**
	 * A stored raw literal arrives at `ColorControl` unchanged.
	 *
	 * @return {void}
	 */
	it('passes a stored literal through unchanged', () => {
		render({ value: '#3182ce' });

		expect(capturedProps.value).toBe('#3182ce');
	});

	/**
	 * Picking a token writes the bare id back, not the bracket alias `ColorControl` hands it.
	 *
	 * @return {void}
	 */
	it('writes a picked alias back as a bare token id', () => {
		const onChange = jest.fn();

		render({ onChange });
		capturedProps.onPick('{semantic.color.accent.main}');

		expect(onChange).toHaveBeenCalledWith('semantic.color.accent.main');
	});

	/**
	 * A Custom-tab pick writes its literal straight through, with no id translation.
	 *
	 * @return {void}
	 */
	it('writes a custom literal through unchanged', () => {
		const onChange = jest.fn();

		render({ onChange });
		capturedProps.onCustom('#ff0000');

		expect(onChange).toHaveBeenCalledWith('#ff0000');
	});

	/**
	 * `field.readOnly` makes the control non-interactive, matching every other read-only field.
	 *
	 * @return {void}
	 */
	it('disables the control when the field is read-only', () => {
		render({ field: { label: 'Text', readOnly: true } });

		expect(capturedProps.disabled).toBe(true);
	});

	/**
	 * The Style Library page carries no token CSS variables, so the control gets the library's
	 * resolved literals to paint an alias the palette groups do not list.
	 *
	 * @return {void}
	 */
	it('hands the control the library resolver for aliases outside the palette', () => {
		render({ value: 'semantic.color.button-text' });

		expect(capturedProps.resolveAlias).toBe(resolvedTokenValue);
		expect(capturedProps.resolveAlias('semantic.color.button-text')).toBe('#ffffff');
		expect(capturedProps.resolveAlias('semantic.color.nowhere')).toBe('');
	});

	/**
	 * A field default is bridged through the same bare-id-to-alias translation the value uses, so the
	 * control can show it muted when the row stores nothing.
	 *
	 * @return {void}
	 */
	it('bridges a bare token id default into a bracket alias', () => {
		render({ field: { label: 'Text', defaultValue: 'semantic.color.button-text' }, value: '' });

		expect(capturedProps.defaultValue).toBe('{semantic.color.button-text}');
	});

	/**
	 * A field with no default passes an empty default, so the control shows its bare unset state.
	 *
	 * @return {void}
	 */
	it('passes an empty default when the field declares none', () => {
		render({ value: '' });

		expect(capturedProps.defaultValue).toBe('');
	});

	/**
	 * Clear writes the row back to unset, so a picked color can return to the default the row shows
	 * muted. Without it a preset row that no binding indicator resets has no way back to empty.
	 *
	 * @return {void}
	 */
	it('clears the row back to unset', () => {
		const onChange = jest.fn();

		render({ value: 'semantic.color.accent.main', onChange });
		capturedProps.onClear();

		expect(onChange).toHaveBeenCalledWith('');
	});
});

describe('ColorSelectField theme palette', () => {
	const THEME_PALETTE = [
		{
			slug: 'theme-palette1',
			name: 'Accent',
			color: '#3182ce',
			value: 'var(--wp--preset--color--theme-palette1)',
		},
		{
			slug: 'theme-palette2',
			name: 'Accent - alt',
			color: '#2b6cb0',
			value: '{primitive.color.brand.secondary}',
		},
	];

	afterEach(() => {
		delete window.kadenceStyleLibraryParams;
	});

	/**
	 * The theme's palette is offered as a leading "Theme" group, ahead of the Style Library groups.
	 *
	 * @return {void}
	 */
	it('lists the theme palette as the first group', () => {
		window.kadenceStyleLibraryParams = { themePalette: THEME_PALETTE };

		render();

		expect(capturedProps.groups.map((group) => group.id)).toEqual(['theme', 'accent']);
		expect(capturedProps.groups[0].swatches).toEqual([
			{
				id: 'theme:theme-palette1',
				label: 'Accent',
				value: '#3182ce',
				alias: 'var(--wp--preset--color--theme-palette1)',
				fixed: true,
			},
			{
				id: 'theme:theme-palette2',
				label: 'Accent - alt',
				value: '#2b6cb0',
				alias: '{primitive.color.brand.secondary}',
				fixed: true,
			},
		]);
	});

	/**
	 * Picking a theme color that tracks the theme writes its CSS variable reference, so the color follows
	 * later theme edits.
	 *
	 * @return {void}
	 */
	it('writes a picked theme color reference unchanged', () => {
		window.kadenceStyleLibraryParams = { themePalette: THEME_PALETTE };
		const onChange = jest.fn();

		render({ onChange });
		capturedProps.onPick(capturedProps.groups[0].swatches[0].alias);

		expect(onChange).toHaveBeenCalledWith('var(--wp--preset--color--theme-palette1)');
	});

	/**
	 * Picking a theme color that a library token owns writes the bare token id, like any library pick.
	 *
	 * @return {void}
	 */
	it('writes a picked token-backed theme color as a bare token id', () => {
		window.kadenceStyleLibraryParams = { themePalette: THEME_PALETTE };
		const onChange = jest.fn();

		render({ onChange });
		capturedProps.onPick(capturedProps.groups[0].swatches[1].alias);

		expect(onChange).toHaveBeenCalledWith('primitive.color.brand.secondary');
	});

	/**
	 * A stored theme color reference reaches the control as it is, so the matching swatch shows as selected.
	 *
	 * @return {void}
	 */
	it('passes a stored theme color reference through unchanged', () => {
		window.kadenceStyleLibraryParams = { themePalette: THEME_PALETTE };

		render({ value: 'var(--wp--preset--color--theme-palette1)' });

		expect(capturedProps.value).toBe('var(--wp--preset--color--theme-palette1)');
	});

	/**
	 * With no localized theme palette the picker lists only the Style Library groups.
	 *
	 * @return {void}
	 */
	it.each([
		['the global is missing', undefined],
		['the palette is empty', { themePalette: [] }],
		['the palette is not a list', { themePalette: 'nope' }],
	])('lists only the Style Library groups when %s', (_name, params) => {
		window.kadenceStyleLibraryParams = params;

		render();

		expect(capturedProps.groups.map((group) => group.id)).toEqual(['accent']);
	});
});
