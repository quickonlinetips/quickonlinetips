<?php
/**
 * Plugin Name:       Quick META Keywords
 * Plugin URI:        https://www.quickonlinetips.com/archives/quick-meta-keywords-wordpress-plugin/
 * Description:       Adds a META keywords tag to your posts, made from their categories and tags, plus any keywords you add. Choose what goes in and see a live preview under Settings > Quick META Keywords.
 * Version:           2.0.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Quick Online Tips
 * Author URI:        https://www.quickonlinetips.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       quick-meta-keywords
 */

// Stop the file being opened directly in a browser.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'QUICK_META_KEYWORDS_OPTION', 'quick_meta_keywords' );

/* ------------------------------------------------------------------ *
 * Settings and their defaults
 * ------------------------------------------------------------------ */

/**
 * The saved settings, with defaults for anything not saved yet:
 * categories and tags on, no extra keywords.
 *
 * @return array{categories: bool, tags: bool, extra: string}
 */
function quick_meta_keywords_settings() {
	$defaults = array(
		'categories' => true,
		'tags'       => true,
		'extra'      => '',
	);

	$saved = get_option( QUICK_META_KEYWORDS_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	return array_merge( $defaults, array_intersect_key( $saved, $defaults ) );
}

/**
 * Clean the settings before they are saved.
 *
 * @param mixed $input Raw values from the settings form.
 * @return array{categories: bool, tags: bool, extra: string}
 */
function quick_meta_keywords_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();

	// Store the extra keywords as one tidy, comma-separated line.
	$extra = isset( $input['extra'] ) ? (string) $input['extra'] : '';
	$extra = implode( ', ', quick_meta_keywords_clean_list( preg_split( '/[,\r\n]+/', $extra ) ) );

	return array(
		'categories' => ! empty( $input['categories'] ),
		'tags'       => ! empty( $input['tags'] ),
		'extra'      => $extra,
	);
}

/* ------------------------------------------------------------------ *
 * Building the keywords
 * ------------------------------------------------------------------ */

/**
 * Tidy a list of keywords: plain text, trimmed, no blanks and no
 * repeats (ignoring capital letters). The first spelling is kept.
 *
 * @param string[] $words Keywords in the order they should appear.
 * @return string[]
 */
function quick_meta_keywords_clean_list( $words ) {
	$clean = array();

	foreach ( (array) $words as $word ) {
		// Term names are stored with HTML entities, such as Tips &amp; Tricks.
		$word = html_entity_decode( (string) $word, ENT_QUOTES, 'UTF-8' );
		$word = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $word ) ) );

		if ( '' === $word ) {
			continue;
		}

		$key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $word, 'UTF-8' ) : strtolower( $word );
		if ( ! isset( $clean[ $key ] ) ) {
			$clean[ $key ] = $word;
		}
	}

	return array_values( $clean );
}

/**
 * A post's category names, leaving out the catch-all "Uncategorized".
 *
 * @param int $post_id Post ID.
 * @return string[]
 */
function quick_meta_keywords_category_names( $post_id ) {
	$names = array();

	foreach ( get_the_category( $post_id ) as $category ) {
		if ( 'uncategorized' === $category->slug ) {
			continue;
		}
		$names[] = $category->name;
	}

	return $names;
}

/**
 * A post's tag names.
 *
 * @param int $post_id Post ID.
 * @return string[]
 */
function quick_meta_keywords_tag_names( $post_id ) {
	$tags = get_the_tags( $post_id );

	return is_array( $tags ) ? wp_list_pluck( $tags, 'name' ) : array();
}

/**
 * The keywords for one post, in order: categories, tags, then your
 * extra keywords.
 *
 * Developers can change the list with the quick_meta_keywords filter:
 * add_filter( 'quick_meta_keywords', function ( $keywords, $post ) { ... }, 10, 2 );
 *
 * @param WP_Post $post The post.
 * @return string[]
 */
