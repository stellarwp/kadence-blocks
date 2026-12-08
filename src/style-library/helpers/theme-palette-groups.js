/**
 * The active theme's palette as a color control's `groups` prop, for the Style Library pickers.
 *
 * The block editor builds its theme group from block-editor settings, which the Style Library screen does
 * not have, so the server localizes the palette to `kadenceStyleLibraryParams.themePalette` instead. Each
 * entry already carries the value a pick stores: a token alias on the Kadence theme in its classic mode,
 * otherwise a reference to the theme color's CSS variable, so a picked color follows later theme edits.
 */

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Read the theme palette the server localized, or an empty list when there is none.
 *
 * @since 3.9.3
 *
 * @return {Array<{slug: string, name: string, color: string, value: string}>} The theme palette entries.
 */
export function getThemePalette() {
	const palette = window.kadenceStyleLibraryParams?.themePalette;

	return Array.isArray(palette) ? palette : [];
}

/**
 * Map the theme palette to the color control's "Theme" group.
 *
 * @param {Array<{slug: string, name: string, color: string, value: string}>} palette The theme palette entries.
 *
 * @since 3.9.3
 *
 * @return {Array} `[{ id, label, swatches: [{ id, label, value, alias }] }]`, or `[]` when the palette is empty.
 */
export function mapThemePaletteToColorControlGroups(palette) {
	if (!Array.isArray(palette) || !palette.length) {
		return [];
	}

	return [
		{
			id: 'theme',
			label: __('Theme', 'kadence-blocks'),
			swatches: palette.map((entry) => ({
				id: `theme:${entry.slug}`,
				label: entry.name,
				value: entry.color,
				alias: entry.value,
				// A stored CSS variable reference has no token behind it, so the swatch has to match it by value.
				fixed: true,
			})),
		},
	];
}
