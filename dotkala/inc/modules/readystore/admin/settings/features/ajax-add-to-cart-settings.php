<?php
/**
 * Ajax Add to Cart Feature Settings
 *
 * @package BebanStore
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

return array(
    'id' => 'ajax_add_to_cart',
    'name' => __('افزودن به سبد خرید با Ajax', 'readystore'),
    'description' => __('افزودن محصول به سبد خرید بدون بارگذاری مجدد صفحه', 'readystore'),
    'has_settings' => true,
    'has_pro_settings' => false,
    'settings' => array(
        
        // ========== تب محتوا ==========
        
        // گروه تنظیمات رفتاری
        'behavior_settings_section' => array(
            'type' => 'section_header',
            'tab' => 'content',
            'title' => __('تنظیمات رفتاری', 'readystore'),
            'description' => __('نوع انیمیشن و پیام‌های نمایشی را تنظیم کنید', 'readystore')
        ),
        'animation_type' => array(
            'tab' => 'content',
            'type' => 'select',
            'label' => __('نوع انیمیشن دکمه', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('نوع انیمیشن نمایشی هنگام کلیک روی دکمه افزودن به سبد خرید', 'readystore')
                )
            ),
            'default' => 'none',
            'options' => array(
                'none' => __('بدون انیمیشن', 'readystore'),
                'spinner' => __('اسپینر', 'readystore'),
                'text' => __('متن', 'readystore'),
                'dots' => __('نقطه‌ها', 'readystore')
            )
        ),
        'success_message_type' => array(
            'tab' => 'content',
            'type' => 'select',
            'label' => __('نوع پیام موفقیت', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('نوع پیامی که پس از افزودن موفقیت‌آمیز محصول به سبد خرید به کاربر نمایش داده می‌شود', 'readystore')
                )
            ),
            'default' => 'no_message',
            'options' => array(
                'no_message' => __('بدون پیام', 'readystore'),
                'cart' => __('برو به سبد خرید', 'readystore'),
                'simple' => __('پیام ساده', 'readystore')
            )
        ),
        
        // ========== تب استایل ==========
        
        // گروه رنگ‌های لودر
        'loader_colors_section' => array(
            'type' => 'section_header',
            'tab' => 'style',
            'title' => __('رنگ‌های لودر', 'readystore'),
            'description' => __('رنگ‌های انیمیشن بارگذاری را تنظیم کنید', 'readystore')
        ),
        'loader_overlay_color' => array(
            'tab' => 'style',
            'type' => 'color',
            'label' => __('رنگ overlay لودر', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('رنگ پس‌زمینه انیمیشن لودر هنگام افزودن به سبد', 'readystore')
                )
            ),
            'default' => '#EF4056',
            'sanitize_callback' => 'sanitize_text_field'
        ),
        'loader_animation_color' => array(
            'tab' => 'style',
            'type' => 'color',
            'label' => __('رنگ انیمیشن لودر', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('رنگ انیمیشن بارگذاری هنگام افزودن به سبد', 'readystore')
                )
            ),
            'default' => '#ffffff',
            'sanitize_callback' => 'sanitize_text_field'
        )
    )
); 