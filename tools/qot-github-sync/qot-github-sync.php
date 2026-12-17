<?php
/**
 * Plugin Name:       QOT GitHub Sync
 * Description:       Pull the latest QuickOnlineTips plugins and themes from GitHub with one click, and preview each plugin's readme.txt the way WordPress.org will show it. Reads the public repo and, with a GitHub token, a private repo for work in progress. For test sites only.
 * Version:           1.5
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Quick Online Tips
 * Author URI:        https://www.quickonlinetips.com
 * License:           GPLv2 or later
 *
 * Tools > QOT GitHub Sync lists every plugin and theme in the GitHub repos with
 * a Pull button. Each plugin also has a Readme button, which opens Tools >
 * QOT Readme Preview: the plugin's readme.txt from GitHub laid out like its
 * WordPress.org page, with the banner, icon and screenshots, plus a few checks.
 *
 * Two repos: the public one holds what is released; a private one (set on the
 * Sync page, read with a GitHub token) holds work in progress. A folder found in
 * both is pulled from the public repo.
 *
 * Each row says whether GitHub has an update for it. This helper lives in the
 * repo's tools/ folder, so it lists itself and is updated the same way.
 */

defined( 'ABSPATH' ) || exit;

const QOT_SYNC_REPO = 'quickonlinetips/quickonlinetips';

// Suggested name for the private work-in-progress repo.
const QOT_SYNC_PRIVATE_DEFAULT = 'quickonlinetips/qot-dev';

// Files the site does not need: plugin page images (they go to WordPress.org's
// separate assets folder) and plugin screenshots. Theme screenshot.png is kept,
// since Appearance > Themes shows it.
const QOT_SYNC_SKIP = '#^(assets/|screenshot-\d+\.(png|jpe?g|gif|webp)$)#i';

/* ------------------------------------------------------------------ *
 * Settings: private repo and token
 * ------------------------------------------------------------------ */

/**
 * The GitHub token, if one is set. A QOT_SYNC_TOKEN constant in wp-config.php
 * wins over the one saved on the Sync page.
 *
 * @return string
 */
function qot_sync_token() {
	if ( defined( 'QOT_SYNC_TOKEN' ) && QOT_SYNC_TOKEN ) {
		return (string) QOT_SYNC_TOKEN;
	}
	return (string) get_option( 'qot_sync_token', '' );
}

/**
 * The private repo, as owner/name. Empty when none is set.
 *
 * @return string
 */
function qot_sync_private_repo() {
	return (string) get_option( 'qot_sync_private_repo', '' );
}

/**
 * The repos to read, public first. The private repo is read only with a token.
 *
 * @return string[]
 */
function qot_sync_repos() {
	$repos   = array( QOT_SYNC_REPO );
	$private = qot_sync_private_repo();
	if ( $private && qot_sync_token() && QOT_SYNC_REPO !== $private ) {
		$repos[] = $private;
	}
	return $repos;
}

/**
 * Headers for a request to GitHub, with the token when there is one.
 *
 * @param array $extra More headers.
 * @return array
 */
function qot_sync_headers( $extra = array() ) {
	$headers = array_merge( array( 'User-Agent' => 'qot-github-sync' ), $extra );
	$token   = qot_sync_token();
	if ( $token ) {
		$headers['Authorization'] = 'Bearer ' . $token;
	}
	return $headers;
}

/* ------------------------------------------------------------------ *
 * Talking to GitHub
 * ------------------------------------------------------------------ */

/**
 * Call the GitHub API (only for the latest commit and the file list; file
 * contents come from raw.githubusercontent.com, which has no hourly limit).
 * Without a token GitHub allows 60 calls an hour; with one, 5,000.
 *
 * @param string $path Path after /repos/owner/repo/.
 * @param string $repo owner/name.
 * @return array|WP_Error Decoded JSON.
 */
function qot_sync_github( $path, $repo = QOT_SYNC_REPO ) {
	$response = wp_remote_get(
		'https://api.github.com/repos/' . $repo . '/' . $path,
		array(
			'timeout' => 30,
			'headers' => qot_sync_headers( array( 'Accept' => 'application/vnd.github+json' ) ),
		)
	);
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'qot_sync', 'Could not reach GitHub: ' . $response->get_error_message() . ' In Playground, check that network access is switched on.' );
	}

	$code = wp_remote_retrieve_response_code( $response );
	$body = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( 401 === $code ) {
		return new WP_Error( 'qot_sync', 'GitHub did not accept the token (it may have expired). Paste a new one under "Private repo" below.' );
	}
	if ( 403 === $code || 429 === $code ) {
		return new WP_Error( 'qot_sync', 'GitHub says too many requests from this connection for now. Wait a few minutes and try again' . ( qot_sync_token() ? '.' : ', or add a GitHub token below to raise the limit.' ) );
	}
	if ( 404 === $code || 422 === $code ) {
		return new WP_Error( 'qot_sync', QOT_SYNC_REPO === $repo ? 'GitHub could not find that branch. Check the Branch box.' : 'GitHub could not find ' . $repo . ' or that branch. Check the repo name, the Branch box, and that the token can read this repo.' );
	}
	if ( 200 !== $code || ! is_array( $body ) ) {
		return new WP_Error( 'qot_sync', 'GitHub answered with an error (' . $code . '). Try again in a minute.' );
	}
	return $body;
}

/**
 * Download one file from a repo at an exact commit.
 *
 * @param string $sha  Commit.
 * @param string $path File path in the repo.
 * @param string $repo owner/name.
 * @return string|WP_Error File contents.
 */
function qot_sync_raw( $sha, $path, $repo = QOT_SYNC_REPO ) {
	$response = wp_remote_get(
		qot_sync_raw_url( $sha, $path, $repo ),
		array(
			'timeout' => 30,
			'headers' => qot_sync_headers(),
		)
	);
	if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
		return wp_remote_retrieve_body( $response );
	}

	// If that address can't be reached, ask the GitHub API for the file instead.
	$file = qot_sync_github( 'contents/' . implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) ) . '?ref=' . $sha, $repo );
	if ( is_wp_error( $file ) ) {
		return new WP_Error( 'qot_sync', 'Could not download ' . $path . '. ' . $file->get_error_message() );
	}
	if ( isset( $file['encoding'], $file['content'] ) && 'base64' === $file['encoding'] ) {
		return base64_decode( $file['content'] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- GitHub sends file contents in base64.
	}
	return new WP_Error( 'qot_sync', 'Could not download ' . $path . '.' );
}

/**
 * Address of a file in a repo at an exact commit.
 *
 * @param string $sha  Commit.
 * @param string $path File path in the repo.
 * @param string $repo owner/name.
 * @return string
 */
function qot_sync_raw_url( $sha, $path, $repo = QOT_SYNC_REPO ) {
	return 'https://raw.githubusercontent.com/' . $repo . '/' . $sha . '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) );
}

/**
 * Address the browser can load an image from. Public repo images load straight
 * from GitHub; private ones go through this site, which adds the token.
 *
 * @param array  $snapshot From qot_sync_snapshot().
 * @param string $path     File path in the repo.
 * @return string
 */
function qot_sync_image_url( $snapshot, $path ) {
	if ( QOT_SYNC_REPO === $snapshot['repo'] ) {
		return qot_sync_raw_url( $snapshot['sha'], $path );
	}
	return add_query_arg(
		array(
			'action' => 'qot_sync_image',
			'sha'    => $snapshot['sha'],
			'path'   => $path,
			'_wpnonce' => wp_create_nonce( 'qot_sync_image' ),
		),
		admin_url( 'admin-post.php' )
	);
}

