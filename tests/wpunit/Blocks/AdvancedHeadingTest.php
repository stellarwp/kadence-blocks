<?php
// cspell:ignore fontvariants -- the array key `maybe_add_google_font()` stores variants under.

namespace Tests\wpunit\Blocks;

use Kadence_Blocks_Advancedheading_Block;
use Kadence_Blocks_CSS;
use Kadence_Blocks_Google_Fonts;
use KadenceWP\KadenceBlocks\Design_Tokens\Database\Token_Store;
use Tests\Support\Classes\KadenceBlocksUnit;

class AdvancedHeadingTest extends KadenceBlocksUnit {
	/**
	 * Block name.
	 *
	 * @var string
	 */
	protected $block_name = 'advancedheading';

	/**
	 * Block instance.
	 *
	 * @var Kadence_Blocks_Advancedheading_Block
	 */
	protected $block;

	protected function setUp(): void {
		parent::setUp();
		$this->block = new Kadence_Blocks_Advancedheading_Block();
	}

	public function test_get_html_tag_only_allows_heading_levels_1_to_6(): void {
		$allowed = [ 'heading', 'p', 'span', 'div' ];

		$cases = [
			[ 3, 'h3' ],
			[ '4', 'h4' ],
			[ 7, 'h2' ],
			[ 'x onfocus=alert(1)', 'h2' ],
			[ '4 onfocus=alert(1)', 'h2' ],
			[ -4, 'h2' ],
			[ '1e1', 'h2' ],
			[ null, 'h2' ],
		];

		foreach ( $cases as [ $level, $expected ] ) {
			$attributes = [
				'htmlTag' => 'heading',
				'level'   => $level,
			];

			$this->assertSame( $expected, $this->block->get_html_tag( $attributes, 'htmlTag', 'h2', $allowed, 'level' ) );
		}
	}

	/**
	 * A plain heading (no icon/gradient) with a dynamic link must derive its href from the
	 * (per-post) link attribute, not from the saved $content markup.
	 *
	 * In FSE query loops the saved markup is resolved once with the first post's context and
	 * reused for every item, so $content arrives with a stale, already-baked href. build_html()
	 * must overwrite it from $attributes['link'] (which still holds the per-post shortcode),
	 * matching the single button block and the heading's icon/gradient path.
	 *
	 * @see Dynamic Link URL wrong in FSE archive Query Loop (Advanced Heading).
	 */
	public function testPlainHeadingResolvesDynamicLinkFromAttributeNotBakedContent() {
		$shortcode = 'kb_test_dynamic_link';
		$resolved  = 'https://example.com/correct-per-post/';
		add_shortcode(
			$shortcode,
			function () use ( $resolved ) {
				return $resolved;
			}
		);

		$unique_id  = '123_abcd';
		$link_value = '[' . $shortcode . ']';
		$attributes = [
			'uniqueID' => $unique_id,
			'link'     => $link_value,
		];

		// Simulate the query-loop bug: $content arrives with a stale href baked to a different
		// (first) post, while the link attribute still carries the per-post shortcode.
		$stale_url     = 'https://example.com/stale-first-post/';
		$saved_content = '<a class="kb-advanced-heading-link" href="' . $stale_url . '"><h2 class="kt-adv-heading' . $unique_id . '">Title</h2></a>';

		$block_instance = $this->generate_block_instance( 'kadence/' . $this->block_name, $attributes );

		$html = $this->block->build_html( $attributes, $unique_id, $saved_content, $block_instance );

		remove_shortcode( $shortcode );

		$this->assertStringContainsString( 'href="' . $resolved . '"', $html, 'Dynamic link should be resolved from the per-post attribute.' );
		$this->assertStringNotContainsString( $stale_url, $html, 'Stale baked href should be overwritten.' );
		$this->assertStringNotContainsString( $link_value, $html, 'Raw link shortcode should not survive in the output.' );
	}

	/**
	 * A static (non-shortcode) link must pass through build_html untouched.
	 */
	public function testPlainHeadingLeavesStaticLinkUntouched() {
		$unique_id  = '456_1234';
		$static_url = 'https://example.com/static/';
		$attributes = [
			'uniqueID' => $unique_id,
			'link'     => $static_url,
		];

		$saved_content = '<h2 class="kt-adv-heading' . $unique_id . '"><a class="kb-advanced-heading-link" href="' . $static_url . '">Title</a></h2>';

		$block_instance = $this->generate_block_instance( 'kadence/' . $this->block_name, $attributes );

		$html = $this->block->build_html( $attributes, $unique_id, $saved_content, $block_instance );

		$this->assertStringContainsString( 'href="' . $static_url . '"', $html, 'Static link should be preserved.' );
	}

