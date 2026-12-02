<?php declare( strict_types=1 );
// cspell:ignore palette .

namespace Tests\wpunit\Classes;

use Generator;
use Kadence_Blocks_Settings;
use KadenceWP\KadenceBlocks\Utils\Cast;
use Tests\wpunit\KadenceBlocksTestCase;
use WP_Theme_JSON_Data;

/**
 * The Design Tokens palette (palette1 to palette15) must not reach the core editor palette unless the Kadence theme is active.
 */
class ColorPaletteInjectionTest extends KadenceBlocksTestCase {

	/**
	 * Slug of a legacy, user-defined Kadence Blocks palette entry.
	 *
	 * @since 3.9.2
	 *
	 * @var string
	 */
	private const LEGACY_SLUG = 'kb-palette-brand-blue';

	protected function setUp(): void {
		parent::setUp();

		update_option(
			'kadence_blocks_colors',
			wp_json_encode(
				[
					'palette'  => [
						[
							'color' => '#1d4f91',
							'name'  => 'Brand Blue',
							'slug'  => self::LEGACY_SLUG,
						],
						[
							'color' => '#3182CE',
							'name'  => 'Brand Primary',
							'slug'  => 'palette1',
						],
						[
							'color' => '#f5a524',
							'name'  => 'Rating',
							'slug'  => 'palette15',
						],
					],
					'override' => false,
				]
			)
		);
	}

	protected function tearDown(): void {
		remove_all_filters( 'kadence_blocks_is_kadence_theme' );
		remove_action( 'wp_head', [ Kadence_Blocks_Settings::get_instance(), 'print_color_palette_css' ], 8 );
		remove_filter( 'block_editor_settings_all', [ Kadence_Blocks_Settings::get_instance(), 'add_color_palette_css_to_block_editor' ], 999 );
		remove_theme_support( 'editor-color-palette' );
		delete_option( 'kadence_blocks_colors' );

		parent::tearDown();
	}

	/**
	 * Without the Kadence theme the block editor settings carry the legacy entry but not the token palette slots.
	 *
	 * @return void
	 */
	public function test_editor_settings_skip_token_slots_off_the_kadence_theme(): void {
		$settings = Kadence_Blocks_Settings::get_instance()->load_color_palette_editor_settings( [ 'colors' => [] ] );

		$this->assertSame( [ self::LEGACY_SLUG ], array_column( $settings['colors'], 'slug' ) );
	}

	/**
	 * Without the Kadence theme the theme.json palette carries the legacy entry but not the token palette slots.
	 *
	 * @return void
	 */
	public function test_theme_json_skips_token_slots_off_the_kadence_theme(): void {
		$theme_json = new WP_Theme_JSON_Data(
			[
				'version'  => 2,
				'settings' => [
					'color' => [
						'palette' => [
							[
								'color' => '#ffffff',
								'name'  => 'Base',
								'slug'  => 'base',
							],
						],
					],
				],
			],
			'theme'
		);

		$data = Kadence_Blocks_Settings::get_instance()->load_color_palette_theme_json( $theme_json )->get_data();

		$this->assertSame( [ 'base', self::LEGACY_SLUG ], array_column( $data['settings']['color']['palette']['theme'], 'slug' ) );
	}

	/**
	 * Without the Kadence theme the registered theme support carries the legacy entry but not the token palette slots.
	 *
	 * @return void
	 */
	public function test_theme_support_skips_token_slots_off_the_kadence_theme(): void {
		Kadence_Blocks_Settings::get_instance()->load_color_palette();

		$support = get_theme_support( 'editor-color-palette' );

		$this->assertIsArray( $support );
		$this->assertContains( self::LEGACY_SLUG, array_column( $support[0], 'slug' ) );
		$this->assertNotContains( 'palette1', array_column( $support[0], 'slug' ) );
		$this->assertNotContains( 'palette15', array_column( $support[0], 'slug' ) );
	}

	/**
	 * A stored palette made only of token slots still registers both color class CSS callbacks, while the slots stay out of the theme support palette.
	 *
	 * @return void
	 */
	public function test_css_callbacks_register_for_a_token_only_palette_off_the_kadence_theme(): void {
		update_option(
			'kadence_blocks_colors',
			wp_json_encode(
				[
					'palette'  => [
						[
							'color' => '#3182CE',
							'name'  => 'Brand Primary',
							'slug'  => 'palette1',
						],
					],
					'override' => false,
				]
			)
		);
		$settings = Kadence_Blocks_Settings::get_instance();

		$settings->load_color_palette();

		$this->assertSame( 8, has_action( 'wp_head', [ $settings, 'print_color_palette_css' ] ) );
		$this->assertSame( 999, has_filter( 'block_editor_settings_all', [ $settings, 'add_color_palette_css_to_block_editor' ] ) );

		$support = get_theme_support( 'editor-color-palette' );

		if ( is_array( $support ) ) {
			$this->assertNotContains( 'palette1', array_column( $support[0], 'slug' ) );
		}
	}

