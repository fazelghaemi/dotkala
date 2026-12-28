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
		'accent'            => '#009595',
		'accent_hover'      => '#007070',
		'text_color'        => '#333333',
		'container_width'   => 1240,
		'radius'            => 8,
		'header_layout'     => 'classic',
		'sticky_header'     => true,
		'topbar_enabled'    => true,
		'topbar_text'       => __( 'Welcome to our store', 'dotkala' ),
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
		'service_shipping'  => '',
		'service_returns'   => '',
		'service_checkout'  => '',
		'blog_layout'       => 'grid',
		'footer_columns'    => 4,
		'footer_text'       => __( 'Browse, compare and order products online.', 'dotkala' ),
		'footer_copyright'  => __( 'Dotkala. All rights reserved.', 'dotkala' ),
		'back_to_top'       => true,
		'dark_mode_toggle'  => true,
		'newsletter_enabled' => true,
		'topbar_type' => 'text',
		'topbar_height_desktop' => 40,
		'topbar_height_mobile' => 40,
		'topbar_sticky' => false,
		'topbar_delay' => 0,
		'topbar_duration' => 300,
		'topbar_z_index' => 102,
		'topbar_display_device' => 'all',
		'topbar_remember_close' => false,
		'topbar_remember_hours' => 24,
		'topbar_exclude_contexts' => '',
		'topbar_exclude_ids' => '',
		'topbar_exclude_product_terms' => '',
		'topbar_home_only' => false,
		'topbar_desktop_only' => false,
		'topbar_text_color' => '',
		'topbar_text_center' => false,
		'topbar_marquee_enable' => false,
		'topbar_marquee_speed' => 30,
		'topbar_image_desktop' => 0,
		'topbar_image_mobile' => 0,
		'topbar_image_url' => '',
		'topbar_image_alt' => '',
		'topbar_image_fit' => 'cover',
		'topbar_image_position' => 'center center',
		'topbar_image_bg_color' => '',
		'topbar_slider_images' => array(),
		'topbar_slider_effect' => 'slide',
		'topbar_slider_delay' => 4000,
		'topbar_slider_duration' => 500,
		'topbar_text_slider_items' => array(),
		'topbar_text_slider_height' => 40,
		'topbar_text_slider_delay' => 3000,
		'topbar_text_slider_duration' => 400,
		'topbar_bg_color' => '',
		'topbar_bg_image' => 0,
		'topbar_close' => false,
		'topbar_close_color' => '',
		'topbar_link_new_tab' => false,
		'topbar_button_enabled' => false,
		'topbar_button_text' => '',
		'topbar_button_url' => '',
		'topbar_button_color' => '',
		'topbar_button_bg_color' => '',
		'woocommerce_notice_toast' => false,
		'woocommerce_notice_desktop_position' => 'bottom-right',
		'woocommerce_notice_mobile_position' => 'bottom-center',
		'woocommerce_notice_desktop_timeout' => 4,
		'woocommerce_notice_mobile_timeout' => 5,
		'woocommerce_notice_close_button' => true,
		'woocommerce_notice_close_on_click' => false,
		'woocommerce_notice_progress_bar' => true,
		'woocommerce_notice_pause_on_hover' => true,
		'woocommerce_notice_drag' => false,
		'woocommerce_notice_close_on_escape' => true,
		'woocommerce_notice_transition_in' => 'slide',
		'woocommerce_notice_transition_out' => 'fade',
		'preloader_enabled' => false,
		'preloader_type' => 'dots',
		'preloader_background' => '#ffffff',
		'preloader_color' => '#009595',
		'preloader_image' => 0,
		'preloader_image_width' => 160,
		'preloader_image_height' => 160,
		'preloader_image_margin_top' => 0,
		'preloader_image_margin_right' => 0,
		'preloader_image_margin_bottom' => 0,
		'preloader_image_margin_left' => 0,
		'favicon' => 0,
		'favicon_retina' => 0,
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
function dotkala_icon_catalog() {
 return array(
		'search' => 'Search/magnifer.svg',
		'user' => 'Users/user-rounded.svg',
		'heart' => 'Like/heart.svg',
		'cart' => 'Shopping, Ecommerce/cart.svg',
		'wallet' => 'Money/wallet.svg',
		'like' => 'Like/like.svg',
		'dislike' => 'Like/dislike.svg',
		'pushpin' => 'Essentional, UI/pin.svg',
		'store' => 'Shopping, Ecommerce/shop.svg',
		'bag' => 'Shopping, Ecommerce/cart.svg',
		'bell' => 'Notifications/bell.svg',
		'bookmark' => 'Essentional, UI/bookmark.svg',
		'message' => 'Messages, Coversation/chat-round.svg',
		'calendar' => 'Time/calendar.svg',
		'pin' => 'Map & Location/map-point.svg',
		'settings' => 'Settings, Fine Tuning/settings.svg',
		'gift' => 'Essentional, UI/gift.svg',
		'file' => 'Notes/document-text.svg',
		'link' => 'Text Formatting/link.svg',
		'menu' => 'Essentional, UI/hamburger-menu.svg',
		'close' => 'Essentional, UI/close.svg',
		'chevron-down' => 'Arrows/alt-arrow-down.svg',
		'chevron-left' => 'Arrows/alt-arrow-left.svg',
		'chevron-right' => 'Arrows/alt-arrow-right.svg',
		'arrow-up' => 'Arrows/arrow-up.svg',
		'arrow-left' => 'Arrows/arrow-left.svg',
		'arrow-right' => 'Arrows/arrow-right.svg',
		'eye' => 'Security/eye.svg',
		'compare' => 'Arrows/sort-horizontal.svg',
		'grid' => 'Settings, Fine Tuning/widget.svg',
		'list' => 'List/list.svg',
		'filter' => 'Design, Tools/filters.svg',
		'phone' => 'Call/phone.svg',
		'mobile' => 'Electronic, Devices/smart-phone.svg',
		'mail' => 'Mesages, Conversation/letter.svg',
		'check' => 'Messages, Coversation/check-read.svg',
		'plus' => 'Essentional, UI/plus.svg',
		'minus' => 'Essentional, UI/minus.svg',
		'trash' => 'Essentional, UI/trash-bin-trash.svg',
		'sun' => 'Weather/sun.svg',
		'moon' => 'Weather/moon.svg',
		'truck' => 'inventory/delivery.svg',
		'shield' => 'Security/shield-check.svg',
		'refresh' => 'Arrows/refresh.svg',
		'clock' => 'Time/clock-circle.svg',
		'star' => 'Like/star.svg',
		'home' => 'Essentional, UI/home.svg',
		'facebook' => 'brands/facebook.svg',
		'instagram' => 'brands/instagram.svg',
		'telegram' => 'brands/telegram.svg',
		'whatsapp' => 'brands/whatsapp.svg',
		'tag' => 'Money/tag.svg',
		'play' => 'Video, Audio, Sound/play.svg',
		'pause' => 'Video, Audio, Sound/pause.svg',
		'sound-on' => 'Video, Audio, Sound/volume.svg',
		'sound-off' => 'Video, Audio, Sound/volume-cross.svg',
		'download' => 'Arrows Action/download.svg',
		'send' => 'Messages, Coversation/plain.svg',
		'course-book' => 'School/book.svg',
		'media-image' => 'Video, Audio, Sound/gallery.svg',
		'media-video' => 'Video, Audio, Sound/videocamera.svg',
		'padlock' => 'Security/lock.svg',
		'copy' => 'Essentional, UI/copy.svg',
		'info' => 'Essentional, UI/info-circle.svg',
 );
}

