<?php

namespace Pods_Unit_Tests\Functions;

use Pods_Unit_Tests\Pods_UnitTestCase;

/**
 * @group pods
 * @group pods-functions
 * @group pods-functions-data
 * @group pods-magic-tags
 *
 * @covers ::pods_magic_tags_replace_callback
 * @covers ::pods_magic_tag_is_escaping_helper
 */
class MagicTagsReplaceCallbackTest extends Pods_UnitTestCase {

	public static $db_reset_teardown = false;

	/**
	 * @dataProvider provider_is_escaping_helper
	 *
	 * @param mixed $helper_name Helper name input.
	 * @param bool  $expected    Expected result.
	 */
	public function test_pods_magic_tag_is_escaping_helper( $helper_name, $expected ) {
		$this->assertSame( $expected, pods_magic_tag_is_escaping_helper( $helper_name ) );
	}

	public function provider_is_escaping_helper() {
		return [
			'esc_attr'           => [ 'esc_attr', true ],
			'esc_html'           => [ 'esc_html', true ],
			'esc_js'             => [ 'esc_js', true ],
			'esc_url'            => [ 'esc_url', true ],
			'htmlspecialchars'   => [ 'htmlspecialchars', true ],
			'htmlentities'       => [ 'htmlentities', true ],
			'uppercase esc_attr' => [ 'ESC_ATTR', true ],
			'leading backslash'  => [ '\\esc_html', true ],
			'trim'               => [ 'trim', false ],
			'strtoupper'         => [ 'strtoupper', false ],
			'empty string'       => [ '', false ],
			'null'               => [ null, false ],
		];
	}

	/**
	 * Callback that records invocations and returns a deterministic replacement.
	 *
	 * @param array $calls By-ref log of [ tag_inner, default_helper ].
	 *
	 * @return callable
	 */
	private function recording_callback( array &$calls ) {
		return static function ( $tag_inner, $default_helper ) use ( &$calls ) {
			$calls[] = [
				'tag_inner'       => $tag_inner,
				'default_helper'  => $default_helper,
			];

			return '[' . $tag_inner . '|' . $default_helper . ']';
		};
	}

	/**
	 * @dataProvider provider_early_returns
	 *
	 * @param mixed $code     Input code.
	 * @param mixed $callback Input callback.
	 * @param mixed $expected Expected return (same as input code for invalid args).
	 */
	public function test_early_returns( $code, $callback, $expected ) {
		$this->assertSame( $expected, pods_magic_tags_replace_callback( $code, $callback ) );
	}

	public function provider_early_returns() {
		$noop = static function () {
			return 'replaced';
		};

		return [
			'non-string code (null)'   => [ null, $noop, null ],
			'non-string code (array)'  => [ [ '{@a}' ], $noop, [ '{@a}' ] ],
			'non-string code (int)'    => [ 123, $noop, 123 ],
			'empty string'             => [ '', $noop, '' ],
			'non-callable callback'    => [ '{@a}', null, '{@a}' ],
			'non-callable string'      => [ '{@a}', 'not_a_real_function_xyz', '{@a}' ],
		];
	}

	public function test_bare_tag_gets_empty_default_helper() {
		$calls = [];

		$result = pods_magic_tags_replace_callback(
			'Hello {@post_title} world',
			$this->recording_callback( $calls )
		);

		$this->assertSame( 'Hello [post_title|] world', $result );
		$this->assertCount( 1, $calls );
		$this->assertSame( 'post_title', $calls[0]['tag_inner'] );
		$this->assertSame( '', $calls[0]['default_helper'] );
	}

	public function test_double_quoted_tag_gets_esc_attr_default() {
		$calls = [];

		$result = pods_magic_tags_replace_callback(
			'<img alt="{@post_title}">',
			$this->recording_callback( $calls )
		);

		$this->assertSame( '<img alt="[post_title|esc_attr]">', $result );
		$this->assertCount( 1, $calls );
		$this->assertSame( 'post_title', $calls[0]['tag_inner'] );
		$this->assertSame( 'esc_attr', $calls[0]['default_helper'] );
	}

