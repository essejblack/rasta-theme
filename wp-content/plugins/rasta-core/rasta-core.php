<?php
/**
 * Plugin Name:       Rasta Core
 * Plugin URI:        https://github.com/rasta-wp/rasta
 * Description:       Companion plugin for the Rasta theme: SMS/OTP login, wallet, cashback, customer club, ticketing, invoices, order SMS, tracking, delivery schedule, Elementor widgets and demo importer.
 * Version:           1.4.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Rasta contributors
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rasta-core
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:     11.3
 * Elementor tested up to: 4.4.1
 */

defined( 'ABSPATH' ) || exit;

define( 'RASTA_CORE_VERSION', '1.4.1' );
define( 'RASTA_CORE_FILE', __FILE__ );
define( 'RASTA_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'RASTA_CORE_URL', plugin_dir_url( __FILE__ ) );
// Elementor: the release Rasta was last tested with (recommended) and the oldest that has the APIs we use (elementor/widgets/register).
define( 'RASTA_ELEMENTOR_TESTED', '4.4.1' );
define( 'RASTA_ELEMENTOR_MIN', '3.5.0' );

require_once RASTA_CORE_DIR . 'includes/helpers.php';
require_once RASTA_CORE_DIR . 'includes/class-settings.php';
require_once RASTA_CORE_DIR . 'includes/sms.php';
require_once RASTA_CORE_DIR . 'includes/class-panel.php';
require_once RASTA_CORE_DIR . 'includes/theme-options-schema.php';
require_once RASTA_CORE_DIR . 'includes/theme-options.php';
require_once RASTA_CORE_DIR . 'includes/store-options.php';
require_once RASTA_CORE_DIR . 'includes/theme-options-output.php';
if ( is_admin() ) {
	require_once RASTA_CORE_DIR . 'includes/admin-pages.php';
}

final class Rasta_Core {

	/**
	 * Module registry: key => [ label, default enabled, needs WooCommerce ].
	 */
	public static function modules() {
		return array(
			'persian'   => array( __( 'Persian WooCommerce (Toman, Jalali)', 'rasta-core' ), 1, true ),
			'otp'       => array( __( 'SMS login & registration', 'rasta-core' ), 1, false ),
			'loginplus' => array( __( 'Google login & reCAPTCHA', 'rasta-core' ), 0, false ),
			'campaigns' => array( __( 'SMS campaigns (sales, smart, occasions)', 'rasta-core' ), 1, false ),
			'billing'   => array( __( 'Manual invoices & billing', 'rasta-core' ), 1, false ),
			'wallet'    => array( __( 'Wallet', 'rasta-core' ), 1, true ),
			'cashback'  => array( __( 'Cashback', 'rasta-core' ), 1, true ),
			'club'      => array( __( 'Customer club', 'rasta-core' ), 1, true ),
			'tickets'   => array( __( 'Ticketing', 'rasta-core' ), 1, false ),
			'ordersms'  => array( __( 'Order SMS notifications', 'rasta-core' ), 1, true ),
			'tracking'  => array( __( 'Order tracking code', 'rasta-core' ), 1, true ),
			'delivery'  => array( __( 'Delivery schedule', 'rasta-core' ), 1, true ),
			'invoices'  => array( __( 'Invoices, pro-forma & shipping labels', 'rasta-core' ), 1, true ),
			'search'    => array( __( 'Live product search', 'rasta-core' ), 1, true ),
			'layouts'   => array( __( 'Layouts builder & HTML blocks', 'rasta-core' ), 1, false ),
			'megamenu'  => array( __( 'Mega menu', 'rasta-core' ), 1, false ),
			'sliders'   => array( __( 'Sliders', 'rasta-core' ), 1, false ),
			'portfolio' => array( __( 'Portfolio', 'rasta-core' ), 1, false ),
			'wishlist'  => array( __( 'Wishlist', 'rasta-core' ), 1, true ),
			'compare'   => array( __( 'Product compare', 'rasta-core' ), 1, true ),
			'quickview' => array( __( 'Quick view', 'rasta-core' ), 1, true ),
			'swatches'  => array( __( 'Variation swatches', 'rasta-core' ), 1, true ),
			'labels'    => array( __( 'Product labels (new, hot, out of stock, custom)', 'rasta-core' ), 1, true ),
			'fbt'       => array( __( 'Frequently bought together', 'rasta-core' ), 1, true ),
			'recent'    => array( __( 'Recently viewed products', 'rasta-core' ), 1, true ),
			'waitlist'  => array( __( 'Back-in-stock waitlist', 'rasta-core' ), 1, true ),
			'gifts'     => array( __( 'Free gifts', 'rasta-core' ), 1, true ),
			'abandoned' => array( __( 'Abandoned cart SMS', 'rasta-core' ), 1, true ),
			'popups'    => array( __( 'Promo popup, cookie notice & age verification', 'rasta-core' ), 1, false ),
			'maintenance' => array( __( 'Maintenance mode', 'rasta-core' ), 1, false ),
			'code'      => array( __( 'Custom code (head/footer scripts)', 'rasta-core' ), 1, false ),
			'performance' => array( __( 'Performance tweaks', 'rasta-core' ), 1, false ),
			'whitelabel' => array( __( 'White label', 'rasta-core' ), 1, false ),
			'ai'        => array( __( 'AI tools (review summaries)', 'rasta-core' ), 0, false ),
			'app'       => array( __( 'Mobile app API', 'rasta-core' ), 0, false ),
			'elementor' => array( __( 'Elementor widgets', 'rasta-core' ), 1, false ),
			'demos'     => array( __( 'Demo importer', 'rasta-core' ), 1, false ),
			'woodmart'  => array( __( 'Content made with WoodMart (for shops switching from WoodMart)', 'rasta-core' ), 0, false ),
		);
	}

	public static function enabled( $key ) {
		$mods = rasta_opt( 'modules', array() );
		if ( isset( $mods[ $key ] ) ) {
			return (bool) $mods[ $key ];
		}
		$all = self::modules();
		return ! empty( $all[ $key ][1] );
	}

	public static function boot() {
		load_plugin_textdomain( 'rasta-core', false, dirname( plugin_basename( RASTA_CORE_FILE ) ) . '/languages' );

		if ( get_option( 'rasta_core_db' ) !== RASTA_CORE_VERSION ) {
			self::install();
		}

		$has_wc = class_exists( 'WooCommerce' );
		foreach ( self::modules() as $key => $mod ) {
			if ( ( $mod[2] && ! $has_wc ) || ! self::enabled( $key ) ) {
				continue;
			}
			require_once RASTA_CORE_DIR . 'modules/' . $key . '.php';
		}

		if ( is_admin() ) {
			Rasta_Settings::init();
		}
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}rasta_carts (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			session_key varchar(64) NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			mobile varchar(20) NOT NULL DEFAULT '',
			cart longtext NOT NULL,
			total decimal(20,4) NOT NULL DEFAULT 0,
			token varchar(32) NOT NULL,
			status varchar(16) NOT NULL DEFAULT 'open',
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY session_key (session_key),
			KEY status (status, updated_at)
			) $charset;"
		);
		foreach ( array( 'rasta_wallet', 'rasta_points' ) as $table ) {
			dbDelta(
				"CREATE TABLE {$wpdb->prefix}{$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				amount decimal(20,4) NOT NULL,
				type varchar(32) NOT NULL,
				note varchar(255) NOT NULL DEFAULT '',
				order_id bigint(20) unsigned NOT NULL DEFAULT 0,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY user_id (user_id),
				KEY order_id (order_id)
				) $charset;"
			);
		}
		// SMS campaign queue: one row per customer per campaign (round = year for yearly occasions).
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}rasta_sms_queue (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			campaign_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			round int(11) NOT NULL DEFAULT 0,
			mobile varchar(20) NOT NULL,
			message text NOT NULL,
			status varchar(12) NOT NULL DEFAULT 'queued',
			tries tinyint(3) unsigned NOT NULL DEFAULT 0,
			error varchar(255) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			send_after datetime NOT NULL,
			sent_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY campaign_user (campaign_id, user_id, round),
			KEY status (status, send_after)
			) $charset;"
		);
		update_option( 'rasta_core_db', RASTA_CORE_VERSION );
		// My Account endpoints (wallet, club, tickets) need fresh rewrite rules.
		update_option( 'rasta_core_flush', 1 );
	}
}

register_activation_hook( __FILE__, array( 'Rasta_Core', 'install' ) );
// Boot at init:0 — translations may not load earlier (WP 6.7+), and WooCommerce's
// payment registry (init:5) and endpoints (init:10) still see everything modules register.
add_action( 'init', array( 'Rasta_Core', 'boot' ), 0 );

add_action(
	'init',
	function () {
		if ( get_option( 'rasta_core_flush' ) ) {
			delete_option( 'rasta_core_flush' );
			flush_rewrite_rules();
		}
	},
	99
);

// Declare WooCommerce HPOS compatibility.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', RASTA_CORE_FILE, true );
		}
	}
);
