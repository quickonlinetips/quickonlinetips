=== QOT Starter ===
Contributors: quickonlinetips
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A clean, fast starter theme that works out of the box. No JavaScript, automatic dark mode, full block editor support.

== Description ==

QOT Starter is a simple classic theme meant as a starting point. Install it and you get a readable blog right away; then add your own touches in style.css.

* Built on the four small QOT CSS files: qot-base (text and forms), qot-grid (layout), qot-space (spacing helpers) and qot-wp (WordPress markup and blocks).
* No JavaScript. The phone menu uses the browser's built-in popover.
* Automatic light and dark mode, following the visitor's device.
* Blocks work as expected: wide and full-width blocks, alignments, galleries, embeds, captions.
* theme.json sets the content width, colours, font sizes and spacing in the block editor, so the editor matches the site.
* Sidebar appears only when it has widgets. Pages are always one column.

== Customising ==

Change colours, fonts and widths by overriding the settings in style.css or a child theme:

:root {
  --qot-accent: #e4572e;
  --qot-link: #c2410c;
  --qot-font: Georgia, serif;
  --qot-content: 680px;
}

The four CSS files are in assets/css. The theme loads qot.min.css (all four joined). They can also be used on their own in any site.

== Frequently Asked Questions ==

= How do I turn off the sidebar? =
Remove all widgets from the Sidebar area, or add: add_filter( 'qot_starter_has_sidebar', '__return_false' );

= How do I turn off dark mode? =
Add data-theme="light" to the html tag in a child theme, or set the dark colours to match the light ones.

== Changelog ==

= 0.1.2 =
* Page-list menu (before a menu is set) opens as dropdowns; search block button matches the theme; deep comment threads stay readable; room for two-digit list numbers.

= 0.1.1 =
* Wide and Full blocks work without sideways scrolling; full-width sections keep text off the screen edges.

= 0.1.0 =
* First version.

== Copyright ==

QOT Starter WordPress Theme, (C) 2026 QuickOnlineTips.
QOT Starter is distributed under the terms of the GNU GPL.

The bundled QOT CSS files (assets/css) are (C) 2026 QuickOnlineTips, MIT licence, GPL compatible.

Screenshot: made from the theme's own demo page, no third-party images.
