<?php
/**
 * موتور CSV مدیریت محصولات.
 *
 * @package Rado_Product_Manager
 */

defined( 'ABSPATH' ) || exit;

final class OWPM_CSV {
	const EXPORT_BATCH = 250;
	const IMPORT_BATCH = 100;

	/** @var string مسیر موقت خصوصی برای wp_handle_upload. */
	private static $private_upload_path = '';

	/** ثبت مسیر دانلود امن. */
	public static function init() {
		add_action( 'admin_post_owpm_download_export', array( __CLASS__, 'download_export' ) );
	}

	/** فیلدهای قابل خروجی. */
	public static function fields() {
		// ترتیب این آرایه همان ترتیب نمایش ستون‌ها در خروجی مدیریت محصولات است.
		// چون شیت RTL است، ستون اول (A) در سمت راست دیده می‌شود.
		return array(
			'name'            => __( 'نام محصول', 'rado' ),
			'variation_details' => __( 'جزئیات تنوع', 'rado' ),
			'regular_price'   => __( 'قیمت اصلی', 'rado' ),
			'sale_price'      => __( 'قیمت فروش ویژه', 'rado' ),
			'stock_quantity'  => __( 'تعداد موجودی', 'rado' ),
			'stock_status'    => __( 'وضعیت موجودی', 'rado' ),
			'sku'             => __( 'کد محصول (SKU)', 'rado' ),
			'product_type'    => __( 'نوع محصول', 'rado' ),
			'product_id'      => __( 'شناسه محصول', 'rado' ),
			'parent_id'       => __( 'شناسه محصول مادر', 'rado' ),
			'publish_status'  => __( 'وضعیت انتشار', 'rado' ),
			'categories'      => __( 'دسته‌بندی‌ها', 'rado' ),
			'attributes'      => __( 'ویژگی‌ها', 'rado' ),
		);
	}

	/** برچسب فارسی ستون‌ها مطابق ترتیب فیلدها. */
	public static function labels_for_fields( $fields ) {
		$labels = self::fields();
		$output = array();
		foreach ( (array) $fields as $field ) {
			$output[] = $labels[ $field ] ?? $field;
		}
		return $output;
	}

	/** مرتب‌سازی فیلدهای انتخاب‌شده با ترتیب کاربرپسند خروجی. */
	private static function order_fields( $fields ) {
		$available = array_keys( self::fields() );
		$selected  = array_values( array_unique( array_map( 'sanitize_key', (array) $fields ) ) );
		return array_values( array_intersect( $available, $selected ) );
	}

	/** فیلدهای شناسه اجباری. */
	public static function identity_fields() {
		return array( 'product_id', 'parent_id', 'product_type', 'sku', 'variation_details' );
	}

	/** فیلدهای قابل بروزرسانی. */
	public static function editable_fields() {
		return array( 'name', 'regular_price', 'sale_price', 'stock_quantity', 'stock_status' );
	}

	/** ایجاد عملیات خروجی Excel یا CSV. */
	public static function start_export( $request ) {
		$selected = isset( $request['fields'] ) && is_array( $request['fields'] ) ? array_map( 'sanitize_key', wp_unslash( $request['fields'] ) ) : array();
		$selected = self::order_fields( array_merge( self::identity_fields(), $selected ) );
		if ( count( array_intersect( self::editable_fields(), $selected ) ) < 1 ) {
			$selected = self::order_fields( array_merge( self::identity_fields(), self::editable_fields() ) );
		}

		$format = sanitize_key( $request['format'] ?? 'xlsx' );
		if ( ! in_array( $format, array( 'xlsx', 'csv' ), true ) ) {
			$format = 'xlsx';
		}

		$filters = array(
			'type'         => in_array( sanitize_key( $request['type'] ?? '' ), array( 'simple', 'variable' ), true ) ? sanitize_key( $request['type'] ) : '',
			'stock_status' => array_key_exists( sanitize_key( $request['stock_status'] ?? '' ), OWPM_Utils::stock_statuses() ) ? sanitize_key( $request['stock_status'] ) : '',
			'status'       => in_array( sanitize_key( $request['status'] ?? '' ), array( 'publish', 'draft', 'pending', 'private' ), true ) ? sanitize_key( $request['status'] ) : '',
			'category'     => absint( $request['category'] ?? 0 ),
		);
		$count_query = self::query_export_parents( $filters, 1, 1 );
		$storage     = OWPM_Utils::storage_dir();
		$file_name   = 'rado-products-' . gmdate( 'Y-m-d-His' ) . '-' . wp_generate_password( 8, false, false ) . '.' . $format;
		$file_path   = trailingslashit( $storage['path'] ) . $file_name;
		$job         = OWPM_Jobs::create(
			'export',
			array(
				'status'    => 'processing',
				'file_name' => $file_name,
				'file_path' => $file_path,
				'total'     => (int) $count_query->total,
				'context'   => array(
					'fields'            => $selected,
					'filters'           => $filters,
					'format'            => $format,
					'parents_processed' => 0,
					'header_written'    => false,
					'xlsx_row'          => 1,
					'xlsx_sheet_path'   => trailingslashit( $storage['path'] ) . 'sheet-' . wp_generate_password( 16, false, false ) . '.xml',
				),
			)
		);
		return $job;
	}

