<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Builders\Sections;

use KadenceWP\KadenceBlocks\Css_Builders\Build_Input;
use KadenceWP\KadenceBlocks\Css_Builders\Contracts\Section;

/**
 * Writes a size saved per device, with its unit.
 *
 * @since TBD
 */
final class Responsive_Range_Section implements Section {

	/**
	 * The attribute that stores the range.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $attribute;

	/**
	 * The CSS property.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $property;

	/**
	 * The attribute that stores the unit.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $unit_attribute;

	/**
	 * Create the section.
	 *
	 * @since TBD
	 *
	 * @param string $attribute      The attribute that stores the range.
	 * @param string $property       The CSS property.
	 * @param string $unit_attribute The attribute that stores the unit.
	 */
	public function __construct( string $attribute, string $property, string $unit_attribute ) {
		$this->attribute      = $attribute;
		$this->property       = $property;
		$this->unit_attribute = $unit_attribute;
	}

	/**
	 * Write the range.
	 *
	 * @since TBD
	 *
	 * @param Build_Input $input What the section needs to write its CSS.
	 *
	 * @return void
	 */
	public function write( Build_Input $input ): void {
		$input->css()->render_responsive_range( $input->attributes(), $this->attribute, $this->property, $this->unit_attribute );
	}
}
