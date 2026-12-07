<?php declare( strict_types=1 );
// cspell:ignore advancedbtn palette .

namespace Tests\wpunit\Resources\Design_Tokens\Projection\Preset;

use Generator;
use KadenceWP\KadenceBlocks\Design_Tokens\Database\Token_Store;
use KadenceWP\KadenceBlocks\Design_Tokens\Projection\Preset\Css_Builder;
use KadenceWP\KadenceBlocks\Design_Tokens\Registry\Token_Registry;
use KadenceWP\KadenceBlocks\Design_Tokens\Resolver\Preset_Resolver;
use KadenceWP\KadenceBlocks\Utils\Cast;
use ReflectionProperty;
use Tests\Support\Classes\TestCase;
use KadenceWP\KadenceBlocks\Design_Tokens\Resolver\Effective_Version;

/**
 * Exercises the selectable-preset CSS builder against the real shipped Button preset bindings, so these
 * assertions also guard the Button wiring: the button-specific --global-palette-btn-* slot retargeting, the
 * canonical preset-var definitions for the active library, and the class-less $default rule. Only the active
 * library is emitted — no per-library namespaced vars, no alias layer, no client-side switch selector.
 */
final class Css_BuilderTest extends TestCase {

	private Token_Registry $registry;

	private Preset_Resolver $resolver;

	private Token_Store $store;

	/**
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->registry = $this->container->get( Token_Registry::class );
		$this->resolver = $this->container->get( Preset_Resolver::class );
		$this->store    = $this->container->get( Token_Store::class );
	}

	/**
	 * @return void
	 */
	protected function tearDown(): void {
		// The Preset_Resolver leans on the shared Token_Resolver singleton, whose per-slug memo is not
		// rolled back between tests; clear it so a sibling test's stored overrides cannot leak in.
		$memo = new ReflectionProperty( $this->resolver, 'resolver' );
		$memo->setAccessible( true );
		$token_resolver = $memo->getValue( $this->resolver );

		$resolver_memo = new ReflectionProperty( $token_resolver, 'memo' );
		$resolver_memo->setAccessible( true );
		$resolver_memo->setValue( $token_resolver, [] );

		parent::tearDown();
	}

	/**
	 * Each preset's value lives as a canonical token var that preserves the alias indirection
	 * (var(--kb-token--<semantic>)), so a token edit flows through the chain live and the preset follows the
	 * active library.
	 *
	 * @return void
	 */
	public function testItDefinesThePresetVarsCanonically(): void {
		$this->seedAccentPreset();

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( '--kb-token--preset--kadence-singlebtn--default--button-bg:var(--kb-token--semantic--color--button-bg);', $css );
		$this->assertStringContainsString( '--kb-token--preset--kadence-singlebtn--accent--button-bg:var(--kb-token--semantic--color--button-bg-hover);', $css );
	}

	/**
	 * The collapsed builder emits no per-library namespaced `--kb-token--<library>--preset--*` vars and no
	 * `[data-kb-token-set]` switch selectors — only the active library's canonical preset vars and scoped rules.
	 *
	 * @return void
	 */
	public function testItEmitsNoNamespacedVarsOrSwitchSelectors(): void {
		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringNotContainsString( '--kb-token--default--', $css );
		$this->assertStringNotContainsString( '[data-kb-token-set', $css );
	}

	/**
	 * A named preset retargets the button's own --global-palette-btn-* slots (the vars the button render
	 * path consumes), not the numbered palette, at the canonical preset var.
	 *
	 * @return void
	 */
	public function testItRetargetsButtonSlotsForANamedPreset(): void {
		$this->seedAccentPreset();

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString(
			'.wp-block-kadence-singlebtn.kb-preset--accent{'
				. '--global-palette-btn-bg:var(--kb-token--preset--kadence-singlebtn--accent--button-bg);'
				. '--global-palette-btn:var(--kb-token--preset--kadence-singlebtn--accent--button-text);'
				. '--global-palette-btn-bg-hover:var(--kb-token--preset--kadence-singlebtn--accent--button-bg-hover);'
				. '--global-palette-btn-hover:var(--kb-token--preset--kadence-singlebtn--accent--button-text-hover);'
				. '--kb-btn-radius:var(--kb-token--preset--kadence-singlebtn--accent--button-radius);'
				. '--kb-btn-border-width:var(--kb-token--preset--kadence-singlebtn--accent--button-border-width);'
				. '--kb-btn-border-style:var(--kb-token--preset--kadence-singlebtn--accent--button-border-style);'
				. '--kb-btn-border-color:var(--kb-token--preset--kadence-singlebtn--accent--button-border-color);'
				. '--kb-btn-padding:var(--kb-token--preset--kadence-singlebtn--accent--button-padding);'
				. '--kb-btn-margin:var(--kb-token--preset--kadence-singlebtn--accent--button-margin);}',
			$css
		);
	}

	/**
	 * The $default preset is re-emitted on the class-less block selector, so a button with no preset
	 * selected still shows its preset look. The button color slots are left out of an untouched library
	 * (see the lazy retarget tests below), so the rule starts at the radius.
	 *
	 * @return void
	 */
	public function testItEmitsTheDefaultPresetOnTheBareSelector(): void {
		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString(
			'.wp-block-kadence-singlebtn{'
				. '--kb-btn-radius:var(--kb-token--preset--kadence-singlebtn--default--button-radius);'
				. '--kb-btn-border-width:var(--kb-token--preset--kadence-singlebtn--default--button-border-width);'
				. '--kb-btn-border-style:var(--kb-token--preset--kadence-singlebtn--default--button-border-style);'
				. '--kb-btn-border-color:var(--kb-token--preset--kadence-singlebtn--default--button-border-color);'
				. '--kb-btn-padding:var(--kb-token--preset--kadence-singlebtn--default--button-padding);'
				. '--kb-btn-margin:var(--kb-token--preset--kadence-singlebtn--default--button-margin);}',
			$css
		);
	}

	/**
	 * The class-less $default rule carries no button color retarget while no button color is overridden,
	 * so the theme's :root values reach every button that has no preset selected.
	 *
	 * @return void
	 */
	public function testDefaultEmitsNoColorRetargetUntilAButtonColorIsOverridden(): void {
		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringNotContainsString( '.wp-block-kadence-singlebtn{--global-palette-btn-bg:', $css );
		$this->assertStringContainsString( '.wp-block-kadence-singlebtn{--kb-btn-radius:var(--kb-token--preset--kadence-singlebtn--default--button-radius);', $css );
	}

	/**
	 * Overriding a button color semantic in the store activates exactly that slot's retarget on the
	 * class-less $default rule.
	 *
	 * @dataProvider overriddenColorProvider
	 *
	 * @param string $token    The overridden semantic token id.
	 * @param string $expected The retarget declaration the rule must carry.
	 * @param string $absent   A retarget declaration the rule must still not carry.
	 *
	 * @return void
	 */
	public function testAnOverriddenButtonColorActivatesItsDefaultRetarget( string $token, string $expected, string $absent ): void {
		$parts = explode( '.', $token );
		$this->store->save_document(
			(string) wp_json_encode(
				[
					$parts[0] => [
						$parts[1] => [
							$parts[2] => [
								'$type'  => 'color',
								'$value' => '#00ff00',
							],
						],
					],
				]
			)
		);

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( $expected, $css );
		$this->assertStringNotContainsString( $absent, $css );
	}

	/**
	 * The button color semantics a stored override activates the matching slot retarget for.
	 *
	 * @return Generator
	 */
	public function overriddenColorProvider(): Generator {
		yield 'background' => [
			'token'    => 'semantic.color.button-bg',
			'expected' => '--global-palette-btn-bg:var(--kb-token--preset--kadence-singlebtn--default--button-bg);',
			'absent'   => '--global-palette-btn:var(',
		];
		yield 'text hover' => [
			'token'    => 'semantic.color.button-text-hover',
			'expected' => '--global-palette-btn-hover:var(--kb-token--preset--kadence-singlebtn--default--button-text-hover);',
			'absent'   => '--global-palette-btn-bg:var(',
		];
	}

	/**
	 * A stored value on the primitive behind the button semantic activates the retarget as well, since an
	 * edit anywhere along the alias chain changes what the button renders.
	 *
	 * @return void
	 */
	public function testAnOverriddenPrimitiveBehindTheSemanticActivatesTheRetarget(): void {
		$this->store->save_document(
			'{"primitive":{"color":{"brand":{"button":{"$type":"color","$value":"#00ff00"}}}}}'
		);

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( '.wp-block-kadence-singlebtn{--global-palette-btn-bg:var(--kb-token--preset--kadence-singlebtn--default--button-bg);', $css );
		$this->assertStringNotContainsString( '--global-palette-btn:var(', $css );
	}

	/**
	 * A stored value on the default preset's own color property activates the retarget too, since the
	 * Style Library edits the preset rather than the semantic.
	 *
	 * @return void
	 */
	public function testAStoredDefaultPresetColorActivatesItsRetarget(): void {
		$this->store->save_document(
			'{"$extensions":{"com.kadence.designTokens":{"presets":{"kadence/singlebtn":{'
			. '"default":{"tokens":{"button-text":"#123456"}}}}}}}'
		);

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( '.wp-block-kadence-singlebtn{--global-palette-btn:var(--kb-token--preset--kadence-singlebtn--default--button-text);', $css );
	}

