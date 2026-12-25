<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_Phone;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_Phone
 */
class PodsField_PhoneTest extends Pods_UnitTestCase {

	private $field;

	public $defaultOptions = [
		'phone_format'                 => '999-999-9999 x999',
		'phone_enable_phone_extension' => '0',
		'phone_max_length'             => '25',
		'phone_html5'                  => '0',
		'phone_placeholder'            => '',
	];

	public function setUp() : void {
		$this->field = new PodsField_Phone();

		parent::setUp();
	}

	public function tearDown() : void {
		unset( $this->field );

		parent::tearDown();
	}

	/**
	 * @dataProvider displayDefaultProvider
	 */
	public function test_display_default( $value, $expected ) {
		$options = $this->defaultOptions;

		$this->assertEquals( $expected, $this->field->display( $value, null, $options ) );
	}

	public function displayDefaultProvider() {
		// Display does not reformat, formatting happens on save.
		return [
			[ '123-123-1234', '123-123-1234' ],
			[ '(123) 123-1234', '(123) 123-1234' ],
			[ '+1 123-123-1234', '+1 123-123-1234' ],
			[ '+1 123-123-1234', '+1 123-123-1234' ],
			[ '+1 123.123.1234', '+1 123.123.1234' ],
			[ '123-123-1234 x555', '123-123-1234 x555' ],
			[ '(123) 123-1234 x555', '(123) 123-1234 x555' ],
			[ '+1 123-123-1234 x555', '+1 123-123-1234 x555' ],
			[ '+1 123-123-1234 x555', '+1 123-123-1234 x555' ],
			[ '+1 123.123.1234 x555', '+1 123.123.1234 x555' ],
		];
	}

	/**
	 * @dataProvider displayParenthesisProvider
	 */
	public function test_display_parenthesis( $value, $expected ) {
		$options = $this->defaultOptions;

		$options['phone_format'] = '(999) 999-9999 x999';

		$this->assertEquals( $expected, $this->field->display( $value, null, $options ) );
	}

	public function displayParenthesisProvider() {
		// Display does not reformat, formatting happens on save.
		return [
			[ '123-123-1234', '123-123-1234' ],
			[ '(123) 123-1234', '(123) 123-1234' ],
			[ '+1 123-123-1234', '+1 123-123-1234' ],
			[ '+1 123-123-1234', '+1 123-123-1234' ],
			[ '+1 123.123.1234', '+1 123.123.1234' ],
			[ '123-123-1234 x555', '123-123-1234 x555' ],
			[ '(123) 123-1234 x555', '(123) 123-1234 x555' ],
			[ '+1 123-123-1234 x555', '+1 123-123-1234 x555' ],
			[ '+1 123-123-1234 x555', '+1 123-123-1234 x555' ],
			[ '+1 123.123.1234 x555', '+1 123.123.1234 x555' ],
		];
	}

	/**
	 * @dataProvider displayDotProvider
	 */
	public function test_display_dot( $value, $expected ) {
		$options = $this->defaultOptions;

		$options['phone_format'] = '999.999.9999 x999';

		$this->assertEquals( $expected, $this->field->display( $value, null, $options ) );
	}

	public function displayDotProvider() {
		// Display does not reformat, formatting happens on save.
		return [
			[ '123-123-1234', '123-123-1234' ],
			[ '(123) 123-1234', '(123) 123-1234' ],
			[ '+1 123-123-1234', '+1 123-123-1234' ],
			[ '+1 123-123-1234', '+1 123-123-1234' ],
			[ '+1 123.123.1234', '+1 123.123.1234' ],
			[ '123-123-1234 x555', '123-123-1234 x555' ],
			[ '(123) 123-1234 x555', '(123) 123-1234 x555' ],
			[ '+1 123-123-1234 x555', '+1 123-123-1234 x555' ],
			[ '+1 123-123-1234 x555', '+1 123-123-1234 x555' ],
			[ '+1 123.123.1234 x555', '+1 123.123.1234 x555' ],
		];
	}

	/**
	 * @dataProvider displayInternationalProvider
	 */
	public function test_display_international( $value, $expected ) {
		$options = $this->defaultOptions;

		$options['phone_format'] = 'international';

		$this->assertEquals( $expected, $this->field->display( $value, null, $options ) );
	}

