<?php
if (!defined('ABSPATH')) {
    exit;
}

return array(
    'id' => 'your_savings',
    'name' => 'سود شما از خرید',
    'description' => 'نمایش کل سود و تخفیف کاربر در سبد خرید و صفحه تسویه با قابلیت شخصی‌سازی برچسب و نمایش درصد.',
    'has_settings' => true,
    'has_pro_settings' => true,
    
    // اطلاعات المان المنتور
    'elementor_widget' => array(
        'widget_file' => 'your-savings-elementor.php',
        'widget_class' => 'Your_Savings_Elementor_Widget',
        'widget_name' => 'readystore_product_savings',
        'title' => __('المان المنتور سود محصول', 'readystore'),
        'description' => __('از این المان در ویرایشگر المنتور برای نمایش سود محصول استفاده کنید', 'readystore')
    ),
    
    // تب روش استفاده (Help)
    'help' => array(
        'title' => 'راهنمای استفاده از نمایش سود در صفحه محصول',
        'content' => 'این ویژگی به شما امکان نمایش سود محصول را در صفحه محصول می‌دهد. شما می‌توانید سود را به صورت خودکار (قبل یا بعد از دکمه افزودن به سبد خرید) یا با استفاده از shortcode نمایش دهید. <strong>نکته مهم:</strong> این قابلیت فقط در نسخه حرفه‌ای دات‌کالا استور در دسترس است.'
    ),
    
    // تب Shortcode (روش استفاده)
    'shortcode' => array(
        'title' => 'شورتکد نمایش سود محصول',
        'shortcode' => '[beban_product_savings]',
        'description' => 'از این شورت‌کد برای نمایش سود محصول در هر جای صفحه استفاده کنید. می‌توانید شناسه محصول خاص را نیز مشخص کنید: <code>[beban_product_savings product_id="123"]</code><br><br><strong>توجه:</strong> این شورت‌کد فقط در نسخه حرفه‌ای دات‌کالا استور قابل استفاده است و نیاز به فعال بودن ویژگی «نمایش در صفحه محصول» دارد.'
    ),
    
    'settings' => array(
        
        // ========== تب محتوا ==========
        
        // گروه تنظیمات محتوا
        'content_settings_section' => array(
            'type' => 'section_header',
            'tab' => 'content',
            'title' => 'تنظیمات محتوا',
            'description' => 'متن و نحوه نمایش سود کاربر را تنظیم کنید'
        ),
        'savings_label' => array(
            'tab' => 'content',
            'type' => 'text',
            'label' => 'برچسب سود شما',
            'default' => 'سود شما از خرید:',
            'required' => true,
            'sanitize_callback' => 'sanitize_text_field'
        ),
        'show_percentage' => array(
            'tab' => 'content',
            'type' => 'checkbox',
            'label' => 'درصد سود',
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => 'با فعال کردن این گزینه، درصد سود (نسبت به قیمت اصلی) نیز در کنار مبلغ سود نمایش داده می‌شود'
                )
            ),
            'default' => false,
            'sanitize_callback' => 'rest_sanitize_boolean'
        ),
        
        // گروه محل‌های نمایش
        'display_locations_section' => array(
            'type' => 'section_header',
            'tab' => 'content',
            'title' => 'محل‌های نمایش',
            'description' => 'مشخص کنید سود کاربر در کدام صفحات نمایش داده شود'
        ),
        'show_in_cart' => array(
            'tab' => 'content',
            'type' => 'checkbox',
            'label' => 'نمایش در سبد خرید',
            'default' => false,
            'sanitize_callback' => 'rest_sanitize_boolean'
        ),
        'show_in_checkout' => array(
            'tab' => 'content',
            'type' => 'checkbox',
            'label' => 'نمایش در تسویه حساب',
            'default' => false,
            'sanitize_callback' => 'rest_sanitize_boolean'
        ),
        'show_in_order_details' => array(
            'tab' => 'content',
            'type' => 'checkbox',
            'label' => 'نمایش در جزئیات سفارش',
            'default' => false,
            'sanitize_callback' => 'rest_sanitize_boolean'
        ),
        
        // ========== تب استایل ==========
        
        // گروه رنگ‌بندی
        'style_colors_section' => array(
            'type' => 'section_header',
            'tab' => 'style',
            'title' => 'رنگ‌بندی',
            'description' => 'رنگ نمایش سود را تنظیم کنید'
        ),
        'savings_color' => array(
            'tab' => 'style',
            'type' => 'color',
            'label' => 'رنگ برچسب سود',
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => 'رنگ نمایش برچسب "سود شما از خرید"'
                )
            ),
            'default' => '#28a745',
            'sanitize_callback' => 'sanitize_hex_color'
        )
    ),
    
    // ========== تنظیمات نسخه Pro ==========
    'pro_only_settings' => array(
        
        // گروه تنظیمات صفحه محصول
        'product_page_section' => array(
            'type' => 'section_header',
            'tab' => 'pro',
            'title' => 'نمایش در صفحه محصول',
            'description' => 'تنظیمات نمایش سود در صفحه محصول '
        ),
        'show_in_product_page' => array(
            'tab' => 'pro',
            'type' => 'checkbox',
            'label' => 'نمایش در صفحه محصول',
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => 'با فعال کردن این گزینه، سود محصول در صفحه محصول نمایش داده می‌شود'
                )
            ),
            'default' => false,
            'sanitize_callback' => 'rest_sanitize_boolean',
            'pro' => true
        ),
        'product_page_position' => array(
            'tab' => 'pro',
            'type' => 'select',
            'label' => 'موقعیت نمایش',
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => 'مشخص کنید سود محصول در کجای صفحه محصول نمایش داده شود'
                )
            ),
            'default' => 'after',
            'options' => array(
                'before' => 'قبل از دکمه افزودن به سبد خرید',
                'after' => 'بعد از دکمه افزودن به سبد خرید',
                'shortcode' => 'فقط با shortcode (بدون نمایش خودکار)',
                'elementor' => 'المان المنتور'
            ),
            'sanitize_callback' => 'sanitize_text_field',
            'pro' => true
        ),
        'product_page_label' => array(
            'tab' => 'pro',
            'type' => 'text',
            'label' => 'برچسب قبل سود',
            'default' => 'سود شما از خرید:',
            'placeholder' => 'سود شما از خرید:',
            'sanitize_callback' => 'sanitize_text_field',
            'pro' => true,
            'conditions' => array(
                'hide_when' => array(
                    'product_page_position' => 'elementor'
                )
            )
        ),
        'product_page_label_after' => array(
            'tab' => 'pro',
            'type' => 'text',
            'label' => 'برچسب بعد سود',
            'default' => '',
            'placeholder' => 'متن دلخواه بعد از قیمت و سود',
            'sanitize_callback' => 'sanitize_text_field',
            'pro' => true,
            'conditions' => array(
                'hide_when' => array(
                    'product_page_position' => 'elementor'
                )
            )
        ),
        'show_percentage_product' => array(
            'tab' => 'pro',
            'type' => 'checkbox',
            'label' => 'نمایش درصد سود در صفحه محصول',
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => 'با فعال کردن این گزینه، درصد سود نیز در کنار مبلغ سود نمایش داده می‌شود'
                )
            ),
            'default' => false,
            'sanitize_callback' => 'rest_sanitize_boolean',
            'pro' => true,
            'conditions' => array(
                'hide_when' => array(
                    'product_page_position' => 'elementor'
                )
            )
        ),
        
        // گروه استایل صفحه محصول
        'product_page_style_section' => array(
            'type' => 'section_header',
            'tab' => 'pro',
            'title' => 'استایل نمایش در صفحه محصول',
            'description' => 'تنظیمات استایل و ظاهر نمایش سود در صفحه محصول',
            'conditions' => array(
                'hide_when' => array(
                    'product_page_position' => 'elementor'
                )
            )
        ),
        'product_page_background_color' => array(
            'tab' => 'pro',
            'type' => 'color',
            'label' => 'رنگ پس‌زمینه',
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => 'رنگ پس‌زمینه نمایش سود در صفحه محصول'
                )
            ),
            'default' => '#ee5a52',
            'sanitize_callback' => 'sanitize_text_field',
            'pro' => true,
            'conditions' => array(
                'hide_when' => array(
                    'product_page_position' => 'elementor'
                )
            )
        ),
        'product_page_text_color' => array(
            'tab' => 'pro',
            'type' => 'color',
            'label' => 'رنگ متن',
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => 'رنگ متن نمایش سود در صفحه محصول'
                )
            ),
            'default' => '#ffffff',
            'sanitize_callback' => 'sanitize_hex_color',
            'pro' => true,
            'conditions' => array(
                'hide_when' => array(
                    'product_page_position' => 'elementor'
                )
            )
        ),
        'product_page_padding_top_bottom' => array(
            'tab' => 'pro',
            'type' => 'number',
            'label' => 'فاصله داخلی بالا و پایین (px)',
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => 'فاصله داخلی از بالا و پایین (padding-top و padding-bottom)'
                )
            ),
            'default' => 6,
            'min' => 0,
            'max' => 50,
            'sanitize_callback' => 'absint',
            'pro' => true,
            'conditions' => array(
                'hide_when' => array(
                    'product_page_position' => 'elementor'
                )
            )
        ),
        'product_page_padding_left_right' => array(
            'tab' => 'pro',
            'type' => 'number',
            'label' => 'فاصله داخلی چپ و راست (px)',
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => 'فاصله داخلی از چپ و راست (padding-left و padding-right)'
                )
            ),
            'default' => 8,
            'min' => 0,
            'max' => 50,
            'sanitize_callback' => 'absint',
            'pro' => true,
            'conditions' => array(
                'hide_when' => array(
                    'product_page_position' => 'elementor'
                )
            )
        ),
        'product_page_border_radius' => array(
            'tab' => 'pro',
            'type' => 'number',
            'label' => 'نرمی گوشه‌ها (px)',
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => 'نرمی گوشه‌های نمایش سود (border-radius)'
                )
            ),
            'default' => 6,
            'min' => 0,
            'max' => 50,
            'sanitize_callback' => 'absint',
            'pro' => true,
            'conditions' => array(
                'hide_when' => array(
                    'product_page_position' => 'elementor'
                )
            )
        ),
        'product_page_font_size' => array(
            'tab' => 'pro',
            'type' => 'number',
            'label' => 'اندازه فونت (px)',
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => 'اندازه فونت نمایش سود در صفحه محصول'
                )
            ),
            'default' => 12,
            'min' => 10,
            'max' => 50,
            'sanitize_callback' => 'absint',
            'pro' => true,
            'conditions' => array(
                'hide_when' => array(
                    'product_page_position' => 'elementor'
                )
            )
        )
    )
); 