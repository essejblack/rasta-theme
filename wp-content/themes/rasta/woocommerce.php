<?php
/**
 * WooCommerce shop, archives and single product.
 */

defined( 'ABSPATH' ) || exit;
get_header();
rasta_theme_page_title( ! is_product() );

$rasta_side = rasta_theme_mod( 'shop_sidebar' );
$rasta_side = ! is_product() && 'drawer' !== $rasta_side && is_active_sidebar( 'shop' ) ? $rasta_side : '';
if ( is_product() ) {
	$rasta_side = get_theme_mod( 'rasta_product_sidebar', 'none' );
	$rasta_side = in_array( $rasta_side, array( 'start', 'end' ), true ) && is_active_sidebar( 'shop' ) ? $rasta_side : '';
}
?>
<div class="rasta-container rasta-woo<?php echo $rasta_side ? ' rasta-layout--sidebar rasta-layout--sidebar-' . esc_attr( $rasta_side ) : ''; ?>">
	<div class="rasta-content"><?php woocommerce_content(); ?></div>
	<?php if ( $rasta_side ) : ?>
		<aside class="rasta-sidebar" aria-label="<?php esc_attr_e( 'Filters', 'rasta' ); ?>"><?php dynamic_sidebar( 'shop' ); ?></aside>
	<?php endif; ?>
</div>
<?php
get_footer();
