<?php
/**
 * Lightweight Appearance → FoA Cleaner settings page and theme option helpers.
 *
 * Provides site-owner toggles for default color mode (System / Light / Dark)
 * and micro-animations (enabled by default, easy opt-out), plus developer
 * filter hooks.
 *
 * @package FoA_Cleaner
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FOA_CLEANER_OPTION_KEY', 'foa_cleaner_options' );

/**
 * Return default values for FoA Cleaner theme options.
 *
 * @since 0.1.0
 *
 * @return array{default_color_mode: string, enable_motion: bool, toc_mode: string}
 */
function foa_cleaner_option_defaults(): array {
	return array(
		'default_color_mode'  => 'auto',
		'enable_motion'       => true,
		'toc_mode'            => 'long',
		'enable_search_modal' => true,
	);
}

/**
 * Return merged FoA Cleaner theme options.
 *
 * @since 0.1.0
 *
 * @return array{default_color_mode: string, enable_motion: bool, toc_mode: string}
 */
function foa_cleaner_get_options(): array {
	$defaults = foa_cleaner_option_defaults();
	$saved    = get_option( FOA_CLEANER_OPTION_KEY, array() );

	if ( ! is_array( $saved ) ) {
		return $defaults;
	}

	return wp_parse_args( $saved, $defaults );
}

/**
 * Parse a CSS hex or rgb() color string into normalized [r, g, b] channels (0-255).
 *
 * @since 1.1.0
 *
 * @param string $color Color value string.
 * @return array{0: int, 1: int, 2: int}|null RGB tuple or null if unsupported.
 */
function foa_cleaner_parse_color_rgb( string $color ): ?array {
	$color = trim( $color );

	if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color, $hex ) ) {
		$raw = $hex[1];
		if ( 3 === strlen( $raw ) ) {
			$raw = $raw[0] . $raw[0] . $raw[1] . $raw[1] . $raw[2] . $raw[2];
		}

		return array(
			(int) hexdec( substr( $raw, 0, 2 ) ),
			(int) hexdec( substr( $raw, 2, 2 ) ),
			(int) hexdec( substr( $raw, 4, 2 ) ),
		);
	}

	if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})/i', $color, $rgb ) ) {
		return array(
			min( 255, max( 0, (int) $rgb[1] ) ),
			min( 255, max( 0, (int) $rgb[2] ) ),
			min( 255, max( 0, (int) $rgb[3] ) ),
		);
	}

	return null;
}

/**
 * Compute WCAG 2.1 relative luminance (0.0 to 1.0) from an RGB tuple.
 *
 * @since 1.1.0
 *
 * @param array{0: int, 1: int, 2: int} $rgb RGB channels (0-255).
 * @return float Relative luminance.
 */
function foa_cleaner_rgb_luminance( array $rgb ): float {
	$linear = array();
	foreach ( $rgb as $channel ) {
		$c        = $channel / 255;
		$linear[] = ( $c <= 0.03928 ) ? ( $c / 12.92 ) : pow( ( $c + 0.055 ) / 1.055, 2.4 );
	}

	return ( 0.2126 * $linear[0] ) + ( 0.7152 * $linear[1] ) + ( 0.0722 * $linear[2] );
}

/**
 * Mix two RGB colors and return an uppercase `#RRGGBB` hex string.
 *
 * @since 1.1.0
 *
 * @param array{0: int, 1: int, 2: int} $base   Base RGB tuple.
 * @param array{0: int, 1: int, 2: int} $target Target RGB tuple.
 * @param float                         $weight Weight of `$target` (0.0 to 1.0).
 * @return string Uppercase hex color string.
 */
function foa_cleaner_mix_rgb_hex( array $base, array $target, float $weight ): string {
	$weight = max( 0.0, min( 1.0, $weight ) );
	$r      = (int) round( $base[0] * ( 1 - $weight ) + $target[0] * $weight );
	$g      = (int) round( $base[1] * ( 1 - $weight ) + $target[1] * $weight );
	$b      = (int) round( $base[2] * ( 1 - $weight ) + $target[2] * $weight );

	return sprintf( '#%02X%02X%02X', $r, $g, $b );
}

