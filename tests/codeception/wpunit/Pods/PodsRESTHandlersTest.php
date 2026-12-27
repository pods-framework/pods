<?php

namespace Pods_Unit_Tests\Pods;

use Pods;
use Pods\Whatsit\Pod;
use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsRESTHandlers;

/**
 * @group  pods-rest
 * @covers PodsRESTHandlers
 */
class PodsRESTHandlersTest extends Pods_UnitTestCase {

	/**
	 * @var string
	 */
	protected $pod_name = 'test_pods_rest';

	/**
	 * @var int
	 */
	protected $pod_id = 0;

	/**
	 * @var int
	 */
	protected $pod_item_id = 0;

	/**
	 * @var Pod
	 */
	protected $pod;

	/**
	 * @var string
	 */
	protected $full_read_pod_name = 'test_pods_rest_read';

	/**
	 * @var int
	 */
	protected $full_read_pod_id = 0;

	/**
	 * @var int
	 */
	protected $full_read_pod_item_id = 0;

	/**
	 * @var Pod
	 */
	protected $full_read_pod;

	/**
	 * @var string
	 */
	protected $full_write_pod_name = 'test_pods_rest_write';

	/**
	 * @var int
	 */
	protected $full_write_pod_id = 0;

	/**
	 * @var int
	 */
	protected $full_write_pod_item_id = 0;

	/**
	 * @var Pod
	 */
	protected $full_write_pod;

	public function setUp(): void {
		parent::setUp();

		$api = pods_api();

		/////////////////////////
		// Basic pod
		/////////////////////////

		$this->pod_id = $api->save_pod( [
			'type'                   => 'post_type',
			'storage'                => 'meta',
			'public'                 => 1,
			'supports_custom_fields' => 1,
			'rest_enable'            => 1,
			'name'                   => $this->pod_name,
		] );

		$this->save_test_fields( $this->pod_id );
		$this->pod_item_id = $this->save_test_item( $this->pod_name );

		$this->pod = $api->load_pod( [
			'id' => $this->pod_id,
		] );

		/////////////////////////
		// Full REST read pod
		/////////////////////////

		$this->full_read_pod_id = $api->save_pod( [
			'type'                   => 'post_type',
			'storage'                => 'meta',
			'public'                 => 1,
			'supports_custom_fields' => 1,
			'rest_enable'            => 1,
			'name'                   => $this->full_read_pod_name,
		] );

		$this->save_test_fields( $this->full_read_pod_id );
		$this->full_read_pod_item_id = $this->save_test_item( $this->full_read_pod_name );

		$this->full_read_pod = $api->load_pod( [
			'id' => $this->full_read_pod_id,
		] );

		/////////////////////////
		// Full REST write pod
		/////////////////////////

		$this->full_write_pod_id = $api->save_pod( [
			'type'                   => 'post_type',
			'storage'                => 'meta',
			'public'                 => 1,
			'supports_custom_fields' => 1,
			'rest_enable'            => 1,
			'name'                   => $this->full_write_pod_name,
		] );

		$this->save_test_fields( $this->full_write_pod_id );
		$this->full_write_pod_item_id = $this->save_test_item( $this->full_write_pod_name );

		$this->full_write_pod = $api->load_pod( [
			'id' => $this->full_write_pod_id,
		] );
	}

	protected function save_test_fields( $pod_id ) {
		$api = pods_api();

		$api->save_field( [
			'pod_id' => $pod_id,
			'name'   => 'non_rest_number',
			'type'   => 'number',
		] );

		$api->save_field( [
			'pod_id'    => $pod_id,
			'name'      => 'read_rest_number',
			'type'      => 'number',
			'rest_read' => 1,
		] );

		$api->save_field( [
			'pod_id'           => $pod_id,
			'name'             => 'read_access_rest_number',
			'type'             => 'number',
			'rest_read'        => 1,
			'rest_read_access' => 1,
		] );

		$api->save_field( [
			'pod_id'     => $pod_id,
			'name'       => 'write_rest_number',
			'type'       => 'number',
			'rest_write' => 1,
		] );
	}

