<?php
get_header();
$is_product = is_singular( 'ecwt_product' );
$product_id = get_queried_object_id();
$product_title = $is_product ? get_the_title( $product_id ) : 'Five-Tier Tower Lucky Bamboo';
$item_number = $is_product ? ( ecwt_get_product_details( $product_id )['item_number'] ?? '' ) : 'L5';
$product_terms = $is_product ? get_the_terms( $product_id, 'ecwt_product_category' ) : false;
$categories = $is_product
    ? ( is_array( $product_terms ) ? implode( ', ', wp_list_pluck( $product_terms, 'name' ) ) : '' )
    : 'Lucky Bamboo, Tier Bamboo';
$featured_image_id = $is_product ? (int) get_post_thumbnail_id( $product_id ) : 0;
$demo_thumbnail_id = (int) get_post_meta( $product_id, 'ecwt_demo_thumbnail_id', true );
$show_demo_gallery = ! $is_product || (
    'five-tier-tower-lucky-bamboo' === get_post_field( 'post_name', $product_id )
    && ( ! $featured_image_id || $featured_image_id === $demo_thumbnail_id )
);
?>
  <main class="shell bamboo-product" id="main">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
      <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
      <span aria-hidden="true">/</span>
      <a href="<?php echo esc_url( ecworldtrading_published_url( 'products' ) ?: home_url( '/#plants' ) ); ?>">All Plants</a>
      <span aria-hidden="true">/</span>
      <span aria-current="page"><?php echo esc_html( $product_title ); ?></span>
    </nav>

    <div class="bamboo-overview<?php echo $featured_image_id || $show_demo_gallery ? '' : ' bamboo-overview-text'; ?>">
      <?php if ( $featured_image_id && ! $show_demo_gallery ) : ?>
        <figure class="bamboo-photo">
          <?php echo get_the_post_thumbnail( $product_id, 'large' ); ?>
        </figure>
      <?php elseif ( $show_demo_gallery ) : ?>
      <div class="bamboo-gallery">
        <figure class="bamboo-photo">
          <img id="bamboo-main-photo" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/monstera-cutout.webp' ) ); ?>" alt="Monstera in a charcoal nursery pot" width="720" height="720" fetchpriority="high">
          <figcaption>Demo photos</figcaption>
        </figure>
        <div class="bamboo-thumbnails" role="group" aria-label="Choose a demo photo" data-bamboo-thumbnails hidden>
          <button type="button" aria-controls="bamboo-main-photo" aria-pressed="true">
            <img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/monstera-cutout.webp' ) ); ?>" alt="Monstera in a charcoal nursery pot" width="720" height="720">
          </button>
          <button type="button" aria-controls="bamboo-main-photo" aria-pressed="false">
            <img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/zz-cutout.webp' ) ); ?>" alt="ZZ Plant in a charcoal nursery pot" width="720" height="720">
          </button>
          <button type="button" aria-controls="bamboo-main-photo" aria-pressed="false">
            <img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/spider-plant-cutout.webp' ) ); ?>" alt="Spider Plant in a charcoal nursery pot" width="720" height="720">
          </button>
          <button type="button" aria-controls="bamboo-main-photo" aria-pressed="false">
            <img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/peace-lily-cutout.webp' ) ); ?>" alt="Peace Lily in a charcoal nursery pot" width="720" height="720">
          </button>
        </div>
      </div>
      <?php endif; ?>
      <div class="bamboo-summary">
        <h1><?php echo esc_html( $product_title ); ?></h1>
        <?php if ( '' !== $item_number || '' !== $categories ) : ?>
          <dl class="bamboo-facts">
            <?php if ( '' !== $item_number ) : ?>
              <div><dt>Item number</dt><dd><?php echo esc_html( $item_number ); ?></dd></div>
            <?php endif; ?>
            <?php if ( '' !== $categories ) : ?>
              <div><dt>Categories</dt><dd><?php echo esc_html( $categories ); ?></dd></div>
            <?php endif; ?>
          </dl>
        <?php endif; ?>
        <div class="price-panel bamboo-pricing">
          <h2>Wholesale pricing</h2>
          <p>Available to approved trade accounts.</p>
          <a class="ordering-link" href="<?php echo esc_url( home_url( '/#wholesale' ) ); ?>">Request wholesale access <span aria-hidden="true">→</span></a>
        </div>
        <?php if ( $is_product ) : ?>
          <div class="bamboo-copy">
            <?php while ( have_posts() ) : the_post(); ?>
              <?php the_content(); ?>
            <?php endwhile; ?>
          </div>
        <?php else : ?>
        <div class="bamboo-copy">
          <p>With its tiered shape and bright green foliage, lucky bamboo makes an easy-care display for homes, offices, and businesses. Traditionally associated with good luck, prosperity, happiness, and positive energy, it’s a popular gift for birthdays, housewarmings, holidays, and grand openings.</p>
          <p>This beginner-friendly plant grows in water without soil and tolerates lower light.</p>
          <p><strong>Light and placement.</strong> Choose bright, indirect light. Keep it away from direct sun, cold drafts, and heating vents at 65–85°F (18–29°C).</p>
          <p><strong>Water.</strong> Use distilled, purified, or suitable filtered water and change it every 7–10 days.</p>
          <p><strong>Upkeep.</strong> Clean the container regularly and remove yellow or damaged leaves. If needed, add a little highly diluted liquid fertilizer every 2–3 months.</p>
        </div>
        <table class="bamboo-dimensions">
          <caption>Dimensions</caption>
          <tbody>
            <tr><th scope="row">Overall height</th><td>14 in.</td></tr>
            <tr><th scope="row">Overall width</th><td>6 in.</td></tr>
            <tr><th scope="row">Base diameter</th><td>4 in.</td></tr>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>
  </main>
<?php get_footer(); ?>
