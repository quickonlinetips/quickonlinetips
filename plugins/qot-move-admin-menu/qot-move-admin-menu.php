<?php
/**
 * Plugin Name:       QOT Move Admin Menu
 * Plugin URI:        https://www.quickonlinetips.com/archives/qot-move-admin-menu-wordpress-plugin/
 * Description:       Move the WordPress admin menu to the left, right, top or bottom of the screen, and choose whether it opens full or collapsed to icons.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Quick Online Tips
 * Author URI:        https://www.quickonlinetips.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       qot-move-admin-menu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'QOTDEV_MAM_VERSION', '1.0.0' );
define( 'QOTDEV_MAM_OPTION', 'qotdev_move_admin_menu' );

require_once __DIR__ . '/includes/admin-common.php';

/**
 * Defaults change nothing: the menu stays on the left and WordPress
 * remembers each person's own open or collapsed choice.
 */
function qotdev_move_admin_menu_defaults() {
	return array(
		'position' => 'left',     // left | right | top | bottom.
		'start'    => 'remember', // remember | open | collapsed.
	);
}

/**
 * Saved settings merged over the defaults.
 */
function qotdev_move_admin_menu_settings() {
	$saved = get_option( QOTDEV_MAM_OPTION, array() );
	return array_merge( qotdev_move_admin_menu_defaults(), is_array( $saved ) ? $saved : array() );
}

/**
 * Where the menu can go.
 */
function qotdev_move_admin_menu_positions() {
	return array(
		'left'   => __( 'Left', 'qot-move-admin-menu' ),
		'right'  => __( 'Right', 'qot-move-admin-menu' ),
		'top'    => __( 'Top', 'qot-move-admin-menu' ),
		'bottom' => __( 'Bottom', 'qot-move-admin-menu' ),
	);
}

/**
 * How the menu looks when a page opens.
 */
function qotdev_move_admin_menu_starts() {
	return array(
		'remember'  => __( 'Remember what each person last chose (WordPress default)', 'qot-move-admin-menu' ),
		'open'      => __( 'Always open, with names', 'qot-move-admin-menu' ),
		'collapsed' => __( 'Always collapsed, icons only', 'qot-move-admin-menu' ),
	);
}

/* ---------- The menu itself ---------- */

/**
 * Open or collapse the menu as each page loads. WordPress keeps this choice in
 * the "mfold" user setting (o = open, f = folded); setting it here, before the
 * admin header is printed, makes this page open the chosen way. The Collapse
 * button still works for the page that is open.
 */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || ! get_current_user_id() ) {
		return;
	}
	$set  = qotdev_move_admin_menu_settings();
	$want = '';
	if ( 'collapsed' === $set['start'] ) {
		$want = 'f';
	} elseif ( 'open' === $set['start'] ) {
		$want = 'o';
	}
	if ( '' !== $want && get_user_setting( 'mfold' ) !== $want && ! headers_sent() ) {
		set_user_setting( 'mfold', $want );
	}
} );

/**
 * The CSS that moves the menu. Phones (782px and narrower) keep the normal
 * WordPress menu. Left needs nothing.
 *
 * @param string $position left | right | top | bottom.
 * @return string
 */
