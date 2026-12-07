<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Design_Tokens\Admin\Style_Library;

use KadenceWP\KadenceBlocks\Design_Tokens\Editor\Palette_Catalog;
use KadenceWP\KadenceBlocks\Utils\Cast;

/**
 * Builds the active theme's palette for the Style Library color pickers.
 *
 * The Style Library is a wp-admin screen with no block-editor settings, so the theme's palette is
 * supplied from the server. Each entry carries the value a picker stores when the color is chosen:
 *
 * - On the Kadence theme in its classic mode, a color whose palette slot is claimed by a library token
 *   stores that token's alias, so it keeps following the library like the rest of the Style Library.
 * - Everywhere else, including the Kadence theme in FSE mode where Global Styles owns the palette, it
 *   stores a reference to the theme's own color variable, so a later edit to the theme color is picked up.
 *
 * @since 3.9.3
 */
final class Theme_Palette {

	/**
	 * The prefix WordPress gives the CSS variable of every palette color.
	 *
	 * @since 3.9.3
	 *
	 * @var string
	 */
	private const PRESET_VARIABLE_PREFIX = '--wp--preset--color--';

	/**
	 * Matches the slug of a Kadence theme palette color, capturing the Kadence palette slot.
	 *
	 * @since 3.9.3
	 *
	 * @var string
	 */
	private const THEME_SLOT_PATTERN = '/^theme-(palette\d+)$/';

	/**
	 * Matches a theme color that is a reference to one of the Kadence theme's `--global-paletteN` properties,
	 * capturing the palette slot.
	 *
	 * @since 3.9.3
	 *
	 * @var string
	 */
	private const GLOBAL_PALETTE_PATTERN = '/^var\(\s*--global-(palette\d+)\s*(?:,[^)]*)?\)$/';

	/**
	 * The Kadence theme's accessor function, which returns its template tags.
	 *
	 * @since 3.9.3
	 *
	 * @var string
	 */
	private const THEME_ACCESSOR = 'Kadence\kadence';

	/**
	 * The palette catalog, source of the slot to token alias map.
	 *
	 * @since 3.9.3
	 *
	 * @var Palette_Catalog
	 */
	private Palette_Catalog $catalog;

	/**
	 * @since 3.9.3
	 *
	 * @param Palette_Catalog $catalog The palette catalog.
	 */
	public function __construct( Palette_Catalog $catalog ) {
		$this->catalog = $catalog;
	}

	/**
	 * The active theme's palette colors, in the theme's own order.
	 *
	 * A slug is interpolated into a CSS variable name, so only letters, digits and hyphens are accepted. A color
	 * the site's own palette redefines under the same slug takes that value, as it does in the generated CSS.
	 *
	 * @since 3.9.3
	 *
	 * @return array<int, array{slug: string, name: string, color: string, value: string}> The palette colors,
	 *         each with the value a picker stores when it is chosen.
	 */
	public function all(): array {
		$palette = wp_get_global_settings( [ 'color', 'palette', 'theme' ] );

		if ( ! is_array( $palette ) ) {
			return [];
		}

		$slots   = $this->slot_aliases();
		$custom  = $this->custom_colors();
		$entries = [];

		foreach ( $palette as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$slug  = Cast::to_string( $entry['slug'] ?? '' );
			$color = $this->resolve_global_palette( $custom[ _wp_to_kebab_case( $slug ) ] ?? Cast::to_string( $entry['color'] ?? '' ) );

			if ( $color === '' || preg_match( '/^[a-z0-9-]+$/i', $slug ) !== 1 ) {
				continue;
			}

			$name = Cast::to_string( $entry['name'] ?? '' );

			$entries[] = [
				'slug'  => $slug,
				'name'  => $name !== '' ? $name : $slug,
				'color' => $color,
				'value' => $this->stored_value( $slug, $slots ),
			];
		}

		return $entries;
	}

