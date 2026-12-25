<?php

namespace Pods_Unit_Tests\functions\Access;

use Pods_Unit_Tests\Pods_UnitTestCase;

/**
 * @group pods
 * @group pods-functions
 * @group pods-functions-access
 */
class FormNonceTest extends Pods_UnitTestCase {

	public function setUp(): void {
		parent::setUp();

		wp_set_current_user( 1 );
	}

	public function tearDown(): void {
		wp_set_current_user( 0 );

		parent::tearDown();
	}

	public function test_form_nonce_action_keeps_repartitioned_tuples_distinct() {
		$fields = 'title,description';

		// Canonical underscore-collision pair: same flat string when joined with _.
		$minted = pods_access_form_nonce_action( 'item_suffix', 0, $fields, 'U', '1' );
		$replay = pods_access_form_nonce_action( 'item', 1, $fields, '0_U', 'suffix' );

		$this->assertNotSame( $minted, $replay );
		$this->assertStringStartsWith( 'pods_form_', $minted );
		$this->assertStringStartsWith( 'pods_form_', $replay );
	}

	public function test_form_nonce_create_and_verify_succeed_for_matching_tuple() {
		$pod    = 'test_form_pod';
		$id     = 0;
		$fields = 'name,description';
		$uri    = 'uri_hash_abc';

		$nonce = pods_access_create_form_nonce( $pod, $id, $fields, $uri );

		$this->assertNotEmpty( $nonce );
		$this->assertTrue( pods_access_verify_form_nonce( $nonce, $pod, $id, $fields, $uri ) );
	}

	public function test_form_nonce_verify_fails_when_only_pod_changes() {
		$fields = 'name,description';
		$uri    = 'uri_hash_abc';
		$nonce  = pods_access_create_form_nonce( 'item_suffix', 0, $fields, $uri );

		$this->assertFalse( pods_access_verify_form_nonce( $nonce, 'item', 0, $fields, $uri ) );
	}

	public function test_form_nonce_verify_fails_when_only_id_changes() {
		$fields = 'name,description';
		$uri    = 'uri_hash_abc';
		$nonce  = pods_access_create_form_nonce( 'item_suffix', 0, $fields, $uri );

		$this->assertFalse( pods_access_verify_form_nonce( $nonce, 'item_suffix', 1, $fields, $uri ) );
	}
}
