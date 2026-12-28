const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');

const php = process.env.DOTKALA_PHP || 'C:/xampp/php/php.exe';
const fixture = require('node:path').join(__dirname, 'commerce-fixture.php');
const runFixture = (...args) => execFileSync(php, [fixture, ...args], { encoding: 'utf8' });

async function submit(page, action) {
    await Promise.all([
        page.waitForNavigation(),
        page.locator(`[name="dk_saved_cart"][value^="${action}:"]`).click(),
    ]);
}

(async () => {
    const data = JSON.parse(runFixture('saved-cart'));
    let browser;
    try {
        browser = await chromium.launch({
            executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
            headless: true,
        });
        const page = await browser.newPage({ viewport: { width: 390, height: 900 } });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        const cartLine = page.locator('.wc-block-cart-item__product').filter({ hasText: 'Dotkala variable test product' });
        const list = page.locator('.dk-saved-cart');
        await page.goto(data.cart + '?add-to-cart=' + data.small_variation_id + '&quantity=2');
        await cartLine.waitFor();
        await page.goto(data.cart);
        assert.match(await cartLine.innerText(), /Small/);
        const nonce = await page.locator('[name="_dk_saved_cart_nonce"]').inputValue();
        const command = await page.locator('[value^="save:"]').getAttribute('value');
        const rejected = await page.request.post(data.cart, { form: { dk_saved_cart: command } });
        assert.equal(rejected.status(), 403);
        const another = await browser.newPage();
        await another.goto(data.cart + '?add-to-cart=' + data.small_variation_id + '&quantity=2');
        const isolated = await another.request.post(data.cart, {
            form: { dk_saved_cart: command, _dk_saved_cart_nonce: nonce },
        });
        assert.equal(isolated.status(), 403);
        await another.close();

        assert.equal(await list.locator('.dk-icon:not([data-dk-pack-icon])').count(), 0);
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
        await submit(page, 'save');
        await list.locator('[value^="restore:"]').waitFor();
        await cartLine.waitFor({ state: 'detached' });
        await page.reload();
        assert.match(await list.innerText(), /Small/);
        assert.equal(await list.locator('.dk-saved-cart__quantity').count(), 1);
        runFixture('saved-cart-stock', '1');
        await submit(page, 'restore');
        await list.locator('[value^="restore:"]').waitFor();
        assert.equal(await cartLine.count(), 0);
        runFixture('saved-cart-stock', '5');
        await submit(page, 'restore');
        await cartLine.waitFor();
        assert.match(await cartLine.innerText(), /Small/);
        assert.equal(await page.locator('.wc-block-components-quantity-selector__input').inputValue(), '2');
        assert.equal(await list.locator('[value^="restore:"]').count(), 0);
        await page.locator('.wc-block-cart-item__remove-link').click();
        await list.waitFor({ state: 'hidden' });
        await page.goto(data.cart + '?add-to-cart=' + data.small_variation_id + '&quantity=2');
        console.log('PASS block cart: variation and quantity, stock rejection, reload and session isolation');

        runFixture('saved-cart-classic');
        await page.goto(data.saved_cart_classic_url);
        await page.locator('.woocommerce-cart-form').waitFor();
        await submit(page, 'save');
        await list.locator('[value^="restore:"]').waitFor();
        assert.equal(await page.locator('.woocommerce-cart-form').count(), 0);
        await submit(page, 'restore');
        await page.locator('.woocommerce-cart-form').waitFor();
        assert.equal(await page.locator('.woocommerce-cart-form input.qty').inputValue(), '2');
        await submit(page, 'save');
        await submit(page, 'delete');
        assert.equal(await list.count(), 0);
        assert.deepEqual(errors, []);
        console.log('PASS classic cart: save final item, restore and delete');
    } finally {
        try {
            if (browser) await browser.close();
        } finally {
            runFixture('cleanup');
        }
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
