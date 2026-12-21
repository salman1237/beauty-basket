import { chromium } from 'playwright';
const base = 'http://localhost:8000';
const b = await chromium.launch();
const p = await b.newPage();
const errs = []; p.on('pageerror', e => errs.push(String(e)));
await p.goto(base + '/en/products', { waitUntil: 'networkidle' });
const total = await p.locator('.product-card').count();
console.log('cards before', total);
const sizes = await p.$$eval('.facet-size', e => e.map(x => x.textContent.trim()));
console.log('size facets', sizes.join(','));
await p.locator('.facet-size', { hasText: '40' }).first().click();
await p.waitForTimeout(1500);
console.log('cards with size 40', await p.locator('.product-card').count());
console.log('chip shown', await p.locator('.active-filters, .filter-chips').first().textContent().then(t => /Size 40/.test(t)).catch(() => 'chip container not found'));
// colour facet still works alongside
await p.locator('.facet-shade').first().click();
await p.waitForTimeout(1500);
console.log('cards size 40 + first colour', await p.locator('.product-card').count());
// product page: size chart modal + per-size stock
await p.goto(base + '/en/products/urban-runner-sneaker', { waitUntil: 'networkidle' });
await p.click('.size-chart-link');
await p.waitForSelector('#size-chart-modal.show', { timeout: 5000 });
console.log('size chart rows', await p.locator('.size-chart-table tbody tr').count());
await p.waitForTimeout(800);
await p.keyboard.press('Escape');
await p.waitForTimeout(600);
const escClosed = (await p.locator('#size-chart-modal.show').count()) === 0;
console.log('Escape closes modal', escClosed);
if (!escClosed) { await p.click('#size-chart-modal .btn-close'); await p.waitForTimeout(600); }
console.log('modal closed', (await p.locator('#size-chart-modal.show').count()) === 0);
const colours = await p.locator('.variant-custom-selection li.variation-color').count();
let perSize = [];
for (let i = 0; i < colours; i++) {
  await p.locator('.variant-custom-selection li.variation-color').nth(i).click();
  await p.waitForTimeout(300);
  perSize.push(await p.locator('.variant-custom-selection li:not(.variation-color).disabled').count());
}
console.log('out-of-stock sizes per colour', perSize.join(','));
const disabled = await p.$$eval('.variant-custom-selection li.disabled', e => e.length);
console.log('disabled (out-of-stock) swatches/sizes on product page', disabled);
console.log('errors', errs.length ? errs : 'none');
await b.close();
