<?php
/**
 * Rasta → Switch from WoodMart: copies WoodMart's site-wide settings into Rasta's settings once.
 * Each step can be chosen; the values it replaces are kept so "Undo" puts them back.
 * Loaded by modules/woodmart.php.
 */

defined( 'ABSPATH' ) || exit;

/** Import steps: key => [ label, description ]. */
function rasta_wd_import_steps() {
	return array(
		'header'   => array( __( 'Header', 'rasta-core' ), __( 'Rebuilds WoodMart’s main header (logo, menu, search, cart, HTML blocks, row colours and heights) in Appearance → Header builder and makes it the default.', 'rasta-core' ) ),
		'menus'    => array( __( 'Menu locations and logo', 'rasta-core' ), __( 'WoodMart’s main and mobile menus become Rasta’s primary and mobile menus; the header logo becomes the site logo.', 'rasta-core' ) ),
		'footer'   => array( __( 'Footer', 'rasta-core' ), __( 'The footer HTML block, the pre-footer and the copyright text.', 'rasta-core' ) ),
		'colors'   => array( __( 'Colours', 'rasta-core' ), __( 'Primary, text, heading and page background colours, and the mobile browser bar colour.', 'rasta-core' ) ),
		'sidebars' => array( __( 'Shop sidebar', 'rasta-core' ), __( 'Puts the widgets of WoodMart’s shop sidebar back into Rasta’s shop filters area (WordPress moves them to the blog sidebar when the theme changes).', 'rasta-core' ) ),
		'css'      => array( __( 'Custom CSS', 'rasta-core' ), __( 'Adds WoodMart’s custom CSS to Appearance → Customize → Additional CSS. Rules aimed at WoodMart’s own classes stop matching; the rest keep working.', 'rasta-core' ) ),
	);
}

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'rasta', __( 'Switch from WoodMart', 'rasta-core' ), __( 'Switch from WoodMart', 'rasta-core' ), 'manage_options', 'rasta-woodmart', 'rasta_wd_import_page' );
	},
	30
);

/** WoodMart's theme mods (child theme first; they are stored per theme). */
function rasta_wd_old_mods() {
	foreach ( array( 'theme_mods_woodmart-child', 'theme_mods_woodmart' ) as $opt ) {
		$m = get_option( $opt );
		if ( is_array( $m ) && ( ! empty( $m['nav_menu_locations'] ) || ! empty( $m['sidebars_widgets'] ) ) ) {
			return $m;
		}
	}
	return array();
}

/** WoodMart header (builder structure) shown on most pages. */
function rasta_wd_old_header() {
	$id = get_option( 'whb_main_header' );
	$id = $id ? $id : rasta_wd_opt( 'default_header', 'default_header' );
	$h  = get_option( 'whb_' . $id );
	return is_array( $h ) && ! empty( $h['structure'] ) ? $h : null;
}

/** A WoodMart builder parameter value ({ value: … } or plain). */
function rasta_wd_param( $el, $key, $def = '' ) {
	if ( ! isset( $el['params'][ $key ] ) ) {
		return $def;
	}
	$p = $el['params'][ $key ];
	return is_array( $p ) && array_key_exists( 'value', $p ) ? $p['value'] : $p;
}

/** Nav menu term id from WoodMart's menu_id parameter (slug, maybe URL-encoded, or id). */
function rasta_wd_menu_id( $raw ) {
	if ( is_numeric( $raw ) ) {
		return (int) $raw;
	}
	$menu = wp_get_nav_menu_object( rawurldecode( (string) $raw ) );
	return $menu ? (int) $menu->term_id : 0;
}

/**
 * WoodMart header → Rasta header. Returns [ header array, notes[], menus { primary, mobile }, logo id ].
 */
