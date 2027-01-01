import { colord } from '../../../../style-library/helpers/colord';

/**
 * WordPress dependencies
 */
import { useEffect, useState } from '@wordpress/element';

function getReadableColor(value, colors) {
	if (!value) {
		return '';
	}
	if (!colors) {
		return value;
	}
	const paletteMatch = value.match(/^palette(\d+)$/);
	const paletteIndex = paletteMatch ? Number(paletteMatch[1]) - 1 : null;
	let currentColorString = paletteIndex !== null && colors[paletteIndex] ? colors[paletteIndex].color : value;
	if (currentColorString && currentColorString.startsWith('var(')) {
		currentColorString = window
			.getComputedStyle(document.documentElement)
			.getPropertyValue(currentColorString.replace('var(', '').split(',')[0].replace(')', '').trim());
	}
	return currentColorString;
}

/**
 * useColorIsDark is a hook that returns a boolean variable specifying if the Color
 * background is dark or not.
 *
 * @return {boolean} True if the Color background is considered "dark" and false otherwise.
 */
export default function useColorIsDark(color, colors) {
	if (!color) {
		return false;
	}
	const readableColor = colord(getReadableColor(color, colors));
	return readableColor.isValid() && readableColor.isDark();
}
