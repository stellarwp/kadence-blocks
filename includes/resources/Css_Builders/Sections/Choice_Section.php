<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Builders\Sections;

use KadenceWP\KadenceBlocks\Css_Builders\Build_Input;
use KadenceWP\KadenceBlocks\Css_Builders\Contracts\Input_Condition;
use KadenceWP\KadenceBlocks\Css_Builders\Contracts\Section;

/**
 * Runs one set of sections when a condition is met and another set when it is not.
 *
 * @since TBD
 */
final class Choice_Section implements Section {

	/**
	 * The condition.
	 *
	 * @since TBD
	 *
	 * @var Input_Condition
	 */
	private $condition;

	/**
	 * The sections to run when the condition is met.
	 *
	 * @since TBD
	 *
	 * @var Section[]
	 */
	private $then;

	/**
	 * The sections to run when the condition is not met.
	 *
	 * @since TBD
	 *
	 * @var Section[]
	 */
	private $otherwise;

	/**
	 * Create the section.
	 *
	 * @since TBD
	 *
	 * @param Input_Condition $condition The condition.
	 * @param Section[]       $then      The sections to run when the condition is met.
	 * @param Section[]       $otherwise The sections to run when it is not.
	 */
	public function __construct( Input_Condition $condition, array $then, array $otherwise ) {
		$this->condition = $condition;
		$this->then      = $then;
		$this->otherwise = $otherwise;
	}

	/**
	 * Run the sections of the matching side.
	 *
	 * @since TBD
	 *
	 * @param Build_Input $input What the section needs to write its CSS.
	 *
	 * @return void
	 */
	public function write( Build_Input $input ): void {
		foreach ( $this->condition->is_met( $input ) ? $this->then : $this->otherwise as $section ) {
			$section->write( $input );
		}
	}
}
