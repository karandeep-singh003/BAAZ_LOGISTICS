// Screenshots behind a login (customer portal or admin panel). Firefox via puppeteer-core.
//   node scripts/app-shots.mjs <base> <login-path> <email> <password> <tag> /path1 /path2 ...
// e.g. node scripts/app-shots.mjs http://127.0.0.1:8000 /portal/login demo@baazlogistics.in Demo@2026 portal /portal /portal/invoices
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
import path from 'node:path';

const [base, loginPath, email, password, tag, ...paths] = process.argv.slice(2);
const out = path.resolve('docs/review/platform');
fs.mkdirSync(out, { recursive: true });
const browser = await puppeteer.launch({ browser: 'firefox', executablePath: '/Applications/Firefox.app/Contents/MacOS/firefox', headless: true, defaultViewport: { width: 1440, height: 900 } });
const page = await browser.newPage();
await page.goto(base + loginPath, { waitUntil: 'networkidle2' });
const isFilament = loginPath.startsWith('/admin');
if (isFilament) {
    await page.waitForSelector('input[type=email]');
    await page.type('input[type=email]', email);
    await page.type('input[type=password]', password);
    await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), page.click('button[type=submit]')]);
} else {
    await page.type('#email', email);
    await page.type('#password', password);
    await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), page.click('button[type=submit]')]);
}
for (const p of paths) {
    await page.goto(base + p, { waitUntil: 'networkidle2' });
    await new Promise((r) => setTimeout(r, isFilament ? 2500 : 800));
    const name = `${tag}__${p.replace(/^\//, '').replace(/[/?=&]/g, '_') || 'home'}.png`;
    await page.screenshot({ path: path.join(out, name), fullPage: !isFilament });
    console.log(p, '->', `docs/review/platform/${name}`);
}
await browser.close();
