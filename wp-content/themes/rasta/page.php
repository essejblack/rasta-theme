<?php
/**
 * Pages. Elementor-built pages render full width without the theme's title bar.
 */

defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$rasta_elementor = get_post_meta( get_the_ID(), '_elementor_edit_mode', true ) && did_action( 'elementor/loaded' );
	if ( $rasta_elementor ) {
		the_content();
		continue;
	}
	if ( ! is_front_page() ) {
		rasta_theme_page_title();
	}
	?>
	<div class="rasta-container rasta-narrow">
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<?php if ( ! is_front_page() && ! rasta_theme_mod( 'page_title' ) ) : ?>
				<header class="rasta-page-head"><?php the_title( '<h1>', '</h1>' ); ?></header>
			<?php endif; ?>
			<div class="entry-content"><?php the_content(); ?></div>
			<?php wp_link_pages(); ?>
		</article>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
	</div>
	<?php
endwhile;

get_footer();
