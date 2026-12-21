import { chromium } from 'playwright';
import fs from 'fs';
const base = 'http://localhost:8000';
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');
fs.writeFileSync('/tmp/bb-review.png', png);
const b = await chromium.launch();
const p = await b.newPage();
const errs = [];
p.on('pageerror', e => errs.push(String(e)));
await p.goto(base + '/en/products/vitamin-c-serum', { waitUntil: 'networkidle' });
await p.click('a[href="#reviews"]');
await p.waitForSelector('.review-histogram', { state: 'visible' });
const rows = await p.$$eval('.histogram-row', r => r.map(x => x.dataset.star + ':' + x.querySelector('.histogram-count').textContent));
console.log('histogram', rows.join(' '));
await p.waitForSelector('.user-review');
console.log('verified badges', await p.locator('.verified-badge').count());
await p.locator('label[for="star-5"]').click();
await p.fill('input[name=reviewer_name]', 'E2E Tester');
await p.fill('textarea[name=comment]', 'E2E review with photo');
await p.setInputFiles('#review-photos', '/tmp/bb-review.png');
const [resp] = await Promise.all([
  p.waitForResponse(r => r.url().includes('/reviews') && r.request().method() === 'POST'),
  p.click('.review-form button[type=submit]'),
]);
console.log('post status', resp.status());
const body = await resp.json();
console.log('photos saved', JSON.stringify(body.photos), 'urls', body.photo_urls?.length);
console.log('errors', errs.length ? errs : 'none');
await b.close();
