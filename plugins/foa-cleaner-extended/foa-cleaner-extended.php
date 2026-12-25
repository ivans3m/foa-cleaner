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

/**
 * Determine whether the FoA Cleaner theme — or any child theme of FoA Cleaner —
 * is currently active.
 *
 * Uses WordPress's parent template slug (`get_template()`), `WP_Theme` metadata
 * (including parent theme inspection for renamed theme folders), and the theme's
 * `FOA_CLEANER_VERSION` constant once loaded.
 *
 * @since 1.0.0
 *
 * @return bool True when FoA Cleaner or a child theme of FoA Cleaner is active.
 */
function foa_cleaner_ext_is_theme_active(): bool {
	$active = defined( 'FOA_CLEANER_VERSION' ) || 'foa-cleaner' === get_template();

	if ( ! $active && function_exists( 'wp_get_theme' ) ) {
		$theme  = wp_get_theme();
		$parent = $theme->parent();

		if (
			'foa-cleaner' === $theme->get_stylesheet()
			|| 'foa-cleaner' === $theme->get( 'TextDomain' )
			|| ( $parent instanceof WP_Theme && ( 'foa-cleaner' === $parent->get_stylesheet() || 'foa-cleaner' === $parent->get( 'TextDomain' ) ) )
		) {
			$active = true;
		}
	}

	/**
	 * Filter whether FoA Cleaner Extended treats the FoA Cleaner theme (or a child theme) as active.
	 *
	 * @since 1.0.0
	 *
	 * @param bool $active Detection result.
	 */
	return (bool) apply_filters( 'foa_cleaner_ext_is_theme_active', $active );
}

/**
 * Determine whether the FoA Cleaner theme is installed on this WordPress site
 * (even if another theme is currently active).
 *
 * @since 1.0.0
 *
 * @return bool True when FoA Cleaner is installed.
 */
function foa_cleaner_ext_is_theme_installed(): bool {
	if ( foa_cleaner_ext_is_theme_active() ) {
		return true;
	}

	if ( ! function_exists( 'wp_get_theme' ) ) {
		return false;
	}

	$theme = wp_get_theme( 'foa-cleaner' );
	if ( $theme->exists() ) {
		return true;
	}

	if ( function_exists( 'wp_get_themes' ) ) {
		foreach ( wp_get_themes() as $installed_theme ) {
			if ( 'foa-cleaner' === $installed_theme->get( 'TextDomain' ) ) {
				return true;
			}
		}
	}

	return false;
}

/**
 * Load plugin textdomain on init (WordPress 6.7+ compliant timing).
 *
 * @since 1.1.0
 */
function foa_cleaner_ext_load_textdomain(): void {
	load_plugin_textdomain(
		'foa-cleaner-extended',
		false,
		dirname( plugin_basename( FOA_CLEANER_EXT_FILE ) ) . '/languages'
	);
}
add_action( 'init', 'foa_cleaner_ext_load_textdomain' );

// Theme-independent modules (always active regardless of active theme).
require_once FOA_CLEANER_EXT_DIR . 'inc/markdown-mimes.php';
require_once FOA_CLEANER_EXT_DIR . 'inc/markdown-export.php';
require_once FOA_CLEANER_EXT_DIR . 'inc/admin-page.php';

/**
 * Load theme-dependent modules only when FoA Cleaner (or a child theme of it)
 * is active. Runs on `after_setup_theme` so the active theme's `functions.php`
 * has already loaded.
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_boot_theme_features(): void {
	if ( ! foa_cleaner_ext_is_theme_active() ) {
		return;
	}

	require_once FOA_CLEANER_EXT_DIR . 'inc/cv-template.php';
	require_once FOA_CLEANER_EXT_DIR . 'inc/cv-importer.php';
}
add_action( 'after_setup_theme', 'foa_cleaner_ext_boot_theme_features', 20 );
