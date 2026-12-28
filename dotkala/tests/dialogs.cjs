const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const assert = require('assert/strict');
const php = process.env.DOTKALA_PHP || 'C:/xampp/php/php.exe';
const fixture = path.join(__dirname, 'commerce-fixture.php');
(async () => {
  const data = JSON.parse(execFileSync(php, [fixture], { encoding: 'utf8' }));
  let browser;
  try {
    browser = await chromium.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
    const page = await browser.newPage({ viewport: { width: 390, height: 950 } });
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    await page.goto('http://localhost/ifusion/', { waitUntil: 'networkidle' });
    async function verifyTrap(panelSelector) {
      const panel = page.locator(panelSelector);
      const items = panel.locator('a[href],button,input,select,textarea,[tabindex]');
      const indexes = await items.evaluateAll(nodes => nodes.map((el, i) => ({ el, i })).filter(({el}) => el.tabIndex >= 0 && !el.matches(':disabled') && el.getClientRects().length && getComputedStyle(el).visibility !== 'hidden').map(x => x.i));
      assert.ok(indexes.length > 0);
      const first = items.nth(indexes[0]), last = items.nth(indexes[indexes.length - 1]);
      await first.focus(); await page.keyboard.press('Shift+Tab');
      assert.ok(await last.evaluate(el => el === document.activeElement), 'Backward focus wraps');
      await last.focus(); await page.keyboard.press('Tab');
      assert.ok(await first.evaluate(el => el === document.activeElement), 'Forward focus wraps');
    }
    for (const [trigger, panel] of [
      ['[data-dk-search-toggle]', '.dk-search-overlay__panel'],
      ['[data-dk-cart-toggle]', '#dk-cart-drawer .dk-drawer__panel'],
      ['[data-dk-mobile-toggle]', '#dk-mobile-drawer .dk-drawer__panel']
    ]) {
      const button = page.locator(trigger);
      await button.focus(); await page.keyboard.press('Enter');
      await page.locator(panel).waitFor({ state: 'visible' });
      if (trigger.includes('search')) await page.waitForFunction(() => document.activeElement?.id === 'dk-search-input');
      await verifyTrap(panel);
      await page.keyboard.press('Escape');
      assert.equal(await button.getAttribute('aria-expanded'), 'false');
      assert.ok(await button.evaluate(el => el === document.activeElement), 'Focus returns to opener');
      assert.equal(await page.locator('body').evaluate(el => el.classList.contains('dk-no-scroll')), false);
    }
    const quickView = page.locator('button.dk-quick-view[data-product-id="' + data.id + '"]').first();
    await quickView.focus(); await page.keyboard.press('Enter');
    await page.locator('.dk-modal .dk-quick-view__title').waitFor();
    await verifyTrap('.dk-modal__dialog');
    await page.keyboard.press('Escape');
    assert.ok(await quickView.evaluate(el => el === document.activeElement), 'Quick view preserves opener across loading/content replacement');
    // Delay a real response to check cancellation, without substituting server data.
    await page.route('**/products/*/quick-view', async route => {
      try { const response = await route.fetch(); await new Promise(r => setTimeout(r, 500)); await route.fulfill({ response }); } catch (_) {}
    });
    await quickView.focus(); await page.keyboard.press('Enter');
    await page.keyboard.press('Escape');
    await page.waitForTimeout(800);
    assert.equal(await page.locator('.dk-modal').getAttribute('aria-hidden'), 'true', 'Cancelled request cannot reopen modal');
    await page.route('**/dotkala/v1/search*', async route => {
      try { const response = await route.fetch(); await new Promise(r => setTimeout(r, 500)); await route.fulfill({ response }); } catch (_) {}
    });
    await page.locator('[data-dk-search-toggle]').click();
    await page.locator('[data-dk-live-search]').fill(data.name);
    await page.waitForTimeout(350);
    await page.locator('[data-dk-live-search]').fill('');
    await page.waitForTimeout(800);
    assert.equal(await page.locator('[data-dk-search-results]').innerText(), '', 'Cleared query cannot receive stale results');
    await page.keyboard.press('Escape');
    assert.deepEqual(errors, []);
    console.log('PASS: dialog keyboard loops, Escape, focus return, scroll unlock, quick-view cancellation and stale search prevention.');
  } finally {
    if (browser) await browser.close();
    execFileSync(php, [fixture, 'cleanup']);
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
