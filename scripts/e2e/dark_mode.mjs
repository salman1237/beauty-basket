import { chromium } from 'playwright';
const base = 'http://localhost:8000';
const b = await chromium.launch();

// 1) prefers-color-scheme: dark is respected with nothing saved
let ctx = await b.newContext({ colorScheme: 'dark' });
let p = await ctx.newPage();
await p.goto(base + '/en', { waitUntil: 'networkidle' });
console.log('OS dark -> data-theme', await p.getAttribute('html', 'data-theme'));
// 2) toggle flips and persists across reload
await p.click('.theme-toggle');
console.log('after toggle', await p.getAttribute('html', 'data-theme'));
await p.reload({ waitUntil: 'networkidle' });
console.log('after reload (persisted)', await p.getAttribute('html', 'data-theme'));
await ctx.close();
// 3) OS light, saved dark wins
ctx = await b.newContext({ colorScheme: 'light' });
p = await ctx.newPage();
await p.goto(base + '/en', { waitUntil: 'networkidle' });
console.log('OS light -> data-theme', await p.getAttribute('html', 'data-theme'));
await p.click('.theme-toggle');
console.log('toggled ->', await p.getAttribute('html', 'data-theme'));

// 4) contrast audit in dark mode
const audit = () => {
  const parse = (c) => { const m = c.match(/rgba?\(([^)]+)\)/); if (!m) return null; const [r, g, bl, a = 1] = m[1].split(',').map(Number); return { r, g, b: bl, a }; };
  const lum = ({ r, g, b }) => { const f = (v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; }; return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b); };
  const blend = (top, bot) => ({ r: top.r * top.a + bot.r * (1 - top.a), g: top.g * top.a + bot.g * (1 - top.a), b: top.b * top.a + bot.b * (1 - top.a), a: 1 });
  const bgOf = (el) => {
    const stack = [];
    for (let e = el; e; e = e.parentElement) {
      const cs = getComputedStyle(e);
      if (cs.backgroundImage !== 'none') return null; // gradients/images: cannot measure
      const c = parse(cs.backgroundColor);
      if (c && c.a > 0) { stack.push(c); if (c.a === 1) break; }
    }
    let acc = { r: 255, g: 255, b: 255, a: 1 };
    acc = { r: 21, g: 22, b: 28, a: 1 };
    for (const c of stack.reverse()) acc = blend(c, acc);
    return acc;
  };
  const out = [];
  const seen = new Set();
  for (const el of document.querySelectorAll('body *')) {
    const has = [...el.childNodes].some((n) => n.nodeType === 3 && n.textContent.trim().length > 1);
    if (!has) continue;
    const cs = getComputedStyle(el), r = el.getBoundingClientRect();
    if (cs.visibility === 'hidden' || cs.display === 'none' || r.width < 2 || r.height < 2 || +cs.opacity < 0.5) continue;
    if (el.closest('[aria-hidden=true],[disabled],script,style,template,[x-cloak]')) continue;
    const fg = parse(cs.color), bg = bgOf(el);
    if (!fg || !bg) continue;
    const f = blend(fg, bg);
    const L1 = lum(f), L2 = lum(bg);
    const ratio = (Math.max(L1, L2) + 0.05) / (Math.min(L1, L2) + 0.05);
    const size = parseFloat(cs.fontSize), bold = +cs.fontWeight >= 700;
    const need = size >= 24 || (size >= 18.66 && bold) ? 3 : 4.5;
    if (ratio < need) {
      const key = (el.parentElement?.className?.toString().split(' ')[0]) + '>' + el.tagName + '.' + (el.className || '').toString().split(' ')[0] + ' ' + cs.color + ' on ' + cs.backgroundColor;
      if (!seen.has(key)) { seen.add(key); out.push(ratio.toFixed(2) + ' (need ' + need + ') ' + key + ' "' + el.textContent.trim().slice(0, 30) + '"'); }
    }
  }
  return out;
};
let total = 0;
for (const path of ['/en', '/en/products/vitamin-c-serum', '/en/cart', '/en/products', '/en/login', '/en/track-order']) {
  await p.goto(base + path, { waitUntil: 'networkidle' });
  await p.waitForTimeout(500);
  const fails = await p.evaluate(audit);
  total += fails.length;
  console.log(path, 'contrast failures:', fails.length);
  fails.slice(0, 12).forEach((f) => console.log('   ', f));
}
await p.goto(base + '/en', { waitUntil: 'networkidle' });
await p.screenshot({ path: '/tmp/claude-1000/s/516822005564/scratchpad/dark_home.png' });
console.log('TOTAL failures', total);
await b.close();