	public function displayInternationalProvider() {
		// Display does not reformat, formatting happens on save.
		return [
			[ '123-123-1234', '123-123-1234' ],
			[ '(123) 123-1234', '(123) 123-1234' ],
			[ '+1 123-123-1234', '+1 123-123-1234' ],
			[ '+1 123-123-1234', '+1 123-123-1234' ],
			[ '+1 123.123.1234', '+1 123.123.1234' ],
			[ '123-123-1234 x555', '123-123-1234 x555' ],
			[ '(123) 123-1234 x555', '(123) 123-1234 x555' ],
			[ '+1 123-123-1234 x555', '+1 123-123-1234 x555' ],
			[ '+1 123-123-1234 x555', '+1 123-123-1234 x555' ],
			[ '+1 123.123.1234 x555', '+1 123.123.1234 x555' ],
		];
	}

	/**
	 * @dataProvider saveDefaultsProvider
	 */
	public function test_save_defaults( $value, $expected ) {
		$options = $this->defaultOptions;

		$this->assertEquals( $expected, $this->field->pre_save( $value, null, null, $options ) );
	}

	public function saveDefaultsProvider() {
		return [
			[ '123-123-1234', '123-123-1234' ],
			[ '(123) 123-1234', '123-123-1234' ],
			[ '+1 123-123-1234', '123-123-1234' ],
			[ '+1 123-123-1234', '123-123-1234' ],
			[ '+1 123.123.1234', '123-123-1234' ],
			[ '123-123-1234 x555', '123-123-1234' ],
			[ '(123) 123-1234 x555', '123-123-1234' ],
			[ '+1 123-123-1234 x555', '123-123-1234' ],
			[ '+1 123-123-1234 x555', '123-123-1234' ],
			[ '+1 123.123.1234 x555', '123-123-1234' ],
		];
	}

	/**
	 * @dataProvider saveParenthesisProvider
	 */
	public function test_save_parenthesis( $value, $expected ) {
		$options = $this->defaultOptions;

		$options['phone_format'] = '(999) 999-9999 x999';

		$this->assertEquals( $expected, $this->field->pre_save( $value, null, null, $options ) );
	}

	public function saveParenthesisProvider() {
		return [
			[ '123-123-1234', '(123) 123-1234' ],
			[ '(123) 123-1234', '(123) 123-1234' ],
			[ '+1 123-123-1234', '(123) 123-1234' ],
			[ '+1 123-123-1234', '(123) 123-1234' ],
			[ '+1 123.123.1234', '(123) 123-1234' ],
			[ '123-123-1234 x555', '(123) 123-1234' ],
			[ '(123) 123-1234 x555', '(123) 123-1234' ],
			[ '+1 123-123-1234 x555', '(123) 123-1234' ],
			[ '+1 123-123-1234 x555', '(123) 123-1234' ],
			[ '+1 123.123.1234 x555', '(123) 123-1234' ],
		];
	}

	/**
	 * @dataProvider saveDotProvider
	 */
	public function test_save_dot( $value, $expected ) {
		$options = $this->defaultOptions;

		$options['phone_format'] = '999.999.9999 x999';

		$this->assertEquals( $expected, $this->field->pre_save( $value, null, null, $options ) );
	}

	public function saveDotProvider() {
		return [
			[ '123-123-1234', '123.123.1234' ],
			[ '(123) 123-1234', '123.123.1234' ],
			[ '+1 123-123-1234', '123.123.1234' ],
			[ '+1 123-123-1234', '123.123.1234' ],
			[ '+1 123.123.1234', '123.123.1234' ],
			[ '123-123-1234 x555', '123.123.1234' ],
			[ '(123) 123-1234 x555', '123.123.1234' ],
			[ '+1 123-123-1234 x555', '123.123.1234' ],
			[ '+1 123-123-1234 x555', '123.123.1234' ],
			[ '+1 123.123.1234 x555', '123.123.1234' ],
		];
	}

	/**
	 * @dataProvider saveInternationalProvider
	 */
	public function test_save_international( $value, $expected ) {
		$options = $this->defaultOptions;

		$options['phone_format'] = 'international';

		$this->assertEquals( $expected, $this->field->pre_save( $value, null, null, $options ) );
	}

