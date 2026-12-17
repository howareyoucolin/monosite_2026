<?php

add_action( 'init', function () {
    // Registered before the post type so /products/category/… matches ahead of the product URL rules.
    register_taxonomy( 'ecwt_product_category', array( 'ecwt_product' ), array(
        'labels' => array(
            'name'          => 'Product Categories',
            'singular_name' => 'Product Category',
        ),
        'hierarchical'      => true,
        'public'            => true,
        'show_admin_column' => true,
        'show_in_rest'      => true,
        'rewrite'           => array( 'slug' => 'products/category', 'with_front' => false, 'hierarchical' => true ),
    ) );

    register_post_type( 'ecwt_product', array(
        'labels' => array(
            'name'          => 'Products',
            'singular_name' => 'Product',
            'add_new_item'  => 'Add New Product',
            'edit_item'     => 'Edit Product',
            'all_items'     => 'All Products',
        ),
        'public'       => true,
        'show_in_rest' => true,
        'menu_icon'    => 'dashicons-products',
        'has_archive'  => true,
        'rewrite'      => array( 'slug' => 'products', 'with_front' => false ),
        'supports'     => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
    ) );
    remove_post_type_support( 'ecwt_product', 'autosave' );
} );

add_action( 'enqueue_block_editor_assets', function () {
    $screen = get_current_screen();
    if ( ! $screen || 'ecwt_product' !== $screen->post_type ) {
        return;
    }

    $script = 'ecworldtrading-product-gallery.js';
    $stylesheet = 'ecworldtrading-product-gallery.css';
    wp_enqueue_media();
    wp_enqueue_script(
        'ecwt-product-gallery',
        plugins_url( $script, __FILE__ ),
        array( 'wp-block-editor', 'wp-components', 'wp-core-data', 'wp-data', 'wp-editor', 'wp-element', 'wp-html-entities', 'wp-plugins' ),
        (string) filemtime( __DIR__ . '/' . $script ),
        true
    );
    wp_enqueue_style(
        'ecwt-product-gallery',
        plugins_url( $stylesheet, __FILE__ ),
        array(),
        (string) filemtime( __DIR__ . '/' . $stylesheet )
    );
} );

add_action( 'add_meta_boxes_ecwt_product', function () {
    add_meta_box( 'ecwt-featured', 'Homepage', function ( $product ) {
        wp_nonce_field( 'ecwt_save_featured', 'ecwt_featured_nonce' );
        ?>
        <label>
            <input type="checkbox" name="ecwt_featured" value="1" <?php checked( get_post_meta( $product->ID, 'ecwt_featured', true ), '1' ); ?>>
            Show in Featured Plants
        </label>
        <?php
    }, 'ecwt_product', 'side' );
} );

add_action( 'save_post_ecwt_product', function ( $product_id ) {
    if ( ! isset( $_POST['ecwt_featured_nonce'] )
        || ! is_string( $_POST['ecwt_featured_nonce'] )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ecwt_featured_nonce'] ) ), 'ecwt_save_featured' )
        || ! current_user_can( 'edit_post', $product_id )
        || wp_is_post_autosave( $product_id )
        || wp_is_post_revision( $product_id ) ) {
        return;
    }

    update_post_meta( $product_id, 'ecwt_featured', isset( $_POST['ecwt_featured'] ) ? '1' : '0' );
} );

function ecwt_product_details_table_exists() {
    global $wpdb;
    static $exists = null;
    if ( null === $exists ) {
        $exists = 'cz_postmeta' === $wpdb->get_var(
            $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( 'cz_postmeta' ) )
        );
    }
    return $exists;
}

function ecwt_get_product_details( $product_id ) {
    global $wpdb;
    $defaults = array( 'price' => null, 'item_number' => null );
    if ( ! ecwt_product_details_table_exists() ) {
        return $defaults;
    }

    return $wpdb->get_row(
        $wpdb->prepare( 'SELECT price, item_number FROM cz_postmeta WHERE post_id = %d', $product_id ),
        ARRAY_A
    ) ?: $defaults;
}

function ecwt_get_product_prices( $product_ids ) {
    global $wpdb;
    if ( ! $product_ids || ! ecwt_product_details_table_exists() ) {
        return array();
    }

    $placeholders = implode( ', ', array_fill( 0, count( $product_ids ), '%d' ) );
    $rows = $wpdb->get_results(
        $wpdb->prepare( "SELECT post_id, price FROM cz_postmeta WHERE post_id IN ($placeholders) AND price IS NOT NULL", $product_ids ),
        ARRAY_A
    );

    return array_column( $rows ?: array(), 'price', 'post_id' );
}

function ecwt_product_images_column_exists() {
    global $wpdb;
    static $exists = null;
    if ( null === $exists ) {
        $exists = ecwt_product_details_table_exists() && 'product_images' === $wpdb->get_var(
            $wpdb->prepare( 'SHOW COLUMNS FROM cz_postmeta LIKE %s', $wpdb->esc_like( 'product_images' ) )
        );
    }
    return $exists;
}

