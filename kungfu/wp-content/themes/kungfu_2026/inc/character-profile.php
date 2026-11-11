<?php
/** Structured character profiles: one schema for forms, JSON, and public pages. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The same attributes are compared across every named power state. */
function kungfu_2026_character_power_ratings() {
	return array(
		'overall_rank' => array( 'label' => 'Overall rank', 'type' => 'text' ),
		'strength' => array( 'label' => 'Strength', 'type' => 'text' ),
		'agility' => array( 'label' => 'Agility', 'type' => 'text' ),
		'wisdom' => array( 'label' => 'Wisdom', 'type' => 'text' ),
		'skills' => array( 'label' => 'Skills', 'type' => 'text' ),
	);
}

/** Field types also describe the JSON shape: lines/gallery are string arrays. */
function kungfu_2026_character_schema() {
	return array(
		'name' => array( 'label' => 'Name', 'type' => 'text' ),
		'nicknames' => array( 'label' => 'Nicknames', 'type' => 'lines' ),
		'overview' => array( 'label' => 'Overview', 'type' => 'textarea' ),
		'profile' => array( 'label' => 'Profile', 'type' => 'object', 'fields' => array(
			'character_type' => array( 'label' => 'Character type', 'type' => 'select', 'options' => array( 'Main Character', 'Side Character' ), 'default' => 'Main Character' ),
			'height' => array( 'label' => 'Height (cm)', 'type' => 'text', 'inputmode' => 'decimal', 'unit' => 'cm' ),
			'weight' => array( 'label' => 'Weight (lb)', 'type' => 'text', 'inputmode' => 'decimal', 'unit' => 'lb' ),
			'date_of_birth' => array( 'label' => 'Date of birth', 'type' => 'text' ),
			'handsomeness' => array( 'label' => 'Handsomeness', 'type' => 'text' ),
			'occupation' => array( 'label' => 'Occupation', 'type' => 'text' ),
			'affiliation' => array( 'label' => 'Affiliation', 'type' => 'lines' ),
			'base_of_operations' => array( 'label' => 'Base of operations', 'type' => 'lines' ),
			'status' => array( 'label' => 'Status', 'type' => 'text' ),
		) ),
		'power' => array(
			'label' => 'Power states', 'type' => 'repeater', 'min_items' => 1,
			'default' => array( (object) array( 'name' => 'Base State' ) ),
			'add_label' => 'Add power state', 'remove_label' => 'Remove state', 'entry_label' => 'Power state',
			'fields' => array_merge(
				array( 'name' => array( 'label' => 'State name', 'type' => 'text', 'default' => 'Base State' ) ),
				kungfu_2026_character_power_ratings(),
				array(
					'fighting_style' => array( 'label' => 'Fighting style', 'type' => 'text' ),
					'signature_technique' => array( 'label' => 'Signature technique', 'type' => 'text' ),
					'description' => array( 'label' => 'Description / activation', 'type' => 'textarea' ),
				)
			),
		),
		'appearance' => array( 'label' => 'Appearance', 'type' => 'object', 'fields' => array(
			'description' => array( 'label' => 'Description', 'type' => 'textarea' ),
			'portrait' => array( 'label' => 'Portrait', 'type' => 'image' ),
			'gallery' => array( 'label' => 'Gallery', 'type' => 'gallery' ),
		) ),
		'personality' => array( 'label' => 'Personality', 'type' => 'object', 'fields' => array(
			'traits' => array( 'label' => 'Traits', 'type' => 'lines' ),
			'description' => array( 'label' => 'Description', 'type' => 'textarea' ),
			'motivations' => array( 'label' => 'Motivations', 'type' => 'lines' ),
		) ),
		'abilities' => array( 'label' => 'Skills & abilities', 'type' => 'repeater', 'fields' => array(
			'name' => array( 'label' => 'Name', 'type' => 'text' ),
			'description' => array( 'label' => 'Description', 'type' => 'textarea' ),
			'limitations' => array( 'label' => 'Limitations', 'type' => 'textarea' ),
		) ),
		'weapons' => array( 'label' => 'Weapons', 'type' => 'repeater', 'fields' => array(
			'name' => array( 'label' => 'Name', 'type' => 'text' ),
			'description' => array( 'label' => 'Description', 'type' => 'textarea' ),
		) ),
		'equipment' => array( 'label' => 'Equipment', 'type' => 'repeater', 'fields' => array(
			'name' => array( 'label' => 'Name', 'type' => 'text' ),
			'description' => array( 'label' => 'Description', 'type' => 'textarea' ),
		) ),
		'background' => array( 'label' => 'Background', 'type' => 'repeater', 'fields' => array(
			'title' => array( 'label' => 'Title', 'type' => 'text' ),
			'description' => array( 'label' => 'Description', 'type' => 'textarea' ),
		) ),
		'relationships' => array( 'label' => 'Relationships', 'type' => 'repeater', 'fields' => array(
			'name' => array( 'label' => 'Character name', 'type' => 'text' ),
			'type' => array( 'label' => 'Relationship', 'type' => 'text' ),
			'description' => array( 'label' => 'Description', 'type' => 'textarea' ),
			'url' => array( 'label' => 'Character page URL', 'type' => 'url' ),
		) ),
		'references' => array( 'label' => 'References', 'type' => 'repeater', 'fields' => array(
			'title' => array( 'label' => 'Chapter or source title', 'type' => 'text' ),
			'url' => array( 'label' => 'Source URL', 'type' => 'url' ),
		) ),
	);
}

