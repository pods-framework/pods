<?php

namespace Pods_Unit_Tests\Pods\Shortcode;

use Pods;
use Pods_Unit_Tests\Pods_UnitTestCase;

/**
 * Class TemplateOutputSecurityTest
 *
 * @group pods-shortcode
 * @group pods-shortcode-security
 */
class TemplateOutputSecurityTest extends Pods_UnitTestCase {

	/**
	 * @var string
	 */
	protected $pod_name = 'test_tmpl_sec';

	/**
	 * @var int
	 */
	protected $pod_id = 0;

	/**
	 * @var Pods
	 */
	protected $pod;

	/**
	 * @var string
	 */
	protected $html_field = 'html_body';

	public function setUp(): void {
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

		$api = pods_api();

		$this->pod_id = $api->save_pod( [
			'type'                      => 'post_type',
			'name'                      => $this->pod_name,
			'public'                    => 1,
			'publicly_queryable'        => 1,
			'dynamic_features_allow'    => 1,
			'restrict_dynamic_features' => 0,
		] );

		$api->save_field( [
			'pod_id'            => $this->pod_id,
			'name'              => $this->html_field,
			'type'              => 'paragraph',
			'paragraph_allow_html' => 1,
			'paragraph_sanitize_html' => 1,
		] );

		$this->pod = pods( $this->pod_name );
	}

	public function tearDown(): void {
		remove_filter( 'pods_is_type_public', '__return_true' );
		remove_filter( 'pods_access_bypass_private_post', '__return_false' );
		remove_filter( 'pods_user_can_access_object_pre_check', '__return_true' );
		remove_filter( 'pods_access_can_use_dynamic_features', '__return_true' );
		remove_filter( 'pods_access_can_use_dynamic_feature', '__return_true' );
		remove_filter( 'pods_access_can_use_dynamic_features_unrestricted', '__return_true' );

		if ( shortcode_exists( 'pod_sub_template' ) ) {
			remove_shortcode( 'pod_sub_template' );
		}

		pods_doing_template( false );

		$this->pod_id = null;
		$this->pod    = null;

		parent::tearDown();
	}

	/**
	 * Custom Pods templates render style tags while script tags stay filtered.
	 */
	public function test_shortcode_custom_template_allows_style_tags_and_strips_scripts() {
		$this->pod->add( [
			'name'        => 'Style Item',
			'post_status' => 'publish',
			'html_body'   => '',
		] );

		$output = pods_shortcode( [
			'name'            => $this->pod_name,
			'template_custom' => '<style>.foo{color:red}</style><div class="foo">Hi</div><script>alert(1)</script>',
		] );

		$this->assertStringContainsString( '<style>.foo{color:red}</style>', $output );
		$this->assertStringContainsString( '<div class="foo">Hi</div>', $output );
		$this->assertStringNotContainsString( '<script', $output );
	}

	/**
	 * Custom Pods templates keep style tags while filtering script breakouts and inline handlers.
	 */
	public function test_shortcode_custom_template_style_tag_filters_script_breakouts_and_handlers() {
		$this->pod->add( [
			'name'        => 'Style Breakout Item',
			'post_status' => 'publish',
			'html_body'   => '',
		] );

		$output = pods_shortcode( [
			'name'            => $this->pod_name,
			'template_custom' => '<style>.foo{color:red}</style></style><script>alert(1)</script><img src="x" onerror="alert(2)">',
		] );

		$this->assertStringContainsString( '<style>.foo{color:red}</style>', $output );
		$this->assertStringNotContainsString( '<script', $output );
		$this->assertStringNotContainsString( 'onerror', $output );
		$this->assertStringNotContainsString( 'alert(1)', $output );
	}

	/**
	 * The template allowed HTML filter keeps script tags restricted.
	 */
	public function test_shortcode_template_allowed_html_filter_restricts_script_tags() {
		$this->pod->add( [
			'name'        => 'Style Filter Item',
			'post_status' => 'publish',
			'html_body'   => '',
		] );

		$filter = static function ( $allowed_html ) {
			$allowed_html['script'] = [ 'src' => true ];

			return $allowed_html;
		};

		add_filter( 'pods_shortcode_template_allowed_html', $filter );

		$output = pods_shortcode( [
			'name'            => $this->pod_name,
			'template_custom' => '<style>.foo{color:red}</style><script src="https://example.com/x.js"></script>',
		] );

		remove_filter( 'pods_shortcode_template_allowed_html', $filter );

		$this->assertStringContainsString( '<style>.foo{color:red}</style>', $output );
		$this->assertStringNotContainsString( '<script', $output );
	}

