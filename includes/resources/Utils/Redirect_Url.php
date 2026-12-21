<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Utils;

/**
 * Checks the address a form sends the visitor to after a submit.
 *
 * @since TBD
 */
final class Redirect_Url {

	/**
	 * The schemes a redirect may use.
	 *
	 * @since TBD
	 *
	 * @var string[]
	 */
	private const ALLOWED_SCHEMES = [ 'http', 'https' ];

	/**
	 * Returns the address when it is a web page or a relative address, or an empty string when it is not.
	 *
	 * @since TBD
	 *
	 * @param mixed $url The address.
	 *
	 * @return string The trimmed address, or an empty string.
	 */
	public static function sanitize( $url ): string {
		$url = trim( Cast::to_string( $url ) );

		if ( '' === $url ) {
			return '';
		}

		/*
		 * Browsers skip tabs, new lines and other control characters when they read the scheme,
		 * so the scheme is read the same way here.
		 */
		$probe = Cast::to_string( preg_replace( '/[\x00-\x20]+/', '', $url ) );

		if ( ! preg_match( '/^([a-z][a-z0-9+.\-]*):/i', $probe, $matches ) ) {
			return $url;
		}

		return in_array( strtolower( $matches[1] ), self::ALLOWED_SCHEMES, true ) ? $url : '';
	}
}
