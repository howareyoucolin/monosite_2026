<?php
/** Structured character tools for the existing authenticated MCP connection. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Generate discovery from the same field definitions as the admin form. */
function kungfu_2026_mcp_character_json_schema( $fields = null ) {
	$fields = null === $fields ? kungfu_2026_character_schema() : $fields;
	$properties = array();
	foreach ( $fields as $key => $field ) {
		if ( 'object' === $field['type'] ) {
			$value = kungfu_2026_mcp_character_json_schema( $field['fields'] );
		} elseif ( 'repeater' === $field['type'] ) {
			$value = array( 'type' => 'array', 'maxItems' => 100, 'items' => kungfu_2026_mcp_character_json_schema( $field['fields'] ) );
			if ( isset( $field['min_items'] ) ) { $value['minItems'] = $field['min_items']; }
			if ( 'power' === $key ) {
				$value = array( 'anyOf' => array( $value, kungfu_2026_mcp_character_json_schema( kungfu_2026_character_power_ratings() ) ) );
			}
		} elseif ( in_array( $field['type'], array( 'lines', 'gallery' ), true ) ) {
			$value = array( 'type' => 'array', 'maxItems' => 100, 'items' => array( 'type' => 'string' ) );
		} elseif ( 'select' === $field['type'] ) {
			$value = array( 'type' => 'string', 'enum' => $field['options'], 'default' => $field['default'] );
		} else {
			$value = array( 'type' => array( 'string', 'number' ) );
		}
		$value['description'] = $field['label'] . ( in_array( $field['type'], array( 'url', 'image', 'gallery' ), true ) ? '; use full HTTP(S) URLs or ? for unknowns.' : '; use ? for unknown facts. Prose is plain text.' );
		if ( 'select' === $field['type'] ) {
			$value['description'] = $field['label'] . '; choose ' . implode( ' or ', $field['options'] ) . '.';
		}
		if ( 'power' === $key ) {
			$value['description'] = 'One or more named power states, with separate ratings, fighting style, signature technique, and activation/description. Legacy single-rating objects are accepted and converted to one Base State. Preserve every state on full-profile updates.';
		}
		if ( isset( $field['unit'] ) ) {
			$value['description'] = $field['label'] . '; enter the number without a unit suffix.';
		}
		$properties[ $key ] = $value;
	}
	if ( isset( $properties['name'] ) ) {
		$properties['name']['type'] = 'string';
		$properties['name']['minLength'] = 1;
		$properties['name']['maxLength'] = 200;
	}
	$result = array( 'type' => 'object', 'properties' => $properties, 'additionalProperties' => false );
	if ( isset( $properties['name'] ) ) {
		$result['required'] = array( 'name' );
	}
	return $result;
}

