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
 * Align options.php save capability with the Appearance → FoA Cleaner Extended screen.
 *
 * @since 1.1.1
 *
 * @return string Required capability (`edit_theme_options`).
 */
function foa_cleaner_ext_settings_capability(): string {
	return 'edit_theme_options';
}
add_filter( 'option_page_capability_foa_cleaner_ext_settings_group', 'foa_cleaner_ext_settings_capability' );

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
add_action( 'untrashed_post', 'foa_cleaner_ext_flush_llms_cache' );
add_action( 'transition_post_status', 'foa_cleaner_ext_flush_llms_cache' );
add_action( 'update_option_blogname', 'foa_cleaner_ext_flush_llms_cache' );
add_action( 'update_option_blogdescription', 'foa_cleaner_ext_flush_llms_cache' );

/**
 * Wrap an inline code string in valid CommonMark backticks.
 *
 * @since 1.1.1
 *
 * @param string $code Raw inline code text.
 * @return string Properly fenced CommonMark inline code span.
 */
function foa_cleaner_ext_md_inline_code( string $code ): string {
	$max_run = 0;
	if ( preg_match_all( '/`+/', $code, $matches ) ) {
		foreach ( $matches[0] as $run ) {
			$max_run = max( $max_run, strlen( $run ) );
		}
	}
	$fence = str_repeat( '`', $max_run + 1 );
	$needs = '' !== $code && ( '`' === $code[0] || '`' === $code[ strlen( $code ) - 1 ] || ( ' ' === $code[0] && ' ' === $code[ strlen( $code ) - 1 ] && '' !== trim( $code ) ) );
	return $needs ? $fence . ' ' . $code . ' ' . $fence : $fence . $code . $fence;
}

/**
 * Serialize a DOMNode recursively into CommonMark Markdown.
 *
 * @since 1.1.1
 *
 * @param DOMNode $node       DOM node to serialize.
 * @param int     $list_depth Current list nesting depth.
 * @return string Markdown fragment.
 */
