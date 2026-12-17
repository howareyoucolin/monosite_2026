<?php

add_action( 'after_setup_theme', function () {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails', array( 'ecwt_product' ) );
    register_nav_menu( 'primary', __( 'Main navigation', 'ecworldtrading' ) );
} );

add_action( 'wp_enqueue_scripts', function () {
    $version = wp_get_theme()->get( 'Version' );
    wp_enqueue_style( 'ecworldtrading', get_stylesheet_uri(), array(), $version );

    if ( is_front_page() ) {
        wp_enqueue_style( 'ecworldtrading-home', get_theme_file_uri( 'home.css' ), array( 'ecworldtrading' ), $version );
        wp_enqueue_script( 'ecworldtrading-home', get_theme_file_uri( 'home.js' ), array(), $version, true );
    }

    if ( is_singular( array( 'post', 'ecwt_product' ) ) ) {
        wp_enqueue_style( 'ecworldtrading-single', get_theme_file_uri( 'single.css' ), array( 'ecworldtrading' ), $version );
        wp_enqueue_script( 'ecworldtrading-single', get_theme_file_uri( 'single.js' ), array(), $version, true );
    }
} );

function ecworldtrading_published_url( $slug, $post_type = 'page' ) {
    $content = get_page_by_path( $slug, OBJECT, array( $post_type ) );
    return $content && 'publish' === $content->post_status ? get_permalink( $content ) : '';
}
