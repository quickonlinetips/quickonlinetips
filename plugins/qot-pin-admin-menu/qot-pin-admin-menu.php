<?php
/**
 * Plugin Name:       QOT Pin Admin Menu
 * Plugin URI:        https://www.quickonlinetips.com/archives/qot-pin-admin-menu-wordpress-plugin/
 * Description:       Hover any item in the WordPress admin menu and click the pin: it moves to the top of the menu and stays there. Click the pin again to unpin it.
 * Version:           0.2.0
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

define( 'QOT_PAM_VERSION', '0.2.0' );
define( 'QOT_PAM_META', 'qot_pin_admin_menu' );
define( 'QOT_PAM_OPTION', 'qot_pin_admin_menu_look' );

require_once __DIR__ . '/includes/admin-common.php';

/**
 * The pin designs to choose from: label, Dashicons character and turn.
 */
function qot_pin_admin_menu_designs() {
	return array(
		'pin_tilted' => array( __( 'Tilted pin', 'qot-pin-admin-menu' ), 'f109', 45 ),
		'pin'        => array( __( 'Upright pin', 'qot-pin-admin-menu' ), 'f109', 0 ),
		'star_empty' => array( __( 'Star outline', 'qot-pin-admin-menu' ), 'f154', 0 ),
		'star'       => array( __( 'Star', 'qot-pin-admin-menu' ), 'f155', 0 ),
		'heart'      => array( __( 'Heart', 'qot-pin-admin-menu' ), 'f487', 0 ),
		'flag'       => array( __( 'Flag', 'qot-pin-admin-menu' ), 'f227', 0 ),
		'location'   => array( __( 'Map pin', 'qot-pin-admin-menu' ), 'f230', 0 ),
		'arrow'      => array( __( 'Up arrow', 'qot-pin-admin-menu' ), 'f342', 0 ),
		'lock'       => array( __( 'Lock', 'qot-pin-admin-menu' ), 'f160', 0 ),
	);
}

/**
 * Defaults: the look the plugin had before it had settings.
 */
function qot_pin_admin_menu_defaults() {
	return array(
		'off_design' => 'pin_tilted',
		'off_color'  => '#c3c4c7',
		'on_design'  => 'pin',
		'on_color'   => '#72aee6',
		'on_always'  => true,
	);
}

/**
 * Saved look merged over the defaults.
 */
function qot_pin_admin_menu_settings() {
	$saved = get_option( QOT_PAM_OPTION, array() );
	return array_merge( qot_pin_admin_menu_defaults(), is_array( $saved ) ? $saved : array() );
}

/**
 * Check every field before it is saved.
 */
function qot_pin_admin_menu_sanitize( $in ) {
	$in      = is_array( $in ) ? $in : array();
	$def     = qot_pin_admin_menu_defaults();
	$designs = qot_pin_admin_menu_designs();
	$out     = array();
	foreach ( array( 'off', 'on' ) as $k ) {
		$d                    = isset( $in[ $k . '_design' ] ) ? sanitize_key( $in[ $k . '_design' ] ) : '';
		$out[ $k . '_design' ] = isset( $designs[ $d ] ) ? $d : $def[ $k . '_design' ];
		$c                    = isset( $in[ $k . '_color' ] ) ? sanitize_hex_color( $in[ $k . '_color' ] ) : '';
		$out[ $k . '_color' ]  = $c ? $c : $def[ $k . '_color' ];
	}
	$out['on_always'] = ! empty( $in['on_always'] );
	return $out;
}

/**
 * The CSS for the chosen pin designs and colours, added after the plugin's own stylesheet.
 */
function qot_pin_admin_menu_look_css( $set ) {
	$designs = qot_pin_admin_menu_designs();
	$off     = $designs[ $set['off_design'] ];
	$on      = $designs[ $set['on_design'] ];
	$b       = '#adminmenu li.menu-top > .qpam-pin';
	$css     = $b . '{color:' . $set['off_color'] . '}' .
		$b . ':before{content:"\\' . $off[1] . '";transform:rotate(' . (int) $off[2] . 'deg)}' .
		$b . '[aria-pressed="true"]{color:' . $set['on_color'] . '}' .
		$b . '[aria-pressed="true"]:before{content:"\\' . $on[1] . '";transform:rotate(' . (int) $on[2] . 'deg)}';
	if ( ! $set['on_always'] ) {
		// Pinned items show their pin only on hover, like the others.
		$css .= $b . '[aria-pressed="true"]{opacity:0}#adminmenu li.menu-top:hover > .qpam-pin[aria-pressed="true"],' . $b . '[aria-pressed="true"]:focus{opacity:1}';
	}
	return $css;
}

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
	wp_add_inline_style( 'qot-pin-admin-menu', qot_pin_admin_menu_look_css( qot_pin_admin_menu_settings() ) );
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
 * Settings and Support links on the Plugins screen.
 */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	return qot_pin_admin_menu_plugin_links( admin_url( 'options-general.php?page=qot-pin-admin-menu' ), $links );
} );

