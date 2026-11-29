<?php
/**
 * Optional Companion Plugins status panel for Appearance → FoA Cleaner.
 *
 * Displays read-only installation status for strictly optional WordPress.org
 * companion plugins and links to WordPress core's native Plugins screens
 * without running global admin notices or activating plugins directly.
 *
 * @package FoA_Cleaner
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the allowlisted catalog of optional recommended plugins.
 *
 * All plugins listed here are strictly optional and hosted on WordPress.org.
 *
 * @since 1.1.0
 *
 * @return array<string, array{slug: string, file: string, name: string, summary: string, wp_org_url: string}>
 */
function foa_cleaner_get_recommended_plugins(): array {
	return array(
		'vibetiles' => array(
			'slug'       => 'vibetiles',
			'file'       => 'vibetiles/vibetiles.php',
			'name'       => __( 'Vibetiles', 'foa-cleaner' ),
			'summary'    => __( 'Live color palettes, typography, and light/dark style exploration for visitors and site owners. FoA Cleaner automatically hands off color switching when active.', 'foa-cleaner' ),
			'wp_org_url' => 'https://wordpress.org/plugins/vibetiles/',
		),
		'jetpack'     => array(
			'slug'       => 'jetpack',
			'file'       => 'jetpack/jetpack.php',
			'name'       => __( 'Jetpack', 'foa-cleaner' ),
			'summary'    => __( 'Optional companion for Portfolio Projects (jetpack-portfolio) and the Markdown block for structured CV and documentation pages.', 'foa-cleaner' ),
			'wp_org_url' => 'https://wordpress.org/plugins/jetpack/',
		),
		'woocommerce' => array(
			'slug'       => 'woocommerce',
			'file'       => 'woocommerce/woocommerce.php',
			'name'       => __( 'WooCommerce', 'foa-cleaner' ),
			'summary'    => __( 'Optional e-commerce companion. Automatically activates Clean Design styling for product grids, single products, cart, checkout, and account pages.', 'foa-cleaner' ),
			'wp_org_url' => 'https://wordpress.org/plugins/woocommerce/',
		),
	);
}

/**
 * Check whether the Jetpack plugin is currently active.
 *
 * @since 1.1.0
 *
 * @return bool True when Jetpack is active.
 */
function foa_cleaner_is_jetpack_active(): bool {
	return defined( 'JETPACK__VERSION' )
		|| class_exists( 'Jetpack' )
		|| class_exists( 'Automattic\Jetpack\Classic_Theme_Helper\Jetpack_Portfolio' );
}

/**
 * Resolve installation and activation state for a recommended plugin.
 *
 * @since 1.1.0
 *
 * @param string $slug         WordPress.org plugin directory slug.
 * @param string $default_file Expected plugin basename (e.g. `jetpack/jetpack.php`).
 * @return array{status: string, file: string} Status is 'active', 'installed', or 'not_installed'.
 */
function foa_cleaner_get_plugin_status( string $slug, string $default_file ): array {
	if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$installed = get_plugins();
	$file      = $default_file;

	if ( ! isset( $installed[ $file ] ) ) {
		$prefix = trailingslashit( $slug );
		foreach ( array_keys( $installed ) as $candidate ) {
			if ( 0 === strpos( $candidate, $prefix ) ) {
				$file = $candidate;
				break;
			}
		}
	}

	if ( isset( $installed[ $file ] ) ) {
		if ( is_plugin_active( $file ) ) {
			return array(
				'status' => 'active',
				'file'   => $file,
			);
		}

		return array(
			'status' => 'installed',
			'file'   => $file,
		);
	}

	return array(
		'status' => 'not_installed',
		'file'   => $default_file,
	);
}

/**
 * Build a native WordPress admin screen URL for finding or managing a plugin.
 *
 * Links to WordPress core's Plugins → Add New search or Installed Plugins list
 * instead of executing plugin installation/activation inside theme code.
 *
 * @since 1.1.0
 *
 * @param string $slug        Plugin slug.
 * @param string $plugin_file Plugin basename (unused; retained for signature compatibility).
 * @param string $status      Current status ('not_installed' or 'installed').
 * @return string Admin screen URL, or empty string if unavailable.
 */
