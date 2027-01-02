<?php
/**
 * Enable the Pods View dynamic feature for e2e runs.
 *
 * Pods 2.9.x backports of the access layer default dynamic features to
 * display+form only (settings UI may not flip the runtime list). The journey
 * View block needs `view` enabled so pods_shortcode can render theme fixtures.
 */

add_filter(
	'pods_access_can_use_dynamic_feature',
	static function ( $can, $type ) {
		if ( 'view' === $type ) {
			return true;
		}

		return $can;
	},
	10,
	2
);
