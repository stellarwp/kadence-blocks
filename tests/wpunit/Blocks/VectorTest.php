<?php

namespace Tests\wpunit\Blocks;

use Tests\Support\Classes\KadenceBlocksUnit;

/**
 * Tests which vectors the Vector block shows.
 */
class VectorTest extends KadenceBlocksUnit {

	/**
	 * @var \WpunitTester
	 */
	protected $tester;

	/**
	 * Block name.
	 *
	 * @var string
	 */
	protected $block_name = 'vector';

	private const MARKER = 'kb-test-vector';

	/**
	 * Creates a vector with a marker in its content and returns its ID.
	 */
	private function vector( string $status, string $password = '' ): int {
		return self::factory()->post->create(
			[
				'post_type'     => 'kadence_vector',
				'post_status'   => $status,
				'post_password' => $password,
				'post_content'  => '<svg><text>' . self::MARKER . '-' . $status . '</text></svg>',
			]
		);
	}

	private function render( int $id ): string {
		return do_blocks( '<!-- wp:kadence/vector {"id":' . $id . ',"uniqueID":"_test' . $id . '"} /-->' );
	}

	public function hidden_vectors(): array {
		return [
			'draft'    => [ 'draft', '' ],
			'private'  => [ 'private', '' ],
			'pending'  => [ 'pending', '' ],
			'password' => [ 'publish', 'secret-word' ],
		];
	}

	public function testPublishedVectorShowsToVisitors(): void {
		wp_set_current_user( 0 );

		$this->assertStringContainsString( self::MARKER . '-publish', $this->render( $this->vector( 'publish' ) ) );
	}

	/**
	 * @dataProvider hidden_vectors
	 */
	public function testHiddenVectorDoesNotShowToVisitors( string $status, string $password ): void {
		$id = $this->vector( $status, $password );
		wp_set_current_user( 0 );

		$this->assertStringNotContainsString( self::MARKER, $this->render( $id ) );
	}

	/**
	 * @dataProvider hidden_vectors
	 */
	public function testHiddenVectorDoesNotShowToAuthor( string $status, string $password ): void {
		$id = $this->vector( $status, $password );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'author' ] ) );

		$this->assertStringNotContainsString( self::MARKER, $this->render( $id ) );
	}

	/**
	 * @dataProvider hidden_vectors
	 */
	public function testHiddenVectorShowsToAdministrator( string $status, string $password ): void {
		$id = $this->vector( $status, $password );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );

		$this->assertStringContainsString( self::MARKER . '-' . $status, $this->render( $id ) );
	}

	public function testOtherPostTypesAreNotShown(): void {
		$id = self::factory()->post->create(
			[
				'post_status'  => 'publish',
				'post_content' => self::MARKER . '-post',
			]
		);
		wp_set_current_user( 0 );

		$this->assertStringNotContainsString( self::MARKER, $this->render( $id ) );
	}
}