	public function test_pod_once_template_blocked_outside_template_context() {
		$payload = base64_encode( '<img id="pods-xss-002-trigger" src="x" onerror="alert(1)">' );

		$output = do_shortcode( '[pod_once_template id="xss-b010-002"]' . $payload . '[/pod_once_template]' );

		$this->assertSame( '', $output );
		$this->assertStringNotContainsString( 'onerror', $output );
		$this->assertStringNotContainsString( 'pods-xss-002-trigger', $output );
	}

	public function test_pod_once_template_allowed_inside_template_context() {
		pods_doing_template( true );

		$payload = base64_encode( '<span id="pods-once-ok">safe</span>' );

		$output = do_shortcode( '[pod_once_template id="once-ok"]' . $payload . '[/pod_once_template]' );

		pods_doing_template( false );

		$this->assertStringContainsString( 'pods-once-ok', $output );
		$this->assertStringContainsString( 'safe', $output );
	}

	public function test_frontier_end_template_processes_once_outside_prior_context() {
		$this->assertFalse( pods_doing_template() );

		$payload = base64_encode( '<span id="pods-end-template-ok">safe</span>' );
		$code    = '[pod_once_template id="end-ok"]' . $payload . '[/pod_once_template]';

		$output = frontier_end_template( $code, $code, [], $this->pod );

		$this->assertStringContainsString( 'pods-end-template-ok', $output );
		$this->assertStringContainsString( 'safe', $output );
		$this->assertFalse( pods_doing_template() );
	}

	public function test_frontier_pseudo_magic_tags_escapes_value_in_attribute() {
		$xss_title = '" onerror="alert(1)" data-x="';

		$output = frontier_pseudo_magic_tags(
			'<img id="pods-xss-003-trigger" src="x" alt="{@_value}">',
			[
				'_index' => 0,
				'_value' => $xss_title,
			]
		);

		$this->assertStringContainsString( '&quot;', $output );
		$this->assertStringContainsString( 'alt=', $output );
		$this->assert_img_has_no_onerror_attribute( $output );
	}

	public function test_frontier_pseudo_magic_tags_does_not_blanket_escape_outside_attributes() {
		$output = frontier_pseudo_magic_tags(
			'Plain {@_value} text',
			[
				'_index' => 0,
				'_value' => 'Tom & Jerry "quoted"',
			]
		);

		$this->assertSame( 'Plain Tom & Jerry "quoted" text', $output );
	}

	public function test_each_post_title_escapes_attribute_breakout_via_subtemplate() {
		$this->assertNotFalse( $this->pod );

		$xss_title = '" onerror="alert(1)" data-x="';

		$id = $this->pod->add( [
			'post_status' => 'publish',
			'post_title'  => $xss_title,
		] );

		pods_doing_template( true );

		$content = base64_encode( '<img id="pods-xss-003-trigger" src="x" alt="{@_value}">' );
		$output  = do_shortcode( "[pod_sub_template pod='{$this->pod_name}' id='{$id}' field='post_title']{$content}[/pod_sub_template]" );

		pods_doing_template( false );

		$this->assertStringContainsString( '&quot;', $output );
		$this->assert_img_has_no_onerror_attribute( $output );
	}

	public function test_magic_tags_escape_post_title_in_attribute() {
		$this->assertNotFalse( $this->pod );

		$xss_title = '" onerror="alert(1)" data-x="';

		$id = $this->pod->add( [
			'post_status' => 'publish',
			'post_title'  => $xss_title,
		] );

		$pod = pods( $this->pod_name, $id );

		$output = $pod->do_magic_tags( '<img alt="{@post_title}">' );

		// Display may texturize quotes; the important check is no attribute breakout.
		$this->assert_img_has_no_onerror_attribute( $output );
	}

	public function test_magic_tags_escape_post_title_in_single_quoted_attribute() {
		$this->assertNotFalse( $this->pod );

		$id = $this->pod->add( [
			'post_status' => 'publish',
			'post_title'  => "O'Brien",
		] );

		$pod = pods( $this->pod_name, $id );

		$output = $pod->do_magic_tags( "<img alt='{@post_title}'>" );

		$this->assertStringContainsString( 'alt=', $output );
		$this->assertStringNotContainsString( "alt='O'Brien'", $output );
	}

	public function test_magic_tags_do_not_blanket_escape_outside_attributes() {
		$this->assertNotFalse( $this->pod );

		$id = $this->pod->add( [
			'post_status' => 'publish',
			'post_title'  => 'Tom & Jerry "quoted"',
		] );

		$pod = pods( $this->pod_name, $id );

		$output = $pod->do_magic_tags( 'Title: {@post_title}' );

		$this->assertStringContainsString( 'Title:', $output );
		$this->assertStringContainsString( 'quoted', $output );
		// Outside attributes should not receive blanket esc_attr encoding.
		$this->assertStringNotContainsString( '&quot;', $output );
	}

