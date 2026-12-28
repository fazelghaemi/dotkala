const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const { mkdirSync } = require('node:fs');
const { join } = require('node:path');
const { tmpdir } = require('node:os');

const review = join(tmpdir(), 'dotkala-review');
const base = 'http://localhost/ifusion/';
const settings = `${base}wp-admin/admin.php?page=dotkala-settings`;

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
        await page.goto(`${base}wp-login.php`);
        await page.locator('#user_login').fill(process.env.DOTKALA_USER || 'ifusion');
        await page.locator('#user_pass').fill(process.env.DOTKALA_PASSWORD);
        await Promise.all([page.waitForURL('**/wp-admin/**'), page.locator('#wp-submit').click()]);
        await page.goto(settings, { waitUntil: 'networkidle' });
        const routes = await page.evaluate(() => window.dotkalaAdmin.canonicalRoutes);
        assert.ok(routes.length > 0, 'Dotkala lists bundled modules');

        for (const route of routes) {
            const response = await page.goto(`${settings}&module=${route}`, { waitUntil: 'networkidle' });
            assert.equal(response.status(), 200, route);
            assert.equal(await page.locator('.dk-admin-main').count(), 1, route);
            for (const width of [1440, 390]) {
                await page.setViewportSize({ width, height: 950 });
                assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, `${route} overflow at ${width}px`);
                await page.screenshot({ path: join(review, `${route}-${width}.png`), fullPage: true });
                console.log('PASS', route, width);
            }
            assert.deepEqual(errors.splice(0), [], route);
        }
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
