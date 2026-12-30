<?php
/**
 * Plugin Name:       QOT Column Colors
 * Plugin URI:        https://www.quickonlinetips.com/archives/qot-column-colors-wordpress-plugin/
 * Description:       Give each column of the Posts, Pages, Media, Categories, Tags, Users and Links admin lists its own soft background colour, with two alternating shades down the rows. Pick a ready-made colour template or choose every colour yourself.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Quick Online Tips
 * Author URI:        https://www.quickonlinetips.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       qot-column-colors
 *
 * @package qot-column-colors
 */

// Stop the file being opened directly in a browser.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'QOTDEV_CAC_VERSION', '1.0.0' );
define( 'QOTDEV_CAC_OPTION', 'qotdev_cac' );
define( 'QOTDEV_CAC_SEEN', 'qotdev_cac_seen_columns' );

require_once __DIR__ . '/includes/admin-common.php';

/* ------------------------------------------------------------------ *
 * Templates, columns and settings
 * ------------------------------------------------------------------ */

/**
 * The ready-made colour templates. Each one is a list of colours given to
 * the columns in order (Title first, then Author, Categories ...). An empty
 * colour leaves that column plain.
 *
 * @return array<string, array{name:string, colors:string[]}>
 */
function qotdev_cac_templates() {
	return array(
		'pastel'    => array(
			'name'   => __( 'Soft pastels', 'qot-column-colors' ),
			'colors' => array( '#e8f1fb', '#eaf7ec', '#fdf6e0', '#fbeaec', '#f1ebfb', '#e4f5f3', '#fff0e3', '#eef0f2' ),
		),
		'blues'     => array(
			'name'   => __( 'Cool blues', 'qot-column-colors' ),
			'colors' => array( '#e3eefa', '#edf4fb', '#e6f2f8', '#eef3fb', '#e2f0f5', '#ecf1f9', '#e5eef8', '#f0f5fb' ),
		),
		'warm'      => array(
			'name'   => __( 'Warm sunset', 'qot-column-colors' ),
			'colors' => array( '#fdf1e2', '#fdecea', '#fff6d9', '#fbe8ef', '#fdf0e6', '#fcebe3', '#fff4e0', '#f9ece9' ),
		),
		'mint'      => array(
			'name'   => __( 'Mint and sage', 'qot-column-colors' ),
			'colors' => array( '#e6f5ec', '#eef7e6', '#e3f2ef', '#edf6ec', '#e7f3e9', '#f0f7ea', '#e3f1ec', '#eef5ee' ),
		),
		'greys'     => array(
			'name'   => __( 'Quiet greys', 'qot-column-colors' ),
			'colors' => array( '#eef0f2', '#f6f7f7', '#eef0f2', '#f6f7f7', '#eef0f2', '#f6f7f7', '#eef0f2', '#f6f7f7' ),
		),
		'spotlight' => array(
			'name'   => __( 'Title spotlight', 'qot-column-colors' ),
			'colors' => array( '#fff6d1', '', '', '', '', '', '', '' ),
		),
	);
}

/**
 * WordPress's own list columns, in the order they appear.
 *
 * @return array<string, string> Column key => label.
 */
function qotdev_cac_core_columns() {
	$cols = array(
		'title'      => __( 'Title', 'qot-column-colors' ),
		'author'     => __( 'Author', 'qot-column-colors' ),
		'categories' => __( 'Categories', 'qot-column-colors' ),
		'tags'       => __( 'Tags', 'qot-column-colors' ),
		'comments'   => __( 'Comments', 'qot-column-colors' ),
		'date'       => __( 'Date', 'qot-column-colors' ),
	);
	// Columns only the other lists have. The order matters: templates hand out
	// their colours in this order, and it keeps columns that sit side by side
	// on each list in different colours.
	$cols['parent'] = __( 'Uploaded to (Media)', 'qot-column-colors' );
	$links          = qotdev_cac_links_enabled();
	if ( $links ) {
		$cols['url']     = __( 'Web Address (Links)', 'qot-column-colors' );
		$cols['name']    = __( 'Name (Links, Users, Categories, Tags)', 'qot-column-colors' );
		$cols['rel']     = __( 'Relationship (Links)', 'qot-column-colors' );
		$cols['visible'] = __( 'Visible (Links)', 'qot-column-colors' );
		$cols['rating']  = __( 'Rating (Links)', 'qot-column-colors' );
	}
	$cols['description'] = __( 'Description (Categories, Tags)', 'qot-column-colors' );
	$cols['slug']        = __( 'Slug (Categories, Tags)', 'qot-column-colors' );
	$cols['username']    = __( 'Username (Users)', 'qot-column-colors' );
	if ( ! $links ) {
		$cols['name'] = __( 'Name (Users, Categories, Tags)', 'qot-column-colors' );
	}
	$cols['email'] = __( 'Email (Users)', 'qot-column-colors' );
	$cols['role']  = __( 'Role (Users)', 'qot-column-colors' );
	$cols['posts'] = __( 'Posts / Count (Users, Categories, Tags)', 'qot-column-colors' );
	return $cols;
}

/**
 * Is the old Links manager switched on (Links in the admin menu)?
 *
 * @return bool
 */
function qotdev_cac_links_enabled() {
	return (bool) get_option( 'link_manager_enabled' );
}

/**
 * Every column the plugin knows about: WordPress's own, then the ones other
 * plugins added (noted the last time a list was opened).
 *
 * @return array<string, string> Column key => label.
 */
function qotdev_cac_columns() {
	$cols = qotdev_cac_core_columns();
	$seen = get_option( QOTDEV_CAC_SEEN, array() );
	if ( is_array( $seen ) ) {
		foreach ( $seen as $key => $label ) {
			if ( ! isset( $cols[ $key ] ) ) {
				$cols[ $key ] = $label;
			}
		}
	}
	return $cols;
}

/**
 * Colours a template gives to each known column.
 *
 * @param string $template Template key.
 * @return array<string, string> Column key => colour ('' = plain).
 */
function qotdev_cac_template_colors( $template ) {
	$templates = qotdev_cac_templates();
	$list      = isset( $templates[ $template ] ) ? $templates[ $template ]['colors'] : $templates['pastel']['colors'];
	$out       = array();
	$i         = 0;
	foreach ( array_keys( qotdev_cac_columns() ) as $key ) {
		$out[ $key ] = $list[ $i % count( $list ) ];
		++$i;
	}
	return $out;
}

/**
 * The ways the header bar can look.
 *
 * @return array<string, string> Key => label.
 */