	/**
	 * The token palette slots reach the block editor settings only when the Kadence theme is active.
	 *
	 * @dataProvider kadenceThemeProvider
	 *
	 * @param bool     $is_kadence_theme Whether the Kadence theme is reported as active.
	 * @param string[] $expected         The slugs the block editor settings carry.
	 *
	 * @return void
	 */
	public function test_editor_settings_keep_token_slots_on_the_kadence_theme( bool $is_kadence_theme, array $expected ): void {
		add_filter( 'kadence_blocks_is_kadence_theme', static fn() => $is_kadence_theme );

		$settings = Kadence_Blocks_Settings::get_instance()->load_color_palette_editor_settings( [ 'colors' => [] ] );

		$this->assertSame( $expected, array_column( $settings['colors'], 'slug' ) );
	}

	/**
	 * On the Kadence theme the theme.json palette lists a global palette slot once, even though both the theme and the token palette define it.
	 *
	 * @dataProvider themePaletteProvider
	 *
	 * @param string[] $theme_slugs The slugs the theme's own palette defines.
	 * @param string[] $expected    The slugs the merged theme.json palette carries.
	 *
	 * @return void
	 */
	public function test_theme_json_lists_a_global_palette_slot_once_on_the_kadence_theme( array $theme_slugs, array $expected ): void {
		add_filter( 'kadence_blocks_is_kadence_theme', static fn() => true );

		$theme_json = new WP_Theme_JSON_Data(
			[
				'version'  => 2,
				'settings' => [
					'color' => [
						'palette' => array_map(
							static fn( string $slug ): array => [
								'color' => 'var(--global-palette1)',
								'name'  => $slug,
								'slug'  => $slug,
							],
							$theme_slugs
						),
					],
				],
			],
			'theme'
		);

		$data = Kadence_Blocks_Settings::get_instance()->load_color_palette_theme_json( $theme_json )->get_data();

		$this->assertSame( $expected, array_column( $data['settings']['color']['palette']['theme'], 'slug' ) );
	}

	/**
	 * On the Kadence theme the theme palette in the block editor settings lists a global palette slot once, even though both the theme and the token palette define it.
	 *
	 * @dataProvider themePaletteProvider
	 *
	 * @param string[] $theme_slugs The slugs the theme's own palette defines.
	 * @param string[] $expected    The slugs the theme palette in the block editor settings carries.
	 *
	 * @return void
	 */
	public function test_editor_settings_list_a_global_palette_slot_once_on_the_kadence_theme( array $theme_slugs, array $expected ): void {
		add_filter( 'kadence_blocks_is_kadence_theme', static fn() => true );

		$settings = Kadence_Blocks_Settings::get_instance()->load_color_palette_editor_settings(
			[
				'colors'                 => [],
				'__experimentalFeatures' => [
					'color' => [
						'palette' => [
							'theme' => array_map(
								static fn( string $slug ): array => [
									'color' => 'var(--global-palette1)',
									'name'  => $slug,
									'slug'  => $slug,
								],
								$theme_slugs
							),
						],
					],
				],
			]
		);

		$this->assertSame( $expected, array_column( $settings['__experimentalFeatures']['color']['palette']['theme'], 'slug' ) );
	}

	/**
	 * With "Use only Custom Colors" on, the theme.json palette is the stored palette alone, each slot once, whatever the theme defines.
	 *
	 * @return void
	 */
	public function test_theme_json_uses_only_the_stored_palette_when_custom_colors_override_the_theme(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', static fn() => true );
		$this->store_palette_override();

		$data = Kadence_Blocks_Settings::get_instance()->load_color_palette_theme_json( $this->kadence_theme_json() )->get_data();

		$this->assertSame( [ self::LEGACY_SLUG, 'palette1', 'palette15' ], array_column( $data['settings']['color']['palette']['theme'], 'slug' ) );
	}