	protected function save_test_item( $pod_name ) {
		$api = pods_api();

		return $api->save_pod_item( [
			'pod'                     => $pod_name,
			'post_title'              => 'Test item for ' . $pod_name,
			'post_status'             => 'publish',
			'non_rest_number'         => 111,
			'read_rest_number'        => 222,
			'read_access_rest_number' => 333,
			'write_rest_number'       => 444,
		] );
	}

	public function tearDown(): void {
		$this->pod_item_id            = null;
		$this->pod_id                 = null;
		$this->pod                    = null;
		$this->full_read_pod_item_id  = null;
		$this->full_read_pod_id       = null;
		$this->full_read_pod          = null;
		$this->full_write_pod_item_id = null;
		$this->full_write_pod_id      = null;
		$this->full_write_pod         = null;

		// Reset current user and REST auth cache.
		global $current_user;

		$current_user = null;

		wp_set_current_user( 0 );
		pods_static_cache_clear( 'is_rest_authenticated', \PodsRESTFields::class );

		parent::tearDown();
	}

	public function test_get_pods_object() {
		$pods_object = PodsRESTHandlers::get_pods_object( $this->pod_name, $this->pod_item_id );

		$this->assertInstanceOf( Pods::class, $pods_object );
		$this->assertEquals( $this->pod_name, $pods_object->pod );
		$this->assertEquals( $this->pod_item_id, $pods_object->id );
	}

	public function test_get_pods_object_with_non_pod() {
		$pods_object = PodsRESTHandlers::get_pods_object( 'non_existent_pod', $this->pod_item_id );

		$this->assertFalse( $pods_object );
	}

	public function test_get_pods_object_with_non_item() {
		$pods_object = PodsRESTHandlers::get_pods_object( $this->pod_name, 0 );

		$this->assertFalse( $pods_object );
	}

	/**
	 * When no related fields pass REST allowlisting, the related item is omitted
	 * instead of falling through to export_pod_item()'s empty-means-all behavior.
	 */
	public function test_get_handler_related_array_omits_item_when_no_fields_allowed() {
		$setup = $this->create_related_array_fixture( [
			'include_rest_read_field' => false,
			'separate_related_pod'    => true,
		] );

		$value = PodsRESTHandlers::get_handler(
			[
				'type' => $setup['parent_pod_name'],
				'id'   => $setup['parent_item_id'],
			],
			'related_items',
			new \WP_REST_Request( 'GET' ),
			'post'
		);

		$this->assertSame( [], $value );
	}

	/**
	 * Related array responses must exclude fields that are not enabled for REST reads.
	 */
	public function test_get_handler_related_array_excludes_fields_without_rest_read() {
		$setup = $this->create_related_array_fixture( [
			'include_rest_read_field' => true,
			'separate_related_pod'    => true,
		] );

		$value = PodsRESTHandlers::get_handler(
			[
				'type' => $setup['parent_pod_name'],
				'id'   => $setup['parent_item_id'],
			],
			'related_items',
			new \WP_REST_Request( 'GET' ),
			'post'
		);

		$this->assertIsArray( $value );
		$this->assertCount( 1, $value );
		$this->assertArrayHasKey( 'read_rest_number', $value[0] );
		$this->assertSame( 222, (int) $value[0]['read_rest_number'] );
		$this->assertArrayNotHasKey( 'non_rest_number', $value[0] );
		$this->assertArrayNotHasKey( 'write_rest_number', $value[0] );
	}

	/**
	 * Allowed REST-readable related fields are still exported in the array response.
	 */
	public function test_get_handler_related_array_includes_allowed_rest_fields() {
		$setup = $this->create_related_array_fixture( [
			'include_rest_read_field' => true,
			'separate_related_pod'    => true,
		] );

		$value = PodsRESTHandlers::get_handler(
			[
				'type' => $setup['parent_pod_name'],
				'id'   => $setup['parent_item_id'],
			],
			'related_items',
			new \WP_REST_Request( 'GET' ),
			'post'
		);

		$this->assertIsArray( $value );
		$this->assertNotEmpty( $value );
		$this->assertSame( 222, (int) $value[0]['read_rest_number'] );
	}

