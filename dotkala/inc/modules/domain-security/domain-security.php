<?php
/**
 * Dotkala Feature: Dotkala Security and Fonts
 * Description:  مدیریت و بلاک کردن دامنه‌های خارجی، فونت محلی و ReadyIcon المنتور.
 * Version:      2.0.0
 * Author: ReadyStudio
 * Author URI: https://readystudio.ir/
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ── ثابت‌ها ──────────────────────────────────────────────────────────────────
define( 'RSDB_VERSION',        '2.0.0' );
define( 'RSDB_PLUGIN_DIR',     plugin_dir_path( __FILE__ ) );
define( 'RSDB_PLUGIN_URL',     dotkala_module_url( __FILE__ ) );
define( 'RSDB_FONTS_DIR',      RSDB_PLUGIN_DIR . 'assets/fonts/' );
define( 'RSDB_FONTS_URL',      RSDB_PLUGIN_URL . 'assets/fonts/' );
define( 'RSDB_ICONS_DIR',      RSDB_PLUGIN_DIR . 'assets/icons/' );
define( 'RSDB_BLOCKED_OPTION', 'rsdb_blocked_domains' );
define( 'RSDB_LOGGED_OPTION',  'rsdb_logged_domains' );
define( 'RSDB_FONT_OPTION',    'rsdb_active_font' );

// ── بارگذاری ماژول‌ها ────────────────────────────────────────────────────────
require_once RSDB_PLUGIN_DIR . 'includes/local-fonts.php';
require_once RSDB_PLUGIN_DIR . 'includes/elementor-icons.php';

add_action('init', function () {
    RSDB_Local_Fonts::get_instance();
    RSDB_Elementor_Icons::get_instance();
} );

// ── دامنه‌های پیش‌فرض شناخته‌شده ─────────────────────────────────────────────
function rsdb_default_known_hosts(): array {
    return [
        'api.wordpress.org',
        'downloads.wordpress.org',
        's.w.org',
        'login.wordpress.org',
        'plugins.svn.wordpress.org',
        'themes.svn.wordpress.org',
        'fonts.googleapis.com',
        'fonts.gstatic.com',
        'google.com',
        'www.google.com',
        'recaptcha.net',
    ];
}

// ── ادغام دامنه‌های پیش‌فرض با لاگ موجود ────────────────────────────────────
add_action( 'admin_init', function () {
    $logged  = (array) get_option( RSDB_LOGGED_OPTION, [] );
    $merged  = array_unique( array_merge( $logged, rsdb_default_known_hosts() ) );
    if ( $merged !== $logged ) {
        update_option( RSDB_LOGGED_OPTION, $merged );
    }
} );

// ── فیلتر اصلی بلاک کردن درخواست‌های HTTP ───────────────────────────────────
add_filter( 'pre_http_request', function ( $pre, $args, $url ) {
    $host = parse_url( $url, PHP_URL_HOST );
    if ( ! $host ) {
        return $pre;
    }

    $host    = strtolower( preg_replace( '/^www\./', '', $host ) );
    $current = strtolower( preg_replace( '/^www\./', '', parse_url( home_url(), PHP_URL_HOST ) ) );

    if ( $host === $current ) {
        return $pre;
    }

    // ثبت دامنه در لاگ
    $logged = (array) get_option( RSDB_LOGGED_OPTION, [] );
    if ( ! in_array( $host, $logged, true ) ) {
        $logged[] = $host;
        update_option( RSDB_LOGGED_OPTION, $logged );
    }

    // بررسی بلاک بودن
    $blocked = (array) get_option( RSDB_BLOCKED_OPTION, [] );
    if ( in_array( $host, $blocked, true ) ) {
        return new WP_Error(
            'rsdb_blocked',
            'اتصال به این دامنه بلاک شده است: ' . esc_html( $host )
        );
    }

    return $pre;
}, 10, 3 );

// ── منوی ادمین ───────────────────────────────────────────────────────────────
add_action( 'admin_menu', function () {
    add_submenu_page(
        'dotkala-settings',
        'مدیریت دامنه‌ها - دات کالا',
        'امنیت دات کالا',
        'manage_options',
        'rsdb-domain-blocker',
        'rsdb_render_admin_page',
        80
    );
} );

// ── لینک تنظیمات در لیست افزونه‌ها ──────────────────────────────────────────
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
    $links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=dotkala-settings&module=dotkala-domain-security' ) ) . '">تنظیمات امنیت دات‌کالا</a>';
    return $links;
} );

// ── صفحه ادمین اصلی ──────────────────────────────────────────────────────────
function rsdb_render_admin_page(): void {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    // داده‌های دامنه‌ها
    $blocked        = (array) get_option( RSDB_BLOCKED_OPTION, [] );
    $logged         = (array) get_option( RSDB_LOGGED_OPTION, [] );
    $display_logged = array_diff( $logged, $blocked );

    // داده‌های فونت
    $fonts_instance = RSDB_Local_Fonts::get_instance();
    $fonts_list     = $fonts_instance->get_available_fonts();
    $active_font    = get_option( RSDB_FONT_OPTION, '' );
    $gf_blocked     = in_array( 'fonts.googleapis.com', $blocked, true );

    // داده‌های آیکون
    $icons_instance = RSDB_Elementor_Icons::get_instance();
    $icon_zip_ok    = file_exists( RSDB_ICONS_DIR . 'readyicon.zip' );
    $icon_installed = $icons_instance->is_installed();

    // پردازش فرم آپلود فونت
    $upload_message = '';
    if (
        isset( $_POST['action'] ) &&
        $_POST['action'] === 'rsdb_upload_font' &&
        check_admin_referer( 'rsdb_font_upload', '_rsdb_font_nonce' )
    ) {
        $upload_message = $fonts_instance->handle_upload();
        // به‌روزرسانی لیست پس از آپلود
        $fonts_list = $fonts_instance->get_available_fonts();
    }

    // پردازش فرم فعال‌سازی فونت
    if (
        isset( $_POST['action'] ) &&
        $_POST['action'] === 'rsdb_set_font' &&
        check_admin_referer( 'rsdb_set_font', '_rsdb_font_nonce' )
    ) {
        if ( ! empty( $_POST['rsdb_font_slug'] ) ) {
            $selected     = sanitize_title( wp_unslash( $_POST['rsdb_font_slug'] ) );
            $available    = $fonts_instance->get_available_fonts();
            if ( isset( $available[ $selected ] ) ) {
                update_option( RSDB_FONT_OPTION, $selected );
                $active_font = $selected;
            }
        }
    }

    // پردازش نصب ReadyIcon
    $icon_message = '';
    if (
        isset( $_POST['action'] ) &&
        $_POST['action'] === 'rsdb_install_icon' &&
        check_admin_referer( 'rsdb_install_icon', '_rsdb_icon_nonce' )
    ) {
        $icon_message   = $icons_instance->install();
        $icon_installed = $icons_instance->is_installed();
    }

    ?>
    <div class="wrap rsdb-wrap">
        <h1>🛡️ دات کالا — مدیریت دامنه‌ها</h1>

        <?php if ( $upload_message ) : ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html( $upload_message ); ?></p></div>
        <?php endif; ?>
        <?php if ( $icon_message ) : ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html( $icon_message ); ?></p></div>
        <?php endif; ?>

        <!-- ───── تب‌های ناوبری ───── -->
        <div class="rsdb-tabs">
            <button class="rsdb-tab-btn rsdb-active" data-tab="domains">🛡️ دامنه‌ها</button>
            <button class="rsdb-tab-btn" data-tab="fonts">🔤 فونت محلی</button>
            <button class="rsdb-tab-btn" data-tab="icons">🎨 ReadyIcon</button>
        </div>

        <!-- ═══════════════════════════════════════════════════════════
             تب ۱ — دامنه‌ها
        ═══════════════════════════════════════════════════════════════ -->
        <div id="rsdb-tab-domains" class="rsdb-panel rsdb-active-panel">

            <div class="rsdb-card">
                <h2>افزودن دامنه جدید</h2>
                <form id="rsdb-add-form">
                    <?php wp_nonce_field( 'rsdb_nonce', '_rsdb_nonce' ); ?>
                    <div class="rsdb-form-row">
                        <input type="text"
                               id="rsdb_new_domain"
                               placeholder="مثلاً blocked.com"
                               autocomplete="off">
                        <button type="submit" class="rsdb-btn rsdb-btn-primary">➕ افزودن</button>
                    </div>
                    <span id="rsdb-message" class="rsdb-inline-msg"></span>
                </form>
            </div>

            <div class="rsdb-card">
                <div class="rsdb-card-header">
                    <h2>دامنه‌های درخواستی</h2>
                    <button id="rsdb-bulk-block-top" class="rsdb-btn rsdb-btn-primary rsdb-btn-sm">
                        🔒 بلاک انتخاب‌شده‌ها
                    </button>
                </div>
                <table id="rsdb-logged-table" class="rsdb-table">
                    <thead>
                        <tr>
                            <th width="40"><input type="checkbox" id="rsdb-select-all"></th>
                            <th>دامنه</th>
                            <th width="120">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $display_logged ) ) : ?>
                            <tr><td colspan="3" class="rsdb-empty">هیچ دامنه‌ای شناسایی نشده است.</td></tr>
                        <?php else : foreach ( $display_logged as $host ) : ?>
                            <tr>
                                <td><input type="checkbox" class="rsdb-checkbox" data-domain="<?php echo esc_attr( $host ); ?>"></td>
                                <td class="rsdb-domain-cell"><?php echo esc_html( $host ); ?></td>
                                <td>
                                    <button class="rsdb-btn rsdb-btn-secondary rsdb-block"
                                            data-domain="<?php echo esc_attr( $host ); ?>">
                                        🔒 بلاک
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
                <button id="rsdb-bulk-block-bottom" class="rsdb-btn rsdb-btn-primary rsdb-btn-sm">
                    🔒 بلاک انتخاب‌شده‌ها
                </button>
            </div>

            <div class="rsdb-card">
                <h2>دامنه‌های مسدود شده</h2>
                <table id="rsdb-blocked-table" class="rsdb-table">
                    <thead>
                        <tr>
                            <th>دامنه</th>
                            <th width="120">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $blocked ) ) : ?>
                            <tr><td colspan="2" class="rsdb-empty">هیچ دامنه‌ای مسدود نشده است.</td></tr>
                        <?php else : foreach ( $blocked as $domain ) : ?>
                            <tr>
                                <td class="rsdb-domain-cell"><?php echo esc_html( $domain ); ?></td>
                                <td>
                                    <button class="rsdb-btn rsdb-btn-danger rsdb-delete"
                                            data-domain="<?php echo esc_attr( $domain ); ?>">
                                        🗑️ حذف
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

        </div><!-- /tab-domains -->

        <!-- ═══════════════════════════════════════════════════════════
             تب ۲ — فونت محلی
        ═══════════════════════════════════════════════════════════════ -->
        <div id="rsdb-tab-fonts" class="rsdb-panel" style="display:none">

            <!-- وضعیت Google Fonts -->
            <div class="rsdb-card">
                <?php if ( $gf_blocked ) : ?>
                    <div class="rsdb-notice rsdb-notice-success">
                        ✅ <strong>Google Fonts بلاک است</strong> — فونت محلی به‌صورت خودکار جایگزین می‌شود.
                    </div>
                <?php else : ?>
                    <div class="rsdb-notice rsdb-notice-warning">
                        ⚠️ <strong>Google Fonts هنوز بلاک نشده است.</strong>
                        برای فعال‌سازی فونت محلی، دامنه‌های
                        <code>fonts.googleapis.com</code> و <code>fonts.gstatic.com</code>
                        را از تب «دامنه‌ها» بلاک کنید.
                    </div>
                <?php endif; ?>
            </div>

            <!-- آپلود فونت جدید -->
            <div class="rsdb-card">
                <h2>⬆️ آپلود فونت جدید</h2>
                <form method="post" enctype="multipart/form-data">
                    <?php wp_nonce_field( 'rsdb_font_upload', '_rsdb_font_nonce' ); ?>
                    <input type="hidden" name="action" value="rsdb_upload_font">
                    <div class="rsdb-form-row">
                        <input type="file"
                               name="rsdb_font_file"
                               accept=".woff2,.woff,.ttf,.otf,.eot"
                               required>
                        <button type="submit" class="rsdb-btn rsdb-btn-primary">آپلود</button>
                    </div>
                    <p class="rsdb-hint">فرمت‌های مجاز: <code>woff2</code> · <code>woff</code> · <code>ttf</code> · <code>otf</code> · <code>eot</code></p>
                </form>
            </div>

            <!-- انتخاب فونت فعال -->
            <div class="rsdb-card">
                <h2>🔤 انتخاب فونت فعال</h2>

                <?php if ( empty( $fonts_list ) ) : ?>
                    <div class="rsdb-notice rsdb-notice-warning">
                        هیچ فونتی در پوشه <code>assets/fonts/</code> یافت نشد.
                        ابتدا یک فونت آپلود کنید.
                    </div>
                <?php else : ?>
                    <form method="post">
                        <?php wp_nonce_field( 'rsdb_set_font', '_rsdb_font_nonce' ); ?>
                        <input type="hidden" name="action" value="rsdb_set_font">
                        <div class="rsdb-font-grid">
                            <?php foreach ( $fonts_list as $slug => $font ) : ?>
                                <label class="rsdb-font-card <?php echo $active_font === $slug ? 'rsdb-font-active' : ''; ?>">
                                    <input type="radio"
                                           name="rsdb_font_slug"
                                           value="<?php echo esc_attr( $slug ); ?>"
                                           <?php checked( $active_font, $slug ); ?>>
                                    <span class="rsdb-font-preview"
                                          style="font-family:'<?php echo esc_attr( $font['name'] ); ?>'">
                                        آ ب پ — Aa Bb
                                    </span>
                                    <span class="rsdb-font-name"><?php echo esc_html( $font['name'] ); ?></span>
                                    <span class="rsdb-font-files">
                                        <?php foreach ( $font['files'] as $fmt => $url ) : ?>
                                            <code><?php echo esc_html( $fmt ); ?></code>
                                        <?php endforeach; ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="rsdb-btn rsdb-btn-primary" style="margin-top:1rem">
                            💾 ذخیره فونت فعال
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- جدول تمام فونت‌های موجود -->
            <?php if ( ! empty( $fonts_list ) ) : ?>
            <div class="rsdb-card">
                <h2>📂 فونت‌های موجود در پوشه</h2>
                <table class="rsdb-table">
                    <thead>
                        <tr>
                            <th>نام فونت</th>
                            <th>فرمت‌ها</th>
                            <th>URL مستقیم</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $fonts_list as $slug => $font ) : ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html( $font['name'] ); ?></strong>
                                    <?php if ( $active_font === $slug ) : ?>
                                        <span class="rsdb-badge rsdb-badge-success">فعال</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php foreach ( $font['files'] as $fmt => $path ) : ?>
                                        <code><?php echo esc_html( $fmt ); ?></code>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <?php
                                    // نمایش URL اولین فایل
                                    $first_url = reset( $font['files'] );
                                    echo '<a href="' . esc_url( $first_url ) . '" target="_blank" class="rsdb-link">' . esc_html( basename( $first_url ) ) . '</a>';
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

        </div><!-- /tab-fonts -->

        <!-- ═══════════════════════════════════════════════════════════
             تب ۳ — ReadyIcon
        ═══════════════════════════════════════════════════════════════ -->
        <div id="rsdb-tab-icons" class="rsdb-panel" style="display:none">

            <div class="rsdb-card">
                <h2>🎨 ReadyIcon — آیکون‌های المنتور</h2>

                <?php if ( $icon_installed ) : ?>
                    <div class="rsdb-notice rsdb-notice-success">
                        ✅ <strong>ReadyIcon نصب شده است</strong> و در بخش آیکون‌های المنتور در دسترس است.
                    </div>
                <?php elseif ( ! $icon_zip_ok ) : ?>
                    <div class="rsdb-notice rsdb-notice-warning">
                        ⚠️ فایل <code>assets/icons/readyicon.zip</code> یافت نشد.
                        لطفاً فایل ZIP را در مسیر مذکور قرار دهید.
                    </div>
                <?php else : ?>
                    <div class="rsdb-notice rsdb-notice-info">
                        📦 فایل ZIP موجود است. برای نصب، دکمه زیر را بزنید.
                    </div>
                    <form method="post" style="margin-top:1rem">
                        <?php wp_nonce_field( 'rsdb_install_icon', '_rsdb_icon_nonce' ); ?>
                        <input type="hidden" name="action" value="rsdb_install_icon">
                        <button type="submit" class="rsdb-btn rsdb-btn-primary">
                            📦 نصب ReadyIcon در المنتور
                        </button>
                    </form>
                <?php endif; ?>

                <div class="rsdb-info-box" style="margin-top:1.5rem">
                    <h3>راهنما</h3>
                    <ul>
                        <li>فایل <code>readyicon.zip</code> را در مسیر <code>assets/icons/</code> پوشه افزونه قرار دهید.</li>
                        <li>پس از نصب، آیکون‌ها در المنتور → آیکون‌های سفارشی در دسترس خواهند بود.</li>
                        <li>برای به‌روزرسانی، فایل ZIP جدید را جایگزین کرده و دوباره نصب کنید.</li>
                    </ul>
                </div>
            </div>

        </div><!-- /tab-icons -->

        <!-- فوتر -->
        <div class="rsdb-footer">
            <p>
                برای آموزش کار با افزونه »
                <a href="https://readystudio.ir/bad-domain-blocker/" target="_blank">راهنمای افزونه</a>
            </p>
            <p class="rsdb-credit">
                ساخته شده توسط <a href="https://readystudio.ir" target="_blank"><strong>ردی استودیو</strong></a>
            </p>
        </div>

    </div><!-- /.rsdb-wrap -->

    <?php rsdb_render_styles(); ?>
    <?php rsdb_render_scripts(); ?>
    <?php
}

// ── CSS افزونه ────────────────────────────────────────────────────────────────
function rsdb_render_styles(): void {
    ?>
    <style>
    /* ── Variables ──────────────────────────────────────────── */
    :root {
        --rsdb-primary:   #00635d;
        --rsdb-primary-h: #004d48;
        --rsdb-danger:    #E94E77;
        --rsdb-danger-h:  #D3395E;
        --rsdb-warning:   #f0ad4e;
        --rsdb-success:   #00635d;
        --rsdb-info:      #5bc0de;
        --rsdb-bg:        #F5F7FA;
        --rsdb-card:      #ffffff;
        --rsdb-border:    #e2e8f0;
        --rsdb-radius:    10px;
        --rsdb-shadow:    0 2px 8px rgba(0,0,0,0.08);
        --rsdb-ease:      0.25s ease;
    }

    /* ── Layout ─────────────────────────────────────────────── */
    .rsdb-wrap {
        direction: rtl;
        background: var(--rsdb-bg);
        padding: 24px;
        border-radius: var(--rsdb-radius);
        font-family: inherit;
        max-width: 1100px;
    }

    .rsdb-wrap h1 {
        color: var(--rsdb-primary);
        margin-bottom: 1.5rem;
        font-size: 1.6rem;
    }

    /* ── Tabs ───────────────────────────────────────────────── */
    .rsdb-tabs {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
        border-bottom: 2px solid var(--rsdb-border);
        padding-bottom: 0;
    }

    .rsdb-tab-btn {
        background: transparent;
        border: none;
        border-bottom: 3px solid transparent;
        padding: 0.6rem 1.2rem;
        margin-bottom: -2px;
        cursor: pointer;
        font-family: inherit;
        font-size: 0.95rem;
        color: #555;
        transition: all var(--rsdb-ease);
        border-radius: 0;
    }

    .rsdb-tab-btn:hover {
        color: var(--rsdb-primary);
    }

    .rsdb-tab-btn.rsdb-active {
        color: var(--rsdb-primary);
        border-bottom-color: var(--rsdb-primary);
        font-weight: 600;
    }

    /* ── Cards ──────────────────────────────────────────────── */
    .rsdb-card {
        background: var(--rsdb-card);
        border-radius: var(--rsdb-radius);
        box-shadow: var(--rsdb-shadow);
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .rsdb-card h2 {
        color: var(--rsdb-primary);
        font-size: 1.1rem;
        margin: 0 0 1rem 0;
    }

    .rsdb-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }

    .rsdb-card-header h2 {
        margin: 0;
    }

    /* ── Buttons ─────────────────────────────────────────────── */
    .rsdb-btn {
        font-family: inherit;
        padding: 0.6rem 1.2rem;
        border-radius: var(--rsdb-radius);
        border: none;
        cursor: pointer;
        font-size: 0.9rem;
        transition: all var(--rsdb-ease);
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }

    .rsdb-btn-sm {
        padding: 0.4rem 0.9rem;
        font-size: 0.85rem;
    }

    .rsdb-btn-primary {
        background: var(--rsdb-primary);
        color: #fff;
    }

    .rsdb-btn-primary:hover {
        background: var(--rsdb-primary-h);
        transform: translateY(-1px);
    }

    .rsdb-btn-secondary {
        background: #fff;
        color: var(--rsdb-primary);
        border: 2px solid var(--rsdb-primary);
    }

    .rsdb-btn-secondary:hover {
        background: var(--rsdb-primary);
        color: #fff;
    }

    .rsdb-btn-danger {
        background: var(--rsdb-danger);
        color: #fff;
    }

    .rsdb-btn-danger:hover {
        background: var(--rsdb-danger-h);
    }

    /* ── Form Row ────────────────────────────────────────────── */
    .rsdb-form-row {
        display: flex;
        gap: 0.75rem;
        align-items: center;
        flex-wrap: wrap;
    }

    .rsdb-form-row input[type="text"],
    .rsdb-form-row input[type="file"] {
        flex: 1;
        min-width: 200px;
        padding: 0.55rem 0.75rem;
        border: 1px solid var(--rsdb-border);
        border-radius: var(--rsdb-radius);
        font-family: inherit;
        font-size: 0.9rem;
        transition: border-color var(--rsdb-ease);
        direction: ltr;
        text-align: right;
    }

    .rsdb-form-row input:focus {
        border-color: var(--rsdb-primary);
        outline: none;
        box-shadow: 0 0 0 3px rgba(0,99,93,0.12);
    }

    .rsdb-inline-msg {
        font-size: 0.88rem;
        color: var(--rsdb-primary);
    }

    /* ── Tables ──────────────────────────────────────────────── */
    .rsdb-table {
        width: 100%;
        border-collapse: collapse;
        direction: rtl;
    }

    .rsdb-table th {
        background: var(--rsdb-primary);
        color: #fff;
        padding: 0.7rem 0.9rem;
        text-align: right;
        font-weight: 500;
        font-size: 0.9rem;
    }

    .rsdb-table td {
        padding: 0.65rem 0.9rem;
        border-bottom: 1px solid var(--rsdb-border);
        font-size: 0.9rem;
        text-align: right;
    }

    .rsdb-table tr:last-child td {
        border-bottom: none;
    }

    .rsdb-table tbody tr:hover td {
        background: #f8fffe;
    }

    .rsdb-domain-cell {
        font-family: monospace;
        direction: ltr;
        text-align: right;
    }

    .rsdb-empty {
        text-align: center !important;
        color: #888;
        padding: 1.5rem !important;
        font-style: italic;
    }

    /* ── Notices ─────────────────────────────────────────────── */
    .rsdb-notice {
        padding: 0.75rem 1rem;
        border-radius: var(--rsdb-radius);
        margin-bottom: 1rem;
        font-size: 0.92rem;
        line-height: 1.6;
    }

    .rsdb-notice-success {
        background: #f0faf9;
        border-right: 4px solid var(--rsdb-success);
        color: #005a55;
    }

    .rsdb-notice-warning {
        background: #fffdf0;
        border-right: 4px solid var(--rsdb-warning);
        color: #856404;
    }

    .rsdb-notice-info {
        background: #f0f8ff;
        border-right: 4px solid var(--rsdb-info);
        color: #0c5460;
    }

    /* ── Font Grid ───────────────────────────────────────────── */
    .rsdb-font-grid {
        display: grid;
        grid-template-columns: repeat( auto-fill, minmax(200px, 1fr) );
        gap: 1rem;
    }

    .rsdb-font-card {
        border: 2px solid var(--rsdb-border);
        border-radius: var(--rsdb-radius);
        padding: 1rem;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
        transition: all var(--rsdb-ease);
    }

    .rsdb-font-card:hover {
        border-color: var(--rsdb-primary);
        box-shadow: var(--rsdb-shadow);
    }

    .rsdb-font-card.rsdb-font-active {
        border-color: var(--rsdb-primary);
        background: #f0faf9;
    }

    .rsdb-font-card input[type="radio"] {
        display: none;
    }

    .rsdb-font-preview {
        font-size: 1.3rem;
        display: block;
        text-align: center;
        padding: 0.5rem 0;
    }

    .rsdb-font-name {
        font-weight: 600;
        font-size: 0.85rem;
        text-align: center;
        color: var(--rsdb-primary);
    }

    .rsdb-font-files {
        display: flex;
        gap: 0.3rem;
        flex-wrap: wrap;
        justify-content: center;
    }

    .rsdb-font-files code {
        font-size: 0.7rem;
        background: #eee;
        padding: 0.1rem 0.4rem;
        border-radius: 4px;
    }

    /* ── Badges ──────────────────────────────────────────────── */
    .rsdb-badge {
        display: inline-block;
        font-size: 0.72rem;
        padding: 0.15rem 0.5rem;
        border-radius: 20px;
        font-weight: 600;
        margin-right: 0.4rem;
    }

    .rsdb-badge-success {
        background: #d4edda;
        color: #155724;
    }

    /* ── Info Box ────────────────────────────────────────────── */
    .rsdb-info-box {
        background: #f8f9fa;
        border-radius: var(--rsdb-radius);
        padding: 1rem 1.25rem;
    }

    .rsdb-info-box h3 {
        font-size: 0.95rem;
        color: var(--rsdb-primary);
        margin: 0 0 0.75rem 0;
    }

    .rsdb-info-box ul {
        margin: 0;
        padding-right: 1.2rem;
        font-size: 0.88rem;
        line-height: 2;
        color: #444;
    }

    /* ── Hints & Links ───────────────────────────────────────── */
    .rsdb-hint {
        font-size: 0.82rem;
        color: #666;
        margin-top: 0.5rem;
    }

    .rsdb-link {
        color: var(--rsdb-primary);
        text-decoration: none;
        font-family: monospace;
        font-size: 0.85rem;
    }

    .rsdb-link:hover {
        text-decoration: underline;
    }

    /* ── Footer ──────────────────────────────────────────────── */
    .rsdb-footer {
        margin-top: 2rem;
        text-align: right;
        font-size: 0.85rem;
        color: #666;
    }

    .rsdb-footer a {
        color: var(--rsdb-primary);
        text-decoration: none;
    }

    .rsdb-footer a:hover {
        text-decoration: underline;
    }

    /* ── Checkbox ────────────────────────────────────────────── */
    #rsdb-select-all,
    .rsdb-checkbox {
        transform: scale(1.15);
        cursor: pointer;
    }
    </style>
    <?php
}