function foa_cleaner_ext_dom_node_to_md( DOMNode $node, int $list_depth = 0 ): string {
	if ( XML_TEXT_NODE === $node->nodeType ) {
		return (string) preg_replace( '/[ \t\r\n]+/', ' ', $node->nodeValue );
	}

	if ( XML_ELEMENT_NODE !== $node->nodeType ) {
		return '';
	}

	/** @var DOMElement $node */
	$tag   = strtolower( $node->tagName );
	$class = ' ' . $node->getAttribute( 'class' ) . ' ';

	if ( in_array( $tag, array( 'script', 'style', 'svg', 'noscript', 'button', 'template' ), true ) ) {
		return '';
	}
	if ( 'aside' === $tag && false !== strpos( $class, ' foa-toc ' ) ) {
		return '';
	}

	$render_children = static function ( DOMNode $parent, int $depth ) : string {
		$buf = '';
		foreach ( $parent->childNodes as $child ) {
			$buf .= foa_cleaner_ext_dom_node_to_md( $child, $depth );
		}
		return $buf;
	};

	switch ( $tag ) {
		case 'h1':
		case 'h2':
		case 'h3':
		case 'h4':
		case 'h5':
		case 'h6':
			$level = (int) $tag[1];
			$text  = trim( preg_replace( '/\s+/', ' ', $render_children( $node, $list_depth ) ) );
			return '' === $text ? '' : "\n\n" . str_repeat( '#', $level ) . ' ' . $text . "\n\n";

		case 'p':
			$text = trim( $render_children( $node, $list_depth ) );
			return '' === $text ? '' : "\n\n" . $text . "\n\n";

		case 'br':
			return "  \n";

		case 'hr':
			return "\n\n---\n\n";

		case 'strong':
		case 'b':
			$inner = trim( $render_children( $node, $list_depth ) );
			return '' === $inner ? '' : '**' . $inner . '**';

		case 'em':
		case 'i':
			$inner = trim( $render_children( $node, $list_depth ) );
			return '' === $inner ? '' : '*' . $inner . '*';

		case 'code':
			if ( $node->parentNode instanceof DOMElement && 'pre' === strtolower( $node->parentNode->tagName ) ) {
				return $node->textContent;
			}
			return foa_cleaner_ext_md_inline_code( $node->textContent );

		case 'pre':
			$raw  = trim( str_replace( array( "\r\n", "\r" ), "\n", $node->textContent ), "\n" );
			$lang = '';
			foreach ( $node->childNodes as $child ) {
				if ( $child instanceof DOMElement && 'code' === strtolower( $child->tagName ) ) {
					if ( preg_match( '/\blanguage-([a-z0-9_+-]+)/i', $child->getAttribute( 'class' ), $lm ) ) {
						$lang = strtolower( $lm[1] );
					}
					break;
				}
			}
			$max_ticks = 2;
			if ( preg_match_all( '/`{3,}/', $raw, $tm ) ) {
				foreach ( $tm[0] as $t ) {
					$max_ticks = max( $max_ticks, strlen( $t ) );
				}
			}
			$fence = str_repeat( '`', $max_ticks + 1 );
			return "\n\n" . $fence . $lang . "\n" . $raw . "\n" . $fence . "\n\n";

		case 'a':
			$href  = trim( $node->getAttribute( 'href' ) );
			$label = trim( $render_children( $node, $list_depth ) );
			if ( '' === $href ) {
				return $label;
			}
			return '' === $label ? $href : '[' . $label . '](' . $href . ')';

		case 'img':
			$src = trim( $node->getAttribute( 'src' ) );
			$alt = trim( $node->getAttribute( 'alt' ) );
			return '' === $src ? '' : '![' . $alt . '](' . $src . ')';

		case 'figure':
			$inner = trim( $render_children( $node, $list_depth ) );
			return '' === $inner ? '' : "\n\n" . $inner . "\n\n";

		case 'figcaption':
			$inner = trim( $render_children( $node, $list_depth ) );
			return '' === $inner ? '' : "\n\n*" . $inner . "*\n\n";

		case 'cite':
			$inner = trim( $render_children( $node, $list_depth ) );
			return '' === $inner ? '' : "\n\n— " . $inner . "\n\n";

		case 'blockquote':
			$inner = trim( $render_children( $node, $list_depth ) );
			if ( '' === $inner ) {
				return '';
			}
			$inner = (string) preg_replace( "/\n{3,}/", "\n\n", $inner );
			$lines = explode( "\n", $inner );
			$pref  = array_map(
				static function ( string $l ): string {
					return '' === trim( $l ) ? '>' : '> ' . $l;
				},
				$lines
			);
			return "\n\n" . implode( "\n", $pref ) . "\n\n";

		case 'ul':
		case 'ol':
			$ordered = 'ol' === $tag;
			$idx     = 0;
			$lines   = array();
			$indent  = str_repeat( '  ', $list_depth );
			foreach ( $node->childNodes as $child ) {
				if ( ! $child instanceof DOMElement || 'li' !== strtolower( $child->tagName ) ) {
					continue;
				}
				++$idx;
				$prefix     = $ordered ? $idx . '. ' : '- ';
				$item_parts = array();
				$nested     = array();
				foreach ( $child->childNodes as $li_child ) {
					if ( $li_child instanceof DOMElement && in_array( strtolower( $li_child->tagName ), array( 'ul', 'ol' ), true ) ) {
						$nested[] = trim( foa_cleaner_ext_dom_node_to_md( $li_child, $list_depth + 1 ), "\n" );
					} else {
						$item_parts[] = foa_cleaner_ext_dom_node_to_md( $li_child, $list_depth + 1 );
					}
				}
				$text = trim( preg_replace( "/\s+/", ' ', implode( '', $item_parts ) ) );
				$line = $indent . $prefix . $text;
				if ( ! empty( $nested ) ) {
					$line .= "\n" . implode( "\n", $nested );
				}
				$lines[] = $line;
			}
			if ( empty( $lines ) ) {
				return '';
			}
			return 0 === $list_depth ? "\n\n" . implode( "\n", $lines ) . "\n\n" : "\n" . implode( "\n", $lines );

		case 'table':
			$rows = array();
			foreach ( $node->getElementsByTagName( 'tr' ) as $tr ) {
				$cells = array();
				foreach ( $tr->childNodes as $cell ) {
					if ( $cell instanceof DOMElement && in_array( strtolower( $cell->tagName ), array( 'th', 'td' ), true ) ) {
						$cell_text = trim( preg_replace( '/\s+/', ' ', $render_children( $cell, $list_depth ) ) );
						$cells[]   = str_replace( '|', '\|', $cell_text );
					}
				}
				if ( ! empty( $cells ) ) {
					$rows[] = $cells;
				}
			}
			if ( empty( $rows ) ) {
				return '';
			}
			$col_count = max( array_map( 'count', $rows ) );
			$md_rows   = array();
			foreach ( $rows as $r_idx => $row ) {
				$padded    = array_pad( $row, $col_count, '' );
				$md_rows[] = '| ' . implode( ' | ', $padded ) . ' |';
				if ( 0 === $r_idx ) {
					$md_rows[] = '| ' . implode( ' | ', array_fill( 0, $col_count, '---' ) ) . ' |';
				}
			}
			return "\n\n" . implode( "\n", $md_rows ) . "\n\n";

		default:
			return $render_children( $node, $list_depth );
	}
}