	/**
	 * Password-protected related items must not expand for anonymous callers.
	 */
	public function test_get_handler_related_array_omits_password_protected_target() {
		$setup = $this->create_related_array_fixture( [
			'include_rest_read_field' => true,
			'separate_related_pod'    => true,
			'post_password'          => 'secretpass',
		] );

		$value = PodsRESTHandlers::get_handler(
			[
				'type' => $setup['parent_pod_name'],
				'id'   => $setup['parent_item_id'],
			],
			'related_items',
			new \WP_REST_Request( 'GET' ),
			'post'
		);

		$this->assertSame( [], $value );
	}

	/**
	 * Fields requiring authenticated REST access are excluded for anonymous callers.
	 */
	public function test_get_handler_related_array_excludes_rest_read_access_while_logged_out() {
		$setup = $this->create_related_array_fixture( [
			'include_rest_read_field'        => true,
			'include_rest_read_access_field' => true,
			'separate_related_pod'           => true,
		] );

		$value = PodsRESTHandlers::get_handler(
			[
				'type' => $setup['parent_pod_name'],
				'id'   => $setup['parent_item_id'],
			],
			'related_items',
			new \WP_REST_Request( 'GET' ),
			'post'
		);

		$this->assertIsArray( $value );
		$this->assertCount( 1, $value );
		$this->assertArrayHasKey( 'read_rest_number', $value[0] );
		$this->assertArrayNotHasKey( 'read_access_rest_number', $value[0] );
	}

	/**
	 * Fields requiring authenticated REST access are included for logged-in callers.
	 */
	public function test_get_handler_related_array_includes_rest_read_access_while_logged_in() {
		$setup = $this->create_related_array_fixture( [
			'include_rest_read_field'        => true,
			'include_rest_read_access_field' => true,
			'separate_related_pod'           => true,
		] );

		pods_static_cache_clear( 'is_rest_authenticated', \PodsRESTFields::class );
		wp_set_current_user( 1 );

		$value = PodsRESTHandlers::get_handler(
			[
				'type' => $setup['parent_pod_name'],
				'id'   => $setup['parent_item_id'],
			],
			'related_items',
			new \WP_REST_Request( 'GET' ),
			'post'
		);

		$this->assertIsArray( $value );
		$this->assertCount( 1, $value );
		$this->assertArrayHasKey( 'read_rest_number', $value[0] );
		$this->assertArrayHasKey( 'read_access_rest_number', $value[0] );
		$this->assertSame( 333, (int) $value[0]['read_access_rest_number'] );
	}

	/**
	 * Pod-level read_all_access must not expand all fields to anonymous callers.
	 */
	public function test_get_handler_related_array_respects_read_all_access_while_logged_out() {
		$setup = $this->create_related_array_fixture( [
			'separate_related_pod' => true,
			'read_all'             => true,
			'read_all_access'      => true,
		] );

		$value = PodsRESTHandlers::get_handler(
			[
				'type' => $setup['parent_pod_name'],
				'id'   => $setup['parent_item_id'],
			],
			'related_items',
			new \WP_REST_Request( 'GET' ),
			'post'
		);

		$this->assertSame( [], $value );
	}

	/**
	 * Object fields without REST read must not appear in relationship array expansion.
	 */
	public function test_get_handler_related_array_excludes_object_fields_without_rest_read() {
		$setup = $this->create_related_array_fixture( [
			'include_rest_read_field' => true,
			'separate_related_pod'    => true,
			'post_content'           => 'Secret related content',
		] );

		$value = PodsRESTHandlers::get_handler(
			[
				'type' => $setup['parent_pod_name'],
				'id'   => $setup['parent_item_id'],
			],
			'related_items',
			new \WP_REST_Request( 'GET' ),
			'post'
		);

		$this->assertIsArray( $value );
		$this->assertCount( 1, $value );
		$this->assertArrayHasKey( 'read_rest_number', $value[0] );
		$this->assertArrayNotHasKey( 'post_content', $value[0] );
		$this->assertArrayNotHasKey( 'post_title', $value[0] );
	}

