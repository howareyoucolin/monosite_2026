<?php
/**
 * Search titles, descriptions, and sharing tags.
 *
 * Every title reads "EC World Trading - <page>" so the brand leads each search result. Each page,
 * post, and product has an SEO box in the editor to override its title part and description;
 * left blank, both come from the content (see ecworldtrading_seo_description()).
 */

const ECWT_BRAND              = 'EC World Trading';
const ECWT_SEO_TITLE_KEY       = '_ecwt_seo_title';
const ECWT_SEO_DESCRIPTION_KEY = '_ecwt_seo_description';

function ecworldtrading_seo_post_types() {
    return array( 'post', 'page', 'ecwt_product' );
}

function ecworldtrading_seo_home_description() {
    return __( 'EC World Trading is a Ridgewood, NY wholesale supplier of tropical foliage, easy-care houseplants, and lucky bamboo for garden centers and plant shops.', 'ecworldtrading' );
}

/**
 * Written descriptions for pages created in wp-admin, by slug. The page's SEO box still wins.
 * Contact, Wholesale Inquiry, Login, and Cart are in ecworldtrading_virtual_pages().
 */
function ecworldtrading_seo_page_descriptions() {
    return array(
        'about-us' => __( 'Meet EC World Trading, a Ridgewood, NY wholesale plant supplier that helps garden centers, plant shops, and retailers stock a full plant bench from one source.', 'ecworldtrading' ),
    );
}

/**
 * Joins sentences in order, skipping any that would push the text past $limit characters,
 * so a description is never cut mid-sentence. The first sentence is always kept.
 */
function ecworldtrading_seo_join( $sentences, $limit = 160 ) {
    $text = '';
    foreach ( array_filter( array_map( 'trim', $sentences ) ) as $sentence ) {
        $next = '' === $text ? $sentence : $text . ' ' . $sentence;
        if ( '' === $text || mb_strlen( $next ) <= $limit ) {
            $text = $next;
        }
    }
    return ecworldtrading_seo_trim( $text );
}

/** The text of a post's paragraphs and headings, split into sentences. */
function ecworldtrading_seo_sentences( $content ) {
    $text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $content ) ) ), ENT_QUOTES, 'UTF-8' ) ) );
    return '' === $text ? array() : preg_split( '/(?<=[.!?])\s+/u', $text );
}

/**
 * A product's description from its data, e.g. "Wholesale Boston Fern 6″ (item MK-025) from
 * EC World Trading. Arching fronds that fill a hanging basket… Supplied in a 6-inch grow pot."
 * Then its categories and a trade-pricing line, if they still fit.
 */
function ecworldtrading_seo_product_description( $product ) {
    $title = html_entity_decode( get_the_title( $product ), ENT_QUOTES, 'UTF-8' );
    $item = function_exists( 'ecwt_get_product_details' ) ? trim( (string) ( ecwt_get_product_details( $product->ID )['item_number'] ?? '' ) ) : '';
    $sentences = array(
        '' !== $item
            /* translators: 1: product name, 2: item number */
            ? sprintf( __( 'Wholesale %1$s (item %2$s) from EC World Trading.', 'ecworldtrading' ), $title, $item )
            /* translators: %s: product name */
            : sprintf( __( 'Wholesale %s from EC World Trading.', 'ecworldtrading' ), $title ),
    );
    $sentences = array_merge( $sentences, ecworldtrading_seo_sentences( $product->post_content ) );

    $terms = get_the_terms( $product, 'ecwt_product_category' );
    if ( is_array( $terms ) && $terms ) {
        // Subcategories first: "Ferns" says more than "Tropical Plants".
        usort( $terms, function ( $a, $b ) {
            return (int) ! $a->parent - (int) ! $b->parent;
        } );
        $names = array_map( function ( $term ) {
            return html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
        }, array_slice( $terms, 0, 2 ) );
        /* translators: %l: category names */
        $sentences[] = wp_sprintf( __( 'Listed in %l.', 'ecworldtrading' ), $names );
    }
    $sentences[] = __( 'Trade pricing for approved retailers.', 'ecworldtrading' );

    return ecworldtrading_seo_join( $sentences );
}

