<?php
/**
 * Mega menu: extra fields on each menu item (Appearance → Menus): show an HTML block as a dropdown panel,
 * panel width, an icon (emoji or image URL) and a badge ("New", "Sale"…).
 * Meta `_rasta_mega` = { block, width, icon, badge, badge_color }.
 */

defined( 'ABSPATH' ) || exit;

function rasta_mega( $item_id ) {
	static $cache = array();
	if ( ! isset( $cache[ $item_id ] ) ) {
		$m = wp_parse_args(
			(array) get_post_meta( $item_id, '_rasta_mega', true ),
			array(
				'block'       => 0,
				'width'       => '',
				'icon'        => '',
				'badge'       => '',
				'badge_color' => '',
			)
		);
		/**
		 * Filters a menu item's mega-menu settings (e.g. to read fields saved by another theme).
		 */
		$cache[ $item_id ] = (array) apply_filters( 'rasta_mega', $m, $item_id );
	}
	return $cache[ $item_id ];
}

add_action(
	'wp_nav_menu_item_custom_fields',
	function ( $item_id ) {
		$m      = rasta_mega( $item_id );
		$blocks = function_exists( 'rasta_layouts' ) ? rasta_layouts( 'block' ) : array();
		$name   = 'rasta_mega[' . (int) $item_id . ']';
		?>
		<fieldset class="field-rasta-mega description-wide" style="margin:8px 0;padding:8px;border:1px solid #dcdcde">
			<legend><?php esc_html_e( 'Mega menu', 'rasta-core' ); ?></legend>
			<p><label><?php esc_html_e( 'Dropdown content (HTML block)', 'rasta-core' ); ?><br>
				<select name="<?php echo esc_attr( $name ); ?>[block]" class="widefat">
					<option value="0"><?php esc_html_e( '— Normal dropdown —', 'rasta-core' ); ?></option>
					<?php foreach ( $blocks as $id => $title ) : ?>
						<option value="<?php echo esc_attr( $id ); ?>" <?php selected( (int) $m['block'], (int) $id ); ?>><?php echo esc_html( $title ); ?></option>
					<?php endforeach; ?>
				</select></label></p>
			<p><label><?php esc_html_e( 'Panel width', 'rasta-core' ); ?><br>
				<select name="<?php echo esc_attr( $name ); ?>[width]">
					<option value=""><?php esc_html_e( 'Medium (600px)', 'rasta-core' ); ?></option>
					<option value="large" <?php selected( $m['width'], 'large' ); ?>><?php esc_html_e( 'Large (900px)', 'rasta-core' ); ?></option>
					<option value="full" <?php selected( $m['width'], 'full' ); ?>><?php esc_html_e( 'Full container width', 'rasta-core' ); ?></option>
				</select></label></p>
			<p><label><?php esc_html_e( 'Icon (emoji or image URL)', 'rasta-core' ); ?><br><input type="text" class="widefat" name="<?php echo esc_attr( $name ); ?>[icon]" value="<?php echo esc_attr( $m['icon'] ); ?>"></label></p>
			<p><label><?php esc_html_e( 'Badge', 'rasta-core' ); ?> <input type="text" name="<?php echo esc_attr( $name ); ?>[badge]" value="<?php echo esc_attr( $m['badge'] ); ?>" size="10"></label>
				<input type="color" name="<?php echo esc_attr( $name ); ?>[badge_color]" value="<?php echo esc_attr( $m['badge_color'] ? $m['badge_color'] : '#ef4444' ); ?>"></p>
		</fieldset>
		<?php
	}
);

// WordPress has already checked the menu nonce and edit_theme_options before this fires.
add_action(
	'wp_update_nav_menu_item',
	function ( $menu_id, $item_id ) {
		if ( ! current_user_can( 'edit_theme_options' ) || ! isset( $_POST['rasta_mega'][ $item_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$in   = (array) wp_unslash( $_POST['rasta_mega'][ $item_id ] ); // phpcs:ignore WordPress.Security
		$icon = isset( $in['icon'] ) ? trim( $in['icon'] ) : '';
		$data = array(
			'block'       => absint( isset( $in['block'] ) ? $in['block'] : 0 ),
			'width'       => isset( $in['width'] ) && in_array( $in['width'], array( 'large', 'full' ), true ) ? $in['width'] : '',
			'icon'        => preg_match( '#^https?://#', $icon ) ? esc_url_raw( $icon ) : sanitize_text_field( $icon ),
			'badge'       => sanitize_text_field( isset( $in['badge'] ) ? $in['badge'] : '' ),
			'badge_color' => (string) sanitize_hex_color( isset( $in['badge_color'] ) ? $in['badge_color'] : '' ),
		);
		if ( $data['block'] || $data['icon'] || $data['badge'] ) {
			update_post_meta( $item_id, '_rasta_mega', $data );
		} else {
			delete_post_meta( $item_id, '_rasta_mega' );
		}
	},
	10,
	2
);

function rasta_mega_is_mobile( $args ) {
	return isset( $args->menu_class ) && false !== strpos( (string) $args->menu_class, 'mobile' );
}

add_filter(
	'nav_menu_css_class',
	function ( $classes, $item, $args, $depth ) {
		$m = rasta_mega( $item->ID );
		if ( 0 === $depth && $m['block'] && ! rasta_mega_is_mobile( $args ) ) {
			$classes[] = 'rasta-mega';
			$classes[] = 'rasta-mega--' . ( $m['width'] ? $m['width'] : 'medium' );
			$classes[] = 'menu-item-has-children';
		}
		return $classes;
	},
	10,
	4
);

add_filter(
	'nav_menu_item_title',
	function ( $title, $item ) {
		$m = rasta_mega( $item->ID );
		if ( $m['icon'] ) {
			$icon  = preg_match( '#^https?://#', $m['icon'] ) ? '<img src="' . esc_url( $m['icon'] ) . '" alt="" width="20" height="20" loading="lazy">' : esc_html( $m['icon'] );
			$title = '<span class="rasta-menu-icon" aria-hidden="true">' . $icon . '</span>' . $title;
		}
		if ( $m['badge'] ) {
			$title .= ' <span class="rasta-menu-badge"' . ( $m['badge_color'] ? ' style="background:' . esc_attr( $m['badge_color'] ) . '"' : '' ) . '>' . esc_html( $m['badge'] ) . '</span>';
		}
		return $title;
	},
	10,
	2
);

add_filter(
	'walker_nav_menu_start_el',
	function ( $output, $item, $depth, $args ) {
		$m = rasta_mega( $item->ID );
		if ( 0 !== $depth || ! $m['block'] || rasta_mega_is_mobile( $args ) || ! function_exists( 'rasta_layout_html' ) ) {
			return $output;
		}
		return $output . '<div class="sub-menu rasta-mega__panel">' . rasta_layout_html( $m['block'] ) . '</div>';
	},
	10,
	4
);
