const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const assert = require('assert/strict');
const fixture = path.join(__dirname, 'commerce-fixture.php');
const php = process.env.DOTKALA_PHP || 'C:/xampp/php/php.exe';
(async () => {
 const data = JSON.parse(execFileSync(php, [fixture], { encoding: 'utf8' }));
 let browser;
 try {
  browser = await chromium.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
  const page = await browser.newPage();
  const errors = [];
  page.on('pageerror', e => errors.push(e.message));
  for (const width of [1440, 768, 390]) {
   await page.setViewportSize({ width, height: 1000 });
   const response = await page.goto('http://localhost/ifusion/', { waitUntil: 'networkidle' });
   assert.equal(response.status(), 200);
   assert.equal(await page.locator('.dk-header--marketplace').count(), 1);
   assert.equal(await page.locator('h1').count(), 1);
   assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, 'Document overflow at ' + width);
   assert.equal(await page.locator('[data-dk-market-slide]').count(), 2);
   assert.ok(await page.locator('.dk-market-stories>a').count() > 1);
   assert.ok(await page.locator('.dk-market-rail').count() >= 2);
   const badImages = await page.locator('.dk-market-stories__ring img').evaluateAll(images => images.filter(el => Math.abs(el.getBoundingClientRect().width - el.getBoundingClientRect().height) > 1).length);
   assert.equal(badImages, 0, 'Story thumbnails stay square');
   const buttons = page.locator('[data-dk-slide-to]');
   await buttons.nth(1).click();
   assert.equal(await page.locator('[data-dk-market-slide]').nth(0).isVisible(), false);
   assert.equal(await buttons.nth(1).getAttribute('aria-pressed'), 'true');
   await page.keyboard.press('ArrowRight');
   assert.equal(await buttons.nth(0).getAttribute('aria-pressed'), 'true');
  }
  await page.setViewportSize({ width: 1440, height: 1000 });
  const categories = page.locator('[data-dk-market-categories]');
  await categories.click();
  assert.equal(await page.locator('#dk-market-categories').isVisible(), true);
  await page.keyboard.press('Escape');
  assert.equal(await categories.getAttribute('aria-expanded'), 'false');
  await page.locator('[data-dk-header-search]').fill(data.name);
  await page.locator('[data-dk-header-results]').getByText(data.name, { exact: true }).waitFor();
  await page.locator('[data-dk-header-search]').fill('');
  assert.equal(await page.locator('[data-dk-header-results]').isVisible(), false);
  const add = page.locator('.dk-card__cart a[data-product_id="' + data.id + '"]').first();
  await add.click();
  await page.waitForFunction(() => document.querySelector('.dk-cart-count')?.textContent.trim() === '1');
  await page.locator('[data-dk-cart-toggle]').click();
  await page.locator('.dk-mini-cart-inner').getByText(data.name, { exact: true }).waitFor();
  await page.keyboard.press('Escape');
  assert.deepEqual(errors, []);
  console.log('PASS: marketplace layouts at 1440/768/390, circular stories, banner navigation, categories, inline search, real AJAX cart and mini cart.');
 } finally {
  if (browser) await browser.close();
  execFileSync(php, [fixture, 'cleanup']);
 }
})().catch(e => { console.error(e); process.exitCode = 1; });
