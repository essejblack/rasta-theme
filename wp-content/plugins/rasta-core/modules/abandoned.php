<?php
/**
 * Abandoned cart SMS. Carts with a known mobile (logged-in customer, or typed into the checkout phone field) are
 * saved to {prefix}rasta_carts. An hourly job texts a one-click recovery link to carts idle longer than the delay.
 * Status: open → sent (SMS out) → ordered (customer bought).
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'rasta_settings_fields',
	function ( $tabs ) {
		$tabs['abandoned'] = array(
			__( 'Abandoned carts', 'rasta-core' ),
			array(
				'abandoned_on'    => array( __( 'Send recovery SMS', 'rasta-core' ), 'checkbox', 0 ),
				'abandoned_hours' => array( __( 'Hours of inactivity before sending', 'rasta-core' ), 'number', 2 ),
				'abandoned_sms'   => array( __( 'SMS text', 'rasta-core' ), 'textarea', __( 'You left items in your cart at {site}. Finish your order: {link}', 'rasta-core' ), __( 'Placeholders: {site} {link} {total}', 'rasta-core' ) ),
			),
		);
		return $tabs;
	}
);

function rasta_carts_table() {
	global $wpdb;
	return $wpdb->prefix . 'rasta_carts';
}

/**
 * Save (or clear) the current session's cart.
 */
