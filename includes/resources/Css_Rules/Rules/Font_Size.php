<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Source;
use KadenceWP\KadenceBlocks\Css_Rules\Unit;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;
use KadenceWP\KadenceBlocks\Utils\Cast;

/**
 * Writes the font size, which may be a variable size or a token, on every device the source has.
 *
 * @since TBD
 */
final class Font_Size implements Css_Rule {

	/**
	 * Where the size is saved.
	 *
	 * @since TBD
	 *
	 * @var Source
	 */
	private $source;

	/**
	 * The unit of the size.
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
	 * @param Source $source Where the size is saved.
	 * @param Unit   $unit   The unit of the size.
	 */
	public function __construct( Source $source, Unit $unit ) {
		$this->source = $source;
		$this->unit   = $unit;
	}

	/**
	 * Write the font size.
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

			if ( ! empty( $value ) ) {
				$writer->property( $device, 'font-size', Cast::to_string( $writer->css()->get_font_size( $value, $this->unit->resolve( $scope, $device ) ) ) );
			}
		}
	}
}
