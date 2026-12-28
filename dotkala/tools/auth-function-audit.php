<?php
/** Functional checks of the existing OTP implementation; no SMS or login is sent. */
if ( PHP_SAPI !== 'cli' ) { exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) { exit( 1 ); }
$key = 'dotkala-test-' . wp_generate_uuid4(); $report = array();
try {
	$report['persian_digits'] = '09120000000' === readysms_get_storable_phone_format( '۰۹۱۲۰۰۰۰۰۰۰' );
	$report['arabic_digits'] = '09120000000' === readysms_get_storable_phone_format( '٠٩١٢٠٠٠٠٠٠٠' );
	$report['normal_phone'] = '+989120000000' === readysms_normalize_phone_number( '۰۹۱۲۰۰۰۰۰۰۰' );
	$report['missing_rejected'] = false === readysms_verify_otp_code( $key, '000000' );
	$otp = readysms_generate_otp( 6 ); readysms_store_otp( $key, $otp, 120 );
	$report['stored_as_hash'] = get_transient( 'readysms_otp_' . $key ) !== $otp;
	$wrong = substr( $otp, 0, -1 ) . ( ( (int) substr( $otp, -1 ) + 1 ) % 10 );
	$report['incorrect_rejected'] = false === readysms_verify_otp_code( $key, $wrong );
	$report['correct_accepted'] = true === readysms_verify_otp_code( $key, $otp );
	$report['replay_rejected'] = false === readysms_verify_otp_code( $key, $otp );
	readysms_store_otp( $key, $otp, 120 );
	for ( $i = 0; $i < READYSMS_OTP_MAX_ATTEMPTS; $i++ ) { readysms_verify_otp_code( $key, $wrong ); }
	$report['attempt_limit_preserved'] = false === readysms_verify_otp_code( $key, $otp );
	readysms_store_otp( $key, $otp, -1 );
	$report['expired_rejected'] = false === readysms_verify_otp_code( $key, $otp );
	$report['passed'] = ! in_array( false, $report, true );
	file_put_contents( __DIR__ . '/auth-function-results.json', wp_json_encode( $report, JSON_PRETTY_PRINT ) ); echo wp_json_encode( $report, JSON_PRETTY_PRINT );
} finally { readysms_clear_otp( $key ); }
if ( empty( $report['passed'] ) ) { exit( 1 ); }
