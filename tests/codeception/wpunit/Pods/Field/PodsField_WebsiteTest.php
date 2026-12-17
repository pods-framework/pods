<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods\API\Whatsit\Value_Field;
use Pods\Whatsit\Field;
use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_Website;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_Website
 */
class PodsField_WebsiteTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_Website
	 */
	private $field;

	public function setUp(): void {
		$this->field = new PodsField_Website();
	}

	public function tearDown(): void {
		unset( $this->field );
	}

	/**
	 * @covers PodsField_Website::normalize_options
	 */
	public function test_normalize_options_defaults() {
		$options = $this->field->normalize_options( [] );

		$this->assertSame( 'normal', $options['website_format'] );
		$this->assertSame( 0, (int) $options['website_clickable'] );
	}

	/**
	 * @covers PodsField_Website::normalize_options
	 */
	public function test_normalize_options_preserves_format_from_field_object() {
		$field_options = new Field(
			[
				'name'           => 'website',
				'type'           => 'website',
				'website_format' => 'none',
			]
		);

		$options = $this->field->normalize_options( $field_options );

		$this->assertSame( 'none', $options['website_format'] );
	}

	/**
	 * @covers PodsField_Website::normalize_options
	 */
	public function test_normalize_options_preserves_format_from_value_field_object() {
		$field_options = new Value_Field(
			new Field(
				[
					'name'           => 'website',
					'type'           => 'website',
					'website_format' => 'none',
				]
			)
		);

		$options = $this->field->normalize_options( $field_options );

		$this->assertSame( 'none', $options['website_format'] );
	}

	/**
	 * @covers PodsField_Website::pre_save
	 */
	public function test_pre_save_strips_html_then_normalizes_url() {
		$result = $this->field->pre_save( '<em>example.com</em>', null, null, [] );

		$this->assertStringContainsString( 'example.com', $result );
		$this->assertStringNotContainsString( '<em>', $result );
		$this->assertStringStartsWith( 'http', $result );
	}

	/**
	 * @covers PodsField_Website::pre_save
	 */
	public function test_pre_save_format_none_returns_stripped_value_without_forcing_scheme() {
		$result = $this->field->pre_save(
			'  <strong>example.com/path</strong>  ',
			null,
			null,
			[ 'website_format' => 'none' ]
		);

		$this->assertEquals( 'example.com/path', $result );
	}

	/**
	 * @covers PodsField_Website::pre_save
	 * @covers PodsField_Website::display
	 */
	public function test_display_and_pre_save_respect_none_format_on_field_object() {
		$field_options = new Field(
			[
				'name'               => 'website',
				'type'               => 'website',
				'website_format'     => 'none',
				'website_clickable'  => 0,
			]
		);

		$pre_save = $this->field->pre_save( 'www.domain.tld', null, null, $field_options );
		$display  = $this->field->display( 'www.domain.tld', null, $field_options );

		$this->assertSame( 'www.domain.tld', $pre_save );
		$this->assertSame( 'www.domain.tld', $display );
	}

	/**
	 * @covers PodsField_Website::pre_save
	 * @covers PodsField_Website::display
	 */
	public function test_display_and_pre_save_respect_none_format_on_value_field_object() {
		$field_options = new Value_Field(
			new Field(
				[
					'name'              => 'website',
					'type'              => 'website',
					'website_format'    => 'none',
					'website_clickable' => 0,
				]
			)
		);

		$pre_save = $this->field->pre_save( 'www.domain.tld', null, null, $field_options );
		$display  = $this->field->display( 'www.domain.tld', null, $field_options );

		$this->assertSame( 'www.domain.tld', $pre_save );
		$this->assertSame( 'www.domain.tld', $display );
	}

	/**
	 * @covers PodsField_Website::pre_save
	 */
	public function test_pre_save_format_no_http_does_not_keep_scheme() {
		$result = $this->field->pre_save(
			'https://domain.tld',
			null,
			null,
			[ 'website_format' => 'no-http' ]
		);

		$this->assertSame( 'domain.tld', $result );
	}

	/**
	 * @covers PodsField_Website::pre_save
	 */
	public function test_pre_save_format_no_www() {
		$result = $this->field->pre_save(
			'http://www.example.com',
			null,
			null,
			[ 'website_format' => 'no-www' ]
		);

		$this->assertStringNotContainsString( 'www.', $result );
		$this->assertStringContainsString( 'example.com', $result );
	}

	/**
	 * @covers PodsField_Website::display
	 */
	public function test_display_not_clickable_escapes_html() {
		$result = $this->field->display(
			'https://example.com',
			null,
			[ 'website_clickable' => 0 ]
		);

		/*
		 * URL normalization for the normal format defaults path to "/".
		 */
		$this->assertEquals( 'https://example.com/', $result );
	}

	/**
	 * @covers PodsField_Website::display
	 */
	public function test_display_clickable_builds_anchor() {
		$result = $this->field->display(
			'https://example.com',
			null,
			[ 'website_clickable' => 1 ]
		);

		$this->assertStringContainsString( '<a href="https://example.com/"', $result );
		$this->assertStringContainsString( '>https://example.com/</a>', $result );
	}

	/**
	 * @covers PodsField_Website::display
	 */
	public function test_display_clickable_with_nofollow_and_new_window() {
		$result = $this->field->display(
			'https://example.com',
			null,
			[
				'website_clickable'  => 1,
				'website_nofollow'   => 1,
				'website_new_window' => 1,
			]
		);

		$this->assertStringContainsString( 'target="_blank"', $result );
		$this->assertStringContainsString( 'nofollow', $result );
		$this->assertStringContainsString( 'noopener', $result );
	}

	/**
	 * @covers PodsField_Website::display
	 */
	public function test_display_clickable_off_omits_anchor_attributes() {
		$result = $this->field->display(
			'https://example.com',
			null,
			[
				'website_clickable'  => 0,
				'website_nofollow'   => 1,
				'website_new_window' => 1,
			]
		);

		$this->assertStringNotContainsString( '<a ', $result );
		$this->assertEquals( 'https://example.com/', $result );
	}
}
