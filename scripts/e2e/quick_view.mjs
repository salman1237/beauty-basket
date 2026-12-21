// Browser check for F05 (card CTA + quick view). Needs: npm i playwright && npx playwright install chromium (not a project dependency),
// the app on http://localhost:8000 and php artisan beauty-basket:demo.  Run: node scripts/e2e/quick_view.mjs
import { chromium } from 'playwright';
const b = await chromium.launch();
const p = await b.newPage({ viewport: { width: 1280, height: 900 } });
const errs = [];
p.on('pageerror', e => errs.push('pageerror: ' + e.message));
p.on('console', m => { if (m.type() === 'error') errs.push('console: ' + m.text()); });
await p.goto('http://localhost:8000/en/products', { waitUntil: 'networkidle' });
await p.waitForSelector('.product-card');
const cards = await p.locator('.product-card').count();
const preview = p.locator('.btn-preview-options').first();
console.log('cards', cards, 'preview buttons', await p.locator('.btn-preview-options').count());
await preview.click();
await p.waitForSelector('.quick-view-value');
const sw = await p.locator('.quick-view-value.swatch').count();
const img1 = await p.locator('.quick-view-image img').getAttribute('src');
await p.locator('.quick-view-value.swatch').nth(1).click();
const img2 = await p.locator('.quick-view-image img').getAttribute('src');
console.log('swatches', sw, 'image swapped', img1 !== img2, img2);
await p.locator('.quick-view .btn-primary').click();
await p.waitForTimeout(1500);
console.log('cart qty badge', await p.locator('.mini-bag-count').innerText());
console.log('badges', await p.locator('.product-badge .badge').allInnerTexts());
await p.screenshot({ path: 'qv.png' });
console.log('errors', JSON.stringify(errs.slice(0, 5)));
await b.close();
