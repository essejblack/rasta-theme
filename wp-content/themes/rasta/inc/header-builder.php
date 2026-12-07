<?php
/**
 * Header builder (Appearance → Header builder): drag elements into desktop and mobile rows
 * (top / main / bottom × start / center / end). Several headers can exist; each has a display condition.
 * Stored in the theme mod `rasta_headers` (list of headers, see rasta_hb_sanitize()).
 * When no header applies, header.php falls back to the Customizer presets.
 */

defined( 'ABSPATH' ) || exit;

function rasta_hb_elements() {
	$el = array(
		'logo'           => __( 'Logo', 'rasta' ),
		'menu'           => __( 'Main menu', 'rasta' ),
		'secondary_menu' => __( 'Secondary menu', 'rasta' ),
		'search'         => __( 'Search', 'rasta' ),
		'mobile_toggle'  => __( 'Mobile menu button', 'rasta' ),
		'text'           => __( 'Text', 'rasta' ),
		'button'         => __( 'Button', 'rasta' ),
		'info'           => __( 'Phone / email', 'rasta' ),
		'social'         => __( 'Social icons', 'rasta' ),
		'html_block'     => __( 'HTML block', 'rasta' ),
		'divider'        => __( 'Divider', 'rasta' ),
		'space'          => __( 'Space', 'rasta' ),
		'sticky_nav'     => __( 'Sticky navigation', 'rasta' ),
	);
	if ( class_exists( 'WooCommerce' ) ) {
		$el += array(
			'categories' => __( 'Product categories', 'rasta' ),
			'account'    => __( 'Account', 'rasta' ),
			'wishlist'   => __( 'Wishlist', 'rasta' ),
			'compare'    => __( 'Compare', 'rasta' ),
			'cart'       => __( 'Cart', 'rasta' ),
		);
	}
	return $el;
}

function rasta_hb_rules() {
	return array(
		'all'     => __( 'Whole site', 'rasta' ),
		'front'   => __( 'Front page', 'rasta' ),
		'pages'   => __( 'Specific pages (IDs)', 'rasta' ),
		'blog'    => __( 'Blog, posts and archives', 'rasta' ),
		'shop'    => __( 'Shop and product categories', 'rasta' ),
		'product' => __( 'Product pages', 'rasta' ),
	);
}

function rasta_hb_empty_rows() {
	$cols = array(
		'start'  => array(),
		'center' => array(),
		'end'    => array(),
	);
	$rows = array(
		'top'    => $cols,
		'main'   => $cols,
		'bottom' => $cols,
	);
	return array(
		'desktop' => $rows,
		'mobile'  => $rows,
	);
}

/**
 * Header shape (anything else is dropped on save).
 */
function rasta_hb_defaults() {
	$wc                                 = class_exists( 'WooCommerce' );
	$rows                               = rasta_hb_empty_rows();
	$rows['desktop']['main']['start']   = array( 'logo' );
	$rows['desktop']['main']['center']  = array( 'search' );
	$rows['desktop']['main']['end']     = $wc ? array( 'account', 'wishlist', 'cart' ) : array();
	$rows['desktop']['bottom']['start'] = array( 'menu' );
	$rows['mobile']['main']['start']    = array( 'mobile_toggle' );
	$rows['mobile']['main']['center']   = array( 'logo' );
	$rows['mobile']['main']['end']      = $wc ? array( 'cart' ) : array();
	return array(
		'id'          => '',
		'name'        => __( 'Main header', 'rasta' ),
		'rule'        => 'all',
		'ids'         => '',
		'sticky'      => true,
		'transparent' => false,
		'search'      => 'form',
		'logo_w'      => 0,
		'logo_w_sm'   => 0,
		'bg'          => '#ffffff',
		'top_bg'      => '#0f172a',
		'text'        => '',
		'button_text' => '',
		'button_url'  => '',
		'phone'       => '',
		'email'       => '',
		'block'       => 0,
		'rows'        => $rows,
		'els'         => array(),
	);
}

/**
 * Elements with their own settings. The first copy of an element (key "text") uses the header-level
 * fields; extra copies get an instance key ("text~2") with their own values in $h['els'].
 */
function rasta_hb_el_fields() {
	return array(
		'text'       => array( 'text' => 'html' ),
		'button'     => array(
			'button_text' => 'text',
			'button_url'  => 'url',
		),
		'info'       => array(
			'phone' => 'text',
			'email' => 'email',
		),
		'html_block' => array( 'block' => 'int' ),
	);
}

/** Element type of a row item ("text~2" → "text"). */
function rasta_hb_type( $key ) {
	return strtok( (string) $key, '~' );
}

