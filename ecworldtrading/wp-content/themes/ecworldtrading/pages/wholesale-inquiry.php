<?php
/**
 * Wholesale Inquiry, served at /wholesale-inquiry/ by the theme (see ecworldtrading_virtual_pages());
 * no page is needed in wp-admin. The inquiry form on the left, how trade accounts work on the right.
 */

get_header();
?>
  <main class="shell plain-page" id="main">
    <header class="plain-page-heading">
      <h1><?php esc_html_e( 'Wholesale Inquiry', 'ecworldtrading' ); ?></h1>
      <p><?php esc_html_e( 'Apply for a trade account to view wholesale prices. Anyone can browse plants, and approved members can sign in to see pricing.', 'ecworldtrading' ); ?></p>
    </header>

    <div class="page-columns">
      <div>
        <?php get_template_part( 'template-parts/wholesale-form', null, array( 'show_heading' => false ) ); ?>
      </div>
      <aside class="page-aside">
        <section class="wholesale-steps" aria-labelledby="wholesale-steps-title">
          <h2 id="wholesale-steps-title"><?php esc_html_e( 'How it works', 'ecworldtrading' ); ?></h2>
          <ol>
            <li>
              <strong><?php esc_html_e( 'Send your inquiry', 'ecworldtrading' ); ?></strong>
              <p><?php esc_html_e( 'Fill in the form with your business and contact details.', 'ecworldtrading' ); ?></p>
            </li>
            <li>
              <strong><?php esc_html_e( 'We review your application', 'ecworldtrading' ); ?></strong>
              <p><?php esc_html_e( 'Our team checks the details and approves trade accounts for retailers.', 'ecworldtrading' ); ?></p>
            </li>
            <li>
              <strong><?php esc_html_e( 'Sign in to see pricing', 'ecworldtrading' ); ?></strong>
              <p><?php esc_html_e( 'Once approved, sign in to see wholesale prices as you browse the catalog.', 'ecworldtrading' ); ?></p>
            </li>
          </ol>
        </section>
      </aside>
    </div>
  </main>
<?php get_footer(); ?>
