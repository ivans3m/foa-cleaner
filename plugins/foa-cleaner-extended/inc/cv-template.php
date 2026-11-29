<?php
/**
 * CV / Resume block template, block style, pattern, conditional CSS, and frontend filters.
 *
 * - Registers the `page-cv` (`CV / Resume`) block template (WP 6.7+ `register_block_template`
 *   with a WP 6.6 compatibility fallback).
 * - Registers the `CV Document` (`is-style-cv`) core/group block style and
 *   `CV Header & Contact Strip` pattern.
 * - Conditionally enqueues `assets/css/cv.css` on CV pages and in the Block Editor.
 * - Tags trailing `<h2>Facts</h2>` headings (plus localized `cv-md/1.1` equivalents:
 *   Feiten, Fakten, Faits) on the frontend so CSS hides the private Facts archive
 *   without altering stored post content.
 * - Adds `download="cv.md"` to CV Markdown download links on the frontend.
 *
 * @package FoA_Cleaner_Extended
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the raw block template HTML for `page-cv`.
 *
 * @since 1.0.0
 *
 * @return string Block template markup.
 */
function foa_cleaner_ext_get_cv_template_content(): string {
	$file = FOA_CLEANER_EXT_DIR . 'templates/page-cv.html';
	if ( ! is_readable( $file ) ) {
		return '';
	}

	$content = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading bundled plugin template file.
	return is_string( $content ) ? $content : '';
}

/**
 * Register the `page-cv` block template, `is-style-cv` block style, and CV Header pattern.
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_register_cv_presentation(): void {
	if ( function_exists( 'register_block_template' ) ) {
		$content = foa_cleaner_ext_get_cv_template_content();
		if ( '' !== $content ) {
			register_block_template(
				'foa-cleaner-extended//page-cv',
				array(
					'title'       => __( 'CV / Resume', 'foa-cleaner-extended' ),
					'description' => __( 'Print-ready resume and CV layout styled for structured cv-md/1.1 documents and native core blocks.', 'foa-cleaner-extended' ),
					'content'     => $content,
					'post_types'  => array( 'page' ),
				)
			);
		}
	}

	if ( function_exists( 'register_block_style' ) ) {
		register_block_style(
			'core/group',
			array(
				'name'  => 'cv',
				'label' => __( 'CV Document', 'foa-cleaner-extended' ),
			)
		);
	}

	if ( function_exists( 'register_block_pattern' ) ) {
		$pattern_content = implode(
			"\n",
			array(
				'<!-- wp:group {"tagName":"header","className":"foa-cv-header","layout":{"type":"default"}} -->',
				'<header class="wp-block-group foa-cv-header">',
				'<!-- wp:group {"className":"foa-cv-header__top","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"top"}} -->',
				'<div class="wp-block-group foa-cv-header__top">',
				'<!-- wp:group {"style":{"spacing":{"blockGap":"0.25rem"}},"layout":{"type":"default"}} -->',
				'<div class="wp-block-group">',
				'<!-- wp:heading {"level":1,"className":"foa-cv-header__name","fontSize":"2-xl"} -->',
				'<h1 class="wp-block-heading foa-cv-header__name has-2-xl-font-size">' . esc_html__( 'Jane Doe', 'foa-cleaner-extended' ) . '</h1>',
				'<!-- /wp:heading -->',
				'<!-- wp:paragraph {"className":"foa-cv-header__headline is-style-lead"} -->',
				'<p class="foa-cv-header__headline is-style-lead">' . esc_html__( 'Senior Backend Engineer', 'foa-cleaner-extended' ) . '</p>',
				'<!-- /wp:paragraph -->',
				'</div>',
				'<!-- /wp:group -->',
				'<!-- wp:group {"className":"foa-cv-header__actions foa-cv-no-print","layout":{"type":"flex","orientation":"vertical","justifyContent":"center"}} -->',
				'<div class="wp-block-group foa-cv-header__actions foa-cv-no-print">',
				'<!-- wp:buttons -->',
				'<div class="wp-block-buttons">',
				'<!-- wp:button {"className":"is-style-ghost"} -->',
				'<div class="wp-block-button is-style-ghost"><a class="wp-block-button__link wp-element-button" href="#">' . esc_html__( 'Download PDF', 'foa-cleaner-extended' ) . '</a></div>',
				'<!-- /wp:button -->',
				'</div>',
				'<!-- /wp:buttons -->',
				'<!-- wp:paragraph {"align":"center","className":"foa-cv-header__md-link"} -->',
				'<p class="has-text-align-center foa-cv-header__md-link"><a href="#">' . esc_html__( 'Download CV.md', 'foa-cleaner-extended' ) . '</a></p>',
				'<!-- /wp:paragraph -->',
				'</div>',
				'<!-- /wp:group -->',
				'</div>',
				'<!-- /wp:group -->',
				'<!-- wp:paragraph {"className":"foa-cv-header__meta"} -->',
				'<p class="foa-cv-header__meta">' . esc_html__( 'Amsterdam, Netherlands · EU Citizen · 1 month notice ·', 'foa-cleaner-extended' ) . ' <a href="mailto:jane@example.com">jane@example.com</a> · <a href="#">GitHub</a> · <a href="#">LinkedIn</a></p>',
				'<!-- /wp:paragraph -->',
				'</header>',
				'<!-- /wp:group -->',
			)
		);

		register_block_pattern(
			'foa-cleaner-extended/cv-header',
			array(
				'title'         => __( 'CV Header & Contact Strip', 'foa-cleaner-extended' ),
				'categories'    => array( 'foa-cleaner-editorial', 'text' ),
				'keywords'      => array( 'cv', 'resume', 'header', 'contact', 'profile', 'markdown' ),
				'viewportWidth' => 900,
				'content'       => $pattern_content,
			)
		);
	}
}
add_action( 'init', 'foa_cleaner_ext_register_cv_presentation' );

/**
 * WordPress 6.6 fallback: expose `page-cv` when `register_block_template()` is unavailable.
 *
 * @since 1.0.0
 *
 * @param array<string, string> $templates Registered page templates.
 * @return array<string, string> Updated templates map.
 */
