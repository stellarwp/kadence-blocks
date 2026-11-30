<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders\Blocks;

use Generator;
use Kadence_Blocks_CSS;
use Kadence_Blocks_Vector_Block;
use KadenceWP\KadenceBlocks\Css_Builders\Blocks\Vector_Builder;
use KadenceWP\KadenceBlocks\Css_Builders\Builder_Factory;
use Tests\Support\Classes\TestCase;

/**
 * The Vector builder writes the same CSS as the `build_css()` method of the block.
 */
final class Vector_BuilderTest extends TestCase {

	/**
	 * The builder and the block write the same CSS for the same attributes.
	 *
	 * @dataProvider attributesProvider
	 *
	 * @param array<string, mixed> $attributes The block attributes.
	 *
	 * @return void
	 */
	public function testWritesTheSameCssAsTheBlock( array $attributes ): void {
		$block = Kadence_Blocks_Vector_Block::get_instance();

		$expected = $block->build_css( $attributes, new Kadence_Blocks_CSS(), '1', 'def' );
		$actual   = Builder_Factory::build( Vector_Builder::class, $block, 'vector', $attributes, new Kadence_Blocks_CSS(), '1', 'def' );

		$this->assertSame( $expected, $actual );
	}

	/**
	 * The attributes of a vector that sets everything the builder reads write CSS, so the comparison is not of two empty strings.
	 *
	 * @return void
	 */
	public function testAFullyStyledVectorWritesCss(): void {
		$css = Builder_Factory::build( Vector_Builder::class, Kadence_Blocks_Vector_Block::get_instance(), 'vector', self::everything(), new Kadence_Blocks_CSS(), '1', 'def' );

		$this->assertStringContainsString( '.kb-vector-container1 svg', $css ?? '' );
		$this->assertStringContainsString( 'max-width', $css ?? '' );
	}

	/**
	 * Vectors without an alignment, with one, and with their spacing and size set for each device.
	 *
	 * @return Generator
	 */
	public static function attributesProvider(): Generator {
		yield 'no attributes' => [ 'attributes' => [] ];
		yield 'an alignment' => [ 'attributes' => [ 'align' => 'left' ] ];
		yield 'margin and padding' => [
			'attributes' => [
				'margin'        => [ 1, 2, 3, 4 ],
				'marginUnit'    => 'em',
				'padding'       => [ 5, '', 7, 8 ],
				'paddingUnit'   => 'rem',
				'tabletPadding' => [ 1, 1, 1, 1 ],
				'mobileMargin'  => [ 2, 2, 2, 2 ],
			],
		];
		yield 'a maximum width for each device' => [
			'attributes' => [
				'maxWidth'     => [ 100, 200, 300 ],
				'maxWidthUnit' => '%',
			],
		];
		yield 'everything' => [ 'attributes' => self::everything() ];
	}

	/**
	 * Attributes that set everything the builder reads.
	 *
	 * @return array<string, mixed>
	 */
	private static function everything(): array {
		return [
			'align'         => 'wide',
			'margin'        => [ 1, 2, 3, 4 ],
			'tabletMargin'  => [ 5, 6, 7, 8 ],
			'padding'       => [ 9, 10, 11, 12 ],
			'mobilePadding' => [ 13, 14, 15, 16 ],
			'maxWidth'      => [ 120, 100, 80 ],
			'maxWidthUnit'  => 'px',
		];
	}
}
