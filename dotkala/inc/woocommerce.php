<?php
/**
 * WooCommerce integration: cards, badges, swatches, cart drawer, sticky bar.
 *
 * @package Dotkala
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/* -------------------------------------------------------------------------
 * Layout hooks
 * ---------------------------------------------------------------------- */

remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/**
 * Products per row.
 *
 * @return int
 */
function dotkala_product_archive_context() {
	$context = array( 'taxonomy' => '', 'term' => 0, 'search' => '' );
	if ( is_product_taxonomy() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) { $context['taxonomy'] = $term->taxonomy; $context['term'] = $term->term_id; }
	}
	if ( is_search() && 'product' === get_query_var( 'post_type' ) ) { $context['search'] = get_search_query( false ); }
	return $context;
}
function dotkala_card_style_choices() {
	return array( 'marketplace' => __( 'فروشگاهی', 'dotkala' ), 'minimal' => __( 'مینیمال', 'dotkala' ), 'outline' => __( 'قاب‌دار', 'dotkala' ), 'editorial' => __( 'مد و پوشاک', 'dotkala' ), 'compact' => __( 'فشرده', 'dotkala' ), 'horizontal' => __( 'افقی با توضیح', 'dotkala' ) );
}
function dotkala_current_card_style() {
	$style = $GLOBALS['dotkala_card_style'] ?? dotkala_option( 'product_card_style' );
	return array_key_exists( $style, dotkala_card_style_choices() ) ? $style : 'marketplace';
}

