<?php
/**
 * Title: FAQ Accordion
 * Slug: foa-cleaner/faq-accordion
 * Categories: foa-cleaner-sections
 * Keywords: faq, accordion, questions, details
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
	<!-- wp:columns {"align":"wide","className":"foa-reveal","style":{"spacing":{"blockGap":{"top":"var:preset|spacing|xl","left":"var:preset|spacing|2-xl"}}}} -->
	<div class="wp-block-columns alignwide foa-reveal">
		<!-- wp:column {"width":"34%"} -->
		<div class="wp-block-column" style="flex-basis:34%">
			<!-- wp:paragraph {"className":"is-style-overline"} -->
			<p class="is-style-overline"><?php esc_html_e( 'FAQ', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:heading {"level":2,"fontSize":"2-xl"} -->
			<h2 class="wp-block-heading has-2-xl-font-size"><?php esc_html_e( 'Common questions.', 'foa-cleaner' ); ?></h2>
			<!-- /wp:heading -->
			<!-- wp:paragraph {"textColor":"contrast-secondary","fontSize":"sm"} -->
			<p class="has-contrast-secondary-color has-text-color has-sm-font-size"><?php esc_html_e( 'Built with native HTML details blocks so every answer is accessible without extra JavaScript.', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"width":"66%","className":"foa-reveal-stagger"} -->
		<div class="wp-block-column foa-reveal-stagger" style="flex-basis:66%">
			<!-- wp:details {"className":"is-style-clean-accordion"} -->
			<details class="wp-block-details is-style-clean-accordion"><summary><?php esc_html_e( 'How quickly can our team get started?', 'foa-cleaner' ); ?></summary><!-- wp:paragraph {"textColor":"contrast-secondary"} -->
			<p class="has-contrast-secondary-color has-text-color"><?php esc_html_e( 'Most teams launch within a single afternoon. Start with the default structure, invite collaborators, and tailor sections as your roadmap evolves.', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->

			<!-- wp:details {"className":"is-style-clean-accordion"} -->
			<details class="wp-block-details is-style-clean-accordion"><summary><?php esc_html_e( 'Can we change plans or cancel at any time?', 'foa-cleaner' ); ?></summary><!-- wp:paragraph {"textColor":"contrast-secondary"} -->
			<p class="has-contrast-secondary-color has-text-color"><?php esc_html_e( 'Yes. Upgrade, downgrade, or pause directly from your workspace billing settings with zero lock-in and prorated billing.', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->

			<!-- wp:details {"className":"is-style-clean-accordion"} -->
			<details class="wp-block-details is-style-clean-accordion"><summary><?php esc_html_e( 'How is customer data stored and protected?', 'foa-cleaner' ); ?></summary><!-- wp:paragraph {"textColor":"contrast-secondary"} -->
			<p class="has-contrast-secondary-color has-text-color"><?php esc_html_e( 'All workspace data is encrypted in transit and at rest, with daily automated backups and role-based access controls included on every tier.', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->

			<!-- wp:details {"className":"is-style-clean-accordion"} -->
			<details class="wp-block-details is-style-clean-accordion"><summary><?php esc_html_e( 'Do you support exporting our content later?', 'foa-cleaner' ); ?></summary><!-- wp:paragraph {"textColor":"contrast-secondary"} -->
			<p class="has-contrast-secondary-color has-text-color"><?php esc_html_e( 'Every document and asset can be exported in open standard formats at any time, ensuring your work always remains portable.', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
