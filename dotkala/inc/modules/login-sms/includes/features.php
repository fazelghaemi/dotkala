<?php
// File: includes/features.php
// Optional feature modules: WooCommerce integration, forced checkout login,
// internal debug log, login popup, and profile-completion popup.

if (!defined('ABSPATH')) {
    exit;
}

/* =========================================================================
 * Feature 2 — Internal debug log
 * ===================================================================== */

/** Whether internal debugging is enabled. */
function readysms_debug_enabled() {
    return get_option('ready_enable_debug', 'no') === 'yes';
}

/** Absolute path of the internal log file. */
function readysms_get_log_file() {
    $dir = trailingslashit(wp_upload_dir()['basedir']) . 'readysms-logs/';
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
        @file_put_contents($dir . 'index.php', "<?php\n// Silence is golden.\n");
        @file_put_contents($dir . '.htaccess', "Require all denied\nDeny from all\n");
    }
    return $dir . 'debug.log';
}

/**
 * Append a line to the internal log (only when debugging is enabled).
 *
 * @param string $message Log text.
 * @param string $level   info | warning | error
 */
function readysms_log($message, $level = 'info') {
    if (!readysms_debug_enabled()) {
        return;
    }
    $line = sprintf(
        "[%s] [%s] %s\n",
        gmdate('Y-m-d H:i:s'),
        strtoupper($level),
        is_string($message) ? $message : wp_json_encode($message)
    );
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
    @file_put_contents(readysms_get_log_file(), $line, FILE_APPEND | LOCK_EX);
}

/** Read the most recent log lines (for the admin viewer). */
function readysms_read_log($max_bytes = 51200) {
    $file = readysms_get_log_file();
    if (!file_exists($file)) {
        return '';
    }
    $size = filesize($file);
    $contents = '';
    if ($size > $max_bytes) {
        $contents = file_get_contents($file, false, null, $size - $max_bytes);
    } else {
        $contents = file_get_contents($file);
    }
    return is_string($contents) ? $contents : '';
}

/** Clear the internal log. */
function readysms_clear_log() {
    $file = readysms_get_log_file();
    if (file_exists($file)) {
        @unlink($file);
    }
}

/* =========================================================================
 * Feature 1 — Replace the WooCommerce My Account login/registration form
 * ===================================================================== */

/**
 * When enabled, swap WooCommerce's My Account login/register form with the
 * ReadySMS form.
 *
 * WooCommerce (and themes such as Woodmart/XTS that open the login form via
 * AJAX / off-canvas) render the login form through TWO templates:
 *   - myaccount/form-login.php   (the My Account page)
 *   - global/form-login.php      (woocommerce_login_form() — used by widgets,
 *                                 sidebars, dropdowns and AJAX login panels)
 * We intercept BOTH and point them at our own template that renders the
 * ReadySMS form, while honouring a safe `redirect_to` so users return after
 * login. This is a template swap, so it works for AJAX-rendered forms too.
 */
function readysms_maybe_replace_wc_login($template, $template_name, $template_path) {
    if (get_option('ready_replace_wc_login', 'no') !== 'yes') {
        return $template;
    }
    if (is_user_logged_in()) {
        return $template;
    }

    $login_templates = [
        'myaccount/form-login.php',
        'global/form-login.php',
    ];

    if (in_array($template_name, $login_templates, true)) {
        $ours = READYSMS_DIR . 'includes/empty-template.php';
        if (file_exists($ours)) {
            readysms_log('WooCommerce login form (' . $template_name . ') replaced with ReadySMS form.', 'info');
            return $ours;
        }
    }
    return $template;
}
add_filter('woocommerce_locate_template', 'readysms_maybe_replace_wc_login', 20, 3);

/**
 * Build a safe same-host `redirect_to` target for the shortcode when the
 * current request carries one (e.g. forced checkout login).
 */
