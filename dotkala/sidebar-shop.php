<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Shop sidebar with filters.
 *
 * @package Dotkala
 */

if ( ! function_exists( 'is_woocommerce' ) || ! is_woocommerce() ) {
	return;
}
?>
<aside class="dk-shop-sidebar" id="dk-shop-filters" data-dk-filters-panel aria-label="<?php esc_attr_e( 'Shop filters', 'dotkala' ); ?>">
	<div class="dk-shop-sidebar__header">
		<h2 class="dk-shop-sidebar__title"><?php esc_html_e( 'Filters', 'dotkala' ); ?></h2>
		<button type="button" class="dk-shop-sidebar__close" data-dk-close-filters aria-label="<?php esc_attr_e( 'Close filters', 'dotkala' ); ?>">
			<?php echo dotkala_icon( 'close' ); ?>
		</button>
	</div>

	<?php get_template_part( 'template-parts/shop/filters' ); ?>

	<?php if ( is_active_sidebar( 'shop-sidebar' ) ) : ?>
		<div class="dk-shop-sidebar__widgets">
			<?php dynamic_sidebar( 'shop-sidebar' ); ?>
		</div>
	<?php endif; ?>
</aside>
