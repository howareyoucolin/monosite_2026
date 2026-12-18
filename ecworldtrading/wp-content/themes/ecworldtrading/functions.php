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
 * The Home and About heroes paint greenhouse.webp from CSS, which the browser would only find
 * after downloading the stylesheet. Preload the copy that home.css / pages.css pick for this width.
 */
add_action( 'wp_head', function () {
    if ( ! is_front_page() && ! is_page_template( 'page-about.php' ) ) {
        return;
    }
    $images = array(
        'greenhouse-800.webp' => '(max-width: 800px)',
        'greenhouse.webp'     => '(min-width: 800.02px)',
    );
    foreach ( $images as $file => $media ) {
        printf(
            '<link rel="preload" as="image" type="image/webp" href="%s" media="%s" fetchpriority="high">' . "\n",
            esc_url( get_theme_file_uri( 'assets/images/' . $file ) ),
            esc_attr( $media )
        );
    }
}, 2 );

/**
 * New JPEG and PNG uploads are saved as WebP, including every resized copy WordPress makes.
 * PNG transparency is kept. Existing uploads are unchanged until their sizes are regenerated.
 */
add_filter( 'image_editor_output_format', function ( $formats ) {
    if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
        $formats['image/jpeg'] = 'image/webp';
        $formats['image/png']  = 'image/webp';
    }
    return $formats;
} );

// Phone photos are scaled down to 2048px on upload; nothing on the site shows images wider than that.
add_filter( 'big_image_size_threshold', function () {
    return 2048;
} );

/**
 * Pages the theme serves itself, with no page to create in wp-admin: slug => title, template,
 * search description, and whether search engines should skip it (noindex).
 * Each gets the URL /<slug>/ (or /?ecwt_page=<slug> with plain permalinks).
 */
function ecworldtrading_virtual_pages() {
    return array(
        'login'             => array(
            'title'       => __( 'Login', 'ecworldtrading' ),
            'template'    => 'pages/login.php',
            'description' => __( 'Sign in to your EC World Trading trade account to see wholesale prices as you browse the plant catalog.', 'ecworldtrading' ),
            'noindex'     => true,
        ),
        'cart'              => array(
            'title'       => __( 'Cart', 'ecworldtrading' ),
            'template'    => 'pages/cart.php',
            'description' => __( 'Review the plants in your EC World Trading wholesale cart.', 'ecworldtrading' ),
            'noindex'     => true,
        ),
        'contact'           => array(
            'title'       => __( 'Contact Us', 'ecworldtrading' ),
            'template'    => 'pages/contact.php',
            'description' => __( 'Contact EC World Trading, wholesale plant supplier at 55 Onderdonk Ave, Ridgewood, NY 11385. Call 718-821-1369 or email info@ecworldtrading.com.', 'ecworldtrading' ),
        ),
        'wholesale-inquiry' => array(
            'title'       => __( 'Wholesale Inquiry', 'ecworldtrading' ),
            'template'    => 'pages/wholesale-inquiry.php',
            'description' => __( 'Apply for an EC World Trading trade account. Approved garden centers, plant shops, and retailers can sign in to see wholesale prices on every plant.', 'ecworldtrading' ),
        ),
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
        // Matches are found below, not through WordPress search, so the query is not flagged
        // is_search and the catalog template still renders. A category page keeps its own filter.
        $ids = ecworldtrading_catalog_search_ids( $search );
        $query->set( 'post__in', $ids ?: array( 0 ) );
        $query->set( 'orderby', 'post__in' );
    }
} );

/** Lowercase, with hyphens, slashes, and similar marks read as spaces: "Pet-Friendly" → "pet friendly". */
function ecworldtrading_search_normalize( $text ) {
    $text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
    $text = preg_replace( '/[\-‐‑–—_\/&,.;:()″"\'’]+/u', ' ', mb_strtolower( $text ) );
    return ' ' . trim( preg_replace( '/\s+/u', ' ', $text ) ) . ' ';
}

/**
 * Published product IDs matching every word of the search, best matches first.
 *
 * A word matches the product name, description, item number, or the name of any of its
 * categories (and their parent categories), in any order: "pet friendly fern" finds ferns in
 * Pet-Friendly Plants, "mk-025" finds item MK-025, and "ferns" also matches "fern".
 * An item number typed without its hyphen ("mk025") also finds the product.
 * Ranked: exact item number, then every word in the name, then the rest; newest first within each.
 */
