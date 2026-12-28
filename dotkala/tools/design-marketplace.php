<?php
/** Apply the D2-inspired storefront to the managed local homepage. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! class_exists( '\Elementor\Plugin' ) || ! class_exists( 'WooCommerce' ) ) { exit( 1 ); }
$pages = get_option( 'dotkala_designed_pages', array() );
$home = absint( $pages['home'] ?? 0 );
if ( ! $home || 'home' !== get_post_meta( $home, '_dotkala_designed_page', true ) ) { throw new RuntimeException( 'Build managed pages first.' ); }
if ( false === get_option( 'dotkala_marketplace_design_backup', false ) ) {
	update_option( 'dotkala_marketplace_design_backup', array( 'home_data' => get_post_meta( $home, '_elementor_data', true ), 'theme_mods' => get_theme_mods() ), false );
}
function dotkala_market_widget( $name, $settings = array(), $id = '' ) {
	return array( 'id' => $id ?: substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 7 ), 'elType' => 'widget', 'widgetType' => $name, 'settings' => $settings, 'elements' => array() );
}
$shop = wc_get_page_permalink( 'shop' );
$slides = array( array( 'title' => 'انتخاب‌های تازه، خریدی متفاوت', 'description' => 'دنیایی از انتخاب، برای هر روز شما', 'button' => 'مشاهده محصولات', 'image' => array( 'url' => DOTKALA_URI . '/assets/images/marketplace-hero-v1.png' ), 'link' => array( 'url' => $shop ) ) );
if ( is_file( DOTKALA_DIR . '/assets/images/marketplace-fashion-v1.png' ) ) {
	$slides[] = array( 'title' => 'همراه سبک زندگی شما', 'description' => 'انتخاب‌های کاربردی برای روزهای پیش رو', 'button' => 'کشف تازه‌ها', 'image' => array( 'url' => DOTKALA_URI . '/assets/images/marketplace-fashion-v1.png' ), 'link' => array( 'url' => $shop ) );
}
$shortcuts = array();
foreach ( array(
	array( 'فروشگاه', 'cart', $shop ), array( 'پیشنهادهای ویژه', 'tag', home_url( '/#offers' ) ),
	array( 'مقایسه', 'compare', get_permalink( $pages['compare'] ) ), array( 'علاقه‌مندی‌ها', 'heart', get_permalink( $pages['wishlist'] ) ),
	array( 'پیگیری سفارش', 'truck', get_permalink( $pages['tracking'] ) ), array( 'حساب من', 'user', wc_get_page_permalink( 'myaccount' ) ),
	array( 'راهنمای خرید', 'check', get_permalink( $pages['faq'] ) ), array( 'مجله فروشگاه', 'list', get_permalink( $pages['blog'] ) ),
) as $item ) { $shortcuts[] = array( 'title' => $item[0], 'description' => '', 'icon' => $item[1], 'link' => array( 'url' => $item[2] ) ); }
$tiles = array();
$products = wc_get_products( array( 'status' => 'publish', 'limit' => 4, 'orderby' => 'date', 'order' => 'DESC' ) );
foreach ( $products as $index => $product ) {
	$tiles[] = array( 'title' => $product->get_name(), 'description' => 'انتخابی برای شما', 'image' => array( 'id' => $product->get_image_id() ), 'color' => array( '#f2dfeb', '#f8e7d8', '#e5e8f1', '#f2ddd8' )[ $index ], 'link' => array( 'url' => $product->get_permalink() ) );
}
$widgets = array(
	dotkala_market_widget( 'dotkala-story-strip', array( 'limit' => 12, 'source' => 'products' ) ),
	dotkala_market_widget( 'dotkala-market-banner', array( 'slides' => $slides, 'heading_tag' => 'h1' ) ),
	dotkala_market_widget( 'dotkala-service-grid', array( 'layout' => 'shortcuts', 'items' => $shortcuts ) ),
	dotkala_market_widget( 'dotkala-offer-rail', array( 'heading' => 'پیشنهادهای ویژه', 'source' => 'recent', 'scheme' => 'pink', 'limit' => 10, '_element_id' => 'offers' ) ),
	dotkala_market_widget( 'dotkala-promo-tiles', array( 'items' => $tiles ) ),
	dotkala_market_widget( 'dotkala-offer-rail', array( 'heading' => 'انتخاب‌های تازه', 'source' => 'recent', 'scheme' => 'dark', 'limit' => 10 ) ),
	dotkala_market_widget( 'dotkala-category-cards', array( 'heading' => 'خرید بر اساس دسته‌بندی', 'limit' => 8 ) ),
	dotkala_market_widget( 'dotkala-offer-rail', array( 'heading' => 'منتخب فروشگاه', 'source' => 'popular', 'scheme' => 'plain', 'limit' => 10 ) ),
	dotkala_market_widget( 'dotkala-blog-post-grid', array( 'heading' => 'تازه‌های مجله', 'limit' => 3 ) ),
);
$data = array( array( 'id' => 'dkmarket', 'elType' => 'container', 'settings' => array( 'content_width' => 'full', 'gap' => array( 'unit' => 'px', 'size' => 24 ), 'padding' => array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '48', 'left' => '0', 'isLinked' => false ) ), 'elements' => $widgets ) );
wp_save_post_revision( $home );
update_post_meta( $home, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );
delete_post_meta( $home, '_elementor_element_cache' );
\Elementor\Core\Files\CSS\Post::create( $home )->delete();
foreach ( array( 'header_layout' => 'marketplace', 'accent' => '#ef0048', 'accent_hover' => '#ca003d', 'text_color' => '#242633', 'container_width' => 1360, 'topbar_enabled' => false, 'dark_mode_toggle' => false ) as $key => $value ) { set_theme_mod( 'dotkala_' . $key, $value ); }
echo 'Marketplace homepage applied: ' . get_permalink( $home );
