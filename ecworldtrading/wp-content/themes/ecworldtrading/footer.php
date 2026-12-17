    <footer class="site-footer">
        <div class="shell footer-inner">
            <div class="footer-contact">
                <a class="footer-wordmark" href="<?php echo esc_url( home_url( '/' ) ); ?>">E.C. World Trading Corporation</a>
                <address class="footer-address">
                    <span>55 Onderdonk Ave, Ridgewood, NY 11385</span>
                    <span>Phone <a href="tel:+17188211369">718-821-1369</a></span>
                    <span>Fax 718-821-1311</span>
                    <a href="mailto:info@ecworldtrading.com">info@ecworldtrading.com</a>
                </address>
            </div>
            <nav class="footer-nav" aria-label="<?php esc_attr_e( 'Footer navigation', 'ecworldtrading' ); ?>">
                <a href="<?php echo esc_url( ecworldtrading_products_url() ); ?>"<?php if ( ecworldtrading_is_catalog() ) : ?> aria-current="page"<?php endif; ?>>All Plants</a>
                <a href="<?php echo esc_url( ecworldtrading_published_url( 'about-us' ) ?: home_url( '/#intro-title' ) ); ?>"<?php if ( is_page( 'about-us' ) ) : ?> aria-current="page"<?php endif; ?>>About Us</a>
                <a href="<?php echo esc_url( ecworldtrading_page_url( 'wholesale-inquiry' ) ); ?>"<?php if ( 'wholesale-inquiry' === ecworldtrading_virtual_page() ) : ?> aria-current="page"<?php endif; ?>>Wholesale Inquiry</a>
                <a href="<?php echo esc_url( ecworldtrading_page_url( 'contact' ) ); ?>"<?php if ( 'contact' === ecworldtrading_virtual_page() ) : ?> aria-current="page"<?php endif; ?>>Contact Us</a>
            </nav>
            <p class="footer-copyright">© <?php echo esc_html( wp_date( 'Y' ) ); ?> EC World Trading</p>
        </div>
    </footer>
    <?php wp_footer(); ?>
</body>
</html>
