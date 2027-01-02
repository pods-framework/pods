<?php
/**
 * Pods 2.x tribe() fallback.
 *
 * Loaded only when The Events Calendar has not defined tribe() itself.
 *
 * @package Pods\Global\Functions\Compatibility
 */

// Don't load directly.
if ( ! defined( 'ABSPATH' ) ) {
	die( '-1' );
}

if ( function_exists( 'tribe' ) ) {
	return;
}

/**
 * Compatibility function for Pods 2.x add-ons that may still call tribe().
 *
 * Forwards to The Events Calendar when that plugin is included after Pods
 * has already registered this fallback, which is what happens during activation.
 *
 * @since 3.0.5
 * @since 3.3.10 Forwards to Tribe__Container when it is loaded later in the request.
 *
 * @param string|null $slug_or_class Either the slug of a binding previously registered using singleton or
 *                                   register or the full class name that should be automagically created or
 *                                   `null` to get the container instance itself.
 *
 * @return mixed|null The resolved container entry, the container, or null when Pods' container is unavailable.
 */
function tribe( $slug_or_class = null ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Public TEC and Pods 2.x API. The fallback is registered only when tribe() is still undefined.
	if ( class_exists( 'Tribe__Container', false ) ) {
		$container = Tribe__Container::init();

		if ( null === $slug_or_class ) {
			return $container;
		}

		return $container->make( $slug_or_class );
	}

	_doing_it_wrong(
		'tribe',
		'tribe() is no longer included in Pods Framework directly. Please use pods_container() instead.',
		'3.0'
	);

	return pods_container( $slug_or_class );
}
