<?php

namespace Pods_Unit_Tests\functions;

use Pods_Unit_Tests\Pods_UnitTestCase;

/**
 * @group pods
 * @group pods-functions
 */
class GeneralTest extends Pods_UnitTestCase {

	public function test_pods_reserved_keywords_wp_user_context_includes_user_fields() {
		$wp_user_keywords = pods_reserved_keywords( 'wp-user' );
		$wp_post_keywords = pods_reserved_keywords( 'wp-post' );

		$this->assertContains( 'user_login', $wp_user_keywords );
		$this->assertContains( 'user_email', $wp_user_keywords );
		$this->assertContains( 'first_name', $wp_user_keywords );
		$this->assertContains( 'role', $wp_user_keywords );
		$this->assertNotContains( 'user_login', $wp_post_keywords );
	}

	public function test_pods_reserved_keywords_wp_post_context_includes_post_fields_only() {
		$wp_post_keywords = pods_reserved_keywords( 'wp-post' );

		$this->assertContains( 'post_status', $wp_post_keywords );
		$this->assertContains( 'post_type', $wp_post_keywords );
		$this->assertNotContains( 'user_email', $wp_post_keywords );
		$this->assertNotContains( 'role', $wp_post_keywords );
	}

	public function test_pods_reserved_keywords_wp_context_includes_post_and_user_fields() {
		$wp_keywords = pods_reserved_keywords( 'wp' );

		$this->assertContains( 'post_status', $wp_keywords );
		$this->assertContains( 'user_login', $wp_keywords );
		$this->assertContains( 'user_email', $wp_keywords );
		$this->assertContains( 'embed', $wp_keywords );
	}

	public function test_pods_reserved_keywords_pods_context_only_includes_pods_keywords() {
		$pods_keywords = pods_reserved_keywords( 'pods' );

		$this->assertContains( 'id', $pods_keywords );
		$this->assertContains( 'ID', $pods_keywords );
		$this->assertNotContains( 'user_login', $pods_keywords );
		$this->assertNotContains( 'post_status', $pods_keywords );
		$this->assertNotContains( 'embed', $pods_keywords );
	}

	public function test_pods_reserved_keywords_default_context_includes_wp_and_pods_keywords() {
		$default_keywords = pods_reserved_keywords();

		$this->assertContains( 'id', $default_keywords );
		$this->assertContains( 'post_status', $default_keywords );
		$this->assertContains( 'user_login', $default_keywords );
		$this->assertContains( 'embed', $default_keywords );
	}

	public function test_pods_reserved_keywords_are_unique() {
		$default_keywords = pods_reserved_keywords();

		$this->assertSame(
			count( $default_keywords ),
			count( array_unique( $default_keywords ) )
		);
	}

	public function test_pods_escape_shortcode_brackets_encodes_brackets() {
		$this->assertSame(
			'&#091;audio src=x&#093;',
			pods_escape_shortcode_brackets( '[audio src=x]' )
		);
	}

	public function test_pods_escape_shortcodes_in_html_encodes_shortcode_like_tags_only() {
		$html = '<div>[audio src=x]</div><script type="application/json">{"items":[1,2]}</script>';

		$result = pods_escape_shortcodes_in_html( $html );

		$this->assertStringContainsString( '&#091;audio src=x&#093;', $result );
		$this->assertStringContainsString( '{"items":[1,2]}', $result );
		$this->assertStringNotContainsString( '[audio src=x]', $result );
	}

	public function test_pods_escape_shortcodes_in_html_encodes_nested_bracket_tags() {
		$html = '<script type="application/json">{"name":"[audio src=x t=[]","items":[1,2]}</script>';

		$result = pods_escape_shortcodes_in_html( $html );

		$this->assertStringContainsString( '&#091;audio src=x t=&#091;&#093;', $result );
		$this->assertStringContainsString( '"items":[1,2]', $result );
		$this->assertStringNotContainsString( '[audio src=x t=[]', $result );
	}

	public function test_pods_message_encodes_shortcode_brackets() {
		$html = pods_message( '[audio src=x]', 'error', true );

		$this->assertStringContainsString( '&#091;audio src=x&#093;', $html );
		$this->assertStringNotContainsString( '[audio src=x]', $html );
		$this->assertSame( $html, do_shortcode( $html ) );
	}

	public function test_pods_help_marks_icon_for_tooltip_init() {
		$html = pods_help( 'Help with <em>emphasis</em> & more', null, null, true );

		$this->assertStringContainsString( '<span class="pods-qtip-container">', $html );
		$this->assertStringContainsString( '<img ', $html );
		$this->assertStringContainsString( 'class="pods-icon pods-qtip"', $html );
		$this->assertStringContainsString( 'data-pods-help="1"', $html );
		$this->assertStringContainsString( 'alt="', $html );
		$this->assertStringContainsString( esc_attr( '<em>emphasis</em>' ), $html );
		$this->assertStringContainsString( '&amp; more', $html );
		$this->assertStringNotContainsString( 'alt="<em>emphasis</em>', $html );
		$this->assertStringContainsString( '</span>', $html );
	}
}