function rasta_abandoned_capture() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->session ) {
		return;
	}
	global $wpdb;
	$session = (string) WC()->session->get_customer_id();
	if ( '' === $session ) {
		return;
	}
	$table = rasta_carts_table();
	if ( WC()->cart->is_empty() ) {
		$wpdb->delete( $table, array( 'session_key' => $session, 'status' => 'open' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return;
	}
	$user   = get_current_user_id();
	$mobile = $user ? rasta_user_mobile( $user ) : '';
	$mobile = $mobile ? $mobile : (string) WC()->session->get( 'rasta_mobile' );
	if ( ! $mobile ) {
		return;
	}
	$items = array();
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( empty( $item['rasta_gift'] ) ) {
			$items[] = array(
				'p' => (int) $item['product_id'],
				'v' => (int) $item['variation_id'],
				'q' => (int) $item['quantity'],
				'a' => (array) $item['variation'],
			);
		}
	}
	$row  = $wpdb->get_row( $wpdb->prepare( "SELECT id, token, status FROM {$table} WHERE session_key = %s", $session ) ); // phpcs:ignore WordPress.DB
	$data = array(
		'session_key' => $session,
		'user_id'     => $user,
		'mobile'      => $mobile,
		'cart'        => wp_json_encode( $items ),
		'total'       => (float) WC()->cart->get_subtotal(),
		'updated_at'  => current_time( 'mysql', true ),
	);
	if ( $row ) {
		if ( 'ordered' === $row->status ) {
			$data['status'] = 'open'; // A new cart after an order starts over.
			$data['token']  = wp_generate_password( 32, false );
		}
		$wpdb->update( $table, $data, array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	} else {
		$data['token']  = wp_generate_password( 32, false );
		$data['status'] = 'open';
		$wpdb->insert( $table, $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
add_action( 'woocommerce_cart_updated', 'rasta_abandoned_capture' );

// Guests: pick the phone up from the checkout form as they type (WooCommerce posts it on update_order_review).
add_action(
	'woocommerce_checkout_update_order_review',
	function ( $post_data ) {
		parse_str( (string) $post_data, $fields );
		$mobile = isset( $fields['billing_phone'] ) ? rasta_normalize_mobile( sanitize_text_field( $fields['billing_phone'] ) ) : '';
		if ( $mobile && WC()->session ) {
			WC()->session->set( 'rasta_mobile', $mobile );
			rasta_abandoned_capture();
		}
	}
);

// Bought: mark the cart ordered (kept so recovered carts can be counted).
add_action(
	'woocommerce_checkout_order_created',
	function () {
		if ( WC()->session ) {
			global $wpdb;
			$wpdb->update( rasta_carts_table(), array( 'status' => 'ordered', 'updated_at' => current_time( 'mysql', true ) ), array( 'session_key' => (string) WC()->session->get_customer_id() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}
);

/* ---------- Hourly sender ---------- */

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'rasta_abandoned_cron' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'rasta_abandoned_cron' );
		}
	}
);

function rasta_abandoned_send_due() {
	if ( ! rasta_opt( 'abandoned_on', 0 ) ) {
		return 0;
	}
	global $wpdb;
	$table  = rasta_carts_table();
	$cutoff = gmdate( 'Y-m-d H:i:s', time() - max( 1, (int) rasta_opt( 'abandoned_hours', 2 ) ) * HOUR_IN_SECONDS );
	$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = 'open' AND updated_at < %s ORDER BY id LIMIT 50", $cutoff ) ); // phpcs:ignore WordPress.DB
	foreach ( $rows as $row ) {
		$text = rasta_sms_template(
			rasta_opt( 'abandoned_sms', __( 'You left items in your cart at {site}. Finish your order: {link}', 'rasta-core' ) ),
			array(
				'site'  => get_bloginfo( 'name' ),
				'link'  => add_query_arg( 'rasta_cart', $row->token, home_url( '/' ) ),
				'total' => rasta_price_text( $row->total ),
			)
		);
		rasta_sms_send( $row->mobile, $text );
		$wpdb->update( $table, array( 'status' => 'sent' ), array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	return count( $rows );
}
add_action( 'rasta_abandoned_cron', 'rasta_abandoned_send_due' );

/* ---------- Recovery link ---------- */

add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['rasta_cart'] ) || ! WC()->cart ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		global $wpdb;
		$token = preg_replace( '/[^A-Za-z0-9]/', '', wp_unslash( $_GET['rasta_cart'] ) ); // phpcs:ignore WordPress.Security
		$table = rasta_carts_table();
		$row   = 32 === strlen( $token ) ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE token = %s", $token ) ) : null; // phpcs:ignore WordPress.DB
		if ( $row ) {
			WC()->cart->empty_cart();
			foreach ( (array) json_decode( $row->cart, true ) as $i ) {
				WC()->cart->add_to_cart( absint( $i['p'] ), max( 1, absint( $i['q'] ) ), absint( $i['v'] ), array_map( 'sanitize_text_field', (array) $i['a'] ) );
			}
			// The restored session carries on the same row.
			$wpdb->update( $table, array( 'session_key' => (string) WC()->session->get_customer_id() ), array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}
);

/* ---------- Admin list ---------- */

function rasta_abandoned_page() {
	global $wpdb;
	$table  = rasta_carts_table();
	$rows   = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY updated_at DESC LIMIT 100" ); // phpcs:ignore WordPress.DB
	$counts = $wpdb->get_results( "SELECT status, COUNT(*) n FROM {$table} GROUP BY status", OBJECT_K ); // phpcs:ignore WordPress.DB
	$labels = array(
		'open'    => __( 'Open', 'rasta-core' ),
		'sent'    => __( 'SMS sent', 'rasta-core' ),
		'ordered' => __( 'Ordered', 'rasta-core' ),
	);
	echo '<div class="wrap"><h1>' . esc_html__( 'Abandoned carts', 'rasta-core' ) . '</h1><p>';
	foreach ( $labels as $k => $l ) {
		echo esc_html( $l ) . ': <strong>' . esc_html( number_format_i18n( isset( $counts[ $k ] ) ? $counts[ $k ]->n : 0 ) ) . '</strong> &nbsp; ';
	}
	if ( ! rasta_opt( 'abandoned_on', 0 ) ) {
		echo '<br><em>' . esc_html__( 'Sending is off — turn it on in Settings → Abandoned carts.', 'rasta-core' ) . '</em>';
	}
	echo '</p><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Mobile', 'rasta-core' ) . '</th><th>' . esc_html__( 'Customer', 'rasta-core' ) . '</th><th>' . esc_html__( 'Items', 'rasta-core' ) . '</th><th>' . esc_html__( 'Subtotal', 'rasta-core' ) . '</th><th>' . esc_html__( 'Status', 'rasta-core' ) . '</th><th>' . esc_html__( 'Last activity', 'rasta-core' ) . '</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$user = $r->user_id ? get_userdata( $r->user_id ) : null;
		echo '<tr><td dir="ltr">' . esc_html( $r->mobile ) . '</td><td>' . esc_html( $user ? $user->display_name : __( 'Guest', 'rasta-core' ) ) . '</td><td>' . esc_html( count( (array) json_decode( $r->cart, true ) ) ) . '</td><td>' . wp_kses_post( wc_price( $r->total ) ) . '</td><td>' . esc_html( isset( $labels[ $r->status ] ) ? $labels[ $r->status ] : $r->status ) . '</td><td>' . esc_html( rasta_display_date( strtotime( $r->updated_at . ' UTC' ), true ) ) . '</td></tr>';
	}
	if ( ! $rows ) {
		echo '<tr><td colspan="6">' . esc_html__( 'No carts yet.', 'rasta-core' ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
}

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'rasta', __( 'Abandoned carts', 'rasta-core' ), __( 'Abandoned carts', 'rasta-core' ), 'manage_woocommerce', 'rasta-carts', 'rasta_abandoned_page' );
	},
	20
);
