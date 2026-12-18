<?php

add_action( 'after_setup_theme', function () {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails', array( 'ecwt_product', 'page' ) );
    register_nav_menu( 'primary', __( 'Main navigation', 'ecworldtrading' ) );
    // The About template shows the page excerpt as the lead under the title.
    add_post_type_support( 'page', 'excerpt' );
} );

add_action( 'wp_enqueue_scripts', function () {
    $version = wp_get_theme()->get( 'Version' );
    wp_enqueue_style( 'ecworldtrading', get_theme_file_uri( 'assets/css/base.css' ), array(), $version );
    wp_enqueue_script( 'ecworldtrading-navigation', get_theme_file_uri( 'assets/js/navigation.js' ), array(), $version, true );
    wp_enqueue_script( 'ecworldtrading-cart', get_theme_file_uri( 'assets/js/cart.js' ), array(), $version, true );

    $is_catalog = ecworldtrading_is_catalog();
    if ( is_front_page() || $is_catalog ) {
        wp_enqueue_style( 'ecworldtrading-catalog', get_theme_file_uri( 'assets/css/catalog.css' ), array( 'ecworldtrading' ), $version );
    }

    if ( is_front_page() ) {
        wp_enqueue_style( 'ecworldtrading-home', get_theme_file_uri( 'assets/css/home.css' ), array( 'ecworldtrading-catalog' ), $version );
        wp_enqueue_script( 'ecworldtrading-home', get_theme_file_uri( 'assets/js/home.js' ), array(), $version, true );
    }

    $virtual_page = ecworldtrading_virtual_page();
    if ( is_page_template( 'page-about.php' ) || $virtual_page ) {
        wp_enqueue_style( 'ecworldtrading-pages', get_theme_file_uri( 'assets/css/pages.css' ), array( 'ecworldtrading' ), $version );
    }

    if ( is_front_page() || 'wholesale-inquiry' === $virtual_page ) {
        wp_enqueue_style( 'ecworldtrading-inquiry', get_theme_file_uri( 'assets/css/inquiry.css' ), array( 'ecworldtrading' ), $version );
        wp_enqueue_script( 'ecworldtrading-inquiry', get_theme_file_uri( 'assets/js/inquiry.js' ), array(), $version, true );
    }

    if ( $is_catalog ) {
        wp_enqueue_style( 'ecworldtrading-products', get_theme_file_uri( 'assets/css/products.css' ), array( 'ecworldtrading-catalog' ), $version );
    }

    if ( is_singular( array( 'post', 'ecwt_product' ) ) ) {
        wp_enqueue_style( 'ecworldtrading-single', get_theme_file_uri( 'assets/css/single.css' ), array( 'ecworldtrading' ), $version );
        wp_enqueue_script( 'ecworldtrading-single', get_theme_file_uri( 'assets/js/single.js' ), array(), $version, true );
    }
} );

/**
 * Pages the theme serves itself, with no page to create in wp-admin: slug => title and template.
 * Each gets the URL /<slug>/ (or /?ecwt_page=<slug> with plain permalinks).
 */
function ecworldtrading_virtual_pages() {
    return array(
        'login'             => array( 'title' => __( 'Login', 'ecworldtrading' ), 'template' => 'pages/login.php' ),
        'cart'              => array( 'title' => __( 'Cart', 'ecworldtrading' ), 'template' => 'pages/cart.php' ),
        'contact'           => array( 'title' => __( 'Contact Us', 'ecworldtrading' ), 'template' => 'pages/contact.php' ),
        'wholesale-inquiry' => array( 'title' => __( 'Wholesale Inquiry', 'ecworldtrading' ), 'template' => 'pages/wholesale-inquiry.php' ),
    );
}

/** The virtual page being viewed, or '' on any other request. */
function ecworldtrading_virtual_page() {
    $slug = get_query_var( 'ecwt_page' );
    return is_string( $slug ) && isset( ecworldtrading_virtual_pages()[ $slug ] ) ? $slug : '';
}

