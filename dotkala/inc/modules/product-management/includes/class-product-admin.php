<?php
/**
 * رابط فارسی مدیریت محصولات دات‌کالا.
 *
 * @package Rado_Product_Manager
 */

defined( 'ABSPATH' ) || exit;

final class OWPM_Admin {
	/** راه‌اندازی. */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_head', array( __CLASS__, 'menu_icon_css' ) );
		add_filter( 'custom_menu_order', '__return_true' );
		add_filter( 'menu_order', array( __CLASS__, 'menu_order' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( OWPM_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/** منوهای افزونه. */
	public static function menu() {
		$capability = 'manage_woocommerce';
		add_submenu_page(
			'dotkala-settings',
			__( 'مدیریت گروهی محصولات دات کالا', 'rado' ),
			__( 'محصولات دات کالا', 'rado' ),
			$capability,
			'owpm-products',
			array( __CLASS__, 'products_page' ),
			3
		);
		add_submenu_page( 'dotkala-settings', __( 'ورود و خروج Excel / CSV', 'rado' ), __( 'ورود / خروج فایل', 'rado' ), $capability, 'owpm-csv', array( __CLASS__, 'csv_page' ) );
		add_submenu_page( 'dotkala-settings', __( 'تاریخچه عملیات', 'rado' ), __( 'تاریخچه عملیات', 'rado' ), $capability, 'owpm-history', array( __CLASS__, 'history_page' ) );
		add_submenu_page( 'dotkala-settings', __( 'تنظیمات مدیریت محصولات دات کالا', 'rado' ), __( 'تنظیمات', 'rado' ), 'manage_options', 'owpm-settings', array( __CLASS__, 'settings_page' ) );
	}


	/** چینش منو: مدیریت محصولات پس از پیشخوان نمایش داده شود. */
	public static function menu_order( $menu_order ) {
		if ( ! is_array( $menu_order ) ) {
			return $menu_order;
		}

		$slugs = array( 'owpm-products', 'toplevel_page_owpm-products' );
		$target_index = false;
		$target_slug  = '';

		foreach ( $slugs as $slug ) {
			$found = array_search( $slug, $menu_order, true );
			if ( false !== $found ) {
				$target_index = $found;
				$target_slug  = $slug;
				break;
			}
		}

		if ( false === $target_index || '' === $target_slug ) {
			return $menu_order;
		}

		unset( $menu_order[ $target_index ] );
		$menu_order = array_values( $menu_order );

		$dashboard_index = array_search( 'index.php', $menu_order, true );
		if ( false === $dashboard_index ) {
			array_unshift( $menu_order, $target_slug );
			return $menu_order;
		}

		array_splice( $menu_order, $dashboard_index + 1, 0, array( $target_slug ) );

		return $menu_order;
	}

	/** اصلاح نمایش آیکون منوی ادمین. */
	public static function menu_icon_css() {
		?>
		<style id="owpm-menu-icon-fix">
			#adminmenu #toplevel_page_owpm-products .wp-menu-image img {
				width: 20px !important;
				height: 20px !important;
				max-width: 20px !important;
				max-height: 20px !important;
				padding: 7px 0 !important;
				margin: 0 auto !important;
				object-fit: contain !important;
				display: block !important;
			}

			#adminmenu #toplevel_page_owpm-products .wp-menu-image::before {
				display: none !important;
			}
		</style>
		<?php
	}

	public static function columns() {
		return array( 'id' => 'شناسه', 'image' => 'تصویر', 'product' => 'نام محصول', 'sku' => 'SKU', 'type' => 'نوع', 'regular_price' => 'قیمت اصلی', 'sale_price' => 'قیمت ویژه', 'stock_quantity' => 'تعداد', 'stock_status' => 'وضعیت موجودی', 'variations' => 'تنوع‌ها' );
	}
	public static function sanitize_columns( $input ) {
		return array_values( array_unique( array_merge( array( 'product' ), array_intersect( array_keys( self::columns() ), array_map( 'sanitize_key', (array) $input ) ) ) ) );
	}
	public static function visible_columns() {
		$saved = get_user_meta( get_current_user_id(), 'owpm_visible_columns', true );
		return is_array( $saved ) ? self::sanitize_columns( $saved ) : array_keys( self::columns() );
	}

	/** ثبت تنظیمات عمومی افزونه. */
	public static function register_settings() {
		register_setting( 'owpm_settings', 'owpm_brand_source', array( 'type' => 'string', 'default' => 'auto', 'sanitize_callback' => array( 'OWPM_Brands', 'sanitize_source' ) ) );
		register_setting(
			'owpm_settings',
			'owpm_delete_data_on_uninstall',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => static function ( $value ) {
					return ! empty( $value );
				},
				'default'           => false,
			)
		);
	}

