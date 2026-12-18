<?php
get_header();
$catalog_query = array(
    'post_type'      => 'ecwt_product',
    'post_status'    => 'publish',
    'posts_per_page' => 8,
    'orderby'        => array( 'date' => 'DESC', 'ID' => 'DESC' ),
);
// Featured Plants: the 8 newest products ticked "Show in Featured Plants". New Arrivals: the 8 newest products.
$collections = array(
    'featured' => array(
        'label'    => __( 'Featured Plants', 'ecworldtrading' ),
        'products' => get_posts( array_merge( $catalog_query, array( 'meta_key' => 'ecwt_featured', 'meta_value' => '1' ) ) ),
        'empty'    => __( 'No featured plants are available yet.', 'ecworldtrading' ),
    ),
    'new'      => array(
        'label'    => __( 'New Arrivals', 'ecworldtrading' ),
        'products' => get_posts( $catalog_query ),
        'empty'    => __( 'No plants are available yet.', 'ecworldtrading' ),
    ),
);
$product_ids = array();
foreach ( $collections as $collection ) {
    $product_ids = array_merge( $product_ids, wp_list_pluck( $collection['products'], 'ID' ) );
}
$prices = $product_ids ? ecwt_get_product_prices( array_unique( $product_ids ) ) : array();
?>
  <main class="home-page" id="main">
    <div class="home-hero">
      <div class="home-intro shell">
        <section class="brand-intro" aria-labelledby="intro-title">
          <h1 id="intro-title">Wholesale plants for retailers</h1>
          <p>EC World Trading supplies tropical foliage and easy-care houseplants to garden centers, plant shops, and independent retailers.</p>
        </section>
        <?php get_template_part( 'template-parts/work-with-us' ); ?>
        <?php get_template_part( 'template-parts/wholesale-form', null, array( 'id' => 'wholesale' ) ); ?>
      </div>
    </div>

    <section class="catalog shell" id="plants" aria-label="Plant catalog">
      <div class="catalog-tabs" role="tablist" aria-label="Plant collections" data-catalog-tabs>
        <?php foreach ( $collections as $key => $collection ) : ?>
          <?php $selected = 'featured' === $key; ?>
          <button id="tab-<?php echo esc_attr( $key ); ?>" type="button" role="tab" aria-selected="<?php echo $selected ? 'true' : 'false'; ?>" aria-controls="panel-<?php echo esc_attr( $key ); ?>"<?php if ( ! $selected ) : ?> tabindex="-1"<?php endif; ?>><?php echo esc_html( $collection['label'] ); ?></button>
        <?php endforeach; ?>
      </div>
      <?php get_template_part( 'template-parts/cart-confirmation' ); ?>
      <?php foreach ( $collections as $key => $collection ) : ?>
        <div class="catalog-panel" id="panel-<?php echo esc_attr( $key ); ?>" role="tabpanel" aria-labelledby="tab-<?php echo esc_attr( $key ); ?>" tabindex="0"<?php if ( 'featured' !== $key ) : ?> hidden<?php endif; ?>>
          <?php if ( $collection['products'] ) : ?>
            <div class="plant-grid">
              <?php
              foreach ( $collection['products'] as $product ) {
                  get_template_part( 'template-parts/product-card', null, array( 'product' => $product, 'prices' => $prices, 'heading' => 'h3' ) );
              }
              ?>
            </div>
          <?php else : ?>
            <p class="catalog-results"><?php echo esc_html( $collection['empty'] ); ?></p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <div class="catalog-more-controls">
        <a class="catalog-more" href="<?php echo esc_url( ecworldtrading_products_url() ); ?>"><?php esc_html_e( 'View all plants', 'ecworldtrading' ); ?> <span aria-hidden="true">→</span></a>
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
          <a class="ordering-link inquiry-page-link" href="<?php echo esc_url( ecworldtrading_page_url( 'wholesale-inquiry' ) ); ?>">Open inquiry form <span aria-hidden="true">→</span></a>
          <a class="ordering-link inquiry-form-link" href="#wholesale">Open inquiry form <span aria-hidden="true">→</span></a>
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
