<?php
/**
 * White label: rename "Rasta" in the admin (menu, dashboard, plugin and theme lists) for agency/client sites.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'rasta_settings_fields',
	function ( $tabs ) {
		$tabs['whitelabel'] = array(
			__( 'White label', 'rasta-core' ),
			array(
				'wl_name'        => array( __( 'Product name', 'rasta-core' ), 'text', '', __( 'Replaces “Rasta” in the admin menu, plugin and theme lists. Empty = Rasta.', 'rasta-core' ) ),
				'wl_description' => array( __( 'Description', 'rasta-core' ), 'textarea', '' ),
				'wl_author'      => array( __( 'Author name', 'rasta-core' ), 'text', '' ),
				'wl_author_url'  => array( __( 'Author URL', 'rasta-core' ), 'url', '' ),
				'wl_screenshot'  => array( __( 'Theme screenshot URL (1200×900)', 'rasta-core' ), 'url', '' ),
			),
		);
		return $tabs;
	}
);

function rasta_wl_active() {
	return '' !== trim( (string) rasta_opt( 'wl_name', '' ) );
}

add_filter(
	'all_plugins',
	function ( $plugins ) {
		$file = plugin_basename( RASTA_CORE_FILE );
		if ( ! rasta_wl_active() || ! isset( $plugins[ $file ] ) ) {
			return $plugins;
		}
		/* translators: %s: brand name */
		$plugins[ $file ]['Name'] = sprintf( __( '%s Core', 'rasta-core' ), rasta_brand() );
		foreach ( array( 'Description' => 'wl_description', 'Author' => 'wl_author', 'AuthorURI' => 'wl_author_url', 'PluginURI' => 'wl_author_url' ) as $k => $opt ) {
			if ( rasta_opt( $opt, '' ) ) {
				$plugins[ $file ][ $k ] = rasta_opt( $opt, '' );
			}
		}
		$plugins[ $file ]['Title']      = $plugins[ $file ]['Name'];
		$plugins[ $file ]['AuthorName'] = $plugins[ $file ]['Author'];
		return $plugins;
	}
);

add_filter(
	'wp_prepare_themes_for_js',
	function ( $themes ) {
		if ( ! rasta_wl_active() || ! isset( $themes['rasta'] ) ) {
			return $themes;
		}
		$themes['rasta']['name'] = rasta_brand();
		if ( rasta_opt( 'wl_description', '' ) ) {
			$themes['rasta']['description'] = esc_html( rasta_opt( 'wl_description', '' ) );
		}
		if ( rasta_opt( 'wl_author', '' ) ) {
			$themes['rasta']['author']       = esc_html( rasta_opt( 'wl_author', '' ) );
			$themes['rasta']['authorAndUri'] = esc_html( rasta_opt( 'wl_author', '' ) );
		}
		if ( rasta_opt( 'wl_screenshot', '' ) ) {
			$themes['rasta']['screenshot'] = array( esc_url( rasta_opt( 'wl_screenshot', '' ) ) );
		}
		return $themes;
	}
);