/** Apply the theme filter URL to the native WooCommerce query on reload/no-JS visits. */
function dotkala_apply_native_shop_filters( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! function_exists( 'dotkala_shop_query_args' ) ) { return; }
	$request = new WP_REST_Request( 'GET' );
	foreach ( array( 'dk_categories', 'on_sale', 'in_stock', 'featured', 'attrs' ) as $key ) {
		if ( ! isset( $_GET[ $key ] ) ) { continue; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$value = wp_unslash( $_GET[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'attrs' === $key ) {
			$value = is_array( $value ) ? array_map( static function ( $v ) { return is_array( $v ) ? implode( ',', array_map( 'sanitize_title', array_filter( $v, 'is_scalar' ) ) ) : ( is_scalar( $v ) ? sanitize_text_field( $v ) : '' ); }, $value ) : array();
		} else { $value = is_array( $value ) ? implode( ',', dotkala_rest_parse_ids( $value ) ) : sanitize_text_field( $value ); }
		$request->set_param( $key, $value );
	}
	if ( ! $request->get_params() ) { return; }
	$request->set_param( 'search', $query->get( 's' ) );
	$args = dotkala_shop_query_args( $request );
	if ( is_wp_error( $args ) ) { return; }
	$tax = $query->get( 'tax_query' );
	$query->set( 'tax_query', $tax ? array( 'relation' => 'AND', $tax, $args['tax_query'] ) : $args['tax_query'] );
	$meta = $query->get( 'meta_query' );
	if ( $args['meta_query'] ) { $query->set( 'meta_query', $meta ? array( 'relation' => 'AND', $meta, $args['meta_query'] ) : $args['meta_query'] ); }
	if ( isset( $args['post__in'] ) ) {
		$existing = $query->get( 'post__in' );
		$query->set( 'post__in', $existing ? ( array_values( array_intersect( $existing, $args['post__in'] ) ) ?: array( 0 ) ) : $args['post__in'] );
	}
}
add_action( 'woocommerce_product_query', 'dotkala_apply_native_shop_filters', 20 );
function dotkala_loop_columns() {
	$columns = (int) dotkala_option( 'shop_columns' );

	return ( $columns >= 2 && $columns <= 6 ) ? $columns : 4;
}
add_filter( 'loop_shop_columns', 'dotkala_loop_columns' );

/**
 * Products per page.
 *
 * @return int
 */
function dotkala_products_per_page() {
	$per_page = (int) dotkala_option( 'shop_per_page' );

	return ( $per_page >= 4 && $per_page <= 48 ) ? $per_page : 12;
}
add_filter( 'loop_shop_per_page', 'dotkala_products_per_page' );

/**
 * Related product grid.
 *
 * @param array $args Query args.
 * @return array
 */
function dotkala_related_products_args( $args ) {
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;

	return $args;
}
add_filter( 'woocommerce_output_related_products_args', 'dotkala_related_products_args' );

/* -------------------------------------------------------------------------
 * Product cards
 * ---------------------------------------------------------------------- */

/**
 * Secondary gallery image used by the "swap" hover style.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function dotkala_hover_image_html( $product ) {
	if ( ! $product instanceof WC_Product || 'swap' !== dotkala_option( 'product_hover' ) ) {
		return '';
	}

	$gallery = $product->get_gallery_image_ids();
	if ( empty( $gallery ) ) {
		return '';
	}

	return wp_get_attachment_image(
		$gallery[0],
		'dotkala-card',
		false,
		array(
			'class' => 'dk-card__img dk-card__img--hover',
			'alt'   => '',
			'loading' => 'lazy',
		)
	);
}

/**
 * Sale/new/stock badges for a product.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function dotkala_product_badges( $product ) {
	if ( ! dotkala_option( 'show_badges' ) || ! $product instanceof WC_Product ) {
		return '';
	}

	$badges = array();

	if ( $product->is_on_sale() ) {
		$percent = 0;
		if ( $product->is_type( 'simple' ) || $product->is_type( 'variable' ) ) {
			$regular = (float) $product->get_regular_price();
			$sale    = (float) $product->get_sale_price();
			if ( $regular > 0 && $sale > 0 && $sale < $regular ) {
				$percent = (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
			}
		}
		$label = $percent > 0
			/* translators: %d: discount percentage. */
			? sprintf( __( '%d%%', 'dotkala' ), $percent )
			: __( 'Sale', 'dotkala' );

		$badges[] = array( 'sale', $label );
	}

	$new_days = (int) apply_filters( 'dotkala_new_product_days', 30 );
	if ( $new_days > 0 ) {
		$created = $product->get_date_created();
		if ( $created && ( time() - $created->getTimestamp() ) < ( $new_days * DAY_IN_SECONDS ) ) {
			$badges[] = array( 'new', __( 'New', 'dotkala' ) );
		}
	}

	if ( ! $product->is_in_stock() ) {
		$badges[] = array( 'out-of-stock', __( 'Out of stock', 'dotkala' ) );
	}

	if ( $product->is_featured() ) {
		$badges[] = array( 'featured', __( 'Featured', 'dotkala' ) );
	}

	$badges = apply_filters( 'dotkala_product_badges', $badges, $product );
	if ( empty( $badges ) ) {
		return '';
	}

	$html = '<div class="dk-badges">';
	foreach ( $badges as $badge ) {
		$html .= '<span class="dk-badge dk-badge--' . esc_attr( $badge[0] ) . '">' . esc_html( $badge[1] ) . '</span>';
	}
	$html .= '</div>';

	return $html;
}

/**
 * Sale countdown markup.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function dotkala_sale_countdown( $product ) {
	if ( ! $product instanceof WC_Product || ! $product->is_on_sale() ) {
		return '';
	}

	$end = $product->get_date_on_sale_to();
	if ( ! $end ) {
		return '';
	}

	$timestamp = $end->getTimestamp();
	if ( $timestamp <= time() ) {
		return '';
	}

	ob_start();
	?>
	<div class="dk-countdown" data-end="<?php echo esc_attr( gmdate( 'c', $timestamp ) ); ?>">
		<span class="dk-countdown__label"><?php echo dotkala_icon( 'clock' ); ?><?php esc_html_e( 'Sale ends in', 'dotkala' ); ?></span>
		<span class="dk-countdown__timer" aria-live="off">
			<span class="dk-countdown__part"><b data-unit="days">00</b><?php esc_html_e( 'd', 'dotkala' ); ?></span>
			<span class="dk-countdown__part"><b data-unit="hours">00</b><?php esc_html_e( 'h', 'dotkala' ); ?></span>
			<span class="dk-countdown__part"><b data-unit="minutes">00</b><?php esc_html_e( 'm', 'dotkala' ); ?></span>
			<span class="dk-countdown__part"><b data-unit="seconds">00</b><?php esc_html_e( 's', 'dotkala' ); ?></span>
		</span>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Wishlist toggle button.
 *
 * @param WC_Product|int $product Product or id.
 * @return string
 */
