// File: assets/js/custom-login.js
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.readysms-form-wrapper[id="readysms-form-container"]').forEach(function (formContainer) {

    if (typeof readyLoginAjax === 'undefined' || !readyLoginAjax.ajaxurl) {
        console.error('ReadySMS: Localization object (readyLoginAjax) or ajaxurl not found.');
        const tempMsgArea = formContainer.querySelector('#readysms-message-area');
        if(tempMsgArea) {
            tempMsgArea.textContent = 'خطای اساسی در بارگذاری افزونه. با مدیر سایت تماس بگیرید.';
            tempMsgArea.className = 'readysms-message error';
            tempMsgArea.style.display = 'block';
        } else {
            alert('خطای اساسی در بارگذاری افزونه. با مدیر سایت تماس بگیرید.');
        }
        return;
    }

    const smsStep1Form = formContainer.querySelector('#readysms-sms-step1-form');
    const smsStep2Form = formContainer.querySelector('#readysms-sms-step2-form');
    
    const sendOtpButton = formContainer.querySelector('#readysms-send-otp-button');
    const verifyOtpButton = formContainer.querySelector('#readysms-verify-otp-button');
    
    const phoneNumberInput = formContainer.querySelector('#readysms-phone-number');
    const otpInput = formContainer.querySelector('#readysms-otp-code');
    
    const messageArea = formContainer.querySelector('#readysms-message-area');
    const timerDisplay = formContainer.querySelector('#readysms-timer-display');
    const remainingTimeSpan = formContainer.querySelector('#readysms-remaining-time');
    const changePhoneLink = formContainer.querySelector('#readysms-change-phone-link');

    const redirectUrl = formContainer.dataset.redirectUrl || window.location.href;
    let timerInterval;

    const otpExpectedLength = parseInt(readyLoginAjax.otp_length, 10) || 6;
    const currentCountryCodeMode = readyLoginAjax.country_code_mode || 'iran_only';
    const bakala = formContainer.classList.contains('readysms-style-bakala');
    const boxes = formContainer.querySelector('[data-rs-otp-boxes]');
    const heading = formContainer.querySelector('#readysms-sms-login-section h3');
    const intro = formContainer.querySelector('.readysms-form-intro');
    function digits(value) { return value.replace(/[۰-۹٠-٩]/g, c => String('۰۱۲۳۴۵۶۷۸۹'.includes(c) ? '۰۱۲۳۴۵۶۷۸۹'.indexOf(c) : '٠١٢٣٤٥٦٧٨٩'.indexOf(c))); }
    function updateStep(code) {
        if (!bakala) return;
        formContainer.classList.toggle('readysms-code-step', code);
        formContainer.querySelector('[data-rs-back]').hidden = !code;
        formContainer.querySelector('[data-rs-phone-icon]').hidden = code;
        formContainer.querySelector('[data-rs-code-icon]').hidden = !code;
        heading.textContent = code ? 'کد تأیید را وارد کنید' : 'ورود یا ثبت‌نام';
        intro.textContent = code ? 'کد ' + otpExpectedLength + ' رقمی به ' + phoneNumberInput.value + ' ارسال شد' : 'شماره موبایل خود را وارد کنید';
    }
    if (boxes && otpInput) {
        boxes.style.setProperty('--rs-otp-count', otpExpectedLength);
        for (let i=0;i<otpExpectedLength;i++) boxes.append(document.createElement('span'));
        otpInput.addEventListener('input', () => { otpInput.value=digits(otpInput.value).replace(/\D/g,'').slice(0,otpExpectedLength); [...boxes.children].forEach((box,i)=>{box.textContent=otpInput.value[i] ? new Intl.NumberFormat('fa-IR').format(Number(otpInput.value[i])) : '';box.classList.toggle('is-filled',!!otpInput.value[i]);}); });
    }
    if (phoneNumberInput) phoneNumberInput.addEventListener('input',()=>{phoneNumberInput.value=digits(phoneNumberInput.value);formContainer.classList.toggle('readysms-phone-valid',/^(09\d{9}|\+989\d{9})$/.test(phoneNumberInput.value));});
    // Keep the resend timer visible in the verification step for every preset.
    if(timerDisplay && smsStep2Form && verifyOtpButton) smsStep2Form.insertBefore(timerDisplay,verifyOtpButton);
    if(bakala){if(timerDisplay&&remainingTimeSpan)timerDisplay.replaceChildren(remainingTimeSpan);if(phoneNumberInput)phoneNumberInput.placeholder='۰۹۱۲۳۴۵۶۷۸۹';if(verifyOtpButton)verifyOtpButton.textContent='تأیید کد';formContainer.querySelector('[data-rs-back]').addEventListener('click',()=>changePhoneLink.click());updateStep(false);}

    if (otpInput) {
        let placeholderText = otpExpectedLength + ' ' + (readyLoginAjax.digits_text || 'رقمی');
        otpInput.setAttribute('placeholder', placeholderText);
        otpInput.setAttribute('maxlength', otpExpectedLength);
    }

    function showUserMessage(text, type = 'error') {
        if (text && typeof text === 'object') text = text.message || readyLoginAjax.error_general;
        if (messageArea) {
            messageArea.textContent = text;
            messageArea.className = 'readysms-message ' + type;
            messageArea.style.display = 'block';
        } else {
            alert(text);
        }
    }

    function clearUserMessage() {
        if (messageArea) {
            messageArea.style.display = 'none';
            messageArea.textContent = '';
        }
    }

    if (sendOtpButton) {
        sendOtpButton.addEventListener('click', function () {
            clearUserMessage();
            const phoneNumber = phoneNumberInput.value.trim();
            if (!phoneNumber) {
                showUserMessage(readyLoginAjax.error_phone, 'error');
                phoneNumberInput.focus();
                return;
            }

            let isValidPhoneFormat = false;
            if (currentCountryCodeMode === 'iran_only') {
                isValidPhoneFormat = /^(09\d{9})$/.test(phoneNumber) || /^(\+989\d{9})$/.test(phoneNumber);
            } else { 
                isValidPhoneFormat = /^\+?\d{7,15}$/.test(phoneNumber);
            }

            if (!isValidPhoneFormat) {
                showUserMessage(readyLoginAjax.error_phone, 'error');
                phoneNumberInput.focus();
                return;
            }

            sendOtpButton.disabled = true;
            sendOtpButton.textContent = readyLoginAjax.sending_otp;

            fetch(readyLoginAjax.ajaxurl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: new URLSearchParams({
                    action: 'ready_sms_send_otp',
                    phone_number: phoneNumber,
                    nonce: readyLoginAjax.nonce,
                }),
            })
            .then(response => {
                if (!response.ok) {
                    return response.json().then(errData => Promise.reject(errData.data || readyLoginAjax.error_general + ' (S' + response.status + ')'));
                }
                return response.json();
            })
            .then(data => {
                sendOtpButton.disabled = false;
                sendOtpButton.textContent = readyLoginAjax.send_otp_text;
                if (data.success) {
                    showUserMessage(data.data.message, 'success');
                    startOtpTimer(parseInt(readyLoginAjax.timer_duration, 10) || 120); 
                    if (smsStep1Form) smsStep1Form.style.display = 'none';
                    if (smsStep2Form) smsStep2Form.style.display = 'block';
                    updateStep(true);
                    if(bakala)clearUserMessage();
                    if (otpInput) otpInput.focus();
                } else {
                    showUserMessage(data.data || readyLoginAjax.error_general, 'error');
                }
            })
            .catch(errorText => {
                console.error('Send OTP Fetch Error:', errorText);
                sendOtpButton.disabled = false;
                sendOtpButton.textContent = readyLoginAjax.send_otp_text;
                showUserMessage(typeof errorText === 'string' ? errorText : readyLoginAjax.error_general, 'error');
            });
        });
    }

    function startOtpTimer(duration) {
        let remainingTime = parseInt(duration, 10);
        if (sendOtpButton) sendOtpButton.disabled = true;
        
        if (timerDisplay && remainingTimeSpan) {
            timerDisplay.style.display = 'block';
            remainingTimeSpan.textContent = bakala ? new Intl.NumberFormat('fa-IR',{minimumIntegerDigits:2,useGrouping:false}).format(Math.floor(remainingTime/60))+':'+new Intl.NumberFormat('fa-IR',{minimumIntegerDigits:2,useGrouping:false}).format(remainingTime%60) : remainingTime;
        }

        clearInterval(timerInterval);
        timerInterval = setInterval(() => {
            remainingTime--;
            if (remainingTimeSpan) remainingTimeSpan.textContent = bakala ? new Intl.NumberFormat('fa-IR',{minimumIntegerDigits:2,useGrouping:false}).format(Math.floor(remainingTime/60))+':'+new Intl.NumberFormat('fa-IR',{minimumIntegerDigits:2,useGrouping:false}).format(remainingTime%60) : remainingTime;
            
            if (remainingTime <= 0) {
                clearInterval(timerInterval);
                if (sendOtpButton) sendOtpButton.disabled = false;
                if (timerDisplay) timerDisplay.style.display = 'none';
            }
        }, 1000);
    }

    if (verifyOtpButton) {
        verifyOtpButton.addEventListener('click', function () {
            clearUserMessage();
            const phoneNumber = phoneNumberInput.value.trim();
            const otpCodeByUser = otpInput.value.trim();
            
            if (!otpCodeByUser) {
                showUserMessage(readyLoginAjax.error_otp_empty, 'error');
                if (otpInput) otpInput.focus();
                return;
            }

            const otpValidationRegex = new RegExp(`^\\d{${otpExpectedLength}}$`);
            if (!otpValidationRegex.test(otpCodeByUser)) {
                let dynamicOtpErrorMessage = (readyLoginAjax.error_otp_invalid_format || 'فرمت کد تایید صحیح نیست.');
                dynamicOtpErrorMessage += ' (' + otpExpectedLength + ' ' + (readyLoginAjax.digits_text || 'رقمی') + ')';
                showUserMessage(dynamicOtpErrorMessage, 'error');
                
                if (otpInput) {
                    otpInput.focus();
                    otpInput.select();
                }
                return;
            }

            verifyOtpButton.disabled = true;
            verifyOtpButton.textContent = readyLoginAjax.verifying_otp;

            // برای ریدایرکت، باید بدانیم آیا کاربر جدید است یا خیر. این در سمت سرور مشخص می‌شود.
            // جاوااسکریپت یکی از لینک‌های ریدایرکت (مثلاً لینک کلی یا لینک لاگین) را به عنوان پارامتر ارسال می‌کند.
            // سرور تصمیم می‌گیرد که اگر کاربر جدید بود، از ریدایرکت ثبت‌نام (اگر تنظیم شده) استفاده کند.
            const finalRedirectLinkForAjax = formContainer.dataset.redirectUrl; // استفاده از لینک کلی که می‌تواند اولویت‌ها را داشته باشد


            fetch(readyLoginAjax.ajaxurl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: new URLSearchParams({
                    action: 'ready_sms_verify_otp',
                    phone_number: phoneNumber,
                    otp_code: otpCodeByUser,
                    nonce: readyLoginAjax.nonce,
                    redirect_link: finalRedirectLinkForAjax, 
                }),
            })
            .then(response => {
                 if (!response.ok) {
                    return response.json().then(errData => Promise.reject(errData.data || readyLoginAjax.error_general + ' (V' + response.status + ')'));
                }
                return response.json();
            })
            .then(data => {
                verifyOtpButton.disabled = false;
                verifyOtpButton.textContent = bakala ? 'تأیید کد' : readyLoginAjax.verify_otp_text;
                if (data.success && data.data.redirect_url) {
                    showUserMessage('ورود موفقیت آمیز بود. در حال انتقال شما...', 'success');
                    try { sessionStorage.setItem('readysms-login-success', String(Date.now())); } catch (e) { /* Storage can be unavailable in private browser contexts. */ }
                    window.location.href = data.data.redirect_url;
                } else {
                    showUserMessage(data.data || readyLoginAjax.error_general, 'error');
                    if (otpInput) {
                        otpInput.focus();
                        otpInput.select();
                    }
                }
            })
            .catch(errorText => {
                console.error('Verify OTP Fetch Error:', errorText);
                verifyOtpButton.disabled = false;
                verifyOtpButton.textContent = bakala ? 'تأیید کد' : readyLoginAjax.verify_otp_text;
                showUserMessage(typeof errorText === 'string' ? errorText : readyLoginAjax.error_general, 'error');
            });
        });
    }

    if(changePhoneLink && smsStep1Form && smsStep2Form) {
        changePhoneLink.addEventListener('click', function(e) {
            e.preventDefault();
            clearUserMessage();
            clearInterval(timerInterval);
            if (timerDisplay) timerDisplay.style.display = 'none';
            if (sendOtpButton) {
                sendOtpButton.disabled = false;
                sendOtpButton.textContent = readyLoginAjax.send_otp_text;
            }
            if (smsStep2Form) smsStep2Form.style.display = 'none';
            if (smsStep1Form) smsStep1Form.style.display = 'block';
            if(otpInput){otpInput.value='';otpInput.dispatchEvent(new Event('input'));}updateStep(false);
            if (phoneNumberInput) phoneNumberInput.focus();
        });
    }
    
    if (otpInput) {
        otpInput.addEventListener('keypress', function(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                if (verifyOtpButton && !verifyOtpButton.disabled) verifyOtpButton.click();
            }
        });
    }
    if (phoneNumberInput) {
        phoneNumberInput.addEventListener('keypress', function(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                if (sendOtpButton && !sendOtpButton.disabled) sendOtpButton.click();
            }
        });
    }
    });
});
