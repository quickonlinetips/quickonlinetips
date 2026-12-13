<?php
/**
 * Plugin Name:       QOT Resize Admin Columns
 * Plugin URI:        https://www.quickonlinetips.com/
 * Description:       Drag the edges of the column headers on any admin list (Posts, Pages, Media, Comments, Users) to set how wide each column is. Widths are saved for you, per screen.
 * Version:           1.2.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Quick Online Tips
 * Author URI:        https://www.quickonlinetips.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       qot-resize-admin-columns
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'QOT_ACW_VERSION', '1.2.0' );
define( 'QOT_ACW_META', 'qot_acw_widths' );

/**
 * Admin list screens this plugin works on.
 */
function qot_acw_is_list_screen( $screen ) {
	if ( ! $screen ) {
		return false;
	}
	return in_array( $screen->base, array( 'edit', 'upload', 'edit-comments', 'users', 'edit-tags', 'plugins' ), true );
}

/**
 * Saved widths for the current user, all screens.
 */
function qot_acw_get_all() {
	$all = get_user_meta( get_current_user_id(), QOT_ACW_META, true );
	return is_array( $all ) ? $all : array();
}

add_action( 'admin_enqueue_scripts', function () {
	$screen = get_current_screen();
	if ( ! qot_acw_is_list_screen( $screen ) ) {
		return;
	}
	$url = plugin_dir_url( __FILE__ );
	wp_enqueue_style( 'qot-acw', $url . 'assets/qot-acw.css', array(), QOT_ACW_VERSION );
	wp_enqueue_script( 'qot-acw', $url . 'assets/qot-acw.js', array(), QOT_ACW_VERSION, true );

	$all = qot_acw_get_all();
	wp_localize_script(
		'qot-acw',
		'qotAcw',
		array(
			'ajax'   => admin_url( 'admin-ajax.php' ),
			'nonce'  => wp_create_nonce( 'qot_acw' ),
			'screen' => $screen->id,
			'widths'  => isset( $all[ $screen->id ] ) ? (object) $all[ $screen->id ] : new stdClass(),
			'tipSeen' => (bool) get_user_meta( get_current_user_id(), 'qot_acw_tip_seen', true ),
		)
	);
} );

/**
 * Save (or reset) the widths for one screen.
 */
add_action( 'wp_ajax_qot_acw_save', function () {
	check_ajax_referer( 'qot_acw', 'nonce' );
	if ( ! current_user_can( 'read' ) ) {
		wp_send_json_error( null, 403 );
	}
	$screen = isset( $_POST['screen'] ) ? sanitize_key( wp_unslash( $_POST['screen'] ) ) : '';
	if ( '' === $screen ) {
		wp_send_json_error( null, 400 );
	}
	$all = qot_acw_get_all();

	if ( ! empty( $_POST['reset'] ) ) {
		unset( $all[ $screen ] );
	} else {
		$raw    = isset( $_POST['widths'] ) ? json_decode( wp_unslash( $_POST['widths'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$clean  = array();
		if ( is_array( $raw ) ) {
			foreach ( array_slice( $raw, 0, 40, true ) as $col => $pct ) {
				$col = sanitize_key( $col );
				$pct = round( (float) $pct, 2 );
				if ( '' !== $col && $pct >= 2 && $pct <= 95 ) {
					$clean[ $col ] = $pct;
				}
			}
		}
		$all[ $screen ] = $clean;
	}

	update_user_meta( get_current_user_id(), QOT_ACW_META, $all );
	wp_send_json_success();
} );

/**
 * Remember that the user closed the one-time "you can resize" tip.
 */
add_action( 'wp_ajax_qot_acw_tip_seen', function () {
	check_ajax_referer( 'qot_acw', 'nonce' );
	update_user_meta( get_current_user_id(), 'qot_acw_tip_seen', 1 );
	wp_send_json_success();
} );

/**
 * A small "Reset column widths" box inside Screen Options.
 */
add_filter( 'screen_settings', function ( $settings, $screen ) {
	if ( ! qot_acw_is_list_screen( $screen ) ) {
		return $settings;
	}
	$settings .= '<fieldset class="qot-acw-options"><legend>' . esc_html__( 'Column widths', 'qot-resize-admin-columns' ) . '</legend>'
		. '<p>' . esc_html__( 'Drag the grip lines between the column headings to resize a column. Double-click an edge to undo that column.', 'qot-resize-admin-columns' ) . '</p>'
		. '<button type="button" class="button" id="qot-acw-reset">' . esc_html__( 'Reset column widths', 'qot-resize-admin-columns' ) . '</button></fieldset>';
	return $settings;
}, 10, 2 );

/**
 * Support link under the plugin name on the Plugins screen.
 */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	$links[] = '<a href="https://wordpress.org/support/plugin/qot-resize-admin-columns/" target="_blank" rel="noopener">' . esc_html__( 'Support', 'qot-resize-admin-columns' ) . '</a>';
	return $links;
} );

/**
 * Remove saved widths for all users when the plugin is deleted.
 */
register_uninstall_hook( __FILE__, 'qot_acw_uninstall' );
function qot_acw_uninstall() {
	delete_metadata( 'user', 0, QOT_ACW_META, '', true );
	delete_metadata( 'user', 0, 'qot_acw_tip_seen', '', true );
}