function rasta_hb_sanitize( $in ) {
	$d   = rasta_hb_defaults();
	$in  = is_array( $in ) ? $in : array();
	$get = function ( $key ) use ( $in ) {
		return isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? (string) $in[ $key ] : '';
	};
	$out = array(
		'id'          => preg_match( '/^h[0-9a-z]{1,12}$/', $get( 'id' ) ) ? $get( 'id' ) : 'h' . strtolower( wp_generate_password( 6, false ) ),
		'name'        => '' !== trim( $get( 'name' ) ) ? sanitize_text_field( $get( 'name' ) ) : $d['name'],
		'rule'        => array_key_exists( $get( 'rule' ), rasta_hb_rules() ) ? $get( 'rule' ) : 'all',
		'ids'         => implode( ',', array_filter( array_map( 'absint', explode( ',', $get( 'ids' ) ) ) ) ),
		'sticky'      => ! empty( $in['sticky'] ),
		'transparent' => ! empty( $in['transparent'] ),
		'search'      => 'icon' === $get( 'search' ) ? 'icon' : 'form',
		'logo_w'      => min( 600, absint( $get( 'logo_w' ) ) ),
		'logo_w_sm'   => min( 600, absint( $get( 'logo_w_sm' ) ) ),
		'bg'          => sanitize_hex_color( $get( 'bg' ) ) ? sanitize_hex_color( $get( 'bg' ) ) : $d['bg'],
		'top_bg'      => sanitize_hex_color( $get( 'top_bg' ) ) ? sanitize_hex_color( $get( 'top_bg' ) ) : $d['top_bg'],
		'text'        => wp_kses_post( $get( 'text' ) ),
		'button_text' => sanitize_text_field( $get( 'button_text' ) ),
		'button_url'  => esc_url_raw( $get( 'button_url' ) ),
		'phone'       => sanitize_text_field( $get( 'phone' ) ),
		'email'       => sanitize_email( $get( 'email' ) ),
		'block'       => absint( $get( 'block' ) ),
		'rows'        => rasta_hb_empty_rows(),
		'row_opts'    => array(),
		'els'         => array(),
	);
	$known = array_keys( rasta_hb_elements() );
	$valid = function ( $item ) use ( $known ) {
		return is_string( $item ) && preg_match( '/^([a-z_]+)(~[2-9]|~[1-9][0-9]{1,2})?$/', $item, $m ) && in_array( $m[1], $known, true );
	};
	$color = function ( $v ) {
		return is_string( $v ) && sanitize_hex_color( $v ) ? sanitize_hex_color( $v ) : '';
	};
	foreach ( $out['rows'] as $device => $rows ) {
		foreach ( $rows as $row => $cols ) {
			// Section settings: hide, full width, colours, minimum height (0 = theme default).
			$o = isset( $in['row_opts'][ $device ][ $row ] ) && is_array( $in['row_opts'][ $device ][ $row ] ) ? $in['row_opts'][ $device ][ $row ] : array();

			$out['row_opts'][ $device ][ $row ] = array(
				'hidden' => ! empty( $o['hidden'] ),
				'full'   => ! empty( $o['full'] ),
				'card'   => ! empty( $o['card'] ),
				'bg'     => $color( isset( $o['bg'] ) ? $o['bg'] : '' ),
				'color'  => $color( isset( $o['color'] ) ? $o['color'] : '' ),
				'height' => isset( $o['height'] ) && is_scalar( $o['height'] ) ? min( 300, absint( $o['height'] ) ) : 0,
			);

			foreach ( array_keys( $cols ) as $col ) {
				$items = isset( $in['rows'][ $device ][ $row ][ $col ] ) && is_array( $in['rows'][ $device ][ $row ][ $col ] ) ? $in['rows'][ $device ][ $row ][ $col ] : array();
				$out['rows'][ $device ][ $row ][ $col ] = array_values( array_filter( $items, $valid ) );
			}
		}
	}
	// Own settings of extra element copies that are still placed somewhere.
	$fields = rasta_hb_el_fields();
	foreach ( $out['rows'] as $rows ) {
		foreach ( $rows as $cols ) {
			foreach ( $cols as $items ) {
				foreach ( $items as $key ) {
					$type = rasta_hb_type( $key );
					if ( $key === $type || ! isset( $fields[ $type ] ) || isset( $out['els'][ $key ] ) ) {
						continue;
					}
					$v = isset( $in['els'][ $key ] ) && is_array( $in['els'][ $key ] ) ? $in['els'][ $key ] : array();
					foreach ( $fields[ $type ] as $f => $kind ) {
						$raw = isset( $v[ $f ] ) && is_scalar( $v[ $f ] ) ? (string) $v[ $f ] : '';

						$out['els'][ $key ][ $f ] = 'html' === $kind ? wp_kses_post( $raw ) : ( 'url' === $kind ? esc_url_raw( $raw ) : ( 'email' === $kind ? sanitize_email( $raw ) : ( 'int' === $kind ? absint( $raw ) : sanitize_text_field( $raw ) ) ) );
					}
				}
			}
		}
	}
	return $out;
}

/** Saved headers keyed by id. */
function rasta_hb_headers() {
	$out = array();
	foreach ( (array) get_theme_mod( 'rasta_headers', array() ) as $h ) {
		if ( is_array( $h ) && ! empty( $h['id'] ) ) {
			$out[ $h['id'] ] = $h;
		}
	}
	return $out;
}

/** Description and dashicon for each element in the "Add element" dialog. */
function rasta_hb_element_info() {
	return array(
		'logo'           => array( __( 'Site logo', 'rasta' ), 'format-image' ),
		'menu'           => array( __( 'Primary navigation', 'rasta' ), 'menu' ),
		'secondary_menu' => array( __( 'Secondary navigation', 'rasta' ), 'menu-alt' ),
		'search'         => array( __( 'Search form', 'rasta' ), 'search' ),
		'mobile_toggle'  => array( __( 'Opens the mobile menu', 'rasta' ), 'menu-alt3' ),
		'text'           => array( __( 'Plain text or HTML', 'rasta' ), 'editor-paragraph' ),
		'button'         => array( __( 'Button with a link', 'rasta' ), 'button' ),
		'info'           => array( __( 'Phone and email with icons', 'rasta' ), 'phone' ),
		'social'         => array( __( 'Social network icons', 'rasta' ), 'share' ),
		'html_block'     => array( __( 'Content built with a page builder', 'rasta' ), 'html' ),
		'divider'        => array( __( 'Thin vertical line', 'rasta' ), 'minus' ),
		'space'          => array( __( 'Horizontal space', 'rasta' ), 'leftright' ),
		'sticky_nav'     => array( __( 'Opens the sticky navigation', 'rasta' ), 'sticky' ),
		'categories'     => array( __( 'Product categories dropdown', 'rasta' ), 'category' ),
		'account'        => array( __( 'Login / signup links', 'rasta' ), 'admin-users' ),
		'wishlist'       => array( __( 'Wishlist icon', 'rasta' ), 'heart' ),
		'compare'        => array( __( 'Compare icon', 'rasta' ), 'randomize' ),
		'cart'           => array( __( 'Shopping cart', 'rasta' ), 'cart' ),
	);
}

/**
 * Header for this request: a specific rule beats "Whole site"; null when none is built.
 */
function rasta_hb_current() {
	$best  = null;
	$score = 0;
	foreach ( rasta_hb_headers() as $h ) {
		switch ( $h['rule'] ) {
			case 'all':
				$s = 1;
				break;
			case 'front':
				$s = is_front_page() ? 3 : 0;
				break;
			case 'pages':
				$s = $h['ids'] && is_page( array_map( 'intval', explode( ',', $h['ids'] ) ) ) ? 4 : 0;
				break;
			case 'blog':
				$s = ( is_home() || is_singular( 'post' ) || is_category() || is_tag() || is_author() || is_date() ) ? 2 : 0;
				break;
			case 'shop':
				$s = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ? 2 : 0;
				break;
			case 'product':
				$s = function_exists( 'is_product' ) && is_product() ? 2 : 0;
				break;
			default:
				$s = 0;
		}
		if ( $s > $score ) {
			$best  = $h;
			$score = $s;
		}
	}
	return apply_filters( 'rasta_hb_current', $best );
}

