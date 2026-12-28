<?php
if ( PHP_SAPI !== 'cli' ) { exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
$report = array();
foreach ( wc_get_products( array( 'category' => array( 'clothing' ), 'limit' => 20 ) ) as $product ) {
	if ( $product->is_type( 'variable' ) ) { $prices = $product->get_variation_prices( true ); $report[] = array( 'id' => $product->get_id(), 'name' => $product->get_name(), 'available_prices' => count( $prices['price'] ), 'html_empty' => '' === $product->get_price_html() ); }
}
echo wp_json_encode( $report, JSON_PRETTY_PRINT );