function dotkala_menu_icon( $name ) {
 return 'data:image/svg+xml;base64,' . base64_encode( str_replace( 'currentColor', '#a7aaad', dotkala_icon( $name ) ) );
}

function dotkala_icon( $name, $class = '' ) {
 static $sources = array();
 $catalog = dotkala_icon_catalog();
 if ( ! isset( $catalog[ $name ] ) ) { return ''; }
 if ( ! isset( $sources[ $name ] ) ) {
  $path = DOTKALA_DIR . '/assets/icons/' . $catalog[ $name ];
  $sources[ $name ] = is_readable( $path ) ? file_get_contents( $path ) : '';
 }
 $classes = 'dk-icon dk-icon--' . $name . ( $class ? ' ' . $class : '' );
 // Only paths in the fixed internal catalog are read; no user-supplied SVG.
 return preg_replace_callback( '/<svg\b([^>]*)>/', static function ( $match ) use ( $classes, $catalog, $name ) {
  $attributes = preg_replace( '/\s(?:class|width|height)="[^"]*"/', '', $match[1] );
  return '<svg' . $attributes . ' class="' . esc_attr( $classes ) . '" width="20" height="20" aria-hidden="true" focusable="false" data-dk-pack-icon="' . esc_attr( $catalog[ $name ] ) . '">';
 }, $sources[ $name ], 1 );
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
	if ( dotkala_option( 'topbar_sticky' ) && dotkala_should_display_topbar() ) {
		$classes[] = 'dk-topbar-sticky';
		$topbar_device = dotkala_option( 'topbar_desktop_only' ) ? 'desktop' : dotkala_option( 'topbar_display_device' );
		if ( in_array( $topbar_device, array( 'desktop', 'mobile' ), true ) ) {
			$classes[] = 'dk-topbar-sticky-' . $topbar_device;
		}
	}
	if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
		$classes[] = 'dk-woo-page';
	}

	return $classes;
}
add_filter( 'body_class', 'dotkala_body_classes' );

