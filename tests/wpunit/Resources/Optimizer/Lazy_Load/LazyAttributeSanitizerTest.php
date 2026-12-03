<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Optimizer\Lazy_Load;

use Generator;
use KadenceWP\KadenceBlocks\Optimizer\Lazy_Load\Lazy_Attribute_Sanitizer;
use KadenceWP\KadenceBlocks\Optimizer\Optimizer_Provider;
use KadenceWP\KadenceBlocks\Utils\Cast;
use Tests\Support\Classes\TestCase;

final class LazyAttributeSanitizerTest extends TestCase {

	/**
	 * The sanitizer under test.
	 *
	 * @since 3.9.2.1
	 *
	 * @var Lazy_Attribute_Sanitizer
	 */
	private Lazy_Attribute_Sanitizer $sanitizer;

	/**
	 * Resolves the sanitizer from the container.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->sanitizer = $this->container->get( Lazy_Attribute_Sanitizer::class );
	}

	/**
	 * Restores the current user and the optimizer state changed by a test.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		remove_filter( 'kadence_blocks_optimizer_enabled', '__return_false' );
		wp_set_current_user( 0 );

		parent::tearDown();
	}

	/**
	 * Saving removes every lazy loading attribute and keeps the rest of the markup.
	 *
	 * @dataProvider contentProvider
	 *
	 * @param string   $content The post content being saved.
	 * @param string[] $kept    Fragments that must still be in the saved content.
	 *
	 * @return void
	 */
	public function testItRemovesLazyAttributesFromSavedContent( string $content, array $kept ): void {
		$saved = $this->save_content( $content );

		$this->assertDoesNotMatchRegularExpression( '/data-kadence-lazy/i', $saved );

		foreach ( $kept as $fragment ) {
			$this->assertStringContainsString( $fragment, $saved );
		}
	}

	/**
	 * Saving removes every lazy loading attribute from the excerpt and keeps the rest of its markup.
	 *
	 * @dataProvider contentProvider
	 *
	 * @param string   $content The excerpt being saved.
	 * @param string[] $kept    Fragments that must still be in the saved excerpt.
	 *
	 * @return void
	 */
	public function testItRemovesLazyAttributesFromSavedExcerpt( string $content, array $kept ): void {
		$saved = $this->save_content( $content, 'post_excerpt' );

		$this->assertDoesNotMatchRegularExpression( '/data-kadence-lazy/i', $saved );

		foreach ( $kept as $fragment ) {
			$this->assertStringContainsString( $fragment, $saved );
		}
	}

	/**
	 * Saving cleans the content and the excerpt of the same post, and leaves the other fields alone.
	 *
	 * @return void
	 */
	public function testItRemovesLazyAttributesFromContentAndExcerptTogether(): void {
		$data = $this->sanitizer->strip_from_post_data(
			[
				'post_title'   => 'Both fields',
				'post_content' => wp_slash( '<p data-kadence-lazy-attrs="style" data-kadence-lazy-style="color: red;">Body</p>' ),
				'post_excerpt' => wp_slash( '<p data-kadence-lazy-attrs="class" data-kadence-lazy-class="later">Summary</p>' ),
			]
		);

		$content = wp_unslash( Cast::to_string( $data['post_content'] ) );
		$excerpt = wp_unslash( Cast::to_string( $data['post_excerpt'] ) );

		$this->assertSame( 'Both fields', $data['post_title'] );
		$this->assertDoesNotMatchRegularExpression( '/data-kadence-lazy/i', $content );
		$this->assertDoesNotMatchRegularExpression( '/data-kadence-lazy/i', $excerpt );
		$this->assertStringContainsString( '>Body</p>', $content );
		$this->assertStringContainsString( '>Summary</p>', $excerpt );
	}

	/**
	 * Saving removes lazy loading attributes whatever the role of the user saving.
	 *
	 * @dataProvider roleProvider
	 *
	 * @param string $role The role of the user saving the post.
	 *
	 * @return void
	 */
	public function testItRemovesLazyAttributesForEveryRole( string $role ): void {
		wp_set_current_user( self::factory()->user->create( [ 'role' => $role ] ) );

		$saved = $this->save_content( '<p data-kadence-lazy-trigger="viewport" data-kadence-lazy-attrs="style" data-kadence-lazy-style="color: red;">Text</p>' );

		$this->assertDoesNotMatchRegularExpression( '/data-kadence-lazy/i', $saved );
		$this->assertStringContainsString( '>Text</p>', $saved );
	}

