<?php
/**
 * Create / Edit CV Page importer for FoA Cleaner Extended.
 *
 * Zero Jetpack dependency: parses canonical `cv-md/1.1` Markdown files
 * (YAML frontmatter + CommonMark body), stores a sanitized public `.md` copy
 * and optional companion PDF in the WordPress Media Library, and generates a
 * native WordPress Draft page using the `page-cv` template and pure core blocks
 * (`core/group`, `core/heading`, `core/paragraph`, `core/list`, `core/separator`).
 *
 * @package FoA_Cleaner_Extended
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FOA_CLEANER_EXT_CV_PAGE_ID_OPTION', 'foa_cleaner_cv_page_id' );
define( 'FOA_CLEANER_EXT_CV_FORMAT_REF_URL', 'https://github.com/ivans3m/cv-formatter' );
define( 'FOA_CLEANER_EXT_CV_MAX_MD_BYTES', 524288 );     // 512 KB.
define( 'FOA_CLEANER_EXT_CV_MAX_PDF_BYTES', 10485760 );  // 10 MB.

/**
 * Return the filterable URL for the canonical CV Markdown format reference.
 *
 * @since 1.0.0
 *
 * @return string Validated reference URL.
 */
function foa_cleaner_ext_get_cv_format_reference_url(): string {
	/**
	 * Filter the documentation URL describing the `cv-md/1.1` Markdown CV format.
	 *
	 * @since 1.0.0
	 *
	 * @param string $url Default GitHub reference URL.
	 */
	$url = (string) apply_filters( 'foa_cleaner_ext_cv_format_reference_url', FOA_CLEANER_EXT_CV_FORMAT_REF_URL );

	return esc_url_raw( $url, array( 'http', 'https' ) );
}

/**
 * Return the managed CV page post if it still exists and is not trashed.
 *
 * Automatically clears the stored option if the page was trashed or deleted
 * so the upload workflow returns immediately.
 *
 * @since 1.0.0
 *
 * @return WP_Post|null Active managed CV page, or null if none exists.
 */
function foa_cleaner_ext_get_managed_cv_page(): ?WP_Post {
	$page_id = absint( get_option( FOA_CLEANER_EXT_CV_PAGE_ID_OPTION, 0 ) );
	if ( $page_id <= 0 ) {
		return null;
	}

	$post = get_post( $page_id );
	if ( ! $post instanceof WP_Post || 'page' !== $post->post_type || 'trash' === $post->post_status ) {
		delete_option( FOA_CLEANER_EXT_CV_PAGE_ID_OPTION );
		return null;
	}

	return $post;
}

/**
 * Strip surrounding YAML quotes from a scalar string.
 *
 * @since 1.0.0
 *
 * @param string $value Raw YAML scalar.
 * @return string Unquoted string.
 */
function foa_cleaner_ext_unquote_yaml_scalar( string $value ): string {
	$value = trim( $value );
	$len   = strlen( $value );

	if ( $len >= 2 ) {
		$first = $value[0];
		$last  = $value[ $len - 1 ];
		if ( ( '"' === $first && '"' === $last ) || ( "'" === $first && "'" === $last ) ) {
			$value = substr( $value, 1, -1 );
			if ( '"' === $first ) {
				$value = str_replace( array( '\"', '\\\\' ), array( '"', '\\' ), $value );
			}
		}
	}

	return trim( $value );
}

/**
 * Safely parse and validate a `cv-md/1.1` Markdown file into frontmatter + body.
 *
 * @since 1.0.0
 *
 * @param string $raw Raw file contents.
 * @return array{meta: array<string, mixed>, body: string}|WP_Error Parsed data or error.
 */
function foa_cleaner_ext_parse_cv_markdown( string $raw ) {
	if ( '' === trim( $raw ) ) {
		return new WP_Error( 'foa_cv_empty', __( 'The uploaded Markdown file is empty.', 'foa-cleaner-extended' ) );
	}

	if ( false !== strpos( $raw, "\0" ) ) {
		return new WP_Error( 'foa_cv_binary', __( 'Binary files are not allowed. Please upload a plain-text UTF-8 Markdown (.md or .txt) file.', 'foa-cleaner-extended' ) );
	}

	if ( 0 === strncmp( $raw, "\xEF\xBB\xBF", 3 ) ) {
		$raw = substr( $raw, 3 );
	}

	if ( '' === wp_check_invalid_utf8( $raw ) ) {
		return new WP_Error( 'foa_cv_encoding', __( 'The uploaded file is not valid UTF-8 text.', 'foa-cleaner-extended' ) );
	}

	$normalized = str_replace( array( "\r\n", "\r" ), "\n", $raw );
	$meta       = array(
		'schema'             => '',
		'name'               => '',
		'headline'           => '',
		'location'           => '',
		'work_authorization' => '',
		'availability'       => '',
		'email'              => '',
		'phone'              => '',
		'links'              => array(),
	);
	$body       = $normalized;

	if ( preg_match( '/\A---[ \t]*\n/', $normalized ) ) {
		if ( ! preg_match( '/\A---[ \t]*\n(.*?)\n---[ \t]*(?:\n|\z)(.*)\z/s', $normalized, $parts ) ) {
			return new WP_Error(
				'foa_cv_malformed_frontmatter',
				__( 'Malformed YAML frontmatter: found opening "---" without a matching closing "---" delimiter.', 'foa-cleaner-extended' )
			);
		}

		$yaml_lines = explode( "\n", $parts[1] );
		$body       = trim( $parts[2] );
		$in_links   = false;
		$curr_link  = null;

		$allowed_scalars = array(
			'schema',
			'name',
			'headline',
			'location',
			'work_authorization',
			'availability',
			'email',
			'phone',
		);

		foreach ( $yaml_lines as $line ) {
			$trimmed = trim( $line );
			if ( '' === $trimmed || 0 === strpos( $trimmed, '#' ) ) {
				continue;
			}

			if ( $in_links && preg_match( '/^[ \t]+-\s*([a-zA-Z0-9_]+)\s*:\s*(.*)$/', $line, $m ) ) {
				if ( is_array( $curr_link ) && ! empty( $curr_link['label'] ) && ! empty( $curr_link['url'] ) ) {
					$meta['links'][] = $curr_link;
				}
				$curr_link = array(
					'label' => '',
					'url'   => '',
				);
				$k         = strtolower( $m[1] );
				if ( 'label' === $k || 'url' === $k ) {
					$curr_link[ $k ] = foa_cleaner_ext_unquote_yaml_scalar( $m[2] );
				}
				continue;
			}

			if ( $in_links && preg_match( '/^[ \t]{2,}([a-zA-Z0-9_]+)\s*:\s*(.*)$/', $line, $m ) && is_array( $curr_link ) ) {
				$k = strtolower( $m[1] );
				if ( 'label' === $k || 'url' === $k ) {
					$curr_link[ $k ] = foa_cleaner_ext_unquote_yaml_scalar( $m[2] );
				}
				continue;
			}

			if ( preg_match( '/^([a-zA-Z0-9_]+)\s*:\s*(.*)$/', $line, $m ) ) {
				if ( $in_links && is_array( $curr_link ) && ! empty( $curr_link['label'] ) && ! empty( $curr_link['url'] ) ) {
					$meta['links'][] = $curr_link;
				}
				$curr_link = null;
				$key       = strtolower( $m[1] );
				$val       = foa_cleaner_ext_unquote_yaml_scalar( $m[2] );

				if ( 'links' === $key ) {
					$in_links = true;
					continue;
				}

				$in_links = false;
				if ( in_array( $key, $allowed_scalars, true ) ) {
					$meta[ $key ] = $val;
				}
			}
		}

		if ( $in_links && is_array( $curr_link ) && ! empty( $curr_link['label'] ) && ! empty( $curr_link['url'] ) ) {
			$meta['links'][] = $curr_link;
		}
	}

	$meta['schema']             = sanitize_text_field( (string) $meta['schema'] );
	$meta['name']               = sanitize_text_field( (string) $meta['name'] );
	$meta['headline']           = sanitize_text_field( (string) $meta['headline'] );
	$meta['location']           = sanitize_text_field( (string) $meta['location'] );
	$meta['work_authorization'] = sanitize_text_field( (string) $meta['work_authorization'] );
	$meta['availability']       = sanitize_text_field( (string) $meta['availability'] );
	$meta['phone']              = sanitize_text_field( (string) $meta['phone'] );

	$raw_email     = sanitize_email( (string) $meta['email'] );
	$meta['email'] = is_email( $raw_email ) ? $raw_email : '';

	$clean_links = array();
	foreach ( array_slice( (array) $meta['links'], 0, 8 ) as $link ) {
		$label = sanitize_text_field( (string) ( $link['label'] ?? '' ) );
		$url   = esc_url_raw( (string) ( $link['url'] ?? '' ), array( 'http', 'https' ) );
		if ( '' !== $label && '' !== $url ) {
			$clean_links[] = array(
				'label' => $label,
				'url'   => $url,
			);
		}
	}
	$meta['links'] = $clean_links;

	// Protect fenced code blocks and inline code spans before stripping raw HTML tags.
	$protected = array();
	$body      = (string) preg_replace_callback(
		'/```[\s\S]*?```|`[^`\n]+`/',
		static function ( array $m ) use ( &$protected ): string {
			$key               = '%%FOACV_PROTECT_' . count( $protected ) . '%%';
			$protected[ $key ] = $m[0];
			return $key;
		},
		$body
	);

	// Convert CommonMark autolinks (<https://...>, <mailto:...>) to explicit Markdown links before tag stripping.
	$body = (string) preg_replace_callback(
		'/<((?:https?:\/\/|mailto:)[^>\s]+)>/i',
		static function ( array $m ): string {
			$url = esc_url_raw( $m[1], array( 'http', 'https', 'mailto' ) );
			if ( '' === $url ) {
				return '';
			}
			$label = preg_replace( '/^mailto:/i', '', $url );
			return '[' . $label . '](' . $url . ')';
		},
		$body
	);

	// Strip executable blocks including inner contents, then strip all remaining raw HTML tags
	// (while preserving non-tag comparisons like "latency < 5ms" and protected code spans).
	$body = (string) preg_replace( '/<(script|style|iframe|object|embed|svg)\b[^>]*>[\s\S]*?<\/\1>/i', '', $body );
	$body = (string) preg_replace( '/<!--[\s\S]*?-->/', '', $body );
	$body = (string) preg_replace( '/<\/?[a-zA-Z][a-zA-Z0-9:-]*(?:\s[^<>]*)?\/?>/', '', $body );

	if ( ! empty( $protected ) ) {
		$body = strtr( $body, $protected );
	}
	$body = trim( $body );

	$body = (string) preg_replace_callback(
		'/\[([^\]]+)\]\(\s*([^)\s]+)\s*\)/',
		static function ( array $m ): string {
			$url = esc_url_raw( $m[2], array( 'http', 'https', 'mailto' ) );
			if ( '' === $url ) {
				return $m[1];
			}
			return '[' . $m[1] . '](' . $url . ')';
		},
		$body
	);

	if ( '' === $meta['name'] && preg_match( '/\A#[ \t]+(.+?)(?:\n+|\z)(.*)\z/s', $body, $h1 ) ) {
		$meta['name'] = sanitize_text_field( $h1[1] );
		$body         = trim( $h1[2] );
	}

	if ( '' === $body ) {
		return new WP_Error(
			'foa_cv_empty_body',
			__( 'No CV body content found after the frontmatter. Include at least one Markdown section (e.g. ## Experience).', 'foa-cleaner-extended' )
		);
	}

	return array(
		'meta' => $meta,
		'body' => $body,
	);
}

