<?php
/**
 * Top bar with contact details and secondary menu.
 *
 * @package Dotkala
 */

if ( ! dotkala_option( 'topbar_enabled' ) ) {
	return;
}
?>
<div class="dk-topbar">
	<div class="container dk-topbar__inner">
		<div class="dk-topbar__left">
			<?php if ( dotkala_option( 'topbar_text' ) ) : ?>
				<span class="dk-topbar__message"><?php echo esc_html( dotkala_option( 'topbar_text' ) ); ?></span>
			<?php endif; ?>
		</div>

		<div class="dk-topbar__right">
			<?php if ( dotkala_option( 'header_phone' ) ) : ?>
				<a class="dk-topbar__link" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', (string) dotkala_option( 'header_phone' ) ) ); ?>">
					<?php echo dotkala_icon( 'phone' ); ?><span><?php echo esc_html( dotkala_option( 'header_phone' ) ); ?></span>
				</a>
			<?php endif; ?>

			<?php if ( dotkala_option( 'header_email' ) ) : ?>
				<a class="dk-topbar__link" href="mailto:<?php echo esc_attr( antispambot( dotkala_option( 'header_email' ) ) ); ?>">
					<?php echo dotkala_icon( 'mail' ); ?><span><?php echo esc_html( antispambot( dotkala_option( 'header_email' ) ) ); ?></span>
				</a>
			<?php endif; ?>

			<?php
			if ( has_nav_menu( 'topbar' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'topbar',
						'container'      => 'nav',
						'container_class' => 'dk-topbar__nav',
						'container_aria_label' => esc_attr__( 'Top bar menu', 'dotkala' ),
						'menu_class'     => 'dk-topbar__menu',
						'depth'          => 1,
					)
				);
			}
			?>
		</div>
	</div>
</div>
