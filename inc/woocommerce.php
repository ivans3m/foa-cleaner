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

	$wc_editor_styles = array();
	if ( file_exists( get_theme_file_path( 'assets/css/woocommerce-header.css' ) ) ) {
		$wc_editor_styles[] = 'assets/css/woocommerce-header.css';
	}
	if ( file_exists( get_theme_file_path( 'assets/css/woocommerce.css' ) ) ) {
		$wc_editor_styles[] = 'assets/css/woocommerce.css';
	}
	if ( ! empty( $wc_editor_styles ) ) {
		add_editor_style( $wc_editor_styles );
	}
}
add_action( 'after_setup_theme', 'foa_cleaner_woocommerce_setup', 20 );

/**
 * Check whether FoA Cleaner's built-in header cart icon should be rendered.
 *
 * @since 1.1.0
 *
 * @return bool True to inject the conditional header cart link.
 */
function foa_cleaner_should_show_header_cart(): bool {
	if ( ! foa_cleaner_is_woocommerce_active() ) {
		return false;
	}

	/**
	 * Filter whether FoA Cleaner renders its built-in header cart icon when
	 * WooCommerce is active.
	 *
	 * Return `false` if you prefer placing WooCommerce's Mini-Cart block in
	 * the Site Editor header instead.
	 *
	 * @since 1.1.0
	 *
	 * @param bool $show Default true.
	 */
	return (bool) apply_filters( 'foa_cleaner_show_header_cart', true );
}

/**
 * Determine whether the current frontend request requires the full WooCommerce stylesheet.
 *
 * Non-shop pages (e.g. blog posts or landing pages with no WooCommerce blocks)
 * receive only the lightweight ~1.5 KB header-cart stylesheet.
 *
 * @since 1.1.0
 *
 * @return bool True on shop, product, cart, checkout, account, or pages containing WC blocks/shortcodes.
 */
function foa_cleaner_should_load_full_woocommerce_css(): bool {
	if ( ! foa_cleaner_is_woocommerce_active() ) {
		return false;
	}

	$is_wc_view = ( function_exists( 'is_woocommerce' ) && is_woocommerce() )
		|| ( function_exists( 'is_cart' ) && is_cart() )
		|| ( function_exists( 'is_checkout' ) && is_checkout() )
		|| ( function_exists( 'is_account_page' ) && is_account_page() )
		|| ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url() );

	if ( ! $is_wc_view && is_singular() ) {
		$post = get_post();
		if ( $post instanceof WP_Post ) {
			$content = (string) $post->post_content;
			if (
				false !== strpos( $content, 'wp:woocommerce/' )
				|| false !== strpos( $content, '[woocommerce_' )
				|| false !== strpos( $content, '[products' )
				|| false !== strpos( $content, '[product_' )
				|| false !== strpos( $content, '[add_to_cart' )
				|| false !== strpos( $content, '[featured_products' )
				|| false !== strpos( $content, '[sale_products' )
				|| false !== strpos( $content, '[recent_products' )
				|| false !== strpos( $content, '[best_selling_products' )
				|| false !== strpos( $content, '[top_rated_products' )
			) {
				$is_wc_view = true;
			}
		}
	}

	/**
	 * Filter whether FoA Cleaner enqueues its full WooCommerce stylesheet on the current view.
	 *
	 * @since 1.1.0
	 *
	 * @param bool $is_wc_view True when the current view uses WooCommerce templates or blocks.
	 */
	return (bool) apply_filters( 'foa_cleaner_load_full_woocommerce_css', $is_wc_view );
}

/**
 * Enqueue the full WooCommerce stylesheet (idempotent helper for both eager & lazy loading).
 *
 * @since 1.1.0
 */
function foa_cleaner_enqueue_full_woocommerce_css(): void {
	if ( wp_style_is( 'foa-cleaner-woocommerce', 'enqueued' ) ) {
		return;
	}

	$rel = 'assets/css/woocommerce.css';
	if ( file_exists( get_theme_file_path( $rel ) ) ) {
		wp_enqueue_style(
			'foa-cleaner-woocommerce',
			get_theme_file_uri( $rel ),
			array( 'foa-cleaner-style' ),
			foa_cleaner_asset_version( $rel )
		);
	}
}

