<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders\Hooks;

use KadenceWP\KadenceBlocks\Css_Builders\Build_Input;
use KadenceWP\KadenceBlocks\Css_Builders\Contracts\Section;


/**
 * A section that sets the selector the sections after it write under.
 */
final class Fixture_Selector_Section implements Section {

	/**
	 * The selector, where `{id}` stands for the unique id of the block.
	 *
	 * @var string
	 */
	private $selector;

	/**
	 * Create the section.
	 *
	 * @param string $selector The selector.
	 */
	public function __construct( string $selector ) {
		$this->selector = $selector;
	}

	/**
	 * Set the selector.
	 *
	 * @param Build_Input $input What the section needs to write its CSS.
	 *
	 * @return void
	 */
	public function write( Build_Input $input ): void {
		$input->css()->set_selector( str_replace( '{id}', $input->unique_id(), $this->selector ) );
	}
}
