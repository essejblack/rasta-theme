<?php
/**
 * Wishlist: heart button on product cards and pages, a wishlist page ([rasta_wishlist]) and a My Account tab.
 * Logged-in users: user meta `_rasta_wishlist`. Guests: cookie `rasta_wishlist`, merged into the account on login.
 */

defined( 'ABSPATH' ) || exit;

function rasta_wishlist_ids( $user_id = null ) {
	$user_id = null === $user_id ? get_current_user_id() : $user_id;
	if ( $user_id ) {
		return array_values( array_filter( array_map( 'absint', (array) get_user_meta( $user_id, '_rasta_wishlist', true ) ) ) );
	}
	return rasta_cookie_ids( 'rasta_wishlist' );
}

function rasta_wishlist_save( $ids ) {
	$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ), 0, 100 );
	if ( is_user_logged_in() ) {
		update_user_meta( get_current_user_id(), '_rasta_wishlist', $ids );
		return $ids;
	}
	return rasta_set_cookie_ids( 'rasta_wishlist', $ids, 100 );
}

/**
 * Add or remove a product. Returns true if it is in the wishlist afterwards.
 */
function rasta_wishlist_toggle( $product_id ) {
	$ids = rasta_wishlist_ids();
	if ( in_array( $product_id, $ids, true ) ) {
		rasta_wishlist_save( array_diff( $ids, array( $product_id ) ) );
		return false;
	}
	array_unshift( $ids, $product_id );
	rasta_wishlist_save( $ids );
	return true;
}

function rasta_wishlist_url() {
	return get_permalink( rasta_feature_page( 'wishlist', __( 'Wishlist', 'rasta-core' ), '[rasta_wishlist]' ) );
}

function rasta_wishlist_count() {
	return count( rasta_wishlist_ids() );
}

function rasta_wishlist_button( $product_id = 0 ) {
	$product_id = $product_id ? $product_id : get_the_ID();
	$in         = in_array( (int) $product_id, rasta_wishlist_ids(), true );
	return sprintf(
		'<button type="button" class="rasta-wl%1$s" data-rasta-wishlist="%2$d" aria-pressed="%3$s" aria-label="%4$s" title="%4$s"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/></svg></button>',
		$in ? ' is-active' : '',
		$product_id,
		$in ? 'true' : 'false',
		esc_attr__( 'Add to wishlist', 'rasta-core' )
	);
}

add_action(
	'woocommerce_before_shop_loop_item',
	function () {
		echo rasta_wishlist_button(); // phpcs:ignore WordPress.Security.EscapeOutput
	},
	5
);
add_action(
	'woocommerce_single_product_summary',
	function () {
		echo '<div class="rasta-product-actions">' . rasta_wishlist_button() . '<span>' . esc_html__( 'Add to wishlist', 'rasta-core' ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	35
);

function rasta_wishlist_ajax() {
	check_ajax_referer( 'rasta_front', 'nonce' );
	$id = isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0;
	if ( ! $id || 'product' !== get_post_type( $id ) ) {
		wp_send_json_error();
	}
	if ( ! is_user_logged_in() && function_exists( 'rasta_ts' ) && rasta_ts( 'wishlist_logged' ) ) {
		wp_send_json_error( array( 'login' => wc_get_page_permalink( 'myaccount' ) ) );
	}
	$in = rasta_wishlist_toggle( $id );
	wp_send_json_success(
		array(
			'in'    => $in,
			'count' => rasta_wishlist_count(),
		)
	);
}
add_action( 'wp_ajax_rasta_wishlist', 'rasta_wishlist_ajax' );
add_action( 'wp_ajax_nopriv_rasta_wishlist', 'rasta_wishlist_ajax' );

// Keep a guest's picks when they log in.
add_action(
	'wp_login',
	function ( $login, $user ) {
		$guest = rasta_cookie_ids( 'rasta_wishlist' );
		if ( $guest ) {
			$ids = array_merge( $guest, (array) get_user_meta( $user->ID, '_rasta_wishlist', true ) );
			update_user_meta( $user->ID, '_rasta_wishlist', array_slice( array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ), 0, 100 ) );
			rasta_set_cookie_ids( 'rasta_wishlist', array() );
		}
	},
	10,
	2
);

function rasta_wishlist_render() {
	$ids = array_filter(
		rasta_wishlist_ids(),
		function ( $id ) {
			return 'publish' === get_post_status( $id );
		}
	);
	if ( ! $ids ) {
		$empty = function_exists( 'rasta_ts' ) ? (string) rasta_ts( 'wishlist_empty' ) : '';
		return '<p class="rasta-empty">' . esc_html( '' !== trim( $empty ) ? $empty : __( 'Your wishlist is empty.', 'rasta-core' ) ) . '</p>';
	}
	return '<div class="rasta-wishlist">' . rasta_products_loop( $ids, 4 ) . '</div>';
}
add_shortcode( 'rasta_wishlist', 'rasta_wishlist_render' );

rasta_account_endpoint(
	'rasta-wishlist',
	__( 'Wishlist', 'rasta-core' ),
	function () {
		echo rasta_wishlist_render(); // phpcs:ignore WordPress.Security.EscapeOutput
	}
);
