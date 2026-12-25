<?php
/**
 * Admin UI integration for FoA Cleaner Extended.
 *
 * When the FoA Cleaner theme (or a child theme of FoA Cleaner) is active:
 * - Renames Appearance → FoA Cleaner to Appearance → FoA Cleaner Extended via theme filters.
 * - Adds an "Extended" tab to the theme settings page housing the CV Page Builder
 *   and Markdown MIME status.
 *
 * When another theme is active:
 * - Theme-dependent features (CV / Resume template & styles, CV Page Builder) are
 *   automatically turned off.
 * - Provides a standalone Appearance → FoA Cleaner Extended screen explaining the
 *   paused theme-dependent features while showing the active theme-independent
 *   Markdown Media Uploads status.
 *
 * @package FoA_Cleaner_Extended
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register FoA Cleaner theme settings tab & title filters only when
 * FoA Cleaner (or a child theme of FoA Cleaner) is active.
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_register_theme_admin_hooks(): void {
	if ( ! foa_cleaner_ext_is_theme_active() ) {
		return;
	}

	add_filter( 'foa_cleaner_admin_menu_title', 'foa_cleaner_ext_admin_menu_title' );
	add_filter( 'foa_cleaner_admin_page_title', 'foa_cleaner_ext_admin_page_title' );
	add_filter( 'foa_cleaner_admin_tabs', 'foa_cleaner_ext_register_admin_tab' );
	add_action( 'foa_cleaner_admin_tab_extended', 'foa_cleaner_ext_render_extended_tab' );
}
add_action( 'after_setup_theme', 'foa_cleaner_ext_register_theme_admin_hooks', 20 );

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

/**
 * Render the Markdown Media Uploads status panel (theme-independent).
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_render_markdown_mimes_panel(): void {
	$md_allowed = foa_cleaner_ext_is_markdown_upload_allowed();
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
				<?php esc_html_e( 'Allows authorized editors to upload plain-text UTF-8 .md and .markdown files directly into the WordPress Media Library. Works with any active theme.', 'foa-cleaner-extended' ); ?>
			</p>
		</div>
	</section>
	<?php
}

/**
 * Render the opt-in Markdown Export & AI Discovery settings panel (theme-independent).
 *
 * @since 1.1.0
 */
