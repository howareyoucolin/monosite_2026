<?php
/** Run with wp eval-file against the local development database only. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'http://localhost:8300' !== home_url() ) {
	throw new RuntimeException( 'Run only through local WP-CLI.' );
}
function character_check( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}
$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
wp_set_current_user( $admins[0]->ID );
$id = wp_insert_post( array( 'post_type' => 'character', 'post_title' => 'Character QA', 'post_status' => 'draft', 'post_content' => '<p>Preserved legacy biography.</p>' ) );
try {
	$schema = kungfu_2026_character_schema();
	$older_profile = json_decode( '{"name":"Character QA","overview":"Keep this overview.","profile":{"height":"175 cm","related_to":"Old summary"},"relationships":[{"name":"Sean","type":"Friend","description":"Keep this relationship."}]}' );
	update_post_meta( $id, '_akw_character_document', wp_slash( wp_json_encode( $older_profile ) ) );
	$loaded = kungfu_2026_get_character_document( $id );
	character_check( 'Main Character' === $loaded['profile']['character_type'], 'Older named profiles should default to Main Character.' );
	$side = kungfu_2026_normalize_character( json_decode( '{"profile":{"character_type":"Side Character"}}' ) );
	character_check( 'Side Character' === $side['profile']['character_type'], 'Side Character selection must survive import.' );
	character_check( is_wp_error( kungfu_2026_normalize_character( json_decode( '{"profile":{"character_type":"Hero"}}' ) ) ), 'Invalid character types must be rejected.' );
	character_check( ! isset( $schema['profile']['fields']['related_to'] ) && ! array_key_exists( 'related_to', $loaded['profile'] ), 'Retired summary should not appear in the form or normalized JSON.' );
	character_check( 'Keep this overview.' === $loaded['overview'] && '175 cm' === $loaded['profile']['height'] && 'Keep this relationship.' === $loaded['relationships'][0]['description'], 'Older profiles must retain their data and detailed relationships.' );
	delete_post_meta( $id, '_akw_character_document' );
	$data = kungfu_2026_normalize_character( json_decode( '{"name":"Character QA","power":{"strength":0},"weapons":[{"name":"Sword","description":"A blade."}]}' ) );
	character_check( is_array( $data ) && '0' === $data['power']['strength'], 'Numeric zero must survive normalization.' );
	character_check( isset( $data['appearance']['gallery'] ) && array() === $data['appearance']['gallery'], 'Missing fields need complete defaults.' );
	foreach ( array( '[]', '{"power":null}', '{"power":[]}', '{"weapons":{}}', '{"weapons":["bad"]}', '{"extra":1}', '{"profile":{"height":true}}', '{"appearance":{"portrait":"javascript:alert(1)"}}', '{"references":[{"url":"https://user:pass@example.com/"}]}' ) as $bad ) {
		character_check( is_wp_error( kungfu_2026_normalize_character( json_decode( $bad ) ) ), 'Invalid shape or URL accepted: ' . $bad );
	}
	character_check( ! is_wp_error( kungfu_2026_normalize_character( json_decode( '{"appearance":{"portrait":"http://localhost:8300/image.png"}}' ) ) ), 'Local media URLs should work.' );
	$data['overview'] = "He said \"hello\". A backslash: \\.\n\nAnother paragraph.";
	$_POST = array( 'akw_character_document' => wp_slash( wp_json_encode( $data ) ), 'akw_character_structured' => '1' );
	kungfu_2026_save_character_document( $id );
	character_check( '' === get_post_meta( $id, '_akw_character_document', true ), 'Missing nonce wrote a profile.' );
	$_POST['akw_character_document_nonce'] = wp_create_nonce( 'akw_save_character_document' );
	wp_set_current_user( 0 );
	kungfu_2026_save_character_document( $id );
	character_check( '' === get_post_meta( $id, '_akw_character_document', true ), 'Unauthorized user wrote a profile.' );
	wp_set_current_user( $admins[0]->ID );
	kungfu_2026_save_character_document( $id );
	$first = get_post_meta( $id, '_akw_character_document', true );
	character_check( '1' === get_post_meta( $id, '_akw_character_structured', true ), 'Structured layout flag not saved.' );
	character_check( $data['overview'] === kungfu_2026_get_character_document( $id )['overview'], 'Quotes, backslashes, or paragraph breaks changed.' );
	character_check( '<p>Preserved legacy biography.</p>' === get_post_field( 'post_content', $id ), 'Legacy content was overwritten.' );
	$_POST['akw_character_document'] = '{broken JSON';
	kungfu_2026_save_character_document( $id );
	character_check( $first === get_post_meta( $id, '_akw_character_document', true ), 'Invalid JSON replaced saved data.' );
	delete_transient( 'akw_character_error_' . get_current_user_id() );
	$_POST['akw_character_document'] = wp_slash( wp_json_encode( $data ) );
	unset( $_POST['akw_character_structured'] );
	kungfu_2026_save_character_document( $id );
	character_check( '0' === get_post_meta( $id, '_akw_character_structured', true ), 'Legacy layout could not be restored.' );
	character_check( $first === get_post_meta( $id, '_akw_character_document', true ), 'Disabling structured layout erased data.' );
	$_POST = array();
	$GLOBALS['post'] = get_post( $id );
	$render = $data;
	$render['overview'] = '<script>alert(1)</script>';
	ob_start();
	get_template_part( 'template-parts/character-profile', null, array( 'profile' => $render ) );
	$html = ob_get_clean();
	character_check( 2 === substr_count( $html, '<table ' ), 'Expected exactly one profile table and one power table.' );
	character_check( ! str_contains( $html, '<script>' ) && str_contains( $html, '&lt;script&gt;' ), 'Public prose was not escaped.' );
	character_check( str_contains( $html, '<td>0</td>' ) && str_contains( $html, '<td>?</td>' ), 'Zero and unknown values must display correctly.' );
	character_check( str_contains( $html, 'A blade.' ), 'Repeater entry was not rendered.' );
	foreach ( array( 'Overview', 'Appearance', 'Personality', 'Skills &amp; abilities', 'Weapons', 'Equipment', 'Background', 'Relationships', 'References' ) as $label ) {
		character_check( str_contains( $html, $label ), 'Public section missing: ' . $label );
	}
	$revision_fields = wp_post_revision_meta_keys( 'character' );
	character_check( in_array( '_akw_character_document', $revision_fields, true ) && in_array( '_akw_character_structured', $revision_fields, true ), 'Profile data is not revisioned.' );
	wp_save_post_revision( $id );
	$revisions = wp_get_post_revisions( $id );
	$revision_id = array_key_first( $revisions );
	character_check( $first === get_post_meta( $revision_id, '_akw_character_document', true ), 'Revision did not capture profile.' );
	update_post_meta( $id, '_akw_character_document', '{"overview":"Changed"}' );
	wp_restore_post_revision( $revision_id );
	character_check( $first === get_post_meta( $id, '_akw_character_document', true ), 'Restoring revision did not restore profile.' );
	update_post_meta( $id, '_akw_character_document', '' );
	update_post_meta( $id, '_akw_character_height', '170 cm' );
	character_check( '170 cm' === kungfu_2026_get_character_document( $id )['profile']['height'], 'Legacy metadata was not loaded into form.' );
	character_check( ! apply_filters( 'use_block_editor_for_post_type', true, 'character' ), 'Character form is not using classic editor.' );
	character_check( apply_filters( 'use_block_editor_for_post_type', true, 'post' ), 'Chapter editor changed.' );
	WP_CLI::success( 'Character profiles: shape/URL validation, zero scores, authorization, persistence, legacy preservation, rendering, escaping, and revision restore.' );
} finally {
	$_POST = array();
	wp_delete_post( $id, true );
}
