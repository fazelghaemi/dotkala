<?php
/** Owned local sample catalog/account data; never sends mail or runs order workflows. */
if ( PHP_SAPI !== 'cli' ) { exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) { exit( 1 ); }
add_filter( 'pre_wp_mail', '__return_true' );
foreach ( array_keys( wc_get_order_statuses() ) as $status ) {
	$status = str_replace( 'wc-', '', $status ); remove_all_actions( 'woocommerce_order_status_' . $status ); remove_all_actions( 'woocommerce_order_status_pending_to_' . $status );
}
foreach ( array( 'woocommerce_order_status_changed', 'woocommerce_order_payment_status_changed', 'woocommerce_new_order', 'woocommerce_update_order', 'woocommerce_order_note_added' ) as $hook ) { remove_all_actions( $hook ); }
$demo = get_option( 'dotkala_customer_card_demo', array() );
$account_id = wc_get_page_id( 'myaccount' );
if ( 'account' === get_post_meta( $account_id, '_dotkala_designed_page', true ) ) {
	// Canvas removes the store header and the account page frame.
	update_post_meta( $account_id, '_wp_page_template', 'default' );
}
if ( empty( $demo['category'] ) || 'cards' !== get_term_meta( $demo['category'], '_dotkala_demo', true ) ) {
	$term = wp_insert_term( 'نمونه کارت‌های دات‌کالا', 'product_cat' ); if ( is_wp_error( $term ) ) { throw new RuntimeException( $term->get_error_message() ); }
	$demo['category'] = $term['term_id']; update_term_meta( $demo['category'], '_dotkala_demo', 'cards' ); update_option( 'dotkala_customer_card_demo', $demo, false );
}
foreach ( array( 'normal' => array( 'کلاه روزمره با طراحی ساده و قابل استفاده در همه فصل‌ها — نمونه', '1250000', '', 'instock', 106 ), 'sale' => array( 'پیراهن پنبه‌ای — محصول تخفیف‌دار نمونه', '3500000', '2950000', 'instock', 104 ), 'unavailable' => array( 'کاپشن سبک — نمونه کالای ناموجود', '8900000', '', 'outofstock', 102 ), 'premium' => array( 'پوشاک سفارشی با عنوان طولانی برای بررسی شکست خطوط و نمایش قیمت — نمونه', '125000000000', '', 'instock', 100 ) ) as $key => $data ) {
	if ( ! empty( $demo['products'][$key] ) && 'cards-' . $key === get_post_meta( $demo['products'][$key], '_dotkala_demo_kind', true ) ) { continue; }
	$p = new WC_Product_Simple(); $p->set_name( $data[0] ); $p->set_status( 'publish' ); $p->set_regular_price( $data[1] ); $p->set_sale_price( $data[2] ); $p->set_stock_status( $data[3] ); $p->set_short_description( 'داده نمایشی برای بررسی طراحی، اندازه تصویر، عنوان، قیمت و عملکرد دکمه‌های محصول.' ); $p->set_category_ids( array( $demo['category'] ) );
	$source = wc_get_product( $data[4] ); if ( $source ) { $p->set_image_id( $source->get_image_id() ); }
	$p->update_meta_data( '_dotkala_demo_kind', 'cards-' . $key ); $demo['products'][$key] = $p->save(); update_option( 'dotkala_customer_card_demo', $demo, false );
}
if ( empty( $demo['page'] ) || 'cards-gallery' !== get_post_meta( $demo['page'], '_dotkala_demo_kind', true ) ) {
	$demo['page'] = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'گالری طراحی کارت‌های محصول', 'meta_input' => array( '_dotkala_demo_kind' => 'cards-gallery' ) ), true );
	if ( is_wp_error( $demo['page'] ) ) { throw new RuntimeException( 'Gallery page failed.' ); } update_option( 'dotkala_customer_card_demo', $demo, false );
}
$elements = array();
foreach ( dotkala_card_style_choices() as $style => $label ) { $elements[] = array( 'id' => substr( md5( $style ), 0, 7 ), 'elType' => 'widget', 'widgetType' => 'dotkala-product-collection', 'settings' => array( 'heading' => $label, 'description' => 'محصولات نمونه برای مقایسه طراحی کارت‌ها', 'source' => 'category', 'category' => (string) $demo['category'], 'limit' => 4, 'columns' => 4, 'columns_mobile' => 2, 'card_style' => $style ), 'elements' => array() ); }
$data = array( array( 'id' => 'carddemo', 'elType' => 'container', 'settings' => array( 'content_width' => 'full', 'gap' => array( 'unit' => 'px', 'size' => 36 ) ), 'elements' => $elements ) );
update_post_meta( $demo['page'], '_elementor_edit_mode', 'builder' ); update_post_meta( $demo['page'], '_elementor_data', wp_slash( wp_json_encode( $data ) ) ); delete_post_meta( $demo['page'], '_elementor_element_cache' ); \Elementor\Core\Files\CSS\Post::create( $demo['page'] )->delete();
$password = getenv( 'DOTKALA_DEMO_PASSWORD' );
if ( $password ) {
	$user = get_user_by( 'login', 'dotkala-demo' );
	if ( $user && ! get_user_meta( $user->ID, '_dotkala_demo_account', true ) ) { throw new RuntimeException( 'Unowned demo username.' ); }
	if ( ! $user ) { $uid = wp_insert_user( array( 'user_login' => 'dotkala-demo', 'user_pass' => $password, 'user_email' => 'dotkala-demo@example.invalid', 'display_name' => 'نیما — حساب نمونه', 'role' => 'customer' ) ); if ( is_wp_error( $uid ) ) { throw new RuntimeException( $uid->get_error_message() ); } update_user_meta( $uid, '_dotkala_demo_account', 1 ); } else { $uid = $user->ID; wp_set_password( $password, $uid ); }
	$address = array( 'first_name' => 'نیما', 'last_name' => 'نمونه', 'country' => 'IR', 'state' => 'THR', 'city' => 'تهران', 'address_1' => 'نشانی نمایشی، خیابان نمونه، پلاک ۱۰', 'postcode' => '1111111111', 'email' => 'dotkala-demo@example.invalid', 'phone' => '09120000000' );
	foreach ( array( 'billing', 'shipping' ) as $group ) { foreach ( $address as $field => $value ) { update_user_meta( $uid, $group . '_' . $field, $value ); } }
	foreach ( array( 'completed', 'processing', 'on-hold' ) as $status ) {
		$existing = ! empty( $demo['orders'][$status] ) ? wc_get_order( $demo['orders'][$status] ) : null;
		if ( $existing && 'customer-demo' === $existing->get_meta( '_dotkala_demo' ) && $existing->get_customer_id() === $uid ) { continue; }
		$order = wc_create_order( array( 'customer_id' => $uid, 'status' => 'pending' ) ); if ( is_wp_error( $order ) ) { throw new RuntimeException( $order->get_error_message() ); }
		$order->add_product( wc_get_product( $demo['products']['normal'] ), 1 ); $order->set_address( $address, 'billing' ); $order->set_address( $address, 'shipping' ); $order->update_meta_data( '_dotkala_demo', 'customer-demo' ); $order->set_customer_note( 'سفارش نمونه برای اعتبارسنجی پنل کاربری؛ بدون پرداخت یا ارسال واقعی.' ); $order->calculate_totals(); $order->set_status( $status ); $order->save(); $demo['orders'][$status] = $order->get_id();
	}
	if ( dotkala_has_wallet() && ! get_user_meta( $uid, '_dotkala_demo_wallet_credit', true ) ) {
		$transaction = woo_wallet()->wallet->credit( $uid, 250000, 'اعتبار آزمایشی دات‌کالا — داده نمونه محلی؛ بدون پرداخت واقعی' );
		if ( ! $transaction ) { throw new RuntimeException( 'Sample wallet credit failed.' ); }
		update_user_meta( $uid, '_dotkala_demo_wallet_credit', $transaction );
	}
	$demo['user'] = $uid; update_option( 'dotkala_customer_card_demo', $demo, false );
}
echo wp_json_encode( array( 'gallery' => get_permalink( $demo['page'] ), 'account' => wc_get_page_permalink( 'myaccount' ), 'demo' => $demo ) );