/**
 * Apply typographic smart punctuation substitutions outside HTML tags and code spans.
 *
 * @since 1.0.0
 *
 * @param string $text HTML-escaped text without code spans.
 * @return string Text with smart quotes, apostrophes, dashes, and ellipses.
 */
function foa_cleaner_ext_cv_typographer( string $text ): string {
	$text = str_replace( '...', '…', $text );
	$text = (string) preg_replace( '/(?<!-)---(?!-)/', '—', $text );
	$text = (string) preg_replace( '/(?<!-)--(?!-)/', '–', $text );

	$parts = preg_split( '/(<[^>]+>)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) ) {
		return $text;
	}

	foreach ( $parts as $idx => $segment ) {
		if ( '' === $segment || '<' === $segment[0] ) {
			continue;
		}
		$segment       = (string) preg_replace( '/(^|[\s(\[{—–])"(?=\S)/u', '$1“', $segment );
		$segment       = str_replace( '"', '”', $segment );
		$segment       = (string) preg_replace( '/(^|[\s(\[{—–])\'(?=\S)/u', '$1‘', $segment );
		$segment       = str_replace( "'", '’', $segment );
		$parts[ $idx ] = $segment;
	}

	return implode( '', $parts );
}

/**
 * Format inline CommonMark syntax (code, links, bold, italic) safely as HTML.
 *
 * @since 1.0.0
 *
 * @param string $text Plain text line.
 * @return string Safe inline HTML.
 */
function foa_cleaner_ext_cv_format_inline_md( string $text ): string {
	$code_tokens = array();
	$text        = (string) preg_replace_callback(
		'/`([^`]+)`/',
		static function ( array $m ) use ( &$code_tokens ): string {
			$key                 = '%%FOACODE' . count( $code_tokens ) . '%%';
			$code_tokens[ $key ] = '<code>' . htmlspecialchars( $m[1], ENT_COMPAT | ENT_HTML5, 'UTF-8' ) . '</code>';
			return $key;
		},
		$text
	);

	$escaped = str_replace( array( '&', '<', '>' ), array( '&amp;', '&lt;', '&gt;' ), $text );

	$escaped = (string) preg_replace_callback(
		'/\[([^\]]+)\]\(([^)\s]+)\)/',
		static function ( array $m ): string {
			$raw_url = html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' );
			$url     = esc_url( $raw_url, array( 'http', 'https', 'mailto' ) );
			if ( '' === $url ) {
				return $m[1];
			}
			return '<a href="' . $url . '">' . $m[1] . '</a>';
		},
		$escaped
	);

	$escaped = (string) preg_replace( '/\*\*\*(.+?)\*\*\*/', '<strong><em>$1</em></strong>', $escaped );
	$escaped = (string) preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $escaped );
	$escaped = (string) preg_replace( '/(?<!\*)\*(?!\*)([^*]+?)(?<!\*)\*(?!\*)/', '<em>$1</em>', $escaped );
	$escaped = (string) preg_replace( '/(?<![\p{L}\p{N}_])_([^_\n]+?)_(?![\p{L}\p{N}_])/u', '<em>$1</em>', $escaped );
	$escaped = foa_cleaner_ext_cv_typographer( $escaped );

	if ( ! empty( $code_tokens ) ) {
		$escaped = strtr( $escaped, $code_tokens );
	}

	return wp_kses(
		$escaped,
		array(
			'a'      => array( 'href' => true ),
			'strong' => array(),
			'em'     => array(),
			'code'   => array(),
		)
	);
}

/**
 * Convert sanitized `cv-md/1.1` Markdown body into 100% native WordPress core blocks.
 *
 * Emits standard `core/heading`, `core/paragraph`, `core/list` + `core/list-item`,
 * and `core/separator` blocks inside a `core/group` (`is-style-cv`) container so
 * pages have zero Jetpack dependency and remain cleanly editable even if this
 * plugin is later deactivated.
 *
 * @since 1.0.0
 *
 * @param string $markdown Sanitized CommonMark body.
 * @return string Serialized Gutenberg core blocks markup.
 */
