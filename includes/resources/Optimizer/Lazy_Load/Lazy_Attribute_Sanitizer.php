<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Optimizer\Lazy_Load;

use WP_HTML_Tag_Processor;

/**
 * Removes lazy loading attributes from post content as it is saved.
 *
 * The lazy loaders add these attributes while a page renders, so stored content never needs them.
 *
 * @since 3.9.2.1
 */
final class Lazy_Attribute_Sanitizer {

	/**
	 * The prefix every lazy loading attribute name starts with.
	 *
	 * @since 3.9.2.1
	 *
	 * @var string
	 */
	private const ATTRIBUTE_PREFIX = 'data-kadence-lazy';

	/**
	 * The post fields that accept the same HTML as post content.
	 *
	 * @since 3.9.2.1
	 *
	 * @var string[]
	 */
	private const FIELDS = [ 'post_content', 'post_excerpt' ];

	/**
	 * Removes lazy loading attributes from the content and excerpt of a post or attachment being saved.
	 *
	 * @since 3.9.2.1
	 *
	 * @filter wp_insert_post_data
	 * @filter wp_insert_attachment_data
	 *
	 * @param array<string, mixed> $data The slashed post data being saved.
	 *
	 * @return array<string, mixed> The post data.
	 */
	public function strip_from_post_data( array $data ): array {
		foreach ( self::FIELDS as $field ) {
			$value = $data[ $field ] ?? '';

			if ( ! is_string( $value ) || false === stripos( $value, self::ATTRIBUTE_PREFIX ) ) {
				continue;
			}

			$data[ $field ] = wp_slash( $this->strip_attributes( wp_unslash( $value ) ) );
		}

		return $data;
	}

	/**
	 * Removes every lazy loading attribute from an HTML string.
	 *
	 * @since 3.9.2.1
	 *
	 * @param string $html The HTML to clean.
	 *
	 * @return string The HTML without lazy loading attributes.
	 */
	private function strip_attributes( string $html ): string {
		$processor = new WP_HTML_Tag_Processor( $html );

		while ( $processor->next_tag() ) {
			foreach ( $processor->get_attribute_names_with_prefix( self::ATTRIBUTE_PREFIX ) ?? [] as $name ) {
				$processor->remove_attribute( $name );
			}
		}

		return $processor->get_updated_html();
	}
}
