<?php
/**
 * Quick view: an eye button on product cards opens the product summary (gallery, price, add to cart) in a modal.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'woocommerce_before_shop_loop_item',
	function () {
		printf(
			'<button type="button" class="rasta-qv" data-rasta-quickview="%1$d" aria-label="%2$s" title="%2$s"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button>',
			(int) get_the_ID(),
			esc_attr__( 'Quick view', 'rasta-core' )
		);
	},
	7
);

// Variable products in the modal need WooCommerce's variation script on listing pages too.
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! is_product() ) {
			wp_enqueue_script( 'wc-add-to-cart-variation' );
		}
	}
);

/**
 * Read-only and public (no nonce), so cached pages keep working.
 */
function rasta_quickview_ajax() {
	$id      = isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$product = $id ? wc_get_product( $id ) : null;
	if ( ! $product || 'publish' !== $product->get_status() || ! $product->is_visible() ) {
		wp_send_json_error();
	}
	global $post;
	$post = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	setup_postdata( $post );
	$GLOBALS['product'] = $product;

	ob_start();
	echo '<div class="rasta-quickview product">';
	echo '<div class="rasta-quickview__media">';
	$ids = array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) );
	echo $ids ? wp_get_attachment_image( reset( $ids ), 'woocommerce_single' ) : wc_placeholder_img( 'woocommerce_single' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div><div class="rasta-quickview__summary summary">';
	woocommerce_template_single_title();
	woocommerce_template_single_rating();
	woocommerce_template_single_price();
	woocommerce_template_single_excerpt();
	woocommerce_template_single_add_to_cart();
	woocommerce_template_single_meta();
	echo '<a class="rasta-quickview__more" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html__( 'View full details', 'rasta-core' ) . '</a>';
	echo '</div></div>';
	wp_reset_postdata();
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_rasta_quickview', 'rasta_quickview_ajax' );
add_action( 'wp_ajax_nopriv_rasta_quickview', 'rasta_quickview_ajax' );
