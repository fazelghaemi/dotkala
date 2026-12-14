<?php
/**
 * ReadySMS — WooCommerce login replacement template.
 *
 * Rendered in place of WooCommerce's `myaccount/form-login.php` and
 * `global/form-login.php` (used by `woocommerce_login_form()` in themes such
 * as Woodmart/XTS for AJAX / off-canvas login panels) when the "Smart
 * WooCommerce login replacement" feature is enabled and the visitor is a
 * guest. Shows the ReadySMS login/registration form, forwarding a safe
 * redirect target so the user returns after a successful login.
 */

if (!defined('ABSPATH')) {
    exit;
}

// Guests only — logged-in users should never reach this template.
if (is_user_logged_in()) {
    return;
}

// Determine the post-login redirect target, in priority order:
//  1. The `redirect` arg WooCommerce/themes pass to woocommerce_login_form().
//  2. A safe `redirect_to` query param on the current request.
//  3. Empty (the shortcode then falls back to plugin settings / home).
$readysms_redirect = '';

// wc_get_template() runs extract($args), so woocommerce_login_form()'s
// `redirect` arg is available here as the local variable $redirect.
if (!empty($redirect) && is_string($redirect)) {
    $candidate = esc_url_raw($redirect);
    $cand_host = wp_parse_url($candidate, PHP_URL_HOST);
    $home_host = wp_parse_url(home_url(), PHP_URL_HOST);
    if ($cand_host === null || $cand_host === $home_host) {
        $readysms_redirect = $candidate;
    }
}

if (empty($readysms_redirect) && function_exists('readysms_get_current_redirect_to')) {
    $readysms_redirect = readysms_get_current_redirect_to();
}

$readysms_shortcode = '[readysms_login_form';
if (!empty($readysms_redirect)) {
    $readysms_shortcode .= ' redirect_to="' . esc_attr($readysms_redirect) . '"';
}
$readysms_shortcode .= ']';
?>
<div class="readysms-wc-login-replacement">
    <?php echo do_shortcode($readysms_shortcode); ?>
</div>
