<?php
/**
 * Rasta → Dashboard (overview, plugins, system status, setup checklist) and Rasta → Import / export.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup checklist: group => [ task key => label ].
 */
function rasta_checklist_tasks() {
	return array(
		__( 'Initial setup', 'rasta-core' )          => array(
			'activate' => __( 'Activate the theme and Rasta Core', 'rasta-core' ),
			'plugins'  => __( 'Install WooCommerce and Elementor', 'rasta-core' ),
			'general'  => __( 'Configure WordPress general settings (title, language, timezone)', 'rasta-core' ),
			'currency' => __( 'Configure WooCommerce currency and store location', 'rasta-core' ),
		),
		__( 'Visual configuration', 'rasta-core' )   => array(
			'colors' => __( 'Configure global colours and typography', 'rasta-core' ),
			'logo'   => __( 'Upload logo and site icon', 'rasta-core' ),
			'header' => __( 'Build desktop and mobile headers', 'rasta-core' ),
			'menus'  => __( 'Configure navigation and mega menus', 'rasta-core' ),
			'footer' => __( 'Build the footer and HTML blocks', 'rasta-core' ),
			'title'  => __( 'Configure page title and breadcrumbs', 'rasta-core' ),
		),
		__( 'Store configuration', 'rasta-core' )    => array(
			'archive'  => __( 'Configure the product archive', 'rasta-core' ),
			'single'   => __( 'Configure single product pages', 'rasta-core' ),
			'swatches' => __( 'Configure product variations and swatches', 'rasta-core' ),
			'checkout' => __( 'Configure cart and checkout', 'rasta-core' ),
			'payments' => __( 'Configure payment gateways', 'rasta-core' ),
			'shipping' => __( 'Configure shipping zones and methods', 'rasta-core' ),
			'accounts' => __( 'Configure customer accounts and SMS login', 'rasta-core' ),
		),
		__( 'Performance and launch', 'rasta-core' ) => array(
			'cache'    => __( 'Configure caching and optimisation', 'rasta-core' ),
			'images'   => __( 'Optimise images', 'rasta-core' ),
			'seo'      => __( 'Configure SEO and indexing', 'rasta-core' ),
			'mobile'   => __( 'Test on mobile', 'rasta-core' ),
			'purchase' => __( 'Test a complete purchase', 'rasta-core' ),
			'backup'   => __( 'Configure backups and security', 'rasta-core' ),
		),
	);
}

