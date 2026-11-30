<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules;

/**
 * Where the value of a rule is saved for each device.
 *
 * Devices are 0 for desktop, 1 for tablet and 2 for mobile.
 *
 * @since TBD
 */
final class Source {

	/**
	 * The attribute of each device, or null when the device has none.
	 *
	 * @since TBD
	 *
	 * @var array<int, string|null>
	 */
	private $keys;

	/**
	 * Whether one attribute holds a list with a value per device.
	 *
	 * @since TBD
	 *
	 * @var bool
	 */
	private $indexed;

	/**
	 * The entry of the list the value is read from, or null for the attribute itself.
	 *
	 * @since TBD
	 *
	 * @var int|null
	 */
	private $entry;

	/**
	 * Create the source.
	 *
	 * @since TBD
	 *
	 * @param array<int, string|null> $keys    The attribute of each device.
	 * @param bool                    $indexed Whether one attribute holds a list with a value per device.
	 * @param int|null                $entry   The entry of the list the value is read from.
	 */
	private function __construct( array $keys, bool $indexed, ?int $entry = null ) {
		$this->keys    = $keys;
		$this->indexed = $indexed;
		$this->entry   = $entry;
	}

	/**
	 * A value for desktop only.
	 *
	 * @since TBD
	 *
	 * @param string $key The attribute.
	 *
	 * @return self
	 */
	public static function attribute( string $key ): self {
		return new self( [ $key, null, null ], false );
	}

	/**
	 * A value in a separate attribute for each device, such as `maxWidth`, `tabletMaxWidth` and `mobileMaxWidth`.
	 *
	 * @since TBD
	 *
	 * @param string|null $desktop The attribute of desktop, or null when desktop has none.
	 * @param string|null $tablet  The attribute of tablet, or null when tablet has none.
	 * @param string|null $mobile  The attribute of mobile, or null when mobile has none.
	 *
	 * @return self
	 */
	public static function per_device( ?string $desktop, ?string $tablet, ?string $mobile ): self {
		return new self( [ $desktop, $tablet, $mobile ], false );
	}

	/**
	 * A value in an attribute that ends with the device, such as `hAlign`, `hAlignTablet` and `hAlignMobile`.
	 *
	 * @since TBD
	 *
	 * @param string $key    The attribute of desktop.
	 * @param string $tablet The end of the attribute of tablet.
	 * @param string $mobile The end of the attribute of mobile.
	 *
	 * @return self
	 */
	public static function suffixed( string $key, string $tablet = 'Tablet', string $mobile = 'Mobile' ): self {
		return new self( [ $key, $key . $tablet, $key . $mobile ], false );
	}

	/**
	 * A list in one attribute with the value of desktop, tablet and mobile in that order.
	 *
	 * @since TBD
	 *
	 * @param string $key The attribute.
	 *
	 * @return self
	 */
	public static function indexed( string $key ): self {
		return new self( [ $key, $key, $key ], true );
	}

	/**
	 * One entry of a list attribute, for desktop only.
	 *
	 * @since TBD
	 *
	 * @param string $key   The attribute.
	 * @param int    $index The entry of the list.
	 *
	 * @return self
	 */
	public static function entry( string $key, int $index ): self {
		return new self( [ $key, null, null ], false, $index );
	}

	/**
	 * The devices this source has a value for.
	 *
	 * @since TBD
	 *
	 * @return int[]
	 */
	public function devices(): array {
		return array_keys( array_filter( $this->keys, 'is_string' ) );
	}

	/**
	 * The value for a device, or null when it is not saved.
	 *
	 * @since TBD
	 *
	 * @param Scope $scope  The attributes.
	 * @param int   $device The device.
	 *
	 * @return mixed
	 */
	public function value( Scope $scope, int $device ) {
		$key = $this->keys[ $device ] ?? null;

		if ( null === $key ) {
			return null;
		}

		$value = $scope->get( $key );

		if ( null !== $this->entry ) {
			return is_array( $value ) ? ( $value[ $this->entry ] ?? null ) : null;
		}

		if ( ! $this->indexed ) {
			return $value;
		}

		return is_array( $value ) ? ( $value[ $device ] ?? null ) : null;
	}
}