/* ---------- Front end ---------- */

function rasta_hb_element( $key, $h ) {
	$wc   = class_exists( 'WooCommerce' );
	$type = rasta_hb_type( $key );
	if ( $key !== $type ) { // An extra copy: its own settings replace the header-level ones.
		$h = array_merge( $h, array_fill_keys( array_keys( (array) ( rasta_hb_el_fields()[ $type ] ?? array() ) ), '' ), isset( $h['els'][ $key ] ) ? (array) $h['els'][ $key ] : array() );
	}
	$key = $type;
	switch ( $key ) {
		case 'logo':
			$logo = has_custom_logo() ? get_custom_logo() : '<a class="rasta-site-title" href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . esc_html( get_bloginfo( 'name' ) ) . '</a>';
			return '<div class="rasta-header__brand">' . $logo . '</div>';
		case 'menu':
		case 'secondary_menu':
			$menu = wp_nav_menu(
				array(
					'theme_location' => 'menu' === $key ? 'primary' : 'secondary',
					'container'      => false,
					'menu_class'     => 'menu' === $key ? 'rasta-menu' : 'rasta-menu rasta-menu--secondary',
					'fallback_cb'    => false,
					'depth'          => 3,
					'echo'           => false,
				)
			);
			$els  = rasta_hb_elements();
			return $menu ? '<nav class="rasta-header__nav" aria-label="' . esc_attr( $els[ $key ] ) . '">' . $menu . '</nav>' : '';
		case 'search':
			if ( isset( $h['search'] ) && 'icon' === $h['search'] ) {
				// The panel itself is printed once, after the header (rasta_hb_render).
				return '<button type="button" class="rasta-action rasta-hb__search-btn" data-rasta-open="rasta-search-panel" aria-controls="rasta-search-panel" aria-label="' . esc_attr__( 'Search', 'rasta' ) . '">' . rasta_theme_icon( 'search' ) . '</button>';
			}
			ob_start();
			rasta_theme_search_form();
			return '<div class="rasta-header__search">' . ob_get_clean() . '</div>';
		case 'mobile_toggle':
			return '<button type="button" class="rasta-header__toggle rasta-hb__toggle" data-rasta-open="rasta-menu" aria-controls="rasta-menu" aria-label="' . esc_attr__( 'Open menu', 'rasta' ) . '">' . rasta_theme_icon( 'menu' ) . '</button>';
		case 'text':
			return $h['text'] ? '<div class="rasta-hb__text">' . wp_kses_post( $h['text'] ) . '</div>' : '';
		case 'button':
			return $h['button_text'] ? '<a class="button rasta-hb__button" href="' . esc_url( $h['button_url'] ? $h['button_url'] : home_url( '/' ) ) . '">' . esc_html( $h['button_text'] ) . '</a>' : '';
		case 'info':
			$out = '';
			if ( $h['phone'] ) {
				$out .= '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $h['phone'] ) ) . '" dir="ltr">' . rasta_theme_icon( 'phone' ) . esc_html( $h['phone'] ) . '</a>';
			}
			if ( $h['email'] ) {
				$out .= '<a href="mailto:' . esc_attr( antispambot( $h['email'] ) ) . '">' . rasta_theme_icon( 'mail' ) . esc_html( antispambot( $h['email'] ) ) . '</a>';
			}
			return $out ? '<div class="rasta-hb__info">' . $out . '</div>' : '';
		case 'social':
			return rasta_theme_social();
		case 'html_block':
			return $h['block'] && function_exists( 'rasta_layout_html' ) ? '<div class="rasta-hb__block">' . rasta_layout_html( $h['block'] ) . '</div>' : '';
		case 'divider':
			return '<span class="rasta-hb__divider" aria-hidden="true"></span>';
		case 'space':
			return '<span class="rasta-hb__space" aria-hidden="true"></span>';
		case 'sticky_nav':
			return '<button type="button" class="rasta-action rasta-sticky-nav-btn" data-rasta-open="rasta-sticky-nav" aria-label="' . esc_attr( get_theme_mod( 'rasta_sticky_nav_title', __( 'Browse categories', 'rasta' ) ) ) . '">' . rasta_theme_icon( 'menu' ) . '</button>';
		case 'categories':
			return $wc ? rasta_hb_categories() : '';
		case 'account':
			if ( ! $wc ) {
				return '';
			}
			return '<a class="rasta-action" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '" aria-label="' . esc_attr__( 'My account', 'rasta' ) . '">' . rasta_theme_icon( 'user' ) . '<span class="rasta-action__label">' . ( is_user_logged_in() ? esc_html__( 'Account', 'rasta' ) : esc_html__( 'Log in', 'rasta' ) ) . '</span></a>';
		case 'wishlist':
		case 'compare':
			return rasta_theme_counter_link( $key );
		case 'cart':
			return $wc ? rasta_theme_cart_link() : '';
	}
	return '';
}

/**
 * "Browse categories" dropdown with the top-level product categories.
 */
function rasta_hb_categories() {
	$cats = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	if ( is_wp_error( $cats ) || ! $cats ) {
		return '';
	}
	$out = '<details class="rasta-hb__cats"><summary>' . rasta_theme_icon( 'menu' ) . esc_html__( 'Browse categories', 'rasta' ) . '</summary><ul>';
	foreach ( $cats as $c ) {
		$out .= '<li><a href="' . esc_url( get_term_link( $c ) ) . '">' . esc_html( $c->name ) . '</a></li>';
	}
	return $out . '</ul></details>';
}

