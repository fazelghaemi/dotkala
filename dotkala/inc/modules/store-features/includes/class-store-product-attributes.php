<?php

if (!defined('ABSPATH')) {
    exit;
}

class BebanStore_Product_Attributes extends BebanStore_Shortcode_Feature {
    public function __construct() {
        parent::__construct(
            'product_attributes',
            __('ویژگی‌های محصول', 'readystore'),
            __('نمایش ویژگی‌های محصول در قالب گرید', 'readystore'),
            'beban_product_attributes',
            __('برای استفاده از این ویژگی شورت‌کد را کپی کنید و در صفحه محصول هر جا که دوست دارید قرار بدید تا ویژگی‌های محصول به صورت گرید نمایش داده شود.', 'readystore')
        );

        // Add hooks if feature is enabled
        if ($this->is_enabled()) {
            $this->init_hooks();
        }
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Add styles
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    /**
     * Enqueue required assets
     */
    public function enqueue_assets() {
        wp_enqueue_style(
            'readystore-product-attributes',
            dotkala_module_url(dirname(__FILE__)) . 'assets/css/product-attributes.css',
            array(),
            READYSTORE_VERSION
        );
    }

    /**
     * Get feature settings
     */
    public function get_settings() {
        $options = get_option('readystore_options', array());
        $settings = isset($options['feature_settings']['product_attributes']) ? $options['feature_settings']['product_attributes'] : array();
        return array_merge(array(
            'max_attributes'  => 6,
            'background_color' => '#f5f5f5',
            'label_color'     => '#333333',
            'text_color'      => '#666666',
        ), $settings);
    }

    public function get_shortcode_callback() {
        return array($this, 'render_shortcode');
    }

    public function render_shortcode($atts, $content = null) {
        if (!class_exists('WooCommerce')) {
            return '';
        }

        global $product;
        if (!$product || !is_product()) {
            return '';
        }

        $settings = $this->get_settings();
        $attributes = $product->get_attributes();
        
        if (empty($attributes)) {
            return '';
        }

        $output = '<div class="readystore-product-attributes">';
        
        $count = 0;
        foreach ($attributes as $attribute) {
            if ($count >= $settings['max_attributes']) {
                break;
            }

            $name = $attribute->get_name();
            $value = $product->get_attribute($name);
            
            if (empty($value)) {
                continue;
            }

            $output .= sprintf(
                '<div class="attribute-item" style="background-color: %s;">
                    <div class="attribute-label" style="color: %s;">%s</div>
                    <div class="attribute-value" style="color: %s;">%s</div>
                </div>',
                esc_attr($settings['background_color']),
                esc_attr($settings['label_color']),
                esc_html(wc_attribute_label($name)),
                esc_attr($settings['text_color']),
                esc_html($value)
            );

            $count++;
        }

        $output .= '</div>';
        return $output;
    }

    /**
     * Cleanup feature resources
     */
    public function cleanup() {
        remove_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
    }
} 