function qotdev_cac_header_styles() {
	return array(
		'plain'  => __( 'Plain: white bar, the cleanest', 'qot-column-colors' ),
		'column' => __( 'Column colours: each heading in its column\'s colour', 'qot-column-colors' ),
		'band'   => __( 'One bar colour: the whole bar in one soft colour', 'qot-column-colors' ),
		'strip'  => __( 'Colour strip: a thin line in each column\'s colour under its name', 'qot-column-colors' ),
	);
}

/**
 * Settings used until the owner saves.
 *
 * @return array
 */
function qotdev_cac_defaults() {
	return array(
		'template'   => 'pastel',
		'colors'     => qotdev_cac_template_colors( 'pastel' ),
		'alternate'  => true,
		'shade'      => 5,
		'header'     => 'plain',
		'band'       => '#eef0f2',
		'bold'       => true,
		'screens'    => array_keys( qotdev_cac_screens() ),
	);
}

/**
 * Saved settings merged over the defaults.
 *
 * @return array
 */
function qotdev_cac_settings() {
	$saved = get_option( QOTDEV_CAC_OPTION, array() );
	$s     = wp_parse_args( is_array( $saved ) ? $saved : array(), qotdev_cac_defaults() );
	if ( ! isset( qotdev_cac_header_styles()[ $s['header'] ] ) ) {
		$s['header'] = 'plain';
	}
	// Columns seen after the last save get their template colour.
	if ( 'custom' !== $s['template'] ) {
		$s['colors'] = wp_parse_args( (array) $s['colors'], qotdev_cac_template_colors( $s['template'] ) );
	}
	return $s;
}

/**
 * Check every field before it is saved.
 *
 * @param mixed $in Posted values.
 * @return array
 */
function qotdev_cac_sanitize( $in ) {
	$in  = is_array( $in ) ? $in : array();
	$out = qotdev_cac_defaults();

	$template        = isset( $in['template'] ) ? sanitize_key( $in['template'] ) : 'pastel';
	$out['template'] = ( 'custom' === $template || isset( qotdev_cac_templates()[ $template ] ) ) ? $template : 'pastel';

	$out['colors'] = array();
	$colors        = isset( $in['colors'] ) && is_array( $in['colors'] ) ? $in['colors'] : array();
	// The form marks itself with a hidden "form" field and sends a "use" tick
	// for each coloured column. The first time the setting is saved, WordPress
	// runs this check again on the already-checked value, which has neither:
	// there, a colour that is still set means the column stays coloured.
	$from_form = ! empty( $in['form'] );
	$use       = isset( $in['use'] ) && is_array( $in['use'] ) ? $in['use'] : array();
	foreach ( array_keys( qotdev_cac_columns() ) as $key ) {
		$color                 = isset( $colors[ $key ] ) ? sanitize_hex_color( $colors[ $key ] ) : '';
		$wanted                = $from_form ? ! empty( $use[ $key ] ) : true;
		$out['colors'][ $key ] = ( $wanted && $color ) ? $color : '';
	}

	$out['alternate'] = ! empty( $in['alternate'] );
	$header           = isset( $in['header'] ) ? sanitize_key( $in['header'] ) : 'plain';
	$out['header']    = isset( qotdev_cac_header_styles()[ $header ] ) ? $header : 'plain';
	$band             = isset( $in['band'] ) ? sanitize_hex_color( $in['band'] ) : '';
	$out['band']      = $band ? $band : '#eef0f2';
	$out['bold']      = ! empty( $in['bold'] );
	$out['shade']     = isset( $in['shade'] ) ? min( 20, max( 2, absint( $in['shade'] ) ) ) : 5;

	$picked         = isset( $in['screens'] ) && is_array( $in['screens'] ) ? array_map( 'sanitize_key', $in['screens'] ) : array();
	$out['screens'] = array_values( array_intersect( array_keys( qotdev_cac_screens() ), $picked ) );

	return $out;
}

/**
 * The admin lists the colours can appear on.
 *
 * @return array<string, string> Key => label.
 */
function qotdev_cac_screens() {
	$out = array(
		'post'     => __( 'Posts', 'qot-column-colors' ),
		'page'     => __( 'Pages', 'qot-column-colors' ),
		'media'    => __( 'Media Library (list view)', 'qot-column-colors' ),
		'category' => __( 'Categories', 'qot-column-colors' ),
		'post_tag' => __( 'Tags', 'qot-column-colors' ),
		'users'    => __( 'Users', 'qot-column-colors' ),
	);
	if ( qotdev_cac_links_enabled() ) {
		$out['links'] = __( 'Links', 'qot-column-colors' );
	}
	return $out;
}

/**
 * Which of those lists an admin screen is, if any.
 *
 * @param WP_Screen|null $screen Current screen.
 * @return string Key from qotdev_cac_screens(), or ''.
 */
function qotdev_cac_screen_key( $screen ) {
	if ( ! $screen ) {
		return '';
	}
	if ( 'edit' === $screen->base && in_array( $screen->post_type, array( 'post', 'page' ), true ) ) {
		return $screen->post_type;
	}
	if ( 'edit-tags' === $screen->base && in_array( $screen->taxonomy, array( 'category', 'post_tag' ), true ) ) {
		return $screen->taxonomy;
	}
	$map = array(
		'upload'       => 'media',
		'users'        => 'users',
		'link-manager' => 'links',
	);
	return isset( $map[ $screen->base ] ) ? $map[ $screen->base ] : '';
}

/* ------------------------------------------------------------------ *
 * Colour maths (the preview script does exactly the same)
 * ------------------------------------------------------------------ */

/**
 * Make a colour a little darker, for the second shade. The preview script
 * does exactly the same.
 *
 * @param string $hex     Colour like #aabbcc.
 * @param int    $percent 0 to 100.
 * @return string
 */
