<?php

namespace Pods_Unit_Tests\Pods;

use PodsData;
use Pods_Unit_Tests\Pods_UnitTestCase;

/**
 * @group  pods
 * @covers PodsData
 */
class PodsDataTest extends Pods_UnitTestCase {

	/**
	 * @var string
	 */
	protected $pod_name = 'test_pods_data';

	/**
	 * @var int
	 */
	protected $pod_id = 0;

	/**
	 * @var int
	 */
	protected $item_id = 0;

	public function setUp(): void {
		parent::setUp();

		$api = pods_api();

		$this->pod_id = $api->save_pod( [
			'type' => 'post_type',
			'name' => $this->pod_name,
		] );

		$this->item_id = $api->save_pod_item( [
			'pod'  => $this->pod_name,
			'data' => [
				'post_title'  => 'PodsData construct item',
				'post_status' => 'publish',
			],
		] );
	}

	public function tearDown(): void {
		if ( $this->pod_name ) {
			pods_api()->delete_pod( [ 'name' => $this->pod_name ] );
		}

		$this->pod_id  = 0;
		$this->item_id = 0;

		parent::tearDown();
	}

	/**
	 * @covers PodsData::__construct
	 */
	public function test_construct_with_valid_item_id_fetches_item() {
		$data = new PodsData( $this->pod_name, $this->item_id );

		$this->assertSame( $this->item_id, (int) $data->id );
		$this->assertNotEmpty( $data->row );
		$this->assertSame( $this->item_id, (int) pods_v( $data->field_id, $data->row ) );
	}

	/**
	 * Invalid item IDs leave the row empty.
	 *
	 * @covers PodsData::__construct
	 */
	public function test_construct_with_invalid_id_leaves_row_empty() {
		$data = new \PodsData( $this->pod_name, 'not a valid id!' );

		$this->assertEmpty( $data->row );
		$this->assertNotSame( $this->item_id, (int) $data->id );

		$data = new \PodsData( $this->pod_name, '--malformed--slug--' );

		$this->assertEmpty( $data->row );
		$this->assertNotSame( $this->item_id, (int) $data->id );
	}

	/**
	 * @covers PodsData::__construct
	 */
	public function test_construct_with_valid_numeric_string_id_fetches_item() {
		$data = new PodsData( $this->pod_name, (string) $this->item_id );

		$this->assertSame( $this->item_id, (int) $data->id );
		$this->assertNotEmpty( $data->row );
	}

	/**
	 * @covers PodsData::__construct
	 * @dataProvider provide_invalid_item_ids
	 */
	public function test_construct_with_invalid_item_id_skips_fetch( $invalid_id ) {
		$data = new PodsData( $this->pod_name, $invalid_id );

		$this->assertSame( 0, $data->id );
		$this->assertEmpty( $data->row );
	}

	/**
	 * @return array<string,array{0:mixed}>
	 */
	public function provide_invalid_item_ids(): array {
		return [
			'sleep_function' => [ 'SLEEP(5)' ],
			'spaced'         => [ '1 2' ],
			'sql_like'       => [ '1;DROP' ],
			'uppercase'      => [ 'My-Slug' ],
			'underscore'     => [ 'my_item' ],
			'array'          => [ [ 'sql' => 'SELECT 1' ] ],
			'object'         => [ (object) [ 'sql' => 'SELECT 1' ] ],
		];
	}

	/**
	 * @covers PodsData::__construct
	 * @dataProvider provide_empty_item_ids
	 */
	public function test_construct_with_empty_item_id_skips_fetch( $empty_id ) {
		$data = new PodsData( $this->pod_name, $empty_id );

		$this->assertSame( 0, $data->id );
		$this->assertEmpty( $data->row );
	}

	/**
	 * @return array<string,array{0:mixed}>
	 */
	public function provide_empty_item_ids(): array {
		return [
			'null'          => [ null ],
			'empty_string'  => [ '' ],
			'int_zero'      => [ 0 ],
			'string_zero'   => [ '0' ],
		];
	}

	/**
	 * @covers PodsData::__construct
	 */
	public function test_construct_with_nonexistent_valid_id_sets_id_but_has_no_row() {
		$missing_id = $this->item_id + 999999;
		$data       = new PodsData( $this->pod_name, $missing_id );

		$this->assertSame( $missing_id, (int) $data->id );
		$this->assertEmpty( $data->row );
	}

	/**
	 * @covers PodsData::select
	 */
	public function test_select_rejects_disallowed_where_for_pick_get_object_data() {
		$data = new PodsData( $this->pod_name );

		$results = $data->select( [
			'from'  => 'pick/get_object_data',
			'where' => 'SLEEP(5)',
		] );

		$this->assertSame( [], $results );
	}

	/**
	 * @covers PodsData::select
	 */
	public function test_select_rejects_disallowed_where_for_dynamic_embed() {
		$data = new PodsData( $this->pod_name );

		$results = $data->select( [
			'from'  => 'dynamic-embed',
			'where' => 'SLEEP(5)',
		] );

		$this->assertSame( [], $results );
	}
}
