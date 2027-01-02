<?php

namespace Pods_Unit_Tests\functions\Access;

use Pods_Unit_Tests\Pods_UnitTestCase;

/**
 * @group pods
 * @group pods-functions
 * @group pods-functions-access
 */
class AjaxParamsTest extends Pods_UnitTestCase {

	public function tearDown(): void {
		$_POST = [];

		parent::tearDown();
	}

	public function test_pods_unprefix_ajax_params_unprefixes_normal_keys() {
		$params = pods_unprefix_ajax_params( [
			'action'       => 'pods_admin',
			'_podsfix_pod'  => 'my_pod',
			'_podsfix_id'   => '12',
			'_podsfix_name' => 'test',
		] );

		$this->assertSame( 'pods_admin', $params['action'] );
		$this->assertSame( 'my_pod', $params['pod'] );
		$this->assertSame( '12', $params['id'] );
		$this->assertSame( 'test', $params['name'] );
		$this->assertArrayNotHasKey( '_podsfix_pod', $params );
	}

	public function test_pods_unprefix_ajax_params_does_not_overwrite_existing_keys() {
		$params = pods_unprefix_ajax_params( [
			'action'         => 'pods_admin',
			'method'         => 'process_form',
			'do'             => 'save',
			'pod'            => 'existing_pod',
			'_podsfix_action' => 'wpml_save_job_ajax',
			'_podsfix_method' => 'evil',
			'_podsfix_do'     => 'delete',
			'_podsfix_pod'    => 'my_pod',
		] );

		$this->assertSame( 'pods_admin', $params['action'] );
		$this->assertSame( 'process_form', $params['method'] );
		$this->assertSame( 'save', $params['do'] );
		$this->assertSame( 'existing_pod', $params['pod'] );
	}

	public function test_pods_unprefix_ajax_params_fills_missing_keys_from_prefixed() {
		$params = pods_unprefix_ajax_params( [
			'_podsfix_action' => 'pods_admin',
			'_podsfix_method' => 'process_form',
			'_podsfix_do'     => 'save',
			'_podsfix_pod'    => 'my_pod',
		] );

		$this->assertSame( 'pods_admin', $params['action'] );
		$this->assertSame( 'process_form', $params['method'] );
		$this->assertSame( 'save', $params['do'] );
		$this->assertSame( 'my_pod', $params['pod'] );
		$this->assertArrayNotHasKey( '_podsfix_action', $params );
		$this->assertArrayNotHasKey( '_podsfix_method', $params );
		$this->assertArrayNotHasKey( '_podsfix_do', $params );
		$this->assertArrayNotHasKey( '_podsfix_pod', $params );
	}

	public function test_pods_unprefix_ajax_params_does_not_recreate_pods_prefixed_keys() {
		$params = pods_unprefix_ajax_params( [
			'action'              => 'pods_admin',
			'_podsfix__pods_id'    => '1',
			'_podsfix__pods_nonce' => 'abc',
			'_podsfix_ok'          => 'yes',
		] );

		$this->assertArrayNotHasKey( '_pods_id', $params );
		$this->assertArrayNotHasKey( '_pods_nonce', $params );
		$this->assertSame( 'yes', $params['ok'] );
	}

	public function test_pods_unprefix_ajax_params_mirror_post_does_not_overwrite_existing_keys() {
		$_POST = [
			'action'         => 'pods_admin',
			'method'         => 'process_form',
			'_podsfix_action' => 'wpml_save_job_ajax',
			'_podsfix_method' => 'evil',
			'_podsfix_pod'    => 'my_pod',
		];

		$params = pods_unprefix_ajax_params( pods_unslash( (array) $_POST ), true );

		$this->assertSame( 'pods_admin', $_POST['action'] );
		$this->assertSame( 'pods_admin', $params['action'] );
		$this->assertSame( 'process_form', $_POST['method'] );
		$this->assertSame( 'process_form', $params['method'] );
		$this->assertSame( 'my_pod', $_POST['pod'] );
		$this->assertSame( 'my_pod', $params['pod'] );
		$this->assertArrayHasKey( '_podsfix_action', $_POST );
		$this->assertArrayHasKey( '_podsfix_method', $_POST );
	}

	public function test_pods_unprefix_ajax_params_mirror_post_fills_missing_keys() {
		$_POST = [
			'_podsfix_action' => 'pods_admin',
			'_podsfix_method' => 'process_form',
			'_podsfix_pod'    => 'my_pod',
		];

		$params = pods_unprefix_ajax_params( pods_unslash( (array) $_POST ), true );

		$this->assertSame( 'pods_admin', $_POST['action'] );
		$this->assertSame( 'pods_admin', $params['action'] );
		$this->assertSame( 'process_form', $_POST['method'] );
		$this->assertSame( 'process_form', $params['method'] );
		$this->assertSame( 'my_pod', $_POST['pod'] );
		$this->assertSame( 'my_pod', $params['pod'] );
	}

	public function test_pods_access_user_privileged_field_names_includes_role_fields() {
		$names = pods_access_user_privileged_field_names();

		$this->assertContains( 'role', $names );
		$this->assertContains( 'roles', $names );
		$this->assertContains( 'capabilities', $names );
		$this->assertContains( 'allcaps', $names );
	}

	public function test_pods_access_is_user_privileged_field_matches_allowlist_and_meta_keys() {
		$this->assertTrue( pods_access_is_user_privileged_field( 'role' ) );
		$this->assertTrue( pods_access_is_user_privileged_field( 'capabilities' ) );
		$this->assertTrue( pods_access_is_user_privileged_field( 'wp_capabilities' ) );
		$this->assertTrue( pods_access_is_user_privileged_field( 'wp_2_capabilities' ) );
		$this->assertTrue( pods_access_is_user_privileged_field( 'wp_user_level' ) );
		$this->assertFalse( pods_access_is_user_privileged_field( 'nickname_extra' ) );
	}
}
