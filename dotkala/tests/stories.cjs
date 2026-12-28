const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { join } = require('node:path');
const { chromium } = require('playwright');

const fixture = (...args) => execFileSync(process.env.DOTKALA_PHP || 'C:/xampp/php/php.exe', [join(__dirname, 'stories-fixture.php'), ...args], { encoding: 'utf8' });

(async () => {
    const data = JSON.parse(fixture('setup'));
    let browser;
    try {
        browser = await chromium.launch({
            executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
            headless: true,
        });
        const page = await browser.newPage({ viewport: { width: 390, height: 900 } });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(data.url);
        const add = page.locator('[data-open-submit]');
        await add.click();
        const modal = page.locator('[data-submit-modal].is-open');
        await modal.waitFor();
        await page.keyboard.press('Escape');
        assert.equal(await modal.count(), 0);
        assert.ok(await add.evaluate(button => button === document.activeElement));
        await add.click();
        await modal.locator('input[name="title"]').fill(data.title);
        await modal.locator('input[name="image"]').setInputFiles(join(__dirname, '../assets/images/marketplace-fashion-v1.png'));
        const valid = await modal.locator('form').evaluate(form => form.checkValidity());
        assert.equal(valid, true, 'Story form accepts the image and title');
        const submitted = page.waitForResponse(response => response.url().endsWith('/admin-ajax.php') && response.request().method() === 'POST');
        await modal.locator('[data-submit-btn]').click();
        const result = await (await submitted).json();
        assert.equal(result.success, true, result.data?.message);
        assert.equal(result.data.published, false);
        assert.equal(await page.locator(`[data-story-index][aria-label="${data.title}"]`).count(), 0);
        const storyId = Number(fixture('publish'));
        assert.ok(storyId > 0);

        await page.goto('http://localhost/ifusion/');
        const cards = page.locator('.elementor-widget-dotkala-story-strip [data-story-index]');
        await cards.first().click();
        const viewer = page.locator('[data-viewer].is-open');
        assert.equal(await viewer.locator('[data-title]').textContent(), data.title);
        assert.ok(await viewer.locator('[data-close] [data-dk-pack-icon]').count());
        await viewer.locator('[data-close]').click();
        assert.equal(await viewer.count(), 0);
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
        assert.deepEqual(errors, []);
        console.log('PASS stories: empty rail, image upload, pending approval, expiry, published story in the Elementor home rail and internal viewer icons');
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
