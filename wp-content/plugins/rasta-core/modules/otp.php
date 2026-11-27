<?php
/**
 * SMS (OTP) login & registration.
 * Shortcode [rasta_otp_login redirect=""] — also used by the Elementor widget and the My Account login screen.
 */

defined( 'ABSPATH' ) || exit;

const RASTA_OTP_TTL      = 120; // seconds a code is valid
const RASTA_OTP_COOLDOWN = 60;  // seconds between sends to one number
const RASTA_OTP_TRIES    = 5;   // wrong guesses before the code is burned
const RASTA_OTP_IP_LIMIT = 10;  // sends per IP per hour

/**
 * OTP limits from Rasta → Login & signup (the constants above are the defaults), clamped to safe ranges.
 */
function rasta_otp_cfg( $k ) {
	$map = array(
		'ttl'      => array( 'otp_ttl', RASTA_OTP_TTL, 30, 900 ),
		'cooldown' => array( 'otp_cooldown', RASTA_OTP_COOLDOWN, 15, 600 ),
		'tries'    => array( 'otp_tries', RASTA_OTP_TRIES, 1, 10 ),
		'ip'       => array( 'otp_ip_limit', RASTA_OTP_IP_LIMIT, 1, 100 ),
		'digits'   => array( 'otp_digits', 5, 4, 6 ),
	);
	$m = $map[ $k ];
	return max( $m[2], min( $m[3], (int) rasta_opt( $m[0], $m[1] ) ) );
}

function rasta_otp_key( $mobile ) {
	return 'rasta_otp_' . md5( $mobile );
}

function rasta_otp_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
}

/**
 * Render the login form.
 */
function rasta_otp_form( $atts = array() ) {
	$atts = shortcode_atts( array( 'redirect' => '' ), $atts, 'rasta_otp_login' );
	if ( is_user_logged_in() ) {
		return '';
	}
	$logo_id = get_theme_mod( 'custom_logo' );
	$height  = (int) rasta_opt( 'otp_logo_height', 48 );
	ob_start();
	?>
	<div class="rasta-otp" data-redirect="<?php echo esc_url( $atts['redirect'] ); ?>">
		<div class="rasta-otp__brand">
			<?php
			if ( $logo_id ) {
				echo wp_get_attachment_image( $logo_id, 'medium', false, array( 'style' => 'max-height:' . $height . 'px;width:auto' ) );
			}
			if ( rasta_opt( 'otp_show_name', 1 ) ) {
				echo '<strong>' . esc_html( get_bloginfo( 'name' ) ) . '</strong>';
			}
			?>
		</div>
		<h2 class="rasta-otp__title"><?php echo esc_html( rasta_opt( 'otp_title', __( 'Log in or sign up', 'rasta-core' ) ) ); ?></h2>
		<form class="rasta-otp__step rasta-otp__step--mobile" novalidate>
			<label for="rasta-otp-mobile"><?php esc_html_e( 'Mobile number', 'rasta-core' ); ?></label>
			<input id="rasta-otp-mobile" name="mobile" type="tel" inputmode="numeric" autocomplete="tel" dir="ltr" placeholder="09xxxxxxxxx" required>
			<?php do_action( 'rasta_otp_mobile_step' ); ?>
			<button type="submit" class="button"><?php esc_html_e( 'Send code', 'rasta-core' ); ?></button>
		</form>
		<form class="rasta-otp__step rasta-otp__step--code" hidden novalidate>
			<p class="rasta-otp__sent"></p>
			<label for="rasta-otp-code"><?php esc_html_e( 'Verification code', 'rasta-core' ); ?></label>
			<input id="rasta-otp-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" dir="ltr" maxlength="<?php echo esc_attr( rasta_otp_cfg( 'digits' ) ); ?>" required>
			<button type="submit" class="button"><?php esc_html_e( 'Log in', 'rasta-core' ); ?></button>
			<button type="button" class="rasta-otp__resend link" disabled></button>
			<button type="button" class="rasta-otp__edit link"><?php esc_html_e( 'Change number', 'rasta-core' ); ?></button>
		</form>
		<p class="rasta-otp__msg" role="alert" aria-live="polite"></p>
		<?php do_action( 'rasta_otp_form_end' ); ?>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'rasta_otp_login', 'rasta_otp_form' );

/**
 * AJAX: send a code.
 */
