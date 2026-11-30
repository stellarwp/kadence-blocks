<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders\Hooks;

use KadenceWP\KadenceBlocks\Css_Builders\Block_Builder;
use KadenceWP\KadenceBlocks\Css_Builders\Contracts\Section;


/**
 * A builder that a filter can put in place of another one.
 */
final class Replacement_Builder extends Block_Builder {

	/**
	 * A selector and one declaration.
	 *
	 * @return Section[]
	 */
	protected function sections(): array {
		return [
			new Fixture_Selector_Section( '.replacement-{id}' ),
			new Fixture_Property_Section( 'color', 'red' ),
		];
	}
}
