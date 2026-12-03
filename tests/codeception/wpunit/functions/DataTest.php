<?php

namespace Pods_Unit_Tests\Functions;

use Pods_Unit_Tests\Pods_UnitTestCase;
use Exception;
use stdClass;

/**
 * @group pods
 * @group pods-functions
 * @group pods-functions-data
 */
class DataTest extends Pods_UnitTestCase {

	public static $db_reset_teardown = false;

	public function tearDown(): void {
		global $wpdb;

		$wpdb->show_errors( true );

		parent::tearDown();
	}

	/**
	 * @covers ::pods_sanitize
	 */
	public function test_pods_sanitize_returns_empty_string() {
		$this->assertEquals( '', pods_sanitize( '' ) );
	}

	/**
	 * @covers ::pods_sanitize
	 */
	public function test_pods_sanitize_returns_int() {
		$this->assertEquals( 1, pods_sanitize( 1 ) );
	}

	/**
	 * @covers ::pods_sanitize
	 */
	public function test_pods_sanitize_returns_float() {
		$this->assertEquals( 12.348329, pods_sanitize( 12.348329 ) );
	}

	/**
	 * @covers ::pods_sanitize
	 */
	public function test_pods_sanitize_null() {
		$this->assertEquals( null, pods_sanitize( null ) );
	}

	/**
	 * @covers ::pods_sanitize
	 */
	public function test_pods_sanitize_returns_object() {
		$object      = new stdClass();
		$object->foo = 1;
		$object->bar = 'a test string';

		$this->assertEquals( $object, pods_sanitize( $object ) );
	}

	/**
	 * @covers ::pods_sanitize
	 */
	public function test_pods_sanitize_returns_array() {
		$array = [
			'foo' => 1,
			'bar' => 'a test string',
		];
		$this->assertEquals( $array, pods_sanitize( $array ) );
	}

	/**
	 * @covers ::pods_sanitize
	 */
	public function test_pods_sanitize_string() {
		$original = "'\\`";

		$this->assertEquals( "\'\\\`", pods_sanitize( $original ) );
	}

	/**
	 * @covers ::pods_sanitize
	 */
	public function test_pods_sanitize_sql() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	/**
	 * @covers ::pods_sanitize_like
	 */
	public function test_pods_sanitize_like() {
		$original = 'test%test%';

		$this->assertEquals( 'test\\\\%test\\\\%', pods_sanitize_like( $original ) );
	}

	/**
	 * @covers ::pods_slash
	 */
	public function test_pods_slash() {
		$original = "slash'this";

		$this->assertEquals( "slash\\'this", pods_slash( $original ) );
	}

	/**
	 * @covers ::pods_unsanitize
	 */
	public function test_pods_unsanitize() {
		$original = "unsanitize\\'this";

		$this->assertEquals( "unsanitize'this", pods_unsanitize( $original ) );
	}

	/**
	 * @covers ::pods_unslash
	 */
	public function test_pods_unslash() {
		$original = "unslash\\'this";

		$this->assertEquals( "unslash'this", pods_unslash( $original ) );
	}

	/**
	 * @covers ::pods_trim
	 */
	public function test_pods_trim() {
		$string = ' test ';

		$this->assertEquals( 'test', pods_trim( $string ) );

		$this->assertEquals( ' test', pods_trim( $string, null, 'r' ) );

		$this->assertEquals( 'test ', pods_trim( $string, null, 'l' ) );

		$string = ' test & ';

		$this->assertEquals( 'test', pods_trim( $string, ' &' ) );

		$this->assertEquals( ' test', pods_trim( $string, ' &', 'r' ) );

		// Arrays.

		$array = [
			' test ',
			' test2 ',
		];

		$result = [
			'test',
			'test2',
		];

		$this->assertEquals( $result, pods_trim( $array ) );

		$result = [
			' test',
			' test2',
		];

		$this->assertEquals( $result, pods_trim( $array, null, 'r' ) );

		$array = [
			' test  & ',
			' test2 ',
		];

		$result = [
			' test',
			' test2',
		];

		$this->assertEquals( $result, pods_trim( $array, ' &', 'r' ) );

		// Objects.

		$object        = new stdClass();
		$object->test  = ' test ';
		$object->test2 = ' test2 ';

		$result        = new stdClass();
		$result->test  = 'test';
		$result->test2 = 'test2';

		$this->assertEquals( $result, pods_trim( $object ) );

		$result->test  = ' test';
		$result->test2 = ' test2';

		$this->assertEquals( $result, pods_trim( $object, null, 'r' ) );

		$object->test  = ' test  & ';
		$object->test2 = ' test2 ';

		$result->test  = ' test';
		$result->test2 = ' test2';

		$this->assertEquals( $result, pods_trim( $object, ' &', 'r' ) );
	}

