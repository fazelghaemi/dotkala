<?php
/**
 * Single product content.
 *
 * @package Dotkala
 */

defined( 'ABSPATH' ) || exit;

global $product;

$dotkala_before_fallback = $GLOBALS['dotkala_product_before_fallback'] ?? array();
$dotkala_before_already_ran = isset( $dotkala_before_fallback['product'] ) && (int) $dotkala_before_fallback['product'] === get_the_ID();
unset( $GLOBALS['dotkala_product_before_fallback'] );
if ( $dotkala_before_already_ran ) {
	echo $dotkala_before_fallback['markup']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Previously captured WooCommerce hook output.
} else { do_action( 'woocommerce_before_single_product' ); }

if ( post_password_required() ) {
	echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'dk-single', $product ); ?>>
	<div class="dk-single__grid">
		<div class="dk-single__media">
			<?php do_action( 'woocommerce_before_single_product_summary' ); ?>
		</div>

		<div class="dk-single__summary summary entry-summary" id="dk-product-form">
			<?php do_action( 'woocommerce_single_product_summary' ); ?>
		</div>
	</div>

	<div class="dk-single__after">
		<?php do_action( 'woocommerce_after_single_product_summary' ); ?>
	</div>
</div>

<?php dotkala_sticky_atc_bar( $product ); ?>

<?php do_action( 'woocommerce_after_single_product' ); ?>
