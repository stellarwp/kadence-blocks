<?php

declare( strict_types=1 );

// cspell:ignore msgbox

namespace Tests\wpunit\Classes;

use Generator;
use KadenceWP\KadenceBlocks\Utils\Cast;
use KB_Ajax_Form;
use Tests\wpunit\KadenceBlocksTestCase;

/**
 * Tests the redirect the legacy form submit handler sends back after a submit.
 */
class FormAjaxRedirectTest extends KadenceBlocksTestCase {

	/**
	 * What the handler sent back, or null when it sent nothing.
	 *
	 * @var array|null
	 */
	private $response;

	/**
	 * Resets the submitted form and the captured response.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->response = null;
	}

	/**
	 * Clears the submitted form.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		unset( $_POST['_kb_form_id'], $_POST['_kb_form_post_id'] );

		parent::tearDown();
	}

	/**
	 * A web page address or a relative address is sent back as it was saved.
	 *
	 * @dataProvider allowedRedirectProvider
	 *
	 * @param string $redirect The saved redirect.
	 *
	 * @return void
	 */
	public function testAllowedRedirectIsSentBack( string $redirect ): void {
		$this->submit_form( $redirect );

		$this->assertSame( $redirect, $this->response['redirect'] );
	}

	/**
	 * An address that is not a web page or a relative address is not sent back, and the visitor sees the success message.
	 *
	 * @dataProvider refusedRedirectProvider
	 *
	 * @param string $redirect The saved redirect.
	 *
	 * @return void
	 */
	public function testRefusedRedirectIsNotSentBack( string $redirect ): void {
		$this->submit_form( $redirect );

		$this->assertFalse( $this->response['redirect'] );
		$this->assertStringContainsString( 'kadence-blocks-form-success', $this->response['html'] );
	}

	/**
	 * A redirect that a filter sets is checked too.
	 *
	 * @return void
	 */
	public function testRefusedRedirectFromFilterIsNotSentBack(): void {
		add_filter(
			'kadence_blocks_form_redirect',
			static function () {
				return 'javascript:alert(1)';
			}
		);

		$this->submit_form( 'https://example.test/thanks/' );

		$this->assertFalse( $this->response['redirect'] );
	}

	/**
	 * A redirect that a filter changes to another web page is still sent back.
	 *
	 * @return void
	 */
	public function testAllowedRedirectFromFilterIsSentBack(): void {
		add_filter(
			'kadence_blocks_form_redirect',
			static function () {
				return 'https://example.test/other/';
			}
		);

		$this->submit_form( 'https://example.test/thanks/' );

		$this->assertSame( 'https://example.test/other/', $this->response['redirect'] );
	}

	/**
	 * Addresses a redirect may use.
	 *
	 * @return Generator
	 */
	public function allowedRedirectProvider(): Generator {
		yield 'https' => [ 'redirect' => 'https://example.test/thanks/' ];
		yield 'another site' => [ 'redirect' => 'http://other.example.test/page?x=1#y' ];
		yield 'path from the site root' => [ 'redirect' => '/thank-you/' ];
	}

	/**
	 * Addresses a redirect must not use.
	 *
	 * @return Generator
	 */
	public function refusedRedirectProvider(): Generator {
		yield 'javascript' => [ 'redirect' => 'javascript:alert(1)' ];
		yield 'mixed case javascript' => [ 'redirect' => 'JaVaScRiPt:alert(1)' ];
		yield 'data' => [ 'redirect' => 'data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==' ];
		yield 'vbscript' => [ 'redirect' => 'vbscript:msgbox(1)' ];
	}

	/**
	 * Submits a form that has the redirect action and captures what the handler sends back.
	 *
	 * @param string $redirect The saved redirect.
	 *
	 * @return void
	 */
	private function submit_form( string $redirect ): void {
		$post_id = self::factory()->post->create(
			[
				'post_content' => sprintf(
					'<!-- wp:kadence/form %s /-->',
					wp_json_encode(
						[
							'uniqueID' => 'contact',
							'actions'  => [ 'redirect' ],
							'redirect' => $redirect,
							'fields'   => [
								[
									'label'    => 'Name',
									'type'     => 'text',
									'required' => false,
								],
							],
						]
					)
				),
			]
		);

		$_POST['_kb_form_id']      = 'contact';
		$_POST['_kb_form_post_id'] = Cast::to_string( $post_id );

		$form = $this->getMockBuilder( KB_Ajax_Form::class )
			->onlyMethods( [ 'start_buffer', 'send_json', 'process_bail' ] )
			->getMock();
		$form->method( 'send_json' )->willReturnCallback(
			function ( $data ) {
				$this->response = $data;
			}
		);
		$form->method( 'process_bail' )->willReturnCallback(
			function ( $error, $note ) {
				$this->fail( sprintf( 'The handler stopped before the redirect: %s (%s)', $error, $note ) );
			}
		);

		$form->process_ajax();

		$this->assertIsArray( $this->response, 'The handler sent nothing back.' );
	}
}