/**
 * Whether the configured top bar should be rendered in the current context.
 *
 * @return bool
 */
function dotkala_should_display_topbar() {
	if ( ! dotkala_option( 'topbar_enabled' ) || ( dotkala_option( 'topbar_remember_close' ) && isset( $_COOKIE['dotkala_topbar_closed'] ) && '1' === sanitize_text_field( wp_unslash( $_COOKIE['dotkala_topbar_closed'] ) ) ) ) {
		return false;
	}

	if ( dotkala_option( 'topbar_home_only' ) && ! is_front_page() ) {
		return false;
	}

	$contexts = preg_split( '/[\s,]+/', strtolower( trim( (string) dotkala_option( 'topbar_exclude_contexts' ) ) ), -1, PREG_SPLIT_NO_EMPTY );
	$checks   = array(
		'home'             => is_front_page(),
		'blog'             => is_home(),
		'page'             => is_page(),
		'post'             => is_singular( 'post' ),
		'search'           => is_search(),
		'archive'          => is_archive(),
		'404'              => is_404(),
		'product'          => function_exists( 'is_product' ) && is_product(),
		'product-category' => function_exists( 'is_product_category' ) && is_product_category(),
		'product-tag'      => function_exists( 'is_product_tag' ) && is_product_tag(),
		'product-archive'  => function_exists( 'is_product_taxonomy' ) && ( is_product_taxonomy() || ( function_exists( 'is_shop' ) && is_shop() ) ),
		'shop'             => function_exists( 'is_shop' ) && is_shop(),
		'cart'             => function_exists( 'is_cart' ) && is_cart(),
		'checkout'         => function_exists( 'is_checkout' ) && is_checkout(),
		'account'          => function_exists( 'is_account_page' ) && is_account_page(),
	);
	foreach ( $contexts as $context ) {
		if ( ! empty( $checks[ $context ] ) ) {
			return false;
		}
	}

	$object_id = absint( get_queried_object_id() );
	$ids       = preg_split( '/[\s,]+/', (string) dotkala_option( 'topbar_exclude_ids' ), -1, PREG_SPLIT_NO_EMPTY );
	if ( $object_id && in_array( (string) $object_id, $ids, true ) ) {
		return false;
	}

	$terms = preg_split( '/[\s,]+/', strtolower( (string) dotkala_option( 'topbar_exclude_product_terms' ) ), -1, PREG_SPLIT_NO_EMPTY );
	foreach ( $terms as $term ) {
		if ( function_exists( 'is_product_category' ) && is_product_category( $term ) ) {
			return false;
		}
		if ( function_exists( 'is_product_tag' ) && is_product_tag( $term ) ) {
			return false;
		}
		if ( $object_id && function_exists( 'is_product' ) && is_product() ) {
			foreach ( array( 'product_cat', 'product_tag' ) as $taxonomy ) {
				$has_term = has_term( $term, $taxonomy, $object_id );
				if ( ! is_wp_error( $has_term ) && $has_term ) {
					return false;
				}
			}
		}
	}

	return true;
}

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

	// User meta is the source of truth for signed-in shoppers; a stale guest
	// cookie must not merge removed items back into their wishlist.
	if ( ! is_user_logged_in() && isset( $_COOKIE['dotkala_wishlist'] ) ) {
		$cookie = sanitize_text_field( wp_unslash( $_COOKIE['dotkala_wishlist'] ) );
		$ids    = array_map( 'absint', explode( ',', $cookie ) );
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
	$managed = get_option( 'dotkala_designed_pages', array() );
	$key = 'page-templates/wishlist.php' === $template ? 'wishlist' : ( 'page-templates/compare.php' === $template ? 'compare' : '' );
	if ( $key && ! empty( $managed[ $key ] ) && 'publish' === get_post_status( $managed[ $key ] ) ) { return get_permalink( $managed[ $key ] ); }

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
	$loader_bg    = sanitize_hex_color( dotkala_option( 'preloader_background' ) );
	$loader_color = sanitize_hex_color( dotkala_option( 'preloader_color' ) );
	$topbar_text  = sanitize_hex_color( dotkala_option( 'topbar_text_color' ) );
	$topbar_image_bg = sanitize_hex_color( dotkala_option( 'topbar_image_bg_color' ) );
	$topbar_bg = sanitize_hex_color( dotkala_option( 'topbar_bg_color' ) );
	$topbar_close = sanitize_hex_color( dotkala_option( 'topbar_close_color' ) );
	$topbar_button = sanitize_hex_color( dotkala_option( 'topbar_button_color' ) );
	$topbar_button_bg = sanitize_hex_color( dotkala_option( 'topbar_button_bg_color' ) );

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
	if ( $loader_bg ) {
		$css .= '--dk-preloader-bg:' . $loader_bg . ';';
	}
	if ( $loader_color ) {
		$css .= '--dk-preloader-color:' . $loader_color . ';';
	}
	$css .= '--dk-preloader-image-width:' . min( 600, max( 1, absint( dotkala_option( 'preloader_image_width' ) ) ) ) . 'px;';
	$css .= '--dk-preloader-image-height:' . min( 600, max( 1, absint( dotkala_option( 'preloader_image_height' ) ) ) ) . 'px;';
	$css .= '--dk-preloader-image-margin:' . min( 200, absint( dotkala_option( 'preloader_image_margin_top' ) ) ) . 'px ' . min( 200, absint( dotkala_option( 'preloader_image_margin_right' ) ) ) . 'px ' . min( 200, absint( dotkala_option( 'preloader_image_margin_bottom' ) ) ) . 'px ' . min( 200, absint( dotkala_option( 'preloader_image_margin_left' ) ) ) . 'px;';
	$css .= '--dk-topbar-height-desktop:' . min( 200, max( 24, absint( dotkala_option( 'topbar_height_desktop' ) ) ) ) . 'px;';
	$css .= '--dk-topbar-height-mobile:' . min( 160, max( 24, absint( dotkala_option( 'topbar_height_mobile' ) ) ) ) . 'px;';
	$css .= '--dk-topbar-duration:' . min( 2000, max( 100, absint( dotkala_option( 'topbar_duration' ) ) ) ) . 'ms;';
	$css .= '--dk-topbar-z-index:' . min( 99999, max( 1, absint( dotkala_option( 'topbar_z_index' ) ) ) ) . ';';
	$css .= '--dk-topbar-marquee-duration:' . min( 120, max( 12, absint( dotkala_option( 'topbar_marquee_speed' ) ) ) ) . 's;';
	if ( $topbar_text ) {
		$css .= '--dk-topbar-text-color:' . $topbar_text . ';';
	}
	if ( $topbar_image_bg ) {
		$css .= '--dk-topbar-image-bg:' . $topbar_image_bg . ';';
	}
	if ( $topbar_bg ) {
		$css .= '--dk-topbar-bg:' . $topbar_bg . ';';
	}
	if ( $topbar_close ) {
		$css .= '--dk-topbar-close-color:' . $topbar_close . ';';
	}
	if ( $topbar_button ) {
		$css .= '--dk-topbar-button-color:' . $topbar_button . ';';
	}
	if ( $topbar_button_bg ) {
		$css .= '--dk-topbar-button-bg:' . $topbar_button_bg . ';';
	}
	$css .= '}';

	return $css;
}

