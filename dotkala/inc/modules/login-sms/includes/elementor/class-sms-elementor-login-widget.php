<?php
// File: includes/elementor/class-sms-elementor-login-widget.php

if (!defined('ABSPATH')) {
    exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

/**
 * ReadySMS Login / Register widget for Elementor.
 *
 * Renders the plugin's phone-OTP + Google login form with 7 visual presets
 * and a rich set of style controls (colors, typography, spacing, borders).
 */
class ReadySMS_Elementor_Login_Widget extends Widget_Base {

    public function get_name() {
        return 'readysms_login_form';
    }

    public function get_title() {
        return __('دات‌کالا | فرم ورود پیامکی', 'readysms');
    }

    public function get_icon() {
        return 'dk-eicon dk-eicon-shield-user';
    }

    public function get_categories() {
        return ['general'];
    }

    public function get_keywords() {
        return ['login', 'register', 'otp', 'sms', 'readysms', 'signin', 'ورود', 'ثبت نام'];
    }

    public function get_style_depends() {
        return ['readysms-auth-design', 'readysms-elementor-widget', 'readysms-front-style'];
    }

    public function get_script_depends() {
        return ['readysms-front-js'];
    }

    /** Available style presets. */
    public static function get_style_presets() {
        return [
            'classic'  => __('۱. کلاسیک', 'readysms'),
            'modern'   => __('۲. مدرن', 'readysms'),
            'minimal'  => __('۲. مینیمال', 'readysms'),
            'card'     => __('۳. کارتی سایه‌دار', 'readysms'),
            'gradient' => __('۴. گرادیانت مدرن', 'readysms'),
            'glass'    => __('۵. شیشه‌ای (Glass)', 'readysms'),
            'dark'     => __('۶. تیره (Dark)', 'readysms'),
            'split'    => __('۷. دو ستونه (Split)', 'readysms'),
            'bakala'   => __('۸. باکالا — مطابق مرجع', 'readysms'),
        ];
    }

    protected function register_controls() {

        /* -----------------------------------------------------------------
         * CONTENT: Layout
         * -------------------------------------------------------------- */
        $this->start_controls_section('section_layout', [
            'label' => __('چیدمان فرم', 'readysms'),
            'tab'   => Controls_Manager::TAB_CONTENT,
        ]);

        $this->add_control('form_style', [
            'label'   => __('استایل نمایش', 'readysms'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'classic',
            'options' => self::get_style_presets(),
        ]);

        $this->add_control('show_logo', [
            'label'        => __('نمایش لوگو', 'readysms'),
            'type'         => Controls_Manager::SWITCHER,
            'label_on'     => __('بله', 'readysms'),
            'label_off'    => __('خیر', 'readysms'),
            'return_value' => 'yes',
            'default'      => 'yes',
        ]);

        $this->add_control('custom_logo', [
            'label'     => __('لوگوی سفارشی', 'readysms'),
            'type'      => Controls_Manager::MEDIA,
            'default'   => ['url' => ''],
            'condition' => ['show_logo' => 'yes'],
            'description' => __('در صورت خالی بودن، از لوگوی تنظیمات افزونه استفاده می‌شود.', 'readysms'),
        ]);

        $this->add_control('logo_width', [
            'label'      => __('عرض لوگو (px)', 'readysms'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => ['px' => ['min' => 30, 'max' => 300]],
            'default'    => ['size' => 90, 'unit' => 'px'],
            'selectors'  => [
                '{{WRAPPER}} .readysms-form-logo img' => 'max-width: {{SIZE}}{{UNIT}};',
            ],
            'condition'  => ['show_logo' => 'yes'],
        ]);

        $this->add_control('show_sms', [
            'label'        => __('نمایش ورود با پیامک', 'readysms'),
            'type'         => Controls_Manager::SWITCHER,
            'label_on'     => __('بله', 'readysms'),
            'label_off'    => __('خیر', 'readysms'),
            'return_value' => 'yes',
            'default'      => 'yes',
        ]);

        $google_ready = get_option('ready_google_client_id') && get_option('ready_google_client_secret');
        $this->add_control('show_google', [
            'label'        => __('نمایش ورود با گوگل', 'readysms'),
            'type'         => Controls_Manager::SWITCHER,
            'label_on'     => __('بله', 'readysms'),
            'label_off'    => __('خیر', 'readysms'),
            'return_value' => 'yes',
            'default'      => $google_ready ? 'yes' : 'no',
            'description'  => $google_ready ? '' : __('برای فعال شدن، شناسه‌های گوگل را در تنظیمات افزونه وارد کنید.', 'readysms'),
        ]);

        $this->add_control('form_title', [
            'label'       => __('عنوان فرم', 'readysms'),
            'type'        => Controls_Manager::TEXT,
            'default'     => __('ورود یا ثبت نام با شماره موبایل', 'readysms'),
            'placeholder' => __('عنوان دلخواه', 'readysms'),
        ]);

        $this->end_controls_section();

        /* -----------------------------------------------------------------
         * CONTENT: Redirect
         * -------------------------------------------------------------- */
        $this->start_controls_section('section_redirect', [
            'label' => __('تغییر مسیر', 'readysms'),
            'tab'   => Controls_Manager::TAB_CONTENT,
        ]);

        $this->add_control('redirect_to', [
            'label'       => __('آدرس بازگشت پس از ورود', 'readysms'),
            'type'        => Controls_Manager::TEXT,
            'placeholder' => home_url('/'),
            'description' => __('در صورت خالی بودن از تنظیمات افزونه استفاده می‌شود. فقط آدرس‌های همین سایت مجاز است.', 'readysms'),
        ]);

        $this->end_controls_section();

        /* -----------------------------------------------------------------
         * STYLE: Container
         * -------------------------------------------------------------- */
        $this->start_controls_section('style_container', [
            'label' => __('ظرف فرم (Container)', 'readysms'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('override_preset', [
            'label'        => __('بازنویسی رنگ‌های پیش‌فرض استایل', 'readysms'),
            'type'         => Controls_Manager::SWITCHER,
            'label_on'     => __('بله', 'readysms'),
            'label_off'    => __('خیر', 'readysms'),
            'return_value' => 'yes',
            'default'      => '',
            'description'  => __('با فعال کردن، رنگ‌ها و فونت‌های انتخابی شما جایگزین رنگ‌های پیش‌فرض استایل می‌شود.', 'readysms'),
        ]);

        $this->add_control('container_bg', [
            'label'     => __('رنگ پس‌زمینه', 'readysms'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .readysms-form-wrapper' => 'background-color: {{VALUE}};',
            ],
            'condition' => ['override_preset' => 'yes'],
        ]);

        $this->add_group_control(Group_Control_Border::get_type(), [
            'name'      => 'container_border',
            'selector'  => '{{WRAPPER}} .readysms-form-wrapper',
            'condition' => ['override_preset' => 'yes'],
        ]);

        $this->add_control('container_radius', [
            'label'      => __('گردی گوشه‌ها', 'readysms'),
            'type'       => Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%'],
            'selectors'  => [
                '{{WRAPPER}} .readysms-form-wrapper' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_group_control(Group_Control_Box_Shadow::get_type(), [
            'name'     => 'container_shadow',
            'selector' => '{{WRAPPER}} .readysms-form-wrapper',
        ]);

        $this->add_responsive_control('container_padding', [
            'label'      => __('فاصله داخلی (Padding)', 'readysms'),
            'type'       => Controls_Manager::DIMENSIONS,
            'size_units' => ['px', 'em', '%'],
            'selectors'  => [
                '{{WRAPPER}} .readysms-form-wrapper' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_control('container_max_width', [
            'label'      => __('حداکثر عرض', 'readysms'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px', '%'],
            'range'      => [
                'px' => ['min' => 250, 'max' => 900],
                '%'  => ['min' => 10, 'max' => 100],
            ],
            'selectors'  => [
                '{{WRAPPER}} .readysms-form-wrapper' => 'max-width: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->end_controls_section();

        /* -----------------------------------------------------------------
         * STYLE: Title & labels
         * -------------------------------------------------------------- */
        $this->start_controls_section('style_text', [
            'label' => __('متن و عنوان', 'readysms'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('title_color', [
            'label'     => __('رنگ عنوان', 'readysms'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .readysms-form-wrapper h3' => 'color: {{VALUE}};',
            ],
            'condition' => ['override_preset' => 'yes'],
        ]);

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'title_typography',
            'label'    => __('تایپوگرافی عنوان', 'readysms'),
            'selector' => '{{WRAPPER}} .readysms-form-wrapper h3',
        ]);

        $this->add_control('label_color', [
            'label'     => __('رنگ برچسب‌ها', 'readysms'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .readysms-form-field label' => 'color: {{VALUE}};',
            ],
            'condition' => ['override_preset' => 'yes'],
        ]);

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'label_typography',
            'label'    => __('تایپوگرافی برچسب‌ها', 'readysms'),
            'selector' => '{{WRAPPER}} .readysms-form-field label',
        ]);

        $this->end_controls_section();

        /* -----------------------------------------------------------------
         * STYLE: Inputs
         * -------------------------------------------------------------- */
        $this->start_controls_section('style_inputs', [
            'label' => __('فیلدهای ورودی', 'readysms'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('input_text_color', [
            'label'     => __('رنگ متن', 'readysms'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .readysms-form-wrapper input[type="text"], {{WRAPPER}} .readysms-form-wrapper input[type="tel"]' => 'color: {{VALUE}};',
            ],
            'condition' => ['override_preset' => 'yes'],
        ]);

        $this->add_control('input_bg', [
            'label'     => __('رنگ پس‌زمینه', 'readysms'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .readysms-form-wrapper input[type="text"], {{WRAPPER}} .readysms-form-wrapper input[type="tel"]' => 'background-color: {{VALUE}};',
            ],
            'condition' => ['override_preset' => 'yes'],
        ]);

        $this->add_control('input_border_color', [
            'label'     => __('رنگ حاشیه', 'readysms'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .readysms-form-wrapper input[type="text"], {{WRAPPER}} .readysms-form-wrapper input[type="tel"]' => 'border-color: {{VALUE}};',
            ],
            'condition' => ['override_preset' => 'yes'],
        ]);

        $this->add_control('input_focus_color', [
            'label'     => __('رنگ حاشیه (فوکوس)', 'readysms'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .readysms-form-wrapper input[type="text"]:focus, {{WRAPPER}} .readysms-form-wrapper input[type="tel"]:focus' => 'border-color: {{VALUE}};',
            ],
            'condition' => ['override_preset' => 'yes'],
        ]);

        $this->add_control('input_radius', [
            'label'      => __('گردی گوشه‌ها', 'readysms'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px', '%'],
            'range'      => ['px' => ['min' => 0, 'max' => 60], '%' => ['min' => 0, 'max' => 50]],
            'selectors'  => [
                '{{WRAPPER}} .readysms-form-wrapper input[type="text"], {{WRAPPER}} .readysms-form-wrapper input[type="tel"]' => 'border-radius: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'input_typography',
            'label'    => __('تایپوگرافی', 'readysms'),
            'selector' => '{{WRAPPER}} .readysms-form-wrapper input[type="text"], {{WRAPPER}} .readysms-form-wrapper input[type="tel"]',
        ]);

        $this->end_controls_section();

        /* -----------------------------------------------------------------
         * STYLE: Primary button
         * -------------------------------------------------------------- */
        $this->start_controls_section('style_button', [
            'label' => __('دکمه اصلی', 'readysms'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->start_controls_tabs('button_tabs');

        $this->start_controls_tab('button_normal', ['label' => __('عادی', 'readysms')]);
        $this->add_control('button_text_color', [
            'label'     => __('رنگ متن', 'readysms'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .readysms-button-primary' => 'color: {{VALUE}};',
            ],
        ]);
        $this->add_control('button_bg', [
            'label'     => __('رنگ پس‌زمینه', 'readysms'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .readysms-button-primary' => 'background-color: {{VALUE}}; border-color: {{VALUE}};',
            ],
        ]);
        $this->end_controls_tab();

        $this->start_controls_tab('button_hover', ['label' => __('هاور', 'readysms')]);
        $this->add_control('button_text_color_hover', [
            'label'     => __('رنگ متن', 'readysms'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .readysms-button-primary:hover' => 'color: {{VALUE}};',
            ],
        ]);
        $this->add_control('button_bg_hover', [
            'label'     => __('رنگ پس‌زمینه', 'readysms'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .readysms-button-primary:hover' => 'background-color: {{VALUE}}; border-color: {{VALUE}};',
            ],
        ]);
        $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->add_control('button_radius', [
            'label'      => __('گردی گوشه‌ها', 'readysms'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px', '%'],
            'range'      => ['px' => ['min' => 0, 'max' => 60], '%' => ['min' => 0, 'max' => 50]],
            'separator'  => 'before',
            'selectors'  => [
                '{{WRAPPER}} .readysms-button-primary' => 'border-radius: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'button_typography',
            'label'    => __('تایپوگرافی', 'readysms'),
            'selector' => '{{WRAPPER}} .readysms-button-primary',
        ]);

        $this->add_responsive_control('button_padding', [
            'label'      => __('فاصله داخلی', 'readysms'),
            'type'       => Controls_Manager::DIMENSIONS,
            'size_units' => ['px', 'em'],
            'selectors'  => [
                '{{WRAPPER}} .readysms-button-primary' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->end_controls_section();

        /* -----------------------------------------------------------------
         * STYLE: Google button
         * -------------------------------------------------------------- */
        $this->start_controls_section('style_google', [
            'label' => __('دکمه گوگل', 'readysms'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('google_text_color', [
            'label'     => __('رنگ متن', 'readysms'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .readysms-google-login-button' => 'color: {{VALUE}};',
            ],
        ]);

        $this->add_control('google_bg', [
            'label'     => __('رنگ پس‌زمینه', 'readysms'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .readysms-google-login-button' => 'background-color: {{VALUE}};',
            ],
        ]);

        $this->add_control('google_border_color', [
            'label'     => __('رنگ حاشیه', 'readysms'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .readysms-google-login-button' => 'border-color: {{VALUE}};',
            ],
        ]);

        $this->add_control('google_radius', [
            'label'      => __('گردی گوشه‌ها', 'readysms'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px', '%'],
            'range'      => ['px' => ['min' => 0, 'max' => 60], '%' => ['min' => 0, 'max' => 50]],
            'selectors'  => [
                '{{WRAPPER}} .readysms-google-login-button' => 'border-radius: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->end_controls_section();
    }

    /** Resolve the logo URL (custom media > plugin setting). */
    protected function get_logo_url($settings) {
        if ($settings['show_logo'] !== 'yes') {
            return '';
        }
        if (!empty($settings['custom_logo']['url'])) {
            return $settings['custom_logo']['url'];
        }
        return (string) get_option('ready_form_logo_url', '');
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
		if ( 'bakala' === ( $settings['form_style'] ?? '' ) ) {
			echo readysms_login_form_shortcode( array( 'style' => 'bakala', 'redirect_to' => $settings['redirect_to'] ?? '', 'show_sms' => $settings['show_sms'] ?? 'yes', 'show_google' => $settings['show_google'] ?? 'no' ) );
			return;
		}

        // Logged-in state: show a friendly message (matches shortcode behaviour).
        if (is_user_logged_in()) {
            $current_user = wp_get_current_user();
            $account_link = get_option('ready_redirect_my_account_link');
            $account_link = !empty($account_link) ? esc_url($account_link) : home_url('/');
            $logout_url   = wp_logout_url(home_url('/'));
            echo '<div class="readysms-form-wrapper readysms-style-' . esc_attr($settings['form_style']) . ' readysms-logged-in-message">';
            echo sprintf(esc_html__('سلام %s، شما با موفقیت وارد شده‌اید.', 'readysms'), '<strong>' . esc_html($current_user->display_name) . '</strong>');
            echo '<p><a href="' . esc_url($account_link) . '">' . esc_html__('رفتن به حساب کاربری', 'readysms') . '</a> | <a href="' . esc_url($logout_url) . '">' . esc_html__('خروج از حساب کاربری', 'readysms') . '</a></p>';
            echo '</div>';
            return;
        }

        // Redirect URL priority: widget setting > plugin setting > home.
        $redirect = home_url('/');
        if (!empty($settings['redirect_to'])) {
            $redirect = esc_url_raw($settings['redirect_to']);
        } else {
            $admin_redirect = get_option('ready_redirect_after_login');
            if (!empty($admin_redirect)) {
                $redirect = esc_url_raw($admin_redirect);
            }
        }

        $show_sms    = ($settings['show_sms'] === 'yes');
        $google_ready = get_option('ready_google_client_id') && get_option('ready_google_client_secret');
        $show_google = ($settings['show_google'] === 'yes') && $google_ready;
        $logo_url    = $this->get_logo_url($settings);
        $title       = !empty($settings['form_title']) ? $settings['form_title'] : __('ورود یا ثبت نام با شماره موبایل', 'readysms');

        // Google URL (reuse plugin helper, which also stores redirect in session).
        $google_login_url = $show_google && function_exists('ready_generate_google_login_url')
            ? ready_generate_google_login_url($redirect)
            : '#';
        ?>
        <div id="readysms-form-container"
             class="readysms-form-wrapper readysms-style-<?php echo esc_attr($settings['form_style']); ?><?php echo get_option('ready_form_background') ? ' readysms-custom-colors' : ''; ?>"
             style="<?php echo esc_attr(readysms_form_color_style()); ?>"
             data-redirect-url="<?php echo esc_url($redirect); ?>">

            <?php if (!empty($logo_url)) : ?>
                <div class="readysms-form-logo">
                    <img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>">
                </div>
            <?php endif; ?>

            <?php if ($show_sms) : ?>
            <div id="readysms-sms-login-section" class="readysms-section">
                <h3><?php echo esc_html($title); ?></h3>
                <p class="readysms-form-intro"><?php esc_html_e('برای ادامه، شماره موبایل خود را وارد کنید.', 'readysms'); ?></p>

                <div id="readysms-sms-step1-form">
                    <div class="readysms-form-field">
                        <label for="readysms-phone-number"><?php esc_html_e('شماره موبایل خود را وارد کنید:', 'readysms'); ?></label>
                        <input type="tel" id="readysms-phone-number" name="phone_number"
                               placeholder="<?php esc_attr_e('مثال: 09123456789 یا +989123456789', 'readysms'); ?>"
                               required dir="ltr" autocomplete="tel">
                    </div>
                    <button type="button" id="readysms-send-otp-button" class="readysms-button readysms-button-primary">
                        <?php esc_html_e('دریافت کد تایید', 'readysms'); ?>
                    </button>
                    <p id="readysms-timer-display" style="display:none;">
                        <?php esc_html_e('ارسال مجدد کد تا: ', 'readysms'); ?><span id="readysms-remaining-time"></span> <?php esc_html_e('ثانیه دیگر', 'readysms'); ?>
                    </p>
                </div>

                <div id="readysms-sms-step2-form" style="display:none;">
                    <div class="readysms-form-field">
                        <label for="readysms-otp-code"><?php esc_html_e('کد تایید ارسال شده را وارد کنید:', 'readysms'); ?></label>
                        <input type="text" id="readysms-otp-code" name="otp_code"
                               placeholder="<?php esc_attr_e('کد تایید', 'readysms'); ?>"
                               required dir="ltr" autocomplete="one-time-code" inputmode="numeric">
                    </div>
                    <button type="button" id="readysms-verify-otp-button" class="readysms-button readysms-button-primary">
                        <?php esc_html_e('ورود / ثبت نام', 'readysms'); ?>
                    </button>
                    <p><a href="#" id="readysms-change-phone-link"><?php esc_html_e('تغییر شماره موبایل یا ارسال مجدد', 'readysms'); ?></a></p>
                </div>

                <div id="readysms-message-area" class="readysms-message" role="status" aria-live="polite" style="display:none;"></div>
            </div>
            <?php endif; ?>

            <?php if ($show_google) : ?>
                <?php if ($show_sms) : ?>
                    <div class="readysms-separator"><span><?php esc_html_e('یا', 'readysms'); ?></span></div>
                <?php endif; ?>
                <div id="readysms-google-login-section" class="readysms-section">
                    <a href="<?php echo esc_url($google_login_url); ?>" class="readysms-button readysms-google-login-button">
                        <img src="<?php echo esc_url(READYSMS_URL . 'assets/google-logo.png'); ?>" alt="Google">
                        <?php esc_html_e('ورود با حساب گوگل', 'readysms'); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /** Editor live-preview: render server-side (JS form needs a real page). */
    protected function content_template() {
        // Intentionally empty; the server render is used in the editor too.
    }
}
