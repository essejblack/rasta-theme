<?php
/**
 * Customer club: points for completed orders, levels, convert points to wallet credit.
 */

defined( 'ABSPATH' ) || exit;

function rasta_club_points( $user_id ) {
	return (int) rasta_ledger_balance( 'points', $user_id );
}

/**
 * Lifetime earned points (positive rows minus reversals) decide the level.
 */
function rasta_club_lifetime( $user_id ) {
	global $wpdb;
	$table = rasta_ledger_table( 'points' );
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM {$table} WHERE user_id = %d AND type IN ('order','order_rev','admin')", $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

function rasta_club_level( $lifetime ) {
	if ( $lifetime >= (int) rasta_opt( 'club_gold', 2000 ) ) {
		return array( 'gold', __( 'Gold', 'rasta-core' ) );
	}
	if ( $lifetime >= (int) rasta_opt( 'club_silver', 500 ) ) {
		return array( 'silver', __( 'Silver', 'rasta-core' ) );
	}
	return array( 'bronze', __( 'Bronze', 'rasta-core' ) );
}

add_action(
	'woocommerce_order_status_completed',
	function ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! rasta_order_is_sale( $order ) ) {
			return;
		}
		$per    = max( 1, (float) rasta_opt( 'club_spend_per_point', 10000 ) );
		$points = (int) floor( (float) $order->get_total() / $per );
		/* translators: %s: order number */
		rasta_ledger_credit_once( 'points', $order->get_customer_id(), $points, 'order', sprintf( __( 'Points for order #%s', 'rasta-core' ), $order->get_order_number() ), $order_id );
	}
);

foreach ( array( 'refunded', 'cancelled' ) as $rasta_status ) {
	add_action(
		'woocommerce_order_status_' . $rasta_status,
		function ( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order && $order->get_customer_id() ) {
				/* translators: %s: order number */
				rasta_ledger_reverse_once( 'points', $order->get_customer_id(), 'order', sprintf( __( 'Points reversed for order #%s', 'rasta-core' ), $order->get_order_number() ), $order_id );
			}
		}
	);
}

// Convert points → wallet credit.
add_action(
	'template_redirect',
	function () {
		if ( empty( $_POST['rasta_convert'] ) || ! is_user_logged_in() || ! Rasta_Core::enabled( 'wallet' ) ) {
			return;
		}
		if ( ! isset( $_POST['rasta_club_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rasta_club_nonce'] ), 'rasta_club' ) ) {
			return;
		}
		$uid    = get_current_user_id();
		$points = absint( rasta_en_digits( sanitize_text_field( wp_unslash( $_POST['rasta_convert'] ) ) ) );
		if ( $points < (int) rasta_opt( 'club_min_convert', 100 ) ) {
			wc_add_notice( __( 'Not enough points to convert.', 'rasta-core' ), 'error' );
			return;
		}
		if ( ! rasta_ledger_add( 'points', $uid, -$points, 'convert', __( 'Converted to wallet credit', 'rasta-core' ) ) ) {
			wc_add_notice( __( 'Not enough points to convert.', 'rasta-core' ), 'error' );
			return;
		}
		$credit = $points * (float) rasta_opt( 'club_point_value', 100 );
		if ( ! rasta_ledger_add( 'wallet', $uid, $credit, 'points', __( 'Club points conversion', 'rasta-core' ) ) ) {
			rasta_ledger_add( 'points', $uid, $points, 'convert_rev', __( 'Conversion failed, points returned', 'rasta-core' ) );
			wc_add_notice( __( 'Something went wrong. Please try again.', 'rasta-core' ), 'error' );
			return;
		}
		/* translators: %s: amount */
		wc_add_notice( sprintf( __( '%s added to your wallet.', 'rasta-core' ), wp_strip_all_tags( wc_price( $credit ) ) ) );
		wp_safe_redirect( wc_get_account_endpoint_url( 'rasta-club' ) );
		exit;
	}
);

rasta_account_endpoint(
	'rasta-club',
	__( 'Customer club', 'rasta-core' ),
	function () {
		$uid      = get_current_user_id();
		$points   = rasta_club_points( $uid );
		$lifetime = rasta_club_lifetime( $uid );
		$level    = rasta_club_level( $lifetime );
		$gold     = (int) rasta_opt( 'club_gold', 2000 );
		$silver   = (int) rasta_opt( 'club_silver', 500 );
		$next     = 'bronze' === $level[0] ? $silver : ( 'silver' === $level[0] ? $gold : 0 );
		?>
		<div class="rasta-card rasta-club rasta-club--<?php echo esc_attr( $level[0] ); ?>">
			<div class="rasta-club__level"><?php echo esc_html( $level[1] ); ?></div>
			<div class="rasta-club__points">
				<strong><?php echo esc_html( number_format_i18n( $points ) ); ?></strong>
				<span><?php esc_html_e( 'points available', 'rasta-core' ); ?></span>
			</div>
			<?php if ( $next ) : ?>
				<progress max="<?php echo esc_attr( $next ); ?>" value="<?php echo esc_attr( min( $lifetime, $next ) ); ?>"></progress>
				<p class="rasta-muted">
					<?php
					/* translators: %s: points */
					printf( esc_html__( '%s more points to the next level.', 'rasta-core' ), esc_html( number_format_i18n( $next - $lifetime ) ) );
					?>
				</p>
			<?php endif; ?>
			<p class="rasta-muted">
				<?php
				/* translators: 1: amount per point, 2: wallet credit per point */
				printf( esc_html__( 'Earn 1 point for every %1$s spent. Each point is worth %2$s of wallet credit.', 'rasta-core' ), wp_kses_post( wc_price( rasta_opt( 'club_spend_per_point', 10000 ) ) ), wp_kses_post( wc_price( rasta_opt( 'club_point_value', 100 ) ) ) );
				?>
			</p>
			<?php if ( Rasta_Core::enabled( 'wallet' ) && $points >= (int) rasta_opt( 'club_min_convert', 100 ) ) : ?>
				<form method="post" class="rasta-inline-form">
					<?php wp_nonce_field( 'rasta_club', 'rasta_club_nonce' ); ?>
					<input type="number" name="rasta_convert" min="<?php echo esc_attr( rasta_opt( 'club_min_convert', 100 ) ); ?>" max="<?php echo esc_attr( $points ); ?>" value="<?php echo esc_attr( $points ); ?>" dir="ltr">
					<button class="button" type="submit"><?php esc_html_e( 'Convert to wallet credit', 'rasta-core' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<h3><?php esc_html_e( 'Points history', 'rasta-core' ); ?></h3>
		<?php
		rasta_ledger_render( 'points', $uid, false );
	},
	'rasta-wallet'
);
