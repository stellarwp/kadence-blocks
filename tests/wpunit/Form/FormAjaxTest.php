<?php

namespace Tests\wpunit\Form;

use Codeception\TestCase\WPTestCase;
use Generator;
use KB_Ajax_Form;
use ReflectionMethod;

class FormAjaxTest extends WPTestCase {

	/**
	 * A url or email value sent as an array is treated as empty instead of throwing a TypeError.
	 *
	 * @dataProvider fieldTypeProvider
	 *
	 * @param string $type The field type.
	 *
	 * @return void
	 */
	public function testArrayValueForUrlAndEmailFieldsIsTreatedAsEmpty( string $type ): void {
		$this->assertSame( '', $this->sanitizeField( $type, [ 'a', 'b' ] ) );
	}

	/**
	 * A normal string value for a url or email field is still trimmed and sanitized.
	 *
	 * @dataProvider stringValueProvider
	 *
	 * @param string $type     The field type.
	 * @param string $value    The submitted value.
	 * @param string $expected The expected sanitized value.
	 *
	 * @return void
	 */
	public function testStringValueForUrlAndEmailFieldsIsStillSanitized( string $type, string $value, string $expected ): void {
		$this->assertSame( $expected, $this->sanitizeField( $type, $value ) );
	}

	/**
	 * Field types whose sanitizer calls trim() on the submitted value.
	 *
	 * @return Generator
	 */
	public function fieldTypeProvider(): Generator {
		yield 'email' => [ 'type' => 'email' ];
		yield 'url' => [ 'type' => 'url' ];
	}

	/**
	 * Url and email values with surrounding whitespace and their sanitized result.
	 *
	 * @return Generator
	 */
	public function stringValueProvider(): Generator {
		yield 'email is trimmed' => [
			'type'     => 'email',
			'value'    => '  person@example.com ',
			'expected' => 'person@example.com',
		];
		yield 'url is trimmed' => [
			'type'     => 'url',
			'value'    => ' https://example.com/page ',
			'expected' => 'https://example.com/page',
		];
	}

	/**
	 * Call the private sanitize_field() of the legacy form handler.
	 *
	 * @param string $type  The field type.
	 * @param mixed  $value The submitted value.
	 *
	 * @return mixed The sanitized value.
	 */
	private function sanitizeField( string $type, $value ) {
		$method = new ReflectionMethod( KB_Ajax_Form::class, 'sanitize_field' );
		$method->setAccessible( true );

		return $method->invoke( new KB_Ajax_Form(), $type, $value, false );
	}
}