<?php
/**
 * Theme setup: supports, menus, image sizes and widget areas.
 *
 * @package Dotkala
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register theme features.
 */
function dotkala_setup() {
	load_theme_textdomain( 'dotkala', DOTKALA_DIR . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor.css' );

	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);

	add_theme_support(
		'custom-logo',
		array(
			'height'      => 80,
			'width'       => 280,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 600,
			'single_image_width'    => 900,
			'product_grid'          => array(
				'default_rows'    => 4,
				'min_rows'        => 1,
				'default_columns' => 4,
				'min_columns'     => 2,
				'max_columns'     => 6,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	add_image_size( 'dotkala-blog', 860, 540, true );
	add_image_size( 'dotkala-card', 600, 750, true );
}
add_action( 'after_setup_theme', 'dotkala_setup' );

function dotkala_load_theme_textdomain_for_locale() {
	if ( ! is_admin() ) {
		return;
	}
	$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
	$file   = DOTKALA_DIR . '/languages/dotkala-' . $locale . '.mo';
	if ( is_readable( $file ) ) {
		load_textdomain( 'dotkala', $file );
	}
}
add_action( 'init', 'dotkala_load_theme_textdomain_for_locale', 0 );

/** Register translated menu labels after WordPress initializes translations. */
function dotkala_register_menus() {
	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'dotkala' ),
			'topbar'  => __( 'Top bar menu', 'dotkala' ),
			'footer'  => __( 'Footer menu', 'dotkala' ),
			'mobile'  => __( 'Mobile menu', 'dotkala' ),
		)
	);
}
add_action( 'init', 'dotkala_register_menus' );

/**
 * Set the content width in pixels.
 */
function dotkala_content_width() {
	$GLOBALS['content_width'] = 1240;
}
add_action( 'after_setup_theme', 'dotkala_content_width', 0 );

/**
 * Register widget areas.
 */
function dotkala_widgets_init() {
	$defaults = array(
		'before_widget' => '<section id="%1$s" class="widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="widget-title">',
		'after_title'   => '</h2>',
	);

	register_sidebar(
		array_merge(
			$defaults,
			array(
				'name'        => __( 'Blog sidebar', 'dotkala' ),
				'id'          => 'sidebar-1',
				'description' => __( 'Shown next to blog posts and archives.', 'dotkala' ),
			)
		)
	);

	register_sidebar(
		array_merge(
			$defaults,
			array(
				'name'        => __( 'Shop sidebar', 'dotkala' ),
				'id'          => 'shop-sidebar',
				'description' => __( 'Shown next to the product grid.', 'dotkala' ),
			)
		)
	);

	register_sidebar(
		array_merge(
			$defaults,
			array(
				'name'        => __( 'Mega menu', 'dotkala' ),
				'id'          => 'mega-menu',
				'description' => __( 'Optional promotional column inside mega menu dropdowns.', 'dotkala' ),
			)
		)
	);

	for ( $column = 1; $column <= 4; $column++ ) {
		register_sidebar(
			array_merge(
				$defaults,
				array(
					/* translators: %d: footer column number. */
					'name'        => sprintf( __( 'Footer column %d', 'dotkala' ), $column ),
					'id'          => 'footer-' . $column,
					'description' => __( 'Footer widget column.', 'dotkala' ),
				)
			)
		);
	}
}
add_action( 'widgets_init', 'dotkala_widgets_init' );

/**
 * Fallback primary menu when no menu is assigned.
 */
function dotkala_primary_menu_fallback() {
	echo '<ul id="primary-menu" class="menu">';
	echo '<li class="menu-item"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'dotkala' ) . '</a></li>';
	if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
		echo '<li class="menu-item"><a href="' . esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ) . '">' . esc_html__( 'Shop', 'dotkala' ) . '</a></li>';
	}
	echo '</ul>';
}
