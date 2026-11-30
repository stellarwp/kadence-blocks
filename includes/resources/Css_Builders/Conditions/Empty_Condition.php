<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Builders\Conditions;

use KadenceWP\KadenceBlocks\Css_Builders\Build_Input;
use KadenceWP\KadenceBlocks\Css_Builders\Contracts\Input_Condition;

/**
 * Met when an attribute is empty.
 *
 * @since TBD
 */
final class Empty_Condition implements Input_Condition {

	/**
	 * The attribute to check.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $attribute;

	/**
	 * Create the condition.
	 *
	 * @since TBD
	 *
	 * @param string $attribute The attribute to check.
	 */
	public function __construct( string $attribute ) {
		$this->attribute = $attribute;
	}

	/**
	 * Whether the attribute is empty.
	 *
	 * @since TBD
	 *
	 * @param Build_Input $input What the section needs to write its CSS.
	 *
	 * @return bool
	 */
	public function is_met( Build_Input $input ): bool {
		return empty( $input->attribute( $this->attribute ) );
	}
}
