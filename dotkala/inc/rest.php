<?php
/**
 * REST API endpoints consumed by the theme's JavaScript.
 *
 * Namespace: dotkala/v1
 *
 * @package Dotkala
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validate the wp_rest nonce sent in the X-WP-Nonce header.
 *
 * @param WP_REST_Request $request Request.
 * @return bool|WP_Error
 */
function dotkala_rest_nonce_check( $request ) {
	$nonce = $request->get_header( 'X-WP-Nonce' );

	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
		return new WP_Error( 'dotkala_invalid_nonce', __( 'The request could not be verified. Reload the page and try again.', 'dotkala' ), array( 'status' => 403 ) );
	}

	return true;
}

/**
 * Parse a comma separated list of ids.
 *
 * @param string $value Raw value.
 * @param int    $limit Maximum ids.
 * @return int[]
 */
function dotkala_rest_parse_ids( $value, $limit = 50 ) {
	$values = is_array( $value ) ? $value : explode( ',', is_scalar( $value ) ? (string) $value : '' );
	$ids = array_filter( array_map( 'absint', array_filter( $values, 'is_scalar' ) ) );

	return array_slice( array_values( array_unique( $ids ) ), 0, $limit );
}

/**
 * Guard for REST endpoints that depend on WooCommerce.
 *
 * @return true|WP_Error
 */
function dotkala_rest_require_woocommerce() {
	if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
		return new WP_Error(
			'dotkala_woocommerce_inactive',
			__( 'WooCommerce is not active.', 'dotkala' ),
			array( 'status' => 503 )
		);
	}

	return true;
}

/**
 * Build the product query used by the shop grid and AJAX filters.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_Query|WP_Error
 */