	/**
	 * @covers pods_traverse
	 */
	public function test_pods_traverse() {

		/**
		 * Array values.
		 */
		$value = array(
			'foobar',
			'one' => 1,
			'two' => '2',
			'decimals' => array(
				'no_key',
				'second_no_key',
				'third_no_key',
				'half'    => 0.5,
				'onehalf' => 1.5,
			),
		);

		// No traversal.
		$this->assertEquals( $value, pods_traverse( null, $value ) );

		// String traversal.
		$this->assertEquals( 1, pods_traverse( 'one', $value ) );
		$this->assertEquals( '2', pods_traverse( 'two', $value ) );
		$this->assertEquals( 1.5, pods_traverse( 'decimals.onehalf', $value ) );
		$this->assertEquals( null, pods_traverse( 'invalid', $value ) );
		$this->assertEquals( null, pods_traverse( 'decimals.invalid', $value ) );

		// Array traversal.
		$this->assertEquals( 1, pods_traverse( array( 'one' ), $value ) );
		$this->assertEquals( '2', pods_traverse( array( 'two' ), $value ) );
		$this->assertEquals( 1.5, pods_traverse( array( 'decimals', 'onehalf' ), $value ) );
		$this->assertEquals( null, pods_traverse( array( 'invalid' ), $value ) );
		$this->assertEquals( null, pods_traverse( array( 'decimals', 'invalid' ), $value ) );

		// Numeric array keys.
		$this->assertEquals( 'foobar', pods_traverse( 0, $value ) );
		$this->assertEquals( 'third_no_key', pods_traverse( 'decimals.2', $value ) );
		$this->assertEquals( 'foobar', pods_traverse( array( 0 ), $value ) );
		$this->assertEquals( 'third_no_key', pods_traverse( array( 'decimals', 2 ), $value ) );

		/**
		 * Object values.
		 * Numeric keys not available in objects.
		 */
		$value                    = new stdClass();
		$value->one               = 1;
		$value->two               = '2';
		$value->decimals          = new stdClass();
		$value->decimals->half    = 0.5;
		$value->decimals->onehalf = 1.5;

		// No traversal.
		$this->assertEquals( $value, pods_traverse( null, $value ) );

		// String traversal.
		$this->assertEquals( 1, pods_traverse( 'one', $value ) );
		$this->assertEquals( '2', pods_traverse( 'two', $value ) );
		$this->assertEquals( 1.5, pods_traverse( 'decimals.onehalf', $value ) );
		$this->assertEquals( null, pods_traverse( 'invalid', $value ) );
		$this->assertEquals( null, pods_traverse( 'decimals.invalid', $value ) );

		// Array traversal.
		$this->assertEquals( 1, pods_traverse( array( 'one' ), $value ) );
		$this->assertEquals( '2', pods_traverse( array( 'two' ), $value ) );
		$this->assertEquals( 1.5, pods_traverse( array( 'decimals', 'onehalf' ), $value ) );
		$this->assertEquals( null, pods_traverse( array( 'invalid' ), $value ) );
		$this->assertEquals( null, pods_traverse( array( 'decimals', 'invalid' ), $value ) );

	}

