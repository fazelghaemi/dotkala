<?php
/**
 * Endpointهای AJAX امن افزونه رادو.
 *
 * @package Rado_Product_Manager
 */

defined( 'ABSPATH' ) || exit;

final class OWPM_Ajax {
	/** ثبت اکشن‌ها. */
	public static function init() {
		$actions = array( 'save_columns', 'load_products', 'load_variations', 'save_product', 'save_products', 'prepare_bulk_price', 'validate_bulk_price', 'bulk_price', 'cancel_bulk_price', 'prepare_bulk_stock', 'validate_bulk_stock', 'bulk_stock', 'cancel_bulk_stock', 'start_export', 'process_export', 'start_import', 'analyze_import', 'apply_import', 'rollback', 'job_details' );
		foreach ( $actions as $action ) {
			add_action( 'wp_ajax_owpm_' . $action, array( __CLASS__, $action ) );
		}
	}

	/** بررسی مشترک دسترسی؛ nonce در ابتدای هر endpoint بررسی می‌شود. */
	private static function guard() {
		// رادو/استادنو: پاسخ‌های مدیریتی AJAX نباید توسط Proxy/CDN Cache شوند.
		nocache_headers();
		if ( ! OWPM_Utils::can_manage() ) {
			OWPM_Utils::ajax_error( __( 'دسترسی کافی ندارید.', 'rado' ), 403 );
		}
	}

