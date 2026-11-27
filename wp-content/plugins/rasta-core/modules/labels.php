<?php
/**
 * Product labels on cards and product pages: sale %, new, hot (featured), out of stock and a custom label per product.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'rasta_settings_fields',
	function ( $tabs ) {
		$tabs['shop'] = isset( $tabs['shop'] ) ? $tabs['shop'] : array( __( 'Shop', 'rasta-core' ), array() );
		$tabs['shop'][1] += array(
			'label_new_days' => array( __( '“New” label for products added in the last N days (0 = off)', 'rasta-core' ), 'number', 14 ),
			'label_hot'      => array( __( '“Hot” label on featured products', 'rasta-core' ), 'checkbox', 1 ),
			'label_oos'      => array( __( '“Sold out” label', 'rasta-core' ), 'checkbox', 1 ),
		);
		return $tabs;
	}
);

function rasta_product_labels( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	ob_start();
	if ( $product->is_on_sale() ) {
		woocommerce_show_product_loop_sale_flash(); // Keeps the theme's percentage badge filter.
	}
	$out  = ob_get_clean();
	$days = (int) rasta_opt( 'label_new_days', 14 );
	$made = $product->get_date_created();
	if ( $days > 0 && $made && $made->getTimestamp() > time() - $days * DAY_IN_SECONDS ) {
		$out .= '<span class="rasta-label rasta-label--new">' . esc_html__( 'New', 'rasta-core' ) . '</span>';
	}
	if ( rasta_opt( 'label_hot', 1 ) && $product->is_featured() ) {
		$out .= '<span class="rasta-label rasta-label--hot">' . esc_html__( 'Hot', 'rasta-core' ) . '</span>';
	}
	if ( rasta_opt( 'label_oos', 1 ) && ! $product->is_in_stock() ) {
		$out .= '<span class="rasta-label rasta-label--oos">' . esc_html__( 'Sold out', 'rasta-core' ) . '</span>';
	}
	$custom = $product->get_meta( '_rasta_label' );
	if ( $custom ) {
		$color = sanitize_hex_color( $product->get_meta( '_rasta_label_color' ) );
		$out  .= '<span class="rasta-label"' . ( $color ? ' style="background:' . esc_attr( $color ) . '"' : '' ) . '>' . esc_html( $custom ) . '</span>';
	}
	return $out ? '<div class="rasta-labels">' . $out . '</div>' : '';
}

// Replace WooCommerce's lone sale badge with the label stack (cards and product page).
add_action(
	'init',
	function () {
		remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
		remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
	},
	20
);
add_action(
	'woocommerce_before_shop_loop_item_title',
	function () {
		echo rasta_product_labels( isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null ); // phpcs:ignore WordPress.Security.EscapeOutput
	},
	10
);
add_action(
	'woocommerce_before_single_product_summary',
	function () {
		echo rasta_product_labels( isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null ); // phpcs:ignore WordPress.Security.EscapeOutput
	},
	10
);

/* Admin: custom label in Product data → General */
add_action(
	'woocommerce_product_options_general_product_data',
	function () {
		echo '<div class="options_group">';
		woocommerce_wp_text_input(
			array(
				'id'          => '_rasta_label',
				'label'       => __( 'Custom label', 'rasta-core' ),
				'description' => __( 'Short badge text, e.g. “Limited”.', 'rasta-core' ),
				'desc_tip'    => true,
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'    => '_rasta_label_color',
				'label' => __( 'Label colour', 'rasta-core' ),
				'type'  => 'color',
			)
		);
		echo '</div>';
	}
);
add_action(
	'woocommerce_admin_process_product_object',
	function ( $product ) {
		// WooCommerce checked the product edit nonce and capability before this action.
		if ( isset( $_POST['_rasta_label'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$product->update_meta_data( '_rasta_label', sanitize_text_field( wp_unslash( $_POST['_rasta_label'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( isset( $_POST['_rasta_label_color'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$product->update_meta_data( '_rasta_label_color', (string) sanitize_hex_color( wp_unslash( $_POST['_rasta_label_color'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	}
);
