<?php
/**
 * Title: Big Stats Grid
 * Slug: foa-cleaner/stats-grid
 * Categories: foa-cleaner-sections
 * Keywords: stats, metrics, numbers, kpi
 * Viewport Width: 1280
 *
 * @package FoA_Cleaner
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:group {"align":"full","backgroundColor":"base","style":{"spacing":{"padding":{"top":"var:preset|spacing|4-xl","right":"var:preset|spacing|md","bottom":"var:preset|spacing|4-xl","left":"var:preset|spacing|md"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-base-background-color has-background" style="padding-top:var(--wp--preset--spacing--4-xl);padding-right:var(--wp--preset--spacing--md);padding-bottom:var(--wp--preset--spacing--4-xl);padding-left:var(--wp--preset--spacing--md)">
	<!-- wp:columns {"align":"wide","className":"foa-stats-columns foa-reveal-stagger"} -->
	<div class="wp-block-columns alignwide foa-stats-columns foa-reveal-stagger">
		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:paragraph {"className":"foa-stat-number"} -->
			<p class="foa-stat-number"><?php esc_html_e( '100', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"className":"foa-stat-label"} -->
			<p class="foa-stat-label"><?php esc_html_e( 'Lighthouse performance', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"className":"foa-stat-sub"} -->
			<p class="foa-stat-sub"><?php esc_html_e( 'Self-hosted variable fonts and conditional vanilla scripts keep payloads thin.', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:paragraph {"className":"foa-stat-number"} -->
			<p class="foa-stat-number"><?php esc_html_e( '0', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"className":"foa-stat-label"} -->
			<p class="foa-stat-label"><?php esc_html_e( 'third-party trackers', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"className":"foa-stat-sub"} -->
			<p class="foa-stat-sub"><?php esc_html_e( 'No external font CDNs, no icon fonts, and no external JavaScript frameworks.', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:paragraph {"className":"foa-stat-number"} -->
			<p class="foa-stat-number"><?php esc_html_e( '15+', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"className":"foa-stat-label"} -->
			<p class="foa-stat-label"><?php esc_html_e( 'core block patterns', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"className":"foa-stat-sub"} -->
			<p class="foa-stat-sub"><?php esc_html_e( 'Every layout is built exclusively from native WordPress blocks with zero lock-in.', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
