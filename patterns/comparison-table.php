<?php
/**
 * Title: Side-by-Side Comparison Table
 * Slug: foa-cleaner/comparison-table
 * Categories: foa-cleaner-sections
 * Keywords: comparison, table, contrast, vs
 * Viewport Width: 1280
 *
 * @package FoA_Cleaner
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|4-xl","right":"var:preset|spacing|md","bottom":"var:preset|spacing|4-xl","left":"var:preset|spacing|md"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--4-xl);padding-right:var(--wp--preset--spacing--md);padding-bottom:var(--wp--preset--spacing--4-xl);padding-left:var(--wp--preset--spacing--md)">
	<!-- wp:group {"align":"wide","className":"foa-reveal","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|2-xl"},"blockGap":"var:preset|spacing|xs"}},"layout":{"type":"default"}} -->
	<div class="wp-block-group alignwide foa-reveal" style="margin-bottom:var(--wp--preset--spacing--2-xl)">
		<!-- wp:paragraph {"className":"is-style-overline"} -->
		<p class="is-style-overline"><?php esc_html_e( 'Comparison', 'foa-cleaner' ); ?></p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"level":2,"className":"foa-display-heading"} -->
		<h2 class="wp-block-heading foa-display-heading"><?php esc_html_e( 'A clearer way to build.', 'foa-cleaner' ); ?></h2>
		<!-- /wp:heading -->
	</div>
	<!-- /wp:group -->

	<!-- wp:table {"align":"wide","className":"is-style-comparison foa-reveal"} -->
	<figure class="wp-block-table alignwide is-style-comparison foa-reveal">
		<table>
			<thead>
				<tr>
					<th><?php esc_html_e( 'Dimension', 'foa-cleaner' ); ?></th>
					<th><?php esc_html_e( 'Legacy Stack', 'foa-cleaner' ); ?></th>
					<th><?php esc_html_e( 'Modern Workflow', 'foa-cleaner' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td><strong><?php esc_html_e( 'Content Portability', 'foa-cleaner' ); ?></strong></td>
					<td><?php esc_html_e( 'Proprietary widgets & lock-in', 'foa-cleaner' ); ?></td>
					<td><?php esc_html_e( 'Open standards & native blocks', 'foa-cleaner' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'Typography & Privacy', 'foa-cleaner' ); ?></strong></td>
					<td><?php esc_html_e( 'External third-party font CDNs', 'foa-cleaner' ); ?></td>
					<td><?php esc_html_e( 'Self-hosted variable web fonts', 'foa-cleaner' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'Appearance & Modes', 'foa-cleaner' ); ?></strong></td>
					<td><?php esc_html_e( 'Manual overrides or flash on load', 'foa-cleaner' ); ?></td>
					<td><?php esc_html_e( 'Instant light & dark token system', 'foa-cleaner' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'Performance Budget', 'foa-cleaner' ); ?></strong></td>
					<td><?php esc_html_e( 'Monolithic scripts loaded everywhere', 'foa-cleaner' ); ?></td>
					<td><?php esc_html_e( 'Conditional assets loaded only when needed', 'foa-cleaner' ); ?></td>
				</tr>
			</tbody>
		</table>
	</figure>
	<!-- /wp:table -->
</div>
<!-- /wp:group -->
