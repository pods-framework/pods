<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods\API\Whatsit\Value_Field;
use Pods\Whatsit\Field;
use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_Text;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_Text
 */
class PodsField_TextTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_Text
	 */
	private $field;

	public function setUp(): void {
		$this->field = new PodsField_Text();
	}

	public function tearDown(): void {
		if ( shortcode_exists( 'fooshortcode' ) ) {
			remove_shortcode( 'fooshortcode' );
		}

		unset( $this->field );
	}

	/**
	 * @covers PodsField_Text::options
	 */
	public function test_method_exists_options() {
		$this->assertTrue( method_exists( 'PodsField_Text', 'options' ) );
	}

	/**
	 * @covers  PodsField_Text::options
	 * @depends test_method_exists_options
	 */
	public function test_method_options_returns_array() {
		$this->assertIsArray( $this->field->options() );
	}

	/**
	 * @covers  PodsField_Text::options
	 * @depends test_method_exists_options
	 */
	public function test_method_options_key_exists_output_options() {
		$this->assertArrayHasKey( 'output_options', $this->field->options() );
	}

	/**
	 * @covers  PodsField_Text::options
	 * @depends test_method_exists_options
	 */
	public function test_method_options_key_exists_text_allowed_html_tags() {
		$this->assertArrayHasKey( 'text_allowed_html_tags', $this->field->options() );
	}

	/**
	 * @covers  PodsField_Text::options
	 * @depends test_method_exists_options
	 */
	public function test_method_options_key_exists_text_max_length() {
		$this->assertArrayHasKey( 'text_max_length', $this->field->options() );
	}

	/**
	 * @covers  PodsField_Text::options
	 * @depends test_method_exists_options
	 */
	public function test_method_options_key_exists_text_min_length() {
		$this->assertArrayHasKey( 'text_min_length', $this->field->options() );
	}

	/**
	 * @covers PodsField_Text::schema
	 */
	public function test_method_exists_schema() {
		$this->assertTrue( method_exists( 'PodsField_Text', 'schema' ) );
	}

	/**
	 * @covers  PodsField_Text::schema
	 * @depends test_method_exists_schema
	 */
	public function test_method_schema_returns_string() {
		$this->assertIsString( $this->field->schema() );
	}

	/**
	 * @covers  PodsField_Text::schema
	 * @depends test_method_exists_schema
	 * @uses    ::pods_v
	 */
	public function test_method_schema_returns_varchar_default() {
		$this->assertEquals( 'VARCHAR(255)', $this->field->schema() );
	}

	/**
	 * @covers  PodsField_Text::schema
	 * @depends test_method_exists_schema
	 * @uses    ::pods_v
	 */
	public function test_method_schema_returns_longtext() {
		$this->assertEquals( 'LONGTEXT', $this->field->schema( array( 'text_max_length' => 16777216 ) ) );
	}

	/**
	 * @covers  PodsField_Text::display
	 */
	public function test_method_exists_display() {
		$this->assertTrue( method_exists( 'PodsField_Text', 'display' ) );
	}

	/**
	 * @covers  PodsField_Text::display
	 * @depends test_method_exists_display
	 * @uses    PodsField_Text::strip_html
	 * @uses    ::pods_v
	 */
	public function test_method_display_defaults() {
		$this->assertEquals( '', $this->field->display() );
	}

	/**
	 * @covers  PodsField_Text::display
	 * @depends test_method_exists_display
	 * @uses    PodsField_Text::strip_html
	 * @uses    ::pods_v
	 */
	public function test_method_display_value() {
		$this->assertEquals( 'foo', $this->field->display( 'foo' ) );
	}

	/**
	 * @covers  PodsField_Text::display
	 * @depends test_method_exists_display
	 * @uses    PodsField_Text::strip_html
	 * @uses    ::pods_v
	 */
	public function test_method_display_value_allow_shortcode() {
		add_shortcode( 'fooshortcode', static function() {
			return 'foobar';
		} );

		$this->assertEquals( 'foobar', $this->field->display( '[fooshortcode]content not used[/fooshortcode]', 'bar', array( 'text_allow_shortcode' => 1 ) ) );
		$this->assertEquals( '', $this->field->display( '[fooshortcode]content not used[/fooshortcode]', 'bar', array( 'text_allow_shortcode' => 0 ) ) );
		$this->assertEquals( '', $this->field->display( '[fooshortcode]content not used[/fooshortcode]', 'bar' ) );
	}

	/**
	 * @covers PodsField_Text::pre_save
	 */
	public function test_method_exists_pre_save() {
		$this->assertTrue( method_exists( 'PodsField_Text', 'pre_save' ), 'PodsField_Text::pre_save does not exist.' );
	}

	/**
	 * @covers  PodsField_Text::pre_save
	 * @depends test_method_exists_pre_save
	 * @uses    PodsField_Text::strip_html
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_pre_save_defaults() {
		$this->assertEquals( 'foo', $this->field->pre_save( 'foo' ) );
	}

	/**
	 * @covers  PodsField_Text::pre_save
	 * @depends test_method_exists_pre_save
	 * @uses    PodsField_Text::strip_html
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_pre_save_truncate() {
		$this->assertEquals( 'foo', $this->field->pre_save( 'foobar', null, null, array( 'text_max_length' => 3 ) ) );
	}

	/**
	 * @covers PodsField_Text::validate
	 */
	public function test_method_exists_validate() {
		$this->assertTrue( method_exists( 'PodsField_Text', 'validate' ), 'PodsField_Text::validate does not exist.' );
	}

	/**
	 * @covers  PodsField_Text::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_Text::strip_html
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate() {
		$this->assertTrue( $this->field->validate( 'foobar' ) );
	}

	/**
	 * @covers  PodsField_Text::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_Text::strip_html
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_empty_value() {
		$this->assertTrue( $this->field->validate( '' ) );
	}

	/**
	 * @covers  PodsField_Text::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_Text::strip_html
	 * @uses    PodsField_Text::get_min_length_error
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_min_length_below() {
		$errors = $this->field->validate( 'ab', 'my_field', array( 'text_min_length' => 3 ) );

		$this->assertIsArray( $errors );
		$this->assertSame( array( 'My Field must be at least 3 characters long.' ), $errors );
	}

	/**
	 * @covers  PodsField_Text::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_Text::strip_html
	 * @uses    PodsField_Text::get_min_length_error
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_min_length_met() {
		$this->assertTrue( $this->field->validate( 'abc', 'my_field', array( 'text_min_length' => 3 ) ) );
	}

	/**
	 * @covers  PodsField_Text::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_Text::strip_html
	 * @uses    PodsField_Text::get_min_length_error
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_min_length_not_enforced_on_empty_value() {
		$this->assertTrue( $this->field->validate( '', 'my_field', array( 'text_min_length' => 3 ) ) );
	}

	/**
	 * @covers  PodsField_Text::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_Text::strip_html
	 * @uses    PodsField_Text::get_min_length_error
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_min_length_default_disabled() {
		$this->assertTrue( $this->field->validate( 'a' ) );
	}

	/**
	 * @covers PodsField_Text::ui
	 */
	public function test_method_exists_ui() {
		$this->assertTrue( method_exists( 'PodsField_Text', 'ui' ), 'PodsField_Text::ui does not exist.' );
	}

	/**
	 * @covers  PodsField_Text::ui
	 * @depends test_method_exists_ui
	 */
	public function test_method_ui() {
		$this->assertEquals( 'foo', $this->field->ui( 1, 'foo' ) );
	}

	/**
	 * @covers PodsField_Text::strip_html
	 */
	public function test_method_exists_strip_html() {
		$this->assertTrue( method_exists( 'PodsField_Text', 'strip_html' ), 'PodsField_Text::strip_html does not exist.' );
	}

	/**
	 * @covers  PodsField_Text::strip_html
	 * @depends test_method_exists_strip_html
	 * @uses    ::pods_v
	 */
	public function test_method_strip_html_array_value() {
		$this->assertEquals( array( 'foo', 'bar', 'baz' ), $this->field->strip_html( array( '<em>foo</em>', 'bar', 'baz' ) ) );
	}

	/**
	 * @covers  PodsField_Text::strip_html
	 * @depends test_method_exists_strip_html
	 */
	public function test_method_strip_html_empty_array_value() {
		$this->assertEquals( array(), $this->field->strip_html( array() ) );
	}

	/**
	 * @covers  PodsField_Text::strip_html
	 * @depends test_method_exists_strip_html
	 * @uses    ::pods_v
	 */
	public function test_method_strip_html_defaults() {
		$this->assertEquals( 'foo', $this->field->strip_html( '<em>foo</em>' ) );
	}

	/**
	 * @covers  PodsField_Text::strip_html
	 * @depends test_method_exists_strip_html
	 * @uses    ::pods_v
	 */
	public function test_method_strip_html_default_options() {
		$this->assertEquals( 'foo', $this->field->strip_html( '<strong><em><a href="#"><ul><li><ol><li><b><i>foo</i></b></li></ol></li></ul></a></em></strong>', $this->field->options() ) );
	}

	/**
	 * @covers  PodsField_Text::strip_html
	 * @depends test_method_exists_strip_html
	 * @uses    ::pods_v
	 */
	public function test_method_strip_html_default_tags_allowed() {
		$options['text_allow_html']        = 1;
		$options['text_allowed_html_tags'] = 'strong em a ul ol li b i';

		$this->assertEquals( '<strong><em><a href="#"><ul><li><ol><li><b><i>foo</i></b></li></ol></li></ul></a></em></strong>', $this->field->strip_html( '<strong><em><a href="#"><ul><li><ol><li><b><i>foo</i></b></li></ol></li></ul></a></em></strong>', $options ) );
	}

	/**
	 * @covers  PodsField_Text::strip_html
	 * @depends test_method_exists_strip_html
	 * @uses    ::pods_v
	 */
	public function test_method_strip_html_br_tags_allowed() {
		$options['text_allow_html']        = 1;
		$options['text_allowed_html_tags'] = 'br';

		$this->assertEquals( 'foo<br />', $this->field->strip_html( 'foo<br />', $options ) );
	}

	/**
	 * @covers  PodsField_Text::strip_html
	 * @depends test_method_exists_strip_html
	 * @uses    ::pods_v
	 */
	public function test_method_strip_html_hr_tags_allowed() {
		$options['text_allow_html']        = 1;
		$options['text_allowed_html_tags'] = 'hr';

		$this->assertEquals( 'foo<hr />', $this->field->strip_html( 'foo<hr />', $options ) );
	}

	/**
	 * @covers  PodsField_Text::strip_html
	 * @depends test_method_exists_strip_html
	 * @uses    ::pods_v
	 */
	public function test_method_strip_html_tags_allowed() {
		$options['text_allow_html']        = 1;
		$options['text_allowed_html_tags'] = 'strong em';

		$this->assertEquals( '<strong><em>foo</em></strong>', $this->field->strip_html( '<div><strong><em>foo</em></strong></div>', $options ) );
	}

	/**
	 * @covers PodsField_Text::normalize_options
	 */
	public function test_method_exists_normalize_options() {
		$this->assertTrue( method_exists( 'PodsField_Text', 'normalize_options' ) );
	}

	/**
	 * @covers  PodsField_Text::normalize_options
	 * @depends test_method_exists_normalize_options
	 */
	public function test_method_normalize_options_null_applies_defaults() {
		$options = $this->field->normalize_options( null );

		$this->assertIsArray( $options );
		$this->assertSame( 0, $options['text_allow_html'] );
		$this->assertSame( 1, $options['text_sanitize_html'] );
		$this->assertSame( 0, $options['text_allow_shortcode'] );
		$this->assertSame( 1, $options['text_trim'] );
	}

	/**
	 * @covers  PodsField_Text::normalize_options
	 * @depends test_method_exists_normalize_options
	 */
	public function test_method_normalize_options_preserves_set_values() {
		$options = $this->field->normalize_options( [
			'text_allow_html' => 1,
			'text_trim'       => 0,
		] );

		$this->assertSame( 1, $options['text_allow_html'] );
		$this->assertSame( 0, $options['text_trim'] );
		$this->assertSame( 1, $options['text_sanitize_html'] );
	}

	/**
	 * @covers  PodsField_Text::normalize_options
	 * @depends test_method_exists_normalize_options
	 */
	public function test_method_normalize_options_object() {
		$options = $this->field->normalize_options( (object) [ 'text_max_length' => 100 ] );

		$this->assertIsArray( $options );
		$this->assertSame( 100, $options['text_max_length'] );
		$this->assertSame( 0, $options['text_allow_html'] );
	}

	/**
	 * @covers  PodsField_Text::normalize_options
	 * @depends test_method_exists_normalize_options
	 */
	public function test_method_normalize_options_whatsit_field_preserves_args() {
		$field_options = new Field(
			[
				'name'            => 'plain_text',
				'type'            => 'text',
				'text_max_length' => 100,
				'text_allow_html' => 1,
			]
		);

		$options = $this->field->normalize_options( $field_options );

		$this->assertIsArray( $options );
		$this->assertSame( 100, $options['text_max_length'] );
		$this->assertSame( 1, $options['text_allow_html'] );
		$this->assertSame( 1, $options['text_sanitize_html'] );
	}

	/**
	 * @covers  PodsField_Text::normalize_options
	 * @depends test_method_exists_normalize_options
	 */
	public function test_method_normalize_options_value_field_preserves_args() {
		$field_options = new Value_Field(
			new Field(
				[
					'name'            => 'plain_text',
					'type'            => 'text',
					'text_max_length' => 100,
					'text_allow_html' => 1,
				]
			)
		);

		$options = $this->field->normalize_options( $field_options );

		$this->assertIsArray( $options );
		$this->assertSame( 100, $options['text_max_length'] );
		$this->assertSame( 1, $options['text_allow_html'] );
		$this->assertSame( 1, $options['text_sanitize_html'] );
	}

	/**
	 * @covers PodsField_Text::strip_and_trim
	 */
	public function test_method_exists_strip_and_trim() {
		$this->assertTrue( method_exists( 'PodsField_Text', 'strip_and_trim' ) );
	}

	/**
	 * @covers  PodsField_Text::strip_and_trim
	 * @depends test_method_exists_strip_and_trim
	 */
	public function test_method_strip_and_trim_strips_html_by_default() {
		$this->assertEquals( 'foo', $this->field->strip_and_trim( '  <em>foo</em>  ', [] ) );
	}

	/**
	 * @covers  PodsField_Text::strip_and_trim
	 * @depends test_method_exists_strip_and_trim
	 */
	public function test_method_strip_and_trim_strips_shortcodes_when_not_allowed() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->strip_and_trim( 'before [fooshortcode] after', [] );

		$this->assertStringNotContainsString( '[fooshortcode]', $result );
		$this->assertStringNotContainsString( 'SHORTCODE', $result );
	}

	/**
	 * @covers  PodsField_Text::trim_whitespace
	 */
	public function test_method_trim_whitespace_missing_trim_key_trims_after_normalize() {
		$options = $this->field->normalize_options( [] );

		unset( $options['text_trim'] );

		/*
		 * After normalize_options defaults are applied; when the key is missing again,
		 * trim_whitespace last-resort fallback is now 1.
		 */
		$this->assertEquals( 'foo', $this->field->trim_whitespace( '  foo  ', $options ) );
	}

	/**
	 * @covers  PodsField_Text::trim_whitespace
	 */
	public function test_method_trim_whitespace_trim_extra_lines() {
		$options = [
			'text_trim'             => 1,
			'text_trim_extra_lines' => 1,
			'text_trim_lines'       => 0,
			'text_trim_p_brs'       => 0,
		];

		$input    = "line1\n\n\n\nline2";
		$expected = "line1\n\nline2";

		$this->assertEquals( $expected, $this->field->trim_whitespace( $input, $options ) );
	}

	/**
	 * @covers  PodsField_Text::display
	 */
	public function test_method_display_does_not_run_shortcodes_when_option_absent() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->display( 'hello [fooshortcode]', null, [] );

		$this->assertStringNotContainsString( 'SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_Text::pre_save
	 */
	public function test_pre_save_default_strips_html_shortcodes_and_trims() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->pre_save( '  <em>hello</em> [fooshortcode]  ', null, null, [] );

		$this->assertEquals( 'hello', $result );
	}

	/**
	 * @covers PodsField_Text::pre_save
	 */
	public function test_pre_save_allow_html_on_keeps_allowed_tags() {
		$options = [
			'text_allow_html'        => 1,
			'text_allowed_html_tags' => 'strong em',
			'text_sanitize_html'     => 1,
		];

		$result = $this->field->pre_save( '<div><strong>ok</strong></div><script>bad</script>', null, null, $options );

		$this->assertStringContainsString( '<strong>ok</strong>', $result );
		$this->assertStringNotContainsString( '<div>', $result );
		$this->assertStringNotContainsString( '<script>', $result );
	}

	/**
	 * @covers PodsField_Text::pre_save
	 */
	public function test_pre_save_allow_html_off_strips_all_tags() {
		$options = [
			'text_allow_html' => 0,
		];

		$result = $this->field->pre_save( '<strong>ok</strong>', null, null, $options );

		$this->assertEquals( 'ok', $result );
	}

	/**
	 * @covers PodsField_Text::pre_save
	 */
	public function test_pre_save_sanitize_html_off_keeps_disallowed_attributes_when_html_allowed() {
		$options = [
			'text_allow_html'        => 1,
			'text_allowed_html_tags' => 'a',
			'text_sanitize_html'     => 0,
		];

		$result = $this->field->pre_save( '<a href="https://example.com" onclick="alert(1)">x</a>', null, null, $options );

		$this->assertStringContainsString( 'onclick=', $result );
	}

	/**
	 * @covers PodsField_Text::pre_save
	 */
	public function test_pre_save_sanitize_html_on_removes_disallowed_attributes_when_html_allowed() {
		$options = [
			'text_allow_html'        => 1,
			'text_allowed_html_tags' => 'a',
			'text_sanitize_html'     => 1,
		];

		$result = $this->field->pre_save( '<a href="https://example.com" onclick="alert(1)">x</a>', null, null, $options );

		$this->assertStringNotContainsString( 'onclick=', $result );
		$this->assertStringContainsString( 'href=', $result );
	}

	/**
	 * @covers PodsField_Text::pre_save
	 */
	public function test_pre_save_allow_shortcode_on_keeps_shortcode_markup() {
		$options = [
			'text_allow_shortcode' => 1,
		];

		$result = $this->field->pre_save( 'before [fooshortcode] after', null, null, $options );

		$this->assertStringContainsString( '[fooshortcode]', $result );
	}

	/**
	 * @covers PodsField_Text::pre_save
	 */
	public function test_pre_save_trim_off_still_trims_when_html_not_allowed() {
		$options = [
			'text_trim'       => 0,
			'text_allow_html' => 0,
		];

		/*
		 * When HTML is not allowed, wp_strip_all_tags() always trims as a byproduct
		 * even if text_trim is disabled.
		 */
		$result = $this->field->pre_save( '  hello  ', null, null, $options );

		$this->assertEquals( 'hello', $result );
	}

	/**
	 * @covers PodsField_Text::pre_save
	 */
	public function test_pre_save_trim_off_preserves_edge_whitespace_when_html_allowed() {
		$options = [
			'text_trim'       => 0,
			'text_allow_html' => 1,
		];

		$result = $this->field->pre_save( '  hello  ', null, null, $options );

		$this->assertEquals( '  hello  ', $result );
	}

	/**
	 * @covers PodsField_Text::pre_save
	 */
	public function test_pre_save_max_length_truncates() {
		$options = [
			'text_max_length' => 5,
		];

		$result = $this->field->pre_save( 'abcdefghij', null, null, $options );

		$this->assertEquals( 'abcde', $result );
	}

	/**
	 * @covers PodsField_Text::display
	 */
	public function test_display_allow_shortcode_on_runs_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$options = [
			'text_allow_shortcode' => 1,
		];

		$result = $this->field->display( 'hello [fooshortcode]', null, $options );

		$this->assertEquals( 'hello SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_Text::display
	 */
	public function test_display_allow_shortcode_off_strips_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$options = [
			'text_allow_shortcode' => 0,
		];

		$result = $this->field->display( 'hello [fooshortcode]', null, $options );

		$this->assertEquals( 'hello', $result );
		$this->assertStringNotContainsString( 'SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_Text::display
	 */
	public function test_display_and_pre_save_match_for_default_options() {
		$input = '  <em>value</em>  ';

		$this->assertEquals(
			$this->field->pre_save( $input, null, null, [] ),
			$this->field->display( $input, null, [] )
		);
	}
}
