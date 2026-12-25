<?php
/**
 * Command-Style Quick Search Modal (`/` or `Cmd/Ctrl+K`).
 *
 * Renders an accessible native `<dialog>` wrapping WordPress's standard search
 * endpoint with zero external dependencies. Can be disabled via Appearance →
 * FoA Cleaner or the `foa_cleaner_enable_search_modal` filter.
 *
 * @package FoA_Cleaner
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue Quick Search modal CSS & JS when enabled.
 *
 * @since 1.1.0
 */
function foa_cleaner_enqueue_search_modal_assets(): void {
	if ( is_admin() || ! foa_cleaner_is_search_modal_enabled() ) {
		return;
	}

	$css_rel = 'assets/css/search-modal.css';
	if ( file_exists( get_theme_file_path( $css_rel ) ) ) {
		wp_enqueue_style(
			'foa-cleaner-search-modal',
			get_theme_file_uri( $css_rel ),
			array( 'foa-cleaner-style' ),
			foa_cleaner_asset_version( $css_rel )
		);
	}

	$js_rel = 'assets/js/search-modal.js';
	if ( file_exists( get_theme_file_path( $js_rel ) ) ) {
		wp_enqueue_script(
			'foa-cleaner-search-modal',
			get_theme_file_uri( $js_rel ),
			array(),
			foa_cleaner_asset_version( $js_rel ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'foa_cleaner_enqueue_search_modal_assets' );

/**
 * Print the native `<dialog>` quick-search overlay in `wp_footer`.
 *
 * @since 1.1.0
 */
function foa_cleaner_render_search_modal(): void {
	if ( is_admin() || ! foa_cleaner_is_search_modal_enabled() ) {
		return;
	}
	?>
	<dialog class="foa-search-modal" id="foa-search-modal" aria-label="<?php esc_attr_e( 'Quick search', 'foa-cleaner' ); ?>">
		<form class="foa-search-modal__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<div class="foa-search-modal__bar">
				<span class="foa-search-modal__icon" aria-hidden="true">
					<?php echo foa_cleaner_icon( 'search', array( 'width' => '18', 'height' => '18' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped SVG helper. ?>
				</span>
				<label class="screen-reader-text" for="foa-search-modal-input"><?php esc_html_e( 'Search the site', 'foa-cleaner' ); ?></label>
				<input
					type="search"
					id="foa-search-modal-input"
					class="foa-search-modal__input"
					name="s"
					value="<?php echo esc_attr( get_search_query() ); ?>"
					placeholder="<?php esc_attr_e( 'Search posts, pages, and topics…', 'foa-cleaner' ); ?>"
					autocomplete="off"
					required
				/>
				<button type="button" class="foa-search-modal__close" data-foa-search-close aria-label="<?php esc_attr_e( 'Close search', 'foa-cleaner' ); ?>">
					<?php echo foa_cleaner_icon( 'x', array( 'width' => '16', 'height' => '16' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped SVG helper. ?>
				</button>
			</div>
			<div class="foa-search-modal__footer">
				<span class="foa-search-modal__hint">
					<kbd>Enter</kbd> <?php esc_html_e( 'to search', 'foa-cleaner' ); ?>
					<span aria-hidden="true">·</span>
					<kbd>Esc</kbd> <?php esc_html_e( 'to close', 'foa-cleaner' ); ?>
				</span>
				<button type="submit" class="foa-search-modal__submit"><?php esc_html_e( 'Search', 'foa-cleaner' ); ?></button>
			</div>
		</form>
	</dialog>
	<?php
}
add_action( 'wp_footer', 'foa_cleaner_render_search_modal' );
