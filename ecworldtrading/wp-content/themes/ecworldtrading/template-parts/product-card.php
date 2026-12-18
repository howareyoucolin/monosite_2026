<?php
/**
 * Product card, used on the home page tabs and the All Plants catalog.
 *
 * Args: product (WP_Post), prices (post ID => price, from ecwt_get_product_prices()),
 * heading ('h2' or 'h3' for the product name, to fit the page outline),
 * eager (true for cards in the first visible row, which load at once instead of lazily).
 */
$product = $args['product'];
$prices = $args['prices'] ?? array();
$heading = 'h3' === ( $args['heading'] ?? 'h2' ) ? 'h3' : 'h2';
$product_id = $product->ID;
$title = get_the_title( $product );
$has_price = isset( $prices[ $product_id ] );
$price_label = $has_price
    ? '$' . number_format_i18n( (float) $prices[ $product_id ], 2 )
    : __( 'Price on request', 'ecworldtrading' );
?>
<article class="plant-card" data-product-id="<?php echo esc_attr( $product_id ); ?>">
  <a href="<?php echo esc_url( get_permalink( $product ) ); ?>">
    <div class="card-photo">
      <?php if ( has_post_thumbnail( $product ) ) : ?>
        <?php
        // Cards are about 300px wide in the 4-column grid (catalog.css), then a third and a half of the screen.
        echo get_the_post_thumbnail( $product, 'medium_large', array(
            'alt'     => '',
            'sizes'   => '(max-width: 600px) 50vw, (max-width: 1000px) 33vw, 300px',
            'loading' => empty( $args['eager'] ) ? 'lazy' : 'eager',
        ) );
        ?>
      <?php endif; ?>
    </div>
    <div class="card-copy">
      <<?php echo $heading; ?>><?php echo esc_html( $title ); ?></<?php echo $heading; ?>>
      <p class="card-price"><?php echo esc_html( $price_label ); ?></p>
    </div>
  </a>
  <button class="card-cart" type="button" data-add-to-cart aria-label="<?php echo esc_attr( sprintf( 'Add to Cart: %s', $title ) ); ?>"<?php disabled( ! $has_price ); ?>>Add to Cart</button>
</article>
