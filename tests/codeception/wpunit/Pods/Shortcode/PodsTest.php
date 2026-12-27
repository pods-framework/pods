<?php

namespace Pods_Unit_Tests\Pods\Shortcode;

use Pods_Unit_Tests\Pods_UnitTestCase;
use Pods;

/**
 * Class PodsTest
 *
 * @group pods-shortcode
 * @group pods-shortcode-pods
 */
class PodsTest extends Pods_UnitTestCase {

	/**
	 * @var string
	 */
	protected $pod_name = 'test_pods';

	/**
	 * @var int
	 */
	protected $pod_id = 0;

	/**
	 * @var Pods
	 */
	protected $pod;

	/**
	 * @var string
	 */
	protected $non_public_pod_name = 'test_pods_non_public';

	/**
	 * @var int
	 */
	protected $non_public_pod_id = 0;

	/**
	 * @var Pods
	 */
	protected $non_public_pod;

	/**
	 * @var string
	 */
	protected $public_cpt_pod_name = 'test_pods_public_cpt';

	/**
	 * @var int
	 */
	protected $public_cpt_pod_id = 0;

	/**
	 * @var Pods
	 */
	protected $public_cpt_pod;

	/**
	 *
	 */
	public function setUp(): void {
		parent::setUp();

		$api = pods_api();

		$this->pod_id = $api->save_pod( array(
			'type'   => 'pod',
			'name'   => $this->pod_name,
			'public' => 1,
		) );

		$params = array(
			'pod_id' => $this->pod_id,
			'name'   => 'number1',
			'type'   => 'number',
		);

		$api->save_field( $params );

		$this->pod = pods( $this->pod_name );

		$this->non_public_pod_id = $api->save_pod( array(
			'type'    => 'post_type',
			'storage' => 'meta',
			'name'    => $this->non_public_pod_name,
			'public'  => 0,
		) );

		$params = array(
			'pod_id' => $this->non_public_pod_id,
			'name'   => 'number2',
			'type'   => 'number',
		);

		$api->save_field( $params );

		$this->non_public_pod = pods( $this->non_public_pod_name );

		$this->public_cpt_pod_id = $api->save_pod( array(
			'type'    => 'post_type',
			'storage' => 'meta',
			'name'    => $this->public_cpt_pod_name,
			'public'  => 1,
		) );

		$api->save_field( array(
			'pod_id' => $this->public_cpt_pod_id,
			'name'   => 'secret_number',
			'type'   => 'number',
		) );

		$this->public_cpt_pod = pods( $this->public_cpt_pod_name );
	}

	/**
	 *
	 */
	public function tearDown(): void {
		$this->pod_id            = null;
		$this->pod               = null;
		$this->non_public_pod_id = null;
		$this->non_public_pod    = null;
		$this->public_cpt_pod_id = null;
		$this->public_cpt_pod    = null;

		unset( $_COOKIE[ 'wp-postpass_' . COOKIEHASH ] );

		pods_update_setting( 'session_auto_start', null );
		pods_update_setting( 'show_access_restricted_messages', null );
		pods_update_setting( 'show_access_admin_notices', null );
		pods_update_setting( 'dynamic_features_allow_sql_clauses', null );
		remove_all_filters( 'pods_session_id' );

		parent::tearDown();
	}

	/**
	 *
	 */
	public function test_shortcode_pods() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$pod_name = $this->pod_name;

		// add an item
		$this->pod->add( array(
			'name'    => 'Tatooine',
			'number1' => 5,
		) );

		// test shortcode
		$this->assertEquals( '5', do_shortcode( '[pods name="' . $pod_name . '" where="t.number1=5" orderby="t.id"]{@number1}[/pods]' ) );

		// add another item
		$this->pod->add( array(
			'name'    => 'Alderaan',
			'number1' => 7,
		) );

		// test shortcode
		$this->assertEquals( '5', do_shortcode( '[pods name="' . $pod_name . '" where="t.number1=5" orderby="t.id"]{@number1}[/pods]' ) );

		// add third item
		$this->pod->add( array(
			'name'    => 'Hoth',
			'number1' => 5,
		) );

		// test shortcode
		$this->assertEquals( '55', do_shortcode( '[pods name="' . $pod_name . '" where="t.number1=5" orderby="t.id"]{@number1}[/pods]' ) );

