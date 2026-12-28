const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const { mkdirSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { join } = require('node:path');

const review = join(tmpdir(), 'dotkala-review');
const routes = ['home', 'faq', 'tracking', 'wishlist', 'compare', 'account', 'cart', 'blog', 'about', 'contact', '404'];

(async () => {
    mkdirSync(review, { recursive: true });
    const browser = await chromium.launch({
        executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
        headless: true,
    });
    try {
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        for (const width of [1440, 390]) {
            await page.setViewportSize({ width, height: 950 });
            for (const route of routes) {
                const suffix = { home: '', 404: 'dotkala-qa-nonexistent-404/' }[route] ?? `dotkala-${route}/`;
                const response = await page.goto(`http://localhost/ifusion/${suffix}`, { waitUntil: 'networkidle' });
                assert.equal(response.status(), route === '404' ? 404 : 200, route);
                assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, `${route} overflow at ${width}px`);
                if (route === 'home') {
                    assert.equal(await page.locator('h1').count(), 1);
                    assert.ok(await page.locator('.dk-service-grid__item').count());
                    assert.equal(await page.locator('.dk-icon:not([data-dk-pack-icon])').count(), 0);
                    const newsletterIcon = page.locator('.dk-newsletter__icon-button .dk-icon[data-dk-pack-icon]');
                    if (await newsletterIcon.count()) {
                        assert.ok((await newsletterIcon.boundingBox()).width >= 20);
                    }
                } else if (route === 'faq') {
                    await page.locator('summary').first().press('Enter');
                    assert.ok(await page.locator('details').first().evaluate(element => element.open));
                } else if (route === 'wishlist' || route === 'compare') {
                    assert.equal(await page.locator(`[data-dk-${route}-page]`).count(), 1);
                } else if (route === 'account') {
                    const login = page.locator('form.woocommerce-form-login:visible, .readysms-wc-login-replacement .readysms-form-wrapper:visible');
                    assert.equal(await login.count(), 1);
                } else if (route === 'tracking') {
                    assert.equal(await page.locator('input[name="orderid"]').count(), 1);
                } else if (route === '404') {
                    assert.equal(await page.locator('main').count(), 1);
                    const layout = page.locator('main .dk-builder-layout--not_found');
                    assert.equal(await layout.locator('h1').count(), 1);
                    assert.equal(await layout.locator('form[role="search"] input[name="s"]').count(), 1);
                }
                await page.screenshot({ path: join(review, `designed-${route}-${width}.png`), fullPage: true });
                console.log('PASS', route, width);
            }
        }
        assert.deepEqual(errors, []);
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
