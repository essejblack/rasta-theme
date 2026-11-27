<?php
/**
 * Demo importer: Rasta → Demos. Creates/updates Elementor pages, a menu, the front page and theme mods.
 * Re-importing updates the same pages (matched by _rasta_demo meta), so it is safe to run twice.
 */

defined( 'ABSPATH' ) || exit;

function rasta_demos() {
	return include RASTA_CORE_DIR . 'demos/content.php';
}

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'rasta', __( 'Demos', 'rasta-core' ), __( 'Demos', 'rasta-core' ), 'manage_options', 'rasta-demos', 'rasta_demos_page' );
	},
	20
);

function rasta_demos_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$current = get_option( 'rasta_demo' );
	echo '<div class="wrap"><h1>' . esc_html__( 'Demos', 'rasta-core' ) . '</h1>';
	if ( ! did_action( 'elementor/loaded' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Install and activate Elementor (free) for the full demo design. Without it, pages get simple content.', 'rasta-core' ) . '</p></div>';
	}
	echo '<p>' . esc_html__( 'Importing creates pages and a menu and sets the front page. Existing content is not deleted. Text language follows the site language.', 'rasta-core' ) . '</p>';
	echo '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px;max-width:1000px">';
	foreach ( rasta_demos() as $key => $demo ) {
		echo '<div class="card" style="margin:0"><h2>' . esc_html( $demo['title'] ) . ( $current === $key ? ' <span class="dashicons dashicons-yes-alt" title="' . esc_attr__( 'Active', 'rasta-core' ) . '"></span>' : '' ) . '</h2><p>' . esc_html( $demo['description'] ) . '</p>';
		if ( ! empty( $demo['products'] ) && ! class_exists( 'WooCommerce' ) ) {
			echo '<p><em>' . esc_html__( 'Requires WooCommerce.', 'rasta-core' ) . '</em></p>';
		} else {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'rasta_demo_import' );
			echo '<input type="hidden" name="action" value="rasta_demo_import"><input type="hidden" name="demo" value="' . esc_attr( $key ) . '">';
			submit_button( __( 'Import', 'rasta-core' ), 'primary', 'submit', false );
			echo '</form>';
		}
		echo '</div>';
	}
	echo '</div></div>';
}

add_action(
	'admin_post_rasta_demo_import',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1 );
		}
		check_admin_referer( 'rasta_demo_import' );
		$key = isset( $_POST['demo'] ) ? sanitize_key( $_POST['demo'] ) : '';
		$res = rasta_demo_import( $key );
		set_transient( 'rasta_notice_' . get_current_user_id(), is_wp_error( $res ) ? $res->get_error_message() : __( 'Demo imported.', 'rasta-core' ), 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=rasta-demos' ) );
		exit;
	}
);

/**
 * Plain HTML version of an Elementor tree, used as post_content (fallback without Elementor, and for search).
 */
function rasta_demo_fallback_html( array $elements ) {
	$html = '';
	foreach ( $elements as $el ) {
		if ( 'widget' !== $el['elType'] ) {
			$html .= rasta_demo_fallback_html( $el['elements'] );
			continue;
		}
		$s = $el['settings'];
		switch ( $el['widgetType'] ) {
			case 'heading':
				$tag   = in_array( $s['header_size'], array( 'h1', 'h2', 'h3' ), true ) ? $s['header_size'] : 'h2';
				$html .= "<{$tag}>" . esc_html( $s['title'] ) . "</{$tag}>\n";
				break;
			case 'text-editor':
				$html .= wp_kses_post( $s['editor'] ) . "\n";
				break;
			case 'icon-box':
				$html .= '<h3>' . esc_html( $s['title_text'] ) . '</h3><p>' . esc_html( $s['description_text'] ) . "</p>\n";
				break;
			case 'counter':
				$html .= '<p><strong>' . esc_html( $s['ending_number'] . $s['suffix'] ) . '</strong> ' . esc_html( $s['title'] ) . "</p>\n";
				break;
			case 'button':
				$html .= '<p><a href="' . esc_url( $s['link']['url'] ) . '">' . esc_html( $s['text'] ) . "</a></p>\n";
				break;
			case 'rasta-banner':
				$html .= '<h2>' . esc_html( $s['title'] ) . '</h2><p>' . esc_html( $s['text'] ) . '</p>' . ( $s['link']['url'] ? '<p><a href="' . esc_url( $s['link']['url'] ) . '">' . esc_html( $s['button'] ) . '</a></p>' : '' ) . "\n";
				break;
			case 'rasta-products':
				$html .= ( $s['title'] ? '<h2>' . esc_html( $s['title'] ) . '</h2>' : '' ) . '[products limit="' . (int) $s['limit'] . '" columns="' . (int) $s['columns'] . '"' . ( 'best_selling' === $s['source'] ? ' best_selling="true"' : '' ) . "]\n";
				break;
			case 'rasta-offers':
				$html .= '<h2>' . esc_html( $s['title'] ) . "</h2>[products on_sale=\"true\" limit=\"4\" columns=\"4\"]\n";
				break;
		}
	}
	return $html;
}

