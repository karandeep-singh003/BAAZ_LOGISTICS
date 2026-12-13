// Build the BAAZ platform brochure (HTML, A4 landscape) from spec.mjs + shots/boxes.json, then print it to PDF.
//   node brochure/build.mjs            -> brochure/BAAZ-Platform-Brochure.html (+ .pdf)
import fs from 'node:fs';
import { chapters, underTheHood } from './spec.mjs';
const DIR = new URL('./', import.meta.url).pathname;
const boxes = JSON.parse(fs.readFileSync(DIR + 'shots/boxes.json', 'utf8'));
const facts = JSON.parse(fs.readFileSync(DIR + 'baaz-facts.json', 'utf8'));
const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const W = 297, H = 210; // mm
let pageNo = 0;
const pages = [];
const foot = (n) => `<div class="foot"><span>BAAZ LOGISTICS · PLATFORM BROCHURE</span><span>${String(n).padStart(2, '0')}</span></div>`;

// ---------- feature page geometry ----------
function featurePage(ch, p) {
    const n = ++pageNo;
    const b = boxes[p.id];
    if (!b) return '';
    const phone = b.phone;
    const shotH = phone ? 128 : 116, shotW = phone ? shotH * b.w / b.h : Math.min(186, shotH * b.w / b.h);
    const realH = phone ? shotH : shotW * b.h / b.w;
    const sx = (W - shotW) / 2, sy = 52 + (phone ? 0 : (shotH - realH) / 2);
    const scale = shotW / b.w;
    const L = [], R = [];
    for (const c of b.callouts) {
        if (!c.box) continue;
        const bx = Math.max(0, Math.min(b.w, c.box.x)), by = Math.max(0, Math.min(b.h, c.box.y));
        const bw = Math.min(c.box.w, b.w - bx), bh = Math.min(c.box.h, b.h - by);
        // aim at the element: its centre, nudged toward the label side for wide elements
        let tx = bx + bw / 2, ty = by + bh / 2;
        if (bw > b.w * 0.35) tx = c.side === 'l' ? bx + Math.min(60, bw * 0.15) : bx + bw - Math.min(60, bw * 0.15);
        if (bh > b.h * 0.5) ty = by + Math.min(70, bh * 0.2);
        const item = { ...c, tx: sx + tx * scale, ty: sy + ty * scale };
        (c.side === 'l' ? L : R).push(item);
    }
    const place = (list) => {
        list.sort((a, b) => a.ty - b.ty);
        const top = sy + 2, bottom = sy + realH - 4, gap = 12.5;
        list.forEach((it) => { it.ly = Math.max(top, Math.min(bottom, it.ty - 2)); });
        for (let i = 1; i < list.length; i++) if (list[i].ly < list[i - 1].ly + gap) list[i].ly = list[i - 1].ly + gap;
        for (let i = list.length - 1; i >= 0; i--) {
            if (list[i].ly > bottom) list[i].ly = bottom;
            if (i < list.length - 1 && list[i].ly > list[i + 1].ly - gap) list[i].ly = list[i + 1].ly - gap;
        }
    };
    place(L); place(R);
    const lx = sx - 6, rx = sx + shotW + 6;
    const label = (it, side) => `<div class="co co-${side}" style="top:${it.ly - 1.8}mm;${side === 'l' ? `right:${W - lx + 1.5}mm` : `left:${rx + 1.5}mm`}"><b>${esc(it.title)}</b><i>${esc(it.sub)}</i></div>`;
    const line = (it, side) => {
        const x0 = side === 'l' ? lx : rx, y0 = it.ly + 0.2;
        return `<path d="M${x0},${y0} L${x0 + (side === 'l' ? 6 : -6)},${y0} L${it.tx},${it.ty}"/><circle cx="${x0}" cy="${y0}" r="0.7"/><circle class="t" cx="${it.tx}" cy="${it.ty}" r="1.1"/>`;
    };
    return `<section class="page feat">
      <div class="kick">${ch.n} · ${esc(ch.title).toUpperCase()}</div>
      <h2>${esc(p.title)}</h2><p class="sub">${esc(p.sub)}</p>
      <div class="shot ${phone ? 'phone' : ''}" style="left:${sx}mm;top:${sy}mm;width:${shotW}mm;height:${realH}mm"><img src="shots/${p.id}.png" alt=""></div>
      <svg class="lines" viewBox="0 0 ${W} ${H}" preserveAspectRatio="none">${L.map((i) => line(i, 'l')).join('')}${R.map((i) => line(i, 'r')).join('')}</svg>
      ${L.map((i) => label(i, 'l')).join('')}${R.map((i) => label(i, 'r')).join('')}
      ${foot(n)}</section>`;
}

