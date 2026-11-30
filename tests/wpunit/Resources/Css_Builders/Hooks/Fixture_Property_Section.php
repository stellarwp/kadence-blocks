<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders\Hooks;

use KadenceWP\KadenceBlocks\Css_Builders\Build_Input;
use KadenceWP\KadenceBlocks\Css_Builders\Contracts\Section;


/**
 * A section that writes one declaration under the current selector.
 */
final class Fixture_Property_Section implements Section {

	/**
	 * The CSS property.
	 *
	 * @var string
	 */
	private $property;

	/**
	 * The value of the property.
	 *
	 * @var string
	 */
	private $value;

	/**
	 * Create the section.
	 *
	 * @param string $property The CSS property.
	 * @param string $value    The value of the property.
	 */
	public function __construct( string $property, string $value ) {
		$this->property = $property;
		$this->value    = $value;
	}

	/**
	 * Write the declaration.
	 *
	 * @param Build_Input $input What the section needs to write its CSS.
	 *
	 * @return void
	 */
	public function write( Build_Input $input ): void {
		$input->css()->add_property( $this->property, $this->value );
	}
}
