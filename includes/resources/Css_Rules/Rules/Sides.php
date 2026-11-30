<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Source;
use KadenceWP\KadenceBlocks\Css_Rules\Unit;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;
use KadenceWP\KadenceBlocks\Utils\Cast;

/**
 * Writes the four sides of a property from a list of top, right, bottom and left, such as `padding-top` to `padding-left`.
 *
 * @since TBD
 */
final class Sides implements Css_Rule {

	/**
	 * The names of the sides, in the order they are saved.
	 *
	 * @since TBD
	 *
	 * @var string[]
	 */
	private const SIDES = [ 'top', 'right', 'bottom', 'left' ];

	/**
	 * The CSS property of a side, where `%s` stands for the side, such as `padding-%s`.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $template;

	/**
	 * Where the list is saved.
	 *
	 * @since TBD
	 *
	 * @var Source
	 */
	private $source;

	/**
	 * The unit of the sides.
	 *
	 * @since TBD
	 *
	 * @var Unit
	 */
	private $unit;

	/**
	 * Create the rule.
	 *
	 * @since TBD
	 *
	 * @param string $template The CSS property of a side, where `%s` stands for the side.
	 * @param Source $source   Where the list is saved.
	 * @param Unit   $unit     The unit of the sides.
	 */
	public function __construct( string $template, Source $source, Unit $unit ) {
		$this->template = $template;
		$this->source   = $source;
		$this->unit     = $unit;
	}

	/**
	 * Write the sides that have a number.
	 *
	 * @since TBD
	 *
	 * @param Scope  $scope  The attributes the rule reads from.
	 * @param Writer $writer Where the properties are written.
	 *
	 * @return void
	 */
	public function apply( Scope $scope, Writer $writer ): void {
		foreach ( $this->source->devices() as $device ) {
			$values = $this->source->value( $scope, $device );

			if ( ! is_array( $values ) ) {
				continue;
			}

			foreach ( self::SIDES as $index => $side ) {
				if ( isset( $values[ $index ] ) && is_numeric( $values[ $index ] ) ) {
					$writer->property( $device, sprintf( $this->template, $side ), Cast::to_string( $values[ $index ] ) . $this->unit->resolve( $scope, $device ) );
				}
			}
		}
	}
}
