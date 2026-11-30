<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules;

use KadenceWP\KadenceBlocks\Css_Rules\Contracts\Css_Rule;
use KadenceWP\KadenceBlocks\Css_Rules\Rules\Color;
use KadenceWP\KadenceBlocks\Css_Rules\Rules\Custom;
use KadenceWP\KadenceBlocks\Css_Rules\Rules\Fixed;
use KadenceWP\KadenceBlocks\Css_Rules\Rules\Font_Family;
use KadenceWP\KadenceBlocks\Css_Rules\Rules\Font_Size;
use KadenceWP\KadenceBlocks\Css_Rules\Rules\Font_Weight;
use KadenceWP\KadenceBlocks\Css_Rules\Rules\Helper;
use KadenceWP\KadenceBlocks\Css_Rules\Rules\Length;
use KadenceWP\KadenceBlocks\Css_Rules\Rules\Shadow;
use KadenceWP\KadenceBlocks\Css_Rules\Rules\Sides;
use KadenceWP\KadenceBlocks\Css_Rules\Rules\Value;
use KadenceWP\KadenceBlocks\Css_Rules\Rules\Variants;
use KadenceWP\KadenceBlocks\Css_Rules\Rules\When;
use KadenceWP\KadenceBlocks\Css_Rules\Rules\Within;

/**
 * The short way to write the table of a block: one call for a group and one for each kind of rule.
 *
 * @since TBD
 */
final class Rule {

	/**
	 * The rules for one or more selectors.
	 *
	 * @since TBD
	 *
	 * @param string|string[] $selectors The selector, or selectors that share the rules. `{base}` and the other placeholders are replaced.
	 * @param Css_Rule[]      $rules     The rules.
	 * @param string|null     $scope     The attribute whose object the rules read from.
	 * @param Condition|null  $when      The condition of the group, read from the block attributes.
	 *
	 * @return Group
	 */
	public static function group( $selectors, array $rules, ?string $scope = null, ?Condition $when = null ): Group {
		return new Group( $selectors, $rules, $scope, $when );
	}

	/**
	 * A property with the saved value, when it is not empty.
	 *
	 * @since TBD
	 *
	 * @param string                $property The CSS property.
	 * @param Source|string         $source   Where the value is saved. An attribute name is a value for desktop only.
	 * @param array<string, string> $map      What a saved value is written as, by value. Values not in the list are not written.
	 *
	 * @return Css_Rule
	 */
	public static function value( string $property, $source, array $map = [] ): Css_Rule {
		return new Value( $property, self::source( $source ), $map );
	}

	/**
	 * A color property, with its opacity when the block saves one.
	 *
	 * @since TBD
	 *
	 * @param string      $property    The CSS property.
	 * @param string      $key         The attribute of the color.
	 * @param string|null $opacity_key The attribute of the opacity.
	 * @param string|null $fallback    The color used when only the opacity is saved.
	 * @param string|null $default_color The color used when no color is saved.
	 *
	 * @return Css_Rule
	 */
	public static function color( string $property, string $key, ?string $opacity_key = null, ?string $fallback = null, ?string $default_color = null ): Css_Rule {
		return new Color( $property, $key, $opacity_key, $fallback, $default_color );
	}

	/**
	 * The font family of a font saved in one object, which is a Google font when it says so.
	 *
	 * @since TBD
	 *
	 * @return Css_Rule
	 */
	public static function font_family(): Css_Rule {
		return new Font_Family();
	}

	/**
	 * The font weight of a font saved in one object.
	 *
	 * @since TBD
	 *
	 * @return Css_Rule
	 */
	public static function font_weight(): Css_Rule {
		return new Font_Weight();
	}

	/**
	 * A saved number with its unit.
	 *
	 * @since TBD
	 *
	 * @param string        $property The CSS property.
	 * @param Source|string $source   Where the number is saved.
	 * @param Unit|string   $unit     The unit, or an attribute name for a unit saved in one attribute, in px when it is not saved.
	 * @param bool          $allow_zero Whether zero is a length.
	 *
	 * @return Css_Rule
	 */
	public static function length( string $property, $source, $unit = 'px', bool $allow_zero = false ): Css_Rule {
		return new Length( $property, self::source( $source ), self::unit( $unit ), $allow_zero );
	}

	/**
	 * The four sides of a property, from a saved list of top, right, bottom and left.
	 *
	 * @since TBD
	 *
	 * @param string        $template The CSS property of a side, where `%s` stands for the side, such as `padding-%s`.
	 * @param Source|string $source   Where the list is saved.
	 * @param Unit|string   $unit     The unit, or an attribute name for a unit saved in one attribute, in px when it is not saved.
	 *
	 * @return Css_Rule
	 */
	public static function sides( string $template, $source, $unit = 'px' ): Css_Rule {
		return new Sides( $template, self::source( $source ), self::unit( $unit ) );
	}

