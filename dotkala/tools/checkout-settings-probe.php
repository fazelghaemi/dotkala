<?php
/** Temporarily configure the local checkout test. Always restore via the companion runner. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) { exit( 1 ); }
$backup_key = 'dotkala_qa_checkout_options_backup';
if ( 'enable' === ( $argv[1] ?? '' ) ) {
	if ( false !== get_option( $backup_key, false ) ) { throw new RuntimeException( 'Unrestored checkout test exists.' ); }
	$options = get_option( 'readystore_options', array() );
	add_option( $backup_key, $options, '', false );
	$options['checkout_fields_manager'] = true;
	$options['feature_settings']['checkout_fields_manager'] = array( 'city' => 'optional', 'state' => 'required', 'address_2' => 'hidden' );
	update_option( 'readystore_options', $options );
	echo 'enabled';
} elseif ( 'restore' === ( $argv[1] ?? '' ) ) {
	$backup = get_option( $backup_key, false );
	if ( false === $backup ) { throw new RuntimeException( 'No checkout test backup.' ); }
	update_option( 'readystore_options', $backup );
	if ( get_option( 'readystore_options' ) !== $backup ) { throw new RuntimeException( 'Checkout settings restoration could not be verified.' ); }
	delete_option( $backup_key );
	echo 'restored';
} elseif ( 'validate' === ( $argv[1] ?? '' ) ) {
	$checkout = WC()->checkout();
	$data = array( 'ship_to_different_address' => false, 'createaccount' => false );
	foreach ( $checkout->get_checkout_fields() as $fields ) { foreach ( $fields as $key => $field ) { $data[ $key ] = ''; } }
	$data['billing_country'] = 'IR';
	$errors = new WP_Error();
	$method = new ReflectionMethod( WC_Checkout::class, 'validate_posted_data' );
	$method->invokeArgs( $checkout, array( &$data, &$errors ) );
	$codes = $errors->get_error_codes();
	if ( in_array( 'billing_city_required', $codes, true ) || ! in_array( 'billing_state_required', $codes, true ) || in_array( 'shipping_state_required', $codes, true ) || in_array( 'billing_address_2_required', $codes, true ) ) { throw new RuntimeException( 'Native address validation failed.' ); }
	echo 'PASS native optional city, required state, hidden address line 2 and billing-only shipping validation';
}
