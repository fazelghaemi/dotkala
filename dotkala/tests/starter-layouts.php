<?php
/** Test first-run import and idempotence, then restore the local storefront. */
if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! dotkala_starter_available() ) {
	exit( 1 );
}

$original = array();
$keys = array(
	'dotkala_designed_pages', 'dotkala_designed_templates',
	'dotkala_home_design_backup', 'dotkala_commerce_design_backup', 'dotkala_template_design_backup',
	'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id',
	'page_on_front', 'show_on_front', 'theme_mods_' . get_option( 'stylesheet' ),
);
foreach ( $keys as $key ) {
	$original[ $key ] = get_option( $key, null );
}
$original_pages = array_values( (array) get_option( 'dotkala_designed_pages', array() ) );
$original_templates = array_values( (array) get_option( 'dotkala_designed_templates', array() ) );

try {
	if ( get_option( 'dotkala_starter_install_lock' ) ) {
		throw new RuntimeException( 'An installer is already running.' );
	}
	delete_option( 'dotkala_designed_pages' );
	delete_option( 'dotkala_designed_templates' );

	$result = dotkala_install_starter_layouts();
	if ( is_wp_error( $result ) ) {
		throw new RuntimeException( $result->get_error_message() );
	}
	if ( count( $result['pages'] ) !== 11 || count( $result['templates'] ) !== 6 ) {
		throw new RuntimeException( 'Some starter layouts are missing.' );
	}
	foreach ( array_merge( $result['pages'], $result['templates'] ) as $id ) {
		$content = get_post_meta( $id, '_elementor_data', true );
		if ( ! json_decode( $content, true ) || str_contains( $content, '{{' ) || 'builder' !== get_post_meta( $id, '_elementor_edit_mode', true ) ) {
			throw new RuntimeException( 'Invalid imported Elementor document ' . $id );
		}
	}
	if ( (int) get_option( 'page_on_front' ) !== $result['pages']['home'] || wc_get_page_id( 'cart' ) !== $result['pages']['cart'] || (int) dotkala_option( 'template_not_found' ) !== $result['templates']['not_found'] ) {
		throw new RuntimeException( 'The new assignments were not applied.' );
	}
	if ( has_block( 'woocommerce/cart', get_post_field( 'post_content', (int) $original['woocommerce_cart_page_id'] ) ) && ! has_block( 'woocommerce/cart', get_post_field( 'post_content', $result['pages']['cart'] ) ) ) {
		throw new RuntimeException( 'The canonical Cart block was lost.' );
	}
	echo "PASS imported 11 pages and 6 templates, relocated URLs, retained cart format and activated layouts.\n";

	$about = $result['pages']['about'];
	$elementor = get_post_meta( $about, '_elementor_data', true );
	update_post_meta( $about, '_elementor_data', wp_slash( $elementor . ' ' ) );
	if ( $result !== dotkala_install_starter_layouts() || $elementor . ' ' !== get_post_meta( $about, '_elementor_data', true ) ) {
		throw new RuntimeException( 'Reinstall changed an existing page or created duplicates.' );
	}
	echo "PASS reinstall reuses the documents and preserves Elementor edits.\n";
} finally {
	$new_pages = array_diff( (array) get_option( 'dotkala_designed_pages', array() ), $original_pages );
	$new_templates = array_diff( (array) get_option( 'dotkala_designed_templates', array() ), $original_templates );
	foreach ( $original as $key => $value ) {
		if ( null === $value ) {
			delete_option( $key );
		} else {
			update_option( $key, $value );
		}
	}
	foreach ( array_merge( array_values( $new_pages ), array_values( $new_templates ) ) as $id ) {
		wp_delete_post( $id, true );
	}
}
