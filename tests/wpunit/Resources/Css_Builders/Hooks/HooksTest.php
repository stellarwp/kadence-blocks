<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders\Hooks;

use Generator;
use Kadence_Blocks_CSS;
use KadenceWP\KadenceBlocks\Css_Builders\Block_Builder;
use KadenceWP\KadenceBlocks\Css_Builders\Builder_Factory;
use Tests\Support\Classes\TestCase;
use Tests\wpunit\Resources\Css_Builders\Fake_Block;
use Tests\wpunit\Resources\Css_Builders\Reporting_Builder;

/**
 * The hooks that let other code change how the CSS of a block is built.
 */
final class HooksTest extends TestCase {

	/**
	 * Without a callback the builder writes what its sections write.
	 *
	 * @return void
	 */
	public function testNothingChangesWithoutCallbacks(): void {
		$this->assertSame( '.fixture-1{color:blue;}', $this->build() );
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
				return array_merge( $sections, [ new Fixture_Section( '.added-{id}', 'display', 'none' ) ] );
			}
		);

		$this->assertSame( '.fixture-1{color:blue;}.added-1{display:none;}', $this->build() );
	}

	/**
	 * Sections can be removed.
	 *
	 * @return void
	 */
	public function testSectionsCanBeRemoved(): void {
		add_filter( 'kadence_blocks_css_sections', '__return_empty_array' );

		$this->assertSame( '', $this->build() );
	}

	/**
	 * Sections can be replaced, and the filter knows the block and its attributes.
	 *
	 * @return void
	 */
	public function testSectionsCanBeReplacedAndTheFilterKnowsTheBlock(): void {
		$seen = [];

		add_filter(
			'kadence_blocks_css_sections',
			static function ( array $sections, string $block_name, array $attributes ) use ( &$seen ) {
				$seen = [ $block_name, $attributes ];

				return [ new Fixture_Section( '.mine-{id}', 'color', 'red' ) ];
			},
			10,
			3
		);

		$this->assertSame( '.mine-1{color:red;}', $this->build() );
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

		$this->assertSame( '.fixture-1{color:blue;}', $this->build() );
	}

	/**
	 * The builder class can be replaced, and the filter knows the builder, the block name and the block.
	 *
	 * @return void
	 */
	public function testBuilderClassCanBeReplaced(): void {
		$seen = [];

		add_filter(
			'kadence_blocks_css_builder_class',
			static function ( string $class_name, string $block_name, $block ) use ( &$seen ) {
				$seen = [ $class_name, $block_name, get_class( $block ) ];

				return Reporting_Builder::class;
			},
			10,
			3
		);

		$this->assertSame( $this->minify( 'fixture|public from builder|1|1|def' ), $this->build() );
		$this->assertSame( [ Fixture_Builder::class, 'fixture', Fake_Block::class ], $seen );
	}

	/**
	 * A value that is not a usable builder is ignored with a notice, and the builder of the block runs.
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

		$this->assertSame( '.fixture-1{color:blue;}', $this->build() );
	}

	/**
	 * The built action tells what was built, once per build.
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

		$css = $this->build();

		$this->assertSame( [ [ 'fixture', [ 'a' => 1 ], $css, '1' ] ], $calls );
	}

	/**
	 * Values a filter should not return in place of a builder class.
	 *
	 * @return Generator
	 */
	public static function unusableBuilderProvider(): Generator {
		yield 'a list' => [ 'value' => [ Fixture_Builder::class ] ];
		yield 'nothing' => [ 'value' => null ];
		yield 'a class that does not exist' => [ 'value' => 'Not_A_Builder_Class' ];
		yield 'a class without a build method' => [ 'value' => \stdClass::class ];
		yield 'an abstract class' => [ 'value' => Block_Builder::class ];
	}

	/**
	 * Build the CSS of a block the way a `build_css()` method does.
	 *
	 * @return string The CSS built, without whitespace.
	 */
	private function build(): string {
		$css = Builder_Factory::build( Fixture_Builder::class, new Fake_Block(), 'fixture', [ 'a' => 1 ], new Kadence_Blocks_CSS(), '1', 'def' );

		return $this->minify( $css ?? '' );
	}

	/**
	 * Remove the whitespace of a string, so CSS compares whatever its layout.
	 *
	 * @param string $text The text.
	 *
	 * @return string The text without whitespace.
	 */
	private function minify( string $text ): string {
		return preg_replace( '/\s+/', '', $text ) ?? '';
	}
}
