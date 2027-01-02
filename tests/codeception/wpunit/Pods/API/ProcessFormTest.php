<?php

namespace Pods_Unit_Tests\Pods\API;

use Exception;
use Pods_Unit_Tests\Pods_UnitTestCase;
use Pods;
use PodsAPI;

/**
 * @group  pods
 * @covers PodsAPI
 */
class ProcessFormTest extends Pods_UnitTestCase {

	/**
	 * @var PodsAPI
	 */
	protected $api;

	/**
	 * @var string
	 */
	protected $pod;

	/**
	 * @var int
	 */
	protected $pod_id;

	/**
	 * @var string
	 */
	protected $group;

	/**
	 * @var int
	 */
	protected $group_id;

	/**
	 * @var string
	 */
	protected $field;

	/**
	 * @var int
	 */
	protected $field_id;

	/**
	 * @var string
	 */
	protected $field2;

	/**
	 * @var int
	 */
	protected $field2_id;

	/**
	 * @var string
	 */
	protected $field_hidden;

	/**
	 * @var int
	 */
	protected $field_hidden_id;

	/**
	 * @var string
	 */
	protected $field_conditional_show;

	/**
	 * @var int
	 */
	protected $field_conditional_show_id;

	/**
	 * @var string
	 */
	protected $field_conditional_hide;

	/**
	 * @var int
	 */
	protected $field_conditional_hide_id;

	protected $test_blocks;

	public function setUp(): void {
		parent::setUp();

		$this->api = pods_api();

		$this->populate();

		$this->test_blocks = '<!-- wp:paragraph -->
<p>Test block here with <strong>bold</strong> text</p>
<!-- /wp:paragraph -->

<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group"><!-- wp:separator -->
<hr class="wp-block-separator has-alpha-channel-opacity" />
<!-- /wp:separator --></div>
<!-- /wp:group -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button">Test button block here</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->';
	}

	/**
	 *
	 */
	public function tearDown(): void {
		remove_all_filters( 'pods_session_id' );
		remove_all_filters( 'pods_user_can_access_object' );
		remove_all_filters( 'pods_user_can_access_object_pre_check' );
		remove_all_filters( 'pods_api_process_form_can_access' );

		parent::tearDown();

		if ( $this->pod ) {
			$this->api->delete_pod( [ 'name' => $this->pod ] );
		}

		$this->api = null;
	}

	public function populate() {
		$this->pod    = 'test_groups_pod';
		$this->pod_id = $this->api->save_pod( [
			'name'  => $this->pod,
			'type'  => 'post_type',
			'label' => 'Test pod for groups',
			'public' => 1,
		] );

		$this->group    = 'test_group';
		$this->group_id = $this->api->save_group( [
			'pod_id'          => $this->pod_id,
			'name'            => $this->group,
			'label'           => 'Test group',
		] );

		$this->field    = 'test_field';
		$this->field_id = $this->api->save_field( [
			'pod_id'          => $this->pod_id,
			'group_id'        => $this->group_id,
			'name'            => $this->field,
			'label'           => 'Test field',
		] );

		$this->field2    = 'test_field2';
		$this->field2_id = $this->api->save_field( [
			'pod_id'          => $this->pod_id,
			'group_id'        => $this->group_id,
			'name'            => $this->field2,
			'label'           => 'Test field 2',
		] );

		$this->field_hidden    = 'test_hidden_field';
		$this->field_hidden_id = $this->api->save_field( [
			'pod_id'          => $this->pod_id,
			'group_id'        => $this->group_id,
			'name'            => $this->field_hidden,
			'label'           => 'Test hidden field',
		] );

		$this->field_conditional_show    = 'test_conditional_show_field';
		$this->field_conditional_show_id = $this->api->save_field( [
			'pod_id'                   => $this->pod_id,
			'group_id'                 => $this->group_id,
			'name'                     => $this->field_conditional_show,
			'label'                    => 'Test conditional show field',
			'enable_conditional_logic' => 1,
			'conditional_logic'        => [
				'action' => 'show',
				'logic'  => 'any',
				'rules'  => [
					[
						'field'   => $this->field,
						'compare' => '=',
						'value'   => '12345',
					],
				],
			],
		] );

		$this->field_conditional_hide    = 'test_conditional_hide_field';
		$this->field_conditional_hide_id = $this->api->save_field( [
			'pod_id'                   => $this->pod_id,
			'group_id'                 => $this->group_id,
			'name'                     => $this->field_conditional_hide,
			'label'                    => 'Test conditional hide field',
			'enable_conditional_logic' => 1,
			'conditional_logic'        => [
				'action' => 'hide',
				'logic'  => 'any',
				'rules'  => [
					[
						'field'   => $this->field,
						'compare' => '=',
						'value'   => '12345',
					],
				],
			],
		] );

		$this->register_content_types();
	}

