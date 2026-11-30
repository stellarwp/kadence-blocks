<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Rules;

use Generator;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Unit;
use Tests\Support\Classes\TestCase;

/**
 * The unit of a length is decided in one place, for each device.
 */
final class UnitTest extends TestCase {

	/**
	 * A unit that never changes is the same on every device.
	 *
	 * @return void
	 */
	public function testAFixedUnitNeverChanges(): void {
		$unit = Unit::fixed( 'em' );

		$this->assertSame( 'em', $unit->resolve( new Scope( [ 'sizeType' => '%' ] ), 2 ) );
	}

	/**
	 * A unit saved in one attribute applies to every device, and px is used when nothing is saved.
	 *
	 * @dataProvider attributeProvider
	 *
	 * @param array<string, mixed> $saved    The saved attributes.
	 * @param bool                 $keep     Whether an empty saved unit counts.
	 * @param string               $expected The unit.
	 *
	 * @return void
	 */
	public function testAnAttributeUnitAppliesToEveryDevice( array $saved, bool $keep, string $expected ): void {
		$unit  = Unit::attribute( 'sizeType', 'px', $keep );
		$scope = new Scope( $saved );

		foreach ( [ 0, 1, 2 ] as $device ) {
			$this->assertSame( $expected, $unit->resolve( $scope, $device ) );
		}
	}

	/**
	 * A device that saves no unit of its own uses the one of the device before it.
	 *
	 * @return void
	 */
	public function testAPerDeviceUnitFallsBackToTheDeviceBefore(): void {
		$unit  = Unit::per_device( 'widthUnit', 'widthUnitTablet', 'widthUnitMobile' );
		$scope = new Scope(
			[
				'widthUnit'       => '%',
				'widthUnitMobile' => 'vw',
			]
		);

		$this->assertSame( '%', $unit->resolve( $scope, 0 ) );
		$this->assertSame( '%', $unit->resolve( $scope, 1 ) );
		$this->assertSame( 'vw', $unit->resolve( $scope, 2 ) );
	}

	/**
	 * Nothing saved gives the default on every device.
	 *
	 * @return void
	 */
	public function testAPerDeviceUnitWithoutSavedUnitsIsTheDefault(): void {
		$unit = Unit::per_device( 'a', 'b', 'c', 'rem' );

		$this->assertSame( 'rem', $unit->resolve( new Scope( [] ), 2 ) );
	}

	/**
	 * The saved units of an attribute unit.
	 *
	 * @return Generator
	 */
	public static function attributeProvider(): Generator {
		yield 'nothing saved' => [
			'saved'    => [],
			'keep'     => false,
			'expected' => 'px',
		];
		yield 'a saved unit' => [
			'saved'    => [ 'sizeType' => 'em' ],
			'keep'     => false,
			'expected' => 'em',
		];
		yield 'an empty unit is ignored' => [
			'saved'    => [ 'sizeType' => '' ],
			'keep'     => false,
			'expected' => 'px',
		];
		yield 'an empty unit counts when it is kept' => [
			'saved'    => [ 'sizeType' => '' ],
			'keep'     => true,
			'expected' => '',
		];
	}
}