/**
 * Lazily enqueue the full WooCommerce stylesheet whenever any `woocommerce/*` block
 * (other than `woocommerce/mini-cart`, which is already styled by the header micro-sheet)
 * renders on an otherwise non-shop page (e.g. a product grid inside a synced pattern).
 *
 * @since 1.1.0
 *
 * @param string               $block_content Rendered block HTML.
 * @param array<string, mixed> $block         Parsed block array.
 * @return string Unmodified block HTML.
 */
function foa_cleaner_lazy_enqueue_woocommerce_css( string $block_content, array $block ): string {
	if ( is_admin() || '' === $block_content || ! foa_cleaner_is_woocommerce_active() ) {
		return $block_content;
	}

	$block_name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
	if ( 0 === strpos( $block_name, 'woocommerce/' ) && 'woocommerce/mini-cart' !== $block_name ) {
		foa_cleaner_enqueue_full_woocommerce_css();
	}

	return $block_content;
}
add_filter( 'render_block', 'foa_cleaner_lazy_enqueue_woocommerce_css', 10, 2 );

/**
 * Enqueue the Clean Design WooCommerce stylesheets and live cart badge script
 * when WooCommerce is active.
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

	$header_rel = 'assets/css/woocommerce-header.css';
	if ( file_exists( get_theme_file_path( $header_rel ) ) ) {
		wp_enqueue_style(
			'foa-cleaner-woocommerce-header',
			get_theme_file_uri( $header_rel ),
			array( 'foa-cleaner-style' ),
			foa_cleaner_asset_version( $header_rel )
		);
	}

	if ( foa_cleaner_should_load_full_woocommerce_css() ) {
		foa_cleaner_enqueue_full_woocommerce_css();
	}

	$js_rel = 'assets/js/woocommerce-cart.js';
	if ( foa_cleaner_should_show_header_cart() && file_exists( get_theme_file_path( $js_rel ) ) ) {
		wp_enqueue_script(
			'foa-cleaner-woocommerce-cart',
			get_theme_file_uri( $js_rel ),
			array(),
			foa_cleaner_asset_version( $js_rel ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_add_inline_script(
			'foa-cleaner-woocommerce-cart',
			'window.foaCleanerWcCart = ' . wp_json_encode(
				array(
					'cartEndpoint' => esc_url_raw( rest_url( 'wc/store/v1/cart' ) ),
					'labels'       => array(
						'empty'    => __( 'Shopping cart', 'foa-cleaner' ),
						/* translators: %d: number of items in the shopping cart. */
						'singular' => _n( 'Shopping cart, %d item', 'Shopping cart, %d items', 1, 'foa-cleaner' ),
						/* translators: %d: number of items in the shopping cart. */
						'plural'   => _n( 'Shopping cart, %d item', 'Shopping cart, %d items', 2, 'foa-cleaner' ),
					),
				)
			) . ';',
			'before'
		);
	}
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
	if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! foa_cleaner_is_woocommerce_active() ) {
		return $parsed_block;
	}

	if (
		isset( $parsed_block['blockName'], $parsed_block['attrs']['slug'] )
		&& 'core/template-part' === $parsed_block['blockName']
	) {
		$slug       = (string) $parsed_block['attrs']['slug'];
		$class_name = isset( $parsed_block['attrs']['className'] ) ? (string) $parsed_block['attrs']['className'] : '';

		if ( 'checkout-header' === $slug ) {
			$parsed_block['attrs']['slug']      = 'header';
			$parsed_block['attrs']['className'] = trim( $class_name . ' foa-site-header' );
			$parsed_block['attrs']['tagName']   = 'header';
			unset( $parsed_block['attrs']['theme'] );
		} elseif ( 'header' === $slug && false === strpos( $class_name, 'foa-site-header' ) ) {
			$parsed_block['attrs']['className'] = trim( $class_name . ' foa-site-header' );
		} elseif ( 'footer' === $slug && false === strpos( $class_name, 'foa-site-footer' ) ) {
			$parsed_block['attrs']['className'] = trim( $class_name . ' foa-site-footer' );
		}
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
 * Automatically yields if `foa_cleaner_show_header_cart` returns false or if
 * the site owner placed WooCommerce's native Mini-Cart block in the header.
 *
 * @since 1.1.0
 *
 * @param string $block_content Rendered `core/group` HTML.
 * @return string Filtered block HTML.
 */
function foa_cleaner_woocommerce_inject_header_cart( string $block_content ): string {
	if (
		is_admin()
		|| ! foa_cleaner_should_show_header_cart()
		|| false === strpos( $block_content, 'foa-header-actions' )
		|| false !== strpos( $block_content, 'foa-wc-header-cart' )
		|| false !== strpos( $block_content, 'wp-block-woocommerce-mini-cart' )
	) {
		return $block_content;
	}

	// Also yield in PHP when the active header template part already contains WooCommerce's Mini-Cart block.
	if ( function_exists( 'get_block_template' ) ) {
		static $header_has_mini_cart = null;
		if ( null === $header_has_mini_cart ) {
			$header_tpl          = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
			$header_has_mini_cart = ( $header_tpl && isset( $header_tpl->content ) && false !== strpos( $header_tpl->content, 'woocommerce/mini-cart' ) );
		}
		if ( $header_has_mini_cart ) {
			return $block_content;
		}
	}

	$cart_html = foa_cleaner_woocommerce_header_cart_markup();
	if ( '' === $cart_html ) {
		return $block_content;
	}

	$updated = preg_replace_callback(
		'/(<div\b[^>]*\bfoa-header-actions\b[^>]*>)/i',
		static function ( array $matches ) use ( $cart_html ): string {
			return $matches[1] . $cart_html;
		},
		$block_content,
		1
	);

	return is_string( $updated ) ? $updated : $block_content;
}
add_filter( 'render_block_core/group', 'foa_cleaner_woocommerce_inject_header_cart', 12, 1 );

/**
 * Append FoA Cleaner's site footer on the WooCommerce Checkout template
 * (which omits a footer by default) unless a footer template part is already
 * present in the active template.
 *
 * @since 1.1.0
 *
 * @param string               $block_content Rendered `core/group` HTML.
 * @param array<string, mixed> $block         Parsed block array.
 * @return string Block HTML with site footer appended on Checkout when absent.
 */
function foa_cleaner_woocommerce_checkout_footer( string $block_content, array $block ): string {
	static $injected = false;

	if (
		$injected
		|| is_admin()
		|| ! foa_cleaner_is_woocommerce_active()
		|| ! function_exists( 'is_checkout' )
		|| ! is_checkout()
		|| ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) )
	) {
		return $block_content;
	}

	$tag_name = isset( $block['attrs']['tagName'] ) ? (string) $block['attrs']['tagName'] : '';
	if ( 'main' !== $tag_name ) {
		return $block_content;
	}

	// Skip if the user customized the Checkout template in Site Editor to include a footer.
	global $_wp_current_template_content;
	if ( is_string( $_wp_current_template_content ) && false !== strpos( $_wp_current_template_content, '"slug":"footer"' ) ) {
		return $block_content;
	}

	$injected = true;
	$footer   = do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer","className":"foa-site-footer"} /-->' );

	return $block_content . $footer;
}
add_filter( 'render_block_core/group', 'foa_cleaner_woocommerce_checkout_footer', 15, 2 );

/**
 * Keep the header cart badge count synchronized on classic AJAX add-to-cart.
 *
 * @since 1.1.0
 *
 * @param array<string, string> $fragments Cart HTML fragments.
 * @return array<string, string> Updated fragments.
 */
function foa_cleaner_woocommerce_cart_fragments( array $fragments ): array {
	if ( ! foa_cleaner_should_show_header_cart() ) {
		return $fragments;
	}

	$markup = foa_cleaner_woocommerce_header_cart_markup();
	if ( '' !== $markup ) {
		$fragments['a.foa-wc-header-cart'] = $markup;
	}
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'foa_cleaner_woocommerce_cart_fragments' );
