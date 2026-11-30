<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;
use KadenceWP\KadenceBlocks\Utils\Cast;

/**
 * Writes a color property, with its opacity when the block saves one.
 *
 * @since TBD
 */
final class Color implements Css_Rule {

	/**
	 * The CSS property.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $property;

	/**
	 * The attribute of the color.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $key;

	/**
	 * The attribute of the opacity, or null when the color has none.
	 *
	 * @since TBD
	 *
	 * @var string|null
	 */
	private $opacity_key;

	/**
	 * The color used when only the opacity is saved, or null for no color.
	 *
	 * @since TBD
	 *
	 * @var string|null
	 */
	private $fallback;

	/**
	 * The color used when no color is saved, or null for no color.
	 *
	 * @since TBD
	 *
	 * @var string|null
	 */
	private $default_color;

	/**
	 * Create the rule.
	 *
	 * @since TBD
	 *
	 * @param string      $property      The CSS property.
	 * @param string      $key           The attribute of the color.
	 * @param string|null $opacity_key   The attribute of the opacity.
	 * @param string|null $fallback      The color used when only the opacity is saved.
	 * @param string|null $default_color The color used when no color is saved.
	 */
	public function __construct( string $property, string $key, ?string $opacity_key = null, ?string $fallback = null, ?string $default_color = null ) {
		$this->property      = $property;
		$this->key           = $key;
		$this->opacity_key   = $opacity_key;
		$this->fallback      = $fallback;
		$this->default_color = $default_color;
	}

	/**
	 * Write the property.
	 *
	 * @since TBD
	 *
	 * @param Scope  $scope  The attributes the rule reads from.
	 * @param Writer $writer Where the property is written.
	 *
	 * @return void
	 */
	public function apply( Scope $scope, Writer $writer ): void {
		$color   = $scope->get( $this->key );
		$opacity = null === $this->opacity_key ? null : $scope->get( $this->opacity_key );
		$alpha   = null === $this->opacity_key ? null : ( is_numeric( $opacity ) ? $opacity : 1 );

		if ( empty( $color ) ) {
			$color = $this->color_without_saved_color( $opacity );

			if ( null === $color ) {
				return;
			}
		}

		$writer->property( 0, $this->property, Cast::to_string( $writer->css()->render_color( Cast::to_string( $color ), $alpha ) ) );
	}

	/**
	 * The color to write when none is saved: the default, or the fallback when an opacity is saved.
	 *
	 * @since TBD
	 *
	 * @param mixed $opacity The saved opacity.
	 *
	 * @return string|null
	 */
	private function color_without_saved_color( $opacity ): ?string {
		if ( null !== $this->default_color ) {
			return $this->default_color;
		}

		return is_numeric( $opacity ) ? $this->fallback : null;
	}
}
