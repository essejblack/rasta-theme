<?php
/**
 * Site footer. A Rasta Core "footer" layout (Customizer or display conditions) replaces the built-in footer.
 */

defined( 'ABSPATH' ) || exit;
?>
</main>

<?php
$rasta_prefooter = absint( rasta_theme_mod( 'prefooter' ) );
if ( 'text' === get_theme_mod( 'rasta_prefooter_type', 'block' ) && '' !== trim( (string) get_theme_mod( 'rasta_prefooter_text', '' ) ) ) {
	echo '<div class="rasta-prefooter"><div class="rasta-container">' . wp_kses_post( do_shortcode( get_theme_mod( 'rasta_prefooter_text' ) ) ) . '</div></div>';
} elseif ( $rasta_prefooter && function_exists( 'rasta_layout_html' ) ) {
	echo '<div class="rasta-prefooter">' . rasta_layout_html( $rasta_prefooter ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered layout.
}
?>

<?php if ( ! rasta_theme_layout( 'footer' ) && get_theme_mod( 'rasta_footer', 1 ) ) : ?>
	<footer class="rasta-footer rasta-footer--<?php echo esc_attr( sanitize_html_class( get_theme_mod( 'rasta_footer_scheme', 'light' ) ) ); ?><?php echo get_theme_mod( 'rasta_footer_collapse', 1 ) ? ' rasta-footer--collapse' : ''; ?>">
		<?php
		$rasta_cols   = max( 1, min( 4, absint( rasta_theme_mod( 'footer_columns' ) ) ) );
		$rasta_active = false;
		for ( $rasta_i = 1; $rasta_i <= $rasta_cols; $rasta_i++ ) {
			$rasta_active = $rasta_active || is_active_sidebar( 'footer-' . $rasta_i );
		}
		?>
		<?php $rasta_fblock = 'block' === get_theme_mod( 'rasta_footer_type', 'widgets' ) ? absint( get_theme_mod( 'rasta_footer_block', 0 ) ) : 0; ?>
		<?php if ( $rasta_fblock && function_exists( 'rasta_layout_html' ) ) : ?>
			<div class="rasta-container rasta-footer__block"><?php echo rasta_layout_html( $rasta_fblock ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered layout. ?></div>
		<?php elseif ( $rasta_active ) : ?>
			<div class="rasta-container rasta-footer__widgets" style="--rasta-footer-cols:<?php echo esc_attr( $rasta_cols ); ?>">
				<?php for ( $rasta_i = 1; $rasta_i <= $rasta_cols; $rasta_i++ ) : ?>
					<div><?php dynamic_sidebar( 'footer-' . $rasta_i ); ?></div>
				<?php endfor; ?>
			</div>
		<?php endif; ?>
		<?php if ( get_theme_mod( 'rasta_copyrights', 1 ) ) : ?>
		<div class="rasta-container rasta-footer__bottom rasta-footer__bottom--<?php echo esc_attr( sanitize_html_class( get_theme_mod( 'rasta_copyrights_layout', 'two' ) ) ); ?>">
			<div>
				<?php
				$rasta_copy = get_theme_mod( 'rasta_footer_text' );
				if ( $rasta_copy ) {
					echo wp_kses_post( do_shortcode( $rasta_copy ) );
				} else {
					/* translators: 1: year, 2: site name */
					printf( esc_html__( '© %1$s %2$s. All rights reserved.', 'rasta' ), esc_html( wp_date( 'Y' ) ), esc_html( get_bloginfo( 'name' ) ) );
				}
				?>
			</div>
			<?php
			$rasta_copy2 = (string) get_theme_mod( 'rasta_footer_text2', '' );
			if ( '' !== trim( $rasta_copy2 ) ) {
				echo '<div class="rasta-footer__text2">' . wp_kses_post( do_shortcode( $rasta_copy2 ) ) . '</div>';
			}
			echo rasta_theme_social(); // phpcs:ignore WordPress.Security.EscapeOutput
			wp_nav_menu(
				array(
					'theme_location' => 'footer',
					'container'      => false,
					'menu_class'     => 'rasta-footer-menu',
					'fallback_cb'    => false,
					'depth'          => 1,
				)
			);
			?>
		</div>
		<?php endif; ?>
	</footer>
<?php endif; ?>
</div><!-- .rasta-site -->

<?php if ( get_theme_mod( 'rasta_mobile_nav', true ) ) : ?>
	<nav class="rasta-bottom-nav<?php echo get_theme_mod( 'rasta_mobile_nav_labels', 1 ) ? '' : ' rasta-bottom-nav--icons'; ?>" aria-label="<?php esc_attr_e( 'Quick navigation', 'rasta' ); ?>">
		<?php echo rasta_mobile_nav_links(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
	</nav>
<?php endif; ?>

<?php if ( rasta_theme_mod( 'back_to_top' ) ) : ?>
	<a href="#content" class="rasta-to-top" hidden aria-label="<?php esc_attr_e( 'Back to top', 'rasta' ); ?>"><?php echo rasta_theme_icon( 'up' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
<?php endif; ?>

<div class="rasta-backdrop" hidden></div>
<?php wp_footer(); ?>
</body>
</html>