	/**
	 * The value a picker stores for a theme color.
	 *
	 * @since 3.9.3
	 *
	 * @param string                $slug  The theme color's slug.
	 * @param array<string, string> $slots The Kadence palette slot to token alias map.
	 *
	 * @return string The token alias when the color's slot is claimed by a token, else the theme color's CSS variable.
	 */
	private function stored_value( string $slug, array $slots ): string {
		if ( preg_match( self::THEME_SLOT_PATTERN, $slug, $match ) === 1 && isset( $slots[ $match[1] ] ) ) {
			return $slots[ $match[1] ];
		}

		return 'var(' . $this->variable_name( $slug ) . ')';
	}

	/**
	 * Replaces a reference to the Kadence theme's `--global-paletteN` property with the color it holds.
	 *
	 * On the Kadence theme in its classic mode every palette color is `var(--global-paletteN)`, a property only
	 * the front end defines, so on the Style Library screen the swatch would paint nothing. The theme's own
	 * `palette_option()` supplies the literal, the same source the block editor uses, and it runs the token
	 * filter, so a slot a library token claims resolves to the token's color. Any other color is returned as is.
	 *
	 * @since 3.9.3
	 *
	 * @param string $color The palette color as the theme defines it.
	 *
	 * @return string The literal color, or the given color when it is not a `--global-paletteN` reference or the
	 *                theme cannot resolve it.
	 */
	private function resolve_global_palette( string $color ): string {
		if ( preg_match( self::GLOBAL_PALETTE_PATTERN, trim( $color ), $match ) !== 1 ) {
			return $color;
		}

		/** @var callable-string $accessor The theme's accessor; guarded by function_exists() below. */
		$accessor = self::THEME_ACCESSOR;

		if ( ! function_exists( $accessor ) ) {
			return $color;
		}

		$theme = $accessor();

		if ( ! is_object( $theme ) || ! is_callable( [ $theme, 'palette_option' ] ) ) {
			return $color;
		}

		$literal = Cast::to_string( call_user_func( [ $theme, 'palette_option' ], $match[1] ) );

		return $literal !== '' ? $literal : $color;
	}

	/**
	 * The CSS custom property WordPress generates for a theme color, which splits digits from letters
	 * (`theme-palette1` becomes `theme-palette-1`).
	 *
	 * @since 3.9.3
	 *
	 * @param string $slug The theme color's slug.
	 *
	 * @return string The custom property name.
	 */
	private function variable_name( string $slug ): string {
		return self::PRESET_VARIABLE_PREFIX . _wp_to_kebab_case( $slug );
	}

	/**
	 * The colors the site's own palette defines, by normalized slug (as in the color's CSS variable name), so
	 * `brand2` and `brand-2` meet. Where a slug is also a theme color, WordPress gives these precedence when it
	 * generates the color variables.
	 *
	 * @since 3.9.3
	 *
	 * @return array<string, string> Normalized slug => color.
	 */
	private function custom_colors(): array {
		$palette = wp_get_global_settings( [ 'color', 'palette', 'custom' ] );

		if ( ! is_array( $palette ) ) {
			return [];
		}

		$colors = [];

		foreach ( $palette as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$slug  = Cast::to_string( $entry['slug'] ?? '' );
			$color = Cast::to_string( $entry['color'] ?? '' );

			if ( $slug !== '' && $color !== '' ) {
				$colors[ _wp_to_kebab_case( $slug ) ] = $color;
			}
		}

		return $colors;
	}

	/**
	 * The Kadence palette slot to token alias map, only where tokens own the slot: the Kadence theme in
	 * its classic mode. In FSE mode Global Styles owns the palette, so no slot is claimed.
	 *
	 * @since 3.9.3
	 *
	 * @return array<string, string> Slot slug => token alias.
	 */
	private function slot_aliases(): array {
		if ( ! kadence_blocks_is_kadence_theme() || kadence_blocks_is_fse_mode() ) {
			return [];
		}

		return $this->catalog->all()['slots'];
	}
}
