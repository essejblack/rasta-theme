<?php
/**
 * Portfolio: "Projects" post type with categories and client/year/link details.
 * Archive at /portfolio/, shortcode [rasta_portfolio limit="9" columns="3" category="" filter="1"].
 * The theme provides archive-rasta_project.php and single-rasta_project.php.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'rasta_project',
			array(
				'labels'       => array(
					'name'          => __( 'Projects', 'rasta-core' ),
					'singular_name' => __( 'Project', 'rasta-core' ),
					'add_new_item'  => __( 'Add project', 'rasta-core' ),
					'menu_name'     => __( 'Portfolio', 'rasta-core' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'menu_icon'    => 'dashicons-portfolio',
				'has_archive'  => 'portfolio',
				'rewrite'      => array( 'slug' => 'project' ),
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'elementor', 'page-attributes' ),
			)
		);
		register_taxonomy(
			'rasta_project_cat',
			'rasta_project',
			array(
				'labels'            => array(
					'name'          => __( 'Project categories', 'rasta-core' ),
					'singular_name' => __( 'Project category', 'rasta-core' ),
				),
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'project-category' ),
			)
		);
	}
);

foreach ( array( 'option_elementor_cpt_support', 'default_option_elementor_cpt_support' ) as $rasta_hook ) {
	add_filter(
		$rasta_hook,
		function ( $types ) {
			$types   = is_array( $types ) ? $types : array( 'page', 'post' );
			$types[] = 'rasta_project';
			return array_unique( $types );
		}
	);
}

add_filter(
	'rasta_settings_fields',
	function ( $tabs ) {
		$tabs['portfolio'] = array(
			__( 'Portfolio', 'rasta-core' ),
			array(
				'portfolio_columns' => array(
					__( 'Archive columns', 'rasta-core' ),
					'select',
					'3',
					array(
						'2' => '2',
						'3' => '3',
						'4' => '4',
					),
				),
				'portfolio_filter'  => array( __( 'Category filter above the archive', 'rasta-core' ), 'checkbox', 1 ),
				'portfolio_related' => array( __( 'Related projects on project pages', 'rasta-core' ), 'checkbox', 1 ),
			),
		);
		return $tabs;
	}
);

function rasta_project_details( $post_id ) {
	return wp_parse_args(
		(array) get_post_meta( $post_id, '_rasta_project', true ),
		array(
			'client' => '',
			'year'   => '',
			'url'    => '',
		)
	);
}

/**
 * Client / year / link list shown on project pages.
 */
function rasta_project_details_html( $post_id ) {
	$d    = rasta_project_details( $post_id );
	$rows = array(
		__( 'Client', 'rasta-core' ) => esc_html( $d['client'] ),
		__( 'Year', 'rasta-core' )   => esc_html( $d['year'] ),
		__( 'Category', 'rasta-core' ) => wp_kses_post( (string) get_the_term_list( $post_id, 'rasta_project_cat', '', ', ' ) ),
		__( 'Link', 'rasta-core' )   => $d['url'] ? '<a href="' . esc_url( $d['url'] ) . '" target="_blank" rel="noopener">' . esc_html( wp_parse_url( $d['url'], PHP_URL_HOST ) ) . '</a>' : '',
	);
	$out = '';
	foreach ( array_filter( $rows ) as $label => $value ) {
		$out .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . $value . '</dd></div>';
	}
	return $out ? '<dl class="rasta-project-details">' . $out . '</dl>' : '';
}

add_action(
	'add_meta_boxes_rasta_project',
	function () {
		add_meta_box(
			'rasta-project',
			__( 'Project details', 'rasta-core' ),
			function ( $post ) {
				$d = rasta_project_details( $post->ID );
				wp_nonce_field( 'rasta_project', 'rasta_project_nonce' );
				echo '<p><label>' . esc_html__( 'Client', 'rasta-core' ) . '<br><input class="widefat" name="rasta_project[client]" value="' . esc_attr( $d['client'] ) . '"></label></p>';
				echo '<p><label>' . esc_html__( 'Year', 'rasta-core' ) . '<br><input class="widefat" name="rasta_project[year]" value="' . esc_attr( $d['year'] ) . '"></label></p>';
				echo '<p><label>' . esc_html__( 'Project link', 'rasta-core' ) . '<br><input class="widefat" type="url" dir="ltr" name="rasta_project[url]" value="' . esc_attr( $d['url'] ) . '"></label></p>';
			},
			'rasta_project',
			'side'
		);
	}
);

