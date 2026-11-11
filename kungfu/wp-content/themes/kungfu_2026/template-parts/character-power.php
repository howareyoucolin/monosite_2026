<?php
/** Compare any number of named power states; retain the compact single-state table. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$states = $args['states'];
$comparison = count( $states ) > 1;
$rows = kungfu_2026_character_power_ratings();
foreach ( array( 'fighting_style' => 'Fighting style', 'signature_technique' => 'Signature technique', 'description' => 'Description / activation' ) as $key => $label ) {
	if ( array_filter( array_column( $states, $key ), 'strlen' ) ) {
		$rows[ $key ] = array( 'label' => $label );
	}
}
$show_names = $comparison || 'Base State' !== $states[0]['name'];
?>
<div class="character-power<?php echo $comparison ? ' character-power--comparison' : ''; ?>"<?php if ( $comparison ) : ?> role="region" aria-label="Power state comparison" tabindex="0" style="--power-state-count: <?php echo (int) count( $states ); ?>"<?php endif; ?>>
	<table class="character-facts">
		<caption>Power level</caption>
		<?php if ( $show_names ) : ?>
			<thead>
				<tr><th scope="col">Attribute</th><?php foreach ( $states as $state ) : ?><th scope="col"><?php echo esc_html( $state['name'] ); ?></th><?php endforeach; ?></tr>
			</thead>
		<?php endif; ?>
		<tbody>
			<?php foreach ( $rows as $key => $field ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $field['label'] ); ?></th>
					<?php foreach ( $states as $state ) : ?>
						<?php $value = '' !== trim( $state[ $key ] ) && '?' !== trim( $state[ $key ] ) ? $state[ $key ] : '—'; ?>
						<td><?php echo nl2br( esc_html( $value ) ); ?></td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
