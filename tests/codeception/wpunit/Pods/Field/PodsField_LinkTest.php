<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_Link;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_Link
 */
class PodsField_LinkTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_Link
	 */
	private $field;

	public function setUp(): void {
		$this->field = new PodsField_Link();
	}

	public function tearDown(): void {
		if ( shortcode_exists( 'fooshortcode' ) ) {
			remove_shortcode( 'fooshortcode' );
		}

		unset( $this->field );
	}

	/**
	 * @covers PodsField_Link::normalize_options
	 */
	public function test_normalize_options_defaults() {
		$options = $this->field->normalize_options( [] );

		$this->assertSame( 0, $options['link_allow_html'] );
		$this->assertSame( 0, $options['link_allow_shortcode'] );
		$this->assertSame( 'strong em a ul ol li b i', $options['link_allowed_html_tags'] );
	}

	/**
	 * @covers PodsField_Link::pre_save
	 */
	public function test_pre_save_strips_html_from_url_text_and_target_by_default() {
		$result = $this->field->pre_save(
			[
				'url'    => '<em>https://example.com</em>',
				'text'   => '<strong>Click</strong>',
				'target' => '<em>_blank</em>',
			],
			null,
			null,
			[]
		);

		$this->assertStringNotContainsString( '<em>', $result['url'] );
		$this->assertStringContainsString( 'example.com', $result['url'] );
		$this->assertEquals( 'Click', $result['text'] );
		$this->assertEquals( '_blank', $result['target'] );
	}

	/**
	 * @covers PodsField_Link::pre_save
	 */
	public function test_pre_save_allow_html_on_keeps_text_tags() {
		$result = $this->field->pre_save(
			[
				'url'  => 'https://example.com',
				'text' => '<strong>Click</strong>',
			],
			null,
			null,
			[
				'link_allow_html'        => 1,
				'link_allowed_html_tags' => 'strong',
				'link_sanitize_html'     => 1,
			]
		);

		$this->assertStringContainsString( '<strong>Click</strong>', $result['text'] );
	}

	/**
	 * @covers PodsField_Link::pre_save
	 */
	public function test_pre_save_new_window_default_sets_blank_target() {
		$result = $this->field->pre_save(
			[
				'url' => 'https://example.com',
			],
			null,
			null,
			[ 'link_new_window' => 1 ]
		);

		$this->assertEquals( '_blank', $result['target'] );
	}

	/**
	 * @covers PodsField_Link::pre_save
	 */
	public function test_pre_save_allow_shortcode_on_keeps_text_shortcode() {
		$result = $this->field->pre_save(
			[
				'url'  => 'https://example.com',
				'text' => 'Go [fooshortcode]',
			],
			null,
			null,
			[ 'link_allow_shortcode' => 1 ]
		);

		$this->assertStringContainsString( '[fooshortcode]', $result['text'] );
	}

	/**
	 * @covers PodsField_Link::display
	 */
	public function test_display_builds_anchor_with_text() {
		$result = $this->field->display(
			[
				'url'  => 'https://example.com',
				'text' => 'Click here',
			],
			null,
			[]
		);

		/*
		 * Website/link URL normalization defaults path to "/" for the normal format.
		 */
		$this->assertStringContainsString( 'href="https://example.com/"', $result );
		$this->assertStringContainsString( '>Click here</a>', $result );
	}

	/**
	 * @covers PodsField_Link::display
	 */
	public function test_display_allow_shortcode_on_runs_shortcodes_in_text() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->display(
			[
				'url'  => 'https://example.com',
				'text' => 'Go [fooshortcode]',
			],
			null,
			[ 'link_allow_shortcode' => 1 ]
		);

		$this->assertStringContainsString( 'SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_Link::display
	 */
	public function test_display_allow_shortcode_off_does_not_run_shortcodes() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->display(
			[
				'url'  => 'https://example.com',
				'text' => 'Go [fooshortcode]',
			],
			null,
			[ 'link_allow_shortcode' => 0 ]
		);

		$this->assertStringNotContainsString( 'SHORTCODE', $result );
	}

	/**
	 * @covers PodsField_Link::display
	 */
	public function test_display_non_array_value_returned_unchanged() {
		$this->assertEquals( 'plain', $this->field->display( 'plain', null, [] ) );
	}
}
