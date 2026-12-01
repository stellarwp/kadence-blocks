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
 * @since TBD
 */
final class Theme_Palette {

	/**
	 * The prefix WordPress gives the CSS variable of every palette color.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private const PRESET_VARIABLE_PREFIX = '--wp--preset--color--';

	/**
	 * Matches the slug of a Kadence theme palette color, capturing the Kadence palette slot.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private const THEME_SLOT_PATTERN = '/^theme-(palette\d+)$/';

	/**
	 * The palette catalog, source of the slot to token alias map.
	 *
	 * @since TBD
	 *
	 * @var Palette_Catalog
	 */
	private Palette_Catalog $catalog;

	/**
	 * @since TBD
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
	 * @since TBD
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
			$color = $custom[ _wp_to_kebab_case( $slug ) ] ?? Cast::to_string( $entry['color'] ?? '' );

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
	 * @since TBD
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
	 * The CSS custom property WordPress generates for a theme color, which splits digits from letters
	 * (`theme-palette1` becomes `theme-palette-1`).
	 *
	 * @since TBD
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
	 * @since TBD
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
	 * @since TBD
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
