<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders\Hooks;

use KadenceWP\KadenceBlocks\Css_Builders\Block_Builder;

/**
 * A builder like the ones other plugins write.
 */
final class Fixture_Builder extends Block_Builder {

	/**
	 * One rule.
	 *
	 * @return Fixture_Section[]
	 */
	protected function sections(): array {
		return [ new Fixture_Section( '.fixture-{id}', 'color', 'blue' ) ];
	}
}
