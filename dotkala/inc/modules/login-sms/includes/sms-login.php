<?php
// File: includes/sms-login.php

if (!defined('ABSPATH')) {
    exit;
}

/* -------------------------------------------------------------------------
 * Constants (premium security layer)
 * ---------------------------------------------------------------------- */
if (!defined('READYSMS_OTP_MAX_ATTEMPTS')) {
    define('READYSMS_OTP_MAX_ATTEMPTS', 5);          // Max wrong-code tries per OTP
}
if (!defined('READYSMS_OTP_RESEND_LIMIT')) {
    define('READYSMS_OTP_RESEND_LIMIT', 5);          // Max OTP sends per phone per hour
}
if (!defined('READYSMS_IP_SEND_LIMIT')) {
    define('READYSMS_IP_SEND_LIMIT', 15);            // Max OTP sends per IP per hour
}

/* -------------------------------------------------------------------------
 * Phone number helpers
 * ---------------------------------------------------------------------- */
function readysms_ascii_digits( $value ) {
    return strtr( (string) $value, array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY ), str_split( '01234567890123456789' ) ) );
}

/**
 * Normalize a phone number to international format (+98...) for the API.
 * Returns false when the number does not match the configured country mode.
 */
if (!function_exists('readysms_normalize_phone_number')) {
    function readysms_normalize_phone_number($phone_input) {
        $country_code_mode = get_option('ready_sms_country_code_mode', 'iran_only');
        $sanitized_phone   = preg_replace('/[^0-9+]/', '', readysms_ascii_digits($phone_input));

        if ($country_code_mode === 'iran_only') {
            if (preg_match('/^09[0-9]{9}$/', $sanitized_phone)) {
                return '+98' . substr($sanitized_phone, 1);
            } elseif (preg_match('/^\+989[0-9]{9}$/', $sanitized_phone)) {
                return $sanitized_phone;
            } elseif (preg_match('/^989[0-9]{9}$/', $sanitized_phone)) {
                return '+' . $sanitized_phone;
            }
            return false;
        }

        // all_countries mode
        if (strpos($sanitized_phone, '+') === 0 && strlen($sanitized_phone) > 7 && strlen($sanitized_phone) < 16) {
            return $sanitized_phone;
        } elseif (preg_match('/^09[0-9]{9}$/', $sanitized_phone)) {
            return '+98' . substr($sanitized_phone, 1);
        } elseif (strlen($sanitized_phone) === 10 && substr($sanitized_phone, 0, 1) === '9') {
            return '+98' . $sanitized_phone;
        }
        return false;
    }
}

/**
 * Canonical, storable phone format used for the username and transient key.
 * Iranian numbers are stored as 09xxxxxxxxx; international numbers keep the
 * leading "+". Returns false when no valid format can be derived (fixes the
 * old bug where an ambiguous number produced an empty/garbage key).
 */
if (!function_exists('readysms_get_storable_phone_format')) {
    function readysms_get_storable_phone_format($phone_input) {
        $sanitized = preg_replace('/[^0-9+]/', '', readysms_ascii_digits($phone_input));

        // Iranian mobile -> normalize to 09xxxxxxxxx
        if (preg_match('/^(?:\+?98)?0?(9[0-9]{9})$/', $sanitized, $m)) {
            return '0' . $m[1];
        }

        // International number (all_countries mode) -> keep "+..."
        if (strpos($sanitized, '+') === 0 && strlen($sanitized) > 7 && strlen($sanitized) < 16) {
            return $sanitized;
        }

        return false;
    }
}

/* -------------------------------------------------------------------------
 * Security helpers (premium)
 * ---------------------------------------------------------------------- */

/** Allowed MsgWay SMS providers (per official docs). */
function readysms_get_sms_providers() {
    return [
        1 => __('مگفا (خط ۳۰۰۰)', 'readysms'),
        2 => __('اتیه (خط ۲۰۰۰)', 'readysms'),
        3 => __('آسیاتک (خط ۹۰۰۰)', 'readysms'),
        5 => __('ارمغان راه طلایی (خط ۵۰۰۰۴)', 'readysms'),
    ];
}

/** Allowed MsgWay messenger providers (per official docs). */
function readysms_get_messenger_providers() {
    return [
        2  => __('گپ (Gap)', 'readysms'),
        8  => __('آی گپ (iGap)', 'readysms'),
        9  => __('ایتا (Eitaa)', 'readysms'),
        10 => __('بله (Bale)', 'readysms'),
        12 => __('روبیکا (Rubika)', 'readysms'),
    ];
}

