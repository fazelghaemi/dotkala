<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Shop toolbar: result count, ordering, view mode and filter toggle.
 *
 * @package Dotkala
 */

$dotkala_found = isset( $GLOBALS['wp_query'] ) ? (int) $GLOBALS['wp_query']->found_posts : 0;
$dotkala_order = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : 'menu_order'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$dotkala_options = array(
	'menu_order' => __( 'Default sorting', 'dotkala' ),
	'popularity' => __( 'Sort by popularity', 'dotkala' ),
	'rating'     => __( 'Sort by average rating', 'dotkala' ),
	'date'       => __( 'Sort by latest', 'dotkala' ),
	'price'      => __( 'Sort by price: low to high', 'dotkala' ),
	'price-desc' => __( 'Sort by price: high to low', 'dotkala' ),
);
?>
<div class="dk-toolbar">
	<div class="dk-toolbar__left">
		<?php if ( dotkala_option( 'shop_filters' ) ) : ?>
			<button type="button" class="dk-filters-toggle button button--ghost" data-dk-open-filters aria-expanded="false" aria-controls="dk-shop-filters">
				<?php echo dotkala_icon( 'filter' ); ?><span><?php esc_html_e( 'Filters', 'dotkala' ); ?></span>
			</button>
		<?php endif; ?>

		<p class="dk-toolbar__count" data-dk-found aria-live="polite">
			<?php
			/* translators: %s: product count. */
			echo esc_html( sprintf( _n( '%s product', '%s products', $dotkala_found, 'dotkala' ), number_format_i18n( $dotkala_found ) ) );
			?>
		</p>
	</div>

	<div class="dk-toolbar__right">
		<form class="dk-ordering" method="get" action="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
			<label class="screen-reader-text" for="dk-orderby"><?php esc_html_e( 'Shop order', 'dotkala' ); ?></label>
			<select name="orderby" id="dk-orderby" data-dk-orderby class="dk-select">
				<?php foreach ( $dotkala_options as $dotkala_value => $dotkala_label ) : ?>
					<option value="<?php echo esc_attr( $dotkala_value ); ?>" <?php selected( $dotkala_order, $dotkala_value ); ?>><?php echo esc_html( $dotkala_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</form>

		<div class="dk-view-toggle" role="group" aria-label="<?php esc_attr_e( 'Product view', 'dotkala' ); ?>">
			<button type="button" class="dk-view-toggle__btn is-active" data-dk-view="grid" aria-pressed="true" aria-label="<?php esc_attr_e( 'Grid view', 'dotkala' ); ?>">
				<?php echo dotkala_icon( 'grid' ); ?>
			</button>
			<button type="button" class="dk-view-toggle__btn" data-dk-view="list" aria-pressed="false" aria-label="<?php esc_attr_e( 'List view', 'dotkala' ); ?>">
				<?php echo dotkala_icon( 'list' ); ?>
			</button>
		</div>
	</div>
</div>
