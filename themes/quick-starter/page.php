<?php
/**
 * Single page (one column, no sidebar).
 *
 * @package Quick_Starter
 */

get_header();
?>
<main class="content-area">
	<?php
	while ( have_posts() ) :
		the_post();
		get_template_part( 'template-parts/content', 'page' );

		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
	endwhile;
	?>
</main>
<?php
get_footer();
