<?php
/**
 * SMS gateway drivers. Add a provider via the `rasta_sms_drivers` filter.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Driver registry: key => [ label, callable( $to, $text, $settings ) : true|WP_Error ].
 */
function rasta_sms_drivers() {
	return apply_filters(
		'rasta_sms_drivers',
		array(
			'log'         => array( __( 'Log only (testing)', 'rasta-core' ), 'rasta_sms_driver_log' ),
			'kavenegar'   => array( 'Kavenegar', 'rasta_sms_driver_kavenegar' ),
			'melipayamak' => array( 'Melipayamak', 'rasta_sms_driver_melipayamak' ),
		)
	);
}

/**
 * Send an SMS. Returns true or WP_Error.
 */
function rasta_sms_send( $mobile, $text ) {
	$to = rasta_normalize_mobile( $mobile );
	if ( ! $to ) {
		return new WP_Error( 'rasta_sms_mobile', __( 'Invalid mobile number.', 'rasta-core' ) );
	}
	$drivers = rasta_sms_drivers();
	$key     = rasta_opt( 'sms_driver', 'log' );
	$driver  = isset( $drivers[ $key ] ) ? $drivers[ $key ][1] : 'rasta_sms_driver_log';
	$result  = call_user_func(
		$driver,
		$to,
		$text,
		array(
			'api_key'  => rasta_opt( 'sms_api_key' ),
			'username' => rasta_opt( 'sms_username' ),
			'password' => rasta_opt( 'sms_password' ),
			'sender'   => rasta_opt( 'sms_sender' ),
		)
	);
	do_action( 'rasta_sms_sent', $to, $text, $result );
	return $result;
}

/**
 * Replace {placeholders} in an SMS template.
 */
function rasta_sms_template( $template, array $vars ) {
	$map = array();
	foreach ( $vars as $k => $v ) {
		$map[ '{' . $k . '}' ] = $v;
	}
	return strtr( (string) $template, $map );
}

function rasta_sms_driver_log( $to, $text ) {
	error_log( '[rasta-sms] ' . $to . ': ' . $text ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	return true;
}

/**
 * Kavenegar REST: https://api.kavenegar.com/v1/{API-KEY}/sms/send.json
 */
function rasta_sms_driver_kavenegar( $to, $text, $s ) {
	$res = wp_remote_post(
		'https://api.kavenegar.com/v1/' . rawurlencode( $s['api_key'] ) . '/sms/send.json',
		array(
			'timeout' => 15,
			'body'    => array(
				'receptor' => $to,
				'sender'   => $s['sender'],
				'message'  => $text,
			),
		)
	);
	return rasta_sms_check(
		$res,
		function ( $body ) {
			return isset( $body['return']['status'] ) && 200 === (int) $body['return']['status'];
		}
	);
}

/**
 * Melipayamak REST: https://rest.payamak-panel.com/api/SendSMS/SendSMS
 */
function rasta_sms_driver_melipayamak( $to, $text, $s ) {
	$res = wp_remote_post(
		'https://rest.payamak-panel.com/api/SendSMS/SendSMS',
		array(
			'timeout' => 15,
			'body'    => array(
				'username' => $s['username'],
				'password' => $s['password'],
				'to'       => $to,
				'from'     => $s['sender'],
				'text'     => $text,
			),
		)
	);
	return rasta_sms_check(
		$res,
		function ( $body ) {
			return isset( $body['RetStatus'] ) && 1 === (int) $body['RetStatus'];
		}
	);
}

function rasta_sms_check( $res, $is_ok ) {
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( is_array( $body ) && $is_ok( $body ) ) {
		return true;
	}
	return new WP_Error( 'rasta_sms_failed', __( 'SMS provider rejected the message.', 'rasta-core' ), wp_remote_retrieve_body( $res ) );
}
