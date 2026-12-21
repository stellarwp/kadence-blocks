<?php

declare( strict_types=1 );

// cspell:ignore COOKIEHASH phpass postpass .

namespace Tests\wpunit\Classes;

use Generator;
use KB_Ajax_Form;
use PasswordHash;
use RuntimeException;
use Tests\wpunit\KadenceBlocksTestCase;

/**
 * Tests where the legacy form submit handler reads its settings from.
 */
class FormAjaxFormArgsTest extends KadenceBlocksTestCase {

	/**
	 * The form block markup used by every test.
	 *
	 * @since 3.9.5
	 *
	 * @var string
	 */
	private const FORM_BLOCK = '<!-- wp:kadence/form {"uniqueID":"contact","email":[{"emailTo":"owner@example.test"}]} /-->';

	/**
	 * A published post returns the form settings.
	 *
	 * @return void
	 */
	public function testPublishedPostReturnsFormArgs(): void {
		$post_id = self::factory()->post->create( [ 'post_content' => self::FORM_BLOCK ] );

		$form_args = $this->get_form_args( $post_id );

		$this->assertSame( 'contact', $form_args['uniqueID'] );
	}

	/**
	 * A post that is not published is refused.
	 *
	 * @dataProvider unpublishedStatusProvider
	 *
	 * @param string $status The post status.
	 *
	 * @return void
	 */
	public function testUnpublishedPostIsRefused( string $status ): void {
		$post_id = self::factory()->post->create(
			[
				'post_content' => self::FORM_BLOCK,
				'post_status'  => $status,
			]
		);

		$this->expectException( RuntimeException::class );

		$this->get_form_args( $post_id );
	}

	/**
	 * A private post is refused for every viewer, including users who can read it.
	 *
	 * @dataProvider privatePostViewerProvider
	 *
	 * @param string|null $role The viewer's role, or null for a logged out visitor.
	 *
	 * @return void
	 */
	public function testPrivatePostIsRefusedForEveryViewer( ?string $role ): void {
		$post_id = self::factory()->post->create(
			[
				'post_content' => self::FORM_BLOCK,
				'post_status'  => 'private',
			]
		);

		wp_set_current_user( $role ? self::factory()->user->create( [ 'role' => $role ] ) : 0 );

		$this->expectException( RuntimeException::class );

		$this->get_form_args( $post_id );
	}

	/**
	 * A scheduled post is refused until it is published.
	 *
	 * @return void
	 */
	public function testScheduledPostIsRefused(): void {
		$date    = gmdate( 'Y-m-d H:i:s', time() + MONTH_IN_SECONDS );
		$post_id = self::factory()->post->create(
			[
				'post_content'  => self::FORM_BLOCK,
				'post_status'   => 'future',
				'post_date'     => $date,
				'post_date_gmt' => $date,
			]
		);

		$this->assertSame( 'future', get_post_status( $post_id ) );

		$this->expectException( RuntimeException::class );

		$this->get_form_args( $post_id );
	}

	/**
	 * A password protected post is refused.
	 *
	 * @return void
	 */
	public function testPasswordProtectedPostIsRefused(): void {
		$post_id = self::factory()->post->create(
			[
				'post_content'  => self::FORM_BLOCK,
				'post_password' => 'secret',
			]
		);

		$this->expectException( RuntimeException::class );

		$this->get_form_args( $post_id );
	}

	/**
	 * A password protected post is read once the visitor has entered its password.
	 *
	 * @return void
	 */
	public function testUnlockedPasswordProtectedPostReturnsFormArgs(): void {
		require_once ABSPATH . WPINC . '/class-phpass.php';

		$post_id = self::factory()->post->create(
			[
				'post_content'  => self::FORM_BLOCK,
				'post_password' => 'secret',
			]
		);
		$hasher  = new PasswordHash( 8, true );

		$_COOKIE[ 'wp-postpass_' . COOKIEHASH ] = $hasher->HashPassword( 'secret' ); // phpcs:ignore WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___COOKIE -- Simulates the visitor's post password cookie.

		try {
			$form_args = $this->get_form_args( $post_id );
		} finally {
			unset( $_COOKIE[ 'wp-postpass_' . COOKIEHASH ] ); // phpcs:ignore WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___COOKIE -- Removes the simulated cookie.
		}

		$this->assertSame( 'contact', $form_args['uniqueID'] );
	}

	/**
	 * A synced pattern is only read when it is published.
	 *
	 * @dataProvider syncedPatternMarkupProvider
	 *
	 * @param string $markup The post content, with %d for the pattern ID.
	 *
	 * @return void
	 */
	public function testSyncedPatternIsOnlyReadWhenPublished( string $markup ): void {
		$pattern_id = self::factory()->post->create(
			[
				'post_type'    => 'wp_block',
				'post_content' => self::FORM_BLOCK,
				'post_status'  => 'draft',
			]
		);
		$post_id    = self::factory()->post->create( [ 'post_content' => sprintf( $markup, $pattern_id ) ] );

		$this->assertFalse( $this->get_form_args( $post_id ) );

		wp_publish_post( $pattern_id );

		$this->assertSame( 'contact', $this->get_form_args( $post_id )['uniqueID'] );
	}

	/**
	 * Post statuses that must not be submittable.
	 *
	 * @return Generator
	 */
	public function unpublishedStatusProvider(): Generator {
		yield 'draft' => [ 'status' => 'draft' ];
		yield 'pending' => [ 'status' => 'pending' ];
		yield 'trash' => [ 'status' => 'trash' ];
	}

	/**
	 * Viewers of a private post.
	 *
	 * @return Generator
	 */
	public function privatePostViewerProvider(): Generator {
		yield 'logged out' => [ 'role' => null ];
		yield 'subscriber' => [ 'role' => 'subscriber' ];
		yield 'contributor' => [ 'role' => 'contributor' ];
		yield 'editor' => [ 'role' => 'editor' ];
		yield 'administrator' => [ 'role' => 'administrator' ];
	}

	/**
	 * Post content that references a synced pattern.
	 *
	 * @return Generator
	 */
	public function syncedPatternMarkupProvider(): Generator {
		yield 'top level' => [ 'markup' => '<!-- wp:block {"ref":%d} /-->' ];
		yield 'nested' => [ 'markup' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:block {"ref":%d} /--></div><!-- /wp:group -->' ];
	}

	/**
	 * Runs the handler's form lookup, turning a bail into an exception.
	 *
	 * @param int $post_id The post ID.
	 *
	 * @return array|false
	 */
	private function get_form_args( int $post_id ) {
		$form = $this->getMockBuilder( KB_Ajax_Form::class )
			->onlyMethods( [ 'process_bail' ] )
			->getMock();
		$form->method( 'process_bail' )->willThrowException( new RuntimeException( 'bail' ) );

		return $this->invokeMethod( $form, 'get_form_args', [ $post_id, 'contact' ] );
	}
}
