<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders\Hooks;

use KadenceWP\KadenceBlocks\Css_Builders\Build_Input;
use KadenceWP\KadenceBlocks\Css_Builders\Contracts\Section;

/**
 * Sets a selector and writes one declaration under it.
 */
final class Fixture_Section implements Section {

	/**
	 * @var string
	 */
	private $selector;

	/**
	 * @var string
	 */
	private $property;

	/**
	 * @var string
	 */
	private $value;

	/**
	 * @param string $selector The selector, where `{id}` stands for the unique id.
	 * @param string $property The CSS property.
	 * @param string $value    The value of the property.
	 */
	public function __construct( string $selector, string $property, string $value ) {
		$this->selector = $selector;
		$this->property = $property;
		$this->value    = $value;
	}

	/**
	 * Write the rule.
	 *
	 * @param Build_Input $input What the section needs to write its CSS.
	 *
	 * @return void
	 */
	public function write( Build_Input $input ): void {
		$input->css()->set_selector( str_replace( '{id}', $input->unique_id(), $this->selector ) );
		$input->css()->add_property( $this->property, $this->value );
	}
}