function rasta_dashboard_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	global $wpdb;
	$done  = array_filter( (array) get_option( 'rasta_checklist', array() ) );
	$total = 0;
	$count = 0;
	foreach ( rasta_checklist_tasks() as $tasks ) {
		$total += count( $tasks );
		$count += count( array_intersect_key( $tasks, $done ) );
	}
	$plugins = array(
		array( 'WooCommerce', 'woocommerce/woocommerce.php', __( 'Store engine (required for shop features)', 'rasta-core' ) ),
		/* translators: %s: Elementor version */
		array( 'Elementor', 'elementor/elementor.php', __( 'Page builder for demos, layouts and HTML blocks', 'rasta-core' ) . ' — ' . sprintf( __( 'recommended version %s (tested)', 'rasta-core' ), RASTA_ELEMENTOR_TESTED ) ),
		array( 'Contact Form 7', 'contact-form-7/wp-contact-form-7.php', __( 'Contact forms (optional)', 'rasta-core' ) ),
	);
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$installed = get_plugins();
	$theme     = wp_get_theme();
	$status    = array(
		__( 'WordPress version', 'rasta-core' )  => get_bloginfo( 'version' ),
		__( 'PHP version', 'rasta-core' )        => PHP_VERSION,
		__( 'Database version', 'rasta-core' )   => $wpdb->db_server_info(),
		__( 'PHP memory limit', 'rasta-core' )   => ini_get( 'memory_limit' ),
		__( 'Max execution time', 'rasta-core' ) => ini_get( 'max_execution_time' ) . ' s',
		__( 'Max upload size', 'rasta-core' )    => size_format( wp_max_upload_size() ),
		__( 'Active theme', 'rasta-core' )       => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
		__( 'Rasta Core', 'rasta-core' )         => RASTA_CORE_VERSION,
		__( 'Elementor', 'rasta-core' )          => rasta_elementor_status(),
		__( 'Active plugins', 'rasta-core' )     => count( (array) get_option( 'active_plugins', array() ) ),
		__( 'WP-Cron', 'rasta-core' )            => ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) ? __( 'Disabled (use a server cron)', 'rasta-core' ) : __( 'Enabled', 'rasta-core' ),
		__( 'Debug mode', 'rasta-core' )         => WP_DEBUG ? __( 'On', 'rasta-core' ) : __( 'Off', 'rasta-core' ),
	);
	$links = array(
		admin_url( 'admin.php?page=rasta-settings' )        => __( 'Settings', 'rasta-core' ),
		rasta_panel_url( 'general', '' )                => __( 'Theme settings', 'rasta-core' ),
		admin_url( 'customize.php?autofocus[panel]=rasta' ) => __( 'Customizer', 'rasta-core' ),
		admin_url( 'themes.php?page=rasta-header' )         => __( 'Header builder', 'rasta-core' ),
		admin_url( 'edit.php?post_type=rasta_layout' )      => __( 'Layouts & HTML blocks', 'rasta-core' ),
		admin_url( 'admin.php?page=rasta-demos' )           => __( 'Demos', 'rasta-core' ),
		admin_url( 'site-health.php' )                      => __( 'Site Health', 'rasta-core' ),
	);
	?>
	<div class="wrap rasta-dashboard">
		<h1><?php if ( rasta_opt( 'wl_logo', '' ) ) : ?><img src="<?php echo esc_url( rasta_opt( 'wl_logo' ) ); ?>" alt="" style="max-height:40px;vertical-align:middle;margin-inline-end:10px"><?php endif; ?><?php echo esc_html( rasta_opt( 'wl_welcome_title', '' ) ? rasta_opt( 'wl_welcome_title' ) : rasta_brand() ); ?> <small style="font-size:13px;color:#777">v<?php echo esc_html( RASTA_CORE_VERSION ); ?></small></h1>
		<?php if ( rasta_opt( 'wl_welcome_text', '' ) ) : ?>
			<div><?php echo wp_kses_post( wpautop( rasta_opt( 'wl_welcome_text' ) ) ); ?></div>
		<?php else : ?>
			<p><?php echo esc_html( rasta_opt( 'wl_description', __( 'Free, open-source WooCommerce theme and companion plugin. No licence key needed.', 'rasta-core' ) ) ); ?></p>
		<?php endif; ?>
		<p>
			<?php foreach ( $links as $url => $label ) : ?>
				<a class="button" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</p>

		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:20px;align-items:start">
			<div class="card" style="max-width:none">
				<h2><?php esc_html_e( 'Plugins', 'rasta-core' ); ?></h2>
				<table class="widefat striped"><tbody>
				<?php
				foreach ( $plugins as $p ) {
					if ( is_plugin_active( $p[1] ) ) {
						$action = '<span style="color:#008a20">' . esc_html__( 'Active', 'rasta-core' ) . '</span>';
					} elseif ( isset( $installed[ $p[1] ] ) ) {
						$action = '<a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">' . esc_html__( 'Activate', 'rasta-core' ) . '</a>';
					} else {
						$action = '<a href="' . esc_url( admin_url( 'plugin-install.php?tab=search&type=term&s=' . rawurlencode( $p[0] ) ) ) . '">' . esc_html__( 'Install', 'rasta-core' ) . '</a>';
					}
					echo '<tr><td><strong>' . esc_html( $p[0] ) . '</strong><br><span class="description">' . esc_html( $p[2] ) . '</span></td><td>' . $action . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				?>
				</tbody></table>
				<h2><?php esc_html_e( 'Modules', 'rasta-core' ); ?></h2>
				<p>
				<?php
				foreach ( Rasta_Core::modules() as $key => $m ) {
					echo '<span style="display:inline-block;margin:2px;padding:2px 8px;border-radius:99px;background:' . ( Rasta_Core::enabled( $key ) ? '#e7f6ec' : '#f0f0f1' ) . '">' . esc_html( $m[0] ) . '</span>';
				}
				?>
				</p>
			</div>

			<div class="card" style="max-width:none">
				<h2><?php esc_html_e( 'System status', 'rasta-core' ); ?></h2>
				<table class="widefat striped"><tbody>
				<?php foreach ( $status as $k => $v ) : ?>
					<tr><td><?php echo esc_html( $k ); ?></td><td dir="ltr"><?php echo esc_html( $v ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table>
			</div>

			<form class="card" style="max-width:none" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<h2>
					<?php
					/* translators: 1: tasks done, 2: total tasks */
					echo esc_html( sprintf( __( 'Store setup: %1$s of %2$s done', 'rasta-core' ), number_format_i18n( $count ), number_format_i18n( $total ) ) );
					?>
				</h2>
				<progress max="<?php echo esc_attr( $total ); ?>" value="<?php echo esc_attr( $count ); ?>" style="width:100%"></progress>
				<input type="hidden" name="action" value="rasta_checklist">
				<?php wp_nonce_field( 'rasta_checklist' ); ?>
				<?php foreach ( rasta_checklist_tasks() as $group => $tasks ) : ?>
					<h3><?php echo esc_html( $group ); ?></h3>
					<?php foreach ( $tasks as $k => $label ) : ?>
						<label style="display:block;margin:4px 0"><input type="checkbox" name="tasks[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( ! empty( $done[ $k ] ) ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				<?php endforeach; ?>
				<p><?php submit_button( __( 'Save checklist', 'rasta-core' ), 'primary', 'submit', false ); ?> <button class="button" name="reset" value="1"><?php esc_html_e( 'Reset checklist', 'rasta-core' ); ?></button></p>
			</form>
		</div>
	</div>
	<?php
}

add_action(
	'admin_post_rasta_checklist',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1 );
		}
		check_admin_referer( 'rasta_checklist' );
		$done = array();
		if ( empty( $_POST['reset'] ) && ! empty( $_POST['tasks'] ) ) {
			foreach ( (array) wp_unslash( $_POST['tasks'] ) as $k ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				$done[ sanitize_key( $k ) ] = 1;
			}
		}
		update_option( 'rasta_checklist', $done, false );
		wp_safe_redirect( admin_url( 'admin.php?page=rasta' ) );
		exit;
	}
);

