<?php
/** Check Elementor's document-instance lifecycle, not only type registration. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! class_exists( '\Elementor\Plugin' ) ) { fwrite( STDERR, "Elementor is required.\n" ); exit( 1 ); }
$plugin = \Elementor\Plugin::instance();
$count = 0;
foreach ( $plugin->widgets_manager->get_widget_types() as $name => $type ) {
	if ( 0 !== strpos( $name, 'dotkala-' ) ) { continue; }
	$type->get_controls();
	if ( 0 !== strpos( $type->get_icon(), 'dk-eicon ' ) ) { throw new RuntimeException( 'Widget does not use the internal editor icon pack: ' . $name ); }
	$instance = $plugin->elements_manager->create_element_instance( array(
		'id' => 'dktest' . $count, 'elType' => 'widget', 'widgetType' => $name,
		'settings' => array(), 'elements' => array(),
	) );
	if ( ! $instance || $name !== $instance->get_name() || ! is_array( $instance->get_settings_for_display() ) ) {
		throw new RuntimeException( 'Widget document instance failed: ' . $name );
	}
	$count++;
}
if ( $count < 1 ) { throw new RuntimeException( 'No Dotkala widgets registered.' ); }
echo 'PASS: ' . $count . ' Dotkala widget types, controls and document instances on Elementor ' . ELEMENTOR_VERSION . ".\n";