function qotdev_move_admin_menu_css( $position ) {
	// Hidden submenus of the Link Whisper plugin stick out like a submenu; move them with the others.
	$subs = '#adminmenu .wp-submenu,#adminmenu .wp-has-current-submenu .wp-submenu,#adminmenu .wpil-settings-menu-tabs';

	// The small white arrows that point from the menu into the page.
	$arrows = '#adminmenu li a.menu-top:after,#adminmenu li.menu-top:after,#adminmenu li.wp-has-submenu:after{display:none!important}';

	// When the menu is collapsed, WordPress hides each name by moving it 999px to the
	// left. Away from the left edge that lands on the page itself, so hide the names
	// the screen-reader way instead (still read out, never seen).
	$hide = '{position:absolute!important;left:auto!important;width:1px;height:1px;padding:0;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap}';
	$names = '.folded #adminmenu div.wp-menu-name' . $hide;
	$auto_names = '.auto-fold #adminmenu div.wp-menu-name' . $hide;

	switch ( $position ) {
		case 'right':
			$css = '@media screen and (min-width:783px){'
				// WordPress floats the menu left, and pins it at left:0 once you scroll.
				. '#adminmenuback,#adminmenuwrap{float:right;left:auto;right:0}'
				. '#wpcontent,#wpfooter{margin-left:0;margin-right:160px}'
				. '.folded #wpcontent,.folded #wpfooter{margin-left:0;margin-right:36px}'
				// Submenus fly out to the left of the menu.
				. '#adminmenu .wp-submenu,#adminmenu .wpil-settings-menu-tabs{left:auto!important;right:160px}'
				. '#adminmenu .wp-has-current-submenu .wp-submenu{right:auto}'
				. '.folded #adminmenu .wp-submenu,.folded #adminmenu .wp-has-current-submenu .wp-submenu,.folded #adminmenu .wpil-settings-menu-tabs{right:36px}'
				. $arrows
				. $names
				. '}'
				. '@media screen and (min-width:783px) and (max-width:960px){'
				. '.auto-fold #wpcontent,.auto-fold #wpfooter{margin-left:0;margin-right:36px}'
				. '.auto-fold #adminmenu .wp-submenu,.auto-fold #adminmenu .wp-has-current-submenu .wp-submenu,.auto-fold #adminmenu .wpil-settings-menu-tabs{right:36px}'
				. $auto_names
				. '}';
			break;

		case 'top':
		case 'bottom':
			$top = ( 'top' === $position );
			$css = '@media screen and (min-width:783px){'
				. '#adminmenuback,#adminmenu li.wp-menu-separator{display:none}'
				. '#wpcontent,#wpfooter{margin-left:0!important}'
				. '#adminmenu{float:none;width:auto!important;display:flex;flex-wrap:wrap;margin:0!important;padding:0 6px}'
				. '#adminmenu>li.menu-top,#adminmenu>li#collapse-menu{position:relative}'
				// Submenus drop down from the top bar, or open upwards from the bottom bar.
				. $subs . '{position:absolute!important;display:none;left:0!important;right:auto!important;margin:0!important;min-width:180px;width:auto!important;'
				. ( $top ? 'top:100%!important;bottom:auto!important;box-shadow:0 3px 5px rgba(0,0,0,.2)!important}' : 'top:auto!important;bottom:100%!important;box-shadow:0 -3px 5px rgba(0,0,0,.2)!important}' )
				. '#adminmenu li.opensub>.wp-submenu,#adminmenu li.menu-top:hover>.wp-submenu,#adminmenu li.menu-top:focus-within>.wp-submenu{display:block}'
				// Keep an open drop-down above the second row of the bar. WordPress gives the
				// current page's submenu a low layer (3), so the row below drew on top of it.
				. $subs . '{z-index:9999!important}'
				. '#adminmenu>li.menu-top:hover,#adminmenu>li.opensub,#adminmenu>li.menu-top:focus-within{z-index:9999}'
				. $arrows
				// Open: icon and name side by side, wrapping onto a second row when needed.
				. '#adminmenu>li.menu-top,#adminmenu>li#collapse-menu,#adminmenu>li>a.menu-top,#collapse-button{width:auto!important}'
				. '#adminmenu div.wp-menu-name{padding-right:10px}'
				. '#collapse-button .collapse-button-label{white-space:nowrap;padding-right:10px}'
				// Collapsed: one neat row of icons; each name shows at the top of its pop-up.
				. '.folded #adminmenu>li.menu-top,.folded #adminmenu>li>a.menu-top,.folded #adminmenu>li#collapse-menu,.folded #collapse-button{width:36px!important}'
				. '.folded #collapse-button .collapse-button-label{display:none}'
				. $names;
			if ( $top ) {
				$css .= '#adminmenuwrap{position:relative!important;top:auto!important;float:none;width:100%!important;margin:0}';
			} else {
				$css .= '#adminmenuwrap{position:fixed!important;top:auto!important;bottom:0;left:0;right:0;width:100%!important;float:none;margin:0;z-index:9990;box-shadow:0 -2px 6px rgba(0,0,0,.25)}'
					. '#adminmenu{justify-content:center}'
					// Room at the end of the page so the bar never covers the last lines or the
					// footer: more while it shows names (two or three rows), less for one row of icons.
					. '#wpbody-content{padding-bottom:190px}#wpfooter{margin-bottom:120px}'
					. '.folded #wpbody-content{padding-bottom:110px}.folded #wpfooter{margin-bottom:40px}';
			}
			$css .= '}'
				. '@media screen and (min-width:783px) and (max-width:960px){'
				. '.auto-fold #adminmenu>li.menu-top,.auto-fold #adminmenu>li>a.menu-top,.auto-fold #adminmenu>li#collapse-menu,.auto-fold #collapse-button{width:36px!important}'
				. '.auto-fold #collapse-button .collapse-button-label{display:none}'
				. $auto_names
				. ( $top ? '' : '.auto-fold #wpbody-content{padding-bottom:110px}.auto-fold #wpfooter{margin-bottom:40px}' )
				. '}';
			break;

		default:
			$css = '';
	}
	return $css;
}

