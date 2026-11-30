<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Builders\Contracts;

use KadenceWP\KadenceBlocks\Css_Builders\Build_Input;

/**
 * Tells whether a part of the block CSS applies.
 *
 * @since TBD
 */
interface Input_Condition {

	/**
	 * Whether the condition is met.
	 *
	 * @since TBD
	 *
	 * @param Build_Input $input What the section needs to write its CSS.
	 *
	 * @return bool
	 */
	public function is_met( Build_Input $input ): bool;
}
