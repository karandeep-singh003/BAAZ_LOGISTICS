// Full-page screenshots of the Laravel site (Firefox via puppeteer-core; Chrome if installed).
//   node scripts/site-shots.mjs <base> <w>x<h> <tag> /path1 /path2 ...
//   e.g. node scripts/site-shots.mjs http://127.0.0.1:8000 1440x900 desk / /services /quote
// Writes docs/review/platform/<tag>__<path>.png and prints console errors per page.
// A path may end with "#scroll=0.4" to scroll to 40% of the page before a viewport-only shot.
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
import path from 'node:path';

const [base = 'http://127.0.0.1:8000', size = '1440x900', tag = 'desk', ...paths] = process.argv.slice(2);
const [W, H] = size.split('x').map(Number);
const out = path.resolve('docs/review/platform');
fs.mkdirSync(out, { recursive: true });

const chrome = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const useChrome = fs.existsSync(chrome);
const browser = await puppeteer.launch({
    browser: useChrome ? 'chrome' : 'firefox',
    executablePath: useChrome ? chrome : '/Applications/Firefox.app/Contents/MacOS/firefox',
    headless: true,
    defaultViewport: { width: W, height: H, deviceScaleFactor: 1, isMobile: W < 700, hasTouch: W < 700 },
});

for (const raw of paths.length ? paths : ['/']) {
    const [p, frag = ''] = raw.split('#');
    const scroll = Number((frag.match(/scroll=([\d.]+)/) || [])[1] ?? NaN);
    const page = await browser.newPage();
    const errors = [];
    page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
    page.on('pageerror', (e) => errors.push(e.message));
    const res = await page.goto(base + p, { waitUntil: 'load', timeout: 90000 });
    // hide the cookie bar so it does not cover content, and reveal scroll-animated blocks
    await page.evaluate(() => {
        document.cookie = 'baaz_consent=' + encodeURIComponent(JSON.stringify({ analytics: false, marketing: false })) + '; path=/';
        document.querySelector('[data-cookie-bar]')?.classList.remove('is-open');
        document.querySelectorAll('[data-reveal]').forEach((e) => e.classList.add('is-in'));
    });
    await new Promise((r) => setTimeout(r, 1500));
    const name = `${tag}__${(p === '/' ? 'home' : p.replace(/^\//, '').replace(/[/?=&]/g, '_'))}${Number.isFinite(scroll) ? `_s${scroll}` : ''}.png`;
    if (Number.isFinite(scroll)) {
        await page.evaluate((s) => scrollTo(0, (document.documentElement.scrollHeight - innerHeight) * s), scroll);
        await new Promise((r) => setTimeout(r, 2200));
        await page.screenshot({ path: path.join(out, name) });
    } else {
        await page.evaluate(() => document.querySelector('[data-cookie-bar]')?.remove());
        await page.screenshot({ path: path.join(out, name), fullPage: true });
    }
    console.log(`${res.status()} ${p}${frag ? '#' + frag : ''} -> docs/review/platform/${name}${errors.length ? '\n   ERRORS: ' + errors.join(' | ') : ''}`);
    await page.close();
}
await browser.close();