function rasta_wd_convert_header( $wd ) {
	$h        = rasta_hb_defaults();
	$h['id']  = '';
	$h['name'] = isset( $wd['name'] ) ? sprintf( /* translators: %s: header name */ __( '%s (from WoodMart)', 'rasta-core' ), $wd['name'] ) : __( 'Header from WoodMart', 'rasta-core' );
	$h['rows'] = rasta_hb_empty_rows();
	$h['row_opts'] = array();
	$h['sticky']   = false;
	$notes    = array();
	$menus    = array();
	$logo     = 0;
	$count    = array();
	$same     = array();
	$rowmap   = array(
		'top-bar'        => 'top',
		'general-header' => 'main',
		'header-bottom'  => 'bottom',
	);
	$typemap  = array(
		'logo'         => 'logo',
		'mainmenu'     => 'menu',
		'menu'         => 'menu',
		'search'       => 'search',
		'mobilesearch' => 'search',
		'cart'         => 'cart',
		'wishlist'     => 'wishlist',
		'compare'      => 'compare',
		'my-account'   => 'account',
		'account'      => 'account',
		'burger'       => 'mobile_toggle',
		'htmlblock'    => 'html_block',
		'text'         => 'text',
		'button'       => 'button',
		'social'       => 'social',
		'divider'      => 'divider',
		'space'        => 'space',
		'categories'   => 'categories',
	);
	$main_bg  = '';
	foreach ( (array) $wd['structure']['content'] as $row ) {
		$rid = isset( $row['id'] ) ? $row['id'] : '';
		if ( ! isset( $rowmap[ $rid ] ) ) {
			continue;
		}
		$r      = $rowmap[ $rid ];
		$bg     = rasta_wd_param( $row, 'background', array() );
		$bg     = is_array( $bg ) && isset( $bg['background-color'] ) ? $bg['background-color'] : '';
		$alpha  = is_array( $bg ) && isset( $bg['a'] ) ? (float) $bg['a'] : 1;
		$hex    = $alpha > 0 ? rasta_wd_hex( $bg ) : '';
		$height = absint( rasta_wd_param( $row, 'height', 0 ) );
		foreach ( array( 'desktop', 'mobile' ) as $device ) {
			$h['row_opts'][ $device ][ $r ] = array(
				'hidden' => (bool) rasta_wd_param( $row, 'desktop' === $device ? 'hide_desktop' : 'hide_mobile', false ),
				'full'   => false,
				'bg'     => $hex,
				'color'  => 'light' === rasta_wd_param( $row, 'color_scheme', '' ) ? '#ffffff' : '',
				'height' => min( 300, 'desktop' === $device ? $height : absint( rasta_wd_param( $row, 'mobile_height', $height ) ) ),
			);
		}
		if ( 'main' === $r && $hex ) {
			$main_bg = $hex;
		}
		if ( 'top' === $r && $hex ) {
			$h['top_bg'] = $hex;
		}
		if ( rasta_wd_param( $row, 'sticky', false ) ) {
			$h['sticky'] = true;
		}
		$single = '1' === (string) rasta_wd_param( $row, 'row_columns', '3' );
		$cols   = array(
			'desktop' => array(),
			'mobile'  => array(),
		);
		foreach ( (array) ( isset( $row['content'] ) ? $row['content'] : array() ) as $col ) {
			$mobile                 = ! empty( $col['mobile_only'] ) || false !== strpos( isset( $col['id'] ) ? $col['id'] : '', 'mobile' );
			$cols[ $mobile ? 'mobile' : 'desktop' ][] = $col;
		}
		foreach ( $cols as $device => $list ) {
			$names = $single ? array( 'center' ) : array( 'start', 'center', 'end' );
			foreach ( $list as $i => $col ) {
				if ( ! isset( $names[ $i ] ) ) {
					break;
				}
				foreach ( (array) ( isset( $col['content'] ) ? $col['content'] : array() ) as $el ) {
					$type = strtolower( isset( $el['type'] ) ? $el['type'] : '' );
					if ( ! isset( $typemap[ $type ] ) ) {
						/* translators: %s: WoodMart header element type */
						$notes[] = sprintf( __( 'Header element “%s” has no Rasta equivalent and was left out.', 'rasta-core' ), $type );
						continue;
					}
					$key = $typemap[ $type ];
					if ( 'menu' === $key ) {
						$mid = rasta_wd_menu_id( rasta_wd_param( $el, 'menu_id', '' ) );
						if ( empty( $menus['primary'] ) || $menus['primary'] === $mid ) {
							$menus['primary'] = $mid;
						} else {
							$key              = 'secondary_menu';
							$menus['secondary'] = $mid;
						}
					}
					if ( 'mobile_toggle' === $key ) {
						$mid = rasta_wd_menu_id( rasta_wd_param( $el, 'menu_id', '' ) );
						if ( $mid ) {
							$menus['mobile'] = $mid;
						}
					}
					if ( 'search' === $key && 'desktop' === $device ) {
						// WoodMart: form, or an icon opening a full-screen / dropdown search.
						$h['search'] = 'form' === rasta_wd_param( $el, 'display', 'full-screen' ) ? 'form' : 'icon';
					}
					if ( 'logo' === $key ) {
						$w = absint( rasta_wd_param( $el, 'width', 0 ) );
						if ( $w ) {
							$h[ 'desktop' === $device ? 'logo_w' : 'logo_w_sm' ] = $w;
						}
					}
					if ( 'logo' === $key && ! $logo ) {
						$img  = rasta_wd_param( $el, 'image', array() );
						$logo = is_array( $img ) && ! empty( $img['id'] ) ? (int) $img['id'] : 0;
					}
					// Element settings: the first copy uses the header fields, later copies get their own.
					$fields = array();
					if ( 'html_block' === $key ) {
						$fields['block'] = absint( rasta_wd_param( $el, 'block_id', 0 ) );
					} elseif ( 'text' === $key ) {
						$fields['text'] = (string) rasta_wd_param( $el, 'content', '' );
					} elseif ( 'button' === $key ) {
						$fields['button_text'] = (string) rasta_wd_param( $el, 'title', '' );
						$link                  = rasta_wd_param( $el, 'link', array() );
						$fields['button_url']  = is_array( $link ) && isset( $link['url'] ) ? $link['url'] : '';
					}
					$n    = isset( $count[ $device ][ $key ] ) ? $count[ $device ][ $key ] + 1 : 1;
					$count[ $device ][ $key ] = $n;
					if ( in_array( $key, array( 'logo', 'menu', 'secondary_menu', 'search', 'cart', 'wishlist', 'compare', 'account', 'mobile_toggle', 'social', 'categories' ), true ) ) {
						if ( 1 < $n ) {
							continue; // One of each per device is enough.
						}
						$item = $key;
					} elseif ( $fields && isset( $same[ $key ][ wp_json_encode( $fields ) ] ) ) {
						$item = $same[ $key ][ wp_json_encode( $fields ) ]; // Same content on desktop and mobile: one element.
					} elseif ( $fields ) {
						$all  = isset( $count['all'][ $key ] ) ? $count['all'][ $key ] + 1 : 1;
						$count['all'][ $key ] = $all;
						$item = 1 === $all ? $key : $key . '~' . $all;
						if ( 1 === $all ) {
							$h = array_merge( $h, $fields );
						} else {
							$h['els'][ $item ] = $fields;
						}
						$same[ $key ][ wp_json_encode( $fields ) ] = $item;
					} else {
						$item = $key . ( 1 < $n ? '~' . $n : '' );
					}
					$h['rows'][ $device ][ $r ][ $names[ $i ] ][] = $item;
				}
			}
		}
	}
	$page_bg = rasta_wd_opt( 'pages-background', array() );
	$h['bg'] = $main_bg ? $main_bg : ( is_array( $page_bg ) && rasta_wd_hex( isset( $page_bg['color'] ) ? $page_bg['color'] : '' ) ? rasta_wd_hex( $page_bg['color'] ) : '#ffffff' );
	return array( rasta_hb_sanitize( $h ), array_values( array_unique( $notes ) ), $menus, $logo );
}

