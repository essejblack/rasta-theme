<?php
/**
 * Elementor widgets that read content saved with WoodMart's widgets (same widget names and setting keys)
 * and draw it with Rasta's own markup and styles. Loaded by modules/woodmart.php.
 *
 * Each widget registers the controls a shop owner edits (texts, links, images, queries, typography used in
 * saved pages); settings it does not know are ignored.
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

function rasta_wd_widget_classes() {
	$classes = array(
		'Rasta_WD_Title',
		'Rasta_WD_Image',
		'Rasta_WD_Text',
		'Rasta_WD_Menu_List',
		'Rasta_WD_Mega_Menu',
		'Rasta_WD_Infobox',
		'Rasta_WD_Slider',
		'Rasta_WD_Sidebar',
	);
	if ( class_exists( 'WooCommerce' ) ) {
		$classes = array_merge(
			$classes,
			array(
				'Rasta_WD_Products',
				'Rasta_WD_Products_Tabs',
				'Rasta_WD_Categories',
				'Rasta_WD_Archive_Products',
				'Rasta_WD_Breadcrumb',
				'Rasta_WD_Notices',
				'Rasta_WD_Per_Page',
				'Rasta_WD_View',
				'Rasta_WD_Orderby',
				'Rasta_WD_SP_Gallery',
				'Rasta_WD_SP_Title',
				'Rasta_WD_SP_Price',
				'Rasta_WD_SP_Add_To_Cart',
				'Rasta_WD_SP_Meta',
				'Rasta_WD_SP_Content',
				'Rasta_WD_SP_Info_Table',
				'Rasta_WD_Cart_Table',
				'Rasta_WD_Cart_Totals',
				'Rasta_WD_Checkout_Billing',
				'Rasta_WD_Checkout_Shipping',
				'Rasta_WD_Checkout_Review',
				'Rasta_WD_Checkout_Payment',
			)
		);
	}
	return $classes;
}

/* ---------- Helpers ---------- */

/** Elementor slider value ({ size: 4 }) or a plain number → float; $def when empty. */
function rasta_wd_num( $v, $def = 0 ) {
	if ( is_array( $v ) ) {
		$v = isset( $v['size'] ) ? $v['size'] : '';
	}
	return '' === $v || null === $v || ! is_numeric( $v ) ? $def : (float) $v;
}

/** WoodMart switches are saved as "yes", "1" or 1. */
function rasta_wd_on( $v ) {
	return in_array( $v, array( 'yes', '1', 1, true, 'on' ), true );
}

/** Link control value → [ url, extra attributes ]. */
function rasta_wd_link( $link ) {
	if ( ! is_array( $link ) || empty( $link['url'] ) ) {
		return array( '', '' );
	}
	$attr  = ! empty( $link['is_external'] ) ? ' target="_blank"' : '';
	$rel   = array_filter( array( ! empty( $link['is_external'] ) ? 'noopener' : '', ! empty( $link['nofollow'] ) ? 'nofollow' : '' ) );
	$attr .= $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '';
	return array( $link['url'], $attr );
}

/** Image control value + size → <img>. $custom = { width, height } for the "custom" size. */
function rasta_wd_img( $image, $size = 'full', $custom = array(), $attr = array() ) {
	$id   = is_array( $image ) && ! empty( $image['id'] ) ? (int) $image['id'] : 0;
	$url  = is_array( $image ) && ! empty( $image['url'] ) ? $image['url'] : '';
	$attr = array_merge( array( 'loading' => 'lazy' ), $attr );
	$w    = is_array( $custom ) && ! empty( $custom['width'] ) ? absint( $custom['width'] ) : 0;
	$h    = is_array( $custom ) && ! empty( $custom['height'] ) ? absint( $custom['height'] ) : 0;
	if ( 'custom' === $size ) {
		$size = ( $w && $w <= 150 && ( ! $h || $h <= 150 ) ) ? 'thumbnail' : ( ( $w && $w <= 300 ) ? 'medium' : 'full' );
		if ( $w || $h ) {
			$attr['style'] = ( $w ? 'width:' . $w . 'px;' : '' ) . ( $h ? 'height:' . $h . 'px;' : '' ) . 'object-fit:contain';
		}
	}
	if ( $id && wp_attachment_is_image( $id ) ) {
		if ( isset( $image['alt'] ) && '' !== $image['alt'] ) {
			$attr['alt'] = $image['alt'];
		}
		return wp_get_attachment_image( $id, $size ? $size : 'full', false, $attr );
	}
	if ( ! $url ) {
		return '';
	}
	$html = '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( isset( $image['alt'] ) ? $image['alt'] : '' ) . '"';
	foreach ( $attr as $k => $v ) {
		$html .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
	}
	return $html . '>';
}

/** True while Elementor's editor or preview renders the widget. */
function rasta_wd_editing() {
	return class_exists( '\Elementor\Plugin' ) && ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() );
}

/* ---------- Products: query, card, grid/carousel ---------- */

/**
 * Product IDs for WoodMart's product query settings (post_type = what to show, taxonomies = term IDs of any
 * product taxonomy, include/exclude, orderby/order, items_per_page, hide_out_of_stock, query_type AND/OR).
 */
function rasta_wd_product_ids( $s ) {
	$show  = isset( $s['post_type'] ) && $s['post_type'] ? $s['post_type'] : 'product';
	$limit = (int) rasta_wd_num( isset( $s['items_per_page'] ) ? $s['items_per_page'] : 12, 12 );
	$limit = $limit > 0 ? min( 60, $limit ) : 12;
	$ids   = static function ( $v ) {
		return array_filter( array_map( 'absint', is_array( $v ) ? $v : explode( ',', (string) $v ) ) );
	};

	$context = rasta_wd_context_product();
	switch ( $show ) {
		case 'related':
			return $context ? array_slice( wc_get_related_products( $context->get_id(), $limit ), 0, $limit ) : array();
		case 'upsells':
			return $context ? array_slice( $context->get_upsell_ids(), 0, $limit ) : array();
		case 'cross-sells':
			return WC()->cart ? array_slice( WC()->cart->get_cross_sells(), 0, $limit ) : array();
		case 'recently_viewed':
			$viewed = ! empty( $_COOKIE['woocommerce_recently_viewed'] ) ? array_reverse( array_filter( array_map( 'absint', explode( '|', sanitize_text_field( wp_unslash( $_COOKIE['woocommerce_recently_viewed'] ) ) ) ) ) ) : array();
			return array_slice( $viewed, 0, $limit );
	}

	$orderby = isset( $s['orderby'] ) ? (string) $s['orderby'] : '';
	$order   = isset( $s['order'] ) ? (string) $s['order'] : '';
	$ord     = WC()->query->get_catalog_ordering_args( $orderby, $order ? $order : '' );
	$args    = array(
		'post_type'           => 'product',
		'post_status'         => 'publish',
		'posts_per_page'      => $limit,
		'fields'              => 'ids',
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
		'orderby'             => $ord['orderby'],
		'order'               => $order ? strtoupper( $order ) : $ord['order'],
		'meta_query'          => array(), // phpcs:ignore WordPress.DB.SlowDBQuery
		'tax_query'           => array( 'relation' => 'AND' ), // phpcs:ignore WordPress.DB.SlowDBQuery
	);
	if ( ! empty( $ord['meta_key'] ) ) {
		$args['meta_key'] = $ord['meta_key']; // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$vis = wc_get_product_visibility_term_ids();
	$out = array( $vis['exclude-from-catalog'] );
	if ( rasta_wd_on( isset( $s['hide_out_of_stock'] ) ? $s['hide_out_of_stock'] : '' ) || 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$out[] = $vis['outofstock'];
	}
	$args['tax_query'][] = array(
		'taxonomy' => 'product_visibility',
		'field'    => 'term_taxonomy_id',
		'terms'    => array_filter( $out ),
		'operator' => 'NOT IN',
	);

	$terms = $ids( isset( $s['taxonomies'] ) ? $s['taxonomies'] : array() );
	if ( $terms ) {
		$tax = array( 'relation' => isset( $s['query_type'] ) && 'AND' === $s['query_type'] ? 'AND' : 'OR' );
		foreach ( $terms as $tid ) {
			$term = get_term( $tid );
			if ( $term && ! is_wp_error( $term ) && is_object_in_taxonomy( 'product', $term->taxonomy ) ) {
				$tax[] = array(
					'taxonomy'         => $term->taxonomy,
					'terms'            => array( $term->term_id ),
					'include_children' => true,
				);
			}
		}
		if ( count( $tax ) > 1 ) {
			$args['tax_query'][] = $tax;
		}
	}
	$exclude = $ids( isset( $s['exclude'] ) ? $s['exclude'] : array() );
	if ( $exclude ) {
		$args['post__not_in'] = $exclude;
	}

	switch ( $show ) {
		case 'ids':
			$include = $ids( isset( $s['include'] ) ? $s['include'] : array() );
			if ( ! $include ) {
				return array();
			}
			$args['post__in'] = $include;
			if ( ! $orderby ) {
				$args['orderby'] = 'post__in';
			}
			break;
		case 'featured':
			$args['tax_query'][] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => array( $vis['featured'] ),
			);
			break;
		case 'sale':
			$args['post__in'] = array_merge( array( 0 ), wc_get_product_ids_on_sale() );
			break;
		case 'bestselling':
			$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'DESC';
			break;
		case 'top_rated':
			$args['meta_key'] = '_wc_average_rating'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'DESC';
			break;
		case 'new':
			if ( ! $orderby ) {
				$args['orderby'] = 'date';
				$args['order']   = 'DESC';
			}
			break;
	}
	$q = new WP_Query( $args );
	WC()->query->remove_ordering_args();
	return array_map( 'intval', $q->posts );
}

