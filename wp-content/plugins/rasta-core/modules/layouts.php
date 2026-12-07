<?php
/**
 * Layouts builder & HTML blocks. A layout is a `rasta_layout` post designed with Elementor or the block editor.
 *
 * - Type (meta `_rasta_layout_type`): header, footer, HTML block, or a template that replaces a part of the site
 *   (single product, products archive, product card, cart, empty cart, checkout, thank-you, my account, login,
 *   lost password, single post, blog archive, single project, portfolio archive).
 * - Conditions (meta `_rasta_layout_conditions` = [ { mode: include|exclude, rule, ids } ]) decide where it applies.
 *   A layout without conditions is never applied automatically (headers/footers can still be picked in the
 *   Customizer; blocks are inserted with [rasta_block id="…"], the mega menu or popups).
 * - Templates are assembled from parts: [rasta_part name="product_title"] or the "Template part" Elementor widget.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'rasta_layout',
			array(
				'labels'              => array(
					'name'          => __( 'Layouts', 'rasta-core' ),
					'singular_name' => __( 'Layout', 'rasta-core' ),
					'add_new_item'  => __( 'Add layout', 'rasta-core' ),
					'menu_name'     => __( 'Layouts & blocks', 'rasta-core' ),
				),
				// Publicly queryable only so Elementor's preview works; visitors are redirected away below.
				'public'              => true,
				'exclude_from_search' => true,
				'show_in_nav_menus'   => false,
				'show_in_menu'        => 'rasta',
				'show_in_rest'        => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'supports'            => array( 'title', 'editor', 'elementor' ),
			)
		);
		register_post_meta(
			'rasta_layout',
			'_rasta_layout_type',
			array(
				'type'          => 'string',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
);

// Let Elementor edit layouts without the user touching Elementor's settings.
foreach ( array( 'option_elementor_cpt_support', 'default_option_elementor_cpt_support' ) as $rasta_hook ) {
	add_filter(
		$rasta_hook,
		function ( $types ) {
			$types   = is_array( $types ) ? $types : array( 'page', 'post' );
			$types[] = 'rasta_layout';
			return array_unique( $types );
		}
	);
}

add_action(
	'template_redirect',
	function () {
		if ( is_singular( 'rasta_layout' ) && ! current_user_can( 'edit_posts' ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
	}
);

function rasta_layout_types() {
	$types = array(
		'header'    => __( 'Header', 'rasta-core' ),
		'footer'    => __( 'Footer', 'rasta-core' ),
		'block'     => __( 'HTML block', 'rasta-core' ),
		'post'      => __( 'Single post', 'rasta-core' ),
		'blog'      => __( 'Blog archive', 'rasta-core' ),
		'project'   => __( 'Single project', 'rasta-core' ),
		'portfolio' => __( 'Portfolio archive', 'rasta-core' ),
	);
	if ( class_exists( 'WooCommerce' ) ) {
		$types += array(
			'product'         => __( 'Single product', 'rasta-core' ),
			'product_archive' => __( 'Products archive', 'rasta-core' ),
			'product_loop'    => __( 'Product card (loop item)', 'rasta-core' ),
			'cart'            => __( 'Cart', 'rasta-core' ),
			'empty_cart'      => __( 'Empty cart', 'rasta-core' ),
			'checkout'        => __( 'Checkout', 'rasta-core' ),
			'thankyou'        => __( 'Thank-you page', 'rasta-core' ),
			'account'         => __( 'My account', 'rasta-core' ),
			'login'           => __( 'Login / register', 'rasta-core' ),
			'lost_password'   => __( 'Lost password', 'rasta-core' ),
		);
	}
	return $types;
}

function rasta_layout_rules() {
	return array(
		'all'          => __( 'Everywhere this type applies', 'rasta-core' ),
		'front'        => __( 'Front page', 'rasta-core' ),
		'page'         => __( 'Specific pages (IDs)', 'rasta-core' ),
		'post'         => __( 'Specific products/posts/projects (IDs)', 'rasta-core' ),
		'shop'         => __( 'Shop and product archives', 'rasta-core' ),
		'product_cat'  => __( 'Product categories (IDs or slugs)', 'rasta-core' ),
		'product_tag'  => __( 'Product tags (IDs or slugs)', 'rasta-core' ),
		'product_type' => __( 'Product types (simple, variable, grouped, external)', 'rasta-core' ),
		'blog'         => __( 'Blog and post archives', 'rasta-core' ),
		'category'     => __( 'Post categories (IDs or slugs)', 'rasta-core' ),
		'post_tag'     => __( 'Post tags (IDs or slugs)', 'rasta-core' ),
		'project_cat'  => __( 'Project categories (IDs or slugs)', 'rasta-core' ),
		'search'       => __( 'Search results', 'rasta-core' ),
		'logged_in'    => __( 'Logged-in visitors', 'rasta-core' ),
		'logged_out'   => __( 'Logged-out visitors', 'rasta-core' ),
	);
}

/* ---------- Condition matching ---------- */