	/**
	 * A preset color stored as a theme color's CSS variable reference is emitted as that reference, so the color
	 * follows the theme.
	 *
	 * @return void
	 */
	public function testAStoredThemeColorReferenceIsEmittedAsIs(): void {
		$this->store->save_document(
			'{"$extensions":{"com.kadence.designTokens":{"presets":{"kadence/singlebtn":{'
			. '"default":{"tokens":{"button-bg":"var(--wp--preset--color--theme-palette1)"}}}}}}}'
		);

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( '--kb-token--preset--kadence-singlebtn--default--button-bg:var(--wp--preset--color--theme-palette1);', $css );
		$this->assertStringContainsString( '.wp-block-kadence-singlebtn{--global-palette-btn-bg:var(--kb-token--preset--kadence-singlebtn--default--button-bg);', $css );
	}

	/**
	 * A button that selected the Default preset by name follows the same activation rule as one that
	 * selected nothing, so both render the theme's own colors on an untouched library.
	 *
	 * @return void
	 */
	public function testTheClassedDefaultRuleIsLazyToo(): void {
		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringNotContainsString( '.wp-block-kadence-singlebtn.kb-preset--default{--global-palette-btn-bg:', $css );
		$this->assertStringContainsString( '.wp-block-kadence-singlebtn.kb-preset--default{--kb-btn-radius:var(--kb-token--preset--kadence-singlebtn--default--button-radius);', $css );
	}

	/**
	 * button-radius is bound with a css_var (no palette slot), so a selected preset sets the --kb-btn-radius
	 * variable the button's border-radius reads — via the scoped rule and a per-preset canonical var — so the
	 * radius can vary per preset rather than being dropped.
	 *
	 * @return void
	 */
	public function testItProjectsACssVarBindingToItsVariable(): void {
		$this->seedAccentPreset();

		$css = $this->builder( $this->registry )->css( 'default' );

		// The scoped rule points --kb-btn-radius at the per-preset var.
		$this->assertStringContainsString(
			'--kb-btn-radius:var(--kb-token--preset--kadence-singlebtn--accent--button-radius);',
			$css
		);
		// The canonical block defines that per-preset var.
		$this->assertStringContainsString(
			'--kb-token--preset--kadence-singlebtn--accent--button-radius:',
			$css
		);
	}

	/**
	 * A named heading preset that sets color, font size and weight renders them outright. The Default
	 * preset leaves all three to the theme, so the block-default layer emits no declaration that would consume the
	 * preset's var retarget; the scoped rule here supplies the declaration itself, weighted one class so
	 * it outranks a theme's element rule and yields to the block's per-instance rule.
	 *
	 * @return void
	 */
	public function testANamedPresetDeclaresAPropertyTheDefaultLeavesUnset(): void {
		$this->seedDisplayHeadingPreset();

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString(
			':where(.wp-block-kadence-advancedheading).kb-preset--display{'
				. 'color:var(--kb-token--preset--kadence-advancedheading--display--color);'
				. 'font-size:var(--kb-token--preset--kadence-advancedheading--display--fontSize);'
				. 'font-weight:var(--kb-token--preset--kadence-advancedheading--display--fontWeight);}',
			$css
		);

		// The var retarget is still there — a Default that later sets font size consumes it through the
		// block-default declaration, and the two paths must agree.
		$this->assertStringContainsString(
			'--kb-heading-font-size:var(--kb-token--preset--kadence-advancedheading--display--fontSize);',
			$css
		);
	}

	/**
	 * A property the Default overrides is consumed by the block-default layer's declaration, so the gap rule
	 * carries nothing for it: background stays a var retarget only, while color, which the Default leaves
	 * unset, is declared outright.
	 *
	 * @return void
	 */
	public function testTheGapRuleSkipsAPropertyTheDefaultOverrides(): void {
		$this->seedDisplayPresetWithDefaultTokens( [ 'background' => '{semantic.color.heading-bg}' ] );

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( 'kb-preset--display{color:var(--kb-token--preset--kadence-advancedheading--display--color);}', $css );
		$this->assertStringNotContainsString( 'background-color:var(--kb-token--preset--kadence-advancedheading--display--background)', $css );
	}

	/**
	 * A property the Default never overrode is not declared by the block-default layer, so nothing would read
	 * a named preset's var retarget for it; the gap rule declares it outright, alongside color.
	 *
	 * @return void
	 */
	public function testTheGapRuleDeclaresAPropertyTheUntouchedDefaultLeavesOut(): void {
		$this->seedDisplayPresetWithDefaultTokens( [] );

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( 'color:var(--kb-token--preset--kadence-advancedheading--display--color)', $css );
		$this->assertStringContainsString( 'background-color:var(--kb-token--preset--kadence-advancedheading--display--background)', $css );
	}

	/**
	 * A named preset property the Default leaves unset, set only at a breakpoint, carries its gap rule
	 * inside that breakpoint's media block and not in the flat layer: the flat rule would read a var
	 * nothing declares at desktop and compute the property to `unset`, wiping the theme's own size.
	 *
	 * @return void
	 */
	public function testABaseLessGapPropertyDeclaresItsRuleOnlyInsideTheMediaBlock(): void {
		$this->seedDisplayHeadingPreset(
			[
				'$value'      => null,
				'$extensions' => [
					'com.kadence.designTokens' => [
						'responsive' => [ 'tablet' => '{semantic.font-size.heading}' ],
					],
				],
			]
		);

		$css  = $this->builder( $this->registry )->css( 'default', $this->breakpoints() );
		$var  = '--kb-token--preset--kadence-advancedheading--display--fontSize';
		$rule = ':where(.wp-block-kadence-advancedheading).kb-preset--display{font-size:var(' . $var . ');}';

		// The flat gap rule carries only the color and weight, which have a desktop base; the retarget for the
		// size is still there (a custom property is inert until something reads it).
		$this->assertStringContainsString(
			':where(.wp-block-kadence-advancedheading).kb-preset--display{color:var(--kb-token--preset--kadence-advancedheading--display--color);font-weight:var(--kb-token--preset--kadence-advancedheading--display--fontWeight);}',
			explode( '@media', $css, 2 )[0]
		);
		$this->assertStringContainsString(
			'@media all and (max-width: 1024px){:root,:root:where(.kb-tokens){'
			. $var . ':var(--kb-token--semantic--font-size--heading);}'
			. $rule . '}',
			$css
		);
	}

	/**
	 * The Default preset itself gets no gap rule: whatever it resolves, the block-default layer already
	 * declares, and whatever it leaves unset belongs to the theme.
	 *
	 * @return void
	 */
	public function testTheDefaultPresetGetsNoGapRule(): void {
		$this->seedDisplayHeadingPreset();

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringNotContainsString( ':where(.wp-block-kadence-advancedheading).kb-preset--default{', $css );
	}

	/**
	 * In the editor the block's `.wp-block-*` class sits on the useBlockProps() wrapper, not on the heading
	 * element, so the gap rule is re-targeted at the element the block's `editor_selector` names, under
	 * `.editor-styles-wrapper` so it still outranks the theme's `h2` there.
	 *
	 * @return void
	 */
	public function testTheEditorGapRuleLandsOnTheEditorSelector(): void {
		$this->seedDisplayHeadingPreset();

		$css = $this->builder( $this->registry )->editor_css( 'default' );

		$this->assertStringContainsString(
			'.editor-styles-wrapper :where(.wp-block-kadence-advancedheading.kb-preset--display) .kadence-advancedheading-text{'
				. 'color:var(--kb-token--preset--kadence-advancedheading--display--color);'
				. 'font-size:var(--kb-token--preset--kadence-advancedheading--display--fontSize);'
				. 'font-weight:var(--kb-token--preset--kadence-advancedheading--display--fontWeight);}',
			$css
		);
		$this->assertStringNotContainsString( ':where(.wp-block-kadence-advancedheading).kb-preset--display{', $css );
	}

	/**
	 * A gap-rule property whose binding paints a descendant lands on that descendant: the suffix follows
	 * the scope, and a property bound to the block root keeps its own rule.
	 *
	 * @return void
	 */
	public function testTheGapRuleHonorsABindingsDescendantSelector(): void {
		$this->seedDescendantPresets();

		$css = $this->builder( $this->descendantRegistry() )->css( 'default' );

		$this->assertStringContainsString(
			':where(.wp-block-kadence-descendant-fixture).kb-preset--framed img{'
				. 'border-radius:var(--kb-token--preset--kadence-descendant-fixture--framed--border-radius);}',
			$css
		);
		// The block-root property the Default leaves unset keeps its own rule, un-suffixed.
		$this->assertStringContainsString(
			':where(.wp-block-kadence-descendant-fixture).kb-preset--framed{'
				. 'outline-color:var(--kb-token--preset--kadence-descendant-fixture--framed--outline);}',
			$css
		);
	}

	/**
	 * The editor build reads the binding's `editor_css_selector`, so a block whose canvas markup paints a
	 * different descendant than its saved markup still previews the preset's value on the right element.
	 *
	 * @return void
	 */
	public function testTheEditorGapRuleHonorsTheEditorDescendantSelector(): void {
		$this->seedDescendantPresets();

		$css = $this->builder( $this->descendantRegistry() )->editor_css( 'default' );

		$this->assertStringContainsString(
			':where(.wp-block-kadence-descendant-fixture).kb-preset--framed *.kb-fixture-media{'
				. 'border-radius:var(--kb-token--preset--kadence-descendant-fixture--framed--border-radius);}',
			$css
		);
		$this->assertStringNotContainsString( '.kb-preset--framed img{', $css );
	}

