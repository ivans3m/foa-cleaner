<?php
/**
 * Opt-in Markdown Export (`?format=md`), `/llms.txt` index, and optional
 * "Copy as Markdown" button for FoA Cleaner Extended.
 *
 * All three capabilities are opt-in (disabled by default) and configurable
 * under Appearance → FoA Cleaner Extended.
 *
 * @package FoA_Cleaner_Extended
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FOA_CLEANER_EXT_OPTION_KEY', 'foa_cleaner_ext_options' );
define( 'FOA_CLEANER_EXT_LLMS_CACHE_KEY', 'foa_cleaner_ext_llms_txt_v1' );

/**
 * Return default values for FoA Cleaner Extended options.
 *
 * @since 1.1.0
 *
 * @return array{enable_md_endpoint: bool, enable_llms_txt: bool, show_copy_md_link: bool}
 */
function foa_cleaner_ext_option_defaults(): array {
	return array(
		'enable_md_endpoint' => false,
		'enable_llms_txt'    => false,
		'show_copy_md_link'  => false,
	);
}

/**
 * Return merged FoA Cleaner Extended options.
 *
 * @since 1.1.0
 *
 * @return array{enable_md_endpoint: bool, enable_llms_txt: bool, show_copy_md_link: bool}
 */
function foa_cleaner_ext_get_options(): array {
	$defaults = foa_cleaner_ext_option_defaults();
	$saved    = get_option( FOA_CLEANER_EXT_OPTION_KEY, array() );

	if ( ! is_array( $saved ) ) {
		return $defaults;
	}

	return wp_parse_args( $saved, $defaults );
}

/**
 * Sanitize FoA Cleaner Extended options.
 *
 * @since 1.1.0
 *
 * @param mixed $input Submitted option payload.
 * @return array{enable_md_endpoint: bool, enable_llms_txt: bool, show_copy_md_link: bool}
 */
function foa_cleaner_ext_sanitize_options( $input ): array {
	if ( ! is_array( $input ) ) {
		return foa_cleaner_ext_option_defaults();
	}

	delete_transient( FOA_CLEANER_EXT_LLMS_CACHE_KEY );

	return array(
		'enable_md_endpoint' => ! empty( $input['enable_md_endpoint'] ),
		'enable_llms_txt'    => ! empty( $input['enable_llms_txt'] ),
		'show_copy_md_link'  => ! empty( $input['show_copy_md_link'] ),
	);
}

/**
 * Register settings for the Extended options form.
 *
 * @since 1.1.0
 */
function foa_cleaner_ext_register_settings(): void {
	register_setting(
		'foa_cleaner_ext_settings_group',
		FOA_CLEANER_EXT_OPTION_KEY,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'foa_cleaner_ext_sanitize_options',
			'default'           => foa_cleaner_ext_option_defaults(),
		)
	);
}
add_action( 'admin_init', 'foa_cleaner_ext_register_settings' );

/**
 * Invalidate the cached `/llms.txt` response whenever public content changes.
 *
 * @since 1.1.0
 */
function foa_cleaner_ext_flush_llms_cache(): void {
	delete_transient( FOA_CLEANER_EXT_LLMS_CACHE_KEY );
}
add_action( 'save_post', 'foa_cleaner_ext_flush_llms_cache' );
add_action( 'deleted_post', 'foa_cleaner_ext_flush_llms_cache' );
add_action( 'trashed_post', 'foa_cleaner_ext_flush_llms_cache' );
add_action( 'update_option_blogname', 'foa_cleaner_ext_flush_llms_cache' );
add_action( 'update_option_blogdescription', 'foa_cleaner_ext_flush_llms_cache' );

/**
 * Convert rendered WordPress block HTML into clean CommonMark Markdown.
 *
 * @since 1.1.0
 *
 * @param string $html Rendered post HTML.
 * @return string Clean Markdown string.
 */
