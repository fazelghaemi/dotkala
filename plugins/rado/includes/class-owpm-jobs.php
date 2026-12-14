<?php
/**
 * مدیریت عملیات Import/Export و گزارش‌ها.
 *
 * @package Rado_Product_Manager
 */

defined( 'ABSPATH' ) || exit;

final class OWPM_Jobs {
	/** ایجاد عملیات جدید. */
	public static function create( $type, $args = array() ) {
		global $wpdb;
		$now   = current_time( 'mysql', true );
		$token = wp_generate_password( 40, false, false );
		$inserted = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- داده در جدول اختصاصی افزونه ذخیره می‌شود.
			OWPM_DB::jobs_table(),
			array(
				'token'      => $token,
				'type'       => sanitize_key( $type ),
				'status'     => sanitize_key( $args['status'] ?? 'pending' ),
				'file_name'  => sanitize_file_name( $args['file_name'] ?? '' ),
				'file_path'  => isset( $args['file_path'] ) ? (string) $args['file_path'] : '',
				'context'    => wp_json_encode( $args['context'] ?? array(), JSON_UNESCAPED_UNICODE ),
				'total'      => absint( $args['total'] ?? 0 ),
				'processed'  => 0,
				'succeeded'  => 0,
				'failed'     => 0,
				'skipped'    => 0,
				'user_id'    => get_current_user_id(),
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%s' )
		);
		return false !== $inserted && $wpdb->insert_id ? self::get( $wpdb->insert_id ) : new WP_Error( 'job_create_failed', __( 'ایجاد عملیات انجام نشد.', 'rado' ) );
	}