function rasta_layout_ids( $raw ) {
	$out = array();
	foreach ( array_filter( array_map( 'trim', explode( ',', (string) $raw ) ) ) as $v ) {
		$out[] = is_numeric( $v ) ? (int) $v : sanitize_title( $v );
	}
	return $out;
}

/**
 * Does one rule match the current request? $object_id is the product/post in context (singular page or loop item).
 */
function rasta_layout_rule_matches( $rule, $ids, $object_id ) {
	$tax_rules = array(
		'product_cat' => 'product_cat',
		'product_tag' => 'product_tag',
		'category'    => 'category',
		'post_tag'    => 'post_tag',
		'project_cat' => 'rasta_project_cat',
	);
	switch ( $rule ) {
		case 'all':
			return true;
		case 'front':
			return is_front_page();
		case 'page':
			return $ids && is_page( $ids );
		case 'post':
			return $object_id && in_array( $object_id, $ids, true );
		case 'shop':
			return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
		case 'product_type':
			$p = $object_id && function_exists( 'wc_get_product' ) ? wc_get_product( $object_id ) : null;
			return $p && in_array( $p->get_type(), $ids, true );
		case 'blog':
			return is_home() || is_category() || is_tag() || is_author() || is_date();
		case 'search':
			return is_search();
		case 'logged_in':
			return is_user_logged_in();
		case 'logged_out':
			return ! is_user_logged_in();
	}
	if ( isset( $tax_rules[ $rule ] ) && $ids ) {
		$tax = $tax_rules[ $rule ];
		if ( $object_id ) {
			return has_term( $ids, $tax, $object_id );
		}
		if ( 'category' === $tax ) {
			return is_category( $ids );
		}
		return 'post_tag' === $tax ? is_tag( $ids ) : is_tax( $tax, $ids );
	}
	return false;
}

/**
 * Specificity score of a layout for the current request: 0 = does not apply.
 * Any matching exclude rule disqualifies; a rule with IDs beats a general rule, which beats "all".
 */
function rasta_layout_score( $conditions, $object_id ) {
	$score = 0;
	foreach ( (array) $conditions as $c ) {
		if ( ! is_array( $c ) || empty( $c['rule'] ) ) {
			continue;
		}
		$ids = rasta_layout_ids( isset( $c['ids'] ) ? $c['ids'] : '' );
		if ( ! rasta_layout_rule_matches( $c['rule'], $ids, $object_id ) ) {
			continue;
		}
		if ( isset( $c['mode'] ) && 'exclude' === $c['mode'] ) {
			return 0;
		}
		$score = max( $score, 'all' === $c['rule'] ? 1 : ( $ids ? 3 : 2 ) );
	}
	return $score;
}

/**
 * Best layout of a type for the current request (0 if none). Ties go to the most recently modified layout.
 */
