<?php
/**
 * Native Markdown (.md / .markdown) Media Library MIME type support.
 *
 * Allows authenticated users with `upload_files` capability to upload
 * plain-text UTF-8 Markdown files as `text/markdown`, including proper
 * `wp_check_filetype_and_ext` handling when PHP `fileinfo` reports `text/plain`.
 *
 * @package FoA_Cleaner_Extended
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Permit `.md` and `.markdown` uploads as `text/markdown` for authorized users.
 *
 * @since 1.0.0
 *
 * @param array<string, string> $mimes Allowed MIME types keyed by extension.
 * @return array<string, string> Updated MIME map.
 */
function foa_cleaner_ext_allow_markdown_mimes( array $mimes ): array {
	if ( ! current_user_can( 'upload_files' ) ) {
		return $mimes;
	}

	if ( ! isset( $mimes['md'] ) ) {
		$mimes['md'] = 'text/markdown';
	}
	if ( ! isset( $mimes['markdown'] ) ) {
		$mimes['markdown'] = 'text/markdown';
	}

	return $mimes;
}
add_filter( 'upload_mimes', 'foa_cleaner_ext_allow_markdown_mimes' );

/**
 * Reconcile PHP `fileinfo` (`text/plain`) detection for `.md` and `.markdown` uploads.
 *
 * Verifies the file contains valid UTF-8 plain text with no NUL bytes before
 * approving `text/markdown`.
 *
 * @since 1.0.0
 *
 * @param array<string, mixed>       $data     File type check results (`ext`, `type`, `proper_filename`).
 * @param string                     $file     Full path to the uploaded file.
 * @param string                     $filename Original filename.
 * @param array<string, string>|null $mimes    Allowed MIME types.
 * @return array<string, mixed> Validated file type results.
 */
function foa_cleaner_ext_check_markdown_filetype( array $data, string $file, string $filename, $mimes ): array {
	unset( $mimes );

	if ( ! empty( $data['ext'] ) && ! empty( $data['type'] ) ) {
		return $data;
	}

	if ( ! current_user_can( 'upload_files' ) ) {
		return $data;
	}

	$ext = strtolower( (string) pathinfo( $filename, PATHINFO_EXTENSION ) );
	if ( ! in_array( $ext, array( 'md', 'markdown' ), true ) ) {
		return $data;
	}

	if ( '' === $file || ! is_readable( $file ) ) {
		return $data;
	}

	// Read a bounded sample to verify plain-text UTF-8 without binary NUL bytes.
	$sample = file_get_contents( $file, false, null, 0, 65536 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- validating uploaded temp file.
	if ( ! is_string( $sample ) || false !== strpos( $sample, "\0" ) ) {
		return $data;
	}

	if ( '' !== $sample && '' === wp_check_invalid_utf8( $sample ) ) {
		return $data;
	}

	$data['ext']  = $ext;
	$data['type'] = 'text/markdown';

	return $data;
}
add_filter( 'wp_check_filetype_and_ext', 'foa_cleaner_ext_check_markdown_filetype', 10, 4 );

/**
 * Check whether WordPress currently allows `.md` uploads.
 *
 * @since 1.0.0
 *
 * @return bool True when `.md` is permitted by active MIME rules.
 */
function foa_cleaner_ext_is_markdown_upload_allowed(): bool {
	$checked = wp_check_filetype( 'cv.md' );
	return ! empty( $checked['ext'] ) && ! empty( $checked['type'] );
}
