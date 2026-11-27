<?php
/**
 * Sliders: Rasta → Slides holds slides (title = heading, content = text, featured image = background) grouped
 * into sliders (taxonomy). Show with [rasta_slider id="slug-or-id"] or the "Slider" Elementor widget.
 * Front end is CSS scroll-snap plus a few lines of JS (arrows, dots, autoplay).
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'rasta_slide',
			array(
				'labels'       => array(
					'name'          => __( 'Slides', 'rasta-core' ),
					'singular_name' => __( 'Slide', 'rasta-core' ),
					'add_new_item'  => __( 'Add slide', 'rasta-core' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'rasta',
				'show_in_rest' => true,
				'supports'     => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
			)
		);
		register_taxonomy(
			'rasta_slider',
			'rasta_slide',
			array(
				'labels'            => array(
					'name'          => __( 'Sliders', 'rasta-core' ),
					'singular_name' => __( 'Slider', 'rasta-core' ),
					'add_new_item'  => __( 'Add slider', 'rasta-core' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'hierarchical'      => true, // Checkbox UI in the editor.
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'rasta', __( 'Sliders', 'rasta-core' ), __( 'Sliders', 'rasta-core' ), 'manage_categories', 'edit-tags.php?taxonomy=rasta_slider&post_type=rasta_slide' );
	},
	20
);

function rasta_slide_defaults() {
	return array(
		'button' => '',
		'url'    => '',
		'align'  => 'start',
		'tone'   => 'light',
		'anim'   => 'up',
		'device' => 'all',
	);
}

function rasta_slider_defaults() {
	return array(
		'height'   => 480,
		'autoplay' => 5,
		'arrows'   => 1,
		'dots'     => 1,
	);
}

function rasta_slide_choices() {
	return array(
		'align'  => array( __( 'Text position', 'rasta-core' ), array( 'start' => __( 'Start', 'rasta-core' ), 'center' => __( 'Center', 'rasta-core' ), 'end' => __( 'End', 'rasta-core' ) ) ),
		'tone'   => array( __( 'Text colour', 'rasta-core' ), array( 'light' => __( 'Light (on dark images)', 'rasta-core' ), 'dark' => __( 'Dark (on light images)', 'rasta-core' ) ) ),
		'anim'   => array( __( 'Animation', 'rasta-core' ), array( 'up' => __( 'Slide up', 'rasta-core' ), 'fade' => __( 'Fade', 'rasta-core' ), 'zoom' => __( 'Zoom', 'rasta-core' ), 'none' => __( 'None', 'rasta-core' ) ) ),
		'device' => array( __( 'Show on', 'rasta-core' ), array( 'all' => __( 'All devices', 'rasta-core' ), 'desktop' => __( 'Desktop only', 'rasta-core' ), 'mobile' => __( 'Mobile only', 'rasta-core' ) ) ),
	);
}

/* ---------- Slide fields ---------- */

add_action(
	'add_meta_boxes_rasta_slide',
	function () {
		add_meta_box(
			'rasta-slide',
			__( 'Slide settings', 'rasta-core' ),
			function ( $post ) {
				$s = wp_parse_args( (array) get_post_meta( $post->ID, '_rasta_slide', true ), rasta_slide_defaults() );
				wp_nonce_field( 'rasta_slide', 'rasta_slide_nonce' );
				echo '<p><label>' . esc_html__( 'Button text', 'rasta-core' ) . '<br><input class="widefat" name="rasta_slide[button]" value="' . esc_attr( $s['button'] ) . '"></label></p>';
				echo '<p><label>' . esc_html__( 'Button link', 'rasta-core' ) . '<br><input class="widefat" type="url" dir="ltr" name="rasta_slide[url]" value="' . esc_attr( $s['url'] ) . '"></label></p>';
				foreach ( rasta_slide_choices() as $key => $sel ) {
					echo '<p><label>' . esc_html( $sel[0] ) . '<br><select name="rasta_slide[' . esc_attr( $key ) . ']">';
					foreach ( $sel[1] as $v => $l ) {
						echo '<option value="' . esc_attr( $v ) . '" ' . selected( $s[ $key ], $v, false ) . '>' . esc_html( $l ) . '</option>';
					}
					echo '</select></label></p>';
				}
				echo '<p class="description">' . esc_html__( 'Title = heading, content = text, featured image = background. Order with the “Order” attribute.', 'rasta-core' ) . '</p>';
			},
			'rasta_slide',
			'side'
		);
	}
);

