<?php
/**
 * Template tags: page title bar, breadcrumbs, social links, share buttons, author box, related posts,
 * header counters. Rasta Core's [rasta_part] calls several of these by name.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Breadcrumb trail. WooCommerce's own trail on shop pages, a simple one elsewhere.
 */
function rasta_theme_breadcrumbs() {
	if ( function_exists( 'woocommerce_breadcrumb' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) ) {
		woocommerce_breadcrumb(
			array(
				'wrap_before' => '<nav class="rasta-breadcrumbs woocommerce-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'rasta' ) . '">',
				'delimiter'   => '<span class="rasta-breadcrumbs__sep" aria-hidden="true">' . esc_html( get_theme_mod( 'rasta_breadcrumbs_sep', '/' ) ) . '</span>',
			)
		);
		return;
	}
	if ( get_theme_mod( 'rasta_breadcrumbs_seo', 1 ) ) {
		if ( function_exists( 'yoast_breadcrumb' ) ) {
			yoast_breadcrumb( '<nav class="rasta-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'rasta' ) . '">', '</nav>' );
			return;
		}
		if ( function_exists( 'rank_math_the_breadcrumbs' ) ) {
			echo '<nav class="rasta-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'rasta' ) . '">';
			rank_math_the_breadcrumbs();
			echo '</nav>';
			return;
		}
		if ( function_exists( 'aioseo_breadcrumbs' ) ) {
			aioseo_breadcrumbs();
			return;
		}
		if ( function_exists( 'seopress_display_breadcrumbs' ) ) {
			seopress_display_breadcrumbs();
			return;
		}
	}
	$items = array( array( home_url( '/' ), __( 'Home', 'rasta' ) ) );
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( 'post' === $post->post_type ) {
			$cats = get_the_category( $post->ID );
			if ( $cats ) {
				$items[] = array( get_category_link( $cats[0] ), $cats[0]->name );
			}
		} elseif ( 'rasta_project' === $post->post_type ) {
			$items[] = array( get_post_type_archive_link( 'rasta_project' ), get_post_type_object( 'rasta_project' )->labels->name );
		}
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
			$items[] = array( get_permalink( $ancestor ), get_the_title( $ancestor ) );
		}
		$items[] = array( '', get_the_title( $post ) );
	} elseif ( is_search() ) {
		$items[] = array( '', __( 'Search', 'rasta' ) );
	} elseif ( is_404() ) {
		$items[] = array( '', __( 'Page not found', 'rasta' ) );
	} elseif ( is_home() ) {
		$items[] = array( '', single_post_title( '', false ) ? single_post_title( '', false ) : __( 'Blog', 'rasta' ) );
	} elseif ( is_archive() ) {
		$items[] = array( '', wp_strip_all_tags( get_the_archive_title() ) );
	}
	echo '<nav class="rasta-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'rasta' ) . '"><ol>';
	foreach ( $items as $i => $item ) {
		$last = count( $items ) - 1 === $i;
		echo '<li>' . ( $item[0] && ! $last ? '<a href="' . esc_url( $item[0] ) . '">' . esc_html( $item[1] ) . '</a>' : '<span' . ( $last ? ' aria-current="page"' : '' ) . '>' . esc_html( $item[1] ) . '</span>' ) . ( $last ? '' : '<span class="rasta-breadcrumbs__sep" aria-hidden="true">' . esc_html( get_theme_mod( 'rasta_breadcrumbs_sep', '/' ) ) . '</span>' ) . '</li>';
	}
	echo '</ol></nav>';
}

/**
 * Title of the current view for the page title bar.
 */
function rasta_theme_view_title() {
	if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
		return woocommerce_page_title( false );
	}
	if ( is_search() ) {
		/* translators: %s: search query */
		return sprintf( __( 'Search results for “%s”', 'rasta' ), get_search_query() );
	}
	if ( is_home() ) {
		return is_front_page() ? __( 'Blog', 'rasta' ) : single_post_title( '', false );
	}
	if ( is_post_type_archive() ) {
		return post_type_archive_title( '', false );
	}
	if ( is_archive() ) {
		return wp_strip_all_tags( get_the_archive_title() );
	}
	if ( is_404() ) {
		return __( 'Page not found', 'rasta' );
	}
	return single_post_title( '', false );
}

/**
 * Page title bar with breadcrumbs. $show_title = false keeps only the breadcrumbs (single posts/products
 * print their own title next to the content).
 */
