<?php
/**
 * Contact Us, served at /contact/ by the theme (see ecworldtrading_virtual_pages()); no page is needed in wp-admin.
 * Contact rows and a Google Map on the left, the "Work with us" card on the right.
 */

get_header();

$address = '55 Onderdonk Ave, Ridgewood, NY 11385';
$map_query = rawurlencode( $address );
$icon = function ( $paths ) {
    return '<svg class="contact-icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">' . $paths . '</svg>';
};
$rows = array(
    array(
        'label' => __( 'Address', 'ecworldtrading' ),
        'icon'  => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'value' => 'E.C. World Trading Corporation<br>' . esc_html( $address )
            . '<a class="contact-directions" href="' . esc_url( 'https://www.google.com/maps/search/?api=1&query=' . $map_query ) . '" target="_blank" rel="noopener">'
            . esc_html__( 'Get directions', 'ecworldtrading' ) . ' <span aria-hidden="true">↗</span></a>',
    ),
    array(
        'label' => __( 'Phone', 'ecworldtrading' ),
        'icon'  => '<path d="M5 3.5h3.2l1.6 4.2-2.1 1.4a11.5 11.5 0 0 0 7.2 7.2l1.4-2.1 4.2 1.6V19a1.5 1.5 0 0 1-1.6 1.5C10.4 20 4 13.6 3.5 5.1A1.5 1.5 0 0 1 5 3.5z"/>',
        'value' => '<a href="tel:+17188211369">718-821-1369</a>',
    ),
    array(
        'label' => __( 'Fax', 'ecworldtrading' ),
        'icon'  => '<path d="M7 9V3.5h10V9"/><rect x="3.5" y="9" width="17" height="8" rx="1.5"/><path d="M7 14h10v6.5H7z"/>',
        'value' => '718-821-1311',
    ),
    array(
        'label' => __( 'Email', 'ecworldtrading' ),
        'icon'  => '<rect x="3.5" y="5.5" width="17" height="13" rx="1.5"/><path d="m4 7 8 6 8-6"/>',
        'value' => '<a href="mailto:info@ecworldtrading.com">info@ecworldtrading.com</a>',
    ),
);
?>
  <main class="shell plain-page" id="main">
      <header class="plain-page-heading">
        <h1><?php esc_html_e( 'Contact Us', 'ecworldtrading' ); ?></h1>
        <p><?php esc_html_e( 'Questions about the catalog, orders, or a trade account? Get in touch with our team.', 'ecworldtrading' ); ?></p>
      </header>

      <div class="page-columns">
        <div>
          <ul class="contact-rows" role="list">
            <?php foreach ( $rows as $row ) : ?>
              <li>
                <?php echo $icon( $row['icon'] ); // Static markup defined above. ?>
                <div>
                  <h2><?php echo esc_html( $row['label'] ); ?></h2>
                  <p><?php echo wp_kses_post( $row['value'] ); ?></p>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>

          <div class="contact-map">
            <?php $segments = str_repeat( '<i></i>', 9 ); ?>
            <div class="contact-map-placeholder" aria-hidden="true">
              <span class="contact-map-loader"><?php echo $segments; ?><span class="contact-map-loader-fill"><?php echo $segments; ?></span></span>
            </div>
            <template>
              <iframe onload="this.parentNode.classList.add('is-loaded')" src="<?php echo esc_url( 'https://www.google.com/maps?q=' . $map_query . '&output=embed' ); ?>" title="<?php esc_attr_e( 'Map of E.C. World Trading in Ridgewood, New York', 'ecworldtrading' ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            </template>
            <script>
              {
                const template = document.currentScript.previousElementSibling;
                const map = template.content.querySelector("iframe");
                const container = template.parentElement;
                const source = map.src;
                const mobile = window.matchMedia("(max-width: 740px)");
                let timer;

                function loadMap() {
                  container.classList.remove("is-loaded");
                  map.src = mobile.matches ? source + "&z=14" : source;
                }

                loadMap();
                template.replaceWith(map);

                // Recenter the embed once the responsive layout settles.
                let width = container.clientWidth;
                let height = container.clientHeight;
                new ResizeObserver(() => {
                  if (width === container.clientWidth && height === container.clientHeight) return;
                  width = container.clientWidth;
                  height = container.clientHeight;
                  clearTimeout(timer);
                  timer = setTimeout(loadMap, 350);
                }).observe(container);
              }
            </script>
            <noscript>
              <style>.contact-map-placeholder { display: none; }</style>
              <iframe src="<?php echo esc_url( 'https://www.google.com/maps?q=' . $map_query . '&output=embed' ); ?>" title="<?php esc_attr_e( 'Map of E.C. World Trading in Ridgewood, New York', 'ecworldtrading' ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            </noscript>
          </div>

        </div>
        <aside class="page-aside">
          <?php get_template_part( 'template-parts/work-with-us' ); ?>
        </aside>
      </div>
  </main>
<?php get_footer(); ?>
