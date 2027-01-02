<?php

namespace Pods_Unit_Tests\Pods\Field;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsField_File;
use ReflectionProperty;

/**
 * @group              pods-field
 * @group              pods-field-file
 * @coversDefaultClass PodsField_File
 */
class PodsField_FileTest extends Pods_UnitTestCase {

	/**
	 * @var PodsField_File
	 */
	private $field;

	public function setUp(): void {
		parent::setUp();

		$this->field = new PodsField_File();
	}

	public function tearDown(): void {
		$this->set_tmp_upload_dir( null );

		wp_set_current_user( 0 );

		if ( function_exists( 'set_current_screen' ) ) {
			set_current_screen( 'front' );
		}

		unset( $GLOBALS['post'], $this->field );

		parent::tearDown();
	}

	/**
	 * Set the private static PodsField_File::$tmp_upload_dir used by
	 * filter_upload_dir() (only settable internally during an upload).
	 *
	 * @param string|null $value
	 */
	private function set_tmp_upload_dir( $value ) {
		$property = new ReflectionProperty( 'PodsField_File', 'tmp_upload_dir' );
		$property->setAccessible( true );
		$property->setValue( null, $value );
	}

	/**
	 * A representative WordPress upload directory array.
	 *
	 * @return array
	 */
	private function get_uploads_fixture() {
		return [
			'path'    => '/var/www/wp-content/uploads/2026/08',
			'url'     => 'http://example.test/wp-content/uploads/2026/08',
			'subdir'  => '/2026/08',
			'basedir' => '/var/www/wp-content/uploads',
			'baseurl' => 'http://example.test/wp-content/uploads',
			'error'   => false,
		];
	}

	/**
	 * @covers ::filter_upload_dir
	 */
	public function test_filter_upload_dir_returns_uploads_unchanged_without_custom_dir() {
		$this->set_tmp_upload_dir( null );

		$uploads = $this->get_uploads_fixture();

		$this->assertSame( $uploads, $this->field->filter_upload_dir( $uploads ) );
	}

	/**
	 * @covers ::filter_upload_dir
	 */
	public function test_filter_upload_dir_strips_traversal_segments() {
		$this->set_tmp_upload_dir( 'foo/../../bar' );

		$result = $this->field->filter_upload_dir( $this->get_uploads_fixture() );

		// The ".." segments are dropped, leaving only "foo/bar".
		$this->assertSame( '/var/www/wp-content/uploads/foo/bar', $result['path'] );
		$this->assertSame( '/foo/bar', $result['subdir'] );
		$this->assertStringNotContainsString( '..', $result['path'] );
		$this->assertStringNotContainsString( '..', $result['url'] );
	}

	/**
	 * @covers ::filter_upload_dir
	 */
	public function test_filter_upload_dir_returns_uploads_unchanged_when_only_traversal() {
		$this->set_tmp_upload_dir( '../../../..' );

		$uploads = $this->get_uploads_fixture();

		// Nothing safe remains, so the default uploads array is left untouched.
		$this->assertSame( $uploads, $this->field->filter_upload_dir( $uploads ) );
	}

	/**
	 * @covers ::filter_upload_dir
	 */
	public function test_filter_upload_dir_normalizes_backslashes_and_null_bytes() {
		$this->set_tmp_upload_dir( "..\\..\\secret\0" );

		$result = $this->field->filter_upload_dir( $this->get_uploads_fixture() );

		$this->assertSame( '/var/www/wp-content/uploads/secret', $result['path'] );
		$this->assertStringNotContainsString( '..', $result['path'] );
		$this->assertStringNotContainsString( "\0", $result['path'] );
		$this->assertStringNotContainsString( '\\', $result['path'] );
	}

	/**
	 * @covers ::filter_upload_dir
	 */
	public function test_filter_upload_dir_allows_plain_custom_dir() {
		$this->set_tmp_upload_dir( 'my-custom-dir' );

		$result = $this->field->filter_upload_dir( $this->get_uploads_fixture() );

		$this->assertSame( '/var/www/wp-content/uploads/my-custom-dir', $result['path'] );
		$this->assertSame( '/my-custom-dir', $result['subdir'] );
	}

	/**
	 * @covers ::get_plupload_parent_post_id
	 */
	public function test_get_plupload_parent_post_id_returns_zero_for_front_end_create() {
		$this->assertSame( 0, $this->field->get_plupload_parent_post_id( 'post_type', 0 ) );
		$this->assertSame( 0, $this->field->get_plupload_parent_post_id( 'pod', 0 ) );
	}

	/**
	 * @covers ::get_plupload_parent_post_id
	 */
	public function test_get_plupload_parent_post_id_uses_item_id_for_post_type_edit() {
		$this->assertSame( 42, $this->field->get_plupload_parent_post_id( 'post_type', 42 ) );
		$this->assertSame( 0, $this->field->get_plupload_parent_post_id( 'pod', 42 ) );
	}

