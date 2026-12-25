<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_Heading;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_Heading
 */
class PodsField_HeadingTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_Heading
	 */
	private $field;

	public function setUp(): void {
		$this->field = new PodsField_Heading();
	}

	public function tearDown(): void {
		if ( shortcode_exists( 'fooshortcode' ) ) {
			remove_shortcode( 'fooshortcode' );
		}

		unset( $this->field );
	}

	/**
	 * @covers PodsField_Heading::normalize_options
	 */
	public function test_normalize_options_defaults() {
		$options = $this->field->normalize_options( [] );

		$this->assertSame( 1, $options['heading_allow_html'] );
		$this->assertSame( 1, $options['heading_sanitize_html'] );
		$this->assertSame( 0, $options['heading_allow_shortcode'] );
		$this->assertSame( 1, $options['heading_wptexturize'] );
		$this->assertArrayNotHasKey( 'heading_trim', $options );
	}

	/**
	 * @covers PodsField_Heading::display
	 */
	public function test_display_uses_label_when_value_empty() {
		$result = $this->field->display(
			'',
			null,
			[
				'label'                 => '<strong>Heading Label</strong>',
				'heading_wptexturize'   => 0,
				'heading_allow_shortcode' => 0,
			]
		);

		$this->assertStringContainsString( '<strong>Heading Label</strong>', $result );
	}

	/**
	 * @covers PodsField_Heading::display
	 */
	public function test_display_allow_html_off_strips_tags() {
		$result = $this->field->display(
			'<em>Title</em>',
			null,
			[
				'heading_allow_html'    => 0,
				'heading_wptexturize'   => 0,
				'heading_allow_shortcode' => 0,
			]
		);

		$this->assertEquals( 'Title', $result );
	}

	/**
	 * @covers PodsField_Heading::display
	 */
	public function test_display_allow_html_on_keeps_tags() {
		$result = $this->field->display(
			'<em>Title</em>',
			null,
			[
				'heading_allow_html'      => 1,
				'heading_wptexturize'     => 0,
				'heading_allow_shortcode' => 0,
			]
		);

		$this->assertStringContainsString( '<em>Title</em>', $result );
	}

	/**
	 * @covers PodsField_Heading::display
	 */
	public function test_display_allow_shortcode_on_runs_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->display(
			'Hi [fooshortcode]',
			null,
			[
				'heading_allow_shortcode' => 1,
				'heading_wptexturize'     => 0,
			]
		);

		$this->assertStringContainsString( 'SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_Heading::display
	 */
	public function test_display_allow_shortcode_off_does_not_run_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->display(
			'Hi [fooshortcode]',
			null,
			[
				'heading_allow_shortcode' => 0,
				'heading_wptexturize'     => 0,
			]
		);

		$this->assertStringNotContainsString( 'SHORTCODE', $result );
	}
}
