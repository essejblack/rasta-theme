<?php
/**
 * Portfolio archive and project categories (projects come from the Rasta Core portfolio module).
 */

defined( 'ABSPATH' ) || exit;
get_header();
rasta_theme_page_title();
?>
<?php $rasta_side = rasta_context_sidebar( 'portfolio' ); ?>
<div class="rasta-container rasta-layout<?php echo $rasta_side ? ' rasta-layout--sidebar rasta-layout--sidebar-' . esc_attr( $rasta_side ) : ''; ?>">
	<div class="rasta-content">
	<?php
	if ( have_posts() && function_exists( 'rasta_projects_grid' ) ) {
		if ( rasta_opt( 'portfolio_filter', 1 ) && ! is_tax() ) {
			echo rasta_project_filter(); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo rasta_projects_grid( $GLOBALS['wp_query']->posts, rasta_opt( 'portfolio_columns', 3 ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		rasta_load_more_button( 'portfolio' );
		the_posts_pagination();
	} else {
		echo '<p class="rasta-empty">' . esc_html__( 'Nothing found.', 'rasta' ) . '</p>';
	}
	?>
	</div>
	<?php if ( $rasta_side ) : ?>
		<aside class="rasta-sidebar"><?php dynamic_sidebar( 'sidebar-1' ); ?></aside>
	<?php endif; ?>
</div>
<?php
get_footer();
