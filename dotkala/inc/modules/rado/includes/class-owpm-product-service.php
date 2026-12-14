<?php
/**
 * سرویس خواندن و بروزرسانی محصولات ووکامرس.
 *
 * @package Rado_Product_Manager
 */

defined( 'ABSPATH' ) || exit;

final class OWPM_Product_Service {
	/**
	 * دریافت محصولات مادر برای جدول مدیریت.
	 *
	 * @param array $filters فیلترها.
	 * @return array
	 */
	public static function query_products( $filters ) {
		$page     = max( 1, absint( $filters['page'] ?? 1 ) );
		$per_page = min( 100, max( 10, absint( $filters['per_page'] ?? 25 ) ) );
		$args     = self::build_query_args(
			$filters,
			array(
				'limit'    => $per_page,
				'page'     => $page,
				'paginate' => true,
				'orderby'  => 'ID',
				'order'    => 'DESC',
				'return'   => 'objects',
			)
		);

		$query = self::run_product_query( $args, sanitize_key( $filters['price_status'] ?? '' ) );
		if ( ! is_object( $query ) || ! isset( $query->products ) ) {
			return array( 'rows' => array(), 'total' => 0, 'pages' => 0, 'page' => 1, 'per_page' => $per_page );
		}

		$rows         = array();
		$variable_ids = array();
		foreach ( $query->products as $product ) {
			if ( $product->is_type( 'variable' ) ) {
				$variable_ids[] = $product->get_id();
			}
		}
		$variation_counts = self::variation_counts( $variable_ids );
		foreach ( $query->products as $product ) {
			$count  = $product->is_type( 'variable' ) ? absint( $variation_counts[ $product->get_id() ] ?? 0 ) : 0;
			$rows[] = self::serialize_product( $product, $count );
		}

		return array(
			'rows'     => $rows,
			'total'    => (int) $query->total,
			'pages'    => (int) $query->max_num_pages,
			'page'     => $page,
			'per_page' => $per_page,
		);
	}

	/**
	 * ساخت واحد آرگومان‌های فیلتر؛ جدول محصولات و Bulk Price دقیقاً از همین منطق
	 * استفاده می‌کنند تا اختلاف نتیجه بین نمایش، Dry Run و Apply ایجاد نشود.
	 *
	 * @param array $filters فیلترها.
	 * @param array $overrides مقادیر اجرایی query.
	 * @return array
	 */
	private static function build_query_args( $filters, $overrides = array() ) {
		$search   = sanitize_text_field( wp_unslash( $filters['search'] ?? '' ) );
		$type     = sanitize_key( $filters['type'] ?? '' );
		$status   = sanitize_key( $filters['status'] ?? '' );
		$stock    = sanitize_key( $filters['stock_status'] ?? '' );
		$category = absint( $filters['category'] ?? 0 );

		$args = array(
			'status' => in_array( $status, array( 'publish', 'draft', 'pending', 'private' ), true ) ? $status : array( 'publish', 'draft', 'pending', 'private' ),
			'type'   => in_array( $type, array( 'simple', 'variable' ), true ) ? $type : array( 'simple', 'variable' ),
		);

		if ( $category ) {
			$slugs = self::category_slugs( $category );
			// WooCommerce category query رسماً slug می‌پذیرد؛ استفاده از product_category_id
			// در نسخه‌های قبل باعث می‌شد فیلتر روی بعضی فروشگاه‌ها نادیده گرفته شود.
			$args['category'] = $slugs ? $slugs : array( '__owpm_no_category_match__' );
		}
		if ( in_array( $stock, array_keys( OWPM_Utils::stock_statuses() ), true ) ) {
			$args['stock_status'] = $stock;
		}
		if ( '' !== $search ) {
			$matched_ids     = self::search_product_ids( $search );
			$args['include'] = $matched_ids ? $matched_ids : array( 0 );
		}

		$args['owpm_brand']          = absint( $filters['brand'] ?? 0 );
		$args['owpm_brand_taxonomy'] = sanitize_key( $filters['brand_taxonomy'] ?? '' );

		return array_merge( $args, $overrides );
	}

	/** دریافت slug دسته انتخابی و همه زیر‌دسته‌ها برای query رسمی WooCommerce. */
	private static function category_slugs( $category ) {
		$category = absint( $category );
		if ( ! $category ) {
			return array();
		}
		$children = get_term_children( $category, 'product_cat' );
		$ids      = is_wp_error( $children ) ? array( $category ) : array_merge( array( $category ), array_map( 'absint', $children ) );
		$ids      = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
		if ( empty( $ids ) ) {
			return array();
		}
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'include'    => $ids,
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		return array_values( array_unique( array_filter( wp_list_pluck( $terms, 'slug' ) ) ) );
	}