	/** فایل‌های رابط فقط در صفحات افزونه. */
	public static function assets( $hook ) {
		$module = isset( $_GET['module'] ) ? sanitize_key( wp_unslash( $_GET['module'] ) ) : '';
		$is_dotkala_module_page = 'toplevel_page_dotkala-settings' === $hook && ( in_array( $module, array( 'dotkala-product-manager', 'dotkala-product-management' ), true ) || 0 === strpos( $module, 'owpm-' ) || 0 === strpos( $module, 'dotkala-products-' ) );
		if ( false === strpos( $hook, 'owpm-' ) && ! $is_dotkala_module_page ) {
			return;
		}
		$style_file    = OWPM_PATH . 'assets/admin.css';
		$script_file   = OWPM_PATH . 'assets/admin.js';
		$style_version = OWPM_VERSION . '.' . ( is_readable( $style_file ) ? filemtime( $style_file ) : '0' );
		$script_version = OWPM_VERSION . '.' . ( is_readable( $script_file ) ? filemtime( $script_file ) : '0' );
		wp_enqueue_style( 'owpm-admin', OWPM_URL . 'assets/admin.css', array(), $style_version );
		wp_enqueue_script( 'owpm-admin', OWPM_URL . 'assets/admin.js', array( 'jquery', 'wp-i18n' ), $script_version, true );
		wp_set_script_translations( 'owpm-admin', 'rado', OWPM_PATH . 'languages' );
		wp_localize_script(
			'owpm-admin',
			'OWPM_DATA',
			array(
				'visibleColumns' => self::visible_columns(),
				'brandTaxonomy' => OWPM_Brands::source(),
				'ajaxUrl'     => admin_url( 'admin-ajax.php', 'relative' ),
				'nonce'       => wp_create_nonce( 'owpm_admin' ),
				'fieldLabels' => OWPM_CSV::fields(),
				'stockLabels' => OWPM_Utils::stock_statuses(),
				'i18n'        => array(
					'loading'       => __( 'در حال دریافت اطلاعات…', 'rado' ),
					'saving'        => __( 'در حال ذخیره…', 'rado' ),
					'saved'         => __( 'ذخیره شد', 'rado' ),
					'error'         => __( 'خطایی رخ داد.', 'rado' ),
					'confirmImport' => __( 'تغییرات تأییدشده روی محصولات اعمال شوند؟', 'rado' ),
					'confirmRollback'=> __( 'همه تغییرات این Import به مقادیر قبلی بازگردند؟', 'rado' ),
					'noResults'     => __( 'محصولی پیدا نشد.', 'rado' ),
				),
			)
		);
	}

