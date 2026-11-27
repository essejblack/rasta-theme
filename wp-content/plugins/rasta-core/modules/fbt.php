<?php
/**
 * Frequently bought together: pick companion products in Product data → Linked products; the product page offers
 * them as a bundle with a running total and one "add selected to cart" button.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'woocommerce_product_options_related',
	function () {
		global $product_object;
		$ids = $product_object ? array_filter( array_map( 'absint', (array) $product_object->get_meta( '_rasta_fbt_ids' ) ) ) : array();
		?>
		<div class="options_group">
			<p class="form-field">
				<label for="rasta_fbt_ids"><?php esc_html_e( 'Frequently bought together', 'rasta-core' ); ?></label>
				<select class="wc-product-search" multiple="multiple" style="width:50%;" id="rasta_fbt_ids" name="rasta_fbt_ids[]" data-placeholder="<?php esc_attr_e( 'Search for a product…', 'rasta-core' ); ?>" data-action="woocommerce_json_search_products" data-exclude="<?php echo esc_attr( $product_object ? $product_object->get_id() : 0 ); ?>">
					<?php
					foreach ( $ids as $id ) {
						$p = wc_get_product( $id );
						if ( $p ) {
							echo '<option value="' . esc_attr( $id ) . '" selected="selected">' . esc_html( wp_strip_all_tags( $p->get_formatted_name() ) ) . '</option>';
						}
					}
					?>
				</select>
			</p>
		</div>
		<?php
	}
);

add_action(
	'woocommerce_admin_process_product_object',
	function ( $product ) {
		// Nonce and capability are checked by WooCommerce before this action.
		$ids = isset( $_POST['rasta_fbt_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['rasta_fbt_ids'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
		$product->update_meta_data( '_rasta_fbt_ids', array_values( array_diff( array_filter( $ids ), array( $product->get_id() ) ) ) );
	}
);

/**
 * Companions that can go straight into the cart (simple, purchasable, in stock).
 */
function rasta_fbt_products( $product ) {
	$out = array();
	foreach ( (array) $product->get_meta( '_rasta_fbt_ids' ) as $id ) {
		$p = wc_get_product( absint( $id ) );
		if ( $p && $p->is_type( 'simple' ) && $p->is_purchasable() && $p->is_in_stock() && $p->is_visible() ) {
			$out[] = $p;
		}
	}
	return $out;
}

add_action(
	'woocommerce_after_single_product_summary',
	function () {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$items = rasta_fbt_products( $product );
		if ( ! $items ) {
			return;
		}
		if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
			array_unshift( $items, $product );
		}
		?>
		<section class="rasta-fbt">
			<h2><?php esc_html_e( 'Frequently bought together', 'rasta-core' ); ?></h2>
			<form method="post" class="rasta-fbt__form">
				<?php wp_nonce_field( 'rasta_fbt', 'rasta_fbt_nonce' ); ?>
				<ul class="rasta-fbt__list" style="--rasta-fbt-cols:<?php echo esc_attr( max( 1, min( 5, absint( rasta_opt( 'fbt_columns', 3 ) ) ) ) ); ?>">
					<?php foreach ( $items as $p ) : ?>
						<li>
							<label>
								<input type="checkbox" name="rasta_fbt[]" value="<?php echo esc_attr( $p->get_id() ); ?>" data-price="<?php echo esc_attr( wc_get_price_to_display( $p ) ); ?>" checked>
								<?php echo $p->get_image( 'thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<span class="rasta-fbt__name"><?php echo esc_html( $p->get_name() ); ?><?php echo $p->get_id() === $product->get_id() ? ' <em>(' . esc_html__( 'this item', 'rasta-core' ) . ')</em>' : ''; ?></span>
								<span class="price"><?php echo $p->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							</label>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="rasta-fbt__total"><?php esc_html_e( 'Total:', 'rasta-core' ); ?> <strong data-rasta-fbt-total><?php echo wp_kses_post( wc_price( array_sum( array_map( 'wc_get_price_to_display', $items ) ) ) ); ?></strong></p>
				<button type="submit" class="button alt"><?php esc_html_e( 'Add selected to cart', 'rasta-core' ); ?></button>
			</form>
		</section>
		<?php
	},
	5
);

add_action(
	'wp_loaded',
	function () {
		if ( empty( $_POST['rasta_fbt_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rasta_fbt_nonce'] ), 'rasta_fbt' ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		$added = 0;
		$ids   = isset( $_POST['rasta_fbt'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['rasta_fbt'] ) ) : array();
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p && $p->is_type( 'simple' ) && $p->is_purchasable() && $p->is_in_stock() && WC()->cart->add_to_cart( $id, 1 ) ) {
				++$added;
			}
		}
		if ( $added ) {
			/* translators: %d: number of products */
			wc_add_notice( sprintf( _n( '%d product added to your cart.', '%d products added to your cart.', $added, 'rasta-core' ), $added ) );
			wp_safe_redirect( wc_get_cart_url() );
			exit;
		}
	},
	20
);
