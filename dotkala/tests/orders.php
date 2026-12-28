<?php
/** Local order regression. No gateway calls, outgoing HTTP or email. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! class_exists( 'WooCommerce' ) ) { exit( 1 ); }
add_filter( 'pre_wp_mail', '__return_true', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'test_network_disabled', 'Order test has no outbound network.' ); }, PHP_INT_MAX );
$product = $coupon = $order = $refund = null;
function dotkala_order_check( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
}
try {
	$product = new WC_Product_Simple();
	$product->set_name( 'Dotkala temporary order regression' );
	$product->set_status( 'publish' );
	$product->set_regular_price( '100000' );
	$product->set_tax_status( 'none' );
	$product->set_virtual( true );
	$product->set_manage_stock( true );
	$product->set_stock_quantity( 3 );
	$product->save();
	$coupon = new WC_Coupon();
	$coupon->set_code( 'dotkala-test-' . wp_generate_uuid4() );
	$coupon->set_discount_type( 'percent' );
	$coupon->set_amount( 10 );
	$coupon->save();
	$order = wc_create_order();
	dotkala_order_check( ! is_wp_error( $order ), 'Order creation failed' );
	$item_id = $order->add_product( $product, 2 );
	$order->set_billing_email( 'test@example.invalid' );
	$result = $order->apply_coupon( $coupon->get_code() );
	dotkala_order_check( ! is_wp_error( $result ), 'Coupon application failed' );
	$order->calculate_totals();
	dotkala_order_check( 180000.0 === (float) $order->get_total(), 'Discounted order total is incorrect' );
	$order->save();
	wc_reduce_stock_levels( $order->get_id() );
	dotkala_order_check( 1 === wc_get_product( $product->get_id() )->get_stock_quantity(), 'Stock reduction failed' );
	$refund = wc_create_refund( array(
		'order_id' => $order->get_id(), 'amount' => 180000, 'reason' => 'Local theme regression',
		'refund_payment' => false, 'restock_items' => true,
		'line_items' => array( $item_id => array( 'qty' => 2, 'refund_total' => 180000, 'refund_tax' => array() ) ),
	) );
	dotkala_order_check( ! is_wp_error( $refund ), 'Local refund creation failed' );
	dotkala_order_check( 3 === wc_get_product( $product->get_id() )->get_stock_quantity(), 'Refund restocking failed' );
	echo "PASS: local order total, coupon, stock reduction and refund restocking with theme hooks active. No payment gateway tested.\n";
} catch ( Throwable $error ) {
	fwrite( STDERR, $error->getMessage() . "\n" );
	$failed = true;
} finally {
	foreach ( array( $refund, $order, $coupon, $product ) as $record ) {
		if ( is_object( $record ) && method_exists( $record, 'delete' ) ) { $record->delete( true ); }
	}
}
exit( empty( $failed ) ? 0 : 1 );