function foa_cleaner_ext_cv_markdown_to_blocks( string $markdown ): string {
	$lines       = explode( "\n", str_replace( array( "\r\n", "\r" ), "\n", $markdown ) );
	$blocks      = array();
	$list_items  = array();
	$list_type   = '';
	$para_lines  = array();
	$quote_lines = array();
	$in_code     = false;
	$code_lines  = array();

	$flush_para = static function () use ( &$para_lines, &$blocks ): void {
		if ( empty( $para_lines ) ) {
			return;
		}
		$html       = foa_cleaner_ext_cv_format_inline_md( implode( ' ', $para_lines ) );
		$blocks[]   = "<!-- wp:paragraph -->\n<p>" . $html . "</p>\n<!-- /wp:paragraph -->";
		$para_lines = array();
	};

	$flush_quote = static function () use ( &$quote_lines, &$blocks ): void {
		if ( empty( $quote_lines ) ) {
			return;
		}
		$html        = foa_cleaner_ext_cv_format_inline_md( implode( ' ', $quote_lines ) );
		$blocks[]    = "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>" . $html . "</p>\n<!-- /wp:paragraph --></blockquote>\n<!-- /wp:quote -->";
		$quote_lines = array();
	};

	$flush_list = static function () use ( &$list_items, &$list_type, &$blocks ): void {
		if ( empty( $list_items ) ) {
			return;
		}
		$serialized = array();
		foreach ( $list_items as $item ) {
			$sub_html = '';
			if ( ! empty( $item['children'] ) ) {
				$child_lis = array();
				foreach ( $item['children'] as $child_html ) {
					$child_lis[] = "<!-- wp:list-item -->\n<li>" . $child_html . "</li>\n<!-- /wp:list-item -->";
				}
				$sub_html = "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( '', $child_lis ) . "</ul>\n<!-- /wp:list -->";
			}
			$serialized[] = "<!-- wp:list-item -->\n<li>" . $item['html'] . $sub_html . "</li>\n<!-- /wp:list-item -->";
		}
		if ( 'ol' === $list_type ) {
			$blocks[] = "<!-- wp:list {\"ordered\":true} -->\n<ol class=\"wp-block-list\">" . implode( '', $serialized ) . "</ol>\n<!-- /wp:list -->";
		} else {
			$blocks[] = "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( '', $serialized ) . "</ul>\n<!-- /wp:list -->";
		}
		$list_items = array();
		$list_type  = '';
	};

	foreach ( $lines as $line ) {
		$trimmed = trim( $line );

		// Fenced code blocks (```).
		if ( 0 === strpos( $trimmed, '```' ) ) {
			if ( $in_code ) {
				$code_html  = esc_html( implode( "\n", $code_lines ) );
				$blocks[]   = "<!-- wp:code -->\n<pre class=\"wp-block-code\"><code>" . $code_html . "</code></pre>\n<!-- /wp:code -->";
				$code_lines = array();
				$in_code    = false;
			} else {
				$flush_para();
				$flush_quote();
				$flush_list();
				$in_code = true;
			}
			continue;
		}

		if ( $in_code ) {
			$code_lines[] = $line;
			continue;
		}

		if ( '' === $trimmed ) {
			$flush_para();
			$flush_quote();
			$flush_list();
			continue;
		}

		if ( preg_match( '/^(?:-{3,}|\*{3,}|_{3,})$/', $trimmed ) ) {
			$flush_para();
			$flush_quote();
			$flush_list();
			$blocks[] = "<!-- wp:separator -->\n<hr class=\"wp-block-separator has-alpha-channel-opacity\"/>\n<!-- /wp:separator -->";
			continue;
		}

		if ( preg_match( '/^(#{1,6})\s+(.+)$/', $trimmed, $m ) ) {
			$flush_para();
			$flush_quote();
			$flush_list();
			$level    = min( 6, max( 1, strlen( $m[1] ) ) );
			$html     = foa_cleaner_ext_cv_format_inline_md( $m[2] );
			$attrs    = 2 === $level ? '' : ' {"level":' . $level . '}';
			$blocks[] = sprintf(
				"<!-- wp:heading%1\$s -->\n<h%2\$d class=\"wp-block-heading\">%3\$s</h%2\$d>\n<!-- /wp:heading -->",
				$attrs,
				$level,
				$html
			);
			continue;
		}

		if ( preg_match( '/^>\s?(.*)$/', $trimmed, $m ) ) {
			$flush_para();
			$flush_list();
			$quote_lines[] = $m[1];
			continue;
		}

		// Nested bullet list item (2+ leading spaces or a tab).
		if ( preg_match( '/^(?:[ ]{2,}|\t+)[-*]\s+(.+)$/', $line, $m ) && ! empty( $list_items ) ) {
			$last_idx                                = count( $list_items ) - 1;
			$list_items[ $last_idx ]['children'][]   = foa_cleaner_ext_cv_format_inline_md( $m[1] );
			continue;
		}

		if ( preg_match( '/^[-*]\s+(.+)$/', $trimmed, $m ) ) {
			$flush_para();
			$flush_quote();
			if ( 'ol' === $list_type ) {
				$flush_list();
			}
			$list_type    = 'ul';
			$list_items[] = array(
				'html'     => foa_cleaner_ext_cv_format_inline_md( $m[1] ),
				'children' => array(),
			);
			continue;
		}

		if ( preg_match( '/^\d+\.\s+(.+)$/', $trimmed, $m ) ) {
			$flush_para();
			$flush_quote();
			if ( 'ul' === $list_type ) {
				$flush_list();
			}
			$list_type    = 'ol';
			$list_items[] = array(
				'html'     => foa_cleaner_ext_cv_format_inline_md( $m[1] ),
				'children' => array(),
			);
			continue;
		}

		$flush_quote();
		$flush_list();
		$para_lines[] = $trimmed;
	}

	if ( $in_code && ! empty( $code_lines ) ) {
		$blocks[] = "<!-- wp:code -->\n<pre class=\"wp-block-code\"><code>" . esc_html( implode( "\n", $code_lines ) ) . "</code></pre>\n<!-- /wp:code -->";
	}

	$flush_para();
	$flush_quote();
	$flush_list();

	return "<!-- wp:group {\"className\":\"is-style-cv\",\"layout\":{\"type\":\"default\"}} -->\n"
		. "<div class=\"wp-block-group is-style-cv\">\n"
		. implode( "\n\n", $blocks ) . "\n"
		. "</div>\n"
		. '<!-- /wp:group -->';
}

/**
 * Strip the Markdown-only trailing `## Facts` section (and localized equivalents)
 * before publishing a downloadable public `.md` file.
 *
 * @since 1.0.0
 *
 * @param string $markdown Sanitized Markdown body.
 * @return string Public Markdown body without trailing Facts notes.
 */
function foa_cleaner_ext_strip_cv_facts_from_markdown( string $markdown ): string {
	$stripped = preg_replace(
		'/(?:\A|\n)##[ \t]+(?:facts|feiten|fakten|faits)[ \t]*(?:\n.*)?\z/is',
		'',
		$markdown
	);

	return is_string( $stripped ) ? trim( $stripped ) : trim( $markdown );
}

/**
 * Rebuild a clean, sanitized public `cv-md/1.1` Markdown document for downloads.
 *
 * @since 1.0.0
 *
 * @param array{meta: array<string, mixed>, body: string} $parsed Validated CV data.
 * @return string Clean UTF-8 Markdown document.
 */
function foa_cleaner_ext_build_public_cv_markdown( array $parsed ): string {
	$meta       = $parsed['meta'];
	$public_md  = foa_cleaner_ext_strip_cv_facts_from_markdown( (string) $parsed['body'] );
	$yaml_lines = array();

	$scalar_keys = array(
		'schema',
		'name',
		'headline',
		'location',
		'work_authorization',
		'availability',
		'email',
		'phone',
	);

	foreach ( $scalar_keys as $key ) {
		if ( ! empty( $meta[ $key ] ) ) {
			$val          = str_replace( array( '\\', '"' ), array( '\\\\', '\"' ), (string) $meta[ $key ] );
			$yaml_lines[] = $key . ': "' . $val . '"';
		}
	}

	if ( ! empty( $meta['links'] ) && is_array( $meta['links'] ) ) {
		$yaml_lines[] = 'links:';
		foreach ( $meta['links'] as $link ) {
			$label        = str_replace( array( '\\', '"' ), array( '\\\\', '\"' ), (string) $link['label'] );
			$url          = str_replace( array( '\\', '"' ), array( '\\\\', '\"' ), (string) $link['url'] );
			$yaml_lines[] = '  - label: "' . $label . '"';
			$yaml_lines[] = '    url: "' . $url . '"';
		}
	}

	if ( empty( $yaml_lines ) ) {
		return $public_md . "\n";
	}

	return "---\n" . implode( "\n", $yaml_lines ) . "\n---\n\n" . $public_md . "\n";
}

/**
 * Store a validated, sanitized public CV Markdown copy in the WordPress Media Library.
 *
 * Uses `.md` (`text/markdown`) via this plugin's MIME support, with a safe `.txt`
 * fallback if another filter blocks `.md`.
 *
 * @since 1.0.0
 *
 * @param array{meta: array<string, mixed>, body: string} $parsed   Validated CV data.
 * @param string                                          $filename Desired base filename (without extension).
 * @return string|WP_Error Public file URL on success, or WP_Error on failure.
 */
