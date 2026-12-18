<?php
/**
 * Plugin Name: EC World Trading Manager Role
 * Description: Adds a Manager role (Editor plus managing users of any role except Administrator) and retires the Author and Contributor roles.
 */

const ECWT_MANAGER_ROLE = 'manager';

/**
 * Editor capabilities plus user management. No plugin, theme, settings, or core access.
 */
function ecworldtrading_manager_caps() {
    $editor = get_role( 'editor' );
    $caps   = $editor ? $editor->capabilities : array( 'read' => true );

    foreach ( array( 'list_users', 'create_users', 'edit_users', 'delete_users', 'promote_users', 'remove_users' ) as $cap ) {
        $caps[ $cap ] = true;
    }

    return $caps;
}

/**
 * Creates the role, and keeps its capabilities in step with Editor's if either changes.
 */
add_action( 'init', function () {
    $caps = ecworldtrading_manager_caps();
    $role = get_role( ECWT_MANAGER_ROLE );

    if ( ! $role ) {
        add_role( ECWT_MANAGER_ROLE, 'Manager', $caps );
        return;
    }

    if ( $role->capabilities != $caps ) {
        remove_role( ECWT_MANAGER_ROLE );
        add_role( ECWT_MANAGER_ROLE, 'Manager', $caps );
    }
} );

/**
 * Roles the site does not use. They are deleted once no user holds them, so
 * nobody is left without a role; until then they are only hidden.
 */
const ECWT_RETIRED_ROLES = array( 'author', 'contributor' );

add_action( 'init', function () {
    foreach ( ECWT_RETIRED_ROLES as $slug ) {
        if ( get_role( $slug ) && ! get_users( array( 'role' => $slug, 'number' => 1, 'fields' => 'ID' ) ) ) {
            remove_role( $slug );
        }
    }
} );

/**
 * Retired roles never appear in a role dropdown, and non-administrators never see
 * Administrator. WordPress also rejects a submitted role that is missing from this
 * list, so neither can be posted by hand.
 */
add_filter( 'editable_roles', function ( $roles ) {
    foreach ( ECWT_RETIRED_ROLES as $slug ) {
        unset( $roles[ $slug ] );
    }
    if ( ! current_user_can( 'manage_options' ) ) {
        unset( $roles['administrator'] );
    }
    return $roles;
} );

/**
 * Non-administrators cannot edit, delete, remove, or change the role of an administrator.
 */
add_filter( 'map_meta_cap', function ( $caps, $cap, $user_id, $args ) {
    if ( ! in_array( $cap, array( 'edit_user', 'delete_user', 'remove_user', 'promote_user' ), true ) || empty( $args[0] ) ) {
        return $caps;
    }

    $target = get_userdata( (int) $args[0] );
    if ( ! $target || ! in_array( 'administrator', (array) $target->roles, true ) ) {
        return $caps;
    }

    if ( ! user_can( $user_id, 'manage_options' ) ) {
        $caps[] = 'do_not_allow';
    }

    return $caps;
}, 10, 4 );
