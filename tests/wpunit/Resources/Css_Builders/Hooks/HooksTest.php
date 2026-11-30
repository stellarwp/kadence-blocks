<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders\Hooks;

use Generator;
use Kadence_Blocks_CSS;
use KadenceWP\KadenceBlocks\Css_Builders\Block_Builder;
use KadenceWP\KadenceBlocks\Css_Builders\Builder_Factory;
use Tests\Support\Classes\TestCase;
use Tests\wpunit\Resources\Css_Builders\Fake_Block;

/**
 * The hooks that let other code change how the CSS of a block is built.
 *
 * They are public: their names and arguments only ever grow.
 */
final class HooksTest extends TestCase {

	/**
	 * Without a callback the builder writes what its sections write.
	 *
	 * @return void
	 */
	public function testNothingChangesWithoutCallbacks(): void {
		$this->assertSameCss( '.fixture-1{color:blue;}', $this->build() );
	}

	/**
	 * A section added by a filter writes after the others.
	 *
	 * @return void
	 */
	public function testSectionsCanBeAdded(): void {
		add_filter(
			'kadence_blocks_css_sections',
			static function ( array $sections ) {
				$sections[] = new Fixture_Property_Section( 'display', 'none' );

				return $sections;
			}
		);

		$this->assertSameCss( '.fixture-1{color:blue;display:none;}', $this->build() );
	}

	/**
	 * Sections can be removed, and then nothing is written.
	 *
	 * @return void
	 */
	public function testSectionsCanBeRemoved(): void {
		add_filter( 'kadence_blocks_css_sections', '__return_empty_array' );

		$this->assertSameCss( '', $this->build() );
	}

	/**
	 * Sections can be replaced as a whole, and the filter knows which block it is for.
	 *
	 * @return void
	 */
	public function testSectionsCanBeReplacedAndTheFilterKnowsTheBlock(): void {
		$seen = [];

		add_filter(
			'kadence_blocks_css_sections',
			static function ( array $sections, string $block_name, array $attributes ) use ( &$seen ) {
				$seen = [ $block_name, $attributes ];

				return [ new Fixture_Selector_Section( '.mine-{id}' ), new Fixture_Property_Section( 'color', 'red' ) ];
			},
			10,
			3
		);

		$this->assertSameCss( '.mine-1{color:red;}', $this->build() );
		$this->assertSame( [ 'fixture', [ 'a' => 1 ] ], $seen );
	}

	/**
	 * Something that is not a section is dropped with a notice, and the other sections still write.
	 *
	 * @return void
	 */
	public function testItemsThatAreNotSectionsAreDropped(): void {
		$this->setExpectedIncorrectUsage( 'kadence_blocks_css_sections' );

		add_filter(
			'kadence_blocks_css_sections',
			static function ( array $sections ) {
				return array_merge( [ 'nope' ], $sections );
			}
		);

		$this->assertSameCss( '.fixture-1{color:blue;}', $this->build() );
	}

	/**
	 * A filter that does not return a list leaves the sections as they were, with a notice.
	 *
	 * @return void
	 */
	public function testAFilterThatReturnsNoListKeepsTheSections(): void {
		$this->setExpectedIncorrectUsage( 'kadence_blocks_css_sections' );

		add_filter( 'kadence_blocks_css_sections', '__return_false' );

		$this->assertSameCss( '.fixture-1{color:blue;}', $this->build() );
	}

	/**
	 * The builder of a block can be replaced by the builder of a plugin, which is the way to build the CSS of a new block.
	 *
	 * @return void
	 */
	public function testBuilderClassCanBeReplaced(): void {
		$seen = [];

		add_filter(
			'kadence_blocks_css_builder_class',
			static function ( string $class_name, string $block_name, $block ) use ( &$seen ) {
				$seen = [ $class_name, $block_name, get_class( $block ) ];

				return Replacement_Builder::class;
			},
			10,
			3
		);

		$this->assertSameCss( '.replacement-1{color:red;}', $this->build() );
		$this->assertSame( [ Fixture_Builder::class, 'fixture', Fake_Block::class ], $seen );
	}

