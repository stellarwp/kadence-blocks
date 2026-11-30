<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules;

/**
 * Tells whether a group of rules applies, from the saved attributes.
 *
 * @since TBD
 */
final class Condition {

	/**
	 * What the condition checks.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $mode;

	/**
	 * The attribute the condition checks.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $key;

	/**
	 * The conditions it combines.
	 *
	 * @since TBD
	 *
	 * @var self[]
	 */
	private $conditions;

	/**
	 * The value the attribute is compared with.
	 *
	 * @since TBD
	 *
	 * @var mixed
	 */
	private $expected;

	/**
	 * Create the condition.
	 *
	 * @since TBD
	 *
	 * @param string $mode       What the condition checks.
	 * @param string $key        The attribute the condition checks.
	 * @param mixed  $expected   The value the attribute is compared with.
	 * @param self[] $conditions The conditions it combines.
	 */
	private function __construct( string $mode, string $key = '', $expected = null, array $conditions = [] ) {
		$this->mode       = $mode;
		$this->key        = $key;
		$this->expected   = $expected;
		$this->conditions = $conditions;
	}

	/**
	 * Met when the attribute is not empty.
	 *
	 * @since TBD
	 *
	 * @param string $key The attribute.
	 *
	 * @return self
	 */
	public static function filled( string $key ): self {
		return new self( 'filled', $key );
	}

	/**
	 * Met when the attribute is not saved.
	 *
	 * @since TBD
	 *
	 * @param string $key The attribute.
	 *
	 * @return self
	 */
	public static function missing( string $key ): self {
		return new self( 'missing', $key );
	}

	/**
	 * Met when the attribute is exactly a value.
	 *
	 * @since TBD
	 *
	 * @param string $key   The attribute.
	 * @param mixed  $value The value.
	 *
	 * @return self
	 */
	public static function is( string $key, $value ): self {
		return new self( 'is', $key, $value );
	}

	/**
	 * Met when the other condition is not.
	 *
	 * @since TBD
	 *
	 * @param self $condition The other condition.
	 *
	 * @return self
	 */
	public static function not( self $condition ): self {
		return new self( 'not', '', null, [ $condition ] );
	}

	/**
	 * Met when every condition is.
	 *
	 * @since TBD
	 *
	 * @param self[] $conditions The conditions.
	 *
	 * @return self
	 */
	public static function all( array $conditions ): self {
		return new self( 'all', '', null, $conditions );
	}

	/**
	 * Met when at least one condition is.
	 *
	 * @since TBD
	 *
	 * @param self[] $conditions The conditions.
	 *
	 * @return self
	 */
	public static function any( array $conditions ): self {
		return new self( 'any', '', null, $conditions );
	}

	/**
	 * Whether the condition is met.
	 *
	 * @since TBD
	 *
	 * @param Scope $scope The attributes.
	 *
	 * @return bool
	 */
	public function is_met( Scope $scope ): bool {
		switch ( $this->mode ) {
			case 'filled':
				return ! empty( $scope->get( $this->key ) );
			case 'missing':
				return null === $scope->get( $this->key );
			case 'is':
				return $this->expected === $scope->get( $this->key );
			case 'not':
				return ! $this->conditions[0]->is_met( $scope );
			case 'all':
				return $this->count_met( $scope ) === count( $this->conditions );
			default:
				return $this->count_met( $scope ) > 0;
		}
	}

	/**
	 * How many of the conditions are met.
	 *
	 * @since TBD
	 *
	 * @param Scope $scope The attributes.
	 *
	 * @return int
	 */
	private function count_met( Scope $scope ): int {
		$met = 0;

		foreach ( $this->conditions as $condition ) {
			$met += $condition->is_met( $scope ) ? 1 : 0;
		}

		return $met;
	}
}