function rasta_layout_for( $type, $object_id = null ) {
	static $by_type = array();
	if ( ! isset( $by_type[ $type ] ) ) {
		$by_type[ $type ] = get_posts(
			array(
				'post_type'   => 'rasta_layout',
				'numberposts' => 50,
				'orderby'     => 'modified',
				'order'       => 'DESC',
				'meta_key'    => '_rasta_layout_type', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $type, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}
	if ( null === $object_id ) {
		$object_id = is_singular() ? get_queried_object_id() : 0;
	}
	$best  = 0;
	$score = 0;
	foreach ( $by_type[ $type ] as $p ) {
		$s = rasta_layout_score( get_post_meta( $p->ID, '_rasta_layout_conditions', true ), (int) $object_id );
		if ( $s > $score ) {
			$best  = $p->ID;
			$score = $s;
		}
	}
	return (int) apply_filters( 'rasta_layout_for', $best, $type, $object_id );
}

/**
 * Layouts of a type: id => title. Used by the Customizer, mega menu, popups and maintenance page.
 */
function rasta_layouts( $type ) {
	$posts = get_posts(
		array(
			'post_type'   => 'rasta_layout',
			'numberposts' => 100,
			'meta_key'    => '_rasta_layout_type', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $type, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	/**
	 * Filters the layouts offered for a type (id => title), e.g. to add blocks kept in another post type.
	 */
	return apply_filters( 'rasta_layouts', wp_list_pluck( $posts, 'post_title', 'ID' ), $type );
}

/**
 * Post types whose posts can be rendered as a layout or block. Other modules may add theirs.
 */
function rasta_layout_post_types() {
	return (array) apply_filters( 'rasta_layout_post_types', array( 'rasta_layout' ) );
}

/**
 * Rendered HTML of a layout (Elementor if built with it, block content otherwise).
 * Depth-limited so a block that embeds itself cannot loop forever.
 */
function rasta_layout_html( $id ) {
	static $depth = 0;
	$post = get_post( $id );
	if ( ! $post || ! in_array( $post->post_type, rasta_layout_post_types(), true ) || 'publish' !== $post->post_status || $depth > 3 ) {
		return '';
	}
	++$depth;
	if ( did_action( 'elementor/loaded' ) && get_post_meta( $id, '_elementor_edit_mode', true ) ) {
		$html = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $id, true );
	} else {
		// Not `the_content`: on an Elementor page Elementor hooks it to print the current page instead.
		$html = do_blocks( $post->post_content );
		if ( ! has_blocks( $post->post_content ) ) {
			$html = wpautop( $html );
		}
		$html = do_shortcode( shortcode_unautop( wp_filter_content_tags( $html ) ) );
	}
	--$depth;
	/**
	 * Filters a rendered layout, e.g. to wrap the parts of a checkout layout in WooCommerce's form.
	 */
	return (string) apply_filters( 'rasta_layout_html', $html, $id );
}

foreach ( array( 'rasta_layout', 'rasta_block' ) as $rasta_tag ) {
	add_shortcode(
		$rasta_tag,
		function ( $atts ) {
			$atts = shortcode_atts( array( 'id' => 0 ), $atts );
			return rasta_layout_html( absint( $atts['id'] ) );
		}
	);
}

/* ---------- Applying template layouts ---------- */

/**
 * Template-level layout for this request: [ type, layout id ] or null.
 */
function rasta_layout_template() {
	$map = array();
	if ( function_exists( 'is_product' ) ) {
		$map['product']         = is_product();
		$map['product_archive'] = is_shop() || is_product_taxonomy();
	}
	$map['post']      = is_singular( 'post' );
	$map['blog']      = is_home() || is_category() || is_tag() || is_author() || is_date();
	$map['project']   = is_singular( 'rasta_project' );
	$map['portfolio'] = is_post_type_archive( 'rasta_project' ) || is_tax( 'rasta_project_cat' );
	foreach ( $map as $type => $applies ) {
		if ( $applies ) {
			$id = rasta_layout_for( $type );
			return $id ? array( $type, $id ) : null;
		}
	}
	return null;
}

add_filter(
	'template_include',
	function ( $template ) {
		if ( is_singular( 'rasta_layout' ) ) {
			return RASTA_CORE_DIR . 'templates/layout-canvas.php';
		}
		$found = rasta_layout_template();
		if ( $found ) {
			$GLOBALS['rasta_layout_page'] = $found;
			return RASTA_CORE_DIR . 'templates/layout-page.php';
		}
		return $template;
	},
	99
);

/**
 * WooCommerce pages (cart, checkout, account…) keep their page and swap the page content for the layout.
 */
function rasta_layout_wc_page_type() {
	if ( ! function_exists( 'is_cart' ) ) {
		return '';
	}
	if ( is_cart() ) {
		return WC()->cart && WC()->cart->is_empty() ? 'empty_cart' : 'cart';
	}
	if ( is_checkout() ) {
		if ( is_wc_endpoint_url( 'order-received' ) ) {
			return 'thankyou';
		}
		return is_wc_endpoint_url( 'order-pay' ) ? '' : 'checkout';
	}
	if ( is_account_page() ) {
		if ( is_user_logged_in() ) {
			return 'account';
		}
		return is_wc_endpoint_url( 'lost-password' ) ? 'lost_password' : 'login';
	}
	return '';
}

add_filter(
	'the_content',
	function ( $content ) {
		static $busy = false;
		if ( $busy || ! in_the_loop() || ! is_main_query() || ! is_singular( 'page' ) || get_the_ID() !== get_queried_object_id() ) {
			return $content;
		}
		$type = rasta_layout_wc_page_type();
		$id   = $type ? rasta_layout_for( $type ) : 0;
		if ( ! $id ) {
			return $content;
		}
		$busy = true;
		$html = rasta_layout_html( $id );
		$busy = false;
		return '<div class="rasta-layout rasta-layout--' . esc_attr( $type ) . '">' . $html . '</div>';
	},
	999
);

// Product card layouts replace WooCommerce's content-product.php template.
add_filter(
	'wc_get_template_part',
	function ( $template, $slug, $name ) {
		if ( 'content' !== $slug || 'product' !== $name ) {
			return $template;
		}
		$id = rasta_layout_for( 'product_loop', get_the_ID() );
		if ( $id ) {
			$GLOBALS['rasta_loop_layout'] = $id;
			return RASTA_CORE_DIR . 'templates/loop-item.php';
		}
		return $template;
	},
	20,
	3
);

/* ---------- Template parts ---------- */

/**
 * Part names grouped for the Elementor widget: group label => [ name => label ].
 */
function rasta_part_choices() {
	$groups = array(
		__( 'Post & project', 'rasta-core' ) => array(
			'post_title'       => __( 'Title', 'rasta-core' ),
			'post_content'     => __( 'Content', 'rasta-core' ),
			'post_image'       => __( 'Featured image', 'rasta-core' ),
			'post_meta'        => __( 'Date & author', 'rasta-core' ),
			'post_tags'        => __( 'Tags', 'rasta-core' ),
			'post_comments'    => __( 'Comments', 'rasta-core' ),
			'post_nav'         => __( 'Previous / next', 'rasta-core' ),
			'author_box'       => __( 'Author box', 'rasta-core' ),
			'related_posts'    => __( 'Related posts', 'rasta-core' ),
			'project_details'  => __( 'Project details', 'rasta-core' ),
			'related_projects' => __( 'Related projects', 'rasta-core' ),
			'share'            => __( 'Share buttons', 'rasta-core' ),
		),
		__( 'Archive', 'rasta-core' )        => array(
			'archive_title'       => __( 'Archive title', 'rasta-core' ),
			'archive_description' => __( 'Archive description', 'rasta-core' ),
			'posts'               => __( 'Posts grid', 'rasta-core' ),
			'projects'            => __( 'Projects grid', 'rasta-core' ),
			'pagination'          => __( 'Pagination', 'rasta-core' ),
			'breadcrumb'          => __( 'Breadcrumbs', 'rasta-core' ),
		),
	);
	if ( class_exists( 'WooCommerce' ) ) {
		$groups[ __( 'Single product', 'rasta-core' ) ] = array(
			'product_images'      => __( 'Gallery', 'rasta-core' ),
			'product_title'       => __( 'Title', 'rasta-core' ),
			'product_rating'      => __( 'Rating', 'rasta-core' ),
			'product_price'       => __( 'Price', 'rasta-core' ),
			'product_excerpt'     => __( 'Short description', 'rasta-core' ),
			'product_add_to_cart' => __( 'Add to cart', 'rasta-core' ),
			'product_stock'       => __( 'Stock', 'rasta-core' ),
			'product_sku'         => __( 'SKU', 'rasta-core' ),
			'product_brand'       => __( 'Brand', 'rasta-core' ),
			'product_meta'        => __( 'Categories, tags & SKU', 'rasta-core' ),
			'product_labels'      => __( 'Labels', 'rasta-core' ),
			'product_actions'     => __( 'Wishlist & compare', 'rasta-core' ),
			'product_tabs'        => __( 'Tabs (description, reviews…)', 'rasta-core' ),
			'product_upsells'     => __( 'Upsells', 'rasta-core' ),
			'product_related'     => __( 'Related products', 'rasta-core' ),
			'notices'             => __( 'Store notices', 'rasta-core' ),
		);
		$groups[ __( 'Product card', 'rasta-core' ) ]   = array(
			'loop_image'       => __( 'Image (linked)', 'rasta-core' ),
			'loop_title'       => __( 'Title (linked)', 'rasta-core' ),
			'loop_price'       => __( 'Price', 'rasta-core' ),
			'loop_rating'      => __( 'Rating', 'rasta-core' ),
			'loop_add_to_cart' => __( 'Add-to-cart button', 'rasta-core' ),
		);
		$groups[ __( 'Shop pages', 'rasta-core' ) ]     = array(
			'products'     => __( 'Products grid (current archive)', 'rasta-core' ),
			'result_count' => __( 'Result count', 'rasta-core' ),
			'ordering'     => __( 'Sorting', 'rasta-core' ),
			'filters'      => __( 'Shop filters (widgets)', 'rasta-core' ),
			'cart'         => __( 'Cart', 'rasta-core' ),
			'checkout'     => __( 'Checkout / order received', 'rasta-core' ),
			'account'      => __( 'My account / login / lost password', 'rasta-core' ),
		);
	}
	return $groups;
}

/**
 * Item in context: the loop item being rendered by loop-item.php, else the queried singular object.
 */
function rasta_part_context_id() {
	if ( ! empty( $GLOBALS['rasta_context_id'] ) ) {
		return (int) $GLOBALS['rasta_context_id'];
	}
	return is_singular() ? get_queried_object_id() : 0;
}

/**
 * Run a template callback with $post/$product pointing at the context item (Elementor renders layouts with
 * the layout post as $post), then restore them.
 */
function rasta_part_with_context( $callback ) {
	global $post, $product;
	$saved = array( $post, $product );
	$id    = rasta_part_context_id();
	if ( $id ) {
		$post = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $post );
		if ( function_exists( 'wc_get_product' ) && 'product' === $post->post_type ) {
			$product = wc_get_product( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}
	}
	ob_start();
	call_user_func( $callback );
	$html = ob_get_clean();
	list( $post, $product ) = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	if ( $post ) {
		setup_postdata( $post );
	}
	return $html;
}

/**
 * Echo the output of an optional function (theme template tag or another module) if it exists.
 */
function rasta_part_call( $func ) {
	return function () use ( $func ) {
		if ( function_exists( $func ) ) {
			echo call_user_func( $func ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	};
}

function rasta_part_callbacks() {
	$parts = array(
		'post_title'          => function () {
			the_title( '<h1 class="entry-title">', '</h1>' );
		},
		'post_content'        => function () {
			the_content();
		},
		'post_image'          => function () {
			the_post_thumbnail( 'large' );
		},
		'post_meta'           => rasta_part_call( 'rasta_theme_posted_on' ),
		'post_tags'           => function () {
			the_tags( '<div class="rasta-tags">', ' ', '</div>' );
		},
		'post_comments'       => function () {
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
		},
		'post_nav'            => function () {
			the_post_navigation();
		},
		'author_box'          => rasta_part_call( 'rasta_theme_author_box' ),
		'related_posts'       => rasta_part_call( 'rasta_theme_related_posts' ),
		'share'               => rasta_part_call( 'rasta_theme_share' ),
		'project_details'     => function () {
			echo function_exists( 'rasta_project_details_html' ) ? rasta_project_details_html( get_the_ID() ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput
		},
		'related_projects'    => function () {
			echo function_exists( 'rasta_related_projects' ) ? rasta_related_projects( get_the_ID() ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput
		},
		'archive_title'       => function () {
			$shop = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
			echo '<h1 class="page-title">' . ( $shop ? esc_html( woocommerce_page_title( false ) ) : wp_kses_post( get_the_archive_title() ) ) . '</h1>';
		},
		'archive_description' => function () {
			if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
				do_action( 'woocommerce_archive_description' );
			} else {
				the_archive_description( '<div class="archive-description">', '</div>' );
			}
		},
		'posts'               => function () {
			echo '<div class="rasta-posts">';
			while ( have_posts() ) {
				the_post();
				echo '<article class="rasta-post-card"><a href="' . esc_url( get_permalink() ) . '" class="rasta-post-card__thumb" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail( null, 'medium_large' ) . '</a><div class="rasta-post-card__body"><h2 class="rasta-post-card__title"><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></h2><div class="rasta-post-card__excerpt">' . wp_kses_post( get_the_excerpt() ) . '</div></div></article>';
			}
			echo '</div>';
			rewind_posts();
		},
		'projects'            => function () {
			if ( function_exists( 'rasta_projects_grid' ) ) {
				echo rasta_projects_grid( $GLOBALS['wp_query']->posts, rasta_opt( 'portfolio_columns', 3 ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
		},
		'pagination'          => function () {
			if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
				woocommerce_pagination();
			} else {
				the_posts_pagination();
			}
		},
		'breadcrumb'          => function () {
			if ( function_exists( 'woocommerce_breadcrumb' ) ) {
				woocommerce_breadcrumb();
			} elseif ( function_exists( 'rasta_theme_breadcrumbs' ) ) {
				rasta_theme_breadcrumbs();
			}
		},
	);
	if ( ! class_exists( 'WooCommerce' ) ) {
		return $parts;
	}
	return $parts + array(
		'product_images'      => 'woocommerce_show_product_images',
		'product_title'       => 'woocommerce_template_single_title',
		'product_rating'      => 'woocommerce_template_single_rating',
		'product_price'       => 'woocommerce_template_single_price',
		'product_excerpt'     => 'woocommerce_template_single_excerpt',
		'product_add_to_cart' => 'woocommerce_template_single_add_to_cart',
		'product_meta'        => 'woocommerce_template_single_meta',
		'product_tabs'        => 'woocommerce_output_product_data_tabs',
		'product_upsells'     => 'woocommerce_upsell_display',
		'product_related'     => 'woocommerce_output_related_products',
		'notices'             => 'woocommerce_output_all_notices',
		'product_stock'       => function () {
			global $product;
			echo $product ? wc_get_stock_html( $product ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput
		},
		'product_sku'         => function () {
			global $product;
			echo $product && $product->get_sku() ? '<span class="sku">' . esc_html( $product->get_sku() ) . '</span>' : '';
		},
		'product_brand'       => function () {
			global $product;
			if ( $product && taxonomy_exists( 'product_brand' ) ) {
				echo get_the_term_list( $product->get_id(), 'product_brand', '<span class="rasta-brand">', ', ', '</span>' ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
		},
		'product_labels'      => function () {
			global $product;
			echo $product && function_exists( 'rasta_product_labels' ) ? rasta_product_labels( $product ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput
		},
		'product_actions'     => function () {
			global $product;
			if ( ! $product ) {
				return;
			}
			echo '<div class="rasta-product-actions">';
			echo function_exists( 'rasta_wishlist_button' ) ? rasta_wishlist_button( $product->get_id() ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput
			echo function_exists( 'rasta_compare_button' ) ? rasta_compare_button( $product->get_id() ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '</div>';
		},
		'loop_image'          => function () {
			woocommerce_template_loop_product_link_open();
			woocommerce_template_loop_product_thumbnail();
			woocommerce_template_loop_product_link_close();
		},
		'loop_title'          => function () {
			woocommerce_template_loop_product_link_open();
			woocommerce_template_loop_product_title();
			woocommerce_template_loop_product_link_close();
		},
		'loop_price'          => 'woocommerce_template_loop_price',
		'loop_rating'         => 'woocommerce_template_loop_rating',
		'loop_add_to_cart'    => 'woocommerce_template_loop_add_to_cart',
		'products'            => function () {
			if ( woocommerce_product_loop() ) {
				woocommerce_product_loop_start();
				while ( have_posts() ) {
					the_post();
					wc_get_template_part( 'content', 'product' );
				}
				woocommerce_product_loop_end();
				rewind_posts();
			} else {
				do_action( 'woocommerce_no_products_found' );
			}
		},
		'result_count'        => 'woocommerce_result_count',
		'ordering'            => 'woocommerce_catalog_ordering',
		'filters'             => function () {
			dynamic_sidebar( 'shop' );
		},
		'cart'                => function () {
			echo do_shortcode( '[woocommerce_cart]' );
		},
		'checkout'            => function () {
			echo do_shortcode( '[woocommerce_checkout]' );
		},
		'account'             => function () {
			echo do_shortcode( '[woocommerce_my_account]' );
		},
	);
}

function rasta_part( $name ) {
	$parts = rasta_part_callbacks();
	if ( ! isset( $parts[ $name ] ) ) {
		return '';
	}
	// Archive and page parts work on the main query as is; single-item parts run with the context item.
	$query_parts = array( 'archive_title', 'archive_description', 'posts', 'projects', 'pagination', 'products', 'result_count', 'ordering', 'filters', 'cart', 'checkout', 'account', 'breadcrumb', 'notices' );
	if ( in_array( $name, $query_parts, true ) ) {
		ob_start();
		call_user_func( $parts[ $name ] );
		$html = ob_get_clean();
	} else {
		$html = rasta_part_with_context( $parts[ $name ] );
	}
	return '<div class="rasta-part rasta-part--' . esc_attr( $name ) . '">' . $html . '</div>';
}

add_shortcode(
	'rasta_part',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'name' => '' ), $atts );
		return rasta_part( sanitize_key( $atts['name'] ) );
	}
);

/* ---------- Admin: type, conditions, list columns ---------- */

add_action(
	'add_meta_boxes_rasta_layout',
	function () {
		add_meta_box(
			'rasta-layout-type',
			__( 'Layout type', 'rasta-core' ),
			function ( $post ) {
				$type = get_post_meta( $post->ID, '_rasta_layout_type', true );
				wp_nonce_field( 'rasta_layout', 'rasta_layout_nonce' );
				echo '<select name="rasta_layout_type" class="widefat">';
				foreach ( rasta_layout_types() as $k => $v ) {
					echo '<option value="' . esc_attr( $k ) . '" ' . selected( $type, $k, false ) . '>' . esc_html( $v ) . '</option>';
				}
				echo '</select><p class="description">' . esc_html__( 'Headers and footers are assigned in Appearance → Customize → Rasta. Templates are built from “Template part” widgets or [rasta_part name="…"] shortcodes.', 'rasta-core' ) . '</p>';
				echo '<p>' . esc_html__( 'Shortcode:', 'rasta-core' ) . ' <code>[rasta_block id="' . (int) $post->ID . '"]</code></p>';
			},
			'rasta_layout',
			'side'
		);
		add_meta_box( 'rasta-layout-conditions', __( 'Display conditions', 'rasta-core' ), 'rasta_layout_conditions_box', 'rasta_layout', 'normal' );
	}
);

function rasta_layout_condition_row( $c, $i ) {
	$c    = wp_parse_args( (array) $c, array( 'mode' => 'include', 'rule' => 'all', 'ids' => '' ) );
	$name = 'rasta_cond[' . $i . ']';
	$out  = '<p class="rasta-cond"><select name="' . esc_attr( $name ) . '[mode]"><option value="include">' . esc_html__( 'Include', 'rasta-core' ) . '</option><option value="exclude" ' . selected( $c['mode'], 'exclude', false ) . '>' . esc_html__( 'Exclude', 'rasta-core' ) . '</option></select> ';
	$out .= '<select name="' . esc_attr( $name ) . '[rule]">';
	foreach ( rasta_layout_rules() as $k => $label ) {
		$out .= '<option value="' . esc_attr( $k ) . '" ' . selected( $c['rule'], $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	$out .= '</select> <input type="text" name="' . esc_attr( $name ) . '[ids]" value="' . esc_attr( $c['ids'] ) . '" placeholder="' . esc_attr__( 'IDs or slugs, comma-separated', 'rasta-core' ) . '" dir="ltr"> ';
	return $out . '<button type="button" class="button-link-delete" onclick="this.parentNode.remove()">' . esc_html__( 'Remove', 'rasta-core' ) . '</button></p>';
}

function rasta_layout_conditions_box( $post ) {
	$conds = array_values( array_filter( (array) get_post_meta( $post->ID, '_rasta_layout_conditions', true ), 'is_array' ) );
	echo '<div id="rasta-conds">';
	foreach ( $conds as $i => $c ) {
		echo rasta_layout_condition_row( $c, $i ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
	}
	echo '</div><template id="rasta-cond-tpl">' . rasta_layout_condition_row( array(), '__i__' ) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<p><button type="button" class="button" onclick="var t=document.getElementById(\'rasta-cond-tpl\').innerHTML.replace(/__i__/g,Date.now());document.getElementById(\'rasta-conds\').insertAdjacentHTML(\'beforeend\',t)">' . esc_html__( 'Add condition', 'rasta-core' ) . '</button></p>';
	echo '<p class="description">' . esc_html__( 'Without conditions a template is not applied automatically. A rule with IDs wins over a general rule; any matching “Exclude” rule removes the layout.', 'rasta-core' ) . '</p>';
}

add_action(
	'save_post_rasta_layout',
	function ( $post_id ) {
		if ( ! isset( $_POST['rasta_layout_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rasta_layout_nonce'] ), 'rasta_layout' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$type = isset( $_POST['rasta_layout_type'] ) ? sanitize_key( $_POST['rasta_layout_type'] ) : 'header';
		update_post_meta( $post_id, '_rasta_layout_type', array_key_exists( $type, rasta_layout_types() ) ? $type : 'header' );
		$conds = array();
		foreach ( isset( $_POST['rasta_cond'] ) ? (array) wp_unslash( $_POST['rasta_cond'] ) : array() as $c ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- each field sanitized below.
			$rule = is_array( $c ) && isset( $c['rule'] ) ? sanitize_key( $c['rule'] ) : '';
			if ( ! array_key_exists( $rule, rasta_layout_rules() ) ) {
				continue;
			}
			$conds[] = array(
				'mode' => isset( $c['mode'] ) && 'exclude' === $c['mode'] ? 'exclude' : 'include',
				'rule' => $rule,
				'ids'  => implode( ',', rasta_layout_ids( isset( $c['ids'] ) ? $c['ids'] : '' ) ),
			);
		}
		update_post_meta( $post_id, '_rasta_layout_conditions', $conds );
	}
);

add_filter(
	'manage_rasta_layout_posts_columns',
	function ( $cols ) {
		return array_slice( $cols, 0, 2, true ) + array(
			'rasta_type'  => __( 'Type', 'rasta-core' ),
			'rasta_where' => __( 'Conditions', 'rasta-core' ),
			'rasta_code'  => __( 'Shortcode', 'rasta-core' ),
		) + $cols;
	}
);

add_action(
	'manage_rasta_layout_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'rasta_type' === $col ) {
			$types = rasta_layout_types();
			$t     = get_post_meta( $post_id, '_rasta_layout_type', true );
			echo esc_html( isset( $types[ $t ] ) ? $types[ $t ] : '—' );
		} elseif ( 'rasta_where' === $col ) {
			$rules = rasta_layout_rules();
			$out   = array();
			foreach ( (array) get_post_meta( $post_id, '_rasta_layout_conditions', true ) as $c ) {
				if ( is_array( $c ) && isset( $c['rule'], $rules[ $c['rule'] ] ) ) {
					$out[] = ( 'exclude' === $c['mode'] ? '− ' : '+ ' ) . $rules[ $c['rule'] ] . ( $c['ids'] ? ': ' . $c['ids'] : '' );
				}
			}
			echo $out ? esc_html( implode( ' · ', $out ) ) : '—';
		} elseif ( 'rasta_code' === $col ) {
			echo '<code>[rasta_block id="' . (int) $post_id . '"]</code>';
		}
	},
	10,
	2
);