/**
 * Resolve a theme palette color preset slug to its concrete color value.
 *
 * @since 1.1.0
 *
 * @param string $slug Palette slug (e.g. `base`, `foa-blue`).
 * @return string Resolved color value, or empty string if not found.
 */
function foa_cleaner_resolve_palette_color( string $slug ): string {
	if ( ! function_exists( 'wp_get_global_settings' ) ) {
		return '';
	}

	$sets = (array) wp_get_global_settings( array( 'color', 'palette' ) );
	foreach ( array( 'custom', 'theme', 'default' ) as $origin ) {
		if ( empty( $sets[ $origin ] ) || ! is_array( $sets[ $origin ] ) ) {
			continue;
		}
		foreach ( $sets[ $origin ] as $entry ) {
			if ( isset( $entry['slug'], $entry['color'] ) && $entry['slug'] === $slug ) {
				return trim( (string) $entry['color'] );
			}
		}
	}

	return '';
}

/**
 * Detect whether the active Global Style Variation has a dark canvas background
 * (e.g. Midnight Slate).
 *
 * @since 0.1.0
 *
 * @return bool True when the active global canvas WCAG relative luminance is dark (< 0.18).
 */
function foa_cleaner_active_variation_is_dark(): bool {
	if ( ! function_exists( 'wp_get_global_styles' ) ) {
		return false;
	}

	$styles = (array) wp_get_global_styles( array( 'color' ) );
	$bg     = isset( $styles['background'] ) ? trim( (string) $styles['background'] ) : '';

	if ( '' === $bg ) {
		return false;
	}

	if ( preg_match( '/^var\(--wp--preset--color--([a-z0-9-]+)\)$/i', $bg, $match ) || preg_match( '/^var:preset\|color\|([a-z0-9-]+)$/i', $bg, $match ) ) {
		$bg = foa_cleaner_resolve_palette_color( $match[1] );
	}

	$rgb = foa_cleaner_parse_color_rgb( $bg );
	if ( null === $rgb ) {
		return false;
	}

	return foa_cleaner_rgb_luminance( $rgb ) < 0.18;
}

/**
 * Compute variation-aware dark-mode accent tokens so Warm Paper, Forest Studio,
 * Swiss Ink, and custom Global Styles preserve their brand hue in Dark Mode.
 *
 * @since 1.1.0
 *
 * @return array{is_dark_accent: bool, dark_accent: string, dark_accent_hover: string, dark_accent_solid: string, dark_accent_solid_hover: string, dark_accent_text: string}
 */