	/**
	 * @covers ::get_plupload_parent_post_id
	 */
	public function test_get_plupload_parent_post_id_uses_current_post_on_admin_post_screen() {
		$host_page = $this->factory()->post->create_and_get( [
			'post_type'   => 'page',
			'post_status' => 'publish',
		] );

		$GLOBALS['post'] = $host_page;
		set_current_screen( 'post' );

		$this->assertSame( (int) $host_page->ID, $this->field->get_plupload_parent_post_id( 'post_type', 0 ) );
	}

	/**
	 * @covers ::get_plupload_parent_post_id
	 */
	public function test_get_plupload_parent_post_id_ignores_global_post_on_front_end() {
		$host_page = $this->factory()->post->create_and_get( [
			'post_type'   => 'page',
			'post_status' => 'publish',
		] );

		$GLOBALS['post'] = $host_page;
		set_current_screen( 'front' );

		$this->assertSame( 0, $this->field->get_plupload_parent_post_id( 'post_type', 0 ) );
	}

	/**
	 * @covers ::get_upload_attachment_parent_id
	 */
	public function test_get_upload_attachment_parent_id_uses_item_or_zero() {
		$this->assertSame( 55, $this->field->get_upload_attachment_parent_id( 'post_type', 55 ) );
		$this->assertSame( 0, $this->field->get_upload_attachment_parent_id( 'post_type', 0 ) );
		$this->assertSame( 0, $this->field->get_upload_attachment_parent_id( 'pod', 55 ) );
	}

	/**
	 * @covers ::save
	 */
	public function test_save_reparents_unattached_attachment_to_item() {
		$user_id = $this->factory()->user->create( [ 'role' => 'author' ] );
		wp_set_current_user( $user_id );

		$item_id = $this->factory()->post->create( [
			'post_type'   => 'post',
			'post_status' => 'draft',
			'post_author' => $user_id,
		] );

		$attachment_id = $this->factory()->attachment->create_object( [
			'file'           => 'test-unattached.jpg',
			'post_parent'    => 0,
			'post_mime_type' => 'image/jpeg',
			'post_author'    => $user_id,
		] );

		$this->field->save(
			[ $attachment_id ],
			$item_id,
			'resume',
			[],
			null,
			[
				'type' => 'post_type',
				'name' => 'post',
			],
			(object) [ 'id' => $item_id ]
		);

		$attachment = get_post( $attachment_id );

		$this->assertSame( $item_id, (int) $attachment->post_parent );
	}

	/**
	 * @covers ::save
	 */
	public function test_save_reparents_owned_attachment_from_host_page() {
		$user_id = $this->factory()->user->create( [ 'role' => 'author' ] );
		wp_set_current_user( $user_id );

		$host_page_id = $this->factory()->post->create( [
			'post_type'   => 'page',
			'post_status' => 'publish',
		] );

		$item_id = $this->factory()->post->create( [
			'post_type'   => 'post',
			'post_status' => 'draft',
			'post_author' => $user_id,
		] );

		$attachment_id = $this->factory()->attachment->create_object( [
			'file'           => 'test-host-page.jpg',
			'post_parent'    => $host_page_id,
			'post_mime_type' => 'image/jpeg',
			'post_author'    => $user_id,
		] );

		$this->field->save(
			[ $attachment_id ],
			$item_id,
			'resume',
			[],
			null,
			[
				'type' => 'post_type',
				'name' => 'post',
			],
			(object) [ 'id' => $item_id ]
		);

		$attachment = get_post( $attachment_id );

		$this->assertSame( $item_id, (int) $attachment->post_parent );
	}

	/**
	 * @covers ::save
	 */
	public function test_save_does_not_reparent_someone_elses_attachment() {
		$owner_id   = $this->factory()->user->create( [ 'role' => 'author' ] );
		$current_id = $this->factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $current_id );

		$host_page_id = $this->factory()->post->create( [
			'post_type'   => 'page',
			'post_status' => 'publish',
		] );

		$item_id = $this->factory()->post->create( [
			'post_type'   => 'post',
			'post_status' => 'draft',
			'post_author' => $current_id,
		] );

		$attachment_id = $this->factory()->attachment->create_object( [
			'file'           => 'test-other-owner.jpg',
			'post_parent'    => $host_page_id,
			'post_mime_type' => 'image/jpeg',
			'post_author'    => $owner_id,
		] );

		$this->field->save(
			[ $attachment_id ],
			$item_id,
			'resume',
			[],
			null,
			[
				'type' => 'post_type',
				'name' => 'post',
			],
			(object) [ 'id' => $item_id ]
		);

		$attachment = get_post( $attachment_id );