function rasta_hb_render( $h ) {
	$classes = array( 'rasta-header', 'rasta-hb' );
	if ( $h['sticky'] ) {
		$classes[] = 'rasta-hb--sticky';
	}
	if ( $h['transparent'] && is_front_page() ) {
		$classes[] = 'rasta-hb--transparent';
	}
	$vars = '--rasta-hb-bg:' . $h['bg'] . ';--rasta-hb-top:' . $h['top_bg'] . ';';
	if ( ! empty( $h['logo_w'] ) ) {
		$classes[] = 'rasta-hb--logo-w';
		$vars     .= '--rasta-logo-w:' . (int) $h['logo_w'] . 'px;';
	}
	if ( ! empty( $h['logo_w_sm'] ) ) {
		$classes[] = 'rasta-hb--logo-w-sm';
		$vars     .= '--rasta-logo-w-sm:' . (int) $h['logo_w_sm'] . 'px;';
	}
	echo '<header id="masthead" class="' . esc_attr( implode( ' ', $classes ) ) . '" style="' . esc_attr( $vars ) . '">';
	foreach ( array( 'desktop', 'mobile' ) as $device ) {
		echo '<div class="rasta-hb__device rasta-hb__device--' . esc_attr( $device ) . '">';
		foreach ( $h['rows'][ $device ] as $row => $cols ) {
			$html = array();
			foreach ( $cols as $col => $items ) {
				$html[ $col ] = '';
				foreach ( $items as $key ) {
					$html[ $col ] .= rasta_hb_element( $key, $h );
				}
			}
			$o = isset( $h['row_opts'][ $device ][ $row ] ) ? $h['row_opts'][ $device ][ $row ] : array();
			if ( '' === implode( '', $html ) || ! empty( $o['hidden'] ) ) {
				continue;
			}
			$card  = ! empty( $o['card'] );
			$cls   = 'rasta-hb__row rasta-hb__row--' . $row . ( empty( $o['full'] ) ? '' : ' rasta-hb__row--full' ) . ( empty( $o['color'] ) ? '' : ' rasta-hb__row--color' ) . ( $card ? ' rasta-hb__row--card' : '' );
			$style = ( empty( $o['bg'] ) ? '' : 'background:' . $o['bg'] . ';' ) . ( empty( $o['color'] ) ? '' : 'color:' . $o['color'] . ';' );
			// A card keeps the section's background on the rounded box, not across the page.
			$inner = ( $card ? $style : '' ) . ( empty( $o['height'] ) ? '' : 'min-block-size:' . (int) $o['height'] . 'px;--rasta-hb-row-h:' . (int) $o['height'] . 'px' );
			$style = $card ? ( empty( $o['color'] ) ? '' : 'color:' . $o['color'] . ';' ) : $style;
			// Only one column used: it gets the whole width (long blocks such as a ticker are not squeezed).
			$used = array_filter( $html, 'strlen' );
			$cols = 'rasta-container rasta-hb__cols' . ( 1 === count( $used ) ? ' rasta-hb__cols--single' : '' );
			echo '<div class="' . esc_attr( $cls ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '><div class="' . esc_attr( $cols ) . '"' . ( $inner ? ' style="' . esc_attr( $inner ) . '"' : '' ) . '>';
			foreach ( $html as $col => $content ) {
				if ( 1 === count( $used ) && '' === $content ) {
					continue;
				}
				echo '<div class="rasta-hb__col rasta-hb__col--' . esc_attr( $col ) . '">' . $content . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
			}
			echo '</div></div>';
		}
		echo '</div>';
	}
	echo '</header>';
	if ( isset( $h['search'] ) && 'icon' === $h['search'] ) {
		echo '<div id="rasta-search-panel" class="rasta-drawer rasta-search-panel" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Search', 'rasta' ) . '" hidden><div class="rasta-container rasta-search-panel__inner">';
		rasta_theme_search_form();
		echo '<button type="button" class="rasta-drawer__close" data-rasta-close aria-label="' . esc_attr__( 'Close', 'rasta' ) . '">' . rasta_theme_icon( 'close' ) . '</button></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- icon SVG.
	}
}

/* ---------- Admin screen ---------- */

add_action(
	'admin_menu',
	function () {
		add_theme_page( __( 'Header builder', 'rasta' ), __( 'Header builder', 'rasta' ), 'edit_theme_options', 'rasta-header', 'rasta_hb_page' );
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'appearance_page_rasta-header' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'rasta-hb', get_template_directory_uri() . '/assets/css/header-builder.css', array( 'dashicons' ), RASTA_THEME_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'rasta-hb', get_template_directory_uri() . '/assets/js/header-builder.js', array( 'wp-color-picker' ), RASTA_THEME_VERSION, true );
		wp_localize_script(
			'rasta-hb',
			'rastaHB',
			array(
				'elements'  => rasta_hb_elements(),
				'icons'     => wp_list_pluck( rasta_hb_element_info(), 1 ),
				// Elements whose settings live in the Settings panel: key => field to focus.
				'editable'  => array(
					'text'       => 'header[text]',
					'button'     => 'header[button_text]',
					'info'       => 'header[phone]',
					'html_block' => 'header[block]',
				),
				'remove'    => __( 'Remove', 'rasta' ),
				'duplicate' => __( 'Duplicate', 'rasta' ),
				'edit'      => __( 'Edit', 'rasta' ),
				'fields'    => rasta_hb_el_fields(),
			)
		);
	}
);

/** Admin URL of the builder (list, or one header with $id). */
function rasta_hb_url( $id = '', $args = array() ) {
	$args = $id ? array_merge( array( 'header' => $id ), $args ) : $args;
	return add_query_arg( $args, admin_url( 'themes.php?page=rasta-header' ) );
}

/** Nonce-protected admin-post link for a list action (default / duplicate / delete / export). */
function rasta_hb_action_url( $act, $id ) {
	return wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'rasta_header_action',
				'do'     => $act,
				'id'     => $id,
			),
			admin_url( 'admin-post.php' )
		),
		'rasta_header_' . $act . '_' . $id
	);
}