// Serve an image from the private repo to the readme preview.
add_action(
	'admin_post_qot_sync_image',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'qot_sync_image' ) ) {
			wp_die( 'Not allowed.', '', array( 'response' => 403 ) );
		}
		$sha  = isset( $_GET['sha'] ) ? sanitize_text_field( wp_unslash( $_GET['sha'] ) ) : '';
		$path = isset( $_GET['path'] ) ? sanitize_text_field( wp_unslash( $_GET['path'] ) ) : '';
		$repo = qot_sync_private_repo();
		if ( ! $repo || ! preg_match( '/^[0-9a-f]{40}$/', $sha ) || ! preg_match( '#^[a-z0-9._/-]+\.(png|jpe?g|gif|webp)$#i', $path ) || false !== strpos( $path, '..' ) ) {
			wp_die( 'Unknown image.', '', array( 'response' => 404 ) );
		}
		$data = qot_sync_raw( $sha, $path, $repo );
		if ( is_wp_error( $data ) ) {
			wp_die( esc_html( $data->get_error_message() ), '', array( 'response' => 404 ) );
		}
		$types = array(
			'png'  => 'image/png',
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'gif'  => 'image/gif',
			'webp' => 'image/webp',
		);
		header( 'Content-Type: ' . $types[ strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) ] );
		header( 'Cache-Control: private, max-age=86400' );
		echo $data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Image bytes.
		exit;
	}
);

/**
 * The latest commit on a branch of one repo and every file in it.
 *
 * @param string $branch Branch name.
 * @param string $repo   owner/name.
 * @return array|WP_Error { repo, sha, message, files: path => blob hash }
 */
function qot_sync_snapshot( $branch, $repo = QOT_SYNC_REPO ) {
	static $cache = array();
	$key = $repo . '@' . $branch;
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}

	$commit = qot_sync_github( 'commits/' . rawurlencode( $branch ), $repo );
	if ( is_wp_error( $commit ) ) {
		$cache[ $key ] = $commit;
		return $commit;
	}
	$tree = qot_sync_github( 'git/trees/' . $commit['sha'] . '?recursive=1', $repo );
	if ( is_wp_error( $tree ) ) {
		$cache[ $key ] = $tree;
		return $tree;
	}

	$files = array();
	foreach ( (array) $tree['tree'] as $item ) {
		if ( 'blob' === $item['type'] ) {
			$files[ $item['path'] ] = $item['sha'];
		}
	}

	$cache[ $key ] = array(
		'repo'    => $repo,
		'sha'     => $commit['sha'],
		'message' => strtok( (string) $commit['commit']['message'], "\n" ),
		'files'   => $files,
	);

	// Remember which plugins have a readme, for the links on the Plugins screen.
	$with_readme = array();
	foreach ( array_keys( $files ) as $path ) {
		if ( preg_match( '#^plugins/([^/]+)/readme\.txt$#', $path, $m ) ) {
			$with_readme[] = $m[1];
		}
	}
	$saved          = get_option( 'qot_sync_readmes', array() );
	$saved          = is_array( $saved ) && ! isset( $saved[0] ) ? $saved : array();
	$saved[ $repo ] = $with_readme;
	update_option( 'qot_sync_readmes', array_intersect_key( $saved, array_flip( qot_sync_repos() ) ), false );

	return $cache[ $key ];
}

/**
 * Snapshots of every repo, public first.
 *
 * @param string $branch Branch name.
 * @return array<string, array|WP_Error> repo => snapshot or error.
 */
function qot_sync_snapshots( $branch ) {
	$out = array();
	foreach ( qot_sync_repos() as $repo ) {
		$out[ $repo ] = qot_sync_snapshot( $branch, $repo );
	}
	return $out;
}

/**
 * The snapshot that holds a folder, public repo first.
 *
 * @param string $prefix Such as plugins/qot-code-styler/.
 * @param string $branch Branch name.
 * @return array|WP_Error
 */
function qot_sync_locate( $prefix, $branch ) {
	$first_error = null;
	foreach ( qot_sync_snapshots( $branch ) as $snapshot ) {
		if ( is_wp_error( $snapshot ) ) {
			$first_error = $first_error ? $first_error : $snapshot;
			continue;
		}
		foreach ( array_keys( $snapshot['files'] ) as $path ) {
			if ( 0 === strpos( $path, $prefix ) ) {
				return $snapshot;
			}
		}
	}
	return $first_error ? $first_error : new WP_Error( 'qot_sync', 'There is no ' . $prefix . ' folder on the "' . $branch . '" branch.' );
}


/**
 * The plugins, themes and tools on GitHub.
 *
 * @param array $snapshot From qot_sync_snapshot().
 * @return array<string, string[]> { plugins: names, themes: names, tools: names }
 */
function qot_sync_items( $snapshot ) {
	$items = array(
		'plugins' => array(),
		'themes'  => array(),
		'tools'   => array(),
	);
	foreach ( array_keys( $snapshot['files'] ) as $path ) {
		if ( preg_match( '#^(plugins|themes|tools)/([^/]+)/#', $path, $m ) ) {
			$items[ $m[1] ][ $m[2] ] = $m[2];
		}
	}
	foreach ( $items as $kind => $names ) {
		sort( $names );
		$items[ $kind ] = $names;
	}
	return $items;
}

/**
 * Where an item lives on this site. Tools are plugins too.
 *
 * @param string $kind plugins, themes or tools.
 * @return string Folder.
 */
function qot_sync_base( $kind ) {
	return 'themes' === $kind ? get_theme_root() : WP_PLUGIN_DIR;
}

/* ------------------------------------------------------------------ *
 * Pulling a plugin or theme
 * ------------------------------------------------------------------ */

/**
 * Pull one plugin, theme or tool from GitHub and replace the copy on this site.
 *
 * Everything is downloaded into a new folder first. Only when every file has
 * arrived is the old folder swapped out, so a failed pull leaves the site as it was.
 * Saved settings are kept, because they live in the database, not the folder.
 *
 * @param string $kind   plugins, themes or tools.
 * @param string $name   Folder name, such as simple-feed-copyright.
 * @param string $branch Branch name.
 * @return string|WP_Error Success message.
 */
