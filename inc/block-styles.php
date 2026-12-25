<?php
/**
 * Core block styles and per-block conditional stylesheets for FoA Cleaner.
 *
 * Keeps 100% WordPress.org compliance by extending native WordPress blocks
 * instead of registering custom theme-locked blocks.
 *
 * Visual container, button, and typography styles are registered declaratively
 * via `theme.json` v3 Block Style Variations in `styles/blocks/*.json` so they
 * integrate natively with Site Editor Global Styles & Style Book. Structural
 * pseudo-element styles remain registered here, and block-specific CSS files
 * are enqueued on demand via `wp_enqueue_block_style()`.
 *
 * @package FoA_Cleaner
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register structural FoA Cleaner block styles on init.
 *
 * @since 0.1.0
 */
function foa_cleaner_register_block_styles(): void {
	if ( ! function_exists( 'register_block_style' ) ) {
		return;
	}

	$styles = array(
		'core/columns' => array(
			array(
				'name'  => 'hairline-grid',
				'label' => __( 'Hairline Grid', 'foa-cleaner' ),
			),
		),
		'core/list'    => array(
			array(
				'name'  => 'checklist',
				'label' => __( 'Checklist', 'foa-cleaner' ),
			),
		),
		'core/details' => array(
			array(
				'name'  => 'clean-accordion',
				'label' => __( 'Clean Accordion', 'foa-cleaner' ),
			),
		),
		'core/table'   => array(
			array(
				'name'  => 'comparison',
				'label' => __( 'Comparison Table', 'foa-cleaner' ),
			),
		),
	);

	foreach ( $styles as $block_name => $block_styles ) {
		foreach ( $block_styles as $style_properties ) {
			register_block_style( $block_name, $style_properties );
		}
	}
}
add_action( 'init', 'foa_cleaner_register_block_styles' );

/**
 * Register per-block conditional stylesheets via `wp_enqueue_block_style()`.
 *
 * WordPress loads each stylesheet only when its block renders on the page
 * (and automatically inside the Block/Site Editor), inlining small sheets
 * when `'path'` is supplied.
 *
 * @since 1.1.0
 */
function foa_cleaner_register_block_stylesheets(): void {
	if ( ! function_exists( 'wp_enqueue_block_style' ) ) {
		return;
	}

	$block_styles = array(
		'core/code'      => 'assets/css/blocks/code.css',
		'core/comments'  => 'assets/css/blocks/comments.css',
		'core/search'    => 'assets/css/blocks/search.css',
		'core/table'     => 'assets/css/blocks/table.css',
		'core/details'   => 'assets/css/blocks/details.css',
		'core/accordion' => 'assets/css/blocks/accordion.css',
		'core/footnotes' => 'assets/css/blocks/footnotes.css',
	);

	foreach ( $block_styles as $block_name => $rel ) {
		$path = get_theme_file_path( $rel );
		if ( ! file_exists( $path ) ) {
			continue;
		}

		$slug = str_replace( '/', '-', $block_name );

		wp_enqueue_block_style(
			$block_name,
			array(
				'handle' => 'foa-cleaner-block-' . $slug,
				'src'    => get_theme_file_uri( $rel ),
				'path'   => $path,
				'ver'    => foa_cleaner_asset_version( $rel ),
			)
		);
	}
}
add_action( 'init', 'foa_cleaner_register_block_stylesheets' );
