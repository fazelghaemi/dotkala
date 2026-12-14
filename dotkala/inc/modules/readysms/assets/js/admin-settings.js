// File: assets/js/admin-settings.js
jQuery(document).ready(function($) {
    (function () {
        const preview = document.getElementById('readysms-live-preview');
        if (!preview) return;
        const theme = document.getElementById('ready_form_theme');
        const logo = document.getElementById('ready_form_logo_url');
        const previewLogo = document.getElementById('readysms-preview-logo');
        const colorMap = {ready_form_accent: '--rs-accent', ready_form_background: '--rs-custom-surface', ready_form_text: '--rs-ink'};
        function update() {
            preview.className = 'readysms-form-wrapper readysms-style-' + theme.value;
            Object.keys(colorMap).forEach(function (id) {
                const input = document.getElementById(id);
                const value = input.value.trim();
                if (/^#[0-9a-f]{6}$/i.test(value)) preview.style.setProperty(colorMap[id], value);
                else preview.style.removeProperty(colorMap[id]);
                if (id === 'ready_form_background' && /^#[0-9a-f]{6}$/i.test(value)) preview.classList.add('readysms-custom-colors');
            });
            if (logo && logo.value.trim()) {
                previewLogo.hidden = false;
                previewLogo.querySelector('img').src = logo.value.trim();
            } else { previewLogo.hidden = true; }
        }
        theme.addEventListener('change', update);
        if (logo) logo.addEventListener('input', update);
        Object.keys(colorMap).forEach(function (id) {
            const input = document.getElementById(id);
            const control = input.closest('.readysms-color-control');
            const picker = control.querySelector('.readysms-color-picker');
            picker.addEventListener('input', function () { input.value = picker.value; update(); });
            input.addEventListener('input', function () { if (/^#[0-9a-f]{6}$/i.test(input.value)) picker.value = input.value; update(); });
            control.querySelector('.readysms-color-reset').addEventListener('click', function () { input.value = ''; update(); });
        });
        update();
    })();
    if (typeof readyLoginAdminAjax === 'undefined') {
        console.error('ReadySMS Admin: Localization object (readyLoginAdminAjax) not found.');
        return;
    }

    // Toggle SMS/Messenger provider rows based on the selected send method.
    (function() {
        const methodSelect = $('#ready_sms_send_method');
        if (!methodSelect.length) { return; }
        function toggleProviderRows() {
            const method = methodSelect.val();
            $('#readysms_sms_provider_row').toggle(method === 'sms');
            $('#readysms_messenger_provider_row').toggle(method === 'messenger');
        }
        methodSelect.on('change', toggleProviderRows);
        toggleProviderRows();
    })();

    // lineNumber vs provider are alternatives: warn + dim the provider select
    // when a dedicated sending number (lineNumber) is present.
    (function() {
        const lineInput = $('#ready_sms_number');
        const providerSelect = $('#ready_sms_provider');
        const notice = $('#readysms_provider_ignored_notice');
        if (!lineInput.length || !providerSelect.length) { return; }
        function syncLineVsProvider() {
            const hasLine = $.trim(lineInput.val()) !== '';
            providerSelect.prop('disabled', hasLine);
            if (notice.length) { notice.toggle(hasLine); }
        }
        lineInput.on('input change', syncLineVsProvider);
        syncLineVsProvider();
    })();

    const adminOtpLength = readyLoginAdminAjax.otp_length || 6;
    const adminTestOtpInput = $('#admin_test_otp_code');

    if (adminTestOtpInput.length) {
        adminTestOtpInput.attr('placeholder', adminOtpLength + ' ' + (readyLoginAdminAjax.digits_text || 'رقمی'));
        adminTestOtpInput.attr('maxlength', adminOtpLength);
    }

    // Helper to display results and manage button states (مشابه قبل)
    function handleApiResponse(buttonElement, resultDivId, response, successBtnText, errorBtnText) {
        // ... (کد تابع handleApiResponse مشابه نسخه قبلی) ...
        buttonElement.prop('disabled', false).text(successBtnText);
        const resultDiv = $('#' + resultDivId);
        if (!resultDiv.length) return;

        let messageHtml = '';
        let isSuccess = response.success;

        if (isSuccess) {
            messageHtml = '<p><strong>' + (response.data.message || 'موفقیت آمیز بود.') + '</strong></p>';
             if (response.data.response_data || (response.data.credit && response.data.currency)) {
                messageHtml += '<pre>' + JSON.stringify(response.data.response_data || response.data, null, 2) + '</pre>';
            }
        } else {
            buttonElement.text(errorBtnText || successBtnText);
            const errorMessage = response.data ? (response.data.message || response.data) : readyLoginAdminAjax.msg_unexpected_error;
            messageHtml = '<p><strong>' + errorMessage + '</strong></p>';
            if (response.data && response.data.response_data) {
                messageHtml += '<pre>' + JSON.stringify(response.data.response_data, null, 2) + '</pre>';
            }
        }
        resultDiv.html(messageHtml).removeClass('success error').addClass(isSuccess ? 'success' : 'error').show();
        
        if (typeof toastr !== 'undefined') {
            if(isSuccess) {
                toastr.success(response.data.message || 'عملیات موفقیت آمیز بود.');
            } else {
                const toastMessage = response.data ? (response.data.message || response.data) : 'خطا در انجام عملیات.';
                toastr.error(toastMessage);
            }
        }
    }
    
    function handleApiFailure(buttonElement, resultDivId, defaultBtnText) {
        // ... (کد تابع handleApiFailure مشابه نسخه قبلی) ...
        buttonElement.prop('disabled', false).text(defaultBtnText);
        const resultDiv = $('#' + resultDivId);
        if (resultDiv.length) {
            resultDiv.html('<p><strong>' + readyLoginAdminAjax.msg_unexpected_error + '</strong></p>')
                     .removeClass('success').addClass('error').show();
        }
        if (typeof toastr !== 'undefined') {
            toastr.error(readyLoginAdminAjax.msg_unexpected_error);
        }
    }

    // توابع AJAX برای تست API (مشابه قبل)
    // 1. Send Test OTP
    $('#admin_send_test_otp_button').on('click', function() {
        const phone = $('#admin_test_phone_number').val().trim();
        const resultDivId = 'admin_test_otp_result';
        const $thisButton = $(this);
        const defaultButtonText = readyLoginAdminAjax.send_otp_btn_text;
        $('#' + resultDivId).hide().empty();
        if (!phone) {
            handleApiResponse($thisButton, resultDivId, {success: false, data: {message: readyLoginAdminAjax.msg_fill_phone}}, defaultButtonText, defaultButtonText);
            return;
        }
        if (!/^(09\d{9})$/.test(phone) && !/^(\+989\d{9})$/.test(phone) && !/^\+?\d{10,15}$/.test(phone) ) {
             handleApiResponse($thisButton, resultDivId, {success: false, data: {message: 'قالب شماره موبایل صحیح نیست.'}}, defaultButtonText, defaultButtonText);
            return;
        }
        $thisButton.prop('disabled', true).text(readyLoginAdminAjax.sending_text);
        $.post(readyLoginAdminAjax.ajaxurl, {
            action: readyLoginAdminAjax.send_test_otp_action,
            nonce: readyLoginAdminAjax.nonce,
            phone_number: phone
        })
        .done(function(response) {
            handleApiResponse($thisButton, resultDivId, response, defaultButtonText, defaultButtonText);
            if (response.success) {
                $('#admin_verify_otp_section').slideDown();
                adminTestOtpInput.focus();
            } else {
                $('#admin_verify_otp_section').slideUp();
            }
        })
        .fail(function() {
            handleApiFailure($thisButton, resultDivId, defaultButtonText);
            $('#admin_verify_otp_section').slideUp();
        });
    });

    // 2. Verify Test OTP
    $('#admin_verify_test_otp_button').on('click', function() {
        const phone = $('#admin_test_phone_number').val().trim();
        const otp = adminTestOtpInput.val().trim();
        const resultDivId = 'admin_test_otp_result';
        const $thisButton = $(this);
        const defaultButtonText = readyLoginAdminAjax.verify_otp_btn_text;
        const otpRegex = new RegExp(`^\\d{${adminOtpLength}}$`);
        if (!otp || !otpRegex.test(otp)) {
            const errorMsg = readyLoginAdminAjax.msg_fill_otp_len_invalid + ' (' + adminOtpLength + ' ' + (readyLoginAdminAjax.digits_text || 'رقمی') + ')';
            handleApiResponse($thisButton, resultDivId, {success: false, data: {message: errorMsg}}, defaultButtonText, defaultButtonText);
            return;
        }
        $thisButton.prop('disabled', true).text(readyLoginAdminAjax.verifying_text);
        $.post(readyLoginAdminAjax.ajaxurl, {
            action: readyLoginAdminAjax.verify_test_otp_action,
            nonce: readyLoginAdminAjax.nonce,
            phone_number: phone,
            otp_code: otp
        })
        .done(function(response) { handleApiResponse($thisButton, resultDivId, response, defaultButtonText, defaultButtonText); })
        .fail(function() { handleApiFailure($thisButton, resultDivId, defaultButtonText); });
    });

    // 3. Check Message Status
    $('#admin_check_status_button').on('click', function() {
        const refId = $('#admin_status_reference_id').val().trim();
        const resultDivId = 'admin_status_result';
        const $thisButton = $(this);
        const defaultButtonText = readyLoginAdminAjax.check_status_btn_text;
        $('#' + resultDivId).hide().empty();
        if (!refId) {
            handleApiResponse($thisButton, resultDivId, {success: false, data: {message: readyLoginAdminAjax.msg_fill_ref_id}}, defaultButtonText, defaultButtonText);
            return;
        }
        $thisButton.prop('disabled', true).text(readyLoginAdminAjax.fetching_text);
        $.post(readyLoginAdminAjax.ajaxurl, {
            action: readyLoginAdminAjax.check_status_action,
            nonce: readyLoginAdminAjax.nonce,
            reference_id: refId
        })
        .done(function(response) { handleApiResponse($thisButton, resultDivId, response, defaultButtonText, defaultButtonText); })
        .fail(function() { handleApiFailure($thisButton, resultDivId, defaultButtonText); });
    });

    // 4. Get Template Info
    $('#admin_get_template_button').on('click', function() {
        const templateId = $('#admin_template_id_test').val().trim();
        const resultDivId = 'admin_template_result';
        const $thisButton = $(this);
        const defaultButtonText = readyLoginAdminAjax.get_template_btn_text;
        $('#' + resultDivId).hide().empty();
        if (!templateId) {
            handleApiResponse($thisButton, resultDivId, {success: false, data: {message: readyLoginAdminAjax.msg_fill_template_id}}, defaultButtonText, defaultButtonText);
            return;
        }
        $thisButton.prop('disabled', true).text(readyLoginAdminAjax.fetching_text);
        $.post(readyLoginAdminAjax.ajaxurl, {
            action: readyLoginAdminAjax.get_template_action,
            nonce: readyLoginAdminAjax.nonce,
            template_id_to_test: templateId
        })
        .done(function(response) { handleApiResponse($thisButton, resultDivId, response, defaultButtonText, defaultButtonText); })
        .fail(function() { handleApiFailure($thisButton, resultDivId, defaultButtonText); });
    });

    // 5. Get Balance
    $('#admin_get_balance_button').on('click', function() {
        const resultDivId = 'admin_balance_result';
        const $thisButton = $(this);
        const defaultButtonText = readyLoginAdminAjax.get_balance_btn_text;
        $('#' + resultDivId).hide().empty();
        $thisButton.prop('disabled', true).text(readyLoginAdminAjax.fetching_text);
        $.post(readyLoginAdminAjax.ajaxurl, {
            action: readyLoginAdminAjax.get_balance_action,
            nonce: readyLoginAdminAjax.nonce
        })
        .done(function(response) { handleApiResponse($thisButton, resultDivId, response, defaultButtonText, defaultButtonText); })
        .fail(function() { handleApiFailure($thisButton, resultDivId, defaultButtonText); });
    });


    // --- START: Logic for Media Uploader (Logo - مورد 2) ---
    let mediaUploader;
    $('#upload_logo_button').on('click', function(e) {
        e.preventDefault();
        if (mediaUploader) {
            mediaUploader.open();
            return;
        }
        mediaUploader = wp.media.frames.file_frame = wp.media({
            title: readyLoginAdminAjax.uploader_title || 'انتخاب لوگو',
            button: {
                text: readyLoginAdminAjax.uploader_button_text || 'استفاده از این تصویر'
            },
            multiple: false // کاربر فقط یک تصویر می‌تواند انتخاب کند
        });

        mediaUploader.on('select', function() {
            const attachment = mediaUploader.state().get('selection').first().toJSON();
            $('#ready_form_logo_url').val(attachment.url);
            $('#logo_preview').attr('src', attachment.url).show();
            $('#remove_logo_button').show();
        });
        mediaUploader.open();
    });

    $('#remove_logo_button').on('click', function(e) {
        e.preventDefault();
        $('#ready_form_logo_url').val('');
        $('#logo_preview').attr('src', '#').hide();
        $(this).hide();
    });
    // --- END: Logic for Media Uploader ---


    // --- START: Logic for Export Users Button (مورد 7) ---
    $('#export_users_button').on('click', function() {
        const $thisButton = $(this);
        const defaultButtonText = readyLoginAdminAjax.export_users_btn_text || 'خروجی کاربران (CSV)';
        const resultPara = $('#export_users_result');
        resultPara.text('').removeClass('error success');

        $thisButton.prop('disabled', true).text(readyLoginAdminAjax.exporting_users_text || 'در حال آماده‌سازی...');

        // We will trigger a direct download, so AJAX response is not data but a trigger.
        // A common way is to make the server set headers for download.
        // Alternatively, the AJAX can return a URL to a generated file, or the data itself (not good for large files).
        // For direct download from AJAX action, we can use a form submission trick or simply redirect.
        // A simple window.location.href method for GET request:
        const exportUrl = readyLoginAdminAjax.ajaxurl + 
                        '?action=' + readyLoginAdminAjax.export_users_action +
                        '&nonce=' + readyLoginAdminAjax.nonce +
                        '&_wpnonce=' + readyLoginAdminAjax.nonce; // Some actions might need _wpnonce too

        // This will initiate a GET request which the PHP handler will respond to with a file download.
        window.location.href = exportUrl;

        // Since it's a file download, success/error is harder to track via AJAX response.
        // We can reset the button after a short delay.
        setTimeout(function() {
            $thisButton.prop('disabled', false).text(defaultButtonText);
            resultPara.text('درخواست خروجی ارسال شد. دانلود باید به زودی آغاز شود.').addClass('success').show();
        }, 3000); // Reset after 3 seconds
    });
    // --- END: Logic for Export Users Button ---


    // Initialize Toastr options (optional - similar to previous version)
    if (typeof toastr !== 'undefined') {
        // ... (کد تنظیمات Toastr مشابه نسخه قبلی) ...
        toastr.options = {
            "closeButton": true, "debug": false, "newestOnTop": true, "progressBar": true,
            "positionClass": "toast-top-left", "preventDuplicates": true, "onclick": null,
            "showDuration": "300", "hideDuration": "1000", "timeOut": "7000",
            "extendedTimeOut": "2000", "showEasing": "swing", "hideEasing": "linear",
            "showMethod": "fadeIn", "hideMethod": "fadeOut", 
            "rtl": (jQuery('body').hasClass('rtl'))
        };
    }
});
