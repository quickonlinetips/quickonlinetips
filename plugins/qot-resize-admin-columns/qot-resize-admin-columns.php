<?php
/**
 * Plugin Name:       QOT Resize Admin Columns
 * Plugin URI:        https://www.quickonlinetips.com/
 * Description:       Drag the edges of the column headers on any admin list (Posts, Pages, Media, Comments, Users) to set how wide each column is, or make every column equal. Widths are saved for you, per screen.
 * Version:           1.4.3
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

define( 'QOT_ACW_VERSION', '1.4.3' );
define( 'QOT_ACW_META', 'qot_acw_widths' );
define( 'QOT_ACW_LABELS', 'qot_acw_labels' );
define( 'QOT_ACW_OPTION', 'qot_resize_admin_columns' );

require_once __DIR__ . '/includes/admin-common.php';

/**
 * Defaults reproduce version 1.2 exactly: two grip lines, drag to set.
 */
function qot_resize_admin_columns_defaults() {
	return array(
		'grip' => 'two',    // one | two | three | dots.
		'mode' => 'manual', // manual | equal.
	);
}

/**
 * Saved settings merged over the defaults.
 */
function qot_resize_admin_columns_settings() {
	$saved = get_option( QOT_ACW_OPTION, array() );
	return array_merge( qot_resize_admin_columns_defaults(), is_array( $saved ) ? $saved : array() );
}

/**
 * Grip styles people can choose from.
 */
function qot_resize_admin_columns_grips() {
	return array(
		'one'   => __( 'One line', 'qot-resize-admin-columns' ),
		'two'   => __( 'Two lines', 'qot-resize-admin-columns' ),
		'three' => __( 'Three lines', 'qot-resize-admin-columns' ),
		'dots'  => __( 'Dots', 'qot-resize-admin-columns' ),
	);
}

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

/**
 * Column names the list screens sent along with the widths.
 */
function qot_acw_get_labels() {
	$all = get_user_meta( get_current_user_id(), QOT_ACW_LABELS, true );
	return is_array( $all ) ? $all : array();
}

/**
 * A friendly name for a list screen, such as "Posts" for edit-post.
 */
function qot_acw_screen_name( $id ) {
	$fixed = array(
		'upload'        => __( 'Media', 'qot-resize-admin-columns' ),
		'edit-comments' => __( 'Comments', 'qot-resize-admin-columns' ),
		'users'         => __( 'Users', 'qot-resize-admin-columns' ),
		'plugins'       => __( 'Plugins', 'qot-resize-admin-columns' ),
	);
	if ( isset( $fixed[ $id ] ) ) {
		return $fixed[ $id ];
	}
	if ( 0 === strpos( $id, 'edit-' ) ) {
		$name = substr( $id, 5 );
		$type = get_post_type_object( $name );
		if ( $type ) {
			return $type->labels->name;
		}
		$tax = get_taxonomy( $name );
		if ( $tax ) {
			return $tax->labels->name;
		}
	}
	return $id;
}

/**
 * Keep only sensible column widths: known keys, 2% to 95%.
 */
function qot_acw_clean_widths( $raw ) {
	$clean = array();
	if ( is_array( $raw ) ) {
		foreach ( array_slice( $raw, 0, 40, true ) as $col => $pct ) {
			$col = sanitize_key( $col );
			$pct = round( (float) $pct, 2 );
			if ( '' !== $col && $pct >= 2 && $pct <= 95 ) {
				$clean[ $col ] = $pct;
			}
		}
	}
	return $clean;
}

/* ---------- The admin lists ---------- */

