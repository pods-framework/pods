<?php
/**
 * Force the classic editor for Pods e2e CPT screens only.
 *
 * Gutenberg collapses/hides Pods meta boxes on newer WordPress builds in CI,
 * which makes DFV field fills flaky. Page/block coverage still uses the block
 * editor because this filter is limited to e2e_item_* post types.
 */

add_filter(
	'use_block_editor_for_post_type',
	static function ( $use_block_editor, $post_type ) {
		if ( is_string( $post_type ) && 0 === strpos( $post_type, 'e2e_item_' ) ) {
			return false;
		}

		return $use_block_editor;
	},
	100,
	2
);
