<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders;

use Generator;
use Kadence_Blocks_CSS;
use KadenceWP\KadenceBlocks\Css_Builders\Block_Builder;
use KadenceWP\KadenceBlocks\Css_Builders\Builder_Factory;
use RuntimeException;
use stdClass;
use Tests\Support\Classes\TestCase;

/**
 * The factory runs the builder class of a block with a context for that block.
 */
final class Builder_FactoryTest extends TestCase {

	/**
	 * The builder gets the block name and the helpers of the block, and the factory returns what the builder returns.
	 *
	 * @return void
	 */
	public function testBuildsWithTheBuilderClass(): void {
		$block  = new Fake_Block();
		$result = Builder_Factory::build( Reporting_Builder::class, $block, 'fake', [ 'a' => 1 ], new Kadence_Blocks_CSS(), 'abc', 'def' );

		$this->assertSame( 'fake|public from builder|1|abc|def', $result );
		$this->assertSame( [ 'public:from builder' ], $block->log );
	}

	/**
	 * The builder created for a block is an instance of the class asked for.
	 *
	 * @return void
	 */
	public function testCreatesTheBuilderClass(): void {
		$builder = Builder_Factory::create( Reporting_Builder::class, new Fake_Block(), 'fake' );

		$this->assertInstanceOf( Reporting_Builder::class, $builder );
	}

	/**
	 * A class that cannot build fails with a message that names it.
	 *
	 * @dataProvider unusableClassProvider
	 *
	 * @param string $class_name The class asked for.
	 *
	 * @return void
	 */
	public function testAClassThatCannotBuildFailsWithItsName( string $class_name ): void {
		$this->expectException( RuntimeException::class );
		$this->expectExceptionMessage( 'The CSS builder class ' . $class_name . ' does not exist or has no public build() method.' );

		Builder_Factory::create( $class_name, new Fake_Block(), 'nothing' );
	}

	/**
	 * Classes a block could name by mistake.
	 *
	 * @return Generator
	 */
	public static function unusableClassProvider(): Generator {
		yield 'a class that does not exist' => [ 'class_name' => 'Kadence_Blocks_Nothing_Here_Css' ];
		yield 'a class without a build method' => [ 'class_name' => stdClass::class ];
		yield 'an abstract class' => [ 'class_name' => Block_Builder::class ];
	}
}