function qot_sync_run( $kind, $name, $branch ) {
	if ( ! in_array( $kind, array( 'plugins', 'themes', 'tools' ), true ) || ! preg_match( '/^[a-z0-9._-]+$/i', $name ) ) {
		return new WP_Error( 'qot_sync', 'Unknown plugin or theme.' );
	}

	$prefix   = $kind . '/' . $name . '/';
	$snapshot = qot_sync_locate( $prefix, $branch );
	if ( is_wp_error( $snapshot ) ) {
		return $snapshot;
	}

	$wanted = array();
	foreach ( array_keys( $snapshot['files'] ) as $path ) {
		if ( 0 === strpos( $path, $prefix ) ) {
			$relative = substr( $path, strlen( $prefix ) );
			if ( ! preg_match( QOT_SYNC_SKIP, $relative ) ) {
				$wanted[] = $relative;
			}
		}
	}
	if ( ! $wanted ) {
		return new WP_Error( 'qot_sync', 'There is no ' . $prefix . ' folder on the "' . $branch . '" branch.' );
	}

	$base   = qot_sync_base( $kind );
	$target = $base . '/' . $name;
	$fresh  = $base . '/.qot-sync-new-' . $name;
	$old    = $base . '/.qot-sync-old-' . $name;
	qot_sync_delete( $fresh );
	qot_sync_delete( $old );

	foreach ( $wanted as $relative ) {
		$contents = qot_sync_raw( $snapshot['sha'], $prefix . $relative, $snapshot['repo'] );
		if ( is_wp_error( $contents ) ) {
			qot_sync_delete( $fresh );
			return $contents;
		}
		$file = $fresh . '/' . $relative;
		wp_mkdir_p( dirname( $file ) );
		if ( false === file_put_contents( $file, $contents ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			qot_sync_delete( $fresh );
			return new WP_Error( 'qot_sync', 'Could not write ' . $relative . ' on this site.' );
		}
	}

	// Swap the new folder in.
	if ( is_dir( $target ) && ! rename( $target, $old ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
		qot_sync_delete( $fresh );
		return new WP_Error( 'qot_sync', 'Could not replace the old ' . $name . ' folder.' );
	}
	rename( $fresh, $target ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
	qot_sync_delete( $old );

	if ( function_exists( 'opcache_reset' ) ) {
		opcache_reset();
	}

	$done = sprintf( 'Pulled %d files of %s from the "%s" branch of %s. Latest change: "%s" (%s).', count( $wanted ), $name, $branch, $snapshot['repo'], $snapshot['message'], substr( $snapshot['sha'], 0, 7 ) );

	// Plugins and tools: switch on if not already. Themes are left for you to activate.
	if ( 'themes' !== $kind ) {
		$main = qot_sync_main_file( $name );
		if ( ! $main ) {
			return new WP_Error( 'qot_sync', $done . ' But no main plugin file was found, so it was not activated.' );
		}
		if ( ! is_plugin_active( $main ) ) {
			$result = activate_plugin( $main );
			if ( is_wp_error( $result ) ) {
				return new WP_Error( 'qot_sync', $done . ' But it could not be activated: ' . $result->get_error_message() );
			}
			$done .= ' Activated.';
		}
	}

	return $done;
}

/**
 * The plugin's main file, such as simple-feed-copyright/simplefeedcopyright.php.
 *
 * @param string $name Plugin folder name.
 * @return string Empty if none was found.
 */
function qot_sync_main_file( $name ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	wp_clean_plugins_cache( false );
	foreach ( array_keys( get_plugins( '/' . $name ) ) as $file ) {
		return $name . '/' . $file;
	}
	return '';
}

/**
 * Delete a folder and everything in it.
 *
 * @param string $dir Folder.
 */
function qot_sync_delete( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return;
	}
	$items = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $items as $item ) {
		$item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/* ------------------------------------------------------------------ *
 * Is an update available?
 * ------------------------------------------------------------------ */

/**
 * Compare the copy on this site with GitHub, file by file.
 *
 * GitHub's file list already carries a fingerprint (the git "blob" hash) of
 * every file, so this needs no extra requests to GitHub. Any file changed,
 * added or removed on GitHub counts as an update, even if the version number
 * was not raised.
 *
 * @param string $kind     plugins, themes or tools.
 * @param string $name     Folder name.
 * @param array  $snapshot From qot_sync_snapshot().
 * @return bool True when GitHub has something newer.
 */
function qot_sync_has_update( $kind, $name, $snapshot ) {
	$prefix = $kind . '/' . $name . '/';
	$local  = qot_sync_base( $kind ) . '/' . $name;

	$remote = array();
	foreach ( $snapshot['files'] as $path => $hash ) {
		if ( 0 === strpos( $path, $prefix ) ) {
			$relative = substr( $path, strlen( $prefix ) );
			if ( ! preg_match( QOT_SYNC_SKIP, $relative ) ) {
				$remote[ $relative ] = $hash;
			}
		}
	}

	$mine  = array();
	$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $local, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $files as $file ) {
		if ( ! $file->isFile() ) {
			continue;
		}
		$relative = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $local ) + 1 ) );
		if ( preg_match( QOT_SYNC_SKIP, $relative ) ) {
			continue;
		}
		$contents          = (string) file_get_contents( $file->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$mine[ $relative ] = sha1( 'blob ' . strlen( $contents ) . "\0" . $contents );
	}

	ksort( $remote );
	ksort( $mine );
	return $remote !== $mine;
}

/**
 * The version number on GitHub, from the plugin's main file or the theme's
 * style.css. Remembered per commit, so each is downloaded only once.
 *
 * @param string $kind     plugins, themes or tools.
 * @param string $name     Folder name.
 * @param string $main     Main plugin file on this site, such as name/name.php.
 * @param array  $snapshot From qot_sync_snapshot().
 * @return string Empty if it couldn't be read.
 */
function qot_sync_remote_version( $kind, $name, $main, $snapshot ) {
	$file = $kind . '/' . $name . '/' . ( 'themes' === $kind ? 'style.css' : basename( $main ) );
	if ( ! isset( $snapshot['files'][ $file ] ) ) {
		return '';
	}

	$key      = 'qot_sync_versions_' . substr( $snapshot['sha'], 0, 12 );
	$versions = get_transient( $key );
	$versions = is_array( $versions ) ? $versions : array();
	if ( ! isset( $versions[ $file ] ) ) {
		$contents          = qot_sync_raw( $snapshot['sha'], $file, $snapshot['repo'] );
		$versions[ $file ] = ( ! is_wp_error( $contents ) && preg_match( '/^[ \t\/*#@]*Version:\s*(\S+)/mi', $contents, $m ) ) ? $m[1] : '';
		set_transient( $key, $versions, DAY_IN_SECONDS );
	}
	return $versions[ $file ];
}

/* ------------------------------------------------------------------ *
 * Admin pages
 * ------------------------------------------------------------------ */

add_action(
	'admin_menu',
	function () {
		add_management_page( 'QOT GitHub Sync', 'QOT GitHub Sync', 'manage_options', 'qot-github-sync', 'qot_sync_page' );
		add_management_page( 'QOT Readme Preview', 'QOT Readme Preview', 'manage_options', 'qot-readme-preview', 'qot_readme_page' );
	}
);

/**
 * Link to a plugin's readme preview.
 *
 * @param string $name Plugin folder.
 * @return string
 */
function qot_readme_url( $name ) {
	return add_query_arg(
		array(
			'page'   => 'qot-readme-preview',
			'plugin' => $name,
		),
		admin_url( 'tools.php' )
	);
}

/**
 * Plugins with a readme on GitHub, from the last time the repos were read.
 *
 * @return string[]
 */
function qot_sync_readme_plugins() {
	$saved = get_option( 'qot_sync_readmes', array() );
	if ( ! is_array( $saved ) ) {
		return array();
	}
	if ( isset( $saved[0] ) ) { // Saved by version 1.3 as one plain list.
		return $saved;
	}
	return $saved ? array_merge( ...array_values( $saved ) ) : array();
}

// A "Readme preview" link under each QOT plugin on the Plugins screen.
add_filter(
	'plugin_row_meta',
	function ( $links, $file ) {
		$folder = dirname( $file );
		if ( current_user_can( 'manage_options' ) && in_array( $folder, qot_sync_readme_plugins(), true ) ) {
			$links[] = '<a href="' . esc_url( qot_readme_url( $folder ) ) . '">Readme preview</a>';
		}
		return $links;
	},
	10,
	2
);

/**
 * What we are doing with each work-in-progress item on this site.
 *
 * @return array<string, string> "kind/name" => working or ready.
 */
function qot_sync_marks() {
	$marks = get_option( 'qot_sync_marks', array() );
	return is_array( $marks ) ? $marks : array();
}

/**
 * One row of the Sync page.
 *
 * @param string $kind     plugins, themes or tools.
 * @param string $name     Folder name.
 * @param array  $snapshot Snapshot that holds it.
 * @param string $mark     For private items: '', working or ready. Null for released items.
 * @return bool True when GitHub has an update for it.
 */
