<?php
/**
 * Dotkala Feature: Dotkala Access Control
 * Plugin URI:  https://readystudio.ir/readylock
 * Description: مدیریت آسان سطوح دسترسی کاربران و افزونه‌های سایت
 * Version:     1.6.0
 * Author: ReadyStudio
 * Author URI: https://readystudio.ir/
 * Text Domain: readylock
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ═══════════════════════════════════════════════════════════════
   محافظ در برابر بارگذاری تکراری (اگر به هر دلیلی دو کپی از این
   افزونه هم‌زمان فعال شوند، دومی فقط بی‌صدا نادیده گرفته می‌شود
   به‌جای اینکه با خطای «redeclare» کل سایت را خراب کند)
   ═══════════════════════════════════════════════════════════════ */
if ( ! defined( 'AL_readylock_LOADED' ) ) :
define( 'AL_readylock_LOADED', true );

/* ═══════════════════════════════════════════════════════════════
   نسخه اختصاصی Dotkala — بدون لایسنس و محدودیت زمانی
   ═══════════════════════════════════════════════════════════════ */
function al_is_active() { return true; }

/* ─── ثبت منو ─────────────────────────────────────── */
add_action( 'admin_menu', function () {
    add_submenu_page( 'dotkala-settings', 'Dotkala Access Control', 'مدیریت دسترسی', 'manage_options',
        'readylock', 'al_render_page', 76 );
}, 5 );

/* ─── دکمه «تنظیمات» کنار نام افزونه در صفحه افزونه‌ها ─── */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
    $url = admin_url( 'admin.php?page=readylock' );
    array_unshift( $links, '<a href="' . esc_url( $url ) . '" style="font-weight:700;color:#00b0a4">⚙️ تنظیمات</a>' );
    return $links;
} );

/* ─── ویجت پیشخوان — دیده‌شدن سریع وضعیت افزونه ─────── */
add_action( 'wp_dashboard_setup', function () {
    if ( ! al_is_super_admin_user() ) return;
    wp_add_dashboard_widget( 'al_dashboard_widget', '🛡️ مدیریت دسترسی دات‌کالا', 'al_render_dashboard_widget' );
} );

function al_render_dashboard_widget() {
    $users_count = count( get_users() );
    ?>
    <div dir="rtl" style="font-family:Vazirmatn,Tahoma,sans-serif">
        <p style="color:#007f77;font-weight:700;margin:0 0 8px">● افزونه فعال و آماده استفاده است</p>
        <p style="font-size:13px;color:#475569;margin:0 0 12px">👥 تعداد کاربران سایت: <strong><?php echo (int) $users_count; ?></strong></p>
        <p style="font-size:12px;color:#6b7280;margin:0 0 12px">ماژول مدیریت دسترسی دات‌کالا</p>
        <p style="margin:0">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=readylock' ) ); ?>" class="button button-primary" style="background:#00b0a4;border-color:#00b0a4">مدیریت سطح دسترسی</a>
        </p>
    </div>
    <?php
}

/* ─── ابزارِ مشترکِ تشخیصِ منوهای مربوط به یک افزونه ─────
   بر اساس نام پوشه/فایل افزونه حدس می‌زند کدام اسلاگ‌های منو به آن
   تعلق دارند — هم برای «حذف منو» و هم برای «تشخیص کپبیلیتی» استفاده می‌شود */
function al_plugin_menu_hints( $plugin_file ) {
    $folder = dirname( $plugin_file );
    $base   = basename( $plugin_file, '.php' );
    $hints  = array_unique( $folder === '.' ? [ $base ] : [ $folder, $base ] );

    // ووکامرس چند منوی top-level جدا ثبت می‌کند (محصولات، مارکتینگ، آنالیتیکس)
    // که اسلاگ‌شان شامل «woocommerce» نیست؛ باید صریحاً هم اضافه شوند
    if ( $folder === 'woocommerce' ) {
        $hints = array_merge( $hints, [ 'edit.php?post_type=product', 'woocommerce-marketing', 'wc-admin' ] );
    }
    return $hints;
}

function al_slug_matches_hints( $slug, array $hints ) {
    foreach ( $hints as $h ) {
        if ( $slug === $h || stripos( $slug, $h ) !== false ) return true;
    }
    return false;
}

/* ─── اعمال محدودیت افزونه‌ها روی منو ─────────────────
   پیش‌فرض: هر افزونه‌ای که هنوز دستی تنظیم نشده، «فقط مدیر کل» مجاز
   است — پس روی تمام افزونه‌های فعال حلقه می‌زنیم (نه فقط آن‌هایی که
   در al_plugin_access ثبت شده‌اند)، تا افزونه‌ی تازه‌نصب‌شده هم بدون
   تنظیم قبلی، خودکار بسته باشد. */
add_action( 'admin_menu', function () {
    if ( ! al_is_active() ) return; // سوییچ داخلی برای غیرفعال‌سازی اضطراری
    $user = wp_get_current_user();
    if ( empty( $user->roles ) || in_array( 'administrator', $user->roles ) ) return;

    $role         = $user->roles[0];
    $restrictions = get_option( 'al_plugin_access', [] );
    $self         = plugin_basename( __FILE__ );

    foreach ( get_option( 'active_plugins', [] ) as $plugin_file ) {
        if ( $plugin_file === $self ) continue; // خودِ readylock با قفل دائمیِ جدا کنترل می‌شود

        $allowed_roles = $restrictions[ $plugin_file ] ?? [ 'administrator' ]; // پیش‌فرض: فقط مدیر کل
        if ( in_array( $role, (array) $allowed_roles, true ) ) continue;

        $hints = al_plugin_menu_hints( $plugin_file );

        global $menu, $submenu;
        foreach ( $menu as $item ) {
            if ( al_slug_matches_hints( $item[2] ?? '', $hints ) ) {
                remove_menu_page( $item[2] );
            }
        }

        // بسیاری از افزونه‌های اتصال‌دهنده (ترب، ووکامرس فارسی، حمل‌ونقل و...)
        // منوی خودشان را نمی‌سازند، فقط یک زیرمنو/تب زیر منوی «ووکامرس» یا
        // «تنظیمات» اضافه می‌کنند — remove_menu_page روی آن اثر ندارد چون
        // منوی والد مال خودشان نیست؛ باید همان زیرمنوی خاص حذف شود
        foreach ( $submenu as $parent => $subs ) {
            foreach ( $subs as $sub ) {
                if ( al_slug_matches_hints( $sub[2] ?? '', $hints ) ) {
                    remove_submenu_page( $parent, $sub[2] );
                }
            }
        }
    }
}, PHP_INT_MAX );

/* ─── نمایشِ منوهای قفل‌شده با manage_options برای نقش‌های مجاز ────
   حتی اگر readylock منوی یک افزونه را حذف نکند، خودِ وردپرس بلافاصله
   بعد از اکشن admin_menu، هر ردیفِ منو را دوباره بر اساس کپبیلیتیِ
   ثبت‌شده‌اش ($item[1]) فیلتر می‌کند — و چون آن کپبیلیتی manage_options
   است و نقش‌های عادی آن را ندارند، وردپرس خودش دوباره مخفیش می‌کند.
   راه‌حل: کپبیلیتیِ لازم برای «همین ردیف‌های منو»ی افزونه‌های اسکوپ‌شده
   را (فقط برای کاربرِ همین نقش، فقط برای همین درخواست) به «read»
   (چیزی که هر کاربر لاگین‌کرده‌ای دارد) تنزل می‌دهیم. این کپبیلیتیِ
   خودِ نقش را در دیتابیس تغییر نمی‌دهد — فقط رویِ کپیِ در-حافظه‌ی
   $menu/$submenu همین یک بارگذاریِ صفحه اثر می‌گذارد. */
add_action( 'admin_menu', function () {
    if ( ! al_is_active() ) return;
    $user = wp_get_current_user();
    if ( empty( $user->roles ) || in_array( 'administrator', $user->roles, true ) ) return;
    $role = $user->roles[0];

    $scoped_mo = get_option( 'al_scoped_manage_options', [] );
    if ( empty( $scoped_mo ) ) return;

    global $menu, $submenu;
    foreach ( $scoped_mo as $plugin_file => $allowed_roles ) {
        if ( ! in_array( $role, (array) $allowed_roles, true ) ) continue;

        $hints = al_plugin_menu_hints( $plugin_file );

        foreach ( $menu as $key => $item ) {
            if ( ( $item[1] ?? '' ) === 'manage_options' && al_slug_matches_hints( $item[2] ?? '', $hints ) ) {
                $menu[ $key ][1] = 'read';
            }
        }
        foreach ( $submenu as $parent => $subs ) {
            foreach ( $subs as $skey => $sub ) {
                if ( ( $sub[1] ?? '' ) === 'manage_options' && al_slug_matches_hints( $sub[2] ?? '', $hints ) ) {
                    $submenu[ $parent ][ $skey ][1] = 'read';
                }
            }
        }
    }
}, PHP_INT_MAX );

/* ─── شناساییِ خودکارِ کپبیلیتیِ لازم برای دیدنِ منوی هر افزونه ───
   وردپرس اکشن admin_menu را قبل از فیلترکردنِ منو بر اساس کاربر
   جاری صدا می‌زند؛ یعنی global $menu/$submenu در این لحظه هنوز کامل
   است و کپبیلیتیِ واقعیِ هر آیتم ($item[1]) در دسترس است — نه یک
   حدس. این نگاشت را در یک آپشن ذخیره می‌کنیم تا هر وقت مدیر سایت به
   نقشی برای یک افزونه‌ی خاص «اجازه» داد، همان کپبیلیتیِ واقعی (به‌جای
   فقط پنهان‌نکردنِ منو) مستقیماً به آن نقش داده شود. */
add_action( 'admin_menu', function () {
    global $menu, $submenu;
    $map = [];

    foreach ( get_option( 'active_plugins', [] ) as $pf ) {
        if ( $pf === plugin_basename( __FILE__ ) ) continue;
        $hints = al_plugin_menu_hints( $pf );
        $caps  = [];

        foreach ( (array) $menu as $item ) {
            if ( al_slug_matches_hints( $item[2] ?? '', $hints ) ) $caps[] = $item[1] ?? '';
        }
        foreach ( (array) $submenu as $parent => $subs ) {
            $parent_matches = al_slug_matches_hints( (string) $parent, $hints );
            foreach ( $subs as $sub ) {
                if ( $parent_matches || al_slug_matches_hints( $sub[2] ?? '', $hints ) ) $caps[] = $sub[1] ?? '';
            }
        }

        $caps = array_values( array_unique( array_filter( $caps ) ) );
        if ( $caps ) $map[ $pf ] = $caps;
    }

    if ( $map && $map !== get_option( 'al_menu_caps', [] ) ) {
        update_option( 'al_menu_caps', $map );
    }
}, PHP_INT_MAX - 1 );

/* کپبیلیتی‌های حساس که هرگز خودکار به نقشی داده نمی‌شود — این‌ها
   عملاً معادل مدیر کل هستند (نصب افزونه، حذف کاربر، تغییر تنظیمات
   کلی سایت و...) و باید همیشه با تصمیم آگاهانه‌ی مدیر سایت داده
   شوند، نه با تیک‌زدنِ ساده‌ی یک افزونه در لیست دسترسی‌ها */
function al_dangerous_caps() {
    $caps = [ 'manage_options' ];
    foreach ( al_restriction_groups() as $g ) { $caps = array_merge( $caps, $g['caps'] ); }
    return array_unique( $caps );
}

/* اعطای خودکارِ کپبیلیتیِ لازم برای دیدنِ منوی یک افزونه، به یک نقش
   (کپبیلیتی‌های حساس هرگز اعطا نمی‌شوند — حتی اگر تنها راهِ نمایشِ
   آن منو باشند؛ در آن صورت آن افزونه فقط برای مدیر کل قابل مشاهده
   می‌ماند) */
function al_grant_plugin_caps_to_role( $plugin_file, $role_slug ) {
    if ( $role_slug === 'administrator' ) return;
    $role = get_role( $role_slug );
    if ( ! $role ) return;

    $caps = get_option( 'al_menu_caps', [] )[ $plugin_file ] ?? [];
    $safe = array_diff( $caps, al_dangerous_caps() );
    foreach ( $safe as $cap ) { $role->add_cap( $cap ); }
}

/* ─── وضعیتِ «قفل‌بودن» یک افزونه — برای نمایش در پنل تنظیمات ─────
   اگر تنها کپبیلیتیِ لازم برای دیدنِ منوی این افزونه، حساس باشد
   (مثل manage_options)، هیچ تیک‌زدنی در تب «دسترسی افزونه‌ها» کمکی
   نمی‌کند — این افزونه واقعاً فقط برای مدیر کل قابل‌واگذاری است.
   خروجی: null یعنی قابل‌واگذاری (یا هنوز شناسایی نشده)، رشته یعنی
   نام کپبیلیتیِ قفل‌کننده. */
function al_plugin_lock_reason( $plugin_file ) {
    $known = get_option( 'al_menu_caps', [] );
    if ( ! array_key_exists( $plugin_file, $known ) ) return null; // هنوز شناسایی نشده
    $caps = $known[ $plugin_file ];
    if ( empty( $caps ) ) return null;
    $safe = array_diff( $caps, al_dangerous_caps() );
    return empty( $safe ) ? implode( ', ', array_unique( $caps ) ) : null;
}

/* ═══════════════════════════════════════════════════════════════
   دسترسیِ محدود به manage_options — فقط برای همین یک افزونه، نه کل
   سایت. وقتی تنها راهِ دیدنِ یک افزونه، manage_options باشد (بسیار
   رایج در افزونه‌های ساده)، دادنِ این کپبیلیتی به‌صورت سراسری یعنی
   آن نقش هم‌زمان به کل «تنظیمات» وردپرس و هر افزونه‌ی دیگری که همین
   قفل را دارد هم دسترسی پیدا می‌کند. به‌جایش، manage_options را فقط
   در لحظه‌ای که کاربر دقیقاً روی صفحه‌ی همان افزونه است «قرض»
   می‌دهیم — با فیلتر user_has_cap که هر بار وردپرس این کپبیلیتی را
   چک می‌کند صدا زده می‌شود؛ در هر صفحه‌ی دیگری (حتی صفحه‌ی افزونه‌ی
   قفل‌شده‌ی دیگر) دوباره غیرفعال است. */
function al_current_admin_page_slugs() {
    global $pagenow;
    $page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
    return array_filter( [ $page, (string) $pagenow ] );
}

function al_current_admin_page_plugin() {
    if ( ! is_admin() ) return null;
    $candidates = al_current_admin_page_slugs();
    if ( empty( $candidates ) ) return null;

    foreach ( array_keys( get_option( 'al_menu_caps', [] ) ) as $pf ) {
        $hints = al_plugin_menu_hints( $pf );
        foreach ( $candidates as $slug ) {
            if ( al_slug_matches_hints( $slug, $hints ) ) return $pf;
        }
    }
    return null;
}

add_filter( 'user_has_cap', function ( $allcaps, $caps, $args, $user ) {
    if ( ! empty( $allcaps['manage_options'] ) || ! in_array( 'manage_options', $caps, true ) || ! al_is_active() ) {
        return $allcaps; // مدیر کل است، کپبیلیتی دیگری بررسی می‌شود، یا افزونه موقتاً غیرفعال شده
    }

    $target = al_current_admin_page_plugin();
    if ( ! $target ) return $allcaps;

    $scoped = get_option( 'al_scoped_manage_options', [] )[ $target ] ?? [];
    if ( array_intersect( (array) $user->roles, $scoped ) ) {
        $allcaps['manage_options'] = true;
    }
    return $allcaps;
}, 10, 4 );

