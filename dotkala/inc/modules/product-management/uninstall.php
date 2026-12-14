<?php
/**
 * پاک‌سازی امن فایل‌های موقت مدیریت محصولات.
 *
 * @package Rado_Product_Manager
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/** حذف فایل‌های موقت همین افزونه از مسیرهای شناخته‌شده. */
function owpm_uninstall_remove_temp_files() {
	$site_hash = substr( hash_hmac( 'sha256', home_url( '/' ), wp_salt( 'auth' ) ), 0, 20 );
	$uploads   = wp_upload_dir();
	$paths     = array(
		trailingslashit( get_temp_dir() ) . 'rado-product-manager-' . $site_hash,
		trailingslashit( $uploads['basedir'] ) . '.rado-product-manager-' . $site_hash,
		trailingslashit( get_temp_dir() ) . 'ostadno-product-manager-' . $site_hash,
		trailingslashit( $uploads['basedir'] ) . '.ostadno-product-manager-' . $site_hash,
		trailingslashit( $uploads['basedir'] ) . 'ostadno-product-manager',
	);

	foreach ( array_unique( $paths ) as $path ) {
		if ( ! is_dir( $path ) || ! preg_match( '/^(?:\.?rado-product-manager|\.?ostadno-product-manager)/', basename( $path ) ) ) {
			continue;
		}
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $path, FilesystemIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $iterator as $file ) {
			if ( $file->isDir() ) {
				@rmdir( $file->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
			} elseif ( $file->isFile() || $file->isLink() ) {
				wp_delete_file( $file->getPathname() );
			}
		}
		@rmdir( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	}
}

/** پاک‌سازی داده‌های یک سایت. */
function owpm_uninstall_site_data() {
	global $wpdb;

	wp_clear_scheduled_hook( 'owpm_cleanup_temp_files' );
	owpm_uninstall_remove_temp_files();

	if ( ! get_option( 'owpm_delete_data_on_uninstall', false ) ) {
		return;
	}

	$jobs_table  = $wpdb->prefix . 'owpm_jobs';
	$items_table = $wpdb->prefix . 'owpm_job_items';
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $items_table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- حذف جدول اختصاصی فقط با انتخاب صریح کاربر در Uninstall انجام می‌شود.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $jobs_table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- حذف جدول اختصاصی فقط با انتخاب صریح کاربر در Uninstall انجام می‌شود.

	delete_option( 'owpm_brand_source' );
	delete_option( 'owpm_db_version' );
	delete_option( 'owpm_delete_data_on_uninstall' );

	$patterns = array(
		$wpdb->esc_like( 'owpm_job_lock_' ) . '%',
		$wpdb->esc_like( '_transient_owpm_bulk_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_owpm_bulk_' ) . '%',
	);
	foreach ( $patterns as $pattern ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name LIKE %s', $wpdb->options, $pattern ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- transientها و قفل‌های اختصاصی افزونه پاک می‌شوند.
	}
}

if ( is_multisite() ) {
	$owpm_site_ids = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
	foreach ( $owpm_site_ids as $owpm_site_id ) {
		switch_to_blog( $owpm_site_id );
		owpm_uninstall_site_data();
		restore_current_blog();
	}
} else {
	owpm_uninstall_site_data();
}
