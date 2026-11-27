<?php
/**
 * Front-end output of the presentation options edited in Rasta Core → Theme settings.
 * Everything here reads theme mods only, so the theme keeps working without the plugin.
 */

defined( 'ABSPATH' ) || exit;

/** Theme mod with an explicit default (for options that are not in the Customizer). */
function rasta_opt_mod( $name, $default = '' ) {
	return get_theme_mod( 'rasta_' . $name, $default );
}

/** Safe CSS colour (hex, rgb, rgba) or ''. */
function rasta_css_color( $v ) {
	$v = trim( (string) $v );
	return preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([0-9.,%\s]+\))$/i', $v ) ? $v : '';
}

/** Typography array → declarations. */
function rasta_css_typo( $t, $hover = false ) {
	if ( ! is_array( $t ) ) {
		return '';
	}
	if ( $hover ) {
		$c = rasta_css_color( isset( $t['hover'] ) ? $t['hover'] : '' );
		return $c ? 'color:' . $c . ';' : '';
	}
	$out = '';
	if ( ! empty( $t['family'] ) ) {
		$fam  = 'system' === $t['family'] ? 'system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif' : '"' . str_replace( array( '"', '\\', ';', '}', '{' ), '', $t['family'] ) . '",sans-serif';
		$out .= 'font-family:' . $fam . ';';
	}
	if ( ! empty( $t['weight'] ) ) {
		$out .= 'font-weight:' . absint( $t['weight'] ) . ';';
	}
	if ( ! empty( $t['transform'] ) && in_array( $t['transform'], array( 'none', 'uppercase', 'lowercase', 'capitalize' ), true ) ) {
		$out .= 'text-transform:' . $t['transform'] . ';';
	}
	if ( isset( $t['size'] ) && '' !== $t['size'] && (float) $t['size'] > 0 ) {
		$out .= 'font-size:' . ( (float) $t['size'] ) . 'px;';
	}
	if ( isset( $t['lh'] ) && '' !== $t['lh'] && (float) $t['lh'] > 0 ) {
		$out .= 'line-height:' . ( (float) $t['lh'] ) . ';';
	}
	$c = rasta_css_color( isset( $t['color'] ) ? $t['color'] : '' );
	return $out . ( $c ? 'color:' . $c . ';' : '' );
}

/** Background array → declarations. */
function rasta_css_bg( $b ) {
	if ( ! is_array( $b ) ) {
		return '';
	}
	$out = '';
	$c   = rasta_css_color( isset( $b['color'] ) ? $b['color'] : '' );
	if ( $c ) {
		$out .= 'background-color:' . $c . ';';
	}
	if ( ! empty( $b['image'] ) ) {
		$out .= 'background-image:url("' . esc_url_raw( $b['image'] ) . '");background-size:cover;background-position:center;';
	}
	return $out;
}

/** Spacing array → padding. */
function rasta_css_pad( $p ) {
	if ( ! is_array( $p ) || '' === implode( '', $p ) ) {
		return '';
	}
	$v = array();
	foreach ( array( 't', 'r', 'b', 'l' ) as $k ) {
		$v[] = ( isset( $p[ $k ] ) && '' !== $p[ $k ] ? (float) $p[ $k ] : 0 ) . 'px';
	}
	return 'padding:' . implode( ' ', $v ) . ';';
}

/** Only allow selector characters (no braces / at-rules). */
function rasta_css_selector( $s ) {
	return trim( preg_replace( '/[{}@;<>]/', '', (string) $s ) );
}

