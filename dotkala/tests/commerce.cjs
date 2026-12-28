/* Local integration: real WooCommerce session, block hydration, quantity and removal. */
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const assert = require('assert/strict');
const php = process.env.DOTKALA_PHP || 'C:/xampp/php/php.exe';
const fixture = path.join(__dirname, 'commerce-fixture.php');
let browser;
let created = false;
(async () => {
  const data = JSON.parse(execFileSync(php, [fixture], { encoding: 'utf8' }));
  created = true;
  try {
    browser = await chromium.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    for (const width of [1440, 390]) {
      await page.setViewportSize({ width, height: 950 });
      await page.goto('http://localhost/ifusion/', { waitUntil: 'networkidle' });
      await page.getByText(data.name, { exact: true }).first().waitFor();
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, 'Homepage overflow');
    }
    for (const list of ['wishlist', 'compare']) {
      const toggle = page.locator('button.dk-' + list + '[data-product-id="' + data.id + '"]').first();
      await toggle.click();
      assert.equal(await toggle.getAttribute('aria-pressed'), 'true');
      await page.goto(data[list + '_url'], { waitUntil: 'networkidle' });
      await page.locator('#dk-' + list + '-root').getByText(data.name, { exact: true }).first().waitFor();
      await page.reload({ waitUntil: 'networkidle' });
      await page.locator('#dk-' + list + '-root').getByText(data.name, { exact: true }).first().waitFor();
      await page.goto('http://localhost/ifusion/', { waitUntil: 'networkidle' });
    }
    await page.locator('[data-dk-search-toggle]').click();
    await page.locator('[data-dk-live-search]').fill(data.name);
    await page.locator('[data-dk-search-results]').getByText(data.name, { exact: true }).first().waitFor();
    await page.locator('button[data-dk-close-search]').click();
    await page.locator('button.dk-quick-view[data-product-id="' + data.variable_id + '"]:visible').first().click();
    await page.locator('.dk-modal select[name="attribute_size"]').selectOption('Small');
    await page.waitForFunction(() => {
      const button = document.querySelector('.dk-modal .single_add_to_cart_button');
      return button && !button.classList.contains('disabled');
    });
    await page.locator('.dk-modal .dk-quick-view__link').click();
    await page.waitForLoadState('networkidle');
    assert.equal(new URL(page.url()).pathname, new URL(data.variable_url).pathname, 'Quick-view details link navigates');
    await page.goto(data.url, { waitUntil: 'networkidle' });
    assert.equal(await page.locator('.single_add_to_cart_button').count(), 1);
    await page.goto(data.cart + '?add-to-cart=' + data.id, { waitUntil: 'networkidle' });
    // networkidle can precede React hydration: wait for the actual cart line.
    await page.locator('.wc-block-cart-item__product').getByText(data.name, { exact: true }).waitFor();
    const quantity = page.locator('.wc-block-components-quantity-selector__input');
    assert.equal(await quantity.inputValue(), '1');
    const quantitySaved = page.waitForResponse(response => response.ok() && response.request().method() === 'POST' && (response.url().includes('/cart/update-item') || response.url().includes('/wc/store/v1/batch')));
    await page.locator('.wc-block-components-quantity-selector__button--plus').click();
    await quantitySaved;
    await page.waitForFunction(() => document.querySelector('.wc-block-components-quantity-selector__input')?.value === '2');
    await page.goto(data.checkout, { waitUntil: 'networkidle' });
    await page.locator('.wc-block-components-order-summary-item__description').getByText(data.name, { exact: true }).waitFor();
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, 'Checkout overflow');
    await page.goto(data.cart, { waitUntil: 'networkidle' });
    await page.locator('.wc-block-cart-item__remove-link').click();
    await page.waitForFunction(() => !document.querySelector('.wc-block-cart-item__product'));
    await page.goto(data.unavailable_url, { waitUntil: 'networkidle' });
    assert.equal(await page.locator('.single_add_to_cart_button').count(), 0, 'Unavailable product cannot be purchased');
    await page.goto(data.variable_url, { waitUntil: 'networkidle' });
    const variationButton = page.locator('.single_add_to_cart_button');
    assert.ok((await variationButton.getAttribute('class')).includes('disabled'), 'Variation requires a selection');
    await page.locator('select[name="attribute_size"]').selectOption('Large');
    await page.waitForFunction(() => document.querySelector('input.variation_id')?.value > 0);
    await page.waitForFunction(() => !document.querySelector('.single_add_to_cart_button')?.classList.contains('disabled'));
    assert.ok(!(await variationButton.getAttribute('class')).includes('disabled'), 'Selection enables purchase');
    await variationButton.click();
    await page.waitForLoadState('networkidle');
    await page.goto(data.cart, { waitUntil: 'networkidle' });
    await page.locator('.wc-block-cart-item__product').getByText('Dotkala variable test product', { exact: true }).waitFor();
    assert.ok((await page.locator('.wc-block-cart-item__product').innerText()).includes('Large'), 'Chosen variation reaches cart');
    if (data.elementor_url) {
      for (const width of [1440, 390]) {
        await page.setViewportSize({ width, height: 950 });
        await page.goto(data.elementor_url, { waitUntil: 'networkidle' });
        assert.equal(await page.locator('[data-widget_type^="dotkala-"]').count(), 6, 'Elementor widgets render');
        assert.deepEqual(await page.locator('.dk-e-hero').evaluate(el => {
          const style = getComputedStyle(el);
          return [style.backgroundColor, style.backgroundImage];
        }), ['rgb(250, 250, 250)', 'none'], 'Elementor background control takes precedence');
        assert.deepEqual(await page.locator('.dk-e-hero__button--primary').evaluate(el => {
          const style = getComputedStyle(el);
          return [style.height, style.borderRadius, style.fontSize, style.fontWeight];
        }), ['40px', '12px', '14px', '450'], 'Hero button follows Sorkhab');
        assert.equal(await page.locator('.woocommerce-product-search button[type="submit"]').first().evaluate(el => getComputedStyle(el).height), '40px');
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, 'Elementor page overflow at ' + width);
        await page.screenshot({ path: require('os').tmpdir() + '/dotkala-review/elementor-' + width + '.png', fullPage: true });
      }
    }
    assert.deepEqual(errors, [], 'Browser runtime errors');
    console.log('PASS: responsive catalog, search, wishlist/compare persistence, quick view, variable/unavailable product, block cart quantity/checkout/removal and Elementor fixture if installed. No order placed.');
  } finally {
    if (browser) await browser.close();
    if (created) execFileSync(php, [fixture, 'cleanup']);
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
