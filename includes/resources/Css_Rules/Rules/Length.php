<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Source;
use KadenceWP\KadenceBlocks\Css_Rules\Unit;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;
use KadenceWP\KadenceBlocks\Utils\Cast;

/**
 * Writes a length: the saved number followed by its unit, on every device the source has.
 *
 * @since TBD
 */
final class Length implements Css_Rule {

	/**
	 * The CSS property.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $property;

	/**
	 * Where the number is saved.
	 *
	 * @since TBD
	 *
	 * @var Source
	 */
	private $source;

	/**
	 * The unit of the number.
	 *
	 * @since TBD
	 *
	 * @var Unit
	 */
	private $unit;

	/**
	 * Whether zero is a length. Otherwise an empty value, which includes zero, writes nothing.
	 *
	 * @since TBD
	 *
	 * @var bool
	 */
	private $allow_zero;

	/**
	 * Create the rule.
	 *
	 * @since TBD
	 *
	 * @param string $property The CSS property.
	 * @param Source $source   Where the number is saved.
	 * @param Unit   $unit     The unit of the number.
	 * @param bool   $allow_zero  Whether zero is a length.
	 */
	public function __construct( string $property, Source $source, Unit $unit, bool $allow_zero = false ) {
		$this->property   = $property;
		$this->source     = $source;
		$this->unit       = $unit;
		$this->allow_zero = $allow_zero;
	}

	/**
	 * Write the property.
	 *
	 * @since TBD
	 *
	 * @param Scope  $scope  The attributes the rule reads from.
	 * @param Writer $writer Where the property is written.
	 *
	 * @return void
	 */
	public function apply( Scope $scope, Writer $writer ): void {
		foreach ( $this->source->devices() as $device ) {
			$value = $this->source->value( $scope, $device );

			if ( $this->allow_zero ? is_numeric( $value ) : ! empty( $value ) ) {
				$writer->property( $device, $this->property, Cast::to_string( $value ) . $this->unit->resolve( $scope, $device ) );
			}
		}
	}
}