	protected function create_base_form_params( Pods $pod, array $submittable_fields, bool $duplicate = false ): array {
		$path = '/my-page-with-form/';

		if ( ! isset( $submittable_fields[0] ) ) {
			$submittable_fields = array_keys( $submittable_fields );
		}

		// This comes through as a string during submit.
		$item_id = (string) ( $duplicate ? 0 : $pod->id() );

		$nonce_fields = pods_access_get_nonce_fields( $pod->pod, $item_id, $submittable_fields, null, $path );

		$nonce_fields['_pods_location'] = $path;

		return $nonce_fields;
	}

	/**
	 * Restrict dynamic form features so add/edit require real capabilities.
	 *
	 * @param string[] $modes Form modes to restrict (`add`, `edit`).
	 */
	protected function restrict_form_modes( array $modes = [ 'add', 'edit' ] ): void {
		$this->api->save_pod( [
			'id'                                => $this->pod_id,
			'restrict_dynamic_features'         => '1',
			'restricted_dynamic_features'       => [ 'form' ],
			'restricted_dynamic_features_forms' => $modes,
		] );

		$this->register_content_types();
	}

	/**
	 * Disable dynamic feature restrictions for the test pod.
	 */
	protected function unrestrict_dynamic_features(): void {
		$this->api->save_pod( [
			'id'                        => $this->pod_id,
			'restrict_dynamic_features' => '0',
		] );

		$this->register_content_types();
	}

	/**
	 * Ensure the test post type is registered for capability mapping.
	 */
	protected function register_content_types(): void {
		pods_init()->setup_content_types( true );
	}

	/**
	 * Create a WP user and set them as the current user.
	 *
	 * @param string $role User role.
	 *
	 * @return int User ID.
	 */
	protected function set_current_user_with_role( string $role ): int {
		$user_id = wp_insert_user( [
			'user_login' => 'test_' . $role . '_' . wp_generate_password( 6, false ),
			'user_email' => 'test_' . $role . '_' . wp_generate_password( 6, false ) . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => $role,
		] );

		$this->assertIsInt( $user_id );

		wp_set_current_user( $user_id );

		return $user_id;
	}

	public function test_process_form_with_no_values() {
		$this->expectExceptionMessage( 'Invalid submission' );
		$this->expectException( Exception::class );

		$this->api->process_form( [] );
	}