		// Test the pagination parameter
		/** @see http://php.net/manual/en/filter.filters.validate.php FILTER_VALIDATE_BOOLEAN */
		$this->assertStringContainsString( '<a', do_shortcode( '[pods name="' . $pod_name . '" pagination="1" limit="2"]~[/pods]' ) );
		$this->assertStringContainsString( '<a', do_shortcode( '[pods name="' . $pod_name . '" pagination="true" limit="2"]~[/pods]' ) );
		$this->assertStringContainsString( '<a', do_shortcode( '[pods name="' . $pod_name . '" pagination="on" limit="2"]~[/pods]' ) );
		$this->assertStringContainsString( '<a', do_shortcode( '[pods name="' . $pod_name . '" pagination="yes" limit="2"]~[/pods]' ) );
		$this->assertStringContainsString( '<a', do_shortcode( '[pods name="' . $pod_name . '" pagination="1" limit="2"]~[/pods]' ) );
		$this->assertStringContainsString( '<a', do_shortcode( '[pods name="' . $pod_name . '" pagination="true" limit="2"]~[/pods]' ) );

		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="0" limit="2"]~[/pods]' ) );
		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="false" limit="2"]~[/pods]' ) );
		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="off" limit="2"]~[/pods]' ) );
		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="no" limit="2"]~[/pods]' ) );
		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="0" limit="2"]~[/pods]' ) );
		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="false" limit="2"]~[/pods]' ) );
		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="-1" limit="2"]~[/pods]' ) );
		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="xyzzy" limit="2"]~[/pods]' ) );

		// Not enough records to trigger pagination even if on
		$this->assertStringNotContainsString( '<a', do_shortcode( '[pods name="' . $pod_name . '" pagination="1" limit="100"]~[/pods]' ) );

		/** @link https://github.com/pods-framework/pods/pull/2807 */
		$this->assertEquals( '57', do_shortcode( '[pods name="' . $pod_name . '" page="1" limit="2" orderby="t.id"]{@number1}[/pods]' ) );
		$this->assertEquals( '5', do_shortcode( '[pods name="' . $pod_name . '" page="2" limit="2" orderby="t.id"]{@number1}[/pods]' ) );
	}

	/**
	 * PR 2339
	 *
	 * @link  https://github.com/pods-framework/pods/pull/2339
	 * @since 2.8.0
	 */
	public function test_shortcode_pods_field_in_shortcode() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$pod_name = $this->pod_name;

		// add an item
		$this->pod->add( array(
			'name'    => 'Dagobah',
			'number1' => 5,
		) );

		// test shortcode
		$this->assertEquals( '5', do_shortcode( '[pods name="' . $pod_name . '" where="t.number1=5" field="number1"]' ) );
	}

	/**
	 * Block templates preserve literal magic tags.
	 */
	public function test_shortcode_item_list_block_template_does_not_auto_evaluate_magic_tags() {
		$admin = get_userdata( 1 );

		wp_set_current_user( 1 );
		pods_set_render_is_in_block( true );

		$output = pods_shortcode( [
			'name'            => $this->pod_name,
			'template_custom' => '{@user.user_email}',
		] );

		pods_set_render_is_in_block( false );

		$this->assertStringNotContainsString( $admin->user_email, $output );
	}

	/**
	 * Block SQL clauses evaluate magic tags as prepared placeholder values.
	 */
	public function test_shortcode_item_list_block_where_prepares_magic_tag_values() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$api = pods_api();

		$api->save_field( [
			'pod_id' => $this->pod_id,
			'name'   => 'book_author_name',
			'type'   => 'text',
		] );

		$user_id = $this->factory()->user->create( [
			'role'         => 'subscriber',
			'display_name' => "O'Brien\\\" OR 1=1",
		] );

		$display_name = get_userdata( $user_id )->display_name;

		$this->pod->add( [
			'name'        => 'The Hobbit',
			'book_author_name' => $display_name,
		] );

		$this->pod->add( [
			'name'        => 'Dune',
			'book_author_name' => 'Other Author',
		] );

		wp_set_current_user( $user_id );
		pods_set_render_is_in_block( true );

		$output = pods_shortcode( [
			'name'            => $this->pod_name,
			'where'           => 't.book_author_name = "{@user.display_name}"',
			'template_custom' => 'Book: {@name};',
		] );

		pods_set_render_is_in_block( false );

		$this->assertStringContainsString( 'Book: The Hobbit', $output );
		$this->assertStringNotContainsString( 'Book: Dune', $output );
	}

	/**
	 * SQL clause magic tag evaluation applies to block-rendered shortcodes.
	 */
	public function test_shortcode_outside_block_does_not_evaluate_magic_tags_in_sql_clauses() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$api = pods_api();

		$api->save_field( [
			'pod_id' => $this->pod_id,
			'name'   => 'book_author_email',
			'type'   => 'text',
		] );

		$admin = get_userdata( 1 );

		$this->pod->add( [
			'name'         => 'The Hobbit',
			'book_author_email' => $admin->user_email,
		] );

		wp_set_current_user( 1 );
		pods_set_render_is_in_block( false );

		$output = pods_shortcode( [
			'name'            => $this->pod_name,
			'where'           => 't.book_author_email = "{@user.user_email}"',
			'template_custom' => 'Book: {@name}',
		] );

		$this->assertStringNotContainsString( 'Book: The Hobbit', $output );
	}

	/**
	 * Block SQL clauses resolve current-user magic tags for matching books.
	 */
	public function test_shortcode_item_list_block_where_evaluates_user_email_magic_tag() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$api = pods_api();

		$api->save_field( [
			'pod_id' => $this->pod_id,
			'name'   => 'book_author_email',
			'type'   => 'text',
		] );

		$admin = get_userdata( 1 );

		$this->pod->add( [
			'name'         => 'The Lord of the Rings',
			'book_author_email' => $admin->user_email,
		] );

		wp_set_current_user( 1 );
		pods_set_render_is_in_block( true );

		$output = pods_shortcode( [
			'name'            => $this->pod_name,
			'where'           => 't.book_author_email = "{@user.user_email}"',
			'template_custom' => 'Book: {@name}',
		] );

		pods_set_render_is_in_block( false );

		$this->assertStringContainsString( 'Book: The Lord of the Rings', $output );
	}

	public function test_shortcode_pods_with_non_public_cpt() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$pod_name = $this->non_public_pod_name;

		// add an item
		$this->non_public_pod->add( [
			'name'        => 'Dagobah',
			'number2'     => 555,
			'post_status' => 'publish',
		] );

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" where="number2.meta_value=555"]{@number2}[/pods]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/hidden-by-setting ', $output );
		$this->assertStringNotContainsString( '555', $output );
	}

	public function test_shortcode_pods_with_non_public_cpt_using_field_returns_empty() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$pod_name = $this->non_public_pod_name;

		// add an item
		$this->non_public_pod->add( [
			'name'        => 'Dagobah',
			'number2'     => 555,
			'post_status' => 'publish',
		] );

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" where="number2.meta_value=555" field="number2"]' );

		$this->assertEquals( '', $output );
	}

	public function test_shortcode_pods_with_non_public_cpt_and_user_without_access() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$new_user_id = wp_insert_user( [
			'user_login' => 'testcontributor',
			'user_email' => 'testcontributor@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'contributor',
		] );

		wp_set_current_user( $new_user_id );

		$pod_name = $this->non_public_pod_name;

		// add an item
		$this->non_public_pod->add( [
			'name'        => 'Dagobah',
			'number2'     => 555,
			'post_status' => 'publish',
		] );

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" where="number2.meta_value=555"]{@number2}[/pods]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/hidden-by-setting ', $output );
		$this->assertStringNotContainsString( '555', $output );
	}

	public function test_shortcode_pods_with_non_public_cpt_and_user_without_access_and_access_error_disabled() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$new_user_id = wp_insert_user( [
			'user_login' => 'testcontributor',
			'user_email' => 'testcontributor@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'contributor',
		] );

		wp_set_current_user( $new_user_id );

		$pod_name = $this->non_public_pod_name;

		// add an item
		$this->non_public_pod->add( [
			'name'        => 'Dagobah',
			'number2'     => 555,
			'post_status' => 'publish',
		] );

		pods_update_setting( 'show_access_restricted_messages', '0' );

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" where="number2.meta_value=555"]{@number2}[/pods]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/hidden-by-setting ', $output );
		$this->assertStringNotContainsString( '555', $output );
	}

	public function test_shortcode_pods_with_non_public_cpt_and_admin_user_with_access_and_notice_hidden_by_setting() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		pods_update_setting( 'show_access_admin_notices', '0' );

		wp_set_current_user( 1 );

		$pod_name = $this->non_public_pod_name;

		// add an item
		$this->non_public_pod->add( [
			'name'        => 'Dagobah',
			'number2'     => 555,
			'post_status' => 'publish',
		] );

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" where="number2.meta_value=555"]{@number2}[/pods]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/admin/hidden-by-setting ', $output );
		$this->assertStringContainsString( '555', $output );
	}

	public function test_shortcode_pods_with_non_public_cpt_and_admin_user_with_access_and_notice_hidden_by_pod() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		pods_update_setting( 'show_access_admin_notices', '1' );
		pods_api()->save_pod( [ 'id' => $this->non_public_pod_id, 'show_access_admin_notices' => '0' ] );

		wp_set_current_user( 1 );

		$pod_name = $this->non_public_pod_name;

		// add an item
		$this->non_public_pod->add( [
			'name'        => 'Dagobah',
			'number2'     => 555,
			'post_status' => 'publish',
		] );

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" where="number2.meta_value=555"]{@number2}[/pods]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/admin/hidden-by-pod ', $output );
		$this->assertStringContainsString( '555', $output );
	}

	public function test_shortcode_pods_with_non_public_cpt_and_admin_user_with_access_and_notice_shown() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		pods_update_setting( 'show_access_admin_notices', '1' );
		pods_api()->save_pod( [ 'id' => $this->non_public_pod_id, 'show_access_admin_notices' => '1' ] );

		wp_set_current_user( 1 );

		$pod_name = $this->non_public_pod_name;

		// add an item
		$this->non_public_pod->add( [
			'name'        => 'Dagobah',
			'number2'     => 555,
			'post_status' => 'publish',
		] );

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" where="number2.meta_value=555"]{@number2}[/pods]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/admin/message ', $output );
		$this->assertStringContainsString( '555', $output );
	}

	public function test_shortcode_pods_form() {
		$pod_name = $this->pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( 'Anonymous form submissions are not enabled for this site', $output );
	}

	public function test_shortcode_pods_form_with_anon_enabled() {
		pods_update_setting( 'session_auto_start', '1' );

		$pod_name = $this->pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( 'Anonymous form submissions are not compatible with sessions on this site', $output );
	}

	public function test_shortcode_pods_form_with_anon_enabled_and_compatible() {
		pods_update_setting( 'session_auto_start', '1' );

		add_filter( 'pods_session_id', static function() { return 'testsession'; } );

		$pod_name = $this->pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_logged_in() {
		wp_set_current_user( 1 );

		$pod_name = $this->pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_with_error_hidden_by_setting() {
		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/hidden-by-setting ', $output );
		$this->assertStringNotContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_with_error_shown_by_global() {
		pods_update_setting( 'show_access_restricted_messages', '1' );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/message ', $output );
		$this->assertStringNotContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_with_error_hidden_by_pod() {
		pods_update_setting( 'show_access_restricted_messages', '1' );
		pods_api()->save_pod( [ 'id' => $this->non_public_pod_id, 'show_access_restricted_messages' => '0' ] );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/hidden-by-pod ', $output );
		$this->assertStringNotContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_with_error_shown_by_pod() {
		pods_update_setting( 'show_access_restricted_messages', '1' );
		pods_api()->save_pod( [ 'id' => $this->non_public_pod_id, 'show_access_restricted_messages' => '1' ] );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/message ', $output );
		$this->assertStringNotContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_and_user_without_access_with_error_hidden() {
		$new_user_id = wp_insert_user( [
			'user_login' => 'testcontributor',
			'user_email' => 'testcontributor@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'contributor',
		] );

		wp_set_current_user( $new_user_id );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/hidden-by-setting ', $output );
		$this->assertStringNotContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_and_user_without_access_with_error_shown() {
		pods_update_setting( 'show_access_restricted_messages', '1' );
		pods_api()->save_pod( [ 'id' => $this->non_public_pod_id, 'show_access_restricted_messages' => '1' ] );

		$new_user_id = wp_insert_user( [
			'user_login' => 'testcontributor',
			'user_email' => 'testcontributor@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'contributor',
		] );

		wp_set_current_user( $new_user_id );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/message ', $output );
		$this->assertStringNotContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_and_user_without_access_and_access_error_hidden() {
		$new_user_id = wp_insert_user( [
			'user_login' => 'testcontributor',
			'user_email' => 'testcontributor@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'contributor',
		] );

		wp_set_current_user( $new_user_id );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/hidden-by-setting ', $output );
		$this->assertStringNotContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_and_admin_user_with_access_and_notice_hidden_by_setting() {
		pods_update_setting( 'show_access_admin_notices', '0' );

		wp_set_current_user( 1 );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/admin/hidden-by-setting ', $output );
		$this->assertStringContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_and_admin_user_with_access_and_notice_hidden_by_pod() {
		pods_update_setting( 'show_access_admin_notices', '1' );
		pods_api()->save_pod( [ 'id' => $this->non_public_pod_id, 'show_access_admin_notices' => '0' ] );

		wp_set_current_user( 1 );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/admin/hidden-by-pod ', $output );
		$this->assertStringContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_and_admin_user_with_access_and_notice_shown() {
		pods_update_setting( 'show_access_admin_notices', '1' );
		pods_api()->save_pod( [ 'id' => $this->non_public_pod_id, 'show_access_admin_notices' => '1' ] );

		wp_set_current_user( 1 );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/admin/message ', $output );
		$this->assertStringContainsString( '<form', $output );
	}

	private function set_post_password_cookie( string $password ) {
		require_once ABSPATH . WPINC . '/class-phpass.php';
		$hasher = new \PasswordHash( 8, true );

		$_COOKIE['wp-postpass_' . COOKIEHASH] = $hasher->HashPassword( wp_unslash( $password ) );
	}

	public function test_shortcode_pods_field_hides_password_protected_public_cpt_without_cookie() {
		$item_id = $this->public_cpt_pod->add( [
			'name'          => 'Protected item',
			'secret_number' => 777,
			'post_status'   => 'publish',
			'post_password' => 'secretpass',
		] );

		$this->assertIsInt( $item_id );

		$output = do_shortcode(
			'[pods name="' . $this->public_cpt_pod_name . '" id="' . $item_id . '" field="secret_number"]'
		);

		$this->assertSame( '', $output );
	}

	public function test_shortcode_pods_field_shows_password_protected_public_cpt_with_cookie() {
		$item_id = $this->public_cpt_pod->add( [
			'name'          => 'Protected item unlocked',
			'secret_number' => 888,
			'post_status'   => 'publish',
			'post_password' => 'secretpass',
		] );

		$this->assertIsInt( $item_id );

		$this->set_post_password_cookie( 'secretpass' );

		$output = do_shortcode(
			'[pods name="' . $this->public_cpt_pod_name . '" id="' . $item_id . '" field="secret_number"]'
		);

		$this->assertSame( '888', $output );
	}

	public function test_shortcode_pods_template_hides_password_protected_public_cpt_without_cookie() {
		$item_id = $this->public_cpt_pod->add( [
			'name'          => 'Protected template item',
			'secret_number' => 999,
			'post_status'   => 'publish',
			'post_password' => 'secretpass',
		] );

		$this->assertIsInt( $item_id );

		$output = do_shortcode(
			'[pods name="' . $this->public_cpt_pod_name . '" id="' . $item_id . '"]{@secret_number}[/pods]'
		);

		$this->assertStringNotContainsString( '999', $output );
	}

	public function test_shortcode_pods_field_hides_private_public_cpt_for_anonymous() {
		$item_id = $this->public_cpt_pod->add( [
			'name'          => 'Private item',
			'secret_number' => 111,
			'post_status'   => 'private',
		] );

		$this->assertIsInt( $item_id );

		wp_set_current_user( 0 );

		$output = do_shortcode(
			'[pods name="' . $this->public_cpt_pod_name . '" id="' . $item_id . '" field="secret_number"]'
		);

		$this->assertSame( '', $output );
	}

	public function test_shortcode_pods_field_hides_draft_public_cpt_for_anonymous() {
		$item_id = $this->public_cpt_pod->add( [
			'name'          => 'Draft item',
			'secret_number' => 222,
			'post_status'   => 'draft',
		] );

		$this->assertIsInt( $item_id );

		wp_set_current_user( 0 );

		$output = do_shortcode(
			'[pods name="' . $this->public_cpt_pod_name . '" id="' . $item_id . '" field="secret_number"]'
		);

		$this->assertSame( '', $output );
	}

	public function test_shortcode_pods_form_denies_subscriber_edit_on_admin_owned_public_cpt() {
		wp_set_current_user( 1 );

		$item_id = $this->public_cpt_pod->add( [
			'name'          => 'Admin owned item',
			'secret_number' => 333,
			'post_status'   => 'publish',
			'post_author'   => 1,
		] );

		$this->assertIsInt( $item_id );

		$subscriber_id = wp_insert_user( [
			'user_login' => 'testsubscriber_form_' . wp_generate_password( 6, false ),
			'user_email' => 'testsubscriber_form_' . wp_generate_password( 6, false ) . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'subscriber',
		] );

		$this->assertIsInt( $subscriber_id );

		wp_set_current_user( $subscriber_id );

		$output = do_shortcode(
			'[pods name="' . $this->public_cpt_pod_name . '" id="' . $item_id . '" form="1"]'
		);

		$this->assertStringNotContainsString( '<form', $output );
		$this->assertStringNotContainsString( '_pods_nonce', $output );
	}

}
