<?php
/**
 * Title: Feature Cards Grid
 * Slug: foa-cleaner/features-grid
 * Categories: foa-cleaner-sections
 * Keywords: features, cards, grid, benefits
 * Viewport Width: 1280
 *
 * @package FoA_Cleaner
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:group {"align":"full","backgroundColor":"surface","style":{"spacing":{"padding":{"top":"var:preset|spacing|4-xl","right":"var:preset|spacing|md","bottom":"var:preset|spacing|4-xl","left":"var:preset|spacing|md"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-surface-background-color has-background" style="padding-top:var(--wp--preset--spacing--4-xl);padding-right:var(--wp--preset--spacing--md);padding-bottom:var(--wp--preset--spacing--4-xl);padding-left:var(--wp--preset--spacing--md)">
	<!-- wp:columns {"verticalAlignment":"bottom","align":"wide","className":"foa-section-split-head foa-reveal","style":{"spacing":{"blockGap":{"top":"var:preset|spacing|lg","left":"var:preset|spacing|2-xl"}}}} -->
	<div class="wp-block-columns alignwide are-vertically-aligned-bottom foa-section-split-head foa-reveal">
		<!-- wp:column {"verticalAlignment":"bottom"} -->
		<div class="wp-block-column is-vertically-aligned-bottom">
			<!-- wp:paragraph {"className":"is-style-overline"} -->
			<p class="is-style-overline"><?php esc_html_e( 'Capabilities', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:heading {"level":2,"className":"foa-display-heading"} -->
			<h2 class="wp-block-heading foa-display-heading"><?php esc_html_e( 'Everything essential, nothing extraneous.', 'foa-cleaner' ); ?></h2>
			<!-- /wp:heading -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"verticalAlignment":"bottom"} -->
		<div class="wp-block-column is-vertically-aligned-bottom">
			<!-- wp:paragraph {"textColor":"contrast-secondary","className":"foa-section-split-intro"} -->
			<p class="has-contrast-secondary-color has-text-color foa-section-split-intro"><?php esc_html_e( 'Six focused capabilities built directly on native WordPress architecture — no page builders, no runtime weight.', 'foa-cleaner' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->

	<!-- wp:group {"align":"wide","className":"foa-hairline-matrix foa-reveal","layout":{"type":"default"}} -->
	<div class="wp-block-group alignwide foa-hairline-matrix foa-reveal">
		<!-- wp:columns -->
		<div class="wp-block-columns">
			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"foa-feature-cell","layout":{"type":"default"}} -->
				<div class="wp-block-group foa-feature-cell">
					<!-- wp:html -->
					<div class="foa-feature-icon-wrap"><?php echo foa_cleaner_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped SVG helper. ?></div>
					<!-- /wp:html -->
					<!-- wp:group {"className":"foa-feature-cell-body","layout":{"type":"default"}} -->
					<div class="wp-block-group foa-feature-cell-body">
						<!-- wp:heading {"level":3,"fontSize":"lg"} -->
						<h3 class="wp-block-heading has-lg-font-size"><?php esc_html_e( 'Full Site Editing', 'foa-cleaner' ); ?></h3>
						<!-- /wp:heading -->
						<!-- wp:paragraph {"textColor":"contrast-secondary","fontSize":"sm"} -->
						<p class="has-contrast-secondary-color has-text-color has-sm-font-size"><?php esc_html_e( 'Edit headers, footers, templates, and typography visually without touching PHP.', 'foa-cleaner' ); ?></p>
						<!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"foa-feature-cell","layout":{"type":"default"}} -->
				<div class="wp-block-group foa-feature-cell">
					<!-- wp:html -->
					<div class="foa-feature-icon-wrap"><?php echo foa_cleaner_icon( 'sun-moon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped SVG helper. ?></div>
					<!-- /wp:html -->
					<!-- wp:group {"className":"foa-feature-cell-body","layout":{"type":"default"}} -->
					<div class="wp-block-group foa-feature-cell-body">
						<!-- wp:heading {"level":3,"fontSize":"lg"} -->
						<h3 class="wp-block-heading has-lg-font-size"><?php esc_html_e( 'Built-In Dark Mode', 'foa-cleaner' ); ?></h3>
						<!-- /wp:heading -->
						<!-- wp:paragraph {"textColor":"contrast-secondary","fontSize":"sm"} -->
						<p class="has-contrast-secondary-color has-text-color has-sm-font-size"><?php esc_html_e( 'Flash-free light and dark switching out of the box, with graceful Vibetiles handoff.', 'foa-cleaner' ); ?></p>
						<!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"foa-feature-cell","layout":{"type":"default"}} -->
				<div class="wp-block-group foa-feature-cell">
					<!-- wp:html -->
					<div class="foa-feature-icon-wrap"><?php echo foa_cleaner_icon( 'zap' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped SVG helper. ?></div>
					<!-- /wp:html -->
					<!-- wp:group {"className":"foa-feature-cell-body","layout":{"type":"default"}} -->
					<div class="wp-block-group foa-feature-cell-body">
						<!-- wp:heading {"level":3,"fontSize":"lg"} -->
						<h3 class="wp-block-heading has-lg-font-size"><?php esc_html_e( 'Conditional Assets', 'foa-cleaner' ); ?></h3>
						<!-- /wp:heading -->
						<!-- wp:paragraph {"textColor":"contrast-secondary","fontSize":"sm"} -->
						<p class="has-contrast-secondary-color has-text-color has-sm-font-size"><?php esc_html_e( 'Copy-code, Focus Mode, and motion scripts load only where they are actually used.', 'foa-cleaner' ); ?></p>
						<!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->
		</div>
		<!-- /wp:columns -->

		<!-- wp:columns -->
		<div class="wp-block-columns">
			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"foa-feature-cell","layout":{"type":"default"}} -->
				<div class="wp-block-group foa-feature-cell">
					<!-- wp:html -->
					<div class="foa-feature-icon-wrap"><?php echo foa_cleaner_icon( 'book-open' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped SVG helper. ?></div>
					<!-- /wp:html -->
					<!-- wp:group {"className":"foa-feature-cell-body","layout":{"type":"default"}} -->
					<div class="wp-block-group foa-feature-cell-body">
						<!-- wp:heading {"level":3,"fontSize":"lg"} -->
						<h3 class="wp-block-heading has-lg-font-size"><?php esc_html_e( 'Editorial Focus Mode', 'foa-cleaner' ); ?></h3>
						<!-- /wp:heading -->
						<!-- wp:paragraph {"textColor":"contrast-secondary","fontSize":"sm"} -->
						<p class="has-contrast-secondary-color has-text-color has-sm-font-size"><?php esc_html_e( 'Readers can step chrome back with one click while tracking progress via a 1px top bar.', 'foa-cleaner' ); ?></p>
						<!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"foa-feature-cell","layout":{"type":"default"}} -->
				<div class="wp-block-group foa-feature-cell">
					<!-- wp:html -->
					<div class="foa-feature-icon-wrap"><?php echo foa_cleaner_icon( 'sliders-horizontal' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped SVG helper. ?></div>
					<!-- /wp:html -->
					<!-- wp:group {"className":"foa-feature-cell-body","layout":{"type":"default"}} -->
					<div class="wp-block-group foa-feature-cell-body">
						<!-- wp:heading {"level":3,"fontSize":"lg"} -->
						<h3 class="wp-block-heading has-lg-font-size"><?php esc_html_e( 'Vibetiles Harmony', 'foa-cleaner' ); ?></h3>
						<!-- /wp:heading -->
						<!-- wp:paragraph {"textColor":"contrast-secondary","fontSize":"sm"} -->
						<p class="has-contrast-secondary-color has-text-color has-sm-font-size"><?php esc_html_e( 'Concrete hex tokens and standard landmarks let Vibetiles dial colors and fonts seamlessly.', 'foa-cleaner' ); ?></p>
						<!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"foa-feature-cell","layout":{"type":"default"}} -->
				<div class="wp-block-group foa-feature-cell">
					<!-- wp:html -->
					<div class="foa-feature-icon-wrap"><?php echo foa_cleaner_icon( 'shield-check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped SVG helper. ?></div>
					<!-- /wp:html -->
					<!-- wp:group {"className":"foa-feature-cell-body","layout":{"type":"default"}} -->
					<div class="wp-block-group foa-feature-cell-body">
						<!-- wp:heading {"level":3,"fontSize":"lg"} -->
						<h3 class="wp-block-heading has-lg-font-size"><?php esc_html_e( 'Accessible by Default', 'foa-cleaner' ); ?></h3>
						<!-- /wp:heading -->
						<!-- wp:paragraph {"textColor":"contrast-secondary","fontSize":"sm"} -->
						<p class="has-contrast-secondary-color has-text-color has-sm-font-size"><?php esc_html_e( 'Semantic landmarks, crisp focus rings, keyboard flows, and reduced-motion safeguards.', 'foa-cleaner' ); ?></p>
						<!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->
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
