<?php
/**
 * SMS notifications for order status changes and new orders.
 */

defined( 'ABSPATH' ) || exit;

function rasta_order_sms_vars( $order ) {
	return array(
		'name'     => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
		'order_id' => $order->get_order_number(),
		'status'   => wc_get_order_status_name( $order->get_status() ),
		'total'    => html_entity_decode( wp_strip_all_tags( $order->get_formatted_order_total() ) ),
		'tracking' => (string) $order->get_meta( '_rasta_tracking' ),
	);
}

function rasta_order_sms( $order, $template ) {
	if ( ! $order || ! $template || ! apply_filters( 'rasta_order_counts_as_sale', true, $order ) ) {
		return;
	}
	rasta_sms_send( $order->get_billing_phone(), rasta_sms_template( $template, rasta_order_sms_vars( $order ) ) );
}

add_action(
	'woocommerce_order_status_changed',
	function ( $order_id, $from, $to, $order ) {
		rasta_order_sms( $order, rasta_opt( 'sms_status_' . $to ) );
	},
	20,
	4
);

function rasta_order_sms_admin( $order ) {
	$order = is_numeric( $order ) ? wc_get_order( $order ) : $order;
	$tpl   = rasta_opt( 'sms_admin_new_order', __( 'New order #{order_id}: {total}', 'rasta-core' ) );
	$m     = rasta_opt( 'admin_mobile' );
	if ( $order && $tpl && $m && apply_filters( 'rasta_order_counts_as_sale', true, $order ) ) {
		rasta_sms_send( $m, rasta_sms_template( $tpl, rasta_order_sms_vars( $order ) ) );
	}
}
add_action( 'woocommerce_checkout_order_processed', 'rasta_order_sms_admin' );           // classic checkout
add_action( 'woocommerce_store_api_checkout_order_processed', 'rasta_order_sms_admin' ); // block checkout