/** Normalize and validate imports before touching any stored data. */
function kungfu_2026_normalize_character( $input, $schema = null, $path = 'profile' ) {
	$schema = null === $schema ? kungfu_2026_character_schema() : $schema;
	if ( ! is_object( $input ) ) {
		return new WP_Error( 'character_shape', $path . ' must be a JSON object.' );
	}
	// Upgrade the old single-rating object in memory, preserving every rating.
	if ( 'profile' === $path && isset( $schema['power'] ) && isset( $input->power ) && is_object( $input->power ) ) {
		$input = clone $input;
		$legacy = get_object_vars( $input->power );
		if ( array_diff( array_keys( $legacy ), array_keys( kungfu_2026_character_power_ratings() ) ) ) {
			return new WP_Error( 'character_power', 'power must be an array of named states, or the legacy rating object.' );
		}
		$input->power = array( (object) array_merge( array( 'name' => 'Base State' ), $legacy ) );
	}
	// Older saved profiles/imports may include the retired summary field.
	// Ignore it without invalidating the rest of the character document.
	if ( 'profile.profile' === $path && property_exists( $input, 'related_to' ) ) {
		$input = clone $input;
		unset( $input->related_to );
	}
	foreach ( get_object_vars( $input ) as $key => $value ) {
		if ( ! array_key_exists( $key, $schema ) ) {
			return new WP_Error( 'character_field', 'Unknown field: ' . $path . '.' . $key );
		}
	}
	$result = array();
	foreach ( $schema as $key => $field ) {
		$type  = $field['type'];
		$value = property_exists( $input, $key ) ? $input->$key : ( $field['default'] ?? ( 'object' === $type ? new stdClass() : ( in_array( $type, array( 'repeater', 'lines', 'gallery' ), true ) ? array() : '' ) ) );
		$label = $path . '.' . $key;
		if ( 'select' === $type ) {
			if ( ! is_string( $value ) || ! in_array( $value, $field['options'], true ) ) {
				return new WP_Error( 'character_choice', $label . ' must be one of: ' . implode( ', ', $field['options'] ) . '.' );
			}
		} elseif ( 'object' === $type ) {
			$value = kungfu_2026_normalize_character( $value, $field['fields'], $label );
		} elseif ( in_array( $type, array( 'repeater', 'lines', 'gallery' ), true ) ) {
			if ( ! is_array( $value ) || count( $value ) > 100 || count( $value ) < ( $field['min_items'] ?? 0 ) ) {
				return new WP_Error( 'character_list', $label . ' must be an array with ' . ( $field['min_items'] ?? 0 ) . ' to 100 entries.' );
			}
			foreach ( $value as $index => $entry ) {
				if ( 'repeater' === $type ) {
					$entry = kungfu_2026_normalize_character( $entry, $field['fields'], $label . '[' . $index . ']' );
				} else {
					$entry = kungfu_2026_character_scalar( $entry, 'gallery' === $type ? 'url' : 'text', $label );
				}
				if ( is_wp_error( $entry ) ) {
					return $entry;
				}
				$value[ $index ] = $entry;
			}
			if ( 'profile' === $path && 'power' === $key ) {
				$names = array();
				foreach ( $value as $state ) {
					$name = strtolower( trim( $state['name'] ) );
					if ( '' === $name || in_array( $name, $names, true ) ) {
						return new WP_Error( 'character_state_name', 'Each power state needs a nonempty, unique name.' );
					}
					$names[] = $name;
				}
			}
		} else {
			$value = kungfu_2026_character_scalar( $value, $type, $label );
			if ( ! is_wp_error( $value ) && isset( $field['unit'] ) ) {
				$value = kungfu_2026_character_measurement( $value, $field['unit'] );
			}
		}
		if ( is_wp_error( $value ) ) {
			return $value;
		}
		$result[ $key ] = $value;
	}
	return $result;
}

