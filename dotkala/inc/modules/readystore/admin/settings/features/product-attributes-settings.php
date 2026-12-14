<?php
/**
 * Product Attributes Feature Settings
 * 
 * @package BebanStore
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

return array(
    'id' => 'product_attributes',
    'name' => 'ویژگی‌های محصول',
    'description' => 'نمایش ویژگی‌های محصول در قالب گرید زیبا و کاربرپسند',
    'has_settings' => true,
    'has_pro_settings' => false,
    'settings' => array(
        
        // ========== تب محتوا ==========
        
        // گروه تنظیمات نمایش
        'display_settings_section' => array(
            'type' => 'section_header',
            'tab' => 'content',
            'title' => __('تنظیمات نمایش', 'readystore'),
            'description' => __('تعداد و نحوه نمایش ویژگی‌های محصول را تنظیم کنید', 'readystore')
        ),
        'max_attributes' => array(
            'tab' => 'content',
            'type' => 'number',
            'label' => __('حداکثر تعداد', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('حداکثر تعداد ویژگی‌هایی که در گرید نمایش داده می‌شوند (باقی ویژگی‌ها مخفی می‌مانند)', 'readystore')
                )
            ),
            'default' => 9,
            'min' => 1,
            'max' => 20,
            'required' => true
        ),
        
        // ========== تب استایل ==========
        
        // گروه رنگ‌بندی
        'colors_section' => array(
            'type' => 'section_header',
            'tab' => 'style',
            'title' => __('رنگ‌بندی', 'readystore'),
            'description' => __('رنگ‌های گرید ویژگی‌های محصول را تنظیم کنید', 'readystore')
        ),
        'background_color' => array(
            'tab' => 'style',
            'type' => 'color',
            'label' => __('رنگ پس‌زمینه', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('رنگ پس‌زمینه گرید ویژگی‌های محصول', 'readystore')
                )
            ),
            'default' => '#FAFBFB'
        ),
        'text_color' => array(
            'tab' => 'style',
            'type' => 'color',
            'label' => __('رنگ متن مقادیر', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('رنگ متن مقادیر ویژگی‌های محصول (مثل وزن، ابعاد و...)', 'readystore')
                )
            ),
            'default' => '#333333'
        ),
        'label_color' => array(
            'tab' => 'style',
            'type' => 'color',
            'label' => __('رنگ متن برچسب‌ها', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('رنگ متن نام ویژگی‌های محصول (مثل وزن، ابعاد و...)', 'readystore')
                )
            ),
            'default' => '#888888'
        )
    )
); 