	public function saveInternationalProvider() {
		return [
			[ '123-123-1234', '123-123-1234' ],
			[ '(123) 123-1234', '(123) 123-1234' ],
			[ '+1 123-123-1234', '+1 123-123-1234' ],
			[ '+1 123-123-1234', '+1 123-123-1234' ],
			[ '+1 123.123.1234', '+1 123.123.1234' ],
			[ '123-123-1234 x555', '123-123-1234 x555' ],
			[ '(123) 123-1234 x555', '(123) 123-1234 x555' ],
			[ '+1 123-123-1234 x555', '+1 123-123-1234 x555' ],
			[ '+1 123-123-1234 x555', '+1 123-123-1234 x555' ],
			[ '+1 123.123.1234 x555', '+1 123.123.1234 x555' ],
		];
	}

	/**
	 * @dataProvider validateDefaultsProvider
	 */
	public function test_validate_defaults( $value, $expected ) {
		$options = $this->defaultOptions;

		$this->assertEquals( $expected, $this->field->validate( $value, null, null, $options ) );
	}

	public function validateDefaultsProvider() {
		return [
			[ '123-123-1234', true ],
			[ '(123) 123-1234', true ],
			[ '+1 123-123-1234', true ],
			[ '+1 123-123-1234', true ],
			[ '+1 123.123.1234', true ],
			[ '123-123-1234 x555', true ],
			[ '(123) 123-1234 x555', true ],
			[ '+1 123-123-1234 x555', true ],
			[ '+1 123-123-1234 x555', true ],
			[ '+1 123.123.1234 x555', true ],
		];
	}

	/**
	 * @covers PodsField_Phone::pre_save
	 */
	public function test_pre_save_strips_html_before_formatting() {
		$options = $this->defaultOptions;

		$result = $this->field->pre_save( '<strong>123-123-1234</strong>', null, null, $options );

		$this->assertEquals( '123-123-1234', $result );
	}

	/**
	 * @covers PodsField_Phone::pre_save
	 */
	public function test_pre_save_international_strips_html_payload() {
		$options = $this->defaultOptions;

		$options['phone_format'] = 'international';

		$result = $this->field->pre_save( '<svg onload=alert(1)>', null, null, $options );

		$this->assertSame( '', $result );
		$this->assertStringNotContainsString( '<', $result );
		$this->assertStringNotContainsString( 'onload', $result );
		$this->assertStringNotContainsString( 'alert', $result );
	}

	/**
	 * @covers PodsField_Phone::pre_save
	 */
	public function test_pre_save_strips_shortcodes_before_formatting() {
		add_shortcode( 'fooshortcode', static function () {
			return '999';
		} );

		$options = $this->defaultOptions;

		$result = $this->field->pre_save( '123-123-1234[fooshortcode]', null, null, $options );

		$this->assertEquals( '123-123-1234', $result );

		remove_shortcode( 'fooshortcode' );
	}

	/**
	 * @covers PodsField::display
	 */
	public function test_display_sanitizes_html_when_phone_sanitize_html_unset() {
		$options = $this->defaultOptions;

		$options['phone_format'] = 'international';

		$this->assertArrayNotHasKey( 'phone_sanitize_html', $options );

		$result = $this->field->display( '<svg onload=alert(1)>', null, $options );

		$this->assertStringNotContainsString( '<svg', $result );
		$this->assertStringNotContainsString( 'onload', $result );
		$this->assertStringNotContainsString( 'alert(1)', $result );
	}

	/**
	 * @covers PodsField::display
	 */
	public function test_display_international_keeps_plain_phone_number() {
		$options = $this->defaultOptions;

		$options['phone_format'] = 'international';

		$this->assertSame( '+1 123-123-1234', $this->field->display( '+1 123-123-1234', null, $options ) );
	}

	/**
	 * @covers PodsField_Phone::normalize_options
	 */
	public function test_normalize_options_applies_format_default() {
		$options = $this->field->normalize_options( [] );

		$this->assertArrayHasKey( 'phone_format', $options );
		$this->assertNotSame( '', $options['phone_format'] );
	}

}
