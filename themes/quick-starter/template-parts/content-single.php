<?php
/**
 * A single post.
 *
 * @package Quick_Starter
 */
?>
<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
	<header class="entry-header">
		<?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>
		<div class="entry-meta"><?php quick_starter_posted_on(); ?></div>
	</header>

	<?php if ( has_post_thumbnail() ) : ?>
		<figure class="post-thumbnail"><?php the_post_thumbnail( 'large' ); ?></figure>
	<?php endif; ?>

	<div class="entry-content">
		<?php
		the_content();
		wp_link_pages( array(
			'before' => '<nav class="page-links">' . esc_html__( 'Pages:', 'quick-starter' ),
			'after'  => '</nav>',
		) );
		?>
	</div>

	<footer class="entry-footer"><?php quick_starter_entry_footer(); ?></footer>
</article>
