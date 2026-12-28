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
		DOTKALA_VERSION . '.' . filemtime( DOTKALA_DIR . '/assets/css/elementor-widgets.css' )
	);
	wp_register_style( 'dotkala-marketplace', DOTKALA_URI . '/assets/css/marketplace.css', array( 'dotkala-main' ), DOTKALA_VERSION . '.' . filemtime( DOTKALA_DIR . '/assets/css/marketplace.css' ) );
	wp_register_script( 'dotkala-marketplace', DOTKALA_URI . '/assets/js/marketplace.js', array( 'dotkala-main' ), DOTKALA_VERSION . '.' . filemtime( DOTKALA_DIR . '/assets/js/marketplace.js' ), true );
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
		'dotkala-elements' => array( 'title' => esc_html__( 'Dotkala', 'dotkala' ), 'icon' => 'dk-eicon dk-eicon-cart' ),
		'dotkala-shop'     => array( 'title' => esc_html__( 'Dotkala Shop', 'dotkala' ), 'icon' => 'dk-eicon dk-eicon-cart' ),
		'dotkala-product'  => array( 'title' => esc_html__( 'Dotkala Product', 'dotkala' ), 'icon' => 'dk-eicon dk-eicon-cart' ),
		'dotkala-account'  => array( 'title' => esc_html__( 'Dotkala Account', 'dotkala' ), 'icon' => 'dk-eicon dk-eicon-cart' ),
		'dotkala-content'  => array( 'title' => esc_html__( 'Dotkala Content', 'dotkala' ), 'icon' => 'dk-eicon dk-eicon-cart' ),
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
	require_once DOTKALA_DIR . '/inc/elementor/class-dotkala-utility-widgets.php';
	$widgets_manager->register( new Dotkala_Elementor_Service_Grid() );
	$widgets_manager->register( new Dotkala_Elementor_FAQ() );
	require_once DOTKALA_DIR . '/inc/elementor/class-dotkala-marketplace-widgets.php';
	$widgets_manager->register( new Dotkala_Elementor_Market_Banner() );
	$widgets_manager->register( new Dotkala_Elementor_Story_Strip() );
	$widgets_manager->register( new Dotkala_Elementor_Offer_Rail() );
	$widgets_manager->register( new Dotkala_Elementor_Promo_Tiles() );
	$widgets_manager->register( new Dotkala_Elementor_Editorial() );
	$widgets_manager->register( new Dotkala_Elementor_Store_Contact() );
	if ( class_exists( 'WooCommerce' ) ) {
		$widgets_manager->register( new Dotkala_Elementor_Wishlist() );
		$widgets_manager->register( new Dotkala_Elementor_Compare() );
		$widgets_manager->register( new Dotkala_Elementor_Customer_Account() );
	}
	if ( class_exists( 'WooCommerce' ) ) { $widgets_manager->register( new Dotkala_Elementor_Order_Tracking() ); }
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
	$widgets_manager->register( new Dotkala_Elementor_Product_After_Summary_Widget() );
}
add_action( 'elementor/widgets/register', 'dotkala_elementor_register_widgets' );

/** Keep the native block application inside the theme's Elementor layout. */
function dotkala_elementor_commerce_content( $kind ) {
	if ( ! in_array( $kind, array( 'cart', 'checkout' ), true ) || ! function_exists( 'wc_get_page_id' ) ) { return; }
	$page_id = wc_get_page_id( $kind );
	$content = get_post_meta( $page_id, '_dotkala_commerce_block_content', true );
	if ( ! $content ) { $content = get_post_field( 'post_content', $page_id ); }
	if ( is_string( $content ) && has_block( 'woocommerce/' . $kind, $content ) ) {
		echo do_blocks( $content );
	} else {
		// Preserve stores that intentionally use the classic WooCommerce form.
		echo do_shortcode( '[woocommerce_' . $kind . ']' );
	}
}
