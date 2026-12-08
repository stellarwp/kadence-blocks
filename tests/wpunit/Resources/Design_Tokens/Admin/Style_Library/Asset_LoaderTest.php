<?php declare( strict_types=1 );
// cspell:ignore palette .

namespace Tests\wpunit\Resources\Design_Tokens\Admin\Style_Library;

use KadenceWP\KadenceBlocks\Design_Tokens\Admin\Style_Library\Asset_Loader;
use Tests\Support\Classes\TestCase;
use WP_Theme_JSON_Data;
use WP_Theme_JSON_Resolver;

/**
 * Exercises the script data the Style Library bundle receives from its loader.
 */
final class Asset_LoaderTest extends TestCase {

	/**
	 * Removes the bundle this suite enqueues and the filters it adds, so state does not leak into
	 * later tests.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		remove_all_filters( 'wp_theme_json_data_theme' );
		remove_all_filters( 'kadence_blocks_is_kadence_theme' );
		WP_Theme_JSON_Resolver::clean_cached_data();

		$handle = Asset_Loader::get_script_handle();

		if ( wp_script_is( $handle, 'registered' ) ) {
			wp_dequeue_script( $handle );
			wp_deregister_script( $handle );
		}

		parent::tearDown();
	}

	/**
	 * The enqueued bundle's script data carries the active theme's palette, each entry with the value a pick stores.
	 *
	 * @return void
	 */
	public function testEnqueueLocalizesTheThemePalette(): void {
		add_filter( 'kadence_blocks_is_kadence_theme', '__return_false' );
		add_filter(
			'wp_theme_json_data_theme',
			static function ( WP_Theme_JSON_Data $theme_json ): WP_Theme_JSON_Data {
				$data = $theme_json->get_data();

				$data['settings']['color']['palette'] = [
					[
						'slug'  => 'brand',
						'name'  => 'Brand',
						'color' => '#112233',
					],
				];

				return new WP_Theme_JSON_Data( $data, 'theme' );
			}
		);
		WP_Theme_JSON_Resolver::clean_cached_data();

		$this->container->get( Asset_Loader::class )->enqueue();

		$data = wp_scripts()->get_data( Asset_Loader::get_script_handle(), 'data' );

		$this->assertIsString( $data );
		$this->assertStringContainsString( 'kadenceStyleLibraryParams', $data );
		$this->assertStringContainsString( '"themePalette":[{"slug":"brand","name":"Brand","color":"#112233","value":"var(--wp--preset--color--brand)"}]', $data );
	}

	/**
	 * The enqueued stylesheet carries WordPress's own color variables, so a stored theme color has a value to preview.
	 *
	 * @return void
	 */
	public function testEnqueueAddsTheWordPressColorVariables(): void {
		add_filter(
			'wp_theme_json_data_theme',
			static function ( WP_Theme_JSON_Data $theme_json ): WP_Theme_JSON_Data {
				$data = $theme_json->get_data();

				$data['settings']['color']['palette'] = [
					[
						'slug'  => 'brand2',
						'name'  => 'Brand 2',
						'color' => '#112233',
					],
				];

				return new WP_Theme_JSON_Data( $data, 'theme' );
			}
		);
		WP_Theme_JSON_Resolver::clean_cached_data();

		$this->container->get( Asset_Loader::class )->enqueue();

		$inline = implode( '', (array) wp_styles()->get_data( Asset_Loader::get_script_handle(), 'after' ) );

		$this->assertStringContainsString( '--wp--preset--color--brand-2: #112233', $inline );
	}

	/**
	 * A theme color that points at a theme.json custom property gets that property defined in the enqueued stylesheet.
	 *
	 * @return void
	 */
	public function testEnqueueDefinesACustomPropertyAThemeColorReferences(): void {
		add_filter(
			'wp_theme_json_data_theme',
			static function ( WP_Theme_JSON_Data $theme_json ): WP_Theme_JSON_Data {
				$data = $theme_json->get_data();

				$data['settings']['custom']['brand']  = '#778899';
				$data['settings']['color']['palette'] = [
					[
						'slug'  => 'brand',
						'name'  => 'Brand',
						'color' => 'var(--wp--custom--brand)',
					],
				];

				return new WP_Theme_JSON_Data( $data, 'theme' );
			}
		);
		WP_Theme_JSON_Resolver::clean_cached_data();

		$this->container->get( Asset_Loader::class )->enqueue();

		$inline = implode( '', (array) wp_styles()->get_data( Asset_Loader::get_script_handle(), 'after' ) );

		$this->assertStringContainsString( '--wp--preset--color--brand: var(--wp--custom--brand)', $inline );
		$this->assertStringContainsString( '--wp--custom--brand: #778899', $inline );
	}
}
