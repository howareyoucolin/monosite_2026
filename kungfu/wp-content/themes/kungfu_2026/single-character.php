<?php
/** Character wiki entry. @package kungfu_2026 */
get_header();

while ( have_posts() ) :
	the_post();
	?>
	<main id="main-content" class="character-wiki">
		<article <?php post_class( 'character-entry' ); ?>>
			<header class="character-entry__head">
				<p><a href="<?php echo esc_url( get_post_type_archive_link( AKW_CHARACTER ) ); ?>"><?php esc_html_e( 'All characters', 'kungfu_2026' ); ?></a></p>
				<h1><?php the_title(); ?></h1>
				<?php akw_the_admin_post_id(); ?>
				<?php if ( has_excerpt() ) : ?>
					<div class="character-entry__summary"><?php the_excerpt(); ?></div>
				<?php endif; ?>
			</header>
			<?php if ( has_post_thumbnail() && '1' !== get_post_meta( get_the_ID(), '_akw_character_structured', true ) ) : ?>
				<figure class="character-entry__portrait"><?php the_post_thumbnail( 'large' ); ?></figure>
			<?php endif; ?>
			<?php if ( '1' === get_post_meta( get_the_ID(), '_akw_character_structured', true ) ) : ?>
				<?php get_template_part( 'template-parts/character-profile', null, array( 'profile' => kungfu_2026_get_character_document( get_the_ID() ) ) ); ?>
			<?php else : ?>
				<?php kungfu_2026_the_character_facts(); ?>
				<div class="chapter-body character-entry__body"><?php the_content(); ?></div>
				<?php wp_link_pages(); ?>
			<?php endif; ?>
			<?php edit_post_link( __( 'Edit character', 'kungfu_2026' ), '<p class="character-entry__edit">', '</p>' ); ?>
		</article>
	</main>
	<?php
endwhile;

get_footer();
