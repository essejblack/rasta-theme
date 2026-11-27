<?php
/**
 * Front-end behaviour of the feature options in Rasta → Theme settings (stored in rasta_core_settings).
 * Presentation options (theme mods) are output by the theme itself.
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------ pages chosen in the panel */

foreach ( array( 'compare', 'wishlist' ) as $rasta_key ) {
	add_filter(
		'pre_option_rasta_page_' . $rasta_key,
		function ( $pre ) use ( $rasta_key ) {
			$id = absint( rasta_ts( $rasta_key . '_page', 0 ) );
			return $id ? $id : $pre;
		}
	);
}
unset( $rasta_key );

/* ------------------------------------------------------------------ portfolio slugs */

add_filter(
	'register_post_type_args',
	function ( $args, $type ) {
		if ( 'rasta_project' === $type && rasta_ts( 'portfolio_slug' ) ) {
			$args['rewrite'] = array( 'slug' => sanitize_title( rasta_ts( 'portfolio_slug' ) ) );
		}
		return $args;
	},
	10,
	2
);
add_filter(
	'register_taxonomy_args',
	function ( $args, $tax ) {
		if ( 'rasta_project_cat' === $tax && rasta_ts( 'portfolio_cat_slug' ) ) {
			$args['rewrite'] = array( 'slug' => sanitize_title( rasta_ts( 'portfolio_cat_slug' ) ) );
		}
		return $args;
	},
	10,
	2
);
add_action(
	'init',
	function () {
		if ( get_option( 'rasta_flush_rewrite' ) ) {
			delete_option( 'rasta_flush_rewrite' );
			flush_rewrite_rules( false );
		}
	},
	99
);

/* ------------------------------------------------------------------ SVG upload (administrators) */

add_filter(
	'upload_mimes',
	function ( $mimes ) {
		if ( rasta_ts( 'allow_svg' ) && current_user_can( 'manage_options' ) ) {
			$mimes['svg'] = 'image/svg+xml';
		}
		return $mimes;
	}
);
add_filter(
	'wp_check_filetype_and_ext',
	function ( $data, $file, $filename ) {
		if ( rasta_ts( 'allow_svg' ) && current_user_can( 'manage_options' ) && 'svg' === strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) ) {
			$data = array( 'ext' => 'svg', 'type' => 'image/svg+xml', 'proper_filename' => false );
		}
		return $data;
	},
	10,
	3
);
add_filter(
	'wp_handle_upload_prefilter',
	function ( $file ) {
		if ( 'svg' !== strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) ) ) {
			return $file;
		}
		$svg = (string) file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( ! rasta_svg_is_safe( $svg ) ) {
			$file['error'] = __( 'This SVG contains scripts or external references and was rejected.', 'rasta-core' );
		}
		return $file;
	}
);

/** Reject SVGs with scripts, event handlers, javascript: URLs, foreignObject or external entities. */
function rasta_svg_is_safe( $svg ) {
	return '' !== trim( $svg ) && ! preg_match( '/<script|<foreignObject|<!ENTITY|\son[a-z]+\s*=|javascript:|data:text\/html/i', $svg );
}

/* ------------------------------------------------------------------ custom JS + HTML snippets */

add_action(
	'wp_footer',
	function () {
		$global = (string) rasta_ts( 'js_global' );
		$ready  = (string) rasta_ts( 'js_ready' );
		if ( '' !== trim( $global ) ) {
			echo "<script id=\"rasta-custom-js\">\n" . $global . "\n</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- saved only by users with unfiltered_html.
		}
		if ( '' !== trim( $ready ) ) {
			echo "<script id=\"rasta-custom-js-ready\">document.addEventListener('DOMContentLoaded',function(){\n" . $ready . "\n});</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	},
	99
);

/* ------------------------------------------------------------------ performance */

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( rasta_ts( 'perf_no_block_css' ) ) {
			foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles' ) as $h ) {
				wp_dequeue_style( $h );
			}
		}
		foreach ( (array) rasta_ts( 'perf_css_never', array() ) as $h ) {
			wp_dequeue_style( sanitize_key( $h ) );
		}
	},
	100
);
add_filter(
	'script_loader_tag',
	function ( $tag, $handle ) {
		if ( is_admin() || ! rasta_ts( 'perf_defer' ) || false !== strpos( $tag, ' defer' ) || false !== strpos( $tag, ' async' ) ) {
			return $tag;
		}
		if ( 0 === strpos( $handle, 'rasta' ) || 0 === strpos( $handle, 'wc-' ) || 0 === strpos( $handle, 'woocommerce' ) ) {
			return str_replace( ' src=', ' defer src=', $tag );
		}
		return $tag;
	},
	10,
	2
);
add_filter(
	'wp_lazy_loading_enabled',
	function ( $on, $tag ) {
		if ( 'iframe' === $tag ) {
			return $on && rasta_ts( 'lazy_iframes', 1 );
		}
		return $on && rasta_ts( 'lazy_native', 1 );
	},
	10,
	2
);
add_action(
	'wp_head',
	function () {
		if ( ! rasta_ts( 'lcp_preload' ) || ! is_singular() || ! has_post_thumbnail() ) {
			return;
		}
		$img = wp_get_attachment_image_src( get_post_thumbnail_id(), is_singular( 'product' ) ? 'woocommerce_single' : 'large' );
		if ( $img ) {
			echo '<link rel="preload" as="image" fetchpriority="high" href="' . esc_url( $img[0] ) . '">' . "\n";
		}
	},
	2
);

