<?php
/**
 * Dotkala Feature: Dotkala Stories
 * Description: افزونه هوشمند ساخت و نمایش استوری در سایت
 * Version: 1.19.0
 * Author: ReadyStudio
 * Author URI: https://readystudio.ir/
 * Requires at least: 6.0
 * Requires PHP: 8.1
 * Text Domain: story-pro
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('STORYPRO_FILE')) {
    define('STORYPRO_FILE', __FILE__);
}
if (!defined('STORYPRO_PATH')) {
    define('STORYPRO_PATH', plugin_dir_path(__FILE__));
}
if (!defined('STORYPRO_URL')) {
    define('STORYPRO_URL', dotkala_module_url(__FILE__));
}

if (!class_exists('StoryPro_Stories_Pro')) {

    class StoryPro_Stories_Pro {

        const OPTION_KEY = 'storypro_stories_pro_options';
        const DAILY_KEY  = 'storypro_daily';
        const VERSION    = '1.19.0';

        private $stats_cache = null;
        private static $boot_css_printed = false;

        public function __construct() {
            add_action('init', array($this, 'register_story_post_type'));
            add_action('admin_menu', array($this, 'add_admin_menu'));
            add_action('admin_init', array($this, 'register_settings'));
            add_action('admin_enqueue_scripts', array($this, 'admin_assets'));

            add_action('add_meta_boxes', array($this, 'add_story_meta_boxes'));
            add_action('add_meta_boxes', array($this, 'add_source_story_meta_boxes'));
            add_action('save_post', array($this, 'save_source_story_meta'), 10, 2);
            add_action('save_post_storypro_story', array($this, 'save_story_meta'), 10, 2);
            add_filter('manage_storypro_story_posts_columns', array($this, 'story_admin_columns'));
            add_action('manage_storypro_story_posts_custom_column', array($this, 'story_admin_column_content'), 10, 2);

            add_action('wp_enqueue_scripts', array($this, 'frontend_assets'));

            // Analytics tracking endpoint (views + CTA clicks).
            add_action('wp_ajax_storypro_story_track', array($this, 'ajax_track'));
            add_action('wp_ajax_nopriv_storypro_story_track', array($this, 'ajax_track'));
            add_action('wp_ajax_storypro_story_submit', array($this, 'ajax_submit_story'));
            add_action('wp_ajax_nopriv_storypro_story_submit', array($this, 'ajax_submit_story'));
            add_action('wp_ajax_storypro_story_coupon', array($this, 'ajax_apply_coupon'));
            add_action('wp_ajax_nopriv_storypro_story_coupon', array($this, 'ajax_apply_coupon'));
            add_action('wp_ajax_storypro_story_like', array($this, 'ajax_like'));
            add_action('wp_ajax_nopriv_storypro_story_like', array($this, 'ajax_like'));
            add_action('wp_ajax_storypro_story_comment', array($this, 'ajax_post_comment'));
            add_action('wp_ajax_nopriv_storypro_story_comment', array($this, 'ajax_post_comment'));
            add_action('wp_ajax_storypro_story_comments', array($this, 'ajax_get_comments'));
            add_action('wp_ajax_nopriv_storypro_story_comments', array($this, 'ajax_get_comments'));
            add_action('wp_ajax_storypro_story_comment_like', array($this, 'ajax_like_comment'));
            add_action('wp_ajax_nopriv_storypro_story_comment_like', array($this, 'ajax_like_comment'));
            add_action('transition_post_status', array($this, 'on_story_publish'), 10, 3);
            add_action('template_redirect', array($this, 'handle_payment_callback'));
            add_action('wp_footer', array($this, 'payment_result_notice'));

            add_shortcode('my_stories', array($this, 'render_shortcode')); // Legacy
            add_shortcode('storypro_stories_pro', array($this, 'render_shortcode'));
            add_shortcode('storypro_pro', array($this, 'render_shortcode'));
            add_shortcode('storypro_story_submit', array($this, 'render_submit_shortcode')); // Legacy
            add_shortcode('storypro_story_submit', array($this, 'render_submit_shortcode'));
        }

        private function defaults() {
            return array(
                'section_title'        => '🔥 استوری‌های امروز',
                'max_visible_stories'  => 18,
                'posts_per_page'       => 30,
                'offset'               => 4,
                'category_slugs'       => array('ویژه-ها', 'انتخاب-سردبیر'),
                'timer_seconds'        => 7,
                'default_theme'        => 'glass-dark',
                'front_theme_mode'     => 'auto',
                'accent_color'         => '#ff4d5e',
                'secondary_color'      => '#5b8cff',
                'light_text_color'     => '#0b1220',
                'dark_text_color'      => '#f7faff',
                'card_width'           => 104,
                'card_height'          => 166,
                'border_radius'        => 20,
                'story_card_shape'     => 'circle',
                'story_rail_align'     => 'right',
                'viewer_background_blur' => 8,
                'viewer_alignment'     => 'center',
                'show_section_header'  => 1,
                'show_section_title'   => 1,
                'show_nav_arrows'      => 1,
                'show_archive'         => 1,
                'show_excerpt'         => 1,
                'show_date'            => 1,
                'show_logo'            => 1,
                'show_download'        => 0,
                'show_theme_switcher'  => 0,
                'show_timer'           => 1,
                'show_cta'             => 1,
                'show_views'           => 1,
                'cta_text'             => 'مشاهده کامل خبر',
                'logo_url'             => '',
                'fallback_logo_url'    => '',
                'html2canvas_theme'    => '/assets/vendor/html2canvas.min.js',
                'html2canvas_uploads'  => '/uploads/html2canvas.min.js',
                'enable_video'         => 1,
                'video_autoplay'       => 1,
                'enable_aparat'        => 1,
                'enable_swipe'         => 1,
                'enable_keyboard'      => 1,
                'enable_comments'      => 1,
                'comments_allow_guest' => 1,
                'enable_glass_effect'  => 1,
                'archive_columns'      => 4,
                'mobile_archive_cols'  => 2,
                'bubble_title_words'   => 5,
                'excerpt_words'        => 20,
                'query_orderby'        => 'date',
                'query_order'          => 'DESC',
                'custom_css'           => '',

                // Monetization (sponsored / رپورتاژ + UTM)
                'enable_sponsored_badge' => 1,
                'enable_ad_slot'         => 1,
                'sponsored_label'        => 'رپورتاژ آگهی',
                'append_utm'             => 1,
                'sponsored_utm'          => 'utm_source=storypro&utm_medium=story&utm_campaign=reportaj',

                // Analytics
                'enable_analytics'       => 1,

                // User/admin story submission
                'story_source'                => 'both',
                'enable_user_submission'      => 1,
                'show_add_story_tile'         => 1,
                'guest_submission'            => 0,
                'auto_publish_admin_story'    => 1,
                'auto_publish_user_story'     => 0,
                'submit_shortcode_title'      => 'ارسال استوری جدید',
                'submit_intro'                => 'استوری خود را برای بررسی تحریریه دات‌کالا ارسال کنید.',
                'submit_success_message'      => 'استوری شما با موفقیت ثبت شد و پس از بررسی منتشر می‌شود.',
                'submit_button_text'          => 'ارسال استوری',
                'submit_requires_image'       => 1,
                'submit_allow_video_url'      => 1,
                'submit_max_image_size'       => 20,
                'story_expire_days'           => 0,
                'engagement_mode'             => 'simulated',
                'sim_views_min'               => 1000,
                'sim_views_max'               => 1800,
                'submit_require_payment'      => 1,
                'submit_price'                => 350000,
                'submit_allow_express'        => 1,
                'submit_express_fee'          => 100000,
                'zarinpal_merchant_id'        => '406c54ac-643e-4ec4-9fbd-72f1f6547118',
                'zarinpal_sandbox'            => 0,
                'paid_story_status'           => 'pending',
                'coupons'                     => array(),
            );
        }

        private function get_options() {
            $saved = get_option(self::OPTION_KEY, array());
            if (!is_array($saved)) {
                $saved = array();
            }
            return wp_parse_args($saved, $this->defaults());
        }

        private function bool($value) {
            return !empty($value) ? 1 : 0;
        }

        public function register_story_post_type() {
            $labels = array(
                'name'                  => 'استوری‌های حرفه‌ای',
                'singular_name'         => 'استوری',
                'menu_name'             => 'استوری‌های حرفه‌ای',
                'name_admin_bar'        => 'استوری',
                'add_new'               => 'افزودن استوری',
                'add_new_item'          => 'افزودن استوری جدید',
                'new_item'              => 'استوری جدید',
                'edit_item'             => 'ویرایش استوری',
                'view_item'             => 'مشاهده استوری',
                'all_items'             => 'همه استوری‌ها',
                'search_items'          => 'جستجوی استوری',
                'not_found'             => 'استوری پیدا نشد',
                'not_found_in_trash'    => 'استوری در زباله‌دان پیدا نشد',
                'featured_image'        => 'تصویر استوری',
                'set_featured_image'    => 'انتخاب تصویر استوری',
                'remove_featured_image' => 'حذف تصویر استوری',
                'use_featured_image'    => 'استفاده به عنوان تصویر استوری',
            );

            register_post_type('storypro_story', array(
                'labels'              => $labels,
                'public'              => false,
                'show_ui'             => true,
                'show_in_menu'        => 'storypro-stories-pro',
                'show_in_admin_bar'   => true,
                'show_in_rest'        => true,
                'supports'            => array('title', 'editor', 'thumbnail', 'author', 'excerpt', 'comments'),
                'capability_type'     => 'post',
                'map_meta_cap'        => true,
                'menu_icon'           => 'dashicons-format-gallery',
                'hierarchical'        => false,
                'has_archive'         => false,
                'rewrite'             => false,
                'query_var'           => false,
            ));
        }

        public function add_story_meta_boxes() {
            add_meta_box(
                'storypro_story_details',
                'تنظیمات اختصاصی استوری',
                array($this, 'story_meta_box_html'),
                'storypro_story',
                'normal',
                'high'
            );
        }

        private function get_story_source_post_types() {
            $types = array('post');
            if (post_type_exists('product')) {
                $types[] = 'product';
            }
            return $types;
        }

        public function add_source_story_meta_boxes() {
            foreach ($this->get_story_source_post_types() as $post_type) {
                add_meta_box(
                    'cc_source_story_media',
                    'تصویر و ویدیوی اختصاصی استوری',
                    array($this, 'source_story_meta_box_html'),
                    $post_type,
                    'side',
                    'high'
                );
            }
        }

        public function source_story_meta_box_html($post) {
            wp_nonce_field('cc_source_story_media_save', 'cc_source_story_media_nonce');

            $image_id  = absint(get_post_meta($post->ID, '_storypro_story_image_id', true));
            $image_url = $image_id ? wp_get_attachment_image_url($image_id, 'medium') : '';
            $video_url = get_post_meta($post->ID, '_storypro_story_video_url', true);
            $video_fit = get_post_meta($post->ID, '_storypro_story_video_fit', true);
            $sponsored = get_post_meta($post->ID, '_storypro_story_sponsored', true);
            if (!in_array($video_fit, array('contain', 'cover'), true)) {
                $video_fit = 'contain';
            }
            ?>
            <div class="cc-story-source-box" dir="rtl">
                <p class="cc-story-source-help">برای این نوشته/محصول می‌توانید تصویر مخصوص استوری و لینک ویدیوی اختصاصی تعریف کنید. اگر تصویر انتخاب نشود، تصویر شاخص استفاده می‌شود.</p>

                <div class="cc-story-source-preview <?php echo $image_url ? 'has-image' : ''; ?>">
                    <img src="<?php echo esc_url($image_url); ?>" alt="" <?php echo $image_url ? '' : 'style="display:none"'; ?>>
                    <span class="cc-story-source-placeholder" <?php echo $image_url ? 'style="display:none"' : ''; ?>>بدون تصویر اختصاصی</span>
                </div>

                <input type="hidden" class="cc-story-image-id" name="storypro_story_image_id" value="<?php echo esc_attr($image_id); ?>">

                <p class="cc-story-source-actions">
                    <button type="button" class="button cc-story-media-upload">انتخاب عکس استوری</button>
                    <button type="button" class="button cc-story-media-remove">حذف</button>
                </p>

                <p>
                    <label for="storypro_story_video_url"><strong>لینک ویدیوی استوری</strong></label>
                    <input type="url" id="storypro_story_video_url" name="storypro_story_video_url" value="<?php echo esc_attr($video_url); ?>" placeholder="https://...mp4 یا لینک آپارات" style="width:100%;margin-top:6px;direction:ltr;text-align:left;">
                    <span class="cc-story-source-help">برای ویدیوی مستقیم، لینک فایل ویدیو مثل MP4/WebM بهترین نتیجه را می‌دهد. لینک آپارات هم پشتیبانی می‌شود.</span>
                </p>

                <p>
                    <label for="storypro_story_video_fit"><strong>نحوه نمایش ویدیو</strong></label>
                    <select id="storypro_story_video_fit" name="storypro_story_video_fit" style="width:100%;margin-top:6px;">
                        <option value="contain" <?php selected($video_fit, 'contain'); ?>>نمایش کامل ویدیو بدون برش</option>
                        <option value="cover" <?php selected($video_fit, 'cover'); ?>>پر کردن قاب استوری با برش نرم</option>
                    </select>
                </p>

                <p class="cc-story-source-sponsored">
                    <label>
                        <input type="checkbox" name="storypro_story_sponsored" value="1" <?php checked($sponsored, '1'); ?>>
                        <strong>این استوری رپورتاژ / تبلیغاتی است</strong>
                    </label>
                    <span class="cc-story-source-help">نشان «رپورتاژ آگهی» نمایش داده می‌شود و در صورت فعال‌بودن، UTM به لینک افزوده می‌شود.</span>
                </p>

                <p class="cc-story-source-sponsored">
                    <label>
                        <input type="checkbox" name="storypro_story_is_ad" value="1" <?php checked(get_post_meta($post->ID, '_storypro_story_is_ad', true), '1'); ?>>
                        <strong>نمایش در دایرهٔ تبلیغات (چرخش ۲۴ ساعته)</strong>
                    </label>
                    <span class="cc-story-source-help">این استوری به صف تبلیغات اضافه می‌شود و هر ۲۴ ساعت یک تبلیغ در دایرهٔ مخصوص نمایش داده می‌شود.</span>
                </p>
            </div>
            <?php
        }

        public function save_source_story_meta($post_id, $post) {
            if (!$post || !in_array($post->post_type, $this->get_story_source_post_types(), true)) {
                return;
            }
            if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
                return;
            }
            if (!isset($_POST['cc_source_story_media_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['cc_source_story_media_nonce'])), 'cc_source_story_media_save')) {
                return;
            }
            if (!current_user_can('edit_post', $post_id)) {
                return;
            }

            $image_id = isset($_POST['storypro_story_image_id']) ? absint($_POST['storypro_story_image_id']) : 0;
            if ($image_id > 0) {
                update_post_meta($post_id, '_storypro_story_image_id', $image_id);
            } else {
                delete_post_meta($post_id, '_storypro_story_image_id');
            }

            $video_url = isset($_POST['storypro_story_video_url']) ? esc_url_raw(wp_unslash($_POST['storypro_story_video_url'])) : '';
            if ($video_url !== '') {
                update_post_meta($post_id, '_storypro_story_video_url', $video_url);
            } else {
                delete_post_meta($post_id, '_storypro_story_video_url');
            }

            $video_fit = isset($_POST['storypro_story_video_fit']) ? sanitize_key(wp_unslash($_POST['storypro_story_video_fit'])) : 'contain';
            if (!in_array($video_fit, array('contain', 'cover'), true)) {
                $video_fit = 'contain';
            }
            update_post_meta($post_id, '_storypro_story_video_fit', $video_fit);

            if (!empty($_POST['storypro_story_sponsored'])) {
                update_post_meta($post_id, '_storypro_story_sponsored', '1');
            } else {
                delete_post_meta($post_id, '_storypro_story_sponsored');
            }

            if (!empty($_POST['storypro_story_is_ad'])) {
                update_post_meta($post_id, '_storypro_story_is_ad', '1');
            } else {
                delete_post_meta($post_id, '_storypro_story_is_ad');
            }
        }

        public function story_meta_box_html($post) {
            wp_nonce_field('storypro_story_meta_save', 'storypro_story_meta_nonce');

            $story_link   = get_post_meta($post->ID, '_storypro_story_link', true);
            $story_video  = get_post_meta($post->ID, '_storypro_story_video_url', true);
            $story_type   = get_post_meta($post->ID, '_storypro_story_type', true);
            $expire_date  = get_post_meta($post->ID, '_storypro_story_expire_date', true);
            $is_featured  = get_post_meta($post->ID, '_storypro_story_featured', true);
            $is_sponsored = get_post_meta($post->ID, '_storypro_story_sponsored', true);
            $button_text  = get_post_meta($post->ID, '_storypro_story_button_text', true);

            if (empty($story_type)) {
                $story_type = 'image';
            }
            ?>
            <div class="storypro-story-meta-grid">
                <div class="storypro-story-meta-field">
                    <label for="storypro_story_type">نوع استوری</label>
                    <select name="storypro_story_type" id="storypro_story_type">
                        <option value="image" <?php selected($story_type, 'image'); ?>>تصویری</option>
                        <option value="video" <?php selected($story_type, 'video'); ?>>ویدیوی مستقیم</option>
                        <option value="aparat" <?php selected($story_type, 'aparat'); ?>>آپارات</option>
                    </select>
                    <div class="storypro-story-meta-help">اگر تصویر شاخص انتخاب شده باشد، برای کارت و بک‌گراند استفاده می‌شود.</div>
                </div>

                <div class="storypro-story-meta-field">
                    <label for="storypro_story_link">لینک مقصد دکمه مشاهده</label>
                    <input type="url" name="storypro_story_link" id="storypro_story_link" value="<?php echo esc_attr($story_link); ?>" placeholder="https://storypro.tech/...">
                    <div class="storypro-story-meta-help">اگر خالی باشد، لینک خود استوری استفاده می‌شود.</div>
                </div>

                <div class="storypro-story-meta-field">
                    <label for="storypro_story_video_url">لینک ویدیو یا آپارات</label>
                    <input type="url" name="storypro_story_video_url" id="storypro_story_video_url" value="<?php echo esc_attr($story_video); ?>" placeholder="https://...mp4 یا https://www.aparat.com/v/...">
                    <div class="storypro-story-meta-help">می‌توانی ویدیو را در گوگل‌درایو، وان‌درایو یا دراپ‌باکس آپلود کنی و لینک اشتراک‌گذاری عمومی را اینجا بگذاری (یا لینک مستقیم mp4 / آپارات). اگر این فیلد پر شود، استوری به‌صورت ویدیو نمایش داده می‌شود. دقت کن دسترسی فایل روی «هرکسی با لینک» باشد.</div>
                </div>

                <div class="storypro-story-meta-field">
                    <label for="storypro_story_button_text">متن دکمه اختصاصی</label>
                    <input type="text" name="storypro_story_button_text" id="storypro_story_button_text" value="<?php echo esc_attr($button_text); ?>" placeholder="مثلاً مشاهده خبر">
                </div>

                <div class="storypro-story-meta-field">
                    <label for="storypro_story_expire_date">تاریخ انقضا</label>
                    <input type="date" name="storypro_story_expire_date" id="storypro_story_expire_date" value="<?php echo esc_attr($expire_date); ?>">
                    <div class="storypro-story-meta-help">اگر خالی باشد، استوری تا زمانی که منتشر باشد نمایش داده می‌شود.</div>
                </div>

                <div class="storypro-story-meta-field">
                    <label class="storypro-story-meta-check">
                        <input type="checkbox" name="storypro_story_featured" value="1" <?php checked($is_featured, '1'); ?>>
                        استوری ویژه / اولویت‌دار
                    </label>
                    <label class="storypro-story-meta-check">
                        <input type="checkbox" name="storypro_story_sponsored" value="1" <?php checked($is_sponsored, '1'); ?>>
                        رپورتاژ آگهی / تبلیغاتی
                    </label>
                    <label class="storypro-story-meta-check">
                        <input type="checkbox" name="storypro_story_is_ad" value="1" <?php checked(get_post_meta($post->ID, '_storypro_story_is_ad', true), '1'); ?>>
                        نمایش در دایرهٔ تبلیغات (چرخش ۲۴ ساعته)
                    </label>
                    <div class="storypro-story-meta-help">نشان رپورتاژ روی استوری نمایش داده می‌شود و UTM به لینک افزوده می‌شود. تبلیغات در دایرهٔ مخصوص به‌صورت چرخشی هر ۲۴ ساعت نمایش داده می‌شوند.</div>
                </div>
            </div>
            <?php
        }

        public function save_story_meta($post_id, $post) {
            if (!isset($_POST['storypro_story_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['storypro_story_meta_nonce'])), 'storypro_story_meta_save')) {
                return;
            }
            if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
                return;
            }
            if (!current_user_can('edit_post', $post_id)) {
                return;
            }

            $type = isset($_POST['storypro_story_type']) ? sanitize_key(wp_unslash($_POST['storypro_story_type'])) : 'image';
            if (!in_array($type, array('image', 'video', 'aparat'), true)) {
                $type = 'image';
            }

            update_post_meta($post_id, '_storypro_story_type', $type);
            update_post_meta($post_id, '_storypro_story_link', isset($_POST['storypro_story_link']) ? esc_url_raw(wp_unslash($_POST['storypro_story_link'])) : '');
            update_post_meta($post_id, '_storypro_story_video_url', isset($_POST['storypro_story_video_url']) ? esc_url_raw(wp_unslash($_POST['storypro_story_video_url'])) : '');
            update_post_meta($post_id, '_storypro_story_button_text', isset($_POST['storypro_story_button_text']) ? sanitize_text_field(wp_unslash($_POST['storypro_story_button_text'])) : '');
            update_post_meta($post_id, '_storypro_story_expire_date', isset($_POST['storypro_story_expire_date']) ? sanitize_text_field(wp_unslash($_POST['storypro_story_expire_date'])) : '');

            if (!empty($_POST['storypro_story_featured'])) {
                update_post_meta($post_id, '_storypro_story_featured', '1');
            } else {
                delete_post_meta($post_id, '_storypro_story_featured');
            }

            if (!empty($_POST['storypro_story_sponsored'])) {
                update_post_meta($post_id, '_storypro_story_sponsored', '1');
            } else {
                delete_post_meta($post_id, '_storypro_story_sponsored');
            }

            if (!empty($_POST['storypro_story_is_ad'])) {
                update_post_meta($post_id, '_storypro_story_is_ad', '1');
            } else {
                delete_post_meta($post_id, '_storypro_story_is_ad');
            }
        }

        public function story_admin_columns($columns) {
            $new = array();
            $new['cb'] = $columns['cb'];
            $new['thumbnail'] = 'تصویر';
            $new['title'] = 'عنوان';
            $new['story_type'] = 'نوع';
            $new['story_views'] = 'بازدید';
            $new['story_clicks'] = 'کلیک';
            $new['story_expire'] = 'انقضا';
            $new['author'] = 'ارسال‌کننده';
            $new['date'] = 'تاریخ';
            return $new;
        }

        public function story_admin_column_content($column, $post_id) {
            if ($column === 'thumbnail') {
                if (has_post_thumbnail($post_id)) {
                    echo get_the_post_thumbnail($post_id, array(70, 70), array('style' => 'border-radius:12px;object-fit:cover;'));
                } else {
                    echo '<span style="color:#999">—</span>';
                }
            }

            if ($column === 'story_type') {
                $type = get_post_meta($post_id, '_storypro_story_type', true);
                echo esc_html($type ?: 'image');
            }

            if ($column === 'story_views') {
                echo esc_html(number_format_i18n(absint(get_post_meta($post_id, '_storypro_story_views', true))));
            }

            if ($column === 'story_clicks') {
                echo esc_html(number_format_i18n(absint(get_post_meta($post_id, '_storypro_story_clicks', true))));
            }

            if ($column === 'story_expire') {
                $expire = get_post_meta($post_id, '_storypro_story_expire_date', true);
                echo $expire ? esc_html($expire) : '<span style="color:#999">بدون انقضا</span>';
            }
        }

        public function frontend_assets() {
            wp_register_style('cc-stories-frontend', STORYPRO_URL . 'assets/css/frontend.css', array(), self::VERSION);
            wp_register_script('cc-stories-frontend', STORYPRO_URL . 'assets/js/frontend.js', array(), self::VERSION, true);
        }

        public function add_admin_menu() {
            add_submenu_page(
                'dotkala-settings',
                'Dotkala Stories',
                'استوری دات کالا',
                'manage_options',
                'storypro-stories-pro',
                array($this, 'settings_page'),
                58
            );

            add_submenu_page(
                'dotkala-settings',
                'افزودن استوری',
                'افزودن استوری',
                'edit_posts',
                'post-new.php?post_type=storypro_story'
            );
        }

        public function register_settings() {
            register_setting(
                'storypro_stories_pro_group',
                self::OPTION_KEY,
                array($this, 'sanitize_options')
            );
        }

        public function admin_assets($hook) {
            $screen = function_exists('get_current_screen') ? get_current_screen() : null;

            // Source post / product edit screens: media uploader + meta box styles.
            if ($screen && in_array($screen->post_type, array_merge($this->get_story_source_post_types(), array('storypro_story')), true) && in_array($hook, array('post.php', 'post-new.php'), true)) {
                wp_enqueue_media();
                wp_enqueue_style('cc-stories-admin', STORYPRO_URL . 'assets/css/admin.css', array(), self::VERSION);
                wp_enqueue_script('cc-stories-admin', STORYPRO_URL . 'assets/js/admin.js', array('jquery'), self::VERSION, true);
                return;
            }

            $module = isset($_GET['module']) ? sanitize_key(wp_unslash($_GET['module'])) : '';
            $is_dotkala_module_page = 'toplevel_page_dotkala-settings' === $hook && (in_array($module, array('dotkala-stories-settings', 'dotkala-stories', 'storypro-stories-pro'), true) || 0 === strpos($module, 'dotkala-stories-'));
            if ($hook !== 'dotkala_page_storypro-stories-pro' && !$is_dotkala_module_page) {
                return;
            }

            wp_enqueue_style('wp-color-picker');
            wp_enqueue_script('wp-color-picker');
            wp_enqueue_style('cc-stories-admin', STORYPRO_URL . 'assets/css/admin.css', array('wp-color-picker'), self::VERSION);
            wp_enqueue_script('cc-stories-admin', STORYPRO_URL . 'assets/js/admin.js', array('jquery', 'wp-color-picker'), self::VERSION, true);

            $stats = $this->get_dashboard_stats();
            wp_localize_script('cc-stories-admin', 'storyproAdmin', array(
                'chart' => $stats['chart'],
                'i18n'  => array(
                    'views'  => 'بازدید',
                    'clicks' => 'کلیک',
                    'copied' => 'کپی شد',
                ),
            ));
        }

        public function sanitize_options($input) {
            $defaults = $this->defaults();
            $input = is_array($input) ? $input : array();
            $out = array();

            $out['section_title']       = sanitize_text_field($input['section_title'] ?? $defaults['section_title']);
            $out['max_visible_stories'] = max(1, min(60, absint($input['max_visible_stories'] ?? $defaults['max_visible_stories'])));
            $out['posts_per_page']      = max(1, min(100, absint($input['posts_per_page'] ?? $defaults['posts_per_page'])));
            $out['offset']              = max(0, min(100, absint($input['offset'] ?? $defaults['offset'])));
            $out['timer_seconds']       = max(3, min(120, absint($input['timer_seconds'] ?? $defaults['timer_seconds'])));
            $out['card_width']          = max(80, min(220, absint($input['card_width'] ?? $defaults['card_width'])));
            $out['card_height']         = max(120, min(320, absint($input['card_height'] ?? $defaults['card_height'])));
            $out['border_radius']       = max(8, min(50, absint($input['border_radius'] ?? $defaults['border_radius'])));
            $out['archive_columns']     = max(2, min(8, absint($input['archive_columns'] ?? $defaults['archive_columns'])));
            $out['mobile_archive_cols'] = max(1, min(3, absint($input['mobile_archive_cols'] ?? $defaults['mobile_archive_cols'])));
            $out['bubble_title_words']  = max(2, min(12, absint($input['bubble_title_words'] ?? $defaults['bubble_title_words'])));
            $out['excerpt_words']       = max(5, min(80, absint($input['excerpt_words'] ?? $defaults['excerpt_words'])));

            $allowed_themes = array('glass-dark', 'glass-light', 'glass-red');
            $out['default_theme'] = in_array(($input['default_theme'] ?? ''), $allowed_themes, true) ? $input['default_theme'] : $defaults['default_theme'];

            $allowed_modes = array('auto', 'light', 'dark');
            $out['front_theme_mode'] = in_array(($input['front_theme_mode'] ?? ''), $allowed_modes, true) ? $input['front_theme_mode'] : $defaults['front_theme_mode'];

            $allowed_shapes = array('rect', 'circle');
            $out['story_card_shape'] = in_array(($input['story_card_shape'] ?? ''), $allowed_shapes, true) ? $input['story_card_shape'] : $defaults['story_card_shape'];

            $allowed_rail_align = array('right', 'center', 'left');
            $out['story_rail_align'] = in_array(($input['story_rail_align'] ?? ''), $allowed_rail_align, true) ? $input['story_rail_align'] : $defaults['story_rail_align'];
            $out['viewer_background_blur'] = max(0, min(24, absint($input['viewer_background_blur'] ?? $defaults['viewer_background_blur'])));

            $allowed_alignments = array('left', 'center', 'right');
            $out['viewer_alignment'] = in_array(($input['viewer_alignment'] ?? ''), $allowed_alignments, true) ? $input['viewer_alignment'] : $defaults['viewer_alignment'];

            $allowed_orderby = array('date', 'modified', 'rand', 'comment_count');
            $out['query_orderby'] = in_array(($input['query_orderby'] ?? ''), $allowed_orderby, true) ? $input['query_orderby'] : $defaults['query_orderby'];

            $out['query_order'] = (($input['query_order'] ?? '') === 'ASC') ? 'ASC' : 'DESC';

            $out['accent_color']     = sanitize_hex_color($input['accent_color'] ?? $defaults['accent_color']) ?: $defaults['accent_color'];
            $out['secondary_color']  = sanitize_hex_color($input['secondary_color'] ?? $defaults['secondary_color']) ?: $defaults['secondary_color'];
            $out['light_text_color'] = sanitize_hex_color($input['light_text_color'] ?? $defaults['light_text_color']) ?: $defaults['light_text_color'];
            $out['dark_text_color']  = sanitize_hex_color($input['dark_text_color'] ?? $defaults['dark_text_color']) ?: $defaults['dark_text_color'];

            $out['cta_text']            = sanitize_text_field($input['cta_text'] ?? $defaults['cta_text']);
            $out['logo_url']            = esc_url_raw($input['logo_url'] ?? '');
            $out['fallback_logo_url']   = esc_url_raw($input['fallback_logo_url'] ?? $defaults['fallback_logo_url']);
            $out['html2canvas_theme']   = sanitize_text_field($input['html2canvas_theme'] ?? $defaults['html2canvas_theme']);
            $out['html2canvas_uploads'] = sanitize_text_field($input['html2canvas_uploads'] ?? $defaults['html2canvas_uploads']);

            $out['sponsored_label'] = sanitize_text_field($input['sponsored_label'] ?? $defaults['sponsored_label']);
            // UTM: keep only a safe query-string-ish value (letters, digits, =, &, _, -, %, .).
            $utm = isset($input['sponsored_utm']) ? (string) $input['sponsored_utm'] : $defaults['sponsored_utm'];
            $utm = ltrim(trim($utm), '?&');
            $utm = preg_replace('/[^A-Za-z0-9=&_%\.\-]/', '', $utm);
            $out['sponsored_utm'] = $utm;

            $raw_cats = $input['category_slugs'] ?? $defaults['category_slugs'];
            if (is_array($raw_cats)) {
                $out['category_slugs'] = array_values(array_filter(array_map('sanitize_title', $raw_cats)));
            } else {
                $pieces = preg_split('/[\r\n,]+/', (string) $raw_cats);
                $out['category_slugs'] = array_values(array_filter(array_map('sanitize_title', $pieces)));
            }
            if (empty($out['category_slugs'])) {
                $out['category_slugs'] = $defaults['category_slugs'];
            }

            $checkboxes = array(
                'show_section_header', 'show_section_title', 'show_nav_arrows', 'show_archive',
                'show_excerpt', 'show_date', 'show_logo', 'show_download', 'show_theme_switcher',
                'show_timer', 'show_cta', 'show_views', 'enable_video', 'video_autoplay',
                'enable_aparat', 'enable_swipe', 'enable_keyboard', 'enable_glass_effect',
                'enable_sponsored_badge', 'enable_ad_slot', 'append_utm', 'enable_analytics',
                'enable_comments', 'comments_allow_guest',
            );

            foreach ($checkboxes as $key) {
                $out[$key] = $this->bool($input[$key] ?? 0);
            }

            $allowed_sources = array('posts', 'stories', 'both');
            $out['story_source'] = in_array(($input['story_source'] ?? ''), $allowed_sources, true) ? $input['story_source'] : $defaults['story_source'];

            $out['submit_shortcode_title'] = sanitize_text_field($input['submit_shortcode_title'] ?? $defaults['submit_shortcode_title']);
            $out['submit_intro'] = sanitize_textarea_field($input['submit_intro'] ?? $defaults['submit_intro']);
            $out['submit_success_message'] = sanitize_text_field($input['submit_success_message'] ?? $defaults['submit_success_message']);
            $out['submit_button_text'] = sanitize_text_field($input['submit_button_text'] ?? $defaults['submit_button_text']);
            $out['submit_max_image_size'] = max(1, min(100, absint($input['submit_max_image_size'] ?? $defaults['submit_max_image_size'])));
            $out['story_expire_days'] = max(0, min(365, absint($input['story_expire_days'] ?? $defaults['story_expire_days'])));
            $out['engagement_mode'] = in_array(($input['engagement_mode'] ?? ''), array('simulated', 'real'), true) ? $input['engagement_mode'] : $defaults['engagement_mode'];
            $out['sim_views_min'] = max(0, min(1000000, absint($input['sim_views_min'] ?? $defaults['sim_views_min'])));
            $out['sim_views_max'] = max($out['sim_views_min'], min(1000000, absint($input['sim_views_max'] ?? $defaults['sim_views_max'])));
            $out['submit_price'] = max(1000, min(500000000, absint($input['submit_price'] ?? $defaults['submit_price'])));
            $out['submit_express_fee'] = max(0, min(500000000, absint($input['submit_express_fee'] ?? $defaults['submit_express_fee'])));
            $out['zarinpal_merchant_id'] = sanitize_text_field($input['zarinpal_merchant_id'] ?? $defaults['zarinpal_merchant_id']);
            $out['paid_story_status'] = in_array(($input['paid_story_status'] ?? ''), array('publish', 'pending'), true) ? $input['paid_story_status'] : $defaults['paid_story_status'];

            // Coupons (repeatable). Each: code, type(percent|fixed), value, expiry, max_uses, active, used.
            $out['coupons'] = array();
            if (!empty($input['coupons']) && is_array($input['coupons'])) {
                $seen = array();
                foreach ($input['coupons'] as $c) {
                    if (!is_array($c)) {
                        continue;
                    }
                    $code = strtoupper(trim(sanitize_text_field($c['code'] ?? '')));
                    $code = preg_replace('/[^A-Z0-9_\-]/', '', $code);
                    if ($code === '' || isset($seen[$code])) {
                        continue;
                    }
                    $seen[$code] = true;
                    $type = (($c['type'] ?? 'percent') === 'fixed') ? 'fixed' : 'percent';
                    $value = absint($c['value'] ?? 0);
                    if ($type === 'percent') {
                        $value = max(1, min(100, $value));
                    } else {
                        $value = max(1, min(500000000, $value));
                    }
                    $out['coupons'][] = array(
                        'code'     => $code,
                        'type'     => $type,
                        'value'    => $value,
                        'expiry'   => sanitize_text_field($c['expiry'] ?? ''),
                        'max_uses' => absint($c['max_uses'] ?? 0),
                        'active'   => $this->bool($c['active'] ?? 0),
                        'used'     => absint($c['used'] ?? 0),
                    );
                }
            }

            $more_checkboxes = array(
                'enable_user_submission', 'show_add_story_tile', 'guest_submission', 'auto_publish_admin_story',
                'auto_publish_user_story', 'submit_requires_image', 'submit_allow_video_url',
                'submit_require_payment', 'zarinpal_sandbox', 'submit_allow_express',
            );
            foreach ($more_checkboxes as $key) {
                $out[$key] = $this->bool($input[$key] ?? 0);
            }

            $out['custom_css'] = wp_strip_all_tags($input['custom_css'] ?? '');

            return wp_parse_args($out, $defaults);
        }

        private function field_name($key) {
            return self::OPTION_KEY . '[' . esc_attr($key) . ']';
        }

        private function checkbox($options, $key, $label) {
            $checked = !empty($options[$key]) ? 'checked' : '';
            echo '<label class="storypro-sp-toggle"><span>' . esc_html($label) . '</span><input type="checkbox" name="' . esc_attr(self::OPTION_KEY . '[' . $key . ']') . '" value="1" ' . $checked . '><i class="storypro-sp-switch"></i></label>';
        }

        /** Render one coupon editor row (used for existing rows and the JS add-template). */
        private function render_coupon_row($index, $c = array()) {
            $base = self::OPTION_KEY . '[coupons][' . $index . ']';
            $code   = isset($c['code']) ? $c['code'] : '';
            $type   = (isset($c['type']) && $c['type'] === 'fixed') ? 'fixed' : 'percent';
            $value  = isset($c['value']) ? absint($c['value']) : '';
            $expiry = isset($c['expiry']) ? $c['expiry'] : '';
            $max    = isset($c['max_uses']) ? absint($c['max_uses']) : 0;
            $active = !empty($c['active']);
            $used   = isset($c['used']) ? absint($c['used']) : 0;
            ob_start(); ?>
            <div class="storypro-sp-coupon-row" data-coupon-row>
                <div class="cc-coupon-grid">
                    <label class="cc-cf cc-cf-code"><span>کد تخفیف</span><input type="text" name="<?php echo esc_attr($base . '[code]'); ?>" value="<?php echo esc_attr($code); ?>" placeholder="OFF20" dir="ltr"></label>
                    <label class="cc-cf"><span>نوع</span>
                        <select name="<?php echo esc_attr($base . '[type]'); ?>">
                            <option value="percent" <?php selected($type, 'percent'); ?>>درصدی (٪)</option>
                            <option value="fixed" <?php selected($type, 'fixed'); ?>>مبلغ ثابت (تومان)</option>
                        </select>
                    </label>
                    <label class="cc-cf"><span>مقدار</span><input type="number" min="1" name="<?php echo esc_attr($base . '[value]'); ?>" value="<?php echo esc_attr($value); ?>"></label>
                    <label class="cc-cf"><span>تاریخ انقضا</span><input type="date" name="<?php echo esc_attr($base . '[expiry]'); ?>" value="<?php echo esc_attr($expiry); ?>"></label>
                    <label class="cc-cf"><span>سقف استفاده</span><input type="number" min="0" name="<?php echo esc_attr($base . '[max_uses]'); ?>" value="<?php echo esc_attr($max); ?>" placeholder="۰ = نامحدود"></label>
                </div>
                <div class="cc-coupon-foot">
                    <label class="cc-coupon-active"><input type="checkbox" name="<?php echo esc_attr($base . '[active]'); ?>" value="1" <?php checked($active); ?>> فعال</label>
                    <span class="cc-coupon-used">استفاده‌شده: <?php echo esc_html(number_format_i18n($used)); ?></span>
                    <input type="hidden" name="<?php echo esc_attr($base . '[used]'); ?>" value="<?php echo esc_attr($used); ?>">
                    <button type="button" class="cc-coupon-del" data-del-coupon aria-label="حذف کد تخفیف">حذف</button>
                </div>
            </div>
            <?php
            return ob_get_clean();
        }

        /**
         * Aggregate dashboard stats (memoized per request).
         */
        private function get_dashboard_stats() {
            if (is_array($this->stats_cache)) {
                return $this->stats_cache;
            }

            $counts = wp_count_posts('storypro_story');
            $published = isset($counts->publish) ? (int) $counts->publish : 0;
            $pending   = isset($counts->pending) ? (int) $counts->pending : 0;

            // Build last 7 days chart from the rolling daily option.
            $daily = get_option(self::DAILY_KEY, array());
            if (!is_array($daily)) {
                $daily = array();
            }

            $labels = array();
            $views  = array();
            $clicks = array();
            $sum_views = 0;
            $sum_clicks = 0;

            for ($i = 6; $i >= 0; $i--) {
                $day = date('Y-m-d', current_time('timestamp') - ($i * DAY_IN_SECONDS));
                $v = isset($daily[$day]['v']) ? (int) $daily[$day]['v'] : 0;
                $c = isset($daily[$day]['c']) ? (int) $daily[$day]['c'] : 0;
                $labels[] = date_i18n('D', current_time('timestamp') - ($i * DAY_IN_SECONDS));
                $views[]  = $v;
                $clicks[] = $c;
                $sum_views  += $v;
                $sum_clicks += $c;
            }

            $ctr = $sum_views > 0 ? round(($sum_clicks / $sum_views) * 100) : 0;

            // Top stories by lifetime views.
            $top = array();
            $types = array_merge(array('storypro_story'), $this->get_story_source_post_types());
            $top_q = new WP_Query(array(
                'post_type'              => $types,
                'post_status'            => 'publish',
                'posts_per_page'         => 5,
                'no_found_rows'          => true,
                'meta_key'               => '_storypro_story_views',
                'orderby'                => 'meta_value_num',
                'order'                  => 'DESC',
                'meta_query'             => array(
                    array('key' => '_storypro_story_views', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC'),
                ),
            ));
            if ($top_q->have_posts()) {
                while ($top_q->have_posts()) {
                    $top_q->the_post();
                    $pid = get_the_ID();
                    $top[] = array(
                        'title'  => get_the_title($pid),
                        'thumb'  => get_the_post_thumbnail_url($pid, 'thumbnail'),
                        'views'  => absint(get_post_meta($pid, '_storypro_story_views', true)),
                        'clicks' => absint(get_post_meta($pid, '_storypro_story_clicks', true)),
                    );
                }
                wp_reset_postdata();
            }
            $max_views = 0;
            foreach ($top as $t) {
                if ($t['views'] > $max_views) {
                    $max_views = $t['views'];
                }
            }

            $this->stats_cache = array(
                'published'  => $published,
                'pending'    => $pending,
                'sum_views'  => $sum_views,
                'sum_clicks' => $sum_clicks,
                'ctr'        => $ctr,
                'top'        => $top,
                'max_views'  => $max_views,
                'chart'      => array('labels' => $labels, 'views' => $views, 'clicks' => $clicks),
            );

            return $this->stats_cache;
        }

        /**
         * Gather paid / رپورتاژ submission data for the dashboard tracking panel.
         */
        private function get_paid_stories_report() {
            $posts = get_posts(array(
                'post_type'           => 'storypro_story',
                'post_status'         => array('draft', 'pending', 'publish', 'private', 'future'),
                'posts_per_page'      => 300,
                'orderby'             => 'date',
                'order'               => 'DESC',
                'no_found_rows'       => true,
                'ignore_sticky_posts' => true,
                'meta_query'          => array(array('key' => '_storypro_story_pay_status', 'compare' => 'EXISTS')),
            ));

            $rows = array();
            $revenue = 0; $paid = 0; $failed = 0; $pending_pay = 0;

            foreach ($posts as $p) {
                $pid = $p->ID;
                $pay_status = (string) get_post_meta($pid, '_storypro_story_pay_status', true);
                $amount = absint(get_post_meta($pid, '_storypro_story_amount', true));
                $is_express = get_post_meta($pid, '_storypro_story_express', true) === '1';

                if ($pay_status === 'paid') {
                    $revenue += $amount; $paid++;
                } elseif ($pay_status === 'failed' || $pay_status === 'canceled') {
                    $failed++;
                } else {
                    $pending_pay++;
                }

                $rows[] = array(
                    'id'          => $pid,
                    'title'       => get_the_title($pid) ?: '(بدون عنوان)',
                    'mobile'      => (string) get_post_meta($pid, '_storypro_story_submitter_mobile', true),
                    'email'       => (string) get_post_meta($pid, '_storypro_story_submitter_email', true),
                    'amount'      => $amount,
                    'pay_status'  => $pay_status,
                    'express'     => $is_express,
                    'ref_id'      => (string) get_post_meta($pid, '_storypro_story_ref_id', true),
                    'post_status' => $p->post_status,
                    'date'        => get_the_date('Y/m/d - H:i', $pid),
                    'edit'        => get_edit_post_link($pid, ''),
                );
            }

            return array(
                'rows'    => $rows,
                'revenue' => $revenue,
                'paid'    => $paid,
                'failed'  => $failed,
                'pending' => $pending_pay,
                'total'   => count($rows),
            );
        }

        /**
         * AJAX: record a view or CTA click for a story (no PII, simple counters).
         */
        public function ajax_track() {
            $options = $this->get_options();
            if (empty($options['enable_analytics'])) {
                wp_send_json_error(array('reason' => 'disabled'));
            }

            if (!check_ajax_referer('storypro_story_track', 'nonce', false)) {
                wp_send_json_error(array('reason' => 'nonce'));
            }

            $id    = isset($_POST['id']) ? absint($_POST['id']) : 0;
            $event = isset($_POST['event']) ? sanitize_key(wp_unslash($_POST['event'])) : '';

            if (!$id || !in_array($event, array('view', 'click'), true)) {
                wp_send_json_error(array('reason' => 'bad_request'));
            }

            $post = get_post($id);
            if (!$post || $post->post_status !== 'publish') {
                wp_send_json_error(array('reason' => 'invalid_post'));
            }

            $allowed_types = array_merge(array('storypro_story'), $this->get_story_source_post_types());
            if (!in_array($post->post_type, $allowed_types, true)) {
                wp_send_json_error(array('reason' => 'invalid_type'));
            }

            $meta_key = ($event === 'view') ? '_storypro_story_views' : '_storypro_story_clicks';
            $count = absint(get_post_meta($id, $meta_key, true));
            update_post_meta($id, $meta_key, $count + 1);

            // Rolling daily totals (pruned to ~30 days).
            $daily = get_option(self::DAILY_KEY, array());
            if (!is_array($daily)) {
                $daily = array();
            }
            $today = current_time('Y-m-d');
            if (!isset($daily[$today]) || !is_array($daily[$today])) {
                $daily[$today] = array('v' => 0, 'c' => 0);
            }
            $daily[$today][($event === 'view') ? 'v' : 'c']++;

            if (count($daily) > 40) {
                ksort($daily);
                $daily = array_slice($daily, -30, null, true);
            }
            update_option(self::DAILY_KEY, $daily, false);

            wp_send_json_success();
        }

        /**
         * AJAX: handle a story submission from the in-rail "add story" modal.
         * Returns JSON {success, data:{message, published}}.
         */
        public function ajax_submit_story() {
            $options = $this->get_options();

            if (empty($options['enable_user_submission'])) {
                wp_send_json_error(array('message' => 'ارسال استوری در حال حاضر غیرفعال است.'));
            }
            if (!check_ajax_referer('storypro_story_submit', 'nonce', false)) {
                wp_send_json_error(array('message' => 'درخواست نامعتبر است. صفحه را تازه کنید و دوباره تلاش کنید.'));
            }
            $require_payment = !empty($options['submit_require_payment']);
            if (!is_user_logged_in() && empty($options['guest_submission']) && !$require_payment) {
                wp_send_json_error(array('message' => 'برای ارسال استوری باید وارد حساب کاربری شوید.'));
            }

            $title   = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
            $content = isset($_POST['text']) ? wp_kses_post(wp_unslash($_POST['text'])) : '';
            $link    = isset($_POST['link']) ? esc_url_raw(wp_unslash($_POST['link'])) : '';
            $video   = isset($_POST['video']) ? esc_url_raw(wp_unslash($_POST['video'])) : '';
            $type    = isset($_POST['type']) ? sanitize_key(wp_unslash($_POST['type'])) : 'image';
            $mobile  = isset($_POST['mobile']) ? sanitize_text_field(wp_unslash($_POST['mobile'])) : '';
            $email   = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
            $express = (!empty($options['submit_allow_express']) && !empty($_POST['express'])) ? 1 : 0;
            $coupon_code = isset($_POST['coupon']) ? sanitize_text_field(wp_unslash($_POST['coupon'])) : '';
            $allowed_durations = array(24, 48, 72);
            $duration = isset($_POST['duration']) ? absint($_POST['duration']) : 24;
            if (!in_array($duration, $allowed_durations, true)) { $duration = 24; }

            if (!in_array($type, array('image', 'video', 'aparat'), true)) {
                $type = 'image';
            }
            if ($title === '') {
                wp_send_json_error(array('message' => 'عنوان استوری را وارد کنید.'));
            }
            if (mb_strlen($title) > 120) {
                wp_send_json_error(array('message' => 'عنوان استوری بیش از حد طولانی است.'));
            }
            if (empty($options['submit_allow_video_url'])) {
                $video = ''; $type = 'image';
            }

            $has_file = !empty($_FILES['image']['name']);
            if (!empty($options['submit_requires_image']) && !$has_file) {
                wp_send_json_error(array('message' => 'انتخاب تصویر برای استوری الزامی است.'));
            }
            if ($require_payment && $mobile === '') {
                wp_send_json_error(array('message' => 'برای پرداخت، شماره موبایل را وارد کنید.'));
            }

            $status = 'pending';
            if (current_user_can('manage_options') && !empty($options['auto_publish_admin_story'])) {
                $status = 'publish';
            } elseif (is_user_logged_in() && !empty($options['auto_publish_user_story'])) {
                $status = 'publish';
            }
            if ($require_payment) {
                $status = 'draft'; // stays draft until payment is verified
            }

            $post_id = wp_insert_post(array(
                'post_type'    => 'storypro_story',
                'post_status'  => $status,
                'post_title'   => $title,
                'post_content' => $content,
                'post_excerpt' => wp_trim_words(wp_strip_all_tags($content), 24, '...'),
                'post_author'  => get_current_user_id(),
            ), true);

            if (is_wp_error($post_id)) {
                wp_send_json_error(array('message' => 'ثبت استوری انجام نشد. لطفاً دوباره تلاش کنید.'));
            }

            update_post_meta($post_id, '_storypro_story_type', $type);
            update_post_meta($post_id, '_storypro_story_link', $link);
            update_post_meta($post_id, '_storypro_story_video_url', $video);
            update_post_meta($post_id, '_storypro_story_user_submitted', '1');
            update_post_meta($post_id, '_storypro_story_duration_hours', $duration);

            if (!empty($options['story_expire_days'])) {
                $expire_ts = current_time('timestamp') + (DAY_IN_SECONDS * absint($options['story_expire_days']));
                update_post_meta($post_id, '_storypro_story_expire_date', date('Y-m-d', $expire_ts));
            }

            if ($has_file) {
                $max_bytes = absint($options['submit_max_image_size']) * 1024 * 1024;
                if (!empty($_FILES['image']['size']) && $_FILES['image']['size'] > $max_bytes) {
                    wp_delete_post($post_id, true);
                    wp_send_json_error(array('message' => 'حجم تصویر بیشتر از حد مجاز است.'));
                }

                $allowed = array('image/jpeg', 'image/png', 'image/webp', 'image/gif');
                $file_type = !empty($_FILES['image']['type']) ? sanitize_mime_type($_FILES['image']['type']) : '';

                if (!function_exists('wp_check_filetype_and_ext')) {
                    require_once ABSPATH . 'wp-admin/includes/file.php';
                }
                $checked_file = wp_check_filetype_and_ext(
                    !empty($_FILES['image']['tmp_name']) ? $_FILES['image']['tmp_name'] : '',
                    !empty($_FILES['image']['name']) ? sanitize_file_name(wp_unslash($_FILES['image']['name'])) : ''
                );
                if (empty($checked_file['type']) || !in_array($checked_file['type'], $allowed, true)) {
                    wp_delete_post($post_id, true);
                    wp_send_json_error(array('message' => 'فرمت واقعی تصویر مجاز نیست. JPG، PNG، WEBP یا GIF انتخاب کنید.'));
                }
                if (!in_array($file_type, $allowed, true)) {
                    wp_delete_post($post_id, true);
                    wp_send_json_error(array('message' => 'فرمت تصویر مجاز نیست. JPG، PNG، WEBP یا GIF انتخاب کنید.'));
                }

                require_once ABSPATH . 'wp-admin/includes/file.php';
                require_once ABSPATH . 'wp-admin/includes/media.php';
                require_once ABSPATH . 'wp-admin/includes/image.php';

                $attachment_id = media_handle_upload('image', $post_id);
                if (is_wp_error($attachment_id)) {
                    wp_delete_post($post_id, true);
                    wp_send_json_error(array('message' => 'آپلود تصویر با خطا مواجه شد.'));
                }
                set_post_thumbnail($post_id, $attachment_id);
            }

            // ---- Paid submission: apply coupon, then create ZarinPal payment ----
            if ($require_payment) {
                $days = max(1, intval($duration / 24));
                $base = absint($options['submit_price']) * $days;
                if ($express) {
                    $base += absint($options['submit_express_fee']);
                }

                $amount = $base;
                $applied_coupon = '';
                $discount = 0;
                if ($coupon_code !== '') {
                    $cv = $this->validate_coupon($coupon_code, $base);
                    if (empty($cv['valid'])) {
                        wp_delete_post($post_id, true);
                        wp_send_json_error(array('message' => $cv['message']));
                    }
                    $applied_coupon = $cv['code'];
                    $discount = absint($cv['discount']);
                    $amount = absint($cv['final']);
                }

                update_post_meta($post_id, '_storypro_story_amount', $amount);
                update_post_meta($post_id, '_storypro_story_express', $express ? '1' : '0');
                update_post_meta($post_id, '_storypro_story_submitter_mobile', $mobile);
                update_post_meta($post_id, '_storypro_story_submitter_email', $email);
                if ($applied_coupon !== '') {
                    update_post_meta($post_id, '_storypro_story_coupon', $applied_coupon);
                    update_post_meta($post_id, '_storypro_story_discount', $discount);
                }

                // Free order (100% / large coupon): skip the gateway entirely.
                if ($amount < 1000) {
                    update_post_meta($post_id, '_storypro_story_paid', '1');
                    update_post_meta($post_id, '_storypro_story_pay_status', 'paid');
                    update_post_meta($post_id, '_storypro_story_ref_id', 'COUPON-FREE');
                    if ($applied_coupon !== '') {
                        $this->increment_coupon_usage($applied_coupon);
                    }
                    $new_status = ($options['paid_story_status'] === 'pending') ? 'pending' : 'publish';
                    wp_update_post(array('ID' => $post_id, 'post_status' => $new_status));
                    wp_send_json_success(array(
                        'message'   => $options['submit_success_message'],
                        'published' => ($new_status === 'publish'),
                    ));
                }

                update_post_meta($post_id, '_storypro_story_paid', '0');
                update_post_meta($post_id, '_storypro_story_pay_status', 'unpaid');

                $callback = add_query_arg('storypro_sp_verify', '1', home_url('/'));
                $desc = 'انتشار استوری در ' . get_bloginfo('name') . ' — ' . wp_trim_words($title, 8, '');
                $pay = $this->zarinpal_request($amount, $callback, $desc, $email, $mobile);

                if (is_wp_error($pay)) {
                    wp_delete_post($post_id, true);
                    wp_send_json_error(array('message' => 'اتصال به درگاه پرداخت ناموفق بود: ' . $pay->get_error_message()));
                }

                update_post_meta($post_id, '_storypro_story_authority', $pay['authority']);
                wp_send_json_success(array(
                    'redirect' => $pay['startpay'],
                    'message'  => 'در حال انتقال به درگاه پرداخت زرین‌پال...',
                ));
            }

            wp_send_json_success(array(
                'message'   => $options['submit_success_message'],
                'published' => ($status === 'publish'),
            ));
        }

        /** ZarinPal v4 endpoints (production or sandbox). */
        private function zarinpal_endpoints() {
            $opts = $this->get_options();
            $base = !empty($opts['zarinpal_sandbox']) ? 'https://sandbox.zarinpal.com' : 'https://payment.zarinpal.com';
            return array(
                'request'  => $base . '/pg/v4/payment/request.json',
                'verify'   => $base . '/pg/v4/payment/verify.json',
                'startpay' => $base . '/pg/StartPay/',
            );
        }

        /** Create a ZarinPal payment request. Amount is in Toman (currency IRT). */
        private function zarinpal_request($amount_toman, $callback, $desc, $email, $mobile) {
            $opts = $this->get_options();
            $ep = $this->zarinpal_endpoints();
            $payload = array(
                'merchant_id'  => trim($opts['zarinpal_merchant_id']),
                'currency'     => 'IRT',
                'amount'       => (int) $amount_toman,
                'callback_url' => $callback,
                'description'  => $desc,
                'metadata'     => array('mobile' => $mobile, 'email' => $email),
            );
            $res = wp_remote_post($ep['request'], array(
                'timeout' => 30,
                'headers' => array('Content-Type' => 'application/json', 'Accept' => 'application/json'),
                'body'    => wp_json_encode($payload),
            ));
            if (is_wp_error($res)) {
                return $res;
            }
            $data = json_decode(wp_remote_retrieve_body($res), true);
            if (!empty($data['data']['authority']) && isset($data['data']['code']) && (int) $data['data']['code'] === 100) {
                return array(
                    'authority' => $data['data']['authority'],
                    'startpay'  => $ep['startpay'] . $data['data']['authority'],
                );
            }
            $msg = 'کد خطای نامشخص';
            if (!empty($data['errors'])) {
                $msg = is_array($data['errors']) ? wp_json_encode($data['errors'], JSON_UNESCAPED_UNICODE) : (string) $data['errors'];
            }
            return new WP_Error('zarinpal_request', $msg);
        }

        /** Verify a ZarinPal payment. Amount must match the request (Toman / IRT). */
        private function zarinpal_verify($amount_toman, $authority) {
            $opts = $this->get_options();
            $ep = $this->zarinpal_endpoints();
            $payload = array(
                'merchant_id' => trim($opts['zarinpal_merchant_id']),
                'currency'    => 'IRT',
                'amount'      => (int) $amount_toman,
                'authority'   => $authority,
            );
            $res = wp_remote_post($ep['verify'], array(
                'timeout' => 30,
                'headers' => array('Content-Type' => 'application/json', 'Accept' => 'application/json'),
                'body'    => wp_json_encode($payload),
            ));
            if (is_wp_error($res)) {
                return $res;
            }
            $data = json_decode(wp_remote_retrieve_body($res), true);
            $code = isset($data['data']['code']) ? (int) $data['data']['code'] : 0;
            if ($code === 100 || $code === 101) {
                return array(
                    'ref_id' => isset($data['data']['ref_id']) ? $data['data']['ref_id'] : '',
                    'code'   => $code,
                );
            }
            return new WP_Error('zarinpal_verify', 'پرداخت تأیید نشد');
        }

        /**
         * Validate a discount coupon against a base amount (Toman).
         * Returns array(valid, code, type, value, discount, final[, message]).
         */
        private function validate_coupon($code, $base_amount) {
            $code = strtoupper(trim((string) $code));
            $base_amount = absint($base_amount);
            if ($code === '') {
                return array('valid' => false, 'message' => 'کد تخفیف را وارد کنید.');
            }
            $options = $this->get_options();
            $coupons = isset($options['coupons']) && is_array($options['coupons']) ? $options['coupons'] : array();
            $today = current_time('Y-m-d');

            foreach ($coupons as $c) {
                if (strtoupper($c['code']) !== $code) {
                    continue;
                }
                if (empty($c['active'])) {
                    return array('valid' => false, 'message' => 'این کد تخفیف غیرفعال است.');
                }
                if (!empty($c['expiry']) && $c['expiry'] < $today) {
                    return array('valid' => false, 'message' => 'این کد تخفیف منقضی شده است.');
                }
                if (!empty($c['max_uses']) && absint($c['used']) >= absint($c['max_uses'])) {
                    return array('valid' => false, 'message' => 'ظرفیت استفاده از این کد تخفیف به پایان رسیده است.');
                }
                $type = ($c['type'] === 'fixed') ? 'fixed' : 'percent';
                $value = absint($c['value']);
                if ($type === 'percent') {
                    $discount = (int) floor($base_amount * $value / 100);
                } else {
                    $discount = min($value, $base_amount);
                }
                $final = max(0, $base_amount - $discount);
                return array(
                    'valid'    => true,
                    'code'     => $c['code'],
                    'type'     => $type,
                    'value'    => $value,
                    'discount' => $discount,
                    'final'    => $final,
                );
            }
            return array('valid' => false, 'message' => 'کد تخفیف نامعتبر است.');
        }

        /** Increment a coupon's usage counter (called on successful payment / free order). */
        private function increment_coupon_usage($code) {
            $code = strtoupper(trim((string) $code));
            if ($code === '') {
                return;
            }
            $options = get_option(self::OPTION_KEY, array());
            if (empty($options['coupons']) || !is_array($options['coupons'])) {
                return;
            }
            $changed = false;
            foreach ($options['coupons'] as $i => $c) {
                if (strtoupper($c['code']) === $code) {
                    $options['coupons'][$i]['used'] = absint($c['used'] ?? 0) + 1;
                    $changed = true;
                    break;
                }
            }
            if ($changed) {
                update_option(self::OPTION_KEY, $options);
            }
        }

        /** AJAX: validate a coupon and return the discount for the current total. */
        public function ajax_apply_coupon() {
            if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'storypro_story_submit')) {
                wp_send_json_error(array('message' => 'درخواست نامعتبر است. صفحه را رفرش کنید.'));
            }
            $options = $this->get_options();
            if (empty($options['submit_require_payment'])) {
                wp_send_json_error(array('message' => 'کد تخفیف در دسترس نیست.'));
            }
            $code = isset($_POST['code']) ? sanitize_text_field(wp_unslash($_POST['code'])) : '';
            $express = (!empty($options['submit_allow_express']) && !empty($_POST['express'])) ? 1 : 0;
            $base = absint($options['submit_price']) + ($express ? absint($options['submit_express_fee']) : 0);

            $result = $this->validate_coupon($code, $base);
            if (empty($result['valid'])) {
                wp_send_json_error(array('message' => $result['message']));
            }
            $label = ($result['type'] === 'percent')
                ? ($result['value'] . '٪ تخفیف')
                : (number_format($result['value']) . ' تومان تخفیف');
            wp_send_json_success(array(
                'code'     => $result['code'],
                'type'     => $result['type'],
                'value'    => $result['value'],
                'discount' => $result['discount'],
                'final'    => $result['final'],
                'label'    => $label,
                'message'  => 'کد تخفیف اعمال شد: ' . $label,
            ));
        }

        /** AJAX: register a real like (double-tap) on a story; stored in post meta. */
        public function ajax_like() {
            if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'storypro_story_track')) {
                wp_send_json_error(array('message' => 'invalid'));
            }
            $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
            if (!$id || get_post_status($id) !== 'publish') {
                wp_send_json_error(array('message' => 'not_found'));
            }
            $likes = absint(get_post_meta($id, '_storypro_story_real_likes', true)) + 1;
            update_post_meta($id, '_storypro_story_real_likes', $likes);
            wp_send_json_success(array('likes' => $likes));
        }

        /** Best-effort client IP for comment records. */
        private function client_ip() {
            return isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        }

        /** Shape a WP_Comment for the front-end JSON. */
        private function format_comment_for_json($comment) {
            if (!$comment) {
                return null;
            }
            $name = ($comment->comment_author !== '') ? $comment->comment_author : 'کاربر';
            $gmt = $comment->comment_date_gmt ? $comment->comment_date_gmt : $comment->comment_date;
            $ts = strtotime($gmt . ' GMT');
            if (!$ts) { $ts = time(); }
            return array(
                'id'     => (int) $comment->comment_ID,
                'author' => wp_strip_all_tags($name),
                'text'   => wp_strip_all_tags($comment->comment_content),
                'ago'    => human_time_diff($ts, time()) . ' پیش',
                'likes'  => absint(get_comment_meta($comment->comment_ID, '_storypro_clike', true)),
                'parent' => (int) $comment->comment_parent,
            );
        }

        /** AJAX: post a story comment (published immediately, without approval). */
        public function ajax_post_comment() {
            if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'storypro_story_track')) {
                wp_send_json_error(array('message' => 'invalid'));
            }
            $options = $this->get_options();
            if (empty($options['enable_comments'])) {
                wp_send_json_error(array('message' => 'امکان ثبت نظر غیرفعال است.'));
            }
            $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
            if (!$id || get_post_status($id) !== 'publish') {
                wp_send_json_error(array('message' => 'استوری یافت نشد.'));
            }
            $content = isset($_POST['text']) && is_scalar($_POST['text']) ? trim(wp_strip_all_tags(wp_unslash((string) $_POST['text']))) : '';
            if ($content === '') {
                wp_send_json_error(array('message' => 'متن نظر خالی است.'));
            }
            if (function_exists('mb_substr') && mb_strlen($content) > 500) {
                $content = mb_substr($content, 0, 500);
            }

            $user = wp_get_current_user();
            if ($user && $user->ID) {
                $author  = $user->display_name;
                $email   = $user->user_email;
                $user_id = $user->ID;
            } else {
                if (empty($options['comments_allow_guest'])) {
                    wp_send_json_error(array('message' => 'برای ثبت نظر ابتدا وارد شوید.'));
                }
                $author = isset($_POST['name']) && is_scalar($_POST['name']) ? trim(wp_strip_all_tags(wp_unslash((string) $_POST['name']))) : '';
                if ($author === '') { $author = 'کاربر مهمان'; }
                if (function_exists('mb_substr') && mb_strlen($author) > 40) { $author = mb_substr($author, 0, 40); }
                $email   = '';
                $user_id = 0;
            }

            if (function_exists('wp_check_comment_disallowed_list') &&
                wp_check_comment_disallowed_list($author, $email, '', $content, $this->client_ip(), '')) {
                wp_send_json_error(array('message' => 'این نظر قابل ثبت نیست.'));
            }

            // Reply target (one level deep; replies-to-replies attach to the top comment).
            $parent = isset($_POST['parent']) ? absint($_POST['parent']) : 0;
            if ($parent) {
                $pc = get_comment($parent);
                if (!$pc || (int) $pc->comment_post_ID !== $id || $pc->comment_approved != 1) {
                    $parent = 0;
                } elseif ((int) $pc->comment_parent) {
                    $parent = (int) $pc->comment_parent;
                }
            }

            $comment_id = wp_insert_comment(array(
                'comment_post_ID'      => $id,
                'comment_author'       => $author,
                'comment_author_email' => $email,
                'comment_content'      => $content,
                'comment_type'         => 'comment',
                'comment_parent'       => $parent,
                'comment_approved'     => 1,
                'user_id'              => $user_id,
                'comment_author_IP'    => $this->client_ip(),
                'comment_agent'        => isset($_SERVER['HTTP_USER_AGENT']) ? substr(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])), 0, 254) : '',
            ));

            if (!$comment_id) {
                wp_send_json_error(array('message' => 'ثبت نظر انجام نشد. دوباره تلاش کنید.'));
            }
            wp_send_json_success(array(
                'comment' => $this->format_comment_for_json(get_comment($comment_id)),
                'count'   => (int) get_comments_number($id),
            ));
        }

        /** AJAX: fetch approved comments for a story (top-level with nested replies). */
        public function ajax_get_comments() {
            if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'storypro_story_track')) {
                wp_send_json_error(array('message' => 'invalid'));
            }
            $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
            if (!$id) {
                wp_send_json_error(array('message' => 'not_found'));
            }
            $all = get_comments(array(
                'post_id' => $id,
                'status'  => 'approve',
                'type'    => 'comment',
                'number'  => 300,
                'orderby' => 'comment_date_gmt',
                'order'   => 'ASC',
            ));
            $tops = array();
            $children = array();
            foreach ($all as $c) {
                if ((int) $c->comment_parent) {
                    $children[(int) $c->comment_parent][] = $c;
                } else {
                    $tops[] = $c;
                }
            }
            $tops = array_reverse($tops); // newest threads first
            $out = array();
            foreach ($tops as $c) {
                $row = $this->format_comment_for_json($c);
                $reps = array();
                if (!empty($children[(int) $c->comment_ID])) {
                    foreach ($children[(int) $c->comment_ID] as $rc) {
                        $shaped = $this->format_comment_for_json($rc);
                        if ($shaped) { $reps[] = $shaped; }
                    }
                }
                $row['replies'] = $reps;
                $out[] = $row;
            }
            wp_send_json_success(array('comments' => $out, 'count' => (int) get_comments_number($id)));
        }

        /** AJAX: like a comment (stored in comment meta). */
        public function ajax_like_comment() {
            if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'storypro_story_track')) {
                wp_send_json_error(array('message' => 'invalid'));
            }
            $cid = isset($_POST['comment_id']) ? absint($_POST['comment_id']) : 0;
            $comment = $cid ? get_comment($cid) : null;
            if (!$comment || $comment->comment_approved != 1) {
                wp_send_json_error(array('message' => 'not_found'));
            }
            $likes = absint(get_comment_meta($cid, '_storypro_clike', true)) + 1;
            update_comment_meta($cid, '_storypro_clike', $likes);
            wp_send_json_success(array('likes' => $likes));
        }

        /**
         * When a story is published, start its display-duration clock (used by the
         * user-submission slot to auto-hide the story after the chosen number of hours).
         */
        public function on_story_publish($new_status, $old_status, $post) {
            if (!$post || $post->post_type !== 'storypro_story') {
                return;
            }
            if ($new_status !== 'publish' || $old_status === 'publish') {
                return;
            }
            $hours = absint(get_post_meta($post->ID, '_storypro_story_duration_hours', true));
            if ($hours > 0 && !get_post_meta($post->ID, '_storypro_story_expire_ts', true)) {
                update_post_meta($post->ID, '_storypro_story_expire_ts', time() + $hours * HOUR_IN_SECONDS);
            }
        }

        /**
         * ZarinPal callback handler. Finds the draft story by authority, verifies the
         * payment, and publishes/queues it on success.
         */
        public function handle_payment_callback() {
            if (!isset($_GET['storypro_sp_verify'])) {
                return;
            }
            $authority = isset($_GET['Authority']) ? sanitize_text_field(wp_unslash($_GET['Authority'])) : '';
            $pay_status = isset($_GET['Status']) ? sanitize_text_field(wp_unslash($_GET['Status'])) : '';

            if ($authority === '') {
                wp_safe_redirect(add_query_arg('storypro_sp_result', 'failed', home_url('/')));
                exit;
            }

            $found = get_posts(array(
                'post_type'      => 'storypro_story',
                'post_status'    => array('draft', 'pending', 'publish'),
                'meta_key'       => '_storypro_story_authority',
                'meta_value'     => $authority,
                'posts_per_page' => 1,
                'fields'         => 'ids',
            ));
            $post_id = !empty($found) ? (int) $found[0] : 0;
            if (!$post_id) {
                wp_safe_redirect(add_query_arg('storypro_sp_result', 'failed', home_url('/')));
                exit;
            }

            // Idempotent: already verified.
            if (get_post_meta($post_id, '_storypro_story_paid', true) === '1') {
                $perm = get_permalink($post_id);
                wp_safe_redirect(add_query_arg('storypro_sp_result', 'success', $perm ? $perm : home_url('/')));
                exit;
            }

            if ($pay_status !== 'OK') {
                update_post_meta($post_id, '_storypro_story_pay_status', 'canceled');
                wp_safe_redirect(add_query_arg('storypro_sp_result', 'failed', home_url('/')));
                exit;
            }

            $options = $this->get_options();
            $amount = absint(get_post_meta($post_id, '_storypro_story_amount', true));
            if (!$amount) {
                $amount = absint($options['submit_price']);
            }

            $verify = $this->zarinpal_verify($amount, $authority);
            if (is_wp_error($verify)) {
                update_post_meta($post_id, '_storypro_story_pay_status', 'failed');
                wp_safe_redirect(add_query_arg('storypro_sp_result', 'failed', home_url('/')));
                exit;
            }

            update_post_meta($post_id, '_storypro_story_paid', '1');
            update_post_meta($post_id, '_storypro_story_pay_status', 'paid');
            update_post_meta($post_id, '_storypro_story_ref_id', $verify['ref_id']);

            $coupon_used = get_post_meta($post_id, '_storypro_story_coupon', true);
            if ($coupon_used) {
                $this->increment_coupon_usage($coupon_used);
            }

            $new_status = ($options['paid_story_status'] === 'pending') ? 'pending' : 'publish';
            wp_update_post(array('ID' => $post_id, 'post_status' => $new_status));

            if ($new_status === 'publish') {
                $perm = get_permalink($post_id);
                wp_safe_redirect(add_query_arg('storypro_sp_result', 'success', $perm ? $perm : home_url('/')));
                exit;
            }
            wp_safe_redirect(add_query_arg('storypro_sp_result', 'pending', home_url('/')));
            exit;
        }

        /** Print a small result banner after returning from the payment gateway. */
        public function payment_result_notice() {
            if (empty($_GET['storypro_sp_result'])) {
                return;
            }
            $r = sanitize_key($_GET['storypro_sp_result']);
            $options = $this->get_options();
            $messages = array(
                'success' => array('ok',  'پرداخت موفق بود و استوری شما منتشر شد. سپاس! 🎉'),
                'pending' => array('ok',  $options['submit_success_message']),
                'failed'  => array('err', 'پرداخت ناموفق بود یا لغو شد. در صورت کسر مبلغ، طی ۷۲ ساعت به حساب شما بازمی‌گردد.'),
            );
            if (!isset($messages[$r])) {
                return;
            }
            $kind = $messages[$r][0];
            $msg = $messages[$r][1];
            $bg = ($kind === 'ok') ? 'linear-gradient(135deg,#16a34a,#15803d)' : 'linear-gradient(135deg,#e11d48,#be123c)';
            ?>
            <div id="itd-sp-pay-result" dir="rtl" style="position:fixed;left:50%;top:18px;transform:translateX(-50%);z-index:2147483647;max-width:92vw;background:<?php echo $bg; ?>;color:#fff;padding:14px 20px;border-radius:16px;box-shadow:0 18px 50px rgba(0,0,0,.3);font-family:inherit;font-weight:800;font-size:14px;line-height:1.8;text-align:center;animation:itdSpResIn .35s ease">
                <?php echo esc_html($msg); ?>
            </div>
            <style>@keyframes itdSpResIn{from{opacity:0;transform:translate(-50%,-12px)}to{opacity:1;transform:translate(-50%,0)}}</style>
            <script>setTimeout(function(){var e=document.getElementById('itd-sp-pay-result');if(e){e.style.transition='opacity .4s';e.style.opacity='0';setTimeout(function(){e.remove();},420);}},6000);</script>
            <?php
        }

        public function settings_page() {
            if (!current_user_can('manage_options')) {
                return;
            }

            $options = $this->get_options();
            $categories = get_categories(array('hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC'));
            $stats = $this->get_dashboard_stats();
            ?>
            <div class="storypro-sp-admin" dir="rtl">
                <div class="storypro-sp-hero">
                    <div class="storypro-sp-hero-in">
                        <span class="storypro-sp-kicker">مرکز مدیریت استوری</span>
                        <h1>Dotkala Stories <span class="storypro-sp-ver">v<?php echo esc_html(self::VERSION); ?></span></h1>
                        <p>همه‌چیز را از یک‌جا کنترل کن: منبع و ترتیب استوری‌ها، طراحی، تایمر، آرشیو، فروش رپورتاژ و — برای اولین‌بار — آمار بازدید و کلیک هر استوری.</p>
                        <div class="storypro-sp-hero-actions">
                            <a class="storypro-sp-btn is-primary" href="<?php echo esc_url(admin_url('post-new.php?post_type=storypro_story')); ?>"><span class="dashicons dashicons-plus-alt2"></span> افزودن استوری جدید</a>
                            <a class="storypro-sp-btn" href="<?php echo esc_url(admin_url('edit.php?post_type=storypro_story')); ?>"><span class="dashicons dashicons-format-gallery"></span> مدیریت همه استوری‌ها</a>
                            <button type="button" class="storypro-sp-btn is-copy" data-cc-copy="[storypro_pro]"><span class="dashicons dashicons-shortcode"></span> <span>کپی شورت‌کد</span></button>
                            <button type="button" class="storypro-sp-btn is-copy" data-cc-copy="[storypro_story_submit]"><span class="dashicons dashicons-welcome-write-blog"></span> <span>شورت‌کد فرم ارسال</span></button>
                        </div>
                    </div>
                </div>

                <div class="storypro-sp-kpis">
                    <div class="storypro-sp-kpi">
                        <div class="storypro-sp-kpi-head"><span>استوری منتشرشده</span><span class="storypro-sp-kpi-ic">📚</span></div>
                        <div class="storypro-sp-kpi-val"><?php echo esc_html(number_format_i18n($stats['published'])); ?></div>
                        <div class="storypro-sp-kpi-sub">استوری‌های اختصاصی فعال</div>
                    </div>
                    <div class="storypro-sp-kpi">
                        <div class="storypro-sp-kpi-head"><span>بازدید (۷ روز)</span><span class="storypro-sp-kpi-ic">👁️</span></div>
                        <div class="storypro-sp-kpi-val"><?php echo esc_html(number_format_i18n($stats['sum_views'])); ?></div>
                        <div class="storypro-sp-kpi-sub">مجموع باز شدن استوری‌ها</div>
                    </div>
                    <div class="storypro-sp-kpi">
                        <div class="storypro-sp-kpi-head"><span>کلیک روی دکمه (۷ روز)</span><span class="storypro-sp-kpi-ic">🔗</span></div>
                        <div class="storypro-sp-kpi-val"><?php echo esc_html(number_format_i18n($stats['sum_clicks'])); ?></div>
                        <div class="storypro-sp-kpi-sub">نرخ کلیک: <?php echo esc_html(number_format_i18n($stats['ctr'])); ?>٪</div>
                    </div>
                    <div class="storypro-sp-kpi">
                        <div class="storypro-sp-kpi-head"><span>در انتظار بررسی</span><span class="storypro-sp-kpi-ic">⏳</span></div>
                        <div class="storypro-sp-kpi-val"><?php echo esc_html(number_format_i18n($stats['pending'])); ?></div>
                        <div class="storypro-sp-kpi-sub">ارسالی کاربران</div>
                    </div>
                </div>

                <?php if (!empty($options['enable_analytics'])) : ?>
                <div class="storypro-sp-panel">
                    <div class="storypro-sp-panel-head">
                        <div><h2>روند بازدید و کلیک</h2><p class="storypro-sp-lead">۷ روز گذشته</p></div>
                        <span class="storypro-sp-tag">Analytics</span>
                    </div>
                    <div class="storypro-sp-chart" id="storypro-chart" role="img" aria-label="نمودار بازدید و کلیک ۷ روز اخیر"></div>
                    <div class="storypro-sp-legend"><span><i style="background:var(--accent)"></i>بازدید</span><span><i style="background:var(--secondary)"></i>کلیک</span></div>
                </div>

                <div class="storypro-sp-panel">
                    <div class="storypro-sp-panel-head">
                        <div><h2>پربازدیدترین استوری‌ها</h2><p class="storypro-sp-lead">بر اساس مجموع بازدید</p></div>
                        <span class="storypro-sp-tag">Top Stories</span>
                    </div>
                    <?php if (empty($stats['top'])) : ?>
                        <div class="storypro-sp-empty">هنوز بازدیدی ثبت نشده. وقتی بازدیدکننده‌ها استوری‌ها را ببینند، اینجا پربازدیدترین‌ها ظاهر می‌شوند.</div>
                    <?php else : ?>
                        <div class="storypro-sp-toplist">
                            <?php foreach ($stats['top'] as $i => $t) :
                                $pct = $stats['max_views'] > 0 ? round(($t['views'] / $stats['max_views']) * 100) : 0; ?>
                                <div class="storypro-sp-trow">
                                    <div class="storypro-sp-trank"><?php echo esc_html(number_format_i18n($i + 1)); ?></div>
                                    <span class="storypro-sp-tthumb" style="background-image:url('<?php echo esc_url($t['thumb'] ?: ''); ?>')"></span>
                                    <div class="storypro-sp-tmeta">
                                        <h4><?php echo esc_html($t['title']); ?></h4>
                                        <div class="storypro-sp-tbar"><b style="width:<?php echo esc_attr($pct); ?>%"></b></div>
                                    </div>
                                    <div class="storypro-sp-tnum">
                                        <div class="v"><?php echo esc_html(number_format_i18n($t['views'])); ?></div>
                                        <div class="l"><?php echo esc_html(number_format_i18n($t['clicks'])); ?> کلیک</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php
                $paid_report = $this->get_paid_stories_report();
                $pay_labels = array(
                    'paid'     => array('پرداخت موفق', 'ok'),
                    'unpaid'   => array('در انتظار پرداخت', 'warn'),
                    'failed'   => array('ناموفق', 'bad'),
                    'canceled' => array('لغو شده', 'bad'),
                );
                $post_labels = array(
                    'publish' => array('منتشر شده', 'ok'),
                    'pending' => array('در انتظار تأیید', 'warn'),
                    'draft'   => array('پیش‌نویس', 'mut'),
                    'private' => array('خصوصی', 'mut'),
                    'future'  => array('زمان‌بندی', 'mut'),
                );
                ?>
                <div class="storypro-sp-panel" id="storypro-reportaj">
                    <div class="storypro-sp-panel-head">
                        <div><h2>استوری‌های رپورتاژی و پرداخت‌ها</h2><p class="storypro-sp-lead">پیگیری ارسال‌های پولی کاربران و وضعیت تراکنش‌ها</p></div>
                        <span class="storypro-sp-tag">رپورتاژ</span>
                    </div>

                    <div class="storypro-sp-paykpis">
                        <div class="storypro-sp-paykpi ok"><span class="n"><?php echo esc_html(number_format_i18n($paid_report['revenue'])); ?></span><span class="t">درآمد موفق (تومان)</span></div>
                        <div class="storypro-sp-paykpi"><span class="n"><?php echo esc_html(number_format_i18n($paid_report['paid'])); ?></span><span class="t">پرداخت موفق</span></div>
                        <div class="storypro-sp-paykpi warn"><span class="n"><?php echo esc_html(number_format_i18n($paid_report['pending'])); ?></span><span class="t">در انتظار پرداخت</span></div>
                        <div class="storypro-sp-paykpi bad"><span class="n"><?php echo esc_html(number_format_i18n($paid_report['failed'])); ?></span><span class="t">ناموفق / لغو</span></div>
                    </div>

                    <?php if (empty($paid_report['rows'])) : ?>
                        <div class="storypro-sp-empty">هنوز هیچ ارسال پولی‌ای ثبت نشده است. وقتی کاربری از طریق فرم پولی استوری بفرستد، اینجا قابل پیگیری می‌شود.</div>
                    <?php else : ?>
                        <div class="storypro-sp-paytable-wrap">
                            <table class="storypro-sp-paytable">
                                <thead>
                                    <tr>
                                        <th>استوری</th>
                                        <th>تماس</th>
                                        <th>مبلغ</th>
                                        <th>پرداخت</th>
                                        <th>انتشار</th>
                                        <th>کد پیگیری</th>
                                        <th>تاریخ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($paid_report['rows'] as $row) :
                                        $pl = isset($pay_labels[$row['pay_status']]) ? $pay_labels[$row['pay_status']] : array($row['pay_status'] ?: '—', 'mut');
                                        $sl = isset($post_labels[$row['post_status']]) ? $post_labels[$row['post_status']] : array($row['post_status'], 'mut');
                                    ?>
                                        <tr>
                                            <td class="ttl">
                                                <?php if ($row['edit']) : ?><a href="<?php echo esc_url($row['edit']); ?>" target="_blank" rel="noopener"><?php echo esc_html($row['title']); ?></a><?php else : ?><?php echo esc_html($row['title']); ?><?php endif; ?>
                                                <?php if ($row['express']) : ?><span class="storypro-sp-pill express">⚡ فوری</span><?php endif; ?>
                                            </td>
                                            <td class="contact">
                                                <?php if ($row['mobile']) : ?><span dir="ltr"><?php echo esc_html($row['mobile']); ?></span><?php endif; ?>
                                                <?php if ($row['email']) : ?><small dir="ltr"><?php echo esc_html($row['email']); ?></small><?php endif; ?>
                                                <?php if (!$row['mobile'] && !$row['email']) : ?>—<?php endif; ?>
                                            </td>
                                            <td><?php echo esc_html(number_format_i18n($row['amount'])); ?></td>
                                            <td><span class="storypro-sp-pill <?php echo esc_attr($pl[1]); ?>"><?php echo esc_html($pl[0]); ?></span></td>
                                            <td><span class="storypro-sp-pill <?php echo esc_attr($sl[1]); ?>"><?php echo esc_html($sl[0]); ?></span></td>
                                            <td class="ref" dir="ltr"><?php echo $row['ref_id'] ? esc_html($row['ref_id']) : '—'; ?></td>
                                            <td class="date" dir="ltr"><?php echo esc_html($row['date']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <p class="storypro-sp-help" style="margin-top:12px">برای تأیید و انتشار استوری‌های «در انتظار تأیید»، روی عنوان آن کلیک کن تا در ویرایشگر باز شود و وضعیتش را «منتشر» کن. استوری‌های «فوری» در اولویت بررسی هستند.</p>
                    <?php endif; ?>
                </div>

                <form method="post" action="options.php">
                    <?php settings_fields('storypro_stories_pro_group'); ?>

                    <div class="storypro-sp-anchors">
                        <a class="storypro-sp-anchor" href="#storypro-content">محتوا و کوئری</a>
                        <a class="storypro-sp-anchor" href="#storypro-design">ظاهر و طراحی</a>
                        <a class="storypro-sp-anchor" href="#storypro-display">اجزای استوری</a>
                        <a class="storypro-sp-anchor" href="#storypro-money">مونتایز و رپورتاژ</a>
                        <a class="storypro-sp-anchor" href="#storypro-assets">لوگو، دانلود و CSS</a>
                        <a class="storypro-sp-anchor" href="#storypro-submit">ارسال کاربران</a>
                        <a class="storypro-sp-anchor" href="#storypro-pay">پرداخت</a>
                    </div>

                    <div class="storypro-sp-grid">

                        <div class="storypro-sp-card" id="storypro-content">
                            <div class="storypro-sp-card-head"><h2><span class="storypro-sp-card-ic">🗂️</span> محتوا و کوئری</h2><span class="storypro-sp-badge-mini">Query</span></div>
                            <p class="storypro-sp-lead">منبع، تعداد و ترتیب استوری‌هایی که نمایش داده می‌شوند.</p>

                            <div class="storypro-sp-field">
                                <label>عنوان بخش</label>
                                <input type="text" name="<?php echo esc_attr($this->field_name('section_title')); ?>" value="<?php echo esc_attr($options['section_title']); ?>">
                            </div>
                            <div class="storypro-sp-field">
                                <label>منبع نمایش استوری‌ها</label>
                                <select name="<?php echo esc_attr($this->field_name('story_source')); ?>">
                                    <option value="both" <?php selected($options['story_source'], 'both'); ?>>نوشته‌های سایت + استوری‌های اختصاصی</option>
                                    <option value="posts" <?php selected($options['story_source'], 'posts'); ?>>فقط نوشته‌های سایت</option>
                                    <option value="stories" <?php selected($options['story_source'], 'stories'); ?>>فقط استوری‌های اختصاصی</option>
                                </select>
                            </div>
                            <div class="storypro-sp-field">
                                <label>دسته‌های استوری</label>
                                <select name="<?php echo esc_attr(self::OPTION_KEY . '[category_slugs][]'); ?>" multiple size="7">
                                    <?php foreach ($categories as $cat) : ?>
                                        <option value="<?php echo esc_attr($cat->slug); ?>" <?php selected(in_array($cat->slug, (array) $options['category_slugs'], true)); ?>><?php echo esc_html($cat->name . ' — ' . $cat->slug); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="storypro-sp-help">با Ctrl/Cmd چند دسته انتخاب کن. خالی بماند، دسته‌های پیش‌فرض استفاده می‌شود.</div>
                            </div>
                            <div class="storypro-sp-field"><label>تعداد کل نوشته‌های قابل دریافت</label><input type="number" name="<?php echo esc_attr($this->field_name('posts_per_page')); ?>" value="<?php echo esc_attr($options['posts_per_page']); ?>"></div>
                            <div class="storypro-sp-field"><label>تعداد کارت در ردیف اول</label><input type="number" name="<?php echo esc_attr($this->field_name('max_visible_stories')); ?>" value="<?php echo esc_attr($options['max_visible_stories']); ?>"></div>
                            <div class="storypro-sp-field"><label>رد شدن از چند نوشته اول</label><input type="number" name="<?php echo esc_attr($this->field_name('offset')); ?>" value="<?php echo esc_attr($options['offset']); ?>"></div>
                            <div class="storypro-sp-field">
                                <label>مرتب‌سازی</label>
                                <select name="<?php echo esc_attr($this->field_name('query_orderby')); ?>">
                                    <option value="date" <?php selected($options['query_orderby'], 'date'); ?>>تاریخ انتشار</option>
                                    <option value="modified" <?php selected($options['query_orderby'], 'modified'); ?>>آخرین ویرایش</option>
                                    <option value="comment_count" <?php selected($options['query_orderby'], 'comment_count'); ?>>تعداد دیدگاه</option>
                                    <option value="rand" <?php selected($options['query_orderby'], 'rand'); ?>>تصادفی</option>
                                </select>
                            </div>
                            <div class="storypro-sp-field">
                                <label>ترتیب</label>
                                <select name="<?php echo esc_attr($this->field_name('query_order')); ?>">
                                    <option value="DESC" <?php selected($options['query_order'], 'DESC'); ?>>نزولی</option>
                                    <option value="ASC" <?php selected($options['query_order'], 'ASC'); ?>>صعودی</option>
                                </select>
                            </div>
                        </div>

                        <div class="storypro-sp-card" id="storypro-design">
                            <div class="storypro-sp-card-head"><h2><span class="storypro-sp-card-ic">🎨</span> ظاهر و طراحی</h2><span class="storypro-sp-badge-mini">Visual</span></div>
                            <p class="storypro-sp-lead">رنگ برند، فرم کارت، تم و ابعاد.</p>

                            <div class="storypro-sp-field">
                                <label>فرم نمایش استوری‌ها</label>
                                <select name="<?php echo esc_attr($this->field_name('story_card_shape')); ?>">
                                    <option value="circle" <?php selected($options['story_card_shape'], 'circle'); ?>>دایره‌ای / حلقه‌رنگی</option>
                                    <option value="rect" <?php selected($options['story_card_shape'], 'rect'); ?>>مستطیلی / کارت‌محور</option>
                                </select>
                                <div class="storypro-sp-help">حلقه‌ی رنگی فقط دور استوری‌های دیده‌نشده روشن است.</div>
                            </div>
                            <div class="storypro-sp-field">
                                <label>حالت تم بخش استوری در سایت</label>
                                <select name="<?php echo esc_attr($this->field_name('front_theme_mode')); ?>">
                                    <option value="auto" <?php selected($options['front_theme_mode'], 'auto'); ?>>خودکار</option>
                                    <option value="dark" <?php selected($options['front_theme_mode'], 'dark'); ?>>دارک</option>
                                    <option value="light" <?php selected($options['front_theme_mode'], 'light'); ?>>لایت</option>
                                </select>
                            </div>
                            <div class="storypro-sp-field"><label>تم پیش‌فرض ویوئر</label>
                                <select name="<?php echo esc_attr($this->field_name('default_theme')); ?>">
                                    <option value="glass-dark" <?php selected($options['default_theme'], 'glass-dark'); ?>>Glass Dark</option>
                                    <option value="glass-light" <?php selected($options['default_theme'], 'glass-light'); ?>>Glass Light</option>
                                    <option value="glass-red" <?php selected($options['default_theme'], 'glass-red'); ?>>Glass Red</option>
                                </select>
                            </div>
                            <div class="storypro-sp-field"><label>رنگ اصلی</label><input type="text" class="storypro-color" name="<?php echo esc_attr($this->field_name('accent_color')); ?>" value="<?php echo esc_attr($options['accent_color']); ?>"></div>
                            <div class="storypro-sp-field"><label>رنگ مکمل</label><input type="text" class="storypro-color" name="<?php echo esc_attr($this->field_name('secondary_color')); ?>" value="<?php echo esc_attr($options['secondary_color']); ?>"></div>
                            <div class="storypro-sp-field"><label>رنگ متن لایت‌مود</label><input type="text" class="storypro-color" name="<?php echo esc_attr($this->field_name('light_text_color')); ?>" value="<?php echo esc_attr($options['light_text_color']); ?>"></div>
                            <div class="storypro-sp-field"><label>رنگ متن دارک‌مود</label><input type="text" class="storypro-color" name="<?php echo esc_attr($this->field_name('dark_text_color')); ?>" value="<?php echo esc_attr($options['dark_text_color']); ?>"></div>
                            <div class="storypro-sp-field"><label>عرض کارت (px)</label><input type="number" name="<?php echo esc_attr($this->field_name('card_width')); ?>" value="<?php echo esc_attr($options['card_width']); ?>"></div>
                            <div class="storypro-sp-field"><label>ارتفاع کارت (px)</label><input type="number" name="<?php echo esc_attr($this->field_name('card_height')); ?>" value="<?php echo esc_attr($options['card_height']); ?>"></div>
                            <div class="storypro-sp-field"><label>گردی گوشه‌ها (px)</label><input type="number" name="<?php echo esc_attr($this->field_name('border_radius')); ?>" value="<?php echo esc_attr($options['border_radius']); ?>"></div>
                            <div class="storypro-sp-field">
                                <label>چینش ریل استوری</label>
                                <select name="<?php echo esc_attr($this->field_name('story_rail_align')); ?>">
                                    <option value="right" <?php selected($options['story_rail_align'], 'right'); ?>>راست‌چین</option>
                                    <option value="center" <?php selected($options['story_rail_align'], 'center'); ?>>وسط‌چین</option>
                                    <option value="left" <?php selected($options['story_rail_align'], 'left'); ?>>چپ‌چین</option>
                                </select>
                            </div>
                            <div class="storypro-sp-field"><label>بلور بک‌گراند هنگام باز شدن (۰ تا ۲۴)</label><input type="number" min="0" max="24" name="<?php echo esc_attr($this->field_name('viewer_background_blur')); ?>" value="<?php echo esc_attr($options['viewer_background_blur']); ?>"></div>
                        </div>

                        <div class="storypro-sp-card" id="storypro-display">
                            <div class="storypro-sp-card-head"><h2><span class="storypro-sp-card-ic">🧩</span> اجزای استوری</h2><span class="storypro-sp-badge-mini">Components</span></div>
                            <p class="storypro-sp-lead">روی هر گزینه بزن تا روشن/خاموش شود.</p>
                            <div class="storypro-sp-toggles">
                                <?php
                                $this->checkbox($options, 'show_section_header', 'هدر بخش');
                                $this->checkbox($options, 'show_section_title', 'عنوان بخش');
                                $this->checkbox($options, 'show_nav_arrows', 'فلش اسکرول');
                                $this->checkbox($options, 'show_archive', 'آرشیو');
                                $this->checkbox($options, 'show_excerpt', 'خلاصه');
                                $this->checkbox($options, 'show_date', 'تاریخ');
                                $this->checkbox($options, 'show_views', 'شمارنده بازدید روی استوری');
                                $this->checkbox($options, 'show_logo', 'لوگو');
                                $this->checkbox($options, 'show_timer', 'تایمر');
                                $this->checkbox($options, 'show_cta', 'دکمه مشاهده خبر');
                                $this->checkbox($options, 'enable_video', 'ویدیو داخلی');
                                $this->checkbox($options, 'video_autoplay', 'پخش خودکار ویدیو');
                                $this->checkbox($options, 'enable_aparat', 'آپارات');
                                $this->checkbox($options, 'enable_swipe', 'Swipe موبایل');
                                $this->checkbox($options, 'enable_keyboard', 'کنترل با کیبورد');
                                $this->checkbox($options, 'enable_glass_effect', 'افکت شیشه‌ای');
                                $this->checkbox($options, 'enable_comments', 'نظرات استوری');
                                $this->checkbox($options, 'comments_allow_guest', 'نظر مهمان (بدون ورود)');
                                ?>
                            </div>
                            <div class="storypro-sp-field" style="margin-top:16px"><label>متن دکمه CTA</label><input type="text" name="<?php echo esc_attr($this->field_name('cta_text')); ?>" value="<?php echo esc_attr($options['cta_text']); ?>"></div>
                            <div class="storypro-sp-field"><label>مدت تایمر (ثانیه)</label><input type="number" name="<?php echo esc_attr($this->field_name('timer_seconds')); ?>" value="<?php echo esc_attr($options['timer_seconds']); ?>"></div>
                            <div class="storypro-sp-field"><label>تعداد کلمات عنوان کارت</label><input type="number" name="<?php echo esc_attr($this->field_name('bubble_title_words')); ?>" value="<?php echo esc_attr($options['bubble_title_words']); ?>"></div>
                            <div class="storypro-sp-field"><label>تعداد کلمات خلاصه</label><input type="number" name="<?php echo esc_attr($this->field_name('excerpt_words')); ?>" value="<?php echo esc_attr($options['excerpt_words']); ?>"></div>
                        </div>

                        <div class="storypro-sp-card" id="storypro-money">
                            <div class="storypro-sp-card-head"><h2><span class="storypro-sp-card-ic">💰</span> مونتایز و رپورتاژ</h2><span class="storypro-sp-badge-mini is-new">جدید</span></div>
                            <p class="storypro-sp-lead">امکانات درآمدزایی مخصوص سایت‌های خبری مثل storypro.tech.</p>
                            <div class="storypro-sp-toggles">
                                <?php
                                $this->checkbox($options, 'enable_sponsored_badge', 'نمایش نشان رپورتاژ روی استوری');
                                $this->checkbox($options, 'enable_ad_slot', 'فعال‌سازی دایرهٔ تبلیغات (چرخش ۲۴ ساعته)');
                                $this->checkbox($options, 'append_utm', 'افزودن خودکار UTM به لینک رپورتاژ');
                                $this->checkbox($options, 'enable_analytics', 'شمارش بازدید و کلیک');
                                ?>
                            </div>
                            <div class="storypro-sp-field" style="margin-top:16px"><label>متن نشان رپورتاژ</label><input type="text" name="<?php echo esc_attr($this->field_name('sponsored_label')); ?>" value="<?php echo esc_attr($options['sponsored_label']); ?>"></div>
                            <div class="storypro-sp-field storypro-sp-mono"><label>پارامترهای UTM لینک رپورتاژ</label><input type="text" name="<?php echo esc_attr($this->field_name('sponsored_utm')); ?>" value="<?php echo esc_attr($options['sponsored_utm']); ?>"><div class="storypro-sp-help">بدون علامت ? ابتدای آن. مثل: utm_source=storypro&amp;utm_medium=story</div></div>
                            <div class="storypro-sp-help">برای علامت‌گذاری هر استوری به‌عنوان رپورتاژ، هنگام ویرایش آن استوری/نوشته گزینه «رپورتاژ آگهی» را بزن.</div>
                            <div class="storypro-sp-help">🟡 دایرهٔ تبلیغات: هر استوری/نوشته‌ای که گزینهٔ «نمایش در دایرهٔ تبلیغات» را داشته باشد به صف می‌رود؛ یک دایرهٔ طلایی مخصوص، هر ۲۴ ساعت تبلیغ بعدی را به‌ترتیب نمایش می‌دهد و تبلیغات حذف نمی‌شوند.</div>
                        </div>

                        <div class="storypro-sp-card" id="storypro-assets">
                            <div class="storypro-sp-card-head"><h2><span class="storypro-sp-card-ic">⬇️</span> لوگو، دانلود و CSS</h2><span class="storypro-sp-badge-mini">Assets</span></div>
                            <p class="storypro-sp-lead">منابع کمکی، لوگوی اختصاصی و استایل سفارشی.</p>
                            <div class="storypro-sp-toggles">
                                <?php
                                $this->checkbox($options, 'show_download', 'دکمه دانلود تصویر استوری');
                                $this->checkbox($options, 'show_theme_switcher', 'تغییر تم داخل استوری');
                                ?>
                            </div>
                            <div class="storypro-sp-field" style="margin-top:16px"><label>لوگوی اختصاصی (URL)</label><input type="text" name="<?php echo esc_attr($this->field_name('logo_url')); ?>" value="<?php echo esc_attr($options['logo_url']); ?>" placeholder="https://..."><div class="storypro-sp-help">خالی بماند، از لوگوی قالب استفاده می‌شود.</div></div>
                            <div class="storypro-sp-field"><label>لوگوی جایگزین</label><input type="text" name="<?php echo esc_attr($this->field_name('fallback_logo_url')); ?>" value="<?php echo esc_attr($options['fallback_logo_url']); ?>"></div>
                            <div class="storypro-sp-field storypro-sp-mono"><label>مسیر html2canvas در قالب</label><input type="text" name="<?php echo esc_attr($this->field_name('html2canvas_theme')); ?>" value="<?php echo esc_attr($options['html2canvas_theme']); ?>"></div>
                            <div class="storypro-sp-field storypro-sp-mono"><label>مسیر html2canvas در uploads</label><input type="text" name="<?php echo esc_attr($this->field_name('html2canvas_uploads')); ?>" value="<?php echo esc_attr($options['html2canvas_uploads']); ?>"></div>
                            <div class="storypro-sp-field"><label>ستون‌های آرشیو دسکتاپ</label><input type="number" name="<?php echo esc_attr($this->field_name('archive_columns')); ?>" value="<?php echo esc_attr($options['archive_columns']); ?>"></div>
                            <div class="storypro-sp-field"><label>ستون‌های آرشیو موبایل</label><input type="number" name="<?php echo esc_attr($this->field_name('mobile_archive_cols')); ?>" value="<?php echo esc_attr($options['mobile_archive_cols']); ?>"></div>
                            <div class="storypro-sp-field storypro-sp-mono"><label>CSS سفارشی</label><textarea name="<?php echo esc_attr($this->field_name('custom_css')); ?>"><?php echo esc_textarea($options['custom_css']); ?></textarea></div>
                        </div>

                        <div class="storypro-sp-card" id="storypro-submit">
                            <div class="storypro-sp-card-head"><h2><span class="storypro-sp-card-ic">📥</span> ارسال توسط کاربر</h2><span class="storypro-sp-badge-mini">Workflow</span></div>
                            <p class="storypro-sp-lead">گردش کار ارسال، تأیید و انتشار استوری کاربران.</p>
                            <div class="storypro-sp-toggles">
                                <?php
                                $this->checkbox($options, 'enable_user_submission', 'فعال‌سازی فرم ارسال');
                                $this->checkbox($options, 'show_add_story_tile', 'دکمهٔ «افزودن استوری» در ریل');
                                $this->checkbox($options, 'guest_submission', 'اجازه ارسال بدون ورود');
                                $this->checkbox($options, 'auto_publish_admin_story', 'انتشار مستقیم استوری ادمین');
                                $this->checkbox($options, 'auto_publish_user_story', 'انتشار مستقیم استوری کاربر');
                                $this->checkbox($options, 'submit_requires_image', 'اجباری بودن تصویر');
                                $this->checkbox($options, 'submit_allow_video_url', 'اجازه لینک ویدیو/آپارات');
                                ?>
                            </div>
                            <div class="storypro-sp-field" style="margin-top:16px"><label>شورت‌کد فرم ارسال</label><input type="text" value="[storypro_story_submit]" readonly onclick="this.select();" class="storypro-sp-readonly"></div>
                            <div class="storypro-sp-field"><label>عنوان فرم ارسال</label><input type="text" name="<?php echo esc_attr($this->field_name('submit_shortcode_title')); ?>" value="<?php echo esc_attr($options['submit_shortcode_title']); ?>"></div>
                            <div class="storypro-sp-field"><label>توضیح فرم ارسال</label><textarea name="<?php echo esc_attr($this->field_name('submit_intro')); ?>" style="direction:rtl;font-family:inherit"><?php echo esc_textarea($options['submit_intro']); ?></textarea></div>
                            <div class="storypro-sp-field"><label>پیام موفقیت ثبت</label><input type="text" name="<?php echo esc_attr($this->field_name('submit_success_message')); ?>" value="<?php echo esc_attr($options['submit_success_message']); ?>"></div>
                            <div class="storypro-sp-field"><label>متن دکمه ارسال</label><input type="text" name="<?php echo esc_attr($this->field_name('submit_button_text')); ?>" value="<?php echo esc_attr($options['submit_button_text']); ?>"></div>
                            <div class="storypro-sp-field"><label>حداکثر حجم تصویر (مگابایت)</label><input type="number" min="1" max="100" step="1" name="<?php echo esc_attr($this->field_name('submit_max_image_size')); ?>" value="<?php echo esc_attr($options['submit_max_image_size']); ?>"><div class="storypro-sp-help">پیش‌فرض ۲۰ مگابایت. توجه: سرور هاست هم باید اجازهٔ آپلود این حجم را بدهد (upload_max_filesize و post_max_size).</div></div>
                            <div class="storypro-sp-field"><label>حالت شمارندهٔ بازدید و لایک</label>
                                <select name="<?php echo esc_attr($this->field_name('engagement_mode')); ?>">
                                    <option value="simulated" <?php selected($options['engagement_mode'], 'simulated'); ?>>شبیه‌سازی‌شده — ساخت بازدید و لایک افزایشی</option>
                                    <option value="real" <?php selected($options['engagement_mode'], 'real'); ?>>واقعی — نمایش بازدید و لایک واقعی</option>
                                </select>
                                <div class="storypro-sp-help">روی <strong>همهٔ استوری‌ها</strong> (نوشته‌های سایت و ارسالی کاربران) اعمال می‌شود. در حالت «واقعی»، فقط بازدید واقعی ثبت‌شده (نیازمند روشن بودن «آمار بازدید/کلیک») و لایک‌های واقعی کاربران نمایش داده می‌شود و اعداد افزایش بازدید زیر نادیده گرفته می‌شوند.</div>
                            </div>
                            <div class="storypro-sp-grid2">
                                <div class="storypro-sp-field"><label>افزایش بازدید هر ۲ ساعت — حداقل</label><input type="number" min="0" step="50" name="<?php echo esc_attr($this->field_name('sim_views_min')); ?>" value="<?php echo esc_attr($options['sim_views_min']); ?>"></div>
                                <div class="storypro-sp-field"><label>افزایش بازدید هر ۲ ساعت — حداکثر</label><input type="number" min="0" step="50" name="<?php echo esc_attr($this->field_name('sim_views_max')); ?>" value="<?php echo esc_attr($options['sim_views_max']); ?>"></div>
                            </div>
                            <div class="storypro-sp-help"><strong>فقط در حالت «شبیه‌سازی‌شده»:</strong> بازدید استوری‌های ارسالی کاربر از صفر شروع می‌شود و هر ۲ ساعت به‌صورت تصادفی بین این دو عدد افزایش می‌یابد (لایک‌ها هم متناسب با بازدید). برای کم/زیاد کردن میزان بازدیدها این اعداد را تغییر بده.</div>
                            <div class="storypro-sp-field"><label>انقضای خودکار استوری ارسالی (روز)</label><input type="number" name="<?php echo esc_attr($this->field_name('story_expire_days')); ?>" value="<?php echo esc_attr($options['story_expire_days']); ?>"><div class="storypro-sp-help">۰ یعنی بدون انقضا.</div></div>
                        </div>

                        <div class="storypro-sp-card" id="storypro-pay">
                            <div class="storypro-sp-card-head"><h2><span class="storypro-sp-card-ic">💳</span> ارسال پولی (زرین‌پال)</h2><span class="storypro-sp-badge-mini is-new">جدید</span></div>
                            <p class="storypro-sp-lead">مهمان‌ها بدون نیاز به ورود می‌توانند استوری بفرستند؛ انتشار مشروط به پرداخت موفق است.</p>
                            <div class="storypro-sp-toggles">
                                <?php
                                $this->checkbox($options, 'submit_require_payment', 'دریافت هزینه برای انتشار استوری');
                                $this->checkbox($options, 'submit_allow_express', 'ارائهٔ گزینهٔ «انتشار فوری» (بررسی سریع‌تر)');
                                $this->checkbox($options, 'zarinpal_sandbox', 'حالت تست (Sandbox)');
                                ?>
                            </div>
                            <div class="storypro-sp-field" style="margin-top:16px"><label>مبلغ انتشار به‌ازای هر ۲۴ ساعت (تومان)</label><input type="number" min="1000" step="1000" name="<?php echo esc_attr($this->field_name('submit_price')); ?>" value="<?php echo esc_attr($options['submit_price']); ?>"><div class="storypro-sp-help">کاربر مدت نمایش (۲۴ / ۴۸ / ۷۲ ساعت) را انتخاب می‌کند و قیمت به همین نسبت ضرب می‌شود (مثلاً ۴۸ ساعت = دو برابر).</div></div>
                            <div class="storypro-sp-field"><label>هزینهٔ افزودنی انتشار فوری (تومان)</label><input type="number" min="0" step="1000" name="<?php echo esc_attr($this->field_name('submit_express_fee')); ?>" value="<?php echo esc_attr($options['submit_express_fee']); ?>"><div class="storypro-sp-help">به مبلغ پایه اضافه می‌شود؛ استوری در اولویت بررسی قرار می‌گیرد اما انتشار همچنان منوط به تأیید است.</div></div>

                            <div class="storypro-sp-field" style="margin-top:20px">
                                <label>🎟️ کدهای تخفیف</label>
                                <div class="storypro-sp-help" style="margin-bottom:10px">برای هر کد، نوع تخفیف (درصدی یا مبلغ ثابت)، مقدار، تاریخ انقضا (اختیاری) و سقف استفاده (۰ = نامحدود) را تعیین کن. کاربر هنگام ارسال استوری می‌تواند کد را وارد کند.</div>
                                <div class="storypro-sp-coupons" data-coupons data-next-index="<?php echo esc_attr(count((array) ($options['coupons'] ?? array()))); ?>">
                                    <?php
                                    $coupons = (!empty($options['coupons']) && is_array($options['coupons'])) ? $options['coupons'] : array();
                                    foreach ($coupons as $i => $c) {
                                        echo $this->render_coupon_row($i, $c); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                    }
                                    ?>
                                </div>
                                <button type="button" class="storypro-sp-addcoupon" data-add-coupon>＋ افزودن کد تخفیف</button>
                                <script type="text/template" data-coupon-template><?php echo $this->render_coupon_row('__INDEX__', array('active' => 1)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>
                            </div>
                            <div class="storypro-sp-field storypro-sp-mono"><label>کد مرچنت زرین‌پال</label><input type="text" name="<?php echo esc_attr($this->field_name('zarinpal_merchant_id')); ?>" value="<?php echo esc_attr($options['zarinpal_merchant_id']); ?>" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"></div>
                            <div class="storypro-sp-field"><label>وضعیت استوری پس از پرداخت موفق</label>
                                <select name="<?php echo esc_attr($this->field_name('paid_story_status')); ?>">
                                    <option value="publish" <?php selected($options['paid_story_status'], 'publish'); ?>>انتشار فوری</option>
                                    <option value="pending" <?php selected($options['paid_story_status'], 'pending'); ?>>در انتظار تأیید تحریریه</option>
                                </select>
                            </div>
                            <div class="storypro-sp-help">آدرس بازگشت از درگاه به‌صورت خودکار روی <code><?php echo esc_html(home_url('/?storypro_sp_verify=1')); ?></code> تنظیم می‌شود و نیازی به کار اضافه نیست.</div>
                        </div>

                    </div>

                    <div class="storypro-sp-savebar">
                        <small>تغییرات روی شورت‌کد <code>[storypro_pro]</code> اعمال می‌شود.</small>
                        <?php submit_button('ذخیره تنظیمات', 'primary', 'submit', false); ?>
                    </div>
                </form>
            </div>
            <?php
        }

        private function get_logo_url($options) {
            if (!empty($options['logo_url'])) {
                return esc_url($options['logo_url']);
            }
            $custom_logo_id = get_theme_mod('custom_logo');
            $logo_src = $custom_logo_id ? wp_get_attachment_image_src($custom_logo_id, 'full') : false;
            if (!empty($logo_src[0])) {
                return esc_url($logo_src[0]);
            }
            return esc_url($options['fallback_logo_url']);
        }

        private function placeholders() {
            $placeholder_thumb = 'data:image/svg+xml;charset=UTF-8,' . rawurlencode(
                '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="200"><rect width="100%" height="100%" fill="#0b0e1a"/><circle cx="150" cy="78" r="26" fill="#ff4d5e"/><text x="50%" y="62%" fill="#ffffff" font-size="22" font-family="Arial" font-weight="700" text-anchor="middle" dominant-baseline="middle">STORY</text></svg>'
            );
            $placeholder_full = 'data:image/svg+xml;charset=UTF-8,' . rawurlencode(
                '<svg xmlns="http://www.w3.org/2000/svg" width="1080" height="1920"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#0b0e1a"/><stop offset="1" stop-color="#1b2340"/></linearGradient></defs><rect width="100%" height="100%" fill="url(#g)"/><circle cx="540" cy="760" r="86" fill="#ff4d5e"/><text x="50%" y="56%" fill="#ffffff" font-size="64" font-family="Arial" font-weight="700" text-anchor="middle" dominant-baseline="middle">storypro.tech</text></svg>'
            );
            return array($placeholder_thumb, $placeholder_full);
        }

        private function normalize_video_data($raw_url, $forced_type = '') {
            $raw_url = trim((string) $raw_url);
            $type = 'image';
            $video_url = '';
            $aparat_embed = '';

            if ($raw_url === '') {
                return array($type, $video_url, $aparat_embed);
            }

            // Aparat → iframe embed
            if (($forced_type === 'aparat' || strpos($raw_url, 'aparat.com') !== false) && preg_match('/aparat\.com\/v\/([a-zA-Z0-9_-]+)/', $raw_url, $m)) {
                return array('aparat', $raw_url, 'https://www.aparat.com/video/video/embed/videohash/' . $m[1] . '/vt/frame');
            }

            // Google Drive share link → preview iframe embed (file must be shared publicly)
            if (strpos($raw_url, 'drive.google.com') !== false) {
                if (preg_match('#/file/d/([a-zA-Z0-9_-]+)#', $raw_url, $m) || preg_match('#[?&]id=([a-zA-Z0-9_-]+)#', $raw_url, $m)) {
                    return array('aparat', $raw_url, 'https://drive.google.com/file/d/' . $m[1] . '/preview');
                }
            }

            // OneDrive → embed iframe (best effort)
            if (strpos($raw_url, '1drv.ms') !== false || strpos($raw_url, 'onedrive.live.com') !== false) {
                $embed = str_replace('/redir?', '/embed?', $raw_url);
                if (strpos($embed, 'onedrive.live.com') !== false && strpos($embed, 'embed') === false && strpos($embed, 'redir') === false) {
                    $embed = add_query_arg('action', 'embedview', $embed);
                }
                return array('aparat', $raw_url, $embed);
            }

            // Dropbox → direct streamable URL (?raw=1)
            if (strpos($raw_url, 'dropbox.com') !== false) {
                $direct = remove_query_arg(array('dl', 'raw'), $raw_url);
                $direct = add_query_arg('raw', '1', $direct);
                return array('video', $direct, '');
            }

            // Direct video file URL (mp4/webm/…) or explicitly chosen video
            if ($forced_type === 'video' || filter_var($raw_url, FILTER_VALIDATE_URL)) {
                $type = 'video';
                $video_url = $raw_url;
            }
            return array($type, $video_url, $aparat_embed);
        }

        /**
         * Append the configured UTM string to sponsored links (http/https only).
         */
        private function apply_utm($link, $options, $is_sponsored) {
            if (!$is_sponsored || empty($options['append_utm']) || empty($link)) {
                return $link;
            }
            $utm = ltrim(trim((string) $options['sponsored_utm']), '?&');
            if ($utm === '' || !preg_match('#^https?://#i', $link)) {
                return $link;
            }
            $sep = (strpos($link, '?') !== false) ? '&' : '?';
            return $link . $sep . $utm;
        }

        private function build_post_stories($options) {
            list($placeholder_thumb, $placeholder_full) = $this->placeholders();

            $args = array(
                'post_type'              => $this->get_story_source_post_types(),
                'post_status'            => 'publish',
                'posts_per_page'         => absint($options['posts_per_page']),
                'offset'                 => absint($options['offset']),
                'ignore_sticky_posts'    => true,
                'no_found_rows'          => true,
                'update_post_meta_cache' => true,
                'update_post_term_cache' => false,
                'orderby'                => sanitize_key($options['query_orderby']),
                'order'                  => ($options['query_order'] === 'ASC') ? 'ASC' : 'DESC',
                'meta_query'             => array(
                    'relation' => 'OR',
                    array('key' => '_storypro_story_is_ad', 'compare' => 'NOT EXISTS'),
                    array('key' => '_storypro_story_is_ad', 'value' => '1', 'compare' => '!='),
                ),
            );

            if (!empty($options['category_slugs'])) {
                $args['tax_query'] = array(array(
                    'taxonomy' => 'category',
                    'field'    => 'slug',
                    'terms'    => array_map('sanitize_title', (array) $options['category_slugs']),
                    'operator' => 'IN',
                ));
            }

            $query = new WP_Query($args);
            if (!$query->have_posts()) {
                return array();
            }

            $stories = array();
            while ($query->have_posts()) {
                $query->the_post();
                $post_id = get_the_ID();

                $story_image_id = absint(get_post_meta($post_id, '_storypro_story_image_id', true));
                if ($story_image_id) {
                    $thumb_url    = wp_get_attachment_image_url($story_image_id, 'medium');
                    $backdrop_url = wp_get_attachment_image_url($story_image_id, 'medium_large');
                    $full_img_url = wp_get_attachment_image_url($story_image_id, 'large');
                } else {
                    $thumb_url    = get_the_post_thumbnail_url($post_id, 'medium');
                    $backdrop_url = get_the_post_thumbnail_url($post_id, 'medium_large');
                    $full_img_url = get_the_post_thumbnail_url($post_id, 'large');
                }
                if (!$thumb_url)    $thumb_url    = $placeholder_thumb;
                if (!$backdrop_url) $backdrop_url = $placeholder_full;
                if (!$full_img_url) $full_img_url = $placeholder_full;

                $title = get_the_title($post_id);
                $link  = get_permalink($post_id);
                $date  = get_the_date('j F Y', $post_id);

                $excerpt = get_the_excerpt($post_id);
                if (empty($excerpt)) {
                    $excerpt = wp_trim_words(wp_strip_all_tags(get_post_field('post_content', $post_id)), absint($options['excerpt_words']), '...');
                } else {
                    $excerpt = wp_trim_words(wp_strip_all_tags($excerpt), absint($options['excerpt_words']), '...');
                }

                $video_url    = '';
                $is_aparat    = false;
                $aparat_embed = '';

                if (!empty($options['enable_video']) || !empty($options['enable_aparat'])) {
                    $meta_keys = array('_storypro_story_video_url', '_format_video_embed', 'jnews_video_post_url', 'video_url');
                    foreach ($meta_keys as $key) {
                        $meta_val = get_post_meta($post_id, $key, true);
                        if (empty($meta_val)) {
                            continue;
                        }
                        if (!empty($options['enable_aparat']) && strpos($meta_val, 'aparat.com') !== false) {
                            if (preg_match('/aparat\.com\/v\/([a-zA-Z0-9]+)/', $meta_val, $m)) {
                                $aparat_embed = 'https://www.aparat.com/video/video/embed/videohash/' . $m[1] . '/vt/frame';
                                $is_aparat    = true;
                                $video_url    = $meta_val;
                                break;
                            }
                        }
                        if (!empty($options['enable_video']) && filter_var($meta_val, FILTER_VALIDATE_URL)) {
                            if (stripos($meta_val, 'youtube') === false && stripos($meta_val, 'vimeo') === false && stripos($meta_val, 'aparat') === false) {
                                $video_url = $meta_val;
                                break;
                            }
                        }
                    }
                    if (!empty($options['enable_video']) && empty($video_url)) {
                        $att = get_posts(array('post_type' => 'attachment', 'post_mime_type' => 'video', 'posts_per_page' => 1, 'post_parent' => $post_id, 'fields' => 'ids'));
                        if (!empty($att)) {
                            $video_url = wp_get_attachment_url($att[0]);
                        }
                    }
                }

                $type = 'image';
                if (!empty($options['enable_aparat']) && $is_aparat) {
                    $type = 'aparat';
                } elseif (!empty($options['enable_video']) && !empty($video_url)) {
                    $type = 'video';
                }

                $video_fit = get_post_meta($post_id, '_storypro_story_video_fit', true);
                if (!in_array($video_fit, array('contain', 'cover'), true)) {
                    $video_fit = 'contain';
                }

                $is_sponsored = !empty($options['enable_sponsored_badge']) && get_post_meta($post_id, '_storypro_story_sponsored', true) === '1';
                $cat_terms = get_the_category($post_id);
                $category = (!empty($cat_terms) && !is_wp_error($cat_terms)) ? wp_strip_all_tags($cat_terms[0]->name) : '';
                $full_excerpt = wp_trim_words(wp_strip_all_tags(get_post_field('post_content', $post_id)), 55, '...');
                $engagement = $this->story_engagement($post_id, false, $options);

                $stories[] = array(
                    'id'          => $post_id,
                    'title'       => wp_strip_all_tags($title),
                    'link'        => esc_url_raw($this->apply_utm($link, $options, $is_sponsored)),
                    'date'        => wp_strip_all_tags($date),
                    'excerpt'     => wp_strip_all_tags($excerpt),
                    'thumb'       => esc_url_raw($thumb_url),
                    'backdrop'    => esc_url_raw($backdrop_url),
                    'image'       => esc_url_raw($full_img_url),
                    'type'        => $type,
                    'video'       => esc_url_raw($video_url),
                    'aparat'      => esc_url_raw($aparat_embed),
                    'video_fit'   => $video_fit,
                    'source'      => 'post',
                    'sponsored'   => $is_sponsored ? 1 : 0,
                    'views'       => absint(get_post_meta($post_id, '_storypro_story_views', true)),
                    'category'    => $category,
                    'full_excerpt'=> $full_excerpt,
                    'display_views' => $engagement['views'],
                    'likes'       => $engagement['likes'],
                    'button_text' => '',
                    'sort_time'   => get_post_time('U', true, $post_id),
                    'is_ad'       => 0,
                    'is_user'     => 0,
                    'comments'    => (int) get_comments_number($post_id),
                );
            }
            wp_reset_postdata();
            return $stories;
        }

        private function build_custom_stories($options) {
            list($placeholder_thumb, $placeholder_full) = $this->placeholders();
            $today = current_time('Y-m-d');

            $args = array(
                'post_type'              => 'storypro_story',
                'post_status'            => 'publish',
                'posts_per_page'         => absint($options['posts_per_page']),
                'ignore_sticky_posts'    => true,
                'no_found_rows'          => true,
                'update_post_meta_cache' => true,
                'orderby'                => sanitize_key($options['query_orderby']),
                'order'                  => ($options['query_order'] === 'ASC') ? 'ASC' : 'DESC',
                'meta_query'             => array(
                    'relation' => 'AND',
                    array(
                        'relation' => 'OR',
                        array('key' => '_storypro_story_expire_date', 'compare' => 'NOT EXISTS'),
                        array('key' => '_storypro_story_expire_date', 'value' => '', 'compare' => '='),
                        array('key' => '_storypro_story_expire_date', 'value' => $today, 'compare' => '>=', 'type' => 'DATE'),
                    ),
                    array(
                        'relation' => 'OR',
                        array('key' => '_storypro_story_expire_ts', 'compare' => 'NOT EXISTS'),
                        array('key' => '_storypro_story_expire_ts', 'value' => time(), 'compare' => '>=', 'type' => 'NUMERIC'),
                    ),
                    array(
                        'relation' => 'OR',
                        array('key' => '_storypro_story_is_ad', 'compare' => 'NOT EXISTS'),
                        array('key' => '_storypro_story_is_ad', 'value' => '1', 'compare' => '!='),
                    ),
                ),
            );

            $query = new WP_Query($args);
            if (!$query->have_posts()) {
                return array();
            }

            $stories = array();
            while ($query->have_posts()) {
                $query->the_post();
                $post_id = get_the_ID();

                $thumb_url    = get_the_post_thumbnail_url($post_id, 'medium');
                $backdrop_url = get_the_post_thumbnail_url($post_id, 'medium_large');
                $full_img_url = get_the_post_thumbnail_url($post_id, 'large');
                if (!$thumb_url)    $thumb_url    = $placeholder_thumb;
                if (!$backdrop_url) $backdrop_url = $placeholder_full;
                if (!$full_img_url) $full_img_url = $placeholder_full;

                $story_type = get_post_meta($post_id, '_storypro_story_type', true);
                $video_raw  = get_post_meta($post_id, '_storypro_story_video_url', true);
                list($type, $video_url, $aparat_embed) = $this->normalize_video_data($video_raw, $story_type);

                if ($story_type === 'image' && trim((string) $video_raw) === '') {
                    $type = 'image'; $video_url = ''; $aparat_embed = '';
                }
                if ($type === 'video' && empty($options['enable_video'])) {
                    $type = 'image'; $video_url = '';
                }
                if ($type === 'aparat' && empty($options['enable_aparat'])) {
                    $type = 'image'; $aparat_embed = ''; $video_url = '';
                }

                $link = get_post_meta($post_id, '_storypro_story_link', true);
                if (empty($link)) {
                    $link = get_permalink($post_id);
                }

                $excerpt = get_the_excerpt($post_id);
                if (empty($excerpt)) {
                    $excerpt = wp_trim_words(wp_strip_all_tags(get_post_field('post_content', $post_id)), absint($options['excerpt_words']), '...');
                } else {
                    $excerpt = wp_trim_words(wp_strip_all_tags($excerpt), absint($options['excerpt_words']), '...');
                }

                $is_sponsored = !empty($options['enable_sponsored_badge']) && get_post_meta($post_id, '_storypro_story_sponsored', true) === '1';
                $full_excerpt = wp_trim_words(wp_strip_all_tags(get_post_field('post_content', $post_id)), 55, '...');
                $is_user = get_post_meta($post_id, '_storypro_story_user_submitted', true) === '1';
                $engagement = $this->story_engagement($post_id, $is_user, $options);

                $stories[] = array(
                    'id'          => $post_id,
                    'title'       => wp_strip_all_tags(get_the_title($post_id)),
                    'link'        => esc_url_raw($this->apply_utm($link, $options, $is_sponsored)),
                    'date'        => wp_strip_all_tags(get_the_date('j F Y', $post_id)),
                    'excerpt'     => wp_strip_all_tags($excerpt),
                    'thumb'       => esc_url_raw($thumb_url),
                    'backdrop'    => esc_url_raw($backdrop_url),
                    'image'       => esc_url_raw($full_img_url),
                    'type'        => $type,
                    'video'       => esc_url_raw($video_url),
                    'aparat'      => esc_url_raw($aparat_embed),
                    'video_fit'   => 'contain',
                    'source'      => 'story',
                    'sponsored'   => $is_sponsored ? 1 : 0,
                    'views'       => absint(get_post_meta($post_id, '_storypro_story_views', true)),
                    'category'    => '',
                    'full_excerpt'=> $full_excerpt,
                    'display_views' => $engagement['views'],
                    'likes'       => $engagement['likes'],
                    'button_text' => sanitize_text_field(get_post_meta($post_id, '_storypro_story_button_text', true)),
                    'sort_time'   => get_post_time('U', true, $post_id),
                    'is_ad'       => 0,
                    'is_user'     => $is_user ? 1 : 0,
                    'comments'    => (int) get_comments_number($post_id),
                );
            }
            wp_reset_postdata();
            return $stories;
        }

        /**
         * Compute display views + likes for a story.
         * - User-submitted stories: views start at 0 and grow by a pseudo-random 1000–1800
         *   every 2 hours (deterministic, no cron); likes are ~3–5% of views.
         * - Other stories: a stable deterministic figure.
         * Real likes (from double-tap, stored in meta) are always added on top.
         */
        private function story_engagement($post_id, $is_user_submitted, $options = null) {
            $post_id = absint($post_id);
            if (!is_array($options)) {
                $options = $this->get_options();
            }
            $real_likes = absint(get_post_meta($post_id, '_storypro_story_real_likes', true));

            // Real mode: show genuine tracked views + real user likes only (no fabrication).
            // Real views require the "آمار بازدید/کلیک" (enable_analytics) option to be on.
            $mode = isset($options['engagement_mode']) ? $options['engagement_mode'] : 'simulated';
            if ($mode === 'real') {
                $real_views = absint(get_post_meta($post_id, '_storypro_story_views', true));
                return array('views' => $real_views, 'likes' => $real_likes);
            }

            if ($is_user_submitted) {
                $min = isset($options['sim_views_min']) ? absint($options['sim_views_min']) : 1000;
                $max = isset($options['sim_views_max']) ? absint($options['sim_views_max']) : 1800;
                if ($max < $min) { $max = $min; }
                $range = ($max - $min) + 1;
                $avg = intval(($min + $max) / 2);

                $pub = (int) get_post_time('U', true, $post_id);
                $elapsed = max(0, time() - $pub);
                $periods = (int) floor($elapsed / (2 * HOUR_IN_SECONDS));
                $views = 0;
                $cap = min($periods, 2160); // bound the loop (~180 days)
                for ($k = 0; $k < $cap; $k++) {
                    $views += $min + (abs(crc32('itdv' . $post_id . '_' . $k)) % $range);
                }
                if ($periods > 2160) {
                    $views += ($periods - 2160) * $avg;
                }
                $ratio = 30 + (abs(crc32('itdl' . $post_id)) % 21); // 3.0%..5.0%
                $likes_base = (int) floor($views * $ratio / 1000);
            } else {
                $views = 500 + (abs(crc32('itd' . $post_id)) % 19500);
                $likes_base = 30 + (intval(abs(crc32('itd' . $post_id)) / 7) % 1970);
            }

            return array('views' => $views, 'likes' => $likes_base + $real_likes);
        }

        /**
         * Build the story-data array for a single post/product/story (used for the ad slot).
         * Returns null if the post is missing or not published.
         */
        private function build_single_story($post_id, $options, $force_ad = true) {
            $post_id = absint($post_id);
            $post = get_post($post_id);
            if (!$post || $post->post_status !== 'publish') {
                return null;
            }
            list($placeholder_thumb, $placeholder_full) = $this->placeholders();
            $is_custom = ($post->post_type === 'storypro_story');

            if (!$is_custom) {
                $sid = absint(get_post_meta($post_id, '_storypro_story_image_id', true));
                if ($sid) {
                    $thumb_url    = wp_get_attachment_image_url($sid, 'medium');
                    $backdrop_url = wp_get_attachment_image_url($sid, 'medium_large');
                    $full_img_url = wp_get_attachment_image_url($sid, 'large');
                } else {
                    $thumb_url    = get_the_post_thumbnail_url($post_id, 'medium');
                    $backdrop_url = get_the_post_thumbnail_url($post_id, 'medium_large');
                    $full_img_url = get_the_post_thumbnail_url($post_id, 'large');
                }
            } else {
                $thumb_url    = get_the_post_thumbnail_url($post_id, 'medium');
                $backdrop_url = get_the_post_thumbnail_url($post_id, 'medium_large');
                $full_img_url = get_the_post_thumbnail_url($post_id, 'large');
            }
            if (!$thumb_url)    $thumb_url    = $placeholder_thumb;
            if (!$backdrop_url) $backdrop_url = $placeholder_full;
            if (!$full_img_url) $full_img_url = $placeholder_full;

            $video_fit = 'contain';
            $button_text = '';
            $category = '';

            if ($is_custom) {
                $story_type = get_post_meta($post_id, '_storypro_story_type', true);
                $video_raw  = get_post_meta($post_id, '_storypro_story_video_url', true);
                list($type, $video_url, $aparat_embed) = $this->normalize_video_data($video_raw, $story_type);
                if ($story_type === 'image' && trim((string) $video_raw) === '') {
                    $type = 'image'; $video_url = ''; $aparat_embed = '';
                }
                $link = get_post_meta($post_id, '_storypro_story_link', true);
                if (empty($link)) {
                    $link = get_permalink($post_id);
                }
                $is_sponsored = get_post_meta($post_id, '_storypro_story_sponsored', true) === '1';
                $button_text  = sanitize_text_field(get_post_meta($post_id, '_storypro_story_button_text', true));
            } else {
                $type = 'image'; $video_url = ''; $aparat_embed = '';
                $video_raw = get_post_meta($post_id, '_storypro_story_video_url', true);
                if (!empty($video_raw)) {
                    list($type, $video_url, $aparat_embed) = $this->normalize_video_data($video_raw, '');
                }
                $vf = get_post_meta($post_id, '_storypro_story_video_fit', true);
                if (in_array($vf, array('contain', 'cover'), true)) {
                    $video_fit = $vf;
                }
                $link = get_permalink($post_id);
                $is_sponsored = get_post_meta($post_id, '_storypro_story_sponsored', true) === '1';
                $cat_terms = get_the_category($post_id);
                $category = (!empty($cat_terms) && !is_wp_error($cat_terms)) ? wp_strip_all_tags($cat_terms[0]->name) : '';
            }

            if ($type === 'video' && empty($options['enable_video'])) {
                $type = 'image'; $video_url = '';
            }
            if ($type === 'aparat' && empty($options['enable_aparat'])) {
                $type = 'image'; $aparat_embed = ''; $video_url = '';
            }
            $is_sponsored = $is_sponsored && !empty($options['enable_sponsored_badge']);

            $excerpt = get_the_excerpt($post_id);
            if (empty($excerpt)) {
                $excerpt = wp_trim_words(wp_strip_all_tags(get_post_field('post_content', $post_id)), absint($options['excerpt_words']), '...');
            } else {
                $excerpt = wp_trim_words(wp_strip_all_tags($excerpt), absint($options['excerpt_words']), '...');
            }
            $full_excerpt = wp_trim_words(wp_strip_all_tags(get_post_field('post_content', $post_id)), 55, '...');
            $is_user_single = get_post_meta($post_id, '_storypro_story_user_submitted', true) === '1';
            $engagement = $this->story_engagement($post_id, $is_user_single, $options);

            return array(
                'id'            => $post_id,
                'title'         => wp_strip_all_tags(get_the_title($post_id)),
                'link'          => esc_url_raw($this->apply_utm($link, $options, $is_sponsored)),
                'date'          => wp_strip_all_tags(get_the_date('j F Y', $post_id)),
                'excerpt'       => wp_strip_all_tags($excerpt),
                'thumb'         => esc_url_raw($thumb_url),
                'backdrop'      => esc_url_raw($backdrop_url),
                'image'         => esc_url_raw($full_img_url),
                'type'          => $type,
                'video'         => esc_url_raw($video_url),
                'aparat'        => esc_url_raw($aparat_embed),
                'video_fit'     => $video_fit,
                'source'        => $is_custom ? 'story' : 'post',
                'sponsored'     => $is_sponsored ? 1 : 0,
                'views'         => absint(get_post_meta($post_id, '_storypro_story_views', true)),
                'category'      => $category,
                'full_excerpt'  => $full_excerpt,
                'display_views' => $engagement['views'],
                'likes'         => $engagement['likes'],
                'button_text'   => $button_text,
                'sort_time'     => get_post_time('U', true, $post_id),
                'is_ad'         => $force_ad ? 1 : 0,
                'is_user'       => 0,
                'comments'      => (int) get_comments_number($post_id),
            );
        }

        /**
         * Resolve the currently-active advertisement post id using a deterministic
         * 24-hour rotation across all ad-flagged stories (oldest first). Ads are never
         * deleted; the slot simply advances to the next ad every 24 hours and loops.
         */
        private function get_active_ad_id($options) {
            if (empty($options['enable_ad_slot'])) {
                return 0;
            }
            $types = array_values(array_unique(array_merge((array) $this->get_story_source_post_types(), array('storypro_story'))));
            $ids = get_posts(array(
                'post_type'              => $types,
                'post_status'            => 'publish',
                'posts_per_page'         => -1,
                'orderby'                => 'date',
                'order'                  => 'ASC',
                'fields'                 => 'ids',
                'no_found_rows'          => true,
                'ignore_sticky_posts'    => true,
                'update_post_term_cache' => false,
                'meta_query'             => array(
                    'relation' => 'OR',
                    array('key' => '_storypro_story_is_ad', 'value' => '1'),
                    array('key' => '_storypro_story_is_ad', 'value' => '1'),
                ),
            ));
            if (empty($ids)) {
                return 0;
            }
            $count = count($ids);
            $first_time = (int) get_post_time('U', true, $ids[0]);
            $elapsed = max(0, (int) current_time('timestamp', true) - $first_time);
            $index = (int) (floor($elapsed / DAY_IN_SECONDS)) % $count;
            return (int) $ids[$index];
        }

        /**
         * Collect sponsored (رپورتاژ) posts/stories that should always appear in the rail,
         * regardless of the recency limit. Respects the story_source setting and skips ads,
         * expired stories, and items already shown.
         */
        private function build_promoted_sponsored($options, $exclude_ids) {
            $source = $options['story_source'] ?? 'both';
            $pairs = array(); // each: array($post_id)

            if ($source === 'posts' || $source === 'both') {
                $q = new WP_Query(array(
                    'post_type'              => $this->get_story_source_post_types(),
                    'post_status'            => 'publish',
                    'posts_per_page'         => 15,
                    'fields'                 => 'ids',
                    'no_found_rows'          => true,
                    'orderby'                => 'date',
                    'order'                  => 'DESC',
                    'meta_query'             => array(
                        'relation' => 'AND',
                        array('key' => '_storypro_story_sponsored', 'value' => '1'),
                        array(
                            'relation' => 'OR',
                            array('key' => '_storypro_story_is_ad', 'compare' => 'NOT EXISTS'),
                            array('key' => '_storypro_story_is_ad', 'value' => '1', 'compare' => '!='),
                        ),
                    ),
                ));
                foreach ($q->posts as $pid) { $pairs[] = (int) $pid; }
                wp_reset_postdata();
            }

            if ($source === 'stories' || $source === 'both') {
                $q2 = new WP_Query(array(
                    'post_type'              => 'storypro_story',
                    'post_status'            => 'publish',
                    'posts_per_page'         => 15,
                    'fields'                 => 'ids',
                    'no_found_rows'          => true,
                    'orderby'                => 'date',
                    'order'                  => 'DESC',
                    'meta_query'             => array(
                        'relation' => 'AND',
                        array('key' => '_storypro_story_sponsored', 'value' => '1'),
                        array(
                            'relation' => 'OR',
                            array('key' => '_storypro_story_is_ad', 'compare' => 'NOT EXISTS'),
                            array('key' => '_storypro_story_is_ad', 'value' => '1', 'compare' => '!='),
                        ),
                        array(
                            'relation' => 'OR',
                            array('key' => '_storypro_story_expire_ts', 'compare' => 'NOT EXISTS'),
                            array('key' => '_storypro_story_expire_ts', 'value' => time(), 'compare' => '>=', 'type' => 'NUMERIC'),
                        ),
                    ),
                ));
                foreach ($q2->posts as $pid) { $pairs[] = (int) $pid; }
                wp_reset_postdata();
            }

            $out = array();
            foreach ($pairs as $pid) {
                if (isset($exclude_ids[$pid])) {
                    continue;
                }
                $s = $this->build_single_story($pid, $options, false); // sponsored, not an ad
                if ($s) {
                    $exclude_ids[$pid] = true;
                    $out[] = $s;
                }
            }
            return $out;
        }

        private function build_stories($options) {
            $source = $options['story_source'] ?? 'both';
            $stories = array();

            if ($source === 'posts' || $source === 'both') {
                $stories = array_merge($stories, $this->build_post_stories($options));
            }
            if ($source === 'stories' || $source === 'both') {
                $stories = array_merge($stories, $this->build_custom_stories($options));
            }
            if (empty($stories)) {
                return array();
            }

            usort($stories, function($a, $b) use ($options) {
                $at = isset($a['sort_time']) ? (int) $a['sort_time'] : 0;
                $bt = isset($b['sort_time']) ? (int) $b['sort_time'] : 0;
                if (($options['query_order'] ?? 'DESC') === 'ASC') {
                    return $at <=> $bt;
                }
                return $bt <=> $at;
            });

            // Keep user-submitted (paid) stories together in their own block, and never
            // let them be cut by the post limit — the limit applies to normal stories only.
            $user_stories = array();
            $rest = array();
            foreach ($stories as $s) {
                if (!empty($s['is_user'])) {
                    $user_stories[] = $s;
                } else {
                    $rest[] = $s;
                }
            }
            $rest = array_slice($rest, 0, absint($options['posts_per_page']));

            // Promote sponsored (رپورتاژ) items that aren't already in the recent set, so
            // marking a post/story as رپورتاژ reliably shows it even if it isn't among the latest.
            $shown_ids = array();
            foreach ($user_stories as $s) { $shown_ids[(int) $s['id']] = true; }
            foreach ($rest as $s) { $shown_ids[(int) $s['id']] = true; }
            $promoted = $this->build_promoted_sponsored($options, $shown_ids);

            $stories = array_merge($user_stories, $promoted, $rest);

            // Prepend the currently-active advertisement (dedicated rotating slot).
            $ad_id = $this->get_active_ad_id($options);
            if ($ad_id) {
                $ad_story = $this->build_single_story($ad_id, $options);
                if ($ad_story) {
                    $stories = array_values(array_filter($stories, function ($s) use ($ad_id) {
                        return (int) $s['id'] !== (int) $ad_id;
                    }));
                    array_unshift($stories, $ad_story);
                }
            }

            return $stories;
        }

        private function handle_story_submission($options) {
            if (empty($_POST['storypro_story_submit_action'])) {
                return array('status' => '', 'message' => '');
            }
            if (empty($options['enable_user_submission'])) {
                return array('status' => 'error', 'message' => 'امکان ارسال استوری در حال حاضر غیرفعال است.');
            }
            if (!isset($_POST['storypro_story_submit_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['storypro_story_submit_nonce'])), 'storypro_story_submit')) {
                return array('status' => 'error', 'message' => 'درخواست نامعتبر است. صفحه را رفرش کنید و دوباره تلاش کنید.');
            }
            if (!is_user_logged_in() && empty($options['guest_submission'])) {
                return array('status' => 'error', 'message' => 'برای ارسال استوری باید وارد حساب کاربری شوید.');
            }

            $title   = isset($_POST['storypro_story_title']) ? sanitize_text_field(wp_unslash($_POST['storypro_story_title'])) : '';
            $content = isset($_POST['storypro_story_text']) ? wp_kses_post(wp_unslash($_POST['storypro_story_text'])) : '';
            $link    = isset($_POST['storypro_story_link']) ? esc_url_raw(wp_unslash($_POST['storypro_story_link'])) : '';
            $video   = isset($_POST['storypro_story_video']) ? esc_url_raw(wp_unslash($_POST['storypro_story_video'])) : '';
            $type    = isset($_POST['storypro_story_type']) ? sanitize_key(wp_unslash($_POST['storypro_story_type'])) : 'image';

            if (!in_array($type, array('image', 'video', 'aparat'), true)) {
                $type = 'image';
            }
            if ($title === '') {
                return array('status' => 'error', 'message' => 'عنوان استوری را وارد کنید.');
            }
            if (mb_strlen($title) > 120) {
                return array('status' => 'error', 'message' => 'عنوان استوری بیش از حد طولانی است.');
            }
            if (empty($options['submit_allow_video_url'])) {
                $video = ''; $type = 'image';
            }

            $has_file = !empty($_FILES['storypro_story_image']['name']);
            if (!empty($options['submit_requires_image']) && !$has_file) {
                return array('status' => 'error', 'message' => 'انتخاب تصویر برای استوری الزامی است.');
            }

            $status = 'pending';
            if (current_user_can('manage_options') && !empty($options['auto_publish_admin_story'])) {
                $status = 'publish';
            } elseif (is_user_logged_in() && !empty($options['auto_publish_user_story'])) {
                $status = 'publish';
            }

            $author_id = get_current_user_id();
            if (!$author_id) {
                $author_id = 0;
            }

            $post_id = wp_insert_post(array(
                'post_type'    => 'storypro_story',
                'post_status'  => $status,
                'post_title'   => $title,
                'post_content' => $content,
                'post_excerpt' => wp_trim_words(wp_strip_all_tags($content), 24, '...'),
                'post_author'  => $author_id,
            ), true);

            if (is_wp_error($post_id)) {
                return array('status' => 'error', 'message' => 'ثبت استوری انجام نشد. لطفاً دوباره تلاش کنید.');
            }

            update_post_meta($post_id, '_storypro_story_type', $type);
            update_post_meta($post_id, '_storypro_story_link', $link);
            update_post_meta($post_id, '_storypro_story_video_url', $video);

            if (!empty($options['story_expire_days'])) {
                $expire_ts = current_time('timestamp') + (DAY_IN_SECONDS * absint($options['story_expire_days']));
                update_post_meta($post_id, '_storypro_story_expire_date', date('Y-m-d', $expire_ts));
            }

            if ($has_file) {
                $max_bytes = absint($options['submit_max_image_size']) * 1024 * 1024;
                if (!empty($_FILES['storypro_story_image']['size']) && $_FILES['storypro_story_image']['size'] > $max_bytes) {
                    wp_delete_post($post_id, true);
                    return array('status' => 'error', 'message' => 'حجم تصویر بیشتر از حد مجاز است.');
                }

                $allowed = array('image/jpeg', 'image/png', 'image/webp', 'image/gif');
                $file_type = !empty($_FILES['storypro_story_image']['type']) ? sanitize_mime_type($_FILES['storypro_story_image']['type']) : '';

                if (!function_exists('wp_check_filetype_and_ext')) {
                    require_once ABSPATH . 'wp-admin/includes/file.php';
                }
                $checked_file = wp_check_filetype_and_ext(
                    !empty($_FILES['storypro_story_image']['tmp_name']) ? $_FILES['storypro_story_image']['tmp_name'] : '',
                    !empty($_FILES['storypro_story_image']['name']) ? sanitize_file_name(wp_unslash($_FILES['storypro_story_image']['name'])) : ''
                );
                if (empty($checked_file['type']) || !in_array($checked_file['type'], $allowed, true)) {
                    wp_delete_post($post_id, true);
                    return array('status' => 'error', 'message' => 'فرمت واقعی تصویر مجاز نیست. JPG، PNG، WEBP یا GIF انتخاب کنید.');
                }
                if (!in_array($file_type, $allowed, true)) {
                    wp_delete_post($post_id, true);
                    return array('status' => 'error', 'message' => 'فرمت تصویر مجاز نیست. JPG، PNG، WEBP یا GIF انتخاب کنید.');
                }

                require_once ABSPATH . 'wp-admin/includes/file.php';
                require_once ABSPATH . 'wp-admin/includes/media.php';
                require_once ABSPATH . 'wp-admin/includes/image.php';

                $attachment_id = media_handle_upload('storypro_story_image', $post_id);
                if (is_wp_error($attachment_id)) {
                    wp_delete_post($post_id, true);
                    return array('status' => 'error', 'message' => 'آپلود تصویر با خطا مواجه شد.');
                }
                set_post_thumbnail($post_id, $attachment_id);
            }

            return array('status' => 'success', 'message' => $options['submit_success_message']);
        }

        public function render_submit_shortcode($atts = array()) {
            $options = $this->get_options();
            $result = $this->handle_story_submission($options);

            wp_enqueue_style('cc-stories-frontend');

            if (empty($options['enable_user_submission'])) {
                return '<div class="itd-sp-submit-wrap" dir="rtl"><div class="itd-sp-submit-msg error">ارسال استوری در حال حاضر غیرفعال است.</div></div>';
            }
            if (!is_user_logged_in() && empty($options['guest_submission'])) {
                return '<div class="itd-sp-submit-wrap" dir="rtl"><div class="itd-sp-submit-msg error">برای ارسال استوری باید وارد حساب کاربری شوید.</div></div>';
            }

            ob_start();
            ?>
            <div class="itd-sp-submit-wrap" dir="rtl">
                <div class="itd-sp-submit-box">
                    <div class="itd-sp-submit-head">
                        <h3><?php echo esc_html($options['submit_shortcode_title']); ?></h3>
                        <p><?php echo esc_html($options['submit_intro']); ?></p>
                    </div>

                    <?php if (!empty($result['status'])) : ?>
                        <div class="itd-sp-submit-msg <?php echo esc_attr($result['status']); ?>"><?php echo esc_html($result['message']); ?></div>
                    <?php endif; ?>

                    <form method="post" enctype="multipart/form-data">
                        <?php wp_nonce_field('storypro_story_submit', 'storypro_story_submit_nonce'); ?>
                        <input type="hidden" name="storypro_story_submit_action" value="1">

                        <div class="itd-sp-submit-grid">
                            <div class="itd-sp-submit-field"><label>عنوان استوری</label><input type="text" name="storypro_story_title" maxlength="120" required></div>
                            <div class="itd-sp-submit-field">
                                <label>نوع استوری</label>
                                <select name="storypro_story_type">
                                    <option value="image">تصویری</option>
                                    <?php if (!empty($options['submit_allow_video_url'])) : ?>
                                        <option value="video">ویدیوی مستقیم</option>
                                        <option value="aparat">آپارات</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="itd-sp-submit-field full"><label>توضیح کوتاه</label><textarea name="storypro_story_text" placeholder="متنی که داخل استوری نمایش داده شود..."></textarea></div>
                            <div class="itd-sp-submit-field"><label>تصویر استوری</label><input type="file" name="storypro_story_image" accept="image/jpeg,image/png,image/webp,image/gif" <?php echo !empty($options['submit_requires_image']) ? 'required' : ''; ?>><div class="itd-sp-submit-help">حداکثر حجم: <?php echo esc_html(absint($options['submit_max_image_size'])); ?> مگابایت</div></div>
                            <div class="itd-sp-submit-field"><label>لینک مقصد</label><input type="url" name="storypro_story_link" placeholder="https://storypro.tech/..."></div>
                            <?php if (!empty($options['submit_allow_video_url'])) : ?>
                                <div class="itd-sp-submit-field full"><label>لینک ویدیو یا آپارات</label><input type="url" name="storypro_story_video" placeholder="https://...mp4 یا https://www.aparat.com/v/..."><div class="itd-sp-submit-help">می‌توانی ویدیو را در گوگل‌درایو، وان‌درایو یا دراپ‌باکس آپلود کنی و لینک اشتراک‌گذاری را اینجا بگذاری (یا لینک مستقیم mp4 / آپارات). حتماً دسترسی فایل روی «هرکسی با لینک» باشد.</div></div>
                            <?php endif; ?>
                        </div>

                        <div class="itd-sp-submit-actions">
                            <button type="submit" class="itd-sp-submit-btn"><?php echo esc_html($options['submit_button_text']); ?></button>
                        </div>
                    </form>
                </div>
            </div>
            <?php
            return ob_get_clean();
        }

        public function render_shortcode($atts = array()) {
            $options = $this->get_options();
            $stories = $this->build_stories($options);

            if (empty($stories)) {
                return '';
            }

            wp_enqueue_style('cc-stories-frontend');
            wp_enqueue_script('cc-stories-frontend');
            if (!empty($options['custom_css'])) {
                wp_add_inline_style('cc-stories-frontend', $options['custom_css']);
            }

            $uid = uniqid('storyproStoriesPro_', false);
            $site_logo_url = $this->get_logo_url($options);
            $site_name = get_bloginfo('name') ? get_bloginfo('name') : 'Dotkala';
            $site_initial = strtoupper(wp_html_excerpt($site_name, 2, ''));
            $avatar_inner = $site_logo_url
                ? '<img src="' . esc_url($site_logo_url) . '" alt="' . esc_attr($site_name) . '">'
                : '<span class="itd-sp-avatar-fallback">' . esc_html($site_initial) . '</span>';

            $max_visible_stories = absint($options['max_visible_stories']);
            $bubble_words = absint($options['bubble_title_words']);
            $sponsored_label = $options['sponsored_label'];

            // Build cards (single markup that adapts to circle/rect via CSS).
            $cards_html = '';
            $rendered = 0;
            $user_group_done = false;
            $first_user_index = -1;
            $user_count = 0;
            foreach ($stories as $i => $s) {
                if (!empty($s['is_user'])) {
                    if ($first_user_index < 0) { $first_user_index = $i; }
                    $user_count++;
                }
            }

            foreach ($stories as $index => $story) {
                if ($rendered >= $max_visible_stories) {
                    break;
                }

                // One golden grouped circle for all user-submitted (رپورتاژ) stories.
                if (!empty($story['is_user'])) {
                    if ($user_group_done) {
                        continue;
                    }
                    $user_group_done = true;
                    $rendered++;
                    $count_label = ($user_count > 1) ? ' (' . number_format_i18n($user_count) . ')' : '';
                    $cards_html .= '<button type="button" class="itd-sp-card itd-sp-user-card" data-story-index="' . esc_attr($first_user_index) . '" aria-label="استوری‌های ویژه">'
                        . '<span class="itd-sp-cv-wrap"><span class="itd-sp-ring"></span><span class="itd-sp-cv" style="background-image:url(\'' . esc_url($story['thumb']) . '\')"></span></span>'
                        . '<span class="itd-sp-shade"></span>'
                        . '<span class="itd-sp-card-title">استوری‌های ویژه' . $count_label . '</span>'
                        . '</button>';
                    continue;
                }

                $type = $story['type'];
                $is_ad = !empty($story['is_ad']);
                $badges = '';
                if (!$is_ad && !empty($story['sponsored'])) {
                    $badges .= '<span class="itd-sp-badge spn">' . esc_html($sponsored_label) . '</span>';
                }
                if ($type === 'aparat') {
                    $badges .= '<span class="itd-sp-badge apt">آپارات</span>';
                } elseif ($type === 'video') {
                    $badges .= '<span class="itd-sp-badge vid">▶ ویدیو</span>';
                }

                $card_class = 'itd-sp-card' . ($is_ad ? ' itd-sp-ad-card' : '');
                $ad_flag = $is_ad ? '<span class="itd-sp-ad-flag">تبلیغ</span>' : '';

                $cards_html .= '<button type="button" class="' . $card_class . '" data-story-index="' . esc_attr($index) . '" aria-label="' . esc_attr($story['title']) . '">'
                    . '<span class="itd-sp-cv-wrap">' . $ad_flag . '<span class="itd-sp-ring"></span><span class="itd-sp-cv-skel" aria-hidden="true"></span><span class="itd-sp-cv" data-thumb="' . esc_url($story['thumb']) . '" style="background-image:url(\'' . esc_url($story['thumb']) . '\')"></span></span>'
                    . '<span class="itd-sp-shade"></span>'
                    . $badges
                    . '<span class="itd-sp-card-title">' . esc_html(wp_trim_words($story['title'], $bubble_words, '...')) . '</span>'
                    . '</button>';
                $rendered++;
            }

            if (!empty($options['show_archive']) && count($stories) > $max_visible_stories) {
                $cards_html .= '<button type="button" class="itd-sp-card itd-sp-view-all" data-open-archive="1" aria-label="مشاهده همه استوری‌ها">'
                    . '<span class="itd-sp-view-all-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg></span>'
                    . '<span class="itd-sp-view-all-text">مشاهده همه</span></button>';
            }

            // "Add your story" tile at the start of the rail.
            if (!empty($options['enable_user_submission']) && !empty($options['show_add_story_tile'])) {
                $add_tile = '<button type="button" class="itd-sp-card itd-sp-add" data-open-submit="1" aria-label="افزودن استوری">'
                    . '<span class="itd-sp-add-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span>'
                    . '<span class="itd-sp-add-text">افزودن استوری</span></button>';
                $cards_html = $add_tile . $cards_html;
            }

            $theme_html2canvas   = trailingslashit(get_stylesheet_directory_uri()) . ltrim($options['html2canvas_theme'], '/');
            $uploads_html2canvas = content_url($options['html2canvas_uploads']);

            $config = array(
                'timerSeconds'      => absint($options['timer_seconds']),
                'showTimer'         => !empty($options['show_timer']),
                'showDate'          => !empty($options['show_date']),
                'showViews'         => !empty($options['show_views']),
                'showExcerpt'       => !empty($options['show_excerpt']),
                'showCta'           => !empty($options['show_cta']),
                'showDownload'      => !empty($options['show_download']),
                'showThemeSwitcher' => !empty($options['show_theme_switcher']),
                'showLogo'          => !empty($options['show_logo']),
                'videoAutoplay'     => !empty($options['video_autoplay']),
                'enableSwipe'       => !empty($options['enable_swipe']),
                'enableKeyboard'    => !empty($options['enable_keyboard']),
                'enableComments'    => !empty($options['enable_comments']),
                'commentsGuest'     => !empty($options['comments_allow_guest']),
                'isLoggedIn'        => is_user_logged_in(),
                'sponsoredCta'      => 'مشاهده آگهی',
                'html2Candidates'   => array($theme_html2canvas, $uploads_html2canvas),
                'analytics'         => !empty($options['enable_analytics']),
                'ajaxUrl'           => admin_url('admin-ajax.php'),
                'nonce'             => wp_create_nonce('storypro_story_track'),
                'sponsoredLabel'    => $sponsored_label,
                'submitNonce'       => wp_create_nonce('storypro_story_submit'),
                'canSubmit'         => (is_user_logged_in() || !empty($options['guest_submission']) || !empty($options['submit_require_payment'])),
                'submitSuccessKeep' => 2200,
            );

            // Brand CSS variables (also set on viewer + archive so they survive the body-portal move).
            $css_vars = '--itd-sp-accent:' . esc_attr($options['accent_color']) . ';'
                . '--itd-sp-secondary:' . esc_attr($options['secondary_color']) . ';'
                . '--itd-sp-light-text:' . esc_attr($options['light_text_color']) . ';'
                . '--itd-sp-dark-text:' . esc_attr($options['dark_text_color']) . ';'
                . '--itd-sp-card-w:' . esc_attr(absint($options['card_width'])) . 'px;'
                . '--itd-sp-card-h:' . esc_attr(absint($options['card_height'])) . 'px;'
                . '--itd-sp-radius:' . esc_attr(absint($options['border_radius'])) . 'px;'
                . '--itd-sp-archive-cols:' . esc_attr(absint($options['archive_columns'])) . ';'
                . '--itd-sp-mobile-archive-cols:' . esc_attr(absint($options['mobile_archive_cols'])) . ';'
                . '--itd-sp-site-blur:' . esc_attr(absint($options['viewer_background_blur'])) . 'px;';

            ob_start();
            ?>
            <div class="storypro-stories-pro itd-sp-booting"
                 id="<?php echo esc_attr($uid); ?>"
                 dir="rtl"
                 data-front-theme="<?php echo esc_attr($options['front_theme_mode']); ?>"
                 data-story-shape="<?php echo esc_attr($options['story_card_shape']); ?>"
                 data-rail-align="<?php echo esc_attr($options['story_rail_align']); ?>"
                 data-viewer-align="<?php echo esc_attr($options['viewer_alignment']); ?>"
                 style="<?php echo $css_vars; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">

                <?php
                if (!self::$boot_css_printed) {
                    self::$boot_css_printed = true;
                    echo '<style id="itd-sp-boot-css">.storypro-stories-pro.itd-sp-booting>*:not(.itd-sp-boot){display:none!important}.storypro-stories-pro:not(.itd-sp-booting) .itd-sp-boot{display:none}.itd-sp-boot{display:flex;gap:16px;padding:16px;align-items:flex-start;overflow:hidden}.itd-sp-boot-c{display:flex;flex-direction:column;align-items:center;gap:10px;flex:0 0 auto}.itd-sp-boot-r{width:80px;height:80px;border-radius:50%}.itd-sp-boot-l{width:54px;height:9px;border-radius:6px}.itd-sp-boot-r,.itd-sp-boot-l{background:linear-gradient(110deg,rgba(140,150,170,.16) 8%,rgba(140,150,170,.32) 22%,rgba(140,150,170,.16) 36%);background-size:200% 100%;animation:itd-sp-bsh 1.2s linear infinite}@keyframes itd-sp-bsh{to{background-position:-200% 0}}</style>';
                    echo '<noscript><style>.itd-sp-boot{display:none!important}.storypro-stories-pro.itd-sp-booting>*{display:revert!important}</style></noscript>';
                }
                ?>
                <div class="itd-sp-boot" aria-hidden="true">
                    <?php for ($b = 0; $b < 8; $b++) : ?>
                        <div class="itd-sp-boot-c"><div class="itd-sp-boot-r"></div><div class="itd-sp-boot-l"></div></div>
                    <?php endfor; ?>
                </div>

                <section class="itd-sp-shell">
                    <?php if (!empty($options['show_section_header'])) : ?>
                        <div class="itd-sp-section-head <?php echo empty($options['show_section_title']) ? 'itd-sp-no-title' : ''; ?>">
                            <?php if (!empty($options['show_section_title'])) : ?>
                                <div class="itd-sp-title-wrap"><span class="itd-sp-title-dot"></span><h3 class="itd-sp-section-title"><?php echo esc_html($options['section_title']); ?></h3></div>
                            <?php else : ?>
                                <div class="itd-sp-title-placeholder" aria-hidden="true"></div>
                            <?php endif; ?>
                            <?php if (!empty($options['show_nav_arrows'])) : ?>
                                <div class="itd-sp-scroll-actions">
                                    <button type="button" class="itd-sp-scroll-btn" data-scroll="right" aria-label="اسکرول راست">‹</button>
                                    <button type="button" class="itd-sp-scroll-btn" data-scroll="left" aria-label="اسکرول چپ">›</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="itd-sp-rail" data-stories-container="1">
                        <?php echo $cards_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </div>
                </section>

                <div class="itd-sp-archive" data-archive-modal="1" data-itd-owner="<?php echo esc_attr($uid); ?>" data-front-theme="<?php echo esc_attr($options['front_theme_mode']); ?>" data-story-shape="<?php echo esc_attr($options['story_card_shape']); ?>" style="<?php echo $css_vars; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" aria-hidden="true">
                    <div class="itd-sp-archive-panel">
                        <div class="itd-sp-archive-head">
                            <div><h3>آرشیو استوری‌ها</h3><p>همه استوری‌های انتخاب‌شده برای نمایش</p></div>
                            <button type="button" class="itd-sp-icon-btn" data-close-archive="1" aria-label="بستن">✕</button>
                        </div>
                        <div class="itd-sp-archive-grid" data-archive-grid="1"></div>
                    </div>
                </div>

                <?php if (!empty($options['enable_user_submission'])) : ?>
                <div class="itd-sp-smodal" data-submit-modal="1" data-itd-owner="<?php echo esc_attr($uid); ?>" data-front-theme="<?php echo esc_attr($options['front_theme_mode']); ?>" style="<?php echo $css_vars; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" aria-hidden="true">
                    <div class="itd-sp-smodal-panel">
                        <div class="itd-sp-smodal-head">
                            <div><h3><?php echo esc_html($options['submit_shortcode_title']); ?></h3><p><?php echo esc_html($options['submit_intro']); ?></p></div>
                            <button type="button" class="itd-sp-icon-btn" data-close-submit="1" aria-label="بستن"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                        </div>

                        <div class="itd-sp-submit-msg" data-submit-msg="1" hidden></div>

                        <?php if (!is_user_logged_in() && empty($options['guest_submission']) && empty($options['submit_require_payment'])) : ?>
                            <div class="itd-sp-submit-msg error">برای ارسال استوری ابتدا وارد حساب کاربری شوید.</div>
                        <?php else : ?>
                        <?php $req_pay = !empty($options['submit_require_payment']); $price = absint($options['submit_price']); $allow_express = !empty($options['submit_allow_express']); $express_fee = absint($options['submit_express_fee']); ?>
                        <form data-submit-form="1" enctype="multipart/form-data" data-base-price="<?php echo esc_attr($price); ?>" data-express-fee="<?php echo esc_attr($express_fee); ?>">
                            <div class="itd-sp-submit-grid">
                                <div class="itd-sp-submit-field"><label>عنوان استوری</label><input type="text" name="title" maxlength="120" required></div>
                                <div class="itd-sp-submit-field">
                                    <label>نوع استوری</label>
                                    <select name="type">
                                        <option value="image">تصویری</option>
                                        <?php if (!empty($options['submit_allow_video_url'])) : ?>
                                            <option value="video">ویدیوی مستقیم</option>
                                            <option value="aparat">آپارات</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="itd-sp-submit-field full"><label>توضیح کوتاه</label><textarea name="text" placeholder="متنی که داخل استوری نمایش داده شود..."></textarea></div>
                                <div class="itd-sp-submit-field"><label>تصویر استوری</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" <?php echo !empty($options['submit_requires_image']) ? 'required' : ''; ?>><div class="itd-sp-submit-help">حداکثر حجم: <?php echo esc_html(absint($options['submit_max_image_size'])); ?> مگابایت</div></div>
                                <div class="itd-sp-submit-field"><label>لینک مقصد</label><input type="url" name="link" placeholder="https://storypro.tech/..."></div>
                                <?php if (!empty($options['submit_allow_video_url'])) : ?>
                                    <div class="itd-sp-submit-field full"><label>لینک ویدیو یا آپارات</label><input type="url" name="video" placeholder="https://...mp4 یا https://www.aparat.com/v/..."><div class="itd-sp-submit-help">می‌توانی ویدیو را در گوگل‌درایو، وان‌درایو یا دراپ‌باکس آپلود کنی و لینک اشتراک‌گذاری را اینجا بگذاری (یا لینک مستقیم mp4 / آپارات). حتماً دسترسی فایل روی «هرکسی با لینک» باشد.</div></div>
                                <?php endif; ?>
                                <div class="itd-sp-submit-field"><label>شماره موبایل<?php echo $req_pay ? ' *' : ''; ?></label><input type="tel" name="mobile" inputmode="numeric" placeholder="09xxxxxxxxx" <?php echo $req_pay ? 'required' : ''; ?>></div>
                                <div class="itd-sp-submit-field"><label>ایمیل<?php echo $req_pay ? '' : ' (اختیاری)'; ?></label><input type="email" name="email" placeholder="you@example.com"></div>
                            </div>
                            <?php if ($req_pay) : ?>
                                <div class="itd-sp-duration">
                                    <label class="itd-sp-dur-title">مدت نمایش استوری</label>
                                    <div class="itd-sp-dur-opts" data-duration-group>
                                        <label class="itd-sp-dur-opt"><input type="radio" name="duration" value="24" checked data-duration><span class="itd-sp-dur-h">۲۴ ساعت</span><span class="itd-sp-dur-p"><?php echo esc_html(number_format($price)); ?> ت</span></label>
                                        <label class="itd-sp-dur-opt"><input type="radio" name="duration" value="48" data-duration><span class="itd-sp-dur-h">۴۸ ساعت</span><span class="itd-sp-dur-p"><?php echo esc_html(number_format($price * 2)); ?> ت</span></label>
                                        <label class="itd-sp-dur-opt"><input type="radio" name="duration" value="72" data-duration><span class="itd-sp-dur-h">۷۲ ساعت</span><span class="itd-sp-dur-p"><?php echo esc_html(number_format($price * 3)); ?> ت</span></label>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if ($req_pay && $allow_express) : ?>
                                <label class="itd-sp-express">
                                    <input type="checkbox" name="express" value="1" data-express-toggle="1">
                                    <span class="itd-sp-express-body">
                                        <span class="itd-sp-express-title">انتشار فوری ⚡ <span class="itd-sp-express-fee">+<?php echo esc_html(number_format($express_fee)); ?> تومان</span></span>
                                        <span class="itd-sp-express-desc">استوری شما در اولویت بررسی تحریریه قرار می‌گیرد و سریع‌تر بازبینی می‌شود (انتشار همچنان منوط به تأیید است).</span>
                                    </span>
                                </label>
                            <?php endif; ?>
                            <?php if ($req_pay) : ?>
                                <div class="itd-sp-coupon-field">
                                    <label>کد تخفیف (اختیاری)</label>
                                    <div class="itd-sp-coupon-row">
                                        <input type="text" name="coupon" data-coupon-input placeholder="مثلاً OFF20" dir="ltr" autocomplete="off">
                                        <button type="button" class="itd-sp-coupon-apply" data-coupon-apply>اعمال</button>
                                    </div>
                                    <div class="itd-sp-coupon-msg" data-coupon-msg hidden></div>
                                </div>
                                <div class="itd-sp-pay-note">مبلغ قابل پرداخت: <b data-price-display="1"><?php echo esc_html(number_format($price)); ?> تومان</b> از طریق درگاه امن زرین‌پال. پس از پرداخت موفق، استوری شما <?php echo ($options['paid_story_status'] === 'pending') ? 'پس از تأیید تحریریه' : 'بلافاصله'; ?> نمایش داده می‌شود.</div>
                            <?php endif; ?>
                            <div class="itd-sp-submit-actions">
                                <button type="submit" class="itd-sp-submit-btn itd-sp-smodal-btn" data-submit-btn="1" <?php echo $req_pay ? 'data-pay-btn="1"' : ''; ?>><?php echo $req_pay ? 'ادامه و پرداخت (' . esc_html(number_format($price)) . ' تومان)' : esc_html($options['submit_button_text']); ?></button>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="itd-sp-viewer" data-viewer="1" data-itd-owner="<?php echo esc_attr($uid); ?>" dir="rtl" data-theme="<?php echo esc_attr($options['default_theme']); ?>" style="<?php echo $css_vars; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" aria-hidden="true">
                    <div class="itd-sp-vbg"><div class="itd-sp-vbg-img" data-backdrop-img="1"></div><div class="itd-sp-vbg-tint"></div></div>

                    <div class="itd-sp-vstage">
                        <div class="itd-sp-media" data-media-area="1" data-touch="1">
                            <div class="itd-sp-media-inner" data-media-inner="1"></div>
                        </div>
                        <div class="itd-sp-grad-top no-capture"></div>
                        <div class="itd-sp-grad-bottom"></div>

                        <div class="itd-sp-progress no-capture" data-progress-wrap="1"></div>

                        <div class="itd-sp-header no-capture">
                            <div class="itd-sp-author">
                                <span class="itd-sp-avatar" data-logo-wrap="1"><?php echo $avatar_inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <span class="itd-sp-author-text"><b><?php echo esc_html($site_name); ?></b><i data-date="1"></i></span>
                            </div>
                            <div class="itd-sp-head-actions">
                                <button type="button" class="itd-sp-icon-btn" data-mute="1" aria-label="صدا" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9v6h4l5 4V5L8 9H4z"/><path d="M17 9l4 6M21 9l-4 6"/></svg></button>
                                <button type="button" class="itd-sp-icon-btn" data-download="1" aria-label="دانلود" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 19h16"/></svg></button>
                                <button type="button" class="itd-sp-icon-btn itd-sp-pausebtn" data-toggle-pause="1" aria-label="توقف/ادامه"><span class="itd-i-pause"><svg viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg></span><span class="itd-i-play"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M7 5l12 7-12 7z"/></svg></span><span class="itd-sr" data-timer-text="1"><?php echo esc_html(absint($options['timer_seconds'])); ?></span></button>
                                <button type="button" class="itd-sp-icon-btn" data-close="1" aria-label="بستن"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                            </div>
                        </div>

                        <div class="itd-sp-caption" data-info="1">
                            <div class="itd-sp-grab" aria-hidden="true"></div>
                            <div class="itd-sp-cap-glass">
                                <span class="itd-sp-vchip" data-chip="1" hidden></span>
                                <h3 data-title="1"></h3>
                                <p data-excerpt="1"></p>
                                <div class="itd-sp-expand-extra" data-extra="1"></div>
                                <div class="itd-sp-vmeta" data-meta-wrap="1"><i data-views="1"></i><i data-likes="1"></i></div>
                            </div>
                            <a href="#" class="itd-sp-cta" data-link="1" data-default-cta="<?php echo esc_attr($options['cta_text']); ?>"><?php echo esc_html($options['cta_text']); ?> <span>←</span></a>
                            <?php if (!empty($options['enable_comments'])) : ?>
                            <button type="button" class="itd-sp-comment-prompt no-capture" data-comments-open="1">
                                <span class="itd-sp-cp-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg></span>
                                <span class="itd-sp-cp-text">نظر خود را بنویسید…</span>
                                <i class="itd-sp-cp-count" data-comment-count="1"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <button type="button" class="itd-sp-nav itd-sp-prev no-capture" data-prev="1" aria-label="قبلی"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></button>
                    <button type="button" class="itd-sp-nav itd-sp-next no-capture" data-next="1" aria-label="بعدی"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6 6 6"/></svg></button>

                    <div class="itd-sp-loading" data-loading="1"><div class="itd-sp-loading-box"><span class="itd-sp-spinner"></span><b>در حال آماده‌سازی...</b></div></div>
<?php if (!empty($options['enable_comments'])) : ?>
                    <div class="itd-sp-comments" data-comments-sheet="1" hidden>
                        <div class="itd-sp-comments-scrim" data-comments-close="1"></div>
                        <div class="itd-sp-comments-panel">
                            <div class="itd-sp-comments-grab" data-comments-close="1"><span></span></div>
                            <div class="itd-sp-comments-head"><b>نظرات</b><span class="itd-sp-comments-num" data-comments-count="1"></span><button type="button" class="itd-sp-comments-x" data-comments-close="1" aria-label="بستن"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>
                            <div class="itd-sp-comments-list" data-comments-list="1"></div>
                            <div class="itd-sp-comments-foot">
                                <div class="itd-sp-creplybar" data-reply-bar="1" hidden><span>پاسخ به <b data-reply-name="1"></b></span><button type="button" class="itd-sp-creply-cancel" data-reply-cancel="1" aria-label="لغو پاسخ"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>
                                <div class="itd-sp-cinput-box">
                                    <?php if (!is_user_logged_in()) : ?><input type="text" class="itd-sp-cname" data-comment-name="1" placeholder="نام" maxlength="40"><?php endif; ?>
                                    <textarea class="itd-sp-cinput" data-comment-input="1" placeholder="نظرت را بنویس…" maxlength="500" rows="1"></textarea>
                                    <button type="button" class="itd-sp-csend" data-comment-send="1" aria-label="ارسال"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M3.4 20.4l17.5-7.5c.9-.4.9-1.6 0-2L3.4 3.6c-.7-.3-1.5.2-1.5 1l.9 5.4c.1.5.5.9 1 .9l8.2.6-8.2.6c-.5 0-.9.4-1 .9l-.9 5.4c-.1.8.7 1.3 1.4 1z"/></svg></button>
                                </div>
                                <div class="itd-sp-cmsg" data-comment-msg="1" hidden></div>
                            </div>
                        </div>
                    </div>
<?php endif; ?>
                </div>

                <script type="application/json" class="itd-sp-json" data-stories-json="1"><?php echo wp_json_encode(array('stories' => $stories, 'config' => $config)); ?></script>
            </div>
            <?php
            return ob_get_clean();
        }
    }

    new StoryPro_Stories_Pro();
}
