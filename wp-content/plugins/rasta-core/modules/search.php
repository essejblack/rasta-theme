<?php
/**
 * Live product search endpoint: admin-ajax.php?action=rasta_search&q=...&cat=slug
 * Read-only and public, so no nonce (lets page caches serve the form).
 * Matches product titles/content, exact SKUs, and optionally blog posts (Settings → Shop).
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'rasta_settings_fields',
	function ( $tabs ) {
		$tabs['shop']                       = isset( $tabs['shop'] ) ? $tabs['shop'] : array( __( 'Shop', 'rasta-core' ), array() );
		$tabs['shop'][1]['search_posts']    = array( __( 'Live search also shows blog posts', 'rasta-core' ), 'checkbox', 0 );
		$tabs['shop'][1]['search_category'] = array( __( 'Category dropdown in the header search', 'rasta-core' ), 'checkbox', 0 );
		return $tabs;
	}
);

function rasta_search_item( $p ) {
	return array(
		'title' => $p->get_name(),
		'url'   => $p->get_permalink(),
		'price' => $p->get_price_html(),
		'image' => wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' ) ?: wc_placeholder_img_src( 'thumbnail' ),
	);
}

function rasta_live_search() {
	// phpcs:disable WordPress.Security.NonceVerification
	$q   = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$cat = isset( $_GET['cat'] ) ? sanitize_title( wp_unslash( $_GET['cat'] ) ) : '';
	// phpcs:enable
	if ( mb_strlen( $q ) < 2 ) {
		wp_send_json_success( array() );
	}
	$tax = array(
		array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => array( 'exclude-from-search' ),
			'operator' => 'NOT IN',
		),
	);
	if ( $cat ) {
		$tax[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => $cat,
		);
	}
	$query = new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			's'              => $q,
			'posts_per_page' => 8,
			'no_found_rows'  => true,
			'tax_query'      => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$out  = array();
	$seen = array();
	// An exact SKU match goes first (variations resolve to their parent product).
	$sku_id = rasta_opt( 'search_sku', 1 ) ? wc_get_product_id_by_sku( $q ) : 0;
	if ( $sku_id ) {
		$p = wc_get_product( $sku_id );
		if ( $p && $p->get_parent_id() ) {
			$p = wc_get_product( $p->get_parent_id() );
		}
		if ( $p && 'publish' === $p->get_status() && ( ! $cat || has_term( $cat, 'product_cat', $p->get_id() ) ) ) {
			$out[]                   = rasta_search_item( $p );
			$seen[ $p->get_id() ] = true;
		}
	}
	foreach ( array_merge( $query->posts, rasta_search_extra_ids( $q ) ) as $post ) {
		$pid = is_object( $post ) ? $post->ID : (int) $post;
		if ( count( $out ) >= 8 || isset( $seen[ $pid ] ) || 'publish' !== get_post_status( $pid ) ) {
			continue;
		}
		$seen[ $pid ] = true;
		$p = wc_get_product( $pid );
		if ( $p && $cat && ! has_term( $cat, 'product_cat', $pid ) ) {
			continue;
		}
		if ( $p ) {
			$out[] = rasta_search_item( $p );
		}
	}
	if ( rasta_opt( 'search_posts', 0 ) ) {
		foreach ( get_posts( array( 'post_type' => 'post', 's' => $q, 'numberposts' => 4 ) ) as $post ) {
			$out[] = array(
				'title' => get_the_title( $post ),
				'url'   => get_permalink( $post ),
				'price' => '<span class="rasta-search-type">' . esc_html__( 'Article', 'rasta-core' ) . '</span>',
				'image' => get_the_post_thumbnail_url( $post, 'thumbnail' ) ?: wc_placeholder_img_src( 'thumbnail' ),
			);
		}
	}
	wp_send_json_success( $out );
}
add_action( 'wp_ajax_rasta_search', 'rasta_live_search' );
add_action( 'wp_ajax_nopriv_rasta_search', 'rasta_live_search' );

// Regular (non-AJAX) search: honour the category dropdown and match SKUs too.
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() || 'product' !== $q->get( 'post_type' ) ) {
			return;
		}
		$cat = isset( $_GET['product_cat'] ) ? sanitize_title( wp_unslash( $_GET['product_cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $cat ) {
			$q->set( 'product_cat', $cat );
		}
	}
);
add_action(
	'template_redirect',
	function () {
		if ( ! is_search() || 'product' !== get_query_var( 'post_type' ) || have_posts() ) {
			return;
		}
		$id = wc_get_product_id_by_sku( get_search_query( false ) );
		$p  = $id ? wc_get_product( $id ) : null;
		if ( $p ) {
			wp_safe_redirect( $p->get_parent_id() ? get_permalink( $p->get_parent_id() ) : $p->get_permalink() );
			exit;
		}
	}
);

// Tell the theme the endpoint (and the optional category dropdown) exists.
add_filter( 'rasta_live_search_enabled', '__return_true' );
add_filter(
	'rasta_search_categories',
	function () {
		return (bool) rasta_opt( 'search_category', 0 );
	}
);

/**
 * Extra product ids for a search: partial SKU, matching category / tag / attribute names, and synonyms
 * (Theme settings → General → Search).
 */
