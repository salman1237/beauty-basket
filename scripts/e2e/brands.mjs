// Browser check for F10 (brands index, header Brands panel, brand page tagline/banner/products). See quick_view.mjs for setup.
import { chromium } from 'playwright';
const b = await chromium.launch();
const p = await b.newPage({ viewport: { width: 1280, height: 1000 } });
const errs=[]; p.on('pageerror', e => errs.push(e.message));
await p.goto('http://localhost:8000/en/brands', { waitUntil: 'networkidle' });
console.log('index brand names', (await p.locator('.all-brands .brand-name').allInnerTexts()).map(s=>s.replace(/\s+/g,' ')));
await p.locator('.brands-panel-toggle').click();
console.log('panel brands', (await p.locator('.brands-panel-dropdown li').allInnerTexts()).map(s=>s.replace(/\s+/g,' ')));
await p.screenshot({ path: 'brands.png' });
await p.locator('.brands-panel-dropdown li a').first().click();
await p.waitForLoadState('networkidle'); await p.waitForSelector('.product-card');
console.log('brand page', p.url(), '| tagline', await p.locator('.brand-tagline').innerText(), '| banner', await p.locator('.categories-banner img').count(), '| cards', await p.locator('.product-card').count());
console.log('errors', errs);
await b.close();
