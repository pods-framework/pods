<?php

namespace Pods_Unit_Tests\Pods\Blocks\Types;

use Pods\Blocks\Types\Item_Single;
use Pods_Unit_Tests\Pods_UnitTestCase;

/**
 * @group pods
 * @group pods-blocks
 * @covers \Pods\Blocks\Types\Item_Single
 * @covers \Pods\Blocks\Types\Base
 */
class Item_SingleTest extends Pods_UnitTestCase {

	/**
	 * Block attributes are limited to registered fields(); runtime _ keys are set by attributes().
	 */
	public function test_attributes_keeps_only_registered_keys_and_drops_undeclared() {
		$block = new Item_Single();

		$attributes = $block->attributes( [
			'name'            => [
				'label' => 'Test Pod',
				'value' => 'test_pod',
			],
			'slug'            => '123',
			'template'        => 'default',
			'template_custom' => 'Custom {@name}',
			'field'           => [
				'name'   => 'post_author.ID',
				'params' => [
					'sql' => 'UPDATE wp_options SET option_value = 1 WHERE option_name = "blogname"',
				],
			],
			'col'             => [
				'name' => 'post_author.ID',
			],
			'where'           => 't.id = 1',
			'_is_editor'      => true,
			'_post_id'        => 999,
			'className'       => 'is-style-custom',
		] );

		$this->assertArrayHasKey( 'name', $attributes );
		$this->assertSame( 'test_pod', $attributes['name'] );
		$this->assertSame( '123', $attributes['slug'] );
		$this->assertSame( 'default', $attributes['template'] );
		$this->assertSame( 'Custom {@name}', $attributes['template_custom'] );

		// Runtime keys set by attributes(); incoming underscore keys are not passed through.
		$this->assertArrayHasKey( '_is_editor_mode', $attributes );
		$this->assertArrayHasKey( '_is_preview', $attributes );
		$this->assertArrayHasKey( '_preview_id', $attributes );
		$this->assertArrayNotHasKey( '_is_editor', $attributes );
		$this->assertArrayNotHasKey( '_post_id', $attributes );

		$this->assertArrayNotHasKey( 'field', $attributes );
		$this->assertArrayNotHasKey( 'col', $attributes );
		$this->assertArrayNotHasKey( 'where', $attributes );
		$this->assertArrayNotHasKey( 'className', $attributes );
	}

	/**
	 * Non label/value arrays on registered keys are cleared.
	 */
	public function test_attributes_nulls_residual_arrays_on_registered_keys() {
		$block = new Item_Single();

		$attributes = $block->attributes( [
			'name' => [
				'name'   => 'test_pod',
				'params' => [
					'sql' => 'SELECT 1',
				],
			],
			'slug' => [
				'label' => 'Slug',
				'value' => 'abc',
			],
		] );

		$this->assertNull( $attributes['name'] );
		$this->assertSame( 'abc', $attributes['slug'] );
	}

	/**
	 * @covers ::get_provided_post_id
	 * @covers \pods_access_can_view_post_id
	 */
	public function test_get_provided_post_id_returns_zero_for_inaccessible_private_post() {
		$marker = 'block_post_id_private_' . wp_generate_password( 8, false );

		$post_id = $this->factory()->post->create( [
			'post_title'  => $marker,
			'post_status' => 'private',
			'post_author' => 1,
		] );

		$block = new Item_Single();

		wp_set_current_user( 0 );

		$this->assertFalse( pods_access_can_view_post_id( (int) $post_id ) );
		$this->assertSame( 0, $block->get_provided_post_id( [ '_post_id' => $post_id ] ) );
	}

	/**
	 * @covers ::get_provided_post_id
	 * @covers \pods_access_can_view_post_id
	 */
	public function test_get_provided_post_id_returns_id_when_viewable() {
		$marker = 'block_post_id_public_' . wp_generate_password( 8, false );

		$post_id = $this->factory()->post->create( [
			'post_title'  => $marker,
			'post_status' => 'publish',
			'post_author' => 1,
		] );

		$block = new Item_Single();

		wp_set_current_user( 0 );

		$this->assertTrue( pods_access_can_view_post_id( (int) $post_id ) );
		$this->assertSame( (int) $post_id, $block->get_provided_post_id( [ '_post_id' => $post_id ] ) );
	}