function rasta_options_css() {
	$css  = '';
	$rule = function ( $sel, $decl ) use ( &$css ) {
		if ( '' !== $decl ) {
			$css .= $sel . '{' . $decl . '}';
		}
	};

	/* Typography. */
	$rule( 'body', rasta_css_typo( rasta_opt_mod( 'typo_text' ) ) );
	$rule( 'h1,h2,h3,h4,h5,h6,.rasta-page-title__heading', rasta_css_typo( rasta_opt_mod( 'typo_title' ) ) );
	$rule( '.woocommerce-loop-product__title,.entry-title,.product_title,.rasta-post-card__title,.woocommerce-loop-category__title', rasta_css_typo( rasta_opt_mod( 'typo_entities' ) ) );
	$rule( '.woocommerce-loop-product__title a:hover,.entry-title a:hover,.rasta-post-card__title a:hover', rasta_css_typo( rasta_opt_mod( 'typo_entities' ), true ) );
	$rule( '.font-alt', rasta_css_typo( rasta_opt_mod( 'typo_alt' ) ) );
	$rule( '.widget-title,.widgettitle,.widget h2', rasta_css_typo( rasta_opt_mod( 'typo_widget' ) ) );
	$rule( '.rasta-nav a,.rasta-hb .menu a,.rasta-header .menu a', rasta_css_typo( rasta_opt_mod( 'typo_nav' ) ) );
	$rule( '.rasta-nav a:hover,.rasta-hb .menu a:hover,.rasta-header .menu a:hover', rasta_css_typo( rasta_opt_mod( 'typo_nav' ), true ) );
	foreach ( (array) rasta_opt_mod( 'typo_rules', array() ) as $r ) {
		$sel = rasta_css_selector( isset( $r['selector'] ) ? $r['selector'] : '' );
		if ( '' !== $sel ) {
			$rule( $sel, rasta_css_typo( isset( $r['typo'] ) ? $r['typo'] : array() ) );
			$rule( $sel . ':hover', rasta_css_typo( isset( $r['typo'] ) ? $r['typo'] : array(), true ) );
		}
	}
	foreach ( (array) rasta_opt_mod( 'custom_fonts', array() ) as $f ) {
		if ( ! empty( $f['name'] ) && ( ! empty( $f['woff2'] ) || ! empty( $f['woff'] ) ) ) {
			$src = array();
			foreach ( array( 'woff2', 'woff' ) as $fmt ) {
				if ( ! empty( $f[ $fmt ] ) ) {
					$src[] = 'url("' . esc_url_raw( $f[ $fmt ] ) . '") format("' . $fmt . '")';
				}
			}
			$css .= '@font-face{font-family:"' . str_replace( array( '"', '\\', ';', '}' ), '', $f['name'] ) . '";src:' . implode( ',', $src ) . ';font-weight:' . absint( $f['weight'] ? $f['weight'] : 400 ) . ';font-display:swap}';
		}
	}

	/* Radius preset, focus outline, links. */
	$preset = (string) rasta_opt_mod( 'radius_preset', '' );
	if ( '' !== $preset && 'custom' !== $preset ) {
		$css .= ':root{--rasta-radius:' . absint( $preset ) . 'px}';
	}
	$focus = rasta_css_color( rasta_opt_mod( 'focus_color' ) );
	$css  .= ':focus-visible{outline:' . absint( rasta_opt_mod( 'focus_width', 2 ) ) . 'px ' . sanitize_key( rasta_opt_mod( 'focus_style', 'solid' ) ) . ' ' . ( $focus ? $focus : 'var(--rasta-primary)' ) . ';outline-offset:2px}';
	$u     = sanitize_key( rasta_opt_mod( 'link_underline', 'none' ) );
	$uh    = sanitize_key( rasta_opt_mod( 'link_underline_hover', 'solid' ) );
	$uc    = rasta_css_color( rasta_opt_mod( 'link_underline_color' ) );
	$rule( '.entry-content a,.rasta-content a', 'none' === $u ? 'text-decoration:none;' : 'text-decoration:underline ' . $u . ( $uc ? ' ' . $uc : '' ) . ';' );
	$lh = rasta_css_color( rasta_opt_mod( 'link_hover' ) );
	$rule( '.entry-content a:hover,.rasta-content a:hover', ( $lh ? 'color:' . $lh . ';' : '' ) . ( 'none' === $uh ? 'text-decoration:none;' : 'text-decoration:underline ' . $uh . ( $uc ? ' ' . $uc : '' ) . ';' ) );

	/* Buttons. */
	$btn_sel = '.button,button.button,input[type=submit],.wp-element-button,.woocommerce a.button,.woocommerce button.button,.woocommerce input.button';
	$acc_sel = '.button.alt,.woocommerce a.button.alt,.woocommerce button.button.alt,.single_add_to_cart_button,.checkout-button,#place_order';
	foreach ( array( 'btn' => $btn_sel, 'btn_accent' => $acc_sel ) as $p => $sel ) {
		$style = rasta_opt_mod( $p . '_style', 'flat' );
		$decl  = rasta_css_typo( rasta_opt_mod( $p . '_typo' ) ) . rasta_css_pad( rasta_opt_mod( $p . '_padding' ) );
		$bg    = rasta_css_color( rasta_opt_mod( $p . '_bg' ) );
		$decl .= $bg ? 'background:' . $bg . ';' : '';
		$decl .= 'round' === $style ? 'border-radius:999px;' : ( 'rounded' === $style ? 'border-radius:8px;' : '' );
		$decl .= '3d' === $style ? 'box-shadow:inset 0 -3px 0 rgba(0,0,0,.18);' : '';
		$decl .= 'dark' === rasta_opt_mod( $p . '_text' ) ? 'color:#111;' : ( 'light' === rasta_opt_mod( $p . '_text' ) ? 'color:#fff;' : '' );
		$rule( $sel, $decl );
		$bgh   = rasta_css_color( rasta_opt_mod( $p . '_bg_hover' ) );
		$hover = ( $bgh ? 'background:' . $bgh . ';' : '' ) . ( 'dark' === rasta_opt_mod( $p . '_text_hover' ) ? 'color:#111;' : ( 'light' === rasta_opt_mod( $p . '_text_hover' ) ? 'color:#fff;' : '' ) );
		$rule( str_replace( ',', ':hover,', $sel ) . ':hover', $hover );
	}
	foreach ( (array) rasta_opt_mod( 'btn_rules', array() ) as $r ) {
		$sel = rasta_css_selector( isset( $r['selector'] ) ? $r['selector'] : '' );
		if ( '' === $sel ) {
			continue;
		}
		$bg = rasta_css_color( isset( $r['bg'] ) ? $r['bg'] : '' );
		$rule( $sel, rasta_css_typo( isset( $r['typo'] ) ? $r['typo'] : array() ) . ( $bg ? 'background:' . $bg . ';' : '' ) . rasta_css_pad( isset( $r['padding'] ) ? $r['padding'] : array() ) );
		$bgh = rasta_css_color( isset( $r['bg_hover'] ) ? $r['bg_hover'] : '' );
		$rule( $sel . ':hover', rasta_css_typo( isset( $r['typo'] ) ? $r['typo'] : array(), true ) . ( $bgh ? 'background:' . $bgh . ';' : '' ) );
	}

	/* Forms. */
	$fields = 'input[type=text],input[type=email],input[type=tel],input[type=password],input[type=number],input[type=search],input[type=url],select,textarea';
	$fs     = rasta_opt_mod( 'form_style', 'rounded' );
	$decl   = 'border-width:' . absint( rasta_opt_mod( 'form_border', 1 ) ) . 'px;';
	$decl  .= 'pill' === $fs ? 'border-radius:999px;' : ( 'square' === $fs ? 'border-radius:0;' : ( 'underline' === $fs ? 'border-radius:0;border-width:0 0 ' . max( 1, absint( rasta_opt_mod( 'form_border', 1 ) ) ) . 'px;background:transparent;' : '' ) );
	foreach ( array( 'form_text' => 'color', 'form_border_color' => 'border-color', 'form_bg' => 'background-color' ) as $k => $prop ) {
		$c     = rasta_css_color( rasta_opt_mod( $k ) );
		$decl .= $c ? $prop . ':' . $c . ';' : '';
	}
	$rule( $fields, $decl );
	$c = rasta_css_color( rasta_opt_mod( 'form_border_focus' ) );
	$rule( str_replace( ',', ':focus,', $fields ) . ':focus', $c ? 'border-color:' . $c . ';' : '' );
	$c = rasta_css_color( rasta_opt_mod( 'form_placeholder' ) );
	$rule( '::placeholder', $c ? 'color:' . $c . ';opacity:1;' : '' );

	/* Notices. */
	$sb = rasta_css_color( rasta_opt_mod( 'notice_success_bg', '#459647' ) );
	$sc = rasta_css_color( rasta_opt_mod( 'notice_success_color', '#ffffff' ) );
	$wb = rasta_css_color( rasta_opt_mod( 'notice_warning_bg', '#e0b252' ) );
	$wc = rasta_css_color( rasta_opt_mod( 'notice_warning_color', '#ffffff' ) );
	$rule( '.woocommerce-message', ( $sb ? 'background:' . $sb . ';border-color:' . $sb . ';' : '' ) . ( $sc ? 'color:' . $sc . ';' : '' ) );
	$rule( '.woocommerce-info,.woocommerce-error', ( $wb ? 'background:' . $wb . ';border-color:' . $wb . ';' : '' ) . ( $wc ? 'color:' . $wc . ';' : '' ) );
	$rule( '.woocommerce-message a,.woocommerce-info a,.woocommerce-error a', $sc ? 'color:inherit;text-decoration:underline;' : '' );

	/* Page backgrounds. */
	$rule( 'body', rasta_css_bg( rasta_opt_mod( 'bg_site' ) ) );
	$rule( 'body.post-type-archive-product,body.tax-product_cat,body.tax-product_tag', rasta_css_bg( rasta_opt_mod( 'bg_shop' ) ) );
	$rule( 'body.single-product', rasta_css_bg( rasta_opt_mod( 'bg_product' ) ) );
	$rule( 'body.blog,body.category,body.tag,body.date', rasta_css_bg( rasta_opt_mod( 'bg_blog' ) ) );
	$rule( 'body.single-post', rasta_css_bg( rasta_opt_mod( 'bg_post' ) ) );
	$rule( 'body.post-type-archive-rasta_project,body.tax-rasta_project_cat', rasta_css_bg( rasta_opt_mod( 'bg_portfolio' ) ) );
	$rule( 'body.single-rasta_project', rasta_css_bg( rasta_opt_mod( 'bg_project' ) ) );

	/* Page title, header banner, footer, preloader. */
	$rule( '.rasta-page-title', rasta_css_bg( rasta_opt_mod( 'title_bgset' ) ) );
	$rule( '.rasta-header-banner', rasta_css_bg( rasta_opt_mod( 'banner_bg', array( 'color' => '#111827' ) ) ) . 'min-block-size:' . absint( rasta_dev( 'banner_height', 'd', 40 ) ) . 'px;' );
	$rule( '.rasta-footer', rasta_css_bg( rasta_opt_mod( 'footer_bgset' ) ) );
	$pb = rasta_css_color( rasta_opt_mod( 'preloader_bg' ) );
	$rule( '.rasta-preloader', ( $pb ? 'background:' . $pb . ';' : '' ) );
	if ( rasta_opt_mod( 'preloader_image' ) ) {
		$css .= '.rasta-preloader span{border:0;animation:none;inline-size:80px;block-size:80px;background:url("' . esc_url_raw( rasta_opt_mod( 'preloader_image' ) ) . '") center/contain no-repeat}';
	}

	/* Product grid. */
	$css .= ':root{--rasta-cols-tablet:' . max( 1, min( 4, absint( rasta_opt_mod( 'shop_columns_t', 3 ) ) ) ) . ';--rasta-grid-gap:' . absint( rasta_opt_mod( 'shop_spacing', 20 ) ) . 'px}';
	$cbg = rasta_css_color( rasta_opt_mod( 'card_bg_color' ) );
	$rule( 'ul.products li.product', $cbg ? 'background:' . $cbg . ';' : '' );
	if ( rasta_opt_mod( 'widget_scroll', 1 ) ) {
		$css .= '.widget_layered_nav ul,.wc-block-attribute-filter ul{max-block-size:' . absint( rasta_opt_mod( 'widget_height', 223 ) ) . 'px;overflow:auto}';
	}

	/* Custom CSS per device. */
	$css .= (string) rasta_opt_mod( 'css_global' );
	foreach ( array(
		'css_desktop'     => '(min-width:1025px)',
		'css_tablet'      => '(min-width:768px) and (max-width:1024px)',
		'css_mobile_land' => '(min-width:577px) and (max-width:767px)',
		'css_mobile'      => '(max-width:576px)',
	) as $k => $mq ) {
		$c = trim( (string) rasta_opt_mod( $k ) );
		if ( '' !== $c ) {
			$css .= '@media ' . $mq . '{' . $c . '}';
		}
	}
	return str_replace( '</style', '<\/style', $css );
}