// Add the CSS to every admin page through WordPress's own style loader (no file needed).
add_action( 'admin_enqueue_scripts', function () {
	$css = qotdev_move_admin_menu_css( qotdev_move_admin_menu_settings()['position'] );
	if ( '' !== $css ) {
		wp_register_style( 'qot-move-admin-menu', false, array(), QOTDEV_MAM_VERSION );
		wp_enqueue_style( 'qot-move-admin-menu' );
		wp_add_inline_style( 'qot-move-admin-menu', $css );
	}
} );

/* ---------- Settings page ---------- */

add_action( 'admin_init', function () {
	register_setting(
		'qotdev_move_admin_menu',
		QOTDEV_MAM_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'qotdev_move_admin_menu_sanitize',
			'default'           => qotdev_move_admin_menu_defaults(),
		)
	);
} );

/**
 * Keep only the values the plugin knows.
 *
 * @param mixed $in Submitted values.
 * @return array
 */
function qotdev_move_admin_menu_sanitize( $in ) {
	$d  = qotdev_move_admin_menu_defaults();
	$in = is_array( $in ) ? $in : array();
	return array(
		'position' => ( isset( $in['position'] ) && array_key_exists( $in['position'], qotdev_move_admin_menu_positions() ) ) ? $in['position'] : $d['position'],
		'start'    => ( isset( $in['start'] ) && array_key_exists( $in['start'], qotdev_move_admin_menu_starts() ) ) ? $in['start'] : $d['start'],
	);
}

add_action( 'admin_menu', function () {
	$hook = add_options_page(
		__( 'QOT Move Admin Menu', 'qot-move-admin-menu' ),
		__( 'QOT Move Admin Menu', 'qot-move-admin-menu' ),
		'manage_options',
		'qot-move-admin-menu',
		'qotdev_move_admin_menu_page'
	);
	add_action( 'admin_enqueue_scripts', function ( $h ) use ( $hook ) {
		if ( $h !== $hook ) {
			return;
		}
		wp_register_style( 'qot-move-admin-menu-admin', false, array(), QOTDEV_MAM_VERSION );
		wp_enqueue_style( 'qot-move-admin-menu-admin' );
		wp_add_inline_style( 'qot-move-admin-menu-admin', qotdev_move_admin_menu_admin_base_css() . qotdev_move_admin_menu_page_css() );
		wp_register_script( 'qot-move-admin-menu-admin', false, array(), QOTDEV_MAM_VERSION, true );
		wp_enqueue_script( 'qot-move-admin-menu-admin' );
		wp_add_inline_script( 'qot-move-admin-menu-admin', qotdev_move_admin_menu_page_js() );
	} );
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	return qotdev_move_admin_menu_plugin_links( admin_url( 'options-general.php?page=qot-move-admin-menu' ), $links );
} );

/**
 * Page-only CSS: the position choices and the mock admin screen in the preview.
 */
