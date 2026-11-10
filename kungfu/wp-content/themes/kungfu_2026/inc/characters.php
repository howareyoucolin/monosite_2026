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

/** Register the wiki and an editable starting outline for new entries. */
function kungfu_2026_register_characters() {
	$sections = array(
		'overview'     => array( __( 'Overview', 'kungfu_2026' ), __( 'Aliases, role, affiliations, and a short introduction…', 'kungfu_2026' ) ),
		'appearance'   => array( __( 'Appearance', 'kungfu_2026' ), __( 'Face, build, hair, clothing, and distinguishing features. Add reference images or a gallery here…', 'kungfu_2026' ) ),
		'skills'       => array( __( 'Skills & abilities', 'kungfu_2026' ), __( 'Fighting styles, techniques, strengths, limits, and weaknesses…', 'kungfu_2026' ) ),
		'equipment'    => array( __( 'Weapons & equipment', 'kungfu_2026' ), __( 'Weapons, signature items, and their properties…', 'kungfu_2026' ) ),
		'background'   => array( __( 'Personality & background', 'kungfu_2026' ), __( 'Motivations, history, and important relationships…', 'kungfu_2026' ) ),
		'references'   => array( __( 'References', 'kungfu_2026' ), __( 'Link to source chapters and visual references; include image credits and notes…', 'kungfu_2026' ) ),
	);
	$template = array();
	foreach ( $sections as $anchor => $section ) {
		$template[] = array( 'core/heading', array( 'level' => 3, 'content' => $section[0], 'anchor' => $anchor ) );
		$template[] = array( 'core/paragraph', array( 'placeholder' => $section[1] ) );
	}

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
			'template'      => $template,
			'template_lock' => false,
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

/** Keep the public directory alphabetical, including subsequent pages. */
function kungfu_2026_character_archive_order( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_post_type_archive( AKW_CHARACTER ) ) {
		$query->set( 'orderby', array( 'title' => 'ASC', 'ID' => 'ASC' ) );
	}
}
add_action( 'pre_get_posts', 'kungfu_2026_character_archive_order' );

/** Shared field definitions for the editor and public wiki tables. */
function kungfu_2026_character_fact_groups() {
	return array(
		'profile' => array(
			'title'  => __( 'Character profile', 'kungfu_2026' ),
			'fields' => array(
				'nicknames'    => __( 'Nicknames', 'kungfu_2026' ),
				'height'       => __( 'Height', 'kungfu_2026' ),
				'weight'       => __( 'Weight', 'kungfu_2026' ),
				'dob'          => __( 'Date of birth', 'kungfu_2026' ),
				'handsomeness' => __( 'Handsomeness', 'kungfu_2026' ),
				'related_to'   => __( 'Related to', 'kungfu_2026' ),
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

/** Keep structured facts editable alongside the existing story sections. */
function kungfu_2026_character_meta_boxes() {
	add_meta_box( 'akw-character-facts', __( 'Character profile & power level', 'kungfu_2026' ), 'kungfu_2026_character_facts_editor', AKW_CHARACTER, 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'kungfu_2026_character_meta_boxes' );

/** Render plain-text fields; flexible values allow unknown dates and custom ranks. */
function kungfu_2026_character_facts_editor( $post ) {
	wp_nonce_field( 'akw_save_character_facts', 'akw_character_facts_nonce' );
	echo '<p>' . esc_html__( 'Include units for height and weight. Ratings can be numbers (such as 7/10), ranks, or descriptions. Leave unknown facts blank. For relationships, include the name and relationship.', 'kungfu_2026' ) . '</p>';
	foreach ( kungfu_2026_character_fact_groups() as $group ) {
		echo '<h3>' . esc_html( $group['title'] ) . '</h3><table class="form-table" role="presentation">';
		foreach ( $group['fields'] as $key => $label ) {
			$value = get_post_meta( $post->ID, '_akw_character_' . $key, true );
			?>
			<tr>
				<th scope="row"><label for="akw-character-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
				<td><input class="widefat" type="text" id="akw-character-<?php echo esc_attr( $key ); ?>" name="akw_character_facts[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>"></td>
			</tr>
			<?php
		}
		echo '</table>';
	}
}

/** Save only known fields from an authorized character edit. */
function kungfu_2026_save_character_facts( $post_id ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['akw_character_facts_nonce'] ) || ! is_string( $_POST['akw_character_facts_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['akw_character_facts_nonce'] ) ), 'akw_save_character_facts' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['akw_character_facts'] ) || ! is_array( $_POST['akw_character_facts'] ) ) {
		return;
	}
	$facts = wp_unslash( $_POST['akw_character_facts'] );
	foreach ( kungfu_2026_character_fact_groups() as $group ) {
		foreach ( $group['fields'] as $key => $label ) {
			if ( ! array_key_exists( $key, $facts ) || ! is_string( $facts[ $key ] ) ) {
				continue;
			}
			$value = sanitize_text_field( $facts[ $key ] );
			if ( '' === $value ) {
				delete_post_meta( $post_id, '_akw_character_' . $key );
			} else {
				update_post_meta( $post_id, '_akw_character_' . $key, $value );
			}
		}
	}
}
add_action( 'save_post_' . AKW_CHARACTER, 'kungfu_2026_save_character_facts' );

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
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( '' !== $value ? $value : __( 'Unknown', 'kungfu_2026' ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}
