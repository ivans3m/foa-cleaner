<?php
/**
 * Optional WooCommerce compatibility & Clean Design integration.
 *
 * FoA Cleaner has zero hard dependency on WooCommerce. Everything in this
 * module is gated behind `foa_cleaner_is_woocommerce_active()` so zero
 * WooCommerce styles, hooks, or theme-support declarations run when the
 * plugin is inactive.
 *
 * Supports both modern WooCommerce Blocks (Product Collection, Single Product,
 * Cart, Checkout, Mini-Cart, Order Confirmation) and classic/shortcode
 * templates (Shop, Product, Cart, Checkout, My Account).
 *
 * @package FoA_Cleaner
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check whether WooCommerce is currently active.
 *
 * @since 1.1.0
 *
 * @return bool True when WooCommerce is loaded.
 */
function foa_cleaner_is_woocommerce_active(): bool {
	return class_exists( 'WooCommerce' );
}

/**
 * Declare WooCommerce theme support and register conditional editor styles.
 *
 * @since 1.1.0
 */
function foa_cleaner_woocommerce_setup(): void {
	if ( ! foa_cleaner_is_woocommerce_active() ) {
		return;
	}

	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 600,
			'single_image_width'    => 900,
			'product_grid'          => array(
				'default_rows'    => 3,
				'min_rows'        => 1,
				'default_columns' => 3,
				'min_columns'     => 1,
				'max_columns'     => 4,
			),
		)
	);

	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	if ( file_exists( get_theme_file_path( 'assets/css/woocommerce.css' ) ) ) {
		add_editor_style( 'assets/css/woocommerce.css' );
	}
}
add_action( 'after_setup_theme', 'foa_cleaner_woocommerce_setup', 20 );

/**
 * Enqueue the Clean Design WooCommerce stylesheet when WooCommerce is active.
 *
 * Loaded at priority 20 so theme tokens and layout rules cascade cleanly over
 * WooCommerce's base stylesheets without excessive specificity.
 *
 * @since 1.1.0
 */
function foa_cleaner_enqueue_woocommerce_assets(): void {
	if ( ! foa_cleaner_is_woocommerce_active() ) {
		return;
	}

	$rel = 'assets/css/woocommerce.css';
	if ( ! file_exists( get_theme_file_path( $rel ) ) ) {
		return;
	}

	wp_enqueue_style(
		'foa-cleaner-woocommerce',
		get_theme_file_uri( $rel ),
		array( 'foa-cleaner-style' ),
		foa_cleaner_asset_version( $rel )
	);
}
add_action( 'wp_enqueue_scripts', 'foa_cleaner_enqueue_woocommerce_assets', 20 );

/**
 * Append a semantic body class when WooCommerce is active.
 *
 * @since 1.1.0
 *
 * @param string[] $classes Existing body classes.
 * @return string[] Modified body classes.
 */
function foa_cleaner_woocommerce_body_classes( array $classes ): array {
	if ( foa_cleaner_is_woocommerce_active() ) {
		$classes[] = 'foa-woocommerce-active';
	}

	return $classes;
}
add_filter( 'body_class', 'foa_cleaner_woocommerce_body_classes' );

/**
 * Refine classic WooCommerce breadcrumb separator to match Clean Design typography.
 *
 * @since 1.1.0
 *
 * @param array<string, mixed> $defaults Default breadcrumb arguments.
 * @return array<string, mixed> Filtered breadcrumb arguments.
 */
function foa_cleaner_woocommerce_breadcrumb_defaults( array $defaults ): array {
	$defaults['delimiter'] = '<span class="foa-wc-breadcrumb-sep" aria-hidden="true">/</span>';
	return $defaults;
}
add_filter( 'woocommerce_breadcrumb_defaults', 'foa_cleaner_woocommerce_breadcrumb_defaults' );

/**
 * Align Related Products grid count with FoA Cleaner's 3-column catalog grid.
 *
 * @since 1.1.0
 *
 * @param array<string, mixed> $args Related products query arguments.
 * @return array<string, mixed> Filtered arguments.
 */
