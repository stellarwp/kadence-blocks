<?php

declare( strict_types=1 );
// cspell:ignore palette .

namespace Tests\integration\Kadence\DesignTokens;

use Codeception\TestCase\WPTestCase;
use KadenceWP\KadenceBlocks\App;
use KadenceWP\KadenceBlocks\Design_Tokens\Admin\Style_Library\Theme_Palette;
use WP_Theme_JSON_Data;
use WP_Theme_JSON_Resolver;

/**
 * Pins that the Style Library offers the Kadence theme's classic-mode palette as colors it can paint, since
 * the theme defines each one as a `--global-paletteN` reference that only the front end resolves.
 */
final class StyleLibraryThemePaletteTest extends WPTestCase {

	/**
	 * Clears the theme palette this suite sets, so state does not leak into later tests.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		remove_all_filters( 'wp_theme_json_data_theme' );
		remove_all_filters( 'kadence_palette_option' );
		WP_Theme_JSON_Resolver::clean_cached_data();

		parent::tearDown();
	}

	/**
	 * A theme color defined as `var(--global-paletteN)` is listed as the literal color the theme resolves for that
	 * slot, not as the reference, so its swatch paints on the admin screen.
	 *
	 * @return void
	 */
	public function testAGlobalPaletteReferenceIsListedAsTheThemesLiteralColor(): void {
		add_filter(
			'kadence_palette_option',
			static function ( $value, $slot ) {
				return $slot === 'palette2' ? '#aabbcc' : $value;
			},
			10,
			2
		);
		add_filter(
			'wp_theme_json_data_theme',
			static function ( WP_Theme_JSON_Data $theme_json ): WP_Theme_JSON_Data {
				$data = $theme_json->get_data();

				$data['settings']['color']['palette'] = [
					[
						'slug'  => 'theme-palette2',
						'name'  => 'Accent - alt',
						'color' => 'var(--global-palette2)',
					],
				];

				return new WP_Theme_JSON_Data( $data, 'theme' );
			}
		);
		WP_Theme_JSON_Resolver::clean_cached_data();

		$entries = App::instance()->container()->get( Theme_Palette::class )->all();

		$this->assertSame( '#aabbcc', $entries[0]['color'] );
	}
}
