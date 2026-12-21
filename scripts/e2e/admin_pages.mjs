import { chromium } from 'playwright';
const base = 'http://localhost:8000';
const b = await chromium.launch();
const p = await b.newPage();
await p.goto(base + '/admin/login', { waitUntil: 'networkidle' });
await p.fill('input[name=email]', process.env.ADMIN_EMAIL || 'admin@beautybasket.test');
await p.fill('input[name=password]', process.env.ADMIN_PASSWORD);
await p.click('button[type=submit]');
await p.waitForLoadState('networkidle');
for (const [path, needle] of [['/admin/product-questions', 'Product Questions'], ['/admin/loyalty', 'Loyalty Points'], ['/admin/appointments', 'Appointments']]) {
  const r = await p.goto(base + path, { waitUntil: 'networkidle' });
  console.log(path, r.status(), (await p.content()).includes(needle) ? 'ok' : 'MISSING TEXT');
}
// loyalty adjust round trip
await p.goto(base + '/admin/loyalty', { waitUntil: 'networkidle' });
await p.fill('input[name=points]', '5');
await p.fill('input[name=note]', 'e2e adjust');
await p.click('text=Apply adjustment');
await p.waitForLoadState('networkidle');
console.log('adjust shown', (await p.content()).includes('Balance adjusted'));
await b.close();
