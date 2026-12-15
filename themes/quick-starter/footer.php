<?php
/**
 * Site footer.
 *
 * @package Quick_Starter
 */
?>
		</div><!-- layout -->
	</div><!-- .container -->
</div><!-- #content -->

<footer class="site-footer">
	<div class="container">
		<?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
			<div class="grid-auto mb-5">
				<?php dynamic_sidebar( 'footer-1' ); ?>
			</div>
		<?php endif; ?>

		<?php if ( has_nav_menu( 'footer' ) ) : ?>
			<nav aria-label="<?php esc_attr_e( 'Footer menu', 'quick-starter' ); ?>">
				<?php
				wp_nav_menu( array(
					'theme_location' => 'footer',
					'menu_class'     => 'menu flex flex-wrap gap-2',
					'container'      => false,
					'depth'          => 1,
				) );
				?>
			</nav>
		<?php endif; ?>

		<p class="site-info">
			&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>
			<span class="sep"> &middot; </span>
			<?php
			/* translators: %s: theme name. */
			printf( esc_html__( 'Theme: %s', 'quick-starter' ), '<a href="https://github.com/quickonlinetips/quickonlinetips">Quick Starter</a>' );
			?>
		</p>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
