<?php
/**
 * Shared helpers: settings access, Persian/phone utilities, Jalali dates, ledgers.
 * Pure functions at the top have no WordPress dependency so tools/tests.php can run them.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Convert Persian/Arabic digits to ASCII.
 */
function rasta_en_digits( $str ) {
	return strtr(
		(string) $str,
		array(
			'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
			'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
		)
	);
}

/**
 * Normalise an Iranian mobile number to 09xxxxxxxxx. Returns '' if invalid.
 * Accepts 09.., 9.., +989.., 00989.., 989.., with spaces/dashes and Persian digits.
 */
/** A price as plain text (SMS, JS data, escaped output): "$1,200.00", not "&#36;1,200.00". */
function rasta_price_text( $amount ) {
	return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
}

function rasta_normalize_mobile( $mobile ) {
	$m = preg_replace( '/\D+/', '', rasta_en_digits( $mobile ) );
	if ( 0 === strpos( $m, '0098' ) ) {
		$m = substr( $m, 4 );
	} elseif ( 0 === strpos( $m, '98' ) && strlen( $m ) === 12 ) {
		$m = substr( $m, 2 );
	}
	if ( strlen( $m ) === 10 && '9' === $m[0] ) {
		$m = '0' . $m;
	}
	return preg_match( '/^09\d{9}$/', $m ) ? $m : '';
}

/**
 * Gregorian → Jalali. Returns [ y, m, d ].
 */
function rasta_g2j( $gy, $gm, $gd ) {
	$g_d_m = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
	$gy2   = ( $gm > 2 ) ? ( $gy + 1 ) : $gy;
	$days  = 355666 + ( 365 * $gy ) + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $g_d_m[ $gm - 1 ];
	$jy    = -1595 + ( 33 * intdiv( $days, 12053 ) );
	$days %= 12053;
	$jy   += 4 * intdiv( $days, 1461 );
	$days %= 1461;
	if ( $days > 365 ) {
		$jy  += intdiv( $days - 1, 365 );
		$days = ( $days - 1 ) % 365;
	}
	if ( $days < 186 ) {
		$jm = 1 + intdiv( $days, 31 );
		$jd = 1 + ( $days % 31 );
	} else {
		$jm = 7 + intdiv( $days - 186, 30 );
		$jd = 1 + ( ( $days - 186 ) % 30 );
	}
	return array( $jy, $jm, $jd );
}

/**
 * Format a timestamp as Jalali "Y/m/d" (optionally with H:i).
 */
function rasta_jdate( $timestamp, $with_time = false ) {
	list( $y, $m, $d ) = rasta_g2j( (int) gmdate( 'Y', $timestamp ), (int) gmdate( 'n', $timestamp ), (int) gmdate( 'j', $timestamp ) );
	$out               = sprintf( '%04d/%02d/%02d', $y, $m, $d );
	return $with_time ? $out . ' ' . gmdate( 'H:i', $timestamp ) : $out;
}

/**
 * Jalali month names (1-12).
 */
function rasta_jalali_month( $m ) {
	$names = array( 1 => 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' );
	return isset( $names[ $m ] ) ? $names[ $m ] : '';
}

/**
 * Percentage of an amount with an optional cap. Rounded down to whole currency units.
 */
function rasta_percent_of( $amount, $percent, $cap = 0 ) {
	$v = floor( max( 0, (float) $amount ) * max( 0, (float) $percent ) / 100 );
	return ( $cap > 0 ) ? min( $v, (float) $cap ) : $v;
}

/**
 * Hash an OTP code bound to a phone number (so a hash can't be replayed for another phone).
 */
function rasta_otp_hash( $mobile, $code, $secret ) {
	return hash_hmac( 'sha256', $mobile . '|' . $code, $secret );
}

/* ---------------------------------------------------------------------------
 * WordPress-dependent helpers below.
 * ------------------------------------------------------------------------- */

/**
 * Read a plugin setting (with default).
 */
function rasta_opt( $key, $default = '' ) {
	$opts = get_option( 'rasta_core_settings', array() );
	return ( is_array( $opts ) && isset( $opts[ $key ] ) && '' !== $opts[ $key ] ) ? $opts[ $key ] : $default;
}

/**
 * Where to send a customer after login (Store tools → Login & signup → After login).
 * $requested (e.g. a ?redirect= value) wins when it is a safe local URL.
 */
function rasta_after_login_url( $requested = '' ) {
	$url   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );
	$after = rasta_opt( 'login_redirect', 'account' );
	if ( 'home' === $after ) {
		$url = home_url( '/' );
	} elseif ( 'custom' === $after && rasta_opt( 'login_redirect_url', '' ) ) {
		$url = wp_validate_redirect( rasta_opt( 'login_redirect_url' ), $url );
	} elseif ( 'previous' === $after && wp_get_referer() ) {
		$url = wp_validate_redirect( wp_get_referer(), $url );
	}
	$safe = $requested ? wp_validate_redirect( $requested, '' ) : '';
	return $safe ? $safe : $url;
}

