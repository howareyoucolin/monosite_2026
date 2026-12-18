<?php
get_header();
global $wp_query;

$request = ecworldtrading_catalog_request();
$search = $request['search'];
$current = $request['category'];
$heading = $current ? $current->name : __( 'All Plants', 'ecworldtrading' );
$products_url = ecworldtrading_products_url();

$terms = get_terms( array(
    'taxonomy'   => 'ecwt_product_category',
    'hide_empty' => true,
    'pad_counts' => true,
) );
$children = array();
foreach ( is_array( $terms ) ? $terms : array() as $term ) {
    $children[ $term->parent ][] = $term;
}
$all_count = (int) wp_count_posts( 'ecwt_product' )->publish;
$all_url = '' !== $search ? add_query_arg( 'q', rawurlencode( $search ), $products_url ) : $products_url;

$prices = $wp_query->posts ? ecwt_get_product_prices( wp_list_pluck( $wp_query->posts, 'ID' ) ) : array();
$pages = paginate_links( array(
    'type'      => 'array',
    'mid_size'  => 1,
    'prev_text' => '<span aria-hidden="true">‹</span><span class="screen-reader-text">' . esc_html__( 'Previous page', 'ecworldtrading' ) . '</span>',
    'next_text' => '<span aria-hidden="true">›</span><span class="screen-reader-text">' . esc_html__( 'Next page', 'ecworldtrading' ) . '</span>',
) );
$pagination = function ( $label, $class = '' ) use ( $pages ) {
    if ( ! $pages ) {
        return;
    }
    printf( '<nav class="products-pagination%s" aria-label="%s">%s</nav>', esc_attr( $class ), esc_attr( $label ), implode( '', $pages ) );
};

$found = (int) $wp_query->found_posts;
if ( '' !== $search ) {
    $results = $found
        /* translators: 1: number of plants, 2: search text */
        ? sprintf( _n( '%1$s plant found for “%2$s”.', '%1$s plants found for “%2$s”.', $found, 'ecworldtrading' ), number_format_i18n( $found ), $search )
        /* translators: %s: search text */
        : sprintf( __( 'No plants found for “%s”.', 'ecworldtrading' ), $search );
} else {
    $results = $found ? '' : __( 'No plants are available in this category yet.', 'ecworldtrading' );
}
?>
  <main class="shell products-catalog" id="main">
    <aside class="products-sidebar" aria-labelledby="categories-title">
      <details class="category-filter" open>
        <summary>
          <h2 id="categories-title"><?php esc_html_e( 'Categories', 'ecworldtrading' ); ?></h2>
          <span class="category-filter-current"><?php echo esc_html( $heading ); ?></span>
        </summary>
      <ul class="category-tree">
        <li>
          <a class="category-label<?php echo $current ? '' : ' category-current'; ?>" href="<?php echo esc_url( $all_url ); ?>"<?php if ( ! $current ) : ?> aria-current="page"<?php endif; ?>>
            <?php esc_html_e( 'All Plants', 'ecworldtrading' ); ?> <span class="category-count">(<?php echo esc_html( number_format_i18n( $all_count ) ); ?>)</span>
          </a>
        </li>
        <?php ecworldtrading_category_tree( $children, 0, $current ? $current->term_id : 0, $search ); ?>
      </ul>
      </details>
      <?php // A dropdown on phones and tablets (closed before first paint), always open on wide screens. Without JavaScript it stays open. ?>
      <script>
        (() => {
          const filter = document.currentScript.previousElementSibling;
          const narrow = matchMedia('(max-width: 860px)');
          filter.open = !narrow.matches;
          narrow.addEventListener('change', () => { filter.open = !narrow.matches; });
          filter.querySelector('summary').addEventListener('click', (event) => { if (!narrow.matches) event.preventDefault(); });
        })();
      </script>
    </aside>

    <section class="products-list" aria-labelledby="products-title">
      <div class="products-list-heading">
        <h1 id="products-title"><?php echo esc_html( $heading ); ?></h1>
        <?php $pagination( __( 'Product pages', 'ecworldtrading' ) ); ?>
      </div>
      <?php if ( '' !== $results ) : ?>
        <p class="catalog-results" role="status"><?php echo esc_html( $results ); ?></p>
      <?php endif; ?>
      <?php get_template_part( 'template-parts/cart-confirmation' ); ?>

      <?php if ( have_posts() ) : ?>
        <div class="plant-grid">
          <?php
          while ( have_posts() ) {
              the_post();
              get_template_part( 'template-parts/product-card', null, array( 'product' => get_post(), 'prices' => $prices ) );
          }
          ?>
        </div>
      <?php endif; ?>

      <?php $pagination( __( 'Product pages, bottom', 'ecworldtrading' ), ' products-pagination-bottom' ); ?>
    </section>
  </main>
<?php get_footer(); ?>
