// Screenshots of the scroll site at story points (Firefox via puppeteer-core; Chrome if it exists).
//   node scripts/shots.mjs [url] [w] [h] [p1,p2,...] [tag]   -> docs/review/<tag>_<p>.png
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
import path from 'node:path';

const url = process.argv[2] ?? 'http://localhost:5173/';
const W = Number(process.argv[3] ?? 1440), H = Number(process.argv[4] ?? 900);
const points = (process.argv[5] ?? '0,0.3,0.42,0.55,0.8,1').split(',').map(Number);
const tag = process.argv[6] ?? 'desk';
const out = path.resolve('docs/review'); fs.mkdirSync(out, { recursive: true });

const chrome = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const firefox = '/Applications/Firefox.app/Contents/MacOS/firefox';
const useChrome = fs.existsSync(chrome);
const browser = await puppeteer.launch({
  browser: useChrome ? 'chrome' : 'firefox',
  executablePath: useChrome ? chrome : firefox,
  headless: true,
  defaultViewport: { width: W, height: H, deviceScaleFactor: 1, isMobile: W < 700, hasTouch: W < 700 },
});
const page = await browser.newPage();
const errors = [];
page.on('console', (m) => { if (m.type() === 'error') errors.push(`console: ${m.text()}`); });
page.on('pageerror', (e) => errors.push(`pageerror: ${e.message}`));
const t0 = Date.now();
await page.goto(url, { waitUntil: 'load', timeout: 120000 });
await page.waitForFunction(() => window.__baaz?.story?.ready === true && !document.querySelector('.loader'), { timeout: 120000, polling: 250 });
console.log(`ready after ${((Date.now() - t0) / 1000).toFixed(1)} s`);
await new Promise((r) => setTimeout(r, 3000));          // let the remaining frames stream in
for (const p of points) {
  await page.evaluate((p) => {
    const t = document.querySelector('.story-track');
    const top = t.getBoundingClientRect().top + scrollY;
    scrollTo(0, top + (t.offsetHeight - innerHeight) * p);
  }, p);
  await new Promise((r) => setTimeout(r, 1800));       // GSAP scrub settles
  const f = path.join(out, `${tag}_${String(p).replace('.', '_')}.png`);
  await page.screenshot({ path: f });
  const prog = await page.evaluate(() => window.__baaz.story.progress.toFixed(3));
  console.log('shot', p, 'progress', prog, '->', path.relative(process.cwd(), f));
}
console.log(errors.length ? errors.join('\n') : 'no console errors');
await browser.close();
