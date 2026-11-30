<?php
/**
 * Class to Build the Info Box Block.
 *
 * @package Kadence Blocks
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use KadenceWP\KadenceBlocks\Css_Rules\Condition;
use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Css_Rules;
use KadenceWP\KadenceBlocks\Css_Rules\Group;
use KadenceWP\KadenceBlocks\Css_Rules\Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Source;
use KadenceWP\KadenceBlocks\Css_Rules\Unit;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;
use KadenceWP\KadenceBlocks\Utils\Cast;
use KadenceWP\KadenceBlocks\Site_Styles\Contracts\Legacy_Group_Attributes;
use KadenceWP\KadenceBlocks\Site_Styles\Contracts\Supports_Site_Styles;

/**
 * Class to Build the Info Box Block.
 *
 * @category class
 */
class Kadence_Blocks_Infobox_Block extends Kadence_Blocks_Abstract_Block implements Supports_Site_Styles, Legacy_Group_Attributes {
	/**
	 * Instance of this class
	 *
	 * @var null
	 */
	private static $instance = null;

	/**
	 * Selector of the link wrapper.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private const LINK = '{base} .kt-blocks-info-box-link-wrap';

	/**
	 * Selector of the block inside a horizontal column.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private const COLUMN_BASE = '.wp-block-kadence-column.kb-section-dir-horizontal > .kt-inside-inner-col > {base}';

	/**
	 * Selector of the media box inside the link wrapper.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private const MEDIA_IN_LINK = '{base} .kt-blocks-info-box-link-wrap .kt-blocks-info-box-media';

	/**
	 * Block name within this namespace.
	 *
	 * @var string
	 */
	protected $block_name = 'infobox';

	/**
	 * Allowed HTML tags for front end output
	 *
	 * @var string[]
	 */
	protected $allowed_html_tags = array( 'heading', 'p', 'span', 'div' );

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
		$base      = ( ! empty( $attributes['kbVersion'] ) && $attributes['kbVersion'] > 1 ? '.kt-info-box' : '#kt-info-box' ) . $unique_id;
		$title_tag = $this->get_html_tag(
			array_merge(
				$attributes,
				[
					'titleTagLevel' => ! empty( $attributes['titleFont'][0]['level'] ) ? $attributes['titleFont'][0]['level'] : 2,
					'titleTagType'  => ! empty( $attributes['titleTagType'] ) ? $attributes['titleTagType'] : 'heading',
				],
			),
			'titleTagType',
			'h2',
			$this->allowed_html_tags,
			'titleTagLevel',
		);
		$groups    = array_merge(
			self::full_height_groups(),
			self::container_groups(),
			self::image_groups(),
			self::icon_and_number_groups(),
			self::media_style_groups(),
			self::draw_border_groups(),
			self::title_groups(),
			self::media_alignment_groups(),
			self::text_groups(),
			self::learn_more_groups(),
		);

