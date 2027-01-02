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

	/**
	 * Non-SELECT sql overrides are denied even when from is empty.
	 *
	 * @covers PodsData::select
	 */
	public function test_select_rejects_non_select_sql_when_from_empty() {
		global $wpdb;

		$data = new PodsData( $this->pod_name );

		$blogname_before = get_option( 'blogname' );

		$results = $data->select( [
			'sql' => 'UPDATE ' . $wpdb->options . ' SET option_value = "pods-sql-should-not-run" WHERE option_name = "blogname"',
		] );

		$this->assertSame( [], $results );
		$this->assertSame( $blogname_before, get_option( 'blogname' ) );
	}

	/**
	 * SELECT sql overrides are still allowed when from is empty (only non-SELECT is forced).
	 *
	 * @covers PodsData::select
	 */
	public function test_select_allows_select_sql_when_from_empty() {
		global $wpdb;

		$data = new PodsData( $this->pod_name );

		$results = $data->select( [
			'sql' => 'SELECT ID FROM ' . $wpdb->posts . ' WHERE ID = ' . (int) $this->item_id,
		] );

		$this->assertNotSame( [], $results );
	}

	/**
	 * bypass_fragment_checks skips the forced non-SELECT denial for sql overrides.
	 *
	 * @covers PodsData::select
	 */
	public function test_select_bypass_fragment_checks_skips_non_select_sql_validation() {
		global $wpdb;

		$data = new PodsData( $this->pod_name );

		$option_name = 'pods_test_sql_bypass_' . wp_generate_password( 8, false );

		add_option( $option_name, 'before' );

		$data->select( [
			'sql'                    => $wpdb->prepare(
				'UPDATE ' . $wpdb->options . ' SET option_value = %s WHERE option_name = %s',
				'after',
				$option_name
			),
			'bypass_fragment_checks' => true,
		] );

		// Raw SQL won't clear the options cache.
		wp_cache_delete( $option_name, 'options' );
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'notoptions', 'options' );

		$this->assertSame( 'after', get_option( $option_name ) );

		delete_option( $option_name );
	}

	/**
	 * Sensitive relation columns are rejected for dynamic embeds before a users join is useful.
	 *
	 * @covers PodsData::select
	 */
	public function test_select_rejects_sensitive_user_relation_where_for_dynamic_embed() {
		$data = new PodsData( $this->pod_name );

		$results = $data->select( [
			'from'  => 'dynamic-embed',
			'where' => 'post_author.user_pass LIKE \'%$\'',
		] );

		$this->assertSame( [], $results );
	}

	/**
	 * user_registered is not in the sensitive-column denylist, but dynamic embeds still
	 * refuse non-allowlisted user leaf traversals so the users table is not joined.
	 *
	 * @covers PodsData::select
	 * @covers PodsData::traverse_recurse
	 */
	public function test_select_rejects_non_allowlisted_user_relation_leaf_for_dynamic_embed() {
		$author_id = self::factory()->user->create( [
			'role'      => 'author',
			'user_pass' => 'hayyyyyy',
		] );

		$item_id = self::factory()->post->create( [
			'post_type'   => $this->pod_name,
			'post_status' => 'publish',
			'post_title'  => 'User relation leaf post',
			'post_author' => $author_id,
		] );

		$data = new PodsData( $this->pod_name );

		$blocked = $data->select( [
			'from'  => 'dynamic-embed',
			'where' => 'post_author.user_registered IS NOT NULL',
		] );

		$this->assertSame( [], $blocked );

		$allowed = $data->select( [
			'from'   => 'dynamic-embed',
			// Alias t.ID so a users join cannot overwrite the post identity column.
			'select' => '`t`.`ID` AS `id`',
			'where'  => 'post_author.ID = ' . (int) $author_id,
		] );

		$this->assertNotSame( [], $allowed );
		$this->assertTrue( $this->pods_data_results_contain_id( $allowed, $item_id ) );
	}

	/**
	 * Safe author leaf filters remain available for pick/get_object_data callers too.
	 *
	 * @covers PodsData::select
	 */
	public function test_select_allows_allowlisted_user_relation_leaf_for_pick_get_object_data() {
		$author_id = self::factory()->user->create( [
			'role'      => 'author',
			'user_pass' => 'hayyyyyy',
		] );

		$item_id = self::factory()->post->create( [
			'post_type'   => $this->pod_name,
			'post_status' => 'publish',
			'post_title'  => 'Pick object data author post',
			'post_author' => $author_id,
		] );

		$data = new PodsData( $this->pod_name );

		$results = $data->select( [
			'from'    => 'pick/get_object_data',
			// Alias t.ID so a users join cannot overwrite the post identity column.
			'select'  => '`t`.`ID` AS `id`',
			'where'   => 'post_author.ID = ' . (int) $author_id,
			'orderby' => 'post_author.display_name',
		] );

		$this->assertNotSame( [], $results );
		$this->assertTrue( $this->pods_data_results_contain_id( $results, $item_id ) );
	}

	/**
	 * @param array|mixed $results Result rows from PodsData::select().
	 * @param int         $item_id Expected item ID.
	 *
	 * @return bool
	 */
	private function pods_data_results_contain_id( $results, int $item_id ): bool {
		foreach ( (array) $results as $row ) {
			// Prefer `id` (t.ID alias); bare `ID` can be the joined user ID.
			$row_id = (int) pods_v( 'id', $row, pods_v( 'ID', $row, 0 ) );

			if ( $item_id === $row_id ) {
				return true;
			}
		}

		return false;
	}
}
