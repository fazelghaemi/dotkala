<?php
/**
 * Account settings tab template
 * 
 * @package BebanStore
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Get feature settings
$factory = new BebanStore_Feature_Settings_Factory();
$account_features = array('tracking_code', 'order_count', 'order_view');

// Allow Pro features to register for account tab
$pro_account_features = apply_filters('readystore_pro_account_features', array());
$account_features = array_merge($account_features, $pro_account_features);

$feature_settings = array();
foreach ($account_features as $feature_id) {
    $feature_settings[$feature_id] = $factory->get_settings($feature_id);
}

// Get current options
$options = get_option('readystore_options', array());
$feature_options = isset($options['feature_settings']) ? $options['feature_settings'] : array();
?>
<div class="readystore-account-settings">
    <div class="readystore-section-header">
        <h2><?php _e('تنظیمات حساب کاربری', 'readystore'); ?></h2>
        <p><?php _e('در این بخش می‌توانید تنظیمات مربوط به حساب کاربری را مدیریت کنید.', 'readystore'); ?></p>
    </div>
    
    <div class="readystore-settings-list">
        <?php if (empty($feature_settings)) : ?>
            <div class="readystore-empty-tab">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                </svg>
                <h3><?php _e('تنظیمات حساب کاربری', 'readystore'); ?></h3>
                <p><?php _e('در حال حاضر تنظیماتی برای نمایش وجود ندارد.', 'readystore'); ?></p>
            </div>
        <?php else : ?>
            <?php foreach ($feature_settings as $feature_id => $feature_setting) :
                if (empty($feature_setting)) {
                    continue;
                }
                
                $feature_status = BebanStore_Feature_Status::get_feature_status($feature_id);
                $status_badge = BebanStore_Feature_Status::get_status_badge($feature_status);
                $is_checkbox_enabled = BebanStore_Feature_Status::should_enable_checkbox($feature_id);
                ?>
                <div class="readystore-setting-row">
                    <div class="readystore-setting-info">
                        <div class="readystore-setting-header">
                            <div class="readystore-field-wrapper">
                                <?php
                                $feature_status = BebanStore_Feature_Status::get_feature_status($feature_id);
                                
                                if (BebanStore_Feature_Status::should_enable_checkbox($feature_id)) {
                                    // چک‌باکس فعال برای active و beta
                                    $this->render_checkbox_field($feature_id, '');
                                    
                                    // نمایش دکمه تنظیمات در کنار چک‌باکس
                                    if (BebanStore_Feature_Status::should_show_settings_button($feature_id)) {
                                        $this->render_additional_settings_button($feature_id, $feature_settings, $options);
                                    }
                                    
                                    // نمایش badge ویژگی (Pro یا Freemium)
                                    $this->render_feature_badges($feature_id, $feature_setting);
                                } else {
                                    // فقط badge برای سایر وضعیت‌ها
                                    echo BebanStore_Feature_Status::get_status_badge($feature_status);
                                }
                                ?>
                            </div>
                            <h3 class="readystore-setting-title">
                                <?php echo esc_html($feature_setting['name']); ?>
                                <?php 
                                // نمایش badge وضعیت در کنار عنوان فقط برای active و beta (ولی نه برای ویژگی‌های پرو)
                                if (BebanStore_Feature_Status::should_enable_checkbox($feature_id)) {
                                    // badge وضعیت را فقط برای non-pro features نمایش بده
                                    if (!isset($feature_setting['is_pro_feature']) || !$feature_setting['is_pro_feature']) {
                                        echo $status_badge;
                                    }
                                }
                                ?>
                            </h3>
                        </div>
                        <p class="readystore-setting-description"><?php echo esc_html($feature_setting['description']); ?></p>
                        <div class="readystore-setting-control">
                            <div class="readystore-setting-subsettings" data-feature="<?php echo esc_attr($feature_id); ?>" style="display: none;">
                                <?php 
                                // بررسی اینکه آیا ویژگی shortcode یا help دارد (حتی اگر settings خالی باشد)
                                $has_shortcode_in_settings = isset($feature_setting['shortcode']) && !empty($feature_setting['shortcode']);
                                $has_help_in_settings = isset($feature_setting['help']) && !empty($feature_setting['help']);
                                $has_warning_in_settings = isset($feature_setting['warning']) && !empty($feature_setting['warning']);
                                $has_pro_elementor_in_settings = isset($feature_setting['has_pro_elementor']) && $feature_setting['has_pro_elementor'];
                                
                                // اگر has_settings true است یا shortcode/help دارد، render_tabbed_settings را فراخوانی کن
                                if ((isset($feature_setting['has_settings']) && $feature_setting['has_settings']) || 
                                    $has_shortcode_in_settings || 
                                    $has_help_in_settings || 
                                    $has_warning_in_settings || 
                                    $has_pro_elementor_in_settings) {
                                    // Render tabbed settings
                                    $this->render_tabbed_settings($feature_id, $feature_setting, $feature_options);
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div> 