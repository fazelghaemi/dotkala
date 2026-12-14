<?php
/**
 * Dotkala functions and definitions.
 *
 * @package Dotkala
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DOTKALA_VERSION', '1.0.0' );
define( 'DOTKALA_DIR', get_template_directory() );
define( 'DOTKALA_URI', get_template_directory_uri() );

/**
 * Load theme modules.
 */
$dotkala_includes = array(
	'inc/setup.php',
	'inc/template-tags.php',
	'inc/enqueue.php',
	'inc/customizer.php',
	'inc/walker-nav.php',
	'inc/woocommerce.php',
	'inc/rest.php',
);

foreach ( $dotkala_includes as $dotkala_file ) {
	$dotkala_path = DOTKALA_DIR . '/' . $dotkala_file;
	if ( file_exists( $dotkala_path ) ) {
		require_once $dotkala_path;
	}
}
