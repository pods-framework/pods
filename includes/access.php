<?php

// Don't load directly.
if ( ! defined( 'ABSPATH' ) ) {
	die( '-1' );
}

/**
 * @package Pods\Global\Functions\Access
 */

use Pods\Whatsit\Pod;

/**
 * Normalize Pod information with a Pods object or object info.
 *
 * @since 3.1.0
 *
 * @param array          $args        {
 *                                    The arguments to use.
 *
 * @type string|null     $object_type The object type.
 * @type string|null     $object_name The object name.
 * @type int|string|null $item_id     The item ID.
 * @type Pods|null       $pods        The Pods object.
 * @type Pod|null        $pod         The Pod object.
 * @type bool            $build_pods  Whether to try to build a Pods object from the object type/name/ID (false by default).
 * @type bool            $build_pod   Whether to try to build a Pod object from the object type/name (false by default).
 *                                    }
 *
 * @return array {
 *      The arguments to use.
 *
 * @type string|null     $object_type The object type (if set).
 * @type string|null     $object_name The object name (if set).
 * @type int|string|null $item_id     The item ID (if set).
 * @type Pods|null       $pods        The Pods object (if built or provided).
 * @type Pod|null        $pod         The Pod object (if built or provided).
 *                                    }
 */
function pods_info_from_args( array $args ): array {
	$info = [
		'object_type' => null,
		'object_name' => null,
		'item_id'     => null,
		'pods'        => null,
		'pod'         => null,
	];

	$build_pods = false;
	$build_pod  = false;

	if ( isset( $args['build_pods'] ) ) {
		$build_pods = $args['build_pods'];

		unset( $args['build_pods'] );
	}

	if ( isset( $args['build_pod'] ) ) {
		$build_pod = $args['build_pod'];

		unset( $args['build_pod'] );
	}

	// Merge in the args with the defaults.
	$info = array_merge( $info, $args );

	$object_type_set = null !== $info['object_type'];
	$object_name_set = null !== $info['object_name'];

	// Maybe auto-set the object name from the type if we can.
	if (
		$object_type_set
		&& ! $object_name_set
		&& in_array( $info['object_type'], [ 'comment', 'media', 'user' ], true )
	) {
		$info['object_name'] = $info['object_type'];

		$object_name_set = true;
	}

	// Normalize the Pods info to null if it's not valid.
	if (
		$info['pods'] instanceof Pods
		&& ! $info['pods']->is_valid()
	) {
		$info['pods'] = null;
	}

	// Maybe build the Pods object from the info.
	if (
		$build_pods
		&& $object_name_set
		&& ! $info['pods'] instanceof Pods
	) {
		$pods = pods_get_instance( $info['object_name'], $info['item_id'], true );

		if (
			$pods instanceof Pods
			&& $pods->is_valid()
			&& (
				empty( $info['object_type'] )
				|| $info['object_type'] === $pods->pod_data->get_type()
			)
		) {
			$info['pods'] = $pods;

			if ( ! $info['pod'] instanceof Pod ) {
				$info['pod'] = clone $pods->pod_data;
			}
		}
	} elseif (
		$info['pods'] instanceof Pods
		&& $info['pods']->is_valid()
		&& ! $info['pod'] instanceof Pod
	) {
		$info['pod'] = clone $info['pods']->pod_data;
	}

	// Maybe build the Pod object from the info.
	if (
		$build_pod
		&& $object_name_set
		&& ! $info['pod'] instanceof Pod
	) {
		try {
			$pod = pods_api()->load_pod( [
				'name' => $info['object_name'],
			] );
		} catch ( Exception $e ) {
			$pod = null;
		}

		if (
			$pod instanceof Pod
			&& (
				empty( $info['object_type'] )
				|| $info['object_type'] === $pod->get_type()
			)
		) {
			$info['pod'] = $pod;
		}
	}

	if ( $info['pod'] instanceof Pod ) {
		$info['object_type'] = $info['pod']->get_type();
		$info['object_name'] = $info['pod']->get_name();
	}

	return $info;
}

/**
 * Determine whether the current user has access to an object.
 *
 * @since 3.1.0
 *
 * @param array          $args        {
 *                                    The arguments to use.
 *
 * @type string|null     $object_type The object type.
 * @type string|null     $object_name The object name.
 * @type int|string|null $item_id     The item ID.
 * @type Pods|null       $pods        The Pods object.
 * @type Pod|null        $pod         The Pod object.
 * @type bool            $build_pods  Whether to try to build a Pods object from the object type/name/ID (false by default).
 * @type bool            $build_pod   Whether to try to build a Pod object from the object type/name (false by default).
 *                                    }
 *
 * @param int|null       $user_id     The user ID to check against, set to 0 or null for anonymous access check.
 * @param string         $access_type The type of access to check for (read, add, edit, delete).
 * @param string|null    $context     The unique slug that can be referenced by hooks for context.
 *
 * @return bool Whether the current user has access to an object.
 */
function pods_user_can_access_object( array $args, ?int $user_id, string $access_type = 'edit', ?string $context = null ): bool {
	$info = pods_info_from_args( $args );

	if ( null === $user_id ) {
		$user_id = 0;
	}

	// Check if the user exists.
	$user = get_userdata( $user_id );

	if ( ! $user instanceof WP_User ) {
		// If the user does not exist and it was not anonymous, do not allow access to an invalid user.
		if ( 0 < $user_id ) {
			return false;
		}

		// If the user was 0 to begin with (anonymous) then set up a user object to work with.
		$user = new WP_User();
	}

	// Determine if this is a user in WP that has full access.
	if ( $user_id && pods_is_user_admin( $user_id ) ) {
		return true;
	}

	if ( 'pod' === $info['object_type'] || 'table' === $info['object_type'] ) {
		// If no object name is provided, we cannot check access.
		if ( empty( $info['object_name'] ) ) {
			return false;
		}

		// Determine if this user has full content access.
		if ( $user->has_cap( 'pods_content' ) ) {
			return true;
		}
	}

	$capabilities = pods_access_map_capabilities( $info, $user_id );

	// Unsupported capabilities returned.
	if ( null === $capabilities ) {
		return false;
	}

	/**
	 * Allow filtering the list of capabilities used for checking access against an object.
	 *
	 * @since 3.1.0
	 *
	 * @param array          $capabilities The list of capabilities used for checking access against an object.
	 * @param int            $user_id      The user ID to check against.
	 * @param array          $info         {
	 *                                     The normalized Pod information referenced.
	 *
	 * @type string|null     $object_type  The object type (if set).
	 * @type string|null     $object_name  The object name (if set).
	 * @type int|string|null $item_id      The item ID (if set).
	 * @type Pods|null       $pods         The Pods object (if built or provided).
	 * @type Pod|null        $pod          The Pod object (if built or provided).
	 *                                     }
	 *
	 * @param string         $access_type  The type of access to check for (read, add, edit, delete).
	 * @param string|null    $context      The unique slug that can be referenced by hooks for context.
	 */
	$capabilities = (array) apply_filters(
		'pods_user_can_access_object_get_capabilities',
		$capabilities,
		$user_id,
		$info,
		$access_type,
		$context
	);

	// No capability mapped, do not allow access.
	if ( ! array_key_exists( $access_type, $capabilities ) ) {
		return false;
	}

	/**
	 * Allow filtering whether a user has access to an object before the normal capability check runs.
	 *
	 * @since 3.1.0
	 *
	 * @param null|bool      $can_access   Whether a user has access to an object (return null to run normal check).
	 * @param int            $user_id      The user ID to check against.
	 * @param array          $info         {
	 *                                     The normalized Pod information referenced.
	 *
	 * @type string|null     $object_type  The object type (if set).
	 * @type string|null     $object_name  The object name (if set).
	 * @type int|string|null $item_id      The item ID (if set).
	 * @type Pods|null       $pods         The Pods object (if built or provided).
	 * @type Pod|null        $pod          The Pod object (if built or provided).
	 *                                     }
	 *
	 * @param string         $access_type  The type of access to check for (read, add, edit, delete).
	 * @param string|null    $context      The unique slug that can be referenced by hooks for context.
	 * @param array          $capabilities The list of capabilities used for checking access against an object.
	 */
	$can_access = apply_filters(
		'pods_user_can_access_object_pre_check',
		null,
		$user_id,
		$info,
		$access_type,
		$context,
		$capabilities
	);

	// Check for access override and return that instead.
	if ( null !== $can_access ) {
		return $can_access;
	}

	// If we are allowing all access, null will be set for the capability.
	if ( null === $capabilities[ $access_type ] ) {
		$can_access = true;
	} else {
		// Support multiple capability checks ("OR" logic).
		$capabilities[ $access_type ] = (array) $capabilities[ $access_type ];

		$can_access = false;

		foreach ( $capabilities[ $access_type ] as $capability ) {
			if ( $info['item_id'] ) {
				$can_access = $user->has_cap( $capability, $info['item_id'] );
			} else {
				$can_access = $user->has_cap( $capability );
			}

			if ( $can_access ) {
				break;
			}
		}
	}

	$is_read_access = 'read' === $access_type;

	// Check for password-protected post.
	if (
		$can_access
		&& 'post_type' === $info['object_type']
		&& $info['item_id']
		&& (
			(
				$is_read_access
				&& pods_access_bypass_post_with_password( $info )
			)
			|| (
				! $is_read_access
				&& post_password_required( $info['item_id'] )
			)
		)
	) {
		$can_access = false;
	}

	/**
	 * Allow filtering whether a user has access to an object after the normal capability check runs.
	 *
	 * @since 3.1.0
	 *
	 * @param bool           $can_access   Whether a user has access to an object.
	 * @param int            $user_id      The user ID to check against.
	 * @param array          $info         {
	 *                                     The normalized Pod information referenced.
	 *
	 * @type string|null     $object_type  The object type (if set).
	 * @type string|null     $object_name  The object name (if set).
	 * @type int|string|null $item_id      The item ID (if set).
	 * @type Pods|null       $pods         The Pods object (if built or provided).
	 * @type Pod|null        $pod          The Pod object (if built or provided).
	 *                                     }
	 *
	 * @param string         $access_type  The type of access to check for (read, add, edit, delete).
	 * @param string|null    $context      The unique slug that can be referenced by hooks for context.
	 * @param array          $capabilities The list of capabilities used for checking access against an object.
	 */
	return (bool) apply_filters(
		'pods_user_can_access_object',
		$can_access,
		$user_id,
		$info,
		$access_type,
		$context,
		$capabilities
	);
}

/**
 * Determine whether the current user has access to an object.
 *
 * @since 3.1.0
 *
 * @param array          $args        {
 *                                    The arguments to use.
 *
 * @type string|null     $object_type The object type.
 * @type string|null     $object_name The object name.
 * @type int|string|null $item_id     The item ID.
 * @type Pods|null       $pods        The Pods object.
 * @type Pod|null        $pod         The Pod object.
 * @type bool            $build_pods  Whether to try to build a Pods object from the object type/name/ID (false by default).
 * @type bool            $build_pod   Whether to try to build a Pod object from the object type/name (false by default).
 *                                    }
 *
 * @param string         $access_type The type of access to check for (read, add, edit, delete).
 * @param string|null    $context     The unique slug that can be referenced by hooks for context.
 *
 * @return bool Whether the current user has access to an object.
 */
function pods_current_user_can_access_object( array $args, string $access_type = 'edit', ?string $context = null ): bool {
	$user_id = null;

	if ( is_user_logged_in() ) {
		$user_id = get_current_user_id();
	}

	return pods_user_can_access_object( $args, $user_id, $access_type, $context );
}

/**
 * Restrict relationship pick post statuses to those the current user can access.
 *
 * Intersects the field-configured status list with statuses allowed by capability
 * for the related post type. `_pods_any` expands to the statuses the user can access.
 *
 * @since 3.3.9.3
 *
 * @param string       $post_type          Related post type name.
 * @param array|string $requested_statuses Statuses from the field config.
 *
 * @return string[] Statuses safe to query for the current user.
 */
function pods_access_restrict_pick_post_statuses( string $post_type, $requested_statuses ): array {
	$requested_statuses = pods_access_normalize_pick_post_statuses( $requested_statuses );

	$post_type_object = get_post_type_object( $post_type );

	$can_read_private = false;
	$can_edit_posts   = false;

	if ( is_user_logged_in() ) {
		$read_private_cap = ( $post_type_object && ! empty( $post_type_object->cap->read_private_posts ) )
			? $post_type_object->cap->read_private_posts
			: 'read_private_posts';
		$edit_posts_cap   = ( $post_type_object && ! empty( $post_type_object->cap->edit_posts ) )
			? $post_type_object->cap->edit_posts
			: 'edit_posts';

		$can_read_private = current_user_can( $read_private_cap );
		$can_edit_posts   = current_user_can( $edit_posts_cap );
	}

	if ( in_array( '_pods_any', $requested_statuses, true ) ) {
		$requested_statuses = [ 'publish' ];

		if ( $can_read_private ) {
			$requested_statuses[] = 'private';
		}

		if ( $can_edit_posts ) {
			$requested_statuses[] = 'draft';
			$requested_statuses[] = 'pending';
			$requested_statuses[] = 'future';
		}
	}

	$allowed = [];

	foreach ( $requested_statuses as $status ) {
		$status = (string) $status;

		if ( '' === $status || '_pods_any' === $status ) {
			continue;
		}

		if ( 'publish' === $status ) {
			$allowed[] = $status;
			continue;
		}

		if ( 'private' === $status ) {
			if ( $can_read_private ) {
				$allowed[] = $status;
			}
			continue;
		}

		$status_object = get_post_status_object( $status );

		// Public non-private statuses remain queryable without edit caps.
		if (
			$status_object
			&& ! empty( $status_object->public )
			&& empty( $status_object->protected )
			&& empty( $status_object->private )
		) {
			$allowed[] = $status;
			continue;
		}

		if ( $can_edit_posts ) {
			$allowed[] = $status;
		}
	}

	if ( empty( $allowed ) ) {
		$allowed = [ 'publish' ];
	}

	/**
	 * Allow filtering the restricted pick post statuses for the current user.
	 *
	 * @since 3.3.9.3
	 *
	 * @param string[] $allowed            Statuses allowed for the current user.
	 * @param string   $post_type          Related post type name.
	 * @param string[] $requested_statuses Normalized statuses from the field config.
	 */
	$allowed = (array) apply_filters(
		'pods_access_restrict_pick_post_statuses',
		$allowed,
		$post_type,
		$requested_statuses
	);

	$allowed = array_values( array_unique( $allowed ) );

	return $allowed;
}

/**
 * Normalize pick_post_status field values into a string list.
 *
 * @since 3.3.9.3
 *
 * @param array|string|null $requested_statuses Raw field status config.
 *
 * @return string[]
 */
function pods_access_normalize_pick_post_statuses( $requested_statuses ): array {
	if ( empty( $requested_statuses ) ) {
		return [ 'publish' ];
	}

	if ( is_string( $requested_statuses ) ) {
		$requested_statuses = pods_maybe_safely_unserialize( $requested_statuses );

		if ( is_string( $requested_statuses ) ) {
			$requested_statuses = explode( ',', $requested_statuses );
		}
	}

	if ( ! is_array( $requested_statuses ) ) {
		return [ 'publish' ];
	}

	$requested_statuses = array_values( array_filter( array_map( 'strval', $requested_statuses ) ) );

	return ! empty( $requested_statuses ) ? $requested_statuses : [ 'publish' ];
}

/**
 * Build a post_status WHERE fragment restricted to statuses the current user can access.
 *
 * @since 3.3.9.3
 *
 * @param string       $post_type          Related post type name.
 * @param array|string $requested_statuses Statuses from the field config.
 *
 * @return string SQL WHERE fragment for post_status.
 */
function pods_access_restricted_pick_post_status_where( string $post_type, $requested_statuses ): string {
	global $wpdb;

	$allowed = pods_access_restrict_pick_post_statuses( $post_type, $requested_statuses );

	// Use "=" for a single status so pick/get_object_data fragment checks allow publish-only.
	if ( 1 === count( $allowed ) ) {
		return (string) $wpdb->prepare( '`t`.`post_status` = %s', $allowed[0] );
	}

	$placeholders = implode( ', ', array_fill( 0, count( $allowed ), '%s' ) );

	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Placeholders are generated from a fixed %s list.
	return (string) $wpdb->prepare( "`t`.`post_status` IN ( {$placeholders} )", ...$allowed );
}

