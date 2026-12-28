<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Product English Title Feature Class
 */
class BebanStore_Product_English_Title extends BebanStore_Shortcode_Feature {
    /**
     * Class constructor
     */
    public function __construct() {
        parent::__construct(
            'product_english_title',
            __('اسم انگلیسی محصولات', 'readystore'),
            __('افزودن و نمایش اسم انگلیسی برای محصولات', 'readystore'),
            'beban_product_english_title',
            __('برای استفاده از این ویژگی شورت‌کد را کپی کنید و در هر جایی که می‌خواهید اسم انگلیسی محصول نمایش داده شود قرار دهید. مثال: [beban_product_english_title product_id="123"]', 'readystore')
        );

        // Add admin hooks for product edit page only if feature is enabled
        if ($this->is_enabled() && is_admin()) {
            add_action('woocommerce_product_options_general_product_data', array($this, 'add_english_title_field'));
            add_action('woocommerce_admin_process_product_object', array($this, 'save_english_title_field'));
        }

        // No need for separate CSS file - styles are inline
    }

    /**
     * Get feature tab
     */
    public function get_tab() {
        return 'product';
    }

    /**
     * Add English title field to product general tab
     */
    public function add_english_title_field() {
        // Double check that feature is enabled
        if (!$this->is_enabled()) {
            return;
        }

        global $post;
        
        $product = wc_get_product($post->ID);
        $english_title = $product ? $product->get_meta('_beban_product_english_title') : '';
        
        echo '<div class="options_group">';
        woocommerce_wp_text_input(array(
            'id' => '_beban_product_english_title',
            'label' => __('اسم انگلیسی محصول', 'readystore'),
            'placeholder' => __('مثال: Product Name', 'readystore'),
            'desc_tip' => true,
            'description' => __('اسم انگلیسی محصول را وارد کنید', 'readystore'),
            'value' => $english_title,
            'wrapper_class' => 'beban-english-title-field',
        ));
        echo '</div>';
    }

    /**
     * Save English title field
     */
    public function save_english_title_field($product) {
        // Double check that feature is enabled
        if (!$this->is_enabled() || !is_admin() || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )) {
            return;
        }

        if (isset($_POST['_beban_product_english_title'])) {
            $english_title = sanitize_text_field(wp_unslash($_POST['_beban_product_english_title']));
            $product->update_meta_data('_beban_product_english_title', $english_title);
        } else {
            $product->delete_meta_data('_beban_product_english_title');
        }
    }

    /**
     * Get feature settings
     */
    public function get_settings() {
        $options = get_option('readystore_options', array());
        $settings = isset($options['feature_settings']['product_english_title']) 
            ? $options['feature_settings']['product_english_title'] 
            : array();
        
        // Merge with defaults - ensure all keys exist
        $defaults = array(
            'color' => '#000000',
            'font_size' => '16'
        );
        
        // Merge and ensure all default values are present
        $merged = array_merge($defaults, $settings);
        
        // Ensure empty values use defaults
        foreach ($defaults as $key => $default_value) {
            if (empty($merged[$key])) {
                $merged[$key] = $default_value;
            }
        }
        
        return $merged;
    }


    /**
     * Get feature title
     */
    public function get_title() {
        return $this->feature_name;
    }

    /**
     * Get feature description
     */
    public function get_description() {
        return $this->feature_description;
    }

    /**
     * Get shortcode
     */
    public function get_shortcode() {
        return '[beban_product_english_title]';
    }

    /**
     * Render the shortcode
     */
    public function render_shortcode($atts, $content = NULL) {
        // Check if feature is enabled
        if (!$this->is_enabled()) {
            return '';
        }

        $atts = shortcode_atts(array(
            'product_id' => get_the_ID(),
            'class' => ''
        ), $atts, 'beban_product_english_title');

        $product_id = absint($atts['product_id']);
        
        if (!$product_id) {
            return '';
        }

        $english_title = get_post_meta($product_id, '_beban_product_english_title', true);
        
        if (empty($english_title)) {
            return '';
        }

        $settings = $this->get_settings();
        $style = $this->generate_inline_styles($settings);
        $class = !empty($atts['class']) ? ' ' . esc_attr($atts['class']) : '';

        // Build style attribute
        $style_attr = !empty($style) ? ' style="' . esc_attr($style) . '"' : '';

        return sprintf(
            '<span class="beban-product-english-title%s"%s>%s</span>',
            $class,
            $style_attr,
            esc_html($english_title)
        );
    }

    /**
     * Generate inline styles from settings
     */
    private function generate_inline_styles($settings) {
        $styles = array();

        // Color - always apply if set
        if (!empty($settings['color'])) {
            $styles[] = 'color: ' . esc_attr($settings['color']);
        }

        // Font size - always apply if set, add 'px' unit if not present
        if (!empty($settings['font_size'])) {
            $font_size = $settings['font_size'];
            // Add 'px' unit if it's just a number
            if (is_numeric($font_size)) {
                $font_size = $font_size . 'px';
            }
            $styles[] = 'font-size: ' . esc_attr($font_size);
        }

        return implode('; ', $styles);
    }

    /**
     * Register hooks
     */
    protected function register_hooks() {
        // Shortcode is registered in parent class
    }
}

