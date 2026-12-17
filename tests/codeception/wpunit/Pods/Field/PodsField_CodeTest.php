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
	 * @covers PodsField_Code::always_allows_html
	 */
	public function test_always_allows_html_is_true() {
		$this->assertTrue( $this->field->always_allows_html() );
	}

	/**
	 * @covers PodsField_Code::normalize_options
	 */
	public function test_normalize_options_defaults() {
		$options = $this->field->normalize_options( [] );

		$this->assertArrayNotHasKey( 'code_allow_html', $options );
		$this->assertSame( 1, $options['code_sanitize_html'] );
		$this->assertSame( 1, $options['code_allow_iframe'] );
		$this->assertSame( 1, $options['code_allow_embed'] );
		$this->assertSame( 0, $options['code_allow_shortcode'] );
		$this->assertSame( 1, $options['code_trim'] );
	}

	/**
	 * @covers PodsField_Code::display
	 */
	public function test_display_keeps_iframe_when_sanitize_and_iframe_on() {
		$iframe = '<iframe src="https://maps.example/embed?q=1" width="600" height="450" loading="lazy" title="Map"></iframe>';

		$result = $this->field->display(
			'  ' . $iframe . '  ',
			null,
			[
				'code_sanitize_html' => 1,
				'code_allow_iframe'  => 1,
			]
		);

		$this->assertStringContainsString( '<iframe', $result );
		$this->assertStringContainsString( 'src="https://maps.example/embed?q=1"', $result );
		$this->assertStringContainsString( 'loading="lazy"', $result );
	}

	/**
	 * @covers PodsField_Code::display
	 */
	public function test_display_removes_iframe_when_iframe_off() {
		$iframe = '<iframe src="https://maps.example/embed"></iframe>';

		$result = $this->field->display(
			$iframe,
			null,
			[
				'code_sanitize_html' => 1,
				'code_allow_iframe'  => 0,
				'code_allow_embed'   => 0,
			]
		);

		$this->assertStringNotContainsString( '<iframe', $result );
	}

	/**
	 * @covers PodsField_Code::display
	 * @covers PodsField_Code::pre_save
	 */
	public function test_display_and_pre_save_strip_script_but_keep_iframe() {
		$input = '<iframe src="https://maps.example/embed"></iframe><script>alert(1)</script>';

		$options = [
			'code_sanitize_html' => 1,
			'code_allow_iframe'  => 1,
		];

		$saved   = $this->field->pre_save( $input, null, null, $options );
		$display = $this->field->display( $input, null, $options );

		$this->assertStringContainsString( '<iframe', $saved );
		$this->assertStringContainsString( '<iframe', $display );
		$this->assertStringNotContainsString( '<script>', $saved );
		$this->assertStringNotContainsString( '<script>', $display );
		$this->assertStringNotContainsString( 'alert(1)', $saved );
		$this->assertStringNotContainsString( 'alert(1)', $display );
	}

	/**
	 * @covers PodsField_Code::display
	 */
	public function test_display_keeps_embed_when_sanitize_and_embed_on() {
		$embed = '<embed src="https://example.com/media.swf" type="application/x-shockwave-flash" width="400" height="300">';

		$result = $this->field->display(
			$embed,
			null,
			[
				'code_sanitize_html' => 1,
				'code_allow_embed'   => 1,
			]
		);

		$this->assertStringContainsString( '<embed', $result );
		$this->assertStringContainsString( 'src="https://example.com/media.swf"', $result );
	}

	/**
	 * @covers PodsField_Code::display
	 */
	public function test_display_removes_embed_when_embed_off() {
		$embed = '<embed src="https://example.com/media.swf" type="application/x-shockwave-flash" width="400" height="300">';

		$result = $this->field->display(
			$embed,
			null,
			[
				'code_sanitize_html' => 1,
				'code_allow_iframe'  => 0,
				'code_allow_embed'   => 0,
			]
		);

		$this->assertStringNotContainsString( '<embed', $result );
	}

	/**
	 * @covers PodsField_Code::display
	 */
	public function test_display_sanitize_html_off_keeps_raw_iframe() {
		$iframe = '<iframe src="https://maps.example/embed"></iframe>';

		$result = $this->field->display(
			$iframe,
			null,
			[
				'code_sanitize_html' => 0,
				'code_allow_iframe'  => 0,
			]
		);

		$this->assertSame( $iframe, $result );
	}

	/**
	 * @covers PodsField_Code::display
	 */
	public function test_display_keeps_safe_html_tags() {
		$result = $this->field->display(
			'<em>code</em> sample',
			null,
			[ 'code_sanitize_html' => 1 ]
		);

		$this->assertStringContainsString( '<em>code</em>', $result );
		$this->assertStringContainsString( 'sample', $result );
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
			[
				'code_allow_shortcode' => 1,
				'code_sanitize_html'   => 0,
			]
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
			[
				'code_allow_shortcode' => 0,
				'code_sanitize_html'   => 0,
			]
		);

		$this->assertStringNotContainsString( 'SHORTCODE', $result );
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

	/**
	 * @covers PodsField_Code::maybe_sanitize_output
	 */
	public function test_maybe_sanitize_output_preserves_object_type_with_iframe_allowlist() {
		$value       = new class() {
			public $html = '<iframe src="https://maps.example/embed"></iframe><script>alert(1)</script>';
		};
		$value_class = get_class( $value );

		$result = $this->field->maybe_sanitize_output(
			$value,
			[
				'code_sanitize_html' => 1,
				'code_allow_iframe'  => 1,
			]
		);

		$this->assertInstanceOf( $value_class, $result );
		$this->assertStringContainsString( '<iframe', $result->html );
		$this->assertStringNotContainsString( '<script>', $result->html );
		$this->assertStringNotContainsString( 'alert(1)', $result->html );
	}
}
