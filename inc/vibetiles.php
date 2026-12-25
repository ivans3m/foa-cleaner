<?php
/**
 * Optional Vibetiles Guest Mode compatibility layer.
 *
 * FoA Cleaner has zero hard dependency on Vibetiles. When Vibetiles is active,
 * this module ensures graceful coexistence:
 * - Yields standalone light/dark mode controls so Vibetiles owns color switching.
 * - Keeps semantic --foa-* CSS variables aligned with Vibetiles Guest Mode palettes
 *   and OKLab light/dark opposite-side switching.
 *
 * @package FoA_Cleaner
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Determine whether the Vibetiles plugin is active and running.
 *
 * @since 0.1.0
 *
 * @return bool True when Vibetiles is active on the current request.
 */
function foa_cleaner_vibetiles_active(): bool {
	$active = defined( 'ARCHITRAVE_PANEL_VERSION' )
		&& ( ! function_exists( 'architrave_panel_runs' ) || architrave_panel_runs() );

	/**
	 * Filter whether FoA Cleaner treats Vibetiles as active.
	 *
	 * @since 0.1.0
	 *
	 * @param bool $active Detection result.
	 */
	return (bool) apply_filters( 'foa_cleaner_vibetiles_active', $active );
}

/**
 * Keep FoA Cleaner's accent & elevated surface custom properties synchronized
 * when Vibetiles Guest Mode remaps the theme palette.
 *
 * @since 0.1.0
 *
 * @param string $css     Generated Guest Mode palette CSS from Vibetiles.
 * @param array  $palette Theme color palette map.
 * @return string Extended Guest Mode palette CSS.
 */
function foa_cleaner_vibetiles_palette_sync( string $css, array $palette ): string {
	unset( $palette );

	$sync = "\n:root[data-chosen] {\n"
		. "\t--foa-accent-solid: var(--accent, var(--wp--preset--color--foa-blue, #2463EB));\n"
		. "\t--foa-accent-solid-hover: color-mix(in srgb, var(--foa-accent-solid) 86%, #000000);\n"
		. "}\n"
		. ":root[data-theme$=\"-dark\"][data-chosen] :is(.has-contrast-background-color, .is-style-dark-band) {\n"
		. "\tbackground-color: color-mix(in srgb, var(--surface-base, #171613) 90%, #FFFFFF) !important;\n"
		. "\tcolor: var(--text-primary, #F6F4EE);\n"
		. "\tborder-color: var(--line, #262420);\n"
		. "}\n"
		. ":root[data-theme$=\"-dark\"][data-chosen] :is(.has-contrast-background-color, .is-style-dark-band) :is(h1, h2, h3, h4, h5, h6) {\n"
		. "\tcolor: var(--text-primary, #F6F4EE);\n"
		. "}\n"
		. ":root[data-theme$=\"-dark\"][data-chosen] :is(.has-contrast-background-color, .is-style-dark-band) .wp-block-button.is-style-light .wp-block-button__link {\n"
		. "\tbackground-color: var(--text-primary, #F6F4EE) !important;\n"
		. "\tborder-color: var(--text-primary, #F6F4EE) !important;\n"
		. "\tcolor: var(--surface-base, #161616) !important;\n"
		. "}\n"
		. ":root[data-theme$=\"-dark\"][data-chosen] :is(.has-contrast-background-color, .is-style-dark-band) .wp-block-button.is-style-ghost .wp-block-button__link {\n"
		. "\tcolor: var(--text-primary, #F6F4EE) !important;\n"
		. "}\n";

	return $css . $sync;
}
add_filter( 'live_design_panel_guest_palette_css', 'foa_cleaner_vibetiles_palette_sync', 10, 2 );

/**
 * Keep dark sections cohesive when Vibetiles toggles a guest theme to its
 * opposite light/dark side without selecting a custom colour tile.
 *
 * @since 0.1.0
 *
 * @param string $css     Generated opposite-side CSS from Vibetiles.
 * @param array  $palette Theme color palette map.
 * @param string $side    Detected native theme side ('light' or 'dark').
 * @return string Extended opposite-side CSS.
 */