function foa_cleaner_get_dark_accent_tokens(): array {
	$default = array(
		'is_dark_accent'          => false,
		'dark_accent'             => '#5C91FF',
		'dark_accent_hover'       => '#82ACFF',
		'dark_accent_solid'       => '#2463EB',
		'dark_accent_solid_hover' => '#1A4FD6',
		'dark_accent_text'        => '#FFFFFF',
	);

	$accent_color = foa_cleaner_resolve_palette_color( 'foa-blue' );
	$rgb          = foa_cleaner_parse_color_rgb( $accent_color );
	if ( null === $rgb ) {
		return $default;
	}

	$lum           = foa_cleaner_rgb_luminance( $rgb );
	$chroma        = max( $rgb ) - min( $rgb );
	$is_monochrome = $chroma <= 18;

	// Very dark accents (e.g. Swiss Ink #0F0E0C) invert cleanly on dark surfaces.
	if ( $is_monochrome && $lum < 0.08 ) {
		return array(
			'is_dark_accent'          => true,
			'dark_accent'             => '#F6F4EE',
			'dark_accent_hover'       => '#FFFFFF',
			'dark_accent_solid'       => '#F6F4EE',
			'dark_accent_solid_hover' => '#FFFFFF',
			'dark_accent_text'        => '#0F0E0C',
		);
	}

	// Default FoA Blue keeps its hand-tuned WCAG AAA dark-mode pair.
	if ( '#2463EB' === strtoupper( $accent_color ) ) {
		return $default;
	}

	// Preserve any custom/variation hue (e.g. Warm Paper terracotta, Forest Studio pine)
	// by lifting text-link accent luminance to pass WCAG AA on #0F0E0C while keeping solid buttons rich.
	$white = array( 255, 255, 255 );
	$black = array( 0, 0, 0 );

	$dark_link       = $lum < 0.24 ? foa_cleaner_mix_rgb_hex( $rgb, $white, 0.36 ) : strtoupper( $accent_color );
	$dark_link_hover = foa_cleaner_mix_rgb_hex( foa_cleaner_parse_color_rgb( $dark_link ) ?? $rgb, $white, 0.24 );
	$dark_solid      = $lum < 0.08 ? foa_cleaner_mix_rgb_hex( $rgb, $white, 0.14 ) : strtoupper( $accent_color );
	$dark_solid_rgb  = foa_cleaner_parse_color_rgb( $dark_solid ) ?? $rgb;
	$dark_solid_hov  = foa_cleaner_mix_rgb_hex( $dark_solid_rgb, $black, 0.14 );
	$solid_text      = foa_cleaner_rgb_luminance( $dark_solid_rgb ) > 0.42 ? '#0F0E0C' : '#FFFFFF';

	return array(
		'is_dark_accent'          => $lum < 0.08,
		'dark_accent'             => $dark_link,
		'dark_accent_hover'       => $dark_link_hover,
		'dark_accent_solid'       => $dark_solid,
		'dark_accent_solid_hover' => $dark_solid_hov,
		'dark_accent_text'        => $solid_text,
	);
}

/**
 * Get the configured default color mode ('auto', 'system', 'light', or 'dark').
 *
 * In 'auto' mode, the frontend matches the active Global Style Variation's
 * luminance (e.g. Midnight Slate defaults to dark, Clean Light defaults to light).
 *
 * @since 0.1.0
 *
 * @return string Validated mode string.
 */
function foa_cleaner_get_default_color_mode(): string {
	$saved   = get_option( FOA_CLEANER_OPTION_KEY, array() );
	$allowed = array( 'auto', 'system', 'light', 'dark' );

	if ( is_array( $saved ) && isset( $saved['default_color_mode'] ) && in_array( $saved['default_color_mode'], $allowed, true ) ) {
		$mode = $saved['default_color_mode'];
	} else {
		$mode = 'auto';
	}

	/**
	 * Filter the default color mode for visitors without a saved preference.
	 *
	 * @since 0.1.0
	 *
	 * @param string $mode One of 'auto', 'system', 'light', or 'dark'.
	 */
	$filtered = (string) apply_filters( 'foa_cleaner_default_color_mode', $mode );

	return in_array( $filtered, $allowed, true ) ? $filtered : $mode;
}

/**
 * Check whether Clean Design micro-animations are enabled.
 *
 * @since 0.1.0
 *
 * @return bool True when micro-animations are enabled.
 */
function foa_cleaner_is_motion_enabled(): bool {
	$options = foa_cleaner_get_options();
	$enabled = (bool) $options['enable_motion'];

	/**
	 * Filter whether Clean Design micro-animations are enabled.
	 *
	 * @since 0.1.0
	 *
	 * @param bool $enabled True to enable subtle scroll-reveal and interaction transitions.
	 */
	return (bool) apply_filters( 'foa_cleaner_enable_motion', $enabled );
}

/**
 * Get the configured Auto-Generated TOC mode ('off', 'long', or 'always').
 *
 * @since 1.1.0
 *
 * @return string Validated TOC mode.
 */
function foa_cleaner_get_toc_mode(): string {
	$options = foa_cleaner_get_options();
	$allowed = array( 'off', 'long', 'always' );
	$mode    = in_array( $options['toc_mode'], $allowed, true ) ? $options['toc_mode'] : 'long';

	/**
	 * Filter the Auto-Generated Table of Contents mode on single posts.
	 *
	 * @since 1.1.0
	 *
	 * @param string $mode One of 'off', 'long', or 'always'.
	 */
	$filtered = (string) apply_filters( 'foa_cleaner_toc_mode', $mode );

	return in_array( $filtered, $allowed, true ) ? $filtered : $mode;
}

