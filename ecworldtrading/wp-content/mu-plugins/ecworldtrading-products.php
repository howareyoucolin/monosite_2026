<?php
/**
 * Plugin Name: EC World Trading Products
 * Description: Registers the wholesale catalog's products and categories.
 */

add_action( 'init', function () {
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
        'rewrite'      => array( 'slug' => 'products' ),
        'supports'     => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
    ) );

    register_taxonomy( 'ecwt_product_category', array( 'ecwt_product' ), array(
        'labels' => array(
            'name'          => 'Product Categories',
            'singular_name' => 'Product Category',
        ),
        'hierarchical'      => true,
        'public'            => false,
        'show_ui'           => true,
        'show_admin_column' => true,
        'show_in_rest'      => true,
    ) );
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

add_action( 'add_meta_boxes_ecwt_product', function () {
    add_meta_box( 'ecwt-product-details', 'Product Details', function ( $product ) {
        if ( ! ecwt_product_details_table_exists() ) {
            echo '<p>Run cz_postmeta.sql to enable these fields.</p>';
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

    $wpdb->replace( 'cz_postmeta', array(
        'post_id'     => $product_id,
        'price'       => '' === $price ? null : $price,
        'item_number' => '' === $item_number ? null : $item_number,
    ), array( '%d', '%s', '%s' ) );
} );
