<?php

namespace Tests\wpunit\Blocks;

use Generator;
use Kadence_Blocks_Vector_Block;
use Tests\Support\Classes\KadenceBlocksUnit;
use WP_Block_Supports;

/**
 * Tests which vectors the Vector block shows.
 */
class VectorTest extends KadenceBlocksUnit {

	private const MARKER = 'kb-test-vector';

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

	/**
	 * Block instance.
	 *
	 * @var Kadence_Blocks_Vector_Block
	 */
	protected $block;

	/**
	 * Sets up the block instance used by the inherited tests.
	 *
	 * get_block_wrapper_attributes() reads the block core is currently rendering, and older WordPress
	 * versions warn when nothing set it. The inherited anchor test calls build_html() directly, so the
	 * test stands in for the block parser here.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->block                        = Kadence_Blocks_Vector_Block::get_instance();
		WP_Block_Supports::$block_to_render = [
			'blockName' => 'kadence/vector',
			'attrs'     => [],
		];
	}

	/**
	 * Clears the block the test stood in for.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		WP_Block_Supports::$block_to_render = null;
		parent::tearDown();
	}

	/**
	 * Vectors that only users who can read them should see.
	 *
	 * @return Generator
	 */
	public function hidden_vectors(): Generator {
		yield 'draft' => [
			'status'   => 'draft',
			'password' => '',
		];

		yield 'private' => [
			'status'   => 'private',
			'password' => '',
		];

		yield 'pending' => [
			'status'   => 'pending',
			'password' => '',
		];

		yield 'password' => [
			'status'   => 'publish',
			'password' => 'secret-word',
		];
	}

	/**
	 * A published vector without a password is shown to a logged-out visitor.
	 *
	 * @return void
	 */
	public function testPublishedVectorShowsToVisitors(): void {
		$id = $this->vector( 'publish' );
		wp_set_current_user( 0 );

		$this->assertStringContainsString( self::MARKER . '-publish', $this->render( $id ) );
	}

	/**
	 * A draft, private, pending or password protected vector is not shown to a logged-out visitor.
	 *
	 * @dataProvider hidden_vectors
	 *
	 * @param string $status   The vector post status.
	 * @param string $password The vector post password.
	 *
	 * @return void
	 */
	public function testHiddenVectorDoesNotShowToVisitors( string $status, string $password ): void {
		$id = $this->vector( $status, $password );
		wp_set_current_user( 0 );

		$this->assertStringNotContainsString( self::MARKER, $this->render( $id ) );
	}

	/**
	 * A draft, private, pending or password protected vector is not shown to an author.
	 *
	 * @dataProvider hidden_vectors
	 *
	 * @param string $status   The vector post status.
	 * @param string $password The vector post password.
	 *
	 * @return void
	 */
	public function testHiddenVectorDoesNotShowToAuthor( string $status, string $password ): void {
		$id = $this->vector( $status, $password );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'author' ] ) );

		$this->assertStringNotContainsString( self::MARKER, $this->render( $id ) );
	}

	/**
	 * A draft, private, pending or password protected vector is shown to an administrator.
	 *
	 * @dataProvider hidden_vectors
	 *
	 * @param string $status   The vector post status.
	 * @param string $password The vector post password.
	 *
	 * @return void
	 */
	public function testHiddenVectorShowsToAdministrator( string $status, string $password ): void {
		$id = $this->vector( $status, $password );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );

		$this->assertStringContainsString( self::MARKER . '-' . $status, $this->render( $id ) );
	}

	/**
	 * A post that is not a vector is never rendered by the Vector block.
	 *
	 * @return void
	 */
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

	/**
	 * Creates a vector with a marker in its content and returns its ID.
	 *
	 * The vector is created as an administrator so the SVG markup is stored as written, then the
	 * previous user is restored.
	 *
	 * @param string $status   The vector post status.
	 * @param string $password The vector post password.
	 *
	 * @return int
	 */
	private function vector( string $status, string $password = '' ): int {
		$previous_user = get_current_user_id();
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );

		$id = self::factory()->post->create(
			[
				'post_type'     => 'kadence_vector',
				'post_status'   => $status,
				'post_password' => $password,
				'post_content'  => '<svg><text>' . self::MARKER . '-' . $status . '</text></svg>',
			]
		);

		wp_set_current_user( $previous_user );

		return $id;
	}

	/**
	 * Renders a Vector block pointing at the given vector.
	 *
	 * @param int $id The vector post ID.
	 *
	 * @return string
	 */
	private function render( int $id ): string {
		return do_blocks( '<!-- wp:kadence/vector {"id":' . $id . ',"uniqueID":"_test' . $id . '"} /-->' );
	}
}
