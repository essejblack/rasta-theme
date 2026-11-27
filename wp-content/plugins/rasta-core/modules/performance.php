<?php
/**
 * Performance tweaks. Safe ones are on by default; the WooCommerce asset trim is opt-in.
 * Turn off anything your cache/optimisation plugin already does — two optimisers fighting is worse than none.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'rasta_settings_fields',
	function ( $tabs ) {
		$tabs['performance'] = array(
			__( 'Performance', 'rasta-core' ),
			array(
				'perf_emojis'    => array( __( 'Remove the emoji script', 'rasta-core' ), 'checkbox', 1 ),
				'perf_embeds'    => array( __( 'Remove the oEmbed discovery script', 'rasta-core' ), 'checkbox', 1 ),
				'perf_migrate'   => array( __( 'Remove jQuery Migrate on the front end', 'rasta-core' ), 'checkbox', 0 ),
				'perf_wc_assets' => array( __( 'Load WooCommerce styles/scripts only on shop pages', 'rasta-core' ), 'checkbox', 0, __( 'The header cart count still works; the mini cart refreshes on shop pages.', 'rasta-core' ) ),
				'perf_heartbeat' => array( __( 'Slow the admin heartbeat to 60 seconds', 'rasta-core' ), 'checkbox', 1 ),
			),
		);
		return $tabs;
	}
);

if ( rasta_opt( 'perf_emojis', 1 ) ) {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
}

if ( rasta_opt( 'perf_embeds', 1 ) ) {
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'wp_oembed_add_host_js' );
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( rasta_opt( 'perf_embeds', 1 ) ) {
			wp_dequeue_script( 'wp-embed' );
		}
		if ( rasta_opt( 'perf_migrate', 0 ) ) {
			$jquery = wp_scripts()->query( 'jquery', 'registered' );
			if ( $jquery ) {
				$jquery->deps = array_diff( $jquery->deps, array( 'jquery-migrate' ) );
			}
		}
		if ( ! rasta_opt( 'perf_wc_assets', 0 ) || ! function_exists( 'is_woocommerce' ) || is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
			return;
		}
		// Pages showing products (shortcode or Elementor widgets) still need WooCommerce's assets.
		$post = get_post();
		if ( $post && ( has_shortcode( $post->post_content, 'products' ) || get_post_meta( $post->ID, '_elementor_edit_mode', true ) ) ) {
			return;
		}
		foreach ( array( 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'wc-blocks-style' ) as $h ) {
			wp_dequeue_style( $h );
		}
		foreach ( array( 'wc-cart-fragments', 'woocommerce', 'wc-add-to-cart', 'wc-add-to-cart-variation' ) as $h ) {
			wp_dequeue_script( $h );
		}
	},
	99
);

if ( rasta_opt( 'perf_heartbeat', 1 ) ) {
	add_filter(
		'heartbeat_settings',
		function ( $settings ) {
			$settings['interval'] = 60;
			return $settings;
		}
	);
}