	/**
	 * Nested relationship expansion at depth 2 must not leak object fields without REST read.
	 */
	public function test_get_handler_related_array_depth_two_excludes_nested_object_fields() {
		$setup = $this->create_nested_related_array_fixture();

		$value = PodsRESTHandlers::get_handler(
			[
				'type' => $setup['parent_pod_name'],
				'id'   => $setup['parent_item_id'],
			],
			'related_items',
			new \WP_REST_Request( 'GET' ),
			'post'
		);

		$this->assertIsArray( $value );
		$this->assertCount( 1, $value );
		$this->assertArrayHasKey( 'read_rest_number', $value[0] );
		$this->assertArrayHasKey( 'nested_items', $value[0] );
		$this->assertIsArray( $value[0]['nested_items'] );

		$nested_items = array_values( $value[0]['nested_items'] );

		$this->assertCount( 1, $nested_items );
		$this->assertArrayHasKey( 'nested_rest_number', $nested_items[0] );
		$this->assertArrayNotHasKey( 'post_content', $nested_items[0] );
		$this->assertArrayNotHasKey( 'post_title', $nested_items[0] );
	}

	/**
	 * Field-list filters cannot force disallowed fields into relationship array responses.
	 */
	public function test_get_handler_related_array_scrubs_fields_injected_by_field_list_filter() {
		$setup = $this->create_related_array_fixture( [
			'include_rest_read_field' => true,
			'separate_related_pod'    => true,
			'post_content'            => 'Secret related content',
		] );

		$filter = static function ( $related_fields ) {
			$related_fields[] = 'post_content';
			$related_fields[] = 'non_rest_number';

			return $related_fields;
		};

		add_filter( 'pods_rest_api_fields_for_relationship_response', $filter );

		try {
			$value = PodsRESTHandlers::get_handler(
				[
					'type' => $setup['parent_pod_name'],
					'id'   => $setup['parent_item_id'],
				],
				'related_items',
				new \WP_REST_Request( 'GET' ),
				'post'
			);
		} finally {
			remove_filter( 'pods_rest_api_fields_for_relationship_response', $filter );
		}

		$this->assertIsArray( $value );
		$this->assertCount( 1, $value );
		$this->assertArrayHasKey( 'read_rest_number', $value[0] );
		$this->assertArrayNotHasKey( 'post_content', $value[0] );
		$this->assertArrayNotHasKey( 'non_rest_number', $value[0] );
	}

	/**
	 * Export hooks cannot reintroduce disallowed keys into relationship array responses.
	 */
	public function test_get_handler_related_array_scrubs_keys_injected_by_export_hook() {
		$setup = $this->create_related_array_fixture( [
			'include_rest_read_field' => true,
			'separate_related_pod'    => true,
			'post_content'            => 'Secret related content',
		] );

		$filter = static function ( $data ) {
			if ( is_array( $data ) ) {
				$data['post_content']   = 'Reinjected secret content';
				$data['non_rest_number'] = 999;
			}

			return $data;
		};

		add_filter( 'pods_api_export_pod_item', $filter );

		try {
			$value = PodsRESTHandlers::get_handler(
				[
					'type' => $setup['parent_pod_name'],
					'id'   => $setup['parent_item_id'],
				],
				'related_items',
				new \WP_REST_Request( 'GET' ),
				'post'
			);
		} finally {
			remove_filter( 'pods_api_export_pod_item', $filter );
		}

		$this->assertIsArray( $value );
		$this->assertCount( 1, $value );
		$this->assertArrayHasKey( 'read_rest_number', $value[0] );
		$this->assertArrayNotHasKey( 'post_content', $value[0] );
		$this->assertArrayNotHasKey( 'non_rest_number', $value[0] );
	}

	/**
	 * Nested export_pod_item_level hooks cannot reintroduce disallowed object fields.
	 */
	public function test_get_handler_related_array_scrubs_keys_injected_by_export_pod_item_level_hook() {
		$setup = $this->create_nested_related_array_fixture();

		$filter = static function ( $data ) {
			if ( is_array( $data ) ) {
				$data['post_content'] = 'Reinjected nested secret content';
			}

			return $data;
		};

		add_filter( 'pods_api_export_pod_item_level', $filter );

		try {
			$value = PodsRESTHandlers::get_handler(
				[
					'type' => $setup['parent_pod_name'],
					'id'   => $setup['parent_item_id'],
				],
				'related_items',
				new \WP_REST_Request( 'GET' ),
				'post'
			);
		} finally {
			remove_filter( 'pods_api_export_pod_item_level', $filter );
		}

		$this->assertIsArray( $value );
		$this->assertCount( 1, $value );
		$this->assertArrayHasKey( 'nested_items', $value[0] );
		$this->assertIsArray( $value[0]['nested_items'] );

		$nested_items = array_values( $value[0]['nested_items'] );

		$this->assertCount( 1, $nested_items );
		$this->assertArrayHasKey( 'nested_rest_number', $nested_items[0] );
		$this->assertArrayNotHasKey( 'post_content', $nested_items[0] );
	}

