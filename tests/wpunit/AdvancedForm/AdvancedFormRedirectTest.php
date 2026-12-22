<?php

declare( strict_types=1 );

// cspell:ignore msgbox

namespace Tests\wpunit\AdvancedForm;

use Codeception\TestCase\WPTestCase;
use Generator;
use KB_Ajax_Advanced_Form;
use ReflectionProperty;

/**
 * Tests the redirect the Advanced Form submit handler sends back after a submit.
 */
class AdvancedFormRedirectTest extends WPTestCase {

	/**
	 * Clears the redirect the handler kept from an earlier submit.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->set_saved_redirect( false );
	}

	/**
	 * Clears the redirect this test left behind.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		$this->set_saved_redirect( false );

		parent::tearDown();
	}

	/**
	 * A web page address or a relative address is kept as it was saved.
	 *
	 * @dataProvider allowedRedirectProvider
	 *
	 * @param string $redirect The saved redirect.
	 *
	 * @return void
	 */
	public function testAllowedRedirectIsKept( string $redirect ): void {
		$this->run_redirect_action( $redirect );

		$this->assertSame( $redirect, $this->get_saved_redirect() );
	}

	/**
	 * An address that is not a web page or a relative address is dropped.
	 *
	 * @dataProvider refusedRedirectProvider
	 *
	 * @param string $redirect The saved redirect.
	 *
	 * @return void
	 */
	public function testRefusedRedirectIsDropped( string $redirect ): void {
		$this->run_redirect_action( $redirect );

		$this->assertEmpty( $this->get_saved_redirect() );
	}

	/**
	 * A redirect that a filter sets is checked too.
	 *
	 * @return void
	 */
	public function testRefusedRedirectFromFilterIsDropped(): void {
		add_filter(
			'kadence_blocks_advanced_form_redirect',
			static function () {
				return 'javascript:alert(1)';
			}
		);

		$this->run_redirect_action( 'https://example.test/thanks/' );

		$this->assertEmpty( $this->get_saved_redirect() );
	}

	/**
	 * A redirect that a filter changes to another web page is still kept.
	 *
	 * @return void
	 */
	public function testAllowedRedirectFromFilterIsKept(): void {
		add_filter(
			'kadence_blocks_advanced_form_redirect',
			static function () {
				return 'https://example.test/other/';
			}
		);

		$this->run_redirect_action( 'https://example.test/thanks/' );

		$this->assertSame( 'https://example.test/other/', $this->get_saved_redirect() );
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
	 * Runs the handler's submit actions for a form that only has the redirect action.
	 *
	 * @param string $redirect The saved redirect.
	 *
	 * @return void
	 */
	private function run_redirect_action( string $redirect ): void {
		$post_id = self::factory()->post->create();

		( new KB_Ajax_Advanced_Form() )->after_submit_actions(
			[
				'attributes' => [
					'actions'  => [ 'redirect' ],
					'redirect' => $redirect,
				],
			],
			[],
			$post_id
		);
	}

	/**
	 * Reads the redirect the handler kept for the response.
	 *
	 * @return mixed
	 */
	private function get_saved_redirect() {
		return $this->get_redirect_property()->getValue();
	}

	/**
	 * Sets the redirect the handler keeps for the response.
	 *
	 * @param mixed $redirect The redirect.
	 *
	 * @return void
	 */
	private function set_saved_redirect( $redirect ): void {
		$this->get_redirect_property()->setValue( null, $redirect );
	}

	/**
	 * Gets the handler's private redirect property.
	 *
	 * @return ReflectionProperty
	 */
	private function get_redirect_property(): ReflectionProperty {
		$property = new ReflectionProperty( KB_Ajax_Advanced_Form::class, 'redirect' );
		// PHP 7.4 and 8.0 refuse to read a private property without this.
		$property->setAccessible( true );

		return $property;
	}
}