function foa_cleaner_ext_wp66_page_templates( array $templates ): array {
	if ( function_exists( 'register_block_template' ) ) {
		return $templates;
	}

	if ( ! isset( $templates['page-cv'] ) ) {
		$templates['page-cv'] = __( 'CV / Resume', 'foa-cleaner-extended' );
	}

	return $templates;
}
add_filter( 'theme_page_templates', 'foa_cleaner_ext_wp66_page_templates' );

/**
 * Build a virtual `WP_Block_Template` object for `page-cv` (WP 6.6 fallback).
 *
 * @since 1.0.0
 *
 * @return WP_Block_Template|null Template object, or null if template file is unreadable.
 */
function foa_cleaner_ext_build_wp66_cv_template(): ?WP_Block_Template {
	$content = foa_cleaner_ext_get_cv_template_content();
	if ( '' === $content ) {
		return null;
	}

	$template                 = new WP_Block_Template();
	$template->id             = get_stylesheet() . '//page-cv';
	$template->theme          = get_stylesheet();
	$template->content        = $content;
	$template->slug           = 'page-cv';
	$template->source         = 'plugin';
	$template->type           = 'wp_template';
	$template->title          = __( 'CV / Resume', 'foa-cleaner-extended' );
	$template->description    = __( 'Print-ready resume and CV layout styled for structured cv-md/1.1 documents and native core blocks.', 'foa-cleaner-extended' );
	$template->status         = 'publish';
	$template->has_theme_file = false;
	$template->is_custom      = true;
	$template->post_types     = array( 'page' );

	return $template;
}

