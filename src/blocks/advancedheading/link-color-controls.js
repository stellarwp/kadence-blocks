/**
 * @since 3.9.3
 */

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { ColorControl } from '../../token-controls';
import { EditorColorControlGroup } from '../../extension/design-tokens/components/EditorColorControlGroup';
import { resolveColorLiteral } from '../../extension/design-tokens/color-literal';

/**
 * A picked Style Library color is stored as its alias, which the editor preview and the server both
 * resolve, so the link follows later edits to that color.
 *
 * Neither attribute is bound to a preset and neither has a legacy palette-class companion, so unlike
 * the block's Color and Background Color there is no binding status to show and no class to clear.
 *
 * @param {Object}   props                  The component props.
 * @param {string}   [props.linkColor]      The stored link color, or empty when unset.
 * @param {string}   [props.linkHoverColor] The stored link hover color, or empty when unset.
 * @param {Array<{id: string, label: string, swatches: Array<Object>}>} props.colorGroups The block's Style Library color groups.
 * @param {Function} props.setAttributes    The block's attribute setter.
 *
 * @since 3.9.3
 *
 * @return {JSX.Element} The stacked color controls.
 */
export function LinkColorControls({ linkColor, linkHoverColor, colorGroups, setAttributes }) {
	return (
		<EditorColorControlGroup>
			<ColorControl
				label={__('Link Color', 'kadence-blocks')}
				value={linkColor ? linkColor : ''}
				groups={colorGroups}
				onPick={(alias) => setAttributes({ linkColor: alias })}
				onCustom={(literal) => setAttributes({ linkColor: literal })}
				onClear={() => setAttributes({ linkColor: '' })}
				resolveLiteral={resolveColorLiteral}
			/>
			<ColorControl
				label={__('Hover Color', 'kadence-blocks')}
				value={linkHoverColor ? linkHoverColor : ''}
				groups={colorGroups}
				onPick={(alias) => setAttributes({ linkHoverColor: alias })}
				onCustom={(literal) => setAttributes({ linkHoverColor: literal })}
				onClear={() => setAttributes({ linkHoverColor: '' })}
				resolveLiteral={resolveColorLiteral}
			/>
		</EditorColorControlGroup>
	);
}
