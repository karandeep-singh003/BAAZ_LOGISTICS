// Smoke-test the static build in a visible Firefox: pages, quote, pincode, tracking, forms, film.
//   node scripts/test-static.mjs [base=http://127.0.0.1:8090]
import puppeteer from 'puppeteer-core';
const BASE = process.argv[2] || 'http://127.0.0.1:8090';
const b = await puppeteer.launch({ browser: 'firefox', executablePath: '/Applications/Firefox.app/Contents/MacOS/firefox', headless: false, defaultViewport: { width: 1440, height: 900 } });
const p = await b.newPage();
const errors = [];
p.on('pageerror', (e) => errors.push(e.message));
p.on('response', (r) => { if (r.status() >= 400 && !r.url().includes('favicon')) errors.push(r.status() + ' ' + r.url()); });
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const results = [];
const ok = (name, cond) => results.push((cond ? 'PASS ' : 'FAIL ') + name);

for (const path of ['/', '/hi', '/pa/about', '/services/cold-chain', '/industries/pharma-healthcare', '/branches', '/network', '/careers', '/contact', '/case-studies', '/gu/certifications', '/legal/privacy']) {
  const r = await p.goto(BASE + path, { waitUntil: 'load' });
  ok(`page ${path} (${r.status()})`, r.status() === 200 && (await p.$('main')) !== null);
}
// film frames
await p.goto(BASE + '/', { waitUntil: 'load' });
await p.evaluate(() => scrollTo(0, 1500)); await wait(3000);
ok('3D film frames load', await p.evaluate(() => performance.getEntriesByType('resource').some((e) => /\/frames\/(lg|sm)\//.test(e.name))));
// pincode check (home tab)
await p.evaluate(() => scrollTo(0, 0));
const pin = await p.evaluate(async () => (await (await fetch('/tools/pincode/141010')).json()).city);
ok('pincode lookup 141010 -> ' + pin, pin === 'Ludhiana');
// quote
await p.goto(BASE + '/quote', { waitUntil: 'load' });
const q = await p.evaluate(async () => { const f = new FormData(); Object.entries({ service: 'express', origin: '400002', destination: '160059', weight: 10, pieces: 50, length: 100, width: 50, height: 150, declared_value: 95000 }).forEach(([k, v]) => f.append(k, v)); return (await fetch('/tools/quote', { method: 'POST', body: f })).json(); });
ok(`quote total ₹${q.total} (chargeable ${q.chargeable_weight} kg)`, q.total > 0 && q.chargeable_weight === 7500);
const ftl = await p.evaluate(async () => { const f = new FormData(); Object.entries({ service: 'ftl', origin: '141010', destination: '110020', vehicle_type: '32ft-mxl' }).forEach(([k, v]) => f.append(k, v)); return (await fetch('/tools/quote', { method: 'POST', body: f })).json(); });
ok(`FTL quote ₹${ftl.total}, ${ftl.distance_km} km`, ftl.total > 0);
// quote through the real form
await p.evaluate(() => { const r = [...document.querySelectorAll('[name=service]')].find((x) => x.value === 'ptl'); r && r.click(); });
for (const [n, v] of [['origin', '122001'], ['destination', '560058'], ['weight', '240']]) { const el = await p.$(`[name=${n}]`); await el.click({ clickCount: 3 }); await el.type(v); }
await p.click('[data-quote-form] [type=submit]'); await wait(1500);
ok('quote form shows a price', await p.evaluate(() => !!document.querySelector('.quote-total')));
// tracking
const awb = await p.evaluate(() => window.BAAZ_SAMPLE_AWB);
await p.goto(BASE + '/track?numbers=' + awb, { waitUntil: 'load' }); await wait(1500);
ok('tracking result for ' + awb, await p.evaluate(() => !!document.querySelector('.journey')));
await p.goto(BASE + '/t/' + awb, { waitUntil: 'load' });
ok('short tracking link', await p.evaluate(() => !!document.querySelector('.journey')));
// form submit
await p.goto(BASE + '/contact', { waitUntil: 'load' });
await p.evaluate(() => { const f = document.querySelector('main form[method=post]'); f.requestSubmit ? f.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true })) : 0; }); await wait(800);
ok('contact form shows thank-you', await p.evaluate(() => document.body.innerText.includes('Thank you!')));
// portal placeholder
const pr = await p.goto(BASE + '/portal/login', { waitUntil: 'load' });
ok('customer login page placeholder', pr.status() === 200);
await wait(1500);
await b.close();
console.log(results.join('\n'));
console.log(errors.length ? 'ERRORS:\n' + [...new Set(errors)].slice(0, 15).join('\n') : 'no console/network errors');