function foa_cleaner_ext_store_cv_markdown_file( array $parsed, string $filename ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new WP_Error( 'foa_cv_md_cap', __( 'You do not have permission to upload files.', 'foa-cleaner-extended' ) );
	}

	$safe_base = sanitize_file_name( $filename );
	if ( '' === $safe_base ) {
		$safe_base = 'cv';
	}

	$public_md = foa_cleaner_ext_build_public_cv_markdown( $parsed );

	if ( foa_cleaner_ext_is_markdown_upload_allowed() ) {
		$checked   = wp_check_filetype( 'cv.md' );
		$ext       = 'md';
		$mime_type = ! empty( $checked['type'] ) ? (string) $checked['type'] : 'text/markdown';
	} else {
		$ext       = 'txt';
		$mime_type = 'text/plain';
	}

	$uploaded = wp_upload_bits( $safe_base . '.' . $ext, null, $public_md );

	if ( ! empty( $uploaded['error'] ) || empty( $uploaded['file'] ) || empty( $uploaded['url'] ) ) {
		$msg = ! empty( $uploaded['error'] )
			? (string) $uploaded['error']
			: __( 'Could not save the Markdown file to the uploads directory.', 'foa-cleaner-extended' );
		return new WP_Error( 'foa_cv_md_store', $msg );
	}

	$attachment_id = wp_insert_attachment(
		array(
			'guid'           => (string) $uploaded['url'],
			'post_mime_type' => $mime_type,
			'post_title'     => sanitize_file_name( pathinfo( (string) $uploaded['file'], PATHINFO_FILENAME ) ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		(string) $uploaded['file'],
		0,
		true
	);

	if ( is_wp_error( $attachment_id ) ) {
		wp_delete_file( (string) $uploaded['file'] );
		return $attachment_id;
	}

	if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}

	$attach_meta = wp_generate_attachment_metadata( $attachment_id, (string) $uploaded['file'] );
	if ( is_array( $attach_meta ) ) {
		wp_update_attachment_metadata( $attachment_id, $attach_meta );
	}

	return array(
		'id'  => (int) $attachment_id,
		'url' => (string) $uploaded['url'],
	);
}

/**
 * Build Gutenberg block markup for a CV page from parsed `cv-md/1.1` data.
 *
 * Uses 100% native core blocks (zero Jetpack dependency).
 *
 * @since 1.0.0
 *
 * @param array{meta: array<string, mixed>, body: string} $parsed           Parsed CV data.
 * @param string                                          $download_url     Optional primary PDF or `.md` download URL.
 * @param string                                          $download_label   Optional button label (defaults to "Download PDF").
 * @param string                                          $secondary_md_url Optional secondary `.md` URL rendered beneath "Download PDF".
 * @return string Serialized Gutenberg block content.
 */
function foa_cleaner_ext_build_cv_page_blocks( array $parsed, string $download_url = '', string $download_label = '', string $secondary_md_url = '' ): string {
	$meta = $parsed['meta'];
	$body = $parsed['body'];

	$name     = '' !== $meta['name'] ? $meta['name'] : __( 'Curriculum Vitae', 'foa-cleaner-extended' );
	$headline = (string) $meta['headline'];

	$meta_parts = array();
	foreach ( array( 'location', 'work_authorization', 'availability', 'phone' ) as $field ) {
		if ( ! empty( $meta[ $field ] ) ) {
			$meta_parts[] = esc_html( (string) $meta[ $field ] );
		}
	}
	if ( ! empty( $meta['email'] ) ) {
		$email        = (string) $meta['email'];
		$meta_parts[] = sprintf( '<a href="mailto:%1$s">%2$s</a>', esc_attr( $email ), esc_html( $email ) );
	}
	foreach ( (array) $meta['links'] as $link ) {
		$meta_parts[] = sprintf(
			'<a href="%1$s" rel="noopener noreferrer">%2$s</a>',
			esc_url( (string) $link['url'] ),
			esc_html( (string) $link['label'] )
		);
	}

	$blocks   = array();
	$blocks[] = '<!-- wp:group {"tagName":"header","className":"foa-cv-header","layout":{"type":"default"}} -->';
	$blocks[] = '<header class="wp-block-group foa-cv-header">';
	$blocks[] = '<!-- wp:group {"className":"foa-cv-header__top","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"top"}} -->';
	$blocks[] = '<div class="wp-block-group foa-cv-header__top">';
	$blocks[] = '<!-- wp:group {"style":{"spacing":{"blockGap":"0.25rem"}},"layout":{"type":"default"}} -->';
	$blocks[] = '<div class="wp-block-group">';
	$blocks[] = '<!-- wp:heading {"level":1,"className":"foa-cv-header__name","fontSize":"2-xl"} -->';
	$blocks[] = '<h1 class="wp-block-heading foa-cv-header__name has-2-xl-font-size">' . esc_html( $name ) . '</h1>';
	$blocks[] = '<!-- /wp:heading -->';

	if ( '' !== $headline ) {
		$blocks[] = '<!-- wp:paragraph {"className":"foa-cv-header__headline is-style-lead"} -->';
		$blocks[] = '<p class="foa-cv-header__headline is-style-lead">' . esc_html( $headline ) . '</p>';
		$blocks[] = '<!-- /wp:paragraph -->';
	}

	$blocks[] = '</div>';
	$blocks[] = '<!-- /wp:group -->';

	if ( '' !== $download_url ) {
		$safe_url  = esc_url( $download_url );
		$btn_label = '' !== $download_label ? $download_label : __( 'Download PDF', 'foa-cleaner-extended' );

		if ( '' !== $secondary_md_url ) {
			$safe_md_url = esc_url( $secondary_md_url );
			$blocks[]    = '<!-- wp:group {"className":"foa-cv-header__actions foa-cv-no-print","layout":{"type":"flex","orientation":"vertical","justifyContent":"center"}} -->';
			$blocks[]    = '<div class="wp-block-group foa-cv-header__actions foa-cv-no-print">';
			$blocks[]    = '<!-- wp:buttons -->';
			$blocks[]    = '<div class="wp-block-buttons">';
			$blocks[]    = '<!-- wp:button {"className":"is-style-ghost"} -->';
			$blocks[]    = '<div class="wp-block-button is-style-ghost"><a class="wp-block-button__link wp-element-button" href="' . $safe_url . '">' . esc_html( $btn_label ) . '</a></div>';
			$blocks[]    = '<!-- /wp:button -->';
			$blocks[]    = '</div>';
			$blocks[]    = '<!-- /wp:buttons -->';
			$blocks[]    = '<!-- wp:paragraph {"align":"center","className":"foa-cv-header__md-link"} -->';
			$blocks[]    = '<p class="has-text-align-center foa-cv-header__md-link"><a href="' . $safe_md_url . '">' . esc_html__( 'Download CV.md', 'foa-cleaner-extended' ) . '</a></p>';
			$blocks[]    = '<!-- /wp:paragraph -->';
			$blocks[]    = '</div>';
			$blocks[]    = '<!-- /wp:group -->';
		} else {
			$blocks[] = '<!-- wp:buttons {"className":"foa-cv-no-print"} -->';
			$blocks[] = '<div class="wp-block-buttons foa-cv-no-print">';
			$blocks[] = '<!-- wp:button {"className":"is-style-ghost foa-cv-md-download"} -->';
			$blocks[] = '<div class="wp-block-button is-style-ghost foa-cv-md-download"><a class="wp-block-button__link wp-element-button" href="' . $safe_url . '">' . esc_html( $btn_label ) . '</a></div>';
			$blocks[] = '<!-- /wp:button -->';
			$blocks[] = '</div>';
			$blocks[] = '<!-- /wp:buttons -->';
		}
	}

	$blocks[] = '</div>';
	$blocks[] = '<!-- /wp:group -->';

	if ( ! empty( $meta_parts ) ) {
		$blocks[] = '<!-- wp:paragraph {"className":"foa-cv-header__meta"} -->';
		$blocks[] = '<p class="foa-cv-header__meta">' . implode( ' · ', $meta_parts ) . '</p>';
		$blocks[] = '<!-- /wp:paragraph -->';
	}

	$blocks[] = '</header>';
	$blocks[] = '<!-- /wp:group -->';
	$blocks[] = '';
	$blocks[] = foa_cleaner_ext_cv_markdown_to_blocks( $body );

	return implode( "\n", $blocks );
}

/**
 * Validate and upload an optional companion PDF file to the Media Library.
 *
 * @since 1.0.0
 *
 * @param array<string, mixed> $file Entry from `$_FILES['cv_pdf']`.
 * @return string|WP_Error Attachment URL on success, or WP_Error on failure.
 */