function kungfu_2026_mcp_character_tools() {
	$security = array( array( 'type' => 'noauth' ) );
	$id = array( 'type' => 'integer', 'minimum' => 1, 'description' => 'Exact character post ID; use search_posts with post_type character to find it.' );
	$tools = array(
		array(
			'name' => 'get_character_schema',
			'description' => 'Read the structured character JSON schema shared by the admin form and public wiki. Includes all profile facts, power ratings, appearance, personality, abilities, weapons, equipment, history, relationships, and references. No writes.',
			'inputSchema' => array( 'type' => 'object', 'properties' => new stdClass(), 'additionalProperties' => false ),
			'annotations' => array( 'readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false ),
			'securitySchemes' => $security,
		),
		array(
			'name' => 'get_character_for_editing',
			'description' => 'Read the complete editable character profile, publication status, slug, excerpt, previous body content, layout choice, and profile_revision. Must be called before update_character. Only characters editable by the connected WordPress user are returned.',
			'inputSchema' => array( 'type' => 'object', 'properties' => array( 'character_id' => $id ), 'required' => array( 'character_id' ), 'additionalProperties' => false ),
			'annotations' => array( 'readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false ),
			'securitySchemes' => $security,
		),
	);
	foreach ( array( 'add_character', 'update_character' ) as $name ) {
		$properties = array(
			'profile' => kungfu_2026_mcp_character_json_schema(),
			'status' => array( 'type' => 'string', 'enum' => array( 'draft', 'pending', 'publish', 'private' ), 'description' => 'WordPress publication status, distinct from the fictional status in profile.profile.status. Creation defaults to draft; updates preserve the current status when omitted. Trash/deletion is forbidden.' ),
			'slug' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 200, 'description' => 'URL slug. Defaults to the name for creation; preserved on updates unless supplied.' ),
			'excerpt' => array( 'type' => 'string', 'maxLength' => 10000 ),
			'structured_layout' => array( 'type' => 'boolean', 'description' => 'Use the shared wiki layout. Defaults to true on creation; updates preserve the existing choice unless supplied. Previous body content is always retained.' ),
			'dry_run' => array( 'type' => 'boolean', 'default' => true, 'description' => 'Preview without saving by default. Apply with false after the shared write confirmation.' ),
		);
		$properties['profile']['description'] = 'Complete profile document in the admin import format. name is the WordPress title. This replaces the structured document; include all facts to retain. Missing fields receive empty defaults, displayed as ?.';
		$required = array( 'profile' );
		if ( 'update_character' === $name ) {
			$properties['character_id'] = $id;
			$properties['profile_revision'] = array( 'type' => 'string', 'pattern' => '^[a-f0-9]{64}$', 'description' => 'Exact fingerprint from get_character_for_editing. Reread after every write or conflict.' );
			$required = array( 'character_id', 'profile_revision' );
		}
		$tools[] = array(
			'name' => $name,
			'description' => ( 'add_character' === $name ? 'Create a character using structured JSON, not a chapter post. Defaults to draft and preview-only. A duplicate slug is rejected; use the existing character ID to update. ' : 'Update a character’s structured JSON, name, slug, excerpt, publication status, or layout. Omitted arguments are preserved; a supplied profile replaces the complete structured document. Requires a fresh profile_revision. Saves a restorable pre-edit revision. ' ) . 'Deletion and trashing are unavailable. ' . kungfu_2026_mcp_write_confirmation_instructions(),
			'inputSchema' => array( 'type' => 'object', 'properties' => $properties, 'required' => $required, 'additionalProperties' => false ),
			'annotations' => array( 'readOnlyHint' => false, 'destructiveHint' => 'update_character' === $name, 'idempotentHint' => false, 'openWorldHint' => false ),
			'securitySchemes' => $security,
		);
	}
	return $tools;
}

/** Snapshot uses the shared fingerprint so body edits and form edits conflict. */
function kungfu_2026_mcp_character_snapshot( $post ) {
	$profile = kungfu_2026_get_character_document( $post->ID );
	$profile['name'] = $post->post_title;
	return array(
		'character_id' => (int) $post->ID, 'title' => $post->post_title,
		'post_type' => $post->post_type, 'status' => $post->post_status,
		'slug' => $post->post_name, 'excerpt' => $post->post_excerpt,
		'url' => get_permalink( $post->ID ),
		'structured_layout' => '1' === get_post_meta( $post->ID, '_akw_character_structured', true ),
		'profile' => $profile, 'profile_revision' => kungfu_2026_mcp_edit_revision( $post ),
		'legacy_content' => $post->post_content,
		'guidance' => 'Edit profile fields using update_character, not body-content tools. Include all existing profile fields when replacing the document. Legacy body content is preserved. No deletion/trash operations are allowed.',
	);
}

function kungfu_2026_mcp_get_character( $args ) {
	if ( array_diff( array_keys( $args ), array( 'character_id' ) ) || ! isset( $args['character_id'] ) || ! is_int( $args['character_id'] ) || $args['character_id'] < 1 ) {
		return kungfu_2026_mcp_tool_error( 'Provide a positive integer character_id; unknown arguments are rejected.' );
	}
	clean_post_cache( $args['character_id'] );
	$post = get_post( $args['character_id'] );
	if ( ! $post || AKW_CHARACTER !== $post->post_type || in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) || ! current_user_can( 'edit_post', $post->ID ) ) {
		return kungfu_2026_mcp_tool_error( 'Character not found or the connected user cannot edit it.' );
	}
	return kungfu_2026_mcp_json_result( kungfu_2026_mcp_character_snapshot( $post ) );
}

