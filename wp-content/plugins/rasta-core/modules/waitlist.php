<?php
/**
 * Back-in-stock waitlist: out-of-stock products show a "notify me" form (email and/or mobile). When the product
 * (or one of its variations) comes back in stock, everyone waiting gets an email and/or SMS and the list is cleared.
 * Stored on the product: meta `_rasta_waitlist` = [ { email, mobile, t } ].
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'rasta_settings_fields',
	function ( $tabs ) {
		$tabs['shop'] = isset( $tabs['shop'] ) ? $tabs['shop'] : array( __( 'Shop', 'rasta-core' ), array() );
		$tabs['shop'][1]['waitlist_sms'] = array( __( 'Back-in-stock SMS', 'rasta-core' ), 'textarea', __( '{product} is back in stock: {link}', 'rasta-core' ), __( 'Placeholders: {product} {link}. The same text is e-mailed.', 'rasta-core' ) );
		return $tabs;
	}
);

function rasta_waitlist( $product_id ) {
	return array_values( array_filter( (array) get_post_meta( $product_id, '_rasta_waitlist', true ), 'is_array' ) );
}

add_action(
	'woocommerce_single_product_summary',
	function () {
		global $product;
		if ( ! $product instanceof WC_Product || $product->is_in_stock() ) {
			return;
		}
		$user   = wp_get_current_user();
		$email  = $user->exists() ? $user->user_email : '';
		$mobile = $user->exists() ? rasta_user_mobile( $user->ID ) : '';
		if ( ! $user->exists() && rasta_opt( 'waitlist_logged', 0 ) ) {
			echo '<p class="rasta-waitlist"><a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'Log in to get notified when it’s back in stock.', 'rasta-core' ) . '</a></p>';
			return;
		}
		$privacy = get_privacy_policy_url();
		?>
		<form method="post" class="rasta-waitlist">
			<p><strong><?php esc_html_e( 'Tell me when it’s back in stock', 'rasta-core' ); ?></strong></p>
			<?php wp_nonce_field( 'rasta_waitlist', 'rasta_waitlist_nonce' ); ?>
			<input type="hidden" name="rasta_waitlist_product" value="<?php echo esc_attr( $product->get_id() ); ?>">
			<input type="email" name="rasta_waitlist_email" value="<?php echo esc_attr( $email ); ?>" placeholder="<?php esc_attr_e( 'Email', 'rasta-core' ); ?>" dir="ltr">
			<input type="tel" name="rasta_waitlist_mobile" value="<?php echo esc_attr( $mobile ); ?>" placeholder="09xxxxxxxxx" dir="ltr" inputmode="numeric">
			<?php if ( rasta_opt( 'waitlist_privacy', 0 ) ) : ?>
				<label class="rasta-waitlist__privacy"><input type="checkbox" name="rasta_waitlist_privacy" value="1" required>
					<?php
					echo $privacy
						? wp_kses_post( sprintf( /* translators: %s: privacy policy URL */ __( 'I agree to the <a href="%s" target="_blank">privacy policy</a>.', 'rasta-core' ), esc_url( $privacy ) ) )
						: esc_html__( 'I agree to the privacy policy.', 'rasta-core' );
					?>
				</label>
			<?php endif; ?>
			<button type="submit" class="button"><?php esc_html_e( 'Notify me', 'rasta-core' ); ?></button>
		</form>
		<?php
	},
	31
);

add_action(
	'template_redirect',
	function () {
		if ( empty( $_POST['rasta_waitlist_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rasta_waitlist_nonce'] ), 'rasta_waitlist' ) ) {
			return;
		}
		$id     = isset( $_POST['rasta_waitlist_product'] ) ? absint( $_POST['rasta_waitlist_product'] ) : 0;
		$email  = isset( $_POST['rasta_waitlist_email'] ) ? sanitize_email( wp_unslash( $_POST['rasta_waitlist_email'] ) ) : '';
		$mobile = isset( $_POST['rasta_waitlist_mobile'] ) ? (string) rasta_normalize_mobile( sanitize_text_field( wp_unslash( $_POST['rasta_waitlist_mobile'] ) ) ) : '';
		$email  = is_email( $email ) ? $email : '';
		if ( rasta_opt( 'waitlist_logged', 0 ) && ! is_user_logged_in() ) {
			wc_add_notice( __( 'Please log in first.', 'rasta-core' ), 'error' );
			return;
		}
		if ( rasta_opt( 'waitlist_privacy', 0 ) && empty( $_POST['rasta_waitlist_privacy'] ) ) {
			wc_add_notice( __( 'Please accept the privacy policy.', 'rasta-core' ), 'error' );
			return;
		}
		if ( ! $id || 'product' !== get_post_type( $id ) || ( ! $email && ! $mobile ) ) {
			wc_add_notice( __( 'Enter a valid email or mobile number.', 'rasta-core' ), 'error' );
			return;
		}
		$list = rasta_waitlist( $id );
		foreach ( $list as $row ) {
			if ( ( $email && $email === $row['email'] ) || ( $mobile && $mobile === $row['mobile'] ) ) {
				wc_add_notice( __( 'You are already on the list for this product.', 'rasta-core' ) );
				return;
			}
		}
		if ( count( $list ) >= 500 ) { // ponytail: product-meta list; move to a table if one product needs more.
			wc_add_notice( __( 'The waitlist for this product is full.', 'rasta-core' ), 'error' );
			return;
		}
		$list[] = array(
			'email'  => $email,
			'mobile' => $mobile,
			't'      => time(),
		);
		update_post_meta( $id, '_rasta_waitlist', $list );
		wc_add_notice( __( 'Done — we will let you know when it is back in stock.', 'rasta-core' ) );
	}
);

/**
 * Notify and clear when stock returns. Variations notify people waiting on the parent product.
 */
function rasta_waitlist_notify( $product_id, $status ) {
	if ( 'instock' !== $status ) {
		return;
	}
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return;
	}
	$target = $product->get_parent_id() ? $product->get_parent_id() : $product_id;
	$list   = rasta_waitlist( $target );
	if ( ! $list ) {
		return;
	}
	delete_post_meta( $target, '_rasta_waitlist' );
	$text = rasta_sms_template(
		rasta_opt( 'waitlist_sms', __( '{product} is back in stock: {link}', 'rasta-core' ) ),
		array(
			'product' => get_the_title( $target ),
			'link'    => get_permalink( $target ),
		)
	);
	foreach ( $list as $row ) {
		if ( ! empty( $row['mobile'] ) ) {
			rasta_sms_send( $row['mobile'], $text );
		}
		if ( ! empty( $row['email'] ) ) {
			/* translators: %s: product name */
			wp_mail( $row['email'], sprintf( __( 'Back in stock: %s', 'rasta-core' ), get_the_title( $target ) ), $text );
		}
	}
}
add_action( 'woocommerce_product_set_stock_status', 'rasta_waitlist_notify', 10, 2 );
add_action( 'woocommerce_variation_set_stock_status', 'rasta_waitlist_notify', 10, 2 );

// Admin: how many people wait (Product data → Inventory).
add_action(
	'woocommerce_product_options_stock_status',
	function () {
		global $product_object;
		if ( $product_object ) {
			$n = count( rasta_waitlist( $product_object->get_id() ) );
			/* translators: %d: number of people */
			echo '<p class="form-field"><label>' . esc_html__( 'Waitlist', 'rasta-core' ) . '</label>' . esc_html( sprintf( _n( '%d person waiting', '%d people waiting', $n, 'rasta-core' ), $n ) ) . '</p>';
		}
	}
);