	/**
	 * A block whose Default defines every property a named preset sets (the Button's accent) emits no gap
	 * rule at all, so every other block's projected CSS is unchanged by the gap layer.
	 *
	 * @return void
	 */
	public function testABlockWhoseDefaultCoversThePresetEmitsNoGapRule(): void {
		$this->seedAccentPreset();

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringNotContainsString( ':where(.wp-block-kadence-singlebtn)', $css );
	}

	/**
	 * A preset that exists only in a NON-active library (a user-created preset on the "dark" library) is not emitted
	 * while "default" is active: only the active library's presets reach output.
	 *
	 * @return void
	 */
	public function testItEmitsOnlyTheActiveLibraryPresets(): void {
		$this->seedDarkPreset();

		// Default is active, so the dark-only "midnight" preset contributes nothing.
		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringNotContainsString( '.kb-preset--midnight{', $css );
		$this->assertStringNotContainsString( '--kb-token--preset--kadence-singlebtn--midnight--', $css );
	}

	/**
	 * With no preset bindings registered, the builder emits nothing.
	 *
	 * @return void
	 */
	public function testItIsEmptyWhenNoPresetBindingsAreRegistered(): void {
		$this->assertSame( '', $this->builder( new Token_Registry() )->css( 'default' ) );
	}

	/**
	 * A registered binding for a block the baseline has no presets for contributes nothing, rather than
	 * failing the whole build.
	 *
	 * @return void
	 */
	public function testItSkipsABlockWhoseDocumentDefinesNoPresets(): void {
		$registry = new Token_Registry();
		$registry->register_preset_bindings(
			[
				'block'    => 'kadence/not-in-baseline',
				'bindings' => [ 'button-bg' => [ 'kadence_slot' => 'palette1' ] ],
			]
		);

		$this->assertSame( '', $this->builder( $registry )->css( 'default' ) );
	}

	/**
	 * A class-painted preset resets every variable it could retarget but does not override, so the stylesheet
	 * that paints the class reads the theme's :root values (or its own fallbacks) again.
	 *
	 * @return void
	 */
	public function testAClassPresetResetsTheVariablesItDoesNotOverride(): void {
		// Pins the declaration order on purpose: it is the binding order in declarations.php, and a reorder
		// there should be a deliberate change that updates this string.
		$this->seedClassPreset( [] );

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( '.wp-block-kadence-singlebtn.kb-preset--theme-base{--global-palette-btn-bg:unset;--global-palette-btn:unset;--global-palette-btn-bg-hover:unset;--global-palette-btn-hover:unset;--kb-btn-radius:unset;--kb-btn-padding:unset;--kb-btn-margin:unset;--kb-btn-border-width:unset;--kb-btn-border-style:unset;--kb-btn-border-color:unset;--kb-btn-shadow:unset;--kb-btn-shadow-hover:unset;}', $css );
		$this->assertStringNotContainsString( '.wp-block-kadence-singlebtn.kb-preset--theme-base{--global-palette-btn-bg:var(', $css );
		$this->assertStringNotContainsString( ':where(.wp-block-kadence-singlebtn.kb-preset--theme-base)', $css );
	}

	/**
	 * A class-painted preset's overridden property is a real declaration under a scope that beats the
	 * theme's strongest button rule and ties the block's own per-instance rule.
	 *
	 * @return void
	 */
	public function testAClassPresetOverrideIsADirectDeclaration(): void {
		$this->seedClassPreset(
			[
				'button-radius' => '12px',
				'button-bg'     => '#112233',
			]
		);

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( ':where(.wp-block-kadence-singlebtn.kb-preset--theme-base).kb-button.kb-button.kb-button{background:var(--kb-token--preset--kadence-singlebtn--theme-base--button-bg);border-radius:var(--kb-token--preset--kadence-singlebtn--theme-base--button-radius);}', $css );

		$reset = $this->resetRule( $css, 'theme-base' );

		$this->assertStringNotContainsString( '--kb-btn-radius:unset', $reset );
		$this->assertStringNotContainsString( '--global-palette-btn-bg:unset', $reset );
		$this->assertStringContainsString( '--kb-btn-padding:unset', $reset );
	}

	/**
	 * Every shape property a class preset can store becomes a direct declaration of its own CSS property,
	 * and its variable is no longer reset.
	 *
	 * @dataProvider shapeOverrideProvider
	 *
	 * @param string $property    The preset property.
	 * @param mixed  $value       The stored override.
	 * @param string $declaration The declaration the direct rule must carry.
	 * @param string $reset       The reset the rule must no longer carry.
	 *
	 * @return void
	 */
	public function testEveryShapeOverrideIsADirectDeclaration( string $property, $value, string $declaration, string $reset ): void {
		$this->seedClassPreset( [ $property => $value ] );

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( ':where(.wp-block-kadence-singlebtn.kb-preset--theme-base).kb-button.kb-button.kb-button{' . $declaration . ';}', $css );
		$this->assertStringNotContainsString( $reset, $this->resetRule( $css, 'theme-base' ) );
	}

	/**
	 * @return Generator
	 */
	public function shapeOverrideProvider(): Generator {
		$var = static function ( string $property ): string {
			return 'var(--kb-token--preset--kadence-singlebtn--theme-base--' . $property . ')';
		};

		yield 'padding' => [
			'property'    => 'button-padding',
			'value'       => [ '4px', '40px', '4px', '40px' ],
			'declaration' => 'padding:' . $var( 'button-padding' ),
			'reset'       => '--kb-btn-padding:unset',
		];
		yield 'margin' => [
			'property'    => 'button-margin',
			'value'       => [ '0', '8px', '0', '8px' ],
			'declaration' => 'margin:' . $var( 'button-margin' ),
			'reset'       => '--kb-btn-margin:unset',
		];
		yield 'border width' => [
			'property'    => 'button-border-width',
			'value'       => [ '3px', '3px', '3px', '3px' ],
			'declaration' => 'border-width:' . $var( 'button-border-width' ),
			'reset'       => '--kb-btn-border-width:unset',
		];
		yield 'border style' => [
			'property'    => 'button-border-style',
			'value'       => 'dashed',
			'declaration' => 'border-style:' . $var( 'button-border-style' ),
			'reset'       => '--kb-btn-border-style:unset',
		];
		yield 'border color' => [
			'property'    => 'button-border-color',
			'value'       => '#112233',
			'declaration' => 'border-color:' . $var( 'button-border-color' ),
			'reset'       => '--kb-btn-border-color:unset',
		];
		yield 'shadow' => [
			'property'    => 'button-shadow',
			'value'       => [
				'color'   => '#000000',
				'offsetX' => '0px',
				'offsetY' => '4px',
				'blur'    => '8px',
				'spread'  => '0px',
				'inset'   => false,
			],
			'declaration' => 'box-shadow:' . $var( 'button-shadow' ),
			'reset'       => '--kb-btn-shadow:unset',
		];
	}

	/**
	 * A stored hover shadow lands on the hover/focus state rule.
	 *
	 * @return void
	 */
	public function testAClassPresetHoverShadowOverrideUsesTheHoverState(): void {
		$this->seedClassPreset(
			[
				'button-shadow-hover' => [
					'color'   => '#000000',
					'offsetX' => '0px',
					'offsetY' => '4px',
					'blur'    => '8px',
					'spread'  => '0px',
					'inset'   => false,
				],
			]
		);

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( ':where(.wp-block-kadence-singlebtn.kb-preset--theme-base).kb-button.kb-button.kb-button:hover,:where(.wp-block-kadence-singlebtn.kb-preset--theme-base).kb-button.kb-button.kb-button:focus{box-shadow:var(--kb-token--preset--kadence-singlebtn--theme-base--button-shadow-hover);}', $css );
		$this->assertStringNotContainsString( '--kb-btn-shadow-hover:unset', $this->resetRule( $css, 'theme-base' ) );
	}

	/**
	 * A class-painted preset's overridden hover color lands on the hover/focus state rule at the button's
	 * hover weight, one above the per-instance resting rule, so a block with only a resting value of its
	 * own still takes the preset's hover.
	 *
	 * @return void
	 */
	public function testAClassPresetHoverOverrideUsesTheHoverState(): void {
		$this->seedClassPreset( [ 'button-bg-hover' => '#445566' ] );

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( ':where(.wp-block-kadence-singlebtn.kb-preset--theme-base).kb-button.kb-button.kb-button:hover,:where(.wp-block-kadence-singlebtn.kb-preset--theme-base).kb-button.kb-button.kb-button:focus{background:var(--kb-token--preset--kadence-singlebtn--theme-base--button-bg-hover);}', $css );
		$this->assertStringNotContainsString( '.kb-button.kb-button.kb-button{background', $css );
	}

