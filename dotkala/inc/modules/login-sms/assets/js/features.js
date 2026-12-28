// File: assets/js/features.js
// ReadySMS optional features: auto-submit, login popup, profile popup, legacy login.
(function () {
    'use strict';

    var cfg = window.readyLoginAjax || {};

    function onReady(fn) {
        if (document.readyState !== 'loading') { fn(); }
        else { document.addEventListener('DOMContentLoaded', fn); }
    }
    onReady(function () {
        var stamp;try{stamp=Number(sessionStorage.getItem('readysms-login-success'));sessionStorage.removeItem('readysms-login-success');}catch(e){return;}
        if(!stamp||Date.now()-stamp>20000)return;
        var toast=document.createElement('div'),body=document.createElement('div'),title=document.createElement('strong'),text=document.createElement('p'),close=document.createElement('button');
        toast.className='readysms-login-toast';toast.setAttribute('role','status');title.textContent='ورود موفقیت‌آمیز';text.textContent='خوش آمدید! ورود به حساب کاربری با موفقیت انجام شد.';close.type='button';close.setAttribute('aria-label','بستن پیام ورود');close.addEventListener('click',function(){toast.remove();});body.append(title,text);toast.append(body,close);document.body.append(toast);setTimeout(function(){toast.remove();},6000);
    });

    /* =====================================================================
     * Feature 6 — Auto-submit when the mobile number is fully entered
     * =================================================================== */
    onReady(function () {
        if (cfg.auto_submit !== 'yes') { return; }
        document.querySelectorAll('.readysms-form-wrapper[id="readysms-form-container"]').forEach(function (container) {
        var phone = container.querySelector('#readysms-phone-number');
        var sendBtn = container.querySelector('#readysms-send-otp-button');
        if (!phone || !sendBtn) { return; }
        var mode = cfg.country_code_mode || 'iran_only';
        phone.addEventListener('input', function () {
            var v = phone.value.trim();
            var complete = false;
            if (mode === 'iran_only') {
                complete = /^09\d{9}$/.test(v) || /^\+989\d{9}$/.test(v);
            } else {
                complete = /^\+?\d{7,15}$/.test(v) && v.replace(/\D/g, '').length >= 10;
            }
            if (complete && !sendBtn.disabled) {
                sendBtn.click();
            }
        });
        });
    });

    /* =====================================================================
     * Feature 5 — Login popup triggered by #login-popup links
     * =================================================================== */
    onReady(function () {
        // Resolve the overlay lazily (it may be printed later in the footer).
        function getOverlay() {
            return document.getElementById('readysms-login-popup-overlay');
        }

        function openPopup(e) {
            if (e) { e.preventDefault(); }
            var overlay = getOverlay();
            if (!overlay) { return; }
            overlay._returnFocus = document.activeElement;
            overlay.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            var firstInput = overlay.querySelector('input:not([disabled])');
            if (firstInput) { firstInput.focus(); }
        }
        function closePopup() {
            var overlay = getOverlay();
            if (!overlay) { return; }
            overlay.style.display = 'none';
            document.body.style.overflow = '';
            if (overlay._returnFocus && overlay._returnFocus.focus) { overlay._returnFocus.focus(); }
        }

        // Find the nearest ancestor matching a selector, tolerating text nodes
        // and SVG elements that lack .closest().
        function closestMatch(node, selector) {
            while (node && node !== document) {
                if (node.nodeType === 1 && node.matches && node.matches(selector)) {
                    return node;
                }
                node = node.parentNode;
            }
            return null;
        }

        // Delegate clicks on any trigger pointing to #login-popup.
        document.addEventListener('click', function (e) {
            var link = closestMatch(e.target, 'a[href="#login-popup"], [data-readysms-popup], .readysms-open-login');
            if (link) { openPopup(e); }
        });

        // Close interactions are delegated too (overlay may not exist yet).
        document.addEventListener('click', function (e) {
            var overlay = getOverlay();
            if (!overlay) { return; }
            if (closestMatch(e.target, '#readysms-login-popup-overlay .readysms-popup-close')) {
                closePopup();
            } else if (e.target === overlay) {
                closePopup();
            }
        });
        document.addEventListener('keydown', function (e) {
            var overlay = getOverlay();
            if (!overlay || overlay.style.display === 'none') { return; }
            if (e.key === 'Escape') { closePopup(); return; }
            if (e.key !== 'Tab') { return; }
            var items = Array.prototype.slice.call(overlay.querySelectorAll('button:not([disabled]), a[href], input:not([disabled])')).filter(function (item) { return item.getClientRects().length; });
            if (!items.length) { return; }
            var first = items[0];
            var last = items[items.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        });

        // Expose a tiny public API so themes/buttons can open it programmatically.
        window.readysmsOpenLogin = openPopup;
    });

    onReady(function () {
        document.addEventListener('click', function (e) {
            var toggle = e.target.closest && e.target.closest('.readysms-password-toggle');
            if (!toggle) { return; }
            var password = toggle.parentNode.querySelector('input');
            if (!password) { return; }
            var visible = password.type === 'password';
            password.type = visible ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
            toggle.setAttribute('aria-label', visible ? toggle.dataset.hideLabel : toggle.dataset.showLabel);
            password.focus();
        });
    });

    /* =====================================================================
     * Feature 9 — Profile-completion popup
     * =================================================================== */
    onReady(function () {
        var overlay = document.getElementById('readysms-profile-popup-overlay');
        if (!overlay || !window.readysmsProfile) { return; }

        overlay.style.display = 'flex';

        var closeBtn = overlay.querySelector('.readysms-popup-close');
        if (closeBtn) { closeBtn.addEventListener('click', function () { overlay.style.display = 'none'; }); }

        var saveBtn = document.getElementById('readysms-profile-save');
        var msg = document.getElementById('readysms-profile-message');
        if (saveBtn) {
            saveBtn.addEventListener('click', function () {
                var first = document.getElementById('readysms-profile-first-name').value.trim();
                var last = document.getElementById('readysms-profile-last-name').value.trim();
                saveBtn.disabled = true;
                fetch(window.readysmsProfile.ajaxurl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: new URLSearchParams({
                        action: 'readysms_save_profile',
                        first_name: first,
                        last_name: last,
                        nonce: window.readysmsProfile.nonce
                    })
                }).then(function (r) { return r.json(); })
                  .then(function (data) {
                        saveBtn.disabled = false;
                        msg.style.display = 'block';
                        if (data.success) {
                            msg.className = 'readysms-message readysms-success';
                            msg.textContent = data.data.message;
                            setTimeout(function () { overlay.style.display = 'none'; }, 800);
                        } else {
                            msg.className = 'readysms-message readysms-error';
                            msg.textContent = data.data || 'خطا';
                        }
                  }).catch(function () {
                        saveBtn.disabled = false;
                        msg.style.display = 'block';
                        msg.className = 'readysms-message readysms-error';
                        msg.textContent = 'خطا در ارتباط با سرور';
                  });
            });
        }
    });

    /* =====================================================================
     * Feature 4 — Legacy username/password login
     * =================================================================== */
    onReady(function () {
        document.querySelectorAll('.readysms-form-wrapper[id="readysms-form-container"]').forEach(function (container) {
        var btn = container.querySelector('#readysms-legacy-login-button');
        if (!btn) { return; }
        var userEl = container.querySelector('#readysms-legacy-username');
        var passEl = container.querySelector('#readysms-legacy-password');
        var msg = container.querySelector('#readysms-legacy-message');
        var redirect = container && container.dataset.redirectUrl ? container.dataset.redirectUrl : window.location.href;

        function show(text, type) {
            if (text && typeof text === 'object') { text = text.message || 'خطا در ورود'; }
            msg.style.display = 'block';
            msg.className = 'readysms-message ' + (type || 'readysms-error');
            msg.textContent = text;
        }

        btn.addEventListener('click', function () {
            var u = userEl.value.trim(), p = passEl.value;
            if (!u || !p) { show('نام کاربری و رمز عبور را وارد کنید.'); return; }
            btn.disabled = true;
            fetch(cfg.ajaxurl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: new URLSearchParams({
                    action: 'readysms_password_login',
                    username: u,
                    password: p,
                    redirect_link: redirect,
                    nonce: cfg.nonce
                })
            }).then(function (r) { return r.json(); })
              .then(function (data) {
                    btn.disabled = false;
                    if (data.success && data.data.redirect_url) {
                        show('ورود موفقیت آمیز بود. در حال انتقال...', 'readysms-success');
                        window.location.href = data.data.redirect_url;
                    } else {
                        show(data.data || 'خطا در ورود');
                    }
              }).catch(function () {
                    btn.disabled = false;
                    show('خطا در ارتباط با سرور');
              });
        });

        [userEl, passEl].forEach(function (el) {
            if (!el) { return; }
            el.addEventListener('keypress', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); btn.click(); }
            });
        });
        });
    });
})();
