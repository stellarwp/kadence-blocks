<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Builders;

use Kadence_Blocks_CSS;
use Kadence_Blocks_Pro_CSS;
use ReflectionClass;
use RuntimeException;

/**
 * Builds the CSS of a block with the builder class made for it.
 *
 * A block's `build_css()` only names its builder and hands over what it was given. The builder class is loaded by the
 * autoloader of the plugin that owns it, so blocks of other plugins work the same way.
 *
 * @since TBD
 */
final class Builder_Factory {

	/**
	 * Build the CSS of a block with its builder class.
	 *
	 * @since TBD
	 *
	 * @param string                                    $builder_class   The builder class.
	 * @param object                                    $block           The block whose CSS is built.
	 * @param string                                    $block_name      The block name without the namespace.
	 * @param array<string, mixed>                      $attributes      The block attributes.
	 * @param Kadence_Blocks_CSS|Kadence_Blocks_Pro_CSS $css             The CSS builder.
	 * @param string                                    $unique_id       The block unique id.
	 * @param string                                    $unique_style_id The unique id used for the style handle.
	 *
	 * @return string|null
	 */
	public static function build( $builder_class, $block, $block_name, $attributes, $css, $unique_id, $unique_style_id ) {
		$builder = self::create( $builder_class, $block, $block_name );
		// @phpstan-ignore method.notFound (A builder from a filter only needs a public build() method.)
		$output = $builder->build( $attributes, $css, $unique_id, $unique_style_id );

		/**
		 * Fires after the CSS of a block was built, for code that reacts to a block being built, such as loading assets.
		 *
		 * The CSS itself is already stored by the CSS builder; changing it is done with the `kadence_blocks_css_sections` filter.
		 *
		 * @since TBD
		 *
		 * @param string      $block_name The block name without the namespace, such as `infobox`.
		 * @param array<string, mixed>       $attributes The block attributes.
		 * @param string|null $output     The CSS built.
		 * @param string      $unique_id  The block unique id.
		 */
		do_action( 'kadence_blocks_css_built', $block_name, $attributes, $output, $unique_id );

		return $output;
	}

	/**
	 * Create the builder of a block.
	 *
	 * @since TBD
	 *
	 * @param string $builder_class The builder class.
	 * @param object $block         The block whose CSS is built.
	 * @param string $block_name    The block name without the namespace.
	 *
	 * @throws RuntimeException When the builder class does not exist or has no public build() method.
	 *
	 * @return object
	 */
	public static function create( $builder_class, $block, $block_name ) {
		/**
		 * Filters the class that builds the CSS of a block, so a plugin can replace the builder of any block.
		 *
		 * The class must exist, take a Block_Context in its constructor and have a public `build()` method
		 * like Block_Builder. A value that is not a usable builder is ignored with a notice and the builder
		 * of the block runs, so a mistake in a filter does not stop the page.
		 *
		 * @since TBD
		 *
		 * @param string $builder_class The builder class.
		 * @param string $block_name    The block name without the namespace, such as `infobox`.
		 * @param object $block         The block whose CSS is built.
		 */
		$filtered = apply_filters( 'kadence_blocks_css_builder_class', $builder_class, $block_name, $block );

		if ( self::is_builder( $filtered ) ) {
			$builder_class = $filtered;
		} elseif ( $filtered !== $builder_class ) {
			_doing_it_wrong( 'kadence_blocks_css_builder_class', esc_html( 'The filter must return the name of a class that exists and has a public build() method. The builder of the block is used instead.' ), 'TBD' );
		}

		if ( ! self::is_builder( $builder_class ) ) {
			throw new RuntimeException( sprintf( 'The CSS builder class %s does not exist or has no public build() method.', $builder_class ) );
		}

		return new $builder_class( new Block_Context( $block_name, new Block_Bridge( $block ) ) );
	}

	/**
	 * Whether a value is the name of a class that can be created and has a public build() method.
	 *
	 * @since TBD
	 *
	 * @param mixed $builder_class The value.
	 *
	 * @return bool
	 */
	private static function is_builder( $builder_class ): bool {
		return is_string( $builder_class )
			&& class_exists( $builder_class )
			&& ( new ReflectionClass( $builder_class ) )->isInstantiable()
			&& in_array( 'build', get_class_methods( $builder_class ), true );
	}
}