function qot_sync_row( $kind, $name, $snapshot, $mark = null ) {
	$installed = is_dir( qot_sync_base( $kind ) . '/' . $name );
	$title     = $name;
	$state     = 'Not on this site';
	$version   = '';
	$main      = '';
	if ( $installed && 'themes' === $kind ) {
		$theme   = wp_get_theme( $name );
		$title   = $theme->exists() ? $theme->get( 'Name' ) : $name;
		$version = (string) $theme->get( 'Version' );
		$state   = 'Version ' . $version . ( get_stylesheet() === $name ? ', active' : '' );
	} elseif ( $installed ) {
		$main = qot_sync_main_file( $name );
		if ( $main ) {
			$data    = get_plugin_data( WP_PLUGIN_DIR . '/' . $main, false, false );
			$title   = $data['Name'];
			$version = (string) $data['Version'];
			$state   = 'Version ' . $version . ( is_plugin_active( $main ) ? ', active' : ', inactive' );
		}
	}
	$update     = $installed && qot_sync_has_update( $kind, $name, $snapshot );
	$latest     = ( $update && ( $main || 'themes' === $kind ) ) ? qot_sync_remote_version( $kind, $name, $main, $snapshot ) : '';
	$has_readme = 'plugins' === $kind && isset( $snapshot['files'][ 'plugins/' . $name . '/readme.txt' ] );
	$key        = $kind . '/' . $name;
	?>
	<tr<?php echo $update ? ' class="qot-sync-update"' : ''; ?>>
		<?php if ( null !== $mark ) : ?>
			<td class="qot-sync-mark">
				<button type="submit" class="qot-sync-heart<?php echo 'working' === $mark ? ' is-on' : ''; ?>" name="qot_sync_mark" value="<?php echo esc_attr( 'working|' . $key ); ?>" title="<?php echo esc_attr( 'working' === $mark ? 'Working on this. Click to stop.' : 'Mark as working on this' ); ?>" aria-pressed="<?php echo 'working' === $mark ? 'true' : 'false'; ?>"><span class="dashicons dashicons-heart"></span><span class="screen-reader-text">Working on this</span></button>
			</td>
		<?php endif; ?>
		<td class="qot-sync-name"><strong><?php echo esc_html( $title ); ?></strong><br><code><?php echo esc_html( $key ); ?></code></td>
		<td class="qot-sync-state">
			<?php echo esc_html( $state ); ?>
			<?php if ( $update ) : ?>
				<br><span class="qot-sync-badge"><?php echo esc_html( ( $latest && $latest !== $version ) ? 'Update available: version ' . $latest : 'Update available: newer changes' ); ?></span>
			<?php elseif ( $installed ) : ?>
				<br><span class="qot-sync-ok">Up to date</span>
			<?php endif; ?>
		</td>
		<?php if ( null !== $mark ) : ?>
			<td class="qot-sync-ready-cell">
				<button type="submit" class="qot-sync-ready<?php echo 'ready' === $mark ? ' is-on' : ''; ?>" name="qot_sync_mark" value="<?php echo esc_attr( 'ready|' . $key ); ?>" aria-pressed="<?php echo 'ready' === $mark ? 'true' : 'false'; ?>"><span class="dashicons dashicons-<?php echo 'ready' === $mark ? 'yes-alt' : 'marker'; ?>"></span> Ready for release</button>
			</td>
		<?php endif; ?>
		<td class="qot-sync-actions">
			<?php if ( $has_readme ) : ?>
				<a class="button" href="<?php echo esc_url( qot_readme_url( $name ) ); ?>">Readme</a>
			<?php endif; ?>
			<button type="submit" class="button<?php echo ( $update || ! $installed ) ? ' button-primary' : ''; ?>" name="qot_sync_pull" value="<?php echo esc_attr( $kind . '|' . $name ); ?>">
				<?php echo esc_html( $installed ? ( $update ? 'Update' : 'Pull again' ) : 'Install from GitHub' ); ?>
			</button>
		</td>
	</tr>
	<?php
	return $update;
}

/**
 * Tools > QOT GitHub Sync: a Pull button for each plugin and theme on GitHub.
 */
