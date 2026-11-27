<?php
/**
 * Schema-driven settings panel shared by "Theme settings" and the store dashboard sections.
 *
 * A panel = sections => subsections => fields. A field is an array:
 *   type, id, title, default, + optional desc, options, min, max, step, unit, responsive,
 *   fields (repeater), requires [ id, value ], badge.
 * Storage per section (or field): 'mod' (theme mod rasta_{id}) or 'opt' (rasta_core_settings[id]).
 */

defined( 'ABSPATH' ) || exit;

class Rasta_Panel {

	/** @var array|null id => [ store, default ] for every registered field. */
	private static $defaults = null;

	/** @var array panel id => callable returning sections. */
	private static $panels = array();

	public static function register( $panel, $callback ) {
		self::$panels[ $panel ] = $callback;
		self::$defaults         = null;
	}

	public static function sections( $panel ) {
		return isset( self::$panels[ $panel ] ) ? (array) call_user_func( self::$panels[ $panel ] ) : array();
	}

	/* ------------------------------------------------------------------ storage */

	public static function defaults() {
		if ( null === self::$defaults ) {
			self::$defaults = array();
			foreach ( array_keys( self::$panels ) as $panel ) {
				foreach ( self::all_fields( $panel ) as $id => $f ) {
					self::$defaults[ $id ] = array( $f['store'], isset( $f['default'] ) ? $f['default'] : '' );
				}
			}
		}
		return self::$defaults;
	}

	/** All storable fields of a section (skips layout-only types). */
	public static function section_fields( $sec ) {
		$out = array();
		foreach ( (array) $sec['subs'] as $sub ) {
			foreach ( (array) $sub['fields'] as $f ) {
				if ( ! empty( $f['id'] ) && ! in_array( $f['type'], array( 'group', 'info', 'link', 'html' ), true ) ) {
					if ( ! isset( $f['store'] ) && isset( $sub['store'] ) ) {
						$f['store'] = $sub['store'];
					}
					$out[] = $f;
				}
			}
		}
		return $out;
	}

	public static function get( $id, $fallback = null ) {
		$d     = self::defaults();
		$store = isset( $d[ $id ] ) ? $d[ $id ][0] : 'opt';
		$def   = null !== $fallback ? $fallback : ( isset( $d[ $id ] ) ? $d[ $id ][1] : '' );
		if ( 'mod' === $store ) {
			return get_theme_mod( 'rasta_' . $id, $def );
		}
		$opts = get_option( Rasta_Settings::OPTION, array() );
		return ( is_array( $opts ) && array_key_exists( $id, $opts ) ) ? $opts[ $id ] : $def;
	}

	/**
	 * Write many values. $values: id => [ store, value ]; a null value deletes.
	 */
	public static function put( $values ) {
		$opts    = get_option( Rasta_Settings::OPTION, array() );
		$opts    = is_array( $opts ) ? $opts : array();
		$touched = false;
		foreach ( $values as $id => $pair ) {
			list( $store, $v ) = $pair;
			if ( 'mod' === $store ) {
				if ( null === $v ) {
					remove_theme_mod( 'rasta_' . $id );
				} else {
					set_theme_mod( 'rasta_' . $id, $v );
				}
				continue;
			}
			if ( null === $v ) {
				unset( $opts[ $id ] );
			} else {
				$opts[ $id ] = $v;
			}
			$touched = true;
		}
		if ( $touched ) {
			Rasta_Settings::$raw = true;
			update_option( Rasta_Settings::OPTION, $opts );
			Rasta_Settings::$raw = false;
		}
	}

	/* ------------------------------------------------------------- sanitizing */

	public static function options( $f ) {
		if ( empty( $f['options'] ) ) {
			return array();
		}
		return is_callable( $f['options'] ) ? (array) call_user_func( $f['options'] ) : (array) $f['options'];
	}