	/** دریافت عملیات با شناسه. */
	public static function get( $job_id ) {
		global $wpdb;
		$job = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- داده عملیاتی کوتاه‌عمر است و از جدول اختصاصی افزونه خوانده می‌شود.
			$wpdb->prepare(
				'SELECT * FROM %i WHERE id = %d',
				OWPM_DB::jobs_table(),
				absint( $job_id )
			),
			ARRAY_A
		);
		if ( ! $job ) {
			return null;
		}
		$job['context'] = json_decode( $job['context'] ?: '{}', true );
		return $job;
	}

	/** دریافت عملیات برای کاربر فعلی. */
	public static function get_for_user( $job_id, $type = '' ) {
		$job = self::get( $job_id );
		if ( ! $job ) {
			return new WP_Error( 'job_not_found', __( 'عملیات موردنظر پیدا نشد.', 'rado' ) );
		}
		if ( $type && $job['type'] !== $type ) {
			return new WP_Error( 'job_type_mismatch', __( 'نوع عملیات معتبر نیست.', 'rado' ) );
		}
		if ( absint( $job['user_id'] ) !== get_current_user_id() ) {
			return new WP_Error( 'job_access_denied', __( 'این عملیات متعلق به حساب کاربری شما نیست.', 'rado' ) );
		}
		return $job;
	}

	/** بروزرسانی عملیات. */
	public static function update( $job_id, $data ) {
		global $wpdb;
		$allowed = array( 'status', 'file_name', 'file_path', 'context', 'total', 'processed', 'succeeded', 'failed', 'skipped' );
		$clean   = array();
		$formats = array();
		foreach ( $data as $key => $value ) {
			if ( ! in_array( $key, $allowed, true ) ) {
				continue;
			}
			if ( 'context' === $key ) {
				$clean[ $key ] = wp_json_encode( $value, JSON_UNESCAPED_UNICODE );
				$formats[]     = '%s';
			} elseif ( in_array( $key, array( 'total', 'processed', 'succeeded', 'failed', 'skipped' ), true ) ) {
				$clean[ $key ] = absint( $value );
				$formats[]     = '%d';
			} else {
				$clean[ $key ] = (string) $value;
				$formats[]     = '%s';
			}
		}
		$clean['updated_at'] = current_time( 'mysql', true );
		$formats[]            = '%s';
		return false !== $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- داده عملیاتی در جدول اختصاصی و بدون لایه کش بروزرسانی می‌شود.
			OWPM_DB::jobs_table(),
			$clean,
			array( 'id' => absint( $job_id ) ),
			$formats,
			array( '%d' )
		);
	}

	/** ثبت ردیف تحلیل؛ row_number برای سازگاری MySQL 8 صراحتاً Quote می‌شود. */
	public static function add_item( $job_id, $data ) {
		global $wpdb;
		$now   = current_time( 'mysql', true );
		$table = OWPM_DB::items_table();
		$sql   = $wpdb->prepare(
			'INSERT INTO %i (job_id,`row_number`,product_id,status,message,old_values,new_values,created_at,updated_at) VALUES (%d,%d,%d,%s,%s,%s,%s,%s,%s)',
			$table,
			absint( $job_id ),
			absint( $data['row_number'] ?? 0 ),
			absint( $data['product_id'] ?? 0 ),
			sanitize_key( $data['status'] ?? 'ready' ),
			sanitize_text_field( $data['message'] ?? '' ),
			wp_json_encode( $data['old_values'] ?? array(), JSON_UNESCAPED_UNICODE ),
			wp_json_encode( $data['new_values'] ?? array(), JSON_UNESCAPED_UNICODE ),
			$now,
			$now
		);
		return $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Query داخلی با placeholder کامل است.
	}

	/** بررسی ثبت قبلی یک محصول در همان فایل. */
	public static function has_product_item( $job_id, $product_id ) {
		global $wpdb;
		return (bool) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- بررسی یکتایی در جدول اختصاصی افزونه باید تازه باشد.
			$wpdb->prepare(
				'SELECT id FROM %i WHERE job_id = %d AND product_id = %d LIMIT 1',
				OWPM_DB::items_table(),
				absint( $job_id ),
				absint( $product_id )
			)
		);
	}

	/** دریافت آیتم‌های یک وضعیت. */
	public static function get_items( $job_id, $status, $limit = 50, $order = 'ASC' ) {
		global $wpdb;
		$status = sanitize_key( $status );
		if ( 'DESC' === strtoupper( $order ) ) {
			$query = $wpdb->prepare(
				'SELECT * FROM %i WHERE job_id = %d AND status = %s ORDER BY id DESC LIMIT %d',
				OWPM_DB::items_table(),
				absint( $job_id ),
				$status,
				absint( $limit )
			);
		} else {
			$query = $wpdb->prepare(
				'SELECT * FROM %i WHERE job_id = %d AND status = %s ORDER BY id ASC LIMIT %d',
				OWPM_DB::items_table(),
				absint( $job_id ),
				$status,
				absint( $limit )
			);
		}
		return $wpdb->get_results( $query, ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- کوئری در بالا با prepare ساخته شده و نتیجه باید تازه باشد.
	}

	/** بروزرسانی یک آیتم. */
	public static function update_item( $item_id, $status, $message = '' ) {
		global $wpdb;
		return $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- داده عملیاتی در جدول اختصاصی و بدون لایه کش بروزرسانی می‌شود.
			OWPM_DB::items_table(),
			array( 'status' => sanitize_key( $status ), 'message' => sanitize_text_field( $message ), 'updated_at' => current_time( 'mysql', true ) ),
			array( 'id' => absint( $item_id ) ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);
	}


	/** ثبت سریع Targetهای Bulk Price در چند INSERT کنترل‌شده. */
	public static function add_bulk_targets( $job_id, $row_number, $product_ids ) {
		global $wpdb;
		$product_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $product_ids ) ) ) );
		if ( empty( $product_ids ) ) {
			return true;
		}
		$table = OWPM_DB::items_table();
		$now   = current_time( 'mysql', true );
		foreach ( array_chunk( $product_ids, 250 ) as $chunk ) {
			$placeholders = array();
			$args         = array( $table );
			foreach ( $chunk as $product_id ) {
				$placeholders[] = '(%d,%d,%d,%s,%s,%s,%s,%s,%s)';
				array_push(
					$args,
					absint( $job_id ),
					absint( $row_number ),
					$product_id,
					'queued',
					'',
					'{}',
					'{}',
					$now,
					$now
				);
			}
			$sql = 'INSERT INTO %i (job_id,`row_number`,product_id,status,message,old_values,new_values,created_at,updated_at) VALUES ' . implode( ',', $placeholders );
			$inserted = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- درج دسته‌ای در جدول اختصاصی برای کاهش فشار دیتابیس است.
				$wpdb->prepare( $sql, $args ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- ساختار SQL داخلی و همه مقادیر placeholder دارند.
			);
			if ( false === $inserted ) {
				return false;
			}
		}
		return true;
	}

	/** پاک‌سازی همه آیتم‌های یک Job برای مهاجرت امن Jobهای قدیمی به Keyset استادنو. */
	public static function clear_job_items( $job_id ) {
		global $wpdb;
		return false !== $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- جدول اختصاصی افزونه است.
			OWPM_DB::items_table(),
			array( 'job_id' => absint( $job_id ) ),
			array( '%d' )
		);
	}

	/** حذف ایمن آیتم‌های یک بسته آماده‌سازی برای Retry بدون Duplicate. */
	public static function delete_batch_items( $job_id, $row_number ) {
		global $wpdb;
		$table = OWPM_DB::items_table();
		$result = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- جدول اختصاصی افزونه است.
			$wpdb->prepare(
				'DELETE FROM %i WHERE job_id = %d AND `row_number` = %d',
				$table,
				absint( $job_id ),
				absint( $row_number )
			)
		);
		return false !== $result;
	}

	/** بروزرسانی وضعیت و Snapshot قیمت یک آیتم تغییر گروهی. */
	public static function update_item_payload( $item_id, $status, $message, $old_values, $new_values ) {
		global $wpdb;
		return false !== $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- داده عملیاتی در جدول اختصاصی ثبت می‌شود.
			OWPM_DB::items_table(),
			array(
				'status'     => sanitize_key( $status ),
				'message'    => sanitize_text_field( $message ),
				'old_values' => wp_json_encode( (array) $old_values, JSON_UNESCAPED_UNICODE ),
				'new_values' => wp_json_encode( (array) $new_values, JSON_UNESCAPED_UNICODE ),
				'updated_at' => current_time( 'mysql', true ),
			),
			array( 'id' => absint( $item_id ) ),
			array( '%s', '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);
	}


	/** آماده‌سازی صف Dry Run برای Jobهای قدیمی 1.1.3 که آیتم‌های بدون Snapshot را ready ذخیره کرده‌اند. */
	public static function normalize_bulk_price_validation_queue( $job_id ) {
		global $wpdb;
		return false !== $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- مهاجرت سبک وضعیت در جدول اختصاصی افزونه است.
			$wpdb->prepare(
				"UPDATE %i SET status = 'queued', updated_at = %s WHERE job_id = %d AND status = 'ready' AND (new_values IS NULL OR new_values = '' OR new_values = '{}')",
				OWPM_DB::items_table(),
				current_time( 'mysql', true ),
				absint( $job_id )
			)
		);
	}

	/** دریافت بسته بعدی برای Dry Run کامل؛ در این مرحله هیچ داده محصولی ذخیره نمی‌شود. */
	public static function get_bulk_price_validation_items( $job_id, $limit = 100 ) {
		global $wpdb;
		$limit = min( 200, max( 1, absint( $limit ) ) );
		$query = $wpdb->prepare(
			"SELECT * FROM %i WHERE job_id = %d AND status = 'queued' ORDER BY id ASC LIMIT %d",
			OWPM_DB::items_table(),
			absint( $job_id ),
			$limit
		);
		return $wpdb->get_results( $query, ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- نتیجه Dry Run باید تازه باشد.
	}

	/** شمارش وضعیت‌های Dry Run در یک کوئری. */
	public static function bulk_price_validation_counts( $job_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- آمار عملیاتی Job باید تازه باشد.
			$wpdb->prepare(
				"SELECT status, COUNT(*) AS qty FROM %i WHERE job_id = %d GROUP BY status",
				OWPM_DB::items_table(),
				absint( $job_id )
			),
			ARRAY_A
		);
		$counts = array( 'queued' => 0, 'ready' => 0, 'processing' => 0, 'applied' => 0, 'error' => 0, 'skipped' => 0 );
		foreach ( (array) $rows as $row ) {
			$status = sanitize_key( $row['status'] ?? '' );
			if ( array_key_exists( $status, $counts ) ) {
				$counts[ $status ] = absint( $row['qty'] ?? 0 );
			}
		}
		return $counts;
	}

	/** دریافت بسته بعدی Bulk Price؛ processingها برای Recovery در اولویت‌اند. */
	public static function get_bulk_price_items( $job_id, $limit = 75 ) {
		global $wpdb;
		$limit = min( 200, max( 1, absint( $limit ) ) );
		$query = $wpdb->prepare(
			"SELECT * FROM %i WHERE job_id = %d AND status IN ('processing','ready') ORDER BY CASE WHEN status = 'processing' THEN 0 ELSE 1 END, id ASC LIMIT %d",
			OWPM_DB::items_table(),
			absint( $job_id ),
			$limit
		);
		return $wpdb->get_results( $query, ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- کوئری آماده‌سازی شده و وضعیت باید تازه باشد.
	}

	/** شمارش آیتم‌ها. */
	public static function count_items( $job_id, $status = '' ) {
		global $wpdb;
		if ( $status ) {
			return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- شمارش پیشرفت عملیات باید تازه باشد.
				$wpdb->prepare(
					'SELECT COUNT(*) FROM %i WHERE job_id = %d AND status = %s',
					OWPM_DB::items_table(),
					absint( $job_id ),
					sanitize_key( $status )
				)
			);
		}
		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- شمارش پیشرفت عملیات باید تازه باشد.
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE job_id = %d',
				OWPM_DB::items_table(),
				absint( $job_id )
			)
		);
	}

	/** آخرین عملیات‌ها. */
	public static function recent( $limit = 30 ) {
		global $wpdb;
		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- تاریخچه عملیات کاربر باید تازه باشد.
			$wpdb->prepare(
				'SELECT * FROM %i WHERE user_id = %d ORDER BY id DESC LIMIT %d',
				OWPM_DB::jobs_table(),
				get_current_user_id(),
				min( 100, max( 1, absint( $limit ) ) )
			),
			ARRAY_A
		);
	}

	/** جزئیات خطا و تغییر برای نمایش. */
	public static function preview_items( $job_id, $limit = 100, $page = 1, $status = '' ) {
		global $wpdb;
		$limit = min( 100, max( 1, absint( $limit ) ) );
		$offset = ( max( 1, absint( $page ) ) - 1 ) * $limit;
		if ( $status ) {
			$query = $wpdb->prepare( 'SELECT * FROM %i WHERE job_id = %d AND status = %s ORDER BY id ASC LIMIT %d OFFSET %d', OWPM_DB::items_table(), absint( $job_id ), sanitize_key( $status ), $limit, $offset );
		} else {
			$query = $wpdb->prepare( 'SELECT * FROM %i WHERE job_id = %d ORDER BY id ASC LIMIT %d OFFSET %d', OWPM_DB::items_table(), absint( $job_id ), $limit, $offset );
		}
		return $wpdb->get_results( $query, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Both branches are prepared above.
	}

	/** قفل کوتاه برای جلوگیری از اجرای همزمان دو Batch یک عملیات. */
	public static function acquire_lock( $job_id ) {
		$key = 'owpm_job_lock_' . absint( $job_id );
		$now = time();
		if ( add_option( $key, $now, '', false ) ) {
			return true;
		}
		$locked_at = absint( get_option( $key, 0 ) );
		if ( $locked_at && ( $now - $locked_at ) > 120 ) {
			delete_option( $key );
			return add_option( $key, $now, '', false );
		}
		return false;
	}

	/** آزادسازی قفل Batch. */
	public static function release_lock( $job_id ) {
		delete_option( 'owpm_job_lock_' . absint( $job_id ) );
	}
}
