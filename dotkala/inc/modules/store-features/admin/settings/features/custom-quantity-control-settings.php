<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Quantity Control Feature Settings
 * 
 * @package BebanStore
 * @since 1.0.0
 */

return array(
    'id' => 'custom_quantity_control',
    'name' => __('دکمه‌های افزایش/کاهش محصول', 'readystore'),
    'description' => __('نمایش دکمه‌های + و - به جای فیلد عددی برای تغییر تعداد محصول', 'readystore'),
    'has_settings' => true,
    'has_pro_settings' => false,
    'settings' => array(
        
        // ========== تب محتوا ==========
        
        // گروه تنظیمات اصلی
        'main_settings_section' => array(
            'type' => 'section_header',
            'tab' => 'content',
            'title' => __('تنظیمات اصلی', 'readystore'),
            'description' => __('تنظیمات اولیه دکمه‌های افزایش و کاهش', 'readystore')
        ),
        'quantity_style' => array(
            'tab' => 'content',
            'type' => 'select',
            'label' => __('استایل کنترل تعداد', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('انتخاب استایل نمایش کنترل تعداد (در حال حاضر فقط استایل ۱ فعال است)', 'readystore')
                )
            ),
            'default' => 'style1',
            'options' => array(
                'style1' => __('استایل ۱', 'readystore')
            ),
            'sanitize_callback' => 'sanitize_text_field'
        ),
        'enable_trash_button' => array(
            'tab' => 'content',
            'type' => 'checkbox',
            'label' => __('فعال کردن دکمه سطل زباله', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('این گزینه باعث می‌شود که وقتی تعداد محصول به 1 می‌رسد، دکمه منفی به آیکون سطل زباله تبدیل شود تا کاربر بتواند محصول را از سبد خرید حذف کند.', 'readystore')
                ),
                array(
                    'type' => 'warning',
                    'text' => __('هشدار: اگر این ویژگی را فعال می‌کنید، حتماً پاپ‌آپ حذف محصول را از تب سبد خرید غیرفعال کنید تا از تداخل جلوگیری شود.', 'readystore')
                )
            ),
            'default' => false
        ),
        
        'remove_default_remove_button' => array(
            'tab' => 'content',
            'type' => 'checkbox',
            'label' => __('مخفی کردن دکمه حذف پیشفرض', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('با فعال‌سازی این گزینه، دکمه حذف پیش‌فرض ووکامرس از سبد خرید مخفی می‌شود و فقط دکمه سطل زباله کنترل تعداد کار می‌کند', 'readystore')
                )
            ),
            'default' => false
        ),
        
        // گروه تنظیمات پاپ‌آپ تأیید حذف
        'confirmation_settings_section' => array(
            'type' => 'section_header',
            'tab' => 'content',
            'title' => __('تنظیمات پاپ‌آپ تأیید حذف', 'readystore'),
            'description' => __('تنظیمات مربوط به پنجره تأیید حذف محصول', 'readystore')
        ),
        'enable_remove_confirmation' => array(
            'tab' => 'content',
            'type' => 'checkbox',
            'label' => __('تایید حذف', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('نمایش پنجره تایید قبل از حذف محصول با دکمه سطل زباله', 'readystore')
                )
            ),
            'default' => false
        ),
        
        // ========== تب استایل ==========
        
        // گروه رنگ‌های مودال
        'modal_colors_section' => array(
            'type' => 'section_header',
            'tab' => 'style',
            'title' => __('رنگ‌های مودال تأیید', 'readystore'),
            'description' => __('رنگ‌های پنجره تأیید حذف محصول را تنظیم کنید', 'readystore')
        ),
        'modal_background_color' => array(
            'tab' => 'style',
            'type' => 'color',
            'label' => __('رنگ پس‌زمینه مودال', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('رنگ پس‌زمینه پنجره تأیید حذف محصول', 'readystore')
                )
            ),
            'default' => '#ffffff',
            'status' => 'active'
        ),
        'modal_title_color' => array(
            'tab' => 'style',
            'type' => 'color',
            'label' => __('رنگ عنوان مودال', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('رنگ متن عنوان پنجره تأیید حذف', 'readystore')
                )
            ),
            'default' => '#000000',
            'status' => 'active'
        ),
        'modal_description_color' => array(
            'tab' => 'style',
            'type' => 'color',
            'label' => __('رنگ متن توضیحات', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('رنگ متن توضیحات در پنجره تأیید حذف', 'readystore')
                )
            ),
            'default' => '#666666',
            'status' => 'active'
        ),
        
        // گروه رنگ‌های دکمه‌های تأیید
        'buttons_colors_section' => array(
            'type' => 'section_header',
            'tab' => 'style',
            'title' => __('رنگ‌های دکمه‌های تأیید', 'readystore'),
            'description' => __('رنگ‌های دکمه‌های تأیید و انصراف را تنظیم کنید', 'readystore')
        ),
        'confirm_button_bg_color' => array(
            'tab' => 'style',
            'type' => 'color',
            'label' => __('رنگ پس‌زمینه دکمه تایید', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('رنگ پس‌زمینه دکمه تأیید حذف محصول', 'readystore')
                )
            ),
            'default' => '#dc3545',
            'status' => 'active'
        ),
        'confirm_button_text_color' => array(
            'tab' => 'style',
            'type' => 'color',
            'label' => __('رنگ متن دکمه تایید', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('رنگ متن دکمه تأیید حذف محصول', 'readystore')
                )
            ),
            'default' => '#ffffff',
            'status' => 'active'
        ),
        'cancel_button_bg_color' => array(
            'tab' => 'style',
            'type' => 'color',
            'label' => __('رنگ پس‌زمینه دکمه انصراف', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('رنگ پس‌زمینه دکمه انصراف از حذف محصول', 'readystore')
                )
            ),
            'default' => '#ffffff',
            'status' => 'active'
        ),
        'cancel_button_text_color' => array(
            'tab' => 'style',
            'type' => 'color',
            'label' => __('رنگ متن دکمه انصراف', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('رنگ متن دکمه انصراف از حذف محصول', 'readystore')
                )
            ),
            'default' => '#007bff',
            'status' => 'active'
        )
    ),
    'help' => array(
        'title' => __('راهنمای دکمه‌های افزایش/کاهش محصول', 'readystore'),
        'content' => __('این ویژگی فیلد عددی ساده را با دکمه‌های کاربرپسند + و - جایگزین می‌کند تا مشتریان بتوانند به راحتی تعداد محصول مورد نظر خود را تغییر دهند. این دکمه‌ها در تمام صفحات ووکامرس از جمله صفحه محصول، سبد خرید و تسویه حساب به صورت یکپارچه کار می‌کنند. زمانی که تعداد محصول به ۱ برسد و گزینه "فعال کردن دکمه سطل زباله" را فعال کرده باشید، دکمه منفی به صورت خودکار به آیکون سطل زباله تبدیل می‌شود تا مشتری بتواند با یک کلیک محصول را از سبد خرید حذف کند. در صورتی که این گزینه را غیرفعال کنید، دکمه منفی در تعداد ۱ به صورت غیرفعال نمایش داده می‌شود تا از حذف تصادفی محصول جلوگیری شود.', 'readystore')
    ),
    'warning' => array(
        'title' => __('هشدار مهم', 'readystore'),
        'content' => __('این ویژگی دارای سیستم پاپ‌آپ تأیید حذف محصول داخلی و اختصاصی خود است. بنابراین اگر قصد استفاده از این ویژگی را دارید، نیازی به فعال‌سازی ویژگی "پاپ‌آپ تأیید حذف محصول" از تب سبد خرید نیست و حتی توصیه می‌شود آن را غیرفعال کنید تا از تداخل عملکرد دو ویژگی و ایجاد تجربه کاربری نامطلوب جلوگیری شود.', 'readystore')
    ),
    'pro_features' => array(
        'title' => __('ویژگی‌های پیشرفته در نسخه پرو', 'readystore'),
        'features' => array(
            __('انتخاب استایل‌های مختلف برای دکمه‌ها (دایره‌ای، مربعی، مدرن)', 'readystore'),
            __('تنظیم اندازه و فاصله دکمه‌ها', 'readystore'),
            __('افکت‌های انیمیشن هنگام کلیک', 'readystore'),
            __('نمایش شماره تعداد به صورت متحرک', 'readystore'),
            __('امکان تنظیم محدودیت تعداد برای هر محصول', 'readystore'),
            __('پیام‌های سفارشی برای حداکثر و حداقل تعداد', 'readystore')
        )
    )
); 