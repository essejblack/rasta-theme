<?php
/**
 * Recently viewed products: remembered in the `rasta_recent` cookie, shown under the product page and via
 * [rasta_recently_viewed limit="4"].
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'template_redirect',
	function () {
		if ( is_product() ) {
			$id = get_queried_object_id();
			rasta_set_cookie_ids( 'rasta_recent', array_merge( array( $id ), rasta_cookie_ids( 'rasta_recent' ) ), 12 );
		}
	}
);

function rasta_recently_viewed( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'limit'   => 4,
			'exclude' => is_product() ? get_queried_object_id() : 0,
		),
		$atts
	);
	$ids  = array_slice( array_diff( rasta_cookie_ids( 'rasta_recent' ), array( absint( $atts['exclude'] ) ) ), 0, absint( $atts['limit'] ) );
	$html = rasta_products_loop( $ids, min( 4, max( 1, count( $ids ) ) ) );
	return $html ? '<section class="rasta-recent"><h2>' . esc_html__( 'Recently viewed', 'rasta-core' ) . '</h2>' . $html . '</section>' : '';
}
add_shortcode( 'rasta_recently_viewed', 'rasta_recently_viewed' );

add_action(
	'woocommerce_after_single_product_summary',
	function () {
		echo rasta_recently_viewed(); // phpcs:ignore WordPress.Security.EscapeOutput
	},
	30
);