/* ─── ذخیره دسترسی افزونه‌ها ───────────────────────── */
add_action( 'admin_post_al_save_plugin_access', function () {
    if ( ! al_is_super_admin_user() ) wp_die( 'دسترسی غیرمجاز' );
    check_admin_referer( 'al_plugin_access' );

    $access     = [];
    $categories = get_option( 'al_plugin_category', [] );
    $scoped_mo  = get_option( 'al_scoped_manage_options', [] );
    foreach ( get_option( 'active_plugins', [] ) as $pf ) {
        $key           = 'p_' . md5( $pf );
        $allowed_roles = isset( $_POST[ $key ] )
            ? array_map( 'sanitize_key', (array) $_POST[ $key ] )
            : [];
        $access[ $pf ] = $allowed_roles;

        // به هر نقشی که اجازه داده شده، کپبیلیتیِ واقعیِ لازم برای دیدنِ
        // منوی همین افزونه هم داده شود — نه فقط عدم‌حذفِ منو
        foreach ( $allowed_roles as $rslug ) { al_grant_plugin_caps_to_role( $pf, $rslug ); }

        // اگر تنها راهِ دیدنِ این افزونه manage_options است، به‌جای اعطای
        // سراسری، همان تیک‌های همین چک‌باکس را به‌عنوان «دسترسیِ محدود
        // فقط به همین افزونه» ثبت می‌کنیم — نه به کل تنظیمات سایت
        if ( al_plugin_lock_reason( $pf ) ) {
            $scoped_mo[ $pf ] = array_values( array_diff( $allowed_roles, [ 'administrator' ] ) );
        }

        // اگر از تب «محورهای دسترسی» ذخیره شده، دسته‌ی دستیِ انتخاب‌شده هم ثبت شود
        $cat_key = 'c_' . md5( $pf );
        if ( isset( $_POST[ $cat_key ] ) ) {
            $cat = sanitize_key( $_POST[ $cat_key ] );
            if ( in_array( $cat, [ 'woocommerce', 'content', 'tools' ], true ) ) $categories[ $pf ] = $cat;
        }
    }
    update_option( 'al_plugin_access', $access );
    update_option( 'al_plugin_category', $categories );
    update_option( 'al_scoped_manage_options', $scoped_mo );

    $back_tab = sanitize_key( $_POST['redirect_tab'] ?? 'plugins' );
    $back_tab = in_array( $back_tab, [ 'plugins', 'scopes' ], true ) ? $back_tab : 'plugins';
    wp_redirect( admin_url( 'admin.php?page=readylock&tab=' . $back_tab . '&saved=1' ) );
    exit;
} );

/* ─── ذخیره تغییر نقش کاربر ────────────────────────── */
add_action( 'admin_post_al_change_role', function () {
    if ( ! al_is_super_admin_user() ) wp_die( 'دسترسی غیرمجاز' );
    check_admin_referer( 'al_change_role' );

    $user_id  = intval( $_POST['user_id'] ?? 0 );
    $new_role = sanitize_key( $_POST['new_role'] ?? '' );
    if ( $user_id && array_key_exists( $new_role, al_roles() ) ) {
        $u = get_userdata( $user_id );
        if ( $u ) { $u->set_role( $new_role ); }
    }
    wp_redirect( admin_url( 'admin.php?page=readylock&tab=users&updated=1' ) );
    exit;
} );

/* ═══════════════════════════════════════════════════════════════
   دسترسی کامل با محدودیت (Restricted Full Access)
   یک کاربر می‌تواند نقشش «مدیر کل» بماند ولی کارهای خطرناک خاصی
   (نصب افزونه، ویرایش فایل، حذف کاربر و...) از او سلب شود —
   بدون تغییر نقش، فقط با یک فلگ اختیاری روی خودِ کاربر.
   ═══════════════════════════════════════════════════════════════ */

/* گروه‌بندی قابلیت‌های خطرناک وردپرس با برچسب فارسی */
function al_restriction_groups() {
    return [
        'plg_install'  => [ 'label' => 'نصب، حذف و ویرایش کد افزونه‌ها',                'icon' => '🔌', 'caps' => [ 'install_plugins', 'delete_plugins', 'edit_plugins' ] ],
        'plg_toggle'   => [ 'label' => 'فعال یا غیرفعال کردن افزونه‌ها',                 'icon' => '🔄', 'caps' => [ 'activate_plugins' ] ],
        'thm_install'  => [ 'label' => 'نصب، حذف و ویرایش کد قالب‌ها',                   'icon' => '🎨', 'caps' => [ 'install_themes', 'delete_themes', 'edit_themes' ] ],
        'thm_switch'   => [ 'label' => 'تغییر قالب فعال سایت',                           'icon' => '🖼️', 'caps' => [ 'switch_themes' ] ],
        'core_update'  => [ 'label' => 'به‌روزرسانی هسته/افزونه/قالب و ویرایش فایل‌ها',  'icon' => '⚙️', 'caps' => [ 'update_core', 'update_plugins', 'update_themes', 'edit_files' ] ],
        'users_manage' => [ 'label' => 'افزودن، حذف یا تغییر نقش سایر کاربران',          'icon' => '👥', 'caps' => [ 'create_users', 'delete_users', 'remove_users', 'promote_users' ] ],
        'data_io'      => [ 'label' => 'درون‌ریزی و برون‌ریزی اطلاعات سایت',              'icon' => '📦', 'caps' => [ 'import', 'export' ] ],
        'unsafe_code'  => [ 'label' => 'درج کد HTML/جاوااسکریپت نامحدود در نوشته‌ها',     'icon' => '🧨', 'caps' => [ 'unfiltered_html' ] ],
    ];
}

/* ═══════════════════════════════════════════════════════════════
   محورهای دسترسی — به‌جای تیک‌زدن تک‌تک افزونه‌ها، دسترسی حول ۳
   محور معنادار تعریف می‌شود: ووکامرس، محتوا (نوشته/بلاگ)، ابزارها.
   هر آیتم به کپبیلیتی واقعیِ وردپرس/ووکامرس وصل است — با یک کلیک
   دقیقاً همان کپبیلیتی‌ها به نقش داده یا از آن گرفته می‌شود.
   ═══════════════════════════════════════════════════════════════ */
function al_access_scopes() {
    return [
        'woocommerce' => [
            'label' => 'ووکامرس', 'icon' => '🛒',
            'items' => [
                'products' => [
                    'label' => 'محصولات و دسته‌بندی محصولات', 'icon' => '📦',
                    'caps'  => [ 'edit_products', 'edit_others_products', 'edit_private_products', 'edit_published_products',
                                 'publish_products', 'delete_products', 'delete_others_products', 'delete_private_products',
                                 'delete_published_products', 'read_private_products',
                                 'manage_product_terms', 'edit_product_terms', 'delete_product_terms', 'assign_product_terms' ],
                ],
                'reports' => [
                    'label' => 'گزارش‌های مالی', 'icon' => '📊',
                    'caps'  => [ 'view_woocommerce_reports' ],
                ],
                'gateways' => [
                    'label' => 'درگاه‌های پرداخت و تنظیمات ووکامرس', 'icon' => '💳',
                    'caps'  => [ 'manage_woocommerce' ],
                    'note'  => 'وردپرس/ووکامرس کپبیلیتیِ جداگانه‌ای فقط برای «درگاه‌ها» ندارد — این گزینه کل تنظیمات ووکامرس را هم باز می‌کند.',
                ],
            ],
        ],
        'content' => [
            'label' => 'نوشته‌ها و بلاگ', 'icon' => '📝',
            'items' => [
                'posts' => [
                    'label' => 'مدیریت نوشته‌ها و دسته‌بندی‌های بلاگ', 'icon' => '📰',
                    'caps'  => [ 'edit_posts', 'edit_others_posts', 'edit_published_posts', 'publish_posts',
                                 'delete_posts', 'delete_others_posts', 'delete_published_posts',
                                 'manage_categories', 'upload_files' ],
                ],
            ],
        ],
        'tools' => [
            'label' => 'ابزارها', 'icon' => '🧰',
            'items' => [
                'theme' => [
                    'label' => 'قالب سایت', 'icon' => '🖼️',
                    'caps'  => [ 'switch_themes', 'edit_theme_options' ],
                ],
                'code' => [
                    'label' => 'ویرایش کد افزونه/قالب', 'icon' => '🧨',
                    'caps'  => [ 'edit_themes', 'edit_plugins', 'edit_files' ],
                    'dangerous' => true,
                    'note'  => 'هشدار: این دسترسی معادل کنترل کامل سرور است — هرکسی که این را داشته باشد می‌تواند با ویرایش کد، هر کاری با کل سایت شما بکند.',
                ],
            ],
        ],
    ];
}

function al_role_has_scope_item( $role_slug, array $caps ) {
    $role = get_role( $role_slug );
    if ( ! $role || empty( $caps ) ) return false;
    foreach ( $caps as $cap ) {
        if ( empty( $role->capabilities[ $cap ] ) ) return false;
    }
    return true;
}

/* ─── دسته‌بندیِ افزونه‌های نصب‌شده در یکی از ۳ محور ──────
   فرم‌ساز، المنتور، چت‌بات، دوره و... کپبیلیتیِ ثابت وردپرسی ندارند
   (هر افزونه هرچی خودش بخواد ثبت می‌کند) — پس اینجا فقط بر اساس نام
   افزونه حدس می‌زنیم زیر کدام محور قرار بگیرد؛ خودِ مدیر سایت هم
   می‌تواند از یک دراپ‌داون در تب «محورهای دسترسی» این حدس را عوض کند.
   دسترسیِ واقعیِ نقش به افزونه هنوز از همان «al_plugin_access» (و
   کپبیلیتیِ خودکارِ al_menu_caps) می‌آید — این فقط برای «کجا نمایش
   داده شود» است، یک منبع دوم برای خودِ دسترسی نمی‌سازد. */
function al_guess_plugin_category( $plugin_file, $plugin_name ) {
    $hay = mb_strtolower( $plugin_file . ' ' . $plugin_name );

    $woo = [ 'woocommerce', 'wc-', 'shop', 'cart', 'checkout', 'learndash', 'tutor', 'lms', 'course',
              'membership', 'customer', 'torob', 'basalam', 'emalls', 'digikala', 'zarinpal', 'zibal',
              'idpay', 'nextpay', 'payping', 'mellat', 'parsian', 'sepehr', 'saman' ];
    $content = [ 'form', 'contact-form', 'wpforms', 'gravityforms', 'ninja-forms', 'forminator', 'formidable', 'blog' ];
    $tools = [ 'elementor', 'builder', 'divi', 'oxygen', 'beaver', 'chatbot', 'chat', 'tawk', 'crisp',
                'whatsapp', 'setting', 'seo', 'yoast', 'rank-math', 'redirection', 'cache', 'rocket',
                'backup', 'updraft', 'security', 'wordfence', 'ithemes', 'mailchimp', 'newsletter' ];

    foreach ( $woo as $k )     { if ( mb_strpos( $hay, $k ) !== false ) return 'woocommerce'; }
    foreach ( $content as $k ) { if ( mb_strpos( $hay, $k ) !== false ) return 'content'; }
    foreach ( $tools as $k )   { if ( mb_strpos( $hay, $k ) !== false ) return 'tools'; }
    return 'tools';
}

function al_plugin_category( $plugin_file, $plugin_name ) {
    $overrides = get_option( 'al_plugin_category', [] );
    $cat       = $overrides[ $plugin_file ] ?? al_guess_plugin_category( $plugin_file, $plugin_name );
    return in_array( $cat, [ 'woocommerce', 'content', 'tools' ], true ) ? $cat : 'tools';
}

/* ─── پیش‌نیازِ فعال‌بودنِ یک افزونه‌ی دیگر ──────────────
   خیلی از افزونه‌ها (افزونه‌های ووکامرس، افزونک‌های المنتور و...)
   بدون فعال‌بودنِ افزونه‌ی پایه اصلاً کار نمی‌کنند — اگر مدیر سایت
   برای چنین افزونه‌ای دسترسی تعریف کند ولی افزونه‌ی پایه غیرفعال
   باشد، هیچ اتفاقی نمی‌افتد و ممکن است فکر کند readylock خراب است.
   این تابع همان لحظه هشدار می‌دهد که مشکل از کجاست. */
function al_is_plugin_file_active( $needle ) {
    foreach ( get_option( 'active_plugins', [] ) as $pf ) {
        if ( stripos( $pf, $needle ) !== false ) return true;
    }
    return false;
}

/* جفت‌های شناخته‌شده‌ی «افزونک به این افزونه‌ی پایه نیاز دارد» —
   الگوی خیلی رایجی در وردپرسه (افزونه‌ی اصلی رایگان + افزونک‌های
   پولی/جانبی). هر ردیف: کلیدواژه‌ای که در نام/فایل افزونک هست، فایل
   افزونه‌ی پایه که باید فعال باشد، و برچسب فارسی برای نمایش. */
function al_known_plugin_prereqs() {
    return [
        [ 'keyword' => 'elementor',       'base_file' => 'elementor/elementor.php',                    'base_label' => 'المنتور' ],
        [ 'keyword' => 'contact-form-7',  'base_file' => 'contact-form-7/wp-contact-form-7.php',        'base_label' => 'Contact Form 7' ],
        [ 'keyword' => 'wpcf7',           'base_file' => 'contact-form-7/wp-contact-form-7.php',        'base_label' => 'Contact Form 7' ],
        [ 'keyword' => 'wpml',            'base_file' => 'sitepress-multilingual-cms/sitepress.php',    'base_label' => 'WPML' ],
        [ 'keyword' => 'sitepress',       'base_file' => 'sitepress-multilingual-cms/sitepress.php',    'base_label' => 'WPML' ],
        [ 'keyword' => 'yoast',           'base_file' => 'wordpress-seo/wp-seo.php',                    'base_label' => 'Yoast SEO' ],
        [ 'keyword' => 'wordpress-seo',   'base_file' => 'wordpress-seo/wp-seo.php',                    'base_label' => 'Yoast SEO' ],
        [ 'keyword' => 'rank-math',       'base_file' => 'seo-by-rank-math/rank-math.php',              'base_label' => 'Rank Math' ],
        [ 'keyword' => 'buddypress',      'base_file' => 'buddypress/bp-loader.php',                    'base_label' => 'BuddyPress' ],
        [ 'keyword' => 'learndash',       'base_file' => 'sfwd-lms/sfwd_lms.php',                       'base_label' => 'LearnDash' ],
        [ 'keyword' => 'tutor',           'base_file' => 'tutor/tutor.php',                             'base_label' => 'Tutor LMS' ],
        [ 'keyword' => 'gravityforms',    'base_file' => 'gravityforms/gravityforms.php',               'base_label' => 'Gravity Forms' ],
        [ 'keyword' => 'wpforms',         'base_file' => 'wpforms-lite/wpforms.php',                    'base_label' => 'WPForms' ],
        [ 'keyword' => 'acf-',            'base_file' => 'advanced-custom-fields/acf.php',              'base_label' => 'ACF' ],
    ];
}

function al_plugin_prereq_warning( $plugin_file, $plugin_name ) {
    $hay = mb_strtolower( $plugin_file . ' ' . $plugin_name );

    // ووکامرس یک قانون جداست چون بر اساس دسته‌بندیِ خودکار تشخیص داده
    // می‌شود (اسمِ افزونه لزوماً کلمه‌ی «woocommerce» را ندارد — مثل ترب/باسلام)
    $is_woocommerce_itself = stripos( $plugin_file, 'woocommerce/woocommerce.php' ) !== false;
    if ( ! $is_woocommerce_itself && al_plugin_category( $plugin_file, $plugin_name ) === 'woocommerce'
         && ! al_is_plugin_file_active( 'woocommerce/woocommerce.php' ) ) {
        return 'ووکامرس';
    }

    // بقیه بر اساس نام خودِ افزونک تشخیص داده می‌شوند
    foreach ( al_known_plugin_prereqs() as $rule ) {
        if ( stripos( $plugin_file, $rule['base_file'] ) !== false ) continue; // خودِ افزونه‌ی پایه است، نه افزونک
        if ( strpos( $hay, $rule['keyword'] ) === false ) continue;
        if ( ! al_is_plugin_file_active( $rule['base_file'] ) ) return $rule['base_label'];
    }

    return null;
}

