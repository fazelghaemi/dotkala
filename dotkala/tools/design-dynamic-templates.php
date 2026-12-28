<?php
/** Create managed Elementor layouts on localhost only. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! class_exists( '\Elementor\Plugin' ) || ! class_exists( 'WooCommerce' ) ) { exit( 1 ); }
function dk_layout_widget( $name ) {
	return array( 'id' => substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 7 ), 'elType' => 'widget', 'widgetType' => $name, 'settings' => array(), 'elements' => array() );
}
function dk_layout_container( $elements, $class = '' ) {
	return array( 'id' => substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 7 ), 'elType' => 'container', 'settings' => array( 'content_width' => 'full', 'css_classes' => $class ), 'elements' => $elements );
}
$layouts = array(
	'product' => array( 'title' => 'دات‌کالا — صفحه محصول', 'data' => array( dk_layout_container( array(
		dk_layout_container( array( dk_layout_widget( 'dotkala-product-gallery' ), dk_layout_widget( 'dotkala-product-summary' ) ), 'dk-builder-product-grid' ),
		dk_layout_widget( 'dotkala-product-after-summary' ),
	) ) ) ),
	'shop' => array( 'title' => 'دات‌کالا — فروشگاه و دسته‌بندی', 'data' => array( dk_layout_container( array_map( 'dk_layout_widget', array( 'dotkala-product-archive-title', 'dotkala-product-archive-description', 'dotkala-shop-catalog' ) ) ) ) ),
	'post' => array( 'title' => 'دات‌کالا — صفحه نوشته', 'data' => array( dk_layout_container( array_map( 'dk_layout_widget', array( 'dotkala-post-title', 'dotkala-post-meta', 'dotkala-post-featured-image', 'dotkala-post-content', 'dotkala-post-author', 'dotkala-post-navigation', 'dotkala-post-comments' ) ) ) ) ),
);
$managed = get_option( 'dotkala_designed_templates', array() );
$archive_widgets = array( 'dotkala-blog-archive-title', 'dotkala-blog-archive-description', 'dotkala-current-post-results', 'dotkala-blog-pagination' );
$layouts['post_archive'] = array( 'title' => 'دات‌کالا — آرشیو نوشته‌ها', 'data' => array( dk_layout_container( array_map( 'dk_layout_widget', $archive_widgets ) ) ) );
$layouts['search'] = array( 'title' => 'دات‌کالا — نتایج جست‌وجو', 'data' => array( dk_layout_container( array_map( 'dk_layout_widget', array( 'dotkala-blog-archive-title', 'dotkala-current-post-results', 'dotkala-blog-pagination' ) ) ) ) );
$not_found_hero = dk_layout_widget( 'dotkala-hero' );
$not_found_hero['settings'] = array(
	'eyebrow' => '۴۰۴',
	'title' => 'صفحه پیدا نشد',
	'title_tag' => 'h1',
	'layout' => 'centered',
	'min_height' => array( 'unit' => 'px', 'size' => 320 ),
	'min_height_mobile' => array( 'unit' => 'px', 'size' => 260 ),
	'description' => 'از جست‌وجو استفاده کنید یا به صفحهٔ اصلی فروشگاه برگردید.',
	'primary_text' => 'بازگشت به صفحهٔ اصلی',
	'primary_link' => array( 'url' => home_url( '/' ) ),
);
$layouts['not_found'] = array(
	'title' => 'دات‌کالا — صفحه پیدا نشد',
	'data' => array( dk_layout_container( array( $not_found_hero, dk_layout_widget( 'dotkala-blog-search' ) ), 'dk-builder-not-found' ) ),
);
$requested = array_slice( $argv, 1 );
if ( $requested ) { $layouts = array_intersect_key( $layouts, array_flip( $requested ) ); }
if ( false === get_option( 'dotkala_template_design_backup', false ) ) {
	$backup = array();
	foreach ( $layouts as $location => $layout ) { $backup[ $location ] = get_theme_mod( 'dotkala_template_' . $location, '' ); }
	update_option( 'dotkala_template_design_backup', $backup, false );
}
foreach ( $layouts as $location => $layout ) {
	$backup = get_option( 'dotkala_template_design_backup', array() );
	if ( ! array_key_exists( $location, $backup ) ) { $backup[ $location ] = get_theme_mod( 'dotkala_template_' . $location, '' ); update_option( 'dotkala_template_design_backup', $backup, false ); }
	$id = absint( $managed[ $location ] ?? 0 );
	if ( ! $id || $location !== get_post_meta( $id, '_dotkala_designed_template', true ) || 'elementor_library' !== get_post_type( $id ) ) {
		$id = wp_insert_post( array( 'post_type' => 'elementor_library', 'post_status' => 'publish', 'post_title' => $layout['title'] ), true );
		if ( is_wp_error( $id ) ) { throw new RuntimeException( $id->get_error_message() ); }
	} else { wp_save_post_revision( $id ); }
	update_post_meta( $id, '_dotkala_designed_template', $location );
	update_post_meta( $id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $id, '_elementor_template_type', 'section' );
	update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
	update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $layout['data'] ) ) );
	delete_post_meta( $id, '_elementor_element_cache' );
	\Elementor\Core\Files\CSS\Post::create( $id )->delete();
	set_theme_mod( 'dotkala_template_' . $location, $id );
	$managed[ $location ] = $id;
}
update_option( 'dotkala_designed_templates', $managed, false );
echo wp_json_encode( $managed );
