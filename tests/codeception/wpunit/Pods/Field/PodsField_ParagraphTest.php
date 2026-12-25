<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_Paragraph;
use PodsField_Text;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_Paragraph
 */
class PodsField_ParagraphTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_Paragraph
	 */
	private $field;

	public function setUp(): void {
		$this->field = new PodsField_Paragraph();
	}

	public function tearDown(): void {
		if ( shortcode_exists( 'fooshortcode' ) ) {
			remove_shortcode( 'fooshortcode' );
		}

		unset( $this->field );
	}

	/**
	 * @covers PodsField_Paragraph::normalize_options
	 */
	public function test_normalize_options_allow_html_defaults_on_unlike_text() {
		$paragraph_options = $this->field->normalize_options( [] );
		$text_options      = ( new PodsField_Text() )->normalize_options( [] );

		$this->assertSame( 1, $paragraph_options['paragraph_allow_html'] );
		$this->assertSame( 0, $text_options['text_allow_html'] );
		$this->assertSame( 1, $paragraph_options['paragraph_wpautop'] );
		$this->assertSame( 0, $paragraph_options['paragraph_allow_shortcode'] );
	}

	/**
	 * @covers PodsField_Paragraph::pre_save
	 */
	public function test_pre_save_default_allows_html_and_strips_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->pre_save( '  <strong>ok</strong> [fooshortcode]  ', null, null, [] );

		$this->assertStringContainsString( '<strong>ok</strong>', $result );
		$this->assertStringNotContainsString( '[fooshortcode]', $result );
		$this->assertStringNotContainsString( 'SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_Paragraph::pre_save
	 */
	public function test_pre_save_allow_html_off_strips_all_tags() {
		$result = $this->field->pre_save(
			'<strong>ok</strong>',
			null,
			null,
			[ 'paragraph_allow_html' => 0 ]
		);

		$this->assertEquals( 'ok', $result );
	}

	/**
	 * @covers PodsField_Paragraph::pre_save
	 */
	public function test_pre_save_allow_shortcode_on_keeps_shortcode_markup() {
		$result = $this->field->pre_save(
			'before [fooshortcode] after',
			null,
			null,
			[ 'paragraph_allow_shortcode' => 1 ]
		);

		$this->assertStringContainsString( '[fooshortcode]', $result );
	}

	/**
	 * @covers PodsField_Paragraph::pre_save
	 */
	public function test_pre_save_max_length_truncates() {
		$result = $this->field->pre_save(
			'abcdefghij',
			null,
			null,
			[ 'paragraph_max_length' => 4 ]
		);

		$this->assertEquals( 'abcd', $result );
	}

	/**
	 * @covers PodsField_Paragraph::display
	 */
	public function test_display_default_applies_wpautop() {
		$result = $this->field->display( "line1\n\nline2", null, [] );

		$this->assertStringContainsString( '<p>', $result );
	}

	/**
	 * @covers PodsField_Paragraph::display
	 */
	public function test_display_wpautop_off_skips_paragraphs() {
		$result = $this->field->display(
			"line1\n\nline2",
			null,
			[ 'paragraph_wpautop' => 0 ]
		);

		$this->assertStringNotContainsString( '<p>', $result );
	}

	/**
	 * @covers PodsField_Paragraph::display
	 */
	public function test_display_allow_shortcode_on_runs_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->display(
			'hello [fooshortcode]',
			null,
			[
				'paragraph_allow_shortcode' => 1,
				'paragraph_wpautop'         => 0,
				'paragraph_wptexturize'     => 0,
				'paragraph_convert_chars'   => 0,
			]
		);

		$this->assertStringContainsString( 'SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_Paragraph::display
	 */
	public function test_display_allow_shortcode_off_does_not_run_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->display(
			'hello [fooshortcode]',
			null,
			[
				'paragraph_allow_shortcode' => 0,
				'paragraph_wpautop'         => 0,
				'paragraph_wptexturize'     => 0,
				'paragraph_convert_chars'   => 0,
			]
		);

		$this->assertStringNotContainsString( 'SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_Paragraph::display
	 */
	public function test_display_wptexturize_off_leaves_plain_quotes() {
		$result = $this->field->display(
			'"quoted"',
			null,
			[
				'paragraph_wptexturize'   => 0,
				'paragraph_wpautop'       => 0,
				'paragraph_convert_chars' => 0,
			]
		);

		$this->assertStringContainsString( '"quoted"', $result );
	}

	/**
	 * @covers PodsField_Paragraph::strip_and_trim
	 */
	public function test_strip_and_trim_allows_default_html_tags() {
		$result = $this->field->strip_and_trim( '<strong>foo</strong><script>bar</script>', [] );

		$this->assertStringContainsString( '<strong>foo</strong>', $result );
		$this->assertStringNotContainsString( '<script>', $result );
	}

	/**
	 * @covers PodsField_Paragraph::options
	 */
	public function test_method_exists_options() {
		$this->assertTrue( method_exists( 'PodsField_Paragraph', 'options' ) );
	}

	/**
	 * @covers  PodsField_Paragraph::options
	 * @depends test_method_exists_options
	 */
	public function test_method_options_key_exists_paragraph_min_length() {
		$this->assertArrayHasKey( 'paragraph_min_length', $this->field->options() );
	}

	/**
	 * @covers PodsField_Paragraph::validate
	 */
	public function test_method_exists_validate() {
		$this->assertTrue( method_exists( 'PodsField_Paragraph', 'validate' ), 'PodsField_Paragraph::validate does not exist.' );
	}

	/**
	 * @covers  PodsField_Paragraph::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_Paragraph::strip_html
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate() {
		$this->assertTrue( $this->field->validate( 'foobar' ) );
	}

	/**
	 * @covers  PodsField_Paragraph::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_Paragraph::strip_html
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_empty_value() {
		$this->assertTrue( $this->field->validate( '' ) );
	}

	/**
	 * @covers  PodsField_Paragraph::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_Paragraph::strip_html
	 * @uses    PodsField_Paragraph::get_min_length_error
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_min_length_below() {
		$errors = $this->field->validate( 'ab', 'my_field', array( 'paragraph_min_length' => 3 ) );

		$this->assertIsArray( $errors );
		$this->assertSame( array( 'My Field must be at least 3 characters long.' ), $errors );
	}

	/**
	 * @covers  PodsField_Paragraph::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_Paragraph::strip_html
	 * @uses    PodsField_Paragraph::get_min_length_error
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_min_length_met() {
		$this->assertTrue( $this->field->validate( 'abc', 'my_field', array( 'paragraph_min_length' => 3 ) ) );
	}

	/**
	 * @covers  PodsField_Paragraph::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_Paragraph::strip_html
	 * @uses    PodsField_Paragraph::get_min_length_error
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_min_length_not_enforced_on_empty_value() {
		$this->assertTrue( $this->field->validate( '', 'my_field', array( 'paragraph_min_length' => 3 ) ) );
	}

	/**
	 * @covers  PodsField_Paragraph::validate
	 * @depends test_method_exists_validate
	 * @uses    PodsField_Paragraph::strip_html
	 * @uses    PodsField_Paragraph::get_min_length_error
	 * @uses    ::pods_v
	 * @uses    ::pods_mb_strlen
	 * @uses    ::pods_mb_substr
	 */
	public function test_method_validate_min_length_default_disabled() {
		$this->assertTrue( $this->field->validate( 'a' ) );
	}
}
