<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_Slug;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_Slug
 */
class PodsField_SlugTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_Slug
	 */
	private $field;

	public function setUp(): void {
		$this->field = new PodsField_Slug();
	}

	public function tearDown(): void {
		unset( $this->field );
	}

	/**
	 * @covers PodsField_Slug::pre_save
	 */
	public function test_pre_save_strips_html_before_slugify() {
		$params = (object) [ 'id' => 0 ];

		$result = $this->field->pre_save(
			'<strong>Hello World!</strong>',
			null,
			'slug',
			[],
			null,
			[ 'name' => 'test_pod' ],
			$params
		);

		$this->assertIsString( $result );
		$this->assertStringNotContainsString( '<strong>', $result );
		$this->assertStringNotContainsString( '!', $result );
		$this->assertMatchesRegularExpression( '/^[a-z0-9\-]+$/', $result );
	}

	/**
	 * @covers PodsField_Slug::pre_save
	 */
	public function test_pre_save_strips_shortcodes_before_slugify() {
		add_shortcode( 'fooshortcode', static function () {
			return 'injected';
		} );

		$params = (object) [ 'id' => 0 ];

		$result = $this->field->pre_save(
			'My [fooshortcode] Title',
			null,
			'slug',
			[],
			null,
			[ 'name' => 'test_pod' ],
			$params
		);

		$this->assertStringNotContainsString( 'fooshortcode', $result );
		$this->assertStringNotContainsString( 'injected', $result );

		remove_shortcode( 'fooshortcode' );
	}
}
