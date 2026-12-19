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
        $default_attributes = $product->get_default_attributes();
        
        // If no default attributes set, return 0
        if (empty($default_attributes)) {
            return 0;
        }
        
        // Method 1: Use find_matching_product_variation (most reliable)
        if (method_exists($product, 'find_matching_product_variation')) {
            $variation_id = $product->find_matching_product_variation($default_attributes);
            if ($variation_id) {
                return $variation_id;
            }
        }
        
        // Method 2: Use get_matching_variation
        $variation_id = $product->get_matching_variation($default_attributes);
        if ($variation_id) {
            return $variation_id;
        }
        
        // Method 3: Manual search through variations
        $variation_ids = $product->get_children();
        
        foreach ($variation_ids as $vid) {
            $variation = wc_get_product($vid);
            if (!$variation || !$variation->is_purchasable()) {
                continue;
            }
            
            $variation_attributes = $variation->get_attributes();
            $match = true;
            
            // Check if all default attributes match this variation
            foreach ($default_attributes as $attr_name => $attr_value) {
                // Check both with and without 'pa_' prefix
                $attr_key = $attr_name;
                $attr_key_alt = str_replace('pa_', '', $attr_name);
                
                // Get variation attribute value
                $variation_attr_value = null;
                if (isset($variation_attributes[$attr_key])) {
                    $variation_attr_value = $variation_attributes[$attr_key];
                } elseif (isset($variation_attributes[$attr_key_alt])) {
                    $variation_attr_value = $variation_attributes[$attr_key_alt];
                }
                
                // If variation doesn't have this attribute, it doesn't match
                if ($variation_attr_value === null) {
                    $match = false;
                    break;
                }
                
                // Direct comparison
                if ($variation_attr_value == $attr_value) {
                    continue;
                }
                
                // Try to match term slug with term ID
                $term = get_term_by('slug', $attr_value, $attr_name);
                if ($term && $variation_attr_value == $term->term_id) {
                    continue;
                }
                
                // Try reverse: if variation has slug, compare with term
                $term_by_id = get_term_by('id', $variation_attr_value, $attr_name);
                if ($term_by_id && $term_by_id->slug == $attr_value) {
                    continue;
                }
                
                // No match found
                $match = false;
                break;
            }
            
            // If all attributes match, this is our default variation
            if ($match) {
                return $vid;
            }
        }
        
        return 0;
    }

    /**
     * Modify variable price display
     */
    public function modify_variable_price($price, $product) {
        // Get settings
        $options = get_option('readystore_options', array());
        $feature_settings = isset($options['feature_settings'][$this->feature_id])
            ? $options['feature_settings'][$this->feature_id]
            : array();
        
        $display_type = isset($feature_settings['price_display_type'])
            ? sanitize_text_field($feature_settings['price_display_type'])
            : 'min';

        // Get prices based on display type
        switch ($display_type) {
            case 'max':
                // Get maximum prices
                $display_price = $product->get_variation_price('max', true);
                $display_regular_price = $product->get_variation_regular_price('max', true);
                break;
            
            case 'default':
                // Get default variation ID using helper method
                $variation_id = $this->find_default_variation_id($product);
                
                // Get prices from variation
                if ($variation_id) {
                    $variation = wc_get_product($variation_id);
                    if ($variation && $variation->is_purchasable()) {
                        $display_price = $variation->get_price();
                        $display_regular_price = $variation->get_regular_price();
                    } else {
                        // Fallback to min price
                        $display_price = $product->get_variation_price('min', true);
                        $display_regular_price = $product->get_variation_regular_price('min', true);
                    }
                } else {
                    // If no default variation found, fallback to min price
                    $display_price = $product->get_variation_price('min', true);
                    $display_regular_price = $product->get_variation_regular_price('min', true);
                }
                break;
            
            case 'min':
            default:
                // Get minimum prices (default)
                $display_price = $product->get_variation_price('min', true);
                $display_regular_price = $product->get_variation_regular_price('min', true);
                break;
        }

        // Format prices
        $formatted_price = wc_price($display_price);
        $formatted_regular_price = wc_price($display_regular_price);

        // If there's a sale price
        if ($display_price !== $display_regular_price) {
            $price = sprintf(
                '<del>%s</del> <ins>%s</ins>',
                $formatted_regular_price . $product->get_price_suffix(),
                $formatted_price . $product->get_price_suffix()
            );
        } else {
            $price = $formatted_price . $product->get_price_suffix();
        }

        return $price;
    }

    /**
     * Cleanup feature resources
     */
    public function cleanup() {
        remove_filter('woocommerce_variable_sale_price_html', array($this, 'modify_variable_price'), 10);
        remove_filter('woocommerce_variable_price_html', array($this, 'modify_variable_price'), 10);
    }
} 