/**
 * Convert rendered WordPress block HTML into clean CommonMark Markdown.
 *
 * Uses `DOMDocument` to preserve nested lists, multi-paragraph blockquotes,
 * GFM tables, figures/captions, and inline/fenced code spans accurately.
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

	if ( class_exists( 'DOMDocument' ) ) {
		$dom      = new DOMDocument( '1.0', 'UTF-8' );
		$prev_err = libxml_use_internal_errors( true );
		$wrapped  = '<?xml encoding="utf-8" ?><div id="foa-md-root">' . $html . '</div>';
		$loaded   = $dom->loadHTML( $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev_err );

		if ( $loaded ) {
			$root = $dom->getElementById( 'foa-md-root' );
			if ( $root instanceof DOMElement ) {
				$out = foa_cleaner_ext_dom_node_to_md( $root, 0 );
				$out = str_replace( array( "\r\n", "\r" ), "\n", $out );
				$out = (string) preg_replace( "/[ \t]+\n/", "\n", $out );
				$out = (string) preg_replace( "/\n{3,}/", "\n\n", $out );
				return trim( $out );
			}
		}
	}

	$fallback = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
	return trim( (string) preg_replace( "/\n{3,}/", "\n\n", str_replace( array( "\r\n", "\r" ), "\n", $fallback ) ) );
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
	// If this is an unmodified CV page with sanitized source markdown stored, return it verbatim.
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
 * Return post types eligible for `?format=md` export and `/llms.txt` discovery.
 *
 * @since 1.1.1
 *
 * @return string[] Allowed post type slugs.
 */
function foa_cleaner_ext_get_markdown_post_types(): array {
	/**
	 * Filter post types eligible for `?format=md` export and `/llms.txt` discovery.
	 *
	 * @since 1.1.0
	 *
	 * @param string[] $post_types Default `post`, `page`, `jetpack-portfolio`.
	 */
	return array_values(
		array_filter(
			array_map(
				'sanitize_key',
				(array) apply_filters( 'foa_cleaner_ext_markdown_post_types', array( 'post', 'page', 'jetpack-portfolio' ) )
			)
		)
	);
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

	return in_array( $post->post_type, foa_cleaner_ext_get_markdown_post_types(), true );
}

/**
 * Build the `/llms.txt` plain-text discovery index.
 *
 * Respects `foa_cleaner_ext_markdown_post_types` and extracts lightweight
 * summaries without invoking `the_content` across every listed post.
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

	$options       = foa_cleaner_ext_get_options();
	$append_md     = ! empty( $options['enable_md_endpoint'] );
	$allowed_types = foa_cleaner_ext_get_markdown_post_types();
	$site_name     = html_entity_decode( wp_strip_all_tags( get_bloginfo( 'name' ) ), ENT_QUOTES, 'UTF-8' );
	$site_tagline  = html_entity_decode( wp_strip_all_tags( get_bloginfo( 'description' ) ), ENT_QUOTES, 'UTF-8' );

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

		$raw_summary = '' !== trim( $item->post_excerpt )
			? $item->post_excerpt
			: wp_trim_words( wp_strip_all_tags( strip_shortcodes( $item->post_content ) ), 24, '…' );
		$summary     = trim( (string) preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $raw_summary ), ENT_QUOTES, 'UTF-8' ) ) );

		if ( '' !== $summary ) {
			if ( function_exists( 'mb_strlen' ) && mb_strlen( $summary, 'UTF-8' ) > 140 ) {
				$summary = mb_substr( $summary, 0, 137, 'UTF-8' ) . '…';
			}
			return '- [' . $title . '](' . $url . '): ' . $summary;
		}
		return '- [' . $title . '](' . $url . ')';
	};

	$sections = array(
		'page'              => array(
			'heading' => 'Pages',
			'limit'   => 50,
			'orderby' => 'menu_order title',
			'order'   => 'ASC',
		),
		'post'              => array(
			'heading' => 'Articles',
			'limit'   => 100,
			'orderby' => 'date',
			'order'   => 'DESC',
		),
		'jetpack-portfolio' => array(
			'heading' => 'Portfolio',
			'limit'   => 50,
			'orderby' => 'date',
			'order'   => 'DESC',
		),
	);

	foreach ( $allowed_types as $post_type ) {
		if ( ! post_type_exists( $post_type ) ) {
			continue;
		}

		$pt_obj  = get_post_type_object( $post_type );
		$cfg     = $sections[ $post_type ] ?? array(
			'heading' => ( $pt_obj && ! empty( $pt_obj->labels->name ) ) ? (string) $pt_obj->labels->name : ucfirst( $post_type ),
			'limit'   => 50,
			'orderby' => 'date',
			'order'   => 'DESC',
		);

		$items = get_posts(
			array(
				'post_type'              => $post_type,
				'post_status'            => 'publish',
				'posts_per_page'         => $cfg['limit'],
				'orderby'                => $cfg['orderby'],
				'order'                  => $cfg['order'],
				'has_password'           => false,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		if ( ! empty( $items ) ) {
			$lines[] = '';
			$lines[] = '## ' . $cfg['heading'];
			$lines[] = '';
			foreach ( $items as $item ) {
				if ( $item instanceof WP_Post ) {
					$lines[] = $format_item( $item );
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

	// 1. `/llms.txt` discovery index (zero rewrite rules needed; overrides 404 no-cache headers).
	if ( ! empty( $options['enable_llms_txt'] ) && isset( $_SERVER['REQUEST_URI'] ) ) {
		$req_path  = (string) wp_parse_url( wp_unslash( (string) $_SERVER['REQUEST_URI'] ), PHP_URL_PATH );
		$llms_path = (string) wp_parse_url( home_url( '/llms.txt' ), PHP_URL_PATH );

		if ( '' !== $llms_path && rtrim( $req_path, '/' ) === rtrim( $llms_path, '/' ) ) {
			if ( function_exists( 'header_remove' ) ) {
				header_remove( 'Expires' );
				header_remove( 'Pragma' );
			}
			status_header( 200 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			header( 'Cache-Control: public, max-age=3600' );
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
 * Defers inline Markdown payload printing to `wp_footer` (after The Loop) when
 * `?format=md` is disabled so `do_blocks()` never executes before The Loop.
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
}
add_action( 'wp_enqueue_scripts', 'foa_cleaner_ext_enqueue_copy_markdown_assets', 20 );

/**
 * Print `window.foaCleanerExtCopyMd` configuration in `wp_footer` right before
 * footer scripts execute (ensuring The Loop has already run cleanly).
 *
 * @since 1.1.1
 */