function dotkala_shop_query_args( $request ) {
	$woocommerce = dotkala_rest_require_woocommerce();
	if ( is_wp_error( $woocommerce ) ) {
		return $woocommerce;
	}

	$page     = max( 1, (int) $request->get_param( 'page' ) );
	$per_page = (int) $request->get_param( 'per_page' );
	$per_page = $per_page > 0 ? min( 48, $per_page ) : dotkala_products_per_page();

	$tax_query  = array();
	$meta_query = array();
	$on_sale    = array();

	$visibility = wc_get_product_visibility_term_ids();
	$search = sanitize_text_field( (string) $request->get_param( 'search' ) );
	$visibility_key = $search ? 'exclude-from-search' : 'exclude-from-catalog';
	if ( ! empty( $visibility[ $visibility_key ] ) ) {
		$tax_query[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_taxonomy_id',
			'terms'    => array( $visibility[ $visibility_key ] ),
			'operator' => 'NOT IN',
		);
	}
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) && ! empty( $visibility['outofstock'] ) ) {
		$tax_query[] = array( 'taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => array( $visibility['outofstock'] ), 'operator' => 'NOT IN' );
	}
	$context_taxonomy = sanitize_key( (string) $request->get_param( 'context_taxonomy' ) );
	$context_term = absint( $request->get_param( 'context_term' ) );
	if ( $context_taxonomy || $context_term ) {
		$taxonomy = get_taxonomy( $context_taxonomy );
		if ( ! $taxonomy || ! is_object_in_taxonomy( 'product', $context_taxonomy ) || ( ! $taxonomy->public && 0 !== strpos( $context_taxonomy, 'pa_' ) ) || in_array( $context_taxonomy, array( 'product_visibility', 'product_type' ), true ) || ! $context_term || ! term_exists( $context_term, $context_taxonomy ) ) {
			return new WP_Error( 'dotkala_invalid_archive_context', __( 'Invalid product archive context.', 'dotkala' ), array( 'status' => 400 ) );
		}
		$tax_query[] = array( 'taxonomy' => $context_taxonomy, 'field' => 'term_id', 'terms' => array( $context_term ), 'include_children' => true );
	}

	$categories = dotkala_rest_parse_ids( $request->get_param( 'dk_categories' ) ?? $request->get_param( 'categories' ) );
	if ( $categories ) {
		$tax_query[] = array(
			'taxonomy'         => 'product_cat',
			'field'            => 'term_id',
			'terms'            => $categories,
			'include_children' => true,
		);
	}

	$tags = dotkala_rest_parse_ids( $request->get_param( 'tags' ) );
	if ( $tags ) {
		$tax_query[] = array(
			'taxonomy' => 'product_tag',
			'field'    => 'term_id',
			'terms'    => $tags,
		);
	}

	$attributes = $request->get_param( 'attrs' );
	if ( is_array( $attributes ) ) {
		foreach ( $attributes as $taxonomy => $slugs ) {
			$taxonomy = sanitize_key( $taxonomy );
			if ( 0 !== strpos( $taxonomy, 'pa_' ) || ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}
			$slug_values = is_array( $slugs ) ? $slugs : explode( ',', is_scalar( $slugs ) ? (string) $slugs : '' );
			$slug_list = array_filter( array_map( 'sanitize_title', array_filter( $slug_values, 'is_scalar' ) ) );
			if ( $slug_list ) {
				$tax_query[] = array(
					'taxonomy' => $taxonomy,
					'field'    => 'slug',
					'terms'    => $slug_list,
					'operator' => 'IN',
				);
			}
		}
	}

	$min_price = $request->get_param( 'min_price' );
	$max_price = $request->get_param( 'max_price' );

	if ( '' !== (string) $min_price ) {
		$meta_query[] = array(
			'key'     => '_price',
			'value'   => (float) $min_price,
			'compare' => '>=',
			'type'    => 'NUMERIC',
		);
	}

	if ( '' !== (string) $max_price ) {
		$meta_query[] = array(
			'key'     => '_price',
			'value'   => (float) $max_price,
			'compare' => '<=',
			'type'    => 'NUMERIC',
		);
	}

	if ( '1' === (string) $request->get_param( 'on_sale' ) ) {
		$on_sale = wc_get_product_ids_on_sale();
		if ( empty( $on_sale ) ) {
			$on_sale = array( 0 );
		}
	}

	if ( '1' === (string) $request->get_param( 'in_stock' ) ) {
		$meta_query[] = array(
			'key'   => '_stock_status',
			'value' => 'instock',
		);
	}

	if ( '1' === (string) $request->get_param( 'featured' ) && ! empty( $visibility['featured'] ) ) {
		$tax_query[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_taxonomy_id',
			'terms'    => array( $visibility['featured'] ),
		);
	}

	$args = array(
		'post_type'           => 'product',
		'post_status'         => 'publish',
		'paged'               => $page,
		'posts_per_page'      => $per_page,
		'ignore_sticky_posts' => true,
		'tax_query'           => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		'meta_query'          => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	);

	if ( $search ) {
		$args['s'] = $search;
	}

	if ( ! empty( $on_sale ) ) {
		$args['post__in'] = $on_sale;
	}

	switch ( (string) $request->get_param( 'orderby' ) ) {
		case 'price':
			$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'ASC';
			break;
		case 'price-desc':
			$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'DESC';
			break;
		case 'popularity':
			$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'DESC';
			break;
		case 'rating':
			$args['meta_key'] = '_wc_average_rating'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'DESC';
			break;
		case 'date':
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
			break;
		case 'title':
			$args['orderby'] = 'title';
			$args['order']   = 'ASC';
			break;
		default:
			$args['orderby'] = 'menu_order title';
			$args['order']   = 'ASC';
	}

	return $args;
}

function dotkala_rest_shop_query( $request ) {
	$args = dotkala_shop_query_args( $request );
	return is_wp_error( $args ) ? $args : new WP_Query( $args );
}

/* -------------------------------------------------------------------------
 * Routes
 * ---------------------------------------------------------------------- */

/**
 * Register routes.
 */
