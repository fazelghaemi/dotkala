<?php
defined( 'ABSPATH' ) || exit;
function dotkala_admin_field_panel( $section, $key ) {
	if ( 'general' === $section ) {
		foreach ( array( 'topbar_' => 'announcement', 'preloader_' => 'preloader', 'woocommerce_notice_' => 'notices' ) as $prefix => $panel ) { if ( 0 === strpos( $key, $prefix ) ) { return $panel; } }
		return 'general';
	}
	if ( 'shop' === $section ) {
		if ( 0 === strpos( $key, 'service_' ) ) { return 'services'; }
		if ( in_array( $key, array( 'wishlist', 'compare', 'quick_view', 'sticky_add_to_cart' ), true ) ) { return 'interaction'; }
		return in_array( $key, array( 'product_card_style', 'product_hover', 'show_badges' ), true ) ? 'cards' : 'catalog';
	}
	return 'general';
}
function dotkala_admin_panels( $section ) {
	$labels = array( 'general' => 'عمومی', 'announcement' => 'نوار اعلان', 'preloader' => 'پیش‌بارگذاری', 'notices' => 'اعلان‌های فروشگاه', 'catalog' => 'آرشیو و فیلترها', 'cards' => 'کارت محصول', 'interaction' => 'تعامل و خرید', 'services' => 'خدمات فروشگاه' );
	$panels = array();
	foreach ( array_keys( dotkala_admin_field_groups()[$section]['fields'] ?? array() ) as $key ) { $panel = dotkala_admin_field_panel( $section, $key ); $panels[$panel] = $labels[$panel]; }
	return $panels;
}
function dotkala_admin_settings_navigation() {
	$base = 'admin.php?page=dotkala-settings';
	$groups = array(
		'general' => array( 'پیکربندی عمومی', 'settings', array() ),
		'design' => array( 'پیکربندی نمایشی', 'grid', array( array( 'ظاهر و رنگ‌ها', $base . '&section=design' ), array( 'قالب‌های المنتوری', $base . '&section=templates' ) ) ),
		'navigation' => array( 'پیکربندی موبایل و منو', 'mobile', array() ),
		'header' => array( 'پیکربندی هدر', 'grid', array( array( 'هدر و اطلاعات تماس', $base . '&section=header' ) ) ),
		'login-sms' => array( 'ورود، عضویت و پیامک', 'message', array() ),
		'domain-security' => array( 'امنیت و دسترسی', 'shield', array() ),
		'stories' => array( 'پیکربندی استوری', 'file', array() ),
		'shop' => array( 'فروشگاه و آرشیو کالا', 'store', array() ),
		'store-features' => array( 'ووکامرس و جریان خرید', 'cart', array() ),
		'account' => array( 'حساب کاربری', 'user', array( array( 'پنل و امکانات مشتری', $base . '&module=dotkala-store-tools&tab=account' ) ) ),
		'checkout' => array( 'سبد و تسویه حساب', 'bag', array( array( 'سبد خرید', $base . '&module=dotkala-store-tools&tab=cart' ), array( 'تکمیل سفارش', $base . '&module=dotkala-store-tools&tab=checkout' ), array( 'صفحه تشکر', $base . '&module=dotkala-store-tools&tab=thank-you' ) ) ),
		'product-management' => array( 'مدیریت محصولات', 'bag', array() ),
		'blog' => array( 'نوشته‌ها و مجله', 'file', array( array( 'نمایش نوشته‌ها', $base . '&section=blog' ) ) ),
		'footer' => array( 'پیکربندی فوتر', 'grid', array( array( 'محتوا و ابزارهای فوتر', $base . '&section=footer' ) ) ),
		'course-management' => array( 'دوره و محتوای آموزشی', 'file', array() ),
		'access-management' => array( 'محدودیت‌های محتوا', 'shield', array() ),
		'other' => array( 'ابزارها و تنظیمات دیگر', 'settings', array() ),
	);
	foreach ( array( 'general', 'shop' ) as $section ) { foreach ( dotkala_admin_panels( $section ) as $panel => $label ) { $groups[$section][2][] = array( $label, $base . '&section=' . $section . '&panel=' . $panel ); } }
	$modules = dotkala_modules(); $seen = array();
	foreach ( $modules as $slug => $module ) { $groups[$slug][2][] = array( $module['name'], $base . '&module=' . $module['route'] ); $seen[$module['route']] = true; }
	global $submenu;
	foreach ( (array) ( $submenu['dotkala-settings'] ?? array() ) as $item ) {
		if ( empty( $item[2] ) || ! current_user_can( $item[1] ) || 'dotkala-settings' === $item[2] || false !== strpos( $item[2], '.php' ) ) { continue; }
		$route = dotkala_admin_route_for_page( $item[2] ); if ( isset( $seen[$route] ) ) { continue; } $seen[$route] = true;
		$group = 'other';
		foreach ( array( 'readysms' => 'login-sms', 'storypro' => 'stories', 'readystore' => 'store-features', 'owpm' => 'product-management', 'nias' => 'course-management', 'rsdb' => 'domain-security', 'seenav' => 'navigation', 'readylock' => 'access-management' ) as $prefix => $key ) { if ( 0 === strpos( $item[2], $prefix ) ) { $group = $key; break; } }
		$groups[$group][2][] = array( wp_strip_all_tags( $item[0] ), $base . '&module=' . rawurlencode( $route ) );
	}
	echo '<nav class="dk-admin-settings-nav" aria-label="' . esc_attr__( 'بخش‌های تنظیمات قالب', 'dotkala' ) . '">';
	dotkala_dashboard_link( __( 'هاب دات‌کالا', 'dotkala' ), $base, 'Shopping, Ecommerce/shop.svg' );
	foreach ( $groups as $group ) {
		if ( ! $group[2] ) { continue; }
		echo '<details class="dk-admin-nav-group"><summary>' . dotkala_icon( $group[1] ) . '<span>' . esc_html( $group[0] ) . '</span>' . dotkala_icon( 'chevron-left' ) . '</summary><div>';
		foreach ( $group[2] as $item ) { dotkala_dashboard_link( $item[0], $item[1], 'Arrows/alt-arrow-left.svg' ); }
		echo '</div></details>';
	}
	echo '</nav>';
}
