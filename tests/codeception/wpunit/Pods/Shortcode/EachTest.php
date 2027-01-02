<?php

namespace Pods_Unit_Tests\Pods\Shortcode;

use Pods;
use Pods_Unit_Tests\Pods_UnitTestCase;

/**
 * Class EachTest
 *
 * @group pods-shortcode
 * @group pods-shortcode-pods-each
 */
class EachTest extends Pods_UnitTestCase {

	/**
	 * @var string
	 */
	protected $pod_name = 'test_each';

	/**
	 * @var int
	 */
	protected $pod_id = 0;

	/**
	 * @var Pods
	 */
	protected $pod;

	/**
	 *
	 */
	public function setUp() : void {
		parent::setUp();

		add_filter( 'pods_is_type_public', '__return_true' );
		add_filter( 'pods_access_bypass_private_post', '__return_false' );
		add_filter( 'pods_user_can_access_object_pre_check', '__return_true' );
		add_filter( 'pods_access_can_use_dynamic_features', '__return_true' );
		add_filter( 'pods_access_can_use_dynamic_feature', '__return_true' );
		add_filter( 'pods_access_can_use_dynamic_features_unrestricted', '__return_true' );

		if ( ! shortcode_exists( 'pod_sub_template' ) ) {
			add_shortcode( 'pod_sub_template', 'frontier_do_subtemplate' );
		}

		pods_doing_template( true );

		add_shortcode( 'test_each_recurse', function ( $args, $content ) {
			return do_shortcode( $content );
		} );

		$api = pods_api();

		$this->pod_id = $api->save_pod( [
			'type'                      => 'post_type',
			'name'                      => $this->pod_name,
			'public'                    => 1,
			'publicly_queryable'        => 1,
			'dynamic_features_allow'    => 1,
			'restrict_dynamic_features' => 0,
		] );

		$params = [
			'pod_id' => $this->pod_id,
			'name'   => 'number1',
			'type'   => 'number',
		];

		$api->save_field( $params );

		$params = [
			'pod_id' => $this->pod_id,
			'name'   => 'number2',
			'type'   => 'number',
		];

		$api->save_field( $params );

		$params = [
			'pod_id'           => $this->pod_id,
			'name'             => 'images',
			'type'             => 'file',
			'file_format_type' => 'multi',
			'file_type'        => 'images',
		];

		$api->save_field( $params );

		$params = [
			'pod_id'           => $this->pod_id,
			'name'             => 'related_field',
			'type'             => 'pick',
			'pick_object'      => 'post_type',
			'pick_val'         => $this->pod_name,
			'pick_format_type' => 'multi',
		];

		$api->save_field( $params );

		$this->pod = pods( $this->pod_name );
	}

	/**
	 *
	 */
	public function tearDown() : void {
		remove_filter( 'pods_is_type_public', '__return_true' );
		remove_filter( 'pods_access_bypass_private_post', '__return_false' );
		remove_filter( 'pods_user_can_access_object_pre_check', '__return_true' );
		remove_filter( 'pods_access_can_dynamic_features', '__return_true' );
		remove_filter( 'pods_access_can_dynamic_feature', '__return_true' );
		remove_filter( 'pods_access_can_dynamic_features_unrestricted', '__return_true' );

		if ( shortcode_exists( 'pod_sub_template' ) ) {
			remove_shortcode( 'pod_sub_template' );
		}

		if ( shortcode_exists( 'test_each_recurse' ) ) {
			remove_shortcode( 'test_each_recurse' );
		}

		pods_doing_template( false );

		$this->pod_id = null;
		$this->pod    = null;

		parent::tearDown();
	}

	/**
	 *
	 */
	public function test_pseudo_shortcodes() {
		// Make sure our pseudo shortcodes are working properly
		$this->assertEquals( 'abc123', do_shortcode( '[test_each_recurse]abc123[/test_each_recurse]' ) );
	}

