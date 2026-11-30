<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Condition;
use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;

/**
 * Applies rules only when a condition is met, which is read from the attributes the rule reads from.
 *
 * @since TBD
 */
final class When implements Css_Rule {

	/**
	 * The condition.
	 *
	 * @since TBD
	 *
	 * @var Condition
	 */
	private $condition;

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
	 * @param Condition  $condition The condition.
	 * @param Css_Rule[] $rules     The rules.
	 */
	public function __construct( Condition $condition, array $rules ) {
		$this->condition = $condition;
		$this->rules     = $rules;
	}

	/**
	 * Apply the rules when the condition is met.
	 *
	 * @since TBD
	 *
	 * @param Scope  $scope  The attributes the rule reads from.
	 * @param Writer $writer Where the properties are written.
	 *
	 * @return void
	 */
	public function apply( Scope $scope, Writer $writer ): void {
		if ( ! $this->condition->is_met( $scope ) ) {
			return;
		}

		foreach ( $this->rules as $rule ) {
			$rule->apply( $scope, $writer );
		}
	}
}
