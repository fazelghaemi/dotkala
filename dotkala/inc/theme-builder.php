<?php
/** Published Elementor layouts, rendered in the original WordPress query context. */
defined( 'ABSPATH' ) || exit;

function dotkala_builder_template_choices() {
	static $cached = null;
	if ( null !== $cached ) { return $cached; }
	$choices = array( '' => __( 'Default theme layout', 'dotkala' ) );
	if ( ! post_type_exists( 'elementor_library' ) ) { return $choices; }
	$templates = get_posts( array( 'post_type' => 'elementor_library', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );
	foreach ( $templates as $template ) {
		if ( 'builder' === get_post_meta( $template->ID, '_elementor_edit_mode', true ) && ! $template->post_password ) {
			$choices[ $template->ID ] = $template->post_title . ' (#' . $template->ID . ')';
		}
	}
	$cached = $choices;
	return $cached;
}

/** Return false to retain the native layout when a selected document is unavailable. */
function dotkala_render_builder_location( $location ) {
	static $rendering = false;
	if ( $rendering || ! in_array( $location, array( 'product', 'shop', 'post', 'post_archive', 'search', 'not_found' ), true ) || ! class_exists( '\Elementor\Plugin' ) ) { return false; }
	$id = absint( dotkala_option( 'template_' . $location ) );
	$template = $id ? get_post( $id ) : null;
	if ( ! $template || 'elementor_library' !== $template->post_type || 'publish' !== $template->post_status || $template->post_password || 'builder' !== get_post_meta( $id, '_elementor_edit_mode', true ) ) { return false; }
	if ( is_singular() && post_password_required() ) { return false; }
	$data = json_decode( (string) get_post_meta( $id, '_elementor_data', true ), true );
	if ( ! is_array( $data ) || ! $data ) { return false; }
	$before_markup = '';
	$rendering = true;
	try {
		if ( 'product' === $location ) {
			ob_start();
			try { do_action( 'woocommerce_before_single_product' ); }
			finally { $before_markup = ob_get_clean(); }
		}
		$content = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id, true );
	} finally {
		$rendering = false;
	}
	if ( ! is_string( $content ) || '' === trim( $content ) ) {
		// The native fallback must not run an extension's before hook a second time.
		if ( 'product' === $location ) { $GLOBALS['dotkala_product_before_fallback'] = array( 'product' => get_the_ID(), 'markup' => $before_markup ); }
		return false;
	}
	echo '<div id="primary" class="container dk-builder-layout dk-builder-layout--' . esc_attr( $location ) . '" data-dk-builder-template="' . esc_attr( $id ) . '">';
	echo $before_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce hook output.
	if ( 'product' === $location ) {
		echo '<div id="product-' . esc_attr( get_the_ID() ) . '" ';
		wc_product_class( 'dk-single', $GLOBALS['product'] ?? null );
		echo '>';
	}
	echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor renderer escapes widget output.
	if ( 'product' === $location ) {
		echo '</div>';
		if ( isset( $GLOBALS['product'] ) && $GLOBALS['product'] instanceof WC_Product ) { dotkala_sticky_atc_bar( $GLOBALS['product'] ); }
	}
	if ( 'product' === $location ) { do_action( 'woocommerce_after_single_product' ); }
	echo '</div>';
	return true;
}