/** "Featuring A, B, and C." from the newest product names on the current catalog page. */
function ecworldtrading_seo_catalog_examples() {
    global $wp_query;
    $names = array_map( function ( $post ) {
        return html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );
    }, array_slice( $wp_query->posts, 0, 3 ) );
    /* translators: %l: product names */
    return $names ? wp_sprintf( __( 'Featuring %l.', 'ecworldtrading' ), $names ) : '';
}

/** Plain text cut to about 155 characters at a word boundary, the length search results show. */
function ecworldtrading_seo_trim( $text ) {
    $text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) ) );
    if ( mb_strlen( $text ) <= 160 ) {
        return $text;
    }
    $cut = mb_substr( $text, 0, 155 );
    $space = mb_strrpos( $cut, ' ' );
    return rtrim( false === $space ? $cut : mb_substr( $cut, 0, $space ), ' ,;:.-' ) . '…';
}

/** The page's own part of the title, after the brand. '' for the brand alone. */
function ecworldtrading_seo_title_part( $default ) {
    if ( is_front_page() ) {
        return __( 'Wholesale Plants for Retailers', 'ecworldtrading' );
    }
    if ( is_singular() ) {
        $custom = trim( (string) get_post_meta( get_queried_object_id(), ECWT_SEO_TITLE_KEY, true ) );
        if ( '' !== $custom ) {
            // Editors may type the brand themselves; it is added once below.
            return preg_replace( '/^' . preg_quote( ECWT_BRAND, '/' ) . '\s*[-–—|:]?\s*/iu', '', $custom );
        }
    }
    if ( ecworldtrading_is_catalog() && '' !== ecworldtrading_search_text() ) {
        /* translators: 1: All Plants or a category name, 2: search text */
        return sprintf( __( '%1$s: results for “%2$s”', 'ecworldtrading' ), is_tax() ? single_term_title( '', false ) : __( 'All Plants', 'ecworldtrading' ), ecworldtrading_search_text() );
    }
    return $default;
}

// WordPress turns " - " into an en dash when it formats the title, so join the parts with a
// placeholder and put the plain hyphen back afterwards.
const ECWT_TITLE_SEPARATOR = '{ecwt-separator}';

add_filter( 'document_title_separator', function () {
    return ECWT_TITLE_SEPARATOR;
} );

add_filter( 'document_title', function ( $title ) {
    return str_replace( ECWT_TITLE_SEPARATOR, '-', $title );
} );

// Runs after the theme's other title filters (virtual pages, All Plants), which set the page part.
add_filter( 'document_title_parts', function ( $parts ) {
    $title = ecworldtrading_seo_title_part( $parts['title'] ?? '' );
    $result = array( 'site' => ECWT_BRAND );
    if ( '' !== $title && 0 !== strcasecmp( $title, ECWT_BRAND ) ) {
        $result['title'] = $title;
    }
    if ( ! empty( $parts['page'] ) ) {
        $result['page'] = $parts['page'];
    }
    return $result;
}, 20 );

