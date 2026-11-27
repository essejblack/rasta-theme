<?php
/**
 * Wallet: ledger-based balance, My Account tab, top-up orders, "Pay with wallet" gateway,
 * admin credit/debit on the user profile.
 */

defined( 'ABSPATH' ) || exit;

function rasta_wallet_balance( $user_id ) {
	return rasta_ledger_balance( 'wallet', $user_id );
}

function rasta_is_topup_order( $order ) {
	return $order && (float) $order->get_meta( '_rasta_topup' ) > 0;
}

/* ---------------- My Account tab ---------------- */

rasta_account_endpoint(
	'rasta-wallet',
	__( 'Wallet', 'rasta-core' ),
	function () {
		$uid = get_current_user_id();
		?>
		<div class="rasta-card rasta-wallet">
			<div class="rasta-wallet__balance">
				<span><?php esc_html_e( 'Wallet balance', 'rasta-core' ); ?></span>
				<strong><?php echo wp_kses_post( rasta_money( rasta_wallet_balance( $uid ) ) ); ?></strong>
			</div>
			<form method="post" class="rasta-wallet__topup">
				<?php wp_nonce_field( 'rasta_topup', 'rasta_topup_nonce' ); ?>
				<label for="rasta-topup"><?php esc_html_e( 'Top up amount', 'rasta-core' ); ?></label>
				<input id="rasta-topup" type="number" name="rasta_topup" min="<?php echo esc_attr( rasta_opt( 'wallet_min_topup', 10000 ) ); ?>" step="1" required dir="ltr">
				<button type="submit" class="button"><?php esc_html_e( 'Top up', 'rasta-core' ); ?></button>
			</form>
		</div>
		<h3><?php esc_html_e( 'Transactions', 'rasta-core' ); ?></h3>
		<?php
		rasta_ledger_render( 'wallet', $uid );
	},
	'orders'
);

/* ---------------- Top-up ---------------- */

add_action(
	'template_redirect',
	function () {
		if ( empty( $_POST['rasta_topup'] ) || ! is_user_logged_in() ) {
			return;
		}
		if ( ! isset( $_POST['rasta_topup_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rasta_topup_nonce'] ), 'rasta_topup' ) ) {
			return;
		}
		$amount = (float) rasta_en_digits( sanitize_text_field( wp_unslash( $_POST['rasta_topup'] ) ) );
		$min    = (float) rasta_opt( 'wallet_min_topup', 10000 );
		if ( $amount < $min ) {
			/* translators: %s: minimum amount */
			wc_add_notice( sprintf( __( 'Minimum top-up is %s.', 'rasta-core' ), wp_strip_all_tags( wc_price( $min ) ) ), 'error' );
			return;
		}
		$max = (float) rasta_opt( 'wallet_max_topup', 0 );
		if ( $max > 0 && $amount > $max ) {
			/* translators: %s: maximum amount */
			wc_add_notice( sprintf( __( 'Maximum top-up is %s.', 'rasta-core' ), wp_strip_all_tags( wc_price( $max ) ) ), 'error' );
			return;
		}
		$uid   = get_current_user_id();
		$order = wc_create_order( array( 'customer_id' => $uid ) );
		$fee   = new WC_Order_Item_Fee();
		$fee->set_name( __( 'Wallet top-up', 'rasta-core' ) );
		$fee->set_amount( $amount );
		$fee->set_total( $amount );
		$fee->set_tax_status( 'none' );
		$order->add_item( $fee );
		$customer = new WC_Customer( $uid );
		$order->set_address( $customer->get_billing(), 'billing' );
		$order->update_meta_data( '_rasta_topup', $amount );
		$order->calculate_totals( false );
		$order->save();
		wp_safe_redirect( $order->get_checkout_payment_url() );
		exit;
	}
);

