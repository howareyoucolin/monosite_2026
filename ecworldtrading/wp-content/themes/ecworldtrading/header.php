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
                <a class="header-login" href="<?php echo esc_url( ecworldtrading_page_url( 'login' ) ); ?>">
                    <svg class="header-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="7" r="4"/>
                        <path d="M4 21v-1a8 6 0 0 1 16 0v1Z"/>
                    </svg>
                    <span class="account-label">
                        <span><?php esc_html_e( 'Sign in', 'ecworldtrading' ); ?></span>
                        <strong><?php esc_html_e( 'Account', 'ecworldtrading' ); ?></strong>
                    </span>
                </a>
                <a class="header-cart" href="<?php echo esc_url( ecworldtrading_page_url( 'cart' ) ); ?>" aria-label="<?php esc_attr_e( 'Shopping cart, 0 items', 'ecworldtrading' ); ?>">
                    <svg class="header-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M2 3h3l3 13h11M6 7h15l-2 6H7.5"/>
                        <circle cx="9" cy="20" r="1"/>
                        <circle cx="18" cy="20" r="1"/>
                    </svg>
                    <span class="cart-count" aria-hidden="true">0</span>
                </a>
            </div>
            <button class="menu-toggle" type="button" aria-label="<?php esc_attr_e( 'Menu', 'ecworldtrading' ); ?>" aria-controls="mobile-menu" aria-haspopup="dialog" aria-expanded="false" hidden>
                <svg class="header-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M3 5h18M3 12h18M3 19h18"/>
                </svg>
            </button>
        </div>
        <dialog id="mobile-menu" class="mobile-menu" aria-label="<?php esc_attr_e( 'Menu', 'ecworldtrading' ); ?>" closedby="any">
            <button class="menu-close" type="button" autofocus aria-label="<?php esc_attr_e( 'Close menu', 'ecworldtrading' ); ?>">
                <svg class="header-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 4l16 16M20 4L4 20"/>
                </svg>
            </button>
        </dialog>
        <nav id="main-navigation" class="header-nav" aria-label="<?php esc_attr_e( 'Main navigation', 'ecworldtrading' ); ?>">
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