/** The product a widget is shown for: the current one, or the newest product while editing a layout. */
function rasta_wd_context_product() {
	global $product;
	if ( $product instanceof WC_Product ) {
		return $product;
	}
	$id = function_exists( 'rasta_part_context_id' ) ? rasta_part_context_id() : 0;
	if ( $id && 'product' === get_post_type( $id ) ) {
		return wc_get_product( $id );
	}
	if ( rasta_wd_editing() ) {
		$latest = wc_get_products(
			array(
				'limit'  => 1,
				'status' => 'publish',
				'return' => 'ids',
			)
		);
		return $latest ? wc_get_product( $latest[0] ) : null;
	}
	return null;
}

/** Card look from the widget: image size, background, shadow, rounding. */
function rasta_wd_card_opts( $s ) {
	$round = isset( $s['rounding_size'] ) ? (string) $s['rounding_size'] : '';
	if ( '' === $round || 'inherit' === $round ) {
		$round = (string) rasta_wd_opt( 'rounding_size', '' );
	}
	$size  = isset( $s['img_size'] ) && $s['img_size'] ? $s['img_size'] : 'woocommerce_thumbnail';
	$hover = isset( $s['product_hover'] ) && '' !== (string) $s['product_hover'] && 'inherit' !== $s['product_hover'] ? (string) $s['product_hover'] : (string) rasta_wd_opt( 'products_hover', '' );
	return array(
		'size'   => $size,
		'custom' => isset( $s['img_size_custom'] ) ? $s['img_size_custom'] : array(),
		'bg'     => rasta_wd_on( isset( $s['products_with_background'] ) ? $s['products_with_background'] : '' ) ? rasta_wd_color( isset( $s['products_background'] ) ? $s['products_background'] : '' ) : '',
		'shadow' => rasta_wd_on( isset( $s['products_shadow'] ) ? $s['products_shadow'] : '' ),
		'radius' => is_numeric( $round ) ? (int) $round : null,
		'cats'   => (bool) rasta_wd_opt( 'categories_under_title', 0 ),
		'lazy'   => true,
		// WoodMart's hover styles that keep the add-to-cart button on the card.
		'button' => in_array( $hover, array( 'standard', 'fw-button', 'list' ), true ),
	);
}

/** One product card. */
function rasta_wd_card( $product, $o ) {
	if ( ! $product instanceof WC_Product || ! $product->is_visible() ) {
		return '';
	}
	$size = $o['size'];
	$attr = array( 'loading' => $o['lazy'] ? 'lazy' : 'eager' );
	if ( 'custom' === $size ) {
		$c    = (array) $o['custom'];
		$size = ! empty( $c['width'] ) && (int) $c['width'] <= 300 ? 'woocommerce_thumbnail' : 'woocommerce_single';
	}
	$url  = $product->get_permalink();
	$name = $product->get_name();
	$out  = '<div class="' . esc_attr( implode( ' ', wc_get_product_class( 'rasta-wd-card', $product ) ) ) . '" data-product-id="' . esc_attr( $product->get_id() ) . '">';
	$out .= '<a class="rasta-wd-card__img" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $product->get_image( $size, $attr );
	if ( function_exists( 'rasta_product_labels' ) ) {
		$out .= rasta_product_labels( $product );
	} elseif ( $product->is_on_sale() ) {
		$out .= '<span class="onsale">' . esc_html__( 'Sale!', 'woocommerce' ) . '</span>'; // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WooCommerce's own label.
	}
	$out .= '</a><div class="rasta-wd-card__body">';
	$out .= '<h3 class="rasta-wd-card__title woocommerce-loop-product__title"><a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a></h3>';
	if ( $o['cats'] ) {
		$cats = get_the_term_list( $product->get_id(), 'product_cat', '', '<span class="sep">، </span>', '' );
		if ( $cats && ! is_wp_error( $cats ) ) {
			$out .= '<div class="rasta-wd-card__cats">' . wp_kses_post( $cats ) . '</div>';
		}
	}
	$price = $product->get_price_html();
	if ( $price ) {
		$out .= '<div class="rasta-wd-card__price price">' . wp_kses_post( $price ) . '</div>';
	}
	if ( ! empty( $o['button'] ) && function_exists( 'woocommerce_template_loop_add_to_cart' ) ) {
		// WooCommerce's own loop button (texts, AJAX add to cart, variable products link to the page).
		$keep               = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		ob_start();
		woocommerce_template_loop_add_to_cart();
		$out               .= '<div class="rasta-wd-card__btn">' . ob_get_clean() . '</div>';
		$GLOBALS['product'] = $keep; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	}
	return $out . '</div></div>';
}

/** Inline CSS variables for a list of cards. */
function rasta_wd_card_style( $o ) {
	$css = '';
	if ( $o['bg'] ) {
		$css .= '--rasta-wd-card-bg:' . $o['bg'] . ';';
	}
	if ( null !== $o['radius'] ) {
		$css .= '--rasta-wd-card-radius:' . (int) $o['radius'] . 'px;';
	}
	return $css;
}

/**
 * Products as a grid or a carousel (WoodMart's layout, columns, slides_per_view, autoplay, wrap settings).
 */
function rasta_wd_products_html( $ids, $s ) {
	if ( ! $ids ) {
		return rasta_wd_editing() ? '<p class="rasta-wd-empty">' . esc_html__( 'No products match these settings.', 'rasta-core' ) . '</p>' : '';
	}
	$o        = rasta_wd_card_opts( $s );
	$carousel = isset( $s['layout'] ) && 'carousel' === $s['layout'];
	$cls      = 'rasta-wd-products' . ( $o['shadow'] ? ' rasta-wd-products--shadow' : '' ) . ( $o['bg'] ? ' rasta-wd-products--bg' : '' );
	$cards    = '';
	foreach ( $ids as $i => $id ) {
		$p = wc_get_product( $id );
		if ( $p ) {
			$o['lazy'] = $i >= 6;
			$card      = rasta_wd_card( $p, $o );
			$cards    .= $card ? ( $carousel ? '<div class="rasta-wd-carousel__item">' . $card . '</div>' : $card ) : '';
		}
	}
	if ( $carousel ) {
		$per = rasta_wd_num( isset( $s['slides_per_view'] ) ? $s['slides_per_view'] : '', 4 );
		$md  = rasta_wd_num( isset( $s['slides_per_view_tablet'] ) ? $s['slides_per_view_tablet'] : '', min( 4, $per ) );
		$sm  = rasta_wd_num( isset( $s['slides_per_view_mobile'] ) ? $s['slides_per_view_mobile'] : '', min( 2, $md ) );
		return rasta_wd_carousel( $cards, $per, $md, $sm, $s, $cls, rasta_wd_card_style( $o ) );
	}
	$cols = rasta_wd_num( isset( $s['columns'] ) ? $s['columns'] : '', 4 );
	$md   = rasta_wd_num( isset( $s['columns_tablet'] ) ? $s['columns_tablet'] : '', min( 3, $cols ) );
	$sm   = rasta_wd_num( isset( $s['columns_mobile'] ) ? $s['columns_mobile'] : '', 2 );
	return '<div class="' . esc_attr( $cls . ' rasta-wd-grid' ) . '" style="' . esc_attr( '--rasta-wd-cols:' . $cols . ';--rasta-wd-cols-md:' . $md . ';--rasta-wd-cols-sm:' . $sm . ';' . rasta_wd_card_style( $o ) ) . '">' . $cards . '</div>';
}

/** Horizontal scroll-snap carousel with arrows and optional autoplay (assets/woodmart.js). */
function rasta_wd_carousel( $items, $per, $md, $sm, $s, $cls = '', $style = '' ) {
	$auto  = rasta_wd_on( isset( $s['autoplay'] ) ? $s['autoplay'] : '' ) ? max( 2, round( rasta_wd_num( isset( $s['speed'] ) ? $s['speed'] : '', 5000 ) / 1000 ) ) : 0;
	$loop  = rasta_wd_on( isset( $s['wrap'] ) ? $s['wrap'] : '' ) ? 1 : 0;
	$arrow = ! rasta_wd_on( isset( $s['hide_prev_next_buttons'] ) ? $s['hide_prev_next_buttons'] : '' );
	$style = '--rasta-wd-per:' . $per . ';--rasta-wd-per-md:' . $md . ';--rasta-wd-per-sm:' . $sm . ';' . $style;
	$out   = '<div class="' . esc_attr( trim( 'rasta-wd-carousel ' . $cls ) ) . '" data-rasta-wd-carousel data-autoplay="' . esc_attr( $auto ) . '" data-loop="' . esc_attr( $loop ) . '" style="' . esc_attr( $style ) . '">';
	$out  .= '<div class="rasta-wd-carousel__track" tabindex="0">' . $items . '</div>';
	if ( $arrow ) {
		$out .= '<div class="rasta-wd-carousel__nav"><button type="button" class="rasta-wd-carousel__btn" data-dir="-1" aria-label="' . esc_attr__( 'Previous', 'rasta-core' ) . '"><span aria-hidden="true">‹</span></button><button type="button" class="rasta-wd-carousel__btn" data-dir="1" aria-label="' . esc_attr__( 'Next', 'rasta-core' ) . '"><span aria-hidden="true">›</span></button></div>';
	}
	return $out . '</div>';
}

/* ---------- Base classes ---------- */

abstract class Rasta_WD_Widget extends Widget_Base {
	public function get_categories() {
		return array( 'rasta' );
	}
	public function get_keywords() {
		return array( 'woodmart', 'rasta' );
	}
	public function get_icon() {
		return 'eicon-apps';
	}

	protected function ctrl( $id, $label, $type = Controls_Manager::TEXT, $default = '', $extra = array() ) {
		$this->add_control(
			$id,
			array_merge(
				array(
					'label'       => $label,
					'type'        => $type,
					'default'     => $default,
					'label_block' => in_array( $type, array( Controls_Manager::TEXT, Controls_Manager::TEXTAREA, Controls_Manager::WYSIWYG, Controls_Manager::URL, Controls_Manager::SELECT2 ), true ),
				),
				$extra
			)
		);
	}

