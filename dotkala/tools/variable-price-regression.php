<?php
/** Price modes on an owned variable fixture, with temporary in-process option filters. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
$id = absint( $argv[1] ?? 0 );
$tag = get_option( 'dotkala_qa_variable_fixture' );
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! $tag || $tag !== get_post_meta( $id, '_dotkala_qa_fixture', true ) ) { throw new RuntimeException( 'Owned local product required.' ); }
$parent = wc_get_product( $id ); $children = $parent->get_children();
$small = wc_get_product( $children[0] ); $large = wc_get_product( $children[1] );
if ( $small->get_attribute( 'size' ) !== 'Small' ) { $temporary = $small; $small = $large; $large = $temporary; }
$small->set_regular_price( '500' ); $small->set_sale_price( '80' ); $small->set_stock_quantity( 2 ); $small->set_stock_status( 'instock' ); $small->save();
$large->set_regular_price( '100' ); $large->set_sale_price( '' ); $large->set_stock_quantity( 2 ); $large->set_stock_status( 'instock' ); $large->save();
WC_Product_Variable::sync( $id ); wc_delete_product_transients( $id );
$mode = 'min';
add_filter( 'pre_option_readystore_options', static function () use ( &$mode ) { return array( 'feature_settings' => array( 'variable_price' => array( 'price_display_type' => $mode ) ) ); } );
$feature = new BebanStore_Variable_Price();
$checks = 0;
function dk_price_check( $condition, $description ) { global $checks; if ( ! $condition ) { throw new RuntimeException( $description ); } ++$checks; echo 'PASS ' . $description . PHP_EOL; }
$parent = wc_get_product( $id );
$html = $feature->modify_variable_price( 'original', $parent );
dk_price_check( str_contains( $html, wc_price( 80 ) ) && str_contains( $html, wc_price( 500 ) ) && str_contains( $html, '<del' ), 'minimum price uses the regular price of the same variation' );
$mode = 'max'; $html = $feature->modify_variable_price( 'original', $parent );
dk_price_check( str_contains( $html, wc_price( 100 ) ) && ! str_contains( $html, '<del' ), 'maximum normal-priced variation has no phantom discount' );
$mode = 'default'; $parent->set_default_attributes( array( 'size' => 'Large' ) ); $parent->save();
$html = $feature->modify_variable_price( 'original', $parent );
dk_price_check( str_contains( $html, wc_price( 100 ) ) && ! str_contains( $html, '<del' ), 'default variation uses supported native matching' );
$parent->set_default_attributes( array( 'size' => 'Small' ) ); $parent->save();
$html = $feature->modify_variable_price( 'original', $parent );
dk_price_check( str_contains( $html, wc_price( 80 ) ) && str_contains( $html, wc_price( 500 ) ), 'discounted default variation preserves matching regular price' );
$parent->set_default_attributes( array() ); $parent->save();
$html = $feature->modify_variable_price( 'original', $parent );
dk_price_check( str_contains( $html, wc_price( 80 ) ), 'missing default falls back to minimum' );
$parent->set_default_attributes( array( 'size' => 'Missing' ) ); $parent->save();
dk_price_check( str_contains( $feature->modify_variable_price( 'original', $parent ), wc_price( 80 ) ), 'unmatched default falls back to minimum' );
echo $checks . ' checks passed.';
