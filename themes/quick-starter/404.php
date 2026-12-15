<?php
/**
 * Page not found.
 *
 * @package Quick_Starter
 */

get_header();
?>
<main class="content-area">
	<section class="error-404 not-found container-narrow text-center py-6">
		<h1 class="page-title"><?php esc_html_e( 'Page not found', 'quick-starter' ); ?></h1>
		<p><?php esc_html_e( 'The page you were looking for is not here. Try a search instead.', 'quick-starter' ); ?></p>
		<?php get_search_form(); ?>
	</section>
</main>
<?php
get_footer();