	// Assert the img keeps alt and does not gain breakout attributes.
	private function assert_img_has_no_onerror_attribute( $html ) {
		$dom = new \DOMDocument();

		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
		libxml_clear_errors();

		$imgs = $dom->getElementsByTagName( 'img' );

		$this->assertGreaterThan( 0, $imgs->length );

		$img = $imgs->item( 0 );

		$this->assertTrue( $img->hasAttribute( 'alt' ) );
		$this->assertFalse( $img->hasAttribute( 'onerror' ) );
		$this->assertFalse( $img->hasAttribute( 'data-x' ) );
	}

	public function test_magic_tags_explicit_formatting_helper_still_gets_attr_escape() {
		$this->assertNotFalse( $this->pod );

		$id = $this->pod->add( [
			'post_status' => 'publish',
			'post_title'  => 'Hello World',
		] );

		$pod = pods( $this->pod_name, $id );

		$output = $pod->do_magic_tags( '<span title="{@post_title,strtoupper}">x</span>' );

		$this->assertStringContainsString( 'title="HELLO WORLD"', $output );
	}

	public function test_magic_tags_trim_helper_escapes_attribute_breakout() {
		$this->assertNotFalse( $this->pod );

		$xss_title = '" onerror="alert(1)" data-x="';

		$id = $this->pod->add( [
			'post_status' => 'publish',
			'post_title'  => $xss_title,
		] );

		$pod = pods( $this->pod_name, $id );

		$output = $pod->do_magic_tags( '<img alt="{@post_title,trim}">' );

		$this->assert_img_has_no_onerror_attribute( $output );
	}

	public function test_magic_tags_strtoupper_helper_escapes_attribute_breakout() {
		$this->assertNotFalse( $this->pod );

		$xss_title = '" onerror="alert(1)" data-x="';

		$id = $this->pod->add( [
			'post_status' => 'publish',
			'post_title'  => $xss_title,
		] );

		$pod = pods( $this->pod_name, $id );

		$output = $pod->do_magic_tags( '<img alt="{@post_title,strtoupper}">' );

		$this->assert_img_has_no_onerror_attribute( $output );
	}

	public function test_magic_tags_explicit_esc_attr_does_not_double_encode() {
		$this->assertNotFalse( $this->pod );

		$id = $this->pod->add( [
			'post_status' => 'publish',
			'post_title'  => 'Hello "World"',
		] );

		$pod = pods( $this->pod_name, $id );

		$output = $pod->do_magic_tags( '<span title="{@post_title,esc_attr}">x</span>' );

		$this->assertStringContainsString( '&quot;', $output );
		$this->assertStringNotContainsString( '&amp;quot;', $output );
	}

	public function test_magic_tags_explicit_esc_html_does_not_double_encode() {
		$this->assertNotFalse( $this->pod );

		$id = $this->pod->add( [
			'post_status' => 'publish',
			'post_title'  => 'Hello "World"',
		] );

		$pod = pods( $this->pod_name, $id );

		$output = $pod->do_magic_tags( '<span title="{@post_title,esc_html}">x</span>' );

		$this->assertStringContainsString( '&quot;', $output );
		$this->assertStringNotContainsString( '&amp;quot;', $output );
	}

	public function test_frontier_pseudo_magic_tags_trim_helper_escapes_attribute() {
		$xss_title = '" onerror="alert(1)" data-x="';

		$output = frontier_pseudo_magic_tags(
			'<img id="pods-xss-003-trigger" src="x" alt="{@_value,trim}">',
			[
				'_index' => 0,
				'_value' => $xss_title,
			]
		);

		$this->assertStringContainsString( '&quot;', $output );
		$this->assert_img_has_no_onerror_attribute( $output );
	}

	public function test_magic_tags_preserve_allowed_html_field_output() {
		$this->assertNotFalse( $this->pod );

		$id = $this->pod->add( [
			'post_status'       => 'publish',
			'post_title'        => 'HTML field item',
			$this->html_field   => '<p class="keep-me">Hello <strong>world</strong></p>',
		] );

		$pod = pods( $this->pod_name, $id );

		$output = $pod->do_magic_tags( '{@' . $this->html_field . '}' );

		$this->assertStringContainsString( '<p', $output );
		$this->assertStringContainsString( '<strong>', $output );
		$this->assertStringContainsString( 'Hello', $output );
		$this->assertStringNotContainsString( '&lt;p', $output );
	}
}