function ecwt_get_product_image_ids( $product_id ) {
    global $wpdb;
    if ( ! ecwt_product_images_column_exists() ) {
        return null;
    }

    $json = $wpdb->get_var(
        $wpdb->prepare( 'SELECT product_images FROM cz_postmeta WHERE post_id = %d', $product_id )
    );
    return null === $json ? null : (array) json_decode( $json, true );
}

function ecwt_save_product_image_ids( $product_id, $image_ids ) {
    global $wpdb;
    if ( ! ecwt_product_images_column_exists() ) {
        return new WP_Error( 'ecwt_images_schema', 'Run the SQL upgrade to enable product images.', array( 'status' => 500 ) );
    }

    $image_ids = array_values( array_unique( array_map( 'absint', $image_ids ) ) );
    foreach ( $image_ids as $image_id ) {
        if ( ! wp_attachment_is_image( $image_id ) ) {
            return new WP_Error( 'ecwt_invalid_image', 'Choose images from the Media Library.', array( 'status' => 400 ) );
        }
    }

    $previous = ecwt_get_product_image_ids( $product_id );
    $saved = $wpdb->query( $wpdb->prepare(
        'INSERT INTO cz_postmeta (post_id, product_images) VALUES (%d, %s)
         ON DUPLICATE KEY UPDATE product_images = VALUES(product_images)',
        $product_id,
        wp_json_encode( $image_ids )
    ) );
    if ( false === $saved ) {
        return new WP_Error( 'ecwt_images_save', 'The product image list could not be saved.', array( 'status' => 500 ) );
    }

    if ( $image_ids && $previous !== $image_ids ) {
        set_post_thumbnail( $product_id, $image_ids[0] );
    }
    return true;
}

add_action( 'rest_api_init', function () {
    register_rest_field( 'ecwt_product', 'ecwt_product_images', array(
        'get_callback'    => function ( $product ) {
            return ecwt_get_product_image_ids( $product['id'] ) ?? array();
        },
        'update_callback' => function ( $image_ids, $product ) {
            if ( ! current_user_can( 'edit_post', $product->ID ) ) {
                return new WP_Error( 'ecwt_images_forbidden', 'You cannot edit this product.', array( 'status' => 403 ) );
            }
            return ecwt_save_product_image_ids( $product->ID, $image_ids );
        },
        'schema'          => array(
            'type'    => 'array',
            'items'   => array( 'type' => 'integer', 'minimum' => 1 ),
            'context' => array( 'edit' ),
        ),
    ) );
} );

add_action( 'add_meta_boxes_ecwt_product', function () {
    add_meta_box( 'ecwt-product-details', 'Product Details', function ( $product ) {
        if ( ! ecwt_product_details_table_exists() ) {
            echo '<p>Run sql/cz_postmeta.sql to enable these fields.</p>';
            return;
        }
        $details = ecwt_get_product_details( $product->ID );
        wp_nonce_field( 'ecwt_save_product_details', 'ecwt_product_details_nonce' );
        ?>
        <p>
            <label for="ecwt_price">Price (USD)</label>
            <input id="ecwt_price" name="ecwt_price" type="number" min="0" max="99999999.99" step="0.01" value="<?php echo esc_attr( $details['price'] ?? '' ); ?>" class="widefat">
        </p>
        <p>
            <label for="ecwt_item_number">Item Number</label>
            <input id="ecwt_item_number" name="ecwt_item_number" type="text" maxlength="64" value="<?php echo esc_attr( $details['item_number'] ?? '' ); ?>" class="widefat">
        </p>
        <?php
    }, 'ecwt_product', 'side' );
} );

add_action( 'save_post_ecwt_product', function ( $product_id ) {
    global $wpdb;
    if ( ! isset( $_POST['ecwt_product_details_nonce'], $_POST['ecwt_price'], $_POST['ecwt_item_number'] )
        || ! is_string( $_POST['ecwt_product_details_nonce'] )
        || ! is_string( $_POST['ecwt_price'] )
        || ! is_string( $_POST['ecwt_item_number'] )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ecwt_product_details_nonce'] ) ), 'ecwt_save_product_details' )
        || ! current_user_can( 'edit_post', $product_id )
        || wp_is_post_autosave( $product_id )
        || wp_is_post_revision( $product_id )
        || ! ecwt_product_details_table_exists() ) {
        return;
    }

    $price = trim( wp_unslash( $_POST['ecwt_price'] ) );
    $item_number = sanitize_text_field( wp_unslash( $_POST['ecwt_item_number'] ) );
    if ( ( '' !== $price && ! preg_match( '/\A(?:[0-9]{1,8}(?:\.[0-9]{1,2})?|\.[0-9]{1,2})\z/', $price ) )
        || ! preg_match( '/\A.{0,64}\z/u', $item_number ) ) {
        return;
    }

    $wpdb->query( $wpdb->prepare(
        "INSERT INTO cz_postmeta (post_id, price, item_number) VALUES (%d, NULLIF(%s, ''), NULLIF(%s, ''))
         ON DUPLICATE KEY UPDATE price = VALUES(price), item_number = VALUES(item_number)",
        $product_id,
        $price,
        $item_number
    ) );
} );
