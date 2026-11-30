<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;

/**
 * Applies rules to the object an attribute holds, so one group can read from several of them.
 *
 * @since TBD
 */
final class Within implements Css_Rule {

	/**
	 * The attribute whose object the rules read from.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $key;

	/**
	 * The rules.
	 *
	 * @since TBD
	 *
	 * @var Css_Rule[]
	 */
	private $rules;

	/**
	 * Create the rule.
	 *
	 * @since TBD
	 *
	 * @param string     $key   The attribute whose object the rules read from.
	 * @param Css_Rule[] $rules The rules.
	 */
	public function __construct( string $key, array $rules ) {
		$this->key   = $key;
		$this->rules = $rules;
	}

	/**
	 * Apply the rules to the object.
	 *
	 * @since TBD
	 *
	 * @param Scope  $scope  The attributes the rule reads from.
	 * @param Writer $writer Where the properties are written.
	 *
	 * @return void
	 */
	public function apply( Scope $scope, Writer $writer ): void {
		$child = $scope->child( $this->key );

		foreach ( $this->rules as $rule ) {
			$rule->apply( $child, $writer );
		}
	}
}
