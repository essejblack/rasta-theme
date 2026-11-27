<?php
/**
 * Not found.
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="rasta-container rasta-narrow rasta-404">
	<p class="rasta-404__code">404</p>
	<h1><?php esc_html_e( 'This page could not be found.', 'rasta' ); ?></h1>
	<p><?php esc_html_e( 'Try searching, or go back to the home page.', 'rasta' ); ?></p>
	<?php rasta_theme_search_form(); ?>
	<p><a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'rasta' ); ?></a></p>
</div>
<?php
get_footer();
