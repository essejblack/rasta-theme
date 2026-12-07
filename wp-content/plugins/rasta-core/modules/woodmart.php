<?php
/**
 * Content made with WoodMart — for shops that switch from the WoodMart theme to Rasta.
 *
 * WoodMart keeps a shop's design in its own data: Elementor widgets named wd_*, HTML blocks (cms_block),
 * layouts with display conditions (woodmart_layout), slides (woodmart_slide in woodmart_slider), mega-menu
 * fields on menu items and its header builder. Without WoodMart that content shows as empty boxes.
 * This module reads the same data and draws it with Rasta, so the pages keep working unchanged:
 *
 * - Elementor widgets with WoodMart's names and settings (includes/woodmart-widgets.php).
 * - HTML blocks, layouts and slides as Rasta layouts: [rasta_block id], header/footer blocks, mega menus and
 *   the single product, shop, cart and checkout templates follow WoodMart's layout conditions.
 * - Rasta → Switch from WoodMart copies the header, footer, menus, logo, colours, sidebars and custom CSS
 *   into Rasta's own settings once (nothing is copied without that click).
 *
 * Only stored data is read: no WoodMart code is used. Nothing here runs while WoodMart is the active theme.
 */

defined( 'ABSPATH' ) || exit;

// Needs the Layouts module (it renders blocks and layouts); it loads earlier in the module list.
if ( 'woodmart' === get_template() || ! function_exists( 'rasta_layout_html' ) ) {
	return;
}

require_once RASTA_CORE_DIR . 'includes/woodmart-import.php';

