<?php

add_action( 'after_setup_theme', function () {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails', array( 'ecwt_product' ) );
    register_nav_menu( 'primary', __( 'Main navigation', 'ecworldtrading' ) );
} );

add_action( 'wp_enqueue_scripts', function () {
    $version = wp_get_theme()->get( 'Version' );
    wp_enqueue_style( 'ecworldtrading', get_theme_file_uri( 'assets/css/base.css' ), array(), $version );

    if ( is_front_page() ) {
        wp_enqueue_style( 'ecworldtrading-home', get_theme_file_uri( 'assets/css/home.css' ), array( 'ecworldtrading' ), $version );
        wp_enqueue_script( 'ecworldtrading-home', get_theme_file_uri( 'assets/js/home.js' ), array(), $version, true );
    }

    if ( is_singular( array( 'post', 'ecwt_product' ) ) ) {
        wp_enqueue_style( 'ecworldtrading-single', get_theme_file_uri( 'assets/css/single.css' ), array( 'ecworldtrading' ), $version );
        wp_enqueue_script( 'ecworldtrading-single', get_theme_file_uri( 'assets/js/single.js' ), array(), $version, true );
    }
} );

function ecworldtrading_published_url( $slug, $post_type = 'page' ) {
    $content = get_page_by_path( $slug, OBJECT, array( $post_type ) );
    return $content && 'publish' === $content->post_status ? get_permalink( $content ) : '';
}

function ecworldtrading_product_gallery( $product_id ) {
    $image_ids = array_filter( array( get_post_thumbnail_id( $product_id ) ) );
    $saved_gallery = ecwt_get_product_image_ids( $product_id );
    $has_saved_gallery = null !== $saved_gallery;
    $gallery_block = null;
    if ( $has_saved_gallery && ! post_password_required( $product_id ) ) {
        $image_ids = array_merge( $image_ids, $saved_gallery );
    } elseif ( ! $has_saved_gallery && ! post_password_required( $product_id ) && has_block( 'core/gallery', $product_id ) ) {
        foreach ( parse_blocks( get_post_field( 'post_content', $product_id ) ) as $block ) {
            if ( 'core/gallery' !== $block['blockName'] ) {
                continue;
            }

            $gallery_ids = $block['attrs']['ids'] ?? array();
            if ( $block['innerBlocks'] ) {
                $gallery_ids = array_map( function ( $image ) {
                    return 'core/image' === $image['blockName'] ? ( $image['attrs']['id'] ?? 0 ) : 0;
                }, $block['innerBlocks'] );
            }

            // Leave galleries with external or missing images in the description.
            if ( ! $gallery_ids || count( array_filter( $gallery_ids, 'wp_attachment_is_image' ) ) !== count( $gallery_ids ) ) {
                continue;
            }

            $image_ids = array_merge( $image_ids, $gallery_ids );
            $gallery_block = $block;
            break;
        }
    }

    $images = array();
    foreach ( array_unique( $image_ids ) as $image_id ) {
        $large = wp_get_attachment_image_src( $image_id, 'large' );
        if ( ! $large ) {
            continue;
        }
        $images[] = array(
            'large' => $large,
            'image' => wp_get_attachment_image_url( $image_id, 'thumbnail' ) ?: $large[0],
            'alt'   => get_post_meta( $image_id, '_wp_attachment_image_alt', true ),
        );
    }

    return array( $images, $gallery_block, $has_saved_gallery );
}
