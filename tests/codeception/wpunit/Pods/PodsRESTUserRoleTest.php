<?php

namespace Pods_Unit_Tests\Pods;

use Exception;
use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsRESTFields;
use PodsRESTHandlers;
use WP_REST_Request;
use WP_User;

/**
 * @group  pods-rest
 * @covers PodsRESTFields
 * @covers PodsRESTHandlers
 */
class PodsRESTUserRoleTest extends Pods_UnitTestCase {

	/**
	 * @var int
	 */
	protected $user_pod_id = 0;

	/**
	 * @var int
	 */
	protected $role_field_id = 0;

	/**
	 * @var int
	 */
	protected $capabilities_field_id = 0;

	public function setUp(): void {
		parent::setUp();

		$api = pods_api();

		$this->user_pod_id = $api->save_pod( [
			'storage'     => 'meta',
			'type'        => 'user',
			'name'        => 'user',
			'rest_enable' => 1,
		] );

		$this->assertIsInt( $this->user_pod_id );

		// Simulate pre-existing privileged fields that reserved-keyword checks would now block.
		add_filter( 'pods_reserved_keywords', [ $this, 'allow_role_keyword_for_test' ], 10, 2 );

		$this->role_field_id = $api->save_field( [
			'pod_id'     => $this->user_pod_id,
			'name'       => 'role',
			'type'       => 'text',
			'rest_read'  => 1,
			'rest_write' => 1,
		] );

		$this->assertIsInt( $this->role_field_id );

		$this->capabilities_field_id = $api->save_field( [
			'pod_id'     => $this->user_pod_id,
			'name'       => 'wp_capabilities',
			'type'       => 'text',
			'rest_read'  => 1,
			'rest_write' => 1,
		] );

		$this->assertIsInt( $this->capabilities_field_id );

		remove_filter( 'pods_reserved_keywords', [ $this, 'allow_role_keyword_for_test' ], 10 );

		pods_init()->setup_content_types( true );
	}

	public function tearDown(): void {
		remove_filter( 'pods_reserved_keywords', [ $this, 'allow_role_keyword_for_test' ], 10 );

		global $wp_rest_additional_fields;

		if ( isset( $wp_rest_additional_fields['user']['wp_capabilities'] ) ) {
			unset( $wp_rest_additional_fields['user']['wp_capabilities'] );
		}

		if ( isset( $wp_rest_additional_fields['user']['role'] ) ) {
			unset( $wp_rest_additional_fields['user']['role'] );
		}

		if ( $this->user_pod_id ) {
			pods_api()->delete_pod( [ 'id' => $this->user_pod_id ] );
		}

		$this->user_pod_id           = 0;
		$this->role_field_id         = 0;
		$this->capabilities_field_id = 0;

		wp_set_current_user( 0 );

		parent::tearDown();
	}

	/**
	 * @param array       $keywords Reserved keywords.
	 * @param null|string $context  Context.
	 *
	 * @return array
	 */
	public function allow_role_keyword_for_test( $keywords, $context = null ) {
		return array_values( array_diff( (array) $keywords, [
			'role',
			'roles',
			'capabilities',
			'wp_capabilities',
			'user_level',
			'wp_user_level',
		] ) );
	}

	public function test_can_access_field_denies_subscriber_write_to_role() {
		$subscriber_id = wp_insert_user( [
			'user_login' => 'rest_role_sub_' . wp_generate_password( 6, false ),
			'user_email' => 'rest_role_sub_' . wp_generate_password( 6, false ) . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'subscriber',
		] );

		$this->assertIsInt( $subscriber_id );

		wp_set_current_user( $subscriber_id );

		$pod = pods_api()->load_pod( [ 'id' => $this->user_pod_id ] );

		$this->assertFalse(
			PodsRESTFields::can_access_field( $subscriber_id, 'role', $pod, 'write' )
		);
	}

	public function test_can_access_field_allows_admin_write_to_role() {
		wp_set_current_user( 1 );

		$pod = pods_api()->load_pod( [ 'id' => $this->user_pod_id ] );

		$this->assertTrue(
			PodsRESTFields::can_access_field( 1, 'role', $pod, 'write' )
		);
	}

	public function test_save_handler_does_not_escalate_subscriber_role() {
		$subscriber_id = wp_insert_user( [
			'user_login' => 'rest_role_esc_' . wp_generate_password( 6, false ),
			'user_email' => 'rest_role_esc_' . wp_generate_password( 6, false ) . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'subscriber',
		] );

		$this->assertIsInt( $subscriber_id );

		wp_set_current_user( $subscriber_id );

		$user = get_userdata( $subscriber_id );
		$this->assertInstanceOf( WP_User::class, $user );
		$this->assertContains( 'subscriber', $user->roles );

		$pod = pods( 'user', $subscriber_id );
		$this->assertNotFalse( $pod );

		global $wp_rest_additional_fields;

		$wp_rest_additional_fields['user']['role'] = [
			'pods_update' => true,
		];

		$request = new WP_REST_Request( 'POST', '/wp/v2/users/me' );
		$request->set_param( 'role', 'administrator' );

		PodsRESTHandlers::save_handler( $user, $request, false );

		$user = get_userdata( $subscriber_id );

		$this->assertContains( 'subscriber', $user->roles );
		$this->assertNotContains( 'administrator', $user->roles );
	}