/** Row and metadata locks keep preview fingerprints and the write consistent. */
function kungfu_2026_mcp_write_character( $args, $create = false ) {
	global $wpdb;
	$id = 0;
	$revision_id = null;
	$transaction = false;
	$allowed = array( 'profile', 'status', 'slug', 'excerpt', 'structured_layout', 'dry_run' );
	if ( ! $create ) {
		$allowed = array_merge( $allowed, array( 'character_id', 'profile_revision' ) );
	}
	try {
		if ( array_diff( array_keys( $args ), $allowed ) ) {
			throw new RuntimeException( 'Unknown arguments are rejected. Deletion, trashing, changing post type, and arbitrary metadata writes are forbidden.' );
		}
		foreach ( array( 'dry_run', 'structured_layout' ) as $key ) {
			if ( array_key_exists( $key, $args ) && ! is_bool( $args[ $key ] ) ) {
				throw new RuntimeException( $key . ' must be a boolean.' );
			}
		}
		if ( array_key_exists( 'status', $args ) && ! in_array( $args['status'], array( 'draft', 'pending', 'publish', 'private' ), true ) ) {
			throw new RuntimeException( 'Status must be draft, pending, publish, or private. Trashing/deletion is forbidden.' );
		}
		$dry_run = $args['dry_run'] ?? true;
		if ( ! $create && ( ! isset( $args['character_id'], $args['profile_revision'] ) || ! is_int( $args['character_id'] ) || $args['character_id'] < 1 || ! is_string( $args['profile_revision'] ) || ! preg_match( '/^[a-f0-9]{64}$/D', $args['profile_revision'] ) ) ) {
			throw new RuntimeException( 'Read first, then provide character_id and the exact profile_revision.' );
		}
		if ( $create && ! current_user_can( get_post_type_object( AKW_CHARACTER )->cap->create_posts ) ) {
			throw new RuntimeException( 'The connected user cannot manage characters.' );
		}
		if ( ! $dry_run ) {
			foreach ( array( $wpdb->posts, $wpdb->postmeta ) as $table ) {
				$engine = $wpdb->get_var( $wpdb->prepare( 'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s', $table ) );
				if ( 'INNODB' !== strtoupper( (string) $engine ) ) {
					throw new RuntimeException( 'Safe character writes require InnoDB posts and postmeta storage.' );
				}
			}
			if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
				throw new RuntimeException( 'Could not start a safe character write.' );
			}
			$transaction = true;
		}
		$post = null;
		$before = null;
		if ( ! $create ) {
			$id = $args['character_id'];
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE ID = %d" . ( $dry_run ? '' : ' FOR UPDATE' ), $id ) );
			if ( ! $row || AKW_CHARACTER !== $row->post_type || in_array( $row->post_status, array( 'trash', 'auto-draft' ), true ) ) {
				throw new RuntimeException( 'A valid, non-trashed character ID is required.' );
			}
			if ( ! $dry_run ) {
				$wpdb->get_results( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id = %d FOR UPDATE", $id ) );
			}
			clean_post_cache( $id );
			$post = new WP_Post( $row );
			if ( ! current_user_can( 'edit_post', $id ) ) {
				throw new RuntimeException( 'The connected user cannot edit this character.' );
			}
			$before = kungfu_2026_mcp_character_snapshot( $post );
			if ( ! hash_equals( $before['profile_revision'], $args['profile_revision'] ) ) {
				throw new RuntimeException( 'Revision conflict: reread get_character_for_editing and preview the revised edit.' );
			}
			if ( ! array_intersect( array_keys( $args ), array( 'profile', 'status', 'slug', 'excerpt', 'structured_layout' ) ) ) {
				throw new RuntimeException( 'Supply at least one profile, status, slug, excerpt, or layout change.' );
			}
		}
		if ( array_key_exists( 'profile', $args ) ) {
			$document = kungfu_2026_normalize_character( $args['profile'] );
			if ( is_wp_error( $document ) ) {
				throw new RuntimeException( $document->get_error_message() );
			}
			if ( ! is_string( $args['profile']->name ?? null ) || '' === $document['name'] || kungfu_2026_mcp_length( $document['name'] ) > 200 ) {
				throw new RuntimeException( 'profile.name must be a nonempty string of at most 200 characters.' );
			}
			$json = wp_json_encode( $document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			if ( false === $json || strlen( $json ) > 200000 ) {
				throw new RuntimeException( 'Profile exceeds the 200 KB MCP document limit.' );
			}
		} elseif ( $create ) {
			throw new RuntimeException( 'A complete profile JSON object is required to create a character.' );
		} else {
			$document = $before['profile'];
		}
		$status = $args['status'] ?? ( $create ? 'draft' : $post->post_status );
		if ( in_array( $status, array( 'publish', 'private', 'future' ), true ) && ! current_user_can( get_post_type_object( AKW_CHARACTER )->cap->publish_posts ) ) {
			throw new RuntimeException( 'The connected user cannot publish characters.' );
		}
		$slug = $args['slug'] ?? ( $create ? sanitize_title( $document['name'] ) : $post->post_name );
		if ( ! is_string( $slug ) || ( '' === sanitize_title( $slug ) && ( $create || array_key_exists( 'slug', $args ) ) ) || kungfu_2026_mcp_length( $slug ) > 200 ) {
			throw new RuntimeException( 'Slug must contain 1 to 200 characters and produce a nonempty URL slug.' );
		}
		$slug = sanitize_title( $slug );
		$duplicate = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_name = %s AND ID <> %d LIMIT 1" . ( $dry_run ? '' : ' FOR UPDATE' ), AKW_CHARACTER, $slug, $id ) );
		if ( '' !== $slug && $duplicate ) {
			throw new RuntimeException( 'That character slug already exists (ID ' . (int) $duplicate . '). Read/update it or choose a different slug.' );
		}
		$excerpt = $args['excerpt'] ?? ( $create ? '' : $post->post_excerpt );
		if ( ! is_string( $excerpt ) || kungfu_2026_mcp_length( $excerpt ) > 10000 || wp_kses_post( $excerpt ) !== $excerpt ) {
			throw new RuntimeException( 'Excerpt must be safe text/HTML of at most 10,000 characters.' );
		}
		$layout = $args['structured_layout'] ?? ( $create ? true : $before['structured_layout'] );
		$after = array( 'profile' => $document, 'status' => $status, 'slug' => $slug, 'excerpt' => $excerpt, 'structured_layout' => $layout );
		if ( ! $dry_run ) {
			if ( $post && ! wp_revisions_enabled( $post ) ) {
				throw new RuntimeException( 'Revisions must be enabled before updating a character.' );
			}
			$old_meta = array();
			if ( $post ) {
				foreach ( wp_post_revision_meta_keys( AKW_CHARACTER ) as $key ) {
					$old_meta[ $key ] = get_post_meta( $id, $key, false );
				}
			}
			$write = array( 'post_title' => $document['name'], 'post_status' => $status, 'post_name' => $slug, 'post_excerpt' => $excerpt );
			if ( $post ) {
				$write['ID'] = $id;
			} else {
				$write['post_type'] = AKW_CHARACTER;
				$write['post_author'] = get_current_user_id();
				$write['post_content'] = '';
			}
			$result = $post ? wp_update_post( wp_slash( $write ), true ) : wp_insert_post( wp_slash( $write ), true );
			if ( is_wp_error( $result ) || ! $result ) {
				throw new RuntimeException( 'WordPress could not save the character. No changes were applied.' );
			}
			$id = (int) $result;
			if ( array_key_exists( 'profile', $args ) ) {
				update_post_meta( $id, '_akw_character_document', wp_slash( $json ) );
			}
			update_post_meta( $id, '_akw_character_structured', $layout ? '1' : '0' );
			clean_post_cache( $id );
			$saved = get_post( $id );
			if ( ! $saved || $saved->post_type !== AKW_CHARACTER || $saved->post_title !== $write['post_title'] || $saved->post_status !== $status || $saved->post_name !== $slug || $saved->post_excerpt !== $excerpt || $saved->post_content !== ( $post ? $post->post_content : '' ) || ( array_key_exists( 'profile', $args ) && get_post_meta( $id, '_akw_character_document', true ) !== $json ) || get_post_meta( $id, '_akw_character_structured', true ) !== ( $layout ? '1' : '0' ) ) {
				throw new RuntimeException( 'WordPress filters changed the requested character data. Database write rolled back.' );
			}
			wp_save_post_revision( $id );
			if ( $post ) {
				// Save after normal pruning, then attach the actual PRE-edit metadata.
				$revision_id = _wp_put_post_revision( $post );
				if ( is_wp_error( $revision_id ) || ! $revision_id ) {
					throw new RuntimeException( 'Could not save a restorable pre-edit revision.' );
				}
				foreach ( $old_meta as $key => $values ) {
					delete_metadata( 'post', $revision_id, $key );
					foreach ( $values as $value ) {
						add_metadata( 'post', $revision_id, $key, wp_slash( $value ) );
					}
					if ( get_post_meta( $revision_id, $key, false ) !== $values ) {
						throw new RuntimeException( 'Could not preserve the pre-edit profile metadata.' );
					}
				}
				$backup = get_post( $revision_id );
				if ( ! $backup || $backup->post_title !== $post->post_title || $backup->post_content !== $post->post_content || $backup->post_excerpt !== $post->post_excerpt ) {
					throw new RuntimeException( 'Could not preserve the pre-edit character revision.' );
				}
			}
			if ( false === $wpdb->query( 'COMMIT' ) ) {
				throw new RuntimeException( 'Database commit failed.' );
			}
			$transaction = false;
			clean_post_cache( $id );
		}
		return kungfu_2026_mcp_json_result( array(
			'character_id' => $id ?: null, 'dry_run' => $dry_run, 'applied' => ! $dry_run,
			'message' => $dry_run ? 'Preview only; no character or revision was written.' : ( $create ? 'Character created.' : 'Character updated; previous body content retained.' ),
			'change' => array( 'before' => $before, 'after' => $after ),
			'character' => ! $dry_run ? kungfu_2026_mcp_character_snapshot( get_post( $id ) ) : null,
			'profile_revision' => $dry_run ? ( $before['profile_revision'] ?? null ) : kungfu_2026_mcp_edit_revision( get_post( $id ) ),
			'restore_revision_id' => $revision_id,
			'restore_url' => $revision_id ? admin_url( 'revision.php?revision=' . $revision_id ) : null,
		) );
	} catch ( Throwable $error ) {
		if ( $transaction ) {
			$wpdb->query( 'ROLLBACK' );
			if ( $id ) { clean_post_cache( $id ); }
			if ( is_int( $revision_id ) ) { clean_post_cache( $revision_id ); }
		}
		return kungfu_2026_mcp_tool_error( $error->getMessage() );
	}
}