function rasta_hb_notice() {
	$msgs = array(
		'saved'      => __( 'Header saved.', 'rasta' ),
		'default'    => __( 'Default header changed.', 'rasta' ),
		'duplicated' => __( 'Header duplicated.', 'rasta' ),
		'deleted'    => __( 'Header deleted.', 'rasta' ),
		'imported'   => __( 'Header imported.', 'rasta' ),
		'bad_file'   => __( 'That file is not a header export.', 'rasta' ),
	);
	$m = isset( $_GET['msg'] ) ? sanitize_key( $_GET['msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $msgs[ $m ] ) ) {
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', 'bad_file' === $m ? 'error' : 'success', esc_html( $msgs[ $m ] ) );
	}
}

function rasta_hb_page() {
	$headers = rasta_hb_headers();
	$current = isset( $_GET['header'] ) ? sanitize_key( $_GET['header'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$default = (string) get_theme_mod( 'rasta_header_id', '' );
	if ( 'new' === $current || isset( $headers[ $current ] ) ) {
		rasta_hb_editor( isset( $headers[ $current ] ) ? $headers[ $current ] : rasta_hb_defaults(), $default );
		return;
	}
	$rules = rasta_hb_rules();
	?>
	<div class="wrap rasta-hb-admin">
		<hr class="wp-header-end">
		<?php rasta_hb_notice(); ?>
		<div class="rasta-hb-card">
			<div class="rasta-hb-top">
				<h1><?php esc_html_e( 'Header builder', 'rasta' ); ?></h1>
				<input type="search" id="rasta-hb-search" class="rasta-hb-search" placeholder="<?php esc_attr_e( 'Search by name', 'rasta' ); ?>" aria-label="<?php esc_attr_e( 'Search by name', 'rasta' ); ?>">
				<span class="rasta-hb-spacer"></span>
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="rasta_header_import">
					<?php wp_nonce_field( 'rasta_header_import' ); ?>
					<label class="button"><span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Import header', 'rasta' ); ?>
						<input type="file" name="file" accept=".json,application/json" class="screen-reader-text" onchange="this.form.submit()">
					</label>
				</form>
				<a class="button rasta-hb-new" href="<?php echo esc_url( rasta_hb_url( 'new' ) ); ?>"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add new header', 'rasta' ); ?></a>
			</div>
			<?php if ( ! $headers ) : ?>
				<p class="rasta-hb-empty"><?php esc_html_e( 'No header built yet — the site uses the header style from Appearance → Customize.', 'rasta' ); ?></p>
			<?php endif; ?>
			<ul class="rasta-hb-items">
				<?php foreach ( $headers as $id => $item ) : ?>
					<li class="rasta-hb-item" data-name="<?php echo esc_attr( strtolower( $item['name'] ) ); ?>">
						<span class="rasta-hb-item__name">
							<?php if ( $id === $default ) : ?>
								<span class="dashicons dashicons-star-filled rasta-hb-star" title="<?php esc_attr_e( 'Default header', 'rasta' ); ?>"></span>
							<?php endif; ?>
							<?php echo esc_html( $item['name'] ); ?>
							<small><?php echo esc_html( isset( $rules[ $item['rule'] ] ) ? $rules[ $item['rule'] ] : '' ); ?></small>
						</span>
						<a class="button button-primary" href="<?php echo esc_url( rasta_hb_url( $id ) ); ?>"><span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'Edit', 'rasta' ); ?></a>
						<details class="rasta-hb-more">
							<summary aria-label="<?php esc_attr_e( 'More actions', 'rasta' ); ?>"><span class="dashicons dashicons-ellipsis"></span></summary>
							<div class="rasta-hb-more__menu">
								<?php if ( $id !== $default ) : ?>
									<a href="<?php echo esc_url( rasta_hb_action_url( 'default', $id ) ); ?>"><span class="dashicons dashicons-star-empty"></span> <?php esc_html_e( 'Set as default', 'rasta' ); ?></a>
								<?php endif; ?>
								<a href="<?php echo esc_url( rasta_hb_action_url( 'duplicate', $id ) ); ?>"><span class="dashicons dashicons-admin-page"></span> <?php esc_html_e( 'Duplicate', 'rasta' ); ?></a>
								<a href="<?php echo esc_url( rasta_hb_action_url( 'export', $id ) ); ?>"><span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Export', 'rasta' ); ?></a>
								<a class="rasta-hb-del" href="<?php echo esc_url( rasta_hb_action_url( 'delete', $id ) ); ?>" onclick="return confirm(<?php echo esc_attr( wp_json_encode( __( 'Delete this header?', 'rasta' ) ) ); ?>)"><span class="dashicons dashicons-trash"></span> <?php esc_html_e( 'Delete', 'rasta' ); ?></a>
							</div>
						</details>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
	<?php
}

function rasta_hb_editor( $h, $default ) {
	$rules  = rasta_hb_rules();
	$blocks = array( 0 => __( '— None —', 'rasta' ) ) + ( function_exists( 'rasta_layouts' ) ? rasta_layouts( 'block' ) : array() );
	$labels = array(
		'top'    => __( 'Top bar', 'rasta' ),
		'main'   => __( 'Main header', 'rasta' ),
		'bottom' => __( 'Header bottom', 'rasta' ),
	);
	$els    = rasta_hb_elements();
	$info   = rasta_hb_element_info();

	$h['row_opts'] = rasta_hb_sanitize( $h )['row_opts']; // Headers saved before section settings existed.
	$h            += array(
		'search'    => 'form',
		'logo_w'    => 0,
		'logo_w_sm' => 0,
	); // Headers saved before 1.4.0.
	?>
	<div class="wrap rasta-hb-admin">
		<hr class="wp-header-end">
		<?php rasta_hb_notice(); ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="rasta-hb-form" class="rasta-hb-card">
			<input type="hidden" name="action" value="rasta_header_save">
			<input type="hidden" name="header[id]" value="<?php echo esc_attr( $h['id'] ); ?>">
			<input type="hidden" name="rows" id="rasta-hb-rows" value="<?php echo esc_attr( wp_json_encode( $h['rows'] ) ); ?>">
			<input type="hidden" name="rasta_hb_preview" value="1" disabled>
			<?php wp_nonce_field( 'rasta_header_save' ); ?>

			<div class="rasta-hb-top">
				<a class="rasta-hb-back" href="<?php echo esc_url( rasta_hb_url() ); ?>" aria-label="<?php esc_attr_e( 'Back to headers', 'rasta' ); ?>"><span class="dashicons dashicons-arrow-left-alt"></span></a>
				<input type="text" class="rasta-hb-name" name="header[name]" value="<?php echo esc_attr( $h['name'] ); ?>" aria-label="<?php esc_attr_e( 'Name', 'rasta' ); ?>" required>
				<span class="rasta-hb-spacer"></span>
				<?php if ( $h['id'] && $h['id'] === $default ) : ?>
					<span class="button disabled"><span class="dashicons dashicons-star-filled rasta-hb-star"></span> <?php esc_html_e( 'Default header', 'rasta' ); ?></span>
				<?php elseif ( $h['id'] ) : ?>
					<a class="button" href="<?php echo esc_url( rasta_hb_action_url( 'default', $h['id'] ) ); ?>"><span class="dashicons dashicons-star-empty"></span> <?php esc_html_e( 'Set as default', 'rasta' ); ?></a>
				<?php endif; ?>
			</div>

			<div class="rasta-hb-bar">
				<div class="rasta-hb-tabs" role="tablist">
					<button type="button" role="tab" aria-selected="true" data-device="desktop"><span class="dashicons dashicons-desktop"></span> <?php esc_html_e( 'Desktop', 'rasta' ); ?></button>
					<button type="button" role="tab" aria-selected="false" data-device="mobile"><span class="dashicons dashicons-smartphone"></span> <?php esc_html_e( 'Mobile', 'rasta' ); ?></button>
				</div>
				<span class="rasta-hb-spacer"></span>
				<button type="button" class="button rasta-hb-live-btn" aria-expanded="false" aria-controls="rasta-hb-live" data-home="<?php echo esc_url( home_url( '/' ) ); ?>"><span class="dashicons dashicons-visibility"></span> <?php esc_html_e( 'Front-end editor', 'rasta' ); ?></button>
				<button type="button" class="button rasta-hb-settings-btn" aria-expanded="false" aria-controls="rasta-hb-settings"><span class="dashicons dashicons-admin-generic"></span> <?php esc_html_e( 'Settings', 'rasta' ); ?></button>
			</div>

			<div id="rasta-hb-live" class="rasta-hb-live" hidden>
				<p class="description"><?php esc_html_e( 'Live preview of your home page with the unsaved header. It refreshes as you edit; save to publish.', 'rasta' ); ?></p>
				<iframe name="rasta-hb-preview" title="<?php esc_attr_e( 'Header preview', 'rasta' ); ?>"></iframe>
			</div>

			<div id="rasta-hb-settings" class="rasta-hb-settings" hidden>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Show on', 'rasta' ); ?></th><td>
						<select name="header[rule]">
							<?php foreach ( $rules as $k => $v ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $h['rule'], $k ); ?>><?php echo esc_html( $v ); ?></option>
							<?php endforeach; ?>
						</select>
						<label><?php esc_html_e( 'Page IDs', 'rasta' ); ?> <input type="text" name="header[ids]" value="<?php echo esc_attr( $h['ids'] ); ?>" dir="ltr" size="10"></label>
					</td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Behaviour', 'rasta' ); ?></th><td>
						<label><input type="checkbox" name="header[sticky]" value="1" <?php checked( $h['sticky'] ); ?>> <?php esc_html_e( 'Sticky', 'rasta' ); ?></label>
						<label><input type="checkbox" name="header[transparent]" value="1" <?php checked( $h['transparent'] ); ?>> <?php esc_html_e( 'Transparent on the front page', 'rasta' ); ?></label>
						<label><?php esc_html_e( 'Search', 'rasta' ); ?> <select name="header[search]"><option value="form" <?php selected( $h['search'], 'form' ); ?>><?php esc_html_e( 'Search field', 'rasta' ); ?></option><option value="icon" <?php selected( $h['search'], 'icon' ); ?>><?php esc_html_e( 'Icon that opens a search panel', 'rasta' ); ?></option></select></label>
					</td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Logo width (px, 0 = default)', 'rasta' ); ?></th><td>
						<label><?php esc_html_e( 'Desktop', 'rasta' ); ?> <input type="number" min="0" max="600" class="small-text" name="header[logo_w]" value="<?php echo esc_attr( $h['logo_w'] ); ?>"></label>
						<label><?php esc_html_e( 'Mobile', 'rasta' ); ?> <input type="number" min="0" max="600" class="small-text" name="header[logo_w_sm]" value="<?php echo esc_attr( $h['logo_w_sm'] ); ?>"></label>
					</td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Colours', 'rasta' ); ?></th><td>
						<label><?php esc_html_e( 'Background', 'rasta' ); ?> <input type="color" name="header[bg]" value="<?php echo esc_attr( $h['bg'] ); ?>"></label>
						<label><?php esc_html_e( 'Top bar background', 'rasta' ); ?> <input type="color" name="header[top_bg]" value="<?php echo esc_attr( $h['top_bg'] ); ?>"></label>
					</td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Text', 'rasta' ); ?></th><td><input type="text" class="large-text" name="header[text]" value="<?php echo esc_attr( $h['text'] ); ?>"></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Button', 'rasta' ); ?></th><td><input type="text" name="header[button_text]" value="<?php echo esc_attr( $h['button_text'] ); ?>" placeholder="<?php esc_attr_e( 'Label', 'rasta' ); ?>"> <input type="url" class="regular-text" name="header[button_url]" value="<?php echo esc_attr( $h['button_url'] ); ?>" placeholder="https://" dir="ltr"></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Phone / email', 'rasta' ); ?></th><td><input type="text" name="header[phone]" value="<?php echo esc_attr( $h['phone'] ); ?>" dir="ltr"> <input type="email" name="header[email]" value="<?php echo esc_attr( $h['email'] ); ?>" dir="ltr"></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'HTML block', 'rasta' ); ?></th><td><select name="header[block]">
						<?php foreach ( $blocks as $id => $title ) : ?>
							<option value="<?php echo esc_attr( $id ); ?>" <?php selected( (int) $h['block'], (int) $id ); ?>><?php echo esc_html( $title ); ?></option>
						<?php endforeach; ?>
					</select></td></tr>
				</table>
				<p class="description"><?php esc_html_e( 'Menus are managed in Appearance → Menus (locations “Primary menu” and “Secondary menu”); social links in Customize → Social profiles.', 'rasta' ); ?></p>
			</div>

			<?php foreach ( array( 'desktop', 'mobile' ) as $device ) : ?>
				<div class="rasta-hb-device" data-device="<?php echo esc_attr( $device ); ?>" <?php echo 'mobile' === $device ? 'hidden' : ''; ?>>
					<?php foreach ( $labels as $row => $row_label ) : ?>
						<?php
						$o = $h['row_opts'][ $device ][ $row ];
						$n = 'header[row_opts][' . $device . '][' . $row . ']';
						?>
						<section class="rasta-hb-row">
							<div class="rasta-hb-row__head">
								<h3><?php echo esc_html( $row_label ); ?></h3>
								<span class="rasta-hb-row__flag"><span class="dashicons dashicons-hidden"></span> <?php esc_html_e( 'Hidden', 'rasta' ); ?></span>
								<details class="rasta-hb-row__opts">
									<?php /* translators: %s: section name, e.g. Top bar */ ?>
									<summary aria-label="<?php echo esc_attr( sprintf( __( 'Section settings: %s', 'rasta' ), $row_label ) ); ?>"><span class="dashicons dashicons-admin-generic"></span></summary>
									<div class="rasta-hb-row__panel">
										<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[hidden]" value="1" <?php checked( $o['hidden'] ); ?>> <?php esc_html_e( 'Hide this section', 'rasta' ); ?></label>
										<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[full]" value="1" <?php checked( $o['full'] ); ?>> <?php esc_html_e( 'Full width', 'rasta' ); ?></label>
										<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[card]" value="1" <?php checked( $o['card'] ); ?>> <?php esc_html_e( 'Card style (rounded, with shadow)', 'rasta' ); ?></label>
										<div class="rasta-hb-row__field"><span><?php esc_html_e( 'Background', 'rasta' ); ?></span> <input type="text" class="rasta-hb-color" name="<?php echo esc_attr( $n ); ?>[bg]" value="<?php echo esc_attr( $o['bg'] ); ?>"></div>
										<div class="rasta-hb-row__field"><span><?php esc_html_e( 'Text color', 'rasta' ); ?></span> <input type="text" class="rasta-hb-color" name="<?php echo esc_attr( $n ); ?>[color]" value="<?php echo esc_attr( $o['color'] ); ?>"></div>
										<label><?php esc_html_e( 'Minimum height (px, 0 = default)', 'rasta' ); ?> <input type="number" min="0" max="300" class="small-text" name="<?php echo esc_attr( $n ); ?>[height]" value="<?php echo esc_attr( $o['height'] ); ?>"></label>
									</div>
								</details>
							</div>
							<div class="rasta-hb-cols">
								<?php foreach ( array( 'start', 'center', 'end' ) as $col ) : ?>
									<?php $zone = $device . '.' . $row . '.' . $col; ?>
									<div class="rasta-hb-col">
										<div class="rasta-hb-zone" data-zone="<?php echo esc_attr( $zone ); ?>"></div>
										<button type="button" class="rasta-hb-add" data-zone="<?php echo esc_attr( $zone ); ?>" aria-label="<?php esc_attr_e( 'Add element to this section', 'rasta' ); ?>"><span class="dashicons dashicons-plus-alt2"></span></button>
									</div>
								<?php endforeach; ?>
							</div>
						</section>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>

			<?php // Settings of extra element copies; the inputs stay inside the form so they are always submitted. ?>
			<dialog id="rasta-hb-el-dialog" class="rasta-hb-dialog rasta-hb-el-dialog" aria-labelledby="rasta-hb-el-title">
				<div class="rasta-hb-dialog__head">
					<h2 id="rasta-hb-el-title"><?php esc_html_e( 'Element settings', 'rasta' ); ?></h2>
					<button type="button" class="rasta-hb-dialog__close" aria-label="<?php esc_attr_e( 'Close', 'rasta' ); ?>"><span class="dashicons dashicons-no-alt"></span></button>
				</div>
				<?php
				foreach ( (array) ( $h['els'] ?? array() ) as $key => $vals ) {
					echo rasta_hb_el_fieldset( $key, $vals, $blocks ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
				}
				foreach ( array_keys( rasta_hb_el_fields() ) as $type ) {
					echo '<template data-type="' . esc_attr( $type ) . '">' . rasta_hb_el_fieldset( $type . '~0', array(), $blocks ) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
				}
				?>
				<p class="rasta-hb-el-done"><button type="button" class="button button-primary rasta-hb-dialog__close"><?php esc_html_e( 'Done', 'rasta' ); ?></button></p>
			</dialog>

			<div class="rasta-hb-foot">
				<button type="submit" name="save" class="button button-primary"><span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save header', 'rasta' ); ?></button>
				<?php if ( $h['id'] ) : ?>
					<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-external"></span> <?php esc_html_e( 'View site', 'rasta' ); ?></a>
					<a class="button" href="<?php echo esc_url( rasta_hb_action_url( 'export', $h['id'] ) ); ?>"><span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Export', 'rasta' ); ?></a>
				<?php endif; ?>
			</div>
		</form>

		<dialog id="rasta-hb-dialog" class="rasta-hb-dialog" aria-labelledby="rasta-hb-dialog-title">
			<div class="rasta-hb-dialog__head">
				<h2 id="rasta-hb-dialog-title"><?php esc_html_e( 'Add element to this section', 'rasta' ); ?></h2>
				<button type="button" class="rasta-hb-dialog__close" aria-label="<?php esc_attr_e( 'Close', 'rasta' ); ?>"><span class="dashicons dashicons-no-alt"></span></button>
			</div>
			<input type="search" class="rasta-hb-dialog__search" placeholder="<?php esc_attr_e( 'Start typing to find elements…', 'rasta' ); ?>" aria-label="<?php esc_attr_e( 'Find elements', 'rasta' ); ?>">
			<div class="rasta-hb-picker">
				<?php foreach ( $els as $key => $label ) : ?>
					<button type="button" data-key="<?php echo esc_attr( $key ); ?>">
						<span class="dashicons dashicons-<?php echo esc_attr( isset( $info[ $key ] ) ? $info[ $key ][1] : 'admin-generic' ); ?>"></span>
						<strong><?php echo esc_html( $label ); ?></strong>
						<small><?php echo esc_html( isset( $info[ $key ] ) ? $info[ $key ][0] : '' ); ?></small>
					</button>
				<?php endforeach; ?>
			</div>
		</dialog>
	</div>
	<?php
}

/** Inputs for one extra element copy (key like "text~2"; "~0" in templates is replaced by the script). */
function rasta_hb_el_fieldset( $key, $vals, $blocks ) {
	$type   = rasta_hb_type( $key );
	$labels = array(
		'text'        => __( 'Text', 'rasta' ),
		'button_text' => __( 'Label', 'rasta' ),
		'button_url'  => __( 'Link', 'rasta' ),
		'phone'       => __( 'Phone', 'rasta' ),
		'email'       => __( 'Email', 'rasta' ),
		'block'       => __( 'HTML block', 'rasta' ),
	);
	$out    = '<fieldset class="rasta-hb-el" data-el="' . esc_attr( $key ) . '" hidden>';
	foreach ( (array) ( rasta_hb_el_fields()[ $type ] ?? array() ) as $f => $kind ) {
		$name = 'header[els][' . $key . '][' . $f . ']';
		$v    = isset( $vals[ $f ] ) ? $vals[ $f ] : '';
		$out .= '<p><label>' . esc_html( $labels[ $f ] ) . '<br>';
		if ( 'int' === $kind ) {
			$out .= '<select name="' . esc_attr( $name ) . '" data-f="' . esc_attr( $f ) . '">';
			foreach ( $blocks as $id => $title ) {
				$out .= '<option value="' . esc_attr( $id ) . '"' . selected( (int) $v, (int) $id, false ) . '>' . esc_html( $title ) . '</option>';
			}
			$out .= '</select>';
		} else {
			$out .= '<input type="' . ( 'url' === $kind ? 'url' : ( 'email' === $kind ? 'email' : 'text' ) ) . '" class="large-text" name="' . esc_attr( $name ) . '" data-f="' . esc_attr( $f ) . '" value="' . esc_attr( $v ) . '"' . ( in_array( $kind, array( 'url', 'email' ), true ) || 'phone' === $f ? ' dir="ltr"' : '' ) . '>';
		}
		$out .= '</label></p>';
	}
	return $out . '</fieldset>';
}

function rasta_hb_guard( $nonce ) {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'rasta' ), 403 );
	}
	check_admin_referer( $nonce );
}