// Credit the wallet once the top-up order is paid, then complete it.
add_action(
	'woocommerce_order_status_changed',
	function ( $order_id, $from, $to, $order ) {
		if ( ! rasta_is_topup_order( $order ) || ! in_array( $to, wc_get_is_paid_statuses(), true ) ) {
			return;
		}
		$ok = rasta_ledger_credit_once( 'wallet', $order->get_customer_id(), (float) $order->get_meta( '_rasta_topup' ), 'topup', __( 'Wallet top-up', 'rasta-core' ) . ' #' . $order_id, $order_id );
		if ( $ok && 'completed' !== $to ) {
			$order->update_status( 'completed', __( 'Wallet credited.', 'rasta-core' ) );
		}
	},
	10,
	4
);

// Top-up orders are not "sales" for cashback/club/SMS purposes.
add_filter( 'rasta_order_counts_as_sale', function ( $yes, $order ) {
	return $yes && ! rasta_is_topup_order( $order );
}, 10, 2 );

/* ---------------- Gateway ---------------- */

if ( class_exists( 'WC_Payment_Gateway' ) ) {

	class Rasta_Wallet_Gateway extends WC_Payment_Gateway {
		public function __construct() {
			$this->id                 = 'rasta_wallet';
			$this->method_title       = __( 'Wallet', 'rasta-core' );
			$this->method_description = __( 'Customers pay from their Rasta wallet balance.', 'rasta-core' );
			$this->has_fields         = false;
			$this->supports           = array( 'products', 'refunds' );
			$this->init_form_fields();
			$this->init_settings();
			$this->title   = $this->get_option( 'title', __( 'Pay with wallet', 'rasta-core' ) );
			$this->enabled = $this->get_option( 'enabled', 'yes' );
			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		}

		public function init_form_fields() {
			$this->form_fields = array(
				'enabled' => array(
					'title'   => __( 'Enable', 'rasta-core' ),
					'type'    => 'checkbox',
					'label'   => __( 'Enable wallet payments', 'rasta-core' ),
					'default' => 'yes',
				),
				'title'   => array(
					'title'   => __( 'Title', 'rasta-core' ),
					'type'    => 'text',
					'default' => __( 'Pay with wallet', 'rasta-core' ),
				),
			);
		}

		public function get_title() {
			$title = parent::get_title();
			if ( is_user_logged_in() && ! is_admin() ) {
				$title .= ' (' . wp_strip_all_tags( wc_price( rasta_wallet_balance( get_current_user_id() ) ) ) . ')';
			}
			return $title;
		}

		public function is_available() {
			if ( 'yes' !== $this->enabled || ! is_user_logged_in() ) {
				return false;
			}
			$total = 0;
			if ( is_wc_endpoint_url( 'order-pay' ) ) {
				$order = wc_get_order( absint( get_query_var( 'order-pay' ) ) );
				if ( ! $order || rasta_is_topup_order( $order ) ) {
					return false;
				}
				$total = (float) $order->get_total();
			} elseif ( WC()->cart ) {
				$total = (float) WC()->cart->get_total( 'edit' );
			}
			return rasta_wallet_balance( get_current_user_id() ) >= $total;
		}

		public function process_payment( $order_id ) {
			$order = wc_get_order( $order_id );
			$uid   = get_current_user_id();
			if ( ! $order || rasta_is_topup_order( $order ) || (int) $order->get_customer_id() !== $uid ) {
				wc_add_notice( __( 'This order cannot be paid with the wallet.', 'rasta-core' ), 'error' );
				return array( 'result' => 'failure' );
			}
			/* translators: %s: order number */
			$ok = rasta_ledger_add( 'wallet', $uid, -(float) $order->get_total(), 'payment', sprintf( __( 'Payment for order #%s', 'rasta-core' ), $order->get_order_number() ), $order_id );
			if ( ! $ok ) {
				wc_add_notice( __( 'Insufficient wallet balance.', 'rasta-core' ), 'error' );
				return array( 'result' => 'failure' );
			}
			$order->payment_complete();
			if ( WC()->cart ) {
				WC()->cart->empty_cart();
			}
			return array(
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			);
		}

		public function process_refund( $order_id, $amount = null, $reason = '' ) {
			$order = wc_get_order( $order_id );
			if ( ! $order || $amount <= 0 ) {
				return false;
			}
			/* translators: %s: order number */
			return rasta_ledger_add( 'wallet', $order->get_customer_id(), (float) $amount, 'refund', sprintf( __( 'Refund for order #%s', 'rasta-core' ), $order->get_order_number() ), $order_id );
		}
	}

	add_filter(
		'woocommerce_payment_gateways',
		function ( $g ) {
			$g[] = 'Rasta_Wallet_Gateway';
			return $g;
		}
	);
}

