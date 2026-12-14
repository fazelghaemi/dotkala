<?php
/**
 * Helpers used by templates: options, icons, breadcrumbs, product UI parts.
 *
 * @package Dotkala
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default values for every theme option.
 *
 * @return array
 */
function dotkala_defaults() {
	return array(
		'accent'            => '#14764f',
		'accent_hover'      => '#0f5c3d',
		'text_color'        => '#22252a',
		'container_width'   => 1240,
		'radius'            => 10,
		'header_layout'     => 'classic',
		'sticky_header'     => true,
		'topbar_enabled'    => true,
		'topbar_text'       => __( 'Free shipping on orders over $75', 'dotkala' ),
		'header_phone'      => '',
		'header_email'      => '',
		'shop_columns'      => 4,
		'shop_per_page'     => 12,
		'product_hover'     => 'swap',
		'show_badges'       => true,
		'quick_view'        => true,
		'wishlist'          => true,
		'compare'           => true,
		'sticky_add_to_cart' => true,
		'shop_filters'      => true,
		'blog_layout'       => 'grid',
		'footer_columns'    => 4,
		'footer_text'       => __( 'A modern WooCommerce theme built for speed, clarity and conversion.', 'dotkala' ),
		'footer_copyright'  => __( 'Dotkala. All rights reserved.', 'dotkala' ),
		'back_to_top'       => true,
		'dark_mode_toggle'  => true,
		'newsletter_enabled' => true,
	);
}

/**
 * Read a theme option with its default.
 *
 * @param string $key Option key without the dotkala_ prefix.
 * @return mixed
 */
function dotkala_option( $key ) {
	$defaults = dotkala_defaults();
	$fallback = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	$value    = get_theme_mod( 'dotkala_' . $key, $fallback );

	if ( is_bool( $fallback ) ) {
		return (bool) $value;
	}
	if ( is_int( $fallback ) ) {
		return (int) $value;
	}

	return $value;
}

/**
 * Inline SVG icon.
 *
 * @param string $name Icon name.
 * @param string $class Extra CSS classes.
 * @return string
 */
function dotkala_icon( $name, $class = '' ) {
	$icons = array(
		'search'    => '<circle cx="11" cy="11" r="7"/><path d="m20.5 20.5-4.3-4.3"/>',
		'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6.5 8-6.5s8 2.5 8 6.5"/>',
		'heart'     => '<path d="M20.8 5.6a5 5 0 0 0-7.1 0L12 7.3l-1.7-1.7a5 5 0 0 0-7.1 7.1l8.8 8.8 8.8-8.8a5 5 0 0 0 0-7.1z"/>',
		'cart'      => '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2.5 3h2.2l2.6 12.2h11.9l2.3-8.7H6.4"/>',
		'menu'      => '<path d="M3 6h18M3 12h18M3 18h18"/>',
		'close'     => '<path d="M6 6l12 12M18 6 6 18"/>',
		'chevron-down'  => '<path d="m6 9 6 6 6-6"/>',
		'chevron-left'  => '<path d="m14 6-6 6 6 6"/>',
		'chevron-right' => '<path d="m10 6 6 6-6 6"/>',
		'arrow-up'  => '<path d="M12 20V5M5.5 11.5 12 5l6.5 6.5"/>',
		'eye'       => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>',
		'compare'   => '<path d="M4 7h9M4 7l3-3M4 7l3 3"/><path d="M20 17h-9m9 0-3-3m3 3-3 3"/>',
		'grid'      => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
		'list'      => '<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
		'filter'    => '<path d="M3 5h18l-7 8v6l-4 2v-8z"/>',
		'phone'     => '<path d="M6.5 3h3l1.5 4-2 1.5a12 12 0 0 0 6.5 6.5L17 13l4 1.5v3A2.5 2.5 0 0 1 18.5 20C10.6 19.6 4.4 13.4 4 5.5A2.5 2.5 0 0 1 6.5 3z"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6 8.5-6"/>',
		'check'     => '<path d="m5 12.5 4.5 4.5L19 7"/>',
		'plus'      => '<path d="M12 5v14M5 12h14"/>',
		'minus'     => '<path d="M5 12h14"/>',
		'trash'     => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
		'sun'       => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M2 12h2M20 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4"/>',
		'moon'      => '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5z"/>',
		'truck'     => '<path d="M2.5 6h11v10h-11zM13.5 9.5h4l3 3V16h-7"/><circle cx="6.5" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/>',
		'shield'    => '<path d="M12 2.5 20 6v5.5c0 4.7-3.4 8.6-8 10-4.6-1.4-8-5.3-8-10V6z"/><path d="m8.5 11.5 2.5 2.5 4.5-4.5"/>',
		'refresh'   => '<path d="M3.5 12a8.5 8.5 0 0 1 14.6-5.9L21 9"/><path d="M21 4v5h-5"/><path d="M20.5 12a8.5 8.5 0 0 1-14.6 5.9L3 15"/><path d="M3 20v-5h5"/>',
		'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5.5l3.5 2"/>',
		'star'      => '<path d="m12 3 2.7 5.6 6.1.8-4.5 4.3 1.1 6.1L12 16.9 6.6 19.8l1.1-6.1L3.2 9.4l6.1-.8z"/>',
		'home'      => '<path d="M4 10.5 12 4l8 6.5V20h-5v-6h-6v6H4z"/>',
		'facebook'  => '<path d="M14 8.5V7c0-.9.4-1.3 1.4-1.3H17V2.5h-2.4C11.8 2.5 11 4 11 6.4v2.1H8.5V12H11v9.5h3V12h2.6l.4-3.5z"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1.1"/>',
		'telegram'  => '<path d="m21 4-3 16-6-4-3 3v-5l8-7-10 6-5-2z"/>',
		'whatsapp'  => '<path d="M20.5 11.6a8.4 8.4 0 0 1-12.4 7.4L3.5 20.5l1.5-4.5a8.4 8.4 0 1 1 15.5-4.4z"/><path d="M9 8.5c-.4 1 .2 2.4 1.4 3.7 1.3 1.2 2.7 1.8 3.7 1.4l.9-1.2 2 .9v1.2c0 .9-1 1.5-2 1.4-3.6-.2-6.6-3.2-6.8-6.8-.1-1 .5-2 1.4-2h1.2z"/>',
		'tag'       => '<path d="M3 12.5V4h8.5L21 13.5 13.5 21z"/><circle cx="7.5" cy="7.5" r="1.4"/>',
	);

	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}

	$classes = 'dk-icon dk-icon--' . $name;
	if ( $class ) {
		$classes .= ' ' . $class;
	}

	return '<svg class="' . esc_attr( $classes ) . '" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
}

