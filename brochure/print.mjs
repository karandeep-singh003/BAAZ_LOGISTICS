// Open the brochure in a visible Firefox, save a PDF, and save preview PNGs of chosen pages.
//   node brochure/print.mjs [previewPages e.g. 1,2,3,8]
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
const DIR = new URL('./', import.meta.url).pathname;
const preview = (process.argv[2] || '').split(',').filter(Boolean).map(Number);
const browser = await puppeteer.launch({ browser: 'firefox', executablePath: '/Applications/Firefox.app/Contents/MacOS/firefox', headless: false, defaultViewport: { width: 1200, height: 900, deviceScaleFactor: 1 } });
const page = await browser.newPage();
await page.goto('file://' + DIR + 'BAAZ-Platform-Brochure.html', { waitUntil: 'load' });
await page.evaluate(async () => { await document.fonts.ready; await Promise.all([...document.images].map((i) => i.complete ? 0 : new Promise((r) => { i.onload = i.onerror = r; }))); });
fs.mkdirSync(DIR + 'preview', { recursive: true });
const els = await page.$$('.page');
for (const n of preview) { if (els[n - 1]) await els[n - 1].screenshot({ path: `${DIR}preview/p${String(n).padStart(2, '0')}.png` }); }
try {
    await page.pdf({ path: DIR + 'BAAZ-Platform-Brochure.pdf', width: '297mm', height: '210mm', printBackground: true, margin: { top: 0, right: 0, bottom: 0, left: 0 }, preferCSSPageSize: true });
    console.log('pdf ok', (fs.statSync(DIR + 'BAAZ-Platform-Brochure.pdf').size / 1e6).toFixed(1) + ' MB');
} catch (e) { console.log('pdf failed:', e.message.split('\n')[0]); }
await browser.close();
