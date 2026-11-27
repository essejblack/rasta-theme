<?php
/**
 * Theme settings schema: every section, subsection and field of Rasta → Theme settings.
 * Presentation options are theme mods ('mod'); feature options live in rasta_core_settings ('opt').
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Dynamic choice lists (resolved only when rendering or saving) ---------- */

function rasta_ts_blocks() {
	return array( 0 => __( '— Select HTML block —', 'rasta-core' ) ) + ( function_exists( 'rasta_layouts' ) ? rasta_layouts( 'block' ) : array() );
}

function rasta_ts_headers() {
	$out = array( '' => __( '— Default header —', 'rasta-core' ) );
	foreach ( (array) get_theme_mod( 'rasta_headers', array() ) as $id => $h ) {
		$out[ $id ] = is_array( $h ) && ! empty( $h['name'] ) ? $h['name'] : $id;
	}
	return $out;
}

function rasta_ts_layouts_of( $type ) {
	return array( 0 => __( '— None —', 'rasta-core' ) ) + ( function_exists( 'rasta_layouts' ) ? rasta_layouts( $type ) : array() );
}

function rasta_ts_menus() {
	$out = array( 0 => __( '— Select menu —', 'rasta-core' ) );
	foreach ( wp_get_nav_menus() as $m ) {
		$out[ $m->term_id ] = $m->name;
	}
	return $out;
}

function rasta_ts_attributes() {
	$out = array( '' => __( '— None —', 'rasta-core' ) );
	if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
		foreach ( wc_get_attribute_taxonomies() as $a ) {
			$out[ 'pa_' . $a->attribute_name ] = $a->attribute_label;
		}
	}
	return $out;
}

function rasta_ts_image_sizes() {
	$out = array();
	foreach ( get_intermediate_image_sizes() as $s ) {
		$out[ $s ] = $s;
	}
	return array( 'full' => __( 'Full size', 'rasta-core' ) ) + $out;
}

function rasta_ts_style_handles() {
	return array(
		'rasta-main'            => __( 'Theme main styles', 'rasta-core' ),
		'rasta-core'            => __( 'Rasta Core styles', 'rasta-core' ),
		'wp-block-library'      => __( 'Block library', 'rasta-core' ),
		'wc-blocks-style'       => __( 'WooCommerce blocks', 'rasta-core' ),
		'woocommerce-general'   => __( 'WooCommerce general', 'rasta-core' ),
		'contact-form-7'        => 'Contact Form 7',
		'elementor-icons'       => __( 'Elementor icons', 'rasta-core' ),
		'classic-theme-styles'  => __( 'Classic theme styles', 'rasta-core' ),
		'global-styles'         => __( 'Global styles', 'rasta-core' ),
	);
}

/**
 * The full Theme settings panel.
 */