/** Run the chosen steps. Returns [ report lines, backup ]. */
function rasta_wd_import_run( $steps ) {
	$report = array();
	$backup = array(
		'mods'   => array(),
		'option' => array(),
	);
	$keep   = function ( $mod ) use ( &$backup ) {
		if ( ! array_key_exists( $mod, $backup['mods'] ) ) {
			$backup['mods'][ $mod ] = get_theme_mod( $mod, null );
		}
	};
	$set    = function ( $mod, $value ) use ( $keep ) {
		$keep( $mod );
		set_theme_mod( $mod, $value );
	};
	$old    = rasta_wd_old_mods();

	if ( in_array( 'header', $steps, true ) || in_array( 'menus', $steps, true ) ) {
		$wd = rasta_wd_old_header();
		if ( ! $wd ) {
			$report[] = __( 'No WoodMart header was found.', 'rasta-core' );
		} elseif ( ! function_exists( 'rasta_hb_sanitize' ) ) {
			$report[] = __( 'The header needs the Rasta theme to be active.', 'rasta-core' );
		} else {
			list( $h, $notes, $menus, $logo ) = rasta_wd_convert_header( $wd );
			if ( in_array( 'header', $steps, true ) ) {
				$headers = rasta_hb_headers();
				$headers[ $h['id'] ] = $h;
				$set( 'rasta_headers', $headers );
				$set( 'rasta_header_id', $h['id'] );
				/* translators: %s: header name */
				$report = array_merge( $report, array( sprintf( __( 'Header “%s” created and set as default.', 'rasta-core' ), $h['name'] ) ), $notes );
			}
			if ( in_array( 'menus', $steps, true ) ) {
				$locations = get_theme_mod( 'nav_menu_locations', array() );
				$locations = is_array( $locations ) ? $locations : array();
				$oldloc    = isset( $old['nav_menu_locations'] ) && is_array( $old['nav_menu_locations'] ) ? $old['nav_menu_locations'] : array();
				$menus    += array_filter(
					array(
						'primary' => isset( $oldloc['main-menu'] ) ? (int) $oldloc['main-menu'] : 0,
						'mobile'  => isset( $oldloc['mobile-menu'] ) ? (int) $oldloc['mobile-menu'] : 0,
					)
				);
				foreach ( array_filter( $menus ) as $loc => $menu_id ) {
					$locations[ $loc ] = (int) $menu_id;
				}
				$set( 'nav_menu_locations', $locations );
				$report[] = __( 'Menu locations set.', 'rasta-core' );
				if ( $logo && wp_attachment_is_image( $logo ) ) {
					$set( 'custom_logo', $logo );
					$report[] = __( 'Site logo set from the WoodMart header.', 'rasta-core' );
				}
			}
		}
	}

	if ( in_array( 'footer', $steps, true ) ) {
		$on = (bool) rasta_wd_opt( 'disable_footer', 1 ); // WoodMart's "Footer" switch; on = shown.
		$set( 'rasta_footer', $on ? 1 : 0 );
		if ( 'html_block' === rasta_wd_opt( 'footer_content_type' ) && rasta_wd_opt( 'footer_html_block' ) ) {
			$set( 'rasta_footer_type', 'block' );
			$set( 'rasta_footer_block', absint( rasta_wd_opt( 'footer_html_block' ) ) );
		}
		$fbg = rasta_wd_opt( 'footer-bar-bg', array() );
		$fbg = is_array( $fbg ) ? rasta_wd_hex( isset( $fbg['color'] ) ? $fbg['color'] : '' ) : '';
		if ( $fbg ) {
			$set( 'rasta_footer_bgset', array( 'color' => $fbg ) );
			$set( 'rasta_footer_bg', $fbg );
		}
		if ( in_array( rasta_wd_opt( 'footer-style' ), array( 'dark', 'light' ), true ) ) {
			$set( 'rasta_footer_scheme', rasta_wd_opt( 'footer-style' ) ); // Both mean the text colour.
		}
		$set( 'rasta_copyrights', rasta_wd_opt( 'disable_copyrights', 1 ) ? 1 : 0 );
		if ( '' !== (string) rasta_wd_opt( 'copyrights', '' ) ) {
			$set( 'rasta_footer_text', wp_kses_post( rasta_wd_opt( 'copyrights' ) ) );
		}
		if ( '' !== (string) rasta_wd_opt( 'copyrights2', '' ) ) {
			$set( 'rasta_footer_text2', wp_kses_post( rasta_wd_opt( 'copyrights2' ) ) );
		}
		if ( rasta_wd_opt( 'disable_prefooter' ) && 'html_block' === rasta_wd_opt( 'prefooter_content_type' ) && rasta_wd_opt( 'prefooter_html_block' ) ) {
			$set( 'rasta_prefooter_type', 'block' );
			$set( 'rasta_prefooter', absint( rasta_wd_opt( 'prefooter_html_block' ) ) );
		}
		$report[] = __( 'Footer settings copied.', 'rasta-core' );
	}

	if ( in_array( 'colors', $steps, true ) ) {
		$font  = rasta_wd_opt( 'text-font', array() );
		$title = rasta_wd_opt( 'primary-font', array() );
		$bg    = rasta_wd_opt( 'pages-background', array() );
		$map   = array(
			'rasta_primary'       => rasta_wd_hex( rasta_wd_opt( 'primary-color' ) ),
			'rasta_text_color'    => rasta_wd_hex( is_array( $font ) && isset( $font[0]['color'] ) ? $font[0]['color'] : '' ),
			'rasta_heading_color' => rasta_wd_hex( is_array( $title ) && isset( $title[0]['color'] ) ? $title[0]['color'] : '' ),
			'rasta_browser_color' => rasta_wd_hex( rasta_wd_opt( 'android_browser_bar_color' ) ),
		);
		foreach ( array_filter( $map ) as $mod => $v ) {
			$set( $mod, $v );
		}
		$page = is_array( $bg ) ? rasta_wd_hex( isset( $bg['color'] ) ? $bg['color'] : '' ) : '';
		if ( $page ) {
			$cur = get_theme_mod( 'rasta_bg_site', array() );
			$set( 'rasta_bg_site', array_merge( is_array( $cur ) ? $cur : array(), array( 'color' => $page ) ) );
		}
		$report[] = __( 'Colours copied.', 'rasta-core' );
		$family = is_array( $font ) && ! empty( $font[0]['font-family'] ) ? $font[0]['font-family'] : '';
		if ( $family ) {
			/* translators: %s: font family name */
			$report[] = sprintf( __( 'WoodMart used the font “%s”. Fonts are not copied: add its files in Rasta → Theme settings → Custom fonts.', 'rasta-core' ), $family );
		}
	}

	if ( in_array( 'sidebars', $steps, true ) ) {
		$old_sb = isset( $old['sidebars_widgets']['data'] ) && is_array( $old['sidebars_widgets']['data'] ) ? $old['sidebars_widgets']['data'] : array();
		$cur    = wp_get_sidebars_widgets();
		$backup['option']['sidebars_widgets'] = get_option( 'sidebars_widgets' );
		$moved  = 0;
		foreach ( rasta_wd_sidebar_map() as $from => $to ) {
			if ( $from === $to || empty( $old_sb[ $from ] ) || ! isset( $GLOBALS['wp_registered_sidebars'][ $to ] ) ) {
				continue;
			}
			$ids = array_values(
				array_filter(
					(array) $old_sb[ $from ],
					function ( $wid ) {
						return isset( $GLOBALS['wp_registered_widgets'][ $wid ] );
					}
				)
			);
			if ( ! $ids ) {
				continue;
			}
			// WordPress parked them in another area when the theme changed: take them out there.
			foreach ( $cur as $area => $list ) {
				if ( is_array( $list ) && $area !== $to ) {
					$cur[ $area ] = array_values( array_diff( $list, $ids ) );
				}
			}
			$cur[ $to ] = array_values( array_unique( array_merge( isset( $cur[ $to ] ) ? (array) $cur[ $to ] : array(), $ids ) ) );
			$moved     += count( $ids );
		}
		wp_set_sidebars_widgets( $cur );
		/* translators: %d: number of widgets */
		$report[] = sprintf( _n( '%d widget moved to the shop sidebar.', '%d widgets moved to the shop sidebar.', $moved, 'rasta-core' ), $moved );
	}

	if ( in_array( 'css', $steps, true ) ) {
		$parts = array();
		$css   = (string) rasta_wd_opt( 'custom_css', '' );
		if ( '' !== trim( $css ) ) {
			$parts[] = $css;
		}
		foreach ( array( 'woodmart-child', 'woodmart' ) as $sheet ) {
			$post = wp_get_custom_css_post( $sheet );
			if ( $post && '' !== trim( $post->post_content ) && false === strpos( $css, trim( $post->post_content ) ) ) {
				$parts[] = $post->post_content;
			}
		}
		$current = wp_get_custom_css();
		if ( $parts && false === strpos( $current, '/* From WoodMart */' ) ) {
			$backup['option']['custom_css'] = $current;
			wp_update_custom_css_post( rtrim( $current ) . "\n\n/* From WoodMart */\n" . implode( "\n\n", $parts ) . "\n" );
			$report[] = __( 'Custom CSS added to Additional CSS.', 'rasta-core' );
		} else {
			$report[] = __( 'No new custom CSS to copy.', 'rasta-core' );
		}
	}
	return array( $report, $backup );
}

