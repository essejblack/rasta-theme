<?php
/**
 * Promotional popup, cookie notice and age verification (Rasta → Settings → Popups). Each one is off by default.
 * Visitor choices are remembered in cookies: rasta_promo (shown at), rasta_cookie=1, rasta_age=1.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'rasta_settings_fields',
	function ( $tabs ) {
		$blocks         = array( 0 => __( '— Use the text below —', 'rasta-core' ) ) + ( function_exists( 'rasta_layouts' ) ? rasta_layouts( 'block' ) : array() );
		$tabs['popups'] = array(
			__( 'Popups', 'rasta-core' ),
			array(
				'promo_on'     => array( __( 'Promotional popup', 'rasta-core' ), 'checkbox', 0 ),
				'promo_block'  => array( __( 'Popup content (HTML block)', 'rasta-core' ), 'select', 0, $blocks ),
				'promo_html'   => array( __( 'Popup text', 'rasta-core' ), 'html', '' ),
				'promo_delay'  => array( __( 'Show after N seconds', 'rasta-core' ), 'number', 5 ),
				'promo_days'   => array( __( 'Show again after N days', 'rasta-core' ), 'number', 7 ),
				'promo_front'  => array( __( 'Only on the front page', 'rasta-core' ), 'checkbox', 1 ),
				'cookie_on'    => array( __( 'Cookie notice', 'rasta-core' ), 'checkbox', 0 ),
				'cookie_text'  => array( __( 'Cookie notice text', 'rasta-core' ), 'textarea', __( 'We use cookies to improve your experience. By using the site you accept our privacy policy.', 'rasta-core' ) ),
				'age_on'       => array( __( 'Age verification', 'rasta-core' ), 'checkbox', 0 ),
				'age_text'     => array( __( 'Age verification text', 'rasta-core' ), 'textarea', __( 'You must be 18 or older to enter this site.', 'rasta-core' ) ),
				'age_redirect' => array( __( 'Where to send visitors who are too young', 'rasta-core' ), 'url', 'https://www.google.com/' ),
			),
		);
		return $tabs;
	}
);

add_action(
	'wp_footer',
	function () {
		$close = '<button type="button" class="rasta-modal__close" data-rasta-modal-close aria-label="' . esc_attr__( 'Close', 'rasta-core' ) . '">×</button>';

		// Age gate: rendered open server-side so content is covered before any JS runs.
		if ( rasta_opt( 'age_on', 0 ) && empty( $_COOKIE['rasta_age'] ) ) {
			$err = function_exists( 'rasta_ts' ) ? (string) rasta_ts( 'age_error' ) : '';
			echo '<div class="rasta-modal rasta-age is-open" role="dialog" aria-modal="true" aria-labelledby="rasta-age-title" data-redirect="' . esc_url( rasta_opt( 'age_redirect', 'https://www.google.com/' ) ) . '" data-error="' . esc_attr( $err ) . '"><div class="rasta-modal__box"' . rasta_popup_style( 'age' ) . '>';
			echo '<h2 id="rasta-age-title">' . esc_html__( 'Age verification', 'rasta-core' ) . '</h2><p>' . esc_html( rasta_opt( 'age_text', '' ) ) . '</p>';
			echo '<p><button type="button" class="button" data-rasta-age="yes">' . esc_html__( 'I am old enough', 'rasta-core' ) . '</button> <button type="button" class="button rasta-btn-ghost" data-rasta-age="no">' . esc_html__( 'Leave', 'rasta-core' ) . '</button></p></div></div>';
		}

		if ( rasta_opt( 'promo_on', 0 ) && ( ! rasta_opt( 'promo_front', 1 ) || is_front_page() ) && ( ! isset( $_COOKIE['rasta_promo'] ) || (string) absint( rasta_opt( 'promo_version', 1 ) ) !== $_COOKIE['rasta_promo'] ) ) {
			$block   = absint( rasta_opt( 'promo_block', 0 ) );
			$content = ( $block && function_exists( 'rasta_layout_html' ) ) ? rasta_layout_html( $block ) : wp_kses_post( wpautop( rasta_opt( 'promo_html', '' ) ) );
			if ( '' !== trim( $content ) ) {
				echo '<div class="rasta-modal rasta-promo" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Special offer', 'rasta-core' ) . '" data-delay="' . esc_attr( absint( rasta_opt( 'promo_delay', 5 ) ) ) . '" data-days="' . esc_attr( absint( rasta_opt( 'promo_days', 7 ) ) ) . '" data-version="' . esc_attr( absint( rasta_opt( 'promo_version', 1 ) ) ) . '" data-pages="' . esc_attr( absint( rasta_opt( 'promo_pages', 0 ) ) ) . '" data-scroll="' . esc_attr( 'scroll' === rasta_opt( 'promo_trigger', 'time' ) ? absint( rasta_opt( 'promo_scroll', 800 ) ) : 0 ) . '"' . ( rasta_opt( 'promo_hide_mobile', 1 ) ? ' data-hide-mobile="1"' : '' ) . ' hidden><div class="rasta-modal__box"' . rasta_popup_style( 'promo' ) . '>' . $close . $content . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}

		$cver = (string) absint( rasta_opt( 'cookie_version', 1 ) );
		if ( rasta_opt( 'cookie_on', 0 ) && ( ! isset( $_COOKIE['rasta_cookie'] ) || $cver !== $_COOKIE['rasta_cookie'] ) ) {
			$page    = absint( rasta_opt( 'cookie_page', 0 ) );
			$privacy = $page ? get_permalink( $page ) : get_privacy_policy_url();
			echo '<div class="rasta-cookie" data-version="' . esc_attr( $cver ) . '" role="region" aria-label="' . esc_attr__( 'Cookie notice', 'rasta-core' ) . '"><p>' . esc_html( rasta_opt( 'cookie_text', '' ) );
			if ( $privacy ) {
				echo ' <a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Privacy policy', 'rasta-core' ) . '</a>';
			}
			echo '</p><button type="button" class="button" data-rasta-cookie>' . esc_html__( 'Accept', 'rasta-core' ) . '</button></div>';
		}
	}
);

/**
 * Inline box style for the promo / age popups from Theme settings (width, padding, background, text scheme).
 */
function rasta_popup_style( $p ) {
	if ( ! function_exists( 'rasta_ts' ) ) {
		return '';
	}
	$bg    = rasta_ts( $p . '_bg' );
	$style = 'max-inline-size:' . absint( rasta_ts( $p . '_width', 'age' === $p ? 500 : 800 ) ) . 'px;';
	if ( 'promo' === $p ) {
		$style .= 'padding:' . absint( rasta_ts( 'promo_padding', 30 ) ) . 'px;';
	}
	if ( is_array( $bg ) ) {
		$color  = Rasta_Panel::color( isset( $bg['color'] ) ? $bg['color'] : '' );
		$style .= $color ? 'background-color:' . $color . ';' : '';
		$style .= ! empty( $bg['image'] ) ? 'background-image:url("' . esc_url_raw( $bg['image'] ) . '");background-size:cover;' : '';
	}
	$style .= 'light' === rasta_ts( $p . '_scheme' ) ? 'color:#fff;' : '';
	return ' style="' . esc_attr( $style ) . '"';
}
