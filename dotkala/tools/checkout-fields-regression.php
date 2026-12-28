<?php
/** Exercise actual WooCommerce address maps without changing store settings. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) { exit( 1 ); }
class Dotkala_Checkout_Fields_Probe extends BebanStore_Checkout_Fields_Manager {
	public $scenario = array();
	public function __construct() {}
	public function get_settings() { return $this->scenario; }
}
$manager = new Dotkala_Checkout_Fields_Probe();
$checks = 0;
function dk_checkout_check( $condition, $message ) {
	global $checks;
	if ( ! $condition ) { throw new RuntimeException( $message ); }
	++$checks;
	echo 'PASS ' . $message . PHP_EOL;
}
$original = array( 'billing' => WC()->countries->get_address_fields( 'IR', 'billing_' ), 'shipping' => WC()->countries->get_address_fields( 'IR', 'shipping_' ) );
$manager->scenario = array( 'city' => 'optional', 'state' => 'required', 'address_2' => 'hidden' );
$result = $manager->apply( $original );
foreach ( array( 'billing', 'shipping' ) as $group ) {
	dk_checkout_check( false === $result[ $group ][ $group . '_city' ]['required'], $group . ' city optional' );
	dk_checkout_check( true === $result[ $group ][ $group . '_state' ]['required'], $group . ' state required' );
	dk_checkout_check( ! isset( $result[ $group ][ $group . '_address_2' ] ), $group . ' address line 2 hidden' );
}
$manager->scenario = array( 'city' => 'default' );
dk_checkout_check( $original === $manager->apply( $original ), 'default leaves native fields unchanged' );
$manager->scenario = array( 'city' => 'required' );
$original['billing']['billing_city']['label_class'] = array( 'custom-label', 'optional' );
$result = $manager->apply_billing_fields( $original['billing'] );
dk_checkout_check( in_array( 'custom-label', $result['billing_city']['label_class'], true ), 'integration label classes preserved' );
dk_checkout_check( ! in_array( 'optional', $result['billing_city']['label_class'], true ), 'stale optional class removed' );
$result = $manager->apply_shipping_fields( $original['shipping'] );
dk_checkout_check( true === $result['shipping_city']['required'], 'shipping hook uses correct prefix' );
dk_checkout_check( ! isset( $result['shipping_shipping_city'] ), 'shipping prefix is not duplicated' );
$result = $manager->apply_address_fields( array( 'city' => array( 'required' => false ) ) );
dk_checkout_check( true === $result['city']['required'], 'unprefixed default address schema remains supported' );
$manager->scenario = array( 'city' => 'required', 'state' => 'optional', 'address_2' => 'hidden' );
$locale = $manager->apply_country_locale( array( 'IR' => array( 'city' => array( 'label' => 'شهر' ) ) ) );
dk_checkout_check( true === $locale['IR']['city']['required'] && false === $locale['IR']['city']['hidden'], 'block locale requires city' );
dk_checkout_check( false === $locale['IR']['state']['required'], 'block locale makes state optional' );
dk_checkout_check( true === $locale['IR']['address_2']['hidden'] && false === $locale['IR']['address_2']['required'], 'block locale hides address line 2 without requiring it' );
dk_checkout_check( 'شهر' === $locale['IR']['city']['label'], 'country-specific labels preserved' );
dk_checkout_check( true === $locale['US']['city']['required'], 'countries without explicit locale receive settings' );
echo $checks . ' checks passed.' . PHP_EOL;
