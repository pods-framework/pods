<?php

namespace Pods_Unit_Tests\Pods;

use Pods;
use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsMeta;

/**
 * @group  pods-meta
 * @group  pods-config-required
 * @covers PodsMeta
 */
class MetaTest extends Pods_UnitTestCase {

	/**
	 * @var string
	 */
	protected $pod_name = 'test_meta';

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
	protected $pod_name2 = 'user';

	/**
	 * @var int
	 */
	protected $pod_id2 = 0;

	/**
	 * @var Pods
	 */
	protected $pod2;

	/**
	 * @var array
	 */
	public static $hooked = array();

	/**
	 *
	 */
	public function setUp(): void {
		parent::setUp();

		$api = pods_api();

		$this->pod_id = $api->save_pod( array(
			'type' => 'post_type',
			'name' => $this->pod_name,
		) );

		$group_id = $api->save_group( array(
			'pod_id' => $this->pod_id,
			'name'   => 'test_meta_group',
			'label'  => 'Test Meta Group',
		) );

		$params = array(
			'pod_id'   => $this->pod_id,
			'group_id' => $group_id,
			'name'     => 'number1',
			'type'     => 'number',
		);

		$api->save_field( $params );

		$params = array(
			'pod_id'   => $this->pod_id,
			'group_id' => $group_id,
			'name'     => 'number2',
			'type'     => 'number',
		);

		$api->save_field( $params );

		$params = array(
			'pod_id'           => $this->pod_id,
			'group_id'         => $group_id,
			'name'             => 'related_field',
			'type'             => 'pick',
			'pick_object'      => 'post_type',
			'pick_val'         => $this->pod_name,
			'pick_format_type' => 'multi',
		);

		$api->save_field( $params );

		try {
			$this->pod_id2 = $api->save_pod( [
				'type'          => 'user',
				'name'          => $this->pod_name2,
				'create_extend' => 'extend',
			] );

			$params = array(
				'pod_id' => $this->pod_id2,
				'name'   => 'number1',
				'type'   => 'number',
			);

			$api->save_field( $params );

			$params = array(
				'pod_id' => $this->pod_id2,
				'name'   => 'number2',
				'type'   => 'number',
			);

			$api->save_field( $params );
		} catch ( \Exception $exception ) {
			// Do nothing.
		}

		$this->pod  = pods( $this->pod_name );
		$this->pod2 = pods( $this->pod_name2 );

		wp_set_current_user( 1 );

		$this->_add_save_actions();

		// Reset all the hooks.
		pods_meta()->core();
	}

	/**
	 *
	 */
	public function tearDown(): void {
		$this->_reset_hooks();
		$this->_remove_save_actions();

		$this->pod_id  = null;
		$this->pod_id2 = null;

		$this->pod  = null;
		$this->pod2 = null;

		$GLOBALS['current_user'] = null;
		$_POST = [];

		pods_no_conflict_off( 'all' );
		parent::tearDown();
	}

	/**
	 * @covers PodsMeta::save_post_detect_new
	 */
	public function test_save_post_detect_new() {
		pods_no_conflict_on( 'post' );

		$post_id = wp_insert_post( array(
			'post_title'  => 'Testing',
			'post_type'   => $this->pod_name,
			'post_status' => 'draft',
		) );

		pods_no_conflict_off( 'post' );

		$this->assertArrayNotHasKey( $this->pod_name, PodsMeta::$old_post_status );

		wp_update_post( array(
			'ID'          => $post_id,
			'post_status' => 'publish',
		) );

		$this->assertArrayHasKey( $this->pod_name, PodsMeta::$old_post_status );
		$this->assertEquals( 'draft', PodsMeta::$old_post_status[ $this->pod_name ] );
	}

	/**
	 * @covers PodsMeta::save_post
	 */
	public function test_save_post_create() {
		pods_no_conflict_on( 'post' );

		wp_insert_post( array(
			'post_title'  => 'Testing 1',
			'post_type'   => $this->pod_name,
			'post_status' => 'draft',
		) );

		pods_no_conflict_off( 'post' );

		$this->assertArrayNotHasKey( 'pods_api_post_save_pod_item', self::$hooked );
		$this->assertArrayNotHasKey( 'pods_api_post_create_pod_item', self::$hooked );
		$this->assertArrayNotHasKey( 'pods_api_post_edit_pod_item', self::$hooked );

		$this->_reset_hooks();

		$this->_setup_nonce_fields( $this->pod_name, 0, [
			'number1',
			'number2',
		] );

		$_POST['number1'] = 123;
		$_POST['number2'] = 456;

		wp_insert_post( array(
			'post_title'  => 'Testing 2',
			'post_type'   => $this->pod_name,
			'post_status' => 'draft',
		) );

		$this->assertArrayHasKey( 'pods_api_post_save_pod_item', self::$hooked );
		$this->assertArrayHasKey( 'pods_api_post_create_pod_item', self::$hooked );
		$this->assertArrayNotHasKey( 'pods_api_post_edit_pod_item', self::$hooked );
	}

