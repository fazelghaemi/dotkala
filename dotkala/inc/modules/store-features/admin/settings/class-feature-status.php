<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * کلاس مدیریت وضعیت ویژگی‌ها و فیلدها
 */
class BebanStore_Feature_Status {
    /**
     * وضعیت‌های تعریف شده
     */
    private static $statuses = array(
        'coming_soon' => array(
            'text' => 'به زودی',
            'class' => 'coming-soon',
            'color' => '#f0ad4e',
            'icon' => 'clock'
        ),
        'deprecated' => array(
            'text' => 'منسوخ شده',
            'class' => 'deprecated',
            'color' => '#d9534f',
            'icon' => 'close'
        ),
        'beta' => array(
            'text' => 'نسخه آزمایشی',
            'class' => 'beta',
            'color' => '#5bc0de',
            'icon' => 'message'
        ),
        'pro' => array(
            'text' => '',
            'class' => 'pro',
            'color' => '#ff6b6b',
            'icon' => 'star',
            'tooltip' => 'این ویژگی فقط در نسخه Pro در دسترس است.'
        ),
        'freemium' => array(
            'text' => '',
            'class' => 'freemium',
            'color' => '#f4b400',
            'icon' => 'settings',
            'tooltip' => 'این ویژگی شامل تنظیمات اختصاصی نسخه Pro است.'
        )
    );

    /**
     * Get status badge HTML
     * 
     * @param string $status Status key
     * @return string HTML badge
     */
    public static function get_status_badge($status) {
        if (!isset(self::$statuses[$status])) {
            return '';
        }

        $status_data = self::$statuses[$status];
        $icon = dotkala_icon($status_data['icon']);

        $tooltip_text = isset($status_data['tooltip']) ? $status_data['tooltip'] : $status_data['text'];
        
        $label = trim(esc_html($status_data['text']));
        $text_html = $label !== '' ? ' ' . $label : '';

        return sprintf(
            '<span class="readystore-badge readystore-status-%s" data-tooltip="%s">%s%s</span>',
            esc_attr($status),
            esc_attr($tooltip_text),
            $icon,
            $text_html
        );
    }

    /**
     * اعمال وضعیت به فیلد
     */
    public static function apply_status_to_field($field, $status) {
        if (!isset(self::$statuses[$status])) {
            return $field;
        }

        $config = self::$statuses[$status];
        
        // اضافه کردن کلاس‌های وضعیت به wrapper
        $field['wrapper_class'] = isset($field['wrapper_class']) ? $field['wrapper_class'] . ' ' : '';
        $field['wrapper_class'] .= 'readystore-status-' . $config['class'];

        // غیرفعال کردن فیلد اگر وضعیت coming_soon یا deprecated باشد
        if (in_array($status, array('coming_soon', 'deprecated'))) {
            $field['disabled'] = true;
        }

        // اضافه کردن برچسب وضعیت به برچسب فیلد
        if (isset($field['label'])) {
            $field['label'] = $field['label'] . ' ' . self::get_status_badge($status);
        }

        return $field;
    }

    /**
     * اعمال وضعیت به ویژگی
     */
    public static function apply_status_to_feature($feature_id, $status) {
        if (!isset(self::$statuses[$status])) {
            return;
        }

        $config = self::$statuses[$status];
        
        // اضافه کردن کلاس وضعیت به ردیف ویژگی
        add_filter('readystore_feature_row_class', function($classes, $id) use ($feature_id, $config) {
            if ($id === $feature_id) {
                $classes[] = 'readystore-status-' . $config['class'];
            }
            return $classes;
        }, 10, 2);

        // اضافه کردن برچسب وضعیت به عنوان ویژگی
        add_filter('readystore_feature_status', function($status_badge, $id) use ($feature_id, $status) {
            if ($id === $feature_id) {
                return self::get_status_badge($status);
            }
            return $status_badge;
        }, 10, 2);
    }

