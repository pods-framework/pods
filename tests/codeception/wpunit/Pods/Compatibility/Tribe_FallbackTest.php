<?php
/**
 * Tests for the Pods 2.x tribe() fallback.
 *
 * @package Pods_Unit_Tests
 */

namespace Pods_Unit_Tests\Compatibility;

use Pods\Container\Container_DI52;
use Pods_Unit_Tests\Pods_UnitTestCase;

/**
 * @group pods
 * @group pods-compatibility
 */
class Tribe_FallbackTest extends Pods_UnitTestCase {

	/**
	 * Bulk plugin activation must be recognized before activate_plugin fires.
	 *
	 * @return void
	 */
	public function test_bulk_activation_request_is_detected() {
		$previous_action  = $_REQUEST['action'] ?? null;
		$previous_action2 = $_REQUEST['action2'] ?? null;

		$_REQUEST['action']  = '';
		$_REQUEST['action2'] = 'activate-selected';

		$this->assertTrue( pods_compatibility_is_plugin_activation_request() );

		$this->restore_request_action( 'action', $previous_action );
		$this->restore_request_action( 'action2', $previous_action2 );
	}

	/**
	 * Sites without The Events Calendar keep a tribe() that uses the Pods container.
	 *
	 * @return void
	 */
	public function test_fallback_returns_pods_container_without_events_calendar() {
		if ( pods_compatibility_tribe_common_loaded() || pods_compatibility_is_plugin_activation_request() ) {
			$this->markTestSkipped( 'Tribe Common is loaded or this request is activating a plugin.' );
		}

		if ( ! function_exists( 'tribe' ) ) {
			pods_compatibility_define_tribe_fallback();
		}

		$this->assertTrue( function_exists( 'tribe' ) );

		add_filter( 'doing_it_wrong_trigger_error', '__return_false' );

		$container = tribe();

		remove_filter( 'doing_it_wrong_trigger_error', '__return_false' );

		$this->assertInstanceOf( Container_DI52::class, $container );
	}

	/**
	 * Restore one request key after a test mutates it.
	 *
	 * @param string $key      Request key.
	 * @param mixed  $previous Previous value, or null when the key was absent.
	 *
	 * @return void
	 */
	private function restore_request_action( $key, $previous ) {
		if ( null === $previous ) {
			unset( $_REQUEST[ $key ] );

			return;
		}

		$_REQUEST[ $key ] = $previous;
	}
}