/* ------------------------------------------------------------------ social buttons */

/**
 * [social_buttons type="follow|share" size="small|medium|large" align="start|center|end"]
 */
function rasta_social_buttons( $atts = array() ) {
	$a     = shortcode_atts(
		array(
			'type'  => 'share',
			'size'  => 'medium',
			'align' => 'start',
		),
		$atts,
		'social_buttons'
	);
	$names = rasta_social_networks();
	$items = array();
	if ( 'follow' === $a['type'] ) {
		foreach ( $names as $k => $label ) {
			$url = get_theme_mod( 'rasta_social_' . $k, '' );
			if ( $url ) {
				$items[ $k ] = array( $label, $url );
			}
		}
	} else {
		$url   = rawurlencode( (string) ( is_singular() ? get_permalink() : home_url( add_query_arg( array() ) ) ) );
		$title = rawurlencode( (string) wp_get_document_title() );
		$share = array(
			'facebook'  => 'https://www.facebook.com/sharer/sharer.php?u=' . $url,
			'x'         => 'https://x.com/intent/post?url=' . $url . '&text=' . $title,
			'pinterest' => 'https://pinterest.com/pin/create/button/?url=' . $url . '&description=' . $title,
			'linkedin'  => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url,
			'whatsapp'  => 'https://wa.me/?text=' . $title . '%20' . $url,
			'telegram'  => 'https://t.me/share/url?url=' . $url . '&text=' . $title,
			'viber'     => 'viber://forward?text=' . $title . '%20' . $url,
			'vk'        => 'https://vk.com/share.php?url=' . $url,
			'email'     => 'mailto:?subject=' . $title . '&body=' . $url,
		);
		$on    = array( 'telegram', 'whatsapp', 'x' );
		foreach ( $share as $k => $href ) {
			if ( get_theme_mod( 'rasta_share_' . $k, in_array( $k, $on, true ) ? 1 : 0 ) ) {
				$items[ $k ] = array( isset( $names[ $k ] ) ? $names[ $k ] : __( 'Email', 'rasta-core' ), $href );
			}
		}
	}
	if ( ! $items ) {
		return '';
	}
	$out = '<ul class="rasta-social rasta-social--' . esc_attr( sanitize_key( $a['type'] ) ) . ' rasta-social--' . esc_attr( sanitize_key( $a['size'] ) ) . '" style="justify-content:' . esc_attr( 'center' === $a['align'] ? 'center' : ( 'end' === $a['align'] ? 'flex-end' : 'flex-start' ) ) . '">';
	foreach ( $items as $k => $it ) {
		/* translators: %s: social network */
		$label = 'share' === $a['type'] ? sprintf( __( 'Share in %s', 'rasta-core' ), $it[0] ) : $it[0];
		$out  .= '<li><a class="rasta-social__' . esc_attr( $k ) . '" href="' . esc_url( $it[1], array( 'http', 'https', 'mailto', 'viber' ) ) . '" target="_blank" rel="noopener nofollow" aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '">' . esc_html( mb_substr( $it[0], 0, 1 ) ) . '</a></li>';
	}
	return $out . '</ul>';
}
add_shortcode( 'social_buttons', 'rasta_social_buttons' );