/**
 * Check whether the keyboard command-style search modal (`/` or `Cmd/Ctrl+K`) is enabled.
 *
 * @since 1.1.0
 *
 * @return bool True when enabled.
 */
function foa_cleaner_is_search_modal_enabled(): bool {
	$options = foa_cleaner_get_options();
	$enabled = ! empty( $options['enable_search_modal'] );

	/**
	 * Filter whether FoA Cleaner enables the keyboard shortcut search modal.
	 *
	 * @since 1.1.0
	 *
	 * @param bool $enabled Default true.
	 */
	return (bool) apply_filters( 'foa_cleaner_enable_search_modal', $enabled );
}

/**
 * Check whether optional Jetpack Portfolio support is currently active.
 *
 * Read-only check against declared `jetpack-portfolio` theme support and
 * Jetpack's own `jetpack_portfolio` option (FoA Cleaner never mutates
 * third-party plugin options).
 *
 * @since 1.1.0
 *
 * @return bool True when Jetpack Portfolio support is active.
 */
function foa_cleaner_is_jetpack_portfolio_enabled(): bool {
	if ( ! foa_cleaner_is_jetpack_active() ) {
		return false;
	}

	$jp_value = get_option( 'jetpack_portfolio', '' );

	return post_type_exists( 'jetpack-portfolio' )
		|| '1' === (string) $jp_value
		|| true === $jp_value;
}

/**
 * Sanitize theme options before saving to the database.
 *
 * @since 0.1.0
 *
 * @param mixed $input Raw submitted form values.
 * @return array{default_color_mode: string, enable_motion: bool, toc_mode: string} Sanitized option array.
 */
function foa_cleaner_sanitize_options( $input ): array {
	$defaults = foa_cleaner_option_defaults();

	if ( ! is_array( $input ) ) {
		return $defaults;
	}

	$allowed_modes = array( 'auto', 'system', 'light', 'dark' );
	$mode          = isset( $input['default_color_mode'] ) ? sanitize_key( (string) $input['default_color_mode'] ) : $defaults['default_color_mode'];

	$allowed_toc = array( 'off', 'long', 'always' );
	$toc_mode    = isset( $input['toc_mode'] ) ? sanitize_key( (string) $input['toc_mode'] ) : $defaults['toc_mode'];

	return array(
		'default_color_mode'  => in_array( $mode, $allowed_modes, true ) ? $mode : $defaults['default_color_mode'],
		'enable_motion'       => ! empty( $input['enable_motion'] ),
		'toc_mode'            => in_array( $toc_mode, $allowed_toc, true ) ? $toc_mode : $defaults['toc_mode'],
		'enable_search_modal' => ! empty( $input['enable_search_modal'] ),
	);
}

/**
 * Register the FoA Cleaner settings, section, and fields.
 *
 * @since 0.1.0
 */
