<?php

namespace Pods_Unit_Tests\Pods\Shortcode;

use Pods_Unit_Tests\Pods_UnitTestCase;
use Pods;

/**
 * Class PodsTest
 *
 * @group pods-shortcode
 * @group pods-shortcode-pods
 */
class PodsTest extends Pods_UnitTestCase {

	/**
	 * @var string
	 */
	protected $pod_name = 'test_pods';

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
	protected $non_public_pod_name = 'test_pods_non_public';

	/**
	 * @var int
	 */
	protected $non_public_pod_id = 0;

	/**
	 * @var Pods
	 */
	protected $non_public_pod;

	/**
	 * @var string
	 */
	protected $public_cpt_pod_name = 'test_pods_public_cpt';

	/**
	 * @var int
	 */
	protected $public_cpt_pod_id = 0;

	/**
	 * @var Pods
	 */
	protected $public_cpt_pod;

	/**
	 *
	 */
	public function setUp(): void {
		parent::setUp();

		$api = pods_api();

		$this->pod_id = $api->save_pod( array(
			'type'   => 'pod',
			'name'   => $this->pod_name,
			'public' => 1,
		) );

		$params = array(
			'pod_id' => $this->pod_id,
			'name'   => 'number1',
			'type'   => 'number',
		);

		$api->save_field( $params );

		$this->pod = pods( $this->pod_name );

		$this->non_public_pod_id = $api->save_pod( array(
			'type'    => 'post_type',
			'storage' => 'meta',
			'name'    => $this->non_public_pod_name,
			'public'  => 0,
		) );

		$params = array(
			'pod_id' => $this->non_public_pod_id,
			'name'   => 'number2',
			'type'   => 'number',
		);

		$api->save_field( $params );

		$this->non_public_pod = pods( $this->non_public_pod_name );

		$this->public_cpt_pod_id = $api->save_pod( array(
			'type'    => 'post_type',
			'storage' => 'meta',
			'name'    => $this->public_cpt_pod_name,
			'public'  => 1,
		) );

		$api->save_field( array(
			'pod_id' => $this->public_cpt_pod_id,
			'name'   => 'secret_number',
			'type'   => 'number',
		) );

		$this->public_cpt_pod = pods( $this->public_cpt_pod_name );
	}

	/**
	 *
	 */
	public function tearDown(): void {
		$this->pod_id            = null;
		$this->pod               = null;
		$this->non_public_pod_id = null;
		$this->non_public_pod    = null;
		$this->public_cpt_pod_id = null;
		$this->public_cpt_pod    = null;

		unset( $_COOKIE[ 'wp-postpass_' . COOKIEHASH ] );

		pods_update_setting( 'session_auto_start', null );
		pods_update_setting( 'show_access_restricted_messages', null );
		pods_update_setting( 'show_access_admin_notices', null );
		pods_update_setting( 'dynamic_features_allow_sql_clauses', null );
		pods_transient_clear( 'pods_dynamic_features_allow_sql_clauses' );
		remove_all_filters( 'pods_session_id' );

		parent::tearDown();
	}

	/**
	 *
	 */
	public function test_shortcode_pods() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$pod_name = $this->pod_name;

		// add an item
		$this->pod->add( array(
			'name'    => 'Tatooine',
			'number1' => 5,
		) );

		// test shortcode
		$this->assertEquals( '5', do_shortcode( '[pods name="' . $pod_name . '" where="t.number1=5" orderby="t.id"]{@number1}[/pods]' ) );

		// add another item
		$this->pod->add( array(
			'name'    => 'Alderaan',
			'number1' => 7,
		) );

		// test shortcode
		$this->assertEquals( '5', do_shortcode( '[pods name="' . $pod_name . '" where="t.number1=5" orderby="t.id"]{@number1}[/pods]' ) );

		// add third item
		$this->pod->add( array(
			'name'    => 'Hoth',
			'number1' => 5,
		) );

		// test shortcode
		$this->assertEquals( '55', do_shortcode( '[pods name="' . $pod_name . '" where="t.number1=5" orderby="t.id"]{@number1}[/pods]' ) );

