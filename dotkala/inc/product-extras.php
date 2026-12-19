<?php
/** Product video and size guide tabs inspired by common shop theme features. */
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

function dotkala_product_extras_fields() {
	woocommerce_wp_text_input(
		array(
			'id'          => '_dotkala_video_url',
			'label'       => __( 'Product video URL', 'dotkala' ),
			'description' => __( 'Paste a video URL supported by WordPress embeds.', 'dotkala' ),
			'desc_tip'    => true,
			'type'        => 'url',
		)
	);
	woocommerce_wp_textarea_input(
		array(
			'id'          => '_dotkala_size_guide',
			'label'       => __( 'Size guide', 'dotkala' ),
			'description' => __( 'Add measurements or sizing advice for this product.', 'dotkala' ),
			'desc_tip'    => true,
		)
	);
}
add_action( 'woocommerce_product_options_general_product_data', 'dotkala_product_extras_fields' );

function dotkala_save_product_extras( $product ) {
	if ( ! $product instanceof WC_Product || wp_doing_autosave() ) {
		return;
	}

	if ( ! current_user_can( 'edit_product', $product->get_id() ) ) {
		return;
	}

	if ( isset( $_POST['_dotkala_video_url'] ) ) {
		$video_url = esc_url_raw( wp_unslash( $_POST['_dotkala_video_url'] ) );
		$product->update_meta_data( '_dotkala_video_url', $video_url );
	}
	if ( isset( $_POST['_dotkala_size_guide'] ) ) {
		$product->update_meta_data( '_dotkala_size_guide', wp_kses_post( wp_unslash( $_POST['_dotkala_size_guide'] ) ) );
	}
}
add_action( 'woocommerce_admin_process_product_object', 'dotkala_save_product_extras' );

function dotkala_product_extras_tabs( $tabs ) {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return $tabs;
	}
	$video = $product->get_meta( '_dotkala_video_url' );
	$guide = $product->get_meta( '_dotkala_size_guide' );
	if ( $video ) {
		$tabs['dotkala_video'] = array(
			'title'    => __( 'Product video', 'dotkala' ),
			'priority' => 35,
			'callback' => 'dotkala_product_video_tab',
		);
	}
	if ( $guide ) {
		$tabs['dotkala_size_guide'] = array(
			'title'    => __( 'Size guide', 'dotkala' ),
			'priority' => 36,
			'callback' => 'dotkala_product_size_guide_tab',
		);
	}
	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'dotkala_product_extras_tabs' );

function dotkala_product_video_tab() {
	global $product;
	$video = $product instanceof WC_Product ? $product->get_meta( '_dotkala_video_url' ) : '';
	$embed = $video ? wp_oembed_get( $video ) : false;
	if ( $embed ) {
		echo wp_kses( $embed, array( 'iframe' => array( 'src' => true, 'width' => true, 'height' => true, 'title' => true, 'frameborder' => true, 'allow' => true, 'allowfullscreen' => true, 'loading' => true ), 'div' => array( 'class' => true ) ) );
	} elseif ( $video ) {
		echo '<p><a href="' . esc_url( $video ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Watch product video', 'dotkala' ) . '</a></p>';
	}
}

function dotkala_product_size_guide_tab() {
	global $product;
	$guide = $product instanceof WC_Product ? $product->get_meta( '_dotkala_size_guide' ) : '';
	if ( $guide ) {
		echo wp_kses_post( wpautop( $guide ) );
	}
}
