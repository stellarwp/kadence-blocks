<?php declare( strict_types=1 );
// cspell:ignore apikey .

namespace Tests\wpunit\Resources\Secrets;

use Generator;
use Tests\Support\Classes\TestCase;
use WP_REST_Request;

final class MailerLiteLookupKeyTest extends TestCase {

	/**
	 * The key the MailerLite request was sent with, or null when no request was made.
	 *
	 * @since 3.9.3
	 *
	 * @var string|null
	 */
	private ?string $sent_key = null;

	/**
	 * Intercepts outbound HTTP so the key MailerLite would receive can be inspected, and signs in an administrator.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->sent_key = null;

		add_filter(
			'pre_http_request',
			function ( $preempt, array $args ) {
				$this->sent_key = $args['headers']['X-MailerLite-ApiKey'] ?? null;

				return [
					'headers'  => [],
					'body'     => '[]',
					'response' => [
						'code'    => 200,
						'message' => 'OK',
					],
				];
			},
			10,
			2
		);

		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
	}

	/**
	 * A lookup that sends the masked value uses the stored key.
	 *
	 * @return void
	 */
	public function testMaskedKeyUsesTheStoredKey(): void {
		update_option( 'kadence_blocks_mailerlite_api', 'stored-key-1234' );

		$this->lookup( '••••••••1234' );

		$this->assertSame( 'stored-key-1234', $this->sent_key );
	}

	/**
	 * A lookup that sends no key uses the stored key.
	 *
	 * @return void
	 */
	public function testMissingKeyUsesTheStoredKey(): void {
		update_option( 'kadence_blocks_mailerlite_api', 'stored-key-1234' );

		$this->lookup( null );

		$this->assertSame( 'stored-key-1234', $this->sent_key );
	}

	/**
	 * A lookup that sends a new key uses it and not the stored one, so a key can be tried before saving.
	 *
	 * @return void
	 */
	public function testEnteredKeyWinsOverTheStoredKey(): void {
		update_option( 'kadence_blocks_mailerlite_api', 'stored-key-1234' );

		$this->lookup( 'entered-key-9999' );

		$this->assertSame( 'entered-key-9999', $this->sent_key );
	}

	/**
	 * With no key sent and none stored the lookup fails without contacting MailerLite.
	 *
	 * @return void
	 */
	public function testNoKeyAnywhereFailsWithoutARequest(): void {
		delete_option( 'kadence_blocks_mailerlite_api' );

		$data = $this->lookup( '••••••••1234' );

		$this->assertSame( 'Error', $data );
		$this->assertNull( $this->sent_key );
	}

	/**
	 * The stored key is refused for any endpoint other than the editor lookups, and nothing is sent.
	 *
	 * @return void
	 */
	public function testStoredKeyIsRefusedForOtherEndpoints(): void {
		update_option( 'kadence_blocks_mailerlite_api', 'stored-key-1234' );

		$data = $this->lookup( null, 'subscribers' );

		$this->assertIsArray( $data );
		$this->assertSame( 'rest_kb_mailerlite_endpoint_forbidden', $data['code'] );
		$this->assertNull( $this->sent_key );
	}

	/**
	 * A key the editor typed in can still reach other endpoints, since it is not the stored secret.
	 *
	 * @return void
	 */
	public function testEnteredKeyIsNotLimitedToEditorEndpoints(): void {
		update_option( 'kadence_blocks_mailerlite_api', 'stored-key-1234' );

		$this->lookup( 'entered-key-9999', 'subscribers' );

		$this->assertSame( 'entered-key-9999', $this->sent_key );
	}

	/**
	 * A user without manage_options cannot use the stored key, whether they send none or its mask, and nothing is sent.
	 *
	 * @dataProvider restrictedRoleProvider
	 *
	 * @param string      $role    The role of the signed-in user.
	 * @param string|null $api_key The key to send, or null to send none.
	 *
	 * @return void
	 */
	public function testStoredKeyIsRefusedWithoutManageOptions( string $role, ?string $api_key ): void {
		update_option( 'kadence_blocks_mailerlite_api', 'stored-key-1234' );
		wp_set_current_user( self::factory()->user->create( [ 'role' => $role ] ) );

		$data = $this->lookup( $api_key );

		$this->assertIsArray( $data );
		$this->assertSame( 'rest_kb_mailerlite_key_forbidden', $data['code'] );
		$this->assertNull( $this->sent_key );
	}

	/**
	 * A user without manage_options can still look up with a key they typed in themselves.
	 *
	 * @return void
	 */
	public function testContributorCanUseAKeyTheyEntered(): void {
		update_option( 'kadence_blocks_mailerlite_api', 'stored-key-1234' );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'contributor' ] ) );

		$this->lookup( 'entered-key-9999' );

		$this->assertSame( 'entered-key-9999', $this->sent_key );
	}

	/**
	 * Roles that can reach the route but cannot manage options, with the key they send.
	 *
	 * @return Generator
	 */
	public function restrictedRoleProvider(): Generator {
		yield 'contributor, no key' => [
			'role'    => 'contributor',
			'api_key' => null,
		];
		yield 'editor, no key' => [
			'role'    => 'editor',
			'api_key' => null,
		];
		yield 'contributor, masked key' => [
			'role'    => 'contributor',
			'api_key' => '••••••••1234',
		];
	}

	/**
	 * Dispatches an internal MailerLite lookup request.
	 *
	 * @param string|null $api_key  The key to send, or null to send none.
	 * @param string      $endpoint The MailerLite endpoint to request.
	 *
	 * @return array<mixed>|string The lookup response data.
	 */
	private function lookup( ?string $api_key, string $endpoint = 'groups' ) {
		$request = new WP_REST_Request( 'GET', '/kb-mailerlite/v1/get' );
		$request->set_param( 'endpoint', $endpoint );

		if ( null !== $api_key ) {
			$request->set_param( 'apikey', $api_key );
		}

		return rest_do_request( $request )->get_data();
	}
}