	/** Per-user view preferences; never changes product data. */
	public static function save_columns() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$input = isset( $_POST['columns'] ) && is_array( $_POST['columns'] ) ? wp_unslash( $_POST['columns'] ) : array();
		$columns = OWPM_Admin::sanitize_columns( $input );
		$result = update_user_meta( get_current_user_id(), 'owpm_visible_columns', $columns );
		if ( false === $result && get_user_meta( get_current_user_id(), 'owpm_visible_columns', true ) !== $columns ) {
			OWPM_Utils::ajax_error( __( 'ذخیره نمایش ستون‌ها انجام نشد؛ دوباره تلاش کنید.', 'rado' ) );
		}
		wp_send_json_success( array( 'columns' => $columns ) );
	}

	/** لیست محصولات. */
	public static function load_products() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$request = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
		$result  = OWPM_Product_Service::query_products( $request );
		wp_send_json_success( $result );
	}

	/** لیست تنوع‌ها. */
	public static function load_variations() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$parent_id = absint( wp_unslash( $_POST['parent_id'] ?? 0 ) );
		if ( ! current_user_can( 'edit_post', $parent_id ) ) {
			OWPM_Utils::ajax_error( __( 'اجازه ویرایش این محصول را ندارید.', 'rado' ), 403 );
		}
		$result = OWPM_Product_Service::query_variations( $parent_id, absint( wp_unslash( $_POST['page'] ?? 1 ) ) );
		if ( is_wp_error( $result ) ) {
			OWPM_Utils::ajax_error( $result->get_error_message() );
		}
		wp_send_json_success( $result );
	}

	/** ذخیره یک محصول یا Variation. */
	public static function save_product() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$product_id = absint( wp_unslash( $_POST['product_id'] ?? 0 ) );
		if ( ! $product_id || ! current_user_can( 'edit_post', $product_id ) ) {
			OWPM_Utils::ajax_error( __( 'اجازه ویرایش این محصول را ندارید.', 'rado' ), 403 );
		}
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			OWPM_Utils::ajax_error( __( 'محصول پیدا نشد.', 'rado' ), 404 );
		}
		$fields  = isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ? map_deep( wp_unslash( $_POST['fields'] ), 'sanitize_text_field' ) : array();
		$fields  = array_intersect_key( $fields, array_flip( OWPM_CSV::editable_fields() ) );
		$changes = OWPM_Product_Service::prepare_changes( $product, $fields );
		if ( is_wp_error( $changes ) ) {
			OWPM_Utils::ajax_error( $changes->get_error_message() );
		}
		if ( ! empty( $changes['new'] ) ) {
			$saved = OWPM_Product_Service::apply_values( $product, $changes['new'] );
			if ( is_wp_error( $saved ) ) {
				OWPM_Utils::ajax_error( $saved->get_error_message() );
			}
			$product = wc_get_product( $product_id );
		}
		wp_send_json_success( array( 'message' => __( 'تغییرات ذخیره شد.', 'rado' ), 'product' => OWPM_Product_Service::serialize_product( $product ) ) );
	}


	/** ذخیره یکجای تمام ردیف‌های تغییرکرده در صفحه. */
	public static function save_products() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$items = isset( $_POST['items'] ) && is_array( $_POST['items'] ) ? map_deep( wp_unslash( $_POST['items'] ), 'sanitize_text_field' ) : array();
		if ( empty( $items ) ) {
			wp_send_json_success( array( 'saved' => array(), 'errors' => array(), 'message' => __( 'تغییری برای ذخیره وجود ندارد.', 'rado' ) ) );
		}
		$items = array_slice( $items, 0, 200 );
		$saved = array();
		$errors = array();
		$parents_to_sync = array();
		foreach ( $items as $item ) {
			$product_id = absint( $item['product_id'] ?? 0 );
			if ( ! $product_id || ! current_user_can( 'edit_post', $product_id ) ) {
				$errors[ $product_id ] = __( 'اجازه ویرایش این محصول را ندارید.', 'rado' );
				continue;
			}
			$product = wc_get_product( $product_id );
			if ( ! $product ) {
				$errors[ $product_id ] = __( 'محصول پیدا نشد.', 'rado' );
				continue;
			}
			$fields = isset( $item['fields'] ) && is_array( $item['fields'] ) ? array_intersect_key( $item['fields'], array_flip( OWPM_CSV::editable_fields() ) ) : array();
			$changes = OWPM_Product_Service::prepare_changes( $product, $fields );
			if ( is_wp_error( $changes ) ) {
				$errors[ $product_id ] = $changes->get_error_message();
				continue;
			}
			if ( ! empty( $changes['new'] ) ) {
				$result = OWPM_Product_Service::apply_values( $product, $changes['new'] );
				if ( is_wp_error( $result ) ) {
					$errors[ $product_id ] = $result->get_error_message();
					continue;
				}
			}
			$saved[] = $product_id;
		}
		/* translators: %d: number of saved rows. */
		wp_send_json_success( array( 'saved' => $saved, 'errors' => $errors, 'message' => sprintf( __( '%d ردیف ذخیره شد.', 'rado' ), count( $saved ) ) ) );
	}

	/** اعتبارسنجی و ساخت تنظیمات مشترک تغییر گروهی. */
	private static function bulk_price_input( $request ) {
		$operation = sanitize_key( $request['operation'] ?? '' );
		$mode      = sanitize_key( $request['mode'] ?? '' );
		$target    = sanitize_key( $request['target'] ?? '' );
		$amount    = OWPM_Utils::parse_decimal( $request['amount'] ?? '', false );
		$round_to  = absint( $request['round_to'] ?? 0 );
		$run_id    = sanitize_key( $request['run_id'] ?? '' );
		$rounding_options = array( 0, 10, 100, 1000, 10000, 100000 );

		if ( ! in_array( $operation, array( 'increase', 'decrease' ), true ) ) {
			OWPM_Utils::ajax_error( __( 'نوع عملیات تغییر قیمت معتبر نیست.', 'rado' ) );
		}
		if ( ! in_array( $mode, array( 'percent', 'fixed' ), true ) ) {
			OWPM_Utils::ajax_error( __( 'نوع محاسبه قیمت معتبر نیست.', 'rado' ) );
		}
		if ( ! in_array( $target, array( 'regular_price', 'sale_price', 'both' ), true ) ) {
			OWPM_Utils::ajax_error( __( 'قیمت هدف معتبر نیست.', 'rado' ) );
		}
		if ( is_wp_error( $amount ) || (float) $amount <= 0 ) {
			OWPM_Utils::ajax_error( __( 'مقدار افزایش یا کاهش باید یک عدد بزرگ‌تر از صفر باشد.', 'rado' ) );
		}
		if ( 'percent' === $mode && 'decrease' === $operation && (float) $amount > 100 ) {
			OWPM_Utils::ajax_error( __( 'کاهش درصدی نمی‌تواند بیشتر از ۱۰۰ درصد باشد.', 'rado' ) );
		}
		if ( ! in_array( $round_to, $rounding_options, true ) ) {
			OWPM_Utils::ajax_error( __( 'مقدار رند کردن قیمت معتبر نیست.', 'rado' ) );
		}
		if ( strlen( $run_id ) < 12 || strlen( $run_id ) > 80 ) {
			OWPM_Utils::ajax_error( __( 'شناسه اجرای تغییر گروهی معتبر نیست؛ صفحه را تازه‌سازی و دوباره تلاش کنید.', 'rado' ) );
		}

		$filters = array(
			'search'       => sanitize_text_field( $request['search'] ?? '' ),
			'type'         => sanitize_key( $request['type'] ?? '' ),
			'price_status' => sanitize_key( $request['price_status'] ?? '' ),
			'stock_status' => sanitize_key( $request['stock_status'] ?? '' ),
			'category'     => absint( $request['category'] ?? 0 ),
			'brand' => absint( $request['brand'] ?? 0 ),
			'brand_taxonomy' => sanitize_key( $request['brand_taxonomy'] ?? '' ),
			'status'       => sanitize_key( $request['status'] ?? '' ),
		);

		return array(
			'operation' => $operation,
			'mode'      => $mode,
			'target'    => $target,
			'amount'    => $amount,
			'round_to'  => $round_to,
			'run_id'    => $run_id,
			'filters'   => $filters,
			'signature' => md5( wp_json_encode( array( $operation, $mode, (string) $amount, $target, $round_to, $filters['search'], $filters['type'], $filters['price_status'], $filters['stock_status'], $filters['category'], $filters['status'], $filters['brand'], $filters['brand_taxonomy'] ) ) ),
		);
	}

	/**
	 * آماده‌سازی مرحله‌ای دامنه تغییر گروهی با Keyset Pagination.
	 *
	 * از نسخه 1.1.4.1 دیگر OFFSET/Page روی فروشگاه‌های بزرگ استفاده نمی‌شود.
	 * هر درخواست فقط محصولات با ID بزرگ‌تر از cursor قبلی را می‌خواند و COUNT
	 * کل دامنه فقط یک‌بار در شروع Job انجام می‌شود.
	 */
	public static function prepare_bulk_price() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$request  = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
		$input    = self::bulk_price_input( $request );
		$job_id   = absint( $request['job_id'] ?? 0 );
		$per_page = 250;

		if ( $job_id ) {
			$job = OWPM_Jobs::get_for_user( $job_id, 'bulk_price' );
			if ( is_wp_error( $job ) ) {
				self::send_job( $job );
			}
			$context = (array) $job['context'];
			if ( ! hash_equals( (string) ( $context['signature'] ?? '' ), $input['signature'] ) ) {
				OWPM_Utils::ajax_error( __( 'فیلترها یا تنظیمات تغییر گروهی با Job ثبت‌شده یکسان نیست.', 'rado' ) );
			}
			if ( ! in_array( $job['status'], array( 'preparing', 'prepared' ), true ) ) {
				OWPM_Utils::ajax_error( __( 'این Job دیگر در مرحله آماده‌سازی نیست.', 'rado' ) );
			}
		} else {
			try {
				$product_total = OWPM_Product_Service::count_filtered_products( $input['filters'] );
			} catch ( Throwable $exception ) {
				OWPM_Utils::ajax_error( __( 'شمارش محصولات مطابق فیلتر انجام نشد؛ تنظیمات فیلتر یا وضعیت دیتابیس را بررسی کنید.', 'rado' ) . ' ' . $exception->getMessage(), 500 );
			}
			$job = OWPM_Jobs::create(
				'bulk_price',
				array(
					'status'  => $product_total > 0 ? 'preparing' : 'prepared',
					'context' => array(
						'signature'          => $input['signature'],
						'run_id'             => $input['run_id'],
						'operation'          => $input['operation'],
						'mode'               => $input['mode'],
						'amount'             => (string) $input['amount'],
						'target'             => $input['target'],
						'round_to'           => $input['round_to'],
						'filters'            => $input['filters'],
						'prepare_keyset'     => '1.1.4.1-ostadno',
						'prepare_cursor'     => 0,
						'prepare_batch_no'   => 1,
						'product_total'      => $product_total,
						'prepared_products'  => 0,
						'target_total'       => 0,
						'prepare_batch'      => $per_page,
					),
					'total' => 0,
				)
			);
			if ( is_wp_error( $job ) ) {
				self::send_job( $job );
			}
		}

		if ( 'prepared' === $job['status'] ) {
			wp_send_json_success( self::format_bulk_prepare_response( $job ) );
		}

		if ( ! OWPM_Jobs::acquire_lock( $job['id'] ) ) {
			OWPM_Utils::ajax_error( __( 'یک بسته از همین عملیات در حال پردازش است؛ چند لحظه دیگر دوباره تلاش کنید.', 'rado' ), 409 );
		}

		$locked_job_id = absint( $job['id'] );
		$locked_error  = null;
		try {
			$job     = OWPM_Jobs::get( $locked_job_id );
			$context = (array) $job['context'];

			// Jobهای نیمه‌تمام 1.1.4 با OFFSET از ابتدا و با Keyset بازسازی می‌شوند؛
			// هیچ قیمت محصولی در مرحله preparing ذخیره نشده، پس این مهاجرت کاملاً امن است.
			if ( empty( $context['prepare_keyset'] ) ) {
				if ( ! OWPM_Jobs::clear_job_items( $locked_job_id ) ) {
					throw new RuntimeException( __( 'پاک‌سازی صف قدیمی تغییر قیمت برای مهاجرت به Keyset انجام نشد.', 'rado' ) );
				}
				$context['prepare_keyset']    = '1.1.4.1-ostadno';
				$context['prepare_cursor']    = 0;
				$context['prepare_batch_no']  = 1;
				$context['prepared_products'] = 0;
				$context['target_total']      = 0;
				$context['prepare_batch']     = $per_page;
				$context['product_total']     = OWPM_Product_Service::count_filtered_products( $input['filters'] );
				if ( ! OWPM_Jobs::update( $locked_job_id, array( 'context' => $context, 'total' => 0, 'status' => $context['product_total'] ? 'preparing' : 'prepared' ) ) ) {
					throw new RuntimeException( __( 'ثبت مهاجرت Job تغییر قیمت انجام نشد.', 'rado' ) );
				}
				$job = OWPM_Jobs::get( $locked_job_id );
				if ( 'prepared' === $job['status'] ) {
					// دامنه خالی است و نیازی به Query دیگر ندارد.
				} else {
					$context = (array) $job['context'];
				}
			}

			if ( 'prepared' !== $job['status'] ) {
				$cursor   = absint( $context['prepare_cursor'] ?? 0 );
				$batch_no = max( 1, absint( $context['prepare_batch_no'] ?? 1 ) );
				$batch    = OWPM_Product_Service::query_product_ids_keyset( $input['filters'], $cursor, $per_page );
				$product_ids = (array) $batch['ids'];
				$targets     = OWPM_Product_Service::expand_bulk_price_targets( $product_ids );

				// Retry-safe: تا زمانی که context جلو نرفته، همان batch_no دوباره ساخته می‌شود.
				if ( ! OWPM_Jobs::delete_batch_items( $locked_job_id, $batch_no ) ) {
					throw new RuntimeException( __( 'پاک‌سازی بسته قبلی برای ادامه امن عملیات انجام نشد.', 'rado' ) );
				}
				if ( ! OWPM_Jobs::add_bulk_targets( $locked_job_id, $batch_no, $targets ) ) {
					throw new RuntimeException( __( 'ثبت محصولات در صف تغییر قیمت انجام نشد.', 'rado' ) );
				}

				$product_total      = absint( $context['product_total'] ?? 0 );
				$prepared_products  = min( $product_total, absint( $context['prepared_products'] ?? 0 ) + count( $product_ids ) );
				$target_total       = absint( $context['target_total'] ?? 0 ) + count( $targets );
				$done               = empty( $product_ids ) || ! empty( $batch['done'] ) || ( $product_total > 0 && $prepared_products >= $product_total );
				$context['prepare_cursor']    = absint( $batch['last_id'] ?? $cursor );
				$context['prepare_batch_no']  = $done ? $batch_no : $batch_no + 1;
				$context['prepared_products'] = $prepared_products;
				$context['target_total']      = $target_total;
				$context['prepare_batch']     = $per_page;
				$context['last_activity']     = time();

				if ( ! OWPM_Jobs::update(
					$locked_job_id,
					array(
						'status'  => $done ? 'prepared' : 'preparing',
						'context' => $context,
						'total'   => $target_total,
					)
				) ) {
					throw new RuntimeException( __( 'ثبت وضعیت آماده‌سازی تغییر گروهی انجام نشد.', 'rado' ) );
				}
				$job = OWPM_Jobs::get( $locked_job_id );
			}
		} catch ( Throwable $exception ) {
			$locked_error = $exception;
		} finally {
			OWPM_Jobs::release_lock( $locked_job_id );
		}

		if ( $locked_error ) {
			OWPM_Utils::ajax_error( $locked_error->getMessage(), 500 );
		}
		wp_send_json_success( self::format_bulk_prepare_response( $job ) );
	}

	/** پاسخ سبک مرحله آماده‌سازی برای حلقه AJAX. */
	private static function format_bulk_prepare_response( $job ) {
		$context           = (array) $job['context'];
		$product_total     = absint( $context['product_total'] ?? 0 );
		$prepared_products = absint( $context['prepared_products'] ?? 0 );
		return array(
			'job_id'            => absint( $job['id'] ),
			'total'             => $product_total,
			'target_total'      => absint( $job['total'] ),
			'prepared_products' => $prepared_products,
			'prepare_cursor'    => absint( $context['prepare_cursor'] ?? 0 ),
			'prepare_batch_no'  => absint( $context['prepare_batch_no'] ?? 1 ),
			'prepared'          => 'prepared' === $job['status'],
			'progress'          => $product_total > 0 ? min( 100, round( ( $prepared_products / $product_total ) * 100 ) ) : ( 'prepared' === $job['status'] ? 100 : 0 ),
		);
	}

	/**
	 * Dry Run کامل کل دامنه تغییر گروهی.
	 *
	 * همه Targetها قبل از نمایش دکمه تأیید، Batch به Batch محاسبه می‌شوند. در این
	 * مرحله هیچ WC_Product::save() اجرا نمی‌شود؛ فقط old/new و نتیجه اعتبارسنجی در
	 * Job ثبت می‌شود تا کاربر بداند چند مورد قابل اعمال، بدون تغییر یا خطادار است.
	 */
	public static function validate_bulk_price() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$request = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
		$input   = self::bulk_price_input( $request );
		$job_id  = absint( $request['job_id'] ?? 0 );
		$job     = OWPM_Jobs::get_for_user( $job_id, 'bulk_price' );
		if ( is_wp_error( $job ) ) {
			self::send_job( $job );
		}
		$context = (array) $job['context'];
		if ( ! hash_equals( (string) ( $context['signature'] ?? '' ), $input['signature'] ) ) {
			OWPM_Utils::ajax_error( __( 'فیلترها یا تنظیمات Dry Run با Job آماده‌شده یکسان نیست.', 'rado' ) );
		}
		if ( ! in_array( $job['status'], array( 'prepared', 'validating', 'review' ), true ) ) {
			OWPM_Utils::ajax_error( __( 'این Job در مرحله بررسی پیش از ذخیره نیست.', 'rado' ) );
		}
		if ( 'review' === $job['status'] ) {
			wp_send_json_success( self::format_bulk_validate_response( $job ) );
		}
		if ( ! OWPM_Jobs::acquire_lock( $job['id'] ) ) {
			OWPM_Utils::ajax_error( __( 'یک بسته Dry Run از همین عملیات در حال اجراست؛ چند لحظه دیگر دوباره تلاش کنید.', 'rado' ), 409 );
		}

		$locked_job_id = absint( $job['id'] );
		$locked_error  = null;
		try {
			$job     = OWPM_Jobs::get( $job['id'] );
			$context = (array) $job['context'];
			if ( empty( $context['dry_run_initialized'] ) ) {
				if ( ! OWPM_Jobs::normalize_bulk_price_validation_queue( $job['id'] ) ) {
					throw new RuntimeException( __( 'آماده‌سازی صف Dry Run انجام نشد.', 'rado' ) );
				}
				$context['dry_run_initialized'] = 1;
				$context['dry_run_version']     = '1.1.4';
				if ( ! OWPM_Jobs::update( $job['id'], array( 'status' => 'validating', 'context' => $context ) ) ) {
					throw new RuntimeException( __( 'شروع Dry Run در پایگاه داده ثبت نشد.', 'rado' ) );
				}
			}

			$items = OWPM_Jobs::get_bulk_price_validation_items( $job['id'], 100 );
			OWPM_Product_Service::prime_product_caches( array_column( $items, 'product_id' ) );
			foreach ( $items as $item ) {
				self::validate_bulk_price_item( $item, $input );
			}

			$counts  = OWPM_Jobs::bulk_price_validation_counts( $job['id'] );
			$checked = $counts['ready'] + $counts['error'] + $counts['skipped'];
			$done    = 0 === $counts['queued'];
			$context = (array) OWPM_Jobs::get( $job['id'] )['context'];
			$context['checked']       = $checked;
			$context['ready']         = $counts['ready'];
			$context['errors']        = $counts['error'];
			$context['unchanged']     = $counts['skipped'];
			$context['dry_run_done']  = $done ? 1 : 0;
			$context['last_activity'] = time();
			if ( ! OWPM_Jobs::update(
				$job['id'],
				array(
					'status'  => $done ? 'review' : 'validating',
					'context' => $context,
					'failed'  => $counts['error'],
					'skipped' => $counts['skipped'],
				)
			) ) {
				throw new RuntimeException( __( 'ثبت نتیجه Dry Run انجام نشد.', 'rado' ) );
			}
			$job = OWPM_Jobs::get( $locked_job_id );
		} catch ( Throwable $exception ) {
			$locked_error = $exception;
		} finally {
			OWPM_Jobs::release_lock( $locked_job_id );
		}

		if ( $locked_error ) {
			OWPM_Utils::ajax_error( $locked_error->getMessage(), 500 );
		}
		wp_send_json_success( self::format_bulk_validate_response( $job ) );
	}

	/** Dry Run یک Target بدون هیچ ذخیره‌ای روی محصول. */
	private static function validate_bulk_price_item( $item, $input ) {
		$product_id = absint( $item['product_id'] ?? 0 );
		if ( ! $product_id || ! current_user_can( 'edit_post', $product_id ) ) {
			OWPM_Jobs::update_item( $item['id'], 'error', __( 'اجازه ویرایش این محصول وجود ندارد.', 'rado' ) );
			return;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			OWPM_Jobs::update_item( $item['id'], 'error', __( 'محصول یا تنوع دیگر وجود ندارد.', 'rado' ) );
			return;
		}
		$values = OWPM_Product_Service::prepare_bulk_price_values( $product, $input['operation'], $input['mode'], $input['amount'], $input['target'], $input['round_to'] );
		if ( is_wp_error( $values ) ) {
			OWPM_Jobs::update_item( $item['id'], 'error', $values->get_error_message() );
			return;
		}
		if ( empty( $values ) ) {
			OWPM_Jobs::update_item( $item['id'], 'skipped', __( 'قیمت قابل تغییری وجود ندارد یا نتیجه با مقدار فعلی یکسان است.', 'rado' ) );
			return;
		}
		$old_values = array();
		foreach ( array_keys( $values ) as $field ) {
			$old_values[ $field ] = 'regular_price' === $field ? $product->get_regular_price( 'edit' ) : $product->get_sale_price( 'edit' );
		}
		if ( ! OWPM_Jobs::update_item_payload( $item['id'], 'ready', __( 'Dry Run تأیید شد؛ هنوز ذخیره نشده است.', 'rado' ), $old_values, $values ) ) {
			OWPM_Jobs::update_item( $item['id'], 'error', __( 'ثبت پیش‌نمایش قیمت در Job ناموفق بود.', 'rado' ) );
		}
	}

	/** پاسخ سبک Dry Run برای Progress و خلاصه قبل از تأیید. */
	private static function format_bulk_validate_response( $job ) {
		$context = (array) $job['context'];
		$total   = absint( $job['total'] );
		$checked = absint( $context['checked'] ?? 0 );
		return array(
			'job_id'       => absint( $job['id'] ),
			'total'        => $total,
			'product_total'=> absint( $context['product_total'] ?? 0 ),
			'checked'      => $checked,
			'ready'        => absint( $context['ready'] ?? 0 ),
			'errors'       => absint( $context['errors'] ?? 0 ),
			'unchanged'    => absint( $context['unchanged'] ?? 0 ),
			'validated'    => 'review' === $job['status'],
			'progress'     => $total > 0 ? min( 100, round( ( $checked / $total ) * 100 ) ) : 100,
		);
	}

	/** اعمال مرحله‌ای و Resumeable تغییر گروهی پس از تأیید صریح کاربر. */
	public static function bulk_price() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$request = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
		$input   = self::bulk_price_input( $request );
		$job_id  = absint( $request['job_id'] ?? 0 );
		if ( '1' !== (string) ( $request['confirmed'] ?? '' ) ) {
			OWPM_Utils::ajax_error( __( 'برای ذخیره قیمت‌ها باید ابتدا پیش‌نمایش را بررسی و تأیید کنید.', 'rado' ) );
		}
		$job = OWPM_Jobs::get_for_user( $job_id, 'bulk_price' );
		if ( is_wp_error( $job ) ) {
			self::send_job( $job );
		}
		$context = (array) $job['context'];
		if ( ! hash_equals( (string) ( $context['signature'] ?? '' ), $input['signature'] ) ) {
			OWPM_Utils::ajax_error( __( 'فیلترها یا تنظیمات عملیات با Job آماده‌شده یکسان نیست.', 'rado' ) );
		}
		if ( ! in_array( $job['status'], array( 'review', 'applying', 'completed' ), true ) ) {
			OWPM_Utils::ajax_error( __( 'دامنه تغییر گروهی هنوز کامل آماده نشده است.', 'rado' ) );
		}
		if ( 'completed' === $job['status'] ) {
			wp_send_json_success( self::format_bulk_apply_response( $job, 0, array() ) );
		}
		if ( ! OWPM_Jobs::acquire_lock( $job['id'] ) ) {
			OWPM_Utils::ajax_error( __( 'یک بسته از همین عملیات در حال اجراست؛ چند لحظه دیگر دوباره تلاش کنید.', 'rado' ), 409 );
		}

		$locked_job_id = absint( $job['id'] );
		$locked_error  = null;
		$batch_errors = array();
		$batch_processed = 0;
		$changed_ids = array();
		$parent_ids  = array();
		try {
			if ( 'review' === $job['status'] ) {
				if ( ! OWPM_Jobs::update( $job['id'], array( 'status' => 'applying' ) ) ) {
					throw new RuntimeException( __( 'شروع Job تغییر قیمت در پایگاه داده ثبت نشد.', 'rado' ) );
				}
			}
			$items = OWPM_Jobs::get_bulk_price_items( $job['id'], 75 );
			OWPM_Product_Service::prime_product_caches( array_column( $items, 'product_id' ) );
			foreach ( $items as $item ) {
				++$batch_processed;
				$result = self::process_bulk_price_item( $item, $input );
				if ( is_wp_error( $result ) ) {
					if ( 'bulk_item_finalize_failed' !== $result->get_error_code() ) {
						OWPM_Jobs::update_item( $item['id'], 'error', $result->get_error_message() );
					}
					$batch_errors[] = sprintf( '#%d: %s', absint( $item['product_id'] ), $result->get_error_message() );
					continue;
				}
				if ( ! empty( $result['changed_id'] ) ) {
					$changed_ids[] = absint( $result['changed_id'] );
				}
				if ( ! empty( $result['parent_id'] ) ) {
					$parent_ids[] = absint( $result['parent_id'] );
				}
			}

			$finished = OWPM_Product_Service::finish_bulk_price_batch( $changed_ids, $parent_ids );
			if ( is_wp_error( $finished ) ) {
				$batch_errors[] = $finished->get_error_message();
			}

			// یک GROUP BY به‌جای پنج COUNT مجزا؛ روی Jobهای بزرگ فشار دیتابیس کمتر است.
			$status_counts = OWPM_Jobs::bulk_price_validation_counts( $locked_job_id );
			$ready      = absint( $status_counts['ready'] ?? 0 );
			$processing = absint( $status_counts['processing'] ?? 0 );
			$succeeded  = absint( $status_counts['applied'] ?? 0 );
			$failed     = absint( $status_counts['error'] ?? 0 );
			$skipped    = absint( $status_counts['skipped'] ?? 0 );
			$processed  = $succeeded + $failed + $skipped;
			$done       = 0 === $ready && 0 === $processing;
			$context    = (array) OWPM_Jobs::get( $job['id'] )['context'];
			$context['applied']      = $succeeded;
			$context['errors']       = $failed;
			$context['unchanged']    = $skipped;
			$context['last_activity']= time();
			OWPM_Jobs::update(
				$job['id'],
				array(
					'status'    => $done ? 'completed' : 'applying',
					'context'   => $context,
					'processed' => $processed,
					'succeeded' => $succeeded,
					'failed'    => $failed,
					'skipped'   => $skipped,
				)
			);
			$job = OWPM_Jobs::get( $locked_job_id );
		} catch ( Throwable $exception ) {
			$locked_error = $exception;
		} finally {
			OWPM_Jobs::release_lock( $locked_job_id );
		}

		if ( $locked_error ) {
			OWPM_Utils::ajax_error( $locked_error->getMessage(), 500 );
		}
		wp_send_json_success( self::format_bulk_apply_response( $job, $batch_processed, $batch_errors ) );
	}

	/**
	 * پردازش idempotent یک Target.
	 *
	 * اگر ارتباط بعد از ذخیره محصول و قبل از ثبت applied قطع شود، آیتم processing
	 * باقی می‌ماند. در Retry قیمت فعلی با Snapshot جدید مقایسه می‌شود؛ اگر قبلاً
	 * اعمال شده باشد فقط وضعیت نهایی ثبت می‌شود و افزایش/کاهش دوباره اجرا نمی‌شود.
	 */
	private static function process_bulk_price_item( $item, $input ) {
		$product_id = absint( $item['product_id'] ?? 0 );
		if ( ! $product_id || ! current_user_can( 'edit_post', $product_id ) ) {
			OWPM_Jobs::update_item( $item['id'], 'skipped', __( 'اجازه ویرایش این محصول وجود ندارد.', 'rado' ) );
			return array();
		}
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			OWPM_Jobs::update_item( $item['id'], 'skipped', __( 'محصول دیگر وجود ندارد.', 'rado' ) );
			return array();
		}

		$old_values = (array) json_decode( $item['old_values'] ?: '{}', true );
		$new_values = (array) json_decode( $item['new_values'] ?: '{}', true );

		// سازگاری با Jobهای در حال اجرای 1.1.3: فقط اگر Snapshot قبلی وجود ندارد محاسبه می‌شود.
		if ( empty( $new_values ) ) {
			$values = OWPM_Product_Service::prepare_bulk_price_values( $product, $input['operation'], $input['mode'], $input['amount'], $input['target'], $input['round_to'] );
			if ( is_wp_error( $values ) ) {
				return $values;
			}
			if ( empty( $values ) ) {
				OWPM_Jobs::update_item( $item['id'], 'skipped', __( 'قیمت قابل تغییری برای این محصول وجود ندارد.', 'rado' ) );
				return array();
			}
			foreach ( array_keys( $values ) as $field ) {
				$old_values[ $field ] = 'regular_price' === $field ? $product->get_regular_price( 'edit' ) : $product->get_sale_price( 'edit' );
			}
			$new_values = $values;
		}

		$current = array();
		foreach ( array_keys( $new_values ) as $field ) {
			$current[ $field ] = 'regular_price' === $field ? $product->get_regular_price( 'edit' ) : $product->get_sale_price( 'edit' );
		}
		if ( self::bulk_values_equal( $current, $new_values ) ) {
			OWPM_Jobs::update_item( $item['id'], 'applied', __( 'تغییر در اجرای قبلی ذخیره شده بود؛ بدون اجرای دوباره تأیید شد.', 'rado' ) );
			return array(
				'changed_id' => $product_id,
				'parent_id'  => $product->is_type( 'variation' ) ? $product->get_parent_id() : 0,
			);
		}
		if ( ! self::bulk_values_equal( $current, $old_values ) ) {
			return new WP_Error( 'bulk_price_conflict', __( 'قیمت محصول بعد از Dry Run تغییر کرده است؛ برای جلوگیری از بازنویسی اشتباه، این مورد رد شد.', 'rado' ) );
		}

		// پیش از save وضعیت processing و Snapshot قطعی می‌شود تا Retry idempotent بماند.
		if ( ! OWPM_Jobs::update_item_payload( $item['id'], 'processing', __( 'در حال ذخیره از مسیر رسمی WooCommerce…', 'rado' ), $old_values, $new_values ) ) {
			return new WP_Error( 'bulk_item_snapshot_failed', __( 'ثبت وضعیت امن قبل از ذخیره انجام نشد.', 'rado' ) );
		}

		$result = OWPM_Product_Service::apply_bulk_price_values( $product, $new_values );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( ! OWPM_Jobs::update_item( $item['id'], 'applied', __( 'قیمت با CRUD رسمی WooCommerce بروزرسانی شد.', 'rado' ) ) ) {
			// محصول ذخیره شده اما وضعیت آیتم نه؛ Retry بعدی با مقایسه new_values آن را تشخیص می‌دهد.
			return new WP_Error( 'bulk_item_finalize_failed', __( 'قیمت ذخیره شد اما ثبت وضعیت Job کامل نشد؛ ادامه عملیات دوباره این مورد را تغییر نخواهد داد.', 'rado' ) );
		}
		return array(
			'changed_id' => $product_id,
			'parent_id'  => $product->is_type( 'variation' ) ? $product->get_parent_id() : 0,
		);
	}

	/** مقایسه Snapshot قیمت با نرمال‌سازی اعشار ووکامرس. */
	private static function bulk_values_equal( $left, $right ) {
		foreach ( (array) $right as $field => $value ) {
			if ( ! array_key_exists( $field, (array) $left ) ) {
				return false;
			}
			if ( (string) wc_format_decimal( $left[ $field ], wc_get_price_decimals() ) !== (string) wc_format_decimal( $value, wc_get_price_decimals() ) ) {
				return false;
			}
		}
		return true;
	}

	/** پاسخ استاندارد اجرای Bulk Job. */
	private static function format_bulk_apply_response( $job, $batch_processed, $errors ) {
		$total     = absint( $job['total'] );
		$processed = absint( $job['processed'] );
		return array(
			'job_id'             => absint( $job['id'] ),
			'total'              => $total,
			'processed_products' => absint( $batch_processed ),
			'processed_total'    => $processed,
			'changed'            => absint( $job['succeeded'] ),
			'skipped'            => absint( $job['skipped'] ),
			'failed'             => absint( $job['failed'] ),
			'errors'             => array_slice( (array) $errors, 0, 20 ),
			'done'               => 'completed' === $job['status'],
			'progress'           => $total > 0 ? min( 100, round( ( $processed / $total ) * 100 ) ) : 100,
		);
	}

	/** لغو پیش‌نمایش/آماده‌سازی؛ چون هنوز قیمتی ذخیره نشده فقط Job بسته می‌شود. */
	public static function cancel_bulk_price() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$job_id = absint( wp_unslash( $_POST['job_id'] ?? 0 ) );
		if ( ! $job_id ) {
			wp_send_json_success( array( 'cancelled' => true ) );
		}
		$job = OWPM_Jobs::get_for_user( $job_id, 'bulk_price' );
		if ( is_wp_error( $job ) ) {
			self::send_job( $job );
		}
		if ( in_array( $job['status'], array( 'preparing', 'prepared', 'validating', 'review' ), true ) ) {
			OWPM_Jobs::update( $job['id'], array( 'status' => 'cancelled' ) );
		}
		wp_send_json_success( array( 'cancelled' => true ) );
	}


	/** اعتبارسنجی ورودی تغییر گروهی وضعیت موجودی. */
	private static function bulk_stock_input( $request ) {
		$target_status = sanitize_key( $request['target_status'] ?? '' );
		$run_id        = sanitize_key( $request['run_id'] ?? '' );
		if ( ! in_array( $target_status, array( 'instock', 'outofstock' ), true ) ) {
			OWPM_Utils::ajax_error( __( 'وضعیت مقصد موجودی معتبر نیست.', 'rado' ) );
		}
		if ( strlen( $run_id ) < 12 || strlen( $run_id ) > 80 ) {
			OWPM_Utils::ajax_error( __( 'شناسه اجرای تغییر گروهی موجودی معتبر نیست؛ صفحه را تازه‌سازی و دوباره تلاش کنید.', 'rado' ) );
		}
		$filters = array(
			'search'         => sanitize_text_field( $request['search'] ?? '' ),
			'type'           => sanitize_key( $request['type'] ?? '' ),
			'price_status'   => sanitize_key( $request['price_status'] ?? '' ),
			'stock_status'   => sanitize_key( $request['stock_status'] ?? '' ),
			'category'       => absint( $request['category'] ?? 0 ),
			'brand'          => absint( $request['brand'] ?? 0 ),
			'brand_taxonomy' => sanitize_key( $request['brand_taxonomy'] ?? '' ),
			'status'         => sanitize_key( $request['status'] ?? '' ),
		);
		return array(
			'target_status' => $target_status,
			'run_id'        => $run_id,
			'filters'       => $filters,
			'signature'     => md5( wp_json_encode( array( $target_status, $filters['search'], $filters['type'], $filters['price_status'], $filters['stock_status'], $filters['category'], $filters['status'], $filters['brand'], $filters['brand_taxonomy'] ) ) ),
		);
	}

	/** آماده‌سازی مرحله‌ای دامنه تغییر گروهی موجودی با Keyset Pagination. */
	public static function prepare_bulk_stock() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$request  = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
		$input    = self::bulk_stock_input( $request );
		$job_id   = absint( $request['job_id'] ?? 0 );
		$per_page = 250;

		if ( $job_id ) {
			$job = OWPM_Jobs::get_for_user( $job_id, 'bulk_stock' );
			if ( is_wp_error( $job ) ) { self::send_job( $job ); }
			$context = (array) $job['context'];
			if ( ! hash_equals( (string) ( $context['signature'] ?? '' ), $input['signature'] ) ) {
				OWPM_Utils::ajax_error( __( 'فیلترها یا تنظیمات تغییر گروهی موجودی با Job ثبت‌شده یکسان نیست.', 'rado' ) );
			}
			if ( ! in_array( $job['status'], array( 'preparing', 'prepared' ), true ) ) {
				OWPM_Utils::ajax_error( __( 'این Job دیگر در مرحله آماده‌سازی نیست.', 'rado' ) );
			}
		} else {
			try {
				$product_total = OWPM_Product_Service::count_filtered_products( $input['filters'] );
			} catch ( Throwable $exception ) {
				OWPM_Utils::ajax_error( __( 'شمارش محصولات مطابق فیلتر انجام نشد.', 'rado' ) . ' ' . $exception->getMessage(), 500 );
			}
			$job = OWPM_Jobs::create(
				'bulk_stock',
				array(
					'status'  => $product_total > 0 ? 'preparing' : 'prepared',
					'context' => array(
						'signature'          => $input['signature'],
						'run_id'             => $input['run_id'],
						'target_status'      => $input['target_status'],
						'filters'            => $input['filters'],
						'prepare_keyset'     => '1.1.4.3-ostadno-stock',
						'prepare_cursor'     => 0,
						'prepare_batch_no'   => 1,
						'product_total'      => $product_total,
						'prepared_products'  => 0,
						'target_total'       => 0,
						'prepare_batch'      => $per_page,
					),
					'total' => 0,
				)
			);
			if ( is_wp_error( $job ) ) { self::send_job( $job ); }
		}

		if ( 'prepared' === $job['status'] ) {
			wp_send_json_success( self::format_bulk_prepare_response( $job ) );
		}
		if ( ! OWPM_Jobs::acquire_lock( $job['id'] ) ) {
			OWPM_Utils::ajax_error( __( 'یک بسته از همین عملیات در حال پردازش است؛ چند لحظه دیگر دوباره تلاش کنید.', 'rado' ), 409 );
		}
		$locked_job_id = absint( $job['id'] );
		$locked_error  = null;
		try {
			$job     = OWPM_Jobs::get( $locked_job_id );
			$context = (array) $job['context'];
			if ( 'prepared' !== $job['status'] ) {
				$cursor      = absint( $context['prepare_cursor'] ?? 0 );
				$batch_no    = max( 1, absint( $context['prepare_batch_no'] ?? 1 ) );
				$batch       = OWPM_Product_Service::query_product_ids_keyset( $input['filters'], $cursor, $per_page );
				$product_ids = (array) $batch['ids'];
				$targets     = OWPM_Product_Service::expand_bulk_stock_targets( $product_ids );
				if ( ! OWPM_Jobs::delete_batch_items( $locked_job_id, $batch_no ) ) {
					throw new RuntimeException( __( 'پاک‌سازی بسته قبلی موجودی برای ادامه امن عملیات انجام نشد.', 'rado' ) );
				}
				if ( ! OWPM_Jobs::add_bulk_targets( $locked_job_id, $batch_no, $targets ) ) {
					throw new RuntimeException( __( 'ثبت محصولات در صف تغییر موجودی انجام نشد.', 'rado' ) );
				}
				$product_total     = absint( $context['product_total'] ?? 0 );
				$prepared_products = min( $product_total, absint( $context['prepared_products'] ?? 0 ) + count( $product_ids ) );
				$target_total      = absint( $context['target_total'] ?? 0 ) + count( $targets );
				$done              = empty( $product_ids ) || ! empty( $batch['done'] ) || ( $product_total > 0 && $prepared_products >= $product_total );
				$context['prepare_cursor']    = absint( $batch['last_id'] ?? $cursor );
				$context['prepare_batch_no']  = $done ? $batch_no : $batch_no + 1;
				$context['prepared_products'] = $prepared_products;
				$context['target_total']      = $target_total;
				$context['prepare_batch']     = $per_page;
				$context['last_activity']     = time();
				if ( ! OWPM_Jobs::update( $locked_job_id, array( 'status' => $done ? 'prepared' : 'preparing', 'context' => $context, 'total' => $target_total ) ) ) {
					throw new RuntimeException( __( 'ثبت وضعیت آماده‌سازی تغییر موجودی انجام نشد.', 'rado' ) );
				}
				$job = OWPM_Jobs::get( $locked_job_id );
			}
		} catch ( Throwable $exception ) {
			$locked_error = $exception;
		} finally {
			OWPM_Jobs::release_lock( $locked_job_id );
		}
		if ( $locked_error ) { OWPM_Utils::ajax_error( $locked_error->getMessage(), 500 ); }
		wp_send_json_success( self::format_bulk_prepare_response( $job ) );
	}

	/** Dry Run کامل تغییر گروهی موجودی؛ بدون ذخیره روی محصول. */
	public static function validate_bulk_stock() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$request = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
		$input   = self::bulk_stock_input( $request );
		$job_id  = absint( $request['job_id'] ?? 0 );
		$job     = OWPM_Jobs::get_for_user( $job_id, 'bulk_stock' );
		if ( is_wp_error( $job ) ) { self::send_job( $job ); }
		$context = (array) $job['context'];
		if ( ! hash_equals( (string) ( $context['signature'] ?? '' ), $input['signature'] ) ) {
			OWPM_Utils::ajax_error( __( 'فیلترها یا تنظیمات Dry Run موجودی با Job آماده‌شده یکسان نیست.', 'rado' ) );
		}
		if ( ! in_array( $job['status'], array( 'prepared', 'validating', 'review' ), true ) ) {
			OWPM_Utils::ajax_error( __( 'این Job در مرحله بررسی پیش از ذخیره نیست.', 'rado' ) );
		}
		if ( 'review' === $job['status'] ) { wp_send_json_success( self::format_bulk_validate_response( $job ) ); }
		if ( ! OWPM_Jobs::acquire_lock( $job['id'] ) ) {
			OWPM_Utils::ajax_error( __( 'یک بسته Dry Run از همین عملیات در حال اجراست؛ چند لحظه دیگر دوباره تلاش کنید.', 'rado' ), 409 );
		}
		$locked_job_id = absint( $job['id'] );
		$locked_error  = null;
		try {
			$job     = OWPM_Jobs::get( $locked_job_id );
			$context = (array) $job['context'];
			if ( empty( $context['dry_run_initialized'] ) ) {
				if ( ! OWPM_Jobs::normalize_bulk_price_validation_queue( $job['id'] ) ) {
					throw new RuntimeException( __( 'آماده‌سازی صف Dry Run موجودی انجام نشد.', 'rado' ) );
				}
				$context['dry_run_initialized'] = 1;
				$context['dry_run_version']     = '1.1.4.3-stock';
				if ( ! OWPM_Jobs::update( $job['id'], array( 'status' => 'validating', 'context' => $context ) ) ) {
					throw new RuntimeException( __( 'شروع Dry Run موجودی در پایگاه داده ثبت نشد.', 'rado' ) );
				}
			}
			$items = OWPM_Jobs::get_bulk_price_validation_items( $job['id'], 125 );
			OWPM_Product_Service::prime_product_caches( array_column( $items, 'product_id' ) );
			foreach ( $items as $item ) { self::validate_bulk_stock_item( $item, $input ); }
			$counts  = OWPM_Jobs::bulk_price_validation_counts( $job['id'] );
			$checked = $counts['ready'] + $counts['error'] + $counts['skipped'];
			$done    = 0 === $counts['queued'];
			$context = (array) OWPM_Jobs::get( $job['id'] )['context'];
			$context['checked']       = $checked;
			$context['ready']         = $counts['ready'];
			$context['errors']        = $counts['error'];
			$context['unchanged']     = $counts['skipped'];
			$context['dry_run_done']  = $done ? 1 : 0;
			$context['last_activity'] = time();
			if ( ! OWPM_Jobs::update( $job['id'], array( 'status' => $done ? 'review' : 'validating', 'context' => $context, 'failed' => $counts['error'], 'skipped' => $counts['skipped'] ) ) ) {
				throw new RuntimeException( __( 'ثبت نتیجه Dry Run موجودی انجام نشد.', 'rado' ) );
			}
			$job = OWPM_Jobs::get( $locked_job_id );
		} catch ( Throwable $exception ) {
			$locked_error = $exception;
		} finally {
			OWPM_Jobs::release_lock( $locked_job_id );
		}
		if ( $locked_error ) { OWPM_Utils::ajax_error( $locked_error->getMessage(), 500 ); }
		wp_send_json_success( self::format_bulk_validate_response( $job ) );
	}

	/** Dry Run یک Target موجودی. */
	private static function validate_bulk_stock_item( $item, $input ) {
		$product_id = absint( $item['product_id'] ?? 0 );
		if ( ! $product_id || ! current_user_can( 'edit_post', $product_id ) ) {
			OWPM_Jobs::update_item( $item['id'], 'error', __( 'اجازه ویرایش این محصول وجود ندارد.', 'rado' ) ); return;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product ) { OWPM_Jobs::update_item( $item['id'], 'error', __( 'محصول یا تنوع دیگر وجود ندارد.', 'rado' ) ); return; }
		$current = (string) $product->get_stock_status( 'edit' );
		$target  = (string) $input['target_status'];
		if ( $current === $target ) {
			OWPM_Jobs::update_item( $item['id'], 'skipped', __( 'وضعیت موجودی از قبل همین مقدار است.', 'rado' ) ); return;
		}
		$old_values = array( 'stock_status' => $current );
		$new_values = array( 'stock_status' => $target );
		if ( ! OWPM_Jobs::update_item_payload( $item['id'], 'ready', __( 'Dry Run موجودی تأیید شد؛ هنوز ذخیره نشده است.', 'rado' ), $old_values, $new_values ) ) {
			OWPM_Jobs::update_item( $item['id'], 'error', __( 'ثبت پیش‌نمایش موجودی در Job ناموفق بود.', 'rado' ) );
		}
	}

	/** اعمال مرحله‌ای تغییر گروهی وضعیت موجودی. */
	public static function bulk_stock() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$request = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
		$input   = self::bulk_stock_input( $request );
		$job_id  = absint( $request['job_id'] ?? 0 );
		if ( '1' !== (string) ( $request['confirmed'] ?? '' ) ) {
			OWPM_Utils::ajax_error( __( 'برای ذخیره وضعیت موجودی باید ابتدا Dry Run را بررسی و تأیید کنید.', 'rado' ) );
		}
		$job = OWPM_Jobs::get_for_user( $job_id, 'bulk_stock' );
		if ( is_wp_error( $job ) ) { self::send_job( $job ); }
		$context = (array) $job['context'];
		if ( ! hash_equals( (string) ( $context['signature'] ?? '' ), $input['signature'] ) ) {
			OWPM_Utils::ajax_error( __( 'فیلترها یا تنظیمات عملیات موجودی با Job آماده‌شده یکسان نیست.', 'rado' ) );
		}
		if ( ! in_array( $job['status'], array( 'review', 'applying', 'completed' ), true ) ) {
			OWPM_Utils::ajax_error( __( 'دامنه تغییر موجودی هنوز کامل آماده نشده است.', 'rado' ) );
		}
		if ( 'completed' === $job['status'] ) { wp_send_json_success( self::format_bulk_apply_response( $job, 0, array() ) ); }
		if ( ! OWPM_Jobs::acquire_lock( $job['id'] ) ) {
			OWPM_Utils::ajax_error( __( 'یک بسته از همین عملیات در حال اجراست؛ چند لحظه دیگر دوباره تلاش کنید.', 'rado' ), 409 );
		}
		$locked_job_id   = absint( $job['id'] );
		$locked_error    = null;
		$batch_errors    = array();
		$batch_processed = 0;
		$parent_ids      = array();
		try {
			if ( 'review' === $job['status'] && ! OWPM_Jobs::update( $job['id'], array( 'status' => 'applying' ) ) ) {
				throw new RuntimeException( __( 'شروع Job تغییر موجودی در پایگاه داده ثبت نشد.', 'rado' ) );
			}
			$items = OWPM_Jobs::get_bulk_price_items( $job['id'], 100 );
			OWPM_Product_Service::prime_product_caches( array_column( $items, 'product_id' ) );
			foreach ( $items as $item ) {
				++$batch_processed;
				$result = self::process_bulk_stock_item( $item, $input );
				if ( is_wp_error( $result ) ) {
					if ( 'bulk_stock_finalize_failed' !== $result->get_error_code() ) { OWPM_Jobs::update_item( $item['id'], 'error', $result->get_error_message() ); }
					$batch_errors[] = sprintf( '#%d: %s', absint( $item['product_id'] ), $result->get_error_message() );
					continue;
				}
				if ( ! empty( $result['parent_id'] ) ) { $parent_ids[] = absint( $result['parent_id'] ); }
			}
			$finished = OWPM_Product_Service::finish_bulk_stock_batch( $parent_ids );
			if ( is_wp_error( $finished ) ) { $batch_errors[] = $finished->get_error_message(); }
			$status_counts = OWPM_Jobs::bulk_price_validation_counts( $locked_job_id );
			$ready      = absint( $status_counts['ready'] ?? 0 );
			$processing = absint( $status_counts['processing'] ?? 0 );
			$succeeded  = absint( $status_counts['applied'] ?? 0 );
			$failed     = absint( $status_counts['error'] ?? 0 );
			$skipped    = absint( $status_counts['skipped'] ?? 0 );
			$processed  = $succeeded + $failed + $skipped;
			$done       = 0 === $ready && 0 === $processing;
			$context    = (array) OWPM_Jobs::get( $job['id'] )['context'];
			$context['applied']       = $succeeded;
			$context['errors']        = $failed;
			$context['unchanged']     = $skipped;
			$context['last_activity'] = time();
			OWPM_Jobs::update( $job['id'], array( 'status' => $done ? 'completed' : 'applying', 'context' => $context, 'processed' => $processed, 'succeeded' => $succeeded, 'failed' => $failed, 'skipped' => $skipped ) );
			$job = OWPM_Jobs::get( $locked_job_id );
		} catch ( Throwable $exception ) {
			$locked_error = $exception;
		} finally {
			OWPM_Jobs::release_lock( $locked_job_id );
		}
		if ( $locked_error ) { OWPM_Utils::ajax_error( $locked_error->getMessage(), 500 ); }
		wp_send_json_success( self::format_bulk_apply_response( $job, $batch_processed, $batch_errors ) );
	}

	/** پردازش idempotent یک Target موجودی. */
	private static function process_bulk_stock_item( $item, $input ) {
		$product_id = absint( $item['product_id'] ?? 0 );
		if ( ! $product_id || ! current_user_can( 'edit_post', $product_id ) ) {
			OWPM_Jobs::update_item( $item['id'], 'skipped', __( 'اجازه ویرایش این محصول وجود ندارد.', 'rado' ) ); return array();
		}
		$product = wc_get_product( $product_id );
		if ( ! $product ) { OWPM_Jobs::update_item( $item['id'], 'skipped', __( 'محصول دیگر وجود ندارد.', 'rado' ) ); return array(); }
		$old_values = (array) json_decode( $item['old_values'] ?: '{}', true );
		$new_values = (array) json_decode( $item['new_values'] ?: '{}', true );
		$current    = array( 'stock_status' => (string) $product->get_stock_status( 'edit' ) );
		if ( empty( $new_values ) ) { $new_values = array( 'stock_status' => $input['target_status'] ); }
		if ( self::bulk_stock_values_equal( $current, $new_values ) ) {
			OWPM_Jobs::update_item( $item['id'], 'applied', __( 'تغییر در اجرای قبلی ذخیره شده بود؛ بدون اجرای دوباره تأیید شد.', 'rado' ) );
			return array( 'parent_id' => $product->is_type( 'variation' ) ? $product->get_parent_id() : 0 );
		}
		if ( ! self::bulk_stock_values_equal( $current, $old_values ) ) {
			return new WP_Error( 'bulk_stock_conflict', __( 'وضعیت موجودی محصول بعد از Dry Run تغییر کرده است؛ این مورد برای جلوگیری از بازنویسی اشتباه رد شد.', 'rado' ) );
		}
		if ( ! OWPM_Jobs::update_item_payload( $item['id'], 'processing', __( 'در حال ذخیره وضعیت موجودی از مسیر رسمی WooCommerce…', 'rado' ), $old_values, $new_values ) ) {
			return new WP_Error( 'bulk_stock_snapshot_failed', __( 'ثبت وضعیت امن قبل از ذخیره موجودی انجام نشد.', 'rado' ) );
		}
		$result = OWPM_Product_Service::apply_bulk_stock_status( $product, $new_values['stock_status'] ?? '' );
		if ( is_wp_error( $result ) ) { return $result; }
		if ( ! OWPM_Jobs::update_item( $item['id'], 'applied', __( 'وضعیت موجودی با CRUD رسمی WooCommerce بروزرسانی شد.', 'rado' ) ) ) {
			return new WP_Error( 'bulk_stock_finalize_failed', __( 'وضعیت موجودی ذخیره شد اما ثبت وضعیت Job کامل نشد؛ Retry دوباره آن را تغییر نخواهد داد.', 'rado' ) );
		}
		return array( 'parent_id' => $product->is_type( 'variation' ) ? $product->get_parent_id() : 0 );
	}

	/** مقایسه Snapshot موجودی. */
	private static function bulk_stock_values_equal( $left, $right ) {
		foreach ( (array) $right as $field => $value ) {
			if ( ! array_key_exists( $field, (array) $left ) || (string) $left[ $field ] !== (string) $value ) { return false; }
		}
		return true;
	}

	/** لغو Dry Run/آماده‌سازی موجودی. */
	public static function cancel_bulk_stock() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$job_id = absint( wp_unslash( $_POST['job_id'] ?? 0 ) );
		if ( ! $job_id ) { wp_send_json_success( array( 'cancelled' => true ) ); }
		$job = OWPM_Jobs::get_for_user( $job_id, 'bulk_stock' );
		if ( is_wp_error( $job ) ) { self::send_job( $job ); }
		if ( in_array( $job['status'], array( 'preparing', 'prepared', 'validating', 'review' ), true ) ) {
			OWPM_Jobs::update( $job['id'], array( 'status' => 'cancelled' ) );
		}
		wp_send_json_success( array( 'cancelled' => true ) );
	}

	/** شروع خروجی. */
	public static function start_export() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$request = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
		$job     = OWPM_CSV::start_export( $request );
		self::send_job( $job );
	}

	/** ادامه خروجی. */
	public static function process_export() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$job = OWPM_Jobs::get_for_user( absint( wp_unslash( $_POST['job_id'] ?? 0 ) ), 'export' );
		if ( is_wp_error( $job ) ) {
			self::send_job( $job );
		}
		if ( 'completed' !== $job['status'] ) {
			if ( OWPM_Jobs::acquire_lock( $job['id'] ) ) {
				$locked_job_id = $job['id'];
				try {
					$job = OWPM_CSV::process_export_batch( OWPM_Jobs::get( $locked_job_id ) );
				} finally {
					OWPM_Jobs::release_lock( $locked_job_id );
				}
			}
		}
		self::send_job( $job );
	}

	/** شروع ورود فایل. */
	public static function start_import() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$file = array();
		if ( isset( $_FILES['csv_file'] ) && is_array( $_FILES['csv_file'] ) ) {
			$file = array(
				'name'     => sanitize_file_name( wp_unslash( $_FILES['csv_file']['name'] ?? '' ) ),
				'type'     => sanitize_mime_type( wp_unslash( $_FILES['csv_file']['type'] ?? '' ) ),
				'tmp_name' => sanitize_text_field( wp_unslash( $_FILES['csv_file']['tmp_name'] ?? '' ) ),
				'error'    => absint( wp_unslash( $_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE ) ),
				'size'     => absint( wp_unslash( $_FILES['csv_file']['size'] ?? 0 ) ),
			);
		}
		$job = OWPM_CSV::start_import( $file );
		self::send_job( $job );
	}

	/** ادامه تحلیل ورود. */
	public static function analyze_import() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$job = OWPM_Jobs::get_for_user( absint( wp_unslash( $_POST['job_id'] ?? 0 ) ), 'import' );
		if ( is_wp_error( $job ) ) {
			self::send_job( $job );
		}
		if ( 'analyzing' === $job['status'] ) {
			if ( OWPM_Jobs::acquire_lock( $job['id'] ) ) {
				$locked_job_id = $job['id'];
				try {
					$job = OWPM_CSV::analyze_import_batch( OWPM_Jobs::get( $locked_job_id ) );
				} finally {
					OWPM_Jobs::release_lock( $locked_job_id );
				}
			}
		}
		self::send_job( $job, true );
	}

	/** اعمال ورود. */
	public static function apply_import() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$job = OWPM_Jobs::get_for_user( absint( wp_unslash( $_POST['job_id'] ?? 0 ) ), 'import' );
		if ( is_wp_error( $job ) ) {
			self::send_job( $job );
		}
		if ( in_array( $job['status'], array( 'analyzed', 'applying' ), true ) ) {
			if ( 'analyzed' === $job['status'] ) {
				if ( ! OWPM_Jobs::update( $job['id'], array( 'status' => 'applying' ) ) ) {
					OWPM_Utils::ajax_error( __( 'شروع عملیات Import در پایگاه داده ثبت نشد.', 'rado' ), 500 );
				}
				$job['status'] = 'applying';
			}
			if ( OWPM_Jobs::acquire_lock( $job['id'] ) ) {
				$locked_job_id = $job['id'];
				try {
					$job = OWPM_CSV::apply_import_batch( OWPM_Jobs::get( $locked_job_id ) );
				} finally {
					OWPM_Jobs::release_lock( $locked_job_id );
				}
			}
		}
		self::send_job( $job, true );
	}

	/** بازگردانی. */
	public static function rollback() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$job = OWPM_Jobs::get_for_user( absint( wp_unslash( $_POST['job_id'] ?? 0 ) ), 'import' );
		if ( is_wp_error( $job ) ) {
			self::send_job( $job );
		}
		if ( in_array( $job['status'], array( 'completed', 'rolling_back' ), true ) ) {
			if ( 'completed' === $job['status'] ) {
				if ( ! OWPM_Jobs::update( $job['id'], array( 'status' => 'rolling_back' ) ) ) {
					OWPM_Utils::ajax_error( __( 'شروع بازگردانی در پایگاه داده ثبت نشد.', 'rado' ), 500 );
				}
				$job['status'] = 'rolling_back';
			}
			if ( OWPM_Jobs::acquire_lock( $job['id'] ) ) {
				$locked_job_id = $job['id'];
				try {
					$job = OWPM_CSV::rollback_batch( OWPM_Jobs::get( $locked_job_id ) );
				} finally {
					OWPM_Jobs::release_lock( $locked_job_id );
				}
			}
		}
		self::send_job( $job, true );
	}

	/** جزئیات گزارش. */
	public static function job_details() {
		check_ajax_referer( 'owpm_admin', 'nonce' );
		self::guard();
		$job = OWPM_Jobs::get_for_user( absint( wp_unslash( $_POST['job_id'] ?? 0 ) ) );
		if ( is_wp_error( $job ) ) {
			self::send_job( $job );
		}
		$page = max( 1, absint( wp_unslash( $_POST['page'] ?? 1 ) ) );
		$status = sanitize_key( wp_unslash( $_POST['item_status'] ?? '' ) );
		if ( ! in_array( $status, array( 'queued', 'ready', 'processing', 'error', 'skipped', 'applied', 'rolled_back', 'rollback_error' ), true ) ) {
			$status = '';
		}
		$total_items = OWPM_Jobs::count_items( $job['id'], $status );
		$pages = max( 1, (int) ceil( $total_items / 100 ) );
		$page = min( $page, $pages );
		$items = array();
		foreach ( OWPM_Jobs::preview_items( $job['id'], 100, $page, $status ) as $item ) {
			$product = $item['product_id'] ? wc_get_product( $item['product_id'] ) : false;
			$items[] = array(
				'row_number' => (int) $item['row_number'],
				'product_id' => (int) $item['product_id'],
				'product'    => $product ? $product->get_name() : '—',
				'status'     => $item['status'],
				'message'    => $item['message'],
				'old'        => array_diff_key( (array) json_decode( $item['old_values'] ?: '{}', true ), array_flip( array( '_rado_type', '_rado_parent_id' ) ) ),
				'new'        => array_diff_key( (array) json_decode( $item['new_values'] ?: '{}', true ), array_flip( array( '_rado_type', '_rado_parent_id' ) ) ),
			);
		}
		wp_send_json_success( array( 'job' => self::format_job( $job ), 'items' => $items, 'pagination' => array( 'page' => $page, 'pages' => $pages, 'total' => $total_items, 'status' => $status ) ) );
	}

	/** ارسال نتیجه عملیات. */
	private static function send_job( $job, $with_preview = false ) {
		if ( is_wp_error( $job ) ) {
			OWPM_Utils::ajax_error( $job->get_error_message() );
		}
		$data = array( 'job' => self::format_job( $job ) );
		if ( $with_preview && in_array( $job['status'], array( 'analyzed', 'completed' ), true ) ) {
			$data['items'] = array();
			foreach ( OWPM_Jobs::preview_items( $job['id'], 30 ) as $item ) {
				$product = $item['product_id'] ? wc_get_product( $item['product_id'] ) : false;
				$data['items'][] = array(
					'row_number' => (int) $item['row_number'],
					'product_id' => (int) $item['product_id'],
					'product'    => $product ? $product->get_name() : '—',
					'status'     => $item['status'],
					'message'    => $item['message'],
					'old'        => array_diff_key( (array) json_decode( $item['old_values'] ?: '{}', true ), array_flip( array( '_rado_type', '_rado_parent_id' ) ) ),
					'new'        => array_diff_key( (array) json_decode( $item['new_values'] ?: '{}', true ), array_flip( array( '_rado_type', '_rado_parent_id' ) ) ),
				);
			}
		}
		wp_send_json_success( $data );
	}

	/** خروجی امن اطلاعات عملیات برای JS. */
	private static function format_job( $job ) {
		$context  = $job['context'];
		$progress = (int) $job['total'] > 0 ? min( 100, round( ( (int) $job['processed'] / (int) $job['total'] ) * 100 ) ) : ( 'completed' === $job['status'] ? 100 : 0 );
		if ( 'import' === $job['type'] && in_array( $job['status'], array( 'applying', 'completed' ), true ) ) {
			$progress = ! empty( $context['ready'] ) ? min( 100, round( ( ( absint( $context['applied'] ?? 0 ) + absint( $context['apply_failed'] ?? 0 ) ) / absint( $context['ready'] ) ) * 100 ) ) : 100;
		}
		if ( 'import' === $job['type'] && in_array( $job['status'], array( 'rolling_back', 'rolled_back' ), true ) ) {
			$progress = ! empty( $context['applied'] ) ? min( 100, round( ( absint( $context['rollback_done'] ?? 0 ) / absint( $context['applied'] ) ) * 100 ) ) : 100;
		}
		if ( in_array( $job['type'], array( 'bulk_price', 'bulk_stock' ), true ) && 'preparing' === $job['status'] ) {
			$product_total = absint( $context['product_total'] ?? 0 );
			$progress = $product_total > 0 ? min( 100, round( ( absint( $context['prepared_products'] ?? 0 ) / $product_total ) * 100 ) ) : 0;
		}
		if ( in_array( $job['type'], array( 'bulk_price', 'bulk_stock' ), true ) && in_array( $job['status'], array( 'prepared', 'validating', 'review' ), true ) ) {
			$total_targets = absint( $job['total'] );
			$checked_bulk  = absint( $context['checked'] ?? 0 );
			$progress = 'review' === $job['status'] ? 100 : ( $total_targets > 0 ? min( 100, round( ( $checked_bulk / $total_targets ) * 100 ) ) : 0 );
		}
		if ( 'completed' === $job['status'] ) {
			$progress = 100;
		}
		$checked = absint( $context['checked'] ?? ( absint( $context['ready'] ?? 0 ) + absint( $context['errors'] ?? 0 ) + absint( $context['unchanged'] ?? 0 ) ) );
		if ( in_array( $job['type'], array( 'bulk_price', 'bulk_stock' ), true ) && in_array( $job['status'], array( 'applying', 'completed' ), true ) ) {
			$checked = absint( $job['total'] );
		}
		$data = array(
			'checked' => $checked,
			'id'          => (int) $job['id'],
			'type'        => $job['type'],
			'status'      => $job['status'],
			'status_label'=> OWPM_Admin::status_label( $job['status'] ),
			'file_name'   => $job['file_name'],
			'total'       => (int) $job['total'],
			'processed'   => (int) $job['processed'],
			'succeeded'   => (int) $job['succeeded'],
			'failed'      => (int) $job['failed'],
			'skipped'     => (int) $job['skipped'],
			'progress'    => $progress,
			'ready'       => absint( $context['ready'] ?? 0 ),
			'applied'     => absint( $context['applied'] ?? 0 ),
			'errors'      => absint( $context['errors'] ?? 0 ),
			'unchanged'   => absint( $context['unchanged'] ?? 0 ),
			'rollback_done'=> absint( $context['rollback_done'] ?? 0 ),
		);
		if ( 'bulk_price' === $job['type'] ) {
			$data['bulk_request'] = array_merge(
				(array) ( $context['filters'] ?? array() ),
				array(
					'operation' => sanitize_key( $context['operation'] ?? '' ),
					'mode'      => sanitize_key( $context['mode'] ?? '' ),
					'amount'    => (string) ( $context['amount'] ?? '' ),
					'target'    => sanitize_key( $context['target'] ?? '' ),
					'round_to'  => absint( $context['round_to'] ?? 0 ),
					'run_id'    => sanitize_key( $context['run_id'] ?? '' ),
					'job_id'    => absint( $job['id'] ),
				)
			);
			$data['product_total']     = absint( $context['product_total'] ?? 0 );
			$data['prepared_products'] = absint( $context['prepared_products'] ?? 0 );
		}

		if ( 'bulk_stock' === $job['type'] ) {
			$data['bulk_request'] = array_merge(
				(array) ( $context['filters'] ?? array() ),
				array(
					'target_status' => sanitize_key( $context['target_status'] ?? '' ),
					'run_id'        => sanitize_key( $context['run_id'] ?? '' ),
					'job_id'        => absint( $job['id'] ),
				)
			);
			$data['product_total']     = absint( $context['product_total'] ?? 0 );
			$data['prepared_products'] = absint( $context['prepared_products'] ?? 0 );
		}
		if ( 'export' === $job['type'] && 'completed' === $job['status'] ) {
			// برای پاسخ JSON باید URL خام برگردد. wp_nonce_url کاراکتر & را HTML-encode می‌کند
			// و سپس escape سمت JavaScript باعث دوباره-encode شدن آن و نامعتبر شدن _wpnonce می‌شود.
			$data['download_url'] = add_query_arg(
				array(
					'action'   => 'owpm_download_export',
					'job_id'   => (int) $job['id'],
					'_wpnonce' => wp_create_nonce( 'owpm_download_' . $job['id'] ),
				),
				admin_url( 'admin-post.php' )
			);
		}
		return $data;
	}
}