	/**
	 * Create parent/related pods with a pick field using array REST output.
	 *
	 * @param array $args {
	 *     @type bool   $include_rest_read_field        Whether the related pod has a rest_read field.
	 *     @type bool   $include_rest_read_access_field Whether the related pod has a rest_read_access field.
	 *     @type bool   $separate_related_pod           Whether related items live on a separate pod
	 *                                                  (needed so the pick field itself is not exported).
	 *     @type bool   $read_all                       Whether the related pod enables read_all.
	 *     @type bool   $read_all_access                Whether the related pod requires auth for read_all.
	 *     @type string $post_password                  Optional password for the related item.
	 *     @type string $post_content                   Optional post_content for the related item.
	 *     @type int    $rest_pick_depth                Depth for the parent pick field (default 1).
	 * }
	 *
	 * @return array{
	 *     parent_pod_name: string,
	 *     parent_item_id: int,
	 *     related_item_id: int,
	 *     related_pod_name: string
	 * }
	 */
	protected function create_related_array_fixture( array $args = [] ) {
		$include_rest_read_field        = ! empty( $args['include_rest_read_field'] );
		$include_rest_read_access_field = ! empty( $args['include_rest_read_access_field'] );
		$separate_related_pod           = ! empty( $args['separate_related_pod'] );
		$read_all                       = ! empty( $args['read_all'] );
		$read_all_access                = ! empty( $args['read_all_access'] );
		$post_password                  = isset( $args['post_password'] ) ? (string) $args['post_password'] : '';
		$post_content                   = isset( $args['post_content'] ) ? (string) $args['post_content'] : '';
		$rest_pick_depth                = isset( $args['rest_pick_depth'] ) ? (int) $args['rest_pick_depth'] : 1;
		$api                            = pods_api();
		/*
		 * Post type names must be <= 20 characters. Keep these short so
		 * save_pod can register them successfully in tests.
		 */
		$suffix           = substr( uniqid( '', false ), -6 );
		$parent_pod_name  = 'trp_' . $suffix;
		$related_pod_name = $separate_related_pod ? 'trr_' . $suffix : $parent_pod_name;

		$related_pod_params = [
			'type'                   => 'post_type',
			'storage'                => 'meta',
			'public'                 => 1,
			'supports_custom_fields' => 1,
			'rest_enable'            => 1,
			'name'                   => $related_pod_name,
		];

		if ( $read_all ) {
			$related_pod_params['read_all'] = 1;
		}

		if ( $read_all_access ) {
			$related_pod_params['read_all_access'] = 1;
		}

		$related_pod_id = $api->save_pod( $related_pod_params );

		$api->save_field( [
			'pod_id' => $related_pod_id,
			'name'   => 'non_rest_number',
			'type'   => 'number',
		] );

		$api->save_field( [
			'pod_id'     => $related_pod_id,
			'name'       => 'write_rest_number',
			'type'       => 'number',
			'rest_write' => 1,
		] );

		if ( $include_rest_read_field ) {
			$api->save_field( [
				'pod_id'    => $related_pod_id,
				'name'      => 'read_rest_number',
				'type'      => 'number',
				'rest_read' => 1,
			] );
		}

		if ( $include_rest_read_access_field ) {
			$api->save_field( [
				'pod_id'           => $related_pod_id,
				'name'             => 'read_access_rest_number',
				'type'             => 'number',
				'rest_read'        => 1,
				'rest_read_access' => 1,
			] );
		}

		if ( $separate_related_pod ) {
			$parent_pod_id = $api->save_pod( [
				'type'                   => 'post_type',
				'storage'                => 'meta',
				'public'                 => 1,
				'supports_custom_fields' => 1,
				'rest_enable'            => 1,
				'name'                   => $parent_pod_name,
			] );
		} else {
			$parent_pod_id = $related_pod_id;
		}

		$api->save_field( [
			'pod_id'             => $parent_pod_id,
			'name'               => 'related_items',
			'type'               => 'pick',
			'pick_object'        => 'post_type',
			'pick_val'           => $related_pod_name,
			'pick_format_type'   => 'single',
			'rest_read'          => 1,
			'rest_pick_response' => 'array',
			'rest_pick_depth'    => $rest_pick_depth,
		] );

		$related_pod = pods( $related_pod_name );
		$parent_pod  = pods( $parent_pod_name );

		$related_item_params = [
			'post_title'        => 'Related item for ' . $related_pod_name,
			'post_status'       => 'publish',
			'non_rest_number'   => 111,
			'write_rest_number' => 444,
		];

		if ( '' !== $post_content ) {
			$related_item_params['post_content'] = $post_content;
		}

		if ( $include_rest_read_field ) {
			$related_item_params['read_rest_number'] = 222;
		}

		if ( $include_rest_read_access_field ) {
			$related_item_params['read_access_rest_number'] = 333;
		}

		if ( '' !== $post_password ) {
			$related_item_params['post_password'] = $post_password;
		}

		$related_item_id = $related_pod->add( $related_item_params );

		if ( '' !== $post_password ) {
			clean_post_cache( $related_item_id );
		}

		$parent_item_id = $parent_pod->add( [
			'post_title'    => 'Parent item for ' . $parent_pod_name,
			'post_status'   => 'publish',
			'related_items' => $related_item_id,
		] );

		return [
			'parent_pod_name'  => $parent_pod_name,
			'parent_item_id'   => (int) $parent_item_id,
			'related_item_id'  => (int) $related_item_id,
			'related_pod_name' => $related_pod_name,
		];
	}