function dotkala_register_rest_routes() {
	$namespace = 'dotkala/v1';

	register_rest_route(
		$namespace,
		'/shop',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'dotkala_rest_shop',
			'permission_callback' => '__return_true',
			'args'                => array(
				'page'      => array( 'sanitize_callback' => 'absint' ),
				'context_taxonomy' => array( 'sanitize_callback' => 'sanitize_key' ),
				'context_term' => array( 'sanitize_callback' => 'absint' ),
				'per_page'  => array( 'sanitize_callback' => 'absint' ),
				'orderby'   => array( 'sanitize_callback' => 'sanitize_text_field' ),
				'categories' => array( 'sanitize_callback' => 'sanitize_text_field' ),
				'dk_categories' => array( 'sanitize_callback' => 'sanitize_text_field' ),
				'tags'      => array( 'sanitize_callback' => 'sanitize_text_field' ),
				'min_price' => array( 'sanitize_callback' => 'sanitize_text_field' ),
				'max_price' => array( 'sanitize_callback' => 'sanitize_text_field' ),
				'on_sale'   => array( 'sanitize_callback' => 'sanitize_text_field' ),
				'in_stock'  => array( 'sanitize_callback' => 'sanitize_text_field' ),
				'featured'  => array( 'sanitize_callback' => 'sanitize_text_field' ),
				'search'    => array( 'sanitize_callback' => 'sanitize_text_field' ),
			),
		)
	);

	register_rest_route(
		$namespace,
		'/products',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'dotkala_rest_products',
			'permission_callback' => '__return_true',
			'args'                => array(
				'ids' => array( 'sanitize_callback' => 'sanitize_text_field' ),
			),
		)
	);

	register_rest_route(
		$namespace,
		'/products/(?P<id>\d+)/quick-view',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'dotkala_rest_quick_view',
			'permission_callback' => '__return_true',
			'args'                => array(
				'id' => array( 'sanitize_callback' => 'absint' ),
			),
		)
	);

	register_rest_route(
		$namespace,
		'/search',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'dotkala_rest_search',
			'permission_callback' => '__return_true',
			'args'                => array(
				'q' => array( 'sanitize_callback' => 'sanitize_text_field' ),
			),
		)
	);

	register_rest_route(
		$namespace,
		'/compare',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'dotkala_rest_compare',
			'permission_callback' => '__return_true',
			'args'                => array(
				'ids' => array( 'sanitize_callback' => 'sanitize_text_field' ),
			),
		)
	);

	register_rest_route(
		$namespace,
		'/wishlist',
		array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'dotkala_rest_wishlist_get',
				'permission_callback' => '__return_true',
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'dotkala_rest_wishlist_save',
				'permission_callback' => 'dotkala_rest_nonce_check',
				'args'                => array(
					'ids' => array( 'required' => true ),
				),
			),
		)
	);

	register_rest_route(
		$namespace,
		'/newsletter',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'dotkala_rest_newsletter',
			'permission_callback' => 'dotkala_rest_nonce_check',
			'args'                => array(
				'email' => array( 'required' => true, 'sanitize_callback' => 'sanitize_email' ),
			),
		)
	);
}
add_action( 'rest_api_init', 'dotkala_register_rest_routes' );

