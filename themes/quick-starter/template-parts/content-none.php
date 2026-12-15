<?php
/**
 * Nothing found.
 *
 * @package Quick_Starter
 */
?>
<section class="no-results not-found">
	<h1 class="page-title"><?php esc_html_e( 'Nothing found', 'quick-starter' ); ?></h1>
	<?php if ( is_home() && current_user_can( 'publish_posts' ) ) : ?>
		<p>
			<?php
			printf(
				/* translators: %s: link to new post screen. */
				wp_kses( __( 'Ready to publish your first post? <a href="%s">Get started here</a>.', 'quick-starter' ), array( 'a' => array( 'href' => array() ) ) ),
				esc_url( admin_url( 'post-new.php' ) )
			);
			?>
		</p>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing matched. Try a different search.', 'quick-starter' ); ?></p>
		<?php get_search_form(); ?>
	<?php endif; ?>
</section>
