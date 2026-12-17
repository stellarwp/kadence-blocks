<?php

declare( strict_types=1 );

namespace Tests\wpunit\Blocks;

use Generator;
use Kadence_Blocks_Accept_Block;
use Kadence_Blocks_Checkbox_Block;
use Kadence_Blocks_Date_Input_Block;
use Kadence_Blocks_Email_Input_Block;
use Kadence_Blocks_File_Block;
use Kadence_Blocks_Number_Input_Block;
use Kadence_Blocks_Radio_Block;
use Kadence_Blocks_Select_Block;
use Kadence_Blocks_Telephone_Input_Block;
use Kadence_Blocks_Text_Input_Block;
use Kadence_Blocks_Textarea_Input_Block;
use Kadence_Blocks_Time_Input_Block;
use Tests\wpunit\KadenceBlocksTestCase;
use WP_Block;
use WP_Block_Supports;

/**
 * Text output of the Advanced Form field blocks.
 */
class AdvancedFormFieldOutputTest extends KadenceBlocksTestCase {

	/**
	 * Formatted text the editor allows.
	 *
	 * @since 3.9.5
	 *
	 * @var string
	 */
	private const FORMATTED = '<strong>Agree</strong> to the <a href="https://example.com/terms">terms</a>';

	/**
	 * Markup the field text must not keep.
	 *
	 * @since 3.9.5
	 *
	 * @var string
	 */
	private const DISALLOWED = '<script>window.kbTest=1</script><img src="x" onerror="window.kbTest=1">';

	/**
	 * The label keeps its formatting and drops disallowed markup.
	 *
	 * @dataProvider fieldProvider
	 *
	 * @param string $field_class The field block class.
	 *
	 * @return void
	 */
	public function testLabelKeepsFormattingOnly( string $field_class ): void {
		$html = $this->build_field( $field_class, [ 'label' => self::FORMATTED . self::DISALLOWED ] );

		$this->assertOnlyFormattingKept( $html );
	}

	/**
	 * A hidden label on a field group keeps its formatting only in the screen reader legend.
	 *
	 * @dataProvider fieldsetProvider
	 *
	 * @param string $field_class The field block class.
	 *
	 * @return void
	 */
	public function testHiddenLegendKeepsFormattingOnly( string $field_class ): void {
		$html = $this->build_field(
			$field_class,
			[
				'label'     => self::FORMATTED . self::DISALLOWED,
				'showLabel' => false,
			]
		);

		$this->assertStringContainsString( '<legend class="screen-reader-text">' . self::FORMATTED, $html );
		$this->assertOnlyFormattingKept( $html );
	}

	/**
	 * The aria description is output as plain text.
	 *
	 * @dataProvider fieldProvider
	 *
	 * @param string $field_class The field block class.
	 *
	 * @return void
	 */
	public function testAriaDescriptionIsPlainText( string $field_class ): void {
		$html = $this->build_field( $field_class, [ 'ariaDescription' => self::DISALLOWED ] );

		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringContainsString( esc_html( self::DISALLOWED ), $html );
	}

	/**
	 * The Accept and radio descriptions and the choice options keep their formatting only.
	 *
	 * @dataProvider descriptionFieldProvider
	 *
	 * @param string                                                                           $field_class The field block class.
	 * @param array{description?: string, options?: list<array{label: string, value: string}>} $attributes  The block attributes.
	 *
	 * @return void
	 */
	public function testDescriptionAndOptionsKeepFormattingOnly( string $field_class, array $attributes ): void {
		$html = $this->build_field( $field_class, $attributes );

		$this->assertOnlyFormattingKept( $html );
	}

	/**
	 * The select placeholder is output as plain text.
	 *
	 * @return void
	 */
	public function testSelectPlaceholderIsPlainText(): void {
		$html = $this->build_field( Kadence_Blocks_Select_Block::class, [ 'placeholder' => self::DISALLOWED ] );

		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringContainsString( esc_html( self::DISALLOWED ), $html );
	}

