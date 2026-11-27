<?php
/**
 * "Rasta" admin menu and the tabbed settings page.
 * All settings live in one option (rasta_core_settings) and are declared in fields().
 */

defined( 'ABSPATH' ) || exit;

class Rasta_Settings {

	const OPTION = 'rasta_core_settings';

	/** @var bool Set by Rasta_Panel while it writes already-sanitized values. */
	public static $raw = false;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 9 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	public static function menu() {
		add_menu_page( rasta_brand(), rasta_brand(), 'manage_options', 'rasta', 'rasta_dashboard_page', 'dashicons-store', 56 );
		add_submenu_page( 'rasta', __( 'Dashboard', 'rasta-core' ), __( 'Dashboard', 'rasta-core' ), 'manage_options', 'rasta', 'rasta_dashboard_page' );
		add_submenu_page( 'rasta', __( 'Settings', 'rasta-core' ), __( 'Settings', 'rasta-core' ), 'manage_options', 'rasta-settings', array( __CLASS__, 'page' ) );
		add_submenu_page( 'rasta', __( 'Import / export', 'rasta-core' ), __( 'Import / export', 'rasta-core' ), 'manage_options', 'rasta-tools', 'rasta_tools_page' );
	}

	/**
	 * tab => [ label, [ key => [ label, type, default, choices|help ] ] ]
	 */
	public static function fields() {
		$statuses  = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
		$order_sms = array();
		foreach ( $statuses as $slug => $label ) {
			$order_sms[ 'sms_status_' . substr( $slug, 3 ) ] = array(
				/* translators: %s: order status */
				sprintf( __( 'SMS when order is “%s”', 'rasta-core' ), $label ),
				'textarea',
				'',
				__( 'Leave empty to disable. Placeholders: {name} {order_id} {status} {total} {tracking}', 'rasta-core' ),
			);
		}

		$drivers = array();
		foreach ( rasta_sms_drivers() as $k => $d ) {
			$drivers[ $k ] = $d[0];
		}

		$tabs = array(
			'modules'  => array( __( 'Modules', 'rasta-core' ), array() ),
			'sms'      => array(
				__( 'SMS gateway', 'rasta-core' ),
				array(
					'sms_driver'   => array( __( 'Provider', 'rasta-core' ), 'select', 'log', $drivers ),
					'sms_api_key'  => array( __( 'API key', 'rasta-core' ), 'text', '', __( 'Used by Kavenegar.', 'rasta-core' ) ),
					'sms_username' => array( __( 'Username', 'rasta-core' ), 'text', '', __( 'Used by Melipayamak.', 'rasta-core' ) ),
					'sms_password' => array( __( 'Password', 'rasta-core' ), 'password', '' ),
					'sms_sender'   => array( __( 'Sender number', 'rasta-core' ), 'text', '' ),
					'admin_mobile' => array( __( 'Admin mobile (alerts)', 'rasta-core' ), 'text', '' ),
				),
			),
			'otp'      => array(
				__( 'SMS login', 'rasta-core' ),
				array(
					'otp_replace_login' => array( __( 'Replace the My Account login form', 'rasta-core' ), 'checkbox', 1 ),
					'otp_message'       => array( __( 'Code message', 'rasta-core' ), 'textarea', __( 'Your login code: {code}', 'rasta-core' ), __( 'Placeholders: {code} {site}', 'rasta-core' ) ),
					'otp_title'         => array( __( 'Form title', 'rasta-core' ), 'text', __( 'Log in or sign up', 'rasta-core' ) ),
					'otp_show_name'     => array( __( 'Show site name next to the form logo', 'rasta-core' ), 'checkbox', 1 ),
					'otp_logo_height'   => array( __( 'Form logo max height (px)', 'rasta-core' ), 'number', 48 ),
				),
			),
			'wallet'   => array(
				__( 'Wallet & cashback', 'rasta-core' ),
				array(
					'wallet_min_topup' => array( __( 'Minimum top-up', 'rasta-core' ), 'number', 10000 ),
					'cashback_percent' => array( __( 'Cashback percent', 'rasta-core' ), 'number', 5 ),
					'cashback_min'     => array( __( 'Minimum order for cashback', 'rasta-core' ), 'number', 0 ),
					'cashback_max'     => array( __( 'Maximum cashback per order (0 = no limit)', 'rasta-core' ), 'number', 0 ),
				),
			),
			'club'     => array(
				__( 'Customer club', 'rasta-core' ),
				array(
					'club_spend_per_point' => array( __( 'Amount spent per 1 point', 'rasta-core' ), 'number', 10000 ),
					'club_point_value'     => array( __( 'Wallet credit per point when converting', 'rasta-core' ), 'number', 100 ),
					'club_min_convert'     => array( __( 'Minimum points to convert', 'rasta-core' ), 'number', 100 ),
					'club_silver'          => array( __( 'Points for Silver level', 'rasta-core' ), 'number', 500 ),
					'club_gold'            => array( __( 'Points for Gold level', 'rasta-core' ), 'number', 2000 ),
				),
			),
			'tickets'  => array(
				__( 'Tickets', 'rasta-core' ),
				array(
					'ticket_sms_customer' => array( __( 'SMS to customer on staff reply', 'rasta-core' ), 'textarea', __( 'Your ticket #{id} has a new reply.', 'rasta-core' ), __( 'Leave empty to disable. Placeholders: {id} {title}', 'rasta-core' ) ),
					'ticket_sms_admin'    => array( __( 'SMS to admin on new ticket/reply', 'rasta-core' ), 'textarea', __( 'Ticket #{id}: {title}', 'rasta-core' ), __( 'Leave empty to disable.', 'rasta-core' ) ),
				),
			),
			'ordersms' => array(
				__( 'Order SMS', 'rasta-core' ),
				array_merge(
					array(
						'sms_admin_new_order' => array( __( 'SMS to admin on new order', 'rasta-core' ), 'textarea', __( 'New order #{order_id}: {total}', 'rasta-core' ), __( 'Leave empty to disable.', 'rasta-core' ) ),
						'sms_tracking'        => array( __( 'SMS with the postal tracking code', 'rasta-core' ), 'textarea', __( '{name}, order #{order_id} was shipped. Tracking code: {tracking}', 'rasta-core' ), __( 'Sent when you tick “Send SMS” in the order’s tracking box.', 'rasta-core' ) ),
					),
					$order_sms
				),
			),
			'delivery' => array(
				__( 'Delivery schedule', 'rasta-core' ),
				array(
					'delivery_days'     => array( __( 'Days to offer', 'rasta-core' ), 'number', 5 ),
					'delivery_skip'     => array( __( 'Earliest day (0 = today)', 'rasta-core' ), 'number', 1 ),
					'delivery_slots'    => array( __( 'Time slots (one per line)', 'rasta-core' ), 'textarea', "9-12\n12-15\n15-18\n18-21" ),
					'delivery_closed'   => array( __( 'Closed weekdays', 'rasta-core' ), 'text', '5', __( 'Comma-separated, 0 = Sunday … 6 = Saturday (5 = Friday)', 'rasta-core' ) ),
					'delivery_required' => array( __( 'Required at checkout', 'rasta-core' ), 'checkbox', 0 ),
				),
			),
			'invoices' => array(
				__( 'Invoices', 'rasta-core' ),
				array(
					'inv_store_name'    => array( __( 'Seller name', 'rasta-core' ), 'text', get_bloginfo( 'name' ) ),
					'inv_store_address' => array( __( 'Seller address', 'rasta-core' ), 'textarea', '' ),
					'inv_store_phone'   => array( __( 'Seller phone', 'rasta-core' ), 'text', '' ),
					'inv_economic_code' => array( __( 'Economic code / national ID', 'rasta-core' ), 'text', '' ),
					'inv_logo'          => array( __( 'Logo URL', 'rasta-core' ), 'url', '' ),
					'inv_footer'        => array( __( 'Footer note', 'rasta-core' ), 'textarea', '' ),
					'inv_template'      => array(
						__( 'Template', 'rasta-core' ),
						'select',
						'modern',
						array(
							'modern'  => __( 'Modern', 'rasta-core' ),
							'classic' => __( 'Classic (bordered)', 'rasta-core' ),
						),
					),
				),
			),
		);
		// Optional modules add their own tabs (a disabled module adds none).
		return apply_filters( 'rasta_settings_fields', $tabs );
	}

