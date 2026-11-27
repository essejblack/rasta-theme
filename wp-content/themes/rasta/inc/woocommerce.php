<?php
/**
 * WooCommerce presentation tweaks.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'loop_shop_columns',
	function () {
		return max( 2, min( 5, absint( get_theme_mod( 'rasta_shop_columns', 4 ) ) ) );
	}
);

add_filter(
	'woocommerce_output_related_products_args',
	function ( $args ) {
		$args['posts_per_page'] = absint( rasta_theme_mod( 'related_count' ) );
		$args['columns']        = min( 4, max( 1, $args['posts_per_page'] ) );
		return $args;
	}
);

// Percentage sale badge.
add_filter(
	'woocommerce_sale_flash',
	function ( $html, $post, $product ) {
		$reg  = (float) $product->get_regular_price();
		$sale = (float) $product->get_sale_price();
		if ( $product->is_type( 'variable' ) ) {
			$reg  = (float) $product->get_variation_regular_price( 'max' );
			$sale = (float) $product->get_variation_sale_price( 'max' );
		}
		if ( $reg > 0 && $sale > 0 && $sale < $reg ) {
			return '<span class="onsale">-' . esc_html( number_format_i18n( round( 100 - $sale / $reg * 100 ) ) ) . '%</span>';
		}
		return $html;
	},
	10,
	3
);

/**
 * Header cart count, refreshed by WooCommerce cart fragments.
 */
function rasta_theme_cart_count() {
	$n = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	return '<span class="rasta-cart-count" data-count="' . esc_attr( $n ) . '">' . esc_html( number_format_i18n( $n ) ) . '</span>';
}
add_filter(
	'woocommerce_add_to_cart_fragments',
	function ( $fragments ) {
		$fragments['.rasta-cart-count'] = rasta_theme_cart_count();
		return $fragments;
	}
);

