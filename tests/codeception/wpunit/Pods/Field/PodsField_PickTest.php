<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_Pick;

/**
 * @group              pods-field
 * @coversDefaultClass PodsField_Pick
 */
class PodsField_PickTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_Pick
	 */
	private $field;

	public $defaultOptions = [
		'pick_format_type'              => 'single',
		'pick_format_single'            => 'dropdown',
		'pick_format_multi'             => 'checkbox',
		'pick_display_format_multi'     => 'default',
		'pick_display_format_separator' => ', ',
	];

	public function setUp(): void {
		$this->field = new PodsField_Pick();

		parent::setUp();
	}

	public function tearDown(): void {
		unset( $this->field );

		parent::tearDown();
	}

	/**
	 * Single values.
	 */
	public function test_format_defaults() {
		$options = $this->defaultOptions;

		$value = [
			'item1',
		];

		$expected = 'item1';

		$this->assertEquals( $expected, $this->field->display( $value, null, $options ) );
	}

	/**
	 * Multiple values and display formats.
	 */
	public function test_display_format_multi_simple() {
		$options                     = $this->defaultOptions;
		$options['pick_format_type'] = 'multi';

		$value = [
			'item1',
			'item2',
			'item3',
		];

		$expected = 'item1, item2, and item3';

		$this->assertEquals( $expected, $this->field->display( $value, null, $options ) );

		// no_serial display format.
		$options['pick_display_format_multi'] = 'non_serial';

		$expected = 'item1, item2 and item3';

		$this->assertEquals( $expected, $this->field->display( $value, null, $options ) );

		// custom display format.
		$options['pick_display_format_multi'] = 'custom';

		$expected = 'item1, item2, item3';

		$this->assertEquals( $expected, $this->field->display( $value, null, $options ) );

		// custom display format separator.
		$options['pick_display_format_multi']     = 'custom';
		$options['pick_display_format_separator'] = ' | ';

		$expected = 'item1 | item2 | item3';

		$this->assertEquals( $expected, $this->field->display( $value, null, $options ) );

		// List display format.

		$options['pick_display_format_multi'] = 'ul';

		$expected = '<ul><li>item1</li><li>item2</li><li>item3</li></ul>';

		$this->assertEquals( $expected, $this->field->display( $value, null, $options ) );

		// Line break display format.

		$options['pick_display_format_multi'] = 'br';

		$expected = 'item1<br />item2<br />item3';

		$this->assertEquals( $expected, $this->field->display( $value, null, $options ) );
	}

	/**
	 * @todo Cover display tests with actual relationship values.
	 */
	public function test_display_format_multi_relationship() {
		$this->markTestSkipped( 'not yet implemented' );
	}

	/**
	 * @covers ::admin_ajax_relationship
	 */
	public function test_admin_ajax_relationship_denies_subscriber_without_form_access() {
		$api = pods_api();

		$pod_name = 'test_pick_ajax_pod';
		$pod_id   = $api->save_pod( [
			'type'    => 'post_type',
			'storage' => 'meta',
			'name'    => $pod_name,
			'public'  => 1,
		] );

		$this->assertIsInt( $pod_id );

		$api->save_field( [
			'pod_id'             => $pod_id,
			'name'               => 'related_post',
			'type'               => 'pick',
			'pick_object'        => 'post_type',
			'pick_val'           => 'post',
			'pick_format_type'   => 'single',
			'pick_format_single' => 'autocomplete',
		] );

		pods_init()->setup_content_types( true );

		wp_set_current_user( 1 );

		$item_id = pods( $pod_name )->add( [
			'name'        => 'Admin owned relationship target',
			'post_status' => 'publish',
			'post_author' => 1,
		] );

		$this->assertIsInt( $item_id );

		$subscriber_id = $this->factory()->user->create( [ 'role' => 'subscriber' ] );
		wp_set_current_user( $subscriber_id );

		$field_name = 'related_post';
		$uri_hash   = wp_hash( '/test-relationship-form/' );
		$id         = (int) $item_id;
		$uid        = 'user_' . $subscriber_id;

		$nonce_name = 'pods_relationship:' . json_encode( [
			'pod_name'   => $pod_name,
			'field_name' => $field_name,
			'uid'        => $uid,
			'uri_hash'   => $uri_hash,
			'id'         => $id,
		] );

		$_POST = [
			'action'     => 'pods_relationship',
			'_wpnonce'   => wp_create_nonce( $nonce_name ),
			'pod_name'   => $pod_name,
			'field_name' => $field_name,
			'uri_hash'   => $uri_hash,
			'id'         => $id,
			'query'      => 'test',
		];

		$this->expectException( \Exception::class );
		$this->expectExceptionMessage( 'Unauthorized request' );

		$this->field->admin_ajax_relationship();
	}

	/**
	 * @covers ::get_object_data
	 */
	public function test_get_object_data_ajax_excludes_private_statuses_without_capability() {
		$api = pods_api();

		$pod_name = 'test_pick_status_pod';
		$pod_id   = $api->save_pod( [
			'type'    => 'post_type',
			'storage' => 'meta',
			'name'    => $pod_name,
			'public'  => 1,
		] );

		$this->assertIsInt( $pod_id );

		$api->save_field( [
			'pod_id'             => $pod_id,
			'name'               => 'related_posts',
			'type'               => 'pick',
			'pick_object'        => 'post_type',
			'pick_val'           => $pod_name,
			'pick_format_type'   => 'single',
			'pick_format_single' => 'autocomplete',
			'pick_post_status'   => [ 'publish', 'private', 'draft' ],
		] );

		pods_init()->setup_content_types( true );

		$pod = pods( $pod_name );

		wp_set_current_user( 1 );

		$private_id = $pod->add( [
			'post_title'  => 'Secret Private Title XYZ',
			'post_status' => 'private',
		] );
		$publish_id = $pod->add( [
			'post_title'  => 'Secret Public Title XYZ',
			'post_status' => 'publish',
		] );

		$this->assertIsInt( $private_id );
		$this->assertIsInt( $publish_id );

		$subscriber_id = $this->factory()->user->create( [ 'role' => 'subscriber' ] );
		wp_set_current_user( $subscriber_id );

		$items = $this->field->get_object_data( [
			'name'        => 'related_posts',
			'value'       => null,
			'options'     => $pod->fields()['related_posts'],
			'pod'         => $pod->pod_data,
			'id'          => 0,
			'context'     => 'admin_ajax_relationship',
			'data_params' => (object) [
				'query' => 'Secret',
			],
			'page'        => 1,
			'limit'       => 30,
		] );

		$ids = [];

		foreach ( (array) $items as $item ) {
			if ( is_array( $item ) && isset( $item['id'] ) ) {
				$ids[] = (int) $item['id'];
			}
		}

		$this->assertContains( $publish_id, $ids );
		$this->assertNotContains( $private_id, $ids );
	}

	/**
	 * Editors with edit_posts must still receive relationship options when the field
	 * is set to Any Status. Without fragment_info on select(), the multi-status WHERE
	 * generated for editors is rejected and the list is empty.
	 *
	 * @covers ::get_object_data
	 */
	public function test_get_object_data_allows_any_status_list_for_editor() {
		$api = pods_api();

		$pod_name = 'test_pick_editor_status';
		$pod_id   = $api->save_pod( [
			'type'    => 'post_type',
			'storage' => 'meta',
			'name'    => $pod_name,
			'public'  => 1,
		] );

		$this->assertIsInt( $pod_id );

		$api->save_field( [
			'pod_id'             => $pod_id,
			'name'               => 'related_posts',
			'type'               => 'pick',
			'pick_object'        => 'post_type',
			'pick_val'           => $pod_name,
			'pick_format_type'   => 'multi',
			'pick_format_multi'  => 'list',
			'pick_post_status'   => [ '_pods_any' ],
		] );

		pods_init()->setup_content_types( true );

		$pod = pods( $pod_name );

		wp_set_current_user( 1 );

		$draft_id   = $pod->add( [
			'post_title'  => 'Editor Draft Title XYZ',
			'post_status' => 'draft',
		] );
		$publish_id = $pod->add( [
			'post_title'  => 'Editor Public Title XYZ',
			'post_status' => 'publish',
		] );

		$this->assertIsInt( $draft_id );
		$this->assertIsInt( $publish_id );

		$editor_id = $this->factory()->user->create( [ 'role' => 'editor' ] );
		wp_set_current_user( $editor_id );

		$items = $this->field->get_object_data( [
			'name'        => 'related_posts',
			'value'       => [ $draft_id, $publish_id ],
			'options'     => $pod->fields()['related_posts'],
			'pod'         => $pod->pod_data,
			'id'          => 0,
			'context'     => 'input',
			'data_params' => (object) [],
			'page'        => 1,
			'limit'       => 30,
		] );

		$ids = [];

		foreach ( (array) $items as $item ) {
			if ( is_array( $item ) && isset( $item['id'] ) ) {
				$ids[] = (int) $item['id'];
			}
		}

		$this->assertNotEmpty( $ids );
		$this->assertContains( $publish_id, $ids );
		$this->assertContains( $draft_id, $ids );
	}

}
