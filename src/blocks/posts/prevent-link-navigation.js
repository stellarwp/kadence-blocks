/**
 * Stops a click on a link in the Posts block preview from navigating the editor.
 *
 * The preview renders real anchors, and in the editor canvas a bare "#" resolves against the
 * admin page URL, so following one loads the admin inside the editor. The click still bubbles,
 * so the block gets selected.
 *
 * @param {Event} event The click event.
 *
 * @since 3.9.4
 *
 * @return {void}
 */
export default function preventLinkNavigation(event) {
	if (event.target.closest('a')) {
		event.preventDefault();
	}
}
