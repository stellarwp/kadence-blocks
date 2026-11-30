<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Css_Rules;

/**
 * Collects the properties of a group for each device and writes them for the current selector.
 *
 * @since TBD
 */
final class Writer {

	/**
	 * The media state names, in the order of the devices.
	 *
	 * @since TBD
	 *
	 * @var string[]
	 */
	private const STATES = [ 'desktop', 'tablet', 'mobile' ];

	/**
	 * The CSS builder.
	 *
	 * @since TBD
	 *
	 * @var \Kadence_Blocks_CSS|\Kadence_Blocks_Pro_CSS
	 */
	private $css;

	/**
	 * What the placeholders of a selector stand for, such as `{base}`.
	 *
	 * @since TBD
	 *
	 * @var array<string, string>
	 */
	private $vars;

	/**
	 * The selector that is written.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	private $selector = '';

	/**
	 * The properties waiting to be written, for each device.
	 *
	 * @since TBD
	 *
	 * @var array<int, array<int, array{0: string, 1: string}>>
	 */
	private $queue = [ [], [], [] ];

	/**
	 * Create the writer.
	 *
	 * @since TBD
	 *
	 * @param \Kadence_Blocks_CSS|\Kadence_Blocks_Pro_CSS $css  The CSS builder.
	 * @param array<string, string>                       $vars What the placeholders of a selector stand for.
	 */
	public function __construct( $css, array $vars ) {
		$this->css  = $css;
		$this->vars = $vars;
	}

	/**
	 * The CSS builder, for rules that call its helpers.
	 *
	 * @since TBD
	 *
	 * @return \Kadence_Blocks_CSS|\Kadence_Blocks_Pro_CSS
	 */
	public function css() {
		return $this->css;
	}

	/**
	 * Start writing for one or more selectors, on desktop.
	 *
	 * @since TBD
	 *
	 * @param string[] $selectors The selectors. A placeholder such as `{base}` is replaced.
	 *
	 * @return void
	 */
	public function select( array $selectors ): void {
		$search  = [];
		$replace = [];

		foreach ( $this->vars as $name => $value ) {
			$search[]  = '{' . $name . '}';
			$replace[] = $value;
		}

		$this->selector = implode( ', ', str_replace( $search, $replace, $selectors ) );

		$this->reset();
		$this->css->set_selector( $this->selector );
	}

	/**
	 * Queue a property for a device. The properties of a group are written together by `flush()`, desktop first.
	 *
	 * @since TBD
	 *
	 * @param int    $device   The device.
	 * @param string $property The CSS property.
	 * @param string $value    The value.
	 *
	 * @return void
	 */
	public function property( int $device, string $property, string $value ): void {
		$this->queue[ $device ][] = [ $property, $value ];
	}

	/**
	 * Write the queued properties of every device, then go back to desktop.
	 *
	 * @since TBD
	 *
	 * @return void
	 */
	public function flush(): void {
		foreach ( $this->queue as $device => $properties ) {
			if ( ! $properties ) {
				continue;
			}

			$this->css->set_media_state( self::STATES[ $device ] );
			$this->css->set_selector( $this->selector );

			foreach ( $properties as $pair ) {
				$this->css->add_property( $pair[0], $pair[1] );
			}
		}

		$this->queue = [ [], [], [] ];

		$this->reset();
	}

	/**
	 * Go back to desktop, after a helper of the CSS builder changed the device.
	 *
	 * @since TBD
	 *
	 * @return void
	 */
	public function reset(): void {
		$this->css->set_media_state( self::STATES[0] );
	}
}