	public function test_save_pod_item_rest_api_denies_role_without_edit_users() {
		$subscriber_id = wp_insert_user( [
			'user_login' => 'rest_role_api_' . wp_generate_password( 6, false ),
			'user_email' => 'rest_role_api_' . wp_generate_password( 6, false ) . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'subscriber',
		] );

		$this->assertIsInt( $subscriber_id );

		wp_set_current_user( $subscriber_id );

		$this->expectExceptionMessage( 'cannot be changed, you do not have access to this user' );
		$this->expectException( Exception::class );

		pods_api()->save_pod_item( [
			'pod'              => 'user',
			'id'               => $subscriber_id,
			'from'             => 'process_form_rest_api',
			'submitted_fields' => [ 'role' ],
			'data'             => [
				'role' => 'administrator',
			],
		] );
	}

	public function test_save_pod_item_rest_api_allows_role_with_edit_users() {
		$subscriber_id = wp_insert_user( [
			'user_login' => 'rest_role_ok_' . wp_generate_password( 6, false ),
			'user_email' => 'rest_role_ok_' . wp_generate_password( 6, false ) . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'subscriber',
		] );

		$this->assertIsInt( $subscriber_id );

		wp_set_current_user( 1 );

		$id = pods_api()->save_pod_item( [
			'pod'              => 'user',
			'id'               => $subscriber_id,
			'from'             => 'process_form_rest_api',
			'submitted_fields' => [ 'role' ],
			'data'             => [
				'role' => 'editor',
			],
		] );

		$this->assertSame( $subscriber_id, $id );

		$user = get_userdata( $subscriber_id );

		$this->assertContains( 'editor', $user->roles );
	}

	public function test_can_access_field_denies_subscriber_write_to_wp_capabilities() {
		$subscriber_id = wp_insert_user( [
			'user_login' => 'rest_caps_sub_' . wp_generate_password( 6, false ),
			'user_email' => 'rest_caps_sub_' . wp_generate_password( 6, false ) . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'subscriber',
		] );

		$this->assertIsInt( $subscriber_id );

		wp_set_current_user( $subscriber_id );

		$pod = pods_api()->load_pod( [ 'id' => $this->user_pod_id ] );

		$this->assertFalse(
			PodsRESTFields::can_access_field( $subscriber_id, 'wp_capabilities', $pod, 'write' )
		);
	}

	public function test_can_access_field_allows_admin_write_to_wp_capabilities() {
		wp_set_current_user( 1 );

		$pod = pods_api()->load_pod( [ 'id' => $this->user_pod_id ] );

		$this->assertTrue(
			PodsRESTFields::can_access_field( 1, 'wp_capabilities', $pod, 'write' )
		);
	}

	public function test_save_handler_does_not_escalate_subscriber_wp_capabilities() {
		$subscriber_id = wp_insert_user( [
			'user_login' => 'rest_caps_esc_' . wp_generate_password( 6, false ),
			'user_email' => 'rest_caps_esc_' . wp_generate_password( 6, false ) . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'subscriber',
		] );

		$this->assertIsInt( $subscriber_id );

		wp_set_current_user( $subscriber_id );

		$user = get_userdata( $subscriber_id );
		$this->assertInstanceOf( WP_User::class, $user );
		$this->assertContains( 'subscriber', $user->roles );

		$pod = pods( 'user', $subscriber_id );
		$this->assertNotFalse( $pod );

		global $wp_rest_additional_fields;

		$wp_rest_additional_fields['user']['wp_capabilities'] = [
			'pods_update' => true,
			'schema'      => null,
		];

		$request = new WP_REST_Request( 'POST', '/wp/v2/users/me' );
		$request->set_param( 'wp_capabilities', [ 'administrator' => true ] );

		PodsRESTHandlers::save_handler( $user, $request, false );

		$user = get_userdata( $subscriber_id );

		$this->assertContains( 'subscriber', $user->roles );
		$this->assertNotContains( 'administrator', $user->roles );
		$this->assertFalse( user_can( $subscriber_id, 'manage_options' ) );
	}

	public function test_save_pod_item_rest_api_denies_wp_capabilities_without_edit_users() {
		$subscriber_id = wp_insert_user( [
			'user_login' => 'rest_caps_api_' . wp_generate_password( 6, false ),
			'user_email' => 'rest_caps_api_' . wp_generate_password( 6, false ) . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'subscriber',
		] );

		$this->assertIsInt( $subscriber_id );

		wp_set_current_user( $subscriber_id );

		$this->expectExceptionMessage( 'cannot be changed, you do not have access to this user' );
		$this->expectException( Exception::class );

		pods_api()->save_pod_item( [
			'pod'              => 'user',
			'id'               => $subscriber_id,
			'from'             => 'process_form_rest_api',
			'submitted_fields' => [ 'wp_capabilities' ],
			'data'             => [
				'wp_capabilities' => [ 'administrator' => true ],
			],
		] );
	}

	public function test_save_pod_item_rest_api_allows_wp_capabilities_with_edit_users() {
		$subscriber_id = wp_insert_user( [
			'user_login' => 'rest_caps_ok_' . wp_generate_password( 6, false ),
			'user_email' => 'rest_caps_ok_' . wp_generate_password( 6, false ) . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'subscriber',
		] );

		$this->assertIsInt( $subscriber_id );

		wp_set_current_user( 1 );

		$id = pods_api()->save_pod_item( [
			'pod'              => 'user',
			'id'               => $subscriber_id,
			'from'             => 'process_form_rest_api',
			'submitted_fields' => [ 'wp_capabilities' ],
			'data'             => [
				'wp_capabilities' => 'some value',
			],
		] );

		$this->assertSame( $subscriber_id, $id );
		$this->assertSame( 'some value', get_user_meta( $subscriber_id, 'wp_capabilities', true ) );
	}
}