function dotkala_wishlist_button( $product ) {
	if ( ! dotkala_option( 'wishlist' ) ) {
		return '';
	}

	$product_id = $product instanceof WC_Product ? $product->get_id() : (int) $product;
	$active     = in_array( $product_id, dotkala_get_wishlist_ids(), true );

	return sprintf(
		'<button type="button" class="dk-action dk-wishlist%1$s" data-product-id="%2$d" aria-pressed="%3$s" aria-label="%4$s" title="%4$s">%5$s<span class="screen-reader-text">%4$s</span></button>',
		$active ? ' is-active' : '',
		$product_id,
		$active ? 'true' : 'false',
		esc_attr__( 'Add to wishlist', 'dotkala' ),
		dotkala_icon( 'heart' )
	);
}

/**
 * Compare toggle button.
 *
 * @param WC_Product|int $product Product or id.
 * @return string
 */
function dotkala_compare_button( $product ) {
	if ( ! dotkala_option( 'compare' ) ) {
		return '';
	}

	$product_id = $product instanceof WC_Product ? $product->get_id() : (int) $product;
	$active     = in_array( $product_id, dotkala_get_compare_ids(), true );

	return sprintf(
		'<button type="button" class="dk-action dk-compare%1$s" data-product-id="%2$d" aria-pressed="%3$s" aria-label="%4$s" title="%4$s">%5$s<span class="screen-reader-text">%4$s</span></button>',
		$active ? ' is-active' : '',
		$product_id,
		$active ? 'true' : 'false',
		esc_attr__( 'Add to compare', 'dotkala' ),
		dotkala_icon( 'compare' )
	);
}

/**
 * Quick view button.
 *
 * @param WC_Product|int $product Product or id.
 * @return string
 */
function dotkala_quick_view_button( $product ) {
	if ( ! dotkala_option( 'quick_view' ) ) {
		return '';
	}

	$product_id = $product instanceof WC_Product ? $product->get_id() : (int) $product;

	return sprintf(
		'<button type="button" class="dk-action dk-quick-view" data-product-id="%1$d" aria-label="%2$s" title="%2$s">%3$s<span class="screen-reader-text">%2$s</span></button>',
		$product_id,
		esc_attr__( 'Quick view', 'dotkala' ),
		dotkala_icon( 'eye' )
	);
}

/**
 * Render a products loop for a given WP_Query.
 *
 * @param WP_Query $query   Query.
 * @param int      $columns Columns.
 */
function dotkala_render_products_loop( $query, $columns = 0 ) {
	if ( ! $query instanceof WP_Query || ! $query->have_posts() ) {
		echo '<div class="dk-empty-state">';
		echo '<p>' . esc_html__( 'No products found. Try a different filter combination.', 'dotkala' ) . '</p>';
		echo '<a class="button" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Reset filters', 'dotkala' ) . '</a>';
		echo '</div>';
		return;
	}

	$columns = $columns ? (int) $columns : dotkala_loop_columns();
	$columns = ( $columns >= 2 && $columns <= 6 ) ? $columns : 4;

	wc_set_loop_prop( 'columns', $columns );
	wc_set_loop_prop( 'is_paginated', true );

	echo '<ul class="products dk-products columns-' . esc_attr( $columns ) . '">';

	while ( $query->have_posts() ) {
		$query->the_post();
		wc_get_template_part( 'content', 'product' );
	}

	echo '</ul>';

	wp_reset_postdata();
}

/**
 * Pagination markup with data-page attributes for AJAX filtering.
 *
 * @param int $max_pages Total pages.
 * @param int $current   Current page.
 * @param array $context Product taxonomy/search context for navigable links.
 * @return string
 */
