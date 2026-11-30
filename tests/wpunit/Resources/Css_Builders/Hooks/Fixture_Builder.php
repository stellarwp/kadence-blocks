<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders\Hooks;

use KadenceWP\KadenceBlocks\Css_Builders\Block_Builder;
use KadenceWP\KadenceBlocks\Css_Builders\Contracts\Section;


/**
 * A builder like the ones other plugins write: extend the base class and list the sections.
 */
final class Fixture_Builder extends Block_Builder {

	/**
	 * A selector and one declaration.
	 *
	 * @return Section[]
	 */
	protected function sections(): array {
		return [
			new Fixture_Selector_Section( '.fixture-{id}' ),
			new Fixture_Property_Section( 'color', 'blue' ),
		];
	}
}
