<?php
/**
 * Rasta theme bootstrap. Presentation only — features live in the Rasta Core plugin.
 */

defined( 'ABSPATH' ) || exit;

define( 'RASTA_THEME_VERSION', '1.4.0' );

require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/options-output.php';
require get_template_directory() . '/inc/template-tags.php';
require get_template_directory() . '/inc/header-builder.php';
if ( class_exists( 'WooCommerce' ) ) {
	require get_template_directory() . '/inc/woocommerce.php';
}

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'rasta', get_template_directory() . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 80,
				'width'       => 240,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		add_theme_support( 'custom-background', array( 'default-color' => 'ffffff' ) );
		add_theme_support( 'woocommerce' );
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );

		register_nav_menus(
			array(
				'primary'   => __( 'Primary menu', 'rasta' ),
				'secondary' => __( 'Secondary menu', 'rasta' ),
				'mobile'    => __( 'Mobile menu', 'rasta' ),
				'footer'  => __( 'Footer menu', 'rasta' ),
			)
		);

		$GLOBALS['content_width'] = 1200;
	}
);

add_action(
	'widgets_init',
	function () {
		$common = array(
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h3 class="widget-title">',
			'after_title'   => '</h3>',
		);
		register_sidebar( array_merge( $common, array( 'id' => 'sidebar-1', 'name' => __( 'Blog sidebar', 'rasta' ) ) ) );
		register_sidebar( array_merge( $common, array( 'id' => 'shop', 'name' => __( 'Shop filters', 'rasta' ), 'description' => __( 'Shown in the off-canvas filter panel on shop pages.', 'rasta' ) ) ) );
		for ( $i = 1; $i <= 4; $i++ ) {
			/* translators: %d: column number */
			register_sidebar( array_merge( $common, array( 'id' => 'footer-' . $i, 'name' => sprintf( __( 'Footer column %d', 'rasta' ), $i ) ) ) );
		}
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$uri = get_template_directory_uri();
		wp_enqueue_style( 'rasta', $uri . '/assets/css/main.css', array(), RASTA_THEME_VERSION . '.' . (int) @filemtime( get_template_directory() . '/assets/css/main.css' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		wp_add_inline_style( 'rasta', rasta_theme_css_vars() );
		wp_enqueue_script( 'rasta', $uri . '/assets/js/main.js', array(), RASTA_THEME_VERSION . '.' . (int) @filemtime( get_template_directory() . '/assets/js/main.js' ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		wp_localize_script(
			'rasta',
			'rastaTheme',
			array(
				'search'  => apply_filters( 'rasta_live_search_enabled', false ) ? admin_url( 'admin-ajax.php?action=rasta_search' ) : '',
				'noItems'    => __( 'No products found.', 'rasta' ),
				'pagination' => rasta_theme_mod( 'shop_pagination' ),
				'cartDrawer' => (bool) rasta_theme_mod( 'cart_drawer' ),
				'openOnAdd'  => (bool) rasta_theme_mod( 'cart_open_on_add' ),
				'afterAdd'   => (string) get_theme_mod( 'rasta_after_add', 'widget' ),
				'autoHide'   => (bool) get_theme_mod( 'rasta_cart_autohide', 0 ),
				'added'      => __( 'Added to cart', 'rasta' ),
				'viewCart'   => __( 'View cart', 'rasta' ),
				'cartUrl'    => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
				'loadMore'   => __( 'Load more', 'rasta' ),
				'loading'    => __( 'Loading…', 'rasta' ),
			)
		);
		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
);

// Preload the bundled font (it is used above the fold).
add_action(
	'wp_head',
	function () {
		if ( ( ! function_exists( 'rasta_ts' ) || rasta_ts( 'perf_preload_font', 1 ) ) && in_array( 'vazirmatn', array( rasta_theme_mod( 'font' ), rasta_theme_mod( 'heading_font' ) ), true ) ) {
			echo '<link rel="preload" href="' . esc_url( get_template_directory_uri() . '/assets/fonts/Vazirmatn-Variable.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		}
	},
	1
);

/**
 * CSS custom properties from Customizer settings.
 */
function rasta_theme_css_vars() {
	$hex    = function ( $name ) {
		return sanitize_hex_color( (string) rasta_theme_mod( $name ) );
	};
	$custom = rasta_theme_mod( 'font_url' ) && rasta_theme_mod( 'font_name' ) ? '"' . str_replace( array( '"', '\\', ';', '}' ), '', rasta_theme_mod( 'font_name' ) ) . '"' : '';
	$stack  = function ( $choice ) use ( $custom ) {
		if ( 'system' === $choice || ( 'custom' === $choice && ! $custom ) ) {
			return 'system-ui, -apple-system, "Segoe UI", Tahoma, sans-serif';
		}
		return ( 'custom' === $choice ? $custom : 'Vazirmatn' ) . ', system-ui, Tahoma, sans-serif';
	};
	$body    = rasta_theme_mod( 'font' );
	$heading = 'same' === rasta_theme_mod( 'heading_font' ) ? $body : rasta_theme_mod( 'heading_font' );
	$primary = $hex( 'primary' );
	$link    = sanitize_hex_color( (string) rasta_theme_mod( 'link_color' ) );
	$vars    = array(
		'--rasta-primary'        => $primary,
		'--rasta-accent'         => $hex( 'accent' ),
		'--rasta-text'           => $hex( 'text_color' ),
		'--rasta-heading'        => $hex( 'heading_color' ),
		'--rasta-link'           => $link ? $link : $primary,
		'--rasta-container'      => max( 720, absint( rasta_theme_mod( 'container' ) ) ) . 'px',
		'--rasta-radius'         => absint( rasta_theme_mod( 'radius' ) ) . 'px',
		'--rasta-btn-radius'     => absint( rasta_theme_mod( 'button_radius' ) ) . 'px',
		'--rasta-font'           => $stack( $body ),
		'--rasta-heading-font'   => $stack( $heading ),
		'--rasta-font-size'      => max( 12, min( 22, absint( rasta_theme_mod( 'font_size' ) ) ) ) . 'px',
		'--rasta-line-height'    => rasta_theme_sanitize_float( rasta_theme_mod( 'line_height' ) ),
		'--rasta-heading-weight' => absint( rasta_theme_mod( 'heading_weight' ) ),
		'--rasta-title-bg'       => $hex( 'title_bg' ),
		'--rasta-footer-bg'      => $hex( 'footer_bg' ),
		'--rasta-cols-mobile'    => max( 1, min( 2, absint( rasta_theme_mod( 'shop_columns_m' ) ) ) ),
		'--rasta-blog-cols'      => max( 2, min( 4, absint( rasta_theme_mod( 'blog_columns' ) ) ) ),
		'--rasta-primary-soft'   => "color-mix(in srgb,{$primary} 10%,#fff)",
	);
	$css = ':root{';
	foreach ( $vars as $k => $v ) {
		$css .= $k . ':' . $v . ';';
	}
	$css .= '}';
	if ( rasta_theme_mod( 'title_image' ) ) {
		$css .= '.rasta-page-title{background-image:url("' . esc_url_raw( rasta_theme_mod( 'title_image' ) ) . '")}';
	}
	if ( $custom ) {
		$css .= '@font-face{font-family:' . $custom . ';src:url("' . esc_url_raw( rasta_theme_mod( 'font_url' ) ) . '") format("woff2");font-weight:100 900;font-display:swap}';
	}
	return $css;
}

/**
 * Print a Rasta Core layout (header/footer built with Elementor) if one is assigned. Returns true if printed.
 */
function rasta_theme_layout( $type ) {
	if ( ! function_exists( 'rasta_layout_html' ) ) {
		return false;
	}
	// A layout with matching display conditions wins over the one picked in the Customizer.
	$id = function_exists( 'rasta_layout_for' ) ? rasta_layout_for( $type ) : 0;
	$id = $id ? $id : absint( get_theme_mod( 'rasta_' . $type . '_layout', 0 ) );
	if ( ! $id ) {
		return false;
	}
	$html = rasta_layout_html( $id );
	if ( '' === $html ) {
		return false;
	}
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered post content.
	return true;
}

/**
 * Inline SVG icons (no icon font to download).
 */
function rasta_theme_icon( $name ) {
	$paths = array(
		'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'cart'    => '<path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.5L21 8H6"/><circle cx="10" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/>',
		'menu'    => '<path d="M4 6h16M4 12h16M4 18h16"/>',
		'close'   => '<path d="M6 6l12 12M18 6 6 18"/>',
		'home'    => '<path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/>',
		'store'   => '<path d="M4 9h16l-1-5H5L4 9Z"/><path d="M5 9v11h14V9"/><path d="M10 20v-6h4v6"/>',
		'filter'  => '<path d="M4 5h16l-6 8v6l-4-2v-4L4 5Z"/>',
		'heart'   => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/>',
		'compare' => '<path d="M7 4v13M7 4 4 7M7 4l3 3M17 20V7M17 20l-3-3M17 20l3-3"/>',
		'phone'   => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
		'mail'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'up'      => '<path d="m6 15 6-6 6 6"/>',
		'grid'    => '<rect x="4" y="4" width="7" height="7"/><rect x="13" y="4" width="7" height="7"/><rect x="4" y="13" width="7" height="7"/><rect x="13" y="13" width="7" height="7"/>',
		'list'    => '<path d="M9 6h11M9 12h11M9 18h11M4 6h1M4 12h1M4 18h1"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="rasta-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[ $name ] . '</svg>';
}

function rasta_theme_search_form() {
	$wc  = class_exists( 'WooCommerce' );
	$id  = 'rasta-s-' . wp_unique_id();
	$cat = $wc && apply_filters( 'rasta_search_categories', false );
	?>
	<form role="search" method="get" class="rasta-search<?php echo $cat ? ' rasta-search--cats' : ''; ?>" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Search', 'rasta' ); ?></label>
		<?php
		if ( $cat ) {
			wp_dropdown_categories(
				array(
					'taxonomy'        => 'product_cat',
					'name'            => 'product_cat',
					'value_field'     => 'slug',
					'show_option_none'  => __( 'All categories', 'rasta' ),
					'option_none_value' => '',
					'hide_empty'      => true,
					'depth'           => 1,
					'hierarchical'    => true,
					'selected'        => isset( $_GET['product_cat'] ) ? sanitize_title( wp_unslash( $_GET['product_cat'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
					'class'           => 'rasta-search__cat',
					'id'              => $id . '-cat',
				)
			);
		}
		?>
		<input type="search" id="<?php echo esc_attr( $id ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php echo esc_attr( $wc ? __( 'Search products…', 'rasta' ) : __( 'Search…', 'rasta' ) ); ?>" autocomplete="off">
		<?php if ( $wc ) : ?><input type="hidden" name="post_type" value="product"><?php endif; ?>
		<button type="submit" aria-label="<?php esc_attr_e( 'Search', 'rasta' ); ?>"><?php echo rasta_theme_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<div class="rasta-search__results" hidden></div>
		<?php do_action( 'rasta_search_form_end' ); ?>
	</form>
	<?php
}

function rasta_theme_posted_on() {
	printf(
		'<span class="entry-meta"><time datetime="%1$s">%2$s</time> · %3$s</span>',
		esc_attr( get_the_date( 'c' ) ),
		esc_html( function_exists( 'rasta_display_date' ) ? rasta_display_date( get_post_time( 'U', true ) ) : get_the_date() ),
		esc_html( get_the_author() )
	);
}

add_filter(
	'body_class',
	function ( $classes ) {
		$classes[] = 'rasta-header--' . sanitize_html_class( get_theme_mod( 'rasta_header_preset', 'classic' ) );
		$classes[] = 'rasta-site--' . sanitize_html_class( rasta_theme_mod( 'site_layout' ) );
		$classes[] = 'rasta-thumbs--' . sanitize_html_class( rasta_theme_mod( 'gallery_thumbs' ) );
		if ( 'accordion' === rasta_theme_mod( 'product_tabs' ) ) {
			$classes[] = 'rasta-tabs--accordion';
		}
		if ( rasta_theme_mod( 'transparent_home' ) && is_front_page() ) {
			$classes[] = 'rasta-transparent-header';
		}
		if ( get_theme_mod( 'rasta_sticky_header', true ) ) {
			$classes[] = 'rasta-sticky';
		}
		if ( get_theme_mod( 'rasta_mobile_nav', true ) ) {
			$classes[] = 'rasta-has-bottom-nav';
		}
		return $classes;
	}
);