add_action( 'admin_enqueue_scripts', function () {
	$screen = get_current_screen();
	if ( ! qot_acw_is_list_screen( $screen ) ) {
		return;
	}
	$url = plugin_dir_url( __FILE__ );
	$set = qot_resize_admin_columns_settings();
	// Version the files by their saved time, so browsers pick up every fix without a version bump.
	wp_enqueue_style( 'qot-acw', $url . 'admin/qot-acw.css', array(), (string) filemtime( __DIR__ . '/admin/qot-acw.css' ) );
	wp_enqueue_script( 'qot-acw', $url . 'admin/qot-acw.js', array(), (string) filemtime( __DIR__ . '/admin/qot-acw.js' ), true );

	$all    = qot_acw_get_all();
	$labels = qot_acw_get_labels();
	wp_localize_script(
		'qot-acw',
		'qotAcw',
		array(
			'ajax'    => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'qot_acw' ),
			'screen'  => $screen->id,
			'widths'  => isset( $all[ $screen->id ] ) ? (object) $all[ $screen->id ] : new stdClass(),
			'tipSeen' => (bool) get_user_meta( get_current_user_id(), 'qot_acw_tip_seen', true ),
			'grip'    => $set['grip'],
			'mode'    => $set['mode'],
			// Column names already saved, so the script only sends them when they change.
			'settings' => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=qot-resize-admin-columns' ) : '',
			'settingsText' => __( 'Column settings', 'qot-resize-admin-columns' ),
			'labels'  => isset( $labels[ $screen->id ] ) ? (object) $labels[ $screen->id ] : new stdClass(),
		)
	);
} );

/**
 * The width CSS for one list screen. Printed in the page head so the list is
 * drawn at the saved widths straight away (no jump on every page), and built
 * the same way as render() in admin/qot-acw.js, so the script changes nothing.
 * The last visible column gets no width and takes the space that is left, so
 * the checkbox column keeps its own narrow width.
 */
function qot_acw_width_css( $screen ) {
	$set  = qot_resize_admin_columns_settings();
	$all  = qot_acw_get_all();
	$heads = get_column_headers( $screen );
	if ( empty( $heads ) ) {
		return '';
	}
	$hidden = get_hidden_columns( $screen );
	$cols   = array();
	foreach ( array_keys( $heads ) as $key ) {
		if ( 'cb' !== $key && ! in_array( $key, $hidden, true ) ) {
			$cols[] = $key;
		}
	}
	$equal = ( 'equal' === $set['mode'] );
	$saved = isset( $all[ $screen->id ] ) ? $all[ $screen->id ] : array();
	if ( count( $cols ) < 2 || ( ! $equal && empty( $saved ) ) ) {
		return '';
	}
	$room   = 97; // what is left after the narrow checkbox column
	$widths = array();
	$sum    = 0;
	foreach ( array_slice( $cols, 0, -1 ) as $key ) {
		$v = $equal ? $room / count( $cols ) : ( isset( $saved[ $key ] ) ? (float) $saved[ $key ] : 0 );
		if ( $v ) {
			$widths[ $key ] = $v;
			$sum           += $v;
		}
	}
	$autos = count( $cols ) - count( $widths );
	$cap   = $room - $autos * 6;
	$scale = $sum > $cap ? $cap / $sum : 1;
	$css   = 'table.wp-list-table{table-layout:fixed}table.wp-list-table thead th{box-sizing:border-box}';
	foreach ( $widths as $key => $v ) {
		$css .= 'table.wp-list-table thead th#' . sanitize_html_class( $key ) . '{width:' . round( $v * $scale, 2 ) . '%}';
	}
	return '@media screen and (min-width:783px){' . $css . '}';
}

add_action( 'admin_head', function () {
	$screen = get_current_screen();
	if ( ! qot_acw_is_list_screen( $screen ) ) {
		return;
	}
	echo '<style id="qot-acw-widths">' . qot_acw_width_css( $screen ) . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from sanitized keys and numbers.
} );

/**
 * Save (or reset) the widths for one screen, with the column names.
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
	$all    = qot_acw_get_all();
	$labels = qot_acw_get_labels();

	if ( ! empty( $_POST['reset'] ) ) {
		unset( $all[ $screen ] );
	} else {
		$all[ $screen ] = qot_acw_clean_widths( isset( $_POST['widths'] ) ? json_decode( wp_unslash( $_POST['widths'] ), true ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned by qot_acw_clean_widths().
		$raw = isset( $_POST['labels'] ) ? json_decode( wp_unslash( $_POST['labels'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value sanitized below.
		if ( is_array( $raw ) ) {
			foreach ( array_slice( $raw, 0, 40, true ) as $col => $name ) {
				$labels[ $screen ][ sanitize_key( $col ) ] = sanitize_text_field( (string) $name );
			}
			update_user_meta( get_current_user_id(), QOT_ACW_LABELS, $labels );
		}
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
		. '<p>' . esc_html__( 'Drag the grip lines between the column headings to resize a column. Double-click a line to undo that column.', 'qot-resize-admin-columns' ) . ' <a href="' . esc_url( admin_url( 'options-general.php?page=qot-resize-admin-columns' ) ) . '">' . esc_html__( 'Settings', 'qot-resize-admin-columns' ) . '</a></p>'
		. '<button type="button" class="button" id="qot-acw-reset">' . esc_html__( 'Reset column widths', 'qot-resize-admin-columns' ) . '</button></fieldset>';
	return $settings;
}, 10, 2 );

/* ---------- Settings page ---------- */

