<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Quick view panel, rendered server side by the REST endpoint.
 *
 * @package Dotkala
 */

global $product;

if ( empty( $product ) || ! $product instanceof WC_Product ) {
	return;
}
?>
<div class="dk-quick-view">
	<div class="dk-quick-view__media">
		<?php echo wp_kses_post( $product->get_image( 'dotkala-card' ) ); ?>
	</div>

	<div class="dk-quick-view__body">
		<h2 class="dk-quick-view__title"><?php echo esc_html( $product->get_name() ); ?></h2>

		<?php dotkala_product_rating( $product ); ?>

		<div class="dk-quick-view__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>

		<?php if ( $product->get_short_description() ) : ?>
			<div class="dk-quick-view__excerpt"><?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?></div>
		<?php endif; ?>

		<div class="dk-quick-view__cart">
			<?php woocommerce_template_single_add_to_cart(); ?>
		</div>

		<div class="dk-quick-view__meta">
			<?php echo wc_get_product_category_list( $product->get_id(), ', ', '<span class="dk-quick-view__meta-label">' . esc_html__( 'Categories:', 'dotkala' ) . ' </span>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>

		<a class="dk-quick-view__link" href="<?php echo esc_url( $product->get_permalink() ); ?>">
			<?php esc_html_e( 'View full details', 'dotkala' ); ?><?php echo dotkala_icon( 'chevron-right' ); ?>
		</a>
	</div>
</div>