/**
 * Centralized MsgWay payload builder, aligned with the official docs.
 *
 * @param string $phone   International-format phone (+98...).
 * @param string $otp     The plain OTP code.
 * @param string $method  sms | ivr | messenger
 * @return array
 */
function readysms_build_send_payload($phone, $otp, $method) {
    $pattern_code = get_option('ready_sms_pattern_code');
    $line_number  = get_option('ready_sms_number');

    $payload = [
        'mobile' => $phone,
        'method' => $method,
    ];

    if ($method === 'ivr') {
        // Voice call uses the fixed template + custom code.
        $payload['templateID'] = 2;
        $payload['code']       = $otp;
    } elseif ($method === 'messenger') {
        // Messenger uses the fixed template 10 + selected provider.
        $provider = (int) get_option('ready_sms_messenger_provider', 2);
        if (!array_key_exists($provider, readysms_get_messenger_providers())) {
            $provider = 2; // Gap
        }
        $payload['templateID'] = 10;
        $payload['provider']   = $provider;
        $payload['code']       = $otp;
    } else { // sms
        $payload['templateID'] = (int) $pattern_code;
        $payload['params']     = [$otp];
        // lineNumber and provider both choose the sending line — they are
        // alternatives. A dedicated lineNumber takes precedence; only when it
        // is empty do we fall back to the chosen operator (provider).
        if (!empty($line_number)) {
            $payload['lineNumber'] = $line_number;
        } else {
            $provider = (int) get_option('ready_sms_provider', 0);
            if ($provider && array_key_exists($provider, readysms_get_sms_providers())) {
                $payload['provider'] = $provider;
            }
        }
    }

    return $payload;
}

