<?php
$products_url = ecworldtrading_products_url();
// Plain permalinks put the archive in the query string (?post_type=ecwt_product); a GET form drops that, so resend it as fields.
wp_parse_str( (string) wp_parse_url( $products_url, PHP_URL_QUERY ), $search_fields );
$pages = array(
    'products'          => array( 'label' => __( 'All Plants', 'ecworldtrading' ), 'url' => ecworldtrading_products_url(), 'current' => ecworldtrading_is_catalog() ),
    'about-us'          => array( 'label' => __( 'About Us', 'ecworldtrading' ), 'url' => ecworldtrading_published_url( 'about-us' ) ?: home_url( '/#intro-title' ), 'current' => is_page( 'about-us' ) ),
    'wholesale-inquiry' => array( 'label' => __( 'Wholesale Inquiry', 'ecworldtrading' ), 'url' => ecworldtrading_page_url( 'wholesale-inquiry' ), 'current' => 'wholesale-inquiry' === ecworldtrading_virtual_page() ),
    'contact'           => array( 'label' => __( 'Contact Us', 'ecworldtrading' ), 'url' => ecworldtrading_page_url( 'contact' ), 'current' => 'contact' === ecworldtrading_virtual_page() ),
);
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
    <?php wp_body_open(); ?>
    <a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'ecworldtrading' ); ?></a>
    <header class="site-header">
        <div class="header-inner">
            <a class="header-wordmark" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'EC World Trading home', 'ecworldtrading' ); ?>">
                <span class="header-emblem" aria-hidden="true"></span>
                <span class="header-wordmark-text">
                    <span>EC World</span>
                    <span>Trading</span>
                </span>
            </a>
            <form class="header-search" role="search" method="get" action="<?php echo esc_url( strtok( $products_url, '?' ) ); ?>">
                <?php foreach ( $search_fields as $name => $value ) : ?>
                    <input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
                <?php endforeach; ?>
                <input type="search" name="q" value="<?php echo esc_attr( ecworldtrading_catalog_request()['search'] ); ?>" data-plant-search aria-label="<?php esc_attr_e( 'Search plants', 'ecworldtrading' ); ?>" placeholder="<?php esc_attr_e( 'Search plants…', 'ecworldtrading' ); ?>">
                <button type="submit" aria-label="<?php esc_attr_e( 'Submit plant search', 'ecworldtrading' ); ?>">
                    <span class="search-icon" aria-hidden="true"></span>
                </button>
            </form>
            <div class="header-actions">
                <details name="header-action">
                    <summary class="header-login">
                        <span class="account-icon" aria-hidden="true"></span>
                        <span class="account-label">
                            <span><?php esc_html_e( 'Sign in', 'ecworldtrading' ); ?></span>
                            <strong><?php esc_html_e( 'Account', 'ecworldtrading' ); ?></strong>
                        </span>
                    </summary>
                    <div class="header-panel">
                        <strong><?php esc_html_e( 'Trade account', 'ecworldtrading' ); ?></strong>
                        <a href="<?php echo esc_url( wp_login_url() ); ?>"><?php esc_html_e( 'Sign in', 'ecworldtrading' ); ?></a>
                        <a href="<?php echo esc_url( $pages['wholesale-inquiry']['url'] ); ?>"><?php esc_html_e( 'About wholesale access', 'ecworldtrading' ); ?></a>
                    </div>
                </details>
                <details name="header-action">
                    <summary class="header-cart" aria-label="<?php esc_attr_e( 'Shopping cart, 0 items', 'ecworldtrading' ); ?>">
                        <span class="cart-symbol" aria-hidden="true"><span class="cart-icon"></span></span>
                        <span class="cart-count" aria-hidden="true">0</span>
                    </summary>
                    <div class="header-panel">
                        <strong data-cart-heading><?php esc_html_e( 'Your cart is empty', 'ecworldtrading' ); ?></strong>
                        <ul class="cart-items" data-cart-items hidden></ul>
                        <a href="<?php echo esc_url( $pages['products']['url'] ); ?>"><?php esc_html_e( 'Browse plants', 'ecworldtrading' ); ?></a>
                    </div>
                </details>
            </div>
        </div>
        <nav class="header-nav" aria-label="<?php esc_attr_e( 'Main navigation', 'ecworldtrading' ); ?>">
            <?php if ( has_nav_menu( 'primary' ) ) : ?>
                <?php
                wp_nav_menu( array(
                    'theme_location' => 'primary',
                    'container'      => false,
                    'menu_class'     => 'header-nav-list',
                    'fallback_cb'    => false,
                    'depth'          => 1,
                ) );
                ?>
            <?php else : ?>
                <ul class="header-nav-list">
                    <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php if ( is_front_page() ) : ?> aria-current="page"<?php endif; ?>><?php esc_html_e( 'Home', 'ecworldtrading' ); ?></a></li>
                    <?php foreach ( $pages as $destination ) : ?>
                        <li>
                            <a href="<?php echo esc_url( $destination['url'] ); ?>"<?php if ( ! empty( $destination['current'] ) ) : ?> aria-current="page"<?php endif; ?>><?php echo esc_html( $destination['label'] ); ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </nav>
    </header>
