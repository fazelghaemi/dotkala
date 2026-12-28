<?php
/** Owned local fixtures for the real variable-product checkout path. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! class_exists( 'WooCommerce' ) ) { exit( 1 ); }
$key = 'dotkala_qa_variable_fixture';
if ( 'create' === ( $argv[1] ?? '' ) ) {
	if ( false !== get_option( $key, false ) ) { throw new RuntimeException( 'Unremoved variable fixture exists.' ); }
	$tag = wp_generate_uuid4();
	add_option( $key, $tag, '', false );
	$attribute = new WC_Product_Attribute();
	$attribute->set_name( 'Size' ); $attribute->set_options( array( 'Small', 'Large' ) ); $attribute->set_visible( true ); $attribute->set_variation( true );
	$product = new WC_Product_Variable();
	$product->set_name( 'Dotkala QA Variable' ); $product->set_status( 'publish' ); $product->set_attributes( array( $attribute ) ); $product->update_meta_data( '_dotkala_qa_fixture', $tag ); $id = $product->save();
	$variations = array();
	foreach ( array( 'Small' => 2, 'Large' => 0 ) as $size => $stock ) {
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $id ); $variation->set_attributes( array( 'size' => $size ) ); $variation->set_regular_price( '100000' ); $variation->set_manage_stock( true ); $variation->set_stock_quantity( $stock ); $variation->set_stock_status( $stock ? 'instock' : 'outofstock' ); $variation->update_meta_data( '_dotkala_qa_fixture', $tag ); $variations[ $size ] = $variation->save();
	}
	WC_Product_Variable::sync( $id );
	$simple = new WC_Product_Simple(); $simple->set_name( 'Dotkala QA Unavailable' ); $simple->set_status( 'publish' ); $simple->set_regular_price( '200000' ); $simple->set_manage_stock( true ); $simple->set_stock_quantity( 0 ); $simple->set_stock_status( 'outofstock' ); $simple->update_meta_data( '_dotkala_qa_fixture', $tag ); $simple_id = $simple->save();
	echo wp_json_encode( array( 'variable' => $id, 'url' => get_permalink( $id ), 'variations' => $variations, 'unavailable' => $simple_id, 'unavailableUrl' => get_permalink( $simple_id ) ) );
} elseif ( 'cleanup' === ( $argv[1] ?? '' ) ) {
	$tag = get_option( $key, false );
	if ( ! $tag ) { throw new RuntimeException( 'No owned fixture tag.' ); }
	$ids = get_posts( array( 'post_type' => array( 'product_variation', 'product' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_dotkala_qa_fixture', 'meta_value' => $tag ) );
	foreach ( $ids as $id ) {
		// Deleting a variable parent may already remove its owned variations.
		if ( ! get_post( $id ) ) { continue; }
		if ( $tag !== get_post_meta( $id, '_dotkala_qa_fixture', true ) ) { throw new RuntimeException( 'Fixture ownership mismatch.' ); }
		$product = wc_get_product( $id ); if ( $product ) { $product->delete( true ); }
	}
	$remaining = get_posts( array( 'post_type' => array( 'product', 'product_variation' ), 'post_status' => 'any', 'fields' => 'ids', 'meta_key' => '_dotkala_qa_fixture', 'meta_value' => $tag ) );
	if ( $remaining ) { throw new RuntimeException( 'Fixture cleanup incomplete.' ); }
	delete_option( $key ); echo 'owned fixtures removed';
}