function ecworldtrading_catalog_search_ids( $search ) {
    global $wpdb;

    $words = array_filter( explode( ' ', trim( ecworldtrading_search_normalize( $search ) ) ) );
    if ( ! $words ) {
        return array();
    }

    $products = $wpdb->get_results( $wpdb->prepare(
        "SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish' AND post_password = '' ORDER BY post_date DESC, ID DESC",
        'ecwt_product'
    ) );
    if ( ! $products ) {
        return array();
    }

    $items = array();
    if ( function_exists( 'ecwt_product_details_table_exists' ) && ecwt_product_details_table_exists() ) {
        $items = $wpdb->get_results( 'SELECT post_id, item_number FROM cz_postmeta WHERE item_number IS NOT NULL', OBJECT_K );
    }

    // Each product's category names, with every parent category's name too.
    $all_terms = get_terms( array( 'taxonomy' => 'ecwt_product_category', 'hide_empty' => false ) );
    $terms_by_id = is_array( $all_terms ) ? array_column( $all_terms, null, 'term_id' ) : array();
    $category_text = array();
    $assigned = wp_get_object_terms( wp_list_pluck( $products, 'ID' ), 'ecwt_product_category', array( 'fields' => 'all_with_object_id' ) );
    foreach ( is_array( $assigned ) ? $assigned : array() as $term ) {
        for ( $id = $term->term_id, $depth = 0; $id && isset( $terms_by_id[ $id ] ) && $depth < 10; $id = $terms_by_id[ $id ]->parent, $depth++ ) {
            $category_text[ $term->object_id ] = ( $category_text[ $term->object_id ] ?? '' ) . ' ' . $terms_by_id[ $id ]->name;
        }
    }

    // Item numbers match with or without their hyphens and spaces: "mk025" finds MK-025.
    $search_compact = str_replace( ' ', '', ecworldtrading_search_normalize( $search ) );
    $ranked = array( array(), array(), array() );
    foreach ( $products as $product ) {
        $item = isset( $items[ $product->ID ] ) ? ecworldtrading_search_normalize( $items[ $product->ID ]->item_number ) : ' ';
        $name = ecworldtrading_search_normalize( $product->post_title );
        $text = $name . $item . ecworldtrading_search_normalize( ( $category_text[ $product->ID ] ?? '' ) . ' ' . excerpt_remove_blocks( $product->post_content ) );

        $in_name = true;
        foreach ( $words as $word ) {
            if ( null === $in_name ) {
                break;
            }
            // Words match at the start of a word ("pot" finds "pothos"). Plurals also match the
            // singular: "ferns" finds "fern", "lilies" finds "lily".
            $forms = array( ' ' . $word );
            if ( mb_strlen( $word ) > 4 && 'ies' === mb_substr( $word, -3 ) ) {
                $forms[] = ' ' . mb_substr( $word, 0, -3 ) . 'y';
            } elseif ( mb_strlen( $word ) > 3 && 's' === mb_substr( $word, -1 ) ) {
                $forms[] = ' ' . mb_substr( $word, 0, -1 );
            }
            $found = $found_in_name = false;
            foreach ( $forms as $form ) {
                $found = $found || false !== mb_strpos( $text, $form );
                $found_in_name = $found_in_name || false !== mb_strpos( $name, $form );
            }
            if ( ! $found ) {
                $in_name = null; // Not a match, unless the search is this product's item number.
                break;
            }
            $in_name = $in_name && $found_in_name;
        }

        $item_match = '' !== trim( $item ) && str_replace( ' ', '', $item ) === $search_compact;
        if ( $item_match ) {
            $ranked[0][] = (int) $product->ID;
        } elseif ( $in_name !== null ) {
            $ranked[ $in_name ? 1 : 2 ][] = (int) $product->ID;
        }
    }

    return array_merge( ...$ranked );
}

add_filter( 'document_title_parts', function ( $parts ) {
    if ( is_post_type_archive( 'ecwt_product' ) ) {
        $parts['title'] = __( 'All Plants', 'ecworldtrading' );
    }
    return $parts;
} );

// Category links are plain category URLs: choosing a category clears the search.
function ecworldtrading_category_tree( $children, $parent_id, $current_id ) {
    if ( empty( $children[ $parent_id ] ) ) {
        return;
    }
    echo 0 === $parent_id ? '' : '<ul>';
    foreach ( $children[ $parent_id ] as $term ) {
        $url = get_term_link( $term );
        $is_current = $term->term_id === $current_id;
        printf(
            '<li><a class="category-label%s" href="%s"%s>%s <span class="category-count">(%s)</span></a>',
            $is_current ? ' category-current' : '',
            esc_url( $url ),
            $is_current ? ' aria-current="page"' : '',
            esc_html( $term->name ),
            esc_html( number_format_i18n( $term->count ) )
        );
        ecworldtrading_category_tree( $children, $term->term_id, $current_id );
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
            'id'    => $image_id,
            'large' => $large,
            'image' => wp_get_attachment_image_url( $image_id, 'thumbnail' ) ?: $large[0],
            'alt'   => get_post_meta( $image_id, '_wp_attachment_image_alt', true ),
        );
    }

    return array( $images, $gallery_block, $has_saved_gallery );
}

require_once __DIR__ . '/inc/seo.php';
