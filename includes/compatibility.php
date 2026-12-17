<?php
/**
 * Compatibility helpers for symbols Pods no longer owns.
 *
 * @package Pods\Global\Functions\Compatibility
 */

// Don't load directly.
if ( ! defined( 'ABSPATH' ) ) {
	die( '-1' );
}

/**
 * Whether Tribe Common is already loaded in this request.
 *
 * The Events Calendar and Event Tickets define tribe() from their copy of
 * Tribe Common. Pods must not replace that function.
 *
 * @since 3.3.10
 *
 * @return bool Whether Tribe__Main or Tribe__Container is already loaded.
 */
function pods_compatibility_tribe_common_loaded() {
	return class_exists( 'Tribe__Main', false ) || class_exists( 'Tribe__Container', false );
}

/**
 * Whether this request is activating a plugin.
 *
 * The fallback is registered during plugins_loaded, which is before WordPress
 * includes the plugin being activated. The activate_plugin action and the
 * WP_SANDBOX_SCRAPING constant are therefore not set yet on a normal admin
 * activation, so the request action and WP-CLI argv are checked too.
 *
 * @since 3.3.10
 *
 * @return bool Whether the current request is a plugin activation.
 */
function pods_compatibility_is_plugin_activation_request() {
	if ( doing_action( 'activate_plugin' ) || did_action( 'activate_plugin' ) ) {
		return true;
	}

	if ( defined( 'WP_SANDBOX_SCRAPING' ) && WP_SANDBOX_SCRAPING ) {
		return true;
	}

	$action = pods_v( 'action', 'request' );

	if ( ! is_string( $action ) || '' === $action ) {
		$action = pods_v( 'action2', 'request' );
	}

	if ( in_array( $action, [ 'activate', 'activate-selected', 'error_scrape' ], true ) ) {
		return true;
	}

	return pods_compatibility_is_wp_cli_plugin_activation();
}

/**
 * Whether WP-CLI is installing or activating a plugin in this process.
 *
 * @since 3.3.10
 *
 * @return bool Whether the current WP-CLI command activates or installs a plugin.
 */
function pods_compatibility_is_wp_cli_plugin_activation() {
	if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
		return false;
	}

	if ( empty( $_SERVER['argv'] ) || ! is_array( $_SERVER['argv'] ) ) {
		return false;
	}

	$args = array_map( 'sanitize_text_field', wp_unslash( $_SERVER['argv'] ) );

	if ( ! in_array( 'plugin', $args, true ) ) {
		return false;
	}

	return in_array( 'activate', $args, true ) || in_array( 'install', $args, true );
}

/**
 * Define tribe() for Pods 2.x add-ons when The Events Calendar has not claimed it.
 *
 * PodsInit includes this file during plugins_loaded at the default priority,
 * which is after The Events Calendar's priority -2 callback. An already-active
 * Events Calendar has therefore defined the real tribe() before this runs.
 * Admin, bulk, error-scrape, and WP-CLI activations skip the fallback so the
 * plugin being included can define tribe() itself. If this fallback is still
 * in place and Tribe Common is included later in the same request, calls are
 * forwarded to Tribe__Container instead of the Pods container.
 *
 * @since 3.3.10
 *
 * @return void
 */
function pods_compatibility_define_tribe_fallback() {
	if ( function_exists( 'tribe' ) || pods_compatibility_tribe_common_loaded() || pods_compatibility_is_plugin_activation_request() ) {
		return;
	}

	require_once __DIR__ . '/compatibility/tribe.php';
}

/*
 * Register immediately. This file is included from PodsInit::run() on
 * plugins_loaded priority 10, after TEC's priority -2 callback. Defining the
 * fallback here keeps it available to Pods 2.x add-ons that call tribe()
 * later in plugins_loaded. A later plugins_loaded callback would hide it
 * from those add-ons and would still run before WordPress includes a plugin
 * that is being activated.
 */
pods_compatibility_define_tribe_fallback();
