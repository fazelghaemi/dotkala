<?php
/**
 * Product card used in all product loops.
 *
 * @package Dotkala
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}

$dotkala_permalink = $product->get_permalink();
$dotkala_card_price = $product->get_price_html();
?>
<li <?php wc_product_class( 'dk-card dk-card--' . dotkala_current_card_style(), $product ); ?> data-dk-card-style="<?php echo esc_attr( dotkala_current_card_style() ); ?>">
	<div class="dk-card__media">
		<a class="dk-card__media-link" href="<?php echo esc_url( $dotkala_permalink ); ?>" aria-hidden="true" tabindex="-1">
			<?php echo wp_kses_post( $product->get_image( 'dotkala-card', array( 'class' => 'dk-card__img' ) ) ); ?>
			<?php echo wp_kses_post( dotkala_hover_image_html( $product ) ); ?>
		</a>

		<?php echo dotkala_product_badges( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built. ?>

		<div class="dk-card__actions">
			<?php
			echo dotkala_quick_view_button( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo dotkala_wishlist_button( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo dotkala_compare_button( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		</div>

		<?php echo dotkala_sale_countdown( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>

	<div class="dk-card__body">
		<div class="dk-card__cats"><?php echo wp_kses_post( wc_get_product_category_list( $product->get_id(), ', ' ) ); ?></div>

		<h2 class="dk-card__title">
			<a href="<?php echo esc_url( $dotkala_permalink ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
		</h2>

		<?php dotkala_product_rating( $product ); ?>

		<div class="dk-card__excerpt">
			<?php echo esc_html( wp_trim_words( $product->get_short_description() ? $product->get_short_description() : $product->get_description(), 20 ) ); ?>
		</div>

		<div class="dk-card__price<?php echo strlen( preg_replace( '/\D/', '', (string) $product->get_price() ) ) > 9 ? ' dk-card__price--long' : ''; ?>"><?php if ( '' !== $dotkala_card_price ) { echo wp_kses_post( $dotkala_card_price ); } else { echo '<span class="dk-card__price-note">' . esc_html( $product->is_type( 'variable' ) ? __( 'انتخاب گزینه‌ها', 'dotkala' ) : __( 'استعلام قیمت', 'dotkala' ) ) . '</span>'; } ?></div>
		<?php if ( ! $product->is_in_stock() ) : ?><span class="dk-card__stock"><?php esc_html_e( 'ناموجود', 'dotkala' ); ?></span><?php endif; ?>

		<div class="dk-card__cart"><?php woocommerce_template_loop_add_to_cart(); ?></div>
	</div>
</li>
