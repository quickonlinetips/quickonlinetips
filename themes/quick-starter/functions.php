<?php
/**
 * Quick Starter functions.
 *
 * @package Quick_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'QUICK_STARTER_VERSION', '0.1.0' );

/**
 * Theme features.
 */
function quick_starter_setup() {
	load_theme_textdomain( 'quick-starter', get_template_directory() . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array(
		'height'      => 112,
		'width'       => 400,
		'flex-height' => true,
		'flex-width'  => true,
	) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'customize-selective-refresh-widgets' );

	// Block editor support.
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'assets/css/base.min.css', 'assets/css/wp.min.css', 'assets/css/editor.css' ) );

	register_nav_menus( array(
		'primary' => __( 'Main menu', 'quick-starter' ),
		'footer'  => __( 'Footer menu', 'quick-starter' ),
	) );
}
add_action( 'after_setup_theme', 'quick_starter_setup' );

/**
 * Widget areas.
 */
function quick_starter_widgets_init() {
	register_sidebar( array(
		'name'          => __( 'Sidebar', 'quick-starter' ),
		'id'            => 'sidebar-1',
		'description'   => __( 'Shown beside posts. Leave it empty for a one-column site.', 'quick-starter' ),
		'before_widget' => '<section id="%1$s" class="widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="widget-title">',
		'after_title'   => '</h2>',
	) );
	register_sidebar( array(
		'name'          => __( 'Footer', 'quick-starter' ),
		'id'            => 'footer-1',
		'description'   => __( 'Widgets in the footer, shown side by side.', 'quick-starter' ),
		'before_widget' => '<section id="%1$s" class="widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="widget-title">',
		'after_title'   => '</h2>',
	) );
}
add_action( 'widgets_init', 'quick_starter_widgets_init' );

/**
 * Styles: the Quick CSS bundle, then the theme's style.css (your changes win).
 * Child themes: style.css of the child loads after these automatically.
 */
function quick_starter_scripts() {
	wp_enqueue_style( 'quick-css', get_template_directory_uri() . '/assets/css/all.min.css', array(), QUICK_STARTER_VERSION );
	wp_enqueue_style( 'quick-starter', get_template_directory_uri() . '/style.css', array( 'quick-css' ), QUICK_STARTER_VERSION );
	if ( is_child_theme() ) {
		wp_enqueue_style( 'quick-starter-child', get_stylesheet_uri(), array( 'quick-starter' ), wp_get_theme()->get( 'Version' ) );
	}

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'quick_starter_scripts' );

/**
 * Is the sidebar in use on this view? Pages and empty sidebars get one column.
 *
 * @return bool
 */
function quick_starter_has_sidebar() {
	$show = is_active_sidebar( 'sidebar-1' ) && ! is_page() && ! is_404();
	return (bool) apply_filters( 'quick_starter_has_sidebar', $show );
}

/**
 * Body classes used by the CSS.
 *
 * @param array $classes Body classes.
 * @return array
 */
function quick_starter_body_classes( $classes ) {
	$classes[] = quick_starter_has_sidebar() ? 'has-sidebar' : 'no-sidebar';
	if ( is_singular() ) {
		$classes[] = 'singular';
	}
	return $classes;
}
add_filter( 'body_class', 'quick_starter_body_classes' );

/**
 * Posted on / by line.
 */
function quick_starter_posted_on() {
	$time = '<time class="entry-date published" datetime="%1$s">%2$s</time>';
	if ( get_the_time( 'U' ) !== get_the_modified_time( 'U' ) ) {
		$time = '<time class="entry-date published" datetime="%1$s">%2$s</time><time class="updated" datetime="%3$s">%4$s</time>';
	}
	$time = sprintf(
		$time,
		esc_attr( get_the_date( DATE_W3C ) ),
		esc_html( get_the_date() ),
		esc_attr( get_the_modified_date( DATE_W3C ) ),
		esc_html( get_the_modified_date() )
	);

	printf(
		'<span class="posted-on"><a href="%1$s" rel="bookmark">%2$s</a></span> <span class="byline">%3$s <a class="url fn n" href="%4$s">%5$s</a></span>',
		esc_url( get_permalink() ),
		$time, // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		esc_html__( 'by', 'quick-starter' ),
		esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ),
		esc_html( get_the_author() )
	);
}

/**
 * Categories, tags and edit link under a post.
 */
function quick_starter_entry_footer() {
	if ( 'post' === get_post_type() ) {
		$cats = get_the_category_list( ', ' );
		if ( $cats ) {
			/* translators: %s: list of categories. */
			printf( '<span class="cat-links">' . esc_html__( 'In %s', 'quick-starter' ) . '</span> ', $cats ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		$tags = get_the_tag_list( '', ', ' );
		if ( $tags ) {
			/* translators: %s: list of tags. */
			printf( '<span class="tags-links">' . esc_html__( 'Tagged %s', 'quick-starter' ) . '</span> ', $tags ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
	edit_post_link( esc_html__( 'Edit', 'quick-starter' ), '<span class="edit-link">', '</span>' );
}

/**
 * Fallback for the main menu before one is set: list pages.
 */
function quick_starter_menu_fallback() {
	wp_page_menu( array(
		'menu_class' => 'menu-pages',
		'before'     => '<ul class="menu">',
		'after'      => '</ul>',
	) );
}

/**
 * Shorter "read more" for excerpts.
 *
 * @return string
 */
function quick_starter_excerpt_more() {
	return '&hellip;';
}
add_filter( 'excerpt_more', 'quick_starter_excerpt_more' );