function foa_cleaner_ext_handle_cv_pdf_upload( array $file ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new WP_Error( 'foa_cv_pdf_cap', __( 'You do not have permission to upload PDF files.', 'foa-cleaner-extended' ) );
	}

	if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== (int) $file['error'] ) {
		return new WP_Error( 'foa_cv_pdf_upload_err', __( 'PDF upload failed. Please try again.', 'foa-cleaner-extended' ) );
	}

	$size = isset( $file['size'] ) ? (int) $file['size'] : 0;
	if ( $size <= 0 || $size > FOA_CLEANER_EXT_CV_MAX_PDF_BYTES ) {
		return new WP_Error( 'foa_cv_pdf_size', __( 'PDF file must be smaller than 10 MB.', 'foa-cleaner-extended' ) );
	}

	$tmp_name = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
	if ( '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
		return new WP_Error( 'foa_cv_pdf_invalid', __( 'Invalid PDF upload.', 'foa-cleaner-extended' ) );
	}

	$header = file_get_contents( $tmp_name, false, null, 0, 5 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading 5-byte magic header from uploaded temp file.
	if ( '%PDF-' !== $header ) {
		return new WP_Error( 'foa_cv_pdf_magic', __( 'The uploaded PDF file is not a valid PDF document.', 'foa-cleaner-extended' ) );
	}

	if ( ! function_exists( 'wp_handle_upload' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}

	$uploaded = wp_handle_upload(
		$file,
		array(
			'test_form' => false,
			'mimes'     => array( 'pdf' => 'application/pdf' ),
		)
	);

	if ( isset( $uploaded['error'] ) || empty( $uploaded['file'] ) || empty( $uploaded['url'] ) ) {
		$err_msg = isset( $uploaded['error'] ) ? (string) $uploaded['error'] : __( 'Could not store PDF file.', 'foa-cleaner-extended' );
		return new WP_Error( 'foa_cv_pdf_store', $err_msg );
	}

	$attachment_id = wp_insert_attachment(
		array(
			'guid'           => (string) $uploaded['url'],
			'post_mime_type' => 'application/pdf',
			'post_title'     => sanitize_file_name( pathinfo( $uploaded['file'], PATHINFO_FILENAME ) ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		$uploaded['file'],
		0,
		true
	);

	if ( is_wp_error( $attachment_id ) ) {
		wp_delete_file( (string) $uploaded['file'] );
		return $attachment_id;
	}

	$attach_meta = wp_generate_attachment_metadata( $attachment_id, $uploaded['file'] );
	if ( is_array( $attach_meta ) ) {
		wp_update_attachment_metadata( $attachment_id, $attach_meta );
	}

	return array(
		'id'  => (int) $attachment_id,
		'url' => (string) $uploaded['url'],
	);
}

/**
 * Render the Create / Edit CV Page panel inside the Extended tab.
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_render_cv_builder_panel(): void {
	$cv_page     = foa_cleaner_ext_get_managed_cv_page();
	$ref_url     = foa_cleaner_ext_get_cv_format_reference_url();
	$can_write   = current_user_can( 'publish_pages' );
	$panel_title = ( $cv_page instanceof WP_Post )
		? __( 'Edit CV Page', 'foa-cleaner-extended' )
		: __( 'Create CV Page', 'foa-cleaner-extended' );
	?>
	<section
		class="foa-admin-panel foa-cv-panel"
		aria-labelledby="foa-cv-builder-heading"
		data-foa-cv-panel
	>
		<div class="foa-admin-panel__header">
			<div class="foa-cv-panel__title-row">
				<h2 id="foa-cv-builder-heading" class="foa-admin-panel__title"><?php echo esc_html( $panel_title ); ?></h2>
				<?php if ( $cv_page instanceof WP_Post ) : ?>
					<?php if ( 'publish' === $cv_page->post_status ) : ?>
						<span class="foa-plugin-badge is-active" data-foa-cv-status-badge><?php esc_html_e( 'Published', 'foa-cleaner-extended' ); ?></span>
					<?php else : ?>
						<span class="foa-plugin-badge is-draft" data-foa-cv-status-badge><?php esc_html_e( 'Draft', 'foa-cleaner-extended' ); ?></span>
					<?php endif; ?>
				<?php endif; ?>
			</div>
			<p class="foa-admin-panel__subtitle">
				<?php esc_html_e( 'Import a canonical Markdown CV (cv-md/1.1) to generate a print-ready CV page using native WordPress core blocks — no Jetpack or third-party block plugins required.', 'foa-cleaner-extended' ); ?>
				<a href="<?php echo esc_url( $ref_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'CV Markdown format reference →', 'foa-cleaner-extended' ); ?></a>
			</p>
		</div>

		<div class="foa-cv-panel__body" data-foa-cv-state-container>
			<?php if ( $cv_page instanceof WP_Post ) : ?>
				<?php
				$is_draft = 'publish' !== $cv_page->post_status;
				$view_url = $is_draft ? get_preview_post_link( $cv_page ) : get_permalink( $cv_page );
				$edit_url = get_edit_post_link( $cv_page->ID, 'raw' );
				?>
				<div class="foa-cv-page-summary" data-foa-cv-summary data-page-id="<?php echo esc_attr( (string) $cv_page->ID ); ?>">
					<div class="foa-cv-page-summary__info">
						<strong class="foa-cv-page-summary__title"><?php echo esc_html( html_entity_decode( wp_strip_all_tags( get_the_title( $cv_page ) ), ENT_QUOTES, 'UTF-8' ) ); ?></strong>
						<code class="foa-cv-page-summary__slug">/<?php echo esc_html( $cv_page->post_name ); ?>/</code>
					</div>
					<div class="foa-cv-page-summary__actions">
						<?php if ( $is_draft && $can_write ) : ?>
							<button type="button" class="button button-primary" data-foa-cv-publish data-page-id="<?php echo esc_attr( (string) $cv_page->ID ); ?>">
								<?php esc_html_e( 'Publish', 'foa-cleaner-extended' ); ?>
							</button>
						<?php endif; ?>
						<?php if ( current_user_can( 'edit_post', $cv_page->ID ) ) : ?>
							<button type="button" class="button button-secondary" data-foa-cv-open-update-modal data-page-id="<?php echo esc_attr( (string) $cv_page->ID ); ?>">
								<?php esc_html_e( 'Update from Markdown', 'foa-cleaner-extended' ); ?>
							</button>
						<?php endif; ?>
						<?php if ( $view_url ) : ?>
							<a href="<?php echo esc_url( $view_url ); ?>" class="button button-secondary" target="_blank" rel="noopener noreferrer" data-foa-cv-view-link>
								<?php echo $is_draft ? esc_html__( 'Preview', 'foa-cleaner-extended' ) : esc_html__( 'View', 'foa-cleaner-extended' ); ?>
							</a>
						<?php endif; ?>
						<?php if ( $edit_url ) : ?>
							<a href="<?php echo esc_url( $edit_url ); ?>" class="button button-secondary">
								<?php esc_html_e( 'Edit', 'foa-cleaner-extended' ); ?>
							</a>
						<?php endif; ?>
						<?php if ( current_user_can( 'delete_post', $cv_page->ID ) ) : ?>
							<button type="button" class="button button-link-delete foa-cv-delete-btn" data-foa-cv-delete data-page-id="<?php echo esc_attr( (string) $cv_page->ID ); ?>">
								<?php esc_html_e( 'Delete', 'foa-cleaner-extended' ); ?>
							</button>
						<?php endif; ?>
					</div>
				</div>
			<?php else : ?>
				<div class="foa-cv-upload-cta" data-foa-cv-upload-cta>
					<?php if ( $can_write ) : ?>
						<button type="button" class="button button-primary" data-foa-cv-open-modal>
							<?php esc_html_e( 'Upload CV Markdown', 'foa-cleaner-extended' ); ?>
						</button>
						<span class="foa-plugin-active-note"><?php esc_html_e( 'Creates a Draft page at /cv/ using the CV / Resume template.', 'foa-cleaner-extended' ); ?></span>
					<?php else : ?>
						<span class="foa-plugin-active-note"><?php esc_html_e( 'You need permission to publish pages to create a CV page.', 'foa-cleaner-extended' ); ?></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<p class="foa-plugin-card__message" role="status" aria-live="polite" data-foa-cv-panel-message></p>
		</div>
	</section>
	<?php
}

/**
 * Track whether the plugin itself is currently writing the managed CV page,
 * so manual edits in the Block Editor invalidate stale cached Markdown source.
 *
 * @since 1.1.1
 *
 * @param bool|null $state Optional flag setter.
 * @return bool Current internal-save state.
 */
function foa_cleaner_ext_cv_internal_save( ?bool $state = null ): bool {
	static $active = false;
	if ( null !== $state ) {
		$active = $state;
	}
	return $active;
}

/**
 * Clear stored CV Markdown source if the managed CV page is edited manually
 * in the Block Editor, ensuring `?format=md` serializes the latest edits.
 *
 * @since 1.1.1
 *
 * @param int $post_id Saved page ID.
 */
function foa_cleaner_ext_invalidate_cv_markdown_on_manual_edit( int $post_id ): void {
	if ( foa_cleaner_ext_cv_internal_save() || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}

	$managed_id = absint( get_option( FOA_CLEANER_EXT_CV_PAGE_ID_OPTION, 0 ) );
	if ( $managed_id > 0 && $managed_id === $post_id ) {
		delete_post_meta( $post_id, '_foa_cleaner_cv_source_markdown' );
	}
}
add_action( 'save_post_page', 'foa_cleaner_ext_invalidate_cv_markdown_on_manual_edit', 20 );

/**
 * Resolve the existing companion PDF attachment ID & URL for a managed CV page,
 * validating that the attachment still exists and recovering legacy v1.0.0 PDFs
 * linked directly in post content.
 *
 * @since 1.1.1
 *
 * @param WP_Post $cv_page Managed CV page post object.
 * @return array{id: int, url: string} Validated attachment ID and URL (0 / '' if absent).
 */
function foa_cleaner_ext_resolve_existing_cv_pdf( WP_Post $cv_page ): array {
	$pdf_id = absint( get_post_meta( $cv_page->ID, '_foa_cleaner_cv_pdf_attachment_id', true ) );
	if ( $pdf_id > 0 ) {
		$url = wp_get_attachment_url( $pdf_id );
		if ( is_string( $url ) && '' !== $url ) {
			return array(
				'id'  => $pdf_id,
				'url' => $url,
			);
		}
		delete_post_meta( $cv_page->ID, '_foa_cleaner_cv_pdf_attachment_id' );
	}

	// Legacy v1.0.0 recovery: inspect the CV Header primary button URL for a stored PDF attachment.
	if ( preg_match( '/class="wp-block-button is-style-ghost"><a[^>]+href="([^"]+\.pdf(?:\?[^"]*)?)"/i', $cv_page->post_content, $m ) ) {
		$legacy_url = esc_url_raw( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ), array( 'http', 'https' ) );
		if ( '' !== $legacy_url ) {
			$recovered_id = function_exists( 'attachment_url_to_postid' ) ? absint( attachment_url_to_postid( $legacy_url ) ) : 0;
			if ( $recovered_id > 0 ) {
				update_post_meta( $cv_page->ID, '_foa_cleaner_cv_pdf_attachment_id', $recovered_id );
			}
			return array(
				'id'  => $recovered_id,
				'url' => $legacy_url,
			);
		}
	}

	return array(
		'id'  => 0,
		'url' => '',
	);
}

/**
 * Render the native `<dialog>` CV upload modal.
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_render_cv_upload_modal(): void {
	$managed_cv = foa_cleaner_ext_get_managed_cv_page();
	$can_create = current_user_can( 'publish_pages' );
	$can_update = $managed_cv instanceof WP_Post && current_user_can( 'edit_post', $managed_cv->ID );

	if ( ! $can_create && ! $can_update ) {
		return;
	}

	$ref_url          = foa_cleaner_ext_get_cv_format_reference_url();
	$existing_pdf     = $managed_cv instanceof WP_Post ? foa_cleaner_ext_resolve_existing_cv_pdf( $managed_cv ) : array( 'id' => 0, 'url' => '' );
	$has_existing_pdf = '' !== $existing_pdf['url'];
	?>
	<dialog class="foa-modal" id="foa-cv-upload-modal" aria-labelledby="foa-cv-modal-title">
		<div class="foa-modal__header">
			<h3 id="foa-cv-modal-title" class="foa-modal__title" data-foa-cv-modal-title><?php esc_html_e( 'Create CV Page from Markdown', 'foa-cleaner-extended' ); ?></h3>
			<button type="button" class="foa-modal__close" data-foa-cv-close-modal aria-label="<?php esc_attr_e( 'Close modal', 'foa-cleaner-extended' ); ?>">&times;</button>
		</div>

		<form class="foa-modal__form" data-foa-cv-upload-form data-mode="create" enctype="multipart/form-data">
			<div class="foa-modal__body">
				<p class="foa-modal__intro">
					<?php esc_html_e( 'Upload a UTF-8 Markdown file following the cv-md/1.1 schema. Frontmatter populates the CV Header; the body is converted into clean native WordPress core blocks.', 'foa-cleaner-extended' ); ?>
					<a href="<?php echo esc_url( $ref_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View format reference →', 'foa-cleaner-extended' ); ?></a>
				</p>

				<div class="foa-modal__field">
					<label for="foa-cv-md-file">
						<?php esc_html_e( 'CV Markdown File (.md, .markdown, or .txt)', 'foa-cleaner-extended' ); ?>
						<span class="required">*</span>
					</label>
					<input
						type="file"
						id="foa-cv-md-file"
						name="cv_markdown"
						accept=".md,.markdown,.txt,text/markdown,text/plain"
						required
					/>
					<p class="description">
						<?php esc_html_e( 'UTF-8 plain-text Markdown, max 512 KB. Trailing ## Facts sections are hidden automatically on the frontend and stripped from the downloadable public cv.md copy.', 'foa-cleaner-extended' ); ?>
					</p>
				</div>

				<div class="foa-modal__field">
					<label for="foa-cv-pdf-file"><?php esc_html_e( 'Companion PDF File (optional)', 'foa-cleaner-extended' ); ?></label>
					<input type="file" id="foa-cv-pdf-file" name="cv_pdf" accept=".pdf,application/pdf" />
					<p class="description"><?php esc_html_e( 'Uploaded to the Media Library and linked to the "Download PDF" button in the CV Header, with a subtle "Download CV.md" link right beneath it. If left blank, the button becomes "Download CV.MD".', 'foa-cleaner-extended' ); ?></p>
				</div>

				<?php if ( $has_existing_pdf ) : ?>
					<div class="foa-modal__field" data-foa-cv-keep-pdf-field hidden>
						<label for="foa-cv-keep-pdf">
							<input type="checkbox" id="foa-cv-keep-pdf" name="keep_existing_pdf" value="1" checked />
							<?php esc_html_e( 'Keep current companion PDF if no replacement PDF is uploaded', 'foa-cleaner-extended' ); ?>
						</label>
					</div>
				<?php endif; ?>

				<div class="foa-modal__field" data-foa-cv-slug-field>
					<label for="foa-cv-slug"><?php esc_html_e( 'Page Slug', 'foa-cleaner-extended' ); ?></label>
					<input type="text" id="foa-cv-slug" name="cv_slug" value="cv" class="regular-text" placeholder="cv" />
					<p class="description"><?php esc_html_e( 'Defaults to /cv/. The page is created as a Draft so you can preview it before publishing.', 'foa-cleaner-extended' ); ?></p>
				</div>

				<p class="foa-plugin-card__message" role="alert" aria-live="polite" data-foa-cv-modal-message></p>
			</div>

			<div class="foa-modal__footer">
				<button type="button" class="button button-secondary" data-foa-cv-close-modal><?php esc_html_e( 'Cancel', 'foa-cleaner-extended' ); ?></button>
				<button type="submit" class="button button-primary" data-foa-cv-submit><?php esc_html_e( 'Create Draft CV Page', 'foa-cleaner-extended' ); ?></button>
			</div>
		</form>
	</dialog>
	<?php
}

/**
 * AJAX handler: validate uploaded CV Markdown (+ optional PDF) and create Draft CV page.
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_ajax_create_cv_page(): void {
	check_ajax_referer( 'foa_cleaner_ext_cv_action', 'nonce' );

	if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'publish_pages' ) ) {
		wp_send_json_error(
			array( 'message' => __( 'You do not have permission to create CV pages.', 'foa-cleaner-extended' ) ),
			403
		);
	}

	if ( foa_cleaner_ext_get_managed_cv_page() instanceof WP_Post ) {
		wp_send_json_error(
			array( 'message' => __( 'A CV page already exists. Delete it first before uploading a new one.', 'foa-cleaner-extended' ) ),
			409
		);
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated below.
	$md_file = isset( $_FILES['cv_markdown'] ) && is_array( $_FILES['cv_markdown'] ) ? $_FILES['cv_markdown'] : null;

	if ( ! $md_file || empty( $md_file['tmp_name'] ) || ! is_uploaded_file( (string) $md_file['tmp_name'] ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Please select a Markdown (.md, .markdown, or .txt) file to upload.', 'foa-cleaner-extended' ) ),
			400
		);
	}

	if ( ! empty( $md_file['error'] ) && UPLOAD_ERR_OK !== (int) $md_file['error'] ) {
		wp_send_json_error(
			array( 'message' => __( 'File upload failed. Please try again.', 'foa-cleaner-extended' ) ),
			400
		);
	}

	$md_size = isset( $md_file['size'] ) ? (int) $md_file['size'] : 0;
	if ( $md_size <= 0 || $md_size > FOA_CLEANER_EXT_CV_MAX_MD_BYTES ) {
		wp_send_json_error(
			array( 'message' => __( 'Markdown file must be between 1 byte and 512 KB.', 'foa-cleaner-extended' ) ),
			400
		);
	}

	$md_name = isset( $md_file['name'] ) ? sanitize_file_name( wp_unslash( (string) $md_file['name'] ) ) : '';
	$md_ext  = strtolower( pathinfo( $md_name, PATHINFO_EXTENSION ) );
	if ( ! in_array( $md_ext, array( 'md', 'markdown', 'txt' ), true ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Only .md, .markdown, or .txt files are allowed.', 'foa-cleaner-extended' ) ),
			400
		);
	}

	$raw_md = file_get_contents( (string) $md_file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading validated uploaded temp file.
	if ( ! is_string( $raw_md ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Could not read the uploaded Markdown file.', 'foa-cleaner-extended' ) ),
			400
		);
	}

	$parsed = foa_cleaner_ext_parse_cv_markdown( $raw_md );
	if ( is_wp_error( $parsed ) ) {
		wp_send_json_error( array( 'message' => $parsed->get_error_message() ), 400 );
	}

	$raw_slug  = isset( $_POST['cv_slug'] ) ? sanitize_title( wp_unslash( (string) $_POST['cv_slug'] ) ) : 'cv';
	$page_slug = '' !== $raw_slug ? $raw_slug : 'cv';

	$pdf_url           = '';
	$pdf_attachment_id = 0;
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated in helper.
	if ( isset( $_FILES['cv_pdf'] ) && is_array( $_FILES['cv_pdf'] ) && ! empty( $_FILES['cv_pdf']['name'] ) ) {
		$pdf_result = foa_cleaner_ext_handle_cv_pdf_upload( $_FILES['cv_pdf'] );
		if ( is_wp_error( $pdf_result ) ) {
			wp_send_json_error( array( 'message' => $pdf_result->get_error_message() ), 400 );
		}
		$pdf_attachment_id = (int) $pdf_result['id'];
		$pdf_url           = (string) $pdf_result['url'];
	}

	$md_base   = pathinfo( $md_name, PATHINFO_FILENAME );
	$md_result = foa_cleaner_ext_store_cv_markdown_file( $parsed, '' !== $md_base ? $md_base : $page_slug );
	if ( is_wp_error( $md_result ) ) {
		if ( $pdf_attachment_id > 0 ) {
			wp_delete_attachment( $pdf_attachment_id, true );
		}
		wp_send_json_error( array( 'message' => $md_result->get_error_message() ), 400 );
	}
	$md_attachment_id = (int) $md_result['id'];
	$md_url           = (string) $md_result['url'];

	if ( '' !== $pdf_url ) {
		$download_url     = $pdf_url;
		$download_label   = __( 'Download PDF', 'foa-cleaner-extended' );
		$secondary_md_url = $md_url;
	} else {
		$download_url     = $md_url;
		$download_label   = __( 'Download CV.MD', 'foa-cleaner-extended' );
		$secondary_md_url = '';
	}

	$page_title = ! empty( $parsed['meta']['name'] )
		? sprintf(
			/* translators: %s: candidate name from CV frontmatter */
			__( '%s — CV', 'foa-cleaner-extended' ),
			$parsed['meta']['name']
		)
		: __( 'CV', 'foa-cleaner-extended' );

	$content = foa_cleaner_ext_build_cv_page_blocks( $parsed, $download_url, $download_label, $secondary_md_url );

	foa_cleaner_ext_cv_internal_save( true );
	$page_id = wp_insert_post(
		array(
			'post_type'      => 'page',
			'post_status'    => 'draft',
			'post_title'     => $page_title,
			'post_name'      => $page_slug,
			'post_content'   => wp_slash( $content ),
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		),
		true
	);
	foa_cleaner_ext_cv_internal_save( false );

	if ( is_wp_error( $page_id ) ) {
		if ( $pdf_attachment_id > 0 ) {
			wp_delete_attachment( $pdf_attachment_id, true );
		}
		if ( $md_attachment_id > 0 ) {
			wp_delete_attachment( $md_attachment_id, true );
		}
		wp_send_json_error( array( 'message' => $page_id->get_error_message() ), 500 );
	}

	update_post_meta( $page_id, '_wp_page_template', 'page-cv' );
	update_post_meta( $page_id, '_foa_cleaner_cv_source_markdown', wp_slash( foa_cleaner_ext_build_public_cv_markdown( $parsed ) ) );
	update_post_meta( $page_id, '_foa_cleaner_cv_md_attachment_id', $md_attachment_id );
	if ( $pdf_attachment_id > 0 ) {
		update_post_meta( $page_id, '_foa_cleaner_cv_pdf_attachment_id', $pdf_attachment_id );
	}
	update_option( FOA_CLEANER_EXT_CV_PAGE_ID_OPTION, $page_id );

	$post = get_post( $page_id );

	wp_send_json_success(
		array(
			'pageId'     => $page_id,
			'title'      => html_entity_decode( wp_strip_all_tags( get_the_title( $page_id ) ), ENT_QUOTES, 'UTF-8' ),
			'slug'       => $post instanceof WP_Post ? $post->post_name : $page_slug,
			'status'     => 'draft',
			'previewUrl' => get_preview_post_link( $page_id ),
			'editUrl'    => get_edit_post_link( $page_id, 'raw' ),
		)
	);
}
add_action( 'wp_ajax_foa_cleaner_ext_create_cv_page', 'foa_cleaner_ext_ajax_create_cv_page' );