	/**
	 * Content and an excerpt without lazy loading attributes are returned exactly as they were given.
	 *
	 * @return void
	 */
	public function testItLeavesContentWithoutLazyAttributesUntouched(): void {
		$data = [
			'post_title'   => 'Unchanged',
			'post_content' => wp_slash( '<!-- wp:kadence/rowlayout {"uniqueID":"1_a","bgImg":"https://example.com/a.jpg"} --><div class="kb-row" data-id="7" data-kb-lazy="no">Text with "quotes" and a \\ backslash</div><!-- /wp:kadence/rowlayout -->' ),
			'post_excerpt' => wp_slash( '<p class="summary" data-id="7">An excerpt with "quotes" and a \\ backslash</p>' ),
		];

		$this->assertSame( $data, $this->sanitizer->strip_from_post_data( $data ) );
	}

	/**
	 * Data that does not hold string content is returned unchanged.
	 *
	 * @dataProvider nonStringContentProvider
	 *
	 * @param array{post_title?: string, post_content?: string|string[]} $data The post data being saved.
	 *
	 * @return void
	 */
	public function testItReturnsDataWithoutStringContentUnchanged( array $data ): void {
		$this->assertSame( $data, $this->sanitizer->strip_from_post_data( $data ) );
	}

	/**
	 * A post saved through core by a contributor is stored without lazy loading attributes.
	 *
	 * @return void
	 */
	public function testContentSavedThroughCoreHasNoLazyAttributes(): void {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'contributor' ] ) );

		$post_id = wp_insert_post(
			[
				'post_title'   => 'Saved through core',
				'post_status'  => 'draft',
				'post_content' => '<!-- wp:html --><div data-kadence-lazy-trigger="viewport" data-kadence-lazy-attrs="title" data-kadence-lazy-title="Deferred">Kept text</div><!-- /wp:html -->',
			]
		);

		$stored = Cast::to_string( get_post_field( 'post_content', $post_id ) );

		$this->assertDoesNotMatchRegularExpression( '/data-kadence-lazy/i', $stored );
		$this->assertStringContainsString( 'Kept text', $stored );
	}

	/**
	 * A post excerpt saved through core by a contributor is stored without lazy loading attributes.
	 *
	 * @return void
	 */
	public function testExcerptSavedThroughCoreHasNoLazyAttributes(): void {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'contributor' ] ) );

		$post_id = wp_insert_post(
			[
				'post_title'   => 'Excerpt saved through core',
				'post_status'  => 'draft',
				'post_content' => 'Body',
				'post_excerpt' => '<p data-kadence-lazy-trigger="viewport" data-kadence-lazy-attrs="style" data-kadence-lazy-style="color: red;">Kept summary</p>',
			]
		);

		$stored = Cast::to_string( get_post_field( 'post_excerpt', $post_id ) );

		$this->assertDoesNotMatchRegularExpression( '/data-kadence-lazy/i', $stored );
		$this->assertStringContainsString( 'Kept summary', $stored );
	}

	/**
	 * An attachment inserted through core by an author is stored with a clean description and caption.
	 *
	 * @return void
	 */
	public function testAttachmentInsertedThroughCoreHasNoLazyAttributes(): void {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'author' ] ) );

		$attachment_id = wp_insert_attachment(
			[
				'post_title'     => 'Inserted attachment',
				'post_mime_type' => 'image/jpeg',
				'post_status'    => 'inherit',
				'post_content'   => '<p data-kadence-lazy-trigger="viewport" data-kadence-lazy-attrs="style" data-kadence-lazy-style="color: red;">Kept description</p>',
				'post_excerpt'   => '<span data-kadence-lazy-attrs="class" data-kadence-lazy-class="later">Kept caption</span>',
			],
			'inserted.jpg'
		);

		$this->assert_attachment_fields_are_clean( $attachment_id );
	}

	/**
	 * An attachment updated through core by an author is stored with a clean description and caption.
	 *
	 * @return void
	 */
	public function testAttachmentUpdatedThroughCoreHasNoLazyAttributes(): void {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'author' ] ) );

		$attachment_id = wp_insert_attachment(
			[
				'post_title'     => 'Updated attachment',
				'post_mime_type' => 'image/jpeg',
				'post_status'    => 'inherit',
			],
			'updated.jpg'
		);

		wp_update_post(
			[
				'ID'           => $attachment_id,
				'post_content' => '<p data-kadence-lazy-trigger="viewport" data-kadence-lazy-attrs="style" data-kadence-lazy-style="color: red;">Kept description</p>',
				'post_excerpt' => '<span data-kadence-lazy-attrs="class" data-kadence-lazy-class="later">Kept caption</span>',
			]
		);

		$this->assert_attachment_fields_are_clean( $attachment_id );
	}

	/**
	 * Lazy loading attributes are removed on save even while the optimizer is disabled.
	 *
	 * @return void
	 */
	public function testContentSavedWhileTheOptimizerIsDisabledHasNoLazyAttributes(): void {
		add_filter( 'kadence_blocks_optimizer_enabled', '__return_false' );
		$this->container->register( Optimizer_Provider::class );

		$post_id = wp_insert_post(
			[
				'post_title'   => 'Optimizer off',
				'post_status'  => 'draft',
				'post_content' => '<!-- wp:paragraph --><p data-kadence-lazy-trigger="viewport" data-kadence-lazy-attrs="style" data-kadence-lazy-style="color: red;">Kept text</p><!-- /wp:paragraph -->',
			]
		);

		$stored = Cast::to_string( get_post_field( 'post_content', $post_id ) );

		$this->assertDoesNotMatchRegularExpression( '/data-kadence-lazy/i', $stored );
		$this->assertStringContainsString( 'Kept text', $stored );
	}

	/**
	 * Provides content holding lazy loading attributes, with the fragments that must survive the save.
	 *
	 * @return Generator
	 */
	public function contentProvider(): Generator {
		yield 'single element' => [
			'content' => '<p class="intro" data-kadence-lazy-trigger="viewport" data-kadence-lazy-attrs="style" data-kadence-lazy-style="color: red;">Text</p>',
			'kept'    => [ 'class="intro"', '>Text</p>' ],
		];

		yield 'nested in blocks' => [
			'content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:html --><span data-kadence-lazy-trigger="viewport" data-kadence-lazy-attrs="title" data-kadence-lazy-title="Deferred">Inner</span><!-- /wp:html --></div><!-- /wp:group -->',
			'kept'    => [ '<!-- wp:group -->', '<!-- wp:html -->', 'class="wp-block-group"', '>Inner</span>', '<!-- /wp:group -->' ],
		];

		yield 'uppercase attribute names' => [
			'content' => '<div DATA-KADENCE-LAZY-TRIGGER="viewport" Data-Kadence-Lazy-Attrs="style" data-KADENCE-lazy-style="color: red;">Text</div>',
			'kept'    => [ '>Text</div>' ],
		];

		yield 'single quoted and unquoted values' => [
			'content' => "<div data-kadence-lazy-trigger='viewport' data-kadence-lazy-attrs=style data-kadence-lazy-style='color: red;'>Text</div>",
			'kept'    => [ '>Text</div>' ],
		];

		yield 'several elements' => [
			'content' => '<p data-kadence-lazy-trigger="viewport">One</p><img src="https://example.com/a.jpg" alt="Photo" data-kadence-lazy-attrs="title" data-kadence-lazy-title="Deferred"><p data-kadence-lazy-attrs="class" data-kadence-lazy-class="later">Two</p>',
			'kept'    => [ '>One</p>', 'src="https://example.com/a.jpg"', 'alt="Photo"', '>Two</p>' ],
		];

		yield 'other data attributes are kept' => [
			'content' => '<div data-id="7" data-kb-lazy="no" data-kadence-lazy-trigger="viewport" data-kadence-lazy-attrs="style">Text</div>',
			'kept'    => [ 'data-id="7"', 'data-kb-lazy="no"', '>Text</div>' ],
		];
	}

	/**
	 * Provides the roles that can save post content.
	 *
	 * @return Generator
	 */
	public function roleProvider(): Generator {
		yield 'administrator' => [ 'role' => 'administrator' ];
		yield 'editor' => [ 'role' => 'editor' ];
		yield 'author' => [ 'role' => 'author' ];
		yield 'contributor' => [ 'role' => 'contributor' ];
	}

	/**
	 * Provides post data that does not hold string content.
	 *
	 * @return Generator
	 */
	public function nonStringContentProvider(): Generator {
		yield 'no content key' => [ 'data' => [ 'post_title' => 'No content' ] ];
		yield 'empty content' => [ 'data' => [ 'post_content' => '' ] ];
		yield 'non-string content' => [ 'data' => [ 'post_content' => [ 'data-kadence-lazy-trigger' ] ] ];
	}

	/**
	 * Asserts the stored description and caption of an attachment hold no lazy loading attributes and keep their text.
	 *
	 * @param int $attachment_id The attachment to check.
	 *
	 * @return void
	 */
	private function assert_attachment_fields_are_clean( int $attachment_id ): void {
		$description = Cast::to_string( get_post_field( 'post_content', $attachment_id ) );
		$caption     = Cast::to_string( get_post_field( 'post_excerpt', $attachment_id ) );

		$this->assertDoesNotMatchRegularExpression( '/data-kadence-lazy/i', $description );
		$this->assertDoesNotMatchRegularExpression( '/data-kadence-lazy/i', $caption );
		$this->assertStringContainsString( 'Kept description', $description );
		$this->assertStringContainsString( 'Kept caption', $caption );
	}

	/**
	 * Runs one field through the sanitizer the way the save filters pass it, and returns it with slashes removed.
	 *
	 * @param string $content The field value being saved.
	 * @param string $field   The post field the value is saved in.
	 *
	 * @return string The value as it would be stored.
	 */
	private function save_content( string $content, string $field = 'post_content' ): string {
		$data = $this->sanitizer->strip_from_post_data( [ $field => wp_slash( $content ) ] );

		return wp_unslash( Cast::to_string( $data[ $field ] ) );
	}
}
