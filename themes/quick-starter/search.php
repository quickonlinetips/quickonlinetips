<?php
/**
 * Search results.
 *
 * @package Quick_Starter
 */

get_header();
?>
<main class="content-area">
	<header class="page-header">
		<h1 class="page-title">
			<?php
			/* translators: %s: search words. */
			printf( esc_html__( 'Search results for: %s', 'quick-starter' ), '<span>' . get_search_query() . '</span>' );
			?>
		</h1>
		<?php get_search_form(); ?>
	</header>

	<?php if ( have_posts() ) : ?>
		<div class="post-list">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/content', 'search' );
			endwhile;
			?>
		</div>
		<?php the_posts_pagination( array( 'mid_size' => 2 ) ); ?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</main>
<?php
get_sidebar();
get_footer();