	/**
	 * A heading taking its family from a preset requests that preset's weight alongside it, so the
	 * browser loads the real face rather than synthesizing one over the upright default.
	 *
	 * @return void
	 */
	public function testAPresetFamilyIsRequestedAtThePresetsOwnWeight(): void {
		$fonts = $this->buildCssForSeededPreset( '700', [] );

		$this->assertArrayHasKey( 'Inter', $fonts, 'The preset family should be enqueued.' );
		$this->assertSame( [ '700' ], $fonts['Inter']['fontvariants'], 'The preset weight should be requested.' );
	}

	/**
	 * A weight of 400 is asked for as `regular`, the variant spelling the rest of the plugin uses for
	 * the upright default.
	 *
	 * @return void
	 */
	public function testAPresetWeightOfFourHundredIsRequestedAsRegular(): void {
		$fonts = $this->buildCssForSeededPreset( '400', [] );

		$this->assertSame( [ 'regular' ], $fonts['Inter']['fontvariants'] );
	}

	/**
	 * A variant the block states itself is a direct statement about the face and outranks the preset's
	 * weight, matching the precedence the rendered `font-weight` already follows.
	 *
	 * @return void
	 */
	public function testAnInstanceFontVariantOutranksThePresetWeight(): void {
		$fonts = $this->buildCssForSeededPreset( '700', [ 'fontVariant' => '300italic' ] );

		$this->assertSame( [ '300italic' ], $fonts['Inter']['fontvariants'] );
	}

	/**
	 * A weight the block sets itself is what the CSS emits, so it is also what gets requested — the
	 * preset's weight applies only where the block states none.
	 *
	 * @return void
	 */
	public function testAnInstanceFontWeightOutranksThePresetWeight(): void {
		$fonts = $this->buildCssForSeededPreset( '700', [ 'fontWeight' => '300' ] );

		$this->assertSame( [ '300' ], $fonts['Inter']['fontvariants'] );
	}

	/**
	 * A preset that names no weight asks for no variant, leaving the family to load exactly as it did
	 * before the weight was bridged rather than requesting a face nothing named.
	 *
	 * @return void
	 */
	public function testAPresetWithNoWeightRequestsNoVariant(): void {
		$fonts = $this->buildCssForSeededPreset( null, [] );

		$this->assertArrayHasKey( 'Inter', $fonts, 'The family should still be enqueued.' );
		$this->assertSame( [], $fonts['Inter']['fontvariants'], 'No variant should be requested.' );
	}

	/**
	 * A heading whose size slots hold design-token aliases renders each alias as its token variable at its
	 * own breakpoint, with no unit appended, so the saved page agrees with the editor canvas.
	 *
	 * @return void
	 */
	public function testTokenAliasFontSizesRenderAsTokenVariablesPerBreakpoint(): void {
		$css        = new Kadence_Blocks_CSS();
		$attributes = [
			'uniqueID' => '321_abcd',
			'sizeType' => 'px',
			'fontSize' => [
				'{primitive.dimension.font-size.xl}',
				'{primitive.dimension.font-size.lg}',
				'{primitive.dimension.font-size.md}',
			],
		];

		$output = $this->block->build_css( $attributes, $css, '321_abcd', '321_abcd' );

		$this->assertStringContainsString( 'font-size:var(--kb-token--primitive--dimension--font-size--xl)', $output, 'Desktop alias must render as its token variable.' );
		$this->assertStringContainsString( 'font-size:var(--kb-token--primitive--dimension--font-size--lg)', $output, 'Tablet alias must render as its token variable.' );
		$this->assertStringContainsString( 'font-size:var(--kb-token--primitive--dimension--font-size--md)', $output, 'Mobile alias must render as its token variable.' );
		$this->assertStringNotContainsString( '}px', $output, 'No alias may reach the page with a unit glued to it.' );
	}

	/**
	 * A heading whose size slot holds an alias the active library does not back emits no font-size of its
	 * own, so the block-default rule wins — the same fallback the editor shows for that value.
	 *
	 * @return void
	 */
	public function testUnbackedTokenAliasFontSizeEmitsNoDeclaration(): void {
		$css        = new Kadence_Blocks_CSS();
		$attributes = [
			'uniqueID' => '987_abcd',
			'sizeType' => 'px',
			'fontSize' => [ '{primitive.dimension.font-size.does-not-exist}', '', '' ],
		];

		$output = $this->block->build_css( $attributes, $css, '987_abcd', '987_abcd' );

		$this->assertStringNotContainsString( 'font-size:', $output );
	}

	/**
	 * A heading with a border width and no border color writes a transparent border, as 3.7.12 did, instead
	 * of falling back to the text color.
	 *
	 * @return void
	 */
	public function testBorderWidthWithoutColorRendersTransparent(): void {
		$css        = new Kadence_Blocks_CSS();
		$attributes = [
			'uniqueID'    => '555_abcd',
			'borderStyle' => [
				[
					'top'    => [ '', 'solid', '2' ],
					'right'  => [ '', 'solid', '2' ],
					'bottom' => [ '', 'solid', '2' ],
					'left'   => [ '', 'solid', '2' ],
					'unit'   => 'px',
				],
			],
		];

		$output = $this->block->build_css( $attributes, $css, '555_abcd', '555_abcd' );

		$this->assertStringContainsString( 'border-top:2px solid transparent', $output, 'A stored width with no color stays transparent.' );
	}

