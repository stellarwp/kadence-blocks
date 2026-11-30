<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules;

use KadenceWP\KadenceBlocks\Utils\Cast;

/**
 * The unit of a length, for each device.
 *
 * Every rule asks this class for its unit, so the way blocks save units is decided here and nowhere else. A unit saved in one
 * attribute applies to every device. A unit saved per device applies from that device on, until a later device saves its own.
 *
 * @since TBD
 */
final class Unit {

	/**
	 * The attributes that hold the unit, in the order of the devices.
	 *
	 * @since TBD
	 *
	 * @var string[]
	 */
	private $keys;

	/**
	 * The unit when nothing is saved.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $fallback;

	/**
	 * Whether an empty saved unit counts, which is how a unitless value is saved.
	 *
	 * @since TBD
	 *
	 * @var bool
	 */
	private $keep_empty;

	/**
	 * Create the unit.
	 *
	 * @since TBD
	 *
	 * @param string[] $keys       The attributes that hold the unit.
	 * @param string   $fallback    The unit when nothing is saved.
	 * @param bool     $keep_empty Whether an empty saved unit counts.
	 */
	private function __construct( array $keys, string $fallback, bool $keep_empty ) {
		$this->keys       = $keys;
		$this->fallback   = $fallback;
		$this->keep_empty = $keep_empty;
	}

	/**
	 * A unit that never changes.
	 *
	 * @since TBD
	 *
	 * @param string $unit The unit.
	 *
	 * @return self
	 */
	public static function fixed( string $unit ): self {
		return new self( [], $unit, false );
	}

	/**
	 * A unit saved in one attribute for every device.
	 *
	 * @since TBD
	 *
	 * @param string $key        The attribute.
	 * @param string $fallback    The unit when nothing is saved.
	 * @param bool   $keep_empty Whether an empty saved unit counts, so a value can be saved without a unit.
	 *
	 * @return self
	 */
	public static function attribute( string $key, string $fallback = 'px', bool $keep_empty = false ): self {
		return new self( [ $key ], $fallback, $keep_empty );
	}

	/**
	 * A unit saved for each device. A device without its own unit uses the one of the device before it.
	 *
	 * @since TBD
	 *
	 * @param string $desktop The attribute of desktop.
	 * @param string $tablet  The attribute of tablet.
	 * @param string $mobile  The attribute of mobile.
	 * @param string $fallback The unit when nothing is saved.
	 *
	 * @return self
	 */
	public static function per_device( string $desktop, string $tablet, string $mobile, string $fallback = 'px' ): self {
		return new self( [ $desktop, $tablet, $mobile ], $fallback, false );
	}

	/**
	 * The unit for a device.
	 *
	 * @since TBD
	 *
	 * @param Scope $scope  The attributes.
	 * @param int   $device The device.
	 *
	 * @return string
	 */
	public function resolve( Scope $scope, int $device ): string {
		$unit = $this->fallback;
		$last = count( $this->keys ) > 1 ? $device : 0;

		for ( $index = 0; $index <= $last; $index++ ) {
			$value = isset( $this->keys[ $index ] ) ? $scope->get( $this->keys[ $index ] ) : null;

			if ( $this->is_saved( $value ) ) {
				$unit = Cast::to_string( $value );
			}
		}

		return $unit;
	}

	/**
	 * Whether a saved value is a unit.
	 *
	 * @since TBD
	 *
	 * @param mixed $value The saved value.
	 *
	 * @return bool
	 */
	private function is_saved( $value ): bool {
		return $this->keep_empty ? null !== $value : ! empty( $value );
	}
}