/* ─── افزونه‌های آپدیتر/لایسنسِ مارکت‌پلیس‌های ایرانی ─────
   این‌ها بر خلافِ ووکامرس/المنتور، یک وابستگیِ عملکردیِ سخت نیستند —
   افزونه‌ی خریداری‌شده بدون آپدیتر هم کار می‌کند، فقط آپدیت خودکار و
   اعتبارسنجیِ لایسنسش را از دست می‌دهد. چون اسم این افزونه‌ها می‌تونه
   هرچی باشه، به‌جای نام فایل، از متادیتای Author/Author URI افزونه
   تشخیص می‌دهیم که از کدوم مارکت‌پلیس خریداری شده. */
function al_known_marketplace_updaters() {
    return [
        [ 'keyword' => 'zhaket',    'base_file' => 'zhaket-updater/zhaket-updater.php', 'base_label' => 'Zhaket Updater (ژاکت)' ],
        [ 'keyword' => 'rtl-theme', 'base_file' => 'RTL-CareUnit/RTL-CareUnit.php',      'base_label' => 'افزونه مدیریت هوشمند راست‌چین (RTL-CareUnit)' ],
    ];
}

function al_plugin_license_hint( $plugin_file ) {
    static $meta_cache = [];

    foreach ( al_known_marketplace_updaters() as $rule ) {
        if ( stripos( $plugin_file, $rule['base_file'] ) !== false ) continue; // خودِ افزونه‌ی آپدیتر است

        if ( ! array_key_exists( $plugin_file, $meta_cache ) ) {
            $meta_cache[ $plugin_file ] = get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin_file, false, false );
        }
        $meta = $meta_cache[ $plugin_file ];
        $hay  = mb_strtolower( ( $meta['Author'] ?? '' ) . ' ' . ( $meta['AuthorURI'] ?? '' ) . ' ' . ( $meta['PluginURI'] ?? '' ) );
        if ( strpos( $hay, $rule['keyword'] ) === false ) continue;

        if ( ! al_is_plugin_file_active( $rule['base_file'] ) ) return $rule['base_label'];
    }

    return null;
}

/* ذخیره‌ی یکجای همه‌ی محورهای دسترسی — ورودی: scope[group][item][] = role_slug
   برای هر ترکیبِ گروه/آیتم/نقش: تیک‌خورده = کپبیلیتی‌ها اعطا شود،
   تیک‌نخورده = کپبیلیتی‌ها پس گرفته شود (مدیر کل همیشه مستثناست) */
add_action( 'admin_post_al_save_scope_access', function () {
    if ( ! al_is_super_admin_user() ) wp_die( 'دسترسی غیرمجاز' );
    check_admin_referer( 'al_scope_access' );

    $posted = (array) ( $_POST['scope'] ?? [] );
    $roles  = array_keys( al_roles() );

    foreach ( al_access_scopes() as $gkey => $group ) {
        foreach ( $group['items'] as $ikey => $item ) {
            $checked_roles = array_map( 'sanitize_key', (array) ( $posted[ $gkey ][ $ikey ] ?? [] ) );
            foreach ( $roles as $rslug ) {
                if ( $rslug === 'administrator' ) continue;
                $role = get_role( $rslug );
                if ( ! $role ) continue;
                $grant = in_array( $rslug, $checked_roles, true );
                foreach ( $item['caps'] as $cap ) {
                    if ( $grant ) { $role->add_cap( $cap ); }
                    else          { $role->remove_cap( $cap ); }
                }
            }
        }
    }

    wp_redirect( admin_url( 'admin.php?page=readylock&tab=scopes&scope_updated=1' ) );
    exit;
} );

/** گروه‌های محدودشده‌ی یک کاربر (برای نمایش در پنل) */
function al_user_restricted_groups( $user_id ) {
    return (array) get_user_meta( $user_id, 'al_restricted_groups', true );
}

/**
 * اعمال محدودیت روی یک کاربر — نقش او دست‌نخورده می‌ماند، فقط
 * قابلیت‌های گروه‌های انتخاب‌شده مستقیماً از خودِ کاربر سلب می‌شود
 * (با add_cap($cap, false) که در وردپرس به‌صورت رسمی قابلیت نقش را
 * override می‌کند، حتی برای مدیر کل).
 */
function al_apply_user_restrictions( $user_id, array $denied_groups ) {
    $user = get_userdata( $user_id );
    if ( ! $user ) return;

    $groups        = al_restriction_groups();
    $denied_groups = array_values( array_intersect( $denied_groups, array_keys( $groups ) ) );

    foreach ( $groups as $gslug => $g ) {
        $deny = in_array( $gslug, $denied_groups, true );
        foreach ( $g['caps'] as $cap ) {
            if ( $deny ) { $user->add_cap( $cap, false ); }
            else         { $user->remove_cap( $cap ); }
        }
    }

    if ( $denied_groups ) update_user_meta( $user_id, 'al_restricted_groups', $denied_groups );
    else                  delete_user_meta( $user_id, 'al_restricted_groups' );
}

/* ─── ذخیره محدودیت دسترسی کامل ────────────────────── */
add_action( 'admin_post_al_save_restrictions', function () {
    if ( ! al_is_super_admin_user() ) wp_die( 'دسترسی غیرمجاز' );
    check_admin_referer( 'al_save_restrictions' );

    $user_id = intval( $_POST['user_id'] ?? 0 );
    if ( ! $user_id || $user_id === get_current_user_id() || ! get_userdata( $user_id ) ) {
        wp_redirect( admin_url( 'admin.php?page=readylock&tab=users&restrict_err=1' ) );
        exit;
    }

    $selected = array_map( 'sanitize_key', (array) ( $_POST['groups'] ?? [] ) );
    al_apply_user_restrictions( $user_id, $selected );

    wp_redirect( admin_url( 'admin.php?page=readylock&tab=users&restricted=1' ) );
    exit;
} );

/* ─── بنر توضیح محدودیت برای خودِ کاربر محدودشده ───── */
add_action( 'admin_notices', function () {
    $groups = al_user_restricted_groups( get_current_user_id() );
    if ( empty( $groups ) ) return;

    $defs   = al_restriction_groups();
    $labels = [];
    foreach ( $groups as $g ) {
        if ( isset( $defs[ $g ] ) ) $labels[] = $defs[ $g ]['icon'] . ' ' . $defs[ $g ]['label'];
    }
    if ( empty( $labels ) ) return;

    echo '<div class="notice notice-warning" style="border-right-color:#ef4444;padding:12px 16px">'
        . '<p style="margin:0 0 6px;font-weight:700">🔒 دسترسی شما در این سایت محدود شده است</p>'
        . '<p style="margin:0 0 4px">مدیر سایت کارهای زیر را برای حساب شما غیرفعال کرده — به همین دلیل ممکن است برخی منوها یا دکمه‌ها را نبینید:</p>'
        . '<p style="margin:0 0 8px">' . esc_html( implode( '، ', $labels ) ) . '</p>'
        . '<p style="margin:0;font-size:12.5px;color:#6b7280">اگر فکر می‌کنید اشتباهی رخ داده، با مدیر سایت تماس بگیرید.</p>'
        . '</div>';
} );

/* ─── تعریف نقش‌ها ──────────────────────────────────── */
function al_roles() {
    $roles = [
        'administrator' => [
            'label'  => 'مدیر کل',   'icon' => '👑', 'color' => '#00b0a4', 'badge' => 'بالاترین سطح',
            'desc'   => 'به همه‌چیز دسترسی دارد. می‌تواند افزونه نصب کند، کاربر اضافه کند و هر کاری انجام دهد.',
            'can'    => ['نصب و حذف افزونه', 'مدیریت کاربران', 'تغییر تنظیمات سایت', 'انتشار، ویرایش و حذف هر محتوایی', 'دسترسی به تمام بخش‌ها'],
            'cannot' => [],
        ],
        'editor' => [
            'label'  => 'ادمین سایت (سردبیر)', 'icon' => '✏️', 'color' => '#2563eb', 'badge' => 'مدیر محتوا',
            'desc'   => 'می‌تواند تمام محتوای سایت را مدیریت کند اما به تنظیمات اصلی و افزونه‌ها دسترسی ندارد.',
            'can'    => ['انتشار و ویرایش همه مطالب', 'مدیریت دیدگاه‌ها', 'آپلود تصویر و فایل', 'ایجاد و ویرایش صفحات', 'ویرایش نوشته دیگران'],
            'cannot' => ['نصب افزونه یا قالب', 'تغییر تنظیمات سایت', 'مدیریت کاربران'],
        ],
        'author' => [
            'label'  => 'نویسنده', 'icon' => '📝', 'color' => '#059669', 'badge' => 'تولید محتوا',
            'desc'   => 'می‌تواند فقط مطالب خودش را بنویسد و منتشر کند. به محتوای دیگران دسترسی ندارد.',
            'can'    => ['نوشتن و انتشار مطالب خودش', 'آپلود تصویر', 'ویرایش نوشته‌های خودش'],
            'cannot' => ['ویرایش مطالب دیگران', 'مدیریت دیدگاه‌ها', 'ایجاد صفحه', 'دسترسی به تنظیمات'],
        ],
        'contributor' => [
            'label'  => 'همکار', 'icon' => '🤝', 'color' => '#d97706', 'badge' => 'پیشنهاد محتوا',
            'desc'   => 'می‌تواند مطلب بنویسد اما نمی‌تواند آن را منتشر کند. مطالب باید توسط مدیر تایید شوند.',
            'can'    => ['نوشتن مطلب جدید', 'ویرایش مطالب خودش قبل از انتشار'],
            'cannot' => ['انتشار مستقیم مطلب', 'آپلود تصویر', 'ویرایش بعد از انتشار'],
        ],
        'subscriber' => [
            'label'  => 'عضو عادی', 'icon' => '👤', 'color' => '#64748b', 'badge' => 'کمترین دسترسی',
            'desc'   => 'فقط می‌تواند وارد سایت شود و پروفایل خودش را ببیند. هیچ دسترسی به پنل مدیریت ندارد.',
            'can'    => ['ورود به سایت', 'مشاهده و ویرایش پروفایل شخصی'],
            'cannot' => ['نوشتن مطلب', 'دسترسی به پنل مدیریت', 'هر کار دیگری'],
        ],
    ];

    /* نقش‌های سفارشی که مدیر ساخته است */
    foreach ( get_option( 'al_custom_roles', [] ) as $cslug => $cr ) {
        $roles[ $cslug ] = array_merge( [
            'label'  => $cslug, 'icon' => '👤', 'color' => '#0ea5e9', 'badge' => 'نقش سفارشی',
            'desc'   => '', 'can' => [], 'cannot' => [],
        ], (array) $cr, [ 'custom' => true ] );
    }

    /* نقش‌های واقعیِ وردپرس که نه بالا هاردکد شده‌اند و نه توسط خودِ این افزونه ساخته
       شده‌اند — مثل customer/shop_manager از ووکامرس یا نقش‌های افزونه‌های دیگر —
       تا افزونه از وجودشان بی‌اطلاع نماند و در فهرست/فیلتر/تغییرِ نقش قابل انتخاب باشند */
    $known_defaults = [
        'customer' => [
            'label'  => 'مشتری', 'icon' => '🛍️', 'color' => '#0891b2', 'badge' => 'نقش پیش‌فرض ووکامرس',
            'desc'   => 'نقشی که ووکامرس خودکار به هر کاربری که در فروشگاه ثبت‌نام یا خرید می‌کند می‌دهد. هیچ دسترسی‌ای به پیشخوان مدیریت ندارد.',
            'can'    => ['ثبت سفارش و پرداخت', 'مشاهده تاریخچه سفارش‌های خودش', 'مدیریت آدرس‌ها و پروفایل حساب کاربری در فروشگاه'],
            'cannot' => ['ورود به پیشخوان مدیریت وردپرس', 'دیدن سفارش یا اطلاعات سایر مشتریان', 'مدیریت محصولات یا تنظیمات فروشگاه'],
        ],
        'shop_manager' => [
            'label'  => 'مدیر فروشگاه', 'icon' => '🏪', 'color' => '#c026d3', 'badge' => 'نقش پیش‌فرض ووکامرس',
            'desc'   => 'نقشی که خودِ ووکامرس می‌سازد و کامل‌ترین دسترسی به بخش فروشگاه را دارد — بدون دسترسی به تنظیمات کلی وردپرس، افزونه‌ها یا کاربران.',
            'can'    => ['مدیریت کامل سفارش‌ها و پرداخت‌ها', 'افزودن، ویرایش و حذف محصولات و دسته‌ها', 'تنظیمات ووکامرس (ارسال، مالیات، درگاه پرداخت)', 'مدیریت تخفیف‌ها و گزارش‌های فروش'],
            'cannot' => ['نصب یا حذف افزونه/قالب', 'تغییر تنظیمات عمومی سایت', 'افزودن یا حذف کاربران دیگر', 'ویرایش نوشته‌ها یا صفحات غیرمرتبط با فروشگاه'],
        ],
    ];
    foreach ( wp_roles()->roles as $rslug => $rdata ) {
        if ( isset( $roles[ $rslug ] ) ) continue;
        $roles[ $rslug ] = array_merge( [
            'label' => $rdata['name'] ?? $rslug, 'icon' => '🔧', 'color' => '#94a3b8',
            'badge' => 'نقش یکی دیگر از افزونه‌های سایت', 'can' => [], 'cannot' => [],
            'desc'  => 'این نقش را افزونه‌ی دیگری در سایت شما ساخته، نه این افزونه — فقط برای اطلاع و مدیریتِ سفارشات/دسترسی نمایش داده می‌شود؛ تغییری در تعریف اصلی آن ایجاد نمی‌شود.',
        ], $known_defaults[ $rslug ] ?? [] );
    }

    return $roles;
}

/* ═══════════════════════════════════════════════════════════════
   اعطای دسترسی کامل ووکامرس به یک نقش (بدون تغییر نقش کاربر)
   ووکامرس منوی سفارشات/محصولات/تنظیمات را فقط برای نقش‌هایی نشان
   می‌دهد که کپبیلیتی‌های خودش (manage_woocommerce, edit_shop_orders,
   edit_products و...) را داشته باشند؛ هیچ نقش پیش‌فرض وردپرس به‌جز
   administrator و shop_manager این کپبیلیتی‌ها را ندارد. اینجا آن‌ها
   را مستقیماً از روی نقش shop_manager (منبع صحیح، مستقل از نسخه‌ی
   ووکامرس) روی نقش هدف کپی/حذف می‌کنیم.
   ═══════════════════════════════════════════════════════════════ */
function al_woocommerce_active() {
    return (bool) get_role( 'shop_manager' );
}

function al_role_has_woo_access( $role_slug ) {
    $role = get_role( $role_slug );
    return $role && ! empty( $role->capabilities['manage_woocommerce'] );
}

/* ─── غیرفعال‌کردن قفلِ پیشخوانِ خودِ ووکامرس — به‌جز برای «مشتری» ───
   ووکامرس به‌صورت پیش‌فرض هر کاربری را که کپبیلیتی edit_posts نداشته
   باشد از کل پیشخوان وردپرس بیرون می‌اندازد و به صفحه‌ی حساب کاربری
   در سایت ریدایرکت می‌کند. این باعث می‌شد نقش‌های سفارشی که خودِ این
   افزونه برایشان دسترسی تعریف کرده، اصلاً وارد پیشخوان نشوند.
   نقش «مشتری» باید دقیقاً همان رفتار پیش‌فرض ووکامرس (بدون دسترسی
   به پیشخوان) را داشته باشد؛ برای همه‌ی نقش‌های دیگر این قفل را
   خاموش می‌کنیم تا وارد پیشخوان شوند و از آن به بعد، دیدنِ هر منو/
   افزونه فقط بر اساس تنظیمات همین افزونه (تب «نقش‌ها» و «دسترسی
   افزونه‌ها») مشخص شود. */
add_filter( 'woocommerce_prevent_admin_access', function ( $prevent ) {
    $user = wp_get_current_user();
    if ( in_array( 'customer', (array) $user->roles, true ) ) {
        return $prevent; // مشتری: همان تصمیم پیش‌فرض ووکامرس (معمولاً true = بدون دسترسی)
    }
    return false; // بقیه‌ی نقش‌ها: قفل ووکامرس نادیده گرفته شود
} );

