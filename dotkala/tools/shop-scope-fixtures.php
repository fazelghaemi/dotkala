<?php
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) { exit( 1 ); }
$key = 'dotkala_qa_shop_scope_fixture';
if ( 'create' === ( $argv[1] ?? '' ) ) {
	if ( false !== get_option( $key, false ) ) { throw new RuntimeException( 'Shop scope fixture exists.' ); }
	$tag = 'DotkalaScope' . wp_generate_password( 8, false );
	$state = array( 'tag' => $tag, 'terms' => array(), 'hide_stock' => get_option( 'woocommerce_hide_out_of_stock_items', 'no' ) );
	add_option( $key, $state, '', false );
	foreach ( array( 'a' => 'product_cat', 'b' => 'product_cat', 'tag' => 'product_tag' ) as $name => $taxonomy ) {
		$term = wp_insert_term( $tag . $name, $taxonomy ); if ( is_wp_error( $term ) ) { throw new RuntimeException( $term->get_error_message() ); }
		update_term_meta( $term['term_id'], '_dotkala_qa_fixture', $tag );
		$state['terms'][$name] = array( 'id' => $term['term_id'], 'taxonomy' => $taxonomy ); update_option( $key, $state );
	}
	$ids = array();
	foreach ( array( 'a' => array( 20, 'a', 'visible', true ), 'other' => array( 30, 'a', 'visible', true ), 'b' => array( 10, 'b', 'visible', true ), 'catalog' => array( 40, 'a', 'catalog', true ), 'search' => array( 50, 'a', 'search', true ), 'stock' => array( 60, 'a', 'visible', false ), 'hidden' => array( 70, 'a', 'hidden', true ) ) as $name => $config ) {
		$p = new WC_Product_Simple(); $p->set_name( $tag . ( 'other' === $name ? 'Other' : 'Match' ) . ' ' . $name ); $p->set_status( 'publish' ); $p->set_regular_price( (string) $config[0] ); $p->set_category_ids( array( $state['terms'][$config[1]]['id'] ) ); $p->set_catalog_visibility( $config[2] ); $p->set_stock_status( $config[3] ? 'instock' : 'outofstock' );
		if ( in_array( $name, array( 'a', 'b' ), true ) ) { $p->set_tag_ids( array( $state['terms']['tag']['id'] ) ); }
		$p->update_meta_data( '_dotkala_qa_fixture', $tag ); $ids[$name] = $p->save();
		if ( 'a' === $name ) { $p->set_sale_price( '15' ); $p->save(); }
	}
	update_option( 'woocommerce_hide_out_of_stock_items', 'yes' );
	echo wp_json_encode( array( 'ids' => $ids, 'categoryId' => $state['terms']['a']['id'], 'categoryUrl' => get_term_link( $state['terms']['a']['id'], 'product_cat' ), 'tagUrl' => get_term_link( $state['terms']['tag']['id'], 'product_tag' ), 'search' => $tag . 'Match' ) );
} elseif ( 'cleanup' === ( $argv[1] ?? '' ) ) {
	$state = get_option( $key ); if ( ! is_array( $state ) ) { throw new RuntimeException( 'No owned shop fixture.' ); }
	update_option( 'woocommerce_hide_out_of_stock_items', $state['hide_stock'] );
	if ( get_option( 'woocommerce_hide_out_of_stock_items', 'no' ) !== $state['hide_stock'] ) { throw new RuntimeException( 'Stock visibility restoration failed.' ); }
	foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_dotkala_qa_fixture', 'meta_value' => $state['tag'] ) ) as $id ) {
		if ( $state['tag'] !== get_post_meta( $id, '_dotkala_qa_fixture', true ) ) { throw new RuntimeException( 'Product ownership mismatch.' ); } wc_get_product( $id )->delete( true );
	}
	foreach ( $state['terms'] as $term ) { if ( $state['tag'] !== get_term_meta( $term['id'], '_dotkala_qa_fixture', true ) ) { throw new RuntimeException( 'Term ownership mismatch.' ); } wp_delete_term( $term['id'], $term['taxonomy'] ); }
	delete_option( $key ); echo 'owned products/terms removed and stock visibility restored';
}
