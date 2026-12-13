// Render each page of a PDF to PNG using Firefox's built-in PDF viewer (no extra installs).
// Runs in a visible Firefox window so you can watch.
//   node scripts/pdf-pages.mjs <file.pdf> <outdir> [first] [last]
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
import path from 'node:path';
const [file, out, first = '1', last = '999'] = process.argv.slice(2);
fs.mkdirSync(out, { recursive: true });
const browser = await puppeteer.launch({ browser: 'firefox', executablePath: '/Applications/Firefox.app/Contents/MacOS/firefox', headless: false, defaultViewport: { width: 1500, height: 950 } });
const page = await browser.newPage();
await page.goto('file://' + path.resolve(file), { waitUntil: 'load' });
await page.waitForFunction(() => window.PDFViewerApplication?.pdfDocument, { timeout: 60000 });
const n = await page.evaluate(() => window.PDFViewerApplication.pagesCount);
console.log('pages', n);
await page.evaluate(() => { PDFViewerApplication.pdfViewer.currentScaleValue = 'page-fit'; });
for (let i = Number(first); i <= Math.min(n, Number(last)); i++) {
    await page.evaluate((p) => { PDFViewerApplication.page = p; }, i);
    await page.waitForFunction((p) => { const v = PDFViewerApplication.pdfViewer.getPageView(p - 1); return v && v.renderingState === 3; }, { timeout: 30000 }, i);
    await new Promise((r) => setTimeout(r, 300));
    const el = await page.$(`.page[data-page-number="${i}"]`);
    await el.screenshot({ path: path.join(out, String(i).padStart(2, '0') + '.png') });
}
await browser.close();
