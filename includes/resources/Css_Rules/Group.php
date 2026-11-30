<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;

/**
 * The rules for one or more selectors.
 *
 * @since TBD
 */
final class Group {

	/**
	 * The selectors.
	 *
	 * @since TBD
	 *
	 * @var string[]
	 */
	private $selectors;

	/**
	 * The rules.
	 *
	 * @since TBD
	 *
	 * @var Css_Rule[]
	 */
	private $rules;

	/**
	 * The attribute whose object the rules read from, or null for the block attributes.
	 *
	 * @since TBD
	 *
	 * @var string|null
	 */
	private $scope;

	/**
	 * The condition of the group, or null when it always applies. It reads the block attributes.
	 *
	 * @since TBD
	 *
	 * @var Condition|null
	 */
	private $when;

	/**
	 * Create the group.
	 *
	 * @since TBD
	 *
	 * @param string|string[] $selectors The selector, or selectors that share the rules.
	 * @param Css_Rule[]      $rules     The rules.
	 * @param string|null     $scope     The attribute whose object the rules read from.
	 * @param Condition|null  $when      The condition of the group.
	 */
	public function __construct( $selectors, array $rules, ?string $scope = null, ?Condition $when = null ) {
		$this->selectors = is_array( $selectors ) ? $selectors : [ $selectors ];
		$this->rules     = $rules;
		$this->scope     = $scope;
		$this->when      = $when;
	}

	/**
	 * Write the rules, unless the condition of the group is not met.
	 *
	 * @since TBD
	 *
	 * @param Scope  $attributes The block attributes.
	 * @param Writer $writer     Where the properties are written.
	 *
	 * @return void
	 */
	public function apply( Scope $attributes, Writer $writer ): void {
		if ( null !== $this->when && ! $this->when->is_met( $attributes ) ) {
			return;
		}

		$scope = null === $this->scope ? $attributes : $attributes->child( $this->scope );

		$writer->select( $this->selectors );

		foreach ( $this->rules as $rule ) {
			$rule->apply( $scope, $writer );
		}

		$writer->flush();
	}
}