	/**
	 * A heading whose size slot holds a plain number keeps rendering the number with its unit, so the alias
	 * branch changes nothing for a block that never picked a token.
	 *
	 * @return void
	 */
	public function testNumericFontSizeStillRendersWithItsUnit(): void {
		$css        = new Kadence_Blocks_CSS();
		$attributes = [
			'uniqueID' => '654_abcd',
			'sizeType' => 'px',
			'fontSize' => [ '40', '', '' ],
		];

		$output = $this->block->build_css( $attributes, $css, '654_abcd', '654_abcd' );

		$this->assertStringContainsString( 'font-size:40px', $output );
	}

	/**
	 * A heading whose Link Color and Hover Color hold a Style Library color alias renders each as its token
	 * variable on the link and its hover rule, so the link follows later edits to that color.
	 *
	 * @return void
	 */
	public function testLinkColorAliasesRenderAsTokenVariables(): void {
		$css        = new Kadence_Blocks_CSS();
		$attributes = [
			'uniqueID'       => '135_abcd',
			'linkColor'      => '{semantic.color.border}',
			'linkHoverColor' => '{primitive.color.brand.secondary}',
		];

		$output = $this->block->build_css( $attributes, $css, '135_abcd', '135_abcd' );

		$this->assertMatchesRegularExpression(
			'/ a[^{]*\{[^}]*color:var\(--kb-token--semantic--color--border\)/',
			$output,
			'The link color alias must render as its token variable on the link rule.'
		);
		$this->assertMatchesRegularExpression(
			'/ a:hover[^{]*\{[^}]*color:var\(--kb-token--primitive--color--brand--secondary\)/',
			$output,
			'The hover color alias must render as its token variable on the hover rule.'
		);
	}

	/**
	 * A heading whose Link Color and Hover Color hold a custom hex or a legacy palette slug renders them
	 * exactly as before, so moving the fields to the Style Library picker changes nothing already saved.
	 *
	 * @return void
	 */
	public function testLiteralAndPaletteLinkColorsRenderAsBefore(): void {
		$css        = new Kadence_Blocks_CSS();
		$attributes = [
			'uniqueID'       => '246_abcd',
			'linkColor'      => '#123456',
			'linkHoverColor' => 'palette3',
		];

		$output = $this->block->build_css( $attributes, $css, '246_abcd', '246_abcd' );

		$this->assertStringContainsString( 'color:#123456', $output, 'A custom hex link color must render as the hex.' );
		$this->assertStringContainsString( 'color:var(--global-palette3, #1A202C)', $output, 'A palette slug hover color must render as its global palette variable.' );
	}

	/**
	 * Seed a preset carrying a family (and optionally a weight), build the block's CSS for a heading
	 * with no family of its own, and return the Google fonts the build collected.
	 *
	 * @param string|null          $weight The preset's font weight, or null to set none.
	 * @param array<string, mixed> $extra  Extra block attributes, for the precedence cases.
	 *
	 * @return array<string, array<string, mixed>> The collected Google fonts, keyed by family.
	 */
	private function buildCssForSeededPreset( ?string $weight, array $extra ): array {
		$tokens = [ 'typography' => 'Inter' ];

		if ( null !== $weight ) {
			$tokens['fontWeight'] = $weight;
		}

		$document = [
			'$extensions' => [
				'com.kadence.designTokens' => [
					'presets' => [
						'kadence/advancedheading' => [
							'preset-font-test' => [
								'label'  => 'Font Test',
								'tokens' => $tokens,
							],
						],
					],
				],
			],
		];

		/** @var Token_Store $store */
		$store = kadence_blocks()->get( Token_Store::class );
		$store->save_document( (string) wp_json_encode( $document ), Token_Store::default_slug() );

		$css = new Kadence_Blocks_CSS();
		$css->clear();
		Kadence_Blocks_Google_Fonts::$gfonts = [];

		// `typography` is deliberately absent: the preset bridge fires only where the block names no
		// family of its own, which is the whole case under test.
		$attributes = array_merge(
			[
				'uniqueID' => '789_1234',
				'kbPreset' => 'preset-font-test',
			],
			$extra
		);

		$this->block->build_css( $attributes, $css, '789_1234', '789_1234' );

		// Read the collector rather than the builder: `build_css` ends in `css_output()`, which hands the
		// fonts it gathered to `Kadence_Blocks_Google_Fonts` and then clears its own list, so by the time
		// this returns the builder holds nothing. The collector is also what actually prints the tag.
		return Kadence_Blocks_Google_Fonts::$gfonts;
	}
}
