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
	 * @covers PodsField_Link::options
	 */
	public function test_options_matches_website_style_keys_without_html_or_shortcode() {
		$options = $this->field->options();

		$this->assertArrayHasKey( 'link_format', $options );
		$this->assertArrayHasKey( 'link_allow_port', $options );
		$this->assertArrayHasKey( 'link_new_window', $options );
		$this->assertArrayHasKey( 'link_nofollow', $options );
		$this->assertArrayHasKey( 'link_select_existing', $options );

		$this->assertArrayNotHasKey( 'output_options', $options );
		$this->assertArrayNotHasKey( 'link_allow_html', $options );
		$this->assertArrayNotHasKey( 'link_allow_shortcode', $options );
		$this->assertArrayNotHasKey( 'link_allowed_html_tags', $options );

		$this->assertArrayHasKey( 'normal', $options['link_format']['data'] );
		$this->assertArrayHasKey( 'none', $options['link_format']['data'] );
		$this->assertSame( 'normal', $options['link_format']['default'] );
	}

	/**
	 * @covers PodsField_Link::normalize_options
	 */
	public function test_normalize_options_defaults() {
		$options = $this->field->normalize_options( [] );

		$this->assertSame( 'normal', $options['link_format'] );
		$this->assertSame( 0, (int) $options['link_allow_port'] );
		$this->assertSame( 0, (int) $options['link_new_window'] );
		$this->assertSame( 0, (int) $options['link_nofollow'] );
		$this->assertSame( 1, (int) $options['link_select_existing'] );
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
	public function test_pre_save_strips_html_and_shortcodes_from_text() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->pre_save(
			[
				'url'  => 'https://example.com',
				'text' => '<strong>Go</strong> [fooshortcode]',
			],
			null,
			null,
			[]
		);

		$this->assertSame( 'Go', $result['text'] );
		$this->assertStringNotContainsString( '<strong>', $result['text'] );
		$this->assertStringNotContainsString( '[fooshortcode]', $result['text'] );
		$this->assertStringNotContainsString( 'SHORTCODE', $result['text'] );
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
	public function test_pre_save_string_value_becomes_url_array() {
		$result = $this->field->pre_save( 'https://example.com', null, null, [] );

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'url', $result );
		$this->assertStringContainsString( 'example.com', $result['url'] );
		$this->assertSame( '', $result['text'] );
	}

	/**
	 * @covers PodsField_Link::display
	 */
	public function test_display_builds_anchor_with_escaped_text() {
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
	public function test_display_escapes_html_in_link_text() {
		$result = $this->field->display(
			[
				'url'  => 'https://example.com',
				'text' => '<strong>Click & Learn</strong>',
			],
			null,
			[]
		);

		$this->assertStringNotContainsString( '<strong>', $result );
		$this->assertStringContainsString( '>Click &amp; Learn</a>', $result );
	}

	/**
	 * @covers PodsField_Link::display
	 */
	public function test_display_does_not_run_shortcodes_in_text() {
		add_shortcode( 'fooshortcode', static function () {
			return 'SHORTCODE';
		} );

		$result = $this->field->display(
			[
				'url'  => 'https://example.com',
				'text' => 'Go [fooshortcode]',
			],
			null,
			[]
		);

		$this->assertStringNotContainsString( 'SHORTCODE', $result );
		$this->assertStringNotContainsString( '[fooshortcode]', $result );
		$this->assertStringContainsString( '>Go</a>', $result );
	}

	/**
	 * @covers PodsField_Link::display
	 */
	public function test_display_with_nofollow_and_new_window() {
		$result = $this->field->display(
			[
				'url'  => 'https://example.com',
				'text' => 'Click',
			],
			null,
			[
				'link_nofollow'   => 1,
				'link_new_window' => 1,
			]
		);

		$this->assertStringContainsString( 'target="_blank"', $result );
		$this->assertStringContainsString( 'nofollow', $result );
		$this->assertStringContainsString( 'noopener', $result );
		$this->assertStringContainsString( 'noreferrer', $result );
		$this->assertStringContainsString( '>Click</a>', $result );
	}

	/**
	 * @covers PodsField_Link::display
	 */
	public function test_display_honors_saved_target_when_new_window_default_off() {
		$result = $this->field->display(
			[
				'url'    => 'https://example.com',
				'text'   => 'Click',
				'target' => '_blank',
			],
			null,
			[
				'link_new_window' => 0,
				'link_nofollow'   => 0,
			]
		);

		$this->assertStringContainsString( 'target="_blank"', $result );
		$this->assertStringContainsString( 'noopener', $result );
		$this->assertStringContainsString( 'noreferrer', $result );
		$this->assertStringContainsString( 'href="https://example.com/"', $result );
	}

	/**
	 * @covers PodsField_Link::display
	 */
	public function test_display_nofollow_only_sets_rel_without_target() {
		$result = $this->field->display(
			[
				'url'  => 'https://example.com',
				'text' => 'Click',
			],
			null,
			[
				'link_nofollow'   => 1,
				'link_new_window' => 0,
			]
		);

		$this->assertStringNotContainsString( 'target=', $result );
		$this->assertStringContainsString( 'rel="nofollow"', $result );
	}

	/**
	 * @covers PodsField_Link::display
	 */
	public function test_display_uses_url_as_text_when_text_empty() {
		$result = $this->field->display(
			[
				'url'  => 'https://example.com',
				'text' => '',
			],
			null,
			[]
		);

		$this->assertStringContainsString( 'href="https://example.com/"', $result );
		$this->assertStringContainsString( '>https://example.com/</a>', $result );
	}

	/**
	 * @covers PodsField_Link::display
	 */
	public function test_display_text_only_without_url_returns_escaped_text() {
		$result = $this->field->display(
			[
				'url'  => '',
				'text' => '<em>Only text</em>',
			],
			null,
			[]
		);

		$this->assertSame( 'Only text', $result );
		$this->assertStringNotContainsString( '<a ', $result );
		$this->assertStringNotContainsString( '<em>', $result );
	}

	/**
	 * @covers PodsField_Link::display
	 */
	public function test_display_non_array_value_returned_unchanged() {
		$this->assertEquals( 'plain', $this->field->display( 'plain', null, [] ) );
	}

	/**
	 * @covers PodsField_Link::build_url
	 */
	public function test_build_url_strips_port_by_default() {
		$url = $this->field->build_url(
			wp_parse_url( 'https://example.com:8080/path' ),
			[ 'link_allow_port' => 0 ]
		);

		$this->assertStringNotContainsString( ':8080', $url );
		$this->assertStringContainsString( 'example.com', $url );
	}

	/**
	 * @covers PodsField_Link::build_url
	 */
	public function test_build_url_keeps_port_when_allowed() {
		$url = $this->field->build_url(
			wp_parse_url( 'https://example.com:8080/path' ),
			[ 'link_allow_port' => 1 ]
		);

		$this->assertStringContainsString( ':8080', $url );
	}
}

