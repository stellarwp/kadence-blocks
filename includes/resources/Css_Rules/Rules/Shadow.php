<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Source;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;
use KadenceWP\KadenceBlocks\Utils\Cast;

/**
 * Writes a box shadow saved for each device. A setting a device leaves empty is the one of the device before it.
 *
 * @since TBD
 */
final class Shadow implements Css_Rule {

	/**
	 * Where the shadow of each device is saved.
	 *
	 * @since TBD
	 *
	 * @var Source
	 */
	private $source;

	/**
	 * The shadow written when none is saved for desktop, or null for no shadow.
	 *
	 * @since TBD
	 *
	 * @var string|null
	 */
	private $fallback;

	/**
	 * Create the rule.
	 *
	 * @since TBD
	 *
	 * @param Source      $source  Where the shadow of each device is saved.
	 * @param string|null $fallback The shadow written when none is saved for desktop.
	 */
	public function __construct( Source $source, ?string $fallback = null ) {
		$this->source   = $source;
		$this->fallback = $fallback;
	}

	/**
	 * Write the shadow of each device.
	 *
	 * @since TBD
	 *
	 * @param Scope  $scope  The attributes the rule reads from.
	 * @param Writer $writer Where the property is written.
	 *
	 * @return void
	 */
	public function apply( Scope $scope, Writer $writer ): void {
		$saved = [];

		foreach ( $this->source->devices() as $device ) {
			$list = $this->source->value( $scope, $device );

			if ( is_array( $list ) && is_array( $list[0] ?? null ) ) {
				$saved[ $device ] = $list[0];
			}
		}

		if ( ! isset( $saved[0] ) ) {
			$this->write_default( $writer );

			return;
		}

		$saved[0] += [ 'inset' => false ];

		foreach ( $saved as $device => $shadow ) {
			$writer->property( $device, 'box-shadow', Cast::to_string( $writer->css()->render_shadow( $this->inherit( $shadow, $saved, $device ) ) ) );
		}
	}

	/**
	 * Fill the settings a device left empty with the ones of the devices before it.
	 *
	 * @since TBD
	 *
	 * @param array<string, mixed>             $shadow The shadow of the device.
	 * @param array<int, array<string, mixed>> $saved  The shadows saved for each device.
	 * @param int                              $device The device.
	 *
	 * @return array<string, mixed>
	 */
	private function inherit( array $shadow, array $saved, int $device ): array {
		foreach ( $shadow as $setting => $value ) {
			for ( $before = $device - 1; '' === $value && $before >= 0; $before-- ) {
				$value = $saved[ $before ][ $setting ] ?? '';
			}

			$shadow[ $setting ] = $value;
		}

		return $shadow;
	}

	/**
	 * Write the shadow used when none is saved.
	 *
	 * @since TBD
	 *
	 * @param Writer $writer Where the property is written.
	 *
	 * @return void
	 */
	private function write_default( Writer $writer ): void {
		if ( null !== $this->fallback ) {
			$writer->property( 0, 'box-shadow', $this->fallback );
		}
	}
}