function qotdev_move_admin_menu_page_css() {
	return
		// Position choices: each radio shows a tiny screen with the menu in that place.
		'.qmam-spots{display:flex;flex-wrap:wrap;gap:8px}' .
		'.qmam-spots label{display:flex;flex-direction:column;align-items:center;gap:6px;min-width:64px;padding:10px 6px 8px;border:1px solid #dcdcde;border-radius:6px;cursor:pointer;background:#fff}' .
		'.qmam-spots label:has(input:checked){border-color:#2271b1;box-shadow:0 0 0 1px #2271b1;background:#f0f6fc}' .
		'.qmam-spots input{margin:0}' .
		'.qmam-pic{display:flex;width:48px;height:34px;border:1px solid #a7aaad;border-radius:3px;background:#f6f7f7;overflow:hidden}' .
		'.qmam-pic:before{content:"";background:#2c3338;flex:0 0 11px}' .
		'.qmam-pic-right{flex-direction:row-reverse}' .
		'.qmam-pic-top,.qmam-pic-bottom{flex-direction:column}.qmam-pic-top:before,.qmam-pic-bottom:before{flex-basis:8px}' .
		'.qmam-pic-bottom{flex-direction:column-reverse}' .
		// The mock admin screen in the preview.
		'.qmam-screen{padding:0}' .
		'.qmam-mock{display:flex;flex-direction:column;height:300px;font-size:12px;background:#f0f0f1}' .
		'.qmam-bar{flex:0 0 18px;background:#1d2327}' .
		'.qmam-body{flex:1;display:flex;min-height:0}' .
		'.qmam-menu{background:#2c3338;color:#f0f0f1;display:flex;flex-direction:column;flex:0 0 auto;width:132px;overflow:hidden}' .
		'.qmam-item{display:flex;align-items:center;gap:6px;padding:5px 8px;white-space:nowrap}' .
		'.qmam-item .dashicons{font-size:16px;width:16px;height:16px;color:#a7aaad}' .
		'.qmam-item.is-current{background:#2271b1}.qmam-item.is-current .dashicons{color:#fff}' .
		'.qmam-page{flex:1;padding:12px 14px;min-width:0}' .
		'.qmam-page h3{margin:0 0 10px;font-size:15px;color:#1d2327}' .
		'.qmam-line{height:9px;border-radius:2px;background:#dcdcde;margin:0 0 9px}' .
		'.qmam-line:nth-child(odd){width:86%}.qmam-line:nth-child(3n){width:64%}' .
		'.qmam-folded .qmam-menu{width:32px}.qmam-folded .qmam-name{display:none}' .
		'.qmam-pos-right .qmam-body{flex-direction:row-reverse}' .
		'.qmam-pos-top .qmam-body,.qmam-pos-bottom .qmam-body{flex-direction:column}' .
		'.qmam-pos-bottom .qmam-body{flex-direction:column-reverse}' .
		'.qmam-pos-top .qmam-menu,.qmam-pos-bottom .qmam-menu{width:auto;flex-direction:row;flex-wrap:wrap;padding:0 4px}' .
		'.qmam-pos-bottom .qmam-menu{justify-content:center}' .
		'.qmam-pos-top .qmam-item,.qmam-pos-bottom .qmam-item{padding:5px 7px}';
}

/**
 * The settings page.
 */
