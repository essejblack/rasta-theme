<?php
/**
 * Printable documents: invoice, pro-forma (order or cart) and shipping label.
 * URL: /?rasta_doc=invoice|proforma|label&order=ID&key=ORDER_KEY   or   /?rasta_doc=cart
 */

defined( 'ABSPATH' ) || exit;

function rasta_doc_types() {
	return array(
		'invoice'  => __( 'Invoice', 'rasta-core' ),
		'proforma' => __( 'Pro-forma invoice', 'rasta-core' ),
		'label'    => __( 'Shipping label', 'rasta-core' ),
	);
}

function rasta_doc_url( $doc, $order = null ) {
	$args = array( 'rasta_doc' => $doc );
	if ( $order ) {
		$args['order'] = $order->get_id();
		$args['key']   = $order->get_order_key();
	}
	return add_query_arg( $args, home_url( '/' ) );
}

/**
 * Who may view an order document: shop managers, the logged-in owner, or anyone holding the order key.
 */
function rasta_doc_can_view( $order, $key ) {
	if ( current_user_can( 'edit_shop_orders' ) ) {
		return true;
	}
	if ( is_user_logged_in() && (int) $order->get_customer_id() === get_current_user_id() ) {
		return true;
	}
	return '' !== $key && hash_equals( $order->get_order_key(), $key );
}

add_action(
	'template_redirect',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification -- read-only, authorised by order key/ownership.
		if ( empty( $_GET['rasta_doc'] ) ) {
			return;
		}
		$doc = sanitize_key( $_GET['rasta_doc'] );
		nocache_headers();
		header( 'X-Robots-Tag: noindex' );

		if ( 'cart' === $doc ) {
			if ( ! WC()->cart || WC()->cart->is_empty() ) {
				wp_die( esc_html__( 'Your cart is empty.', 'rasta-core' ) );
			}
			$data = rasta_doc_from_cart();
		} else {
			$order = isset( $_GET['order'] ) ? wc_get_order( absint( $_GET['order'] ) ) : null;
			$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
			if ( ! $order || ! array_key_exists( $doc, rasta_doc_types() ) || ! rasta_doc_can_view( $order, $key ) ) {
				wp_die( esc_html__( 'You are not allowed to view this document.', 'rasta-core' ), '', array( 'response' => 403 ) );
			}
			$data = rasta_doc_from_order( $order, $doc );
		}
		// phpcs:enable
		include RASTA_CORE_DIR . 'templates/invoice.php';
		exit;
	}
);

function rasta_doc_seller() {
	return array(
		'name'    => rasta_opt( 'inv_store_name', get_bloginfo( 'name' ) ),
		'address' => rasta_opt( 'inv_store_address' ),
		'phone'   => rasta_opt( 'inv_store_phone' ),
		'code'    => rasta_opt( 'inv_economic_code' ),
		'logo'    => rasta_opt( 'inv_logo' ),
		'footer'  => rasta_opt( 'inv_footer' ),
	);
}

function rasta_doc_from_order( $order, $doc ) {
	$items = array();
	foreach ( $order->get_items() as $item ) {
		$product = $item->get_product();
		$qty     = max( 1, $item->get_quantity() );
		$items[] = array(
			'name'  => $item->get_name(),
			'sku'   => $product ? $product->get_sku() : '',
			'qty'   => $qty,
			'price' => $order->get_item_subtotal( $item, false, true ),
			'total' => $order->get_line_total( $item, false, true ),
		);
	}
	$totals = array();
	foreach ( $order->get_order_item_totals() as $row ) {
		$totals[] = array( wp_strip_all_tags( $row['label'] ), $row['value'] );
	}
	$types = rasta_doc_types();
	return array(
		'doc'      => $doc,
		'title'    => $types[ $doc ],
		'number'   => $order->get_order_number(),
		'date'     => $order->get_date_created() ? rasta_display_date( $order->get_date_created()->getTimestamp() ) : '',
		'seller'   => rasta_doc_seller(),
		'buyer'    => array(
			'name'    => $order->get_formatted_billing_full_name(),
			'phone'   => $order->get_billing_phone(),
			'email'   => $order->get_billing_email(),
			'address' => $order->get_formatted_shipping_address() ? $order->get_formatted_shipping_address() : $order->get_formatted_billing_address(),
			'postcode'=> $order->get_shipping_postcode() ? $order->get_shipping_postcode() : $order->get_billing_postcode(),
		),
		'items'    => $items,
		'totals'   => $totals,
		'payment'  => $order->get_payment_method_title(),
		'tracking' => $order->get_meta( '_rasta_tracking' ),
		'delivery' => function_exists( 'rasta_delivery_label' ) ? rasta_delivery_label( $order->get_meta( '_rasta_delivery' ) ) : '',
		'note'     => $order->get_customer_note(),
	);
}