function qot_sync_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/plugin.php';

	$branch = get_option( 'qot_sync_branch', 'main' );
	$notice = null;

	// Private repo and token.
	if ( isset( $_POST['qot_sync_save_private'] ) && check_admin_referer( 'qot_sync_private' ) ) {
		$repo = isset( $_POST['qot_sync_private_repo'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['qot_sync_private_repo'] ) ), " /\t" ) : '';
		if ( '' !== $repo && ! preg_match( '#^[a-z0-9_.-]+/[a-z0-9_.-]+$#i', $repo ) ) {
			$notice = array( 'error', 'Write the private repo as owner/name, for example ' . QOT_SYNC_PRIVATE_DEFAULT . '.' );
		} else {
			update_option( 'qot_sync_private_repo', $repo, false );
			$token = isset( $_POST['qot_sync_token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['qot_sync_token'] ) ) ) : '';
			if ( ! empty( $_POST['qot_sync_forget_token'] ) ) {
				delete_option( 'qot_sync_token' );
			} elseif ( '' !== $token ) {
				update_option( 'qot_sync_token', $token, false );
			}
			delete_option( 'qot_sync_readmes' );
			$notice = array( 'success', 'Private repo settings saved.' );
		}
	}

	if ( isset( $_POST['qot_sync_branch'] ) && check_admin_referer( 'qot_sync' ) ) {
		$branch = sanitize_text_field( wp_unslash( $_POST['qot_sync_branch'] ) );
		$branch = '' !== $branch ? $branch : 'main';
		update_option( 'qot_sync_branch', $branch, false );

		// Heart or Ready pressed: "working|kind/name" or "ready|kind/name". Pressing it again clears it.
		$mark = isset( $_POST['qot_sync_mark'] ) ? explode( '|', sanitize_text_field( wp_unslash( $_POST['qot_sync_mark'] ) ), 2 ) : array();
		if ( 2 === count( $mark ) && in_array( $mark[0], array( 'working', 'ready' ), true ) && preg_match( '#^(plugins|themes|tools)/[a-z0-9._-]+$#i', $mark[1] ) ) {
			$marks = qot_sync_marks();
			if ( isset( $marks[ $mark[1] ] ) && $marks[ $mark[1] ] === $mark[0] ) {
				unset( $marks[ $mark[1] ] );
			} else {
				$marks[ $mark[1] ] = $mark[0];
			}
			update_option( 'qot_sync_marks', $marks, false );
		}

		// The button pressed says what to pull, as "kind|name".
		$pull = isset( $_POST['qot_sync_pull'] ) ? explode( '|', sanitize_text_field( wp_unslash( $_POST['qot_sync_pull'] ) ), 2 ) : array();
		if ( 2 === count( $pull ) ) {
			$result = qot_sync_run( $pull[0], $pull[1], $branch );
			$notice = is_wp_error( $result ) ? array( 'error', $result->get_error_message() ) : array( 'success', $result );
		}
	}

	$snapshots = qot_sync_snapshots( $branch );
	$labels    = array(
		'plugins' => 'Plugins',
		'themes'  => 'Themes',
		'tools'   => 'Tools',
	);

	// Released items (public repo), by kind.
	$released = array(
		'plugins' => array(),
		'themes'  => array(),
		'tools'   => array(),
	);
	// Work in progress (private repo), grouped by what we are doing with it.
	$marks    = qot_sync_marks();
	$progress = array(
		'working' => array(),
		'ready'   => array(),
		''        => array(),
	);
	$seen     = array();
	foreach ( $snapshots as $snap ) {
		if ( is_wp_error( $snap ) ) {
			continue;
		}
		$public = QOT_SYNC_REPO === $snap['repo'];
		foreach ( qot_sync_items( $snap ) as $kind => $names ) {
			foreach ( $names as $name ) {
				$key = $kind . '/' . $name;
				if ( isset( $seen[ $key ] ) ) {
					continue; // Already listed from the public repo.
				}
				$seen[ $key ] = true;
				if ( $public ) {
					$released[ $kind ][ $name ] = $snap;
				} else {
					$mark                        = isset( $marks[ $key ] ) ? $marks[ $key ] : '';
					$progress[ $mark ][ $key ] = array( $kind, $name, $snap );
				}
			}
		}
	}
	foreach ( $progress as $group => $list ) {
		ksort( $list );
		$progress[ $group ] = $list;
	}
	$groups = array(
		'working' => array( 'Working on', 'The ones we are working on now. Click the heart on any row to add it here, and again to take it off.' ),
		'ready'   => array( 'Ready for release', 'Done and waiting to go to WordPress.org. When one is released, move its folder to the public repo.' ),
		''        => array( 'Other work in progress', '' ),
	);

	$private     = qot_sync_private_repo();
	$token       = qot_sync_token();
	$token_const = defined( 'QOT_SYNC_TOKEN' ) && QOT_SYNC_TOKEN;
	?>
	<div class="wrap">
		<h1>QOT GitHub Sync</h1>
		<p>Pull the latest version of a plugin or theme straight from GitHub. It replaces the copy on this site and keeps your settings. For test sites only.</p>

		<?php if ( $notice ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notice[0] ); ?>"><p><?php echo esc_html( $notice[1] ); ?></p></div>
		<?php endif; ?>

		<style>
			.qot-sync-badge { display:inline-block; margin-top:4px; padding:1px 8px; border-radius:3px; background:#fcf0e1; color:#8a4b00; font-weight:600; }
			.qot-sync-ok { color:#00703c; }
			.qot-sync-update td:first-child { box-shadow:inset 3px 0 0 #dba617; }
			.qot-sync-table { max-width:960px; table-layout:fixed; }
			.qot-sync-table td { vertical-align:middle; }
			.qot-sync-name { width:auto; overflow-wrap:anywhere; }
			.qot-sync-state { width:26%; }
			.qot-sync-ready-cell { width:160px; }
			.qot-sync-actions { width:230px; text-align:right; white-space:nowrap; }
			.qot-sync-section { margin:28px 0 4px; padding:10px 14px; border-radius:4px; font-size:1.3em; }
			.qot-sync-section small { display:block; margin-top:3px; font-size:13px; font-weight:400; color:#50575e; }
			.qot-sync-released { background:#edfaef; }
			.qot-sync-progress { background:#f5f0fc; }
			.qot-sync-group { margin:16px 0 6px; font-size:1.05em; }
			.qot-sync-group .count { color:#646970; font-weight:400; }
			.qot-sync-hint { margin:0 0 8px; color:#646970; }
			.qot-sync-mark { width:34px; padding-right:0 !important; }
			.qot-sync-heart { border:0; background:none; padding:4px; cursor:pointer; color:#c3c4c7; border-radius:50%; }
			.qot-sync-heart:hover { color:#d63638; background:#fcf0f1; }
			.qot-sync-heart.is-on { color:#d63638; }
			.qot-sync-ready { border:1px solid #c3c4c7; background:#fff; border-radius:4px; padding:3px 9px; cursor:pointer; color:#50575e; white-space:nowrap; }
			.qot-sync-ready .dashicons { font-size:17px; width:17px; height:17px; vertical-align:-4px; }
			.qot-sync-ready:hover { border-color:#00a32a; color:#00703c; }
			.qot-sync-ready.is-on { background:#edfaef; border-color:#00a32a; color:#00703c; font-weight:600; }
		</style>

		<form method="post">
			<?php wp_nonce_field( 'qot_sync' ); ?>
			<p>
				<label for="qot-branch"><strong>Branch</strong></label>
				<input type="text" id="qot-branch" name="qot_sync_branch" value="<?php echo esc_attr( $branch ); ?>" class="regular-text" style="width:200px" />
				<span class="description">Usually <code>main</code>. Used for both repos.</span>
			</p>

			<?php
			$ok = false;
			foreach ( $snapshots as $repo => $snap ) :
				if ( is_wp_error( $snap ) ) :
					?>
					<div class="notice notice-error inline"><p><strong><?php echo esc_html( $repo ); ?>:</strong> <?php echo esc_html( $snap->get_error_message() ); ?></p></div>
				<?php else : $ok = true; ?>
					<p class="description">Latest change in <a href="<?php echo esc_url( 'https://github.com/' . $repo ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $repo ); ?></a>: <strong><?php echo esc_html( $snap['message'] ); ?></strong> (<?php echo esc_html( substr( $snap['sha'], 0, 7 ) ); ?>)</p>
					<?php
				endif;
			endforeach;
			?>

			<?php if ( ! $ok ) : ?>
				<p><button type="submit" class="button">Try again</button></p>
			<?php else : ?>
				<?php $updates = 0; ?>

				<?php if ( array_filter( $progress ) ) : ?>
					<h2 class="qot-sync-section qot-sync-progress">Work in progress <small>From the private repo <?php echo esc_html( $private ); ?>. Only you can see these.</small></h2>
					<?php foreach ( $groups as $group => $info ) : ?>
						<?php
						$list = $progress[ $group ];
						if ( ! $list && '' === $group ) {
							continue;
						}
						?>
						<h3 class="qot-sync-group"><?php echo esc_html( $info[0] ); ?> <span class="count">(<?php echo (int) count( $list ); ?>)</span></h3>
						<?php if ( $info[1] ) : ?>
							<p class="qot-sync-hint"><?php echo esc_html( $info[1] ); ?></p>
						<?php endif; ?>
						<?php if ( $list ) : ?>
							<table class="widefat striped qot-sync-table"><tbody>
							<?php
							foreach ( $list as $item ) {
								if ( qot_sync_row( $item[0], $item[1], $item[2], $group ) ) {
									++$updates;
								}
							}
							?>
							</tbody></table>
						<?php endif; ?>
					<?php endforeach; ?>
				<?php endif; ?>

				<h2 class="qot-sync-section qot-sync-released">Released <small>From the public repo <?php echo esc_html( QOT_SYNC_REPO ); ?>: live on WordPress.org, plus our tools.</small></h2>
				<?php foreach ( $released as $kind => $list ) : ?>
					<?php
					if ( ! $list ) {
						continue;
					}
					?>
					<h3 class="qot-sync-group"><?php echo esc_html( $labels[ $kind ] ); ?> <span class="count">(<?php echo (int) count( $list ); ?>)</span></h3>
					<table class="widefat striped qot-sync-table"><tbody>
					<?php
					foreach ( $list as $name => $snap ) {
						if ( qot_sync_row( $kind, $name, $snap ) ) {
							++$updates;
						}
					}
					?>
					</tbody></table>
				<?php endforeach; ?>

				<p style="margin-top:16px"><strong><?php echo esc_html( $updates ? $updates . ( 1 === $updates ? ' update' : ' updates' ) . ' available.' : 'Everything on this site matches GitHub.' ); ?></strong></p>
				<p class="description"><strong>Update available</strong> means at least one file differs from GitHub, even if the version number is the same. Plugins are activated after pulling. Themes are not: activate them in Appearance &gt; Themes. Plugin banners, icons and screenshots are skipped, since the site doesn't need them. <strong>Readme</strong> shows how a plugin's page will look on WordPress.org. The heart and <strong>Ready for release</strong> marks are saved on this site only.</p>
			<?php endif; ?>
		</form>

		<h2 style="margin-top:32px">Private repo</h2>
		<form method="post" style="max-width:860px">
			<?php wp_nonce_field( 'qot_sync_private' ); ?>
			<p>Plugins and themes still in progress live in a private GitHub repo, so nobody else can see them. To read it, this site needs a GitHub token. A token also lifts GitHub's limit from 60 to 5,000 reads an hour.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="qot-private-repo">Private repo</label></th>
					<td>
						<input type="text" id="qot-private-repo" name="qot_sync_private_repo" value="<?php echo esc_attr( $private ); ?>" placeholder="<?php echo esc_attr( QOT_SYNC_PRIVATE_DEFAULT ); ?>" class="regular-text" />
						<p class="description">As owner/name. Leave empty to use only the public repo.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="qot-token">GitHub token</label></th>
					<td>
						<?php if ( $token_const ) : ?>
							<p>Set in wp-config.php (<code>QOT_SYNC_TOKEN</code>).</p>
						<?php else : ?>
							<input type="password" id="qot-token" name="qot_sync_token" value="" autocomplete="new-password" class="regular-text" placeholder="<?php echo esc_attr( $token ? 'Saved, ends in ' . substr( $token, -4 ) . '. Paste a new one to replace it.' : 'github_pat_...' ); ?>" />
							<?php if ( $token ) : ?>
								<br><label><input type="checkbox" name="qot_sync_forget_token" value="1" /> Remove the saved token</label>
							<?php endif; ?>
							<p class="description">On GitHub: Settings &gt; Developer settings &gt; Personal access tokens &gt; <strong>Fine-grained tokens</strong> &gt; Generate new token. Repository access: <strong>Only select repositories</strong>, pick the private repo. Permissions: <strong>Contents: Read-only</strong>. Nothing else is needed. The token is saved on this site only and never shown again.</p>
						<?php endif; ?>
					</td>
				</tr>
			</table>
			<p><button type="submit" class="button button-primary" name="qot_sync_save_private" value="1">Save private repo settings</button></p>
		</form>
	</div>
	<?php
}

/* ------------------------------------------------------------------ *
 * Readme preview
 * ------------------------------------------------------------------ */

/**
 * Split a readme.txt into its parts, the way WordPress.org reads it.
 *
 * @param string $raw Readme text.
 * @return array { name, fields, short, sections: title => { intro, items: [ [title, body] ] } }
 */
function qot_readme_parse( $raw ) {
	$raw   = str_replace( array( "\r\n", "\r" ), "\n", $raw );
	$out   = array(
		'name'     => '',
		'fields'   => array(),
		'short'    => '',
		'sections' => array(),
	);
	$first = preg_split( '/^==\s*[^=]/m', $raw, 2 ); // Everything before the first == Section ==.
	$head  = $first[0];

	if ( preg_match( '/^===\s*(.+?)\s*===/m', $head, $m ) ) {
		$out['name'] = $m[1];
		$head        = substr( $head, strpos( $head, $m[0] ) + strlen( $m[0] ) );
	}
	$short = array();
	foreach ( explode( "\n", trim( $head ) ) as $line ) {
		if ( preg_match( '/^([A-Za-z ]+):\s*(.+)$/', $line, $m ) && ! $short ) {
			$out['fields'][ trim( $m[1] ) ] = trim( $m[2] );
		} elseif ( '' !== trim( $line ) ) {
			$short[] = trim( $line );
		}
	}
	$out['short'] = implode( ' ', $short );

	if ( preg_match_all( '/^==\s*([^=\n]+?)\s*==\s*$\n(.*?)(?=^==\s*[^=\n]|\z)/ms', $raw, $all, PREG_SET_ORDER ) ) {
		foreach ( $all as $s ) {
			$parts = preg_split( '/^=\s*(.+?)\s*=\s*$/m', $s[2], -1, PREG_SPLIT_DELIM_CAPTURE );
			$items = array();
			for ( $i = 1; $i + 1 < count( $parts ); $i += 2 ) {
				$items[] = array( $parts[ $i ], $parts[ $i + 1 ] );
			}
			$out['sections'][ $s[1] ] = array(
				'intro' => $parts[0],
				'items' => $items,
			);
		}
	}
	return $out;
}

/**
 * Turn readme Markdown into HTML: paragraphs, lists, **bold**, *italic*,
 * `code`, [links](url) and bare web addresses, as WordPress.org does.
 *
 * @param string $text Markdown.
 * @return string HTML.
 */
function qot_readme_md( $text ) {
	$html  = '';
	$list  = '';   // ul or ol while inside a list.
	$para  = array();
	$flush = function () use ( &$para, &$html ) {
		if ( $para ) {
			$html .= '<p>' . qot_readme_inline( implode( ' ', $para ) ) . "</p>\n";
			$para  = array();
		}
	};

	foreach ( explode( "\n", str_replace( "\r", '', trim( $text, "\n" ) ) ) as $line ) {
		if ( preg_match( '/^\s*(\*|-|\d+\.)\s+(.*)$/', $line, $m ) ) {
			$flush();
			$type = ctype_digit( rtrim( $m[1], '.' ) ) ? 'ol' : 'ul';
			if ( $list !== $type ) {
				$html .= $list ? "</$list>\n" : '';
				$html .= "<$type>\n";
				$list  = $type;
			}
			$html .= '<li>' . qot_readme_inline( $m[2] ) . "</li>\n";
		} elseif ( '' === trim( $line ) ) {
			$flush();
			if ( $list ) {
				$html .= "</$list>\n";
				$list  = '';
			}
		} elseif ( $list && preg_match( '/^\s{2,}\S/', $line ) ) {
			// A wrapped list item: join it to the item above.
			$html = preg_replace( '#</li>\n$#', ' ' . qot_readme_inline( trim( $line ) ) . "</li>\n", $html );
		} else {
			if ( $list ) {
				$html .= "</$list>\n";
				$list  = '';
			}
			$para[] = trim( $line );
		}
	}
	$flush();
	if ( $list ) {
		$html .= "</$list>\n";
	}
	return $html;
}

/**
 * Inline Markdown for one line or paragraph.
 *
 * @param string $text Text.
 * @return string HTML.
 */
function qot_readme_inline( $text ) {
	$keep = array();
	$hold = function ( $html ) use ( &$keep ) {
		$keep[] = $html;
		return "\x01" . ( count( $keep ) - 1 ) . "\x02";
	};

	// `code` first, shown exactly as typed.
	$text = preg_replace_callback(
		'/`([^`]+)`/',
		function ( $m ) use ( $hold ) {
			return $hold( '<code>' . esc_html( $m[1] ) . '</code>' );
		},
		$text
	);
	// [text](url)
	$text = preg_replace_callback(
		'/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/',
		function ( $m ) use ( $hold ) {
			return $hold( '<a href="' . esc_url( $m[2] ) . '" target="_blank" rel="noopener">' . esc_html( $m[1] ) . '</a>' );
		},
		$text
	);
	// Bare web addresses, which WordPress.org turns into links.
	$text = preg_replace_callback(
		'#\bhttps?://[^\s<>"\x01\x02]+[^\s<>"\x01\x02.,;:!?)]#',
		function ( $m ) use ( $hold ) {
			return $hold( '<a href="' . esc_url( $m[0] ) . '" target="_blank" rel="noopener">' . esc_html( $m[0] ) . '</a>' );
		},
		$text
	);
	$text = preg_replace( '/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text );
	$text = preg_replace( '/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/s', '<em>$1</em>', $text );

	$text = preg_replace_callback(
		"/\x01(\d+)\x02/",
		function ( $m ) use ( $keep ) {
			return $keep[ (int) $m[1] ];
		},
		$text
	);
	return $text;
}

/**
 * Checks worth knowing before a release.
 *
 * @param array  $readme   Parsed readme.
 * @param int    $n_shots  Screenshot images found.
 * @param string $version  Version in the main plugin file.
 * @return array[] [ ok|bad, text ]
 */
function qot_readme_checks( $readme, $n_shots, $version ) {
	$out    = array();
	$fields = $readme['fields'];

	$n     = function_exists( 'mb_strlen' ) ? mb_strlen( $readme['short'] ) : strlen( $readme['short'] );
	$out[] = array( $n <= 150 ? 'ok' : 'bad', 'Short description: ' . $n . ' of 150 characters' . ( $n <= 150 ? '' : '. WordPress.org cuts off the rest.' ) );

	$tags  = array_filter( array_map( 'trim', explode( ',', isset( $fields['Tags'] ) ? $fields['Tags'] : '' ) ) );
	$out[] = array( count( $tags ) <= 5 ? 'ok' : 'bad', 'Tags: ' . count( $tags ) . ' of 5' . ( count( $tags ) <= 5 ? '' : '. Only the first 5 show.' ) );

	$caps  = isset( $readme['sections']['Screenshots'] ) ? preg_match_all( '/^\d+\.\s/m', $readme['sections']['Screenshots']['intro'] ) : 0;
	$out[] = array( $caps === $n_shots ? 'ok' : 'bad', 'Screenshots: ' . $n_shots . ' images, ' . $caps . ' captions' );

	$stable = isset( $fields['Stable tag'] ) ? $fields['Stable tag'] : '';
	if ( $version ) {
		$out[] = array( $stable === $version ? 'ok' : 'bad', $stable === $version ? 'Stable tag ' . $stable . ' matches the plugin file' : 'Stable tag ' . $stable . ' but the plugin file says ' . $version . '. The release will stop.' );
	}
	$logged = false;
	if ( isset( $readme['sections']['Changelog'] ) ) {
		foreach ( $readme['sections']['Changelog']['items'] as $item ) {
			$logged = $logged || trim( $item[0] ) === $stable;
		}
	}
	$out[] = array( $logged ? 'ok' : 'bad', $logged ? 'Changelog has version ' . $stable : 'No changelog entry for version ' . $stable );

	return $out;
}

/**
 * Tools > QOT Readme Preview.
 */
function qot_readme_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$branch = get_option( 'qot_sync_branch', 'main' );

	echo '<div class="wrap qot-rp">';
	$plugins = array(); // Plugin => snapshot that holds it, public repo first.
	$errors  = array();
	foreach ( qot_sync_snapshots( $branch ) as $repo => $snap ) {
		if ( is_wp_error( $snap ) ) {
			$errors[] = $repo . ': ' . $snap->get_error_message();
			continue;
		}
		foreach ( array_keys( $snap['files'] ) as $path ) {
			if ( preg_match( '#^plugins/([^/]+)/readme\.txt$#', $path, $m ) && ! isset( $plugins[ $m[1] ] ) ) {
				$plugins[ $m[1] ] = $snap;
			}
		}
	}
	if ( ! $plugins ) {
		echo '<h1>Readme preview</h1><div class="notice notice-error"><p>' . esc_html( $errors ? implode( ' ', $errors ) : 'No plugin on GitHub has a readme.txt.' ) . '</p></div></div>';
		return;
	}
	ksort( $plugins );
	$snapshot = reset( $plugins );
	$slug = isset( $_GET['plugin'] ) ? sanitize_file_name( wp_unslash( $_GET['plugin'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which readme to show.
	if ( ! isset( $plugins[ $slug ] ) ) {
		$slug = key( $plugins );
	}
	$snapshot = $plugins[ $slug ];

	echo '<style>' . qot_readme_css() . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed CSS.
	?>
	<div class="qot-rp-top">
		<h1>Readme preview</h1>
		<p>Each plugin's <code>readme.txt</code> laid out the way WordPress.org will show it, read fresh from GitHub (<?php echo esc_html( $snapshot['repo'] ); ?>, branch <code><?php echo esc_html( $branch ); ?></code>, latest change: <?php echo esc_html( $snapshot['message'] ); ?>). <a href="<?php echo esc_url( admin_url( 'tools.php?page=qot-github-sync' ) ); ?>">Back to QOT GitHub Sync</a></p>
		<nav class="qot-rp-tabs">
			<?php foreach ( array_keys( $plugins ) as $p ) : ?>
				<a href="<?php echo esc_url( qot_readme_url( $p ) ); ?>"<?php echo $p === $slug ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $p ); ?></a>
			<?php endforeach; ?>
		</nav>
	</div>
	<?php
	if ( $slug ) {
		qot_readme_render( $slug, $snapshot );
	}
	echo '</div>';
}

/**
 * One plugin, laid out like its WordPress.org page.
 *
 * @param string $slug     Plugin folder.
 * @param array  $snapshot From qot_sync_snapshot().
 */
function qot_readme_render( $slug, $snapshot ) {
	$dir = 'plugins/' . $slug . '/';
	$raw = qot_sync_raw( $snapshot['sha'], $dir . 'readme.txt', $snapshot['repo'] );
	if ( is_wp_error( $raw ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $raw->get_error_message() ) . '</p></div>';
		return;
	}
	$readme = qot_readme_parse( $raw );
	$sec    = $readme['sections'];
	$url    = function ( $file ) use ( $snapshot ) {
		return qot_sync_image_url( $snapshot, $file );
	};

	// Images: screenshots sit in the plugin folder or its assets folder.
	$shots  = array();
	$banner = '';
	$icon   = '';
	foreach ( array_keys( $snapshot['files'] ) as $path ) {
		if ( 0 !== strpos( $path, $dir ) ) {
			continue;
		}
		$rel = substr( $path, strlen( $dir ) );
		if ( preg_match( '#^(?:assets/)?screenshot-(\d+)\.(png|jpe?g|gif|webp)$#i', $rel, $m ) ) {
			$shots[ (int) $m[1] ] = $path;
		} elseif ( preg_match( '#^assets/banner-1544x500\.(png|jpe?g)$#', $rel ) || ( ! $banner && preg_match( '#^assets/banner-772x250\.(png|jpe?g)$#', $rel ) ) ) {
			$banner = $path;
		} elseif ( preg_match( '#^assets/icon-256x256\.(png|jpe?g)$#', $rel ) || ( ! $icon && preg_match( '#^assets/icon-128x128\.(png|jpe?g)$#', $rel ) ) ) {
			$icon = $path;
		}
	}
	ksort( $shots );
	$caps = array();
	if ( isset( $sec['Screenshots'] ) && preg_match_all( '/^\d+\.\s+(.*)$/m', $sec['Screenshots']['intro'], $mm ) ) {
		$caps = $mm[1];
	}

	// Version in the main plugin file, for the Stable tag check.
	$version = '';
	foreach ( array_keys( $snapshot['files'] ) as $path ) {
		if ( preg_match( '#^' . preg_quote( $dir, '#' ) . '[^/]+\.php$#', $path ) ) {
			$php = qot_sync_raw( $snapshot['sha'], $path, $snapshot['repo'] );
			if ( ! is_wp_error( $php ) && preg_match( '/^\s*\*?\s*Plugin Name:/mi', $php ) && preg_match( '/^\s*\*?\s*Version:\s*(\S+)/mi', $php, $vm ) ) {
				$version = $vm[1];
				break;
			}
		}
	}

	$nav   = array();
	$parts = array();
	$add   = function ( $id, $title, $body ) use ( &$nav, &$parts ) {
		$nav[]   = '<a href="#qot-rp-' . $id . '">' . esc_html( $title ) . '</a>';
		$parts[] = '<section id="qot-rp-' . $id . '" class="sec"><h2>' . esc_html( $title ) . '</h2>' . $body . '</section>';
	};

	if ( isset( $sec['Description'] ) ) {
		$body = qot_readme_md( $sec['Description']['intro'] );
		foreach ( $sec['Description']['items'] as $item ) {
			$body .= '<h3>' . esc_html( $item[0] ) . '</h3>' . qot_readme_md( $item[1] );
		}
		$add( 'description', 'Description', $body );
	}
	if ( $shots ) {
		$figs = '';
		$i    = 0;
		foreach ( $shots as $path ) {
			$cap   = isset( $caps[ $i ] ) ? qot_readme_md( $caps[ $i ] ) : '<p><em>No caption in readme.txt</em></p>';
			$figs .= '<figure><img src="' . esc_url( $url( $path ) ) . '" alt="Screenshot ' . ( $i + 1 ) . '" loading="lazy"><figcaption>' . $cap . '</figcaption></figure>';
			++$i;
		}
		$add( 'screenshots', 'Screenshots', '<div class="shots">' . $figs . '</div>' );
	}
	if ( isset( $sec['Installation'] ) ) {
		$add( 'installation', 'Installation', qot_readme_md( $sec['Installation']['intro'] ) );
	}
	if ( isset( $sec['Frequently Asked Questions'] ) ) {
		$s    = $sec['Frequently Asked Questions'];
		$body = qot_readme_md( $s['intro'] );
		foreach ( $s['items'] as $item ) {
			$body .= '<details><summary>' . esc_html( $item[0] ) . '</summary><div>' . qot_readme_md( $item[1] ) . '</div></details>';
		}
		$add( 'faq', 'FAQ', $body );
	}
	if ( isset( $sec['Changelog'] ) ) {
		$s    = $sec['Changelog'];
		$body = qot_readme_md( $s['intro'] );
		foreach ( $s['items'] as $item ) {
			$body .= '<h4>' . esc_html( $item[0] ) . '</h4>' . qot_readme_md( $item[1] );
		}
		$add( 'changelog', 'Changelog', $body );
	}
	if ( isset( $sec['Upgrade Notice'] ) ) {
		$notes = '';
		foreach ( $sec['Upgrade Notice']['items'] as $item ) {
			$notes .= '<h4>' . esc_html( $item[0] ) . '</h4>' . qot_readme_md( $item[1] );
		}
		$parts[] = '<aside class="upgrade"><p class="eyebrow">Upgrade notice</p><p class="hint">Not on the plugin page. WordPress shows this in people\'s dashboards next to the update.</p>' . $notes . '</aside>';
	}

	$f    = $readme['fields'];
	$meta = '';
	foreach ( array(
		'Version'            => 'Stable tag',
		'Requires WordPress' => 'Requires at least',
		'Tested up to'       => 'Tested up to',
		'Requires PHP'       => 'Requires PHP',
		'License'            => 'License',
	) as $label => $key ) {
		if ( ! empty( $f[ $key ] ) ) {
			$meta .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $f[ $key ] ) . '</dd></div>';
		}
	}
	$tags = '';
	foreach ( array_filter( array_map( 'trim', explode( ',', isset( $f['Tags'] ) ? $f['Tags'] : '' ) ) ) as $tag ) {
		$tags .= '<span>' . esc_html( $tag ) . '</span>';
	}
	$checks = '';
	foreach ( qot_readme_checks( $readme, count( $shots ), $version ) as $c ) {
		$checks .= '<li class="' . esc_attr( $c[0] ) . '">' . esc_html( $c[1] ) . '</li>';
	}
	$live = 'https://wordpress.org/plugins/' . $slug . '/';
	?>
	<article class="plugin">
		<?php if ( $banner ) : ?>
			<img class="banner" src="<?php echo esc_url( $url( $banner ) ); ?>" alt="">
		<?php endif; ?>
		<header class="title<?php echo $banner ? '' : ' no-banner'; ?>">
			<?php if ( $icon ) : ?>
				<img class="icon" src="<?php echo esc_url( $url( $icon ) ); ?>" width="96" height="96" alt="">
			<?php endif; ?>
			<div><h1><?php echo esc_html( $readme['name'] ); ?></h1><p class="by">By <span>QuickOnlineTips</span></p></div>
		</header>
		<p class="short"><?php echo esc_html( $readme['short'] ); ?></p>
		<div class="cols">
			<div class="main">
				<nav class="secnav"><?php echo implode( '', $nav ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts. ?></nav>
				<?php echo wp_kses_post( implode( '', $parts ) ); ?>
			</div>
			<aside class="side">
				<dl class="meta"><?php echo wp_kses_post( $meta ); ?></dl>
				<div class="tags"><p class="eyebrow">Tags</p><div><?php echo wp_kses_post( $tags ); ?></div></div>
				<div class="checks"><p class="eyebrow">Readme checks</p><ul><?php echo wp_kses_post( $checks ); ?></ul></div>
				<p class="live"><a href="<?php echo esc_url( $live ); ?>" target="_blank" rel="noopener">Current live page</a> (shows the last released version)</p>
				<p class="src"><a href="<?php echo esc_url( 'https://github.com/' . $snapshot['repo'] . '/blob/' . $snapshot['sha'] . '/' . $dir . 'readme.txt' ); ?>" target="_blank" rel="noopener"><code><?php echo esc_html( $dir . 'readme.txt' ); ?></code></a></p>
			</aside>
		</div>
	</article>
	<?php
}

/**
 * Styles for the preview, kept inside .qot-rp so the rest of the admin is untouched.
 *
 * @return string CSS.
 */
function qot_readme_css() {
	return '
.qot-rp { --fg:#1e1e1e; --muted:#50575e; --line:#dcdcde; --band:#f6f7f7; --chip:#f0f0f1; --link:#3858e9; --ok:#00703c; --bad:#b32d2e;
  max-width:1060px; color:var(--fg); font-size:16px; line-height:1.6; }
.qot-rp a { color:var(--link); }
.qot-rp img { max-width:100%; height:auto; display:block; }
.qot-rp-top { background:var(--band); border:1px solid var(--line); border-radius:4px; padding:14px 18px 0; margin:10px 0 24px; }
.qot-rp-top h1 { font-size:20px; margin:0 0 4px; padding:0; }
.qot-rp-top p { margin:0 0 12px; color:var(--muted); font-size:14px; }
.qot-rp-tabs { display:flex; gap:4px; overflow-x:auto; }
.qot-rp-tabs a { padding:8px 14px; color:var(--muted); text-decoration:none; border-bottom:3px solid transparent; white-space:nowrap; font-size:15px; }
.qot-rp-tabs a[aria-current] { color:var(--fg); border-bottom-color:var(--link); font-weight:600; }
.qot-rp .plugin { background:#fff; border:1px solid var(--line); border-radius:4px; padding:20px; }
.qot-rp .banner { width:100%; border-radius:4px; }
.qot-rp .title { display:flex; gap:18px; align-items:center; margin-top:-40px; padding-left:20px; position:relative; }
.qot-rp .title.no-banner { margin-top:0; padding-left:0; }
.qot-rp .icon { width:96px; height:96px; flex:none; border-radius:4px; }
.qot-rp .title h1 { margin:34px 0 0; padding:0; font-size:30px; line-height:1.2; font-weight:600; }
.qot-rp .title.no-banner h1 { margin-top:0; }
.qot-rp .by { margin:2px 0 0; color:var(--muted); font-size:14px; }
.qot-rp .by span { color:var(--link); }
.qot-rp .short { font-size:19px; margin:18px 0 8px; max-width:70ch; }
.qot-rp .cols { display:grid; grid-template-columns:minmax(0,1fr) 280px; gap:48px; margin-top:20px; align-items:start; }
.qot-rp .secnav { display:flex; flex-wrap:wrap; gap:6px 18px; padding:10px 0; border-block:1px solid var(--line); font-size:15px; }
.qot-rp .secnav a { text-decoration:none; }
.qot-rp .sec { padding-top:22px; scroll-margin-top:40px; }
.qot-rp .sec h2 { font-size:22px; margin:0 0 10px; }
.qot-rp .sec h3 { font-size:18px; margin:26px 0 6px; }
.qot-rp .sec h4 { font-size:16px; margin:20px 0 4px; }
.qot-rp .sec p, .qot-rp .sec li { font-size:16px; max-width:70ch; }
.qot-rp .sec ul { list-style:disc; padding-left:1.4em; margin-left:0; }
.qot-rp .sec ol { list-style:decimal; padding-left:1.4em; margin-left:0; }
.qot-rp .sec li { margin:4px 0; }
.qot-rp code { font-size:0.88em; background:var(--chip); padding:1px 5px; border-radius:3px; }
.qot-rp details { border:1px solid var(--line); border-radius:4px; margin:10px 0; }
.qot-rp summary { cursor:pointer; padding:12px 16px; font-weight:600; }
.qot-rp details > div { padding:0 16px 6px; }
.qot-rp .shots { display:grid; gap:28px; }
.qot-rp .shots figure { margin:0; display:grid; gap:8px; }
.qot-rp .shots img { border:1px solid var(--line); }
.qot-rp figcaption p { margin:0; color:var(--muted); font-size:15px; }
.qot-rp .upgrade { margin-top:32px; padding:14px 18px; background:var(--band); border:1px dashed var(--line); border-radius:4px; }
.qot-rp .upgrade h4 { margin:8px 0 2px; }
.qot-rp .hint { color:var(--muted); font-size:14px; }
.qot-rp .eyebrow { margin:0; font-size:12px; font-weight:600; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); }
.qot-rp .side { display:grid; gap:22px; font-size:15px; min-width:0; }
.qot-rp .meta { margin:0; }
.qot-rp .meta div { display:flex; justify-content:space-between; gap:12px; padding:9px 0; border-bottom:1px solid var(--line); }
.qot-rp .meta dt { color:var(--muted); }
.qot-rp .meta dd { margin:0; font-weight:600; text-align:right; }
.qot-rp .tags div { display:flex; flex-wrap:wrap; gap:6px; margin-top:8px; }
.qot-rp .tags span { background:var(--chip); border-radius:3px; padding:2px 8px; font-size:14px; }
.qot-rp .checks ul { list-style:none; padding:0; margin:8px 0 0; display:grid; gap:6px; }
.qot-rp .checks li { padding-left:22px; position:relative; margin:0; }
.qot-rp .checks li::before { position:absolute; left:0; font-weight:700; }
.qot-rp .checks li.ok::before { content:"\2713"; color:var(--ok); }
.qot-rp .checks li.bad { color:var(--bad); }
.qot-rp .checks li.bad::before { content:"!"; color:var(--bad); }
.qot-rp .live, .qot-rp .src { margin:0; }
.qot-rp .src code { font-size:13px; word-break:break-all; }
@media (max-width:900px) { .qot-rp .cols { grid-template-columns:1fr; gap:28px; } .qot-rp .title { margin-top:12px; padding-left:0; } .qot-rp .title h1 { margin-top:0; font-size:24px; } }
';
}
