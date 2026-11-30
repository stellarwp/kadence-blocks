<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Builders\Api;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use Tests\wpunit\KadenceBlocksTestCase;

/**
 * The public API of the CSS builder classes only ever grows.
 *
 * Other plugins build their CSS with these classes and can run against an older or newer Kadence Blocks, so a method may
 * be added but never removed or given more required parameters. Record every added method with `KB_UPDATE_API_SNAPSHOT=1`.
 */
final class ApiContractTest extends KadenceBlocksTestCase {

	private const SNAPSHOT = __DIR__ . '/css-builders-api.json';

	/**
	 * Nothing in the snapshot was removed or made stricter, and every public method is in the snapshot.
	 *
	 * @return void
	 */
	public function testPublicApiIsAdditiveOnly(): void {
		$current = $this->current();

		if ( getenv( 'KB_UPDATE_API_SNAPSHOT' ) ) {
			file_put_contents( self::SNAPSHOT, wp_json_encode( $current, JSON_PRETTY_PRINT ) . "\n" ); // phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_file_put_contents -- Developer tool.
		}

		$snapshot = $this->snapshot();
		$broken   = [];

		foreach ( $snapshot as $class_name => $methods ) {
			foreach ( $methods as $method => $required ) {
				$now = $current[ $class_name ][ $method ] ?? null;

				if ( null === $now || $now > $required ) {
					$broken[] = $class_name . '::' . $method;
				}
			}
		}

		$unrecorded = [];

		foreach ( $current as $class_name => $methods ) {
			foreach ( array_keys( $methods ) as $method ) {
				if ( ! isset( $snapshot[ $class_name ][ $method ] ) ) {
					$unrecorded[] = $class_name . '::' . $method;
				}
			}
		}

		$this->assertSame( [], $broken, 'The CSS builder API lost or tightened methods.' );
		$this->assertSame( [], $unrecorded, 'New public methods are not in the snapshot. Record them with KB_UPDATE_API_SNAPSHOT=1.' );
	}

	/**
	 * The recorded API.
	 *
	 * @return array<string, array<string, int>>
	 */
	private function snapshot(): array {
		$snapshot = json_decode( file_get_contents( self::SNAPSHOT ) ?: '[]', true );

		$this->assertIsArray( $snapshot );

		return $snapshot;
	}

	/**
	 * The count of required parameters of every public method of every class and interface of the builders.
	 *
	 * @return array<string, array<string, int>>
	 */
	private function current(): array {
		$api   = [];
		$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( KADENCE_BLOCKS_PATH . 'includes/resources/Css_Builders', FilesystemIterator::SKIP_DOTS ) );

		foreach ( $files as $file ) {
			$source = 'php' === $file->getExtension() ? file_get_contents( $file->getPathname() ) ?: '' : '';

			if ( ! preg_match( '/^namespace ([\w\\\\]+);/m', $source, $namespace ) || ! preg_match( '/^(?:final |abstract )?(?:class|interface) (\w+)/m', $source, $declared ) ) {
				continue;
			}

			$class_name         = $namespace[1] . '\\' . $declared[1];
			$api[ $class_name ] = $this->describe( $class_name );
		}

		ksort( $api );

		return $api;
	}

	/**
	 * The required parameter count of each public method of a class or interface.
	 *
	 * @param class-string $name The class name.
	 *
	 * @return array<string, int>
	 */
	private function describe( string $name ): array {
		$methods = [];

		foreach ( ( new ReflectionClass( $name ) )->getMethods( ReflectionMethod::IS_PUBLIC ) as $method ) {
			$methods[ $method->getName() ] = $method->getNumberOfRequiredParameters();
		}

		ksort( $methods );

		return $methods;
	}
}
