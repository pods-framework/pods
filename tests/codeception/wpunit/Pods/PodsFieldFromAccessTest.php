<?php

namespace Pods_Unit_Tests\Pods;

use Pods;
use Pods_Unit_Tests\Pods_UnitTestCase;
use WP_Post;

/**
 * Coverage for Pods::field() access gating that only applies when params->from is dynamic-embed.
 *
 * PodsData still bleeps sensitive values at fetch/select time for callers without display rights.
 * The Pods::field() `from` checks gate an additional early return and related-object bleeping used
 * by dynamic embeds (shortcodes / blocks), without applying that extra gate to normal PHP API use.
 *
 * @group  pods
 * @covers Pods
 */
class PodsFieldFromAccessTest extends Pods_UnitTestCase {

	/**
	 * @var string
	 */
	protected $post_pod_name = 'tst_from_access';

	/**
	 * @var int
	 */
	protected $post_pod_id = 0;

	/**
	 * @var int
	 */
	protected $user_pod_id = 0;

	/**
	 * @var string
	 */
	protected $user_email = '';

	/**
	 * @var string
	 */
	protected $user_login = '';

	/**
	 * @var string
	 */
	protected $post_password = 'secret-pass';

	/**
	 * @var int
	 */
	protected $user_id = 0;

	/**
	 * @var int
	 */
	protected $other_user_id = 0;

	/**
	 * @var int
	 */
	protected $post_id = 0;

	/**
	 * @var int
	 */
	protected $related_post_id = 0;

	public function setUp(): void {
		parent::setUp();

		$api = pods_api();

		$this->user_pod_id = $api->save_pod( [
			'storage' => 'meta',
			'type'    => 'user',
			'name'    => 'user',
		] );

		$this->assertIsInt( $this->user_pod_id );

		$this->post_pod_id = $api->save_pod( [
			'type'    => 'post_type',
			'storage' => 'meta',
			'name'    => $this->post_pod_name,
			'public'  => 1,
		] );

		$this->assertIsInt( $this->post_pod_id );

		$user_field_id = $api->save_field( [
			'pod_id'             => $this->post_pod_id,
			'name'               => 'related_user',
			'type'               => 'pick',
			'pick_object'        => 'user',
			'pick_format_type'   => 'single',
			'pick_format_single' => 'dropdown',
		] );

		$this->assertIsInt( $user_field_id );

		$post_field_id = $api->save_field( [
			'pod_id'             => $this->post_pod_id,
			'name'               => 'related_post',
			'type'               => 'pick',
			'pick_object'        => 'post_type',
			'pick_val'           => $this->post_pod_name,
			'pick_format_type'   => 'single',
			'pick_format_single' => 'dropdown',
		] );

		$this->assertIsInt( $post_field_id );

		pods_init()->setup_content_types( true );

		$suffix           = wp_generate_password( 6, false );
		$this->user_login = 'from_access_' . $suffix;
		$this->user_email = 'from_access_' . $suffix . '@test.local';

		$this->user_id = wp_insert_user( [
			'user_login' => $this->user_login,
			'user_email' => $this->user_email,
			'user_pass'  => 'hayyyyyy',
			'role'       => 'subscriber',
		] );

		$this->assertIsInt( $this->user_id );

		$this->other_user_id = wp_insert_user( [
			'user_login' => 'from_other_' . $suffix,
			'user_email' => 'from_other_' . $suffix . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'subscriber',
		] );

		$this->assertIsInt( $this->other_user_id );

		$pod = pods( $this->post_pod_name );

		$this->related_post_id = $pod->add( [
			'post_title'    => 'Related Passworded Post',
			'post_status'   => 'publish',
			'post_password' => $this->post_password,
		] );

		$this->assertIsInt( $this->related_post_id );

		$this->post_id = $pod->add( [
			'post_title'   => 'From Access Parent',
			'post_status'  => 'publish',
			'related_user' => $this->user_id,
			'related_post' => $this->related_post_id,
		] );

		$this->assertIsInt( $this->post_id );
	}

