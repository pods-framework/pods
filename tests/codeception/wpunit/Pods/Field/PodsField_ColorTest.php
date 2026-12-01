<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_Color;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_Color
 */
class PodsField_ColorTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_Color
	 */
	private $field;

	public function setUp(): void {
		$this->field = new PodsField_Color();
	}

	public function tearDown(): void {
		unset( $this->field );
	}

	/**
	 * @covers PodsField_Color::pre_save
	 */
	public function test_pre_save_strips_html_and_normalizes_hash() {
		$result = $this->field->pre_save( '<em>ff0000</em>', null, null, [] );

		$this->assertEquals( '#ff0000', $result );
	}

	/**
	 * @covers PodsField_Color::pre_save
	 */
	public function test_pre_save_preserves_existing_hash_after_strip() {
		$result = $this->field->pre_save( '  #00ff00  ', null, null, [] );

		$this->assertEquals( '#00ff00', $result );
	}

	/**
	 * @covers PodsField_Color::pre_save
	 */
	public function test_pre_save_empty_stays_empty() {
		$result = $this->field->pre_save( '', null, null, [] );

		$this->assertEquals( '', $result );
	}

	/**
	 * @covers PodsField_Color::pre_save
	 */
	public function test_pre_save_strips_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'bad';
		} );

		$result = $this->field->pre_save( '#ffffff[fooshortcode]', null, null, [] );

		$this->assertEquals( '#ffffff', $result );

		remove_shortcode( 'fooshortcode' );
	}

	/**
	 * @covers PodsField_Color::display
	 */
	public function test_display_returns_value() {
		$this->assertEquals( '#abcabc', $this->field->display( '#abcabc', null, [] ) );
	}
}