	public function test_single_quoted_tag_gets_esc_attr_default() {
		$calls = [];

		$result = pods_magic_tags_replace_callback(
			"<img alt='{@post_title}'>",
			$this->recording_callback( $calls )
		);

		$this->assertSame( "<img alt='[post_title|esc_attr]'>", $result );
		$this->assertCount( 1, $calls );
		$this->assertSame( 'esc_attr', $calls[0]['default_helper'] );
	}

	public function test_equals_prefixed_double_quoted_only_tag_gets_esc_attr() {
		$calls = [];

		$result = pods_magic_tags_replace_callback(
			'data-x="{@name}"',
			$this->recording_callback( $calls )
		);

		$this->assertSame( 'data-x="[name|esc_attr]"', $result );
		$this->assertCount( 1, $calls );
		$this->assertSame( 'esc_attr', $calls[0]['default_helper'] );
	}

	public function test_custom_in_attr_helper_is_passed_through() {
		$calls = [];

		$result = pods_magic_tags_replace_callback(
			'<a title="{@name}">x</a>',
			$this->recording_callback( $calls ),
			'esc_html'
		);

		$this->assertSame( '<a title="[name|esc_html]">x</a>', $result );
		$this->assertSame( 'esc_html', $calls[0]['default_helper'] );
	}

	public function test_quoted_segment_without_magic_tags_unchanged() {
		$calls = [];

		$input  = '<img alt="static value" src="x.jpg">';
		$result = pods_magic_tags_replace_callback( $input, $this->recording_callback( $calls ) );

		$this->assertSame( $input, $result );
		$this->assertSame( [], $calls );
	}

	public function test_multiple_tags_inside_one_quoted_attribute() {
		$calls = [];

		$result = pods_magic_tags_replace_callback(
			'<img alt="before {@first} mid {@second} after">',
			$this->recording_callback( $calls )
		);

		$this->assertSame( '<img alt="before [first|esc_attr] mid [second|esc_attr] after">', $result );
		$this->assertCount( 2, $calls );
		$this->assertSame( 'first', $calls[0]['tag_inner'] );
		$this->assertSame( 'esc_attr', $calls[0]['default_helper'] );
		$this->assertSame( 'second', $calls[1]['tag_inner'] );
		$this->assertSame( 'esc_attr', $calls[1]['default_helper'] );
	}

	public function test_mix_of_bare_and_quoted_tags() {
		$calls = [];

		$result = pods_magic_tags_replace_callback(
			'<p>{@body}</p><img alt="{@post_title}">',
			$this->recording_callback( $calls )
		);

		$this->assertSame( '<p>[body|]</p><img alt="[post_title|esc_attr]">', $result );
		$this->assertCount( 2, $calls );
		$this->assertSame( [ 'body', '' ], [ $calls[0]['tag_inner'], $calls[0]['default_helper'] ] );
		$this->assertSame( [ 'post_title', 'esc_attr' ], [ $calls[1]['tag_inner'], $calls[1]['default_helper'] ] );
	}

	public function test_tag_inner_with_helper_and_before_after_passed_intact() {
		$calls = [];

		$result = pods_magic_tags_replace_callback(
			'<span title="{@post_title,esc_html, before , after }">x</span>',
			$this->recording_callback( $calls )
		);

		$this->assertSame( '<span title="[post_title,esc_html, before , after |esc_attr]">x</span>', $result );
		$this->assertSame( 'post_title,esc_html, before , after ', $calls[0]['tag_inner'] );
		$this->assertSame( 'esc_attr', $calls[0]['default_helper'] );
	}

	public function test_adjacent_quoted_attributes() {
		$calls = [];

		$result = pods_magic_tags_replace_callback(
			'<img alt="{@alt}" title="{@title}">',
			$this->recording_callback( $calls )
		);

		$this->assertSame( '<img alt="[alt|esc_attr]" title="[title|esc_attr]">', $result );
		$this->assertCount( 2, $calls );
	}

