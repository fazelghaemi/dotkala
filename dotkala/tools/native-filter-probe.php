<?php
if ( PHP_SAPI !== 'cli' ) { exit; }
$_GET['categories'] = $argv[1]; $_GET['on_sale'] = '1';
$_SERVER['HTTP_HOST'] = 'localhost'; $_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/ifusion/shop/?categories=' . abs( (int) $argv[1] ) . '&on_sale=1';
$_SERVER['PHP_SELF'] = '/ifusion/index.php'; $_SERVER['SCRIPT_NAME'] = '/ifusion/index.php';
require dirname( __DIR__, 4 ) . '/wp-load.php';
wp();
echo wp_json_encode( array( 'ids' => wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' ), 'tax' => $GLOBALS['wp_query']->get( 'tax_query' ), 'post__in' => $GLOBALS['wp_query']->get( 'post__in' ), 'sql' => $GLOBALS['wp_query']->request ), JSON_PRETTY_PRINT );