/**
 * Build and map the capabilities that a specific object type/name/ID have in relation to a user ID.
 *
 * @since 3.1.0
 *
 * @param array          $args        {
 *                                    The arguments to use.
 *
 * @type string|null     $object_type The object type.
 * @type string|null     $object_name The object name.
 * @type int|string|null $item_id     The item ID.
 * @type Pods|null       $pods        The Pods object.
 * @type Pod|null        $pod         The Pod object.
 * @type bool            $build_pods  Whether to try to build a Pods object from the object type/name/ID (false by default).
 * @type bool            $build_pod   Whether to try to build a Pod object from the object type/name (false by default).
 *                                    }
 *
 * @param int|null       $user_id     The user ID accessing the object.
 * @param bool           $strict      Whether to strictly get the capabilities or have the 'read' capability evaluate to null if it's public (defaults to false).
 *
 * @return array|null The capabilities that a specific object type/name/ID have in relation to a user ID, or null if invalid.
 */
function pods_access_map_capabilities( array $args, ?int $user_id = null, bool $strict = false ): ?array {
	$args['build_pods'] = true;
	$args['build_pod']  = true;

	$info = pods_info_from_args( $args );

	// If no object type or name, we cannot check access.
	if ( empty( $info['object_type'] ) || empty( $info['object_name'] ) ) {
		return null;
	}

	$wp_object = null;

	$capabilities = [];

	if ( 'post_type' === $info['object_type'] ) {
		$info['item_id'] = (int) $info['item_id'];

		if ( $info['item_id'] ) {
			$capabilities['read']   = 'read_post';
			$capabilities['edit']   = 'edit_post';
			$capabilities['delete'] = 'delete_post';
		} else {
			$capabilities['read']   = 'read';
			$capabilities['edit']   = 'edit_posts';
			$capabilities['delete'] = 'delete_posts';
		}

		$capabilities['add']              = 'create_posts';
		$capabilities['read_private']     = 'read_private_posts';
		$capabilities['edit_others']      = 'edit_others_posts';
		$capabilities['delete_others']    = 'delete_others_posts';
		$capabilities['delete_published'] = 'delete_published_posts';
		$capabilities['delete_private']   = 'delete_private_posts';

		// Maybe map capabilities to the post type.
		$wp_object = get_post_type_object( $info['object_name'] );

		if ( $info['item_id'] ) {
			$post = get_post( $info['item_id'] );

			// If the post was found, do fine-grained access checks.
			if ( $post instanceof WP_Post ) {
				$status_obj = get_post_status_object( $post->post_status );

				// Check if the person is allowed to read other posts.
				if (
					$user_id
					&& $post->post_author
					&& (int) $user_id === (int) $post->post_author
				) {
					// This is their own post, they can have access.
					$capabilities['read'] = 'read';
				} elseif (
					! $status_obj
					|| $status_obj->private
				) {
					// This is a private post, check private post capability.
					$capabilities['read'] = $capabilities['read_private'];
				}
			}
		}
	} elseif ( 'taxonomy' === $info['object_type'] ) {
		$info['item_id'] = (int) $info['item_id'];

		$capabilities['read']   = 'read';
		$capabilities['add']    = 'manage_terms';
		$capabilities['edit']   = 'edit_terms';
		$capabilities['delete'] = 'delete_terms';

		// Maybe map capabilities to the post type.
		$wp_object = get_taxonomy( $info['object_name'] );
	} elseif ( 'user' === $info['object_type'] ) {
		$info['item_id'] = (int) $info['item_id'];

		$capabilities['read']   = 'list_users';
		$capabilities['add']    = 'create_users';
		$capabilities['edit']   = 'edit_users';
		$capabilities['delete'] = 'delete_users';

		// If an object ID is provided, check for access for that specific user.
		if ( ! empty( $info['item_id'] ) ) {
			$capabilities['edit']   = 'edit_user';
			$capabilities['delete'] = 'delete_user';
		}

		// Fake the WP object for the logic below.
		$wp_object = (object) [
			'public' => false,
			'cap'    => (object) [],
		];
	} elseif ( 'media' === $info['object_type'] ) {
		$info['item_id'] = (int) $info['item_id'];

		$capabilities['read']   = 'read';
		$capabilities['add']    = 'upload_files';
		$capabilities['edit']   = 'upload_files';
		$capabilities['delete'] = 'upload_files';

		// Fake the WP object for the logic below.
		$wp_object = (object) [
			'public' => false,
			'cap'    => (object) [],
		];
	} elseif ( 'comment' === $info['object_type'] ) {
		$info['item_id'] = (int) $info['item_id'];

		$capabilities['read']   = 'read';
		$capabilities['add']    = 1 === (int) get_option( 'comment_registration' ) ? 'read' : null;
		$capabilities['edit']   = 'moderate_comments';
		$capabilities['delete'] = 'moderate_comments';

		// If an object ID is provided, check for access for that specific user.
		if ( ! empty( $info['item_id'] ) ) {
			$capabilities['edit'] = 'edit_comment';
		}

		// Fake the WP object for the logic below.
		$wp_object = (object) [
			'public' => true,
			'cap'    => (object) [],
		];
	} elseif ( 'settings' === $info['object_type'] ) {
		$capabilities['read']   = 'manage_options';
		$capabilities['edit']   = 'pods_edit_' . $info['object_name'];
		$capabilities['delete'] = 'manage_options';

		// Fake the WP object for the logic below.
		$wp_object = (object) [
			'public' => false,
			'cap'    => (object) [],
		];
	} elseif ( 'pod' === $info['object_type'] || 'table' === $info['object_type'] ) {
		$info['item_id'] = (int) $info['item_id'];

		$capabilities['read']          = 'pods_read_' . $info['object_name'];
		$capabilities['add']           = 'pods_add_' . $info['object_name'];
		$capabilities['edit']          = 'pods_edit_' . $info['object_name'];
		$capabilities['delete']        = 'pods_delete_' . $info['object_name'];
		$capabilities['edit_others']   = 'pods_edit_others_' . $info['object_name'];
		$capabilities['delete_others'] = 'pods_delete_others_' . $info['object_name'];

		$is_public = false;

		if ( $info['pods'] instanceof Pods && $info['pod'] instanceof Pod ) {
			// If an object ID is provided, check for access for that specific item.
			if ( $info['item_id'] && $info['pods']->exists() ) {
				// Check for author field.
				$author_field = $info['pod']->get_field( 'author' );

				$author_user_id = $author_field ? (int) $info['pods']->field( $author_field->get_name() . '.ID' ) : null;

				// If we have an author field, check if they are the author.
				if ( $author_field ) {
					if ( $user_id && $author_user_id === $user_id ) {
						// This is their own post, they can also have access if have edit access.
						$capabilities['read'] = [
							$capabilities['read'],
							'pods_edit_' . $info['object_name'],
						];
					} else {
						// This is not their post, check if they have access to others.
						$capabilities['edit']   = 'pods_edit_others_' . $info['object_name'];
						$capabilities['delete'] = 'pods_delete_others_' . $info['object_name'];
					}
				}
			}

			$is_public = $info['pod']->get_arg( 'public', '0', true );
			$is_public = filter_var( $is_public, FILTER_VALIDATE_BOOLEAN );

			// Fake the WP object for the logic below.
			$wp_object = (object) [
				'public' => $is_public,
				'cap'    => (object) [],
			];
		}

		if ( $is_public ) {
			$capabilities['read'] = 'read';
		}
	}

	// If no post type object is found, we cannot check access.
	if ( ! $wp_object ) {
		return null;
	}

	// Check if there are any capabilities mapped for this type object.
	foreach ( $capabilities as $access_type => $capability ) {
		if ( $capability ) {
			if ( is_array( $capability ) ) {
				foreach ( $capability as $k => $cap ) {
					if ( isset( $wp_object->cap->{$cap} ) ) {
						$capabilities[ $access_type ][ $k ] = $wp_object->cap->{$cap};
					}
				}
			} elseif ( isset( $wp_object->cap->{$capability} ) ) {
				$capabilities[ $access_type ] = $wp_object->cap->{$capability};
			}
		}
	}

	// If the object is public, allow read for anyone even logged out.
	if ( ! $strict && $wp_object->public && 'read' === $capabilities['read'] && ! $user_id ) {
		$capabilities['read'] = null;
	}

	/**
	 * Allow filtering the list of capabilities used for checking access against an object type or singular object.
	 *
	 * @since 3.1.0
	 *
	 * @param array          $capabilities The list of capabilities used for checking access against an object type or singular object.
	 * @param int            $user_id      The user ID to check against.
	 * @param array          $info         {
	 *                                     The normalized Pod information referenced.
	 *
	 * @type string|null     $object_type  The object type (if set).
	 * @type string|null     $object_name  The object name (if set).
	 * @type int|string|null $item_id      The item ID (if set).
	 * @type Pods|null       $pods         The Pods object (if built or provided).
	 * @type Pod|null        $pod          The Pod object (if built or provided).
	 *                                     }
	 */
	return (array) apply_filters(
		'pods_access_map_capabilities',
		$capabilities,
		$user_id,
		$info
	);
}

/**
 * Determine whether the object type/name is public.
 *
 * @since 3.1.0
 *
 * @param array          $args        {
 *                                    The arguments to use.
 *
 * @type string|null     $object_type The object type.
 * @type string|null     $object_name The object name.
 * @type int|string|null $item_id     The item ID.
 * @type Pods|null       $pods        The Pods object.
 * @type Pod|null        $pod         The Pod object.
 * @type bool            $build_pods  Whether to try to build a Pods object from the object type/name/ID (false by default).
 * @type bool            $build_pod   Whether to try to build a Pod object from the object type/name (false by default).
 *                                    }
 *
 * @param string         $context     The context we are checking from (defaults to shortcode).
 *
 * @return bool Whether the object type/name is public.
 */
function pods_is_type_public( array $args, string $context = 'shortcode' ): bool {
	$args['build_pod'] = true;

	$info = pods_info_from_args( $args );

	$is_public = true;

	$pod_has_public = null;

	$is_post_type    = 'post_type' === $info['object_type'];
	$is_taxonomy     = 'taxonomy' === $info['object_type'];
	$is_pod          = 'pod' === $info['object_type'];
	$is_settings_pod = 'settings' === $info['object_type'];

	$is_shortcode_context = 'shortcode' === $context;
	$is_rest_context      = 'rest' === $context;

	if (
		$info['pod'] instanceof Pod
		&& (
			$is_post_type
			|| $is_taxonomy
			|| $is_pod
			|| $is_settings_pod
		)
	) {
		$is_extended = $info['pod']->is_extended();

		if ( ! $is_extended ) {
			$is_public = $info['pod']->get_arg( 'public', null, true );

			if ( null !== $is_public ) {
				$pod_has_public = true;

				$is_public = filter_var( $is_public, FILTER_VALIDATE_BOOLEAN );

				if ( $is_post_type || $is_taxonomy ) {
					$is_public = $is_public && 1 === (int) $info['pod']->get_arg( 'publicly_queryable', $is_public, true );
				}
			}
		}
	}

	// Maybe handle looking up the visibility based on the object type.
	if ( null === $pod_has_public ) {
		if ( $is_post_type ) {
			// If no object name is provided, we cannot check if it is public.
			if ( empty( $info['object_name'] ) ) {
				$is_public = false;
			} else {
				$post_type_object = get_post_type_object( $info['object_name'] );

				// Post type not found.
				if ( ! $post_type_object ) {
					$is_public = false;
				} else {
					// Align with WordPress viewability: built-in public types like `page` are public even when publicly_queryable is false.
					$is_public = ! empty( $post_type_object->public ) && is_post_type_viewable( $post_type_object );

					// Keep media non-public for dynamic embeds even when WP marks attachment as public.
					if ( $is_public && 'attachment' === $post_type_object->name ) {
						$is_public = false;
					}
				}
			}
		} elseif ( $is_taxonomy ) {
			// If no object name is provided, we cannot check if it is public.
			if ( empty( $info['object_name'] ) ) {
				$is_public = false;
			} else {
				$taxonomy_object = get_taxonomy( $info['object_name'] );

				// Post type not found.
				if ( ! $taxonomy_object ) {
					$is_public = false;
				} else {
					$is_public = $taxonomy_object->public && $taxonomy_object->publicly_queryable;
				}
			}
		} elseif ( 'user' === $info['object_type'] ) {
			// Users are not public for shortcodes.
			if ( $is_shortcode_context || $is_rest_context ) {
				$is_public = false;
			}
		} elseif ( $is_pod || $is_settings_pod ) {
			// Pods need special default handling for shortcodes.
			if ( $is_shortcode_context || $is_rest_context ) {
				$first_pods_version = get_option( 'pods_framework_version_first' );
				$first_pods_version = '' === $first_pods_version ? PODS_VERSION : $first_pods_version;

				$is_public = version_compare( $first_pods_version, '3.1.0-a-1', '<' ) ? true : false;
			}
		}
	}

	/**
	 * Allow filtering whether the object type/name is public.
	 *
	 * @since 3.1.0
	 *
	 * @param bool           $is_public   Whether the object type/name is public.
	 * @param array          $info        {
	 *                                    The normalized Pod information referenced.
	 *
	 * @type string|null     $object_type The object type (if set).
	 * @type string|null     $object_name The object name (if set).
	 * @type int|string|null $item_id     The item ID (if set).
	 * @type Pods|null       $pods        The Pods object (if built or provided).
	 * @type Pod|null        $pod         The Pod object (if built or provided).
	 *                                    }
	 *
	 * @param string|null    $context     The context we are checking from (shortcode or null).
	 */
	return (bool) apply_filters(
		'pods_is_type_public',
		$is_public,
		$info,
		$context
	);
}

/**
 * Determine whether a post should be bypassed because it it has a password.
 *
 * @since 3.1.0
 *
 * @param array          $args        {
 *                                    The arguments to use.
 *
 * @type string|null     $object_type The object type.
 * @type string|null     $object_name The object name.
 * @type int|string|null $item_id     The item ID.
 * @type Pods|null       $pods        The Pods object.
 * @type Pod|null        $pod         The Pod object.
 * @type bool            $build_pods  Whether to try to build a Pods object from the object type/name/ID (false by default).
 * @type bool            $build_pod   Whether to try to build a Pod object from the object type/name (false by default).
 *                                    }
 *
 * @return bool Whether a post should be bypassed because it it has a password.
 */
function pods_access_bypass_post_with_password( array $args ): bool {
	$info = pods_info_from_args( $args );

	if ( 'post_type' !== $info['object_type'] || ! $info['item_id'] ) {
		return false;
	}

	$post = get_post( (int) $info['item_id'] );

	if ( ! $post instanceof WP_Post ) {
		return false;
	}

	// Bypass posts that have a password required but not provided.
	$bypass_post_with_password = post_password_required( $post );

	/**
	 * Allow filtering whether a post should be bypassed because it it has a password.
	 *
	 * @since 3.1.0
	 *
	 * @param bool           $bypass_post_with_password Whether a post should be bypassed because it it has a password.
	 * @param array          $info                      {
	 *                                                  The normalized Pod information referenced.
	 *
	 * @type string|null     $object_type               The object type (if set).
	 * @type string|null     $object_name               The object name (if set).
	 * @type int|string|null $item_id                   The item ID (if set).
	 * @type Pods|null       $pods                      The Pods object (if built or provided).
	 * @type Pod|null        $pod                       The Pod object (if built or provided).
	 *                                                  }
	 */
	return (bool) apply_filters(
		'pods_access_bypass_post_with_password',
		$bypass_post_with_password,
		$info
	);
}

/**
 * Determine whether a post should be bypassed because it is private and capabilities are not met.
 *
 * @since 3.1.0
 *
 * @param array          $args        {
 *                                    The arguments to use.
 *
 * @type string|null     $object_type The object type.
 * @type string|null     $object_name The object name.
 * @type int|string|null $item_id     The item ID.
 * @type Pods|null       $pods        The Pods object.
 * @type Pod|null        $pod         The Pod object.
 * @type bool            $build_pods  Whether to try to build a Pods object from the object type/name/ID (false by default).
 * @type bool            $build_pod   Whether to try to build a Pod object from the object type/name (false by default).
 *                                    }
 *
 * @return bool Whether a post should be bypassed because it is private and capabilities are not met.
 */