	public function test_tag_at_start_and_end_of_string() {
		$calls = [];

		$result = pods_magic_tags_replace_callback(
			'{@start} middle {@end}',
			$this->recording_callback( $calls )
		);

		$this->assertSame( '[start|] middle [end|]', $result );
		$this->assertCount( 2, $calls );
		$this->assertSame( '', $calls[0]['default_helper'] );
		$this->assertSame( '', $calls[1]['default_helper'] );
	}

	public function test_multiline_quoted_attribute() {
		$calls = [];

		$code = "<img alt=\"line1\n{@post_title}\nline3\">";

		$result = pods_magic_tags_replace_callback( $code, $this->recording_callback( $calls ) );

		$this->assertSame( "<img alt=\"line1\n[post_title|esc_attr]\nline3\">", $result );
		$this->assertCount( 1, $calls );
		$this->assertSame( 'esc_attr', $calls[0]['default_helper'] );
	}

	public function test_escaped_quotes_inside_double_quoted_segment() {
		$calls = [];

		// Backslash-escaped quote stays inside the quoted segment matcher.
		$result = pods_magic_tags_replace_callback(
			'<span title="say \\"{@name}\\"">x</span>',
			$this->recording_callback( $calls )
		);

		$this->assertSame( '<span title="say \\"[name|esc_attr]\\"">x</span>', $result );
		$this->assertCount( 1, $calls );
		$this->assertSame( 'esc_attr', $calls[0]['default_helper'] );
	}

	public function test_empty_tag_inner() {
		$calls = [];

		$result = pods_magic_tags_replace_callback(
			'X{@}Y',
			$this->recording_callback( $calls )
		);

		$this->assertSame( 'X[|]Y', $result );
		$this->assertCount( 1, $calls );
		$this->assertSame( '', $calls[0]['tag_inner'] );
		$this->assertSame( '', $calls[0]['default_helper'] );
	}

	public function test_no_magic_tags_returns_unchanged() {
		$calls = [];
		$input = '<div class="pods">plain text &amp; entities</div>';

		$this->assertSame( $input, pods_magic_tags_replace_callback( $input, $this->recording_callback( $calls ) ) );
		$this->assertSame( [], $calls );
	}

	public function test_callback_return_is_cast_to_string() {
		$result = pods_magic_tags_replace_callback(
			'{@id}',
			static function () {
				return 42;
			}
		);

		$this->assertSame( '42', $result );
	}

	public function test_callback_null_return_becomes_empty_string() {
		$result = pods_magic_tags_replace_callback(
			'A{@missing}B',
			static function () {
				return null;
			}
		);

		$this->assertSame( 'AB', $result );
	}

	/**
	 * @dataProvider provider_replacement_matrix
	 *
	 * @param string $code            Input template.
	 * @param string $expected        Expected output from recording callback format.
	 * @param array  $expected_calls  Expected [ tag_inner, default_helper ] pairs.
	 * @param string $in_attr_helper  Optional custom in-attr helper.
	 */
	public function test_replacement_matrix( $code, $expected, array $expected_calls, $in_attr_helper = 'esc_attr' ) {
		$calls = [];

		$result = pods_magic_tags_replace_callback(
			$code,
			$this->recording_callback( $calls ),
			$in_attr_helper
		);

		$this->assertSame( $expected, $result );
		$this->assertCount( count( $expected_calls ), $calls );

		foreach ( $expected_calls as $i => $pair ) {
			$this->assertSame( $pair[0], $calls[ $i ]['tag_inner'], "call {$i} tag_inner" );
			$this->assertSame( $pair[1], $calls[ $i ]['default_helper'], "call {$i} default_helper" );
		}
	}

