<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;

/**
 * Writes a property with a value that never changes, on one device.
 *
 * @since TBD
 */
final class Fixed implements Css_Rule {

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
	 * The device.
	 *
	 * @since TBD
	 *
	 * @var int
	 */
	private $device;

	/**
	 * Create the rule.
	 *
	 * @since TBD
	 *
	 * @param string $property The CSS property.
	 * @param string $value    The value.
	 * @param int    $device   The device.
	 */
	public function __construct( string $property, string $value, int $device = 0 ) {
		$this->property = $property;
		$this->value    = $value;
		$this->device   = $device;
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
		$writer->property( $this->device, $this->property, $this->value );
	}
}