function ecworldtrading_page_url( $slug ) {
    return get_option( 'permalink_structure' )
        ? home_url( user_trailingslashit( $slug ) )
        : add_query_arg( 'ecwt_page', $slug, home_url( '/' ) );
}

add_filter( 'query_vars', function ( $vars ) {
    $vars[] = 'ecwt_page';
    return $vars;
} );

add_action( 'init', function () {
    foreach ( array_keys( ecworldtrading_virtual_pages() ) as $slug ) {
        add_rewrite_rule( '^' . preg_quote( $slug, '#' ) . '/?$', 'index.php?ecwt_page=' . $slug, 'top' );
    }
} );

// Rewrite rules are cached in the database: rebuild them once if a virtual page's rule is missing
// (after a deploy or a theme switch), so nobody has to re-save Settings → Permalinks.
add_action( 'init', function () {
    $rules = get_option( 'rewrite_rules' );
    if ( ! get_option( 'permalink_structure' ) || ! is_array( $rules ) ) {
        return;
    }
    foreach ( array_keys( ecworldtrading_virtual_pages() ) as $slug ) {
        if ( ! isset( $rules[ '^' . preg_quote( $slug, '#' ) . '/?$' ] ) ) {
            flush_rewrite_rules( false );
            return;
        }
    }
}, 99 );

// A virtual page is neither the blog home nor a 404, and needs no posts from the database.
add_action( 'parse_query', function ( $query ) {
    if ( $query->is_main_query() && ecworldtrading_virtual_page() ) {
        $query->is_home = false;
    }
} );
add_filter( 'posts_pre_query', function ( $posts, $query ) {
    return $query->is_main_query() && ecworldtrading_virtual_page() ? array() : $posts;
}, 10, 2 );
add_filter( 'pre_handle_404', function ( $handled ) {
    return ecworldtrading_virtual_page() ? true : $handled;
} );
add_filter( 'template_include', function ( $template ) {
    $slug = ecworldtrading_virtual_page();
    return $slug ? ( locate_template( ecworldtrading_virtual_pages()[ $slug ]['template'] ) ?: $template ) : $template;
} );
add_filter( 'document_title_parts', function ( $parts ) {
    $slug = ecworldtrading_virtual_page();
    if ( $slug ) {
        $parts['title'] = ecworldtrading_virtual_pages()[ $slug ]['title'];
    }
    return $parts;
} );
add_filter( 'body_class', function ( $classes ) {
    $slug = ecworldtrading_virtual_page();
    return $slug ? array_merge( $classes, array( 'virtual-page', 'virtual-page-' . $slug ) ) : $classes;
} );
add_action( 'template_redirect', function () {
    $slug = ecworldtrading_virtual_page();
    if ( $slug && isset( $_GET['ecwt_page'] ) && get_option( 'permalink_structure' ) ) {
        wp_safe_redirect( ecworldtrading_page_url( $slug ), 301 );
        exit;
    }
} );

function ecworldtrading_products_url() {
    return post_type_exists( 'ecwt_product' ) ? get_post_type_archive_link( 'ecwt_product' ) : home_url( '/#plants' );
}

/**
 * True on All Plants (/products/) and its category pages (/products/category/<parent>/<child>/).
 */
function ecworldtrading_is_catalog() {
    return is_post_type_archive( 'ecwt_product' ) || is_tax( 'ecwt_product_category' );
}

function ecworldtrading_search_text() {
    return isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['q'] ) ) ) : '';
}

/**
 * The catalog's current filters: ?q= search text and the category page being viewed, if any.
 */
function ecworldtrading_catalog_request() {
    $category = is_tax( 'ecwt_product_category' ) ? get_queried_object() : null;
    return array(
        'search'   => ecworldtrading_search_text(),
        'category' => $category instanceof WP_Term ? $category : null,
    );
}