	public static function sanitize( $f, $v ) {
		$def = isset( $f['default'] ) ? $f['default'] : '';
		if ( ! empty( $f['responsive'] ) ) {
			$out = array();
			$sub = array_merge( $f, array( 'responsive' => false ) );
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$sub['default'] = is_array( $def ) && isset( $def[ $dev ] ) ? $def[ $dev ] : '';
				$out[ $dev ]    = self::sanitize( $sub, is_array( $v ) && isset( $v[ $dev ] ) ? $v[ $dev ] : '' );
			}
			return $out;
		}
		switch ( $f['type'] ) {
			case 'switch':
				return $v ? 1 : 0;
			case 'select':
			case 'buttons':
			case 'images':
				$opts = self::options( $f );
				if ( '' === $v && ! array_key_exists( '', $opts ) ) {
					return $def;
				}
				return array_key_exists( (string) $v, $opts ) ? ( is_int( $def ) ? (int) $v : (string) $v ) : $def;
			case 'multi':
			case 'sortable':
				$opts = self::options( $f );
				$out  = array();
				foreach ( (array) $v as $k ) {
					$k = sanitize_text_field( (string) $k );
					if ( '' !== $k && ( empty( $opts ) || array_key_exists( $k, $opts ) ) ) {
						$out[] = $k;
					}
				}
				return array_values( array_unique( $out ) );
			case 'number':
			case 'slider':
				if ( '' === $v || null === $v || is_array( $v ) ) {
					return '';
				}
				$n = (float) str_replace( ',', '.', (string) $v );
				if ( isset( $f['min'] ) ) {
					$n = max( (float) $f['min'], $n );
				}
				if ( isset( $f['max'] ) ) {
					$n = min( (float) $f['max'], $n );
				}
				return ( floor( $n ) === $n ) ? (int) $n : $n;
			case 'color':
				return self::color( $v );
			case 'image':
			case 'url':
				return esc_url_raw( is_string( $v ) ? $v : '' );
			case 'page':
			case 'post':
				return absint( $v );
			case 'textarea':
				return sanitize_textarea_field( is_string( $v ) ? $v : '' );
			case 'wysiwyg':
				return wp_kses_post( is_string( $v ) ? $v : '' );
			case 'code':
				$v = is_string( $v ) ? $v : '';
				return current_user_can( 'unfiltered_html' ) ? $v : wp_strip_all_tags( $v );
			case 'bg':
				$v = is_array( $v ) ? $v : array();
				return array(
					'color' => self::color( isset( $v['color'] ) ? $v['color'] : '' ),
					'image' => esc_url_raw( isset( $v['image'] ) ? $v['image'] : '' ),
				);
			case 'spacing':
				$out = array();
				foreach ( array( 't', 'r', 'b', 'l' ) as $k ) {
					$out[ $k ] = is_array( $v ) && isset( $v[ $k ] ) && '' !== $v[ $k ] ? (float) $v[ $k ] : '';
				}
				return $out;
			case 'typography':
				$v = is_array( $v ) ? $v : array();
				$t = isset( $v['transform'] ) ? $v['transform'] : '';
				return array(
					'family'    => sanitize_text_field( isset( $v['family'] ) ? $v['family'] : '' ),
					'weight'    => preg_replace( '/[^0-9]/', '', isset( $v['weight'] ) ? (string) $v['weight'] : '' ),
					'transform' => in_array( $t, array( 'none', 'uppercase', 'lowercase', 'capitalize' ), true ) ? $t : '',
					'size'      => isset( $v['size'] ) && '' !== $v['size'] ? (float) $v['size'] : '',
					'lh'        => isset( $v['lh'] ) && '' !== $v['lh'] ? (float) $v['lh'] : '',
					'color'     => self::color( isset( $v['color'] ) ? $v['color'] : '' ),
					'hover'     => self::color( isset( $v['hover'] ) ? $v['hover'] : '' ),
				);
			case 'repeater':
				$out = array();
				foreach ( array_values( (array) $v ) as $row ) {
					if ( ! is_array( $row ) ) {
						continue;
					}
					$clean = array();
					foreach ( $f['fields'] as $sf ) {
						$clean[ $sf['id'] ] = self::sanitize( $sf, isset( $row[ $sf['id'] ] ) ? $row[ $sf['id'] ] : ( 'switch' === $sf['type'] ? 0 : '' ) );
					}
					$out[] = $clean;
				}
				return array_slice( $out, 0, 100 );
			default:
				return sanitize_text_field( is_scalar( $v ) ? (string) $v : '' );
		}
	}

	public static function color( $v ) {
		$v = trim( is_string( $v ) ? $v : '' );
		if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $v ) ) {
			return $v;
		}
		if ( preg_match( '/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*(0|1|0?\.\d+)\s*)?\)$/', $v ) ) {
			return $v;
		}
		return '';
	}

	/* --------------------------------------------------------------- rendering */

	public static function enqueue() {
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		$css = wp_enqueue_code_editor( array( 'type' => 'text/css' ) );
		wp_enqueue_style( 'rasta-panel', RASTA_CORE_URL . 'assets/panel.css', array(), RASTA_CORE_VERSION );
		wp_enqueue_script( 'rasta-panel', RASTA_CORE_URL . 'assets/panel.js', array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker' ), RASTA_CORE_VERSION, true );
		wp_localize_script(
			'rasta-panel',
			'rastaPanel',
			array(
				'codeCss'  => $css,
				'codeJs'   => wp_get_code_editor_settings( array( 'type' => 'text/javascript' ) ),
				'choose'   => __( 'Choose image', 'rasta-core' ),
				'noResult' => __( 'Nothing found.', 'rasta-core' ),
				'confirm'  => __( 'Are you sure?', 'rasta-core' ),
			)
		);
	}

	/**
	 * Render the fields of one subsection (inside a <form>). Groups become grey boxes.
	 */
	public static function render_fields( $fields, $store ) {
		$open = false;
		foreach ( $fields as $f ) {
			if ( 'group' === $f['type'] ) {
				if ( $open ) {
					echo '</div>';
				}
				echo '<h3 class="rp-group-title">' . esc_html( $f['title'] ) . '</h3><div class="rp-group">';
				$open = true;
				continue;
			}
			if ( 'html' === $f['type'] ) {
				call_user_func( $f['render'] );
				continue;
			}
			$s = isset( $f['store'] ) ? $f['store'] : $store;
			self::row( $f, 'rp[' . ( isset( $f['id'] ) ? $f['id'] : '' ) . ']', empty( $f['id'] ) ? '' : self::get( $f['id'] ), $s );
		}
		if ( $open ) {
			echo '</div>';
		}
	}

	public static function row( $f, $name, $value, $store = 'opt' ) {
		$attrs = '';
		if ( ! empty( $f['requires'] ) ) {
			$attrs = ' data-requires="' . esc_attr( wp_json_encode( $f['requires'] ) ) . '"';
		}
		$fid  = isset( $f['id'] ) ? $f['id'] : '';
		$wide = in_array( $f['type'], array( 'wysiwyg', 'code', 'repeater', 'images', 'info', 'typography', 'sortable' ), true ) ? ' rp-wide' : '';
		echo '<div class="rp-field rp-t-' . esc_attr( $f['type'] ) . esc_attr( $wide ) . '" id="' . esc_attr( 'rp-' . $fid ) . '" data-id="' . esc_attr( $fid ) . '"' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr above.
		if ( 'info' === $f['type'] ) {
			echo '<div class="rp-info rp-info-' . esc_attr( isset( $f['style'] ) ? $f['style'] : 'blue' ) . '">' . wp_kses_post( $f['title'] ) . '</div></div>';
			return;
		}
		echo '<div class="rp-label"><label>' . esc_html( $f['title'] ) . '</label>';
		if ( ! empty( $f['badge'] ) ) {
			echo ' <span class="rp-badge">' . esc_html( $f['badge'] ) . '</span>';
		}
		if ( ! empty( $f['responsive'] ) ) {
			echo ' <span class="rp-devices">';
			foreach ( array( 'd' => array( 'desktop', __( 'Desktop', 'rasta-core' ) ), 't' => array( 'tablet', __( 'Tablet', 'rasta-core' ) ), 'm' => array( 'smartphone', __( 'Mobile', 'rasta-core' ) ) ) as $dev => $d ) {
				echo '<button type="button" class="' . ( 'd' === $dev ? 'is-active' : '' ) . '" data-dev="' . esc_attr( $dev ) . '" title="' . esc_attr( $d[1] ) . '"><span class="dashicons dashicons-' . esc_attr( $d[0] ) . '"></span></button>';
			}
			echo '</span>';
		}
		echo '</div><div class="rp-control">';
		if ( ! empty( $f['responsive'] ) ) {
			$sub = array_merge( $f, array( 'responsive' => false ) );
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$v = is_array( $value ) ? ( isset( $value[ $dev ] ) ? $value[ $dev ] : '' ) : ( 'd' === $dev ? $value : '' );
				echo '<div class="rp-dev" data-dev="' . esc_attr( $dev ) . '"' . ( 'd' === $dev ? '' : ' hidden' ) . '>';
				self::control( $sub, $name . '[' . $dev . ']', $v );
				echo '</div>';
			}
		} else {
			self::control( $f, $name, $value );
		}
		if ( ! empty( $f['desc'] ) ) {
			echo '<p class="rp-desc">' . wp_kses_post( $f['desc'] ) . '</p>';
		}
		echo '</div></div>';
	}

	public static function control( $f, $name, $value ) {
		$id   = 'rpc-' . substr( md5( $name ), 0, 10 );
		$type = $f['type'];
		switch ( $type ) {
			case 'switch':
				echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0"><label class="rp-switch"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( (int) $value, 1, false ) . '><span class="rp-slider" aria-hidden="true"></span><span class="rp-on">' . esc_html__( 'Yes', 'rasta-core' ) . '</span><span class="rp-off">' . esc_html__( 'No', 'rasta-core' ) . '</span></label>';
				break;
			case 'select':
			case 'page':
				$opts = 'page' === $type ? self::pages() : self::options( $f );
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $opts as $k => $label ) {
					echo '<option value="' . esc_attr( $k ) . '" ' . selected( (string) $value, (string) $k, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
				break;
			case 'buttons':
			case 'images':
				echo '<div class="rp-choices rp-' . esc_attr( $type ) . '" role="radiogroup">';
				foreach ( self::options( $f ) as $k => $label ) {
					$thumb = 'images' === $type ? '<span class="rp-thumb" data-k="' . esc_attr( $k ) . '" aria-hidden="true"><i></i><i></i><i></i><i></i></span>' : '';
					echo '<label class="' . ( (string) $value === (string) $k ? 'is-active' : '' ) . '"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $k ) . '" ' . checked( (string) $value, (string) $k, false ) . '>' . $thumb . '<span>' . esc_html( $label ) . '</span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $thumb is escaped above.
				}
				echo '</div>';
				break;
			case 'multi':
				$opts = self::options( $f );
				echo '<input type="hidden" name="' . esc_attr( $name ) . '[]" value=""><select multiple class="rp-multi" name="' . esc_attr( $name ) . '[]" size="' . esc_attr( min( 8, max( 3, count( $opts ) ) ) ) . '">';
				foreach ( $opts as $k => $label ) {
					echo '<option value="' . esc_attr( $k ) . '" ' . selected( in_array( (string) $k, array_map( 'strval', (array) $value ), true ), true, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
				break;
			case 'sortable':
				$opts  = self::options( $f );
				$value = array_values( array_intersect( array_map( 'strval', (array) $value ), array_map( 'strval', array_keys( $opts ) ) ) );
				echo '<input type="hidden" name="' . esc_attr( $name ) . '[]" value=""><ul class="rp-sortable">';
				foreach ( array_merge( $value, array_diff( array_map( 'strval', array_keys( $opts ) ), $value ) ) as $k ) {
					echo '<li><span class="dashicons dashicons-menu" aria-hidden="true"></span><label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $k ) . '" ' . checked( in_array( $k, $value, true ), true, false ) . '> ' . esc_html( $opts[ $k ] ) . '</label></li>';
				}
				echo '</ul>';
				break;
			case 'number':
				echo '<input type="number" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . self::minmax( $f ) . '>' . ( ! empty( $f['unit'] ) ? ' <span class="rp-unit">' . esc_html( $f['unit'] ) . '</span>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'slider':
				echo '<div class="rp-range"><input type="range" aria-hidden="true" tabindex="-1"' . self::minmax( $f ) . ' value="' . esc_attr( $value ) . '"><input type="number" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . self::minmax( $f ) . '>' . ( ! empty( $f['unit'] ) ? '<span class="rp-unit">' . esc_html( $f['unit'] ) . '</span>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'color':
				echo '<input type="text" class="rp-color" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				break;
			case 'image':
				self::media( $name, $value );
				break;
			case 'bg':
				$value = is_array( $value ) ? $value : array();
				echo '<div class="rp-bg"><input type="text" class="rp-color" name="' . esc_attr( $name ) . '[color]" value="' . esc_attr( isset( $value['color'] ) ? $value['color'] : '' ) . '">';
				self::media( $name . '[image]', isset( $value['image'] ) ? $value['image'] : '' );
				echo '</div>';
				break;
			case 'textarea':
				echo '<textarea rows="' . esc_attr( isset( $f['rows'] ) ? $f['rows'] : 4 ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" placeholder="' . esc_attr( isset( $f['placeholder'] ) ? $f['placeholder'] : '' ) . '">' . esc_textarea( $value ) . '</textarea>';
				break;
			case 'code':
				echo '<textarea class="rp-code" data-mode="' . esc_attr( isset( $f['mode'] ) ? $f['mode'] : 'css' ) . '" rows="14" dir="ltr" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
				break;
			case 'wysiwyg':
				if ( false !== strpos( $name, '__i__' ) ) {
					echo '<textarea rows="4" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
					break;
				}
				wp_editor(
					(string) $value,
					$id,
					array(
						'textarea_name' => $name,
						'textarea_rows' => 6,
						'media_buttons' => true,
						'teeny'         => true,
					)
				);
				break;
			case 'spacing':
				$value = is_array( $value ) ? $value : array();
				echo '<div class="rp-spacing">';
				foreach ( array( 't' => __( 'Top', 'rasta-core' ), 'r' => __( 'Right', 'rasta-core' ), 'b' => __( 'Bottom', 'rasta-core' ), 'l' => __( 'Left', 'rasta-core' ) ) as $k => $label ) {
					echo '<label><input type="number" name="' . esc_attr( $name . '[' . $k . ']' ) . '" value="' . esc_attr( isset( $value[ $k ] ) ? $value[ $k ] : '' ) . '"><small>' . esc_html( $label ) . '</small></label>';
				}
				echo '<span class="rp-unit">px</span></div>';
				break;
			case 'typography':
				self::typography( $f, $name, is_array( $value ) ? $value : array() );
				break;
			case 'repeater':
				echo '<div class="rp-repeater">';
				foreach ( array_values( (array) $value ) as $i => $row ) {
					self::repeater_row( $f, $name, $i, (array) $row );
				}
				echo '<template>';
				self::repeater_row( $f, $name, '__i__', array() );
				echo '</template><button type="button" class="button rp-add">+ ' . esc_html( isset( $f['add'] ) ? $f['add'] : __( 'Add item', 'rasta-core' ) ) . '</button></div>';
				break;
			case 'password':
				echo '<input type="password" class="regular-text" autocomplete="new-password" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="" placeholder="' . esc_attr( $value ? '••••••••' : '' ) . '">';
				break;
			case 'link':
				echo '<a class="button" href="' . esc_url( $f['url'] ) . '">' . esc_html( $f['label'] ) . '</a>';
				break;
			default:
				echo '<input type="' . ( 'url' === $type ? 'url' : 'text' ) . '" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( is_scalar( $value ) ? $value : '' ) . '" placeholder="' . esc_attr( isset( $f['placeholder'] ) ? $f['placeholder'] : '' ) . '">';
		}
	}

	private static function typography( $f, $name, $value ) {
		$g = function ( $k ) use ( $value ) {
			return isset( $value[ $k ] ) ? (string) $value[ $k ] : '';
		};
		echo '<div class="rp-typo"><label>' . esc_html__( 'Font family', 'rasta-core' ) . '<select name="' . esc_attr( $name ) . '[family]">';
		foreach ( self::fonts() as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $g( 'family' ), (string) $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></label><label>' . esc_html__( 'Weight', 'rasta-core' ) . '<select name="' . esc_attr( $name ) . '[weight]"><option value="">—</option>';
		foreach ( array( 100, 200, 300, 400, 500, 600, 700, 800, 900 ) as $w ) {
			echo '<option value="' . esc_attr( $w ) . '" ' . selected( $g( 'weight' ), (string) $w, false ) . '>' . esc_html( $w ) . '</option>';
		}
		echo '</select></label><label>' . esc_html__( 'Text transform', 'rasta-core' ) . '<select name="' . esc_attr( $name ) . '[transform]"><option value="">—</option>';
		foreach ( array( 'none', 'uppercase', 'lowercase', 'capitalize' ) as $t ) {
			echo '<option value="' . esc_attr( $t ) . '" ' . selected( $g( 'transform' ), $t, false ) . '>' . esc_html( $t ) . '</option>';
		}
		echo '</select></label>';
		echo '<label>' . esc_html__( 'Font size (px)', 'rasta-core' ) . '<input type="number" step="0.5" min="0" name="' . esc_attr( $name ) . '[size]" value="' . esc_attr( $g( 'size' ) ) . '"></label>';
		echo '<label>' . esc_html__( 'Line height', 'rasta-core' ) . '<input type="number" step="0.05" min="0" name="' . esc_attr( $name ) . '[lh]" value="' . esc_attr( $g( 'lh' ) ) . '"></label>';
		echo '<label>' . esc_html__( 'Color', 'rasta-core' ) . '<input type="text" class="rp-color" name="' . esc_attr( $name ) . '[color]" value="' . esc_attr( $g( 'color' ) ) . '"></label>';
		if ( ! empty( $f['hover'] ) ) {
			echo '<label>' . esc_html__( 'Hover color', 'rasta-core' ) . '<input type="text" class="rp-color" name="' . esc_attr( $name ) . '[hover]" value="' . esc_attr( $g( 'hover' ) ) . '"></label>';
		}
		echo '</div>';
	}

	private static function repeater_row( $f, $name, $i, $row ) {
		$title = isset( $f['item'] ) ? $f['item'] : __( 'Item', 'rasta-core' );
		echo '<details class="rp-row"' . ( '__i__' === $i ? ' open' : '' ) . '><summary><span class="rp-row-title">' . esc_html( $title ) . ' <b>' . esc_html( '__i__' === $i ? '' : (string) ( $i + 1 ) ) . '</b></span><button type="button" class="button-link rp-del">' . esc_html__( 'Delete', 'rasta-core' ) . '</button></summary><div class="rp-row-body">';
		foreach ( $f['fields'] as $sf ) {
			$v = isset( $row[ $sf['id'] ] ) ? $row[ $sf['id'] ] : ( isset( $sf['default'] ) ? $sf['default'] : '' );
			echo '<div class="rp-sub"><label>' . esc_html( $sf['title'] ) . '</label>';
			self::control( $sf, $name . '[' . $i . '][' . $sf['id'] . ']', $v );
			echo '</div>';
		}
		echo '</div></details>';
	}

	private static function media( $name, $value ) {
		$value = is_string( $value ) ? $value : '';
		echo '<span class="rp-media"><img src="' . esc_url( $value ) . '" alt=""' . ( $value ? '' : ' hidden' ) . '><input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"><button type="button" class="button rp-upload"><span class="dashicons dashicons-upload" aria-hidden="true"></span> ' . esc_html__( 'Upload', 'rasta-core' ) . '</button> <button type="button" class="button-link rp-clear"' . ( $value ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'rasta-core' ) . '</button></span>';
	}

	private static function minmax( $f ) {
		$out = '';
		foreach ( array( 'min', 'max', 'step' ) as $k ) {
			if ( isset( $f[ $k ] ) ) {
				$out .= ' ' . $k . '="' . esc_attr( $f[ $k ] ) . '"';
			}
		}
		return $out;
	}

	public static function pages() {
		$out = array( 0 => __( '— Select —', 'rasta-core' ) );
		foreach ( get_pages( array( 'number' => 300 ) ) as $p ) {
			$out[ $p->ID ] = $p->post_title;
		}
		return $out;
	}

	public static function fonts() {
		$out = array(
			''          => __( '— Default —', 'rasta-core' ),
			'Vazirmatn' => 'Vazirmatn',
			'system'    => __( 'System font', 'rasta-core' ),
			'Tahoma'    => 'Tahoma',
			'Arial'     => 'Arial',
			'Georgia'   => 'Georgia',
		);
		foreach ( (array) get_theme_mod( 'rasta_custom_fonts', array() ) as $font ) {
			if ( is_array( $font ) && ! empty( $font['name'] ) ) {
				$out[ $font['name'] ] = $font['name'];
			}
		}
		foreach ( array_filter( array_map( 'trim', explode( ',', (string) get_theme_mod( 'rasta_adobe_families', '' ) ) ) ) as $family ) {
			$out[ $family ] = $family . ' (Adobe)';
		}
		return apply_filters( 'rasta_panel_fonts', $out );
	}

	/* ------------------------------------------------------------------ saving */

	/**
	 * Save posted values for the given fields only (unknown keys are ignored).
	 */
	public static function save_fields( $fields, $store, $posted ) {
		$values = array();
		foreach ( $fields as $f ) {
			if ( empty( $f['id'] ) || in_array( $f['type'], array( 'group', 'info', 'link', 'html' ), true ) ) {
				continue;
			}
			$s   = isset( $f['store'] ) ? $f['store'] : $store;
			$raw = isset( $posted[ $f['id'] ] ) ? $posted[ $f['id'] ] : ( 'switch' === $f['type'] ? 0 : '' );
			if ( 'password' === $f['type'] && '' === $raw ) {
				continue; // An empty password field keeps the stored secret.
			}
			$values[ $f['id'] ] = array( $s, self::sanitize( $f, $raw ) );
		}
		self::put( $values );
	}

	/** Every storable field of a panel keyed by id, with its resolved store. */
	public static function all_fields( $panel ) {
		$out = array();
		foreach ( self::sections( $panel ) as $sec ) {
			$store = isset( $sec['store'] ) ? $sec['store'] : 'opt';
			foreach ( self::section_fields( $sec ) as $f ) {
				$f['store']      = isset( $f['store'] ) ? $f['store'] : $store;
				$out[ $f['id'] ] = $f;
			}
		}
		return $out;
	}

	public static function export( $panel ) {
		$out = array();
		foreach ( self::all_fields( $panel ) as $id => $f ) {
			if ( 'password' !== $f['type'] ) {
				$out[ $id ] = self::get( $id );
			}
		}
		return $out;
	}

	public static function import( $panel, $data ) {
		$values = array();
		foreach ( self::all_fields( $panel ) as $id => $f ) {
			if ( array_key_exists( $id, $data ) && 'password' !== $f['type'] ) {
				$values[ $id ] = array( $f['store'], self::sanitize( $f, $data[ $id ] ) );
			}
		}
		self::put( $values );
		return count( $values );
	}

	public static function reset( $panel ) {
		$values = array();
		foreach ( self::all_fields( $panel ) as $id => $f ) {
			$values[ $id ] = array( $f['store'], null );
		}
		self::put( $values );
	}

	/** Flat search index: [ title, section, subsection, url ]. */
	public static function index( $panel, $url_cb ) {
		$out = array();
		foreach ( self::sections( $panel ) as $sid => $sec ) {
			foreach ( $sec['subs'] as $bid => $sub ) {
				$url   = call_user_func( $url_cb, $sid, $bid );
				$out[] = array( $sub['title'], $sec['title'], '', $url );
				foreach ( $sub['fields'] as $f ) {
					if ( ! empty( $f['title'] ) && ! in_array( $f['type'], array( 'info', 'html' ), true ) ) {
						$out[] = array( wp_strip_all_tags( $f['title'] ), $sec['title'], $sub['title'], $url . ( empty( $f['id'] ) ? '' : '#rp-' . $f['id'] ) );
					}
				}
			}
		}
		return $out;
	}
}

/**
 * Field builder: rasta_f( 'switch', 'id', 'Title', default, [ extra ] ).
 */
function rasta_f( $type, $id, $title, $default = '', $extra = array() ) {
	return array_merge(
		array(
			'type'    => $type,
			'id'      => $id,
			'title'   => $title,
			'default' => $default,
		),
		$extra
	);
}

/** Group heading (starts a grey box). */
function rasta_g( $title ) {
	return array(
		'type'  => 'group',
		'id'    => '',
		'title' => $title,
	);
}

/** Info notice (blue | yellow | red). */
function rasta_i( $html, $style = 'blue' ) {
	return array(
		'type'  => 'info',
		'id'    => '',
		'title' => $html,
		'style' => $style,
	);
}

/**
 * Read a panel value (theme settings or dashboard) falling back to its schema default.
 */
function rasta_ts( $id, $fallback = null ) {
	return Rasta_Panel::get( $id, $fallback );
}

/**
 * Responsive value for one device (d|t|m); falls back to desktop.
 */
function rasta_ts_dev( $id, $dev = 'd' ) {
	$v = rasta_ts( $id );
	if ( ! is_array( $v ) ) {
		return $v;
	}
	return ( isset( $v[ $dev ] ) && '' !== $v[ $dev ] ) ? $v[ $dev ] : ( isset( $v['d'] ) ? $v['d'] : '' );
}
