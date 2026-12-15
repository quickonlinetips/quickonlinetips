<?php
/**
 * A post in a list (blog, archives).
 *
 * @package Quick_Starter
 */
?>
<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="post-thumbnail" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
			<?php the_post_thumbnail( 'large', array( 'alt' => the_title_attribute( array( 'echo' => false ) ) ) ); ?>
		</a>
	<?php endif; ?>

	<header class="entry-header">
		<?php the_title( '<h2 class="entry-title"><a href="' . esc_url( get_permalink() ) . '" rel="bookmark">', '</a></h2>' ); ?>
		<?php if ( 'post' === get_post_type() ) : ?>
			<div class="entry-meta"><?php quick_starter_posted_on(); ?></div>
		<?php endif; ?>
	</header>

	<div class="entry-summary">
		<?php the_excerpt(); ?>
	</div>

	<p class="mb-0"><a class="more-link" href="<?php the_permalink(); ?>">
		<?php
		/* translators: %s: post title, for screen readers. */
		printf( esc_html__( 'Read more %s', 'quick-starter' ), '<span class="screen-reader-text">' . esc_html( get_the_title() ) . '</span>' );
		?>
	</a></p>
</article>
