<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Variable Price Feature
 */
class BebanStore_Variable_Price extends BebanStore_Feature {
    /**
     * Initialize the feature
     */
    public function __construct() {
        parent::__construct(
            'variable_price',
            __('قیمت متغیر', 'readystore'),
            __('نمایش قیمت انتخابی (کمترین، بیشترین یا قیمت پیش‌فرض) به جای محدوده قیمت در محصولات متغیر', 'readystore')
        );

        
    }

    /**
     * Register hooks
     */
    protected function register_hooks() {
        // Add filters for variable price display
        add_filter('woocommerce_variable_sale_price_html', array($this, 'modify_variable_price'), 10, 2);
        add_filter('woocommerce_variable_price_html', array($this, 'modify_variable_price'), 10, 2);
    }

    /**
     * Get feature tab
     */
    public function get_tab() {
        return 'product';
    }

    /**
     * Find default variation ID
     * 
     * @param WC_Product_Variable $product Variable product
     * @return int Variation ID or 0 if not found
     */
    private function find_default_variation_id($product) {
        $defaults = $product->get_default_attributes();
        if (!$defaults) { return 0; }
        $attributes = array();
        foreach ($defaults as $name => $value) {
            $attributes['attribute_' . sanitize_title($name)] = $value;
        }
        return WC_Data_Store::load('product')->find_matching_product_variation($product, $attributes);
    }

    /**
     * Modify variable price display
     */
    public function modify_variable_price($price, $product) {
        if (!$product instanceof WC_Product_Variable) { return $price; }
        $options = get_option('readystore_options', array());
        $type = $options['feature_settings'][$this->feature_id]['price_display_type'] ?? 'min';
        // WooCommerce computes these prices for the current tax display/customer context.
        $prices = $product->get_variation_prices(true);
        if (empty($prices['price'])) { return $price; }
        asort($prices['price'], SORT_NUMERIC);
        $variation_id = 'max' === $type ? array_key_last($prices['price']) : array_key_first($prices['price']);
        if ('default' === $type) {
            $default_id = $this->find_default_variation_id($product);
            if ($default_id && isset($prices['price'][$default_id])) { $variation_id = $default_id; }
        }
        $variation = wc_get_product($variation_id);
        if (!$variation instanceof WC_Product_Variation) { return $price; }
        $display_price = $prices['price'][$variation_id];
        $regular_price = $prices['regular_price'][$variation_id] ?? $display_price;
        // Never combine the current price of one variation with another's regular price.
        $html = (float) $display_price < (float) $regular_price
            ? wc_format_sale_price($regular_price, $display_price)
            : wc_price($display_price);
        return $html . $variation->get_price_suffix();
    }

    /**
     * Cleanup feature resources
     */
    public function cleanup() {
        remove_filter('woocommerce_variable_sale_price_html', array($this, 'modify_variable_price'), 10);
        remove_filter('woocommerce_variable_price_html', array($this, 'modify_variable_price'), 10);
    }
} 