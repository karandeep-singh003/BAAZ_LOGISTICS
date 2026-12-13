// Signed-in screenshots of the portals (Firefox via puppeteer-core).
//   node scripts/portal-shots.mjs <base> <w>x<h> <tag> <kind> <email> <password> /path1 /path2 ...
//   kind: team (portals: password + demo code shown on screen) | customer (/portal) | admin (/admin, Filament)
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
import path from 'node:path';

const [base, size, tag, kind, email, password, ...paths] = process.argv.slice(2);
const [W, H] = size.split('x').map(Number);
const out = path.resolve('docs/review/platform');
fs.mkdirSync(out, { recursive: true });
const browser = await puppeteer.launch({
    browser: 'firefox', executablePath: '/Applications/Firefox.app/Contents/MacOS/firefox', headless: true,
    defaultViewport: { width: W, height: H, deviceScaleFactor: 1, isMobile: W < 700, hasTouch: W < 700 },
});
const page = await browser.newPage();
const errors = [];
page.on('pageerror', (e) => errors.push(e.message));

if (kind === 'team') {
    await page.goto(base + '/portals/login', { waitUntil: 'load' });
    await page.type('input[name=email]', email); await page.type('input[name=password]', password);
    await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
    const code = await page.$eval('.alert strong', (e) => e.textContent.trim());
    await page.type('input[name=code]', code);
    await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
} else if (kind === 'customer') {
    await page.goto(base + '/portal/login', { waitUntil: 'load' });
    await page.type('input[name=email]', email); await page.type('input[name=password]', password);
    await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
} else if (kind === 'admin') {
    await page.goto(base + '/admin/login', { waitUntil: 'networkidle2' });
    await page.type('input[type=email]', email); await page.type('input[type=password]', password);
    await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), page.click('button[type=submit]')]);
}

for (const raw of paths) {
    const [p, frag = ''] = raw.split('#');
    const res = await page.goto(base + p, { waitUntil: kind === 'admin' ? 'networkidle2' : 'load', timeout: 90000 });
    await page.evaluate(() => document.querySelectorAll('[data-reveal]').forEach((e) => e.classList.add('is-in')));
    if (frag) { await page.evaluate((sel) => document.querySelector(sel)?.click(), frag); }
    await new Promise((r) => setTimeout(r, frag ? 1500 : 900));
    const name = `${tag}__${p.replace(/^\//, '').replace(/[/?=&]/g, '_') || 'home'}${frag ? '_click' : ''}.png`;
    await page.screenshot({ path: path.join(out, name), fullPage: !frag });
    console.log(`${res.status()} ${p} -> docs/review/platform/${name}`);
}
if (errors.length) console.log('ERRORS:', errors.join(' | '));
await browser.close();
