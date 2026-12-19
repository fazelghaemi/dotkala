<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Off-canvas mini cart.
 *
 * @package Dotkala
 */

if ( ! function_exists( 'woocommerce_mini_cart' ) ) {
	return;
}
?>
<div class="dk-drawer dk-drawer--right" id="dk-cart-drawer" aria-hidden="true">
	<div class="dk-drawer__overlay" data-dk-close-cart></div>
	<aside class="dk-drawer__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Shopping cart', 'dotkala' ); ?>" tabindex="-1">
		<div class="dk-drawer__header">
			<span class="dk-drawer__title"><?php esc_html_e( 'Your cart', 'dotkala' ); ?></span>
			<button type="button" class="dk-drawer__close" data-dk-close-cart aria-label="<?php esc_attr_e( 'Close cart', 'dotkala' ); ?>">
				<?php echo dotkala_icon( 'close' ); ?>
			</button>
		</div>

		<div class="dk-mini-cart-inner">
			<?php woocommerce_mini_cart(); ?>
		</div>
	</aside>
</div>