	/**
	 * @covers PodsMeta::save_post
	 */
	public function test_save_post_edit() {
		pods_no_conflict_on( 'post' );

		$post_id = wp_insert_post( array(
			'post_title'  => 'Testing 1',
			'post_type'   => $this->pod_name,
			'post_status' => 'draft',
		) );

		pods_no_conflict_off( 'post' );

		$this->assertArrayNotHasKey( 'pods_api_post_save_pod_item', self::$hooked );
		$this->assertArrayNotHasKey( 'pods_api_post_create_pod_item', self::$hooked );
		$this->assertArrayNotHasKey( 'pods_api_post_edit_pod_item', self::$hooked );

		$this->_reset_hooks();

		$this->_setup_nonce_fields( $this->pod_name, $post_id, [
			'number1',
			'number2',
		] );

		$_POST['number1'] = 123;
		$_POST['number2'] = 456;

		wp_update_post( array(
			'ID'          => $post_id,
			'post_status' => 'publish',
		) );

		$this->assertArrayHasKey( 'pods_api_post_save_pod_item', self::$hooked );
		$this->assertArrayNotHasKey( 'pods_api_post_create_pod_item', self::$hooked );
		$this->assertArrayHasKey( 'pods_api_post_edit_pod_item', self::$hooked );
	}

	/**
	 * @covers PodsMeta::save_user
	 */
	public function test_save_user_create() {
		pods_no_conflict_on( 'user' );

		wp_insert_user( array(
			'user_login' => '1' . wp_generate_password( 10, false ),
			'user_email' => '1' . wp_generate_password( 10, false ) . '@example.com',
			'user_pass'  => wp_generate_password(),
		) );

		pods_no_conflict_off( 'user' );

		$this->assertArrayNotHasKey( 'pods_api_post_save_pod_item', self::$hooked );
		$this->assertArrayNotHasKey( 'pods_api_post_create_pod_item', self::$hooked );
		$this->assertArrayNotHasKey( 'pods_api_post_edit_pod_item', self::$hooked );

		$this->_reset_hooks();

		$this->_setup_nonce_fields( 'user', 0, [
			'number1',
			'number2',
		] );

		$_POST['number1'] = 123;
		$_POST['number2'] = 456;

		wp_insert_user( array(
			'user_login' => '2' . wp_generate_password( 10, false ),
			'user_email' => '2' . wp_generate_password( 10, false ) . '@example.com',
			'user_pass'  => wp_generate_password(),
		) );

		$this->assertArrayHasKey( 'pods_api_post_save_pod_item', self::$hooked );
		$this->assertArrayHasKey( 'pods_api_post_create_pod_item', self::$hooked );
		$this->assertArrayNotHasKey( 'pods_api_post_edit_pod_item', self::$hooked );
	}

	/**
	 * @covers PodsMeta::save_user
	 */
	public function test_save_user_edit() {
		pods_no_conflict_on( 'user' );

		$user_id = wp_insert_user( array(
			'user_login' => '3' . wp_generate_password( 10, false ),
			'user_email' => '3' . wp_generate_password( 10, false ) . '@example.com',
			'user_pass'  => wp_generate_password(),
		) );

		pods_no_conflict_off( 'user' );

		$this->assertArrayNotHasKey( 'pods_api_post_save_pod_item', self::$hooked );
		$this->assertArrayNotHasKey( 'pods_api_post_create_pod_item', self::$hooked );
		$this->assertArrayNotHasKey( 'pods_api_post_edit_pod_item', self::$hooked );

		$this->_reset_hooks();

		$this->_setup_nonce_fields( 'user', $user_id, [
			'number1',
			'number2',
		] );

		$_POST['number1'] = 123;
		$_POST['number2'] = 456;

		wp_update_user( array(
			'ID'         => $user_id,
			'user_email' => '4' . wp_generate_password( 10, false ) . '@example.com',
		) );

		$this->assertArrayHasKey( 'pods_api_post_save_pod_item', self::$hooked );
		$this->assertArrayNotHasKey( 'pods_api_post_create_pod_item', self::$hooked );
		$this->assertArrayHasKey( 'pods_api_post_edit_pod_item', self::$hooked );
	}

