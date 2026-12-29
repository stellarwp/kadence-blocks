/**
 * The crop area height to hand core's image editor.
 *
 * Core's cropper measures its own width with a resize observer that has not reported on the first
 * frame, so without a height the crop area mounts 0px tall. The cropper then stores a zero crop size,
 * the next resize divides by it, and the position becomes NaN, which stops drag and zoom. Falling
 * back to the block's width (stored, else measured) and the image ratio gives the area a real height
 * from the start. A stored height wins over all of this and is used as is.
 *
 * @param {Object}  sizes               The sizes known to the block.
 * @param {?number} sizes.width         The stored image width.
 * @param {?number} sizes.height        The stored image height.
 * @param {?number} sizes.clientWidth   The measured width of the block's container.
 * @param {?number} sizes.naturalWidth  The image's natural width.
 * @param {?number} sizes.naturalHeight The image's natural height.
 *
 * @since 3.9.5
 *
 * @return {number|undefined} The crop area height, or undefined when it cannot be derived yet.
 */
export function imageEditorHeight({ width, height, clientWidth, naturalWidth, naturalHeight }) {
	if (height) {
		return height;
	}

	const areaWidth = width || clientWidth;

	if (!areaWidth || !naturalWidth || !naturalHeight) {
		return undefined;
	}

	return (areaWidth * naturalHeight) / naturalWidth;
}
