<?php
/**
 * Cashback: credit X% of a completed order to the customer's wallet; reverse on refund/cancel.
 */

defined( 'ABSPATH' ) || exit;

function rasta_cashback_amount( $base ) {
	if ( $base < (float) rasta_opt( 'cashback_min', 0 ) ) {
		return 0;
	}
	return rasta_percent_of( $base, rasta_opt( 'cashback_percent', 5 ), (float) rasta_opt( 'cashback_max', 0 ) );
}

/**
 * Cashback base: items after discounts, excluding shipping, fees and tax.
 */
function rasta_cashback_order_base( $order ) {
	return (float) $order->get_subtotal() - (float) $order->get_total_discount();
}

add_action(
	'woocommerce_order_status_completed',
	function ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! rasta_order_is_sale( $order ) ) {
			return;
		}
		$amount = rasta_opt( 'cashback_no_coupon', 0 ) && $order->get_coupon_codes() ? 0 : rasta_cashback_amount( rasta_cashback_order_base( $order ) );
		/* translators: %s: order number */
		if ( rasta_ledger_credit_once( 'wallet', $order->get_customer_id(), $amount, 'cashback', sprintf( __( 'Cashback for order #%s', 'rasta-core' ), $order->get_order_number() ), $order_id ) ) {
			/* translators: %s: amount */
			$order->add_order_note( sprintf( __( 'Cashback of %s credited to the wallet.', 'rasta-core' ), wp_strip_all_tags( wc_price( $amount ) ) ) );
		}
	}
);

foreach ( array( 'refunded', 'cancelled' ) as $rasta_status ) {
	add_action(
		'woocommerce_order_status_' . $rasta_status,
		function ( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order && $order->get_customer_id() ) {
				/* translators: %s: order number */
				rasta_ledger_reverse_once( 'wallet', $order->get_customer_id(), 'cashback', sprintf( __( 'Cashback reversed for order #%s', 'rasta-core' ), $order->get_order_number() ), $order_id );
			}
		}
	);
}

// Show the expected cashback in cart & checkout totals.
function rasta_cashback_totals_row() {
	if ( ! WC()->cart || ! rasta_opt( 'cashback_show_cart', 1 ) || ( rasta_opt( 'cashback_no_coupon', 0 ) && WC()->cart->get_applied_coupons() ) ) {
		return;
	}
	$base   = (float) WC()->cart->get_subtotal() - (float) WC()->cart->get_discount_total();
	$amount = rasta_cashback_amount( $base );
	if ( $amount <= 0 ) {
		return;
	}
	echo '<tr class="rasta-cashback-row"><th>' . esc_html__( 'Cashback to your wallet', 'rasta-core' ) . '</th><td data-title="' . esc_attr__( 'Cashback', 'rasta-core' ) . '">' . wp_kses_post( wc_price( $amount ) ) . '</td></tr>';
}
add_action( 'woocommerce_cart_totals_after_order_total', 'rasta_cashback_totals_row' );
add_action( 'woocommerce_review_order_after_order_total', 'rasta_cashback_totals_row' );
