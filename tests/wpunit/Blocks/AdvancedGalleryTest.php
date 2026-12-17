<?php

namespace Tests\wpunit\Blocks;

use Generator;
use Kadence_Blocks_Advancedbtn_Block;
use Kadence_Blocks_Advancedgallery_Block;
use Tests\Support\Classes\KadenceBlocksUnit;

class AdvancedGalleryTest extends KadenceBlocksUnit {
	/**
	 * Block name.
	 *
	 * @var string
	 */
	protected $block_name = 'advancedgallery';

	/**
	 * Block instance.
	 *
	 * @var Kadence_Blocks_Advancedbtn_Block
	 */
	protected $block;

	public function testIsScriptRegistered() {
		$this->block->register_scripts();

		$this->assertTrue( wp_script_is( 'kad-splide', 'registered' ), 'Splide is registered' );
		$this->assertTrue( wp_script_is( 'kadence-blocks-splide-init', 'registered' ), 'Splide init registered' );
		$this->assertTrue( wp_script_is( 'kadence-blocks-masonry-init', 'registered' ), 'Masonry init registered' );
		$this->assertTrue( wp_script_is( 'kadence-glightbox', 'registered' ), 'Glightbox registered' );
		$this->assertTrue( wp_script_is( 'kadence-blocks-glight-init', 'registered' ), 'Glightbox init registered' );
	}

	protected function setUp(): void {
		parent::setUp();
		$this->block = new Kadence_Blocks_Advancedgallery_Block();
	}

	// Make sure captions that are arrays do not throw an error.
	public function test_render_gallery_images_with_array_caption()
	{
		$image = [
			'url' => 'http://example.com/image.jpg',
			'lightUrl' => 'http://example.com/image.jpg',
			'caption' => [ 'should', 'not', 'fail']
		];
		$attributes = [
			'linkTo' => 'media',
			'lightbox' => 'magnific',
			'lightboxCaption' => true,
		];

		$response = $this->block->render_gallery_images( $image, $attributes );

		$this->assertIsString( $response );
		$this->assertNotEmpty( $response );
	}

	public function testDynamicImageWidthIsEscaped() {
		$image      = [ 'url' => 'https://example.com/a.jpg', 'width' => '300" onmouseover="alert(1)', 'height' => 200, 'id' => 0 ];
		$attributes = [ 'uniqueID' => '9_ag', 'type' => 'masonry', 'captionStyle' => 'below' ];

		// A hostile, non-numeric width triggers an incidental numeric warning downstream;
		// this test asserts the escaping, so ignore warnings for this single call.
		set_error_handler( static fn() => true );
		$html = $this->block->render_gallery_images( $image, $attributes );
		restore_error_handler();

		$this->assertStringContainsString( 'max-width:', $html );
		$this->assertStringNotContainsString( 'onmouseover="', $html );
	}

	public function testValidDynamicImageWidthRendersUnchanged() {
		$image      = [ 'url' => 'https://example.com/a.jpg', 'width' => 300, 'height' => 200, 'id' => 0 ];
		$attributes = [ 'uniqueID' => '9_ag', 'type' => 'masonry', 'captionStyle' => 'below' ];

		$html = $this->block->render_gallery_images( $image, $attributes );

		$this->assertStringContainsString( 'max-width:300px;', $html );
	}

	/**
	 * A caption highlight keeps its inline style when the color is written as a color function.
	 *
	 * @dataProvider keptCaptionStyleProvider
	 *
	 * @param string $style The inline style on the caption's mark element.
	 *
	 * @return void
	 */
	public function testCaptionKeepsColorFunctionStyles( string $style ): void {
		$html = $this->render_caption( '<mark style="' . $style . '" class="has-inline-color">Credit</mark>' );

		$this->assertStringContainsString( 'style="' . $style . '"', $html );
	}

	/**
	 * A caption highlight loses an inline style that hides anything beyond a color function.
	 *
	 * @dataProvider removedCaptionStyleProvider
	 *
	 * @param string $style The inline style on the caption's mark element.
	 *
	 * @return void
	 */
	public function testCaptionStillRemovesUnsafeStyles( string $style ): void {
		$html = $this->render_caption( '<mark style="' . $style . '" class="has-inline-color">Credit</mark>' );

		$this->assertStringNotContainsString( 'style=', $html );
		$this->assertStringContainsString( '<mark class="has-inline-color">Credit</mark>', $html );
	}

	/**
	 * The color function allowance is removed after each caption render, so unrelated wp_kses calls stay strict.
	 *
	 * @return void
	 */
	public function testCaptionDoesNotLeaveTheStyleFilterAttached(): void {
		$this->render_caption( '<mark style="background-color:rgba(0, 0, 0, 0)">Credit</mark>' );

		$this->assertFalse( has_filter( 'safecss_filter_attr_allow_css', [ $this->block, 'allow_color_functions_in_css' ] ) );
	}

	/**
	 * Core's own style filtering still applies to the rest of the site after a caption renders.
	 *
	 * @return void
	 */
	public function testColorFunctionsStayRejectedOutsideTheCaption(): void {
		$this->render_caption( '<mark style="background-color:rgba(0, 0, 0, 0)">Credit</mark>' );

		$this->assertSame( '', safecss_filter_attr( 'background-color:rgba(0, 0, 0, 0)' ) );
	}