function foa_cleaner_ext_render_markdown_export_panel(): void {
	$options  = foa_cleaner_ext_get_options();
	$llms_url = home_url( '/llms.txt' );
	?>
	<section class="foa-admin-panel" aria-labelledby="foa-ext-export-heading">
		<div class="foa-admin-panel__header">
			<div class="foa-cv-panel__title-row">
				<h2 id="foa-ext-export-heading" class="foa-admin-panel__title"><?php esc_html_e( 'Markdown Export & AI Discovery', 'foa-cleaner-extended' ); ?></h2>
				<?php if ( ! empty( $options['enable_md_endpoint'] ) || ! empty( $options['enable_llms_txt'] ) || ! empty( $options['show_copy_md_link'] ) ) : ?>
					<span class="foa-plugin-badge is-active"><?php esc_html_e( 'Active', 'foa-cleaner-extended' ); ?></span>
				<?php else : ?>
					<span class="foa-plugin-badge is-optional"><?php esc_html_e( 'Opt-in', 'foa-cleaner-extended' ); ?></span>
				<?php endif; ?>
			</div>
			<p class="foa-admin-panel__subtitle">
				<?php esc_html_e( 'Optionally expose clean CommonMark versions of public posts and pages for readers, scripts, and AI agents.', 'foa-cleaner-extended' ); ?>
			</p>
		</div>

		<form action="options.php" method="post" class="foa-ext-settings-form">
			<?php settings_fields( 'foa_cleaner_ext_settings_group' ); ?>

			<div class="foa-ext-checkbox-list">
				<label class="foa-ext-checkbox-item" for="foa-ext-enable-md-endpoint">
					<input
						type="checkbox"
						id="foa-ext-enable-md-endpoint"
						name="<?php echo esc_attr( FOA_CLEANER_EXT_OPTION_KEY ); ?>[enable_md_endpoint]"
						value="1"
						<?php checked( ! empty( $options['enable_md_endpoint'] ) ); ?>
					/>
					<span>
						<strong><?php esc_html_e( 'Enable ?format=md Markdown endpoint', 'foa-cleaner-extended' ); ?></strong>
						<span class="description"><?php esc_html_e( 'Serves public posts, pages, and portfolio projects as text/markdown with YAML frontmatter when ?format=md is requested, and adds a <link rel="alternate" type="text/markdown"> discovery tag.', 'foa-cleaner-extended' ); ?></span>
					</span>
				</label>

				<label class="foa-ext-checkbox-item" for="foa-ext-enable-llms-txt">
					<input
						type="checkbox"
						id="foa-ext-enable-llms-txt"
						name="<?php echo esc_attr( FOA_CLEANER_EXT_OPTION_KEY ); ?>[enable_llms_txt]"
						value="1"
						<?php checked( ! empty( $options['enable_llms_txt'] ) ); ?>
					/>
					<span>
						<strong><?php esc_html_e( 'Serve /llms.txt discovery index', 'foa-cleaner-extended' ); ?></strong>
						<span class="description">
							<?php esc_html_e( 'Generates a cached plain-text index of published pages, articles, and portfolio projects at /llms.txt.', 'foa-cleaner-extended' ); ?>
							<?php if ( ! empty( $options['enable_llms_txt'] ) ) : ?>
								<a href="<?php echo esc_url( $llms_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Preview /llms.txt →', 'foa-cleaner-extended' ); ?></a>
							<?php endif; ?>
						</span>
					</span>
				</label>

				<label class="foa-ext-checkbox-item" for="foa-ext-show-copy-md-link">
					<input
						type="checkbox"
						id="foa-ext-show-copy-md-link"
						name="<?php echo esc_attr( FOA_CLEANER_EXT_OPTION_KEY ); ?>[show_copy_md_link]"
						value="1"
						<?php checked( ! empty( $options['show_copy_md_link'] ) ); ?>
					/>
					<span>
						<strong><?php esc_html_e( 'Show subtle "Copy MD" button on single posts', 'foa-cleaner-extended' ); ?></strong>
						<span class="description"><?php esc_html_e( 'Adds a minimal Copy MD button next to the single-post Focus Mode control so readers can copy the clean Markdown version in one click.', 'foa-cleaner-extended' ); ?></span>
					</span>
				</label>
			</div>

			<?php submit_button( __( 'Save Extended Settings', 'foa-cleaner-extended' ), 'secondary', 'submit', false ); ?>
		</form>
	</section>
	<?php
}

/**
 * Render the Extended tab contents (CV Page Builder + Markdown Export + Markdown MIME status).
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_render_extended_tab(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	if ( foa_cleaner_ext_is_theme_active() && function_exists( 'foa_cleaner_ext_render_cv_builder_panel' ) ) {
		foa_cleaner_ext_render_cv_builder_panel();
	}

	foa_cleaner_ext_render_markdown_export_panel();
	foa_cleaner_ext_render_markdown_mimes_panel();

	if ( foa_cleaner_ext_is_theme_active() && function_exists( 'foa_cleaner_ext_render_cv_upload_modal' ) ) {
		foa_cleaner_ext_render_cv_upload_modal();
	}
}

/**
 * Standalone fallback admin page if FoA Cleaner (or a child theme) is not currently active.
 *
 * @since 1.0.0
 */
