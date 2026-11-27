<?php
/**
 * Blog, archives and search results.
 */

defined( 'ABSPATH' ) || exit;
get_header();
rasta_theme_page_title();

$rasta_side = rasta_theme_mod( 'blog_sidebar' );
$rasta_side = 'none' !== $rasta_side && is_active_sidebar( 'sidebar-1' ) ? $rasta_side : '';
?>
<div class="rasta-container rasta-layout<?php echo $rasta_side ? ' rasta-layout--sidebar rasta-layout--sidebar-' . esc_attr( $rasta_side ) : ''; ?>">
	<div class="rasta-content">
		<?php if ( have_posts() ) : ?>
			<div class="rasta-posts rasta-posts--<?php echo esc_attr( rasta_theme_mod( 'blog_layout' ) ); ?>">
				<?php
				while ( have_posts() ) :
					the_post();
					echo rasta_theme_post_card(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
				endwhile;
				?>
			</div>
			<?php
			rasta_load_more_button( 'blog' );
			the_posts_pagination(
				array(
					'prev_text' => __( 'Previous', 'rasta' ),
					'next_text' => __( 'Next', 'rasta' ),
				)
			);
			?>
		<?php else : ?>
			<p class="rasta-empty"><?php esc_html_e( 'Nothing found.', 'rasta' ); ?></p>
			<?php rasta_theme_search_form(); ?>
		<?php endif; ?>
	</div>
	<?php if ( $rasta_side ) : ?>
		<aside class="rasta-sidebar"><?php dynamic_sidebar( 'sidebar-1' ); ?></aside>
	<?php endif; ?>
</div>
<?php
get_footer();
