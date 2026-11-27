<?php
/**
 * Single post.
 */

defined( 'ABSPATH' ) || exit;
get_header();
rasta_theme_page_title( false );

while ( have_posts() ) :
	the_post();
	?>
	<?php
	$rasta_side  = rasta_context_sidebar( 'post', 'end' );
	$rasta_large = 'large' === get_theme_mod( 'rasta_post_design', 'default' ) && has_post_thumbnail();
	if ( $rasta_large ) :
		?>
		<div class="rasta-post-hero"><?php the_post_thumbnail( 'full' ); ?><div class="rasta-container"><?php the_title( '<h1>', '</h1>' ); ?>
			<?php
			if ( rasta_theme_mod( 'post_meta' ) ) {
				rasta_theme_posted_on();
			}
			?>
		</div></div>
	<?php endif; ?>
	<div class="rasta-container <?php echo $rasta_side ? 'rasta-layout rasta-layout--sidebar rasta-layout--sidebar-' . esc_attr( $rasta_side ) : 'rasta-narrow'; ?>">
		<?php echo $rasta_side ? '<div class="rasta-content">' : ''; ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<?php if ( ! $rasta_large ) : ?>
			<header class="rasta-page-head">
				<?php the_title( '<h1>', '</h1>' ); ?>
				<?php
				if ( rasta_theme_mod( 'post_meta' ) ) {
					rasta_theme_posted_on();
				}
				?>
			</header>
			<?php endif; ?>
			<?php if ( ! $rasta_large && has_post_thumbnail() ) : ?>
				<figure class="rasta-featured"><?php the_post_thumbnail( 'large' ); ?></figure>
			<?php endif; ?>
			<div class="entry-content"><?php the_content(); ?></div>
			<?php wp_link_pages(); ?>
			<footer class="rasta-post-foot">
				<?php
				the_tags( '<div class="rasta-tags">', ' ', '</div>' );
				if ( rasta_theme_mod( 'post_share' ) ) {
					echo rasta_theme_share(); // phpcs:ignore WordPress.Security.EscapeOutput
				}
				?>
			</footer>
		</article>
		<?php
		if ( rasta_theme_mod( 'author_box' ) ) {
			echo rasta_theme_author_box(); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( get_theme_mod( 'rasta_post_nav', 1 ) ) {
			the_post_navigation();
		}
		if ( rasta_theme_mod( 'related_posts' ) ) {
			echo rasta_theme_related_posts(); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
		<?php if ( $rasta_side ) : ?>
			</div>
			<aside class="rasta-sidebar"><?php dynamic_sidebar( 'sidebar-1' ); ?></aside>
		<?php endif; ?>
	</div>
	<?php
endwhile;

get_footer();
