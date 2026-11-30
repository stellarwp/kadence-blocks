<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules;

/**
 * Builds the CSS of a block from a table of rules.
 *
 * A block lists its groups of rules, in the order they are written, and this class writes them through the CSS builder.
 * Other code can add, remove or change groups with the `kadence_blocks_css_rules` filter.
 *
 * @since TBD
 */
final class Css_Rules {

	/**
	 * Build the CSS of a block.
	 *
	 * @since TBD
	 *
	 * @param string                                      $block_name      The block name without the namespace, such as `infobox`.
	 * @param array<string, mixed>                        $attributes      The block attributes.
	 * @param \Kadence_Blocks_CSS|\Kadence_Blocks_Pro_CSS $css             The CSS builder.
	 * @param string                                      $unique_style_id The unique id used for the style handle.
	 * @param Group[]                                     $groups          The groups of rules, in the order they are written.
	 * @param array<string, string>                       $vars            What the placeholders of a selector stand for, such as `{base}`.
	 *
	 * @return string|null The CSS.
	 */
	public static function build( string $block_name, array $attributes, $css, string $unique_style_id, array $groups, array $vars = [] ) {
		$css->set_style_id( 'kb-' . $block_name . $unique_style_id );

		/**
		 * Filters the groups of rules that build the CSS of a block.
		 *
		 * @since TBD
		 *
		 * @param Group[]              $groups     The groups of rules, in the order they are written.
		 * @param string               $block_name The block name without the namespace, such as `infobox`.
		 * @param array<string, mixed> $attributes The block attributes.
		 *
		 * @return Group[] The groups of rules.
		 */
		$filtered = apply_filters( 'kadence_blocks_css_rules', $groups, $block_name, $attributes );

		$scope  = new Scope( $attributes );
		$writer = new Writer( $css, $vars );

		foreach ( self::valid( $filtered, $groups ) as $group ) {
			$group->apply( $scope, $writer );
		}

		return $css->css_output();
	}

	/**
	 * The groups of the filter. Anything that is not a group is dropped with a notice, and no list keeps the groups of the block.
	 *
	 * @since TBD
	 *
	 * @param mixed   $filtered The value the filter returned.
	 * @param Group[] $groups   The groups of the block.
	 *
	 * @return Group[]
	 */
	private static function valid( $filtered, array $groups ): array {
		if ( ! is_array( $filtered ) ) {
			_doing_it_wrong( 'kadence_blocks_css_rules', esc_html( 'The filter must return a list of groups.' ), 'TBD' );

			return $groups;
		}

		$valid = array_filter(
			$filtered,
			static function ( $group ) {
				return $group instanceof Group;
			}
		);

		if ( count( $valid ) !== count( $filtered ) ) {
			_doing_it_wrong( 'kadence_blocks_css_rules', esc_html( 'Every item must be a Group.' ), 'TBD' );
		}

		return $valid;
	}
}