/**
 * Body classes reflecting the chosen options.
 *
 * @param array $classes Existing classes.
 * @return array
 */
function dotkala_body_classes( $classes ) {
	$classes[] = 'dk-header-' . sanitize_html_class( dotkala_option( 'header_layout' ) );
	$classes[] = 'dk-hover-' . sanitize_html_class( dotkala_option( 'product_hover' ) );

	if ( dotkala_option( 'sticky_header' ) ) {
		$classes[] = 'dk-sticky-header';
	}
	if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
		$classes[] = 'dk-woo-page';
	}

	return $classes;
}
add_filter( 'body_class', 'dotkala_body_classes' );

/**
 * Breadcrumbs: WooCommerce trail on shop pages, home trail elsewhere.
 */
function dotkala_breadcrumbs() {
	if ( is_front_page() ) {
		return;
	}

	echo '<nav class="dk-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'dotkala' ) . '">';

	if ( function_exists( 'woocommerce_breadcrumb' ) && function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
		woocommerce_breadcrumb(
			array(
				'wrap_before' => '<ol class="dk-breadcrumbs__list">',
				'wrap_after'  => '</ol>',
				'before'      => '<li>',
				'after'       => '</li>',
				'delimiter'   => '<li class="dk-breadcrumbs__sep" aria-hidden="true">/</li>',
			)
		);
	} else {
		echo '<ol class="dk-breadcrumbs__list">';
		echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'dotkala' ) . '</a></li>';
		echo '<li class="dk-breadcrumbs__sep" aria-hidden="true">/</li>';
		echo '<li aria-current="page">' . esc_html( wp_strip_all_tags( get_the_archive_title() ? get_the_archive_title() : get_the_title() ) ) . '</li>';
		echo '</ol>';
	}

	echo '</nav>';
}

/**
 * Pagination for archives and search results.
 */
function dotkala_pagination() {
	the_posts_pagination(
		array(
			'mid_size'  => 1,
			'prev_text' => dotkala_icon( 'chevron-left' ) . '<span class="screen-reader-text">' . esc_html__( 'Previous page', 'dotkala' ) . '</span>',
			'next_text' => dotkala_icon( 'chevron-right' ) . '<span class="screen-reader-text">' . esc_html__( 'Next page', 'dotkala' ) . '</span>',
			'class'     => 'dk-pagination',
		)
	);
}

/**
 * Post meta line for blog cards.
 */