/**
 * WordPress 6.6 fallback: inject the virtual `page-cv` WP_Block_Template into block template queries.
 *
 * @since 1.0.0
 *
 * @param WP_Block_Template[]  $query_result  Existing templates.
 * @param array<string, mixed> $query         Query arguments.
 * @param string               $template_type Template type (`wp_template` or `wp_template_part`).
 * @return WP_Block_Template[] Updated template list.
 */
function foa_cleaner_ext_wp66_block_templates( array $query_result, array $query, string $template_type ): array {
	if ( function_exists( 'register_block_template' ) || 'wp_template' !== $template_type ) {
		return $query_result;
	}

	if ( ! empty( $query['slug__in'] ) && ! in_array( 'page-cv', (array) $query['slug__in'], true ) ) {
		return $query_result;
	}

	foreach ( $query_result as $existing ) {
		if ( isset( $existing->slug ) && 'page-cv' === $existing->slug ) {
			return $query_result;
		}
	}

	$template = foa_cleaner_ext_build_wp66_cv_template();
	if ( $template instanceof WP_Block_Template ) {
		$query_result[] = $template;
	}

	return $query_result;
}
add_filter( 'get_block_templates', 'foa_cleaner_ext_wp66_block_templates', 10, 3 );

/**
 * WordPress 6.6 fallback: resolve direct single-template lookups for `page-cv` by ID.
 *
 * @since 1.0.0
 *
 * @param WP_Block_Template|null $block_template Existing resolved template or null.
 * @param string                 $id             Template ID (`theme//slug`).
 * @param string                 $template_type  Template type.
 * @return WP_Block_Template|null Resolved template.
 */
function foa_cleaner_ext_wp66_block_file_template( $block_template, string $id, string $template_type ) {
	if ( function_exists( 'register_block_template' ) || null !== $block_template || 'wp_template' !== $template_type ) {
		return $block_template;
	}

	$parts = explode( '//', $id, 2 );
	if ( 2 === count( $parts ) && 'page-cv' === $parts[1] ) {
		return foa_cleaner_ext_build_wp66_cv_template();
	}

	return $block_template;
}
add_filter( 'pre_get_block_file_template', 'foa_cleaner_ext_wp66_block_file_template', 10, 3 );

/**
 * Determine whether the current frontend request should load CV styles/tagging.
 *
 * @since 1.0.0
 *
 * @return bool True on `page-cv` template or when `.is-style-cv` / `.foa-cv-header` is present.
 */
function foa_cleaner_ext_is_cv_context(): bool {
	if ( is_page_template( 'page-cv' ) ) {
		return true;
	}

	if ( is_singular() ) {
		$post = get_post();
		if ( $post instanceof WP_Post ) {
			if (
				false !== strpos( $post->post_content, 'is-style-cv' )
				|| false !== strpos( $post->post_content, 'foa-cv-header' )
			) {
				return true;
			}
		}
	}

	return false;
}

/**
 * Conditionally enqueue `assets/css/cv.css` on CV pages only.
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_enqueue_cv_assets(): void {
	if ( ! foa_cleaner_ext_is_cv_context() ) {
		return;
	}

	$rel  = 'assets/css/cv.css';
	$deps = wp_style_is( 'foa-cleaner-style', 'registered' ) ? array( 'foa-cleaner-style' ) : array();

	wp_enqueue_style(
		'foa-cleaner-ext-cv',
		FOA_CLEANER_EXT_URL . $rel,
		$deps,
		foa_cleaner_ext_asset_version( $rel )
	);
}
add_action( 'wp_enqueue_scripts', 'foa_cleaner_ext_enqueue_cv_assets', 20 );

/**
 * Load `assets/css/cv.css` inside the Block & Site Editor for WYSIWYG parity.
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_enqueue_cv_editor_assets(): void {
	if ( ! is_admin() ) {
		return;
	}

	$rel = 'assets/css/cv.css';
	wp_enqueue_style(
		'foa-cleaner-ext-cv-editor',
		FOA_CLEANER_EXT_URL . $rel,
		array(),
		foa_cleaner_ext_asset_version( $rel )
	);
}
add_action( 'enqueue_block_assets', 'foa_cleaner_ext_enqueue_cv_editor_assets' );

/**
 * Tag `<h2>Facts</h2>` (and localized `cv-md/1.1` equivalents) with
 * `.foa-cv-facts-heading` on the frontend so CSS hides the Markdown-only
 * Facts section and its trailing siblings.
 *
 * Works with both native `core/heading` blocks and legacy `jetpack/markdown` blocks.
 *
 * @since 1.0.0
 *
 * @param string               $block_content Rendered block HTML.
 * @param array<string, mixed> $block         Parsed block array.
 * @return string Possibly tagged block HTML.
 */