/* ---------- Import / export / reset ---------- */

/**
 * A settings export: plugin options plus the active theme's mods (Customizer + header builder).
 */
function rasta_export_data() {
	return array(
		'rasta'      => RASTA_CORE_VERSION,
		'settings'   => get_option( Rasta_Settings::OPTION, array() ),
		'theme_mods' => get_theme_mods(),
	);
}

/**
 * Apply an export array. Post/term IDs (menu locations, custom CSS post) do not travel between sites.
 */
function rasta_import_data( $data ) {
	if ( ! is_array( $data ) || ! isset( $data['rasta'] ) ) {
		return false;
	}
	if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
		$settings = $data['settings'];
		// Raw code fields need the unfiltered_html capability, exactly like the settings form.
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			unset( $settings['code_head'], $settings['code_body'], $settings['code_footer'] );
		}
		update_option( Rasta_Settings::OPTION, $settings );
		update_option( 'rasta_core_flush', 1 );
	}
	if ( isset( $data['theme_mods'] ) && is_array( $data['theme_mods'] ) ) {
		foreach ( $data['theme_mods'] as $k => $v ) {
			if ( is_string( $k ) && ! in_array( $k, array( 'nav_menu_locations', 'custom_css_post_id' ), true ) ) {
				set_theme_mod( sanitize_key( $k ), map_deep( $v, 'wp_kses_post' ) );
			}
		}
	}
	return true;
}