function qotdev_move_admin_menu_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$set  = qotdev_move_admin_menu_settings();
	$name = QOTDEV_MAM_OPTION;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'QOT Move Admin Menu', 'qot-move-admin-menu' ); ?></h1>
		<p><?php esc_html_e( 'Choose where the admin menu sits and how it looks when a page opens. The preview updates as you go; your admin changes after you save.', 'qot-move-admin-menu' ); ?></p>
		<div class="qmam-wrap">
			<form method="post" action="options.php" id="qmam-form">
				<?php settings_fields( 'qotdev_move_admin_menu' ); ?>

				<div class="qmam-card qmam-c1">
					<h2><?php esc_html_e( 'Menu position', 'qot-move-admin-menu' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Put the menu', 'qot-move-admin-menu' ); ?></th>
							<td>
								<div class="qmam-spots">
									<?php foreach ( qotdev_move_admin_menu_positions() as $key => $label ) : ?>
										<label>
											<span class="qmam-pic qmam-pic-<?php echo esc_attr( $key ); ?>" aria-hidden="true"></span>
											<span><?php echo esc_html( $label ); ?></span>
											<input type="radio" name="<?php echo esc_attr( $name ); ?>[position]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $set['position'], $key ); ?>>
										</label>
									<?php endforeach; ?>
								</div>
								<p class="description"><?php esc_html_e( 'Right suits people who keep the mouse on the right. Top gives the page the full width. Bottom is a bar along the bottom of the screen, like a dock. Phones always keep the normal WordPress menu.', 'qot-move-admin-menu' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<div class="qmam-card qmam-c2">
					<h2><?php esc_html_e( 'When a page opens', 'qot-move-admin-menu' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Show the menu', 'qot-move-admin-menu' ); ?></th>
							<td>
								<fieldset class="qmam-starts">
									<?php foreach ( qotdev_move_admin_menu_starts() as $key => $label ) : ?>
										<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[start]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $set['start'], $key ); ?>> <?php echo esc_html( $label ); ?></label><br>
									<?php endforeach; ?>
								</fieldset>
								<p class="description"><?php esc_html_e( 'Collapsed shows only the icons and gives the page more room; hover an icon to see its name and links. The Collapse Menu button still works on the page you are on.', 'qot-move-admin-menu' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<?php submit_button(); ?>
				<?php qotdev_move_admin_menu_help_box(); ?>
			</form>

			<div class="qmam-side qmam-card qmam-preview">
				<h2><?php esc_html_e( 'Preview', 'qot-move-admin-menu' ); ?> <span class="qmam-live"><?php esc_html_e( 'Live', 'qot-move-admin-menu' ); ?></span></h2>
				<div class="qmam-screen">
					<div class="qmam-mock" id="qmam-mock">
						<div class="qmam-bar"></div>
						<div class="qmam-body">
							<div class="qmam-menu" id="qmam-menu"></div>
							<div class="qmam-page"><h3><?php esc_html_e( 'Posts', 'qot-move-admin-menu' ); ?></h3><div class="qmam-line"></div><div class="qmam-line"></div><div class="qmam-line"></div><div class="qmam-line"></div><div class="qmam-line"></div><div class="qmam-line"></div><div class="qmam-line"></div></div>
						</div>
					</div>
				</div>
				<p class="description" id="qmam-preview-line"></p>
			</div>
		</div>
	</div>
	<?php
}


/**
 * The settings page's live preview script, added through WordPress's script loader.
 *
 * @return string
 */
function qotdev_move_admin_menu_page_js() {
	$data = array(
		'name'  => QOTDEV_MAM_OPTION,
		'items' => array(
			array( 'dashicons-dashboard', __( 'Dashboard', 'qot-move-admin-menu' ) ),
			array( 'dashicons-admin-post', __( 'Posts', 'qot-move-admin-menu' ) ),
			array( 'dashicons-admin-media', __( 'Media', 'qot-move-admin-menu' ) ),
			array( 'dashicons-admin-page', __( 'Pages', 'qot-move-admin-menu' ) ),
			array( 'dashicons-admin-comments', __( 'Comments', 'qot-move-admin-menu' ) ),
			array( 'dashicons-admin-appearance', __( 'Appearance', 'qot-move-admin-menu' ) ),
			array( 'dashicons-admin-plugins', __( 'Plugins', 'qot-move-admin-menu' ) ),
			array( 'dashicons-admin-users', __( 'Users', 'qot-move-admin-menu' ) ),
			array( 'dashicons-admin-tools', __( 'Tools', 'qot-move-admin-menu' ) ),
			array( 'dashicons-admin-settings', __( 'Settings', 'qot-move-admin-menu' ) ),
		),
		'txt'   => array(
			'left'      => __( 'The menu on the left, where WordPress puts it.', 'qot-move-admin-menu' ),
			'right'     => __( 'The menu on the right; pop-up links open to its left.', 'qot-move-admin-menu' ),
			'top'       => __( 'The menu as a bar across the top; links drop down when you hover an item.', 'qot-move-admin-menu' ),
			'bottom'    => __( 'The menu as a bar along the bottom that stays in place; links open upwards.', 'qot-move-admin-menu' ),
			'remember'  => __( 'Shown open here; each person still gets the look they last chose.', 'qot-move-admin-menu' ),
			'open'      => __( 'Every page opens with the names showing.', 'qot-move-admin-menu' ),
			'collapsed' => __( 'Every page opens with icons only.', 'qot-move-admin-menu' ),
		),
	);
	return 'var qotdevMamData = ' . wp_json_encode( $data ) . ';' . <<<'JS'
	( function () {
		var D = qotdevMamData;
		var form = document.getElementById( 'qmam-form' );
		var mock = document.getElementById( 'qmam-mock' );
		var menu = document.getElementById( 'qmam-menu' );
		var line = document.getElementById( 'qmam-preview-line' );

		function val( n ) {
			var c = form.querySelector( 'input[name="' + D.name + '[' + n + ']"]:checked' );
			return c ? c.value : '';
		}
		function esc( s ) {
			var d = document.createElement( 'div' );
			d.textContent = s;
			return d.innerHTML;
		}

		menu.innerHTML = D.items.map( function ( it, k ) {
			return '<span class="qmam-item' + ( 1 === k ? ' is-current' : '' ) + '"><span class="dashicons ' + it[ 0 ] + '"></span><span class="qmam-name">' + esc( it[ 1 ] ) + '</span></span>';
		} ).join( '' );

		function preview() {
			var pos = val( 'position' ) || 'left';
			var start = val( 'start' ) || 'remember';
			mock.className = 'qmam-mock qmam-pos-' + pos + ( 'collapsed' === start ? ' qmam-folded' : '' );
			line.textContent = D.txt[ pos ] + ' ' + D.txt[ start ];
		}

		form.addEventListener( 'change', preview );
		preview();
	}() );
JS;
}

/**
 * Remove the setting when the plugin is deleted. Each person's own
 * open or collapsed choice belongs to WordPress and stays as it is.
 */
register_uninstall_hook( __FILE__, 'qotdev_move_admin_menu_uninstall' );
function qotdev_move_admin_menu_uninstall() {
	delete_option( QOTDEV_MAM_OPTION );
}