function pods_access_bypass_private_post( array $args ): bool {
	$info = pods_info_from_args( $args );

	if ( 'post_type' !== $info['object_type'] || ! $info['item_id'] ) {
		return false;
	}

	$post = get_post( $info['item_id'] );

	if ( ! $post instanceof WP_Post ) {
		return false;
	}

	$bypass_private_post = false;

	if ( ! is_post_publicly_viewable( $post ) ) {
		$can_use_unrestricted = false;

		// Check Pod dynamic features if the status is public.
		if ( is_post_status_viewable( $post->post_status ) ) {
			$can_use_unrestricted = pods_can_use_dynamic_feature_unrestricted( $info, 'display', 'read' );
		}

		if ( $can_use_unrestricted ) {
			$bypass_private_post = false;
		} else {
			$bypass_private_post = ! pods_current_user_can_access_object( $info, 'read' );
		}
	}

	/**
	 * Allow filtering whether a post should be bypassed because it is private.
	 *
	 * @since 3.1.0
	 *
	 * @param bool           $bypass_private_post Whether a post should be bypassed because it is private.
	 * @param array          $info                {
	 *                                            The normalized Pod information referenced.
	 *
	 * @type string|null     $object_type         The object type (if set).
	 * @type string|null     $object_name         The object name (if set).
	 * @type int|string|null $item_id             The item ID (if set).
	 * @type Pods|null       $pods                The Pods object (if built or provided).
	 * @type Pod|null        $pod                 The Pod object (if built or provided).
	 *                                            }
	 */
	return (bool) apply_filters(
		'pods_access_bypass_private_post',
		$bypass_private_post,
		$info
	);
}

/**
 * Determine whether the current user can view a post ID.
 *
 * @since 3.3.9.6
 *
 * @param int $post_id The post ID to check.
 *
 * @return bool Whether the current user can view the post.
 */
function pods_access_can_view_post_id( int $post_id ): bool {
	$post_id = absint( $post_id );

	if ( ! $post_id ) {
		return false;
	}

	$post = get_post( $post_id );

	if ( ! $post instanceof WP_Post ) {
		return false;
	}

	$info = [
		'object_type' => 'post_type',
		'object_name' => $post->post_type,
		'item_id'     => $post_id,
	];

	// Only allow a post ID the current user can view.
	return ! pods_access_bypass_post_with_password( $info )
		&& ! pods_access_bypass_private_post( $info );
}

/**
 * Determine whether dynamic features can be used.
 *
 * @since 3.1.0
 *
 * @return bool Whether dynamic features can be used.
 */
function pods_can_use_dynamic_features( ?Pod $pod = null ): bool {
	// Check if the constant is defined and only override if no $pod is set or dynamic features are totally disabled.
	if (
		defined( 'PODS_DYNAMIC_FEATURES_ALLOW' )
		&& (
			! $pod
			|| ! PODS_DYNAMIC_FEATURES_ALLOW
		)
	) {
		return PODS_DYNAMIC_FEATURES_ALLOW;
	}

	$can_use_dynamic_features = apply_filters( 'pods_access_can_use_dynamic_features', null, $pod );

	if ( is_bool( $can_use_dynamic_features ) ) {
		return $can_use_dynamic_features;
	}

	// Check if all dynamic features are disabled.
	$dynamic_features_allow = pods_get_setting( 'dynamic_features_allow', '1' );
	$dynamic_features_allow = filter_var( $dynamic_features_allow, FILTER_VALIDATE_BOOLEAN );

	if ( $dynamic_features_allow && $pod instanceof Pod ) {
		// Check if all dynamic features are disabled for the Pod.
		$dynamic_features_allow = $pod->get_arg( 'dynamic_features_allow', 'inherit' );

		if ( 'inherit' === $dynamic_features_allow ) {
			$dynamic_features_allow = pods_is_type_public(
				[
					'pod' => $pod,
				]
			);
		} else {
			$dynamic_features_allow = filter_var( $dynamic_features_allow, FILTER_VALIDATE_BOOLEAN );
		}
	}

	return $dynamic_features_allow;
}

/**
 * Determine whether any or a specific dynamic feature can be used.
 *
 * @since 3.1.0
 *
 * @param string $type The dynamic feature type.
 *
 * @return bool Whether any or a specific dynamic feature can be used.
 */
function pods_can_use_dynamic_feature( string $type ): bool {
	if ( ! pods_can_use_dynamic_features() ) {
		return false;
	}

	if ( empty( $type ) ) {
		return false;
	}

	// Handle the constants.
	if ( 'view' === $type && defined( 'PODS_SHORTCODE_ALLOW_VIEWS' ) && ! PODS_SHORTCODE_ALLOW_VIEWS ) {
		return false;
	}

	$can_use_dynamic_feature = apply_filters( 'pods_access_can_use_dynamic_feature', null, $type );

	if ( is_bool( $can_use_dynamic_feature ) ) {
		return $can_use_dynamic_feature;
	}

	$dynamic_features_enabled = (array) pods_get_setting( 'dynamic_features_enabled', [
		'display',
		'form',
	] );
	$dynamic_features_enabled = array_filter( $dynamic_features_enabled );

	$constant_dynamic_features_enabled = defined( 'PODS_DYNAMIC_FEATURES_ENABLED' ) ? PODS_DYNAMIC_FEATURES_ENABLED : false;

	if ( false !== $constant_dynamic_features_enabled && ! is_array( $constant_dynamic_features_enabled ) ) {
		$constant_dynamic_features_enabled = explode( ',', $constant_dynamic_features_enabled );
		$constant_dynamic_features_enabled = array_filter( $constant_dynamic_features_enabled );

		$dynamic_features_enabled = $constant_dynamic_features_enabled;
	}

	if ( empty( $dynamic_features_enabled ) ) {
		return false;
	}

	return in_array( $type, $dynamic_features_enabled, true );
}

/**
 * Determine whether specific dynamic feature is unrestricted.
 *
 * @since 3.1.0
 *
 * @param array          $args        {
 *                                    The arguments to use.
 *
 * @type string|null     $object_type The object type.
 * @type string|null     $object_name The object name.
 * @type int|string|null $item_id     The item ID.
 * @type Pods|null       $pods        The Pods object.
 * @type Pod|null        $pod         The Pod object.
 * @type bool            $build_pods  Whether to try to build a Pods object from the object type/name/ID (false by default).
 * @type bool            $build_pod   Whether to try to build a Pod object from the object type/name (false by default).
 *                                    }
 *
 * @param string         $type        The dynamic feature type.
 * @param string         $mode        The dynamic feature mode (like "add" or "edit" for the form feature).
 *
 * @return bool Whether specific dynamic feature is unrestricted.
 */
function pods_can_use_dynamic_feature_unrestricted( array $args, string $type, ?string $mode = null ): bool {
	if ( ! pods_can_use_dynamic_feature( $type ) ) {
		return false;
	}

	if ( defined( 'PODS_DYNAMIC_FEATURES_RESTRICT' ) && ! PODS_DYNAMIC_FEATURES_RESTRICT ) {
		return true;
	}

	$can_use_dynamic_features_unrestricted = apply_filters( 'pods_access_can_use_dynamic_features_unrestricted', null, $args, $type, $mode );

	if ( is_bool( $can_use_dynamic_features_unrestricted ) ) {
		return $can_use_dynamic_features_unrestricted;
	}

	$can_use_unrestricted = false;

	$args['build_pod'] = true;

	$info = pods_info_from_args( $args );

	if ( ! $info['pod'] ) {
		$can_use_unrestricted = false;
	} else {
		$is_public_content_type = pods_is_type_public( $info );

		$default_restricted_dynamic_features = [
			'form',
		];

		if ( ! $is_public_content_type ) {
			$default_restricted_dynamic_features[] = 'display';
		}

		$default_restricted_dynamic_features_forms = [
			'edit',
		];

		if ( ! $is_public_content_type ) {
			$default_restricted_dynamic_features_forms[] = 'add';
		}

		// Check if all dynamic features are unrestricted.
		$restrict_dynamic_features = $info['pod']->get_arg( 'restrict_dynamic_features', '1' );
		$restrict_dynamic_features = filter_var( $restrict_dynamic_features, FILTER_VALIDATE_BOOLEAN );

		if ( ! $restrict_dynamic_features ) {
			$can_use_unrestricted = true;
		} elseif ( ! empty( $type ) ) {
			if ( defined( 'PODS_DYNAMIC_FEATURES_RESTRICTED' ) && false !== PODS_DYNAMIC_FEATURES_RESTRICTED ) {
				$constant_restricted_dynamic_features = PODS_DYNAMIC_FEATURES_RESTRICTED;

				if ( ! is_array( $constant_restricted_dynamic_features ) ) {
					$constant_restricted_dynamic_features = explode( ',', $constant_restricted_dynamic_features );
				}

				$restricted_dynamic_features = $constant_restricted_dynamic_features;
			} else {
				$restricted_dynamic_features = (array) $info['pod']->get_arg( 'restricted_dynamic_features', $default_restricted_dynamic_features );
			}

			$restricted_dynamic_features = array_filter( $restricted_dynamic_features );

			if ( empty( $restricted_dynamic_features ) ) {
				$can_use_unrestricted = true;
			} else {
				$can_use_unrestricted = ! in_array( $type, $restricted_dynamic_features, true );
			}

			if ( ! $can_use_unrestricted && 'form' === $type && $mode ) {
				if ( defined( 'PODS_DYNAMIC_FEATURES_RESTRICTED_FORMS' ) && false !== PODS_DYNAMIC_FEATURES_RESTRICTED_FORMS ) {
					$constant_restricted_dynamic_features_forms = PODS_DYNAMIC_FEATURES_RESTRICTED_FORMS;

					if ( ! is_array( $constant_restricted_dynamic_features_forms ) ) {
						$constant_restricted_dynamic_features_forms = explode( ',', $constant_restricted_dynamic_features_forms );
					}

					$restricted_dynamic_features_forms = $constant_restricted_dynamic_features_forms;
				} else {
					$restricted_dynamic_features_forms = (array) $info['pod']->get_arg( 'restricted_dynamic_features_forms', $default_restricted_dynamic_features_forms );
				}

				$restricted_dynamic_features_forms = array_filter( $restricted_dynamic_features_forms );

				if ( empty( $restricted_dynamic_features_forms ) ) {
					$can_use_unrestricted = true;
				} else {
					$can_use_unrestricted = ! in_array( $mode, $restricted_dynamic_features_forms, true );
				}
			}
		}
	}

	return $can_use_unrestricted;
}

/**
 * Get the access notice for admin user based on object type and object name.
 *
 * @since 3.1.0
 *
 * @param array          $args          {
 *                                      The arguments to use.
 *
 * @type string|null     $object_type   The object type.
 * @type string|null     $object_name   The object name.
 * @type int|string|null $item_id       The item ID.
 * @type Pods|null       $pods          The Pods object.
 * @type Pod|null        $pod           The Pod object.
 * @type bool            $build_pods    Whether to try to build a Pods object from the object type/name/ID (false by default).
 * @type bool            $build_pod     Whether to try to build a Pod object from the object type/name (false by default).
 *                                      }
 *
 * @param bool           $force_message Whether to force the message to show even if messages are hidden by a setting.
 * @param string|null    $message       A custom message to use for the notice text.
 *
 * @return string The access notice for admin user based on object type and object name.
 */
function pods_get_access_admin_notice( array $args, bool $force_message = false, ?string $message = null ): string {
	$args['build_pod'] = true;

	$info = pods_info_from_args( $args );

	$identifier_for_html = esc_html( json_encode( [
		'object_type' => $info['object_type'],
		'object_name' => $info['object_name'],
		'item_id'     => $info['item_id'],
	] ) );

	// Check if constant is hiding all notices.
	if ( ! $force_message && defined( 'PODS_ACCESS_HIDE_NOTICES' ) && PODS_ACCESS_HIDE_NOTICES ) {
		return '<!-- pods:access-notices/admin/hidden-by-constant ' . $identifier_for_html . ' -->';
	}

	// Check notice setting for the Pod itself.
	if ( $info['pod'] instanceof Pod ) {
		$show_access_admin_notices_for_pod = $info['pod']->get_arg( 'show_access_admin_notices', 'inherit' );

		if ( 'inherit' !== $show_access_admin_notices_for_pod ) {
			$show_access_admin_notices_for_pod = filter_var( $show_access_admin_notices_for_pod, FILTER_VALIDATE_BOOLEAN );

			// Check if all notices have been dismissed for the pod.
			if ( ! $force_message && ! $show_access_admin_notices_for_pod ) {
				return '<!-- pods:access-notices/admin/hidden-by-pod ' . $identifier_for_html . ' -->';
			}
		}
	}

	// Show notice that this content may not be visible to others.
	$show_access_admin_notices = pods_get_setting( 'show_access_admin_notices', true );
	$show_access_admin_notices = filter_var( $show_access_admin_notices, FILTER_VALIDATE_BOOLEAN );

	// Check if all notices have been dismissed.
	if ( ! $force_message && ! $show_access_admin_notices ) {
		return '<!-- pods:access-notices/admin/hidden-by-setting ' . $identifier_for_html . ' -->';
	}

	$summary = esc_html__( 'Pods Access Rights: Admin-only Notice', 'pods' );

	if ( $message ) {
		$content = wpautop( $message );
	} else {
		$content = sprintf(
			'
				<p>
					%1$s
					<br />
					<span class="pods-ui-notice-action-links">
						<a href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a>
						| <a href="%4$s" target="_blank" rel="noopener noreferrer">%5$s</a>
					</span>
				</p>
			',
			esc_html__( 'The content type or the content below is not public and may not be available to everyone else.', 'pods' ),
			esc_url( 'https://docs.pods.io/displaying-pods/access-rights-in-pods/' ),
			esc_html__( 'How access rights work with Pods (Documentation)', 'pods' ),
			esc_url( admin_url( 'admin.php?page=pods-settings#heading-security' ) ),
			esc_html__( 'Edit other access right options', 'pods' )
		);
	}

	return '<!-- pods:access-notices/admin/message ' . $identifier_for_html . ' -->'
	       . pods_message(
		       sprintf(
			       '
					<details open>
						<summary><strong>%1$s</strong></summary>
						%2$s
					</details>
				',
			       wp_strip_all_tags( ! empty( $info['summary'] ) ? $info['summary'] : $summary ),
			       ! empty( $info['content'] ) ? wpautop( $info['content'] ) : $content
		       ),
		       'notice',
		       true
	       );
}

/**
 * Get the access notice for non-admin user based on object type and object name.
 *
 * @since 3.1.0
 *
 * @param array          $args          {
 *                                      The arguments to use.
 *
 * @type string|null     $object_type   The object type.
 * @type string|null     $object_name   The object name.
 * @type int|string|null $item_id       The item ID.
 * @type Pods|null       $pods          The Pods object.
 * @type Pod|null        $pod           The Pod object.
 * @type bool            $build_pods    Whether to try to build a Pods object from the object type/name/ID (false by default).
 * @type bool            $build_pod     Whether to try to build a Pod object from the object type/name (false by default).
 *                                      }
 *
 * @param bool           $force_message Whether to force the message to show even if messages are hidden by a setting.
 * @param string|null    $message       A custom message to use for the notice text.
 *
 * @return string The access notice for non-admin user based on object type and object name.
 */
function pods_get_access_user_notice( array $args, bool $force_message = false, ?string $message = null ): string {
	$args['build_pod'] = true;

	$info = pods_info_from_args( $args );

	$identifier_for_html = esc_html( json_encode( [
		'object_type' => $info['object_type'],
		'object_name' => $info['object_name'],
		'item_id'     => $info['item_id'],
	] ) );

	// Check for password-protected post.
	if ( $info['item_id'] && pods_access_bypass_post_with_password( $info ) ) {
		$message = get_the_password_form( $info['item_id'] );

		return '<!-- pods:access-notices/user/protected/message ' . $identifier_for_html . ' -->'
		       . pods_message(
			       sprintf(
				       '<p><strong>%1$s</strong></p> %2$s',
				       esc_html__( 'Access Restricted', 'pods' ),
				       $message
			       ),
			       'error',
			       true
		       );
	}

	// Check if constant is hiding all notices.
	if ( ! $force_message && defined( 'PODS_ACCESS_HIDE_NOTICES' ) && PODS_ACCESS_HIDE_NOTICES ) {
		return '<!-- pods:access-notices/user/hidden-by-constant ' . $identifier_for_html . ' -->';
	}

	// Check notice setting for the Pod itself.
	if ( $info['pod'] instanceof Pod ) {
		$show_access_restricted_messages_for_pod = $info['pod']->get_arg( 'show_access_restricted_messages', 'inherit' );

		if ( 'inherit' !== $show_access_restricted_messages_for_pod ) {
			$show_access_restricted_messages_for_pod = filter_var( $show_access_restricted_messages_for_pod, FILTER_VALIDATE_BOOLEAN );

			// Check if all notices have been dismissed for the pod.
			if ( ! $force_message && ! $show_access_restricted_messages_for_pod ) {
				return '<!-- pods:access-notices/user/hidden-by-pod ' . $identifier_for_html . ' -->';
			}
		}
	}

	// Show notice that this content may not be visible to others.
	$show_access_restricted_messages = pods_get_setting( 'show_access_restricted_messages', false );
	$show_access_restricted_messages = filter_var( $show_access_restricted_messages, FILTER_VALIDATE_BOOLEAN );

	// Check if all notices have been dismissed.
	if ( ! $force_message && ! $show_access_restricted_messages ) {
		return '<!-- pods:access-notices/user/hidden-by-setting ' . $identifier_for_html . ' -->';
	}

	$message = $message ?? esc_html__( 'You do not have access to this embedded content.', 'pods' );

	return '<!-- pods:access-notices/user/message ' . $identifier_for_html . ' -->'
	       . pods_message(
		       sprintf(
			       '<p><strong>%1$s:</strong> %2$s</p>',
			       esc_html__( 'Access Restricted', 'pods' ),
			       $message
		       ),
		       'error',
		       true
	       );
}