function foa_cleaner_get_plugin_action_url( string $slug, string $plugin_file, string $status ): string {
	unset( $plugin_file );

	if ( 'not_installed' === $status && current_user_can( 'install_plugins' ) ) {
		return add_query_arg(
			array(
				's'    => $slug,
				'tab'  => 'search',
				'type' => 'term',
			),
			self_admin_url( 'plugin-install.php' )
		);
	}

	if ( 'installed' === $status && current_user_can( 'activate_plugins' ) ) {
		return add_query_arg(
			array(
				's' => $slug,
			),
			self_admin_url( 'plugins.php' )
		);
	}

	return '';
}

/**
 * Render a read-only link to WordPress's Plugins screen when Jetpack is inactive.
 *
 * @since 1.1.0
 */
function foa_cleaner_render_jetpack_inline_action(): void {
	$state  = foa_cleaner_get_plugin_status( 'jetpack', 'jetpack/jetpack.php' );
	$status = $state['status'];

	if ( 'active' === $status ) {
		return;
	}

	$url = foa_cleaner_get_plugin_action_url( 'jetpack', $state['file'], $status );

	if ( 'not_installed' === $status && '' !== $url ) {
		printf(
			' <a href="%1$s" class="foa-inline-plugin-action">%2$s</a>',
			esc_url( $url ),
			esc_html__( 'Install Jetpack in Plugins →', 'foa-cleaner' )
		);
		return;
	}

	if ( 'installed' === $status && '' !== $url ) {
		printf(
			' <a href="%1$s" class="foa-inline-plugin-action">%2$s</a>',
			esc_url( $url ),
			esc_html__( 'Activate Jetpack in Plugins →', 'foa-cleaner' )
		);
		return;
	}

	echo ' <span class="foa-inline-plugin-muted">' . esc_html__( '(Requires Jetpack)', 'foa-cleaner' ) . '</span>';
}

/**
 * Render the Recommended Companion Plugins panel on Appearance → FoA Cleaner.
 *
 * @since 1.1.0
 */
