<?php

namespace Pods_Unit_Tests\Pods\Blocks\Types;

use Pods\Blocks\Types\Item_List;
use Pods\Blocks\Types\Related_Item_List;
use Pods_Unit_Tests\Pods_UnitTestCase;

/**
 * @group pods
 * @group pods-blocks
 * @group pods-blocks-security
 * @covers \Pods\Blocks\Types\Item_List
 * @covers \Pods\Blocks\Types\Related_Item_List
 */
class Item_ListTest extends Pods_UnitTestCase {

	/**
	 * @var string
	 */
	protected $pod_name = 'test_item_list_sec';

	/**
	 * @var int
	 */
	protected $pod_id = 0;

	public function setUp(): void {
		parent::setUp();

		add_filter( 'pods_is_type_public', '__return_true' );
		add_filter( 'pods_access_can_use_dynamic_features', '__return_true' );
		add_filter( 'pods_access_can_use_dynamic_feature', '__return_true' );
		add_filter( 'pods_access_can_use_dynamic_features_unrestricted', '__return_true' );

		$api = pods_api();

		$this->pod_id = $api->save_pod( [
			'type'   => 'pod',
			'name'   => $this->pod_name,
			'public' => 1,
		] );

		$pod = pods( $this->pod_name );

		for ( $i = 1; $i <= 3; $i++ ) {
			$pod->add( [
				'name' => 'Item ' . $i,
			] );
		}
	}

	public function tearDown(): void {
		unset( $_GET['search'], $_GET['pg'], $_GET['x'] );

		remove_filter( 'pods_is_type_public', '__return_true' );
		remove_filter( 'pods_access_can_use_dynamic_features', '__return_true' );
		remove_filter( 'pods_access_can_use_dynamic_feature', '__return_true' );
		remove_filter( 'pods_access_can_use_dynamic_features_unrestricted', '__return_true' );
		remove_all_filters( 'pods_shortcode_output' );

		parent::tearDown();
	}

	/**
	 * Pick defaults stay as label/value arrays unless scalar values are passed.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @return array
	 */
	private function with_scalar_list_defaults( array $attributes ) {
		return array_merge(
			[
				'filters_location'    => 'before',
				'pagination_location' => 'after',
				'pagination_type'     => 'advanced',
			],
			$attributes
		);
	}

	/**
	 * @covers ::render
	 */
	public function test_item_list_escapes_shortcodes_from_filter_search() {
		$_GET['search'] = '[audio src=x]';

		$block = new Item_List();

		$output = $block->render(
			$this->with_scalar_list_defaults( [
				'name'            => $this->pod_name,
				'template_custom' => '~',
				'limit'           => 2,
				'filters_enable'  => true,
			] )
		);

		$this->assertNotSame( '', $output );
		$this->assertStringContainsString( 'pods-form-filters', $output );
		$this->assertStringContainsString( '&#091;audio src=x&#093;', $output );
		$this->assertStringNotContainsString( '[audio src=x]', $output );
		$this->assertSame( $output, do_shortcode( $output ) );
	}

	/**
	 * @covers ::render
	 */
	public function test_item_list_escapes_shortcodes_from_pagination_query_arg() {
		$_GET['x'] = '//[audio src=x]';

		$block = new Item_List();

		$output = $block->render(
			$this->with_scalar_list_defaults( [
				'name'            => $this->pod_name,
				'template_custom' => '~',
				'limit'           => 2,
				'pagination'      => true,
			] )
		);

		$this->assertNotSame( '', $output );
		$this->assertStringContainsString( '<a', $output );
		$this->assertStringNotContainsString( '[audio src=x]', $output );
		$this->assertSame( $output, do_shortcode( $output ) );
	}

	/**
	 * @covers ::render
	 */
	public function test_item_list_kses_content_before_and_escapes_shortcodes() {
		$block = new Item_List();

		$output = $block->render(
			$this->with_scalar_list_defaults( [
				'name'            => $this->pod_name,
				'template_custom' => 'item',
				'content_before'  => '<script>alert(1)</script>[audio src=x]<p>before</p>',
				'content_after'   => '<p>after</p>[pods name=x]',
			] )
		);

		$this->assertStringContainsString( '<p>before</p>', $output );
		$this->assertStringContainsString( '<p>after</p>', $output );
		$this->assertStringNotContainsString( '<script>', $output );
		$this->assertStringContainsString( '&#091;audio src=x&#093;', $output );
		$this->assertStringContainsString( '&#091;pods name=x&#093;', $output );
		$this->assertStringNotContainsString( '[audio src=x]', $output );
		$this->assertStringNotContainsString( '[pods name=x]', $output );
	}

	/**
	 * @covers \Pods\Blocks\Types\Related_Item_List::render
	 */
	public function test_related_item_list_escapes_shortcodes_in_returned_content() {
		$pod     = pods( $this->pod_name );
		$item_id = (int) $pod->first_id();

		$block = new Related_Item_List();

		$output = $block->render(
			$this->with_scalar_list_defaults( [
				'name'            => $this->pod_name,
				'slug'            => (string) $item_id,
				'related_field'   => 'missing_related_field',
				'template_custom' => 'x',
				'content_before'  => '[audio src=x]',
			] )
		);

		$this->assertNotSame( '', $output );
		$this->assertStringContainsString( '&#091;audio src=x&#093;', $output );
		$this->assertStringNotContainsString( '[audio src=x]', $output );
		$this->assertSame( $output, do_shortcode( $output ) );
	}
}