function readysms_get_current_redirect_to() {
    if (empty($_GET['redirect_to'])) {
        return '';
    }
    $target = esc_url_raw(wp_unslash($_GET['redirect_to']));
    return readysms_safe_redirect_url($target, '');
}

/* =========================================================================
 * Feature 3 — Force login before the WooCommerce checkout page
 * ===================================================================== */

function readysms_force_checkout_login() {
    if (get_option('ready_force_checkout_login', 'no') !== 'yes') {
        return;
    }
    if (!function_exists('is_checkout') || !is_checkout() || is_order_received_page()) {
        return;
    }
    if (is_user_logged_in()) {
        return;
    }

    // Destination after login = the current checkout URL.
    $checkout_url = function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : home_url('/');
    $login_url    = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : wp_login_url($checkout_url);
    $login_url    = add_query_arg('redirect_to', $checkout_url, $login_url);

    readysms_log('Guest redirected from checkout to login: ' . $checkout_url, 'info');
    wp_safe_redirect($login_url);
    exit;
}
add_action('template_redirect', 'readysms_force_checkout_login', 5);

/* =========================================================================
 * Feature 5 — Login popup on all pages (except account) for guests
 * ===================================================================== */

function readysms_maybe_render_login_popup() {
    if (get_option('ready_enable_login_popup', 'no') !== 'yes') {
        return;
    }
    if (is_user_logged_in()) {
        return;
    }
    // Skip the account page (it already shows the form).
    if (function_exists('is_account_page') && is_account_page()) {
        return;
    }
    ?>
    <div id="readysms-login-popup-overlay" class="readysms-popup-overlay" style="display:none;">
        <div class="readysms-popup-modal" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('ورود یا ثبت‌نام', 'readysms'); ?>">
            <button type="button" class="readysms-popup-close" aria-label="<?php esc_attr_e('بستن', 'readysms'); ?>">&times;</button>
            <div class="readysms-popup-body">
                <?php echo do_shortcode('[readysms_login_form]'); ?>
            </div>
        </div>
    </div>
    <?php
}
add_action('wp_footer', 'readysms_maybe_render_login_popup');

/* =========================================================================
 * Feature 9 — Profile-completion popup in the account page
 * ===================================================================== */

function readysms_maybe_render_profile_popup() {
    if (get_option('ready_enable_profile_popup', 'no') !== 'yes') {
        return;
    }
    if (!is_user_logged_in()) {
        return;
    }
    // Only on the account page (or everywhere if WooCommerce missing).
    if (function_exists('is_account_page') && !is_account_page()) {
        return;
    }

    $user = wp_get_current_user();
    if (!empty(trim($user->first_name)) && !empty(trim($user->last_name))) {
        return; // Profile already complete.
    }
    $ajax_nonce = wp_create_nonce('readysms-profile-nonce');
    ?>
    <div id="readysms-profile-popup-overlay" class="readysms-popup-overlay" style="display:none;">
        <div class="readysms-popup-modal" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('تکمیل پروفایل', 'readysms'); ?>">
            <button type="button" class="readysms-popup-close" aria-label="<?php esc_attr_e('بستن', 'readysms'); ?>">&times;</button>
            <div class="readysms-popup-body readysms-profile-form">
                <h3><?php esc_html_e('تکمیل پروفایل', 'readysms'); ?></h3>
                <p><?php esc_html_e('لطفاً نام و نام خانوادگی خود را وارد کنید.', 'readysms'); ?></p>
                <div class="readysms-form-field">
                    <label for="readysms-profile-first-name"><?php esc_html_e('نام', 'readysms'); ?></label>
                    <input type="text" id="readysms-profile-first-name" value="<?php echo esc_attr($user->first_name); ?>">
                </div>
                <div class="readysms-form-field">
                    <label for="readysms-profile-last-name"><?php esc_html_e('نام خانوادگی', 'readysms'); ?></label>
                    <input type="text" id="readysms-profile-last-name" value="<?php echo esc_attr($user->last_name); ?>">
                </div>
                <button type="button" id="readysms-profile-save" class="readysms-button readysms-button-primary"><?php esc_html_e('ذخیره', 'readysms'); ?></button>
                <div id="readysms-profile-message" class="readysms-message" style="display:none;"></div>
            </div>
        </div>
    </div>
    <script>
    window.readysmsProfile = {
        ajaxurl: <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>,
        nonce: <?php echo wp_json_encode($ajax_nonce); ?>
    };
    </script>
    <?php
}
add_action('wp_footer', 'readysms_maybe_render_profile_popup');