// Block checkout support for the gateway.
add_action(
	'woocommerce_blocks_payment_method_type_registration',
	function ( $registry ) {
		if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
			return;
		}
		require_once RASTA_CORE_DIR . 'includes/class-wallet-blocks.php';
		$registry->register( new Rasta_Wallet_Blocks() );
	}
);

/* ---------------- Admin: credit/debit on user profile ---------------- */

function rasta_wallet_profile( $user ) {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	?>
	<h2><?php esc_html_e( 'Wallet', 'rasta-core' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr><th><?php esc_html_e( 'Balance', 'rasta-core' ); ?></th><td><?php echo wp_kses_post( rasta_money( rasta_wallet_balance( $user->ID ) ) ); ?></td></tr>
		<tr>
			<th><label for="rasta-wallet-adjust"><?php esc_html_e( 'Adjust balance', 'rasta-core' ); ?></label></th>
			<td>
				<?php wp_nonce_field( 'rasta_wallet_adjust', 'rasta_wallet_nonce' ); ?>
				<input type="number" step="any" id="rasta-wallet-adjust" name="rasta_wallet_adjust" dir="ltr" placeholder="+50000 / -20000">
				<input type="text" name="rasta_wallet_note" class="regular-text" placeholder="<?php esc_attr_e( 'Note shown to the customer', 'rasta-core' ); ?>">
				<p class="description"><?php esc_html_e( 'Positive to credit, negative to debit.', 'rasta-core' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
	rasta_ledger_render( 'wallet', $user->ID );
}
add_action( 'edit_user_profile', 'rasta_wallet_profile' );
add_action( 'show_user_profile', 'rasta_wallet_profile' );

function rasta_wallet_profile_save( $user_id ) {
	if ( ! current_user_can( 'manage_woocommerce' ) || empty( $_POST['rasta_wallet_adjust'] ) ) {
		return;
	}
	if ( ! isset( $_POST['rasta_wallet_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rasta_wallet_nonce'] ), 'rasta_wallet_adjust' ) ) {
		return;
	}
	$amount = (float) sanitize_text_field( wp_unslash( $_POST['rasta_wallet_adjust'] ) );
	$note   = isset( $_POST['rasta_wallet_note'] ) ? sanitize_text_field( wp_unslash( $_POST['rasta_wallet_note'] ) ) : '';
	rasta_ledger_add( 'wallet', $user_id, $amount, 'admin', $note ? $note : __( 'Adjusted by store', 'rasta-core' ) );
}
add_action( 'edit_user_profile_update', 'rasta_wallet_profile_save' );
add_action( 'personal_options_update', 'rasta_wallet_profile_save' );

/* ---------------- Classic checkout notice ---------------- */

add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! function_exists( 'wc_get_page_id' ) ) {
			return;
		}
		$page = get_post( wc_get_page_id( 'checkout' ) );
		if ( ! $page || ! has_block( 'woocommerce/checkout', $page ) ) {
			return;
		}
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=rasta_classic_checkout' ), 'rasta_classic_checkout' );
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Rasta: delivery scheduling and most Iranian payment gateways need the classic checkout. Your checkout page uses the Checkout block.', 'rasta-core' ) . ' <a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Switch cart & checkout to classic', 'rasta-core' ) . '</a></p></div>';
	}
);

add_action(
	'admin_post_rasta_classic_checkout',
	function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( -1 );
		}
		check_admin_referer( 'rasta_classic_checkout' );
		rasta_use_classic_cart_checkout();
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
);