		// Test the pagination parameter
		/** @see http://php.net/manual/en/filter.filters.validate.php FILTER_VALIDATE_BOOLEAN */
		$this->assertStringContainsString( '<a', do_shortcode( '[pods name="' . $pod_name . '" pagination="1" limit="2"]~[/pods]' ) );
		$this->assertStringContainsString( '<a', do_shortcode( '[pods name="' . $pod_name . '" pagination="true" limit="2"]~[/pods]' ) );
		$this->assertStringContainsString( '<a', do_shortcode( '[pods name="' . $pod_name . '" pagination="on" limit="2"]~[/pods]' ) );
		$this->assertStringContainsString( '<a', do_shortcode( '[pods name="' . $pod_name . '" pagination="yes" limit="2"]~[/pods]' ) );
		$this->assertStringContainsString( '<a', do_shortcode( '[pods name="' . $pod_name . '" pagination="1" limit="2"]~[/pods]' ) );
		$this->assertStringContainsString( '<a', do_shortcode( '[pods name="' . $pod_name . '" pagination="true" limit="2"]~[/pods]' ) );

		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="0" limit="2"]~[/pods]' ) );
		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="false" limit="2"]~[/pods]' ) );
		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="off" limit="2"]~[/pods]' ) );
		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="no" limit="2"]~[/pods]' ) );
		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="0" limit="2"]~[/pods]' ) );
		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="false" limit="2"]~[/pods]' ) );
		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="-1" limit="2"]~[/pods]' ) );
		$this->assertEquals( '~~', do_shortcode( '[pods name="' . $pod_name . '" pagination="xyzzy" limit="2"]~[/pods]' ) );

		// Not enough records to trigger pagination even if on
		$this->assertStringNotContainsString( '<a', do_shortcode( '[pods name="' . $pod_name . '" pagination="1" limit="100"]~[/pods]' ) );

		/** @link https://github.com/pods-framework/pods/pull/2807 */
		$this->assertEquals( '57', do_shortcode( '[pods name="' . $pod_name . '" page="1" limit="2" orderby="t.id"]{@number1}[/pods]' ) );
		$this->assertEquals( '5', do_shortcode( '[pods name="' . $pod_name . '" page="2" limit="2" orderby="t.id"]{@number1}[/pods]' ) );
	}

	/**
	 * PR 2339
	 *
	 * @link  https://github.com/pods-framework/pods/pull/2339
	 * @since 2.8.0
	 */
	public function test_shortcode_pods_field_in_shortcode() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$pod_name = $this->pod_name;

		// add an item
		$this->pod->add( array(
			'name'    => 'Dagobah',
			'number1' => 5,
		) );

		// test shortcode
		$this->assertEquals( '5', do_shortcode( '[pods name="' . $pod_name . '" where="t.number1=5" field="number1"]' ) );
	}

	/**
	 * PODS_SHORTCODE_ALLOW_EVALUATE_TAGS allows current-user email magic tags in WHERE.
	 */
	public function test_shortcode_where_evaluates_current_user_email_magic_tag_when_allowed() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$api = pods_api();

		$api->save_field( [
			'pod_id' => $this->pod_id,
			'name'   => 'book_author_email',
			'type'   => 'text',
		] );

		$user_id = $this->factory()->user->create( [
			'role'       => 'subscriber',
			'user_email' => 'subscriber-where@example.com',
		] );

		$user = get_userdata( $user_id );

		$this->pod->add( [
			'name'              => 'The Lord of the Rings',
			'book_author_email' => $user->user_email,
		] );

		$this->pod->add( [
			'name'              => 'Dune',
			'book_author_email' => 'other@example.com',
		] );

		wp_set_current_user( $user_id );

		$allow_evaluate = static function () {
			return true;
		};

		add_filter( 'pods_shortcode_allow_evaluate_tags', $allow_evaluate );

		$output = pods_shortcode( [
			'name'            => $this->pod_name,
			'where'           => 't.book_author_email = "{@user.user_email}"',
			'template_custom' => 'Book: {@name}',
		] );

		remove_filter( 'pods_shortcode_allow_evaluate_tags', $allow_evaluate );

		$this->assertStringContainsString( 'Book: The Lord of the Rings', $output );
		$this->assertStringNotContainsString( 'Book: Dune', $output );
	}

	/**
	 * Without evaluate-tags allowed, user email magic tags stay literal in WHERE.
	 */
	public function test_shortcode_where_does_not_evaluate_user_email_magic_tag_when_disallowed() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$api = pods_api();

		$api->save_field( [
			'pod_id' => $this->pod_id,
			'name'   => 'book_author_email_literal',
			'type'   => 'text',
		] );

		$user_id = $this->factory()->user->create( [
			'role'       => 'subscriber',
			'user_email' => 'subscriber-literal@example.com',
		] );

		$user = get_userdata( $user_id );

		$this->pod->add( [
			'name'                      => 'The Hobbit',
			'book_author_email_literal' => $user->user_email,
		] );

		wp_set_current_user( $user_id );

		$disallow_evaluate = static function () {
			return false;
		};

		add_filter( 'pods_shortcode_allow_evaluate_tags', $disallow_evaluate, 100 );

		$output = pods_shortcode( [
			'name'            => $this->pod_name,
			'where'           => 't.book_author_email_literal = "{@user.user_email}"',
			'template_custom' => 'Book: {@name}',
		] );

		remove_filter( 'pods_shortcode_allow_evaluate_tags', $disallow_evaluate, 100 );

		$this->assertStringNotContainsString( 'Book: The Hobbit', $output );
	}

	/**
	 * Template output keeps password magic tags masked for the current user.
	 */
	public function test_shortcode_template_does_not_leak_current_user_password_magic_tag() {
		$user_id = $this->factory()->user->create( [
			'role'       => 'subscriber',
			'user_email' => 'subscriber-template@example.com',
		] );

		wp_set_current_user( $user_id );

		$user = get_userdata( $user_id );

		$this->pod->add( [
			'name' => 'Template Item',
		] );

		$allow_evaluate = static function () {
			return true;
		};

		add_filter( 'pods_shortcode_allow_evaluate_tags', $allow_evaluate );

		$output = pods_shortcode( [
			'name'            => $this->pod_name,
			'template_custom' => 'Pass:{@user.user_pass};Email:{@user.user_email}',
		] );

		remove_filter( 'pods_shortcode_allow_evaluate_tags', $allow_evaluate );

		$this->assertStringNotContainsString( (string) $user->user_pass, $output );
		$this->assertStringContainsString( 'Pass:' . pods_access_bleep_placeholder(), $output );
		$this->assertStringContainsString( 'Email:' . $user->user_email, $output );
	}

	/**
	 * Real sensitive column identifiers in WHERE remain blocked / cleared.
	 */
	public function test_shortcode_where_blocks_real_sensitive_user_column_identifier() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$this->pod->add( [
			'name' => 'Sensitive Column Item',
		] );

		wp_set_current_user( 1 );

		$where = 'post_author.user_email = "admin@example.com"';

		$this->assertTrue( pods_access_sql_fragment_has_sensitive_column( $where ) );
		$this->assertFalse( pods_access_sql_fragment_is_allowed( $where, 'WHERE' ) );

		$output = pods_shortcode( [
			'name'            => $this->pod_name,
			'where'           => $where,
			'template_custom' => 'Book: {@name}',
		] );

		/*
		 * The sensitive-column clause is cleared before find(), so the list still
		 * renders instead of querying against user_email.
		 */
		$this->assertStringContainsString( 'Book: Sensitive Column Item', $output );
	}

	/**
	 * Empty magic tags cannot stitch sensitive column names past SQL evaluation.
	 */
	public function test_shortcode_where_blocks_sensitive_column_stitched_with_empty_magic_tag() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$this->pod->add( [
			'name' => 'Stitch Guard Item',
		] );

		wp_set_current_user( 1 );

		/*
		 * Build without literal braces so Codeception's parser stays balanced.
		 * user_{@empty}email collapses to user_email when the tag is empty.
		 */
		$empty_tag = chr( 123 ) . '@get.missing_empty_tag' . chr( 125 );
		$where     = 'user_' . $empty_tag . 'email = "1234"';

		$this->assertTrue( pods_access_sql_fragment_has_sensitive_column( $where ) );

		$allow_evaluate = static function () {
			return true;
		};

		add_filter( 'pods_shortcode_allow_evaluate_tags', $allow_evaluate );

		$evaluated_sql = null;

		$capture_evaluated = static function ( $evaluated, $deprecated, $statement ) use ( &$evaluated_sql ) {
			$evaluated_sql = $evaluated;

			return $evaluated;
		};

		add_filter( 'pods_evaluate_tags_sql', $capture_evaluated, 10, 3 );

		$captured_tags = null;

		$capture_tags = static function ( $tags ) use ( &$captured_tags ) {
			$captured_tags = $tags['where'] ?? null;

			return $tags;
		};

		add_filter( 'pods_shortcode', $capture_tags );

		$output = pods_shortcode( [
			'name'            => $this->pod_name,
			'where'           => $where,
			'template_custom' => 'Book: {@name}',
		] );

		remove_filter( 'pods_shortcode', $capture_tags );
		remove_filter( 'pods_evaluate_tags_sql', $capture_evaluated, 10 );
		remove_filter( 'pods_shortcode_allow_evaluate_tags', $allow_evaluate );

		/*
		 * Pre-evaluation clear should null the clause; evaluation must not produce
		 * a usable sensitive-column WHERE either.
		 */
		$this->assertNull( $captured_tags );
		$this->assertTrue(
			null === $evaluated_sql || '' === $evaluated_sql || pods_access_sql_fragment_has_sensitive_column( (string) $evaluated_sql ),
			'Evaluated SQL must not bypass the sensitive-column guard.'
		);
		$this->assertStringContainsString( 'Book: Stitch Guard Item', $output );

		/*
		 * Direct evaluation path: raw empty substitution that forms user_email is rejected
		 * before prepared SQL can hide the identifier behind empty quotes.
		 */
		$evaluated_direct = pods_evaluate_tags_sql( $where );

		$this->assertSame( '', $evaluated_direct );
	}

	/**
	 * User-extended pod content renders when dynamic features are allowed and unrestricted.
	 *
	 * User pods inherit dynamic_features_allow from public status (false), so allow must be
	 * enabled explicitly along with unrestricted display.
	 */
	public function test_shortcode_pods_with_user_extended_pod_and_unrestricted_display() {
		$api = pods_api();
		$pod = $api->load_pod( [ 'name' => 'user' ] );

		if ( ! $pod || 'user' !== $pod['type'] ) {
			$pod_id = $api->save_pod( [
				'name'                      => 'user',
				'type'                      => 'user',
				'storage'                   => 'meta',
				'dynamic_features_allow'    => 1,
				'restrict_dynamic_features' => 0,
			] );
		} else {
			$pod_id = $pod['id'];
			$pod->set_arg( 'dynamic_features_allow', 1 );
			$pod->set_arg( 'restrict_dynamic_features', 0 );
			$api->save_pod( $pod->get_args() );
		}

		$api->save_field( [
			'pod_id' => $pod_id,
			'name'   => 'book_title',
			'type'   => 'text',
		] );

		$user_id = $this->factory()->user->create( [ 'role' => 'subscriber' ] );

		update_user_meta( $user_id, 'book_title', 'The Hobbit' );

		wp_set_current_user( 0 );
		pods_static_cache_clear();

		$output = do_shortcode(
			sprintf(
				'[pods name="user" id="%d" template_custom="Book: {@book_title}"]',
				$user_id
			)
		);

		$this->assertStringContainsString( 'Book: The Hobbit', $output );
		$this->assertStringNotContainsString( 'pods:access-notices', $output );
	}

	/**
	 * Extended page pods with WP Default dynamic features inherit as public.
	 *
	 * Core pages are public but not publicly_queryable; logged-out visitors should still
	 * see unrestricted shortcode output without an access notice.
	 */
	public function test_shortcode_pods_with_page_extended_pod_wp_default_and_unrestricted_display() {
		$api = pods_api();
		$pod = $api->load_pod( [ 'name' => 'page' ] );

		if ( ! $pod || 'page' !== $pod['name'] ) {
			$pod_id = $api->save_pod( [
				'name'                      => 'page',
				'type'                      => 'post_type',
				'storage'                   => 'meta',
				'create_extend'             => 'extend',
				'dynamic_features_allow'    => 'inherit',
				'restrict_dynamic_features' => 0,
			] );
		} else {
			$pod_id = $pod['id'];
			$pod->set_arg( 'dynamic_features_allow', 'inherit' );
			$pod->set_arg( 'restrict_dynamic_features', 0 );
			$api->save_pod( $pod->get_args() );
		}

		$api->save_field( [
			'pod_id' => $pod_id,
			'name'   => 'page_book_title',
			'type'   => 'text',
		] );

		$page_id = $this->factory()->post->create( [
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Page shortcode test',
		] );

		update_post_meta( $page_id, 'page_book_title', 'Page Hobbit' );

		wp_set_current_user( 0 );
		pods_static_cache_clear();

		$this->assertTrue(
			pods_is_type_public( [
				'object_type' => 'post_type',
				'object_name' => 'page',
			] )
		);

		$page_pod = $api->load_pod( [ 'name' => 'page' ] );

		$this->assertTrue( pods_can_use_dynamic_features( $page_pod ) );

		$output = do_shortcode(
			sprintf(
				'[pods name="page" id="%d" template_custom="Book: {@page_book_title}"]',
				$page_id
			)
		);

		$this->assertStringContainsString( 'Book: Page Hobbit', $output );
		$this->assertStringNotContainsString( 'pods:access-notices', $output );
	}

	/**
	 * Object access check applies to user-extended pod content with restricted dynamic features.
	 */
	public function test_shortcode_pods_user_extended_pod_still_denies_restricted_display() {
		$api = pods_api();
		$pod = $api->load_pod( [ 'name' => 'user' ] );

		if ( ! $pod || 'user' !== $pod['type'] ) {
			$pod_id = $api->save_pod( [
				'name'                      => 'user',
				'type'                      => 'user',
				'storage'                   => 'meta',
				'restrict_dynamic_features' => 1,
			] );
		} else {
			$pod_id = $pod['id'];
			$pod->set_arg( 'restrict_dynamic_features', 1 );
			$api->save_pod( $pod->get_args() );
		}

		$api->save_field( [
			'pod_id' => $pod_id,
			'name'   => 'book_title',
			'type'   => 'text',
		] );

		$user_id = $this->factory()->user->create( [ 'role' => 'subscriber' ] );

		update_user_meta( $user_id, 'book_title', 'Private Book' );

		wp_set_current_user( 0 );
		pods_static_cache_clear();
		pods_update_setting( 'show_access_restricted_messages', '1' );

		$output = do_shortcode(
			sprintf(
				'[pods name="user" id="%d" template_custom="Book: {@book_title}"]',
				$user_id
			)
		);

		$this->assertStringNotContainsString( 'Private Book', $output );
		$this->assertStringContainsString( 'pods:access-notices', $output );
	}

	/**
	 * Admin notice renders for public content with restricted dynamic features.
	 */
	public function test_shortcode_pods_with_public_cpt_and_restricted_display_still_checks_access() {
		pods_update_setting( 'show_access_admin_notices', '1' );

		$pod = pods_api()->load_pod( [ 'name' => $this->public_cpt_pod_name ] );
		$pod->set_arg( 'restrict_dynamic_features', 1 );
		$pod->set_arg( 'restricted_dynamic_features', [ 'display', 'form' ] );
		pods_api()->save_pod( $pod->get_args() );

		$item_id = $this->public_cpt_pod->add( [
			'name'          => 'Restricted public item',
			'secret_number' => 334,
			'post_status'   => 'publish',
		] );

		wp_set_current_user( 1 );
		pods_static_cache_clear();

		$output = do_shortcode(
			sprintf(
				'[pods name="%s" id="%d"]{@secret_number}[/pods]',
				$this->public_cpt_pod_name,
				$item_id
			)
		);

		$this->assertStringContainsString( '334', $output );
		$this->assertStringContainsString( 'pods:access-notices/admin/message', $output );
	}

	/**
	 * Access notice renders for non-public content with unrestricted dynamic features.
	 */
	public function test_shortcode_pods_with_non_public_cpt_and_unrestricted_display_requires_access() {
		$pod = pods_api()->load_pod( [ 'name' => $this->non_public_pod_name ] );
		$pod->set_arg( 'restrict_dynamic_features', 0 );
		pods_api()->save_pod( $pod->get_args() );

		$item_id = $this->non_public_pod->add( [
			'name'        => 'Unrestricted private item',
			'number2'     => 556,
			'post_status' => 'publish',
		] );

		wp_set_current_user( 0 );
		pods_static_cache_clear();
		pods_update_setting( 'show_access_restricted_messages', '1' );

		$output = do_shortcode(
			sprintf(
				'[pods name="%s" id="%d"]{@number2}[/pods]',
				$this->non_public_pod_name,
				$item_id
			)
		);

		$this->assertStringNotContainsString( '556', $output );
		$this->assertStringContainsString( 'pods:access-notices/user/message', $output );
	}

	public function test_shortcode_pods_with_non_public_cpt() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$pod_name = $this->non_public_pod_name;

		// add an item
		$this->non_public_pod->add( [
			'name'        => 'Dagobah',
			'number2'     => 555,
			'post_status' => 'publish',
		] );

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" where="number2.meta_value=555"]{@number2}[/pods]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/hidden-by-setting ', $output );
		$this->assertStringNotContainsString( '555', $output );
	}

	public function test_shortcode_pods_with_non_public_cpt_using_field_returns_empty() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$pod_name = $this->non_public_pod_name;

		// add an item
		$this->non_public_pod->add( [
			'name'        => 'Dagobah',
			'number2'     => 555,
			'post_status' => 'publish',
		] );

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" where="number2.meta_value=555" field="number2"]' );

		$this->assertEquals( '', $output );
	}

	public function test_shortcode_pods_with_non_public_cpt_and_user_without_access() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$new_user_id = wp_insert_user( [
			'user_login' => 'testcontributor',
			'user_email' => 'testcontributor@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'contributor',
		] );

		wp_set_current_user( $new_user_id );

		$pod_name = $this->non_public_pod_name;

		// add an item
		$this->non_public_pod->add( [
			'name'        => 'Dagobah',
			'number2'     => 555,
			'post_status' => 'publish',
		] );

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" where="number2.meta_value=555"]{@number2}[/pods]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/hidden-by-setting ', $output );
		$this->assertStringNotContainsString( '555', $output );
	}

	public function test_shortcode_pods_with_non_public_cpt_and_user_without_access_and_access_error_disabled() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		$new_user_id = wp_insert_user( [
			'user_login' => 'testcontributor',
			'user_email' => 'testcontributor@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'contributor',
		] );

		wp_set_current_user( $new_user_id );

		$pod_name = $this->non_public_pod_name;

		// add an item
		$this->non_public_pod->add( [
			'name'        => 'Dagobah',
			'number2'     => 555,
			'post_status' => 'publish',
		] );

		pods_update_setting( 'show_access_restricted_messages', '0' );

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" where="number2.meta_value=555"]{@number2}[/pods]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/hidden-by-setting ', $output );
		$this->assertStringNotContainsString( '555', $output );
	}

	public function test_shortcode_pods_with_non_public_cpt_and_admin_user_with_access_and_notice_hidden_by_setting() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		pods_update_setting( 'show_access_admin_notices', '0' );

		wp_set_current_user( 1 );

		$pod_name = $this->non_public_pod_name;

		// add an item
		$this->non_public_pod->add( [
			'name'        => 'Dagobah',
			'number2'     => 555,
			'post_status' => 'publish',
		] );

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" where="number2.meta_value=555"]{@number2}[/pods]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/admin/hidden-by-setting ', $output );
		$this->assertStringContainsString( '555', $output );
	}

	public function test_shortcode_pods_with_non_public_cpt_and_admin_user_with_access_and_notice_hidden_by_pod() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		pods_update_setting( 'show_access_admin_notices', '1' );
		pods_api()->save_pod( [ 'id' => $this->non_public_pod_id, 'show_access_admin_notices' => '0' ] );

		wp_set_current_user( 1 );

		$pod_name = $this->non_public_pod_name;

		// add an item
		$this->non_public_pod->add( [
			'name'        => 'Dagobah',
			'number2'     => 555,
			'post_status' => 'publish',
		] );

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" where="number2.meta_value=555"]{@number2}[/pods]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/admin/hidden-by-pod ', $output );
		$this->assertStringContainsString( '555', $output );
	}

	public function test_shortcode_pods_with_non_public_cpt_and_admin_user_with_access_and_notice_shown() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );

		pods_update_setting( 'show_access_admin_notices', '1' );
		pods_api()->save_pod( [ 'id' => $this->non_public_pod_id, 'show_access_admin_notices' => '1' ] );

		wp_set_current_user( 1 );

		$pod_name = $this->non_public_pod_name;

		// add an item
		$this->non_public_pod->add( [
			'name'        => 'Dagobah',
			'number2'     => 555,
			'post_status' => 'publish',
		] );

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" where="number2.meta_value=555"]{@number2}[/pods]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/admin/message ', $output );
		$this->assertStringContainsString( '555', $output );
	}

	public function test_shortcode_pods_form() {
		$pod_name = $this->pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( 'Anonymous form submissions are not enabled for this site', $output );
	}

	public function test_shortcode_pods_form_with_anon_enabled() {
		pods_update_setting( 'session_auto_start', '1' );

		$pod_name = $this->pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( 'Anonymous form submissions are not compatible with sessions on this site', $output );
	}

	public function test_shortcode_pods_form_with_anon_enabled_and_compatible() {
		pods_update_setting( 'session_auto_start', '1' );

		add_filter( 'pods_session_id', static function() { return 'testsession'; } );

		$pod_name = $this->pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_logged_in() {
		wp_set_current_user( 1 );

		$pod_name = $this->pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_with_error_hidden_by_setting() {
		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/hidden-by-setting ', $output );
		$this->assertStringNotContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_with_error_shown_by_global() {
		pods_update_setting( 'show_access_restricted_messages', '1' );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/message ', $output );
		$this->assertStringNotContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_with_error_hidden_by_pod() {
		pods_update_setting( 'show_access_restricted_messages', '1' );
		pods_api()->save_pod( [ 'id' => $this->non_public_pod_id, 'show_access_restricted_messages' => '0' ] );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/hidden-by-pod ', $output );
		$this->assertStringNotContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_with_error_shown_by_pod() {
		pods_update_setting( 'show_access_restricted_messages', '1' );
		pods_api()->save_pod( [ 'id' => $this->non_public_pod_id, 'show_access_restricted_messages' => '1' ] );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/message ', $output );
		$this->assertStringNotContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_and_user_without_access_with_error_hidden() {
		$new_user_id = wp_insert_user( [
			'user_login' => 'testcontributor',
			'user_email' => 'testcontributor@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'contributor',
		] );

		wp_set_current_user( $new_user_id );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/hidden-by-setting ', $output );
		$this->assertStringNotContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_and_user_without_access_with_error_shown() {
		pods_update_setting( 'show_access_restricted_messages', '1' );
		pods_api()->save_pod( [ 'id' => $this->non_public_pod_id, 'show_access_restricted_messages' => '1' ] );

		$new_user_id = wp_insert_user( [
			'user_login' => 'testcontributor',
			'user_email' => 'testcontributor@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'contributor',
		] );

		wp_set_current_user( $new_user_id );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/message ', $output );
		$this->assertStringNotContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_and_user_without_access_and_access_error_hidden() {
		$new_user_id = wp_insert_user( [
			'user_login' => 'testcontributor',
			'user_email' => 'testcontributor@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'contributor',
		] );

		wp_set_current_user( $new_user_id );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/user/hidden-by-setting ', $output );
		$this->assertStringNotContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_and_admin_user_with_access_and_notice_hidden_by_setting() {
		pods_update_setting( 'show_access_admin_notices', '0' );

		wp_set_current_user( 1 );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/admin/hidden-by-setting ', $output );
		$this->assertStringContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_and_admin_user_with_access_and_notice_hidden_by_pod() {
		pods_update_setting( 'show_access_admin_notices', '1' );
		pods_api()->save_pod( [ 'id' => $this->non_public_pod_id, 'show_access_admin_notices' => '0' ] );

		wp_set_current_user( 1 );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/admin/hidden-by-pod ', $output );
		$this->assertStringContainsString( '<form', $output );
	}

	public function test_shortcode_pods_form_with_non_public_cpt_and_admin_user_with_access_and_notice_shown() {
		pods_update_setting( 'show_access_admin_notices', '1' );
		pods_api()->save_pod( [ 'id' => $this->non_public_pod_id, 'show_access_admin_notices' => '1' ] );

		wp_set_current_user( 1 );

		$pod_name = $this->non_public_pod_name;

		// test shortcode
		$output = do_shortcode( '[pods name="' . $pod_name . '" form="1"]' );

		$this->assertStringContainsString( '<!-- pods:access-notices/admin/message ', $output );
		$this->assertStringContainsString( '<form', $output );
	}

	private function set_post_password_cookie( string $password ) {
		require_once ABSPATH . WPINC . '/class-phpass.php';
		$hasher = new \PasswordHash( 8, true );

		$_COOKIE['wp-postpass_' . COOKIEHASH] = $hasher->HashPassword( wp_unslash( $password ) );
	}

	public function test_shortcode_pods_field_hides_password_protected_public_cpt_without_cookie() {
		$item_id = $this->public_cpt_pod->add( [
			'name'          => 'Protected item',
			'secret_number' => 777,
			'post_status'   => 'publish',
			'post_password' => 'secretpass',
		] );

		$this->assertIsInt( $item_id );

		$output = do_shortcode(
			'[pods name="' . $this->public_cpt_pod_name . '" id="' . $item_id . '" field="secret_number"]'
		);

		$this->assertSame( '', $output );
	}

	public function test_shortcode_pods_field_shows_password_protected_public_cpt_with_cookie() {
		$item_id = $this->public_cpt_pod->add( [
			'name'          => 'Protected item unlocked',
			'secret_number' => 888,
			'post_status'   => 'publish',
			'post_password' => 'secretpass',
		] );

		$this->assertIsInt( $item_id );

		$this->set_post_password_cookie( 'secretpass' );

		$output = do_shortcode(
			'[pods name="' . $this->public_cpt_pod_name . '" id="' . $item_id . '" field="secret_number"]'
		);

		$this->assertSame( '888', $output );
	}

	public function test_shortcode_pods_template_hides_password_protected_public_cpt_without_cookie() {
		$item_id = $this->public_cpt_pod->add( [
			'name'          => 'Protected template item',
			'secret_number' => 999,
			'post_status'   => 'publish',
			'post_password' => 'secretpass',
		] );

		$this->assertIsInt( $item_id );

		$output = do_shortcode(
			'[pods name="' . $this->public_cpt_pod_name . '" id="' . $item_id . '"]{@secret_number}[/pods]'
		);

		$this->assertStringNotContainsString( '999', $output );
	}

	public function test_shortcode_pods_field_hides_private_public_cpt_for_anonymous() {
		$item_id = $this->public_cpt_pod->add( [
			'name'          => 'Private item',
			'secret_number' => 111,
			'post_status'   => 'private',
		] );

		$this->assertIsInt( $item_id );

		wp_set_current_user( 0 );

		$output = do_shortcode(
			'[pods name="' . $this->public_cpt_pod_name . '" id="' . $item_id . '" field="secret_number"]'
		);

		$this->assertSame( '', $output );
	}

	public function test_shortcode_pods_field_hides_draft_public_cpt_for_anonymous() {
		$item_id = $this->public_cpt_pod->add( [
			'name'          => 'Draft item',
			'secret_number' => 222,
			'post_status'   => 'draft',
		] );

		$this->assertIsInt( $item_id );

		wp_set_current_user( 0 );

		$output = do_shortcode(
			'[pods name="' . $this->public_cpt_pod_name . '" id="' . $item_id . '" field="secret_number"]'
		);

		$this->assertSame( '', $output );
	}

	public function test_shortcode_pods_form_denies_subscriber_edit_on_admin_owned_public_cpt() {
		wp_set_current_user( 1 );

		$item_id = $this->public_cpt_pod->add( [
			'name'          => 'Admin owned item',
			'secret_number' => 333,
			'post_status'   => 'publish',
			'post_author'   => 1,
		] );

		$this->assertIsInt( $item_id );

		$subscriber_id = wp_insert_user( [
			'user_login' => 'testsubscriber_form_' . wp_generate_password( 6, false ),
			'user_email' => 'testsubscriber_form_' . wp_generate_password( 6, false ) . '@test.local',
			'user_pass'  => 'hayyyyyy',
			'role'       => 'subscriber',
		] );

		$this->assertIsInt( $subscriber_id );

		wp_set_current_user( $subscriber_id );

		$output = do_shortcode(
			'[pods name="' . $this->public_cpt_pod_name . '" id="' . $item_id . '" form="1"]'
		);

		$this->assertStringNotContainsString( '<form', $output );
		$this->assertStringNotContainsString( '_pods_nonce', $output );
	}

	/**
	 * field / related_field / link_field must be normalized to strings before
	 * pods_shortcode continues into field()/display() paths.
	 */
	public function test_shortcode_restricts_field_tags_to_strings() {
		$item_id = $this->pod->add( [
			'name'    => 'Field tag normalization',
			'number1' => 42,
		] );

		$this->assertIsInt( $item_id );

		$captured = null;

		$capture = static function ( $tags ) use ( &$captured ) {
			$captured = [
				'field'         => $tags['field'] ?? null,
				'related_field' => $tags['related_field'] ?? null,
				'link_field'    => $tags['link_field'] ?? null,
			];

			return $tags;
		};

		add_filter( 'pods_shortcode', $capture );

		/*
		 * Array with a name key is reduced to that string so field()/display()
		 * never receive a structured value.
		 */
		pods_shortcode( [
			'name'          => $this->pod_name,
			'id'            => $item_id,
			'context'       => 'field',
			'field'         => [ 'name' => 'number1', 'type' => 'number' ],
			'related_field' => [ 'name' => 'related_thing' ],
			'link_field'    => [ 'name' => 'permalink' ],
		] );

		$this->assertSame(
			[
				'field'         => 'number1',
				'related_field' => 'related_thing',
				'link_field'    => 'permalink',
			],
			$captured
		);

		/*
		 * Non-string values without a name key are cleared so they cannot be
		 * passed into field()/display() later.
		 */
		pods_shortcode( [
			'name'          => $this->pod_name,
			'id'            => $item_id,
			'context'       => 'field',
			'field'         => [ 'type' => 'number' ],
			'related_field' => [ 'id' => 1 ],
			'link_field'    => 123,
		] );

		$this->assertSame(
			[
				'field'         => null,
				'related_field' => null,
				'link_field'    => null,
			],
			$captured
		);

		/*
		 * Plain strings are left alone.
		 */
		pods_shortcode( [
			'name'          => $this->pod_name,
			'id'            => $item_id,
			'context'       => 'field',
			'field'         => 'number1',
			'related_field' => 'related_thing',
			'link_field'    => 'permalink',
		] );

		$this->assertSame(
			[
				'field'         => 'number1',
				'related_field' => 'related_thing',
				'link_field'    => 'permalink',
			],
			$captured
		);

		remove_filter( 'pods_shortcode', $capture );

		$this->assertSame(
			'42',
			pods_shortcode( [
				'name'    => $this->pod_name,
				'id'      => $item_id,
				'context' => 'field',
				'field'   => [ 'name' => 'number1' ],
			] )
		);
	}

	/**
	 * Nested field.name arrays are cleared; col maps to field before string normalization;
	 * extra keys like params on a name-shaped array are dropped when reducing to the name string.
	 */
	public function test_shortcode_clears_nested_field_name_and_col_arrays() {
		$item_id = $this->pod->add( [
			'name'    => 'Nested field tag normalization',
			'number1' => 42,
		] );

		$this->assertIsInt( $item_id );

		$captured = null;

		$capture = static function ( $tags ) use ( &$captured ) {
			$captured = [
				'field' => $tags['field'] ?? null,
				'col'   => $tags['col'] ?? null,
			];

			return $tags;
		};

		add_filter( 'pods_shortcode', $capture );

		pods_shortcode( [
			'name'    => $this->pod_name,
			'id'      => $item_id,
			'context' => 'field',
			'field'   => [
				'name' => [
					'name'   => 'number1',
					'params' => [
						'sql' => 'UPDATE wp_options SET option_value = 1 WHERE option_name = "blogname"',
					],
				],
			],
		] );

		$this->assertSame(
			[
				'field' => null,
				'col'   => null,
			],
			$captured
		);

		pods_shortcode( [
			'name'    => $this->pod_name,
			'id'      => $item_id,
			'context' => 'field',
			'col'     => [
				'name'   => 'number1',
				'params' => [
					'sql' => 'UPDATE wp_options SET option_value = 1 WHERE option_name = "blogname"',
				],
			],
		] );

		$this->assertSame(
			[
				'field' => 'number1',
				'col'   => null,
			],
			$captured
		);

		pods_shortcode( [
			'name'    => $this->pod_name,
			'id'      => $item_id,
			'context' => 'field',
			'col'     => [
				'name' => [
					'name'   => 'number1',
					'params' => [
						'sql' => 'UPDATE wp_options SET option_value = 1 WHERE option_name = "blogname"',
					],
				],
			],
		] );

		$this->assertSame(
			[
				'field' => null,
				'col'   => null,
			],
			$captured
		);

		remove_filter( 'pods_shortcode', $capture );

		$this->assertSame(
			'42',
			pods_shortcode( [
				'name'    => $this->pod_name,
				'id'      => $item_id,
				'context' => 'field',
				'col'     => [
					'name'   => 'number1',
					'params' => [
						'sql' => 'UPDATE wp_options SET option_value = 1 WHERE option_name = "blogname"',
					],
				],
			] )
		);

		$blogname_before = get_option( 'blogname' );

		$nested_output = pods_shortcode( [
			'name'    => $this->pod_name,
			'id'      => $item_id,
			'context' => 'field',
			'field'   => [
				'name' => [
					'name'   => 'number1',
					'params' => [
						'sql' => 'UPDATE wp_options SET option_value = 1 WHERE option_name = "blogname"',
					],
				],
			],
		] );

		$this->assertNotSame( '42', $nested_output );
		$this->assertSame( $blogname_before, get_option( 'blogname' ) );
	}

	/**
	 * Sensitive columns are cleared from select/where/orderby/having before queries run.
	 */
	public function test_shortcode_clears_sensitive_relation_sql_clauses() {
		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );
		pods_transient_clear( 'pods_dynamic_features_allow_sql_clauses' );

		$author_id = self::factory()->user->create( [
			'role'       => 'administrator',
			'user_login' => 'pods_sql_author_' . wp_generate_password( 6, false ),
			'user_pass'  => 'hayyyyyy',
		] );

		$item_id = self::factory()->post->create( [
			'post_type'   => $this->public_cpt_pod_name,
			'post_status' => 'publish',
			'post_title'  => 'Sensitive SQL clause post',
			'post_author' => $author_id,
		] );

		$this->assertIsInt( $item_id );

		$captured = null;

		$capture = static function ( $tags ) use ( &$captured ) {
			$captured = [
				'select'  => $tags['select'] ?? null,
				'where'   => $tags['where'] ?? null,
				'orderby' => $tags['orderby'] ?? null,
				'having'  => $tags['having'] ?? null,
			];

			return $tags;
		};

		add_filter( 'pods_shortcode', $capture );

		pods_shortcode( [
			'name'    => $this->public_cpt_pod_name,
			'select'  => 't.ID, post_author.user_pass',
			'where'   => 'post_author.user_pass LIKE \'%$\'',
			'orderby' => 'post_author.user_login',
			'having'  => 'post_author.session_tokens IS NOT NULL',
		] );

		$this->assertSame(
			[
				'select'  => null,
				'where'   => null,
				'orderby' => null,
				'having'  => null,
			],
			$captured
		);

		remove_filter( 'pods_shortcode', $capture );

		$output = do_shortcode(
			'[pods name="' . $this->public_cpt_pod_name . '" where="post_author.ID = ' . (int) $author_id . '" orderby="post_author.display_name"]{@ID}[/pods]'
		);

		$this->assertSame( (string) $item_id, $output );
	}

	/**
	 * Array id values must not reach find() as SQL overrides.
	 */
	public function test_shortcode_rejects_array_id_with_sql() {
		global $wpdb;

		$marker = 'shortcode_array_id_' . wp_generate_password( 8, false );

		$item_id = self::factory()->post->create( [
			'post_type'   => $this->public_cpt_pod_name,
			'post_status' => 'publish',
			'post_title'  => $marker,
		] );

		$this->assertIsInt( $item_id );

		$output = pods_shortcode( [
			'name'    => $this->public_cpt_pod_name,
			'id'      => [
				'sql' => 'SELECT * FROM ' . $wpdb->posts . ' WHERE ID = ' . (int) $item_id,
			],
			'context' => 'field',
			'field'   => 'post_title',
		] );

		$this->assertStringNotContainsString( $marker, (string) $output );
	}

	/**
	 * Array slug values must not reach find() as SQL overrides.
	 */
	public function test_shortcode_rejects_array_slug_with_sql() {
		global $wpdb;

		$marker = 'shortcode_array_slug_' . wp_generate_password( 8, false );

		$item_id = self::factory()->post->create( [
			'post_type'   => $this->public_cpt_pod_name,
			'post_status' => 'publish',
			'post_title'  => $marker,
		] );

		$this->assertIsInt( $item_id );

		$output = pods_shortcode( [
			'name'    => $this->public_cpt_pod_name,
			'slug'    => [
				'sql' => 'SELECT * FROM ' . $wpdb->posts . ' WHERE ID = ' . (int) $item_id,
			],
			'context' => 'field',
			'field'   => 'post_title',
		] );

		$this->assertStringNotContainsString( $marker, (string) $output );
	}

}