/* ═══════════════════════════════════════════════════════════════
   دروازه‌ی ورود به پیشخوان — این افزونه، نه هیچ افزونه‌ی دیگری،
   تصمیم می‌گیرد چه نقشی اصلاً اجازه‌ی ورود به wp-admin را دارد.
   پیش‌فرض (قبل از هر تنظیمی): فقط «مدیر کل» و «ادمین سایت».
   مدیر کل همیشه مجاز است تا سایت هرگز کامل قفل نشود.
   روی current_screen قلاب می‌شود، نه admin_init/admin_menu — چون
   فقط زمانِ واقعیِ باز کردنِ یک صفحه‌ی پیشخوان اجرا می‌شود و کاری به
   admin-post.php/admin-ajax.php (که پلاگین‌های دیگر برای فرم‌ها و
   AJAX از آن استفاده می‌کنند) ندارد. */
function al_dashboard_allowed_roles() {
    return get_option( 'al_dashboard_roles', [ 'administrator', 'editor' ] );
}

add_action( 'current_screen', function () {
    if ( ! al_is_active() ) return;
    $user = wp_get_current_user();
    if ( empty( $user->roles ) || in_array( 'administrator', $user->roles, true ) ) return;

    $role = $user->roles[0];
    if ( in_array( $role, (array) al_dashboard_allowed_roles(), true ) ) return;

    $dest = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url();
    wp_safe_redirect( $dest ?: home_url() );
    exit;
} );

/* ─── ذخیره‌ی نقش‌های مجاز به ورود به پیشخوان ────────── */
add_action( 'admin_post_al_save_dashboard_access', function () {
    if ( ! al_is_super_admin_user() ) wp_die( 'دسترسی غیرمجاز' );
    check_admin_referer( 'al_dashboard_access' );

    $selected   = array_map( 'sanitize_key', (array) ( $_POST['dashboard_roles'] ?? [] ) );
    $selected[] = 'administrator'; // همیشه مجاز — برای جلوگیری از قفل‌شدنِ کامل سایت
    update_option( 'al_dashboard_roles', array_values( array_unique( $selected ) ) );

    wp_redirect( admin_url( 'admin.php?page=readylock&tab=roles&dash_saved=1' ) );
    exit;
} );

add_action( 'admin_post_al_toggle_woo_access', function () {
    if ( ! al_is_super_admin_user() ) wp_die( 'دسترسی غیرمجاز' );
    check_admin_referer( 'al_toggle_woo_access' );

    $slug  = sanitize_key( $_POST['slug'] ?? '' );
    $grant = ( $_POST['mode'] ?? '' ) === 'grant';
    $role  = ( $slug && $slug !== 'administrator' ) ? get_role( $slug ) : null;
    $shop  = get_role( 'shop_manager' );

    if ( $role && $shop ) {
        foreach ( $shop->capabilities as $cap => $has ) {
            if ( ! $has ) continue;
            if ( $grant ) { $role->add_cap( $cap ); }
            else          { $role->remove_cap( $cap ); }
        }
    }

    wp_redirect( admin_url( 'admin.php?page=readylock&tab=roles&woo_updated=1' ) );
    exit;
} );

/* ─── بازنشانی یک نقش به حالت پیش‌فرض ───────────────────
   نقش سفارشیِ خودِ readylock → کامل حذف می‌شود (مثل دکمه‌ی حذف).
   نقش هسته‌ای/پیش‌فرض وردپرس → فقط کپبیلیتی‌هایی که readylock بهش
   اضافه کرده (کپبیلیتی‌های ووکامرس) پس گرفته می‌شود و از تمام
   لیست‌های دسترسی افزونه‌ها هم حذف می‌شود؛ خودِ نقش دست‌نخورده می‌ماند. */
add_action( 'admin_post_al_reset_role', function () {
    if ( ! al_is_super_admin_user() ) wp_die( 'دسترسی غیرمجاز' );
    check_admin_referer( 'al_reset_role' );

    $slug = sanitize_key( $_POST['slug'] ?? '' );
    if ( $slug && $slug !== 'administrator' ) {
        $custom = get_option( 'al_custom_roles', [] );
        if ( isset( $custom[ $slug ] ) ) {
            foreach ( get_users( [ 'role' => $slug ] ) as $u ) { $u->set_role( 'subscriber' ); }
            unset( $custom[ $slug ] );
            update_option( 'al_custom_roles', $custom );
            remove_role( $slug );
        } else {
            $role = get_role( $slug );
            $shop = get_role( 'shop_manager' );
            if ( $role && $shop ) {
                foreach ( $shop->capabilities as $cap => $has ) {
                    if ( $has ) $role->remove_cap( $cap );
                }
            }
            if ( $role ) {
                foreach ( al_access_scopes() as $group ) {
                    foreach ( $group['items'] as $item ) {
                        foreach ( $item['caps'] as $cap ) { $role->remove_cap( $cap ); }
                    }
                }
            }
        }

        $access = get_option( 'al_plugin_access', [] );
        foreach ( $access as $pf => $list ) {
            $access[ $pf ] = array_values( array_diff( (array) $list, [ $slug ] ) );
        }
        update_option( 'al_plugin_access', $access );

        $scoped_mo = get_option( 'al_scoped_manage_options', [] );
        foreach ( $scoped_mo as $pf => $list ) {
            $scoped_mo[ $pf ] = array_values( array_diff( (array) $list, [ $slug ] ) );
        }
        update_option( 'al_scoped_manage_options', $scoped_mo );

        // دسترسیِ ورود به پیشخوان هم به پیش‌فرضِ واقعی برگردد
        // (پیش‌فرض: فقط ادمین سایت اجازه دارد، بقیه‌ی نقش‌ها نه)
        $dash = array_diff( al_dashboard_allowed_roles(), [ $slug ] );
        if ( $slug === 'editor' ) $dash[] = 'editor';
        update_option( 'al_dashboard_roles', array_values( array_unique( $dash ) ) );
    }

    wp_redirect( admin_url( 'admin.php?page=readylock&tab=roles&role_reset=1' ) );
    exit;
} );

/* ─── بازگشت کلی افزونه به حالت پیش‌فرض ─────────────────
   همه‌ی نقش‌های سفارشیِ ساخته‌شده با readylock حذف می‌شوند، کپبیلیتی‌های
   ووکامرسِ اعطاشده پس گرفته می‌شود، تنظیمات دسترسی افزونه‌ها پاک
   می‌شود و محدودیت‌های دستیِ روی تک‌تک کاربران برداشته می‌شود —
   نقش‌های خودِ وردپرس/سایر افزونه‌ها دست‌نخورده باقی می‌مانند. */
add_action( 'admin_post_al_reset_all', function () {
    if ( ! al_is_super_admin_user() ) wp_die( 'دسترسی غیرمجاز' );
    check_admin_referer( 'al_reset_all' );

    foreach ( get_option( 'al_custom_roles', [] ) as $slug => $r ) {
        foreach ( get_users( [ 'role' => $slug ] ) as $u ) { $u->set_role( 'subscriber' ); }
        remove_role( $slug );
    }
    delete_option( 'al_custom_roles' );

    $shop = get_role( 'shop_manager' );
    foreach ( wp_roles()->roles as $rslug => $rdata ) {
        if ( in_array( $rslug, [ 'administrator', 'shop_manager' ], true ) ) continue;
        $role = get_role( $rslug );
        if ( ! $role ) continue;
        if ( $shop ) {
            foreach ( $shop->capabilities as $cap => $has ) {
                if ( $has ) $role->remove_cap( $cap );
            }
        }
        foreach ( al_access_scopes() as $group ) {
            foreach ( $group['items'] as $item ) {
                foreach ( $item['caps'] as $cap ) { $role->remove_cap( $cap ); }
            }
        }
    }

    delete_option( 'al_plugin_access' );
    delete_option( 'al_dashboard_roles' ); // پیش‌فرض به «فقط مدیر کل + ادمین سایت» برمی‌گردد
    delete_option( 'al_hidden_menu_items' );
    delete_option( 'al_cleanup_for_admin' );
    delete_option( 'al_plugin_category' );
    delete_option( 'al_scoped_manage_options' );

    global $wpdb;
    $user_ids = $wpdb->get_col( "SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'al_restricted_groups'" );
    foreach ( $user_ids as $uid ) { delete_user_meta( $uid, 'al_restricted_groups' ); }

    wp_redirect( admin_url( 'admin.php?page=readylock&tab=roles&all_reset=1' ) );
    exit;
} );

/* ─── نقشی که از بیرون (دستی یا افزونه‌ی دیگر) از وردپرس حذف شده
   خودکار از تنظیمات readylock هم پاک شود — بدون نیاز به تنظیم مجدد.
   فقط همین‌جا و فقط وقتی صفحه‌ی تنظیمات افزونه باز می‌شود اجرا می‌شود،
   نه در کل سایت. */
function al_prune_stale_roles() {
    $existing = array_keys( wp_roles()->roles );

    $custom  = get_option( 'al_custom_roles', [] );
    $pruned  = array_intersect_key( $custom, array_flip( $existing ) );
    if ( $pruned !== $custom ) update_option( 'al_custom_roles', $pruned );

    $access  = get_option( 'al_plugin_access', [] );
    $changed = false;
    foreach ( $access as $pf => $list ) {
        $filtered = array_values( array_intersect( (array) $list, $existing ) );
        if ( $filtered !== $list ) { $access[ $pf ] = $filtered; $changed = true; }
    }
    if ( $changed ) update_option( 'al_plugin_access', $access );

    $scoped_mo  = get_option( 'al_scoped_manage_options', [] );
    $changed_mo = false;
    foreach ( $scoped_mo as $pf => $list ) {
        $filtered = array_values( array_intersect( (array) $list, $existing ) );
        if ( $filtered !== $list ) { $scoped_mo[ $pf ] = $filtered; $changed_mo = true; }
    }
    if ( $changed_mo ) update_option( 'al_scoped_manage_options', $scoped_mo );
}

/* ═══════════════════════════════════════════════════════════════
   پاکسازیِ منو — خیلی از آیتم‌های منوی پیشخوان اصلاً استفاده نمی‌شوند
   و فقط شلوغی ایجاد می‌کنند. این بخش امکان مخفی‌کردنِ کاملِ آن‌ها را
   می‌دهد، با یک تیک قابل بازگشت (چیزی حذف نمی‌شود، فقط remove_menu_page
   اجرا می‌شود). برای جلوگیری از قفل‌شدنِ کامل سایت، مدیر کل همیشه
   همه‌ی منوها را می‌بیند و منوی خودِ readylock هرگز قابل مخفی‌کردن نیست.
   ═══════════════════════════════════════════════════════════════ */

/* عکسِ لحظه‌ایِ منوی کامل — فقط وقتی مدیر کل صفحه‌ای از پیشخوان را باز
   می‌کند ثبت می‌شود، چون فقط برای او منو کامل و بدون فیلتر است */
add_action( 'admin_menu', function () {
    if ( ! al_is_super_admin_user() ) return;
    global $menu;
    $items = [];
    foreach ( (array) $menu as $item ) {
        $slug = $item[2] ?? '';
        if ( $slug === '' || $slug === 'readylock' || strpos( (string) ( $item[4] ?? '' ), 'wp-menu-separator' ) !== false ) continue;
        $items[ $slug ] = wp_strip_all_tags( $item[0] ?? $slug );
    }
    if ( $items && $items !== get_option( 'al_known_menu_items', [] ) ) {
        update_option( 'al_known_menu_items', $items );
    }
}, PHP_INT_MAX - 3 );

/* اعمالِ پاکسازی — پیش‌فرض برای همه به‌جز مدیر کل، مگر این‌که خودِ
   مدیر کل با تیکِ «برای من هم اعمال شود» صراحتاً بخواهد پیشخوان
   خودش را هم پاکسازی کند (برای شخصی‌سازیِ ظاهر، نه امنیت) — در هر
   حالت، منوی خودِ readylock هرگز برای هیچ‌کس (حتی مدیر کل) مخفی
   نمی‌شود تا کسی از تنظیمات خودش بیرون نیفتد. */
add_action( 'admin_menu', function () {
    if ( ! al_is_active() ) return;
    $applies_to_admin = (bool) get_option( 'al_cleanup_for_admin', false );
    if ( al_is_super_admin_user() && ! $applies_to_admin ) return;

    foreach ( get_option( 'al_hidden_menu_items', [] ) as $slug ) {
        if ( $slug === 'readylock' ) continue; // هرگز مخفی نشود
        remove_menu_page( $slug );
    }
}, PHP_INT_MAX );

add_action( 'admin_post_al_save_hidden_menu', function () {
    if ( ! al_is_super_admin_user() ) wp_die( 'دسترسی غیرمجاز' );
    check_admin_referer( 'al_hidden_menu' );

    update_option( 'al_cleanup_for_admin', ! empty( $_POST['cleanup_for_admin'] ) );

    $hidden = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['hidden_items'] ?? [] ) );
    $hidden = array_values( array_diff( $hidden, [ 'readylock' ] ) ); // هرگز خودِ readylock مخفی نشود

    update_option( 'al_hidden_menu_items', $hidden );
    wp_redirect( admin_url( 'admin.php?page=readylock&tab=cleanup&cleanup_saved=1' ) );
    exit;
} );

/* ─── پیام یک‌باره بعد از فعال‌سازی افزونه ─────────────── */
add_action( 'admin_notices', function () {
    if ( ! get_transient( 'al_show_activated_notice' ) ) return;
    delete_transient( 'al_show_activated_notice' );
    echo '<div class="notice notice-success is-dismissible" style="border-right-color:#00b0a4;padding:12px 16px">'
        . '<p style="margin:0;font-weight:700">🛡️ ردی لاک فعال شد</p>'
        . '<p style="margin:4px 0 0">از این پس دسترسی کاربران به پیشخوان و منوها طبق نقش‌ها و قوانینی که در <a href="' . esc_url( admin_url( 'admin.php?page=readylock&tab=roles' ) ) . '">ماژول مدیریت دسترسی دات‌کالا</a> تعریف می‌کنید کنترل می‌شود.</p>'
        . '</div>';
} );

/* ─── ثبت نقش‌های سفارشی در وردپرس ─────────────────── */
add_action( 'init', function () {
    foreach ( get_option( 'al_custom_roles', [] ) as $slug => $r ) {
        if ( ! get_role( $slug ) ) {
            $clone = get_role( $r['clone'] ?? 'subscriber' ) ?: get_role( 'subscriber' );
            add_role( $slug, $r['label'] ?? $slug, $clone ? $clone->capabilities : [ 'read' => true ] );
        }
    }
} );

/* ─── ساخت نقش جدید ────────────────────────────────── */
add_action( 'admin_post_al_add_role', function () {
    if ( ! al_is_super_admin_user() ) wp_die( 'دسترسی غیرمجاز' );
    check_admin_referer( 'al_add_role' );

    $label = sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) );
    if ( $label === '' ) {
        wp_redirect( admin_url( 'admin.php?page=readylock&tab=roles&role_err=1' ) );
        exit;
    }

    // اسلاگ: از ورودی انگلیسی، در غیر این صورت تولید خودکار (چون اسلاگ فارسی خالی می‌شود)
    $slug = sanitize_key( $_POST['slug'] ?? '' );
    if ( $slug === '' || get_role( $slug ) || array_key_exists( $slug, al_roles() ) ) {
        $slug = 'alr_' . substr( md5( $label . microtime() ), 0, 8 );
    }

    $icon  = sanitize_text_field( wp_unslash( $_POST['icon'] ?? '' ) ) ?: '👤';
    $color = sanitize_hex_color( $_POST['color'] ?? '' ) ?: '#0ea5e9';
    $desc  = sanitize_text_field( wp_unslash( $_POST['desc'] ?? '' ) );
    $clone = sanitize_key( $_POST['clone'] ?? 'subscriber' );
    if ( $clone === 'administrator' || ! get_role( $clone ) ) $clone = 'subscriber';

    // ذخیره نقش سفارشی
    $custom = get_option( 'al_custom_roles', [] );
    $custom[ $slug ] = [
        'label' => $label, 'icon' => $icon, 'color' => $color, 'badge' => 'نقش سفارشی',
        'desc'  => $desc, 'clone' => $clone, 'can' => [], 'cannot' => [],
    ];
    update_option( 'al_custom_roles', $custom );

    // ساخت نقش واقعی در وردپرس (کپی توانایی‌ها از نقش پایه)
    if ( ! get_role( $slug ) ) {
        $base = get_role( $clone ) ?: get_role( 'subscriber' );
        add_role( $slug, $label, $base ? $base->capabilities : [ 'read' => true ] );
    }

    // اعطای دسترسی به پلاگین‌های انتخاب‌شده
    $selected = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['plugins'] ?? [] ) );
    if ( $selected ) {
        $access = get_option( 'al_plugin_access', [] );
        foreach ( $selected as $pf ) {
            $cur   = $access[ $pf ] ?? [ 'administrator' ];   // تنظیم‌نشده = فقط مدیر کل
            $cur[] = $slug;
            $access[ $pf ] = array_values( array_unique( $cur ) );
            al_grant_plugin_caps_to_role( $pf, $slug );
        }
        update_option( 'al_plugin_access', $access );
    }

    // نقشی که همین الان با تنظیمِ دسترسی خاص ساخته شده، طبیعتاً باید
    // بتواند وارد پیشخوان هم بشود — وگرنه دسترسی‌هایی که همین‌جا
    // برایش تعریف کردیم هیچ‌وقت به کارش نمی‌آید
    $dash   = al_dashboard_allowed_roles();
    $dash[] = $slug;
    update_option( 'al_dashboard_roles', array_values( array_unique( $dash ) ) );

    wp_redirect( admin_url( 'admin.php?page=readylock&tab=roles&role_added=1' ) );
    exit;
} );

