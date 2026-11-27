<?php
/**
 * Site header. A Rasta Core "header" layout (Customizer) replaces the built-in presets.
 */

defined( 'ABSPATH' ) || exit;
$rasta_wc = class_exists( 'WooCommerce' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="<?php echo esc_attr( rasta_viewport() ); ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'Skip to content', 'rasta' ); ?></a>
<?php if ( rasta_theme_mod( 'preloader' ) ) : ?><div class="rasta-preloader" aria-hidden="true"><span></span></div><?php endif; ?>
<div class="rasta-site">

<?php
// Priority: a Rasta Core header layout, then a header from Appearance → Header builder, then the presets.
$rasta_custom = rasta_theme_layout( 'header' );
$rasta_hb     = $rasta_custom ? null : rasta_hb_current();
if ( $rasta_hb ) :
	rasta_hb_render( $rasta_hb );
elseif ( ! $rasta_custom ) :
	?>
	<?php if ( get_theme_mod( 'rasta_topbar_text' ) ) : ?>
		<div class="rasta-topbar"><div class="rasta-container"><?php echo esc_html( get_theme_mod( 'rasta_topbar_text' ) ); ?></div></div>
	<?php endif; ?>
	<header class="rasta-header" id="masthead">
		<div class="rasta-container rasta-header__row">
			<button type="button" class="rasta-header__toggle" data-rasta-open="rasta-menu" aria-controls="rasta-menu" aria-label="<?php esc_attr_e( 'Open menu', 'rasta' ); ?>"><?php echo rasta_theme_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>

			<div class="rasta-header__brand">
				<?php
				if ( has_custom_logo() ) {
					the_custom_logo();
				} else {
					echo '<a class="rasta-site-title" href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . esc_html( get_bloginfo( 'name' ) ) . '</a>';
				}
				?>
			</div>

			<div class="rasta-header__search"><?php rasta_theme_search_form(); ?></div>

			<nav class="rasta-header__nav" aria-label="<?php esc_attr_e( 'Primary', 'rasta' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'rasta-menu',
						'fallback_cb'    => false,
						'depth'          => 3,
					)
				);
				?>
			</nav>

			<div class="rasta-header__actions">
				<?php if ( $rasta_wc ) : ?>
					<a class="rasta-action" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="<?php esc_attr_e( 'My account', 'rasta' ); ?>">
						<?php echo rasta_theme_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<span class="rasta-action__label"><?php is_user_logged_in() ? esc_html_e( 'Account', 'rasta' ) : esc_html_e( 'Log in', 'rasta' ); ?></span>
					</a>
					<?php echo rasta_theme_counter_link( 'wishlist' ) . rasta_theme_cart_link(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php endif; ?>
			</div>
		</div>
	</header>

<?php endif; ?>

<?php if ( ! $rasta_custom ) : ?>
	<aside id="rasta-menu" class="rasta-drawer rasta-drawer--start" hidden aria-label="<?php esc_attr_e( 'Menu', 'rasta' ); ?>">
		<div class="rasta-drawer__head">
			<strong><?php bloginfo( 'name' ); ?></strong>
			<button type="button" class="rasta-drawer__close" data-rasta-close aria-label="<?php esc_attr_e( 'Close', 'rasta' ); ?>"><?php echo rasta_theme_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</div>
		<div class="rasta-drawer__body">
			<?php
			rasta_theme_search_form();
			wp_nav_menu(
				array(
					'theme_location' => has_nav_menu( 'mobile' ) ? 'mobile' : 'primary',
					'container'      => false,
					'menu_class'     => 'rasta-mobile-menu',
					'fallback_cb'    => false,
				)
			);
			?>
		</div>
	</aside>
<?php endif; ?>

<main id="content" class="rasta-main">
