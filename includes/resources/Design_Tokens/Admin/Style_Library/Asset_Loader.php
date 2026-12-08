<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Design_Tokens\Admin\Style_Library;

use KadenceWP\KadenceBlocks\Asset\Asset;

/**
 * Enqueues the Style Library admin bundle on its screen.
 *
 * @since 3.8.0
 */
final class Asset_Loader {

	/**
	 * The script handle for the Style Library bundle.
	 *
	 * @since 3.8.0
	 *
	 * @var string
	 */
	private const SCRIPT_HANDLE = 'admin-kadence-style-library';

	/**
	 * The webpack bundle path without extension.
	 *
	 * Compiled by wp-scripts; companion metadata lives at dist/admin-kadence-style-library.asset.php.
	 *
	 * @since 3.8.0
	 *
	 * @var string
	 */
	private const SCRIPT_PATH = 'dist/admin-kadence-style-library';

	/**
	 * Resolves plugin asset URLs and webpack metadata.
	 *
	 * @since 3.8.0
	 *
	 * @var Asset
	 */
	private Asset $asset;

	/**
	 * The active theme's palette, offered by the color pickers.
	 *
	 * @since 3.9.3
	 *
	 * @var Theme_Palette
	 */
	private Theme_Palette $theme_palette;

	/**
	 * @since 3.8.0
	 * @since 3.9.3 Added the theme palette.
	 *
	 * @param Asset         $asset         Resolves plugin asset URLs and webpack metadata.
	 * @param Theme_Palette $theme_palette The active theme's palette, offered by the color pickers.
	 */
	public function __construct( Asset $asset, Theme_Palette $theme_palette ) {
		$this->asset         = $asset;
		$this->theme_palette = $theme_palette;
	}

	/**
	 * The script handle for the Style Library bundle.
	 *
	 * @since 3.8.0
	 *
	 * @return string
	 */
	public static function get_script_handle(): string {
		return self::SCRIPT_HANDLE;
	}

	/**
	 * Enqueue the Style Library scripts and styles.
	 *
	 * @since 3.8.0
	 *
	 * @return void
	 */
	public function enqueue(): void {
		wp_enqueue_style(
			'kadence-blocks-admin-css',
			$this->asset->get_url( 'includes/assets/css/admin-dashboard.min.css' ),
			[ 'wp-jquery-ui-dialog', 'wp-color-picker' ],
			KADENCE_BLOCKS_VERSION,
			'all'
		);

		$meta = $this->asset->get_meta( self::SCRIPT_PATH );

		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			$this->asset->get_url( self::SCRIPT_PATH . '.js' ),
			$meta['dependencies'] ?? [],
			$meta['version'] ?? KADENCE_BLOCKS_VERSION,
			true
		);

		wp_enqueue_style(
			self::SCRIPT_HANDLE,
			$this->asset->get_url( self::SCRIPT_PATH . '.css' ),
			// 'dashicons' is declared explicitly — the breakpoint switcher's glyphs need it enqueued,
			// not just coincidentally present from elsewhere in wp-admin.
			[ 'wp-components', 'dashicons' ],
			$meta['version'] ?? KADENCE_BLOCKS_VERSION,
			'all'
		);

		/*
		 * The screen prints none of the theme's color variables, so a preset set to a theme color would preview as no
		 * color. WordPress's own variables, custom properties included, match what the front end defines.
		 */
		$variables = wp_get_global_stylesheet( [ 'variables' ] );

		if ( $variables !== '' ) {
			wp_add_inline_style( self::SCRIPT_HANDLE, $variables );
		}

		wp_localize_script(
			self::SCRIPT_HANDLE,
			'kadenceStyleLibraryParams',
			[
				'pluginVersion' => KADENCE_BLOCKS_VERSION,
				'themePalette'  => $this->theme_palette->all(),
			]
		);

		wp_set_script_translations( self::SCRIPT_HANDLE, 'kadence-blocks' );
	}
}