function foa_cleaner_ext_html_to_markdown( string $html ): string {
	if ( '' === trim( $html ) ) {
		return '';
	}

	// Strip non-content elements (scripts, styles, SVGs, TOC aside, copy buttons).
	$html = (string) preg_replace( '/<(script|style|svg|noscript)\b[^>]*>.*?<\/\1>/is', '', $html );
	$html = (string) preg_replace( '/<aside\b[^>]*\bfoa-toc\b[^>]*>.*?<\/aside>/is', '', $html );
	$html = (string) preg_replace( '/<button\b[^>]*>.*?<\/button>/is', '', $html );

	// Protect fenced code blocks first.
	$code_blocks = array();
	$html        = (string) preg_replace_callback(
		'/<pre\b[^>]*>\s*<code\b[^>]*>(.*?)<\/code>\s*<\/pre>/is',
		static function ( array $m ) use ( &$code_blocks ): string {
			$key                 = '%%FOAMD_CODE_' . count( $code_blocks ) . '%%';
			$raw                 = html_entity_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES, 'UTF-8' );
			$code_blocks[ $key ] = "\n\n```\n" . trim( $raw, "\r\n" ) . "\n```\n\n";
			return $key;
		},
		$html
	);

	// Inline code.
	$html = (string) preg_replace_callback(
		'/<code\b[^>]*>(.*?)<\/code>/is',
		static function ( array $m ): string {
			$text = html_entity_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES, 'UTF-8' );
			return '`' . str_replace( '`', '\`', $text ) . '`';
		},
		$html
	);

	// Headings.
	$html = (string) preg_replace_callback(
		'/<h([1-6])\b[^>]*>(.*?)<\/h\1>/is',
		static function ( array $m ): string {
			$level = (int) $m[1];
			$text  = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $m[2] ) ) );
			return "\n\n" . str_repeat( '#', $level ) . ' ' . $text . "\n\n";
		},
		$html
	);

	// Horizontal rules.
	$html = (string) preg_replace( '/<hr\b[^>]*\/?>/i', "\n\n---\n\n", $html );

	// Images.
	$html = (string) preg_replace_callback(
		'/<img\b([^>]+)>/i',
		static function ( array $m ): string {
			$attrs = $m[1];
			$src   = preg_match( '/\bsrc=(["\'])([^"\']+)\1/i', $attrs, $sm ) ? $sm[2] : '';
			$alt   = preg_match( '/\balt=(["\'])([^"\']*)\1/i', $attrs, $am ) ? $am[2] : '';
			if ( '' === $src ) {
				return '';
			}
			return '![' . trim( $alt ) . '](' . $src . ')';
		},
		$html
	);

	// Links.
	$html = (string) preg_replace_callback(
		'/<a\b[^>]*\bhref=(["\'])([^"\']+)\1[^>]*>(.*?)<\/a>/is',
		static function ( array $m ): string {
			$href  = trim( $m[2] );
			$label = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $m[3] ) ) );
			if ( '' === $label ) {
				return $href;
			}
			return '[' . $label . '](' . $href . ')';
		},
		$html
	);

	// Strong & Emphasis.
	$html = (string) preg_replace( '/<(strong|b)\b[^>]*>(.*?)<\/\1>/is', '**$2**', $html );
	$html = (string) preg_replace( '/<(em|i)\b[^>]*>(.*?)<\/\1>/is', '*$2*', $html );

	// Blockquotes.
	$html = (string) preg_replace_callback(
		'/<blockquote\b[^>]*>(.*?)<\/blockquote>/is',
		static function ( array $m ): string {
			$inner = trim( wp_strip_all_tags( $m[1] ) );
			if ( '' === $inner ) {
				return '';
			}
			$lines = preg_split( '/\r?\n/', $inner );
			$pref  = array_map(
				static function ( string $l ): string {
					return '> ' . trim( $l );
				},
				is_array( $lines ) ? $lines : array( $inner )
			);
			return "\n\n" . implode( "\n", $pref ) . "\n\n";
		},
		$html
	);

	// Lists.
	$html = (string) preg_replace_callback(
		'/<(ul|ol)\b[^>]*>(.*?)<\/\1>/is',
		static function ( array $m ): string {
			$ordered = 'ol' === strtolower( $m[1] );
			$idx     = 0;
			$items   = (string) preg_replace_callback(
				'/<li\b[^>]*>(.*?)<\/li>/is',
				static function ( array $li ) use ( $ordered, &$idx ): string {
					++$idx;
					$text   = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $li[1] ) ) );
					$prefix = $ordered ? $idx . '. ' : '- ';
					return $prefix . $text . "\n";
				},
				$m[2]
			);
			return "\n\n" . trim( wp_strip_all_tags( $items ) ) . "\n\n";
		},
		$html
	);

	// Paragraphs & line breaks.
	$html = (string) preg_replace( '/<br\s*\/?>/i', "  \n", $html );
	$html = (string) preg_replace( '/<\/p>/i', "\n\n", $html );
	$html = (string) preg_replace( '/<p\b[^>]*>/i', '', $html );

	$text = wp_strip_all_tags( $html );
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );

	if ( ! empty( $code_blocks ) ) {
		$text = strtr( $text, $code_blocks );
	}

	$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
	$text = (string) preg_replace( "/\n{3,}/", "\n\n", $text );

	return trim( $text );
}

