<?php
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! class_exists( 'WooCommerce' ) ) { exit( 1 ); }
$guard = WPMU_PLUGIN_DIR . '/dotkala-checkout-test.php';
$manifest = sys_get_temp_dir() . '/dotkala-checkout-fixture.json';
$mode = $argv[1] ?? 'setup';
if ( in_array( $mode, array( 'inspect', 'cleanup' ), true ) ) {
	$data = is_file( $manifest ) ? json_decode( file_get_contents( $manifest ), true ) : array();
	if ( ! $data ) { exit( 'cleanup' === $mode ? 0 : 1 ); }
	$orders = wc_get_orders( array( 'limit' => -1, 'status' => array_merge( array_keys( wc_get_order_statuses() ), array( 'wc-checkout-draft' ) ), 'meta_query' => array( array( 'key' => '_dotkala_checkout_fixture', 'value' => $data['token'] ) ) ) );
	if ( 'inspect' === $mode ) {
		if ( count( $orders ) !== 1 ) { throw new RuntimeException( 'Expected exactly one tagged order.' ); }
		$order = $orders[0];
		if ( (float) $order->get_total() !== 0.0 || $order->get_customer_id() !== ( $data['customer_id'] ?? 0 ) || ! in_array( $order->get_status(), array( 'processing', 'completed' ), true ) ) { throw new RuntimeException( 'Unexpected checkout order state.' ); }
		if ( ! empty( $data['shipping'] ) && ( '1234567891' !== $order->get_shipping_postcode() || 0.0 !== (float) $order->get_shipping_total() || ! $order->has_shipping_method( 'free_shipping' ) ) ) { throw new RuntimeException( 'Shipping choice/address was not saved.' ); }
		echo wp_json_encode( array( 'id' => $order->get_id(), 'status' => $order->get_status(), 'total' => $order->get_total() ) );
		exit;
	}
	add_filter( 'pre_wp_mail', '__return_true', PHP_INT_MAX );
	foreach ( $orders as $order ) { $order->delete( true ); }
	if ( ! empty( $data['customer_id'] ) && get_user_meta( $data['customer_id'], '_dotkala_checkout_fixture', true ) === $data['token'] ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $data['customer_id'] );
	}
	$coupon = new WC_Coupon( $data['coupon_id'] );
	if ( $coupon->get_id() ) { $coupon->delete( true ); }
	if ( ! empty( $data['zone_id'] ) ) {
		$zone = new WC_Shipping_Zone( $data['zone_id'] );
		if ( $zone->get_zone_name() === 'Dotkala temporary checkout zone ' . $data['token'] ) { $zone->delete(); }
		foreach ( $data['zone_orders'] as $zone_id => $position ) {
			$existing = new WC_Shipping_Zone( $zone_id );
			if ( $existing->get_id() ) { $existing->set_zone_order( $position ); $existing->save(); }
		}
	}
	if ( null === $data['guest_checkout'] ) { delete_option( 'woocommerce_enable_guest_checkout' ); }
	else { update_option( 'woocommerce_enable_guest_checkout', $data['guest_checkout'] ); }
	delete_transient( 'dotkala_checkout_fixture' );
	if ( is_file( $guard ) && file_get_contents( $guard ) === file_get_contents( __DIR__ . '/checkout-guard.php' ) ) { unlink( $guard ); }
	unlink( $manifest );
	exit;
}
if ( is_file( $manifest ) || is_file( $guard ) ) { throw new RuntimeException( 'Existing checkout fixture must be cleaned up first.' ); }
$products = json_decode( file_get_contents( sys_get_temp_dir() . '/dotkala-commerce-fixture.json' ), true );
$data = array( 'token' => wp_generate_uuid4(), 'guest_checkout' => get_option( 'woocommerce_enable_guest_checkout', null ) );
$coupon = new WC_Coupon();
$coupon->set_code( 'dotkala-free-' . wp_generate_uuid4() );
$coupon->set_discount_type( 'percent' );
$coupon->set_amount( 100 );
$coupon->set_product_ids( array( $products['id'] ) );
$coupon->set_usage_limit( 1 );
$data['coupon_id'] = $coupon->save();
$data['coupon'] = $coupon->get_code();
if ( 'setup-shipping' === $mode ) {
	$data['shipping'] = true;
	$physical = wc_get_product( $products['id'] );
	$physical->set_virtual( false );
	$physical->set_tax_status( 'none' );
	$physical->save();
	$data['zone_orders'] = array();
	foreach ( WC_Shipping_Zones::get_zones() as $existing ) { $data['zone_orders'][ $existing['zone_id'] ] = $existing['zone_order']; }
	$zone = new WC_Shipping_Zone();
	$zone->set_zone_name( 'Dotkala temporary checkout zone ' . $data['token'] );
	$zone->set_zone_order( 0 );
	$zone->add_location( 'IR', 'country' );
	$zone->add_location( '1234567891', 'postcode' );
	$data['zone_id'] = $zone->save();
	file_put_contents( $manifest, wp_json_encode( $data ) );
	foreach ( $data['zone_orders'] as $zone_id => $position ) {
		$existing = new WC_Shipping_Zone( $zone_id );
		$existing->set_zone_order( $position + 1 );
		$existing->save();
	}
	$flat_id = $zone->add_shipping_method( 'flat_rate' );
	$free_id = $zone->add_shipping_method( 'free_shipping' );
	$data['flat_rate'] = 'flat_rate:' . $flat_id;
	$data['free_rate'] = 'free_shipping:' . $free_id;
	update_option( 'woocommerce_flat_rate_' . $flat_id . '_settings', array( 'title' => 'Dotkala test flat shipping', 'cost' => '25000', 'tax_status' => 'none' ) );
	$data['shipping_title'] = 'Dotkala test coupon shipping';
	update_option( 'woocommerce_free_shipping_' . $free_id . '_settings', array( 'title' => $data['shipping_title'], 'requires' => 'coupon' ) );
	$coupon->set_free_shipping( true );
	$coupon->save();
}
if ( 'setup-account' === $mode ) {
	add_filter( 'pre_wp_mail', '__return_true', PHP_INT_MAX );
	add_filter( 'pre_http_request', static function () { return new WP_Error( 'local_checkout_test', 'No test HTTP.' ); }, PHP_INT_MAX );
	$data['username'] = 'dk-test-' . wp_generate_uuid4();
	$data['password'] = wp_generate_password( 32, false );
	$data['customer_id'] = wp_create_user( $data['username'], $data['password'], 'dotkala-customer@example.invalid' );
	if ( is_wp_error( $data['customer_id'] ) ) { throw new RuntimeException( $data['customer_id']->get_error_message() ); }
	$user = new WP_User( $data['customer_id'] );
	$user->set_role( 'customer' );
	update_user_meta( $data['customer_id'], '_dotkala_checkout_fixture', $data['token'] );
}
file_put_contents( $manifest, wp_json_encode( $data ) );
set_transient( 'dotkala_checkout_fixture', $data, HOUR_IN_SECONDS );
wp_mkdir_p( WPMU_PLUGIN_DIR );
copy( __DIR__ . '/checkout-guard.php', $guard );
update_option( 'woocommerce_enable_guest_checkout', 'yes' );
echo wp_json_encode( $data );