add_action( 'admin_init', function () {
	register_setting(
		'qot_pin_admin_menu',
		QOT_PAM_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'qot_pin_admin_menu_sanitize',
			'default'           => qot_pin_admin_menu_defaults(),
		)
	);
} );

add_action( 'admin_menu', function () {
	$hook = add_options_page(
		__( 'QOT Pin Admin Menu', 'qot-pin-admin-menu' ),
		__( 'QOT Pin Admin Menu', 'qot-pin-admin-menu' ),
		'manage_options',
		'qot-pin-admin-menu',
		'qot_pin_admin_menu_page'
	);
	add_action( 'admin_enqueue_scripts', function ( $h ) use ( $hook ) {
		if ( $h !== $hook ) {
			return;
		}
		wp_register_style( 'qot-pin-admin-menu-admin', false, array( 'dashicons' ), QOT_PAM_VERSION );
		wp_enqueue_style( 'qot-pin-admin-menu-admin' );
		wp_add_inline_style( 'qot-pin-admin-menu-admin', qot_pin_admin_menu_admin_base_css() . qot_pin_admin_menu_page_css() );
		wp_register_script( 'qot-pin-admin-menu-admin', false, array(), QOT_PAM_VERSION, true );
		wp_enqueue_script( 'qot-pin-admin-menu-admin' );
		$designs = array();
		foreach ( qot_pin_admin_menu_designs() as $key => $d ) {
			$designs[ $key ] = array( 'glyph' => $d[1], 'turn' => $d[2] );
		}
		wp_add_inline_script(
			'qot-pin-admin-menu-admin',
			'window.QOTPAMPage = ' . wp_json_encode(
				array(
					'designs'  => $designs,
					'defaults' => qot_pin_admin_menu_defaults(),
					'items'    => array(
						array( __( 'Comments', 'qot-pin-admin-menu' ), 'f101', 'on' ),
						array( __( 'Media', 'qot-pin-admin-menu' ), 'f104', 'on' ),
						array( __( 'Dashboard', 'qot-pin-admin-menu' ), 'f226', 'hover' ),
						array( __( 'Posts', 'qot-pin-admin-menu' ), 'f109', '' ),
						array( __( 'Pages', 'qot-pin-admin-menu' ), 'f105', '' ),
						array( __( 'Appearance', 'qot-pin-admin-menu' ), 'f100', '' ),
					),
				)
			) . ';' . qot_pin_admin_menu_page_js()
		);
	} );
} );

/**
 * Page-only CSS: design choices and the mock admin menu in the preview.
 */
function qot_pin_admin_menu_page_css() {
	return
		'.qpam-designs{display:flex;flex-wrap:wrap;gap:6px;margin:0}' .
		'.qpam-designs label{display:inline-flex;align-items:center;gap:6px;padding:5px 10px 5px 6px;border:1px solid #dcdcde;border-radius:4px;background:#fff;cursor:pointer}' .
		'.qpam-designs label:has(input:checked){border-color:#2271b1;background:#f0f6fc;box-shadow:0 0 0 1px #2271b1}' .
		'.qpam-designs input{margin:0}' .
		'.qpam-glyph{display:inline-block;width:20px;font:normal 18px/1 dashicons;text-align:center;color:#50575e}' .
		'.qpam-colorrow{display:flex;align-items:center;gap:10px}' .
		'.qpam-colorrow input[type=color]{width:46px;height:30px;padding:2px;border:1px solid #8c8f94;border-radius:4px;background:#fff;cursor:pointer}' .
		'.qpam-colorrow code{font-size:12px}' .
		'.qpam-screen.qpam-menuwrap{padding:0;background:#f0f0f1;display:flex;min-height:250px}' .
		'.qpam-mock{width:200px;background:#1d2327;padding:8px 0;margin:0;list-style:none}' .
		'.qpam-mock li{position:relative;display:flex;align-items:center;gap:8px;height:34px;padding:0 10px;margin:0;color:#f0f0f1;font-size:14px}' .
		'.qpam-mock li.is-hover{background:#2c3338;color:#72aee6}' .
		'.qpam-mock li.is-last{box-shadow:0 7px 0 -6px rgba(240,246,252,.25);margin-bottom:6px}' .
		'.qpam-mock .qpam-icon{font:normal 20px/1 dashicons;color:#a7aaad;width:20px}' .
		'.qpam-mock .qpam-mpin{position:absolute;right:6px;top:6px;width:22px;height:22px;border-radius:4px;font:normal 16px/22px dashicons;text-align:center}' .
		'.qpam-mock li.is-hover .qpam-mpin{background:rgba(0,0,0,.35)}' .
		'.qpam-mockpage{flex:1;padding:14px;color:#50575e;font-size:12px}' .
		'.qpam-mockpage b{display:block;height:10px;margin:0 0 10px;border-radius:3px;background:#dcdcde}';
}