	/**
	 * @covers ::get_provided_post_id
	 * @covers \pods_access_can_view_post_id
	 */
	public function test_get_provided_post_id_allows_admin_to_view_private_post() {
		$marker = 'block_post_id_admin_' . wp_generate_password( 8, false );

		$post_id = $this->factory()->post->create( [
			'post_title'  => $marker,
			'post_status' => 'private',
			'post_author' => 1,
		] );

		$block = new Item_Single();

		wp_set_current_user( 1 );

		$this->assertTrue( pods_access_can_view_post_id( (int) $post_id ) );
		$this->assertSame( (int) $post_id, $block->get_provided_post_id( [ '_post_id' => $post_id ] ) );
	}

	/**
	 * Incoming _post_id for an inaccessible post must not reach shortcode render.
	 *
	 * @covers ::render
	 */
	public function test_render_returns_empty_for_inaccessible_post_id() {
		$marker = 'block_render_private_' . wp_generate_password( 8, false );

		$post_id = $this->factory()->post->create( [
			'post_title'  => $marker,
			'post_status' => 'private',
			'post_author' => 1,
		] );

		$block = new Item_Single();

		wp_set_current_user( 0 );

		$output = $block->render( [
			'name'            => 'post',
			'slug'            => (string) $post_id,
			'template_custom' => '{@post_title}',
			'_post_id'        => $post_id,
		] );

		$this->assertSame( '', $output );
		$this->assertStringNotContainsString( $marker, $output );
	}

	/**
	 * Viewable _post_id does not trigger the early deny path.
	 *
	 * @covers ::render
	 */
	public function test_render_allows_viewable_post_id() {
		$marker = 'block_render_public_' . wp_generate_password( 8, false );

		$post_id = $this->factory()->post->create( [
			'post_title'  => $marker,
			'post_status' => 'publish',
			'post_author' => 1,
		] );

		$block = new Item_Single();

		wp_set_current_user( 0 );

		$output = $block->render( [
			'name'            => 'post',
			'slug'            => (string) $post_id,
			'template_custom' => '{@post_title}',
			'_post_id'        => $post_id,
		] );

		$this->assertStringContainsString( $marker, $output );
	}

	/**
	 * Array context postId values must not be used as the item id.
	 *
	 * @covers ::render
	 */
	public function test_render_ignores_array_context_post_id() {
		global $wpdb;

		$marker = 'block_context_array_' . wp_generate_password( 8, false );

		$post_id = $this->factory()->post->create( [
			'post_title'  => $marker,
			'post_status' => 'publish',
			'post_author' => 1,
		] );

		$wp_block = new \WP_Block( [
			'blockName'    => 'pods/pods-block-single',
			'attrs'        => [],
			'innerBlocks'  => [],
			'innerHTML'    => '',
			'innerContent' => [],
		] );

		$wp_block->context = [
			'postType' => 'post',
			'postId'   => [
				'sql' => 'SELECT * FROM ' . $wpdb->posts . ' WHERE ID = ' . (int) $post_id,
			],
		];

		$block = new Item_Single();

		wp_set_current_user( 0 );

		$output = $block->render( [
			'template_custom' => '{@post_title}',
		], '', $wp_block );

		$this->assertStringNotContainsString( $marker, (string) $output );
	}

	/**
	 * Scalar context postId values remain usable for current-item renders.
	 *
	 * @covers ::render
	 */
	public function test_render_uses_scalar_context_post_id() {
		$marker = 'block_context_scalar_' . wp_generate_password( 8, false );

		$post_id = $this->factory()->post->create( [
			'post_title'  => $marker,
			'post_status' => 'publish',
			'post_author' => 1,
		] );

		$wp_block = new \WP_Block( [
			'blockName'    => 'pods/pods-block-single',
			'attrs'        => [],
			'innerBlocks'  => [],
			'innerHTML'    => '',
			'innerContent' => [],
		] );

		$wp_block->context = [
			'postType' => 'post',
			'postId'   => $post_id,
		];

		$block = new Item_Single();

		wp_set_current_user( 0 );

		$output = $block->render( [
			'template_custom' => '{@post_title}',
		], '', $wp_block );

		$this->assertStringContainsString( $marker, (string) $output );
	}

}
