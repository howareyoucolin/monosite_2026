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
list( $images, $gallery_block, $has_saved_gallery ) = $is_product
    ? ecworldtrading_product_gallery( $product_id )
    : array( array(), null, false );
$featured_image_id = $is_product ? (int) get_post_thumbnail_id( $product_id ) : 0;
$demo_thumbnail_id = (int) get_post_meta( $product_id, 'ecwt_demo_thumbnail_id', true );
$show_demo_gallery = ! $gallery_block && ! $has_saved_gallery && ( ! $is_product || (
    'five-tier-tower-lucky-bamboo' === get_post_field( 'post_name', $product_id )
    && ( ! $featured_image_id || $featured_image_id === $demo_thumbnail_id )
) );

if ( $show_demo_gallery ) {
    $demo_images = array(
        'monstera-cutout.webp'     => 'Monstera',
        'zz-cutout.webp'           => 'ZZ Plant',
        'spider-plant-cutout.webp' => 'Spider Plant',
        'peace-lily-cutout.webp'   => 'Peace Lily',
    );
    $images = array();
    foreach ( $demo_images as $file => $name ) {
        $url = get_theme_file_uri( 'assets/images/' . $file );
        $images[] = array(
            'large' => array( $url, 720, 720 ),
            'image' => $url,
            'alt'   => $name . ' in a charcoal nursery pot',
        );
    }
}
?>
  <main class="shell bamboo-product" id="main">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
      <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
      <span aria-hidden="true">/</span>
      <a href="<?php echo esc_url( ecworldtrading_products_url() ); ?>">All Plants</a>
      <span aria-hidden="true">/</span>
      <span aria-current="page"><?php echo esc_html( $product_title ); ?></span>
    </nav>

    <div class="bamboo-overview<?php echo $images ? '' : ' bamboo-overview-text'; ?>">
      <?php if ( $images ) : ?>
        <?php
        $main_image = $images[0];
        // The photo is at most 500px wide, 370px once the page is one column (single.css).
        $photo_sizes = '(max-width: 740px) 370px, (max-width: 1200px) 42vw, 500px';
        $srcset = function ( $image ) {
            return empty( $image['id'] ) ? '' : (string) wp_get_attachment_image_srcset( $image['id'], 'large' );
        };
        $main_srcset = $srcset( $main_image );
        ?>
        <div class="bamboo-gallery">
          <figure class="bamboo-photo">
            <img id="bamboo-main-photo" src="<?php echo esc_url( $main_image['large'][0] ); ?>"<?php if ( $main_srcset ) : ?> srcset="<?php echo esc_attr( $main_srcset ); ?>"<?php endif; ?> sizes="<?php echo esc_attr( $photo_sizes ); ?>" alt="<?php echo esc_attr( $main_image['alt'] ); ?>" width="<?php echo esc_attr( $main_image['large'][1] ); ?>" height="<?php echo esc_attr( $main_image['large'][2] ); ?>" fetchpriority="high" decoding="async">
            <?php if ( $show_demo_gallery ) : ?>
              <figcaption>Demo photos</figcaption>
            <?php endif; ?>
          </figure>
          <?php if ( count( $images ) > 1 ) : ?>
            <div class="bamboo-thumbnails" role="group" aria-label="Choose a product photo" data-bamboo-thumbnails hidden>
              <?php foreach ( $images as $index => $image ) : ?>
                <button type="button" aria-controls="bamboo-main-photo" aria-pressed="<?php echo 0 === $index ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( sprintf( 'View photo %d', $index + 1 ) ); ?>"
                  data-full-src="<?php echo esc_url( $image['large'][0] ); ?>" data-srcset="<?php echo esc_attr( $srcset( $image ) ); ?>" data-width="<?php echo esc_attr( $image['large'][1] ); ?>" data-height="<?php echo esc_attr( $image['large'][2] ); ?>">
                  <img src="<?php echo esc_url( $image['image'] ); ?>" alt="<?php echo esc_attr( $image['alt'] ); ?>" width="150" height="150" loading="lazy" decoding="async">
                </button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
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
          <a class="ordering-link" href="<?php echo esc_url( ecworldtrading_page_url( 'wholesale-inquiry' ) ); ?>">Request wholesale access <span aria-hidden="true">→</span></a>
        </div>
        <?php if ( $is_product ) : ?>
          <div class="bamboo-copy">
            <?php while ( have_posts() ) : the_post(); ?>
              <?php
              if ( $gallery_block ) {
                  $remove_gallery_block = function ( $content ) use ( $gallery_block ) {
                      $blocks = parse_blocks( $content );
                      foreach ( $blocks as $index => $block ) {
                          if ( $block === $gallery_block ) {
                              unset( $blocks[ $index ] );
                              return serialize_blocks( $blocks );
                          }
                      }
                      return $content;
                  };
                  add_filter( 'the_content', $remove_gallery_block, 5 );
              }
              the_content();
              if ( $gallery_block ) {
                  remove_filter( 'the_content', $remove_gallery_block, 5 );
              }
              ?>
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