function ecworldtrading_seo_description() {
    global $wp_query;

    if ( is_front_page() ) {
        return ecworldtrading_seo_home_description();
    }

    if ( is_singular() ) {
        $post = get_queried_object();
        $custom = trim( (string) get_post_meta( $post->ID, ECWT_SEO_DESCRIPTION_KEY, true ) );
        if ( '' !== $custom ) {
            return ecworldtrading_seo_trim( $custom );
        }
        if ( post_password_required( $post ) ) {
            return '';
        }
        if ( 'ecwt_product' === $post->post_type ) {
            return ecworldtrading_seo_product_description( $post );
        }
        $written = ecworldtrading_seo_page_descriptions();
        if ( 'page' === $post->post_type && isset( $written[ $post->post_name ] ) ) {
            return $written[ $post->post_name ];
        }
        if ( has_excerpt( $post ) ) {
            return ecworldtrading_seo_trim( get_the_excerpt( $post ) );
        }
        // Text blocks only: tables, galleries, and other layout blocks make poor summaries.
        return ecworldtrading_seo_join( ecworldtrading_seo_sentences( $post->post_content ) );
    }

    $slug = ecworldtrading_virtual_page();
    if ( $slug ) {
        return ecworldtrading_virtual_pages()[ $slug ]['description'] ?? '';
    }

    $count = (int) $wp_query->found_posts;

    if ( is_tax( 'ecwt_product_category' ) ) {
        $term = get_queried_object();
        $text = ecworldtrading_seo_trim( term_description( $term ) );
        if ( '' !== $text ) {
            return $text;
        }
        $name = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
        return ecworldtrading_seo_join( array(
            /* translators: 1: category name, 2: number of products */
            sprintf( _n( 'Wholesale %1$s from EC World Trading: %2$s plant for garden centers and plant shops.', 'Wholesale %1$s from EC World Trading: %2$s plants for garden centers and plant shops.', $count, 'ecworldtrading' ), $name, number_format_i18n( $count ) ),
            ecworldtrading_seo_catalog_examples(),
            __( 'Trade pricing for approved retailers.', 'ecworldtrading' ),
        ) );
    }

    if ( is_post_type_archive( 'ecwt_product' ) ) {
        return ecworldtrading_seo_join( array(
            /* translators: %s: number of products */
            sprintf( __( 'Browse %s wholesale plants from EC World Trading: tropical foliage, easy-care houseplants, and lucky bamboo for garden centers and plant shops.', 'ecworldtrading' ), number_format_i18n( $count ) ),
        ) );
    }

    return '';
}

/**
 * The address search engines should index for this request. WordPress prints its own canonical
 * link on posts and pages; this covers the home page, catalog, and theme-served pages.
 */
function ecworldtrading_seo_canonical() {
    if ( is_singular() ) {
        return wp_get_canonical_url();
    }
    if ( is_front_page() ) {
        return home_url( '/' );
    }
    $slug = ecworldtrading_virtual_page();
    if ( $slug ) {
        return ecworldtrading_page_url( $slug );
    }
    if ( ecworldtrading_is_catalog() ) {
        $url = is_tax() ? get_term_link( get_queried_object() ) : ecworldtrading_products_url();
        $paged = (int) get_query_var( 'paged' );
        if ( ! is_wp_error( $url ) && $paged > 1 ) {
            $url = get_pagenum_link( $paged, false );
            $url = remove_query_arg( 'q', $url );
        }
        return is_wp_error( $url ) ? '' : $url;
    }
    return '';
}

add_action( 'wp_head', function () {
    if ( is_404() ) {
        return;
    }
    $title = wp_get_document_title();
    $description = ecworldtrading_seo_description();
    $canonical = ecworldtrading_seo_canonical();

    $image = get_theme_file_uri( 'assets/images/greenhouse.webp' );
    if ( is_singular() && has_post_thumbnail( get_queried_object_id() ) ) {
        $image = get_the_post_thumbnail_url( get_queried_object_id(), 'large' ) ?: $image;
    }

    if ( '' !== $description ) {
        printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
    }
    if ( $canonical && ! is_singular() ) {
        printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $canonical ) );
    }

    $tags = array(
        'og:site_name'   => ECWT_BRAND,
        'og:type'        => is_singular( 'post' ) ? 'article' : 'website',
        'og:title'       => html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ),
        'og:description' => $description,
        'og:url'         => $canonical,
        'og:image'       => $image,
    );
    foreach ( array_filter( $tags ) as $property => $content ) {
        printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), 'og:url' === $property || 'og:image' === $property ? esc_url( $content ) : esc_attr( $content ) );
    }
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";

    // Tells Google the site's name, so results show "EC World Trading", and who runs it.
    if ( is_front_page() ) {
        $schema = array(
            '@context' => 'https://schema.org',
            '@graph'   => array(
                array(
                    '@type' => 'WebSite',
                    'name'  => ECWT_BRAND,
                    'url'   => home_url( '/' ),
                ),
                array(
                    '@type'     => 'Organization',
                    'name'      => ECWT_BRAND,
                    'legalName' => 'E.C. World Trading Corporation',
                    'url'       => home_url( '/' ),
                    'telephone' => '+1-718-821-1369',
                    'faxNumber' => '+1-718-821-1311',
                    'email'     => 'info@ecworldtrading.com',
                    'address'   => array(
                        '@type'           => 'PostalAddress',
                        'streetAddress'   => '55 Onderdonk Ave',
                        'addressLocality' => 'Ridgewood',
                        'addressRegion'   => 'NY',
                        'postalCode'      => '11385',
                        'addressCountry'  => 'US',
                    ),
                ),
            ),
        );
        printf( '<script type="application/ld+json">%s</script>' . "\n", wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
    }
}, 1 );

