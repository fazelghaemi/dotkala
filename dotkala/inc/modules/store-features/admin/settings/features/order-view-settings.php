<?php
if (!defined('ABSPATH')) {
    exit;
}

return array(
    'id' => 'order_view',
    'name' => 'طراحی صفحه سفارش',
    'description' => 'بهبود ظاهر صفحه جزئیات سفارش ووکامرس با استایل‌های مختلف',
    'has_settings' => true,
    'has_pro_settings' => false,
    'settings' => array(
        
        // ========== تب محتوا ==========
        
        // گروه تنظیمات ظاهر
        'appearance_settings_section' => array(
            'type' => 'section_header',
            'tab' => 'content',
            'title' => 'تنظیمات ظاهر صفحه',
            'description' => 'استایل و محل نمایش صفحه سفارش را تنظیم کنید'
        ),
        'style' => array(
            'tab' => 'content',
            'type' => 'select',
            'label' => 'نوع استایل',
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => 'انتخاب استایل نمایش جزئیات سفارش در صفحه سفارش'
                )
            ),
            'default' => 'style1',
            'options' => array(
                'style1' => 'استایل 1',
                // 'style2' => 'استایل 2'
            ),
            'sanitize_callback' => 'sanitize_key'
        ),
        'show_in_thank_you' => array(
            'tab' => 'content',
            'type' => 'checkbox',
            'label' => 'نمایش در صفحه تشکر',
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => 'با فعال کردن این گزینه، جزئیات سفارش با همین استایل در صفحه تشکر (بعد از تکمیل سفارش) نیز نمایش داده می‌شود'
                )
            ),
            'default' => false,
            'sanitize_callback' => 'rest_sanitize_boolean'
        )
    )
); 