<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_OEmbed;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_OEmbed
 */
class PodsField_OEmbedTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_OEmbed
	 */
	private $field;

	public function setUp(): void {
		$this->field = new PodsField_OEmbed();
	}

	public function tearDown(): void {
		if ( shortcode_exists( 'fooshortcode' ) ) {
			remove_shortcode( 'fooshortcode' );
		}

		unset( $this->field );
	}

	/**
	 * @covers PodsField_OEmbed::strip_html
	 */
	public function test_strip_html_always_strips_all_tags() {
		$result = $this->field->strip_html( '<a href="https://example.com">https://example.com</a>', [] );

		$this->assertEquals( 'https://example.com', $result );
	}

	/**
	 * @covers PodsField_OEmbed::pre_save
	 */
	public function test_pre_save_strips_html_and_shortcodes_from_url() {
		add_shortcode( 'fooshortcode', static function () {
			return 'x';
		} );

		$result = $this->field->pre_save(
			'  <em>https://www.youtube.com/watch?v=dQw4w9WgXcQ</em> [fooshortcode]  ',
			null,
			null,
			[]
		);

		$this->assertIsString( $result );
		$this->assertStringNotContainsString( '<em>', (string) $result );
		$this->assertStringNotContainsString( '[fooshortcode]', (string) $result );
		$this->assertStringContainsString( 'youtube.com', (string) $result );
	}

	/**
	 * @covers PodsField_OEmbed::pre_save
	 */
	public function test_pre_save_keeps_only_first_url_token() {
		$result = $this->field->pre_save(
			'https://www.youtube.com/watch?v=dQw4w9WgXcQ https://example.com/extra',
			null,
			null,
			[]
		);

		$this->assertIsString( $result );
		$this->assertStringContainsString( 'youtube.com', (string) $result );
		$this->assertStringNotContainsString( 'extra', (string) $result );
	}

	/**
	 * @covers PodsField_OEmbed::pre_save
	 */
	public function test_pre_save_empty_after_strip_returns_empty_when_providers_unrestricted() {
		$result = $this->field->pre_save( '   ', null, null, [] );

		/*
		 * With oembed_restrict_providers defaulting to off, validate_provider() returns true
		 * even for an empty value, so an empty string is returned (not false).
		 */
		$this->assertSame( '', $result );
	}

	/**
	 * @covers PodsField_OEmbed::display
	 */
	public function test_display_runs_pre_save_before_oembed() {
		/*
		 * Invalid/empty input should not produce embed HTML.
		 */
		$result = $this->field->display( '', null, [] );

		$this->assertEmpty( $result );
	}
}
