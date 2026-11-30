<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders;

use BadMethodCallException;
use Generator;
use KadenceWP\KadenceBlocks\Css_Builders\Block_Bridge;
use Tests\Support\Classes\TestCase;

/**
 * The bridge lets builders call the public helpers of a block and refuses everything else.
 */
final class Block_BridgeTest extends TestCase {

	/**
	 * A public helper is called with its arguments and its result comes back.
	 *
	 * @return void
	 */
	public function testCallsPublicHelpers(): void {
		$bridge = new Block_Bridge( new Fake_Block() );

		$this->assertSame( 'public x', $bridge->call( 'public_helper', [ 'x' ] ) );
	}

	/**
	 * A helper the block only answers through `__call()` is refused.
	 *
	 * @return void
	 */
	public function testAMagicMethodIsNotAHelper(): void {
		$block = new class() {
			/**
			 * Answer any call.
			 *
			 * @param string $name      The method.
			 * @param array  $arguments The arguments.
			 *
			 * @return string
			 */
			public function __call( $name, $arguments ) {
				return 'magic';
			}
		};

		$this->expectException( BadMethodCallException::class );

		( new Block_Bridge( $block ) )->call( 'missing_helper' );
	}

	/**
	 * Asking for a helper the block does not have, or does not expose publicly, fails loudly instead of returning nothing.
	 *
	 * @dataProvider unavailableProvider
	 *
	 * @param string $member The helper.
	 *
	 * @return void
	 */
	public function testUnavailableHelperThrows( string $member ): void {
		$this->expectException( BadMethodCallException::class );
		$this->expectExceptionMessage( 'Tests\wpunit\Resources\Css_Builders\Fake_Block has no public helper method named ' . $member . '.' );

		( new Block_Bridge( new Fake_Block() ) )->call( $member );
	}

	/**
	 * @return Generator
	 */
	public function unavailableProvider(): Generator {
		yield 'missing' => [ 'member' => 'missing' ];
		yield 'protected' => [ 'member' => 'protected_helper' ];
		yield 'private' => [ 'member' => 'private_helper' ];
		yield 'property' => [ 'member' => 'hidden_list' ];
	}
}