function foa_cleaner_ext_fallback_menu(): void {
	if ( foa_cleaner_ext_is_theme_active() && function_exists( 'foa_cleaner_add_options_page' ) ) {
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

	$theme_installed = foa_cleaner_ext_is_theme_installed();
	$themes_url      = $theme_installed || ! current_user_can( 'install_themes' )
		? admin_url( 'themes.php' )
		: add_query_arg( array( 'search' => 'FoA Cleaner' ), admin_url( 'theme-install.php' ) );
	$cta_label       = $theme_installed
		? __( 'Activate FoA Cleaner in Themes', 'foa-cleaner-extended' )
		: __( 'Install FoA Cleaner Theme', 'foa-cleaner-extended' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'FoA Cleaner Extended', 'foa-cleaner-extended' ); ?></h1>

		<section class="foa-admin-panel foa-theme-inactive-panel" aria-labelledby="foa-ext-theme-req-heading">
			<div class="foa-admin-panel__header">
				<div class="foa-cv-panel__title-row">
					<h2 id="foa-ext-theme-req-heading" class="foa-admin-panel__title">
						<?php esc_html_e( 'Theme-Dependent Features Paused', 'foa-cleaner-extended' ); ?>
					</h2>
					<span class="foa-plugin-badge is-draft">
						<?php
						echo $theme_installed
							? esc_html__( 'FoA Cleaner Inactive', 'foa-cleaner-extended' )
							: esc_html__( 'FoA Cleaner Not Installed', 'foa-cleaner-extended' );
						?>
					</span>
				</div>
				<p class="foa-admin-panel__subtitle">
					<?php
					esc_html_e(
						'Features that rely on the FoA Cleaner design system and block templates are automatically disabled until FoA Cleaner (or a child theme of FoA Cleaner) is active.',
						'foa-cleaner-extended'
					);
					?>
				</p>
			</div>

			<ul class="foa-ext-paused-list">
				<li>
					<strong><?php esc_html_e( 'CV / Resume Block Template, Pattern & Styles', 'foa-cleaner-extended' ); ?></strong>
					— <?php esc_html_e( 'Requires FoA Cleaner template parts, design tokens, and block styles.', 'foa-cleaner-extended' ); ?>
				</li>
				<li>
					<strong><?php esc_html_e( 'CV Page Builder (cv-md/1.1)', 'foa-cleaner-extended' ); ?></strong>
					— <?php esc_html_e( 'Generates pages targeting the CV / Resume template and FoA Cleaner styles. Existing CV pages remain standard readable core blocks.', 'foa-cleaner-extended' ); ?>
				</li>
			</ul>

			<?php if ( current_user_can( 'switch_themes' ) ) : ?>
				<p class="foa-ext-theme-actions">
					<a href="<?php echo esc_url( $themes_url ); ?>" class="button button-primary">
						<?php echo esc_html( $cta_label ); ?>
					</a>
				</p>
			<?php endif; ?>
		</section>

		<?php settings_errors(); ?>

		<?php foa_cleaner_ext_render_markdown_export_panel(); ?>
		<?php foa_cleaner_ext_render_markdown_mimes_panel(); ?>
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

	// CV Page Builder script is only needed when FoA Cleaner (or a child theme) is active.
	if ( ! foa_cleaner_ext_is_theme_active() ) {
		return;
	}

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
					'cvCreateTitle'   => __( 'Create CV Page from Markdown', 'foa-cleaner-extended' ),
					'cvUpdateTitle'   => __( 'Update CV Page from Markdown', 'foa-cleaner-extended' ),
					'cvCreating'      => __( 'Creating Draft…', 'foa-cleaner-extended' ),
					'cvCreateSubmit'  => __( 'Create Draft CV Page', 'foa-cleaner-extended' ),
					'cvUpdating'      => __( 'Updating CV…', 'foa-cleaner-extended' ),
					'cvUpdateSubmit'  => __( 'Update CV Page', 'foa-cleaner-extended' ),
					'cvCreateError'   => __( 'Could not create CV page. Check that your Markdown file is valid UTF-8.', 'foa-cleaner-extended' ),
					'cvUpdateError'   => __( 'Could not update CV page. Check that your Markdown file is valid UTF-8.', 'foa-cleaner-extended' ),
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