	public static function register() {
		register_setting(
			'rasta_core',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	/**
	 * Merge the submitted tab into the stored array so saving one tab keeps the others.
	 */
	public static function sanitize( $input ) {
		if ( self::$raw ) {
			return $input;
		}
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$input  = is_array( $input ) ? $input : array();
		$tab    = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
		$fields = self::fields();

		if ( 'modules' === $tab ) {
			$mods = array();
			foreach ( array_keys( Rasta_Core::modules() ) as $key ) {
				$mods[ $key ] = empty( $input['modules'][ $key ] ) ? 0 : 1;
			}
			$stored['modules'] = $mods;
			update_option( 'rasta_core_flush', 1 );
			return $stored;
		}
		if ( ! isset( $fields[ $tab ] ) ) {
			return $stored;
		}
		foreach ( $fields[ $tab ][1] as $key => $f ) {
			$v = isset( $input[ $key ] ) ? $input[ $key ] : '';
			switch ( $f[1] ) {
				case 'checkbox':
					$v = $v ? 1 : 0;
					break;
				case 'number':
					$v = is_numeric( $v ) ? 0 + $v : 0;
					break;
				case 'textarea':
					$v = sanitize_textarea_field( $v );
					break;
				case 'html':
					$v = wp_kses_post( $v );
					break;
				case 'code':
					// Raw scripts only from users allowed to post unfiltered HTML (not multisite site admins).
					$v = current_user_can( 'unfiltered_html' ) ? $v : ( isset( $stored[ $key ] ) ? $stored[ $key ] : '' );
					break;
				case 'url':
					$v = esc_url_raw( $v );
					break;
				case 'select':
					$v = array_key_exists( $v, $f[3] ) ? $v : $f[2];
					break;
				case 'password':
					// An empty password field keeps the stored secret.
					if ( '' === $v && isset( $stored[ $key ] ) ) {
						$v = $stored[ $key ];
					}
					$v = sanitize_text_field( $v );
					break;
				default:
					$v = sanitize_text_field( $v );
			}
			$stored[ $key ] = $v;
		}
		return $stored;
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$fields = self::fields();
		$tab    = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'modules'; // phpcs:ignore WordPress.Security.NonceVerification
		$tab    = isset( $fields[ $tab ] ) ? $tab : 'modules';
		$opts   = get_option( self::OPTION, array() );
		?>
		<div class="wrap rasta-settings">
			<h1><?php echo esc_html( sprintf( /* translators: %s: brand name */ __( '%s settings', 'rasta-core' ), rasta_brand() ) ); ?></h1>
			<nav class="nav-tab-wrapper">
				<?php foreach ( $fields as $key => $t ) : ?>
					<a class="nav-tab <?php echo $key === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=rasta-settings&tab=' . $key ) ); ?>"><?php echo esc_html( $t[0] ); ?></a>
				<?php endforeach; ?>
			</nav>
			<form method="post" action="options.php">
				<?php settings_fields( 'rasta_core' ); ?>
				<input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[_tab]" value="<?php echo esc_attr( $tab ); ?>">
				<table class="form-table" role="presentation">
				<?php
				if ( 'modules' === $tab ) {
					$has_wc = class_exists( 'WooCommerce' );
					foreach ( Rasta_Core::modules() as $key => $m ) {
						echo '<tr><th scope="row">' . esc_html( $m[0] ) . '</th><td><label><input type="checkbox" name="' . esc_attr( self::OPTION ) . '[modules][' . esc_attr( $key ) . ']" value="1" ' . checked( Rasta_Core::enabled( $key ), true, false ) . '> ' . esc_html__( 'Enabled', 'rasta-core' ) . '</label>';
						if ( $m[2] && ! $has_wc ) {
							echo ' <em>' . esc_html__( '(requires WooCommerce)', 'rasta-core' ) . '</em>';
						}
						echo '</td></tr>';
					}
				} else {
					foreach ( $fields[ $tab ][1] as $key => $f ) {
						$id    = 'rasta-' . $key;
						$name  = self::OPTION . '[' . $key . ']';
						$value = isset( $opts[ $key ] ) ? $opts[ $key ] : $f[2];
						echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $f[0] ) . '</label></th><td>';
						switch ( $f[1] ) {
							case 'checkbox':
								echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( $value, 1, false ) . '>';
								break;
							case 'html':
							case 'code':
								echo '<textarea class="large-text code" rows="8" dir="ltr" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
								break;
							case 'textarea':
								echo '<textarea class="large-text" rows="3" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
								break;
							case 'select':
								echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
								foreach ( $f[3] as $k => $label ) {
									echo '<option value="' . esc_attr( $k ) . '" ' . selected( $value, $k, false ) . '>' . esc_html( $label ) . '</option>';
								}
								echo '</select>';
								break;
							case 'password':
								echo '<input type="password" class="regular-text" autocomplete="new-password" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="" placeholder="' . esc_attr( $value ? '••••••••' : '' ) . '">';
								break;
							default:
								echo '<input type="' . esc_attr( $f[1] ) . '" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
						}
						if ( isset( $f[3] ) && is_string( $f[3] ) ) {
							echo '<p class="description">' . esc_html( $f[3] ) . '</p>';
						}
						echo '</td></tr>';
					}
				}
				?>
				</table>
				<?php submit_button(); ?>
			</form>
			<?php if ( 'sms' === $tab ) : ?>
				<hr>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="rasta_sms_test">
					<?php wp_nonce_field( 'rasta_sms_test' ); ?>
					<input type="text" name="mobile" placeholder="09xxxxxxxxx" dir="ltr">
					<?php submit_button( __( 'Send test SMS', 'rasta-core' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}
}

add_action(
	'admin_post_rasta_sms_test',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1 );
		}
		check_admin_referer( 'rasta_sms_test' );
		$res = rasta_sms_send( isset( $_POST['mobile'] ) ? sanitize_text_field( wp_unslash( $_POST['mobile'] ) ) : '', __( 'Rasta test message', 'rasta-core' ) );
		$msg = is_wp_error( $res ) ? $res->get_error_message() : __( 'Test SMS sent.', 'rasta-core' );
		set_transient( 'rasta_notice_' . get_current_user_id(), $msg, 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=rasta-settings&tab=sms' ) );
		exit;
	}
);

add_action(
	'admin_notices',
	function () {
		$key = 'rasta_notice_' . get_current_user_id();
		$msg = get_transient( $key );
		if ( $msg ) {
			delete_transient( $key );
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
		}
	}
);
