<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_Email;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_Email
 */
class PodsField_EmailTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_Email
	 */
	private $field;

	public function setUp(): void {
		$this->field = new PodsField_Email();
	}

	public function tearDown(): void {
		unset( $this->field );
	}

	/**
	 * @covers PodsField_Email::pre_save
	 */
	public function test_pre_save_strips_tags_before_email_validation() {
		$result = $this->field->pre_save( '<strong>user@example.com</strong>', null, null, [] );

		$this->assertEquals( 'user@example.com', $result );
	}

	/**
	 * @covers PodsField_Email::pre_save
	 */
	public function test_pre_save_rejects_invalid_email_after_strip() {
		$result = $this->field->pre_save( '<em>not-an-email</em>', null, null, [] );

		$this->assertEquals( '', $result );
	}

	/**
	 * @covers PodsField_Email::pre_save
	 */
	public function test_pre_save_trims_whitespace_around_valid_email() {
		$result = $this->field->pre_save( '  user@example.com  ', null, null, [] );

		$this->assertEquals( 'user@example.com', $result );
	}

	/**
	 * @covers PodsField_Email::pre_save
	 */
	public function test_pre_save_strips_shortcodes_from_value() {
		add_shortcode( 'fooshortcode', static function () {
			return 'x';
		} );

		$result = $this->field->pre_save( 'user@example.com[fooshortcode]', null, null, [] );

		$this->assertEquals( 'user@example.com', $result );

		remove_shortcode( 'fooshortcode' );
	}

	/**
	 * @covers PodsField_Email::pre_save
	 */
	public function test_pre_save_max_length_truncates_after_validation() {
		$result = $this->field->pre_save(
			'user@example.com',
			null,
			null,
			[ 'email_max_length' => 5 ]
		);

		/*
		 * Length is enforced after is_email(), so a truncated valid email is returned as-is.
		 */
		$this->assertEquals( 'user@', $result );
	}

	/**
	 * @covers PodsField_Email::display
	 */
	public function test_display_uses_base_sanitize_output() {
		$result = $this->field->display( 'user@example.com', null, [] );

		$this->assertEquals( 'user@example.com', $result );
	}

	/**
	 * @covers PodsField_Email::ui
	 */
	public function test_ui_builds_mailto_link() {
		$result = $this->field->ui( 1, 'user@example.com' );

		$this->assertStringContainsString( 'mailto:user@example.com', $result );
		$this->assertStringContainsString( '>user@example.com</a>', $result );
	}
}