/**
 * Build a complete Markdown document (YAML frontmatter + CommonMark body) for a post.
 *
 * @since 1.1.0
 *
 * @param WP_Post $post Public post object.
 * @return string Complete UTF-8 Markdown document.
 */
function foa_cleaner_ext_build_post_markdown( WP_Post $post ): string {
	// If this is a CV page with sanitized source markdown stored, return it verbatim.
	$stored_cv = get_post_meta( $post->ID, '_foa_cleaner_cv_source_markdown', true );
	if ( is_string( $stored_cv ) && '' !== trim( $stored_cv ) ) {
		return trim( $stored_cv ) . "\n";
	}

	$title     = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );
	$permalink = get_permalink( $post );
	$date      = get_the_date( 'Y-m-d', $post );
	$modified  = get_the_modified_date( 'Y-m-d', $post );
	$author    = get_the_author_meta( 'display_name', (int) $post->post_author );

	$escape_yaml = static function ( string $val ): string {
		return str_replace( array( '\\', '"' ), array( '\\\\', '\"' ), $val );
	};

	$yaml   = array( '---' );
	$yaml[] = 'title: "' . $escape_yaml( $title ) . '"';
	if ( is_string( $permalink ) && '' !== $permalink ) {
		$yaml[] = 'url: "' . $escape_yaml( $permalink ) . '"';
	}
	if ( is_string( $date ) && '' !== $date ) {
		$yaml[] = 'date: "' . $date . '"';
	}
	if ( is_string( $modified ) && '' !== $modified ) {
		$yaml[] = 'modified: "' . $modified . '"';
	}
	if ( is_string( $author ) && '' !== trim( $author ) ) {
		$yaml[] = 'author: "' . $escape_yaml( $author ) . '"';
	}
	$yaml[] = '---';

	$rendered = do_blocks( $post->post_content );
	$body     = foa_cleaner_ext_html_to_markdown( $rendered );

	return implode( "\n", $yaml ) . "\n\n# " . $title . "\n\n" . $body . "\n";
}

/**
 * Determine whether the current post is eligible for public Markdown export.
 *
 * @since 1.1.0
 *
 * @param WP_Post|null $post Post object to inspect.
 * @return bool True when public, published, and not password-protected.
 */
function foa_cleaner_ext_is_post_exportable( ?WP_Post $post ): bool {
	if ( ! $post instanceof WP_Post ) {
		return false;
	}

	if ( 'publish' !== $post->post_status || post_password_required( $post ) ) {
		return false;
	}

	/**
	 * Filter post types eligible for `?format=md` export and `/llms.txt` discovery.
	 *
	 * @since 1.1.0
	 *
	 * @param string[] $post_types Default `post`, `page`, `jetpack-portfolio`.
	 */
	$allowed_types = (array) apply_filters(
		'foa_cleaner_ext_markdown_post_types',
		array( 'post', 'page', 'jetpack-portfolio' )
	);

	return in_array( $post->post_type, $allowed_types, true );
}

/**
 * Build the `/llms.txt` plain-text discovery index.
 *
 * @since 1.1.0
 *
 * @return string Formatted `llms.txt` content.
 */
