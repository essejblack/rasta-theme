<?php
/**
 * Product compare: up to 4 products kept in the `rasta_compare` cookie, shown side by side on the [rasta_compare] page.
 */

defined( 'ABSPATH' ) || exit;

const RASTA_COMPARE_MAX = 4;

function rasta_compare_ids() {
	return array_slice( rasta_cookie_ids( 'rasta_compare' ), 0, RASTA_COMPARE_MAX );
}

function rasta_compare_url() {
	return get_permalink( rasta_feature_page( 'compare', __( 'Compare', 'rasta-core' ), '[rasta_compare]' ) );
}

function rasta_compare_count() {
	return count( rasta_compare_ids() );
}

function rasta_compare_button( $product_id = 0 ) {
	$product_id = $product_id ? $product_id : get_the_ID();
	$in         = in_array( (int) $product_id, rasta_compare_ids(), true );
	return sprintf(
		'<button type="button" class="rasta-cmp%1$s" data-rasta-compare="%2$d" aria-pressed="%3$s" aria-label="%4$s" title="%4$s"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 4v16M17 4v16M3 8l4-4 4 4M13 16l4 4 4-4"/></svg></button>',
		$in ? ' is-active' : '',
		$product_id,
		$in ? 'true' : 'false',
		esc_attr__( 'Compare', 'rasta-core' )
	);
}

add_action(
	'woocommerce_before_shop_loop_item',
	function () {
		echo rasta_compare_button(); // phpcs:ignore WordPress.Security.EscapeOutput
	},
	6
);
add_action(
	'woocommerce_single_product_summary',
	function () {
		echo '<div class="rasta-product-actions">' . rasta_compare_button() . '<span>' . esc_html__( 'Compare', 'rasta-core' ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	36
);

function rasta_compare_ajax() {
	check_ajax_referer( 'rasta_front', 'nonce' );
	$id = isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0;
	if ( ! $id || 'product' !== get_post_type( $id ) ) {
		wp_send_json_error();
	}
	$ids = rasta_compare_ids();
	$in  = ! in_array( $id, $ids, true );
	$ids = $in ? array_merge( array( $id ), $ids ) : array_diff( $ids, array( $id ) );
	$ids = rasta_set_cookie_ids( 'rasta_compare', $ids, RASTA_COMPARE_MAX ); // The oldest drops off past the limit.
	wp_send_json_success(
		array(
			'in'    => $in,
			'count' => count( $ids ),
			'url'   => rasta_compare_url(),
		)
	);
}
add_action( 'wp_ajax_rasta_compare', 'rasta_compare_ajax' );
add_action( 'wp_ajax_nopriv_rasta_compare', 'rasta_compare_ajax' );

/**
 * Comparison table: one column per product, one row per field; attribute rows are the union of all products' attributes.
 */
function rasta_compare_render() {
	$products = array_filter( array_map( 'wc_get_product', rasta_compare_ids() ) );
	if ( ! $products ) {
		$empty = function_exists( 'rasta_ts' ) ? (string) rasta_ts( 'compare_empty' ) : '';
		return '<p class="rasta-empty">' . esc_html( '' !== trim( $empty ) ? $empty : __( 'No products to compare yet.', 'rasta-core' ) ) . '</p>';
	}
	$rows = array(
		__( 'Price', 'rasta-core' )        => function ( $p ) {
			return $p->get_price_html();
		},
		__( 'Rating', 'rasta-core' )       => function ( $p ) {
			return $p->get_review_count() ? wc_get_rating_html( $p->get_average_rating() ) : '—';
		},
		__( 'Availability', 'rasta-core' ) => function ( $p ) {
			return $p->is_in_stock() ? esc_html__( 'In stock', 'rasta-core' ) : esc_html__( 'Out of stock', 'rasta-core' );
		},
		__( 'SKU', 'rasta-core' )          => function ( $p ) {
			return esc_html( $p->get_sku() ? $p->get_sku() : '—' );
		},
		__( 'Description', 'rasta-core' )  => function ( $p ) {
			return wp_kses_post( wp_trim_words( $p->get_short_description(), 30 ) );
		},
		__( 'Weight', 'rasta-core' )       => function ( $p ) {
			return $p->has_weight() ? esc_html( wc_format_weight( $p->get_weight() ) ) : '—';
		},
		__( 'Dimensions', 'rasta-core' )   => function ( $p ) {
			return $p->has_dimensions() ? esc_html( wc_format_dimensions( $p->get_dimensions( false ) ) ) : '—';
		},
	);
	$keys = array( 'price', 'rating', 'stock', 'sku', 'description', 'weight', 'dimensions' );
	$rows = array_combine( $keys, array_map( null, array_keys( $rows ), array_values( $rows ) ) );
	$pick = function_exists( 'rasta_ts' ) ? (array) rasta_ts( 'compare_fields' ) : array();
	$pick = $pick ? $pick : $keys;
	$rows = array_column( array_intersect_key( $rows, array_flip( $pick ) ), 1, 0 );
	$attrs = array();
	foreach ( in_array( 'attributes', $pick, true ) ? $products : array() as $p ) {
		foreach ( $p->get_attributes() as $key => $attr ) {
			if ( $attr instanceof WC_Product_Attribute && $attr->get_visible() ) {
				$attrs[ $key ] = wc_attribute_label( $attr->get_name() );
			}
		}
	}
	foreach ( $attrs as $key => $label ) {
		$rows[ $label ] = function ( $p ) use ( $key ) {
			$all  = $p->get_attributes();
			$attr = isset( $all[ $key ] ) ? $all[ $key ] : null;
			if ( ! $attr instanceof WC_Product_Attribute ) {
				return '—';
			}
			$values = $attr->is_taxonomy() ? wc_get_product_terms( $p->get_id(), $attr->get_name(), array( 'fields' => 'names' ) ) : $attr->get_options();
			return esc_html( implode( ', ', $values ) );
		};
	}

	global $product;
	$saved = $product;
	ob_start();
	echo '<div class="rasta-compare"><table class="shop_table"><thead><tr><th></th>';
	foreach ( $products as $p ) {
		echo '<th><a href="' . esc_url( $p->get_permalink() ) . '">' . $p->get_image( 'woocommerce_thumbnail' ) . '<span>' . esc_html( $p->get_name() ) . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<button type="button" class="rasta-compare__remove" data-rasta-compare="' . esc_attr( $p->get_id() ) . '" data-reload="1">' . esc_html__( 'Remove', 'rasta-core' ) . '</button></th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( $rows as $label => $cb ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th>';
		foreach ( $products as $p ) {
			echo '<td>' . $cb( $p ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput -- each callback escapes.
		}
		echo '</tr>';
	}
	echo '<tr><th></th>';
	foreach ( $products as $p ) {
		$product = $p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- the loop template reads the global.
		echo '<td>';
		woocommerce_template_loop_add_to_cart();
		echo '</td>';
	}
	echo '</tr></tbody></table></div>';
	$product = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	return ob_get_clean();
}
add_shortcode( 'rasta_compare', 'rasta_compare_render' );
