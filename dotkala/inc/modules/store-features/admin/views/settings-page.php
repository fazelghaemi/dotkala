<?php
/**
 * Main settings page template
 * 
 * This template renders the main settings page for the BebanStore plugin.
 * It includes tabs for different settings sections and handles form submission.
 * 
 * @package BebanStore
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define available tabs
$available_tabs = array(
    'general' => __('عمومی', 'readystore'),
    'cart' => __('سبد خرید', 'readystore'),
    'product' => __('محصول', 'readystore'),
    'account' => __('حساب کاربری', 'readystore'),
    'checkout' => __('تسویه حساب', 'readystore'),
    'thank-you' => __('صفحه تشکر', 'readystore'),
    'advanced' => __('پیشرفته', 'readystore'),
    'about' => __('درباره ما', 'readystore')
);
?>
<div class="wrap readystore-settings">
    <?php $this->render_tabs(); ?>
    
    <div class="readystore-tab-content">
        <form method="post" action="options.php" class="readystore-settings-form" id="readystore-settings-form">
            <?php
            // Store active tab in hidden field
            printf(
                '<input type="hidden" name="readystore_active_tab" value="%s">',
                esc_attr($this->active_tab)
            );
            
            // Hook before settings fields
            do_action('readystore_before_settings_fields', $this->active_tab);
            
            // Add security fields
            wp_nonce_field('readystore_options-options');
            printf(
                '<input type="hidden" name="option_page" value="%s">',
                esc_attr('readystore_options')
            );
            echo '<input type="hidden" name="action" value="update">';
            
            // Add settings fields for all tabs
            settings_fields('readystore_options');
            do_settings_sections('readystore_options');
            
            // Render tab contents
            foreach ($available_tabs as $tab_id => $tab_name) {
                $display = $tab_id === $this->active_tab ? 'block' : 'none';
                printf(
                    '<div class="readystore-tab-pane" data-tab="%s" style="display: %s;">',
                    esc_attr($tab_id),
                    esc_attr($display)
                );
                
                // Include tab content
                $tab_file = READYSTORE_PLUGIN_DIR . 'admin/views/tabs/' . $tab_id . '.php';
                if (file_exists($tab_file)) {
                    include $tab_file;
                }
                
                echo '</div>';
            }
            
            // Hook after settings fields
            do_action('readystore_after_settings_fields', $this->active_tab);
            
            // Add submit button
            submit_button(__('ذخیره تنظیمات', 'readystore'));
            ?>
        </form>
    </div>
</div>

<!-- Shortcode Modal Template -->
<?php 
$modal_file = READYSTORE_PLUGIN_DIR . 'admin/views/components/shortcode-modal.php';
if (file_exists($modal_file)) {
    include $modal_file;
}
?> 