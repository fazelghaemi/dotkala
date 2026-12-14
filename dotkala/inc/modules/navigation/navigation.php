<?php
/**
 * Dotkala Feature: Dotkala Navigation
 * Plugin URI: https://readystudio.ir/
 * Description: Customizable navigation bars with display rules, visual icon picker and RTL support.
 * Version: 1.4.0
 * Author: ReadyStudio
 * Author URI: https://readystudio.ir/
 * Text Domain: seenav
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) { exit; }

final class SeeNav_Plugin {
    const VERSION = '1.4.0';
    const OPTION = 'seenav_menus';
    private static $rendered = array();

    public static function boot() {
        add_action('init', array(__CLASS__, 'maybe_upgrade_defaults'));
        add_action('admin_menu', array(__CLASS__, 'admin_menu'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'admin_assets'));
        add_action('admin_post_seenav_save', array(__CLASS__, 'save'));
        add_action('admin_post_seenav_delete', array(__CLASS__, 'delete'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'front_assets'));
        add_action('wp_footer', array(__CLASS__, 'auto_render'), 30);
        add_shortcode('seenav', array(__CLASS__, 'shortcode'));
    }

    public static function activate() {
        if (get_option(self::OPTION, null) !== null) { return; }
        add_option(self::OPTION, array('main' => array(
            'id' => 'main', 'name' => 'نویگیشن اصلی', 'enabled' => '1', 'auto_enabled' => '1', 'placement' => 'all',
            'preset' => 'floating', 'accent' => '#ff0755', 'surface' => '#ffffff', 'text' => '#30323d',
            'active' => 'bubble', 'motion' => 'rise', 'radius' => '18', 'width' => '560', 'offset' => '18', 'icon_size' => '23',
            'show_labels' => '1', 'hide_pages' => '', 'show_pages' => '', 'hide_types' => '',
            'audience' => 'all', 'items' => self::starter_items(),
        )));
        update_option('seenav_defaults_version', self::VERSION, false);
    }

    private static function starter_items() {
        $items = array(
            array('label'=>'خانه','action'=>'link','url'=>home_url('/'),'icon'=>'home'),
            array('label'=>'فروشگاه','action'=>'link','url'=>home_url('/shop'),'icon'=>'store'),
            array('label'=>'سبد خرید','action'=>'link','url'=>home_url('/cart'),'icon'=>'cart'),
            array('label'=>'بلاگ','action'=>'link','url'=>home_url('/blog'),'icon'=>'file'),
            array('label'=>'پنل کاربری','action'=>'link','url'=>home_url('/my-account'),'icon'=>'user'),
        );
        return array_map(function($item) {
            return array_merge(array('image'=>'','target'=>'','visibility'=>'all','hide_pages'=>'','badge'=>'','target_selector'=>'','menu_id'=>0), $item);
        }, $items);
    }

    public static function maybe_upgrade_defaults() {
        if (get_option(self::OPTION, null) === null) { self::activate(); return; }
        if (get_option('seenav_defaults_version') === self::VERSION) { return; }
        $menus = self::menus();
        if (isset($menus['main']['items']) && count($menus['main']['items']) === 5) {
            $labels = array_column($menus['main']['items'], 'label');
            $icons = array_column($menus['main']['items'], 'icon');
            $urls = array_map('untrailingslashit', array_column($menus['main']['items'], 'url'));
            $actions = array_map(function($item) { return $item['action'] ?? 'link'; }, $menus['main']['items']);
            $untouched = true;
            foreach ($menus['main']['items'] as $item) {
                if (!empty($item['image']) || !empty($item['badge']) || !empty($item['target']) || !empty($item['hide_pages']) || (!empty($item['visibility']) && $item['visibility'] !== 'all')) { $untouched = false; break; }
            }
            $old = array('خانه','فروشگاه','سبد خرید','جستجو','حساب من');
            $older = array('خانه','فروشگاه','سبد خرید','اعلانات','حساب من');
            $standard_urls = array_map('untrailingslashit', array(home_url('/'),home_url('/shop/'),home_url('/cart/'),'',home_url('/my-account/')));
            $older_urls = $standard_urls;
            $older_urls[3] = untrailingslashit(home_url('/notifications/'));
            if ($untouched && (($labels === $old && $icons === array('home','store','bag','search','user') && $urls === $standard_urls && $actions === array('link','link','link','search','link'))
                || ($labels === $older && $icons === array('home','store','bag','bell','user') && $urls === $older_urls && $actions === array('link','link','link','link','link')))) {
                $menus['main']['items'] = self::starter_items();
                if (!isset($menus['main']['motion'])) { $menus['main']['motion'] = 'rise'; }
                update_option(self::OPTION, $menus, false);
            }
        }
        update_option('seenav_defaults_version', self::VERSION, false);
    }

    private static function menus() {
        $menus = get_option(self::OPTION, array());
        if (!is_array($menus)) { return array(); }
        $defaults = self::defaults();
        foreach ($menus as $id => $menu) {
            if (!is_array($menu)) { unset($menus[$id]); continue; }
            $menus[$id] = wp_parse_args($menu, $defaults);
            $menus[$id]['id'] = (string) $id;
            if (!is_array($menus[$id]['items'])) { $menus[$id]['items'] = array(); }
        }
        return $menus;
    }

    private static function menu_id($value) {
        if (!is_scalar($value)) { return ''; }
        return substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string) $value), 0, 80);
    }

    private static function selected_menu_id($menus, $query) {
        if (isset($query['new']) && is_scalar($query['new']) && (string) $query['new'] === '1') { return ''; }
        $requested = self::menu_id($query['edit'] ?? '');
        if ($requested !== '' && isset($menus[$requested])) { return $requested; }
        return $menus ? array_key_first($menus) : '';
    }

    public static function icons() {
        static $icons = null;
        if ($icons !== null) { return $icons; }
        $icons = array(
            'home' => array('خانه','<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>'),
            'store' => array('فروشگاه','<path d="M3 9h18l-2-5H5L3 9Zm0 0v2a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0V9M5 14v6h14v-6M9 20v-5h6v5"/>'),
            'bag' => array('سبد خرید','<path d="M4 8h16l-1.2 12H5.2L4 8Zm4 0V6a4 4 0 0 1 8 0v2"/>'),
            'bell' => array('اعلان','<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/>'),
            'user' => array('کاربر','<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>'),
            'bookmark' => array('ذخیره‌ها','<path d="M6 3h12a1 1 0 0 1 1 1v17l-7-5-7 5V4a1 1 0 0 1 1-1Z"/>'),
            'heart' => array('علاقه‌مندی','<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/>'),
            'search' => array('جستجو','<circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/>'),
            'menu' => array('منو','<path d="M4 6h16M4 12h16M4 18h16"/>'),
            'grid' => array('دسته‌بندی','<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'),
            'message' => array('پیام','<path d="M4 4h16v13H8l-4 4V4Z"/>'),
            'phone' => array('تماس','<path d="M6 3 3 6c0 8.3 6.7 15 15 15l3-3-5-4-2.5 2.5a13 13 0 0 1-6-6L10 8 6 3Z"/>'),
            'calendar' => array('تقویم','<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/>'),
            'pin' => array('مکان','<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>'),
            'settings' => array('تنظیمات','<circle cx="12" cy="12" r="3"/><path d="M10 2h4l.6 2.4 2 1 2.3-.9 2 3.5-1.8 1.7v2.4l1.8 1.7-2 3.5-2.3-.9-2 1L14 21h-4l-.6-2.4-2-1-2.3.9-2-3.5 1.8-1.7v-2.4L3.1 9l2-3.5 2.3.9 2-1L10 2Z"/>'),
            'star' => array('ستاره','<path d="m12 2 3.1 6.3L22 9.3l-5 4.9 1.2 6.9L12 18l-6.2 3.1L7 14.2 2 9.3l6.9-1L12 2Z"/>'),
            'gift' => array('هدیه','<rect x="3" y="9" width="18" height="12" rx="1"/><path d="M2 9h20M12 9v12M12 9C6 9 5 7 6 5c1-2 5-1 6 4Zm0 0c6 0 7-2 6-4-1-2-5-1-6 4Z"/>'),
            'file' => array('نوشته','<path d="M6 2h8l5 5v15H6V2Zm8 0v6h5M9 13h7M9 17h7"/>'),
            'cart' => array('خرید','<path d="M2 4h2l2 12h13l2-9H5M8 21h.01M18 21h.01"/>'),
            'link' => array('لینک','<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-2 2M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l2-2"/>'),
        );
        foreach (glob(__DIR__ . '/assets/icons/*', GLOB_ONLYDIR) ?: array() as $folder) {
            foreach (glob($folder . '/*.svg') ?: array() as $file) {
                $relative = str_replace('\\', '/', substr($file, strlen(__DIR__ . '/assets/')));
                $key = 'asset_' . substr(sha1($relative), 0, 14);
                $icons[$key] = array(basename($folder) . ' / ' . pathinfo($file, PATHINFO_FILENAME), $relative);
            }
        }
        return $icons;
    }

    private static function svg($key) {
        $icons = self::icons();
        if (isset($icons[$key]) && strpos($key, 'asset_') === 0) {
            $url = dotkala_module_asset_url('assets/' . $icons[$key][1], __FILE__);
            return '<span class="seenav__asset" style="--sn-mask:url(&quot;' . esc_url($url) . '&quot;)" aria-hidden="true"></span>';
        }
        $path = isset($icons[$key]) ? $icons[$key][1] : $icons['link'][1];
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $path . '</svg>';
    }

    public static function admin_menu() {
        add_submenu_page('dotkala-settings', 'Dotkala Navigation', 'ناوبری', 'manage_options', 'seenav', array(__CLASS__, 'admin_page'), 58);
    }

    public static function admin_assets($hook) {
        $module = isset($_GET['module']) ? sanitize_key(wp_unslash($_GET['module'])) : '';
        $is_dotkala_module_page = 'toplevel_page_dotkala-settings' === $hook && in_array($module, array('dotkala-navigation-settings', 'dotkala-navigation', 'seenav'), true);
        if ($hook !== 'dotkala_page_seenav' && !$is_dotkala_module_page) { return; }
        wp_enqueue_media();
        wp_enqueue_style('seenav-admin', dotkala_module_asset_url('assets/admin.css', __FILE__), array(), self::VERSION);
        wp_enqueue_style('seenav-front', dotkala_module_asset_url('assets/front.css', __FILE__), array(), self::VERSION);
        wp_enqueue_script('seenav-admin', dotkala_module_asset_url('assets/admin.js', __FILE__), array(), self::VERSION, true);
    }

    public static function front_assets() {
        $enabled = false;
        foreach (self::menus() as $menu) { if ($menu['enabled'] === '1') { $enabled = true; break; } }
        if (!$enabled) { return; }
        wp_enqueue_style('seenav-front', dotkala_module_asset_url('assets/front.css', __FILE__), array(), self::VERSION);
        wp_enqueue_script('seenav-front', dotkala_module_asset_url('assets/front.js', __FILE__), array(), self::VERSION, true);
    }

    private static function ids($raw) {
        if (!is_scalar($raw)) { return array(); }
        $parts = preg_split('/[\s,،]+/u', (string) $raw);
        return array_values(array_unique(array_filter(array_map('absint', $parts))));
    }

    private static function choice($value, $allowed, $fallback) {
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private static function scalar_value($value) {
        return is_scalar($value) ? (string) $value : '';
    }

    private static function presets() {
        return array(
            'floating'=>'شناور','solid'=>'یکپارچه','pill'=>'کپسولی','dock'=>'داک','split'=>'برجسته',
            'line'=>'خطی','glass'=>'شیشه‌ای','outline'=>'دوردار','compact'=>'فشرده','island'=>'جزیره‌ای',
            'minimal'=>'مینیمال','elevated'=>'سایه‌دار','gradient'=>'گرادیان','dark'=>'تیره',
            'soft'=>'لطیف','neon'=>'نئون','framed'=>'قاب‌دار','ribbon'=>'نواری','liquidglass'=>'لیکویید گلس',
        );
    }

    private static function clean_url($url) {
        $url = trim(self::scalar_value($url));
        if ($url === '') { return ''; }
        if ($url[0] === '#') { return '#' . sanitize_title(substr($url, 1)); }
        if ($url[0] === '/' && substr($url, 0, 2) !== '//') { return esc_url_raw(home_url($url)); }
        return esc_url_raw($url, array('http', 'https', 'mailto', 'tel'));
    }

    private static function clean($raw, $id) {
        $menu = array(
            'id' => $id,
            'name' => sanitize_text_field(self::scalar_value($raw['name'] ?? 'نویگیشن')),
            'enabled' => !empty($raw['enabled']) ? '1' : '0',
            'auto_enabled' => !empty($raw['auto_enabled']) ? '1' : '0',
            'placement' => self::choice($raw['placement'] ?? '', array('mobile','all'), 'mobile'),
            'preset' => self::choice($raw['preset'] ?? '', array_keys(self::presets()), 'floating'),
            'accent' => sanitize_hex_color(self::scalar_value($raw['accent'] ?? '')) ?: '#ff0755',
            'surface' => sanitize_hex_color(self::scalar_value($raw['surface'] ?? '')) ?: '#ffffff',
            'text' => sanitize_hex_color(self::scalar_value($raw['text'] ?? '')) ?: '#30323d',
            'active' => self::choice($raw['active'] ?? '', array('bubble','tile','line','none'), 'bubble'),
            'motion' => self::choice($raw['motion'] ?? '', array('none','fade','rise','pop','sway'), 'rise'),
            'motion_speed' => (string) max(150, min(600, absint($raw['motion_speed'] ?? 320))),
            'radius' => (string) max(0, min(40, absint($raw['radius'] ?? 18))),
            'width' => (string) max(280, min(1200, absint($raw['width'] ?? 560))),
            'offset' => (string) max(0, min(80, absint($raw['offset'] ?? 18))),
            'icon_size' => (string) max(16, min(34, absint($raw['icon_size'] ?? 23))),
            'show_labels' => !empty($raw['show_labels']) ? '1' : '0',
            'hide_pages' => implode(',', self::ids($raw['hide_pages'] ?? '')),
            'show_pages' => implode(',', self::ids($raw['show_pages'] ?? '')),
            'hide_types' => implode(',', array_intersect(array_map('sanitize_key', array_filter((array) ($raw['hide_types'] ?? array()), 'is_scalar')), get_post_types(array('public' => true)))),
            'audience' => self::choice($raw['audience'] ?? '', array('all','logged_in','logged_out'), 'all'),
            'items' => array(),
        );
        foreach (array_slice((array) ($raw['items'] ?? array()), 0, 8) as $item) {
            if (!is_array($item)) { continue; }
            $label = sanitize_text_field(self::scalar_value($item['label'] ?? ''));
            $action = self::choice($item['action'] ?? 'link', array('link','search','menu_panel','scroll_top','share','trigger'), 'link');
            $url = $action === 'link' ? self::clean_url($item['url'] ?? '') : '';
            $target_selector = trim(sanitize_text_field(self::scalar_value($item['target_selector'] ?? '')));
            $menu_id = absint($item['menu_id'] ?? 0);
            if ($label === '' || ($action === 'link' && $url === '') || ($action === 'trigger' && $target_selector === '') || ($action === 'menu_panel' && !$menu_id)) { continue; }
            $menu['items'][] = array(
                'label' => $label,
                'action' => $action,
                'url' => $url,
                'target_selector' => $target_selector,
                'menu_id' => $menu_id,
                'badge' => function_exists('mb_substr') ? mb_substr(sanitize_text_field(self::scalar_value($item['badge'] ?? '')), 0, 12) : sanitize_text_field(self::scalar_value($item['badge'] ?? '')),
                'icon' => self::choice($item['icon'] ?? '', array_keys(self::icons()), 'link'),
                'image' => esc_url_raw(self::scalar_value($item['image'] ?? ''), array('http','https')),
                'target' => !empty($item['target']) ? '_blank' : '',
                'visibility' => self::choice($item['visibility'] ?? '', array('all','logged_in','logged_out'), 'all'),
                'hide_pages' => implode(',', self::ids($item['hide_pages'] ?? '')),
            );
        }
        return $menu;
    }

    public static function save() {
        if (!current_user_can('manage_options')) { wp_die('Access denied.'); }
        check_admin_referer('seenav_save');
        $raw = isset($_POST['seenav']) && is_array($_POST['seenav']) ? wp_unslash($_POST['seenav']) : array();
        $menus = self::menus();
        $id = self::menu_id($raw['id'] ?? '');
        $mode = $raw['mode'] ?? 'edit';
        if ($mode === 'edit') {
            if ($id === '' || !isset($menus[$id])) { wp_die('نویگیشن موردنظر پیدا نشد. صفحه را دوباره باز کنید.'); }
        } elseif ($mode === 'create' && $id === '') {
            do { $id = 'nav_' . strtolower(wp_generate_password(8, false, false)); } while (isset($menus[$id]));
        } else {
            wp_die('درخواست ذخیره نویگیشن معتبر نیست.');
        }
        $menus[$id] = self::clean($raw, $id);
        update_option(self::OPTION, $menus, false);
        wp_safe_redirect(add_query_arg(array('page'=>'seenav','edit'=>$id,'saved'=>1), admin_url('admin.php')));
        exit;
    }

    public static function delete() {
        if (!current_user_can('manage_options')) { wp_die('Access denied.'); }
        $id = self::menu_id($_POST['id'] ?? '');
        check_admin_referer('seenav_delete_' . $id);
        $menus = self::menus();
        if ($id === '' || !isset($menus[$id])) { wp_die('نویگیشن موردنظر پیدا نشد.'); }
        unset($menus[$id]);
        update_option(self::OPTION, $menus, false);
        wp_safe_redirect(add_query_arg(array('page'=>'seenav','deleted'=>1), admin_url('admin.php')));
        exit;
    }

    private static function defaults() {
        return array('id'=>'','name'=>'نویگیشن جدید','enabled'=>'1','auto_enabled'=>'1','placement'=>'all','preset'=>'floating','accent'=>'#ff0755','surface'=>'#ffffff','text'=>'#30323d','active'=>'bubble','motion'=>'rise','motion_speed'=>'320','radius'=>'18','width'=>'560','offset'=>'18','icon_size'=>'23','show_labels'=>'1','hide_pages'=>'','show_pages'=>'','hide_types'=>'','audience'=>'all','items'=>self::starter_items());
    }

    private static function auto_enabled($menu) {
        return $menu['placement'] !== 'none' && (!isset($menu['auto_enabled']) || $menu['auto_enabled'] === '1');
    }

    private static function input($name, $value, $type='text', $extra='') {
        echo '<input type="' . esc_attr($type) . '" name="seenav[' . esc_attr($name) . ']" value="' . esc_attr($value) . '" ' . $extra . '>';
    }

    private static function select($name, $value, $options) {
        echo '<select name="seenav[' . esc_attr($name) . ']">';
        foreach ($options as $key=>$label) { echo '<option value="' . esc_attr($key) . '" ' . selected($value, $key, false) . '>' . esc_html($label) . '</option>'; }
        echo '</select>';
    }

    private static function row($label, $description='') {
        echo '<div class="sn-field"><label>' . esc_html($label) . '</label>';
        if ($description) { echo '<small>' . esc_html($description) . '</small>'; }
    }

    private static function item_fields($item, $index) {
        $item = wp_parse_args($item, array('label'=>'','action'=>'link','url'=>'','target_selector'=>'','menu_id'=>0,'badge'=>'','icon'=>'home','image'=>'','target'=>'','visibility'=>'all','hide_pages'=>''));
        echo '<div class="sn-item" data-index="' . esc_attr($index) . '" draggable="true"><div class="sn-item-head"><span class="sn-grip" title="برای جابه‌جایی بکشید" aria-hidden="true">⋮⋮</span><strong class="sn-item-title">' . esc_html($item['label'] ?: 'آیتم جدید') . '</strong><button type="button" class="button-link-delete sn-remove">حذف</button></div><div class="sn-item-grid">';
        echo '<label><span>عملکرد دکمه</span><select class="sn-action" name="seenav[items][' . esc_attr($index) . '][action]">';
        foreach (array('link'=>'رفتن به لینک','search'=>'باز کردن جستجوی سایت','menu_panel'=>'باز کردن پنل منو','scroll_top'=>'بازگشت به بالای صفحه','share'=>'اشتراک‌گذاری صفحه','trigger'=>'کلیک روی عنصر سایت') as $key=>$label) {
            echo '<option value="' . esc_attr($key) . '" ' . selected($item['action'], $key, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select></label>';
        foreach (array('label'=>'نام آیتم','url'=>'لینک','target_selector'=>'انتخابگر CSS عنصر مقصد','badge'=>'نشان کوتاه (مثلاً جدید)','image'=>'آدرس تصویر آیکن','hide_pages'=>'مخفی در صفحه‌های (شناسه)') as $key=>$label) {
            $condition = $key === 'url' ? ' data-sn-field="link"' : ($key === 'target_selector' ? ' data-sn-field="trigger"' : '');
            echo '<label' . $condition . '><span>' . esc_html($label) . '</span><input type="text" name="seenav[items][' . esc_attr($index) . '][' . esc_attr($key) . ']" value="' . esc_attr($item[$key]) . '" ' . ($key === 'label' ? 'class="sn-label"' : ($key === 'image' ? 'class="sn-image-url"' : '')) . '>' . ($key === 'image' ? '<button type="button" class="sn-media button">انتخاب از رسانه</button>' : '') . '</label>';
        }
        echo '<label data-sn-field="menu_panel"><span>منوی وردپرس</span><select name="seenav[items][' . esc_attr($index) . '][menu_id]"><option value="">انتخاب منو</option>';
        foreach (wp_get_nav_menus() as $wp_menu) { echo '<option value="' . absint($wp_menu->term_id) . '" ' . selected($item['menu_id'], $wp_menu->term_id, false) . '>' . esc_html($wp_menu->name) . '</option>'; }
        echo '</select></label>';
        echo '<div class="sn-icon-field"><span>آیکن آماده</span><input type="hidden" class="sn-icon-value" name="seenav[items][' . esc_attr($index) . '][icon]" value="' . esc_attr($item['icon']) . '"><button type="button" class="sn-icon-open" aria-haspopup="dialog"><span class="sn-icon-current">' . self::svg($item['icon']) . '</span><span>انتخاب آیکن</span></button></div><label><span>نمایش آیتم</span><select name="seenav[items][' . esc_attr($index) . '][visibility]">';
        foreach (array('all'=>'همه','logged_in'=>'فقط کاربران واردشده','logged_out'=>'فقط مهمان‌ها') as $key=>$label) { echo '<option value="' . esc_attr($key) . '" ' . selected($item['visibility'], $key, false) . '>' . esc_html($label) . '</option>'; }
        echo '</select></label><label class="sn-check" data-sn-field="link"><input type="checkbox" name="seenav[items][' . esc_attr($index) . '][target]" value="1" ' . checked($item['target'], '_blank', false) . '> باز شدن در پنجره جدید</label></div></div>';
    }

    private static function icon_picker() {
        $icons = self::icons();
        $categories = array('پیش‌فرض'=>true);
        foreach ($icons as $key=>$icon) {
            if (strpos($key, 'asset_') === 0) { $categories[strtok($icon[0], '/')] = true; }
        }
        echo '<dialog class="sn-icon-dialog" id="sn-icon-picker" dir="rtl" aria-labelledby="sn-icon-title"><div class="sn-icon-dialog-head"><div><h3 id="sn-icon-title">انتخاب آیکن</h3><p>آیکن مناسب را از گالری انتخاب کنید.</p></div><button type="button" class="sn-icon-close" aria-label="بستن">×</button></div><div class="sn-icon-tools"><input type="search" class="sn-icon-filter" placeholder="جستجوی آیکن…" aria-label="جستجوی آیکن"><select class="sn-icon-category" aria-label="دسته آیکن"><option value="">همه دسته‌ها</option>';
        foreach ($categories as $category=>$unused) { echo '<option value="' . esc_attr($category) . '">' . esc_html($category) . '</option>'; }
        echo '</select></div><div class="sn-icon-grid">';
        foreach ($icons as $key=>$icon) {
            $category = strpos($key, 'asset_') === 0 ? strtok($icon[0], '/') : 'پیش‌فرض';
            echo '<button type="button" class="sn-icon-option" data-key="' . esc_attr($key) . '" data-category="' . esc_attr($category) . '" data-search="' . esc_attr($icon[0]) . '" title="' . esc_attr($icon[0]) . '" aria-label="' . esc_attr($icon[0]) . '"><span class="sn-icon-glyph">' . self::svg($key) . '</span></button>';
        }
        echo '</div><p class="sn-icon-empty" hidden>آیکنی پیدا نشد.</p></dialog>';
    }

    public static function admin_page() {
        $menus = self::menus();
        $id = self::selected_menu_id($menus, $_GET);
        $menu = isset($menus[$id]) ? wp_parse_args($menus[$id], self::defaults()) : self::defaults();
        $editing = isset($menus[$id]);
        echo '<div class="wrap sn-admin" dir="rtl"><header class="sn-top"><div class="sn-brand"><img src="' . esc_url(dotkala_admin_icon_url('Shopping, Ecommerce/shop.svg')) . '" alt=""/><div><span>DOTKALA / NAVIGATION</span><h1>ناوبری دات کالا</h1></div></div><a class="sn-new" href="' . esc_url(add_query_arg(array('page'=>'seenav','new'=>1), admin_url('admin.php'))) . '">+ نویگیشن جدید</a></header>';
        if (isset($_GET['saved'])) { echo '<div class="notice notice-success is-dismissible"><p>نویگیشن ذخیره شد.</p></div>'; }
        if (isset($_GET['deleted'])) { echo '<div class="notice notice-success is-dismissible"><p>نویگیشن حذف شد.</p></div>'; }
        echo '<div class="sn-layout"><aside class="sn-side"><div class="sn-side-title">نویگیشن‌ها <span>' . count($menus) . '</span></div>';
        foreach ($menus as $entry) { echo '<a class="sn-menu-link ' . ($entry['id'] === $id ? 'is-current' : '') . '" href="' . esc_url(add_query_arg(array('page'=>'seenav','edit'=>$entry['id']), admin_url('admin.php'))) . '"><span class="sn-menu-dot"></span><span>' . esc_html($entry['name']) . '<small>' . esc_html($entry['id']) . '</small></span></a>'; }
        if (!$menus) { echo '<p class="sn-empty">اولین نویگیشن خود را بسازید.</p>'; }
        echo '<div class="sn-side-footer"><a href="https://readystudio.ir/" target="_blank" rel="noopener noreferrer"><img src="' . esc_url(dotkala_module_asset_url('assets/developer-logo.svg', __FILE__)) . '" alt="دات‌کالا"/></a><p>توسعه‌دهندهٔ دات‌کالا: <a href="https://readystudio.ir/" target="_blank" rel="noopener noreferrer">ردی استودیو</a></p></div></aside>';
        echo '<main class="sn-main"><div class="sn-heading"><div><span class="sn-eyebrow">NAVIGATION BUILDER</span><h2>' . esc_html($editing ? $menu['name'] : 'نویگیشن جدید') . '</h2><p>آیتم‌ها، ظاهر و قوانین نمایش را از یک‌جا مدیریت کنید.</p></div><div class="sn-heading-actions"><span class="sn-status">' . ($menu['enabled'] === '1' ? '● فعال' : '○ غیرفعال') . '</span>';
        if ($editing) {
            echo '<form class="sn-delete-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '" onsubmit="return confirm(\'این نویگیشن حذف شود؟\')"><input type="hidden" name="action" value="seenav_delete"><input type="hidden" name="id" value="' . esc_attr($id) . '">';
            wp_nonce_field('seenav_delete_' . $id);
            echo '<button class="sn-delete" type="submit">حذف نویگیشن</button></form>';
        }
        echo '</div></div>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" id="sn-form"><input type="hidden" name="action" value="seenav_save"><input type="hidden" name="seenav[mode]" value="' . ($editing ? 'edit' : 'create') . '"><input type="hidden" name="seenav[id]" value="' . esc_attr($id) . '">';
        wp_nonce_field('seenav_save');
        echo '<div class="sn-columns"><div class="sn-editor">';
        echo '<section class="sn-card"><div class="sn-card-heading"><span class="sn-step">01</span><div><h3>مشخصات</h3><p>نام و محل نمایش نوار</p></div></div><div class="sn-fields">';
        self::row('نام نویگیشن'); self::input('name', $menu['name'], 'text', 'required maxlength="80"'); echo '</div>';
        self::row('نمایش خودکار در سایت','پس از روشن کردن، بدون کد کوتاه در پایین سایت نمایش داده می‌شود.'); echo '<label class="sn-toggle"><input type="checkbox" name="seenav[auto_enabled]" value="1" ' . checked(self::auto_enabled($menu), true, false) . '><span></span> روشن</label></div>';
        self::row('دستگاه‌های نمایش خودکار'); self::select('placement', $menu['placement'] === 'none' ? 'mobile' : $menu['placement'], array('mobile'=>'فقط موبایل','all'=>'همه دستگاه‌ها')); echo '</div>';
        self::row('وضعیت کلی','با خاموش کردن، کد کوتاه نیز نمایش داده نمی‌شود.'); echo '<label class="sn-toggle"><input type="checkbox" name="seenav[enabled]" value="1" ' . checked($menu['enabled'], '1', false) . '><span></span> فعال</label></div></div></section>';
        echo '<section class="sn-card"><div class="sn-card-heading"><span class="sn-step">02</span><div><h3>آیتم‌ها</h3><p>حداکثر ۸ آیتم؛ برای موبایل ۳ تا ۵ آیتم خواناتر است.</p></div></div><div id="sn-items">';
        foreach ($menu['items'] as $i=>$item) { self::item_fields($item, $i); }
        echo '</div><button type="button" class="sn-add" id="sn-add">+ افزودن آیتم</button></section>';
        echo '<section class="sn-card"><div class="sn-card-heading"><span class="sn-step">03</span><div><h3>ظاهر</h3><p>یک پایه انتخاب کنید و جزئیات را تغییر دهید.</p></div></div><div class="sn-preset-grid">';
        foreach (self::presets() as $key=>$label) {
            echo '<label class="sn-preset"><input type="radio" name="seenav[preset]" value="' . esc_attr($key) . '" ' . checked($menu['preset'], $key, false) . '><span class="sn-preset-art sn-art-' . esc_attr($key) . '"><i></i><i></i><i></i><i></i></span><span>' . esc_html($label) . '</span></label>';
        }
        echo '</div><div class="sn-fields sn-two">';
        foreach (array('accent'=>'رنگ تأکید','surface'=>'رنگ زمینه','text'=>'رنگ متن') as $key=>$label) { self::row($label); self::input($key, $menu[$key], 'color', 'class="sn-color"'); echo '</div>'; }
        self::row('حالت آیتم فعال'); self::select('active', $menu['active'], array('bubble'=>'دایره برجسته','tile'=>'پس‌زمینه','line'=>'خط زیرین','none'=>'فقط رنگ')); echo '</div>';
        self::row('موشن آیکن فعال'); self::select('motion', $menu['motion'], array('none'=>'بدون موشن','fade'=>'نمایان شدن','rise'=>'بالا آمدن','pop'=>'جهش نرم','sway'=>'چرخش ظریف')); echo '</div>';
        self::row('مدت موشن (میلی‌ثانیه)'); self::input('motion_speed', $menu['motion_speed'], 'number', 'min="150" max="600" step="10"'); echo '</div>';
        foreach (array('radius'=>'گردی گوشه‌ها','width'=>'عرض بیشینه','offset'=>'فاصله از پایین','icon_size'=>'اندازه آیکن') as $key=>$label) { self::row($label); self::input($key, $menu[$key], 'number', 'min="0"'); echo '</div>'; }
        self::row('برچسب‌ها'); echo '<label class="sn-toggle"><input type="checkbox" name="seenav[show_labels]" value="1" ' . checked($menu['show_labels'], '1', false) . '><span></span> نمایش نام آیتم‌ها</label></div></div></section>';
        echo '<section class="sn-card"><div class="sn-card-heading"><span class="sn-step">04</span><div><h3>قوانین نمایش</h3><p>شناسه صفحه‌ها را با ویرگول جدا کنید.</p></div></div><div class="sn-fields">';
        self::row('عدم نمایش در صفحه‌ها','برای نمونه: 12, 37, 91'); self::input('hide_pages', $menu['hide_pages']); echo '</div>';
        self::row('نمایش فقط در صفحه‌ها','خالی بماند تا در همه صفحه‌های مجاز نمایش داده شود.'); self::input('show_pages', $menu['show_pages']); echo '</div>';
        self::row('مخفی در نوع محتوا'); echo '<div class="sn-type-list">';
        $hidden_types = explode(',', $menu['hide_types']);
        foreach (get_post_types(array('public'=>true), 'objects') as $type) { echo '<label><input type="checkbox" name="seenav[hide_types][]" value="' . esc_attr($type->name) . '" ' . checked(in_array($type->name, $hidden_types, true), true, false) . '> ' . esc_html($type->labels->name) . '</label>'; }
        echo '</div></div>';
        self::row('مخاطب'); self::select('audience', $menu['audience'], array('all'=>'همه بازدیدکنندگان','logged_in'=>'فقط کاربران واردشده','logged_out'=>'فقط مهمان‌ها')); echo '</div></div></section>';
        echo '<div class="sn-actions"><button class="button button-primary sn-save" type="submit">ذخیره نویگیشن</button>';
        if ($editing) { echo '<code>[seenav id="' . esc_attr($id) . '"]</code>'; }
        echo '</div></div><aside class="sn-preview-col"><div class="sn-preview-sticky"><div class="sn-preview-title"><span>پیش‌نمایش</span><small>نمای موبایل</small></div><div class="sn-phone"><div class="sn-phone-top"><div class="sn-phone-dash"></div><div class="sn-phone-content"><div class="sn-skeleton sn-skeleton-short"></div><div class="sn-skeleton"></div><div class="sn-skeleton"></div><div class="sn-skeleton-card"></div></div></div><div class="sn-preview-bar">';
        echo self::markup($menu, true);
        echo '</div></div><p class="sn-preview-hint">پیش‌نمایش نهایی پس از ذخیره به‌روزرسانی می‌شود.</p>';
        if ($editing) { echo '<p class="sn-shortcode">کد کوتاه <code>[seenav id="' . esc_attr($id) . '"]</code></p>'; }
        echo '</div></aside></div></form>';
        echo '</main></div><template id="sn-item-template">'; self::item_fields(array(), '__INDEX__'); echo '</template>'; self::icon_picker(); echo '</div>';
    }

    private static function allowed($menu) {
        if (empty($menu['enabled'])) { return false; }
        if ($menu['audience'] === 'logged_in' && !is_user_logged_in()) { return false; }
        if ($menu['audience'] === 'logged_out' && is_user_logged_in()) { return false; }
        $page_id = self::current_page_id();
        if ($page_id && in_array($page_id, self::ids($menu['hide_pages']), true)) { return false; }
        $only = self::ids($menu['show_pages']);
        if ($only && !in_array($page_id, $only, true)) { return false; }
        if (is_singular() && in_array(get_post_type(), explode(',', $menu['hide_types']), true)) { return false; }
        return true;
    }

    private static function item_allowed($item) {
        $visibility = $item['visibility'] ?? 'all';
        if ($visibility === 'logged_in' && !is_user_logged_in()) { return false; }
        if ($visibility === 'logged_out' && is_user_logged_in()) { return false; }
        return !in_array(self::current_page_id(), self::ids($item['hide_pages'] ?? ''), true);
    }

    private static function current_page_id() {
        if (is_singular()) { return get_queried_object_id(); }
        if (is_home()) { return absint(get_option('page_for_posts')); }
        if (function_exists('is_shop') && is_shop()) { return absint(get_option('woocommerce_shop_page_id')); }
        return 0;
    }

    private static function is_active($url) {
        if (strpos($url, 'mailto:') === 0 || strpos($url, 'tel:') === 0 || strpos($url, '#') === 0) { return false; }
        if (is_search() || is_404()) { return false; }
        $home_host = wp_parse_url(home_url('/'), PHP_URL_HOST);
        $target_host = wp_parse_url($url, PHP_URL_HOST);
        if ($home_host !== $target_host) { return false; }
        $request = isset($GLOBALS['wp']->request) ? $GLOBALS['wp']->request : '';
        $current = trim((string) wp_parse_url(home_url('/' . ltrim($request, '/')), PHP_URL_PATH), '/');
        $target = trim((string) wp_parse_url($url, PHP_URL_PATH), '/');
        if ($target === trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/') && !is_front_page()) { return false; }
        return $current === $target;
    }

    private static function markup($menu, $preview=false) {
        $items = array_filter($menu['items'], function($item) use ($preview) { return is_array($item) && ($preview || self::item_allowed($item)); });
        if (!$items) { return ''; }
        $style = '--sn-accent:' . esc_attr($menu['accent']) . ';--sn-surface:' . esc_attr($menu['surface']) . ';--sn-text:' . esc_attr($menu['text']) . ';--sn-radius:' . absint($menu['radius']) . 'px;--sn-width:' . absint($menu['width']) . 'px;--sn-offset:' . absint($menu['offset']) . 'px;--sn-icon:' . absint($menu['icon_size']) . 'px;--sn-motion-duration:' . max(150, min(600, absint($menu['motion_speed'] ?? 320))) . 'ms;';
        $classes = 'seenav seenav--' . sanitize_html_class($menu['preset']) . ' seenav--active-' . sanitize_html_class($menu['active']) . ' seenav--motion-' . sanitize_html_class($menu['motion'] ?? 'rise');
        if (count($items) > 5) { $classes .= ' seenav--scrollable'; }
        if ($menu['show_labels'] !== '1') { $classes .= ' seenav--no-labels'; }
        if (!$preview && $menu['placement'] === 'mobile') { $classes .= ' seenav--mobile'; }
        if ($preview) { $classes .= ' seenav--preview'; }
        $html = '<nav class="' . esc_attr($classes) . '" style="' . $style . '" aria-label="' . esc_attr($menu['name']) . '" data-sn-home="' . esc_url(home_url('/')) . '" dir="rtl"><div class="seenav__inner">';
        $panels = '';
        $preview_active = false;
        foreach ($items as $index=>$item) {
            $item = wp_parse_args($item, array('label'=>'','action'=>'link','url'=>'','icon'=>'link','image'=>'','target'=>'','visibility'=>'all','hide_pages'=>'','badge'=>'','target_selector'=>'','menu_id'=>0));
            $action = $item['action'] ?? 'link';
            $active = $action === 'link' && ($preview ? !$preview_active : self::is_active($item['url']));
            if ($active && $preview) { $preview_active = true; }
            if ($action === 'link') {
                $html .= '<a class="seenav__item' . ($active ? ' is-active' : '') . '" href="' . esc_url($item['url']) . '"' . ($active ? ' aria-current="page"' : '') . ($item['target'] === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '') . ' aria-label="' . esc_attr($item['label']) . '">';
            } else {
                $html .= '<button type="button" class="seenav__item" data-sn-action="' . esc_attr($action) . '" data-sn-target="' . esc_attr($item['target_selector'] ?? '') . '" data-sn-panel="' . absint($index) . '"' . (in_array($action, array('search','menu_panel'), true) ? ' aria-haspopup="dialog"' : '') . ' aria-label="' . esc_attr($item['label']) . '">';
            }
            $html .= '<span class="seenav__icon">';
            $html .= $item['image'] ? '<img src="' . esc_url($item['image']) . '" alt="" loading="lazy">' : self::svg($item['icon']);
            if (!empty($item['badge'])) { $html .= '<span class="seenav__badge">' . esc_html($item['badge']) . '</span>'; }
            $html .= '</span><span class="seenav__label">' . esc_html($item['label']) . '</span>' . ($action === 'link' ? '</a>' : '</button>');
            if ($action === 'menu_panel' && !$preview && !empty($item['menu_id'])) {
                $list = wp_nav_menu(array('menu'=>absint($item['menu_id']),'echo'=>false,'fallback_cb'=>false,'container'=>false,'menu_class'=>'seenav__panel-list'));
                if ($list) { $panels .= '<template data-sn-panel="' . absint($index) . '">' . $list . '</template>'; }
            }
        }
        return $html . '</div>' . $panels . '</nav>';
    }

    public static function shortcode($atts) {
        $atts = shortcode_atts(array('id'=>'main'), $atts, 'seenav');
        $id = self::menu_id($atts['id']);
        $menus = self::menus();
        if (isset(self::$rendered[$id]) || !isset($menus[$id]) || !self::allowed($menus[$id])) { return ''; }
        $markup = self::markup($menus[$id]);
        if ($markup !== '') { self::$rendered[$id] = true; }
        return $markup;
    }

    public static function auto_render() {
        foreach (self::menus() as $id=>$menu) {
            if (!self::auto_enabled($menu) || isset(self::$rendered[$id]) || !self::allowed($menu)) { continue; }
            if ($menu['placement'] === 'mobile' && !wp_is_mobile()) { continue; }
            $markup = self::markup($menu);
            if ($markup === '') { continue; }
            echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '<div class="seenav-spacer' . ($menu['placement'] === 'mobile' ? ' seenav-spacer--mobile' : '') . '" aria-hidden="true"></div>';
            self::$rendered[$id] = true;
            break;
        }
    }
}

SeeNav_Plugin::boot();