function dotkala_post_meta() {
	echo '<div class="dk-meta">';
	echo '<span class="dk-meta__item">' . dotkala_icon( 'clock' ) . esc_html( get_the_date() ) . '</span>';
	printf(
		'<span class="dk-meta__item">%1$s%2$s</span>',
		dotkala_icon( 'user' ),
		esc_html( get_the_author() )
	);
	if ( has_category() ) {
		echo '<span class="dk-meta__item">' . dotkala_icon( 'tag' ) . wp_kses_post( get_the_category_list( ', ' ) ) . '</span>';
	}
	echo '</div>';
}

/**
 * Wishlist ids for the current visitor (user meta wins, cookie fills the gap).
 *
 * @return int[]
 */
function dotkala_get_wishlist_ids() {
	static $ids = null;

	if ( null !== $ids ) {
		return $ids;
	}

	$ids = array();

	if ( is_user_logged_in() ) {
		$stored = get_user_meta( get_current_user_id(), '_dotkala_wishlist', true );
		if ( is_array( $stored ) ) {
			$ids = array_merge( $ids, $stored );
		}
	}

	if ( isset( $_COOKIE['dotkala_wishlist'] ) ) {
		$cookie = sanitize_text_field( wp_unslash( $_COOKIE['dotkala_wishlist'] ) );
		$ids    = array_merge( $ids, array_map( 'absint', explode( ',', $cookie ) ) );
	}

	$ids = array_slice( array_values( array_unique( array_filter( $ids ) ) ), 0, 100 );

	return $ids;
}

/**
 * Compare ids for the current visitor.
 *
 * @return int[]
 */
function dotkala_get_compare_ids() {
	static $ids = null;

	if ( null !== $ids ) {
		return $ids;
	}

	$ids = array();

	if ( isset( $_COOKIE['dotkala_compare'] ) ) {
		$cookie = sanitize_text_field( wp_unslash( $_COOKIE['dotkala_compare'] ) );
		$ids    = array_map( 'absint', explode( ',', $cookie ) );
	}

	$ids = array_slice( array_values( array_unique( array_filter( $ids ) ) ), 0, 4 );

	return $ids;
}

/**
 * Render a star rating for a product, based on real review averages.
 *
 * @param WC_Product $product Product object.
 */
function dotkala_product_rating( $product ) {
	if ( ! $product instanceof WC_Product || ! wc_review_ratings_enabled() ) {
		return;
	}

	$rating = (float) $product->get_average_rating();
	$count  = (int) $product->get_review_count();

	echo '<div class="dk-rating" aria-label="' . esc_attr( sprintf( /* translators: %s: rating value. */ __( 'Rated %s out of 5', 'dotkala' ), number_format_i18n( $rating, 1 ) ) ) . '">';
	echo wc_get_rating_html( $rating, $count ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce escapes internally.
	if ( $count > 0 ) {
		echo '<span class="dk-rating__count">(' . esc_html( number_format_i18n( $count ) ) . ')</span>';
	}
	echo '</div>';
}

/**
 * URL of a page that uses a specific page template.
 *
 * @param string $template Template file relative to the theme.
 * @param string $fallback Fallback URL.
 * @return string
 */
function dotkala_template_page_url( $template, $fallback = '' ) {
	static $cache = array();

	if ( isset( $cache[ $template ] ) ) {
		return $cache[ $template ];
	}

	$pages = get_pages(
		array(
			'meta_key'    => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'  => $template, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'number'      => 1,
			'post_status' => 'publish',
		)
	);

	$cache[ $template ] = $pages ? get_permalink( $pages[0]->ID ) : $fallback;

	return $cache[ $template ];
}

/**
 * Theme colors as CSS custom properties.
 *
 * @return string
 */
function dotkala_dynamic_css() {
	$accent       = sanitize_hex_color( dotkala_option( 'accent' ) );
	$accent_hover = sanitize_hex_color( dotkala_option( 'accent_hover' ) );
	$text         = sanitize_hex_color( dotkala_option( 'text_color' ) );

	$css = ':root{';
	if ( $accent ) {
		$css .= '--dk-accent:' . $accent . ';';
	}
	if ( $accent_hover ) {
		$css .= '--dk-accent-hover:' . $accent_hover . ';';
	}
	if ( $text ) {
		$css .= '--dk-text:' . $text . ';';
	}
	$css .= '--dk-container:' . absint( dotkala_option( 'container_width' ) ) . 'px;';
	$css .= '--dk-radius:' . absint( dotkala_option( 'radius' ) ) . 'px;';
	$css .= '}';

	return $css;
}