/** Responsive value (d/t/m) of a theme mod. */
function rasta_dev( $name, $dev = 'd', $default = '' ) {
	$v = rasta_opt_mod( $name, $default );
	if ( is_array( $v ) ) {
		return isset( $v[ $dev ] ) && '' !== $v[ $dev ] ? $v[ $dev ] : $default;
	}
	return $v;
}

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_add_inline_style( 'rasta', rasta_options_css() );
		$adobe = preg_replace( '/[^a-z0-9]/i', '', (string) rasta_opt_mod( 'adobe_project' ) );
		if ( $adobe ) {
			wp_enqueue_style( 'rasta-adobe-fonts', 'https://use.typekit.net/' . $adobe . '.css', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		}
	},
	20
);

add_action(
	'admin_head',
	function () {
		$css = trim( (string) rasta_opt_mod( 'css_admin' ) );
		if ( '' !== $css ) {
			echo '<style id="rasta-admin-css">' . str_replace( '</style', '<\/style', $css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput -- saved by unfiltered_html users only.
		}
	}
);

/* Browser colour and viewport. */
add_action(
	'wp_head',
	function () {
		$c = rasta_css_color( rasta_opt_mod( 'browser_color' ) );
		if ( $c ) {
			echo '<meta name="theme-color" content="' . esc_attr( $c ) . '">' . "\n";
		}
	},
	1
);

function rasta_viewport() {
	return 'fixed' === rasta_opt_mod( 'viewport', 'scalable' ) ? 'width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no' : 'width=device-width, initial-scale=1';
}

/* Body classes for styling switches. */
add_filter(
	'body_class',
	function ( $c ) {
		$map = array(
			'dark_skin'      => 'rasta-dark',
			'card_shadow'    => 'rasta-cards-shadow',
			'card_border'    => 'rasta-cards-border',
			'shop_equal'     => 'rasta-cards-equal',
			'blog_shadow'    => 'rasta-blog-shadow',
			'footer_sticky'  => 'rasta-footer-sticky',
			'product_sticky_summary' => 'rasta-sticky-summary',
		);
		$def = array( 'card_shadow' => 1, 'shop_equal' => 1, 'blog_shadow' => 1 );
		foreach ( $map as $mod => $class ) {
			if ( rasta_opt_mod( $mod, isset( $def[ $mod ] ) ? $def[ $mod ] : 0 ) ) {
				$c[] = $class;
			}
		}
		$c[] = 'rasta-card-hover--' . sanitize_html_class( rasta_opt_mod( 'card_hover', 'icons' ) );
		$c[] = 'rasta-cats--' . sanitize_html_class( rasta_opt_mod( 'cat_design', 'below' ) );
		$c[] = 'rasta-forms--' . sanitize_html_class( rasta_opt_mod( 'form_style', 'rounded' ) );
		$c[] = 'rasta-title-lines--' . absint( rasta_opt_mod( 'card_title_lines', 2 ) );
		if ( 'none' === rasta_opt_mod( 'page_sidebar', 'none' ) && is_page() ) {
			$c[] = 'rasta-no-sidebar';
		}
		return $c;
	}
);

/* Header banner, promo strip above the header. */
add_action(
	'wp_body_open',
	function () {
		if ( ! rasta_opt_mod( 'banner', 0 ) ) {
			return;
		}
		$ver = absint( rasta_opt_mod( 'banner_version', 1 ) );
		if ( isset( $_COOKIE['rasta_banner'] ) && (int) $_COOKIE['rasta_banner'] === $ver ) {
			return;
		}
		$block   = absint( rasta_opt_mod( 'banner_block', 0 ) );
		$content = 'block' === rasta_opt_mod( 'banner_type', 'text' ) && $block && function_exists( 'rasta_layout_html' ) ? rasta_layout_html( $block ) : wp_kses_post( rasta_opt_mod( 'banner_text' ) );
		$link    = rasta_opt_mod( 'banner_link' );
		echo '<div class="rasta-header-banner rasta-scheme--' . esc_attr( sanitize_html_class( rasta_opt_mod( 'banner_scheme', 'light' ) ) ) . '" data-version="' . esc_attr( $ver ) . '">';
		if ( $link ) {
			echo '<a class="rasta-header-banner__link" href="' . esc_url( $link ) . '" aria-label="' . esc_attr__( 'Open offer', 'rasta' ) . '"></a>';
		}
		echo '<div class="rasta-container">' . $content . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd text or rendered layout.
		if ( rasta_opt_mod( 'banner_close', 1 ) ) {
			echo '<button type="button" class="rasta-header-banner__close" aria-label="' . esc_attr__( 'Close', 'rasta' ) . '" onclick="document.cookie=\'rasta_banner=' . esc_attr( $ver ) . ';path=/;max-age=31536000\';this.parentNode.remove()">&times;</button>';
		}
		echo '</div>';
	},
	5
);

/* Page title design, tag and scheme. */
add_filter(
	'rasta_page_title_classes',
	function ( $classes ) {
		$design = rasta_opt_mod( 'title_design', 'default' );
		if ( 'centered' === $design ) {
			$classes[] = 'rasta-page-title--center';
		}
		if ( 'light' === rasta_opt_mod( 'title_scheme', 'dark' ) ) {
			$classes[] = 'rasta-page-title--dark';
		}
		return $classes;
	}
);

/* Widget title tag. */
add_filter(
	'dynamic_sidebar_params',
	function ( $params ) {
		$tag = rasta_opt_mod( 'widget_title_tag', 'h3' );
		if ( in_array( $tag, array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span' ), true ) && isset( $params[0]['before_title'] ) ) {
			$params[0]['before_title'] = preg_replace( '/^<h[1-6]/', '<' . $tag, $params[0]['before_title'] );
			$params[0]['after_title']  = preg_replace( '/<\/h[1-6]>$/', '</' . $tag . '>', $params[0]['after_title'] );
		}
		return $params;
	}
);

/* Comments on pages, excerpt unit, blog content. */
add_filter(
	'comments_open',
	function ( $open, $post_id ) {
		return 'page' === get_post_type( $post_id ) && ! rasta_opt_mod( 'page_comments', 1 ) ? false : $open;
	},
	10,
	2
);

/* Custom 404 page. */
add_action(
	'template_redirect',
	function () {
		$id = absint( rasta_opt_mod( 'page_404', 0 ) );
		if ( is_404() && $id && 'publish' === get_post_status( $id ) ) {
			status_header( 404 );
			global $wp_query;
			$wp_query = new WP_Query( array( 'page_id' => $id ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			$wp_query->is_404 = true;
		}
	},
	1
);

/* Shop: per-page, sorting, out of stock last. */
add_filter(
	'loop_shop_per_page',
	function ( $n ) {
		$opts = array_filter( array_map( 'absint', explode( ',', (string) rasta_opt_mod( 'per_page_options', '12,24,36' ) ) ) );
		$want = isset( $_GET['per_page'] ) ? absint( $_GET['per_page'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		return $want && in_array( $want, $opts, true ) ? $want : $n;
	},
	30
);
add_action(
	'woocommerce_before_shop_loop',
	function () {
		if ( ! rasta_opt_mod( 'per_page_links', 1 ) ) {
			return;
		}
		$opts = array_filter( array_map( 'absint', explode( ',', (string) rasta_opt_mod( 'per_page_options', '12,24,36' ) ) ) );
		if ( count( $opts ) < 2 ) {
			return;
		}
		echo '<nav class="rasta-per-page" aria-label="' . esc_attr__( 'Products per page', 'rasta' ) . '">';
		foreach ( $opts as $n ) {
			echo '<a href="' . esc_url( add_query_arg( 'per_page', $n ) ) . '">' . esc_html( $n ) . '</a>';
		}
		echo '</nav>';
	},
	25
);
add_action(
	'init',
	function () {
		if ( rasta_opt_mod( 'hide_sorting', 0 ) ) {
			remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
		}
		if ( 'after' === rasta_opt_mod( 'cat_desc_position', 'before' ) ) {
			remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
			add_action( 'woocommerce_after_shop_loop', 'woocommerce_taxonomy_archive_description', 40 );
		}
		if ( ! rasta_opt_mod( 'product_short_desc', 1 ) ) {
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
		}
		if ( 'hidden' === rasta_opt_mod( 'product_meta', 'after_cart' ) ) {
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
		}
		if ( 'hidden' === rasta_opt_mod( 'upsells_position', 'standard' ) ) {
			remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
		}
	},
	20
);
add_filter(
	'posts_clauses',
	function ( $clauses, $query ) {
		global $wpdb;
		if ( is_admin() || ! $query->is_main_query() || ! rasta_opt_mod( 'stock_last', 0 ) || ! ( $query->is_post_type_archive( 'product' ) || $query->is_tax( get_object_taxonomies( 'product' ) ) ) ) {
			return $clauses;
		}
		$clauses['join']   .= " LEFT JOIN {$wpdb->postmeta} rasta_stock ON ( {$wpdb->posts}.ID = rasta_stock.post_id AND rasta_stock.meta_key = '_stock_status' ) ";
		$clauses['orderby'] = "( rasta_stock.meta_value = 'outofstock' ) ASC" . ( $clauses['orderby'] ? ', ' . $clauses['orderby'] : '' );
		return $clauses;
	},
	10,
	2
);

/* Before / after add-to-cart content. */
foreach ( array( 'before' => 'woocommerce_before_add_to_cart_form', 'after' => 'woocommerce_after_add_to_cart_form' ) as $rasta_pos => $rasta_hook ) {
	add_action(
		$rasta_hook,
		function () use ( $rasta_pos ) {
			$block = absint( rasta_opt_mod( $rasta_pos . '_cart_block', 0 ) );
			if ( 'block' === rasta_opt_mod( $rasta_pos . '_cart_type', 'text' ) && $block && function_exists( 'rasta_layout_html' ) ) {
				echo '<div class="rasta-cart-extra">' . rasta_layout_html( $block ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			} elseif ( '' !== trim( (string) rasta_opt_mod( $rasta_pos . '_cart_text' ) ) ) {
				echo '<div class="rasta-cart-extra">' . wp_kses_post( wpautop( rasta_opt_mod( $rasta_pos . '_cart_text' ) ) ) . '</div>';
			}
		}
	);
}
unset( $rasta_pos, $rasta_hook );

/**
 * Mobile bottom navbar links, in the order chosen in Theme settings → General → Mobile bottom navbar.
 */
function rasta_mobile_nav_links() {
	$woo   = class_exists( 'WooCommerce' );
	$items = (array) get_theme_mod( 'rasta_mobile_nav_items', array( 'home', 'shop', 'filters', 'wishlist', 'cart', 'account' ) );
	$out   = '';
	$link  = function ( $url, $icon, $label, $extra = '', $class = '' ) {
		return '<a href="' . esc_url( $url ) . '"' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>' . $icon . $extra . '<span>' . esc_html( $label ) . '</span></a>';
	};
	$btn   = function ( $target, $icon, $label ) {
		return '<button type="button" data-rasta-open="' . esc_attr( $target ) . '">' . $icon . '<span>' . esc_html( $label ) . '</span></button>';
	};
	foreach ( $items as $k ) {
		switch ( $k ) {
			case 'home':
				$out .= $link( home_url( '/' ), rasta_theme_icon( 'home' ), __( 'Home', 'rasta' ) );
				break;
			case 'shop':
				$out .= $woo ? $link( wc_get_page_permalink( 'shop' ), rasta_theme_icon( 'store' ), __( 'Shop', 'rasta' ) ) : '';
				break;
			case 'filters':
				$out .= $woo && ( is_shop() || is_product_taxonomy() ) ? $btn( 'rasta-filters', rasta_theme_icon( 'filter' ), __( 'Filters', 'rasta' ) ) : '';
				break;
			case 'wishlist':
				$out .= function_exists( 'rasta_wishlist_url' ) ? $link( rasta_wishlist_url(), rasta_theme_icon( 'heart' ), __( 'Wishlist', 'rasta' ) ) : '';
				break;
			case 'compare':
				$out .= function_exists( 'rasta_compare_url' ) ? $link( rasta_compare_url(), rasta_theme_icon( 'compare' ), __( 'Compare', 'rasta' ) ) : '';
				break;
			case 'cart':
				$out .= $woo ? $link( wc_get_cart_url(), rasta_theme_icon( 'cart' ), __( 'Cart', 'rasta' ), rasta_theme_cart_count(), 'rasta-action--cart' ) : '';
				break;
			case 'account':
				$out .= $woo ? $link( wc_get_page_permalink( 'myaccount' ), rasta_theme_icon( 'user' ), __( 'Account', 'rasta' ) ) : '';
				break;
			case 'search':
				$out .= $link( add_query_arg( array( 's' => '', 'post_type' => $woo ? 'product' : 'post' ), home_url( '/' ) ), rasta_theme_icon( 'search' ), __( 'Search', 'rasta' ) );
				break;
			case 'blog':
				$page  = (int) get_option( 'page_for_posts' );
				$out  .= $link( $page ? get_permalink( $page ) : home_url( '/' ), rasta_theme_icon( 'store' ), __( 'Blog', 'rasta' ) );
				break;
			case 'menu':
				$out .= $btn( 'rasta-menu', rasta_theme_icon( 'menu' ), __( 'Menu', 'rasta' ) );
				break;
			case 'custom1':
			case 'custom2':
			case 'custom3':
				$n   = substr( $k, -1 );
				$url = get_theme_mod( 'rasta_mobile_nav_c' . $n . '_link', '' );
				if ( $url ) {
					$icon = get_theme_mod( 'rasta_mobile_nav_c' . $n . '_icon', '' );
					$out .= $link( $url, $icon ? '<img src="' . esc_url( $icon ) . '" alt="" width="22" height="22">' : rasta_theme_icon( 'home' ), get_theme_mod( 'rasta_mobile_nav_c' . $n . '_text', '' ) );
				}
				break;
		}
	}
	return '' !== $out ? $out : $btn( 'rasta-menu', rasta_theme_icon( 'menu' ), __( 'Menu', 'rasta' ) );
}

/* Related products count/columns. */
add_filter(
	'woocommerce_output_related_products_args',
	function ( $args ) {
		$args['columns'] = max( 2, min( 6, absint( rasta_opt_mod( 'related_columns', 4 ) ) ) );
		return $args;
	},
	30
);

/* ---------- Layout, shop, product, account and portfolio options ---------- */

/** Body classes for layout choices that are pure CSS. */
add_filter(
	'body_class',
	function ( $c ) {
		$ctx = 'page';
		if ( function_exists( 'is_woocommerce' ) && ( is_shop() || is_product_taxonomy() ) ) {
			$ctx = 'shop';
		} elseif ( is_singular( 'post' ) ) {
			$ctx = 'post';
		} elseif ( is_home() || is_category() || is_tag() || is_date() || is_author() ) {
			$ctx = 'blog';
		} elseif ( is_post_type_archive( 'rasta_project' ) || is_tax( 'rasta_project_cat' ) ) {
			$ctx = 'portfolio';
		} elseif ( is_singular( 'rasta_project' ) ) {
			$ctx = 'project';
		}
		$c[] = 'rasta-sidebar--' . sanitize_html_class( get_theme_mod( 'rasta_' . $ctx . '_sidebar_size', 'medium' ) );
		if ( is_singular( 'product' ) ) {
			$c[] = 'rasta-product--' . sanitize_html_class( get_theme_mod( 'rasta_product_layout', 'medium' ) );
			$c[] = 'rasta-stock--' . sanitize_html_class( get_theme_mod( 'rasta_stock_design', 'dot' ) );
			if ( get_theme_mod( 'rasta_product_full', 0 ) ) {
				$c[] = 'rasta-product-full';
			}
			if ( get_theme_mod( 'rasta_product_summary_shadow', 0 ) ) {
				$c[] = 'rasta-summary-shadow';
			}
			if ( ! get_theme_mod( 'rasta_gallery_enlarge', 1 ) ) {
				$c[] = 'rasta-no-enlarge';
			}
			if ( 'slider' === get_theme_mod( 'rasta_related_view', 'grid' ) ) {
				$c[] = 'rasta-related-slider';
			}
		}
		if ( get_theme_mod( 'rasta_cat_shadow', 0 ) ) {
			$c[] = 'rasta-cats-shadow';
		}
		if ( 'flat' === get_theme_mod( 'rasta_blog_style', 'bg' ) ) {
			$c[] = 'rasta-blog-flat';
		}
		if ( get_theme_mod( 'rasta_portfolio_full', 0 ) && ( is_post_type_archive( 'rasta_project' ) || is_tax( 'rasta_project_cat' ) ) ) {
			$c[] = 'rasta-portfolio-full';
		}
		$c[] = 'rasta-projects--' . sanitize_html_class( get_theme_mod( 'rasta_portfolio_style', 'below' ) );
		$c[] = 'rasta-preloader--' . sanitize_html_class( get_theme_mod( 'rasta_preloader_scheme', 'dark' ) );
		return $c;
	},
	20
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$stroke = array(
			'light'   => 1.4,
			'regular' => 1.8,
			'bold'    => 2.4,
		);
		$w      = get_theme_mod( 'rasta_icon_weight', 'regular' );
		$css    = '.rasta-icon{stroke-width:' . ( isset( $stroke[ $w ] ) ? $stroke[ $w ] : 1.8 ) . '}';
		if ( 'solid' === get_theme_mod( 'rasta_icon_style', 'line' ) ) {
			$css .= '.rasta-icon{fill:currentColor;fill-opacity:.18}';
		}
		$css .= ':root{--rasta-blog-gap:' . absint( get_theme_mod( 'rasta_blog_spacing', 20 ) ) . 'px;--rasta-projects-gap:' . absint( get_theme_mod( 'rasta_portfolio_spacing', 20 ) ) . 'px}';
		if ( get_theme_mod( 'rasta_elementor_width_sync', 1 ) ) {
			$css .= '.elementor-section.elementor-section-boxed>.elementor-container{max-width:var(--rasta-container)}.e-con{--container-max-width:var(--rasta-container)}';
		}
		wp_add_inline_style( 'rasta', $css );
	},
	21
);

/* Product gallery: zoom / lightbox per "Main image click action". */
add_action(
	'after_setup_theme',
	function () {
		$click = get_theme_mod( 'rasta_gallery_click', 'popup' );
		if ( 'zoom' !== $click ) {
			remove_theme_support( 'wc-product-gallery-zoom' );
		}
		if ( 'popup' !== $click ) {
			remove_theme_support( 'wc-product-gallery-lightbox' );
		}
	},
	20
);

/* Header chosen in the panel (General → Layout, or the single post / product / project header). */
add_filter(
	'rasta_hb_current',
	function ( $current ) {
		$id      = (string) get_theme_mod( 'rasta_header_id', '' );
		$headers = function_exists( 'rasta_hb_headers' ) ? rasta_hb_headers() : array();
		$single  = array(
			'post'          => 'post_header',
			'product'       => 'product_header',
			'rasta_project' => 'project_header',
		);
		foreach ( $single as $type => $mod ) {
			if ( is_singular( $type ) && get_theme_mod( 'rasta_' . $mod, '' ) ) {
				$id = (string) get_theme_mod( 'rasta_' . $mod );
			}
		}
		return '' !== $id && isset( $headers[ $id ] ) ? $headers[ $id ] : $current;
	}
);

add_action(
	'init',
	function () {
		if ( ! get_theme_mod( 'rasta_shop_title', 1 ) ) {
			add_filter( 'woocommerce_show_page_title', '__return_false' );
		}
		if ( get_theme_mod( 'rasta_cat_hide_count', 0 ) ) {
			add_filter( 'woocommerce_subcategory_count_html', '__return_empty_string' );
		}
		if ( ! get_theme_mod( 'rasta_reviews_verified', 1 ) ) {
			add_filter( 'pre_option_woocommerce_review_rating_verification_label', '__return_zero' );
		}
		if ( in_array( get_theme_mod( 'rasta_after_add', 'widget' ), array( 'none', 'popup' ), true ) ) {
			add_filter( 'pre_option_woocommerce_cart_redirect_after_add', '__return_false' );
		}
	}
);

/* Product page extras. */
add_action(
	'woocommerce_single_product_summary',
	function () {
		global $product;
		if ( get_theme_mod( 'rasta_product_attr_table', 0 ) && $product && $product->has_attributes() ) {
			wc_display_product_attributes( $product );
		}
	},
	21
);
add_action(
	'woocommerce_single_product_summary',
	function () {
		global $product;
		if ( ! $product ) {
			return;
		}
		if ( get_theme_mod( 'rasta_product_stock_bar', 0 ) ) {
			echo rasta_stock_bar( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		}
		if ( get_theme_mod( 'rasta_product_countdown', 1 ) ) {
			echo rasta_sale_countdown( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		}
	},
	25
);
add_action(
	'woocommerce_after_single_product_summary',
	function () {
		if ( ! get_theme_mod( 'rasta_product_nav', 1 ) ) {
			return;
		}
		$prev = get_previous_post( true, '', 'product_cat' );
		$next = get_next_post( true, '', 'product_cat' );
		if ( ! $prev && ! $next ) {
			return;
		}
		echo '<nav class="rasta-product-nav" aria-label="' . esc_attr__( 'More products', 'rasta' ) . '">';
		if ( $prev ) {
			echo '<a rel="prev" href="' . esc_url( get_permalink( $prev ) ) . '">‹ ' . esc_html( get_the_title( $prev ) ) . '</a>';
		}
		if ( $next ) {
			echo '<a rel="next" href="' . esc_url( get_permalink( $next ) ) . '">' . esc_html( get_the_title( $next ) ) . ' ›</a>';
		}
		echo '</nav>';
	},
	5
);

/* Product card extras. */
add_action(
	'woocommerce_after_shop_loop_item_title',
	function () {
		global $product;
		if ( ! $product ) {
			return;
		}
		if ( get_theme_mod( 'rasta_card_brand', 0 ) && function_exists( 'rasta_ts_brand_html' ) ) {
			echo rasta_ts_brand_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( get_theme_mod( 'rasta_card_sku', 0 ) && $product->get_sku() ) {
			echo '<span class="rasta-card-sku">' . esc_html( $product->get_sku() ) . '</span>';
		}
		if ( get_theme_mod( 'rasta_card_empty_stars', 0 ) && ! $product->get_rating_count() ) {
			echo '<div class="star-rating" role="img" aria-label="' . esc_attr__( 'Not rated yet', 'rasta' ) . '"><span style="width:0"></span></div>';
		}
		if ( get_theme_mod( 'rasta_card_reviews', 0 ) && $product->get_review_count() ) {
			/* translators: %d: reviews */
			echo '<span class="rasta-card-reviews">' . esc_html( sprintf( _n( '%d review', '%d reviews', $product->get_review_count(), 'rasta' ), $product->get_review_count() ) ) . '</span>';
		}
		if ( get_theme_mod( 'rasta_card_stock', 0 ) ) {
			echo wc_get_stock_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( get_theme_mod( 'rasta_card_stock_bar', 0 ) ) {
			echo rasta_stock_bar( $product ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( get_theme_mod( 'rasta_card_countdown', 0 ) ) {
			echo rasta_sale_countdown( $product ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	},
	7
);
add_filter(
	'woocommerce_loop_add_to_cart_link',
	function ( $html, $product ) {
		if ( get_theme_mod( 'rasta_card_qty', 0 ) && $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() && ! $product->is_sold_individually() ) {
			$html = '<form class="rasta-card-qty cart" action="' . esc_url( $product->add_to_cart_url() ) . '" method="post" enctype="multipart/form-data">' . woocommerce_quantity_input( array( 'min_value' => 1 ), $product, false ) . '<button type="submit" name="add-to-cart" value="' . esc_attr( $product->get_id() ) . '" class="button">' . esc_html( $product->add_to_cart_text() ) . '</button></form>';
		}
		return $html;
	},
	10,
	2
);

/** Stock progress bar: sold vs. sold + remaining stock (managed stock only). */
function rasta_stock_bar( $product ) {
	$stock = $product->managing_stock() ? (int) $product->get_stock_quantity() : 0;
	$sold  = (int) $product->get_total_sales();
	if ( $stock <= 0 ) {
		return '';
	}
	$pct = (int) round( $sold / max( 1, $sold + $stock ) * 100 );
	/* translators: 1: sold, 2: available */
	return '<div class="rasta-stock-bar"><span>' . esc_html( sprintf( __( 'Sold: %1$d · Available: %2$d', 'rasta' ), $sold, $stock ) ) . '</span><i style="--p:' . esc_attr( $pct ) . '%"></i></div>';
}

/** Countdown to the scheduled sale end date. */
function rasta_sale_countdown( $product ) {
	$end = $product->is_on_sale() && $product->get_date_on_sale_to() ? $product->get_date_on_sale_to()->getTimestamp() : 0;
	if ( $end <= time() ) {
		return '';
	}
	return '<div class="rasta-countdown" data-end="' . esc_attr( $end ) . '" aria-label="' . esc_attr__( 'Offer ends in', 'rasta' ) . '"></div>';
}

add_action(
	'wp_footer',
	function () {
		echo "<script>(function(){var els=document.querySelectorAll('.rasta-countdown[data-end]');if(!els.length)return;function p(n){return(n<10?'0':'')+n}function t(){var now=Date.now()/1000;els.forEach(function(e){var s=Math.max(0,Math.floor(e.getAttribute('data-end')-now));e.textContent=Math.floor(s/86400)+':'+p(Math.floor(s%86400/3600))+':'+p(Math.floor(s%3600/60))+':'+p(s%60);});}t();setInterval(t,1000);})();</script>";
	},
	50
);

/* My account: dashboard icons, login / register texts and titles, tabs. */
add_action(
	'woocommerce_account_dashboard',
	function () {
		if ( ! get_theme_mod( 'rasta_account_icons', 1 ) || ! function_exists( 'wc_get_account_menu_items' ) ) {
			return;
		}
		echo '<ul class="rasta-account-tiles">';
		foreach ( wc_get_account_menu_items() as $endpoint => $label ) {
			if ( 'dashboard' !== $endpoint ) {
				echo '<li><a href="' . esc_url( wc_get_account_endpoint_url( $endpoint ) ) . '" class="rasta-account-tiles__' . esc_attr( sanitize_html_class( $endpoint ) ) . '">' . esc_html( $label ) . '</a></li>';
			}
		}
		echo '</ul>';
	}
);
add_action(
	'woocommerce_login_form_start',
	function () {
		$t = (string) get_theme_mod( 'rasta_login_text', '' );
		if ( '' !== trim( $t ) ) {
			echo '<div class="rasta-form-intro">' . wp_kses_post( wpautop( $t ) ) . '</div>';
		}
	}
);
add_action(
	'woocommerce_register_form_start',
	function () {
		$t = (string) get_theme_mod( 'rasta_register_text', '' );
		if ( '' !== trim( $t ) ) {
			echo '<div class="rasta-form-intro">' . wp_kses_post( wpautop( $t ) ) . '</div>';
		}
	}
);
add_filter(
	'gettext_woocommerce',
	function ( $tr, $text ) {
		if ( ! did_action( 'woocommerce_before_customer_login_form' ) || did_action( 'woocommerce_after_customer_login_form' ) ) {
			return $tr;
		}
		if ( 'Login' === $text && get_theme_mod( 'rasta_login_title', '' ) ) {
			return get_theme_mod( 'rasta_login_title' );
		}
		if ( 'Register' === $text && get_theme_mod( 'rasta_register_title', '' ) ) {
			return get_theme_mod( 'rasta_register_title' );
		}
		return $tr;
	},
	10,
	2
);
add_action(
	'woocommerce_after_customer_login_form',
	function () {
		if ( get_theme_mod( 'rasta_login_tabs', 1 ) && 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) {
			echo "<script>(function(){var w=document.getElementById('customer_login');if(!w)return;var c=w.querySelectorAll(':scope > .u-column1, :scope > .u-column2');if(c.length<2)return;w.classList.add('rasta-login-tabs');var nav=document.createElement('div');nav.className='rasta-login-tabs__nav';nav.setAttribute('role','tablist');c.forEach(function(col,i){var h=col.querySelector('h2');var b=document.createElement('button');b.type='button';b.setAttribute('role','tab');b.textContent=h?h.textContent:'';b.onclick=function(){c.forEach(function(x,j){x.hidden=j!==i;nav.children[j].setAttribute('aria-selected',j===i);});};nav.appendChild(b);if(h)h.hidden=true;});w.insertBefore(nav,w.firstChild);nav.children[0].click();})();</script>";
		}
	}
);

/* Portfolio archive query. */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() || ! ( $q->is_post_type_archive( 'rasta_project' ) || $q->is_tax( 'rasta_project_cat' ) ) ) {
			return;
		}
		$q->set( 'posts_per_page', max( 1, absint( get_theme_mod( 'rasta_portfolio_per_page', 12 ) ) ) );
		$by = get_theme_mod( 'rasta_portfolio_orderby', 'date' );
		$q->set( 'orderby', in_array( $by, array( 'date', 'title', 'menu_order', 'rand' ), true ) ? $by : 'date' );
		$q->set( 'order', 'ASC' === get_theme_mod( 'rasta_portfolio_order', 'DESC' ) ? 'ASC' : 'DESC' );
	}
);

/* ---------- Sliders, scrollbars, cards, reviews, widgets (CSS-only options) ---------- */
add_action(
	'wp_enqueue_scripts',
	function () {
		$c   = 'rasta_css_color';
		$css = '';
		$sz  = absint( get_theme_mod( 'rasta_arrows_size', 40 ) );
		$arr = '.rasta-slider__arrow{inline-size:' . $sz . 'px;block-size:' . $sz . 'px;font-size:' . round( $sz * .6 ) . 'px;';
		$arr .= $c( get_theme_mod( 'rasta_arrows_color', '' ) ) ? 'color:' . $c( get_theme_mod( 'rasta_arrows_color' ) ) . ';' : '';
		$arr .= $c( get_theme_mod( 'rasta_arrows_bg', '' ) ) ? 'background:' . $c( get_theme_mod( 'rasta_arrows_bg' ) ) . ';' : '';
		$css .= $arr . '}';
		$hov  = ( $c( get_theme_mod( 'rasta_arrows_color_hover', '' ) ) ? 'color:' . $c( get_theme_mod( 'rasta_arrows_color_hover' ) ) . ';' : '' ) . ( $c( get_theme_mod( 'rasta_arrows_bg_hover', '' ) ) ? 'background:' . $c( get_theme_mod( 'rasta_arrows_bg_hover' ) ) . ';' : '' );
		$css .= $hov ? '.rasta-slider__arrow:hover,.rasta-slider__arrow:focus-visible{' . $hov . '}' : '';
		$off  = (int) get_theme_mod( 'rasta_arrows_offset', 0 );
		if ( 'together' === get_theme_mod( 'rasta_arrows_position', 'sep' ) ) {
			$css .= '.rasta-slider__arrow{inset-block-start:auto;inset-block-end:14px;transform:none}.rasta-slider__arrow--prev{inset-inline-start:auto;inset-inline-end:' . ( 20 + $sz ) . 'px}.rasta-slider__arrow--next{inset-inline-end:12px}[dir="rtl"] .rasta-slider__arrow{transform:scaleX(-1)}';
		} elseif ( $off ) {
			$css .= '.rasta-slider__arrow--prev{inset-inline-start:' . ( 12 + $off ) . 'px}.rasta-slider__arrow--next{inset-inline-end:' . ( 12 + $off ) . 'px}';
		}
		if ( 'arrow' === get_theme_mod( 'rasta_arrows_icon', 'chevron' ) ) {
			$css .= '.rasta-slider__arrow{font-size:0}.rasta-slider__arrow--prev::before{content:"\2190";font-size:' . round( $sz * .5 ) . 'px}.rasta-slider__arrow--next::before{content:"\2192";font-size:' . round( $sz * .5 ) . 'px}';
		}
		$ds   = absint( get_theme_mod( 'rasta_dots_size', 8 ) );
		$css .= '.rasta-slider__dots button{inline-size:' . $ds . 'px;block-size:' . $ds . 'px;' . ( $c( get_theme_mod( 'rasta_dots_bg', '' ) ) ? 'background:' . $c( get_theme_mod( 'rasta_dots_bg' ) ) : '' ) . '}.rasta-slider__dots button[aria-current="true"]{inline-size:' . ( $ds * 3 ) . 'px;' . ( $c( get_theme_mod( 'rasta_dots_active', '' ) ) ? 'background:' . $c( get_theme_mod( 'rasta_dots_active' ) ) : '' ) . '}';
		$sh   = absint( get_theme_mod( 'rasta_scrollbar_height', 4 ) );
		$sbg  = $c( get_theme_mod( 'rasta_scrollbar_bg', '' ) );
		$sdr  = $c( get_theme_mod( 'rasta_scrollbar_drag', '' ) );
		$sel  = '.rasta-related-slider .related ul.products,.rasta-scroll';
		$css .= $sel . '{scrollbar-width:thin;' . ( $sdr ? 'scrollbar-color:' . $sdr . ' ' . ( $sbg ? $sbg : 'transparent' ) : '' ) . '}';
		$css .= '.rasta-related-slider .related ul.products::-webkit-scrollbar,.rasta-scroll::-webkit-scrollbar{block-size:' . $sh . 'px;' . ( $sbg ? 'background:' . $sbg : '' ) . '}';
		$css .= $sdr ? '.rasta-related-slider .related ul.products::-webkit-scrollbar-thumb,.rasta-scroll::-webkit-scrollbar-thumb{background:' . $sdr . ';border-radius:' . $sh . 'px}' : '';
		$fd = function_exists( 'rasta_ts' ) ? (string) rasta_ts( 'font_display', 'swap' ) : 'swap';
		if ( 'swap' !== $fd && in_array( $fd, array( 'auto', 'block', 'fallback', 'optional' ), true ) ) {
			$css .= '@font-face{font-family:Vazirmatn;src:url(' . esc_url( get_template_directory_uri() . '/assets/fonts/Vazirmatn-Variable.woff2' ) . ') format("woff2");font-weight:100 900;font-display:' . $fd . '}';
		}
		wp_add_inline_style( 'rasta', $css );
	},
	22
);

add_filter(
	'body_class',
	function ( $c ) {
		$scheme = get_theme_mod( 'rasta_card_scheme', '' );
		if ( $scheme ) {
			$c[] = 'rasta-card-scheme--' . sanitize_html_class( $scheme );
		}
		if ( get_theme_mod( 'rasta_post_gallery_justified', 0 ) ) {
			$c[] = 'rasta-gallery-justified';
		}
		if ( '2' === (string) get_theme_mod( 'rasta_reviews_columns', '1' ) ) {
			$c[] = 'rasta-reviews-2col';
		}
		$ctx = is_singular( 'post' ) ? 'post' : ( is_singular( 'rasta_project' ) ? 'project' : ( is_post_type_archive( 'rasta_project' ) || is_tax( 'rasta_project_cat' ) ? 'portfolio' : ( is_home() || is_archive() ? 'blog' : ( is_page() ? 'page' : '' ) ) ) );
		if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
			$ctx = '';
		}
		if ( $ctx && get_theme_mod( 'rasta_' . $ctx . '_offcanvas', 0 ) ) {
			$c[] = 'rasta-offcanvas-sidebar';
		}
		return $c;
	},
	21
);

/** Sidebar position for single posts, projects and the portfolio archive ('' = no sidebar). */
function rasta_context_sidebar( $ctx, $default = 'none' ) {
	$side = (string) get_theme_mod( 'rasta_' . $ctx . '_sidebar', $default );
	return in_array( $side, array( 'start', 'end' ), true ) && is_active_sidebar( 'sidebar-1' ) ? $side : '';
}

/* Sticky navigation, filters button, and settings for the front-end script. */
add_action(
	'wp_footer',
	function () {
		$title = (string) get_theme_mod( 'rasta_sticky_nav_title', __( 'Browse categories', 'rasta' ) );
		$menu  = absint( get_theme_mod( 'rasta_sticky_nav_menu', 0 ) );
		$block = 'block' === get_theme_mod( 'rasta_sticky_nav_type', 'text' ) ? absint( get_theme_mod( 'rasta_sticky_nav_block', 0 ) ) : 0;
		$text  = 'block' === get_theme_mod( 'rasta_sticky_nav_type', 'text' ) ? '' : trim( (string) get_theme_mod( 'rasta_sticky_nav_text', '' ) );
		if ( ( $menu || $block || '' !== $text ) ) {
			echo '<aside id="rasta-sticky-nav" class="rasta-drawer rasta-drawer--start" hidden aria-label="' . esc_attr( $title ) . '"><div class="rasta-drawer__head"><strong>' . esc_html( $title ) . '</strong><button type="button" class="rasta-drawer__close" data-rasta-close aria-label="' . esc_attr__( 'Close', 'rasta' ) . '">' . rasta_theme_icon( 'close' ) . '</button></div><div class="rasta-drawer__body">'; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( $menu ) {
				wp_nav_menu(
					array(
						'menu'        => $menu,
						'container'   => false,
						'menu_class'  => 'rasta-sticky-nav__menu',
						'fallback_cb' => false,
					)
				);
			}
			if ( $block && function_exists( 'rasta_layout_html' ) ) {
				echo rasta_layout_html( $block ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered layout.
			} elseif ( '' !== $text ) {
				echo '<div class="rasta-sticky-nav__text">' . wp_kses_post( wpautop( $text ) ) . '</div>';
			}
			echo '</div></aside>';
		}
		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) && is_active_sidebar( 'shop' ) && 'drawer' === rasta_theme_mod( 'shop_sidebar' ) && get_theme_mod( 'rasta_shop_sidebar_sticky_btn', 1 ) ) {
			echo '<button type="button" class="rasta-filters-fab" data-rasta-open="rasta-filters" aria-label="' . esc_attr__( 'Filters', 'rasta' ) . '">' . rasta_theme_icon( 'filter' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		$js = array(
			'sidebar'    => __( 'Sidebar', 'rasta' ),
			'catsAcc'    => (bool) get_theme_mod( 'rasta_widget_cats_accordion', 1 ),
			'collapse'   => 'all' === get_theme_mod( 'rasta_widget_collapse', 'none' ),
			'ajaxShop'   => (bool) get_theme_mod( 'rasta_ajax_shop', 1 ) && function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ),
			'ajaxTop'    => (bool) get_theme_mod( 'rasta_shop_ajax_top', 1 ),
			'ajaxSingle' => (bool) get_theme_mod( 'rasta_ajax_add_single', 1 ) && is_singular( 'product' ),
			'miniQty'    => (bool) get_theme_mod( 'rasta_minicart_qty', 1 ),
			'cartUrl'    => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
			'cartNonce'  => function_exists( 'wc_get_cart_url' ) ? wp_create_nonce( 'woocommerce-cart' ) : '',
		);
		echo '<script>window.rastaOpts=' . wp_json_encode( $js ) . ';</script>'; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	4
);

/* Quantity input in the mini cart. */
add_filter(
	'woocommerce_widget_cart_item_quantity',
	function ( $html, $item, $key ) {
		if ( ! get_theme_mod( 'rasta_minicart_qty', 1 ) || empty( $item['data'] ) || $item['data']->is_sold_individually() ) {
			return $html;
		}
		$max = $item['data']->get_max_purchase_quantity();
		return '<span class="rasta-mini-qty"><input type="number" min="0" step="1"' . ( $max > 0 ? ' max="' . esc_attr( $max ) . '"' : '' ) . ' value="' . esc_attr( $item['quantity'] ) . '" data-key="' . esc_attr( $key ) . '" aria-label="' . esc_attr__( 'Quantity', 'rasta' ) . '"> × ' . WC()->cart->get_product_price( $item['data'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- price HTML from WooCommerce.
	},
	10,
	3
);

/* Filters area above the products. */
add_action(
	'woocommerce_before_shop_loop',
	function () {
		if ( ! get_theme_mod( 'rasta_filters_area', 0 ) ) {
			return;
		}
		$block = 'block' === get_theme_mod( 'rasta_filters_type', 'widgets' ) ? absint( get_theme_mod( 'rasta_filters_block', 0 ) ) : 0;
		if ( ! $block && ! is_active_sidebar( 'shop' ) ) {
			return;
		}
		$open = (bool) get_theme_mod( 'rasta_filters_open', 0 );
		echo '<button type="button" class="button rasta-filters-toggle" aria-expanded="' . ( $open ? 'true' : 'false' ) . '" aria-controls="rasta-filters-area">' . rasta_theme_icon( 'filter' ) . ' ' . esc_html__( 'Filters', 'rasta' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<div id="rasta-filters-area" class="rasta-filters-area" style="--rasta-fcols:' . esc_attr( max( 1, min( 6, absint( get_theme_mod( 'rasta_filters_columns', 3 ) ) ) ) ) . '"' . ( $open ? '' : ' hidden' ) . '>';
		if ( $block && function_exists( 'rasta_layout_html' ) ) {
			echo rasta_layout_html( $block ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered layout.
		} else {
			dynamic_sidebar( 'shop' );
		}
		echo '</div>';
	},
	16
);

/* Subcategories under the shop page title. */
add_action(
	'woocommerce_archive_description',
	function () {
		if ( ! get_theme_mod( 'rasta_shop_title_cats', 0 ) ) {
			return;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => is_product_category() ? get_queried_object_id() : 0,
				'hide_empty' => true,
				'number'     => 20,
			)
		);
		if ( is_wp_error( $terms ) || ! $terms ) {
			return;
		}
		echo '<nav class="rasta-title-cats rasta-scroll" aria-label="' . esc_attr__( 'Categories', 'rasta' ) . '">';
		foreach ( $terms as $t ) {
			echo '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . ' <small>' . esc_html( $t->count ) . '</small></a>';
		}
		echo '</nav>';
	},
	5
);

/* Reviews: separate section instead of a tab, rating summary above the list. */
add_filter(
	'woocommerce_product_tabs',
	function ( $tabs ) {
		if ( 'separate' === get_theme_mod( 'rasta_reviews_location', 'tabs' ) ) {
			unset( $tabs['reviews'] );
		} elseif ( isset( $tabs['reviews'] ) ) {
			$tabs['reviews']['callback'] = 'rasta_reviews_output';
		}
		return $tabs;
	},
	120
);
add_action(
	'woocommerce_after_single_product_summary',
	function () {
		if ( 'separate' === get_theme_mod( 'rasta_reviews_location', 'tabs' ) && comments_open() ) {
			echo '<section class="rasta-reviews-section">';
			rasta_reviews_output();
			echo '</section>';
		}
	},
	12
);

/** Rating summary (when enabled) followed by WooCommerce's reviews template. */
function rasta_reviews_output() {
	global $product;
	do_action( 'rasta_before_reviews' );
	if ( get_theme_mod( 'rasta_reviews_summary', 1 ) && $product && $product->get_review_count() ) {
		$counts = $product->get_rating_counts();
		$total  = max( 1, array_sum( $counts ) );
		echo '<div class="rasta-rating-summary"><div class="rasta-rating-summary__avg"><strong>' . esc_html( number_format_i18n( (float) $product->get_average_rating(), 1 ) ) . '</strong>' . wc_get_rating_html( $product->get_average_rating() ) . '<span>' . esc_html( sprintf( /* translators: %d: reviews */ _n( '%d review', '%d reviews', $product->get_review_count(), 'rasta' ), $product->get_review_count() ) ) . '</span></div><ul>'; // phpcs:ignore WordPress.Security.EscapeOutput -- rating HTML from WooCommerce.
		for ( $i = 5; $i >= 1; $i-- ) {
			$n = isset( $counts[ $i ] ) ? (int) $counts[ $i ] : 0;
			echo '<li><span>' . esc_html( $i ) . ' ★</span><i style="--p:' . esc_attr( round( $n / $total * 100 ) ) . '%"></i><span>' . esc_html( $n ) . '</span></li>';
		}
		echo '</ul></div>';
	}
	comments_template();
}

/* Product card built from a layout (Shop → Product card → Custom). */
add_filter(
	'rasta_layout_for',
	function ( $id, $type ) {
		if ( 'product_loop' === $type && 'custom' === get_theme_mod( 'rasta_card_layout_type', 'predefined' ) && get_theme_mod( 'rasta_card_layout', 0 ) ) {
			return absint( get_theme_mod( 'rasta_card_layout' ) );
		}
		return $id;
	},
	10,
	2
);

/** "Load more" button for blog / portfolio lists (the JS reads the next link from the core pagination). */
function rasta_load_more_button( $ctx ) {
	$mode = get_theme_mod( 'rasta_' . $ctx . '_pagination', 'numbers' );
	if ( in_array( $mode, array( 'more', 'infinite' ), true ) && get_next_posts_link() ) {
		echo '<div class="rasta-load-more"><button type="button" class="button" data-rasta-more data-mode="' . esc_attr( $mode ) . '">' . esc_html__( 'Load more', 'rasta' ) . '</button></div>';
	}
}

/* Portfolio page: archive links point to the chosen page, which lists the projects. */
add_filter(
	'post_type_archive_link',
	function ( $link, $type ) {
		$page = absint( get_theme_mod( 'rasta_portfolio_page', 0 ) );
		return 'rasta_project' === $type && $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : $link;
	},
	10,
	2
);
add_filter(
	'the_content',
	function ( $content ) {
		$page = absint( get_theme_mod( 'rasta_portfolio_page', 0 ) );
		if ( $page && is_page( $page ) && in_the_loop() && is_main_query() && shortcode_exists( 'rasta_portfolio' ) && false === strpos( $content, 'rasta-projects' ) ) {
			$content .= do_shortcode( '[rasta_portfolio limit="' . absint( get_theme_mod( 'rasta_portfolio_per_page', 12 ) ) . '"]' );
		}
		return $content;
	},
	30
);
