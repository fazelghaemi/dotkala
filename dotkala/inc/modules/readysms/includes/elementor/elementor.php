<?php
// File: includes/elementor/elementor.php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register the widget stylesheet (front-end + Elementor editor).
 */
function readysms_register_elementor_widget_styles() {
    wp_register_style(
        'readysms-elementor-widget',
        READYSMS_URL . 'assets/css/elementor-widget.css',
        ['readysms-front-style'],
        READYSMS_VERSION
    );
    wp_register_style(
        'readysms-auth-design',
        READYSMS_URL . 'assets/css/auth-design.css',
        ['readysms-elementor-widget'],
        READYSMS_VERSION
    );
}
add_action('wp_enqueue_scripts', 'readysms_register_elementor_widget_styles');
add_action('elementor/editor/after_enqueue_styles', 'readysms_register_elementor_widget_styles');

/**
 * Register the ReadySMS login widget once Elementor has initialised.
 */
function readysms_register_elementor_widgets($widgets_manager) {
    require_once READYSMS_DIR . 'includes/elementor/class-readysms-elementor-login-widget.php';

    if (class_exists('ReadySMS_Elementor_Login_Widget')) {
        $widgets_manager->register(new ReadySMS_Elementor_Login_Widget());
    }
}
add_action('elementor/widgets/register', 'readysms_register_elementor_widgets');
