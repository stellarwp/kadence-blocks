<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Source;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;
use KadenceWP\KadenceBlocks\Utils\Cast;

/**
 * Writes a property with the saved value, on every device the source has, when the value is not empty.
 *
 * @since TBD
 */
final class Value implements Css_Rule {

	/**
	 * The CSS property.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $property;

	/**
	 * Where the value is saved.
	 *
	 * @since TBD
	 *
	 * @var Source
	 */
	private $source;

	/**
	 * What a saved value is written as, by value. A value that is not in the list is not written. Empty for no change.
	 *
	 * @since TBD
	 *
	 * @var array<string, string>
	 */
	private $map;

	/**
	 * Create the rule.
	 *
	 * @since TBD
	 *
	 * @param string                $property The CSS property.
	 * @param Source                $source   Where the value is saved.
	 * @param array<string, string> $map      What a saved value is written as, by value.
	 */
	public function __construct( string $property, Source $source, array $map = [] ) {
		$this->property = $property;
		$this->source   = $source;
		$this->map      = $map;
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

			if ( empty( $value ) ) {
				continue;
			}

			$value = $this->map ? ( $this->map[ Cast::to_string( $value ) ] ?? null ) : Cast::to_string( $value );

			if ( null !== $value ) {
				$writer->property( $device, $this->property, $value );
			}
		}
	}
}