function rasta_theme_options_schema() {
	$yes      = __( 'Yes', 'rasta-core' );
	$side     = array(
		'none'  => __( 'Without sidebar', 'rasta-core' ),
		'start' => __( 'Sidebar at start', 'rasta-core' ),
		'end'   => __( 'Sidebar at end', 'rasta-core' ),
	);
	$size     = array(
		'small'  => __( 'Small', 'rasta-core' ),
		'medium' => __( 'Medium', 'rasta-core' ),
		'large'  => __( 'Large', 'rasta-core' ),
	);
	$scheme   = array(
		''      => __( 'Default', 'rasta-core' ),
		'dark'  => __( 'Dark', 'rasta-core' ),
		'light' => __( 'Light', 'rasta-core' ),
	);
	$content  = array(
		'text'  => __( 'Text', 'rasta-core' ),
		'block' => __( 'HTML block', 'rasta-core' ),
	);
	$pager    = array(
		'numbers'  => __( 'Pagination links', 'rasta-core' ),
		'more'     => __( '“Load more” button', 'rasta-core' ),
		'infinite' => __( 'Infinite scrolling', 'rasta-core' ),
	);
	$cols6    = array_combine( range( 1, 6 ), range( 1, 6 ) );
	$spacing  = array(
		0  => '0',
		2  => '2',
		6  => '6',
		10 => '10',
		20 => '20',
		30 => '30',
	);
	$sidebar_group = function ( $p, $def = 'end' ) use ( $side, $size ) {
		return array(
			rasta_g( __( 'Sidebar', 'rasta-core' ) ),
			rasta_f( 'images', $p . '_sidebar', __( 'Sidebar position', 'rasta-core' ), $def, array( 'options' => $side ) ),
			rasta_f( 'buttons', $p . '_sidebar_size', __( 'Sidebar size', 'rasta-core' ), 'medium', array( 'options' => $size ) ),
			rasta_f( 'switch', $p . '_offcanvas', __( 'Off-canvas sidebar on desktop', 'rasta-core' ), 0, array( 'desc' => __( 'Show the sidebar in a slide-in panel opened by a button.', 'rasta-core' ) ) ),
		);
	};
	$label_pair = function ( $k, $title, $on, $bg, $fg = '#ffffff' ) {
		return array(
			rasta_g( $title ),
			rasta_f( 'switch', 'label_' . $k, $title, $on ),
			rasta_f( 'color', 'label_' . $k . '_bg', __( 'Background color', 'rasta-core' ), $bg ),
			rasta_f( 'color', 'label_' . $k . '_color', __( 'Text color', 'rasta-core' ), $fg ),
		);
	};
	$btn_set = function ( $p, $title ) use ( $scheme ) {
		return array(
			rasta_g( $title ),
			rasta_f(
				'images',
				$p . '_style',
				__( 'Buttons style', 'rasta-core' ),
				'flat',
				array(
					'options' => array(
						'flat'    => __( 'Flat', 'rasta-core' ),
						'3d'      => __( '3D', 'rasta-core' ),
						'round'   => __( 'Round', 'rasta-core' ),
						'rounded' => __( 'Rounded', 'rasta-core' ),
					),
				)
			),
			rasta_f( 'typography', $p . '_typo', __( 'Typography', 'rasta-core' ), array() ),
			rasta_f( 'color', $p . '_bg', __( 'Background color', 'rasta-core' ), '' ),
			rasta_f( 'color', $p . '_bg_hover', __( 'Background color on hover', 'rasta-core' ), '' ),
			rasta_f( 'buttons', $p . '_text', __( 'Text color scheme', 'rasta-core' ), '', array( 'options' => $scheme ) ),
			rasta_f( 'buttons', $p . '_text_hover', __( 'Text color scheme on hover', 'rasta-core' ), '', array( 'options' => $scheme ) ),
			rasta_f( 'spacing', $p . '_padding', __( 'Padding', 'rasta-core' ), array() ),
		);
	};

	$s = array();

	/* ===================================================================== General */
	$s['general'] = array(
		'title' => __( 'General', 'rasta-core' ),
		'icon'  => 'admin-generic',
		'store' => 'mod',
		'subs'  => array(
			'layout'   => array(
				'title'  => __( 'Layout', 'rasta-core' ),
				'fields' => array_merge(
					array(
						rasta_f( 'select', 'header_id', __( 'Header', 'rasta-core' ), '', array( 'options' => 'rasta_ts_headers', 'desc' => __( 'Default header for all pages. Build headers in Appearance → Header builder.', 'rasta-core' ) ) ),
						rasta_f(
							'select',
							'site_layout',
							__( 'Site width', 'rasta-core' ),
							'full',
							array(
								'options' => array(
									'full'   => __( 'Full width', 'rasta-core' ),
									'boxed'  => __( 'Boxed', 'rasta-core' ),
									'custom' => __( 'Custom width', 'rasta-core' ),
								),
							)
						),
						rasta_f( 'slider', 'container', __( 'Site custom width', 'rasta-core' ), 1280, array( 'min' => 960, 'max' => 1920, 'step' => 10, 'unit' => 'px' ) ),
						rasta_f( 'switch', 'back_to_top', __( 'Scroll to top button', 'rasta-core' ), 1 ),
					),
					$sidebar_group( 'page', 'none' )
				),
			),
			'banner'   => array(
				'title'  => __( 'Header banner', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'banner', __( 'Header banner', 'rasta-core' ), 0, array( 'desc' => __( 'A strip above the header with a promotional message.', 'rasta-core' ) ) ),
					rasta_g( __( 'Content', 'rasta-core' ) ),
					rasta_f( 'url', 'banner_link', __( 'Banner link', 'rasta-core' ), '' ),
					rasta_f( 'buttons', 'banner_type', __( 'Content type', 'rasta-core' ), 'text', array( 'options' => $content ) ),
					rasta_f( 'wysiwyg', 'banner_text', __( 'Banner content', 'rasta-core' ), '', array( 'requires' => array( 'banner_type', 'text' ) ) ),
					rasta_f( 'select', 'banner_block', __( 'HTML block', 'rasta-core' ), 0, array( 'options' => 'rasta_ts_blocks', 'requires' => array( 'banner_type', 'block' ) ) ),
					rasta_g( __( 'Style', 'rasta-core' ) ),
					rasta_f( 'bg', 'banner_bg', __( 'Background', 'rasta-core' ), array( 'color' => '#111827' ) ),
					rasta_f( 'buttons', 'banner_scheme', __( 'Text color scheme', 'rasta-core' ), 'light', array( 'options' => array_slice( $scheme, 1, null, true ) ) ),
					rasta_f( 'slider', 'banner_height', __( 'Height', 'rasta-core' ), 40, array( 'min' => 24, 'max' => 200, 'unit' => 'px', 'responsive' => true ) ),
					rasta_g( __( 'Settings', 'rasta-core' ) ),
					rasta_f( 'switch', 'banner_close', __( 'Close button', 'rasta-core' ), 1 ),
					rasta_f( 'number', 'banner_version', __( 'Banner version', 'rasta-core' ), 1, array( 'min' => 1, 'desc' => __( 'Increase to show the banner again to visitors who closed it.', 'rasta-core' ) ) ),
				),
			),
			'promo'    => array(
				'title'  => __( 'Promo popup', 'rasta-core' ),
				'store'  => 'opt',
				'fields' => array(
					rasta_f( 'switch', 'promo_on', __( 'Promo popup', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'promo_front', __( 'Only on the front page', 'rasta-core' ), 1 ),
					rasta_g( __( 'Content', 'rasta-core' ) ),
					rasta_f( 'select', 'promo_block', __( 'HTML block', 'rasta-core' ), 0, array( 'options' => 'rasta_ts_blocks' ) ),
					rasta_f( 'wysiwyg', 'promo_html', __( 'Popup content (used when no HTML block is selected)', 'rasta-core' ), '' ),
					rasta_g( __( 'Style', 'rasta-core' ) ),
					rasta_f( 'bg', 'promo_bg', __( 'Background', 'rasta-core' ), array( 'color' => '#ffffff' ) ),
					rasta_f( 'buttons', 'promo_scheme', __( 'Text color scheme', 'rasta-core' ), 'dark', array( 'options' => array_slice( $scheme, 1, null, true ) ) ),
					rasta_f( 'slider', 'promo_width', __( 'Popup width', 'rasta-core' ), 800, array( 'min' => 300, 'max' => 1400, 'unit' => 'px' ) ),
					rasta_f( 'slider', 'promo_padding', __( 'Popup padding', 'rasta-core' ), 30, array( 'min' => 0, 'max' => 100, 'unit' => 'px' ) ),
					rasta_g( __( 'Settings', 'rasta-core' ) ),
					rasta_f( 'switch', 'promo_hide_mobile', __( 'Hide on mobile', 'rasta-core' ), 1 ),
					rasta_f(
						'buttons',
						'promo_trigger',
						__( 'Show popup after', 'rasta-core' ),
						'time',
						array(
							'options' => array(
								'time'   => __( 'Some time', 'rasta-core' ),
								'scroll' => __( 'User scroll', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'number', 'promo_delay', __( 'Popup delay', 'rasta-core' ), 5, array( 'min' => 0, 'unit' => __( 'seconds', 'rasta-core' ), 'requires' => array( 'promo_trigger', 'time' ) ) ),
					rasta_f( 'slider', 'promo_scroll', __( 'Show after scrolling', 'rasta-core' ), 800, array( 'min' => 0, 'max' => 5000, 'step' => 50, 'unit' => 'px', 'requires' => array( 'promo_trigger', 'scroll' ) ) ),
					rasta_f( 'slider', 'promo_pages', __( 'Show after number of page views', 'rasta-core' ), 0, array( 'min' => 0, 'max' => 10 ) ),
					rasta_f( 'number', 'promo_days', __( 'Show again after', 'rasta-core' ), 7, array( 'min' => 0, 'unit' => __( 'days', 'rasta-core' ) ) ),
					rasta_f( 'number', 'promo_version', __( 'Popup version', 'rasta-core' ), 1, array( 'min' => 1, 'desc' => __( 'Increase to show the popup again to visitors who closed it.', 'rasta-core' ) ) ),
				),
			),
			'age'      => array(
				'title'  => __( 'Age verify popup', 'rasta-core' ),
				'store'  => 'opt',
				'fields' => array(
					rasta_f( 'switch', 'age_on', __( 'Age verification popup', 'rasta-core' ), 0 ),
					rasta_g( __( 'Content', 'rasta-core' ) ),
					rasta_f( 'textarea', 'age_text', __( 'Message', 'rasta-core' ), __( 'You must be 18 or older to enter this site.', 'rasta-core' ) ),
					rasta_f( 'textarea', 'age_error', __( 'Error message', 'rasta-core' ), __( 'You are not old enough to view this content.', 'rasta-core' ) ),
					rasta_f( 'url', 'age_redirect', __( 'Where to send visitors who are too young', 'rasta-core' ), 'https://www.google.com/', array( 'desc' => __( 'Leave empty to show the error message instead.', 'rasta-core' ) ) ),
					rasta_g( __( 'Style', 'rasta-core' ) ),
					rasta_f( 'bg', 'age_bg', __( 'Background', 'rasta-core' ), array( 'color' => '#ffffff' ) ),
					rasta_f( 'buttons', 'age_scheme', __( 'Text color scheme', 'rasta-core' ), 'dark', array( 'options' => array_slice( $scheme, 1, null, true ) ) ),
					rasta_f( 'slider', 'age_width', __( 'Width', 'rasta-core' ), 500, array( 'min' => 280, 'max' => 900, 'unit' => 'px' ) ),
				),
			),
			'cookies'  => array(
				'title'  => __( 'Cookie law info', 'rasta-core' ),
				'store'  => 'opt',
				'fields' => array(
					rasta_f( 'switch', 'cookie_on', __( 'Show cookies info', 'rasta-core' ), 0 ),
					rasta_f( 'textarea', 'cookie_text', __( 'Popup text', 'rasta-core' ), __( 'We use cookies to improve your experience. By using the site you accept our privacy policy.', 'rasta-core' ) ),
					rasta_f( 'page', 'cookie_page', __( 'Page with details', 'rasta-core' ), 0, array( 'desc' => __( 'Empty = the privacy policy page.', 'rasta-core' ) ) ),
					rasta_f( 'number', 'cookie_version', __( 'Cookies version', 'rasta-core' ), 1, array( 'min' => 1, 'desc' => __( 'Increase after changing the text to show it again to all visitors.', 'rasta-core' ) ) ),
				),
			),
			'navbar'   => array(
				'title'  => __( 'Mobile bottom navbar', 'rasta-core' ),
				'fields' => array_merge(
					array(
						rasta_f( 'switch', 'mobile_nav', __( 'Enable sticky navbar', 'rasta-core' ), 1, array( 'desc' => __( 'A toolbar fixed at the bottom of the screen on mobile devices.', 'rasta-core' ) ) ),
						rasta_f( 'switch', 'mobile_nav_labels', __( 'Navbar labels', 'rasta-core' ), 1 ),
						rasta_f(
							'sortable',
							'mobile_nav_items',
							__( 'Navbar buttons', 'rasta-core' ),
							array( 'home', 'shop', 'filters', 'wishlist', 'cart', 'account' ),
							array(
								'options' => array(
									'home'     => __( 'Home page', 'rasta-core' ),
									'shop'     => __( 'Shop page', 'rasta-core' ),
									'filters'  => __( 'Off-canvas sidebar', 'rasta-core' ),
									'wishlist' => __( 'Wishlist', 'rasta-core' ),
									'cart'     => __( 'Cart', 'rasta-core' ),
									'account'  => __( 'My account', 'rasta-core' ),
									'compare'  => __( 'Compare', 'rasta-core' ),
									'search'   => __( 'Search', 'rasta-core' ),
									'blog'     => __( 'Blog', 'rasta-core' ),
									'menu'     => __( 'Mobile menu', 'rasta-core' ),
									'custom1'  => __( 'Custom button 1', 'rasta-core' ),
									'custom2'  => __( 'Custom button 2', 'rasta-core' ),
									'custom3'  => __( 'Custom button 3', 'rasta-core' ),
								),
								'desc'    => __( 'Tick the buttons to show and drag to reorder.', 'rasta-core' ),
							)
						),
					),
					call_user_func(
						function () {
							$out = array();
							for ( $i = 1; $i <= 3; $i++ ) {
								/* translators: %d: button number */
								$out[] = rasta_g( sprintf( __( 'Custom button %d', 'rasta-core' ), $i ) );
								$out[] = rasta_f( 'url', 'mobile_nav_c' . $i . '_link', __( 'Link', 'rasta-core' ), '' );
								$out[] = rasta_f( 'text', 'mobile_nav_c' . $i . '_text', __( 'Text', 'rasta-core' ), '' );
								$out[] = rasta_f( 'image', 'mobile_nav_c' . $i . '_icon', __( 'Icon', 'rasta-core' ), '' );
							}
							return $out;
						}
					)
				),
			),
			'search'   => array(
				'title'  => __( 'Search', 'rasta-core' ),
				'store'  => 'opt',
				'fields' => array(
					rasta_g( __( 'Results', 'rasta-core' ) ),
					rasta_f( 'switch', 'search_sku', __( 'Search by product SKU', 'rasta-core' ), 1, array( 'store' => 'opt' ) ),
					rasta_f( 'switch', 'search_cats', __( 'Search by product categories', 'rasta-core' ), 0, array( 'store' => 'opt' ) ),
					rasta_f( 'switch', 'search_tags', __( 'Search by product tags', 'rasta-core' ), 0, array( 'store' => 'opt' ) ),
					rasta_f( 'switch', 'search_attrs', __( 'Search by product attributes', 'rasta-core' ), 0, array( 'store' => 'opt' ) ),
					rasta_f( 'switch', 'search_posts', __( 'Show blog posts in results', 'rasta-core' ), 0, array( 'store' => 'opt' ) ),
					rasta_g( __( 'Options', 'rasta-core' ) ),
					rasta_f( 'switch', 'search_category', __( 'Category dropdown in the header search', 'rasta-core' ), 0, array( 'store' => 'opt' ) ),
					rasta_f( 'textarea', 'search_popular', __( 'Popular search requests', 'rasta-core' ), '', array( 'store' => 'opt', 'desc' => __( 'One per line. Shown under the search field.', 'rasta-core' ) ) ),
					rasta_f( 'textarea', 'search_synonyms', __( 'Synonyms', 'rasta-core' ), '', array( 'store' => 'opt', 'placeholder' => 'shirt = blouse, jersey, polo', 'desc' => __( 'One group per line: word = synonym, synonym.', 'rasta-core' ) ) ),
					rasta_f( 'select', 'search_extra_block', __( 'Extra content in the search panel', 'rasta-core' ), 0, array( 'store' => 'opt', 'options' => 'rasta_ts_blocks' ) ),
				),
			),
			'sticky'   => array(
				'title'  => __( 'Sticky navigation', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'A slide-in navigation panel opened from the header “Sticky navigation” element.', 'rasta-core' ) ),
					rasta_f( 'select', 'sticky_nav_menu', __( 'Menu', 'rasta-core' ), 0, array( 'options' => 'rasta_ts_menus' ) ),
					rasta_f( 'text', 'sticky_nav_title', __( 'Title', 'rasta-core' ), __( 'Browse categories', 'rasta-core' ) ),
					rasta_f( 'buttons', 'sticky_nav_type', __( 'Bottom content type', 'rasta-core' ), 'text', array( 'options' => $content ) ),
					rasta_f( 'wysiwyg', 'sticky_nav_text', __( 'Bottom content', 'rasta-core' ), '', array( 'requires' => array( 'sticky_nav_type', 'text' ) ) ),
					rasta_f( 'select', 'sticky_nav_block', __( 'HTML block', 'rasta-core' ), 0, array( 'options' => 'rasta_ts_blocks', 'requires' => array( 'sticky_nav_type', 'block' ) ) ),
				),
			),
		),
	);

	/* ===================================================================== Page title */
	$s['title'] = array(
		'title' => __( 'Page title', 'rasta-core' ),
		'icon'  => 'heading',
		'store' => 'mod',
		'subs'  => array(
			'main' => array(
				'title'  => __( 'Page title', 'rasta-core' ),
				'fields' => array(
					rasta_f(
						'images',
						'title_design',
						__( 'Page title design', 'rasta-core' ),
						'default',
						array(
							'options' => array(
								'disabled' => __( 'Disabled', 'rasta-core' ),
								'default'  => __( 'Default', 'rasta-core' ),
								'centered' => __( 'Centered', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'buttons', 'title_size', __( 'Page title size', 'rasta-core' ), 'medium', array( 'options' => $size ) ),
					rasta_f( 'bg', 'title_bgset', __( 'Background', 'rasta-core' ), array( 'color' => '#f5f7fb' ) ),
					rasta_f( 'buttons', 'title_scheme', __( 'Text color scheme', 'rasta-core' ), 'dark', array( 'options' => array_slice( $scheme, 1, null, true ) ) ),
					rasta_g( __( 'SEO', 'rasta-core' ) ),
					rasta_f(
						'select',
						'title_tag',
						__( 'Title tag', 'rasta-core' ),
						'h1',
						array( 'options' => array_combine( array( 'h1', 'h2', 'h3', 'div', 'span' ), array( 'h1', 'h2', 'h3', 'div', 'span' ) ) )
					),
					rasta_f( 'switch', 'breadcrumbs', __( 'Show breadcrumbs', 'rasta-core' ), 1 ),
					rasta_f( 'text', 'breadcrumbs_sep', __( 'Breadcrumbs delimiter', 'rasta-core' ), '/' ),
					rasta_f( 'switch', 'breadcrumbs_seo', __( 'Use SEO plugin breadcrumbs (Yoast, Rank Math, AIOSEO, SEOPress) when available', 'rasta-core' ), 1 ),
				),
			),
		),
	);

	/* ===================================================================== Footer */
	$s['footer'] = array(
		'title' => __( 'Footer', 'rasta-core' ),
		'icon'  => 'align-wide',
		'store' => 'mod',
		'subs'  => array(
			'footer'     => array(
				'title'  => __( 'Footer', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'footer', __( 'Footer', 'rasta-core' ), 1 ),
					rasta_g( __( 'Content', 'rasta-core' ) ),
					rasta_f(
						'buttons',
						'footer_type',
						__( 'Footer content', 'rasta-core' ),
						'widgets',
						array(
							'options' => array(
								'widgets' => __( 'Widgets', 'rasta-core' ),
								'block'   => __( 'HTML block', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'select', 'footer_columns', __( 'Widget columns', 'rasta-core' ), 4, array( 'options' => array_combine( range( 1, 4 ), range( 1, 4 ) ), 'requires' => array( 'footer_type', 'widgets' ) ) ),
					rasta_f( 'select', 'footer_block', __( 'HTML block', 'rasta-core' ), 0, array( 'options' => 'rasta_ts_blocks', 'requires' => array( 'footer_type', 'block' ) ) ),
					rasta_g( __( 'Style', 'rasta-core' ) ),
					rasta_f( 'bg', 'footer_bgset', __( 'Background', 'rasta-core' ), array( 'color' => '#0f172a' ) ),
					rasta_f( 'buttons', 'footer_scheme', __( 'Text color scheme', 'rasta-core' ), 'light', array( 'options' => array_slice( $scheme, 1, null, true ) ) ),
					rasta_g( __( 'Settings', 'rasta-core' ) ),
					rasta_f( 'switch', 'footer_sticky', __( 'Sticky footer (revealed on scroll)', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'footer_collapse', __( 'Collapse widgets on mobile', 'rasta-core' ), 1 ),
				),
			),
			'copyrights' => array(
				'title'  => __( 'Copyrights', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'copyrights', __( 'Copyrights', 'rasta-core' ), 1 ),
					rasta_f(
						'images',
						'copyrights_layout',
						__( 'Copyrights layout', 'rasta-core' ),
						'two',
						array(
							'options' => array(
								'two'    => __( 'Two columns', 'rasta-core' ),
								'center' => __( 'Centered', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'textarea', 'footer_text', __( 'Copyrights text', 'rasta-core' ), '', array( 'desc' => __( 'HTML and shortcodes such as [social_buttons] or [rasta_block id=""] are allowed.', 'rasta-core' ) ) ),
					rasta_f( 'textarea', 'footer_text2', __( 'Text next to copyrights', 'rasta-core' ), '' ),
				),
			),
			'prefooter'  => array(
				'title'  => __( 'Prefooter', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'buttons', 'prefooter_type', __( 'Prefooter content', 'rasta-core' ), 'block', array( 'options' => $content ) ),
					rasta_f( 'textarea', 'prefooter_text', __( 'Prefooter text', 'rasta-core' ), '', array( 'requires' => array( 'prefooter_type', 'text' ) ) ),
					rasta_f( 'select', 'prefooter', __( 'HTML block', 'rasta-core' ), 0, array( 'options' => 'rasta_ts_blocks', 'requires' => array( 'prefooter_type', 'block' ) ) ),
				),
			),
		),
	);

	/* ===================================================================== Typography */
	$s['typography'] = array(
		'title' => __( 'Typography', 'rasta-core' ),
		'icon'  => 'editor-textcolor',
		'store' => 'mod',
		'subs'  => array(
			'basic'    => array(
				'title'  => __( 'Basic', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'Only the font weights you select are loaded. Vazirmatn is bundled; add more fonts under “Custom fonts”.', 'rasta-core' ) ),
					rasta_f( 'typography', 'typo_text', __( 'Text font', 'rasta-core' ), array( 'family' => 'Vazirmatn', 'weight' => '400', 'size' => 15 ) ),
					rasta_f( 'typography', 'typo_title', __( 'Title font (h1–h6)', 'rasta-core' ), array( 'weight' => '700' ) ),
					rasta_f( 'typography', 'typo_entities', __( 'Entities names font (post, product and category titles)', 'rasta-core' ), array( 'weight' => '600' ), array( 'hover' => true ) ),
					rasta_f( 'typography', 'typo_alt', __( 'Secondary font (.font-alt)', 'rasta-core' ), array() ),
					rasta_f( 'typography', 'typo_widget', __( 'Widget titles font', 'rasta-core' ), array( 'weight' => '600', 'size' => 15 ) ),
					rasta_f( 'typography', 'typo_nav', __( 'Header (navigation) font', 'rasta-core' ), array( 'weight' => '600', 'size' => 15 ), array( 'hover' => true ) ),
				),
			),
			'advanced' => array(
				'title'  => __( 'Advanced', 'rasta-core' ),
				'fields' => array(
					rasta_f(
						'repeater',
						'typo_rules',
						__( 'Advanced typography rules', 'rasta-core' ),
						array(),
						array(
							'item'   => __( 'Rule', 'rasta-core' ),
							'add'    => __( 'Add rule', 'rasta-core' ),
							'fields' => array(
								rasta_f( 'text', 'selector', __( 'CSS selector', 'rasta-core' ), '', array( 'placeholder' => '.site-header .menu a' ) ),
								rasta_f( 'typography', 'typo', __( 'Typography', 'rasta-core' ), array(), array( 'hover' => true ) ),
							),
						)
					),
				),
			),
			'fonts'    => array(
				'title'  => __( 'Custom fonts', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'Upload .woff2 (and optionally .woff) files to the Media Library, then add them here. The font name appears in every font family list.', 'rasta-core' ) ),
					rasta_f(
						'repeater',
						'custom_fonts',
						__( 'Custom fonts', 'rasta-core' ),
						array(),
						array(
							'item'   => __( 'Font', 'rasta-core' ),
							'add'    => __( 'Add font', 'rasta-core' ),
							'fields' => array(
								rasta_f( 'text', 'name', __( 'Font name', 'rasta-core' ), '' ),
								rasta_f( 'select', 'weight', __( 'Font weight', 'rasta-core' ), '400', array( 'options' => array_combine( array( '100', '200', '300', '400', '500', '600', '700', '800', '900' ), array( '100', '200', '300', '400', '500', '600', '700', '800', '900' ) ) ) ),
								rasta_f( 'url', 'woff2', __( '.woff2 file URL', 'rasta-core' ), '' ),
								rasta_f( 'url', 'woff', __( '.woff file URL', 'rasta-core' ), '' ),
							),
						)
					),
				),
			),
			'icons'    => array(
				'title'  => __( 'Icon fonts', 'rasta-core' ),
				'fields' => array(
					rasta_f(
						'images',
						'icon_style',
						__( 'Icons design', 'rasta-core' ),
						'line',
						array(
							'options' => array(
								'line'  => __( 'Outline icons', 'rasta-core' ),
								'solid' => __( 'Solid icons', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'buttons', 'icon_weight', __( 'Icon stroke', 'rasta-core' ), 'regular', array( 'options' => array( 'light' => __( 'Light', 'rasta-core' ), 'regular' => __( 'Regular', 'rasta-core' ), 'bold' => __( 'Bold', 'rasta-core' ) ) ) ),
				),
			),
			'adobe'    => array(
				'title'  => __( 'Adobe fonts', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'text', 'adobe_project', __( 'Adobe Fonts project ID', 'rasta-core' ), '', array( 'desc' => __( 'Loads https://use.typekit.net/{id}.css. Leave empty to disable.', 'rasta-core' ) ) ),
					rasta_f( 'text', 'adobe_families', __( 'Font family names', 'rasta-core' ), '', array( 'desc' => __( 'Comma-separated names to add to the font lists.', 'rasta-core' ) ) ),
				),
			),
		),
	);

	/* ===================================================================== Styles & colors */
	$s['styles'] = array(
		'title' => __( 'Styles and colors', 'rasta-core' ),
		'icon'  => 'art',
		'store' => 'mod',
		'subs'  => array(
			'styles'   => array(
				'title'  => __( 'Styles', 'rasta-core' ),
				'fields' => array(
					rasta_f(
						'images',
						'radius_preset',
						__( 'Elements border radius', 'rasta-core' ),
						'12',
						array(
							'options' => array(
								'0'      => '0',
								'5'      => '5',
								'8'      => '8',
								'12'     => '12',
								'custom' => __( 'Custom', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'slider', 'radius', __( 'Custom border radius', 'rasta-core' ), 12, array( 'min' => 0, 'max' => 40, 'unit' => 'px', 'requires' => array( 'radius_preset', 'custom' ) ) ),
					rasta_f( 'switch', 'dark_skin', __( 'Dark skin', 'rasta-core' ), 0, array( 'desc' => __( 'Dark backgrounds and light text across the site.', 'rasta-core' ) ) ),
					rasta_g( __( 'Keyboard focus outline', 'rasta-core' ) ),
					rasta_f( 'select', 'focus_style', __( 'Outline style', 'rasta-core' ), 'solid', array( 'options' => array( 'solid' => 'solid', 'dashed' => 'dashed', 'dotted' => 'dotted', 'double' => 'double' ) ) ),
					rasta_f( 'slider', 'focus_width', __( 'Outline width', 'rasta-core' ), 2, array( 'min' => 1, 'max' => 6, 'unit' => 'px' ) ),
					rasta_f( 'color', 'focus_color', __( 'Outline color', 'rasta-core' ), '' ),
				),
			),
			'colors'   => array(
				'title'  => __( 'Colors', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'color', 'primary', __( 'Primary color', 'rasta-core' ), '#2563eb' ),
					rasta_f( 'color', 'accent', __( 'Secondary color', 'rasta-core' ), '#ef4444' ),
					rasta_f( 'color', 'text_color', __( 'Text color', 'rasta-core' ), '#1f2937' ),
					rasta_f( 'color', 'heading_color', __( 'Headings color', 'rasta-core' ), '#111827' ),
					rasta_f( 'color', 'browser_color', __( 'Mobile browser top bar color', 'rasta-core' ), '', array( 'desc' => __( 'Sets the theme-color meta tag.', 'rasta-core' ) ) ),
				),
			),
			'bgs'      => array(
				'title'  => __( 'Pages background', 'rasta-core' ),
				'fields' => array(
					rasta_g( __( 'General', 'rasta-core' ) ),
					rasta_f( 'bg', 'bg_site', __( 'Site background', 'rasta-core' ), array() ),
					rasta_g( __( 'Shop', 'rasta-core' ) ),
					rasta_f( 'bg', 'bg_shop', __( 'Products archive background', 'rasta-core' ), array() ),
					rasta_f( 'bg', 'bg_product', __( 'Single product background', 'rasta-core' ), array() ),
					rasta_g( __( 'Blog', 'rasta-core' ) ),
					rasta_f( 'bg', 'bg_blog', __( 'Blog archive background', 'rasta-core' ), array() ),
					rasta_f( 'bg', 'bg_post', __( 'Single post background', 'rasta-core' ), array() ),
					rasta_g( __( 'Portfolio', 'rasta-core' ) ),
					rasta_f( 'bg', 'bg_portfolio', __( 'Portfolio archive background', 'rasta-core' ), array() ),
					rasta_f( 'bg', 'bg_project', __( 'Single project background', 'rasta-core' ), array() ),
				),
			),
			'buttons'  => array(
				'title'  => __( 'Buttons', 'rasta-core' ),
				'fields' => array_merge(
					$btn_set( 'btn', __( 'Default buttons', 'rasta-core' ) ),
					$btn_set( 'btn_accent', __( 'Accented buttons', 'rasta-core' ) ),
					array(
						rasta_g( __( 'Advanced button styles', 'rasta-core' ) ),
						rasta_f(
							'repeater',
							'btn_rules',
							__( 'Button rules', 'rasta-core' ),
							array(),
							array(
								'item'   => __( 'Rule', 'rasta-core' ),
								'add'    => __( 'Add rule', 'rasta-core' ),
								'fields' => array(
									rasta_f( 'text', 'selector', __( 'CSS selector', 'rasta-core' ), '' ),
									rasta_f( 'typography', 'typo', __( 'Typography', 'rasta-core' ), array(), array( 'hover' => true ) ),
									rasta_f( 'color', 'bg', __( 'Background color', 'rasta-core' ), '' ),
									rasta_f( 'color', 'bg_hover', __( 'Background color on hover', 'rasta-core' ), '' ),
									rasta_f( 'spacing', 'padding', __( 'Padding', 'rasta-core' ), array() ),
								),
							)
						),
					)
				),
			),
			'forms'    => array(
				'title'  => __( 'Forms', 'rasta-core' ),
				'fields' => array(
					rasta_f(
						'images',
						'form_style',
						__( 'Form fields style', 'rasta-core' ),
						'rounded',
						array(
							'options' => array(
								'pill'      => __( 'Pill', 'rasta-core' ),
								'rounded'   => __( 'Rounded', 'rasta-core' ),
								'square'    => __( 'Square', 'rasta-core' ),
								'underline' => __( 'Underlined', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'buttons', 'form_border', __( 'Form fields border width', 'rasta-core' ), '1', array( 'options' => array( '0' => '0', '1' => '1', '2' => '2' ) ) ),
					rasta_f( 'color', 'form_text', __( 'Text color', 'rasta-core' ), '' ),
					rasta_f( 'color', 'form_placeholder', __( 'Placeholder color', 'rasta-core' ), '' ),
					rasta_f( 'color', 'form_border_color', __( 'Border color', 'rasta-core' ), '' ),
					rasta_f( 'color', 'form_border_focus', __( 'Border color on focus', 'rasta-core' ), '' ),
					rasta_f( 'color', 'form_bg', __( 'Background color', 'rasta-core' ), '' ),
				),
			),
			'notices'  => array(
				'title'  => __( 'Notices', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'color', 'notice_success_bg', __( 'Success notice background', 'rasta-core' ), '#459647' ),
					rasta_f( 'color', 'notice_success_color', __( 'Success notice text color', 'rasta-core' ), '#ffffff' ),
					rasta_f( 'color', 'notice_warning_bg', __( 'Warning notice background', 'rasta-core' ), '#e0b252' ),
					rasta_f( 'color', 'notice_warning_color', __( 'Warning notice text color', 'rasta-core' ), '#ffffff' ),
				),
			),
			'carousel' => array(
				'title'  => __( 'Carousel', 'rasta-core' ),
				'fields' => array(
					rasta_g( __( 'Arrows', 'rasta-core' ) ),
					rasta_f( 'buttons', 'arrows_position', __( 'Arrows position', 'rasta-core' ), 'sep', array( 'options' => array( 'sep' => __( 'Separate', 'rasta-core' ), 'together' => __( 'Together', 'rasta-core' ) ) ) ),
					rasta_f( 'buttons', 'arrows_icon', __( 'Arrows icon type', 'rasta-core' ), 'chevron', array( 'options' => array( 'chevron' => __( 'Chevron', 'rasta-core' ), 'arrow' => __( 'Arrow', 'rasta-core' ) ) ) ),
					rasta_f( 'slider', 'arrows_size', __( 'Arrows size', 'rasta-core' ), 40, array( 'min' => 20, 'max' => 80, 'unit' => 'px', 'responsive' => true ) ),
					rasta_f( 'slider', 'arrows_offset', __( 'Horizontal offset', 'rasta-core' ), 0, array( 'min' => -60, 'max' => 60, 'unit' => 'px' ) ),
					rasta_f( 'color', 'arrows_color', __( 'Arrows color', 'rasta-core' ), '' ),
					rasta_f( 'color', 'arrows_color_hover', __( 'Arrows color on hover', 'rasta-core' ), '' ),
					rasta_f( 'color', 'arrows_bg', __( 'Arrows background', 'rasta-core' ), '' ),
					rasta_f( 'color', 'arrows_bg_hover', __( 'Arrows background on hover', 'rasta-core' ), '' ),
					rasta_g( __( 'Pagination', 'rasta-core' ) ),
					rasta_f( 'slider', 'dots_size', __( 'Dots size', 'rasta-core' ), 8, array( 'min' => 4, 'max' => 20, 'unit' => 'px', 'responsive' => true ) ),
					rasta_f( 'color', 'dots_bg', __( 'Dots color', 'rasta-core' ), '' ),
					rasta_f( 'color', 'dots_active', __( 'Active dot color', 'rasta-core' ), '' ),
					rasta_g( __( 'Scrollbar', 'rasta-core' ) ),
					rasta_f( 'slider', 'scrollbar_height', __( 'Scrollbar height', 'rasta-core' ), 4, array( 'min' => 2, 'max' => 12, 'unit' => 'px' ) ),
					rasta_f( 'color', 'scrollbar_bg', __( 'Scrollbar background', 'rasta-core' ), '' ),
					rasta_f( 'color', 'scrollbar_drag', __( 'Scrollbar handle color', 'rasta-core' ), '' ),
				),
			),
			'links'    => array(
				'title'  => __( 'Links', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'color', 'link_color', __( 'Link color', 'rasta-core' ), '' ),
					rasta_f( 'color', 'link_hover', __( 'Link color on hover', 'rasta-core' ), '' ),
					rasta_f( 'select', 'link_underline', __( 'Underline style', 'rasta-core' ), 'none', array( 'options' => array( 'none' => __( 'None', 'rasta-core' ), 'solid' => 'solid', 'dotted' => 'dotted', 'dashed' => 'dashed', 'wavy' => 'wavy' ) ) ),
					rasta_f( 'select', 'link_underline_hover', __( 'Underline style on hover', 'rasta-core' ), 'solid', array( 'options' => array( 'none' => __( 'None', 'rasta-core' ), 'solid' => 'solid', 'dotted' => 'dotted', 'dashed' => 'dashed', 'wavy' => 'wavy' ) ) ),
					rasta_f( 'color', 'link_underline_color', __( 'Underline color', 'rasta-core' ), '' ),
				),
			),
		),
	);

	/* ===================================================================== Blog */
	$s['blog'] = array(
		'title' => __( 'Blog', 'rasta-core' ),
		'icon'  => 'admin-post',
		'store' => 'mod',
		'subs'  => array(
			'archive' => array(
				'title'  => __( 'Blog archive', 'rasta-core' ),
				'fields' => array_merge(
					array(
						rasta_g( __( 'Style', 'rasta-core' ) ),
						rasta_f(
							'select',
							'blog_layout',
							__( 'Blog design', 'rasta-core' ),
							'grid',
							array(
								'options' => array(
									'grid'    => __( 'Grid', 'rasta-core' ),
									'list'    => __( 'List', 'rasta-core' ),
									'masonry' => __( 'Masonry', 'rasta-core' ),
									'small'   => __( 'Small images', 'rasta-core' ),
									'chess'   => __( 'Chess', 'rasta-core' ),
								),
							)
						),
						rasta_f( 'select', 'blog_image_size', __( 'Images size', 'rasta-core' ), 'medium_large', array( 'options' => 'rasta_ts_image_sizes' ) ),
						rasta_f( 'buttons', 'blog_style', __( 'Blog style', 'rasta-core' ), 'bg', array( 'options' => array( 'flat' => __( 'Flat', 'rasta-core' ), 'bg' => __( 'With background', 'rasta-core' ) ) ) ),
						rasta_f( 'switch', 'blog_shadow', __( 'Shadow', 'rasta-core' ), 1 ),
						rasta_g( __( 'Layout', 'rasta-core' ) ),
						rasta_f( 'buttons', 'blog_columns', __( 'Columns', 'rasta-core' ), 3, array( 'options' => array_combine( range( 1, 4 ), range( 1, 4 ) ) ) ),
						rasta_f( 'buttons', 'blog_spacing', __( 'Space between posts', 'rasta-core' ), 20, array( 'options' => $spacing ) ),
						rasta_f( 'buttons', 'blog_pagination', __( 'Pagination', 'rasta-core' ), 'numbers', array( 'options' => $pager ) ),
					),
					$sidebar_group( 'blog' ),
					array(
						rasta_g( __( 'Post options', 'rasta-core' ) ),
						rasta_f( 'buttons', 'blog_content', __( 'Posts excerpt', 'rasta-core' ), 'excerpt', array( 'options' => array( 'excerpt' => __( 'Excerpt', 'rasta-core' ), 'full' => __( 'Full content', 'rasta-core' ) ) ) ),
						rasta_f( 'buttons', 'excerpt_unit', __( 'Excerpt length by', 'rasta-core' ), 'words', array( 'options' => array( 'words' => __( 'Words', 'rasta-core' ), 'letters' => __( 'Letters', 'rasta-core' ) ) ) ),
						rasta_f( 'number', 'excerpt_length', __( 'Excerpt length', 'rasta-core' ), 25, array( 'min' => 0 ) ),
						rasta_g( __( 'Elements', 'rasta-core' ) ),
						rasta_f( 'switch', 'blog_el_title', __( 'Title', 'rasta-core' ), 1 ),
						rasta_f( 'switch', 'post_meta', __( 'Meta (author, date)', 'rasta-core' ), 1 ),
						rasta_f( 'switch', 'blog_el_cats', __( 'Categories', 'rasta-core' ), 1 ),
						rasta_f( 'switch', 'blog_el_text', __( 'Post text', 'rasta-core' ), 1 ),
						rasta_f( 'switch', 'blog_el_more', __( 'Read more button', 'rasta-core' ), 1 ),
						rasta_f( 'switch', 'blog_el_date', __( 'Published date badge', 'rasta-core' ), 1 ),
					)
				),
			),
			'single'  => array(
				'title'  => __( 'Single post', 'rasta-core' ),
				'fields' => array_merge(
					array(
						rasta_g( __( 'Layout', 'rasta-core' ) ),
						rasta_f( 'images', 'post_design', __( 'Post design', 'rasta-core' ), 'default', array( 'options' => array( 'default' => __( 'Default', 'rasta-core' ), 'large' => __( 'Large image', 'rasta-core' ) ) ) ),
						rasta_f( 'select', 'post_header', __( 'Custom single post header', 'rasta-core' ), '', array( 'options' => 'rasta_ts_headers' ) ),
					),
					$sidebar_group( 'post' ),
					array(
						rasta_g( __( 'Elements', 'rasta-core' ) ),
						rasta_f( 'switch', 'post_share', __( 'Share buttons', 'rasta-core' ), 1 ),
						rasta_f( 'switch', 'post_nav', __( 'Posts navigation', 'rasta-core' ), 1 ),
						rasta_f( 'switch', 'author_box', __( 'Author bio', 'rasta-core' ), 1 ),
						rasta_f( 'switch', 'related_posts', __( 'Related posts', 'rasta-core' ), 1 ),
						rasta_f( 'switch', 'post_date', __( 'Published date', 'rasta-core' ), 1 ),
						rasta_g( __( 'Settings', 'rasta-core' ) ),
						rasta_f( 'switch', 'post_gallery_justified', __( 'Justified galleries in posts', 'rasta-core' ), 0 ),
					)
				),
			),
		),
	);

	/* ===================================================================== Portfolio */
	$s['portfolio'] = array(
		'title' => __( 'Portfolio', 'rasta-core' ),
		'icon'  => 'portfolio',
		'store' => 'mod',
		'subs'  => array(
			'general' => array(
				'title'  => __( 'Portfolio', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'Turn the portfolio on or off in Rasta → Settings → Modules.', 'rasta-core' ) ),
					rasta_f( 'page', 'portfolio_page', __( 'Portfolio page', 'rasta-core' ), 0 ),
					rasta_f( 'text', 'portfolio_slug', __( 'Project URL slug', 'rasta-core' ), 'project', array( 'store' => 'opt' ) ),
					rasta_f( 'text', 'portfolio_cat_slug', __( 'Category URL slug', 'rasta-core' ), 'project-category', array( 'store' => 'opt', 'desc' => __( 'Permalinks are refreshed automatically after saving.', 'rasta-core' ) ) ),
				),
			),
			'archive' => array(
				'title'  => __( 'Portfolio archive', 'rasta-core' ),
				'fields' => array_merge(
					array(
						rasta_f( 'switch', 'portfolio_full', __( 'Full width portfolio', 'rasta-core' ), 0 ),
						rasta_f( 'buttons', 'portfolio_columns', __( 'Columns', 'rasta-core' ), 3, array( 'store' => 'opt', 'options' => $cols6 ) ),
						rasta_f( 'buttons', 'portfolio_spacing', __( 'Space between projects', 'rasta-core' ), 20, array( 'options' => $spacing ) ),
						rasta_f( 'number', 'portfolio_per_page', __( 'Items per page', 'rasta-core' ), 12, array( 'min' => 1 ) ),
						rasta_f( 'buttons', 'portfolio_pagination', __( 'Pagination', 'rasta-core' ), 'numbers', array( 'options' => $pager ) ),
						rasta_f( 'select', 'portfolio_orderby', __( 'Order by', 'rasta-core' ), 'date', array( 'options' => array( 'date' => __( 'Date', 'rasta-core' ), 'title' => __( 'Title', 'rasta-core' ), 'menu_order' => __( 'Menu order', 'rasta-core' ), 'rand' => __( 'Random', 'rasta-core' ) ) ) ),
						rasta_f( 'buttons', 'portfolio_order', __( 'Order', 'rasta-core' ), 'DESC', array( 'options' => array( 'ASC' => __( 'Ascending', 'rasta-core' ), 'DESC' => __( 'Descending', 'rasta-core' ) ) ) ),
					),
					$sidebar_group( 'portfolio', 'none' ),
					array(
						rasta_g( __( 'Project options', 'rasta-core' ) ),
						rasta_f(
							'images',
							'portfolio_style',
							__( 'Projects hover style', 'rasta-core' ),
							'below',
							array(
								'options' => array(
									'center' => __( 'Text on image', 'rasta-core' ),
									'below'  => __( 'Text below image', 'rasta-core' ),
									'bar'    => __( 'Dark bar at bottom', 'rasta-core' ),
									'hover'  => __( 'Text on hover', 'rasta-core' ),
								),
							)
						),
						rasta_f( 'select', 'portfolio_image_size', __( 'Images size', 'rasta-core' ), 'medium_large', array( 'options' => 'rasta_ts_image_sizes' ) ),
						rasta_f( 'switch', 'portfolio_filter', __( 'Show categories filters', 'rasta-core' ), 1, array( 'store' => 'opt' ) ),
						rasta_f( 'buttons', 'portfolio_filters_type', __( 'Filters type', 'rasta-core' ), 'masonry', array( 'options' => array( 'links' => __( 'Links', 'rasta-core' ), 'masonry' => __( 'Filter on page', 'rasta-core' ) ) ) ),
					)
				),
			),
			'single'  => array(
				'title'  => __( 'Single project', 'rasta-core' ),
				'fields' => array_merge(
					array(
						rasta_f( 'select', 'project_header', __( 'Custom single project header', 'rasta-core' ), '', array( 'options' => 'rasta_ts_headers' ) ),
						rasta_f( 'switch', 'project_title', __( 'Project name in page title', 'rasta-core' ), 1 ),
					),
					$sidebar_group( 'project', 'none' ),
					array(
						rasta_g( __( 'Elements', 'rasta-core' ) ),
						rasta_f( 'switch', 'project_nav', __( 'Projects navigation', 'rasta-core' ), 1 ),
						rasta_f( 'switch', 'portfolio_related', __( 'Related projects', 'rasta-core' ), 1, array( 'store' => 'opt' ) ),
					)
				),
			),
		),
	);

	/* ===================================================================== Shop (features) */
	$s['shop'] = array(
		'title' => __( 'Shop', 'rasta-core' ),
		'icon'  => 'cart',
		'store' => 'opt',
		'subs'  => array(
			'shop'      => array(
				'title'  => __( 'Shop', 'rasta-core' ),
				'fields' => array(
					rasta_g( __( 'Cart widget', 'rasta-core' ) ),
					rasta_f(
						'buttons',
						'after_add',
						__( 'Action after add to cart', 'rasta-core' ),
						'widget',
						array(
							'store'   => 'mod',
							'options' => array(
								'popup'  => __( 'Show popup', 'rasta-core' ),
								'widget' => __( 'Open side cart', 'rasta-core' ),
								'none'   => __( 'No action', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'switch', 'cart_autohide', __( 'Hide side cart automatically', 'rasta-core' ), 0, array( 'store' => 'mod', 'requires' => array( 'after_add', 'widget' ) ) ),
					rasta_f( 'switch', 'minicart_qty', __( 'Quantity input in side cart', 'rasta-core' ), 1, array( 'store' => 'mod' ) ),
					rasta_g( __( 'SKU', 'rasta-core' ) ),
					rasta_f( 'switch', 'sku_minicart', __( 'Show SKU in mini cart', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'sku_cart', __( 'Show SKU on cart page', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'sku_checkout', __( 'Show SKU on checkout page', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'sku_order', __( 'Show SKU in order details', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'sku_email', __( 'Show SKU in customer emails', 'rasta-core' ), 0 ),
					rasta_g( __( 'Catalog and access', 'rasta-core' ) ),
					rasta_f( 'switch', 'catalog_mode', __( 'Catalog mode', 'rasta-core' ), 0, array( 'desc' => __( 'Hide all “Add to cart” buttons, the cart and checkout.', 'rasta-core' ) ) ),
					rasta_f( 'switch', 'login_prices', __( 'Login to see add to cart and prices', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'size_guide', __( 'Size guides', 'rasta-core' ), 0, array( 'desc' => __( 'Choose a size guide (HTML block) per product in the product data box.', 'rasta-core' ) ) ),
					rasta_g( __( 'New status', 'rasta-core' ) ),
					rasta_f( 'slider', 'label_new_days', __( 'Mark products as “New” for', 'rasta-core' ), 14, array( 'min' => 0, 'max' => 90, 'unit' => __( 'days', 'rasta-core' ), 'desc' => __( '0 disables automatic marking.', 'rasta-core' ) ) ),
					rasta_g( __( 'Marketing', 'rasta-core' ) ),
					rasta_f( 'switch', 'email_consent', __( 'Email marketing consent checkbox', 'rasta-core' ), 0, array( 'desc' => __( 'Adds an opt-in checkbox to checkout and registration and stores the answer on the customer.', 'rasta-core' ) ) ),
				),
			),
			'variable'  => array(
				'title'  => __( 'Variable products', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'quick_shop', __( 'Quick shop for variable products', 'rasta-core' ), 1, array( 'desc' => __( 'Choose options on the product card without opening the product.', 'rasta-core' ) ) ),
					rasta_g( __( 'Attribute swatches', 'rasta-core' ) ),
					rasta_f( 'select', 'grid_swatch_attr', __( 'Attribute shown on product cards', 'rasta-core' ), '', array( 'options' => 'rasta_ts_attributes' ) ),
					rasta_f( 'number', 'grid_swatch_limit', __( 'Limit swatches on cards', 'rasta-core' ), 0, array( 'min' => 0, 'desc' => __( '0 = show all.', 'rasta-core' ) ) ),
					rasta_f( 'switch', 'swatch_variation_images', __( 'Use variation images for swatches', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'swatch_all_buttons', __( 'Show every variation attribute as buttons', 'rasta-core' ), 0, array( 'desc' => __( 'Attributes with their own swatch style keep it.', 'rasta-core' ) ) ),
					rasta_f( 'switch', 'swatch_selected_name', __( 'Show selected option name', 'rasta-core' ), 0 ),
					rasta_g( __( 'Price', 'rasta-core' ) ),
					rasta_f( 'switch', 'hide_from_price', __( 'Show only the lowest price (no range)', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'variation_price_dedupe', __( 'Hide the variation price when it equals the main price', 'rasta-core' ), 1 ),
				),
			),
			'labels'    => array(
				'title'  => __( 'Product labels', 'rasta-core' ),
				'fields' => array_merge(
					array(
						rasta_f( 'images', 'label_shape', __( 'Label shape', 'rasta-core' ), 'rounded', array( 'options' => array( 'circle' => __( 'Circle', 'rasta-core' ), 'rect' => __( 'Rectangle', 'rasta-core' ), 'rounded' => __( 'Rounded', 'rasta-core' ) ) ) ),
					),
					$label_pair( 'sale', __( '“Sale” label', 'rasta-core' ), 1, '#ef4444' ),
					array( rasta_f( 'switch', 'label_sale_percent', __( 'Show discount percentage', 'rasta-core' ), 1 ) ),
					$label_pair( 'new', __( '“New” label', 'rasta-core' ), 1, '#16a34a' ),
					$label_pair( 'hot', __( '“Hot” label (featured)', 'rasta-core' ), 1, '#f59e0b' ),
					$label_pair( 'oos', __( '“Sold out” label', 'rasta-core' ), 1, '#6b7280' )
				),
			),
			'brands'    => array(
				'title'  => __( 'Brands', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'select', 'brand_attr', __( 'Brand attribute', 'rasta-core' ), '', array( 'options' => 'rasta_ts_attributes', 'desc' => __( 'Upload a logo for each brand term (Products → Attributes → Configure terms).', 'rasta-core' ) ) ),
					rasta_f( 'switch', 'brand_single', __( 'Show brand on single product', 'rasta-core' ), 0 ),
					rasta_f( 'buttons', 'brand_position', __( 'Brand position', 'rasta-core' ), 'title', array( 'options' => array( 'title' => __( 'Next to title', 'rasta-core' ), 'meta' => __( 'In product meta', 'rasta-core' ) ) ) ),
					rasta_f( 'switch', 'brand_tab', __( 'Show brand tab', 'rasta-core' ), 0 ),
					rasta_f( 'number', 'brand_tab_priority', __( 'Brand tab priority', 'rasta-core' ), 50 ),
				),
			),
			'quickview' => array(
				'title'  => __( 'Quick view', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'images', 'qv_layout', __( 'Quick view layout', 'rasta-core' ), 'horizontal', array( 'options' => array( 'horizontal' => __( 'Horizontal', 'rasta-core' ), 'vertical' => __( 'Vertical', 'rasta-core' ) ) ) ),
					rasta_f( 'slider', 'qv_width', __( 'Quick view width', 'rasta-core' ), 920, array( 'min' => 400, 'max' => 1400, 'unit' => 'px' ) ),
					rasta_f( 'switch', 'qv_variations', __( 'Show variations in quick view', 'rasta-core' ), 1 ),
				),
			),
			'compare'   => array(
				'title'  => __( 'Compare', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'page', 'compare_page', __( 'Compare page', 'rasta-core' ), 0, array( 'desc' => __( 'A page containing the [rasta_compare] shortcode.', 'rasta-core' ) ) ),
					rasta_f(
						'multi',
						'compare_fields',
						__( 'Fields to compare', 'rasta-core' ),
						array( 'price', 'rating', 'description', 'sku', 'stock', 'attributes' ),
						array(
							'options' => array(
								'price'       => __( 'Price', 'rasta-core' ),
								'rating'      => __( 'Rating', 'rasta-core' ),
								'description' => __( 'Description', 'rasta-core' ),
								'sku'         => __( 'SKU', 'rasta-core' ),
								'stock'       => __( 'Availability', 'rasta-core' ),
								'attributes'  => __( 'Attributes', 'rasta-core' ),
								'dimensions'  => __( 'Dimensions', 'rasta-core' ),
								'weight'      => __( 'Weight', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'textarea', 'compare_empty', __( 'Empty compare text', 'rasta-core' ), __( 'Compare list is empty. Add products from the shop.', 'rasta-core' ) ),
					rasta_f( 'switch', 'compare_loop', __( 'Show button on product cards', 'rasta-core' ), 1 ),
				),
			),
			'wishlist'  => array(
				'title'  => __( 'Wishlist', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'page', 'wishlist_page', __( 'Wishlist page', 'rasta-core' ), 0, array( 'desc' => __( 'A page containing the [rasta_wishlist] shortcode.', 'rasta-core' ) ) ),
					rasta_f( 'switch', 'wishlist_logged', __( 'Only for logged-in users', 'rasta-core' ), 0 ),
					rasta_f( 'textarea', 'wishlist_empty', __( 'Empty wishlist text', 'rasta-core' ), __( 'Your wishlist is empty.', 'rasta-core' ) ),
					rasta_f( 'switch', 'wishlist_loop', __( 'Show button on product cards', 'rasta-core' ), 1 ),
				),
			),
			'waitlist'  => array(
				'title'  => __( 'Waitlist', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'waitlist_logged', __( 'Login required to join', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'waitlist_privacy', __( 'Privacy policy checkbox', 'rasta-core' ), 0 ),
					rasta_f( 'textarea', 'waitlist_sms', __( 'Back-in-stock SMS', 'rasta-core' ), __( '{product} is back in stock: {link}', 'rasta-core' ), array( 'desc' => __( 'Placeholders: {product} {link}. The same text is e-mailed.', 'rasta-core' ) ) ),
				),
			),
			'cart'      => array(
				'title'  => __( 'Cart', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'cart_auto_update', __( 'Update cart when the quantity changes', 'rasta-core' ), 1 ),
					rasta_f( 'textarea', 'cart_empty_text', __( 'Empty cart text', 'rasta-core' ), '' ),
				),
			),
			'checkout'  => array(
				'title'  => __( 'Checkout', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'checkout_image', __( 'Product image in order summary', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'checkout_remove', __( 'Remove button in order summary', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'checkout_link', __( 'Link products in order summary', 'rasta-core' ), 0 ),
				),
			),
			'thanks'    => array(
				'title'  => __( 'Thank you page', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'buttons', 'thanks_type', __( 'Extra content type', 'rasta-core' ), 'text', array( 'options' => $content ) ),
					rasta_f( 'wysiwyg', 'thanks_text', __( 'Extra content', 'rasta-core' ), '', array( 'requires' => array( 'thanks_type', 'text' ) ) ),
					rasta_f( 'select', 'thanks_block', __( 'HTML block', 'rasta-core' ), 0, array( 'options' => 'rasta_ts_blocks', 'requires' => array( 'thanks_type', 'block' ) ) ),
					rasta_f( 'switch', 'thanks_default', __( 'Default WooCommerce thank-you content', 'rasta-core' ), 1 ),
				),
			),
			'fbt'       => array(
				'title'  => __( 'Frequently bought together', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'Pick bundle products in the product data box (“Frequently bought together”). Module: Rasta → Settings → Modules.', 'rasta-core' ) ),
					rasta_f( 'buttons', 'fbt_columns', __( 'Columns', 'rasta-core' ), 3, array( 'options' => array_combine( range( 2, 5 ), range( 2, 5 ) ) ) ),
				),
			),
			'gifts'     => array(
				'title'  => __( 'Free gifts', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'Gift rules are managed in Products → Free gifts (module “Free gifts”).', 'rasta-core' ) ),
					rasta_f( 'number', 'gifts_max', __( 'Maximum gifts per order', 'rasta-core' ), 5, array( 'min' => 1 ) ),
					rasta_f( 'text', 'gifts_price_text', __( 'Gift price text', 'rasta-core' ), __( 'Free', 'rasta-core' ) ),
				),
			),
			'fsb'       => array(
				'title'  => __( 'Free shipping bar', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'fsb', __( 'Free shipping bar', 'rasta-core' ), 0 ),
					rasta_f( 'buttons', 'fsb_source', __( 'Calculation', 'rasta-core' ), 'wc', array( 'options' => array( 'custom' => __( 'Custom amount', 'rasta-core' ), 'wc' => __( 'From WooCommerce free shipping method', 'rasta-core' ) ) ) ),
					rasta_f( 'number', 'fsb_goal', __( 'Goal amount', 'rasta-core' ), 1000000, array( 'min' => 0, 'requires' => array( 'fsb_source', 'custom' ) ) ),
					rasta_f( 'buttons', 'fsb_coupons', __( 'Coupon discount', 'rasta-core' ), 'exclude', array( 'options' => array( 'include' => __( 'Include', 'rasta-core' ), 'exclude' => __( 'Exclude', 'rasta-core' ) ) ) ),
					rasta_g( __( 'Locations', 'rasta-core' ) ),
					rasta_f( 'switch', 'fsb_cart', __( 'Cart page', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'fsb_minicart', __( 'Mini cart', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'fsb_checkout', __( 'Checkout page', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'fsb_product', __( 'Single product', 'rasta-core' ), 0 ),
					rasta_g( __( 'Messages', 'rasta-core' ) ),
					rasta_f( 'text', 'fsb_msg', __( 'Initial message', 'rasta-core' ), __( 'Add [remainder] to cart and get free shipping!', 'rasta-core' ) ),
					rasta_f( 'text', 'fsb_done', __( 'Success message', 'rasta-core' ), __( 'Your order qualifies for free shipping!', 'rasta-core' ) ),
				),
			),
			'delivery'  => array(
				'title'  => __( 'Estimated delivery', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'number', 'ship_days', __( 'Estimated delivery on product pages (working days)', 'rasta-core' ), 0, array( 'min' => 0, 'desc' => __( '0 = hidden. Products can override it in Product data → Shipping. Closed weekdays are skipped.', 'rasta-core' ) ) ),
				),
			),
			'abandoned' => array(
				'title'  => __( 'Abandoned cart', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'Recovery reminders are sent by the “Abandoned cart” module (Rasta → Settings → Modules).', 'rasta-core' ) ),
					rasta_f( 'switch', 'abandoned_on', __( 'Send cart recovery SMS', 'rasta-core' ), 0 ),
					rasta_f( 'number', 'abandoned_hours', __( 'Cart is abandoned after', 'rasta-core' ), 2, array( 'min' => 1, 'unit' => __( 'hours', 'rasta-core' ) ) ),
					rasta_f( 'textarea', 'abandoned_sms', __( 'Reminder SMS', 'rasta-core' ), __( 'You left items in your cart at {site}. Finish your order: {link}', 'rasta-core' ) ),
				),
			),
		),
	);

	/* ===================================================================== Product archive */
	$s['archive'] = array(
		'title' => __( 'Product archive', 'rasta-core' ),
		'icon'  => 'grid-view',
		'store' => 'mod',
		'subs'  => array(
			'general'    => array(
				'title'  => __( 'Product archive', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'ajax_shop', __( 'AJAX shop (filters and pagination without reload)', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'shop_ajax_top', __( 'Scroll to top after AJAX', 'rasta-core' ), 1 ),
					rasta_f( 'buttons', 'cat_desc_position', __( 'Category description position', 'rasta-core' ), 'before', array( 'options' => array( 'before' => __( 'Before products', 'rasta-core' ), 'after' => __( 'After products', 'rasta-core' ) ) ) ),
					rasta_f( 'switch', 'stock_last', __( 'Show out-of-stock products at the end', 'rasta-core' ), 0 ),
				),
			),
			'grid'       => array(
				'title'  => __( 'Products grid', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'buttons', 'shop_view', __( 'Shop products view', 'rasta-core' ), 'grid_list', array( 'options' => array( 'grid' => __( 'Grid', 'rasta-core' ), 'list' => __( 'List', 'rasta-core' ), 'grid_list' => __( 'Grid / List', 'rasta-core' ), 'list_grid' => __( 'List / Grid', 'rasta-core' ) ) ) ),
					rasta_f( 'buttons', 'shop_columns', __( 'Products columns (desktop)', 'rasta-core' ), 4, array( 'options' => $cols6 ) ),
					rasta_f( 'buttons', 'shop_columns_t', __( 'Products columns (tablet)', 'rasta-core' ), 3, array( 'options' => array_combine( range( 1, 4 ), range( 1, 4 ) ) ) ),
					rasta_f( 'buttons', 'shop_columns_m', __( 'Products columns (mobile)', 'rasta-core' ), 2, array( 'options' => array( 1 => 1, 2 => 2 ) ) ),
					rasta_f( 'buttons', 'shop_spacing', __( 'Space between products', 'rasta-core' ), 20, array( 'options' => $spacing ) ),
					rasta_f( 'switch', 'shop_equal', __( 'Products equal height', 'rasta-core' ), 1 ),
					rasta_g( __( 'Pagination', 'rasta-core' ) ),
					rasta_f( 'number', 'shop_per_page', __( 'Products per page', 'rasta-core' ), 12, array( 'min' => 1 ) ),
					rasta_f( 'switch', 'per_page_links', __( 'Products per page links', 'rasta-core' ), 1 ),
					rasta_f( 'text', 'per_page_options', __( 'Products per page variations', 'rasta-core' ), '12,24,36', array( 'desc' => __( 'Comma-separated.', 'rasta-core' ) ) ),
					rasta_f( 'buttons', 'shop_pagination', __( 'Products pagination', 'rasta-core' ), 'numbers', array( 'options' => $pager ) ),
				),
			),
			'loop'       => array(
				'title'  => __( 'Product box', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'buttons', 'card_layout_type', __( 'Layout type', 'rasta-core' ), 'predefined', array( 'options' => array( 'predefined' => __( 'Predefined', 'rasta-core' ), 'custom' => __( 'Custom layout', 'rasta-core' ) ) ) ),
					rasta_f( 'select', 'card_layout', __( 'Product card layout', 'rasta-core' ), 0, array( 'options' => function () { return rasta_ts_layouts_of( 'card' ); }, 'requires' => array( 'card_layout_type', 'custom' ), 'desc' => __( 'Build card layouts in Rasta → Layouts.', 'rasta-core' ) ) ), // phpcs:ignore
					rasta_f(
						'images',
						'card_hover',
						__( 'Product hover style', 'rasta-core' ),
						'icons',
						array(
							'requires' => array( 'card_layout_type', 'predefined' ),
							'options'  => array(
								'standard' => __( 'Standard', 'rasta-core' ),
								'icons'    => __( 'Icons on image', 'rasta-core' ),
								'bar'      => __( 'Full-width cart bar', 'rasta-core' ),
								'side'     => __( 'Side icons', 'rasta-core' ),
								'overlay'  => __( 'Info overlay', 'rasta-core' ),
								'button'   => __( 'Button below', 'rasta-core' ),
								'minimal'  => __( 'Minimal', 'rasta-core' ),
							),
						)
					),
					rasta_g( __( 'Style', 'rasta-core' ) ),
					rasta_f( 'buttons', 'card_scheme', __( 'Products color scheme', 'rasta-core' ), '', array( 'options' => $scheme ) ),
					rasta_f( 'switch', 'card_border', __( 'Products border', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'card_bg', __( 'Products background', 'rasta-core' ), 1 ),
					rasta_f( 'color', 'card_bg_color', __( 'Custom background color', 'rasta-core' ), '' ),
					rasta_f( 'switch', 'card_shadow', __( 'Products shadow', 'rasta-core' ), 1 ),
					rasta_g( __( 'Elements', 'rasta-core' ) ),
					rasta_f( 'switch', 'hover_image', __( 'Hover image', 'rasta-core' ), 1 ),
					rasta_f( 'buttons', 'card_title_lines', __( 'Title lines limit', 'rasta-core' ), '2', array( 'options' => array( '1' => __( 'One line', 'rasta-core' ), '2' => __( 'Two lines', 'rasta-core' ), '0' => __( 'None', 'rasta-core' ) ) ) ),
					rasta_f( 'switch', 'card_qty', __( 'Quantity input on product', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'card_stock', __( 'Stock status', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'card_stock_bar', __( 'Stock progress bar', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'card_countdown', __( 'Sale countdown timer', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'card_category', __( 'Show product categories', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'card_brand', __( 'Show product brands', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'card_sku', __( 'Show SKU', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'card_reviews', __( 'Show reviews count', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'card_empty_stars', __( 'Show empty star rating', 'rasta-core' ), 0 ),
				),
			),
			'categories' => array(
				'title'  => __( 'Categories styles', 'rasta-core' ),
				'fields' => array(
					rasta_f(
						'images',
						'cat_design',
						__( 'Categories design', 'rasta-core' ),
						'below',
						array(
							'options' => array(
								'below'   => __( 'Title below image', 'rasta-core' ),
								'label'   => __( 'Label on image', 'rasta-core' ),
								'overlay' => __( 'Dark overlay', 'rasta-core' ),
								'corner'  => __( 'Title in corner', 'rasta-core' ),
								'side'    => __( 'Side list', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'switch', 'cat_shadow', __( 'Categories with shadow', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'cat_hide_count', __( 'Hide product count on category', 'rasta-core' ), 0 ),
				),
			),
			'filters'    => array(
				'title'  => __( 'Shop filters', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'filters_area', __( 'Shop filters area above products', 'rasta-core' ), 0 ),
					rasta_f( 'buttons', 'filters_type', __( 'Content type', 'rasta-core' ), 'widgets', array( 'options' => array( 'widgets' => __( 'Widgets', 'rasta-core' ), 'block' => __( 'HTML block', 'rasta-core' ) ) ) ),
					rasta_f( 'select', 'filters_block', __( 'HTML block', 'rasta-core' ), 0, array( 'options' => 'rasta_ts_blocks', 'requires' => array( 'filters_type', 'block' ) ) ),
					rasta_f( 'buttons', 'filters_columns', __( 'Columns', 'rasta-core' ), 3, array( 'options' => array_combine( range( 1, 6 ), range( 1, 6 ) ) ) ),
					rasta_f( 'switch', 'filters_open', __( 'Always open on desktop', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'hide_sorting', __( 'Hide “Sort by” dropdown', 'rasta-core' ), 0 ),
				),
			),
			'widgets'    => array(
				'title'  => __( 'Widgets', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'widget_cats_accordion', __( 'Categories widget accordion', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'widget_scroll', __( 'Scroll for long filter widgets', 'rasta-core' ), 1 ),
					rasta_f( 'slider', 'widget_height', __( 'Filter widgets height', 'rasta-core' ), 223, array( 'min' => 100, 'max' => 600, 'unit' => 'px', 'requires' => array( 'widget_scroll', 1 ) ) ),
					rasta_f( 'select', 'widget_collapse', __( 'Collapse shop sidebar widgets', 'rasta-core' ), 'none', array( 'options' => array( 'none' => __( 'Disable', 'rasta-core' ), 'all' => __( 'All widgets', 'rasta-core' ) ) ) ),
				),
			),
			'title'      => array(
				'title'  => __( 'Page title', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'shop_title', __( 'Shop title', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'shop_title_cats', __( 'Categories in page title', 'rasta-core' ), 0 ),
				),
			),
			'sidebar'    => array(
				'title'  => __( 'Sidebar', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'select', 'shop_sidebar', __( 'Shop filters / sidebar', 'rasta-core' ), 'drawer', array( 'options' => array( 'drawer' => __( 'Off-canvas panel', 'rasta-core' ), 'start' => __( 'Sidebar at start', 'rasta-core' ), 'end' => __( 'Sidebar at end', 'rasta-core' ) ) ) ),
					rasta_f( 'buttons', 'shop_sidebar_size', __( 'Sidebar size', 'rasta-core' ), 'medium', array( 'options' => $size ) ),
					rasta_f( 'switch', 'shop_sidebar_sticky_btn', __( 'Sticky filters button on mobile', 'rasta-core' ), 1 ),
				),
			),
		),
	);

	/* ===================================================================== Single product */
	$s['product'] = array(
		'title' => __( 'Single product', 'rasta-core' ),
		'icon'  => 'products',
		'store' => 'mod',
		'subs'  => array(
			'general'  => array(
				'title'  => __( 'Single product', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'images', 'product_sidebar', __( 'Sidebar position', 'rasta-core' ), 'none', array( 'options' => $side ) ),
					rasta_f(
						'images',
						'product_layout',
						__( 'Product page layout', 'rasta-core' ),
						'medium',
						array(
							'options' => array(
								'small'  => __( 'Small image', 'rasta-core' ),
								'medium' => __( 'Medium image', 'rasta-core' ),
								'large'  => __( 'Large image', 'rasta-core' ),
								'full'   => __( 'Full width image', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'switch', 'product_sticky_summary', __( 'Sticky product summary', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'product_summary_shadow', __( 'Shadow on summary block', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'product_full', __( 'Full width product page', 'rasta-core' ), 0 ),
					rasta_f( 'select', 'product_header', __( 'Custom single product header', 'rasta-core' ), '', array( 'options' => 'rasta_ts_headers' ) ),
				),
			),
			'gallery'  => array(
				'title'  => __( 'Product gallery', 'rasta-core' ),
				'fields' => array(
					rasta_f(
						'images',
						'gallery_thumbs',
						__( 'Gallery layout', 'rasta-core' ),
						'bottom',
						array(
							'options' => array(
								'side'   => __( 'Thumbnails at side', 'rasta-core' ),
								'bottom' => __( 'Thumbnails at bottom', 'rasta-core' ),
								'none'   => __( 'Without thumbnails', 'rasta-core' ),
								'grid'   => __( 'Grid (two columns)', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'buttons', 'gallery_click', __( 'Main image click action', 'rasta-core' ), 'popup', array( 'options' => array( 'zoom' => __( 'Zoom', 'rasta-core' ), 'popup' => __( 'Photo popup', 'rasta-core' ), 'none' => __( 'None', 'rasta-core' ) ) ) ),
					rasta_f( 'switch', 'gallery_enlarge', __( 'Show “click to enlarge” icon', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'gallery_video', __( 'Video in the main gallery', 'rasta-core' ), 1, array( 'desc' => __( 'Add a video URL per product in the product data box.', 'rasta-core' ) ) ),
				),
			),
			'cart'     => array(
				'title'  => __( 'Add to cart', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'ajax_add_single', __( 'AJAX add to cart on product page', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'sticky_cart', __( 'Sticky add to cart', 'rasta-core' ), 1 ),
					rasta_f( 'buttons', 'before_cart_type', __( 'Before “Add to cart” content', 'rasta-core' ), 'text', array( 'options' => $content ) ),
					rasta_f( 'textarea', 'before_cart_text', __( 'Text', 'rasta-core' ), '', array( 'requires' => array( 'before_cart_type', 'text' ) ) ),
					rasta_f( 'select', 'before_cart_block', __( 'HTML block', 'rasta-core' ), 0, array( 'options' => 'rasta_ts_blocks', 'requires' => array( 'before_cart_type', 'block' ) ) ),
					rasta_f( 'buttons', 'after_cart_type', __( 'After “Add to cart” content', 'rasta-core' ), 'text', array( 'options' => $content ) ),
					rasta_f( 'textarea', 'after_cart_text', __( 'Text', 'rasta-core' ), '', array( 'requires' => array( 'after_cart_type', 'text' ) ) ),
					rasta_f( 'select', 'after_cart_block', __( 'HTML block', 'rasta-core' ), 0, array( 'options' => 'rasta_ts_blocks', 'requires' => array( 'after_cart_type', 'block' ) ) ),
				),
			),
			'buynow'   => array(
				'title'  => __( 'Buy now', 'rasta-core' ),
				'store'  => 'opt',
				'fields' => array(
					rasta_f( 'switch', 'buy_now', __( '“Buy now” button', 'rasta-core' ), 0, array( 'store' => 'opt' ) ),
					rasta_f( 'buttons', 'buy_now_to', __( 'Redirect to', 'rasta-core' ), 'checkout', array( 'store' => 'opt', 'options' => array( 'checkout' => __( 'Checkout page', 'rasta-core' ), 'cart' => __( 'Cart page', 'rasta-core' ) ) ) ),
				),
			),
			'elements' => array(
				'title'  => __( 'Elements', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'product_breadcrumbs', __( 'Breadcrumbs', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'product_nav', __( 'Products navigation (previous / next)', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'product_short_desc', __( 'Short description', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'product_attr_table', __( 'Attributes table after short description', 'rasta-core' ), 0 ),
					rasta_f( 'images', 'stock_design', __( 'Stock status design', 'rasta-core' ), 'dot', array( 'options' => array( 'dot' => __( 'Bordered with dot', 'rasta-core' ), 'bg' => __( 'With background', 'rasta-core' ), 'plain' => __( 'Plain', 'rasta-core' ) ) ) ),
					rasta_f( 'switch', 'product_stock_bar', __( 'Stock progress bar', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'product_countdown', __( 'Sale countdown timer', 'rasta-core' ), 1 ),
					rasta_f( 'buttons', 'product_meta', __( 'Product meta position', 'rasta-core' ), 'after_cart', array( 'options' => array( 'after_cart' => __( 'After add to cart', 'rasta-core' ), 'hidden' => __( 'Hidden', 'rasta-core' ) ) ) ),
					rasta_f( 'switch', 'product_share', __( 'Share buttons', 'rasta-core' ), 1 ),
				),
			),
			'reviews'  => array(
				'title'  => __( 'Reviews', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'buttons', 'reviews_location', __( 'Reviews location', 'rasta-core' ), 'tabs', array( 'options' => array( 'tabs' => __( 'In tabs', 'rasta-core' ), 'separate' => __( 'Separate section', 'rasta-core' ) ) ) ),
					rasta_f( 'buttons', 'reviews_columns', __( 'Layout', 'rasta-core' ), '1', array( 'options' => array( '1' => __( 'One column', 'rasta-core' ), '2' => __( 'Two columns', 'rasta-core' ) ) ) ),
					rasta_f( 'switch', 'reviews_summary', __( 'Rating summary', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'reviews_verified', __( '“Verified owner” badge', 'rasta-core' ), 1 ),
				),
			),
			'tabs'     => array(
				'title'  => __( 'Tabs', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'buttons', 'product_tabs', __( 'Tabs layout', 'rasta-core' ), 'tabs', array( 'options' => array( 'tabs' => __( 'Tabs', 'rasta-core' ), 'accordion' => __( 'Accordion', 'rasta-core' ), 'all' => __( 'All open', 'rasta-core' ) ) ) ),
					rasta_g( __( 'Default tabs', 'rasta-core' ) ),
					rasta_f( 'switch', 'tab_desc', __( 'Description tab', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'tab_info', __( 'Additional information tab', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'tab_reviews', __( 'Reviews tab', 'rasta-core' ), 1 ),
					rasta_g( __( 'Additional tabs', 'rasta-core' ) ),
					rasta_f(
						'repeater',
						'extra_tabs',
						__( 'Tabs on every product', 'rasta-core' ),
						array(),
						array(
							'item'   => __( 'Tab', 'rasta-core' ),
							'add'    => __( 'Add tab', 'rasta-core' ),
							'fields' => array(
								rasta_f( 'text', 'title', __( 'Title', 'rasta-core' ), '' ),
								rasta_f( 'number', 'priority', __( 'Priority', 'rasta-core' ), 50 ),
								rasta_f( 'select', 'block', __( 'HTML block', 'rasta-core' ), 0, array( 'options' => 'rasta_ts_blocks' ) ),
								rasta_f( 'textarea', 'text', __( 'Or text', 'rasta-core' ), '' ),
							),
						)
					),
				),
			),
			'related'  => array(
				'title'  => __( 'Related and upsells', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'number', 'related_count', __( 'Related products count (0 = hide)', 'rasta-core' ), 4, array( 'min' => 0, 'max' => 24 ) ),
					rasta_f( 'buttons', 'related_view', __( 'Products view', 'rasta-core' ), 'grid', array( 'options' => array( 'grid' => __( 'Grid', 'rasta-core' ), 'slider' => __( 'Slider', 'rasta-core' ) ) ) ),
					rasta_f( 'buttons', 'related_columns', __( 'Columns', 'rasta-core' ), 4, array( 'options' => array_combine( range( 2, 6 ), range( 2, 6 ) ) ) ),
					rasta_f( 'buttons', 'upsells_position', __( 'Upsells position', 'rasta-core' ), 'standard', array( 'options' => array( 'standard' => __( 'Standard', 'rasta-core' ), 'hidden' => __( 'Hidden', 'rasta-core' ) ) ) ),
				),
			),
			'visitors' => array(
				'title'  => __( 'Visitor counter', 'rasta-core' ),
				'store'  => 'opt',
				'fields' => array(
					rasta_f( 'switch', 'visitors', __( 'Visitor counter', 'rasta-core' ), 0, array( 'store' => 'opt', 'desc' => __( '“X people are viewing this product right now”.', 'rasta-core' ) ) ),
					rasta_f( 'buttons', 'visitors_mode', __( 'Count mode', 'rasta-core' ), 'real', array( 'store' => 'opt', 'options' => array( 'real' => __( 'Real', 'rasta-core' ), 'fake' => __( 'Random range', 'rasta-core' ) ) ) ),
					rasta_f( 'number', 'visitors_min', __( 'Minimum', 'rasta-core' ), 10, array( 'store' => 'opt', 'min' => 0, 'requires' => array( 'visitors_mode', 'fake' ) ) ),
					rasta_f( 'number', 'visitors_max', __( 'Maximum', 'rasta-core' ), 30, array( 'store' => 'opt', 'min' => 0, 'requires' => array( 'visitors_mode', 'fake' ) ) ),
				),
			),
			'sales'    => array(
				'title'  => __( 'Sales counter', 'rasta-core' ),
				'store'  => 'opt',
				'fields' => array(
					rasta_f( 'switch', 'sales_counter', __( 'Sales counter', 'rasta-core' ), 0, array( 'store' => 'opt', 'desc' => __( '“X sold in the last N hours”, from real orders.', 'rasta-core' ) ) ),
					rasta_f( 'number', 'sales_min', __( 'Minimum sales to show', 'rasta-core' ), 1, array( 'store' => 'opt', 'min' => 0 ) ),
					rasta_f( 'number', 'sales_hours', __( 'Time period', 'rasta-core' ), 24, array( 'store' => 'opt', 'min' => 1, 'unit' => __( 'hours', 'rasta-core' ) ) ),
					rasta_f( 'switch', 'sales_hide_oos', __( 'Hide for out-of-stock products', 'rasta-core' ), 1, array( 'store' => 'opt' ) ),
				),
			),
		),
	);

	/* ===================================================================== My account */
	$s['account'] = array(
		'title' => __( 'My account', 'rasta-core' ),
		'icon'  => 'admin-users',
		'store' => 'mod',
		'subs'  => array(
			'login'     => array(
				'title'  => __( 'Login / Register', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'login_tabs', __( 'Login page tabs', 'rasta-core' ), 1, array( 'desc' => __( 'Show login and register forms as tabs instead of two columns.', 'rasta-core' ) ) ),
					rasta_f( 'text', 'register_title', __( 'Register title', 'rasta-core' ), __( 'Register', 'rasta-core' ) ),
					rasta_f( 'wysiwyg', 'register_text', __( 'Register text', 'rasta-core' ), '' ),
					rasta_f( 'text', 'login_title', __( 'Login title', 'rasta-core' ), __( 'Login', 'rasta-core' ) ),
					rasta_f( 'wysiwyg', 'login_text', __( 'Login text', 'rasta-core' ), '' ),
				),
			),
			'dashboard' => array(
				'title'  => __( 'Dashboard', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'account_icons', __( 'Dashboard icons menu', 'rasta-core' ), 1, array( 'desc' => __( 'Show the account sections as icon tiles on the dashboard.', 'rasta-core' ) ) ),
				),
			),
		),
	);

	/* ===================================================================== Social profiles */
	$networks = rasta_social_networks();
	$links    = array( rasta_i( __( 'Use the [social_buttons] shortcode. type="share" shows share buttons for the current page, type="follow" shows links to your profiles. Leave a field empty to hide it.', 'rasta-core' ) ) );
	foreach ( $networks as $k => $label ) {
		/* translators: %s: social network */
		$links[] = rasta_f( 'url', 'social_' . $k, sprintf( __( '%s link', 'rasta-core' ), $label ), '' );
	}
	$share = array();
	foreach ( array( 'facebook', 'x', 'pinterest', 'linkedin', 'whatsapp', 'telegram', 'viber', 'vk', 'email' ) as $k ) {
		/* translators: %s: social network */
		$share[] = rasta_f( 'switch', 'share_' . $k, sprintf( __( 'Share in %s', 'rasta-core' ), isset( $networks[ $k ] ) ? $networks[ $k ] : __( 'Email', 'rasta-core' ) ), in_array( $k, array( 'telegram', 'whatsapp', 'x' ), true ) ? 1 : 0 );
	}
	$s['social'] = array(
		'title' => __( 'Social profiles', 'rasta-core' ),
		'icon'  => 'share',
		'store' => 'mod',
		'subs'  => array(
			'general' => array(
				'title'  => __( 'Social profiles', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'sticky_social', __( 'Sticky social links', 'rasta-core' ), 0 ),
					rasta_f( 'buttons', 'sticky_social_type', __( 'Sticky links type', 'rasta-core' ), 'follow', array( 'options' => array( 'share' => __( 'Share', 'rasta-core' ), 'follow' => __( 'Follow', 'rasta-core' ) ) ) ),
					rasta_f( 'buttons', 'sticky_social_side', __( 'Position', 'rasta-core' ), 'end', array( 'options' => array( 'start' => __( 'Start', 'rasta-core' ), 'end' => __( 'End', 'rasta-core' ) ) ) ),
				),
			),
			'links'   => array(
				'title'  => __( 'Links to social profiles', 'rasta-core' ),
				'fields' => $links,
			),
			'share'   => array(
				'title'  => __( 'Share buttons', 'rasta-core' ),
				'fields' => $share,
			),
		),
	);

	/* ===================================================================== API integrations */
	$s['api'] = array(
		'title' => __( 'API integrations', 'rasta-core' ),
		'icon'  => 'rest-api',
		'store' => 'opt',
		'subs'  => array(
			'maps'   => array(
				'title'  => __( 'Google Map API', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'password', 'google_maps_key', __( 'Google Maps API key', 'rasta-core' ), '', array( 'desc' => __( 'Used by the “Google map” Elementor widget.', 'rasta-core' ) ) ),
				),
			),
			'social' => array(
				'title'  => __( 'Social authentication', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'Social login (Google, Facebook) is not included yet. Customers log in with an SMS code (Store tools → Login & signup).', 'rasta-core' ) ),
				),
			),
		),
	);

	/* ===================================================================== Performance */
	$s['performance'] = array(
		'title' => __( 'Performance', 'rasta-core' ),
		'icon'  => 'performance',
		'store' => 'opt',
		'subs'  => array(
			'css'       => array(
				'title'  => __( 'CSS', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'perf_no_block_css', __( 'Disable Gutenberg block styles', 'rasta-core' ), 0, array( 'desc' => __( 'Only if you never use the block editor on the front end.', 'rasta-core' ) ) ),
					rasta_g( __( 'Advanced', 'rasta-core' ) ),
					rasta_f( 'multi', 'perf_css_never', __( 'Styles that are never loaded', 'rasta-core' ), array(), array( 'options' => 'rasta_ts_style_handles' ) ),
				),
			),
			'js'        => array(
				'title'  => __( 'JS', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'perf_migrate', __( 'Remove jQuery Migrate on the front end', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'perf_wc_assets', __( 'Load WooCommerce styles/scripts only on shop pages', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'perf_defer', __( 'Defer theme and plugin scripts', 'rasta-core' ), 0 ),
				),
			),
			'fonts'     => array(
				'title'  => __( 'Fonts and icons', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'select', 'font_display', __( 'font-display for text fonts', 'rasta-core' ), 'swap', array( 'options' => array( 'auto' => 'auto', 'block' => 'block', 'swap' => 'swap', 'fallback' => 'fallback', 'optional' => 'optional' ) ) ),
					rasta_f( 'switch', 'perf_preload_font', __( 'Preload the main font file', 'rasta-core' ), 1 ),
				),
			),
			'lazy'      => array(
				'title'  => __( 'Lazy loading', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'lazy_native', __( 'Native lazy loading for images', 'rasta-core' ), 1, array( 'desc' => __( 'Uses the browser loading="lazy" attribute (WordPress default).', 'rasta-core' ) ) ),
					rasta_f( 'switch', 'lazy_iframes', __( 'Lazy load iframes (videos, maps)', 'rasta-core' ), 1 ),
				),
			),
			'preloader' => array(
				'title'  => __( 'Preloader', 'rasta-core' ),
				'store'  => 'mod',
				'fields' => array(
					rasta_f( 'switch', 'preloader', __( 'Preloader', 'rasta-core' ), 0, array( 'store' => 'mod' ) ),
					rasta_f( 'image', 'preloader_image', __( 'Custom animated image', 'rasta-core' ), '', array( 'store' => 'mod' ) ),
					rasta_f( 'color', 'preloader_bg', __( 'Preloader background', 'rasta-core' ), '', array( 'store' => 'mod' ) ),
					rasta_f( 'buttons', 'preloader_scheme', __( 'Preloader color scheme', 'rasta-core' ), 'dark', array( 'store' => 'mod', 'options' => array( 'dark' => __( 'Dark', 'rasta-core' ), 'light' => __( 'Light', 'rasta-core' ) ) ) ),
				),
			),
			'lcp'       => array(
				'title'  => __( 'LCP', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'lcp_preload', __( 'Preload the LCP image', 'rasta-core' ), 0, array( 'desc' => __( 'Preloads the featured image of the current post or product with high priority.', 'rasta-core' ) ) ),
				),
			),
			'other'     => array(
				'title'  => __( 'Other', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'perf_emojis', __( 'Remove the emoji script', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'perf_embeds', __( 'Remove the oEmbed discovery script', 'rasta-core' ), 1 ),
					rasta_f( 'switch', 'perf_heartbeat', __( 'Slow the admin heartbeat to 60 seconds', 'rasta-core' ), 1 ),
				),
			),
		),
	);

	/* ===================================================================== Maintenance */
	$s['maintenance'] = array(
		'title' => __( 'Maintenance mode', 'rasta-core' ),
		'icon'  => 'hammer',
		'store' => 'opt',
		'subs'  => array(
			'main' => array(
				'title'  => __( 'Maintenance mode', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'maint_on', __( 'Enable maintenance mode', 'rasta-core' ), 0, array( 'desc' => __( 'Visitors see the page below with HTTP 503; logged-in administrators see the normal site. Requires the Maintenance module.', 'rasta-core' ) ) ),
					rasta_f( 'text', 'maint_title', __( 'Title', 'rasta-core' ), __( 'We’ll be right back', 'rasta-core' ) ),
					rasta_f( 'select', 'maint_block', __( 'HTML block', 'rasta-core' ), 0, array( 'options' => 'rasta_ts_blocks' ) ),
					rasta_f( 'wysiwyg', 'maint_html', __( 'Text (used when no HTML block is selected)', 'rasta-core' ), __( 'The store is being updated. Please check back soon.', 'rasta-core' ) ),
				),
			),
		),
	);

	/* ===================================================================== White label */
	$s['whitelabel'] = array(
		'title' => __( 'White label', 'rasta-core' ),
		'icon'  => 'tag',
		'store' => 'opt',
		'subs'  => array(
			'main' => array(
				'title'  => __( 'White label', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'text', 'wl_name', __( 'Brand name', 'rasta-core' ), '', array( 'desc' => __( 'Replaces “Rasta” in menus and page titles.', 'rasta-core' ) ) ),
					rasta_f( 'textarea', 'wl_description', __( 'Theme description', 'rasta-core' ), '' ),
					rasta_f( 'text', 'wl_author', __( 'Author', 'rasta-core' ), '' ),
					rasta_f( 'url', 'wl_author_url', __( 'Author URL', 'rasta-core' ), '' ),
					rasta_g( __( 'Settings', 'rasta-core' ) ),
					rasta_f( 'switch', 'wl_demos', __( 'Show the demos page', 'rasta-core' ), 1 ),
					rasta_g( __( 'Images', 'rasta-core' ) ),
					rasta_f( 'image', 'wl_icon', __( 'Admin menu icon (20×20)', 'rasta-core' ), '' ),
					rasta_f( 'image', 'wl_logo', __( 'Dashboard header logo (170×45)', 'rasta-core' ), '' ),
					rasta_f( 'image', 'wl_screenshot', __( 'Theme screenshot (1200×900)', 'rasta-core' ), '' ),
					rasta_g( __( 'Content', 'rasta-core' ) ),
					rasta_f( 'text', 'wl_welcome_title', __( 'Welcome page title', 'rasta-core' ), '' ),
					rasta_f( 'wysiwyg', 'wl_welcome_text', __( 'Welcome page text', 'rasta-core' ), '' ),
				),
			),
		),
	);

	/* ===================================================================== Custom CSS / JS */
	$s['css'] = array(
		'title' => __( 'Custom CSS', 'rasta-core' ),
		'icon'  => 'editor-code',
		'store' => 'mod',
		'subs'  => array(
			'main' => array(
				'title'  => __( 'Custom CSS', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'code', 'css_global', __( 'Global custom CSS', 'rasta-core' ), '' ),
					rasta_f( 'code', 'css_desktop', __( 'Custom CSS for desktop (1025px and up)', 'rasta-core' ), '' ),
					rasta_f( 'code', 'css_tablet', __( 'Custom CSS for tablet (768–1024px)', 'rasta-core' ), '' ),
					rasta_f( 'code', 'css_mobile_land', __( 'Custom CSS for mobile landscape (577–767px)', 'rasta-core' ), '' ),
					rasta_f( 'code', 'css_mobile', __( 'Custom CSS for mobile (up to 576px)', 'rasta-core' ), '' ),
					rasta_f( 'code', 'css_admin', __( 'Custom CSS for the dashboard', 'rasta-core' ), '' ),
				),
			),
		),
	);
	$s['js']  = array(
		'title' => __( 'Custom JS', 'rasta-core' ),
		'icon'  => 'editor-code',
		'store' => 'opt',
		'subs'  => array(
			'main' => array(
				'title'  => __( 'Custom JS', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'Scripts are saved only for users allowed to post unfiltered HTML.', 'rasta-core' ), 'yellow' ),
					rasta_f( 'code', 'js_global', __( 'Global custom JS', 'rasta-core' ), '', array( 'mode' => 'js' ) ),
					rasta_f( 'code', 'js_ready', __( 'On document ready', 'rasta-core' ), '', array( 'mode' => 'js' ) ),
					rasta_g( __( 'HTML snippets (analytics, chat widgets…)', 'rasta-core' ) ),
					rasta_f( 'code', 'code_head', __( 'Before </head>', 'rasta-core' ), '', array( 'mode' => 'html' ) ),
					rasta_f( 'code', 'code_body', __( 'After <body>', 'rasta-core' ), '', array( 'mode' => 'html' ) ),
					rasta_f( 'code', 'code_footer', __( 'Before </body>', 'rasta-core' ), '', array( 'mode' => 'html' ) ),
				),
			),
		),
	);

	/* ===================================================================== Other */
	$s['other'] = array(
		'title' => __( 'Other', 'rasta-core' ),
		'icon'  => 'admin-tools',
		'store' => 'mod',
		'subs'  => array(
			'main' => array(
				'title'  => __( 'Other', 'rasta-core' ),
				'fields' => array(
					rasta_g( __( 'Page builder', 'rasta-core' ) ),
					rasta_f( 'switch', 'elementor_width_sync', __( 'Sync Elementor content width with the site width', 'rasta-core' ), 1 ),
					rasta_g( __( 'Other', 'rasta-core' ) ),
					rasta_f( 'switch', 'page_comments', __( 'Show comments on pages', 'rasta-core' ), 1 ),
					rasta_f( 'page', 'page_404', __( 'Custom 404 page', 'rasta-core' ), 0 ),
					rasta_f( 'select', 'widget_title_tag', __( 'Widget title tag', 'rasta-core' ), 'h3', array( 'options' => array_combine( array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span' ), array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span' ) ) ) ),
					rasta_f( 'switch', 'allow_svg', __( 'Allow SVG upload (administrators)', 'rasta-core' ), 0, array( 'store' => 'opt', 'desc' => __( 'Uploaded SVG files are checked for scripts and event handlers.', 'rasta-core' ) ) ),
					rasta_f( 'buttons', 'viewport', __( 'Viewport tag', 'rasta-core' ), 'scalable', array( 'options' => array( 'scalable' => __( 'Scalable', 'rasta-core' ), 'fixed' => __( 'Not scalable', 'rasta-core' ) ) ) ),
				),
			),
		),
	);

	/* ===================================================================== Import / export */
	$s['tools'] = array(
		'title' => __( 'Import / Export / Reset', 'rasta-core' ),
		'icon'  => 'update',
		'store' => 'mod',
		'subs'  => array(
			'main' => array(
				'title'  => __( 'Import / Export / Reset', 'rasta-core' ),
				'fields' => array(
					array(
						'type'   => 'html',
						'id'     => '',
						'title'  => '',
						'render' => 'rasta_theme_options_tools',
					),
				),
			),
		),
	);

	return apply_filters( 'rasta_theme_options_schema', $s );
}

/**
 * Social networks offered for profile links.
 */
function rasta_social_networks() {
	return array(
		'instagram'  => 'Instagram',
		'telegram'   => 'Telegram',
		'whatsapp'   => 'WhatsApp',
		'x'          => 'X',
		'facebook'   => 'Facebook',
		'youtube'    => 'YouTube',
		'linkedin'   => 'LinkedIn',
		'aparat'     => 'Aparat',
		'eitaa'      => 'Eitaa',
		'bale'       => 'Bale',
		'rubika'     => 'Rubika',
		'bluesky'    => 'Bluesky',
		'threads'    => 'Threads',
		'pinterest'  => 'Pinterest',
		'tiktok'     => 'TikTok',
		'tumblr'     => 'Tumblr',
		'vimeo'      => 'Vimeo',
		'github'     => 'GitHub',
		'dribbble'   => 'Dribbble',
		'behance'    => 'Behance',
		'soundcloud' => 'SoundCloud',
		'spotify'    => 'Spotify',
		'snapchat'   => 'Snapchat',
		'discord'    => 'Discord',
		'viber'      => 'Viber',
		'vk'         => 'VK',
	);
}
