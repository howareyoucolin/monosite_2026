<?php
/**
 * Seeds the local EC World Trading catalog through WP-CLI.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    return;
}

global $wpdb;

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

if ( ! ecwt_product_details_table_exists() ) {
    WP_CLI::error( 'Run sql/cz_postmeta.sql on the local WordPress database before seeding products.' );
}

$products = array(
    'five-tier-tower-lucky-bamboo' => array(
        'Five-Tier Tower Lucky Bamboo', 'L5', null, 'monstera-cutout.webp',
        'This tiered arrangement grows in water and works well as a tabletop display.',
        'lucky-bamboo',
    ),
    'golden-pothos' => array(
        'Golden Pothos', 'GP-4', '5.50', 'pothos-cutout.webp',
        'Epipremnum aureum has trailing stems and heart-shaped green leaves flecked with gold.',
        'easy',
    ),
    'zz-plant' => array(
        'ZZ Plant', 'ZZ-4', '7.50', 'zz-cutout.webp',
        'Zamioculcas zamiifolia has glossy, upright leaflets and a compact shape suited to shelf displays.',
        'easy',
    ),
    'snake-plant' => array(
        'Snake Plant', 'SP-4', '6.50', 'snake-cutout.webp',
        'Dracaena trifasciata has upright, striped leaves that add height to a plant display.',
        'easy',
    ),
    'rubber-plant' => array(
        'Rubber Plant', 'RP-4', '8.00', 'rubber-plant-cutout.webp',
        'Ficus elastica has broad, glossy leaves on upright stems with burgundy new growth.',
        'tropical',
    ),
    'spider-plant' => array(
        'Spider Plant', 'CP-4', '5.75', 'spider-plant-cutout.webp',
        'Chlorophytum comosum forms a fountain of narrow leaves striped with cream.',
        'easy',
    ),
    'peace-lily' => array(
        'Peace Lily', 'PL-4', '8.75', 'peace-lily-cutout.webp',
        'Spathiphyllum pairs glossy green foliage with white spathes that rise above the leaves.',
        'tropical',
    ),
    'birds-nest-fern' => array(
        'Bird’s Nest Fern', 'BN-4', '7.75', 'bird-nest-fern-cutout.webp',
        'Asplenium nidus forms a rosette of broad, rippled green fronds.',
        'tropical',
    ),
);

$taxonomy = 'ecwt_product_category';
$category_names = array( 'easy' => 'Easy-Care Plants', 'tropical' => 'Tropical Plants', 'lucky-bamboo' => 'Lucky Bamboo' );
$categories = array();
foreach ( $category_names as $slug => $name ) {
    $term = get_term_by( 'slug', $slug, $taxonomy );
    if ( $term ) {
        $categories[ $slug ] = $term->term_id;
        continue;
    }

    $created = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
    if ( is_wp_error( $created ) ) {
        WP_CLI::error( $created->get_error_message() );
    }
    $categories[ $slug ] = $created['term_id'];
}

foreach ( $products as $slug => list( $title, $sku, $price, $image, $description, $category ) ) {
    $existing = get_page_by_path( $slug, OBJECT, array( 'ecwt_product' ) );
    $product_id = $existing ? $existing->ID : wp_insert_post( array(
        'post_type'    => 'ecwt_product',
        'post_status'  => 'publish',
        'post_name'    => $slug,
        'post_title'   => $title,
        'post_content' => $description,
    ), true );
    if ( is_wp_error( $product_id ) ) {
        WP_CLI::error( $product_id->get_error_message() );
    }

    $wpdb->query( $wpdb->prepare(
        "INSERT IGNORE INTO cz_postmeta (post_id, price, item_number) VALUES (%d, NULLIF(%s, ''), %s)",
        $product_id,
        $price ?? '',
        $sku
    ) );
    add_post_meta( $product_id, 'ecwt_featured', '1', true );

    if ( ! has_term( '', $taxonomy, $product_id ) ) {
        $assigned = wp_set_object_terms( $product_id, array( $categories[ $category ] ), $taxonomy );
        if ( is_wp_error( $assigned ) ) {
            WP_CLI::error( $assigned->get_error_message() );
        }
    }

    if ( $image && ! has_post_thumbnail( $product_id ) ) {
        $temp_image = wp_tempnam( $image );
        if ( ! $temp_image || ! copy( get_theme_file_path( 'assets/images/' . $image ), $temp_image ) ) {
            WP_CLI::error( "Could not prepare the demo image for {$title}." );
        }
        $attachment_id = media_handle_sideload( array( 'name' => $image, 'tmp_name' => $temp_image ), $product_id );
        if ( is_wp_error( $attachment_id ) ) {
            wp_delete_file( $temp_image );
            WP_CLI::error( $attachment_id->get_error_message() );
        }
        update_post_meta( $attachment_id, '_wp_attachment_image_alt', $title . ' in a nursery pot' );
        set_post_thumbnail( $product_id, $attachment_id );
        if ( 'five-tier-tower-lucky-bamboo' === $slug ) {
            update_post_meta( $product_id, 'ecwt_demo_thumbnail_id', $attachment_id );
            update_post_meta( $attachment_id, '_wp_attachment_image_alt', 'Demo photo of a Monstera in a nursery pot' );
        }
    }
}

WP_CLI::success( 'The eight demo products are ready.' );