function qotdev_cac_darken( $hex, $percent ) {
	$hex = ltrim( $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	$out = '#';
	for ( $i = 0; $i < 3; $i++ ) {
		$c    = hexdec( substr( $hex, $i * 2, 2 ) );
		$c    = (int) round( $c * ( 100 - $percent ) / 100 );
		$out .= str_pad( dechex( $c ), 2, '0', STR_PAD_LEFT );
	}
	return $out;
}

/**
 * A clearer version of a pastel for the thin strip under a heading: same hue,
 * more colour, medium-light. Greys stay grey. The preview does the same.
 *
 * @param string $hex Colour like #aabbcc.
 * @return string
 */
function qotdev_cac_vivid( $hex ) {
	$hex = ltrim( $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	$r   = hexdec( substr( $hex, 0, 2 ) ) / 255;
	$g   = hexdec( substr( $hex, 2, 2 ) ) / 255;
	$b   = hexdec( substr( $hex, 4, 2 ) ) / 255;
	$max = max( $r, $g, $b );
	$min = min( $r, $g, $b );
	$l   = ( $max + $min ) / 2;
	$d   = $max - $min;
	$h   = 0;
	$sat = 0;
	if ( $d > 0 ) {
		$sat = $l > 0.5 ? $d / ( 2 - $max - $min ) : $d / ( $max + $min );
		if ( $max === $r ) {
			$h = ( $g - $b ) / $d + ( $g < $b ? 6 : 0 );
		} elseif ( $max === $g ) {
			$h = ( $b - $r ) / $d + 2;
		} else {
			$h = ( $r - $g ) / $d + 4;
		}
		$h /= 6;
	}
	$sat = $sat > 0.2 ? max( $sat, 0.55 ) : $sat;
	$l   = min( $l, 0.72 );
	$q   = $l < 0.5 ? $l * ( 1 + $sat ) : $l + $sat - $l * $sat;
	$p   = 2 * $l - $q;
	$out = '#';
	foreach ( array( $h + 1 / 3, $h, $h - 1 / 3 ) as $t ) {
		if ( $t < 0 ) {
			$t += 1;
		}
		if ( $t > 1 ) {
			$t -= 1;
		}
		if ( $t < 1 / 6 ) {
			$c = $p + ( $q - $p ) * 6 * $t;
		} elseif ( $t < 1 / 2 ) {
			$c = $q;
		} elseif ( $t < 2 / 3 ) {
			$c = $p + ( $q - $p ) * ( 2 / 3 - $t ) * 6;
		} else {
			$c = $p;
		}
		$out .= str_pad( dechex( (int) round( $c * 255 ) ), 2, '0', STR_PAD_LEFT );
	}
	return $out;
}

/**
 * Is a colour dark enough to need white text?
 *
 * @param string $hex Colour like #aabbcc.
 * @return bool
 */
function qotdev_cac_is_dark( $hex ) {
	$hex = ltrim( $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	$r = hexdec( substr( $hex, 0, 2 ) );
	$g = hexdec( substr( $hex, 2, 2 ) );
	$b = hexdec( substr( $hex, 4, 2 ) );
	return ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) < 140;
}

/**
 * The CSS that colours the columns.
 *
 * @param array $s Settings.
 * @return string
 */
function qotdev_cac_css( $s ) {
	$css = '';
	if ( ! empty( $s['bold'] ) ) {
		$css .= '.wp-list-table>thead>tr>th,.wp-list-table>thead>tr>th a,.wp-list-table>tfoot>tr>th,.wp-list-table>tfoot>tr>th a{font-weight:600}';
	}
	foreach ( (array) $s['colors'] as $key => $color ) {
		if ( ! $color ) {
			continue;
		}
		$key  = sanitize_html_class( $key );
		$cell = '.wp-list-table>tbody>tr>.column-' . $key;
		$odd  = $color;
		$even = $s['alternate'] ? qotdev_cac_darken( $color, (int) $s['shade'] ) : $color;
		$css .= '.wp-list-table>tbody>tr:nth-child(odd)>.column-' . $key . '{background-color:' . $odd . '}';
		$css .= '.wp-list-table>tbody>tr:nth-child(even)>.column-' . $key . '{background-color:' . $even . '}';
		if ( qotdev_cac_is_dark( $color ) ) {
			$css .= $cell . ',' . $cell . ' a,' . $cell . ' .post-state{color:#fff}';
		}
		$sel = '.wp-list-table>thead>tr>.column-' . $key . ',.wp-list-table>tfoot>tr>.column-' . $key;
		if ( 'column' === $s['header'] ) {
			// The heading takes the column's own light colour; dark text reads better than link blue.
			$text = qotdev_cac_is_dark( $color ) ? '#fff' : '#1d2327';
			$css .= $sel . '{background-color:' . $color . '}';
			$css .= $sel . ',.wp-list-table>thead>tr>.column-' . $key . ' a,.wp-list-table>tfoot>tr>.column-' . $key . ' a{color:' . $text . '}';
		} elseif ( 'strip' === $s['header'] ) {
			$css .= $sel . '{box-shadow:inset 0 -4px 0 ' . qotdev_cac_vivid( $color ) . '}';
		}
	}
	if ( 'band' === $s['header'] ) {
		$band = $s['band'] ? $s['band'] : '#eef0f2';
		$text = qotdev_cac_is_dark( $band ) ? '#fff' : '#1d2327';
		$sel  = '.wp-list-table>thead>tr>*,.wp-list-table>tfoot>tr>*';
		$css .= $sel . '{background-color:' . $band . '}';
		$css .= '.wp-list-table>thead>tr>th,.wp-list-table>thead>tr>th a,.wp-list-table>tfoot>tr>th,.wp-list-table>tfoot>tr>th a{color:' . $text . '}';
	}
	return $css;
}

/* ------------------------------------------------------------------ *
 * The admin lists
 * ------------------------------------------------------------------ */

/**
 * With a template, colour this list's own columns in the order they appear,
 * so columns side by side always get different colours, whatever columns
 * other plugins add. "My own colours", and templates that leave columns
 * plain (Title spotlight), keep the colour chosen for each column.
 *
 * @param array     $s      Settings.
 * @param WP_Screen $screen Current screen.
 * @return array<string, string> Column key => colour.
 */
function qotdev_cac_screen_colors( $s, $screen ) {
	$templates = qotdev_cac_templates();
	if ( 'custom' === $s['template'] || ! isset( $templates[ $s['template'] ] ) ) {
		return $s['colors'];
	}
	$list = $templates[ $s['template'] ]['colors'];
	if ( in_array( '', $list, true ) ) {
		return $s['colors'];
	}
	$hidden  = (array) get_hidden_columns( $screen );
	$visible = array();
	$later   = array();
	foreach ( array_keys( (array) get_column_headers( $screen ) ) as $key ) {
		if ( 'cb' === $key ) {
			continue;
		}
		if ( in_array( $key, $hidden, true ) ) {
			$later[] = $key;
		} else {
			$visible[] = $key;
		}
	}
	if ( ! $visible ) {
		return $s['colors'];
	}
	$out = array();
	// Hidden columns come last, so they still have a colour if shown from Screen Options.
	foreach ( array_merge( $visible, $later ) as $i => $key ) {
		$out[ $key ] = $list[ $i % count( $list ) ];
	}
	return $out;
}

/**
 * Colour the lists the owner picked.
 */
function qotdev_cac_list_styles() {
	$key = qotdev_cac_screen_key( get_current_screen() );
	if ( '' === $key ) {
		return;
	}
	$s = qotdev_cac_settings();
	if ( ! in_array( $key, (array) $s['screens'], true ) ) {
		return;
	}
	$s['colors'] = qotdev_cac_screen_colors( $s, get_current_screen() );
	$css         = qotdev_cac_css( $s );
	if ( '' === $css ) {
		return;
	}
	wp_register_style( 'qot-column-colors', false, array(), QOTDEV_CAC_VERSION );
	wp_enqueue_style( 'qot-column-colors' );
	wp_add_inline_style( 'qot-column-colors', $css );
}
add_action( 'admin_enqueue_scripts', 'qotdev_cac_list_styles' );

/**
 * A "Column colours" box in Screen Options on every list the plugin can colour,
 * so the colours can be switched on or off for that list, or a template picked,
 * without leaving the list. Settings are for the whole site, so admins only.
 *
 * @param string    $settings Screen Options added so far.
 * @param WP_Screen $screen   Current screen.
 * @return string
 */
function qotdev_cac_screen_settings( $settings, $screen ) {
	$key = qotdev_cac_screen_key( $screen );
	if ( '' === $key || ! current_user_can( 'manage_options' ) ) {
		return $settings;
	}
	$s       = qotdev_cac_settings();
	$on      = in_array( $key, (array) $s['screens'], true );
	$screens = qotdev_cac_screens();
	$out     = '<fieldset class="qcc-screen-options"><legend>' . esc_html__( 'Column colours', 'qot-column-colors' ) . '</legend>';
	$out    .= '<label><input type="checkbox" id="qcc-so-on" data-screen="' . esc_attr( $key ) . '"' . checked( $on, true, false ) . '> ';
	/* translators: %s: name of the list, such as Posts */
	$out .= esc_html( sprintf( __( 'Colour the columns of %s', 'qot-column-colors' ), $screens[ $key ] ) ) . '</label> ';
	$out .= '<label style="margin-left:12px">' . esc_html__( 'Template', 'qot-column-colors' ) . ' <select id="qcc-so-tpl">';
	foreach ( qotdev_cac_templates() as $tkey => $tpl ) {
		$out .= '<option value="' . esc_attr( $tkey ) . '"' . selected( $s['template'], $tkey, false ) . '>' . esc_html( $tpl['name'] ) . '</option>';
	}
	if ( 'custom' === $s['template'] ) {
		$out .= '<option value="custom" selected>' . esc_html__( 'My own colours', 'qot-column-colors' ) . '</option>';
	}
	$out .= '</select></label> <a href="' . esc_url( admin_url( 'options-general.php?page=qot-column-colors' ) ) . '" style="margin-left:12px">' . esc_html__( 'Settings', 'qot-column-colors' ) . '</a>';
	$out .= '<p class="description" style="margin:6px 0 0">' . esc_html__( 'Changes apply straight away for everyone, and the page reloads to show them.', 'qot-column-colors' ) . '</p></fieldset>';
	return $settings . $out;
}
add_filter( 'screen_settings', 'qotdev_cac_screen_settings', 10, 2 );

/**
 * The small script behind the Screen Options box.
 */
function qotdev_cac_screen_options_script() {
	if ( '' === qotdev_cac_screen_key( get_current_screen() ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_register_script( 'qot-cac-screen-options', false, array(), QOTDEV_CAC_VERSION, true );
	wp_enqueue_script( 'qot-cac-screen-options' );
	wp_add_inline_script(
		'qot-cac-screen-options',
		'window.qotdevCacSo=' . wp_json_encode(
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'qotdev_cac_so' ),
			)
		) . ';' . <<<'JS'
( function () {
	// QOT boxes save by themselves, so they sit below Screen Options' Apply button,
	// which only saves WordPress's own settings. Lists without Apply keep them in place.
	function qotBelowApply( box, first ) {
		var apply = document.getElementById( 'screen-options-apply' );
		if ( ! box || ! apply ) {
			return;
		}
		var after = apply.closest( 'p' ) || apply;
		var wrap = document.getElementById( 'qot-screen-extras' );
		if ( ! wrap ) {
			wrap = document.createElement( 'div' );
			wrap.id = 'qot-screen-extras';
			wrap.style.cssText = 'margin-top:12px;padding-top:4px;border-top:1px solid #dcdcde';
			after.parentNode.insertBefore( wrap, after.nextSibling );
		}
		if ( first ) {
			wrap.insertBefore( box, wrap.firstChild );
		} else {
			wrap.appendChild( box );
		}
	}
	qotBelowApply( document.querySelector( '.qcc-screen-options' ), true );
	var on = document.getElementById( 'qcc-so-on' ), tpl = document.getElementById( 'qcc-so-tpl' );
	if ( ! on || ! tpl ) {
		return;
	}
	function save() {
		on.disabled = tpl.disabled = true;
		var body = new FormData();
		body.append( 'action', 'qotdev_cac_screen_option' );
		body.append( 'nonce', window.qotdevCacSo.nonce );
		body.append( 'screen', on.dataset.screen );
		body.append( 'on', on.checked ? '1' : '0' );
		body.append( 'template', tpl.value );
		fetch( window.qotdevCacSo.ajax, { method: 'POST', body: body, credentials: 'same-origin' } ).then( function () {
			window.location.reload();
		} );
	}
	on.addEventListener( 'change', save );
	tpl.addEventListener( 'change', save );
}() );
JS
	);
}
add_action( 'admin_enqueue_scripts', 'qotdev_cac_screen_options_script' );

/**
 * Save a change made in the Screen Options box.
 */
function qotdev_cac_save_screen_option() {
	check_ajax_referer( 'qotdev_cac_so', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( null, 403 );
	}
	$screen = isset( $_POST['screen'] ) ? sanitize_key( wp_unslash( $_POST['screen'] ) ) : '';
	if ( ! isset( qotdev_cac_screens()[ $screen ] ) ) {
		wp_send_json_error( null, 400 );
	}
	$s       = qotdev_cac_settings();
	$screens = array_diff( (array) $s['screens'], array( $screen ) );
	if ( ! empty( $_POST['on'] ) ) {
		$screens[] = $screen;
	}
	$s['screens'] = array_values( $screens );
	$template     = isset( $_POST['template'] ) ? sanitize_key( wp_unslash( $_POST['template'] ) ) : '';
	if ( $template !== $s['template'] && isset( qotdev_cac_templates()[ $template ] ) ) {
		$s['template'] = $template;
		$s['colors']   = qotdev_cac_template_colors( $template );
	}
	update_option( QOTDEV_CAC_OPTION, $s );
	wp_send_json_success();
}
add_action( 'wp_ajax_qotdev_cac_screen_option', 'qotdev_cac_save_screen_option' );

/**
 * Note the columns other plugins add (SEO scores, featured images ...),
 * so they show up on the settings page too.
 */
function qotdev_cac_remember_columns() {
	$screen = get_current_screen();
	if ( '' === qotdev_cac_screen_key( $screen ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$seen = get_option( QOTDEV_CAC_SEEN, array() );
	$seen = is_array( $seen ) ? $seen : array();
	$new  = $seen;
	$core = qotdev_cac_core_columns();
	foreach ( (array) get_column_headers( $screen ) as $key => $label ) {
		$key = sanitize_key( $key );
		if ( 'cb' === $key || '' === $key || isset( $core[ $key ] ) ) {
			continue;
		}
		$label = trim( wp_strip_all_tags( (string) $label ) );
		if ( '' === $label ) {
			$label = ucwords( str_replace( array( '-', '_' ), ' ', $key ) );
		}
		$new[ $key ] = $label;
	}
	if ( $new !== $seen ) {
		update_option( QOTDEV_CAC_SEEN, $new, false );
	}
}
add_action( 'admin_footer', 'qotdev_cac_remember_columns' );

/* ------------------------------------------------------------------ *
 * Settings page
 * ------------------------------------------------------------------ */

/**
 * Register the one option that holds every setting.
 */
function qotdev_cac_register_setting() {
	register_setting(
		'qotdev_cac',
		QOTDEV_CAC_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'qotdev_cac_sanitize',
			'default'           => qotdev_cac_defaults(),
		)
	);
}
add_action( 'admin_init', 'qotdev_cac_register_setting' );

/**
 * Add the page under Settings, with its style and script on that page only.
 */
function qotdev_cac_add_page() {
	$hook = add_options_page( __( 'QOT Column Colors', 'qot-column-colors' ), __( 'QOT Column Colors', 'qot-column-colors' ), 'manage_options', 'qot-column-colors', 'qotdev_cac_render_page' );
	add_action(
		'admin_enqueue_scripts',
		function ( $current ) use ( $hook ) {
			if ( $current === $hook ) {
				qotdev_cac_admin_assets();
			}
		}
	);
}
add_action( 'admin_menu', 'qotdev_cac_add_page' );

/**
 * A few real posts for the preview, so it looks like the owner's own list.
 *
 * @return array
 */
function qotdev_cac_sample_rows() {
	$rows  = array();
	$posts = get_posts(
		array(
			'numberposts' => 6,
			'post_status' => array( 'publish', 'draft', 'future' ),
		)
	);
	foreach ( $posts as $p ) {
		$cats   = wp_get_post_terms( $p->ID, 'category', array( 'fields' => 'names' ) );
		$tags   = wp_get_post_terms( $p->ID, 'post_tag', array( 'fields' => 'names' ) );
		$author = get_the_author_meta( 'display_name', $p->post_author );
		// The script escapes these again, so turn &#8217; and &amp; back into plain characters first.
		$title = html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' );
		$rows[] = array(
			'title'      => '' !== $title ? $title : __( '(no title)', 'qot-column-colors' ),
			'author'     => $author,
			'categories' => is_array( $cats ) ? html_entity_decode( implode( ', ', array_slice( $cats, 0, 2 ) ), ENT_QUOTES, 'UTF-8' ) : '',
			'tags'       => is_array( $tags ) && $tags ? html_entity_decode( implode( ', ', array_slice( $tags, 0, 3 ) ), ENT_QUOTES, 'UTF-8' ) : '—',
			'comments'   => (string) get_comments_number( $p ),
			'date'       => esc_html( 'publish' === $p->post_status ? __( 'Published', 'qot-column-colors' ) : ( 'future' === $p->post_status ? __( 'Scheduled', 'qot-column-colors' ) : __( 'Last Modified', 'qot-column-colors' ) ) ) . '<br>' . esc_html( get_the_date( '', $p ) ),
		);
	}
	if ( ! $rows ) {
		$titles = array( __( 'How to brew a perfect cup of tea', 'qot-column-colors' ), __( '10 quick keyboard shortcuts', 'qot-column-colors' ), __( 'A weekend in the hills', 'qot-column-colors' ), __( 'Fixing a slow laptop', 'qot-column-colors' ), __( 'Best free photo editors', 'qot-column-colors' ) );
		foreach ( $titles as $i => $t ) {
			$rows[] = array(
				'title'      => $t,
				'author'     => 'admin',
				'categories' => __( 'Tips', 'qot-column-colors' ),
				'tags'       => '—',
				'comments'   => (string) ( 3 * $i ),
				'date'       => esc_html__( 'Published', 'qot-column-colors' ) . '<br>' . esc_html( wp_date( get_option( 'date_format' ) ) ),
			);
		}
	}
	return $rows;
}

/**
 * Style and live preview script for the settings page.
 */
function qotdev_cac_admin_assets() {
	wp_register_style( 'qot-cac-admin', false, array(), QOTDEV_CAC_VERSION );
	wp_enqueue_style( 'qot-cac-admin' );
	wp_add_inline_style(
		'qot-cac-admin',
		qotdev_cac_admin_base_css() .
		// Template choices: a strip of colour swatches with the name under it.
		'.qcc-tpls{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px;margin:14px 0 12px}' .
		'.qcc-tpl{position:relative;display:block;border:1px solid #dcdcde;border-radius:6px;padding:8px;cursor:pointer;background:#fff}' .
		'.qcc-tpl:hover{border-color:#2271b1}.qcc-tpl input{position:absolute;opacity:0}' .
		'.qcc-tpl:focus-within{outline:2px solid #2271b1;outline-offset:1px}.qcc-tpl.is-on{border-color:#2271b1;box-shadow:0 0 0 1px #2271b1}' .
		'.qcc-sw{display:flex;height:26px;border-radius:4px;overflow:hidden;border:1px solid #dcdcde}.qcc-sw i{flex:1}' .
		'.qcc-tpl b{display:block;margin-top:6px;font-weight:600}' .
		// Column rows.
		'.qcc-cols td{vertical-align:middle}.qcc-cols input[type=color]{width:44px;height:28px;padding:0 2px;vertical-align:middle;cursor:pointer}' .
		'.qcc-cols .qcc-reset{margin-left:8px}.qcc-cols .qcc-reset:disabled{color:#a7aaad;cursor:default;text-decoration:none}' .
		'.qcc-card>.description:last-child{margin-bottom:14px}.qcc-cols label.qcc-use{margin-right:10px}.qcc-key{color:#646970;font-size:12px}' .
		// The preview: a mock Posts list.
		'#qcc-demo{zoom:1}#qcc-demo table{width:800px;border-collapse:collapse;font:13px/1.4 -apple-system,"Segoe UI",Roboto,sans-serif;border:1px solid #c3c4c7}' .
		'#qcc-demo th,#qcc-demo td{text-align:left;padding:8px 10px;border-bottom:1px solid #f0f0f1;vertical-align:top}' .
		'#qcc-demo thead th{font-weight:400;border-bottom:1px solid #c3c4c7}#qcc-demo tbody tr:nth-child(odd){background:#f6f7f7}' .
		'#qcc-demo .t{color:#2271b1;font-weight:600}#qcc-demo .l{color:#2271b1}#qcc-demo .cb{width:18px}#qcc-demo .cb i{display:block;width:14px;height:14px;border:1px solid #8c8f94;border-radius:3px;background:#fff}' .
		'#qcc-demo th.ink .l{color:#1d2327}#qcc-demo td.dark,#qcc-demo td.dark .t,#qcc-demo td.dark .l,#qcc-demo th.dark{color:#fff}' .
		'#qcc-off{display:none;margin:20px 0 0;color:#e6f7f5}'
	);
	$s = qotdev_cac_settings();
	wp_register_script( 'qot-cac-admin', false, array(), QOTDEV_CAC_VERSION, true );
	wp_enqueue_script( 'qot-cac-admin' );
	wp_add_inline_script(
		'qot-cac-admin',
		'window.qotdevCacData=' . wp_json_encode(
			array(
				'templates' => qotdev_cac_templates(),
				'columns'   => qotdev_cac_columns(),
				'defaults'  => qotdev_cac_defaults()['colors'],
				'rows'      => qotdev_cac_sample_rows(),
			)
		) . ';' . qotdev_cac_admin_script()
	);
}

/**
 * Builds the preview from the form, with the same colour maths as the PHP.
 *
 * @return string
 */
function qotdev_cac_admin_script() {
	return <<<'JS'
( function () {
	var form = document.getElementById( 'qcc-form' );
	var demo = document.getElementById( 'qcc-demo' );
	var screen = document.getElementById( 'qcc-screen' );
	var data = window.qotdevCacData;
	if ( ! form || ! demo ) {
		return;
	}
	var keys = Object.keys( data.columns );
	function el( sel ) {
		return form.querySelector( sel );
	}
	function esc( t ) {
		return String( t ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[ c ];
		} );
	}
	function darken( hex, p ) {
		hex = hex.replace( '#', '' );
		if ( 3 === hex.length ) {
			hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
		}
		var out = '#';
		for ( var i = 0; i < 3; i++ ) {
			var c = Math.round( parseInt( hex.substr( i * 2, 2 ), 16 ) * ( 100 - p ) / 100 );
			out += ( c < 16 ? '0' : '' ) + c.toString( 16 );
		}
		return out;
	}
	function vivid( hex ) {
		hex = hex.replace( '#', '' );
		if ( 3 === hex.length ) {
			hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
		}
		var r = parseInt( hex.substr( 0, 2 ), 16 ) / 255, g = parseInt( hex.substr( 2, 2 ), 16 ) / 255, b = parseInt( hex.substr( 4, 2 ), 16 ) / 255;
		var max = Math.max( r, g, b ), min = Math.min( r, g, b ), l = ( max + min ) / 2, d = max - min, h = 0, sat = 0;
		if ( d > 0 ) {
			sat = l > 0.5 ? d / ( 2 - max - min ) : d / ( max + min );
			if ( max === r ) {
				h = ( g - b ) / d + ( g < b ? 6 : 0 );
			} else if ( max === g ) {
				h = ( b - r ) / d + 2;
			} else {
				h = ( r - g ) / d + 4;
			}
			h /= 6;
		}
		sat = sat > 0.2 ? Math.max( sat, 0.55 ) : sat;
		l = Math.min( l, 0.72 );
		var q = l < 0.5 ? l * ( 1 + sat ) : l + sat - l * sat, p = 2 * l - q, out = '#';
		[ h + 1 / 3, h, h - 1 / 3 ].forEach( function ( t ) {
			if ( t < 0 ) {
				t += 1;
			}
			if ( t > 1 ) {
				t -= 1;
			}
			var c = t < 1 / 6 ? p + ( q - p ) * 6 * t : ( t < 1 / 2 ? q : ( t < 2 / 3 ? p + ( q - p ) * ( 2 / 3 - t ) * 6 : p ) );
			var n = Math.round( c * 255 );
			out += ( n < 16 ? '0' : '' ) + n.toString( 16 );
		} );
		return out;
	}
	function isDark( hex ) {
		hex = hex.replace( '#', '' );
		var r = parseInt( hex.substr( 0, 2 ), 16 ), g = parseInt( hex.substr( 2, 2 ), 16 ), b = parseInt( hex.substr( 4, 2 ), 16 );
		return ( 0.299 * r + 0.587 * g + 0.114 * b ) < 140;
	}
	function colorOf( key ) {
		var use = el( '[name="qotdev_cac[use][' + key + ']"]' );
		var pick = el( '[name="qotdev_cac[colors][' + key + ']"]' );
		return use && use.checked && pick ? pick.value : '';
	}
	// Reset links: greyed out while the colour already is the default.
	function syncResets() {
		keys.forEach( function ( key ) {
			var btn = form.querySelector( '.qcc-reset[data-key="' + key + '"]' );
			if ( ! btn ) {
				return;
			}
			var def = data.defaults[ key ] || '';
			btn.disabled = colorOf( key ).toLowerCase() === def.toLowerCase();
		} );
		el( '#qcc-band-reset' ).disabled = '#eef0f2' === el( '[name="qotdev_cac[band]"]' ).value.toLowerCase();
		form.querySelectorAll( '.qcc-tpl' ).forEach( function ( l ) {
			l.classList.toggle( 'is-on', l.querySelector( 'input' ).checked );
		} );
	}
	function setColor( key, color ) {
		var use = el( '[name="qotdev_cac[use][' + key + ']"]' );
		var pick = el( '[name="qotdev_cac[colors][' + key + ']"]' );
		if ( color ) {
			pick.value = color;
		}
		use.checked = !! color;
	}
	function draw() {
		var alt = el( '[name="qotdev_cac[alternate]"]' ).checked;
		var shade = parseInt( el( '[name="qotdev_cac[shade]"]' ).value, 10 ) || 5;
		var head = ( form.querySelector( '[name="qotdev_cac[header]"]:checked' ) || {} ).value || 'plain';
		var band = el( '[name="qotdev_cac[band]"]' ).value;
		el( '#qcc-band-row' ).style.display = 'band' === head ? '' : 'none';
		var bold = el( '[name="qotdev_cac[bold]"]' ).checked;
		// Only the columns a Posts list has; the other lists' columns are not part of this preview.
		var shown = [ 'title', 'author', 'categories', 'tags', 'comments', 'date' ];
		var bandStyle = 'band' === head ? ' style="background:' + band + '"' : '';
		var bandCls = 'band' === head ? ( isDark( band ) ? ' class="dark"' : ' class="ink"' ) : '';
		var h = '<table><thead><tr><th class="cb"' + bandStyle + '><i></i></th>';
		shown.forEach( function ( key ) {
			var c = colorOf( key ), style = bandStyle, cls = bandCls;
			if ( c && 'column' === head ) {
				style = ' style="background:' + c + '"';
				cls = isDark( c ) ? ' class="dark"' : ' class="ink"';
			} else if ( c && 'strip' === head ) {
				style = ' style="box-shadow:inset 0 -4px 0 ' + vivid( c ) + '"';
			}
			h += '<th' + cls + style + '><span class="l"' + ( bold ? ' style="font-weight:600"' : '' ) + '>' + esc( data.columns[ key ] ) + '</span></th>';
		} );
		h += '</tr></thead><tbody>';
		data.rows.forEach( function ( row, i ) {
			h += '<tr><td class="cb"><i></i></td>';
			shown.forEach( function ( key ) {
				var c = colorOf( key ), style = '', cls = '';
				if ( c ) {
					var bg = ( alt && i % 2 ) ? darken( c, shade ) : c;
					style = ' style="background:' + bg + '"';
					cls = isDark( c ) ? ' class="dark"' : '';
				}
				var v = undefined !== row[ key ] ? row[ key ] : '—';
				var inner = 'title' === key ? '<span class="t">' + esc( v ) + '</span>' :
					( 'date' === key ? v : ( 'author' === key || 'categories' === key || 'tags' === key ? '<span class="l">' + esc( v ) + '</span>' : esc( v ) ) );
				h += '<td' + cls + style + '>' + inner + '</td>';
			} );
			h += '</tr>';
		} );
		h += '</tbody></table>';
		demo.innerHTML = h;
		var anyType = form.querySelectorAll( '[name="qotdev_cac[screens][]"]:checked' ).length > 0;
		document.getElementById( 'qcc-off' ).style.display = anyType ? 'none' : 'block';
		syncResets();
		fit();
	}
	// Lay the mock list out at 800px and shrink it to fit the window.
	function fit() {
		var w = screen.clientWidth - 28;
		demo.style.zoom = w < 802 ? ( w / 802 ).toFixed( 3 ) : 1;
	}
	form.addEventListener( 'input', function ( e ) {
		var t = e.target;
		// Picking a colour switches that column on and the template to "My own colours".
		if ( t.matches( 'input[type=color][data-key]' ) ) {
			el( '[name="qotdev_cac[use][' + t.dataset.key + ']"]' ).checked = true;
		}
		if ( t.matches( 'input[type=color][data-key], .qcc-use input' ) ) {
			el( '#qcc-tpl-custom' ).checked = true;
		}
		draw();
	} );
	form.addEventListener( 'change', function ( e ) {
		var t = e.target;
		if ( t.matches( '.qcc-tpl input' ) && 'custom' !== t.value ) {
			var list = data.templates[ t.value ].colors;
			keys.forEach( function ( key, i ) {
				setColor( key, list[ i % list.length ] );
			} );
		}
		if ( t.matches( '.qcc-use input' ) ) {
			el( '#qcc-tpl-custom' ).checked = true;
		}
		draw();
	} );
	form.addEventListener( 'click', function ( e ) {
		var bandReset = e.target.closest( '#qcc-band-reset' );
		if ( bandReset ) {
			e.preventDefault();
			el( '[name="qotdev_cac[band]"]' ).value = '#eef0f2';
			draw();
			return;
		}
		var btn = e.target.closest( '.qcc-reset' );
		if ( ! btn ) {
			return;
		}
		e.preventDefault();
		setColor( btn.dataset.key, data.defaults[ btn.dataset.key ] || '' );
		el( '#qcc-tpl-custom' ).checked = true;
		draw();
	} );
	window.addEventListener( 'resize', fit );
	draw();
}() );
JS;
}

/**
 * The settings page.
 */
function qotdev_cac_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s         = qotdev_cac_settings();
	$templates = qotdev_cac_templates();
	$defaults  = qotdev_cac_defaults()['colors'];
	$name      = QOTDEV_CAC_OPTION;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'QOT Column Colors', 'qot-column-colors' ); ?></h1>
		<p><?php esc_html_e( 'Give each column of your Posts, Pages, Media, Categories, Tags, Users and Links lists its own soft colour, so titles, categories and dates are easy to tell apart at a glance. The preview updates as you go.', 'qot-column-colors' ); ?></p>
		<div class="qcc-wrap">
			<form method="post" action="options.php" id="qcc-form">
				<?php settings_fields( 'qotdev_cac' ); ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[form]" value="1">

				<div class="qcc-card qcc-c1">
					<h2><?php esc_html_e( 'Colour template', 'qot-column-colors' ); ?></h2>
					<div class="qcc-tpls">
						<?php foreach ( $templates as $key => $tpl ) : ?>
							<label class="qcc-tpl">
								<input type="radio" name="<?php echo esc_attr( $name ); ?>[template]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $s['template'], $key ); ?>>
								<span class="qcc-sw">
									<?php foreach ( array_slice( $tpl['colors'], 0, 6 ) as $c ) : ?>
										<i style="background:<?php echo esc_attr( $c ? $c : '#fff' ); ?>"></i>
									<?php endforeach; ?>
								</span>
								<b><?php echo esc_html( $tpl['name'] ); ?></b>
							</label>
						<?php endforeach; ?>
						<label class="qcc-tpl">
							<input type="radio" id="qcc-tpl-custom" name="<?php echo esc_attr( $name ); ?>[template]" value="custom" <?php checked( $s['template'], 'custom' ); ?>>
							<span class="qcc-sw"><i style="background:linear-gradient(90deg,#fbeaec,#fdf6e0,#eaf7ec,#e8f1fb,#f1ebfb)"></i></span>
							<b><?php esc_html_e( 'My own colours', 'qot-column-colors' ); ?></b>
						</label>
					</div>
					<p class="description"><?php esc_html_e( 'A template colours the columns of each list in order, left to right, so columns side by side never share a colour. To choose a colour per column, change any colour below: that switches to "My own colours".', 'qot-column-colors' ); ?></p>
				</div>

				<div class="qcc-card qcc-c2">
					<h2><?php esc_html_e( 'Column colours', 'qot-column-colors' ); ?></h2>
					<table class="form-table qcc-cols" role="presentation">
						<?php foreach ( qotdev_cac_columns() as $key => $label ) : ?>
							<?php
							$color = isset( $s['colors'][ $key ] ) ? $s['colors'][ $key ] : '';
							$def   = isset( $defaults[ $key ] ) && $defaults[ $key ] ? $defaults[ $key ] : '#e8f1fb';
							?>
							<tr>
								<th scope="row"><?php echo esc_html( $label ); ?><?php if ( ! isset( qotdev_cac_core_columns()[ $key ] ) ) : ?><br><span class="qcc-key"><?php esc_html_e( 'added by a plugin', 'qot-column-colors' ); ?></span><?php endif; ?></th>
								<td>
									<label class="qcc-use"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[use][<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( '' !== $color ); ?>> <?php esc_html_e( 'Colour', 'qot-column-colors' ); ?></label>
									<input type="color" data-key="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>[colors][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $color ? $color : $def ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: column name */ __( '%s colour', 'qot-column-colors' ), $label ) ); ?>">
									<button type="button" class="button-link qcc-reset" data-key="<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Reset', 'qot-column-colors' ); ?></button>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
					<p class="description"><?php esc_html_e( 'Light colours work best, so the text stays easy to read. A dark colour gets white text by itself. Columns other plugins add appear here after you open the Posts list once.', 'qot-column-colors' ); ?></p>
				</div>

				<div class="qcc-card qcc-c3">
					<h2><?php esc_html_e( 'Shades and headings', 'qot-column-colors' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Two shades', 'qot-column-colors' ); ?></th>
							<td>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[alternate]" value="1" <?php checked( $s['alternate'] ); ?>> <?php esc_html_e( 'Use a slightly darker shade on every other row', 'qot-column-colors' ); ?></label>
								<p class="description"><?php esc_html_e( 'Makes it easy to follow one post across a wide list.', 'qot-column-colors' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="qcc-shade"><?php esc_html_e( 'Difference', 'qot-column-colors' ); ?></label></th>
							<td>
								<input type="number" id="qcc-shade" class="small-text" min="2" max="20" name="<?php echo esc_attr( $name ); ?>[shade]" value="<?php echo esc_attr( $s['shade'] ); ?>"> %
								<p class="description"><?php esc_html_e( 'How much darker the second shade is. The first row always gets the lighter colour. 4 to 8 is subtle; 15 and up is bold.', 'qot-column-colors' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Header bar', 'qot-column-colors' ); ?></th>
							<td>
								<fieldset>
									<?php foreach ( qotdev_cac_header_styles() as $style => $label ) : ?>
										<label style="display:block;margin:0 0 6px"><input type="radio" name="<?php echo esc_attr( $name ); ?>[header]" value="<?php echo esc_attr( $style ); ?>" <?php checked( $s['header'], $style ); ?>> <?php echo esc_html( $label ); ?></label>
									<?php endforeach; ?>
								</fieldset>
								<p class="description"><?php esc_html_e( 'The row of column names at the top (and bottom) of the list.', 'qot-column-colors' ); ?></p>
							</td>
						</tr>
						<tr id="qcc-band-row">
							<th scope="row"><label for="qcc-band"><?php esc_html_e( 'Bar colour', 'qot-column-colors' ); ?></label></th>
							<td class="qcc-cols">
								<input type="color" id="qcc-band" name="<?php echo esc_attr( $name ); ?>[band]" value="<?php echo esc_attr( $s['band'] ); ?>">
								<button type="button" class="button-link qcc-reset" id="qcc-band-reset"><?php esc_html_e( 'Reset', 'qot-column-colors' ); ?></button>
								<p class="description"><?php esc_html_e( 'A soft colour works best. A dark one gets white text by itself.', 'qot-column-colors' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Column names', 'qot-column-colors' ); ?></th>
							<td>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[bold]" value="1" <?php checked( $s['bold'] ); ?>> <?php esc_html_e( 'Make the column names bold', 'qot-column-colors' ); ?></label>
								<p class="description"><?php esc_html_e( 'Bold names stand out better at the top of a long list.', 'qot-column-colors' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<div class="qcc-card qcc-c4">
					<h2><?php esc_html_e( 'Where it appears', 'qot-column-colors' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Lists', 'qot-column-colors' ); ?></th>
							<td>
								<?php foreach ( qotdev_cac_screens() as $screen_key => $label ) : ?>
									<label style="display:inline-block;margin:0 16px 6px 0"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[screens][]" value="<?php echo esc_attr( $screen_key ); ?>" <?php checked( in_array( $screen_key, (array) $s['screens'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
								<?php endforeach; ?>
								<p class="description"><?php esc_html_e( 'Untick them all to turn the colours off without losing your choices. The Media Library is coloured in its list view, not the grid of thumbnails.', 'qot-column-colors' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<?php submit_button(); ?>
				<?php qotdev_cac_help_box(); ?>
			</form>

			<div class="qcc-side qcc-card qcc-preview">
				<h2><?php esc_html_e( 'Preview', 'qot-column-colors' ); ?> <span class="qcc-live"><?php esc_html_e( 'Live', 'qot-column-colors' ); ?></span></h2>
				<div class="qcc-screen" id="qcc-screen"><div id="qcc-demo"></div></div>
				<p id="qcc-off"><?php esc_html_e( 'No list is ticked under "Where it appears", so the colours are off for now.', 'qot-column-colors' ); ?></p>
				<p class="description"><?php esc_html_e( 'Your latest posts as they will look in the Posts list.', 'qot-column-colors' ); ?></p>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Settings and Support links on the Plugins screen.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		return qotdev_cac_plugin_links( admin_url( 'options-general.php?page=qot-column-colors' ), $links );
	}
);

/**
 * Remove the plugin's settings when it is deleted.
 */
function qotdev_cac_uninstall() {
	delete_option( QOTDEV_CAC_OPTION );
	delete_option( QOTDEV_CAC_SEEN );
}
register_uninstall_hook( __FILE__, 'qotdev_cac_uninstall' );
