<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_Code;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_Code
 */
class PodsField_CodeTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_Code
	 */
	private $field;

	public function setUp(): void {
		$this->field = new PodsField_Code();
	}

	public function tearDown(): void {
		if ( shortcode_exists( 'fooshortcode' ) ) {
			remove_shortcode( 'fooshortcode' );
		}

		unset( $this->field );
	}

	/**
	 * @covers PodsField_Code::normalize_options
	 */
	public function test_normalize_options_has_no_allow_html_key() {
		$options = $this->field->normalize_options( [] );

		$this->assertArrayNotHasKey( 'code_allow_html', $options );
		$this->assertSame( 1, $options['code_sanitize_html'] );
		$this->assertSame( 0, $options['code_allow_shortcode'] );
		$this->assertSame( 1, $options['code_trim'] );
	}

	/**
	 * @covers PodsField_Code::pre_save
	 * @covers PodsField_Code::display
	 */
	public function test_display_strips_html_same_as_pre_save() {
		$input = '  <em>code</em> sample  ';

		$saved   = $this->field->pre_save( $input, null, null, [] );
		$display = $this->field->display( $input, null, [] );

		$this->assertEquals( 'code sample', $saved );
		$this->assertEquals( $saved, $display );
	}

	/**
	 * @covers PodsField_Code::pre_save
	 */
	public function test_pre_save_always_strips_html() {
		$result = $this->field->pre_save( '<script>alert(1)</script>code', null, null, [] );

		/*
		 * Script/style element content is removed (same as wp_strip_all_tags),
		 * not merely the tags, so only the trailing text remains.
		 */
		$this->assertEquals( 'code', $result );
		$this->assertStringNotContainsString( '<script>', $result );
		$this->assertStringNotContainsString( 'alert(1)', $result );
	}

	/**
	 * @covers PodsField_Code::pre_save
	 */
	public function test_pre_save_allow_shortcode_on_keeps_markup() {
		$result = $this->field->pre_save(
			'x [fooshortcode] y',
			null,
			null,
			[ 'code_allow_shortcode' => 1 ]
		);

		$this->assertStringContainsString( '[fooshortcode]', $result );
	}

	/**
	 * @covers PodsField_Code::pre_save
	 */
	public function test_pre_save_allow_shortcode_off_strips_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->pre_save(
			'x [fooshortcode] y',
			null,
			null,
			[ 'code_allow_shortcode' => 0 ]
		);

		$this->assertStringNotContainsString( '[fooshortcode]', $result );
		$this->assertStringNotContainsString( 'SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_Code::display
	 */
	public function test_display_allow_shortcode_on_runs_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->display(
			'hello [fooshortcode]',
			null,
			[ 'code_allow_shortcode' => 1 ]
		);

		$this->assertEquals( 'hello SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_Code::display
	 */
	public function test_display_allow_shortcode_off_does_not_run_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->display(
			'hello [fooshortcode]',
			null,
			[ 'code_allow_shortcode' => 0 ]
		);

		$this->assertStringNotContainsString( 'SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_Code::display
	 */
	public function test_display_sanitize_html_off_skips_kses() {
		/*
		 * Code always strips tags on strip_and_trim (no allow_html option).
		 * sanitize_html only affects maybe_sanitize_output after that.
		 */
		$result = $this->field->display(
			'plain text',
			null,
			[ 'code_sanitize_html' => 0 ]
		);

		$this->assertEquals( 'plain text', $result );
	}

	/**
	 * @covers PodsField_Code::pre_save
	 */
	public function test_pre_save_max_length_truncates() {
		$result = $this->field->pre_save(
			'abcdefghij',
			null,
			null,
			[ 'code_max_length' => 3 ]
		);

		$this->assertEquals( 'abc', $result );
	}
}