	public function test_process_form_with_no_nonce() {
		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params['_pods_nonce'] = '';

		$this->expectExceptionMessage( 'Invalid submission' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_with_no_pod() {
		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params['_pods_pod'] = '';

		$this->expectExceptionMessage( 'Invalid submission' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_with_no_uri() {
		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params['_pods_uri'] = '';

		$this->expectExceptionMessage( 'Invalid submission' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_with_no_form() {
		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params['_pods_form'] = '';

		$this->expectExceptionMessage( 'Invalid submission' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_with_invalid_nonce() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
			$this->field2,
			$this->field_hidden,
			$this->field_conditional_show,
			$this->field_conditional_hide,
		] );

		$params['_pods_nonce'] = 'this_nonce_is_invalid';

		$this->expectExceptionMessage( 'Access denied, please refresh and try again.' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_with_invalid_nonce_and_existing_item_id() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$item_id = $this->api->save_pod_item( [
			'pod'  => $this->pod,
			'data' => [
				$this->field => 'existing item value',
			],
		] );

		$this->assertIsInt( $item_id );
		$this->assertGreaterThan( 0, $item_id );

		$pod->fetch( $item_id );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$this->assertSame( (int) $item_id, $params['_pods_id'] );

		$params['_pods_nonce'] = 'this_nonce_is_invalid';

		$this->expectExceptionMessage( 'Access denied, please refresh and try again.' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_with_wrong_pod() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
			$this->field2,
			$this->field_hidden,
			$this->field_conditional_show,
			$this->field_conditional_hide,
		] );

		$params['_pods_pod'] = 'different_pod';

		$this->expectExceptionMessage( 'Access denied, please refresh and try again.' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_with_wrong_id() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
			$this->field2,
			$this->field_hidden,
			$this->field_conditional_show,
			$this->field_conditional_hide,
		] );

		$params['_pods_id'] = '1234';

		$this->expectExceptionMessage( 'Access denied, please refresh and try again.' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_with_array_id() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params['_pods_id'] = [
			'sql' => 'SELECT SLEEP(5)',
		];

		$this->expectExceptionMessage( 'Invalid submission' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_with_sql_like_id() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params['_pods_id'] = 'SLEEP(5)';

		$this->expectExceptionMessage( 'Invalid submission' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_with_spaced_id() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params['_pods_id'] = '1 2';

		$this->expectExceptionMessage( 'Invalid submission' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_with_wrong_uri() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
			$this->field2,
			$this->field_hidden,
			$this->field_conditional_show,
			$this->field_conditional_hide,
		] );

		$params['_pods_uri'] = 'wrong_uri_hash';

		$this->expectExceptionMessage( 'Access denied, please refresh and try again.' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_with_wrong_form() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
			$this->field2,
			$this->field_hidden,
			$this->field_conditional_show,
			$this->field_conditional_hide,
		] );

		$params['_pods_form'] = 'wrong,list,of,fields';

		$this->expectExceptionMessage( 'Access denied, please refresh and try again.' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_with_different_location() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
			$this->field2,
			$this->field_hidden,
			$this->field_conditional_show,
			$this->field_conditional_hide,
		] );

		// Location isn't validated, so this should still work, it's just meta-info for the submission to leverage.
		$params['_pods_location'] = '/a-different-page/';

		$id = $this->api->process_form( $params );

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );
	}

	public function test_process_form_with_different_user() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		// Set some data that will be saved.
		$params[ 'pods_field_' . $this->field ] = 'some value for the field: ' . $this->field;

		// Overwrite the user ID that was used to create the nonce.
		$GLOBALS['current_user']->ID = 2;

		$this->expectExceptionMessage( 'Access denied, please refresh and try again.' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_returns_valid_id() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			'post_content',
			$this->field,
			$this->field2,
			$this->field_hidden,
			$this->field_conditional_show,
			$this->field_conditional_hide,
		] );

		// Set some data that will be saved.
		$params[ 'pods_field_post_content' ] = '[pods]test[/pods] some text here ' . $this->test_blocks;

		$params[ 'pods_field_' . $this->field ]                  = 'some value for the field: ' . $this->field;
		$params[ 'pods_field_' . $this->field2 ]                 = 'some value for the field: ' . $this->field2;
		$params[ 'pods_field_' . $this->field_hidden ]           = 'some value for the field: ' . $this->field_hidden;
		$params[ 'pods_field_' . $this->field_conditional_show ] = 'some value for the field: ' . $this->field_conditional_show;
		$params[ 'pods_field_' . $this->field_conditional_hide ] = 'some value for the field: ' . $this->field_conditional_hide;

		$id = $this->api->process_form( $params );

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );

		$pod->fetch( $id );

		$this->assertEquals( 'some text here ' . $this->test_blocks, $pod->field( 'post_content' ) );
		$this->assertEquals( $params[ 'pods_field_' . $this->field ], $pod->field( $this->field ) );
		$this->assertEquals( $params[ 'pods_field_' . $this->field2 ], $pod->field( $this->field2 ) );
		$this->assertEquals( $params[ 'pods_field_' . $this->field_hidden ], $pod->field( $this->field_hidden ) );
		$this->assertEquals( '', $pod->field( $this->field_conditional_show ) ); // This field would be hidden and won't save.
		$this->assertEquals( $params[ 'pods_field_' . $this->field_conditional_hide ], $pod->field( $this->field_conditional_hide ) );
	}

	public function test_process_form_returns_valid_id_and_restricts_post_content_submitted() {
		$user_id = wp_insert_user( [
			'user_login' => 'testsubscriber',
			'user_email' => 'testsubscriber@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'subscriber',
		] );

		$this->assertIsInt( $user_id );

		wp_set_current_user( $user_id );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		/*
		 * Public CPT form "add" remains unrestricted by default, so a subscriber may still submit.
		 * This test covers post_content shortcode/block stripping for users without edit_posts.
		 */
		$this->assertTrue(
			pods_can_use_dynamic_feature_unrestricted(
				[
					'pods' => $pod,
				],
				'form',
				'add'
			)
		);

		$params = $this->create_base_form_params( $pod, [
			'post_content',
			$this->field,
			$this->field2,
			$this->field_hidden,
			$this->field_conditional_show,
			$this->field_conditional_hide,
		] );

		// Set some data that will be saved.
		$params[ 'pods_field_post_content' ] = '[pods]test[/pods]' . $this->test_blocks;

		$params[ 'pods_field_' . $this->field ]                  = 'some value for the field: ' . $this->field;
		$params[ 'pods_field_' . $this->field2 ]                 = 'some value for the field: ' . $this->field2;
		$params[ 'pods_field_' . $this->field_hidden ]           = 'some value for the field: ' . $this->field_hidden;
		$params[ 'pods_field_' . $this->field_conditional_show ] = 'some value for the field: ' . $this->field_conditional_show;
		$params[ 'pods_field_' . $this->field_conditional_hide ] = 'some value for the field: ' . $this->field_conditional_hide;

		$id = $this->api->process_form( $params );

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );

		$pod->fetch( $id );

		$this->assertEquals( '<p>Test block here with <strong>bold</strong> text</p>', $pod->field( 'post_content' ) );
		$this->assertEquals( $params[ 'pods_field_' . $this->field ], $pod->field( $this->field ) );
		$this->assertEquals( $params[ 'pods_field_' . $this->field2 ], $pod->field( $this->field2 ) );
		$this->assertEquals( $params[ 'pods_field_' . $this->field_hidden ], $pod->field( $this->field_hidden ) );
		$this->assertEquals( '', $pod->field( $this->field_conditional_show ) ); // This field would be hidden and won't save.
		$this->assertEquals( $params[ 'pods_field_' . $this->field_conditional_hide ], $pod->field( $this->field_conditional_hide ) );
	}

	public function test_process_form_restricts_nested_shortcodes_in_post_content() {
		$user_id = wp_insert_user( [
			'user_login' => 'testsubscriber_nested_sc',
			'user_email' => 'testsubscriber_nested_sc@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'subscriber',
		] );

		$this->assertIsInt( $user_id );

		wp_set_current_user( $user_id );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$this->assertTrue(
			pods_can_use_dynamic_feature_unrestricted(
				[
					'pods' => $pod,
				],
				'form',
				'add'
			)
		);

		$params = $this->create_base_form_params( $pod, [
			'post_content',
			$this->field,
		] );

		// Nested brackets unwrap to a live shortcode after a single strip_shortcodes() pass.
		$params[ 'pods_field_post_content' ]      = 'Hello [[audio src="http://example.com/a.mp3"]] world';
		$params[ 'pods_field_' . $this->field ] = 'some value for the field: ' . $this->field;

		$id = $this->api->process_form( $params );

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );

		$pod->fetch( $id );

		$content = (string) $pod->field( 'post_content' );

		$this->assertStringNotContainsString( '[audio', $content );
		$this->assertTrue(
			false !== strpos( $content, '&#091;' )
			|| false !== strpos( $content, '&#91;' ),
			'Expected neutralized shortcode bracket entities in: ' . $content
		);
		$this->assertStringContainsString( 'Hello', $content );
		$this->assertStringContainsString( 'world', $content );
	}

	public function test_process_form_denies_add_when_restricted_and_user_lacks_caps() {
		$this->restrict_form_modes( [ 'add', 'edit' ] );

		$this->set_current_user_with_role( 'subscriber' );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params[ 'pods_field_' . $this->field ] = 'denied add value';

		$this->expectExceptionMessage( 'Access denied, please refresh and try again.' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_allows_add_for_admin() {
		$this->restrict_form_modes( [ 'add', 'edit' ] );

		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params[ 'pods_field_' . $this->field ] = 'admin add value';

		$id = $this->api->process_form( $params );

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );

		$pod->fetch( $id );

		$this->assertEquals( 'admin add value', $pod->field( $this->field ) );
	}

	public function test_process_form_allows_add_when_unrestricted_for_subscriber() {
		$this->set_current_user_with_role( 'subscriber' );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		/*
		 * Public CPT form add remains unrestricted by default, so subscribers can still submit
		 * add forms when that bypass is active.
		 */
		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params[ 'pods_field_' . $this->field ] = 'unrestricted add value';

		$id = $this->api->process_form( $params );

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );

		$pod->fetch( $id );

		$this->assertEquals( 'unrestricted add value', $pod->field( $this->field ) );
	}

	public function test_process_form_denies_edit_when_user_lacks_caps() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$item_id = $this->api->save_pod_item( [
			'pod'  => $this->pod,
			'data' => [
				$this->field => 'original value',
			],
		] );

		$this->assertIsInt( $item_id );
		$this->assertGreaterThan( 0, $item_id );

		$pod->fetch( $item_id );

		$this->set_current_user_with_role( 'subscriber' );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params[ 'pods_field_' . $this->field ] = 'tampered value';

		$this->expectExceptionMessage( 'Access denied, please refresh and try again.' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_allows_edit_for_author_with_caps() {
		$author_id = wp_insert_user( [
			'user_login' => 'test_author_' . wp_generate_password( 6, false ),
			'user_email' => 'test_author_' . wp_generate_password( 6, false ) . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'author',
		] );

		$this->assertIsInt( $author_id );

		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$item_id = $this->api->save_pod_item( [
			'pod'  => $this->pod,
			'data' => [
				'post_author' => $author_id,
				$this->field  => 'original author value',
			],
		] );

		$this->assertIsInt( $item_id );
		$this->assertGreaterThan( 0, $item_id );

		$pod->fetch( $item_id );

		$this->assertSame( $author_id, (int) get_post_field( 'post_author', $item_id ) );

		wp_set_current_user( $author_id );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params[ 'pods_field_' . $this->field ] = 'updated author value';

		$id = $this->api->process_form( $params );

		$this->assertSame( $item_id, $id );

		$pod->fetch( $item_id );

		$this->assertEquals( 'updated author value', $pod->field( $this->field ) );
	}

	public function test_process_form_denies_edit_for_non_author_without_edit_others() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$item_id = $this->api->save_pod_item( [
			'pod'  => $this->pod,
			'data' => [
				'post_author' => 1,
				$this->field  => 'admin owned value',
			],
		] );

		$this->assertIsInt( $item_id );
		$this->assertGreaterThan( 0, $item_id );

		$pod->fetch( $item_id );

		$this->set_current_user_with_role( 'author' );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params[ 'pods_field_' . $this->field ] = 'should not save';

		$this->expectExceptionMessage( 'Access denied, please refresh and try again.' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_allows_access_via_form_key_filter() {
		$this->restrict_form_modes( [ 'add', 'edit' ] );

		$this->set_current_user_with_role( 'subscriber' );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$form_key = 'public-add-form';

		add_filter(
			'pods_user_can_access_object_pre_check',
			static function ( $can_access, $user_id, $info, $access_type, $context ) use ( $form_key ) {
				if ( $form_key === $context && 'add' === $access_type ) {
					return true;
				}

				return $can_access;
			},
			10,
			5
		);

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params['_pods_form_key']               = $form_key;
		$params[ 'pods_field_' . $this->field ] = 'form key allowed value';

		$id = $this->api->process_form( $params );

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );

		$pod->fetch( $id );

		$this->assertEquals( 'form key allowed value', $pod->field( $this->field ) );
	}

	public function test_process_form_denies_access_when_form_key_filter_does_not_match() {
		$this->restrict_form_modes( [ 'add', 'edit' ] );

		$this->set_current_user_with_role( 'subscriber' );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		add_filter(
			'pods_user_can_access_object_pre_check',
			static function ( $can_access, $user_id, $info, $access_type, $context ) {
				if ( 'public-add-form' === $context && 'add' === $access_type ) {
					return true;
				}

				return $can_access;
			},
			10,
			5
		);

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params['_pods_form_key']               = 'different-form-key';
		$params[ 'pods_field_' . $this->field ] = 'should not save';

		$this->expectExceptionMessage( 'Access denied, please refresh and try again.' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_can_access_filter_can_deny_admin() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		add_filter( 'pods_api_process_form_can_access', '__return_false' );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params[ 'pods_field_' . $this->field ] = 'should not save';

		$this->expectExceptionMessage( 'Access denied, please refresh and try again.' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_can_access_filter_can_allow_denied_user() {
		$this->restrict_form_modes( [ 'add', 'edit' ] );

		$this->set_current_user_with_role( 'subscriber' );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		add_filter( 'pods_api_process_form_can_access', '__return_true' );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params[ 'pods_field_' . $this->field ] = 'filter allowed value';

		$id = $this->api->process_form( $params );

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );

		$pod->fetch( $id );

		$this->assertEquals( 'filter allowed value', $pod->field( $this->field ) );
	}

	public function test_process_form_allows_edit_when_unrestricted_for_subscriber() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$item_id = $this->api->save_pod_item( [
			'pod'  => $this->pod,
			'data' => [
				$this->field => 'original value',
			],
		] );

		$this->assertIsInt( $item_id );
		$this->assertGreaterThan( 0, $item_id );

		$this->unrestrict_dynamic_features();

		$pod = pods( $this->pod, $item_id );

		$this->set_current_user_with_role( 'subscriber' );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params[ 'pods_field_' . $this->field ] = 'unrestricted edit value';

		$id = $this->api->process_form( $params );

		$this->assertSame( $item_id, $id );

		$pod->fetch( $item_id );

		$this->assertEquals( 'unrestricted edit value', $pod->field( $this->field ) );
	}

	public function test_process_form_allows_anonymous_add_when_unrestricted() {
		wp_set_current_user( 0 );

		add_filter( 'pods_session_id', static function () {
			return 'testsession';
		} );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params[ 'pods_field_' . $this->field ] = 'anonymous add value';

		$id = $this->api->process_form( $params );

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );

		$pod->fetch( $id );

		$this->assertEquals( 'anonymous add value', $pod->field( $this->field ) );
	}

	public function test_process_form_denies_anonymous_add_when_restricted() {
		$this->restrict_form_modes( [ 'add', 'edit' ] );

		wp_set_current_user( 0 );

		add_filter( 'pods_session_id', static function () {
			return 'testsession';
		} );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params[ 'pods_field_' . $this->field ] = 'should not save';

		$this->expectExceptionMessage( 'Access denied, please refresh and try again.' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_uses_passed_obj_matching_pod() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params[ 'pods_field_' . $this->field ] = 'passed obj value';

		$id = $this->api->process_form( $params, $pod );

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );

		$pod->fetch( $id );

		$this->assertEquals( 'passed obj value', $pod->field( $this->field ) );
	}

	public function test_process_form_denies_author_changing_post_author_to_another_user() {
		$author_id = wp_insert_user( [
			'user_login' => 'test_author_pa_' . wp_generate_password( 6, false ),
			'user_email' => 'test_author_pa_' . wp_generate_password( 6, false ) . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'author',
		] );

		$this->assertIsInt( $author_id );

		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$item_id = $this->api->save_pod_item( [
			'pod'  => $this->pod,
			'data' => [
				'post_author' => $author_id,
				$this->field  => 'author owned',
			],
		] );

		$this->assertIsInt( $item_id );
		$this->assertGreaterThan( 0, $item_id );

		$pod->fetch( $item_id );

		wp_set_current_user( $author_id );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
			'post_author',
		] );

		$params[ 'pods_field_' . $this->field ] = 'author owned';
		$params['pods_field_post_author']       = '1';

		$this->expectExceptionMessage( 'cannot be changed, you do not have access to this post' );
		$this->expectException( Exception::class );

		$this->api->process_form( $params );
	}

	public function test_process_form_allows_author_keeping_own_post_author() {
		$author_id = wp_insert_user( [
			'user_login' => 'test_author_keep_' . wp_generate_password( 6, false ),
			'user_email' => 'test_author_keep_' . wp_generate_password( 6, false ) . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'author',
		] );

		$this->assertIsInt( $author_id );

		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$item_id = $this->api->save_pod_item( [
			'pod'  => $this->pod,
			'data' => [
				'post_author' => $author_id,
				$this->field  => 'author owned keep',
			],
		] );

		$this->assertIsInt( $item_id );
		$this->assertGreaterThan( 0, $item_id );

		$pod->fetch( $item_id );

		wp_set_current_user( $author_id );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
			'post_author',
		] );

		$params[ 'pods_field_' . $this->field ] = 'author owned keep updated';
		$params['pods_field_post_author']       = (string) $author_id;

		$id = $this->api->process_form( $params );

		$this->assertSame( $item_id, $id );
		$this->assertSame( $author_id, (int) get_post_field( 'post_author', $item_id ) );
	}

	public function test_process_form_denies_post_status_even_with_forged_wpml_action() {
		$this->unrestrict_dynamic_features();

		$subscriber_id = $this->set_current_user_with_role( 'subscriber' );

		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$item_id = $this->api->save_pod_item( [
			'pod'  => $this->pod,
			'data' => [
				'post_author' => $subscriber_id,
				'post_status' => 'draft',
				$this->field  => 'draft item',
			],
		] );

		$this->assertIsInt( $item_id );
		$this->assertGreaterThan( 0, $item_id );

		$pod->fetch( $item_id );

		wp_set_current_user( $subscriber_id );

		$_POST['action'] = 'wpml_save_job_ajax';

		$params = $this->create_base_form_params( $pod, [
			$this->field,
			'post_status',
		] );

		$params[ 'pods_field_' . $this->field ] = 'draft item';
		$params['pods_field_post_status']       = 'publish';

		$this->expectExceptionMessage( 'cannot be changed, you do not have access to this post' );
		$this->expectException( Exception::class );

		try {
			$this->api->process_form( $params );
		} finally {
			unset( $_POST['action'] );
		}
	}

	public function test_process_form_edit_preserves_omitted_bound_fields() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$item_id = $this->api->save_pod_item( [
			'pod'  => $this->pod,
			'data' => [
				$this->field  => 'keep me',
				$this->field2 => 'do not clear me',
			],
		] );

		$this->assertIsInt( $item_id );
		$this->assertGreaterThan( 0, $item_id );

		$pod->fetch( $item_id );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
			$this->field2,
		] );

		// Only submit one of the nonce-listed fields.
		$params[ 'pods_field_' . $this->field ] = 'updated keep me';

		$id = $this->api->process_form( $params );

		$this->assertSame( $item_id, $id );

		$pod->fetch( $item_id );

		$this->assertEquals( 'updated keep me', $pod->field( $this->field ) );
		$this->assertEquals( 'do not clear me', $pod->field( $this->field2 ) );
	}

	public function test_process_form_edit_clears_explicitly_submitted_empty_field() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$item_id = $this->api->save_pod_item( [
			'pod'  => $this->pod,
			'data' => [
				$this->field  => 'keep me',
				$this->field2 => 'clear me',
			],
		] );

		$this->assertIsInt( $item_id );
		$this->assertGreaterThan( 0, $item_id );

		$pod->fetch( $item_id );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
			$this->field2,
		] );

		$params[ 'pods_field_' . $this->field ]  = 'keep me';
		$params[ 'pods_field_' . $this->field2 ] = '';

		$id = $this->api->process_form( $params );

		$this->assertSame( $item_id, $id );

		$pod->fetch( $item_id );

		$this->assertEquals( 'keep me', $pod->field( $this->field ) );
		$this->assertSame( '', (string) $pod->field( $this->field2 ) );
	}

	/**
	 * Browsers do not submit unchecked checkboxes, so on edit a Yes/No checkbox field that is in the
	 * form but missing from the submission was unchecked and must be saved as 0.
	 *
	 * @see https://github.com/pods-framework/pods/issues/7699
	 */
	public function test_process_form_edit_saves_omitted_boolean_checkbox_as_unchecked() {
		wp_set_current_user( 1 );

		$fields = [
			'test_bool_checkbox' => [ 'boolean_format_type' => 'checkbox' ],
			'test_bool_radio'    => [ 'boolean_format_type' => 'radio' ],
			'test_bool_readonly' => [ 'boolean_format_type' => 'checkbox', 'read_only' => 1 ],
		];

		foreach ( $fields as $name => $args ) {
			$this->api->save_field( array_merge( [
				'pod_id'   => $this->pod_id,
				'group_id' => $this->group_id,
				'name'     => $name,
				'label'    => $name,
				'type'     => 'boolean',
			], $args ) );
		}

		$this->register_content_types();

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$item_id = $this->api->save_pod_item( [
			'pod'  => $this->pod,
			'data' => [
				$this->field         => 'keep me',
				'test_bool_checkbox' => 1,
				'test_bool_radio'    => 1,
				'test_bool_readonly' => 1,
			],
		] );

		$pod->fetch( $item_id );

		$params = $this->create_base_form_params( $pod, array_merge( [ $this->field, $this->field2 ], array_keys( $fields ) ) );

		// The user unchecked the checkbox: the browser sends every other field but not that one.
		$params[ 'pods_field_' . $this->field ] = 'keep me';

		$id = $this->api->process_form( $params );

		$this->assertSame( $item_id, $id );

		$pod->fetch( $item_id );

		$this->assertEquals( 0, (int) $pod->field( 'test_bool_checkbox' ) );

		// Radio/dropdown formats always submit 0 or 1, and read-only fields cannot be changed, so these keep their value.
		$this->assertEquals( 1, (int) $pod->field( 'test_bool_radio' ) );
		$this->assertEquals( 1, (int) $pod->field( 'test_bool_readonly' ) );
		$this->assertEquals( 'keep me', $pod->field( $this->field ) );
	}

	/**
	 * Cleared multi-checkbox relationship fields also send no value, so on edit they must clear.
	 *
	 * @see https://github.com/pods-framework/pods/issues/7699
	 */
	public function test_process_form_edit_clears_omitted_pick_multi_checkbox() {
		wp_set_current_user( 1 );

		$this->api->save_field( [
			'pod_id'            => $this->pod_id,
			'group_id'          => $this->group_id,
			'name'              => 'test_pick_checkbox',
			'label'             => 'test_pick_checkbox',
			'type'              => 'pick',
			'pick_object'       => 'custom-simple',
			'pick_custom'       => "red|Red\ngreen|Green\nblue|Blue\n",
			'pick_format_type'  => 'multi',
			'pick_format_multi' => 'checkbox',
		] );

		$this->register_content_types();

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$item_id = $this->api->save_pod_item( [
			'pod'  => $this->pod,
			'data' => [
				$this->field         => 'keep me',
				'test_pick_checkbox' => [ 'red', 'green' ],
			],
		] );

		$pod->fetch( $item_id );

		$this->assertEquals( [ 'red', 'green' ], array_values( (array) $pod->raw( 'test_pick_checkbox' ) ) );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
			'test_pick_checkbox',
		] );

		// All checkboxes were unchecked, so the browser sends no pods_field_test_pick_checkbox key.
		$params[ 'pods_field_' . $this->field ] = 'keep me';

		$id = $this->api->process_form( $params );

		$this->assertSame( $item_id, $id );

		$pod->fetch( $item_id );

		$cleared = $pod->raw( 'test_pick_checkbox' );

		$this->assertTrue( empty( $cleared ), 'Cleared multi-checkbox pick field should save empty.' );
		$this->assertEquals( 'keep me', $pod->field( $this->field ) );
	}

	/**
	 * Cleared file fields also send no value, so on edit they must clear.
	 *
	 * @see https://github.com/pods-framework/pods/issues/7699
	 */
	public function test_process_form_edit_clears_omitted_file_field() {
		wp_set_current_user( 1 );

		$this->api->save_field( [
			'pod_id'           => $this->pod_id,
			'group_id'         => $this->group_id,
			'name'             => 'test_file_field',
			'label'            => 'test_file_field',
			'type'             => 'file',
			'file_format_type' => 'multi',
		] );

		$this->register_content_types();

		$attachment_id = $this->factory()->attachment->create();

		$this->assertIsInt( $attachment_id );
		$this->assertGreaterThan( 0, $attachment_id );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$item_id = $this->api->save_pod_item( [
			'pod'  => $this->pod,
			'data' => [
				$this->field      => 'keep me',
				'test_file_field' => $attachment_id,
			],
		] );

		$pod->fetch( $item_id );

		$this->assertNotEmpty( $pod->raw( 'test_file_field' ) );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
			'test_file_field',
		] );

		// All files were removed, so the browser sends no pods_field_test_file_field key.
		$params[ 'pods_field_' . $this->field ] = 'keep me';

		$id = $this->api->process_form( $params );

		$this->assertSame( $item_id, $id );

		$pod->fetch( $item_id );

		$cleared = $pod->raw( 'test_file_field' );

		$this->assertTrue( empty( $cleared ), 'Cleared file field should save empty.' );
		$this->assertEquals( 'keep me', $pod->field( $this->field ) );
	}

	public function test_process_form_add_still_initializes_absent_bound_fields() {
		wp_set_current_user( 1 );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
			$this->field2,
		] );

		$params[ 'pods_field_' . $this->field ] = 'only this field';

		$id = $this->api->process_form( $params );

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );

		$pod->fetch( $id );

		$this->assertEquals( 'only this field', $pod->field( $this->field ) );
		$this->assertSame( '', (string) $pod->field( $this->field2 ) );
	}

	public function test_process_form_create_ignores_bare_post_for_restricted_field_not_in_form() {
		$restricted_field = 'test_admin_only_field';

		$this->api->save_field( [
			'pod_id'     => $this->pod_id,
			'group_id'   => $this->group_id,
			'name'       => $restricted_field,
			'label'      => 'Admin only field',
			'admin_only' => 1,
		] );

		$this->register_content_types();

		$this->set_current_user_with_role( 'subscriber' );

		/** @var Pods $pod */
		$pod = pods( $this->pod );

		$params = $this->create_base_form_params( $pod, [
			$this->field,
		] );

		$params[ 'pods_field_' . $this->field ] = 'allowed create value';

		$_POST[ $restricted_field ] = 'injected restricted value';

		$id = $this->api->process_form( $params );

		unset( $_POST[ $restricted_field ] );

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );

		$pod->fetch( $id );

		$this->assertEquals( 'allowed create value', $pod->field( $this->field ) );
		$this->assertSame( '', (string) $pod->field( $restricted_field ) );
	}

	public function test_save_pod_item_create_ignores_bare_post_for_restricted_field_absent_from_data() {
		$restricted_field = 'test_admin_only_save_field';

		$this->api->save_field( [
			'pod_id'     => $this->pod_id,
			'group_id'   => $this->group_id,
			'name'       => $restricted_field,
			'label'      => 'Admin only save field',
			'admin_only' => 1,
		] );

		$this->register_content_types();

		$this->set_current_user_with_role( 'subscriber' );

		$_POST[ $restricted_field ] = 'injected via save path';

		$id = $this->api->save_pod_item( [
			'pod'  => $this->pod,
			'data' => [
				$this->field => 'explicit save value',
			],
		] );

		unset( $_POST[ $restricted_field ] );

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );

		/** @var Pods $pod */
		$pod = pods( $this->pod, $id );

		$this->assertEquals( 'explicit save value', $pod->field( $this->field ) );
		$this->assertSame( '', (string) $pod->field( $restricted_field ) );
	}
}