	/**
	 * A class-painted preset's hover border override is emitted at the raised theme states on both
	 * surfaces, never at the two-class editor state the value-preset state rule uses.
	 *
	 * @return void
	 */
	public function testAClassPresetHoverBorderOverrideUsesTheRaisedEditorState(): void {
		$this->seedClassPreset( [ 'button-border-hover-color' => '#445566' ] );

		$front  = $this->builder( $this->registry )->css( 'default' );
		$editor = $this->builder( $this->registry )->editor_css( 'default' );

		$this->assertStringContainsString( ':where(.wp-block-kadence-singlebtn.kb-preset--theme-base).kb-button.kb-button.kb-button:hover,:where(.wp-block-kadence-singlebtn.kb-preset--theme-base).kb-button.kb-button.kb-button:focus{border-color:var(--kb-token--preset--kadence-singlebtn--theme-base--button-border-hover-color);}', $front );
		$this->assertStringContainsString( '.editor-styles-wrapper :where(.wp-block-kadence-singlebtn.kb-preset--theme-base) *.kt-button.kt-button.kt-button.kt-button:hover,.editor-styles-wrapper :where(.wp-block-kadence-singlebtn.kb-preset--theme-base) *.kt-button.kt-button.kt-button.kt-button:focus{border-color:var(--kb-token--preset--kadence-singlebtn--theme-base--button-border-hover-color);}', $editor );
		$this->assertStringNotContainsString( '*.kt-button.kt-button:hover', $editor );
	}

	/**
	 * In the editor a class preset's override is a descendant rule under the editor root, one class heavier
	 * than the theme's strongest (outline) editor rule and tied with the block's own raised per-instance rule,
	 * which prints later and so wins.
	 *
	 * @return void
	 */
	public function testAClassPresetOverrideTargetsTheEditorButtonAsADescendant(): void {
		$this->seedClassPreset(
			[
				'button-radius'   => '12px',
				'button-bg-hover' => '#445566',
			]
		);

		$css = $this->builder( $this->registry )->editor_css( 'default' );

		$this->assertStringContainsString( '.editor-styles-wrapper :where(.wp-block-kadence-singlebtn.kb-preset--theme-base) .kt-button.kt-button.kt-button.kt-button{border-radius:var(--kb-token--preset--kadence-singlebtn--theme-base--button-radius);}', $css );
		$this->assertStringContainsString( '.editor-styles-wrapper :where(.wp-block-kadence-singlebtn.kb-preset--theme-base) *.kt-button.kt-button.kt-button.kt-button:hover,.editor-styles-wrapper :where(.wp-block-kadence-singlebtn.kb-preset--theme-base) *.kt-button.kt-button.kt-button.kt-button:focus{background:var(--kb-token--preset--kadence-singlebtn--theme-base--button-bg-hover);}', $css );
	}

	/**
	 * A class preset's resting override never rises above the block's own per-instance weight: exactly
	 * three button classes on the front end and, under the editor root, four in the editor.
	 *
	 * @return void
	 */
	public function testABlockRestingValueOutranksAClassPresetRestingOverride(): void {
		$this->seedClassPreset( [ 'button-bg' => '#112233' ] );

		$front  = $this->builder( $this->registry )->css( 'default' );
		$editor = $this->builder( $this->registry )->editor_css( 'default' );

		$this->assertStringContainsString( ':where(.wp-block-kadence-singlebtn.kb-preset--theme-base).kb-button.kb-button.kb-button{', $front );
		$this->assertStringNotContainsString( '.kb-button.kb-button.kb-button.kb-button{', $front );
		$this->assertStringContainsString( '.editor-styles-wrapper :where(.wp-block-kadence-singlebtn.kb-preset--theme-base) .kt-button.kt-button.kt-button.kt-button{', $editor );
		$this->assertStringNotContainsString( '.kt-button.kt-button.kt-button.kt-button.kt-button{', $editor );
	}

	/**
	 * A class preset's overrides still define their canonical preset vars, and no gap or value-preset state
	 * rule is emitted for them.
	 *
	 * @return void
	 */
	public function testAClassPresetOverrideDefinesItsPresetVarAndNoOtherRule(): void {
		$this->seedClassPreset( [ 'button-border-hover-color' => '#445566' ] );

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( '--kb-token--preset--kadence-singlebtn--theme-base--button-border-hover-color:#445566;', $css );
		$this->assertStringNotContainsString( ':where(.wp-block-kadence-singlebtn).kb-preset--theme-base', $css );
		$this->assertSame( 1, substr_count( $css, 'border-color:var(--kb-token--preset--kadence-singlebtn--theme-base--button-border-hover-color)' ) );
	}

	/**
	 * The shipped outline preset emits nothing but resets: its stylesheet paints it from the theme's own
	 * variables, exactly as the outline mode always rendered.
	 *
	 * @return void
	 */
	public function testTheShippedOutlinePresetOnlyResets(): void {
		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( '.wp-block-kadence-singlebtn.kb-preset--outline{--global-palette-btn-bg:unset;--global-palette-btn:unset;--global-palette-btn-bg-hover:unset;--global-palette-btn-hover:unset;--kb-btn-radius:unset;', $css );
		$this->assertStringNotContainsString( 'kb-preset--outline{--global-palette-btn-bg:var(', $css );
		$this->assertStringNotContainsString( ':where(.wp-block-kadence-singlebtn.kb-preset--outline)', $css );
		$this->assertStringNotContainsString( '--kb-token--preset--kadence-singlebtn--outline--', $css );
		$this->assertStringNotContainsString( '.wp-block-button', $css );
	}

	/**
	 * A stored override on the shipped outline preset becomes a direct declaration, and only that one.
	 *
	 * @return void
	 */
	public function testAStoredOutlineOverrideIsTheOnlyDirectDeclaration(): void {
		$this->store->save_document(
			'{"$extensions":{"com.kadence.designTokens":{"presets":{"kadence/singlebtn":{'
			. '"outline":{"tokens":{"button-text":"#112233"}}}}}}}'
		);

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( ':where(.wp-block-kadence-singlebtn.kb-preset--outline).kb-button.kb-button.kb-button{color:var(--kb-token--preset--kadence-singlebtn--outline--button-text);}', $css );

		$reset = $this->resetRule( $css, 'outline' );

		$this->assertStringNotContainsString( '--global-palette-btn:unset', $reset );
		$this->assertStringContainsString( '--global-palette-btn-bg:unset', $reset );
		$this->assertSame( 1, substr_count( $css, ':where(.wp-block-kadence-singlebtn.kb-preset--outline)' ) );
	}

	/**
	 * The class-painted preset's own reset rule, so an assertion about its resets cannot match another
	 * class preset's rule (the shipped outline resets the same variables).
	 *
	 * @param string $css    The built CSS.
	 * @param string $preset The class preset slug.
	 *
	 * @return string The `.wp-block-kadence-singlebtn.kb-preset--<preset>{...}` rule, or '' when absent.
	 */
	private function resetRule( string $css, string $preset ): string {
		preg_match( '/\.wp-block-kadence-singlebtn\.kb-preset--' . preg_quote( $preset, '/' ) . '\{[^}]*\}/', $css, $match );

		return $match[0] ?? '';
	}

	/**
	 * Store overrides for the theme-base preset the theme discovery adds to the baseline. Only the tokens
	 * are stored: the classes come from the decorated baseline, so the assertions prove the decorator's
	 * node rather than a stored copy of it.
	 *
	 * @param array<string, mixed> $tokens The overridden property => value map.
	 *
	 * @return void
	 */
	private function seedClassPreset( array $tokens ): void {
		$this->store->save_document(
			(string) wp_json_encode(
				[
					'$extensions' => [
						'com.kadence.designTokens' => [
							'presets' => [
								'kadence/singlebtn' => [
									'theme-base' => [
										'tokens' => $tokens,
									],
								],
							],
						],
					],
				]
			)
		);
	}

	/**
	 * A binding declaring a `css_state` is emitted as a real declaration scoped to the preset class plus the
	 * state suffix, rather than as a custom-property retarget on the block root.
	 *
	 * @return void
	 */
	public function testItEmitsAStateRuleForAStateBinding(): void {
		$this->seedStatePresets();

		$css = $this->builder( $this->stateRegistry() )->css( 'default' );

		$this->assertStringContainsString(
			':where(.wp-block-kadence-state-fixture.kb-preset--flare):hover *.kb-svg-icon-wrap'
				. '{color:var(--kb-token--preset--kadence-state-fixture--flare--color-hover);}',
			$css
		);
	}

	/**
	 * A state binding never reaches the block-root retarget layer: it has no variable of the block's own to
	 * point at, so nothing about it appears inside the `.kb-preset--<preset>` rule itself.
	 *
	 * @return void
	 */
	public function testAStateBindingIsNotEmittedAsAVarRetarget(): void {
		$this->seedStatePresets();

		$css = $this->builder( $this->stateRegistry() )->css( 'default' );

		$this->assertStringContainsString(
			'.wp-block-kadence-state-fixture.kb-preset--flare{'
				. '--kb-icon-color:var(--kb-token--preset--kadence-state-fixture--flare--color);}',
			$css
		);
		$this->assertStringNotContainsString( '--kb-icon-color-hover', $css );
	}

	/**
	 * The `$default` preset's state rule carries no preset class, so a block with no preset selected still
	 * shows its default preset's state — the same treatment the retarget layer gives the `$default`.
	 *
	 * @return void
	 */
	public function testTheDefaultPresetsStateRuleIsClassLess(): void {
		$this->seedStatePresets();

		$css = $this->builder( $this->stateRegistry() )->css( 'default' );

		$this->assertStringContainsString(
			':where(.wp-block-kadence-state-fixture:not([class*="kb-preset--"])):hover *.kb-svg-icon-wrap'
				. '{color:var(--kb-token--preset--kadence-state-fixture--glow--color-hover);}',
			$css
		);
	}