function dotkala_shop_pagination_html( $max_pages, $current = 1, $context = array() ) {
	$max_pages = max( 1, (int) $max_pages );
	$current   = max( 1, (int) $current );

	if ( $max_pages < 2 ) {
		return '';
	}
	$context = $context ?: dotkala_product_archive_context();
	$base_url = wc_get_page_permalink( 'shop' );
	if ( ! empty( $context['taxonomy'] ) && ! empty( $context['term'] ) ) {
		$term_url = get_term_link( (int) $context['term'], $context['taxonomy'] );
		if ( ! is_wp_error( $term_url ) ) { $base_url = $term_url; }
	}
	if ( ! empty( $context['search'] ) ) { $base_url = add_query_arg( array( 'post_type' => 'product', 's' => $context['search'] ), $base_url ); }

	$links = paginate_links(
		array(
			'total'     => $max_pages,
			'current'   => $current,
			'type'      => 'array',
			'end_size'  => 1,
			'mid_size'  => 1,
			'prev_text' => dotkala_icon( 'chevron-left' ) . '<span class="screen-reader-text">' . esc_html__( 'Previous page', 'dotkala' ) . '</span>',
			'next_text' => dotkala_icon( 'chevron-right' ) . '<span class="screen-reader-text">' . esc_html__( 'Next page', 'dotkala' ) . '</span>',
			'base'      => add_query_arg( 'paged', '%#%', $base_url ),
			'format'    => '',
			'add_args'  => false,
		)
	);

	if ( empty( $links ) ) {
		return '';
	}

	$html = '<nav class="dk-shop-pagination" aria-label="' . esc_attr__( 'Shop pagination', 'dotkala' ) . '">';
	foreach ( $links as $link ) {
		$html .= '<span class="dk-page-item">' . $link . '</span>';
	}
	$html .= '</nav>';

	return $html;
}

/**
 * Render product cards for a list of ids (used by wishlist/compare endpoints).
 *
 * @param int[] $ids Product ids.
 * @return string
 */
function dotkala_get_products_html( $ids ) {
	$ids = array_values( array_filter( array_map( 'absint', (array) $ids ) ) );
	$ids = array_slice( $ids, 0, 24 );

	if ( empty( $ids ) ) {
		return '';
	}

	ob_start();
	echo '<ul class="products dk-products columns-' . esc_attr( dotkala_loop_columns() ) . '">';

	foreach ( $ids as $id ) {
		$post = get_post( $id );
		if ( ! $post || 'product' !== $post->post_type || 'publish' !== $post->post_status ) {
			continue;
		}

		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $post );
		wc_setup_product_data( $post );
		wc_get_template_part( 'content', 'product' );
	}

	echo '</ul>';
	unset( $GLOBALS['product'] );
	wp_reset_postdata();

	return ob_get_clean();
}

/* -------------------------------------------------------------------------
 * Single product
 * ---------------------------------------------------------------------- */

/**
 * Countdown under the price.
 */
