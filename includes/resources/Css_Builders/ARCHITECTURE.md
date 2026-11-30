# CSS builders: how the pieces fit and why

Read `README.md` in this folder for the public API and the hooks. This file explains how the classes work together, why they
are shaped this way, and what to check when the CSS of a block is wrong.

## The idea

A `build_css()` method used to be a long list of `if` chains. The builders split that work into small classes that each do one
thing, and keep the order of the work visible:

```
Block::build_css()
  -> Builder_Factory::build()          picks the builder, runs the hooks
       -> <Block>_Css (extends Block_Builder)    lists the sections, in order
            -> Section_Runner::run()             runs them
                 -> Section::write( $input )                        one group of rules each
                      -> Kadence_Blocks_CSS                         stores the CSS, unchanged
```

WordPress hooks wrap the flow so other code can extend or replace a step. The flow itself does not depend on a hook to work.

## The classes

| Class | Role |
|---|---|
| `Builder_Factory` | Static factory. Creates the builder class, builds the context, applies the filters and fires the action. |
| `Block_Builder` | Abstract template of a builder: `build()`, with `sections()`, `applies()` and `derived()` to override. |
| `Contracts\Section` | Interface of one step: `write( Build_Input $input )`. |
| `Build_Input` | What a section receives: the attributes, the CSS store, the unique ids and the derived values. |
| `Section_Runner` | Runs a list of sections and applies the `kadence_blocks_css_sections` filter to it. |
| `Block_Context` and `Block_Bridge` | How a builder asks its block for helpers. Public methods only, no reflection. |

## Decisions and why

* **An explicit pipeline, with hooks at its edges.** A block's CSS reads top to bottom in `sections()`. The filters and the action let
  other plugins extend it the WordPress way, without extending a class or editing core files.
* **Hooks are additive-only and fail soft.** A hook keeps its name and arguments. A value from a filter that cannot be used
  raises a `_doing_it_wrong` notice and the default runs, so a mistake in someone's code does not blank a page.
* **Namespaced PSR-4 classes, one per file.** They load with the Composer autoloader like the rest of `includes/resources/`, so a
  builder file requires nothing.
* **The block exposes public methods only.** A builder calls the block through the context. If it needs something else, the block
  gets a public method, which keeps the dependency visible.

## When the CSS of a block is wrong

Is the CSS wrong, or is it not built at all?

1. **Find the builder.** The `build_css()` of the block names it; its `sections()` is the ordered list of what is written.
2. **See what is built** without editing code, for example from a must-use plugin:

   ```php
   add_action( 'kadence_blocks_css_built', function ( $block_name, $attributes, $output ) {
       error_log( $block_name . ': ' . $output );
   }, 10, 3 );

   add_filter( 'kadence_blocks_css_sections', function ( $sections, $block_name ) {
       error_log( $block_name . ' sections: ' . implode( ', ', array_map( 'get_class', $sections ) ) );
       return $sections;
   }, 10, 2 );
   ```

   The second one shows whether a plugin added, removed or reordered a section.
3. **Mind the order.** The sections of a block share one selector and one media state. A property under the wrong selector usually
   means a selector section is missing before it. A property that is overridden means two sections write it and the later one wins.
4. **Mind the guards.** A property that never appears is often a section that only runs when an attribute is set. Check the
   attribute it reads.
5. **Reproduce it in a test** with the attributes from the post (the block comment in the code editor), then fix it.

Nothing is built, or the page breaks:

* A `_doing_it_wrong` notice from `Builder_Factory` means a filter returned something unusable and the default builder
  ran. The notice names the hook. Check the code that uses `kadence_blocks_css_builder_class` or `kadence_blocks_css_sections`.
* `The CSS builder class ... does not exist or has no public build() method`: the class name is wrong or its plugin does not
  autoload it.
* A builder calls `$this->context->call( 'x' )` and fails: `x` must be a public method of the block.

## Rules of thumb

* Changing the order of the sections changes the cascade. Treat it as a behavior change.
* Never remove or rename a public method in `css-builders/`; add a new one.
* A test for a builder is written against what the block did before, not against the builder it tests.