	/**
	 * The editor build re-scopes a state rule to the binding's `editor_css_state`, so a block whose canvas
	 * markup paints a different element than its saved markup still previews the state.
	 *
	 * @return void
	 */
	public function testTheEditorBuildUsesTheEditorStateSelector(): void {
		$this->seedStatePresets();

		$css = $this->builder( $this->stateRegistry() )->editor_css( 'default' );

		$this->assertStringContainsString(
			':where(.wp-block-kadence-state-fixture.kb-preset--flare):hover *.kt-svg-icon'
				. '{color:var(--kb-token--preset--kadence-state-fixture--flare--color-hover);}',
			$css
		);
		$this->assertStringNotContainsString( ':hover *.kb-svg-icon-wrap', $css );
	}

	/**
	 * A state property's value still lives in the canonical `:root` preset var the state rule references, so
	 * it keeps its alias indirection and follows the active library exactly as every other property does.
	 *
	 * @return void
	 */
	public function testAStateBindingStillDefinesItsCanonicalPresetVar(): void {
		$this->seedStatePresets();

		$css = $this->builder( $this->stateRegistry() )->css( 'default' );

		$this->assertStringContainsString(
			'--kb-token--preset--kadence-state-fixture--flare--color-hover:var(--kb-token--semantic--color--link);',
			$css
		);
	}

	/**
	 * A `css_state` naming several states, comma separated, scopes EACH part by the block and preset. Left
	 * undistributed, a selector list would apply its leading compound to the first part only, so every part
	 * after it would match the whole document.
	 *
	 * @return void
	 */
	public function testItScopesEveryPartOfAMultiStateSelector(): void {
		$this->seedStatePresets();

		$registry = new Token_Registry();
		$registry->register_preset_bindings(
			[
				'block'    => 'kadence/state-fixture',
				'bindings' => [
					'color-hover' => [
						'token'     => 'semantic.color.icon',
						'css_prop'  => 'color',
						'css_state' => '*.kb-button:hover,*.kb-button:focus',
					],
				],
			]
		);

		$this->assertStringContainsString(
			':where(.wp-block-kadence-state-fixture.kb-preset--flare) *.kb-button:hover,'
				. ':where(.wp-block-kadence-state-fixture.kb-preset--flare) *.kb-button:focus'
				. '{color:var(--kb-token--preset--kadence-state-fixture--flare--color-hover);}',
			$this->builder( $registry )->css( 'default' )
		);
	}

	/**
	 * A `css_state` written the SCSS way, `&:hover`, attaches to the block selector. Passed through as
	 * written it would emit `.wp-block-…&:hover`, which is not a selector at all — the browser would drop
	 * the rule and the binding would silently do nothing.
	 *
	 * @return void
	 */
	public function testItExpandsALeadingAmpersandOntoTheBlockSelector(): void {
		$this->seedStatePresets();

		$this->assertStringContainsString(
			':where(.wp-block-kadence-state-fixture.kb-preset--flare):hover'
				. '{color:var(--kb-token--preset--kadence-state-fixture--flare--color-hover);}',
			$this->builder( $this->stateRegistry( '&:hover' ) )->css( 'default' )
		);
	}

	/**
	 * The space after a leading `&` carries the same meaning it does in SCSS: `& .child` descends rather
	 * than attaching, so the combinator survives the expansion.
	 *
	 * @return void
	 */
	public function testALeadingAmpersandKeepsItsDescendantCombinator(): void {
		$this->seedStatePresets();

		$this->assertStringContainsString(
			':where(.wp-block-kadence-state-fixture.kb-preset--flare) .kb-svg-icon-wrap:hover'
				. '{color:var(--kb-token--preset--kadence-state-fixture--flare--color-hover);}',
			$this->builder( $this->stateRegistry( '& .kb-svg-icon-wrap:hover' ) )->css( 'default' )
		);
	}

	/**
	 * A state binding that names no `css_prop` has no declaration to emit — the state rule IS that
	 * declaration — so it contributes nothing rather than an empty rule.
	 *
	 * @return void
	 */
	public function testAStateBindingWithoutACssPropContributesNothing(): void {
		$this->seedStatePresets();

		$registry = new Token_Registry();
		$registry->register_preset_bindings(
			[
				'block'    => 'kadence/state-fixture',
				'bindings' => [
					'color-hover' => [
						'token'     => 'semantic.color.icon',
						'css_state' => ':hover *.kb-svg-icon-wrap',
					],
				],
			]
		);

		$this->assertSame( '', $this->builder( $registry )->css( 'default' ) );
	}

	/**
	 * Build the CSS builder with a given registry and the real (baseline-backed) preset resolver.
	 *
	 * @param Token_Registry $registry The registry to build from.
	 *
	 * @return Css_Builder
	 */
	private function builder( Token_Registry $registry ): Css_Builder {
		return new Css_Builder( $registry, $this->resolver, $this->container->get( Effective_Version::class ) );
	}

	/**
	 * A preset property that varies by breakpoint redeclares its preset var inside that breakpoint's
	 * @media block. The block-level slot bridge is untouched — it already points at the preset var, so
	 * overriding the var is enough for the breakpoint to take effect.
	 *
	 * @return void
	 */
	public function testItRedeclaresAPresetVarInsideItsBreakpointMediaBlock(): void {
		$this->seedResponsivePreset();

		$css = $this->builder( $this->registry )->css( 'default', $this->breakpoints() );

		$this->assertStringContainsString(
			'@media all and (max-width: 767px){:root,:root:where(.kb-tokens){--kb-token--preset--kadence-singlebtn--hero--button-radius:2px;}}',
			$css
		);
		// The base value still lives in the flat, non-media declaration.
		$this->assertStringContainsString( '--kb-token--preset--kadence-singlebtn--hero--button-radius:8px;', $css );
	}

	/**
	 * An aliased override keeps its var() indirection inside the media block, so a token edit still reaches
	 * that breakpoint live.
	 *
	 * @return void
	 */
	public function testAnAliasedOverrideKeepsItsVarIndirectionInTheMediaBlock(): void {
		$this->seedResponsivePreset( [ 'tablet' => '{semantic.radius.control}' ] );

		$css = $this->builder( $this->registry )->css( 'default', $this->breakpoints() );

		$this->assertStringContainsString(
			'@media all and (max-width: 1024px){:root,:root:where(.kb-tokens){--kb-token--preset--kadence-singlebtn--hero--button-radius:var(--kb-token--semantic--radius--control);}}',
			$css
		);
	}

	/**
	 * A property whose desktop base is unset emits no flat `:root` declaration, keeps the block-level
	 * retarget (undefined at desktop, so every `var(--kb-btn-radius, fallback)` takes its fallback), and
	 * still redeclares the preset var inside the breakpoint media block.
	 *
	 * @return void
	 */
	public function testAnUnsetBaseEmitsOnlyTheBreakpointRedeclaration(): void {
		$this->seedResponsivePreset( [ 'tablet' => '{semantic.radius.control}' ], null );

		$css = $this->builder( $this->registry )->css( 'default', $this->breakpoints() );

		// Everything before the first media block is the flat layer; the hero var must not be declared there.
		$flat = explode( '@media', $css, 2 )[0];

		$this->assertStringNotContainsString( '--kb-token--preset--kadence-singlebtn--hero--button-radius:', $flat );
		$this->assertStringContainsString(
			'.wp-block-kadence-singlebtn.kb-preset--hero{',
			$css
		);
		$this->assertStringContainsString(
			'--kb-btn-radius:var(--kb-token--preset--kadence-singlebtn--hero--button-radius);',
			$css
		);
		$this->assertStringContainsString(
			'@media all and (max-width: 1024px){:root,:root:where(.kb-tokens){--kb-token--preset--kadence-singlebtn--hero--button-radius:var(--kb-token--semantic--radius--control);}}',
			$css
		);
	}

	/**
	 * A per-corner override under an unset base declares the composed var inside the media block itself,
	 * each corner reading its own slot var with the binding's token var as the fallback — there is no
	 * desktop composed var for the slot vars to feed, so a gap corner falls back to the token rather
	 * than to nothing.
	 *
	 * @return void
	 */
	public function testAPerCornerOverrideUnderAnUnsetBaseComposesItsVarInsideTheMediaBlock(): void {
		$this->seedResponsivePreset( [ 'tablet' => [ '4px', '', '4px', '' ] ], null );

		$css = $this->builder( $this->tokenRadiusRegistry() )->css( 'default', $this->breakpoints() );

		$var      = '--kb-token--preset--kadence-singlebtn--hero--button-radius';
		$fallback = 'var(--kb-token--semantic--radius--control)';

		$this->assertStringContainsString(
			'@media all and (max-width: 1024px){:root,:root:where(.kb-tokens){'
			. $var . '--top:4px;' . $var . '--bottom:4px;'
			. $var . ':var(' . $var . '--top,' . $fallback . ') var(' . $var . '--right,' . $fallback . ') var(' . $var . '--bottom,' . $fallback . ') var(' . $var . '--left,' . $fallback . ');'
			. '}}',
			$css
		);
	}

	/**
	 * A per-corner override under an unset base with an inline-only binding has no token var to fill a
	 * gap corner with, so a sparse override redeclares only the touched slot vars and leaves the
	 * composed var undefined at that breakpoint too.
	 *
	 * @return void
	 */
	public function testASparsePerCornerOverrideUnderAnUnsetBaseWithoutATokenLeavesTheComposedVarUndefined(): void {
		$this->seedResponsivePreset( [ 'tablet' => [ '4px', '', '4px', '' ] ], null );

		$css = $this->builder( $this->registry )->css( 'default', $this->breakpoints() );

		$var = '--kb-token--preset--kadence-singlebtn--hero--button-radius';

		$this->assertStringContainsString(
			'@media all and (max-width: 1024px){:root,:root:where(.kb-tokens){' . $var . '--top:4px;' . $var . '--bottom:4px;}}',
			$css
		);
		$this->assertStringNotContainsString( $var . ':var(', $css );
	}

