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

		$pod_name = 'test_pick_ed_status';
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

		foreach ( (array) $items as $id_or_item => $item ) {
			if ( is_array( $item ) && isset( $item['id'] ) ) {
				$ids[] = (int) $item['id'];
			} elseif ( is_scalar( $item ) ) {
				$ids[] = (int) $id_or_item;
			}
		}

		$this->assertNotEmpty( $ids );
		$this->assertContains( $publish_id, $ids );
		$this->assertContains( $draft_id, $ids );
	}

	/**
	 * @covers ::display
	 */
	public function test_display_sanitizes_html_with_wp_kses_post() {
		$options                     = $this->defaultOptions;
		$options['pick_format_type'] = 'multi';

		$value = [
			'<strong>Safe</strong><script>alert(1)</script>',
			'item2',
		];

		$options['pick_display_format_multi'] = 'ul';

		$ul_result = $this->field->display( $value, null, $options );

		$this->assertSame(
			'<ul><li><strong>Safe</strong>alert(1)</li><li>item2</li></ul>',
			$ul_result
		);
		$this->assertStringNotContainsString( '<script>', $ul_result );

		$options['pick_display_format_multi'] = 'br';

		$br_result = $this->field->display( $value, null, $options );

		$this->assertSame(
			'<strong>Safe</strong>alert(1)<br />item2',
			$br_result
		);
		$this->assertStringNotContainsString( '<script>', $br_result );

		$options['pick_display_format_multi'] = 'default';

		$default_result = $this->field->display( $value, null, $options );

		$this->assertSame(
			'<strong>Safe</strong>alert(1) and item2',
			$default_result
		);
		$this->assertStringNotContainsString( '<script>', $default_result );
	}

	/**
	 * @covers PodsAPI::save_pod_item
	 */
	public function test_save_pod_item_allows_only_valid_country_values() {
		$api = pods_api();

		$pod_name = 'test_pick_country';
		$pod_id   = $api->save_pod( [
			'type'    => 'post_type',
			'storage' => 'meta',
			'name'    => $pod_name,
			'public'  => 1,
		] );

		$this->assertIsInt( $pod_id );

		$api->save_field( [
			'pod_id'             => $pod_id,
			'name'               => 'country',
			'type'               => 'pick',
			'pick_object'        => 'country',
			'pick_format_type'   => 'single',
			'pick_format_single' => 'dropdown',
		] );

		pods_init()->setup_content_types( true );

		$pod = pods( $pod_name );

		$valid_id = $pod->add( [
			'post_title'  => 'Valid country',
			'post_status' => 'publish',
			'country'     => 'US',
		] );

		$this->assertIsInt( $valid_id );
		$pod->fetch( $valid_id );
		$this->assertSame( 'US', $pod->raw( 'country' ) );

		$invalid_id = $pod->add( [
			'post_title'  => 'Invalid country',
			'post_status' => 'publish',
			'country'     => '<script>alert(1)</script>',
		] );

		$this->assertIsInt( $invalid_id );
		$pod->fetch( $invalid_id );
		$this->assertSame( '', (string) $pod->raw( 'country' ) );
	}

	/**
	 * @covers PodsAPI::save_pod_item
	 */
	public function test_save_pod_item_allows_only_valid_us_state_values() {
		$api = pods_api();

		$pod_name = 'test_pick_state';
		$pod_id   = $api->save_pod( [
			'type'    => 'post_type',
			'storage' => 'meta',
			'name'    => $pod_name,
			'public'  => 1,
		] );

		$this->assertIsInt( $pod_id );

		$api->save_field( [
			'pod_id'             => $pod_id,
			'name'               => 'state',
			'type'               => 'pick',
			'pick_object'        => 'us_state',
			'pick_format_type'   => 'single',
			'pick_format_single' => 'dropdown',
		] );

		pods_init()->setup_content_types( true );

		$pod = pods( $pod_name );

		$valid_id = $pod->add( [
			'post_title'  => 'Valid state',
			'post_status' => 'publish',
			'state'       => 'CA',
		] );

		$this->assertIsInt( $valid_id );
		$pod->fetch( $valid_id );
		$this->assertSame( 'CA', $pod->raw( 'state' ) );

		$invalid_id = $pod->add( [
			'post_title'  => 'Invalid state',
			'post_status' => 'publish',
			'state'       => '<img src=x onerror=alert(1)>',
		] );

		$this->assertIsInt( $invalid_id );
		$pod->fetch( $invalid_id );
		$this->assertSame( '', (string) $pod->raw( 'state' ) );
	}

	/**
	 * @covers PodsAPI::save_pod_item
	 */
	public function test_save_pod_item_allows_only_valid_custom_simple_values() {
		$api = pods_api();

		$pod_name = 'test_pick_custom';
		$pod_id   = $api->save_pod( [
			'type'    => 'post_type',
			'storage' => 'meta',
			'name'    => $pod_name,
			'public'  => 1,
		] );

		$this->assertIsInt( $pod_id );

		$api->save_field( [
			'pod_id'             => $pod_id,
			'name'               => 'color',
			'type'               => 'pick',
			'pick_object'        => 'custom-simple',
			'pick_custom'        => "red|Red\ngreen|Green\n",
			'pick_format_type'   => 'single',
			'pick_format_single' => 'dropdown',
		] );

		pods_init()->setup_content_types( true );

		$pod = pods( $pod_name );

		$valid_id = $pod->add( [
			'post_title'  => 'Valid color',
			'post_status' => 'publish',
			'color'       => 'red',
		] );

		$this->assertIsInt( $valid_id );
		$pod->fetch( $valid_id );
		$this->assertSame( 'red', $pod->raw( 'color' ) );

		$invalid_id = $pod->add( [
			'post_title'  => 'Invalid color',
			'post_status' => 'publish',
			'color'       => '<script>alert(1)</script>',
		] );

		$this->assertIsInt( $invalid_id );
		$pod->fetch( $invalid_id );
		$this->assertSame( '', (string) $pod->raw( 'color' ) );
	}

	/**
	 * @covers PodsAPI::save_pod_item
	 */
	public function test_save_pod_item_drops_forged_values_when_pick_object_empty() {
		$api = pods_api();

		$pod_name = 'test_pick_empty_obj';
		$pod_id   = $api->save_pod( [
			'type'    => 'post_type',
			'storage' => 'meta',
			'name'    => $pod_name,
			'public'  => 1,
		] );

		$this->assertIsInt( $pod_id );

		$api->save_field( [
			'pod_id'             => $pod_id,
			'name'               => 'choice',
			'type'               => 'pick',
			'pick_object'        => '',
			'pick_format_type'   => 'single',
			'pick_format_single' => 'dropdown',
		] );

		pods_init()->setup_content_types( true );

		$pod = pods( $pod_name );

		$invalid_id = $pod->add( [
			'post_title'  => 'Forged choice',
			'post_status' => 'publish',
			'choice'      => '<script>alert(1)</script>',
		] );

		$this->assertIsInt( $invalid_id );
		$pod->fetch( $invalid_id );
		$this->assertSame( '', (string) $pod->raw( 'choice' ) );
	}

	/**
	 * ACT table storage: valid simple values must save and update (support regression).
	 *
	 * @covers PodsAPI::save_pod_item
	 */
	public function test_act_simple_custom_relationship_can_be_changed_on_save() {
		$api = pods_api();

		$pod_name = 'test_act_pick_custom';
		$pod_id   = $api->save_pod( [
			'type'    => 'pod',
			'storage' => 'table',
			'name'    => $pod_name,
			'public'  => 1,
		] );

		$this->assertIsInt( $pod_id );

		$api->save_field( [
			'pod_id'             => $pod_id,
			'name'               => 'color',
			'type'               => 'pick',
			'pick_object'        => 'custom-simple',
			'pick_custom'        => "red|Red\ngreen|Green\nblue|Blue\n",
			'pick_format_type'   => 'single',
			'pick_format_single' => 'dropdown',
		] );

		pods_init()->setup_content_types( true );

		$pod = pods( $pod_name );

		$item_id = $pod->add( [
			'name'  => 'ACT color item',
			'color' => 'red',
		] );

		$this->assertIsInt( $item_id );
		$pod->fetch( $item_id );
		$this->assertSame( 'red', $pod->raw( 'color' ) );

		// Changing to another allowed value must persist on ACT table storage.
		$pod->save( [
			'color' => 'green',
		], null, $item_id );

		$pod->fetch( $item_id );
		$this->assertSame( 'green', $pod->raw( 'color' ) );

		// Forged values are rejected and stored empty.
		$pod->save( [
			'color' => '<script>alert(1)</script>',
		], null, $item_id );

		$pod->fetch( $item_id );
		$this->assertSame( '', (string) $pod->raw( 'color' ) );
	}

	/**
	 * ACT table storage: multi simple values persist and reject forged entries.
	 *
	 * @covers PodsAPI::save_pod_item
	 */
	public function test_act_simple_custom_multi_relationship_can_be_changed_on_save() {
		$api = pods_api();

		$pod_name = 'test_act_pick_multi';
		$pod_id   = $api->save_pod( [
			'type'    => 'pod',
			'storage' => 'table',
			'name'    => $pod_name,
			'public'  => 1,
		] );

		$this->assertIsInt( $pod_id );

		$api->save_field( [
			'pod_id'            => $pod_id,
			'name'              => 'colors',
			'type'              => 'pick',
			'pick_object'       => 'custom-simple',
			'pick_custom'       => "red|Red\ngreen|Green\nblue|Blue\n",
			'pick_format_type'  => 'multi',
			'pick_format_multi' => 'checkbox',
			'pick_limit'        => 0,
		] );

		pods_init()->setup_content_types( true );

		$pod = pods( $pod_name );

		$item_id = $pod->add( [
			'name'   => 'ACT multi colors',
			'colors' => [ 'red', 'green' ],
		] );

		$this->assertIsInt( $item_id );
		$pod->fetch( $item_id );

		$raw = $pod->raw( 'colors' );

		if ( is_string( $raw ) ) {
			$raw = json_decode( $raw, true );
		}

		$this->assertSame( [ 'red', 'green' ], array_values( (array) $raw ) );

		// Update to a different allowed set.
		$pod->save( [
			'colors' => [ 'blue', 'red' ],
		], null, $item_id );

		$pod->fetch( $item_id );

		$raw = $pod->raw( 'colors' );

		if ( is_string( $raw ) ) {
			$raw = json_decode( $raw, true );
		}

		$this->assertSame( [ 'blue', 'red' ], array_values( (array) $raw ) );

		// Mix of valid + forged keeps only allowed keys.
		$pod->save( [
			'colors' => [ 'green', '<script>alert(1)</script>', 'blue' ],
		], null, $item_id );

		$pod->fetch( $item_id );

		$raw = $pod->raw( 'colors' );

		if ( is_string( $raw ) ) {
			$raw = json_decode( $raw, true );
		}

		$this->assertSame( [ 'green', 'blue' ], array_values( (array) $raw ) );
	}

	/**
	 * ACT table storage: predefined simple lists follow the same allowlist.
	 *
	 * @covers PodsAPI::save_pod_item
	 */
	public function test_act_simple_country_relationship_can_be_changed_on_save() {
		$api = pods_api();

		$pod_name = 'test_act_pick_country';
		$pod_id   = $api->save_pod( [
			'type'    => 'pod',
			'storage' => 'table',
			'name'    => $pod_name,
			'public'  => 1,
		] );

		$this->assertIsInt( $pod_id );

		$api->save_field( [
			'pod_id'             => $pod_id,
			'name'               => 'country',
			'type'               => 'pick',
			'pick_object'        => 'country',
			'pick_format_type'   => 'single',
			'pick_format_single' => 'dropdown',
		] );

		pods_init()->setup_content_types( true );

		$pod = pods( $pod_name );

		$item_id = $pod->add( [
			'name'    => 'ACT country item',
			'country' => 'US',
		] );

		$this->assertIsInt( $item_id );
		$pod->fetch( $item_id );
		$this->assertSame( 'US', $pod->raw( 'country' ) );

		$pod->save( [
			'country' => 'CA',
		], null, $item_id );

		$pod->fetch( $item_id );
		$this->assertSame( 'CA', $pod->raw( 'country' ) );

		$pod->save( [
			'country' => 'Not A Country',
		], null, $item_id );

		$pod->fetch( $item_id );
		$this->assertSame( '', (string) $pod->raw( 'country' ) );
	}

}
