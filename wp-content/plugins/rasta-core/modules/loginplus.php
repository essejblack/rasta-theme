<?php
/**
 * Google login (OAuth 2.0 / OpenID Connect, no SDK) and Google reCAPTCHA v2 for the login,
 * register, lost-password and SMS-code forms. Settings: Store tools → Login & signup.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Google login ---------- */

function rasta_google_on() {
	return rasta_opt( 'google_login', 0 ) && rasta_opt( 'google_client_id', '' ) && rasta_opt( 'google_secret', '' );
}

/** The "Authorized redirect URI" to register in Google Cloud Console. */
function rasta_google_redirect_uri() {
	return admin_url( 'admin-post.php?action=rasta_google' );
}

/** Where login errors are shown. */
function rasta_login_page_url() {
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
}

function rasta_google_button( $redirect = '' ) {
	if ( ! rasta_google_on() || is_user_logged_in() ) {
		return '';
	}
	$url = add_query_arg(
		array(
			'action'   => 'rasta_google',
			'redirect' => rawurlencode( $redirect ),
		),
		admin_url( 'admin-post.php' )
	);
	$g   = '<svg viewBox="0 0 48 48" width="18" height="18" aria-hidden="true"><path fill="#4285F4" d="M45 24.5c0-1.6-.1-3.1-.4-4.5H24v8.5h11.8a10 10 0 0 1-4.4 6.6v5.5h7.1C42.6 36.8 45 31.2 45 24.5z"/><path fill="#34A853" d="M24 46c5.9 0 10.9-2 14.5-5.4l-7.1-5.5c-2 1.3-4.5 2.1-7.4 2.1-5.7 0-10.5-3.8-12.2-9H4.5v5.7A22 22 0 0 0 24 46z"/><path fill="#FBBC05" d="M11.8 28.2a13 13 0 0 1 0-8.4V14H4.5a22 22 0 0 0 0 19.9z"/><path fill="#EA4335" d="M24 10.8c3.2 0 6.1 1.1 8.4 3.3l6.3-6.3A22 22 0 0 0 4.5 14l7.3 5.8c1.7-5.2 6.5-9 12.2-9z"/></svg>';
	return '<p class="rasta-google"><a class="button rasta-google__btn" href="' . esc_url( $url ) . '">' . $g . '<span>' . esc_html__( 'Continue with Google', 'rasta-core' ) . '</span></a></p>';
}
add_shortcode(
	'rasta_google_login',
	function () {
		return rasta_google_button();
	}
);
foreach ( array( 'woocommerce_login_form_end', 'woocommerce_register_form_end', 'login_form', 'register_form', 'rasta_otp_form_end' ) as $rasta_hook ) {
	add_action(
		$rasta_hook,
		function () {
			echo rasta_google_button(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		}
	);
}

function rasta_google_fail( $code ) {
	wp_safe_redirect( add_query_arg( 'rasta_login_error', $code, rasta_login_page_url() ) );
	exit;
}

/**
 * Start (no ?code) and callback (?code&state) of the OAuth flow. The state is a random value kept in a
 * cookie and a 10-minute transient, so the callback only accepts a login this browser started.
 */
function rasta_google_endpoint() {
	if ( ! rasta_google_on() ) {
		rasta_google_fail( 'google_off' );
	}
	$client = (string) rasta_opt( 'google_client_id' );
	// phpcs:disable WordPress.Security.NonceVerification -- OAuth: protected by the state value below.
	if ( empty( $_GET['code'] ) ) {
		if ( is_user_logged_in() ) {
			wp_safe_redirect( rasta_after_login_url() );
			exit;
		}
		$state = wp_generate_password( 32, false );
		$back  = isset( $_GET['redirect'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect'] ) ), '' ) : '';
		set_transient( 'rasta_g_' . $state, array( 'redirect' => $back ), 10 * MINUTE_IN_SECONDS );
		setcookie(
			'rasta_g_state',
			$state,
			array(
				'expires'  => time() + 10 * MINUTE_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		wp_redirect( // phpcs:ignore WordPress.Security.SafeRedirect -- external OAuth provider.
			add_query_arg(
				array(
					'client_id'     => rawurlencode( $client ),
					'redirect_uri'  => rawurlencode( rasta_google_redirect_uri() ),
					'response_type' => 'code',
					'scope'         => rawurlencode( 'openid email profile' ),
					'state'         => $state,
					'prompt'        => 'select_account',
				),
				'https://accounts.google.com/o/oauth2/v2/auth'
			)
		);
		exit;
	}
	$state  = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
	$cookie = isset( $_COOKIE['rasta_g_state'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['rasta_g_state'] ) ) : '';
	$saved  = $state ? get_transient( 'rasta_g_' . $state ) : false;
	if ( ! $saved || ! hash_equals( $cookie, $state ) ) {
		rasta_google_fail( 'google_state' );
	}
	delete_transient( 'rasta_g_' . $state );
	$code = sanitize_text_field( wp_unslash( $_GET['code'] ) );
	// phpcs:enable

	$token = wp_remote_post(
		'https://oauth2.googleapis.com/token',
		array(
			'timeout' => 20,
			'body'    => array(
				'code'          => $code,
				'client_id'     => $client,
				'client_secret' => (string) rasta_opt( 'google_secret' ),
				'redirect_uri'  => rasta_google_redirect_uri(),
				'grant_type'    => 'authorization_code',
			),
		)
	);
	$token = is_wp_error( $token ) ? array() : json_decode( wp_remote_retrieve_body( $token ), true );
	if ( empty( $token['access_token'] ) ) {
		rasta_google_fail( 'google_token' );
	}
	$info = wp_remote_get(
		'https://openidconnect.googleapis.com/v1/userinfo',
		array(
			'timeout' => 20,
			'headers' => array( 'Authorization' => 'Bearer ' . $token['access_token'] ),
		)
	);
	$info = is_wp_error( $info ) ? array() : json_decode( wp_remote_retrieve_body( $info ), true );
	$user = rasta_google_user( is_array( $info ) ? $info : array() );
	if ( is_wp_error( $user ) ) {
		rasta_google_fail( $user->get_error_code() );
	}
	wp_set_current_user( $user->ID );
	wp_set_auth_cookie( $user->ID, true, is_ssl() );
	do_action( 'wp_login', $user->user_login, $user );
	wp_safe_redirect( rasta_after_login_url( $saved['redirect'] ) );
	exit;
}
add_action( 'admin_post_nopriv_rasta_google', 'rasta_google_endpoint' );
add_action( 'admin_post_rasta_google', 'rasta_google_endpoint' );

/**
 * Account for a Google profile: the existing user with that verified email, or a new customer.
 * Administrators are never logged in this way (their accounts keep password + 2FA plugins in charge).
 */
function rasta_google_user( array $info ) {
	$email = isset( $info['email'] ) ? sanitize_email( $info['email'] ) : '';
	if ( ! $email || empty( $info['email_verified'] ) ) {
		return new WP_Error( 'google_email' );
	}
	$user = get_user_by( 'email', $email );
	if ( $user ) {
		return $user->has_cap( 'manage_options' ) ? new WP_Error( 'google_admin' ) : $user;
	}
	$open = get_option( 'users_can_register' ) || 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
	if ( ! $open ) {
		return new WP_Error( 'google_closed' );
	}
	$login = sanitize_user( current( explode( '@', $email ) ), true );
	$login = $login ? $login : 'user';
	$base  = $login;
	for ( $i = 2; username_exists( $login ); $i++ ) {
		$login = $base . $i;
	}
	$id = wp_insert_user(
		array(
			'user_login' => $login,
			'user_email' => $email,
			'user_pass'  => wp_generate_password( 24 ),
			'first_name' => isset( $info['given_name'] ) ? sanitize_text_field( $info['given_name'] ) : '',
			'last_name'  => isset( $info['family_name'] ) ? sanitize_text_field( $info['family_name'] ) : '',
			'role'       => get_role( 'customer' ) ? 'customer' : get_option( 'default_role', 'subscriber' ),
		)
	);
	return is_wp_error( $id ) ? new WP_Error( 'google_create' ) : get_userdata( $id );
}

function rasta_login_error_message() {
	$code = isset( $_GET['rasta_login_error'] ) ? sanitize_key( $_GET['rasta_login_error'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$msgs = array(
		'google_off'    => __( 'Google login is not available.', 'rasta-core' ),
		'google_state'  => __( 'The Google login expired. Please try again.', 'rasta-core' ),
		'google_token'  => __( 'Google did not confirm the login. Please try again.', 'rasta-core' ),
		'google_email'  => __( 'Your Google account has no verified email address.', 'rasta-core' ),
		'google_admin'  => __( 'Administrator accounts must log in with their password.', 'rasta-core' ),
		'google_closed' => __( 'Registration is closed. Only existing customers can log in with Google.', 'rasta-core' ),
		'google_create' => __( 'Your account could not be created. Please contact us.', 'rasta-core' ),
	);
	return isset( $msgs[ $code ] ) ? $msgs[ $code ] : '';
}
add_action(
	'woocommerce_before_customer_login_form',
	function () {
		if ( rasta_login_error_message() ) {
			wc_print_notice( rasta_login_error_message(), 'error' );
		}
	},
	5
);
add_filter(
	'login_message',
	function ( $message ) {
		return rasta_login_error_message() ? $message . '<div id="login_error" class="notice notice-error"><p>' . esc_html( rasta_login_error_message() ) . '</p></div>' : $message;
	}
);

/* ---------- reCAPTCHA v2 ("I'm not a robot") ---------- */

function rasta_recaptcha_on() {
	return rasta_opt( 'recaptcha', 0 ) && rasta_opt( 'recaptcha_site', '' ) && rasta_opt( 'recaptcha_secret', '' );
}

function rasta_recaptcha_field() {
	if ( ! rasta_recaptcha_on() ) {
		return;
	}
	wp_enqueue_script( 'rasta-recaptcha', 'https://www.google.com/recaptcha/api.js?hl=' . rawurlencode( substr( determine_locale(), 0, 2 ) ), array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google serves the current version.
	echo '<div class="g-recaptcha rasta-recaptcha" data-sitekey="' . esc_attr( rasta_opt( 'recaptcha_site' ) ) . '"></div>';
}
foreach ( array( 'woocommerce_login_form', 'woocommerce_register_form', 'woocommerce_lostpassword_form', 'login_form', 'register_form', 'lostpassword_form', 'rasta_otp_mobile_step' ) as $rasta_hook ) {
	add_action( $rasta_hook, 'rasta_recaptcha_field' );
}

/** Ask Google whether the posted token is valid (once per request). */
function rasta_recaptcha_ok( $token = null ) {
	static $ok = array();
	if ( null === $token ) {
		$token = isset( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- the form's own nonce is checked by its handler.
	}
	if ( '' === $token ) {
		return false;
	}
	if ( ! isset( $ok[ $token ] ) ) {
		$res          = wp_remote_post(
			'https://www.google.com/recaptcha/api/siteverify',
			array(
				'timeout' => 15,
				'body'    => array(
					'secret'   => (string) rasta_opt( 'recaptcha_secret' ),
					'response' => $token,
					'remoteip' => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
				),
			)
		);
		$body         = is_wp_error( $res ) ? array() : json_decode( wp_remote_retrieve_body( $res ), true );
		$ok[ $token ] = ! empty( $body['success'] );
	}
	return $ok[ $token ];
}

function rasta_recaptcha_error() {
	return __( 'Please confirm you are not a robot.', 'rasta-core' );
}

if ( rasta_recaptcha_on() ) {
	// Password login from wp-login.php or the WooCommerce form (not REST / XML-RPC / app passwords).
	add_filter(
		'authenticate',
		function ( $user ) {
			global $pagenow;
			// phpcs:ignore WordPress.Security.NonceVerification -- only detects which form was posted.
			$form = ( 'wp-login.php' === $pagenow && isset( $_POST['log'] ) ) || isset( $_POST['woocommerce-login-nonce'] );
			if ( $form && ! rasta_recaptcha_ok() ) {
				return new WP_Error( 'rasta_recaptcha', rasta_recaptcha_error() );
			}
			return $user;
		},
		99
	);
	$rasta_add_error = function ( $errors ) {
		if ( ! rasta_recaptcha_ok() ) {
			$errors->add( 'rasta_recaptcha', rasta_recaptcha_error() );
		}
		return $errors;
	};
	add_filter( 'registration_errors', $rasta_add_error );
	add_filter( 'woocommerce_process_registration_errors', $rasta_add_error );
	add_action( 'lostpassword_post', $rasta_add_error );
	add_filter(
		'rasta_otp_send_error',
		function ( $error, $token ) {
			return $error || rasta_recaptcha_ok( $token ) ? $error : rasta_recaptcha_error();
		},
		10,
		2
	);
}
