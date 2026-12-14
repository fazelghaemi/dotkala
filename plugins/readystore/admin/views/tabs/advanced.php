<?php
/**
 * Advanced settings tab template
 * 
 * @package BebanStore
 * @since 1.0.4
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Get current options
$options = get_option('readystore_options', array());
$custom_css = isset($options['custom_css']) ? $options['custom_css'] : '';
?>

<div class="readystore-advanced-settings">
    <div class="readystore-section-header">
        <h2><?php _e('تنظیمات پیشرفته', 'readystore'); ?></h2>
        <p><?php _e('تنظیمات پیشرفته افزونه شامل کدهای سفارشی و عملیات سیستمی', 'readystore'); ?></p>
    </div>
    
    <div class="readystore-settings-list">
        
        <!-- Custom CSS Section -->
        <div class="readystore-setting-row readystore-advanced-section">
            <div class="readystore-setting-info">
                <div class="readystore-setting-header">
                    <div class="readystore-section-icon">
    
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M21 7V17C21 20 19.5 22 16 22H8C4.5 22 3 20 3 17V7C3 4 4.5 2 8 2H16C19.5 2 21 4 21 7Z" stroke="#667eea" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M14.5 4.5V6.5C14.5 7.6 15.4 8.5 16.5 8.5H18.5" stroke="#667eea" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M10 13L8 15L10 17" stroke="#667eea" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M14 13L16 15L14 17" stroke="#667eea" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="readystore-setting-title"><?php _e('کدهای CSS سفارشی', 'readystore'); ?></h3>
                        <p class="readystore-setting-description">
                            <?php _e('افزودن کدهای CSS سفارشی برای ظاهر ویژگی‌های افزونه', 'readystore'); ?>
                        </p>
                    </div>
                </div>
                
                <div class="readystore-css-editor-wrapper">
                    <div class="readystore-editor-toolbar">
                        
                        <div class="readystore-css-location-selector">
                            <label for="readystore_css_location" class="readystore-location-label">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M12 2L13.09 8.26L22 9L13.09 9.74L12 16L10.91 9.74L2 9L10.91 8.26L12 2Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <?php _e('محل اعمال:', 'readystore'); ?>
                            </label>
                            <select id="readystore_css_location" name="readystore_options[css_location]" class="readystore-location-select">
                                <option value="inline_head" <?php selected(isset($options['css_location']) ? $options['css_location'] : 'inline_head', 'inline_head'); ?>>
                                    <?php _e('اینلاین - Head', 'readystore'); ?>
                                </option>
                                <option value="inline_body" <?php selected(isset($options['css_location']) ? $options['css_location'] : 'inline_head', 'inline_body'); ?>>
                                    <?php _e('اینلاین - انتهای Body', 'readystore'); ?>
                                </option>
                                <option value="file_head" <?php selected(isset($options['css_location']) ? $options['css_location'] : 'inline_head', 'file_head'); ?>>
                                    <?php _e('فایل مجزا - Head', 'readystore'); ?>
                                </option>
                                <option value="file_body" <?php selected(isset($options['css_location']) ? $options['css_location'] : 'inline_head', 'file_body'); ?>>
                                    <?php _e('فایل مجزا - انتهای Body', 'readystore'); ?>
                                </option>
                            </select>
                            <div class="readystore-location-hint">
                                <span class="hint-text" data-location="inline_head">
                                    💡 <?php _e('کدها به صورت inline در تگ head اضافه می‌شوند - سریع‌ترین روش', 'readystore'); ?>
                                </span>
                                <span class="hint-text" data-location="inline_body" style="display: none;">
                                    💡 <?php _e('کدها به صورت inline در انتهای body اضافه می‌شوند - برای کدهای حجیم', 'readystore'); ?>
                                </span>
                                <span class="hint-text" data-location="file_head" style="display: none;">
                                    💡 <?php _e('کدها در فایل CSS مجزا ذخیره و در head لود می‌شوند - بهترین performance', 'readystore'); ?>
                                </span>
                                <span class="hint-text" data-location="file_body" style="display: none;">
                                    💡 <?php _e('کدها در فایل CSS مجزا ذخیره و در انتهای body لود می‌شوند - متعادل', 'readystore'); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="readystore-editor-actions">
                            <button type="button" class="readystore-editor-btn" data-action="format" title="<?php _e('مرتب کردن کد', 'readystore'); ?>">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3 6H21" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M3 12H15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M3 18H9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <?php _e('مرتب کردن', 'readystore'); ?>
                            </button>
                            
                            <button type="button" class="readystore-editor-btn" data-action="minify" title="<?php _e('فشرده کردن کد', 'readystore'); ?>">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M9 12L11 14L15 10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M21 12C21 16.9706 16.9706 21 12 21C7.02944 21 3 16.9706 3 12C3 7.02944 7.02944 3 12 3C16.9706 3 21 7.02944 21 12Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <?php _e('فشرده', 'readystore'); ?>
                            </button>
                            
                            <button type="button" class="readystore-editor-btn" data-action="unminify" title="<?php _e('باز کردن از حالت فشرده', 'readystore'); ?>">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M8 12H16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M12 8V16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M21 12C21 16.9706 16.9706 21 12 21C7.02944 21 3 16.9706 3 12C3 7.02944 7.02944 3 12 3C16.9706 3 21 7.02944 21 12Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <?php _e('باز کردن', 'readystore'); ?>
                            </button>
                            
                            
                            <div class="readystore-editor-stats">
                                <span class="lines"><?php _e('خطوط:', 'readystore'); ?> <strong>0</strong></span>
                                <span class="chars"><?php _e('کاراکتر:', 'readystore'); ?> <strong>0</strong></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="readystore-editor-container">
                        <textarea 
                            id="readystore_custom_css" 
                            name="readystore_options[custom_css]" 
                            class="readystore-code-editor"
                            rows="15"
                            placeholder="/* مثال:&#10;.readystore-wishlist-button {&#10;    background-color: #ff0000;&#10;    border-radius: 10px;&#10;}&#10;*/"
                            spellcheck="false"
                        ><?php echo esc_textarea($custom_css); ?></textarea>
                    </div>
                    
                </div>
            </div>
        </div>
        
    </div>
</div>