function foa_cleaner_register_settings(): void {
	register_setting(
		'foa_cleaner_settings_group',
		FOA_CLEANER_OPTION_KEY,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'foa_cleaner_sanitize_options',
			'default'           => foa_cleaner_option_defaults(),
		)
	);

	add_settings_section(
		'foa_cleaner_general_section',
		__( 'Appearance & Experience', 'foa-cleaner' ),
		'foa_cleaner_render_general_section_intro',
		'foa-cleaner-options'
	);

	add_settings_field(
		'foa_cleaner_default_color_mode',
		__( 'Default Color Mode', 'foa-cleaner' ),
		'foa_cleaner_render_color_mode_field',
		'foa-cleaner-options',
		'foa_cleaner_general_section',
		array( 'label_for' => 'foa-cleaner-default-color-mode' )
	);

	add_settings_field(
		'foa_cleaner_enable_motion',
		__( 'Micro-Animations', 'foa-cleaner' ),
		'foa_cleaner_render_motion_field',
		'foa-cleaner-options',
		'foa_cleaner_general_section',
		array( 'label_for' => 'foa-cleaner-enable-motion' )
	);

	add_settings_field(
		'foa_cleaner_toc_mode',
		__( 'Table of Contents', 'foa-cleaner' ),
		'foa_cleaner_render_toc_mode_field',
		'foa-cleaner-options',
		'foa_cleaner_general_section',
		array( 'label_for' => 'foa-cleaner-toc-mode' )
	);

	add_settings_field(
		'foa_cleaner_enable_search_modal',
		__( 'Quick Search Shortcut', 'foa-cleaner' ),
		'foa_cleaner_render_search_modal_field',
		'foa-cleaner-options',
		'foa_cleaner_general_section',
		array( 'label_for' => 'foa-cleaner-enable-search-modal' )
	);

	add_settings_section(
		'foa_cleaner_integrations_section',
		__( 'Optional Integrations', 'foa-cleaner' ),
		'foa_cleaner_render_integrations_section_intro',
		'foa-cleaner-options'
	);

	add_settings_field(
		'foa_cleaner_enable_jetpack_portfolio',
		__( 'Jetpack Portfolio', 'foa-cleaner' ),
		'foa_cleaner_render_jetpack_portfolio_field',
		'foa-cleaner-options',
		'foa_cleaner_integrations_section'
	);
}
add_action( 'admin_init', 'foa_cleaner_register_settings' );

/**
 * Align options.php save capability with the Appearance → FoA Cleaner screen capability.
 *
 * @since 1.1.1
 *
 * @return string Required capability (`edit_theme_options`).
 */
function foa_cleaner_settings_capability(): string {
	return 'edit_theme_options';
}
add_filter( 'option_page_capability_foa_cleaner_settings_group', 'foa_cleaner_settings_capability' );

/**
 * Add the Appearance → FoA Cleaner submenu page.
 *
 * @since 0.1.0
 */
function foa_cleaner_add_options_page(): void {
	/**
	 * Filter the Appearance submenu title for the theme settings screen.
	 *
	 * @since 1.1.0
	 *
	 * @param string $menu_title Default menu title.
	 */
	$menu_title = (string) apply_filters( 'foa_cleaner_admin_menu_title', __( 'FoA Cleaner', 'foa-cleaner' ) );

	/**
	 * Filter the page title for the theme settings screen.
	 *
	 * @since 1.1.0
	 *
	 * @param string $page_title Default page title.
	 */
	$page_title = (string) apply_filters( 'foa_cleaner_admin_page_title', __( 'FoA Cleaner Settings', 'foa-cleaner' ) );

	add_theme_page(
		$page_title,
		$menu_title,
		'edit_theme_options',
		'foa-cleaner-options',
		'foa_cleaner_render_options_page'
	);
}
add_action( 'admin_menu', 'foa_cleaner_add_options_page' );

/**
 * Render the settings section description.
 *
 * @since 0.1.0
 */
function foa_cleaner_render_general_section_intro(): void {
	echo '<p>' . esc_html__( 'Configure standalone appearance defaults and motion preferences. Typography, colors, and layouts are managed directly in the Site Editor.', 'foa-cleaner' ) . '</p>';
}

/**
 * Render the Default Color Mode select control.
 *
 * @since 0.1.0
 */
function foa_cleaner_render_color_mode_field(): void {
	$current = foa_cleaner_get_default_color_mode();
	$choices = array(
		'auto'   => __( 'Auto (match active style variation)', 'foa-cleaner' ),
		'light'  => __( 'Light', 'foa-cleaner' ),
		'system' => __( 'System (follow visitor OS preference)', 'foa-cleaner' ),
		'dark'   => __( 'Dark', 'foa-cleaner' ),
	);

	echo '<select id="foa-cleaner-default-color-mode" name="' . esc_attr( FOA_CLEANER_OPTION_KEY ) . '[default_color_mode]">';
	foreach ( $choices as $value => $label ) {
		printf(
			'<option value="%1$s"%2$s>%3$s</option>',
			esc_attr( $value ),
			selected( $current, $value, false ),
			esc_html( $label )
		);
	}
	echo '</select>';

	if ( foa_cleaner_vibetiles_active() ) {
		echo '<p class="description">' . esc_html__( 'Vibetiles is currently active and manages live light/dark switching on the frontend.', 'foa-cleaner' ) . '</p>';
	} else {
		echo '<p class="description">' . esc_html__( 'Applies to first-time visitors before they use the header light/dark switcher.', 'foa-cleaner' ) . '</p>';
	}
}