	public function test_pods_v() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_v_sanitized() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_v_set() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_var() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_var_raw() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_var_set() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_query_arg() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_query() {
		$sql = "
			SELECT ID
			FROM @wp_posts
		    LIMIT 1
	    ";

		$result = pods_query( $sql );

		$this->assertTrue( is_array( $result ) );
		$this->assertCount( 1, $result );
		$this->assertArrayHasKey( 0, $result );
		$this->assertTrue( is_object( $result[0] ) );
		$this->assertObjectHasAttribute( 'ID', $result[0] );
		$this->assertTrue( is_numeric( $result[0]->ID ) );
	}

	public function test_pods_query_with_error() {
		global $wpdb;

		$wpdb->hide_errors();
		$wpdb->suppress_errors( true );

		$sql = "
			SELECT ID
			FROM @wp_postssssss
		    WHERE ID = 123456
		    LIMIT 1
	    ";

		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'Database Error' );

		$result = pods_query( $sql );

		$this->assertFalse( $result );
	}

	public function test_pods_query_with_custom_error_message() {
		global $wpdb;

		$wpdb->hide_errors();
		$wpdb->suppress_errors( true );

		$sql = "
			SELECT ID
			FROM @wp_postssssss
		    WHERE ID = 123456
		    LIMIT 1
	    ";

		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'Custom database error message' );

		$result = pods_query( $sql, 'Custom database error message' );

		$this->assertFalse( $result );
	}

	public function test_pods_query_with_results_error() {
		$sql = "
			SELECT ID
			FROM @wp_posts
		    WHERE ID != 123456
		    LIMIT 1
	    ";

		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'I have results but I should not' );

		$result = pods_query( $sql, 'Database Error', 'I have results but I should not' );

		$this->assertFalse( $result );
	}

	public function test_pods_query_with_no_results_error() {
		$sql = "
			SELECT ID
			FROM @wp_posts
		    WHERE ID = 123456
		    LIMIT 1
	    ";

		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'I have no results but I should' );

		$result = pods_query( $sql, 'Database Error', null, 'I have no results but I should' );

		$this->assertFalse( $result );
	}

	public function test_pods_query_prepare() {
		$sql = "
			SELECT ID
			FROM @wp_posts
		    WHERE
		        ID != %d
		        AND post_title != %s
		    LIMIT 1
	    ";

		$result = pods_query_prepare( $sql, [ 1234, 'Not this title' ] );

		$this->assertTrue( is_array( $result ) );
		$this->assertCount( 1, $result );
		$this->assertArrayHasKey( 0, $result );
		$this->assertTrue( is_object( $result[0] ) );
		$this->assertObjectHasAttribute( 'ID', $result[0] );
		$this->assertTrue( is_numeric( $result[0]->ID ) );
	}

	public function test_pods_query_prepare_with_error() {
		global $wpdb;

		$wpdb->hide_errors();
		$wpdb->suppress_errors( true );

		$sql = "
			SELECT ID
			FROM @wp_postssssss
		    WHERE
		        ID != %d
		        AND post_title != %s
		    LIMIT 1
	    ";

		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'Database Error' );

		$result = pods_query_prepare( $sql, [ 1234, 'Not this title' ] );

		$this->assertFalse( $result );
	}

	public function test_pods_query_prepare_with_custom_error_message() {
		global $wpdb;

		$wpdb->hide_errors();
		$wpdb->suppress_errors( true );

		$sql = "
			SELECT ID
			FROM @wp_postssssss
		    WHERE
		        ID != %d
		        AND post_title != %s
		    LIMIT 1
	    ";

		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'Custom database error message' );

		$result = pods_query_prepare( $sql, [ 1234, 'Not this title' ], 'Custom database error message' );

		$this->assertFalse( $result );
	}

	public function test_pods_query_prepare_with_results_error() {
		$sql = "
			SELECT ID
			FROM @wp_posts
		    WHERE
		        ID != %d
		        AND post_title != %s
		    LIMIT 1
	    ";

		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'I have results but I should not' );

		$result = pods_query_prepare( $sql, [ 1234, 'Not this title' ], 'Database Error', 'I have results but I should not' );

		$this->assertFalse( $result );
	}

	public function test_pods_query_prepare_with_no_results_error() {
		$sql = "
			SELECT ID
			FROM @wp_posts
		    WHERE
		        ID = %d
		        AND post_title = %s
		    LIMIT 1
	    ";

		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'I have no results but I should' );

		$result = pods_query_prepare( $sql, [ 1234, 'Not this title' ], 'Database Error', null, 'I have no results but I should' );

		$this->assertFalse( $result );
	}

	public function test_pods_var_update() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_cast() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	/**
	 * @covers ::pods_is_valid_item_id
	 */
	public function test_pods_is_valid_item_id_allows_numeric_and_slug_values() {
		$this->assertTrue( pods_is_valid_item_id( 123 ) );
		$this->assertTrue( pods_is_valid_item_id( '123' ) );
		$this->assertTrue( pods_is_valid_item_id( 'my-slug' ) );
		$this->assertTrue( pods_is_valid_item_id( 'item-1' ) );
	}

	/**
	 * @covers ::pods_is_valid_item_id
	 */
	public function test_pods_is_valid_item_id_empty_requires_allow_empty_flag() {
		$this->assertFalse( pods_is_valid_item_id( null ) );
		$this->assertFalse( pods_is_valid_item_id( '' ) );
		$this->assertFalse( pods_is_valid_item_id( 0 ) );
		$this->assertFalse( pods_is_valid_item_id( '0' ) );

		$this->assertTrue( pods_is_valid_item_id( null, true ) );
		$this->assertTrue( pods_is_valid_item_id( '', true ) );
		$this->assertTrue( pods_is_valid_item_id( 0, true ) );
		$this->assertTrue( pods_is_valid_item_id( '0', true ) );
	}

	/**
	 * @covers ::pods_is_valid_item_id
	 */
	public function test_pods_is_valid_item_id_rejects_non_scalar_and_unsafe_strings() {
		$this->assertFalse( pods_is_valid_item_id( [ 'where' => '1=1' ] ) );
		$this->assertFalse( pods_is_valid_item_id( (object) [ 'sql' => 'SELECT 1' ] ) );
		$this->assertFalse( pods_is_valid_item_id( true ) );
		$this->assertFalse( pods_is_valid_item_id( 1.5 ) );
		$this->assertFalse( pods_is_valid_item_id( -1 ) );
		$this->assertFalse( pods_is_valid_item_id( 'a b' ) );
		$this->assertFalse( pods_is_valid_item_id( '1;DROP' ) );
		$this->assertFalse( pods_is_valid_item_id( 'SLEEP(5)' ) );
		$this->assertFalse( pods_is_valid_item_id( 'My-Slug' ) );
		$this->assertFalse( pods_is_valid_item_id( 'my_item' ) );
		$this->assertFalse( pods_is_valid_item_id( '`x`' ) );
	}

	public function test_pods_create_slug() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_unique_slug() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_clean_name() {
		$this->assertEquals( '_test_field_name_', pods_clean_name( ' _Test field! name_ ' ) );
		$this->assertEquals( '_test_field_name_', pods_clean_name( ' _Test field!  name_ ' ) );
		$this->assertEquals( '_test_field__name_', pods_clean_name( ' _Test field! __name_ ' ) );
		$this->assertEquals( '_test_field__name_', pods_clean_name( ' _Test_field!__name_ ' ) );
		$this->assertEquals( 'test_field-name', pods_clean_name( ' Test field-name ' ) );
		$this->assertEquals( 'test_field-name', pods_clean_name( ' Test field--name ' ) );

		$this->assertEquals( 'Test_field_name', pods_clean_name( ' Test field! name ', false ) );
		$this->assertEquals( 'Test_field_name', pods_clean_name( ' Test field!  name ', false ) );
		$this->assertEquals( 'Test_field__name', pods_clean_name( ' Test field! __name ', false ) );
		$this->assertEquals( 'Test_field__name', pods_clean_name( ' Test_field!__name',  false ) );

		$this->assertEquals( 'test_field_name', pods_clean_name( ' _Test field! name_ ', true, true ) );
		$this->assertEquals( 'test_field_name', pods_clean_name( ' _Test field!  name_ ', true, true ) );
		$this->assertEquals( 'test_field__name', pods_clean_name( ' _Test field! __name_ ', true, true ) );
		$this->assertEquals( 'test_field__name', pods_clean_name( ' _Test_field!__name_ ', true, true ) );
	}

	/**
	 * @covers ::pods_absint
	 */
	public function test_pods_absint() {
		$this->assertEquals( 1, pods_absint( 1.234 ) );
	}

	/**
	 * @covers ::pods_absint
	 */
	public function test_pods_absint_no_negative() {
		$this->assertEquals( 1, pods_absint( - 1.234 ) );
	}

	/**
	 * @covers ::pods_absint
	 */
	public function test_pods_absint_allows_negative() {
		$this->assertEquals( - 1, pods_absint( - 1.234, true, true ) );
	}

	/**
	 * @covers ::pods_absint
	 */
	public function test_pods_absint_returns_zero_for_string() {
		$this->assertEquals( 0, pods_absint( 'asdf' ) );
	}

	public function test_pods_str_replace() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	/**
	 * @covers ::pods_mb_strlen
	 */
	public function test_pods_mb_strlen() {
		$this->assertEquals( 4, pods_mb_strlen( 'asdf' ) );
	}

	/**
	 * @covers ::pods_mb_substr
	 */
	public function test_pods_mb_substr() {
		$this->assertEquals( 'sd', pods_mb_substr( 'asdf', 1, 2 ) );
	}

	/**
	 * @covers ::pods_evaluate_tags
	 * @covers ::pods_evaluate_tag
	 */
	public function test_pods_evaluate_tags() {
		global $wpdb;

		/**
		 * Special magic tags.
		 *
		 * @link https://docs.pods.io/displaying-pods/magic-tags/special-magic-tags/
		 */
		$this->assertEquals( $wpdb->prefix, pods_evaluate_tag( '{@prefix}' ) );
		$this->assertEquals( get_template_directory_uri(), pods_evaluate_tag( '{@template-url}' ) );
		$this->assertEquals( get_stylesheet_directory_uri(), pods_evaluate_tag( '{@stylesheet-url}' ) );
		$this->assertEquals( site_url(), pods_evaluate_tag( '{@site-url}' ) );
		$this->assertEquals( home_url(), pods_evaluate_tag( '{@home-url}' ) );
		$this->assertEquals( admin_url(), pods_evaluate_tag( '{@admin-url}' ) );
		$this->assertEquals( includes_url(), pods_evaluate_tag( '{@includes-url}' ) );
		$this->assertEquals( plugins_url(), pods_evaluate_tag( '{@plugins-url}' ) );
		$this->assertEquals( network_site_url(), pods_evaluate_tag( '{@network-site-url}' ) );
		$this->assertEquals( network_home_url(), pods_evaluate_tag( '{@network-home-url}' ) );
		$this->assertEquals( network_admin_url(), pods_evaluate_tag( '{@network-admin-url}' ) );
		$this->assertEquals( user_admin_url(), pods_evaluate_tag( '{@user-admin-url}' ) );
		$this->assertEquals( date_i18n( 'Y-m-d' ), pods_evaluate_tag( '{@date.Y-m-d}' ) );
		$this->assertEquals( date_i18n( 'Y-m-d', strtotime( 'tomorrow' ) ), pods_evaluate_tag( '{@date.Y-m-d|tomorrow}' ) );

		// First log in the user.
		$user_id = $this->factory()->user->create();
		wp_set_current_user( $user_id );

		// Should be `ID` but added lowercase for backwards compatibility.
		$this->assertEquals( get_current_user_id(), pods_evaluate_tag( '{@user.id}' ) );
	}

	/**
	 * @covers ::pods_evaluate_tag_sql
	 */
	public function test_pods_evaluate_tag_sql() {

		$params = array(
			'sanitize' => true,
			'fallback' => '""',
		);

		// EQUALS

		$sql     = "value = {@get.test_sql_tag}";
		$compare = 'value = ""';

		$this->assertEquals( pods_evaluate_tags_sql( $sql, $params ), $compare );

		$_GET['test_sql_tag'] = '5797';
		$compare              = 'value = 5797';

		$this->assertEquals( pods_evaluate_tags_sql( $sql, $params ), $compare );

		// LIKE

		$sql     = "value LIKE '{@get.test_sql_tag_like}%'";
		$compare = "value LIKE '%'";

		$this->assertEquals( pods_evaluate_tags_sql( $sql, $params ), $compare );

		$_GET['test_sql_tag_like'] = '5797';
		$compare                   = "value LIKE '5797%'";

		$this->assertEquals( pods_evaluate_tags_sql( $sql, $params ), $compare );
	}

	public function test_pods_evaluate_tag_sanitized() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_evaluate_tag() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_serial_comma() {
		$values = [
			'test1',
			'test2',
			'test3',
		];

		$result = 'test1, test2, and test3';

		$this->assertEquals( $result, pods_serial_comma( $values ) );

		$args = [
			'serial' => false,
		];

		$result = 'test1, test2 and test3';

		$this->assertEquals( $result, pods_serial_comma( $values, $args ) );

		$args = [
			'separator' => ' | ',
			'serial'    => false,
		];

		$result = 'test1 | test2 and test3';

		$this->assertEquals( $result, pods_serial_comma( $values, $args ) );

		$args = [
			'and'    => ' & ',
			'serial' => false,
		];

		$result = 'test1, test2 & test3';

		$this->assertEquals( $result, pods_serial_comma( $values, $args ) );

		$args = [
			'separator' => ' | ',
			'and'       => ' | ',
			'serial'    => false,
		];

		$result = 'test1 | test2 | test3';

		$this->assertEquals( $result, pods_serial_comma( $values, $args ) );
	}

	public function test_pods_var_user() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_hierarchical_list() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_hierarchical_list_recurse() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_hierarchical_select() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_hierarchical_select_recurse() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_list_filter() {
		// Test objects since that is not supported by wp_list_filter.

		$obj       = new stdClass();
		$obj->obj1 = new stdClass();
		$obj->obj2 = new stdClass();
		$obj->obj3 = new stdClass();
		$obj->obj4 = new stdClass();

		$obj->obj1->status = 'published';
		$obj->obj2->status = 'published';
		$obj->obj3->status = 'draft';
		$obj->obj4->status = 'published';

		$obj->obj1->param = 'valid';
		$obj->obj2->param = 'invalid';
		$obj->obj3->param = 'valid';
		$obj->obj4->param = 'valid';

		$args = [
			'status' => 'published',
			'param'  => 'valid',
		];

		$result = $obj;
		unset( $result->obj2 );
		unset( $result->obj3 );

		$this->assertEquals( $result, pods_list_filter( $obj, $args ) );

		// NOT operator.

		$args = [
			'status' => 'published',
		];

		$result = $obj;
		unset( $result->obj1 );
		unset( $result->obj2 );
		unset( $result->obj4 );

		$this->assertEquals( $result, pods_list_filter( $obj, $args, 'NOT' ) );
	}

	public function test_pods_clean_linebreaks() {
		$input = "
			My text here.
\t
			My second text here.
\t

			My extended text here.

\t

		";

		$expected = "
			My text here.

			My second text here.

			My extended text here.

		";

		$this->assertEquals( $expected, pods_clean_linebreaks( $input ) );
	}

}
