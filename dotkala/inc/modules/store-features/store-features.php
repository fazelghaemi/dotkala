<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/* 
Dotkala Feature: Dotkala Store
Plugin URI: https://readystudio.ir/
Description: افزونه جامع و کاربردی برای بهبود فروشگاه ووکامرس با قابلیت‌های متنوع
Version: 1.0.9
Requires at least: 5.6
Requires PHP: 7.4
Author: ReadyStudio
Author URI: https://readystudio.ir/
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: readystore
Domain Path: languages
*/

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

// Define plugin constants
define('READYSTORE_VERSION', '1.0.9');
define('READYSTORE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('READYSTORE_PLUGIN_URL', dotkala_module_url(__FILE__));
define('READYSTORE_PLUGIN_NAME', 'فروشگاه دات کالا');
define('READYSTORE_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('READYSTORE_PLUGIN_SLUG', 'readystore');

// Customize plugin menu icon and name
add_action('admin_menu', function() {
    global $menu;
    foreach ($menu as $key => $item) {
        if (isset($item[2]) && $item[2] === 'readystore-settings') {
            $menu[$key][0] = 'فروشگاه دات کالا';
            $menu[$key][6] = dotkala_menu_icon('store');
            break;
        }
    }
}, 999);

// Add custom icon to plugin action links
add_filter('plugin_action_links_' . READYSTORE_PLUGIN_BASENAME, function($links) {
    $settings_link = '<a href="' . admin_url('admin.php?page=dotkala-settings&module=dotkala-store-tools') . '">' . __('تنظیمات', 'readystore') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
});

// Load required files
// Base classes first
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-feature.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-save-for-later.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-shortcode-feature.php';

// Feature classes
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-ajax-add-to-cart.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-sales-progress.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-quantity-control.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-variable-price.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-cart-confirmation.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-countdown.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-express-shipping.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-tracking-code.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-product-attributes.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-product-discount.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-discount-badges.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-order-count.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-order-view.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-checkout-fields-manager.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-your-savings.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-wishlist.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-custom-font.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-add-to-cart-button-text.php';
require_once READYSTORE_PLUGIN_DIR . 'includes/class-store-product-english-title.php';

// Admin classes
require_once READYSTORE_PLUGIN_DIR . 'admin/class-store-settings.php';
require_once READYSTORE_PLUGIN_DIR . 'admin/settings/class-feature-settings-factory.php';
require_once READYSTORE_PLUGIN_DIR . 'admin/settings/class-settings-register.php';
require_once READYSTORE_PLUGIN_DIR . 'admin/settings/class-settings-render.php';

/**
 * Main plugin class
 */
class BebanStore {
    /**
     * Plugin options
     */
    private $options;

    /**
     * Settings instance
     */
    private $settings;

    /**
     * Features container
     * @var array
     */
    private $features = array();

    /**
     * Initialize the plugin
     */
    public function __construct() {
        // Load plugin options
        $this->options = get_option('readystore_options', array());
        
        // Initialize features
        $this->init_features();

        // Initialize settings with features
        $this->settings = new BebanStore_Settings($this->features);

        add_action('init', array($this, 'init'));
    }

    /**
     * Initialize plugin
     */
    public function init() {
        // Check if WooCommerce is active
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }
        
        // WordPress.org auto-loads translations for hosted plugins (no manual load required)
        
        // Add basic scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        
        // Add admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // Add custom CSS
        add_action('wp_head', array($this, 'output_custom_css'), 999);
        add_action('wp_footer', array($this, 'output_custom_css'), 999);
    }

    

    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_scripts() {
        // Enqueue Toastify CSS
        wp_enqueue_style(
            'readystore-toastify',
            READYSTORE_PLUGIN_URL . 'assets/css/toastify.css',
            array(),
            READYSTORE_VERSION
        );

        // Enqueue Toastify JS
        wp_enqueue_script(
            'readystore-toastify',
            READYSTORE_PLUGIN_URL . 'assets/js/toastify.js',
            array(),
            READYSTORE_VERSION,
            true
        );

        // Enqueue BebanStore Loader CSS
        wp_enqueue_style(
            'readystore-loader',
            READYSTORE_PLUGIN_URL . 'assets/css/store-features-loader.css',
            array(),
            READYSTORE_VERSION
        );

        // Enqueue BebanStore Loader JS
        wp_enqueue_script(
            'readystore-loader',
            READYSTORE_PLUGIN_URL . 'assets/js/store-features-loader.js',
            array('jquery'),
            READYSTORE_VERSION,
            true
        );
    }

    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        $module = isset($_GET['module']) ? sanitize_key(wp_unslash($_GET['module'])) : '';
        $is_dotkala_module_page = 'toplevel_page_dotkala-settings' === $hook && (in_array($module, array('dotkala-store-tools', 'readystore-settings'), true) || 0 === strpos($module, 'dotkala-store-'));
        if ($hook !== 'dotkala_page_readystore-settings' && !$is_dotkala_module_page) {
            return;
        }
        // Enqueue Toastify CSS for admin
        wp_enqueue_style(
            'readystore-toastify-admin',
            READYSTORE_PLUGIN_URL . 'assets/css/toastify.css',
            array(),
            READYSTORE_VERSION
        );

        // Enqueue Toastify JS for admin
        wp_enqueue_script(
            'readystore-toastify-admin',
            READYSTORE_PLUGIN_URL . 'assets/js/toastify.js',
            array('jquery'),
            READYSTORE_VERSION,
            true
        );

    }

    /**
     * Display WooCommerce missing notice
     */
    public function woocommerce_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p><?php _e('Dotkala Store requires WooCommerce to be installed and activated.', 'readystore'); ?></p>
        </div>
        <?php
    }

    /**
     * Initialize features
     */
    private function init_features() {
        $feature_classes = array(
            'ajax_add_to_cart' => 'BebanStore_Ajax_Add_To_Cart',
            'cart_confirmation' => 'BebanStore_Cart_Confirmation',
            'custom_quantity_control' => 'BebanStore_Quantity_Control',
            'sales_progress' => 'BebanStore_Sales_Progress',
            'variable_price' => 'BebanStore_Variable_Price',
            'countdown' => 'BebanStore_Countdown',
            'express_shipping' => 'BebanStore_Express_Shipping',
            'tracking_code' => 'BebanStore_Tracking_Code',
            'product_attributes' => 'BebanStore_Product_Attributes',
            'product_discount' => 'BebanStore_Product_Discount',
            'discount_badges' => 'BebanStore_Discount_Badges',
            'order_count' => 'BebanStore_Order_Count',
            'order_view' => 'BebanStore_Order_View',
            'checkout_fields_manager' => 'BebanStore_Checkout_Fields_Manager',
            'your_savings' => 'BebanStore_Your_Savings',
            'save_for_later_cart' => 'Dotkala_Store_Save_For_Later',
            'wishlist' => 'BebanStore_Wishlist',
            'custom_font' => 'BebanStore_Custom_Font',
            'add_to_cart_button_text' => 'BebanStore_Add_To_Cart_Button_Text',
            'product_english_title' => 'BebanStore_Product_English_Title'
        );

        // Allow Pro features to register via hooks
        $pro_feature_classes = apply_filters('readystore_pro_feature_classes', array());
        $feature_classes = array_merge($feature_classes, $pro_feature_classes);

        // Initialize features
        foreach ($feature_classes as $feature_id => $class_name) {
            if (class_exists($class_name)) {
                $this->features[$feature_id] = new $class_name();
            }
        }

        // Initialize Pro features separately
        foreach ($pro_feature_classes as $feature_id => $class_name) {
            if (class_exists($class_name)) {
                $this->features[$feature_id] = new $class_name();
            }
        }

        // Fire hook after all features are initialized
        do_action('readystore_features_initialized', $this->features);
    }

    /**
     * Initialize a specific feature
     * 
     * @param string $feature_id The feature ID to initialize
     * @return bool Whether the feature was successfully initialized
     */
    public function init_feature($feature_id) {
        if (!isset($this->features[$feature_id])) {
            return false;
        }

        $feature = $this->features[$feature_id];
        if (!$feature->is_enabled()) {
            return false;
        }

        return true;
    }

    /**
     * Check plugin dependencies
     * 
     * @return bool Whether all dependencies are satisfied
     */
    private function check_dependencies() {
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return false;
        }
        return true;
    }

    /**
     * Get all registered features
     * 
     * @return array All registered features
     */
    public function get_features() {
        return $this->features;
    }

    /**
     * Check if Pro features are available
     * 
     * @return bool Whether Pro features are available
     */
    public function is_pro_available() {
        return apply_filters('readystore_pro_available', false);
    }
    
    /**
     * Output custom CSS based on location setting
     */
    public function output_custom_css() {
        $options = get_option('readystore_options', array());
        $custom_css = isset($options['custom_css']) ? trim($options['custom_css']) : '';
        $css_location = isset($options['css_location']) ? $options['css_location'] : 'inline_head';
        
        if (empty($custom_css)) {
            return;
        }
        
        // Check current action to determine where we are
        $current_action = current_action();
        
        switch ($css_location) {
            case 'inline_head':
                if ($current_action === 'wp_head') {
                    $this->output_css_inline($custom_css, 'head');
                }
                break;
            case 'inline_body':
                if ($current_action === 'wp_footer') {
                    $this->output_css_inline($custom_css, 'body');
                }
                break;
            case 'file_head':
                if ($current_action === 'wp_head') {
                    $this->output_css_as_file($custom_css, 'head');
                }
                break;
            case 'file_body':
                if ($current_action === 'wp_footer') {
                    $this->output_css_as_file($custom_css, 'body');
                }
                break;
        }
    }
    
    /**
     * Output CSS inline (head or body)
     */
    private function output_css_inline($css, $location) {
        $location_text = ($location === 'head') ? 'Head' : 'Body';
        echo "\n<!-- Dotkala Custom CSS (Inline - $location_text) -->\n";
        echo '<style id="dotkala-store-custom-css" type="text/css">' . "\n";
        echo wp_strip_all_tags($css);
        echo "\n</style>\n";
    }
    
    /**
     * Output CSS as separate file (head or body)
     */
    private function output_css_as_file($css, $location) {
        $upload_dir = wp_upload_dir();
        if (!empty($upload_dir['error']) || empty($upload_dir['basedir']) || empty($upload_dir['baseurl'])) {
            $this->output_css_inline($css, $location);
            return;
        }
        $css_file_path = $upload_dir['basedir'] . '/dotkala-store-custom.css';
        $css_file_url = $upload_dir['baseurl'] . '/dotkala-store-custom.css';
        $css = wp_strip_all_tags($css);

        // Only rewrite the file when the saved CSS actually changed.
        $needs_write = !file_exists($css_file_path);
        if (!$needs_write) {
            $existing = @file_get_contents($css_file_path);
            $needs_write = (false === $existing || $existing !== $css);
        }
        if ($needs_write && false === @file_put_contents($css_file_path, $css, LOCK_EX)) {
            $this->output_css_inline($css, $location);
            return;
        }

        // Output link tag directly (not using wp_enqueue_style)
        $file_time = @filemtime($css_file_path);
        $location_text = ($location === 'head') ? 'Head' : 'Body';
        echo "\n<!-- Dotkala Custom CSS (File - $location_text) -->\n";
        echo '<link rel="stylesheet" id="dotkala-store-custom-css" href="' . esc_url($css_file_url . '?v=' . ($file_time ? $file_time : READYSTORE_VERSION)) . '" type="text/css" media="all">' . "\n";
    }
    
}

// Initialize plugin
new BebanStore();