	/**
	 * صفحه‌بندی قدیمی برای سازگاری داخلی. Bulk Price از نسخه 1.1.4.1 به بعد از
	 * Keyset Pagination استفاده می‌کند و به OFFSET وابسته نیست.
	 *
	 * @return array{ids:int[],total:int,pages:int,page:int,per_page:int}
	 */
	public static function query_product_ids_batch( $filters, $page = 1, $per_page = 250 ) {
		$page     = max( 1, absint( $page ) );
		$per_page = min( 500, max( 50, absint( $per_page ) ) );
		$args     = self::build_query_args(
			$filters,
			array(
				'limit'    => $per_page,
				'page'     => $page,
				'paginate' => true,
				'orderby'  => 'ID',
				'order'    => 'DESC',
				'return'   => 'ids',
			)
		);
		$result = self::run_product_query( $args, sanitize_key( $filters['price_status'] ?? '' ) );
		if ( ! is_object( $result ) || ! isset( $result->products ) ) {
			$ids = is_array( $result ) ? $result : array();
			return array(
				'ids'      => array_values( array_filter( array_map( 'absint', $ids ) ) ),
				'total'    => count( $ids ),
				'pages'    => count( $ids ) ? 1 : 0,
				'page'     => $page,
				'per_page' => $per_page,
			);
		}
		return array(
			'ids'      => array_values( array_filter( array_map( 'absint', (array) $result->products ) ) ),
			'total'    => absint( $result->total ?? 0 ),
			'pages'    => absint( $result->max_num_pages ?? 0 ),
			'page'     => $page,
			'per_page' => $per_page,
		);
	}

	/**
	 * شمارش کل محصولات مادر مطابق همان فیلتر جدول؛ این COUNT فقط یک‌بار در شروع
	 * Job اجرا می‌شود و دیگر در هر Batch تکرار نمی‌شود.
	 */
	public static function count_filtered_products( $filters ) {
		$args = self::build_query_args(
			$filters,
			array(
				'limit'    => 1,
				'page'     => 1,
				'paginate' => true,
				'orderby'  => 'ID',
				'order'    => 'ASC',
				'return'   => 'ids',
			)
		);
		$result = self::run_product_query( $args, sanitize_key( $filters['price_status'] ?? '' ) );
		if ( is_object( $result ) && isset( $result->total ) ) {
			return absint( $result->total );
		}
		return is_array( $result ) ? count( $result ) : 0;
	}

	/**
	 * دریافت Batch بر پایه ID آخر؛ بدون OFFSET و بدون COUNT تکراری.
	 *
	 * @return array{ids:int[],last_id:int,done:bool,per_page:int}
	 */
	public static function query_product_ids_keyset( $filters, $after_id = 0, $per_page = 250 ) {
		$after_id = absint( $after_id );
		$per_page = min( 500, max( 50, absint( $per_page ) ) );
		$args     = self::build_query_args(
			$filters,
			array(
				'limit'         => $per_page,
				'paginate'      => false,
				'orderby'       => 'ID',
				'order'         => 'ASC',
				'return'        => 'ids',
				'owpm_after_id' => $after_id,
			)
		);
		$result = self::run_product_query( $args, sanitize_key( $filters['price_status'] ?? '' ) );
		$ids    = is_object( $result ) && isset( $result->products ) ? (array) $result->products : ( is_array( $result ) ? $result : array() );
		$ids    = array_values( array_filter( array_map( 'absint', $ids ) ) );
		$last   = $ids ? absint( end( $ids ) ) : $after_id;
		return array(
			'ids'      => $ids,
			'last_id'  => $last,
			'done'     => count( $ids ) < $per_page,
			'per_page' => $per_page,
		);
	}

	/** سازگاری داخلی با کدهای قدیمی؛ از Keyset استفاده می‌کند. */
	public static function query_product_ids( $filters ) {
		$ids    = array();
		$cursor = 0;
		do {
			$batch  = self::query_product_ids_keyset( $filters, $cursor, 500 );
			$ids    = array_merge( $ids, $batch['ids'] );
			$cursor = $batch['last_id'];
		} while ( ! $batch['done'] && ! empty( $batch['ids'] ) );
		return array_values( array_unique( $ids ) );
	}

	/** اجرای query با اصلاح‌کننده‌های رادو/استادنو برای قیمت و Keyset. */
	private static function run_product_query( $args, $price_status ) {
		$price_status = sanitize_key( $price_status );
		if ( in_array( $price_status, array( 'priced', 'unpriced' ), true ) ) {
			$args['owpm_price_status'] = $price_status;
		}
		$needs_filters = in_array( $price_status, array( 'priced', 'unpriced' ), true ) || ! empty( $args['owpm_after_id'] );
		if ( ! $needs_filters ) {
			return OWPM_Brands::query( $args );
		}
		$query_callback   = array( __CLASS__, 'filter_query_by_price' );
		$clauses_callback = array( __CLASS__, 'filter_price_posts_clauses' );
		add_filter( 'woocommerce_product_data_store_cpt_get_products_query', $query_callback, 10, 2 );
		add_filter( 'posts_clauses', $clauses_callback, 10, 2 );
		try {
			return OWPM_Brands::query( $args );
		} finally {
			remove_filter( 'woocommerce_product_data_store_cpt_get_products_query', $query_callback, 10 );
			remove_filter( 'posts_clauses', $clauses_callback, 10 );
		}
	}

	/** انتقال query vars اختصاصی به WP_Query داخلی WooCommerce. */
	public static function filter_query_by_price( $query_args, $query_vars ) {
		$price_status = sanitize_key( $query_vars['owpm_price_status'] ?? '' );
		if ( in_array( $price_status, array( 'priced', 'unpriced' ), true ) ) {
			$query_args['owpm_price_status'] = $price_status;
		}
		$after_id = absint( $query_vars['owpm_after_id'] ?? 0 );
		if ( $after_id ) {
			$query_args['owpm_after_id'] = $after_id;
		}
		return $query_args;
	}

