<?php
/**
 * Product card rendered from a "Product card" layout instead of WooCommerce's content-product.php.
 */

defined( 'ABSPATH' ) || exit;

global $product;
if ( ! $product || ! $product->is_visible() ) {
	return;
}
$rasta_prev_context          = isset( $GLOBALS['rasta_context_id'] ) ? $GLOBALS['rasta_context_id'] : 0;
$GLOBALS['rasta_context_id'] = $product->get_id();
echo '<li class="' . esc_attr( implode( ' ', wc_get_product_class( 'rasta-layout-card', $product ) ) ) . '">';
echo rasta_layout_html( $GLOBALS['rasta_loop_layout'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered layout.
echo '</li>';
$GLOBALS['rasta_context_id'] = $rasta_prev_context;
