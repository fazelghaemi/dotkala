<?php
/**
 * Front-end assets and their localized data.
 *
 * @package Dotkala
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data shared with front-end scripts.
 *
 * @return array
 */
function dotkala_script_data() {
	$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );

	return array(
		'icons'      => array( 'plus' => dotkala_icon( 'plus' ), 'minus' => dotkala_icon( 'minus' ), 'close' => dotkala_icon( 'close' ) ),
		'rest'       => esc_url_raw( rest_url( 'dotkala/v1/' ) ),
		'nonce'      => wp_create_nonce( 'wp_rest' ),
		'home'       => esc_url_raw( home_url( '/' ) ),
		'shop'       => esc_url_raw( $shop_url ),
		'cartUrl'    => function_exists( 'wc_get_cart_url' ) ? esc_url_raw( wc_get_cart_url() ) : '',
		'isLoggedIn' => is_user_logged_in(),
		'wishlist'   => dotkala_get_wishlist_ids(),
		'compare'    => dotkala_get_compare_ids(),
		'settings'   => array(
			'shopContext' => function_exists( 'dotkala_product_archive_context' ) ? dotkala_product_archive_context() : array(),
			'quickView'    => (bool) dotkala_option( 'quick_view' ),
			'wishlist'     => (bool) dotkala_option( 'wishlist' ),
			'compare'      => (bool) dotkala_option( 'compare' ),
			'stickyAtc'    => (bool) dotkala_option( 'sticky_add_to_cart' ),
			'shopFilters'  => (bool) dotkala_option( 'shop_filters' ),
			'darkToggle'   => (bool) dotkala_option( 'dark_mode_toggle' ),
			'backToTop'    => (bool) dotkala_option( 'back_to_top' ),
			'wooNoticesToast' => (bool) dotkala_option( 'woocommerce_notice_toast' ),
			'wooNotice' => array(
				'desktopPosition' => dotkala_option( 'woocommerce_notice_desktop_position' ),
				'mobilePosition' => dotkala_option( 'woocommerce_notice_mobile_position' ),
				'desktopTimeout' => (int) dotkala_option( 'woocommerce_notice_desktop_timeout' ),
				'mobileTimeout' => (int) dotkala_option( 'woocommerce_notice_mobile_timeout' ),
				'closeButton' => (bool) dotkala_option( 'woocommerce_notice_close_button' ),
				'closeOnClick' => (bool) dotkala_option( 'woocommerce_notice_close_on_click' ),
				'progressBar' => (bool) dotkala_option( 'woocommerce_notice_progress_bar' ),
				'pauseOnHover' => (bool) dotkala_option( 'woocommerce_notice_pause_on_hover' ),
				'drag' => (bool) dotkala_option( 'woocommerce_notice_drag' ),
				'closeOnEscape' => (bool) dotkala_option( 'woocommerce_notice_close_on_escape' ),
				'transitionIn' => dotkala_option( 'woocommerce_notice_transition_in' ),
				'transitionOut' => dotkala_option( 'woocommerce_notice_transition_out' ),
			),
			'isShop'       => function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ),
			'columns'      => (int) dotkala_option( 'shop_columns' ),
		),
		'strings'    => array(
			'added'        => __( 'Added to cart', 'dotkala' ),
			'addToCart'    => __( 'Add to cart', 'dotkala' ),
			'viewCart'     => __( 'View cart', 'dotkala' ),
			'wishlistAdd'  => __( 'Add to wishlist', 'dotkala' ),
			'wishlistDone' => __( 'Added to wishlist', 'dotkala' ),
			'compareAdd'   => __( 'Add to compare', 'dotkala' ),
			'compareDone'  => __( 'Added to compare', 'dotkala' ),
			'compareLimit' => __( 'You can compare up to 4 products.', 'dotkala' ),
			'remove'       => __( 'Remove', 'dotkala' ),
			'close'        => __( 'Close', 'dotkala' ),
			'loading'      => __( 'Loading…', 'dotkala' ),
			'noResults'    => __( 'No matches found.', 'dotkala' ),
			'search'       => __( 'Search products…', 'dotkala' ),
			'error'        => __( 'Something went wrong. Please try again.', 'dotkala' ),
			'filters'      => __( 'Filters', 'dotkala' ),
			'productDetails' => __( 'Product details', 'dotkala' ),
			'decreaseQty'  => __( 'Decrease quantity', 'dotkala' ),
			'increaseQty'  => __( 'Increase quantity', 'dotkala' ),
			'subscribed'   => __( 'Thanks, you are subscribed.', 'dotkala' ),
			'emptyWishlist' => __( 'Your wishlist is empty.', 'dotkala' ),
			'emptyCompare' => __( 'Add products to compare them side by side.', 'dotkala' ),
			'oneProduct'   => __( '1 product', 'dotkala' ),
			/* translators: %s: number of products. */
			'products'     => __( '%s products', 'dotkala' ),
		),
	);
}

