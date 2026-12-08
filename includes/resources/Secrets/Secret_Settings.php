<?php declare( strict_types=1 );
// cspell:ignore activecampaign convertkit getresponse .

namespace KadenceWP\KadenceBlocks\Secrets;

use KadenceWP\KadenceBlocks\Utils\Cast;

/**
 * Keeps stored integration API keys and CAPTCHA secret keys out of REST settings responses.
 *
 * Only the REST layer is affected: get_option() still returns the real key, so form
 * submissions and CAPTCHA verification keep working.
 */
final class Secret_Settings {

	/**
	 * The character a masked value is built from. A real key never has the
	 * mask shape, which is how a submitted mask is told apart from a new key.
	 *
	 * @since 3.9.3
	 *
	 * @var string
	 */
	private const MASK_CHARACTER = '•';

	/**
	 * How many mask characters hide the start of a key.
	 *
	 * @since 3.9.3
	 *
	 * @var int
	 */
	private const MASK_LENGTH = 8;

	/**
	 * How many trailing characters of a key may be shown.
	 *
	 * @since 3.9.3
	 *
	 * @var int
	 */
	private const REVEALED_LENGTH = 4;

	/**
	 * The option names that hold secrets. Names that are not registered for REST are ignored.
	 *
	 * @since 3.9.3
	 *
	 * @var string[]
	 */
	private const PROTECTED_OPTIONS = [
		'kadence_blocks_recaptcha_secret_key',
		'kadence_blocks_turnstile_secret_key',
		'kadence_blocks_hcaptcha_secret_key',
		'kadence_blocks_mailerlite_api',
		'kadence_blocks_convertkit_api',
		'kadence_blocks_activecampaign_api_key',
		'kadence_blocks_send_in_blue_api',
		'kadence_blocks_mail_chimp_api',
		'kadence_blocks_getresponse_api_key',
	];

	/**
	 * Returns the key a request should use: the submitted one, or the stored one when it is missing or a mask.
	 *
	 * @since 3.9.3
	 *
	 * @param mixed  $submitted The key a request carried, if any.
	 * @param string $option    The option holding the stored key.
	 *
	 * @return string The key to use, or an empty string when there is none.
	 */
	public static function resolve_key( $submitted, string $option ): string {
		if ( is_string( $submitted ) && '' !== $submitted && ! self::is_mask( $submitted ) ) {
			return $submitted;
		}

		return Cast::to_string( get_option( $option, '' ) );
	}

	/**
	 * Replaces the value of a protected setting in a REST settings read with its masked form.
	 *
	 * @since 3.9.3
	 *
	 * @param mixed  $result The value another filter chose for the setting, or null for the stored one.
	 * @param string $name   The setting name.
	 *
	 * @return mixed The masked value for a protected setting, otherwise the unchanged result.
	 */
	public function filter_rest_get_setting( $result, string $name ) {
		if ( ! $this->is_protected( $name ) ) {
			return $result;
		}

		return $this->mask( Cast::to_string( get_option( $name, '' ) ) );
	}

	/**
	 * Skips a REST settings write when a protected setting is sent back as its masked value.
	 *
	 * @since 3.9.3
	 *
	 * @param bool   $updated Whether an earlier filter already handled the update.
	 * @param string $name    The setting name.
	 * @param mixed  $value   The submitted value.
	 *
	 * @return bool True to leave the stored key untouched.
	 */
	public function filter_rest_update_setting( $updated, string $name, $value ): bool {
		if ( $updated ) {
			return true;
		}

		return $this->is_protected( $name ) && is_string( $value ) && self::is_mask( $value );
	}

	/**
	 * Whether a setting holds a secret.
	 *
	 * @since 3.9.3
	 *
	 * @param string $name The setting name.
	 *
	 * @return bool
	 */
	private function is_protected( string $name ): bool {
		return in_array( $name, self::PROTECTED_OPTIONS, true );
	}

	/**
	 * Hides a stored key, showing at most its last few characters.
	 *
	 * @since 3.9.3
	 *
	 * @param string $value The stored key.
	 *
	 * @return string The masked key, or an empty string when no key is stored.
	 */
	private function mask( string $value ): string {
		if ( '' === $value ) {
			return '';
		}

		$mask = str_repeat( self::MASK_CHARACTER, self::MASK_LENGTH );

		// A key this short would be mostly revealed, so show none of it.
		if ( mb_strlen( $value ) <= self::REVEALED_LENGTH ) {
			return $mask;
		}

		return $mask . mb_substr( $value, -self::REVEALED_LENGTH );
	}

	/**
	 * Whether a value has the exact shape of a mask this class produced, and so is not a new key.
	 *
	 * A value that merely starts with the mask character, such as a mask with a character
	 * trimmed off, is not a mask. It is treated as a new key so the edit is not silently dropped.
	 *
	 * @since 3.9.3
	 *
	 * @param string $value The value to test.
	 *
	 * @return bool
	 */
	private static function is_mask( string $value ): bool {
		$pattern = sprintf(
			'/^%s{%d}(?:.{%d})?$/us',
			preg_quote( self::MASK_CHARACTER, '/' ),
			self::MASK_LENGTH,
			self::REVEALED_LENGTH
		);

		return 1 === preg_match( $pattern, $value );
	}
}
