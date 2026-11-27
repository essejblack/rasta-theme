<?php
/**
 * Maintenance / coming-soon mode: visitors get a 503 page (search engines are told to come back later),
 * logged-in editors see the site normally with a reminder in the admin bar.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'rasta_settings_fields',
	function ( $tabs ) {
		$blocks              = array( 0 => __( '— Use the text below —', 'rasta-core' ) ) + ( function_exists( 'rasta_layouts' ) ? rasta_layouts( 'block' ) : array() );
		$tabs['maintenance'] = array(
			__( 'Maintenance', 'rasta-core' ),
			array(
				'maint_on'    => array( __( 'Maintenance mode', 'rasta-core' ), 'checkbox', 0, __( 'Visitors see the page below; logged-in editors see the site.', 'rasta-core' ) ),
				'maint_title' => array( __( 'Title', 'rasta-core' ), 'text', __( 'We’ll be right back', 'rasta-core' ) ),
				'maint_html'  => array( __( 'Message', 'rasta-core' ), 'html', __( 'The store is being updated. Please check back soon.', 'rasta-core' ) ),
				'maint_block' => array( __( 'Or show an HTML block', 'rasta-core' ), 'select', 0, $blocks ),
			),
		);
		return $tabs;
	}
);

add_action(
	'template_redirect',
	function () {
		if ( ! rasta_opt( 'maint_on', 0 ) || current_user_can( 'edit_posts' ) ) {
			return;
		}
		status_header( 503 );
		header( 'Retry-After: 3600' );
		nocache_headers();
		$block   = absint( rasta_opt( 'maint_block', 0 ) );
		$content = ( $block && function_exists( 'rasta_layout_html' ) ) ? rasta_layout_html( $block ) : wp_kses_post( wpautop( rasta_opt( 'maint_html', '' ) ) );
		?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'rasta-maintenance' ); ?>>
	<main class="rasta-maintenance__box">
		<?php
		if ( has_custom_logo() ) {
			the_custom_logo();
		}
		?>
		<h1><?php echo esc_html( rasta_opt( 'maint_title', __( 'We’ll be right back', 'rasta-core' ) ) ); ?></h1>
		<div><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput -- sanitized above or rendered block. ?></div>
	</main>
	<?php wp_footer(); ?>
</body>
</html>
		<?php
		exit;
	},
	1
);

add_action(
	'admin_bar_menu',
	function ( $bar ) {
		if ( rasta_opt( 'maint_on', 0 ) && current_user_can( 'manage_options' ) ) {
			$bar->add_node(
				array(
					'id'    => 'rasta-maintenance',
					'title' => '⚠ ' . esc_html__( 'Maintenance mode is on', 'rasta-core' ),
					'href'  => admin_url( 'admin.php?page=rasta-settings&tab=maintenance' ),
				)
			);
		}
	},
	100
);