function quick_meta_keywords_for_post( $post ) {
	$settings = quick_meta_keywords_settings();
	$words    = array();

	if ( $settings['categories'] ) {
		$words = array_merge( $words, quick_meta_keywords_category_names( $post->ID ) );
	}
	if ( $settings['tags'] ) {
		$words = array_merge( $words, quick_meta_keywords_tag_names( $post->ID ) );
	}
	$words = array_merge( $words, explode( ',', $settings['extra'] ) );

	$words = apply_filters( 'quick_meta_keywords', quick_meta_keywords_clean_list( $words ), $post );

	return quick_meta_keywords_clean_list( $words );
}

/**
 * Print the META keywords tag in the page head, on single posts only.
 *
 * Other post types can be added with the quick_meta_keywords_post_types
 * filter, for example: array( 'post', 'product' ).
 */
function quick_meta_keywords_head() {
	$post_types = (array) apply_filters( 'quick_meta_keywords_post_types', array( 'post' ) );

	if ( ! is_singular( $post_types ) ) {
		return;
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return;
	}

	$keywords = quick_meta_keywords_for_post( $post );
	if ( empty( $keywords ) ) {
		return;
	}

	echo '<meta name="keywords" content="' . esc_attr( implode( ', ', $keywords ) ) . '" />' . "\n";
}
add_action( 'wp_head', 'quick_meta_keywords_head', 1 );

/* ------------------------------------------------------------------ *
 * Settings page: Settings > Quick META Keywords
 * ------------------------------------------------------------------ */

/**
 * Register the setting so options.php saves it.
 */
function quick_meta_keywords_register_setting() {
	register_setting(
		'quick_meta_keywords',
		QUICK_META_KEYWORDS_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'quick_meta_keywords_sanitize',
		)
	);
}
add_action( 'admin_init', 'quick_meta_keywords_register_setting' );

/**
 * Add the page to the Settings menu.
 */
function quick_meta_keywords_add_page() {
	$hook = add_options_page(
		__( 'Quick META Keywords', 'quick-meta-keywords' ),
		__( 'Quick META Keywords', 'quick-meta-keywords' ),
		'manage_options',
		'quick-meta-keywords',
		'quick_meta_keywords_render_page'
	);

	add_action( 'admin_enqueue_scripts', function ( $current ) use ( $hook ) {
		if ( $current === $hook ) {
			quick_meta_keywords_admin_assets();
		}
	} );
}
add_action( 'admin_menu', 'quick_meta_keywords_add_page' );

/**
 * Recent posts for the preview, each with its category and tag names.
 *
 * @return array<int, array{title: string, categories: string[], tags: string[]}>
 */
function quick_meta_keywords_preview_posts() {
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 10,
			'no_found_rows'  => true,
		)
	);

	$list = array();
	foreach ( $posts as $post ) {
		$title  = get_the_title( $post );
		$list[] = array(
			'title'      => '' === $title ? __( '(no title)', 'quick-meta-keywords' ) : html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ),
			'categories' => quick_meta_keywords_clean_list( quick_meta_keywords_category_names( $post->ID ) ),
			'tags'       => quick_meta_keywords_clean_list( quick_meta_keywords_tag_names( $post->ID ) ),
		);
	}

	// A sample post, so the preview works on a brand new site too.
	if ( empty( $list ) ) {
		$list[] = array(
			'title'      => __( 'Sample post', 'quick-meta-keywords' ),
			'categories' => array( __( 'WordPress', 'quick-meta-keywords' ), __( 'Tutorials', 'quick-meta-keywords' ) ),
			'tags'       => array( __( 'plugins', 'quick-meta-keywords' ), __( 'SEO', 'quick-meta-keywords' ), __( 'beginners', 'quick-meta-keywords' ) ),
		);
	}

	return $list;
}

/**
 * Styles and the live preview script, on the settings page only.
 */
