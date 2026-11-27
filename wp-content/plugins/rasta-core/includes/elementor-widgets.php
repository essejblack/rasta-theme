<?php
/**
 * Rasta Elementor widgets.
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

abstract class Rasta_Widget extends Widget_Base {
	public function get_categories() {
		return array( 'rasta' );
	}

	protected function add_text( $id, $label, $default = '', $type = null ) {
		$this->add_control(
			$id,
			array(
				'label'       => $label,
				'type'        => $type ? $type : Controls_Manager::TEXT,
				'default'     => $default,
				'label_block' => true,
			)
		);
	}
}

/**
 * Products grid — wraps WooCommerce's [products] shortcode.
 */
class Rasta_Widget_Products extends Rasta_Widget {
	public function get_name() {
		return 'rasta-products';
	}
	public function get_title() {
		return __( 'Products grid', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-products';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Products', 'rasta-core' ) ) );
		$this->add_text( 'title', __( 'Title', 'rasta-core' ) );
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Show', 'rasta-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'recent',
				'options' => array(
					'recent'       => __( 'Newest', 'rasta-core' ),
					'on_sale'      => __( 'On sale', 'rasta-core' ),
					'best_selling' => __( 'Best selling', 'rasta-core' ),
					'top_rated'    => __( 'Top rated', 'rasta-core' ),
					'featured'     => __( 'Featured', 'rasta-core' ),
				),
			)
		);
		$this->add_text( 'category', __( 'Category slug (optional)', 'rasta-core' ) );
		$this->add_control(
			'limit',
			array(
				'label'   => __( 'Number of products', 'rasta-core' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 8,
			)
		);
		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Columns', 'rasta-core' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 4,
				'min'     => 1,
				'max'     => 6,
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$atts = array(
			'limit'   => max( 1, (int) $s['limit'] ),
			'columns' => max( 1, min( 6, (int) $s['columns'] ) ),
		);
		switch ( $s['source'] ) {
			case 'on_sale':
				$atts['on_sale'] = 'true';
				break;
			case 'best_selling':
				$atts['best_selling'] = 'true';
				break;
			case 'top_rated':
				$atts['top_rated'] = 'true';
				break;
			case 'featured':
				$atts['visibility'] = 'featured';
				break;
			default:
				$atts['orderby'] = 'date';
				$atts['order']   = 'DESC';
		}
		if ( ! empty( $s['category'] ) ) {
			$atts['category'] = sanitize_title( $s['category'] );
		}
		$sc = '[products';
		foreach ( $atts as $k => $v ) {
			$sc .= ' ' . $k . '="' . esc_attr( $v ) . '"';
		}
		$sc .= ']';
		if ( ! empty( $s['title'] ) ) {
			echo '<h2 class="rasta-section-title">' . esc_html( $s['title'] ) . '</h2>';
		}
		echo do_shortcode( $sc ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * Promo banner.
 */
class Rasta_Widget_Banner extends Rasta_Widget {
	public function get_name() {
		return 'rasta-banner';
	}
	public function get_title() {
		return __( 'Promo banner', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-image-box';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Banner', 'rasta-core' ) ) );
		$this->add_control(
			'image',
			array(
				'label' => __( 'Background image', 'rasta-core' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);
		$this->add_text( 'badge', __( 'Badge', 'rasta-core' ) );
		$this->add_text( 'title', __( 'Title', 'rasta-core' ), __( 'Big summer sale', 'rasta-core' ) );
		$this->add_text( 'text', __( 'Text', 'rasta-core' ), '', Controls_Manager::TEXTAREA );
		$this->add_text( 'button', __( 'Button text', 'rasta-core' ), __( 'Shop now', 'rasta-core' ) );
		$this->add_control(
			'link',
			array(
				'label' => __( 'Link', 'rasta-core' ),
				'type'  => Controls_Manager::URL,
			)
		);
		$this->add_control(
			'tone',
			array(
				'label'   => __( 'Style', 'rasta-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'brand',
				'options' => array(
					'brand' => __( 'Brand colour', 'rasta-core' ),
					'dark'  => __( 'Dark', 'rasta-core' ),
					'light' => __( 'Light', 'rasta-core' ),
				),
			)
		);
		$this->add_control(
			'height',
			array(
				'label'   => __( 'Minimum height (px)', 'rasta-core' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 280,
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$img   = ! empty( $s['image']['url'] ) ? $s['image']['url'] : '';
		$url   = ! empty( $s['link']['url'] ) ? $s['link']['url'] : '';
		$style = 'min-height:' . max( 120, (int) $s['height'] ) . 'px;' . ( $img ? 'background-image:url(' . esc_url( $img ) . ')' : '' );
		echo '<div class="rasta-banner rasta-banner--' . esc_attr( $s['tone'] ) . '" style="' . esc_attr( $style ) . '"><div class="rasta-banner__inner">';
		if ( ! empty( $s['badge'] ) ) {
			echo '<span class="rasta-banner__badge">' . esc_html( $s['badge'] ) . '</span>';
		}
		echo '<h2 class="rasta-banner__title">' . esc_html( $s['title'] ) . '</h2>';
		if ( ! empty( $s['text'] ) ) {
			echo '<p class="rasta-banner__text">' . esc_html( $s['text'] ) . '</p>';
		}
		if ( $url && ! empty( $s['button'] ) ) {
			echo '<a class="button rasta-banner__btn" href="' . esc_url( $url ) . '"' . ( ! empty( $s['link']['is_external'] ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $s['button'] ) . '</a>';
		}
		echo '</div></div>';
	}
}

/**
 * "Amazing offers" — on-sale products in a scrolling strip with a countdown.
 */
class Rasta_Widget_Offers extends Rasta_Widget {
	public function get_name() {
		return 'rasta-offers';
	}
	public function get_title() {
		return __( 'Amazing offers', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-countdown';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Offers', 'rasta-core' ) ) );
		$this->add_text( 'title', __( 'Title', 'rasta-core' ), __( 'Amazing offers', 'rasta-core' ) );
		$this->add_control(
			'limit',
			array(
				'label'   => __( 'Number of products', 'rasta-core' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 10,
			)
		);
		$this->add_control(
			'end',
			array(
				'label'       => __( 'Offer ends (used when a product has no sale end date)', 'rasta-core' ),
				'type'        => Controls_Manager::DATE_TIME,
				'label_block' => true,
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s        = $this->get_settings_for_display();
		$ids      = array_slice( wc_get_product_ids_on_sale(), 0, 50 );
		$products = $ids ? wc_get_products(
			array(
				'include' => $ids,
				'limit'   => max( 1, (int) $s['limit'] ),
				'status'  => 'publish',
			)
		) : array();
		if ( ! $products ) {
			if ( \Elementor\Plugin::instance()->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'No products are on sale yet.', 'rasta-core' ) . '</p>';
			}
			return;
		}
		$fallback = ! empty( $s['end'] ) ? strtotime( get_gmt_from_date( $s['end'] ) . ' UTC' ) : 0;
		echo '<section class="rasta-offers"><div class="rasta-offers__head"><h2>' . esc_html( $s['title'] ) . '</h2></div><div class="rasta-offers__track">';
		foreach ( $products as $p ) {
			$to   = $p->get_date_on_sale_to();
			$end  = $to ? $to->getTimestamp() : $fallback;
			$reg  = (float) $p->get_regular_price();
			$sale = (float) $p->get_sale_price();
			$off  = ( $reg > 0 && $sale > 0 ) ? round( 100 - $sale / $reg * 100 ) : 0;
			echo '<a class="rasta-offer" href="' . esc_url( $p->get_permalink() ) . '">';
			echo wp_kses_post( $p->get_image( 'woocommerce_thumbnail' ) );
			echo '<span class="rasta-offer__title">' . esc_html( $p->get_name() ) . '</span>';
			echo '<span class="rasta-offer__price">' . ( $off ? '<span class="rasta-offer__off">' . esc_html( number_format_i18n( $off ) ) . '%</span>' : '' ) . wp_kses_post( $p->get_price_html() ) . '</span>';
			if ( $end > time() ) {
				echo '<span class="rasta-countdown" data-rasta-countdown="' . esc_attr( $end ) . '" dir="ltr"></span>';
			}
			echo '</a>';
		}
		echo '</div></section>';
	}
}

/**
 * SMS login form.
 */
class Rasta_Widget_Login extends Rasta_Widget {
	public function get_name() {
		return 'rasta-login';
	}
	public function get_title() {
		return __( 'SMS login form', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-lock-user';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Login', 'rasta-core' ) ) );
		$this->add_control(
			'redirect',
			array(
				'label' => __( 'Redirect after login', 'rasta-core' ),
				'type'  => Controls_Manager::URL,
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		if ( ! function_exists( 'rasta_otp_form' ) ) {
			echo '<p>' . esc_html__( 'Enable the “SMS login & registration” module in Rasta → Settings.', 'rasta-core' ) . '</p>';
			return;
		}
		if ( is_user_logged_in() ) {
			if ( \Elementor\Plugin::instance()->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'The login form is hidden for logged-in users.', 'rasta-core' ) . '</p>';
			}
			return;
		}
		$s = $this->get_settings_for_display();
		echo rasta_otp_form( array( 'redirect' => ! empty( $s['redirect']['url'] ) ? $s['redirect']['url'] : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * Template part — one piece of a product/post/archive/cart template (see the Layouts builder).
 */
class Rasta_Widget_Part extends Rasta_Widget {
	public function get_name() {
		return 'rasta-part';
	}
	public function get_title() {
		return __( 'Template part', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-single-product';
	}

	protected function register_controls() {
		$options = array();
		foreach ( rasta_part_choices() as $group => $parts ) {
			foreach ( $parts as $key => $label ) {
				$options[ $key ] = $group . ' — ' . $label;
			}
		}
		$this->start_controls_section( 'content', array( 'label' => __( 'Template part', 'rasta-core' ) ) );
		$this->add_control(
			'part',
			array(
				'label'       => __( 'Show', 'rasta-core' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'product_title',
				'options'     => $options,
				'label_block' => true,
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$html = rasta_part( $this->get_settings_for_display( 'part' ) );
		// In the editor there is often no product/post in context; show a placeholder instead of nothing.
		if ( '' === trim( wp_strip_all_tags( $html, true ) ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$html = '<div class="rasta-part-placeholder">' . esc_html( $this->get_settings_for_display( 'part' ) ) . '</div>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- template output.
	}
}

/**
 * HTML block — insert a reusable block designed in Rasta → Layouts & blocks.
 */
class Rasta_Widget_Block extends Rasta_Widget {
	public function get_name() {
		return 'rasta-block';
	}
	public function get_title() {
		return __( 'HTML block', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-code';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'HTML block', 'rasta-core' ) ) );
		$this->add_control(
			'block',
			array(
				'label'       => __( 'Block', 'rasta-core' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array( '' => __( '— Select —', 'rasta-core' ) ) + rasta_layouts( 'block' ),
				'label_block' => true,
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$id = absint( $this->get_settings_for_display( 'block' ) );
		if ( $id && get_the_ID() !== $id ) {
			echo rasta_layout_html( $id ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
}

/**
 * Slider — a slider built in Rasta → Slides.
 */
class Rasta_Widget_Slider extends Rasta_Widget {
	public function get_name() {
		return 'rasta-slider';
	}
	public function get_title() {
		return __( 'Slider', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-slides';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Slider', 'rasta-core' ) ) );
		$this->add_control(
			'slider',
			array(
				'label'       => __( 'Slider', 'rasta-core' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array( '' => __( '— Select —', 'rasta-core' ) ) + rasta_slider_choices(),
				'label_block' => true,
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		echo rasta_slider_html( absint( $this->get_settings_for_display( 'slider' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * Portfolio grid — projects with an optional category filter.
 */
class Rasta_Widget_Portfolio extends Rasta_Widget {
	public function get_name() {
		return 'rasta-portfolio';
	}
	public function get_title() {
		return __( 'Portfolio', 'rasta-core' );
	}
	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Portfolio', 'rasta-core' ) ) );
		$this->add_control(
			'limit',
			array(
				'label'   => __( 'Number of projects', 'rasta-core' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 9,
			)
		);
		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Columns', 'rasta-core' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 3,
				'min'     => 1,
				'max'     => 4,
			)
		);
		$this->add_text( 'category', __( 'Category slug (optional)', 'rasta-core' ) );
		$this->add_control(
			'filter',
			array(
				'label'        => __( 'Category filter', 'rasta-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo rasta_portfolio_shortcode( // phpcs:ignore WordPress.Security.EscapeOutput
			array(
				'limit'    => absint( $s['limit'] ),
				'columns'  => absint( $s['columns'] ),
				'category' => sanitize_title( $s['category'] ),
				'filter'   => 'yes' === $s['filter'] ? 1 : 0,
			)
		);
	}
}