	/**
	 * Create parent → mid → nested pods for depth-2 relationship expansion tests.
	 *
	 * @return array{
	 *     parent_pod_name: string,
	 *     parent_item_id: int
	 * }
	 */
	protected function create_nested_related_array_fixture() {
		$api    = pods_api();
		$suffix = substr( uniqid( '', false ), -6 );

		$parent_pod_name = 'tnp_' . $suffix;
		$mid_pod_name    = 'tnm_' . $suffix;
		$nested_pod_name = 'tnn_' . $suffix;

		$nested_pod_id = $api->save_pod( [
			'type'                   => 'post_type',
			'storage'                => 'meta',
			'public'                 => 1,
			'supports_custom_fields' => 1,
			'rest_enable'            => 1,
			'name'                   => $nested_pod_name,
		] );

		$api->save_field( [
			'pod_id'    => $nested_pod_id,
			'name'      => 'nested_rest_number',
			'type'      => 'number',
			'rest_read' => 1,
		] );

		$mid_pod_id = $api->save_pod( [
			'type'                   => 'post_type',
			'storage'                => 'meta',
			'public'                 => 1,
			'supports_custom_fields' => 1,
			'rest_enable'            => 1,
			'name'                   => $mid_pod_name,
		] );

		$api->save_field( [
			'pod_id'    => $mid_pod_id,
			'name'      => 'read_rest_number',
			'type'      => 'number',
			'rest_read' => 1,
		] );

		$api->save_field( [
			'pod_id'             => $mid_pod_id,
			'name'               => 'nested_items',
			'type'               => 'pick',
			'pick_object'        => 'post_type',
			'pick_val'           => $nested_pod_name,
			'pick_format_type'   => 'single',
			'rest_read'          => 1,
			'rest_pick_response' => 'array',
			'rest_pick_depth'    => 1,
		] );

		$parent_pod_id = $api->save_pod( [
			'type'                   => 'post_type',
			'storage'                => 'meta',
			'public'                 => 1,
			'supports_custom_fields' => 1,
			'rest_enable'            => 1,
			'name'                   => $parent_pod_name,
		] );

		$api->save_field( [
			'pod_id'             => $parent_pod_id,
			'name'               => 'related_items',
			'type'               => 'pick',
			'pick_object'        => 'post_type',
			'pick_val'           => $mid_pod_name,
			'pick_format_type'   => 'single',
			'rest_read'          => 1,
			'rest_pick_response' => 'array',
			'rest_pick_depth'    => 2,
		] );

		$nested_pod = pods( $nested_pod_name );
		$mid_pod    = pods( $mid_pod_name );
		$parent_pod = pods( $parent_pod_name );

		$nested_item_id = $nested_pod->add( [
			'post_title'         => 'Nested item for ' . $nested_pod_name,
			'post_content'       => 'Nested secret content',
			'post_status'        => 'publish',
			'nested_rest_number' => 555,
		] );

		$mid_item_id = $mid_pod->add( [
			'post_title'       => 'Mid item for ' . $mid_pod_name,
			'post_status'      => 'publish',
			'read_rest_number' => 222,
			'nested_items'     => $nested_item_id,
		] );

		$parent_item_id = $parent_pod->add( [
			'post_title'    => 'Parent item for ' . $parent_pod_name,
			'post_status'   => 'publish',
			'related_items' => $mid_item_id,
		] );

		return [
			'parent_pod_name' => $parent_pod_name,
			'parent_item_id'  => (int) $parent_item_id,
		];
	}