	/**
	 * A per-corner override under an unset base with an inline-only binding still composes its var inside
	 * the media block when every corner is set — no corner needs a fallback, so each reads its slot var
	 * bare — and the block-level retarget then has a defined var to consume at that breakpoint.
	 *
	 * @return void
	 */
	public function testAFullPerCornerOverrideUnderAnUnsetBaseWithoutATokenComposesItsVarInsideTheMediaBlock(): void {
		$this->seedResponsivePreset( [ 'tablet' => [ '8px', '4px', '8px', '4px' ] ], null );

		$css = $this->builder( $this->registry )->css( 'default', $this->breakpoints() );

		$var = '--kb-token--preset--kadence-singlebtn--hero--button-radius';

		$this->assertStringContainsString(
			'@media all and (max-width: 1024px){:root,:root:where(.kb-tokens){'
			. $var . '--top:8px;' . $var . '--right:4px;' . $var . '--bottom:8px;' . $var . '--left:4px;'
			. $var . ':var(' . $var . '--top) var(' . $var . '--right) var(' . $var . '--bottom) var(' . $var . '--left);'
			. '}}',
			$css
		);
	}

	/**
	 * A state property whose desktop base is unset gets no flat state rule — one would set the real
	 * property to an undefined var, which computes to `unset` and wipes the block's own state style at
	 * desktop — and instead carries its state rule inside the breakpoint media block, right after the
	 * preset var it consumes.
	 *
	 * @return void
	 */
	public function testABaseLessStatePropertyDeclaresItsStateRuleOnlyInsideTheMediaBlock(): void {
		$this->seedStatePresets(
			'{semantic.color.text}',
			[
				'$value'      => null,
				'$extensions' => [
					'com.kadence.designTokens' => [
						'responsive' => [ 'tablet' => '{semantic.color.link}' ],
					],
				],
			]
		);

		$css  = $this->builder( $this->stateRegistry() )->css( 'default', $this->breakpoints() );
		$rule = ':where(.wp-block-kadence-state-fixture.kb-preset--flare):hover *.kb-svg-icon-wrap'
			. '{color:var(--kb-token--preset--kadence-state-fixture--flare--color-hover);}';

		$this->assertStringNotContainsString( $rule, explode( '@media', $css, 2 )[0] );
		$this->assertStringContainsString(
			'@media all and (max-width: 1024px){:root,:root:where(.kb-tokens){'
			. '--kb-token--preset--kadence-state-fixture--flare--color-hover:var(--kb-token--semantic--color--link);}'
			. $rule . '}',
			$css
		);
	}

	/**
	 * The `$default` preset's base-less state property carries both of its rules — the preset-classed one
	 * and the class-less one — inside the media block, and the editor build re-scopes them to the editor
	 * state selector, exactly as the flat layer does for a property with a base.
	 *
	 * @return void
	 */
	public function testABaseLessDefaultStatePropertyKeepsBothScopesInsideTheMediaBlock(): void {
		$this->seedStatePresets(
			[
				'$value'      => null,
				'$extensions' => [
					'com.kadence.designTokens' => [
						'responsive' => [ 'mobile' => '{semantic.color.text}' ],
					],
				],
			]
		);

		$css = $this->builder( $this->stateRegistry() )->editor_css( 'default', $this->breakpoints() );
		$var = '--kb-token--preset--kadence-state-fixture--glow--color-hover';

		$this->assertStringNotContainsString( 'var(' . $var . ')', explode( '@media', $css, 2 )[0] );
		$this->assertStringContainsString(
			'@media all and (max-width: 767px){:root,:root:where(.kb-tokens){' . $var . ':var(--kb-token--semantic--color--text);}'
			. ':where(.wp-block-kadence-state-fixture.kb-preset--glow):hover *.kt-svg-icon{color:var(' . $var . ');}'
			. ':where(.wp-block-kadence-state-fixture:not([class*="kb-preset--"])):hover *.kt-svg-icon{color:var(' . $var . ');}'
			. '}',
			$css
		);
	}

	/**
	 * A base-less state property with no token, overridden per corner but only in part, declares only the
	 * touched slot vars inside the media block and no state rule: the rule would read the composed var,
	 * which is not declared there, and compute the property to `unset` at that breakpoint.
	 *
	 * @return void
	 */
	public function testASparsePerCornerBaseLessStatePropertyWithoutATokenEmitsNoStateRule(): void {
		$document = [
			'$extensions' => [
				'com.kadence.designTokens' => [
					'presets' => [
						'kadence/state-fixture' => [
							'flare' => [
								'label'  => 'Flare',
								'tokens' => [
									'radius-hover' => [
										'$value'      => null,
										'$extensions' => [
											'com.kadence.designTokens' => [
												'responsive' => [ 'tablet' => [ '4px', '', '4px', '' ] ],
											],
										],
									],
								],
							],
						],
					],
				],
			],
		];

		$this->store->save_document( (string) wp_json_encode( $document ), Token_Store::default_slug() );

		$registry = new Token_Registry();
		$registry->register_preset_bindings(
			[
				'block'    => 'kadence/state-fixture',
				'bindings' => [
					'radius-hover' => [
						'css_prop'  => 'border-radius',
						'css_state' => ':hover',
					],
				],
			]
		);

		$css = $this->builder( $registry )->css( 'default', $this->breakpoints() );
		$var = '--kb-token--preset--kadence-state-fixture--flare--radius-hover';

		$this->assertStringContainsString(
			'@media all and (max-width: 1024px){:root,:root:where(.kb-tokens){' . $var . '--top:4px;' . $var . '--bottom:4px;}}',
			$css
		);
		$this->assertStringNotContainsString( 'border-radius:var(' . $var . ')', $css );
	}

	/**
	 * A library whose presets declare no breakpoint overrides emits no media blocks at all, so every
	 * existing preset projects byte-identically.
	 *
	 * @return void
	 */
	public function testItEmitsNoMediaBlocksWithoutResponsivePresets(): void {
		$this->assertStringNotContainsString( '@media', $this->builder( $this->registry )->css( 'default', $this->breakpoints() ) );
	}

	/**
	 * A per-corner dimension property's base declaration emits four corner-specific vars (top, right,
	 * bottom, left) plus the canonical var, now composed purely from var() references to those four —
	 * the technique the whole projection change hinges on.
	 *
	 * @return void
	 */
	public function testItEmitsFourCornerVarsPlusAComposedVarForAPerCornerDimensionProperty(): void {
		$this->seedPerCornerPreset();

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( '--kb-token--preset--kadence-singlebtn--corners--button-radius--top:var(--kb-token--semantic--radius--control);', $css );
		$this->assertStringContainsString( '--kb-token--preset--kadence-singlebtn--corners--button-radius--right:4px;', $css );
		$this->assertStringContainsString( '--kb-token--preset--kadence-singlebtn--corners--button-radius--bottom:var(--kb-token--semantic--radius--media);', $css );
		$this->assertStringContainsString( '--kb-token--preset--kadence-singlebtn--corners--button-radius--left:2px;', $css );
		$this->assertStringContainsString(
			'--kb-token--preset--kadence-singlebtn--corners--button-radius:'
				. 'var(--kb-token--preset--kadence-singlebtn--corners--button-radius--top) '
				. 'var(--kb-token--preset--kadence-singlebtn--corners--button-radius--right) '
				. 'var(--kb-token--preset--kadence-singlebtn--corners--button-radius--bottom) '
				. 'var(--kb-token--preset--kadence-singlebtn--corners--button-radius--left);',
			$css
		);
	}

	/**
	 * The bridge (--kb-btn-radius) keeps pointing at the composed var by its unchanged name — the public
	 * contract every block's own CSS/SCSS already consumes is untouched by the corner-var plumbing
	 * underneath it.
	 *
	 * @return void
	 */
	public function testTheBridgeStillPointsAtTheComposedVarForAPerCornerProperty(): void {
		$this->seedPerCornerPreset();

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString(
			'--kb-btn-radius:var(--kb-token--preset--kadence-singlebtn--corners--button-radius);',
			$css
		);
	}

	/**
	 * A sparse responsive override (only the top corner touched, the other three left as `''` gaps by the
	 * resolver) redeclares ONLY the touched corner var inside its @media block — never the untouched
	 * corners, and never the composed var, so the untouched corners keep inheriting live.
	 *
	 * @return void
	 */
	public function testResponsiveBlocksRedeclareOnlyTheTouchedCornerForASparseOverride(): void {
		$this->seedPerCornerPreset(
			[
				'tablet' => [ '{semantic.radius.media}', '', '', '' ],
			]
		);

		$css = $this->builder( $this->registry )->css( 'default', $this->breakpoints() );

		$this->assertStringContainsString(
			'@media all and (max-width: 1024px){:root,:root:where(.kb-tokens){'
				. '--kb-token--preset--kadence-singlebtn--corners--button-radius--top:var(--kb-token--semantic--radius--media);'
				. '}}',
			$css
		);

		// Extract the tablet media block and confirm the other three corners, and the composed var, are
		// never redeclared inside it.
		$tablet_block = $this->extractMediaBlock( $css, '(max-width: 1024px)' );

		$this->assertStringNotContainsString( '--button-radius--right:', $tablet_block );
		$this->assertStringNotContainsString( '--button-radius--bottom:', $tablet_block );
		$this->assertStringNotContainsString( '--button-radius--left:', $tablet_block );
		$this->assertStringNotContainsString( '--kb-token--preset--kadence-singlebtn--corners--button-radius:', $tablet_block );
	}