function foa_cleaner_ext_tag_cv_facts_heading( string $block_content, array $block ): string {
	if ( is_admin() || '' === $block_content || ! foa_cleaner_ext_is_cv_context() ) {
		return $block_content;
	}

	$block_name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
	if ( ! in_array( $block_name, array( 'core/heading', 'jetpack/markdown' ), true ) ) {
		return $block_content;
	}

	if ( false === stripos( $block_content, '<h2' ) ) {
		return $block_content;
	}

	$facts_labels = array( 'facts', 'feiten', 'fakten', 'faits' );

	$updated = preg_replace_callback(
		'/<h2(\b[^>]*)>(.*?)<\/h2>/is',
		static function ( array $matches ) use ( $facts_labels ): string {
			$attrs = $matches[1];
			$inner = $matches[2];
			$label = strtolower( trim( wp_strip_all_tags( $inner ) ) );

			if ( ! in_array( $label, $facts_labels, true ) ) {
				return $matches[0];
			}

			if ( false !== strpos( $attrs, 'foa-cv-facts-heading' ) ) {
				return $matches[0];
			}

			if ( preg_match( '/\bclass=(["\'])(.*?)\1/i', $attrs ) ) {
				$attrs = preg_replace(
					'/\bclass=(["\'])(.*?)\1/i',
					'class=$1$2 foa-cv-facts-heading$1',
					$attrs,
					1
				);
			} else {
				$attrs .= ' class="foa-cv-facts-heading"';
			}

			return '<h2' . $attrs . '>' . $inner . '</h2>';
		},
		$block_content
	);

	return is_string( $updated ) ? $updated : $block_content;
}
add_filter( 'render_block', 'foa_cleaner_ext_tag_cv_facts_heading', 12, 2 );

/**
 * Add `download="cv.md"` to CV Markdown download links and buttons on the frontend.
 *
 * @since 1.0.0
 *
 * @param string               $block_content Rendered block HTML.
 * @param array<string, mixed> $block         Parsed block array.
 * @return string Updated block HTML.
 */
function foa_cleaner_ext_add_cv_markdown_download_attr( string $block_content, array $block ): string {
	if ( is_admin() || '' === $block_content || ! foa_cleaner_ext_is_cv_context() ) {
		return $block_content;
	}

	$block_name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
	$class_name = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';

	$is_md_link   = 'core/paragraph' === $block_name && false !== strpos( $class_name, 'foa-cv-header__md-link' );
	$is_md_button = 'core/button' === $block_name && false !== strpos( $class_name, 'foa-cv-md-download' );

	if ( ! $is_md_link && ! $is_md_button ) {
		return $block_content;
	}

	if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $block_content;
	}

	$processor = new WP_HTML_Tag_Processor( $block_content );
	while ( $processor->next_tag( 'a' ) ) {
		$href = (string) $processor->get_attribute( 'href' );
		if ( '' !== $href && '#' !== $href && null === $processor->get_attribute( 'download' ) ) {
			$processor->set_attribute( 'download', 'cv.md' );
		}
	}

	return $processor->get_updated_html();
}
add_filter( 'render_block', 'foa_cleaner_ext_add_cv_markdown_download_attr', 12, 2 );