/**
 * GET /shop — filtered product grid plus pagination and totals.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function dotkala_rest_shop( WP_REST_Request $request ) {
	$woocommerce = dotkala_rest_require_woocommerce();
	if ( is_wp_error( $woocommerce ) ) {
		return $woocommerce;
	}

	$query = dotkala_rest_shop_query( $request );
	if ( is_wp_error( $query ) ) {
		return $query;
	}

	$previous_query = $GLOBALS['wp_query'] ?? null;
	$previous_post = $GLOBALS['post'] ?? null;
	$previous_product = $GLOBALS['product'] ?? null;
	$GLOBALS['wp_query'] = $query;
	ob_start();
	try {
		// Product visibility uses is_search(); REST rendering needs this query's context.
		dotkala_render_products_loop( $query, dotkala_loop_columns() );
	} finally {
		$html = ob_get_clean();
		$GLOBALS['wp_query'] = $previous_query;
		if ( $previous_post instanceof WP_Post ) { $GLOBALS['post'] = $previous_post; setup_postdata( $previous_post ); } else { unset( $GLOBALS['post'] ); }
		if ( null !== $previous_product ) { $GLOBALS['product'] = $previous_product; } else { unset( $GLOBALS['product'] ); }
	}

	$pagination = dotkala_shop_pagination_html( (int) $query->max_num_pages, max( 1, (int) $request->get_param( 'page' ) ), array( 'taxonomy' => sanitize_key( (string) $request->get_param( 'context_taxonomy' ) ), 'term' => absint( $request->get_param( 'context_term' ) ), 'search' => sanitize_text_field( (string) $request->get_param( 'search' ) ) ) );

	return new WP_REST_Response(
		array(
			'html'       => $html,
			'pagination' => $pagination,
			'found'      => (int) $query->found_posts,
			'page'       => max( 1, (int) $request->get_param( 'page' ) ),
			'max_pages'  => (int) $query->max_num_pages,
		),
		200
	);
}

/**
 * GET /products?ids=1,2 — render cards for known ids.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function dotkala_rest_products( WP_REST_Request $request ) {
	$woocommerce = dotkala_rest_require_woocommerce();
	if ( is_wp_error( $woocommerce ) ) {
		return $woocommerce;
	}

	$ids = dotkala_rest_parse_ids( $request->get_param( 'ids' ), 24 );

	return new WP_REST_Response(
		array(
			'ids'  => $ids,
			'html' => $ids ? dotkala_get_products_html( $ids ) : '',
		),
		200
	);
}

/**
 * GET /products/{id}/quick-view
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function dotkala_rest_quick_view( WP_REST_Request $request ) {
	$woocommerce = dotkala_rest_require_woocommerce();
	if ( is_wp_error( $woocommerce ) ) {
		return $woocommerce;
	}

	$product = wc_get_product( (int) $request['id'] );

	if ( ! $product || 'publish' !== $product->get_status() ) {
		return new WP_Error( 'dotkala_not_found', __( 'Product not found.', 'dotkala' ), array( 'status' => 404 ) );
	}

	$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	setup_postdata( get_post( $product->get_id() ) );

	ob_start();
	include DOTKALA_DIR . '/template-parts/product/quick-view.php';
	$html = ob_get_clean();

	wp_reset_postdata();

	return new WP_REST_Response(
		array(
			'id'    => $product->get_id(),
			'name'  => $product->get_name(),
			'html'  => $html,
			'url'   => get_permalink( $product->get_id() ),
		),
		200
	);
}

/**
 * GET /search?q=term — live search results.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function dotkala_rest_search( WP_REST_Request $request ) {
	$term = trim( (string) $request->get_param( 'q' ) );
	$length = function_exists( 'mb_strlen' ) ? mb_strlen( $term ) : strlen( $term );

	if ( $length < 2 ) {
		return new WP_REST_Response(
			array(
				'html'  => '',
				'count' => 0,
			),
			200
		);
	}

	$products = new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			's'              => $term,
			'posts_per_page' => 6,
			'no_found_rows'  => true,
		)
	);

	$posts = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			's'              => $term,
			'posts_per_page' => 3,
			'no_found_rows'  => true,
		)
	);

	ob_start();

	if ( $products->have_posts() || $posts->have_posts() ) {
		if ( $products->have_posts() ) {
			echo '<div class="dk-search-results__group"><h3>' . esc_html__( 'Products', 'dotkala' ) . '</h3><ul class="dk-search-results__list">';
			while ( $products->have_posts() ) {
				$products->the_post();
				$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_the_ID() ) : null;
				echo '<li><a href="' . esc_url( get_permalink() ) . '">';
				echo wp_kses_post( get_the_post_thumbnail( get_the_ID(), 'thumbnail' ) );
				echo '<span class="dk-search-results__text"><span class="dk-search-results__title">' . esc_html( get_the_title() ) . '</span>';
				echo '<span class="dk-search-results__price">' . wp_kses_post( $product ? $product->get_price_html() : '' ) . '</span></span>';
				echo '</a></li>';
			}
			echo '</ul></div>';
		}

		if ( $posts->have_posts() ) {
			echo '<div class="dk-search-results__group"><h3>' . esc_html__( 'Articles', 'dotkala' ) . '</h3><ul class="dk-search-results__list">';
			while ( $posts->have_posts() ) {
				$posts->the_post();
				echo '<li><a href="' . esc_url( get_permalink() ) . '"><span class="dk-search-results__text"><span class="dk-search-results__title">' . esc_html( get_the_title() ) . '</span></span></a></li>';
			}
			echo '</ul></div>';
		}
	} else {
		echo '<p class="dk-search-results__empty">' . esc_html__( 'No matches found.', 'dotkala' ) . '</p>';
	}

	$html  = ob_get_clean();
	$count = $products->post_count + $posts->post_count;

	wp_reset_postdata();

	return new WP_REST_Response(
		array(
			'html'  => $html,
			'count' => $count,
		),
		200
	);
}

/**
 * GET /compare?ids=1,2 — comparison table.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function dotkala_rest_compare( WP_REST_Request $request ) {
	$woocommerce = dotkala_rest_require_woocommerce();
	if ( is_wp_error( $woocommerce ) ) {
		return $woocommerce;
	}

	$ids      = dotkala_rest_parse_ids( $request->get_param( 'ids' ), 4 );
	$products = array();

	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( $product && 'publish' === $product->get_status() ) {
			$products[ $id ] = $product;
		}
	}

	if ( empty( $products ) ) {
		return new WP_REST_Response(
			array(
				'html'  => '<p class="dk-empty-state">' . esc_html__( 'Add products to compare them side by side.', 'dotkala' ) . '</p>',
				'count' => 0,
			),
			200
		);
	}

	$attributes = array();
	foreach ( $products as $product ) {
		foreach ( $product->get_attributes() as $attribute ) {
			$label = wc_attribute_label( $attribute->get_name() );
			if ( ! isset( $attributes[ $label ] ) ) {
				$attributes[ $label ] = array();
			}
		}
	}

	ob_start();
	?>
	<div class="dk-compare">
		<table class="dk-compare__table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Product', 'dotkala' ); ?></th>
					<?php foreach ( $products as $product ) : ?>
						<th scope="col" class="dk-compare__product">
							<a class="dk-compare__image" href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>"><?php echo wp_kses_post( $product->get_image( 'dotkala-card' ) ); ?></a>
							<a class="dk-compare__name" href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
							<button type="button" class="dk-compare__remove" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"><?php echo dotkala_icon( 'trash' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Remove from compare', 'dotkala' ); ?></span></button>
						</th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Price', 'dotkala' ); ?></th>
					<?php foreach ( $products as $product ) : ?>
						<td><?php echo wp_kses_post( $product->get_price_html() ); ?></td>
					<?php endforeach; ?>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Rating', 'dotkala' ); ?></th>
					<?php foreach ( $products as $product ) : ?>
						<td>
							<?php
							$rating = (float) $product->get_average_rating();
							echo wp_kses_post( wc_get_rating_html( $rating, (int) $product->get_review_count() ) );
							?>
							<span class="dk-compare__rating-value"><?php echo esc_html( number_format_i18n( $rating, 1 ) ); ?></span>
						</td>
					<?php endforeach; ?>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Availability', 'dotkala' ); ?></th>
					<?php foreach ( $products as $product ) : ?>
						<td><?php echo $product->is_in_stock() ? esc_html__( 'In stock', 'dotkala' ) : esc_html__( 'Out of stock', 'dotkala' ); ?></td>
					<?php endforeach; ?>
				</tr>
				<?php foreach ( $attributes as $label => $unused ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $label ); ?></th>
						<?php foreach ( $products as $product ) : ?>
							<td><?php echo esc_html( dotkala_compare_attribute_value( $product, $label ) ); ?></td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Add to cart', 'dotkala' ); ?></th>
					<?php foreach ( $products as $product ) : ?>
						<td><a class="button" href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" data-product_id="<?php echo esc_attr( $product->get_id() ); ?>"><?php echo esc_html( $product->add_to_cart_text() ); ?></a></td>
					<?php endforeach; ?>
				</tr>
			</tbody>
		</table>
	</div>
	<?php

	return new WP_REST_Response(
		array(
			'html'  => ob_get_clean(),
			'count' => count( $products ),
		),
		200
	);
}

/**
 * Attribute value for the compare table.
 *
 * @param WC_Product $product Product.
 * @param string     $label   Attribute label.
 * @return string
 */
