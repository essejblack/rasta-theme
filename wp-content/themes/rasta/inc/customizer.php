<?php
/**
 * Customizer: Appearance → Customize → Rasta theme. All options are theme mods named rasta_*.
 * Templates read them with rasta_theme_mod( 'name' ) so defaults live in one place.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Every setting: id => [ section, default, sanitize, control type, label, choices ].
 * $choices = false skips the layout lookups (used when only defaults are needed).
 */
function rasta_theme_settings( $choices = true ) {
	$layouts = function ( $type ) use ( $choices ) {
		$list = array( 0 => __( '— Use the built-in design —', 'rasta' ) );
		if ( $choices && function_exists( 'rasta_layouts' ) ) {
			$list += rasta_layouts( $type );
		}
		return $list;
	};
	$sidebar = array(
		'end'   => __( 'Sidebar at the end', 'rasta' ),
		'start' => __( 'Sidebar at the start', 'rasta' ),
		'none'  => __( 'No sidebar', 'rasta' ),
	);
	$bool    = 'rest_sanitize_boolean';
	$choice  = 'rasta_theme_sanitize_choice';
	$fonts   = array(
		'vazirmatn' => 'Vazirmatn',
		'system'    => __( 'System font', 'rasta' ),
		'custom'    => __( 'Custom font (URL below)', 'rasta' ),
	);

	$s = array(
		// General.
		'rasta_site_layout'      => array( 'rasta_general', 'full', $choice, 'select', __( 'Site layout', 'rasta' ), array( 'full' => __( 'Full width', 'rasta' ), 'boxed' => __( 'Boxed', 'rasta' ) ) ),
		'rasta_container'        => array( 'rasta_general', 1280, 'absint', 'number', __( 'Container width (px)', 'rasta' ) ),
		'rasta_back_to_top'      => array( 'rasta_general', true, $bool, 'checkbox', __( '“Back to top” button', 'rasta' ) ),
		'rasta_preloader'        => array( 'rasta_general', false, $bool, 'checkbox', __( 'Page preloader', 'rasta' ) ),

		// Colours.
		'rasta_primary'          => array( 'rasta_colors', '#2563eb', 'sanitize_hex_color', 'color', __( 'Primary colour', 'rasta' ) ),
		'rasta_accent'           => array( 'rasta_colors', '#ef4444', 'sanitize_hex_color', 'color', __( 'Accent colour (sales, offers)', 'rasta' ) ),
		'rasta_text_color'       => array( 'rasta_colors', '#1f2937', 'sanitize_hex_color', 'color', __( 'Text colour', 'rasta' ) ),
		'rasta_heading_color'    => array( 'rasta_colors', '#111827', 'sanitize_hex_color', 'color', __( 'Heading colour', 'rasta' ) ),
		'rasta_link_color'       => array( 'rasta_colors', '', 'sanitize_hex_color', 'color', __( 'Link colour (empty = primary)', 'rasta' ) ),
		'rasta_radius'           => array( 'rasta_colors', 12, 'absint', 'number', __( 'Corner radius of cards (px)', 'rasta' ) ),
		'rasta_button_radius'    => array( 'rasta_colors', 10, 'absint', 'number', __( 'Corner radius of buttons (px)', 'rasta' ) ),

		// Typography.
		'rasta_font'             => array( 'rasta_type', 'vazirmatn', $choice, 'select', __( 'Body font', 'rasta' ), $fonts ),
		'rasta_heading_font'     => array( 'rasta_type', 'same', $choice, 'select', __( 'Heading font', 'rasta' ), array( 'same' => __( 'Same as body', 'rasta' ) ) + $fonts ),
		'rasta_font_url'         => array( 'rasta_type', '', 'esc_url_raw', 'url', __( 'Custom font file (.woff2 URL — upload it to the Media Library)', 'rasta' ) ),
		'rasta_font_name'        => array( 'rasta_type', '', 'sanitize_text_field', 'text', __( 'Custom font name', 'rasta' ) ),
		'rasta_font_size'        => array( 'rasta_type', 15, 'absint', 'number', __( 'Base font size (px)', 'rasta' ) ),
		'rasta_line_height'      => array( 'rasta_type', '1.8', 'rasta_theme_sanitize_float', 'text', __( 'Line height', 'rasta' ) ),
		'rasta_heading_weight'   => array( 'rasta_type', '700', $choice, 'select', __( 'Heading weight', 'rasta' ), array( '500' => '500', '600' => '600', '700' => '700', '800' => '800', '900' => '900' ) ),

		// Header.
		'rasta_header_preset'    => array( 'rasta_header', 'classic', $choice, 'select', __( 'Header style (when no header is built in Appearance → Header builder)', 'rasta' ), array( 'classic' => __( 'Classic', 'rasta' ), 'centered' => __( 'Centered logo', 'rasta' ), 'shop' => __( 'Shop (wide search)', 'rasta' ) ) ),
		'rasta_sticky_header'    => array( 'rasta_header', true, $bool, 'checkbox', __( 'Sticky header', 'rasta' ) ),
		'rasta_transparent_home' => array( 'rasta_header', false, $bool, 'checkbox', __( 'Transparent header over the front page', 'rasta' ) ),
		'rasta_topbar_text'      => array( 'rasta_header', '', 'sanitize_text_field', 'text', __( 'Top bar text (empty = hidden)', 'rasta' ) ),
		'rasta_header_layout'    => array( 'rasta_header', 0, 'absint', 'select', __( 'Custom header layout (Rasta Core)', 'rasta' ), $layouts( 'header' ) ),

		// Page title.
		'rasta_page_title'       => array( 'rasta_title', true, $bool, 'checkbox', __( 'Show the page title bar', 'rasta' ) ),
		'rasta_breadcrumbs'      => array( 'rasta_title', true, $bool, 'checkbox', __( 'Show breadcrumbs', 'rasta' ) ),
		'rasta_title_align'      => array( 'rasta_title', 'start', $choice, 'select', __( 'Alignment', 'rasta' ), array( 'start' => __( 'Start', 'rasta' ), 'center' => __( 'Center', 'rasta' ) ) ),
		'rasta_title_size'       => array( 'rasta_title', 'medium', $choice, 'select', __( 'Size', 'rasta' ), array( 'small' => __( 'Small', 'rasta' ), 'medium' => __( 'Medium', 'rasta' ), 'large' => __( 'Large', 'rasta' ) ) ),
		'rasta_title_bg'         => array( 'rasta_title', '#f5f7fb', 'sanitize_hex_color', 'color', __( 'Background colour', 'rasta' ) ),
		'rasta_title_image'      => array( 'rasta_title', '', 'esc_url_raw', 'image', __( 'Background image', 'rasta' ) ),
		'rasta_title_dark'       => array( 'rasta_title', false, $bool, 'checkbox', __( 'Light text (for dark backgrounds)', 'rasta' ) ),

		// Blog.
		'rasta_blog_layout'      => array( 'rasta_blog', 'grid', $choice, 'select', __( 'Posts layout', 'rasta' ), array( 'grid' => __( 'Grid', 'rasta' ), 'list' => __( 'List', 'rasta' ) ) ),
		'rasta_blog_columns'     => array( 'rasta_blog', 3, 'absint', 'select', __( 'Grid columns', 'rasta' ), array( 2 => 2, 3 => 3, 4 => 4 ) ),
		'rasta_blog_sidebar'     => array( 'rasta_blog', 'end', $choice, 'select', __( 'Blog sidebar', 'rasta' ), $sidebar ),
		'rasta_excerpt_length'   => array( 'rasta_blog', 25, 'absint', 'number', __( 'Excerpt length (words)', 'rasta' ) ),
		'rasta_post_meta'        => array( 'rasta_blog', true, $bool, 'checkbox', __( 'Show date and author', 'rasta' ) ),
		'rasta_author_box'       => array( 'rasta_blog', true, $bool, 'checkbox', __( 'Author box under posts', 'rasta' ) ),
		'rasta_related_posts'    => array( 'rasta_blog', true, $bool, 'checkbox', __( 'Related posts under posts', 'rasta' ) ),
		'rasta_post_share'       => array( 'rasta_blog', true, $bool, 'checkbox', __( 'Share buttons on posts', 'rasta' ) ),

		// Shop archive.
		'rasta_shop_columns'     => array( 'rasta_shop', 4, 'absint', 'select', __( 'Products per row', 'rasta' ), array( 2 => 2, 3 => 3, 4 => 4, 5 => 5 ) ),
		'rasta_shop_columns_m'   => array( 'rasta_shop', 2, 'absint', 'select', __( 'Products per row on mobile', 'rasta' ), array( 1 => 1, 2 => 2 ) ),
		'rasta_shop_per_page'    => array( 'rasta_shop', 12, 'absint', 'number', __( 'Products per page', 'rasta' ) ),
		'rasta_shop_sidebar'     => array( 'rasta_shop', 'drawer', $choice, 'select', __( 'Shop filters', 'rasta' ), array( 'drawer' => __( 'Off-canvas panel', 'rasta' ), 'start' => __( 'Sidebar at the start', 'rasta' ), 'end' => __( 'Sidebar at the end', 'rasta' ) ) ),
		'rasta_shop_pagination'  => array( 'rasta_shop', 'numbers', $choice, 'select', __( 'Pagination', 'rasta' ), array( 'numbers' => __( 'Page numbers', 'rasta' ), 'more' => __( '“Load more” button', 'rasta' ), 'infinite' => __( 'Infinite scroll', 'rasta' ) ) ),
		'rasta_shop_view_toggle' => array( 'rasta_shop', true, $bool, 'checkbox', __( 'Grid / list view switcher', 'rasta' ) ),
		'rasta_hover_image'      => array( 'rasta_shop', true, $bool, 'checkbox', __( 'Show the second gallery image on hover', 'rasta' ) ),
		'rasta_card_category'    => array( 'rasta_shop', true, $bool, 'checkbox', __( 'Show the category on product cards', 'rasta' ) ),
		'rasta_mobile_nav'       => array( 'rasta_shop', true, $bool, 'checkbox', __( 'Mobile bottom navigation bar', 'rasta' ) ),

		// Single product.
		'rasta_gallery_thumbs'   => array( 'rasta_product', 'bottom', $choice, 'select', __( 'Gallery thumbnails', 'rasta' ), array( 'bottom' => __( 'Below the image', 'rasta' ), 'side' => __( 'Beside the image', 'rasta' ) ) ),
		'rasta_product_tabs'     => array( 'rasta_product', 'tabs', $choice, 'select', __( 'Description & reviews', 'rasta' ), array( 'tabs' => __( 'Tabs', 'rasta' ), 'accordion' => __( 'Accordion', 'rasta' ) ) ),
		'rasta_sticky_cart'      => array( 'rasta_product', true, $bool, 'checkbox', __( 'Sticky add-to-cart bar when scrolling', 'rasta' ) ),
		'rasta_product_share'    => array( 'rasta_product', true, $bool, 'checkbox', __( 'Share buttons', 'rasta' ) ),
		'rasta_related_count'    => array( 'rasta_product', 4, 'absint', 'number', __( 'Related products (0 = hide)', 'rasta' ) ),

		// Cart.
		'rasta_cart_drawer'      => array( 'rasta_cart', true, $bool, 'checkbox', __( 'Header cart opens a side mini cart', 'rasta' ) ),
		'rasta_cart_open_on_add' => array( 'rasta_cart', true, $bool, 'checkbox', __( 'Open the mini cart after “Add to cart”', 'rasta' ) ),

		// Footer.
		'rasta_footer_columns'   => array( 'rasta_footer', 4, 'absint', 'select', __( 'Widget columns', 'rasta' ), array( 1 => 1, 2 => 2, 3 => 3, 4 => 4 ) ),
		'rasta_footer_bg'        => array( 'rasta_footer', '#0f172a', 'sanitize_hex_color', 'color', __( 'Footer background', 'rasta' ) ),
		'rasta_prefooter'        => array( 'rasta_footer', 0, 'absint', 'select', __( 'Block above the footer (newsletter, features…)', 'rasta' ), $layouts( 'block' ) ),
		'rasta_footer_text'      => array( 'rasta_footer', '', 'wp_kses_post', 'textarea', __( 'Copyright text', 'rasta' ) ),
		'rasta_footer_layout'    => array( 'rasta_footer', 0, 'absint', 'select', __( 'Custom footer layout (Rasta Core)', 'rasta' ), $layouts( 'footer' ) ),
	);
	foreach ( rasta_theme_social_networks() as $key => $label ) {
		$s[ 'rasta_social_' . $key ] = array( 'rasta_social', '', 'esc_url_raw', 'url', $label );
	}
	return $s;
}

