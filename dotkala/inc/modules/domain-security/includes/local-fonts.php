<?php
/**
 * RSDB Local Fonts Module
 * تشخیص خودکار فونت‌ها از پوشه assets/fonts/ و جایگزینی Google Fonts
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RSDB_Local_Fonts {

    // ── Singleton ─────────────────────────────────────────────────────────────
    private static ?self $instance = null;

    public static function get_instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // اطمینان از وجود پوشه فونت‌ها
        if ( ! is_dir( RSDB_FONTS_DIR ) ) {
            wp_mkdir_p( RSDB_FONTS_DIR );
        }

        add_action( 'wp_enqueue_scripts',    [ $this, 'maybe_enqueue_local_font' ], 99 );
        add_action( 'admin_enqueue_scripts', [ $this, 'maybe_enqueue_local_font' ], 99 );
        add_action( 'wp_print_styles',       [ $this, 'maybe_dequeue_google_fonts' ], 100 );
        add_action( 'admin_print_styles',    [ $this, 'maybe_dequeue_google_fonts' ], 100 );
        add_action( 'admin_post_rsdb_upload_font', [ $this, 'handle_upload_redirect' ] );
    }

    // ── تشخیص خودکار فونت‌ها از پوشه ────────────────────────────────────────
    /**
     * اسکن پوشه assets/fonts/ و گروه‌بندی فایل‌ها بر اساس نام خانواده فونت.
     *
     * @return array<string, array{name: string, files: array<string, string>}>
     *   کلید: slug فونت
     *   مقدار: ['name' => 'نام فونت', 'files' => ['woff2' => 'URL', ...]]
     */
    public function get_available_fonts(): array {
        $fonts   = [];
        $allowed = [ 'woff2', 'woff', 'ttf', 'otf', 'eot' ];

        if ( ! is_dir( RSDB_FONTS_DIR ) ) {
            return $fonts;
        }

        $files = @scandir( RSDB_FONTS_DIR );
        if ( ! $files ) {
            return $fonts;
        }

        foreach ( $files as $file ) {
            if ( $file === '.' || $file === '..' ) {
                continue;
            }

            $ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );

            if ( ! in_array( $ext, $allowed, true ) ) {
                continue;
            }

            // استخراج نام فونت از نام فایل
            // مثال: IRANSans-Bold.woff2  → slug: iransans, name: IRANSans
            $basename = pathinfo( $file, PATHINFO_FILENAME ); // بدون پسوند
            // حذف پسوندهای سبک مثل -Bold, -Regular, _Light و غیره
            $family_raw = preg_replace(
                '/[-_](bold|italic|regular|light|medium|thin|black|semibold|extralight|extrabold)$/i',
                '',
                $basename
            );

            $slug = sanitize_title( $family_raw );
            $name = $family_raw;

            if ( ! isset( $fonts[ $slug ] ) ) {
                $fonts[ $slug ] = [
                    'name'  => $name,
                    'files' => [],
                ];
            }

            $fonts[ $slug ]['files'][ $ext ] = RSDB_FONTS_URL . $file;
        }

        return $fonts;
    }

    // ── بررسی بلاک بود
    public function is_google_fonts_blocked(): bool {
        $blocked = (array) get_option( RSDB_BLOCKED_OPTION, [] );
        return in_array( 'fonts.googleapis.com', $blocked, true );
    }

    // ── لود فونت فعال در فرانت و ادمین ──────────────────────────────────────
    public function maybe_enqueue_local_font(): void {
        if ( ! $this->is_google_fonts_blocked() ) {
            return;
        }

        $active_slug = get_option( RSDB_FONT_OPTION, '' );
        if ( ! $active_slug ) {
            return;
        }

        $fonts = $this->get_available_fonts();

        if ( ! isset( $fonts[ $active_slug ] ) ) {
            return;
        }

        $font      = $fonts[ $active_slug ];
        $font_name = $font['name'];
        $css       = $this->build_font_face_css( $font_name, $font['files'] );

        wp_register_style( 'rsdb-local-font', false );
        wp_enqueue_style( 'rsdb-local-font' );
        wp_add_inline_style( 'rsdb-local-font', $css );
    }

    // ── ساخت CSS @font-face ────────────────────────────────────────────────
    private function build_font_face_css( string $name, array $files ): string {
        // ترتیب اولویت فرمت‌ها
        $format_map = [
            'eot'   => null, // پشتیبانی خاص IE
            'woff2' => 'woff2',
            'woff'  => 'woff',
            'ttf'   => 'truetype',
            'otf'   => 'opentype',
        ];

        $sources = [];

        // EOT برای IE قدیم
        if ( isset( $files['eot'] ) ) {
            $sources[] = "url('" . esc_url( $files['eot'] ) . "?#iefix') format('embedded-opentype')";
        }

        foreach ( $format_map as $ext => $fmt ) {
            if ( $ext === 'eot' || ! $fmt ) {
                continue;
            }
            if ( isset( $files[ $ext ] ) ) {
                $sources[] = "url('" . esc_url( $files[ $ext ] ) . "') format('" . $fmt . "')";
            }
        }

        if ( empty( $sources ) ) {
            return '';
        }

        $css = "@font-face {\n";
        $css .= "  font-family: '" . esc_attr( $name ) . "';\n";

        if ( isset( $files['eot'] ) ) {
            $css .= "  src: url('" . esc_url( $files['eot'] ) . "');\n";
        }

        $css .= "  src: " . implode( ",\n       ", $sources ) . ";\n";
        $css .= "  font-display: swap;\n";
        $css .= "}\n";

        // اعمال به body؛ استفاده از * با !important فونت آیکون‌ها و افزونه‌ها را خراب می‌کرد.
        $css .= "body, button, input, select, textarea { font-family: '" . esc_attr( $name ) . "', sans-serif; }\n";

        return $css;
    }

    // ── حذف استایل‌های Google Fonts از صف ────────────────────────────────────
    public function maybe_dequeue_google_fonts(): void {
        if ( ! $this->is_google_fonts_blocked() ) {
            return;
        }

        global $wp_styles;

        if ( empty( $wp_styles->registered ) ) {
            return;
        }

        foreach ( $wp_styles->registered as $handle => $style ) {
            if ( empty( $style->src ) ) {
                continue;
            }
            if (
                strpos( $style->src, 'fonts.googleapis.com' ) !== false ||
                strpos( $style->src, 'fonts.gstatic.com' ) !== false
            ) {
                wp_dequeue_style( $handle );
                wp_deregister_style( $handle );
            }
        }
    }

    // ── مدیریت آپلود فونت از فرم ─────────────────────────────────────────────
    public function handle_upload(): string {
        if ( empty( $_FILES['rsdb_font_file']['tmp_name'] ) ) {
            return '⛔ هیچ فایلی ارسال نشد.';
        }

        $file     = $_FILES['rsdb_font_file'];
        $allowed  = [ 'woff2', 'woff', 'ttf', 'otf', 'eot' ];
        $ext      = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );

        if ( ! in_array( $ext, $allowed, true ) ) {
            return '⛔ فرمت فایل مجاز نیست. فرمت‌های مجاز: ' . implode( ', ', $allowed );
        }

        // بررسی حجم (حداکثر ۵ مگابایت)
        if ( $file['size'] > 5 * 1024 * 1024 ) {
            return '⛔ حجم فایل بیش از ۵ مگابایت است.';
        }

        $filename    = sanitize_file_name( $file['name'] );
        $destination = RSDB_FONTS_DIR . $filename;

        if ( ! is_dir( RSDB_FONTS_DIR ) ) {
            wp_mkdir_p( RSDB_FONTS_DIR );
        }

        if ( ! move_uploaded_file( $file['tmp_name'], $destination ) ) {
            return '⛔ خطا در ذخیره فایل. مجوزهای پوشه را بررسی کنید.';
        }

        return '✅ فونت «' . esc_html( $filename ) . '» با موفقیت آپلود شد.';
    }

    // ── Redirect پس از آپلود از admin-post ────────────────────────────────────
    public function handle_upload_redirect(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'دسترسی غیرمجاز.' );
        }

        check_admin_referer( 'rsdb_font_upload', '_rsdb_font_nonce' );

        $message = $this->handle_upload();
        $encoded = urlencode( $message );

        wp_safe_redirect(
            admin_url( 'admin.php?page=rsdb-domain-blocker&tab=fonts&msg=' . $encoded )
        );
        exit;
    }
}
