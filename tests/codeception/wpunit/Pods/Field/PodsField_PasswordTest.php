<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_Password;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_Password
 */
class PodsField_PasswordTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_Password
	 */
	private $field;

	public function setUp(): void {
		$this->field = new PodsField_Password();
	}

	public function tearDown(): void {
		unset( $this->field );
	}

	/**
	 * @covers PodsField_Password::pre_save
	 */
	public function test_pre_save_max_length_truncates() {
		$result = $this->field->pre_save(
			'abcdefghij',
			null,
			null,
			[ 'password_max_length' => 5 ]
		);

		$this->assertEquals( 'abcde', $result );
	}

	/**
	 * @covers PodsField_Password::pre_save
	 */
	public function test_pre_save_preserves_special_characters() {
		$value = 'p@ss<>"\'&words<script>alert(1)</script>';

		$result = $this->field->pre_save( $value, null, null, [] );

		$this->assertEquals( $value, $result );
	}

	/**
	 * @covers PodsField_Password::pre_save
	 */
	public function test_pre_save_does_not_strip_html_or_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'bad';
		} );

		$value = 'secret<em>x</em>[fooshortcode]';

		$result = $this->field->pre_save( $value, null, null, [] );

		$this->assertEquals( $value, $result );

		remove_shortcode( 'fooshortcode' );
	}

	/**
	 * @covers PodsField_Password::pre_save
	 */
	public function test_pre_save_uses_default_max_length_when_options_empty() {
		$value = str_repeat( 'a', 300 );

		$result = $this->field->pre_save( $value, null, null, [] );

		$this->assertEquals( 255, pods_mb_strlen( $result ) );
		$this->assertEquals( str_repeat( 'a', 255 ), $result );
	}

	/**
	 * @covers PodsField_Password::display
	 */
	public function test_display_masks_non_empty_value() {
		$result = $this->field->display( 'secret-password', null, [] );

		$this->assertEquals( pods_access_bleep_placeholder(), $result );
	}

	/**
	 * @covers PodsField_Password::display
	 */
	public function test_display_empty_stays_empty() {
		$this->assertEquals( '', $this->field->display( '', null, [] ) );
		$this->assertNull( $this->field->display( null, null, [] ) );
	}

	/**
	 * @covers PodsField_Password::display
	 */
	public function test_display_masks_value_that_kses_would_mutate() {
		$value = 'pass<script>alert(1)</script>word';

		$result = $this->field->display( $value, null, [] );

		$this->assertEquals( pods_access_bleep_placeholder(), $result );
		$this->assertNotEquals( wp_kses_post( $value ), $result );
	}

	/**
	 * @covers PodsField_Password::ui
	 */
	public function test_ui_masks_non_empty_value() {
		$result = $this->field->ui( 1, 'secret-password', null, [] );

		$this->assertEquals( pods_access_bleep_placeholder(), $result );
	}

	/**
	 * @covers PodsField_Password::ui
	 */
	public function test_ui_empty_stays_empty() {
		$this->assertEquals( '', $this->field->ui( 1, '', null, [] ) );
	}
}