/**
 * Render the Micro-Animations checkbox control.
 *
 * @since 0.1.0
 */
function foa_cleaner_render_motion_field(): void {
	$options = foa_cleaner_get_options();
	$checked = ! empty( $options['enable_motion'] );

	printf(
		'<label for="foa-cleaner-enable-motion"><input type="checkbox" id="foa-cleaner-enable-motion" name="%1$s[enable_motion]" value="1"%2$s /> %3$s</label>',
		esc_attr( FOA_CLEANER_OPTION_KEY ),
		checked( $checked, true, false ),
		esc_html__( 'Enable subtle scroll-reveal and interaction micro-animations', 'foa-cleaner' )
	);
	echo '<p class="description">' . esc_html__( 'Always disabled automatically for visitors who prefer reduced motion in their OS settings.', 'foa-cleaner' ) . '</p>';
}

/**
 * Render the Auto-Generated Table of Contents mode select control.
 *
 * @since 1.1.0
 */
function foa_cleaner_render_toc_mode_field(): void {
	$current = foa_cleaner_get_toc_mode();
	$choices = array(
		'long'   => __( 'Long posts only (4+ headings or 2,500+ characters)', 'foa-cleaner' ),
		'always' => __( 'Always on (any post with 2+ headings)', 'foa-cleaner' ),
		'off'    => __( 'Off', 'foa-cleaner' ),
	);

	echo '<select id="foa-cleaner-toc-mode" name="' . esc_attr( FOA_CLEANER_OPTION_KEY ) . '[toc_mode]">';
	foreach ( $choices as $value => $label ) {
		printf(
			'<option value="%1$s"%2$s>%3$s</option>',
			esc_attr( $value ),
			selected( $current, $value, false ),
			esc_html( $label )
		);
	}
	echo '</select>';
	echo '<p class="description">' . esc_html__( 'Automatically generates an H2/H3 Table of Contents on single blog posts: sticky margin rail on wide desktops (1520px+) and collapsible card on smaller screens.', 'foa-cleaner' ) . '</p>';
}

/**
 * Render the Quick Search Shortcut checkbox control.
 *
 * @since 1.1.0
 */
function foa_cleaner_render_search_modal_field(): void {
	$options = foa_cleaner_get_options();
	$checked = ! empty( $options['enable_search_modal'] );

	printf(
		'<label for="foa-cleaner-enable-search-modal"><input type="checkbox" id="foa-cleaner-enable-search-modal" name="%1$s[enable_search_modal]" value="1"%2$s /> %3$s</label>',
		esc_attr( FOA_CLEANER_OPTION_KEY ),
		checked( $checked, true, false ),
		esc_html__( 'Enable keyboard quick-search overlay (/ or Cmd/Ctrl+K)', 'foa-cleaner' )
	);
	echo '<p class="description">' . esc_html__( 'Opens a clean native dialog wrapping WordPress search when visitors press / or Cmd/Ctrl+K outside text fields.', 'foa-cleaner' ) . '</p>';
}

/**
 * Render the Optional Integrations section description.
 *
 * @since 1.1.0
 */
function foa_cleaner_render_integrations_section_intro(): void {
	echo '<p>' . esc_html__( 'FoA Cleaner has zero required plugins. Enable optional integrations below only if you use them on your site.', 'foa-cleaner' ) . '</p>';
}

/**
 * Render the Jetpack Portfolio read-only status & Jetpack settings link.
 *
 * @since 1.1.0
 */