/**
 * Enqueue styles and scripts.
 */
function dotkala_enqueue_assets() {
	$version = DOTKALA_VERSION;
	$main_css_path = DOTKALA_DIR . '/assets/css/main.css';
	$main_version = file_exists( $main_css_path ) ? $version . '.' . filemtime( $main_css_path ) : $version;

	wp_enqueue_style( 'dotkala', get_stylesheet_uri(), array(), $version );
	wp_enqueue_style( 'dotkala-main', DOTKALA_URI . '/assets/css/main.css', array( 'dotkala' ), $main_version );
	wp_add_inline_style( 'dotkala-main', dotkala_dynamic_css() );
	if ( 'marketplace' === dotkala_option( 'header_layout' ) ) {
		wp_enqueue_style( 'dotkala-marketplace' );
		wp_enqueue_script( 'dotkala-marketplace' );
	}
	dotkala_enqueue_design_system( 'dotkala-main', false );

	if ( is_rtl() ) {
		wp_enqueue_style( 'dotkala-rtl', DOTKALA_URI . '/rtl.css', array( 'dotkala-main' ), $version );
	}

	$main_script_version = $version . '.' . filemtime( DOTKALA_DIR . '/assets/js/main.js' );
	wp_enqueue_script( 'dotkala-main', DOTKALA_URI . '/assets/js/main.js', array(), $main_script_version, true );
	wp_localize_script( 'dotkala-main', 'dotkalaData', dotkala_script_data() );

	if ( class_exists( 'WooCommerce' ) ) {
		$commerce_css = '/assets/css/design-system/dk-commerce.css';
		wp_enqueue_style( 'dotkala-commerce-controls', DOTKALA_URI . $commerce_css, array( 'dotkala-main' ), $version . '.' . filemtime( DOTKALA_DIR . $commerce_css ) );
		$woo_script_version = $version . '.' . filemtime( DOTKALA_DIR . '/assets/js/woocommerce.js' );
		wp_enqueue_script( 'dotkala-woo', DOTKALA_URI . '/assets/js/woocommerce.js', array( 'dotkala-main' ), $woo_script_version, true );

		// Add-to-cart and cart fragments power AJAX add-to-cart and the mini cart
		// on every page; quick-view dialogs also render variable product forms.
		wp_enqueue_script( 'wc-add-to-cart' );
		wp_enqueue_script( 'wc-cart-fragments' );

		if ( is_product() || dotkala_option( 'quick_view' ) ) {
			wp_enqueue_script( 'wc-add-to-cart-variation' );
		}
	}

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'dotkala_enqueue_assets' );

/**
 * Make sure WooCommerce gallery and cart scripts are available where needed.
 */
function dotkala_woocommerce_scripts() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	if ( is_product() ) {
		wp_enqueue_script( 'wc-single-product' );
		wp_enqueue_script( 'zoom' );
		wp_enqueue_script( 'flexslider' );
		wp_enqueue_script( 'photoswipe' );
		wp_enqueue_script( 'photoswipe-ui-default' );
	}
}
add_action( 'wp_enqueue_scripts', 'dotkala_woocommerce_scripts', 20 );

/** Shared, locally served Sorkhab foundations. Admin adapters are theme-scoped. */
function dotkala_enqueue_design_system( $dependency, $admin = true ) {
 foreach ( array( 'variables', 'base' ) as $layer ) {
  $handle = 'dotkala-ds-' . $layer;
  $file = '/assets/css/design-system/dk-' . $layer . '.css';
  wp_enqueue_style( $handle, DOTKALA_URI . $file, array( $dependency ), DOTKALA_VERSION . '.' . filemtime( DOTKALA_DIR . $file ) );
  $dependency = $handle;
 }
 if ( $admin ) {
  $file = '/assets/css/design-system/dk-components.css';
  wp_enqueue_style( 'dotkala-ds-components', DOTKALA_URI . $file, array( $dependency ), DOTKALA_VERSION . '.' . filemtime( DOTKALA_DIR . $file ) );
  wp_enqueue_script( 'dotkala-ds', DOTKALA_URI . '/assets/js/design-system.js', array(), DOTKALA_VERSION . '.' . filemtime( DOTKALA_DIR . '/assets/js/design-system.js' ), true );
  wp_localize_script( 'dotkala-ds', 'dotkalaDesignSystem', array( 'chevron' => esc_url_raw( DOTKALA_URI . '/assets/icons/Arrows/alt-arrow-down.svg' ) ) );
 }
}
add_filter( 'body_class', function ( $classes ) { $classes[] = 'dk-storefront'; return $classes; } );
