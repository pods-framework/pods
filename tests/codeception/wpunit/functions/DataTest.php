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

		// Clean up superglobals from pods_v tests
		unset(
			$_GET['test_get'],
			$_GET['empty_string'],
			$_GET['zero'],
			$_GET['false'],
			$_GET['test_cast'],
			$_GET['test_allowed'],
			$_GET['test_allowed_single'],
			$_GET['test_bool'],
			$_GET['test_sql_tag'],
			$_GET['test_sql_tag_two'],
			$_POST['test_post'],
			$_REQUEST['test_request'],
			$_COOKIE['test_cookie'],
			$_SERVER['TEST_SERVER_VAR']
		);

		// Clean up session variables
		if ( isset( $_SESSION['test_pods_v_session'] ) ) {
			unset( $_SESSION['test_pods_v_session'] );
		}

		// Clean up global variables
		if ( isset( $GLOBALS['test_pods_v_global'] ) ) {
			unset( $GLOBALS['test_pods_v_global'] );
		}

		// Clean up options
		delete_option( 'test_pods_v_option' );
		delete_site_option( 'test_pods_v_site_option' );

		// Clean up transients
		delete_transient( 'test_pods_v_transient' );
		delete_site_transient( 'test_pods_v_site_transient' );

		// Clean up cache
		wp_cache_delete( 'test_pods_v_cache', 'test_group' );

		// Reset current user
		wp_set_current_user( 0 );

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
			'one'      => 1,
			'two'      => '2',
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

	public function test_pods_v_get() {
		$_GET['test_get'] = 'test value';

		$this->assertEquals( 'test value', pods_v( 'test_get' ) );
		$this->assertEquals( 'test value', pods_v( 'test_get', 'get' ) );
	}

	public function test_pods_v_post() {
		$_POST['test_post'] = 'test value';

		$this->assertEquals( 'test value', pods_v( 'test_post', 'post' ) );
	}

	public function test_pods_v_request() {
		$_REQUEST['test_request'] = 'test value';

		$this->assertEquals( 'test value', pods_v( 'test_request', 'request' ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_array() {
		$array = [
			'key1' => 'value1',
			'key2' => 'value2',
		];

		$this->assertEquals( 'value1', pods_v( 'key1', $array ) );
		$this->assertEquals( 'value2', pods_v( 'key2', $array ) );
		$this->assertNull( pods_v( 'key3', $array ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_object() {
		$object       = new stdClass();
		$object->key1 = 'value1';
		$object->key2 = 'value2';

		$this->assertEquals( 'value1', pods_v( 'key1', $object ) );
		$this->assertEquals( 'value2', pods_v( 'key2', $object ) );
		$this->assertNull( pods_v( 'key3', $object ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_default() {
		$this->assertEquals( 'default_value', pods_v( 'nonexistent', 'get', 'default_value' ) );
		$this->assertNull( pods_v( 'nonexistent', 'get' ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_strict() {
		$_GET['empty_string'] = '';
		$_GET['zero']         = 0;
		$_GET['false']        = false;

		$this->assertEquals( '', pods_v( 'empty_string', 'get', 'default' ) );
		$this->assertEquals( 'default', pods_v( 'empty_string', 'get', 'default', true ) );

		$this->assertEquals( 0, pods_v( 'zero', 'get', 'default' ) );
		$this->assertEquals( 'default', pods_v( 'zero', 'get', 'default', true ) );

		$this->assertEquals( false, pods_v( 'false', 'get', 'default' ) );
		$this->assertEquals( 'default', pods_v( 'false', 'get', 'default', true ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_casting() {
		$_GET['test_cast'] = '123';
		$result            = pods_v( 'test_cast', 'get', 456, false, [ 'casting' => true ] );
		$this->assertIsInt( $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_allowed() {
		$_GET['test_allowed'] = 'valid';

		$result = pods_v( 'test_allowed', 'get', 'default', false, [ 'allowed' => [ 'valid', 'also_valid' ] ] );
		$this->assertEquals( 'valid', $result );

		$_GET['test_allowed'] = 'invalid';
		$result               = pods_v( 'test_allowed', 'get', 'default', false, [
			'allowed' => [
				'valid',
				'also_valid',
			],
		] );
		$this->assertEquals( 'default', $result );

		$_GET['test_allowed_single'] = 'exact_match';
		$result                      = pods_v( 'test_allowed_single', 'get', 'default', false, [ 'allowed' => 'exact_match' ] );
		$this->assertEquals( 'exact_match', $result );

		$_GET['test_allowed_single'] = 'no_match';
		$result                      = pods_v( 'test_allowed_single', 'get', 'default', false, [ 'allowed' => 'exact_match' ] );
		$this->assertEquals( 'default', $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_prefix() {
		global $wpdb;

		$result = pods_v( null, 'prefix' );
		$this->assertEquals( $wpdb->prefix, $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_cookie() {
		$_COOKIE['test_cookie'] = 'cookie_value';

		$this->assertEquals( 'cookie_value', pods_v( 'test_cookie', 'cookie' ) );
		$this->assertNull( pods_v( 'nonexistent_cookie', 'cookie' ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_constant() {
		if ( ! defined( 'TEST_PODS_V_CONSTANT' ) ) {
			define( 'TEST_PODS_V_CONSTANT', 'constant_value' );
		}

		$this->assertEquals( 'constant_value', pods_v( 'TEST_PODS_V_CONSTANT', 'constant' ) );
		$this->assertNull( pods_v( 'NONEXISTENT_CONSTANT', 'constant' ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_option() {
		add_option( 'test_pods_v_option', 'option_value' );

		$this->assertEquals( 'option_value', pods_v( 'test_pods_v_option', 'option' ) );
		$this->assertEquals( 'default_option', pods_v( 'nonexistent_option', 'option', 'default_option' ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_site_option() {
		add_site_option( 'test_pods_v_site_option', 'site_option_value' );

		$this->assertEquals( 'site_option_value', pods_v( 'test_pods_v_site_option', 'site-option' ) );
		$this->assertEquals( 'default_site_option', pods_v( 'nonexistent_site_option', 'site-option', 'default_site_option' ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_transient() {
		set_transient( 'test_pods_v_transient', 'transient_value', 3600 );

		$this->assertEquals( 'transient_value', pods_v( 'test_pods_v_transient', 'transient' ) );
		$this->assertFalse( pods_v( 'nonexistent_transient', 'transient' ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_site_transient() {
		set_site_transient( 'test_pods_v_site_transient', 'site_transient_value', 3600 );

		$this->assertEquals( 'site_transient_value', pods_v( 'test_pods_v_site_transient', 'site-transient' ) );
		$this->assertFalse( pods_v( 'nonexistent_site_transient', 'site-transient' ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_cache() {
		wp_cache_set( 'test_pods_v_cache', 'cache_value', 'test_group' );

		$this->assertEquals( 'cache_value', pods_v( 'test_pods_v_cache|test_group', 'cache' ) );
		$this->assertEquals( 'cache_value', pods_v( [ 'test_pods_v_cache', 'test_group' ], 'cache' ) );
		$this->assertFalse( pods_v( 'nonexistent_cache|test_group', 'cache' ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_template_url() {
		$result = pods_v( null, 'template-url' );
		$this->assertEquals( get_template_directory_uri(), $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_stylesheet_url() {
		$result = pods_v( null, 'stylesheet-url' );
		$this->assertEquals( get_stylesheet_directory_uri(), $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_site_url() {
		$result = pods_v( null, 'site-url' );
		$this->assertEquals( get_site_url(), $result );

		$result = pods_v( [ null, '/test-path' ], 'site-url' );
		$this->assertEquals( get_site_url( null, '/test-path' ), $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_home_url() {
		$result = pods_v( null, 'home-url' );
		$this->assertEquals( get_home_url(), $result );

		$result = pods_v( [ null, '/test-path' ], 'home-url' );
		$this->assertEquals( get_home_url( null, '/test-path' ), $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_admin_url() {
		$result = pods_v( null, 'admin-url' );
		$this->assertEquals( get_admin_url(), $result );

		$result = pods_v( [ null, 'admin.php' ], 'admin-url' );
		$this->assertEquals( get_admin_url( null, 'admin.php' ), $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_includes_url() {
		$result = pods_v( '', 'includes-url' );
		$this->assertEquals( includes_url(), $result );

		$result = pods_v( 'js/jquery/jquery.js', 'includes-url' );
		$this->assertEquals( includes_url( 'js/jquery/jquery.js' ), $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_content_url() {
		$result = pods_v( '', 'content-url' );
		$this->assertEquals( content_url(), $result );

		$result = pods_v( '/uploads', 'content-url' );
		$this->assertEquals( content_url( '/uploads' ), $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_plugins_url() {
		$result = pods_v( '', 'plugins-url' );
		$this->assertEquals( plugins_url(), $result );

		$result = pods_v( 'test-plugin/asset.js', 'plugins-url' );
		$this->assertEquals( plugins_url( 'test-plugin/asset.js' ), $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_network_site_url() {
		$result = pods_v( '', 'network-site-url' );
		$this->assertEquals( network_site_url(), $result );

		$result = pods_v( [ '/path' ], 'network-site-url' );
		$this->assertEquals( network_site_url( '/path' ), $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_network_home_url() {
		$result = pods_v( '', 'network-home-url' );
		$this->assertEquals( network_home_url(), $result );

		$result = pods_v( [ '/path' ], 'network-home-url' );
		$this->assertEquals( network_home_url( '/path' ), $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_network_admin_url() {
		$result = pods_v( '', 'network-admin-url' );
		$this->assertEquals( network_admin_url(), $result );

		$result = pods_v( [ 'settings.php' ], 'network-admin-url' );
		$this->assertEquals( network_admin_url( 'settings.php' ), $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_user_admin_url() {
		$result = pods_v( '', 'user-admin-url' );
		$this->assertEquals( user_admin_url(), $result );

		$result = pods_v( [ 'profile.php' ], 'user-admin-url' );
		$this->assertEquals( user_admin_url( 'profile.php' ), $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_date() {
		$result = pods_v( 'Y-m-d', 'date' );
		$this->assertEquals( date_i18n( 'Y-m-d' ), $result );

		$result = pods_v( 'Y-m-d|2024-01-01', 'date' );
		$this->assertEquals( date_i18n( 'Y-m-d', strtotime( '2024-01-01' ) ), $result );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_post_id() {
		$post_id = $this->factory->post->create();

		$result = pods_v( $post_id, 'post_id' );
		$this->assertEquals( $post_id, $result );

		// Test with empty var should use current post
		global $post;
		$old_post = $post;
		$post     = get_post( $post_id );

		$result = pods_v( '', 'post_id' );
		$this->assertEquals( $post_id, $result );

		$post = $old_post;
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_user() {
		$user_id = $this->factory->user->create( [
			'user_login' => 'testuser',
			'user_email' => 'testuser@example.com',
			'first_name' => 'Test',
			'last_name'  => 'User',
		] );

		wp_set_current_user( $user_id );

		$this->assertEquals( $user_id, pods_v( 'ID', 'user' ) );
		$this->assertEquals( $user_id, pods_v( 'id', 'user' ) ); // Test lowercase conversion
		$this->assertEquals( 'testuser', pods_v( 'user_login', 'user' ) );
		$this->assertEquals( 'testuser@example.com', pods_v( 'user_email', 'user' ) );

		wp_set_current_user( 0 );

		// When logged out, ID should return 0
		$this->assertEquals( 0, pods_v( 'ID', 'user' ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_global() {
		$GLOBALS['test_pods_v_global'] = 'global_value';

		$this->assertEquals( 'global_value', pods_v( 'test_pods_v_global', 'global' ) );
		$this->assertEquals( 'global_value', pods_v( 'test_pods_v_global', 'globals' ) );
		$this->assertNull( pods_v( 'nonexistent_global', 'global' ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_session() {
		if ( ! isset( $_SESSION ) ) {
			$_SESSION = [];
		}

		$_SESSION['test_pods_v_session'] = 'session_value';

		$this->assertEquals( 'session_value', pods_v( 'test_pods_v_session', 'session' ) );
		$this->assertNull( pods_v( 'nonexistent_session', 'session' ) );
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_disallowed_types_for_magic_tag() {
		$_SERVER['TEST_SERVER_VAR'] = 'server_value';

		// Without source restriction, should work
		$this->assertEquals( 'server_value', pods_v( 'TEST_SERVER_VAR', 'server' ) );

		// With magic-tag source, server type should be disallowed
		$result = pods_v( 'TEST_SERVER_VAR', 'server', 'default', false, [ 'source' => 'magic-tag' ] );
		$this->assertEquals( 'default', $result );

		update_option( 'pods_test_magic_tag_option', 'option-value' );
		update_site_option( 'pods_test_magic_tag_site_option', 'site-option-value' );

		$this->assertEquals( 'option-value', pods_v( 'pods_test_magic_tag_option', 'option' ) );
		$this->assertEquals(
			'default',
			pods_v( 'pods_test_magic_tag_option', 'option', 'default', false, [ 'source' => 'magic-tag' ] )
		);

		$this->assertEquals( 'site-option-value', pods_v( 'pods_test_magic_tag_site_option', 'site-option' ) );
		$this->assertEquals(
			'default',
			pods_v( 'pods_test_magic_tag_site_option', 'site-option', 'default', false, [ 'source' => 'magic-tag' ] )
		);
	}

	/**
	 * @covers ::pods_v
	 */
	public function test_pods_v_invalid_type() {
		$result = pods_v( 'test', null );
		$this->assertNull( $result );

		$result = pods_v( 'test', '' );
		$this->assertNull( $result );
	}

	/**
	 * @covers ::pods_v_bool
	 */
	public function test_pods_v_bool_basic() {
		// Test with truthy value
		$_GET['test_bool'] = '1';
		$this->assertTrue( pods_v_bool( 'test_bool' ) );

		// Test with falsy value
		$_GET['test_bool'] = '0';
		$this->assertFalse( pods_v_bool( 'test_bool' ) );

		// Test with default true
		$this->assertTrue( pods_v_bool( 'nonexistent_bool', 'get', true ) );

		// Test with default false
		$this->assertFalse( pods_v_bool( 'nonexistent_bool', 'get', false ) );
	}

	/**
	 * @covers ::pods_v_bool
	 */
	public function test_pods_v_bool_return_type() {
		// Ensure return type is always boolean
		$_GET['test_bool'] = '1';
		$result            = pods_v_bool( 'test_bool' );
		$this->assertIsBool( $result );

		$_GET['test_bool'] = '0';
		$result            = pods_v_bool( 'test_bool' );
		$this->assertIsBool( $result );

		// Test with non-existent value
		$result = pods_v_bool( 'nonexistent' );
		$this->assertIsBool( $result );
	}

	/**
	 * @covers ::pods_is_truthy
	 */
	public function test_pods_is_truthy_with_null() {
		$this->assertFalse( pods_is_truthy( null ) );
	}

	/**
	 * @covers ::pods_is_truthy
	 */
	public function test_pods_is_truthy_with_boolean() {
		$this->assertTrue( pods_is_truthy( true ) );
		$this->assertFalse( pods_is_truthy( false ) );
	}

	/**
	 * @covers ::pods_is_truthy
	 */
	public function test_pods_is_truthy_with_integer() {
		// Only integer 1 is truthy
		$this->assertTrue( pods_is_truthy( 1 ) );

		// Other integers are not truthy
		$this->assertFalse( pods_is_truthy( 0 ) );
		$this->assertFalse( pods_is_truthy( 2 ) );
		$this->assertFalse( pods_is_truthy( - 1 ) );
		$this->assertFalse( pods_is_truthy( 100 ) );
	}

	/**
	 * @covers ::pods_is_truthy
	 */
	public function test_pods_is_truthy_with_float() {
		// Only float 1.0 is truthy
		$this->assertTrue( pods_is_truthy( 1.0 ) );

		// Other floats are not truthy
		$this->assertFalse( pods_is_truthy( 0.0 ) );
		$this->assertFalse( pods_is_truthy( 1.5 ) );
		$this->assertFalse( pods_is_truthy( 2.0 ) );
		$this->assertFalse( pods_is_truthy( - 1.0 ) );
	}

	/**
	 * @covers ::pods_is_truthy
	 */
	public function test_pods_is_truthy_with_truthy_strings() {
		// Test all supported truthy strings
		$this->assertTrue( pods_is_truthy( '1' ) );
		$this->assertTrue( pods_is_truthy( 'true' ) );
		$this->assertTrue( pods_is_truthy( 'on' ) );
		$this->assertTrue( pods_is_truthy( 'yes' ) );
		$this->assertTrue( pods_is_truthy( 'y' ) );
		$this->assertTrue( pods_is_truthy( 'enabled' ) );
	}

	/**
	 * @covers ::pods_is_truthy
	 */
	public function test_pods_is_truthy_with_case_insensitive_strings() {
		// Test uppercase
		$this->assertTrue( pods_is_truthy( 'TRUE' ) );
		$this->assertTrue( pods_is_truthy( 'ON' ) );
		$this->assertTrue( pods_is_truthy( 'YES' ) );
		$this->assertTrue( pods_is_truthy( 'Y' ) );
		$this->assertTrue( pods_is_truthy( 'ENABLED' ) );

		// Test mixed case
		$this->assertTrue( pods_is_truthy( 'True' ) );
		$this->assertTrue( pods_is_truthy( 'On' ) );
		$this->assertTrue( pods_is_truthy( 'Yes' ) );
		$this->assertTrue( pods_is_truthy( 'Enabled' ) );
	}

	/**
	 * @covers ::pods_is_truthy
	 */
	public function test_pods_is_truthy_with_whitespace() {
		// Test strings with leading/trailing whitespace
		$this->assertFalse( pods_is_truthy( ' 1 ' ) );
		$this->assertFalse( pods_is_truthy( '  true  ' ) );
		$this->assertFalse( pods_is_truthy( "\ton\t" ) );
		$this->assertFalse( pods_is_truthy( "\nyes\n" ) );
	}

	/**
	 * @covers ::pods_is_truthy
	 */
	public function test_pods_is_truthy_with_falsy_strings() {
		// Test strings that are not truthy
		$this->assertFalse( pods_is_truthy( '0' ) );
		$this->assertFalse( pods_is_truthy( 'false' ) );
		$this->assertFalse( pods_is_truthy( 'off' ) );
		$this->assertFalse( pods_is_truthy( 'no' ) );
		$this->assertFalse( pods_is_truthy( 'n' ) );
		$this->assertFalse( pods_is_truthy( '' ) );
		$this->assertFalse( pods_is_truthy( 'disabled' ) );
		$this->assertFalse( pods_is_truthy( 'random' ) );
	}

	/**
	 * @covers ::pods_is_truthy
	 */
	public function test_pods_is_truthy_with_unsupported_types() {
		// Arrays are not supported
		$this->assertFalse( pods_is_truthy( [] ) );
		$this->assertFalse( pods_is_truthy( [ 1 ] ) );

		// Objects are not supported
		$obj = new stdClass();
		$this->assertFalse( pods_is_truthy( $obj ) );
	}

	/**
	 * @covers ::pods_is_falsey
	 */
	public function test_pods_is_falsey_with_null() {
		$this->assertTrue( pods_is_falsey( null ) );
	}

	/**
	 * @covers ::pods_is_falsey
	 */
	public function test_pods_is_falsey_with_boolean() {
		$this->assertTrue( pods_is_falsey( false ) );
		$this->assertFalse( pods_is_falsey( true ) );
	}

	/**
	 * @covers ::pods_is_falsey
	 */
	public function test_pods_is_falsey_with_integer() {
		// Only integer 0 is falsey
		$this->assertTrue( pods_is_falsey( 0 ) );

		// Other integers are not falsey
		$this->assertFalse( pods_is_falsey( 1 ) );
		$this->assertFalse( pods_is_falsey( 2 ) );
		$this->assertFalse( pods_is_falsey( - 1 ) );
		$this->assertFalse( pods_is_falsey( 100 ) );
	}

	/**
	 * @covers ::pods_is_falsey
	 */
	public function test_pods_is_falsey_with_float() {
		// Only float 0.0 is falsey
		$this->assertTrue( pods_is_falsey( 0.0 ) );

		// Other floats are not falsey
		$this->assertFalse( pods_is_falsey( 1.0 ) );
		$this->assertFalse( pods_is_falsey( 1.5 ) );
		$this->assertFalse( pods_is_falsey( 2.0 ) );
		$this->assertFalse( pods_is_falsey( - 1.0 ) );
	}

	/**
	 * @covers ::pods_is_falsey
	 */
	public function test_pods_is_falsey_with_falsy_strings() {
		// Test all supported falsy strings
		$this->assertTrue( pods_is_falsey( '0' ) );
		$this->assertTrue( pods_is_falsey( 'false' ) );
		$this->assertTrue( pods_is_falsey( 'off' ) );
		$this->assertTrue( pods_is_falsey( 'no' ) );
		$this->assertTrue( pods_is_falsey( 'n' ) );
	}

	/**
	 * @covers ::pods_is_falsey
	 */
	public function test_pods_is_falsey_with_case_insensitive_strings() {
		// Test uppercase
		$this->assertTrue( pods_is_falsey( 'FALSE' ) );
		$this->assertTrue( pods_is_falsey( 'OFF' ) );
		$this->assertTrue( pods_is_falsey( 'NO' ) );
		$this->assertTrue( pods_is_falsey( 'N' ) );

		// Test mixed case
		$this->assertTrue( pods_is_falsey( 'False' ) );
		$this->assertTrue( pods_is_falsey( 'Off' ) );
		$this->assertTrue( pods_is_falsey( 'No' ) );
	}

	/**
	 * @covers ::pods_is_falsey
	 */
	public function test_pods_is_falsey_with_whitespace() {
		// Test strings with leading/trailing whitespace
		$this->assertFalse( pods_is_falsey( ' 0 ' ) );
		$this->assertFalse( pods_is_falsey( '  false  ' ) );
		$this->assertFalse( pods_is_falsey( "\toff\t" ) );
		$this->assertFalse( pods_is_falsey( "\nno\n" ) );
	}

	/**
	 * @covers ::pods_is_falsey
	 */
	public function test_pods_is_falsey_with_truthy_strings() {
		// Test strings that are not falsey
		$this->assertFalse( pods_is_falsey( '1' ) );
		$this->assertFalse( pods_is_falsey( 'true' ) );
		$this->assertFalse( pods_is_falsey( 'on' ) );
		$this->assertFalse( pods_is_falsey( 'yes' ) );
		$this->assertFalse( pods_is_falsey( 'y' ) );
		$this->assertFalse( pods_is_falsey( 'enabled' ) );
		$this->assertFalse( pods_is_falsey( 'random' ) );
	}

	/**
	 * @covers ::pods_is_falsey
	 */
	public function test_pods_is_falsey_with_empty_string() {
		// Empty string is NOT considered falsey (cannot be validated)
		$this->assertFalse( pods_is_falsey( '' ) );
	}

	/**
	 * @covers ::pods_is_falsey
	 */
	public function test_pods_is_falsey_with_unsupported_types() {
		// Arrays are not supported (cannot be validated as falsey)
		$this->assertFalse( pods_is_falsey( [] ) );
		$this->assertFalse( pods_is_falsey( [ 0 ] ) );

		// Objects are not supported (cannot be validated as falsey)
		$obj = new stdClass();
		$this->assertFalse( pods_is_falsey( $obj ) );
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
		$old_get = isset( $_GET ) ? $_GET : [];

		$_GET = [
			'search' => '[audio src=x]',
			'x'      => '//[pods name=x]',
			'keep'   => 'ok',
		];

		// With no base URL, carried $_GET values must be encoded.
		$url = pods_query_arg( [ 'pg' => '2' ] );

		$this->assertStringContainsString( 'pg=2', $url );
		$this->assertStringContainsString( 'keep=ok', $url );
		$this->assertStringContainsString( rawurlencode( '[audio src=x]' ), $url );
		$this->assertStringContainsString( rawurlencode( '//[pods name=x]' ), $url );
		$this->assertStringNotContainsString( '[audio src=x]', $url );
		$this->assertStringNotContainsString( '[pods name=x]', $url );

		$escaped = esc_url( $url );

		$this->assertStringNotContainsString( '[audio src=x]', $escaped );
		$this->assertStringNotContainsString( '[pods name=x]', $escaped );

		// Explicit values on a base URL are encoded too.
		$explicit = pods_query_arg(
			[
				'search' => '[audio src=x]',
				'x'      => '//[pods name=x]',
			],
			null,
			null,
			'/page/'
		);

		$this->assertStringContainsString( rawurlencode( '[audio src=x]' ), $explicit );
		$this->assertStringContainsString( rawurlencode( '//[pods name=x]' ), $explicit );
		$this->assertStringNotContainsString( '[audio src=x]', $explicit );

		$_GET = $old_get;
	}

	public function test_pods_query_arg_encode_values_leaves_removal_markers() {
		$encoded = pods_query_arg_encode_values( [
			'keep'   => '[audio]',
			'nested' => [
				'a' => '//[pods]',
			],
			'remove' => false,
		] );

		$this->assertSame( rawurlencode( '[audio]' ), $encoded['keep'] );
		$this->assertSame( rawurlencode( '//[pods]' ), $encoded['nested']['a'] );
		$this->assertFalse( $encoded['remove'] );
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
		$this->assertObjectHasProperty( 'ID', $result[0] );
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
		$this->assertObjectHasProperty( 'ID', $result[0] );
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

		$result = pods_query_prepare( $sql, [
			1234,
			'Not this title',
		], 'Database Error', 'I have results but I should not' );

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

		$result = pods_query_prepare( $sql, [
			1234,
			'Not this title',
		], 'Database Error', null, 'I have no results but I should' );

		$this->assertFalse( $result );
	}

	public function test_pods_var_update() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_cast() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	public function test_pods_create_slug() {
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
		$this->assertEquals( 'Test_field__name', pods_clean_name( ' Test_field!__name', false ) );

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
	 * @covers ::pods_evaluate_tags_sql
	 * @dataProvider provider_pods_evaluate_tags_sql_with_numeric
	 *
	 * @param string $statement The statement to evaluate.
	 * @param string $expected  The expected evaluated statement.
	 * @param array  $get_vars  The $_GET variables to set.
	 */
	public function test_pods_evaluate_tag_sql_with_numeric( $statement, $expected, array $get_vars ) {
		foreach ( $get_vars as $key => $value ) {
			$_GET[ $key ] = $value;
		}

		$this->assertSame( $expected, pods_evaluate_tags_sql( $statement ) );
	}

	public function provider_pods_evaluate_tags_sql_with_numeric() {
		return [
			// Unquoted, numeric string value stays a bare number.
			'unquoted numeric string'                  => [
				'value = {@get.test_sql_tag}',
				'value = 5797',
				[ 'test_sql_tag' => '5797' ],
			],
			// Unquoted, integer value stays a bare number.
			'unquoted integer'                         => [
				'value = {@get.test_sql_tag}',
				'value = 5797',
				[ 'test_sql_tag' => 5797 ],
			],
			// Unquoted, negative integer.
			'unquoted negative integer'                => [
				'value = {@get.test_sql_tag}',
				'value = -12',
				[ 'test_sql_tag' => '-12' ],
			],
			// Unquoted, zero is a valid number and not treated as empty.
			'unquoted zero'                            => [
				'value = {@get.test_sql_tag}',
				'value = 0',
				[ 'test_sql_tag' => '0' ],
			],
			// Unquoted, leading zeros must be preserved so they are quoted as a string.
			'unquoted leading zeros'                   => [
				'value = {@get.test_sql_tag}',
				'value = \'007\'',
				[ 'test_sql_tag' => '007' ],
			],
			// Unquoted, empty value becomes an empty string.
			'unquoted empty'                           => [
				'value = {@get.test_sql_tag}',
				'value = \'\'',
				[],
			],
			// Single quoted, numeric value gets only one set of quotes.
			'single quoted numeric string'             => [
				'value = \'{@get.test_sql_tag}\'',
				'value = \'5797\'',
				[ 'test_sql_tag' => '5797' ],
			],
			// Single quoted, integer value gets only one set of quotes.
			'single quoted integer'                    => [
				'value = \'{@get.test_sql_tag}\'',
				'value = \'5797\'',
				[ 'test_sql_tag' => 5797 ],
			],
			// Single quoted, empty value becomes an empty string without extra quotes.
			'single quoted empty'                      => [
				'value = \'{@get.test_sql_tag}\'',
				'value = \'\'',
				[],
			],
			// Double quoted, numeric value is converted to a single quoted string, no double quotes.
			'double quoted numeric string'             => [
				'value = "{@get.test_sql_tag}"',
				'value = \'5797\'',
				[ 'test_sql_tag' => '5797' ],
			],
			// Double quoted, empty value becomes an empty string.
			'double quoted empty'                      => [
				'value = "{@get.test_sql_tag}"',
				'value = \'\'',
				[],
			],
			// IN list with unquoted numeric tags.
			'IN list unquoted'                         => [
				'value IN ( {@get.test_sql_tag}, {@get.test_sql_tag_two} )',
				'value IN ( 1, 2 )',
				[ 'test_sql_tag' => '1', 'test_sql_tag_two' => 2 ],
			],
			// Multiple different tags, one empty.
			'multiple tags with one empty'             => [
				'a = {@get.test_sql_tag} AND b = {@get.test_sql_tag_two}',
				'a = 1 AND b = \'\'',
				[ 'test_sql_tag' => '1' ],
			],
			// Multiple different tags with mixed quoting.
			'multiple tags mixed quoting'              => [
				'a = {@get.test_sql_tag} AND b = \'{@get.test_sql_tag_two}\' AND c = "{@get.test_sql_tag}"',
				'a = 1 AND b = \'2\' AND c = \'1\'',
				[ 'test_sql_tag' => '1', 'test_sql_tag_two' => '2' ],
			],
			// Same tag used multiple times.
			'same tag repeated'                        => [
				'a = {@get.test_sql_tag} OR b = {@get.test_sql_tag} OR c = \'{@get.test_sql_tag}\'',
				'a = 5797 OR b = 5797 OR c = \'5797\'',
				[ 'test_sql_tag' => '5797' ],
			],
			// Same tag used multiple times and empty.
			'same tag repeated empty'                  => [
				'a = {@get.test_sql_tag} OR b = \'{@get.test_sql_tag}\' OR c = "{@get.test_sql_tag}"',
				'a = \'\' OR b = \'\' OR c = \'\'',
				[],
			],
			// LIKE with trailing wildcard.
			'LIKE trailing wildcard'                   => [
				'value LIKE \'{@get.test_sql_tag}%\'',
				'value LIKE \'5797%\'',
				[ 'test_sql_tag' => '5797' ],
			],
			// LIKE with trailing wildcard and empty value.
			'LIKE trailing wildcard empty'             => [
				'value LIKE \'{@get.test_sql_tag}%\'',
				'value LIKE \'%\'',
				[],
			],
			// LIKE with wildcards on both sides.
			'LIKE both wildcards'                      => [
				'value LIKE \'%{@get.test_sql_tag}%\'',
				'value LIKE \'%5797%\'',
				[ 'test_sql_tag' => 5797 ],
			],
			// Literal percent sign in the statement without any tags is untouched.
			'literal percent without tags'             => [
				'value LIKE \'%abc%\'',
				'value LIKE \'%abc%\'',
				[],
			],
			// Statement without any tags is returned as is.
			'no tags'                                  => [
				'value = 5',
				'value = 5',
				[],
			],
		];
	}

	/**
	 * @covers ::pods_evaluate_tags_sql
	 * @dataProvider provider_pods_evaluate_tags_sql_with_strings
	 *
	 * @param string $statement The statement to evaluate.
	 * @param string $expected  The expected evaluated statement.
	 * @param array  $get_vars  The $_GET variables to set.
	 */
	public function test_pods_evaluate_tag_sql_with_strings( $statement, $expected, array $get_vars ) {
		foreach ( $get_vars as $key => $value ) {
			$_GET[ $key ] = $value;
		}

		$this->assertSame( $expected, pods_evaluate_tags_sql( $statement ) );
	}

	public function provider_pods_evaluate_tags_sql_with_strings() {
		return [
			// Unquoted string gets quoted.
			'unquoted string'                          => [
				'value = {@get.test_sql_tag}',
				'value = \'somevalue\'',
				[ 'test_sql_tag' => 'somevalue' ],
			],
			// Unquoted alphanumeric string starting with digits is still a string.
			'unquoted alphanumeric'                    => [
				'value = {@get.test_sql_tag}',
				'value = \'5797a\'',
				[ 'test_sql_tag' => '5797a' ],
			],
			// Single quoted string does not get double quoted.
			'single quoted string'                     => [
				'value = \'{@get.test_sql_tag}\'',
				'value = \'somevalue\'',
				[ 'test_sql_tag' => 'somevalue' ],
			],
			// Double quoted string is normalized to one set of single quotes.
			'double quoted string'                     => [
				'value = "{@get.test_sql_tag}"',
				'value = \'somevalue\'',
				[ 'test_sql_tag' => 'somevalue' ],
			],
			// Empty value in every quoting style.
			'unquoted empty string'                    => [
				'value = {@get.test_sql_tag}',
				'value = \'\'',
				[ 'test_sql_tag' => '' ],
			],
			'single quoted empty string'               => [
				'value = \'{@get.test_sql_tag}\'',
				'value = \'\'',
				[ 'test_sql_tag' => '' ],
			],
			'double quoted empty string'               => [
				'value = "{@get.test_sql_tag}"',
				'value = \'\'',
				[ 'test_sql_tag' => '' ],
			],
			// Value containing a single quote is escaped, not able to break out of the string.
			'value with single quote'                  => [
				'value = \'{@get.test_sql_tag}\'',
				'value = \'it\\\'s\'',
				[ 'test_sql_tag' => 'it\'s' ],
			],
			// Value containing a double quote is escaped by wpdb inside the single quoted string.
			'value with double quote'                  => [
				'value = "{@get.test_sql_tag}"',
				'value = \'say \\"hi\\"\'',
				[ 'test_sql_tag' => 'say "hi"' ],
			],
			// SQL injection attempt stays inside the string.
			'injection attempt unquoted'               => [
				'value = {@get.test_sql_tag}',
				'value = \'\\\' OR 1=1 -- \'',
				[ 'test_sql_tag' => '\' OR 1=1 -- ' ],
			],
			// Time-based injection attempt stays inside the string.
			'injection attempt sleep payload'          => [
				't.id = {@get.test_sql_tag}',
				't.id = \'0 OR IF((SELECT 1),SLEEP(1),0)\'',
				[ 'test_sql_tag' => '0 OR IF((SELECT 1),SLEEP(1),0)' ],
			],
			// Value containing a percent sign is kept literal.
			'value with percent'                       => [
				'value = {@get.test_sql_tag}',
				'value = \'100%\'',
				[ 'test_sql_tag' => '100%' ],
			],
			// Value containing a placeholder-like string is kept literal.
			'value with placeholder-like text'         => [
				'value = {@get.test_sql_tag}',
				'value = \'%s %d\'',
				[ 'test_sql_tag' => '%s %d' ],
			],
			// Value with spaces.
			'value with spaces'                        => [
				'value = \'{@get.test_sql_tag}\'',
				'value = \'some value here\'',
				[ 'test_sql_tag' => 'some value here' ],
			],
			// Multiple different tags with mixed quoting.
			'multiple tags mixed quoting'              => [
				'a = {@get.test_sql_tag} AND b = \'{@get.test_sql_tag_two}\' AND c = "{@get.test_sql_tag_two}"',
				'a = \'one\' AND b = \'two\' AND c = \'two\'',
				[ 'test_sql_tag' => 'one', 'test_sql_tag_two' => 'two' ],
			],
			// Multiple tags, one empty and one not.
			'multiple tags one empty'                  => [
				'a = \'{@get.test_sql_tag}\' AND b = \'{@get.test_sql_tag_two}\'',
				'a = \'one\' AND b = \'\'',
				[ 'test_sql_tag' => 'one' ],
			],
			// Multiple tags all empty.
			'multiple tags all empty'                  => [
				'a = {@get.test_sql_tag} AND b = \'{@get.test_sql_tag_two}\'',
				'a = \'\' AND b = \'\'',
				[],
			],
			// Same tag used multiple times with all quoting styles.
			'same tag repeated'                        => [
				'a = {@get.test_sql_tag} OR b = \'{@get.test_sql_tag}\' OR c = "{@get.test_sql_tag}"',
				'a = \'one\' OR b = \'one\' OR c = \'one\'',
				[ 'test_sql_tag' => 'one' ],
			],
			// Tags in different order than the order of first use.
			'tags out of order'                        => [
				'a = {@get.test_sql_tag_two} AND b = {@get.test_sql_tag} AND c = {@get.test_sql_tag_two}',
				'a = \'two\' AND b = \'one\' AND c = \'two\'',
				[ 'test_sql_tag' => 'one', 'test_sql_tag_two' => 'two' ],
			],
			// IN list with quoted string tags.
			'IN list quoted'                           => [
				'value IN ( \'{@get.test_sql_tag}\', \'{@get.test_sql_tag_two}\' )',
				'value IN ( \'one\', \'two\' )',
				[ 'test_sql_tag' => 'one', 'test_sql_tag_two' => 'two' ],
			],
			// LIKE with trailing wildcard.
			'LIKE trailing wildcard'                   => [
				'value LIKE \'{@get.test_sql_tag}%\'',
				'value LIKE \'somevalue%\'',
				[ 'test_sql_tag' => 'somevalue' ],
			],
			// LIKE with leading wildcard.
			'LIKE leading wildcard'                    => [
				'value LIKE \'%{@get.test_sql_tag}\'',
				'value LIKE \'%somevalue\'',
				[ 'test_sql_tag' => 'somevalue' ],
			],
			// LIKE with both wildcards, double quoted.
			'LIKE both wildcards double quoted'        => [
				'value LIKE "%{@get.test_sql_tag}%"',
				'value LIKE \'%somevalue%\'',
				[ 'test_sql_tag' => 'somevalue' ],
			],
			// LIKE with empty value.
			'LIKE both wildcards empty'                => [
				'value LIKE \'%{@get.test_sql_tag}%\'',
				'value LIKE \'%%\'',
				[],
			],
			// LIKE with the same tag used twice.
			'LIKE same tag repeated'                   => [
				'a LIKE \'{@get.test_sql_tag}%\' OR b LIKE \'%{@get.test_sql_tag}%\'',
				'a LIKE \'one%\' OR b LIKE \'%one%\'',
				[ 'test_sql_tag' => 'one' ],
			],
			// Multiple tags inside a single quoted string.
			'multiple tags in one string'              => [
				'value = \'{@get.test_sql_tag}-{@get.test_sql_tag_two}\'',
				'value = \'one-two\'',
				[ 'test_sql_tag' => 'one', 'test_sql_tag_two' => 'two' ],
			],
			// Escaped quote in a literal that has no tags is left alone.
			'literal with escaped quote and tag after' => [
				'a = \'it\'\'s\' AND b = {@get.test_sql_tag}',
				'a = \'it\'\'s\' AND b = \'one\'',
				[ 'test_sql_tag' => 'one' ],
			],
			// Multiline statement.
			'multiline statement'                      => [
				"a = {@get.test_sql_tag}\nAND b = '{@get.test_sql_tag_two}'",
				"a = 'one'\nAND b = 'two'",
				[ 'test_sql_tag' => 'one', 'test_sql_tag_two' => 'two' ],
			],
		];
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

	/**
	 * pods_serial_comma runs pods_kses_post on scalar and joined array output.
	 */
	public function test_pods_serial_comma_applies_kses_post_to_html_values() {
		$scalar = pods_serial_comma( '<script>alert(1)</script><strong>Safe</strong>' );

		$this->assertSame( '<strong>Safe</strong>', $scalar );
		$this->assertStringNotContainsString( '<script>', $scalar );
		$this->assertStringNotContainsString( 'alert(1)', $scalar );

		$array = pods_serial_comma( [
			'<strong>Safe</strong><script>alert(1)</script>',
			'item2',
		] );

		$this->assertSame( '<strong>Safe</strong> and item2', $array );
		$this->assertStringNotContainsString( '<script>', $array );
		$this->assertStringNotContainsString( 'alert(1)', $array );
	}

	/**
	 * Custom " & " and-separator is restored after wp_kses_post encodes ampersands.
	 */
	public function test_pods_serial_comma_restores_and_ampersand_html_entity() {
		$output = pods_serial_comma( [ 'alpha', 'beta' ], [
			'and'    => ' & ',
			'serial' => false,
		] );

		$this->assertSame( 'alpha & beta', $output );
		$this->assertStringNotContainsString( '&amp;', $output );
	}

	/**
	 * Simple relationship display values are passed through pods_strip_all_tags.
	 */
	public function test_pods_serial_comma_strips_tags_for_simple_relationship_values() {
		$field = [
			'name'             => 'color',
			'type'             => 'pick',
			'pick_object'      => 'custom-simple',
			'pick_custom'      => "green|<b>Green</b>\nred|<script>alert(1)</script>Red",
			'pick_format_type' => 'multi',
		];

		$args = [
			'field'  => 'color',
			'fields' => [
				'color' => $field,
			],
		];

		$mapped = pods_serial_comma( [ 'green', 'red' ], $args );

		$this->assertSame( 'Green and Red', $mapped );
		$this->assertStringNotContainsString( '<b>', $mapped );
		$this->assertStringNotContainsString( '<script>', $mapped );
		$this->assertStringNotContainsString( 'alert(1)', $mapped );

		$raw_labels = pods_serial_comma( [
			'<b>One</b>',
			'<script>x</script>Two',
		], $args );

		$this->assertSame( 'One and Two', $raw_labels );
		$this->assertStringNotContainsString( '<b>', $raw_labels );
		$this->assertStringNotContainsString( '<script>', $raw_labels );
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

	public function pods_replace_gt_et_placeholders() {
		$cases = [
			'This is a test string with &gt;, &ge;, &lt;, and &le; placeholders.',
			'This is a test string with __GREATER_THAN__, __GREATER_THAN_OR_EQUAL__, __LESS_THAN__, and __LESS_THAN_OR_EQUAL__ placeholders.',
		];

		$expected = 'This is a test string with >, >=, <, and <= placeholders.';

		foreach ( $cases as $case ) {
			$this->assertEquals( $expected, pods_replace_gt_et_placeholders( $case ) );
		}
	}

	public function pods_replace_gt_et_placeholders_not_equal() {
		$this->assertEquals(
			'This is a test string with != placeholder.',
			pods_replace_gt_et_placeholders( 'This is a test string with &ne; placeholder.' )
		);
	}

	// Exercises pods_validate_safe_path(): real paths inside allowed roots are accepted while out-of-root / non-existent paths are rejected.

	/**
	 * @covers ::pods_validate_safe_path
	 */
	public function test_pods_validate_safe_path_allows_existing_file_within_pods_dir() {
		$file = PODS_DIR . 'init.php';

		$this->assertFileExists( $file, 'Expected a known file to exist inside PODS_DIR.' );

		$result = pods_validate_safe_path( $file, 'pods' );

		$this->assertNotFalse( $result, 'A real file inside PODS_DIR should be allowed.' );
		$this->assertSame( realpath( $file ), $result );
	}

	/**
	 * @covers ::pods_validate_safe_path
	 */
	public function test_pods_validate_safe_path_rejects_path_outside_allowed_root() {
		// A real file that exists but is not inside PODS_DIR.
		$outside = ABSPATH . 'wp-load.php';

		if ( ! file_exists( $outside ) ) {
			$this->markTestSkipped( 'wp-load.php not found for out-of-root check.' );
		}

		$this->assertFalse(
			pods_validate_safe_path( $outside, 'pods' ),
			'A file outside the allowed root must be rejected.'
		);
	}

	/**
	 * @covers ::pods_validate_safe_path
	 */
	public function test_pods_validate_safe_path_strips_traversal_and_rejects_escape() {
		// Segments are stripped so the path stays within PODS_DIR; it does not resolve to a real file and is rejected.
		$this->assertFalse(
			pods_validate_safe_path( PODS_DIR . '../../../../etc/passwd', 'pods' )
		);
	}

	/**
	 * @covers ::pods_validate_safe_path
	 */
	public function test_pods_validate_safe_path_rejects_nonexistent_file() {
		$this->assertFalse(
			pods_validate_safe_path( PODS_DIR . 'this-file-does-not-exist-xyz.php', 'pods' )
		);
	}

	/**
	 * @covers ::pods_validate_safe_path
	 */
	public function test_pods_validate_safe_path_rejects_when_no_paths_to_check() {
		$this->assertFalse(
			pods_validate_safe_path( PODS_DIR . 'init.php', [] )
		);
	}

	/**
	 * @covers ::pods_validate_safe_path
	 */
	public function test_pods_validate_safe_path_allows_via_all() {
		$file = PODS_DIR . 'init.php';

		$this->assertNotFalse(
			pods_validate_safe_path( $file, 'all' ),
			'The "all" keyword should include the pods root.'
		);
	}

}
