<?php
/** Temporary local browser-test fixtures. Never serves HTTP requests. */
if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! class_exists( 'WooCommerce' ) ) {
	fwrite( STDERR, 'Fixtures require local WordPress with WooCommerce.' );
	exit( 1 );
}
$manifest = sys_get_temp_dir() . '/dotkala-commerce-fixture.json';
$mode = $argv[1] ?? '';
if ( in_array( $mode, array( 'saved-cart-classic', 'saved-cart-stock' ), true ) ) {
	$data = is_file( $manifest ) ? json_decode( file_get_contents( $manifest ), true ) : array();
	if ( empty( $data['saved_cart_classic_id'] ) ) {
		exit( 1 );
	}
	if ( 'saved-cart-classic' === $mode ) {
		update_option( 'woocommerce_cart_page_id', $data['saved_cart_classic_id'] );
	} else {
		$variation = wc_get_product( $data['small_variation_id'] );
		$variation->set_manage_stock( true );
		$variation->set_stock_quantity( (int) ( $argv[2] ?? 1 ) );
		$variation->save();
	}
	exit;
}
if ( 'cleanup' === ( $argv[1] ?? '' ) ) {
	$data = is_file( $manifest ) ? json_decode( file_get_contents( $manifest ), true ) : array();
	if ( array_key_exists( 'coming_soon', $data ) ) {
		if ( null === $data['coming_soon'] ) { delete_option( 'woocommerce_coming_soon' ); }
		else { update_option( 'woocommerce_coming_soon', $data['coming_soon'] ); }
	}
	if ( isset( $data['saved_cart_classic_id'] ) ) {
		update_option( 'woocommerce_cart_page_id', $data['original_cart_id'] );
		$options = (array) get_option( 'readystore_options', array() );
		if ( array_key_exists( 'original_saved_cart_setting', $data ) ) {
			$options['save_for_later_cart'] = $data['original_saved_cart_setting'];
		} else {
			unset( $options['save_for_later_cart'] );
		}
		if ( $options || $data['original_store_options_exist'] ) {
			update_option( 'readystore_options', $options );
		} else {
			delete_option( 'readystore_options' );
		}
	}
	foreach ( (array) ( $data['ids'] ?? array() ) as $id ) {
		if ( 'yes' === get_post_meta( $id, '_dotkala_test_fixture', true ) ) {
			wp_delete_post( $id, true );
		}
	}
	if ( is_file( $manifest ) ) { unlink( $manifest ); }
	exit;
}
if ( is_file( $manifest ) ) {
	fwrite( STDERR, 'Clean up previous fixtures before creating another set.' );
	exit( 1 );
}
$product = new WC_Product_Simple();
$product->set_name( 'Dotkala browser test product' );
$product->set_status( 'publish' );
$product->set_virtual( true );
$product->set_regular_price( '100000' );
$product->update_meta_data( '_dotkala_test_fixture', 'yes' );
$id = $product->save();
$data = array( 'ids' => array( $id ), 'id' => $id, 'name' => $product->get_name(), 'url' => $product->get_permalink(), 'cart' => wc_get_cart_url(), 'checkout' => wc_get_checkout_url() );
$unavailable = new WC_Product_Simple();
$unavailable->set_name( 'Dotkala unavailable test product' );
$unavailable->set_status( 'publish' );
$unavailable->set_regular_price( '90000' );
$unavailable->set_stock_status( 'outofstock' );
$unavailable->update_meta_data( '_dotkala_test_fixture', 'yes' );
$data['ids'][] = $unavailable->save();
$data['unavailable_url'] = $unavailable->get_permalink();
$variable = new WC_Product_Variable();
$variable->set_name( 'Dotkala variable test product' );
$variable->set_status( 'publish' );
$attribute = new WC_Product_Attribute();
$attribute->set_name( 'Size' );
$attribute->set_options( array( 'Small', 'Large' ) );
$attribute->set_visible( true );
$attribute->set_variation( true );
$variable->set_attributes( array( $attribute ) );
$variable->update_meta_data( '_dotkala_test_fixture', 'yes' );
$parent_id = $variable->save();
$data['ids'][] = $parent_id;
foreach ( array( 'Small' => '110000', 'Large' => '140000' ) as $size => $price ) {
	$variation = new WC_Product_Variation();
	$variation->set_parent_id( $parent_id );
	$variation->set_attributes( array( 'size' => $size ) );
	$variation->set_regular_price( $price );
	$variation->set_virtual( true );
	$variation->set_status( 'publish' );
	$variation->update_meta_data( '_dotkala_test_fixture', 'yes' );
	$variation_id = $variation->save();
	$data['ids'][] = $variation_id;
	if ( 'Small' === $size ) {
		$data['small_variation_id'] = $variation_id;
	}
}
WC_Product_Variable::sync( $parent_id );
$data['variable_url'] = $variable->get_permalink();
$data['variable_id'] = $parent_id;
foreach ( array( 'wishlist', 'compare' ) as $template ) {
	$page_id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Dotkala test ' . $template ) );
	update_post_meta( $page_id, '_dotkala_test_fixture', 'yes' );
	update_post_meta( $page_id, '_wp_page_template', 'page-templates/' . $template . '.php' );
	$data['ids'][] = $page_id;
	$data[ $template . '_url' ] = get_permalink( $page_id );
}
if ( class_exists( '\Elementor\Plugin' ) ) {
	$page_id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Dotkala Elementor regression' ) );
	update_post_meta( $page_id, '_dotkala_test_fixture', 'yes' );
	$data['ids'][] = $page_id;
	$elements = array();
	foreach ( array( 'dotkala-hero', 'dotkala-category-cards', 'dotkala-product-collection', 'dotkala-product-search', 'dotkala-account-login', 'dotkala-blog-post-grid' ) as $index => $name ) {
		$elements[] = array( 'id' => 'dktest' . $index, 'elType' => 'widget', 'widgetType' => $name, 'settings' => array(), 'elements' => array() );
	}
	$elements[0]['settings'] = array(
		'primary_text' => 'Browse catalog', 'primary_link' => array( 'url' => wc_get_page_permalink( 'shop' ) ),
		'background_color' => '#fafafa', 'text_color' => '#333333',
	);
	update_post_meta( $page_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $page_id, '_elementor_template_type', 'wp-page' );
	update_post_meta( $page_id, '_elementor_version', ELEMENTOR_VERSION );
	update_post_meta( $page_id, '_elementor_data', wp_slash( wp_json_encode( array( array( 'id' => 'dktestcontainer', 'elType' => 'container', 'settings' => array(), 'elements' => $elements ) ) ) ) );
	$data['elementor_url'] = get_permalink( $page_id );
}
$data['coming_soon'] = get_option( 'woocommerce_coming_soon', null );
if ( 'saved-cart' === $mode ) {
	$classic_id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Dotkala classic cart test',
		'post_content' => '[woocommerce_cart]',
	) );
	update_post_meta( $classic_id, '_dotkala_test_fixture', 'yes' );
	$data['ids'][] = $classic_id;
	$data['saved_cart_classic_id'] = $classic_id;
	$data['saved_cart_classic_url'] = get_permalink( $classic_id );
	$data['original_cart_id'] = get_option( 'woocommerce_cart_page_id' );
	$store_options = get_option( 'readystore_options', null );
	$data['original_store_options_exist'] = null !== $store_options;
	if ( array_key_exists( 'save_for_later_cart', (array) $store_options ) ) {
		$data['original_saved_cart_setting'] = $store_options['save_for_later_cart'];
	}
}
file_put_contents( $manifest, wp_json_encode( $data ) );
if ( 'saved-cart' === $mode ) {
	$options = (array) $store_options;
	$options['save_for_later_cart'] = true;
	update_option( 'readystore_options', $options );
}
update_option( 'woocommerce_coming_soon', 'no' );
echo wp_json_encode( $data );
