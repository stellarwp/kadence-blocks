<?php declare( strict_types=1 );
// cspell:ignore activecampaign brevo convertkit getresponse .

namespace Tests\wpunit\Resources\Secrets;

use Generator;
use Tests\Support\Classes\TestCase;
use WP_REST_Request;

final class SecretSettingsTest extends TestCase {

	/**
	 * Registers the Pro-owned options so the REST settings controller knows about them, then signs in an administrator.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		foreach ( [ 'kadence_blocks_send_in_blue_api', 'kadence_blocks_mail_chimp_api', 'kadence_blocks_getresponse_api_key' ] as $option ) {
			register_setting(
				$option,
				$option,
				[
					'type'         => 'string',
					'show_in_rest' => true,
					'default'      => '',
				]
			);
		}

		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
	}

	/**
	 * Every protected option is masked in a REST settings read, never returned in full.
	 *
	 * @dataProvider protectedOptionProvider
	 *
	 * @param string $option The option name.
	 *
	 * @return void
	 */
	public function testReadMasksProtectedOption( string $option ): void {
		update_option( $option, 'sk_live_abcdef123456' );

		$value = $this->get_setting( $option );

		$this->assertNotSame( 'sk_live_abcdef123456', $value );
		$this->assertStringNotContainsString( 'abcdef', $value );
		$this->assertStringEndsWith( '3456', $value );
	}

	/**
	 * A read of a protected option with no stored value returns an empty string.
	 *
	 * @return void
	 */
	public function testReadReturnsEmptyStringWhenNothingIsStored(): void {
		delete_option( 'kadence_blocks_mailerlite_api' );

		$this->assertSame( '', $this->get_setting( 'kadence_blocks_mailerlite_api' ) );
	}

	/**
	 * A stored secret of four characters or fewer reveals none of its characters.
	 *
	 * @return void
	 */
	public function testReadFullyHidesShortValues(): void {
		update_option( 'kadence_blocks_convertkit_api', 'ab12' );

		$value = $this->get_setting( 'kadence_blocks_convertkit_api' );

		$this->assertNotSame( '', $value );
		$this->assertStringNotContainsString( 'ab12', $value );
		$this->assertStringNotContainsString( 'b12', $value );
	}

	/**
	 * Settings that are not secrets are still returned as stored.
	 *
	 * @dataProvider nonSecretOptionProvider
	 *
	 * @param string $option The option name.
	 *
	 * @return void
	 */
	public function testReadLeavesNonSecretOptionsUnchanged( string $option ): void {
		update_option( $option, 'public-value-1234' );

		$this->assertSame( 'public-value-1234', $this->get_setting( $option ) );
	}

	/**
	 * PHP callers still get the real key from get_option(), so form submissions and CAPTCHA checks keep working.
	 *
	 * @return void
	 */
	public function testGetOptionStillReturnsTheRealKey(): void {
		update_option( 'kadence_blocks_recaptcha_secret_key', 'real-secret-9876' );

		$this->get_setting( 'kadence_blocks_recaptcha_secret_key' );

		$this->assertSame( 'real-secret-9876', get_option( 'kadence_blocks_recaptcha_secret_key' ) );
	}

	/**
	 * Posting a new value replaces the stored key and the response contains only the masked value.
	 *
	 * @return void
	 */
	public function testWriteReplacesTheKey(): void {
		update_option( 'kadence_blocks_mail_chimp_api', 'old-key-0000' );

		$response = $this->post_setting( 'kadence_blocks_mail_chimp_api', 'new-key-1111' );

		$this->assertSame( 'new-key-1111', get_option( 'kadence_blocks_mail_chimp_api' ) );
		$this->assertNotSame( 'new-key-1111', $response );
		$this->assertStringEndsWith( '1111', $response );
	}

