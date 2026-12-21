import { chromium } from 'playwright';
const base = 'http://localhost:8000';
const b = await chromium.launch();
const p = await b.newPage();
const errs = []; p.on('pageerror', e => errs.push(String(e)));
await p.goto(base + '/en', { waitUntil: 'networkidle' });
console.log('en lang', await p.getAttribute('html', 'lang'));
// switcher: the language <select> is in the top nav dropdown and in the localization panel
const opts = await p.$$eval('select#language option', o => o.map(x => x.textContent.trim() + '=' + x.value));
console.log('switcher options', opts.join(' | '));
await p.goto(base + '/bn', { waitUntil: 'networkidle' });
console.log('bn lang', await p.getAttribute('html', 'lang'));
for (const [path, needle] of [['/bn/cart', 'কার্ট'], ['/bn/track-order', 'অর্ডার'], ['/bn/appointments/new', 'অ্যাপয়েন্টমেন্ট'], ['/bn/login', 'লগইন'], ['/bn/checkout', 'চেকআউট']]) {
  await p.goto(base + path, { waitUntil: 'networkidle' });
  console.log(path, (await p.content()).includes(needle) ? 'bangla ok' : 'NO BANGLA ' + needle + ' url=' + p.url());
}
await p.goto(base + '/bn', { waitUntil: 'networkidle' });
const fontOk = await p.evaluate(async () => { await document.fonts.ready; return [...document.fonts].filter(f => f.family.includes('Noto Sans Bengali') && f.status === 'loaded').length; });
console.log('bengali font faces loaded', fontOk);
await p.screenshot({ path: '/tmp/claude-1000/s/516822005564/scratchpad/bn_home.png' });
console.log('errors', errs.length ? errs : 'none');
await b.close();