/** The header sent by the editor form (caller checks capability + nonce). */
function rasta_hb_posted() {
	$in         = isset( $_POST['header'] ) ? (array) wp_unslash( $_POST['header'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- sanitized in rasta_hb_sanitize().
	$in['rows'] = isset( $_POST['rows'] ) ? json_decode( wp_unslash( $_POST['rows'] ), true ) : array(); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	return rasta_hb_sanitize( $in );
}

/*
 * Front-end editor: the builder posts its unsaved state to the home page inside an iframe;
 * for an editor with a valid nonce that page renders with the posted header. Nothing is stored.
 */
function rasta_hb_preview() {
	static $preview = false;
	if ( false === $preview ) {
		$preview = null;
		$nonce   = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( ! is_admin() && ! empty( $_POST['rasta_hb_preview'] ) && current_user_can( 'edit_theme_options' ) && wp_verify_nonce( $nonce, 'rasta_header_save' ) ) {
			$preview = rasta_hb_posted();
		}
	}
	return $preview;
}
add_filter(
	'rasta_hb_current',
	function ( $current ) {
		return rasta_hb_preview() ? rasta_hb_preview() : $current;
	},
	99
);
add_filter(
	'show_admin_bar',
	function ( $show ) {
		return rasta_hb_preview() ? false : $show;
	}
);

add_action(
	'admin_post_rasta_header_save',
	function () {
		rasta_hb_guard( 'rasta_header_save' );
		$headers = rasta_hb_headers();
		$h       = rasta_hb_posted();

		$headers[ $h['id'] ] = $h;
		set_theme_mod( 'rasta_headers', $headers );
		wp_safe_redirect( rasta_hb_url( $h['id'], array( 'msg' => 'saved' ) ) );
		exit;
	}
);

/* Set as default / duplicate / delete / export (links from the list's ⋮ menu). */
add_action(
	'admin_post_rasta_header_action',
	function () {
		$act = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
		$id  = isset( $_GET['id'] ) ? sanitize_key( $_GET['id'] ) : '';
		rasta_hb_guard( 'rasta_header_' . $act . '_' . $id );
		$headers = rasta_hb_headers();
		if ( ! isset( $headers[ $id ] ) ) {
			wp_safe_redirect( rasta_hb_url() );
			exit;
		}
		$msg = '';
		switch ( $act ) {
			case 'default':
				set_theme_mod( 'rasta_header_id', $id );
				$msg = 'default';
				break;
			case 'duplicate':
				$copy         = $headers[ $id ];
				$copy['id']   = '';
				/* translators: %s: header name */
				$copy['name'] = sprintf( __( '%s (copy)', 'rasta' ), $copy['name'] );
				$copy         = rasta_hb_sanitize( $copy );

				$headers[ $copy['id'] ] = $copy;
				set_theme_mod( 'rasta_headers', $headers );
				$msg = 'duplicated';
				break;
			case 'delete':
				unset( $headers[ $id ] );
				set_theme_mod( 'rasta_headers', $headers );
				if ( get_theme_mod( 'rasta_header_id', '' ) === $id ) {
					remove_theme_mod( 'rasta_header_id' );
				}
				$msg = 'deleted';
				break;
			case 'export':
				$out = $headers[ $id ];
				unset( $out['id'] );
				nocache_headers();
				header( 'Content-Type: application/json; charset=utf-8' );
				header( 'Content-Disposition: attachment; filename="header-' . sanitize_file_name( sanitize_title( $out['name'] ) ) . '.json"' );
				echo wp_json_encode( array( 'rasta_header' => $out ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON download.
				exit;
		}
		wp_safe_redirect( rasta_hb_url( '', array( 'msg' => $msg ) ) );
		exit;
	}
);

/* Import a JSON file made by Export as a new header. */
add_action(
	'admin_post_rasta_header_import',
	function () {
		rasta_hb_guard( 'rasta_header_import' );
		$file = isset( $_FILES['file']['tmp_name'] ) ? $_FILES['file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only read as JSON, never stored as a file.
		$data = $file && is_uploaded_file( $file ) && filesize( $file ) < 200000 ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || empty( $data['rasta_header'] ) || ! is_array( $data['rasta_header'] ) ) {
			wp_safe_redirect( rasta_hb_url( '', array( 'msg' => 'bad_file' ) ) );
			exit;
		}
		$h       = $data['rasta_header'];
		$h['id'] = '';
		$h       = rasta_hb_sanitize( $h );
		$headers = rasta_hb_headers();

		$headers[ $h['id'] ] = $h;
		set_theme_mod( 'rasta_headers', $headers );
		wp_safe_redirect( rasta_hb_url( '', array( 'msg' => 'imported' ) ) );
		exit;
	}
);
