<?php
/**
 * Page wrapper for template layouts (single product, archives, posts, projects): the theme's header and footer
 * around the layout chosen by rasta_layout_template(). Single products keep WooCommerce's hooks for plugins.
 */

defined( 'ABSPATH' ) || exit;

list( $rasta_type, $rasta_layout_id ) = $GLOBALS['rasta_layout_page'];

get_header();
echo '<div class="rasta-container rasta-layout-page rasta-layout-page--' . esc_attr( $rasta_type ) . '">';
if ( is_singular() ) {
	while ( have_posts() ) {
		the_post();
		if ( post_password_required() ) {
			echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput
			continue;
		}
		if ( 'product' === $rasta_type ) {
			do_action( 'woocommerce_before_single_product' );
			echo '<div id="product-' . (int) get_the_ID() . '" class="' . esc_attr( implode( ' ', wc_get_product_class( 'rasta-layout', get_the_ID() ) ) ) . '">';
		} else {
			echo '<article id="post-' . (int) get_the_ID() . '" class="' . esc_attr( implode( ' ', get_post_class( 'rasta-layout' ) ) ) . '">';
		}
		echo rasta_layout_html( $rasta_layout_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered layout.
		if ( 'product' === $rasta_type ) {
			echo '</div>';
			do_action( 'woocommerce_after_single_product' );
		} else {
			echo '</article>';
		}
	}
} else {
	echo rasta_layout_html( $rasta_layout_id ); // phpcs:ignore WordPress.Security.EscapeOutput
}
echo '</div>';
get_footer();
