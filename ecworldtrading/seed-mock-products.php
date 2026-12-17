<?php
/**
 * Seeds 50 mock products for testing the All Plants page through WP-CLI.
 *
 *   npm run seed:mock           add the mock products (skips ones that already exist)
 *   npm run seed:mock -- remove delete every mock product
 *
 * Mock products reuse the theme's demo images and carry the `ecwt_mock` meta key.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    return;
}

global $wpdb;

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$mock_ids = get_posts( array(
    'post_type'      => 'ecwt_product',
    'post_status'    => 'any',
    'posts_per_page' => -1,
    'fields'         => 'ids',
    'meta_key'       => 'ecwt_mock',
    'meta_value'     => '1',
) );

if ( in_array( 'remove', $args ?? array(), true ) ) {
    foreach ( $mock_ids as $mock_id ) {
        wp_delete_post( $mock_id, true );
    }
    WP_CLI::success( sprintf( 'Removed %d mock products.', count( $mock_ids ) ) );
    return;
}

if ( ! ecwt_product_details_table_exists() ) {
    WP_CLI::error( 'Run sql/cz_postmeta.sql on the local WordPress database before seeding products.' );
}

$taxonomy = 'ecwt_product_category';
$tree = array(
    'tropical'     => array( 'Tropical Plants', array(
        'tropical-foliage' => 'Tropical Foliage',
        'flowering-plants' => 'Flowering Plants',
        'ferns'            => 'Ferns',
        'money-trees'      => 'Money Trees',
    ) ),
    'easy'         => array( 'Easy-Care Plants', array(
        'upright-plants'  => 'Upright Plants',
        'trailing-plants' => 'Trailing & Arching Plants',
        'low-light-plants' => 'Low-Light Plants',
        'succulents'      => 'Succulents',
    ) ),
    'lucky-bamboo' => array( 'Lucky Bamboo', array(
        'straight-bamboo' => 'Straight Bamboo',
        'curly-bamboo'    => 'Curly Bamboo',
        'tier-bamboo'     => 'Tier Bamboo',
        'potted-bamboo'   => 'Potted Bamboo',
    ) ),
    'plants-by-size' => array( 'Plants by Size', array(
        'small-plants'  => 'Small Plants (4″)',
        'medium-plants' => 'Medium Plants (6″)',
        'large-plants'  => 'Large Plants (8″)',
    ) ),
    'gift-plants'  => array( 'Gift Plants', array(
        'office-gifts'       => 'Office Gifts',
        'housewarming-gifts' => 'Housewarming Gifts',
        'holiday-gifts'      => 'Holiday Gifts',
    ) ),
    'pet-friendly' => array( 'Pet-Friendly Plants', array(
        'pet-friendly-foliage' => 'Pet-Friendly Foliage',
        'pet-friendly-hanging' => 'Pet-Friendly Hanging Plants',
    ) ),
    'air-purifying' => array( 'Air-Purifying Plants', array() ),
);

function ecwt_mock_term( $slug, $name, $parent, $taxonomy ) {
    $term = get_term_by( 'slug', $slug, $taxonomy );
    if ( $term ) {
        return $term->term_id;
    }
    $created = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug, 'parent' => $parent ) );
    if ( is_wp_error( $created ) ) {
        WP_CLI::error( $created->get_error_message() );
    }
    return $created['term_id'];
}

$categories = array();
foreach ( $tree as $parent_slug => list( $parent_name, $children ) ) {
    $parent_id = ecwt_mock_term( $parent_slug, $parent_name, 0, $taxonomy );
    foreach ( $children as $slug => $name ) {
        $categories[ $slug ] = ecwt_mock_term( $slug, $name, $parent_id, $taxonomy );
    }
    if ( ! $children ) {
        $categories[ $parent_slug ] = $parent_id;
    }
}

// One attachment per demo image: reuse what the Media Library already has, upload only if missing.
$attachments = array();
function ecwt_mock_image( $file, &$attachments ) {
    global $wpdb;
    if ( isset( $attachments[ $file ] ) ) {
        return $attachments[ $file ];
    }
    $name = pathinfo( $file, PATHINFO_FILENAME );
    $attachment_id = (int) $wpdb->get_var( $wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value REGEXP %s ORDER BY post_id LIMIT 1",
        '(^|/)' . preg_quote( $name, '' ) . '(-[0-9]+)?\\.webp$'
    ) );
    if ( ! $attachment_id ) {
        $temp_image = wp_tempnam( $file );
        if ( ! $temp_image || ! copy( get_theme_file_path( 'assets/images/' . $file ), $temp_image ) ) {
            WP_CLI::error( "Could not prepare the demo image {$file}." );
        }
        $attachment_id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $temp_image ), 0 );
        if ( is_wp_error( $attachment_id ) ) {
            wp_delete_file( $temp_image );
            WP_CLI::error( $attachment_id->get_error_message() );
        }
    }
    return $attachments[ $file ] = $attachment_id;
}

// name, demo image, main subcategory, 4″ price (null = price on request), description, extra categories
$varieties = array(
    array( 'Monstera Deliciosa', 'monstera', 'tropical-foliage', 8.50, 'Broad, glossy leaves that develop distinctive splits as the plant matures.', array( 'housewarming-gifts', 'air-purifying' ) ),
    array( 'Philodendron Brasil', 'pothos', 'tropical-foliage', 6.25, 'Heart-shaped leaves with lime and green variegation on trailing stems.', array( 'air-purifying' ) ),
    array( 'Ficus Burgundy', 'rubber-plant', 'tropical-foliage', 8.00, 'Thick, dark leaves on upright stems with burgundy new growth.', array( 'office-gifts', 'air-purifying' ) ),
    array( 'Ficus Tineke', 'rubber-plant', 'tropical-foliage', 9.25, 'Glossy leaves marbled with cream, green, and soft pink.', array( 'housewarming-gifts' ) ),
    array( 'Peace Lily Domino', 'peace-lily', 'flowering-plants', 9.50, 'Variegated foliage with white spathes held above the leaves.', array( 'holiday-gifts', 'air-purifying' ) ),
    array( 'Anthurium Red', 'peace-lily', 'flowering-plants', null, 'Long-lasting waxy red blooms over glossy green leaves.', array( 'holiday-gifts' ) ),
    array( 'Bird’s Nest Fern Crispy Wave', 'bird-nest-fern', 'ferns', 8.25, 'A rosette of broad fronds with rippled edges.', array( 'pet-friendly-foliage' ) ),
    array( 'Boston Fern', 'bird-nest-fern', 'ferns', 7.00, 'Arching fronds that fill a hanging basket or pedestal.', array( 'pet-friendly-hanging', 'air-purifying' ) ),
    array( 'Braided Money Tree', 'rubber-plant', 'money-trees', 12.50, 'Five braided trunks topped with hand-shaped leaves.', array( 'office-gifts', 'pet-friendly-foliage' ) ),
    array( 'Snake Plant Laurentii', 'snake', 'upright-plants', 6.75, 'Upright leaves banded in green with golden edges.', array( 'office-gifts', 'air-purifying' ) ),
    array( 'ZZ Raven', 'zz', 'upright-plants', 9.00, 'Upright stems of near-black glossy leaflets.', array( 'office-gifts' ) ),
    array( 'Marble Queen Pothos', 'pothos', 'trailing-plants', 5.75, 'Trailing vines splashed with cream and green.', array( 'air-purifying' ) ),
    array( 'Spider Plant Reverse', 'spider-plant', 'trailing-plants', 5.50, 'Arching leaves with cream margins and baby plantlets.', array( 'pet-friendly-hanging', 'air-purifying' ) ),
    array( 'Chinese Evergreen Silver Bay', 'zz', 'low-light-plants', 7.25, 'Silver-centered leaves that hold up in lower light.', array( 'office-gifts' ) ),
    array( 'Aloe Vera', 'snake', 'succulents', 4.75, 'Plump, serrated leaves that store water.', array( 'housewarming-gifts' ) ),
    array( 'Straight Lucky Bamboo Stalks', 'snake', 'straight-bamboo', null, 'Bundled straight stalks for vases and arrangements.', array( 'potted-bamboo', 'holiday-gifts' ) ),
    array( 'Curly Lucky Bamboo', 'snake', 'curly-bamboo', 6.00, 'Spiral-trained stalks for a sculptural arrangement.', array( 'potted-bamboo', 'office-gifts' ) ),
);
$sizes = array( 4 => 1, 6 => 1.75, 8 => 2.6 );
$size_categories = array( 4 => 'small-plants', 6 => 'medium-plants', 8 => 'large-plants' );

$created = 0;
$index = 0;
foreach ( $sizes as $size => $multiplier ) {
    foreach ( $varieties as list( $name, $image, $category, $base_price, $description, $extra_categories ) ) {
        if ( ++$index > 50 ) {
            break 2;
        }
        $slug = sanitize_title( "mock-{$name}-{$size}" );
        $term_ids = array();
        foreach ( array_merge( array( $category, $size_categories[ $size ] ), $extra_categories ) as $term_slug ) {
            $term_ids[] = $categories[ $term_slug ];
        }
        $existing = get_page_by_path( $slug, OBJECT, array( 'ecwt_product' ) );
        if ( $existing ) {
            // Re-running updates categories on products seeded by an earlier version of this script.
            wp_set_object_terms( $existing->ID, $term_ids, $taxonomy );
            continue;
        }

        $title = "{$name} {$size}″";
        // Spread dates over the past year so the real demo products stay the newest arrivals.
        $date = gmdate( 'Y-m-d H:i:s', strtotime( '2026-11-30 12:00:00' ) - $index * 6 * DAY_IN_SECONDS );
        $product_id = wp_insert_post( array(
            'post_type'     => 'ecwt_product',
            'post_status'   => 'publish',
            'post_name'     => $slug,
            'post_title'    => $title,
            'post_content'  => "<!-- wp:paragraph -->\n<p>{$description} Supplied in a {$size}-inch grow pot.</p>\n<!-- /wp:paragraph -->",
            'post_date'     => $date,
            'post_date_gmt' => $date,
            'meta_input'    => array( 'ecwt_mock' => '1' ),
        ), true );
        if ( is_wp_error( $product_id ) ) {
            WP_CLI::error( $product_id->get_error_message() );
        }

        $price = null === $base_price ? '' : number_format( round( $base_price * $multiplier * 4 ) / 4, 2, '.', '' );
        $wpdb->query( $wpdb->prepare(
            "INSERT IGNORE INTO cz_postmeta (post_id, price, item_number) VALUES (%d, NULLIF(%s, ''), %s)",
            $product_id,
            $price,
            sprintf( 'MK-%03d', $index )
        ) );
        wp_set_object_terms( $product_id, $term_ids, $taxonomy );
        set_post_thumbnail( $product_id, ecwt_mock_image( "{$image}-cutout.webp", $attachments ) );
        $created++;
    }
}

WP_CLI::success( sprintf( 'Added %d mock products (%d already existed).', $created, count( $mock_ids ) ) );