function rasta_theme_page_title( $show_title = true ) {
	$title  = $show_title && rasta_theme_mod( 'page_title' ) && 'disabled' !== get_theme_mod( 'rasta_title_design', 'default' );
	$crumbs = rasta_theme_mod( 'breadcrumbs' ) && ! is_front_page() && ! ( is_singular( 'product' ) && ! get_theme_mod( 'rasta_product_breadcrumbs', 1 ) );
	if ( ! $title && ! $crumbs ) {
		return;
	}
	$classes = array( 'rasta-page-title', 'rasta-page-title--' . rasta_theme_mod( 'title_align' ), 'rasta-page-title--' . rasta_theme_mod( 'title_size' ) );
	if ( ! $title ) {
		$classes[] = 'rasta-page-title--crumbs';
	}
	if ( rasta_theme_mod( 'title_dark' ) ) {
		$classes[] = 'rasta-page-title--dark';
	}
	$classes = array_unique( (array) apply_filters( 'rasta_page_title_classes', $classes ) );
	$tag     = get_theme_mod( 'rasta_title_tag', 'h1' );
	$tag     = in_array( $tag, array( 'h1', 'h2', 'h3', 'div', 'span' ), true ) ? $tag : 'h1';
	echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"><div class="rasta-container">';
	if ( $title ) {
		echo '<' . $tag . ' class="rasta-page-title__heading">' . esc_html( rasta_theme_view_title() ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $tag is whitelisted.
		if ( is_archive() && get_the_archive_description() && ! ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) ) {
			echo '<div class="rasta-page-title__desc">' . wp_kses_post( get_the_archive_description() ) . '</div>';
		}
	}
	if ( $crumbs ) {
		rasta_theme_breadcrumbs();
	}
	echo '</div></div>';
}

/**
 * Social profile links from Customizer → Social profiles.
 */
function rasta_theme_social() {
	$out = '';
	foreach ( rasta_theme_social_networks() as $key => $label ) {
		$url = rasta_theme_mod( 'social_' . $key );
		if ( $url ) {
			$out .= '<a class="rasta-social__link rasta-social__link--' . esc_attr( $key ) . '" href="' . esc_url( $url ) . '" target="_blank" rel="noopener me" aria-label="' . esc_attr( $label ) . '">' . rasta_theme_social_icon( $key ) . '</a>';
		}
	}
	return $out ? '<div class="rasta-social">' . $out . '</div>' : '';
}

/**
 * Compact monogram badges instead of brand logos (no third-party artwork bundled).
 */
function rasta_theme_social_icon( $key ) {
	$short = array(
		'instagram' => 'IG',
		'telegram'  => 'TG',
		'whatsapp'  => 'WA',
		'x'         => 'X',
		'facebook'  => 'FB',
		'youtube'   => 'YT',
		'linkedin'  => 'in',
		'aparat'    => 'AP',
		'copy'      => '🔗',
	);
	return '<span aria-hidden="true">' . esc_html( isset( $short[ $key ] ) ? $short[ $key ] : '•' ) . '</span>';
}

/**
 * Share buttons for the current post/product (plain links, no tracking scripts).
 */
function rasta_theme_share() {
	$url   = rawurlencode( get_permalink() );
	$title = rawurlencode( get_the_title() );
	$links = array(
		'telegram' => array( 'Telegram', 'https://t.me/share/url?url=' . $url . '&text=' . $title ),
		'whatsapp' => array( 'WhatsApp', 'https://wa.me/?text=' . $title . '%20' . $url ),
		'x'        => array( 'X', 'https://x.com/intent/post?url=' . $url . '&text=' . $title ),
		'facebook' => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $url ),
		'linkedin' => array( 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url ),
	);
	$out = '<div class="rasta-share"><span class="rasta-share__label">' . esc_html__( 'Share:', 'rasta' ) . '</span>';
	foreach ( $links as $key => $l ) {
		/* translators: %s: network name */
		$out .= '<a class="rasta-social__link rasta-social__link--' . esc_attr( $key ) . '" href="' . esc_url( $l[1] ) . '" target="_blank" rel="noopener nofollow" aria-label="' . esc_attr( sprintf( __( 'Share on %s', 'rasta' ), $l[0] ) ) . '">' . rasta_theme_social_icon( $key ) . '</a>';
	}
	$out .= '<button type="button" class="rasta-social__link" data-rasta-copy="' . esc_url( get_permalink() ) . '" aria-label="' . esc_attr__( 'Copy link', 'rasta' ) . '" data-done="' . esc_attr__( 'Link copied', 'rasta' ) . '">' . rasta_theme_social_icon( 'copy' ) . '</button>';
	return $out . '</div>';
}

function rasta_theme_author_box() {
	$id = (int) get_the_author_meta( 'ID' );
	if ( ! $id ) {
		return '';
	}
	$name = get_the_author_meta( 'display_name', $id );
	$bio  = get_the_author_meta( 'description', $id );
	return '<aside class="rasta-author">' . get_avatar( $id, 72 ) . '<div><strong class="rasta-author__name">' . esc_html( $name ) . '</strong>'
		. ( $bio ? '<p>' . esc_html( $bio ) . '</p>' : '' )
		/* translators: %s: author name */
		. '<a href="' . esc_url( get_author_posts_url( $id ) ) . '">' . esc_html( sprintf( __( 'All posts by %s', 'rasta' ), $name ) ) . '</a></div></aside>';
}

/**
 * Up to 3 posts sharing a category with the current one.
 */