function rasta_tools_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$url = admin_url( 'admin-post.php' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Import / export settings', 'rasta-core' ); ?></h1>
		<p><?php esc_html_e( 'Covers Rasta settings and the theme’s Customizer and header builder options. Content (pages, products, layouts) moves with Tools → Export.', 'rasta-core' ); ?></p>
		<div class="card">
			<h2><?php esc_html_e( 'Export', 'rasta-core' ); ?></h2>
			<form method="post" action="<?php echo esc_url( $url ); ?>">
				<input type="hidden" name="action" value="rasta_settings_export"><?php wp_nonce_field( 'rasta_tools' ); ?>
				<?php submit_button( __( 'Download settings file', 'rasta-core' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<div class="card">
			<h2><?php esc_html_e( 'Import', 'rasta-core' ); ?></h2>
			<form method="post" action="<?php echo esc_url( $url ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="rasta_settings_import"><?php wp_nonce_field( 'rasta_tools' ); ?>
				<input type="file" name="file" accept=".json,application/json" required>
				<p class="description"><?php esc_html_e( 'Export a backup first — importing replaces the current settings.', 'rasta-core' ); ?></p>
				<?php submit_button( __( 'Import', 'rasta-core' ), 'primary', 'submit', false ); ?>
			</form>
		</div>
		<div class="card">
			<h2><?php esc_html_e( 'Reset', 'rasta-core' ); ?></h2>
			<form method="post" action="<?php echo esc_url( $url ); ?>">
				<input type="hidden" name="action" value="rasta_settings_reset"><?php wp_nonce_field( 'rasta_tools' ); ?>
				<label><input type="checkbox" name="confirm" value="1" required> <?php esc_html_e( 'I understand all Rasta settings and theme options go back to their defaults.', 'rasta-core' ); ?></label>
				<p><?php submit_button( __( 'Reset settings', 'rasta-core' ), 'delete', 'submit', false ); ?></p>
			</form>
		</div>
	</div>
	<?php
}

function rasta_tools_guard() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( -1 );
	}
	check_admin_referer( 'rasta_tools' );
}

function rasta_tools_done( $msg ) {
	set_transient( 'rasta_notice_' . get_current_user_id(), $msg, 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=rasta-tools' ) );
	exit;
}

add_action(
	'admin_post_rasta_settings_export',
	function () {
		rasta_tools_guard();
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=rasta-settings-' . gmdate( 'Y-m-d' ) . '.json' );
		echo wp_json_encode( rasta_export_data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		exit;
	}
);

add_action(
	'admin_post_rasta_settings_import',
	function () {
		rasta_tools_guard();
		$tmp  = isset( $_FILES['file']['tmp_name'] ) ? $_FILES['file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$data = ( $tmp && is_uploaded_file( $tmp ) ) ? json_decode( (string) file_get_contents( $tmp ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		rasta_tools_done( rasta_import_data( $data ) ? __( 'Settings imported.', 'rasta-core' ) : __( 'This is not a Rasta settings file.', 'rasta-core' ) );
	}
);

add_action(
	'admin_post_rasta_settings_reset',
	function () {
		rasta_tools_guard();
		if ( empty( $_POST['confirm'] ) ) {
			rasta_tools_done( __( 'Nothing was reset.', 'rasta-core' ) );
		}
		update_option( Rasta_Settings::OPTION, array( 'modules' => rasta_opt( 'modules', array() ) ) ); // Keep module switches.
		$locations = get_theme_mod( 'nav_menu_locations' );
		remove_theme_mods();
		if ( $locations ) {
			set_theme_mod( 'nav_menu_locations', $locations );
		}
		rasta_tools_done( __( 'Settings reset to defaults.', 'rasta-core' ) );
	}
);

/**
 * Installed Elementor version compared with the tested (recommended) one.
 */
function rasta_elementor_status() {
	if ( ! defined( 'ELEMENTOR_VERSION' ) ) {
		/* translators: %s: Elementor version */
		return sprintf( __( 'Not active — recommended %s', 'rasta-core' ), RASTA_ELEMENTOR_TESTED );
	}
	if ( version_compare( ELEMENTOR_VERSION, RASTA_ELEMENTOR_MIN, '<' ) ) {
		/* translators: 1: installed version, 2: minimum version, 3: recommended version */
		return sprintf( __( '%1$s — too old (needs %2$s+, recommended %3$s)', 'rasta-core' ), ELEMENTOR_VERSION, RASTA_ELEMENTOR_MIN, RASTA_ELEMENTOR_TESTED );
	}
	if ( version_compare( ELEMENTOR_VERSION, RASTA_ELEMENTOR_TESTED, '=' ) ) {
		/* translators: %s: version */
		return sprintf( __( '%s — recommended version ✓', 'rasta-core' ), ELEMENTOR_VERSION );
	}
	/* translators: 1: installed version, 2: recommended version */
	return sprintf( version_compare( ELEMENTOR_VERSION, RASTA_ELEMENTOR_TESTED, '>' ) ? __( '%1$s — newer than tested (recommended %2$s)', 'rasta-core' ) : __( '%1$s — works, update to recommended %2$s', 'rasta-core' ), ELEMENTOR_VERSION, RASTA_ELEMENTOR_TESTED );
}
