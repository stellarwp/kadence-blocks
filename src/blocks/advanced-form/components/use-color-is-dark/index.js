import { colord } from '../../../../style-library/helpers/colord';

function getReadableColor(value, colors) {
	if (typeof value !== 'string') {
		return '';
	}
	let currentColorString = value;
	if (/^palette\d+$/.test(value)) {
		const resolved = window.getComputedStyle(document.documentElement).getPropertyValue(`--global-${value}`).trim();
		const swatch = colors?.find((color) => color?.slug === `theme-${value}` || color?.slug === value);
		currentColorString = resolved || swatch?.color;
	}
	if (typeof currentColorString === 'string' && currentColorString.startsWith('var(')) {
		currentColorString = window
			.getComputedStyle(document.documentElement)
			.getPropertyValue(currentColorString.replace('var(', '').split(',')[0].replace(')', '').trim());
	}
	return currentColorString;
}

/**
 * Resolve a solid input color without guessing while the palette is loading.
 *
 * @param {string} color  Input background.
 * @param {Array}  colors Theme palette.
 *
 * @since TBD
 *
 * @return {boolean|undefined} Darkness, or undefined for unresolved colors.
 */
export function getColorDarkness(color, colors) {
	const readableColor = colord(getReadableColor(color, colors));
	return readableColor.isValid() ? readableColor.isDark() : undefined;
}

/**
 * useColorIsDark is a hook that returns a boolean variable specifying if the Color
 * background is dark or not.
 *
 * @return {boolean} True if the Color background is considered "dark" and false otherwise.
 */
export default function useColorIsDark(color, colors) {
	return getColorDarkness(color, colors) ?? false;
}