	public function tearDown(): void {
		wp_set_current_user( 0 );

		$this->post_pod_id     = 0;
		$this->user_pod_id     = 0;
		$this->user_id         = 0;
		$this->other_user_id   = 0;
		$this->post_id         = 0;
		$this->related_post_id = 0;

		parent::tearDown();
	}

	/**
	 * PodsData still masks sensitive user fields for anonymous callers outside embeds.
	 */
	public function test_field_still_bleeps_sensitive_user_data_via_pods_data_for_anonymous() {
		wp_set_current_user( 0 );

		$pod         = pods( 'user', $this->user_id );
		$placeholder = pods_access_bleep_placeholder();

		$this->assertInstanceOf( Pods::class, $pod );
		$this->assertSame( $placeholder, $pod->field( 'user_email' ) );
		$this->assertSame( $placeholder, $pod->field( 'user_login' ) );
	}

	/**
	 * Dynamic embeds also mask sensitive user fields for users without display rights.
	 */
	public function test_field_bleeps_sensitive_user_data_for_dynamic_embed_anonymous() {
		wp_set_current_user( 0 );

		$pod         = pods( 'user', $this->user_id );
		$placeholder = pods_access_bleep_placeholder();

		$this->assertSame(
			$placeholder,
			$pod->field(
				'user_email',
				[
					'from' => 'dynamic-embed',
				]
			)
		);
		$this->assertSame(
			$placeholder,
			$pod->display(
				'user_login',
				[
					'from' => 'dynamic-embed',
				]
			)
		);
	}

	/**
	 * Admins retain sensitive user fields in dynamic embeds.
	 */
	public function test_field_returns_sensitive_user_data_for_dynamic_embed_admin() {
		wp_set_current_user( 1 );

		$pod = pods( 'user', $this->user_id );

		$this->assertSame(
			$this->user_email,
			$pod->field(
				'user_email',
				[
					'from' => 'dynamic-embed',
				]
			)
		);
	}

	/**
	 * Users can still read their own sensitive fields from dynamic embeds.
	 */
	public function test_field_returns_own_sensitive_user_data_for_dynamic_embed() {
		wp_set_current_user( $this->user_id );

		$pod = pods( 'user', $this->user_id );

		$this->assertSame(
			$this->user_email,
			$pod->field(
				'user_email',
				[
					'from' => 'dynamic-embed',
				]
			)
		);
	}

	/**
	 * Dynamic embeds short-circuit sensitive related traversal before a related user ID is known,
	 * so even the related user themselves get the placeholder for related_user.user_email.
	 */
	public function test_related_sensitive_user_field_bleeps_for_dynamic_embed_even_for_own_user() {
		wp_set_current_user( $this->user_id );

		$pod         = pods( $this->post_pod_name, $this->post_id );
		$placeholder = pods_access_bleep_placeholder();

		$this->assertSame(
			$placeholder,
			$pod->field(
				'related_user.user_email',
				[
					'from' => 'dynamic-embed',
				]
			)
		);
	}

	/**
	 * Related user objects still expose the current user's own email outside dynamic embeds.
	 */
	public function test_related_user_objects_return_own_email_without_from() {
		wp_set_current_user( $this->user_id );

		$pod  = pods( $this->post_pod_name, $this->post_id );
		$user = $pod->field(
			'related_user',
			[
				'output' => 'objects',
			]
		);

		$this->assertIsObject( $user );
		$this->assertSame( $this->user_email, $user->user_email );
	}

	/**
	 * Non-dynamic-embed from values do not trigger related-object bleeping.
	 */
	public function test_related_user_objects_are_not_bleeped_for_non_dynamic_embed_from() {
		wp_set_current_user( 0 );

		$pod  = pods( $this->post_pod_name, $this->post_id );
		$user = $pod->field(
			'related_user',
			[
				'output' => 'objects',
				'from'   => 'process_form_rest_api',
			]
		);

		$this->assertIsObject( $user );
		$this->assertSame( $this->user_email, $user->user_email );
		$this->assertSame( $this->user_login, $user->user_login );
	}