function rasta_wd_import_undo() {
	$b = get_option( 'rasta_wd_import_backup' );
	if ( ! is_array( $b ) ) {
		return false;
	}
	foreach ( (array) $b['mods'] as $mod => $v ) {
		if ( null === $v ) {
			remove_theme_mod( $mod );
		} else {
			set_theme_mod( $mod, $v );
		}
	}
	if ( isset( $b['option']['sidebars_widgets'] ) ) {
		update_option( 'sidebars_widgets', $b['option']['sidebars_widgets'] );
	}
	if ( isset( $b['option']['custom_css'] ) ) {
		wp_update_custom_css_post( $b['option']['custom_css'] );
	}
	delete_option( 'rasta_wd_import_backup' );
	return true;
}

add_action(
	'admin_post_rasta_wd_import',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'rasta-core' ), 403 );
		}
		check_admin_referer( 'rasta_wd_import' );
		if ( isset( $_POST['undo'] ) ) {
			$ok = rasta_wd_import_undo();
			set_transient( 'rasta_wd_import_report', array( $ok ? __( 'Import undone.', 'rasta-core' ) : __( 'Nothing to undo.', 'rasta-core' ) ), 300 );
		} else {
			$steps = array_intersect( array_keys( rasta_wd_import_steps() ), array_map( 'sanitize_key', (array) wp_unslash( isset( $_POST['steps'] ) ? $_POST['steps'] : array() ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			list( $report, $backup ) = rasta_wd_import_run( array_values( $steps ) );
			// Keep the oldest values: a second import must not overwrite what Undo restores.
			$prev = get_option( 'rasta_wd_import_backup' );
			if ( is_array( $prev ) ) {
				$backup['mods']   = $prev['mods'] + $backup['mods'];
				$backup['option'] = $prev['option'] + $backup['option'];
			}
			update_option( 'rasta_wd_import_backup', $backup, false );
			set_transient( 'rasta_wd_import_report', $report ? $report : array( __( 'Nothing was selected.', 'rasta-core' ) ), 300 );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=rasta-woodmart' ) );
		exit;
	}
);

function rasta_wd_import_page() {
	$report = get_transient( 'rasta_wd_import_report' );
	delete_transient( 'rasta_wd_import_report' );
	$found  = array(
		__( 'WoodMart settings', 'rasta-core' )     => (bool) get_option( 'xts-woodmart-options' ),
		__( 'WoodMart header', 'rasta-core' )       => (bool) rasta_wd_old_header(),
		__( 'HTML blocks', 'rasta-core' )           => (int) wp_count_posts( 'cms_block' )->publish,
		__( 'Layouts', 'rasta-core' )               => (int) wp_count_posts( 'woodmart_layout' )->publish,
		__( 'Slides', 'rasta-core' )                => (int) wp_count_posts( 'woodmart_slide' )->publish,
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Switch from WoodMart', 'rasta-core' ); ?></h1>
		<?php if ( $report ) : ?>
			<div class="notice notice-success"><ul><?php foreach ( (array) $report as $line ) : ?><li><?php echo esc_html( $line ); ?></li><?php endforeach; ?></ul></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'Pages, blocks, layouts, slides and mega menus made with WoodMart already show with Rasta while the “Content made with WoodMart” module is on. This page copies WoodMart’s site-wide settings into Rasta once, so you can then change them in Rasta’s own screens.', 'rasta-core' ); ?></p>
		<table class="widefat striped" style="max-width:640px"><tbody>
			<?php foreach ( $found as $label => $v ) : ?>
				<tr><td><?php echo esc_html( $label ); ?></td><td><?php echo esc_html( is_bool( $v ) ? ( $v ? __( 'Found', 'rasta-core' ) : __( 'Not found', 'rasta-core' ) ) : number_format_i18n( $v ) ); ?></td></tr>
			<?php endforeach; ?>
		</tbody></table>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="rasta_wd_import">
			<?php wp_nonce_field( 'rasta_wd_import' ); ?>
			<h2><?php esc_html_e( 'Copy into Rasta', 'rasta-core' ); ?></h2>
			<?php foreach ( rasta_wd_import_steps() as $key => $step ) : ?>
				<p><label><input type="checkbox" name="steps[]" value="<?php echo esc_attr( $key ); ?>" checked> <strong><?php echo esc_html( $step[0] ); ?></strong></label><br><span class="description"><?php echo esc_html( $step[1] ); ?></span></p>
			<?php endforeach; ?>
			<p>
				<?php submit_button( __( 'Copy settings', 'rasta-core' ), 'primary', 'run', false ); ?>
				<?php if ( get_option( 'rasta_wd_import_backup' ) ) : ?>
					<?php submit_button( __( 'Undo the import', 'rasta-core' ), 'secondary', 'undo', false ); ?>
				<?php endif; ?>
			</p>
		</form>
	</div>
	<?php
}