	/**
	 *
	 */
	public function test_each_simple() {
		$this->assertNotFalse( $this->pod );

		$pod_name = $this->pod_name;

		$sub_ids = [];

		for ( $x = 1; $x <= 5; $x ++ ) {
			$sub_ids[] = $this->pod->add( [
				'post_status' => 'publish',
				'post_title'  => __FUNCTION__ . ': sub post ' . $x,
				'number1'     => $x,
				'number2'     => $x * $x,
			] );
		}

		$main_id = $this->pod->add( [
			'post_status'   => 'publish',
			'post_title'    => __FUNCTION__ . ': main post',
			'number1'       => 123,
			'number2'       => 456,
			'related_field' => $sub_ids,
		] );

		$content = base64_encode( '/{@number1}_{@number2}/' );

		$this->assertEquals( '/1_1//2_4//3_9//4_16//5_25/', do_shortcode( "[pod_sub_template pod='{$pod_name}' id='{$main_id}' field='related_field']{$content}[/pod_sub_template]" ) );

		/**
		 * Image tests.
		 */

		$image_ids   = [];
		$image_ids[] = $this->factory()->attachment->create();
		$image_ids[] = $this->factory()->attachment->create();
		$image_ids[] = $this->factory()->attachment->create();

		$this->pod->save( [
			'ID'     => $main_id,
			'images' => $image_ids,
		] );

		$content = base64_encode( '/{@_src}/' );
		$compare = '';
		foreach ( $image_ids as $img ) {
			$compare .= '/' . pods_image_url( $img, 'medium' ) . '/';
		}

		// Should return all image links.
		$this->assertEquals( $compare, do_shortcode( "[pod_sub_template pod='{$pod_name}' id='{$main_id}' field='images']{$content}[/pod_sub_template]" ) );

		// Use media object for Pod related fields.
		$content = base64_encode( '/{@title}/' );
		$compare = '';
		foreach ( $image_ids as $img ) {
			$compare .= '/' . get_the_title( $img ) . '/';
		}

		// Should still return all image links.
		$this->assertEquals( $compare, do_shortcode( "[pod_sub_template pod='{$pod_name}' id='{$main_id}' field='images']{$content}[/pod_sub_template]" ) );
	}

	/**
	 *
	 */
	public function test_each_with_nested_if() {
		$this->assertNotFalse( $this->pod );

		$pod_name = $this->pod_name;

		$sub_ids = [];

		for ( $x = 1; $x <= 5; $x ++ ) {
			$sub_ids[] = $this->pod->add( [
				'post_status' => 'publish',
				'name'        => $x,
				'number1'     => $x,
				'number2'     => $x * $x,
			] );
		}

		$main_id = $this->pod->add( [
			'post_status'   => 'publish',
			'name'          => 'main post',
			'number1'       => 123,
			'number2'       => 456,
			'related_field' => $sub_ids,
		] );

		$content = base64_encode( '[if number1]/{@number1}_{@number2}/[/if]' );

		$this->assertEquals( '/1_1//2_4//3_9//4_16//5_25/', do_shortcode( "[pod_sub_template pod='{$pod_name}' id='{$main_id}' field='related_field']{$content}[/pod_sub_template]" ) );

		// Testing [each] inside [if]
		$inner_content = base64_encode( '[if number1]/{@number1}_{@number2}/[/if]' );
		$content       = base64_encode( "[pod_sub_template pod='{$pod_name}' id='{$main_id}' field='related_field']{$inner_content}[/pod_sub_template]" );

		$this->assertEquals( '/1_1//2_4//3_9//4_16//5_25/', do_shortcode( "[pod_if_field pod='{$pod_name}' id='{$main_id}' field='related_field']{$content}[/pod_if_field]" ) );

		// Testing [each] inside [if] with [else]
		$inner_content = base64_encode( '[if number1]/{@number1}_{@number2}/[/if]' );
		$content       = base64_encode( "[pod_sub_template pod='{$pod_name}' id='{$main_id}' field='related_field']{$inner_content}[/pod_sub_template][else]No related field" );

		$this->assertEquals( '/1_1//2_4//3_9//4_16//5_25/', do_shortcode( "[pod_if_field pod='{$pod_name}' id='{$main_id}' field='related_field']{$content}[/pod_if_field]" ) );

		// Testing [each] inside [if] with [else] and no relationships
		$main_id = $this->pod->add( [
			'post_status' => 'publish',
			'name'        => 'post with no related fields',
			'number1'     => 123,
			'number2'     => 456,
		] );

		$inner_content = base64_encode( '[if number1]/{@number1}_{@number2}/[/if]' );
		$content       = base64_encode( "[pod_sub_template pod='{$pod_name}' id='{$main_id}' field='related_field']{$inner_content}[/pod_sub_template][else]No related field" );

		$this->assertEquals( 'No related field', do_shortcode( "[pod_if_field pod='{$pod_name}' id='{$main_id}' field='related_field']{$content}[/pod_if_field]" ) );
	}

	/**
	 *
	 */
	public function test_each_nested_in_external() {
		$this->assertNotFalse( $this->pod );

		$pod_name = $this->pod_name;

		$sub_ids = [];

		for ( $x = 1; $x <= 5; $x ++ ) {
			$sub_ids[] = $this->pod->add( [
				'post_status' => 'publish',
				'name'        => $x,
				'number1'     => $x,
				'number2'     => $x * $x,
			] );
		}

		$main_id = $this->pod->add( [
			'post_status'   => 'publish',
			'name'          => 'main post',
			'number1'       => 123,
			'number2'       => 456,
			'related_field' => $sub_ids,
		] );

		$content = base64_encode( '/{@number1}_{@number2}/' );

		$this->assertEquals( '/1_1//2_4//3_9//4_16//5_25/', do_shortcode( "[test_each_recurse][pod_sub_template pod='{$pod_name}' id='{$main_id}' field='related_field']{$content}[/pod_sub_template][/test_each_recurse]" ) );
	}