function dotkala_single_countdown() {
	global $product;

	if ( $product instanceof WC_Product ) {
		echo dotkala_sale_countdown( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
	}
}
add_action( 'woocommerce_single_product_summary', 'dotkala_single_countdown', 11 );

/**
 * Service badges under the add-to-cart form.
 */
function dotkala_trust_badges() {
	$defaults = array();
	foreach ( array( 'service_shipping' => 'truck', 'service_returns' => 'refresh', 'service_checkout' => 'shield' ) as $key => $icon ) {
		$message = trim( (string) dotkala_option( $key ) );
		if ( '' !== $message ) {
			$defaults[] = array( $icon, $message );
		}
	}
	$items = apply_filters(
		'dotkala_trust_badges',
		$defaults
	);

	if ( empty( $items ) ) {
		return;
	}

	echo '<ul class="dk-trust">';
	foreach ( $items as $item ) {
		echo '<li class="dk-trust__item">' . dotkala_icon( $item[0] ) . '<span>' . esc_html( $item[1] ) . '</span></li>';
	}
	echo '</ul>';
}
add_action( 'woocommerce_single_product_summary', 'dotkala_trust_badges', 45 );

/**
 * Sticky add-to-cart bar markup, printed by content-single-product.php.
 *
 * @param WC_Product $product Product.
 */
function dotkala_sticky_atc_bar( $product ) {
	if ( ! dotkala_option( 'sticky_add_to_cart' ) || ! $product instanceof WC_Product ) {
		return;
	}

	$purchasable = $product->is_purchasable() && $product->is_in_stock();
	?>
	<div class="dk-sticky-atc" data-dk-sticky-atc hidden>
		<div class="container dk-sticky-atc__inner">
			<div class="dk-sticky-atc__product">
				<?php echo wp_kses_post( $product->get_image( 'thumbnail' ) ); ?>
				<div class="dk-sticky-atc__text">
					<span class="dk-sticky-atc__title"><?php echo esc_html( $product->get_name() ); ?></span>
					<span class="dk-sticky-atc__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
				</div>
			</div>
			<div class="dk-sticky-atc__actions">
				<?php if ( $purchasable && $product->is_type( 'simple' ) ) : ?>
					<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"
						class="button add_to_cart_button ajax_add_to_cart product_type_simple"
						data-product_id="<?php echo esc_attr( $product->get_id() ); ?>"
						data-quantity="1"
						rel="nofollow"><?php echo esc_html__( 'Add to cart', 'dotkala' ); ?></a>
				<?php else : ?>
					<a class="button" href="#dk-product-form"><?php echo esc_html__( 'Choose options', 'dotkala' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Variation swatches
 * ---------------------------------------------------------------------- */

/**
 * Add a color field to product attribute term screens.
 */
function dotkala_register_attribute_fields() {
	foreach ( wc_get_attribute_taxonomies() as $attribute ) {
		$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );

		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}

		add_action( $taxonomy . '_add_form_fields', 'dotkala_attribute_add_fields' );
		add_action( $taxonomy . '_edit_form_fields', 'dotkala_attribute_edit_fields', 10, 1 );
		add_action( 'created_' . $taxonomy, 'dotkala_attribute_save_color' );
		add_action( 'edited_' . $taxonomy, 'dotkala_attribute_save_color' );
	}
}
add_action( 'init', 'dotkala_register_attribute_fields', 20 );

/**
 * New-term color fields.
 */
function dotkala_attribute_add_fields() {
	wp_nonce_field( 'dotkala_attribute_color', 'dotkala_attribute_color_nonce' );
	?>
	<div class="form-field">
		<label for="dk_color"><?php esc_html_e( 'Swatch color', 'dotkala' ); ?></label>
		<input type="color" name="dk_color" id="dk_color" value="#cccccc">
		<p class="description"><?php esc_html_e( 'Used by variation swatches on the product page.', 'dotkala' ); ?></p>
	</div>
	<div class="form-field">
		<label for="dk_image"><?php esc_html_e( 'Swatch image URL', 'dotkala' ); ?></label>
		<input type="url" name="dk_image" id="dk_image" value="">
		<p class="description"><?php esc_html_e( 'Optional. Overrides the color with a texture image.', 'dotkala' ); ?></p>
	</div>
	<?php
}

/**
 * Edit-term color fields.
 *
 * @param WP_Term $term Term being edited.
 */
function dotkala_attribute_edit_fields( $term ) {
	$color = get_term_meta( $term->term_id, 'dk_color', true );
	$image = get_term_meta( $term->term_id, 'dk_image', true );
	wp_nonce_field( 'dotkala_attribute_color', 'dotkala_attribute_color_nonce' );
	?>
	<tr class="form-field">
		<th scope="row"><label for="dk_color"><?php esc_html_e( 'Swatch color', 'dotkala' ); ?></label></th>
		<td><input type="color" name="dk_color" id="dk_color" value="<?php echo esc_attr( $color ? $color : '#cccccc' ); ?>"></td>
	</tr>
	<tr class="form-field">
		<th scope="row"><label for="dk_image"><?php esc_html_e( 'Swatch image URL', 'dotkala' ); ?></label></th>
		<td><input type="url" name="dk_image" id="dk_image" value="<?php echo esc_url( $image ); ?>"></td>
	</tr>
	<?php
}

/**
 * Persist swatch meta.
 *
 * @param int $term_id Term id.
 */
function dotkala_attribute_save_color( $term_id ) {
	if ( ! isset( $_POST['dotkala_attribute_color_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dotkala_attribute_color_nonce'] ) ), 'dotkala_attribute_color' ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_term', $term_id ) ) {
		return;
	}

	if ( isset( $_POST['dk_color'] ) ) {
		$color = sanitize_hex_color( wp_unslash( $_POST['dk_color'] ) );
		if ( $color ) {
			update_term_meta( $term_id, 'dk_color', $color );
		} else {
			delete_term_meta( $term_id, 'dk_color' );
		}
	}

	if ( isset( $_POST['dk_image'] ) ) {
		$image = esc_url_raw( wp_unslash( $_POST['dk_image'] ) );
		if ( $image ) {
			update_term_meta( $term_id, 'dk_image', $image );
		} else {
			delete_term_meta( $term_id, 'dk_image' );
		}
	}
}

