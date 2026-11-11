<?php
/**
 * Character wiki pages, kept outside the chapter sequence.
 *
 * @package kungfu_2026
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AKW_CHARACTER', 'character' );

/** Register the character wiki; structured profiles provide the shared layout. */
function kungfu_2026_register_characters() {
	register_post_type(
		AKW_CHARACTER,
		array(
			'labels' => array(
				'name'                  => __( 'Characters', 'kungfu_2026' ),
				'singular_name'         => __( 'Character', 'kungfu_2026' ),
				'add_new_item'          => __( 'Add New Character', 'kungfu_2026' ),
				'edit_item'             => __( 'Edit Character', 'kungfu_2026' ),
				'new_item'              => __( 'New Character', 'kungfu_2026' ),
				'view_item'             => __( 'View Character', 'kungfu_2026' ),
				'view_items'            => __( 'View Characters', 'kungfu_2026' ),
				'search_items'          => __( 'Search Characters', 'kungfu_2026' ),
				'not_found'             => __( 'No characters found.', 'kungfu_2026' ),
				'not_found_in_trash'    => __( 'No characters found in Trash.', 'kungfu_2026' ),
				'all_items'             => __( 'All Characters', 'kungfu_2026' ),
				'archives'              => __( 'Characters', 'kungfu_2026' ),
				'featured_image'        => __( 'Character portrait', 'kungfu_2026' ),
				'set_featured_image'    => __( 'Set character portrait', 'kungfu_2026' ),
				'remove_featured_image' => __( 'Remove character portrait', 'kungfu_2026' ),
				'use_featured_image'    => __( 'Use as character portrait', 'kungfu_2026' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'rest_base'     => 'characters',
			'has_archive'   => 'characters',
			'rewrite'       => array( 'slug' => 'characters', 'with_front' => false ),
			'menu_icon'     => 'dashicons-id',
			'menu_position' => 21,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'author' ),
		)
	);
}
add_action( 'init', 'kungfu_2026_register_characters' );

/** Refresh routes once when the feature arrives on an existing installation. */
function kungfu_2026_character_rewrite_rules() {
	if ( ! current_user_can( 'manage_options' ) || '1' === get_option( 'akw_character_rewrite_version' ) ) {
		return;
	}
	flush_rewrite_rules( false );
	update_option( 'akw_character_rewrite_version', '1', false );
}
add_action( 'admin_init', 'kungfu_2026_character_rewrite_rules' );
add_action( 'after_switch_theme', 'kungfu_2026_character_rewrite_rules' );

/** Load the complete alphabetical directory so each character group is complete. */
function kungfu_2026_character_archive_order( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_post_type_archive( AKW_CHARACTER ) ) {
		$query->set( 'orderby', array( 'title' => 'ASC', 'ID' => 'ASC' ) );
		if ( ! $query->is_feed() ) {
			$query->set( 'posts_per_page', -1 );
			$query->set( 'post_status', 'publish' );
		}
	}
}
add_action( 'pre_get_posts', 'kungfu_2026_character_archive_order' );

/** Shared field definitions for the editor and public wiki tables. */
function kungfu_2026_character_fact_groups() {
	return array(
		'profile' => array(
			'title'  => __( 'Character profile', 'kungfu_2026' ),
			'fields' => array(
				'character_type' => __( 'Character type', 'kungfu_2026' ),
				'nicknames'    => __( 'Nicknames', 'kungfu_2026' ),
				'height'       => __( 'Height (cm)', 'kungfu_2026' ),
				'weight'       => __( 'Weight (lb)', 'kungfu_2026' ),
				'dob'          => __( 'Date of birth', 'kungfu_2026' ),
				'handsomeness' => __( 'Handsomeness', 'kungfu_2026' ),
				'affiliation'  => __( 'Affiliation', 'kungfu_2026' ),
				'occupation'   => __( 'Occupation', 'kungfu_2026' ),
				'status'       => __( 'Status', 'kungfu_2026' ),
			),
		),
		'power' => array(
			'title'  => __( 'Power level', 'kungfu_2026' ),
			'fields' => array(
				'power_rank' => __( 'Overall rank', 'kungfu_2026' ),
				'strength'   => __( 'Strength', 'kungfu_2026' ),
				'agility'    => __( 'Agility', 'kungfu_2026' ),
				'wisdom'     => __( 'Wisdom', 'kungfu_2026' ),
				'skill'      => __( 'Skills', 'kungfu_2026' ),
			),
		),
	);
}

require_once __DIR__ . '/character-profile.php';

/** Find profile tables already supplied by the character's editable content. */
function kungfu_2026_character_content_fact_groups( $blocks ) {
	$found   = array();
	$section = '';
	$groups  = kungfu_2026_character_fact_groups();
	foreach ( $blocks as $block ) {
		if ( 'core/heading' === $block['blockName'] ) {
			$heading = trim( html_entity_decode( wp_strip_all_tags( $block['innerHTML'] ), ENT_QUOTES, 'UTF-8' ) );
			$section = '';
			foreach ( $groups as $key => $group ) {
				if ( 0 === strcasecmp( $heading, $group['title'] ) ) {
					$section = $key;
					break;
				}
			}
		} elseif ( 'core/table' === $block['blockName'] && '' !== $section ) {
			$found[ $section ] = true;
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$found = array_merge( $found, kungfu_2026_character_content_fact_groups( $block['innerBlocks'] ) );
		}
	}
	return $found;
}

/** Use content-authored tables when present, with metadata tables as a fallback. */
function kungfu_2026_the_character_facts() {
	$groups = array_diff_key(
		kungfu_2026_character_fact_groups(),
		kungfu_2026_character_content_fact_groups( parse_blocks( get_post_field( 'post_content', get_the_ID() ) ) )
	);
	if ( empty( $groups ) ) {
		return;
	}
	echo '<div class="character-entry__facts">';
	foreach ( $groups as $group ) {
		echo '<table class="character-facts"><caption>' . esc_html( $group['title'] ) . '</caption><tbody>';
		foreach ( $group['fields'] as $key => $label ) {
			$value = get_post_meta( get_the_ID(), '_akw_character_' . $key, true );
			if ( in_array( $key, array( 'height', 'weight' ), true ) ) {
				$value = kungfu_2026_character_measurement( $value, 'height' === $key ? 'cm' : 'lb' );
			}
			if ( 'character_type' === $key ) {
				$value = kungfu_2026_get_character_document( get_the_ID() )['profile']['character_type'];
			}
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( '' !== $value ? $value : __( 'Unknown', 'kungfu_2026' ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}