	/**
	 * Regression guard: a property that is NOT a per-corner dimension (button-bg, a color-kind property)
	 * emits exactly the single declaration it always has — no corner vars, no composed-var restructuring —
	 * proving the corner-var technique is scoped strictly to per-corner dimension properties.
	 *
	 * @return void
	 */
	public function testNonPerCornerPropertiesAreUnaffectedByTheCornerVarChange(): void {
		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString( '--kb-token--preset--kadence-singlebtn--default--button-bg:var(--kb-token--semantic--color--button-bg);', $css );
		$this->assertStringNotContainsString( '--kb-token--preset--kadence-singlebtn--default--button-bg--top', $css );
		$this->assertStringNotContainsString( '--kb-token--preset--kadence-singlebtn--default--button-bg--right', $css );
	}

	/**
	 * Regression guard: a fully-set per-corner property with no gaps at any breakpoint resolves to the
	 * SAME four values it always did — the composed var's value is built purely from var() references to
	 * the four corner vars, and those corner vars, read back together in order, reproduce exactly the
	 * original joined shorthand the pre-corner-var projection would have emitted as a single declaration.
	 *
	 * @return void
	 */
	public function testAFullySetPerCornerResponsiveOverrideResolvesToTheSameFourValues(): void {
		$this->seedPerCornerPreset(
			[
				'tablet' => [ '2px', '4px', '6px', '8px' ],
			]
		);

		$css = $this->builder( $this->registry )->css( 'default', $this->breakpoints() );

		$tablet_block = $this->extractMediaBlock( $css, '(max-width: 1024px)' );

		// All four corners are redeclared (a fully-set override touches every corner)...
		$this->assertStringContainsString( '--button-radius--top:2px;', $tablet_block );
		$this->assertStringContainsString( '--button-radius--right:4px;', $tablet_block );
		$this->assertStringContainsString( '--button-radius--bottom:6px;', $tablet_block );
		$this->assertStringContainsString( '--button-radius--left:8px;', $tablet_block );
		// ...but the composed var is never redeclared: it keeps resolving through the same var() chain the
		// base declaration already set up, which now points at these freshly-redeclared corner values.
		$this->assertStringNotContainsString( '--kb-token--preset--kadence-singlebtn--corners--button-radius:', $tablet_block );
	}

	/**
	 * A responsive override whose every slot is a gap declares nothing, so its breakpoint contributes no
	 * `@media` block at all rather than an empty one.
	 *
	 * @return void
	 */
	public function testAnAllGapResponsiveOverrideEmitsNoMediaBlock(): void {
		$this->seedPerCornerPreset(
			[
				'tablet' => [ '', '', '', '' ],
			]
		);

		$css = $this->builder( $this->registry )->css( 'default', $this->breakpoints() );

		$this->assertStringNotContainsString( '@media all and (max-width: 1024px)', $css );
	}

	/**
	 * The breakpoint => media-query map a projector passes at emit time.
	 *
	 * @return array<string, string>
	 */
	private function breakpoints(): array {
		return [
			'tablet' => '(max-width: 1024px)',
			'mobile' => '(max-width: 767px)',
		];
	}

	/**
	 * An icon preset whose size varies by breakpoint projects the same way a button's radius does: a
	 * scoped rule pointing `--kb-icon-size` at the canonical preset var, and a media block redeclaring
	 * that var per breakpoint. Proves a SCALAR dimension on a block other than the Button reaches the
	 * responsive layer, which is what lets an icon preset say what the block's own per-device size
	 * control says.
	 *
	 * @return void
	 */
	public function testAnIconPresetsSizeVariesByBreakpoint(): void {
		$this->store->save_document(
			(string) wp_json_encode(
				[
					'$extensions' => [
						'com.kadence.designTokens' => [
							'presets' => [
								'kadence/single-icon' => [
									'compact' => [
										'label'  => 'Compact',
										'tokens' => [
											'size' => [
												'$value' => '2rem',
												'$extensions' => [
													'com.kadence.designTokens' => [
														'responsive' => [ 'mobile' => '1rem' ],
													],
												],
											],
										],
									],
								],
							],
						],
					],
				]
			),
			Token_Store::default_slug()
		);

		$css = $this->builder( $this->registry )->css( 'default', $this->breakpoints() );

		// The base value, and the scoped rule that points the block's own variable at it.
		$this->assertStringContainsString( '--kb-token--preset--kadence-single-icon--compact--size:2rem;', $css );
		$this->assertStringContainsString(
			'.wp-block-kadence-single-icon.kb-preset--compact{--kb-icon-size:var(--kb-token--preset--kadence-single-icon--compact--size);}',
			$css
		);

		// The mobile override redeclares the canonical var INSIDE the breakpoint's media block — asserted
		// with the enclosing braces so a bare declaration sitting outside one could not satisfy it.
		$this->assertStringContainsString(
			'){:root,:root:where(.kb-tokens){--kb-token--preset--kadence-single-icon--compact--size:1rem;}}',
			$css
		);
		$this->assertStringContainsString( '@media', $css );
	}

	/**
	 * Persist a "hero" button preset whose radius varies by breakpoint into the active library.
	 *
	 * @param array<string, mixed> $responsive Breakpoint => override value.
	 * @param string|null          $base       The desktop base value, or null for a radius set only at a breakpoint.
	 *
	 * @return void
	 */
	private function seedResponsivePreset( array $responsive = [ 'mobile' => '2px' ], ?string $base = '8px' ): void {
		$document = [
			'$extensions' => [
				'com.kadence.designTokens' => [
					'presets' => [
						'kadence/singlebtn' => [
							'hero' => [
								'label'  => 'Hero',
								'tokens' => [
									'button-radius' => [
										'$value'      => $base,
										'$extensions' => [
											'com.kadence.designTokens' => [
												'responsive' => $responsive,
											],
										],
									],
								],
							],
						],
					],
				],
			],
		];

		$this->store->save_document( (string) wp_json_encode( $document ), Token_Store::default_slug() );
	}

	/**
	 * Persist a user-created "accent" button preset into the active library, covering every bound property,
	 * so the builder has a preset other than the shipped default to scope a `.kb-preset--*` rule to.
	 *
	 * @return void
	 */
	private function seedAccentPreset(): void {
		/** @var Token_Store $store */
		$store = $this->container->get( Token_Store::class );

		$document = [
			'$extensions' => [
				'com.kadence.designTokens' => [
					'presets' => [
						'kadence/singlebtn' => [
							'accent' => [
								'label'  => 'Accent',
								'tokens' => [
									'button-bg'           => '{semantic.color.button-bg-hover}',
									'button-text'         => '{semantic.color.button-text}',
									'button-bg-hover'     => '{semantic.color.button-bg}',
									'button-text-hover'   => '{semantic.color.button-text-hover}',
									'button-radius'       => '{semantic.radius.control}',
									'button-border-width' => '{semantic.border-width.default}',
									'button-border-style' => '{semantic.border-style.default}',
									'button-border-color' => '{semantic.color.border}',
									'button-padding'      => [ '0.4em', '1em', '0.4em', '1em' ],
									'button-margin'       => [ '0', '0', '0', '0' ],
								],
							],
						],
					],
				],
			],
		];

		$store->save_document( (string) wp_json_encode( $document ) );
	}

	/**
	 * button-shadow-hover is bound with a css_var rather than a state rule, so a selected preset sets the
	 * --kb-btn-shadow-hover variable the button's hover rule reads through `var(--kb-btn-shadow-hover, none)`.
	 *
	 * @return void
	 */
	public function testItProjectsTheHoverShadowToItsVariable(): void {
		$this->seedLiftedPreset();

		$css = $this->builder( $this->registry )->css( 'default' );

		$this->assertStringContainsString(
			'--kb-btn-shadow-hover:var(--kb-token--preset--kadence-singlebtn--lifted--button-shadow-hover);',
			$css
		);
		$this->assertStringContainsString(
			'--kb-token--preset--kadence-singlebtn--lifted--button-shadow-hover:',
			$css
		);
		$this->assertStringNotContainsString( ':hover', $css, 'The hover shadow must not project as a state rule.' );
	}

	/**
	 * Persist a user-created "lifted" button preset that sets only a hover shadow into the active library.
	 *
	 * @return void
	 */
	private function seedLiftedPreset(): void {
		/** @var Token_Store $store */
		$store = $this->container->get( Token_Store::class );

		$document = [
			'$extensions' => [
				'com.kadence.designTokens' => [
					'presets' => [
						'kadence/singlebtn' => [
							'lifted' => [
								'label'  => 'Lifted',
								'tokens' => [
									'button-shadow-hover' => '0px 6px 16px 0px #17171733',
								],
							],
						],
					],
				],
			],
		];

		$store->save_document( (string) wp_json_encode( $document ) );
	}

