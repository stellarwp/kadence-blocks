<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders;

use KadenceWP\KadenceBlocks\Css_Builders\Block_Context;

/**
 * A builder that reports what it was given, so a test can see what the factory handed over.
 */
final class Reporting_Builder {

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
	 * Report the block name, a helper of the block and the arguments.
	 *
	 * @param array<string, mixed> $attributes      The block attributes.
	 * @param mixed                $css             The CSS builder.
	 * @param string               $unique_id       The block unique id.
	 * @param string               $unique_style_id The unique id used for the style handle.
	 *
	 * @return string
	 */
	public function build( $attributes, $css, $unique_id, $unique_style_id ): string {
		return $this->context->block_name() . '|' . $this->context->call( 'public_helper', 'from builder' ) . '|' . $attributes['a'] . '|' . $unique_id . '|' . $unique_style_id;
	}
}
