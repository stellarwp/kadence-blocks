<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Builders\Sections;

use KadenceWP\KadenceBlocks\Css_Builders\Build_Input;
use KadenceWP\KadenceBlocks\Css_Builders\Contracts\Section;

/**
 * Writes padding, margin or border radius saved as four sides, with its tablet and mobile values.
 *
 * @since TBD
 */
final class Measure_Section implements Section {

	/**
	 * The CSS property.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $property;

	/**
	 * The attribute that stores the values.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $attribute;

	/**
	 * The extra arguments of the CSS builder, such as the tablet and mobile attributes.
	 *
	 * @since TBD
	 *
	 * @var array<string, mixed>
	 */
	private $arguments;

	/**
	 * Create the section.
	 *
	 * @since TBD
	 *
	 * @param string               $property  The CSS property.
	 * @param string               $attribute The attribute that stores the values.
	 * @param array<string, mixed> $arguments The extra arguments of the CSS builder.
	 */
	public function __construct( string $property, string $attribute, array $arguments = [] ) {
		$this->property  = $property;
		$this->attribute = $attribute;
		$this->arguments = $arguments;
	}

	/**
	 * Write the measure.
	 *
	 * @since TBD
	 *
	 * @param Build_Input $input What the section needs to write its CSS.
	 *
	 * @return void
	 */
	public function write( Build_Input $input ): void {
		$input->css()->render_measure_output( $input->attributes(), $this->attribute, $this->property, $this->arguments );
	}
}