function rasta_theme_related_posts() {
	$cats = wp_get_post_categories( get_the_ID() );
	if ( ! $cats ) {
		return '';
	}
	$posts = get_posts(
		array(
			'category__in'        => $cats,
			'post__not_in'        => array( get_the_ID() ),
			'numberposts'         => 3,
			'ignore_sticky_posts' => true,
		)
	);
	if ( ! $posts ) {
		return '';
	}
	$out = '<section class="rasta-related-posts"><h2>' . esc_html__( 'Related posts', 'rasta' ) . '</h2><div class="rasta-posts rasta-posts--grid" style="--rasta-cols:3">';
	foreach ( $posts as $p ) {
		$out .= rasta_theme_post_card( $p );
	}
	return $out . '</div></section>';
}

/**
 * Post card used by the blog, archives and related posts.
 */
function rasta_theme_post_card( $post = null ) {
	$post  = get_post( $post );
	$on    = function ( $el ) {
		return (bool) get_theme_mod( 'rasta_blog_el_' . $el, 1 );
	};
	$size  = (string) get_theme_mod( 'rasta_blog_image_size', 'medium_large' );
	$date  = function_exists( 'rasta_display_date' ) ? rasta_display_date( get_post_time( 'U', true, $post ) ) : get_the_date( '', $post );
	$badge = $on( 'date' ) ? '<span class="rasta-post-card__date">' . esc_html( $date ) . '</span>' : '';
	$thumb = has_post_thumbnail( $post ) ? '<a href="' . esc_url( get_permalink( $post ) ) . '" class="rasta-post-card__thumb" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail( $post, $size ? $size : 'medium_large', array( 'loading' => 'lazy' ) ) . $badge . '</a>' : '';
	$meta  = '';
	if ( rasta_theme_mod( 'post_meta' ) ) {
		$meta = '<span class="entry-meta"><time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( $date ) . '</time> · ' . esc_html( get_the_author_meta( 'display_name', $post->post_author ) ) . '</span>';
	}
	$cats = '';
	if ( $on( 'cats' ) && 'post' === $post->post_type ) {
		$list = get_the_category_list( ', ', '', $post->ID );
		$cats = $list ? '<span class="rasta-post-card__cats">' . wp_kses_post( $list ) . '</span>' : '';
	}
	$title = $on( 'title' ) ? '<h2 class="rasta-post-card__title"><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h2>' : '';
	$text  = '';
	if ( $on( 'text' ) ) {
		$text = 'full' === get_theme_mod( 'rasta_blog_content', 'excerpt' ) && ! is_singular()
			? '<div class="rasta-post-card__excerpt">' . apply_filters( 'the_content', get_the_content( null, false, $post ) ) . '</div>' // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- core filter.
			: '<div class="rasta-post-card__excerpt">' . esc_html( get_the_excerpt( $post ) ) . '</div>';
	}
	$more = $on( 'more' ) ? '<a class="rasta-post-card__more" href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html__( 'Read more', 'rasta' ) . '</a>' : '';
	return '<article class="' . esc_attr( implode( ' ', get_post_class( 'rasta-post-card', $post ) ) ) . '">' . $thumb . '<div class="rasta-post-card__body">' . $cats . $title . $meta . $text . $more . '</div></article>';
}

/**
 * Header icon link with a live counter (wishlist / compare from Rasta Core).
 */
function rasta_theme_counter_link( $kind ) {
	$map = array(
		'wishlist' => array( 'rasta_wishlist_url', 'rasta_wishlist_count', 'heart', __( 'Wishlist', 'rasta' ) ),
		'compare'  => array( 'rasta_compare_url', 'rasta_compare_count', 'compare', __( 'Compare', 'rasta' ) ),
	);
	if ( ! isset( $map[ $kind ] ) || ! function_exists( $map[ $kind ][0] ) ) {
		return '';
	}
	list( $url_fn, $count_fn, $icon, $label ) = $map[ $kind ];
	$n = (int) call_user_func( $count_fn );
	return '<a class="rasta-action rasta-action--' . esc_attr( $kind ) . '" href="' . esc_url( call_user_func( $url_fn ) ) . '" aria-label="' . esc_attr( $label ) . '">' . rasta_theme_icon( $icon ) . '<span class="rasta-count" data-rasta-count="' . esc_attr( $kind ) . '"' . ( $n ? '' : ' hidden' ) . '>' . esc_html( $n ) . '</span></a>';
}

add_filter(
	'excerpt_length',
	function () {
		return 'letters' === get_theme_mod( 'rasta_excerpt_unit', 'words' ) ? 500 : max( 5, (int) rasta_theme_mod( 'excerpt_length' ) );
	},
	20
);
add_filter(
	'get_the_excerpt',
	function ( $text ) {
		if ( 'letters' !== get_theme_mod( 'rasta_excerpt_unit', 'words' ) ) {
			return $text;
		}
		$len  = max( 20, (int) rasta_theme_mod( 'excerpt_length' ) );
		$text = wp_strip_all_tags( $text );
		return mb_strlen( $text ) > $len ? rtrim( mb_substr( $text, 0, $len ) ) . '…' : $text;
	},
	20
);