/* ─── حذف نقش سفارشی ───────────────────────────────── */
add_action( 'admin_post_al_delete_role', function () {
    if ( ! al_is_super_admin_user() ) wp_die( 'دسترسی غیرمجاز' );
    check_admin_referer( 'al_delete_role' );

    $slug   = sanitize_key( $_POST['slug'] ?? '' );
    $custom = get_option( 'al_custom_roles', [] );
    if ( $slug && isset( $custom[ $slug ] ) ) {
        // انتقال کاربران این نقش به «عضو عادی»
        foreach ( get_users( [ 'role' => $slug ] ) as $u ) { $u->set_role( 'subscriber' ); }
        // حذف نقش از تنظیمات دسترسی افزونه‌ها
        $access = get_option( 'al_plugin_access', [] );
        foreach ( $access as $pf => $list ) {
            $access[ $pf ] = array_values( array_diff( (array) $list, [ $slug ] ) );
        }
        update_option( 'al_plugin_access', $access );
        // حذف نقش
        unset( $custom[ $slug ] );
        update_option( 'al_custom_roles', $custom );
        remove_role( $slug );
    }
    wp_redirect( admin_url( 'admin.php?page=readylock&tab=roles&role_deleted=1' ) );
    exit;
} );

/* ─── قفلِ دائمیِ تنظیمات readylock — فقط «مدیر کل» ─────────
   عمداً کپبیلیتی (manage_options) چک نمی‌کنیم، بلکه خودِ نقش را —
   چون یک روز ممکن است نقشی از راه دیگری (افزونه‌ی دیگر، تنظیم
   دستی) صاحب manage_options بشود. این تابع در هیچ‌جای افزونه با
   هیچ گزینه‌ای قابل تغییر نیست؛ تنها راه تغییرش ویرایش خودِ این
   فایل است. */
function al_is_super_admin_user() {
    $user = wp_get_current_user();
    return in_array( 'administrator', (array) $user->roles, true );
}

