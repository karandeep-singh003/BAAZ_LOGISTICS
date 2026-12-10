// Visual test harness: opens the site in real Chrome (GPU), scrolls to story points, screenshots,
// measures frame rate and reports console errors.
//   node scripts/screens.mjs [url] [w] [h] [p1,p2,...] [tag]
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
import path from 'node:path';

const url = process.argv[2] ?? 'http://localhost:5173/';
const W = Number(process.argv[3] ?? 1920), H = Number(process.argv[4] ?? 1080);
const points = (process.argv[5] ?? '0,0.2,0.36,0.45,0.55,0.68,0.86,1').split(',').map(Number);
const tag = process.argv[6] ?? 'desk';
const out = path.resolve('docs/review');
fs.mkdirSync(out, { recursive: true });

const chrome = ['C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe'].find((p) => fs.existsSync(p));
const browser = await puppeteer.launch({
  executablePath: chrome,
  headless: 'new',
  args: ['--use-angle=d3d11', '--enable-gpu', '--ignore-gpu-blocklist', '--enable-unsafe-webgpu', `--window-size=${W},${H}`, '--hide-scrollbars'],
  defaultViewport: { width: W, height: H, deviceScaleFactor: 1, isMobile: W < 700, hasTouch: W < 700 },
});
const page = await browser.newPage();
const errors = [];
page.on('console', (m) => { if (m.type() === 'error' || m.type() === 'warning') errors.push(`${m.type()}: ${m.text()}`); });
page.on('pageerror', (e) => errors.push(`pageerror: ${e.message}`));
const t0 = Date.now();
await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 120000 });
await page.waitForFunction(() => window.__baaz?.story?.ready === true && !document.querySelector('.loader'), { timeout: 300000, polling: 250 });
const loadSec = ((Date.now() - t0) / 1000).toFixed(1);
const gpu = await page.evaluate(() => {
  const c = document.querySelector('canvas'); const gl = c?.getContext('webgl2');
  const ext = gl?.getExtension('WEBGL_debug_renderer_info');
  return ext ? gl.getParameter(ext.UNMASKED_RENDERER_WEBGL) : 'unknown';
});
await new Promise((r) => setTimeout(r, 2500));
const fps = async () => page.evaluate(() => new Promise((res) => { let n = 0; const s = performance.now(); const f = () => { n++; if (performance.now() - s < 3000) requestAnimationFrame(f); else res(n / ((performance.now() - s) / 1000)); }; requestAnimationFrame(f); }));
const results = [];
for (const p of points) {
  await page.evaluate((p) => {
    const t = document.querySelector('.story-track');
    const max = t.offsetHeight - innerHeight;
    window.scrollTo(0, Math.round(max * p));
  }, p);
  await page.waitForFunction((p) => Math.abs(window.__baaz.story.progress - p) < 0.002, { timeout: 60000, polling: 200 }, p).catch(() => {});
  await new Promise((r) => setTimeout(r, 800));
  const f = await fps();
  const file = path.join(out, `${tag}_p${String(Math.round(p * 1000)).padStart(4, '0')}.png`);
  await page.screenshot({ path: file, type: 'png' });
  results.push({ p, fps: Math.round(f), file: path.basename(file) });
}
// frame rate WHILE scrolling (the expensive case: truck, shadows and reflections all update)
const scrollFps = await page.evaluate(() => new Promise((res) => {
  const t = document.querySelector('.story-track'); const max = t.offsetHeight - innerHeight;
  const a = max * 0.3, b = max * 0.6, s = performance.now(); let n = 0;
  const f = () => { const k = (performance.now() - s) / 4000; window.scrollTo(0, a + (b - a) * Math.min(1, k)); n++; if (k < 1) requestAnimationFrame(f); else res(Math.round(n / 4)); };
  requestAnimationFrame(f);
}));
console.log(JSON.stringify({ url, size: `${W}x${H}`, gpu, loadSec, scrollFps, results, errors: [...new Set(errors)].slice(0, 30) }, null, 2));
await browser.close();