// Off-canvas filter button above the shop loop (only when the Shop filters sidebar has widgets).
add_action(
	'woocommerce_before_shop_loop',
	function () {
		if ( is_active_sidebar( 'shop' ) && 'drawer' === rasta_theme_mod( 'shop_sidebar' ) ) {
			echo '<button type="button" class="button rasta-filter-btn" data-rasta-open="rasta-filters">' . rasta_theme_icon( 'filter' ) . ' ' . esc_html__( 'Filters', 'rasta' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	},
	15
);

add_action(
	'wp_footer',
	function () {
		if ( ! is_active_sidebar( 'shop' ) || 'drawer' !== rasta_theme_mod( 'shop_sidebar' ) || ! ( is_shop() || is_product_taxonomy() ) ) {
			return;
		}
		echo '<aside id="rasta-filters" class="rasta-drawer rasta-drawer--start" hidden aria-label="' . esc_attr__( 'Filters', 'rasta' ) . '"><div class="rasta-drawer__head"><strong>' . esc_html__( 'Filters', 'rasta' ) . '</strong><button type="button" class="rasta-drawer__close" data-rasta-close aria-label="' . esc_attr__( 'Close', 'rasta' ) . '">' . rasta_theme_icon( 'close' ) . '</button></div><div class="rasta-drawer__body">'; // phpcs:ignore WordPress.Security.EscapeOutput
		dynamic_sidebar( 'shop' );
		echo '</div></aside>';
	}
);

// The theme's page title bar already shows the shop/category title.
add_filter(
	'woocommerce_show_page_title',
	function () {
		return ! rasta_theme_mod( 'page_title' );
	}
);

add_filter(
	'loop_shop_per_page',
	function () {
		return max( 1, absint( rasta_theme_mod( 'shop_per_page' ) ) );
	},
	20
);

add_action(
	'wp',
	function () {
		if ( ! rasta_theme_mod( 'related_count' ) ) {
			remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
		}
		if ( rasta_theme_mod( 'product_share' ) ) {
			add_action(
				'woocommerce_share',
				function () {
					echo rasta_theme_share(); // phpcs:ignore WordPress.Security.EscapeOutput
				}
			);
		}
	}
);

/**
 * Header cart link: opens the mini-cart drawer when enabled, otherwise goes to the cart page.
 */
function rasta_theme_cart_link() {
	$drawer = rasta_theme_mod( 'cart_drawer' ) && ! is_cart() && ! is_checkout();
	return '<a class="rasta-action rasta-action--cart" href="' . esc_url( wc_get_cart_url() ) . '"' . ( $drawer ? ' data-rasta-open="rasta-cart"' : '' ) . ' aria-label="' . esc_attr__( 'Cart', 'rasta' ) . '">' . rasta_theme_icon( 'cart' ) . rasta_theme_cart_count() . '</a>';
}

// Mini-cart drawer; WooCommerce's cart fragments keep .widget_shopping_cart_content up to date.
add_action(
	'wp_footer',
	function () {
		if ( ! rasta_theme_mod( 'cart_drawer' ) || is_cart() || is_checkout() ) {
			return;
		}
		echo '<aside id="rasta-cart" class="rasta-drawer rasta-drawer--end" hidden aria-label="' . esc_attr__( 'Cart', 'rasta' ) . '"><div class="rasta-drawer__head"><strong>' . esc_html__( 'Cart', 'rasta' ) . '</strong><button type="button" class="rasta-drawer__close" data-rasta-close aria-label="' . esc_attr__( 'Close', 'rasta' ) . '">' . rasta_theme_icon( 'close' ) . '</button></div><div class="rasta-drawer__body"><div class="widget_shopping_cart_content">'; // phpcs:ignore WordPress.Security.EscapeOutput
		woocommerce_mini_cart();
		echo '</div></div></aside>';
	}
);

// Category name above the product title on cards.
add_action(
	'woocommerce_shop_loop_item_title',
	function () {
		if ( ! rasta_theme_mod( 'card_category' ) ) {
			return;
		}
		$terms = get_the_terms( get_the_ID(), 'product_cat' );
		if ( $terms && ! is_wp_error( $terms ) ) {
			echo '<span class="rasta-card-cat">' . esc_html( $terms[0]->name ) . '</span>';
		}
	},
	5
);

// Second gallery image, revealed on hover by CSS.
add_action(
	'woocommerce_before_shop_loop_item_title',
	function () {
		global $product;
		if ( ! rasta_theme_mod( 'hover_image' ) || ! $product ) {
			return;
		}
		$ids = $product->get_gallery_image_ids();
		if ( $ids ) {
			echo wp_get_attachment_image( $ids[0], 'woocommerce_thumbnail', false, array( 'class' => 'rasta-hover-img', 'loading' => 'lazy', 'alt' => '' ) );
		}
	},
	11
);

// Grid / list switcher next to the sorting dropdown.
add_action(
	'woocommerce_before_shop_loop',
	function () {
		if ( ! rasta_theme_mod( 'shop_view_toggle' ) ) {
			return;
		}
		echo '<div class="rasta-view" role="group" aria-label="' . esc_attr__( 'View', 'rasta' ) . '">'
			. '<button type="button" data-rasta-view="grid" aria-pressed="true" aria-label="' . esc_attr__( 'Grid view', 'rasta' ) . '">' . rasta_theme_icon( 'grid' ) . '</button>' // phpcs:ignore WordPress.Security.EscapeOutput
			. '<button type="button" data-rasta-view="list" aria-pressed="false" aria-label="' . esc_attr__( 'List view', 'rasta' ) . '">' . rasta_theme_icon( 'list' ) . '</button>' // phpcs:ignore WordPress.Security.EscapeOutput
			. '</div>';
	},
	25
);

// Short description in list view (hidden in grid view by CSS).
add_action(
	'woocommerce_after_shop_loop_item_title',
	function () {
		if ( rasta_theme_mod( 'shop_view_toggle' ) && has_excerpt() ) {
			echo '<div class="rasta-card-excerpt">' . wp_kses_post( wp_trim_words( get_the_excerpt(), 24 ) ) . '</div>';
		}
	},
	15
);

// "Load more" / infinite scroll: the JS reads the next-page link from WooCommerce's pagination.
add_action(
	'woocommerce_after_shop_loop',
	function () {
		if ( 'numbers' !== rasta_theme_mod( 'shop_pagination' ) && get_next_posts_link() ) {
			echo '<div class="rasta-load-more"><button type="button" class="button" data-rasta-more>' . esc_html__( 'Load more', 'rasta' ) . '</button></div>';
		}
	},
	20
);

// Sticky add-to-cart bar on product pages.
add_action(
	'wp_footer',
	function () {
		if ( ! rasta_theme_mod( 'sticky_cart' ) || ! is_product() ) {
			return;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return;
		}
		echo '<div class="rasta-sticky-cart" hidden><div class="rasta-container">' . wp_kses_post( $product->get_image( 'thumbnail' ) ) . '<strong class="rasta-sticky-cart__title">' . esc_html( $product->get_name() ) . '</strong><span class="price">' . wp_kses_post( $product->get_price_html() ) . '</span>';
		if ( $product->is_type( 'simple' ) ) {
			echo '<a class="button alt ajax_add_to_cart add_to_cart_button" href="' . esc_url( $product->add_to_cart_url() ) . '" data-product_id="' . esc_attr( $product->get_id() ) . '" data-quantity="1" rel="nofollow">' . esc_html( $product->single_add_to_cart_text() ) . '</a>';
		} else {
			echo '<a class="button alt" href="#product-' . esc_attr( $product->get_id() ) . '" data-rasta-scroll="form.cart">' . esc_html__( 'Choose options', 'rasta' ) . '</a>';
		}
		echo '</div></div>';
	}
);