// Login, Cart, and catalog search results stay out of search engines; their links are still followed.
add_filter( 'wp_robots', function ( $robots ) {
    $slug = ecworldtrading_virtual_page();
    $skip = ( $slug && ! empty( ecworldtrading_virtual_pages()[ $slug ]['noindex'] ) )
        || ( ecworldtrading_is_catalog() && '' !== ecworldtrading_search_text() );
    if ( $skip ) {
        $robots['noindex'] = true;
        $robots['follow'] = true;
    }
    return $robots;
} );

/*
 * The SEO box in the page, post, and product editors.
 */
add_action( 'add_meta_boxes', function () {
    add_meta_box( 'ecwt-seo', __( 'SEO', 'ecworldtrading' ), function ( $post ) {
        wp_nonce_field( 'ecwt_seo', 'ecwt_seo_nonce' );
        $title = get_post_meta( $post->ID, ECWT_SEO_TITLE_KEY, true );
        $description = get_post_meta( $post->ID, ECWT_SEO_DESCRIPTION_KEY, true );
        ?>
        <p>
            <label for="ecwt-seo-title"><strong><?php esc_html_e( 'Search title', 'ecworldtrading' ); ?></strong></label><br>
            <span class="description"><?php echo esc_html( sprintf( __( 'Shown as “%s - …”. Leave blank to use the page title.', 'ecworldtrading' ), ECWT_BRAND ) ); ?></span>
            <input type="text" class="widefat" id="ecwt-seo-title" name="ecwt_seo_title" value="<?php echo esc_attr( $title ); ?>">
        </p>
        <p>
            <label for="ecwt-seo-description"><strong><?php esc_html_e( 'Search description', 'ecworldtrading' ); ?></strong></label><br>
            <span class="description"><?php esc_html_e( 'About 150 characters. Leave blank to use the excerpt or the start of the content.', 'ecworldtrading' ); ?></span>
            <textarea class="widefat" id="ecwt-seo-description" name="ecwt_seo_description" rows="3"><?php echo esc_textarea( $description ); ?></textarea>
        </p>
        <?php
    }, ecworldtrading_seo_post_types(), 'normal', 'low' );
} );

add_action( 'save_post', function ( $post_id ) {
    if ( ! isset( $_POST['ecwt_seo_nonce'] )
        || ! wp_verify_nonce( sanitize_key( $_POST['ecwt_seo_nonce'] ), 'ecwt_seo' )
        || ! in_array( get_post_type( $post_id ), ecworldtrading_seo_post_types(), true )
        || ! current_user_can( 'edit_post', $post_id )
        || wp_is_post_autosave( $post_id )
        || wp_is_post_revision( $post_id ) ) {
        return;
    }

    $fields = array(
        ECWT_SEO_TITLE_KEY       => sanitize_text_field( wp_unslash( $_POST['ecwt_seo_title'] ?? '' ) ),
        ECWT_SEO_DESCRIPTION_KEY => sanitize_textarea_field( wp_unslash( $_POST['ecwt_seo_description'] ?? '' ) ),
    );
    foreach ( $fields as $key => $value ) {
        if ( '' === $value ) {
            delete_post_meta( $post_id, $key );
        } else {
            update_post_meta( $post_id, $key, $value );
        }
    }
} );
