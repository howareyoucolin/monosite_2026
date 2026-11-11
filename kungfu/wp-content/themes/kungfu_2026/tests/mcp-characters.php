<?php
/** Local-only integration checks for structured character MCP writes and no-delete access. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) {
	throw new RuntimeException( 'Local WP-CLI only.' );
}
$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
wp_set_current_user( $admins[0]->ID );
$ids = array();
$users = array();
global $checks;
$checks = 0;
function character_mcp_check( $condition, $message ) {
	global $checks;
	if ( ! $condition ) { throw new RuntimeException( $message ); }
	++$checks;
}
function character_mcp_rpc( $method, $params = array() ) {
	$request = new WP_REST_Request( 'POST', '/kungfu-mcp/v1/mcp' );
	$request->set_header( 'Content-Type', 'application/json' );
	$request->set_body( wp_json_encode( array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params ) ) );
	return rest_do_request( $request )->get_data();
}
function character_mcp_call( $name, $args = array() ) {
	$result = character_mcp_rpc( 'tools/call', array( 'name' => $name, 'arguments' => (object) $args ) );
	return $result['result'] ?? $result;
}
function character_mcp_ok( $result ) {
	character_mcp_check( empty( $result['isError'] ), 'Unexpected tool error: ' . wp_json_encode( $result ) );
	return $result['structuredContent'];
}
function character_mcp_error( $name, $args, $label ) {
	character_mcp_check( ! empty( character_mcp_call( $name, $args )['isError'] ), $label );
}
function character_mcp_read( $id ) {
	return character_mcp_ok( character_mcp_call( 'get_character_for_editing', array( 'character_id' => $id ) ) );
}
try {
	$tools = character_mcp_rpc( 'tools/list' )['result']['tools'];
	$names = array_column( $tools, 'name' );
	foreach ( array( 'get_character_schema', 'get_character_for_editing', 'add_character', 'update_character' ) as $name ) {
		character_mcp_check( in_array( $name, $names, true ), 'Missing character tool ' . $name );
	}
	character_mcp_check( ! preg_grep( '/delete|trash/i', $names ), 'A deletion tool is exposed.' );
	$schema = character_mcp_ok( character_mcp_call( 'get_character_schema' ) )['schema'];
	character_mcp_check( isset( $schema['properties']['weapons'], $schema['properties']['personality'] ), 'Incomplete schema.' );
	// Set quoted prose separately so the fixture is easy to read and audit.
	$profile = (object) array( 'name' => 'MCP Character QA', 'profile' => (object) array( 'height' => '175 cm' ), 'power' => (object) array( 'strength' => 0 ), 'overview' => 'A "quote" and \\ backslash.', 'weapons' => array( (object) array( 'name' => '?', 'description' => 'Unknown' ) ) );
	$args = array( 'profile' => $profile, 'slug' => 'mcp-character-qa-' . strtolower( wp_generate_password( 8, false ) ) );
	$count = (int) wp_count_posts( AKW_CHARACTER )->draft;
	$preview = character_mcp_ok( character_mcp_call( 'add_character', $args ) );
	character_mcp_check( ! $preview['applied'] && 'draft' === $preview['change']['after']['status'], 'Creation should preview a draft by default.' );
	character_mcp_check( $count === (int) wp_count_posts( AKW_CHARACTER )->draft, 'Creation preview wrote a character.' );
	$created = character_mcp_ok( character_mcp_call( 'add_character', array_merge( $args, array( 'dry_run' => false ) ) ) );
	$id = $created['character_id']; $ids[] = $id;
	$first = character_mcp_read( $id );
	character_mcp_check( 'character' === get_post_type( $id ) && 'draft' === $first['status'] && $first['structured_layout'], 'Character creation used wrong type/status/layout.' );
	character_mcp_check( '0' === $first['profile']['power'][0]['strength'] && $first['profile']['overview'] === $profile->overview, 'Zero/quotes/backslash changed.' );
	character_mcp_error( 'add_character', array_merge( $args, array( 'dry_run' => false ) ), 'Duplicate slug should not create a second entry.' );
	$doc = json_decode( wp_json_encode( $first['profile'] ) );
	$doc->name = 'Updated Character QA'; $doc->profile->weight = '?';
	$update = array( 'character_id' => $id, 'profile_revision' => $first['profile_revision'], 'profile' => $doc );
	$revision_count = count( wp_get_post_revisions( $id ) );
	character_mcp_ok( character_mcp_call( 'update_character', $update ) );
	character_mcp_check( $first === character_mcp_read( $id ) && $revision_count === count( wp_get_post_revisions( $id ) ), 'Update preview changed stored state.' );
	$applied = character_mcp_ok( character_mcp_call( 'update_character', array_merge( $update, array( 'dry_run' => false ) ) ) );
	character_mcp_check( 'Updated Character QA' === get_the_title( $id ) && 'draft' === get_post_status( $id ), 'Profile/name update failed or changed status.' );
	character_mcp_check( get_post_meta( $id, '_akw_character_document', true ) !== get_post_meta( $applied['restore_revision_id'], '_akw_character_document', true ), 'Restore revision contains the NEW document.' );
	$revision_profile = json_decode( get_post_meta( $applied['restore_revision_id'], '_akw_character_document', true ), true );
	character_mcp_check( $first['profile'] === $revision_profile, 'Pre-edit document was not preserved exactly.' );
	character_mcp_error( 'update_character', array_merge( $update, array( 'dry_run' => false ) ), 'Stale profile revision was accepted.' );
	wp_restore_post_revision( $applied['restore_revision_id'] );
	$restored = character_mcp_read( $id );
	character_mcp_check( $restored['profile'] === $first['profile'], 'WordPress revision restore did not restore profile.' );
	// Content edits and form-only metadata edits must invalidate a profile token.
	$token = $restored['profile_revision'];
	$raw = get_post_meta( $id, '_akw_character_document', true );
	update_post_meta( $id, '_akw_character_structured', '0' );
	character_mcp_error( 'update_character', array( 'character_id' => $id, 'profile_revision' => $token, 'excerpt' => 'Stale', 'dry_run' => false ), 'Layout-only change was not detected.' );
	$body_token = kungfu_2026_mcp_edit_revision( get_post( $id ) );
	$changed_profile = json_decode( $raw );
	$changed_profile->profile->height = '176';
	update_post_meta( $id, '_akw_character_document', wp_slash( wp_json_encode( $changed_profile ) ) );
	character_mcp_error( 'update_post', array( 'post_id' => $id, 'content_revision' => $body_token, 'title' => 'Stale generic update', 'dry_run' => false ), 'Generic body tools ignored profile changes.' );
	$fresh = character_mcp_read( $id );
	character_mcp_ok( character_mcp_call( 'update_character', array( 'character_id' => $id, 'profile_revision' => $fresh['profile_revision'], 'status' => 'publish', 'dry_run' => false ) ) );
	character_mcp_check( 'publish' === get_post_status( $id ), 'Explicit publishing failed.' );
	$fresh = character_mcp_read( $id );
	foreach ( array( array( 'status' => 'trash' ), array( 'status' => 'deleted' ), array( 'delete' => true ), array( 'force' => true ), array( 'post_type' => 'post' ), array( 'meta' => array( '_anything' => 'bad' ) ), array( 'dry_run' => 'false' ) ) as $bad ) {
		character_mcp_error( 'update_character', array_merge( array( 'character_id' => $id, 'profile_revision' => $fresh['profile_revision'], 'dry_run' => false ), $bad ), 'Forbidden/invalid argument accepted.' );
	}
	foreach ( array( 'delete_character', 'trash_character', 'delete_post' ) as $name ) {
		$r = character_mcp_call( $name, array( 'character_id' => $id, 'post_id' => $id, 'force' => true ) );
		character_mcp_check( isset( $r['error'] ) && -32602 === $r['error']['code'], 'Unknown delete tool was accepted.' );
	}
	foreach ( array( array(), json_decode( '{"name":"Bad","power":[]}' ), json_decode( '{"name":"Bad","weapons":{}}' ), json_decode( '{"name":"Bad","appearance":{"portrait":"javascript:alert(1)"}}' ) ) as $bad ) {
		character_mcp_error( 'add_character', array( 'profile' => $bad, 'dry_run' => false ), 'Invalid document shape accepted.' );
	}
	$other = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'draft', 'post_title' => 'Not a character' ) ); $ids[] = $other;
	character_mcp_error( 'get_character_for_editing', array( 'character_id' => $other ), 'Character reader accepted a chapter.' );
	character_mcp_error( 'update_character', array( 'character_id' => $other, 'profile_revision' => $fresh['profile_revision'], 'excerpt' => 'Wrong type', 'dry_run' => false ), 'Character update accepted a chapter.' );
	// A hook cannot use the MCP owner's admin capability to delete/trash records.
	$guard_results = array();
	$attack = function ( $data, $postarr ) use ( $id, $other, &$guard_results ) {
		if ( (int) ( $postarr['ID'] ?? 0 ) === $id && 'revision' !== $data['post_type'] ) {
			$guard_results = array( current_user_can( 'delete_post', $other ), wp_trash_post( $other ), wp_delete_post( $other, true ) );
		}
		return $data;
	};
	add_filter( 'wp_insert_post_data', $attack, 10, 2 );
	$fresh = character_mcp_read( $id );
	character_mcp_ok( character_mcp_call( 'update_character', array( 'character_id' => $id, 'profile_revision' => $fresh['profile_revision'], 'excerpt' => 'Allowed edit', 'dry_run' => false ) ) );
	remove_filter( 'wp_insert_post_data', $attack, 10 );
	character_mcp_check( array( false, false, false ) === $guard_results && 'draft' === get_post_status( $other ), 'MCP deletion guard failed.' );
	character_mcp_check( current_user_can( 'delete_post', $other ), 'Guard leaked into normal WordPress admin.' );
	// Failed writes must roll back title, metadata, status, and revision changes.
	$fresh = character_mcp_read( $id );
	$filter = function ( $data, $postarr ) use ( $id ) { if ( (int) ( $postarr['ID'] ?? 0 ) === $id ) { $data['post_title'] = 'Unexpected mutation'; } return $data; };
	add_filter( 'wp_insert_post_data', $filter, 10, 2 );
	character_mcp_error( 'update_character', array( 'character_id' => $id, 'profile_revision' => $fresh['profile_revision'], 'excerpt' => 'Must roll back', 'dry_run' => false ), 'Mutating filter was not rejected.' );
	remove_filter( 'wp_insert_post_data', $filter, 10 );
	character_mcp_check( $fresh === character_mcp_read( $id ), 'Filter failure left a partial update.' );
	// Native retention settings must not prune the restore point we return.
	$keep_one = function () { return 1; };
	add_filter( 'wp_revisions_to_keep', $keep_one );
	$fresh = character_mcp_read( $id );
	$limited = character_mcp_ok( character_mcp_call( 'update_character', array( 'character_id' => $id, 'profile_revision' => $fresh['profile_revision'], 'excerpt' => 'Revision retention check', 'dry_run' => false ) ) );
	character_mcp_check( (bool) get_post( $limited['restore_revision_id'] ), 'Returned restore revision was pruned.' );
	character_mcp_check( get_post_meta( $limited['restore_revision_id'], '_akw_character_document', true ) === get_post_meta( $id, '_akw_character_document', true ), 'Restore profile metadata changed under retention limit.' );
	remove_filter( 'wp_revisions_to_keep', $keep_one );
	// Direct status mutation through a hook is also forbidden and rolled back.
	$trash_status = function ( $data, $postarr ) use ( $id, $other ) {
		if ( (int) ( $postarr['ID'] ?? 0 ) === $id ) { wp_update_post( array( 'ID' => $other, 'post_status' => 'trash' ) ); }
		return $data;
	};
	add_filter( 'wp_insert_post_data', $trash_status, 10, 2 );
	$fresh = character_mcp_read( $id );
	character_mcp_error( 'update_character', array( 'character_id' => $id, 'profile_revision' => $fresh['profile_revision'], 'excerpt' => 'Forbidden hook', 'dry_run' => false ), 'Hook could set trash status directly.' );
	remove_filter( 'wp_insert_post_data', $trash_status, 10 );
	character_mcp_check( 'draft' === get_post_status( $other ) && $fresh === character_mcp_read( $id ), 'Trash hook left partial mutations.' );
	$author = wp_insert_user( array( 'user_login' => 'character-mcp-author-' . wp_generate_password( 8, false ), 'user_pass' => wp_generate_password( 30 ), 'role' => 'author' ) ); $users[] = $author;
	wp_set_current_user( $author );
	character_mcp_error( 'get_character_for_editing', array( 'character_id' => $id ), 'Author read another user’s character.' );
	character_mcp_error( 'update_character', array( 'character_id' => $id, 'profile_revision' => $fresh['profile_revision'], 'excerpt' => 'Unauthorized', 'dry_run' => false ), 'Author changed another user’s character.' );
	$contributor = wp_insert_user( array( 'user_login' => 'character-mcp-contributor-' . wp_generate_password( 8, false ), 'user_pass' => wp_generate_password( 30 ), 'role' => 'contributor' ) ); $users[] = $contributor;
	wp_set_current_user( $contributor );
	$limited_args = array( 'profile' => (object) array( 'name' => 'Contributor Character QA' ), 'slug' => 'contributor-qa-' . wp_generate_password( 8, false ), 'dry_run' => false );
	character_mcp_error( 'add_character', array_merge( $limited_args, array( 'status' => 'publish' ) ), 'Contributor could publish a character.' );
	$own = character_mcp_ok( character_mcp_call( 'add_character', $limited_args ) ); $ids[] = $own['character_id'];
	character_mcp_check( 'draft' === get_post_status( $own['character_id'] ), 'Contributor cannot create a draft.' );
	wp_set_current_user( 0 );
	$unauthorized = character_mcp_rpc( 'tools/call', array( 'name' => 'get_character_schema', 'arguments' => new stdClass() ) );
	character_mcp_check( isset( $unauthorized['code'] ), 'Unauthenticated MCP request was accepted.' );
	wp_set_current_user( $admins[0]->ID );
	$legacy = wp_insert_post( array( 'post_type' => 'character', 'post_title' => 'Legacy Character QA', 'post_status' => 'draft', 'post_content' => '<p>Keep this biography.</p>' ) ); $ids[] = $legacy;
	$fresh = character_mcp_read( $legacy );
	character_mcp_ok( character_mcp_call( 'update_character', array( 'character_id' => $legacy, 'profile_revision' => $fresh['profile_revision'], 'profile' => $profile, 'structured_layout' => true, 'dry_run' => false ) ) );
	character_mcp_check( '<p>Keep this biography.</p>' === get_post_field( 'post_content', $legacy ), 'Legacy body was erased during conversion.' );
	WP_CLI::success( "$checks character MCP checks passed." );
} finally {
	wp_set_current_user( $admins[0]->ID );
	foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( $users as $id ) { wp_delete_user( $id ); }
}
