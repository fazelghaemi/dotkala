const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const assert = require('assert/strict');
const php = process.env.DOTKALA_PHP || 'C:/xampp/php/php.exe';
const fixtures = path.join(__dirname, 'commerce-fixture.php');
const checkoutFixture = path.join(__dirname, 'checkout-fixture.php');
(async () => {
  const product = JSON.parse(execFileSync(php, [fixtures], { encoding: 'utf8' }));
  let browser, checkoutReady = false;
  try {
    const mode = process.env.DOTKALA_SHIPPING_CHECKOUT ? 'setup-shipping' : (process.env.DOTKALA_CUSTOMER_CHECKOUT ? 'setup-account' : 'setup');
    const data = JSON.parse(execFileSync(php, [checkoutFixture, mode], { encoding: 'utf8' }));
    checkoutReady = true;
    browser = await chromium.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
    const context = await browser.newContext({ viewport: { width: 390, height: 950 } });
    await context.addCookies([{ name: 'dotkala_checkout_test', value: data.token, url: 'http://localhost/ifusion/' }]);
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    if (data.customer_id) {
      await page.goto('http://localhost/ifusion/wp-login.php');
      await page.locator('#user_login').fill(data.username);
      await page.locator('#user_pass').fill(data.password);
      await page.locator('#wp-submit').click();
      await page.waitForLoadState('networkidle');
    }
    await page.goto(product.cart + '?add-to-cart=' + product.id, { waitUntil: 'networkidle' });
    await page.locator('.wc-block-cart-item__product').getByText(product.name, { exact: true }).waitFor();
    // Apply the real restricted coupon through the documented Store API.
    const couponResult = await page.evaluate(async code => {
      const base = '/ifusion/wp-json/wc/store/v1/cart';
      const auth = { 'X-WP-Nonce': window.dotkalaData.nonce };
      const cart = await fetch(base, { credentials: 'same-origin', headers: auth });
      const response = await fetch(base + '/apply-coupon', { method: 'POST', credentials: 'same-origin', headers: { ...auth, 'Content-Type': 'application/json', 'Nonce': cart.headers.get('Nonce') }, body: JSON.stringify({ code }) });
      return { status: response.status, body: await response.json() };
    }, data.coupon);
    assert.equal(couponResult.status, 200, JSON.stringify(couponResult.body));
    if (!data.shipping) assert.equal(Number(couponResult.body.totals.total_price), 0);
    await page.goto(product.checkout, { waitUntil: 'networkidle' });
    const address = data.shipping ? 'shipping' : 'billing';
    for (const id of ['email', address + '-first_name', address + '-country']) {
      assert.deepEqual(await page.locator('#' + id).evaluate(el => {
        const style = getComputedStyle(el); return [style.height, style.borderRadius, style.fontWeight];
      }), ['40px', '8px', '325'], id + ' follows Sorkhab input dimensions');
    }
    assert.equal(await page.locator('.seenav:visible').count(), 0, 'Navigation does not cover checkout fields');
    await page.locator('#email').fill('dotkala-checkout@example.invalid');
    await page.locator('#' + address + '-first_name').fill('Dotkala');
    await page.locator('#' + address + '-last_name').fill('Test');
    await page.locator('#' + address + '-country').selectOption('IR');
    await page.locator('#' + address + '-address_1').fill('Test address 1');
    await page.locator('#' + address + '-city').fill('Tehran');
    await page.locator('#' + address + '-state').selectOption('THR');
    await page.locator('#' + address + '-postcode').fill('1234567891');
    const phone = page.locator('#' + address + '-phone');
    if (await phone.count()) await phone.fill('09120000000');
    const terms = page.locator('.wc-block-checkout__terms input[type="checkbox"]');
    if (await terms.count()) await terms.check();
    if (data.shipping) {
      for (const [rate, expected] of [[data.flat_rate, 25000], [data.free_rate, 0]]) {
        const option = page.locator('input[type="radio"][value="' + rate + '"]');
        await option.waitFor();
        if (!(await option.isChecked())) {
          const saved = page.waitForResponse(response => response.ok() && response.request().method() === 'POST' && (response.url().includes('/cart/select-shipping-rate') || response.url().includes('/wc/store/v1/batch')));
          await option.check();
          await saved;
        }
        const totals = await page.evaluate(async () => {
          const response = await fetch('/ifusion/wp-json/wc/store/v1/cart', { credentials: 'same-origin', headers: { 'X-WP-Nonce': window.dotkalaData.nonce } });
          return (await response.json()).totals;
        });
        assert.equal(Number(totals.total_shipping), expected * 10 ** totals.currency_minor_unit, 'Selected shipping cost is persisted');
      }
    }
    const noteToggle = page.getByRole('checkbox', { name: /یادداشتی/ });
    await noteToggle.check();
    assert.deepEqual(await noteToggle.evaluate(el => { const s = getComputedStyle(el); return [s.width, s.height, s.borderRadius, s.backgroundImage !== 'none']; }), ['16px', '16px', '4px', true]);
    await noteToggle.uncheck();
    await page.locator('.wc-block-components-order-summary-item__description').getByText(product.name, { exact: true }).waitFor();
    await page.waitForFunction(() => {
      const button = document.querySelector('.wc-block-components-checkout-place-order-button');
      return button && !button.disabled && button.getAttribute('aria-disabled') !== 'true';
    });
    assert.deepEqual(await page.locator('.wc-block-components-checkout-place-order-button').evaluate(el => { const s = getComputedStyle(el); return [s.height, s.borderRadius, s.fontWeight]; }), ['40px', '12px', '450']);
    await page.screenshot({ path: require('os').tmpdir() + '/dotkala-review/checkout-' + (data.customer_id ? 'customer' : 'guest') + '.png', fullPage: true });
    await page.locator('.wc-block-components-checkout-place-order-button').click();
    await page.waitForURL(/order-received/, { timeout: 30000 });
    await page.screenshot({ path: require('os').tmpdir() + '/dotkala-review/confirmation-' + (data.customer_id ? 'customer' : 'guest') + '.png', fullPage: true });
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, 'Confirmation page fits mobile');
    const order = JSON.parse(execFileSync(php, [checkoutFixture, 'inspect'], { encoding: 'utf8' }));
    assert.ok(order.id > 0);
    assert.deepEqual(errors, []);
    console.log('PASS: real ' + (data.customer_id ? 'customer' : 'guest') + ' checkout, restricted coupon, free order submission and confirmation; no gateway; WordPress mail/HTTP suppressed for test requests.');
  } finally {
    if (browser) await browser.close();
    if (checkoutReady) execFileSync(php, [checkoutFixture, 'cleanup']);
    execFileSync(php, [fixtures, 'cleanup']);
  }
})().catch(e => { console.error(e); process.exitCode = 1; });
