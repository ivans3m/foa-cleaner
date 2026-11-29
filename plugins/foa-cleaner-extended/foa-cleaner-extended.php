<?php
/**
 * Plugin Name:       FoA Cleaner Extended
 * Plugin URI:        https://github.com/ivans3m/foa-cleaner
 * Description:       Optional GitHub companion plugin for the FoA Cleaner block theme. Adds native Markdown (.md) media uploads, the CV / Resume block template and styles, and the cv-md/1.1 Markdown CV Page Builder with zero Jetpack dependency.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      8.0
 * Author:            Ivan Diuldia
 * Author URI:        https://ivan.diuldia.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       foa-cleaner-extended
 *
 * @package FoA_Cleaner_Extended
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FOA_CLEANER_EXT_VERSION', '1.0.0' );
define( 'FOA_CLEANER_EXT_FILE', __FILE__ );
define( 'FOA_CLEANER_EXT_DIR', plugin_dir_path( __FILE__ ) );
define( 'FOA_CLEANER_EXT_URL', plugin_dir_url( __FILE__ ) );

/**
 * Return a cache-busting version string for a plugin-relative asset.
 *
 * @since 1.0.0
 *
 * @param string $relative_path Path relative to the plugin directory.
 * @return string File modification timestamp or plugin version fallback.
 */
function foa_cleaner_ext_asset_version( string $relative_path ): string {
	$path = FOA_CLEANER_EXT_DIR . ltrim( $relative_path, '/' );
	if ( file_exists( $path ) ) {
		return (string) filemtime( $path );
	}
	return FOA_CLEANER_EXT_VERSION;
}

$foa_cleaner_ext_includes = array(
	'inc/markdown-mimes.php',
	'inc/cv-template.php',
	'inc/cv-importer.php',
	'inc/admin-page.php',
);

foreach ( $foa_cleaner_ext_includes as $foa_cleaner_ext_file ) {
	require_once FOA_CLEANER_EXT_DIR . $foa_cleaner_ext_file;
}