/** Remove a matching optional unit from older inputs; numbers are already cm/lb. */
function kungfu_2026_character_measurement( $value, $unit ) {
	$pattern = 'cm' === $unit ? '/^([0-9]+(?:\.[0-9]+)?)\s*cm$/i' : '/^([0-9]+(?:\.[0-9]+)?)\s*lbs?$/i';
	return preg_match( $pattern, $value, $match ) ? $match[1] : $value;
}

/** All prose is plain text; links and image URLs must use HTTP(S). */
function kungfu_2026_character_scalar( $value, $type, $path ) {
	if ( ! is_string( $value ) && ! is_int( $value ) && ! is_float( $value ) ) {
		return new WP_Error( 'character_text', $path . ' must be text or a number. Use ? for unknown values.' );
	}
	$value = trim( (string) $value );
	if ( in_array( $type, array( 'url', 'image' ), true ) && '' !== $value && '?' !== $value ) {
		if ( ! preg_match( '#^https?://#i', $value ) || ! filter_var( $value, FILTER_VALIDATE_URL ) || ! wp_parse_url( $value, PHP_URL_HOST ) || wp_parse_url( $value, PHP_URL_USER ) || wp_parse_url( $value, PHP_URL_PASS ) ) {
			return new WP_Error( 'character_url', $path . ' must be a full http:// or https:// URL, or ?.' );
		}
		return esc_url_raw( $value, array( 'http', 'https' ) );
	}
	return 'textarea' === $type ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
}

/** Return a full form document, seeding older custom fields without changing them. */
function kungfu_2026_get_character_document( $post_id ) {
	$raw  = get_post_meta( $post_id, '_akw_character_document', true );
	$data = '' !== $raw ? kungfu_2026_normalize_character( json_decode( $raw ) ) : null;
	if ( is_array( $data ) ) {
		return $data;
	}
	$data = kungfu_2026_normalize_character( new stdClass() );
	$data['name'] = get_the_title( $post_id );
	$map = array( 'dob' => 'date_of_birth' );
	foreach ( kungfu_2026_character_fact_groups()['profile']['fields'] as $key => $label ) {
		$value = (string) get_post_meta( $post_id, '_akw_character_' . $key, true );
		if ( 'character_type' === $key && ! in_array( $value, array( 'Main Character', 'Side Character' ), true ) ) {
			continue;
		}
		if ( 'nicknames' === $key ) {
			$data['nicknames'] = '' !== $value ? array( $value ) : array();
		} elseif ( 'affiliation' === $key ) {
			$data['profile']['affiliation'] = '' !== $value ? array( $value ) : array();
		} else {
			$target = $map[ $key ] ?? $key;
			$data['profile'][ $target ] = in_array( $key, array( 'height', 'weight' ), true ) ? kungfu_2026_character_measurement( $value, 'height' === $key ? 'cm' : 'lb' ) : $value;
		}
	}
	foreach ( array( 'power_rank' => 'overall_rank', 'strength' => 'strength', 'agility' => 'agility', 'wisdom' => 'wisdom', 'skill' => 'skills' ) as $old => $key ) {
		$data['power'][0][ $key ] = (string) get_post_meta( $post_id, '_akw_character_' . $old, true );
	}
	return $data;
}

/** Use WordPress's familiar title, publish controls, portrait, and a custom form. */
function kungfu_2026_character_classic_editor( $enabled, $post_type ) {
	return AKW_CHARACTER === $post_type ? false : $enabled;
}
add_filter( 'use_block_editor_for_post_type', 'kungfu_2026_character_classic_editor', 10, 2 );

function kungfu_2026_character_document_meta() {
	register_post_meta( AKW_CHARACTER, '_akw_character_document', array(
		'type' => 'string', 'single' => true, 'show_in_rest' => false, 'revisions_enabled' => true,
		'auth_callback' => function ( $allowed, $key, $post_id ) { return current_user_can( 'edit_post', $post_id ); },
	) );
	register_post_meta( AKW_CHARACTER, '_akw_character_structured', array(
		'type' => 'string', 'single' => true, 'show_in_rest' => false, 'revisions_enabled' => true,
		'auth_callback' => function ( $allowed, $key, $post_id ) { return current_user_can( 'edit_post', $post_id ); },
	) );
}
add_action( 'init', 'kungfu_2026_character_document_meta', 20 );

function kungfu_2026_character_editor_assets() {
	$screen = get_current_screen();
	if ( ! $screen || AKW_CHARACTER !== $screen->post_type || 'post' !== $screen->base ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'akw-character-editor', get_theme_file_uri( 'css/character-editor.css' ), array(), (string) filemtime( __DIR__ . '/../css/character-editor.css' ) );
	wp_enqueue_script( 'akw-character-editor', get_theme_file_uri( 'js/character-editor.js' ), array(), (string) filemtime( __DIR__ . '/../js/character-editor.js' ), true );
	wp_localize_script( 'akw-character-editor', 'akwCharacterSchema', kungfu_2026_character_schema() );
}
add_action( 'admin_enqueue_scripts', 'kungfu_2026_character_editor_assets' );