	/** لینک صفحه اصلی در فهرست افزونه‌ها. */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=dotkala-settings&module=dotkala-product-management' ) ) . '">' . esc_html__( 'مدیریت محصولات', 'rado' ) . '</a>' );
		if ( current_user_can( 'manage_options' ) ) {
			$links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=owpm-settings' ) ) . '">' . esc_html__( 'تنظیمات', 'rado' ) . '</a>';
		}
		return $links;
	}

	/** هدر مشترک. */
	private static function header( $title, $description ) {
		?>
			<div class="wrap owpm-wrap" dir="<?php echo esc_attr( is_rtl() ? 'rtl' : 'ltr' ); ?>">
			<div class="owpm-hero">
				<div>
					<span class="owpm-brand">دات کالا</span>
					<h1><?php echo esc_html( $title ); ?></h1>
					<p><?php echo esc_html( $description ); ?></p>
				</div>
				<div class="owpm-version">v<?php echo esc_html( OWPM_VERSION ); ?></div>
			</div>
		<?php
	}

	/** صفحه ویرایش سریع. */
	public static function products_page() {
		self::header( __( 'ویرایش سریع محصولات', 'rado' ), __( 'نام، قیمت و موجودی را بدون بازکردن صفحه هر محصول مدیریت کنید.', 'rado' ) );
		$categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		?>
		<div class="owpm-card owpm-filters">
			<div class="owpm-field owpm-search-field"><label for="owpm-search"><?php esc_html_e( 'جستجو', 'rado' ); ?></label><input id="owpm-search" type="search" placeholder="<?php esc_attr_e( 'نام محصول، بخشی از نام یا SKU', 'rado' ); ?>"></div>
			<div class="owpm-field"><label for="owpm-type"><?php esc_html_e( 'نوع محصول', 'rado' ); ?></label><select id="owpm-type"><option value=""><?php esc_html_e( 'همه', 'rado' ); ?></option><option value="simple"><?php esc_html_e( 'ساده', 'rado' ); ?></option><option value="variable"><?php esc_html_e( 'متغیر', 'rado' ); ?></option></select></div>
			<div class="owpm-field"><label for="owpm-price-status"><?php esc_html_e( 'وضعیت قیمت', 'rado' ); ?></label><select id="owpm-price-status"><option value=""><?php esc_html_e( 'همه محصولات', 'rado' ); ?></option><option value="priced"><?php esc_html_e( 'فقط قیمت‌دار', 'rado' ); ?></option><option value="unpriced"><?php esc_html_e( 'فقط بدون قیمت', 'rado' ); ?></option></select></div>
			<div class="owpm-field"><label for="owpm-stock"><?php esc_html_e( 'موجودی', 'rado' ); ?></label><select id="owpm-stock"><option value=""><?php esc_html_e( 'همه', 'rado' ); ?></option><?php foreach ( OWPM_Utils::stock_statuses() as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></div>
			<div class="owpm-field"><label for="owpm-category"><?php esc_html_e( 'دسته‌بندی', 'rado' ); ?></label><select id="owpm-category"><option value="0"><?php esc_html_e( 'همه دسته‌ها', 'rado' ); ?></option><?php if ( ! is_wp_error( $categories ) ) : foreach ( $categories as $category ) : ?><option value="<?php echo esc_attr( $category->term_id ); ?>"><?php echo esc_html( $category->name ); ?></option><?php endforeach; endif; ?></select></div>
			<div class="owpm-field"><label for="owpm-brand">برند</label><select id="owpm-brand"><option value="0">همه برندها</option><?php $brand_source = OWPM_Brands::source(); $brands = $brand_source ? get_terms( array( 'taxonomy' => $brand_source, 'hide_empty' => false ) ) : array(); if ( ! is_wp_error( $brands ) ) : foreach ( $brands as $brand ) : ?><option value="<?php echo esc_attr( $brand->term_id ); ?>"><?php echo esc_html( $brand->name ); ?></option><?php endforeach; endif; ?></select><?php if ( ! $brand_source ) : ?><small>منبع برند را در تنظیمات مدیریت محصولات انتخاب کنید.</small><?php endif; ?></div>
			<div class="owpm-field"><label for="owpm-status"><?php esc_html_e( 'انتشار', 'rado' ); ?></label><select id="owpm-status"><option value=""><?php esc_html_e( 'همه وضعیت‌ها', 'rado' ); ?></option><option value="publish"><?php esc_html_e( 'منتشرشده', 'rado' ); ?></option><option value="draft"><?php esc_html_e( 'پیش‌نویس', 'rado' ); ?></option><option value="pending"><?php esc_html_e( 'در انتظار', 'rado' ); ?></option><option value="private"><?php esc_html_e( 'خصوصی', 'rado' ); ?></option></select></div>
			<button type="button" class="button button-primary owpm-filter-button" id="owpm-filter-products"><?php esc_html_e( 'نمایش محصولات', 'rado' ); ?></button>
		</div>
		<div class="owpm-card owpm-bulk-price-card">
			<div class="owpm-bulk-price-heading">
				<div>
					<h2><?php esc_html_e( 'تغییر گروهی قیمت', 'rado' ); ?></h2>
					<p><?php esc_html_e( 'ابتدا کل نتایج فیلترشده و همه تنوع‌ها به‌صورت Dry Run و Batch بررسی می‌شوند؛ هیچ قیمتی ذخیره نمی‌شود. سپس قیمت‌های قبل/بعد، تعداد موارد قابل اعمال و خطاها نمایش داده می‌شوند و فقط بعد از تأیید شما ذخیره انجام می‌شود.', 'rado' ); ?></p>
				</div>
				<span class="owpm-bulk-scope"><?php esc_html_e( 'دامنه: تمام نتایج فیلترشده', 'rado' ); ?></span>
			</div>
			<div class="owpm-bulk-price-fields">
				<div class="owpm-field"><label for="owpm-price-operation"><?php esc_html_e( 'عملیات', 'rado' ); ?></label><select id="owpm-price-operation"><option value="increase"><?php esc_html_e( 'افزایش قیمت', 'rado' ); ?></option><option value="decrease"><?php esc_html_e( 'کاهش قیمت', 'rado' ); ?></option></select></div>
				<div class="owpm-field"><label for="owpm-price-mode"><?php esc_html_e( 'نوع محاسبه', 'rado' ); ?></label><select id="owpm-price-mode"><option value="percent"><?php esc_html_e( 'درصدی', 'rado' ); ?></option><option value="fixed"><?php esc_html_e( 'مبلغ ثابت', 'rado' ); ?></option></select></div>
				<div class="owpm-field"><label for="owpm-price-amount"><?php esc_html_e( 'مقدار', 'rado' ); ?></label><input id="owpm-price-amount" type="text" inputmode="decimal" placeholder="مثلاً 10"></div>
				<div class="owpm-field"><label for="owpm-price-target"><?php esc_html_e( 'قیمت هدف', 'rado' ); ?></label><select id="owpm-price-target"><option value="regular_price"><?php esc_html_e( 'قیمت اصلی', 'rado' ); ?></option><option value="sale_price"><?php esc_html_e( 'قیمت فروش ویژه', 'rado' ); ?></option><option value="both"><?php esc_html_e( 'قیمت اصلی و ویژه', 'rado' ); ?></option></select></div>
				<div class="owpm-field"><label for="owpm-price-round"><?php esc_html_e( 'رند کردن قیمت (0 یعنی غیرفعال)', 'rado' ); ?></label><select id="owpm-price-round"><option value="0">0</option><option value="10">10</option><option value="100">100</option><option value="1000">1000</option><option value="10000">10000</option><option value="100000">100000</option></select></div>
				<button type="button" class="button button-primary owpm-bulk-price-button" id="owpm-apply-bulk-price"><?php esc_html_e( 'محاسبه و نمایش پیش‌نمایش', 'rado' ); ?></button>
			</div>
			<div class="owpm-bulk-preview-actions"><div id="owpm-bulk-price-feedback" class="owpm-bulk-price-feedback" aria-live="polite"></div><button type="button" class="button" id="owpm-cancel-bulk-preview" hidden><?php esc_html_e( 'لغو پیش‌نمایش', 'rado' ); ?></button></div>
			<div id="owpm-bulk-report" class="owpm-report" hidden></div>
		</div>
		<div class="owpm-card owpm-bulk-stock-card">
			<div class="owpm-bulk-price-heading">
				<div><h2><?php esc_html_e( 'تغییر گروهی موجودی', 'rado' ); ?></h2><p><?php esc_html_e( 'تمام نتایج فیلترشده به‌صورت Batch بررسی می‌شوند. فقط وضعیت «موجود/ناموجود» تغییر می‌کند و تعداد موجودی عددی دست‌نخورده می‌ماند. محصولات متغیر نیز بر اساس محل مدیریت موجودی روی والد یا تنوع‌ها پردازش می‌شوند.', 'rado' ); ?></p></div>
				<span class="owpm-bulk-scope"><?php esc_html_e( 'دامنه: تمام نتایج فیلترشده', 'rado' ); ?></span>
			</div>
			<div class="owpm-bulk-price-fields owpm-bulk-stock-fields">
				<div class="owpm-field"><label for="owpm-stock-operation"><?php esc_html_e( 'عملیات', 'rado' ); ?></label><select id="owpm-stock-operation"><option value="outofstock"><?php esc_html_e( 'ناموجود کردن محصولات', 'rado' ); ?></option><option value="instock"><?php esc_html_e( 'موجود کردن محصولات', 'rado' ); ?></option></select></div>
				<button type="button" class="button button-primary owpm-bulk-price-button" id="owpm-apply-bulk-stock"><?php esc_html_e( 'بررسی و نمایش پیش‌نمایش', 'rado' ); ?></button>
			</div>
			<div class="owpm-bulk-preview-actions"><div id="owpm-bulk-stock-feedback" class="owpm-bulk-price-feedback" aria-live="polite"></div><button type="button" class="button" id="owpm-confirm-bulk-stock" hidden><?php esc_html_e( 'تأیید و اعمال تغییر موجودی', 'rado' ); ?></button><button type="button" class="button" id="owpm-cancel-bulk-stock" hidden><?php esc_html_e( 'لغو', 'rado' ); ?></button></div>
			<div id="owpm-bulk-stock-report" class="owpm-report" hidden></div>
		</div>
		<div class="owpm-card owpm-table-card">
			<div class="owpm-table-meta"><strong id="owpm-products-count">—</strong><div class="owpm-table-actions"><span id="owpm-table-feedback" aria-live="polite"></span><button type="button" class="button button-primary" id="owpm-save-all" disabled>ذخیره همه تغییرات</button></div></div>
			<details class="owpm-column-picker"><summary>نمایش ستون‌ها</summary><div class="owpm-column-options"><?php $visible = self::visible_columns(); foreach ( self::columns() as $key => $label ) : ?><label><input type="checkbox" class="owpm-column-toggle" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $visible, true ) ); ?> <?php disabled( 'product' === $key ); ?>><?php echo esc_html( $label ); ?></label><?php endforeach; ?></div><span id="owpm-column-feedback" role="status"></span></details>
			<div class="owpm-table-scroll">
				<table class="widefat fixed striped owpm-products-table"><thead><tr><?php foreach ( self::columns() as $key => $label ) : if ( in_array( $key, array( 'image', 'sku' ), true ) ) { continue; } ?><th data-column="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></th><?php endforeach; ?></tr></thead><tbody id="owpm-products-body"></tbody></table>
			</div>
			<div class="owpm-pagination" id="owpm-products-pagination"></div>
		</div>
		</div>
		<?php
	}

	/** صفحه ورود و خروج Excel / CSV. */
	public static function csv_page() {
		self::header( __( 'ورود و خروج Excel / CSV', 'rado' ), __( 'خروجی Excel واقعی بگیرید، قیمت‌ها را بدون مشکل فارسی ویرایش کنید و همان فایل XLSX را برای بروزرسانی امن برگردانید.', 'rado' ) );
		$categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		?>
		<div class="owpm-grid-2 owpm-transfer-grid">
			<section class="owpm-card owpm-transfer-card">
				<div class="owpm-transfer-title"><span class="dashicons dashicons-download" aria-hidden="true"></span><div><small>EXCEL / CSV</small><h2><?php esc_html_e( 'خروجی محصولات', 'rado' ); ?></h2></div></div>
				<p class="description"><?php esc_html_e( 'فرمت Excel (.xlsx) پیشنهاد می‌شود؛ فارسی را بدون مشکل Encoding نمایش می‌دهد و همان فایل را می‌توانید دوباره داخل افزونه آپلود کنید. CSV نیز برای سازگاری باقی مانده است.', 'rado' ); ?></p>
				<form id="owpm-export-form">
					<div class="owpm-inline-fields">
						<div class="owpm-field"><label><?php esc_html_e( 'فرمت فایل', 'rado' ); ?></label><select name="format"><option value="xlsx" selected><?php esc_html_e( 'Excel (.xlsx) — پیشنهادی', 'rado' ); ?></option><option value="csv"><?php esc_html_e( 'CSV (.csv)', 'rado' ); ?></option></select></div>
						<div class="owpm-field"><label><?php esc_html_e( 'نوع', 'rado' ); ?></label><select name="type"><option value=""><?php esc_html_e( 'همه', 'rado' ); ?></option><option value="simple"><?php esc_html_e( 'ساده', 'rado' ); ?></option><option value="variable"><?php esc_html_e( 'متغیر', 'rado' ); ?></option></select></div>
						<div class="owpm-field"><label><?php esc_html_e( 'موجودی', 'rado' ); ?></label><select name="stock_status"><option value=""><?php esc_html_e( 'همه', 'rado' ); ?></option><?php foreach ( OWPM_Utils::stock_statuses() as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></div>
						<div class="owpm-field"><label><?php esc_html_e( 'وضعیت انتشار', 'rado' ); ?></label><select name="status"><option value=""><?php esc_html_e( 'همه', 'rado' ); ?></option><option value="publish"><?php esc_html_e( 'منتشرشده', 'rado' ); ?></option><option value="draft"><?php esc_html_e( 'پیش‌نویس', 'rado' ); ?></option><option value="pending"><?php esc_html_e( 'در انتظار', 'rado' ); ?></option><option value="private"><?php esc_html_e( 'خصوصی', 'rado' ); ?></option></select></div>
						<div class="owpm-field"><label><?php esc_html_e( 'دسته‌بندی', 'rado' ); ?></label><select name="category"><option value="0"><?php esc_html_e( 'همه', 'rado' ); ?></option><?php if ( ! is_wp_error( $categories ) ) : foreach ( $categories as $category ) : ?><option value="<?php echo esc_attr( $category->term_id ); ?>"><?php echo esc_html( $category->name ); ?></option><?php endforeach; endif; ?></select></div>
					</div>
					<h3><?php esc_html_e( 'ستون‌های خروجی', 'rado' ); ?></h3>
					<div class="owpm-checkbox-grid">
					<?php foreach ( OWPM_CSV::fields() as $key => $label ) : $required = in_array( $key, OWPM_CSV::identity_fields(), true ); ?>
						<label class="<?php echo $required ? 'is-required' : ''; ?>"><input type="checkbox" name="fields[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $required || in_array( $key, OWPM_CSV::editable_fields(), true ) ); ?> <?php disabled( $required ); ?>> <span><?php echo esc_html( $label ); ?></span><?php if ( $required ) : ?><small><?php esc_html_e( 'اجباری', 'rado' ); ?></small><?php endif; ?></label>
					<?php endforeach; ?>
					</div>
					<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'ساخت فایل خروجی', 'rado' ); ?></button>
				</form>
				<div id="owpm-export-progress" class="owpm-job-box" aria-live="polite" hidden></div>
			</section>

			<section class="owpm-card owpm-transfer-card">
				<div class="owpm-transfer-title"><span class="dashicons dashicons-upload" aria-hidden="true"></span><div><small>EXCEL / CSV</small><h2><?php esc_html_e( 'بروزرسانی محصولات', 'rado' ); ?></h2></div></div><ol class="owpm-import-steps" aria-label="مراحل بروزرسانی"><li class="is-active">۱. آپلود</li><li>۲. بررسی فایل</li><li>۳. تأیید تغییرات</li><li>۴. نتیجه عملیات</li></ol>
				<div class="owpm-safety-note"><strong><?php esc_html_e( 'حالت امن: فقط بروزرسانی', 'rado' ); ?></strong><span><?php esc_html_e( 'مدیریت محصولات دات‌کالا فقط محصولات موجود را بروزرسانی می‌کند و محصول جدید ایجاد نمی‌کند.', 'rado' ); ?></span></div>
				<form id="owpm-import-form" enctype="multipart/form-data">
					<label class="owpm-upload" for="owpm-import-file"><span class="dashicons dashicons-upload"></span><strong><?php esc_html_e( 'فایل را اینجا رها کنید یا برای انتخاب کلیک کنید', 'rado' ); ?></strong><small><?php esc_html_e( 'XLSX یا CSV — حداکثر ۵۰ مگابایت', 'rado' ); ?></small><input type="file" id="owpm-import-file" name="csv_file" accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" required></label>
					<div id="owpm-selected-file" aria-live="polite"></div><p class="description owpm-import-help"><?php esc_html_e( 'قیمت، قیمت ویژه، نام محصول ساده و موجودی قابل ویرایش‌اند. نام و جزئیات تنوع، SKU، شناسه‌ها، دسته‌بندی، ویژگی‌ها و وضعیت انتشار نمایشی‌اند. سلول خالی قیمت، قیمت را حذف می‌کند؛ موجودی خالی تغییری نمی‌دهد. مدیریت موجودی باید در ووکامرس فعال باشد.', 'rado' ); ?></p><p class="description"><?php esc_html_e( 'نمونه عدد: 1,250,000 یا ۱۲۵۰۰۰۰. اعشار: 1250.50؛ کامای منفرد با سه رقم پس از آن جداکننده هزارگان است. قبل از تأیید، مقادیر پیش‌نمایش را بررسی کنید.', 'rado' ); ?></p>
					<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'آپلود و بررسی فایل', 'rado' ); ?></button>
				</form>
				<div id="owpm-import-progress" class="owpm-job-box" aria-live="polite" hidden></div>
				<div id="owpm-import-preview" hidden></div>
			</section>
		</div>
		</div>
		<?php
	}

	/** صفحه تاریخچه. */
	public static function history_page() {
		self::header( __( 'تاریخچه عملیات', 'rado' ), __( 'نتیجه ورود، خروج و تغییر گروهی قیمت را ببینید؛ Jobهای نیمه‌تمام قابل ادامه هستند.', 'rado' ) );
		$jobs = OWPM_Jobs::recent( 50 );
		?>
		<div class="owpm-card owpm-table-card">
			<div class="owpm-table-scroll"><table class="widefat striped owpm-history-table"><thead><tr><th>#</th><th><?php esc_html_e( 'نوع', 'rado' ); ?></th><th><?php esc_html_e( 'فایل', 'rado' ); ?></th><th><?php esc_html_e( 'وضعیت', 'rado' ); ?></th><th><?php esc_html_e( 'موفق', 'rado' ); ?></th><th><?php esc_html_e( 'خطا', 'rado' ); ?></th><th><?php esc_html_e( 'بدون تغییر', 'rado' ); ?></th><th><?php esc_html_e( 'تاریخ', 'rado' ); ?></th><th><?php esc_html_e( 'تنوع‌ها', 'rado' ); ?></th></tr></thead><tbody>
			<?php if ( empty( $jobs ) ) : ?><tr><td colspan="9"><?php esc_html_e( 'هنوز عملیاتی ثبت نشده است.', 'rado' ); ?></td></tr><?php else : foreach ( $jobs as $job ) : ?>
				<tr data-job-id="<?php echo esc_attr( $job['id'] ); ?>"><td><?php echo esc_html( $job['id'] ); ?></td><td><?php if ( 'import' === $job['type'] ) { esc_html_e( 'ورود', 'rado' ); } elseif ( 'export' === $job['type'] ) { esc_html_e( 'خروج', 'rado' ); } elseif ( 'bulk_price' === $job['type'] ) { esc_html_e( 'تغییر گروهی قیمت', 'rado' ); } elseif ( 'bulk_stock' === $job['type'] ) { esc_html_e( 'تغییر گروهی موجودی', 'rado' ); } else { echo esc_html( $job['type'] ); } ?></td><td><?php echo esc_html( $job['file_name'] ?: '—' ); ?></td><td><span class="owpm-status owpm-status-<?php echo esc_attr( $job['status'] ); ?>"><?php echo esc_html( self::status_label( $job['status'] ) ); ?></span></td><td><?php echo esc_html( number_format_i18n( $job['succeeded'] ) ); ?></td><td><?php echo esc_html( number_format_i18n( $job['failed'] ) ); ?></td><td><?php echo esc_html( number_format_i18n( $job['skipped'] ) ); ?></td><td><?php echo esc_html( get_date_from_gmt( $job['created_at'], 'Y/m/d H:i' ) ); ?></td><td class="owpm-actions"><button class="button owpm-job-details" type="button"><?php esc_html_e( 'جزئیات', 'rado' ); ?></button><?php if ( 'export' === $job['type'] && 'completed' === $job['status'] && is_readable( $job['file_path'] ) ) : ?> <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=owpm_download_export&job_id=' . $job['id'] ), 'owpm_download_' . $job['id'] ) ); ?>"><?php esc_html_e( 'دریافت', 'rado' ); ?></a><?php endif; ?><?php if ( 'import' === $job['type'] && 'completed' === $job['status'] && (int) $job['succeeded'] > 0 ) : ?> <button class="button owpm-rollback" type="button"><?php esc_html_e( 'بازگردانی', 'rado' ); ?></button><?php endif; ?><?php if ( 'import' === $job['type'] && in_array( $job['status'], array( 'analyzing', 'analyzed', 'applying' ), true ) ) : ?> <button class="button button-primary owpm-resume-job" data-type="import" data-status="<?php echo esc_attr( $job['status'] ); ?>" type="button"><?php esc_html_e( 'ادامه', 'rado' ); ?></button><?php endif; ?><?php if ( 'bulk_price' === $job['type'] && in_array( $job['status'], array( 'preparing', 'prepared', 'validating', 'review', 'applying' ), true ) ) : ?> <button class="button button-primary owpm-resume-job" data-type="bulk_price" data-status="<?php echo esc_attr( $job['status'] ); ?>" type="button"><?php echo 'review' === $job['status'] ? esc_html__( 'بررسی و اعمال', 'rado' ) : esc_html__( 'ادامه', 'rado' ); ?></button><?php endif; ?><?php if ( 'bulk_stock' === $job['type'] && in_array( $job['status'], array( 'preparing', 'prepared', 'validating', 'review', 'applying' ), true ) ) : ?> <button class="button button-primary owpm-resume-job" data-type="bulk_stock" data-status="<?php echo esc_attr( $job['status'] ); ?>" type="button"><?php echo 'review' === $job['status'] ? esc_html__( 'بررسی و اعمال', 'rado' ) : esc_html__( 'ادامه', 'rado' ); ?></button><?php endif; ?></td></tr>
				<tr class="owpm-detail-row" hidden><td colspan="9"><div class="owpm-detail-content"></div></td></tr>
			<?php endforeach; endif; ?>
			</tbody></table></div>
		</div>
		</div>
		<?php
	}

	/** صفحه تنظیمات و سیاست حذف داده‌ها. */
	public static function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی کافی ندارید.', 'rado' ) );
		}
		self::header( __( 'تنظیمات افزونه', 'rado' ), __( 'سیاست نگهداری اطلاعات افزونه را مدیریت کنید.', 'rado' ) );
		?>
		<div class="owpm-card">
			<form method="post" action="options.php">
				<?php settings_fields( 'owpm_settings' ); ?>
				<h2>منبع برند محصولات</h2><label for="owpm-brand-source">انتخاب منبع</label><select id="owpm-brand-source" name="owpm_brand_source"><option value="auto" <?php selected( get_option( 'owpm_brand_source', 'auto' ), 'auto' ); ?>>خودکار</option><?php foreach ( OWPM_Brands::sources() as $taxonomy => $object ) : ?><option value="<?php echo esc_attr( $taxonomy ); ?>" <?php selected( get_option( 'owpm_brand_source', 'auto' ), $taxonomy ); ?>><?php echo esc_html( $object->labels->singular_name . ' (' . $taxonomy . ')' ); ?></option><?php endforeach; ?></select><p class="description">حالت خودکار منابع رایج WooCommerce، Perfect Brands، YITH و ویژگی pa_brand را تشخیص می‌دهد. برای ویژگی یا taxonomy سفارشی، منبع ثبت‌شده سایت را از فهرست انتخاب کنید. در صورت وجود چند منبع برند، منبع موردنظر را مشخص کنید.</p>

				<h2><?php esc_html_e( 'حذف اطلاعات هنگام پاک‌کردن افزونه', 'rado' ); ?></h2>
				<label>
					<input type="checkbox" name="owpm_delete_data_on_uninstall" value="1" <?php checked( (bool) get_option( 'owpm_delete_data_on_uninstall', false ) ); ?>>
					<?php esc_html_e( 'با حذف افزونه، جدول‌های گزارش، تنظیمات و فایل‌های موقت آن نیز برای همیشه حذف شوند.', 'rado' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'این گزینه به‌صورت پیش‌فرض خاموش است. فایل‌های موقت عملیاتی مستقل از این گزینه پس از ۴۸ ساعت پاک می‌شوند.', 'rado' ); ?></p>
				<?php submit_button(); ?>
			</form>
		</div>
		</div>
		<?php
	}

	/** برچسب وضعیت. */
	public static function status_label( $status ) {
		$labels = array(
			'pending'       => __( 'در انتظار', 'rado' ),
			'preparing'     => __( 'در حال آماده‌سازی دامنه', 'rado' ),
			'prepared'      => __( 'آماده Dry Run', 'rado' ),
			'validating'    => __( 'در حال Dry Run کل گروه', 'rado' ),
			'review'        => __( 'آماده بررسی و تأیید', 'rado' ),
			'processing'    => __( 'در حال ساخت', 'rado' ),
			'analyzing'     => __( 'در حال بررسی', 'rado' ),
			'analyzed'      => __( 'آماده تأیید', 'rado' ),
			'applying'      => __( 'در حال بروزرسانی', 'rado' ),
			'completed'     => __( 'تکمیل‌شده', 'rado' ),
			'rolling_back'  => __( 'در حال بازگردانی', 'rado' ),
			'rolled_back'   => __( 'بازگردانی‌شده', 'rado' ),
			'failed'        => __( 'ناموفق', 'rado' ),
			'cancelled'     => __( 'لغوشده', 'rado' ),
		);
		return $labels[ $status ] ?? $status;
	}
}