	/**
	 * Posting back the masked value from an earlier read leaves the stored key unchanged.
	 *
	 * @return void
	 */
	public function testWriteIgnoresTheMaskedValue(): void {
		update_option( 'kadence_blocks_send_in_blue_api', 'brevo-key-5555' );

		$masked = $this->get_setting( 'kadence_blocks_send_in_blue_api' );
		$this->post_setting( 'kadence_blocks_send_in_blue_api', $masked );

		$this->assertSame( 'brevo-key-5555', get_option( 'kadence_blocks_send_in_blue_api' ) );
	}

	/**
	 * Posting back a mask that was edited, so it no longer has the exact mask shape, stores it as a new key.
	 *
	 * @dataProvider editedMaskProvider
	 *
	 * @param string $edited The value posted back.
	 *
	 * @return void
	 */
	public function testWriteStoresAnEditedMaskAsANewKey( string $edited ): void {
		update_option( 'kadence_blocks_send_in_blue_api', 'brevo-key-5555' );

		$this->post_setting( 'kadence_blocks_send_in_blue_api', $edited );

		$this->assertSame( $edited, get_option( 'kadence_blocks_send_in_blue_api' ) );
	}

	/**
	 * Posting an empty value removes the key and later reads return an empty string.
	 *
	 * @return void
	 */
	public function testWriteWithEmptyValueRemovesTheKey(): void {
		update_option( 'kadence_blocks_hcaptcha_secret_key', 'hc-secret-7777' );

		$response = $this->post_setting( 'kadence_blocks_hcaptcha_secret_key', '' );

		$this->assertSame( '', get_option( 'kadence_blocks_hcaptcha_secret_key' ) );
		$this->assertSame( '', $response );
	}

	/**
	 * Every protected option name the masking covers.
	 *
	 * @return Generator
	 */
	public function protectedOptionProvider(): Generator {
		foreach (
			[
				'kadence_blocks_recaptcha_secret_key',
				'kadence_blocks_turnstile_secret_key',
				'kadence_blocks_hcaptcha_secret_key',
				'kadence_blocks_mailerlite_api',
				'kadence_blocks_convertkit_api',
				'kadence_blocks_activecampaign_api_key',
				'kadence_blocks_send_in_blue_api',
				'kadence_blocks_mail_chimp_api',
				'kadence_blocks_getresponse_api_key',
			] as $option
		) {
			yield $option => [ 'option' => $option ];
		}
	}

	/**
	 * Values that start with the mask character but are not the exact mask shape.
	 *
	 * @return Generator
	 */
	public function editedMaskProvider(): Generator {
		yield 'last character trimmed' => [ 'edited' => '••••••••555' ];
		yield 'mask character removed' => [ 'edited' => '•••••••5555' ];
		yield 'extra character appended' => [ 'edited' => '••••••••55555' ];
		yield 'mask character only prefix' => [ 'edited' => '•new-key' ];
	}

	/**
	 * Registered options that hold public or non-secret values.
	 *
	 * @return Generator
	 */
	public function nonSecretOptionProvider(): Generator {
		yield 'recaptcha site key' => [ 'option' => 'kadence_blocks_recaptcha_site_key' ];
		yield 'turnstile site key' => [ 'option' => 'kadence_blocks_turnstile_site_key' ];
		yield 'hcaptcha site key' => [ 'option' => 'kadence_blocks_hcaptcha_site_key' ];
		yield 'activecampaign base' => [ 'option' => 'kadence_blocks_activecampaign_api_base' ];
	}

	/**
	 * Reads one setting through an internal GET to the REST settings endpoint as the current user.
	 *
	 * @param string $option The option name.
	 *
	 * @return string The value the response carries for the option.
	 */
	private function get_setting( string $option ): string {
		$data = rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/settings' ) )->get_data();

		return $data[ $option ];
	}

	/**
	 * Writes one setting through an internal POST to the REST settings endpoint as the current user.
	 *
	 * @param string $option The option name.
	 * @param string $value  The value to post.
	 *
	 * @return string The value the response carries for the option.
	 */
	private function post_setting( string $option, string $value ): string {
		$request = new WP_REST_Request( 'POST', '/wp/v2/settings' );
		$request->set_body_params( [ $option => $value ] );

		$data = rest_do_request( $request )->get_data();

		return $data[ $option ];
	}
}
