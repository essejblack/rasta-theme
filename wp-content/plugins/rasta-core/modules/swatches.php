<?php
/**
 * Variation swatches: colour, image or button choices instead of dropdowns on variable products.
 * The swatch style is set per attribute (Products → Attributes → edit); colours/images per term.
 */

defined( 'ABSPATH' ) || exit;

function rasta_swatch_styles() {
	return array(
		''       => __( 'Dropdown (default)', 'rasta-core' ),
		'button' => __( 'Buttons', 'rasta-core' ),
		'color'  => __( 'Colour swatches', 'rasta-core' ),
		'image'  => __( 'Image swatches', 'rasta-core' ),
	);
}

/**
 * Swatch style of an attribute taxonomy (pa_color => 'color'), '' for dropdown.
 */
function rasta_swatch_style( $taxonomy ) {
	$types = (array) get_option( 'rasta_swatch_types', array() );
	$style = isset( $types[ $taxonomy ] ) ? $types[ $taxonomy ] : '';
	if ( '' === $style ) {
		/**
		 * Swatch style for an attribute that has none of its own: '', 'button', 'color' or 'image'.
		 *
		 * @param string $style    '' (dropdown).
		 * @param string $taxonomy Attribute taxonomy, e.g. pa_weight.
		 */
		$style = (string) apply_filters( 'rasta_swatch_style', '', $taxonomy );
	}
	if ( '' === $style && rasta_opt( 'swatch_all_buttons', 0 ) ) {
		$style = 'button';
	}
	return array_key_exists( $style, rasta_swatch_styles() ) ? $style : '';
}

/**
 * A term's swatch colour or image URL, '' when it has none.
 *
 * @param int    $term_id Term ID.
 * @param string $kind    'color' or 'image'.
 */
function rasta_swatch_term_value( $term_id, $kind ) {
	$value = $term_id ? (string) get_term_meta( $term_id, 'color' === $kind ? 'rasta_swatch_color' : 'rasta_swatch_image', true ) : '';
	/**
	 * Lets other data sources supply a term's swatch colour (hex) or image URL.
	 *
	 * @param string $value   Saved value or ''.
	 * @param int    $term_id Term ID.
	 * @param string $kind    'color' or 'image'.
	 */
	return (string) apply_filters( 'rasta_swatch_term_value', $value, (int) $term_id, $kind );
}

add_filter(
	'rasta_settings_fields',
	function ( $tabs ) {
		$tabs['shop'] = isset( $tabs['shop'] ) ? $tabs['shop'] : array( __( 'Shop', 'rasta-core' ), array() );
		$tabs['shop'][1]['swatch_all_buttons'] = array( __( 'Show every variation attribute as buttons', 'rasta-core' ), 'checkbox', 0, __( 'Attributes with their own swatch style keep it.', 'rasta-core' ) );
		return $tabs;
	}
);

/* ---------- Admin: attribute style ---------- */