/**
 * AJAX handler: re-sync / update the existing managed CV page in-place from a
 * fresh Markdown upload (preserving page ID, slug, publish status, and menus).
 *
 * @since 1.1.0
 */
function foa_cleaner_ext_ajax_update_cv_page(): void {
	check_ajax_referer( 'foa_cleaner_ext_cv_action', 'nonce' );

	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error(
			array( 'message' => __( 'You do not have permission to update CV pages.', 'foa-cleaner-extended' ) ),
			403
		);
	}

	$managed = foa_cleaner_ext_get_managed_cv_page();
	if ( ! $managed instanceof WP_Post ) {
		wp_send_json_error(
			array( 'message' => __( 'Managed CV page not found.', 'foa-cleaner-extended' ) ),
			404
		);
	}

	if ( ! current_user_can( 'edit_post', $managed->ID ) ) {
		wp_send_json_error(
			array( 'message' => __( 'You do not have permission to edit this CV page.', 'foa-cleaner-extended' ) ),
			403
		);
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated below.
	$md_file = isset( $_FILES['cv_markdown'] ) && is_array( $_FILES['cv_markdown'] ) ? $_FILES['cv_markdown'] : null;
	if ( ! $md_file || empty( $md_file['tmp_name'] ) || ! is_uploaded_file( (string) $md_file['tmp_name'] ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Please select a Markdown (.md, .markdown, or .txt) file to upload.', 'foa-cleaner-extended' ) ),
			400
		);
	}

	if ( ! empty( $md_file['error'] ) && UPLOAD_ERR_OK !== (int) $md_file['error'] ) {
		wp_send_json_error(
			array( 'message' => __( 'File upload failed. Please try again.', 'foa-cleaner-extended' ) ),
			400
		);
	}

	$md_size = isset( $md_file['size'] ) ? (int) $md_file['size'] : 0;
	if ( $md_size <= 0 || $md_size > FOA_CLEANER_EXT_CV_MAX_MD_BYTES ) {
		wp_send_json_error(
			array( 'message' => __( 'Markdown file must be between 1 byte and 512 KB.', 'foa-cleaner-extended' ) ),
			400
		);
	}

	$md_name = isset( $md_file['name'] ) ? sanitize_file_name( wp_unslash( (string) $md_file['name'] ) ) : '';
	$md_ext  = strtolower( pathinfo( $md_name, PATHINFO_EXTENSION ) );
	if ( ! in_array( $md_ext, array( 'md', 'markdown', 'txt' ), true ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Only .md, .markdown, or .txt files are allowed.', 'foa-cleaner-extended' ) ),
			400
		);
	}

	$raw_md = file_get_contents( (string) $md_file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading validated uploaded temp file.
	if ( ! is_string( $raw_md ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Could not read the uploaded Markdown file.', 'foa-cleaner-extended' ) ),
			400
		);
	}

	$parsed = foa_cleaner_ext_parse_cv_markdown( $raw_md );
	if ( is_wp_error( $parsed ) ) {
		wp_send_json_error( array( 'message' => $parsed->get_error_message() ), 400 );
	}

	$old_md_id         = absint( get_post_meta( $managed->ID, '_foa_cleaner_cv_md_attachment_id', true ) );
	$existing_pdf      = foa_cleaner_ext_resolve_existing_cv_pdf( $managed );
	$old_pdf_id        = (int) $existing_pdf['id'];
	$keep_existing_pdf = ! empty( $_POST['keep_existing_pdf'] );
	$new_pdf_id        = 0;
	$pdf_url           = '';

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated in helper.
	if ( isset( $_FILES['cv_pdf'] ) && is_array( $_FILES['cv_pdf'] ) && ! empty( $_FILES['cv_pdf']['name'] ) ) {
		$pdf_result = foa_cleaner_ext_handle_cv_pdf_upload( $_FILES['cv_pdf'] );
		if ( is_wp_error( $pdf_result ) ) {
			wp_send_json_error( array( 'message' => $pdf_result->get_error_message() ), 400 );
		}
		$new_pdf_id = (int) $pdf_result['id'];
		$pdf_url    = (string) $pdf_result['url'];
	} elseif ( $keep_existing_pdf && '' !== $existing_pdf['url'] ) {
		$pdf_url = (string) $existing_pdf['url'];
	}

	$md_base   = pathinfo( $md_name, PATHINFO_FILENAME );
	$md_result = foa_cleaner_ext_store_cv_markdown_file( $parsed, '' !== $md_base ? $md_base : $managed->post_name );
	if ( is_wp_error( $md_result ) ) {
		if ( $new_pdf_id > 0 ) {
			wp_delete_attachment( $new_pdf_id, true );
		}
		wp_send_json_error( array( 'message' => $md_result->get_error_message() ), 400 );
	}
	$new_md_id = (int) $md_result['id'];
	$md_url    = (string) $md_result['url'];

	if ( '' !== $pdf_url ) {
		$download_url     = $pdf_url;
		$download_label   = __( 'Download PDF', 'foa-cleaner-extended' );
		$secondary_md_url = $md_url;
	} else {
		$download_url     = $md_url;
		$download_label   = __( 'Download CV.MD', 'foa-cleaner-extended' );
		$secondary_md_url = '';
	}

	$page_title = ! empty( $parsed['meta']['name'] )
		? sprintf(
			/* translators: %s: candidate name from CV frontmatter */
			__( '%s — CV', 'foa-cleaner-extended' ),
			$parsed['meta']['name']
		)
		: html_entity_decode( wp_strip_all_tags( get_the_title( $managed ) ), ENT_QUOTES, 'UTF-8' );

	$content = foa_cleaner_ext_build_cv_page_blocks( $parsed, $download_url, $download_label, $secondary_md_url );

	foa_cleaner_ext_cv_internal_save( true );
	$updated = wp_update_post(
		array(
			'ID'           => $managed->ID,
			'post_title'   => $page_title,
			'post_content' => wp_slash( $content ),
		),
		true
	);
	foa_cleaner_ext_cv_internal_save( false );

	if ( is_wp_error( $updated ) ) {
		if ( $new_pdf_id > 0 ) {
			wp_delete_attachment( $new_pdf_id, true );
		}
		if ( $new_md_id > 0 ) {
			wp_delete_attachment( $new_md_id, true );
		}
		wp_send_json_error( array( 'message' => $updated->get_error_message() ), 500 );
	}

	update_post_meta( $managed->ID, '_foa_cleaner_cv_source_markdown', wp_slash( foa_cleaner_ext_build_public_cv_markdown( $parsed ) ) );
	update_post_meta( $managed->ID, '_foa_cleaner_cv_md_attachment_id', $new_md_id );

	if ( $old_md_id > 0 && $old_md_id !== $new_md_id ) {
		wp_delete_attachment( $old_md_id, true );
	}

	if ( $new_pdf_id > 0 ) {
		update_post_meta( $managed->ID, '_foa_cleaner_cv_pdf_attachment_id', $new_pdf_id );
		if ( $old_pdf_id > 0 && $old_pdf_id !== $new_pdf_id ) {
			wp_delete_attachment( $old_pdf_id, true );
		}
	} elseif ( '' === $pdf_url ) {
		delete_post_meta( $managed->ID, '_foa_cleaner_cv_pdf_attachment_id' );
		if ( ! $keep_existing_pdf && $old_pdf_id > 0 ) {
			wp_delete_attachment( $old_pdf_id, true );
		}
	}

	wp_send_json_success(
		array(
			'pageId' => $managed->ID,
			'title'  => html_entity_decode( wp_strip_all_tags( get_the_title( $managed->ID ) ), ENT_QUOTES, 'UTF-8' ),
			'slug'   => $managed->post_name,
			'status' => $managed->post_status,
		)
	);
}
add_action( 'wp_ajax_foa_cleaner_ext_update_cv_page', 'foa_cleaner_ext_ajax_update_cv_page' );

/**
 * AJAX handler: publish the managed Draft CV page in one click.
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_ajax_publish_cv_page(): void {
	check_ajax_referer( 'foa_cleaner_ext_cv_action', 'nonce' );

	if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'publish_pages' ) ) {
		wp_send_json_error(
			array( 'message' => __( 'You do not have permission to publish this page.', 'foa-cleaner-extended' ) ),
			403
		);
	}

	$page_id = isset( $_POST['page_id'] ) ? absint( $_POST['page_id'] ) : 0;
	$managed = foa_cleaner_ext_get_managed_cv_page();

	if ( ! $managed instanceof WP_Post || $managed->ID !== $page_id ) {
		wp_send_json_error(
			array( 'message' => __( 'Managed CV page not found.', 'foa-cleaner-extended' ) ),
			404
		);
	}

	if ( ! current_user_can( 'edit_post', $page_id ) ) {
		wp_send_json_error(
			array( 'message' => __( 'You do not have permission to publish this page.', 'foa-cleaner-extended' ) ),
			403
		);
	}

	$updated = wp_update_post(
		array(
			'ID'          => $page_id,
			'post_status' => 'publish',
		),
		true
	);

	if ( is_wp_error( $updated ) ) {
		wp_send_json_error( array( 'message' => $updated->get_error_message() ), 500 );
	}

	wp_send_json_success(
		array(
			'pageId'  => $page_id,
			'status'  => 'publish',
			'viewUrl' => get_permalink( $page_id ),
		)
	);
}
add_action( 'wp_ajax_foa_cleaner_ext_publish_cv_page', 'foa_cleaner_ext_ajax_publish_cv_page' );

/**
 * AJAX handler: move the managed CV page to WordPress Trash and restore upload UI.
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_ajax_delete_cv_page(): void {
	check_ajax_referer( 'foa_cleaner_ext_cv_action', 'nonce' );

	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error(
			array( 'message' => __( 'You do not have permission to delete this page.', 'foa-cleaner-extended' ) ),
			403
		);
	}

	$page_id = isset( $_POST['page_id'] ) ? absint( $_POST['page_id'] ) : 0;
	$managed = foa_cleaner_ext_get_managed_cv_page();

	if ( ! $managed instanceof WP_Post || $managed->ID !== $page_id ) {
		if ( ! $managed instanceof WP_Post ) {
			delete_option( FOA_CLEANER_EXT_CV_PAGE_ID_OPTION );
			wp_send_json_success( array( 'trashed' => true ) );
		}
		wp_send_json_error(
			array( 'message' => __( 'Managed CV page not found.', 'foa-cleaner-extended' ) ),
			404
		);
	}

	if ( ! current_user_can( 'delete_post', $page_id ) ) {
		wp_send_json_error(
			array( 'message' => __( 'You do not have permission to delete this page.', 'foa-cleaner-extended' ) ),
			403
		);
	}

	$trashed = wp_trash_post( $page_id );
	if ( ! $trashed ) {
		wp_send_json_error(
			array( 'message' => __( 'Could not move the CV page to Trash.', 'foa-cleaner-extended' ) ),
			500
		);
	}

	delete_option( FOA_CLEANER_EXT_CV_PAGE_ID_OPTION );

	wp_send_json_success( array( 'trashed' => true ) );
}
add_action( 'wp_ajax_foa_cleaner_ext_delete_cv_page', 'foa_cleaner_ext_ajax_delete_cv_page' );