// ── JavaScript افزونه ─────────────────────────────────────────────────────────
function rsdb_render_scripts(): void {
    ?>
    <script>
    jQuery( function ( $ ) {

        // ── تب‌ها ──────────────────────────────────────────────
        $( '.rsdb-tab-btn' ).on( 'click', function () {
            var tab = $( this ).data( 'tab' );
            $( '.rsdb-tab-btn' ).removeClass( 'rsdb-active' );
            $( this ).addClass( 'rsdb-active' );
            $( '.rsdb-panel' ).hide();
            $( '#rsdb-tab-' + tab ).show();
        } );

        // ── انتخاب فونت ────────────────────────────────────────
        $( '.rsdb-font-card' ).on( 'click', function () {
            $( '.rsdb-font-card' ).removeClass( 'rsdb-font-active' );
            $( this ).addClass( 'rsdb-font-active' );
            $( this ).find( 'input[type="radio"]' ).prop( 'checked', true );
        } );

        // ── افزودن دامنه به لیست مسدود ────────────────────────
        function addToBlockedTable( domain ) {
            $( '#rsdb-blocked-table tbody .rsdb-empty' ).closest( 'tr' ).remove();
            $( '#rsdb-blocked-table tbody' ).append(
                '<tr>' +
                    '<td class="rsdb-domain-cell">' + $( '<span>' ).text( domain ).html() + '</td>' +
                    '<td><button class="rsdb-btn rsdb-btn-danger rsdb-delete" data-domain="' +
                        $( '<span>' ).text( domain ).html() + '">🗑️ حذف</button></td>' +
                '</tr>'
            );
        }

        // ── فرم افزودن دامنه ───────────────────────────────────
        $( '#rsdb-add-form' ).on( 'submit', function ( e ) {
            e.preventDefault();
            var d   = $( '#rsdb_new_domain' ).val().trim();
            var msg = $( '#rsdb-message' );

            if ( ! d ) {
                msg.css( 'color', 'red' ).text( 'دامنه را وارد کنید.' );
                return;
            }

            msg.css( 'color', '#666' ).text( 'در حال ثبت...' );

            $.post( ajaxurl, {
                action : 'rsdb_add_blocked',
                nonce  : $( '#_rsdb_nonce' ).val(),
                domain : d
            }, function ( res ) {
                if ( res.success ) {
                    msg.css( 'color', 'var(--rsdb-primary)' ).text( res.data );
                    addToBlockedTable( d );
                    $( '#rsdb_new_domain' ).val( '' );
                } else {
                    msg.css( 'color', 'red' ).text( res.data );
                }
            } );
        } );

        // ── بلاک تکی ───────────────────────────────────────────
        $( '#rsdb-logged-table' ).on( 'click', '.rsdb-block', function () {
            var btn = $( this ),
                d   = btn.data( 'domain' );

            $.post( ajaxurl, {
                action  : 'rsdb_bulk_block',
                nonce   : $( '#_rsdb_nonce' ).val(),
                domains : [ d ]
            }, function ( res ) {
                if ( res.success ) {
                    btn.closest( 'tr' ).remove();
                    addToBlockedTable( d );
                }
            } );
        } );

        // ── بلاک گروهی ─────────────────────────────────────────
        function bulkBlock( list ) {
            if ( ! list.length ) {
                alert( 'هیچ دامنه‌ای انتخاب نشده است.' );
                return;
            }
            $.post( ajaxurl, {
                action  : 'rsdb_bulk_block',
                nonce   : $( '#_rsdb_nonce' ).val(),
                domains : list
            }, function ( res ) {
                if ( res.success ) {
                    list.forEach( function ( d ) {
                        $( '#rsdb-logged-table .rsdb-checkbox[data-domain="' + d + '"]' )
                            .closest( 'tr' ).remove();
                        addToBlockedTable( d );
                    } );
                    $( '#rsdb-select-all' ).prop( 'checked', false );
                }
            } );
        }

        $( '#rsdb-bulk-block-top, #rsdb-bulk-block-bottom' ).on( 'click', function () {
            var selected = [];
            $( '.rsdb-checkbox:checked' ).each( function () {
                selected.push( $( this ).data( 'domain' ) );
            } );
            bulkBlock( selected );
        } );

        // ── انتخاب همه ─────────────────────────────────────────
        $( '#rsdb-select-all' ).on( 'change', function () {
            $( '.rsdb-checkbox' ).prop( 'checked', this.checked );
        } );

        // ── حذف دامنه مسدود ────────────────────────────────────
        $( '#rsdb-blocked-table' ).on( 'click', '.rsdb-delete', function () {
            var row = $( this ).closest( 'tr' ),
                d   = $( this ).data( 'domain' );

            $.post( ajaxurl, {
                action : 'rsdb_delete_blocked',
                nonce  : $( '#_rsdb_nonce' ).val(),
                domain : d
            }, function ( res ) {
                if ( res.success ) {
                    row.remove();
                    if ( ! $( '#rsdb-blocked-table tbody tr' ).length ) {
                        $( '#rsdb-blocked-table tbody' ).append(
                            '<tr><td colspan="2" class="rsdb-empty">هیچ دامنه‌ای مسدود نشده است.</td></tr>'
                        );
                    }
                }
            } );
        } );

    } );
    </script>
    <?php
}

