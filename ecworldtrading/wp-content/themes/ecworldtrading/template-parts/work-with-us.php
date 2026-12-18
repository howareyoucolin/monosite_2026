<?php
// "Work with us" card shared by the mobile homepage and the About and Contact pages.
?>
<section class="work-card" aria-labelledby="work-card-title">
  <h2 id="work-card-title"><?php esc_html_e( 'Work with us', 'ecworldtrading' ); ?></h2>
  <p><?php esc_html_e( 'Apply for a trade account to see wholesale prices, or get in touch with our team about orders and availability.', 'ecworldtrading' ); ?></p>
  <a class="work-card-button" href="<?php echo esc_url( ecworldtrading_page_url( 'wholesale-inquiry' ) ); ?>"><?php esc_html_e( 'Request wholesale access', 'ecworldtrading' ); ?> <span aria-hidden="true">↗</span></a>
</section>
