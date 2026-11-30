<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Rules;

use Generator;
use InvalidArgumentException;
use Kadence_Blocks_CSS;
use KadenceWP\KadenceBlocks\Css_Rules\Condition;
use KadenceWP\KadenceBlocks\Css_Rules\Css_Rules;
use KadenceWP\KadenceBlocks\Css_Rules\Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Source;
use KadenceWP\KadenceBlocks\Css_Rules\Unit;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;
use Tests\Support\Classes\TestCase;

/**
 * Every kind of rule writes the CSS of its saved values, on the right device and with the right unit.
 */
final class RulesTest extends TestCase {

	/**
	 * A rule writes the CSS for the attributes.
	 *
	 * @dataProvider ruleProvider
	 *
	 * @param callable             $rules      Makes the groups.
	 * @param array<string, mixed> $attributes The attributes.
	 * @param string               $expected   The CSS.
	 *
	 * @return void
	 */
	public function testARuleWritesItsCss( callable $rules, array $attributes, string $expected ): void {
		$this->assertSame( $expected, $this->build( $rules(), $attributes ) );
	}

	/**
	 * A value is written for each device, and a device without a value writes nothing.
	 *
	 * @return void
	 */
	public function testEachDeviceHasItsOwnMediaQuery(): void {
		$css = $this->build(
			[ Rule::group( '.a', [ Rule::length( 'width', Source::per_device( 'w', 'tw', 'mw' ), Unit::per_device( 'u', 'tu', 'mu' ) ) ] ) ],
			[
				'w'  => 10,
				'mw' => 30,
				'u'  => '%',
				'mu' => 'vw',
			]
		);

		$this->assertSame( '.a{width:10%;}@media all and (max-width: 767px){.a{width:30vw;}}', $css );
	}

	/**
	 * A helper that is not one a rule may call is refused.
	 *
	 * @return void
	 */
	public function testAHelperThatIsNotAllowedIsRefused(): void {
		$this->expectException( InvalidArgumentException::class );

		Rule::helper( 'add_property' );
	}

	/**
	 * A custom rule gets the attributes and the writer.
	 *
	 * @return void
	 */
	public function testACustomRuleGetsTheScopeAndTheWriter(): void {
		$css = $this->build(
			[
				Rule::group(
					'.a',
					[
						Rule::custom(
							static function ( Scope $scope, Writer $writer ): void {
								$writer->property( 1, 'order', (string) $scope->get( 'order' ) );
							}
						),
					]
				),
			],
			[ 'order' => 2 ]
		);

		$this->assertSame( '@media all and (max-width: 1024px){.a{order:2;}}', $css );
	}

	/**
	 * The rules of a group read from the object of an attribute, and only when its condition is met.
	 *
	 * @return void
	 */
	public function testAGroupReadsFromAScopeWhenItsConditionIsMet(): void {
		$groups = [
			Rule::group( '.a', [ Rule::value( 'color', 'color' ) ], 'style', Condition::filled( 'show' ) ),
		];

		$this->assertSame(
			'.a{color:red;}',
			$this->build(
				$groups,
				[
					'show'  => 1,
					'style' => [ [ 'color' => 'red' ] ],
				] 
			) 
		);
		$this->assertSame(
			'',
			$this->build(
				$groups,
				[
					'show'  => 0,
					'style' => [ [ 'color' => 'red' ] ],
				] 
			) 
		);
	}

	/**
	 * The placeholders of a selector are replaced.
	 *
	 * @return void
	 */
	public function testPlaceholdersAreReplaced(): void {
		$css = $this->build(
			[ Rule::group( '{base} .title{id}', [ Rule::value( 'color', 'color' ) ] ) ],
			[ 'color' => 'red' ],
			[
				'base' => '.box',
				'id'   => '7',
			] 
		);

		$this->assertSame( '.box .title7{color:red;}', $css );
	}