function divider(ch) {
    const n = ++pageNo;
    const half = Math.ceil(ch.items.length / 2);
    return `<section class="page divider">
      <div class="big">${ch.n}</div>
      <div class="kick on-dark">CHAPTER ${ch.n}</div>
      <h1>${esc(ch.title)}</h1>
      <div class="items"><ul>${ch.items.slice(0, half).map((i) => `<li>${esc(i)}</li>`).join('')}</ul><ul>${ch.items.slice(half).map((i) => `<li>${esc(i)}</li>`).join('')}</ul></div>
      ${foot(n).replace('class="foot"', 'class="foot on-dark"')}</section>`;
}

// ---------- page plan (numbers first, for the contents page) ----------
const plan = [];
let cursor = 4; // cover 1, contents 2, who-uses 3, overview 4
for (const ch of chapters) { plan.push([ch, cursor + 1]); cursor += 1 + ch.pages.filter((p) => boxes[p.id]).length; }
const hoodPage = cursor + 1;

const s = facts.settings;
const stat = (k) => (s[k] || {}).value || '';
const cover = () => `<section class="page cover">
  <div class="cv-left">
    <div class="kick on-dark">PLATFORM BROCHURE · DECEMBER 2026</div>
    <div class="logo">BAAZ<span></span></div><div class="logo-sub">LOGISTICS</div>
    <p class="lead">The complete logistics platform: a cinematic 3D website in five languages, live tracking, instant quotes, a customer portal, team portals for sales, marketing and drivers, and an owner’s admin panel.</p>
    <div class="pills"><span>3D scroll film</span><span>5 languages</span><span>4 portals</span><span>Live tracking</span><span>REST API</span></div>
  </div>
  <div class="cv-shot"><img src="shots/home-hero.png" alt=""></div>
  <div class="cv-phone"><img src="shots/track-link.png" alt=""></div>
  <div class="cv-tag">Built for the long road.</div>
</section>`;
const contents = () => `<section class="page contents">
  <div class="kick">INSIDE</div><h2>Contents</h2>
  <ol class="toc">${plan.map(([ch, pg]) => `<li><span class="n">${ch.n}</span><span class="t">${esc(ch.title)}</span><span class="p">${String(pg).padStart(2, '0')}</span></li>`).join('')}
    <li><span class="n">11</span><span class="t">Under the Hood</span><span class="p">${hoodPage}</span></li></ol>
  <div class="stat-grid">
    ${[[stat('stat_pincodes'), 'pincodes served'], ['5', 'languages'], ['4', 'portals: customer, sales, marketing, driver'], ['26', 'admin screens'], ['6-digit', 'email login codes for the team'], ['102', 'automated tests']].map(([v, l]) => `<div class="stat"><b>${esc(v)}</b><span>${esc(l)}</span></div>`).join('')}
  </div>${foot(2)}</section>`;
const roles = [
    ['Visitors', 'Public website', '/', 'Discover services, track, get a price, apply for a job, in their language.', 'globe'],
    ['Customers', 'Customer portal', '/portal', 'Book, track, download PODs, pay invoices, export MIS, manage API keys.', 'building'],
    ['Sales team', 'Sales portal', '/portals/sales', 'Own leads, pipeline, follow-ups and accounts. Head of Sales sees the team.', 'graph'],
    ['Marketing', 'Marketing portal', '/portals/marketing', 'Campaigns, cost per lead, funnel and sources. Never personal data.', 'megaphone'],
    ['Drivers', 'Driver portal', '/portals/driver', 'Today’s trips, POD, pay and payslips, documents, in their own language.', 'truck'],
    ['Owner', 'Admin panel', '/admin', 'The whole business: dashboard, operations, content, users and roles.', 'crown'],
];
const whoUses = () => `<section class="page roles">
  <div class="kick">ONE PLATFORM</div><h2>Six kinds of users, each with their own space</h2>
  <p class="sub">Every role signs in to a separate area and sees only its own data, checked on the server for every page.</p>
  <div class="role-grid">${roles.map(([who, where, url, what], i) => `<div class="role r${i}"><div class="who">${who}</div><div class="where">${where}<code>${url}</code></div><p>${what}</p></div>`).join('')}</div>
  ${foot(3)}</section>`;
