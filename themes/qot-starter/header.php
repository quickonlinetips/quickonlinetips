<?php
/**
 * Site header.
 *
 * @package QOT_Starter
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'Skip to content', 'qot-starter' ); ?></a>

<header class="site-header">
	<div class="container">
		<div class="site-branding">
			<?php the_custom_logo(); ?>
			<div>
				<?php if ( is_front_page() && is_home() ) : ?>
					<h1 class="site-title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a></h1>
				<?php else : ?>
					<p class="site-title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a></p>
				<?php endif; ?>
				<?php $qot_starter_desc = get_bloginfo( 'description', 'display' ); ?>
				<?php if ( $qot_starter_desc || is_customize_preview() ) : ?>
					<p class="site-description"><?php echo $qot_starter_desc; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<?php endif; ?>
			</div>
		</div>

		<nav class="main-navigation" aria-label="<?php esc_attr_e( 'Main menu', 'qot-starter' ); ?>">
			<button type="button" class="menu-toggle" popovertarget="site-menu" aria-controls="site-menu"><?php esc_html_e( 'Menu', 'qot-starter' ); ?></button>
			<div id="site-menu" class="menu-wrap" popover>
				<button type="button" class="menu-close" popovertarget="site-menu" popovertargetaction="hide" aria-label="<?php esc_attr_e( 'Close menu', 'qot-starter' ); ?>">&#10005;</button>
				<?php
				wp_nav_menu( array(
					'theme_location' => 'primary',
					'menu_class'     => 'menu',
					'container'      => false,
					'fallback_cb'    => 'qot_starter_menu_fallback',
					'depth'          => 3,
				) );
				?>
			</div>
		</nav>
	</div>
</header>

<div id="content" class="site-main">
	<?php if ( qot_starter_has_sidebar() ) : ?>
	<div class="container">
		<div class="layout-sidebar">
	<?php else : ?>
	<div class="layout-single">
		<div>
	<?php endif; ?>
