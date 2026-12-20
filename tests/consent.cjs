/**
 * Copyright 2026 Tecnoacquisti.com
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 */
// Run locally with Playwright, Chromium and the sibling banner checkout.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const read = (file) => fs.readFileSync(path.resolve(__dirname, file), 'utf8');
const banner = '../../artcokiechoicespro/views';
const template = (name) => read(`${banner}/templates/hook/${name}.tpl`);
const categories = ['necessary', 'analytics', 'media'].map((key) => ({
  key, label: key, required: key === 'necessary', google: [], microsoft: [],
}));
const config = {
  categories, version: '1', fonts: {}, media: { rules: { 'youtube.com': 'Video' } },
  reject: 'Reject', accept: 'Accept', notice: 'Choose', measurement: '',
};

const widget = process.argv[2] ? fs.readFileSync(process.argv[2], 'utf8') : `
  <template data-feedaty-pending="DUMMY"><div class="feedaty_widget" data-type="product"
    data-variant="test" data-sku="123"></div></template>`;

function html() {
  const tracking = template('tracking')
    .replace(/\{include file='[^']+\/(media|fonts)\.tpl'\}/g, (_, name) => template(name))
    .replace(/\{\*[\s\S]*?\*\}|\{\/?literal\}/g, '')
    .replace(/\{\$art_tracking[^}]*\}/g, Buffer.from(JSON.stringify(config)).toString('base64'));
  return `<!DOCTYPE html><head>${tracking}</head><body>
    ${widget}
    <script>${read(`${banner}/js/cookiechoices-consentmode.js`)}</script>
    <script>
      window.cookieChoices.showBanner(${JSON.stringify(config)});
      window.handlers = {};
      window.prestashop = { on(name, fn) { window.handlers[name] = fn; } };
    </script>
    <script>${read('../views/js/feedaty-consent.js')}</script></body>`;
}

async function test() {
  const browser = await chromium.launch();
  try {
    const page = await browser.newPage();
    page.setDefaultTimeout(4000);
    const requests = [];
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    const shop = 'https://shop.test/';
    const sdk = 'https://widget.feedaty.com/v3.0.0/js/2021/DUMMY/feedaty.min.js';
    await page.route('**/*', (route) => {
      const url = route.request().url();
      if (url === shop) return route.fulfill({ contentType: 'text/html', body: html() });
      requests.push(url);
      if (url !== sdk) return route.abort();
      return route.fulfill({
        contentType: 'application/javascript',
        body: `window.calls = 0;
          window.FeedatyWidget = { init() { window.calls += 1; } };
          window.FeedatyWidget.init();`,
      });
    });
    const checkBlocked = async (count) => {
      await page.waitForTimeout(650);
      assert.deepEqual(errors, []);
      assert.deepEqual(requests, Array(count).fill(sdk));
      assert.equal(await page.locator('.feedaty_widget').count(), 0);
    };
    await page.goto(shop);
    await checkBlocked(0);
    await page.getByRole('link', { name: 'Reject', exact: true }).click();
    await page.reload();
    await page.evaluate(() => window.artCookieTracking.update({ analytics: true }));
    await checkBlocked(0);
    await page.evaluate(() => window.cookieChoices.acceptMedia());
    await page.waitForFunction(() => window.calls === 1);
    await page.evaluate(() => document.body.append(document.querySelector('template').cloneNode(true)));
    await page.waitForFunction(() => window.calls === 2);
    assert.equal(await page.locator('.feedaty_widget').count(), 2);
    await page.evaluate(() => window.handlers.updatedProduct({}));
    assert.equal(await page.evaluate(() => window.calls), 3);
    await page.reload();
    await page.waitForFunction(() => window.calls === 1);
    await Promise.all([
      page.waitForEvent('load'),
      page.evaluate(() => window.cookieChoices._rejectLinkClick()),
    ]);
    await checkBlocked(2);
    await page.evaluate(() => { window.artCookieMedia = { blocked() { throw Error(); } }; });
    await checkBlocked(2);
    await page.evaluate(() => { delete window.artCookieMedia; });
    await checkBlocked(2);
    await page.reload();
    await page.evaluate(() => window.cookieChoices.acceptMedia());
    await page.waitForFunction(() => window.calls === 1);
    config.version = '2';
    await page.reload();
    await checkBlocked(3);
    console.log('Consent checks passed');
  } finally {
    await browser.close();
  }
}

test().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
