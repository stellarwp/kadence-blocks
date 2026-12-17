<?php

declare( strict_types=1 );

namespace Tests\wpunit\AdvancedForm;

use Codeception\TestCase\WPTestCase;
use KB_Ajax_Advanced_Form;
use ReflectionMethod;
use WP_REST_Request;
use WP_REST_Server;

/**
 * Tests that form messages cannot carry script into the page.
 */
class AdvancedFormMessagesTest extends WPTestCase {

	/**
	 * A message carrying script and a formatting tag the editor allows.
	 *
	 * @since 3.9.5
	 *
	 * @var string
	 */
	private const SCRIPT_MESSAGE = '<img src="x" onerror="alert(1)"><strong>Thanks</strong><script>alert(2)</script>';

	/**
	 * Starts a fresh REST server for each test.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		global $wp_rest_server;
		$wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init', $wp_rest_server );
	}

	/**
	 * Discards the REST server.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		global $wp_rest_server;
		$wp_rest_server = null;

		parent::tearDown();
	}

	/**
	 * An editor without the unfiltered_html capability cannot save script in the form messages.
	 *
	 * @return void
	 */
	public function test_editor_without_unfiltered_html_cannot_save_script_in_messages(): void {
		$editor = self::factory()->user->create_and_get( [ 'role' => 'editor' ] );
		$editor->add_cap( 'unfiltered_html', false );
		wp_set_current_user( $editor->ID );
		$this->assertFalse( current_user_can( 'unfiltered_html' ) );

		$messages = $this->save_messages_through_rest();

		foreach ( [ 'success', 'error', 'preError' ] as $key ) {
			$this->assertStringNotContainsString( 'onerror', $messages[ $key ], $key );
			$this->assertStringNotContainsString( '<script', $messages[ $key ], $key );
			$this->assertStringContainsString( '<strong>Thanks</strong>', $messages[ $key ], $key );
		}
	}

	/**
	 * An administrator's form messages are saved as written.
	 *
	 * @return void
	 */
	public function test_administrator_messages_are_saved_as_written(): void {
		$admin = self::factory()->user->create_and_get( [ 'role' => 'administrator' ] );
		if ( is_multisite() ) {
			grant_super_admin( $admin->ID );
		}
		wp_set_current_user( $admin->ID );
		$this->assertTrue( current_user_can( 'unfiltered_html' ) );

		$messages = $this->save_messages_through_rest();

		$this->assertSame( self::SCRIPT_MESSAGE, $messages['success'] );
	}

	/**
	 * Non-string form messages are dropped when the messages are saved.
	 *
	 * @return void
	 */
	public function test_non_string_messages_are_dropped(): void {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'editor' ] ) );
		$form_id = self::factory()->post->create( [ 'post_type' => 'kadence_form' ] );

		update_post_meta(
			$form_id,
			'_kad_form_messages',
			[
				'success' => 'Thanks',
				'error'   => [ '<script>alert(1)</script>' ],
			]
		);

		$this->assertSame( [ 'success' => 'Thanks' ], get_post_meta( $form_id, '_kad_form_messages', true ) );
	}

	/**
	 * Form messages saved before the fix are filtered when they are sent with a submission response.
	 *
	 * @return void
	 */
	public function test_submission_messages_are_filtered_when_sent(): void {
		$get_messages = new ReflectionMethod( KB_Ajax_Advanced_Form::class, 'get_messages' );
		$get_messages->setAccessible( true );

		// A value saved before this fix, read straight from the form settings.
		$messages = $get_messages->invoke(
			new KB_Ajax_Advanced_Form(),
			[
				'messages' => [
					'success' => self::SCRIPT_MESSAGE,
					'error'   => self::SCRIPT_MESSAGE,
				],
			]
		);

		foreach ( [ 'success', 'error' ] as $key ) {
			$this->assertStringNotContainsString( 'onerror', $messages[ $key ], $key );
			$this->assertStringNotContainsString( '<script', $messages[ $key ], $key );
			$this->assertStringContainsString( '<strong>Thanks</strong>', $messages[ $key ], $key );
		}
	}

	/**
	 * Creates a form through the REST API, the way the block editor saves it, and returns the stored messages.
	 *
	 * @return array<string, string>
	 */
	private function save_messages_through_rest(): array {
		$request = new WP_REST_Request( 'POST', '/wp/v2/kadence_form' );
		$request->set_header( 'content-type', 'application/json' );
		$request->set_body(
			(string) wp_json_encode(
				[
					'title'  => 'Contact',
					'status' => 'publish',
					'meta'   => [
						'_kad_form_messages' => [
							'success'        => self::SCRIPT_MESSAGE,
							'error'          => self::SCRIPT_MESSAGE,
							'required'       => '',
							'invalid'        => '',
							'recaptchaerror' => '',
							'preError'       => self::SCRIPT_MESSAGE,
						],
					],
				]
			)
		);

		$response = rest_do_request( $request );
		$this->assertSame( 201, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );

		$messages = get_post_meta( $response->get_data()['id'], '_kad_form_messages', true );
		$this->assertIsArray( $messages );

		return $messages;
	}
}
