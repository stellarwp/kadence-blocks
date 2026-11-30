<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules;

/**
 * Tells whether a group of rules applies, from the saved attributes.
 *
 * @since TBD
 */
final class Condition {

	/**
	 * The function of a condition that is checked by a function.
	 *
	 * @since TBD
	 *
	 * @var callable|null
	 */
	private $callback;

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
	 * @param string        $mode       What the condition checks.
	 * @param string        $key        The attribute the condition checks.
	 * @param mixed         $expected   The value the attribute is compared with.
	 * @param self[]        $conditions The conditions it combines.
	 * @param callable|null $callback The function of a condition that is checked by a function.
	 */
	private function __construct( string $mode, string $key = '', $expected = null, array $conditions = [], ?callable $callback = null ) {
		$this->callback   = $callback;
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
	 * Met when the attribute is a list.
	 *
	 * @since TBD
	 *
	 * @param string $key The attribute.
	 *
	 * @return self
	 */
	public static function list( string $key ): self {
		return new self( 'list', $key );
	}

	/**
	 * Met when the attribute is a number, or when the entry of a list attribute is.
	 *
	 * @since TBD
	 *
	 * @param string   $key   The attribute.
	 * @param int|null $index The entry of the list, or null for the attribute itself.
	 *
	 * @return self
	 */
	public static function numeric( string $key, ?int $index = null ): self {
		return new self( 'numeric', $key, $index );
	}

	/**
	 * Met when a function says so. It takes the scope.
	 *
	 * @since TBD
	 *
	 * @param callable $callback The function.
	 *
	 * @return self
	 */
	public static function matches( callable $callback ): self {
		return new self( 'matches', '', null, [], $callback );
	}

	/**
	 * Met when a condition is met by the object an attribute holds, such as `mediaImage`.
	 *
	 * @since TBD
	 *
	 * @param string $key       The attribute.
	 * @param self   $condition The condition, which reads from the object.
	 *
	 * @return self
	 */
	public static function within( string $key, self $condition ): self {
		return new self( 'within', $key, null, [ $condition ] );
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
			case 'list':
				return is_array( $scope->get( $this->key ) );
			case 'within':
				return $this->conditions[0]->is_met( $scope->child( $this->key ) );
			case 'numeric':
				return $this->is_numeric_value( $scope );
			case 'matches':
				return null !== $this->callback && (bool) ( $this->callback )( $scope );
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

	/**
	 * Whether the attribute, or its entry, is a number.
	 *
	 * @since TBD
	 *
	 * @param Scope $scope The attributes.
	 *
	 * @return bool
	 */
	private function is_numeric_value( Scope $scope ): bool {
		$value = $scope->get( $this->key );

		if ( null !== $this->expected ) {
			$value = is_array( $value ) ? ( $value[ $this->expected ] ?? null ) : null;
		}

		return is_numeric( $value );
	}
}