add_action(
	'save_post_rasta_project',
	function ( $post_id ) {
		if ( ! isset( $_POST['rasta_project_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rasta_project_nonce'] ), 'rasta_project' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = isset( $_POST['rasta_project'] ) ? (array) wp_unslash( $_POST['rasta_project'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		update_post_meta(
			$post_id,
			'_rasta_project',
			array(
				'client' => sanitize_text_field( isset( $in['client'] ) ? $in['client'] : '' ),
				'year'   => sanitize_text_field( isset( $in['year'] ) ? $in['year'] : '' ),
				'url'    => esc_url_raw( isset( $in['url'] ) ? $in['url'] : '' ),
			)
		);
	}
);

/**
 * Project card used by the archive, related projects and the shortcode.
 */
function rasta_project_card( $post ) {
	$terms = wp_get_post_terms( $post->ID, 'rasta_project_cat' );
	$terms = is_wp_error( $terms ) ? array() : $terms;
	$out   = '<article class="rasta-project" data-cats="' . esc_attr( implode( ' ', wp_list_pluck( $terms, 'slug' ) ) ) . '"><a href="' . esc_url( get_permalink( $post ) ) . '">';
	$out  .= has_post_thumbnail( $post ) ? get_the_post_thumbnail( $post, (string) get_theme_mod( 'rasta_portfolio_image_size', 'medium_large' ), array( 'loading' => 'lazy' ) ) : '<span class="rasta-project__ph"></span>';
	$out  .= '<span class="rasta-project__body"><span class="rasta-project__title">' . esc_html( get_the_title( $post ) ) . '</span>';
	if ( $terms ) {
		$out .= '<span class="rasta-project__cats">' . esc_html( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) . '</span>';
	}
	return $out . '</span></a></article>';
}

/**
 * Category filter buttons (filtering happens client-side on data-cats).
 */
function rasta_project_filter() {
	$terms = get_terms( array( 'taxonomy' => 'rasta_project_cat' ) );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	if ( 'links' === get_theme_mod( 'rasta_portfolio_filters_type', 'masonry' ) ) {
		$out = '<nav class="rasta-filter rasta-filter--links"><a class="is-active" href="' . esc_url( get_post_type_archive_link( 'rasta_project' ) ) . '">' . esc_html__( 'All', 'rasta-core' ) . '</a>';
		foreach ( $terms as $t ) {
			$out .= '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>';
		}
		return $out . '</nav>';
	}
	$out = '<div class="rasta-filter" data-rasta-filter><button type="button" class="is-active" data-filter="">' . esc_html__( 'All', 'rasta-core' ) . '</button>';
	foreach ( $terms as $t ) {
		$out .= '<button type="button" data-filter="' . esc_attr( $t->slug ) . '">' . esc_html( $t->name ) . '</button>';
	}
	return $out . '</div>';
}

function rasta_projects_grid( $posts, $columns ) {
	$out = '<div class="rasta-projects" style="--rasta-cols:' . esc_attr( max( 1, min( 4, absint( $columns ) ) ) ) . '">';
	foreach ( $posts as $p ) {
		$out .= rasta_project_card( $p );
	}
	return $out . '</div>';
}

function rasta_portfolio_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'limit'    => 9,
			'columns'  => rasta_opt( 'portfolio_columns', 3 ),
			'category' => '',
			'filter'   => 1,
		),
		$atts
	);
	$args = array(
		'post_type'   => 'rasta_project',
		'numberposts' => absint( $atts['limit'] ),
		'orderby'     => array(
			'menu_order' => 'ASC',
			'date'       => 'DESC',
		),
	);
	if ( $atts['category'] ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'rasta_project_cat', 'field' => 'slug', 'terms' => array_map( 'sanitize_title', explode( ',', $atts['category'] ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$posts = get_posts( $args );
	if ( ! $posts ) {
		return '';
	}
	return ( ( $atts['filter'] && ! $atts['category'] ) ? rasta_project_filter() : '' ) . rasta_projects_grid( $posts, $atts['columns'] );
}
add_shortcode( 'rasta_portfolio', 'rasta_portfolio_shortcode' );

function rasta_related_projects( $post_id, $limit = 3 ) {
	$cats = wp_get_post_terms( $post_id, 'rasta_project_cat', array( 'fields' => 'ids' ) );
	$args = array(
		'post_type'    => 'rasta_project',
		'numberposts'  => $limit,
		'post__not_in' => array( $post_id ),
	);
	if ( $cats && ! is_wp_error( $cats ) ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'rasta_project_cat', 'terms' => $cats ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$posts = get_posts( $args );
	return $posts ? '<section class="rasta-related"><h2>' . esc_html__( 'Related projects', 'rasta-core' ) . '</h2>' . rasta_projects_grid( $posts, 3 ) . '</section>' : '';
}
