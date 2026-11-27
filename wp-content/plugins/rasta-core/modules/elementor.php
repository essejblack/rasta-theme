<?php
/**
 * Elementor widgets (category "Rasta"). Loaded only when Elementor is active.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'elementor/elements/categories_registered',
	function ( $manager ) {
		$manager->add_category(
			'rasta',
			array(
				'title' => __( 'Rasta', 'rasta-core' ),
				'icon'  => 'eicon-cart',
			)
		);
	}
);

add_action(
	'elementor/widgets/register',
	function ( $widgets ) {
		require_once RASTA_CORE_DIR . 'includes/elementor-widgets.php';
		$widgets->register( new Rasta_Widget_Banner() );
		$widgets->register( new Rasta_Widget_Login() );
		// Widgets for other modules register only when that module is on.
		if ( function_exists( 'rasta_part' ) ) {
			$widgets->register( new Rasta_Widget_Part() );
			$widgets->register( new Rasta_Widget_Block() );
		}
		if ( function_exists( 'rasta_slider_html' ) ) {
			$widgets->register( new Rasta_Widget_Slider() );
		}
		if ( function_exists( 'rasta_portfolio_shortcode' ) ) {
			$widgets->register( new Rasta_Widget_Portfolio() );
		}
		if ( class_exists( 'WooCommerce' ) ) {
			$widgets->register( new Rasta_Widget_Products() );
			$widgets->register( new Rasta_Widget_Offers() );
		}
	}
);
