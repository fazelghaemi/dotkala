<?php
/** Check optional wallet integration without changing the site's active plugins. */
if ( PHP_SAPI !== 'cli' ) { exit; }
$root = dirname( __DIR__, 4 );
require_once $root . '/wp-includes/plugin.php';
add_filter( 'option_active_plugins', static function ( $plugins ) {
	return array_values( array_filter( $plugins, static function ( $plugin ) { return 0 !== strpos( $plugin, 'woo-wallet/' ); } ) );
} );
require $root . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) { exit( 1 ); }
$demo = get_option( 'dotkala_customer_card_demo', array() );
if ( empty( $demo['user'] ) || ! get_user_meta( $demo['user'], '_dotkala_demo_account', true ) ) { throw new RuntimeException( 'Owned sample customer required.' ); }
wp_set_current_user( $demo['user'] );
ob_start();
dotkala_account_profile();
wc_get_template( 'myaccount/navigation.php' );
wc_get_template( 'myaccount/dashboard.php' );
$html = ob_get_clean();
$result = array( 'wallet_absent' => ! dotkala_has_wallet(), 'no_wallet_menu' => ! isset( wc_get_account_menu_items()['woo-wallet'] ), 'no_wallet_summary' => false === strpos( $html, 'dk-account-wallet-summary' ), 'profile_renders' => false !== strpos( $html, 'dk-account-profile' ), 'orders_renders' => false !== strpos( $html, 'dk-account-order' ) );
$result['passed'] = ! in_array( false, $result, true );
echo wp_json_encode( $result, JSON_PRETTY_PRINT );
if ( ! $result['passed'] ) { exit( 1 ); }
