<?php declare( strict_types=1 );

namespace Tests\wpunit\Resources\Css_Rules;

use Kadence_Blocks_CSS;
use KadenceWP\KadenceBlocks\Css_Rules\Css_Rules;
use KadenceWP\KadenceBlocks\Css_Rules\Group;
use KadenceWP\KadenceBlocks\Css_Rules\Rule;
use Tests\Support\Classes\TestCase;

/**
 * The filter that lets other code change the groups of rules of a block.
 */
final class Css_RulesTest extends TestCase {

	/**
	 * Without a callback the block writes its own groups.
	 *
	 * @return void
	 */
	public function testNothingChangesWithoutCallbacks(): void {
		$this->assertSame( '.a{color:red;}', $this->build() );
	}

	/**
	 * A group added by a filter writes after the others, and the filter knows the block.
	 *
	 * @return void
	 */
	public function testGroupsCanBeAdded(): void {
		$seen = [];

		add_filter(
			'kadence_blocks_css_rules',
			static function ( array $groups, string $block_name, array $attributes ) use ( &$seen ) {
				$seen = [ $block_name, $attributes ];

				return array_merge( $groups, [ Rule::group( '.b', [ Rule::value( 'display', 'display' ) ] ) ] );
			},
			10,
			3
		);

		$this->assertSame( '.a{color:red;}.b{display:none;}', $this->build() );
		$this->assertSame(
			[
				'test',
				[
					'color'   => 'red',
					'display' => 'none',
				],
			],
			$seen 
		);
	}

	/**
	 * Groups can be removed.
	 *
	 * @return void
	 */
	public function testGroupsCanBeRemoved(): void {
		add_filter( 'kadence_blocks_css_rules', '__return_empty_array' );

		$this->assertSame( '', $this->build() );
	}

	/**
	 * Something that is not a group is dropped with a notice, and the groups still write.
	 *
	 * @return void
	 */
	public function testItemsThatAreNotGroupsAreDropped(): void {
		$this->setExpectedIncorrectUsage( 'kadence_blocks_css_rules' );

		add_filter(
			'kadence_blocks_css_rules',
			static function ( array $groups ) {
				return array_merge( [ 'nope' ], $groups );
			}
		);

		$this->assertSame( '.a{color:red;}', $this->build() );
	}

	/**
	 * A filter that does not return a list keeps the groups of the block, with a notice.
	 *
	 * @return void
	 */
	public function testAFilterThatReturnsNoListKeepsTheGroups(): void {
		$this->setExpectedIncorrectUsage( 'kadence_blocks_css_rules' );

		add_filter( 'kadence_blocks_css_rules', '__return_false' );

		$this->assertSame( '.a{color:red;}', $this->build() );
	}

	/**
	 * Build the CSS of one group.
	 *
	 * @return string The CSS.
	 */
	private function build(): string {
		$groups = [ Group::class => Rule::group( '.a', [ Rule::value( 'color', 'color' ) ] ) ];

		return Css_Rules::build(
			'test',
			[
				'color'   => 'red',
				'display' => 'none',
			],
			new Kadence_Blocks_CSS(),
			'1',
			array_values( $groups ) 
		) ?? '';
	}
}
