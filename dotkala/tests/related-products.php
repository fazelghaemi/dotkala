<?php
/** Local regression for the product editor and WooCommerce related-products query. */
if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! class_exists( 'WooCommerce' ) ) {
	exit( 1 );
}

function dotkala_expect_related( $expected, $actual, $label ) {
	if ( $expected !== $actual ) {
		throw new RuntimeException( $label . ': ' . wp_json_encode( $actual ) );
	}
	echo 'PASS ', $label, PHP_EOL;
}

$ids = array();
try {
	foreach ( array( 'source' => 'visible', 'selected' => 'catalog', 'hidden' => 'hidden', 'search' => 'search' ) as $key => $visibility ) {
		$product = new WC_Product_Simple();
		$product->set_name( 'Dotkala related product QA ' . $key );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( $visibility );
		$product->set_regular_price( '100' );
		$product->update_meta_data( '_dotkala_test_fixture', 'yes' );
		$ids[ $key ] = $product->save();
	}

	$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	wp_set_current_user( $admins[0] );
	$product = wc_get_product( $ids['source'] );
	$_POST = array(
		'_dotkala_related_ids_present' => '1',
		'_dotkala_related_ids' => array( $ids['source'], $ids['selected'], $ids['selected'], $ids['hidden'], $ids['search'], 0 ),
	);
	do_action( 'woocommerce_admin_process_product_object', $product );
	$product->save();
	dotkala_expect_related( array( $ids['selected'], $ids['hidden'], $ids['search'] ), wc_get_product( $ids['source'] )->get_meta( '_dotkala_related_ids' ), 'editor saves unique selections and excludes the source' );
	dotkala_expect_related( array( $ids['selected'] ), wc_get_related_products( $ids['source'], 4 ), 'native and widget queries return catalog-visible selections' );
	$automatic = array( $ids['hidden'] );
	$args = array( 'excluded_ids' => array( $ids['source'], $ids['selected'] ) );
	dotkala_expect_related( $automatic, apply_filters( 'woocommerce_related_products', $automatic, $ids['source'], $args ), 'automatic results remain when selected products are excluded' );

	$_POST = array( '_dotkala_related_ids_present' => '1' );
	do_action( 'woocommerce_admin_process_product_object', $product );
	$product->save();
	dotkala_expect_related( '', wc_get_product( $ids['source'] )->get_meta( '_dotkala_related_ids' ), 'clearing selections restores the automatic query' );
} finally {
	$_POST = array();
	foreach ( $ids as $id ) {
		if ( 'yes' === get_post_meta( $id, '_dotkala_test_fixture', true ) ) {
			wp_delete_post( $id, true );
		}
	}
}