function quick_meta_keywords_admin_assets() {
	wp_register_style( 'quick-meta-keywords-admin', false, array(), '2.0.1' );
	wp_enqueue_style( 'quick-meta-keywords-admin' );
	wp_add_inline_style( 'quick-meta-keywords-admin', '.qmk-help{max-width:640px;margin:8px 0 0;padding:10px 14px;border-left:4px solid #72aee6;background:#fff;color:#50575e;font-size:13px;line-height:1.7}.qmk-help p{margin:0}.qmk-help strong{color:#1d2327}.qmk-help a{white-space:nowrap}' );
	wp_add_inline_style(
		'quick-meta-keywords-admin',
		// Wrap in reverse: side by side, the preview sits on the right; when the screen is too narrow
		// for both, it moves above the settings instead of below. (flex-end keeps both at the top.)
		'.qmk-wrap{display:flex;flex-wrap:wrap-reverse;gap:32px;align-items:flex-end}' .
		'.qmk-wrap form{max-width:640px;flex:1 1 480px}' .
		// Each section is a white card with its heading in a bar across the top.
		'.qmk-card{box-sizing:border-box;background:#fff;border:1px solid #c3c4c7;border-radius:4px;box-shadow:0 1px 1px rgba(0,0,0,.04);margin:0 0 20px;padding:0 20px 6px}' .
		'.qmk-card>h2{margin:0 -20px;padding:12px 20px;border-bottom:1px solid #dcdcde;background:#f0f6fc;border-radius:4px 4px 0 0;font-size:15px}' .
		// Heading colours change from card to card in a fixed order: blue, green, yellow, pink, purple,
		// then round again (qmk-c1 to qmk-c5, in page order). The preview card is always teal.
		'.qmk-c1>h2{background:#f0f6fc}.qmk-c2>h2{background:#edfaef}.qmk-c3>h2{background:#fcf9e8}' .
		'.qmk-c4>h2{background:#fcf0f1}.qmk-c5>h2{background:#f5f0fc}.qmk-preview>h2{background:#e8f6f5}' .
		// The preview is a live window, not a settings card: a teal frame with a faint dotted
		// background, an eye icon and a Live badge, with the preview itself sitting on top like a screen.
		'.qmk-preview{background:#1d6b65 radial-gradient(rgba(255,255,255,.12) 1px,transparent 1.5px) 0 0/16px 16px;border-color:#11433f;box-shadow:0 2px 8px rgba(0,0,0,.18)}' .
		'.qmk-preview>h2{display:flex;align-items:center;gap:8px;background:#155550;color:#f0fdfa;border-bottom-color:#2a8a82}' .
		'.qmk-preview>h2:before{content:"\f177";font:normal 20px/1 dashicons;color:#99f6e4}' .
		'.qmk-live{margin-left:auto;position:relative;padding:2px 8px 2px 18px;border:1px solid #99f6e4;border-radius:10px;background:rgba(153,246,228,.14);color:#ccfbf1;font-size:11px;font-weight:600;letter-spacing:.4px;text-transform:uppercase}' .
		'.qmk-live:before{content:"";position:absolute;left:7px;top:50%;width:6px;height:6px;margin-top:-3px;border-radius:50%;background:#99f6e4}' .
		'.qmk-preview>.description,.qmk-preview>p{color:#e6f7f5}.qmk-preview>.description a,.qmk-preview>p a{color:#cfe9ff}.qmk-card.qmk-preview>.description{margin:12px 0 0}' .
		'.qmk-card .form-table{margin-top:4px}.qmk-card .form-table th{padding-left:0;width:150px}' .
		'.qmk-card .qmk-intro{margin:14px 0 0;color:#50575e}.qmk-card .description{margin:6px 0 0}' .
		// Preview card: beside the form and sticky on wide screens, above it on narrow ones.
		'.qmk-side{flex:1 1 400px;max-width:640px;position:sticky;top:46px;padding-bottom:20px;margin-bottom:0}' .
		'@media (max-width:1139px){.qmk-wrap{gap:20px}.qmk-side{position:static}}' .
		'.qmk-note{margin-top:12px!important}' .
		'#qmk-extra{width:100%}' .
		'#qmk-post{width:100%;max-width:100%}.qmk-legend{margin:0;color:#1d2327}' .
		'.qmk-chips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 10px;padding:0;list-style:none}.qmk-chips:empty{display:none}' .
		'.qmk-chips li{margin:0;padding:4px 12px;border-radius:14px;font-size:14px;font-weight:600;line-height:20px;border:1.5px solid}' .
		'.qmk-chips .qmk-cat{background:#d5e5f8;border-color:#2271b1;color:#0a4b78}' .
		'.qmk-chips .qmk-tag{background:#d1f2da;border-color:#00a32a;color:#005c12}' .
		'.qmk-chips .qmk-extra{background:#fbefc4;border-color:#dba617;color:#614200}' .
		'.qmk-code{margin:20px 0 0;padding:16px 18px;background:#1e2433;color:#e6edf3;border:1px solid #4a5568;border-radius:6px;box-shadow:0 4px 14px rgba(0,0,0,.35);font:13px/1.6 Consolas,Monaco,monospace;white-space:pre-wrap;word-break:break-word}' .
		'.qmk-code .t{color:#7ee787}.qmk-code .a{color:#79c0ff}.qmk-code .s{color:#a5d6ff}' .
		'.qmk-count{margin-left:14px;color:#1d2327;font-weight:600}.qmk-empty{color:#f2cc60}' .
		'.qmk-legend .qmk-key:first-child{margin-left:0}.qmk-key{display:inline-block;width:12px;height:12px;border-radius:3px;margin:0 5px 0 14px;vertical-align:-1px;border:1.5px solid}' .
		'.qmk-key.qmk-cat{background:#d5e5f8;border-color:#2271b1}.qmk-key.qmk-tag{background:#d1f2da;border-color:#00a32a}.qmk-key.qmk-extra{background:#fbefc4;border-color:#dba617}'
	);

	$script = <<<'JS'
( function () {
	var data = window.qmkPreview;
	var picker = document.getElementById( 'qmk-post' );
	var useCats = document.getElementById( 'qmk-categories' );
	var useTags = document.getElementById( 'qmk-tags' );
	var extra = document.getElementById( 'qmk-extra' );
	var chips = document.getElementById( 'qmk-chips' );
	var code = document.getElementById( 'qmk-code' );
	var count = document.getElementById( 'qmk-count' );

	function escapeHtml( text ) {
		return text.replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ).replace( /"/g, '&quot;' );
	}

	// Same rules as the plugin: trimmed, no blanks, no repeats ignoring capitals.
	function build() {
		var post = data.posts[ picker.value ] || data.posts[ 0 ];
		var seen = {};
		var list = [];

		function add( words, kind ) {
			words.forEach( function ( word ) {
				word = word.replace( /\s+/g, ' ' ).trim();
				var key = word.toLowerCase();
				if ( word && ! seen[ key ] ) {
					seen[ key ] = true;
					list.push( { word: word, kind: kind } );
				}
			} );
		}

		if ( useCats.checked ) {
			add( post.categories, 'cat' );
		}
		if ( useTags.checked ) {
			add( post.tags, 'tag' );
		}
		add( extra.value.split( /[,\r\n]+/ ), 'extra' );

		chips.innerHTML = list.map( function ( item ) {
			return '<li class="qmk-' + item.kind + '">' + escapeHtml( item.word ) + '</li>';
		} ).join( '' );

		if ( ! list.length ) {
			code.innerHTML = '<span class="qmk-empty">' + escapeHtml( data.none ) + '</span>';
			count.textContent = '';
			return;
		}

		// Escaped twice: once as the plugin does in the real tag, once to show that source as text.
		var content = escapeHtml( escapeHtml( list.map( function ( item ) {
			return item.word;
		} ).join( ', ' ) ) );

		code.innerHTML = '<span class="t">&lt;meta</span> <span class="a">name</span>=<span class="s">"keywords"</span> ' +
			'<span class="a">content</span>=<span class="s">"' + content + '"</span> <span class="t">/&gt;</span>';
		count.textContent = ( 1 === list.length ? data.one : data.many ).replace( '%d', list.length );
	}

	[ picker, useCats, useTags ].forEach( function ( el ) {
		el.addEventListener( 'change', build );
	} );
	extra.addEventListener( 'input', build );
	build();
} )();
JS;

	wp_register_script( 'quick-meta-keywords-admin', false, array(), '2.0.1', true );
	wp_enqueue_script( 'quick-meta-keywords-admin' );
	wp_add_inline_script(
		'quick-meta-keywords-admin',
		'window.qmkPreview = ' . wp_json_encode(
			array(
				'posts' => quick_meta_keywords_preview_posts(),
				/* translators: %d: number of keywords. */
				'one'   => __( '%d keyword', 'quick-meta-keywords' ),
				/* translators: %d: number of keywords. */
				'many'  => __( '%d keywords', 'quick-meta-keywords' ),
				'none'  => __( 'No keywords, so no tag is added to this post.', 'quick-meta-keywords' ),
			)
		) . ';'
	);
	wp_add_inline_script( 'quick-meta-keywords-admin', $script );
}

