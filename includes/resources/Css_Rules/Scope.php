<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules;

/**
 * The attributes a rule reads from: all the block attributes, or the object one attribute holds.
 *
 * @since TBD
 */
final class Scope {

	/**
	 * The values.
	 *
	 * @since TBD
	 *
	 * @var array<string, mixed>
	 */
	private $data;

	/**
	 * Create the scope.
	 *
	 * @since TBD
	 *
	 * @param array<string, mixed> $data The values.
	 */
	public function __construct( array $data ) {
		$this->data = $data;
	}

	/**
	 * A value, or null when it is not saved.
	 *
	 * @since TBD
	 *
	 * @param string $key The attribute name.
	 *
	 * @return mixed
	 */
	public function get( string $key ) {
		return $this->data[ $key ] ?? null;
	}

	/**
	 * All the values.
	 *
	 * @since TBD
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		return $this->data;
	}

	/**
	 * The scope of an attribute that saves its settings as the first entry of a list.
	 *
	 * @since TBD
	 *
	 * @param string $key The attribute name.
	 *
	 * @return self An empty scope when the attribute is not saved that way.
	 */
	public function child( string $key ): self {
		$value = $this->data[ $key ] ?? null;

		return new self( is_array( $value ) && is_array( $value[0] ?? null ) ? $value[0] : [] );
	}
}
