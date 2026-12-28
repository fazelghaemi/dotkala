<?php
/** Prepare and clean up an isolated local SMS login flow. */
if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) {
	exit( 1 );
}

$guard = WPMU_PLUGIN_DIR . '/dotkala-sms-test-guard.php';
$fixture = get_transient( 'dotkala_sms_fixture' );
$mode = $argv[1] ?? '';
if ( 'read' === $mode ) {
	$code = get_transient( 'dotkala_sms_fixture_code' );
	if ( ! $fixture || ! $code ) {
		exit( 2 );
	}
	delete_transient( 'dotkala_sms_fixture_code' );
	echo $code;
	exit;
}
if ( 'cleanup' === $mode ) {
	if ( is_array( $fixture ) ) {
		$user = get_user_by( 'login', $fixture['phone'] );
		if ( $user && 'yes' === get_user_meta( $user->ID, '_dotkala_test_fixture', true ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $user->ID );
		}
		if ( 'yes' === get_post_meta( $fixture['page'], '_dotkala_test_fixture', true ) ) {
			wp_delete_post( $fixture['page'], true );
		}
		readysms_clear_otp( $fixture['phone'] );
		delete_transient( 'readysms_resend_' . $fixture['phone'] );
		delete_transient( 'readysms_ip_' . md5( '192.0.2.55' ) );
	}
	delete_transient( 'dotkala_sms_fixture' );
	delete_transient( 'dotkala_sms_fixture_code' );
	if ( is_file( $guard ) && hash_file( 'sha256', $guard ) === hash_file( 'sha256', __DIR__ . '/sms-guard.php' ) ) {
		unlink( $guard );
	}
	exit;
}

if ( $fixture || file_exists( $guard ) ) {
	exit( 3 );
}
do {
	$phone = '0912' . wp_rand( 1000000, 9999999 );
} while ( username_exists( $phone ) );
$page = wp_insert_post( array(
	'post_type' => 'page',
	'post_status' => 'publish',
	'post_title' => 'Dotkala SMS QA',
	'post_content' => '[readysms_login_form show_google="no"]',
) );
update_post_meta( $page, '_dotkala_test_fixture', 'yes' );
$fixture = array( 'phone' => $phone, 'page' => $page, 'token' => wp_generate_uuid4(), 'url' => get_permalink( $page ) );
set_transient( 'dotkala_sms_fixture', $fixture, 10 * MINUTE_IN_SECONDS );
if ( ! wp_mkdir_p( WPMU_PLUGIN_DIR ) || ! copy( __DIR__ . '/sms-guard.php', $guard ) ) {
	exit( 4 );
}
echo wp_json_encode( $fixture );
