<?php
/** Alphabetical character directory. @package kungfu_2026 */
get_header();
?>
<main id="main-content" class="character-directory">
	<header class="character-entry__head">
		<h1><?php esc_html_e( 'Characters', 'kungfu_2026' ); ?></h1>
		<p><?php esc_html_e( 'Appearance, abilities, and references for the people in the story.', 'kungfu_2026' ); ?></p>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="character-directory__grid">
			<?php while ( have_posts() ) : the_post(); ?>
				<?php $character_profile = '1' === get_post_meta( get_the_ID(), '_akw_character_structured', true ) ? kungfu_2026_get_character_document( get_the_ID() ) : null; ?>
				<article <?php post_class( 'character-card' ); ?>>
					<a class="character-card__link" href="<?php the_permalink(); ?>">
						<?php if ( $character_profile && preg_match( '#^https?://#i', $character_profile['appearance']['portrait'] ) ) : ?>
							<img class="character-card__portrait" src="<?php echo esc_url( $character_profile['appearance']['portrait'] ); ?>" alt="" loading="lazy">
						<?php elseif ( has_post_thumbnail() ) : ?>
							<?php the_post_thumbnail( 'medium', array( 'class' => 'character-card__portrait', 'alt' => '' ) ); ?>
						<?php endif; ?>
						<h3><?php the_title(); ?></h3>
					</a>
					<?php if ( has_excerpt() ) : ?>
						<?php the_excerpt(); ?>
					<?php elseif ( $character_profile && '' !== $character_profile['overview'] ) : ?>
						<p><?php echo esc_html( wp_trim_words( $character_profile['overview'], 35 ) ); ?></p>
					<?php endif; ?>
				</article>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'No character pages have been published yet.', 'kungfu_2026' ); ?></p>
	<?php endif; ?>
</main>
<?php get_footer(); ?>
