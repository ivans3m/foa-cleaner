<?php
/**
 * Title: Changelog / Release Notes Timeline
 * Slug: foa-cleaner/changelog-timeline
 * Categories: foa-cleaner-editorial, foa-cleaner-sections
 * Keywords: changelog, releases, versions, updates, timeline, notes
 * Viewport Width: 1280
 *
 * @package FoA_Cleaner
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:group {"align":"full","className":"foa-reveal","style":{"spacing":{"padding":{"top":"var:preset|spacing|2-xl","right":"var:preset|spacing|md","bottom":"var:preset|spacing|3-xl","left":"var:preset|spacing|md"}}},"layout":{"type":"constrained","contentSize":"960px"}} -->
<div class="wp-block-group alignfull foa-reveal" style="padding-top:var(--wp--preset--spacing--2-xl);padding-right:var(--wp--preset--spacing--md);padding-bottom:var(--wp--preset--spacing--3-xl);padding-left:var(--wp--preset--spacing--md)">
	<!-- wp:columns {"className":"foa-changelog-entry","style":{"spacing":{"blockGap":{"top":"var:preset|spacing|md","left":"var:preset|spacing|2-xl"}}}} -->
	<div class="wp-block-columns foa-changelog-entry">
		<!-- wp:column {"width":"26%"} -->
		<div class="wp-block-column" style="flex-basis:26%">
			<!-- wp:group {"className":"foa-changelog-meta","layout":{"type":"default"}} -->
			<div class="wp-block-group foa-changelog-meta">
				<!-- wp:paragraph {"className":"is-style-pill"} -->
				<p class="is-style-pill"><?php esc_html_e( 'v1.1.0', 'foa-cleaner' ); ?></p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph {"className":"foa-changelog-date"} -->
				<p class="foa-changelog-date"><?php esc_html_e( 'October 2026', 'foa-cleaner' ); ?></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"width":"74%"} -->
		<div class="wp-block-column" style="flex-basis:74%">
			<!-- wp:heading {"level":2,"fontSize":"xl"} -->
			<h2 class="wp-block-heading has-xl-font-size"><?php esc_html_e( 'Faster asset loading, keyboard search, and reading controls.', 'foa-cleaner' ); ?></h2>
			<!-- /wp:heading -->

			<!-- wp:paragraph {"textColor":"contrast-secondary"} -->
			<p class="has-contrast-secondary-color has-text-color"><?php esc_html_e( 'A focused refinement release bringing native section styles, modular per-block CSS loading, and calmer long-form reading ergonomics.', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:paragraph {"className":"foa-changelog-group-label"} -->
			<p class="foa-changelog-group-label"><?php esc_html_e( 'Added', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:list {"className":"foa-changelog-list"} -->
			<ul class="wp-block-list foa-changelog-list">
				<!-- wp:list-item -->
				<li><?php esc_html_e( 'Command-style quick search overlay triggered with / or Cmd/Ctrl+K.', 'foa-cleaner' ); ?></li>
				<!-- /wp:list-item -->
				<!-- wp:list-item -->
				<li><?php esc_html_e( 'Focus Mode reading preferences popover for line width, size, and typeface.', 'foa-cleaner' ); ?></li>
				<!-- /wp:list-item -->
			</ul>
			<!-- /wp:list -->

			<!-- wp:paragraph {"className":"foa-changelog-group-label"} -->
			<p class="foa-changelog-group-label"><?php esc_html_e( 'Improved', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:list {"className":"foa-changelog-list"} -->
			<ul class="wp-block-list foa-changelog-list">
				<!-- wp:list-item -->
				<li><?php esc_html_e( 'Per-block conditional CSS delivery and cross-document view transitions.', 'foa-cleaner' ); ?></li>
				<!-- /wp:list-item -->
				<!-- wp:list-item -->
				<li><?php esc_html_e( 'Variation-aware dark mode accent preservation across all Global Style presets.', 'foa-cleaner' ); ?></li>
				<!-- /wp:list-item -->
			</ul>
			<!-- /wp:list -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->

	<!-- wp:columns {"className":"foa-changelog-entry","style":{"spacing":{"blockGap":{"top":"var:preset|spacing|md","left":"var:preset|spacing|2-xl"}}}} -->
	<div class="wp-block-columns foa-changelog-entry">
		<!-- wp:column {"width":"26%"} -->
		<div class="wp-block-column" style="flex-basis:26%">
			<!-- wp:group {"className":"foa-changelog-meta","layout":{"type":"default"}} -->
			<div class="wp-block-group foa-changelog-meta">
				<!-- wp:paragraph {"className":"is-style-pill"} -->
				<p class="is-style-pill"><?php esc_html_e( 'v1.0.0', 'foa-cleaner' ); ?></p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph {"className":"foa-changelog-date"} -->
				<p class="foa-changelog-date"><?php esc_html_e( 'September 2026', 'foa-cleaner' ); ?></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"width":"74%"} -->
		<div class="wp-block-column" style="flex-basis:74%">
			<!-- wp:heading {"level":2,"fontSize":"xl"} -->
			<h2 class="wp-block-heading has-xl-font-size"><?php esc_html_e( 'Initial public release.', 'foa-cleaner' ); ?></h2>
			<!-- /wp:heading -->

			<!-- wp:paragraph {"textColor":"contrast-secondary"} -->
			<p class="has-contrast-secondary-color has-text-color"><?php esc_html_e( 'Launched the core design system, self-hosted variable typography, standalone light/dark switcher, and complete native pattern library.', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:paragraph {"className":"foa-changelog-group-label"} -->
			<p class="foa-changelog-group-label"><?php esc_html_e( 'Highlights', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:list {"className":"foa-changelog-list"} -->
			<ul class="wp-block-list foa-changelog-list">
				<!-- wp:list-item -->
				<li><?php esc_html_e( 'Zero-dependency core block architecture with full RTL and 12 bundled translations.', 'foa-cleaner' ); ?></li>
				<!-- /wp:list-item -->
				<!-- wp:list-item -->
				<li><?php esc_html_e( 'Optional zero-dependency WooCommerce, Jetpack Portfolio, and Vibetiles harmony.', 'foa-cleaner' ); ?></li>
				<!-- /wp:list-item -->
			</ul>
			<!-- /wp:list -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