	/** پردازش سریع یک بخش خروجی Excel/CSV با کمترین تعداد Query و AJAX. */
	public static function process_export_batch( $job ) {
		if ( ! in_array( $job['status'], array( 'processing' ), true ) ) {
			return $job;
		}
		$context = $job['context'];
		$format  = in_array( $context['format'] ?? 'csv', array( 'xlsx', 'csv' ), true ) ? $context['format'] : 'csv';
		$handle  = false;

		if ( 'xlsx' === $format ) {
			if ( empty( $context['header_written'] ) ) {
				$started = OWPM_XLSX::start_sheet( $context['xlsx_sheet_path'], $context['fields'], self::labels_for_fields( $context['fields'] ) );
				if ( is_wp_error( $started ) ) {
					return $started;
				}
				$context['header_written'] = true;
				$context['xlsx_row']       = 1;
			}
		} else {
			$mode   = empty( $context['header_written'] ) ? 'wb' : 'ab';
			$handle = fopen( $job['file_path'], $mode ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
			if ( ! $handle ) {
				return new WP_Error( 'file_open_failed', __( 'ساخت فایل خروجی ممکن نشد.', 'rado' ) );
			}
			if ( empty( $context['header_written'] ) ) {
				fwrite( $handle, "\xEF\xBB\xBFsep=,\r\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
				self::write_csv_row( $handle, self::labels_for_fields( $context['fields'] ) );
				$context['header_written'] = true;
			}
		}

		$offset   = absint( $context['parents_processed'] ?? 0 );
		$products = self::query_export_parents( $context['filters'], 1, self::EXPORT_BATCH, false, $offset );
		$count    = is_array( $products ) ? count( $products ) : 0;
		$xlsx_rows = array();

		foreach ( (array) $products as $product ) {
			if ( ! $product ) {
				continue;
			}
			$row = self::export_row( $product, $context['fields'], 'csv' === $format );
			if ( 'xlsx' === $format ) {
				$xlsx_rows[] = $row;
			} else {
				self::write_csv_row( $handle, $row );
			}

			if ( $product->is_type( 'variable' ) ) {
				$variation_ids = $product->get_children();
				foreach ( array_chunk( $variation_ids, 200 ) as $variation_chunk ) {
					foreach ( $variation_chunk as $variation_id ) {
						$variation = wc_get_product( $variation_id );
						if ( ! $variation ) {
							continue;
						}
						$row = self::export_row( $variation, $context['fields'], 'csv' === $format );
						if ( 'xlsx' === $format ) {
							$xlsx_rows[] = $row;
							if ( count( $xlsx_rows ) >= 500 ) {
								$appended = OWPM_XLSX::append_rows( $context['xlsx_sheet_path'], $context['fields'], $xlsx_rows, $context['xlsx_row'] );
								if ( is_wp_error( $appended ) ) {
									return $appended;
								}
								$xlsx_rows = array();
							}
						} else {
							self::write_csv_row( $handle, $row );
						}
					}
				}
			}
			++$context['parents_processed'];
		}

		if ( 'xlsx' === $format && $xlsx_rows ) {
			$appended = OWPM_XLSX::append_rows( $context['xlsx_sheet_path'], $context['fields'], $xlsx_rows, $context['xlsx_row'] );
			if ( is_wp_error( $appended ) ) {
				return $appended;
			}
		}
		if ( $handle ) {
			fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}

		$processed = min( (int) $job['total'], absint( $context['parents_processed'] ) );
		$done      = 0 === $count || $count < self::EXPORT_BATCH || $processed >= (int) $job['total'];
		if ( $done && 'xlsx' === $format ) {
			$finalized = OWPM_XLSX::finalize( $context['xlsx_sheet_path'], $job['file_path'], $context['fields'], absint( $context['xlsx_row'] ) );
			if ( is_wp_error( $finalized ) ) {
				return $finalized;
			}
		}

		$job_updated = OWPM_Jobs::update(
			$job['id'],
			array(
				'context'   => $context,
				'processed' => $processed,
				'succeeded' => $processed,
				'status'    => $done ? 'completed' : 'processing',
			)
		);
		if ( ! $job_updated ) {
			return new WP_Error( 'export_state_failed', __( 'ثبت وضعیت خروجی در پایگاه داده انجام نشد.', 'rado' ) );
		}
		return OWPM_Jobs::get( $job['id'] );
	}

	/** ساخت عملیات ورود از فایل CSV یا Excel. */
	public static function start_import( $file ) {
		if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new WP_Error( 'invalid_upload', __( 'فایل آپلودشده معتبر نیست.', 'rado' ) );
		}
		if ( ! empty( $file['error'] ) ) {
			return new WP_Error( 'upload_error', __( 'آپلود فایل با خطا مواجه شد.', 'rado' ) );
		}
		$actual_size = filesize( $file['tmp_name'] );
		if ( false === $actual_size || (int) $actual_size > 50 * MB_IN_BYTES ) {
			return new WP_Error( 'file_too_large', __( 'حداکثر حجم فایل Excel یا CSV برابر ۵۰ مگابایت است.', 'rado' ) );
		}

		$original_name = sanitize_file_name( $file['name'] ?? '' );
		$extension     = strtolower( pathinfo( $original_name, PATHINFO_EXTENSION ) );
		if ( ! in_array( $extension, array( 'csv', 'xlsx' ), true ) ) {
			return new WP_Error( 'invalid_extension', __( 'فقط فایل XLSX یا CSV قابل قبول است.', 'rado' ) );
		}

		$storage = OWPM_Utils::storage_dir();
		$token   = gmdate( 'Y-m-d-His' ) . '-' . wp_generate_password( 12, false, false );

		if ( 'xlsx' === $extension ) {
			$signature = file_get_contents( $file['tmp_name'], false, null, 0, 4 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( false === $signature || "PK\x03\x04" !== $signature ) {
				return new WP_Error( 'invalid_xlsx', __( 'ساختار فایل Excel معتبر نیست.', 'rado' ) );
			}
			if ( class_exists( 'finfo' ) ) {
				$finfo   = new finfo( FILEINFO_MIME_TYPE );
				$mime    = $finfo->file( $file['tmp_name'] );
				$allowed = array( 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream' );
				if ( $mime && ! in_array( $mime, $allowed, true ) ) {
					return new WP_Error( 'invalid_mime', __( 'نوع واقعی فایل Excel معتبر نیست.', 'rado' ) );
				}
			}
			$source_path = self::handle_private_upload( $file, 'xlsx', $token );
			if ( is_wp_error( $source_path ) ) {
				return $source_path;
			}
			$file_path = trailingslashit( $storage['path'] ) . 'import-' . $token . '.csv';
			$converted = OWPM_XLSX::convert_to_csv( $source_path, $file_path );
			wp_delete_file( $source_path );
			if ( is_wp_error( $converted ) ) {
				wp_delete_file( $file_path );
				return $converted;
			}
		} else {
			$sample = file_get_contents( $file['tmp_name'], false, null, 0, 4096 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( false === $sample || false !== strpos( $sample, "\0" ) ) {
				return new WP_Error( 'invalid_content', __( 'محتوای فایل با ساختار CSV سازگار نیست.', 'rado' ) );
			}
			if ( class_exists( 'finfo' ) ) {
				$finfo   = new finfo( FILEINFO_MIME_TYPE );
				$mime    = $finfo->file( $file['tmp_name'] );
				$allowed = array( 'text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel', 'application/octet-stream' );
				if ( $mime && ! in_array( $mime, $allowed, true ) ) {
					return new WP_Error( 'invalid_mime', __( 'نوع واقعی فایل CSV معتبر نیست.', 'rado' ) );
				}
			}
			$file_path = self::handle_private_upload( $file, 'csv', $token );
			if ( is_wp_error( $file_path ) ) {
				return $file_path;
			}
		}

		return self::create_import_job_from_csv( $file_path, $original_name );
	}

	/**
	 * انتقال استاندارد فایل آپلودی با API وردپرس به فضای موقت خصوصی افزونه.
	 *
	 * @param array  $file فایل دریافتی از PHP.
	 * @param string $extension پسوند تأییدشده.
	 * @param string $token توکن تصادفی نام فایل.
	 * @return string|WP_Error
	 */
	private static function handle_private_upload( $file, $extension, $token ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';

		$storage                  = OWPM_Utils::storage_dir();
		self::$private_upload_path = $storage['path'];
		$upload                    = $file;
		$upload['name']            = 'import-' . sanitize_file_name( $token ) . '.' . $extension;
		$mimes                     = array(
			'csv'  => 'text/csv',
			'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		);

		add_filter( 'upload_dir', array( __CLASS__, 'filter_private_upload_dir' ) );
		$result = wp_handle_upload(
			$upload,
			array(
				'test_form' => false,
				'test_type' => true,
				'mimes'     => $mimes,
			)
		);
		remove_filter( 'upload_dir', array( __CLASS__, 'filter_private_upload_dir' ) );
		self::$private_upload_path = '';

		if ( ! empty( $result['error'] ) || empty( $result['file'] ) ) {
			return new WP_Error( 'upload_move_failed', sanitize_text_field( $result['error'] ?? __( 'ذخیره فایل آپلودشده ممکن نشد.', 'rado' ) ) );
		}

		return (string) $result['file'];
	}

	/** فیلتر مقصد wp_handle_upload؛ فقط هنگام همان درخواست فعال است. */
	public static function filter_private_upload_dir( $uploads ) {
		if ( '' === self::$private_upload_path ) {
			return $uploads;
		}
		$uploads['path']    = self::$private_upload_path;
		$uploads['url']     = '';
		$uploads['subdir']  = '';
		$uploads['basedir'] = self::$private_upload_path;
		$uploads['baseurl'] = '';
		$uploads['error']   = false;
		return $uploads;
	}

	/** ساخت Job ورودی از CSV نرمال‌شده داخلی. */
	private static function create_import_job_from_csv( $file_path, $display_name ) {
		$handle = fopen( $file_path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle ) {
			wp_delete_file( $file_path );
			return new WP_Error( 'read_failed', __( 'خواندن فایل ورودی ممکن نشد.', 'rado' ) );
		}
		$first_line  = fgets( $handle );
		$first_clean = preg_replace( '/^\\xEF\\xBB\\xBF/', '', (string) $first_line );
		$delimiter   = ',';
		if ( preg_match( '/^sep=(.)\\s*$/i', trim( $first_clean ), $sep_match ) ) {
			$delimiter = $sep_match[1];
			$headers   = fgetcsv( $handle, 0, $delimiter, '"', '' );
		} else {
			$delimiter = self::detect_delimiter( $first_clean );
			rewind( $handle );
			$headers = fgetcsv( $handle, 0, $delimiter, '"', '' );
		}
		if ( isset( $headers[0] ) ) {
			$headers[0] = preg_replace( '/^\\xEF\\xBB\\xBF/', '', (string) $headers[0] );
		}
		$raw_headers = (array) $headers;
		$unknown     = array();
		$headers     = self::normalize_import_headers( $raw_headers, $unknown );
		$offset      = ftell( $handle );
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		if ( $unknown ) {
			wp_delete_file( $file_path );
			/* translators: %s: comma-separated list of unknown column names. */
			return new WP_Error( 'unknown_headers', sprintf( __( 'ستون‌های ناشناخته: %s', 'rado' ), implode( '، ', $unknown ) ) );
		}
		if ( count( $headers ) !== count( array_unique( $headers ) ) ) {
			wp_delete_file( $file_path );
			return new WP_Error( 'duplicate_headers', __( 'نام ستون‌ها نباید تکراری باشد.', 'rado' ) );
		}
		if ( ! in_array( 'product_id', $headers, true ) && ! in_array( 'sku', $headers, true ) ) {
			wp_delete_file( $file_path );
			return new WP_Error( 'missing_identity', __( 'فایل باید حداقل ستون «شناسه محصول» یا «کد محصول (SKU)» را داشته باشد.', 'rado' ) );
		}
		if ( ! array_intersect( self::editable_fields(), $headers ) ) {
			wp_delete_file( $file_path );
			return new WP_Error( 'missing_editable', __( 'هیچ ستون قابل بروزرسانی در فایل وجود ندارد.', 'rado' ) );
		}

		$job = OWPM_Jobs::create(
			'import',
			array(
				'status'    => 'analyzing',
				'file_name' => $display_name,
				'file_path' => $file_path,
				'total'     => filesize( $file_path ),
				'context'   => array(
					'headers'       => $headers,
					'delimiter'     => $delimiter,
					'offset'        => $offset,
					'row_number'    => isset( $sep_match[1] ) ? 2 : 1,
					'checked'       => 0,
					'apply_failed'  => 0,
					'ready'         => 0,
					'errors'        => 0,
					'unchanged'     => 0,
					'applied'       => 0,
					'rollback_done' => 0,
				),
			)
		);
		if ( is_wp_error( $job ) ) {
			wp_delete_file( $file_path );
		}
		return $job;
	}

	/** تحلیل مرحله‌ای فایل ورودی. */
	public static function analyze_import_batch( $job ) {
		if ( ! in_array( $job['status'], array( 'analyzing' ), true ) ) {
			return $job;
		}
		$context = $job['context'];
		$handle  = fopen( $job['file_path'], 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle ) {
			return new WP_Error( 'read_failed', __( 'فایل ورودی قابل خواندن نیست.', 'rado' ) );
		}
		fseek( $handle, absint( $context['offset'] ) );
		$processed_rows = 0;
		$eof            = false;
		while ( $processed_rows < self::IMPORT_BATCH ) {
			$row = fgetcsv( $handle, 0, $context['delimiter'], '"', '' );
			if ( false === $row ) {
				$eof = true;
				break;
			}
			++$context['row_number'];
			++$processed_rows;
			if ( ! array_filter( $row, static function ( $cell ) { return '' !== trim( (string) $cell ); } ) ) {
				continue;
			}
			$context['checked'] = absint( $context['checked'] ?? 0 ) + 1;
			if ( count( $row ) !== count( $context['headers'] ) ) {
				OWPM_Jobs::add_item( $job['id'], array( 'row_number' => $context['row_number'], 'status' => 'error', 'message' => __( 'تعداد ستون‌های این ردیف با سربرگ یکسان نیست.', 'rado' ) ) );
				++$context['errors'];
				continue;
			}
			$data   = array_combine( $context['headers'], array_map( array( 'OWPM_Utils', 'csv_unprotect' ), $row ) );
			$result = self::analyze_row( $data );
			if ( is_wp_error( $result ) ) {
				OWPM_Jobs::add_item( $job['id'], array( 'row_number' => $context['row_number'], 'status' => 'error', 'message' => $result->get_error_message() ) );
				++$context['errors'];
				continue;
			}
			if ( OWPM_Jobs::has_product_item( $job['id'], $result['product_id'] ) ) {
				OWPM_Jobs::add_item( $job['id'], array( 'row_number' => $context['row_number'], 'product_id' => $result['product_id'], 'status' => 'error', 'message' => __( 'این محصول بیش از یک‌بار در فایل تکرار شده است.', 'rado' ) ) );
				++$context['errors'];
				continue;
			}
			if ( empty( $result['new'] ) ) {
				OWPM_Jobs::add_item( $job['id'], array( 'row_number' => $context['row_number'], 'product_id' => $result['product_id'], 'status' => 'skipped', 'message' => $result['message'] ?: __( 'مقادیر قابل ویرایش با اطلاعات فعلی محصول یکسان است؛ تغییری لازم نبود.', 'rado' ) ) );
				++$context['unchanged'];
				continue;
			}
			OWPM_Jobs::add_item(
				$job['id'],
				array(
					'row_number' => $context['row_number'],
					'product_id' => $result['product_id'],
					'status'     => 'ready',
					'old_values' => $result['old'],
					'new_values' => $result['new'],
					'message' => $result['message'],
				)
			);
			++$context['ready'];
		}
		$context['offset'] = ftell( $handle );
		if ( feof( $handle ) ) {
			$eof = true;
		}
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		$update_data = array(
				'context'   => $context,
				'processed' => min( (int) $job['total'], (int) $context['offset'] ),
				'failed'    => $context['errors'],
				'skipped'   => $context['unchanged'],
				'status'    => $eof ? 'analyzed' : 'analyzing',
			);
		if ( $eof ) {
			wp_delete_file( $job['file_path'] );
			$update_data['file_path'] = '';
		}
		if ( ! OWPM_Jobs::update( $job['id'], $update_data ) ) {
			return new WP_Error( 'import_state_failed', __( 'ثبت وضعیت تحلیل فایل در پایگاه داده انجام نشد.', 'rado' ) );
		}
		return OWPM_Jobs::get( $job['id'] );
	}

	/** اعمال مرحله‌ای تغییرات تحلیل‌شده. */
	public static function apply_import_batch( $job ) {
		if ( ! in_array( $job['status'], array( 'analyzed', 'applying' ), true ) ) {
			return $job;
		}
		$items   = OWPM_Jobs::get_items( $job['id'], 'ready', 50 );
		$context = $job['context'];
		if ( empty( $items ) ) {
			if ( ! OWPM_Jobs::update( $job['id'], array( 'status' => 'completed', 'succeeded' => absint( $context['applied'] ?? 0 ) ) ) ) {
				return new WP_Error( 'import_state_failed', __( 'ثبت وضعیت نهایی Import انجام نشد.', 'rado' ) );
			}
			return OWPM_Jobs::get( $job['id'] );
		}

		foreach ( $items as $item ) {
			$product = wc_get_product( absint( $item['product_id'] ) );
			if ( ! $product || ! current_user_can( 'edit_post', $item['product_id'] ) ) {
				OWPM_Jobs::update_item( $item['id'], 'error', __( 'محصول حذف شده یا اجازه ویرایش آن را ندارید.', 'rado' ) );
				++$context['errors'];
				$context['apply_failed'] = absint( $context['apply_failed'] ?? 0 ) + 1;
				continue;
			}
			$old    = json_decode( $item['old_values'] ?: '{}', true );
			$values = json_decode( $item['new_values'] ?: '{}', true );
			if ( ! OWPM_Product_Service::matches_values( $product, $old ) ) {
				OWPM_Jobs::update_item( $item['id'], 'error', __( 'محصول پس از پیش‌نمایش توسط کاربر یا فرایند دیگری تغییر کرده است.', 'rado' ) );
				++$context['errors'];
				$context['apply_failed'] = absint( $context['apply_failed'] ?? 0 ) + 1;
				continue;
			}
			$validation = OWPM_Product_Service::prepare_changes( $product, array_intersect_key( $values, array_flip( self::editable_fields() ) ) );
			$result = is_wp_error( $validation ) ? $validation : OWPM_Product_Service::apply_values( $product, $values );
			if ( is_wp_error( $result ) ) {
				OWPM_Jobs::update_item( $item['id'], 'error', $result->get_error_message() );
				++$context['errors'];
				$context['apply_failed'] = absint( $context['apply_failed'] ?? 0 ) + 1;
			} else {
				OWPM_Jobs::update_item( $item['id'], 'applied', __( 'بروزرسانی شد', 'rado' ) );
				++$context['applied'];
			}
		}
		$remaining = OWPM_Jobs::count_items( $job['id'], 'ready' );
		$job_updated = OWPM_Jobs::update(
			$job['id'],
			array(
				'context'   => $context,
				'succeeded' => $context['applied'],
				'failed'    => $context['errors'],
				'status'    => $remaining ? 'applying' : 'completed',
			)
		);
		if ( ! $job_updated ) {
			return new WP_Error( 'import_state_failed', __( 'ثبت وضعیت Import در پایگاه داده انجام نشد.', 'rado' ) );
		}
		return OWPM_Jobs::get( $job['id'] );
	}

	/** بازگردانی مرحله‌ای عملیات ورود. */
	public static function rollback_batch( $job ) {
		if ( ! in_array( $job['status'], array( 'completed', 'rolling_back' ), true ) ) {
			return $job;
		}
		$items   = OWPM_Jobs::get_items( $job['id'], 'applied', 50, 'DESC' );
		$context = $job['context'];
		if ( empty( $items ) ) {
			if ( ! OWPM_Jobs::update( $job['id'], array( 'status' => 'rolled_back' ) ) ) {
				return new WP_Error( 'rollback_state_failed', __( 'ثبت وضعیت بازگردانی انجام نشد.', 'rado' ) );
			}
			return OWPM_Jobs::get( $job['id'] );
		}
		foreach ( $items as $item ) {
			$product = wc_get_product( absint( $item['product_id'] ) );
			if ( ! $product ) {
				OWPM_Jobs::update_item( $item['id'], 'rollback_error', __( 'محصول برای بازگردانی پیدا نشد.', 'rado' ) );
				continue;
			}
			$new    = json_decode( $item['new_values'] ?: '{}', true );
			$old    = json_decode( $item['old_values'] ?: '{}', true );
			if ( ! OWPM_Product_Service::matches_values( $product, $new ) ) {
				OWPM_Jobs::update_item( $item['id'], 'rollback_error', __( 'محصول بعد از Import دوباره تغییر کرده و برای جلوگیری از بازنویسی، بازگردانی نشد.', 'rado' ) );
				continue;
			}
			$result = OWPM_Product_Service::apply_values( $product, $old );
			if ( is_wp_error( $result ) ) {
				OWPM_Jobs::update_item( $item['id'], 'rollback_error', $result->get_error_message() );
			} else {
				OWPM_Jobs::update_item( $item['id'], 'rolled_back', __( 'بازگردانی شد', 'rado' ) );
				++$context['rollback_done'];
			}
		}
		$remaining = OWPM_Jobs::count_items( $job['id'], 'applied' );
		if ( ! OWPM_Jobs::update( $job['id'], array( 'context' => $context, 'status' => $remaining ? 'rolling_back' : 'rolled_back' ) ) ) {
			return new WP_Error( 'rollback_state_failed', __( 'ثبت وضعیت بازگردانی انجام نشد.', 'rado' ) );
		}
		return OWPM_Jobs::get( $job['id'] );
	}

	/** دانلود فایل خروجی پس از بررسی دسترسی. */
	public static function download_export() {
		if ( ! OWPM_Utils::can_manage() ) {
			wp_die( esc_html__( 'دسترسی کافی ندارید.', 'rado' ), '', array( 'response' => 403 ) );
		}
		$job_id = absint( $_GET['job_id'] ?? 0 );
		check_admin_referer( 'owpm_download_' . $job_id );
		$job = OWPM_Jobs::get_for_user( $job_id, 'export' );
		if ( is_wp_error( $job ) ) {
			wp_die( esc_html( $job->get_error_message() ), '', array( 'response' => 403 ) );
		}
		$storage      = OWPM_Utils::storage_dir();
		$storage_real = realpath( $storage['path'] );
		$file_real    = $job['file_path'] ? realpath( $job['file_path'] ) : false;
		$is_safe_file = $storage_real && $file_real && 0 === strpos( trailingslashit( $file_real ), trailingslashit( $storage_real ) );
		$is_expired   = $file_real && filemtime( $file_real ) < ( time() - 2 * DAY_IN_SECONDS );
		if ( 'completed' !== $job['status'] || ! $is_safe_file || $is_expired || ! is_readable( $file_real ) ) {
			if ( $is_expired && $file_real ) {
				wp_delete_file( $file_real );
				OWPM_Jobs::update( $job_id, array( 'file_path' => '' ) );
			}
			wp_die( esc_html__( 'فایل خروجی آماده یا در دسترس نیست.', 'rado' ), '', array( 'response' => 404 ) );
		}
		$extension = strtolower( pathinfo( $job['file_name'], PATHINFO_EXTENSION ) );
		$mime      = 'xlsx' === $extension ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8';
		nocache_headers();
		header( 'Content-Type: ' . $mime );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $job['file_name'] ) . '"' );
		header( 'Content-Length: ' . filesize( $file_real ) );
		readfile( $file_real ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}

	/** کوئری والدهای خروجی. */
	private static function query_export_parents( $filters, $page, $limit, $paginate = true, $offset = null ) {
		$args = array(
			'status'   => ! empty( $filters['status'] ) ? $filters['status'] : array( 'publish', 'draft', 'pending', 'private' ),
			'type'     => ! empty( $filters['type'] ) ? $filters['type'] : array( 'simple', 'variable' ),
			'limit'    => $limit,
			'paginate' => $paginate,
			'orderby'  => 'ID',
			'order'    => 'ASC',
			'return'   => 'objects',
		);
		if ( null !== $offset ) { $args['offset'] = absint( $offset ); } else { $args['page'] = max( 1, absint( $page ) ); }
		if ( ! empty( $filters['category'] ) ) {
			$category = absint( $filters['category'] );
			$children = get_term_children( $category, 'product_cat' );
			$args['product_category_id'] = is_wp_error( $children ) ? array( $category ) : array_merge( array( $category ), array_map( 'absint', $children ) );
		}
		if ( ! empty( $filters['stock_status'] ) ) { $args['stock_status'] = $filters['stock_status']; }
		return wc_get_products( $args );
	}

	/** Readable taxonomy labels and custom attributes; never used as an identifier. */
	private static function variation_details( $product ) {
		if ( ! $product->is_type( 'variation' ) ) {
			return '';
		}
		$parts = array();
		foreach ( $product->get_attributes() as $key => $value ) {
			$label = wc_attribute_label( $key, $product );
			if ( '' === (string) $value ) {
				$value = __( 'هر مقدار', 'rado' );
			} elseif ( taxonomy_exists( $key ) ) {
				$term = get_term_by( 'slug', $value, $key );
				$value = $term && ! is_wp_error( $term ) ? $term->name : $value;
			}
			$parts[] = wp_strip_all_tags( $label . ': ' . rawurldecode( (string) $value ) );
		}
		return implode( ' | ', $parts );
	}

	/** ساخت سطر خروجی. */
	private static function export_row( $product, $fields, $protect_csv = true ) {
		$attributes = array();
		if ( in_array( 'attributes', $fields, true ) ) {
		foreach ( $product->get_attributes() as $key => $attribute ) {
			if ( $attribute instanceof WC_Product_Attribute ) {
				$options = $attribute->is_taxonomy() ? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) ) : $attribute->get_options();
				$attributes[ $attribute->get_name() ] = is_wp_error( $options ) ? array() : $options;
			} else {
				$attributes[ $key ] = $attribute;
			}
		}
		}
		$category_names = array();
		if ( in_array( 'categories', $fields, true ) && ! $product->is_type( 'variation' ) ) {
			$category_names = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) );
		}
		if ( is_wp_error( $category_names ) ) {
			$category_names = array();
		}
		$all = array(
			'product_id'     => $product->get_id(),
			'parent_id'      => $product->get_parent_id(),
			'product_type'   => $product->get_type(),
			'sku'            => $product->get_sku( 'edit' ),
			'name'           => $product->get_name( 'edit' ),
			'variation_details' => self::variation_details( $product ),
			'regular_price'  => $product->is_type( 'variable' ) ? '' : $product->get_regular_price( 'edit' ),
			'sale_price'     => $product->is_type( 'variable' ) ? '' : $product->get_sale_price( 'edit' ),
			'stock_quantity' => $product->get_manage_stock() ? $product->get_stock_quantity( 'edit' ) : '',
			'stock_status'   => $product->get_stock_status( 'edit' ),
			'publish_status' => $product->get_status( 'edit' ),
			'categories'     => implode( ' | ', $category_names ),
			'attributes'     => wp_json_encode( $attributes, JSON_UNESCAPED_UNICODE ),
		);
		$row = array();
		foreach ( $fields as $field ) {
			$value = $all[ $field ] ?? '';
			$row[] = $protect_csv ? OWPM_Utils::csv_safe( $value ) : $value;
		}
		return $row;
	}

