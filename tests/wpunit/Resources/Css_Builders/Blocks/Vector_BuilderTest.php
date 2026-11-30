<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders\Blocks;

use Generator;
use Kadence_Blocks_CSS;
use Kadence_Blocks_Vector_Block;
use Tests\Support\Classes\TestCase;

/**
 * The Vector block writes the CSS its original `build_css()` wrote, now built from sections.
 */
final class Vector_BuilderTest extends TestCase {

	/**
	 * The CSS of the block for the attributes is the CSS recorded from the original method.
	 *
	 * @dataProvider attributesProvider
	 *
	 * @param array<string, mixed> $attributes The block attributes.
	 * @param string               $expected   The CSS the original method wrote.
	 *
	 * @return void
	 */
	public function testWritesTheCssTheBlockAlwaysWrote( array $attributes, string $expected ): void {
		$css = Kadence_Blocks_Vector_Block::get_instance()->build_css( $attributes, new Kadence_Blocks_CSS(), '1', 'def' );

		$this->assertSame( $expected, $css );
	}

	/**
	 * Vectors without an alignment, with one, and with their spacing and size set for each device.
	 *
	 * @return Generator
	 */
	public static function attributesProvider(): Generator {
		yield 'no attributes' => [
			'attributes' => [],
			'expected'   => '.kb-vector-container1{display:flex;justify-content:center;}',
		];
		yield 'an alignment' => [
			'attributes' => [ 'align' => 'left', 'padding' => [ 1, 1, 1, 1 ] ],
			'expected'   => '.kb-vector-container1{padding-top:1px;padding-right:1px;padding-bottom:1px;padding-left:1px;}',
		];
		yield 'margin and padding' => [
			'attributes' => [
				'margin'        => [ 1, 2, 3, 4 ],
				'marginUnit'    => 'em',
				'padding'       => [ 5, '', 7, 8 ],
				'paddingUnit'   => 'rem',
				'tabletPadding' => [ 1, 1, 1, 1 ],
				'mobileMargin'  => [ 2, 2, 2, 2 ],
			],
			'expected'   => '.kb-vector-container1{margin-top:1px;margin-right:2px;margin-bottom:3px;margin-left:4px;padding-top:5px;padding-bottom:7px;padding-left:8px;display:flex;justify-content:center;}@media all and (max-width: 1024px){.kb-vector-container1{padding-top:1px;padding-right:1px;padding-bottom:1px;padding-left:1px;}}@media all and (max-width: 767px){.kb-vector-container1{margin-top:2px;margin-right:2px;margin-bottom:2px;margin-left:2px;}}',
		];
		yield 'a maximum width for each device' => [
			'attributes' => [
				'maxWidth'     => [ 100, 200, 300 ],
				'maxWidthUnit' => '%',
			],
			'expected'   => '.kb-vector-container1{display:flex;justify-content:center;}.kb-vector-container1 svg{max-width:100%;}@media all and (max-width: 1024px){.kb-vector-container1 svg{max-width:200%;}}@media all and (max-width: 767px){.kb-vector-container1 svg{max-width:300%;}}',
		];
		yield 'everything' => [
			'attributes' => [
				'align'         => 'wide',
				'margin'        => [ 1, 2, 3, 4 ],
				'tabletMargin'  => [ 5, 6, 7, 8 ],
				'padding'       => [ 9, 10, 11, 12 ],
				'mobilePadding' => [ 13, 14, 15, 16 ],
				'maxWidth'      => [ 120, 100, 80 ],
				'maxWidthUnit'  => 'px',
			],
			'expected'   => '.kb-vector-container1{margin-top:1px;margin-right:2px;margin-bottom:3px;margin-left:4px;padding-top:9px;padding-right:10px;padding-bottom:11px;padding-left:12px;}.kb-vector-container1 svg{max-width:120px;}@media all and (max-width: 1024px){.kb-vector-container1{margin-top:5px;margin-right:6px;margin-bottom:7px;margin-left:8px;}}@media all and (max-width: 1024px){.kb-vector-container1 svg{max-width:100px;}}@media all and (max-width: 767px){.kb-vector-container1{padding-top:13px;padding-right:14px;padding-bottom:15px;padding-left:16px;}.kb-vector-container1 svg{max-width:80px;}}',
		];
	}
}
