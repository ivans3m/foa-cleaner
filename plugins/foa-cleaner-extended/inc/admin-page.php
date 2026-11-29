<?php
/**
 * Admin UI integration for FoA Cleaner Extended.
 *
 * When the FoA Cleaner theme is active:
 * - Renames Appearance → FoA Cleaner to Appearance → FoA Cleaner Extended via theme filters.
 * - Adds an "Extended" tab to the theme settings page housing the CV Page Builder
 *   and Markdown MIME status.
 *
 * When another theme is active:
 * - Provides a standalone Appearance → FoA Cleaner Extended screen so the plugin
 *   remains usable independently.
 *
 * @package FoA_Cleaner_Extended
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rename Appearance → FoA Cleaner menu item to FoA Cleaner Extended while active.
 *
 * @since 1.0.0
 *
 * @return string Menu title.
 */
function foa_cleaner_ext_admin_menu_title(): string {
	return __( 'FoA Cleaner Extended', 'foa-cleaner-extended' );
}
add_filter( 'foa_cleaner_admin_menu_title', 'foa_cleaner_ext_admin_menu_title' );

/**
 * Rename Appearance → FoA Cleaner page heading to FoA Cleaner Extended while active.
 *
 * @since 1.0.0
 *
 * @return string Page heading.
 */
function foa_cleaner_ext_admin_page_title(): string {
	return __( 'FoA Cleaner Extended', 'foa-cleaner-extended' );
}
add_filter( 'foa_cleaner_admin_page_title', 'foa_cleaner_ext_admin_page_title' );

/**
 * Register the Extended tab on the FoA Cleaner settings screen.
 *
 * @since 1.0.0
 *
 * @param array<string, string> $tabs Existing settings tabs.
 * @return array<string, string> Updated tabs map.
 */
function foa_cleaner_ext_register_admin_tab( array $tabs ): array {
	$tabs['extended'] = __( 'Extended', 'foa-cleaner-extended' );
	return $tabs;
}
add_filter( 'foa_cleaner_admin_tabs', 'foa_cleaner_ext_register_admin_tab' );

/**
 * Render the Extended tab contents (CV Page Builder + Markdown MIME status).
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_render_extended_tab(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	$md_allowed = foa_cleaner_ext_is_markdown_upload_allowed();

	foa_cleaner_ext_render_cv_builder_panel();
	?>
	<section class="foa-admin-panel" aria-labelledby="foa-ext-mime-heading">
		<div class="foa-admin-panel__header">
			<div class="foa-cv-panel__title-row">
				<h2 id="foa-ext-mime-heading" class="foa-admin-panel__title"><?php esc_html_e( 'Markdown Media Uploads', 'foa-cleaner-extended' ); ?></h2>
				<?php if ( $md_allowed ) : ?>
					<span class="foa-plugin-badge is-active"><?php esc_html_e( 'Enabled (.md / text/markdown)', 'foa-cleaner-extended' ); ?></span>
				<?php else : ?>
					<span class="foa-plugin-badge is-optional"><?php esc_html_e( 'Blocked by server filter', 'foa-cleaner-extended' ); ?></span>
				<?php endif; ?>
			</div>
			<p class="foa-admin-panel__subtitle">
				<?php esc_html_e( 'Allows authorized editors to upload plain-text UTF-8 .md and .markdown files directly into the WordPress Media Library.', 'foa-cleaner-extended' ); ?>
			</p>
		</div>
	</section>
	<?php
	foa_cleaner_ext_render_cv_upload_modal();
}
add_action( 'foa_cleaner_admin_tab_extended', 'foa_cleaner_ext_render_extended_tab' );

/**
 * Standalone fallback admin page if FoA Cleaner theme is not currently active.
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_fallback_menu(): void {
	if ( function_exists( 'foa_cleaner_add_options_page' ) ) {
		return;
	}

	add_theme_page(
		__( 'FoA Cleaner Extended', 'foa-cleaner-extended' ),
		__( 'FoA Cleaner Extended', 'foa-cleaner-extended' ),
		'edit_theme_options',
		'foa-cleaner-extended',
		'foa_cleaner_ext_render_fallback_page'
	);
}
add_action( 'admin_menu', 'foa_cleaner_ext_fallback_menu', 20 );

/**
 * Render fallback admin page when another theme is active.
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_render_fallback_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'FoA Cleaner Extended', 'foa-cleaner-extended' ); ?></h1>
		<?php foa_cleaner_ext_render_extended_tab(); ?>
	</div>
	<?php
}

/**
 * Enqueue plugin admin CSS & JS exclusively on the FoA Cleaner settings screen.
 *
 * @since 1.0.0
 *
 * @param string $hook_suffix Current admin screen hook suffix.
 */
function foa_cleaner_ext_enqueue_admin_assets( string $hook_suffix ): void {
	if ( ! in_array( $hook_suffix, array( 'appearance_page_foa-cleaner-options', 'appearance_page_foa-cleaner-extended' ), true ) ) {
		return;
	}

	wp_enqueue_style(
		'foa-cleaner-ext-admin',
		FOA_CLEANER_EXT_URL . 'assets/css/admin.css',
		array(),
		foa_cleaner_ext_asset_version( 'assets/css/admin.css' )
	);

	wp_enqueue_script(
		'foa-cleaner-ext-admin',
		FOA_CLEANER_EXT_URL . 'assets/js/admin.js',
		array(),
		foa_cleaner_ext_asset_version( 'assets/js/admin.js' ),
		true
	);

	wp_add_inline_script(
		'foa-cleaner-ext-admin',
		'window.foaCleanerExtAdmin = ' . wp_json_encode(
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'cvNonce' => wp_create_nonce( 'foa_cleaner_ext_cv_action' ),
				'labels'  => array(
					'cvCreating'      => __( 'Creating Draft…', 'foa-cleaner-extended' ),
					'cvCreateSubmit'  => __( 'Create Draft CV Page', 'foa-cleaner-extended' ),
					'cvCreateError'   => __( 'Could not create CV page. Check that your Markdown file is valid UTF-8.', 'foa-cleaner-extended' ),
					'cvPublishing'    => __( 'Publishing…', 'foa-cleaner-extended' ),
					'cvPublish'       => __( 'Publish', 'foa-cleaner-extended' ),
					'cvPublished'     => __( 'Published', 'foa-cleaner-extended' ),
					'cvView'          => __( 'View', 'foa-cleaner-extended' ),
					'cvPublishError'  => __( 'Could not publish the CV page.', 'foa-cleaner-extended' ),
					'cvDeleteConfirm' => __( 'Move this CV page to Trash? You can restore it from Pages → Trash or upload a new CV immediately.', 'foa-cleaner-extended' ),
					'cvDeleting'      => __( 'Moving to Trash…', 'foa-cleaner-extended' ),
					'cvDelete'        => __( 'Delete', 'foa-cleaner-extended' ),
					'cvDeleteError'   => __( 'Could not move the CV page to Trash.', 'foa-cleaner-extended' ),
				),
			)
		) . ';',
		'before'
	);
}
add_action( 'admin_enqueue_scripts', 'foa_cleaner_ext_enqueue_admin_assets' );