function dotkala_compare_attribute_value( $product, $label ) {
	foreach ( $product->get_attributes() as $attribute ) {
		if ( wc_attribute_label( $attribute->get_name() ) !== $label ) {
			continue;
		}

		if ( $attribute->is_taxonomy() ) {
			$terms = wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) );

			return implode( ', ', $terms );
		}

		return implode( ', ', $attribute->get_options() );
	}

	return '—';
}

/**
 * GET /wishlist — stored ids for the current user.
 *
 * @return WP_REST_Response
 */
function dotkala_rest_wishlist_get() {
	$ids = is_user_logged_in()
		? (array) get_user_meta( get_current_user_id(), '_dotkala_wishlist', true )
		: dotkala_get_wishlist_ids();

	$ids = array_slice( array_values( array_filter( array_map( 'absint', $ids ) ) ), 0, 100 );

	return new WP_REST_Response( array( 'ids' => $ids ), 200 );
}

/**
 * POST /wishlist — persist the wishlist for a signed-in shopper.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function dotkala_rest_wishlist_save( WP_REST_Request $request ) {
	if ( ! is_user_logged_in() ) {
		return new WP_Error( 'dotkala_not_logged_in', __( 'Sign in to save your wishlist.', 'dotkala' ), array( 'status' => 401 ) );
	}

	$raw = $request->get_param( 'ids' );
	$ids = is_array( $raw ) ? $raw : explode( ',', (string) $raw );
	$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ), 0, 100 );

	update_user_meta( get_current_user_id(), '_dotkala_wishlist', $ids );

	return new WP_REST_Response( array( 'ids' => $ids ), 200 );
}

/**
 * POST /newsletter — subscribe an email address.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function dotkala_rest_newsletter( WP_REST_Request $request ) {
	$email = sanitize_email( (string) $request->get_param( 'email' ) );

	if ( ! is_email( $email ) ) {
		return new WP_Error( 'dotkala_invalid_email', __( 'Please enter a valid email address.', 'dotkala' ), array( 'status' => 422 ) );
	}

	$ip_hash = md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown' );
	$key     = 'dotkala_nl_' . $ip_hash;
	$hits    = (int) get_transient( $key );

	if ( $hits >= 5 ) {
		return new WP_Error( 'dotkala_rate_limited', __( 'Too many attempts. Please try again later.', 'dotkala' ), array( 'status' => 429 ) );
	}

	set_transient( $key, $hits + 1, 10 * MINUTE_IN_SECONDS );

	$subscribers = get_option( 'dotkala_subscribers', array() );
	if ( ! is_array( $subscribers ) ) {
		$subscribers = array();
	}

	if ( ! isset( $subscribers[ $email ] ) && count( $subscribers ) < 5000 ) {
		$subscribers[ $email ] = time();
		update_option( 'dotkala_subscribers', $subscribers, false );
	}

	/**
	 * Fires after a successful newsletter signup.
	 *
	 * @param string $email Subscriber email.
	 */
	do_action( 'dotkala_newsletter_subscribed', $email );

	return new WP_REST_Response(
		array(
			'subscribed' => true,
			'message'    => __( 'Thanks, you are subscribed.', 'dotkala' ),
		),
		200
	);
}