/**
 * Determine whether SQL clauses can be used with dynamic features.
 *
 * @since 3.1.0
 *
 * @param null|string $clause_type The clause type to check if allowed, if null used then it checks if any clauses are allowed.
 *
 * @return bool Whether SQL clauses can be used with dynamic features.
 */
function pods_can_use_dynamic_feature_sql_clauses( ?string $clause_type = null ): bool {
	// Set default to most simple clause type check (simple).
	$clause_type = $clause_type ?: 'simple';

	if ( defined( 'PODS_DISABLE_SHORTCODE_SQL' ) ) {
		// Negate the check since this is a "disable" constant.
		return ! PODS_DISABLE_SHORTCODE_SQL;
	}

	if ( defined( 'PODS_DYNAMIC_FEATURES_ALLOW_SQL_CLAUSES' ) ) {
		$allow_sql_clauses = PODS_DYNAMIC_FEATURES_ALLOW_SQL_CLAUSES;
	} else {
		$cached_allow_sql_clauses = pods_transient_get( 'pods_dynamic_features_allow_sql_clauses' );

		if ( is_string( $cached_allow_sql_clauses ) ) {
			$allow_sql_clauses = $cached_allow_sql_clauses;
		} else {
			// Default off for every site; admins must explicitly enable SQL clauses.
			$allow_sql_clauses = pods_get_setting( 'dynamic_features_allow_sql_clauses', '0' );

			pods_transient_set( 'pods_dynamic_features_allow_sql_clauses', (string) $allow_sql_clauses );
		}
	}

	if (
		false === $allow_sql_clauses
		|| '0' === (string) $allow_sql_clauses
	) {
		return false;
	}

	// The "all" option is inclusive of "simple".
	if ( 'simple' === $clause_type && 'all' === $allow_sql_clauses ) {
		return true;
	}

	return $clause_type === $allow_sql_clauses;
}

/**
 * Determine whether a callback can be used.
 *
 * Only plain function-name string callbacks are permitted by default. Closures,
 * invokable objects, array callables ( [ $object, 'method' ] / [ 'Class', 'method' ] ),
 * and string class method references ( "Class::method" ) are rejected unless
 * class callbacks are enabled via the PODS_ALLOW_CLASS_CALLBACKS constant or the
 * "pods_access_allow_class_callbacks" filter.
 *
 * @since 3.1.0
 *
 * @param string|callable $callback The callback to check.
 * @param array           $params   Parameters used by Pods::helper() method.
 * @param mixed|null      $value    The value that will be passed to the callback.
 *
 * @return bool Whether the callback can be used.
 */
function pods_access_callback_allowed( $callback, array $params = [], $value = null ): bool {
	// Class-based callbacks are disabled by default; only plain function-name string callbacks are permitted. Set the PODS_ALLOW_CLASS_CALLBACKS constant to true (or use the "pods_access_allow_class_callbacks" filter) to permit closures, invokable objects, array callables, and "Class::method" strings.
	$allow_class_callbacks = defined( 'PODS_ALLOW_CLASS_CALLBACKS' ) && PODS_ALLOW_CLASS_CALLBACKS;

	/**
	 * Filter whether class-based callbacks are permitted (closures, invokable
	 * objects, array callables, and "Class::method" strings).
	 *
	 * @since 3.3.9.1
	 *
	 * @param bool            $allow_class_callbacks Whether class-based callbacks are allowed.
	 * @param string|callable $callback              The callback being checked.
	 * @param array           $params                Parameters used by Pods::helper() method.
	 */
	$allow_class_callbacks = (bool) apply_filters( 'pods_access_allow_class_callbacks', $allow_class_callbacks, $callback, $params );

	if ( ! is_string( $callback ) ) {
		return $allow_class_callbacks;
	}

	if ( ! pods_can_use_dynamic_feature( 'display' ) ) {
		return false;
	}

	if (
		defined( 'PODS_DISPLAY_CALLBACKS' )
		&& ! PODS_DISPLAY_CALLBACKS
	) {
		return false;
	}

	/**
	 * Allows changing whether callbacks are allowed to run.
	 *
	 * @param bool  $allow_callbacks Whether callbacks are allowed to run.
	 * @param array $params          Parameters used by Pods::helper() method.
	 *
	 * @since 2.8.0
	 */
	$allow_callbacks = (bool) apply_filters( 'pods_helper_allow_callbacks', true, $params );

	if ( ! $allow_callbacks ) {
		return false;
	}

	/*
	 * Allowed callbacks. A callback must appear here (or in a user/filter
	 * addition) to be usable. Comparison is case- and namespace-insensitive,
	 * so entries are lowercase.
	 */
	$allowed = [
		// Escaping / output.
		'esc_attr',
		'esc_html',
		'esc_js',
		'esc_url',

		// Post display-by-ID.
		'get_permalink',
		'get_the_date',
		'get_the_excerpt',
		'get_the_modified_date',
		'get_the_modified_time',
		'get_the_post_thumbnail',
		'get_the_post_thumbnail_url',
		'get_the_time',
		'get_the_title',

		// Term display-by-ID.
		'get_cat_name',
		'get_category_link',
		'get_tag_link',
		'get_term_link',

		// User display-by-ID.
		'get_author_posts_url',
		'get_avatar',
		'get_avatar_url',

		// Formatting (PHP).
		'abs',
		'absint',
		'ceil',
		'floatval',
		'floor',
		'htmlentities',
		'htmlspecialchars',
		'intval',
		'ltrim',
		'nl2br',
		'normalize_whitespace',
		'number_format',
		'number_format_i18n',
		'round',
		'rtrim',
		'str_word_count',
		'strrev',
		'strtolower',
		'strtoupper',
		'trim',
		'ucfirst',
		'ucwords',
		'wordwrap',
		'wpautop',

		// Formatting (WP)
		'make_clickable',
		'sanitize_html_class',
		'sanitize_title',
		'sanitize_title_with_dashes',
		'strip_tags',
		'wp_kses_data',
		'wp_kses_post',
		'wp_strip_all_tags',
		'wp_trim_words',
		'wptexturize',

		// Formatting (Pods)
		'pods_serial_comma',
	];

	if ( defined( 'PODS_DISPLAY_CALLBACKS' ) ) {
		$display_callbacks = PODS_DISPLAY_CALLBACKS;
	} else {
		$display_callbacks = pods_get_setting( 'display_callbacks', 'restricted' );
	}

	if ( '0' === $display_callbacks ) {
		return false;
	}

	// Maybe specify additional allowed callbacks on top of the built-in list.
	if ( 'customized' === $display_callbacks ) {
		if ( defined( 'PODS_DISPLAY_CALLBACKS_ALLOWED' ) ) {
			$display_callbacks_allowed = PODS_DISPLAY_CALLBACKS_ALLOWED;
		} else {
			$display_callbacks_allowed = pods_get_setting( 'display_callbacks_allowed', '' );
		}

		if ( ! is_array( $display_callbacks_allowed ) ) {
			$display_callbacks_allowed = str_replace( "\n", ',', $display_callbacks_allowed );
			$display_callbacks_allowed = explode( ',', $display_callbacks_allowed );
		}

		$display_callbacks_allowed = array_map( 'trim', $display_callbacks_allowed );
		$display_callbacks_allowed = array_filter( $display_callbacks_allowed );

		/**
		 * Allow filtering the custom prefix used for the display callbacks that can be used with Pods.
		 *
		 * Default: custom_pods_callback_
		 *
		 * @since 3.3.9.2
		 *
		 * @param string $custom_prefix The custom prefix used for the display callbacks that can be used with Pods.
		 */
		$custom_prefix = apply_filters( 'pods_access_callbacks_custom_prefix', 'custom_pods_callback_' );

		$display_callbacks_allowed = array_values(
			array_filter(
				$display_callbacks_allowed,
				static function ( $name ) use ( $custom_prefix ) {
					$normalized = ltrim( strtolower( (string) $name ), '\\' );

					return 0 === strpos( $normalized, $custom_prefix );
				}
			)
		);

		if ( ! empty( $display_callbacks_allowed ) ) {
			$allowed = array_merge( $allowed, $display_callbacks_allowed );
		}
	}

	/**
	 * Allows adjusting the allowed callbacks as needed.
	 *
	 * @param array $allowed List of callbacks explicitly allowed.
	 * @param array $params  Parameters used by Pods::helper() method.
	 *
	 * @since 2.7.0
	 */
	$allowed = apply_filters( 'pods_helper_allowed_callbacks', $allowed, $params );

	// Clean up helper callback (if string).
	if ( is_string( $callback ) ) {
		$callback = wp_strip_all_tags( str_replace( [ '`', chr( 96 ) ], "'", $callback ) );
	}

	/*
	 * Normalize for comparison. PHP function/method names are case-insensitive
	 * and may be written with a leading namespace separator, so "SYSTEM",
	 * "System", and "\system" must all be treated as "system". The allowed list
	 * is normalized the same way so matching is consistent.
	 */
	$normalized_callback = ltrim( strtolower( trim( (string) $callback ) ), '\\' );

	/*
	 * Reject class method callbacks expressed as strings unless class callbacks
	 * are explicitly enabled. The scope resolution operator "::" only appears in
	 * static method references such as "Class::method", "\Namespace\Class::method",
	 * or "parent::method".
	 */
	if ( ! $allow_class_callbacks && false !== strpos( $normalized_callback, '::' ) ) {
		pods_access_record_disallowed_display_callback( $callback );

		return false;
	}

	$allowed = array_map( 'strtolower', $allowed );

	/*
	 * Class method strings skip the built-in allow list when class callbacks
	 * are enabled.
	 */
	if ( $allow_class_callbacks && false !== strpos( $normalized_callback, '::' ) ) {
		return true;
	}

	$is_allowed = in_array( $normalized_callback, $allowed, true );

	if ( ! $is_allowed ) {
		pods_access_record_disallowed_display_callback( $callback );
	}

	// Check certain callbacks to see if object is public and if the user has access to it.
	if ( $is_allowed ) {
		$post_related_callbacks = [
			'get_permalink',
			'get_the_date',
			'get_the_excerpt',
			'get_the_modified_date',
			'get_the_modified_time',
			'get_the_post_thumbnail',
			'get_the_post_thumbnail_url',
			'get_the_time',
			'get_the_title',
		];

		if ( is_scalar( $value ) && in_array( $normalized_callback, $post_related_callbacks, true ) ) {
			$post = get_post( (int) $value );

			if ( $post ) {
				$post_info = [
					'object_type' => 'post_type',
					'object_name' => $post->post_type,
					'item_id'     => $post->ID,
				];

				// Block when the post is private/draft or password-protected for the current user.
				if (
					pods_access_bypass_private_post( $post_info )
					|| pods_access_bypass_post_with_password( $post_info )
				) {
					$is_allowed = false;
				}
			}
		}
	}

	return $is_allowed;
}

/**
 * Get the unique list of disallowed display callbacks stored in cache.
 *
 * @since 3.3.9.2
 *
 * @return string[] Unique callback names.
 */
function pods_get_disallowed_display_callbacks(): array {
	$existing = pods_transient_get( 'pods_disallowed_display_callbacks' );

	if ( empty( $existing ) ) {
		return [];
	}

	$existing = array_filter( array_map( 'trim', explode( ',', (string) $existing ) ) );

	return array_values( array_unique( $existing ) );
}

/**
 * Record a disallowed display callback into the cache.
 *
 * Stores a unique comma-separated list for up to 30 days. Recording is skipped
 * when display callback notices are disabled.
 *
 * @since 3.3.9.2
 *
 * @param string $callback The cleaned callback name that was rejected.
 */
function pods_access_record_disallowed_display_callback( string $callback ): void {
	if ( ! pods_is_truthy( pods_get_setting( 'show_display_callback_notices', '1' ) ) ) {
		return;
	}

	$callback = trim( $callback );

	if ( '' === $callback ) {
		return;
	}

	$existing = pods_get_disallowed_display_callbacks();

	if ( in_array( $callback, $existing, true ) ) {
		return;
	}

	$existing[] = $callback;

	pods_transient_set(
		'pods_disallowed_display_callbacks',
		implode( ',', array_unique( $existing ) ),
		30 * DAY_IN_SECONDS
	);
}

/**
 * Clear the cached list of disallowed display callbacks.
 *
 * @since 3.3.9.2
 */
function pods_access_clear_disallowed_display_callbacks(): void {
	pods_transient_clear( 'pods_disallowed_display_callbacks' );
}

/**
 * Get the pod access tab options for a specific pod.
 *
 * @since 3.1.0
 *
 * @param string   $pod_type The pod type.
 * @param string   $pod_name The pod name.
 * @param null|Pod $pod      The pod object.
 *
 * @return array The pod access tab options for a specific pod.
 */
