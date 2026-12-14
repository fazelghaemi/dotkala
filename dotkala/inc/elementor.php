<?php
/**
 * Elementor widgets built into Dotkala.
 *
 * @package Dotkala
 */

defined( 'ABSPATH' ) || exit;

function dotkala_elementor_register_widget_styles() {
	wp_register_style(
		'dotkala-elementor-widgets',
		DOTKALA_URI . '/assets/css/elementor-widgets.css',
		array(),
		DOTKALA_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'dotkala_elementor_register_widget_styles', 8 );
add_action( 'elementor/frontend/after_register_styles', 'dotkala_elementor_register_widget_styles' );

function dotkala_elementor_enqueue_editor_styles() {
	dotkala_elementor_register_widget_styles();
	wp_enqueue_style( 'dotkala-elementor-widgets' );
}
add_action( 'elementor/editor/after_enqueue_styles', 'dotkala_elementor_enqueue_editor_styles' );

function dotkala_elementor_register_category( $elements_manager ) {
	if ( ! is_object( $elements_manager ) || ! method_exists( $elements_manager, 'add_category' ) ) {
		return;
	}

	$categories = array(
		'dotkala-elements' => array( 'title' => esc_html__( 'Dotkala', 'dotkala' ), 'icon' => 'eicon-store' ),
		'dotkala-shop'     => array( 'title' => esc_html__( 'Dotkala Shop', 'dotkala' ), 'icon' => 'eicon-store' ),
		'dotkala-product'  => array( 'title' => esc_html__( 'Dotkala Product', 'dotkala' ), 'icon' => 'eicon-product-images' ),
		'dotkala-account'  => array( 'title' => esc_html__( 'Dotkala Account', 'dotkala' ), 'icon' => 'eicon-user' ),
		'dotkala-content'  => array( 'title' => esc_html__( 'Dotkala Content', 'dotkala' ), 'icon' => 'eicon-posts-grid' ),
	);
	foreach ( $categories as $category => $settings ) {
		$elements_manager->add_category( $category, $settings );
	}
}
add_action( 'elementor/elements/categories_registered', 'dotkala_elementor_register_category', 5 );

function dotkala_elementor_product_category_options() {
	static $options = null;
	if ( null !== $options ) {
		return $options;
	}

	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'number'     => 200,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	if ( is_wp_error( $terms ) ) {
		return array();
	}

	$options = array();
	foreach ( $terms as $term ) {
		$options[ (string) $term->term_id ] = $term->name;
	}

	return $options;
}

function dotkala_elementor_is_edit_mode() {
	return class_exists( '\Elementor\Plugin' )
		&& isset( \Elementor\Plugin::$instance->editor )
		&& \Elementor\Plugin::$instance->editor->is_edit_mode();
}

function dotkala_elementor_register_widgets( $widgets_manager ) {
	if ( ! class_exists( '\Elementor\Widget_Base' ) || ! is_object( $widgets_manager ) || ! method_exists( $widgets_manager, 'register' ) ) {
		return;
	}

	require_once DOTKALA_DIR . '/inc/elementor/class-dotkala-hero-widget.php';
	require_once DOTKALA_DIR . '/inc/elementor/class-dotkala-category-cards-widget.php';
	require_once DOTKALA_DIR . '/inc/elementor/class-dotkala-widget-library.php';

	$widgets_manager->register( new Dotkala_Elementor_Hero_Widget() );
	$widgets_manager->register( new Dotkala_Elementor_Category_Cards_Widget() );
	foreach ( dotkala_elementor_library_widgets() as $widget_config ) {
		if ( ! class_exists( 'WooCommerce' ) && in_array( $widget_config['category'], array( 'dotkala-shop', 'dotkala-product', 'dotkala-account' ), true ) ) {
			continue;
		}
		$widgets_manager->register( new Dotkala_Elementor_Library_Widget( $widget_config ) );
	}

	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	require_once DOTKALA_DIR . '/inc/elementor/class-dotkala-product-collection-widget.php';
	require_once DOTKALA_DIR . '/inc/elementor/class-dotkala-single-product-widgets.php';

	$widgets_manager->register( new Dotkala_Elementor_Product_Collection_Widget() );
	$widgets_manager->register( new Dotkala_Elementor_Product_Gallery_Widget() );
	$widgets_manager->register( new Dotkala_Elementor_Product_Summary_Widget() );
	$widgets_manager->register( new Dotkala_Elementor_Product_Tabs_Widget() );
}
add_action( 'elementor/widgets/register', 'dotkala_elementor_register_widgets' );
