<?php

declare( strict_types=1 );

// cspell:ignore msgbox

namespace Tests\wpunit\Utils;

use Codeception\TestCase\WPTestCase;
use Generator;
use KadenceWP\KadenceBlocks\Utils\Redirect_Url;

/**
 * Tests which form redirect addresses are allowed.
 */
class Redirect_UrlTest extends WPTestCase {

	/**
	 * Addresses that go to a web page or stay on the site are kept as they were saved.
	 *
	 * @dataProvider allowedUrlProvider
	 *
	 * @param string $url The saved redirect.
	 *
	 * @return void
	 */
	public function testAllowedUrlIsKept( string $url ): void {
		$this->assertSame( $url, Redirect_Url::sanitize( $url ) );
	}

	/**
	 * Surrounding whitespace is trimmed from an allowed address.
	 *
	 * @return void
	 */
	public function testAllowedUrlIsTrimmed(): void {
		$this->assertSame( 'https://example.test/thanks/', Redirect_Url::sanitize( "  https://example.test/thanks/\n" ) );
	}

	/**
	 * Addresses that are not a web page or a relative address are dropped.
	 *
	 * @dataProvider refusedUrlProvider
	 *
	 * @param mixed $url The saved redirect.
	 *
	 * @return void
	 */
	public function testRefusedUrlIsDropped( $url ): void {
		$this->assertSame( '', Redirect_Url::sanitize( $url ) );
	}

	/**
	 * Addresses a redirect may use.
	 *
	 * @return Generator
	 */
	public function allowedUrlProvider(): Generator {
		yield 'https' => [ 'url' => 'https://example.test/thanks/' ];
		yield 'http' => [ 'url' => 'http://example.test/thanks/' ];
		yield 'upper case scheme' => [ 'url' => 'HTTPS://example.test/thanks/' ];
		yield 'https with a port and a query' => [ 'url' => 'https://example.test:8443/a?b=c:d#e' ];
		yield 'path from the site root' => [ 'url' => '/thank-you/' ];
		yield 'path without a leading slash' => [ 'url' => 'thank-you/' ];
		yield 'file name' => [ 'url' => 'thanks.html' ];
		yield 'query only' => [ 'url' => '?submitted=1' ];
		yield 'fragment only' => [ 'url' => '#done' ];
		yield 'colon after the first slash' => [ 'url' => '/thanks/a:b' ];
		yield 'colon after the query starts' => [ 'url' => 'thanks?time=10:30' ];
		yield 'protocol relative' => [ 'url' => '//example.test/thanks/' ];
	}

	/**
	 * Addresses a redirect must not use.
	 *
	 * @return Generator
	 */
	public function refusedUrlProvider(): Generator {
		yield 'javascript' => [ 'url' => 'javascript:alert(1)' ];
		yield 'mixed case javascript' => [ 'url' => 'JaVaScRiPt:alert(1)' ];
		yield 'javascript after a space' => [ 'url' => '  javascript:alert(1)' ];
		yield 'javascript with a tab in the scheme' => [ 'url' => "java\tscript:alert(1)" ];
		yield 'javascript with a new line in the scheme' => [ 'url' => "java\nscript:alert(1)" ];
		yield 'javascript after a control character' => [ 'url' => "\x01javascript:alert(1)" ];
		yield 'data' => [ 'url' => 'data:text/html,<p>x</p>' ];
		yield 'vbscript' => [ 'url' => 'vbscript:msgbox(1)' ];
		yield 'file' => [ 'url' => 'file:///etc/passwd' ];
		yield 'ftp' => [ 'url' => 'ftp://example.test/file' ];
		yield 'mailto' => [ 'url' => 'mailto:owner@example.test' ];
		yield 'tel' => [ 'url' => 'tel:+15555550100' ];
		yield 'empty' => [ 'url' => '' ];
		yield 'only whitespace' => [ 'url' => " \t\n" ];
		yield 'null' => [ 'url' => null ];
		yield 'array' => [ 'url' => [ 'https://example.test/' ] ];
	}
}
