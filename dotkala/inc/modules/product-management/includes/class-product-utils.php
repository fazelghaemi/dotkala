<?php
/**
 * ابزارهای عمومی مدیریت محصولات.
 *
 * @package Rado_Product_Manager
 */

defined( 'ABSPATH' ) || exit;

final class OWPM_Utils {
	/**
	 * تبدیل ارقام فارسی و عربی به انگلیسی.
	 *
	 * @param mixed $value مقدار ورودی.
	 * @return string
	 */
	public static function normalize_digits( $value ) {
		$value = (string) $value;
		return strtr(
			$value,
			array(
				'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
				'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
				'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
				'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			)
		);
	}

	/**
	 * پاک‌سازی مقدار قیمت بدون تبدیل واحد پول.
	 *
	 * @param mixed $value مقدار خام.
	 * @param bool  $allow_empty خالی مجاز است.
	 * @return string|WP_Error
	 */
	public static function parse_decimal( $value, $allow_empty = true ) {
		$value = self::normalize_number( $value );
		if ( is_wp_error( $value ) ) {
			return $value;
		}
		if ( '' === $value && $allow_empty ) {
			return '';
		}
		if ( '' === $value || (float) $value < 0 ) {
			return new WP_Error( 'invalid_decimal', __( 'مقدار قیمت معتبر نیست.', 'rado' ) );
		}
		return wc_format_decimal( $value, wc_get_price_decimals() );
	}

	/** Normalize Excel numbers before WooCommerce strips exponent characters. */
	private static function normalize_number( $value ) {
		$value = trim( self::normalize_digits( $value ) );
		$value = preg_replace( '/[\s\x{00A0}\x{202F}\x{200E}\x{200F}\x{FEFF}]/u', '', $value );
		$value = str_replace( array( '٬', '٫' ), array( ',', '.' ), $value );
		if ( '' === $value ) {
			return '';
		}
		// A single comma with a three-digit suffix is a thousands separator.
		// With both separators, the last separator is the decimal marker.
		if ( false !== strpos( $value, ',' ) ) {
			if ( false !== strpos( $value, '.' ) && strrpos( $value, ',' ) > strrpos( $value, '.' ) ) {
				if ( ! preg_match( '/^[+-]?\d{1,3}(?:\.\d{3})+,\d+$/', $value ) ) {
					return new WP_Error( 'invalid_number', __( 'جداکننده‌های عدد معتبر نیستند.', 'rado' ) );
				}
				$value = str_replace( array( '.', ',' ), array( '', '.' ), $value );
			} elseif ( preg_match( '/^[+-]?\d{1,3}(?:,\d{3})+(?:\.\d+)?$/', $value ) ) {
				$value = str_replace( ',', '', $value );
			} elseif ( preg_match( '/^[+-]?\d+,\d+$/', $value ) ) {
				$value = str_replace( ',', '.', $value );
			} else {
				return new WP_Error( 'invalid_number', __( 'جداکننده‌های عدد معتبر نیستند.', 'rado' ) );
			}
		}
		if ( ! preg_match( '/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][+-]?\d+)?$/', $value ) || ! is_finite( (float) $value ) ) {
			return new WP_Error( 'invalid_number', __( 'عدد معتبر نیست؛ مقدار عددی سلول را بررسی کنید.', 'rado' ) );
		}
		if ( false !== stripos( $value, 'e' ) ) {
			list( $mantissa, $exponent ) = preg_split( '/e/i', $value );
			if ( abs( (int) $exponent ) > 100 ) {
				return new WP_Error( 'invalid_number', __( 'توان عدد خارج از محدوده مجاز است.', 'rado' ) );
			}
			$sign = '-' === $mantissa[0] ? '-' : '';
			$mantissa = ltrim( $mantissa, '+-' );
			$point = strpos( $mantissa, '.' );
			$point = ( false === $point ? strlen( $mantissa ) : $point ) + (int) $exponent;
			$digits = str_replace( '.', '', $mantissa );
			if ( $point <= 0 ) {
				$value = $sign . '0.' . str_repeat( '0', -$point ) . $digits;
			} elseif ( $point >= strlen( $digits ) ) {
				$value = $sign . $digits . str_repeat( '0', $point - strlen( $digits ) );
			} else {
				$value = $sign . substr( $digits, 0, $point ) . '.' . substr( $digits, $point );
			}
		}
		return ltrim( $value, '+' );
	}

	/** Integer stock values, including Excel decimal/scientific notation. */
	public static function parse_stock( $value, $allow_empty = true ) {
		$value = self::normalize_number( $value );
		if ( is_wp_error( $value ) ) {
			return $value;
		}
		if ( '' === $value && $allow_empty ) {
			return '';
		}
		if ( ! preg_match( '/^-?\d+(?:\.0+)?$/', $value ) || (float) $value >= PHP_INT_MAX || (float) $value <= PHP_INT_MIN ) {
			return new WP_Error( 'invalid_stock', __( 'تعداد موجودی باید عدد صحیح در محدوده مجاز باشد.', 'rado' ) );
		}
		return (int) $value;
	}

	/** IDs must be exact positive WooCommerce identifiers; zero means no parent. */
	public static function parse_product_id( $value ) {
		$id = self::parse_stock( $value );
		if ( is_wp_error( $id ) || ( '' !== $id && $id < 0 ) ) {
			return new WP_Error( 'invalid_id', __( 'شناسه محصول باید عدد صحیح و غیرمنفی باشد.', 'rado' ) );
		}
		return '' === $id ? 0 : $id;
	}

	/**
	 * وضعیت‌های مجاز موجودی.
	 *
	 * @return array<string,string>
	 */
	public static function stock_statuses() {
		return array(
			'instock'     => __( 'موجود', 'rado' ),
			'outofstock'  => __( 'ناموجود', 'rado' ),
			'onbackorder' => __( 'در پیش‌خرید', 'rado' ),
		);
	}

	/**
	 * مسیر امن فایل‌های موقت افزونه.
	 *
	 * فایل‌ها ترجیحاً بیرون از web root و با نام پوشه غیرقابل حدس نگهداری می‌شوند.
	 * در میزبان‌هایی که temp سیستم قابل نوشتن نیست، مسیر uploads با پوشه تصادفی
	 * و محافظت وب‌سرور به‌عنوان fallback استفاده می‌شود.
	 *
	 * @return array{path:string,url:string,is_public:bool}
	 */
	public static function storage_dir() {
		$site_hash = substr( hash_hmac( 'sha256', home_url( '/' ), wp_salt( 'auth' ) ), 0, 20 );
		$temp_base = get_temp_dir();
		$path      = trailingslashit( $temp_base ) . 'rado-product-manager-' . $site_hash;
		$url       = '';
		$is_public = false;
		if ( ! function_exists( 'wp_is_writable' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		if ( ! is_dir( $temp_base ) || ! wp_is_writable( $temp_base ) ) {
			$uploads   = wp_upload_dir();
			$path      = trailingslashit( $uploads['basedir'] ) . '.rado-product-manager-' . $site_hash;
			$url       = trailingslashit( $uploads['baseurl'] ) . '.rado-product-manager-' . $site_hash;
			$is_public = true;
		}
		if ( ! is_dir( $path ) ) {
			wp_mkdir_p( $path );
		}
		if ( is_dir( $path ) ) {
			chmod( $path, 0700 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod
		}
		return array( 'path' => $path, 'url' => $url, 'is_public' => $is_public );
	}

	/**
	 * پاک‌سازی فایل‌های عملیاتی قدیمی و مسیر فایل Jobهای منقضی.
	 *
	 * @param int $max_age حداکثر عمر فایل بر حسب ثانیه.
	 * @return int تعداد فایل‌های حذف‌شده.
	 */
	public static function cleanup_temp_files( $max_age = 172800 ) {
		$storage = self::storage_dir();
		$path    = $storage['path'];
		$deleted = 0;
		$cutoff  = time() - max( HOUR_IN_SECONDS, absint( $max_age ) );

		if ( is_dir( $path ) && is_readable( $path ) ) {
			$iterator = new FilesystemIterator( $path, FilesystemIterator::SKIP_DOTS );
			foreach ( $iterator as $file ) {
				$name = $file->getFilename();
				if ( $file->isDir() && 0 === strpos( $name, 'xlsx-import-' ) && $file->getMTime() < $cutoff ) {
					self::remove_temp_directory( $file->getPathname() );
					continue;
				}
				if ( ! $file->isFile() || ! preg_match( '/^(?:import-|rado-products-|ostadno-products-|sheet-|bulk-)/', $name ) ) {
					continue;
				}
				if ( $file->getMTime() < $cutoff ) {
					$file_path = $file->getPathname();
					wp_delete_file( $file_path );
					if ( ! file_exists( $file_path ) ) {
						++$deleted;
					}
				}
			}
		}

		global $wpdb;
		if ( class_exists( 'OWPM_DB' ) ) {
			$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- مسیر فایل‌های منقضی در جدول اختصاصی افزونه پاک می‌شود.
				$wpdb->prepare(
					"UPDATE %i SET file_path = '' WHERE file_path <> '' AND updated_at < %s",
					OWPM_DB::jobs_table(),
					gmdate( 'Y-m-d H:i:s', $cutoff )
				)
			);
		}

		return $deleted;
	}

	/** حذف فایل‌های موقت نسخه‌های قدیمی از پوشه عمومی uploads. */
	public static function cleanup_legacy_storage() {
		$uploads = wp_upload_dir();
		$path    = trailingslashit( $uploads['basedir'] ) . 'ostadno-product-manager';
		if ( ! is_dir( $path ) || ! is_readable( $path ) ) {
			return;
		}
		$iterator = new FilesystemIterator( $path, FilesystemIterator::SKIP_DOTS );
		foreach ( $iterator as $file ) {
			$name = $file->getFilename();
			if ( $file->isDir() && 0 === strpos( $name, 'xlsx-import-' ) ) {
				self::remove_temp_directory( $file->getPathname() );
			} elseif ( $file->isFile() && preg_match( '/^(?:import-|rado-products-|ostadno-products-|sheet-)/', $name ) ) {
				wp_delete_file( $file->getPathname() );
			}
		}

		global $wpdb;
		if ( class_exists( 'OWPM_DB' ) ) {
			$like       = $wpdb->esc_like( trailingslashit( $path ) ) . '%';
			$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- مسیر فایل‌های قدیمی در جدول اختصاصی افزونه پاک می‌شود.
				$wpdb->prepare(
					"UPDATE %i SET file_path = '' WHERE file_path LIKE %s",
					OWPM_DB::jobs_table(),
					$like
				)
			);
		}
	}

	/** حذف بازگشتی فقط برای پوشه موقت XLSX شناخته‌شده. */
	private static function remove_temp_directory( $path ) {
		if ( ! is_dir( $path ) || 0 !== strpos( basename( $path ), 'xlsx-import-' ) ) {
			return;
		}
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $path, FilesystemIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $iterator as $item ) {
			if ( $item->isDir() ) {
				@rmdir( $item->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
			} else {
				wp_delete_file( $item->getPathname() );
			}
		}
		@rmdir( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	}

	/**
	 * خنثی‌سازی Formula Injection در CSV.
	 *
	 * @param mixed $value مقدار.
	 * @return string
	 */
	public static function csv_safe( $value ) {
		$value = (string) $value;
		if ( preg_match( '/^[=+\-@]/u', $value ) ) {
			return "'" . $value;
		}
		return $value;
	}

	/**
	 * بازگرداندن مقدار محافظت‌شده توسط خروجی خود افزونه.
	 *
	 * @param mixed $value مقدار.
	 * @return string
	 */
	public static function csv_unprotect( $value ) {
		$value = (string) $value;
		if ( preg_match( "/^'[=+\-@]/u", $value ) ) {
			return substr( $value, 1 );
		}
		return $value;
	}

	/**
	 * بررسی دسترسی مدیر محصولات.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * پاسخ خطای استاندارد AJAX.
	 *
	 * @param string $message متن.
	 * @param int    $status کد HTTP.
	 * @return void
	 */
	public static function ajax_error( $message, $status = 400 ) {
		wp_send_json_error( array( 'message' => $message ), $status );
	}
}
