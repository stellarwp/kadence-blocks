<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;
use KadenceWP\KadenceBlocks\Utils\Cast;

/**
 * Writes the font family and registers the Google font when it is one that is loaded.
 *
 * @since TBD
 */
final class Font_Family implements Css_Rule {

	/**
	 * Write the font family of the saved font, from its `family`, `google`, `loadGoogle`, `variant` and `subset`.
	 *
	 * @since TBD
	 *
	 * @param Scope  $scope  The attributes the rule reads from.
	 * @param Writer $writer Where the property is written.
	 *
	 * @return void
	 */
	public function apply( Scope $scope, Writer $writer ): void {
		$family = $scope->get( 'family' );

		if ( empty( $family ) ) {
			return;
		}

		$load      = $scope->get( 'loadGoogle' );
		$is_google = ! empty( $scope->get( 'google' ) ) && ( null === $load || ! empty( $load ) );
		$variant   = Cast::to_string( $scope->get( 'variant' ) );
		$subset    = Cast::to_string( $scope->get( 'subset' ) );

		$writer->property( 0, 'font-family', Cast::to_string( $writer->css()->render_font_family( $family, $is_google, $variant, $subset ) ) );
	}
}