	/**
	 * اصلاح SQL نهایی برای دو نیاز:
	 * 1) تشخیص واقعی «قیمت‌دار» بر اساس regular/sale غیرخالی، نه min_price lookup.
	 * 2) Keyset Pagination با ID > cursor برای حذف OFFSET سنگین.
	 */
	public static function filter_price_posts_clauses( $clauses, $query ) {
		global $wpdb;

		$after_id = absint( $query->get( 'owpm_after_id' ) );
		if ( $after_id ) {
			$clauses['where'] .= $wpdb->prepare( " AND {$wpdb->posts}.ID > %d ", $after_id );
		}

		$price_status = sanitize_key( $query->get( 'owpm_price_status' ) );
		if ( ! in_array( $price_status, array( 'priced', 'unpriced' ), true ) ) {
			return $clauses;
		}

		// از lookup ایندکس‌شده برای قیمت‌های مثبت استفاده می‌کنیم و فقط برای حالت
		// صفر/نامشخص سراغ meta می‌رویم؛ بنابراین فیلتر روی فروشگاه‌های بزرگ سبک‌تر
		// می‌ماند، در عین حال قیمت صفر با محصول بدون قیمت اشتباه نمی‌شود.
		$lookup_table = ! empty( $wpdb->wc_product_meta_lookup ) ? $wpdb->wc_product_meta_lookup : $wpdb->prefix . 'wc_product_meta_lookup';
		if ( false === strpos( $clauses['join'], ' owpm_price_lookup ' ) ) {
			$clauses['join'] .= $wpdb->prepare(
				' LEFT JOIN %i owpm_price_lookup ON owpm_price_lookup.product_id = %i.ID ',
				$lookup_table,
				$wpdb->posts
			);
		}

		$priced_expression = "(
			COALESCE(owpm_price_lookup.min_price, 0) > 0
			OR COALESCE(owpm_price_lookup.max_price, 0) > 0
			OR EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} owpm_price_meta
				WHERE owpm_price_meta.post_id = {$wpdb->posts}.ID
				AND owpm_price_meta.meta_key IN ('_regular_price','_sale_price')
				AND owpm_price_meta.meta_value <> ''
			)
			OR EXISTS (
				SELECT 1 FROM {$wpdb->posts} owpm_price_variation
				INNER JOIN {$wpdb->postmeta} owpm_variation_price_meta ON owpm_variation_price_meta.post_id = owpm_price_variation.ID
				WHERE owpm_price_variation.post_parent = {$wpdb->posts}.ID
				AND owpm_price_variation.post_type = 'product_variation'
				AND owpm_price_variation.post_status NOT IN ('trash','auto-draft')
				AND owpm_variation_price_meta.meta_key IN ('_regular_price','_sale_price')
				AND owpm_variation_price_meta.meta_value <> ''
			)
		)";

		if ( 'priced' === $price_status ) {
			$clauses['where'] .= ' AND ' . $priced_expression . ' ';
		} else {
			$clauses['where'] .= ' AND NOT ' . $priced_expression . ' ';
		}
		return $clauses;
	}

	/**
	 * تبدیل محصولات مادر به شناسه‌های واقعی دارای قیمت.
	 * محصول ساده خودش و محصول متغیر فقط Variationهایش وارد صف می‌شوند؛ بنابراین
	 * یک والد پرتنوع نمی‌تواند یک درخواست AJAX را بیش از حد سنگین کند.
	 *
	 * @param int[] $parent_ids شناسه محصولات مادر.
	 * @return int[]
	 */
	public static function expand_bulk_price_targets( $parent_ids ) {
		global $wpdb;
		$targets = array();

		foreach ( array_chunk( array_values( array_unique( array_map( 'absint', (array) $parent_ids ) ) ), 500 ) as $chunk ) {
			if ( empty( $chunk ) ) {
				continue;
			}
			$placeholders = implode( ',', array_fill( 0, count( $chunk ), '%d' ) );
			$type_sql     = "SELECT tr.object_id
				FROM %i tr
				INNER JOIN %i tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				INNER JOIN %i t ON t.term_id = tt.term_id
				WHERE tt.taxonomy = 'product_type' AND t.slug = 'variable' AND tr.object_id IN ({$placeholders})";
			$type_args    = array_merge( array( $wpdb->term_relationships, $wpdb->term_taxonomy, $wpdb->terms ), $chunk );
			$variable_ids = array_map(
				'absint',
				$wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- دامنه عملیات گروهی یک‌بار پیش از تأیید ساخته می‌شود.
					$wpdb->prepare( $type_sql, $type_args ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- قالب داخلی است و همه شناسه‌ها/مقادیر placeholder دارند.
				)
			);
			$targets      = array_merge( $targets, array_values( array_diff( $chunk, $variable_ids ) ) );

			if ( $variable_ids ) {
				$variation_placeholders = implode( ',', array_fill( 0, count( $variable_ids ), '%d' ) );
				$variation_sql          = "SELECT ID FROM %i
					WHERE post_type = 'product_variation'
					AND post_status NOT IN ('trash','auto-draft')
					AND post_parent IN ({$variation_placeholders})
					ORDER BY ID ASC";
				$variation_args         = array_merge( array( $wpdb->posts ), $variable_ids );
				$variation_ids          = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- دامنه عملیات گروهی یک‌بار پیش از تأیید ساخته می‌شود.
					$wpdb->prepare( $variation_sql, $variation_args ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- قالب داخلی است و همه شناسه‌ها/مقادیر placeholder دارند.
				);
				$targets                = array_merge( $targets, array_map( 'absint', $variation_ids ) );
			}
		}

		return array_values( array_unique( array_filter( $targets ) ) );
	}

	/**
	 * دریافت تنوع‌های یک محصول به صورت صفحه‌بندی شده.
	 *
	 * @param int $parent_id شناسه والد.
	 * @param int $page صفحه.
	 * @return array|WP_Error
	 */
	public static function query_variations( $parent_id, $page = 1 ) {
		$parent = wc_get_product( $parent_id );
		if ( ! $parent || ! $parent->is_type( 'variable' ) ) {
			return new WP_Error( 'invalid_parent', __( 'محصول متغیر معتبر نیست.', 'rado' ) );
		}
		$page     = max( 1, absint( $page ) );
		$per_page = 100;
		$result   = wc_get_products(
			array(
				'type'     => 'variation',
				'parent'   => $parent_id,
				'status'   => array( 'publish', 'private', 'draft', 'pending' ),
				'limit'    => $per_page,
				'page'     => $page,
				'paginate' => true,
				'orderby'  => 'ID',
				'order'    => 'ASC',
			)
		);
		$rows = array();
		foreach ( $result->products as $variation ) {
			$rows[] = self::serialize_product( $variation );
		}

		return array(
			'rows'  => $rows,
			'total' => (int) $result->total,
			'pages' => (int) $result->max_num_pages,
			'page'  => $page,
		);
	}

	/**
	 * تبدیل محصول برای رابط مدیریت.
	 *
	 * @param WC_Product $product محصول.
	 * @param int|null   $variation_count تعداد از قبل محاسبه‌شده تنوع‌ها.
	 * @return array
	 */
	public static function serialize_product( $product, $variation_count = null ) {
		$is_variation = $product->is_type( 'variation' );
		$is_variable  = $product->is_type( 'variable' );
		$name         = $is_variation ? self::ostadno_variation_display_name( $product ) : $product->get_name();

		return array(
			'id'              => $product->get_id(),
			'parent_id'       => $product->get_parent_id(),
			'name'            => wp_strip_all_tags( $name ),
			'sku'             => $product->get_sku( 'edit' ),
			'image_url'       => esc_url_raw( wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' ) ?: wc_placeholder_img_src( 'thumbnail' ) ),
			'type'            => $product->get_type(),
			'type_label'      => $is_variation ? __( 'تنوع', 'rado' ) : ( $is_variable ? __( 'متغیر', 'rado' ) : __( 'ساده', 'rado' ) ),
			'regular_price'   => $is_variable ? '' : $product->get_regular_price( 'edit' ),
			'sale_price'      => $is_variable ? '' : $product->get_sale_price( 'edit' ),
			'manage_stock'    => true === $product->get_manage_stock(),
			'stock_quantity'  => $product->get_manage_stock() ? $product->get_stock_quantity( 'edit' ) : '',
			'stock_status'    => $product->get_stock_status( 'edit' ),
			'status'          => $product->get_status( 'edit' ),
			'variation_count' => $is_variable ? ( null === $variation_count ? count( $product->get_children() ) : absint( $variation_count ) ) : 0,
			'editable_name'   => ! $is_variation,
			'editable_values' => ! $is_variable,
		);
	}

	/**
	 * ساخت نام کامل و خوانای Variation برای رابط مدیریت استادنو.
	 * نام والد همیشه نمایش داده می‌شود و در صورت وجود، ویژگی‌های همان تنوع نیز به آن افزوده می‌شوند.
	 *
	 * @param WC_Product_Variation $variation تنوع ووکامرس.
	 * @return string
	 */
	private static function ostadno_variation_display_name( $variation ) {
		$parent      = null;
		$parent_name = '';
		$parent_id   = absint( $variation->get_parent_id() );

		if ( $parent_id ) {
			$parent = wc_get_product( $parent_id );
			if ( $parent ) {
				$parent_name = trim( wp_strip_all_tags( $parent->get_name() ) );
			}
		}

		/*
		 * wc_get_formatted_variation() در برخی ساختارها ویژگی‌هایی را که در نام Variation
		 * تشخیص می‌دهد حذف می‌کند. برای رابط استادنو باید مقدار واقعی هر ویژگی (مثل سایز 1/6)
		 * همیشه کنار نام محصول دیده شود؛ بنابراین ویژگی‌ها را مستقیم از خود Variation می‌سازیم.
		 */
		$parts      = array();
		$attributes = $variation->get_variation_attributes();

		foreach ( (array) $attributes as $attribute_key => $attribute_value ) {
			$attribute_value = (string) $attribute_value;

			// مقدار خالی یعنی «هر مقدار» و نام مشخصی برای این Variation ندارد.
			if ( '' === $attribute_value ) {
				continue;
			}

			$taxonomy = preg_replace( '/^attribute_/', '', (string) $attribute_key );
			$label    = wc_attribute_label( $taxonomy, $parent ? $parent : $variation );
			$value    = $attribute_value;

			if ( taxonomy_exists( $taxonomy ) ) {
				$term = get_term_by( 'slug', $attribute_value, $taxonomy );
				if ( $term && ! is_wp_error( $term ) ) {
					$value = $term->name;
				}
			} else {
				$value = rawurldecode( $value );
			}

			$label = trim( wp_strip_all_tags( (string) $label ) );
			$value = trim( wp_strip_all_tags( (string) $value ) );

			if ( '' === $value ) {
				continue;
			}

			$parts[] = '' !== $label ? $label . ': ' . $value : $value;
		}

		$details = implode( '، ', array_filter( $parts ) );

		// fallback برای داده‌های قدیمی/غیراستاندارد ووکامرس.
		if ( '' === $details ) {
			$details = wc_get_formatted_variation( $variation, true, true, false );
			$details = trim( wp_strip_all_tags( $details ) );
		}

		if ( '' !== $parent_name && '' !== $details ) {
			return $parent_name . ' — ' . $details;
		}

		if ( '' !== $parent_name ) {
			return $parent_name;
		}

		$fallback = trim( wp_strip_all_tags( $variation->get_name() ) );
		if ( '' !== $fallback ) {
			return $fallback;
		}

		/* translators: %d: product variation ID. */
		return sprintf( __( 'تنوع #%d', 'rado' ), $variation->get_id() );
	}

	/** شمارش همه Variationهای والدهای صفحه با یک Query. */
	private static function variation_counts( $parent_ids ) {
		global $wpdb;
		$parent_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $parent_ids ) ) ) );
		if ( empty( $parent_ids ) ) {
			return array();
		}
		$placeholders = implode( ',', array_fill( 0, count( $parent_ids ), '%d' ) );
		$sql          = "SELECT post_parent, COUNT(ID) AS variation_count FROM %i
			WHERE post_type = 'product_variation'
			AND post_status NOT IN ('trash','auto-draft')
			AND post_parent IN ({$placeholders})
			GROUP BY post_parent";
		$sql_args     = array_merge( array( $wpdb->posts ), $parent_ids );
		$rows         = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- شمارش فقط برای والدهای صفحه جاری انجام می‌شود.
			$wpdb->prepare( $sql, $sql_args ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- قالب داخلی است و همه شناسه‌ها/مقادیر placeholder دارند.
			ARRAY_A
		);
		$counts       = array();
		foreach ( (array) $rows as $row ) {
			$counts[ absint( $row['post_parent'] ) ] = absint( $row['variation_count'] );
		}
		return $counts;
	}

	/**
	 * اعتبارسنجی و استخراج تغییرات.
	 *
	 * @param WC_Product $product محصول.
	 * @param array      $input داده خام.
	 * @return array|WP_Error آرایه old/new.
	 */
	public static function prepare_changes( $product, $input ) {
		$old = array();
		$new = array();

		if ( array_key_exists( 'name', $input ) && ! $product->is_type( 'variation' ) ) {
			$name = sanitize_text_field( $input['name'] );
			if ( '' === $name ) {
				return new WP_Error( 'empty_name', __( 'نام محصول نمی‌تواند خالی باشد.', 'rado' ) );
			}
			if ( $name !== $product->get_name( 'edit' ) ) {
				$old['name'] = $product->get_name( 'edit' );
				$new['name'] = $name;
			}
		}

		if ( ! $product->is_type( 'variable' ) ) {
			if ( array_key_exists( 'regular_price', $input ) ) {
				$regular = OWPM_Utils::parse_decimal( $input['regular_price'] );
				if ( is_wp_error( $regular ) ) {
					return $regular;
				}
				if ( $regular !== OWPM_Utils::parse_decimal( $product->get_regular_price( 'edit' ) ) ) {
					$old['regular_price'] = $product->get_regular_price( 'edit' );
					$new['regular_price'] = $regular;
				}
			}

			if ( array_key_exists( 'sale_price', $input ) ) {
				$sale = OWPM_Utils::parse_decimal( $input['sale_price'] );
				if ( is_wp_error( $sale ) ) {
					return $sale;
				}
				$regular_for_check = array_key_exists( 'regular_price', $new ) ? $new['regular_price'] : $product->get_regular_price( 'edit' );
				if ( '' !== $sale && '' !== $regular_for_check && (float) $sale >= (float) $regular_for_check ) {
					return new WP_Error( 'invalid_sale', __( 'قیمت فروش ویژه باید کمتر از قیمت اصلی باشد.', 'rado' ) );
				}
				if ( $sale !== OWPM_Utils::parse_decimal( $product->get_sale_price( 'edit' ) ) ) {
					$old['sale_price'] = $product->get_sale_price( 'edit' );
					$new['sale_price'] = $sale;
				}
			}

			if ( array_key_exists( 'regular_price', $new ) || array_key_exists( 'sale_price', $new ) ) {
				$effective_regular = array_key_exists( 'regular_price', $new ) ? $new['regular_price'] : $product->get_regular_price( 'edit' );
				$effective_sale = array_key_exists( 'sale_price', $new ) ? $new['sale_price'] : $product->get_sale_price( 'edit' );
				if ( '' !== $effective_regular && '' !== $effective_sale && (float) $effective_sale >= (float) $effective_regular ) {
					return new WP_Error( 'invalid_sale', __( 'قیمت فروش ویژه باید کمتر از قیمت اصلی باشد؛ هر دو قیمت را بررسی کنید.', 'rado' ) );
				}
			}

			if ( array_key_exists( 'stock_quantity', $input ) ) {
				$stock = OWPM_Utils::parse_stock( $input['stock_quantity'] );
				if ( is_wp_error( $stock ) ) {
					return $stock;
				}
				if ( '' !== $stock && 'parent' === $product->get_manage_stock() ) {
					return new WP_Error( 'stock_inherited', __( 'موجودی این تنوع از محصول مادر تأمین می‌شود؛ تعداد موجودی مادر را در ووکامرس ویرایش کنید.', 'rado' ) );
				}
				if ( '' !== $stock && ! $product->get_manage_stock() ) {
					return new WP_Error( 'stock_disabled', __( 'مدیریت تعداد موجودی برای این محصول در ووکامرس غیرفعال است.', 'rado' ) );
				}
				if ( '' !== $stock && (int) $stock !== (int) $product->get_stock_quantity( 'edit' ) ) {
					$old['stock_quantity'] = $product->get_stock_quantity( 'edit' );
					$new['stock_quantity'] = (int) $stock;
				}
			}

			if ( array_key_exists( 'stock_status', $input ) ) {
				$stock_status = sanitize_key( $input['stock_status'] );
				if ( ! array_key_exists( $stock_status, OWPM_Utils::stock_statuses() ) ) {
					return new WP_Error( 'invalid_stock_status', __( 'وضعیت موجودی معتبر نیست.', 'rado' ) );
				}
				if ( $stock_status !== $product->get_stock_status( 'edit' ) ) {
					$old['stock_status'] = $product->get_stock_status( 'edit' );
					$new['stock_status'] = $stock_status;
				}
			}
		}

		return array( 'old' => $old, 'new' => $new );
	}



	/**
	 * تبدیل محصولات مادر به Targetهای واقعی برای تغییر گروهی وضعیت موجودی.
	 * برای Variableهایی که مدیریت موجودی روی والد فعال است، خود والد Target است؛
	 * در غیر این صورت Variationها Target می‌شوند تا وضعیت همه تنوع‌ها یکدست شود.
	 *
	 * @param int[] $parent_ids شناسه محصولات مادر.
	 * @return int[]
	 */
	public static function expand_bulk_stock_targets( $parent_ids ) {
		global $wpdb;
		$targets = array();
		foreach ( array_chunk( array_values( array_unique( array_filter( array_map( 'absint', (array) $parent_ids ) ) ) ), 500 ) as $chunk ) {
			if ( empty( $chunk ) ) { continue; }
			$ph = implode( ',', array_fill( 0, count( $chunk ), '%d' ) );
			$type_sql = "SELECT tr.object_id FROM %i tr INNER JOIN %i tt ON tt.term_taxonomy_id=tr.term_taxonomy_id INNER JOIN %i t ON t.term_id=tt.term_id WHERE tt.taxonomy='product_type' AND t.slug='variable' AND tr.object_id IN ({$ph})";
			$type_args = array_merge( array( $wpdb->term_relationships, $wpdb->term_taxonomy, $wpdb->terms ), $chunk );
			$variable_ids = array_map( 'absint', $wpdb->get_col( $wpdb->prepare( $type_sql, $type_args ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared
			$targets = array_merge( $targets, array_values( array_diff( $chunk, $variable_ids ) ) );
			if ( ! $variable_ids ) { continue; }
			$vph = implode( ',', array_fill( 0, count( $variable_ids ), '%d' ) );
			$managed_sql = "SELECT post_id FROM %i WHERE meta_key='_manage_stock' AND meta_value='yes' AND post_id IN ({$vph})";
			$managed_args = array_merge( array( $wpdb->postmeta ), $variable_ids );
			$managed_parents = array_map( 'absint', $wpdb->get_col( $wpdb->prepare( $managed_sql, $managed_args ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared
			$targets = array_merge( $targets, $managed_parents );
			$child_parents = array_values( array_diff( $variable_ids, $managed_parents ) );
			if ( $child_parents ) {
				$cph = implode( ',', array_fill( 0, count( $child_parents ), '%d' ) );
				$child_sql = "SELECT ID FROM %i WHERE post_type='product_variation' AND post_status NOT IN ('trash','auto-draft') AND post_parent IN ({$cph}) ORDER BY ID ASC";
				$child_args = array_merge( array( $wpdb->posts ), $child_parents );
				$variation_ids = array_map( 'absint', $wpdb->get_col( $wpdb->prepare( $child_sql, $child_args ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared
				$targets = array_merge( $targets, $variation_ids );
				// Variable بدون Variation هم از قلم نیفتد؛ در این حالت والد Target می‌شود.
				$parents_with_children = array();
				if ( $variation_ids ) {
					$iph = implode( ',', array_fill( 0, count( $variation_ids ), '%d' ) );
					$parents_sql = "SELECT DISTINCT post_parent FROM %i WHERE ID IN ({$iph})";
					$parents_args = array_merge( array( $wpdb->posts ), $variation_ids );
					$parents_with_children = array_map( 'absint', $wpdb->get_col( $wpdb->prepare( $parents_sql, $parents_args ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared
				}
				$targets = array_merge( $targets, array_values( array_diff( $child_parents, $parents_with_children ) ) );
			}
		}
		return array_values( array_unique( array_filter( $targets ) ) );
	}

	/** ذخیره وضعیت موجودی از مسیر CRUD رسمی ووکامرس؛ تعداد موجودی تغییر نمی‌کند. */
	public static function apply_bulk_stock_status( $product, $stock_status ) {
		$stock_status = sanitize_key( $stock_status );
		if ( ! in_array( $stock_status, array( 'instock', 'outofstock' ), true ) ) {
			return new WP_Error( 'bulk_stock_invalid_status', __( 'وضعیت موجودی معتبر نیست.', 'rado' ) );
		}
		try {
			$product->set_stock_status( $stock_status );
			$id = $product->save();
			if ( ! $id ) { return new WP_Error( 'bulk_stock_save_failed', __( 'ذخیره وضعیت موجودی توسط WooCommerce تأیید نشد.', 'rado' ) ); }
			do_action( 'owpm_bulk_stock_product_updated', $id, $product, $stock_status );
			return absint( $id );
		} catch ( Throwable $exception ) {
			return new WP_Error( 'bulk_stock_save_failed', $exception->getMessage() );
		}
	}

	/** Sync یک‌باره والدهای Variable بعد از هر Batch موجودی. */
	public static function finish_bulk_stock_batch( $parent_ids = array() ) {
		$parent_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $parent_ids ) ) ) );
		try {
			foreach ( $parent_ids as $parent_id ) {
				WC_Product_Variable::sync( $parent_id );
				wc_delete_product_transients( $parent_id );
			}
			return true;
		} catch ( Throwable $exception ) {
			return new WP_Error( 'bulk_stock_parent_sync_failed', $exception->getMessage() );
		}
	}

	/**
	 * Prime سبک کش محصول‌ها برای Dry Run/Apply دسته‌ای.
	 *
	 * @param int[] $product_ids شناسه محصولات.
	 * @return void
	 */
	public static function prime_product_caches( $product_ids ) {
		$product_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $product_ids ) ) ) );
		if ( empty( $product_ids ) ) {
			return;
		}
		if ( function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( $product_ids, false, true );
		}
		update_meta_cache( 'post', $product_ids );
	}

	/**
	 * ذخیره قیمت‌های از قبل Dry Run شده از مسیر CRUD رسمی ووکامرس.
	 *
	 * این متد عمداً هیچ محاسبه‌ای انجام نمی‌دهد؛ new_values قبلاً در مرحله Dry Run
	 * اعتبارسنجی و Snapshot شده‌اند تا نتیجه‌ای که کاربر تأیید می‌کند دقیقاً همان
	 * چیزی باشد که ذخیره می‌شود.
	 *
	 * @param WC_Product $product محصول/تنوع.
	 * @param array      $values مقادیر regular_price/sale_price.
	 * @return int|WP_Error شناسه محصول ذخیره‌شده.
	 */
	public static function apply_bulk_price_values( $product, $values ) {
		$allowed = array_intersect_key( (array) $values, array( 'regular_price' => true, 'sale_price' => true ) );
		if ( empty( $allowed ) ) {
			return new WP_Error( 'bulk_price_empty_values', __( 'مقدار معتبری برای ذخیره قیمت وجود ندارد.', 'rado' ) );
		}
		try {
			if ( array_key_exists( 'regular_price', $allowed ) ) {
				$product->set_regular_price( $allowed['regular_price'] );
			}
			if ( array_key_exists( 'sale_price', $allowed ) ) {
				$product->set_sale_price( $allowed['sale_price'] );
			}
			$id = $product->save();
			if ( ! $id ) {
				return new WP_Error( 'bulk_price_save_failed', __( 'ذخیره قیمت توسط WooCommerce تأیید نشد.', 'rado' ) );
			}
			do_action( 'owpm_bulk_price_product_updated', $id, $product, $allowed );
			return absint( $id );
		} catch ( Throwable $exception ) {
			return new WP_Error( 'bulk_price_save_failed', $exception->getMessage() );
		}
	}

	/**
	 * سازگاری داخلی با فراخوانی‌های قدیمی: محاسبه و سپس ذخیره با CRUD رسمی.
	 *
	 * @return array|WP_Error
	 */
	public static function bulk_adjust_price( $product, $operation, $mode, $amount, $target, $round_to = 0 ) {
		$values = self::prepare_bulk_price_values( $product, $operation, $mode, $amount, $target, $round_to );
		if ( is_wp_error( $values ) ) {
			return $values;
		}
		if ( empty( $values ) ) {
			return array( 'changed' => 0, 'skipped' => 1, 'changed_ids' => array(), 'parent_ids' => array() );
		}
		$saved = self::apply_bulk_price_values( $product, $values );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		return array(
			'changed'     => 1,
			'skipped'     => 0,
			'changed_ids' => array( absint( $saved ) ),
			'parent_ids'  => $product->is_type( 'variation' ) && $product->get_parent_id() ? array( absint( $product->get_parent_id() ) ) : array(),
		);
	}

	/**
	 * تکمیل هر Batch بعد از ذخیره CRUD.
	 *
	 * خود WC_Product::save() متا، lookup table، هوک‌های رسمی و زمان ویرایش را مدیریت
	 * می‌کند. اینجا فقط والدهای Variable یک‌بار Sync می‌شوند تا از Syncهای دستی و
	 * دستکاری مستقیم دیتابیس جلوگیری شود.
	 *
	 * @return true|WP_Error
	 */
	public static function finish_bulk_price_batch( $product_ids, $parent_ids = array() ) {
		$parent_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $parent_ids ) ) ) );
		try {
			foreach ( $parent_ids as $parent_id ) {
				WC_Product_Variable::sync( $parent_id );
				wc_delete_product_transients( $parent_id );
			}
			return true;
		} catch ( Throwable $exception ) {
			return new WP_Error( 'bulk_price_parent_sync_failed', $exception->getMessage() );
		}
	}

	/** محاسبه مقادیر جدید قیمت بدون ذخیره. */
	public static function prepare_bulk_price_values( $product, $operation, $mode, $amount, $target, $round_to = 0 ) {
		$regular = $product->get_regular_price( 'edit' );
		$sale    = $product->get_sale_price( 'edit' );
		$values  = array();

		if ( in_array( $target, array( 'regular_price', 'both' ), true ) && '' !== $regular ) {
			$values['regular_price'] = self::calculate_bulk_price( $regular, $operation, $mode, $amount, $round_to );
		}
		if ( in_array( $target, array( 'sale_price', 'both' ), true ) && '' !== $sale ) {
			$values['sale_price'] = self::calculate_bulk_price( $sale, $operation, $mode, $amount, $round_to );
		}

		if ( empty( $values ) ) {
			return array();
		}

		$new_regular = array_key_exists( 'regular_price', $values ) ? $values['regular_price'] : $regular;
		$new_sale    = array_key_exists( 'sale_price', $values ) ? $values['sale_price'] : $sale;
		if ( '' !== $new_sale && '' !== $new_regular && (float) $new_sale >= (float) $new_regular ) {
			/* translators: %d: product ID. */
			return new WP_Error( 'bulk_price_invalid_sale', sprintf( __( 'بعد از تغییر، قیمت ویژه محصول #%d از قیمت اصلی کمتر نیست.', 'rado' ), $product->get_id() ) );
		}

		foreach ( $values as $field => $value ) {
			$current = 'regular_price' === $field ? $regular : $sale;
			// مقایسه با فرمت اعشاری خود ووکامرس تا 100 و 100.00 تغییر کاذب نسازند.
			if ( (string) wc_format_decimal( $current, wc_get_price_decimals() ) === (string) wc_format_decimal( $value, wc_get_price_decimals() ) ) {
				unset( $values[ $field ] );
			}
		}
		return $values;
	}

	/** محاسبه افزایش یا کاهش یک قیمت. */
	private static function calculate_bulk_price( $price, $operation, $mode, $amount, $round_to = 0 ) {
		$price  = (float) $price;
		$amount = (float) $amount;
		$delta  = 'percent' === $mode ? $price * ( $amount / 100 ) : $amount;
		$new_price = 'increase' === $operation ? $price + $delta : $price - $delta;
		$new_price = max( 0, $new_price );
		$round_to  = absint( $round_to );
		if ( $round_to > 0 ) {
			$new_price = round( $new_price / $round_to ) * $round_to;
		}
		return wc_format_decimal( $new_price, wc_get_price_decimals() );
	}

	/**
	 * اعمال مجموعه فیلدها از طریق CRUD رسمی ووکامرس.
	 *
	 * @param WC_Product $product محصول.
	 * @param array      $values مقادیر.
	 * @return int|WP_Error
	 */
	public static function apply_values( $product, $values ) {
		$setters = array(
			'name'           => 'set_name',
			'regular_price'  => 'set_regular_price',
			'sale_price'     => 'set_sale_price',
			'stock_quantity' => 'set_stock_quantity',
			'stock_status'   => 'set_stock_status',
		);
		try {
			foreach ( $values as $field => $value ) {
				if ( isset( $setters[ $field ] ) && is_callable( array( $product, $setters[ $field ] ) ) ) {
					$product->{$setters[ $field ]}( $value );
				}
			}
			$id = $product->save();
			if ( ! $id ) {
				return new WP_Error( 'save_failed', __( 'ذخیره محصول توسط ووکامرس تأیید نشد.', 'rado' ) );
			}
			if ( $product->is_type( 'variation' ) && $product->get_parent_id() ) {
				WC_Product_Variable::sync( $product->get_parent_id() );
				wc_delete_product_transients( $product->get_parent_id() );
			}
			wc_delete_product_transients( $product->get_id() );
			return $id;
		} catch ( Exception $exception ) {
			return new WP_Error( 'save_failed', $exception->getMessage() );
		}
	}

	/**
	 * بررسی اینکه فیلدهای محصول از زمان پیش‌نمایش تغییر نکرده باشند.
	 *
	 * @param WC_Product $product محصول.
	 * @param array      $expected مقادیر مورد انتظار.
	 * @return bool
	 */
	public static function matches_values( $product, $expected ) {
		foreach ( $expected as $field => $value ) {
			switch ( $field ) {
				case '_rado_type':
					$current = $product->get_type();
					break;
				case '_rado_parent_id':
					$current = $product->get_parent_id();
					break;
				case 'name':
					$current = $product->get_name( 'edit' );
					break;
				case 'regular_price':
					$current = $product->get_regular_price( 'edit' );
					break;
				case 'sale_price':
					$current = $product->get_sale_price( 'edit' );
					break;
				case 'stock_quantity':
					$current = $product->get_stock_quantity( 'edit' );
					break;
				case 'stock_status':
					$current = $product->get_stock_status( 'edit' );
					break;
				default:
					continue 2;
			}
			if ( (string) $current !== (string) $value ) {
				return false;
			}
		}
		return true;
	}
	/**
	 * جستجوی سریع و واقعی بخشی از عنوان یا SKU؛ خروجی همیشه شناسه محصول مادر است.
	 *
	 * @param string $search عبارت جستجو.
	 * @return int[]
	 */
	private static function search_product_ids( $search ) {
		global $wpdb;
		$term = trim( OWPM_Utils::normalize_digits( $search ) );
		if ( '' === $term ) {
			return array();
		}
		$like = '%' . $wpdb->esc_like( $term ) . '%';
		$sql = $wpdb->prepare(
			"SELECT DISTINCT CASE WHEN p.post_type = 'product_variation' THEN p.post_parent ELSE p.ID END AS product_id
			 FROM %i p
			 LEFT JOIN %i pm ON pm.post_id = p.ID AND pm.meta_key = '_sku'
			 WHERE p.post_type IN ('product','product_variation')
			 AND p.post_status NOT IN ('trash','auto-draft')
			 AND (p.post_title LIKE %s OR pm.meta_value LIKE %s)
			 ORDER BY product_id DESC",
			$wpdb->posts,
			$wpdb->postmeta,
			$like,
			$like
		);
		return array_values(
			array_filter(
				array_map(
					'absint',
					$wpdb->get_col( $sql ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- کوئری در بالا با prepare ساخته شده و نتیجه جستجو باید تازه باشد.
				)
			)
		);
	}

}
