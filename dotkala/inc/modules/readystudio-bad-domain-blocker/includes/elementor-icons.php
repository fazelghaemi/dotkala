<?php
/**
 * RSDB Elementor Icons Module
 * نصب ReadyIcon به عنوان آیکون سفارشی در المنتور
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RSDB_Elementor_Icons {

    // ── Singleton ─────────────────────────────────────────────────────────────
    private static ?self $instance = null;

    /** نام کتابخانه آیکون در المنتور */
    private const LIBRARY_SLUG = 'readyicon';

    /** نام فایل CSS آیکون (پس از extract از ZIP) */
    private const CSS_FILE = 'readyicon.css';

    /** مسیر extract شده */
    private string $extract_dir;

    /** URL مسیر extract شده */
    private string $extract_url;

    public static function get_instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->extract_dir = RSDB_ICONS_DIR . 'readyicon/';
        $this->extract_url = RSDB_PLUGIN_URL . 'assets/icons/readyicon/';

        add_action( 'elementor/icons_manager/native', [ $this, 'register_icon_library' ] );
    }

    // ── بررسی نصب بودن آیکون ─────────────────────────────────────────────────
    public function is_installed(): bool {
        return file_exists( $this->extract_dir . self::CSS_FILE );
    }

    // ── نصب: Extract از ZIP ───────────────────────────────────────────────────
    public function install(): string {
        $zip_path = RSDB_ICONS_DIR . 'readyicon.zip';

        if ( ! file_exists( $zip_path ) ) {
            return '⛔ فایل readyicon.zip یافت نشد.';
        }

        if ( ! class_exists( 'ZipArchive' ) ) {
            return '⛔ افزونه ZipArchive در PHP فعال نیست.';
        }

        $zip = new ZipArchive();
        $res = $zip->open( $zip_path );

        if ( $res !== true ) {
            return '⛔ خطا در باز کردن فایل ZIP (کد: ' . $res . ').';
        }

        if ( ! is_dir( $this->extract_dir ) ) {
            wp_mkdir_p( $this->extract_dir );
        }

        $zip->extractTo( $this->extract_dir );
        $zip->close();

        if ( ! $this->is_installed() ) {
            return '⛔ فایل CSS آیکون یافت نشد. مطمئن شوید ZIP شامل فایل «' . self::CSS_FILE . '» است.';
        }

        // به‌روزرسانی timestamp نصب
        update_option( 'rsdb_readyicon_installed_at', time() );

        return '✅ ReadyIcon با موفقیت نصب شد و در المنتور در دسترس است.';
    }

    // ── ثبت کتابخانه آیکون در المنتور ───────────────────────────────────────
    public function register_icon_library( array $icons ): array {
        if ( ! $this->is_installed() ) {
            return $icons;
        }

        $css_url  = $this->extract_url . self::CSS_FILE;
        $glyphs   = $this->parse_icon_classes();

        $icons[ self::LIBRARY_SLUG ] = [
            'name'          => self::LIBRARY_SLUG,
            'label'         => 'ReadyIcon',
            'url'           => $css_url,
            'enqueue'       => [ $css_url ],
            'prefix'        => 'ri-',
            'displayPrefix' => 'ri',
            'labelIcon'     => 'ri ri-star',
            'ver'           => RSDB_VERSION,
            'fetchJson'     => '',
            'native'        => true,
            'icons'         => $glyphs,
        ];

        return $icons;
    }

    // ── استخراج نام کلاس‌های آیکون از CSS ────────────────────────────────────
    /**
     * CSS را اسکن می‌کند و نام آیکون‌ها را از selectorها استخراج می‌کند.
     * مثال: .ri-star:before → star
     *
     * @return string[]
     */
    private function parse_icon_classes(): array {
        $css_path = $this->extract_dir . self::CSS_FILE;

        if ( ! file_exists( $css_path ) ) {
            return [];
        }

        $content = file_get_contents( $css_path );
        if ( ! $content ) {
            return [];
        }

        // پیدا کردن .ri-{name}:before
        preg_match_all( '/\.ri-([\w-]+)\s*:before/i', $content, $matches );

        if ( empty( $matches[1] ) ) {
            return [];
        }

        return array_unique( array_values( $matches[1] ) );
    }
}
