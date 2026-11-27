<?php
/**
 * Postal tracking code: admin box on the order screen, shown to customers in My Account and e-mails.
 * The code is saved whether or not "Send SMS" is ticked.
 */

defined( 'ABSPATH' ) || exit;

rasta_order_meta_box(
	'rasta-tracking',
	__( 'Tracking code', 'rasta-core' ),
	function ( $order ) {
		wp_nonce_field( 'rasta_tracking', 'rasta_tracking_nonce' );
		echo '<p><input type="text" name="rasta_tracking" class="widefat" dir="ltr" value="' . esc_attr( $order->get_meta( '_rasta_tracking' ) ) . '"></p>';
		echo '<p><label><input type="checkbox" name="rasta_tracking_sms" value="1"> ' . esc_html__( 'Send SMS to customer', 'rasta-core' ) . '</label></p>';
	}
);

add_action(
	'woocommerce_process_shop_order_meta',
	function ( $order_id ) {
		if ( ! isset( $_POST['rasta_tracking_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rasta_tracking_nonce'] ), 'rasta_tracking' ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		$code = isset( $_POST['rasta_tracking'] ) ? sanitize_text_field( wp_unslash( $_POST['rasta_tracking'] ) ) : '';
		$order->update_meta_data( '_rasta_tracking', $code );
		$order->save();
		if ( $code && ! empty( $_POST['rasta_tracking_sms'] ) && function_exists( 'rasta_order_sms' ) ) {
			rasta_order_sms( $order, rasta_opt( 'sms_tracking', __( '{name}, order #{order_id} was shipped. Tracking code: {tracking}', 'rasta-core' ) ) );
			/* translators: %s: tracking code */
			$order->add_order_note( sprintf( __( 'Tracking code %s sent by SMS.', 'rasta-core' ), $code ) );
		}
	},
	50
);

function rasta_tracking_display( $order ) {
	$code = $order->get_meta( '_rasta_tracking' );
	if ( $code ) {
		echo '<p class="rasta-tracking"><strong>' . esc_html__( 'Postal tracking code:', 'rasta-core' ) . '</strong> <code dir="ltr">' . esc_html( $code ) . '</code></p>';
	}
}
add_action( 'woocommerce_order_details_after_order_table', 'rasta_tracking_display' );
add_action( 'woocommerce_email_after_order_table', 'rasta_tracking_display' );
