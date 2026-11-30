<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;
use KadenceWP\KadenceBlocks\Utils\Cast;

/**
 * Writes the font weight.
 *
 * @since TBD
 */
final class Font_Weight implements Css_Rule {

	/**
	 * Write the weight of the saved font.
	 *
	 * @since TBD
	 *
	 * @param Scope  $scope  The attributes the rule reads from.
	 * @param Writer $writer Where the property is written.
	 *
	 * @return void
	 */
	public function apply( Scope $scope, Writer $writer ): void {
		$weight = $scope->get( 'weight' );

		if ( ! empty( $weight ) ) {
			$writer->property( 0, 'font-weight', Cast::to_string( $writer->css()->render_font_weight( $weight ) ) );
		}
	}
}