/**
 * Replace variation dropdowns that have swatch data with a swatch list + select.
 *
 * @param string $html Dropdown html.
 * @param array  $args Dropdown args.
 * @return string
 */
function dotkala_swatch_dropdown_html( $html, $args ) {
	if ( empty( $args['product'] ) || empty( $args['attribute'] ) || ! taxonomy_exists( $args['attribute'] ) ) {
		return $html;
	}

	$terms = wc_get_product_terms(
		$args['product']->get_id(),
		$args['attribute'],
		array( 'fields' => 'all' )
	);

	if ( empty( $terms ) ) {
		return $html;
	}

	$buttons = '';
	foreach ( $terms as $term ) {
		$color = get_term_meta( $term->term_id, 'dk_color', true );
		$image = get_term_meta( $term->term_id, 'dk_image', true );

		if ( ! $color && ! $image ) {
			continue;
		}

		$style = '';
		if ( $image ) {
			$style = 'background-image:url(' . esc_url( $image ) . ')';
		} elseif ( $color ) {
			$style = 'background-color:' . esc_attr( $color );
		}

		$buttons .= sprintf(
			'<button type="button" class="dk-swatch" data-value="%1$s" style="%2$s" aria-label="%3$s" title="%3$s"><span class="screen-reader-text">%3$s</span></button>',
			esc_attr( $term->slug ),
			esc_attr( $style ),
			esc_attr( $term->name )
		);
	}

	if ( '' === $buttons ) {
		return $html;
	}

	$select_id = ! empty( $args['id'] ) ? $args['id'] : 'dk-attribute-' . sanitize_title( $args['attribute'] );

	return sprintf(
		'<div class="dk-swatches" data-swatch-target="#%1$s"><div class="dk-swatches__list" role="group" aria-label="%2$s">%3$s</div>%4$s</div>',
		esc_attr( $select_id ),
		esc_attr( wc_attribute_label( $args['attribute'] ) ),
		$buttons,
		$html
	);
}
add_filter( 'woocommerce_dropdown_variation_attribute_options_html', 'dotkala_swatch_dropdown_html', 20, 2 );

/* -------------------------------------------------------------------------
 * Cart fragments and drawer
 * ---------------------------------------------------------------------- */

/**
 * Refresh cart fragments for the custom drawer.
 *
 * @param array $fragments Fragments.
 * @return array
 */
function dotkala_cart_fragments( $fragments ) {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return $fragments;
	}

	$count = WC()->cart->get_cart_contents_count();

	$fragments['.dk-cart-count'] = '<span class="dk-cart-count" data-count="' . esc_attr( $count ) . '">' . esc_html( $count ) . '</span>';

	ob_start();
	woocommerce_mini_cart();
	$fragments['div.dk-mini-cart-inner'] = '<div class="dk-mini-cart-inner">' . ob_get_clean() . '</div>';

	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'dotkala_cart_fragments' );

/**
 * Open the drawer after an AJAX add to cart.
 *
 * @param array $settings WooCommerce JS settings.
 * @return array
 */
function dotkala_woocommerce_params( $settings ) {
	if ( ! is_array( $settings ) ) {
		return $settings;
	}

	$settings['dk_open_drawer'] = 'yes';

	return $settings;
}
add_filter( 'woocommerce_get_script_data', 'dotkala_woocommerce_params' );
