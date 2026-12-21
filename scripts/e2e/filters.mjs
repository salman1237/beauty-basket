// Browser check for F11 (facets, chips, clear filters, result count, sort). See quick_view.mjs for setup.
import { chromium } from 'playwright';
const b = await chromium.launch();
const p = await b.newPage({ viewport: { width: 1400, height: 1200 } });
const errs=[]; p.on('pageerror', e => errs.push(e.message));
await p.goto('http://localhost:8000/en/products', { waitUntil: 'networkidle' });
await p.waitForSelector('.product-card');
const count = async () => (await p.locator('.result-count').innerText()).trim();
console.log('initial', await count(), '| sections', (await p.locator('.filter-section h6').allInnerTexts()).join(', '));
// brand filter
await p.locator('label:has-text("Glowdora")').click(); await p.waitForTimeout(1200);
console.log('after brand Glowdora', await count(), '| chips', await p.locator('.filter-chip').allInnerTexts());
// rating
await p.locator('.facet-list a:has-text("& up")').nth(0).click(); await p.waitForTimeout(1200);
console.log('after rating 4+', await count(), '| chips', (await p.locator('.filter-chip').allInnerTexts()).map(s=>s.trim()));
// remove brand chip
await p.locator('.filter-chip').first().click(); await p.waitForTimeout(1200);
console.log('after removing a chip', await count());
// drop the rating filter again, then shade
await p.locator('.filter-chip:has-text("4")').click(); await p.waitForTimeout(1200);
await p.locator('.facet-shade').first().click(); await p.waitForTimeout(1200);
console.log('after shade', await count(), '| chips', (await p.locator('.filter-chip').allInnerTexts()).map(s=>s.trim()));
// skin concern attribute filter present?
console.log('attribute sections', (await p.locator('.filter-section h6').allInnerTexts()).filter(t => /Skin|Finish|Gender|Origin/.test(t)));
await p.screenshot({ path: 'filters.png' });
await p.locator('.filter-clear').click(); await p.waitForTimeout(1200);
console.log('after clear', await count(), '| chips', await p.locator('.filter-chip').count());
// sort
await p.locator('.sorting-bar .dropdown-toggle').first().click();
console.log('sort options', (await p.locator('.sorting-bar .dropdown-menu').first().innerText()).replace(/\s+/g,' '));
console.log('errors', errs);
await b.close();
