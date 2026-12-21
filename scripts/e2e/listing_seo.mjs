// Browser check for F12: category page SEO text and FAQ accordion. See quick_view.mjs for setup.
import { chromium } from 'playwright';
const b = await chromium.launch();
const p = await b.newPage();
await p.goto('http://localhost:8000/en/categories/serums/products', { waitUntil: 'networkidle' });
console.log('seo text', (await p.locator('.listing-seo-text').innerText()).slice(0, 60));
const q = p.locator('.listing-faq .accordion-button');
console.log('faq items', await q.count());
await q.nth(1).click(); await p.waitForTimeout(500);
console.log('second open', await p.locator('.listing-faq .accordion-collapse.show').count());
await b.close();