/** AJAX: save first/last name from the profile-completion popup. */
function readysms_save_profile() {
    check_ajax_referer('readysms-profile-nonce', 'nonce');
    if (!is_user_logged_in()) {
        wp_send_json_error(__('ابتدا وارد شوید.', 'readysms'));
    }
    $first = isset($_POST['first_name']) ? sanitize_text_field(wp_unslash($_POST['first_name'])) : '';
    $last  = isset($_POST['last_name']) ? sanitize_text_field(wp_unslash($_POST['last_name'])) : '';
    if (empty($first) || empty($last)) {
        wp_send_json_error(__('نام و نام خانوادگی الزامی است.', 'readysms'));
    }
    $result = wp_update_user([
        'ID'         => get_current_user_id(),
        'first_name' => $first,
        'last_name'  => $last,
    ]);
    if (is_wp_error($result)) {
        wp_send_json_error(__('خطا در ذخیره اطلاعات.', 'readysms'));
    }
    readysms_log('Profile completed for user ID ' . get_current_user_id(), 'info');
    wp_send_json_success(['message' => __('اطلاعات با موفقیت ذخیره شد.', 'readysms')]);
}
add_action('wp_ajax_readysms_save_profile', 'readysms_save_profile');

/* =========================================================================
 * Analytics — message volume, registrations, logins (daily buckets)
 * ===================================================================== */

/** Option name holding the analytics store. */
function readysms_analytics_option() {
    return 'readysms_analytics';
}

/**
 * Increment an analytics counter for today (and running totals).
 *
 * @param string $metric One of: send_sms, send_ivr, send_messenger, send_fail,
 *                        register, login_otp, login_password, login_google.
 * @param int    $amount Amount to add (default 1).
 */
function readysms_track($metric, $amount = 1) {
    $allowed = ['send_sms', 'send_ivr', 'send_messenger', 'send_fail', 'register', 'login_otp', 'login_password', 'login_google'];
    if (!in_array($metric, $allowed, true)) {
        return;
    }

    $data = get_option(readysms_analytics_option(), []);
    if (!is_array($data)) {
        $data = [];
    }
    if (!isset($data['totals']) || !is_array($data['totals'])) {
        $data['totals'] = [];
    }
    if (!isset($data['daily']) || !is_array($data['daily'])) {
        $data['daily'] = [];
    }

    $today = current_time('Y-m-d');
    if (!isset($data['daily'][$today]) || !is_array($data['daily'][$today])) {
        $data['daily'][$today] = [];
    }

    $data['totals'][$metric]       = (int) ($data['totals'][$metric] ?? 0) + $amount;
    $data['daily'][$today][$metric] = (int) ($data['daily'][$today][$metric] ?? 0) + $amount;

    // Keep only the last 30 days of daily buckets.
    if (count($data['daily']) > 30) {
        $keys = array_keys($data['daily']);
        sort($keys);
        $excess = count($keys) - 30;
        for ($i = 0; $i < $excess; $i++) {
            unset($data['daily'][$keys[$i]]);
        }
    }

    update_option(readysms_analytics_option(), $data, false);
}

/** Fetch the full analytics store. */
function readysms_get_analytics() {
    $data = get_option(readysms_analytics_option(), []);
    return is_array($data) ? $data : ['totals' => [], 'daily' => []];
}
