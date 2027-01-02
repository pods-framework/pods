<?php

namespace Pods_Unit_Tests\Pods\Whatsit;

use Pods\Whatsit\Block;
use Pods_Unit_Tests\Pods_UnitTestCase;

/**
 * @group pods
 * @group pods-blocks
 * @covers \Pods\Whatsit\Block::get_allowed_pods_context
 */
class BlockPodsContextTest extends Pods_UnitTestCase {

	/**
	 * @var Block
	 */
	protected $block;

	/**
	 * @var array
	 */
	protected $server_backup = [];

	/**
	 * @var mixed
	 */
	protected $get_backup;

	public function setUp(): void {
		parent::setUp();

		$this->block        = new Block( [
			'name'  => 'test_pods_context_block',
			'label' => 'Test podsContext Block',
		] );
		$this->server_backup = [
			'HTTP_ACCEPT' => isset( $_SERVER['HTTP_ACCEPT'] ) ? $_SERVER['HTTP_ACCEPT'] : null,
		];
		$this->get_backup    = isset( $_GET['podsContext'] ) ? $_GET['podsContext'] : null;
	}

	public function tearDown(): void {
		if ( null === $this->server_backup['HTTP_ACCEPT'] ) {
			unset( $_SERVER['HTTP_ACCEPT'] );
		} else {
			$_SERVER['HTTP_ACCEPT'] = $this->server_backup['HTTP_ACCEPT'];
		}

		if ( null === $this->get_backup ) {
			unset( $_GET['podsContext'] );
		} else {
			$_GET['podsContext'] = $this->get_backup;
		}

		wp_set_current_user( 0 );

		parent::tearDown();
	}

	protected function enable_json_rest_request() {
		$_SERVER['HTTP_ACCEPT'] = 'application/json';

		if ( ! did_action( 'rest_api_init' ) ) {
			do_action( 'rest_api_init' );
		}
	}

	public function test_get_allowed_pods_context_returns_empty_for_anonymous() {
		$this->enable_json_rest_request();

		wp_set_current_user( 0 );

		$_GET['podsContext'] = [
			'postId'   => 123,
			'postType' => 'post',
		];

		$this->assertSame( [], $this->block->get_allowed_pods_context() );
	}

	public function test_get_allowed_pods_context_returns_empty_without_json_request() {
		wp_set_current_user( 1 );

		unset( $_SERVER['HTTP_ACCEPT'] );

		$_GET['podsContext'] = [
			'postId'   => 123,
			'postType' => 'post',
		];

		$this->assertSame( [], $this->block->get_allowed_pods_context() );
	}

	public function test_get_allowed_pods_context_keeps_scalar_values_for_editor() {
		$this->enable_json_rest_request();

		wp_set_current_user( 1 );

		$post_id = $this->factory()->post->create( [
			'post_status' => 'publish',
			'post_author' => 1,
		] );

		$_GET['podsContext'] = [
			'postId'   => (string) $post_id,
			'postType' => 'post',
			'nested'   => [
				'sql' => 'SELECT 1',
			],
		];

		$this->assertSame(
			[
				'postId'   => (string) $post_id,
				'postType' => 'post',
			],
			$this->block->get_allowed_pods_context()
		);
	}

	public function test_get_allowed_pods_context_rejects_array_post_id() {
		$this->enable_json_rest_request();

		wp_set_current_user( 1 );

		$_GET['podsContext'] = [
			'postId' => [
				'sql' => 'SELECT SLEEP(0)',
			],
			'postType' => 'post',
		];

		$this->assertSame(
			[
				'postType' => 'post',
			],
			$this->block->get_allowed_pods_context()
		);
	}

	public function test_get_allowed_pods_context_requires_edit_post_for_numeric_post_id() {
		$this->enable_json_rest_request();

		$author_id = $this->factory()->user->create( [
			'role' => 'author',
		] );

		$other_author_id = $this->factory()->user->create( [
			'role' => 'author',
		] );

		$post_id = $this->factory()->post->create( [
			'post_status' => 'publish',
			'post_author' => $other_author_id,
		] );

		wp_set_current_user( $author_id );

		$_GET['podsContext'] = [
			'postId'   => $post_id,
			'postType' => 'post',
		];

		$this->assertSame( [], $this->block->get_allowed_pods_context() );
	}

}