		return Css_Rules::build(
			$this->block_name,
			$attributes,
			$css, // @phpstan-ignore argument.type (The documented type of $css, inherited from Kadence_Blocks_Abstract_Block, is a string.)
			$unique_style_id,
			$groups,
			[
				'base' => $base,
				'tag'  => $title_tag,
			]
		);
	}

	/**
	 * The editor paints every Info Box value itself, inline or in its own style
	 * tag, and the instance rule outranks core's, so every site value goes
	 * through the overlay.
	 *
	 * @since 3.9.0
	 */
	public function site_styles_overlay_attributes(): array {
		return array_merge( array_merge( ...$this->site_styles_attribute_groups() ), [ 'titleColor', 'titleHoverColor', 'textColor', 'textHoverColor' ] );
	}

	/**
	 * @inheritDoc
	 *
	 * @since 3.9.0
	 */
	public function site_styles_attributes_map(): array {
		return [];
	}

	/**
	 * @inheritDoc
	 *
	 * @since 3.9.0
	 */
	public function site_styles_supports(): array {
		return [];
	}

	/**
	 * @inheritDoc
	 *
	 * @since 3.9.0
	 */
	public function site_styles_selectors(): array {
		return [];
	}

	/**
	 * Each spacing, border, radius, shadow, max width and min height takes its
	 * devices and unit with it, and each font and the text spacing are kept
	 * whole.
	 *
	 * @since 3.9.0
	 */
	public function site_styles_attribute_groups(): array {
		return [
			[ 'containerBackground' ],
			[ 'containerHoverBackground' ],
			[ 'borderStyle', 'tabletBorderStyle', 'mobileBorderStyle' ],
			[ 'borderRadius', 'tabletBorderRadius', 'mobileBorderRadius', 'borderRadiusUnit' ],
			[ 'borderHoverStyle', 'tabletBorderHoverStyle', 'mobileBorderHoverStyle' ],
			[ 'borderHoverRadius', 'tabletBorderHoverRadius', 'mobileBorderHoverRadius', 'borderHoverRadiusUnit' ],
			[ 'containerPadding', 'containerTabletPadding', 'containerMobilePadding', 'containerPaddingType' ],
			[ 'containerMargin', 'tabletContainerMargin', 'mobileContainerMargin', 'containerMarginUnit' ],
			[ 'displayShadow', 'shadow', 'tabletShadow', 'mobileShadow', 'shadowHover', 'tabletShadowHover', 'mobileShadowHover' ],
			[ 'maxWidth', 'tabletMaxWidth', 'mobileMaxWidth', 'maxWidthUnit', 'maxWidthTabletUnit', 'maxWidthMobileUnit' ],
			[ 'titleFont' ],
			[ 'titleMinHeight', 'titleMinHeightUnit' ],
			[ 'textFont' ],
			[ 'textSpacing' ],
			[ 'textMinHeight', 'textMinHeightUnit' ],
		];
	}

	/**
	 * Info Boxes saved before the border arrays carry the old border color,
	 * width and radius, which build_css() renders instead of the border and
	 * radius, and the old background opacities, which build_css() applies to
	 * any background. The old width and radius keep the hover border and
	 * radius too, so an old box doesn't gain the site border only on hover.
	 *
	 * @since 3.9.0
	 */
	public function site_styles_legacy_group_attributes(): array {
		return [
			'containerBackground'      => [ 'containerBackgroundOpacity' ],
			'containerHoverBackground' => [ 'containerHoverBackgroundOpacity' ],
			'borderStyle'              => [ 'containerBorder', 'containerBorderWidth', 'containerBorderRadius' ],
			'borderRadius'             => [ 'containerBorder', 'containerBorderWidth', 'containerBorderRadius' ],
			'borderHoverStyle'         => [ 'containerHoverBorder', 'containerBorderWidth' ],
			'borderHoverRadius'        => [ 'containerHoverBorder', 'containerBorderRadius' ],
		];
	}

	/**
	 * Groups that stretch the block and its link to the full column height.
	 *
	 * @since TBD
	 *
	 * @return array<Group>
	 */
	private static function full_height_groups(): array {
		$link            = self::LINK;
		$column_base     = self::COLUMN_BASE;
		$tall_learn      = self::tall_learn();
		$h_align_devices = self::h_align_devices();

		return [
			Rule::group( '{base}', [ Rule::fixed( 'height', '100%' ) ], null, Condition::filled( 'fullHeight' ) ),
			Rule::group(
				$column_base,
				[ Rule::fixed( 'height', 'auto' ), Rule::fixed( 'align-self', 'stretch' ) ],
				null,
				Condition::filled( 'fullHeight' ),
			),
			Rule::group(
				$link . ' .kt-infobox-textcontent',
				[
					Rule::fixed( 'display', 'flex' ),
					Rule::fixed( 'flex-direction', 'column' ),
					Rule::variants(
						'hAlign',
						[
							'right' => [ 'align-items' => 'flex-end' ],
							'left'  => [ 'align-items' => 'flex-start' ],
						],
						[ 'align-items' => 'center' ],
						[ 'align-items' => 'center' ],
					),
					Rule::variants(
						$h_align_devices,
						[
							'right'  => [ 'align-items' => 'flex-end' ],
							'left'   => [ 'align-items' => 'flex-start' ],
							'center' => [ 'align-items' => 'center' ],
						],
					),
					Rule::fixed( 'flex-grow', '1' ),
				],
				null,
				$tall_learn,
			),
			Rule::group(
				$link . ' .kt-infobox-textcontent .kt-blocks-info-box-learnmore-wrap',
				[ Rule::fixed( 'margin-top', 'auto' ) ],
				null,
				$tall_learn,
			),
		];
	}

	/**
	 * Groups for the container: max width, border, background, padding, margin, shadow and the hover state.
	 *
	 * @since TBD
	 *
	 * @return array<Group>
	 */
	private static function container_groups(): array {
		$link                      = self::LINK;
		$column_base               = self::COLUMN_BASE;
		$old_border                = self::old_border();
		$media_on_top              = self::media_on_top();
		$h_align_devices           = self::h_align_devices();
		$max_width                 = self::max_width();
		$max_width_unit            = self::max_width_unit();
		$media_align_top_container = '{base} .kt-blocks-info-box-media-align-top .kt-blocks-info-box-media-container';

		return [
			Rule::group( $column_base, [ Rule::length( 'max-width', $max_width, $max_width_unit ) ] ),
			Rule::group( $column_base . ' .kt-blocks-info-box-link-wrap', [ Rule::fixed( 'max-width', 'unset' ) ] ),
			Rule::group(
				$link,
				[
					Rule::when(
						Condition::filled( 'fullHeight' ),
						[
							Rule::fixed( 'height', '100%' ),
							Rule::when(
								Condition::all( [ Condition::filled( 'displayLearnMore' ), $media_on_top ] ),
								[ Rule::fixed( 'display', 'flex' ), Rule::fixed( 'flex-direction', 'column' ) ],
							),
						],
					),
					Rule::when(
						$old_border,
						[
							Rule::color( 'border-color', 'containerBorder', 'containerBorderOpacity' ),
							Rule::length( 'border-radius', 'containerBorderRadius' ),
							Rule::helper( 'render_measure_output', [ 'containerBorderWidth', 'border-width' ] ),
						],
					),
					Rule::when(
						Condition::not( $old_border ),
						[
							Rule::helper( 'render_border_styles', [ 'borderStyle' ] ),
							Rule::helper(
								'render_measure_output',
								[ 'borderRadius', 'border-radius', [ 'unit_key' => 'borderRadiusUnit' ] ],
							),
						],
					),
					Rule::value( 'text-align', $h_align_devices ),
					Rule::color( 'background', 'containerBackground', 'containerBackgroundOpacity', '#f2f2f2' ),
					Rule::length( 'max-width', $max_width, $max_width_unit ),
					Rule::helper(
						'render_measure_output',
						[
							'containerPadding',
							'padding',
							[
								'tablet_key' => 'containerTabletPadding',
								'mobile_key' => 'containerMobilePadding',
							],
						],
					),
					Rule::helper(
						'render_measure_output',
						[ 'containerMargin', 'margin', [ 'unit_key' => 'containerMarginUnit' ] ],
					),
					Rule::when(
						Condition::is( 'displayShadow', true ),
						[ Rule::shadow( Source::per_device( 'shadow', 'tabletShadow', 'mobileShadow' ) ) ],
					),
				],
			),
			Rule::group(
				$media_align_top_container,
				[ Rule::fixed( 'max-width', '100%' ) ],
				null,
				Condition::is( 'maxWidthUnit', '%' ),
			),
			Rule::group(
				$link . ':hover',
				[
					Rule::when(
						Condition::filled( 'containerHoverBorder' ),
						[ Rule::color( 'border-color', 'containerHoverBorder', 'containerHoverBorderOpacity' ) ],
					),
					Rule::when(
						Condition::not( Condition::filled( 'containerHoverBorder' ) ),
						[
							Rule::helper( 'render_border_styles', [ 'borderHoverStyle' ] ),
							Rule::helper(
								'render_measure_output',
								[ 'borderHoverRadius', 'border-radius', [ 'unit_key' => 'borderHoverRadiusUnit' ] ],
							),
						],
					),
					Rule::color( 'background', 'containerHoverBackground', 'containerHoverBackgroundOpacity' ),
					Rule::when(
						Condition::is( 'displayShadow', true ),
						[
							Rule::shadow(
								Source::per_device( 'shadowHover', 'tabletShadowHover', 'mobileShadowHover' ),
								'0px 0px 14px 0px rgba(0,0,0,0.2)',
							),
						],
					),
				],
			),
		];
	}

	/**
	 * Groups for an image or SVG media: ratio box, size and SVG fill.
	 *
	 * @since TBD
	 *
	 * @return array<Group>
	 */
	private static function image_groups(): array {
		$is_svg                = Condition::within( 'mediaImage', Condition::is( 'subtype', 'svg+xml' ) );
		$svg_image             = '{base} .kt-blocks-info-box-media .kt-info-box-image';
		$svg_image_fill        = '{base} .kt-blocks-info-box-media .kt-info-box-image, {base} .kt-blocks-info-box-media .kt-info-box-image path';
		$svg_image_fill_hover  = '{base} .kt-blocks-info-box-link-wrap:hover .kt-blocks-info-box-media .kt-info-box-image, {base} .kt-blocks-info-box-link-wrap:hover .kt-blocks-info-box-media .kt-info-box-image path';
		$image_ratio_box       = '{base} .kadence-info-box-image-inner-intrisic-container .kadence-info-box-image-intrisic';
		$image_container       = '{base} .kadence-info-box-image-inner-intrisic-container';
		$image_ratio_from_size = static function ( Scope $scope, Writer $writer ): void {
			$writer->property( 0, 'padding-bottom', round( ( absint( Cast::to_string( $scope->get( 'height' ) ) ) / max( 1, absint( Cast::to_string( $scope->get( 'width' ) ) ) ) ) * 100, 4 ) . '%' );
		};

		return [
			Rule::group(
				'{base}.wp-block-kadence-infobox',
				[ Rule::fixed( 'max-width', '100%' ) ],
				null,
				Condition::is( 'mediaType', 'image' ),
			),
			Rule::group(
				$image_container,
				[ Rule::within( 'mediaImage', [ Rule::length( 'max-width', 'maxWidth' ) ] ) ],
				null,
				Condition::is( 'mediaType', 'image' ),
			),
			Rule::group(
				$image_ratio_box,
				[
					Rule::when(
						Condition::all(
							[ Condition::filled( 'imageRatio' ), Condition::not( Condition::is( 'imageRatio', 'inherit' ) ) ],
						),
						[
							Rule::variants(
								'imageRatio',
								[
									'land43'  => [ 'padding-bottom' => '75%' ],
									'land32'  => [ 'padding-bottom' => '66.67%' ],
									'land169' => [ 'padding-bottom' => '56.25%' ],
									'land21'  => [ 'padding-bottom' => '50%' ],
									'land31'  => [ 'padding-bottom' => '33%' ],
									'land41'  => [ 'padding-bottom' => '25%' ],
									'port34'  => [ 'padding-bottom' => '133.33%' ],
									'port23'  => [ 'padding-bottom' => '150%' ],
								],
								[ 'padding-bottom' => '100%' ],
							),
						],
					),
					Rule::when(
						Condition::not(
							Condition::all(
								[ Condition::filled( 'imageRatio' ), Condition::not( Condition::is( 'imageRatio', 'inherit' ) ) ],
							),
						),
						[
							Rule::within(
								'mediaImage',
								[
									Rule::when(
										Condition::all( [ Condition::numeric( 'height' ), Condition::numeric( 'width' ) ] ),
										[ Rule::custom( $image_ratio_from_size ) ],
									),
								],
							),
						],
					),
					Rule::within(
						'mediaImage',
						[
							Rule::length( 'width', 'width' ),
							Rule::when( Condition::filled( 'height' ), [ Rule::fixed( 'height', '0px' ) ] ),
						],
					),
					Rule::fixed( 'max-width', '100%' ),
				],
				null,
				Condition::is( 'mediaType', 'image' ),
			),
			Rule::group(
				$svg_image,
				[
					Rule::within(
						'mediaImage',
						[
							Rule::length( 'width', 'maxWidth' ),
							Rule::when( Condition::filled( 'maxWidth' ), [ Rule::fixed( 'height', 'auto' ) ] ),
						],
					),
				],
				null,
				$is_svg,
			),
			Rule::group( $svg_image_fill, [ Rule::within( 'mediaIcon', [ Rule::value( 'fill', 'color' ) ] ) ], null, $is_svg ),
			Rule::group(
				$svg_image_fill_hover,
				[ Rule::within( 'mediaIcon', [ Rule::value( 'fill', 'hoverColor' ) ] ) ],
				null,
				$is_svg,
			),
		];
	}

	/**
	 * Groups for the icon size and the number font.
	 *
	 * @since TBD
	 *
	 * @return array<Group>
	 */
	private static function icon_and_number_groups(): array {
		$icon_targets = '{base} .kadence-info-box-icon-container .kt-info-svg-icon, {base} .kt-info-svg-icon-flip, {base} .kt-blocks-info-box-number';

		return [
			Rule::group(
				$icon_targets,
				[
					Rule::within(
						'mediaIcon',
						[
							Rule::length( 'font-size', 'size', Unit::attribute( 'unit', 'px', true ) ),
							Rule::length(
								'font-size',
								Source::per_device( null, 'tabletSize', 'mobileSize' ),
								Unit::attribute( 'unit', 'px', true ),
								true,
							),
						],
					),
				],
			),
			Rule::group(
				'{base} .kt-blocks-info-box-number',
				[
					Rule::within(
						'mediaNumber',
						[ Rule::font_family(), Rule::value( 'font-style', 'style' ), Rule::font_weight() ],
					),
				],
			),
		];
	}

	/**
	 * Groups for the media box: colors, border, radius, padding, margin and the hover colors.
	 *
	 * @since TBD
	 *
	 * @return array<Group>
	 */
	private static function media_style_groups(): array {
		$media_on_top    = self::media_on_top();
		$kept_unit       = self::kept_unit();
		$media_image_img = '{base} .kt-blocks-info-box-media .kadence-info-box-image-intrisic img';
		$media_hover     = '{base} .kt-blocks-info-box-link-wrap:hover .kt-blocks-info-box-media';
		$has_image_pad   = Condition::matches(
			static function ( Scope $scope ): bool {
				$style = $scope->child( 'mediaStyle' );

				return ! empty( $style->get( 'borderRadius' ) ) && is_array( $style->get( 'padding' ) ) && array_filter( $style->get( 'padding' ), 'is_numeric' ) !== [] && max( $style->get( 'padding' ) ) > 0;
			}
		);

		return [
			Rule::group(
				'{base} .kt-blocks-info-box-media',
				[
					Rule::within( 'mediaIcon', [ Rule::color( 'color', 'color' ) ] ),
					Rule::within(
						'mediaStyle',
						[
							Rule::color( 'background', 'background' ),
							Rule::color( 'border-color', 'border' ),
							Rule::length( 'border-radius', 'borderRadius', $kept_unit( 'borderRadiusUnit' ) ),
							Rule::when( Condition::filled( 'borderRadius' ), [ Rule::fixed( 'overflow', 'hidden' ) ] ),
							Rule::sides( 'border-%s-width', 'borderWidth', $kept_unit( 'borderWidthUnit' ) ),
							Rule::sides( 'padding-%s', 'padding', $kept_unit( 'paddingUnit' ) ),
						],
					),
					Rule::when(
						Condition::not( $media_on_top ),
						[ Rule::within( 'mediaStyle', [ Rule::sides( 'margin-%s', 'margin', $kept_unit( 'marginUnit' ) ) ] ) ],
					),
				],
			),
			Rule::group(
				'{base} .kt-blocks-info-box-media-container',
				[ Rule::within( 'mediaStyle', [ Rule::sides( 'margin-%s', 'margin', $kept_unit( 'marginUnit' ) ) ] ) ],
				null,
				$media_on_top,
			),
			Rule::group(
				$media_image_img,
				[
					Rule::within(
						'mediaStyle',
						[ Rule::length( 'border-radius', 'borderRadius', $kept_unit( 'borderRadiusUnit' ) ) ],
					),
				],
				null,
				$has_image_pad,
			),
			Rule::group(
				$media_hover,
				[
					Rule::within( 'mediaIcon', [ Rule::color( 'color', 'hoverColor' ) ] ),
					Rule::within(
						'mediaStyle',
						[ Rule::color( 'background', 'hoverBackground' ), Rule::color( 'border-color', 'hoverBorder' ) ],
					),
				],
			),
		];
	}

	/**
	 * Groups for the draw-border hover animation of the media box.
	 *
	 * @since TBD
	 *
	 * @return array<Group>
	 */
	private static function draw_border_groups(): array {
		$draws_border         = self::draws_border();
		$media_in_link        = self::MEDIA_IN_LINK;
		$media_in_link_ends   = '{base} .kt-blocks-info-box-link-wrap .kt-blocks-info-box-media:before, {base} .kt-blocks-info-box-link-wrap .kt-blocks-info-box-media:after';
		$media_in_link_before = '{base} .kt-blocks-info-box-link-wrap .kt-blocks-info-box-media:before';
		$media_hover_after    = '{base} .kt-blocks-info-box-link-wrap:hover .kt-blocks-info-box-media:after';
		$media_hover_before   = '{base} .kt-blocks-info-box-link-wrap:hover .kt-blocks-info-box-media:before';
		$border_shadow        = static function ( Scope $scope, Writer $writer ): void {
			if ( is_array( $scope->get( 'borderWidth' ) ) ) {
				$color = ! empty( $scope->get( 'border' ) ) ? $scope->get( 'border' ) : '#444444';

				$writer->property( 0, 'box-shadow', 'inset 0 0 0 ' . $scope->get( 'borderWidth' )[0] . 'px ' . $color );
			}
		};

		return [
			Rule::group(
				$media_in_link,
				[ Rule::fixed( 'border-width', '0px' ), Rule::within( 'mediaStyle', [ Rule::custom( $border_shadow ) ] ) ],
				null,
				$draws_border,
			),
			Rule::group(
				$media_in_link_ends,
				[ Rule::within( 'mediaStyle', [ Rule::length( 'border-radius', 'borderRadius' ) ] ) ],
				null,
				$draws_border,
			),
			Rule::group(
				$media_in_link_before,
				[ Rule::within( 'mediaStyle', [ Rule::length( 'border-width', Source::entry( 'borderWidth', 0 ) ) ] ) ],
				null,
				$draws_border,
			),
			Rule::group(
				$media_hover_after,
				[
					Rule::within(
						'mediaStyle',
						[
							Rule::when(
								Condition::list( 'borderWidth' ),
								[
									Rule::color( 'border-right-color', 'hoverBorder', null, null, '#444444' ),
									Rule::length( 'border-right-width', Source::entry( 'borderWidth', 0 ) ),
									Rule::length( 'border-top-width', Source::entry( 'borderWidth', 0 ) ),
									Rule::length( 'border-bottom-width', Source::entry( 'borderWidth', 0 ) ),
								],
							),
						],
					),
				],
				null,
				$draws_border,
			),
			Rule::group(
				$media_hover_before,
				[
					Rule::within(
						'mediaStyle',
						[
							Rule::color( 'border-top-color', 'hoverBorder', null, null, '#444444' ),
							Rule::color( 'border-right-color', 'hoverBorder', null, null, '#444444' ),
							Rule::color( 'border-bottom-color', 'hoverBorder', null, null, '#444444' ),
						],
					),
				],
				null,
				$draws_border,
			),
		];
	}

	/**
	 * Groups for the title: color, font, spacing, hover color and minimum height.
	 *
	 * @since TBD
	 *
	 * @return array<Group>
	 */
	private static function title_groups(): array {
		$link      = self::LINK;
		$title     = '{base} .kt-infobox-textcontent {tag}.kt-blocks-info-box-title';
		$kept_unit = self::kept_unit();
		$font_box  = array_merge( Rule::font(), self::spacing_rules() );

		return [
			Rule::group( $title, [ Rule::color( 'color', 'titleColor' ), Rule::within( 'titleFont', $font_box ) ] ),
			Rule::group( $link . ':hover {tag}.kt-blocks-info-box-title', [ Rule::color( 'color', 'titleHoverColor' ) ] ),
			Rule::group(
				'{base} {tag}.kt-blocks-info-box-title',
				[ Rule::length( 'min-height', Source::indexed( 'titleMinHeight' ), $kept_unit( 'titleMinHeightUnit' ), true ) ],
			),
		];
	}

	/**
	 * Groups that lay the media out beside the text on tablet and mobile.
	 *
	 * @since TBD
	 *
	 * @return array<Group>
	 */
	private static function media_alignment_groups(): array {
		$link          = self::LINK;
		$media_in_link = self::MEDIA_IN_LINK;
		$tablet_align  = Source::per_device( null, 'mediaAlignTablet', null );
		$mobile_align  = Source::per_device( null, null, 'mediaAlignMobile' );

		return [
			Rule::group(
				$link,
				[
					Rule::variants(
						$tablet_align,
						[
							'top'  => [ 'display' => 'block' ],
							'left' => [
								'display'         => 'flex',
								'align-items'     => 'center',
								'justify-content' => 'flex-start',
							],
						],
						[
							'display'         => 'flex',
							'align-items'     => 'center',
							'justify-content' => 'flex-end',
						],
					),
					Rule::variants(
						$mobile_align,
						[
							'top'  => [ 'display' => 'block' ],
							'left' => [
								'display'         => 'flex',
								'justify-content' => 'flex-start',
								'flex-direction'  => 'row',
							],
						],
						[
							'display'         => 'flex',
							'justify-content' => 'flex-end',
							'flex-direction'  => 'row-reverse',
						],
					),
				],
			),
			Rule::group(
				$media_in_link,
				[
					Rule::variants(
						$tablet_align,
						[
							'top' => [
								'display'   => 'inline-block',
								'max-width' => '100%',
							],
						],
						[ 'display' => 'block' ],
					),
					Rule::variants(
						$mobile_align,
						[],
						[
							'display'   => 'inline-block',
							'max-width' => '100%',
						] 
					),
				],
			),
		];
	}

	/**
	 * Groups for the text: color, font, spacing, hover color and minimum height.
	 *
	 * @since TBD
	 *
	 * @return array<Group>
	 */
	private static function text_groups(): array {
		$link              = self::LINK;
		$text              = '{base} .kt-blocks-info-box-text';
		$kept_unit         = self::kept_unit();
		$text_content_text = '{base} .kt-infobox-textcontent .kt-blocks-info-box-text';
		$text_box          = self::spacing_rules();

		return [
			Rule::group( $text_content_text, [ Rule::color( 'color', 'textColor' ) ] ),
			Rule::group(
				'.wp-block-kadence-infobox' . $text,
				[ Rule::within( 'textFont', Rule::font() ), Rule::within( 'textSpacing', $text_box ) ],
			),
			Rule::group( $link . ':hover .kt-blocks-info-box-text', [ Rule::color( 'color', 'textHoverColor' ) ] ),
			Rule::group(
				$text,
				[ Rule::length( 'min-height', Source::indexed( 'textMinHeight' ), $kept_unit( 'textMinHeightUnit' ), true ) ],
			),
		];
	}

	/**
	 * Groups for the learn more link: colors, font, border, spacing and the hover and focus state.
	 *
	 * @since TBD
	 *
	 * @return array<Group>
	 */
	private static function learn_more_groups(): array {
		$learn_more             = '{base} .kt-blocks-info-box-learnmore';
		$border_width_shorthand = static function ( Scope $scope, Writer $writer ): void {
			$width = $scope->get( 'borderWidth' );

			if ( is_array( $width ) ) {
				$writer->property( 0, 'border-width', $width[0] . 'px ' . $width[1] . 'px ' . $width[2] . 'px ' . $width[3] . 'px' );
			}
		};

		return [
			Rule::group(
				$learn_more,
				[
					Rule::within(
						'learnMoreStyles',
						array_merge(
							[
								Rule::color( 'color', 'color' ),
								Rule::color( 'background', 'background' ),
								Rule::color( 'border-color', 'border' ),
								Rule::length( 'border-radius', 'borderRadius' ),
							],
							Rule::font(),
							[
								Rule::custom( $border_width_shorthand ),
								Rule::sides( 'padding-%s', 'padding', 'paddingUnit' ),
								Rule::sides( 'margin-%s', 'margin', 'marginUnit' ),
							],
						),
					),
				],
			),
			Rule::group(
				[
					'{base} .kt-blocks-info-box-link-wrap:hover .kt-blocks-info-box-learnmore',
					'{base} .kt-blocks-info-box-link-wrap .kt-blocks-info-box-learnmore:focus',
				],
				[
					Rule::within(
						'learnMoreStyles',
						[
							Rule::color( 'color', 'colorHover' ),
							Rule::color( 'background', 'backgroundHover' ),
							Rule::color( 'border-color', 'borderHover' ),
						],
					),
				],
			),
		];
	}

	/**
	 * Matches blocks whose media sits above the text.
	 *
	 * @since TBD
	 */
	private static function media_on_top(): Condition {
		return Condition::any( [ Condition::missing( 'mediaAlign' ), Condition::is( 'mediaAlign', 'top' ) ] );
	}

	/**
	 * Matches a full height block whose learn more link must sit at the bottom.
	 *
	 * @since TBD
	 */
	private static function tall_learn(): Condition {
		return Condition::all( [ Condition::filled( 'fullHeight' ), Condition::filled( 'displayLearnMore' ), self::media_on_top() ] );
	}

	/**
	 * Matches blocks saved with the old container border attributes.
	 *
	 * @since TBD
	 */
	private static function old_border(): Condition {
		return Condition::any(
			[
				Condition::filled( 'containerBorder' ),
				Condition::numeric( 'containerBorderWidth', 0 ),
				Condition::numeric( 'containerBorderWidth', 1 ),
				Condition::numeric( 'containerBorderWidth', 2 ),
				Condition::numeric( 'containerBorderWidth', 3 ),
				Condition::numeric( 'containerBorderRadius' ),
			],
		);
	}

	/**
	 * Matches blocks whose media uses a draw-border hover animation.
	 *
	 * @since TBD
	 */
	private static function draws_border(): Condition {
		return Condition::any(
			[
				Condition::all(
					[
						Condition::any( [ Condition::missing( 'mediaType' ), Condition::is( 'mediaType', 'icon' ) ] ),
						Condition::within( 'mediaIcon', Condition::is( 'hoverAnimation', 'drawborder' ) ),
					],
				),
				Condition::all(
					[
						Condition::is( 'mediaType', 'number' ),
						Condition::within( 'mediaNumber', Condition::is( 'hoverAnimation', 'drawborder' ) ),
					],
				),
				Condition::all(
					[
						Condition::is( 'mediaType', 'image' ),
						Condition::within(
							'mediaImage',
							Condition::any(
								[
									Condition::is( 'hoverAnimation', 'drawborder' ),
									Condition::is( 'hoverAnimation', 'grayscale-border-draw' ),
								],
							),
						),
					],
				),
			],
		);
	}

	/**
	 * The unit of a value whose empty unit is kept as it is saved.
	 *
	 * @since TBD
	 */
	private static function kept_unit(): Closure {
		return static function ( string $key ): Unit {
			return Unit::attribute( $key, 'px', true );
		};
	}

	/**
	 * Padding and margin rules.
	 *
	 * @since TBD
	 *
	 * @return array<Css_Rule>
	 */
	private static function spacing_rules(): array {
		return [ Rule::sides( 'padding-%s', 'padding' ), Rule::sides( 'margin-%s', 'margin' ) ];
	}

	/**
	 * Horizontal alignment on tablet and mobile.
	 *
	 * @since TBD
	 */
	private static function h_align_devices(): Source {
		return Source::per_device( null, 'hAlignTablet', 'hAlignMobile' );
	}

	/**
	 * The max width per device.
	 *
	 * @since TBD
	 */
	private static function max_width(): Source {
		return Source::per_device( 'maxWidth', 'tabletMaxWidth', 'mobileMaxWidth' );
	}

	/**
	 * The max width unit per device.
	 *
	 * @since TBD
	 */
	private static function max_width_unit(): Unit {
		return Unit::per_device( 'maxWidthUnit', 'maxWidthTabletUnit', 'maxWidthMobileUnit' );
	}
}

Kadence_Blocks_Infobox_Block::get_instance();
