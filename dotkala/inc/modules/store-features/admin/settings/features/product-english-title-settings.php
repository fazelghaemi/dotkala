<?php
/**
 * Product English Title Feature Settings
 * 
 * @package BebanStore
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

return array(
    'id' => 'product_english_title',
    'name' => 'اسم انگلیسی محصولات',
    'description' => 'افزودن و نمایش اسم انگلیسی برای محصولات',
    'has_settings' => true,
    'has_pro_settings' => true,
    
    // اطلاعات المان المنتور
    'elementor_widget' => array(
        'widget_file' => 'product-english-title-elementor.php',
        'widget_class' => 'Product_English_Title_Elementor_Widget',
        'widget_name' => 'readystore_product_english_title',
        'title' => __('المان المنتور اسم انگلیسی محصول', 'readystore'),
        'description' => __('از این المان در ویرایشگر المنتور برای نمایش اسم انگلیسی محصول استفاده کنید', 'readystore')
    ),
    
    'settings' => array(
        // ========== تب استایل ==========
        
        'color' => array(
            'tab' => 'style',
            'type' => 'color',
            'label' => __('رنگ متن', 'readystore'),
            'default' => '#000000'
        ),
        'font_size' => array(
            'tab' => 'style',
            'type' => 'number',
            'label' => __('اندازه فونت', 'readystore'),
            'default' => '16',
            'min' => '8',
            'max' => '72',
            'step' => '1'
        )
    ),
    
    // ========== تنظیمات نسخه Pro ==========
    'pro_only_settings' => array(
        
        // گروه تنظیمات المان المنتور
        'elementor_widget_section' => array(
            'type' => 'section_header',
            'tab' => 'pro',
            'title' => __('المان المنتور', 'readystore'),
            'description' => __('تنظیمات المان المنتور اسم انگلیسی محصول', 'readystore')
        ),
        'enable_elementor_widget' => array(
            'tab' => 'pro',
            'type' => 'checkbox',
            'label' => __('فعال‌سازی المان المنتور', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('با فعال کردن این گزینه، المان المنتور اسم انگلیسی محصول در ویرایشگر المنتور در دسترس خواهد بود', 'readystore')
                )
            ),
            'default' => false,
            'sanitize_callback' => 'rest_sanitize_boolean',
            'pro' => true
        )
    )
);

