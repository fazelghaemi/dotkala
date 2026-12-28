<?php
/** Copied temporarily to mu-plugins by the local checkout test. */
if ( ! defined( 'ABSPATH' ) ) { http_response_code( 404 ); exit; }
$dotkala_checkout_fixture = get_transient( 'dotkala_checkout_fixture' );
if ( ! is_array( $dotkala_checkout_fixture ) || ! in_array( wp_parse_url( get_option( 'home' ), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! hash_equals( $dotkala_checkout_fixture['token'], (string) ( $_COOKIE['dotkala_checkout_test'] ?? '' ) ) ) { return; }
add_filter( 'pre_wp_mail', '__return_true', PHP_INT_MAX );
add_filter( 'woocommerce_defer_transactional_emails', '__return_false', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'local_checkout_test', 'Outbound HTTP disabled for the checkout test.' ); }, PHP_INT_MAX );
add_action( 'woocommerce_new_order', static function ( $order_id ) use ( $dotkala_checkout_fixture ) {
	$order = wc_get_order( $order_id );
	if ( $order ) {
		$order->update_meta_data( '_dotkala_checkout_fixture', $dotkala_checkout_fixture['token'] );
		$order->save_meta_data();
	}
}, 10 );
