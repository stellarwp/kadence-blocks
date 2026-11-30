<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules\Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Scope;
use KadenceWP\KadenceBlocks\Css_Rules\Source;
use KadenceWP\KadenceBlocks\Css_Rules\Writer;
use KadenceWP\KadenceBlocks\Utils\Cast;

/**
 * Writes the properties that go with a saved choice, such as an alignment that sets a display and a justification.
 *
 * @since TBD
 */
final class Variants implements Css_Rule {

	/**
	 * Where the choice is saved.
	 *
	 * @since TBD
	 *
	 * @var Source
	 */
	private $source;

	/**
	 * The properties of each choice, by the saved value.
	 *
	 * @since TBD
	 *
	 * @var array<string, array<string, string>>
	 */
	private $cases;

	/**
	 * The properties of a choice that is not in the list.
	 *
	 * @since TBD
	 *
	 * @var array<string, string>
	 */
	private $other;

	/**
	 * The properties of desktop when no choice is saved for it.
	 *
	 * @since TBD
	 *
	 * @var array<string, string>
	 */
	private $when_empty;

	/**
	 * Create the rule.
	 *
	 * @since TBD
	 *
	 * @param Source                               $source Where the choice is saved.
	 * @param array<string, array<string, string>> $cases  The properties of each choice, by the saved value.
	 * @param array<string, string>                $other  The properties of a choice that is not in the list.
	 * @param array<string, string>                $when_empty  The properties of desktop when no choice is saved for it.
	 */
	public function __construct( Source $source, array $cases, array $other = [], array $when_empty = [] ) {
		$this->source     = $source;
		$this->cases      = $cases;
		$this->other      = $other;
		$this->when_empty = $when_empty;
	}

	/**
	 * Write the properties of the saved choice of each device.
	 *
	 * @since TBD
	 *
	 * @param Scope  $scope  The attributes the rule reads from.
	 * @param Writer $writer Where the properties are written.
	 *
	 * @return void
	 */
	public function apply( Scope $scope, Writer $writer ): void {
		foreach ( $this->source->devices() as $device ) {
			$value = $this->source->value( $scope, $device );

			foreach ( $this->properties( $value, $device ) as $property => $css_value ) {
				$writer->property( $device, $property, $css_value );
			}
		}
	}

	/**
	 * The properties for the saved choice of a device.
	 *
	 * @since TBD
	 *
	 * @param mixed $value  The saved choice.
	 * @param int   $device The device.
	 *
	 * @return array<string, string>
	 */
	private function properties( $value, int $device ): array {
		if ( empty( $value ) ) {
			return 0 === $device ? $this->when_empty : [];
		}

		return $this->cases[ Cast::to_string( $value ) ] ?? $this->other;
	}
}
