<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_DateTime;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_DateTime
 */
class PodsField_DateTimeTest extends Pods_UnitTestCase {

	private $field;

	/**
	 * Default date format: mdy (m/d/Y)
	 * Default time type: 12h
	 * Default time format: h_mma (g:ia)
	 */
	public $defaultOptions = [
		'datetime_type'                  => 'format',
		'datetime_format_custom'         => '',
		'datetime_format_custom_js'      => '',
		'datetime_format'                => 'mdy',
		'datetime_time_type'             => '12',
		'datetime_time_format_custom'    => '',
		'datetime_time_format_custom_js' => '',
		'datetime_time_format'           => 'h_mma',
		'datetime_time_format_24'        => 'hh_mm',
		'datetime_allow_empty'           => 1,
	];

	public function setUp(): void {
		$this->field = new PodsField_DateTime();

		parent::setUp();
	}

	public function tearDown(): void {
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
		return [
			[ '2017-12-06', '12/06/2017 12:00am' ],
			[ '2017-12-06 15:04', '12/06/2017 3:04pm' ],
			[ '2017-12-06 15:04:50', '12/06/2017 3:04pm' ],
			[ '2017-06-12 15:04:50', '06/12/2017 3:04pm' ],
		];
	}

	/**
	 * @dataProvider displayCustomFormatDMYProvider
	 */
	public function test_display_custom_format_dmy( $value, $expected ) {
		$options = $this->defaultOptions;

		$options['datetime_type']          = 'custom';
		$options['datetime_format_custom'] = 'd/m/Y'; // Days and months switched.

		$this->assertEquals( $expected, $this->field->display( $value, null, $options ) );
	}

	public function displayCustomFormatDMYProvider() {
		return [
			[ '2017-12-06', '06/12/2017 12:00am' ],
			[ '2017-12-06 15:04', '06/12/2017 3:04pm' ],
			[ '2017-12-06 15:04:50', '06/12/2017 3:04pm' ],
			[ '2017-06-12 15:04:50', '12/06/2017 3:04pm' ],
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
			[ '2017-12-06', '2017-12-06 00:00:00' ],
			[ '2017-12-06 15:04', '2017-12-06 15:04:00' ],
			[ '2017-12-06 15:04:50', '2017-12-06 15:04:50' ],
			[ '2017-06-12 15:04:50', '2017-06-12 15:04:50' ],
			// Display format.
			[ '12/06/2017 12:00am', '2017-12-06 00:00:00' ],
			[ '12/06/2017 3:04pm', '2017-12-06 15:04:00' ],
			[ '06/12/2017 3:04pm', '2017-06-12 15:04:00' ],
		];
	}

	/**
	 * @dataProvider saveCustomFormatDMYProvider
	 */
	public function test_save_custom_format_dmy( $value, $expected ) {
		$options = $this->defaultOptions;

		$options['datetime_type']          = 'custom';
		$options['datetime_format_custom'] = 'd/m/Y'; // Days and months switched.

		$this->assertEquals( $expected, $this->field->pre_save( $value, null, null, $options ) );
	}

	public function saveCustomFormatDMYProvider() {
		return [
			[ '2017-12-06', '2017-12-06 00:00:00' ],
			[ '2017-12-06 15:04', '2017-12-06 15:04:00' ],
			[ '2017-12-06 15:04:50', '2017-12-06 15:04:50' ],
			[ '2017-06-12 15:04:50', '2017-06-12 15:04:50' ],
			// Display format d/m/Y.
			[ '12/06/2017 12:00am', '2017-06-12 00:00:00' ],
			[ '12/06/2017 3:04pm', '2017-06-12 15:04:00' ],
			[ '06/12/2017 3:04pm', '2017-12-06 15:04:00' ],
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
			[ '2017-12-06', true ],
			[ '2017-12-06 15:04', true ],
			[ '2017-12-06 15:04:50', true ],
			[ '2017-06-12 15:04:50', true ],
			// Display format.
			[ '12/06/2017 12:00am', true ],
			[ '12/06/2017 3:04pm', true ],
			[ '06/12/2017 3:04pm', true ],
		];
	}