		$this->assertSame( $host_page_id, (int) $attachment->post_parent );
	}

	/**
	 * @covers ::admin_ajax_upload
	 */
	public function test_admin_ajax_upload_denies_subscriber_without_form_access() {
		$api = pods_api();

		$pod_name = 'test_file_ajax_pod';
		$pod_id   = $api->save_pod( [
			'type'    => 'post_type',
			'storage' => 'meta',
			'name'    => $pod_name,
			'public'  => 1,
		] );

		$this->assertIsInt( $pod_id );

		$api->save_field( [
			'pod_id' => $pod_id,
			'name'   => 'resume',
			'type'   => 'file',
		] );

		pods_init()->setup_content_types( true );

		wp_set_current_user( 1 );

		$item_id = pods( $pod_name )->add( [
			'name'        => 'Admin owned upload target',
			'post_status' => 'publish',
			'post_author' => 1,
		] );

		$this->assertIsInt( $item_id );

		$subscriber_id = $this->factory()->user->create( [ 'role' => 'subscriber' ] );
		wp_set_current_user( $subscriber_id );

		$field_name     = 'resume';
		$uri_hash       = wp_hash( '/test-upload-form/' );
		$id             = (int) $item_id;
		$parent_post_id = 0;
		$uid            = 'user_' . $subscriber_id;

		$nonce_name = 'pods_upload:' . json_encode( [
			'pod_name'       => $pod_name,
			'field_name'     => $field_name,
			'uid'            => $uid,
			'uri_hash'       => $uri_hash,
			'id'             => $id,
			'parent_post_id' => $parent_post_id,
		] );

		$_POST = [
			'action'     => 'pods_upload',
			'method'     => 'upload',
			'_wpnonce'   => wp_create_nonce( $nonce_name ),
			'pod_name'   => $pod_name,
			'field_name' => $field_name,
			'uri_hash'   => $uri_hash,
			'id'         => $id,
			'post_id'    => $parent_post_id,
		];

		$this->expectException( \Exception::class );
		$this->expectExceptionMessage( 'Unauthorized request' );

		$this->field->admin_ajax_upload();
	}

	/**
	 * Same post_data shape as admin_ajax_upload(): empty post_content is persisted.
	 *
	 * @covers ::admin_ajax_upload
	 */
	public function test_upload_post_data_clears_attachment_post_content() {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = wp_tempnam( 'pods-upload-test.jpg' );

		// Minimal valid JPEG so the upload path can complete.
		file_put_contents(
			$tmp,
			base64_decode(
				'/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAn/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAGcP//EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAQUCf//EABQRAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQMBAT8Bf//EABQRAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQIBAT8Bf//EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEABj8Cf//EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAT8hf//Z'
			)
		);

		$captured = null;

		add_filter(
			'wp_insert_attachment_data',
			static function ( $data ) use ( &$captured ) {
				$captured = $data;

				return $data;
			}
		);

		// Sideload: media_handle_upload() needs a real HTTP upload in CLI.
		$attachment_id = media_handle_sideload(
			[
				'name'     => 'pods-upload-test.jpg',
				'tmp_name' => $tmp,
			],
			0,
			null,
			[ 'post_content' => '' ]
		);

		@unlink( $tmp );

		$this->assertFalse( is_wp_error( $attachment_id ), is_wp_error( $attachment_id ) ? $attachment_id->get_error_message() : '' );
		$this->assertIsInt( $attachment_id );
		$this->assertIsArray( $captured );
		$this->assertSame( '', $captured['post_content'] );
		$this->assertSame( '', get_post( $attachment_id )->post_content );
	}

	/**
	 * pods_attachment_import() must clear attachment post_content like uploads.
	 *
	 * @covers ::pods_attachment_import
	 */
	public function test_pods_attachment_import_clears_attachment_post_content() {
		$jpeg = base64_decode(
			'/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAn/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAGcP//EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAQUCf//EABQRAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQMBAT8Bf//EABQRAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQIBAT8Bf//EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEABj8Cf//EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAT8hf//Z'
		);

		// download_url() streams to a temp file; write the body there for the mock.
		add_filter(
			'pre_http_request',
			static function ( $preempt, $args ) use ( $jpeg ) {
				if ( ! empty( $args['filename'] ) ) {
					file_put_contents( $args['filename'], $jpeg );
				}

				return [
					'headers'  => [],
					'body'     => $jpeg,
					'response' => [
						'code'    => 200,
						'message' => 'OK',
					],
					'cookies'  => [],
					'filename' => isset( $args['filename'] ) ? $args['filename'] : null,
				];
			},
			10,
			2
		);

		$captured = null;

		add_filter(
			'wp_insert_attachment_data',
			static function ( $data ) use ( &$captured ) {
				$captured = $data;

				return $data;
			}
		);

		$attachment_id = pods_attachment_import( 'https://example.com/pods-import-test.jpg' );

		remove_all_filters( 'pre_http_request' );
		remove_all_filters( 'wp_insert_attachment_data' );

		$this->assertIsInt( $attachment_id );
		$this->assertGreaterThan( 0, $attachment_id );
		$this->assertIsArray( $captured );
		$this->assertSame( '', $captured['post_content'] );
		$this->assertSame( '', get_post( $attachment_id )->post_content );
	}
}