function rasta_otp_send() {
	check_ajax_referer( 'rasta_front', 'nonce' );
	$mobile = rasta_normalize_mobile( isset( $_POST['mobile'] ) ? sanitize_text_field( wp_unslash( $_POST['mobile'] ) ) : '' );
	if ( ! $mobile ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a valid mobile number.', 'rasta-core' ) ) );
	}

	$ip_key = 'rasta_otp_ip_' . md5( rasta_otp_ip() );
	$ip_n   = (int) get_transient( $ip_key );
	if ( $ip_n >= rasta_otp_cfg( 'ip' ) ) {
		wp_send_json_error( array( 'message' => __( 'Too many requests. Please try again later.', 'rasta-core' ) ) );
	}

	$key   = rasta_otp_key( $mobile );
	$state = get_transient( $key );
	// First code for a number needs the captcha (Google login & reCAPTCHA module); resends are rate-limited instead.
	$error = $state ? '' : apply_filters( 'rasta_otp_send_error', '', isset( $_POST['captcha'] ) ? sanitize_text_field( wp_unslash( $_POST['captcha'] ) ) : '' );
	if ( $error ) {
		wp_send_json_error( array( 'message' => $error ) );
	}
	if ( $state && time() - $state['sent'] < rasta_otp_cfg( 'cooldown' ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'A code was just sent. Please wait.', 'rasta-core' ),
				'wait'    => rasta_otp_cfg( 'cooldown' ) - ( time() - $state['sent'] ),
			)
		);
	}

	$digits = rasta_otp_cfg( 'digits' );
	$code   = (string) random_int( (int) pow( 10, $digits - 1 ), (int) pow( 10, $digits ) - 1 );
	$text = rasta_sms_template(
		rasta_opt( 'otp_message', __( 'Your login code: {code}', 'rasta-core' ) ),
		array(
			'code' => $code,
			'site' => get_bloginfo( 'name' ),
		)
	);
	$res = rasta_sms_send( $mobile, $text );
	if ( is_wp_error( $res ) ) {
		wp_send_json_error( array( 'message' => __( 'Could not send the SMS. Please try again later.', 'rasta-core' ) ) );
	}

	set_transient(
		$key,
		array(
			'hash'  => rasta_otp_hash( $mobile, $code, wp_salt( 'auth' ) ),
			'tries' => 0,
			'sent'  => time(),
		),
		rasta_otp_cfg( 'ttl' )
	);
	set_transient( $ip_key, $ip_n + 1, HOUR_IN_SECONDS );

	wp_send_json_success(
		array(
			/* translators: %s: mobile number */
			'message' => sprintf( __( 'Code sent to %s', 'rasta-core' ), $mobile ),
			'wait'    => rasta_otp_cfg( 'cooldown' ),
		)
	);
}
add_action( 'wp_ajax_nopriv_rasta_otp_send', 'rasta_otp_send' );

/**
 * AJAX: verify a code and log in (registering the user if new).
 */
function rasta_otp_verify() {
	check_ajax_referer( 'rasta_front', 'nonce' );
	$mobile = rasta_normalize_mobile( isset( $_POST['mobile'] ) ? sanitize_text_field( wp_unslash( $_POST['mobile'] ) ) : '' );
	$code   = preg_replace( '/\D/', '', rasta_en_digits( isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '' ) );
	$key    = rasta_otp_key( $mobile );
	$state  = $mobile ? get_transient( $key ) : false;

	if ( ! $state ) {
		wp_send_json_error( array( 'message' => __( 'The code has expired. Please request a new one.', 'rasta-core' ) ) );
	}
	if ( ! hash_equals( $state['hash'], rasta_otp_hash( $mobile, $code, wp_salt( 'auth' ) ) ) ) {
		$state['tries']++;
		if ( $state['tries'] >= rasta_otp_cfg( 'tries' ) ) {
			delete_transient( $key );
			wp_send_json_error( array( 'message' => __( 'Too many wrong attempts. Please request a new code.', 'rasta-core' ) ) );
		}
		set_transient( $key, $state, max( 1, rasta_otp_cfg( 'ttl' ) - ( time() - $state['sent'] ) ) );
		wp_send_json_error( array( 'message' => __( 'The code is incorrect.', 'rasta-core' ) ) );
	}
	delete_transient( $key );

	$user_id = rasta_user_by_mobile( $mobile );
	if ( ! $user_id ) {
		$username = $mobile;
		$i        = 1;
		while ( username_exists( $username ) ) {
			$username = $mobile . '_' . ( ++$i );
		}
		$user_id = wp_insert_user(
			array(
				'user_login' => $username,
				'user_pass'  => wp_generate_password( 24 ),
				'role'       => get_role( 'customer' ) ? 'customer' : get_option( 'default_role', 'subscriber' ),
			)
		);
		if ( is_wp_error( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not create your account.', 'rasta-core' ) ) );
		}
		update_user_meta( $user_id, 'billing_phone', $mobile );
		do_action( 'rasta_otp_registered', $user_id, $mobile );
	}
	update_user_meta( $user_id, 'rasta_mobile', $mobile );

	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id, true, is_ssl() );
	do_action( 'wp_login', get_userdata( $user_id )->user_login, get_userdata( $user_id ) );

	$redirect = isset( $_POST['redirect'] ) ? esc_url_raw( wp_unslash( $_POST['redirect'] ) ) : '';
	wp_send_json_success( array( 'redirect' => rasta_after_login_url( $redirect ) ) );
}
add_action( 'wp_ajax_nopriv_rasta_otp_verify', 'rasta_otp_verify' );

/**
 * Optionally put the OTP form on the WooCommerce My Account login screen,
 * keeping the password form behind a toggle (for existing accounts/admins).
 */
if ( rasta_opt( 'otp_replace_login', 1 ) ) {
	add_action(
		'woocommerce_before_customer_login_form',
		function () {
			echo rasta_otp_form(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
			echo '<p class="rasta-otp__alt"><button type="button" class="link" data-rasta-toggle="rasta-pw-login">' . esc_html__( 'Log in with password instead', 'rasta-core' ) . '</button></p>';
			echo '<div id="rasta-pw-login" class="rasta-pw-login" hidden>';
		}
	);
	add_action(
		'woocommerce_after_customer_login_form',
		function () {
			echo '</div>';
		}
	);
}
