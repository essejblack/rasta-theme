<?php
/**
 * Registers the wallet gateway with the WooCommerce Checkout block.
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class Rasta_Wallet_Blocks extends AbstractPaymentMethodType {

	protected $name = 'rasta_wallet';

	public function initialize() {
		$this->settings = get_option( 'woocommerce_rasta_wallet_settings', array() );
	}

	public function is_active() {
		return ! isset( $this->settings['enabled'] ) || 'yes' === $this->settings['enabled'];
	}

	public function get_payment_method_script_handles() {
		wp_register_script( 'rasta-wallet-blocks', RASTA_CORE_URL . 'assets/wallet-blocks.js', array( 'wc-blocks-registry', 'wc-settings', 'wp-element' ), RASTA_CORE_VERSION, true );
		return array( 'rasta-wallet-blocks' );
	}

	public function get_payment_method_data() {
		$uid = get_current_user_id();
		return array(
			'title'   => isset( $this->settings['title'] ) ? $this->settings['title'] : __( 'Pay with wallet', 'rasta-core' ),
			'balance' => $uid ? rasta_wallet_balance( $uid ) : 0,
			/* translators: %s: wallet balance */
			'label'   => $uid ? sprintf( __( 'Your balance: %s', 'rasta-core' ), rasta_price_text( rasta_wallet_balance( $uid ) ) ) : '',
		);
	}
}
