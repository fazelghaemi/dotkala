<?php
/** Build managed Elementor storefront pages on the authorized local site. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! class_exists( '\Elementor\Plugin' ) || ! class_exists( 'WooCommerce' ) ) { exit( 1 ); }
function dotkala_design_widget( $name, $settings = array() ) {
	return array( 'id' => substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 7 ), 'elType' => 'widget', 'widgetType' => $name, 'settings' => $settings, 'elements' => array() );
}
$shop = wc_get_page_permalink( 'shop' );
$commerce_sources = array();
foreach ( array( 'cart', 'checkout' ) as $kind ) {
	$source_id = wc_get_page_id( $kind );
	$commerce_sources[ $kind ] = get_post_meta( $source_id, '_dotkala_commerce_block_content', true ) ?: get_post_field( 'post_content', $source_id );
}
$faq_items = array(
	array( 'question' => 'چطور سفارش ثبت کنم؟', 'answer' => 'محصول را انتخاب کنید، گزینه‌های آن را مشخص کنید و به سبد خرید اضافه کنید. سپس نشانی و روش ارسال را در مرحله پرداخت تکمیل کنید.' ),
	array( 'question' => 'هزینه ارسال چطور محاسبه می‌شود؟', 'answer' => 'روش‌ها و هزینه‌های ارسال پس از تکمیل نشانی در مرحله پرداخت نمایش داده می‌شوند.' ),
	array( 'question' => 'چطور وضعیت سفارش را ببینم؟', 'answer' => 'از بخش سفارش‌های حساب کاربری یا صفحه پیگیری سفارش، با شماره سفارش و ایمیل ثبت‌شده وضعیت آن را مشاهده کنید.' ),
	array( 'question' => 'چطور محصولات را مقایسه کنم؟', 'answer' => 'دکمه مقایسه را روی کارت محصولات انتخاب کنید؛ سپس صفحه مقایسه را باز کنید تا مشخصات آن‌ها را کنار هم ببینید.' ),
);
$pages = array(
	'faq' => array( 'title' => 'پرسش‌های متداول', 'widgets' => array( dotkala_design_widget( 'dotkala-faq', array( 'heading' => 'پاسخ پرسش‌های شما', 'items' => $faq_items ) ) ) ),
	'tracking' => array( 'title' => 'پیگیری سفارش', 'widgets' => array( dotkala_design_widget( 'dotkala-order-tracking', array( 'heading' => 'وضعیت سفارش شما' ) ) ) ),
	'home' => array( 'title' => 'خانه', 'widgets' => array(
		dotkala_design_widget( 'dotkala-hero', array( 'eyebrow' => get_bloginfo( 'name' ), 'title' => 'با آگاهی انتخاب کنید', 'description' => 'محصولات را کشف کنید، مشخصات را مقایسه کنید و خریدتان را آنلاین انجام دهید.', 'primary_text' => 'مشاهده فروشگاه', 'primary_link' => array( 'url' => $shop ), 'secondary_text' => 'حساب کاربری', 'secondary_link' => array( 'url' => wc_get_page_permalink( 'myaccount' ) ) ) ),
		dotkala_design_widget( 'dotkala-category-cards', array( 'heading' => 'دسته‌بندی‌های فروشگاه' ) ),
		dotkala_design_widget( 'dotkala-product-collection', array( 'heading' => 'پیشنهادهای ویژه', 'source' => 'sale', 'limit' => 8 ) ),
		dotkala_design_widget( 'dotkala-product-collection', array( 'heading' => 'تازه‌های فروشگاه', 'source' => 'recent', 'limit' => 8 ) ),
		dotkala_design_widget( 'dotkala-service-grid', array( 'items' => array(
			array( 'title' => 'انتخاب آگاهانه', 'description' => 'مشخصات محصولات را پیش از خرید بررسی و مقایسه کنید.', 'icon' => 'compare', 'link' => array( 'url' => $shop ) ),
			array( 'title' => 'مدیریت سفارش‌ها', 'description' => 'سوابق خرید و اطلاعات حساب را یک‌جا ببینید.', 'icon' => 'user', 'link' => array( 'url' => wc_get_page_permalink( 'myaccount' ) ) ),
			array( 'title' => 'پیگیری خرید', 'description' => 'وضعیت سفارش ثبت‌شده خود را بررسی کنید.', 'icon' => 'truck', 'link' => array() ),
		) ) ),
		dotkala_design_widget( 'dotkala-blog-post-grid', array( 'heading' => 'مجله فروشگاه', 'limit' => 3 ) ),
		dotkala_design_widget( 'dotkala-faq', array( 'heading' => 'راهنمای خرید', 'items' => array_slice( $faq_items, 0, 3 ) ) ),
	) ),
);
$pages['wishlist'] = array( 'title' => 'علاقه‌مندی‌های من', 'widgets' => array( dotkala_design_widget( 'dotkala-wishlist' ) ) );
$pages['compare'] = array( 'title' => 'مقایسه محصولات', 'widgets' => array( dotkala_design_widget( 'dotkala-compare' ) ) );
$pages['account'] = array( 'title' => 'حساب کاربری', 'widgets' => array( dotkala_design_widget( 'dotkala-customer-account' ) ) );
$pages['cart'] = array( 'title' => 'سبد خرید', 'widgets' => array( dotkala_design_widget( 'dotkala-cart' ) ) );
$pages['checkout'] = array( 'title' => 'تکمیل سفارش', 'widgets' => array( dotkala_design_widget( 'dotkala-checkout' ) ) );
$pages['blog'] = array( 'title' => 'مجله فروشگاه', 'widgets' => array( dotkala_design_widget( 'dotkala-blog-categories' ), dotkala_design_widget( 'dotkala-blog-post-grid', array( 'limit' => 12 ) ) ) );
$pages['about'] = array( 'title' => 'درباره فروشگاه', 'widgets' => array( dotkala_design_widget( 'dotkala-editorial', array( 'heading' => get_bloginfo( 'name' ), 'body' => 'محصولات فروشگاه را بررسی کنید و با مقایسه مشخصات، گزینه مناسب خود را انتخاب کنید. جزئیات سفارش، روش ارسال و مبلغ نهایی پیش از ثبت خرید نمایش داده می‌شوند.' ) ), dotkala_design_widget( 'dotkala-category-cards', array( 'heading' => 'کشف دسته‌بندی‌ها' ) ) ) );
$pages['contact'] = array( 'title' => 'ارتباط با فروشگاه', 'widgets' => array( dotkala_design_widget( 'dotkala-store-contact' ), dotkala_design_widget( 'dotkala-order-tracking', array( 'heading' => 'پیگیری خرید' ) ), dotkala_design_widget( 'dotkala-faq', array( 'heading' => 'راهنمای سفارش', 'items' => $faq_items ) ) ) );
$managed = get_option( 'dotkala_designed_pages', array() );
foreach ( $pages as $key => $definition ) {
	if ( 'home' === $key ) {
		$definition['widgets'][0]['settings']['title_tag'] = 'h1';
		$definition['widgets'][4]['settings']['items'][2]['link'] = array( 'url' => get_permalink( $managed['tracking'] ) );
	}
	$id = isset( $managed[ $key ] ) ? absint( $managed[ $key ] ) : 0;
	if ( $id && ( ! get_post( $id ) || get_post_meta( $id, '_dotkala_designed_page', true ) !== $key ) ) { $id = 0; }
	if ( ! $id ) {
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'dotkala-' . $key, 'post_title' => $definition['title'] ), true );
		if ( is_wp_error( $id ) ) { throw new RuntimeException( $id->get_error_message() ); }
		update_post_meta( $id, '_dotkala_designed_page', $key );
	} else { wp_save_post_revision( $id ); }
	if ( isset( $commerce_sources[ $key ] ) ) {
		update_post_meta( $id, '_dotkala_commerce_block_content', $commerce_sources[ $key ] );
		wp_update_post( array( 'ID' => $id, 'post_content' => $commerce_sources[ $key ] ) );
	}
	$elements = array( array( 'id' => 'dkmain', 'elType' => 'container', 'settings' => array( 'content_width' => 'full', 'gap' => array( 'unit' => 'px', 'size' => 32 ), 'padding' => array( 'unit' => 'px', 'top' => '24', 'right' => '0', 'bottom' => '48', 'left' => '0', 'isLinked' => false ) ), 'elements' => $definition['widgets'] ) );
	update_post_meta( $id, '_elementor_edit_mode', 'builder' );
	if ( 'account' === $key ) { update_post_meta( $id, '_wp_page_template', 'default' ); }
	update_post_meta( $id, '_elementor_template_type', 'wp-page' );
	update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
	update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $elements ) ) );
	delete_post_meta( $id, '_elementor_element_cache' );
	\Elementor\Core\Files\CSS\Post::create( $id )->delete();
	$managed[ $key ] = $id;
}
update_option( 'dotkala_designed_pages', $managed, false );
if ( ! get_option( 'dotkala_commerce_design_backup' ) ) {
	$backup = array();
	foreach ( array( 'cart', 'checkout', 'myaccount' ) as $kind ) { $backup[ $kind ] = wc_get_page_id( $kind ); }
	update_option( 'dotkala_commerce_design_backup', $backup, false );
}
foreach ( array( 'cart' => 'cart', 'checkout' => 'checkout', 'myaccount' => 'account' ) as $kind => $key ) {
	update_option( 'woocommerce_' . $kind . '_page_id', $managed[ $key ] );
}
if ( ! get_option( 'dotkala_home_design_backup' ) ) {
	update_option( 'dotkala_home_design_backup', array( 'show_on_front' => get_option( 'show_on_front' ), 'page_on_front' => get_option( 'page_on_front' ) ), false );
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $managed['home'] );
if ( false === get_option( 'dotkala_navigation_design_backup', false ) ) {
	update_option( 'dotkala_navigation_design_backup', get_theme_mod( 'nav_menu_locations', array() ), false );
}
$menus = get_option( 'dotkala_designed_menus', array() );
$menu_pages = array(
	'primary' => array( $managed['home'], wc_get_page_id( 'shop' ), $managed['blog'], $managed['about'], $managed['contact'] ),
	'footer' => array( $managed['faq'], $managed['tracking'], $managed['wishlist'], $managed['compare'], $managed['account'] ),
);
$locations = get_theme_mod( 'nav_menu_locations', array() );
foreach ( $menu_pages as $location => $page_ids ) {
	$menu_id = absint( $menus[ $location ] ?? 0 );
	if ( ! $menu_id || ! wp_get_nav_menu_object( $menu_id ) ) {
		$menu_id = wp_create_nav_menu( 'Dotkala ' . ucfirst( $location ) );
		if ( is_wp_error( $menu_id ) ) { throw new RuntimeException( $menu_id->get_error_message() ); }
		foreach ( $page_ids as $position => $page_id ) {
			wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-object-id' => $page_id, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-position' => $position + 1 ) );
		}
		$menus[ $location ] = $menu_id;
	}
	$locations[ $location ] = $menu_id;
}
$locations['mobile'] = $menus['primary'];
set_theme_mod( 'nav_menu_locations', $locations );
update_option( 'dotkala_designed_menus', $menus, false );
echo wp_json_encode( array_map( 'get_permalink', $managed ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
