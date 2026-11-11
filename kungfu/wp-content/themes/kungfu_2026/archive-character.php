<?php
/** Character directory: names grouped by type, alphabetically within each list. */
get_header();
$character_groups = array(
	'Main Character' => array( 'heading' => __( 'Main Characters', 'kungfu_2026' ), 'characters' => array() ),
	'Side Character' => array( 'heading' => __( 'Side Characters', 'kungfu_2026' ), 'characters' => array() ),
);
while ( have_posts() ) {
	the_post();
	$character_profile = kungfu_2026_get_character_document( get_the_ID() );
	$character_type = $character_profile['profile']['character_type'];
	$character_groups[ $character_type ]['characters'][] = array( 'name' => get_the_title(), 'url' => get_permalink() );
}
?>
<main id="main-content" class="character-directory">
	<header class="character-entry__head">
		<h1><?php esc_html_e( 'Characters', 'kungfu_2026' ); ?></h1>
	</header>
	<div class="character-directory__groups">
		<?php foreach ( $character_groups as $character_type => $group ) : ?>
			<section class="character-directory__group" aria-labelledby="<?php echo esc_attr( sanitize_title( $character_type ) . '-list' ); ?>">
				<h3 id="<?php echo esc_attr( sanitize_title( $character_type ) . '-list' ); ?>"><?php echo esc_html( $group['heading'] ); ?></h3>
				<?php if ( $group['characters'] ) : ?>
					<ul class="character-directory__names">
						<?php foreach ( $group['characters'] as $character ) : ?>
							<li><a href="<?php echo esc_url( $character['url'] ); ?>"><?php echo esc_html( $character['name'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>
	</div>
</main>
<?php get_footer(); ?>
