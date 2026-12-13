// Capture every brochure screenshot in a visible Firefox window, plus the on-screen box of each callout target.
//   node brochure/capture.mjs [onlyId,otherId]     -> brochure/shots/<id>.png + brochure/shots/boxes.json
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
import { chapters } from './spec.mjs';

const BASE = process.env.BASE || 'http://127.0.0.1:8000';
const OUT = new URL('./shots/', import.meta.url).pathname;
fs.mkdirSync(OUT, { recursive: true });
const only = process.argv[2] ? process.argv[2].split(',') : null;
const boxesFile = OUT + 'boxes.json';
const boxes = fs.existsSync(boxesFile) ? JSON.parse(fs.readFileSync(boxesFile, 'utf8')) : {};
const LOGINS = {
    customer: ['customer', 'demo@baazlogistics.in', 'Demo@2026'],
    sales: ['team', 'vikram.sethi@baazlogistics.in', 'Team@2026'],
    marketing: ['team', 'ishita.banerjee@baazlogistics.in', 'Team@2026'],
    driver: ['team', 'harjeet.singh@baazlogistics.in', 'Driver@2026'],
    admin: ['admin', 'admin@baazlogistics.in', process.env.ADMIN_PASS],
};
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

const browser = await puppeteer.launch({ browser: 'firefox', executablePath: '/Applications/Firefox.app/Contents/MacOS/firefox', headless: false, defaultViewport: null, args: ['--width=1460', '--height=1000'] });
let page = await browser.newPage();
let signedIn = null;

async function viewport(phone) {
    await page.setViewport(phone ? { width: 412, height: 860, deviceScaleFactor: 2, isMobile: true, hasTouch: true } : { width: 1440, height: 900, deviceScaleFactor: 2 });
}

async function login(who) {
    if (who === 'public' || signedIn === who) return;
    // sign out of the previous role first (one browser, one session cookie)
    const old = await page.cookies(BASE);
    if (old.length) await page.deleteCookie(...old);
    await page.close();
    page = await browser.newPage();
    await viewport(false);
    signedIn = null;
    const [kind, email, pass] = LOGINS[who];
    if (kind === 'customer') {
        await page.goto(BASE + '/portal/login', { waitUntil: 'load' });
        await page.type('input[name=email]', email); await page.type('input[name=password]', pass);
        await Promise.all([page.waitForNavigation(), page.click('form button[type=submit]')]);
    } else if (kind === 'team') {
        await page.goto(BASE + '/portals/login', { waitUntil: 'load' });
        await page.type('input[name=email]', email); await page.type('input[name=password]', pass);
        await Promise.all([page.waitForNavigation(), page.click('form button[type=submit]')]);
        const code = await page.$eval('.alert strong', (e) => e.textContent.trim());
        await page.type('input[name=code]', code);
        await Promise.all([page.waitForNavigation(), page.click('form button[type=submit]')]);
    } else {
        await page.goto(BASE + '/admin/login', { waitUntil: 'networkidle2' });
        await page.type('input[type=email]', email); await page.type('input[type=password]', pass);
        await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), page.click('button[type=submit]')]);
        await page.evaluate(() => localStorage.setItem('theme', 'light'));
    }
    signedIn = who;
}

// find an element: CSS list, "text=…", optional " >> n" (n-th match, 1-based)
const FIND = `(sel) => {
  let n = 1; const m = sel.match(/^(.*) >> (\\d+)$/); if (m) { sel = m[1]; n = +m[2]; }
  const vis = (e) => { const r = e.getBoundingClientRect(); const s = getComputedStyle(e); return r.width > 2 && r.height > 2 && s.visibility !== 'hidden' && s.display !== 'none' && r.bottom > 0 && r.top < innerHeight && r.right > 0 && r.left < innerWidth; };
  const scope = [...document.querySelectorAll('.modal.show .modal-content, .fi-modal-window')].find((m) => { const r = m.getBoundingClientRect(); return r.width > 50 && r.height > 50 && getComputedStyle(m).visibility !== 'hidden'; }) || document;
  for (const part of sel.split(/,(?![^\\[]*\\])/).map((s) => s.trim())) {
    let list = [];
    if (part.startsWith('text=')) {
      const t = part.slice(5).toLowerCase();
      list = [...scope.querySelectorAll('a,button,h1,h2,h3,h4,h5,h6,span,strong,label,p,li,td,th,dt,div,small,summary,em')]
        .filter((e) => { const tx = e.textContent.replace(/\\s+/g, ' ').trim().toLowerCase(); return vis(e) && tx.includes(t) && tx.length < t.length + 80; })
        .sort((a, b) => (a.getBoundingClientRect().width * a.getBoundingClientRect().height) - (b.getBoundingClientRect().width * b.getBoundingClientRect().height));
      list = list.slice(0, 1);
    } else { try { list = [...scope.querySelectorAll(part)].filter(vis); } catch (e) { list = []; } }
    if (list.length >= n) { const r = list[n - 1].getBoundingClientRect(); return { x: r.left, y: r.top, w: r.width, h: r.height }; }
  }
  return null;
}`;