	/**
	 * A meta group that only contains layout fields (heading, html) has nothing to submit,
	 * so no nonce is rendered for it and the save side skips it without dying.
	 *
	 * @covers PodsMeta::maybe_output_meta_nonce_fields
	 * @covers PodsMeta::verify_meta_form_nonce_or_die
	 */
	public function test_layout_only_group_renders_no_nonce() {
		$api = pods_api();

		$group_id = $api->save_group( [
			'pod_id' => $this->pod_id,
			'name'   => 'add_to_google_calendar',
			'label'  => 'Add to Google Calendar',
		] );

		$api->save_field( [
			'pod_id'   => $this->pod_id,
			'group_id' => $group_id,
			'name'     => 'shortcode',
			'label'    => 'Shortcode',
			'type'     => 'html',
		] );

		// Ensure groups_get() reads the freshly saved group.
		pods_static_cache_clear();

		$meta = pods_meta();

		$group = null;

		foreach ( $meta->groups_get( 'post_type', $this->pod_name ) as $candidate ) {
			if ( isset( $candidate['name'] ) && 'add_to_google_calendar' === $candidate['name'] ) {
				$group = $candidate;
				break;
			}
		}

		$this->assertNotNull( $group, 'Expected to find the layout-only group.' );

		$group_key         = $this->reflectionMethodInvokeArgs( $meta, 'get_meta_nonce_group_key', [ $group ] );
		$nonce_field_names = pods_access_form_field_names( 'meta', $group_key );

		$html = $this->reflectionMethodInvokeArgs(
			$meta,
			'maybe_output_meta_nonce_fields',
			[ 'layout-only:' . $group_key, $this->pod_name, 123, [ $group ], true, $nonce_field_names ]
		);

		$this->assertSame( '', $html, 'Layout-only groups must not render a nonce.' );

		// No nonce in the request means the save side skips the group instead of dying.
		$this->assertFalse(
			$this->reflectionMethodInvokeArgs( $meta, 'verify_meta_form_nonce_or_die', [ 'meta', $group_key ] )
		);

		// A group with a normal field still renders its nonce.
		$normal_group = [
			'name'   => 'normal_group',
			'fields' => [
				[
					'name' => 'normal_field',
					'type' => 'text',
				],
			],
		];

		$normal_html = $this->reflectionMethodInvokeArgs(
			$meta,
			'maybe_output_meta_nonce_fields',
			[ 'layout-only:normal_group', $this->pod_name, 123, [ $normal_group ], true, pods_access_form_field_names( 'meta', 'normal_group' ) ]
		);

		$this->assertStringContainsString( 'name="pods_meta_nonce_normal_group"', $normal_html );
	}

	/**
	 * Track current hook info
	 */
	public function _track_hook() {
		self::$hooked[ \current_filter() ] = func_get_args();
	}

	/**
	 * Reset hook info
	 */
	protected function _reset_hooks() {
		self::$hooked = array();
	}

	/**
	 * Add save hook actions
	 */
	protected function _add_save_actions() {
		add_action( 'pods_api_post_save_pod_item', array( $this, '_track_hook' ), 10, 3 );
		add_action( 'pods_api_post_create_pod_item', array( $this, '_track_hook' ), 10, 3 );
		add_action( 'pods_api_post_edit_pod_item', array( $this, '_track_hook' ), 10, 3 );
	}

	/**
	 * Remove save hook actions
	 */
	protected function _remove_save_actions() {
		remove_action( 'pods_api_post_save_pod_item', array( $this, '_track_hook' ) );
		remove_action( 'pods_api_post_create_pod_item', array( $this, '_track_hook' ) );
		remove_action( 'pods_api_post_edit_pod_item', array( $this, '_track_hook' ) );
	}

	protected function _setup_nonce_fields( $pod_name, $id, $fields ) {
		$nonce_field_names = pods_access_form_field_names( 'meta', $pod_name === 'user' ? null : 'test_meta_group' );

		$nonce_fields = pods_access_get_nonce_fields(
			$pod_name,
			(int) $id,
			$fields,
			$nonce_field_names
		);

		foreach ( $nonce_fields as $field_name => $field_value ) {
			$_POST[ $field_name ] = $field_value;
		}
	}

}
