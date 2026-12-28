<?php
/** The full query-driven shop interaction inside an Elementor widget. */
defined( 'ABSPATH' ) || exit;
if ( ! function_exists( 'woocommerce_product_loop' ) || ! ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) ) ) {
	if ( dotkala_elementor_is_edit_mode() ) { echo '<p class="dk-e-empty">' . esc_html__( 'This widget needs a WooCommerce archive context.', 'dotkala' ) . '</p>'; }
	return;
}
wc_print_notices();
?>
<div class="dk-shop-layout <?php echo dotkala_option( 'shop_filters' ) ? 'dk-shop-layout--with-filters' : 'dk-shop-layout--wide'; ?>">
	<?php if ( dotkala_option( 'shop_filters' ) ) { get_sidebar( 'shop' ); } ?>
	<div class="dk-shop-main" id="dk-shop" data-dk-shop>
		<?php do_action( 'woocommerce_before_shop_loop' ); ?>
		<?php get_template_part( 'template-parts/shop/toolbar' ); ?>
		<div class="dk-shop-results" data-dk-shop-results aria-live="polite">
			<?php if ( woocommerce_product_loop() ) : ?>
				<?php dotkala_render_products_loop( $GLOBALS['wp_query'], dotkala_loop_columns() ); ?>
				<?php echo dotkala_shop_pagination_html( (int) $GLOBALS['wp_query']->max_num_pages, max( 1, (int) get_query_var( 'paged' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php else : do_action( 'woocommerce_no_products_found' ); endif; ?>
		</div>
	</div>
</div>
