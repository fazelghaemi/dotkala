<?php
/** Native WooCommerce account data inside Dotkala's customer layout. */
defined( 'ABSPATH' ) || exit;
function dotkala_account_icon( $endpoint ) {
	if ( in_array( $endpoint, array( 'woo-wallet', get_option( 'woocommerce_woo_wallet_endpoint', 'my-wallet' ) ), true ) ) { return dotkala_icon( 'wallet' ); }
	$icons = array( 'dashboard' => 'home', 'orders' => 'bag', 'downloads' => 'file', 'edit-address' => 'pin', 'edit-account' => 'user', 'customer-logout' => 'link' );
	return dotkala_icon( $icons[$endpoint] ?? 'grid' );
}
function dotkala_has_wallet() { return function_exists( 'woo_wallet' ) && isset( woo_wallet()->wallet ); }
function dotkala_wallet_url() { return wc_get_account_endpoint_url( get_option( 'woocommerce_woo_wallet_endpoint', 'my-wallet' ) ); }
add_filter( 'woo_wallet_nav_menu_items', static function ( $items ) {
	foreach ( array( 'add' => 'plus', 'transfer' => 'transfer', 'transactions' => 'file', 'statement' => 'file' ) as $key => $icon ) {
		if ( isset( $items[$key] ) ) { $items[$key]['icon'] = 'dk-wallet-icon dk-wallet-icon--' . $icon; }
	}
	return $items;
}, 30 );
add_filter( 'woo_wallet_dashboard_stat_cards', static function ( $cards ) {
	$icons = array( 'arrow-up' => 'arrow-up', 'arrow-down' => 'chevron-down', 'gift' => 'gift', 'wallet' => 'wallet' );
	foreach ( $cards as &$card ) { if ( isset( $icons[ $card['icon'] ?? '' ] ) ) { $card['icon'] = dotkala_icon( $icons[$card['icon']] ); } }
	unset( $card );
	return $cards;
}, 30 );
add_filter( 'woocommerce_my_account_my_orders_query', static function ( $args ) {
	$status = isset( $_GET['dk_order_status'] ) && is_scalar( $_GET['dk_order_status'] ) ? sanitize_key( wp_unslash( $_GET['dk_order_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $status && isset( wc_get_order_statuses()[ 'wc-' . $status ] ) ) { $args['status'] = $status; }
	return $args;
} );
function dotkala_account_order_count( $statuses = array() ) {
	if ( ! get_current_user_id() ) { return 0; }
	$query = wc_get_orders( array( 'customer_id' => get_current_user_id(), 'status' => $statuses ?: array_keys( wc_get_order_statuses() ), 'limit' => 1, 'paginate' => true ) );
	return (int) $query->total;
}
function dotkala_account_profile( $compact = false ) {
	$user = wp_get_current_user();
	if ( ! $compact ) { echo '<section class="dk-account-profile-card">'; }
	echo '<div class="dk-account-profile"><span class="dk-account-avatar">' . dotkala_icon( 'user' ) . '</span><div><strong>' . esc_html( $user->display_name ) . '</strong><small>' . esc_html( get_user_meta( $user->ID, 'billing_phone', true ) ?: $user->user_email ) . '</small></div><a href="' . esc_url( wc_get_account_endpoint_url( 'edit-account' ) ) . '" aria-label="' . esc_attr__( 'ویرایش حساب کاربری', 'dotkala' ) . '">' . dotkala_icon( 'settings' ) . '</a></div>';
	if ( ! $compact ) {
		echo '<div class="dk-account-profile-stats"><a href="' . esc_url( wc_get_account_endpoint_url( 'orders' ) ) . '"><strong>' . esc_html( number_format_i18n( dotkala_account_order_count( array( 'pending', 'processing', 'on-hold' ) ) ) ) . '</strong><small>' . esc_html__( 'سفارش فعال', 'dotkala' ) . '</small></a>';
		if ( dotkala_has_wallet() ) { echo '<a href="' . esc_url( dotkala_wallet_url() ) . '"><strong>' . wp_kses_post( woo_wallet()->wallet->get_wallet_balance( $user->ID ) ) . '</strong><small>' . esc_html__( 'کیف پول', 'dotkala' ) . '</small></a>'; }
		echo '<a href="' . esc_url( dotkala_template_page_url( 'page-templates/wishlist.php' ) ) . '"><strong>' . esc_html( number_format_i18n( count( dotkala_get_wishlist_ids() ) ) ) . '</strong><small>' . esc_html__( 'علاقه‌مندی', 'dotkala' ) . '</small></a></div></section>';
	}
}
add_action( 'wp_enqueue_scripts', static function () {
	if ( class_exists( 'WooCommerce' ) ) {
		wp_enqueue_style( 'dotkala-account', DOTKALA_URI . '/assets/css/customer-account.css', array( 'dotkala-main' ), DOTKALA_VERSION . '.' . filemtime( DOTKALA_DIR . '/assets/css/customer-account.css' ) );
		wp_enqueue_style( 'dotkala-product-cards', DOTKALA_URI . '/assets/css/product-cards.css', array( 'dotkala-main' ), DOTKALA_VERSION . '.' . filemtime( DOTKALA_DIR . '/assets/css/product-cards.css' ) );
		wp_enqueue_script( 'dotkala-account', DOTKALA_URI . '/assets/js/customer-account.js', array(), DOTKALA_VERSION . '.' . filemtime( DOTKALA_DIR . '/assets/js/customer-account.js' ), true );
		if ( dotkala_has_wallet() ) { wp_enqueue_style( 'dotkala-wallet', DOTKALA_URI . '/assets/css/wallet.css', array( 'dotkala-account' ), DOTKALA_VERSION . '.' . filemtime( DOTKALA_DIR . '/assets/css/wallet.css' ) ); }
	}
}, 30 );