	/**
	 * The rules of every kind.
	 *
	 * @return Generator
	 */
	public static function ruleProvider(): Generator {
		yield 'a value' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::value( 'text-align', 'align' ) ] ) ];
			},
			'attributes' => [ 'align' => 'center' ],
			'expected'   => '.a{text-align:center;}',
		];
		yield 'a value that is mapped' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::value( 'align-items', Source::attribute( 'align' ), [ 'right' => 'flex-end' ] ) ] ) ];
			},
			'attributes' => [ 'align' => 'right' ],
			'expected'   => '.a{align-items:flex-end;}',
		];
		yield 'a value that is not mapped' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::value( 'align-items', Source::attribute( 'align' ), [ 'right' => 'flex-end' ] ) ] ) ];
			},
			'attributes' => [ 'align' => 'center' ],
			'expected'   => '',
		];
		yield 'a color with its opacity' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::color( 'background', 'bg', 'bgOpacity' ) ] ) ];
			},
			'attributes' => [
				'bg'        => '#000000',
				'bgOpacity' => 0.5,
			],
			'expected'   => '.a{background:rgba(0, 0, 0, 0.5);}',
		];
		yield 'only an opacity, with a fallback color' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::color( 'background', 'bg', 'bgOpacity', '#f2f2f2' ) ] ) ];
			},
			'attributes' => [ 'bgOpacity' => 0.5 ],
			'expected'   => '.a{background:rgba(242, 242, 242, 0.5);}',
		];
		yield 'a length, which writes nothing for zero' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::length( 'width', 'width' ) ] ) ];
			},
			'attributes' => [ 'width' => 0 ],
			'expected'   => '',
		];
		yield 'a length, which writes zero when zero is a length' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::length( 'margin-top', 'margin', 'px', true ) ] ) ];
			},
			'attributes' => [ 'margin' => '0' ],
			'expected'   => '.a{margin-top:0px;}',
		];
		yield 'a length with a saved unit' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::length( 'width', 'width', 'widthUnit' ) ] ) ];
			},
			'attributes' => [
				'width'     => 5,
				'widthUnit' => 'em',
			],
			'expected'   => '.a{width:5em;}',
		];
		yield 'the four sides' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::sides( 'padding-%s', 'padding', 'unit' ) ] ) ];
			},
			'attributes' => [
				'padding' => [ 1, '', 3, 'x' ],
				'unit'    => 'rem',
			],
			'expected'   => '.a{padding-top:1rem;padding-bottom:3rem;}',
		];
		yield 'a font' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', Rule::font(), 'font' ) ];
			},
			'attributes' => [
				'font' => [
					[
						'size'          => [ 20, 18, 16 ],
						'lineHeight'    => [ 30, 28, 26 ],
						'lineType'      => '',
						'letterSpacing' => 2,
						'textTransform' => 'uppercase',
						'style'         => 'italic',
						'weight'        => '700',
					],
				],
			],
			'expected'   => '.a{font-size:20px;line-height:30;letter-spacing:2px;text-transform:uppercase;font-style:italic;font-weight:700;}@media all and (max-width: 1024px){.a{font-size:18px;line-height:28;}}@media all and (max-width: 767px){.a{font-size:16px;line-height:26;}}',
		];
		yield 'a font without a saved line unit' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', Rule::font(), 'font' ) ];
			},
			'attributes' => [ 'font' => [ [ 'lineHeight' => [ 30 ] ] ] ],
			'expected'   => '.a{line-height:30px;}',
		];
		yield 'a shadow that inherits from the device before it' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::shadow( Source::per_device( 'shadow', 'tabletShadow', 'mobileShadow' ) ) ] ) ];
			},
			'attributes' => [
				'shadow'       => [
					[
						'color'   => '#000000',
						'opacity' => 0.2,
						'hOffset' => 1,
						'vOffset' => 2,
						'blur'    => 3,
						'spread'  => 0,
						'inset'   => false,
					],
				],
				'tabletShadow' => [
					[
						'color'   => '#000000',
						'opacity' => 0.2,
						'hOffset' => 5,
						'vOffset' => '',
						'blur'    => 3,
						'spread'  => 0,
						'inset'   => false,
					],
				],
			],
			'expected'   => '.a{box-shadow:1px 2px 3px 0px rgba(0, 0, 0, 0.2);}@media all and (max-width: 1024px){.a{box-shadow:5px 2px 3px 0px rgba(0, 0, 0, 0.2);}}',
		];
		yield 'a tablet shadow saved without a desktop shadow' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::shadow( Source::per_device( 'shadow', 'tabletShadow', 'mobileShadow' ) ) ] ) ];
			},
			'attributes' => [
				'tabletShadow' => [
					[
						'color'   => '#000000',
						'opacity' => 0.2,
						'hOffset' => 5,
						'vOffset' => 6,
						'blur'    => 3,
						'spread'  => 0,
						'inset'   => false,
					],
				],
			],
			'expected'   => '@media all and (max-width: 1024px){.a{box-shadow:5px 6px 3px 0px rgba(0, 0, 0, 0.2);}}',
		];
		yield 'the default shadow when none is saved' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::shadow( Source::per_device( 'shadow', 'tabletShadow', 'mobileShadow' ), '0 0 4px red' ) ] ) ];
			},
			'attributes' => [],
			'expected'   => '.a{box-shadow:0 0 4px red;}',
		];
		yield 'a fixed value on tablet' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::fixed( 'display', 'block', 1 ) ] ) ];
			},
			'attributes' => [],
			'expected'   => '@media all and (max-width: 1024px){.a{display:block;}}',
		];
		yield 'rules within the object of an attribute' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::within( 'font', [ Rule::value( 'font-style', 'style' ) ] ), Rule::value( 'color', 'color' ) ] ) ];
			},
			'attributes' => [
				'font'  => [ [ 'style' => 'italic' ] ],
				'color' => 'red',
			],
			'expected'   => '.a{font-style:italic;color:red;}',
		];
		yield 'rules that apply when a condition is met' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::when( Condition::numeric( 'sizes', 1 ), [ Rule::fixed( 'order', '1' ) ] ) ] ) ];
			},
			'attributes' => [ 'sizes' => [ 'x', '4' ] ],
			'expected'   => '.a{order:1;}',
		];
		yield 'rules that do not apply when the condition is not met' => [
			'rules'      => static function () {
				return [
					Rule::group(
						'.a',
						[
							Rule::when(
								Condition::matches(
									static function () {
										return false;
									} 
								),
								[ Rule::fixed( 'order', '1' ) ] 
							),
						] 
					),
				];
			},
			'attributes' => [],
			'expected'   => '',
		];
		yield 'the properties of a saved choice, for each device' => [
			'rules'      => static function () {
				return [
					Rule::group(
						'.a',
						[
							Rule::variants(
								Source::suffixed( 'align' ),
								[
									'left' => [ 'justify-content' => 'flex-start' ],
									'top'  => [ 'display' => 'block' ],
								],
								[ 'justify-content' => 'flex-end' ],
								[ 'justify-content' => 'center' ]
							),
						]
					),
				];
			},
			'attributes' => [
				'alignTablet' => 'left',
				'alignMobile' => 'right',
			],
			'expected'   => '.a{justify-content:center;}@media all and (max-width: 1024px){.a{justify-content:flex-start;}}@media all and (max-width: 767px){.a{justify-content:flex-end;}}',
		];
		yield 'a color that has a default' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::color( 'color', 'missing', null, null, '#444444' ) ] ) ];
			},
			'attributes' => [],
			'expected'   => '.a{color:#444444;}',
		];
		yield 'one entry of a list' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::length( 'border-width', Source::entry( 'widths', 1 ) ) ] ) ];
			},
			'attributes' => [ 'widths' => [ 1, 3 ] ],
			'expected'   => '.a{border-width:3px;}',
		];
		yield 'a condition on the object of an attribute' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::fixed( 'fill', 'red' ) ], null, Condition::within( 'image', Condition::is( 'subtype', 'svg' ) ) ) ];
			},
			'attributes' => [ 'image' => [ [ 'subtype' => 'svg' ] ] ],
			'expected'   => '.a{fill:red;}',
		];
		yield 'a helper of the CSS builder' => [
			'rules'      => static function () {
				return [ Rule::group( '.a', [ Rule::helper( 'render_measure_output', [ 'pad', 'padding' ] ) ] ) ];
			},
			'attributes' => [ 'pad' => [ 1, 2, 3, 4 ] ],
			'expected'   => '.a{padding-top:1px;padding-right:2px;padding-bottom:3px;padding-left:4px;}',
		];
	}

	/**
	 * Build the CSS of groups.
	 *
	 * @param \KadenceWP\KadenceBlocks\Css_Rules\Group[] $groups     The groups.
	 * @param array<string, mixed>                       $attributes The attributes.
	 * @param array<string, string>                      $vars       The placeholders.
	 *
	 * @return string The CSS.
	 */
	private function build( array $groups, array $attributes, array $vars = [] ): string {
		return Css_Rules::build( 'test', $attributes, new Kadence_Blocks_CSS(), '1', $groups, $vars ) ?? '';
	}
}