	/**
	 * Persist a user-created "display" heading preset into the active "default" library that sets font size
	 * and weight — two properties the shipped Default preset leaves to the theme — plus a color the Default
	 * does define.
	 *
	 * @param mixed $font_size The stored `fontSize` value: an alias, or a responsive envelope with no base.
	 *
	 * @return void
	 */
	private function seedDisplayHeadingPreset( $font_size = '{semantic.font-size.heading}' ): void {
		$document = [
			'$extensions' => [
				'com.kadence.designTokens' => [
					'presets' => [
						'kadence/advancedheading' => [
							'display' => [
								'label'  => 'Display',
								'tokens' => [
									'color'      => '{semantic.color.text}',
									'fontSize'   => $font_size,
									'fontWeight' => '{semantic.font-weight.heading}',
								],
							],
						],
					],
				],
			],
		];

		$this->store->save_document( (string) wp_json_encode( $document ) );
	}

	/**
	 * Persist a user-created "midnight" button preset into the "dark" token library only, so it is absent from
	 * the active "default" library.
	 *
	 * @return void
	 */
	private function seedDarkPreset(): void {
		/** @var Token_Store $store */
		$store = $this->container->get( Token_Store::class );

		$document = [
			'$extensions' => [
				'com.kadence.designTokens' => [
					'presets' => [
						'kadence/singlebtn' => [
							'midnight' => [
								'label'  => 'Midnight',
								'tokens' => [
									'button-bg'         => '#0b1020',
									'button-text'       => '#ffffff',
									'button-bg-hover'   => '#1a2540',
									'button-text-hover' => '#ffffff',
									'button-radius'     => '0.5rem',
								],
							],
						],
					],
				],
			],
		];

		$store->save_document( (string) wp_json_encode( $document ), 'dark' );
	}

	/**
	 * Persist a "corners" button preset whose radius is a per-corner slot list, optionally with a
	 * responsive override at one or more breakpoints (also slot lists, possibly with `''` gap corners).
	 *
	 * @param array<string, array<int, string>> $responsive Breakpoint => four-slot override.
	 *
	 * @return void
	 */
	private function seedPerCornerPreset( array $responsive = [] ): void {
		$tokens = [
			'$value' => [ '{semantic.radius.control}', '4px', '{semantic.radius.media}', '2px' ],
		];

		if ( $responsive !== [] ) {
			$tokens['$extensions'] = [
				'com.kadence.designTokens' => [
					'responsive' => $responsive,
				],
			];
		}

		$document = [
			'$extensions' => [
				'com.kadence.designTokens' => [
					'presets' => [
						'kadence/singlebtn' => [
							'corners' => [
								'label'  => 'Corners',
								'tokens' => [
									'button-radius' => $tokens,
								],
							],
						],
					],
				],
			],
		];

		$this->store->save_document( (string) wp_json_encode( $document ), Token_Store::default_slug() );
	}

	/**
	 * Extract the `@media all and <query>{...}` block for one query from a built CSS string, or an empty
	 * string when no such block is present — a small parsing helper so a test can assert what is, and is
	 * not, redeclared inside ONE specific breakpoint's block without the assertion being confused by a
	 * sibling breakpoint's block.
	 *
	 * @param string $css   The full generated CSS.
	 * @param string $query The media-query string the block was opened with (e.g. "(max-width: 1024px)").
	 *
	 * @return string
	 */
	private function extractMediaBlock( string $css, string $query ): string {
		$needle = '@media all and ' . $query . '{';
		$start  = strpos( $css, $needle );

		if ( $start === false ) {
			return '';
		}

		$start += strlen( $needle );
		$end    = strpos( $css, '}}', $start );

		return $end === false ? '' : substr( $css, $start, $end - $start );
	}

	/**
	 * A registry whose Button radius binding references the control radius token, unlike the shipped one
	 * (inline `css_var` only), so a breakpoint-only per-corner override has a token var to fall back to.
	 *
	 * @return Token_Registry
	 */
	private function tokenRadiusRegistry(): Token_Registry {
		$registry = new Token_Registry();
		$registry->register_preset_bindings(
			[
				'block'    => 'kadence/singlebtn',
				'bindings' => [
					'button-radius' => [
						'token'        => 'semantic.radius.control',
						'css_var'      => 'kb-btn-radius',
						'control_attr' => 'borderRadius',
					],
				],
			]
		);

		return $registry;
	}

	/**
	 * A registry binding one resting property and one state property on a block the baseline knows nothing
	 * about, so the state assertions read only what {@see self::seedStatePresets()} put there.
	 *
	 * The state binding declares a different `editor_css_state` than its `css_state` on purpose: that is the
	 * only thing separating the front-end build from the editor one, so it is what the editor test needs.
	 *
	 * @param string $state The `css_state` to declare, defaulting to the icon's own hover selector.
	 *
	 * @return Token_Registry
	 */
	private function stateRegistry( string $state = ':hover *.kb-svg-icon-wrap' ): Token_Registry {
		$registry = new Token_Registry();
		$registry->register_preset_bindings(
			[
				'block'    => 'kadence/state-fixture',
				'bindings' => [
					'color'       => [
						'token'        => 'semantic.color.icon',
						'css_prop'     => 'color',
						'css_selector' => '*.kb-svg-icon-wrap',
						'css_var'      => 'kb-icon-color',
					],
					'color-hover' => [
						'token'            => 'semantic.color.icon',
						'css_prop'         => 'color',
						'css_state'        => $state,
						'editor_css_state' => ':hover *.kt-svg-icon',
					],
				],
			]
		);

		return $registry;
	}

	/**
	 * Store two presets for the state fixture block — a `$default` ("glow") and a named one ("flare") — each
	 * setting both the resting color and the state color, so one build exercises the class-less rule and the
	 * preset-classed one together.
	 *
	 * @param mixed $glow_hover  The `$default` preset's state color entry.
	 * @param mixed $flare_hover The named preset's state color entry.
	 *
	 * @return void
	 */
	private function seedStatePresets( $glow_hover = '{semantic.color.text}', $flare_hover = '{semantic.color.link}' ): void {
		$document = [
			'$extensions' => [
				'com.kadence.designTokens' => [
					'presets' => [
						'kadence/state-fixture' => [
							'$default' => 'glow',
							'glow'     => [
								'label'  => 'Glow',
								'tokens' => [
									'color'       => '{semantic.color.icon}',
									'color-hover' => $glow_hover,
								],
							],
							'flare'    => [
								'label'  => 'Flare',
								'tokens' => [
									'color'       => '{semantic.color.icon}',
									'color-hover' => $flare_hover,
								],
							],
						],
					],
				],
			],
		];

		$this->store->save_document( (string) wp_json_encode( $document ), Token_Store::default_slug() );
	}

	/**
	 * A registry for a block the baseline knows nothing about, binding one property to a descendant (with a
	 * different descendant in the editor) and one to the block root, so a gap rule built from it has to
	 * split its declarations by selector suffix.
	 *
	 * @return Token_Registry
	 */
	private function descendantRegistry(): Token_Registry {
		$registry = new Token_Registry();
		$registry->register_preset_bindings(
			[
				'block'    => 'kadence/descendant-fixture',
				'bindings' => [
					'color'         => [
						'token'    => 'semantic.color.text',
						'css_prop' => 'color',
						'css_var'  => 'kb-fixture-color',
					],
					'outline'       => [
						'token'    => 'semantic.color.link',
						'css_prop' => 'outline-color',
						'css_var'  => 'kb-fixture-outline',
					],
					'border-radius' => [
						'token'               => 'semantic.radius.media',
						'css_prop'            => 'border-radius',
						'css_selector'        => 'img',
						'editor_css_selector' => '*.kb-fixture-media',
						'css_var'             => 'kb-fixture-radius',
					],
				],
			]
		);

		return $registry;
	}

	/**
	 * Store two presets for the descendant fixture block — a `$default` ("plain") setting only the
	 * block-root color, and a named one ("framed") that additionally sets the descendant-bound radius and a
	 * second block-root property, so the named preset's gap rule spans two selector suffixes.
	 *
	 * @return void
	 */
	private function seedDescendantPresets(): void {
		$document = [
			'$extensions' => [
				'com.kadence.designTokens' => [
					'presets' => [
						'kadence/descendant-fixture' => [
							'$default' => 'plain',
							'plain'    => [
								'label'  => 'Plain',
								'tokens' => [
									'color' => '{semantic.color.text}',
								],
							],
							'framed'   => [
								'label'  => 'Framed',
								'tokens' => [
									'color'         => '{semantic.color.text}',
									'outline'       => '{semantic.color.link}',
									'border-radius' => '{semantic.radius.media}',
								],
							],
						],
					],
				],
			],
		];

		$this->store->save_document( (string) wp_json_encode( $document ), Token_Store::default_slug() );
	}

	/**
	 * Store a heading `display` preset setting color and background, and a Default preset overriding the given
	 * tokens (none leaves the Default untouched).
	 *
	 * @param array<string, string> $default_tokens The properties the Default preset overrides.
	 *
	 * @return void
	 */
	private function seedDisplayPresetWithDefaultTokens( array $default_tokens ): void {
		$presets = [
			'display' => [
				'label'  => 'Display',
				'tokens' => [
					'color'      => '{semantic.color.text}',
					'background' => '{semantic.color.heading-bg}',
				],
			],
		];

		if ( $default_tokens !== [] ) {
			$presets['$default'] = 'default';
			$presets['default']  = [
				'label'  => 'Default',
				'tokens' => $default_tokens,
			];
		}

		$this->store->save_document(
			Cast::to_string(
				wp_json_encode(
					[
						'$extensions' => [
							'com.kadence.designTokens' => [
								'presets' => [ 'kadence/advancedheading' => $presets ],
							],
						],
					]
				)
			)
		);
	}
}