add_action(
	'woocommerce_after_edit_attribute_fields',
	function () {
		$tax   = isset( $_GET['edit'] ) ? wc_attribute_taxonomy_name_by_id( absint( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$value = $tax ? rasta_swatch_style( $tax ) : '';
		echo '<tr class="form-field"><th scope="row"><label for="rasta_swatch">' . esc_html__( 'Swatch style', 'rasta-core' ) . '</label></th><td><select name="rasta_swatch" id="rasta_swatch">';
		foreach ( rasta_swatch_styles() as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $value, $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select><p class="description">' . esc_html__( 'How the choices appear on product pages. Set colours or images on each term.', 'rasta-core' ) . '</p></td></tr>';
	}
);
add_action(
	'woocommerce_after_add_attribute_fields',
	function () {
		echo '<div class="form-field"><label for="rasta_swatch">' . esc_html__( 'Swatch style', 'rasta-core' ) . '</label><select name="rasta_swatch" id="rasta_swatch">';
		foreach ( rasta_swatch_styles() as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select></div>';
	}
);

/**
 * WooCommerce verifies its own nonce and capability before these actions fire.
 */
function rasta_swatch_save_attribute( $id, $data ) {
	if ( ! isset( $_POST['rasta_swatch'] ) || ! current_user_can( 'manage_product_terms' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$style = sanitize_key( wp_unslash( $_POST['rasta_swatch'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$types = (array) get_option( 'rasta_swatch_types', array() );
	$types[ wc_attribute_taxonomy_name( $data['attribute_name'] ) ] = array_key_exists( $style, rasta_swatch_styles() ) ? $style : '';
	update_option( 'rasta_swatch_types', array_filter( $types ) );
}
add_action( 'woocommerce_attribute_added', 'rasta_swatch_save_attribute', 10, 2 );
add_action( 'woocommerce_attribute_updated', 'rasta_swatch_save_attribute', 10, 2 );

/* ---------- Admin: term colour / image ---------- */

add_action(
	'admin_init',
	function () {
		foreach ( wc_get_attribute_taxonomy_names() as $tax ) {
			add_action(
				$tax . '_add_form_fields',
				function () {
					wp_nonce_field( 'rasta_swatch_term', 'rasta_swatch_nonce' );
					echo '<div class="form-field"><label>' . esc_html__( 'Swatch colour', 'rasta-core' ) . '</label><input type="color" name="rasta_swatch_color" value="#cccccc"></div>';
					echo '<div class="form-field"><label>' . esc_html__( 'Swatch image URL', 'rasta-core' ) . '</label><input type="url" name="rasta_swatch_image" dir="ltr"></div>';
				}
			);
			add_action(
				$tax . '_edit_form_fields',
				function ( $term ) {
					wp_nonce_field( 'rasta_swatch_term', 'rasta_swatch_nonce' );
					$color = get_term_meta( $term->term_id, 'rasta_swatch_color', true );
					$image = get_term_meta( $term->term_id, 'rasta_swatch_image', true );
					echo '<tr class="form-field"><th>' . esc_html__( 'Swatch colour', 'rasta-core' ) . '</th><td><input type="color" name="rasta_swatch_color" value="' . esc_attr( $color ? $color : '#cccccc' ) . '"></td></tr>';
					echo '<tr class="form-field"><th>' . esc_html__( 'Swatch image URL', 'rasta-core' ) . '</th><td><input type="url" name="rasta_swatch_image" dir="ltr" value="' . esc_attr( $image ) . '"><p class="description">' . esc_html__( 'Copy an image URL from the Media Library.', 'rasta-core' ) . '</p></td></tr>';
				}
			);
			add_action( 'created_' . $tax, 'rasta_swatch_save_term' );
			add_action( 'edited_' . $tax, 'rasta_swatch_save_term' );
		}
	}
);

function rasta_swatch_save_term( $term_id ) {
	if ( ! isset( $_POST['rasta_swatch_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rasta_swatch_nonce'] ), 'rasta_swatch_term' ) || ! current_user_can( 'manage_product_terms' ) ) {
		return;
	}
	if ( isset( $_POST['rasta_swatch_color'] ) ) {
		update_term_meta( $term_id, 'rasta_swatch_color', sanitize_hex_color( wp_unslash( $_POST['rasta_swatch_color'] ) ) );
	}
	if ( isset( $_POST['rasta_swatch_image'] ) ) {
		update_term_meta( $term_id, 'rasta_swatch_image', esc_url_raw( wp_unslash( $_POST['rasta_swatch_image'] ) ) );
	}
}

/* ---------- Front end ---------- */

/**
 * Keep WooCommerce's <select> (it drives the variation logic) but hide it and add clickable swatches that set it.
 */
add_filter(
	'woocommerce_dropdown_variation_attribute_options_html',
	function ( $html, $args ) {
		$attribute = $args['attribute'];
		$is_tax    = taxonomy_exists( $attribute );
		$style     = $is_tax ? rasta_swatch_style( $attribute ) : ( rasta_opt( 'swatch_all_buttons', 0 ) ? 'button' : '' );
		if ( '' === $style || empty( $args['options'] ) || empty( $args['product'] ) ) {
			return $html;
		}
		$items = array();
		if ( $is_tax ) {
			foreach ( wc_get_product_terms( $args['product']->get_id(), $attribute, array( 'fields' => 'all' ) ) as $term ) {
				if ( in_array( $term->slug, $args['options'], true ) ) {
					$items[ $term->slug ] = array( $term->name, $term->term_id );
				}
			}
		} else {
			foreach ( $args['options'] as $o ) {
				$items[ $o ] = array( $o, 0 );
			}
		}
		// Image swatches without their own image fall back to the matching variation's image.
		$var_imgs = array();
		if ( 'image' === $style && rasta_opt( 'swatch_variation_images', 1 ) && $args['product']->is_type( 'variable' ) ) {
			foreach ( $args['product']->get_children() as $vid ) {
				$v     = wc_get_product( $vid );
				$attrs = $v ? $v->get_attributes() : array();
				$key   = isset( $attrs[ sanitize_title( $attribute ) ] ) ? (string) $attrs[ sanitize_title( $attribute ) ] : '';
				if ( '' !== $key && $v->get_image_id() && ! isset( $var_imgs[ $key ] ) ) {
					$var_imgs[ $key ] = wp_get_attachment_image_url( $v->get_image_id(), 'thumbnail' );
				}
			}
		}
		$out = '<div class="rasta-swatches rasta-swatches--' . esc_attr( $style ) . '">';
		if ( rasta_opt( 'swatch_selected_name', 0 ) ) {
			$out .= '<span class="rasta-swatches__name" aria-live="polite"></span>';
		}
		foreach ( $items as $value => $item ) {
			$inner = '';
			if ( 'color' === $style && $item[1] ) {
				$color = sanitize_hex_color( rasta_swatch_term_value( $item[1], 'color' ) );
				$inner = '<span class="rasta-swatch__color" style="background:' . esc_attr( $color ? $color : '#ccc' ) . '"></span>';
			} elseif ( 'image' === $style ) {
				$img   = rasta_swatch_term_value( $item[1], 'image' );
				$img   = $img ? $img : ( isset( $var_imgs[ (string) $value ] ) ? $var_imgs[ (string) $value ] : '' );
				$inner = $img ? '<img src="' . esc_url( $img ) . '" alt="" loading="lazy">' : '';
			}
			$label = '' === $inner ? esc_html( $item[0] ) : $inner . '<span class="screen-reader-text">' . esc_html( $item[0] ) . '</span>';
			$out  .= '<button type="button" class="rasta-swatch" data-value="' . esc_attr( $value ) . '" title="' . esc_attr( $item[0] ) . '" aria-pressed="' . ( (string) $args['selected'] === (string) $value ? 'true' : 'false' ) . '">' . $label . '</button>';
		}
		$out .= '</div>';
		return '<div class="rasta-swatches-select">' . $html . '</div>' . $out;
	},
	10,
	2
);