/** WoodMart content types Rasta renders as layouts/blocks. */
/** Asset version that changes with the file, so CDNs and browsers never keep an old copy. */
function rasta_wd_asset_ver( $file ) {
	$t = @filemtime( RASTA_CORE_DIR . 'assets/' . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	return RASTA_CORE_VERSION . ( $t ? '.' . $t : '' );
}

function rasta_wd_types() {
	return array( 'cms_block', 'woodmart_layout', 'woodmart_slide' );
}

/** WoodMart's saved theme settings (left in the database after the switch). */
function rasta_wd_opt( $key, $default = '' ) {
	static $opts = null;
	if ( null === $opts ) {
		$opts = get_option( 'xts-woodmart-options', array() );
		$opts = is_array( $opts ) ? $opts : array();
	}
	return isset( $opts[ $key ] ) ? $opts[ $key ] : $default;
}

/* ---------- Content types ---------- */

add_action(
	'init',
	function () {
		$common = array(
			// Publicly queryable only so Elementor's preview works; visitors are redirected away below.
			'public'              => true,
			'exclude_from_search' => true,
			'show_in_nav_menus'   => false,
			'show_in_menu'        => 'rasta',
			'show_in_rest'        => true,
			'has_archive'         => false,
			'rewrite'             => false,
			'supports'            => array( 'title', 'editor', 'elementor', 'page-attributes' ),
		);
		$types  = array(
			'cms_block'       => array( __( 'WoodMart HTML blocks', 'rasta-core' ), __( 'HTML block', 'rasta-core' ) ),
			'woodmart_layout' => array( __( 'WoodMart layouts', 'rasta-core' ), __( 'Layout', 'rasta-core' ) ),
			'woodmart_slide'  => array( __( 'WoodMart slides', 'rasta-core' ), __( 'Slide', 'rasta-core' ) ),
		);
		foreach ( $types as $type => $labels ) {
			if ( ! post_type_exists( $type ) ) {
				register_post_type(
					$type,
					$common + array(
						'labels' => array(
							'name'          => $labels[0],
							'singular_name' => $labels[1],
							'menu_name'     => $labels[0],
						),
					)
				);
			}
		}
		if ( ! taxonomy_exists( 'woodmart_slider' ) ) {
			register_taxonomy(
				'woodmart_slider',
				'woodmart_slide',
				array(
					'labels'            => array(
						'name'          => __( 'WoodMart sliders', 'rasta-core' ),
						'singular_name' => __( 'Slider', 'rasta-core' ),
					),
					'public'            => false,
					'show_ui'           => true,
					'show_admin_column' => true,
					'show_in_rest'      => true,
					'hierarchical'      => true,
					'rewrite'           => false,
				)
			);
		}
	},
	5
);

foreach ( array( 'option_elementor_cpt_support', 'default_option_elementor_cpt_support' ) as $rasta_hook ) {
	add_filter(
		$rasta_hook,
		function ( $types ) {
			$types = is_array( $types ) ? $types : array( 'page', 'post' );
			return array_values( array_unique( array_merge( $types, rasta_wd_types() ) ) );
		}
	);
}

add_action(
	'template_redirect',
	function () {
		if ( is_singular( rasta_wd_types() ) && ! current_user_can( 'edit_posts' ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
	}
);

add_filter(
	'template_include',
	function ( $template ) {
		return is_singular( rasta_wd_types() ) ? RASTA_CORE_DIR . 'templates/layout-canvas.php' : $template;
	},
	100
);

// WoodMart blocks render wherever a Rasta block can (header, footer, mega menu, [rasta_block]).
add_filter(
	'rasta_layout_post_types',
	function ( $types ) {
		return array_merge( $types, rasta_wd_types() );
	}
);

// HTML blocks in "pick a block" lists.
add_filter(
	'rasta_layouts',
	function ( $list, $type ) {
		if ( 'block' !== $type ) {
			return $list;
		}
		$posts = get_posts(
			array(
				'post_type'   => 'cms_block',
				'numberposts' => 100,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);
		foreach ( $posts as $p ) {
			/* translators: %s: HTML block title */
			$list[ $p->ID ] = sprintf( __( '%s (WoodMart)', 'rasta-core' ), $p->post_title );
		}
		return $list;
	},
	10,
	2
);

// WoodMart's shortcode for HTML blocks, used inside text and menus.
if ( ! shortcode_exists( 'html_block' ) ) {
	add_shortcode(
		'html_block',
		function ( $atts ) {
			$atts = shortcode_atts( array( 'id' => 0 ), $atts );
			return function_exists( 'rasta_layout_html' ) ? rasta_layout_html( absint( $atts['id'] ) ) : '';
		}
	);
}

/* ---------- Layouts: WoodMart layout types and conditions ---------- */

/** WoodMart layout type => Rasta layout type. */
function rasta_wd_layout_map() {
	return array(
		'single_product'           => 'product',
		'shop_archive'             => 'product_archive',
		'cart'                     => 'cart',
		'empty_cart'               => 'empty_cart',
		'checkout_form'            => 'checkout',
		'checkout_content'         => 'checkout',
		'thank_you_page'           => 'thankyou',
		'my_account_page'          => 'account',
		'my_account_auth'          => 'login',
		'my_account_lost_password' => 'lost_password',
		'single_post'              => 'post',
		'blog_archive'             => 'blog',
	);
}

/**
 * Does one WoodMart condition match? Unknown condition types never match.
 */
function rasta_wd_condition_matches( $c, $object_id ) {
	$type  = isset( $c['condition_type'] ) ? $c['condition_type'] : '';
	$query = isset( $c['condition_query'] ) ? $c['condition_query'] : '';
	$ids   = array_filter( array_map( 'intval', is_array( $query ) ? $query : explode( ',', (string) $query ) ) );
	switch ( $type ) {
		case 'all':
		case 'cart':
		case 'empty_cart':
		case 'checkout_form':
		case 'checkout_content':
		case 'thank_you_page':
		case 'my_account_page':
		case 'my_account_auth':
		case 'my_account_lost_password':
			return true;
		case 'product':
		case 'post_id':
			return $object_id && in_array( (int) $object_id, $ids, true );
		case 'product_cat':
		case 'product_tag':
			if ( $object_id ) {
				return $ids && has_term( $ids, $type, $object_id );
			}
			return $ids && is_tax( $type, $ids );
		case 'product_cat_children':
			if ( ! $ids ) {
				return false;
			}
			$all = $ids;
			foreach ( $ids as $id ) {
				$all = array_merge( $all, get_term_children( $id, 'product_cat' ) );
			}
			$all = array_map( 'intval', array_filter( $all, 'is_numeric' ) );
			return $object_id ? has_term( $all, 'product_cat', $object_id ) : is_tax( 'product_cat', $all );
		case 'product_type':
			$p = $object_id && function_exists( 'wc_get_product' ) ? wc_get_product( $object_id ) : null;
			return $p && in_array( $p->get_type(), array_map( 'strval', (array) $query ), true );
		case 'shop_page':
			return function_exists( 'is_shop' ) && is_shop();
		case 'product_search':
			return is_search();
	}
	return false;
}

/**
 * WoodMart layout for a Rasta layout type (0 if none). Specific conditions beat "all"; any matching
 * exclude removes the layout.
 */
function rasta_wd_layout_for( $type, $object_id ) {
	$wd_types = array_keys( rasta_wd_layout_map(), $type, true );
	if ( ! $wd_types ) {
		return 0;
	}
	$posts = get_posts(
		array(
			'post_type'   => 'woodmart_layout',
			'numberposts' => 50,
			'orderby'     => 'modified',
			'order'       => 'DESC',
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'     => 'wd_layout_type',
					'value'   => $wd_types,
					'compare' => 'IN',
				),
			),
		)
	);
	$best  = 0;
	$score = 0;
	foreach ( $posts as $p ) {
		$s = 0;
		foreach ( (array) get_post_meta( $p->ID, 'wd_layout_conditions', true ) as $c ) {
			if ( ! is_array( $c ) || ! rasta_wd_condition_matches( $c, $object_id ) ) {
				continue;
			}
			if ( isset( $c['condition_comparison'] ) && 'exclude' === $c['condition_comparison'] ) {
				$s = 0;
				break;
			}
			$s = max( $s, in_array( $c['condition_type'], array( 'all', 'cart', 'checkout_form', 'checkout_content' ), true ) ? 1 : 2 );
		}
		if ( $s > $score ) {
			$best  = $p->ID;
			$score = $s;
		}
	}
	return $best;
}

// A Rasta layout always wins; WoodMart's applies where Rasta has none.
add_filter(
	'rasta_layout_for',
	function ( $id, $type, $object_id ) {
		return $id ? $id : rasta_wd_layout_for( $type, $object_id );
	},
	10,
	3
);

// WoodMart's checkout layout holds only the form parts; WooCommerce needs them inside the checkout form.
add_filter(
	'rasta_layout_html',
	function ( $html, $id ) {
		if ( 'woodmart_layout' !== get_post_type( $id ) || 'checkout_form' !== get_post_meta( $id, 'wd_layout_type', true ) || ! function_exists( 'WC' ) || ! WC()->checkout() ) {
			return $html;
		}
		$checkout = WC()->checkout();
		ob_start();
		echo '<div class="woocommerce">';
		do_action( 'woocommerce_before_checkout_form', $checkout );
		if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
			echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WooCommerce's own message.
		} else {
			echo '<form name="checkout" method="post" class="checkout woocommerce-checkout rasta-wd-checkout" action="' . esc_url( wc_get_checkout_url() ) . '" enctype="multipart/form-data">' . $html . '</form>'; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered layout.
		}
		do_action( 'woocommerce_after_checkout_form', $checkout );
		echo '</div>';
		return ob_get_clean();
	},
	10,
	2
);

/* ---------- Mega menu: WoodMart's menu-item fields ---------- */

add_filter(
	'rasta_mega',
	function ( $m, $item_id ) {
		if ( ! $m['block'] ) {
			$design = get_post_meta( $item_id, '_menu_item_design', true );
			$block  = absint( get_post_meta( $item_id, '_menu_item_block', true ) );
			if ( $block && $design && 'default' !== $design ) {
				$m['block'] = $block;
				$m['width'] = 'full-width' === $design ? 'full' : 'large';
			}
		}
		if ( ! $m['badge'] ) {
			$m['badge'] = (string) get_post_meta( $item_id, '_menu_item_label-text', true );
		}
		if ( ! $m['icon'] ) {
			$icon = get_post_meta( $item_id, '_menu_item_image', true );
			$icon = is_array( $icon ) && ! empty( $icon['url'] ) ? $icon['url'] : ( is_numeric( $icon ) ? wp_get_attachment_image_url( (int) $icon, 'thumbnail' ) : '' );
			$m['icon'] = $icon ? $icon : '';
		}
		return $m;
	},
	10,
	2
);

/* ---------- Sidebars WoodMart's widgets point at ---------- */

/** WoodMart widget area id => Rasta's. */
function rasta_wd_sidebar_map() {
	return array(
		'sidebar-shop'           => 'shop',
		'sidebar-product-single' => 'shop',
		'filters-area'           => 'shop',
		'sidebar-1'              => 'sidebar-1',
	);
}

/* ---------- Slider ---------- */

/**
 * A WoodMart slider (woodmart_slider term, by slug or id): each slide is drawn from its own Elementor content.
 * Uses Rasta's slider script (arrows, dots, autoplay).
 */
function rasta_wd_slider_html( $slider ) {
	$term = is_numeric( $slider ) ? get_term( (int) $slider, 'woodmart_slider' ) : get_term_by( 'slug', sanitize_title( $slider ), 'woodmart_slider' );
	if ( ! $term || is_wp_error( $term ) ) {
		return '';
	}
	$slides = get_posts(
		array(
			'post_type'   => 'woodmart_slide',
			'numberposts' => 20,
			'orderby'     => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
			'tax_query'   => array( array( 'taxonomy' => 'woodmart_slider', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	if ( ! $slides ) {
		return '';
	}
	$meta  = function ( $key, $def = '' ) use ( $term ) {
		$v = get_term_meta( $term->term_id, $key, true );
		return '' === $v ? $def : $v;
	};
	$h     = array(
		absint( $meta( 'height', 500 ) ),
		absint( $meta( 'height_tablet', $meta( 'height', 500 ) ) ),
		absint( $meta( 'height_mobile', $meta( 'height', 500 ) ) ),
	);
	$speed = absint( $meta( 'autoplay_speed', 0 ) );
	$auto  = 'on' === $meta( 'autoplay', 'on' ) || $speed ? max( 2, round( ( $speed ? $speed : 9000 ) / 1000 ) ) : 0;
	$style = '--rasta-wd-slide-h:' . $h[0] . 'px;--rasta-wd-slide-h-md:' . $h[1] . 'px;--rasta-wd-slide-h-sm:' . $h[2] . 'px';
	$out   = '<div class="rasta-slider rasta-wd-slider" data-rasta-slider data-autoplay="' . esc_attr( count( $slides ) > 1 ? $auto : 0 ) . '" style="' . esc_attr( $style ) . '" role="region" aria-roledescription="carousel" aria-label="' . esc_attr( $term->name ) . '"><div class="rasta-slider__track">';
	foreach ( $slides as $slide ) {
		$m     = function ( $key, $def = '' ) use ( $slide ) {
			$v = get_post_meta( $slide->ID, $key, true );
			return '' === $v ? $def : $v;
		};
		$bg    = '';
		$color = rasta_wd_color( $m( 'bg_color' ) );
		if ( $color ) {
			$bg .= 'background-color:' . $color . ';';
		}
		$img = $m( 'bg_image_desktop', $m( 'bg_image' ) );
		$img = is_array( $img ) ? ( isset( $img['url'] ) ? $img['url'] : '' ) : ( is_numeric( $img ) ? wp_get_attachment_image_url( (int) $img, 'full' ) : $img );
		if ( $img ) {
			$bg .= 'background-image:url(' . esc_url_raw( $img ) . ');background-size:' . sanitize_text_field( $m( 'bg_image_size_desktop', 'cover' ) ) . ';background-position:' . sanitize_text_field( $m( 'bg_image_position_desktop', 'center center' ) ) . ';';
		}
		$cls  = 'rasta-slide rasta-wd-slide rasta-wd-slide--v-' . sanitize_html_class( $m( 'vertical_align', 'middle' ) ) . ' rasta-wd-slide--h-' . sanitize_html_class( $m( 'horizontal_align', 'left' ) );
		$cls .= 'on' === $m( 'content_full_width' ) ? ' rasta-wd-slide--full' : '';
		$cls .= 'on' === $m( 'content_without_padding' ) ? ' rasta-wd-slide--flush' : '';
		$body = rasta_layout_html( $slide->ID );
		// A slide built in Elementor is as tall as its content (as with WoodMart's Elementor widget);
		// the slider's saved height is used for slides with only a background.
		$cls .= '' === trim( wp_strip_all_tags( preg_replace( '#<style[^>]*>.*?</style>#s', '', $body ), true ) ) && false === strpos( $body, '<img' ) && false === strpos( $body, 'background' ) ? ' rasta-wd-slide--sized' : '';
		$out .= '<div class="' . esc_attr( $cls ) . '" role="group" aria-roledescription="slide"' . ( $bg ? ' style="' . esc_attr( $bg ) . '"' : '' ) . '><div class="rasta-wd-slide__content">' . $body . '</div></div>';
	}
	$out .= '</div>';
	if ( count( $slides ) > 1 ) {
		if ( '0' !== (string) $meta( 'arrows_style', '1' ) ) {
			$out .= '<button type="button" class="rasta-slider__arrow rasta-slider__arrow--prev" data-dir="-1" aria-label="' . esc_attr__( 'Previous slide', 'rasta-core' ) . '">‹</button><button type="button" class="rasta-slider__arrow rasta-slider__arrow--next" data-dir="1" aria-label="' . esc_attr__( 'Next slide', 'rasta-core' ) . '">›</button>';
		}
		if ( '0' !== (string) $meta( 'pagination_style', '1' ) ) {
			$out .= '<div class="rasta-slider__dots">';
			foreach ( array_keys( $slides ) as $i ) {
				/* translators: %d: slide number */
				$out .= '<button type="button" data-index="' . esc_attr( $i ) . '" aria-label="' . esc_attr( sprintf( __( 'Go to slide %d', 'rasta-core' ), $i + 1 ) ) . '"></button>';
			}
			$out .= '</div>';
		}
	}
	return $out . '</div>';
}

/** WoodMart stores colours as "rgb(…)", "#…" or { r, g, b, a }. Safe CSS colour or ''. */
function rasta_wd_color( $v ) {
	if ( is_array( $v ) ) {
		if ( isset( $v['idle'] ) ) {
			return rasta_wd_color( $v['idle'] );
		}
		if ( isset( $v['r'], $v['g'], $v['b'] ) ) {
			return sprintf( 'rgba(%d,%d,%d,%s)', $v['r'], $v['g'], $v['b'], isset( $v['a'] ) ? (float) $v['a'] : 1 );
		}
		return '';
	}
	$v = trim( (string) $v );
	return preg_match( '/^(#[0-9a-f]{3,8}|rgba?\(\s*[0-9.,%\s\/]+\))$/i', $v ) ? $v : '';
}

/** "rgb(43,85,70)" / "#2b5546" → "#2b5546" (for settings that only take hex), or ''. */
function rasta_wd_hex( $v ) {
	$c = rasta_wd_color( $v );
	if ( preg_match( '/^#[0-9a-f]{6}$/i', $c ) ) {
		return strtolower( $c );
	}
	if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $c, $m ) ) {
		return strtolower( '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3] );
	}
	if ( preg_match( '/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i', $c, $m ) ) {
		return sprintf( '#%02x%02x%02x', min( 255, $m[1] ), min( 255, $m[2] ), min( 255, $m[3] ) );
	}
	return '';
}

/* ---------- Shop details WoodMart pages rely on ---------- */

// "From: lowest price" for variable products, as WoodMart's "hide larger price" option did.
if ( rasta_wd_opt( 'hide_larger_price' ) ) {
	add_filter(
		'woocommerce_variable_price_html',
		function ( $html, $product ) {
			$min = $product->get_variation_price( 'min', true );
			if ( '' === $min || $min === $product->get_variation_price( 'max', true ) ) {
				return $html;
			}
			return wc_get_price_html_from_text() . wc_price( $min ) . $product->get_price_suffix();
		},
		10,
		2
	);
}

// "Products per page" links of the shop toolbar (?per_page=…).
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() || empty( $_GET['per_page'] ) || ! ( $q->is_post_type_archive( 'product' ) || $q->is_tax( get_object_taxonomies( 'product' ) ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$q->set( 'posts_per_page', min( 100, max( 1, absint( $_GET['per_page'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}
);

/* ---------- Elementor widgets and assets ---------- */

add_action(
	'elementor/widgets/register',
	function ( $widgets ) {
		require_once RASTA_CORE_DIR . 'includes/woodmart-widgets.php';
		foreach ( rasta_wd_widget_classes() as $class ) {
			if ( class_exists( $class ) ) {
				$widgets->register( new $class() );
			}
		}
	},
	20
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'rasta-woodmart', RASTA_CORE_URL . 'assets/woodmart.css', array( 'rasta-core' ), rasta_wd_asset_ver( 'woodmart.css' ) );
		wp_enqueue_script( 'rasta-woodmart', RASTA_CORE_URL . 'assets/woodmart.js', function_exists( 'is_product' ) && is_product() ? array( 'jquery' ) : array(), rasta_wd_asset_ver( 'woodmart.js' ), true );
	},
	20
);

// The editor preview needs the same styles and scripts.
add_action(
	'elementor/preview/enqueue_styles',
	function () {
		wp_enqueue_style( 'rasta-woodmart', RASTA_CORE_URL . 'assets/woodmart.css', array(), rasta_wd_asset_ver( 'woodmart.css' ) );
	}
);

/**
 * Widths of Elementor containers and sections built under WoodMart. There the page content sat in the
 * site container: a boxed container without its own width filled that column, and "Container stretch"
 * spread the background over the window with the content at site width. Rasta gives Elementor pages
 * the whole window, so the same result needs these classes (styled in assets/woodmart.css).
 */
function rasta_wd_container_classes( $element ) {
	$s       = $element->get_settings();
	$top     = ! $element->get_data( 'isInner' );
	$stretch = isset( $s['wd_section_stretch'] ) ? (string) $s['wd_section_stretch'] : '';
	if ( 'container' === $element->get_name() ) {
		$boxed = ! isset( $s['content_width'] ) || 'boxed' === $s['content_width'];
		$own   = isset( $s['boxed_width']['size'] ) && '' !== (string) $s['boxed_width']['size'];
	} else {
		$boxed = ! isset( $s['layout'] ) || 'boxed' === $s['layout'];
		$own   = isset( $s['content_width']['size'] ) && '' !== (string) $s['content_width']['size'];
	}
	$cls = array();
	if ( 'stretch-content' === $stretch ) {
		$cls[] = 'rasta-wd-stretch-content';
	} elseif ( 'stretch' === $stretch ) {
		$cls[] = 'rasta-wd-stretch';
	} elseif ( $top ) {
		$cls[] = 'rasta-wd-site-width';
	}
	if ( $boxed && ! $own && 'stretch' !== $stretch ) {
		$cls[] = 'rasta-wd-fill';
	}
	if ( $cls ) {
		$element->add_render_attribute( '_wrapper', 'class', $cls );
	}
}
add_action( 'elementor/frontend/container/before_render', 'rasta_wd_container_classes' );
add_action( 'elementor/frontend/section/before_render', 'rasta_wd_container_classes' );

// Elementor keeps the HTML of sections and containers for up to a day (element cache). When this module
// is switched on or updated, that HTML lacks the classes above: clear it once.
add_action(
	'init',
	function () {
		if ( get_option( 'rasta_wd_cache' ) !== RASTA_CORE_VERSION ) {
			delete_post_meta_by_key( '_elementor_element_cache' );
			update_option( 'rasta_wd_cache', RASTA_CORE_VERSION, false );
		}
	},
	20
);

/* ---------- Variation swatches: WoodMart keeps the choice on each attribute term ---------- */

/**
 * How WoodMart showed an attribute's choices, from its term meta: 'image' or 'color' when a term has one,
 * 'button' when a term is marked "show as button" (meta not_dropdown), '' for a plain dropdown.
 */
function rasta_wd_swatch_style( $style, $taxonomy ) {
	static $cache = array();
	if ( '' !== $style || ! taxonomy_exists( $taxonomy ) ) {
		return $style;
	}
	if ( ! isset( $cache[ $taxonomy ] ) ) {
		$cache[ $taxonomy ] = '';
		foreach ( array( 'image' => 'image', 'color' => 'color', 'not_dropdown' => 'button' ) as $key => $found ) {
			$ids = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'fields'     => 'ids',
					'number'     => 1,
					'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						array(
							'key'     => $key,
							'value'   => array( '', 'a:0:{}' ),
							'compare' => 'NOT IN',
						),
					),
				)
			);
			if ( ! is_wp_error( $ids ) && $ids ) {
				$cache[ $taxonomy ] = $found;
				break;
			}
		}
	}
	return $cache[ $taxonomy ];
}
add_filter( 'rasta_swatch_style', 'rasta_wd_swatch_style', 10, 2 );

/** A term's WoodMart colour (hex) or image (attachment or URL) when Rasta has none saved. */
function rasta_wd_swatch_term_value( $value, $term_id, $kind ) {
	if ( '' !== $value || ! $term_id ) {
		return $value;
	}
	$saved = get_term_meta( $term_id, 'color' === $kind ? 'color' : 'image', true );
	if ( 'color' === $kind ) {
		return is_string( $saved ) ? (string) sanitize_hex_color( $saved ) : '';
	}
	if ( is_array( $saved ) && ! empty( $saved['id'] ) ) {
		return (string) wp_get_attachment_image_url( (int) $saved['id'], 'thumbnail' );
	}
	if ( is_array( $saved ) && ! empty( $saved['url'] ) ) {
		return esc_url_raw( $saved['url'] );
	}
	return is_string( $saved ) ? esc_url_raw( $saved ) : '';
}
add_filter( 'rasta_swatch_term_value', 'rasta_wd_swatch_term_value', 10, 3 );

/* ---------- Related products: WoodMart showed them as a carousel of its cards ---------- */

/**
 * Elementor Pro's "Product Related" widget prints the theme's product loop. With WoodMart's
 * "Related products view: slider", WoodMart drew it as a card carousel; keep that look.
 */
function rasta_wd_related_html( $content, $widget ) {
	if ( 'woocommerce-product-related' !== $widget->get_name() || 'slider' !== rasta_wd_opt( 'related_product_view', '' ) || ! function_exists( 'rasta_wd_products_html' ) ) {
		return $content;
	}
	$product = wc_get_product( get_the_ID() );
	if ( ! $product ) {
		return $content;
	}
	$s     = $widget->get_settings_for_display();
	$count = ! empty( $s['posts_per_page'] ) ? (int) $s['posts_per_page'] : (int) rasta_wd_opt( 'related_product_count', 8 );
	$ids   = wc_get_related_products( $product->get_id(), max( 1, $count ), $product->get_upsell_ids() );
	if ( ! $ids ) {
		return $content;
	}
	$per  = max( 1, (int) rasta_wd_opt( 'related_product_columns', 4 ) );
	$html = rasta_wd_products_html(
		$ids,
		array(
			'layout'          => 'carousel',
			'slides_per_view' => $per,
			'img_size'        => 'woocommerce_thumbnail',
			'wrap'            => '',
			// WoodMart's shop-wide card look (Theme settings → Products styles).
			'products_with_background' => rasta_wd_opt( 'products_with_background', '' ),
			'products_background'      => rasta_wd_related_bg(),
			'products_shadow'          => rasta_wd_opt( 'products_shadow', '' ),
		)
	);
	return '<section class="related products rasta-wd-related">' . $html . '</section>';
}
add_filter( 'elementor/widget/render_content', 'rasta_wd_related_html', 10, 2 );

/** WoodMart's shop-wide card background; white (its default) when none is chosen. */
function rasta_wd_related_bg() {
	$bg = rasta_wd_opt( 'products_background', array() );
	$bg = is_array( $bg ) && ! empty( $bg['idle'] ) ? $bg['idle'] : ( is_string( $bg ) ? $bg : '' );
	return '' !== $bg ? $bg : '#FFFFFF';
}
