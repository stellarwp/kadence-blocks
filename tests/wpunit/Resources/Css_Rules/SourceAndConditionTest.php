<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Condition;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Source;
use Tests\Support\Classes\TestCase;

/**
 * Where a value is saved for each device, and when a group of rules applies.
 */
final class SourceAndConditionTest extends TestCase {

	/**
	 * Each way of saving a value for the devices finds the right value for each device.
	 *
	 * @return void
	 */
	public function testSourcesFindTheValueOfEachDevice(): void {
		$scope = new Scope(
			[
				'width'       => 1,
				'tabletWidth' => 2,
				'mobileWidth' => 3,
				'align'       => 'left',
				'alignTablet' => 'center',
				'alignMobile' => 'right',
				'size'        => [ 10, 20, 30 ],
				'notAList'    => 'text',
			]
		);

		$per_device = Source::per_device( 'width', 'tabletWidth', 'mobileWidth' );
		$suffixed   = Source::suffixed( 'align' );
		$indexed    = Source::indexed( 'size' );
		$single     = Source::attribute( 'width' );

		$this->assertSame( [ 1, 2, 3 ], [ $per_device->value( $scope, 0 ), $per_device->value( $scope, 1 ), $per_device->value( $scope, 2 ) ] );
		$this->assertSame( [ 'left', 'center', 'right' ], [ $suffixed->value( $scope, 0 ), $suffixed->value( $scope, 1 ), $suffixed->value( $scope, 2 ) ] );
		$this->assertSame( [ 10, 20, 30 ], [ $indexed->value( $scope, 0 ), $indexed->value( $scope, 1 ), $indexed->value( $scope, 2 ) ] );
		$this->assertSame( [ 0, 1, 2 ], $indexed->devices() );
		$this->assertSame( [ 0 ], $single->devices() );
		$this->assertNull( $single->value( $scope, 1 ) );
		$this->assertNull( Source::indexed( 'notAList' )->value( $scope, 1 ) );
	}

	/**
	 * A scope reads the first object of an attribute that saves its settings as a list.
	 *
	 * @return void
	 */
	public function testAScopeReadsTheFirstObjectOfAList(): void {
		$scope = new Scope(
			[
				'font'  => [ [ 'weight' => '700' ] ],
				'plain' => 'text',
			]
		);

		$this->assertSame( '700', $scope->child( 'font' )->get( 'weight' ) );
		$this->assertSame( [], $scope->child( 'plain' )->all() );
		$this->assertSame( [], $scope->child( 'missing' )->all() );
	}

	/**
	 * The conditions answer from the saved attributes and combine.
	 *
	 * @return void
	 */
	public function testConditions(): void {
		$scope = new Scope(
			[
				'shown' => true,
				'empty' => '',
				'type'  => 'top',
			]
		);

		$this->assertTrue( Condition::filled( 'shown' )->is_met( $scope ) );
		$this->assertFalse( Condition::filled( 'empty' )->is_met( $scope ) );
		$this->assertTrue( Condition::missing( 'nothing' )->is_met( $scope ) );
		$this->assertFalse( Condition::missing( 'empty' )->is_met( $scope ) );
		$this->assertTrue( Condition::is( 'type', 'top' )->is_met( $scope ) );
		$this->assertFalse( Condition::is( 'type', 'left' )->is_met( $scope ) );
		$this->assertTrue( Condition::not( Condition::filled( 'empty' ) )->is_met( $scope ) );
		$this->assertTrue( Condition::all( [ Condition::filled( 'shown' ), Condition::is( 'type', 'top' ) ] )->is_met( $scope ) );
		$this->assertFalse( Condition::all( [ Condition::filled( 'shown' ), Condition::filled( 'empty' ) ] )->is_met( $scope ) );
		$this->assertTrue( Condition::any( [ Condition::filled( 'empty' ), Condition::filled( 'shown' ) ] )->is_met( $scope ) );
		$this->assertFalse( Condition::any( [ Condition::filled( 'empty' ), Condition::missing( 'shown' ) ] )->is_met( $scope ) );
		$this->assertTrue( Condition::list( 'items' )->is_met( new Scope( [ 'items' => [] ] ) ) );
		$this->assertFalse( Condition::list( 'items' )->is_met( new Scope( [ 'items' => 'text' ] ) ) );
		$this->assertTrue( Condition::numeric( 'amount' )->is_met( new Scope( [ 'amount' => '5' ] ) ) );
		$this->assertFalse( Condition::numeric( 'amount' )->is_met( new Scope( [ 'amount' => 'five' ] ) ) );
		$this->assertTrue( Condition::numeric( 'list', 1 )->is_met( new Scope( [ 'list' => [ 'a', 0 ] ] ) ) );
		$this->assertFalse( Condition::numeric( 'list', 1 )->is_met( new Scope( [ 'list' => 'text' ] ) ) );
		$this->assertTrue(
			Condition::matches(
				static function ( Scope $scope ) {
					return 'top' === $scope->get( 'type' );
				} 
			)->is_met( $scope ) 
		);
	}
}
