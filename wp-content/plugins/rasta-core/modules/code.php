<?php
/**
 * Custom code: scripts or markup printed in <head>, after <body> and before </body> (analytics, chat widgets…).
 * Only users with the unfiltered_html capability can change them. Custom CSS lives in Appearance → Customize →
 * Additional CSS (WordPress core).
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'rasta_settings_fields',
	function ( $tabs ) {
		$tabs['code'] = array(
			__( 'Custom code', 'rasta-core' ),
			array(
				'code_head'   => array( __( 'Inside <head>', 'rasta-core' ), 'code', '', __( 'For custom CSS use Appearance → Customize → Additional CSS.', 'rasta-core' ) ),
				'code_body'   => array( __( 'After <body>', 'rasta-core' ), 'code', '' ),
				'code_footer' => array( __( 'Before </body> (custom JS)', 'rasta-core' ), 'code', '', __( 'Include the <script> tags. Only trusted code — it runs on every page.', 'rasta-core' ) ),
			),
		);
		return $tabs;
	}
);

foreach ( array( 'wp_head' => 'code_head', 'wp_body_open' => 'code_body', 'wp_footer' => 'code_footer' ) as $rasta_hook => $rasta_key ) {
	add_action(
		$rasta_hook,
		function () use ( $rasta_key ) {
			$code = (string) rasta_opt( $rasta_key, '' );
			if ( '' !== trim( $code ) ) {
				echo "\n" . $code . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- saved only by users allowed unfiltered HTML.
			}
		},
		99
	);
}
