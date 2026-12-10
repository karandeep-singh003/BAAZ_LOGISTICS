// Captures the final story frame (no UI) as public/poster.jpg - shown if a visitor has no WebGL.
import puppeteer from 'puppeteer-core';
const url = process.argv[2] ?? 'http://localhost:5173/';
const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--use-angle=d3d11', '--enable-gpu', '--ignore-gpu-blocklist'], defaultViewport: { width: 1920, height: 1080 } });
const p = await b.newPage();
await p.goto(`${url}?quality=ultra&debug=clean`, { waitUntil: 'domcontentloaded' });
await p.waitForFunction(() => window.__baaz?.story?.ready === true, { timeout: 300000, polling: 250 });
await p.evaluate(() => { const t = document.querySelector('.story-track'); window.scrollTo(0, t.offsetHeight - innerHeight); });
await p.waitForFunction(() => window.__baaz.story.progress > 0.99, { timeout: 60000, polling: 200 }).catch(async () => console.log("progress stuck at", await p.evaluate(() => [window.__baaz.story.progress, scrollY, document.querySelector(".story-track").offsetHeight - innerHeight])));
await new Promise((r) => setTimeout(r, 2500));
await p.screenshot({ path: 'public/poster.jpg', type: 'jpeg', quality: 82 });
await b.close();
console.log('poster written');
