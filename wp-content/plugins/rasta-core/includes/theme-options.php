<?php
/**
 * Rasta → Theme settings: page, save / import / export / reset handlers.
 */

defined( 'ABSPATH' ) || exit;

Rasta_Panel::register( 'theme', 'rasta_theme_options_schema' );

const RASTA_PANEL_CAP = 'edit_theme_options';

function rasta_panel_url( $sid = '', $bid = '' ) {
	return add_query_arg( array_filter( array( 'page' => 'rasta-theme', 'section' => $sid, 'sub' => $bid ) ), admin_url( 'admin.php' ) );
}

/**
 * Per-panel page data: capability, URL builder, labels. 'theme' = Theme settings, 'store' = store dashboard sections.
 */
function rasta_panel_meta( $panel ) {
	$all = array(
		'theme' => array(
			'cap'   => RASTA_PANEL_CAP,
			'url'   => 'rasta_panel_url',
			'crumb' => __( 'Theme settings', 'rasta-core' ),
			'intro' => __( 'Look and behaviour of every part of the site. Changes apply after saving.', 'rasta-core' ),
		),
		'store' => array(
			'cap'   => 'manage_options',
			'url'   => 'rasta_store_url',
			'crumb' => __( 'Store tools', 'rasta-core' ),
			'intro' => __( 'SMS, login, orders, billing, customer club, support, AI and app settings. Changes apply after saving.', 'rasta-core' ),
		),
	);
	return isset( $all[ $panel ] ) ? $all[ $panel ] : $all['theme'];
}

add_action(
	'admin_menu',
	function () {
		$hook = add_submenu_page( 'rasta', __( 'Theme settings', 'rasta-core' ), __( 'Theme settings', 'rasta-core' ), RASTA_PANEL_CAP, 'rasta-theme', 'rasta_theme_options_page' );
		add_action( 'load-' . $hook, array( 'Rasta_Panel', 'enqueue' ) );
	},
	11
);

