<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_Boolean;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_Boolean
 */
class PodsField_BooleanTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_Boolean
	 */
	private $field;

	public function setUp(): void {
		$this->field = new PodsField_Boolean();
	}

	public function tearDown(): void {
		unset( $this->field );
	}

	/**
	 * @covers ::options
	 */
	public function test_method_options_exists() {
		$this->assertTrue( method_exists( $this->field, 'options' ), 'Method ::options does not exist.' );
	}

	/**
	 * @covers  ::options
	 * @depends test_method_options_exists
	 */
	public function test_method_options_returns_array() {
		$this->assertIsArray( $this->field->options() );
	}

	/**
	 * @covers  ::options
	 * @depends test_method_options_exists
	 * @depends test_method_options_returns_array
	 */
	public function test_method_options_key_boolean_format_type_present() {
		$this->assertArrayHasKey( 'boolean_format_type', $this->field->options() );
	}

	/**
	 * @covers  ::options
	 * @depends test_method_options_exists
	 * @depends test_method_options_returns_array
	 */
	public function test_method_options_key_boolean_yes_label_present() {
		$this->assertArrayHasKey( 'boolean_yes_label', $this->field->options() );
	}

	/**
	 * @covers  ::options
	 * @depends test_method_options_exists
	 * @depends test_method_options_returns_array
	 */
	public function test_method_options_key_boolean_no_label_present() {
		$this->assertArrayHasKey( 'boolean_no_label', $this->field->options() );
	}

	/**
	 * @covers ::schema
	 */
	public function test_method_schema_exists() {
		$this->assertTrue( method_exists( $this->field, 'schema' ), 'Method ::schema does not exist.' );
	}

	/**
	 * @covers  ::schema
	 * @depends test_method_schema_exists
	 */
	public function test_method_schema() {
		$this->assertEquals( 'BOOL DEFAULT 0', $this->field->schema() );
	}

	/**
	 * @covers ::display
	 */
	public function test_method_display_exists() {
		$this->assertTrue( method_exists( $this->field, 'display' ), 'Method ::display does not exist.' );
	}

	/**
	 * @covers  ::display
	 * @depends test_method_display_exists
	 * @uses    ::pods_v
	 */
	public function test_method_display_defaults() {
		$this->assertNull( $this->field->display() );
	}

	/**
	 * @covers  ::display
	 * @depends test_method_display_exists
	 * @uses    ::pods_v
	 */
	public function test_method_display_true() {
		$this->assertEquals( 1, $this->field->display( 1 ) );
	}

	/**
	 * @covers  ::display
	 * @depends test_method_display_exists
	 * @uses    ::pods_v
	 */
	public function test_method_display_false() {
		$this->assertEquals( 0, $this->field->display( 0 ) );
	}

	/**
	 * @covers  ::display
	 * @depends test_method_display_exists
	 */
	public function test_display_maps_one_to_yes_label() {
		$result = $this->field->display(
			1,
			null,
			[
				'boolean_yes_label' => 'Affirmative',
				'boolean_no_label'  => 'Negative',
			]
		);

		$this->assertEquals( 'Affirmative', $result );
	}

	/**
	 * @covers  ::display
	 * @depends test_method_display_exists
	 */
	public function test_display_maps_zero_to_no_label() {
		$result = $this->field->display(
			0,
			null,
			[
				'boolean_yes_label' => 'Affirmative',
				'boolean_no_label'  => 'Negative',
			]
		);

		$this->assertEquals( 'Negative', $result );
	}

	/**
	 * @covers  ::display
	 * @depends test_method_display_exists
	 */
	public function test_display_maps_string_one_and_zero_to_labels() {
		$options = [
			'boolean_yes_label' => 'Y',
			'boolean_no_label'  => 'N',
		];

		$this->assertEquals( 'Y', $this->field->display( '1', null, $options ) );
		$this->assertEquals( 'N', $this->field->display( '0', null, $options ) );
	}

	/**
	 * @covers  ::display
	 * @depends test_method_display_exists
	 */
	public function test_display_maps_boolean_true_false_to_labels() {
		$options = [
			'boolean_yes_label' => 'Y',
			'boolean_no_label'  => 'N',
		];

		$this->assertEquals( 'Y', $this->field->display( true, null, $options ) );
		$this->assertEquals( 'N', $this->field->display( false, null, $options ) );
	}

	/**
	 * @covers  ::display
	 * @depends test_method_display_exists
	 */
	public function test_display_leaves_unmapped_values_unchanged() {
		$options = [
			'boolean_yes_label' => 'Y',
			'boolean_no_label'  => 'N',
		];

		$this->assertEquals( 2, $this->field->display( 2, null, $options ) );
	}

	/**
	 * @covers ::input
	 */
	public function test_method_input_exists() {
		$this->assertTrue( method_exists( $this->field, 'input' ), 'Method ::input does not exist.' );
	}

	/**
	 * @covers ::data
	 */
	public function test_method_data_exists() {
		$this->assertTrue( method_exists( $this->field, 'data' ), 'Method ::data does not exist.' );
	}

	/**
	 * @covers  ::data
	 * @depends test_method_data_exists
	 * @uses    ::pods_v
	 */
	public function test_method_data_defaults() {
		$this->assertEquals( array(
			1 => null,
			0 => null,
		), $this->field->data( 'foo' ) );
	}

	/**
	 * @covers  ::data
	 * @depends test_method_data_exists
	 * @uses    ::pods_v
	 */
	public function test_method_data_format_type_radio() {
		$this->assertEquals( array(
			1 => 'bar',
			0 => 'baz',
		), $this->field->data( 'foo', null, array(
			'boolean_format_type' => 'radio',
			'boolean_yes_label'   => 'bar',
			'boolean_no_label'    => 'baz',
		) ) );
	}

	/**
	 * @covers  ::data
	 * @depends test_method_data_exists
	 * @uses    ::pods_v
	 */
	public function test_method_data_format_type_checkbox() {
		$this->assertEquals( array( 1 => 'bar' ), $this->field->data( 'foo', null, array(
			'boolean_format_type' => 'checkbox',
			'boolean_yes_label'   => 'bar',
		) ) );
	}

	/**
	 * @covers ::regex
	 */
	public function test_method_regex_exists() {
		$this->assertTrue( method_exists( $this->field, 'regex' ), 'Method ::regex does not exist.' );
	}

	/**
	 * @covers  ::regex
	 * @depends test_method_regex_exists
	 */
	public function test_method_regex() {
		$this->assertFalse( $this->field->regex() );
	}

	/**
	 * @covers ::validate
	 */
	public function test_method_validate_exists() {
		$this->assertTrue( method_exists( $this->field, 'validate' ), 'Method ::validate does not exist.' );
	}

	/**
	 * @covers  ::validate
	 * @depends test_method_validate_exists
	 */
	public function test_method_validate() {

		// All values are valid as they are parsed to integers (1 or 0).

		$options = array(
			'boolean_format_type' => 'radio',
			'required'            => false,
		);

		// Empty values.
		$this->assertTrue( $this->field->validate( true, null, $options ) );
		$this->assertTrue( $this->field->validate( 1, null, $options ) );
		$this->assertTrue( $this->field->validate( '1', null, $options ) );
		$this->assertTrue( $this->field->validate( 'Yes', null, $options ) );
		$this->assertTrue( $this->field->validate( 'On', null, $options ) );
		$this->assertTrue( $this->field->validate( 'True', null, $options ) );

		// Non empty values.
		$this->assertTrue( $this->field->validate( false, null, $options ) );
		$this->assertTrue( $this->field->validate( 0, null, $options ) );
		$this->assertTrue( $this->field->validate( '0', null, $options ) );
		$this->assertTrue( $this->field->validate( 'No', null, $options ) );
		$this->assertTrue( $this->field->validate( 'Off', null, $options ) );
		$this->assertTrue( $this->field->validate( 'False', null, $options ) );

		// Other
		$this->assertTrue( $this->field->validate( '', null, $options ) );
		$this->assertTrue( $this->field->validate( 'Foobar', null, $options ) );

		$options = array(
			'boolean_format_type' => 'radio',
			'required'            => true,
		);

		// Empty values.
		$this->assertTrue( $this->field->validate( true, null, $options ) );
		$this->assertTrue( $this->field->validate( 1, null, $options ) );
		$this->assertTrue( $this->field->validate( '1', null, $options ) );
		$this->assertTrue( $this->field->validate( 'Yes', null, $options ) );
		$this->assertTrue( $this->field->validate( 'On', null, $options ) );
		$this->assertTrue( $this->field->validate( 'True', null, $options ) );

		// Non empty values.
		$this->assertTrue( $this->field->validate( false, null, $options ) );
		$this->assertTrue( $this->field->validate( 0, null, $options ) );
		$this->assertTrue( $this->field->validate( '0', null, $options ) );
		$this->assertTrue( $this->field->validate( 'No', null, $options ) );
		$this->assertTrue( $this->field->validate( 'Off', null, $options ) );
		$this->assertTrue( $this->field->validate( 'False', null, $options ) );

		// Other
		$this->assertTrue( $this->field->validate( '', null, $options ) );
		$this->assertTrue( $this->field->validate( 'Foobar', null, $options ) );

		$options = array(
			'boolean_format_type' => 'checkbox',
			'required'            => false,
		);

		// Empty values.
		$this->assertTrue( $this->field->validate( true, null, $options ) );
		$this->assertTrue( $this->field->validate( 1, null, $options ) );
		$this->assertTrue( $this->field->validate( '1', null, $options ) );
		$this->assertTrue( $this->field->validate( 'Yes', null, $options ) );
		$this->assertTrue( $this->field->validate( 'On', null, $options ) );
		$this->assertTrue( $this->field->validate( 'True', null, $options ) );

		// Non empty values.
		$this->assertTrue( $this->field->validate( false, null, $options ) );
		$this->assertTrue( $this->field->validate( 0, null, $options ) );
		$this->assertTrue( $this->field->validate( '0', null, $options ) );
		$this->assertTrue( $this->field->validate( 'No', null, $options ) );
		$this->assertTrue( $this->field->validate( 'Off', null, $options ) );
		$this->assertTrue( $this->field->validate( 'False', null, $options ) );

		// Other
		$this->assertTrue( $this->field->validate( '', null, $options ) );
		$this->assertTrue( $this->field->validate( 'Foobar', null, $options ) );


		/**
		 * Required checkbox.
		 * Only non_empty values are valid since a required checkbox only has one value.
		 */

		$options = array(
			'boolean_format_type' => 'checkbox',
			'required'            => true,
		);

		// Empty values.
		$this->assertTrue( $this->field->validate( true, null, $options ) );
		$this->assertTrue( $this->field->validate( 1, null, $options ) );
		$this->assertTrue( $this->field->validate( '1', null, $options ) );
		$this->assertTrue( $this->field->validate( 'Yes', null, $options ) );
		$this->assertTrue( $this->field->validate( 'On', null, $options ) );
		$this->assertTrue( $this->field->validate( 'True', null, $options ) );

		// Non empty values.
		$this->assertNotTrue( $this->field->validate( false, null, $options ) );
		$this->assertNotTrue( $this->field->validate( 0, null, $options ) );
		$this->assertNotTrue( $this->field->validate( '0', null, $options ) );
		$this->assertNotTrue( $this->field->validate( 'No', null, $options ) );
		$this->assertNotTrue( $this->field->validate( 'Off', null, $options ) );
		$this->assertNotTrue( $this->field->validate( 'False', null, $options ) );

		// Other
		$this->assertNotTrue( $this->field->validate( '', null, $options ) ); // Parses to 0.
		$this->assertNotTrue( $this->field->validate( 'Foobar', null, $options ) ); // Parses to 0.
	}

	/**
	 * @covers  ::is_empty
	 */
	public function test_method_is_empty() {

		// Empty values.
		$this->assertTrue( $this->field->is_empty( false ) );
		$this->assertTrue( $this->field->is_empty( 0 ) );
		$this->assertTrue( $this->field->is_empty( '0' ) );
		$this->assertTrue( $this->field->is_empty( 'No' ) );
		$this->assertTrue( $this->field->is_empty( 'Off' ) );
		$this->assertTrue( $this->field->is_empty( 'False' ) );

		// Non empty values.
		$this->assertFalse( $this->field->is_empty( true ) );
		$this->assertFalse( $this->field->is_empty( 1 ) );
		$this->assertFalse( $this->field->is_empty( '1' ) );
		$this->assertFalse( $this->field->is_empty( 'Yes' ) );
		$this->assertFalse( $this->field->is_empty( 'On' ) );
		$this->assertFalse( $this->field->is_empty( 'True' ) );

		// Other
		$this->assertTrue( $this->field->is_empty( '' ) ); // Parses to 0.
		$this->assertTrue( $this->field->is_empty( 'Foobar' ) ); // Parses to 0.
	}

	/**
	 * @covers  ::is_required
	 */
	public function test_method_is_required() {

		// Default
		$options = array();
		$this->assertFalse( $this->field->is_required( $options ) );

		// Int value.
		$options['required'] = 1;
		$this->assertTrue( $this->field->is_required( $options ) );
		$options['required'] = 0;
		$this->assertFalse( $this->field->is_required( $options ) );

		// Bool value.
		$options['required'] = true;
		$this->assertTrue( $this->field->is_required( $options ) );
		$options['required'] = false;
		$this->assertFalse( $this->field->is_required( $options ) );

		// String values.
		$options['required'] = '1';
		$this->assertTrue( $this->field->is_required( $options ) );
		$options['required'] = '0';
		$this->assertFalse( $this->field->is_required( $options ) );
		$options['required'] = 'true';
		$this->assertTrue( $this->field->is_required( $options ) );
		$options['required'] = 'false';
		$this->assertFalse( $this->field->is_required( $options ) );
		$options['required'] = 'yes';
		$this->assertTrue( $this->field->is_required( $options ) );
		$options['required'] = 'no';
		$this->assertFalse( $this->field->is_required( $options ) );
	}

	/**
	 * @covers ::pre_save
	 */
	public function test_method_pre_save_exists() {
		$this->assertTrue( method_exists( $this->field, 'pre_save' ), 'Method ::pre_save does not exist.' );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_1() {
		$this->assertEquals( 1, $this->field->pre_save( 1 ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_yes() {
		$this->assertEquals( 1, $this->field->pre_save( 'yes' ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_capitalized_yes() {
		$this->assertEquals( 1, $this->field->pre_save( 'Yes' ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_0() {
		$this->assertEquals( 0, $this->field->pre_save( 0 ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_no() {
		$this->assertEquals( 0, $this->field->pre_save( 'no' ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_capitalized_no() {
		$this->assertEquals( 0, $this->field->pre_save( 'No' ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_foo_no_label_match() {
		$this->assertEquals( 0, $this->field->pre_save( 'foo' ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_foo_matches_yes_label() {
		$this->assertEquals( 1, $this->field->pre_save( 'foo', null, null, array( 'boolean_yes_label' => 'foo' ) ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_capitalized_foo_matches_yes_label() {
		$this->assertEquals( 1, $this->field->pre_save( 'Foo', null, null, array( 'boolean_yes_label' => 'foo' ) ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_foo_matches_capitalized_yes_label() {
		$this->assertEquals( 1, $this->field->pre_save( 'foo', null, null, array( 'boolean_yes_label' => 'Foo' ) ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_capitalized_foo_matches_capitalized_yes_label() {
		$this->assertEquals( 1, $this->field->pre_save( 'Foo', null, null, array( 'boolean_yes_label' => 'Foo' ) ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_foo_matches_no_label() {
		$this->assertEquals( 0, $this->field->pre_save( 'foo', null, null, array( 'boolean_no_label' => 'foo' ) ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_capitalized_foo_matches_no_label() {
		$this->assertEquals( 0, $this->field->pre_save( 'Foo', null, null, array( 'boolean_no_label' => 'foo' ) ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_foo_matches_capitalized_no_label() {
		$this->assertEquals( 0, $this->field->pre_save( 'foo', null, null, array( 'boolean_no_label' => 'Foo' ) ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_method_pre_save_value_capitalized_foo_matches_capitalized_no_label() {
		$this->assertEquals( 0, $this->field->pre_save( 'Foo', null, null, array( 'boolean_no_label' => 'Foo' ) ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_pre_save_truthy_variants() {
		$this->assertEquals( 1, $this->field->pre_save( true ) );
		$this->assertEquals( 1, $this->field->pre_save( '1' ) );
		$this->assertEquals( 1, $this->field->pre_save( 'true' ) );
		$this->assertEquals( 1, $this->field->pre_save( 'True' ) );
		$this->assertEquals( 1, $this->field->pre_save( 'on' ) );
		$this->assertEquals( 1, $this->field->pre_save( 'On' ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_pre_save_falsy_variants() {
		$this->assertEquals( 0, $this->field->pre_save( false ) );
		$this->assertEquals( 0, $this->field->pre_save( '0' ) );
		$this->assertEquals( 0, $this->field->pre_save( 'false' ) );
		$this->assertEquals( 0, $this->field->pre_save( 'False' ) );
		$this->assertEquals( 0, $this->field->pre_save( 'off' ) );
		$this->assertEquals( 0, $this->field->pre_save( 'Off' ) );
		$this->assertEquals( 0, $this->field->pre_save( '' ) );
		$this->assertEquals( 0, $this->field->pre_save( null ) );
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_pre_save_custom_yes_label_takes_precedence_over_truthy_parsing() {
		/*
		 * Matching the configured yes label short-circuits to 1 before pods_is_truthy().
		 */
		$this->assertEquals(
			1,
			$this->field->pre_save( 'Absolutely', null, null, [ 'boolean_yes_label' => 'Absolutely' ] )
		);
	}

	/**
	 * @covers  ::pre_save
	 * @depends test_method_pre_save_exists
	 */
	public function test_pre_save_value_matching_no_label_is_still_zero() {
		/*
		 * Only the yes label short-circuits; a custom no label string is not treated as truthy.
		 */
		$this->assertEquals(
			0,
			$this->field->pre_save( 'Nope', null, null, [ 'boolean_no_label' => 'Nope' ] )
		);
	}

	/**
	 * @covers ::ui
	 */
	public function test_method_ui_exists() {
		$this->assertTrue( method_exists( $this->field, 'ui' ), 'Method ::ui does not exist.' );
	}

	/**
	 * @covers  ::ui
	 * @depends test_method_ui_exists
	 */
	public function test_method_ui_defaults_to_no() {
		$this->assertEquals( 'No', $this->field->ui( 'foo', 'bar' ) );
	}

	/**
	 * @covers  ::ui
	 * @depends test_method_ui_exists
	 */
	public function test_method_ui_default_no_label() {
		$this->assertEquals( 'No', $this->field->ui( 'foo', 0 ) );
	}

	/**
	 * @covers  ::ui
	 * @depends test_method_ui_exists
	 */
	public function test_method_ui_default_yes_label() {
		$this->assertEquals( 'Yes', $this->field->ui( 'foo', 1 ) );
	}

	/**
	 * @covers  ::ui
	 * @depends test_method_ui_exists
	 */
	public function test_method_ui_custom_yes_label() {
		$this->assertEquals( 'Bar', $this->field->ui( 'foo', 1, null, array( 'boolean_yes_label' => 'Bar' ) ) );
	}

	/**
	 * @covers  ::ui
	 * @depends test_method_ui_exists
	 */
	public function test_method_ui_custom_no_label() {
		$this->assertEquals( 'Bar', $this->field->ui( 'foo', 0, null, array( 'boolean_no_label' => 'Bar' ) ) );
	}
}
