<?php
/** Local browser fixture: exercises the production OTP handlers with a simulated SMS provider. */
defined( 'ABSPATH' ) || exit;
$dotkala_sms_fixture = get_transient( 'dotkala_sms_fixture' );
$dotkala_sms_cookie = $_COOKIE['dotkala_sms_test'] ?? '';
if ( ! is_array( $dotkala_sms_fixture ) || ! is_string( $dotkala_sms_cookie ) ||
	! in_array( wp_parse_url( get_option( 'home' ), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ||
	! hash_equals( $dotkala_sms_fixture['token'], $dotkala_sms_cookie ) ) {
	return;
}

$dotkala_sms_options = array(
	'ready_sms_api_key' => 'dotkala-test-only',
	'ready_sms_send_method' => 'sms',
	'ready_sms_pattern_code' => '123',
	'ready_sms_otp_length' => 4,
	'ready_auto_submit' => 'yes',
	'ready_disable_registration' => 'no',
	'ready_auto_generate_email' => 'no',
);
foreach ( $dotkala_sms_options as $dotkala_key => $dotkala_value ) {
	add_filter( 'pre_option_' . $dotkala_key, static function () use ( $dotkala_value ) { return $dotkala_value; } );
}
add_filter( 'pre_wp_mail', '__return_true', PHP_INT_MAX );
add_filter( 'readysms_client_ip_candidates', static function () { return array( '192.0.2.55' ); } );
add_filter( 'pre_http_request', static function ( $response, $args, $url ) use ( $dotkala_sms_fixture ) {
	$payload = json_decode( $args['body'] ?? '{}', true );
	$otp = $payload['params'][0] ?? '';
	if ( 'https://api.msgway.com/send' !== $url || ( $payload['mobile'] ?? '' ) !== '+98' . substr( $dotkala_sms_fixture['phone'], 1 ) || ! preg_match( '/^[0-9]{4}$/D', $otp ) ) {
		return new WP_Error( 'dotkala_sms_offline', 'Outbound HTTP is disabled for this fixture.' );
	}
	set_transient( 'dotkala_sms_fixture_code', $otp, MINUTE_IN_SECONDS );
	return array(
		'response' => array( 'code' => 200 ),
		'body' => wp_json_encode( array( 'status' => 'success', 'referenceID' => 'dotkala-no-delivery' ) ),
	);
}, PHP_INT_MAX, 3 );
add_action( 'user_register', static function ( $id ) use ( $dotkala_sms_fixture ) {
	if ( $dotkala_sms_fixture['phone'] === get_userdata( $id )->user_login ) {
		update_user_meta( $id, '_dotkala_test_fixture', 'yes' );
	}
} );
