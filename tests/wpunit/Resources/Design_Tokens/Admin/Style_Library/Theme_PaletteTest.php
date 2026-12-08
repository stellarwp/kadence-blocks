<?php declare( strict_types=1 );
// cspell:ignore palette .

namespace Tests\wpunit\Resources\Design_Tokens\Admin\Style_Library;

use Generator;
use KadenceWP\KadenceBlocks\Design_Tokens\Admin\Style_Library\Theme_Palette;
use KadenceWP\KadenceBlocks\Design_Tokens\Editor\Palette_Catalog;
use Tests\Support\Classes\TestCase;
use WP_Theme_JSON_Data;
use WP_Theme_JSON_Resolver;

/**
 * Exercises the theme palette the Style Library color pickers offer: which entries are listed, and which value
 * a pick stores for each depending on the active theme and its mode.
 */
final class Theme_PaletteTest extends TestCase {

	/**
	 * The class under test.
	 *
	 * @since 3.9.3
	 *
	 * @var Theme_Palette
	 */
	private Theme_Palette $theme_palette;

	/**
	 * Resolves the class under test from the container.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->theme_palette = $this->container->get( Theme_Palette::class );
	}

	/**
	 * Removes the theme palette and the mode filters this suite adds, so state does not leak into later tests.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		remove_all_filters( 'wp_theme_json_data_theme' );
		remove_all_filters( 'wp_theme_json_data_user' );
		remove_all_filters( 'kadence_blocks_is_kadence_theme' );
		remove_all_filters( 'kadence_blocks_is_fse_mode' );
		WP_Theme_JSON_Resolver::clean_cached_data();

		parent::tearDown();
	}

	/**
	 * A theme with no palette lists nothing.
	 *
	 * @return void
	 */
	public function testAllIsEmptyWhenTheThemeHasNoPalette(): void {
		$this->set_theme_palette( [] );

		$this->assertSame( [], $this->theme_palette->all() );
	}

	/**
	 * Each theme color is listed with its name and color, in the theme's own order.
	 *
	 * @return void
	 */
	public function testAllListsEntriesInThemeOrderWithNameAndColor(): void {
		$this->set_theme_palette(
			[
				[
					'slug'  => 'brand',
					'name'  => 'Brand',
					'color' => '#112233',
				],
				[
					'slug'  => 'ink',
					'name'  => 'Ink',
					'color' => '#000000',
				],
			]
		);

		$entries = $this->theme_palette->all();

		$this->assertSame( [ 'brand', 'ink' ], array_column( $entries, 'slug' ) );
		$this->assertSame( [ 'Brand', 'Ink' ], array_column( $entries, 'name' ) );
		$this->assertSame( [ '#112233', '#000000' ], array_column( $entries, 'color' ) );
	}

	/**
	 * An entry without a name is listed under its slug.
	 *
	 * @return void
	 */
	public function testAllFallsBackToTheSlugWhenAnEntryHasNoName(): void {
		$this->set_theme_palette(
			[
				[
					'slug'  => 'brand',
					'color' => '#112233',
				],
			]
		);

		$this->assertSame( 'brand', $this->theme_palette->all()[0]['name'] );
	}

	/**
	 * An entry with no color, or a slug that could not sit inside a CSS variable name, is skipped.
	 *
	 * @dataProvider unusableEntryProvider
	 *
	 * @param array<string, string> $entry The theme palette entry.
	 *
	 * @return void
	 */
	public function testAllSkipsAnUnusableEntry( array $entry ): void {
		$this->set_theme_palette( [ $entry ] );

		$this->assertSame( [], $this->theme_palette->all() );
	}

	/**
	 * Off the Kadence theme, a color stores a reference to its own theme color variable.
	 *
	 * @return void
	 */
	public function testAValueOffTheKadenceThemeIsTheThemeColorVariable(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', '__return_false' );
		$this->set_theme_palette(
			[
				[
					'slug'  => 'theme-palette1',
					'name'  => 'Accent',
					'color' => '#3182ce',
				],
			]
		);

		$this->assertSame( 'var(--wp--preset--color--theme-palette-1)', $this->theme_palette->all()[0]['value'] );
	}

	/**
	 * On the Kadence theme in FSE mode, Global Styles owns the palette, so a color stores its theme color variable.
	 *
	 * @return void
	 */
	public function testAValueOnTheKadenceThemeInFseModeIsTheThemeColorVariable(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', '__return_true' );
		add_filter( 'kadence_blocks_is_fse_mode', '__return_true' );
		$this->set_theme_palette(
			[
				[
					'slug'  => 'theme-palette1',
					'name'  => 'Accent',
					'color' => '#3182ce',
				],
			]
		);

		$this->assertSame( 'var(--wp--preset--color--theme-palette-1)', $this->theme_palette->all()[0]['value'] );
	}

	/**
	 * On the Kadence theme in its classic mode, a color whose slot a library token claims stores that token's alias.
	 *
	 * @return void
	 */
	public function testAValueOnTheKadenceThemeInClassicModeIsTheSlotsTokenAlias(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', '__return_true' );
		add_filter( 'kadence_blocks_is_fse_mode', '__return_false' );
		$this->set_theme_palette(
			[
				[
					'slug'  => 'theme-palette1',
					'name'  => 'Accent',
					'color' => '#3182ce',
				],
			]
		);

		$slots = $this->container->get( Palette_Catalog::class )->all()['slots'];

		$this->assertArrayHasKey( 'palette1', $slots );
		$this->assertSame( $slots['palette1'], $this->theme_palette->all()[0]['value'] );
	}

