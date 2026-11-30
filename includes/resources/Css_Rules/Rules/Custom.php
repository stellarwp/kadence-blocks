<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;

/**
 * Runs a function, for the few rules no other kind fits.
 *
 * @since TBD
 */
final class Custom implements Css_Rule {

	/**
	 * The function. It takes the scope and the writer.
	 *
	 * @since TBD
	 *
	 * @var callable
	 */
	private $callback;

	/**
	 * Create the rule.
	 *
	 * @since TBD
	 *
	 * @param callable $callback The function. It takes the scope and the writer.
	 */
	public function __construct( callable $callback ) {
		$this->callback = $callback;
	}

	/**
	 * Run the function.
	 *
	 * @since TBD
	 *
	 * @param Scope  $scope  The attributes the rule reads from.
	 * @param Writer $writer Where the properties are written.
	 *
	 * @return void
	 */
	public function apply( Scope $scope, Writer $writer ): void {
		( $this->callback )( $scope, $writer );
	}
}