    /**
     * دریافت وضعیت ویژگی
     * 
     * @param string $feature_id شناسه ویژگی
     * @return string وضعیت ویژگی
     */
    public static function get_feature_status($feature_id) {
        $factory = new BebanStore_Feature_Settings_Factory();
        $feature_settings = $factory->get_settings($feature_id);
        return isset($feature_settings['status']) ? $feature_settings['status'] : 'active';
    }
    
    /**
     * بررسی اینکه آیا چک‌باکس ویژگی باید فعال باشد
     * 
     * @param string $feature_id شناسه ویژگی
     * @return bool
     */
    public static function should_enable_checkbox($feature_id) {
        $status = self::get_feature_status($feature_id);
        
        // Check if Pro plugin is active for pro features
        if ($status === 'pro') {
            return apply_filters('readystore_pro_available', false);
        }
        
        // Pro features should not have enabled checkbox in free version
        return in_array($status, array('active', 'beta'));
    }
    
    /**
     * بررسی اینکه آیا ویژگی باید فعال باشد
     * 
     * @param string $feature_id شناسه ویژگی
     * @return bool
     */
    public static function should_enable_feature($feature_id) {
        $status = self::get_feature_status($feature_id);
        // Pro features should be enabled for display but not for functionality
        return in_array($status, array('active', 'beta', 'pro'));
    }
    
    /**
     * بررسی اینکه آیا دکمه تنظیمات باید نمایش داده شود
     * 
     * @param string $feature_id شناسه ویژگی
     * @return bool
     */
    public static function should_show_settings_button($feature_id) {
        $status = self::get_feature_status($feature_id);
        
        // Check if Pro plugin is active for pro features
        if ($status === 'pro') {
            return apply_filters('readystore_pro_available', false);
        }
        
        // Pro features should not show settings button in free version
        return in_array($status, array('active', 'beta'));
    }
    
    /**
     * دریافت پیام وضعیت
     * 
     * @param string $status وضعیت
     * @return string پیام
     */
    public static function get_status_message($status) {
        $messages = array(
            'coming_soon' => 'این ویژگی در آپدیت های بعدی فعال می‌شود',
            'pro' => 'این ویژگی فقط در نسخه Pro در دسترس است',
            'deprecated' => 'این ویژگی بدلایلی منسوخ شده است'
        );
        
        return isset($messages[$status]) ? $messages[$status] : '';
    }
    
    /**
     * دریافت badge PRO برای ویژگی‌های فعال پرو
     * 
     * @param bool $is_active آیا ویژگی فعال است؟
     * @return string HTML badge
     */
    public static function get_active_pro_badge($is_active = true) {
        $icon = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M16.7 18.98H7.30002C6.88002 18.98 6.41002 18.65 6.27002 18.25L2.13002 6.66999C1.54002 5.00999 2.23002 4.49999 3.65002 5.51999L7.55002 8.30999C8.20002 8.75999 8.94002 8.52999 9.22002 7.79999L10.98 3.10999C11.54 1.60999 12.47 1.60999 13.03 3.10999L14.79 7.79999C15.07 8.52999 15.81 8.75999 16.45 8.30999L20.11 5.69999C21.67 4.57999 22.42 5.14999 21.78 6.95999L17.74 18.27C17.59 18.65 17.12 18.98 16.7 18.98Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M6.5 22H17.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M9.5 14H14.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>';
        
        // تغییر tooltip بر اساس وضعیت فعال بودن
        $tooltip = $is_active 
            ? 'این ویژگی از نسخه Pro است' 
            : 'این ویژگی فقط در نسخه Pro در دسترس است';
        
        return sprintf(
            '<span class="readystore-badge readystore-status-pro" data-tooltip="%s">%s</span>',
            esc_attr($tooltip),
            $icon
        );
    }

    /**
     * دریافت badge ویژه تنظیمات Pro در ویژگی‌های رایگان
     *
     * @return string
     */
    public static function get_freemium_badge() {
        return self::get_status_badge('freemium');
    }
} 