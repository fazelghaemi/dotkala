<?php
/**
 * Recommended Products Pro Feature Settings (Free Version Preview)
 *
 * @package BebanStore
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

return array(
    // ⚠️ مهم: شناسه ویژگی (همان نسخه پرو)
    'id' => 'recommended_products',
    
    // ⚠️ مهم: نام و توضیحات همان نسخه پرو
    'name' => __('محصولات پیشنهادی', 'readystore'),
    'description' => __('نمایش محصولات پیشنهادی به صورت کاروسل در صفحات مقالات و دسته‌بندی‌ها', 'readystore'),
    
    // ⚠️ مهم: باید 'pro' باشد
    'status' => 'pro',
    
    // ⚠️ مهم: باید true باشد (برای Badge PRO)
    'is_pro_feature' => true,
    
    // ⚠️ مهم: در نسخه رایگان همیشه false
    'has_settings' => false,
    
    // تب Help (می‌تواند توضیحات و راهنمای ارتقا داشته باشد)
    'help' => array(
        'title' => __('راهنمای محصولات پیشنهادی', 'readystore'),
        'content' => __('این ویژگی در نسخه حرفه‌ای دات‌کالا استور موجود است. برای استفاده از این ویژگی، نسخه حرفه‌ای را تهیه کنید.', 'readystore')
    )
    
    // ⚠️ توجه: در نسخه رایگان settings نمی‌آوریم!
);