/**
 * Print a row of design choices and a colour picker for one pin state.
 */
function qot_pin_admin_menu_state_rows( $set, $k ) {
	$name = QOT_PAM_OPTION;
	$def  = qot_pin_admin_menu_defaults();
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Design', 'qot-pin-admin-menu' ); ?></th>
		<td>
			<fieldset class="qpam-designs">
				<legend class="screen-reader-text"><?php esc_html_e( 'Design', 'qot-pin-admin-menu' ); ?></legend>
				<?php foreach ( qot_pin_admin_menu_designs() as $key => $d ) : ?>
					<label>
						<input type="radio" name="<?php echo esc_attr( $name . '[' . $k . '_design]' ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( $set[ $k . '_design' ], $key ); ?>>
						<span class="qpam-glyph" aria-hidden="true" style="transform:rotate(<?php echo (int) $d[2]; ?>deg)"><?php echo esc_html( html_entity_decode( '&#x' . $d[1] . ';', ENT_QUOTES, 'UTF-8' ) ); ?></span>
						<?php echo esc_html( $d[0] ); ?>
					</label>
				<?php endforeach; ?>
			</fieldset>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="qpam-<?php echo esc_attr( $k ); ?>-color"><?php esc_html_e( 'Colour', 'qot-pin-admin-menu' ); ?></label></th>
		<td>
			<div class="qpam-colorrow">
				<input type="color" id="qpam-<?php echo esc_attr( $k ); ?>-color" name="<?php echo esc_attr( $name . '[' . $k . '_color]' ); ?>" value="<?php echo esc_attr( $set[ $k . '_color' ] ); ?>" data-default="<?php echo esc_attr( $def[ $k . '_color' ] ); ?>">
				<code class="qpam-hex"><?php echo esc_html( $set[ $k . '_color' ] ); ?></code>
				<button type="button" class="button-link qpam-reset"><?php esc_html_e( 'Reset', 'qot-pin-admin-menu' ); ?></button>
			</div>
		</td>
	</tr>
	<?php
}

/**
 * The settings page.
 */