function rasta_doc_from_cart() {
	$cart  = WC()->cart;
	$items = array();
	foreach ( $cart->get_cart() as $line ) {
		$p       = $line['data'];
		$items[] = array(
			'name'  => $p->get_name(),
			'sku'   => $p->get_sku(),
			'qty'   => $line['quantity'],
			'price' => wc_get_price_excluding_tax( $p ),
			'total' => $line['line_total'],
		);
	}
	$totals = array(
		array( __( 'Subtotal:', 'rasta-core' ), wc_price( $cart->get_subtotal() ) ),
	);
	if ( $cart->get_discount_total() > 0 ) {
		$totals[] = array( __( 'Discount:', 'rasta-core' ), '-' . wc_price( $cart->get_discount_total() ) );
	}
	if ( $cart->get_total_tax() > 0 ) {
		$totals[] = array( __( 'Tax:', 'rasta-core' ), wc_price( $cart->get_total_tax() ) );
	}
	$totals[] = array( __( 'Total:', 'rasta-core' ), wc_price( $cart->get_total( 'edit' ) ) );

	$c = WC()->customer;
	return array(
		'doc'      => 'proforma',
		'title'    => __( 'Pro-forma invoice', 'rasta-core' ),
		'number'   => '',
		'date'     => rasta_display_date( time() ),
		'seller'   => rasta_doc_seller(),
		'buyer'    => array(
			'name'     => $c ? trim( $c->get_billing_first_name() . ' ' . $c->get_billing_last_name() ) : '',
			'phone'    => $c ? $c->get_billing_phone() : '',
			'email'    => $c ? $c->get_billing_email() : '',
			'address'  => '',
			'postcode' => '',
		),
		'items'    => $items,
		'totals'   => $totals,
		'payment'  => '',
		'tracking' => '',
		'delivery' => '',
		'note'     => __( 'Prices are valid for 24 hours.', 'rasta-core' ),
	);
}

/* ---------------- Links ---------------- */

rasta_order_meta_box(
	'rasta-docs',
	__( 'Documents', 'rasta-core' ),
	function ( $order ) {
		foreach ( rasta_doc_types() as $doc => $label ) {
			echo '<p><a class="button" target="_blank" href="' . esc_url( rasta_doc_url( $doc, $order ) ) . '">' . esc_html( $label ) . '</a></p>';
		}
	}
);

add_filter(
	'woocommerce_my_account_my_orders_actions',
	function ( $actions, $order ) {
		$actions['rasta-invoice'] = array(
			'url'  => rasta_doc_url( $order->is_paid() ? 'invoice' : 'proforma', $order ),
			'name' => $order->is_paid() ? __( 'Invoice', 'rasta-core' ) : __( 'Pro-forma', 'rasta-core' ),
		);
		return $actions;
	},
	10,
	2
);

add_action(
	'woocommerce_order_details_after_order_table',
	function ( $order ) {
		$doc = $order->is_paid() ? 'invoice' : 'proforma';
		echo '<p><a class="button" target="_blank" href="' . esc_url( rasta_doc_url( $doc, $order ) ) . '">' . esc_html( rasta_doc_types()[ $doc ] ) . '</a></p>';
	},
	5
);

add_action(
	'woocommerce_proceed_to_checkout',
	function () {
		echo '<a class="button rasta-proforma-btn" target="_blank" href="' . esc_url( rasta_doc_url( 'cart' ) ) . '">' . esc_html__( 'Print pro-forma invoice', 'rasta-core' ) . '</a>';
	},
	30
);
