<?php
/**
 * Free gifts: "spend X, get product Y free". Rules are lines of `threshold|product_id` in Rasta → Settings → Shop.
 * The gift is added at price 0 when the rest of the cart reaches the threshold and removed when it drops below.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'rasta_settings_fields',
	function ( $tabs ) {
		$tabs['shop'] = isset( $tabs['shop'] ) ? $tabs['shop'] : array( __( 'Shop', 'rasta-core' ), array() );
		$tabs['shop'][1]['gift_rules'] = array( __( 'Free gift rules', 'rasta-core' ), 'textarea', '', __( 'One rule per line: cart subtotal|gift product ID, e.g. 2000000|45. Empty = off.', 'rasta-core' ) );
		return $tabs;
	}
);

/**
 * Parsed rules: [ [ threshold, product_id ], ... ] sorted by threshold.
 */
function rasta_gift_rules() {
	$rules = array();
	foreach ( preg_split( '/\R/', (string) rasta_opt( 'gift_rules', '' ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', rasta_en_digits( $line ) ) );
		if ( 2 === count( $parts ) && is_numeric( $parts[0] ) && absint( $parts[1] ) ) {
			$rules[] = array( (float) $parts[0], absint( $parts[1] ) );
		}
	}
	usort(
		$rules,
		function ( $a, $b ) {
			return $a[0] <=> $b[0];
		}
	);
	return $rules;
}

/**
 * Subtotal of everything except gifts (display prices, before coupons).
 */
function rasta_gift_cart_base( $cart ) {
	$sum = 0;
	foreach ( $cart->get_cart() as $item ) {
		if ( empty( $item['rasta_gift'] ) && isset( $item['data'] ) ) {
			$sum += (float) wc_get_price_to_display( $item['data'] ) * (int) $item['quantity'];
		}
	}
	return $sum;
}

function rasta_gift_sync() {
	static $running = false;
	$cart = function_exists( 'WC' ) ? WC()->cart : null;
	if ( $running || ! $cart || ! rasta_gift_rules() ) {
		return;
	}
	$running = true;
	$base    = rasta_gift_cart_base( $cart );
	$present = array();
	foreach ( $cart->get_cart() as $key => $item ) {
		if ( ! empty( $item['rasta_gift'] ) ) {
			$present[ (int) $item['product_id'] ] = $key;
		}
	}
	$wanted = array();
	$max    = absint( rasta_opt( 'gifts_max', 5 ) );
	foreach ( rasta_gift_rules() as $rule ) {
		$gift = wc_get_product( $rule[1] );
		if ( ( ! $max || count( $wanted ) < $max ) && $base > 0 && $base >= $rule[0] && $gift && $gift->is_purchasable() && $gift->is_in_stock() ) {
			$wanted[ $rule[1] ] = true;
		}
	}
	foreach ( $present as $pid => $key ) {
		if ( empty( $wanted[ $pid ] ) ) {
			$cart->remove_cart_item( $key );
		}
	}
	foreach ( array_keys( $wanted ) as $pid ) {
		if ( ! isset( $present[ $pid ] ) ) {
			$cart->add_to_cart( $pid, 1, 0, array(), array( 'rasta_gift' => 1 ) );
		}
	}
	$running = false;
}
foreach ( array( 'woocommerce_cart_loaded_from_session', 'woocommerce_add_to_cart', 'woocommerce_cart_item_removed', 'woocommerce_after_cart_item_quantity_update', 'woocommerce_cart_item_restored' ) as $rasta_hook ) {
	add_action( $rasta_hook, 'rasta_gift_sync', 20 );
}

add_action(
	'woocommerce_before_calculate_totals',
	function ( $cart ) {
		foreach ( $cart->get_cart() as $item ) {
			if ( ! empty( $item['rasta_gift'] ) ) {
				$item['data']->set_price( 0 );
			}
		}
	},
	20
);

// Gift price label ("Free") in the cart and mini cart.
add_filter(
	'woocommerce_cart_item_price',
	function ( $html, $item ) {
		return empty( $item['rasta_gift'] ) ? $html : esc_html( rasta_opt( 'gifts_price_text', __( 'Free', 'rasta-core' ) ) );
	},
	10,
	2
);
add_filter(
	'woocommerce_cart_item_subtotal',
	function ( $html, $item ) {
		return empty( $item['rasta_gift'] ) ? $html : esc_html( rasta_opt( 'gifts_price_text', __( 'Free', 'rasta-core' ) ) );
	},
	10,
	2
);

// Gifts are fixed at one, cannot be removed by hand and are labelled.
add_filter(
	'woocommerce_cart_item_quantity',
	function ( $html, $key, $item ) {
		return empty( $item['rasta_gift'] ) ? $html : '1';
	},
	10,
	3
);
add_filter(
	'woocommerce_cart_item_remove_link',
	function ( $html, $key ) {
		$item = WC()->cart->get_cart_item( $key );
		return empty( $item['rasta_gift'] ) ? $html : '';
	},
	10,
	2
);
add_filter(
	'woocommerce_get_item_data',
	function ( $data, $item ) {
		if ( ! empty( $item['rasta_gift'] ) ) {
			$data[] = array(
				'key'   => __( 'Free gift', 'rasta-core' ),
				'value' => '🎁',
			);
		}
		return $data;
	},
	10,
	2
);
add_action(
	'woocommerce_checkout_create_order_line_item',
	function ( $line, $key, $values ) {
		if ( ! empty( $values['rasta_gift'] ) ) {
			$line->add_meta_data( __( 'Free gift', 'rasta-core' ), '🎁' );
		}
	},
	10,
	3
);

// "Add X more to get Y free" above the cart.
add_action(
	'woocommerce_before_cart_table',
	function () {
		$base = rasta_gift_cart_base( WC()->cart );
		foreach ( rasta_gift_rules() as $rule ) {
			$gift = wc_get_product( $rule[1] );
			if ( $base < $rule[0] && $gift ) {
				/* translators: 1: amount still needed, 2: gift product name */
				echo '<div class="woocommerce-info rasta-gift-progress">' . wp_kses_post( sprintf( __( 'Add %1$s more to get %2$s free!', 'rasta-core' ), wc_price( $rule[0] - $base ), '<strong>' . esc_html( $gift->get_name() ) . '</strong>' ) ) . '</div>';
				return;
			}
		}
	}
);
