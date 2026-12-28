<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Search overlay with live results.
 *
 * @package Dotkala
 */
?>
<div class="dk-search-overlay" id="dk-search-overlay" aria-hidden="true">
	<div class="dk-search-overlay__backdrop" data-dk-close-search></div>
	<div class="dk-search-overlay__panel" role="dialog" aria-modal="true" tabindex="-1" aria-label="<?php esc_attr_e( 'Search', 'dotkala' ); ?>">
		<div class="container">
			<button type="button" class="dk-search-overlay__close" data-dk-close-search aria-label="<?php esc_attr_e( 'Close search', 'dotkala' ); ?>">
				<?php echo dotkala_icon( 'close' ); ?>
			</button>

			<form role="search" method="get" class="dk-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="screen-reader-text" for="dk-search-input"><?php esc_html_e( 'Search for:', 'dotkala' ); ?></label>
				<input
					type="search"
					id="dk-search-input"
					class="dk-search-form__input"
					name="s"
					value="<?php echo esc_attr( get_search_query() ); ?>"
					placeholder="<?php esc_attr_e( 'Search products…', 'dotkala' ); ?>"
					autocomplete="off"
					data-dk-live-search>
				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<input type="hidden" name="post_type" value="product">
				<?php endif; ?>
				<button type="submit" class="button"><?php esc_html_e( 'Search', 'dotkala' ); ?></button>
			</form>

			<div class="dk-search-results" data-dk-search-results aria-live="polite"></div>
		</div>
	</div>
</div>
