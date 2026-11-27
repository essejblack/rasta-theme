<?php
/**
 * Mobile app API: GET /wp-json/rasta/v1/app-config — the read-only settings from Store tools → App & API,
 * for a mobile app built on top of the WooCommerce REST API.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'rasta/v1',
			'/app-config',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true', // Public, read-only store branding (no personal data).
				'callback'            => 'rasta_app_config',
			)
		);
	}
);

function rasta_app_config() {
	$rows = function ( $key ) {
		$out = array();
		foreach ( (array) rasta_opt( $key, array() ) as $r ) {
			if ( is_array( $r ) && ! empty( $r['image'] ) ) {
				$out[] = array(
					'image' => esc_url_raw( $r['image'] ),
					'link'  => isset( $r['link'] ) ? esc_url_raw( $r['link'] ) : '',
				);
			}
		}
		return $out;
	};
	$cats = array();
	foreach ( (array) rasta_opt( 'app_menu_cats', array() ) as $id ) {
		$t = get_term( (int) $id, 'product_cat' );
		if ( $t && ! is_wp_error( $t ) ) {
			$thumb  = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
			$cats[] = array(
				'id'    => $t->term_id,
				'name'  => $t->name,
				'image' => $thumb ? wp_get_attachment_image_url( $thumb, 'medium' ) : '',
			);
		}
	}
	$sliders = array();
	foreach ( (array) rasta_opt( 'app_product_sliders', array() ) as $r ) {
		if ( is_array( $r ) && ! empty( $r['title'] ) ) {
			$sliders[] = array(
				'title'    => sanitize_text_field( $r['title'] ),
				'category' => isset( $r['category'] ) ? (int) $r['category'] : 0,
				'count'    => max( 1, min( 10, isset( $r['count'] ) ? (int) $r['count'] : 4 ) ),
				'hide_oos' => ! empty( $r['hide_oos'] ),
			);
		}
	}
	$social = array();
	if ( function_exists( 'rasta_social_networks' ) ) {
		foreach ( array_keys( rasta_social_networks() ) as $k ) {
			$url = get_theme_mod( 'rasta_social_' . $k, '' );
			if ( $url ) {
				$social[ $k ] = esc_url_raw( $url );
			}
		}
	}
	return rest_ensure_response(
		array(
			'name'     => get_bloginfo( 'name' ),
			'features' => array(
				'price_chart' => (bool) rasta_opt( 'app_price_chart', 0 ),
				'otp_login'   => (bool) rasta_opt( 'app_otp', 1 ) && function_exists( 'rasta_otp_cfg' ),
				'wallet'      => function_exists( 'rasta_wallet_balance' ),
			),
			'logo'     => esc_url_raw( (string) rasta_opt( 'app_logo', '' ) ),
			'logo2'    => esc_url_raw( (string) rasta_opt( 'app_logo2', '' ) ),
			'colors'   => array(
				'primary'   => (string) rasta_opt( 'app_primary', '#2563eb' ),
				'secondary' => (string) rasta_opt( 'app_secondary', '#f97316' ),
			),
			'menu'     => $cats,
			'slider'   => $rows( 'app_slider' ),
			'banners'  => $rows( 'app_banners' ),
			'products' => $sliders,
			'contact'  => array(
				'phone'   => (string) rasta_opt( 'app_phone', '' ),
				'email'   => sanitize_email( (string) rasta_opt( 'app_email', '' ) ),
				'address' => (string) rasta_opt( 'app_address', '' ),
			),
			'social'   => $social,
			'currency' => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '',
		)
	);
}
