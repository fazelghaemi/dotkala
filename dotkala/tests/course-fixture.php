<?php
/** Local fixture for a paid course, enrolled customer and completed order. */
if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! class_exists( 'WooCommerce' ) ) {
	exit( 1 );
}
add_filter( 'pre_wp_mail', '__return_true' );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'dotkala_course_fixture_offline' ); } );

$file = sys_get_temp_dir() . '/dotkala-course-fixture.json';
if ( 'cleanup' === ( $argv[1] ?? '' ) ) {
	if ( ! is_file( $file ) ) {
		exit;
	}
	$data = json_decode( file_get_contents( $file ), true );
	$order = empty( $data['order'] ) ? null : wc_get_order( $data['order'] );
	if ( $order && 'yes' === $order->get_meta( '_dotkala_test_fixture' ) ) {
		$order->delete( true );
	}
	if ( ! empty( $data['product'] ) && 'yes' === get_post_meta( $data['product'], '_dotkala_test_fixture', true ) ) {
		wp_delete_post( $data['product'], true );
	}
	if ( ! empty( $data['user'] ) && 'yes' === get_user_meta( $data['user'], '_dotkala_test_fixture', true ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $data['user'] );
	}
	unlink( $file );
	exit;
}
if ( is_file( $file ) ) {
	exit( 2 );
}

$product = new WC_Product_Simple();
$product->set_name( 'Dotkala course QA' );
$product->set_status( 'publish' );
$product->set_virtual( true );
$product->set_regular_price( '100' );
$product->update_meta_data( '_dotkala_test_fixture', 'yes' );
$id = $product->save();
$data = array(
	'product' => $id,
	'username' => 'dotkala-course-' . wp_generate_password( 12, false ),
	'editor' => admin_url( 'admin.php?page=dotkala-settings&module=dotkala-course-curriculum&product=' . $id ),
	'player' => add_query_arg( 'nias_modern', '1', get_permalink( $id ) ),
);
file_put_contents( $file, wp_json_encode( $data ) );
$password = wp_generate_password( 24 );
$user = wp_insert_user( array( 'user_login' => $data['username'], 'user_pass' => $password, 'role' => 'customer' ) );
if ( is_wp_error( $user ) ) {
	exit( 3 );
}
update_user_meta( $user, '_dotkala_test_fixture', 'yes' );
$data['user'] = $user;
file_put_contents( $file, wp_json_encode( $data ) );
$order = wc_create_order( array( 'customer_id' => $user ) );
if ( is_wp_error( $order ) ) {
	exit( 4 );
}
$order->update_meta_data( '_dotkala_test_fixture', 'yes' );
$order->add_product( $product );
$order->set_status( 'completed' );
$data['order'] = $order->save();
file_put_contents( $file, wp_json_encode( $data ) );
$data['password'] = $password;
echo wp_json_encode( $data );
