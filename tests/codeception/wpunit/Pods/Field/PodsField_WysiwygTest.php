<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_WYSIWYG;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_WYSIWYG
 */
class PodsField_WysiwygTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_WYSIWYG
	 */
	private $field;

	public function setUp(): void {
		$this->field = new PodsField_WYSIWYG();
	}

	public function tearDown(): void {
		if ( shortcode_exists( 'fooshortcode' ) ) {
			remove_shortcode( 'fooshortcode' );
		}

		unset( $this->field );
	}

	/**
	 * @covers PodsField_WYSIWYG::normalize_options
	 */
	public function test_normalize_options_defaults() {
		$options = $this->field->normalize_options( [] );

		$this->assertArrayNotHasKey( 'wysiwyg_allow_html', $options );
		$this->assertSame( 1, $options['wysiwyg_sanitize_html'] );
		$this->assertSame( 0, $options['wysiwyg_allow_shortcode'] );
		$this->assertSame( 1, $options['wysiwyg_wpautop'] );
		$this->assertSame( '', $options['wysiwyg_allowed_html_tags'] );
	}

	/**
	 * @covers PodsField_WYSIWYG::pre_save
	 * @covers PodsField_WYSIWYG::strip_html
	 */
	public function test_pre_save_forces_allow_html_and_sanitizes_by_default() {
		$result = $this->field->pre_save(
			'<p>Hello</p><script>alert(1)</script>',
			null,
			null,
			[]
		);

		$this->assertStringContainsString( '<p>Hello</p>', $result );
		$this->assertStringNotContainsString( '<script>', $result );
	}

	/**
	 * @covers PodsField_WYSIWYG::pre_save
	 */
	public function test_pre_save_sanitize_html_off_keeps_script_when_tags_unrestricted() {
		$result = $this->field->pre_save(
			'<p>Hello</p><script>alert(1)</script>',
			null,
			null,
			[
				'wysiwyg_sanitize_html'     => 0,
				'wysiwyg_allowed_html_tags' => '',
			]
		);

		$this->assertStringContainsString( '<script>', $result );
	}

	/**
	 * @covers PodsField_WYSIWYG::pre_save
	 */
	public function test_pre_save_allowed_html_tags_restricts_markup() {
		$result = $this->field->pre_save(
			'<p>Hello</p><strong>Bold</strong>',
			null,
			null,
			[
				'wysiwyg_allowed_html_tags' => 'strong',
				'wysiwyg_sanitize_html'     => 0,
			]
		);

		$this->assertStringContainsString( '<strong>Bold</strong>', $result );
		$this->assertStringNotContainsString( '<p>', $result );
	}

	/**
	 * @covers PodsField_WYSIWYG::pre_save
	 */
	public function test_pre_save_allow_shortcode_on_keeps_markup() {
		$result = $this->field->pre_save(
			'x [fooshortcode] y',
			null,
			null,
			[ 'wysiwyg_allow_shortcode' => 1 ]
		);

		$this->assertStringContainsString( '[fooshortcode]', $result );
	}

	/**
	 * @covers PodsField_WYSIWYG::display
	 */
	public function test_display_default_applies_wpautop() {
		$result = $this->field->display( "a\n\nb", null, [] );

		$this->assertStringContainsString( '<p>', $result );
	}

	/**
	 * @covers PodsField_WYSIWYG::display
	 */
	public function test_display_wpautop_off() {
		$result = $this->field->display(
			"a\n\nb",
			null,
			[ 'wysiwyg_wpautop' => 0 ]
		);

		$this->assertStringNotContainsString( '<p>', $result );
	}

	/**
	 * @covers PodsField_WYSIWYG::display
	 */
	public function test_display_allow_shortcode_on_runs_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->display(
			'hello [fooshortcode]',
			null,
			[
				'wysiwyg_allow_shortcode' => 1,
				'wysiwyg_wpautop'         => 0,
				'wysiwyg_wptexturize'     => 0,
				'wysiwyg_convert_chars'   => 0,
			]
		);

		$this->assertStringContainsString( 'SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_WYSIWYG::display
	 */
	public function test_display_allow_shortcode_off_does_not_run_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->display(
			'hello [fooshortcode]',
			null,
			[
				'wysiwyg_allow_shortcode' => 0,
				'wysiwyg_wpautop'         => 0,
				'wysiwyg_wptexturize'     => 0,
				'wysiwyg_convert_chars'   => 0,
			]
		);

		$this->assertStringNotContainsString( 'SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_WYSIWYG::options
	 */
	public function test_method_exists_options() {
		$this->assertTrue( method_exists( 'PodsField_WYSIWYG', 'options' ) );
	}

	/**
	 * @covers  PodsField_WYSIWYG::options
	 * @depends test_method_exists_options
	 */
	public function test_method_options_key_exists_wysiwyg_min_length() {
		$this->assertArrayHasKey( 'wysiwyg_min_length', $this->field->options() );
	}

	/**
	 * @covers PodsField_WYSIWYG::validate
	 */
	public function test_method_exists_validate() {
		$this->assertTrue( method_exists( 'PodsField_WYSIWYG', 'validate' ), 'PodsField_WYSIWYG::validate does not exist.' );
	}

	/**
	 * @covers  PodsField_WYSIWYG::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_WYSIWYG::strip_html
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate() {
		$this->assertTrue( $this->field->validate( 'foobar' ) );
	}

	/**
	 * @covers  PodsField_WYSIWYG::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_WYSIWYG::strip_html
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_empty_value() {
		$this->assertTrue( $this->field->validate( '' ) );
	}

	/**
	 * @covers  PodsField_WYSIWYG::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_WYSIWYG::strip_html
	 * @uses    PodsField_WYSIWYG::get_min_length_error
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_min_length_below() {
		$errors = $this->field->validate( 'ab', 'my_field', array( 'wysiwyg_min_length' => 3 ) );

		$this->assertIsArray( $errors );
		$this->assertSame( array( 'My Field must be at least 3 characters long.' ), $errors );
	}

	/**
	 * @covers  PodsField_WYSIWYG::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_WYSIWYG::strip_html
	 * @uses    PodsField_WYSIWYG::get_min_length_error
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_min_length_met() {
		$this->assertTrue( $this->field->validate( 'abc', 'my_field', array( 'wysiwyg_min_length' => 3 ) ) );
	}

	/**
	 * @covers  PodsField_WYSIWYG::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_WYSIWYG::strip_html
	 * @uses    PodsField_WYSIWYG::get_min_length_error
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_min_length_not_enforced_on_empty_value() {
		$this->assertTrue( $this->field->validate( '', 'my_field', array( 'wysiwyg_min_length' => 3 ) ) );
	}

	/**
	 * @covers  PodsField_WYSIWYG::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_WYSIWYG::strip_html
	 * @uses    PodsField_WYSIWYG::get_min_length_error
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_min_length_default_disabled() {
		$this->assertTrue( $this->field->validate( 'a' ) );
	}
}