	/**
	 * Fields that output a label.
	 *
	 * @return Generator
	 */
	public function fieldProvider(): Generator {
		yield 'text' => [ 'field_class' => Kadence_Blocks_Text_Input_Block::class ];
		yield 'textarea' => [ 'field_class' => Kadence_Blocks_Textarea_Input_Block::class ];
		yield 'email' => [ 'field_class' => Kadence_Blocks_Email_Input_Block::class ];
		yield 'telephone' => [ 'field_class' => Kadence_Blocks_Telephone_Input_Block::class ];
		yield 'number' => [ 'field_class' => Kadence_Blocks_Number_Input_Block::class ];
		yield 'date' => [ 'field_class' => Kadence_Blocks_Date_Input_Block::class ];
		yield 'time' => [ 'field_class' => Kadence_Blocks_Time_Input_Block::class ];
		yield 'file' => [ 'field_class' => Kadence_Blocks_File_Block::class ];
		yield 'select' => [ 'field_class' => Kadence_Blocks_Select_Block::class ];
		yield 'radio' => [ 'field_class' => Kadence_Blocks_Radio_Block::class ];
		yield 'checkbox' => [ 'field_class' => Kadence_Blocks_Checkbox_Block::class ];
		yield 'accept' => [ 'field_class' => Kadence_Blocks_Accept_Block::class ];
	}

	/**
	 * Field groups that output a legend.
	 *
	 * @return Generator
	 */
	public function fieldsetProvider(): Generator {
		yield 'radio' => [ 'field_class' => Kadence_Blocks_Radio_Block::class ];
		yield 'checkbox' => [ 'field_class' => Kadence_Blocks_Checkbox_Block::class ];
		yield 'accept' => [ 'field_class' => Kadence_Blocks_Accept_Block::class ];
	}

	/**
	 * Fields with a description or choice options.
	 *
	 * @return Generator
	 */
	public function descriptionFieldProvider(): Generator {
		$options = [
			[
				'label' => self::FORMATTED . self::DISALLOWED,
				'value' => 'one',
			],
		];

		yield 'accept description' => [
			'field_class' => Kadence_Blocks_Accept_Block::class,
			'attributes'  => [ 'description' => self::FORMATTED . self::DISALLOWED ],
		];
		yield 'radio description' => [
			'field_class' => Kadence_Blocks_Radio_Block::class,
			'attributes'  => [
				'description' => self::FORMATTED . self::DISALLOWED,
				'options'     => [
					[
						'label' => 'One',
						'value' => 'one',
					],
				],
			],
		];
		yield 'select options' => [
			'field_class' => Kadence_Blocks_Select_Block::class,
			'attributes'  => [ 'options' => $options ],
		];
		yield 'radio options' => [
			'field_class' => Kadence_Blocks_Radio_Block::class,
			'attributes'  => [ 'options' => $options ],
		];
		yield 'checkbox options' => [
			'field_class' => Kadence_Blocks_Checkbox_Block::class,
			'attributes'  => [ 'options' => $options ],
		];
	}

	/**
	 * Assert the formatted text is kept and the disallowed markup is not.
	 *
	 * @param string $html The field HTML.
	 *
	 * @return void
	 */
	private function assertOnlyFormattingKept( string $html ): void {
		$this->assertStringContainsString( self::FORMATTED, $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( 'onerror="', $html );
	}

	/**
	 * Render a field block with the given attributes.
	 *
	 * @param string                                                                                                                                                             $field_class The field block class.
	 * @param array{label?: string, showLabel?: bool, ariaDescription?: string, description?: string, placeholder?: string, options?: list<array{label: string, value: string}>} $attributes  The block attributes.
	 *
	 * @return string The field HTML.
	 */
	private function build_field( string $field_class, array $attributes ): string {
		$attributes = array_merge(
			[
				'uniqueID'    => '1_field',
				'formID'      => '1',
				'label'       => 'Field',
				'description' => '',
				'options'     => [],
			],
			$attributes
		);

		/*
		 * get_block_wrapper_attributes() reads the block core is currently rendering; outside a real render
		 * nothing sets it, so the test stands in for the block parser here.
		 */
		WP_Block_Supports::$block_to_render = [
			'blockName' => 'kadence/advanced-form-field',
			'attrs'     => $attributes,
		];

		try {
			return $field_class::get_instance()->build_html( $attributes, $attributes['uniqueID'], '', new WP_Block( [ 'blockName' => 'kadence/advanced-form-field' ] ) );
		} finally {
			WP_Block_Supports::$block_to_render = null;
		}
	}
}
