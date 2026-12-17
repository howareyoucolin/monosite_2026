<?php
/**
 * Template Name: About
 *
 * The page's editor content is the story. Beside it sit the featured image (a warehouse photo), if set,
 * and the Work with us card.
 * The page excerpt, if set, is the lead under the title.
 */

get_header();

// Fetch the whole tree so pad_counts can add child-category products to each top-level count.
$categories = get_terms( array(
    'taxonomy'   => 'ecwt_product_category',
    'hide_empty' => true,
    'pad_counts' => true,
) );
$categories = is_array( $categories ) ? wp_list_filter( $categories, array( 'parent' => 0 ) ) : array();
$products_url = ecworldtrading_products_url();
?>
  <main class="about-page" id="main">
    <?php while ( have_posts() ) : the_post(); ?>
      <div class="about-hero">
        <div class="shell">
          <h1><?php the_title(); ?></h1>
          <p><?php echo esc_html( has_excerpt() ? get_the_excerpt() : __( 'Wholesale tropical foliage, easy-care houseplants, and lucky bamboo for retailers.', 'ecworldtrading' ) ); ?></p>
        </div>
      </div>

      <div class="shell page-columns">
        <div class="about-copy">
          <?php the_content(); ?>
        </div>
        <aside class="page-aside">
          <?php if ( has_post_thumbnail() ) : ?>
            <figure class="about-photo">
              <?php the_post_thumbnail( 'large', array( 'sizes' => '(max-width: 860px) 100vw, 420px' ) ); ?>
              <?php if ( get_the_post_thumbnail_caption() ) : ?>
                <figcaption><?php the_post_thumbnail_caption(); ?></figcaption>
              <?php endif; ?>
            </figure>
          <?php endif; ?>
          <?php get_template_part( 'template-parts/work-with-us' ); ?>
        </aside>
      </div>
    <?php endwhile; ?>

    <?php if ( $categories ) : ?>
      <section class="shell about-catalog" aria-labelledby="about-catalog-title">
        <h2 id="about-catalog-title"><?php esc_html_e( 'What we grow and supply', 'ecworldtrading' ); ?></h2>
        <ul class="about-categories" role="list">
          <?php foreach ( $categories as $category ) : ?>
            <li>
              <a href="<?php echo esc_url( get_term_link( $category ) ); ?>">
                <span class="about-category-name"><?php echo esc_html( $category->name ); ?></span>
                <span class="about-category-count">
                  <?php echo esc_html( sprintf( _n( '%s plant', '%s plants', $category->count, 'ecworldtrading' ), number_format_i18n( $category->count ) ) ); ?>
                  <span aria-hidden="true">→</span>
                </span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
        <a class="ordering-link" href="<?php echo esc_url( $products_url ); ?>"><?php esc_html_e( 'Browse all plants', 'ecworldtrading' ); ?> <span aria-hidden="true">→</span></a>
      </section>
    <?php endif; ?>
  </main>
<?php get_footer(); ?>
