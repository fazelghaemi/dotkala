const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { join } = require('node:path');
const { chromium } = require('playwright');

const base = 'http://localhost/ifusion/';
const fixture = (...args) => execFileSync(process.env.DOTKALA_PHP || 'C:/xampp/php/php.exe', [join(__dirname, 'course-fixture.php'), ...args], { encoding: 'utf8' });

async function login(page, username, password) {
    await page.goto(`${base}wp-login.php`);
    await page.locator('#user_login').fill(username);
    await page.locator('#user_pass').fill(password);
    await Promise.all([page.waitForNavigation(), page.locator('#wp-submit').click()]);
    assert.ok((await page.context().cookies()).some(cookie => cookie.name.startsWith('wordpress_logged_in_')));
}

(async () => {
    let browser;
    try {
        const data = JSON.parse(fixture());
        browser = await chromium.launch({
            executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
            headless: true,
        });
        const admin = await browser.newPage();
        await login(admin, process.env.DOTKALA_USER, process.env.DOTKALA_PASSWORD);
        await admin.goto(data.editor);
        await admin.locator('#nc-add-chapter-top').click();
        await admin.locator('[data-add-lesson]').first().click();
        await admin.locator('[data-field="lessonTitle"]').fill('Private lesson for Dotkala QA');
        await admin.locator('[data-private-toggle]').click();
        const privateContent = 'Dotkala private lesson content for QA';
        await admin.frameLocator('#nc-content-editor_ifr').locator('body').fill(privateContent);
        const saved = admin.waitForResponse(response => response.url().endsWith('/admin-ajax.php') && (response.request().postData() || '').includes('nias_save_curriculum'));
        await admin.locator('#nc-save-all').click();
        const result = await (await saved).json();
        assert.equal(result.success, true, result.data?.message);
        await admin.reload();
        await admin.getByText('Private lesson for Dotkala QA', { exact: true }).first().waitFor();

        const guest = await browser.newPage({ viewport: { width: 390, height: 900 } });
        const errors = [];
        guest.on('pageerror', error => errors.push(error.message));
        const response = await guest.goto(data.player);
        assert.equal(response.status(), 200);
        assert.equal(await guest.locator('body.dk-course-player').count(), 1);
        assert.ok(await guest.locator('.nmc-sa-back [data-dk-pack-icon]').count());
        assert.match(await guest.locator('meta[name="robots"]').getAttribute('content'), /noindex/);
        assert.match(await guest.locator('body').evaluate(body => getComputedStyle(body).fontFamily), /YekanBakh/);
        assert.equal(await guest.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
        const unauthenticated = await guest.locator('main.nmc-sa-page').innerHTML();
        assert.ok(!unauthenticated.includes(privateContent), 'Guests receive no private lesson body');

        await login(guest, data.username, data.password);
        await guest.goto(data.player);
        const enrolled = await guest.locator('main.nmc-sa-page').innerHTML();
        assert.ok(enrolled.includes(privateContent), 'The enrolled buyer receives the private lesson body');
        await guest.getByText('Private lesson for Dotkala QA', { exact: true }).first().waitFor();
        assert.deepEqual(errors, []);
        console.log('PASS course: admin curriculum save, focused Dotkala player, enrolled lesson access and responsive typography');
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