add_action(
	'wp_footer',
	function () {
		if ( get_theme_mod( 'rasta_sticky_social', 0 ) ) {
			echo '<div class="rasta-sticky-social rasta-sticky-social--' . esc_attr( 'start' === get_theme_mod( 'rasta_sticky_social_side', 'end' ) ? 'start' : 'end' ) . '">' . rasta_social_buttons( array( 'type' => get_theme_mod( 'rasta_sticky_social_type', 'follow' ) ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
);

/* ------------------------------------------------------------------ WooCommerce features */

add_action( 'woocommerce_init', 'rasta_ts_woo_hooks' );

function rasta_ts_woo_hooks() {
	/* Catalog mode and "login to see prices". */
	$hide_buy = function () {
		return rasta_ts( 'catalog_mode' ) || ( rasta_ts( 'login_prices' ) && ! is_user_logged_in() );
	};
	add_filter(
		'woocommerce_is_purchasable',
		function ( $ok ) use ( $hide_buy ) {
			return $hide_buy() ? false : $ok;
		}
	);
	add_filter(
		'woocommerce_get_price_html',
		function ( $html ) {
			if ( rasta_ts( 'login_prices' ) && ! is_user_logged_in() ) {
				return '<a class="rasta-login-price" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'Log in to see prices', 'rasta-core' ) . '</a>';
			}
			return $html;
		},
		100
	);
	add_action(
		'template_redirect',
		function () use ( $hide_buy ) {
			if ( $hide_buy() && ( is_cart() || is_checkout() ) && ! is_wc_endpoint_url( 'order-received' ) && ! is_wc_endpoint_url( 'order-pay' ) ) {
				wp_safe_redirect( wc_get_page_permalink( 'shop' ) );
				exit;
			}
		}
	);

	/* SKU in cart, mini cart, checkout, order details and emails. */
	add_filter(
		'woocommerce_cart_item_name',
		function ( $name, $item ) {
			$p   = isset( $item['data'] ) ? $item['data'] : null;
			$key = is_checkout() ? 'sku_checkout' : ( is_cart() ? 'sku_cart' : 'sku_minicart' );
			if ( $p && $p->get_sku() && rasta_ts( $key ) ) {
				$name .= '<small class="rasta-sku">' . esc_html__( 'SKU:', 'rasta-core' ) . ' ' . esc_html( $p->get_sku() ) . '</small>';
			}
			return $name;
		},
		10,
		2
	);
	add_action(
		'woocommerce_order_item_meta_start',
		function ( $item_id, $item, $order, $plain = false ) {
			if ( did_action( 'woocommerce_email_header' ) || ! rasta_ts( 'sku_order' ) || ! is_callable( array( $item, 'get_product' ) ) ) {
				return;
			}
			$p = $item->get_product();
			if ( $p && $p->get_sku() ) {
				echo '<small class="rasta-sku">' . esc_html__( 'SKU:', 'rasta-core' ) . ' ' . esc_html( $p->get_sku() ) . '</small>';
			}
		},
		10,
		4
	);
	add_filter(
		'woocommerce_email_order_items_args',
		function ( $args ) {
			if ( rasta_ts( 'sku_email' ) ) {
				$args['show_sku'] = true;
			}
			return $args;
		}
	);

	/* Buy now. */
	add_action(
		'woocommerce_after_add_to_cart_button',
		function () {
			global $product;
			if ( rasta_ts( 'buy_now' ) && $product && $product->is_purchasable() && $product->is_in_stock() ) {
				echo '<button type="submit" name="rasta_buy_now" value="1" class="button alt rasta-buy-now" data-no-ajax="1">' . esc_html__( 'Buy now', 'rasta-core' ) . '</button>';
			}
		}
	);
	add_filter(
		'woocommerce_add_to_cart_redirect',
		function ( $url ) {
			if ( ! empty( $_REQUEST['rasta_buy_now'] ) && rasta_ts( 'buy_now' ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce handles the add-to-cart request.
				return 'cart' === rasta_ts( 'buy_now_to' ) ? wc_get_cart_url() : wc_get_checkout_url();
			}
			return $url;
		},
		99
	);

	/* Visitor and sales counters on the product page. */
	add_action( 'woocommerce_single_product_summary', 'rasta_ts_counters', 26 );

	/* Free shipping bar. */
	add_action( 'woocommerce_before_cart_table', 'rasta_ts_fsb_cart' );
	add_action( 'woocommerce_widget_shopping_cart_before_buttons', 'rasta_ts_fsb_minicart' );
	add_action( 'woocommerce_checkout_before_order_review', 'rasta_ts_fsb_checkout' );
	add_action( 'woocommerce_single_product_summary', 'rasta_ts_fsb_product', 32 );

	/* Variable product price. */
	add_filter(
		'woocommerce_variable_price_html',
		function ( $html, $product ) {
			if ( ! rasta_ts( 'hide_from_price', 1 ) ) {
				return $html;
			}
			$min = $product->get_variation_price( 'min', true );
			$max = $product->get_variation_price( 'max', true );
			if ( '' === $min || $min === $max ) {
				return $html;
			}
			/* translators: %s: lowest price */
			return sprintf( __( 'From %s', 'rasta-core' ), wc_price( $min ) ) . $product->get_price_suffix();
		},
		10,
		2
	);
	add_filter(
		'woocommerce_show_variation_price',
		function ( $show, $product, $variation ) {
			if ( rasta_ts( 'variation_price_dedupe', 1 ) && $variation && (string) $variation->get_price() === (string) $product->get_variation_price( 'min' ) && $product->get_variation_price( 'min' ) === $product->get_variation_price( 'max' ) ) {
				return false;
			}
			return $show;
		},
		10,
		3
	);

	/* Sale label on / off. */
	add_filter(
		'woocommerce_sale_flash',
		function ( $html, $post, $product ) {
			if ( ! rasta_ts( 'label_sale', 1 ) ) {
				return '';
			}
			if ( ! rasta_ts( 'label_sale_percent', 1 ) ) {
				return '<span class="onsale">' . esc_html__( 'Sale!', 'woocommerce' ) . '</span>';
			}
			return $html;
		},
		99,
		3
	);

	/* Brand (from a product attribute). */
	add_action(
		'woocommerce_single_product_summary',
		function () {
			global $product;
			if ( rasta_ts( 'brand_single' ) && $product && 'title' === rasta_ts( 'brand_position', 'title' ) ) {
				echo rasta_ts_brand_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
		},
		6
	);
	add_action(
		'woocommerce_product_meta_end',
		function () {
			global $product;
			if ( rasta_ts( 'brand_single' ) && $product && 'meta' === rasta_ts( 'brand_position' ) ) {
				echo rasta_ts_brand_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}
	);
	add_filter(
		'woocommerce_product_tabs',
		function ( $tabs ) {
			global $product;
			if ( rasta_ts( 'brand_tab' ) && $product ) {
				$terms = rasta_ts_brand_terms( $product );
				if ( $terms && '' !== trim( $terms[0]->description ) ) {
					$tabs['rasta_brand'] = array(
						'title'    => $terms[0]->name,
						'priority' => (int) rasta_ts( 'brand_tab_priority', 50 ),
						'callback' => function () use ( $terms ) {
							echo wp_kses_post( wpautop( $terms[0]->description ) );
						},
					);
				}
			}
			foreach ( (array) get_theme_mod( 'rasta_extra_tabs', array() ) as $i => $t ) {
				if ( empty( $t['title'] ) ) {
					continue;
				}
				$tabs[ 'rasta_extra_' . $i ] = array(
					'title'    => $t['title'],
					'priority' => (int) $t['priority'],
					'callback' => function () use ( $t ) {
						echo ! empty( $t['block'] ) && function_exists( 'rasta_layout_html' ) ? rasta_layout_html( (int) $t['block'] ) : wp_kses_post( wpautop( $t['text'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					},
				);
			}
			foreach ( array( 'description' => 'tab_desc', 'additional_information' => 'tab_info', 'reviews' => 'tab_reviews' ) as $tab => $opt ) {
				if ( ! get_theme_mod( 'rasta_' . $opt, 1 ) ) {
					unset( $tabs[ $tab ] );
				}
			}
			return $tabs;
		},
		98
	);

	/* Cart and thank-you page. */
	add_filter(
		'wc_empty_cart_message',
		function ( $msg ) {
			$t = (string) rasta_ts( 'cart_empty_text' );
			return '' !== trim( $t ) ? esc_html( $t ) : $msg;
		}
	);
	add_action(
		'woocommerce_after_cart',
		function () {
			if ( rasta_ts( 'cart_auto_update', 1 ) ) {
				echo "<script>document.addEventListener('change',function(e){if(e.target.matches('.woocommerce-cart-form input.qty')){clearTimeout(window.rastaQty);window.rastaQty=setTimeout(function(){var b=document.querySelector('.woocommerce-cart-form [name=update_cart]');if(b){b.disabled=false;b.click();}},500);}});</script>";
			}
		}
	);
	add_action(
		'woocommerce_thankyou',
		function () {
			$block = absint( rasta_ts( 'thanks_block', 0 ) );
			if ( 'block' === rasta_ts( 'thanks_type' ) && $block && function_exists( 'rasta_layout_html' ) ) {
				echo '<div class="rasta-thanks">' . rasta_layout_html( $block ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			} elseif ( 'text' === rasta_ts( 'thanks_type', 'text' ) && '' !== trim( (string) rasta_ts( 'thanks_text' ) ) ) {
				echo '<div class="rasta-thanks">' . wp_kses_post( wpautop( rasta_ts( 'thanks_text' ) ) ) . '</div>';
			}
		},
		5
	);
	if ( ! rasta_ts( 'thanks_default', 1 ) ) {
		remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );
	}

	/* Checkout order summary: image, link and remove button. */
	add_filter(
		'woocommerce_cart_item_name',
		function ( $name, $item, $key ) {
			if ( ! is_checkout() || empty( $item['data'] ) ) {
				return $name;
			}
			$p = $item['data'];
			if ( rasta_ts( 'checkout_link' ) && $p->is_visible() ) {
				$name = '<a href="' . esc_url( $p->get_permalink( $item ) ) . '">' . $name . '</a>';
			}
			if ( rasta_ts( 'checkout_image', 1 ) ) {
				$name = '<span class="rasta-co-thumb">' . $p->get_image( array( 48, 48 ) ) . '</span>' . $name;
			}
			if ( rasta_ts( 'checkout_remove' ) ) {
				$name .= ' <a class="rasta-co-remove" href="' . esc_url( wc_get_cart_remove_url( $key ) ) . '" aria-label="' . esc_attr__( 'Remove this item', 'woocommerce' ) . '">&times;</a>';
			}
			return $name;
		},
		5,
		3
	);

	/* Email marketing consent. */
	$consent = function () {
		if ( rasta_ts( 'email_consent' ) ) {
			echo '<p class="form-row rasta-consent"><label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox"><input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox" name="rasta_email_consent" value="1"> <span>' . esc_html__( 'Send me news and offers by email', 'rasta-core' ) . '</span></label></p>';
		}
	};
	add_action( 'woocommerce_review_order_before_submit', $consent );
	add_action( 'woocommerce_register_form', $consent );
	add_action(
		'woocommerce_checkout_create_order',
		function ( $order ) {
			if ( rasta_ts( 'email_consent' ) ) {
				$yes = empty( $_POST['rasta_email_consent'] ) ? 'no' : 'yes'; // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce verified the checkout nonce.
				$order->update_meta_data( '_rasta_email_consent', $yes );
				if ( $order->get_customer_id() ) {
					update_user_meta( $order->get_customer_id(), 'rasta_email_consent', $yes );
				}
			}
		}
	);
	add_action(
		'woocommerce_created_customer',
		function ( $user_id ) {
			if ( rasta_ts( 'email_consent' ) ) {
				update_user_meta( $user_id, 'rasta_email_consent', empty( $_POST['rasta_email_consent'] ) ? 'no' : 'yes' ); // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce verified the registration nonce.
			}
		}
	);
}

function rasta_ts_brand_terms( $product ) {
	$tax = (string) rasta_ts( 'brand_attr' );
	if ( '' === $tax || ! taxonomy_exists( $tax ) ) {
		return array();
	}
	$terms = get_the_terms( $product->get_id(), $tax );
	return is_array( $terms ) ? $terms : array();
}

function rasta_ts_brand_html( $product ) {
	$out = '';
	foreach ( rasta_ts_brand_terms( $product ) as $t ) {
		$link = get_term_link( $t );
		$out .= '<a class="rasta-brand" href="' . esc_url( is_wp_error( $link ) ? '#' : $link ) . '">' . esc_html( $t->name ) . '</a>';
	}
	return $out ? '<div class="rasta-brands">' . $out . '</div>' : '';
}

function rasta_ts_counters() {
	global $product;
	if ( ! $product ) {
		return;
	}
	if ( rasta_ts( 'visitors' ) ) {
		if ( 'fake' === rasta_ts( 'visitors_mode', 'real' ) ) {
			$min = (int) rasta_ts( 'visitors_min', 10 );
			$n   = wp_rand( $min, max( $min, (int) rasta_ts( 'visitors_max', 30 ) ) );
		} else {
			$n = rasta_ts_live_visitors( $product->get_id() );
		}
		if ( $n > 0 ) {
			/* translators: %d: number of people */
			echo '<p class="rasta-counter rasta-counter--visitors">' . esc_html( sprintf( _n( '%d person is viewing this product right now', '%d people are viewing this product right now', $n, 'rasta-core' ), $n ) ) . '</p>';
		}
	}
	if ( rasta_ts( 'sales_counter' ) && ( $product->is_in_stock() || ! rasta_ts( 'sales_hide_oos', 1 ) ) ) {
		$hours = max( 1, (int) rasta_ts( 'sales_hours', 24 ) );
		$sold  = rasta_ts_recent_sales( $product->get_id(), $hours );
		if ( $sold >= max( 1, (int) rasta_ts( 'sales_min', 1 ) ) ) {
			/* translators: 1: items sold, 2: hours */
			echo '<p class="rasta-counter rasta-counter--sales">' . esc_html( sprintf( _n( '%1$d sold in the last %2$d hours', '%1$d sold in the last %2$d hours', $sold, 'rasta-core' ), $sold, $hours ) ) . '</p>';
		}
	}
}

/** Distinct visitors (hashed IP) seen on a product in the last 5 minutes, this visitor included. */
function rasta_ts_live_visitors( $product_id ) {
	$key  = 'rasta_vis_' . $product_id;
	$seen = get_transient( $key );
	$seen = is_array( $seen ) ? $seen : array();
	$now  = time();
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$seen[ substr( wp_hash( $ip ), 0, 12 ) ] = $now;
	$seen = array_filter(
		$seen,
		function ( $t ) use ( $now ) {
			return $t > $now - 5 * MINUTE_IN_SECONDS;
		}
	);
	set_transient( $key, array_slice( $seen, -500, null, true ), 10 * MINUTE_IN_SECONDS ); // ponytail: transient per product, a shared counter table if traffic is very high.
	return count( $seen );
}

/** Quantity sold in the last N hours, from WooCommerce's order lookup table (HPOS-safe). */
function rasta_ts_recent_sales( $product_id, $hours ) {
	global $wpdb;
	$key  = 'rasta_sold_' . $product_id . '_' . $hours;
	$sold = get_transient( $key );
	if ( false === $sold ) {
		$table = $wpdb->prefix . 'wc_order_product_lookup';
		$since = gmdate( 'Y-m-d H:i:s', time() - $hours * HOUR_IN_SECONDS + (int) ( (float) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) );
		$sold  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(product_qty),0) FROM {$table} WHERE ( product_id = %d OR variation_id = %d ) AND date_created >= %s", $product_id, $product_id, $since ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		set_transient( $key, $sold, 10 * MINUTE_IN_SECONDS );
	}
	return (int) $sold;
}

/** Free-shipping goal: custom amount or the lowest "free shipping" minimum in WooCommerce zones. */
function rasta_ts_fsb_goal() {
	if ( 'custom' === rasta_ts( 'fsb_source', 'wc' ) ) {
		return (float) rasta_ts( 'fsb_goal', 0 );
	}
	$goal = 0;
	foreach ( array_merge( WC_Shipping_Zones::get_zones(), array( array( 'zone_id' => 0 ) ) ) as $z ) {
		$zone = new WC_Shipping_Zone( $z['zone_id'] );
		foreach ( $zone->get_shipping_methods( true ) as $m ) {
			if ( 'free_shipping' === $m->id && in_array( $m->requires, array( 'min_amount', 'either' ), true ) && $m->min_amount > 0 ) {
				$goal = $goal ? min( $goal, (float) $m->min_amount ) : (float) $m->min_amount;
			}
		}
	}
	return $goal;
}

function rasta_ts_fsb( $where ) {
	if ( ! rasta_ts( 'fsb' ) || ! rasta_ts( 'fsb_' . $where ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	$goal = rasta_ts_fsb_goal();
	if ( $goal <= 0 ) {
		return;
	}
	$total = (float) WC()->cart->get_displayed_subtotal();
	if ( 'exclude' === rasta_ts( 'fsb_coupons', 'exclude' ) ) {
		$total -= (float) WC()->cart->get_discount_total();
	}
	$left = max( 0, $goal - $total );
	$pct  = min( 100, round( $total / $goal * 100 ) );
	$msg  = $left > 0 ? str_replace( '[remainder]', rasta_price_text( $left ), (string) rasta_ts( 'fsb_msg' ) ) : (string) rasta_ts( 'fsb_done' );
	echo '<div class="rasta-fsb' . ( $left > 0 ? '' : ' is-done' ) . '"><p>' . esc_html( $msg ) . '</p><span class="rasta-fsb__bar" role="progressbar" aria-valuenow="' . esc_attr( $pct ) . '" aria-valuemin="0" aria-valuemax="100"><i style="width:' . esc_attr( $pct ) . '%"></i></span></div>';
}
function rasta_ts_fsb_cart() {
	rasta_ts_fsb( 'cart' );
}
function rasta_ts_fsb_minicart() {
	rasta_ts_fsb( 'minicart' );
}
function rasta_ts_fsb_checkout() {
	rasta_ts_fsb( 'checkout' );
}
function rasta_ts_fsb_product() {
	rasta_ts_fsb( 'product' );
}

/* ------------------------------------------------------------------ CSS for feature options */

add_action(
	'wp_enqueue_scripts',
	function () {
		$css = array();
		foreach ( array( 'sale', 'new', 'hot', 'oos' ) as $k ) {
			$bg  = rasta_ts( 'label_' . $k . '_bg' );
			$fg  = rasta_ts( 'label_' . $k . '_color' );
			$sel = 'sale' === $k ? '.rasta-labels .onsale' : '.rasta-label--' . $k;
			if ( $bg || $fg ) {
				$css[] = $sel . '{' . ( $bg ? 'background:' . $bg . ' !important;' : '' ) . ( $fg ? 'color:' . $fg . ' !important;' : '' ) . '}';
			}
		}
		if ( ! rasta_ts( 'label_new', 1 ) ) {
			$css[] = '.rasta-label--new{display:none !important}';
		}
		$shape = rasta_ts( 'label_shape', 'rounded' );
		if ( 'rect' === $shape ) {
			$css[] = '.rasta-labels .onsale,.rasta-label{border-radius:0 !important}';
		} elseif ( 'circle' === $shape ) {
			$css[] = '.rasta-labels .onsale,.rasta-label{border-radius:50% !important;min-inline-size:44px !important;min-block-size:44px !important;display:grid;place-items:center}';
		}
		if ( ! rasta_ts( 'compare_loop', 1 ) ) {
			$css[] = 'li.product > .rasta-cmp{display:none}';
		}
		if ( ! rasta_ts( 'wishlist_loop', 1 ) ) {
			$css[] = 'li.product > .rasta-wl{display:none}';
		}
		$css[] = '.rasta-qv-modal .rasta-modal__box{max-inline-size:' . absint( rasta_ts( 'qv_width', 920 ) ) . 'px}';
		if ( 'vertical' === rasta_ts( 'qv_layout' ) ) {
			$css[] = '.rasta-quickview{grid-template-columns:1fr}';
		}
		if ( ! rasta_ts( 'qv_variations', 1 ) ) {
			$css[] = '.rasta-quickview .variations_form{display:none}';
		}
		$css[] = '.rasta-sku{display:block;opacity:.7;font-size:.85em}.rasta-counter{margin:.4em 0;font-size:.92em}.rasta-counter--visitors::before{content:"\25CF";color:#16a34a;margin-inline-end:6px}'
			. '.rasta-fsb{margin:0 0 1em;padding:10px 14px;border-radius:10px;background:rgba(0,0,0,.04)}.rasta-fsb p{margin:0 0 6px}.rasta-fsb__bar{display:block;height:6px;border-radius:6px;background:rgba(0,0,0,.1);overflow:hidden}.rasta-fsb__bar i{display:block;height:100%;background:var(--rasta-primary,#2563eb)}.rasta-fsb.is-done .rasta-fsb__bar i{background:#16a34a}'
			. '.rasta-buy-now{margin-inline-start:8px}.rasta-brands{margin:.3em 0}.rasta-brand{display:inline-block;margin-inline-end:8px;font-weight:600}.rasta-co-thumb img{inline-size:40px;block-size:auto;vertical-align:middle;margin-inline-end:8px;border-radius:6px}.rasta-co-remove{color:#b91c1c;text-decoration:none}'
			. '.rasta-social{display:flex;flex-wrap:wrap;gap:6px;list-style:none;margin:0;padding:0}.rasta-social a{display:grid;place-items:center;inline-size:34px;block-size:34px;border-radius:50%;background:rgba(0,0,0,.06);color:inherit;text-decoration:none;font-weight:700}.rasta-social--small a{inline-size:28px;block-size:28px}.rasta-social--large a{inline-size:44px;block-size:44px}'
			. '.rasta-sticky-social{position:fixed;inset-block-start:40%;z-index:90}.rasta-sticky-social--end{inset-inline-end:0}.rasta-sticky-social--start{inset-inline-start:0}.rasta-sticky-social .rasta-social{flex-direction:column;gap:2px}.rasta-sticky-social .rasta-social a{border-radius:0;background:var(--rasta-primary,#2563eb);color:#fff}';
		wp_register_style( 'rasta-ts', false, array(), RASTA_CORE_VERSION );
		wp_enqueue_style( 'rasta-ts' );
		wp_add_inline_style( 'rasta-ts', implode( '', $css ) );
	},
	30
);

/* ------------------------------------------------------------------ white label in the dashboard */

add_action(
	'admin_menu',
	function () {
		global $menu;
		if ( ! rasta_ts( 'wl_demos', 1 ) ) {
			remove_submenu_page( 'rasta', 'rasta-demos' );
		}
		$icon = (string) rasta_ts( 'wl_icon' );
		if ( '' !== $icon ) {
			foreach ( (array) $menu as $i => $item ) {
				if ( isset( $item[2] ) && 'rasta' === $item[2] ) {
					$menu[ $i ][6] = esc_url( $icon ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				}
			}
		}
	},
	99
);

/* ---------- Quick shop, card swatches, size guide (WooCommerce) ---------- */
add_action(
	'woocommerce_init',
	function () {
		// Quick shop: "Select options" on variable product cards opens the quick view modal.
		add_filter(
			'woocommerce_loop_add_to_cart_link',
			function ( $html, $product ) {
				if ( rasta_ts( 'quick_shop', 1 ) && function_exists( 'rasta_quickview_ajax' ) && $product->is_type( 'variable' ) ) {
					$html = preg_replace( '/^<a /', '<a data-rasta-quickview="' . esc_attr( $product->get_id() ) . '" ', $html, 1 );
				}
				return $html;
			},
			20,
			2
		);

		// Attribute swatches on product cards.
		add_action(
			'woocommerce_after_shop_loop_item_title',
			function () {
				global $product;
				$tax = (string) rasta_ts( 'grid_swatch_attr', '' );
				if ( '' === $tax || ! $product || ! $product->is_type( 'variable' ) || ! taxonomy_exists( $tax ) ) {
					return;
				}
				$terms = wc_get_product_terms( $product->get_id(), $tax, array( 'fields' => 'all' ) );
				if ( ! $terms ) {
					return;
				}
				$limit = absint( rasta_ts( 'grid_swatch_limit', 0 ) );
				$style = function_exists( 'rasta_swatch_style' ) ? rasta_swatch_style( $tax ) : '';
				$out   = '<div class="rasta-card-swatches">';
				foreach ( $terms as $i => $t ) {
					if ( $limit && $i >= $limit ) {
						$out .= '<span>+' . esc_html( count( $terms ) - $limit ) . '</span>';
						break;
					}
					$url   = add_query_arg( 'attribute_' . $tax, $t->slug, $product->get_permalink() );
					$color = 'color' === $style ? sanitize_hex_color( get_term_meta( $t->term_id, 'rasta_swatch_color', true ) ) : '';
					$img   = 'image' === $style ? get_term_meta( $t->term_id, 'rasta_swatch_image', true ) : '';
					if ( $color ) {
						$out .= '<a class="is-color" href="' . esc_url( $url ) . '" title="' . esc_attr( $t->name ) . '" style="background:' . esc_attr( $color ) . '"><span class="screen-reader-text">' . esc_html( $t->name ) . '</span></a>';
					} elseif ( $img ) {
						$out .= '<a class="is-color" href="' . esc_url( $url ) . '" title="' . esc_attr( $t->name ) . '"><img src="' . esc_url( $img ) . '" alt="' . esc_attr( $t->name ) . '" loading="lazy"></a>';
					} else {
						$out .= '<a href="' . esc_url( $url ) . '">' . esc_html( $t->name ) . '</a>';
					}
				}
				echo $out . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
			},
			8
		);

		if ( ! rasta_ts( 'size_guide', 0 ) ) {
			return;
		}
		// Size guide: an HTML block chosen per product (Product data → General).
		add_action(
			'woocommerce_product_options_general_product_data',
			function () {
				$blocks = function_exists( 'rasta_layouts' ) ? rasta_layouts( 'block' ) : array();
				woocommerce_wp_select(
					array(
						'id'      => '_rasta_size_guide',
						'label'   => __( 'Size guide', 'rasta-core' ),
						'options' => array( '' => __( '— None —', 'rasta-core' ) ) + $blocks,
					)
				);
			}
		);
		add_action(
			'woocommerce_admin_process_product_object',
			function ( $product ) {
				// WooCommerce verifies the product edit nonce and capability before this hook.
				$id = isset( $_POST['_rasta_size_guide'] ) ? absint( $_POST['_rasta_size_guide'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$product->update_meta_data( '_rasta_size_guide', $id ? $id : '' );
			}
		);
		add_action(
			'woocommerce_single_product_summary',
			function () {
				global $product;
				$block = $product ? absint( $product->get_meta( '_rasta_size_guide' ) ) : 0;
				if ( ! $block || ! function_exists( 'rasta_layout_html' ) || 'publish' !== get_post_status( $block ) ) {
					return;
				}
				echo '<button type="button" class="rasta-size-guide-btn" onclick="document.getElementById(\'rasta-size-guide\').showModal()">' . esc_html__( 'Size guide', 'rasta-core' ) . '</button>';
				echo '<dialog id="rasta-size-guide" class="rasta-size-guide" aria-label="' . esc_attr__( 'Size guide', 'rasta-core' ) . '"><form method="dialog"><button type="submit" aria-label="' . esc_attr__( 'Close', 'rasta-core' ) . '">×</button></form>' . rasta_layout_html( $block ) . '</dialog>'; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered layout.
			},
			29
		);
	}
);

/**
 * [rasta_map address="Tehran, Azadi Square" zoom="14" height="400"] — Google map. Uses the Maps Embed API when a key
 * is set in Theme settings → API integrations, otherwise the key-less embed.
 */
function rasta_map_shortcode( $atts ) {
	$a   = shortcode_atts(
		array(
			'address' => '',
			'zoom'    => 14,
			'height'  => 400,
		),
		$atts
	);
	$q   = trim( (string) $a['address'] );
	$key = trim( (string) rasta_ts( 'google_maps_key', '' ) );
	if ( '' === $q ) {
		return '';
	}
	$src = $key
		? add_query_arg( array( 'key' => $key, 'q' => rawurlencode( $q ), 'zoom' => absint( $a['zoom'] ) ), 'https://www.google.com/maps/embed/v1/place' )
		: add_query_arg( array( 'q' => rawurlencode( $q ), 'z' => absint( $a['zoom'] ), 'output' => 'embed' ), 'https://maps.google.com/maps' );
	return '<iframe class="rasta-map" src="' . esc_url( $src ) . '" style="inline-size:100%;block-size:' . absint( $a['height'] ) . 'px;border:0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr( $q ) . '" allowfullscreen></iframe>';
}
add_shortcode( 'rasta_map', 'rasta_map_shortcode' );