function rasta_demo_import( $key ) {
	$demos = rasta_demos();
	if ( ! isset( $demos[ $key ] ) ) {
		return new WP_Error( 'rasta_demo', __( 'Unknown demo.', 'rasta-core' ) );
	}
	$demo      = $demos[ $key ];
	$elementor = did_action( 'elementor/loaded' );
	$page_ids  = array();

	if ( ! empty( $demo['products'] ) && class_exists( 'WooCommerce' ) ) {
		rasta_demo_products();
	}

	foreach ( $demo['pages'] as $slug => $page ) {
		$existing = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'any',
				'meta_key'    => '_rasta_demo', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $key . ':' . $slug, // phpcs:ignore WordPress.DB.SlowDBQuery
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);
		$postarr  = array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $page[0],
			'post_name'    => 'home' === $slug ? $key . '-home' : $slug,
			'post_content' => rasta_demo_fallback_html( $page[1] ),
		);
		if ( $existing ) {
			$postarr['ID'] = $existing[0];
		}
		$id = wp_insert_post( wp_slash( $postarr ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, '_rasta_demo', $key . ':' . $slug );
		if ( $elementor ) {
			update_post_meta( $id, '_elementor_edit_mode', 'builder' );
			update_post_meta( $id, '_elementor_template_type', 'wp-page' );
			update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $page[1] ) ) );
			update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
		}
		$page_ids[ $slug ] = $id;
	}

	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $page_ids['home'] );

	// Menu.
	$menu_name = 'Rasta — ' . $demo['title'];
	$menu      = wp_get_nav_menu_object( $menu_name );
	$menu_id   = $menu ? $menu->term_id : wp_create_nav_menu( $menu_name );
	if ( is_wp_error( $menu_id ) ) {
		return $menu_id;
	}
	foreach ( (array) wp_get_nav_menu_items( $menu_id ) as $item ) {
		wp_delete_post( $item->ID, true );
	}
	foreach ( $demo['menu'] as $i => $entry ) {
		$args = array(
			'menu-item-status'   => 'publish',
			'menu-item-position' => $i + 1,
		);
		if ( '#shop' === $entry || '#account' === $entry ) {
			if ( ! function_exists( 'wc_get_page_id' ) ) {
				continue;
			}
			$wc_page = wc_get_page_id( '#shop' === $entry ? 'shop' : 'myaccount' );
			if ( $wc_page <= 0 ) {
				continue;
			}
			$args += array(
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $wc_page,
				'menu-item-type'      => 'post_type',
			);
		} else {
			$args += array(
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $page_ids[ $entry ],
				'menu-item-type'      => 'post_type',
			);
		}
		wp_update_nav_menu_item( $menu_id, 0, $args );
	}
	$locations            = get_theme_mod( 'nav_menu_locations', array() );
	$locations['primary'] = $menu_id;
	$locations['mobile']  = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );
	set_theme_mod( 'rasta_header_preset', $demo['header'] );

	if ( $elementor && isset( \Elementor\Plugin::$instance->files_manager ) ) {
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
	update_option( 'rasta_demo', $key );
	return true;
}

/**
 * Sample products for the shop demo — only when the store has none, so real catalogues are never touched.
 */
function rasta_demo_products() {
	if ( wc_get_products(
		array(
			'limit'  => 1,
			'return' => 'ids',
			'status' => array( 'publish', 'draft', 'private' ),
		)
	) ) {
		return;
	}
	$fa    = rasta_is_fa();
	$cats  = array();
	$names = array(
		'rings'     => array( 'Rings', 'انگشتر' ),
		'necklaces' => array( 'Necklaces', 'گردنبند' ),
		'bracelets' => array( 'Bracelets', 'دستبند' ),
		'earrings'  => array( 'Earrings', 'گوشواره' ),
	);
	foreach ( $names as $slug => $n ) {
		$term          = wp_insert_term( $fa ? $n[1] : $n[0], 'product_cat', array( 'slug' => $slug ) );
		$cats[ $slug ] = is_wp_error( $term ) ? (int) $term->get_error_data() : (int) $term['term_id'];
	}
	// Sample prices only — a real gold shop prices by weight × the day's rate.
	$items = array(
		array( 'Classic name pendant', 'آویز اسم کلاسیک', 18500000, 16900000, 'necklaces' ),
		array( 'Twisted gold ring', 'انگشتر طلای تابیده', 24000000, 0, 'rings' ),
		array( 'Thin link bracelet', 'دستبند زنجیری ظریف', 15800000, 14200000, 'bracelets' ),
		array( 'Pearl stud earrings', 'گوشوارهٔ میخی مروارید', 9600000, 0, 'earrings' ),
		array( 'Initial letter pendant', 'آویز حرف', 11200000, 9900000, 'necklaces' ),
		array( 'Stacking ring set', 'ست انگشتر چندتایی', 31500000, 0, 'rings' ),
		array( 'Small hoop earrings', 'گوشوارهٔ حلقه‌ای کوچک', 12700000, 11400000, 'earrings' ),
		array( 'Bangle with engraving', 'النگوی حکاکی‌شده', 42000000, 0, 'bracelets' ),
	);
	foreach ( $items as $i => $it ) {
		$catid = $cats[ $it[4] ];
		$p = new WC_Product_Simple();
		$p->set_name( $fa ? $it[1] : $it[0] );
		$p->set_status( 'publish' );
		$p->set_regular_price( (string) $it[2] );
		if ( $it[3] ) {
			$p->set_sale_price( (string) $it[3] );
			$p->set_date_on_sale_to( time() + ( 3 + $i ) * DAY_IN_SECONDS );
		}
		$p->set_sku( 'RASTA-DEMO-' . ( $i + 1 ) );
		$p->set_category_ids( $catid ? array( $catid ) : array() );
		$p->set_short_description( $fa ? 'محصول نمونه برای دمو؛ قیمت و وزن را با اطلاعات واقعی جایگزین کنید.' : 'Sample product for the demo — replace the price and weight with real data.' );
		$p->update_meta_data( '_rasta_demo', 'product' );
		$p->save();
	}
}