	/**
	 * On the Kadence theme in its classic mode, a color outside the numbered slots still stores its color variable.
	 *
	 * @return void
	 */
	public function testAColorWithoutASlotStoresItsColorVariableInClassicMode(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', '__return_true' );
		add_filter( 'kadence_blocks_is_fse_mode', '__return_false' );
		$this->set_theme_palette(
			[
				[
					'slug'  => 'brand',
					'name'  => 'Brand',
					'color' => '#112233',
				],
			]
		);

		$this->assertSame( 'var(--wp--preset--color--brand)', $this->theme_palette->all()[0]['value'] );
	}

	/**
	 * A color's variable reference splits digits from letters, the way WordPress names the variable it generates.
	 *
	 * @return void
	 */
	public function testAValueSplitsDigitsFromLettersInTheVariableName(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', '__return_false' );
		$this->set_theme_palette(
			[
				[
					'slug'  => 'base2',
					'name'  => 'Base 2',
					'color' => '#112233',
				],
			]
		);

		$this->assertSame( 'var(--wp--preset--color--base-2)', $this->theme_palette->all()[0]['value'] );
	}

	/**
	 * A color the site's own palette redefines under the same slug takes that color, as in the generated CSS.
	 *
	 * @return void
	 */
	public function testASitePaletteColorOverridesAThemeColorWithTheSameSlug(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', '__return_false' );
		$this->set_theme_palette(
			[
				[
					'slug'  => 'brand',
					'name'  => 'Brand',
					'color' => '#112233',
				],
				[
					'slug'  => 'ink',
					'name'  => 'Ink',
					'color' => '#000000',
				],
			]
		);
		$this->set_site_palette(
			[
				[
					'slug'  => 'brand',
					'name'  => 'Brand',
					'color' => '#445566',
				],
			]
		);

		$this->assertSame( [ '#445566', '#000000' ], array_column( $this->theme_palette->all(), 'color' ) );
	}

	/**
	 * A site palette color whose slug differs from the theme color's only by digit hyphenation still overrides it.
	 *
	 * @return void
	 */
	public function testASitePaletteColorOverridesAThemeColorWithTheSameVariableName(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', '__return_false' );
		$this->set_theme_palette(
			[
				[
					'slug'  => 'brand2',
					'name'  => 'Brand 2',
					'color' => '#112233',
				],
			]
		);
		$this->set_site_palette(
			[
				[
					'slug'  => 'brand-2',
					'name'  => 'Brand 2',
					'color' => '#445566',
				],
			]
		);

		$this->assertSame( [ '#445566' ], array_column( $this->theme_palette->all(), 'color' ) );
	}

	/**
	 * A color that is not a `--global-paletteN` reference is listed as the theme defines it, even when the Kadence
	 * theme is the active one.
	 *
	 * @return void
	 */
	public function testAColorThatIsNotAGlobalPaletteReferenceIsLeftAsIs(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', '__return_true' );
		$this->set_theme_palette(
			[
				[
					'slug'  => 'brand',
					'name'  => 'Brand',
					'color' => 'var(--wp--custom--brand)',
				],
			]
		);

		$this->assertSame( 'var(--wp--custom--brand)', $this->theme_palette->all()[0]['color'] );
	}

	/**
	 * @return Generator
	 */
	public function unusableEntryProvider(): Generator {
		yield 'no color' => [
			'entry' => [
				'slug'  => 'brand',
				'name'  => 'Brand',
				'color' => '',
			],
		];

		yield 'slug with a character a CSS variable name cannot hold' => [
			'entry' => [
				'slug'  => 'brand);color:red',
				'name'  => 'Brand',
				'color' => '#112233',
			],
		];

		yield 'no slug' => [
			'entry' => [
				'name'  => 'Brand',
				'color' => '#112233',
			],
		];
	}

	/**
	 * Replaces the active theme's palette and drops the cached theme data so the next read sees it.
	 *
	 * @param array<int, array<string, string>> $palette The theme palette entries.
	 *
	 * @return void
	 */
	private function set_theme_palette( array $palette ): void {
		remove_all_filters( 'wp_theme_json_data_theme' );

		add_filter(
			'wp_theme_json_data_theme',
			static function ( WP_Theme_JSON_Data $theme_json ) use ( $palette ): WP_Theme_JSON_Data {
				$data = $theme_json->get_data();

				$data['settings']['color']['palette'] = $palette;

				return new WP_Theme_JSON_Data( $data, 'theme' );
			}
		);

		WP_Theme_JSON_Resolver::clean_cached_data();
	}

	/**
	 * Sets the colors of the site's own palette, which WordPress layers over the theme's.
	 *
	 * @param array<int, array<string, string>> $palette The site palette entries.
	 *
	 * @return void
	 */
	private function set_site_palette( array $palette ): void {
		add_filter(
			'wp_theme_json_data_user',
			static function ( WP_Theme_JSON_Data $theme_json ) use ( $palette ): WP_Theme_JSON_Data {
				$data = $theme_json->get_data();

				$data['settings']['color']['palette']['custom'] = $palette;

				return new WP_Theme_JSON_Data( $data, 'custom' );
			}
		);

		WP_Theme_JSON_Resolver::clean_cached_data();
	}
}
