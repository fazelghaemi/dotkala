<?php
/**
 * موتور سبک Excel XLSX برای مدیریت محصولات فروشگاه.
 *
 * بدون کتابخانه خارجی، با ZipArchive یا PclZip هسته وردپرس کار می‌کند و
 * برای فارسی از XML استاندارد UTF-8 استفاده می‌کند.
 *
 * @package Rado_Product_Manager
 */

defined( 'ABSPATH' ) || exit;

final class OWPM_XLSX {
	/** نام شیت خروجی مدیریت محصولات. */
	const SHEET_NAME = 'محصولات فروشگاه';

	/**
	 * شروع فایل XML شیت برای خروجی مرحله‌ای.
	 *
	 * @param string $sheet_path مسیر XML موقت.
	 * @param array  $fields ستون‌های فنی داخلی.
	 * @param array  $headers عنوان‌های نمایشی فارسی؛ ترتیب باید مطابق fields باشد.
	 * @return true|WP_Error
	 */
	public static function start_sheet( $sheet_path, $fields, $headers = array() ) {
		$handle = fopen( $sheet_path, 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle ) {
			return new WP_Error( 'xlsx_sheet_open_failed', __( 'ساخت فایل موقت Excel ممکن نشد.', 'rado' ) );
		}

		$xml  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
		$xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
		$xml .= '<sheetViews><sheetView workbookViewId="0" rightToLeft="1" zoomScale="90">';
		$xml .= '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>';
		$xml .= '<selection pane="bottomLeft" activeCell="A2" sqref="A2"/>';
		$xml .= '</sheetView></sheetViews>';
		$xml .= '<sheetFormatPr defaultRowHeight="18"/>';
		$xml .= self::columns_xml( $fields );
		$xml .= '<sheetData>';
		$headers = count( (array) $headers ) === count( (array) $fields ) ? array_values( $headers ) : array_values( $fields );
		$xml .= self::row_xml( 1, $fields, $headers, true );

		$written = fwrite( $handle, $xml ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		if ( false === $written ) {
			return new WP_Error( 'xlsx_sheet_write_failed', __( 'نوشتن فایل Excel ممکن نشد.', 'rado' ) );
		}
		return true;
	}

	/**
	 * افزودن ردیف‌ها به شیت موقت.
	 *
	 * @param string $sheet_path مسیر XML.
	 * @param array  $fields ستون‌ها.
	 * @param array  $rows ردیف‌ها.
	 * @param int    $row_index شماره آخرین ردیف نوشته‌شده، با ارجاع.
	 * @return true|WP_Error
	 */
	public static function append_rows( $sheet_path, $fields, $rows, &$row_index ) {
		$handle = fopen( $sheet_path, 'ab' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle ) {
			return new WP_Error( 'xlsx_sheet_append_failed', __( 'ادامه ساخت فایل Excel ممکن نشد.', 'rado' ) );
		}
		foreach ( (array) $rows as $row ) {
			++$row_index;
			if ( false === fwrite( $handle, self::row_xml( $row_index, $fields, $row, false ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
				fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
				return new WP_Error( 'xlsx_sheet_write_failed', __( 'نوشتن یکی از ردیف‌های Excel ممکن نشد.', 'rado' ) );
			}
		}
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		return true;
	}

	/**
	 * نهایی‌سازی XLSX و فشرده‌سازی پکیج OpenXML.
	 *
	 * @param string $sheet_path XML موقت شیت.
	 * @param string $output_path مسیر XLSX نهایی.
	 * @param array  $fields ستون‌ها.
	 * @param int    $last_row آخرین شماره ردیف.
	 * @return true|WP_Error
	 */
	public static function finalize( $sheet_path, $output_path, $fields, $last_row ) {
		if ( ! is_readable( $sheet_path ) ) {
			return new WP_Error( 'xlsx_sheet_missing', __( 'فایل موقت Excel پیدا نشد.', 'rado' ) );
		}
		$last_col = self::column_letter( max( 1, count( $fields ) ) );
		$tail     = '</sheetData><autoFilter ref="A1:' . esc_attr( $last_col ) . max( 1, absint( $last_row ) ) . '"/>';
		$tail    .= '<pageMargins left="0.7" right="0.7" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>';
		$tail    .= '</worksheet>';
		$handle   = fopen( $sheet_path, 'ab' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle || false === fwrite( $handle, $tail ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
			if ( $handle ) {
				fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			}
			return new WP_Error( 'xlsx_finalize_failed', __( 'نهایی‌سازی شیت Excel ممکن نشد.', 'rado' ) );
		}
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		$root = trailingslashit( dirname( $sheet_path ) ) . 'xlsx-' . wp_generate_password( 12, false, false );
		$dirs = array(
			$root,
			$root . '/_rels',
			$root . '/docProps',
			$root . '/xl',
			$root . '/xl/_rels',
			$root . '/xl/worksheets',
		);
		foreach ( $dirs as $dir ) {
			if ( ! wp_mkdir_p( $dir ) ) {
				self::remove_dir( $root );
				return new WP_Error( 'xlsx_temp_dir_failed', __( 'ساخت پوشه موقت Excel ممکن نشد.', 'rado' ) );
			}
		}

		$created = gmdate( 'Y-m-d\TH:i:s\Z' );
		$files   = array(
			'[Content_Types].xml'      => self::content_types_xml(),
			'_rels/.rels'              => self::root_rels_xml(),
			'docProps/app.xml'         => self::app_xml(),
			'docProps/core.xml'        => self::core_xml( $created ),
			'xl/workbook.xml'          => self::workbook_xml(),
			'xl/_rels/workbook.xml.rels' => self::workbook_rels_xml(),
			'xl/styles.xml'            => self::styles_xml(),
		);
		foreach ( $files as $relative => $contents ) {
			if ( false === file_put_contents( $root . '/' . $relative, $contents ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				self::remove_dir( $root );
				return new WP_Error( 'xlsx_package_write_failed', __( 'ساخت ساختار فایل Excel ممکن نشد.', 'rado' ) );
			}
		}
		if ( ! copy( $sheet_path, $root . '/xl/worksheets/sheet1.xml' ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy
			self::remove_dir( $root );
			return new WP_Error( 'xlsx_sheet_copy_failed', __( 'قرار دادن داده‌ها داخل فایل Excel ممکن نشد.', 'rado' ) );
		}

		$result = self::create_zip( $root, $output_path );
		self::remove_dir( $root );
		wp_delete_file( $sheet_path );
		return $result;
	}

	/**
	 * تبدیل XLSX ویرایش‌شده به CSV داخلی برای استفاده از Import امن موجود افزونه.
	 *
	 * @param string $xlsx_path فایل Excel.
	 * @param string $csv_path فایل CSV داخلی.
	 * @return true|WP_Error
	 */
	public static function convert_to_csv( $xlsx_path, $csv_path ) {
		$extract_dir = trailingslashit( dirname( $csv_path ) ) . 'xlsx-import-' . wp_generate_password( 12, false, false );
		if ( ! wp_mkdir_p( $extract_dir ) ) {
			return new WP_Error( 'xlsx_extract_dir_failed', __( 'ساخت پوشه موقت برای خواندن Excel ممکن نشد.', 'rado' ) );
		}

		$extracted = self::extract_zip( $xlsx_path, $extract_dir );
		if ( is_wp_error( $extracted ) ) {
			self::remove_dir( $extract_dir );
			return $extracted;
		}

		$sheet_file = self::first_sheet_file( $extract_dir );
		if ( ! $sheet_file || ! is_readable( $sheet_file ) ) {
			self::remove_dir( $extract_dir );
			return new WP_Error( 'xlsx_sheet_not_found', __( 'شیت محصولات داخل فایل Excel پیدا نشد.', 'rado' ) );
		}

		$shared = array();
		$shared_file = $extract_dir . '/xl/sharedStrings.xml';
		if ( is_readable( $shared_file ) ) {
			$shared_result = self::read_shared_strings( $shared_file );
			if ( is_wp_error( $shared_result ) ) {
				self::remove_dir( $extract_dir );
				return $shared_result;
			}
			$shared = $shared_result;
		}

		$out = fopen( $csv_path, 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $out ) {
			self::remove_dir( $extract_dir );
			return new WP_Error( 'xlsx_csv_open_failed', __( 'ساخت فایل داخلی برای تحلیل Excel ممکن نشد.', 'rado' ) );
		}

		$row_count = 0;
		$header_width = 0;
		$sheet_row = 0;
		$result    = self::stream_xml_items(
			$sheet_file,
			'row',
			static function ( $row_xml ) use ( &$row_count, &$header_width, &$sheet_row, $out, $shared ) {
				$current_row = preg_match( '/^<row\b[^>]*\br="(\d+)"/i', $row_xml, $row_match ) ? (int) $row_match[1] : $sheet_row + 1;
				if ( $current_row <= $sheet_row || $current_row > 1048576 ) {
					return new WP_Error( 'xlsx_row_invalid', __( 'شماره ردیف Excel معتبر نیست.', 'rado' ) );
				}
				$row = self::parse_row( $row_xml, $shared, $header_width );
				if ( is_wp_error( $row ) ) {
					return $row;
				}
				if ( 0 === $header_width ) {
					while ( $row && '' === (string) end( $row ) ) {
						array_pop( $row );
					}
					if ( ! $row ) {
						return new WP_Error( 'xlsx_header_missing', __( 'ردیف اول Excel باید نام ستون‌ها باشد.', 'rado' ) );
					}
					$header_width = count( $row );
				}
				while ( ++$sheet_row < $current_row ) {
					self::write_csv_row( $out, array( '' ) );
				}
				self::write_csv_row( $out, $row );
				++$row_count;
				return true;
			}
		);
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		self::remove_dir( $extract_dir );

		if ( is_wp_error( $result ) ) {
			wp_delete_file( $csv_path );
			return $result;
		}
		if ( $row_count < 2 ) {
			wp_delete_file( $csv_path );
			return new WP_Error( 'xlsx_no_data', __( 'فایل Excel داده قابل استفاده‌ای ندارد.', 'rado' ) );
		}
		return true;
	}

	/** ساخت XML یک ردیف. */
	private static function row_xml( $row_index, $fields, $values, $header = false ) {
		$xml = '<row r="' . absint( $row_index ) . '"' . ( $header ? ' ht="24" customHeight="1"' : '' ) . '>';
		foreach ( array_values( (array) $values ) as $index => $value ) {
			$field = $fields[ $index ] ?? '';
			$ref   = self::column_letter( $index + 1 ) . absint( $row_index );
			if ( $header ) {
				$xml .= self::text_cell_xml( $ref, $value, 1 );
				continue;
			}
			if ( in_array( $field, array( 'product_id', 'parent_id', 'stock_quantity' ), true ) && '' !== (string) $value && is_numeric( $value ) ) {
				$xml .= '<c r="' . $ref . '" s="4"><v>' . self::number_value( $value ) . '</v></c>';
			} elseif ( in_array( $field, array( 'regular_price', 'sale_price' ), true ) && '' !== (string) $value && is_numeric( $value ) ) {
				$xml .= '<c r="' . $ref . '" s="2"><v>' . self::number_value( $value ) . '</v></c>';
			} else {
				$xml .= self::text_cell_xml( $ref, $value, 3 );
			}
		}
		return $xml . '</row>';
	}

	/** سلول متنی UTF-8 با inline string. */
	private static function text_cell_xml( $ref, $value, $style ) {
		$value = self::clean_xml_text( (string) $value );
		$space = ( preg_match( '/^\s|\s$/u', $value ) ) ? ' xml:space="preserve"' : '';
		return '<c r="' . esc_attr( $ref ) . '" s="' . absint( $style ) . '" t="inlineStr"><is><t' . $space . '>' . self::xml_escape( $value ) . '</t></is></c>';
	}

	/** مقدار عددی امن برای XML. */
	private static function number_value( $value ) {
		$value = OWPM_Utils::normalize_digits( $value );
		$value = str_replace( array( ',', '٬', ' ' ), '', $value );
		$value = str_replace( '٫', '.', $value );
		return is_numeric( $value ) ? $value : '0';
	}

	/** عرض ستون‌ها. */
	private static function columns_xml( $fields ) {
		$widths = array(
			'product_id' => 13, 'parent_id' => 13, 'product_type' => 15, 'sku' => 22, 'name' => 42,
			'regular_price' => 18, 'sale_price' => 18, 'stock_quantity' => 15, 'stock_status' => 16,
			'publish_status' => 16, 'categories' => 35, 'attributes' => 45, 'variation_details' => 44,
		);
		$xml = '<cols>';
		foreach ( array_values( (array) $fields ) as $index => $field ) {
			$width = isset( $widths[ $field ] ) ? $widths[ $field ] : 18;
			$col   = $index + 1;
			$xml  .= '<col min="' . $col . '" max="' . $col . '" width="' . $width . '" customWidth="1"/>';
		}
		return $xml . '</cols>';
	}

	/** تبدیل شماره ستون به A/B/AA. */
	private static function column_letter( $index ) {
		$index  = max( 1, absint( $index ) );
		$letter = '';
		while ( $index > 0 ) {
			$index--;
			$letter = chr( 65 + ( $index % 26 ) ) . $letter;
			$index  = intdiv( $index, 26 );
		}
		return $letter;
	}

	/** ساخت ZIP استاندارد XLSX. */
	private static function create_zip( $root, $output_path ) {
		if ( file_exists( $output_path ) ) {
			wp_delete_file( $output_path );
		}
		if ( class_exists( 'ZipArchive' ) ) {
			$zip = new ZipArchive();
			if ( true !== $zip->open( $output_path, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
				return new WP_Error( 'xlsx_zip_failed', __( 'ساخت فایل فشرده Excel ممکن نشد.', 'rado' ) );
			}
			$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
			foreach ( $iterator as $file ) {
				if ( $file->isFile() ) {
					$relative = str_replace( '\\', '/', substr( $file->getPathname(), strlen( trailingslashit( $root ) ) ) );
					$zip->addFile( $file->getPathname(), $relative );
				}
			}
			$zip->close();
			return is_readable( $output_path ) ? true : new WP_Error( 'xlsx_zip_missing', __( 'فایل Excel نهایی ساخته نشد.', 'rado' ) );
		}

		if ( ! self::load_pclzip() ) {
			return new WP_Error( 'xlsx_zip_unavailable', __( 'برای ساخت Excel، افزونه ZIP سرور یا PclZip وردپرس در دسترس نیست.', 'rado' ) );
		}
		$files    = array();
		$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file ) {
			if ( $file->isFile() ) {
				$files[] = $file->getPathname();
			}
		}
		$archive = new PclZip( $output_path );
		$result  = $archive->create( $files, PCLZIP_OPT_REMOVE_PATH, $root );
		if ( 0 === $result ) {
			return new WP_Error( 'xlsx_pclzip_failed', __( 'ساخت فایل Excel با PclZip ممکن نشد.', 'rado' ) );
		}
		return true;
	}

	/** استخراج XLSX با بررسی مسیرهای خطرناک. */
	private static function extract_zip( $xlsx_path, $destination ) {
		if ( class_exists( 'ZipArchive' ) ) {
			$zip = new ZipArchive();
			if ( true !== $zip->open( $xlsx_path ) ) {
				return new WP_Error( 'xlsx_open_failed', __( 'فایل Excel قابل باز شدن نیست.', 'rado' ) );
			}
			if ( $zip->numFiles > 1000 ) {
				$zip->close();
				return new WP_Error( 'xlsx_too_complex', __( 'فایل Excel بیش از حد پیچیده است.', 'rado' ) );
			}
			$uncompressed = 0;
			for ( $i = 0; $i < $zip->numFiles; $i++ ) {
				$name = (string) $zip->getNameIndex( $i );
				$stat = $zip->statIndex( $i );
				$uncompressed += isset( $stat['size'] ) ? (int) $stat['size'] : 0;
				if ( ! self::safe_archive_name( $name ) || $uncompressed > 250 * MB_IN_BYTES ) {
					$zip->close();
					return new WP_Error( 'xlsx_unsafe_archive', __( 'ساختار داخلی یا حجم بازشده فایل Excel معتبر نیست.', 'rado' ) );
				}
			}
			$ok = $zip->extractTo( $destination );
			$zip->close();
			return $ok ? true : new WP_Error( 'xlsx_extract_failed', __( 'استخراج فایل Excel ممکن نشد.', 'rado' ) );
		}

		if ( ! self::load_pclzip() ) {
			return new WP_Error( 'xlsx_zip_unavailable', __( 'برای خواندن Excel، ZIP سرور یا PclZip وردپرس در دسترس نیست.', 'rado' ) );
		}
		$archive = new PclZip( $xlsx_path );
		$list    = $archive->listContent();
		if ( 0 === $list || ! is_array( $list ) ) {
			return new WP_Error( 'xlsx_open_failed', __( 'فایل Excel معتبر نیست یا قابل باز شدن نیست.', 'rado' ) );
		}
		if ( count( $list ) > 1000 ) {
			return new WP_Error( 'xlsx_too_complex', __( 'فایل Excel بیش از حد پیچیده است.', 'rado' ) );
		}
		$uncompressed = 0;
		foreach ( $list as $entry ) {
			$uncompressed += isset( $entry['size'] ) ? (int) $entry['size'] : 0;
			if ( empty( $entry['filename'] ) || ! self::safe_archive_name( $entry['filename'] ) || $uncompressed > 250 * MB_IN_BYTES ) {
				return new WP_Error( 'xlsx_unsafe_archive', __( 'ساختار داخلی یا حجم بازشده فایل Excel معتبر نیست.', 'rado' ) );
			}
		}
		$result = $archive->extract( PCLZIP_OPT_PATH, $destination );
		return 0 === $result ? new WP_Error( 'xlsx_extract_failed', __( 'استخراج فایل Excel ممکن نشد.', 'rado' ) ) : true;
	}

	/** مسیر اولین worksheet واقعی. */
	private static function first_sheet_file( $root ) {
		$workbook = $root . '/xl/workbook.xml';
		$rels     = $root . '/xl/_rels/workbook.xml.rels';
		if ( is_readable( $workbook ) && is_readable( $rels ) ) {
			$wb = file_get_contents( $workbook ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$rl = file_get_contents( $rels ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( preg_match( '/<sheet\b[^>]*\br:id="([^"]+)"/i', (string) $wb, $sheet_match ) ) {
				$id = preg_quote( $sheet_match[1], '/' );
				if ( preg_match( '/<Relationship\b(?=[^>]*\bId="' . $id . '")(?=[^>]*\bTarget="([^"]+)")[^>]*\/?\s*>/i', (string) $rl, $rel_match ) ) {
					$target = html_entity_decode( $rel_match[1], ENT_QUOTES | ENT_XML1, 'UTF-8' );
					$target = ltrim( str_replace( '\\', '/', $target ), '/' );
					if ( 0 === strpos( $target, 'xl/' ) ) {
						$candidate = $root . '/' . $target;
					} else {
						$candidate = $root . '/xl/' . $target;
					}
					$real_root = realpath( $root );
					$real_file = realpath( $candidate );
					if ( $real_root && $real_file && 0 === strpos( $real_file, $real_root . DIRECTORY_SEPARATOR ) ) {
						return $real_file;
					}
				}
			}
		}
		$fallback = $root . '/xl/worksheets/sheet1.xml';
		if ( is_readable( $fallback ) ) {
			return $fallback;
		}
		$files = glob( $root . '/xl/worksheets/sheet*.xml' );
		return ! empty( $files ) ? reset( $files ) : '';
	}

	/** خواندن sharedStrings به شکل جریان‌محور. */
	private static function read_shared_strings( $file ) {
		$strings = array();
		$result  = self::stream_xml_items(
			$file,
			'si',
			static function ( $xml ) use ( &$strings ) {
				$strings[] = self::xml_text_nodes( $xml );
				return true;
			}
		);
		return is_wp_error( $result ) ? $result : $strings;
	}

	/** پارس یک row از Worksheet. */
	private static function parse_row( $row_xml, $shared, $width = 0 ) {
		$row     = array();
		$max_col = 0;
		if ( ! preg_match_all( '/<c\b([^>]*?)(?:\/>|>(.*?)<\/c>)/si', $row_xml, $cells, PREG_SET_ORDER ) ) {
			return $row;
		}
		foreach ( $cells as $cell ) {
			$attrs   = $cell[1] ?? '';
			$content = $cell[2] ?? '';
			if ( ! preg_match( '/\br="([A-Z]+)\d+"/i', $attrs, $ref_match ) ) {
				continue;
			}
			$index   = self::column_index( strtoupper( $ref_match[1] ) );
			if ( $index < 1 || $index > 16384 ) {
				return new WP_Error( 'xlsx_column_invalid', __( 'ستون Excel خارج از محدوده مجاز است.', 'rado' ) );
			}
			$max_col = max( $max_col, $index );
			$type    = '';
			if ( preg_match( '/\bt="([^"]+)"/i', $attrs, $type_match ) ) {
				$type = strtolower( $type_match[1] );
			}
			$value = '';
			if ( 's' === $type ) {
				if ( preg_match( '/<v>(.*?)<\/v>/si', $content, $value_match ) ) {
					$shared_index = absint( trim( $value_match[1] ) );
					$value = isset( $shared[ $shared_index ] ) ? $shared[ $shared_index ] : '#RADO_STRING_ERROR';
				}
			} elseif ( 'inlinestr' === $type ) {
				$value = self::xml_text_nodes( $content );
			} elseif ( preg_match( '/<v>(.*?)<\/v>/si', $content, $value_match ) ) {
				$value = html_entity_decode( trim( $value_match[1] ), ENT_QUOTES | ENT_XML1, 'UTF-8' );
			}
			if ( 'e' === $type || ( preg_match( '/<f\b/i', $content ) && '' === $value && ! ( 'str' === $type && preg_match( '/<v(?:\s[^>]*)?(?:>.*?<\/v>|\s*\/>)/si', $content ) ) ) ) {
				$value = '#RADO_FORMULA_ERROR';
			}
			$row[ $index - 1 ] = $value;
		}
		$max_col = max( $max_col, $width );
		if ( $max_col > 0 ) {
			for ( $i = 0; $i < $max_col; $i++ ) {
				if ( ! array_key_exists( $i, $row ) ) {
					$row[ $i ] = '';
				}
			}
			ksort( $row );
		}
		while ( $width && count( $row ) > $width && '' === (string) end( $row ) ) {
			array_pop( $row );
		}
		return array_values( $row );
	}

	/** شماره ستون از حروف Excel. */
	private static function column_index( $letters ) {
		$index = 0;
		foreach ( str_split( strtoupper( $letters ) ) as $char ) {
			$index = ( $index * 26 ) + ( ord( $char ) - 64 );
		}
		return max( 1, $index );
	}

	/** گرفتن متن تمام tها (shared/inline/rich text). */
	private static function xml_text_nodes( $xml ) {
		$text = '';
		if ( preg_match_all( '/<t\b[^>]*>(.*?)<\/t>/si', $xml, $matches ) ) {
			foreach ( $matches[1] as $part ) {
				$text .= html_entity_decode( $part, ENT_QUOTES | ENT_XML1, 'UTF-8' );
			}
		}
		return str_replace( array( '_x000D_', '_x000A_' ), array( "\r", "\n" ), $text );
	}

	/**
	 * پیمایش عنصرهای XML بدون نیاز به XMLReader/SimpleXML.
	 * برای فایل‌های بزرگ فقط یک row/si در حافظه نگه داشته می‌شود.
	 */
	private static function stream_xml_items( $file, $tag, $callback ) {
		$handle = fopen( $file, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle ) {
			return new WP_Error( 'xlsx_xml_read_failed', __( 'خواندن ساختار داخلی Excel ممکن نشد.', 'rado' ) );
		}
		$buffer    = '';
		$open      = '<' . $tag;
		$close     = '</' . $tag . '>';
		$close_len = strlen( $close );
		while ( ! feof( $handle ) || '' !== $buffer ) {
			if ( ! feof( $handle ) ) {
				$chunk = fread( $handle, 65536 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
				if ( false === $chunk ) {
					fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
					return new WP_Error( 'xlsx_xml_read_failed', __( 'خواندن فایل Excel متوقف شد.', 'rado' ) );
				}
				$buffer .= $chunk;
			}
			$start = strpos( $buffer, $open );
			if ( false === $start ) {
				if ( feof( $handle ) ) {
					break;
				}
				$buffer = substr( $buffer, -64 );
				continue;
			}
			if ( $start > 0 ) {
				$buffer = substr( $buffer, $start );
			}
			if ( preg_match( '/^<' . preg_quote( $tag, '/' ) . '\b[^>]*\/>/s', $buffer, $empty_item ) ) {
				$result = call_user_func( $callback, $empty_item[0] );
				$buffer = substr( $buffer, strlen( $empty_item[0] ) );
				if ( is_wp_error( $result ) ) {
					fclose( $handle );
					return $result;
				}
				continue;
			}
			$end = strpos( $buffer, $close );
			if ( false === $end ) {
				if ( feof( $handle ) || strlen( $buffer ) > 16 * MB_IN_BYTES ) {
					fclose( $handle );
					return new WP_Error( 'xlsx_xml_invalid', __( 'ساختار ردیف Excel ناقص یا بیش از حد بزرگ است.', 'rado' ) );
				}
				continue;
			}
			$item   = substr( $buffer, 0, $end + $close_len );
			$buffer = substr( $buffer, $end + $close_len );
			$result = call_user_func( $callback, $item );
			if ( is_wp_error( $result ) ) {
				fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
				return $result;
			}
		}
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		return true;
	}

	/** CSV داخلی استاندارد. */
	private static function write_csv_row( $handle, $values ) {
		$cells = array();
		foreach ( (array) $values as $value ) {
			$cells[] = '"' . str_replace( '"', '""', (string) $value ) . '"';
		}
		fwrite( $handle, implode( ',', $cells ) . "\r\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	}

	/** اعتبار نام داخل Archive برای جلوگیری از path traversal. */
	private static function safe_archive_name( $name ) {
		$name = str_replace( '\\', '/', (string) $name );
		return '' !== $name && '/' !== substr( $name, 0, 1 ) && ! preg_match( '#(^|/)\.\.(/|$)#', $name ) && ! preg_match( '/^[A-Za-z]:/', $name );
	}

	/** بارگذاری PclZip هسته وردپرس. */
	private static function load_pclzip() {
		if ( class_exists( 'PclZip' ) ) {
			return true;
		}
		$file = ABSPATH . 'wp-admin/includes/class-pclzip.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
		return class_exists( 'PclZip' );
	}

	/** حذف recursive پوشه موقت. */
	private static function remove_dir( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		$items = scandir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_scandir
		foreach ( (array) $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}
			$path = $dir . DIRECTORY_SEPARATOR . $item;
			if ( is_dir( $path ) ) {
				self::remove_dir( $path );
			} else {
				wp_delete_file( $path );
			}
		}
		@rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir,WordPress.PHP.NoSilencedErrors.Discouraged
	}

	/** پاکسازی کاراکترهای غیرمجاز XML 1.0. */
	private static function clean_xml_text( $value ) {
		return preg_replace( '/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', (string) $value );
	}

	/** Escape XML. */
	private static function xml_escape( $value ) {
		return htmlspecialchars( (string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8' );
	}

	/** فایل‌های ثابت OpenXML. */
	private static function content_types_xml() {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
			. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
			. '<Default Extension="xml" ContentType="application/xml"/>'
			. '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
			. '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
			. '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
			. '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
			. '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
			. '</Types>';
	}

	private static function root_rels_xml() {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
			. '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
			. '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
			. '</Relationships>';
	}

	private static function workbook_xml() {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
			. '<bookViews><workbookView xWindow="0" yWindow="0" windowWidth="24000" windowHeight="12000"/></bookViews>'
			. '<sheets><sheet name="' . self::xml_escape( self::SHEET_NAME ) . '" sheetId="1" r:id="rId1"/></sheets>'
			. '<calcPr calcId="191029" fullCalcOnLoad="1"/></workbook>';
	}

	private static function workbook_rels_xml() {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
			. '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
			. '</Relationships>';
	}

	private static function app_xml() {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
			. '<Application>Dotkala Product Management</Application><DocSecurity>0</DocSecurity><ScaleCrop>false</ScaleCrop>'
			. '<HeadingPairs><vt:vector size="2" baseType="variant"><vt:variant><vt:lpstr>Worksheets</vt:lpstr></vt:variant><vt:variant><vt:i4>1</vt:i4></vt:variant></vt:vector></HeadingPairs>'
			. '<TitlesOfParts><vt:vector size="1" baseType="lpstr"><vt:lpstr>' . self::xml_escape( self::SHEET_NAME ) . '</vt:lpstr></vt:vector></TitlesOfParts>'
			. '<Company>Dotkala</Company><LinksUpToDate>false</LinksUpToDate><SharedDoc>false</SharedDoc><HyperlinksChanged>false</HyperlinksChanged><AppVersion>1.0</AppVersion>'
			. '</Properties>';
	}

	private static function core_xml( $created ) {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
			. '<dc:creator>Dotkala</dc:creator><cp:lastModifiedBy>Dotkala</cp:lastModifiedBy><dc:title>خروجی محصولات ووکامرس</dc:title>'
			. '<dcterms:created xsi:type="dcterms:W3CDTF">' . esc_html( $created ) . '</dcterms:created><dcterms:modified xsi:type="dcterms:W3CDTF">' . esc_html( $created ) . '</dcterms:modified>'
			. '</cp:coreProperties>';
	}

	private static function styles_xml() {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
						. '<fonts count="2"><font><sz val="11"/><name val="Calibri"/><family val="2"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/><family val="2"/></font></fonts>'
			. '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFA90040"/><bgColor indexed="64"/></patternFill></fill></fills>'
			. '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFE2E5EA"/></left><right style="thin"><color rgb="FFE2E5EA"/></right><top style="thin"><color rgb="FFE2E5EA"/></top><bottom style="thin"><color rgb="FFE2E5EA"/></bottom><diagonal/></border></borders>'
			. '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
			. '<cellXfs count="5">'
			. '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
			. '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
			. '<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
			. '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1" readingOrder="2"/></xf>'
			. '<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
			. '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
			. '</styleSheet>';
	}
}