function foa_cleaner_ext_build_llms_txt(): string {
	$cached = get_transient( FOA_CLEANER_EXT_LLMS_CACHE_KEY );
	if ( is_string( $cached ) && '' !== $cached ) {
		return $cached;
	}

	$options      = foa_cleaner_ext_get_options();
	$append_md    = ! empty( $options['enable_md_endpoint'] );
	$site_name    = html_entity_decode( wp_strip_all_tags( get_bloginfo( 'name' ) ), ENT_QUOTES, 'UTF-8' );
	$site_tagline = html_entity_decode( wp_strip_all_tags( get_bloginfo( 'description' ) ), ENT_QUOTES, 'UTF-8' );

	$lines   = array();
	$lines[] = '# ' . ( '' !== $site_name ? $site_name : wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	if ( '' !== trim( $site_tagline ) ) {
		$lines[] = '';
		$lines[] = '> ' . trim( $site_tagline );
	}

	$format_item = static function ( WP_Post $item ) use ( $append_md ): string {
		$title = html_entity_decode( wp_strip_all_tags( get_the_title( $item ) ), ENT_QUOTES, 'UTF-8' );
		if ( '' === trim( $title ) ) {
			$title = __( '(Untitled)', 'foa-cleaner-extended' );
		}
		$url = (string) get_permalink( $item );
		if ( $append_md && '' !== $url ) {
			$url = add_query_arg( 'format', 'md', $url );
		}
		$excerpt = trim( html_entity_decode( wp_strip_all_tags( get_the_excerpt( $item ) ), ENT_QUOTES, 'UTF-8' ) );
		if ( '' !== $excerpt ) {
			$excerpt = (string) preg_replace( '/\s+/', ' ', $excerpt );
			if ( function_exists( 'mb_strlen' ) && mb_strlen( $excerpt, 'UTF-8' ) > 140 ) {
				$excerpt = mb_substr( $excerpt, 0, 137, 'UTF-8' ) . '…';
			}
			return '- [' . $title . '](' . $url . '): ' . $excerpt;
		}
		return '- [' . $title . '](' . $url . ')';
	};

	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'has_password'   => false,
		)
	);

	if ( ! empty( $pages ) ) {
		$lines[] = '';
		$lines[] = '## Pages';
		$lines[] = '';
		foreach ( $pages as $page ) {
			if ( $page instanceof WP_Post ) {
				$lines[] = $format_item( $page );
			}
		}
	}

	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'has_password'   => false,
		)
	);

	if ( ! empty( $posts ) ) {
		$lines[] = '';
		$lines[] = '## Articles';
		$lines[] = '';
		foreach ( $posts as $post ) {
			if ( $post instanceof WP_Post ) {
				$lines[] = $format_item( $post );
			}
		}
	}

	if ( post_type_exists( 'jetpack-portfolio' ) ) {
		$projects = get_posts(
			array(
				'post_type'      => 'jetpack-portfolio',
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'has_password'   => false,
			)
		);

		if ( ! empty( $projects ) ) {
			$lines[] = '';
			$lines[] = '## Portfolio';
			$lines[] = '';
			foreach ( $projects as $project ) {
				if ( $project instanceof WP_Post ) {
					$lines[] = $format_item( $project );
				}
			}
		}
	}

	$output = implode( "\n", $lines ) . "\n";

	set_transient( FOA_CLEANER_EXT_LLMS_CACHE_KEY, $output, HOUR_IN_SECONDS );

	return $output;
}

/**
 * Serve `/llms.txt` and `?format=md` responses cleanly on `template_redirect`.
 *
 * @since 1.1.0
 */