	/**
	 * A box shadow saved for each device.
	 *
	 * @since TBD
	 *
	 * @param Source      $source  Where the shadow of each device is saved.
	 * @param string|null $fallback The shadow written when none is saved for desktop.
	 *
	 * @return Css_Rule
	 */
	public static function shadow( Source $source, ?string $fallback = null ): Css_Rule {
		return new Shadow( $source, $fallback );
	}

	/**
	 * A property with a value that never changes.
	 *
	 * @since TBD
	 *
	 * @param string $property The CSS property.
	 * @param string $value    The value.
	 * @param int    $device   The device: 0 for desktop, 1 for tablet and 2 for mobile.
	 *
	 * @return Css_Rule
	 */
	public static function fixed( string $property, string $value, int $device = 0 ): Css_Rule {
		return new Fixed( $property, $value, $device );
	}

	/**
	 * Rules that read from the object an attribute holds, such as `titleFont`.
	 *
	 * @since TBD
	 *
	 * @param string     $key   The attribute.
	 * @param Css_Rule[] $rules The rules.
	 *
	 * @return Css_Rule
	 */
	public static function within( string $key, array $rules ): Css_Rule {
		return new Within( $key, $rules );
	}

	/**
	 * Rules that apply only when a condition is met. The condition reads the same attributes as the rules.
	 *
	 * @since TBD
	 *
	 * @param Condition  $condition The condition.
	 * @param Css_Rule[] $rules     The rules.
	 *
	 * @return Css_Rule
	 */
	public static function when( Condition $condition, array $rules ): Css_Rule {
		return new When( $condition, $rules );
	}

	/**
	 * The properties that go with a saved choice, such as an alignment.
	 *
	 * @since TBD
	 *
	 * @param Source|string                        $source Where the choice is saved.
	 * @param array<string, array<string, string>> $cases  The properties of each choice, by the saved value.
	 * @param array<string, string>                $other  The properties of a saved choice that is not in the list.
	 * @param array<string, string>                $when_empty  The properties of desktop when it has no saved choice.
	 *
	 * @return Css_Rule
	 */
	public static function variants( $source, array $cases, array $other = [], array $when_empty = [] ): Css_Rule {
		return new Variants( self::source( $source ), $cases, $other, $when_empty );
	}

	/**
	 * A helper of the CSS builder that writes a whole kind of rule.
	 *
	 * @since TBD
	 *
	 * @param string            $method    The helper, such as `render_measure_output`.
	 * @param array<int, mixed> $arguments The arguments after the attributes.
	 *
	 * @return Css_Rule
	 */
	public static function helper( string $method, array $arguments = [] ): Css_Rule {
		return new Helper( $method, $arguments );
	}

	/**
	 * A function, for the few rules no other kind fits.
	 *
	 * @since TBD
	 *
	 * @param callable $callback The function. It takes the scope and the writer.
	 *
	 * @return Css_Rule
	 */
	public static function custom( callable $callback ): Css_Rule {
		return new Custom( $callback );
	}

	/**
	 * The rules of a font saved in one object: size, line height, letter spacing, case, family, style and weight.
	 *
	 * Use it in a group that reads from that object. Size and line height are saved for each device, in px when no unit is saved.
	 *
	 * @since TBD
	 *
	 * @return Css_Rule[]
	 */
	public static function font(): array {
		return [
			new Font_Size( Source::indexed( 'size' ), Unit::attribute( 'sizeType', 'px', true ) ),
			new Length( 'line-height', Source::indexed( 'lineHeight' ), Unit::attribute( 'lineType', 'px', true ) ),
			new Length( 'letter-spacing', Source::attribute( 'letterSpacing' ), Unit::fixed( 'px' ) ),
			new Value( 'text-transform', Source::attribute( 'textTransform' ) ),
			new Font_Family(),
			new Value( 'font-style', Source::attribute( 'style' ) ),
			new Font_Weight(),
		];
	}

	/**
	 * The source of a rule, from an attribute name or a source.
	 *
	 * @since TBD
	 *
	 * @param Source|string $source An attribute name, or a source.
	 *
	 * @return Source
	 */
	private static function source( $source ): Source {
		return $source instanceof Source ? $source : Source::attribute( $source );
	}

	/**
	 * The unit of a rule, from an attribute name or a unit.
	 *
	 * @since TBD
	 *
	 * @param Unit|string $unit A unit, or an attribute name that holds it. The unit in px is not saved in an attribute.
	 *
	 * @return Unit
	 */
	private static function unit( $unit ): Unit {
		if ( $unit instanceof Unit ) {
			return $unit;
		}

		return 'px' === $unit ? Unit::fixed( 'px' ) : Unit::attribute( $unit );
	}
}
