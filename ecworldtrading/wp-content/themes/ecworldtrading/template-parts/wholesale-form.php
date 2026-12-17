<?php
/**
 * Wholesale inquiry form card, used in the home hero and on the Wholesale Inquiry page.
 *
 * Args: id (anchor id for the section), show_heading (the card's own heading and intro; default true).
 */
$id = $args['id'] ?? '';
$show_heading = $args['show_heading'] ?? true;
?>
<section class="inquiry"<?php if ( $id ) : ?> id="<?php echo esc_attr( $id ); ?>"<?php endif; ?><?php if ( $show_heading ) : ?> aria-labelledby="inquiry-title"<?php else : ?> aria-label="<?php esc_attr_e( 'Wholesale inquiry form', 'ecworldtrading' ); ?>"<?php endif; ?>>
  <?php if ( $show_heading ) : ?>
    <header class="inquiry-heading">
      <h2 id="inquiry-title">Wholesale inquiry</h2>
      <p>Apply for a trade account to view wholesale prices. Anyone can browse plants, and approved members can sign in to see pricing.</p>
    </header>
  <?php endif; ?>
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
      <p class="inquiry-status" role="status" data-inquiry-status></p>
    </div>
  </form>
</section>