function foa_cleaner_ext_print_copy_md_config(): void {
	if ( ! wp_script_is( 'foa-cleaner-ext-copy-md', 'enqueued' ) ) {
		return;
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || ! foa_cleaner_ext_is_post_exportable( $post ) ) {
		return;
	}

	$options = foa_cleaner_ext_get_options();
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

	wp_print_inline_script_tag(
		'window.foaCleanerExtCopyMd = ' . wp_json_encode( $payload ) . ';',
		array( 'id' => 'foa-cleaner-ext-copy-md-config' )
	);
}
add_action( 'wp_footer', 'foa_cleaner_ext_print_copy_md_config', 5 );

/**
 * Build the accessible "Copy MD" button HTML.
 *
 * @since 1.1.1
 *
 * @return string Button HTML.
 */
function foa_cleaner_ext_copy_md_button_markup(): string {
	return sprintf(
		'<button type="button" class="foa-copy-md-btn" data-foa-copy-md aria-label="%1$s"><span class="foa-copy-md-btn__label" aria-live="polite">%2$s</span></button>',
		esc_attr__( 'Copy post as Markdown', 'foa-cleaner-extended' ),
		esc_html__( 'Copy MD', 'foa-cleaner-extended' )
	);
}

/**
 * Inject the subtle "Copy MD" button beside FoA Cleaner's single-post Focus Mode toggle.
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

	$button  = foa_cleaner_ext_copy_md_button_markup();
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

/**
 * Cross-theme fallback: prepend a minimal "Copy MD" toolbar to single-post content
 * when another theme (without FoA Cleaner's Focus Mode slot) is active.
 *
 * @since 1.1.1
 *
 * @param string $content Post content HTML.
 * @return string Updated content HTML.
 */
function foa_cleaner_ext_copy_md_content_fallback( string $content ): string {
	if ( is_admin() || foa_cleaner_ext_is_theme_active() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$options = foa_cleaner_ext_get_options();
	if ( empty( $options['show_copy_md_link'] ) || false !== strpos( $content, 'data-foa-copy-md' ) ) {
		return $content;
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || ! foa_cleaner_ext_is_post_exportable( $post ) ) {
		return $content;
	}

	return '<div class="foa-reading-actions foa-copy-md-fallback">' . foa_cleaner_ext_copy_md_button_markup() . '</div>' . $content;
}
add_filter( 'the_content', 'foa_cleaner_ext_copy_md_content_fallback', 5 );
