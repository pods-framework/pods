<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_HTML;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_HTML
 */
class PodsField_HtmlTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_HTML
	 */
	private $field;

	public function setUp(): void {
		$this->field = new PodsField_HTML();
	}

	public function tearDown(): void {
		if ( shortcode_exists( 'fooshortcode' ) ) {
			remove_shortcode( 'fooshortcode' );
		}

		unset( $this->field );
	}

	/**
	 * @covers PodsField_HTML::normalize_options
	 */
	public function test_normalize_options_defaults() {
		$options = $this->field->normalize_options( [] );

		$this->assertSame( 0, $options['html_allow_shortcode'] );
		$this->assertSame( 1, $options['html_wpautop'] );
		$this->assertSame( 1, $options['html_trim'] );
		$this->assertArrayNotHasKey( 'html_allow_html', $options );
	}

	/**
	 * @covers PodsField_HTML::display
	 */
	public function test_display_uses_html_content_when_value_empty() {
		$result = $this->field->display(
			'',
			null,
			[
				'html_content'            => '<strong>from options</strong>',
				'html_wpautop'            => 0,
				'html_wptexturize'        => 0,
				'html_convert_chars'      => 0,
				'html_allow_shortcode'    => 0,
			]
		);

		$this->assertStringContainsString( '<strong>from options</strong>', $result );
	}

	/**
	 * @covers PodsField_HTML::display
	 */
	public function test_display_forces_allow_html() {
		$result = $this->field->display(
			'<em>kept</em>',
			null,
			[
				'html_wpautop'       => 0,
				'html_wptexturize'   => 0,
				'html_convert_chars' => 0,
			]
		);

		$this->assertStringContainsString( '<em>kept</em>', $result );
	}

	/**
	 * @covers PodsField_HTML::display
	 */
	public function test_display_wpautop_on_and_off() {
		$with_autop = $this->field->display(
			"a\n\nb",
			null,
			[
				'html_wpautop'       => 1,
				'html_wptexturize'   => 0,
				'html_convert_chars' => 0,
			]
		);
		$without_autop = $this->field->display(
			"a\n\nb",
			null,
			[
				'html_wpautop'       => 0,
				'html_wptexturize'   => 0,
				'html_convert_chars' => 0,
			]
		);

		$this->assertStringContainsString( '<p>', $with_autop );
		$this->assertStringNotContainsString( '<p>', $without_autop );
	}

	/**
	 * @covers PodsField_HTML::display
	 */
	public function test_display_allow_shortcode_on_runs_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->display(
			'hello [fooshortcode]',
			null,
			[
				'html_allow_shortcode' => 1,
				'html_wpautop'         => 0,
				'html_wptexturize'     => 0,
				'html_convert_chars'   => 0,
			]
		);

		$this->assertStringContainsString( 'SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_HTML::display
	 */
	public function test_display_allow_shortcode_off_does_not_run_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->display(
			'hello [fooshortcode]',
			null,
			[
				'html_allow_shortcode' => 0,
				'html_wpautop'         => 0,
				'html_wptexturize'     => 0,
				'html_convert_chars'   => 0,
			]
		);

		$this->assertStringNotContainsString( 'SHORTCODE', $result );
	}
}
