<?php
/**
 * Class to Build the Advanced Form Checkbox Block.
 *
 * @package Kadence Blocks
 */

use KadenceWP\KadenceBlocks\Utils\Cast;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class to Build the Advanced Form Checkbox Block.
 */
class Kadence_Blocks_Checkbox_Block extends Kadence_Blocks_Advanced_Form_Input_Block {

	/**
	 * Instance of this class
	 *
	 * @var null
	 */
	private static $instance = null;

	/**
	 * Block name within this namespace.
	 *
	 * @var string
	 */
	protected $block_name = 'checkbox';


	/**
	 * Instance Control
	 */
	public static function get_instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Builds CSS for block.
	 *
	 * @param array  $attributes the blocks attributes.
	 * @param string $css the css class for blocks.
	 * @param string $unique_id the blocks attr ID.
	 * @param string $unique_style_id the blocks alternate ID for queries.
	 */
	public function build_css( $attributes, $css, $unique_id, $unique_style_id ) {
		$class_id = $this->class_id( $attributes );
		$css->set_style_id( 'kb-' . $this->block_name . $unique_style_id );
		$css->set_selector( '.wp-block-kadence-advanced-form .kb-field' . $class_id );

		$css->render_responsive_range( $attributes, 'maxWidth', 'max-width', 'maxWidthUnit' );
		$css->render_responsive_range( $attributes, 'minWidth', 'min-width', 'minWidthUnit' );

		return $css->css_output();
	}

	/**
	 * Return dynamically generated HTML for block
	 *
	 * @param array<string, mixed> $attributes     The block attributes.
	 * @param string               $unique_id      The block unique ID.
	 * @param string               $content        The block inner content.
	 * @param WP_Block             $block_instance The instance of the WP_Block class that represents the block being rendered.
	 *
	 * @return mixed
	 */
	public function build_html( $attributes, $unique_id, $content, $block_instance ) {
		$is_required              = $this->is_required( $attributes );
		$class_id                 = $this->class_id( $attributes );
		$outer_classes            = [ 'kb-adv-form-field', 'kb-field' . $class_id ];
		$wrapper_args             = [
			'class' => implode( ' ', $outer_classes ),
		];
		$wrapper_attributes       = get_block_wrapper_attributes( $wrapper_args );
		$inner_content            = '';
		$check_label              = $attributes;
		$check_label['inputName'] = 'cb' . $class_id;
		$inline_class             = '';
		if ( isset( $attributes['inline'] ) && true === $attributes['inline'] ) {
			$inline_class = ' kb-radio-check-items-inline';
		}
		$inner_content .= '<fieldset class="kb-radio-check-item-wrap' . esc_attr( $inline_class ) . '" id="' . esc_attr( $this->field_name( $check_label ) ) . '" data-type="checkbox" data-required="' . esc_attr( $is_required ) . '" ' . $this->additional_fieldset_attributes( $attributes ) . '>';
		$inner_content .= $this->field_legend( $check_label );
		$inner_content .= $this->field_aria_label( $attributes );
		foreach ( is_array( $attributes['options'] ) ? $attributes['options'] : [] as $key => $option ) {
			if ( ! is_array( $option ) ) {
				continue;
			}
			$id                     = 'field' . $class_id . '_' . $key;
			$option_value           = $this->get_option_value( $option );
			$is_checked_from_param  = ! empty( $option_value ) && $option_value && in_array( $option_value, explode( ',', $this->get_default( $attributes ) ) );
			$is_checked_from_editor = ! empty( $option['selected'] );
			$is_checked             = $is_checked_from_editor || $is_checked_from_param;

			$inner_content .= '<div class="kb-radio-check-item">';
			$inner_content .= '<input class="kb-checkbox-style" type="checkbox" ' . $this->aria_described_by( $attributes ) . ' id="' . esc_attr( $id ) . '" name="' . esc_attr( $this->field_name( $attributes ) ) . '[]"' . ( $is_checked ? ' checked' : '' ) . ' value="' . esc_attr( $option_value ) . '">';

			$inner_content .= '<label for="' . esc_attr( $id ) . '">' . wp_kses_post( Cast::to_string( $option['label'] ) ) . '</label>';

			$description    = [
				'uniqueID' => $id,
				'label'    => ! empty( $attributes['description'] ) ? ' ' . $attributes['description'] : '',
			];
			$inner_content .= $this->field_label( $description );

			$inner_content .= '</div>';
		}

		$inner_content .= '</fieldset>';

		$inner_content .= $this->field_help_text( $attributes );

		$content = sprintf( '<div %1$s>%2$s</div>', $wrapper_attributes, $inner_content );

		return $content;
	}

	/**
	 * Get the default value for matching against the field options.
	 *
	 * @since 3.9.1.1
	 *
	 * @param array<string, mixed> $attributes The block attributes.
	 *
	 * @return string The default value.
	 */
	public function get_default( $attributes ) {
		return $this->get_raw_default( $attributes );
	}
}

Kadence_Blocks_Checkbox_Block::get_instance();
