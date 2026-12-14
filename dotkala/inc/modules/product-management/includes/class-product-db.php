<?php
/**
 * جداول اختصاصی عملیات مدیریت محصولات.
 *
 * @package Rado_Product_Manager
 */

defined( 'ABSPATH' ) || exit;

final class OWPM_DB {
	const DB_VERSION = '1.1.4.2';

	/** @return string */
	public static function jobs_table() {
		global $wpdb;
		return $wpdb->prefix . 'owpm_jobs';
	}

	/** @return string */
	public static function items_table() {
		global $wpdb;
		return $wpdb->prefix . 'owpm_job_items';
	}

	/** فعال‌سازی. */
	public static function activate() {
		self::create_tables();
		self::protect_storage();
		OWPM_Utils::cleanup_legacy_storage();
		if ( ! wp_next_scheduled( 'owpm_cleanup_temp_files' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', 'owpm_cleanup_temp_files' );
		}
	}

	/** توقف زمان‌بندی هنگام غیرفعال‌سازی؛ داده‌ها حذف نمی‌شوند. */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'owpm_cleanup_temp_files' );
	}

	/** ارتقای امن ساختار. */
	public static function maybe_upgrade() {
		if ( self::DB_VERSION !== get_option( 'owpm_db_version' ) ) {
			self::create_tables();
			self::protect_storage();
			OWPM_Utils::cleanup_legacy_storage();
		}
		if ( ! wp_next_scheduled( 'owpm_cleanup_temp_files' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', 'owpm_cleanup_temp_files' );
		}
	}

	/** ساخت جداول. */
	private static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$jobs    = self::jobs_table();
		$items   = self::items_table();

		$sql_jobs = "CREATE TABLE {$jobs} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			token varchar(64) NOT NULL,
			type varchar(20) NOT NULL,
			status varchar(30) NOT NULL DEFAULT 'pending',
			file_name varchar(255) NOT NULL DEFAULT '',
			file_path text NULL,
			context longtext NULL,
			total bigint(20) unsigned NOT NULL DEFAULT 0,
			processed bigint(20) unsigned NOT NULL DEFAULT 0,
			succeeded bigint(20) unsigned NOT NULL DEFAULT 0,
			failed bigint(20) unsigned NOT NULL DEFAULT 0,
			skipped bigint(20) unsigned NOT NULL DEFAULT 0,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY token (token),
				KEY type_status (type,status),
				KEY user_created (user_id,created_at),
			KEY created_at (created_at)
		) {$charset};";

		$sql_items = "CREATE TABLE {$items} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			job_id bigint(20) unsigned NOT NULL,
			`row_number` bigint(20) unsigned NOT NULL DEFAULT 0,
			product_id bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(30) NOT NULL DEFAULT 'ready',
			message text NULL,
			old_values longtext NULL,
			new_values longtext NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY job_status (job_id,status),
			KEY product_id (product_id)
		) {$charset};";

		dbDelta( $sql_jobs );
		dbDelta( $sql_items );

		// سازگاری استادنو با MySQL 8: row_number کلمه رزروشده است؛
		// نسخه دیتابیس فقط وقتی ثبت می‌شود که هر دو جدول واقعاً ساخته شده باشند.
		$jobs_exists  = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $jobs ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$items_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $items ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $jobs_exists === $jobs && $items_exists === $items ) {
			update_option( 'owpm_db_version', self::DB_VERSION, false );
		}
	}

	/** جلوگیری از دسترسی مستقیم به فایل‌های موقت. */
	private static function protect_storage() {
		$storage = OWPM_Utils::storage_dir();
		$index   = trailingslashit( $storage['path'] ) . 'index.php';
		$access  = trailingslashit( $storage['path'] ) . '.htaccess';
		$webconfig = trailingslashit( $storage['path'] ) . 'web.config';
		if ( ! file_exists( $index ) ) {
			file_put_contents( $index, "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		if ( ! file_exists( $access ) ) {
			file_put_contents( $access, "Options -Indexes\n<FilesMatch \".*\">\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n</FilesMatch>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		if ( ! file_exists( $webconfig ) ) {
			file_put_contents( $webconfig, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><security><authorization><remove users=\"*\" roles=\"\" verbs=\"\"/><add accessType=\"Deny\" users=\"*\"/></authorization></security></system.webServer></configuration>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
	}
}