	/**
	 * A caption link and a transparent highlight both survive when the image links to its media.
	 *
	 * @return void
	 */
	public function testCaptionKeepsLinkAndHighlightWhenLinkedToMedia(): void {
		$html = $this->render_caption(
			'<a href="https://example.com/credit">Credit</a> <mark style="background-color:rgba(0, 0, 0, 0)">Someone</mark>',
			[
				'linkTo'   => 'media',
				'lightbox' => 'simple',
			]
		);

		$this->assertStringContainsString( 'style="background-color:rgba(0, 0, 0, 0)"', $html );
		$this->assertStringContainsString( '<a href="https://example.com/credit">Credit</a>', $html );
	}

	/**
	 * With the magnific lightbox the caption link is stripped from the figure, and the highlight style is still kept.
	 *
	 * @return void
	 */
	public function testMagnificCaptionDropsLinkButKeepsHighlight(): void {
		$html = $this->render_caption(
			'<a href="https://example.com/credit">Credit</a> <mark style="background-color:rgba(0, 0, 0, 0)">Someone</mark>',
			[
				'linkTo'   => 'media',
				'lightbox' => 'magnific',
			]
		);

		$this->assertStringContainsString( 'style="background-color:rgba(0, 0, 0, 0)"', $html );
		$this->assertStringNotContainsString( 'href="https://example.com/credit"', $html );
	}

	/**
	 * An overlay caption style keeps the highlight style the same way the below style does.
	 *
	 * @return void
	 */
	public function testOverlayCaptionKeepsHighlightStyle(): void {
		$html = $this->render_caption(
			'<mark style="background-color:rgba(0, 0, 0, 0)">Credit</mark>',
			[ 'captionStyle' => 'bottom-hover' ]
		);

		$this->assertStringContainsString( 'style="background-color:rgba(0, 0, 0, 0)"', $html );
	}

	/**
	 * @return Generator
	 */
	public function keptCaptionStyleProvider(): Generator {
		yield 'transparent rgba with spaces' => [ 'style' => 'background-color:rgba(0, 0, 0, 0)' ];
		yield 'transparent rgba without spaces' => [ 'style' => 'background-color:rgba(0,0,0,0)' ];
		yield 'semi-transparent rgba' => [ 'style' => 'background-color:rgba(255, 0, 0, 0.5)' ];
		yield 'rgb' => [ 'style' => 'color:rgb(10, 20, 30)' ];
		yield 'hsla with units' => [ 'style' => 'background-color:hsla(120deg, 50%, 50%, 0.5)' ];
		yield 'hsl with negative hue' => [ 'style' => 'background-color:hsl(-120, 50%, 50%)' ];
		yield 'slash alpha' => [ 'style' => 'background-color:rgb(0 0 0 / 50%)' ];
		yield 'uppercase function name' => [ 'style' => 'background-color:RGBA(0, 0, 0, 0)' ];
		yield 'hsla with percent alpha' => [ 'style' => 'background-color:hsla(120, 50%, 50%, 50%)' ];
		yield 'exponent notation' => [ 'style' => 'background-color:rgb(1e2 0 0)' ];
		yield 'signed exponent notation' => [ 'style' => 'background-color:rgb(1.5e-1, 0, 0)' ];
		yield 'keyword color' => [ 'style' => 'background-color:transparent' ];
	}

	/**
	 * @return Generator
	 */
	public function removedCaptionStyleProvider(): Generator {
		yield 'expression call' => [ 'style' => 'width:expression(alert(1))' ];
		yield 'color followed by another function' => [ 'style' => 'color:rgb(0, 0, 0) url(javascript:alert(1))' ];
		yield 'nested function inside rgba' => [ 'style' => 'color:rgba(1, 2, 3, expression(alert(1)))' ];
		yield 'color function nested in a color function' => [ 'style' => 'color:rgb(rgb(0, 0, 0))' ];
		yield 'ampersand after a color function' => [ 'style' => 'color:rgb(0, 0, 0) &' ];
		yield 'unlisted property' => [ 'style' => 'behavior:rgb(0, 0, 0)' ];
		yield 'comment after a color function' => [ 'style' => 'color:rgb(0, 0, 0)/**/' ];
		yield 'backslash escape after a color function' => [ 'style' => 'color:rgb(0, 0, 0)\\28' ];
		yield 'letter e without digits' => [ 'style' => 'color:rgb(e(0), 0, 0)' ];
	}

	/**
	 * Renders one gallery image with the given caption and returns the markup.
	 *
	 * @param string               $caption   The caption HTML.
	 * @param array<string, mixed> $overrides Block attributes that replace the defaults.
	 *
	 * @return string The rendered image markup.
	 */
	private function render_caption( string $caption, array $overrides = [] ): string {
		$image      = [
			'url'     => 'https://example.com/a.jpg',
			'id'      => 0,
			'caption' => $caption,
		];
		$attributes = array_merge(
			[
				'uniqueID'     => '9_ag',
				'type'         => 'masonry',
				'showCaption'  => true,
				'captionStyle' => 'below',
			],
			$overrides
		);

		return $this->block->render_gallery_images( $image, $attributes );
	}
}
