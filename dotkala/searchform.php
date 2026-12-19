<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Search form.
 *
 * @package Dotkala
 */

$dotkala_id = wp_unique_id( 'dk-search-' );
?>
<form role="search" method="get" class="dk-search-form dk-search-form--inline" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $dotkala_id ); ?>"><?php esc_html_e( 'Search for:', 'dotkala' ); ?></label>
	<input
		type="search"
		id="<?php echo esc_attr( $dotkala_id ); ?>"
		class="dk-search-form__input"
		name="s"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		placeholder="<?php esc_attr_e( 'Search…', 'dotkala' ); ?>">
	<?php if ( class_exists( 'WooCommerce' ) && ( is_shop() || is_product_taxonomy() ) ) : ?>
		<input type="hidden" name="post_type" value="product">
	<?php endif; ?>
	<button type="submit" class="button"><?php esc_html_e( 'Search', 'dotkala' ); ?></button>
</form>