function foa_cleaner_ext_handle_markdown_requests(): void {
	if ( is_admin() ) {
		return;
	}

	$options = foa_cleaner_ext_get_options();

	// 1. `/llms.txt` discovery index (zero rewrite rules needed).
	if ( ! empty( $options['enable_llms_txt'] ) && isset( $_SERVER['REQUEST_URI'] ) ) {
		$req_path  = (string) wp_parse_url( wp_unslash( (string) $_SERVER['REQUEST_URI'] ), PHP_URL_PATH );
		$llms_path = (string) wp_parse_url( home_url( '/llms.txt' ), PHP_URL_PATH );

		if ( '' !== $llms_path && rtrim( $req_path, '/' ) === rtrim( $llms_path, '/' ) ) {
			status_header( 200 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			header( 'X-Content-Type-Options: nosniff' );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain-text UTF-8 response.
			echo foa_cleaner_ext_build_llms_txt();
			exit;
		}
	}

	// 2. `?format=md` singular Markdown export.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public read-only content negotiation parameter.
	$format = isset( $_GET['format'] ) ? sanitize_key( wp_unslash( (string) $_GET['format'] ) ) : '';
	if ( 'md' !== $format || empty( $options['enable_md_endpoint'] ) || ! is_singular() ) {
		return;
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || ! foa_cleaner_ext_is_post_exportable( $post ) ) {
		return;
	}

	$canonical = get_permalink( $post );
	status_header( 200 );
	header( 'Content-Type: text/markdown; charset=utf-8' );
	header( 'X-Content-Type-Options: nosniff' );
	if ( is_string( $canonical ) && '' !== $canonical ) {
		header( 'Link: <' . esc_url_raw( $canonical ) . '>; rel="canonical"' );
	}

	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text/markdown UTF-8 response.
	echo foa_cleaner_ext_build_post_markdown( $post );
	exit;
}
add_action( 'template_redirect', 'foa_cleaner_ext_handle_markdown_requests', 1 );

/**
 * Emit `<link rel="alternate" type="text/markdown">` in `<head>` when `?format=md` is enabled.
 *
 * @since 1.1.0
 */
function foa_cleaner_ext_markdown_alternate_link(): void {
	$options = foa_cleaner_ext_get_options();
	if ( empty( $options['enable_md_endpoint'] ) || ! is_singular() ) {
		return;
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || ! foa_cleaner_ext_is_post_exportable( $post ) ) {
		return;
	}

	$md_url = add_query_arg( 'format', 'md', (string) get_permalink( $post ) );
	printf(
		'<link rel="alternate" type="text/markdown" href="%1$s" title="%2$s" />' . "\n",
		esc_url( $md_url ),
		esc_attr__( 'Markdown version', 'foa-cleaner-extended' )
	);
}
add_action( 'wp_head', 'foa_cleaner_ext_markdown_alternate_link', 5 );

/**
 * Enqueue optional frontend "Copy as Markdown" script & styles on single posts.
 *
 * @since 1.1.0
 */
function foa_cleaner_ext_enqueue_copy_markdown_assets(): void {
	$options = foa_cleaner_ext_get_options();
	if ( empty( $options['show_copy_md_link'] ) || ! is_singular( 'post' ) ) {
		return;
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || ! foa_cleaner_ext_is_post_exportable( $post ) ) {
		return;
	}

	wp_enqueue_style(
		'foa-cleaner-ext-copy-md',
		FOA_CLEANER_EXT_URL . 'assets/css/copy-markdown.css',
		array(),
		foa_cleaner_ext_asset_version( 'assets/css/copy-markdown.css' )
	);

	wp_enqueue_script(
		'foa-cleaner-ext-copy-md',
		FOA_CLEANER_EXT_URL . 'assets/js/copy-markdown.js',
		array(),
		foa_cleaner_ext_asset_version( 'assets/js/copy-markdown.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	$payload = array(
		'labels' => array(
			'copy'   => __( 'Copy MD', 'foa-cleaner-extended' ),
			'copied' => __( 'Copied MD', 'foa-cleaner-extended' ),
			'failed' => __( 'Copy failed', 'foa-cleaner-extended' ),
		),
	);

	if ( ! empty( $options['enable_md_endpoint'] ) ) {
		$payload['endpoint'] = esc_url_raw( add_query_arg( 'format', 'md', (string) get_permalink( $post ) ) );
	} else {
		$payload['markdown'] = foa_cleaner_ext_build_post_markdown( $post );
	}

	wp_add_inline_script(
		'foa-cleaner-ext-copy-md',
		'window.foaCleanerExtCopyMd = ' . wp_json_encode( $payload ) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'foa_cleaner_ext_enqueue_copy_markdown_assets', 20 );

/**
 * Inject the subtle "Copy MD" button beside the single-post Focus Mode toggle
 * when enabled in Appearance → FoA Cleaner Extended.
 *
 * @since 1.1.0
 *
 * @param string $block_content Rendered block HTML.
 * @return string Filtered block HTML.
 */
function foa_cleaner_ext_render_copy_md_in_focus_slot( string $block_content ): string {
	$options = foa_cleaner_ext_get_options();
	if ( is_admin() || empty( $options['show_copy_md_link'] ) || ! is_singular( 'post' ) ) {
		return $block_content;
	}

	if ( false === strpos( $block_content, 'foa-focus-toggle' ) || false !== strpos( $block_content, 'data-foa-copy-md' ) ) {
		return $block_content;
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || ! foa_cleaner_ext_is_post_exportable( $post ) ) {
		return $block_content;
	}

	$button = sprintf(
		'<button type="button" class="foa-copy-md-btn" data-foa-copy-md aria-label="%1$s"><span class="foa-copy-md-btn__label" aria-live="polite">%2$s</span></button>',
		esc_attr__( 'Copy post as Markdown', 'foa-cleaner-extended' ),
		esc_html__( 'Copy MD', 'foa-cleaner-extended' )
	);

	$updated = preg_replace_callback(
		'/(<button\s+type="button"\s+class="foa-focus-toggle"[\s\S]*?<\/button>)/',
		static function ( array $matches ) use ( $button ): string {
			return '<span class="foa-reading-actions">' . $button . $matches[1] . '</span>';
		},
		$block_content,
		1
	);

	return is_string( $updated ) ? $updated : $block_content;
}
add_filter( 'render_block', 'foa_cleaner_ext_render_copy_md_in_focus_slot', 12 );
