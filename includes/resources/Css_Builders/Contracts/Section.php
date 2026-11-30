<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Builders\Contracts;

use KadenceWP\KadenceBlocks\Css_Builders\Build_Input;

/**
 * One slice of a block's CSS. The sections of a block share one CSS builder and its current selector, so their order matters.
 *
 * @since TBD
 */
interface Section {

	/**
	 * Write this section's CSS through the builder carried by the input.
	 *
	 * @since TBD
	 *
	 * @param Build_Input $input What the section needs to write its CSS.
	 *
	 * @return void
	 */
	public function write( Build_Input $input ): void;
}