function pods_access_pod_options( string $pod_type, string $pod_name, ?Pod $pod = null ): array {
	$first_pods_version = get_option( 'pods_framework_version_first' );
	$first_pods_version = '' === $first_pods_version ? PODS_VERSION : $first_pods_version;

	$options = [];

	$options['security_access_rights_info'] = [
		'label'        => __( 'How access rights work in Pods', 'pods' ),
		'type'         => 'html',
		'html_content' => sprintf(
			'
				<p>%1$s</p>
				<p><a href="https://docs.pods.io/displaying-pods/access-rights-in-pods/" target="_blank" rel="noopener noreferrer">%2$s</a> <span class="dashicon dashicons dashicons-external"></span></p>
			',
			__( 'Pods handles access rights similar to how WordPress itself works.', 'pods' ),
			__( 'Read more about how access rights work in Pods on our Documentation site', 'pods' )
		),
	];

	if ( 'pod' === $pod_type ) {
		$options['public'] = [
			'label'             => __( 'Public', 'pods' ),
			'help'              => __( 'You can still embed Pods Content and Forms through PHP and make use of other features directly through code.', 'pods' ),
			'description'       => __( 'When a content type is public, it can be viewed by anyone when it is embedded through Dynamic Features. Otherwise, a user will need to have the corresponding "read" capability for the content type.', 'pods' ),
			'type'              => 'boolean',
			'default'           => version_compare( $first_pods_version, '3.1.0-a-1', '<' ) ? true : false,
			'boolean_yes_label' => '',
		];
	}

	if ( pods_can_use_dynamic_features() ) {
		$options['dynamic_features_allow'] = [
			'label'              => __( 'Dynamic Features', 'pods' ),
			'help'               => [
				__( 'Enabling Dynamic Features will also enable the additional access rights checks for user access. This ensures that people viewing embedded content and forms have the required capabilities. Even when Dynamic Features are disabled, you can still embed Pods Content and Forms through PHP and make use of other features directly through code.', 'pods' ),
				'https://docs.pods.io/displaying-pods/access-rights-in-pods/',
			],
			'description'        => __( 'Dynamic features include Pods Shortcodes, Blocks, and Widgets which let you embed content and forms on your site.', 'pods' ),
			'type'               => 'pick',
			'default'            => 'inherit',
			'pick_format_type'   => 'single',
			'pick_format_single' => 'radio',
			'data'               => [
				'inherit' => __( 'WP Default - If the content type is marked "Public" with WordPress then Dynamic Features will be enabled.', 'pods' ),
				'1'       => __( 'Enable Dynamic Features including Pods Shortcodes, Blocks, and Widgets for this content type', 'pods' ),
				'0'       => __( 'Disable All Dynamic Features in Pods for this content type', 'pods' ),
			],
			'dependency'         => true,
		];

		$is_public_content_type = pods_is_type_public(
			[
				'pod' => $pod,
			]
		);

		$options['restrict_dynamic_features'] = [
			'label'              => __( 'Restrict Dynamic Features', 'pods' ),
			'help'               => [
				__( 'This will check access rights for whether someone should have access to specific content before a they can view, modify, or interact with that content.', 'pods' ),
				'https://docs.pods.io/displaying-pods/access-rights-in-pods/',
			],
			'description'        => sprintf(
				'<strong>%1$s</strong> %2$s',
				esc_html__( 'Warning:', 'pods' ),
				esc_html__( 'If you have authors/contributors on your site then disabling this would give them access to embedding content/forms without access checks for them or whoever views the embeds on the front of your site. Caution is always advised before giving access to other users you may not trust.', 'pods' )
			),
			'type'               => 'pick',
			'default'            => '1',
			'pick_format_type'   => 'single',
			'pick_format_single' => 'radio',
			'data'               => [
				'0' => __( 'Unrestricted - Do not check for access rights for embedded content (only use this if you trust ALL users who have access to create content)', 'pods' ),
				'1' => __( 'Restricted - Check access rights for embedded content', 'pods' ),
			],
			'excludes-on'        => [ 'dynamic_features_allow' => '0' ],
		];

		$default_restricted_dynamic_features = [
			'form',
		];

		if ( ! $is_public_content_type ) {
			$default_restricted_dynamic_features[] = 'display';
		}

		$options['restricted_dynamic_features'] = [
			'label'             => __( 'Dynamic Features to Restrict', 'pods' ),
			'help'              => [
				__( 'This will check access rights for the dynamic feature for whether someone should have access to specific content before a they can view, modify, or interact with that content.', 'pods' ),
				'https://docs.pods.io/displaying-pods/access-rights-in-pods/',
			],
			'type'              => 'pick',
			'default'           => $default_restricted_dynamic_features,
			'pick_format_type'  => 'multi',
			'pick_format_multi' => 'checkbox',
			'data'              => [
				'display' => __( 'Restricted Display - Shortcodes and Blocks that allow querying content from this Pod and displaying any field will check access rights.', 'pods' ),
				'form'    => __( 'Restricted Forms - The Form Shortcode and Block submitting new content or editing existing content will check access rights.', 'pods' ),
			],
			'depends-on'        => [ 'restrict_dynamic_features' => '1' ],
			'excludes-on'       => [ 'dynamic_features_allow' => '0' ],
		];

		$default_restricted_dynamic_features_forms = [
			'edit',
		];

		if ( ! $is_public_content_type ) {
			$default_restricted_dynamic_features_forms[] = 'add';
		}

		$options['restricted_dynamic_features_forms'] = [
			'label'             => __( 'Dynamic Features to Restrict for Forms', 'pods' ),
			'help'              => [
				__( 'This will check access rights for whether someone should have access to specific content before a they can add or edit content.', 'pods' ),
				'https://docs.pods.io/displaying-pods/access-rights-in-pods/',
			],
			'type'              => 'pick',
			'default'           => $default_restricted_dynamic_features_forms,
			'pick_format_type'  => 'multi',
			'pick_format_multi' => 'checkbox',
			'data'              => [
				'add'  => __( 'Restricted Add New Forms - Embedding the Form Shortcode and Block to allow for adding new content will check access rights.', 'pods' ),
				'edit' => __( 'Restricted Edit Forms - Embedding the Form Shortcode and Block to allow for editing existing content will check access rights.', 'pods' ),
			],
			'depends-on-multi'  => [ 'restricted_dynamic_features' => 'form' ],
			'excludes-on'       => [ 'dynamic_features_allow' => '0' ],
		];

		$options['show_access_restricted_messages'] = [
			'label'              => __( 'Access-related Restricted Messages', 'pods' ),
			'help'               => [
				__( 'Access-related Restricted Messages will show to anyone who does not have access to add/edit/read a specific item from a content type.', 'pods' ),
				'https://docs.pods.io/displaying-pods/access-rights-in-pods/',
			],
			'type'               => 'pick',
			'default'            => 'inherit',
			'pick_format_type'   => 'single',
			'pick_format_single' => 'radio',
			'data'               => [
				'1'       => __( 'Enable access-related restricted messages for forms/content displayed (instead of the form/content output)', 'pods' ),
				'0'       => __( 'Disable access-related restricted messages for forms/content displayed (the form/content output will be blank)', 'pods' ),
				'inherit' => __( 'Default - Use the global Pods setting for this', 'pods' ),
			],
			'depends-on'         => [ 'restrict_dynamic_features' => '1' ],
			'excludes-on'        => [ 'dynamic_features_allow' => '0' ],
		];

		$options['show_access_admin_notices'] = [
			'label'              => __( 'Access-related Admin Notices', 'pods' ),
			'help'               => [
				__( 'Access-related Admin Notices will only show to admins and will appear above content/forms that may not be entirely public.', 'pods' ),
				'https://docs.pods.io/displaying-pods/access-rights-in-pods/',
			],
			'type'               => 'pick',
			'default'            => 'inherit',
			'pick_format_type'   => 'single',
			'pick_format_single' => 'radio',
			'data'               => [
				'1'       => __( 'Enable access-related admin notices above forms/content displayed', 'pods' ),
				'0'       => __( 'Disable access-related admin notices above forms/content displayed', 'pods' ),
				'inherit' => __( 'Default - Use the global Pods setting for this', 'pods' ),
			],
			'depends-on'         => [ 'restrict_dynamic_features' => '1' ],
			'excludes-on'        => [ 'dynamic_features_allow' => '0' ],
		];
	}

	$options['security_access_rights_preview'] = [
		'label'        => __( 'Capabilities preview', 'pods' ),
		'type'         => 'html',
		'html_content' => '
			<p>' . esc_html__( 'Below is a list of capabilities that a user will normally need for this content.', 'pods' ) . '</p>
		' . pods_access_get_capabilities_preview( $pod_type, $pod_name ),
	];

	return $options;
}

/**
 * Get the list of dynamic features allow options.
 *
 * @since 3.1.0
 *
 * @return array The list of dynamic features allow options.
 */
function pods_access_get_dynamic_features_allow_options(): array {
	return [
		'inherit' => __( 'WP Default (if content type is Public)', 'pods' ),
		'1'       => __( 'Enabled', 'pods' ),
		'0'       => '🔒 ' . __( 'Disabled', 'pods' ),
	];
}

/**
 * Get the list of restricted dynamic features options.
 *
 * @since 3.1.0
 *
 * @return array The list of restricted dynamic features options.
 */
function pods_access_get_restricted_dynamic_features_options(): array {
	return [
		'display' => '🔒 ' . __( 'Display', 'pods' ),
		'form'    => '🔒 ' . __( 'Form', 'pods' ),
	];
}

/**
 * Get the access rights capabilities preview HTML.
 *
 * @since 3.1.0
 *
 * @param string $pod_type The pod type.
 * @param string $pod_name The pod name.
 *
 * @return string The access rights capabilities preview HTML.
 */
function pods_access_get_capabilities_preview( string $pod_type, string $pod_name ): string {
	$capabilities = pods_access_map_capabilities(
		[
			'object_type' => $pod_type,
			'object_name' => $pod_name,
		],
		null,
		true
	);

	if ( null === $capabilities ) {
		$capabilities = [
			'read'   => null,
			'add'    => null,
			'edit'   => null,
			'delete' => null,
		];
	}

	$capabilities_preview = [
		'read'             => esc_html__( 'Read capability', 'pods' ),
		'add'              => esc_html__( 'Add New capability', 'pods' ),
		'edit'             => esc_html__( 'Edit capability', 'pods' ),
		'delete'           => esc_html__( 'Delete capability', 'pods' ),
		'read_private'     => esc_html__( 'Read Private capability', 'pods' ),
		'edit_others'      => esc_html__( 'Edit Others capability', 'pods' ),
		'delete_others'    => esc_html__( 'Delete Others capability', 'pods' ),
		'delete_published' => esc_html__( 'Delete Published capability', 'pods' ),
		'delete_private'   => esc_html__( 'Delete Private capability', 'pods' ),
	];

	$capabilities_preview_list = [
		'<strong>' . $capabilities_preview['read'] . ':</strong> ' . ( $capabilities['read'] ?: __( 'Not restricted', 'pods' ) ),
	];

	if ( 'settings' !== $pod_type ) {
		$capabilities_preview_list[] = '<strong>' . $capabilities_preview['add'] . ':</strong> ' . ( $capabilities['add'] ?: __( 'Not restricted', 'pods' ) );
	}

	$capabilities_preview_list[] = '<strong>' . $capabilities_preview['edit'] . ':</strong> ' . ( $capabilities['edit'] ?: __( 'Not restricted', 'pods' ) );

	if ( 'settings' !== $pod_type ) {
		$capabilities_preview_list[] = '<strong>' . $capabilities_preview['delete'] . ':</strong> ' . ( $capabilities['delete'] ?: __( 'Not restricted', 'pods' ) );
	}

	if ( $capabilities && array_key_exists( 'read_private', $capabilities ) ) {
		$capabilities_preview_list[] = '<strong>' . $capabilities_preview['read_private'] . ':</strong> ' . ( $capabilities['read_private'] ?: __( 'Not restricted', 'pods' ) );
	}

	if ( $capabilities && array_key_exists( 'edit_others', $capabilities ) ) {
		$capabilities_preview_list[] = '<strong>' . $capabilities_preview['edit_others'] . ':</strong> ' . ( $capabilities['edit_others'] ?: __( 'Not restricted', 'pods' ) );
	}

	if ( $capabilities && array_key_exists( 'delete_others', $capabilities ) ) {
		$capabilities_preview_list[] = '<strong>' . $capabilities_preview['delete_others'] . ':</strong> ' . ( $capabilities['delete_others'] ?: __( 'Not restricted', 'pods' ) );
	}

	if ( $capabilities && array_key_exists( 'delete_published', $capabilities ) ) {
		$capabilities_preview_list[] = '<strong>' . $capabilities_preview['delete_published'] . ':</strong> ' . ( $capabilities['delete_published'] ?: __( 'Not restricted', 'pods' ) );
	}

	if ( $capabilities && array_key_exists( 'delete_private', $capabilities ) ) {
		$capabilities_preview_list[] = '<strong>' . $capabilities_preview['delete_private'] . ':</strong> ' . ( $capabilities['delete_private'] ?: __( 'Not restricted', 'pods' ) );
	}

	return '
		<ul>
			<li>' . implode( '</li><li>', $capabilities_preview_list ) . '</li>
		</ul>
	';
}

/**
 * Get the pod settings config for access-related settings.
 *
 * @since 3.1.0
 *
 * @return array The pod settings config for access-related settings.
 */
function pods_access_settings_config(): array {
	// Only use translation functions after `init` to prevent a WP core notice.
	$did_init = doing_action( 'init' ) || did_action( 'init' );

	$first_pods_version = get_option( 'pods_framework_version_first' );
	$first_pods_version = '' === $first_pods_version ? PODS_VERSION : $first_pods_version;

	$fields = [];

	$fields['dynamic_features_allow'] = [
		'name'                        => 'dynamic_features_allow',
		'label'                       => $did_init ? __( 'Dynamic Features', 'pods' ) : '',
		'help'                        => [
			$did_init ? __( 'Enabling Dynamic Features will also enable the additional access rights checks for user access. This ensures that people viewing embedded content and forms have the required capabilities. Even when Dynamic Features are disabled, you can still embed Pods Content and Forms through PHP and make use of other features directly through code.', 'pods' ) : '',
			'https://docs.pods.io/displaying-pods/access-rights-in-pods/',
		],
		'description'                 => $did_init ? __( 'Dynamic features include Pods Shortcodes, Blocks, and Widgets which let you embed content and forms on your site.', 'pods' ) : '',
		'type'                        => 'pick',
		'default'                     => '1',
		'pick_format_type'            => 'single',
		'pick_format_single'          => 'radio',
		'data'                        => [
			'1' => $did_init ? __( 'Enable Dynamic Features including Pods Shortcodes, Blocks, and Widgets', 'pods' ) : '',
			'0' => $did_init ? __( 'Disable All Dynamic Features in Pods', 'pods' ) : '',
		],
		'site_health_data'            => [
			'1' => $did_init ? __( 'Enable', 'pods' ) : '',
			'0' => $did_init ? __( 'Disable', 'pods' ) : '',
		],
		'site_health_include_in_info' => true,
	];

	$fields['security_access_rights_info'] = [
		'name'         => 'security_access_rights_info',
		'label'        => $did_init ? __( 'How access rights work in Pods', 'pods' ) : '',
		'type'         => 'html',
		'html_content' => sprintf(
			'
				<p>%1$s</p>
				<p><a href="https://docs.pods.io/displaying-pods/access-rights-in-pods/" target="_blank" rel="noopener noreferrer">%2$s</a> <span class="dashicon dashicons dashicons-external"></span></p>
			',
			$did_init ? __( 'Pods handles access rights similar to how WordPress itself works.', 'pods' ) : '',
			$did_init ? __( 'Read more about how access rights work in Pods on our Documentation site', 'pods' ) : ''
		),
		'depends-on'   => [ 'dynamic_features_allow' => '1' ],
	];

	$fields['dynamic_features_enabled'] = [
		'name'                        => 'dynamic_features_enabled',
		'label'                       => $did_init ? __( 'Dynamic Features to Enable', 'pods' ) : '',
		'help'                        => [
			$did_init ? __( 'You can choose one or more dynamic features to enable. By default, only Display and Form are enabled.', 'pods' ) : '',
			'https://docs.pods.io/displaying-pods/access-rights-in-pods/',
		],
		'type'                        => 'pick',
		'default'                     => [
			'display',
			'form',
		],
		'pick_format_type'            => 'multi',
		'pick_format_multi'           => 'checkbox',
		'data'                        => [
			'display' => $did_init ? __( 'Display - Shortcodes and Blocks that allow querying content from *any* Pod and displaying any field (WordPress access rights are still checked).', 'pods' ) : '',
			'form'    => $did_init ? __( 'Form - The Form Shortcode and Block that allows submitting new content or editing existing content from *any* Pod (WordPress access rights are still checked).', 'pods' ) : '',
			'view'    => $did_init ? __( 'View - The View Shortcode and Block that allows embedding *any* theme file on a page.', 'pods' ) : '',
		],
		'site_health_data'            => [
			'display' => $did_init ? __( 'Display', 'pods' ) : '',
			'form'    => $did_init ? __( 'Form', 'pods' ) : '',
			'view'    => $did_init ? __( 'View', 'pods' ) : '',
		],
		'depends-on'                  => [ 'dynamic_features_allow' => '1' ],
		'site_health_include_in_info' => true,
	];

	$fields['show_access_restricted_messages'] = [
		'name'                        => 'show_access_restricted_messages',
		'label'                       => $did_init ? __( 'Access-related Restricted Messages', 'pods' ) : '',
		'help'                        => [
			$did_init ? __( 'Access-related Restricted Messages will show to anyone who does not have access to add/edit/read a specific item from a content type.', 'pods' ) : '',
			'https://docs.pods.io/displaying-pods/access-rights-in-pods/',
		],
		'type'                        => 'pick',
		'default'                     => '0',
		'pick_format_type'            => 'single',
		'pick_format_single'          => 'radio',
		'data'                        => [
			'1' => $did_init ? __( 'Enable access-related restricted messages for forms/content displayed (instead of the form/content output)', 'pods' ) : '',
			'0' => $did_init ? __( 'Disable access-related restricted messages for forms/content displayed (the form/content output will be blank)', 'pods' ) : '',
		],
		'site_health_data'            => [
			'1' => $did_init ? __( 'Enable', 'pods' ) : '',
			'0' => $did_init ? __( 'Disable', 'pods' ) : '',
		],
		'site_health_include_in_info' => true,
		'depends-on'                  => [ 'dynamic_features_allow' => '1' ],
	];

	$fields['show_access_admin_notices'] = [
		'name'                        => 'show_access_admin_notices',
		'label'                       => $did_init ? __( 'Access-related Admin Notices', 'pods' ) : '',
		'help'                        => [
			$did_init ? __( 'Access-related Admin Notices will only show to admins and will appear above content/forms that may not be entirely public.', 'pods' ) : '',
			'https://docs.pods.io/displaying-pods/access-rights-in-pods/',
		],
		'type'                        => 'pick',
		'default'                     => '1',
		'pick_format_type'            => 'single',
		'pick_format_single'          => 'radio',
		'data'                        => [
			'1' => $did_init ? __( 'Enable access-related admin notices above forms/content displayed', 'pods' ) : '',
			'0' => $did_init ? __( 'Disable access-related admin notices above forms/content displayed', 'pods' ) : '',
		],
		'site_health_data'            => [
			'1' => $did_init ? __( 'Enable', 'pods' ) : '',
			'0' => $did_init ? __( 'Disable', 'pods' ) : '',
		],
		'site_health_include_in_info' => true,
		'depends-on'                  => [ 'dynamic_features_allow' => '1' ],
	];

	$fields['dynamic_features_allow_sql_clauses'] = [
		'name'                        => 'dynamic_features_allow_sql_clauses',
		'label'                       => $did_init ? __( 'Allow SQL clauses to be used in Dynamic Features', 'pods' ) : '',
		'description'                 => $did_init ? __( 'SQL clauses in general should only be enabled for sites with trusted users. Since WordPress allows anyone to enter any shortcode or block in the editor, any person with the Contributor role or higher could have access to use this.', 'pods' ) : '',
		'type'                        => 'pick',
		'default'                     => '0',
		'pick_format_type'            => 'single',
		'pick_format_single'          => 'radio',
		'data'                        => [
			'all'    => $did_init ? __( 'Unrestricted - Enable ALL SQL clause usage through dynamic features (only use this if you trust ALL users who have access to create content)', 'pods' ) : '',
			'simple' => $did_init ? __( 'Restricted - Enable Simple SQL clause usage (only SELECT, WHERE, and ORDER BY) through dynamic features (only use this if you trust ALL users who have access to create content)', 'pods' ) : '',
			'0'      => $did_init ? __( 'Disable SQL clause usage through dynamic features', 'pods' ) : '',
		],
		'site_health_data'            => [
			'all'    => $did_init ? __( 'Unrestricted', 'pods' ) : '',
			'simple' => $did_init ? __( 'Restricted', 'pods' ) : '',
			'0'      => $did_init ? __( 'Disable', 'pods' ) : '',
		],
		'depends-on'                  => [
			'dynamic_features_allow' => '1',
		],
		'depends-on-multi'            => [
			'dynamic_features_enabled' => 'display',
		],
		'site_health_include_in_info' => true,
	];

	$fields['display_callbacks'] = [
		'name'                        => 'display_callbacks',
		'label'                       => $did_init ? __( 'Display callbacks', 'pods' ) : '',
		'description'                 => $did_init ? __( 'Callbacks can be used when using Pods Templating syntax like {@my_field,my_callback} in your magic tags. You can allow additional callbacks through PHP by filtering the array using the filter "pods_helper_allowed_callbacks".', 'pods' ) : '',
		'type'                        => 'pick',
		'default'                     => 'restricted',
		'pick_format_type'            => 'single',
		'pick_format_single'          => 'radio',
		'data'                        => [
			'restricted' => $did_init ? __( 'Restricted - Only a built-in list of safe display and escaping functions are allowed.', 'pods' ) : '',
			'customized' => $did_init ? __( 'Customized - The restricted functions plus your own list of PHP function callbacks.', 'pods' ) : '',
			'0'          => $did_init ? __( 'Disable display callbacks', 'pods' ) : '',
		],
		'site_health_data'            => [
			'restricted' => $did_init ? __( 'Restricted', 'pods' ) : '',
			'customized' => $did_init ? __( 'Customized', 'pods' ) : '',
			'0'          => $did_init ? __( 'Disable', 'pods' ) : '',
		],
		'depends-on'                  => [
			'dynamic_features_allow' => '1',
		],
		'depends-on-multi'            => [
			'dynamic_features_enabled' => 'display',
		],
		'site_health_include_in_info' => true,
	];

	$fields['display_callbacks_allowed'] = [
		'name'                        => 'display_callbacks_allowed',
		'label'                       => $did_init ? __( 'Display callbacks allowed', 'pods' ) : '',
		'description'                 => $did_init ? __( 'Please provide a comma-separated list of additional PHP function names to allow in callbacks, on top of the built-in safe list. Each additional function name must start with "custom_pods_callback_" and any other names are ignored for security purposes. You may choose to add custom PHP filter for "pods_access_callbacks_custom_prefix" to change this prefix.', 'pods' ) : '',
		'type'                        => 'text',
		'default'                     => '',
		'depends-on'                  => [
			'dynamic_features_allow' => '1',
			'display_callbacks'      => 'customized',
		],
		'depends-on-multi'            => [
			'dynamic_features_enabled' => 'display',
		],
		'site_health_include_in_info' => true,
	];

	$fields['show_display_callback_notices'] = [
		'name'                        => 'show_display_callback_notices',
		'label'                       => $did_init ? __( 'Display callback notices', 'pods' ) : '',
		'description'                 => $did_init ? __( 'When enabled, Pods will record disallowed display callbacks as they are detected and show an admin notice on the Pods Settings page listing those callbacks.', 'pods' ) : '',
		'type'                        => 'pick',
		'default'                     => '1',
		'pick_format_type'            => 'single',
		'pick_format_single'          => 'radio',
		'data'                        => [
			'1' => $did_init ? __( 'Enable admin notices when disallowed display callbacks are detected', 'pods' ) : '',
			'0' => $did_init ? __( 'Disable admin notices when disallowed display callbacks are detected', 'pods' ) : '',
		],
		'site_health_data'            => [
			'1' => $did_init ? __( 'Enable', 'pods' ) : '',
			'0' => $did_init ? __( 'Disable', 'pods' ) : '',
		],
		'depends-on'                  => [
			'dynamic_features_allow' => '1',
		],
		'depends-on-multi'            => [
			'dynamic_features_enabled' => 'display',
		],
		'site_health_include_in_info' => true,
	];

	return $fields;
}