/**
 * Render the optional page preloader.
 */
function dotkala_render_preloader() {
	if ( ! dotkala_option( 'preloader_enabled' ) || is_admin() ) {
		return;
	}

	$type      = dotkala_option( 'preloader_type' );
	$image_id  = absint( dotkala_option( 'preloader_image' ) );
	$image_url = $image_id && wp_attachment_is_image( $image_id ) ? wp_get_attachment_image_url( $image_id, 'full' ) : '';
	$type      = in_array( $type, array( 'spinner', 'dots', 'pulse', 'double' ), true ) ? $type : 'dots';
	?>
	<div class="dk-preloader" data-dk-preloader role="status" aria-label="<?php echo esc_attr__( 'Loading page', 'dotkala' ); ?>">
		<?php if ( $image_url ) : ?>
			<img class="dk-preloader__image" src="<?php echo esc_url( $image_url ); ?>" alt="" fetchpriority="high">
		<?php endif; ?>
		<span class="dk-preloader__animation dk-preloader__animation--<?php echo esc_attr( $type ); ?>" aria-hidden="true"><i></i><i></i></span>
	</div>
	<?php
}
add_action( 'wp_body_open', 'dotkala_render_preloader', 1 );

/**
 * Output optional theme-specific icon links after WordPress site-icon tags.
 */
function dotkala_render_favicons() {
	foreach ( array( 'favicon' => 'icon', 'favicon_retina' => 'apple-touch-icon' ) as $option => $relation ) {
		$image_id = absint( dotkala_option( $option ) );
		if ( ! $image_id || ! wp_attachment_is_image( $image_id ) ) {
			continue;
		}

		$image_url = wp_get_attachment_image_url( $image_id, 'full' );
		$mime_type = get_post_mime_type( $image_id );
		if ( ! $image_url || ! $mime_type ) {
			continue;
		}

		$metadata = wp_get_attachment_metadata( $image_id );
		$sizes    = is_array( $metadata ) && ! empty( $metadata['width'] ) && ! empty( $metadata['height'] ) ? absint( $metadata['width'] ) . 'x' . absint( $metadata['height'] ) : '';
		echo '<link rel="' . esc_attr( $relation ) . '" type="' . esc_attr( $mime_type ) . '" href="' . esc_url( $image_url ) . '"' . ( $sizes ? ' sizes="' . esc_attr( $sizes ) . '"' : '' ) . '>' . "\n";
	}
}
add_action( 'wp_head', 'dotkala_render_favicons', 1000 );
