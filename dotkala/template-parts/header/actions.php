<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Header action buttons.
 *
 * @package Dotkala
 */

$dotkala_wishlist_url = dotkala_template_page_url( 'page-templates/wishlist.php' );
$dotkala_wishlist_ids = dotkala_get_wishlist_ids();
$dotkala_compare_ids  = dotkala_get_compare_ids();
?>
<div class="dk-header__actions">
	<button type="button" class="dk-action-btn dk-search-toggle" data-dk-search-toggle aria-expanded="false" aria-controls="dk-search-overlay" aria-label="<?php esc_attr_e( 'Open search', 'dotkala' ); ?>">
		<?php echo dotkala_icon( 'search' ); ?>
	</button>

	<?php if ( class_exists( 'WooCommerce' ) ) : ?>
		<?php if ( is_user_logged_in() ) : $dotkala_header_user = wp_get_current_user(); ?>
		<details class="dk-account-menu"><summary class="dk-action-btn dk-account-link" aria-label="<?php esc_attr_e( 'منوی حساب کاربری', 'dotkala' ); ?>"><?php echo dotkala_icon( 'user' ); ?><span><?php echo esc_html( $dotkala_header_user->display_name ); ?></span><?php echo dotkala_icon( 'chevron-down' ); ?></summary><div class="dk-account-menu-panel">
		<?php dotkala_account_profile( true ); foreach ( array_merge( array( 'dashboard' => __( 'پیشخوان', 'dotkala' ), 'orders' => __( 'سفارش‌های من', 'dotkala' ), 'edit-address' => __( 'نشانی‌های من', 'dotkala' ) ), dotkala_has_wallet() ? array( 'woo-wallet' => __( 'کیف پول', 'dotkala' ) ) : array(), array( 'edit-account' => __( 'جزئیات حساب', 'dotkala' ), 'customer-logout' => __( 'خروج از حساب کاربری', 'dotkala' ) ) ) as $endpoint => $label ) : ?>
		<a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>"><?php echo dotkala_account_icon( $endpoint ); ?><span><?php echo esc_html( $label ); ?></span></a>
		<?php endforeach; ?></div></details>
		<?php else : ?>
		<a class="dk-action-btn dk-account-link" href="<?php echo esc_url( function_exists( 'readysms_maybe_render_login_popup' ) && 'yes' === get_option( 'ready_enable_login_popup' ) && ! is_account_page() ? '#login-popup' : wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="<?php esc_attr_e( 'My account', 'dotkala' ); ?>">
			<?php echo dotkala_icon( 'user' ); ?>
		</a>
		<?php endif; ?>

		<?php if ( dotkala_option( 'wishlist' ) && $dotkala_wishlist_url ) : ?>
			<a class="dk-action-btn dk-wishlist-link" href="<?php echo esc_url( $dotkala_wishlist_url ); ?>" aria-label="<?php esc_attr_e( 'Wishlist', 'dotkala' ); ?>">
				<?php echo dotkala_icon( 'heart' ); ?>
				<span class="dk-wishlist-count" data-count="<?php echo esc_attr( count( $dotkala_wishlist_ids ) ); ?>"><?php echo esc_html( count( $dotkala_wishlist_ids ) ); ?></span>
			</a>
		<?php endif; ?>

		<?php if ( dotkala_option( 'compare' ) ) : ?>
			<a class="dk-action-btn dk-compare-link" href="<?php echo esc_url( dotkala_template_page_url( 'page-templates/compare.php', '#' ) ); ?>" aria-label="<?php esc_attr_e( 'Compare products', 'dotkala' ); ?>">
				<?php echo dotkala_icon( 'compare' ); ?>
				<span class="dk-compare-count" data-count="<?php echo esc_attr( count( $dotkala_compare_ids ) ); ?>"><?php echo esc_html( count( $dotkala_compare_ids ) ); ?></span>
			</a>
		<?php endif; ?>

		<button type="button" class="dk-action-btn dk-cart-toggle" data-dk-cart-toggle aria-expanded="false" aria-controls="dk-cart-drawer" aria-label="<?php esc_attr_e( 'Open cart', 'dotkala' ); ?>">
			<?php echo dotkala_icon( 'cart' ); ?>
			<span class="dk-cart-count" data-count="<?php echo esc_attr( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ); ?>"><?php echo esc_html( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ); ?></span>
		</button>
	<?php endif; ?>

	<?php if ( dotkala_option( 'dark_mode_toggle' ) ) : ?>
		<button type="button" class="dk-action-btn dk-theme-toggle" data-dk-theme-toggle aria-label="<?php esc_attr_e( 'Toggle dark mode', 'dotkala' ); ?>" aria-pressed="false">
			<span class="dk-theme-toggle__light"><?php echo dotkala_icon( 'sun' ); ?></span>
			<span class="dk-theme-toggle__dark"><?php echo dotkala_icon( 'moon' ); ?></span>
		</button>
	<?php endif; ?>
</div>
