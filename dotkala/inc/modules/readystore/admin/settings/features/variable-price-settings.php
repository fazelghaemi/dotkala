<?php
/**
 * Variable Price Feature Settings
 * 
 * @package BebanStore
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

return array(
    'id' => 'variable_price',
    'name' => 'قیمت متغیر',
    'description' => 'نمایش کمترین قیمت به جای محدوده قیمت در محصولات متغیر',
    'has_settings' => true,
    'has_pro_settings' => false,
    'settings' => array(
        'price_display_type' => array(
            'tab' => 'content',
            'type' => 'select',
            'label' => __('نوع نمایش قیمت', 'readystore'),
            'tooltips' => array(
                array(
                    'type' => 'info',
                    'text' => __('انتخاب کنید که چه قیمتی برای محصولات متغیر نمایش داده شود', 'readystore')
                )
            ),
            'default' => 'min',
            'options' => array(
                'min' => __('کمترین قیمت', 'readystore'),
                'max' => __('بیشترین قیمت', 'readystore'),
                'default' => __('قیمت پیش‌فرض (متغیر انتخابی)', 'readystore')
            ),
            'sanitize_callback' => 'sanitize_text_field'
        )
    )
);

