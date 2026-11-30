<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders\Hooks;

use KadenceWP\KadenceBlocks\Css_Builders\Block_Context;
use KadenceWP\KadenceBlocks\Css_Builders\Build_Input;
use KadenceWP\KadenceBlocks\Css_Builders\Section_Runner;


/**
 * A builder that does not extend the base class: it only takes a context and has a public build() method.
 */
final class Duck_Builder {

	/**
	 * What the builder needs from the block.
	 *
	 * @var Block_Context
	 */
	private $context;

	/**
	 * Create the builder.
	 *
	 * @param Block_Context $context What the builder needs from the block.
	 */
	public function __construct( Block_Context $context ) {
		$this->context = $context;
	}

	/**
	 * Build the CSS by running its own sections.
	 *
	 * @param array<string, mixed> $attributes      The block attributes.
	 * @param \Kadence_Blocks_CSS  $css             The CSS builder.
	 * @param string               $unique_id       The block unique id.
	 * @param string               $unique_style_id The unique id used for the style handle.
	 *
	 * @return string|null
	 */
	public function build( $attributes, $css, $unique_id, $unique_style_id ) {
		$input = new Build_Input( $attributes, $css, $unique_id, $unique_style_id, $this->context, [] );

		Section_Runner::run(
			[
				new Fixture_Selector_Section( '.duck-{id}' ),
				new Fixture_Property_Section( 'color', 'green' ),
			],
			$input
		);

		return $css->css_output();
	}
}