	/**
	 * نوشتن یک ردیف CSV استاندارد با UTF-8 و CRLF بدون وابستگی به تنظیمات سیستم.
	 * تمام سلول‌ها Quote می‌شوند تا کاما، فارسی، خط جدید و کاراکترهای خاص ستون‌ها را به‌هم نریزند.
	 *
	 * @param resource $handle فایل باز.
	 * @param array    $values مقادیر ردیف.
	 * @param string   $delimiter جداکننده.
	 * @return void
	 */
	private static function write_csv_row( $handle, $values, $delimiter = ',' ) {
		$cells = array();
		foreach ( (array) $values as $value ) {
			$value   = (string) $value;
			$cells[] = '"' . str_replace( '"', '""', $value ) . '"';
		}
		fwrite( $handle, implode( $delimiter, $cells ) . "\r\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	}

	/**
	 * تبدیل سربرگ‌های فارسی نسخه جدید و سربرگ‌های فنی نسخه‌های قبلی به کلید داخلی.
	 * بنابراین فایل‌های قدیمی استادنو همچنان قابل Import هستند.
	 */
	private static function normalize_import_headers( $headers, &$unknown = array() ) {
		$normalized = array();
		$unknown    = array();
		foreach ( (array) $headers as $header ) {
			$key = self::header_to_field( $header );
			if ( '' === $key ) {
				$label = trim( preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header ) );
				$unknown[] = '' !== $label ? $label : __( '(ستون بدون نام)', 'rado' );
			}
			$normalized[] = $key;
		}
		return $normalized;
	}

	/** نگاشت یک نام ستون به کلید فنی داخلی. */
	private static function header_to_field( $header ) {
		$header = trim( preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header ) );
		if ( '' === $header ) {
			return '';
		}

		// سازگاری با کلیدهای انگلیسی فایل‌های خروجی قبلی.
		$technical = sanitize_key( $header );
		if ( $technical && array_key_exists( $technical, self::fields() ) ) {
			return $technical;
		}

		$token = self::header_token( $header );
		foreach ( self::fields() as $field => $label ) {
			if ( $token === self::header_token( $label ) ) {
				return $field;
			}
		}

		$aliases = array(
			self::header_token( 'نام' )          => 'name',
			self::header_token( 'SKU' )          => 'sku',
			self::header_token( 'کد محصول' )     => 'sku',
			self::header_token( 'قیمت ویژه' )    => 'sale_price',
			self::header_token( 'موجودی' )       => 'stock_quantity',
			self::header_token( 'شناسه مادر' )   => 'parent_id',
			self::header_token( 'دسته بندی ها' ) => 'categories',
		);
		return $aliases[ $token ] ?? '';
	}

