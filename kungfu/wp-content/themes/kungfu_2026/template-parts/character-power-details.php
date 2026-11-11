<?php
/** State-specific prose belongs with abilities, outside the ratings table. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$states = $args['states'];
foreach ( $states as $state ) :
	$details = array();
	foreach ( array( 'fighting_style', 'signature_technique', 'description' ) as $key ) {
		$value = trim( $state[ $key ] );
		if ( ! in_array( $value, array( '', '?', '—' ), true ) ) {
			$details[ $key ] = $value;
		}
	}
	if ( ! $details ) {
		continue;
	}
	?>
	<div class="character-profile__power-details">
		<h4><?php echo esc_html( count( $states ) > 1 || 'Base State' !== $state['name'] ? $state['name'] : 'Fighting style & techniques' ); ?></h4>
		<?php if ( isset( $details['fighting_style'] ) ) : ?>
			<p><strong>Fighting style:</strong> <?php echo nl2br( esc_html( $details['fighting_style'] ) ); ?></p>
		<?php endif; ?>
		<?php if ( isset( $details['signature_technique'] ) ) : ?>
			<p><strong>Signature technique:</strong> <?php echo nl2br( esc_html( $details['signature_technique'] ) ); ?></p>
		<?php endif; ?>
		<?php if ( isset( $details['description'] ) ) : ?>
			<?php kungfu_2026_character_prose( $details['description'] ); ?>
		<?php endif; ?>
	</div>
<?php endforeach; ?>
