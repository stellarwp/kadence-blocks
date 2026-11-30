<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Builders;

use Kadence_Blocks_CSS;
use Kadence_Blocks_Pro_CSS;
use KadenceWP\KadenceBlocks\Css_Builders\Contracts\Section;

/**
 * Builds the CSS of a block by writing its sections, in order, through the shared CSS builder.
 *
 * Extend it and return the sections from `sections()`. Override `applies()` to skip a block and `derived()` for shared values.
 *
 * @since TBD
 */
abstract class Block_Builder {

	/**
	 * What this builder needs from the block.
	 *
	 * @since TBD
	 *
	 * @var Block_Context
	 */
	protected $context;

	/**
	 * Create the builder.
	 *
	 * @since TBD
	 *
	 * @param Block_Context $context What this builder needs from the block.
	 */
	public function __construct( Block_Context $context ) {
		$this->context = $context;
	}

	/**
	 * Build the block CSS.
	 *
	 * @since TBD
	 *
	 * @param array<string, mixed>                      $attributes      The block attributes.
	 * @param Kadence_Blocks_CSS|Kadence_Blocks_Pro_CSS $css             The CSS builder.
	 * @param string                                    $unique_id       The block unique id.
	 * @param string                                    $unique_style_id The unique id used for the style handle.
	 *
	 * @return string|null
	 */
	public function build( $attributes, $css, $unique_id, $unique_style_id ) {
		if ( ! $this->applies( $attributes ) ) {
			return null;
		}

		$input = new Build_Input( $attributes, $css, $unique_id, $unique_style_id, $this->context, $this->derived( $attributes, $unique_id ) );

		$css->set_style_id( 'kb-' . $this->context->block_name() . $unique_style_id );

		Section_Runner::run( $this->sections(), $input );

		return $css->css_output();
	}

	/**
	 * Whether the block has CSS to build. Blocks that read their settings from a post need the id of that post.
	 *
	 * @since TBD
	 *
	 * @param array<string, mixed> $attributes The block attributes.
	 *
	 * @return bool
	 */
	protected function applies( $attributes ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Blocks override this and read the attributes.
		return true;
	}

	/**
	 * Values worked out once from the attributes, for the sections to read with `$input->derived()`.
	 *
	 * @since TBD
	 *
	 * @param array<string, mixed> $attributes The block attributes.
	 * @param string               $unique_id  The block unique id.
	 *
	 * @return array<string, mixed>
	 */
	protected function derived( $attributes, $unique_id ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Blocks override this and read the arguments.
		return [];
	}

	/**
	 * The sections of the block CSS, in the order they are written.
	 *
	 * @since TBD
	 *
	 * @return Section[]
	 */
	abstract protected function sections(): array;
}