function rasta_search_extra_ids( $q ) {
	global $wpdb;
	$ids = array();
	if ( rasta_opt( 'search_sku', 1 ) ) {
		$ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT product_id FROM {$wpdb->prefix}wc_product_meta_lookup WHERE sku LIKE %s LIMIT 8", '%' . $wpdb->esc_like( $q ) . '%' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $ids as $i => $id ) {
			$parent = wp_get_post_parent_id( $id );
			$ids[ $i ] = $parent ? $parent : $id;
		}
	}
	$taxes = array_keys( array_filter( array( 'product_cat' => rasta_opt( 'search_cats', 0 ), 'product_tag' => rasta_opt( 'search_tags', 0 ) ) ) );
	if ( rasta_opt( 'search_attrs', 0 ) ) {
		$taxes = array_merge( $taxes, wc_get_attribute_taxonomy_names() );
	}
	if ( $taxes ) {
		$terms = get_terms( array( 'taxonomy' => $taxes, 'name__like' => $q, 'number' => 10, 'hide_empty' => true ) );
		if ( ! is_wp_error( $terms ) && $terms ) {
			$tq = array( 'relation' => 'OR' );
			foreach ( $terms as $t ) {
				$tq[] = array( 'taxonomy' => $t->taxonomy, 'terms' => $t->term_id );
			}
			$ids = array_merge( $ids, get_posts( array( 'post_type' => 'product', 'fields' => 'ids', 'numberposts' => 8, 'tax_query' => $tq ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
	}
	foreach ( rasta_search_synonyms( $q ) as $word ) {
		$ids = array_merge( $ids, get_posts( array( 'post_type' => 'product', 'fields' => 'ids', 'numberposts' => 4, 's' => $word ) ) );
	}
	return array_values( array_unique( array_filter( $ids ) ) );
}

/** Synonyms of a query from lines like "shirt = blouse, polo". */
function rasta_search_synonyms( $q ) {
	$q = mb_strtolower( trim( $q ) );
	foreach ( preg_split( '/\R/', (string) rasta_opt( 'search_synonyms', '' ) ) as $line ) {
		$words = array_filter( array_map( 'trim', preg_split( '/[=,]/', mb_strtolower( $line ) ) ) );
		if ( in_array( $q, $words, true ) ) {
			return array_values( array_diff( $words, array( $q ) ) );
		}
	}
	return array();
}

/* Popular searches and an HTML block under the search field (Theme settings → General → Search). */
add_action(
	'rasta_search_form_end',
	function () {
		$words = array_filter( array_map( 'trim', preg_split( '/[\r\n,]+/', (string) rasta_opt( 'search_popular', '' ) ) ) );
		$block = absint( rasta_opt( 'search_extra_block', 0 ) );
		if ( ! $words && ! $block ) {
			return;
		}
		echo '<div class="rasta-search__extra">';
		if ( $words ) {
			echo '<p class="rasta-search__popular"><strong>' . esc_html__( 'Popular:', 'rasta-core' ) . '</strong>';
			foreach ( array_slice( $words, 0, 12 ) as $w ) {
				echo ' <a href="' . esc_url( add_query_arg( array( 's' => $w, 'post_type' => 'product' ), home_url( '/' ) ) ) . '">' . esc_html( $w ) . '</a>';
			}
			echo '</p>';
		}
		if ( $block && function_exists( 'rasta_layout_html' ) ) {
			echo rasta_layout_html( $block ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered layout.
		}
		echo '</div>';
	}
);