	/**
	 * REST writes save a field allowed for REST write directly from the request.
	 */
	public function test_save_handler_saves_allowed_rest_write_field() {
		$fixture = $this->create_book_rest_fixture();

		try {
			wp_set_current_user( 1 );

			$book_post = get_post( $fixture['item_id'] );

			$request_path = sprintf(
				'/wp/v2/%s/%d',
				$fixture['pod_name'],
				$fixture['item_id']
			);

			$request = new \WP_REST_Request( 'POST', $request_path );
			$request->set_param( 'book_title', 'The Second Book' );

			PodsRESTHandlers::save_handler( $book_post, $request, false );

			$pod = pods( $fixture['pod_name'], $fixture['item_id'], true );

			$this->assertSame( 'The Second Book', $pod->field( 'book_title' ) );
		} finally {
			pods_api()->delete_pod( [ 'id' => $fixture['pod_id'] ] );
		}
	}

	/**
	 * REST writes leave fields without REST write access unchanged.
	 */
	public function test_save_handler_skips_fields_without_rest_write() {
		$fixture = $this->create_book_rest_fixture();

		try {
			wp_set_current_user( 1 );

			$book_post = get_post( $fixture['item_id'] );

			$request_path = sprintf(
				'/wp/v2/%s/%d',
				$fixture['pod_name'],
				$fixture['item_id']
			);

			$request = new \WP_REST_Request( 'POST', $request_path );
			$request->set_param( 'book_notes', 'Updated book notes' );

			PodsRESTHandlers::save_handler( $book_post, $request, false );

			$pod = pods( $fixture['pod_name'], $fixture['item_id'], true );

			$this->assertSame( 'First book notes', $pod->field( 'book_notes' ) );
		} finally {
			pods_api()->delete_pod( [ 'id' => $fixture['pod_id'] ] );
		}
	}

	/**
	 * Create a book pod for REST save handler tests.
	 *
	 * @return array{
	 *     pod_id: int,
	 *     pod_name: string,
	 *     item_id: int
	 * }
	 */
	protected function create_book_rest_fixture() {
		$api      = pods_api();
		$suffix   = substr( uniqid( '', false ), -6 );
		$pod_name = sprintf(
			'book_rest_%s',
			$suffix
		);

		$pod_id = $api->save_pod( [
			'type'                   => 'post_type',
			'storage'                => 'meta',
			'public'                 => 1,
			'supports_custom_fields' => 1,
			'rest_enable'            => 1,
			'name'                   => $pod_name,
			'label'                  => sprintf(
				'Book REST %s',
				$suffix
			),
		] );

		$api->save_field( [
			'pod_id'     => $pod_id,
			'name'       => 'book_title',
			'type'       => 'text',
			'rest_write' => 1,
		] );

		$api->save_field( [
			'pod_id' => $pod_id,
			'name'   => 'book_notes',
			'type'   => 'paragraph',
		] );

		$api->cache_flush_pods();

		$book_pod = pods( $pod_name );

		$item_id = $book_pod->add( [
			'post_title'  => 'Book Item for REST Save',
			'post_status' => 'publish',
			'book_title'  => 'The First Book',
			'book_notes'  => 'First book notes',
		] );

		return [
			'pod_id'   => (int) $pod_id,
			'pod_name' => $pod_name,
			'item_id'  => (int) $item_id,
		];
	}

	private function sut(): PodsRESTHandlers {
		return new PodsRESTHandlers();
	}

}
