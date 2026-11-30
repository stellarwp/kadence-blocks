<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Builders\Blocks;

use KadenceWP\KadenceBlocks\Css_Builders\Block_Builder;
use KadenceWP\KadenceBlocks\Css_Builders\Conditions\Empty_Condition;
use KadenceWP\KadenceBlocks\Css_Builders\Contracts\Section;
use KadenceWP\KadenceBlocks\Css_Builders\Sections\Choice_Section;
use KadenceWP\KadenceBlocks\Css_Builders\Sections\Measure_Section;
use KadenceWP\KadenceBlocks\Css_Builders\Sections\Responsive_Range_Section;
use KadenceWP\KadenceBlocks\Css_Builders\Sections\Selector_Section;
use KadenceWP\KadenceBlocks\Css_Builders\Sections\Static_Section;

/**
 * The CSS of the Vector block.
 *
 * @since TBD
 */
final class Vector_Builder extends Block_Builder {

	/**
	 * The sections of the block CSS, in the order they are written.
	 *
	 * @since TBD
	 *
	 * @return Section[]
	 */
	protected function sections(): array {
		return [
			new Selector_Section( '.kb-vector-container{id}' ),
			new Measure_Section( 'margin', 'margin' ),
			new Measure_Section( 'padding', 'padding' ),
			new Choice_Section(
				new Empty_Condition( 'align' ),
				[
					new Static_Section( 'display', 'flex' ),
					new Static_Section( 'justify-content', 'center' ),
				],
				[]
			),
			new Selector_Section( '.kb-vector-container{id} svg' ),
			new Responsive_Range_Section( 'maxWidth', 'max-width', 'maxWidthUnit' ),
		];
	}
}
