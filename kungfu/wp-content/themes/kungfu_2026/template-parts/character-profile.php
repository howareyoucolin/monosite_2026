<?php
/** Shared public layout for a structured character document. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$profile = $args['profile'];
$schema  = kungfu_2026_character_schema();
?>
<div class="chapter-body character-entry__body character-profile">
	<?php if ( preg_match( '#^https?://#i', $profile['appearance']['portrait'] ) ) : ?>
		<figure class="character-entry__portrait"><img src="<?php echo esc_url( $profile['appearance']['portrait'] ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy"></figure>
	<?php elseif ( has_post_thumbnail() ) : ?>
		<figure class="character-entry__portrait"><?php the_post_thumbnail( 'large' ); ?></figure>
	<?php endif; ?>
	<div class="character-entry__facts<?php echo count( $profile['power'] ) > 1 ? ' character-entry__facts--multiple' : ''; ?>">
		<table class="character-facts">
			<caption>Character profile</caption>
			<tbody>
				<tr><th scope="row">Nicknames</th><td><?php echo esc_html( kungfu_2026_character_fact_value( $profile['nicknames'] ) ); ?></td></tr>
				<?php foreach ( $schema['profile']['fields'] as $key => $field ) : ?>
					<tr><th scope="row"><?php echo esc_html( $field['label'] ); ?></th><td><?php echo esc_html( kungfu_2026_character_fact_value( $profile['profile'][ $key ] ) ); ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php get_template_part( 'template-parts/character-power', null, array( 'states' => $profile['power'] ) ); ?>
	</div>
	<h3 id="overview">Overview</h3>
	<?php kungfu_2026_character_prose( $profile['overview'] ); ?>
	<h3 id="appearance">Appearance</h3>
	<?php kungfu_2026_character_prose( $profile['appearance']['description'] ); ?>
	<?php if ( $profile['appearance']['gallery'] ) : ?>
		<div class="character-profile__gallery">
			<?php foreach ( $profile['appearance']['gallery'] as $image_url ) : ?>
				<?php if ( preg_match( '#^https?://#i', $image_url ) ) : ?>
					<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy">
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<h3 id="personality">Personality</h3>
	<?php if ( $profile['personality']['traits'] ) : ?>
		<p><strong>Traits:</strong> <?php echo esc_html( implode( ', ', $profile['personality']['traits'] ) ); ?></p>
	<?php endif; ?>
	<?php kungfu_2026_character_prose( $profile['personality']['description'] ); ?>
	<?php if ( $profile['personality']['motivations'] ) : ?>
		<h4>Motivations</h4>
		<ul><?php foreach ( $profile['personality']['motivations'] as $motivation ) : ?><li><?php echo esc_html( $motivation ); ?></li><?php endforeach; ?></ul>
	<?php endif; ?>
	<?php foreach ( array( 'abilities', 'weapons', 'equipment', 'background' ) as $section ) : ?>
		<h3 id="<?php echo esc_attr( $section ); ?>"><?php echo esc_html( $schema[ $section ]['label'] ); ?></h3>
		<?php
		$power_details = '';
		if ( 'abilities' === $section ) {
			ob_start();
			get_template_part( 'template-parts/character-power-details', null, array( 'states' => $profile['power'] ) );
			$power_details = trim( ob_get_clean() );
			echo $power_details; // Escaped by the template part.
		}
		?>
		<?php if ( ! $profile[ $section ] && '' === $power_details ) : ?><p>?</p><?php endif; ?>
		<?php foreach ( $profile[ $section ] as $entry ) : ?>
			<h4><?php echo esc_html( kungfu_2026_character_fact_value( $entry['name'] ?? $entry['title'] ?? '' ) ); ?></h4>
			<?php kungfu_2026_character_prose( $entry['description'] ); ?>
			<?php if ( isset( $entry['limitations'] ) && '' !== $entry['limitations'] ) : ?>
				<p><strong>Limitations:</strong> <?php echo nl2br( esc_html( $entry['limitations'] ) ); ?></p>
			<?php endif; ?>
		<?php endforeach; ?>
	<?php endforeach; ?>
	<h3 id="relationships">Relationships</h3>
	<?php if ( $profile['relationships'] ) : ?>
		<table class="character-facts character-profile__relationships">
			<thead><tr><th scope="col">Character</th><th scope="col">Relationship</th></tr></thead>
			<tbody>
				<?php foreach ( $profile['relationships'] as $relationship ) : ?>
					<tr>
						<th scope="row">
							<?php if ( preg_match( '#^https?://#i', $relationship['url'] ) ) : ?><a href="<?php echo esc_url( $relationship['url'] ); ?>"><?php endif; ?>
							<?php echo esc_html( kungfu_2026_character_fact_value( $relationship['name'] ) ); ?>
							<?php if ( preg_match( '#^https?://#i', $relationship['url'] ) ) : ?></a><?php endif; ?>
						</th>
						<td><strong><?php echo esc_html( kungfu_2026_character_fact_value( $relationship['type'] ) ); ?></strong><?php kungfu_2026_character_prose( $relationship['description'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?><p>?</p><?php endif; ?>
	<h3 id="references">References</h3>
	<?php if ( $profile['references'] ) : ?>
		<ul>
			<?php foreach ( $profile['references'] as $reference ) : ?>
				<li>
					<?php if ( preg_match( '#^https?://#i', $reference['url'] ) ) : ?><a href="<?php echo esc_url( $reference['url'] ); ?>"><?php endif; ?>
					<?php echo esc_html( kungfu_2026_character_fact_value( $reference['title'] ) ); ?>
					<?php if ( preg_match( '#^https?://#i', $reference['url'] ) ) : ?></a><?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?><p>?</p><?php endif; ?>
</div>
