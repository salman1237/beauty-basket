// Browser check for F13 (home section order). See quick_view.mjs for setup.
import { chromium } from 'playwright';
const b = await chromium.launch();
const p = await b.newPage({ viewport: { width: 1280, height: 900 } });
const errs=[]; p.on('pageerror', e => errs.push(e.message));
await p.goto('http://localhost:8000/en', { waitUntil: 'networkidle' });
await p.waitForSelector('.product-card');
const order = await p.evaluate(() => [...document.querySelectorAll('.bb-hero, .bb-brand-tiles, .bb-new-arrivals, .bb-best-sellers, .bb-category-circles, .bb-best-offer, .bb-popular-brands, .bb-derm, .bb-promo-tiles')].map(e => e.className.split(' ').find(c => c.startsWith('bb-') && c !== 'bb-section')));
console.log('order', order.join(' > '));
console.log('cards', await p.locator('.product-card').count(), 'circles', await p.locator('.bb-circle').count());
await p.screenshot({ path: 'home.png', fullPage: true });
console.log('errors', errs);
await b.close();
