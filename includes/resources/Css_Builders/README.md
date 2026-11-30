# CSS builders

These classes build the CSS of a block from a list of small steps, called sections, instead of one long method.
A block's `build_css()` hands its attributes to the factory:

```php
return Builder_Factory::build( My_Plugin_Block_Css::class, $this, $this->block_name, $attributes, $css, $unique_id, $unique_style_id );
```

The classes are in the `KadenceWP\KadenceBlocks\Css_Builders` namespace (`includes/resources/Css_Builders/`).

Status: the classes are part of the plugin and tested, but no block of Kadence Blocks calls them yet. Blocks switch to
them one at a time.

## How the CSS of a block is built

```mermaid
flowchart TD
    A["Block::build_css()"] --> B["Builder_Factory::build()"]
    B -->|"filter: kadence_blocks_css_builder_class"| C["Builder (extends Block_Builder)"]
    C -->|"applies() guard, derived() values"| D["Section_Runner::run()"]
    D -->|"filter: kadence_blocks_css_sections"| E["Sections, in order"]
    E -->|"set_selector(), add_property()"| F["Kadence_Blocks_CSS (stores the CSS)"]
    B -->|"action: kadence_blocks_css_built"| G["Code that reacts to a built block"]
```

* `Builder_Factory` creates the builder class of the block and gives it a `Block_Context`, which
  reaches the public helper methods of the block through `Block_Bridge`.
* A builder extends `Block_Builder`, which owns the `build()` template (input, style id, write each
  section in order). It only declares `sections()`, and `applies()` (a guard) and `derived()` (values worked out once from
  the attributes and the unique id) when it needs them.
* A section implements `Section::write( Build_Input $input )` and writes one group
  of rules through `Kadence_Blocks_CSS`.

## Extending the CSS of a block

The hooks are public. Their names and arguments only ever grow, and `tests/wpunit/Resources/Css_Builders/Hooks/HooksTest.php` pins
them. `$block_name` is the block name without its namespace, such as `infobox`.

| Hook | Kind | What it is for |
|---|---|---|
| `kadence_blocks_css_sections` (`$sections`, `$block_name`, `$attributes`) | filter | Add, remove, replace or reorder the sections that write the CSS of a block. Items must implement `Section`; anything else is dropped with a `_doing_it_wrong` notice. |
| `kadence_blocks_css_builder_class` (`$builder_class`, `$block_name`, `$block`) | filter | Replace the builder class of a block. The class must exist, take a `Block_Context` in its constructor and have a public `build()` method; extending `Block_Builder` does all of that. A value that is not a usable builder is ignored with a `_doing_it_wrong` notice and the builder of the block runs, so a mistake in a filter does not stop the page. |
| `kadence_blocks_css_built` (`$block_name`, `$attributes`, `$output`, `$unique_id`) | action | React to a block being built, for example to load assets or keep a log. The CSS itself is already stored by the CSS builder. |

Add a section to a block:

```php
add_filter(
	'kadence_blocks_css_sections',
	static function ( array $sections, string $block_name ) {
		if ( 'infobox' === $block_name ) {
			$sections[] = new My_Plugin_Infobox_Glow_Section();
		}

		return $sections;
	},
	10,
	2
);
```

A section reads the attributes from `$input` and writes through `$input->css()`. The sections of a block share one CSS
builder and its current selector, so a section that adds properties needs a selector before it, from an earlier section
or its own `set_selector()` call.

## Building the CSS of a block from another plugin

1. Write a builder that extends `Block_Builder` and returns its sections from `sections()`.
2. Make it loadable with the autoloader of your plugin.
3. Call `Builder_Factory::build()` from the `build_css()` of the block, as shown at the top.

The helpers a builder needs from the block (such as `class_id()`) must be public methods of the block; the builder reaches
them with `$this->context->call( 'method', ... )`.

## What you can rely on

Only the following are public API, and they only ever grow: the `Section` interface,
`Build_Input` (`attribute()`, `attributes()`, `item()`, `css()`, `unique_id()`, `unique_style_id()`,
`derived()`, `context()`), `Block_Builder` (`sections()`, `applies()`, `derived()`),
`Builder_Factory` (`build()`, `create()`), `Section_Runner::run()`, and the hooks.
`tests/wpunit/Resources/Css_Builders/Api/ApiContractTest.php` checks this against a snapshot.

## Maintaining this code

* The classes are PSR-4 classes of the `KadenceWP\KadenceBlocks\Css_Builders` namespace and load with the Composer autoloader, like
  the rest of `includes/resources/`.
* Never remove, rename or add required parameters to a public method of a class in this folder. Add a new method
  instead. After an intentional addition run the API test with `KB_UPDATE_API_SNAPSHOT=1` to record it.
* Run the tests with `slic run wpunit Resources/Css_Builders`.
