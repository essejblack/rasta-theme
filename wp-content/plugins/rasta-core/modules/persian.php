<?php
/**
 * Persian WooCommerce basics: Toman currency and Jalali order dates in My Account.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'woocommerce_currencies',
	function ( $c ) {
		if ( ! isset( $c['IRT'] ) ) {
			$c['IRT'] = __( 'Iranian toman', 'rasta-core' );
		}
		return $c;
	}
);

add_filter(
	'woocommerce_currency_symbol',
	function ( $symbol, $currency ) {
		if ( 'IRT' === $currency ) {
			return rasta_is_fa() ? 'تومان' : 'Toman';
		}
		if ( 'IRR' === $currency && rasta_is_fa() ) {
			return 'ریال';
		}
		return $symbol;
	},
	10,
	2
);

// Jalali date column in the My Account orders table.
add_action(
	'woocommerce_my_account_my_orders_column_order-date',
	function ( $order ) {
		$d = $order->get_date_created();
		if ( $d ) {
			echo '<time datetime="' . esc_attr( $d->date( 'c' ) ) . '">' . esc_html( rasta_display_date( $d->getTimestamp() ) ) . '</time>';
		}
	}
);
