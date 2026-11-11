<?php
/** Local-only checks for flexible power states, old imports, units, rendering, and MCP. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) {
	throw new RuntimeException( 'Local WP-CLI only.' );
}
$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
wp_set_current_user( $admins[0]->ID );
$id = wp_insert_post( array( 'post_type' => 'character', 'post_title' => 'Power state QA', 'post_status' => 'draft' ) );
function power_check( $value, $message ) { if ( ! $value ) { throw new RuntimeException( $message ); } }
try {
	$legacy = '{"name":"Power state QA","profile":{"height":"178 cm","weight":"150 lbs"},"power":{"overall_rank":"C","strength":0,"agility":"B","wisdom":"C+","skills":"B+"}}';
	update_post_meta( $id, '_akw_character_document', wp_slash( $legacy ) );
	$loaded = kungfu_2026_get_character_document( $id );
	power_check( '178' === $loaded['profile']['height'] && '150' === $loaded['profile']['weight'], 'Unit suffixes should move into labels.' );
	power_check( 1 === count( $loaded['power'] ) && 'Base State' === $loaded['power'][0]['name'], 'Single-state legacy data did not migrate.' );
	foreach ( array( 'overall_rank' => 'C', 'strength' => '0', 'agility' => 'B', 'wisdom' => 'C+', 'skills' => 'B+' ) as $key => $value ) {
		power_check( $loaded['power'][0][ $key ] === $value, 'Legacy rating lost: ' . $key );
	}
	power_check( $legacy === get_post_meta( $id, '_akw_character_document', true ), 'Reading a legacy profile rewrote stored data.' );
	foreach ( array( 1, 2, 3, 4, 100 ) as $count ) {
		$input = (object) array( 'name' => 'Power state QA', 'power' => array() );
		for ( $i = 1; $i <= $count; $i++ ) {
			$input->power[] = (object) array( 'name' => 'State ' . $i, 'overall_rank' => 'B', 'strength' => $i, 'description' => 'Activation ' . $i );
		}
		$data = kungfu_2026_normalize_character( $input );
		power_check( ! is_wp_error( $data ) && $count === count( $data['power'] ), 'State count not supported: ' . $count );
		$GLOBALS['post'] = get_post( $id );
		ob_start(); get_template_part( 'template-parts/character-power', null, array( 'states' => $data['power'] ) ); $out = ob_get_clean();
		$dom = new DOMDocument(); libxml_use_internal_errors( true ); $dom->loadHTML( '<?xml encoding="UTF-8">' . $out ); libxml_clear_errors(); $xp = new DOMXPath( $dom );
		power_check( $count === $xp->query( '//tbody/tr[1]/td' )->length, 'Comparison column count is wrong.' );
		power_check( 5 === $xp->query( '//tbody/tr' )->length && ! str_contains( $out, 'Activation ' ), 'Only five ratings belong in the power table.' );
		ob_start(); get_template_part( 'template-parts/character-power-details', null, array( 'states' => $data['power'] ) ); $details = ob_get_clean();
		power_check( str_contains( $details, 'Activation ' . $count ) && str_contains( $details, 'State ' . $count ), 'Body prose must retain state names and activation details.' );
		if ( $count > 1 ) { power_check( str_contains( $out, 'role="region"' ) && str_contains( $out, 'tabindex="0"' ), 'Comparison must allow keyboard scrolling.' ); }
	}
	foreach ( array( '{"power":[]}', '{"power":[null]}', '{"power":[{"name":""}]}', '{"power":[{"name":"Same"},{"name":"same"}]}', '{"power":{"overall_rank":"C","unexpected":1}}', '{"power":[{"name":"A","extra":1}]}' ) as $bad ) {
		power_check( is_wp_error( kungfu_2026_normalize_character( json_decode( $bad ) ) ), 'Invalid state input accepted: ' . $bad );
	}
	$too_many = (object) array( 'power' => array() );
	for ( $i = 0; $i < 101; $i++ ) { $too_many->power[] = (object) array( 'name' => 'State ' . $i ); }
	power_check( is_wp_error( kungfu_2026_normalize_character( $too_many ) ), 'List safety limit not enforced.' );
	$data = kungfu_2026_normalize_character( json_decode( '{"name":"Power state QA","profile":{"height":"178","weight":"150"},"power":[{"name":"Local Hero State","strength":0},{"name":"Gangster State","fighting_style":"Two wrenches","signature_technique":"Dragon-Tiger Frenzy","description":"<script>alert(1)</script>"},{"name":"Third State","overall_rank":"A"}]}' ) );
	$_POST = array( 'akw_character_document_nonce' => wp_create_nonce( 'akw_save_character_document' ), 'akw_character_document' => wp_slash( wp_json_encode( $data ) ), 'akw_character_structured' => '1' );
	kungfu_2026_save_character_document( $id ); $_POST = array();
	power_check( $data === kungfu_2026_get_character_document( $id ), 'Multiple states did not save and reload.' );
	ob_start(); get_template_part( 'template-parts/character-profile', null, array( 'profile' => $data ) ); $html = ob_get_clean();
	power_check( str_contains( $html, 'Height (cm)' ) && str_contains( $html, 'Weight (lb)' ) && ! str_contains( $html, '>178 cm<' ) && ! str_contains( $html, '>150 lb<' ), 'Measurements repeat or omit units.' );
	power_check( ! str_contains( $html, '<script>' ) && str_contains( $html, 'Dragon-Tiger Frenzy' ), 'State content was not safely rendered.' );
	$dom->loadHTML( '<?xml encoding="UTF-8">' . $html ); $xp = new DOMXPath( $dom );
	power_check( 5 === $xp->query( '//div[contains(@class,"character-power")]/table/tbody/tr' )->length, 'Full profile power table must contain only ratings.' );
	power_check( 1 === $xp->query( '//div[@class="character-profile__power-details"]/h4[text()="Gangster State"]' )->length, 'State details must be grouped in the content body.' );
	power_check( 0 === $xp->query( '//table//*[contains(text(),"Dragon-Tiger Frenzy") or contains(text(),"Two wrenches")]' )->length, 'Narrative power details leaked into a table.' );
	power_check( 1 === $xp->query( '//h3[@id="abilities"]/following-sibling::*[1][contains(@class,"character-profile__power-details")]' )->length, 'Power details belong under Skills & abilities.' );
	ob_start(); get_template_part( 'template-parts/character-power-details', null, array( 'states' => $loaded['power'] ) ); $blank_details = trim( ob_get_clean() );
	power_check( '' === $blank_details, 'An old ratings-only profile should not gain an empty prose section.' );
	power_check( str_contains( $html, '<td>0</td>' ) && str_contains( $html, '—' ), 'Zero/unknown ratings rendered incorrectly.' );
	$schema = kungfu_2026_mcp_character_json_schema()['properties']['power'];
	power_check( 1 === $schema['anyOf'][0]['minItems'] && isset( $schema['anyOf'][0]['items']['properties']['signature_technique'] ), 'MCP schema does not describe power states.' );
	$read = kungfu_2026_mcp_get_character( array( 'character_id' => $id ) )['structuredContent'];
	$doc = json_decode( wp_json_encode( $read['profile'] ) ); $doc->power[2]->overall_rank = 'A+';
	$updated = kungfu_2026_mcp_write_character( array( 'character_id' => $id, 'profile_revision' => $read['profile_revision'], 'profile' => $doc, 'dry_run' => false ) );
	power_check( empty( $updated['isError'] ) && 'A+' === kungfu_2026_get_character_document( $id )['power'][2]['overall_rank'], 'MCP could not update the third state.' );
	wp_restore_post_revision( $updated['structuredContent']['restore_revision_id'] );
	power_check( 'A' === kungfu_2026_get_character_document( $id )['power'][2]['overall_rank'], 'Revision restore lost power states.' );
	WP_CLI::success( 'Power states: 1/2/3/4/100 states, legacy ratings, numeric units, validation, safe rendering, MCP save, and revision restore.' );
} finally {
	$_POST = array(); wp_delete_post( $id, true );
}