function foa_cleaner_render_recommended_plugins_panel(): void {
	$plugins = foa_cleaner_get_recommended_plugins();
	?>
	<section class="foa-admin-panel" aria-labelledby="foa-recommended-plugins-heading">
		<div class="foa-admin-panel__header">
			<div>
				<h2 id="foa-recommended-plugins-heading" class="foa-admin-panel__title"><?php esc_html_e( 'Recommended Companion Plugins', 'foa-cleaner' ); ?></h2>
				<p class="foa-admin-panel__subtitle"><?php esc_html_e( 'FoA Cleaner works completely standalone with zero required plugins. Install any optional companion below from WordPress Plugins if you want extra workflows.', 'foa-cleaner' ); ?></p>
			</div>
		</div>

		<div class="foa-plugin-grid">
			<?php foreach ( $plugins as $plugin ) : ?>
				<?php
				$state  = foa_cleaner_get_plugin_status( $plugin['slug'], $plugin['file'] );
				$status = $state['status'];
				$url    = foa_cleaner_get_plugin_action_url( $plugin['slug'], $state['file'], $status );
				?>
				<div class="foa-plugin-card" data-foa-plugin-card="<?php echo esc_attr( $plugin['slug'] ); ?>">
					<div class="foa-plugin-card__top">
						<h3 class="foa-plugin-card__name">
							<a href="<?php echo esc_url( $plugin['wp_org_url'] ); ?>" target="_blank" rel="noopener noreferrer">
								<?php echo esc_html( $plugin['name'] ); ?>
							</a>
						</h3>
						<?php if ( 'active' === $status ) : ?>
							<span class="foa-plugin-badge is-active"><?php esc_html_e( 'Active', 'foa-cleaner' ); ?></span>
						<?php elseif ( 'installed' === $status ) : ?>
							<span class="foa-plugin-badge is-installed"><?php esc_html_e( 'Installed', 'foa-cleaner' ); ?></span>
						<?php else : ?>
							<span class="foa-plugin-badge is-optional"><?php esc_html_e( 'Optional', 'foa-cleaner' ); ?></span>
						<?php endif; ?>
					</div>

					<p class="foa-plugin-card__desc"><?php echo esc_html( $plugin['summary'] ); ?></p>

					<div class="foa-plugin-card__actions">
						<?php if ( 'active' === $status ) : ?>
							<span class="foa-plugin-active-note"><?php esc_html_e( 'Installed and active.', 'foa-cleaner' ); ?></span>
						<?php elseif ( 'installed' === $status && '' !== $url ) : ?>
							<a href="<?php echo esc_url( $url ); ?>" class="button button-secondary">
								<?php esc_html_e( 'Manage in Plugins', 'foa-cleaner' ); ?>
							</a>
						<?php elseif ( 'not_installed' === $status && '' !== $url ) : ?>
							<a href="<?php echo esc_url( $url ); ?>" class="button button-secondary">
								<?php esc_html_e( 'Find in Plugins', 'foa-cleaner' ); ?>
							</a>
						<?php else : ?>
							<span class="foa-plugin-active-note"><?php esc_html_e( 'Ask a site administrator to install or activate this plugin.', 'foa-cleaner' ); ?></span>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

/**
 * Enqueue lightweight admin CSS/JS only on the Appearance → FoA Cleaner page.
 *
 * @since 1.1.0
 *
 * @param string $hook_suffix Current admin screen hook suffix.
 */
function foa_cleaner_enqueue_admin_options_assets( string $hook_suffix ): void {
	if ( 'appearance_page_foa-cleaner-options' !== $hook_suffix ) {
		return;
	}

	wp_enqueue_style(
		'foa-cleaner-admin-options',
		get_theme_file_uri( 'assets/css/admin-options.css' ),
		array(),
		foa_cleaner_asset_version( 'assets/css/admin-options.css' )
	);

	wp_enqueue_script(
		'foa-cleaner-admin-options',
		get_theme_file_uri( 'assets/js/admin-options.js' ),
		array(),
		foa_cleaner_asset_version( 'assets/js/admin-options.js' ),
		true
	);

	wp_add_inline_script(
		'foa-cleaner-admin-options',
		'window.foaCleanerAdmin = ' . wp_json_encode(
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'cvNonce' => wp_create_nonce( 'foa_cleaner_cv_action' ),
				'labels'  => array(
					'cvCreating'      => __( 'Creating Draft…', 'foa-cleaner' ),
					'cvCreateSubmit'  => __( 'Create Draft CV Page', 'foa-cleaner' ),
					'cvCreateError'   => __( 'Could not create CV page. Check that your Markdown file is valid UTF-8.', 'foa-cleaner' ),
					'cvPublishing'    => __( 'Publishing…', 'foa-cleaner' ),
					'cvPublish'       => __( 'Publish', 'foa-cleaner' ),
					'cvPublished'     => __( 'Published', 'foa-cleaner' ),
					'cvView'          => __( 'View', 'foa-cleaner' ),
					'cvPublishError'  => __( 'Could not publish the CV page.', 'foa-cleaner' ),
					'cvDeleteConfirm' => __( 'Move this CV page to Trash? You can restore it from Pages → Trash or upload a new CV immediately.', 'foa-cleaner' ),
					'cvDeleting'      => __( 'Moving to Trash…', 'foa-cleaner' ),
					'cvDelete'        => __( 'Delete', 'foa-cleaner' ),
					'cvDeleteError'   => __( 'Could not move the CV page to Trash.', 'foa-cleaner' ),
				),
			)
		) . ';',
		'before'
	);
}
add_action( 'admin_enqueue_scripts', 'foa_cleaner_enqueue_admin_options_assets' );
