<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Builders\Sections;

use KadenceWP\KadenceBlocks\Css_Builders\Build_Input;
use KadenceWP\KadenceBlocks\Css_Builders\Contracts\Section;

/**
 * Sets the selector the sections after it write under.
 *
 * @since TBD
 */
final class Selector_Section implements Section {

	/**
	 * The selectors. `{id}` stands for the block unique id.
	 *
	 * @since TBD
	 *
	 * @var string[]
	 */
	private $selectors;

	/**
	 * Create the section.
	 *
	 * @since TBD
	 *
	 * @param string|string[] $selectors One selector, or several that share a rule.
	 */
	public function __construct( $selectors ) {
		$this->selectors = is_array( $selectors ) ? $selectors : [ $selectors ];
	}

	/**
	 * Set the selector.
	 *
	 * @since TBD
	 *
	 * @param Build_Input $input What the section needs to write its CSS.
	 *
	 * @return void
	 */
	public function write( Build_Input $input ): void {
		$input->css()->set_selector( implode( ', ', str_replace( '{id}', $input->unique_id(), $this->selectors ) ) );
	}
}