	/**
	 * Related user objects are not bleeped outside dynamic embeds.
	 */
	public function test_related_user_objects_are_not_bleeped_without_from() {
		wp_set_current_user( 0 );

		$pod  = pods( $this->post_pod_name, $this->post_id );
		$user = $pod->field(
			'related_user',
			[
				'output' => 'objects',
			]
		);

		$this->assertIsObject( $user );
		$this->assertSame( $this->user_email, $user->user_email );
		$this->assertSame( $this->user_login, $user->user_login );
	}

	/**
	 * Related user objects are bleeped for dynamic embeds without display rights.
	 */
	public function test_related_user_objects_are_bleeped_for_dynamic_embed() {
		wp_set_current_user( 0 );

		$pod         = pods( $this->post_pod_name, $this->post_id );
		$placeholder = pods_access_bleep_placeholder();
		$user        = $pod->field(
			'related_user',
			[
				'output' => 'objects',
				'from'   => 'dynamic-embed',
			]
		);

		$this->assertIsObject( $user );
		$this->assertSame( $placeholder, $user->user_email );
		$this->assertSame( $placeholder, $user->user_login );
	}

	/**
	 * Related user objects keep sensitive fields for admins even in dynamic embeds.
	 */
	public function test_related_user_objects_are_not_bleeped_for_dynamic_embed_admin() {
		wp_set_current_user( 1 );

		$pod  = pods( $this->post_pod_name, $this->post_id );
		$user = $pod->field(
			'related_user',
			[
				'output' => 'objects',
				'from'   => 'dynamic-embed',
			]
		);

		$this->assertIsObject( $user );
		$this->assertSame( $this->user_email, $user->user_email );
		$this->assertSame( $this->user_login, $user->user_login );
	}

	/**
	 * Related post objects keep post_password outside dynamic embeds.
	 */
	public function test_related_post_objects_are_not_bleeped_without_from() {
		wp_set_current_user( 0 );

		$pod  = pods( $this->post_pod_name, $this->post_id );
		$post = $pod->field(
			'related_post',
			[
				'output' => 'objects',
			]
		);

		$this->assertInstanceOf( WP_Post::class, $post );
		$this->assertSame( $this->post_password, $post->post_password );
	}

	/**
	 * Related post objects bleep post_password for dynamic embeds.
	 */
	public function test_related_post_objects_are_bleeped_for_dynamic_embed() {
		wp_set_current_user( 0 );

		$pod         = pods( $this->post_pod_name, $this->post_id );
		$placeholder = pods_access_bleep_placeholder();
		$post        = $pod->field(
			'related_post',
			[
				'output' => 'objects',
				'from'   => 'dynamic-embed',
			]
		);

		$this->assertInstanceOf( WP_Post::class, $post );
		$this->assertSame( $placeholder, $post->post_password );
	}

	/**
	 * Related user array output remains masked by PodsData for anonymous callers.
	 */
	public function test_related_user_array_output_is_bleeped_via_pods_data_for_anonymous() {
		wp_set_current_user( 0 );

		$pod         = pods( $this->post_pod_name, $this->post_id );
		$placeholder = pods_access_bleep_placeholder();

		$user_without_from = $pod->field( 'related_user' );
		$user_with_from    = $pod->field(
			'related_user',
			[
				'from' => 'dynamic-embed',
			]
		);

		$this->assertIsArray( $user_without_from );
		$this->assertIsArray( $user_with_from );
		$this->assertSame( $placeholder, $user_without_from['user_email'] );
		$this->assertSame( $placeholder, $user_without_from['user_login'] );
		$this->assertSame( $placeholder, $user_with_from['user_email'] );
		$this->assertSame( $placeholder, $user_with_from['user_login'] );
	}

	/**
	 * Another subscriber cannot read a different user's email through related traversal.
	 */
	public function test_related_sensitive_user_field_bleeps_other_user_without_from() {
		wp_set_current_user( $this->other_user_id );

		$pod         = pods( $this->post_pod_name, $this->post_id );
		$placeholder = pods_access_bleep_placeholder();

		$this->assertSame( $placeholder, $pod->field( 'related_user.user_email' ) );
	}
}