	/**
	 * A value from the filter that is not a usable builder is ignored with a notice, and the builder of the block runs: a mistake
	 * in a filter must not stop the page.
	 *
	 * @dataProvider unusableBuilderProvider
	 *
	 * @param mixed $value What the filter returns.
	 *
	 * @return void
	 */
	public function testAnUnusableReplacementIsIgnoredWithANotice( $value ): void {
		$this->setExpectedIncorrectUsage( 'kadence_blocks_css_builder_class' );

		add_filter(
			'kadence_blocks_css_builder_class',
			static function () use ( $value ) {
				return $value;
			}
		);

		$this->assertSameCss( '.fixture-1{color:blue;}', $this->build() );
	}

	/**
	 * A filter that returns the builder it was given changes nothing and raises no notice.
	 *
	 * @return void
	 */
	public function testTheSameBuilderIsNotAMistake(): void {
		add_filter(
			'kadence_blocks_css_builder_class',
			static function ( $builder_class ) {
				return $builder_class;
			}
		);

		$this->assertSameCss( '.fixture-1{color:blue;}', $this->build() );
	}

	/**
	 * Builders that do not extend the base class but run their own sections get the same sections filter.
	 *
	 * @return void
	 */
	public function testBuildersOutsideTheBaseClassAreFilteredToo(): void {
		$this->assertSameCss( '.duck-1{color:green;}', $this->build( Duck_Builder::class ) );

		add_filter( 'kadence_blocks_css_sections', '__return_empty_array' );

		$this->assertSameCss( '', $this->build( Duck_Builder::class ) );
	}

	/**
	 * The built action tells what was built, with the CSS, once per build.
	 *
	 * @return void
	 */
	public function testBuiltActionFires(): void {
		$calls = [];

		add_action(
			'kadence_blocks_css_built',
			static function ( string $block_name, array $attributes, $output, string $unique_id ) use ( &$calls ) {
				$calls[] = [ $block_name, $attributes, $output, $unique_id ];
			},
			10,
			4
		);

		$this->build();

		$this->assertCount( 1, $calls );
		$this->assertSame( 'fixture', $calls[0][0] );
		$this->assertSame( [ 'a' => 1 ], $calls[0][1] );
		$this->assertSameCss( '.fixture-1{color:blue;}', $calls[0][2] );
		$this->assertSame( '1', $calls[0][3] );
	}

	/**
	 * The values a filter should not return in place of a builder class.
	 *
	 * @return Generator
	 */
	public static function unusableBuilderProvider(): Generator {
		yield 'a list' => [ 'value' => [ Fixture_Builder::class ] ];
		yield 'nothing' => [ 'value' => null ];
		yield 'a number' => [ 'value' => 5 ];
		yield 'a class that does not exist' => [ 'value' => 'Not_A_Builder_Class' ];
		yield 'a class without a build method' => [ 'value' => \stdClass::class ];
		yield 'an abstract class' => [ 'value' => Block_Builder::class ];
	}

	/**
	 * Build the CSS of a block the way a `build_css()` method does.
	 *
	 * @param string $builder The builder class.
	 *
	 * @return string The CSS built.
	 */
	private function build( string $builder = Fixture_Builder::class ): string {
		$css = Builder_Factory::build( $builder, new Fake_Block(), 'fixture', [ 'a' => 1 ], new Kadence_Blocks_CSS(), '1', 'def' );

		return $css ?? '';
	}

	/**
	 * Assert the CSS built is the expected CSS, whatever the whitespace.
	 *
	 * @param string $expected The expected CSS.
	 * @param string $actual   The CSS built.
	 *
	 * @return void
	 */
	private function assertSameCss( string $expected, string $actual ): void {
		$this->assertSame( $this->minify( $expected ), $this->minify( $actual ) );
	}

	/**
	 * Remove the whitespace of a stylesheet.
	 *
	 * @param string $css The stylesheet.
	 *
	 * @return string The stylesheet without whitespace.
	 */
	private function minify( string $css ): string {
		return preg_replace( '/\s+/', '', $css ) ?? '';
	}
}