function rasta_theme_social_networks() {
	return array(
		'instagram' => 'Instagram',
		'telegram'  => 'Telegram',
		'whatsapp'  => 'WhatsApp',
		'x'         => 'X',
		'facebook'  => 'Facebook',
		'youtube'   => 'YouTube',
		'linkedin'  => 'LinkedIn',
		'aparat'    => 'Aparat',
	);
}

/**
 * Theme mod `rasta_{$name}` with its default from rasta_theme_settings().
 */
function rasta_theme_mod( $name ) {
	static $defaults = null;
	if ( null === $defaults ) {
		$defaults = wp_list_pluck( rasta_theme_settings( false ), 1 );
	}
	$id = 'rasta_' . $name;
	return get_theme_mod( $id, isset( $defaults[ $id ] ) ? $defaults[ $id ] : false );
}

add_action(
	'customize_register',
	function ( WP_Customize_Manager $wp ) {
		$wp->add_panel(
			'rasta',
			array(
				'title'    => __( 'Rasta theme', 'rasta' ),
				'priority' => 30,
			)
		);
		$sections = array(
			'rasta_general' => __( 'General', 'rasta' ),
			'rasta_colors'  => __( 'Colours & shapes', 'rasta' ),
			'rasta_type'    => __( 'Typography', 'rasta' ),
			'rasta_header'  => __( 'Header', 'rasta' ),
			'rasta_title'   => __( 'Page title & breadcrumbs', 'rasta' ),
			'rasta_blog'    => __( 'Blog', 'rasta' ),
			'rasta_shop'    => __( 'Shop & mobile', 'rasta' ),
			'rasta_product' => __( 'Product page', 'rasta' ),
			'rasta_cart'    => __( 'Cart', 'rasta' ),
			'rasta_social'  => __( 'Social profiles', 'rasta' ),
			'rasta_footer'  => __( 'Footer', 'rasta' ),
		);
		foreach ( $sections as $id => $title ) {
			$wp->add_section(
				$id,
				array(
					'title' => $title,
					'panel' => 'rasta',
				)
			);
		}

		foreach ( rasta_theme_settings() as $id => $s ) {
			$wp->add_setting(
				$id,
				array(
					'default'           => $s[1],
					'sanitize_callback' => $s[2],
				)
			);
			$args = array(
				'section' => $s[0],
				'label'   => $s[4],
				'type'    => $s[3],
			);
			if ( isset( $s[5] ) ) {
				$args['choices'] = $s[5];
			}
			if ( 'color' === $s[3] ) {
				unset( $args['type'] );
				$wp->add_control( new WP_Customize_Color_Control( $wp, $id, $args ) );
			} elseif ( 'image' === $s[3] ) {
				unset( $args['type'] );
				$wp->add_control( new WP_Customize_Image_Control( $wp, $id, $args ) );
			} else {
				$wp->add_control( $id, $args );
			}
		}
	}
);

/**
 * Keep a select value only if it is one of the control's choices.
 */
function rasta_theme_sanitize_choice( $value, $setting ) {
	$control = $setting->manager->get_control( $setting->id );
	return ( $control && array_key_exists( $value, $control->choices ) ) ? $value : $setting->default;
}

function rasta_theme_sanitize_float( $value ) {
	$v = (float) str_replace( ',', '.', (string) $value );
	return $v > 0 && $v < 4 ? (string) $v : '1.8';
}