	public function provider_replacement_matrix() {
		return [
			'plain bare field'                 => [
				'{@name}',
				'[name|]',
				[ [ 'name', '' ] ],
			],
			// Quotes without `=` are not HTML attributes; treat the tag as bare.
			'double-quoted only tag'           => [
				'"{@name}"',
				'"[name|]"',
				[ [ 'name', '' ] ],
			],
			'single-quoted only tag'           => [
				"'{@name}'",
				"'[name|]'",
				[ [ 'name', '' ] ],
			],
			'nested-looking quotes: attr double with bare single-quoted body' => [
				'<div title="{@label}">\'{@body}\'</div>',
				'<div title="[label|esc_attr]">\'[body|]\'</div>',
				[
					[ 'label', 'esc_attr' ],
					[ 'body', '' ],
				],
			],
			'bare tag between quoted literals without tags' => [
				'"left" {@mid} "right"',
				'"left" [mid|] "right"',
				[ [ 'mid', '' ] ],
			],
			'traversal-style tag inner'        => [
				'<a href="{@related.permalink}">x</a>',
				'<a href="[related.permalink|esc_attr]">x</a>',
				[ [ 'related.permalink', 'esc_attr' ] ],
			],
			'custom helper name empty string disables attr default' => [
				'<img alt="{@post_title}">',
				'<img alt="[post_title|]">',
				[ [ 'post_title', '' ] ],
				'',
			],
			'whitespace around tag in attribute' => [
				'<img alt="  {@post_title}  ">',
				'<img alt="  [post_title|esc_attr]  ">',
				[ [ 'post_title', 'esc_attr' ] ],
			],
		];
	}

	public function test_apostrophe_in_prose_does_not_force_esc_attr() {
		$calls = [];

		$result = pods_magic_tags_replace_callback(
			"Here's {@title} and the card's {@body}",
			$this->recording_callback( $calls )
		);

		$this->assertSame( "Here's [title|] and the card's [body|]", $result );
		$this->assertCount( 2, $calls );
		$this->assertSame( '', $calls[0]['default_helper'] );
		$this->assertSame( '', $calls[1]['default_helper'] );
	}

	public function test_single_quoted_html_attribute_still_gets_esc_attr() {
		$calls = [];

		$result = pods_magic_tags_replace_callback(
			"<div class='wrap'><img alt='{@alt}'></div>",
			$this->recording_callback( $calls )
		);

		$this->assertSame( "<div class='wrap'><img alt='[alt|esc_attr]'></div>", $result );
		$this->assertCount( 1, $calls );
		$this->assertSame( 'esc_attr', $calls[0]['default_helper'] );
	}

	public function test_apostrophe_does_not_swallow_tags_across_single_quoted_attrs() {
		$calls = [];

		// Apostrophe in prose plus Fluent Forms-style single-quoted class attributes.
		$code = "Don't miss this. <div class='ff-el-group'>{@title}</div><span class='x'>{@body}</span>";

		$result = pods_magic_tags_replace_callback( $code, $this->recording_callback( $calls ) );

		$this->assertSame(
			"Don't miss this. <div class='ff-el-group'>[title|]</div><span class='x'>[body|]</span>",
			$result
		);
		$this->assertCount( 2, $calls );
		$this->assertSame( '', $calls[0]['default_helper'] );
		$this->assertSame( '', $calls[1]['default_helper'] );
	}

	public function test_real_esc_attr_callback_prevents_attribute_breakout() {
		$payload = '" onerror="alert(1)" data-x="';

		$result = pods_magic_tags_replace_callback(
			'<img alt="{@post_title}">',
			static function ( $tag_inner, $default_helper ) use ( $payload ) {
				$value = $payload;

				if ( 'esc_attr' === $default_helper ) {
					$value = esc_attr( $value );
				}

				return $value;
			}
		);

		$this->assertSame( '<img alt="' . esc_attr( $payload ) . '">', $result );
		$this->assertStringContainsString( '&quot;', $result );
		$this->assert_img_has_no_onerror_attribute( $result );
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

	public function test_bare_tag_with_real_callback_does_not_auto_esc_attr() {
		$payload = 'Tom & Jerry "quoted"';

		$result = pods_magic_tags_replace_callback(
			'Title: {@post_title}',
			static function ( $tag_inner, $default_helper ) use ( $payload ) {
				if ( '' !== $default_helper ) {
					return 'UNEXPECTED_HELPER:' . $default_helper;
				}

				return $payload;
			}
		);

		$this->assertSame( 'Title: Tom & Jerry "quoted"', $result );
	}
}
