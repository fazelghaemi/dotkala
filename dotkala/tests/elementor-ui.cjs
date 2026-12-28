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
    assert.ok(data.elementor_url, 'Elementor must be installed for this test');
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
    console.log('PASS: Elementor widgets, background control, Sorkhab button dimensions and responsive layouts.');
  } finally {
    if (browser) await browser.close();
    if (created) execFileSync(php, [fixture, 'cleanup']);
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