// Old filter links (/products/?category=easy) move permanently to the category's own URL.
add_action( 'template_redirect', function () {
    if ( ! is_post_type_archive( 'ecwt_product' ) || ! isset( $_GET['category'] ) || ! is_string( $_GET['category'] ) ) {
        return;
    }
    $term = get_term_by( 'slug', sanitize_title( wp_unslash( $_GET['category'] ) ), 'ecwt_product_category' );
    $url = $term ? get_term_link( $term ) : ecworldtrading_products_url();
    $search = ecworldtrading_search_text();
    wp_safe_redirect( '' !== $search ? add_query_arg( 'q', rawurlencode( $search ), $url ) : $url, 301 );
    exit;
} );

// One URL per page: /products/category/ferns/ → /products/category/tropical/ferns/, ?ecwt_product=x → /products/x/.
add_action( 'template_redirect', function () {
    if ( is_tax( 'ecwt_product_category' ) ) {
        $url = get_term_link( get_queried_object() );
        $paged = (int) get_query_var( 'paged' );
        if ( $paged > 1 ) {
            $url = user_trailingslashit( trailingslashit( $url ) . 'page/' . $paged, 'paged' );
        }
    } elseif ( is_singular( 'ecwt_product' ) && ! is_preview() && 'publish' === get_post_status() ) {
        $url = get_permalink();
    } else {
        return;
    }

    $requested = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
    $legacy_query = isset( $_GET['ecwt_product'] ) || isset( $_GET['ecwt_product_category'] ) || isset( $_GET['post_type'] );
    if ( ! $url || is_wp_error( $url ) || ( ! $legacy_query && wp_parse_url( $url, PHP_URL_PATH ) === $requested ) ) {
        return;
    }
    $search = ecworldtrading_search_text();
    wp_safe_redirect( '' !== $search ? add_query_arg( 'q', rawurlencode( $search ), $url ) : $url, 301 );
    exit;
} );

add_action( 'pre_get_posts', function ( $query ) {
    if ( is_admin() || ! $query->is_main_query() || ! ( $query->is_post_type_archive( 'ecwt_product' ) || $query->is_tax( 'ecwt_product_category' ) ) ) {
        return;
    }

    // Category pages already include products from child categories.
    $search = ecworldtrading_search_text();
    $query->set( 'posts_per_page', 20 );
    $query->set( 'orderby', array( 'date' => 'DESC', 'ID' => 'DESC' ) );
    if ( '' !== $search ) {
        // Searches the main query without flagging it is_search, so the catalog template still renders.
        $query->set( 's', $search );
    }
} );

add_filter( 'document_title_parts', function ( $parts ) {
    if ( is_post_type_archive( 'ecwt_product' ) ) {
        $parts['title'] = __( 'All Plants', 'ecworldtrading' );
    }
    return $parts;
} );

function ecworldtrading_category_tree( $children, $parent_id, $current_id, $search ) {
    if ( empty( $children[ $parent_id ] ) ) {
        return;
    }
    echo 0 === $parent_id ? '' : '<ul>';
    foreach ( $children[ $parent_id ] as $term ) {
        $url = get_term_link( $term );
        if ( '' !== $search ) {
            $url = add_query_arg( 'q', rawurlencode( $search ), $url );
        }
        $is_current = $term->term_id === $current_id;
        printf(
            '<li><a class="category-label%s" href="%s"%s>%s <span class="category-count">(%s)</span></a>',
            $is_current ? ' category-current' : '',
            esc_url( $url ),
            $is_current ? ' aria-current="page"' : '',
            esc_html( $term->name ),
            esc_html( number_format_i18n( $term->count ) )
        );
        ecworldtrading_category_tree( $children, $term->term_id, $current_id, $search );
        echo '</li>';
    }
    echo 0 === $parent_id ? '' : '</ul>';
}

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