/**
 * The name of a popular SEO plugin that is active, if any.
 *
 * @return string Empty when none is found.
 */
function quick_meta_keywords_seo_plugin() {
	$known = array(
		'Rank Math'         => class_exists( 'RankMath' ),
		'Yoast SEO'         => defined( 'WPSEO_VERSION' ),
		'All in One SEO'    => defined( 'AIOSEO_VERSION' ),
		'SEOPress'          => defined( 'SEOPRESS_VERSION' ),
		'The SEO Framework' => defined( 'THE_SEO_FRAMEWORK_VERSION' ),
	);

	foreach ( $known as $name => $active ) {
		if ( $active ) {
			return $name;
		}
	}

	return '';
}

/**
 * The settings page itself.
 */
function quick_meta_keywords_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$settings = quick_meta_keywords_settings();
	$posts    = quick_meta_keywords_preview_posts();
	$name     = QUICK_META_KEYWORDS_OPTION;
	$seo      = quick_meta_keywords_seo_plugin();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Quick META Keywords', 'quick-meta-keywords' ); ?></h1>
		<p><?php esc_html_e( 'Choose what goes into the META keywords tag on your posts. The preview updates as you go.', 'quick-meta-keywords' ); ?></p>

		<?php if ( $seo ) : ?>
			<div class="notice notice-info inline">
				<p>
					<?php
					printf(
						/* translators: %s: name of an SEO plugin, such as Rank Math. */
						esc_html__( '%1$s is active too. That is fine: it looks after titles and descriptions, and this plugin adds only the keywords tag. If %1$s is also set to add META keywords, turn that off there so your posts do not get two.', 'quick-meta-keywords' ),
						esc_html( $seo )
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<div class="qmk-wrap">
		<form method="post" action="options.php">
			<?php settings_fields( 'quick_meta_keywords' ); ?>

			<div class="qmk-card qmk-c1">
				<h2><?php esc_html_e( 'Keywords from each post', 'quick-meta-keywords' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Categories', 'quick-meta-keywords' ); ?></th>
						<td>
							<label>
								<input type="checkbox" id="qmk-categories" name="<?php echo esc_attr( $name . '[categories]' ); ?>" value="1" <?php checked( $settings['categories'] ); ?> />
								<?php esc_html_e( 'Use the post\'s categories as keywords', 'quick-meta-keywords' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Tags', 'quick-meta-keywords' ); ?></th>
						<td>
							<label>
								<input type="checkbox" id="qmk-tags" name="<?php echo esc_attr( $name . '[tags]' ); ?>" value="1" <?php checked( $settings['tags'] ); ?> />
								<?php esc_html_e( 'Use the post\'s tags as keywords', 'quick-meta-keywords' ); ?>
							</label>
						</td>
					</tr>
				</table>
			</div>

			<div class="qmk-card qmk-c2">
				<h2><?php esc_html_e( 'Extra keywords', 'quick-meta-keywords' ); ?></h2>
				<p class="qmk-intro"><label for="qmk-extra"><?php esc_html_e( 'Added to every post, after its categories and tags. Separate them with commas. Leave empty for none.', 'quick-meta-keywords' ); ?></label></p>
				<p>
					<textarea id="qmk-extra" name="<?php echo esc_attr( $name . '[extra]' ); ?>" rows="3" placeholder="<?php esc_attr_e( 'For example: tech tips, how to', 'quick-meta-keywords' ); ?>"><?php echo esc_textarea( $settings['extra'] ); ?></textarea>
				</p>
			</div>

			<div class="qmk-card qmk-c3">
				<h2><?php esc_html_e( 'Post to preview', 'quick-meta-keywords' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="qmk-post"><?php esc_html_e( 'Post', 'quick-meta-keywords' ); ?></label></th>
						<td>
							<select id="qmk-post">
								<?php foreach ( $posts as $index => $post ) : ?>
									<option value="<?php echo esc_attr( $index ); ?>"><?php echo esc_html( $post['title'] ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'Pick any of your recent posts to see its tag in the preview. This choice is only for the preview and is not saved.', 'quick-meta-keywords' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Its keywords', 'quick-meta-keywords' ); ?></th>
						<td>
							<ul id="qmk-chips" class="qmk-chips"></ul>
							<p class="qmk-legend" aria-hidden="true">
								<span class="qmk-key qmk-cat"></span><?php esc_html_e( 'Category', 'quick-meta-keywords' ); ?>
								<span class="qmk-key qmk-tag"></span><?php esc_html_e( 'Tag', 'quick-meta-keywords' ); ?>
								<span class="qmk-key qmk-extra"></span><?php esc_html_e( 'Extra', 'quick-meta-keywords' ); ?>
								<span class="qmk-count" id="qmk-count"></span>
							</p>
							<p class="description"><?php esc_html_e( 'Repeated words appear once. The catch-all "Uncategorized" category is left out.', 'quick-meta-keywords' ); ?></p>
						</td>
					</tr>
				</table>
			</div>

			<?php submit_button(); ?>
			<?php quick_meta_keywords_help_box(); ?>
		</form>

		<div class="qmk-side qmk-card qmk-preview">
			<h2><?php esc_html_e( 'Preview', 'quick-meta-keywords' ); ?> <span class="qmk-live"><?php esc_html_e( 'Live', 'quick-meta-keywords' ); ?></span></h2>
			<p class="qmk-code" id="qmk-code" aria-live="polite"></p>
			<p class="description qmk-note"><?php esc_html_e( 'This exact tag is added to the post\'s page head.', 'quick-meta-keywords' ); ?></p>
		</div>
		</div>
	</div>
	<?php
}

/**
 * Add a "Settings" link next to Deactivate on the Plugins screen.
 *
 * @param string[] $links Existing links.
 * @return string[]
 */
function quick_meta_keywords_action_links( $links ) {
	$links = (array) $links;
	array_unshift( $links, '<a href="' . esc_url( 'https://wordpress.org/support/plugin/quick-meta-keywords/' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Support', 'quick-meta-keywords' ) . '</a>' );
	$url = admin_url( 'options-general.php?page=quick-meta-keywords' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'quick-meta-keywords' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'quick_meta_keywords_action_links' );

/**
 * The quiet help box under the Save button: support forum, rating, the rest
 * of the QOT plugin family and our customization service. No banners or notices.
 */
function quick_meta_keywords_help_box() {
	$links = array(
		'https://wordpress.org/support/plugin/quick-meta-keywords/'         => __( 'Ask in the support forum', 'quick-meta-keywords' ),
		'https://wordpress.org/support/plugin/quick-meta-keywords/reviews/' => __( 'Rate it', 'quick-meta-keywords' ),
		'https://www.quickonlinetips.com/archives/wordpress-plugins/' => __( 'More QOT plugins', 'quick-meta-keywords' ),
	);
	$out = array();
	foreach ( $links as $url => $label ) {
		$out[] = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
	}
	echo '<div class="qmk-help"><p><strong>' . esc_html__( 'Need help?', 'quick-meta-keywords' ) . '</strong> ' . implode( ' &middot; ', $out ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
	echo '<p>' . esc_html__( 'Want it changed to suit your site?', 'quick-meta-keywords' ) . ' <a href="' . esc_url( 'https://www.quickonlinetips.com/archives/hire-us/' ) . '" target="_blank" rel="noopener">' . esc_html__( 'We can customize it for you.', 'quick-meta-keywords' ) . '</a></p></div>';
}

/**
 * When someone deletes the plugin, remove its saved settings too.
 */
function quick_meta_keywords_uninstall() {
	delete_option( QUICK_META_KEYWORDS_OPTION );
}
register_uninstall_hook( __FILE__, 'quick_meta_keywords_uninstall' );