/**
 * Get the bleep placeholder text.
 *
 * @since 3.1.0
 *
 * @return string The bleep placeholder text.
 */
function pods_access_bleep_placeholder(): string {
	return '****************';
}

/**
 * Process the value and bleep it if it needs to be.
 *
 * @since 3.1.0
 *
 * @param string|mixed $value The value to be bleeped.
 *
 * @return string|mixed The bleeped text if not empty, otherwise the value as it was.
 */
function pods_access_bleep_text( $value ) {
	$bleep_text = pods_access_bleep_placeholder();

	if ( 0 < strlen( (string) $value ) ) {
		$value = $bleep_text;
	}

	return $value;
}

/**
 * Process the data and bleep anything that needs to be.
 *
 * @since 3.1.0
 *
 * @param array|object $data                        The data to be bleeped.
 * @param array        $additional_bleep_properties The additional properties to be bleeped from objects and arrays.
 * @param bool         $remove                      Whether to remove the bleeped properties.
 *
 * @return array|object The bleeped data.
 */
function pods_access_bleep_data( $data, array $additional_bleep_properties = [], $remove = false ) {
	$bleep_properties = [
		'user_pass',
		'user_activation_key',
		'post_password',
	];

	/**
	 * Allow filtering the additional properties to be bleeped from objects and arrays.
	 *
	 * @since 3.1.0
	 *
	 * @param array        $additional_bleep_properties The additional properties to be bleeped from objects and arrays.
	 * @param array|object $data                        The data to be bleeped.
	 */
	$additional_bleep_properties = apply_filters( 'pods_access_bleep_properties', $additional_bleep_properties, $data );

	$bleep_properties = array_merge( $bleep_properties, $additional_bleep_properties );

	// Determine the displayed user ID from the data when present so a user can still see their own account details.
	$user_id_for_check = null;

	if ( $data instanceof WP_User ) {
		$user_id_for_check = (int) $data->ID;
	} elseif ( is_array( $data ) && isset( $data['ID'] ) && isset( $data['user_login'] ) ) {
		$user_id_for_check = (int) $data['ID'];
	}

	if ( ! pods_access_can_display_user_data( $user_id_for_check ) ) {
		$bleep_properties = array_merge( $bleep_properties, pods_access_user_sensitive_fields() );
	}

	$bleep_text = pods_access_bleep_placeholder();

	if ( is_object( $data ) ) {
		foreach ( $bleep_properties as $bleep_property ) {
			if ( isset( $data->{$bleep_property} ) ) {
				if ( $remove ) {
					unset( $data->{$bleep_property} );
				} else {
					$data->{$bleep_property} = 0 < strlen( (string) $data->{$bleep_property} ) ? $bleep_text : '';
				}
			}
		}
	} elseif ( is_array( $data ) ) {
		foreach ( $bleep_properties as $bleep_property ) {
			if ( isset( $data[ $bleep_property ] ) ) {
				if ( $remove ) {
					unset( $data[ $bleep_property ] );
				} else {
					$data[ $bleep_property ] = 0 < strlen( (string) $data[ $bleep_property ] ) ? $bleep_text : '';
				}
			}
		}
	}

	return $data;
}

/**
 * Get the list of sensitive user field names.
 *
 * @since 3.3.9.3
 *
 * @return string[] The list of sensitive user field names.
 */
function pods_access_user_sensitive_fields(): array {
	/**
	 * Allow filtering the list of sensitive user field names.
	 *
	 * @since 3.3.9.3
	 *
	 * @param string[] $fields The list of sensitive user field names.
	 */
	return (array) apply_filters(
		'pods_access_user_sensitive_fields',
		[
			'user_email',
			'user_login',
			'user_nicename',
			'user_url',
		]
	);
}

/**
 * Determine whether the current user may display sensitive user data.
 *
 * @since 3.3.9.3
 *
 * @param null|int $reference_user_id The user ID being displayed. Defaults to the current user ID.
 *
 * @return bool Whether the current user may display sensitive user data (email, login, etc.)
 */
function pods_access_can_display_user_data( ?int $reference_user_id = null ): bool {
	$is_user_logged_in = is_user_logged_in();

	$can_display = false;

	if ( $is_user_logged_in ) {
		$can_display = current_user_can( 'list_users' ) || current_user_can( 'edit_users' );

		// Check whether info can be displayed for the current user's own account.
		if ( ! $can_display && $reference_user_id && get_current_user_id() === $reference_user_id ) {
			$can_display = true;
		}
	}

	/**
	 * Allow filtering whether the current user may display sensitive user data.
	 *
	 * @since 3.3.9.3
	 *
	 * @param bool     $can_display       Whether the current user may display sensitive user data.
	 * @param int|null $reference_user_id The user ID being displayed. Defaults to the current user ID.
	 */
	return (bool) apply_filters( 'pods_access_allow_user_data', $can_display, $reference_user_id );
}

/**
 * Process the data and bleep anything that needs to be.
 *
 * @since 3.1.0
 *
 * @param array $items                       The items to be bleeped.
 * @param array $additional_bleep_properties The additional properties to be bleeped from objects and arrays.
 *
 * @return array|object The bleeped data.
 */
function pods_access_bleep_items( array $items, array $additional_bleep_properties = [] ) {
	// Call the pods_access_bleep_data() function for all items in the $items array.
	return array_map(
		static function ( $item ) use ( $additional_bleep_properties ) {
			return pods_access_bleep_data( $item, $additional_bleep_properties );
		},
		$items
	);
}

/**
 * Determine whether the SQL fragment is allowed to be used.
 *
 * @since 3.1.0
 *
 * @param string         $sql         The SQL fragment to check.
 * @param string         $context     The SQL fragment context.
 * @param array          $args        {
 *                                    The arguments to use.
 *
 * @type string|null     $object_type The object type.
 * @type string|null     $object_name The object name.
 * @type int|string|null $item_id     The item ID.
 * @type Pods|null       $pods        The Pods object.
 * @type Pod|null        $pod         The Pod object.
 * @type bool            $build_pods  Whether to try to build a Pods object from the object type/name/ID (false by default).
 * @type bool            $build_pod   Whether to try to build a Pod object from the object type/name (false by default).
 *                                    }
 * @param object|null $params         The parameters passed to Pods::find() or PodsData::select().
 *
 * @return bool Whether the SQL fragment is allowed to be used.
 */
function pods_access_sql_fragment_is_allowed( string $sql, string $context, array $args = [], ?object $params = null ): bool {
	$context = strtoupper( $context );

	$info = pods_info_from_args( $args );

	/**
	 * Allows filtering whether the SQL fragment is allowed to be used.
	 *
	 * @since 3.1.0
	 *
	 * @param bool        $allowed Whether the SQL fragment is allowed to be used.
	 * @param string      $sql     The SQL fragment to check.
	 * @param string      $context The SQL fragment context.
	 * @param array       $info    Pod information.
	 * @param object|null $params  The parameters passed to Pods::find() or PodsData::select().
	 */
	$allowed = (bool) apply_filters( 'pods_access_sql_fragment_is_allowed', true, $sql, $context, $info, $params );

	if ( ! $allowed ) {
		pods_debug_log( 'SQL fragment disallowed by filter: ' . wp_json_encode( compact( 'sql', 'context', 'args' ) ), 'pods_access_sql_fragment_is_allowed' );
	}

	return $allowed;
}

add_filter( 'pods_access_sql_fragment_is_allowed', 'pods_access_sql_fragment_disallow_mismatch_parenthesis', 10, 2 );
add_filter( 'pods_access_sql_fragment_is_allowed', 'pods_access_sql_fragment_disallow_comments', 10, 2 );
add_filter( 'pods_access_sql_fragment_is_allowed', 'pods_access_sql_fragment_disallow_unsafe_functions', 10, 2 );
add_filter( 'pods_access_sql_fragment_is_allowed', 'pods_access_sql_fragment_disallow_unsafe_keywords', 10, 2 );
add_filter( 'pods_access_sql_fragment_is_allowed', 'pods_access_sql_fragment_disallow_unsafe_hexadecimal', 10, 2 );
add_filter( 'pods_access_sql_fragment_is_allowed', 'pods_access_sql_fragment_disallow_unsafe_tables', 10, 2 );
add_filter( 'pods_access_sql_fragment_is_allowed', 'pods_access_sql_fragment_disallow_sensitive_columns', 10, 2 );
add_filter( 'pods_access_sql_fragment_is_allowed', 'pods_access_sql_fragment_disallow_double_hyphens', 10, 2 );
add_filter( 'pods_access_sql_fragment_is_allowed', 'pods_access_sql_fragment_disallow_subqueries', 10, 5 );
add_filter( 'pods_access_sql_fragment_is_allowed', 'pods_access_sql_fragment_disallow_post_status', 10, 5 );
add_filter( 'pods_access_sql_fragment_is_allowed', 'pods_access_sql_fragment_disallow_non_select', 10, 5 );

/**
 * Disallow parenthesis in SQL fragments that are not balanced at every position.
 *
 * @since 3.1.0
 *
 * @param bool   $allowed Whether the SQL fragment is allowed to be used.
 * @param string $sql     The SQL fragment to check.
 *
 * @return bool Whether the SQL fragment is allowed to be used.
 */
function pods_access_sql_fragment_disallow_mismatch_parenthesis( bool $allowed, string $sql ): bool {
	if ( ! $allowed ) {
		return $allowed;
	}

	// Remove quoted string literals ('' and "" quoting, with backslash/doubled-quote escaping).
	$stripped = preg_replace(
		[
			"/'(?:[^'\\\\]|\\\\.|'')*'/s",
			'/"(?:[^"\\\\]|\\\\.|"")*"/s',
		],
		'',
		$sql
	);

	if ( null === $stripped ) {
		// preg_replace failed (e.g. malformed input); fail closed.
		return false;
	}

	$depth  = 0;
	$length = strlen( $stripped );

	for ( $i = 0; $i < $length; $i ++ ) {
		$char = $stripped[ $i ];

		if ( '(' === $char ) {
			$depth ++;
		} elseif ( ')' === $char ) {
			$depth --;

			// More closes than opens at this point: the fragment escapes its wrapping.
			if ( $depth < 0 ) {
				return false;
			}
		}
	}

	return 0 === $depth;
}

/**
 * Disallow unsafe functions from being used in SQL fragments.
 *
 * @since 3.1.0
 *
 * @param bool   $allowed Whether the SQL fragment is allowed to be used.
 * @param string $sql     The SQL fragment to check.
 *
 * @return bool Whether the SQL fragment is allowed to be used.
 */
