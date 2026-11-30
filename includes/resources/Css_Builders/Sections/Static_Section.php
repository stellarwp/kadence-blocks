<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Builders\Sections;

use KadenceWP\KadenceBlocks\Css_Builders\Build_Input;
use KadenceWP\KadenceBlocks\Css_Builders\Contracts\Section;

/**
 * Writes one property with a value that never changes.
 *
 * @since TBD
 */
final class Static_Section implements Section {

	/**
	 * The CSS property.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $property;

	/**
	 * The value.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $value;

	/**
	 * Create the section.
	 *
	 * @since TBD
	 *
	 * @param string $property The CSS property.
	 * @param string $value    The value.
	 */
	public function __construct( string $property, string $value ) {
		$this->property = $property;
		$this->value    = $value;
	}

	/**
	 * Write the property.
	 *
	 * @since TBD
	 *
	 * @param Build_Input $input What the section needs to write its CSS.
	 *
	 * @return void
	 */
	public function write( Build_Input $input ): void {
		$input->css()->add_property( $this->property, $this->value );
	}
}
