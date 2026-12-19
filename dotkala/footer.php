<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Site footer.
 *
 * @package Dotkala
 */

$dotkala_columns = min( 4, max( 1, (int) dotkala_option( 'footer_columns' ) ) );
?>
	</main>

	<footer id="colophon" class="dk-footer">
		<div class="container dk-footer__grid dk-footer__grid--<?php echo esc_attr( $dotkala_columns ); ?>">
			<div class="dk-footer__brand">
				<?php if ( has_custom_logo() ) : ?>
					<?php the_custom_logo(); ?>
				<?php else : ?>
					<a class="dk-footer__title" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
				<?php endif; ?>

				<?php if ( dotkala_option( 'footer_text' ) ) : ?>
					<p class="dk-footer__text"><?php echo esc_html( dotkala_option( 'footer_text' ) ); ?></p>
				<?php endif; ?>

				<?php if ( dotkala_option( 'newsletter_enabled' ) ) : ?>
					<?php get_template_part( 'template-parts/footer/newsletter' ); ?>
				<?php endif; ?>
			</div>

			<?php
			for ( $dotkala_i = 1; $dotkala_i <= $dotkala_columns; $dotkala_i++ ) {
				if ( is_active_sidebar( 'footer-' . $dotkala_i ) ) {
					echo '<div class="dk-footer__col">';
					dynamic_sidebar( 'footer-' . $dotkala_i );
					echo '</div>';
				}
			}
			?>
		</div>

		<div class="dk-footer__bottom">
			<div class="container dk-footer__bottom-inner">
				<p class="dk-footer__copyright">
					<?php
					$dotkala_copyright = str_replace(
						'{year}',
						gmdate( 'Y' ),
						(string) dotkala_option( 'footer_copyright' )
					);
					echo esc_html( $dotkala_copyright );
					?>
				</p>

				<?php
				if ( has_nav_menu( 'footer' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'container'      => 'nav',
							'container_class' => 'dk-footer__menu',
							'container_aria_label' => esc_attr__( 'Footer menu', 'dotkala' ),
							'menu_class'     => 'dk-footer__links',
							'depth'          => 1,
						)
					);
				}
				?>

				<div class="dk-footer__payments" aria-label="<?php esc_attr_e( 'Accepted payment methods', 'dotkala' ); ?>">
					<span>VISA</span><span>MASTERCARD</span><span>AMEX</span><span>PAYPAL</span>
				</div>
			</div>
		</div>
	</footer>

	<?php if ( dotkala_option( 'back_to_top' ) ) : ?>
		<button type="button" class="dk-to-top" data-dk-to-top aria-label="<?php esc_attr_e( 'Back to top', 'dotkala' ); ?>"><?php echo dotkala_icon( 'arrow-up' ); ?></button>
	<?php endif; ?>

	<?php
	if ( class_exists( 'WooCommerce' ) ) {
		get_template_part( 'template-parts/footer/cart-drawer' );
	}
	?>
</div><!-- #page -->

<?php wp_footer(); ?>
</body>
</html>
