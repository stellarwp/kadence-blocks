# CSS builders

Builds the CSS of a block from a list of small sections instead of one long `build_css()` method. No block of Kadence Blocks uses these classes yet.

```
Block::build_css() -> Builder_Factory::build() -> a Block_Builder -> Section_Runner -> Section::write() -> Kadence_Blocks_CSS
```

- `Builder_Factory` creates the builder of a block and runs it.
- `Block_Builder` lists the sections in `sections()`, in the order they write. `applies()` and `derived()` are optional.
- `Contracts\Section` is one step. All sections of a block share one `Kadence_Blocks_CSS` and its current selector, so set a selector before adding properties.
- `Build_Input` is what a section reads. `Block_Context` and `Block_Bridge` let a builder call public helper methods of its block.

## Hooks

Names and arguments only grow. A value that cannot be used raises `_doing_it_wrong` and the default runs. A builder class whose constructor or `build()` takes other arguments is a bug and raises a `TypeError`.

| Hook | Use |
|---|---|
| `kadence_blocks_css_sections` filter (`$sections`, `$block_name`, `$attributes`) | Add, remove or replace sections. |
| `kadence_blocks_css_builder_class` filter (`$builder_class`, `$block_name`, `$block`) | Replace the builder class of a block. |
| `kadence_blocks_css_built` action (`$block_name`, `$attributes`, `$output`, `$unique_id`) | React to a built block. |

## Build the CSS of a block from another plugin

1. Extend `Block_Builder` and return your sections from `sections()`.
2. Make it loadable with your plugin's autoloader.
3. In the block, return `Builder_Factory::build( My_Block_Css::class, $this, $this->block_name, $attributes, $css, $unique_id, $unique_style_id );`.

A helper the builder needs from the block must be a public method of the block, called with `$this->context->call( 'method', ... )`.

## When the CSS of a block is wrong

```php
add_action( 'kadence_blocks_css_built', function ( $block_name, $attributes, $output ) {
	error_log( $block_name . ': ' . $output );
}, 10, 3 );
```

- Check `sections()` of the builder, then `kadence_blocks_css_sections` callbacks that may have changed the list.
- A property under the wrong selector means no selector was set before it. A property that never appears usually depends on an attribute that is not set.
- A `_doing_it_wrong` notice names the hook whose value was ignored.