	/** نرمال‌سازی متن سربرگ فارسی/انگلیسی برای تطبیق پایدار. */
	private static function header_token( $value ) {
		$value = html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES, 'UTF-8' );
		$value = strtr( $value, array( 'ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ۀ' => 'ه' ) );
		$value = strtolower( trim( $value ) );
		$value = preg_replace( '/[\s_\-\x{200C}\x{200E}\x{200F}\(\)\[\]\/\\:]+/u', '', $value );
		return (string) $value;
	}

	/** تحلیل یک سطر و تشخیص تعارض. */
	private static function analyze_row( $data ) {
		foreach ( $data as $value ) {
			if ( 0 === strpos( (string) $value, '#RADO_' ) ) {
				return new WP_Error( 'excel_cell_error', __( 'سلول Excel خطا یا فرمول بدون نتیجه ذخیره‌شده دارد؛ فرمول را محاسبه و به مقدار تبدیل کنید.', 'rado' ) );
			}
		}
		$id = OWPM_Utils::parse_product_id( $data['product_id'] ?? '' );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$sku    = trim( (string) ( $data['sku'] ?? '' ) );
		$by_id  = $id ? wc_get_product( $id ) : false;
		if ( $id && ! $by_id ) {
			return new WP_Error( 'not_found', __( 'شناسه محصول در ووکامرس پیدا نشد؛ محصول جدید ساخته نمی‌شود.', 'rado' ) );
		}
		$sku_id = '' !== $sku ? wc_get_product_id_by_sku( $sku ) : 0;
		$by_sku = $sku_id ? wc_get_product( $sku_id ) : false;

		// Old Rado exports inherited the parent's display SKU for SKU-less variations.
		// Only an explicit child ID plus the matching parent ID can disambiguate this.
		$legacy_parent_sku = false;
		if ( $by_id && $by_id->is_type( 'variation' ) && '' === $by_id->get_sku( 'edit' ) && $by_sku ) {
			$legacy_parent_sku = (int) $by_sku->get_id() === (int) $by_id->get_parent_id()
				&& $by_sku->is_type( 'variable' )
				&& $sku === $by_sku->get_sku( 'edit' )
				&& OWPM_Utils::parse_product_id( $data['parent_id'] ?? '' ) === (int) $by_id->get_parent_id();
		}
		if ( ! $legacy_parent_sku && $by_id && '' !== $sku && $by_id->get_sku( 'edit' ) !== $sku ) {
			return new WP_Error( 'identity_conflict', __( 'تعارض شناسه و SKU؛ بروزرسانی این ردیف متوقف شد.', 'rado' ) );
		}
		if ( ! $legacy_parent_sku && $by_id && $by_sku && $by_id->get_id() !== $by_sku->get_id() ) {
			return new WP_Error( 'identity_conflict', __( 'تعارض شناسه و SKU؛ بروزرسانی این ردیف متوقف شد.', 'rado' ) );
		}
		$product = $by_id ?: $by_sku;
		if ( ! $product ) {
			return new WP_Error( 'not_found', __( 'محصولی با شناسه یا SKU این ردیف پیدا نشد.', 'rado' ) );
		}
		$expected_type = sanitize_key( $data['product_type'] ?? '' );
		if ( $expected_type && $expected_type !== $product->get_type() ) {
			return new WP_Error( 'type_conflict', __( 'نوع محصول فایل با محصول موجود یکسان نیست.', 'rado' ) );
		}
		if ( ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return new WP_Error( 'product_access', __( 'اجازه ویرایش این محصول را ندارید.', 'rado' ) );
		}
		if ( array_key_exists( 'parent_id', $data ) && '' !== trim( (string) $data['parent_id'] ) ) {
			$parent_id = OWPM_Utils::parse_product_id( $data['parent_id'] );
			if ( is_wp_error( $parent_id ) || $parent_id !== (int) $product->get_parent_id() ) {
				return new WP_Error( 'parent_conflict', __( 'شناسه محصول مادر با محصول یا تنوع موجود مطابقت ندارد.', 'rado' ) );
			}
		}
		if ( $product->is_type( 'variation' ) ) {
			$parent = wc_get_product( $product->get_parent_id() );
			if ( ! $parent || ! $parent->is_type( 'variable' ) ) {
				return new WP_Error( 'parent_missing', __( 'محصول مادر این تنوع معتبر نیست.', 'rado' ) );
			}
		}

		$input = array();
		foreach ( self::editable_fields() as $field ) {
			if ( array_key_exists( $field, $data ) ) {
				$input[ $field ] = $data[ $field ];
			}
		}
		$changes = OWPM_Product_Service::prepare_changes( $product, $input );
		if ( is_wp_error( $changes ) ) {
			return $changes;
		}
		if ( ! empty( $changes['new'] ) ) {
			foreach ( array( '_rado_type' => $product->get_type(), '_rado_parent_id' => $product->get_parent_id() ) as $key => $value ) {
				$changes['old'][ $key ] = $value;
				$changes['new'][ $key ] = $value;
			}
		}
		$changes['product_id'] = $product->get_id();
		$changes['message'] = $product->is_type( 'variable' )
			? __( 'قیمت و موجودی ردیف مادر متغیر اعمال نمی‌شود؛ ردیف تنوع مربوط را ویرایش کنید.', 'rado' )
			: ( $product->is_type( 'variation' ) ? __( 'نام و جزئیات تنوع فقط نمایشی هستند؛ قیمت و موجودی قابل بروزرسانی است.', 'rado' ) : '' );
		return $changes;
	}

	/** تشخیص جداکننده رایج CSV. */
	private static function detect_delimiter( $line ) {
		$counts = array( ',' => substr_count( $line, ',' ), ';' => substr_count( $line, ';' ), "\t" => substr_count( $line, "\t" ) );
		arsort( $counts );
		$delimiter = key( $counts );
		return $counts[ $delimiter ] > 0 ? $delimiter : ',';
	}
}
