<?php
/**
 * Delivery schedule: customer picks a day + time slot at (classic) checkout.
 * Stored on the order as "Y-m-d|slot" in _rasta_delivery.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Available options: "Y-m-d|slot" => label.
 */
function rasta_delivery_options() {
	$slots  = array_filter( array_map( 'trim', explode( "\n", (string) rasta_opt( 'delivery_slots', "9-12\n12-15\n15-18\n18-21" ) ) ) );
	$closed = array_map( 'intval', array_filter( explode( ',', (string) rasta_opt( 'delivery_closed', '5' ) ), 'strlen' ) );
	$days   = max( 1, (int) rasta_opt( 'delivery_days', 5 ) );
	$skip   = max( 0, (int) rasta_opt( 'delivery_skip', 1 ) );
	$out    = array();
	$today  = new DateTimeImmutable( 'today', wp_timezone() );

	// Walk forward until we have $days open days (bounded so a misconfiguration can't loop forever).
	for ( $i = $skip, $found = 0; $found < $days && $i < $skip + 60; $i++ ) {
		$d = $today->modify( "+{$i} days" );
		if ( in_array( (int) $d->format( 'w' ), $closed, true ) ) {
			continue;
		}
		$found++;
		$label = rasta_delivery_day_label( $d );
		foreach ( $slots as $slot ) {
			$out[ $d->format( 'Y-m-d' ) . '|' . $slot ] = $label . ' — ' . $slot;
		}
	}
	return $out;
}

function rasta_delivery_day_label( DateTimeImmutable $d ) {
	$ts = $d->getTimestamp() + $d->getOffset();
	return rasta_is_fa()
		? wp_date( 'l', $d->getTimestamp() ) . ' ' . rasta_jdate( $ts )
		: wp_date( get_option( 'date_format' ) . ' (l)', $d->getTimestamp() );
}

function rasta_delivery_label( $value ) {
	if ( ! $value || false === strpos( $value, '|' ) ) {
		return '';
	}
	list( $date, $slot ) = explode( '|', $value, 2 );
	$d                   = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
	return $d ? rasta_delivery_day_label( $d ) . ' — ' . $slot : $value;
}

add_action(
	'woocommerce_after_order_notes',
	function () {
		if ( WC()->cart && ! WC()->cart->needs_shipping() ) {
			return;
		}
		woocommerce_form_field(
			'rasta_delivery',
			array(
				'type'     => 'select',
				'label'    => __( 'Delivery time', 'rasta-core' ),
				'required' => (bool) rasta_opt( 'delivery_required', 0 ),
				'options'  => array( '' => __( 'Choose a delivery time', 'rasta-core' ) ) + rasta_delivery_options(),
			)
		);
	}
);

add_action(
	'woocommerce_checkout_process',
	function () {
		// Nonce verified by WooCommerce checkout.
		$v = isset( $_POST['rasta_delivery'] ) ? sanitize_text_field( wp_unslash( $_POST['rasta_delivery'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $v ) {
			if ( rasta_opt( 'delivery_required', 0 ) && WC()->cart && WC()->cart->needs_shipping() ) {
				wc_add_notice( __( 'Please choose a delivery time.', 'rasta-core' ), 'error' );
			}
			return;
		}
		if ( ! array_key_exists( $v, rasta_delivery_options() ) ) {
			wc_add_notice( __( 'The selected delivery time is no longer available.', 'rasta-core' ), 'error' );
		}
	}
);

add_action(
	'woocommerce_checkout_create_order',
	function ( $order ) {
		$v = isset( $_POST['rasta_delivery'] ) ? sanitize_text_field( wp_unslash( $_POST['rasta_delivery'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $v && array_key_exists( $v, rasta_delivery_options() ) ) {
			$order->update_meta_data( '_rasta_delivery', $v );
		}
	}
);

function rasta_delivery_display( $order ) {
	$label = rasta_delivery_label( $order->get_meta( '_rasta_delivery' ) );
	if ( $label ) {
		echo '<p class="rasta-delivery"><strong>' . esc_html__( 'Delivery time:', 'rasta-core' ) . '</strong> ' . esc_html( $label ) . '</p>';
	}
}
add_action( 'woocommerce_admin_order_data_after_shipping_address', 'rasta_delivery_display' );
add_action( 'woocommerce_order_details_after_order_table', 'rasta_delivery_display' );
add_action( 'woocommerce_email_after_order_table', 'rasta_delivery_display' );

/* ---------- Estimated delivery on product pages ---------- */

add_filter(
	'rasta_settings_fields',
	function ( $tabs ) {
		foreach ( $tabs as $key => $tab ) {
			if ( isset( $tab[1]['delivery_days'] ) ) {
				$tabs[ $key ][1]['ship_days'] = array( __( 'Estimated delivery on product pages (working days)', 'rasta-core' ), 'number', 0, __( '0 = hidden. Products can override it in Product data → Shipping. Closed weekdays are skipped.', 'rasta-core' ) );
			}
		}
		return $tabs;
	}
);

/**
 * Date a product would arrive if ordered today, or null. Days come from the product or the global setting.
 */
function rasta_delivery_estimate( $product ) {
	$days = (int) $product->get_meta( '_rasta_ship_days' );
	$days = $days > 0 ? $days : (int) rasta_opt( 'ship_days', 0 );
	if ( $days < 1 || ! $product->needs_shipping() || ! $product->is_in_stock() ) {
		return null;
	}
	$closed = array_map( 'intval', array_filter( explode( ',', (string) rasta_opt( 'delivery_closed', '5' ) ), 'strlen' ) );
	$d      = new DateTimeImmutable( 'today', wp_timezone() );
	for ( $i = 0; $days > 0 && $i < 120; $i++ ) {
		$d = $d->modify( '+1 day' );
		if ( ! in_array( (int) $d->format( 'w' ), $closed, true ) ) {
			--$days;
		}
	}
	return $d;
}

add_action(
	'woocommerce_single_product_summary',
	function () {
		global $product;
		$d = $product ? rasta_delivery_estimate( $product ) : null;
		if ( $d ) {
			/* translators: %s: delivery date */
			echo '<p class="rasta-delivery-estimate">🚚 ' . esc_html( sprintf( __( 'Order today, get it by %s', 'rasta-core' ), rasta_delivery_day_label( $d ) ) ) . '</p>';
		}
	},
	32
);

add_action(
	'woocommerce_product_options_shipping',
	function () {
		woocommerce_wp_text_input(
			array(
				'id'                => '_rasta_ship_days',
				'label'             => __( 'Delivery time (working days)', 'rasta-core' ),
				'type'              => 'number',
				'custom_attributes' => array( 'min' => 0 ),
				'desc_tip'          => true,
				'description'       => __( 'Empty = use the store default from Rasta → Settings.', 'rasta-core' ),
			)
		);
	}
);

// WooCommerce verifies its nonce and edit_product before this hook.
add_action(
	'woocommerce_admin_process_product_object',
	function ( $product ) {
		if ( isset( $_POST['_rasta_ship_days'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$v = absint( $_POST['_rasta_ship_days'] ); // phpcs:ignore WordPress.Security.NonceVerification
			$v ? $product->update_meta_data( '_rasta_ship_days', $v ) : $product->delete_meta_data( '_rasta_ship_days' );
		}
	}
);
