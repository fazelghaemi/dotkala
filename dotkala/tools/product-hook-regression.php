<?php
/** Integration checks for native WooCommerce hooks around the Elementor product layout. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) { exit( 1 ); }
$ids = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'type' => 'simple', 'return' => 'ids' ) );
if ( ! $ids ) { throw new RuntimeException( 'A published simple product is required.' ); }
$GLOBALS['wp_query'] = new WP_Query( array( 'post_type' => 'product', 'p' => $ids[0] ) );
$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
$GLOBALS['wp_query']->the_post(); wc_setup_product_data( $GLOBALS['post'] );
do_action( 'wp_enqueue_scripts' );
$events = array();
add_action( 'woocommerce_before_single_product', static function () use ( &$events ) { $events[] = 'before'; echo '<span data-qa-before>QA</span>'; }, 1 );
add_action( 'woocommerce_single_product_summary', static function () use ( &$events ) { $events[] = 'summary'; }, 1 );
add_action( 'woocommerce_after_single_product_summary', static function () use ( &$events ) { $events[] = 'after_summary'; echo '<span data-qa-after-summary>QA extension</span>'; }, 1 );
add_action( 'woocommerce_after_single_product', static function () use ( &$events ) { $events[] = 'after'; }, 99 );
ob_start(); $rendered = dotkala_render_builder_location( 'product' ); $markup = ob_get_clean();
if ( ! $rendered || array( 'before', 'summary', 'after_summary', 'after' ) !== $events || 1 !== substr_count( $markup, 'data-qa-before' ) || 1 !== substr_count( $markup, 'data-qa-after-summary' ) ) { throw new RuntimeException( 'Builder hook ordering failed: ' . wp_json_encode( $events ) ); }
echo 'PASS before hook precedes widgets and after hook follows them, each once' . PHP_EOL;
$events = array();
$empty = static function () { return ''; };
add_filter( 'elementor/frontend/the_content', $empty, PHP_INT_MAX );
ob_start(); $rendered = dotkala_render_builder_location( 'product' ); ob_end_clean();
remove_filter( 'elementor/frontend/the_content', $empty, PHP_INT_MAX );
if ( $rendered ) { throw new RuntimeException( 'Filtered-empty content must fall back.' ); }
ob_start(); wc_get_template_part( 'content', 'single-product' ); $markup = ob_get_clean();
if ( 1 !== count( array_keys( $events, 'before', true ) ) || 1 !== substr_count( $markup, 'data-qa-before' ) || isset( $GLOBALS['dotkala_product_before_fallback'] ) ) { throw new RuntimeException( 'Fallback duplicated or lost before hook output.' ); }
echo 'PASS empty-render fallback preserves before output without running before twice' . PHP_EOL;
$events = array();
$template_id = absint( dotkala_option( 'template_product' ) );
$empty_data = static function ( $value, $object_id, $meta_key ) use ( $template_id ) { return $template_id === $object_id && '_elementor_data' === $meta_key ? array( '[]' ) : $value; };
add_filter( 'get_post_metadata', $empty_data, 10, 3 );
ob_start(); $rendered = dotkala_render_builder_location( 'product' ); $markup = ob_get_clean();
remove_filter( 'get_post_metadata', $empty_data, 10 );
if ( $rendered || $events || $markup ) { throw new RuntimeException( 'An empty document must fall back before hooks run.' ); }
echo 'PASS empty template data falls back before any product hook' . PHP_EOL;
