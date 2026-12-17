<?php

namespace Tests\wpunit;

use Codeception\TestCase\WPTestCase;
use Generator;

class SkipLazyLoadTest extends WPTestCase {

	/**
	 * Images carrying `kb-skip-lazy` never get `loading="lazy"`, whichever filter renders the content.
	 *
	 * @dataProvider renderingContextProvider
	 *
	 * @param string $context The context core passes while filtering the content tags.
	 *
	 * @return void
	 */
	public function testSkipLazyImageIsNotLazyLoaded( string $context ): void {
		$html = wp_filter_content_tags( $this->imageHtml( 'kb-img wp-image-1 skip-lazy kb-skip-lazy' ), $context );

		$this->assertStringNotContainsString( 'loading=', $html );
	}

	/**
	 * Images without `kb-skip-lazy` keep native lazy loading in every rendering context.
	 *
	 * @dataProvider renderingContextProvider
	 *
	 * @param string $context The context core passes while filtering the content tags.
	 *
	 * @return void
	 */
	public function testRegularImageIsStillLazyLoaded( string $context ): void {
		$html = wp_filter_content_tags( $this->imageHtml( 'kb-img wp-image-1' ), $context );

		$this->assertStringContainsString( 'loading="lazy"', $html );
	}

	/**
	 * Only an exact `kb-skip-lazy` class opts an image out, so the marker appearing elsewhere in the tag keeps lazy loading.
	 *
	 * @dataProvider unmarkedImageProvider
	 *
	 * @param string $classes The class attribute value.
	 * @param string $src     The image source URL.
	 *
	 * @return void
	 */
	public function testImageWithoutExactSkipClassIsStillLazyLoaded( string $classes, string $src ): void {
		$html = wp_filter_content_tags( $this->imageHtml( $classes, $src ), 'ktp_the_content' );

		$this->assertStringContainsString( 'loading="lazy"', $html );
	}

	/**
	 * Images that mention the marker without carrying it as a class.
	 *
	 * @return Generator
	 */
	public function unmarkedImageProvider(): Generator {
		yield 'marker only in the URL' => [
			'classes' => 'kb-img wp-image-1',
			'src'     => 'https://example.com/kb-skip-lazy-example.jpg',
		];
		yield 'marker as part of another class' => [
			'classes' => 'kb-img wp-image-1 kb-skip-lazy-extra',
			'src'     => 'https://example.com/image.jpg',
		];
	}

	/**
	 * Rendering contexts: regular post content, the Kadence Pro Elements filter and the Kadence theme filter.
	 *
	 * @return Generator
	 */
	public function renderingContextProvider(): Generator {
		yield 'post content' => [ 'context' => 'the_content' ];
		yield 'Kadence Pro Elements' => [ 'context' => 'ktp_the_content' ];
		yield 'Kadence theme' => [ 'context' => 'kadence_theme_the_content' ];
	}

	/**
	 * Builds an image tag with the dimensions core needs before it considers lazy loading.
	 *
	 * @param string $classes The class attribute value.
	 * @param string $src     The image source URL.
	 *
	 * @return string The image markup.
	 */
	private function imageHtml( string $classes, string $src = 'https://example.com/image.jpg' ): string {
		return '<img src="' . $src . '" width="600" height="400" alt="" class="' . $classes . '" />';
	}
}
