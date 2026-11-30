<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Contracts;

use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;

/**
 * One kind of CSS rule: it reads values from the attributes and writes properties for the current selector.
 *
 * @since TBD
 */
interface Css_Rule {

	/**
	 * Write the properties of the rule.
	 *
	 * @since TBD
	 *
	 * @param Scope  $scope  The attributes the rule reads from.
	 * @param Writer $writer Where the properties are written.
	 *
	 * @return void
	 */
	public function apply( Scope $scope, Writer $writer ): void;
}