function kungfu_2026_character_document_editor( $post ) {
	if ( AKW_CHARACTER !== $post->post_type ) {
		return;
	}
	$data    = kungfu_2026_get_character_document( $post->ID );
	$enabled = '1' === get_post_meta( $post->ID, '_akw_character_structured', true ) || 'auto-draft' === $post->post_status;
	wp_nonce_field( 'akw_save_character_document', 'akw_character_document_nonce' );
	?>
	<div id="akw-character-editor" class="postbox">
		<h2>Character profile</h2>
		<div class="akw-character-editor__inner">
			<label class="akw-character-editor__toggle"><input type="checkbox" name="akw_character_structured" value="1" <?php checked( $enabled ); ?>> Use the structured profile layout</label>
			<p class="description">Fill in the form or import a complete JSON profile. Use ? for unknown facts. Enter height in cm and weight in lb as numbers only. Save with the WordPress Update or Publish button.</p>
			<p class="description">When enabled, this profile supplies the complete page. Previous page content is preserved below and can be restored by unchecking this option.</p>
			<div id="akw-character-fields"></div>
			<label id="akw-character-json-label" for="akw-character-document">Profile JSON</label>
			<textarea id="akw-character-document" name="akw_character_document" rows="20" class="widefat code"><?php echo esc_textarea( wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ); ?></textarea>
			<details id="akw-character-transfer" hidden>
				<summary>Import / Export JSON</summary>
				<p>Import replaces the form values, including the name. Review the form, enable the structured layout, then save. Existing page content is preserved.</p>
				<label for="akw-character-transfer-json">Paste a complete character profile</label>
				<textarea id="akw-character-transfer-json" rows="12" class="widefat code" spellcheck="false"></textarea>
				<div class="akw-character-actions">
					<button type="button" class="button button-primary" data-character-action="import">Import into form</button>
					<button type="button" class="button" data-character-action="export">Export JSON</button>
					<button type="button" class="button" data-character-action="copy">Copy JSON</button>
					<button type="button" class="button" data-character-action="download">Download JSON</button>
				</div>
				<p id="akw-character-message" role="status" aria-live="polite"></p>
			</details>
		</div>
	</div>
	<?php
}
add_action( 'edit_form_after_title', 'kungfu_2026_character_document_editor' );

/** Validate again on the server; failed imports never replace a saved profile. */
function kungfu_2026_save_character_document( $post_id ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['akw_character_document_nonce'], $_POST['akw_character_document'] ) || ! is_string( $_POST['akw_character_document_nonce'] ) || ! is_string( $_POST['akw_character_document'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['akw_character_document_nonce'] ) ), 'akw_save_character_document' ) ) {
		return;
	}
	$raw  = wp_unslash( $_POST['akw_character_document'] );
	$data = strlen( $raw ) <= 500000 ? kungfu_2026_normalize_character( json_decode( $raw ) ) : new WP_Error( 'character_size', 'Profile JSON must be smaller than 500 KB.' );
	if ( is_wp_error( $data ) ) {
		set_transient( 'akw_character_error_' . get_current_user_id(), $data->get_error_message(), 60 );
		return;
	}
	// The WordPress title is authoritative when the form is saved without JavaScript.
	$data['name'] = get_the_title( $post_id );
	update_post_meta( $post_id, '_akw_character_document', wp_slash( wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) );
	update_post_meta( $post_id, '_akw_character_structured', isset( $_POST['akw_character_structured'] ) && '1' === $_POST['akw_character_structured'] ? '1' : '0' );
}
add_action( 'save_post_' . AKW_CHARACTER, 'kungfu_2026_save_character_document' );

function kungfu_2026_character_document_notice() {
	$screen = get_current_screen();
	if ( ! $screen || AKW_CHARACTER !== $screen->post_type ) {
		return;
	}
	$key = 'akw_character_error_' . get_current_user_id();
	$error = get_transient( $key );
	if ( $error ) {
		delete_transient( $key );
		echo '<div class="notice notice-error"><p>' . esc_html( 'Character profile was not saved: ' . $error . ' Your previous profile is unchanged.' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'kungfu_2026_character_document_notice' );

/** Plain-text prose with paragraph breaks, escaped before any markup is added. */
function kungfu_2026_character_prose( $text ) {
	echo wpautop( esc_html( '' !== trim( $text ) ? $text : '?' ) );
}

/** Readable string-list value for a fact table. */
function kungfu_2026_character_fact_value( $value ) {
	if ( is_array( $value ) ) {
		$value = implode( '; ', array_filter( $value, 'strlen' ) );
	}
	return '' !== trim( $value ) ? $value : '?';
}
