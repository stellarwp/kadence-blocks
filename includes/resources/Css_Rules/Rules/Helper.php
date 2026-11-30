<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;

/**
 * Calls a helper of the CSS builder that already writes a whole kind of rule, such as the padding of a measure.
 *
 * @since TBD
 */
final class Helper implements Css_Rule {

	/**
	 * The helpers a rule may call.
	 *
	 * @since TBD
	 *
	 * @var string[]
	 */
	private const ALLOWED = [ 'render_measure_output', 'render_border_styles', 'render_color_output', 'render_responsive_range', 'render_range', 'render_gap', 'render_text_align' ];

	/**
	 * The helper.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $method;

	/**
	 * The arguments after the attributes.
	 *
	 * @since TBD
	 *
	 * @var array<int, mixed>
	 */
	private $arguments;

	/**
	 * Create the rule.
	 *
	 * @since TBD
	 *
	 * @param string            $method    The helper.
	 * @param array<int, mixed> $arguments The arguments after the attributes.
	 *
	 * @throws \InvalidArgumentException When the helper is not one a rule may call.
	 */
	public function __construct( string $method, array $arguments = [] ) {
		if ( ! in_array( $method, self::ALLOWED, true ) ) {
			throw new \InvalidArgumentException( sprintf( 'The CSS builder helper %s cannot be used as a rule.', $method ) );
		}

		$this->method    = $method;
		$this->arguments = $arguments;
	}

	/**
	 * Call the helper with the attributes.
	 *
	 * @since TBD
	 *
	 * @param Scope  $scope  The attributes the rule reads from.
	 * @param Writer $writer Where the property is written.
	 *
	 * @return void
	 */
	public function apply( Scope $scope, Writer $writer ): void {
		$writer->flush();

		$writer->css()->{$this->method}( $scope->all(), ...$this->arguments );

		$writer->reset();
	}
}