add_action(
	'save_post_rasta_slide',
	function ( $post_id ) {
		if ( ! isset( $_POST['rasta_slide_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rasta_slide_nonce'] ), 'rasta_slide' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in            = isset( $_POST['rasta_slide'] ) ? (array) wp_unslash( $_POST['rasta_slide'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$out           = rasta_slide_defaults();
		$out['button'] = isset( $in['button'] ) ? sanitize_text_field( $in['button'] ) : '';
		$out['url']    = isset( $in['url'] ) ? esc_url_raw( $in['url'] ) : '';
		foreach ( rasta_slide_choices() as $k => $sel ) {
			$out[ $k ] = isset( $in[ $k ] ) && array_key_exists( $in[ $k ], $sel[1] ) ? $in[ $k ] : $out[ $k ];
		}
		update_post_meta( $post_id, '_rasta_slide', $out );
	}
);

/* ---------- Slider (term) fields ---------- */

function rasta_slider_fields( $s ) {
	$fields = array(
		'height'   => array( __( 'Height (px)', 'rasta-core' ), 'number' ),
		'autoplay' => array( __( 'Autoplay every N seconds (0 = off)', 'rasta-core' ), 'number' ),
		'arrows'   => array( __( 'Arrows', 'rasta-core' ), 'checkbox' ),
		'dots'     => array( __( 'Dots', 'rasta-core' ), 'checkbox' ),
	);
	$out    = '';
	foreach ( $fields as $k => $f ) {
		$input = 'checkbox' === $f[1]
			? '<input type="checkbox" name="rasta_slider[' . esc_attr( $k ) . ']" value="1" ' . checked( $s[ $k ], 1, false ) . '>'
			: '<input type="number" min="0" name="rasta_slider[' . esc_attr( $k ) . ']" value="' . esc_attr( $s[ $k ] ) . '">';
		$out  .= '<tr class="form-field"><th>' . esc_html( $f[0] ) . '</th><td>' . $input . '</td></tr>';
	}
	return $out;
}
add_action(
	'rasta_slider_add_form_fields',
	function () {
		wp_nonce_field( 'rasta_slider', 'rasta_slider_nonce' );
		echo '<table class="form-table">' . rasta_slider_fields( rasta_slider_defaults() ) . '</table>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);
add_action(
	'rasta_slider_edit_form_fields',
	function ( $term ) {
		wp_nonce_field( 'rasta_slider', 'rasta_slider_nonce' );
		echo rasta_slider_fields( wp_parse_args( (array) get_term_meta( $term->term_id, 'rasta_slider', true ), rasta_slider_defaults() ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<tr><th>' . esc_html__( 'Shortcode', 'rasta-core' ) . '</th><td><code>[rasta_slider id="' . esc_html( $term->slug ) . '"]</code></td></tr>';
	}
);
function rasta_slider_save_term( $term_id ) {
	if ( ! isset( $_POST['rasta_slider_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rasta_slider_nonce'] ), 'rasta_slider' ) || ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	$in = isset( $_POST['rasta_slider'] ) ? (array) wp_unslash( $_POST['rasta_slider'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	update_term_meta(
		$term_id,
		'rasta_slider',
		array(
			'height'   => max( 120, absint( isset( $in['height'] ) ? $in['height'] : 480 ) ),
			'autoplay' => absint( isset( $in['autoplay'] ) ? $in['autoplay'] : 0 ),
			'arrows'   => empty( $in['arrows'] ) ? 0 : 1,
			'dots'     => empty( $in['dots'] ) ? 0 : 1,
		)
	);
}
add_action( 'created_rasta_slider', 'rasta_slider_save_term' );
add_action( 'edited_rasta_slider', 'rasta_slider_save_term' );

/* ---------- Output ---------- */

/**
 * Slider choices for widgets: term_id => name.
 */
function rasta_slider_choices() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'rasta_slider',
			'hide_empty' => false,
		)
	);
	return is_wp_error( $terms ) ? array() : wp_list_pluck( $terms, 'name', 'term_id' );
}

function rasta_slider_html( $id ) {
	$term = is_numeric( $id ) ? get_term( (int) $id, 'rasta_slider' ) : get_term_by( 'slug', sanitize_title( $id ), 'rasta_slider' );
	if ( ! $term || is_wp_error( $term ) ) {
		return '';
	}
	$s      = wp_parse_args( (array) get_term_meta( $term->term_id, 'rasta_slider', true ), rasta_slider_defaults() );
	$slides = get_posts(
		array(
			'post_type'   => 'rasta_slide',
			'numberposts' => 20,
			'orderby'     => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
			'tax_query'   => array( array( 'taxonomy' => 'rasta_slider', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	if ( ! $slides ) {
		return '';
	}
	$out = '<div class="rasta-slider" data-rasta-slider data-autoplay="' . esc_attr( $s['autoplay'] ) . '" style="--rasta-slider-h:' . esc_attr( $s['height'] ) . 'px" role="region" aria-roledescription="carousel" aria-label="' . esc_attr( $term->name ) . '"><div class="rasta-slider__track">';
	foreach ( $slides as $i => $slide ) {
		$m    = wp_parse_args( (array) get_post_meta( $slide->ID, '_rasta_slide', true ), rasta_slide_defaults() );
		$img  = get_post_thumbnail_id( $slide );
		$out .= '<div class="rasta-slide rasta-slide--' . esc_attr( $m['align'] ) . ' rasta-slide--' . esc_attr( $m['tone'] ) . ' rasta-slide--anim-' . esc_attr( $m['anim'] ) . ' rasta-slide--on-' . esc_attr( $m['device'] ) . '" role="group" aria-roledescription="slide">';
		if ( $img ) {
			// The first slide is usually the LCP image: load it eagerly, the rest lazily.
			$out .= wp_get_attachment_image(
				$img,
				'full',
				false,
				array(
					'class'         => 'rasta-slide__bg',
					'loading'       => 0 === $i ? 'eager' : 'lazy',
					'fetchpriority' => 0 === $i ? 'high' : 'auto',
					'alt'           => '',
				)
			);
		}
		$out .= '<div class="rasta-slide__content rasta-container"><div class="rasta-slide__inner">';
		$out .= '<h2 class="rasta-slide__title">' . esc_html( get_the_title( $slide ) ) . '</h2>';
		if ( $slide->post_content ) {
			$out .= '<div class="rasta-slide__text">' . wp_kses_post( wpautop( $slide->post_content ) ) . '</div>';
		}
		if ( $m['button'] && $m['url'] ) {
			$out .= '<a class="button rasta-slide__btn" href="' . esc_url( $m['url'] ) . '">' . esc_html( $m['button'] ) . '</a>';
		}
		$out .= '</div></div></div>';
	}
	$out .= '</div>';
	if ( $s['arrows'] && count( $slides ) > 1 ) {
		$out .= '<button type="button" class="rasta-slider__arrow rasta-slider__arrow--prev" data-dir="-1" aria-label="' . esc_attr__( 'Previous slide', 'rasta-core' ) . '">‹</button><button type="button" class="rasta-slider__arrow rasta-slider__arrow--next" data-dir="1" aria-label="' . esc_attr__( 'Next slide', 'rasta-core' ) . '">›</button>';
	}
	if ( $s['dots'] && count( $slides ) > 1 ) {
		$out .= '<div class="rasta-slider__dots">';
		foreach ( array_keys( $slides ) as $i ) {
			/* translators: %d: slide number */
			$out .= '<button type="button" data-index="' . esc_attr( $i ) . '" aria-label="' . esc_attr( sprintf( __( 'Go to slide %d', 'rasta-core' ), $i + 1 ) ) . '"></button>';
		}
		$out .= '</div>';
	}
	return $out . '</div>';
}

add_shortcode(
	'rasta_slider',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'id' => '' ), $atts );
		return rasta_slider_html( $atts['id'] );
	}
);