function pods_access_sql_fragment_disallow_unsafe_functions( bool $allowed, string $sql ): bool {
	if ( ! $allowed ) {
		return $allowed;
	}

	$unsafe_functions = [
		// Server / database / session information functions.
		'USER',
		'CURRENT_USER',
		'SESSION_USER',
		'SYSTEM_USER',
		'DATABASE',
		'SCHEMA',
		'VERSION',
		'CONNECTION_ID',
		'CURRENT_ROLE',
		'ROW_COUNT',
		'LAST_INSERT_ID',
		'CHARSET',
		'COLLATION',
		'COERCIBILITY',
		'STATEMENT_DIGEST',
		'STATEMENT_DIGEST_TEXT',

		// Filesystem access.
		'LOAD_FILE',

		// Timing / locking functions.
		'SLEEP',
		'BENCHMARK',
		'GET_LOCK',
		'RELEASE_LOCK',
		'RELEASE_ALL_LOCKS',
		'IS_FREE_LOCK',
		'IS_USED_LOCK',
		'WAIT_FOR_EXECUTED_GTID_SET',
		'WAIT_UNTIL_SQL_THREAD_AFTER_GTIDS',
		'MASTER_POS_WAIT',
		'SOURCE_POS_WAIT',
		'GTID_SUBSET',
		'GTID_SUBTRACT',

		// Encoding / encryption / compression functions.
		'FROM_BASE64',
		'TO_BASE64',
		'UNHEX',
		'AES_ENCRYPT',
		'AES_DECRYPT',
		'DES_ENCRYPT',
		'DES_DECRYPT',
		'ENCODE',
		'DECODE',
		'COMPRESS',
		'UNCOMPRESS',
		'UNCOMPRESSED_LENGTH',

		// Encoding / data extraction helpers that can reveal raw bytes or strings.
		'ASCII',

		// Error-based extraction (leak data through forced XPath / other errors).
		'EXTRACTVALUE',
		'UPDATEXML',

		// Deprecated analysis clause.
		'ANALYSE',

		// Common lib_mysqludf_sys UDFs.
		'SYS_EXEC',
		'SYS_EVAL',

		// Lesser used string functions that aren't allowed.
		'SUBSTRING',
		'SUBSTR',
		'MID',
		'LEFT',
		'RIGHT',

		// Blind extraction / memory-exhaustion helpers.
		'CHAR',
		'REPEAT',
		'LPAD',
		'RPAD',
		'REVERSE',
		'ORD',
	];

	/**
	 * Allow filtering the list of additional unsafe functions to disallow.
	 *
	 * @since 3.1.0
	 *
	 * @param array  $unsafe_functions The list of unsafe functions to disallow.
	 * @param string $sql              The SQL fragment to check.
	 */
	$additional_unsafe_functions = (array) apply_filters( 'pods_access_sql_fragment_disallow_unsafe_functions', $unsafe_functions, $sql );

	$unsafe_functions = array_unique( array_filter( array_merge( $unsafe_functions, $additional_unsafe_functions ) ) );

	/*
	 * Normalize the fragment before matching so that identifier quoting cannot
	 * be used to evade the check, e.g. MySQL/MariaDB allow a quoted function
	 * name to still be called as a function (e.g. "`SLEEP`(5)" or
	 * "\"SLEEP\"(5)" when ANSI_QUOTES is active), and the quote marks can
	 * also appear immediately before the function name with no whitespace.
	 */
	$normalized_sql = str_replace( [ '`', '"' ], '', $sql );

	foreach ( $unsafe_functions as $unsafe_function ) {
		if ( 1 === (int) preg_match( '/(?:^|[^\w])' . preg_quote( $unsafe_function, '/' ) . '\s*\(/i', $normalized_sql ) ) {
			return false;
		}
	}

	return $allowed;
}

/**
 * Disallow unsafe tables from being used in SQL fragments.
 *
 * @since 3.1.0
 *
 * @param bool   $allowed Whether the SQL fragment is allowed to be used.
 * @param string $sql     The SQL fragment to check.
 *
 * @return bool Whether the SQL fragment is allowed to be used.
 */
function pods_access_sql_fragment_disallow_unsafe_tables( bool $allowed, string $sql ): bool {
	if ( ! $allowed ) {
		return $allowed;
	}

	global $wpdb;

	$unsafe_tables = [
		'mysql.',
		'information_schema.',
		'performance_schema.',
		'sys.',
		// Sensitive WordPress tables (prefix-aware).
		$wpdb->users,
		$wpdb->usermeta,
		$wpdb->options,
	];

	/**
	 * Allow filtering the list of unsafe tables to disallow.
	 *
	 * @since 3.1.0
	 *
	 * @param array  $unsafe_tables The list of unsafe tables to disallow.
	 * @param string $sql           The SQL fragment to check.
	 */
	$unsafe_tables = (array) apply_filters( 'pods_access_sql_fragment_disallow_unsafe_tables', $unsafe_tables, $sql );

	$unsafe_tables = array_filter( $unsafe_tables );

	/*
	 * Normalize the fragment before matching so that identifier quoting and
	 * spacing around the "." separator cannot be used to evade the check, e.g.
	 * "`information_schema`.`tables`" or "information_schema . tables" both
	 * normalize to "information_schema.tables".
	 */
	$normalized_sql = str_replace( [ '`', '"' ], '', $sql );
	$normalized_sql = preg_replace( '/\s*\.\s*/', '.', $normalized_sql );

	foreach ( $unsafe_tables as $unsafe_table ) {
		if ( 1 === (int) preg_match( '/' . preg_quote( $unsafe_table, '/' ) . '/i', $normalized_sql ) ) {
			return false;
		}
	}

	return $allowed;
}

/**
 * Get the list of sensitive SQL column names to disallow in fragments.
 *
 * @since 3.3.9.6
 *
 * @return string[] The list of sensitive column names.
 */
function pods_access_sql_sensitive_column_names(): array {
	/**
	 * Allow filtering the list of sensitive SQL column names to disallow.
	 *
	 * @since 3.3.9.6
	 *
	 * @param string[] $columns The list of sensitive column names.
	 */
	return array_values(
		array_unique(
			array_filter(
				(array) apply_filters(
					'pods_access_sql_sensitive_column_names',
					array_merge(
						[
							'user_pass',
							'user_activation_key',
							'post_password',
							'session_tokens',
						],
						pods_access_user_sensitive_fields()
					)
				)
			)
		)
	);
}

/**
 * Determine whether a SQL fragment references a sensitive column name.
 *
 * @since 3.3.9.6
 *
 * @param string $sql The SQL fragment to check.
 *
 * @return bool Whether the fragment references a sensitive column.
 */