const overview = () => `<section class="page overview">
  <div class="kick">THE COMPANY ON THE SITE</div><h2>BAAZ Logistics at a glance</h2>
  <p class="sub">${esc(facts.company.legal_name)} · since ${facts.company.founded} · ${esc(facts.company.address)} · ${esc(facts.company.phone)}</p>
  <div class="ov-stats">${['stat_years', 'stat_hubs', 'stat_branches', 'stat_pincodes', 'stat_fleet', 'stat_warehouse', 'stat_ontime', 'stat_clients'].filter((k) => s[k]).map((k) => `<div><b>${esc(s[k].value)}</b><span>${esc(s[k].label)}</span></div>`).join('')}</div>
  <div class="ov-cols">
    <div><h3>Services</h3><ul>${facts.services.map((x) => `<li><b>${esc(x.title.en || x.title)}</b> · ${esc((x.tagline && (x.tagline.en || x.tagline)) || '')}</li>`).join('')}</ul></div>
    <div><h3>Industries</h3><ul>${facts.industries.map((x) => `<li><b>${esc(x.title.en || x.title)}</b> · ${esc((x.tagline && (x.tagline.en || x.tagline)) || '')}</li>`).join('')}</ul>
      <h3>Certifications</h3><p class="certs">${facts.certs.map((c) => esc(c.name)).join(' · ')}</p></div>
    <div><h3>Leadership</h3><ul>${facts.leaders.map((l) => `<li><b>${esc(l.name)}</b> · ${esc(l.role.en || l.role)}</li>`).join('')}</ul>
      <h3>Network</h3><p class="certs">${facts.branches.filter((b) => b.type !== 'branch').map((b) => esc(b.city)).join(' · ')}</p></div>
  </div>${foot(4)}</section>`;
const hood = () => `<section class="page hood">
  <div class="kick">11 · UNDER THE HOOD</div><h2>Secure, fast and dependable</h2>
  <p class="sub">What keeps the platform safe and quick, and what it is built on.</p>
  <div class="hood-grid">${underTheHood.map(([t, list]) => `<div class="hcol"><h3>${t}</h3><ul>${list.map((x) => `<li>${esc(x)}</li>`).join('')}</ul></div>`).join('')}</div>
  ${foot(hoodPage)}</section>`;
const closing = () => `<section class="page closing">
  <div class="kick on-dark">THANK YOU</div>
  <h1>Built for the<br><em>long road.</em></h1>
  <p>BAAZ Logistics · ${esc(facts.company.phone)} · ${esc(facts.company.email)}<br>${esc(facts.company.address)}</p>
  <div class="logo small">BAAZ<span></span></div>
</section>`;

pages.push(cover(), contents(), whoUses(), overview());
pageNo = 4;
for (const ch of chapters) { pages.push(divider(ch)); for (const p of ch.pages) pages.push(featurePage(ch, p)); }
pageNo++; pages.push(hood()); pages.push(closing());

const css = fs.readFileSync(DIR + 'brochure.css', 'utf8');
const html = `<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>BAAZ Logistics · Platform Brochure</title><style>${css}</style></head><body>${pages.filter(Boolean).join('\n')}</body></html>`;
fs.writeFileSync(DIR + 'BAAZ-Platform-Brochure.html', html);
// page map for previews: id -> page number
const map = {}; let k = 0; for (const pg of pages.filter(Boolean)) { k++; const m = pg.match(/shots\/([a-z0-9-]+)\.png/); if (m && !pg.includes('class="page cover"')) map[m[1]] = k; }
fs.writeFileSync(DIR + 'shots/pagemap.json', JSON.stringify(map));
console.log('pages', pages.filter(Boolean).length);