/* ─── رندر صفحه اصلی ────────────────────────────────── */
function al_render_page() {
    if ( ! al_is_super_admin_user() ) wp_die( 'دسترسی غیرمجاز — تنظیمات مدیریت دسترسی دات‌کالا فقط برای مدیر کل قابل مشاهده است.' );
    al_prune_stale_roles();
    $roles   = al_roles();
    $users   = get_users( [ 'orderby' => 'registered', 'order' => 'DESC' ] );
    $tab     = sanitize_key( $_GET['tab'] ?? 'guide' );
    $allowed_tabs = [ 'guide', 'users', 'plugins', 'roles', 'scopes', 'cleanup' ];
    if ( ! in_array( $tab, $allowed_tabs, true ) ) $tab = 'guide';
    $self_basename = plugin_basename( __FILE__ );
    $plugins = array_filter(
        get_option( 'active_plugins', [] ),
        function ( $p ) use ( $self_basename ) { return $p !== $self_basename; }
    );
    $plugin_access = get_option( 'al_plugin_access', [] );

    /* فیلترهای تب کاربران */
    $flt_role = sanitize_key( $_GET['al_role'] ?? '' );
    $flt_s    = sanitize_text_field( wp_unslash( $_GET['al_s'] ?? '' ) );

    /* آمار نقش‌ها */
    $role_counts = array_fill_keys( array_keys( $roles ), 0 );
    foreach ( $users as $u ) {
        $r = $u->roles[0] ?? 'subscriber';
        if ( isset( $role_counts[ $r ] ) ) $role_counts[ $r ]++;
    }
    ?>
    <!DOCTYPE html>
    <html lang="fa" dir="rtl">
    <head>
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body, .al-wrap * { font-family: 'Vazirmatn', Tahoma, sans-serif !important; direction: rtl; }

    :root { --al-primary:#00b0a4; --al-primary-dark:#008f86; --al-primary-soft:#e6f7f5; --al-bg:#f8fafd; --al-border:#e3e8ee; --al-text:#202124; --al-muted:#5f6368; }
    body { background: var(--al-bg); }
    .al-wrap { background: var(--al-bg); min-height: 100vh; padding: 24px; max-width: 1240px; color: var(--al-text); }

    /* ── Header ── */
    .al-header {
        background: #fff;
        border: 1px solid var(--al-border);
        border-radius: 22px; padding: 28px 32px; color: var(--al-text);
        margin-bottom: 20px; box-shadow: 0 1px 2px rgba(60,64,67,.08), 0 2px 8px rgba(60,64,67,.06);
    }
    .al-header-top { display: flex; align-items: center; gap: 16px; margin-bottom: 24px; }
    .al-header-icon {
        width: 56px; height: 56px; border-radius: 18px; font-size: 29px;
        display:flex; align-items:center; justify-content:center;
        background: var(--al-primary-soft); border:1px solid #c8efeb;
    }
    .al-header h1 { font-size: 24px; font-weight: 700; margin-bottom: 4px; color:var(--al-text); }
    .al-header p  { font-size: 13px; color:var(--al-muted); font-weight: 400; }
    .al-brand-chip {
        margin-right:auto; display:flex; align-items:center; gap:10px; padding:9px 13px;
        border:1px solid var(--al-border); border-radius:14px; background:#fff;
        text-decoration:none; color:var(--al-text); transition:background .15s,border-color .15s,box-shadow .15s;
    }
    .al-brand-chip:hover { background:#f8fbfb; border-color:#bfe8e4; color:var(--al-text); box-shadow:0 1px 3px rgba(60,64,67,.12); }
    .al-brand-chip strong { display:block; font-size:12.5px; line-height:1.35; }
    .al-brand-chip small { display:block; color:var(--al-muted); font-size:10.5px; margin-top:2px; }
    .al-brand-mark { width:11px; height:11px; background:var(--al-primary); border-radius:50%; box-shadow:0 0 0 5px var(--al-primary-soft); flex-shrink:0; }

    /* ── دو ویجت هدر ── */
    .al-widgets { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

    .al-widget {
        background: #f8fafb;
        border: 1px solid var(--al-border);
        border-radius: 16px; padding: 16px 20px;
    }
    .al-widget-title {
        font-size: 11px; font-weight: 700; letter-spacing: .02em;
        color:#6b7280; margin-bottom: 12px;
        display: flex; align-items: center; gap: 6px;
    }

    /* ویجت ۱: لیست نقش‌ها */
    .al-role-list { display: flex; flex-direction: column; gap: 7px; }
    .al-role-row  { display: flex; align-items: center; gap: 8px; }
    .al-role-dot  { width: 8px; height: 8px; border-radius: 50%; background: var(--c); flex-shrink: 0; }
    .al-role-name { font-size: 12.5px; font-weight: 500; flex: 1; }
    .al-role-count {
        font-size: 12px; font-weight: 700;
        background: #e9eef2; color:#3c4043; border-radius: 20px;
        padding: 1px 9px; min-width: 28px; text-align: center;
    }
    .al-role-bar-wrap { flex: 1; height: 4px; background: #e2e7eb; border-radius: 2px; overflow: hidden; }
    .al-role-bar { height: 100%; background: var(--al-primary); border-radius: 2px; }

    /* ویجت ۲: خلاصه افزونه */
    .al-plugin-summary { display: flex; flex-direction: column; gap: 7px; }
    .al-plugin-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .al-plugin-name { font-size: 12px; font-weight: 500; color:#3c4043; }
    .al-plugin-roles { display: flex; gap: 4px; flex-wrap: wrap; }
    .al-mini-pill {
        font-size: 10px; font-weight: 600; padding: 2px 7px; border-radius: 20px;
        background: var(--al-primary-soft); color:#007d75; white-space: nowrap;
    }
    .al-plugin-all { font-size: 11px; color:#7b8186; font-style: normal; }

    /* ── Tabs ── */
    .al-tabs { display:flex; gap:6px; margin-bottom:20px; padding:5px; width:max-content; max-width:100%; background:#fff; border:1px solid var(--al-border); border-radius:15px; overflow-x:auto; box-shadow:0 1px 2px rgba(60,64,67,.06); }
    .al-tab {
        padding: 9px 16px; border-radius: 10px; border: none; cursor: pointer;
        font-size: 13.5px; font-weight: 600;
        font-family: 'Vazirmatn', Tahoma, sans-serif !important;
        transition: all .2s; text-decoration: none; display: inline-block;
    }
    .al-tab.active { background: var(--al-primary-soft); color: #007c74; box-shadow:none; }
    .al-tab:not(.active) { background: transparent; color: #5f6368; }
    .al-tab:not(.active):hover { background:#f1f3f4; color:#202124; }

    /* ── Notice ── */
    .al-notice {
        padding: 13px 18px; border-radius: 12px; margin-bottom: 18px;
        font-size: 13.5px; font-weight: 500; display: flex; align-items: center; gap: 10px;
    }
    .al-notice.success { background: #d1fae5; color: #065f46; }
    .al-notice.error   { background: #fee2e2; color: #991b1b; }

    /* ── Cards ── */
    .al-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 16px; }
    .al-card {
        background:#fff; border-radius:18px; padding:22px;
        border:1px solid var(--al-border); box-shadow:0 1px 2px rgba(60,64,67,.06); border-top: 4px solid var(--c);
        transition: transform .2s, box-shadow .2s;
    }
    .al-card:hover { transform:translateY(-1px); box-shadow:0 2px 8px rgba(60,64,67,.10); }
    .al-card-head { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
    .al-card-emoji { font-size: 30px; }
    .al-card-title { font-size: 16px; font-weight: 700; color: #1e293b; }
    .al-card-badge {
        font-size: 10.5px; font-weight: 600; padding: 2px 9px; border-radius: 20px;
        background: color-mix(in srgb, var(--c) 12%, transparent); color: var(--c);
        display: inline-block; margin-top: 2px;
    }
    .al-card-desc { font-size: 12.5px; color: #475569; line-height: 1.85; margin-bottom: 14px; }
    .al-list { list-style: none; }
    .al-list li { font-size: 12px; padding: 3px 0; display: flex; align-items: center; gap: 6px; color: #334155; }
    .al-list.can  li::before { content: '✅'; }
    .al-list.cant li::before { content: '🚫'; }
    .al-section-title { font-size: 10.5px; font-weight: 700; color: #94a3b8; margin: 8px 0 3px; letter-spacing:.05em; }

    /* ── جدول کاربران ── */
    .al-panel { background:#fff; border:1px solid var(--al-border); border-radius:18px; box-shadow:0 1px 2px rgba(60,64,67,.06); overflow:hidden; }
    .al-panel-head { padding: 18px 22px; border-bottom: 1px solid #f1f5f9; }
    .al-panel-head h2 { font-size: 16px; font-weight: 700; color: #1e293b; }
    .al-panel-head p  { font-size: 12.5px; color: #94a3b8; margin-top: 3px; }
    .al-table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    table.al-table { width: 100%; table-layout: fixed; border-collapse: collapse; }
    table.al-table th {
        background: #f8fafc; padding: 10px 12px; text-align: right;
        font-size: 11.5px; font-weight: 700; color: #64748b;
        border-bottom: 1px solid #e2e8f0; white-space: nowrap;
    }
    table.al-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; font-size: 13px; color: #334155; overflow: hidden; }
    table.al-table td.al-td-nowrap { white-space: nowrap; }
    table.al-table td.al-td-ellipsis { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    table.al-table tr:last-child td { border-bottom: none; }
    table.al-table tr:hover td { background: #fafbff; }
    table.al-table col.al-col-user   { width: 18%; }
    table.al-table col.al-col-email  { width: 20%; }
    table.al-table col.al-col-level  { width: 18%; }
    table.al-table col.al-col-change { width: 24%; }
    table.al-table col.al-col-full   { width: 20%; }
    .al-avatar {
        width: 34px; height: 34px; border-radius: 50%;
        background:linear-gradient(135deg, #00b0a4, #008f86);
        color: #fff; display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 13px; flex-shrink: 0;
    }
    .al-user-cell { display: flex; align-items: center; gap: 9px; }
    .al-role-pill {
        display: inline-flex; align-items: center; gap: 4px; white-space: nowrap;
        padding: 4px 11px; border-radius: 20px; font-size: 11.5px; font-weight: 600;
        background: color-mix(in srgb, var(--c) 12%, transparent); color: var(--c);
    }
    select.al-select {
        padding: 6px 8px; border-radius: 9px; border: 1.5px solid #e2e8f0;
        font-size: 12.5px; color: #334155; background: #f8fafc; cursor: pointer;
        font-family: 'Vazirmatn', Tahoma, sans-serif !important;
        outline: none; transition: border-color .2s;
        flex: 1; min-width: 0; max-width: 100%;
    }
    select.al-select:focus { border-color:var(--al-primary); box-shadow:0 0 0 3px rgba(0,176,164,.12); }
    .al-btn {
        display: inline-block; padding: 6px 11px; border-radius: 9px; border: none; cursor: pointer;
        font-size: 12px; font-weight: 600; white-space: nowrap; text-decoration: none;
        font-family: 'Vazirmatn', Tahoma, sans-serif !important;
        background:var(--al-primary); color:#fff; transition:background .2s,box-shadow .2s;
    }
    .al-btn:hover { background:var(--al-primary-dark); box-shadow:0 1px 3px rgba(60,64,67,.18); }
    .al-btn-save {
        padding: 10px 28px; border-radius: 12px; border: none; cursor: pointer;
        font-size: 14px; font-weight: 700;
        font-family: 'Vazirmatn', Tahoma, sans-serif !important;
        background:var(--al-primary);
        color:#fff; box-shadow:0 1px 3px rgba(0,176,164,.24);
        transition: opacity .2s, transform .1s; display: block; margin: 20px auto 0;
    }
    .al-btn-save:hover { background:var(--al-primary-dark); }
    .al-you { font-size: 10.5px; background: #fef3c7; color: #92400e; padding: 2px 7px; border-radius: 20px; font-weight: 600; }

    /* ── افزونه‌ها ── */
    .al-plugin-card {
        background:#fff; border-radius:16px; padding:18px 20px;
        box-shadow:0 1px 2px rgba(60,64,67,.05); margin-bottom:12px;
        border:1px solid var(--al-border); border-right:4px solid var(--al-primary);
        display: grid; grid-template-columns: 1fr auto; align-items: center; gap: 16px;
    }
    .al-plugin-card-name { font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 3px; }
    .al-plugin-card-file { font-size: 11px; color: #94a3b8; font-family: monospace !important; }
    .al-checkboxes { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
    .al-checkbox-label {
        display: flex; align-items: center; gap: 6px; cursor: pointer;
        padding: 6px 12px; border-radius: 10px; border: 1.5px solid #e2e8f0;
        font-size: 12px; font-weight: 600; color: #475569;
        transition: all .15s; user-select: none;
    }
    .al-checkbox-label:hover { border-color:var(--al-primary); color:#007c74; background:#f8fbfb; }
    .al-checkbox-label input[type="checkbox"] {
        width: 15px; height: 15px; margin: 0; cursor: pointer; flex-shrink: 0;
        accent-color:var(--c, var(--al-primary));
    }
    .al-checkbox-label.checked,
    .al-checkbox-label:has(input:checked) { background: color-mix(in srgb, var(--c) 10%, transparent); border-color: var(--c); color: var(--c); }
    .al-no-plugins { text-align: center; padding: 40px; color: #94a3b8; font-size: 14px; }


    .al-footer {
        display:flex; align-items:center; justify-content:center; gap:8px; flex-wrap:wrap;
        margin:24px 0 4px; color:#7b8186; font-size:11.5px;
    }
    .al-footer a { color:#007f77; text-decoration:none; font-weight:700; }
    .al-footer a:hover { text-decoration:underline; }

    /* ── واکنش‌گرا برای موبایل ── */
    @media (max-width: 680px) {
        .al-wrap { padding: 14px; }
        .al-header { padding: 20px; }
        .al-header-top { flex-wrap: wrap; }
        .al-brand-chip { margin-right:0; width:100%; justify-content:center; }
        .al-widgets { grid-template-columns: 1fr; }
        .al-tabs { width:100%; }
        .al-checkboxes { grid-template-columns: repeat(2, 1fr); }
    }
    </style>
    </head>
    <body>
    <div class="al-wrap">

    <!-- ══ HEADER با دو ویجت ══ -->
    <div class="al-header">
        <div class="al-header-top">
            <div class="al-header-icon">🛡️</div>
            <div>
                <h1>مدیریت سطح دسترسی کاربران</h1>
                <p>تعیین کنید هر نفر چه کارهایی می‌تواند در سایت انجام دهد</p>
            </div>
            <a class="al-brand-chip" href="https://readystudio.ir" target="_blank" rel="noopener noreferrer">
                <span class="al-brand-mark"></span>
                <span><strong>Dotkala</strong><small>توسعه توسط fazelghaemi</small></span>
            </a>
        </div>

        <div class="al-widgets">

            <!-- ویجت ۱: توزیع نقش‌ها -->
            <div class="al-widget">
                <div class="al-widget-title">📊 کاربران بر اساس نقش</div>
                <div class="al-role-list">
                <?php
                $total = count( $users ) ?: 1;
                foreach ( $roles as $rslug => $r ) :
                    $cnt = $role_counts[ $rslug ] ?? 0;
                    $pct = round( $cnt / $total * 100 );
                ?>
                <div class="al-role-row">
                    <span class="al-role-dot" style="--c:<?php echo esc_attr($r['color']); ?>; background:<?php echo esc_attr($r['color']); ?>"></span>
                    <span class="al-role-name"><?php echo $r['icon']; ?> <?php echo esc_html($r['label']); ?></span>
                    <div class="al-role-bar-wrap">
                        <div class="al-role-bar" style="width:<?php echo $pct; ?>%"></div>
                    </div>
                    <span class="al-role-count"><?php echo $cnt; ?></span>
                </div>
                <?php endforeach; ?>
                </div>
            </div>

            <!-- ویجت ۲: خلاصه دسترسی افزونه‌ها -->
            <div class="al-widget">
                <div class="al-widget-title">🔌 دسترسی افزونه‌ها</div>
                <?php if ( empty( $plugins ) ) : ?>
                <p class="al-plugin-all">هیچ افزونه فعالی یافت نشد</p>
                <?php else : ?>
                <div class="al-plugin-summary">
                <?php
                $shown = 0;
                foreach ( $plugins as $pf ) :
                    if ( $shown >= 4 ) break;
                    $pd     = get_plugin_data( WP_PLUGIN_DIR . '/' . $pf, false, false );
                    $name   = $pd['Name'] ?: basename( $pf, '.php' );
                    $access = $plugin_access[ $pf ] ?? null;
                    $shown++;
                ?>
                <div class="al-plugin-row">
                    <span class="al-plugin-name"><?php echo esc_html( mb_substr( $name, 0, 22 ) ); ?></span>
                    <div class="al-plugin-roles">
                    <?php if ( $access === null ) : ?>
                        <span class="al-mini-pill">👑 فقط مدیر کل</span>
                    <?php elseif ( empty( $access ) ) : ?>
                        <span class="al-mini-pill" style="background:rgba(239,68,68,.3)">بسته</span>
                    <?php else :
                        foreach ( $access as $ar ) :
                            if ( isset( $roles[$ar] ) ) :
                    ?>
                        <span class="al-mini-pill"><?php echo $roles[$ar]['icon']; ?></span>
                    <?php
                            endif;
                        endforeach;
                    endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if ( count( $plugins ) > 4 ) : ?>
                <p class="al-plugin-all">و <?php echo count($plugins)-4; ?> افزونه دیگر... <a href="?page=readylock&tab=plugins" style="color:#007f77;font-weight:700">مشاهده همه</a></p>
                <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

        </div><!-- .al-widgets -->
    </div><!-- .al-header -->

    <!-- ── Notices ── -->
    <?php if ( ! empty($_GET['updated']) ) : ?>
    <div class="al-notice success">✅ سطح دسترسی کاربر با موفقیت تغییر کرد!</div>
    <?php elseif ( ! empty($_GET['saved']) ) : ?>
    <div class="al-notice success">✅ تنظیمات دسترسی افزونه‌ها ذخیره شد!</div>
    <?php elseif ( ! empty($_GET['error']) ) : ?>
    <div class="al-notice error">❌ خطایی رخ داد. لطفاً دوباره امتحان کنید.</div>
    <?php elseif ( ! empty($_GET['role_added']) ) : ?>
    <div class="al-notice success">✅ نقش جدید با موفقیت ساخته شد!</div>
    <?php elseif ( ! empty($_GET['role_deleted']) ) : ?>
    <div class="al-notice">🗑️ نقش حذف شد و کاربرانش به «عضو عادی» منتقل شدند.</div>
    <?php elseif ( ! empty($_GET['role_err']) ) : ?>
    <div class="al-notice error">❌ نام نقش را وارد کنید.</div>
    <?php elseif ( ! empty($_GET['restricted']) ) : ?>
    <div class="al-notice success">✅ محدودیت‌های دسترسی این کاربر ذخیره شد.</div>
    <?php elseif ( ! empty($_GET['restrict_err']) ) : ?>
    <div class="al-notice error">❌ نمی‌توانید برای خودتان محدودیت تنظیم کنید.</div>
    <?php elseif ( ! empty($_GET['woo_updated']) ) : ?>
    <div class="al-notice success">✅ دسترسی ووکامرس این نقش به‌روزرسانی شد!</div>
    <?php elseif ( ! empty($_GET['role_reset']) ) : ?>
    <div class="al-notice success">↺ این نقش به حالت پیش‌فرض بازگشت.</div>
    <?php elseif ( ! empty($_GET['all_reset']) ) : ?>
    <div class="al-notice success">↺ همه‌ی نقش‌ها و دسترسی‌ها به حالت پیش‌فرض وردپرس بازگشت.</div>
    <?php elseif ( ! empty($_GET['dash_saved']) ) : ?>
    <div class="al-notice success">✅ دسترسی به پیشخوان ذخیره شد.</div>
    <?php elseif ( ! empty($_GET['scope_updated']) ) : ?>
    <div class="al-notice success">✅ محورهای دسترسی ذخیره شد.</div>
    <?php elseif ( ! empty($_GET['cleanup_saved']) ) : ?>
    <div class="al-notice success">✅ پاکسازی منو ذخیره شد.</div>
    <?php endif; ?>

    <!-- ── Tabs ── -->
    <div class="al-tabs">
        <a href="?page=readylock&tab=guide"   class="al-tab <?php echo $tab==='guide'  ?'active':''; ?>">📖 راهنمای سطوح</a>
        <a href="?page=readylock&tab=users"   class="al-tab <?php echo $tab==='users'  ?'active':''; ?>">👥 مدیریت کاربران</a>
        <a href="?page=readylock&tab=plugins" class="al-tab <?php echo $tab==='plugins'?'active':''; ?>">🔌 دسترسی افزونه‌ها</a>
        <a href="?page=readylock&tab=roles"   class="al-tab <?php echo $tab==='roles'  ?'active':''; ?>">🏷️ نقش‌ها</a>
        <a href="?page=readylock&tab=scopes"  class="al-tab <?php echo $tab==='scopes' ?'active':''; ?>">🗂️ محورهای دسترسی</a>
        <a href="?page=readylock&tab=cleanup" class="al-tab <?php echo $tab==='cleanup'?'active':''; ?>">🧹 پاکسازی منو</a>
    </div>

    <!-- ══ TAB: GUIDE ══ -->
    <?php if ( $tab === 'guide' ) : ?>
    <div class="al-grid">
    <?php foreach ( $roles as $rslug => $r ) : ?>
        <div class="al-card" style="--c:<?php echo esc_attr($r['color']); ?>">
            <div class="al-card-head">
                <span class="al-card-emoji"><?php echo $r['icon']; ?></span>
                <div>
                    <div class="al-card-title"><?php echo esc_html($r['label']); ?></div>
                    <span class="al-card-badge"><?php echo esc_html($r['badge']); ?></span>
                </div>
            </div>
            <p class="al-card-desc"><?php echo esc_html($r['desc']); ?></p>
            <?php if ( ! empty($r['can']) ) : ?>
            <div class="al-section-title">می‌تواند</div>
            <ul class="al-list can"><?php foreach($r['can'] as $i):?><li><?php echo esc_html($i);?></li><?php endforeach;?></ul>
            <?php endif; ?>
            <?php if ( ! empty($r['cannot']) ) : ?>
            <div class="al-section-title">نمی‌تواند</div>
            <ul class="al-list cant"><?php foreach($r['cannot'] as $i):?><li><?php echo esc_html($i);?></li><?php endforeach;?></ul>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    </div>

    <!-- ══ TAB: USERS ══ -->
    <?php elseif ( $tab === 'users' ) : ?>
    <div class="al-panel">
        <?php
        $me = get_current_user_id();
        $filtered = array_values( array_filter( $users, function ( $u ) use ( $flt_role, $flt_s ) {
            $primary = $u->roles[0] ?? 'subscriber';
            if ( $flt_role !== '' && $primary !== $flt_role ) return false;
            if ( $flt_s !== '' ) {
                $hay = mb_strtolower( $u->display_name . ' ' . $u->user_email . ' ' . $u->user_login );
                if ( mb_stripos( $hay, mb_strtolower( $flt_s ) ) === false ) return false;
            }
            return true;
        } ) );
        ?>
        <div class="al-panel-head">
            <h2>👥 لیست کاربران سایت</h2>
            <p>نمایش <?php echo count($filtered); ?> از <?php echo count($users); ?> کاربر — برای تغییر دسترسی، سطح جدید را انتخاب و ذخیره کنید.</p>
        </div>

        <!-- ── پنل محدودیت دسترسی کامل ── -->
        <?php
        $restrict_id = intval( $_GET['restrict'] ?? 0 );
        if ( $restrict_id && $restrict_id !== $me ) :
            $r_user = get_userdata( $restrict_id );
            if ( $r_user ) :
                $r_primary = $r_user->roles[0] ?? 'subscriber';
                $r_info    = $roles[$r_primary] ?? $roles['subscriber'];
                $r_current = al_user_restricted_groups( $restrict_id );
        ?>
        <div style="padding:20px 22px;border-bottom:1px solid #f1f5f9;background:#fef9f0">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px">
                <span style="font-size:20px">🔐</span>
                <strong style="font-size:14px;color:#1e293b">دسترسی کامل با محدودیت برای: <?php echo $r_info['icon'].' '.esc_html($r_user->display_name); ?></strong>
            </div>
            <p style="font-size:12px;color:#92400e;margin-bottom:14px">
                نقش این کاربر «<?php echo esc_html($r_info['label']); ?>» می‌ماند — فقط کارهایی که تیک می‌زنید از او سلب می‌شود.
                مناسب برای مدیرانی که نیازی به دسترسی کامل ندارند و ممکن است ناخواسته سایت را خراب کنند.
            </p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('al_save_restrictions'); ?>
                <input type="hidden" name="action" value="al_save_restrictions">
                <input type="hidden" name="user_id" value="<?php echo esc_attr($restrict_id); ?>">
                <div class="al-checkboxes" style="margin-bottom:14px">
                <?php foreach ( al_restriction_groups() as $gslug => $g ):
                    $checked = in_array( $gslug, $r_current, true );
                ?>
                    <label class="al-checkbox-label <?php echo $checked?'checked':''; ?>"
                           style="--c:#ef4444" onclick="this.classList.toggle('checked')">
                        <input type="checkbox" name="groups[]" value="<?php echo esc_attr($gslug); ?>" <?php checked($checked); ?>>
                        <?php echo $g['icon'].' '.esc_html($g['label']); ?>
                    </label>
                <?php endforeach; ?>
                </div>
                <div style="display:flex;gap:8px">
                    <button type="submit" class="al-btn" style="background:#ef4444">💾 ذخیره محدودیت‌ها</button>
                    <a href="<?php echo esc_url( remove_query_arg('restrict') ); ?>" class="al-btn" style="background:#e2e8f0;color:#475569">انصراف</a>
                </div>
            </form>
        </div>
        <?php endif; endif; ?>

        <!-- نوار فیلتر سریع -->
        <form method="get" style="display:flex;gap:9px;flex-wrap:wrap;align-items:center;padding:14px 22px;border-bottom:1px solid #f1f5f9">
            <input type="hidden" name="page" value="access-levels">
            <input type="hidden" name="tab"  value="users">
            <input type="text" name="al_s" value="<?php echo esc_attr($flt_s); ?>" placeholder="🔍 جستجوی نام، ایمیل یا نام‌کاربری..."
                   style="flex:1;min-width:200px;padding:8px 12px;border:1.5px solid #e2e8f0;border-radius:9px;font-size:13px;font-family:'Vazirmatn',Tahoma,sans-serif">
            <select name="al_role" class="al-select">
                <option value="">👥 همه نقش‌ها</option>
                <?php foreach ( $roles as $rs => $rd ) : ?>
                    <option value="<?php echo esc_attr($rs); ?>" <?php selected($flt_role,$rs); ?>>
                        <?php echo $rd['icon'].' '.esc_html($rd['label']).' ('.(int)($role_counts[$rs]??0).')'; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="al-btn">فیلتر</button>
            <?php if ( $flt_s !== '' || $flt_role !== '' ) : ?>
                <a href="?page=readylock&tab=users" class="al-btn" style="background:#e2e8f0;color:#475569">حذف فیلتر</a>
            <?php endif; ?>
        </form>

        <div class="al-table-scroll">
        <table class="al-table">
            <colgroup>
                <col class="al-col-user"><col class="al-col-email"><col class="al-col-level"><col class="al-col-change"><col class="al-col-full">
            </colgroup>
            <thead><tr><th>کاربر</th><th>ایمیل</th><th>سطح فعلی</th><th>تغییر سطح</th><th>🔐 دسترسی کامل</th></tr></thead>
            <tbody>
            <?php if ( empty($filtered) ) : ?>
            <tr><td colspan="5" style="text-align:center;color:#94a3b8;padding:34px">کاربری با این فیلتر یافت نشد.</td></tr>
            <?php endif; ?>
            <?php
            foreach ( $filtered as $u ) :
                $primary   = $u->roles[0] ?? 'subscriber';
                $role_info = $roles[$primary] ?? $roles['subscriber'];
                $initial   = mb_substr( $u->display_name, 0, 1, 'UTF-8' );
            ?>
            <tr>
                <td class="al-td-nowrap">
                    <div class="al-user-cell">
                        <div class="al-avatar"><?php echo esc_html($initial); ?></div>
                        <div>
                            <strong><?php echo esc_html($u->display_name); ?></strong>
                            <?php if($u->ID===$me):?><span class="al-you">شما</span><?php endif;?>
                        </div>
                    </div>
                </td>
                <td class="al-td-ellipsis" title="<?php echo esc_attr($u->user_email); ?>"><?php echo esc_html($u->user_email); ?></td>
                <td class="al-td-nowrap">
                    <span class="al-role-pill" style="--c:<?php echo esc_attr($role_info['color']); ?>">
                        <?php echo $role_info['icon']; ?> <?php echo esc_html($role_info['label']); ?>
                    </span>
                    <?php $r_cnt = count( al_user_restricted_groups( $u->ID ) ); if ( $r_cnt > 0 ) : ?>
                        <span style="display:inline-block;white-space:nowrap;margin-right:4px;font-size:10.5px;font-weight:700;color:#b91c1c;background:#fee2e2;padding:2px 8px;border-radius:20px">🔒 <?php echo $r_cnt; ?></span>
                    <?php endif; ?>
                </td>
                <td class="al-td-nowrap">
                <?php if($u->ID!==$me):?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php'));?>" style="display:flex;gap:6px;align-items:center">
                        <?php wp_nonce_field('al_change_role');?>
                        <input type="hidden" name="action" value="al_change_role">
                        <input type="hidden" name="user_id" value="<?php echo esc_attr($u->ID);?>">
                        <select class="al-select" name="new_role">
                        <?php foreach($roles as $rs=>$rd):?>
                            <option value="<?php echo esc_attr($rs);?>" <?php selected($primary,$rs);?>><?php echo $rd['icon'].' '.esc_html($rd['label']);?></option>
                        <?php endforeach;?>
                        </select>
                        <button type="submit" class="al-btn">ذخیره</button>
                    </form>
                <?php else:?>
                    <span style="font-size:11.5px;color:#94a3b8">نمی‌توان نقش خود را تغییر داد</span>
                <?php endif;?>
                </td>
                <td class="al-td-nowrap">
                <?php if($u->ID!==$me):
                    $r_cnt2 = count( al_user_restricted_groups( $u->ID ) );
                ?>
                    <a href="<?php echo esc_url( add_query_arg('restrict', $u->ID) ); ?>" class="al-btn"
                       style="<?php echo $r_cnt2>0 ? 'background:#ef4444' : 'background:#f1f5f9;color:#475569'; ?>">
                        <?php echo $r_cnt2>0 ? '🔒 محدودیت' : '⚙️ محدودیت'; ?>
                    </a>
                <?php else:?>
                    <span style="font-size:11.5px;color:#94a3b8">—</span>
                <?php endif;?>
                </td>
            </tr>
            <?php endforeach;?>
            </tbody>
        </table>
        </div>
    </div>

    <!-- ══ TAB: PLUGINS ══ -->
    <?php elseif ( $tab === 'plugins' ) : ?>
    <div class="al-panel" style="padding:22px">
        <div class="al-panel-head" style="padding:0;border:0;margin-bottom:20px">
            <h2>🔌 دسترسی افزونه‌ها به نقش‌ها</h2>
            <p>تعیین کنید هر افزونه را چه نقش‌هایی می‌توانند در پنل مدیریت ببینند. پیش‌فرض هر افزونه‌ی تازه (تا وقتی خودتان تیک نزنید) «فقط مدیر کل» است — اگر هیچ نقش دیگری تیک نخورد، همان‌طور بسته می‌ماند.</p>
        </div>

        <details style="background:#f5f3ff;border:1.5px solid #ddd6fe;border-radius:14px;padding:16px 20px;margin-bottom:20px">
            <summary style="cursor:pointer;font-size:13.5px;font-weight:700;color:#00b0a4;list-style:none">📖 راهنما — این قسمت چیکار می‌کند؟ (با مثال)</summary>
            <div style="margin-top:14px;font-size:12.5px;color:#4c1d95;line-height:2">
                <p style="margin-bottom:10px">
                    برای هر افزونه‌ی نصب‌شده روی سایت، یک کارت با تیک تمام نقش‌ها می‌بینید. هر نقشی که برای یک افزونه
                    تیک بخورد، منوی آن افزونه در سایدبار وردپرس فقط برای کاربران همان نقش نمایش داده می‌شود؛ نقش‌هایی
                    که تیک نداشته باشند، اصلاً آن منو را در پنل خودشان نمی‌بینند.
                </p>
                <p style="margin:0 0 6px;font-weight:700">مثال:</p>
                <p style="margin:0 0 6px">
                    فرض کنید یک کارمند دارید که نقشش «نویسنده» است و فقط باید مطلب بنویسد؛ نیازی نیست به تنظیمات
                    قالب صفحه‌ساز (مثلاً Elementor) یا درگاه پرداخت دسترسی داشته باشد.
                </p>
                <ul style="margin:0 0 10px;padding-right:20px">
                    <li>روی کارت افزونه‌ی <strong>Elementor</strong> فقط تیک <strong>مدیر کل</strong> و <strong>ادمین سایت (سردبیر)</strong> را نگه دارید و تیک <strong>نویسنده</strong> را بردارید.</li>
                    <li>روی کارت افزونه‌ی <strong>Gateway zibal for WooCommerce</strong> فقط تیک <strong>مدیر کل</strong> را نگه دارید.</li>
                    <li>پایین صفحه «💾 ذخیره تنظیمات» را بزنید.</li>
                </ul>
                <p style="margin:0">
                    نتیجه: وقتی آن کارمند با نقش «نویسنده» وارد پنل مدیریت شود، منوی Elementor و درگاه پرداخت را اصلاً
                    نمی‌بیند — بدون این‌که چیزی از خودِ افزونه‌ها حذف یا تغییر کند و بدون این‌که نقش «مدیر کل» شما تحت
                    تأثیر قرار بگیرد (مدیر کل همیشه به همه‌چیز دسترسی دارد).
                </p>
            </div>
        </details>

        <?php if ( empty($plugins) ) : ?>
        <div class="al-no-plugins">🔌 هیچ افزونه فعالی برای تنظیم وجود ندارد.</div>
        <?php else : ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php'));?>">
            <?php wp_nonce_field('al_plugin_access');?>
            <input type="hidden" name="action" value="al_save_plugin_access">
            <input type="hidden" name="redirect_tab" value="plugins">

            <div style="margin-bottom:16px">
                <button type="submit" class="al-btn-save">💾 ذخیره همه</button>
            </div>

            <?php foreach ( $plugins as $pf ) :
                $pd      = get_plugin_data( WP_PLUGIN_DIR . '/' . $pf, false, false );
                $name    = $pd['Name'] ?: basename($pf, '.php');
                $key     = 'p_' . md5($pf);
                $current = $plugin_access[$pf] ?? ['administrator']; // پیش‌فرض: فقط مدیر کل، تا خودتان اجازه ندهید
            ?>
            <?php
            $lock    = al_plugin_lock_reason( $pf );
            $prereq  = al_plugin_prereq_warning( $pf, $name );
            $license = al_plugin_license_hint( $pf );
            ?>
            <div class="al-plugin-card" style="<?php echo ( $lock || $prereq ) ? 'border-right-color:#ef4444' : ''; ?>">
                <div>
                    <div class="al-plugin-card-name"><?php echo esc_html($name); ?></div>
                    <div class="al-plugin-card-file"><?php echo esc_html($pf); ?></div>
                    <?php if ( $prereq ) : ?>
                    <div class="al-plugin-card-file" style="color:#ef4444">⚠️ پیش‌نیاز: افزونه‌ی «<?php echo esc_html($prereq); ?>» غیرفعاله — تا فعالش نکنید، هیچ تنظیمی روی این کارت اثر نمی‌کند.</div>
                    <?php endif; ?>
                    <?php if ( $lock === 'manage_options' ) : ?>
                    <div class="al-plugin-card-file" style="color:#f59e0b">🔓 قفل با manage_options — تیک‌زدن یک نقش، فقط برای <u>همین یک افزونه</u> بهش دسترسی می‌ده (نه به تنظیمات کلی سایت یا افزونه‌های قفل‌شده‌ی دیگر).</div>
                    <?php elseif ( $lock ) : ?>
                    <div class="al-plugin-card-file" style="color:#ef4444">🔒 قفل — این افزونه فقط با «<?php echo esc_html($lock); ?>» کار می‌کند، پس تیک‌زدن نقش دیگر اثری ندارد و فقط مدیر کل می‌بیندش.</div>
                    <?php endif; ?>
                    <?php if ( $license ) : ?>
                    <div class="al-plugin-card-file" style="color:#008f86">ℹ️ این افزونه احتمالاً از همون مارکت‌پلیسِ «<?php echo esc_html($license); ?>» خریداری شده — برای آپدیت خودکار و اعتبارسنجیِ لایسنس، بهتره «<?php echo esc_html($license); ?>» رو هم فعال نگه دارید.</div>
                    <?php endif; ?>
                </div>
                <div class="al-checkboxes">
                <?php foreach ( $roles as $rslug => $r ) :
                    $checked = in_array($rslug, (array)$current, true);
                ?>
                    <label class="al-checkbox-label <?php echo $checked?'checked':''; ?>"
                           style="--c:<?php echo esc_attr($r['color']);?>"
                           onclick="this.classList.toggle('checked')">
                        <input type="checkbox" name="<?php echo esc_attr($key);?>[]"
                               value="<?php echo esc_attr($rslug);?>"
                               <?php checked($checked);?>>
                        <?php echo $r['icon']; ?> <?php echo esc_html($r['label']); ?>
                    </label>
                <?php endforeach; ?>
                </div>
                <button type="submit" class="al-btn" style="grid-column:1 / -1;justify-self:start;margin-top:6px;background:#00b0a4">💾 ذخیره همین افزونه</button>
            </div>
            <?php endforeach; ?>

            <button type="submit" class="al-btn-save">💾 ذخیره همه</button>
        </form>
        <?php endif; ?>
    </div>

    <!-- ══ TAB: ROLES ══ -->
    <?php elseif ( $tab === 'roles' ) : ?>
    <?php $custom_roles = get_option( 'al_custom_roles', [] ); ?>

    <!-- دسترسی به پیشخوان -->
    <div class="al-panel" style="padding:22px;margin-bottom:18px">
        <div class="al-panel-head" style="padding:0;border:0;margin-bottom:16px">
            <h2>🚪 دسترسی به پیشخوان</h2>
            <p>به‌صورت پیش‌فرض فقط «مدیر کل» و «ادمین سایت» اجازه‌ی ورود به پیشخوان وردپرس را دارند. برای هر نقش دیگری که این‌جا تیک بزنید، آن نقش هم وارد پیشخوان می‌شود — بقیه‌ی نقش‌ها موقع تلاش برای ورود به صفحه‌ی اصلی سایت هدایت می‌شوند.</p>
        </div>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('al_dashboard_access'); ?>
            <input type="hidden" name="action" value="al_save_dashboard_access">
            <?php $dashboard_roles = al_dashboard_allowed_roles(); ?>
            <div class="al-checkboxes">
            <?php foreach ( $roles as $rslug => $r ) :
                $is_admin_role = ( $rslug === 'administrator' );
                $is_checked    = $is_admin_role || in_array( $rslug, $dashboard_roles, true );
            ?>
                <label class="al-checkbox-label <?php echo $is_checked ? 'checked' : ''; ?>"
                       style="--c:<?php echo esc_attr($r['color']); ?>"
                       onclick="<?php echo $is_admin_role ? '' : "this.classList.toggle('checked')"; ?>">
                    <input type="checkbox" name="dashboard_roles[]" value="<?php echo esc_attr($rslug); ?>"
                           <?php checked( $is_checked ); ?> <?php disabled( $is_admin_role ); ?>>
                    <?php echo $r['icon'].' '.esc_html($r['label']); ?>
                </label>
            <?php endforeach; ?>
            </div>
            <button type="submit" class="al-btn-save" style="margin-top:14px">💾 ذخیره دسترسی پیشخوان</button>
        </form>
    </div>

    <!-- بازگشت کلی به حالت پیش‌فرض -->
    <div class="al-panel" style="padding:18px 22px;margin-bottom:18px;border:1.5px solid #fecaca">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
            <div>
                <h2 style="margin:0 0 4px">↺ بازگشت کلی به حالت پیش‌فرض</h2>
                <p style="margin:0;font-size:12.5px;color:#6b7280">تمام نقش‌های سفارشی، دسترسی‌های اعطاشده به ووکامرس، تنظیمات «دسترسی افزونه‌ها» و محدودیت‌های دستیِ کاربران پاک می‌شود. نقش‌های خودِ وردپرس/سایر افزونه‌ها دست‌نخورده می‌مانند.</p>
            </div>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                  onsubmit="return confirm('کل تنظیمات readylock (نقش‌های سفارشی، دسترسی‌ها، محدودیت‌ها) پاک می‌شود. مطمئنید؟')">
                <?php wp_nonce_field('al_reset_all'); ?>
                <input type="hidden" name="action" value="al_reset_all">
                <button type="submit" class="al-btn" style="background:#ef4444;white-space:nowrap">↺ بازگشت همه به پیش‌فرض</button>
            </form>
        </div>
    </div>

    <!-- ساخت نقش جدید -->
    <div class="al-panel" style="padding:22px;margin-bottom:18px">
        <div class="al-panel-head" style="padding:0;border:0;margin-bottom:18px">
            <h2>➕ افزودن نقش جدید</h2>
            <p>یک نقش سفارشی بسازید و تعیین کنید به کدام افزونه‌های سایت دسترسی داشته باشد.</p>
        </div>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('al_add_role'); ?>
            <input type="hidden" name="action" value="al_add_role">

            <div style="display:grid;grid-template-columns:2fr 90px 90px;gap:14px;margin-bottom:14px">
                <div>
                    <label style="display:block;font-size:12px;font-weight:700;color:#475569;margin-bottom:5px">نام نقش *</label>
                    <input type="text" name="label" required placeholder="مثلاً: مدیر فروشگاه"
                           style="width:100%;padding:9px 12px;border:1.5px solid #e2e8f0;border-radius:9px;font-size:13px;font-family:'Vazirmatn',Tahoma,sans-serif">
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:700;color:#475569;margin-bottom:5px">آیکون</label>
                    <input type="text" name="icon" maxlength="4" value="🏷️"
                           style="width:100%;padding:9px 6px;border:1.5px solid #e2e8f0;border-radius:9px;font-size:16px;text-align:center">
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:700;color:#475569;margin-bottom:5px">رنگ</label>
                    <input type="color" name="color" value="#0ea5e9"
                           style="width:100%;height:39px;border:1.5px solid #e2e8f0;border-radius:9px;padding:2px;cursor:pointer">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px">
                <div>
                    <label style="display:block;font-size:12px;font-weight:700;color:#475569;margin-bottom:5px">سطح دسترسی پایه</label>
                    <select name="clone" class="al-select" style="width:100%">
                        <?php foreach ( $roles as $rslug => $rd ) :
                            if ( $rslug === 'administrator' ) continue;
                        ?>
                        <option value="<?php echo esc_attr($rslug); ?>" <?php selected($rslug,'subscriber'); ?>>
                            <?php echo $rd['icon'] . ' مثل ' . esc_html($rd['label']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:700;color:#475569;margin-bottom:5px">شناسه انگلیسی (اختیاری)</label>
                    <input type="text" name="slug" placeholder="shop_manager — خالی = خودکار" dir="ltr"
                           style="width:100%;padding:9px 12px;border:1.5px solid #e2e8f0;border-radius:9px;font-size:13px;direction:ltr">
                </div>
            </div>

            <div style="margin-bottom:16px">
                <label style="display:block;font-size:12px;font-weight:700;color:#475569;margin-bottom:5px">توضیح کوتاه (اختیاری)</label>
                <input type="text" name="desc" placeholder="این نقش چه کاری انجام می‌دهد؟"
                       style="width:100%;padding:9px 12px;border:1.5px solid #e2e8f0;border-radius:9px;font-size:13px;font-family:'Vazirmatn',Tahoma,sans-serif">
            </div>

            <div style="margin-bottom:6px">
                <label style="display:block;font-size:12.5px;font-weight:700;color:#334155;margin-bottom:9px">🔌 به این افزونه‌ها دسترسی داشته باشد:</label>
                <?php if ( empty($plugins) ) : ?>
                    <p style="font-size:12px;color:#94a3b8">افزونه فعالی برای انتخاب نیست.</p>
                <?php else : ?>
                <div class="al-checkboxes">
                    <?php foreach ( $plugins as $pf ):
                        $pd   = get_plugin_data( WP_PLUGIN_DIR . '/' . $pf, false, false );
                        $name = $pd['Name'] ?: basename($pf,'.php');
                    ?>
                    <label class="al-checkbox-label" style="--c:#0ea5e9" onclick="this.classList.toggle('checked')">
                        <input type="checkbox" name="plugins[]" value="<?php echo esc_attr($pf); ?>">
                        🔌 <?php echo esc_html($name); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <button type="submit" class="al-btn-save">➕ ساخت نقش</button>
        </form>
    </div>

    <!-- لیست نقش‌های سفارشی -->
    <div class="al-panel" style="padding:22px">
        <div class="al-panel-head" style="padding:0;border:0;margin-bottom:16px">
            <h2>🏷️ نقش‌های سفارشی شما</h2>
            <p>فقط نقش‌هایی که خودتان ساخته‌اید قابل حذف‌اند. نقش‌های پیش‌فرض وردپرس ثابت هستند.</p>
        </div>
        <?php if ( empty($custom_roles) ) : ?>
            <div class="al-no-plugins">هنوز نقش سفارشی نساخته‌اید.</div>
        <?php else : ?>
            <?php foreach ( $custom_roles as $rslug => $rr ):
                $rr  = array_merge(['label'=>$rslug,'icon'=>'👤','color'=>'#0ea5e9','desc'=>''],(array)$rr);
                $cnt = count( get_users(['role'=>$rslug,'fields'=>'ID']) );
            ?>
            <div class="al-plugin-card" style="border-right-color:<?php echo esc_attr($rr['color']); ?>">
                <div>
                    <div class="al-plugin-card-name"><?php echo $rr['icon'].' '.esc_html($rr['label']); ?></div>
                    <div class="al-plugin-card-file"><?php echo esc_html($rslug).' — '.(int)$cnt.' کاربر'.($rr['desc']? ' — '.esc_html($rr['desc']) : ''); ?></div>
                </div>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                      onsubmit="return confirm('این نقش حذف شود؟ کاربرانش به «عضو عادی» منتقل می‌شوند.')">
                    <?php wp_nonce_field('al_delete_role'); ?>
                    <input type="hidden" name="action" value="al_delete_role">
                    <input type="hidden" name="slug"   value="<?php echo esc_attr($rslug); ?>">
                    <button type="submit" class="al-btn" style="background:#ef4444">🗑️ حذف</button>
                </form>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- مدیریت و بازنشانیِ تک‌تکِ نقش‌ها -->
    <div class="al-panel" style="padding:22px;margin-top:18px">
        <div class="al-panel-head" style="padding:0;border:0;margin-bottom:16px">
            <h2>🛠️ مدیریت دسترسی نقش‌ها</h2>
            <p><?php echo al_woocommerce_active() ? 'دسترسی کامل ووکامرس رو به یک نقش بدید/ازش بگیرید، یا هر نقش رو به حالت پیش‌فرض (قبل از هر تغییری که با readylock رویش داده‌اید) برگردونید.' : 'هر نقش رو در صورت نیاز به حالت پیش‌فرض (قبل از هر تغییری که با readylock رویش داده‌اید) برگردونید.'; ?></p>
        </div>
        <?php foreach ( $roles as $rslug => $r ) :
            if ( in_array( $rslug, [ 'administrator', 'shop_manager' ], true ) ) continue;
            $has_woo = al_role_has_woo_access( $rslug );
        ?>
        <div class="al-plugin-card" style="border-right-color:<?php echo esc_attr($r['color']); ?>">
            <div>
                <div class="al-plugin-card-name"><?php echo $r['icon'].' '.esc_html($r['label']); ?></div>
                <div class="al-plugin-card-file"><?php echo $has_woo ? '✅ دسترسی کامل ووکامرس دارد' : '— دسترسی ووکامرس ندارد'; ?></div>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap">
            <?php if ( al_woocommerce_active() ) : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('al_toggle_woo_access'); ?>
                <input type="hidden" name="action" value="al_toggle_woo_access">
                <input type="hidden" name="slug" value="<?php echo esc_attr($rslug); ?>">
                <input type="hidden" name="mode" value="<?php echo $has_woo ? 'revoke' : 'grant'; ?>">
                <button type="submit" class="al-btn" style="background:<?php echo $has_woo ? '#ef4444' : '#16a34a'; ?>">
                    <?php echo $has_woo ? '🚫 حذف دسترسی ووکامرس' : '🛒 افزودن دسترسی کامل ووکامرس'; ?>
                </button>
            </form>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                  onsubmit="return confirm('این نقش به حالت پیش‌فرض برگردد؟<?php echo isset($custom_roles[$rslug]) ? ' (نقش سفارشی است — کامل حذف می‌شود و کاربرانش عضو عادی می‌شوند)' : ''; ?>')">
                <?php wp_nonce_field('al_reset_role'); ?>
                <input type="hidden" name="action" value="al_reset_role">
                <input type="hidden" name="slug" value="<?php echo esc_attr($rslug); ?>">
                <button type="submit" class="al-btn" style="background:#64748b">↺ بازنشانی</button>
            </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- ══ TAB: SCOPES ══ -->
    <?php elseif ( $tab === 'scopes' ) : ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('al_scope_access'); ?>
        <input type="hidden" name="action" value="al_save_scope_access">

        <div style="margin-bottom:16px">
            <button type="submit" class="al-btn-save">💾 ذخیره همه</button>
        </div>

        <?php foreach ( al_access_scopes() as $gkey => $group ) : ?>
        <div class="al-panel" style="padding:22px;margin-bottom:18px">
            <div class="al-panel-head" style="padding:0;border:0;margin-bottom:16px">
                <h2><?php echo $group['icon'].' '.esc_html($group['label']); ?></h2>
                <?php if ( $gkey === 'woocommerce' && ! al_is_plugin_file_active('woocommerce/woocommerce.php') ) : ?>
                <p style="color:#ef4444;font-weight:600">⚠️ پیش‌نیاز: ووکامرس روی این سایت غیرفعاله — تا فعالش نکنید، هیچ‌کدام از تیک‌های این بخش اثری ندارند.</p>
                <?php endif; ?>
            </div>
            <?php foreach ( $group['items'] as $ikey => $item ) : ?>
            <div class="al-plugin-card" style="<?php echo ! empty($item['dangerous']) ? 'border-right-color:#ef4444' : ''; ?>">
                <div>
                    <div class="al-plugin-card-name"><?php echo $item['icon'].' '.esc_html($item['label']); ?><?php echo ! empty($item['dangerous']) ? ' <span style="color:#ef4444;font-size:11px;font-weight:700">⚠️ حساس</span>' : ''; ?></div>
                    <?php if ( ! empty($item['note']) ) : ?>
                    <div class="al-plugin-card-file" style="color:<?php echo ! empty($item['dangerous']) ? '#ef4444' : '#94a3b8'; ?>"><?php echo esc_html($item['note']); ?></div>
                    <?php endif; ?>
                </div>
                <div class="al-checkboxes">
                <?php foreach ( $roles as $rslug => $r ) :
                    if ( $rslug === 'administrator' ) continue;
                    $checked = al_role_has_scope_item( $rslug, $item['caps'] );
                ?>
                    <label class="al-checkbox-label <?php echo $checked ? 'checked' : ''; ?>"
                           style="--c:<?php echo ! empty($item['dangerous']) ? '#ef4444' : esc_attr($r['color']); ?>"
                           onclick="this.classList.toggle('checked')">
                        <input type="checkbox" name="scope[<?php echo esc_attr($gkey); ?>][<?php echo esc_attr($ikey); ?>][]"
                               value="<?php echo esc_attr($rslug); ?>" <?php checked($checked); ?>>
                        <?php echo $r['icon'].' '.esc_html($r['label']); ?>
                    </label>
                <?php endforeach; ?>
                </div>
                <button type="submit" class="al-btn" style="grid-column:1 / -1;justify-self:start;margin-top:6px;background:#00b0a4">💾 ذخیره همین مورد</button>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>

        <button type="submit" class="al-btn-save">💾 ذخیره محورهای دسترسی</button>
    </form>

    <!-- افزونه‌های نصب‌شده، دسته‌بندی‌شده زیر همین ۳ محور -->
    <?php if ( ! empty($plugins) ) :
        $plugin_meta = [];
        foreach ( $plugins as $pf ) {
            $pd = get_plugin_data( WP_PLUGIN_DIR . '/' . $pf, false, false );
            $plugin_meta[ $pf ] = $pd['Name'] ?: basename( $pf, '.php' );
        }
    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('al_plugin_access'); ?>
        <input type="hidden" name="action" value="al_save_plugin_access">
        <input type="hidden" name="redirect_tab" value="scopes">

        <div style="margin-bottom:16px">
            <button type="submit" class="al-btn-save">💾 ذخیره همه</button>
        </div>

        <?php foreach ( al_access_scopes() as $gkey => $group ) :
            $group_plugins = array_filter( $plugin_meta, function ( $name, $pf ) use ( $gkey ) {
                return al_plugin_category( $pf, $name ) === $gkey;
            }, ARRAY_FILTER_USE_BOTH );
            if ( empty( $group_plugins ) ) continue;
        ?>
        <div class="al-panel" style="padding:22px;margin-bottom:18px">
            <div class="al-panel-head" style="padding:0;border:0;margin-bottom:16px">
                <h2><?php echo $group['icon'].' افزونه‌های '.esc_html($group['label']); ?></h2>
                <p>افزونه‌هایی که حدس زده‌ایم به این محور مربوطند — با دراپ‌داون کنار هرکدام می‌توانید دسته‌اش را عوض کنید.</p>
            </div>
            <?php foreach ( $group_plugins as $pf => $name ) :
                $current = $plugin_access[ $pf ] ?? [ 'administrator' ];
                $lock    = al_plugin_lock_reason( $pf );
                $prereq  = al_plugin_prereq_warning( $pf, $name );
                $license = al_plugin_license_hint( $pf );
            ?>
            <div class="al-plugin-card" style="<?php echo ( $lock || $prereq ) ? 'border-right-color:#ef4444' : ''; ?>">
                <div>
                    <div class="al-plugin-card-name"><?php echo esc_html($name); ?></div>
                    <div class="al-plugin-card-file">
                        <?php echo esc_html($pf); ?>
                        <select name="c_<?php echo md5($pf); ?>" style="margin-right:8px;font-size:11px;padding:2px 4px">
                            <?php foreach ( al_access_scopes() as $ok => $og ) : ?>
                            <option value="<?php echo esc_attr($ok); ?>" <?php selected($ok, $gkey); ?>><?php echo $og['icon'].' '.esc_html($og['label']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ( $prereq ) : ?>
                    <div class="al-plugin-card-file" style="color:#ef4444">⚠️ پیش‌نیاز: «<?php echo esc_html($prereq); ?>» غیرفعاله.</div>
                    <?php endif; ?>
                    <?php if ( $lock === 'manage_options' ) : ?>
                    <div class="al-plugin-card-file" style="color:#f59e0b">🔓 قفل با manage_options — تیک، فقط برای همین افزونه دسترسی می‌ده.</div>
                    <?php elseif ( $lock ) : ?>
                    <div class="al-plugin-card-file" style="color:#ef4444">🔒 قفل — فقط با «<?php echo esc_html($lock); ?>» کار می‌کند، فقط مدیر کل می‌بیندش.</div>
                    <?php endif; ?>
                    <?php if ( $license ) : ?>
                    <div class="al-plugin-card-file" style="color:#008f86">ℹ️ برای لایسنس/آپدیت به «<?php echo esc_html($license); ?>» هم نیاز داره.</div>
                    <?php endif; ?>
                </div>
                <div class="al-checkboxes">
                <?php foreach ( $roles as $rslug => $r ) :
                    $checked = in_array( $rslug, (array) $current, true );
                ?>
                    <label class="al-checkbox-label <?php echo $checked ? 'checked' : ''; ?>" style="--c:<?php echo esc_attr($r['color']); ?>" onclick="this.classList.toggle('checked')">
                        <input type="checkbox" name="p_<?php echo md5($pf); ?>[]" value="<?php echo esc_attr($rslug); ?>" <?php checked($checked); ?>>
                        <?php echo $r['icon'].' '.esc_html($r['label']); ?>
                    </label>
                <?php endforeach; ?>
                </div>
                <button type="submit" class="al-btn" style="grid-column:1 / -1;justify-self:start;margin-top:6px;background:#00b0a4">💾 ذخیره همین افزونه</button>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>

        <button type="submit" class="al-btn-save">💾 ذخیره افزونه‌های این محورها</button>
    </form>
    <?php endif; ?>

    <!-- ══ TAB: CLEANUP ══ -->
    <?php elseif ( $tab === 'cleanup' ) : ?>
    <div class="al-panel" style="padding:22px">
        <div class="al-panel-head" style="padding:0;border:0;margin-bottom:16px">
            <h2>🧹 پاکسازی منوی پیشخوان</h2>
            <p>هر آیتمی که این‌جا تیک بزنید، از سایدبار پیشخوان برای همه‌ی نقش‌ها کاملاً مخفی می‌شود — هیچ‌چیزی حذف نمی‌شود، فقط پنهان می‌شود؛ هر وقت تیکش را بردارید، همان لحظه برمی‌گردد. پیش‌فرض: مدیر کل از این پاکسازی مستثناست، مگر تیکِ پایین رو بزنید.</p>
        </div>
        <?php
        $known_items = get_option( 'al_known_menu_items', [] );
        $hidden_items = get_option( 'al_hidden_menu_items', [] );
        ?>
        <?php if ( empty($known_items) ) : ?>
        <div class="al-no-plugins">هنوز فهرست منو ثبت نشده — یک‌بار به‌عنوان مدیر کل صفحه‌ای از پیشخوان را باز کنید تا فهرست ساخته شود.</div>
        <?php else : ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('al_hidden_menu'); ?>
            <input type="hidden" name="action" value="al_save_hidden_menu">

            <label class="al-checkbox-label <?php echo get_option('al_cleanup_for_admin') ? 'checked' : ''; ?>" style="--c:#00b0a4;margin-bottom:16px" onclick="this.classList.toggle('checked')">
                <input type="checkbox" name="cleanup_for_admin" value="1" <?php checked( (bool) get_option('al_cleanup_for_admin') ); ?>>
                👑 برای خودِ من (مدیر کل) هم اعمال شود — فقط برای مرتب‌کردنِ ظاهرِ پیشخوان، نه امنیت؛ منوی readylock همیشه برای شما باز می‌ماند.
            </label>

            <div style="margin-bottom:16px">
                <button type="submit" class="al-btn-save">💾 ذخیره همه</button>
            </div>

            <div class="al-checkboxes">
            <?php foreach ( $known_items as $slug => $title ) :
                $checked = in_array( $slug, $hidden_items, true );
            ?>
                <label class="al-checkbox-label <?php echo $checked ? 'checked' : ''; ?>" style="--c:#ef4444" onclick="this.classList.toggle('checked')">
                    <input type="checkbox" name="hidden_items[]" value="<?php echo esc_attr($slug); ?>" <?php checked($checked); ?>>
                    🚫 <?php echo esc_html($title); ?>
                </label>
            <?php endforeach; ?>
            </div>
            <button type="submit" class="al-btn-save" style="margin-top:16px">💾 ذخیره پاکسازی</button>
        </form>
        <?php endif; ?>
    </div>

    <?php endif; ?>

    <div class="al-footer">
        <span>ماژول مدیریت دسترسی دات‌کالا</span>
        <a href="https://readystudio.ir" target="_blank" rel="noopener noreferrer">readystudio.ir</a>
        <span>•</span>
        <span>توسعه‌دهنده: ردی استودیو</span>
    </div>

    </div><!-- .al-wrap -->
    </body>
    </html>
    <?php
}

endif; // AL_readylock_LOADED
