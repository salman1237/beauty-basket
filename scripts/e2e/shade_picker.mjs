// Browser check for F06 (shade picker on the product page). See quick_view.mjs for setup.
import { chromium } from 'playwright';
const b = await chromium.launch();
const p = await b.newPage({ viewport: { width: 1280, height: 1000 } });
await p.goto('http://localhost:8000/en/products/matte-lip-crayon', { waitUntil: 'networkidle' });
console.log((await p.locator('.all-variants').first().innerText()));
console.log('disabled', await p.locator('.custom-selection li.disabled').count(), 'of', await p.locator('.custom-selection li').count());
const before = await p.locator('.product-gallery img, .gallery-preview img, .base-image-slider img').first().getAttribute('src').catch(()=>null);
await p.locator('.custom-selection li').nth(2).click();
await p.waitForTimeout(800);
console.log('label', await p.locator('.variation-label').first().innerText());
const imgs = await p.locator('img[src*="/storage/demo/"]').evaluateAll(a => a.map(i => i.src.split('/').pop()));
console.log(imgs.slice(0,6).join(','));
console.log('titles', await p.locator('.custom-selection li').evaluateAll(a => a.map(i => i.title)));
await p.screenshot({ path: 'pdp2.png' });
await b.close();
