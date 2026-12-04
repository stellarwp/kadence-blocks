<?php

namespace Tests\wpunit;

use Kadence_Blocks_Accordion_Block;
use Kadence_Blocks_Frontend;

final class KadenceBlocksFaqSchemaTest extends KadenceBlocksTestCase {

	protected function setUp(): void {
		parent::setUp();
		Kadence_Blocks_Frontend::$faq_schema = '<script type="application/ld+json" class="kadence-faq-schema-graph kadence-faq-schema-graph--kb-faq-schema">{"@context":"https://schema.org","@type":"FAQPage","mainEntity":[]}</script>';
	}

	protected function tearDown(): void {
		Kadence_Blocks_Frontend::$faq_schema = null;
		parent::tearDown();
	}

	/**
	 * Encodes multiline answers from multiple FAQ blocks as strict JSON and preserves their exact HTML.
	 *
	 * @return void
	 */
	public function testMultipleFaqBlocksWithMultilineAnswersProduceValidJson(): void {
		$frontend = Kadence_Blocks_Frontend::get_instance();
		$frontend->render_accordion_scheme_head(
			[
				'innerBlocks' => [
					[
						'blockName'   => 'kadence/pane',
						'innerHTML'   => '<span class="kt-blocks-accordion-title">Question &amp; "quotes"</span>',
						'innerBlocks' => [
							[
								'blockName'   => 'core/paragraph',
								'attrs'       => [],
								'innerBlocks' => [],
								'innerHTML'   => "<p>It's a \"quoted\" answer with a \\ backslash and café ☕.</p>",
								'innerContent' => [ "<p>It's a \"quoted\" answer with a \\ backslash and café ☕.</p>" ],
							],
							[
								'blockName'   => 'core/html',
								'attrs'       => [],
								'innerBlocks' => [],
								'innerHTML'   => "<ul>\n<li>First item</li>\n\n<li>Second item</li></ul>",
								'innerContent' => [ "<ul>\n<li>First item</li>\n\n<li>Second item</li></ul>" ],
							],
						],
					],
				]
			]
		);

		$frontend->render_accordion_scheme_head(
			[
				'innerBlocks' => [
					[
						'blockName'   => 'kadence/pane',
						'innerHTML'   => '<span class="kt-blocks-accordion-title">Second question</span>',
						'innerBlocks' => [
							[
								'blockName'   => 'core/html',
								'attrs'       => [],
								'innerBlocks' => [],
								'innerHTML'   => '<p>Another answer.</p>',
								'innerContent' => [ '<p>Another answer.</p>' ],
							],
						],
					],
				]
			]
		);

		$this->assertSame( 1, preg_match( '/<script\b[^>]*>(.*?)<\/script>/s', Kadence_Blocks_Frontend::$faq_schema, $match ) );
		$schema = json_decode( $match[1], true );

		$this->assertSame( JSON_ERROR_NONE, json_last_error() );
		$this->assertIsArray( $schema );
		$this->assertStringContainsString( 'class="kadence-faq-schema-graph', Kadence_Blocks_Frontend::$faq_schema );
		$this->assertSame( 2, count( $schema['mainEntity'] ) );
		$this->assertSame( 'Question &amp; "quotes"', $schema['mainEntity'][0]['name'] );
		$this->assertSame(
			"<p>It's a \"quoted\" answer with a \\ backslash and café ☕.</p><ul>\n<li>First item</li>\n\n<li>Second item</li></ul>",
			$schema['mainEntity'][0]['acceptedAnswer']['text']
		);
		$this->assertSame( '<p>Another answer.</p>', $schema['mainEntity'][1]['acceptedAnswer']['text'] );
		$this->assertSame( 1, substr_count( Kadence_Blocks_Frontend::$faq_schema, 'class="kadence-faq-schema-graph' ) );
		$this->assertSame( 1, substr_count( Kadence_Blocks_Frontend::$faq_schema, '</script>' ) );
		$this->assertStringContainsString( '\\u003Cul\\u003E', Kadence_Blocks_Frontend::$faq_schema );
	}

	/**
	 * Encodes the initial FAQ schema as strict JSON when an accordion enables FAQ schema.
	 *
	 * @return void
	 */
	public function testInitialFaqSchemaIsValidJson(): void {
		Kadence_Blocks_Frontend::$faq_schema = null;

		$block = new Kadence_Blocks_Accordion_Block();
		$block->output_head_data(
			[
				'attrs' => [
					'faqSchema' => true,
					'uniqueID'  => 'test',
				],
			]
		);

		$this->assertSame( 1, preg_match( '/<script\\b[^>]*>(.*?)<\\/script>/s', Kadence_Blocks_Frontend::$faq_schema, $match ) );
		$schema = json_decode( $match[1], true );

		$this->assertSame( JSON_ERROR_NONE, json_last_error() );
		$this->assertSame( 'https://schema.org', $schema['@context'] );
		$this->assertSame( 'FAQPage', $schema['@type'] );
		$this->assertSame( [], $schema['mainEntity'] );
		$this->assertStringContainsString( 'class="kadence-faq-schema-graph kadence-faq-schema-graph--kb-faqtest"', Kadence_Blocks_Frontend::$faq_schema );
	}
}