/** Resolve the current section / subsection from the query string. */
function rasta_panel_current( $sections ) {
	$sid = isset( $_GET['section'] ) ? sanitize_key( $_GET['section'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$sid = isset( $sections[ $sid ] ) ? $sid : key( $sections );
	$bid = isset( $_GET['sub'] ) ? sanitize_key( $_GET['sub'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$bid = isset( $sections[ $sid ]['subs'][ $bid ] ) ? $bid : key( $sections[ $sid ]['subs'] );
	return array( $sid, $bid );
}

function rasta_theme_options_page() {
	rasta_panel_page( 'theme' );
}

function rasta_panel_page( $panel ) {
	$meta              = rasta_panel_meta( $panel );
	$url               = $meta['url'];
	$sections          = Rasta_Panel::sections( $panel );
	list( $sid, $bid ) = rasta_panel_current( $sections );
	$sec               = $sections[ $sid ];
	$sub               = $sec['subs'][ $bid ];
	$store             = isset( $sub['store'] ) ? $sub['store'] : $sec['store'];
	$form              = false;
	foreach ( $sub['fields'] as $f ) {
		$form = $form || 'html' !== $f['type'];
	}
	$msg  = isset( $_GET['rp_msg'] ) ? sanitize_key( $_GET['rp_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$msgs = array(
		'saved'    => __( 'Settings saved.', 'rasta-core' ),
		'imported' => __( 'Settings imported.', 'rasta-core' ),
		'reset'    => __( 'All theme settings were reset to their defaults.', 'rasta-core' ),
		'bad'      => __( 'The file is not a valid settings export.', 'rasta-core' ),
	);
	?>
	<div class="wrap rp-wrap">
		<h1 class="screen-reader-text"><?php echo esc_html( $meta['crumb'] ); ?></h1>
		<div class="rp-head">
			<div class="rp-head-main">
				<span class="rp-crumbs"><?php echo esc_html( rasta_brand() ); ?> / <?php echo esc_html( $meta['crumb'] ); ?></span>
				<h2><span class="dashicons dashicons-<?php echo esc_attr( $sec['icon'] ); ?>"></span> <?php echo esc_html( $sec['title'] ); ?></h2>
				<p><?php echo esc_html( isset( $sec['desc'] ) ? $sec['desc'] : $meta['intro'] ); ?></p>
			</div>
			<div class="rp-search">
				<input type="search" id="rp-search" placeholder="<?php esc_attr_e( 'Search settings…', 'rasta-core' ); ?>" autocomplete="off" aria-label="<?php esc_attr_e( 'Search settings', 'rasta-core' ); ?>">
				<ul id="rp-search-results" hidden></ul>
			</div>
		</div>
		<?php if ( isset( $msgs[ $msg ] ) ) : ?>
			<div class="notice notice-<?php echo 'bad' === $msg ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $msgs[ $msg ] ); ?></p></div>
		<?php endif; ?>
		<div class="rp-body">
			<nav class="rp-nav" aria-label="<?php esc_attr_e( 'Settings sections', 'rasta-core' ); ?>">
				<ul>
				<?php foreach ( $sections as $id => $s ) : ?>
					<li class="<?php echo $id === $sid ? 'is-open' : ''; ?>">
						<a href="<?php echo esc_url( call_user_func( $url, $id ) ); ?>"><span class="dashicons dashicons-<?php echo esc_attr( $s['icon'] ); ?>"></span><?php echo esc_html( $s['title'] ); ?></a>
						<?php if ( $id === $sid && count( $s['subs'] ) > 1 ) : ?>
							<ul>
							<?php foreach ( $s['subs'] as $k => $b ) : ?>
								<li><a class="<?php echo $k === $bid ? 'is-active' : ''; ?>" href="<?php echo esc_url( call_user_func( $url, $id, $k ) ); ?>"><?php echo esc_html( $b['title'] ); ?></a></li>
							<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
				</ul>
			</nav>
			<div class="rp-main">
				<?php if ( $form ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="rp-form">
					<input type="hidden" name="action" value="rasta_panel_save">
					<input type="hidden" name="panel" value="<?php echo esc_attr( $panel ); ?>">
					<input type="hidden" name="section" value="<?php echo esc_attr( $sid ); ?>">
					<input type="hidden" name="sub" value="<?php echo esc_attr( $bid ); ?>">
					<?php wp_nonce_field( 'rasta_panel_save' ); ?>
				<?php endif; ?>
					<div class="rp-card">
						<h3 class="rp-card-title"><?php echo esc_html( $sub['title'] ); ?></h3>
						<?php Rasta_Panel::render_fields( $sub['fields'], $store ); ?>
					</div>
				<?php if ( $form ) : ?>
					<div class="rp-savebar">
						<span><?php esc_html_e( 'Changes apply after you save.', 'rasta-core' ); ?></span>
						<?php submit_button( __( 'Save changes', 'rasta-core' ), 'primary', 'submit', false ); ?>
					</div>
				</form>
				<?php endif; ?>
			</div>
		</div>
		<script type="application/json" id="rp-index"><?php echo wp_json_encode( Rasta_Panel::index( $panel, $url ) ); ?></script>
	</div>
	<?php
}

function rasta_panel_guard( $action, $cap = RASTA_PANEL_CAP ) {
	if ( ! current_user_can( $cap ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'rasta-core' ), 403 );
	}
	check_admin_referer( $action );
}

function rasta_panel_back( $msg, $sid = '', $bid = '', $panel = 'theme' ) {
	$meta = rasta_panel_meta( $panel );
	wp_safe_redirect( add_query_arg( 'rp_msg', $msg, call_user_func( $meta['url'], $sid, $bid ) ) );
	exit;
}

add_action(
	'admin_post_rasta_panel_save',
	function () {
		$panel             = isset( $_POST['panel'] ) && 'store' === $_POST['panel'] ? 'store' : 'theme'; // phpcs:ignore WordPress.Security.NonceVerification -- checked by the guard below.
		$meta              = rasta_panel_meta( $panel );
		rasta_panel_guard( 'rasta_panel_save', $meta['cap'] );
		$sections          = Rasta_Panel::sections( $panel );
		$_GET['section']   = isset( $_POST['section'] ) ? sanitize_key( wp_unslash( $_POST['section'] ) ) : '';
		$_GET['sub']       = isset( $_POST['sub'] ) ? sanitize_key( wp_unslash( $_POST['sub'] ) ) : '';
		list( $sid, $bid ) = rasta_panel_current( $sections );
		$sec               = $sections[ $sid ];
		$sub               = $sec['subs'][ $bid ];
		$posted            = isset( $_POST['rp'] ) && is_array( $_POST['rp'] ) ? wp_unslash( $_POST['rp'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field by Rasta_Panel::sanitize().
		$slugs             = array( rasta_ts( 'portfolio_slug' ), rasta_ts( 'portfolio_cat_slug' ) );
		Rasta_Panel::save_fields( $sub['fields'], isset( $sub['store'] ) ? $sub['store'] : $sec['store'], $posted );
		if ( array( rasta_ts( 'portfolio_slug' ), rasta_ts( 'portfolio_cat_slug' ) ) !== $slugs ) {
			update_option( 'rasta_flush_rewrite', 1 );
		}
		do_action( 'rasta_panel_saved', $panel, $sid, $bid );
		rasta_panel_back( 'saved', $sid, $bid, $panel );
	}
);

add_action(
	'admin_post_rasta_panel_export',
	function () {
		rasta_panel_guard( 'rasta_panel_export' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=rasta-theme-settings-' . gmdate( 'Y-m-d' ) . '.json' );
		echo wp_json_encode( array( 'rasta_theme_settings' => Rasta_Panel::export( 'theme' ) ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		exit;
	}
);

add_action(
	'admin_post_rasta_panel_import',
	function () {
		rasta_panel_guard( 'rasta_panel_import' );
		$json = isset( $_POST['rp_import'] ) ? wp_unslash( $_POST['rp_import'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- decoded then sanitized per field.
		if ( ! empty( $_FILES['rp_file']['tmp_name'] ) && is_uploaded_file( $_FILES['rp_file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$json = (string) file_get_contents( $_FILES['rp_file']['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.Security.ValidatedSanitizedInput
		}
		$data = json_decode( (string) $json, true );
		if ( ! is_array( $data ) || ! isset( $data['rasta_theme_settings'] ) || ! is_array( $data['rasta_theme_settings'] ) ) {
			rasta_panel_back( 'bad', 'tools' );
		}
		Rasta_Panel::import( 'theme', $data['rasta_theme_settings'] );
		rasta_panel_back( 'imported', 'tools' );
	}
);

add_action(
	'admin_post_rasta_panel_reset',
	function () {
		rasta_panel_guard( 'rasta_panel_reset' );
		Rasta_Panel::reset( 'theme' );
		rasta_panel_back( 'reset', 'tools' );
	}
);

/** Body of Import / Export / Reset (rendered outside the main form). */
function rasta_theme_options_tools() {
	$post = admin_url( 'admin-post.php' );
	?>
	<div class="rp-tools">
		<div class="rp-group">
			<h4><?php esc_html_e( 'Export', 'rasta-core' ); ?></h4>
			<p><?php esc_html_e( 'Download all theme settings as a JSON file. API keys and passwords are not included.', 'rasta-core' ); ?></p>
			<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'action', 'rasta_panel_export', $post ), 'rasta_panel_export' ) ); ?>"><?php esc_html_e( 'Download settings', 'rasta-core' ); ?></a>
		</div>
		<form class="rp-group" method="post" enctype="multipart/form-data" action="<?php echo esc_url( $post ); ?>">
			<h4><?php esc_html_e( 'Import', 'rasta-core' ); ?></h4>
			<p><?php esc_html_e( 'Upload an exported file or paste its content. Settings not in the file keep their values.', 'rasta-core' ); ?></p>
			<input type="hidden" name="action" value="rasta_panel_import">
			<?php wp_nonce_field( 'rasta_panel_import' ); ?>
			<p><input type="file" name="rp_file" accept=".json,application/json"></p>
			<p><textarea name="rp_import" rows="6" class="large-text code" dir="ltr" placeholder="{&quot;rasta_theme_settings&quot;: {…}}"></textarea></p>
			<?php submit_button( __( 'Import settings', 'rasta-core' ), 'secondary', 'submit', false ); ?>
		</form>
		<form class="rp-group rp-danger" method="post" action="<?php echo esc_url( $post ); ?>" data-confirm>
			<h4><?php esc_html_e( 'Reset', 'rasta-core' ); ?></h4>
			<p><?php esc_html_e( 'Return every theme setting to its default value. This cannot be undone; export first if unsure.', 'rasta-core' ); ?></p>
			<input type="hidden" name="action" value="rasta_panel_reset">
			<?php wp_nonce_field( 'rasta_panel_reset' ); ?>
			<?php submit_button( __( 'Reset all settings', 'rasta-core' ), 'delete', 'submit', false ); ?>
		</form>
	</div>
	<?php
}
