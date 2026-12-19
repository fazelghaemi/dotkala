<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Off-canvas mobile navigation.
 *
 * @package Dotkala
 */

$dotkala_mobile_location = has_nav_menu( 'mobile' ) ? 'mobile' : 'primary';
?>
<div class="dk-drawer dk-drawer--left" id="dk-mobile-drawer" aria-hidden="true">
	<div class="dk-drawer__overlay" data-dk-close-mobile></div>
	<aside class="dk-drawer__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Mobile menu', 'dotkala' ); ?>" tabindex="-1">
		<div class="dk-drawer__header">
			<span class="dk-drawer__title"><?php esc_html_e( 'Menu', 'dotkala' ); ?></span>
			<button type="button" class="dk-drawer__close" data-dk-close-mobile aria-label="<?php esc_attr_e( 'Close menu', 'dotkala' ); ?>">
				<?php echo dotkala_icon( 'close' ); ?>
			</button>
		</div>

		<nav class="dk-mobile-nav" aria-label="<?php esc_attr_e( 'Mobile menu', 'dotkala' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => $dotkala_mobile_location,
					'container'      => false,
					'menu_class'     => 'dk-menu dk-menu--mobile',
					'walker'         => new Dotkala_Nav_Walker(),
					'fallback_cb'    => 'dotkala_primary_menu_fallback',
					'depth'          => 0,
				)
			);
			?>
		</nav>

		<div class="dk-mobile-nav__footer">
			<?php if ( dotkala_option( 'header_phone' ) ) : ?>
				<a class="dk-mobile-nav__contact" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', (string) dotkala_option( 'header_phone' ) ) ); ?>">
					<?php echo dotkala_icon( 'phone' ); ?><?php echo esc_html( dotkala_option( 'header_phone' ) ); ?>
				</a>
			<?php endif; ?>

			<?php if ( dotkala_option( 'header_email' ) ) : ?>
				<a class="dk-mobile-nav__contact" href="mailto:<?php echo esc_attr( antispambot( dotkala_option( 'header_email' ) ) ); ?>">
					<?php echo dotkala_icon( 'mail' ); ?><?php echo esc_html( antispambot( dotkala_option( 'header_email' ) ) ); ?>
				</a>
			<?php endif; ?>

			<?php if ( class_exists( 'WooCommerce' ) ) : ?>
				<a class="dk-mobile-nav__account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">
					<?php echo dotkala_icon( 'user' ); ?><?php esc_html_e( 'My account', 'dotkala' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</aside>
</div>