function foa_cleaner_vibetiles_other_side_sync( string $css, array $palette, string $side ): string {
	unset( $palette );

	if ( 'light' === $side ) {
		$gate  = ':root[data-theme$="-dark"]:not([data-chosen]):not([data-colours])';
		$css  .= "\n" . $gate . " :is(.has-contrast-background-color, .is-style-dark-band) {\n"
			. "\tbackground-color: color-mix(in srgb, var(--wp--preset--color--surface, #171613) 90%, #FFFFFF) !important;\n"
			. "\tcolor: var(--wp--preset--color--contrast, #F6F4EE);\n"
			. "\tborder-color: var(--wp--preset--color--border, #262420);\n"
			. "}\n"
			. $gate . " :is(.has-contrast-background-color, .is-style-dark-band) :is(h1, h2, h3, h4, h5, h6) {\n"
			. "\tcolor: var(--wp--preset--color--contrast, #F6F4EE);\n"
			. "}\n"
			. $gate . " :is(.has-contrast-background-color, .is-style-dark-band) .wp-block-button.is-style-light .wp-block-button__link {\n"
			. "\tbackground-color: var(--wp--preset--color--contrast, #F6F4EE) !important;\n"
			. "\tborder-color: var(--wp--preset--color--contrast, #F6F4EE) !important;\n"
			. "\tcolor: var(--wp--preset--color--base, #161616) !important;\n"
			. "}\n"
			. $gate . " :is(.has-contrast-background-color, .is-style-dark-band) .wp-block-button.is-style-light .wp-block-button__link:hover {\n"
			. "\tbackground-color: #FFFFFF !important;\n"
			. "\tborder-color: #FFFFFF !important;\n"
			. "\tcolor: #0F0E0C !important;\n"
			. "}\n"
			. $gate . " :is(.has-contrast-background-color, .is-style-dark-band) .wp-block-button.is-style-ghost .wp-block-button__link {\n"
			. "\tcolor: var(--wp--preset--color--contrast, #F6F4EE) !important;\n"
			. "}\n";
	} elseif ( 'dark' === $side ) {
		$gate  = ':root[data-theme$="-light"]:not([data-chosen]):not([data-colours])';
		$css  .= "\n" . $gate . " :is(.has-contrast-background-color, .is-style-dark-band) {\n"
			. "\tbackground-color: var(--wp--preset--color--contrast, #0F0E0C) !important;\n"
			. "\tcolor: var(--wp--preset--color--surface-dark-text, #F6F4EE);\n"
			. "\tborder-color: var(--wp--preset--color--border, #E8E6E1);\n"
			. "}\n"
			. $gate . " :is(.has-contrast-background-color, .is-style-dark-band) :is(h1, h2, h3, h4, h5, h6) {\n"
			. "\tcolor: var(--wp--preset--color--surface-dark-text, #F6F4EE);\n"
			. "}\n"
			. $gate . " :is(.has-contrast-background-color, .is-style-dark-band) .wp-block-button.is-style-light .wp-block-button__link {\n"
			. "\tbackground-color: var(--wp--preset--color--surface-dark-text, #F6F4EE) !important;\n"
			. "\tborder-color: var(--wp--preset--color--surface-dark-text, #F6F4EE) !important;\n"
			. "\tcolor: #0F0E0C !important;\n"
			. "}\n"
			. $gate . " :is(.has-contrast-background-color, .is-style-dark-band) .wp-block-button.is-style-ghost .wp-block-button__link {\n"
			. "\tcolor: var(--wp--preset--color--surface-dark-text, #F6F4EE) !important;\n"
			. "}\n";
	}

	return $css;
}
add_filter( 'live_design_panel_guest_other_side_css', 'foa_cleaner_vibetiles_other_side_sync', 10, 3 );

/**
 * Inspect the current Vibetiles site-wide default style state.
 *
 * @since 1.1.0
 *
 * @return array{has_default: bool, default_id: string, default_label: string, saved_count: int}
 */
