<?php
/**
 * Sidebar.
 *
 * @package Quick_Starter
 */

if ( ! quick_starter_has_sidebar() ) {
	return;
}
?>
<aside class="widget-area" aria-label="<?php esc_attr_e( 'Sidebar', 'quick-starter' ); ?>">
	<?php dynamic_sidebar( 'sidebar-1' ); ?>
</aside>
