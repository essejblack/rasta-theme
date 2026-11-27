<?php
/**
 * Single portfolio project.
 */

defined( 'ABSPATH' ) || exit;
get_header();
rasta_theme_page_title( false );

while ( have_posts() ) :
	the_post();
	?>
	<?php $rasta_side = rasta_context_sidebar( 'project' ); ?>
	<div class="rasta-container rasta-layout<?php echo $rasta_side ? ' rasta-layout--sidebar rasta-layout--sidebar-' . esc_attr( $rasta_side ) : ''; ?>">
		<div class="rasta-content">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'rasta-project-single' ); ?>>
			<?php if ( get_theme_mod( 'rasta_project_title', 1 ) ) : ?>
				<header class="rasta-page-head"><?php the_title( '<h1>', '</h1>' ); ?></header>
			<?php endif; ?>
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="rasta-featured"><?php the_post_thumbnail( 'full' ); ?></figure>
			<?php endif; ?>
			<?php
			if ( function_exists( 'rasta_project_details_html' ) ) {
				echo rasta_project_details_html( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
			<div class="entry-content"><?php the_content(); ?></div>
			<?php echo rasta_theme_share(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</article>
		<?php
		if ( get_theme_mod( 'rasta_project_nav', 1 ) ) {
			the_post_navigation();
		}
		if ( function_exists( 'rasta_related_projects' ) && rasta_opt( 'portfolio_related', 1 ) ) {
			echo rasta_related_projects( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		?>
		</div>
		<?php if ( $rasta_side ) : ?>
			<aside class="rasta-sidebar"><?php dynamic_sidebar( 'sidebar-1' ); ?></aside>
		<?php endif; ?>
	</div>
	<?php
endwhile;

get_footer();