function foa_cleaner_render_jetpack_portfolio_field(): void {
	$jetpack_active = foa_cleaner_is_jetpack_active();
	$enabled        = $jetpack_active && foa_cleaner_is_jetpack_portfolio_enabled();
	$settings_url   = admin_url( 'admin.php?page=jetpack#/writing' );

	if ( ! $jetpack_active ) {
		echo '<span class="foa-plugin-badge is-optional">' . esc_html__( 'Jetpack Inactive', 'foa-cleaner' ) . '</span>';
		foa_cleaner_render_jetpack_inline_action();
		echo '<p class="description">' . esc_html__( 'Install and activate Jetpack to enable Portfolio Projects, or build portfolios natively using Pages and FoA Cleaner portfolio patterns.', 'foa-cleaner' ) . '</p>';
		return;
	}

	printf(
		'<span class="foa-plugin-badge %1$s">%2$s</span> <a href="%3$s" class="foa-inline-plugin-action">%4$s</a>',
		$enabled ? 'is-active' : 'is-optional',
		$enabled ? esc_html__( 'Enabled in Jetpack', 'foa-cleaner' ) : esc_html__( 'Disabled in Jetpack', 'foa-cleaner' ),
		esc_url( $settings_url ),
		esc_html__( 'Configure in Jetpack Settings → Writing →', 'foa-cleaner' )
	);

	echo '<p class="description">' . esc_html__( 'Managed in Jetpack Settings → Writing (Custom content types → Portfolios). When enabled, FoA Cleaner automatically activates its portfolio archive and single project templates.', 'foa-cleaner' ) . '</p>';
}

/**
 * Render the Appearance → FoA Cleaner settings page.
 *
 * Supports optional extension tabs via `foa_cleaner_admin_tabs` and
 * `foa_cleaner_admin_tab_{$slug}` while rendering a clean single-screen UI
 * when no extra tabs are registered.
 *
 * @since 0.1.0
 */
function foa_cleaner_render_options_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	/**
	 * Filter the page heading displayed on the theme settings screen.
	 *
	 * @since 1.1.0
	 *
	 * @param string $page_title Default heading text.
	 */
	$page_title = (string) apply_filters( 'foa_cleaner_admin_page_title', __( 'FoA Cleaner Settings', 'foa-cleaner' ) );

	/**
	 * Filter the tabs registered on the theme settings screen.
	 *
	 * @since 1.1.0
	 *
	 * @param array<string, string> $tabs Tab slug => translated label.
	 */
	$tabs = (array) apply_filters(
		'foa_cleaner_admin_tabs',
		array(
			'general' => __( 'General', 'foa-cleaner' ),
		)
	);

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation tab selection.
	$requested_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'general';
	$active_tab    = isset( $tabs[ $requested_tab ] ) ? $requested_tab : 'general';
	?>
	<div class="wrap">
		<h1><?php echo esc_html( $page_title ); ?></h1>
		<?php if ( count( $tabs ) > 1 ) : ?>
			<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Settings sections', 'foa-cleaner' ); ?>">
				<?php foreach ( $tabs as $tab_slug => $tab_label ) : ?>
					<?php
					$tab_url   = add_query_arg(
						array(
							'page' => 'foa-cleaner-options',
							'tab'  => $tab_slug,
						),
						admin_url( 'themes.php' )
					);
					$tab_class = $active_tab === $tab_slug ? 'nav-tab nav-tab-active' : 'nav-tab';
					?>
					<a href="<?php echo esc_url( $tab_url ); ?>" class="<?php echo esc_attr( $tab_class ); ?>">
						<?php echo esc_html( (string) $tab_label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<?php settings_errors(); ?>

		<?php if ( 'general' === $active_tab ) : ?>
			<?php foa_cleaner_render_recommended_plugins_panel(); ?>
			<?php foa_cleaner_render_vibetiles_panel(); ?>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'foa_cleaner_settings_group' );
				do_settings_sections( 'foa-cleaner-options' );
				submit_button();
				?>
			</form>
		<?php else : ?>
			<?php
			/**
			 * Render a registered custom tab on the FoA Cleaner settings screen.
			 *
			 * @since 1.1.0
			 */
			do_action( 'foa_cleaner_admin_tab_' . $active_tab );
			?>
		<?php endif; ?>
	</div>
	<?php
}