add_action( 'admin_init', function () {
	register_setting(
		'qot_resize_admin_columns',
		QOT_ACW_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'qot_resize_admin_columns_sanitize',
			'default'           => qot_resize_admin_columns_defaults(),
		)
	);
} );

/**
 * Check every field. The same form also carries the current user's own
 * widths (they live with the user, not in the option), saved here.
 */
function qot_resize_admin_columns_sanitize( $in ) {
	$d   = qot_resize_admin_columns_defaults();
	$out = array(
		'grip' => ( isset( $in['grip'] ) && array_key_exists( $in['grip'], qot_resize_admin_columns_grips() ) ) ? $in['grip'] : $d['grip'],
		'mode' => ( isset( $in['mode'] ) && in_array( $in['mode'], array( 'manual', 'equal' ), true ) ) ? $in['mode'] : $d['mode'],
	);

	// options.php has already checked the form's nonce and manage_options by now.
	if ( isset( $_POST['qot_acw_user'] ) && is_array( $_POST['qot_acw_user'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by options.php.
		$all  = qot_acw_get_all();
		$user = wp_unslash( $_POST['qot_acw_user'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned below.
		foreach ( $user as $screen => $cols ) {
			$screen = sanitize_key( $screen );
			if ( isset( $all[ $screen ] ) ) {
				$all[ $screen ] = qot_acw_clean_widths( $cols );
				if ( empty( $all[ $screen ] ) ) {
					unset( $all[ $screen ] );
				}
			}
		}
		update_user_meta( get_current_user_id(), QOT_ACW_META, $all );
	}
	return $out;
}

add_action( 'admin_menu', function () {
	$hook = add_options_page(
		__( 'QOT Resize Admin Columns', 'qot-resize-admin-columns' ),
		__( 'QOT Resize Admin Columns', 'qot-resize-admin-columns' ),
		'manage_options',
		'qot-resize-admin-columns',
		'qot_resize_admin_columns_page'
	);
	add_action( 'admin_enqueue_scripts', function ( $h ) use ( $hook ) {
		if ( $h !== $hook ) {
			return;
		}
		wp_register_style( 'qot-resize-admin-columns-admin', false, array(), QOT_ACW_VERSION );
		wp_enqueue_style( 'qot-resize-admin-columns-admin' );
		wp_add_inline_style( 'qot-resize-admin-columns-admin', qot_resize_admin_columns_admin_base_css() . qot_resize_admin_columns_page_css() );
	} );
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	return qot_resize_admin_columns_plugin_links( admin_url( 'options-general.php?page=qot-resize-admin-columns' ), $links );
} );

/**
 * Page-only CSS: grip samples, the widths list and the mock list in the preview.
 */
function qot_resize_admin_columns_page_css() {
	return
		// Grip choices: each radio shows a small sample of the grip.
		'.qrac-grips{display:flex;flex-wrap:wrap;gap:10px}' .
		'.qrac-grips label{display:flex;flex-direction:column;align-items:center;gap:6px;min-width:78px;padding:10px 8px 8px;border:1px solid #dcdcde;border-radius:6px;cursor:pointer;background:#fff}' .
		'.qrac-grips label:has(input:checked){border-color:#2271b1;box-shadow:0 0 0 1px #2271b1;background:#f0f6fc}' .
		'.qrac-grips input{margin:0}' .
		'.qrac-g{display:block;height:22px;width:12px;position:relative;color:#787c82}' .
		'.qrac-g:before{content:"";position:absolute;top:0;bottom:0;left:50%}' .
		'.qrac-g-one:before{width:2px;margin-left:-1px;background:currentColor}' .
		'.qrac-g-two:before{width:6px;margin-left:-3px;border-left:2px solid;border-right:2px solid;box-sizing:border-box}' .
		'.qrac-g-three:before{width:8px;margin-left:-4px;background:repeating-linear-gradient(90deg,currentColor 0 2px,transparent 2px 3px)}' .
		'.qrac-g-dots:before{width:4px;margin-left:-2px;background:radial-gradient(circle,currentColor 1.5px,transparent 2px) 0 0/4px 6px}' .
		// The current widths, one block per list screen.
		'.qrac-screen-block{margin:12px 0 16px}.qrac-screen-block h3{margin:0 0 6px;font-size:14px;display:flex;gap:8px;align-items:center}' .
		'.qrac-screen-block h3 .button-link{font-size:12px;font-weight:400}' .
		'.qrac-screen-block h3 .button-link:disabled{color:#a7aaad;cursor:default;text-decoration:none}' .
		'.qrac-cols{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:6px 16px}' .
		'.qrac-cols label{display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:13px}' .
		'.qrac-cols input{width:80px}.qrac-cols label>span:last-child{white-space:nowrap}' .
		'.qrac-total{margin:6px 0 0;color:#50575e;font-size:12px}.qrac-total.is-over{color:#b32d2e}' .
		'.qrac-equal-note{display:none;padding:8px 10px;border-left:4px solid #dba617;background:#fcf9e8;margin:10px 0}' .
		'.qrac-is-equal .qrac-equal-note{display:block}.qrac-is-equal .qrac-screens{opacity:.5}' .
		// Mock list in the preview.
		'.qrac-mock{width:100%;border-collapse:collapse;table-layout:fixed;font-size:12px}' .
		'.qrac-mock th,.qrac-mock td{border-bottom:1px solid #dcdcde;padding:7px 8px;text-align:left;vertical-align:top;overflow-wrap:anywhere}' .
		'.qrac-mock th{position:relative;font-weight:600;background:#f6f7f7}' .
		'.qrac-mock .cb{width:28px;padding-left:6px;padding-right:0}' .
		'.qrac-mock .pct{display:block;font-weight:400;color:#2271b1;font-size:11px;margin-top:2px}' .
		'.qrac-mock th .qrac-g{position:absolute;right:-6px;top:50%;margin-top:-9px;height:18px;color:#a7aaad}' .
		'.qrac-mock th:last-child .qrac-g{display:none}' .
		'.qrac-mock a{color:#2271b1;text-decoration:none}';
}

/**
 * The settings page.
 */
function qot_resize_admin_columns_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$set     = qot_resize_admin_columns_settings();
	$all     = qot_acw_get_all();
	$labels  = qot_acw_get_labels();
	$name    = QOT_ACW_OPTION;
	$is_eq   = ( 'equal' === $set['mode'] );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'QOT Resize Admin Columns', 'qot-resize-admin-columns' ); ?></h1>
		<p><?php esc_html_e( 'Choose how the grip lines look and how wide the columns on your admin lists are. The preview updates as you go.', 'qot-resize-admin-columns' ); ?></p>
		<div class="qrac-wrap">
			<form method="post" action="options.php" id="qrac-form" class="<?php echo $is_eq ? 'qrac-is-equal' : ''; ?>">
				<?php settings_fields( 'qot_resize_admin_columns' ); ?>

				<div class="qrac-card qrac-c1">
					<h2><?php esc_html_e( 'Grip lines', 'qot-resize-admin-columns' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Grip style', 'qot-resize-admin-columns' ); ?></th>
							<td>
								<div class="qrac-grips">
									<?php foreach ( qot_resize_admin_columns_grips() as $key => $label ) : ?>
										<label>
											<span class="qrac-g qrac-g-<?php echo esc_attr( $key ); ?>" aria-hidden="true"></span>
											<span><?php echo esc_html( $label ); ?></span>
											<input type="radio" name="<?php echo esc_attr( $name ); ?>[grip]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $set['grip'], $key ); ?>>
										</label>
									<?php endforeach; ?>
								</div>
								<p class="description"><?php esc_html_e( 'The small mark between column headings that you drag. Pick the one you find easiest to spot.', 'qot-resize-admin-columns' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<div class="qrac-card qrac-c2">
					<h2><?php esc_html_e( 'Column widths', 'qot-resize-admin-columns' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'How wide', 'qot-resize-admin-columns' ); ?></th>
							<td>
								<fieldset>
									<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[mode]" value="manual" <?php checked( $set['mode'], 'manual' ); ?>> <?php esc_html_e( 'Set them myself (drag the grip lines, or type the numbers below)', 'qot-resize-admin-columns' ); ?></label><br>
									<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[mode]" value="equal" <?php checked( $set['mode'], 'equal' ); ?>> <?php esc_html_e( 'Make every column the same width', 'qot-resize-admin-columns' ); ?></label>
								</fieldset>
								<p class="description"><?php esc_html_e( 'Same width shares the space evenly between the columns you can see, on every list, and hides the grip lines. The checkbox column always stays narrow.', 'qot-resize-admin-columns' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<div class="qrac-card qrac-c3">
					<h2><?php esc_html_e( 'Your current widths', 'qot-resize-admin-columns' ); ?></h2>
					<p class="qrac-equal-note"><?php esc_html_e( 'Same width is on, so these numbers are kept but not used. Switch to "Set them myself" to use them again.', 'qot-resize-admin-columns' ); ?></p>
					<?php if ( empty( $all ) ) : ?>
						<p><?php
							printf(
								/* translators: %s: link to the Posts list */
								esc_html__( 'You have not resized any list yet. Drag the grip lines on %s and your widths show up here.', 'qot-resize-admin-columns' ),
								'<a href="' . esc_url( admin_url( 'edit.php' ) ) . '">' . esc_html__( 'Posts > All Posts', 'qot-resize-admin-columns' ) . '</a>'
							);
						?></p>
					<?php else : ?>
						<div class="qrac-screens">
						<?php foreach ( $all as $screen => $cols ) : ?>
							<div class="qrac-screen-block" data-screen="<?php echo esc_attr( $screen ); ?>">
								<h3><?php echo esc_html( qot_acw_screen_name( $screen ) ); ?>
									<button type="button" class="button-link qrac-make-equal"><?php esc_html_e( 'Make equal', 'qot-resize-admin-columns' ); ?></button>
									<button type="button" class="button-link qrac-undo" disabled><?php esc_html_e( 'Undo', 'qot-resize-admin-columns' ); ?></button>
								</h3>
								<div class="qrac-cols">
									<?php foreach ( $cols as $col => $pct ) :
										$label = isset( $labels[ $screen ][ $col ] ) && '' !== $labels[ $screen ][ $col ] ? $labels[ $screen ][ $col ] : ucwords( str_replace( array( '_', '-' ), ' ', $col ) );
										?>
										<label><span><?php echo esc_html( $label ); ?></span>
											<span><input type="number" min="2" max="95" step="0.5" name="qot_acw_user[<?php echo esc_attr( $screen ); ?>][<?php echo esc_attr( $col ); ?>]" value="<?php echo esc_attr( round( $pct, 1 ) ); ?>" data-col="<?php echo esc_attr( $col ); ?>" data-label="<?php echo esc_attr( $label ); ?>"> %</span>
										</label>
									<?php endforeach; ?>
								</div>
								<p class="qrac-total"></p>
							</div>
						<?php endforeach; ?>
						</div>
						<p class="description"><?php esc_html_e( 'These are the widths you set by dragging, as a share of the whole list. Type a new number to change one, then save. The last column on a list takes whatever space is left.', 'qot-resize-admin-columns' ); ?></p>
					<?php endif; ?>
				</div>

				<?php submit_button(); ?>
				<?php qot_resize_admin_columns_help_box(); ?>
			</form>

			<div class="qrac-side qrac-card qrac-preview">
				<h2><?php esc_html_e( 'Preview', 'qot-resize-admin-columns' ); ?> <span class="qrac-live"><?php esc_html_e( 'Live', 'qot-resize-admin-columns' ); ?></span></h2>
				<div class="qrac-screen"><table class="qrac-mock" id="qrac-mock"></table></div>
				<p class="description" id="qrac-preview-line"></p>
			</div>
		</div>
	</div>
	<?php
	$first = '';
	foreach ( array_merge( array( 'edit-post' ), array_keys( $all ) ) as $s ) {
		if ( isset( $all[ $s ] ) ) {
			$first = $s;
			break;
		}
	}
	$data = array(
		'screen'     => $first,
		'screenName' => $first ? qot_acw_screen_name( $first ) : __( 'Posts', 'qot-resize-admin-columns' ),
		'sample'     => array(
			'title'      => __( 'Title', 'qot-resize-admin-columns' ),
			'categories' => __( 'Categories', 'qot-resize-admin-columns' ),
			'tags'       => __( 'Tags', 'qot-resize-admin-columns' ),
			'date'       => __( 'Date', 'qot-resize-admin-columns' ),
		),
		'row'        => array( __( 'Robot Vacuum Buying Guide: Mop Combos, Pet Hair and Budget Tips', 'qot-resize-admin-columns' ), __( 'Gadgets', 'qot-resize-admin-columns' ), __( 'Buying Guides', 'qot-resize-admin-columns' ), '2026/12/12' ),
		'txt'        => array(
			'total'   => __( 'Total %s%% of the list (the checkbox and the last column share the rest).', 'qot-resize-admin-columns' ),
			'over'    => __( 'Total %s%% is more than the list can fit: the numbers will be scaled down to fit.', 'qot-resize-admin-columns' ),
			'equal'   => __( 'Every column the same width, as on all your lists. Grip lines are hidden.', 'qot-resize-admin-columns' ),
			'manual'  => __( 'How the %s list looks with your widths, and the grip lines you drag.', 'qot-resize-admin-columns' ),
			'nothing' => __( 'How a list looks with the grip lines you drag. Your own widths show here once you have resized a list.', 'qot-resize-admin-columns' ),
		),
	);
	?>
	<script>
	( function () {
		var D = <?php echo wp_json_encode( $data ); ?>;
		var form = document.getElementById( 'qrac-form' );
		var mock = document.getElementById( 'qrac-mock' );
		var line = document.getElementById( 'qrac-preview-line' );

		function val( n ) {
			var c = form.querySelector( 'input[name="<?php echo esc_js( $name ); ?>[' + n + ']"]:checked' );
			return c ? c.value : '';
		}
		function esc( s ) {
			var d = document.createElement( 'div' );
			d.textContent = s;
			return d.innerHTML;
		}

		function totals() {
			form.querySelectorAll( '.qrac-screen-block' ).forEach( function ( b ) {
				var inputs = b.querySelectorAll( 'input[type=number]' );
				var sum = 0, last = 0;
				inputs.forEach( function ( i, k ) {
					var v = parseFloat( i.value ) || 0;
					sum += v;
					if ( k === inputs.length - 1 ) {
						last = v;
					}
				} );
				var shown = Math.round( sum * 10 ) / 10;
				var t = b.querySelector( '.qrac-total' );
				var over = sum - last > 94;
				t.textContent = ( over ? D.txt.over : D.txt.total ).replace( '%s', shown ).replace( '%%', '%' );
				t.classList.toggle( 'is-over', over );
			} );
		}

		function preview() {
			var grip = val( 'grip' ) || 'two';
			var equal = val( 'mode' ) === 'equal';
			form.classList.toggle( 'qrac-is-equal', equal );
			totals();

			// Columns: the user's first resized list, else a sample Posts list.
			var cols = [];
			var block = D.screen ? form.querySelector( '.qrac-screen-block[data-screen="' + D.screen + '"]' ) : null;
			if ( block ) {
				block.querySelectorAll( 'input[type=number]' ).forEach( function ( i ) {
					cols.push( { label: i.dataset.label, pct: parseFloat( i.value ) || 0 } );
				} );
			} else {
				Object.keys( D.sample ).forEach( function ( k ) {
					cols.push( { label: D.sample[ k ], pct: 0 } );
				} );
			}
			var n = cols.length;
			var room = 100 - 4; // the checkbox column keeps about 4% of the preview
			var sumBeforeLast = 0;
			cols.forEach( function ( c, k ) {
				if ( k < n - 1 ) {
					sumBeforeLast += c.pct;
				}
			} );
			var scale = sumBeforeLast > room - 6 ? ( room - 6 ) / sumBeforeLast : 1;

			var head = '<tr><th class="cb"><input type="checkbox" disabled></th>';
			cols.forEach( function ( c, k ) {
				var w;
				if ( equal || ! c.pct ) {
					w = room / n;
				} else if ( k === n - 1 ) {
					w = room - sumBeforeLast * scale;
				} else {
					w = c.pct * scale;
				}
				w = Math.round( w * 10 ) / 10;
				var g = equal ? '' : '<span class="qrac-g qrac-g-' + grip + '"></span>';
				head += '<th style="width:' + w + '%">' + esc( c.label ) + '<span class="pct">' + w + '%</span>' + g + '</th>';
			} );
			head += '</tr>';
			var rows = '';
			for ( var r = 0; r < 2; r++ ) {
				rows += '<tr><td class="cb"><input type="checkbox" disabled></td>';
				cols.forEach( function ( c, k ) {
					var text = block ? ( k === 0 ? '…' : '' ) : ( D.row[ k ] || '' );
					if ( block ) {
						var l = c.label.toLowerCase();
						text = /title/.test( l ) ? D.row[ 0 ] : /categor/.test( l ) ? D.row[ 1 ] : /tag/.test( l ) ? D.row[ 2 ] : /date/.test( l ) ? D.row[ 3 ] : '';
					}
					rows += '<td>' + ( k === 0 || /title/i.test( c.label ) ? '<a href="#">' + esc( text ) + '</a>' : esc( text ) ) + '</td>';
				} );
				rows += '</tr>';
			}
			mock.innerHTML = '<thead>' + head + '</thead><tbody>' + rows + '</tbody>';
			line.textContent = equal ? D.txt.equal : ( block ? D.txt.manual.replace( '%s', D.screenName ) : D.txt.nothing );
		}

		form.addEventListener( 'input', preview );
		form.addEventListener( 'change', preview );
		mock.addEventListener( 'click', function ( e ) {
			e.preventDefault();
		} );
		// Undo: back to the numbers the page opened with (nothing is saved until Save Changes).
		form.querySelectorAll( '.qrac-screen-block' ).forEach( function ( blk ) {
			var inputs = blk.querySelectorAll( 'input[type=number]' );
			var start = Array.prototype.map.call( inputs, function ( i ) {
				return i.value;
			} );
			var undo = blk.querySelector( '.qrac-undo' );
			function changed() {
				return Array.prototype.some.call( inputs, function ( i, k ) {
					return i.value !== start[ k ];
				} );
			}
			blk.addEventListener( 'input', function () {
				undo.disabled = ! changed();
			} );
			blk.addEventListener( 'qrac-changed', function () {
				undo.disabled = ! changed();
			} );
			undo.addEventListener( 'click', function () {
				inputs.forEach( function ( i, k ) {
					i.value = start[ k ];
				} );
				undo.disabled = true;
				preview();
			} );
		} );
		form.querySelectorAll( '.qrac-make-equal' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				var inputs = b.closest( '.qrac-screen-block' ).querySelectorAll( 'input[type=number]' );
				var each = Math.round( 94 / ( inputs.length + 0.0001 ) * 10 ) / 10;
				inputs.forEach( function ( i ) {
					i.value = each;
				} );
				b.closest( '.qrac-screen-block' ).dispatchEvent( new Event( 'qrac-changed' ) );
				preview();
			} );
		} );
		preview();
	}() );
	</script>
	<?php
}

/**
 * Remove saved widths and settings when the plugin is deleted.
 */
register_uninstall_hook( __FILE__, 'qot_acw_uninstall' );
function qot_acw_uninstall() {
	delete_option( QOT_ACW_OPTION );
	delete_metadata( 'user', 0, QOT_ACW_META, '', true );
	delete_metadata( 'user', 0, QOT_ACW_LABELS, '', true );
	delete_metadata( 'user', 0, 'qot_acw_tip_seen', '', true );
}