	/**
	 * With "Use only Custom Colors" on, the theme palette in the block editor settings is the stored palette alone, each slot once.
	 *
	 * @return void
	 */
	public function test_editor_settings_use_only_the_stored_palette_when_custom_colors_override_the_theme(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', static fn() => true );
		$this->store_palette_override();

		$settings = Kadence_Blocks_Settings::get_instance()->load_color_palette_editor_settings( [ 'colors' => [] ] );

		$this->assertSame( [ self::LEGACY_SLUG, 'palette1', 'palette15' ], array_column( $settings['__experimentalFeatures']['color']['palette']['theme'], 'slug' ) );
	}

	/**
	 * With "Use only Custom Colors" on, the block editor settings keep every stored slot even when the theme palette defines its theme- counterpart.
	 *
	 * @return void
	 */
	public function test_editor_settings_keep_every_stored_slot_in_override_mode_when_the_theme_defines_the_slot(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', static fn() => true );
		$this->store_palette_override();

		$settings = Kadence_Blocks_Settings::get_instance()->load_color_palette_editor_settings(
			[
				'colors'                 => [],
				'__experimentalFeatures' => [
					'color' => [
						'palette' => [
							'theme' => [
								[
									'color' => 'var(--global-palette1)',
									'name'  => 'Accent',
									'slug'  => 'theme-palette1',
								],
							],
						],
					],
				],
			]
		);

		$slugs = array_column( $settings['__experimentalFeatures']['color']['palette']['theme'], 'slug' );

		$this->assertSame( [ self::LEGACY_SLUG, 'palette1', 'palette15' ], array_values( array_intersect( $slugs, [ self::LEGACY_SLUG, 'palette1', 'palette15' ] ) ) );
	}

	/**
	 * The printed palette CSS styles each stored global slot under core's kebab-case preset name, so a core block saved with that color keeps it.
	 *
	 * @return void
	 */
	public function test_palette_css_styles_a_stored_slot_under_the_core_preset_name(): void {
		ob_start();
		Kadence_Blocks_Settings::get_instance()->print_color_palette_css();
		$css = (string) ob_get_clean();

		$this->assertStringContainsString( ':root .has-palette1-color{color:#3182CE}', $css );
		$this->assertStringContainsString( ':root .has-palette-1-color{color:#3182CE}', $css );
		$this->assertStringContainsString( ':root .has-palette-1-background-color{background-color:#3182CE}', $css );
		$this->assertStringContainsString( ':root .has-palette-1-border-color{border-color:#3182CE}', $css );
		$this->assertStringContainsString( '--wp--preset--color--palette-15:#f5a524', $css );
		$this->assertStringNotContainsString( 'has-kb-palette-brand-blue-1', $css );
	}

	/**
	 * When theme.json has no palette, the theme support fallback that already holds a stored slot is deduplicated too.
	 *
	 * @return void
	 */
	public function test_theme_json_drops_a_stored_slot_already_in_the_theme_support_fallback(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', static fn() => true );
		add_theme_support(
			'editor-color-palette',
			[
				[
					'color' => 'var(--global-palette1)',
					'name'  => 'Accent',
					'slug'  => 'theme-palette1',
				],
				[
					'color' => '#3182CE',
					'name'  => 'Brand Primary',
					'slug'  => 'palette1',
				],
			]
		);

		$data = Kadence_Blocks_Settings::get_instance()->load_color_palette_theme_json( new WP_Theme_JSON_Data( [ 'version' => 2 ], 'theme' ) )->get_data();

		$this->assertSame( [ 'theme-palette1', self::LEGACY_SLUG, 'palette15' ], array_column( $data['settings']['color']['palette']['theme'], 'slug' ) );
	}

	/**
	 * A theme.json palette is never filtered against itself, so every entry the theme defines survives the merge.
	 *
	 * @return void
	 */
	public function test_theme_json_keeps_every_entry_the_theme_defines(): void {
		$theme_palette = [
			[
				'color' => '#111111',
				'name'  => 'Theme One',
				'slug'  => 'theme-palette1',
			],
			[
				'color' => '#222222',
				'name'  => 'Theme Own',
				'slug'  => 'palette1',
			],
		];

		$data = Kadence_Blocks_Settings::get_instance()->load_color_palette_theme_json(
			new WP_Theme_JSON_Data(
				[
					'version'  => 2,
					'settings' => [ 'color' => [ 'palette' => [ 'theme' => $theme_palette ] ] ],
				],
				'theme'
			)
		)->get_data();

		$slugs = array_column( $data['settings']['color']['palette']['theme'], 'slug' );

		$this->assertSame( [ 'theme-palette1', 'palette1' ], array_slice( $slugs, 0, 2 ) );
	}