	/**
	 * @dataProvider validateCustomFormatDMYProvider
	 */
	public function test_validate_custom_format_dmy( $value, $expected ) {
		$options = $this->defaultOptions;

		$options['datetime_type']          = 'custom';
		$options['datetime_format_custom'] = 'd/m/Y'; // Days and months switched.

		$this->assertEquals( $expected, $this->field->validate( $value, null, null, $options ) );
	}

	public function validateCustomFormatDMYProvider() {
		return [
			[ '2017-12-06', true ],
			[ '2017-12-06 15:04', true ],
			[ '2017-12-06 15:04:50', true ],
			[ '2017-06-12 15:04:50', true ],
			// Display format.
			[ '12/06/2017 12:00am', true ],
			[ '12/06/2017 3:04pm', true ],
			[ '06/12/2017 3:04pm', true ],
		];
	}

	/**
	 * @covers ::is_empty
	 */
	public function test_is_empty_null_does_not_deprecate() {
		$this->assertTrue( $this->field->is_empty( null ) );
		$this->assertTrue( $this->field->is_empty( '' ) );
		$this->assertTrue( $this->field->is_empty( '   ' ) );
		$this->assertFalse( $this->field->is_empty( '2020-01-01 00:00:00' ) );
	}

	/**
	 * @covers PodsField_DateTime::pre_save
	 */
	public function test_pre_save_allow_empty_on_stores_empty_value() {
		$options = $this->defaultOptions;

		$options['datetime_allow_empty'] = 1;

		$result = $this->field->pre_save( '', null, null, $options );

		$this->assertEquals( PodsField_DateTime::$empty_value, $result );
	}

	/**
	 * @covers PodsField_DateTime::pre_save
	 */
	public function test_pre_save_allow_empty_off_stores_current_datetime() {
		$options = $this->defaultOptions;

		$options['datetime_allow_empty'] = 0;

		$result = $this->field->pre_save( '', null, null, $options );

		$this->assertNotEquals( PodsField_DateTime::$empty_value, $result );
		$this->assertMatchesRegularExpression( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $result );
	}

	/**
	 * @covers PodsField_DateTime::pre_save
	 */
	public function test_pre_save_allow_empty_defaults_to_on_when_missing_after_normalize() {
		$options = $this->defaultOptions;

		unset( $options['datetime_allow_empty'] );

		$result = $this->field->pre_save( '', null, null, $options );

		$this->assertEquals( PodsField_DateTime::$empty_value, $result );
	}

	/**
	 * @covers PodsField_DateTime::ui
	 */
	public function test_ui_allow_empty_on_returns_false_for_empty_display() {
		$options = $this->defaultOptions;

		$options['datetime_allow_empty'] = 1;

		$result = $this->field->ui( 1, PodsField_DateTime::$empty_value, null, $options );

		$this->assertFalse( $result );
	}

	/**
	 * @covers PodsField_DateTime::ui
	 */
	public function test_ui_allow_empty_off_does_not_force_false_for_empty_storage() {
		$options = $this->defaultOptions;

		$options['datetime_allow_empty'] = 0;

		$result = $this->field->ui( 1, PodsField_DateTime::$empty_value, null, $options );

		$this->assertNotFalse( $result );
	}

	/**
	 * @covers ::validate
	 */
	public function test_validate_invalid_value_encodes_shortcode_brackets_in_error() {
		$options = $this->defaultOptions;
		$value   = '[audio src=x]';

		$result = $this->field->validate( $value, 'event_date', $options );

		$this->assertIsArray( $result );
		$this->assertNotEmpty( $result );

		$error = implode( ' ', $result );

		$this->assertStringContainsString( '&#091;audio src=x&#093;', $error );
		$this->assertStringNotContainsString( '[audio src=x]', $error );
	}

}