function pods_access_sql_fragment_has_sensitive_column( string $sql ): bool {
	/*
	 * Ignore magic-tag interiors so values like {@user.user_email} are not treated as
	 * selecting/joining the user_email column before tags are evaluated for SQL.
	 */
	$sql = preg_replace( '/\{@[^}]*\}/', '', $sql );

	$normalized_sql = str_replace( [ '`', '"' ], '', $sql );

	foreach ( pods_access_sql_sensitive_column_names() as $column ) {
		if ( 1 === (int) preg_match( '/(?:^|[^a-zA-Z0-9_])' . preg_quote( (string) $column, '/' ) . '(?:[^a-zA-Z0-9_]|$)/i', $normalized_sql ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Disallow sensitive columns from being used in SQL fragments.
 *
 * @since 3.3.9.6
 *
 * @param bool   $allowed Whether the SQL fragment is allowed to be used.
 * @param string $sql     The SQL fragment to check.
 *
 * @return bool Whether the SQL fragment is allowed to be used.
 */
function pods_access_sql_fragment_disallow_sensitive_columns( bool $allowed, string $sql ): bool {
	if ( ! $allowed ) {
		return $allowed;
	}

	if ( pods_access_sql_fragment_has_sensitive_column( $sql ) ) {
		return false;
	}

	return $allowed;
}

/**
 * Disallow double hyphens from being used in SQL fragments.
 *
 * @since 3.1.0
 *
 * @param bool   $allowed Whether the SQL fragment is allowed to be used.
 * @param string $sql     The SQL fragment to check.
 *
 * @return bool Whether the SQL fragment is allowed to be used.
 */
function pods_access_sql_fragment_disallow_double_hyphens( bool $allowed, string $sql ): bool {
	return (
		$allowed
		&& false === strpos( $sql, '--' )
	);
}

/**
 * Disallow SQL comment markers from being used in SQL fragments.
 *
 * @since 3.1.0
 *
 * @param bool   $allowed Whether the SQL fragment is allowed to be used.
 * @param string $sql     The SQL fragment to check.
 *
 * @return bool Whether the SQL fragment is allowed to be used.
 */
function pods_access_sql_fragment_disallow_comments( bool $allowed, string $sql ): bool {
	if ( ! $allowed ) {
		return $allowed;
	}

	if (
		false !== strpos( $sql, '--' )
		|| false !== strpos( $sql, '/*' )
		|| false !== strpos( $sql, '*/' )
	) {
		return false;
	}

	// Strip quoted string literals so a "#" inside a value is not treated as a comment.
	$stripped = preg_replace(
		[
			"/'(?:[^'\\\\]|\\\\.|'')*'/s",
			'/"(?:[^"\\\\]|\\\\.|"")*"/s',
		],
		'',
		$sql
	);

	if ( null === $stripped ) {
		// preg_replace failed (e.g. malformed input); fail closed.
		return false;
	}

	return false === strpos( $stripped, '#' );
}

/**
 * Disallow unsafe keywords from being used in SQL fragments.
 *
 * @since 3.1.0
 *
 * @param bool   $allowed Whether the SQL fragment is allowed to be used.
 * @param string $sql     The SQL fragment to check.
 *
 * @return bool Whether the SQL fragment is allowed to be used.
 */
function pods_access_sql_fragment_disallow_unsafe_keywords( bool $allowed, string $sql ): bool {
	if ( ! $allowed ) {
		return $allowed;
	}

	$unsafe_patterns = [
		// System / session variables.
		'/@@/',
		// Combining result sets.
		'/\bUNION\b/i',
		// File output keywords.
		'/\bINTO\s+(?:OUTFILE|DUMPFILE)\b/i',
		// File read keywords.
		'/\bLOAD\s+DATA\b/i',
		// Statement separator.
		'/;/',
	];

	/**
	 * Allow filtering the list of unsafe keyword patterns to disallow.
	 *
	 * Each entry is a full PCRE pattern (including delimiters and flags) that is
	 * tested against the SQL fragment; a match disallows the fragment.
	 *
	 * @since 3.1.0
	 *
	 * @param array  $unsafe_patterns The list of unsafe keyword patterns to disallow.
	 * @param string $sql             The SQL fragment to check.
	 */
	$unsafe_patterns = (array) apply_filters( 'pods_access_sql_fragment_disallow_unsafe_keywords', $unsafe_patterns, $sql );

	$unsafe_patterns = array_filter( $unsafe_patterns );

	/*
	 * Normalize the fragment before matching so that identifier quoting cannot
	 * be used as a stand-in for whitespace between keywords, e.g. "LOAD`DATA`INFILE",
	 * "LOAD\"DATA\"INFILE" (ANSI_QUOTES), or "INTO`OUTFILE`" all normalize to plain
	 * keyword sequences that the patterns above can match against.
	 */
	$normalized_sql = str_replace( [ '`', '"' ], ' ', $sql );

	foreach ( $unsafe_patterns as $unsafe_pattern ) {
		if ( 1 === (int) preg_match( $unsafe_pattern, $normalized_sql ) ) {
			return false;
		}
	}

	return $allowed;
}

/**
 * Disallow unsafe hexadecimal from being used in SQL fragments.
 *
 * @since 3.1.0
 *
 * @param bool   $allowed Whether the SQL fragment is allowed to be used.
 * @param string $sql     The SQL fragment to check.
 *
 * @return bool Whether the SQL fragment is allowed to be used.
 */
function pods_access_sql_fragment_disallow_unsafe_hexadecimal( bool $allowed, string $sql ): bool {
	if ( ! $allowed ) {
		return $allowed;
	}

	if ( 1 === (int) preg_match( '/0[xX][0-9a-fA-F]+/', $sql ) ) {
		return false;
	}

	return $allowed;
}

/**
 * Disallow subqueries from being used in SQL fragments.
 *
 * @since 3.1.0
 *
 * @param bool        $allowed Whether the SQL fragment is allowed to be used.
 * @param string      $sql     The SQL fragment to check.
 * @param string      $context The SQL fragment context.
 * @param array       $info    Pod information.
 * @param object|null $params  The parameters passed to Pods::find() or PodsData::select().
 *
 * @return bool Whether the SQL fragment is allowed to be used.
 */
function pods_access_sql_fragment_disallow_subqueries( bool $allowed, string $sql, string $context, array $info, ?object $params = null ): bool {
	if ( ! $allowed ) {
		return $allowed;
	}

	// Allow basic SQL context, other restrictions happen for that.
	if ( 'FULL SQL' === $context ) {
		return true;
	}

	return (
		$allowed
		&& 0 === (int) preg_match( '/(?:^|[^\w])SELECT\W/i', $sql )
	);
}

/**
 * Disallow post_status from being used in the WHERE/HAVING/FIELD SQL fragment unless they have admin access,
 * can edit posts for the post type, or the fragment only compares post_status to publish.
 *
 * @since 3.1.0
 *
 * @param bool        $allowed Whether the SQL fragment is allowed to be used.
 * @param string      $sql     The SQL fragment to check.
 * @param string      $context The SQL fragment context.
 * @param array       $info    Pod information.
 * @param object|null $params  The parameters passed to Pods::find() or PodsData::select().
 *
 * @return bool Whether the SQL fragment is allowed to be used.
 */
function pods_access_sql_fragment_disallow_post_status( bool $allowed, string $sql, string $context, array $info, ?object $params = null ): bool {
	if ( ! $allowed ) {
		return $allowed;
	}

	// Allow SQL fragments that are not in the WHERE/HAVING/FIELD context to be used.
	if ( 'WHERE' !== $context && 'HAVING' !== $context && 'FIELD' !== $context && 'FULL SQL' !== $context ) {
		return true;
	}

	// Allow SQL fragments that do not reference post_status to be used.
	if ( false === stripos( $sql, 'post_status' ) ) {
		return true;
	}

	// Allow SQL fragments that are not being used in dynamic features to be used.
	if ( empty( $params ) || empty( $params->from ) || ! in_array( $params->from, [ 'dynamic-embed', 'pick/get_object_data' ], true ) ) {
		return true;
	}

	// Allow SQL fragments that are being used in dynamic features by users with admin access to be used.
	if ( pods_is_admin() ) {
		return true;
	}

	// Allow SQL fragments that are being used in dynamic features by users who can edit posts for the post type to be used.
	if (
		! empty( $info['object_type'] )
		&& 'post_type' === $info['object_type']
		&& ! empty( $info['object_name'] )
	) {
		$post_type_object = get_post_type_object( $info['object_name'] );

		if ( $post_type_object instanceof WP_Post_Type ) {
			if (
				! empty( $post_type_object->cap->edit_posts )
				&& current_user_can( $post_type_object->cap->edit_posts )
			) {
				return true;
			}

			if (
				! empty( $post_type_object->cap->read_private_posts )
				&& current_user_can( $post_type_object->cap->read_private_posts )
			) {
				return true;
			}
		}
	}

	// Check for variations and exclude them, if post_status still matches then return false.
	$safe_sql = preg_replace(
		'/(?:[`"]?post_status[`"]?)\s*=\s*(?:\'publish\'|"publish")/i',
		'',
		$sql
	);

	// Allow publish-only IN() lists used by restricted relationship lookups.
	if ( null !== $safe_sql ) {
		$safe_sql = preg_replace(
			'/(?:[`"]?post_status[`"]?)\s+IN\s*\(\s*(?:\'publish\'|"publish")\s*\)/i',
			'',
			$safe_sql
		);
	}

	// Allow SQL fragments that no longer reference post_status after removing publish-only comparisons.
	if (
		null === $safe_sql
		|| false === stripos( $safe_sql, 'post_status' )
	) {
		return true;
	}

	// Allow remaining fragments that only reference statuses the current user can access.
	if (
		! empty( $info['object_type'] )
		&& 'post_type' === $info['object_type']
		&& ! empty( $info['object_name'] )
	) {
		$statuses = [];

		if ( preg_match_all( '/(?:[`"]?post_status[`"]?)\s*=\s*[\'"]([a-z0-9_-]+)[\'"]/i', $sql, $eq_matches ) ) {
			$statuses = array_merge( $statuses, $eq_matches[1] );
		}

		if ( preg_match_all( '/(?:[`"]?post_status[`"]?)\s+IN\s*\(([^)]*)\)/i', $sql, $in_matches ) ) {
			foreach ( $in_matches[1] as $in_list ) {
				if ( preg_match_all( '/[\'"]([a-z0-9_-]+)[\'"]/i', $in_list, $in_status_matches ) ) {
					$statuses = array_merge( $statuses, $in_status_matches[1] );
				}
			}
		}

		$statuses = array_values( array_unique( array_map( 'strval', $statuses ) ) );

		if ( ! empty( $statuses ) ) {
			foreach ( $statuses as $status ) {
				$allowed_for_status = pods_access_restrict_pick_post_statuses(
					(string) $info['object_name'],
					[ $status ]
				);

				if ( ! in_array( $status, $allowed_for_status, true ) ) {
					return false;
				}
			}

			return true;
		}
	}

	return false;
}

/**
 * Disallow SQL fragments that are not SELECT statements from being used in FULL SQL context.
 *
 * @since 3.3.9.6
 *
 * @param bool        $allowed Whether the SQL fragment is allowed to be used.
 * @param string      $sql     The SQL fragment to check.
 * @param string      $context The SQL fragment context.
 * @param array       $info    Pod information.
 * @param object|null $params  The parameters passed to Pods::find() or PodsData::select().
 *
 * @return bool Whether the SQL fragment is allowed to be used.
 */
function pods_access_sql_fragment_disallow_non_select( bool $allowed, string $sql, string $context, array $info, ?object $params = null ): bool {
	if ( ! $allowed ) {
		return $allowed;
	}

	// Allow SQL fragments that are not in the FULL SQL context to be used, we can only check FULL SQL for operation info.
	if ( 'FULL SQL' !== $context ) {
		return true;
	}

	// Normalize the SQL fragment by removing control characters, BOM, and zero-width spaces.
	$normalized = preg_replace( '/[\x00-\x1F\x7F\x{FEFF}\x{200B}-\x{200D}]+/u', ' ', $sql );

	// If preg_replace failed, we must consider this disallowed.
	if ( null === $normalized ) {
		return false;
	}

	// Allow only full queries whose first keyword is SELECT.
	return 1 === (int) preg_match( '/^\s*SELECT\b/i', $normalized );
}

/**
 * Safely unserialize data if it's PHP serialized.
 *
 * @since 3.1.0
 *
 * @param string|mixed $data The data to unserialize.
 *
 * @return array|string|mixed The unserialized data if it was PHP serialized, otherwise the data as it was.
 */
function pods_maybe_safely_unserialize( $data ) {
	// The $options parameter of unserialize() requires PHP 7.0+.
	if ( version_compare( PHP_VERSION, '7.0', '<' ) ) {
		// On PHP < 7, refuse payloads that contain a serialized object; other data falls back to the normal WP function, to help prevent security issues.
		if ( is_string( $data ) && preg_match( '/(?:^|;|{)[OC]:\d+:"/', $data ) ) {
			return $data;
		}

		// Fall back to normal WP function.
		return maybe_unserialize( $data );
	}

	// Check if the data is serialized.
	if ( is_serialized( $data ) ) {
		$data = trim( $data );

		// Unserialize the data but exclude classes.
		return @unserialize( $data, [ 'allowed_classes' => false ] );
	}

	return $data;
}

/**
 * Get the field name map used for Pods form nonce hidden inputs.
 *
 * @since 3.3.9.2
 *
 * @param string $context   The form context. Accepts 'form' or 'meta'.
 * @param string $group_key Optional group key used to suffix the field names so multiple
 *                          groups on the same page do not collide (defaults to empty).
 *
 * @return array {
 *     The hidden field names.
 *
 * @type string  $nonce   The nonce field name.
 * @type string  $pod     The pod field name.
 * @type string  $id      The item ID field name.
 * @type string  $uri     The URI hash field name.
 * @type string  $form    The field list field name.
 *                        }
 */
function pods_access_form_field_names( $context, $group_key = '' ) {
	$prefix = '_pods_';

	if ( 'meta' === $context ) {
		$prefix = 'pods_meta_';
	}

	$suffix = '';

	if ( is_scalar( $group_key ) && '' !== (string) $group_key ) {
		$group_key = sanitize_key( (string) $group_key );

		if ( '' !== $group_key ) {
			$suffix = '_' . $group_key;
		}
	}

	return [
		'nonce' => $prefix . 'nonce' . $suffix,
		'pod'   => $prefix . 'pod' . $suffix,
		'id'    => $prefix . 'id' . $suffix,
		'uri'   => $prefix . 'uri' . $suffix,
		'form'  => $prefix . 'form' . $suffix,
	];
}

/**
 * Get the UID used for Pods form nonces.
 *
 * @since 3.3.9.2
 *
 * @return string The UID.
 */
function pods_access_form_uid() {
	if ( is_user_logged_in() ) {
		return 'user_' . get_current_user_id();
	}

	return pods_session_id();
}

/**
 * Get the URI hash used for Pods form nonces.
 *
 * @since 3.3.9.2
 *
 * @param string|null $path The request path. Defaults to the current path.
 *
 * @return string The URI hash.
 */
function pods_access_form_uri_hash( $path = null ) {
	if ( null === $path || '' === $path ) {
		$path = pods_current_path();
	}

	return wp_create_nonce( 'pods_uri_' . (string) $path );
}

/**
 * Normalize a list of form fields to a comma-separated string.
 *
 * @since 3.3.9.2
 *
 * @param array|string $submitted_fields The fields array or comma-separated string.
 *
 * @return string The normalized field list.
 */
function pods_access_form_normalize_fields( $submitted_fields ) {
	if ( is_string( $submitted_fields ) ) {
		return $submitted_fields;
	}

	if ( ! is_array( $submitted_fields ) ) {
		return '';
	}

	if ( isset( $submitted_fields[0] ) && is_string( $submitted_fields[0] ) ) {
		$names = [];

		foreach ( $submitted_fields as $submitted_field ) {
			if ( ! is_scalar( $submitted_field ) ) {
				return implode( ',', array_keys( $submitted_fields ) );
			}

			$names[] = (string) $submitted_field;
		}

		return implode( ',', $names );
	}

	return implode( ',', array_keys( $submitted_fields ) );
}

/**
 * Get the field hash used for Pods form nonces.
 *
 * @since 3.3.9.2
 *
 * @param array|string $submitted_fields The fields array or comma-separated string.
 *
 * @return string The field hash.
 */
function pods_access_form_field_hash( $submitted_fields ) {
	$form = pods_access_form_normalize_fields( $submitted_fields );

	return wp_create_nonce( 'pods_fields_' . $form );
}

/**
 * Build the nonce action string for a Pods form.
 *
 * @since 3.3.9.2
 *
 * @param string       $pod              The Pod name.
 * @param int|string   $id               The item ID.
 * @param array|string $submitted_fields The fields array or comma-separated string.
 * @param string|null  $uri_hash         The URI hash. Defaults to the current path hash.
 * @param string|null  $uid              The UID. Defaults to the current user or session ID.
 *
 * @return string The nonce action string.
 */
function pods_access_form_nonce_action( $pod, $id, $submitted_fields, $uri_hash = null, $uid = null ) {
	if ( null === $uri_hash ) {
		$uri_hash = pods_access_form_uri_hash();
	}

	if ( null === $uid ) {
		$uid = pods_access_form_uid();
	}

	$field_hash = pods_access_form_field_hash( $submitted_fields );

	// Hash structured components so segments cannot be repartitioned.
	$action_payload = json_encode( [
		(string) $pod,
		(string) $uid,
		(int) $id,
		(string) $uri_hash,
		(string) $field_hash,
	] );

	return 'pods_form_' . wp_hash( $action_payload, 'nonce' );
}

/**
 * Create a Pods form nonce.
 *
 * @since 3.3.9.2
 *
 * @param string       $pod              The Pod name.
 * @param int|string   $id               The item ID.
 * @param array|string $submitted_fields The fields array or comma-separated string.
 * @param string|null  $uri_hash         The URI hash. Defaults to the current path hash.
 *
 * @return string The nonce.
 */
function pods_access_create_form_nonce( $pod, $id, $submitted_fields, $uri_hash = null ) {
	return wp_create_nonce( pods_access_form_nonce_action( $pod, $id, $submitted_fields, $uri_hash ) );
}

/**
 * Verify a Pods form nonce.
 *
 * @since 3.3.9.2
 *
 * @param string       $nonce            The nonce value.
 * @param string       $pod              The Pod name.
 * @param int|string   $id               The item ID.
 * @param array|string $submitted_fields The fields array or comma-separated string.
 * @param string|null  $uri_hash         The URI hash. Defaults to the current path hash.
 *
 * @return bool Whether the nonce is valid.
 */
function pods_access_verify_form_nonce( $nonce, $pod, $id, $submitted_fields, $uri_hash = null ) {
	if ( ! is_scalar( $nonce ) || '' === $nonce ) {
		return false;
	}

	$uid = pods_access_form_uid();

	if ( empty( $uid ) ) {
		return false;
	}

	$action = pods_access_form_nonce_action( $pod, $id, $submitted_fields, $uri_hash, $uid );

	return false !== wp_verify_nonce( (string) $nonce, $action );
}

/**
 * Get hidden fields for a Pods form nonce as an HTML string.
 *
 * @since 3.3.9.2
 *
 * @param string       $pod               The Pod name.
 * @param int|string   $id                The item ID.
 * @param array|string $submitted_fields  The fields array or comma-separated string.
 * @param array|null   $nonce_field_names The hidden nonce field names. Defaults to standard nonce form fields.
 * @param string|null  $uri_hash          The URI hash. Defaults to the current path hash.
 *
 * @return string The hidden field HTML.
 */
function pods_access_get_form_nonce_fields( $pod, $id, $submitted_fields, $nonce_field_names = null, $uri_hash = null ) {
	$nonce_fields = pods_access_get_nonce_fields( $pod, $id, $submitted_fields, $nonce_field_names, $uri_hash );

	$html = '';

	foreach ( $nonce_fields as $name => $value ) {
		$html .= PodsForm::field( $name, $value, 'hidden' );
	}

	return $html;
}

/**
 * Get nonce fields and their values.
 *
 * @since 3.3.9.3
 *
 * @param string       $pod               The Pod name.
 * @param int|string   $id                The item ID.
 * @param array|string $submitted_fields  The fields array or comma-separated string.
 * @param array|null   $nonce_field_names The hidden nonce field names. Defaults to standard nonce form fields.
 * @param string|null  $uri_hash          The URI hash. Defaults to the current path hash.
 *
 * @return array The nonce fields and their values.
 */
function pods_access_get_nonce_fields( $pod, $id, $submitted_fields, $nonce_field_names = null, $uri_hash = null ) {
	if ( null === $nonce_field_names ) {
		$nonce_field_names = pods_access_form_field_names( 'form' );
	}

	if ( null === $uri_hash ) {
		$uri_hash = pods_access_form_uri_hash();
	}

	$form  = pods_access_form_normalize_fields( $submitted_fields );
	$nonce = pods_access_create_form_nonce( $pod, $id, $submitted_fields, $uri_hash );

	return [
		$nonce_field_names['nonce'] => $nonce,
		$nonce_field_names['pod']   => (string) $pod,
		$nonce_field_names['id']    => (int) $id,
		$nonce_field_names['uri']   => (string) $uri_hash,
		$nonce_field_names['form']  => $form,
	];
}

/**
 * Output hidden fields for a Pods form nonce.
 *
 * @since 3.3.9.2
 *
 * @param string       $pod               The Pod name.
 * @param int|string   $id                The item ID.
 * @param array|string $submitted_fields  The fields array or comma-separated string.
 * @param array|null   $nonce_field_names The hidden nonce field names. Defaults to standard nonce form fields.
 * @param string|null  $uri_hash          The URI hash. Defaults to the current path hash.
 *
 * @return void
 */
function pods_access_output_form_nonce_fields( $pod, $id, $submitted_fields, $nonce_field_names = null, $uri_hash = null ) {
	echo pods_access_get_form_nonce_fields( $pod, $id, $submitted_fields, $nonce_field_names, $uri_hash );  // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Verify a Pods form nonce from the request.
 *
 * @since 3.3.9.2
 *
 * @param array|null $nonce_field_names The hidden nonce field names. Defaults to standard nonce form fields.
 * @param string     $source            The request source. Defaults to 'post'.
 *
 * @return bool Whether the nonce is valid.
 */
function pods_access_verify_form_nonce_from_request( $nonce_field_names = null, $source = 'post' ) {
	if ( null === $nonce_field_names ) {
		$nonce_field_names = pods_access_form_field_names( 'form' );
	}

	$nonce = pods_v( $nonce_field_names['nonce'], $source );
	$pod   = pods_v( $nonce_field_names['pod'], $source );
	$id    = pods_v( $nonce_field_names['id'], $source );
	$uri   = pods_v( $nonce_field_names['uri'], $source );
	$form  = pods_v( $nonce_field_names['form'], $source );

	if (
		! is_string( $nonce )
		|| ! is_string( $pod )
		|| ( ! is_string( $id ) && ! is_numeric( $id ) )
		|| ! is_string( $uri )
		|| ! is_string( $form )
		|| '' === $nonce
		|| '' === $pod
		|| '' === $uri
		|| '' === $form
	) {
		return false;
	}

	return pods_access_verify_form_nonce( (string) $nonce, (string) $pod, (int) $id, (string) $form, (string) $uri );
}

/**
 * Determine whether a Pods form nonce is present in the request.
 *
 * This does not verify the nonce value, only whether the nonce field was submitted.
 *
 * @since 3.3.9.2
 *
 * @param string $context   The form context. Accepts 'form' or 'meta'.
 * @param string $group_key Optional group key used to suffix the field names so multiple
 *                          groups on the same page do not collide (defaults to empty).
 * @param string $source    The request source. Defaults to 'post'.
 *
 * @return bool Whether the nonce field is present.
 */
function pods_access_form_nonce_present_in_request( $context = 'form', $group_key = '', $source = 'post' ) {
	$nonce_field_names = pods_access_form_field_names( $context, $group_key );
	$nonce             = pods_v( $nonce_field_names['nonce'], $source );

	return is_string( $nonce );
}

/**
 * Whether the current user can use a front-end form feature for a pod item.
 *
 * @since 3.3.9.3
 *
 * @param Pod|Pods|object $pod      The Pod or Pods object.
 * @param int|string      $item_id  The item ID (0 when adding).
 * @param string|null     $form_key Optional form key context.
 *
 * @return bool Whether the current user can access the form feature.
 */
function pods_current_user_can_access_form_feature( $pod, $item_id = 0, $form_key = null ): bool {
	$access_type = ( 0 < (int) $item_id ) ? 'edit' : 'add';

	$access_info = [
		'item_id' => ( 'edit' === $access_type ) ? (int) $item_id : null,
	];

	if ( $pod instanceof Pods ) {
		$access_info['pods'] = $pod;
	} else {
		$access_info['pod'] = $pod;
	}

	return (
		pods_can_use_dynamic_feature_unrestricted( $access_info, 'form', $access_type )
		|| pods_current_user_can_access_object( $access_info, $access_type, $form_key )
	);
}

/**
 * Un-prefix Pods AJAX `_podsfix_` params without overwriting existing keys.
 *
 * Prefixed values only fill keys that are not already present. Keys that would
 * un-prefix to a `_pods*` name are skipped entirely.
 *
 * @since 3.3.9.3
 *
 * @param array $params      Params usually from pods_unslash( $_POST ).
 * @param bool  $mirror_post Whether to mirror missing un-prefixed keys into $_POST.
 *
 * @return array Un-prefixed params with existing keys left alone.
 */
function pods_unprefix_ajax_params( array $params, bool $mirror_post = false ): array {
	$prefix   = '_podsfix_';

	$result          = [];
	$prefixed_result = [];

	foreach ( $params as $key => $value ) {
		$key_string = (string) $key;
		$has_prefix = ( 0 === strpos( $key_string, $prefix ) );

		// Keep the real routed action key as-is.
		if ( 'action' === $key_string ) {
			$result[ $key_string ] = $value;

			continue;
		}

		// Already-unprefixed keys pass through unchanged.
		if ( ! $has_prefix ) {
			$result[ $key_string ] = $value;

			continue;
		}

		$unprefixed = substr( $key_string, strlen( $prefix ) );

		// Do not recreate `_pods*` keys from a prefixed name.
		if ( 0 === strpos( (string) $unprefixed, '_pods' ) ) {
			continue;
		}

		$prefixed_result[ $unprefixed ] = $value;

		if ( $mirror_post && ! isset( $_POST[ $unprefixed ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$_POST[ $unprefixed ] = isset( $_POST[ $key_string ] ) ? $_POST[ $key_string ] : $value;
		}
	}

	foreach ( $prefixed_result as $key => $value ) {
		if ( ! isset( $result[ $key ] ) ) {
			$result[ $key ] = $value;
		}
	}

	return $result;
}

/**
 * Get the list of user privileged field names that should require additional user edit capabilities to modify.
 *
 * @since 3.3.9.3
 *
 * @return string[] The list of user privileged field names.
 */
function pods_access_user_privileged_field_names(): array {
	return [
		'user_activation_key',
		'spam',
		'deleted',
		'caps',
		'cap_key',
		'roles',
		'role',
		'allcaps',
		'capabilities',
	];
}

/**
 * Whether a user-pod field name should require edit_users to modify.
 *
 * @since 3.3.9.6
 *
 * @param string $field_name Field name.
 *
 * @return bool Whether the field is privileged.
 */
function pods_access_is_user_privileged_field( string $field_name ): bool {
	if ( in_array( $field_name, pods_access_user_privileged_field_names(), true ) ) {
		return true;
	}

	// Capabilities and user_level usermeta keys, including site prefixes.
	return (bool) preg_match( '/(^|_)(capabilities|user_level)$/', $field_name );
}