	/**
	 * A non-Kadence theme's theme support palette keeps a distinct color that happens to use a palette slot slug.
	 *
	 * @return void
	 */
	public function test_theme_json_keeps_a_distinct_theme_support_color_off_the_kadence_theme(): void {
		add_theme_support(
			'editor-color-palette',
			[
				[
					'color' => '#111111',
					'name'  => 'Theme One',
					'slug'  => 'theme-palette1',
				],
				[
					'color' => '#222222',
					'name'  => 'Theme Own',
					'slug'  => 'palette1',
				],
			]
		);

		$data = Kadence_Blocks_Settings::get_instance()->load_color_palette_theme_json( new WP_Theme_JSON_Data( [ 'version' => 2 ], 'theme' ) )->get_data();

		$this->assertSame( [ 'theme-palette1', 'palette1' ], array_slice( array_column( $data['settings']['color']['palette']['theme'], 'slug' ), 0, 2 ) );
	}

	/**
	 * In the Kadence theme's Full Site Editing mode the theme.json palette is left exactly as the theme defines it.
	 *
	 * @return void
	 */
	public function test_theme_json_is_unchanged_in_full_site_editing_mode(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', static fn() => true );
		add_filter( 'kadence_blocks_is_fse_mode', static fn() => true );

		$data = Kadence_Blocks_Settings::get_instance()->load_color_palette_theme_json( $this->kadence_theme_json() )->get_data();

		$this->assertSame( [ 'theme-palette1', 'theme-palette15' ], array_column( $data['settings']['color']['palette']['theme'], 'slug' ) );
	}

	/**
	 * In the Kadence theme's Full Site Editing mode the block editor settings are returned untouched.
	 *
	 * @return void
	 */
	public function test_editor_settings_are_unchanged_in_full_site_editing_mode(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', static fn() => true );
		add_filter( 'kadence_blocks_is_fse_mode', static fn() => true );
		$settings = [ 'colors' => [] ];

		$this->assertSame( $settings, Kadence_Blocks_Settings::get_instance()->load_color_palette_editor_settings( $settings ) );
	}

	/**
	 * Theme palettes paired with the slugs the merged theme palette carries on the Kadence theme.
	 *
	 * @return Generator
	 */
	public function themePaletteProvider(): Generator {
		yield 'theme defines both token slots' => [
			'theme_slugs' => [ 'theme-palette1', 'theme-palette15' ],
			'expected'    => [ 'theme-palette1', 'theme-palette15', self::LEGACY_SLUG ],
		];

		yield 'theme defines only the first slot' => [
			'theme_slugs' => [ 'theme-palette1' ],
			'expected'    => [ 'theme-palette1', self::LEGACY_SLUG, 'palette15' ],
		];

		yield 'theme defines no global palette slot' => [
			'theme_slugs' => [ 'base' ],
			'expected'    => [ 'base', self::LEGACY_SLUG, 'palette1', 'palette15' ],
		];
	}

	/**
	 * Theme states paired with the slugs the block editor settings carry.
	 *
	 * @return Generator
	 */
	public function kadenceThemeProvider(): Generator {
		yield 'kadence theme keeps every entry' => [
			'is_kadence_theme' => true,
			'expected'         => [ self::LEGACY_SLUG, 'palette1', 'palette15' ],
		];

		yield 'other theme keeps only the legacy entry' => [
			'is_kadence_theme' => false,
			'expected'         => [ self::LEGACY_SLUG ],
		];
	}

	/**
	 * A theme.json palette as the Kadence theme defines it: two of its global palette slots.
	 *
	 * @return WP_Theme_JSON_Data
	 */
	private function kadence_theme_json(): WP_Theme_JSON_Data {
		return new WP_Theme_JSON_Data(
			[
				'version'  => 2,
				'settings' => [
					'color' => [
						'palette' => [
							[
								'color' => 'var(--global-palette1)',
								'name'  => 'Accent',
								'slug'  => 'theme-palette1',
							],
							[
								'color' => 'var(--global-palette15)',
								'name'  => 'Notices - Rating',
								'slug'  => 'theme-palette15',
							],
						],
					],
				],
			],
			'theme'
		);
	}

	/**
	 * Turn "Use only Custom Colors" on for the stored palette.
	 *
	 * @return void
	 */
	private function store_palette_override(): void {
		$stored             = json_decode( Cast::to_string( get_option( 'kadence_blocks_colors' ) ), true );
		$stored['override'] = true;

		update_option( 'kadence_blocks_colors', wp_json_encode( $stored ) );
	}
}
