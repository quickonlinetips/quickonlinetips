<?php
/**
 * Plugin Name:       QOT Pin Admin Menu
 * Plugin URI:        https://www.quickonlinetips.com/archives/qot-pin-admin-menu-wordpress-plugin/
 * Description:       Hover any item in the WordPress admin menu and click the pin: it moves to the top of the menu and stays there. Click the pin again to unpin it.
 * Version:           0.1.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Quick Online Tips
 * Author URI:        https://www.quickonlinetips.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       qot-pin-admin-menu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'QOT_PAM_META', 'qot_pin_admin_menu' );

/**
 * The current user's pinned menu items (menu slugs, in pin order).
 */
function qot_pin_admin_menu_pinned( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	$pinned  = get_user_meta( $user_id, QOT_PAM_META, true );
	return is_array( $pinned ) ? array_values( array_filter( $pinned, 'is_string' ) ) : array();
}

/**
 * Clean a list of slugs sent from the browser.
 */
function qot_pin_admin_menu_clean( $list ) {
	$out = array();
	foreach ( (array) $list as $slug ) {
		if ( ! is_string( $slug ) ) {
			continue;
		}
		$slug = sanitize_text_field( wp_unslash( $slug ) );
		if ( '' !== $slug && ! in_array( $slug, $out, true ) ) {
			$out[] = $slug;
		}
	}
	return array_slice( $out, 0, 50 );
}

/**
 * Put the pinned items first. Runs late so it wins over other menu-order plugins.
 */
add_filter( 'custom_menu_order', function ( $custom ) {
	return qot_pin_admin_menu_pinned() ? true : $custom;
}, 999 );

add_filter( 'menu_order', function ( $order ) {
	$GLOBALS['qot_pin_admin_menu_home'] = $order; // The usual order, so an unpinned item can go back to its place.
	$pinned = qot_pin_admin_menu_pinned();
	if ( ! $pinned || ! is_array( $order ) ) {
		return $order;
	}
	$top = array_values( array_intersect( $pinned, $order ) );
	return array_merge( $top, array_values( array_diff( $order, $top ) ) );
}, 999 );

/**
 * Save the pinned list when a pin is clicked.
 */
add_action( 'wp_ajax_qot_pin_admin_menu', function () {
	check_ajax_referer( 'qot_pin_admin_menu', 'nonce' );
	if ( ! current_user_can( 'read' ) ) {
		wp_send_json_error( null, 403 );
	}
	$raw    = isset( $_POST['pinned'] ) ? json_decode( wp_unslash( $_POST['pinned'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned below.
	$pinned = qot_pin_admin_menu_clean( $raw );
	if ( $pinned ) {
		update_user_meta( get_current_user_id(), QOT_PAM_META, $pinned );
	} else {
		delete_user_meta( get_current_user_id(), QOT_PAM_META );
	}
	wp_send_json_success( $pinned );
} );

/**
 * Pin buttons on every admin screen: map each menu item's HTML id to its slug.
 */
add_action( 'admin_enqueue_scripts', function () {
	global $menu;
	if ( empty( $menu ) || ! is_array( $menu ) ) {
		return;
	}
	$items = array();
	$home  = array();
	foreach ( $menu as $item ) {
		if ( ! empty( $item[2] ) ) {
			$home[] = $item[2];
		}
		if ( empty( $item[2] ) || empty( $item[5] ) || ( isset( $item[4] ) && false !== strpos( $item[4], 'wp-menu-separator' ) ) ) {
			continue;
		}
		$id           = preg_replace( '|[^a-zA-Z0-9_:.]|', '-', $item[5] );
		$items[ $id ] = $item[2];
	}

	$dir = plugin_dir_path( __FILE__ ) . 'admin/';
	$url = plugin_dir_url( __FILE__ ) . 'admin/';
	wp_enqueue_style( 'qot-pin-admin-menu', $url . 'qot-pam.css', array( 'dashicons' ), (string) filemtime( $dir . 'qot-pam.css' ) );
	wp_enqueue_script( 'qot-pin-admin-menu', $url . 'qot-pam.js', array(), (string) filemtime( $dir . 'qot-pam.js' ), true );
	wp_add_inline_script(
		'qot-pin-admin-menu',
		'window.QOTPAM = ' . wp_json_encode(
			array(
				'items'  => $items,
				'pinned' => qot_pin_admin_menu_pinned(),
				// With pins, the order from before pinning; with none, the menu as shown.
				'home'   => isset( $GLOBALS['qot_pin_admin_menu_home'] ) ? array_values( (array) $GLOBALS['qot_pin_admin_menu_home'] ) : $home,
				'ajax'   => admin_url( 'admin-ajax.php' ),
				'nonce'  => wp_create_nonce( 'qot_pin_admin_menu' ),
				'pin'    => __( 'Pin %s to the top', 'qot-pin-admin-menu' ),
				'unpin'  => __( 'Unpin %s', 'qot-pin-admin-menu' ),
				'failed' => __( 'The pin could not be saved. Please reload the page and try again.', 'qot-pin-admin-menu' ),
			)
		) . ';',
		'before'
	);
} );

/**
 * Support link on the Plugins screen (there is no settings page).
 */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( 'https://wordpress.org/support/plugin/qot-pin-admin-menu/' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Support', 'qot-pin-admin-menu' ) . '</a>' );
	return $links;
} );

/**
 * Remove every user's pins when the plugin is deleted.
 */
function qot_pin_admin_menu_uninstall() {
	delete_metadata( 'user', 0, 'qot_pin_admin_menu', '', true );
}
register_uninstall_hook( __FILE__, 'qot_pin_admin_menu_uninstall' );
