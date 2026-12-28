<?php
/** Export portable Elementor starter layouts from the local Dotkala site. */
if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! class_exists( 'WooCommerce' ) ) {
	exit( 1 );
}

$pages     = get_option( 'dotkala_designed_pages', array() );
$templates = get_option( 'dotkala_designed_templates', array() );
$tokens    = array(
	DOTKALA_URI . '/assets/' => '{{assets}}/',
	home_url( '/#offers' ) => '{{home}}#offers',
	home_url( '/' ) => '{{home}}',
	wc_get_page_permalink( 'shop' ) => '{{shop}}',
);
foreach ( $pages as $key => $id ) {
	if ( get_permalink( $id ) ) {
		$tokens[ get_permalink( $id ) ] = '{{page:' . $key . '}}';
	}
}

function dotkala_starter_portable_value( $value, $tokens ) {
	if ( is_array( $value ) ) {
		return array_map( static function ( $item ) use ( $tokens ) {
			return dotkala_starter_portable_value( $item, $tokens );
		}, $value );
	}
	if ( is_string( $value ) && get_bloginfo( 'name' ) === $value ) {
		return '{{store_name}}';
	}
	return is_string( $value ) ? strtr( $value, $tokens ) : $value;
}

function dotkala_starter_portable_elements( $elements, $tokens ) {
	$data = array();
	foreach ( $elements as $element ) {
		// Product promo tiles link to specific products and attachment IDs on the authoring site.
		if ( 'dotkala-promo-tiles' === ( $element['widgetType'] ?? '' ) ) {
			continue;
		}
		$element['settings'] = dotkala_starter_portable_value( $element['settings'], $tokens );
		$element['elements'] = dotkala_starter_portable_elements( $element['elements'], $tokens );
		$data[] = $element;
	}
	return $data;
}

$manifest = array();
foreach ( array( 'pages' => $pages, 'templates' => $templates ) as $group => $records ) {
	foreach ( $records as $key => $id ) {
		$elements = json_decode( get_post_meta( $id, '_elementor_data', true ), true );
		if ( ! $elements ) {
			throw new RuntimeException( 'No Elementor document for ' . $key );
		}
		$manifest[ $group ][ $key ] = array(
			'title'    => get_post( $id )->post_title,
			'elements' => dotkala_starter_portable_elements( $elements, $tokens ),
		);
	}
}
$json = wp_json_encode( $manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
if ( ! $json || preg_match( '~https?://(?:localhost|127\.0\.0\.1)(?:[:/]|$)~i', $json ) ) {
	throw new RuntimeException( 'Starter layouts contain an authoring-site URL.' );
}
file_put_contents( DOTKALA_DIR . '/assets/demo/starter-layouts.json', $json . PHP_EOL );
echo count( $pages ), ' pages, ', count( $templates ), ' templates', PHP_EOL;