	protected function typo( $name, $label, $selector ) {
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $name,
				'label'    => $label,
				'selector' => $selector,
			)
		);
	}

	protected function color( $id, $label, $selector, $prop = 'color' ) {
		$this->add_control(
			$id,
			array(
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $selector => $prop . ': {{VALUE}};' ),
			)
		);
	}

	protected function align_ctrl( $id, $label, $default = '' ) {
		$this->ctrl(
			$id,
			$label,
			Controls_Manager::SELECT,
			$default,
			array(
				'options' => array(
					''       => __( 'Default', 'rasta-core' ),
					'left'   => __( 'Left', 'rasta-core' ),
					'center' => __( 'Center', 'rasta-core' ),
					'right'  => __( 'Right', 'rasta-core' ),
				),
			)
		);
	}

	/** Sections are numbered in order, so their ids stay the same from one request to the next. */
	private $rasta_sections = 0;

	protected function section( $label, $tab = Controls_Manager::TAB_CONTENT ) {
		$this->start_controls_section(
			'rasta_section_' . ( ++$this->rasta_sections ),
			array(
				'label' => $label,
				'tab'   => $tab,
			)
		);
	}

	/** Product query controls shared by the products and tabs widgets. */
	protected function query_controls( $prefix_repeater = null ) {
		$target = $prefix_repeater ? $prefix_repeater : $this;
		$add    = function ( $id, $args ) use ( $target ) {
			$target->add_control( $id, $args );
		};
		$add(
			'post_type',
			array(
				'label'   => __( 'Show', 'rasta-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'product',
				'options' => array(
					'product'         => __( 'All products', 'rasta-core' ),
					'new'             => __( 'Newest', 'rasta-core' ),
					'featured'        => __( 'Featured', 'rasta-core' ),
					'sale'            => __( 'On sale', 'rasta-core' ),
					'bestselling'     => __( 'Best selling', 'rasta-core' ),
					'top_rated'       => __( 'Top rated', 'rasta-core' ),
					'ids'             => __( 'Chosen products (IDs)', 'rasta-core' ),
					'related'         => __( 'Related to this product', 'rasta-core' ),
					'upsells'         => __( 'Upsells of this product', 'rasta-core' ),
					'cross-sells'     => __( 'Cross-sells of the cart', 'rasta-core' ),
					'recently_viewed' => __( 'Recently viewed', 'rasta-core' ),
				),
			)
		);
		$add(
			'taxonomies',
			array(
				'label'       => __( 'Categories, tags or attributes (term IDs)', 'rasta-core' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => rasta_wd_term_options(),
			)
		);
		$add(
			'include',
			array(
				'label'       => __( 'Product IDs (comma-separated)', 'rasta-core' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);
		$add(
			'orderby',
			array(
				'label'   => __( 'Order by', 'rasta-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''           => __( 'Shop default', 'rasta-core' ),
					'date'       => __( 'Date', 'rasta-core' ),
					'modified'   => __( 'Last modified', 'rasta-core' ),
					'title'      => __( 'Title', 'rasta-core' ),
					'price'      => __( 'Price', 'rasta-core' ),
					'popularity' => __( 'Popularity', 'rasta-core' ),
					'rating'     => __( 'Rating', 'rasta-core' ),
					'menu_order' => __( 'Menu order', 'rasta-core' ),
					'rand'       => __( 'Random', 'rasta-core' ),
					'id'         => 'ID',
				),
			)
		);
		$add(
			'order',
			array(
				'label'   => __( 'Order', 'rasta-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''     => __( 'Default', 'rasta-core' ),
					'DESC' => __( 'Descending', 'rasta-core' ),
					'ASC'  => __( 'Ascending', 'rasta-core' ),
				),
			)
		);
		$add(
			'hide_out_of_stock',
			array(
				'label'        => __( 'Hide out of stock', 'rasta-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
	}

	/** Layout controls shared by the products and tabs widgets. */
	protected function layout_controls() {
		$this->ctrl(
			'layout',
			__( 'Layout', 'rasta-core' ),
			Controls_Manager::SELECT,
			'grid',
			array(
				'options' => array(
					'grid'     => __( 'Grid', 'rasta-core' ),
					'carousel' => __( 'Carousel', 'rasta-core' ),
				),
			)
		);
		$this->ctrl( 'items_per_page', __( 'Number of products', 'rasta-core' ), Controls_Manager::NUMBER, 12 );
		$this->add_responsive_control(
			'columns',
			array(
				'label'     => __( 'Columns', 'rasta-core' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 8 ) ),
				'condition' => array( 'layout' => 'grid' ),
			)
		);
		$this->add_responsive_control(
			'slides_per_view',
			array(
				'label'     => __( 'Products per view', 'rasta-core' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 1,
						'max'  => 8,
						'step' => 0.5,
					),
				),
				'condition' => array( 'layout' => 'carousel' ),
			)
		);
		$this->ctrl( 'autoplay', __( 'Autoplay', 'rasta-core' ), Controls_Manager::SWITCHER, '', array( 'return_value' => 'yes', 'condition' => array( 'layout' => 'carousel' ) ) );
		$this->ctrl( 'wrap', __( 'Loop', 'rasta-core' ), Controls_Manager::SWITCHER, '', array( 'return_value' => 'yes', 'condition' => array( 'layout' => 'carousel' ) ) );
		$this->ctrl( 'img_size', __( 'Image size', 'rasta-core' ), Controls_Manager::SELECT, 'woocommerce_thumbnail', array( 'options' => rasta_wd_image_sizes() ) );
		$this->ctrl( 'products_with_background', __( 'Card background', 'rasta-core' ), Controls_Manager::SWITCHER, '', array( 'return_value' => '1' ) );
		$this->ctrl( 'products_background', __( 'Background colour', 'rasta-core' ), Controls_Manager::COLOR, '', array( 'condition' => array( 'products_with_background' => '1' ) ) );
		$this->ctrl( 'products_shadow', __( 'Card shadow', 'rasta-core' ), Controls_Manager::SWITCHER, '', array( 'return_value' => '1' ) );
		$this->ctrl( 'rounding_size', __( 'Card corner radius (px)', 'rasta-core' ), Controls_Manager::TEXT, '' );
	}
}

/** term_id => "Taxonomy: name" for every product taxonomy (capped). */
function rasta_wd_term_options() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$out   = array();
	$taxes = array_intersect( get_object_taxonomies( 'product' ), array_merge( array( 'product_cat', 'product_tag' ), function_exists( 'wc_get_attribute_taxonomy_names' ) ? wc_get_attribute_taxonomy_names() : array() ) );
	$terms = get_terms(
		array(
			'taxonomy'   => $taxes,
			'hide_empty' => false,
			'number'     => 500,
		)
	);
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			$tax                = get_taxonomy( $t->taxonomy );
			$out[ $t->term_id ] = ( $tax ? $tax->labels->singular_name : $t->taxonomy ) . ': ' . $t->name;
		}
	}
	return $out;
}

function rasta_wd_image_sizes() {
	$out = array();
	foreach ( get_intermediate_image_sizes() as $size ) {
		$out[ $size ] = $size;
	}
	return $out + array(
		'full'   => __( 'Full size', 'rasta-core' ),
		'custom' => __( 'Custom', 'rasta-core' ),
	);
}

/** A widget that only prints one piece of a WooCommerce page. */
abstract class Rasta_WD_Part extends Rasta_WD_Widget {
	abstract protected function part();

	protected function register_controls() {
		$this->section( __( 'Content', 'rasta-core' ) );
		$this->add_control(
			'rasta_wd_note',
			array(
				'type' => Controls_Manager::RAW_HTML,
				'raw'  => esc_html__( 'Shows this part of the current page. Spacing, background and border are in the Advanced tab.', 'rasta-core' ),
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$html = $this->part();
		if ( '' === trim( wp_strip_all_tags( (string) $html, true ) ) && rasta_wd_editing() ) {
			$html = '<div class="rasta-part-placeholder">' . esc_html( $this->get_title() ) . '</div>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- template output.
	}

	/** Output of a callback, run for the product in context (the newest product while editing). */
	protected function capture( $callback ) {
		global $product, $post;
		$saved = array( $product, $post );
		$p     = rasta_wd_context_product();
		if ( $p && ! ( $saved[0] instanceof WC_Product && $saved[0]->get_id() === $p->get_id() ) ) {
			$product = $p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			$post    = get_post( $p->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			setup_postdata( $post );
		}
		ob_start();
		if ( $product instanceof WC_Product || ! in_array( 'needs-product', (array) $this->get_keywords(), true ) ) {
			call_user_func( $callback, $product );
		}
		$html                    = ob_get_clean();
		list( $product, $post )  = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		if ( $post ) {
			setup_postdata( $post );
		}
		return $html;
	}
}

/* ---------- General widgets ---------- */

class Rasta_WD_Title extends Rasta_WD_Widget {
	public function get_name() {
		return 'wd_title';
	}
	public function get_title() {
		return __( 'Section title', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-t-letter';
	}
	protected function register_controls() {
		$this->section( __( 'Title', 'rasta-core' ) );
		$this->ctrl( 'subtitle', __( 'Subtitle', 'rasta-core' ) );
		$this->ctrl( 'title', __( 'Title', 'rasta-core' ), Controls_Manager::TEXTAREA, __( 'Title text', 'rasta-core' ) );
		$this->ctrl( 'after_title', __( 'Text after title', 'rasta-core' ), Controls_Manager::WYSIWYG );
		$this->ctrl(
			'tag',
			__( 'Title tag', 'rasta-core' ),
			Controls_Manager::SELECT,
			'h4',
			array( 'options' => array_combine( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' ), array( 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'p', 'div', 'span' ) ) )
		);
		$this->align_ctrl( 'align', __( 'Alignment', 'rasta-core' ), 'center' );
		$this->ctrl(
			'size',
			__( 'Size', 'rasta-core' ),
			Controls_Manager::SELECT,
			'default',
			array(
				'options' => array(
					'small'       => __( 'Small', 'rasta-core' ),
					'default'     => __( 'Default', 'rasta-core' ),
					'medium'      => __( 'Medium', 'rasta-core' ),
					'large'       => __( 'Large', 'rasta-core' ),
					'extra-large' => __( 'Extra large', 'rasta-core' ),
				),
			)
		);
		$this->ctrl(
			'style',
			__( 'Style', 'rasta-core' ),
			Controls_Manager::SELECT,
			'default',
			array(
				'options' => array(
					'default'    => __( 'Default', 'rasta-core' ),
					'simple'     => __( 'Simple', 'rasta-core' ),
					'underlined' => __( 'Underlined', 'rasta-core' ),
					'bordered'   => __( 'Bordered', 'rasta-core' ),
				),
			)
		);
		$this->ctrl(
			'color',
			__( 'Colour', 'rasta-core' ),
			Controls_Manager::SELECT,
			'default',
			array(
				'options' => array(
					'default' => __( 'Default', 'rasta-core' ),
					'primary' => __( 'Primary', 'rasta-core' ),
					'alt'     => __( 'Secondary', 'rasta-core' ),
					'white'   => __( 'White', 'rasta-core' ),
				),
			)
		);
		$this->end_controls_section();
		$this->section( __( 'Typography', 'rasta-core' ), Controls_Manager::TAB_STYLE );
		$this->typo( 'title_typography', __( 'Title', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-title__title' );
		$this->typo( 'subtitle_typography', __( 'Subtitle', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-title__sub' );
		$this->typo( 'text_typography', __( 'Text after title', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-title__after' );
		$this->color( 'title_color', __( 'Title colour', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-title__title' );
		$this->end_controls_section();
	}
	protected function render() {
		$s     = $this->get_settings_for_display();
		$tag   = isset( $s['tag'] ) && in_array( $s['tag'], array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' ), true ) ? $s['tag'] : 'h4';
		$align = isset( $s['align'] ) && in_array( $s['align'], array( 'left', 'center', 'right' ), true ) ? $s['align'] : 'center';
		$cls   = 'rasta-wd-title rasta-wd-title--' . $align;
		foreach ( array( 'size' => 'default', 'style' => 'default', 'color' => 'default' ) as $k => $def ) {
			$cls .= ' rasta-wd-title--' . $k . '-' . sanitize_html_class( ! empty( $s[ $k ] ) ? $s[ $k ] : $def );
		}
		echo '<div class="' . esc_attr( $cls ) . '">';
		if ( ! empty( $s['subtitle'] ) ) {
			echo '<div class="rasta-wd-title__sub">' . wp_kses_post( $s['subtitle'] ) . '</div>';
		}
		if ( isset( $s['title'] ) && '' !== $s['title'] ) {
			echo '<' . $tag . ' class="rasta-wd-title__title">' . wp_kses_post( $s['title'] ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- tag is whitelisted.
		}
		if ( ! empty( $s['after_title'] ) ) {
			echo '<div class="rasta-wd-title__after">' . wp_kses_post( $s['after_title'] ) . '</div>';
		}
		echo '</div>';
	}
}

class Rasta_WD_Image extends Rasta_WD_Widget {
	public function get_name() {
		return 'wd_image_or_svg';
	}
	public function get_title() {
		return __( 'Image or SVG', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-image';
	}
	protected function register_controls() {
		$this->section( __( 'Image', 'rasta-core' ) );
		$this->ctrl( 'image', __( 'Image', 'rasta-core' ), Controls_Manager::MEDIA, array() );
		$this->ctrl( 'image_size', __( 'Image size', 'rasta-core' ), Controls_Manager::SELECT, 'full', array( 'options' => rasta_wd_image_sizes() ) );
		$this->ctrl( 'image_custom_dimension', __( 'Custom size', 'rasta-core' ), Controls_Manager::IMAGE_DIMENSIONS, array(), array( 'condition' => array( 'image_size' => 'custom' ) ) );
		$this->align_ctrl( 'alignment', __( 'Alignment', 'rasta-core' ) );
		$this->ctrl(
			'on_click_action',
			__( 'On click', 'rasta-core' ),
			Controls_Manager::SELECT,
			'none',
			array(
				'options' => array(
					'none' => __( 'Nothing', 'rasta-core' ),
					'link' => __( 'Open link', 'rasta-core' ),
				),
			)
		);
		$this->ctrl( 'link', __( 'Link', 'rasta-core' ), Controls_Manager::URL, array(), array( 'condition' => array( 'on_click_action' => 'link' ) ) );
		$this->end_controls_section();
	}
	protected function render() {
		$s   = $this->get_settings_for_display();
		$img = rasta_wd_img( isset( $s['image'] ) ? $s['image'] : array(), isset( $s['image_size'] ) ? $s['image_size'] : 'full', isset( $s['image_custom_dimension'] ) ? $s['image_custom_dimension'] : array() );
		if ( ! $img ) {
			return;
		}
		list( $url, $attr ) = isset( $s['on_click_action'] ) && 'link' === $s['on_click_action'] ? rasta_wd_link( isset( $s['link'] ) ? $s['link'] : array() ) : array( '', '' );
		$align              = ! empty( $s['alignment'] ) ? ' rasta-wd-align--' . sanitize_html_class( $s['alignment'] ) : '';
		echo '<div class="rasta-wd-image' . esc_attr( $align ) . '">' . ( $url ? '<a href="' . esc_url( $url ) . '"' . $attr . '>' . $img . '</a>' : $img ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
	}
}

class Rasta_WD_Text extends Rasta_WD_Widget {
	public function get_name() {
		return 'wd_text_block';
	}
	public function get_title() {
		return __( 'Text block', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-text';
	}
	protected function register_controls() {
		$this->section( __( 'Text', 'rasta-core' ) );
		$this->ctrl( 'text', __( 'Text', 'rasta-core' ), Controls_Manager::WYSIWYG );
		$this->align_ctrl( 'text_alignment', __( 'Alignment', 'rasta-core' ) );
		$this->end_controls_section();
		$this->section( __( 'Typography', 'rasta-core' ), Controls_Manager::TAB_STYLE );
		$this->typo( 'text_typography', __( 'Text', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-text' );
		$this->color( 'text_color', __( 'Colour', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-text' );
		$this->end_controls_section();
	}
	protected function render() {
		$s     = $this->get_settings_for_display();
		$align = ! empty( $s['text_alignment'] ) ? ' rasta-wd-align--' . sanitize_html_class( $s['text_alignment'] ) : '';
		echo '<div class="rasta-wd-text' . esc_attr( $align ) . '">' . wp_kses_post( isset( $s['text'] ) ? $s['text'] : '' ) . '</div>';
	}
}

class Rasta_WD_Menu_List extends Rasta_WD_Widget {
	public function get_name() {
		return 'wd_extra_menu_list';
	}
	public function get_title() {
		return __( 'Menu list', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-bullet-list';
	}
	protected function register_controls() {
		$this->section( __( 'Heading item', 'rasta-core' ) );
		$this->ctrl( 'title', __( 'Title', 'rasta-core' ) );
		$this->ctrl( 'link', __( 'Link', 'rasta-core' ), Controls_Manager::URL, array() );
		$this->ctrl( 'image', __( 'Icon image', 'rasta-core' ), Controls_Manager::MEDIA, array() );
		$this->ctrl( 'image_size', __( 'Icon size', 'rasta-core' ), Controls_Manager::SELECT, 'thumbnail', array( 'options' => rasta_wd_image_sizes() ) );
		$this->end_controls_section();
		$this->section( __( 'Items', 'rasta-core' ) );
		$items = new \Elementor\Repeater();
		$items->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'rasta-core' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);
		$items->add_control(
			'link',
			array(
				'label' => __( 'Link', 'rasta-core' ),
				'type'  => Controls_Manager::URL,
			)
		);
		$items->add_control(
			'image',
			array(
				'label' => __( 'Icon image', 'rasta-core' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);
		$items->add_control(
			'label',
			array(
				'label' => __( 'Badge', 'rasta-core' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$this->add_control(
			'menu_items_repeater',
			array(
				'label'       => __( 'Items', 'rasta-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $items->get_controls(),
				'title_field' => '{{{ title }}}',
			)
		);
		$this->end_controls_section();
		$this->section( __( 'Style', 'rasta-core' ), Controls_Manager::TAB_STYLE );
		$this->typo( 'title_typography', __( 'Heading item', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-mlist__head' );
		$this->typo( 'item_typography', __( 'Items', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-mlist__items a' );
		$this->color( 'items_idle_color', __( 'Items colour', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-mlist__items a' );
		$this->color( 'items_hover_color', __( 'Items hover colour', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-mlist__items a:hover' );
		$this->end_controls_section();
	}
	protected function render() {
		$s     = $this->get_settings_for_display();
		$entry = function ( $title, $link, $image, $size, $label, $cls ) {
			list( $url, $attr ) = rasta_wd_link( $link );
			$img                = rasta_wd_img( $image, $size ? $size : 'thumbnail', array(), array( 'class' => 'rasta-wd-mlist__icon' ) );
			$inner              = $img . '<span>' . esc_html( trim( (string) $title ) ) . '</span>' . ( '' !== (string) $label ? ' <span class="rasta-menu-badge">' . esc_html( $label ) . '</span>' : '' );
			return $url ? '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $url ) . '"' . $attr . '>' . $inner . '</a>' : '<span class="' . esc_attr( $cls ) . '">' . $inner . '</span>';
		};
		echo '<div class="rasta-wd-mlist">';
		if ( isset( $s['title'] ) && '' !== trim( (string) $s['title'] ) ) {
			echo $entry( $s['title'], isset( $s['link'] ) ? $s['link'] : array(), isset( $s['image'] ) ? $s['image'] : array(), isset( $s['image_size'] ) ? $s['image_size'] : '', '', 'rasta-wd-mlist__head' ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		$rows = array_filter(
			(array) ( isset( $s['menu_items_repeater'] ) ? $s['menu_items_repeater'] : array() ),
			function ( $r ) {
				return is_array( $r ) && isset( $r['title'] ) && '' !== trim( (string) $r['title'] );
			}
		);
		if ( $rows ) {
			echo '<ul class="rasta-wd-mlist__items">';
			foreach ( $rows as $r ) {
				echo '<li>' . $entry( $r['title'], isset( $r['link'] ) ? $r['link'] : array(), isset( $r['image'] ) ? $r['image'] : array(), 'thumbnail', isset( $r['label'] ) ? $r['label'] : '', '' ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</ul>';
		}
		echo '</div>';
	}
}

class Rasta_WD_Mega_Menu extends Rasta_WD_Widget {
	public function get_name() {
		return 'wd_mega_menu';
	}
	public function get_title() {
		return __( 'Menu', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-nav-menu';
	}
	protected function register_controls() {
		$menus = array( '' => __( '— Select —', 'rasta-core' ) );
		foreach ( wp_get_nav_menus() as $m ) {
			$menus[ $m->term_id ] = $m->name;
		}
		$this->section( __( 'Menu', 'rasta-core' ) );
		$this->ctrl( 'title', __( 'Title', 'rasta-core' ) );
		$this->ctrl( 'nav_menu', __( 'Menu', 'rasta-core' ), Controls_Manager::SELECT, '', array( 'options' => $menus ) );
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		if ( empty( $s['nav_menu'] ) ) {
			return;
		}
		$menu = wp_nav_menu(
			array(
				'menu'        => is_numeric( $s['nav_menu'] ) ? (int) $s['nav_menu'] : $s['nav_menu'],
				'container'   => false,
				'menu_class'  => 'rasta-wd-menu',
				'fallback_cb' => false,
				'depth'       => 2,
				'echo'        => false,
			)
		);
		if ( ! $menu ) {
			return;
		}
		echo '<nav class="rasta-wd-menu-wrap"' . ( ! empty( $s['title'] ) ? ' aria-label="' . esc_attr( $s['title'] ) . '"' : '' ) . '>';
		if ( ! empty( $s['title'] ) ) {
			echo '<h4 class="rasta-wd-menu__title">' . esc_html( $s['title'] ) . '</h4>';
		}
		echo $menu . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_nav_menu output.
	}
}

class Rasta_WD_Infobox extends Rasta_WD_Widget {
	public function get_name() {
		return 'wd_infobox';
	}
	public function get_title() {
		return __( 'Info box', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-info-box';
	}
	protected function register_controls() {
		$this->section( __( 'Info box', 'rasta-core' ) );
		$this->ctrl( 'image', __( 'Image', 'rasta-core' ), Controls_Manager::MEDIA, array() );
		$this->ctrl( 'subtitle', __( 'Subtitle', 'rasta-core' ) );
		$this->ctrl( 'title', __( 'Title', 'rasta-core' ) );
		$this->ctrl( 'content', __( 'Text', 'rasta-core' ), Controls_Manager::WYSIWYG );
		$this->ctrl( 'btn_text', __( 'Button text', 'rasta-core' ) );
		$this->ctrl( 'link', __( 'Link', 'rasta-core' ), Controls_Manager::URL, array() );
		$this->align_ctrl( 'alignment', __( 'Text alignment', 'rasta-core' ) );
		$this->ctrl(
			'image_alignment',
			__( 'Image position', 'rasta-core' ),
			Controls_Manager::SELECT,
			'top',
			array(
				'options' => array(
					'top'   => __( 'Top', 'rasta-core' ),
					'left'  => __( 'Left', 'rasta-core' ),
					'right' => __( 'Right', 'rasta-core' ),
				),
			)
		);
		$this->ctrl( 'title_tag', __( 'Title tag', 'rasta-core' ), Controls_Manager::SELECT, 'h4', array( 'options' => array_combine( array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' ), array( 'H2', 'H3', 'H4', 'H5', 'H6', 'p', 'div' ) ) ) );
		$this->end_controls_section();
	}
	protected function render() {
		$s                  = $this->get_settings_for_display();
		$tag                = isset( $s['title_tag'] ) && in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' ), true ) ? $s['title_tag'] : 'h4';
		$pos                = isset( $s['image_alignment'] ) && in_array( $s['image_alignment'], array( 'left', 'right' ), true ) ? $s['image_alignment'] : 'top';
		list( $url, $attr ) = rasta_wd_link( isset( $s['link'] ) ? $s['link'] : array() );
		$align              = ! empty( $s['alignment'] ) ? ' rasta-wd-align--' . sanitize_html_class( $s['alignment'] ) : '';
		echo '<div class="rasta-wd-infobox rasta-wd-infobox--img-' . esc_attr( $pos . $align ) . '">';
		$img = rasta_wd_img( isset( $s['image'] ) ? $s['image'] : array(), 'thumbnail', array(), array( 'class' => 'rasta-wd-infobox__img' ) );
		if ( $img ) {
			echo '<div class="rasta-wd-infobox__media">' . $img . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<div class="rasta-wd-infobox__body">';
		if ( ! empty( $s['subtitle'] ) ) {
			echo '<div class="rasta-wd-infobox__sub">' . esc_html( $s['subtitle'] ) . '</div>';
		}
		if ( ! empty( $s['title'] ) ) {
			$title = esc_html( $s['title'] );
			echo '<' . $tag . ' class="rasta-wd-infobox__title">' . ( $url ? '<a href="' . esc_url( $url ) . '"' . $attr . '>' . $title . '</a>' : $title ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( ! empty( $s['content'] ) ) {
			echo '<div class="rasta-wd-infobox__text">' . wp_kses_post( $s['content'] ) . '</div>';
		}
		if ( ! empty( $s['btn_text'] ) && $url ) {
			echo '<a class="button rasta-wd-infobox__btn" href="' . esc_url( $url ) . '"' . $attr . '>' . esc_html( $s['btn_text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div></div>';
	}
}

class Rasta_WD_Slider extends Rasta_WD_Widget {
	public function get_name() {
		return 'wd_slider';
	}
	public function get_title() {
		return __( 'Slider (WoodMart slides)', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-slides';
	}
	protected function register_controls() {
		$opts  = array( '' => __( '— Select —', 'rasta-core' ) );
		$terms = get_terms(
			array(
				'taxonomy'   => 'woodmart_slider',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				$opts[ $t->slug ] = $t->name;
			}
		}
		$this->section( __( 'Slider', 'rasta-core' ) );
		$this->ctrl( 'slider', __( 'Slider', 'rasta-core' ), Controls_Manager::SELECT, '', array( 'options' => $opts ) );
		$this->end_controls_section();
	}
	protected function render() {
		$slider = $this->get_settings_for_display( 'slider' );
		echo $slider ? rasta_wd_slider_html( $slider ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
	}
}

class Rasta_WD_Sidebar extends Rasta_WD_Widget {
	public function get_name() {
		return 'wd_sidebar';
	}
	public function get_title() {
		return __( 'Widget area', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-sidebar';
	}
	protected function register_controls() {
		$opts = array();
		foreach ( $GLOBALS['wp_registered_sidebars'] as $id => $sb ) {
			$opts[ $id ] = $sb['name'];
		}
		$this->section( __( 'Widget area', 'rasta-core' ) );
		$this->ctrl( 'sidebar_name', __( 'Widget area', 'rasta-core' ), Controls_Manager::SELECT, '', array( 'options' => $opts ) );
		$this->end_controls_section();
	}
	protected function render() {
		$id  = (string) $this->get_settings_for_display( 'sidebar_name' );
		$map = rasta_wd_sidebar_map();
		if ( ! isset( $GLOBALS['wp_registered_sidebars'][ $id ] ) && isset( $map[ $id ] ) ) {
			$id = $map[ $id ];
		}
		if ( $id && is_active_sidebar( $id ) ) {
			echo '<div class="rasta-wd-sidebar widget-area">';
			dynamic_sidebar( $id );
			echo '</div>';
		}
	}
}

/* ---------- Products ---------- */

class Rasta_WD_Products extends Rasta_WD_Widget {
	public function get_name() {
		return 'wd_products';
	}
	public function get_title() {
		return __( 'Products (grid or carousel)', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-products';
	}
	protected function register_controls() {
		$this->section( __( 'Query', 'rasta-core' ) );
		$this->query_controls();
		$this->end_controls_section();
		$this->section( __( 'Layout', 'rasta-core' ) );
		$this->layout_controls();
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		echo rasta_wd_products_html( rasta_wd_product_ids( $s ), $s ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
	}
}

class Rasta_WD_Products_Tabs extends Rasta_WD_Widget {
	public function get_name() {
		return 'wd_products_tabs';
	}
	public function get_title() {
		return __( 'Product tabs', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-tabs';
	}
	protected function register_controls() {
		$this->section( __( 'Heading', 'rasta-core' ) );
		$this->ctrl( 'title', __( 'Title', 'rasta-core' ) );
		$this->ctrl( 'image', __( 'Icon image', 'rasta-core' ), Controls_Manager::MEDIA, array() );
		$this->end_controls_section();
		$this->section( __( 'Tabs', 'rasta-core' ) );
		$tab = new \Elementor\Repeater();
		$tab->add_control(
			'title',
			array(
				'label'       => __( 'Tab title', 'rasta-core' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);
		$this->query_controls( $tab );
		$this->add_control(
			'tabs_items',
			array(
				'label'       => __( 'Tabs', 'rasta-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $tab->get_controls(),
				'title_field' => '{{{ title }}}',
			)
		);
		$this->end_controls_section();
		$this->section( __( 'Layout', 'rasta-core' ) );
		$this->layout_controls();
		$this->end_controls_section();
		$this->section( __( 'Heading style', 'rasta-core' ), Controls_Manager::TAB_STYLE );
		$this->typo( 'tabs_heading_typography', __( 'Title', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-tabs__title' );
		$this->typo( 'tabs_title_typography', __( 'Tab titles', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-tabs__tab' );
		$this->color( 'tabs_title_color', __( 'Title colour', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-tabs__title' );
		$this->end_controls_section();
	}
	protected function render() {
		$s    = $this->get_settings_for_display();
		$tabs = array_values( array_filter( (array) ( isset( $s['tabs_items'] ) ? $s['tabs_items'] : array() ), 'is_array' ) );
		if ( ! $tabs ) {
			return;
		}
		$uid   = 'rasta-wd-tabs-' . $this->get_id();
		$named = array_filter(
			$tabs,
			function ( $t ) {
				return isset( $t['title'] ) && '' !== trim( (string) $t['title'] );
			}
		);
		echo '<div class="rasta-wd-tabs" data-rasta-wd-tabs><div class="rasta-wd-tabs__head">';
		$icon = rasta_wd_img( isset( $s['image'] ) ? $s['image'] : array(), 'thumbnail', array(), array( 'class' => 'rasta-wd-tabs__icon' ) );
		if ( ! empty( $s['title'] ) || $icon ) {
			echo '<h4 class="rasta-wd-tabs__title">' . $icon . esc_html( isset( $s['title'] ) ? $s['title'] : '' ) . '</h4>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( count( $named ) > 0 && count( $tabs ) > 1 ) {
			echo '<div class="rasta-wd-tabs__list" role="tablist">';
			foreach ( $tabs as $i => $t ) {
				printf(
					'<button type="button" role="tab" class="rasta-wd-tabs__tab" id="%1$s-t%2$d" aria-controls="%1$s-p%2$d" aria-selected="%3$s"%4$s>%5$s</button>',
					esc_attr( $uid ),
					(int) $i,
					0 === $i ? 'true' : 'false',
					0 === $i ? '' : ' tabindex="-1"',
					esc_html( isset( $t['title'] ) ? $t['title'] : '' )
				);
			}
			echo '</div>';
		}
		echo '</div>';
		foreach ( $tabs as $i => $t ) {
			$q = array_merge( $s, array_intersect_key( $t, array_flip( array( 'post_type', 'taxonomies', 'include', 'exclude', 'orderby', 'order', 'hide_out_of_stock', 'query_type' ) ) ) );
			printf( '<div class="rasta-wd-tabs__panel" role="tabpanel" id="%1$s-p%2$d"%3$s%4$s>', esc_attr( $uid ), (int) $i, count( $tabs ) > 1 ? ' aria-labelledby="' . esc_attr( $uid . '-t' . $i ) . '"' : '', 0 === $i ? '' : ' hidden' );
			echo rasta_wd_products_html( rasta_wd_product_ids( $q ), $s ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
			echo '</div>';
		}
		echo '</div>';
	}
}

class Rasta_WD_Categories extends Rasta_WD_Widget {
	public function get_name() {
		return 'wd_product_categories';
	}
	public function get_title() {
		return __( 'Product categories', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-product-categories';
	}
	protected function register_controls() {
		$this->section( __( 'Categories', 'rasta-core' ) );
		$this->ctrl( 'ids', __( 'Category IDs (empty = all)', 'rasta-core' ) );
		$this->ctrl( 'number', __( 'How many (0 = all)', 'rasta-core' ), Controls_Manager::NUMBER, 0 );
		$this->ctrl( 'hide_empty', __( 'Hide empty categories', 'rasta-core' ), Controls_Manager::SWITCHER, 'yes', array( 'return_value' => 'yes' ) );
		$this->ctrl(
			'style',
			__( 'Layout', 'rasta-core' ),
			Controls_Manager::SELECT,
			'grid',
			array(
				'options' => array(
					'grid'     => __( 'Grid', 'rasta-core' ),
					'carousel' => __( 'Carousel', 'rasta-core' ),
				),
			)
		);
		$this->add_responsive_control(
			'slides_per_view',
			array(
				'label' => __( 'Per row', 'rasta-core' ),
				'type'  => Controls_Manager::SLIDER,
				'range' => array( 'px' => array( 'min' => 1, 'max' => 10 ) ),
			)
		);
		$this->ctrl( 'img_size', __( 'Image size', 'rasta-core' ), Controls_Manager::SELECT, 'woocommerce_thumbnail', array( 'options' => rasta_wd_image_sizes() ) );
		$this->ctrl( 'img_size_custom', __( 'Custom size', 'rasta-core' ), Controls_Manager::IMAGE_DIMENSIONS, array(), array( 'condition' => array( 'img_size' => 'custom' ) ) );
		$this->end_controls_section();
		$this->section( __( 'Style', 'rasta-core' ), Controls_Manager::TAB_STYLE );
		$this->typo( 'title_typography', __( 'Name', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-cat__name' );
		$this->end_controls_section();
	}
	protected function render() {
		$s    = $this->get_settings_for_display();
		$args = array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => rasta_wd_on( isset( $s['hide_empty'] ) ? $s['hide_empty'] : 'yes' ),
			'orderby'    => ! empty( $s['orderby'] ) ? sanitize_key( $s['orderby'] ) : 'name',
			'order'      => ! empty( $s['order'] ) && 'DESC' === strtoupper( $s['order'] ) ? 'DESC' : 'ASC',
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		);
		$ids  = array_filter( array_map( 'absint', is_array( isset( $s['ids'] ) ? $s['ids'] : '' ) ? $s['ids'] : explode( ',', isset( $s['ids'] ) ? (string) $s['ids'] : '' ) ) );
		if ( $ids ) {
			$args['include'] = $ids;
			$args['orderby'] = 'include';
		}
		if ( ! empty( $s['number'] ) ) {
			$args['number'] = absint( $s['number'] );
		}
		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) || ! $terms ) {
			return;
		}
		$size   = isset( $s['img_size'] ) && $s['img_size'] ? $s['img_size'] : 'woocommerce_thumbnail';
		$custom = isset( $s['img_size_custom'] ) ? $s['img_size_custom'] : array();
		$items  = '';
		foreach ( $terms as $t ) {
			$thumb  = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
			$img    = $thumb ? rasta_wd_img( array( 'id' => $thumb ), $size, $custom, array( 'alt' => $t->name ) ) : '';
			$item   = '<a class="rasta-wd-cat" href="' . esc_url( get_term_link( $t ) ) . '">' . ( $img ? '<span class="rasta-wd-cat__img">' . $img . '</span>' : '' ) . '<span class="rasta-wd-cat__name">' . esc_html( $t->name ) . '</span></a>';
			$items .= 'carousel' === ( isset( $s['style'] ) ? $s['style'] : '' ) ? '<div class="rasta-wd-carousel__item">' . $item . '</div>' : $item;
		}
		$per = rasta_wd_num( isset( $s['slides_per_view'] ) ? $s['slides_per_view'] : '', 6 );
		$md  = rasta_wd_num( isset( $s['slides_per_view_tablet'] ) ? $s['slides_per_view_tablet'] : '', min( 4, $per ) );
		$sm  = rasta_wd_num( isset( $s['slides_per_view_mobile'] ) ? $s['slides_per_view_mobile'] : '', min( 3, $md ) );
		if ( 'carousel' === ( isset( $s['style'] ) ? $s['style'] : '' ) ) {
			echo rasta_wd_carousel( $items, $per, $md, $sm, $s, 'rasta-wd-cats' ); // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			echo '<div class="rasta-wd-cats rasta-wd-grid" style="' . esc_attr( '--rasta-wd-cols:' . $per . ';--rasta-wd-cols-md:' . $md . ';--rasta-wd-cols-sm:' . $sm ) . '">' . $items . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
}

class Rasta_WD_Archive_Products extends Rasta_WD_Widget {
	public function get_name() {
		return 'wd_archive_products';
	}
	public function get_title() {
		return __( 'Archive products', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-archive-posts';
	}
	protected function register_controls() {
		$this->section( __( 'Products', 'rasta-core' ) );
		$this->ctrl( 'products_columns', __( 'Columns', 'rasta-core' ), Controls_Manager::NUMBER, 4 );
		$this->ctrl( 'products_columns_tablet', __( 'Columns on tablets', 'rasta-core' ), Controls_Manager::NUMBER, 3 );
		$this->ctrl( 'products_columns_mobile', __( 'Columns on phones', 'rasta-core' ), Controls_Manager::NUMBER, 2 );
		$this->ctrl( 'img_size', __( 'Image size', 'rasta-core' ), Controls_Manager::SELECT, 'woocommerce_thumbnail', array( 'options' => rasta_wd_image_sizes() ) );
		$this->ctrl( 'img_size_custom', __( 'Custom size', 'rasta-core' ), Controls_Manager::IMAGE_DIMENSIONS, array(), array( 'condition' => array( 'img_size' => 'custom' ) ) );
		$this->ctrl( 'products_with_background', __( 'Card background', 'rasta-core' ), Controls_Manager::SWITCHER, '', array( 'return_value' => 'yes' ) );
		$this->ctrl( 'products_background', __( 'Background colour', 'rasta-core' ), Controls_Manager::COLOR, '' );
		$this->ctrl( 'products_shadow', __( 'Card shadow', 'rasta-core' ), Controls_Manager::SWITCHER, '', array( 'return_value' => 'yes' ) );
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		if ( ! function_exists( 'woocommerce_product_loop' ) ) {
			return;
		}
		if ( rasta_wd_editing() && ! ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) ) {
			$ids = wc_get_products(
				array(
					'limit'  => (int) rasta_wd_num( isset( $s['products_columns'] ) ? $s['products_columns'] : 4, 4 ) * 2,
					'status' => 'publish',
					'return' => 'ids',
				)
			);
		} elseif ( woocommerce_product_loop() ) {
			$ids = wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' );
		} else {
			do_action( 'woocommerce_no_products_found' );
			return;
		}
		$grid = array_merge(
			$s,
			array(
				'layout'         => 'grid',
				'columns'        => isset( $s['products_columns'] ) ? $s['products_columns'] : 4,
				'columns_tablet' => isset( $s['products_columns_tablet'] ) ? $s['products_columns_tablet'] : 3,
				'columns_mobile' => isset( $s['products_columns_mobile'] ) ? $s['products_columns_mobile'] : 2,
			)
		);
		echo rasta_wd_products_html( $ids, $grid ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
		if ( ! rasta_wd_editing() ) {
			woocommerce_pagination();
		}
	}
}

/* ---------- Shop page parts ---------- */

class Rasta_WD_Breadcrumb extends Rasta_WD_Part {
	public function get_name() {
		return 'wd_wc_breadcrumb';
	}
	public function get_title() {
		return __( 'Breadcrumbs', 'rasta-core' );
	}
	protected function part() {
		return function_exists( 'rasta_part' ) ? rasta_part( 'breadcrumb' ) : '';
	}
}

class Rasta_WD_Notices extends Rasta_WD_Part {
	public function get_name() {
		return 'wd_wc_notices';
	}
	public function get_title() {
		return __( 'Store notices', 'rasta-core' );
	}
	protected function part() {
		ob_start();
		echo '<div class="woocommerce-notices-wrapper">';
		if ( function_exists( 'wc_print_notices' ) && ! rasta_wd_editing() ) {
			wc_print_notices();
		}
		echo '</div>';
		return ob_get_clean();
	}
}

class Rasta_WD_Per_Page extends Rasta_WD_Part {
	public function get_name() {
		return 'wd_shop_archive_per_page';
	}
	public function get_title() {
		return __( 'Products per page', 'rasta-core' );
	}
	protected function part() {
		$opts = array_filter( array_map( 'absint', explode( ',', (string) $this->get_settings_for_display( 'per_page_options' ) ) ) );
		$opts = $opts ? $opts : array( 9, 12, 18, 24 );
		$now  = isset( $_GET['per_page'] ) ? absint( $_GET['per_page'] ) : (int) get_query_var( 'posts_per_page' ); // phpcs:ignore WordPress.Security.NonceVerification
		$out  = '<div class="rasta-wd-perpage"><span>' . esc_html__( 'Show:', 'rasta-core' ) . '</span>';
		foreach ( $opts as $n ) {
			$out .= '<a href="' . esc_url( add_query_arg( 'per_page', $n, remove_query_arg( 'paged' ) ) ) . '"' . ( $n === $now ? ' aria-current="true"' : '' ) . ' rel="nofollow">' . esc_html( number_format_i18n( $n ) ) . '</a>';
		}
		return $out . '</div>';
	}
}

class Rasta_WD_View extends Rasta_WD_Part {
	public function get_name() {
		return 'wd_shop_archive_view';
	}
	public function get_title() {
		return __( 'Grid / list switch', 'rasta-core' );
	}
	protected function part() {
		return ''; // Rasta's archive cards have one view; kept so saved layouts load without errors.
	}
}

class Rasta_WD_Orderby extends Rasta_WD_Part {
	public function get_name() {
		return 'wd_shop_archive_orderby';
	}
	public function get_title() {
		return __( 'Sorting', 'rasta-core' );
	}
	protected function part() {
		if ( ! function_exists( 'woocommerce_catalog_ordering' ) || rasta_wd_editing() ) {
			return '';
		}
		ob_start();
		woocommerce_catalog_ordering();
		return ob_get_clean();
	}
}

/* ---------- Single product parts ---------- */

abstract class Rasta_WD_Product_Part extends Rasta_WD_Part {
	public function get_keywords() {
		return array( 'woodmart', 'rasta', 'needs-product' );
	}
}

class Rasta_WD_SP_Gallery extends Rasta_WD_Product_Part {
	public function get_name() {
		return 'wd_single_product_gallery';
	}
	public function get_title() {
		return __( 'Product gallery', 'rasta-core' );
	}
	protected function part() {
		return '<div class="rasta-wd-gallery">' . $this->capture( 'woocommerce_show_product_images' ) . '</div>';
	}
}

class Rasta_WD_SP_Title extends Rasta_WD_Product_Part {
	public function get_name() {
		return 'wd_single_product_title';
	}
	public function get_title() {
		return __( 'Product title', 'rasta-core' );
	}
	protected function register_controls() {
		parent::register_controls();
		$this->section( __( 'Style', 'rasta-core' ), Controls_Manager::TAB_STYLE );
		$this->typo( 'typography', __( 'Typography', 'rasta-core' ), '{{WRAPPER}} .product_title' );
		$this->color( 'text_color', __( 'Colour', 'rasta-core' ), '{{WRAPPER}} .product_title' );
		$this->end_controls_section();
	}
	protected function part() {
		$align = (string) $this->get_settings_for_display( 'text_alignment' );
		return '<div class="rasta-wd-sp-title' . ( $align ? ' rasta-wd-align--' . esc_attr( sanitize_html_class( $align ) ) : '' ) . '">' . $this->capture( 'woocommerce_template_single_title' ) . '</div>';
	}
}

class Rasta_WD_SP_Price extends Rasta_WD_Product_Part {
	public function get_name() {
		return 'wd_single_product_price';
	}
	public function get_title() {
		return __( 'Product price', 'rasta-core' );
	}
	protected function register_controls() {
		parent::register_controls();
		$this->section( __( 'Style', 'rasta-core' ), Controls_Manager::TAB_STYLE );
		$this->typo( 'main_price_typography', __( 'Price', 'rasta-core' ), '{{WRAPPER}} .price' );
		$this->color( 'main_price_text_color', __( 'Price colour', 'rasta-core' ), '{{WRAPPER}} .price' );
		$this->typo( 'old_price_typography', __( 'Old price', 'rasta-core' ), '{{WRAPPER}} .price del' );
		$this->color( 'old_price_text_color', __( 'Old price colour', 'rasta-core' ), '{{WRAPPER}} .price del' );
		$this->typo( 'suffix_typography', __( 'Suffix', 'rasta-core' ), '{{WRAPPER}} .woocommerce-price-suffix' );
		$this->color( 'suffix_text_color', __( 'Suffix colour', 'rasta-core' ), '{{WRAPPER}} .woocommerce-price-suffix' );
		$this->end_controls_section();
	}
	protected function part() {
		return '<div class="rasta-wd-sp-price">' . $this->capture( 'woocommerce_template_single_price' ) . '</div>';
	}
}

class Rasta_WD_SP_Add_To_Cart extends Rasta_WD_Product_Part {
	public function get_name() {
		return 'wd_single_product_add_to_cart';
	}
	public function get_title() {
		return __( 'Add to cart', 'rasta-core' );
	}
	protected function part() {
		$s   = $this->get_settings_for_display();
		$cls = 'rasta-wd-atc' . ( isset( $s['button_design'] ) && 'full' === $s['button_design'] ? ' rasta-wd-atc--full' : '' ) . ( ! empty( $s['alignment'] ) ? ' rasta-wd-align--' . sanitize_html_class( $s['alignment'] ) : '' );
		return '<div class="' . esc_attr( $cls ) . '">' . $this->capture( 'woocommerce_template_single_add_to_cart' ) . '</div>';
	}
}

class Rasta_WD_SP_Meta extends Rasta_WD_Product_Part {
	public function get_name() {
		return 'wd_single_product_meta';
	}
	public function get_title() {
		return __( 'Product meta', 'rasta-core' );
	}
	protected function part() {
		$s    = $this->get_settings_for_display();
		$show = function ( $k ) use ( $s ) {
			return ! isset( $s[ $k ] ) || rasta_wd_on( $s[ $k ] );
		};
		return $this->capture(
			function ( $product ) use ( $show, $s ) {
				if ( ! $product ) {
					return;
				}
				$id = $product->get_id();
				echo '<div class="product_meta rasta-wd-meta' . ( ! empty( $s['alignment'] ) ? ' rasta-wd-align--' . esc_attr( sanitize_html_class( $s['alignment'] ) ) : '' ) . '">';
				do_action( 'woocommerce_product_meta_start' );
				if ( $show( 'show_sku' ) && wc_product_sku_enabled() && $product->get_sku() ) {
					echo '<span class="sku_wrapper">' . esc_html__( 'SKU:', 'woocommerce' ) . ' <span class="sku">' . esc_html( $product->get_sku() ) . '</span></span>'; // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WooCommerce's own label.
				}
				echo wc_get_product_category_list( $id, ', ', '<span class="posted_in">' . _n( 'Category:', 'Categories:', count( $product->get_category_ids() ), 'woocommerce' ) . ' ', '</span>' ); // phpcs:ignore WordPress.Security.EscapeOutput, WordPress.WP.I18n.TextDomainMismatch
				if ( $show( 'show_tags' ) ) {
					echo wc_get_product_tag_list( $id, ', ', '<span class="tagged_as">' . _n( 'Tag:', 'Tags:', count( $product->get_tag_ids() ), 'woocommerce' ) . ' ', '</span>' ); // phpcs:ignore WordPress.Security.EscapeOutput, WordPress.WP.I18n.TextDomainMismatch
				}
				// WooCommerce Brands prints the brand on woocommerce_product_meta_end: honour the widget's choice.
				$brand_cbs = array();
				if ( $show( 'show_brand' ) ) {
					if ( taxonomy_exists( 'product_brand' ) && ! class_exists( 'WC_Brands' ) ) {
						echo get_the_term_list( $id, 'product_brand', '<span class="rasta-brand">', ', ', '</span>' ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
				} elseif ( isset( $GLOBALS['wp_filter']['woocommerce_product_meta_end'] ) ) {
					foreach ( $GLOBALS['wp_filter']['woocommerce_product_meta_end']->callbacks as $prio => $cbs ) {
						foreach ( $cbs as $cb ) {
							if ( is_array( $cb['function'] ) && is_object( $cb['function'][0] ) && 0 === stripos( get_class( $cb['function'][0] ), 'WC_Brands' ) ) {
								$brand_cbs[] = array( $cb['function'], $prio );
								remove_action( 'woocommerce_product_meta_end', $cb['function'], $prio );
							}
						}
					}
				}
				do_action( 'woocommerce_product_meta_end' );
				foreach ( $brand_cbs as $cb ) {
					add_action( 'woocommerce_product_meta_end', $cb[0], $cb[1] );
				}
				echo '</div>';
			}
		);
	}
}

class Rasta_WD_SP_Content extends Rasta_WD_Product_Part {
	public function get_name() {
		return 'wd_single_product_content';
	}
	public function get_title() {
		return __( 'Product description', 'rasta-core' );
	}
	protected function part() {
		return $this->capture(
			function ( $product ) {
				if ( $product ) {
					// Not the_content: inside an Elementor layout that filter prints the layout instead.
					echo '<div class="rasta-wd-description">' . wc_format_content( wp_kses_post( $product->get_description() ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
			}
		);
	}
}

class Rasta_WD_SP_Info_Table extends Rasta_WD_Product_Part {
	public function get_name() {
		return 'wd_single_product_additional_info_table';
	}
	public function get_title() {
		return __( 'Product details table', 'rasta-core' );
	}
	protected function register_controls() {
		$this->section( __( 'Table', 'rasta-core' ) );
		$this->ctrl( 'title', __( 'Title', 'rasta-core' ) );
		$this->ctrl( 'image', __( 'Title icon', 'rasta-core' ), Controls_Manager::MEDIA, array() );
		$this->ctrl(
			'data_source_type',
			__( 'Rows', 'rasta-core' ),
			Controls_Manager::SELECT,
			'all',
			array(
				'options' => array(
					'all'     => __( 'All', 'rasta-core' ),
					'include' => __( 'Only these', 'rasta-core' ),
					'exclude' => __( 'All except these', 'rasta-core' ),
				),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label' => __( 'Columns', 'rasta-core' ),
				'type'  => Controls_Manager::SLIDER,
				'range' => array( 'px' => array( 'min' => 1, 'max' => 4 ) ),
			)
		);
		$this->end_controls_section();
		$this->section( __( 'Style', 'rasta-core' ), Controls_Manager::TAB_STYLE );
		$this->typo( 'title_typography', __( 'Title', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-info__title' );
		$this->color( 'title_color', __( 'Title colour', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-info__title' );
		$this->typo( 'attr_name_typography', __( 'Names', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-info dt' );
		$this->color( 'attr_name_color', __( 'Names colour', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-info dt' );
		$this->typo( 'attr_term_typography', __( 'Values', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-info dd' );
		$this->color( 'attr_term_color', __( 'Values colour', 'rasta-core' ), '{{WRAPPER}} .rasta-wd-info dd' );
		$this->end_controls_section();
	}
	protected function part() {
		$s = $this->get_settings_for_display();
		return $this->capture(
			function ( $product ) use ( $s ) {
				if ( ! $product ) {
					return;
				}
				$rows = array();
				if ( $product->has_weight() && wc_product_weight_enabled() ) {
					$rows['weight'] = array( __( 'Weight', 'woocommerce' ), wc_format_weight( $product->get_weight() ) ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				}
				if ( $product->has_dimensions() && wc_product_dimensions_enabled() ) {
					$rows['dimensions'] = array( __( 'Dimensions', 'woocommerce' ), wc_format_dimensions( $product->get_dimensions( false ) ) ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				}
				foreach ( $product->get_attributes() as $key => $attr ) {
					if ( ! $attr->get_visible() ) {
						continue;
					}
					$values = $attr->is_taxonomy() ? wc_get_product_terms( $product->get_id(), $attr->get_name(), array( 'fields' => 'names' ) ) : $attr->get_options();
					if ( $values ) {
						$rows[ $attr->get_name() ] = array( wc_attribute_label( $attr->get_name(), $product ), implode( '، ', array_map( 'esc_html', $values ) ) );
					}
				}
				$mode = isset( $s['data_source_type'] ) ? $s['data_source_type'] : 'all';
				$list = 'include' === $mode ? (array) ( isset( $s['include'] ) ? $s['include'] : array() ) : ( 'exclude' === $mode ? (array) ( isset( $s['exclude'] ) ? $s['exclude'] : array() ) : array() );
				if ( 'include' === $mode && $list ) {
					$rows = array_intersect_key( $rows, array_flip( $list ) );
				} elseif ( 'exclude' === $mode && $list ) {
					$rows = array_diff_key( $rows, array_flip( $list ) );
				}
				if ( ! $rows ) {
					return;
				}
				$cols = max( 1, (int) rasta_wd_num( isset( $s['columns'] ) ? $s['columns'] : 1, 1 ) );
				echo '<div class="rasta-wd-info">';
				if ( ! empty( $s['title'] ) ) {
					echo '<h4 class="rasta-wd-info__title">' . rasta_wd_img( isset( $s['image'] ) ? $s['image'] : array(), 'thumbnail', array( 'width' => 24 ), array( 'class' => 'rasta-wd-info__icon' ) ) . esc_html( $s['title'] ) . '</h4>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				echo '<dl style="--rasta-wd-cols:' . (int) $cols . '">';
				// WooCommerce's class names: its variation script updates weight and dimensions on choice.
				foreach ( $rows as $key => $row ) {
					$item = in_array( $key, array( 'weight', 'dimensions' ), true ) ? $key : 'attribute_' . sanitize_title( $key );
					echo '<div class="woocommerce-product-attributes-item woocommerce-product-attributes-item--' . esc_attr( $item ) . '"><dt>' . esc_html( $row[0] ) . '</dt><dd class="woocommerce-product-attributes-item__value">' . wp_kses_post( $row[1] ) . '</dd></div>';
				}
				echo '</dl></div>';
			}
		);
	}
}

/* ---------- Cart & checkout parts ---------- */

class Rasta_WD_Cart_Table extends Rasta_WD_Part {
	public function get_name() {
		return 'wd_cart_table';
	}
	public function get_title() {
		return __( 'Cart table', 'rasta-core' );
	}
	protected function part() {
		if ( ! WC()->cart || rasta_wd_editing() ) {
			return '';
		}
		ob_start();
		if ( WC()->cart->is_empty() ) {
			wc_get_template( 'cart/cart-empty.php' );
			return ob_get_clean();
		}
		// cart.php prints the totals and cross-sells too; those are separate widgets here.
		$removed = array();
		foreach ( array( 'woocommerce_cross_sell_display' => 10, 'woocommerce_cart_totals' => 10 ) as $fn => $prio ) {
			if ( remove_action( 'woocommerce_cart_collaterals', $fn, $prio ) ) {
				$removed[ $fn ] = $prio;
			}
		}
		wc_get_template( 'cart/cart.php' );
		foreach ( $removed as $fn => $prio ) {
			add_action( 'woocommerce_cart_collaterals', $fn, $prio );
		}
		return ob_get_clean();
	}
}

class Rasta_WD_Cart_Totals extends Rasta_WD_Part {
	public function get_name() {
		return 'wd_cart_totals';
	}
	public function get_title() {
		return __( 'Cart totals', 'rasta-core' );
	}
	protected function part() {
		if ( ! WC()->cart || WC()->cart->is_empty() || rasta_wd_editing() ) {
			return '';
		}
		ob_start();
		echo '<div class="cart-collaterals rasta-wd-cart-totals' . ( 'full-width' === $this->get_settings_for_display( 'button_alignment' ) ? ' rasta-wd-btn-full' : '' ) . '">';
		woocommerce_cart_totals();
		echo '</div>';
		return ob_get_clean();
	}
}

class Rasta_WD_Checkout_Billing extends Rasta_WD_Part {
	public function get_name() {
		return 'wd_checkout_billing_details_form';
	}
	public function get_title() {
		return __( 'Checkout: billing details', 'rasta-core' );
	}
	protected function part() {
		if ( ! WC()->checkout() || rasta_wd_editing() ) {
			return '';
		}
		ob_start();
		echo '<div class="rasta-wd-billing" id="customer_details">';
		WC()->checkout()->checkout_form_billing();
		echo '</div>';
		return ob_get_clean();
	}
}

class Rasta_WD_Checkout_Shipping extends Rasta_WD_Part {
	public function get_name() {
		return 'wd_checkout_shipping_details_from';
	}
	public function get_title() {
		return __( 'Checkout: shipping details', 'rasta-core' );
	}
	protected function part() {
		if ( ! WC()->checkout() || rasta_wd_editing() ) {
			return '';
		}
		ob_start();
		echo '<div class="rasta-wd-shipping">';
		WC()->checkout()->checkout_form_shipping();
		echo '</div>';
		return ob_get_clean();
	}
}

class Rasta_WD_Checkout_Review extends Rasta_WD_Part {
	public function get_name() {
		return 'wd_checkout_order_review';
	}
	public function get_title() {
		return __( 'Checkout: your order', 'rasta-core' );
	}
	protected function part() {
		if ( ! function_exists( 'woocommerce_order_review' ) || rasta_wd_editing() ) {
			return '';
		}
		ob_start();
		echo '<h3 id="order_review_heading">' . esc_html__( 'Your order', 'woocommerce' ) . '</h3><div id="order_review" class="woocommerce-checkout-review-order">'; // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
		woocommerce_order_review();
		echo '</div>';
		return ob_get_clean();
	}
}

class Rasta_WD_Checkout_Payment extends Rasta_WD_Part {
	public function get_name() {
		return 'wd_checkout_payment_methods';
	}
	public function get_title() {
		return __( 'Checkout: payment', 'rasta-core' );
	}
	protected function part() {
		if ( ! function_exists( 'woocommerce_checkout_payment' ) || rasta_wd_editing() ) {
			return '';
		}
		ob_start();
		echo '<div class="rasta-wd-payment' . ( 'full-width' === $this->get_settings_for_display( 'button_alignment' ) ? ' rasta-wd-btn-full' : '' ) . '">';
		woocommerce_checkout_payment();
		echo '</div>';
		return ob_get_clean();
	}
}