	/**
	 * [each] must render through the real Pods template path without a pre-set template flag.
	 *
	 * Covers the 3.3.9.3 pods_doing_template() gate: production rendering sets context inside
	 * Pods_Templates::do_template(), so callers should not need to set it themselves.
	 */
	public function test_each_via_pod_template_sets_context() {
		$this->assertNotFalse( $this->pod );
		$this->assertTrue( class_exists( 'Pods_Templates' ) );

		$sub_ids = [];

		for ( $x = 1; $x <= 3; $x++ ) {
			$sub_ids[] = $this->pod->add( [
				'post_status' => 'publish',
				'post_title'  => __FUNCTION__ . ': sub post ' . $x,
				'number1'     => $x,
				'number2'     => $x * $x,
			] );
		}

		$main_id = $this->pod->add( [
			'post_status'   => 'publish',
			'post_title'    => __FUNCTION__ . ': main post',
			'number1'       => 123,
			'number2'       => 456,
			'related_field' => $sub_ids,
		] );

		pods_doing_template( false );

		$this->assertFalse( pods_doing_template() );

		$this->pod->fetch( $main_id );

		$output = $this->pod->template(
			null,
			'[each related_field]/{@number1}_{@number2}/[/each]'
		);

		$this->assertFalse( pods_doing_template() );
		$this->assertStringContainsString( '/1_1/', $output );
		$this->assertStringContainsString( '/2_4/', $output );
		$this->assertStringContainsString( '/3_9/', $output );
	}

	/**
	 * Multi-file [each] support-report shape: loop tags plus singular {@field._img}.
	 */
	public function test_each_file_field_support_report_shape() {
		$this->assertNotFalse( $this->pod );
		$this->assertTrue( class_exists( 'Pods_Templates' ) );

		$image_path = codecept_data_dir( 'images/zoltar.jpg' );

		$image_ids   = [];
		$image_ids[] = $this->factory()->attachment->create_upload_object( $image_path );
		$image_ids[] = $this->factory()->attachment->create_upload_object( $image_path );

		wp_update_post( [
			'ID'         => $image_ids[0],
			'post_title' => __FUNCTION__ . ' Image A',
		] );
		wp_update_post( [
			'ID'         => $image_ids[1],
			'post_title' => __FUNCTION__ . ' Image B',
		] );

		$main_id = $this->pod->add( [
			'post_status' => 'publish',
			'post_title'  => __FUNCTION__ . ': main post',
			'images'      => $image_ids,
		] );

		pods_doing_template( false );

		$this->pod->fetch( $main_id );

		$singular = $this->pod->do_magic_tags( '{@images._img}' );

		$this->assertNotSame( '', trim( (string) $singular ) );
		$this->assertStringContainsString( '<img', (string) $singular );
		$this->assertStringNotContainsString( 'pods:access-notices', (string) $singular );

		$output = $this->pod->template(
			null,
			'[each images]<span class="each-file">{@ID}:{@post_title}</span>{@_img}[/each]'
		);

		$this->assertFalse( pods_doing_template() );

		foreach ( $image_ids as $image_id ) {
			$this->assertStringContainsString(
				'<span class="each-file">' . $image_id . ':' . get_the_title( $image_id ) . '</span>',
				$output
			);
		}

		$this->assertStringContainsString( '<img', $output );
	}

	/**
	 * Bare [each]/pod_sub_template is blocked outside template context; magic tags still work.
	 */
	public function test_each_blocked_outside_template_context_while_magic_tags_work() {
		$this->assertNotFalse( $this->pod );

		$image_path = codecept_data_dir( 'images/zoltar.jpg' );
		$image_ids  = [
			$this->factory()->attachment->create_upload_object( $image_path ),
			$this->factory()->attachment->create_upload_object( $image_path ),
		];

		$main_id = $this->pod->add( [
			'post_status' => 'publish',
			'post_title'  => __FUNCTION__ . ': main post',
			'images'      => $image_ids,
		] );

		pods_doing_template( false );

		$this->pod->fetch( $main_id );

		$magic = $this->pod->do_magic_tags( '{@images._img}' );

		$this->assertNotSame( '', trim( (string) $magic ) );
		$this->assertStringContainsString( '<img', (string) $magic );

		$content = base64_encode( '<span class="blocked-each">{@ID}</span>' );

		$each_output = do_shortcode(
			"[pod_sub_template pod='{$this->pod_name}' id='{$main_id}' field='images']{$content}[/pod_sub_template]"
		);

		$this->assertSame( '', $each_output );
		$this->assertStringNotContainsString( 'blocked-each', $each_output );
		$this->assertFalse( pods_doing_template() );
	}
}