// ── AJAX: افزودن دامنه ────────────────────────────────────────────────────────
add_action( 'wp_ajax_rsdb_add_blocked', function () {
    check_ajax_referer( 'rsdb_nonce', 'nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( 'دسترسی غیرمجاز.' );
    }

    $domain = strtolower( preg_replace( '/^www\./', '', trim( sanitize_text_field( wp_unslash( $_POST['domain'] ?? '' ) ) ) ) );

    if ( ! $domain || ! preg_match( '/^[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $domain ) ) {
        wp_send_json_error( 'دامنه معتبر نیست.' );
    }

    $b = (array) get_option( RSDB_BLOCKED_OPTION, [] );

    if ( in_array( $domain, $b, true ) ) {
        wp_send_json_error( 'این دامنه قبلاً مسدود شده است.' );
    }

    $b[] = $domain;
    update_option( RSDB_BLOCKED_OPTION, array_values( $b ) );
    wp_send_json_success( 'دامنه با موفقیت مسدود شد.' );
} );

// ── AJAX: حذف دامنه ──────────────────────────────────────────────────────────
add_action( 'wp_ajax_rsdb_delete_blocked', function () {
    check_ajax_referer( 'rsdb_nonce', 'nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( 'دسترسی غیرمجاز.' );
    }

    $domain = strtolower( preg_replace( '/^www\./', '', trim( sanitize_text_field( wp_unslash( $_POST['domain'] ?? '' ) ) ) ) );
    $b      = (array) get_option( RSDB_BLOCKED_OPTION, [] );
    $b      = array_values( array_filter( $b, fn( $d ) => $d !== $domain ) );

    update_option( RSDB_BLOCKED_OPTION, $b );
    wp_send_json_success( 'دامنه حذف شد.' );
} );

// ── AJAX: بلاک گروهی ─────────────────────────────────────────────────────────
add_action( 'wp_ajax_rsdb_bulk_block', function () {
    check_ajax_referer( 'rsdb_nonce', 'nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( 'دسترسی غیرمجاز.' );
    }

    $domains = array_map(
        'sanitize_text_field',
        (array) wp_unslash( $_POST['domains'] ?? [] )
    );

    $b = (array) get_option( RSDB_BLOCKED_OPTION, [] );

    foreach ( $domains as $d ) {
        $d = strtolower( preg_replace( '/^www\./', '', trim( $d ) ) );
        if ( ! $d || ! preg_match( '/^[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $d ) ) {
            continue;
        }
        if ( ! in_array( $d, $b, true ) ) {
            $b[] = $d;
        }
    }

    update_option( RSDB_BLOCKED_OPTION, array_values( $b ) );
    wp_send_json_success( 'بلاک گروهی انجام شد.' );
} );