function qot_pin_admin_menu_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$set = qot_pin_admin_menu_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'QOT Pin Admin Menu', 'qot-pin-admin-menu' ); ?></h1>
		<p><?php esc_html_e( 'Hover any item in the admin menu and click its pin to keep it at the top. Here you choose how the pins look. The preview updates as you go.', 'qot-pin-admin-menu' ); ?></p>
		<div class="qpam-wrap">
			<form method="post" action="options.php" id="qpam-form">
				<?php settings_fields( 'qot_pin_admin_menu' ); ?>
				<div class="qpam-card qpam-c1">
					<h2><?php esc_html_e( 'Pin to pin an item', 'qot-pin-admin-menu' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Shows when you hover over a menu item that is not pinned yet.', 'qot-pin-admin-menu' ); ?></p>
					<table class="form-table" role="presentation"><?php qot_pin_admin_menu_state_rows( $set, 'off' ); ?></table>
				</div>
				<div class="qpam-card qpam-c2">
					<h2><?php esc_html_e( 'Pin on pinned items', 'qot-pin-admin-menu' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Marks the items at the top of the menu that are pinned. Click it to unpin.', 'qot-pin-admin-menu' ); ?></p>
					<table class="form-table" role="presentation">
						<?php qot_pin_admin_menu_state_rows( $set, 'on' ); ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Always show', 'qot-pin-admin-menu' ); ?></th>
							<td>
								<label><input type="checkbox" name="<?php echo esc_attr( QOT_PAM_OPTION . '[on_always]' ); ?>" value="1" <?php checked( $set['on_always'] ); ?>> <?php esc_html_e( 'Keep the pin showing on pinned items', 'qot-pin-admin-menu' ); ?></label>
								<p class="description"><?php esc_html_e( 'So everyone can see at a glance which items are pinned. Untick to show it only on hover.', 'qot-pin-admin-menu' ); ?></p>
							</td>
						</tr>
					</table>
				</div>
				<?php submit_button(); ?>
				<?php qot_pin_admin_menu_help_box(); ?>
			</form>
			<div class="qpam-side qpam-card qpam-preview">
				<h2><?php esc_html_e( 'Preview', 'qot-pin-admin-menu' ); ?> <span class="qpam-live"><?php esc_html_e( 'Live', 'qot-pin-admin-menu' ); ?></span></h2>
				<div class="qpam-screen qpam-menuwrap"><ul class="qpam-mock" id="qpam-mock"></ul><div class="qpam-mockpage"><b style="width:60%"></b><b></b><b style="width:80%"></b><b style="width:70%"></b></div></div>
				<p class="description"><?php esc_html_e( 'Comments and Media are pinned; the mouse is over Dashboard, which is not pinned yet.', 'qot-pin-admin-menu' ); ?></p>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Settings page script: live preview and the colour Reset links.
 */
function qot_pin_admin_menu_page_js() {
	return <<<'JS'
( function () {
	var D = window.QOTPAMPage, form = document.getElementById( 'qpam-form' ), mock = document.getElementById( 'qpam-mock' );
	if ( ! D || ! form || ! mock ) {
		return;
	}
	var N = 'qot_pin_admin_menu_look';
	function val( k ) {
		var el = form.querySelector( '[name="' + N + '[' + k + ']"]:checked' ) || form.querySelector( '[name="' + N + '[' + k + ']"]:not([type=radio])' );
		if ( ! el ) {
			return '';
		}
		return el.type === 'checkbox' ? el.checked : el.value;
	}
	function glyph( code ) {
		return String.fromCharCode( parseInt( code, 16 ) );
	}
	function preview() {
		var always = val( 'on_always' );
		mock.innerHTML = '';
		D.items.forEach( function ( it, i ) {
			var li = document.createElement( 'li' ), icon = document.createElement( 'span' );
			icon.className = 'qpam-icon';
			icon.textContent = glyph( it[1] );
			li.appendChild( icon );
			li.appendChild( document.createTextNode( it[0] ) );
			var state = it[2] === 'on' ? 'on' : 'off', show = it[2] === 'hover' || ( it[2] === 'on' && always );
			if ( it[2] === 'hover' ) {
				li.className = 'is-hover';
			}
			if ( it[2] === 'on' && ( ! D.items[ i + 1 ] || D.items[ i + 1 ][2] !== 'on' ) ) {
				li.className = 'is-last';
			}
			if ( show ) {
				var d = D.designs[ val( state + '_design' ) ] || D.designs.pin, p = document.createElement( 'span' );
				p.className = 'qpam-mpin';
				p.textContent = glyph( d.glyph );
				p.style.color = val( state + '_color' );
				p.style.transform = 'rotate(' + d.turn + 'deg)';
				li.appendChild( p );
			}
			mock.appendChild( li );
		} );
		form.querySelectorAll( 'input[type=color]' ).forEach( function ( c ) {
			var row = c.parentNode;
			row.querySelector( '.qpam-hex' ).textContent = c.value;
			row.querySelector( '.qpam-reset' ).disabled = c.value.toLowerCase() === c.getAttribute( 'data-default' ).toLowerCase();
		} );
	}
	form.addEventListener( 'click', function ( e ) {
		if ( e.target.classList.contains( 'qpam-reset' ) ) {
			var c = e.target.parentNode.querySelector( 'input[type=color]' );
			c.value = c.getAttribute( 'data-default' );
			preview();
		}
	} );
	form.addEventListener( 'input', preview );
	form.addEventListener( 'change', preview );
	preview();
} )();
JS;
}

/**
 * Remove every user's pins when the plugin is deleted.
 */
function qot_pin_admin_menu_uninstall() {
	delete_metadata( 'user', 0, 'qot_pin_admin_menu', '', true );
	delete_option( 'qot_pin_admin_menu_look' );
}
register_uninstall_hook( __FILE__, 'qot_pin_admin_menu_uninstall' );
