<?php
/**
 * Product archive (shop, categories, tags).
 *
 * @package Dotkala
 */

defined( 'ABSPATH' ) || exit;

get_header();
if ( dotkala_render_builder_location( 'shop' ) ) { get_footer(); return; }
?>
<div class="dk-page-head">
	<div class="container">
		<?php dotkala_breadcrumbs(); ?>
		<?php if ( apply_filters( 'woocommerce_show_page_title', true ) ) : ?>
			<h1 class="dk-page-head__title"><?php woocommerce_page_title(); ?></h1>
		<?php endif; ?>
		<?php do_action( 'woocommerce_archive_description' ); ?>
	</div>
</div>

<div class="container">
	<?php wc_print_notices(); ?>
</div>

<div class="container dk-shop-layout <?php echo dotkala_option( 'shop_filters' ) ? 'dk-shop-layout--with-filters' : 'dk-shop-layout--wide'; ?>">
	<?php
	if ( dotkala_option( 'shop_filters' ) && woocommerce_product_loop() ) {
		get_sidebar( 'shop' );
	}
	?>

	<div class="dk-shop-main" id="dk-shop" data-dk-shop>
		<?php do_action( 'woocommerce_before_shop_loop' ); ?>

		<?php if ( woocommerce_product_loop() ) : ?>
			<?php get_template_part( 'template-parts/shop/toolbar' ); ?>

			<div class="dk-shop-results" data-dk-shop-results aria-live="polite">
				<?php dotkala_render_products_loop( $GLOBALS['wp_query'], dotkala_loop_columns() ); ?>
				<?php echo dotkala_shop_pagination_html( (int) $GLOBALS['wp_query']->max_num_pages, max( 1, (int) get_query_var( 'paged' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built with escaped helpers. ?>
			</div>
		<?php else : ?>
			<?php do_action( 'woocommerce_no_products_found' ); ?>
		<?php endif; ?>
	</div>
</div>

<?php
get_footer();