function rasta_is_fa() {
	return 0 === strpos( determine_locale(), 'fa' );
}

/**
 * Locale-aware date for display: Jalali on Persian sites, WP format otherwise.
 * $datetime: UTC 'Y-m-d H:i:s' string or timestamp.
 */
function rasta_display_date( $datetime, $with_time = false ) {
	$ts = is_numeric( $datetime ) ? (int) $datetime : strtotime( $datetime . ' UTC' );
	if ( ! $ts ) {
		return '';
	}
	if ( rasta_is_fa() ) {
		$offset = ( new DateTime( '@' . $ts ) )->setTimezone( wp_timezone() )->getOffset();
		return rasta_jdate( $ts + $offset, $with_time );
	}
	return wp_date( get_option( 'date_format' ) . ( $with_time ? ' ' . get_option( 'time_format' ) : '' ), $ts );
}

function rasta_money( $amount ) {
	return function_exists( 'wc_price' ) ? wc_price( $amount ) : esc_html( number_format_i18n( $amount ) );
}

/**
 * Find a user by *verified* mobile (rasta_mobile, set only after a successful OTP).
 * billing_phone is deliberately not used: users can type any number there, so matching
 * on it would let the owner of that number log into someone else's account.
 */
function rasta_user_by_mobile( $mobile ) {
	$users = get_users(
		array(
			'meta_key'   => 'rasta_mobile', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => $mobile, // phpcs:ignore WordPress.DB.SlowDBQuery
			'number'     => 1,
			'fields'     => 'ID',
		)
	);
	return $users ? (int) $users[0] : 0;
}

function rasta_user_mobile( $user_id ) {
	$m = get_user_meta( $user_id, 'rasta_mobile', true );
	if ( ! $m ) {
		$m = rasta_normalize_mobile( get_user_meta( $user_id, 'billing_phone', true ) );
	}
	return $m;
}

/* ---------------------------------------------------------------------------
 * Ledgers (wallet & club points share one shape).
 * ------------------------------------------------------------------------- */

function rasta_ledger_table( $ledger ) {
	global $wpdb;
	return $wpdb->prefix . ( 'points' === $ledger ? 'rasta_points' : 'rasta_wallet' );
}

