<?php
/**
 * Sidebar.
 *
 * @package QOT_Starter
 */

if ( ! qot_starter_has_sidebar() ) {
	return;
}
?>
<aside class="widget-area" aria-label="<?php esc_attr_e( 'Sidebar', 'qot-starter' ); ?>">
	<?php dynamic_sidebar( 'sidebar-1' ); ?>
</aside>
