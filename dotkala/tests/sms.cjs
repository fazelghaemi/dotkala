const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { join } = require('node:path');
const { chromium } = require('playwright');

const fixture = (...args) => execFileSync(process.env.DOTKALA_PHP || 'C:/xampp/php/php.exe', [join(__dirname, 'sms-fixture.php'), ...args], { encoding: 'utf8' });
function waitForAction(page, action) {
    return page.waitForResponse(response => response.url().endsWith('/admin-ajax.php') && (response.request().postData() || '').includes(action));
}

(async () => {
    let browser;
    try {
        const data = JSON.parse(fixture());
        browser = await chromium.launch({
            executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
            headless: true,
        });
        const page = await browser.newPage({ viewport: { width: 390, height: 900 } });
        await page.context().addCookies([{ name: 'dotkala_sms_test', value: data.token, url: 'http://localhost/ifusion/' }]);
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(data.url);
        const form = page.locator('.readysms-form-wrapper:visible');
        assert.match(await form.evaluate(element => getComputedStyle(element).fontFamily), /YekanBakh.*Inter/);
        const [sent] = await Promise.all([
            waitForAction(page, 'ready_sms_send_otp'),
            form.locator('input[name="phone_number"]').fill(data.phone),
        ]);
        const sendResult = await sent.json();
        assert.equal(sendResult.success, true, sendResult.data);
        const otp = fixture('read');
        const persian = otp.replace(/[0-9]/g, digit => '۰۱۲۳۴۵۶۷۸۹'[digit]);
        await form.locator('input[name="otp_code"]').fill(persian);
        const [verified] = await Promise.all([
            waitForAction(page, 'ready_sms_verify_otp'),
            form.locator('#readysms-verify-otp-button').click(),
        ]);
        assert.equal(verified.status(), 200);
        await page.waitForFunction(() => document.body.classList.contains('logged-in'));
        assert.ok((await page.context().cookies()).some(cookie => cookie.name.startsWith('wordpress_logged_in_')));
        assert.deepEqual(errors, []);
        console.log('PASS SMS: real browser form and WordPress AJAX, simulated provider, Persian OTP and native login session');
    } finally {
        try {
            if (browser) await browser.close();
        } finally {
            fixture('cleanup');
        }
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