function rasta_ledger_balance( $ledger, $user_id ) {
	global $wpdb;
	$table = rasta_ledger_table( $ledger );
	return (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM {$table} WHERE user_id = %d", $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/**
 * Add a ledger row. Negative amounts are debits and fail (return false) if the balance is insufficient.
 * A per-user MySQL lock makes check-then-insert atomic across concurrent requests.
 */
function rasta_ledger_add( $ledger, $user_id, $amount, $type, $note = '', $order_id = 0 ) {
	global $wpdb;
	$user_id = (int) $user_id;
	$amount  = (float) $amount;
	if ( ! $user_id || 0.0 === $amount ) {
		return false;
	}
	$lock = 'rasta_' . $ledger . '_' . $user_id;
	if ( ! $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $lock ) ) ) {
		return false;
	}
	$ok = true;
	if ( $amount < 0 && rasta_ledger_balance( $ledger, $user_id ) + $amount < -0.0001 ) {
		$ok = false;
	}
	if ( $ok ) {
		$ok = (bool) $wpdb->insert(
			rasta_ledger_table( $ledger ),
			array(
				'user_id'    => $user_id,
				'amount'     => $amount,
				'type'       => sanitize_key( $type ),
				'note'       => mb_substr( (string) $note, 0, 255 ),
				'order_id'   => (int) $order_id,
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%d', '%f', '%s', '%s', '%d', '%s' )
		);
	}
	$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	if ( $ok ) {
		do_action( 'rasta_ledger_changed', $ledger, $user_id, $amount, $type, $order_id );
	}
	return $ok;
}

function rasta_ledger_rows( $ledger, $user_id, $limit = 50 ) {
	global $wpdb;
	$table = rasta_ledger_table( $ledger );
	return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d ORDER BY id DESC LIMIT %d", $user_id, $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/**
 * Sum of ledger rows of $type for an order (idempotency guard and reversals).
 */
function rasta_ledger_order_sum( $ledger, $order_id, $type ) {
	global $wpdb;
	$table = rasta_ledger_table( $ledger );
	return (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM {$table} WHERE order_id = %d AND type = %s", $order_id, $type ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/**
 * Credit an order-linked amount once, and reverse it once. Used by cashback, club points and wallet refunds.
 */
function rasta_ledger_credit_once( $ledger, $user_id, $amount, $type, $note, $order_id ) {
	if ( $amount <= 0 || rasta_ledger_order_sum( $ledger, $order_id, $type ) != 0 ) { // phpcs:ignore Universal.Operators.StrictComparisons
		return false;
	}
	return rasta_ledger_add( $ledger, $user_id, $amount, $type, $note, $order_id );
}

function rasta_ledger_reverse_once( $ledger, $user_id, $type, $note, $order_id ) {
	$given    = rasta_ledger_order_sum( $ledger, $order_id, $type );
	$reversed = rasta_ledger_order_sum( $ledger, $order_id, $type . '_rev' );
	if ( $given <= 0 || $reversed < 0 ) {
		return false;
	}
	// Insert directly (may push balance negative if already spent; that is intended: it is owed).
	global $wpdb;
	return (bool) $wpdb->insert(
		rasta_ledger_table( $ledger ),
		array(
			'user_id'    => (int) $user_id,
			'amount'     => -$given,
			'type'       => $type . '_rev',
			'note'       => $note,
			'order_id'   => (int) $order_id,
			'created_at' => current_time( 'mysql', true ),
		),
		array( '%d', '%f', '%s', '%s', '%d', '%s' )
	);
}

/**
 * Render a ledger table (used by wallet and club tabs).
 */
function rasta_ledger_render( $ledger, $user_id, $money = true ) {
	$rows = rasta_ledger_rows( $ledger, $user_id );
	if ( ! $rows ) {
		echo '<p class="rasta-empty">' . esc_html__( 'No transactions yet.', 'rasta-core' ) . '</p>';
		return;
	}
	echo '<table class="rasta-table shop_table"><thead><tr><th>' . esc_html__( 'Date', 'rasta-core' ) . '</th><th>' . esc_html__( 'Description', 'rasta-core' ) . '</th><th>' . esc_html__( 'Amount', 'rasta-core' ) . '</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$amount = $money ? rasta_money( $r->amount ) : esc_html( number_format_i18n( $r->amount ) );
		printf(
			'<tr><td>%s</td><td>%s</td><td class="%s" dir="ltr">%s</td></tr>',
			esc_html( rasta_display_date( $r->created_at, true ) ),
			esc_html( $r->note ),
			$r->amount < 0 ? 'rasta-neg' : 'rasta-pos',
			wp_kses_post( $amount )
		);
	}
	echo '</tbody></table>';
}

/**
 * Should this order earn cashback/points? (Wallet top-ups opt out through the filter.)
 */
function rasta_order_is_sale( $order ) {
	return $order && $order->get_customer_id() && apply_filters( 'rasta_order_counts_as_sale', true, $order );
}

/**
 * Add a meta box to the order edit screen (legacy posts and HPOS). Callback receives a WC_Order.
 */
function rasta_order_meta_box( $id, $title, $callback, $context = 'side' ) {
	add_action(
		'add_meta_boxes',
		function () use ( $id, $title, $callback, $context ) {
			foreach ( array( 'shop_order', 'woocommerce_page_wc-orders' ) as $screen ) {
				add_meta_box(
					$id,
					$title,
					function ( $obj ) use ( $callback ) {
						$order = wc_get_order( $obj instanceof WP_Post ? $obj->ID : $obj );
						if ( $order ) {
							call_user_func( $callback, $order );
						}
					},
					$screen,
					$context
				);
			}
		}
	);
}

/**
 * Point the WooCommerce cart & checkout pages at the classic shortcodes.
 */
function rasta_use_classic_cart_checkout() {
	foreach ( array( 'cart' => '[woocommerce_cart]', 'checkout' => '[woocommerce_checkout]' ) as $page => $sc ) {
		$id = wc_get_page_id( $page );
		if ( $id > 0 ) {
			wp_update_post(
				array(
					'ID'           => $id,
					'post_content' => '<!-- wp:shortcode -->' . $sc . '<!-- /wp:shortcode -->',
				)
			);
		}
	}
}

/**
 * Register a WooCommerce My Account endpoint + menu item in one call.
 * (WooCommerce turns every woocommerce_get_query_vars entry into a rewrite endpoint itself.)
 */
function rasta_account_endpoint( $slug, $label, $callback, $after = 'orders' ) {
	add_filter(
		'woocommerce_get_query_vars',
		function ( $vars ) use ( $slug ) {
			$vars[ $slug ] = $slug;
			return $vars;
		}
	);
	add_filter(
		'woocommerce_account_menu_items',
		function ( $items ) use ( $slug, $label, $after ) {
			$out = array();
			foreach ( $items as $k => $v ) {
				$out[ $k ] = $v;
				if ( $k === $after ) {
					$out[ $slug ] = $label;
				}
			}
			if ( ! isset( $out[ $slug ] ) ) {
				$out[ $slug ] = $label;
			}
			return $out;
		}
	);
	add_action( 'woocommerce_account_' . $slug . '_endpoint', $callback );
}

/**
 * Shared front-end assets.
 */
function rasta_front_assets() {
	wp_enqueue_style( 'rasta-core', RASTA_CORE_URL . 'assets/core.css', array(), RASTA_CORE_VERSION . '.' . (int) @filemtime( RASTA_CORE_DIR . 'assets/core.css' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	wp_enqueue_script( 'rasta-core', RASTA_CORE_URL . 'assets/core.js', array(), RASTA_CORE_VERSION, true );
	wp_localize_script(
		'rasta-core',
		'rastaCore',
		array(
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'rasta_front' ),
			'i18n'  => array(
				'error'    => __( 'Something went wrong. Please try again.', 'rasta-core' ),
				/* translators: %s: seconds */
				'resendIn' => __( 'Resend in %s s', 'rasta-core' ),
				'resend'      => __( 'Resend code', 'rasta-core' ),
				'compared'    => __( 'Added to compare.', 'rasta-core' ),
				'viewCompare' => __( 'View comparison', 'rasta-core' ),
				'quickview'   => __( 'Quick view', 'rasta-core' ),
				'close'       => __( 'Close', 'rasta-core' ),
			),
			// Mirrors wc_price() so live totals look like server-rendered prices.
			'price' => function_exists( 'get_woocommerce_currency_symbol' ) ? array(
				'decimals' => wc_get_price_decimals(),
				'dec'      => wc_get_price_decimal_separator(),
				'thousand' => wc_get_price_thousand_separator(),
				'format'   => html_entity_decode( get_woocommerce_price_format() ),
				'symbol'   => html_entity_decode( get_woocommerce_currency_symbol() ),
			) : null,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'rasta_front_assets' );

/**
 * Product name shown in the admin (White label module can replace it).
 */
function rasta_brand() {
	$name = trim( (string) rasta_opt( 'wl_name', '' ) );
	return '' !== $name ? $name : 'Rasta';
}

/**
 * Product IDs stored in a cookie (wishlist for guests, compare, recently viewed). Newest first, unique, capped.
 */
function rasta_cookie_ids( $name ) {
	$raw = isset( $_COOKIE[ $name ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	return array_values( array_unique( array_filter( array_map( 'absint', explode( ',', $raw ) ) ) ) );
}

function rasta_set_cookie_ids( $name, $ids, $max = 20 ) {
	$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ), 0, $max );
	$_COOKIE[ $name ] = implode( ',', $ids );
	if ( ! headers_sent() ) {
		setcookie( $name, $_COOKIE[ $name ], time() + 30 * DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), false );
	}
	return $ids;
}

/**
 * Render products (by ID) as a standard WooCommerce loop.
 */
function rasta_products_loop( $ids, $columns = 4 ) {
	$ids = array_filter( array_map( 'absint', (array) $ids ) );
	if ( ! $ids ) {
		return '';
	}
	return do_shortcode( '[products ids="' . implode( ',', $ids ) . '" orderby="post__in" columns="' . absint( $columns ) . '" limit="' . count( $ids ) . '"]' );
}

/**
 * ID of a page holding a feature shortcode (wishlist, compare…), created on first use like WooCommerce's own pages.
 * The admin can move the shortcode to any page and pick it with the `rasta_page_{key}` option.
 */
function rasta_feature_page( $key, $title, $shortcode ) {
	$id = (int) get_option( 'rasta_page_' . $key );
	if ( $id && 'publish' === get_post_status( $id ) ) {
		return $id;
	}
	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_content' => '<!-- wp:shortcode -->' . $shortcode . '<!-- /wp:shortcode -->',
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_option( 'rasta_page_' . $key, $id );
		return $id;
	}
	return 0;
}
