<?php
/**
 * Title: Three-Tier Pricing Table
 * Slug: foa-cleaner/pricing
 * Categories: foa-cleaner-sections
 * Keywords: pricing, plans, tiers, saas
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
		<p class="is-style-overline"><?php esc_html_e( 'Pricing', 'foa-cleaner' ); ?></p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"level":2,"className":"foa-display-heading"} -->
		<h2 class="wp-block-heading foa-display-heading"><?php esc_html_e( 'Simple, transparent plans.', 'foa-cleaner' ); ?></h2>
		<!-- /wp:heading -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"wide","className":"foa-pricing-matrix foa-reveal","layout":{"type":"default"}} -->
	<div class="wp-block-group alignwide foa-pricing-matrix foa-reveal">
		<!-- wp:columns -->
		<div class="wp-block-columns">
			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"foa-pricing-card","style":{"spacing":{"blockGap":"var:preset|spacing|lg"}},"layout":{"type":"default"}} -->
				<div class="wp-block-group foa-pricing-card">
					<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|xs"}},"layout":{"type":"default"}} -->
					<div class="wp-block-group">
						<!-- wp:paragraph {"className":"is-style-overline"} -->
						<p class="is-style-overline"><?php esc_html_e( 'Starter', 'foa-cleaner' ); ?></p>
						<!-- /wp:paragraph -->
						<!-- wp:paragraph {"className":"foa-pricing-amount"} -->
						<p class="foa-pricing-amount"><?php esc_html_e( '$0', 'foa-cleaner' ); ?></p>
						<!-- /wp:paragraph -->
						<!-- wp:paragraph {"textColor":"contrast-secondary","fontSize":"sm"} -->
						<p class="has-contrast-secondary-color has-text-color has-sm-font-size"><?php esc_html_e( 'For solo makers, personal workspaces, and early-stage projects.', 'foa-cleaner' ); ?></p>
						<!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->

					<!-- wp:list {"className":"is-style-checklist","fontSize":"sm"} -->
					<ul class="wp-block-list is-style-checklist has-sm-font-size">
						<!-- wp:list-item -->
						<li><?php esc_html_e( 'Up to 3 active workspaces', 'foa-cleaner' ); ?></li>
						<!-- /wp:list-item -->
						<!-- wp:list-item -->
						<li><?php esc_html_e( 'Real-time sync & version history', 'foa-cleaner' ); ?></li>
						<!-- /wp:list-item -->
						<!-- wp:list-item -->
						<li><?php esc_html_e( 'Community forum & email support', 'foa-cleaner' ); ?></li>
						<!-- /wp:list-item -->
					</ul>
					<!-- /wp:list -->

					<!-- wp:buttons -->
					<div class="wp-block-buttons">
						<!-- wp:button {"width":100,"className":"is-style-ghost"} -->
						<div class="wp-block-button has-custom-width wp-block-button__width-100 is-style-ghost"><a class="wp-block-button__link wp-element-button" href="#"><?php esc_html_e( 'Choose Starter', 'foa-cleaner' ); ?></a></div>
						<!-- /wp:button -->
					</div>
					<!-- /wp:buttons -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"foa-pricing-card foa-pricing-featured","style":{"spacing":{"blockGap":"var:preset|spacing|lg"}},"layout":{"type":"default"}} -->
				<div class="wp-block-group foa-pricing-card foa-pricing-featured">
					<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|xs"}},"layout":{"type":"default"}} -->
					<div class="wp-block-group">
						<!-- wp:group {"layout":{"type":"flex","justifyContent":"space-between","verticalAlignment":"center","flexWrap":"wrap"}} -->
						<div class="wp-block-group">
							<!-- wp:paragraph {"className":"is-style-overline"} -->
							<p class="is-style-overline"><?php esc_html_e( 'Studio', 'foa-cleaner' ); ?></p>
							<!-- /wp:paragraph -->
							<!-- wp:paragraph {"className":"is-style-pill foa-pricing-badge"} -->
							<p class="is-style-pill foa-pricing-badge"><?php esc_html_e( 'Most Popular', 'foa-cleaner' ); ?></p>
							<!-- /wp:paragraph -->
						</div>
						<!-- /wp:group -->
						<!-- wp:paragraph {"className":"foa-pricing-amount"} -->
						<p class="foa-pricing-amount"><?php esc_html_e( '$49', 'foa-cleaner' ); ?></p>
						<!-- /wp:paragraph -->
						<!-- wp:paragraph {"textColor":"contrast-secondary","fontSize":"sm"} -->
						<p class="has-contrast-secondary-color has-text-color has-sm-font-size"><?php esc_html_e( 'For growing product teams and independent design studios.', 'foa-cleaner' ); ?></p>
						<!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->

					<!-- wp:list {"className":"is-style-checklist","fontSize":"sm"} -->
					<ul class="wp-block-list is-style-checklist has-sm-font-size">
						<!-- wp:list-item -->
						<li><?php esc_html_e( 'Everything in Starter', 'foa-cleaner' ); ?></li>
						<!-- /wp:list-item -->
						<!-- wp:list-item -->
						<li><?php esc_html_e( 'Unlimited projects & team seats', 'foa-cleaner' ); ?></li>
						<!-- /wp:list-item -->
						<!-- wp:list-item -->
						<li><?php esc_html_e( 'Priority onboarding & API access', 'foa-cleaner' ); ?></li>
						<!-- /wp:list-item -->
					</ul>
					<!-- /wp:list -->

					<!-- wp:buttons -->
					<div class="wp-block-buttons">
						<!-- wp:button {"width":100,"className":"is-style-accent"} -->
						<div class="wp-block-button has-custom-width wp-block-button__width-100 is-style-accent"><a class="wp-block-button__link wp-element-button" href="#"><?php esc_html_e( 'Choose Studio', 'foa-cleaner' ); ?></a></div>
						<!-- /wp:button -->
					</div>
					<!-- /wp:buttons -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"foa-pricing-card","style":{"spacing":{"blockGap":"var:preset|spacing|lg"}},"layout":{"type":"default"}} -->
				<div class="wp-block-group foa-pricing-card">
					<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|xs"}},"layout":{"type":"default"}} -->
					<div class="wp-block-group">
						<!-- wp:paragraph {"className":"is-style-overline"} -->
						<p class="is-style-overline"><?php esc_html_e( 'Enterprise', 'foa-cleaner' ); ?></p>
						<!-- /wp:paragraph -->
						<!-- wp:paragraph {"className":"foa-pricing-amount"} -->
						<p class="foa-pricing-amount"><?php esc_html_e( 'Custom', 'foa-cleaner' ); ?></p>
						<!-- /wp:paragraph -->
						<!-- wp:paragraph {"textColor":"contrast-secondary","fontSize":"sm"} -->
						<p class="has-contrast-secondary-color has-text-color has-sm-font-size"><?php esc_html_e( 'For multi-brand organizations with custom compliance needs.', 'foa-cleaner' ); ?></p>
						<!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->

					<!-- wp:list {"className":"is-style-checklist","fontSize":"sm"} -->
					<ul class="wp-block-list is-style-checklist has-sm-font-size">
						<!-- wp:list-item -->
						<li><?php esc_html_e( 'Single sign-on & audit logs', 'foa-cleaner' ); ?></li>
						<!-- /wp:list-item -->
						<!-- wp:list-item -->
						<li><?php esc_html_e( 'Dedicated environment & SLA', 'foa-cleaner' ); ?></li>
						<!-- /wp:list-item -->
						<!-- wp:list-item -->
						<li><?php esc_html_e( 'Quarterly architecture reviews', 'foa-cleaner' ); ?></li>
						<!-- /wp:list-item -->
					</ul>
					<!-- /wp:list -->

					<!-- wp:buttons -->
					<div class="wp-block-buttons">
						<!-- wp:button {"width":100,"className":"is-style-ghost"} -->
						<div class="wp-block-button has-custom-width wp-block-button__width-100 is-style-ghost"><a class="wp-block-button__link wp-element-button" href="#"><?php esc_html_e( 'Contact sales', 'foa-cleaner' ); ?></a></div>
						<!-- /wp:button -->
					</div>
					<!-- /wp:buttons -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->
		</div>
		<!-- /wp:columns -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
