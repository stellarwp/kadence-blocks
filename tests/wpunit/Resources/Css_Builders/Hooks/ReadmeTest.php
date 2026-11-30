<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders\Hooks;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\wpunit\KadenceBlocksTestCase;


/**
 * The README of the builders describes hooks that exist.
 */
final class ReadmeTest extends KadenceBlocksTestCase {

	/**
	 * Every hook in the table of the README is fired by the code of the builders.
	 *
	 * @return void
	 */
	public function testDocumentedHooksExistInTheCode(): void {
		preg_match_all( '/^\| `(kadence_blocks_[a-z_]+)`/m', $this->readme(), $found );

		$this->assertCount( 3, $found[1], 'The README table of hooks changed.' );

		$source = $this->source();

		foreach ( $found[1] as $hook ) {
			$this->assertMatchesRegularExpression( "/(apply_filters|do_action)\(\s*'" . preg_quote( $hook, '/' ) . "'/", $source, $hook . ' is in the README but nothing fires it.' );
		}
	}

	/**
	 * Every hook the builders fire is in the README.
	 *
	 * @return void
	 */
	public function testFiredHooksAreDocumented(): void {
		preg_match_all( "/(?:apply_filters|do_action)\(\s*'(kadence_blocks_[a-z_]+)'/", $this->source(), $fired );

		$documented = $this->readme();

		foreach ( array_unique( $fired[1] ) as $hook ) {
			$this->assertStringContainsString( '`' . $hook . '`', $documented, $hook . ' is fired but not in the README.' );
		}
	}

	/**
	 * The text of the README.
	 *
	 * @return string The README.
	 */
	private function readme(): string {
		return file_get_contents( KADENCE_BLOCKS_PATH . 'includes/resources/Css_Builders/README.md' ) ?: ''; // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- Local file.
	}

	/**
	 * The code of every class of the builders, in one string.
	 *
	 * @return string The code.
	 */
	private function source(): string {
		$source = '';
		$files  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( KADENCE_BLOCKS_PATH . 'includes/resources/Css_Builders', FilesystemIterator::SKIP_DOTS ) );

		foreach ( $files as $file ) {
			if ( 'php' === $file->getExtension() ) {
				$source .= file_get_contents( $file->getPathname() ) ?: ''; // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- Local source files.
			}
		}

		return $source;
	}
}