function foa_cleaner_woocommerce_related_products_args( array $args ): array {
	$args['posts_per_page'] = 3;
	$args['columns']        = 3;
	return $args;
}
add_filter( 'woocommerce_output_related_products_args', 'foa_cleaner_woocommerce_related_products_args' );

/**
 * Use FoA Cleaner's full sticky site header on the WooCommerce Checkout template
 * instead of WooCommerce's stripped-down `checkout-header` template part.
 *
 * @since 1.1.0
 *
 * @param array<string, mixed> $parsed_block Block data prior to rendering.
 * @return array<string, mixed> Modified block data.
 */
function foa_cleaner_woocommerce_checkout_header( array $parsed_block ): array {
	if ( ! foa_cleaner_is_woocommerce_active() ) {
		return $parsed_block;
	}

	if (
		isset( $parsed_block['blockName'], $parsed_block['attrs']['slug'] )
		&& 'core/template-part' === $parsed_block['blockName']
		&& 'checkout-header' === $parsed_block['attrs']['slug']
	) {
		$parsed_block['attrs']['slug']      = 'header';
		$parsed_block['attrs']['className'] = 'foa-site-header';
		$parsed_block['attrs']['tagName']   = 'header';
		unset( $parsed_block['attrs']['theme'] );
	}

	return $parsed_block;
}
add_filter( 'render_block_data', 'foa_cleaner_woocommerce_checkout_header', 10, 1 );

/**
 * Build the Clean Design header cart link with live item-count badge.
 *
 * @since 1.1.0
 *
 * @return string Cart link HTML, or empty string when WooCommerce is inactive.
 */
function foa_cleaner_woocommerce_header_cart_markup(): string {
	if ( ! foa_cleaner_is_woocommerce_active() || ! function_exists( 'wc_get_cart_url' ) ) {
		return '';
	}

	$count = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
	$url   = wc_get_cart_url();
	$label = $count > 0
		? sprintf(
			/* translators: %d: number of items in the shopping cart. */
			_n( 'Shopping cart, %d item', 'Shopping cart, %d items', $count, 'foa-cleaner' ),
			$count
		)
		: __( 'Shopping cart', 'foa-cleaner' );

	$badge_class = $count > 0 ? 'foa-wc-header-cart__count' : 'foa-wc-header-cart__count is-empty';

	return sprintf(
		'<a class="foa-wc-header-cart" href="%1$s" aria-label="%2$s">%3$s<span class="%4$s" aria-hidden="true">%5$d</span></a>',
		esc_url( $url ),
		esc_attr( $label ),
		foa_cleaner_icon( 'shopping-bag', array( 'width' => '17', 'height' => '17' ) ),
		esc_attr( $badge_class ),
		$count
	);
}

/**
 * Inject the conditional WooCommerce cart icon into FoA Cleaner's header actions.
 *
 * @since 1.1.0
 *
 * @param string $block_content Rendered `core/group` HTML.
 * @return string Filtered block HTML.
 */
function foa_cleaner_woocommerce_inject_header_cart( string $block_content ): string {
	if (
		is_admin()
		|| ! foa_cleaner_is_woocommerce_active()
		|| false === strpos( $block_content, 'foa-header-actions' )
		|| false !== strpos( $block_content, 'foa-wc-header-cart' )
	) {
		return $block_content;
	}

	$cart_html = foa_cleaner_woocommerce_header_cart_markup();
	if ( '' === $cart_html ) {
		return $block_content;
	}

	return (string) preg_replace(
		'/(<div\b[^>]*\bfoa-header-actions\b[^>]*>)/i',
		'$1' . $cart_html,
		$block_content,
		1
	);
}
add_filter( 'render_block_core/group', 'foa_cleaner_woocommerce_inject_header_cart', 12, 1 );

/**
 * Keep the header cart badge count synchronized on classic AJAX add-to-cart.
 *
 * @since 1.1.0
 *
 * @param array<string, string> $fragments Cart HTML fragments.
 * @return array<string, string> Updated fragments.
 */
function foa_cleaner_woocommerce_cart_fragments( array $fragments ): array {
	$markup = foa_cleaner_woocommerce_header_cart_markup();
	if ( '' !== $markup ) {
		$fragments['a.foa-wc-header-cart'] = $markup;
	}
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'foa_cleaner_woocommerce_cart_fragments' );
