/* eslint-env jest */

/**
 * Internal dependencies
 */
import { imageEditorHeight } from '../image-editor-height';

const NATURAL_WIDTH = 1024;
const NATURAL_HEIGHT = 683;
const CLIENT_WIDTH = 645;

describe('imageEditorHeight', () => {
	/**
	 * A height the block already stores is the crop area's height as it is, never re-derived.
	 *
	 * @return {void}
	 */
	it('keeps a stored height', () => {
		const height = 300;

		expect(
			imageEditorHeight({
				width: 600,
				height,
				clientWidth: CLIENT_WIDTH,
				naturalWidth: NATURAL_WIDTH,
				naturalHeight: NATURAL_HEIGHT,
			})
		).toBe(height);
	});

	/**
	 * A fresh block stores no size, so core spans the crop area across the container, and the height
	 * follows the image ratio at that measured width.
	 *
	 * @return {void}
	 */
	it('derives the height from the measured block width when the block stores no size', () => {
		expect(
			imageEditorHeight({
				clientWidth: CLIENT_WIDTH,
				naturalWidth: NATURAL_WIDTH,
				naturalHeight: NATURAL_HEIGHT,
			})
		).toBe((CLIENT_WIDTH * NATURAL_HEIGHT) / NATURAL_WIDTH);
	});

	/**
	 * A resized block stores a width, which core uses as the crop area's width, so the height has to
	 * follow that width rather than the container's to keep the image ratio.
	 *
	 * @return {void}
	 */
	it('derives the height from the stored width so the crop area keeps the image ratio', () => {
		const width = 400;

		expect(
			imageEditorHeight({
				width,
				clientWidth: CLIENT_WIDTH,
				naturalWidth: NATURAL_WIDTH,
				naturalHeight: NATURAL_HEIGHT,
			})
		).toBe((width * NATURAL_HEIGHT) / NATURAL_WIDTH);
	});

	/**
	 * Without a width or a usable natural size there is no ratio to apply, and a guessed number would
	 * be worse than letting core size the area once it measures.
	 *
	 * @return {void}
	 */
	it.each([
		['the block width is not measured yet', { naturalWidth: NATURAL_WIDTH, naturalHeight: NATURAL_HEIGHT }],
		['the natural size is unknown', { clientWidth: CLIENT_WIDTH }],
		['the natural width is zero', { clientWidth: CLIENT_WIDTH, naturalWidth: 0, naturalHeight: NATURAL_HEIGHT }],
	])('leaves the height to core when %s', (_label, sizes) => {
		expect(imageEditorHeight(sizes)).toBeUndefined();
	});
});