/** Best-effort client IP address. */
function readysms_get_client_ip() {
    // REMOTE_ADDR is the only header clients cannot spoof; proxy headers are
    // opt-in through a filter so rate limits stay effective by default.
    $candidates = [isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : ''];
    $candidates = apply_filters('readysms_client_ip_candidates', $candidates);
    foreach ((array) $candidates as $candidate) {
        foreach (explode(',', (string) $candidate) as $ip) {
            $ip = trim($ip);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return 'unknown';
}

/** Cryptographically secure OTP generation. */
function readysms_generate_otp($length) {
    $length = (int) $length;
    if ($length < 4 || $length > 7) {
        $length = 6;
    }
    $min = (int) pow(10, $length - 1);
    $max = (int) pow(10, $length) - 1;
    try {
        return (string) random_int($min, $max);
    } catch (Exception $e) {
        return (string) wp_rand($min, $max); // Fallback only if CSPRNG unavailable
    }
}

/** Store the OTP as a hash, never in plain text. */
function readysms_store_otp($phone, $otp, $expiry_seconds) {
    set_transient('readysms_otp_' . $phone, wp_hash_password($otp), (int) $expiry_seconds);
    set_transient('readysms_otp_attempts_' . $phone, 0, (int) $expiry_seconds);
}

/**
 * Verify an OTP. Returns true on success, false on failure.
 * Enforces attempt limits and clears the OTP on success.
 */
function readysms_verify_otp_code($phone, $otp_input) {
    $hash = get_transient('readysms_otp_' . $phone);
    if (false === $hash) {
        return false; // Expired or never requested
    }

    $attempts = (int) get_transient('readysms_otp_attempts_' . $phone);
    if ($attempts >= READYSMS_OTP_MAX_ATTEMPTS) {
        readysms_clear_otp($phone);
        return false;
    }

    if (wp_check_password($otp_input, $hash)) {
        readysms_clear_otp($phone);
        return true;
    }

    set_transient('readysms_otp_attempts_' . $phone, $attempts + 1, 10 * MINUTE_IN_SECONDS);
    return false;
}

/** Remove OTP and its attempt counter. */
function readysms_clear_otp($phone) {
    delete_transient('readysms_otp_' . $phone);
    delete_transient('readysms_otp_attempts_' . $phone);
}

/** Per-phone resend throttling. Returns true when the send is allowed. */
function readysms_check_resend_limit($phone) {
    $key   = 'readysms_resend_' . $phone;
    $count = (int) get_transient($key);
    if ($count >= READYSMS_OTP_RESEND_LIMIT) {
        return false;
    }
    set_transient($key, $count + 1, HOUR_IN_SECONDS);
    return true;
}

/** Per-IP send throttling. Returns true when the send is allowed. */
function readysms_check_ip_limit() {
    $ip    = readysms_get_client_ip();
    $key   = 'readysms_ip_' . md5($ip);
    $count = (int) get_transient($key);
    if ($count >= READYSMS_IP_SEND_LIMIT) {
        return false;
    }
    set_transient($key, $count + 1, HOUR_IN_SECONDS);
    return true;
}

/** Build a safe redirect URL (same host only — prevents open redirect). */
function readysms_safe_redirect_url($candidate, $default) {
    if (!empty($candidate)) {
        $candidate_host = wp_parse_url($candidate, PHP_URL_HOST);
        $home_host      = wp_parse_url(home_url(), PHP_URL_HOST);
        $scheme         = strtolower((string) wp_parse_url($candidate, PHP_URL_SCHEME));
        if (($candidate_host === null || strtolower((string) $candidate_host) === strtolower((string) $home_host)) && ('' === $scheme || in_array($scheme, ['http', 'https'], true))) {
            $safe = wp_validate_redirect(esc_url_raw($candidate), '');
            if ($safe) {
                return $safe;
            }
        }
    }
    return $default;
}

/** Send the OTP payload to the MsgWay API. Returns true on success. */
function readysms_dispatch_otp($international_phone, $payload, $api_key) {
    $args = [
        'headers' => ['Content-Type' => 'application/json', 'apiKey' => $api_key],
        'body'    => wp_json_encode($payload),
        'timeout' => 30,
    ];
    $response = wp_remote_post('https://api.msgway.com/send', $args);

    if (is_wp_error($response)) {
        error_log('ReadySMS dispatch WP_Error: ' . $response->get_error_message());
        if (function_exists('readysms_log')) {
            readysms_log('OTP dispatch WP_Error to ' . $international_phone . ': ' . $response->get_error_message(), 'error');
        }
        if (function_exists('readysms_track')) {
            readysms_track('send_fail');
        }
        return new WP_Error('msgway_http', $response->get_error_message());
    }

    $http_code = wp_remote_retrieve_response_code($response);
    $body      = json_decode(wp_remote_retrieve_body($response), true);

    $ok = in_array($http_code, [200, 201], true)
        && is_array($body)
        && isset($body['status']) && $body['status'] === 'success'
        && !empty($body['referenceID']);

    if (!$ok) {
        error_log('ReadySMS dispatch failed. HTTP ' . $http_code . ' body=' . wp_json_encode($body));
        if (function_exists('readysms_log')) {
            readysms_log('OTP dispatch failed to ' . $international_phone . ' (HTTP ' . $http_code . '): ' . wp_json_encode($body), 'error');
        }
        if (function_exists('readysms_track')) {
            readysms_track('send_fail');
        }
        $msg = is_array($body) && !empty($body['message'])
            ? (is_array($body['message']) ? implode('; ', $body['message']) : (string) $body['message'])
            : sprintf(__('خطای API راه پیام (کد %s).', 'readysms'), $http_code);
        return new WP_Error('msgway_api', $msg);
    }
    if (function_exists('readysms_log')) {
        readysms_log('OTP sent to ' . $international_phone . ' via ' . ($payload['method'] ?? 'sms') . ' (ref ' . ($body['referenceID'] ?? 'n/a') . ')', 'info');
    }
    if (function_exists('readysms_track')) {
        $method = $payload['method'] ?? 'sms';
        $metric = $method === 'ivr' ? 'send_ivr' : ($method === 'messenger' ? 'send_messenger' : 'send_sms');
        readysms_track($metric);
    }
    return true;
}

/** Whether the shared Dotkala SMS gateway has enough configuration to send. */
function readysms_sms_is_configured() {
    $api_key = get_option('ready_sms_api_key', '');
    return is_string($api_key) && '' !== trim($api_key);
}

/** Resolve the user's SMS number from the account profile or billing details. */
function readysms_get_user_phone($user_id) {
    $user_id = absint($user_id);
    if (!$user_id) {
        return '';
    }

    $user = get_userdata($user_id);
    if (!$user) {
        return '';
    }

    $candidates = array(
        get_user_meta($user_id, 'billing_phone', true),
        $user->user_login,
    );
    foreach ($candidates as $candidate) {
        if (!is_scalar($candidate)) {
            continue;
        }
        $phone = readysms_normalize_phone_number((string) $candidate);
        if (false !== $phone) {
            return $phone;
        }
    }
    return '';
}

/** Describe the configured sending line for integrated modules. */
function readysms_sms_gateway_info() {
    $line_number = get_option('ready_sms_number', '');
    $line_number = is_scalar($line_number) ? trim((string) $line_number) : '';
    if ('' !== $line_number) {
        return array('name' => sprintf('راه پیام (%s)', $line_number));
    }
    $provider = absint(get_option('ready_sms_provider', 0));
    $providers = readysms_get_sms_providers();
    return array('name' => isset($providers[$provider]) ? $providers[$provider] : 'راه پیام');
}

/** Send an event message through the same MsgWay credentials as Dotkala login. */
function readysms_send_pattern($phone, $template_id, $params, $context = array()) {
    if (!readysms_sms_is_configured()) {
        return new WP_Error('readysms_not_configured', 'کلید API پیامک در تنظیمات دات‌کالا وارد نشده است.');
    }

    $international_phone = readysms_normalize_phone_number(is_scalar($phone) ? (string) $phone : '');
    if (false === $international_phone) {
        return new WP_Error('readysms_invalid_phone', 'شمارهٔ گیرندهٔ پیامک معتبر نیست.');
    }

    $template_id = is_scalar($template_id) ? trim((string) $template_id) : '';
    if ('' === $template_id || !preg_match('/^[0-9]+$/', $template_id) || 0 === absint($template_id)) {
        return new WP_Error('readysms_invalid_template', 'شناسهٔ پترن پیامک معتبر نیست.');
    }
    if (!is_array($params)) {
        return new WP_Error('readysms_invalid_params', 'متغیرهای پترن پیامک معتبر نیستند.');
    }

    $payload = array(
        'mobile' => $international_phone,
        'method' => 'sms',
        'templateID' => absint($template_id),
        'params' => array_values(array_map(static function ($value) {
            return is_scalar($value) ? sanitize_text_field((string) $value) : '';
        }, $params)),
    );
    $line_number = get_option('ready_sms_number', '');
    $line_number = is_scalar($line_number) ? trim((string) $line_number) : '';
    if ('' !== $line_number) {
        $payload['lineNumber'] = $line_number;
    } else {
        $provider = absint(get_option('ready_sms_provider', 0));
        if ($provider && isset(readysms_get_sms_providers()[$provider])) {
            $payload['provider'] = $provider;
        }
    }

    $response = ready_msgway_api_request('send', get_option('ready_sms_api_key'), array('body' => $payload), 'POST', true);
    if (is_wp_error($response)) {
        return $response;
    }
    $result = readysms_parse_msgway_response($response);
    $reference = $response['referenceID'] ?? ($result['data']['referenceID'] ?? '');
    if (!$result['ok'] || '' === (string) $reference) {
        return new WP_Error(
            'readysms_send_failed',
            $result['message'] ?: 'ارسال پیامک از طریق راه پیام ناموفق بود.'
        );
    }

    $context = is_array($context) ? $context : array();
    $label = isset($context['label']) && is_scalar($context['label'])
        ? sanitize_text_field((string) $context['label'])
        : 'Dotkala module';
    readysms_log(sprintf('Module SMS sent to %s (%s; ref %s)', $international_phone, $label, $reference), 'info');
    readysms_track('send_sms');
    return true;
}

/* -------------------------------------------------------------------------
 * AJAX: send OTP
 * ---------------------------------------------------------------------- */
function ready_sms_send_otp() {
    check_ajax_referer('readysms-nonce', 'nonce');

    if (empty($_POST['phone_number'])) {
        wp_send_json_error(__('شماره تلفن وارد نشده است.', 'readysms'));
    }

    // Throttle by IP first.
    if (!readysms_check_ip_limit()) {
        wp_send_json_error(__('تعداد درخواست‌های شما از حد مجاز بیشتر است. لطفاً بعداً تلاش کنید.', 'readysms'));
    }

    $phone_input = sanitize_text_field(wp_unslash($_POST['phone_number']));

    $international_phone = readysms_normalize_phone_number($phone_input);
    if (false === $international_phone) {
        wp_send_json_error(__('فرمت شماره موبایل وارد شده صحیح نیست یا با تنظیمات کد کشور مطابقت ندارد.', 'readysms'));
    }

    $phone_storable = readysms_get_storable_phone_format($phone_input);
    if (false === $phone_storable) {
        wp_send_json_error(__('فرمت شماره موبایل شناسایی شده نامعتبر است.', 'readysms'));
    }

    // Per-phone resend throttle.
    if (!readysms_check_resend_limit($phone_storable)) {
        wp_send_json_error(__('تعداد درخواست ارسال کد برای این شماره بیش از حد مجاز است. لطفاً کمی بعد تلاش کنید.', 'readysms'));
    }

    // Settings
    $api_key        = get_option('ready_sms_api_key');
    $pattern_code   = get_option('ready_sms_pattern_code');
    $send_method    = get_option('ready_sms_send_method', 'sms');
    $timer_duration = (int) get_option('ready_sms_resend_timer', 120);
    $otp_length     = (int) get_option('ready_sms_otp_length', 6);
    $otp_expiry     = (int) get_option('ready_sms_otp_expiry', 300);
    if ($otp_expiry < 60)  $otp_expiry = 60;
    if ($otp_expiry > 3600) $otp_expiry = 3600;

    if (empty($api_key)) {
        wp_send_json_error(__('کلید API پیامک در تنظیمات مشخص نشده است.', 'readysms'));
    }

    // Force SMS for non-Iranian numbers when a non-SMS method is configured.
    $final_method = $send_method;
    $is_iranian   = (strpos($international_phone, '+98') === 0);
    if (!$is_iranian && in_array($final_method, ['ivr', 'messenger'], true)) {
        $final_method = 'sms';
    }
    if ($final_method === 'sms' && empty($pattern_code)) {
        wp_send_json_error(__('کد پترن پیامک در تنظیمات مشخص نشده است (برای ارسال پیامک لازم است).', 'readysms'));
    }

    $otp = readysms_generate_otp($otp_length);

    $payload = readysms_build_send_payload($international_phone, $otp, $final_method);

    $sent = readysms_dispatch_otp($international_phone, $payload, $api_key);
    if (is_wp_error($sent)) {
        wp_send_json_error($sent->get_error_message());
    }

    readysms_store_otp($phone_storable, $otp, $otp_expiry);

    if ($final_method === 'ivr') {
        $message = __('کد تایید از طریق تماس صوتی به شماره شما ارسال شد.', 'readysms');
    } elseif ($final_method === 'messenger') {
        $message = __('کد تایید از طریق پیام‌رسان برای شما ارسال شد.', 'readysms');
    } else {
        $message = __('کد تایید به شماره شما پیامک شد.', 'readysms');
    }

    wp_send_json_success([
        'message'        => $message,
        'remaining_time' => $timer_duration,
    ]);
}
add_action('wp_ajax_ready_sms_send_otp', 'ready_sms_send_otp');
add_action('wp_ajax_nopriv_ready_sms_send_otp', 'ready_sms_send_otp');

/* -------------------------------------------------------------------------
 * AJAX: verify OTP
 * ---------------------------------------------------------------------- */
function ready_sms_verify_otp() {
    check_ajax_referer('readysms-nonce', 'nonce');

    if (empty($_POST['phone_number']) || !isset($_POST['otp_code'])) {
        wp_send_json_error(__('اطلاعات مورد نیاز (شماره تلفن، کد تایید) وارد نشده است.', 'readysms'));
    }

    $phone_input = sanitize_text_field(wp_unslash($_POST['phone_number']));
    $otp_input   = readysms_ascii_digits(sanitize_text_field(wp_unslash($_POST['otp_code'])));

    $phone_storable = readysms_get_storable_phone_format($phone_input);
    if (false === $phone_storable) {
        wp_send_json_error(__('فرمت شماره موبایل شناسایی شده برای تایید نامعتبر است.', 'readysms'));
    }

    if (!readysms_verify_otp_code($phone_storable, $otp_input)) {
        wp_send_json_error(__('کد تایید وارد شده صحیح نیست یا منقضی شده است.', 'readysms'));
    }

    // --- Resolve or create the user -------------------------------------
    $is_new_user = false;
    $user        = get_user_by('login', $phone_storable);

    if (!$user) {
        // Feature: disable registration — only existing users may log in.
        if (get_option('ready_disable_registration', 'no') === 'yes') {
            if (function_exists('readysms_log')) {
                readysms_log('Registration blocked (disabled) for ' . $phone_storable, 'info');
            }
            wp_send_json_error(__('عضویت در سایت غیرفعال است. فقط کاربران موجود می‌توانند وارد شوند.', 'readysms'));
        }

        $is_new_user = true;

        // Feature: automatic dummy email generation (optional).
        $email = '';
        if (get_option('ready_auto_generate_email', 'yes') === 'yes') {
            $host       = wp_parse_url(home_url(), PHP_URL_HOST) ?: 'example.com';
            $base_email = preg_replace('/[^a-z0-9_]/i', '', $phone_storable);
            $email      = $base_email . '@' . $host;

            $loop = 0;
            while (email_exists($email) && $loop < 10) {
                $email = $base_email . '_' . wp_rand(100, 9999) . '@' . $host;
                $loop++;
            }
            if (email_exists($email)) {
                $email = ''; // Give up on a unique email; register without one.
            }
        }

        $user_id = wp_create_user($phone_storable, wp_generate_password(16, true, true), $email);
        if (is_wp_error($user_id)) {
            wp_send_json_error(sprintf(__('خطا در ایجاد کاربر جدید: %s', 'readysms'), $user_id->get_error_message()));
        }
        $role = class_exists('WooCommerce') ? 'customer' : get_option('default_role', 'subscriber');
        wp_update_user(['ID' => $user_id, 'role' => $role]);
        $user = get_user_by('id', $user_id);
        if (function_exists('readysms_track')) {
            readysms_track('register');
        }
    }

    if (!$user || is_wp_error($user)) {
        wp_send_json_error(__('خطا در ورود یا یافتن اطلاعات کاربر پس از تایید OTP.', 'readysms'));
    }

    // --- Redirect URL (validated) ----------------------------------------
    $shortcode_redirect = isset($_POST['redirect_link']) ? esc_url_raw(wp_unslash($_POST['redirect_link'])) : '';
    $admin_login        = get_option('ready_redirect_after_login');
    $admin_register     = get_option('ready_redirect_after_register');

    $default_redirect = home_url('/');
    if ($is_new_user && !empty($admin_register)) {
        $default_redirect = esc_url_raw($admin_register);
    } elseif (!$is_new_user && !empty($admin_login)) {
        $default_redirect = esc_url_raw($admin_login);
    }
    $final_redirect = readysms_safe_redirect_url($shortcode_redirect, $default_redirect);

    // --- Log the user in --------------------------------------------------
    wp_set_current_user($user->ID, $user->user_login);
    wp_set_auth_cookie($user->ID, true);
    do_action('wp_login', $user->user_login, $user);

    if (function_exists('readysms_track')) {
        readysms_track('login_otp');
    }

    wp_send_json_success(['redirect_url' => $final_redirect]);
}
add_action('wp_ajax_ready_sms_verify_otp', 'ready_sms_verify_otp');
add_action('wp_ajax_nopriv_ready_sms_verify_otp', 'ready_sms_verify_otp');

/* -------------------------------------------------------------------------
 * AJAX: legacy username/password login (login-only, no registration)
 * ---------------------------------------------------------------------- */
function readysms_password_login() {
    check_ajax_referer('readysms-nonce', 'nonce');

    if (empty($_POST['username']) || empty($_POST['password'])) {
        wp_send_json_error(__('نام کاربری و رمز عبور را وارد کنید.', 'readysms'));
    }

    $username = sanitize_text_field(wp_unslash($_POST['username']));
    $password = (string) wp_unslash($_POST['password']); // Don't strip chars from passwords

    // Throttle by IP to slow brute-force attempts.
    if (!readysms_check_ip_limit()) {
        wp_send_json_error(__('تعداد تلاش‌های شما از حد مجاز بیشتر است. لطفاً بعداً تلاش کنید.', 'readysms'));
    }

    $user = wp_authenticate($username, $password);
    if (is_wp_error($user)) {
        if (function_exists('readysms_log')) {
            readysms_log('Password login failed for username: ' . $username, 'warning');
        }
        wp_send_json_error(__('نام کاربری یا رمز عبور اشتباه است.', 'readysms'));
    }

    wp_set_current_user($user->ID, $user->user_login);
    wp_set_auth_cookie($user->ID, true);
    do_action('wp_login', $user->user_login, $user);

    if (function_exists('readysms_log')) {
        readysms_log('Password login success for user ID ' . $user->ID, 'info');
    }
    if (function_exists('readysms_track')) {
        readysms_track('login_password');
    }

    $admin_login = get_option('ready_redirect_after_login');
    $default     = !empty($admin_login) ? esc_url_raw($admin_login) : home_url('/');
    $requested   = isset($_POST['redirect_link']) ? esc_url_raw(wp_unslash($_POST['redirect_link'])) : '';
    $redirect    = readysms_safe_redirect_url($requested, $default);

    wp_send_json_success(['redirect_url' => $redirect]);
}
add_action('wp_ajax_readysms_password_login', 'readysms_password_login');
add_action('wp_ajax_nopriv_readysms_password_login', 'readysms_password_login');