for (const ch of chapters) {
    for (const p of ch.pages) {
        if (only && !only.includes(p.id)) continue;
        try {
            await login(p.auth);
            await viewport(!!p.phone);
            await page.goto(BASE + p.url, { waitUntil: 'load', timeout: 90000 });
            await page.evaluate(() => {
                document.cookie = 'baaz_consent=' + encodeURIComponent(JSON.stringify({ analytics: false, marketing: false })) + '; path=/';
                document.querySelector('[data-cookie-bar]')?.remove();
                document.querySelectorAll('img[loading=lazy]').forEach((i) => { i.loading = 'eager'; });
                document.querySelectorAll('[data-reveal]').forEach((e) => e.classList.add('is-in'));
            });
            await page.evaluate(async () => { await Promise.all([...document.images].filter((i) => !i.complete).map((i) => new Promise((r) => { i.onload = i.onerror = r; setTimeout(r, 4000); }))); });
            if (p.auth === 'admin') {
                await page.evaluate(() => { localStorage.setItem('theme', 'light'); document.documentElement.classList.remove('dark'); });
                // Filament widgets load lazily when scrolled into view: walk down the page once, then back up
                const H = await page.evaluate(() => document.documentElement.scrollHeight);
                for (let y = 0; y < H; y += 600) { await page.evaluate((v) => scrollTo(0, v), y); await wait(700); }
                await page.evaluate(() => scrollTo(0, 0));
                await wait(1500);
            }
            if (p.hero !== undefined) {
                await page.evaluate((f) => { const h = document.querySelector('[data-hero]'); scrollTo(0, (h.offsetHeight - innerHeight) * f); }, p.hero);
                await wait(3500);
            }
            if (p.quote) {
                await page.evaluate(() => { const r = [...document.querySelectorAll('[name=service]')].find((x) => x.value === 'express'); r?.click(); });
                const fill = async (n, v) => { const el = await page.$(`[name=${n}]`); if (el) { await el.click({ clickCount: 3 }); await el.type(String(v)); } };
                await fill('origin', '400002'); await fill('destination', '160059'); await fill('weight', '10'); await fill('pieces', '50');
                await fill('length', '100'); await fill('width', '50'); await fill('height', '150'); await fill('declared_value', '95000');
                await wait(1200);
                await page.click('[data-quote-form] [type=submit]');
                await wait(2500);
                await page.evaluate(() => { const r = document.querySelector('[data-quote-result]'); scrollTo(0, (r?.getBoundingClientRect().top || 0) + scrollY - 130); });
            }
            if (p.scrollTo) {
                const box = await page.evaluate(`(${FIND.replace('&& r.bottom > 0 && r.top < innerHeight && r.right > 0 && r.left < innerWidth', '')})(${JSON.stringify(p.scrollTo)})`);
                if (box) await page.evaluate((y, off) => scrollTo(0, y + scrollY - off), box.y, p.scrollOffset ?? 140);
                await wait(p.auth === 'admin' ? 3000 : 1200);
                const again = await page.evaluate(`(${FIND.replace('&& r.bottom > 0 && r.top < innerHeight && r.right > 0 && r.left < innerWidth', '')})(${JSON.stringify(p.scrollTo)})`);
                if (again && Math.abs(again.y - (p.scrollOffset ?? 140)) > 8) await page.evaluate((y, off) => scrollTo(0, y + scrollY - off), again.y, p.scrollOffset ?? 140);
            }
            await wait(p.phone ? 1200 : 900);
            if (p.click) {
                const b = await page.evaluate(`(${FIND})(${JSON.stringify(p.click)})`);
                if (b) await page.mouse.click(b.x + Math.min(b.w / 2, 120), b.y + b.h / 2);
                await wait(2600);
            }
            if (p.click2) {
                const b = await page.evaluate(`(${FIND})(${JSON.stringify(p.click2)})`);
                if (b) await page.mouse.click(b.x + b.w / 2, b.y + b.h / 2);
                await wait(2200);
            }
            if (p.auth === 'admin') await page.evaluate(() => document.documentElement.classList.remove('dark'));
            const vp = page.viewport();
            const found = [];
            for (const [sel, title, sub, side] of p.callouts) {
                const b = await page.evaluate(`(${FIND})(${JSON.stringify(sel)})`);
                found.push({ sel, title, sub, side, box: b });
                if (!b) console.log(`   ! ${p.id}: not found ${sel}`);
            }
            await page.screenshot({ path: OUT + p.id + '.png' });
            boxes[p.id] = { w: vp.width, h: vp.height, phone: !!p.phone, callouts: found };
            fs.writeFileSync(boxesFile, JSON.stringify(boxes, null, 1));
            console.log(`ok ${p.id} (${found.filter((f) => f.box).length}/${found.length})`);
        } catch (e) {
            console.log(`FAIL ${p.id}: ${e.message.split('\n')[0]}`);
        }
    }
}
await browser.close();