function foa_cleaner_get_vibetiles_site_default(): array {
	$state = array();

	if ( function_exists( 'architrave_site_styles' ) ) {
		$raw = architrave_site_styles();
		if ( is_array( $raw ) ) {
			$state = $raw;
		}
	} else {
		$raw = get_option( 'architrave_panel_site_styles', '' );
		if ( is_string( $raw ) && '' !== $raw ) {
			$decoded = json_decode( $raw, true );
			if ( is_array( $decoded ) ) {
				$state = $decoded;
			}
		}
	}

	$styles        = isset( $state['styles'] ) && is_array( $state['styles'] ) ? $state['styles'] : array();
	$default_id    = isset( $state['default'] ) && is_string( $state['default'] ) ? trim( $state['default'] ) : '';
	$default_label = '';

	if ( '' !== $default_id ) {
		foreach ( $styles as $style ) {
			if ( isset( $style['id'] ) && $style['id'] === $default_id && ! empty( $style['label'] ) ) {
				$default_label = (string) $style['label'];
				break;
			}
		}
		if ( '' === $default_label ) {
			$default_label = ucfirst( str_replace( '-', ' ', $default_id ) );
		}
	}

	return array(
		'has_default'   => '' !== $default_id,
		'default_id'    => $default_id,
		'default_label' => $default_label,
		'saved_count'   => count( $styles ),
	);
}

/**
 * Render a read-only Vibetiles status panel on Appearance → FoA Cleaner
 * whenever Vibetiles is active.
 *
 * Shows whether a Vibetiles style is currently active as the site-wide default
 * and links directly to the live site where Vibetiles manages styles itself
 * (FoA Cleaner never mutates third-party plugin options).
 *
 * @since 1.1.0
 */
function foa_cleaner_render_vibetiles_panel(): void {
	if ( ! foa_cleaner_vibetiles_active() || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	$info       = foa_cleaner_get_vibetiles_site_default();
	$has_custom = $info['has_default'];
	$home_url   = home_url( '/' );
	?>
	<section class="foa-admin-panel" aria-labelledby="foa-vibetiles-panel-heading">
		<div class="foa-admin-panel__header">
			<div class="foa-vibetiles-status-row">
				<h2 id="foa-vibetiles-panel-heading" class="foa-admin-panel__title"><?php esc_html_e( 'Vibetiles Live Design', 'foa-cleaner' ); ?></h2>
				<?php if ( $has_custom ) : ?>
					<span class="foa-plugin-badge is-installed">
						<?php
						printf(
							/* translators: %s: active Vibetiles site default style label */
							esc_html__( 'Site Default: %s', 'foa-cleaner' ),
							esc_html( $info['default_label'] )
						);
						?>
					</span>
				<?php else : ?>
					<span class="foa-plugin-badge is-active"><?php esc_html_e( 'FoA Cleaner Default', 'foa-cleaner' ); ?></span>
				<?php endif; ?>
			</div>
			<p class="foa-admin-panel__subtitle">
				<?php esc_html_e( 'Vibetiles is active and manages live color palettes, typography, and light/dark switching on your frontend. Open the Vibetiles panel on your live site as an administrator to publish, edit, or reset styles.', 'foa-cleaner' ); ?>
			</p>
		</div>

		<div class="foa-vibetiles-actions">
			<a href="<?php echo esc_url( $home_url ); ?>" class="button button-secondary" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Open Live Customizer', 'foa-cleaner' ); ?>
			</a>
			<span class="foa-plugin-active-note">
				<?php
				if ( $has_custom ) {
					$saved_count = (int) $info['saved_count'];
					printf(
						/* translators: %d: number of saved Vibetiles styles */
						esc_html( _n( '%d saved Vibetiles style configured.', '%d saved Vibetiles styles configured.', $saved_count, 'foa-cleaner' ) ),
						$saved_count
					);
				} else {
					esc_html_e( 'Visitors currently see FoA Cleaner’s original Clean Design Light default.', 'foa-cleaner' );
				}
				?>
			</span>
		</div>
	</section>
	<?php
}
