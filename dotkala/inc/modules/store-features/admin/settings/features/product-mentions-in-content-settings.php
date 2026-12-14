<?php
/**
 * Product Mentions in Content Pro Feature Settings (Free Version Preview)
 *
 * @package BebanStore
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

return array(
    // شناسه ویژگی (همان نسخه پرو)
    'id' => 'product_mentions_in_content',
    
    // نام و توضیحات همان نسخه پرو
    'name' => __('معرفی محصولات در محتوا', 'readystore'),
    'description' => __('نمایش محصولات بین محتوای مقالات با استفاده از باکس محصول', 'readystore'),
    
    // باید 'pro' باشد
    'status' => 'pro',
    
    // باید true باشد (برای Badge PRO)
    'is_pro_feature' => true,
    
    // در نسخه رایگان همیشه false
    'has_settings' => false,
    
    // تب Help
    'help' => array(
        'title' => __('راهنمای معرفی محصولات در محتوا', 'readystore'),
        'content' => __('این ویژگی در نسخه حرفه‌ای دات‌کالا استور موجود است. با استفاده از این ویژگی می‌توانید محصولات را به صورت باکس، گرید یا کاروسل در بین محتوای مقالات و نوشته‌های خود نمایش دهید. برای استفاده از این ویژگی، لطفاً نسخه حرفه‌ای را تهیه کنید.', 'readystore')
    )
);

