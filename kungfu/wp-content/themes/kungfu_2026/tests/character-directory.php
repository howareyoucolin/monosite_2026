<?php
/** Local-only regression checks for character type selection and the grouped directory. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) {
	throw new RuntimeException( 'Local WP-CLI only.' );
}
$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
$_SERVER['SERVER_NAME'] = 'localhost';
wp_set_current_user( $admins[0]->ID );
$ids = array();
$expected = array( 'main-character-list' => array(), 'side-character-list' => array() );
$old_query = $GLOBALS['wp_query'] ?? null;
$old_main = $GLOBALS['wp_the_query'] ?? null;
$old_post = $GLOBALS['post'] ?? null;
function directory_check( $value, $message ) {
	if ( ! $value ) { throw new RuntimeException( $message ); }
}
try {
	foreach ( array( 'Zulu', 'Alpha', 'Echo', 'Bravo', 'Delta', 'Charlie', 'Lima', 'Foxtrot', 'Kilo', 'Golf', 'Juliet', 'Hotel', 'India' ) as $i => $suffix ) {
		$type = $i % 2 ? 'Side Character' : 'Main Character';
		$title = 'Directory QA ' . $suffix;
		$id = wp_insert_post( array( 'post_type' => 'character', 'post_status' => 'publish', 'post_title' => $title, 'post_excerpt' => 'DESCRIPTION MUST NOT SHOW', 'post_content' => 'BIOGRAPHY MUST NOT SHOW' ) );
		$ids[] = $id;
		if ( 0 !== $i ) {
			$doc = kungfu_2026_normalize_character( (object) array( 'name' => $title, 'profile' => (object) array( 'character_type' => $type ), 'overview' => 'OVERVIEW MUST NOT SHOW' ) );
			update_post_meta( $id, '_akw_character_document', wp_slash( wp_json_encode( $doc ) ) );
		}
		$expected[ 'Side Character' === $type ? 'side-character-list' : 'main-character-list' ][] = $title;
	}
	foreach ( array( 'draft', 'private' ) as $status ) {
		$ids[] = wp_insert_post( array( 'post_type' => 'character', 'post_status' => $status, 'post_title' => 'Directory QA Unpublished ' . $status ) );
	}
	$query = new WP_Query();
	$GLOBALS['wp_the_query'] = $query;
	$GLOBALS['wp_query'] = $query;
	$query->query( array( 'post_type' => 'character', 'posts_per_page' => 2 ) );
	directory_check( -1 === $query->get( 'posts_per_page' ), 'Directory should load every published character before grouping.' );
	directory_check( 'publish' === $query->get( 'post_status' ), 'Directory must exclude unpublished records even for admins.' );
	ob_start();
	get_template_part( 'archive-character' );
	$html = ob_get_clean();
	$dom = new DOMDocument();
	libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="UTF-8">' . $html );
	libxml_clear_errors();
	$xpath = new DOMXPath( $dom );
	foreach ( $expected as $section_id => $names ) {
		sort( $names );
		$actual = array();
		foreach ( $xpath->query( '//*[@id="' . $section_id . '"]/following-sibling::ul[1]/li/a' ) as $link ) {
			$name = trim( $link->textContent );
			if ( str_starts_with( $name, 'Directory QA ' ) ) { $actual[] = $name; }
		}
		directory_check( $names === $actual, 'Wrong membership, ordering, or pagination in ' . $section_id );
	}
	$main = $xpath->query( '//main[@id="main-content"]' )->item( 0 );
	$main_html = $dom->saveHTML( $main );
	directory_check( ! str_contains( $main_html, 'MUST NOT SHOW' ), 'Directory contains a biography, excerpt, or overview.' );
	directory_check( ! str_contains( $main_html, '<img' ), 'Directory should display names only.' );
	directory_check( ! str_contains( $main_html, 'Unpublished' ), 'Directory exposes unpublished entries.' );
	$enum = kungfu_2026_mcp_character_json_schema()['properties']['profile']['properties']['character_type'];
	directory_check( array( 'Main Character', 'Side Character' ) === $enum['enum'], 'MCP does not expose the dropdown choices.' );
	WP_CLI::success( 'Character directory: main/side grouping, alphabetical names, complete lists, legacy default, publication filtering, and MCP enum.' );
} finally {
	$GLOBALS['wp_query'] = $old_query;
	$GLOBALS['wp_the_query'] = $old_main;
	$GLOBALS['post'] = $old_post;
	foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
}
