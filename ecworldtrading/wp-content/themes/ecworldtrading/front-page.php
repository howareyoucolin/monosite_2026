<?php
get_header();
$catalog_query = array(
    'post_type'   => 'ecwt_product',
    'post_status' => 'publish',
    'orderby'     => array( 'date' => 'DESC', 'ID' => 'DESC' ),
);
$featured = get_posts( array_merge( $catalog_query, array(
    'posts_per_page' => -1,
    'meta_key'       => 'ecwt_featured',
    'meta_value'     => '1',
) ) );
$arrivals = get_posts( array_merge( $catalog_query, array( 'posts_per_page' => 8 ) ) );
$featured_ids = array_fill_keys( wp_list_pluck( $featured, 'ID' ), true );
$arrival_ids = array_fill_keys( wp_list_pluck( $arrivals, 'ID' ), true );
$products = array_column( $featured, null, 'ID' ) + array_column( $arrivals, null, 'ID' );
$prices = $products ? ecwt_get_product_prices( array_keys( $products ) ) : array();

uasort( $products, function ( $first, $second ) {
    return strcmp( $second->post_date, $first->post_date ) ?: $second->ID <=> $first->ID;
} );

$featured_count = 0;
?>
  <main class="home-page" id="main">
    <div class="home-hero">
      <div class="home-intro shell">
        <section class="brand-intro" aria-labelledby="intro-title">
          <h1 id="intro-title">Wholesale plants for retailers</h1>
          <p>EC World Trading supplies tropical foliage and easy-care houseplants to garden centers, plant shops, and independent retailers.</p>
        </section>
        <section class="inquiry" id="wholesale" aria-labelledby="inquiry-title">
          <header class="inquiry-heading">
            <h2 id="inquiry-title">Wholesale inquiry</h2>
            <p>Apply for a trade account to view wholesale prices. Anyone can browse plants, and approved members can sign in to see pricing.</p>
          </header>
          <form class="inquiry-form" method="dialog" data-inquiry-form>
            <label class="inquiry-wide" for="inquiry-company">
              Company name
              <input id="inquiry-company" name="company" type="text" autocomplete="organization" required>
            </label>
            <label for="inquiry-last-name">
              Last name
              <input id="inquiry-last-name" name="last_name" type="text" autocomplete="family-name" required>
            </label>
            <label for="inquiry-first-name">
              First name
              <input id="inquiry-first-name" name="first_name" type="text" autocomplete="given-name" required>
            </label>
            <label for="inquiry-email">
              Email address
              <input id="inquiry-email" name="email" type="email" autocomplete="email" required>
            </label>
            <label for="inquiry-phone">
              Phone number
              <input id="inquiry-phone" name="phone" type="tel" autocomplete="tel" required>
            </label>
            <label class="inquiry-wide" for="inquiry-address">
              Address
              <textarea id="inquiry-address" name="address" autocomplete="street-address" rows="2" required></textarea>
            </label>
            <label class="inquiry-wide" for="inquiry-message">
              <span>Additional message <span class="inquiry-optional">(optional)</span></span>
              <textarea id="inquiry-message" name="message" rows="2"></textarea>
            </label>
            <label for="inquiry-username">
              Username
              <input id="inquiry-username" name="username" type="text" autocomplete="username" autocapitalize="none" required>
            </label>
            <label for="inquiry-password">
              Password
              <input id="inquiry-password" name="password" type="password" autocomplete="new-password" required>
            </label>
            <div class="inquiry-actions inquiry-wide">
              <button class="button" type="submit">Request wholesale access <span aria-hidden="true">↗</span></button>
              <p class="inquiry-status" role="status" data-inquiry-status>Demo form for design review.</p>
            </div>
          </form>
        </section>
      </div>
    </div>

    <section class="catalog shell" id="plants" aria-label="Plant catalog">
      <div class="catalog-tabs" role="tablist" aria-label="Plant collections">
        <button id="tab-featured" type="button" role="tab" aria-selected="true" aria-controls="plant-collection" data-catalog-tab="featured">Featured Plants</button>
        <button id="tab-new-arrivals" type="button" role="tab" aria-selected="false" aria-controls="plant-collection" tabindex="-1" data-catalog-tab="new">New Arrivals</button>
      </div>
      <div class="catalog-panel" id="plant-collection" role="tabpanel" aria-labelledby="tab-featured" tabindex="0">
        <p class="catalog-results" role="status" data-catalog-results<?php if ( $featured ) : ?> hidden<?php endif; ?>><?php if ( ! $featured ) : ?>No featured plants are available yet.<?php endif; ?></p>
        <p class="cart-status" role="status" data-cart-status></p>
        <div class="plant-grid" id="featured-grid">
          <?php foreach ( $products as $product ) : ?>
            <?php
            $product_id = $product->ID;
            $title = get_the_title( $product );
            $has_price = isset( $prices[ $product_id ] );
            $price_label = $has_price
                ? '$' . number_format_i18n( (float) $prices[ $product_id ], 2 )
                : __( 'Price on request', 'ecworldtrading' );
            $is_featured = isset( $featured_ids[ $product_id ] );
            $collections = $is_featured ? array( 'featured' ) : array();
            if ( isset( $arrival_ids[ $product_id ] ) ) {
                $collections[] = 'new';
            }
            $visible = $is_featured && ++$featured_count <= 8;
            $terms = get_the_terms( $product_id, 'ecwt_product_category' );
            $categories = is_array( $terms ) ? implode( ' ', wp_list_pluck( $terms, 'slug' ) ) : '';
            $search_text = wp_strip_all_tags( $product->post_content, true );
            ?>
            <article class="plant-card" data-product-id="<?php echo esc_attr( $product_id ); ?>" data-search="<?php echo esc_attr( $search_text ); ?>" data-categories="<?php echo esc_attr( $categories ); ?>" data-collections="<?php echo esc_attr( implode( ' ', $collections ) ); ?>"<?php if ( ! $visible ) : ?> hidden<?php endif; ?>>
              <a href="<?php echo esc_url( get_permalink( $product ) ); ?>">
                <div class="card-photo">
                  <?php if ( has_post_thumbnail( $product_id ) ) : ?>
                    <?php echo get_the_post_thumbnail( $product_id, 'medium_large', array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
                  <?php endif; ?>
                </div>
                <div class="card-copy">
                  <h3><?php echo esc_html( $title ); ?></h3>
                  <p class="card-price"><?php echo esc_html( $price_label ); ?></p>
                </div>
              </a>
              <button class="card-cart" type="button" data-add-to-cart aria-label="<?php echo esc_attr( sprintf( 'Add to Cart: %s', $title ) ); ?>"<?php disabled( ! $has_price ); ?>>Add to Cart</button>
            </article>
          <?php endforeach; ?>
        </div>
        <div class="catalog-more-controls" data-catalog-more-controls hidden>
          <p class="catalog-more-copy" data-catalog-more-copy>Explore more of our plant catalog.</p>
          <button class="catalog-more" type="button" aria-controls="featured-grid" aria-expanded="false" data-catalog-more>View More Plants</button>
        </div>
      </div>
    </section>

    <section class="ordering shell" aria-labelledby="ordering-title">
      <h2 id="ordering-title">How Wholesale Ordering Works</h2>
      <ol class="ordering-steps" role="list">
        <li>
          <span class="ordering-icon ordering-icon-catalog" aria-hidden="true"></span>
          <h3>Browse the catalog</h3>
          <p>Explore tropical foliage and houseplants, and check the available grow pot sizes on each plant’s page.</p>
          <a class="ordering-link" href="#plants">Browse plants <span aria-hidden="true">→</span></a>
        </li>
        <li>
          <span class="ordering-icon ordering-icon-form" aria-hidden="true"></span>
          <h3>Request a wholesale account</h3>
          <p>Submit the wholesale inquiry form with your business and contact details so our team can review your application.</p>
          <a class="ordering-link" href="#wholesale">Open inquiry form <span aria-hidden="true">→</span></a>
        </li>
        <li>
          <span class="ordering-icon ordering-icon-lock" aria-hidden="true"></span>
          <h3>Sign in to view pricing</h3>
          <p>Once your account is approved, sign in to see wholesale prices as you browse the catalog.</p>
        </li>
      </ol>
    </section>
  </main>
<?php get_footer(); ?>
