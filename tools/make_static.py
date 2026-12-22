#!/usr/bin/env python3
"""Build a light static copy of the BAAZ public website for Render (or any static host).

Run while the Laravel site is up (bash tools/run_site.sh):
    python3 tools/make_static.py [--out ~/Desktop/WEB_PROJECTS/baaz-static] [--site https://your-domain]

What it does
- saves every public page in all 5 languages (from sitemap.xml + legal and privacy pages) as path/index.html
- pre-renders tracking results and /t/<awb> pages for a set of demo AWBs
- copies only the assets the pages use (Vite build, site images, favicon) and a lighter film (re-encoded frames)
- adds baaz-static.js, which answers the quote/pincode tools in the browser and handles forms without a server
- writes render.yaml, robots.txt, sitemap.xml, 404.html and a README
"""
import argparse, json, os, re, shutil, sys, urllib.request, urllib.error
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
PUB = ROOT / 'baaz-platform/public'
DATA = ROOT / 'tools/.cache/static-data'
LOCAL = 'http://127.0.0.1:8000'
LANGS = ['', 'hi', 'pa', 'mr', 'gu']

ap = argparse.ArgumentParser()
ap.add_argument('--out', default=str(Path.home() / 'Desktop/WEB_PROJECTS/baaz-static'))
ap.add_argument('--site', default='https://baaz-logistics.onrender.com')
ap.add_argument('--lg-width', type=int, default=1600)
ap.add_argument('--lg-quality', type=int, default=62)
args = ap.parse_args()
OUT = Path(args.out).expanduser()

def get(path):
    try:
        with urllib.request.urlopen(LOCAL + path, timeout=60) as r:
            return r.status, r.read().decode('utf-8')
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode('utf-8', 'replace')

SAMPLE_AWB = None
SHIM = '<script src="/baaz-static.js"></script>'

def clean(html):
    html = html.replace(LOCAL, '').replace('http://localhost:8000', '').replace('http:\\/\\/127.0.0.1:8000', '')
    html = re.sub(r'<meta name="csrf-token"[^>]*>', '<meta name="csrf-token" content="static">', html)  # scripts read it; nothing is posted
    html = re.sub(r'<input type="hidden" name="_token"[^>]*>', '', html)
    head_js = SHIM + (f'<script>window.BAAZ_SAMPLE_AWB="{SAMPLE_AWB}";</script>' if SAMPLE_AWB else '')
    return html.replace('<head>', '<head>' + head_js, 1) if '<head>' in html else re.sub(r'(<head[^>]*>)', r'\1' + head_js, html, count=1)

def save(path, html):
    p = path.split('?')[0].strip('/')
    target = OUT / p / 'index.html' if p else OUT / 'index.html'
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_text(html, encoding='utf-8')

# ---------------------------------------------------------------- fresh output (keep a .git if the user already made a repo)
if OUT.exists():
    for c in OUT.iterdir():
        if c.name != '.git':
            shutil.rmtree(c) if c.is_dir() else c.unlink()
OUT.mkdir(parents=True, exist_ok=True)

status, sitemap = get('/sitemap.xml')
if status != 200:
    sys.exit('The local site is not running: start it with  bash tools/run_site.sh')
paths = [re.sub(r'^https?://[^/]+', '', u) or '/' for u in re.findall(r'<loc>([^<]+)</loc>', sitemap)]
for l in LANGS:
    pre = f'/{l}' if l else ''
    paths += [f'{pre}/legal/privacy', f'{pre}/legal/terms', f'{pre}/legal/cookies', f'{pre}/privacy-request']
paths = list(dict.fromkeys(paths))

awbs = json.loads((DATA / 'awbs.json').read_text())
_, track_page = get('/track')
awbs = [a for a in dict.fromkeys(re.findall(r'BZ\d{10}', track_page) + awbs) if a != 'BZ1234567890']  # skip the input placeholder
SAMPLE_AWB = awbs[0]

print(f'pages: {len(paths)} · demo AWBs: {len(awbs)}')
for i, p in enumerate(paths, 1):
    s, html = get(p)
    if s != 200:
        print('  skip', s, p); continue
    save(p, clean(html))
    if i % 50 == 0: print(f'  {i}/{len(paths)}')

# ---------------------------------------------------------------- tracking results (fragments) and short links
(OUT / 'track/r').mkdir(parents=True, exist_ok=True)
for l in LANGS:
    pre = f'/{l}' if l else ''
    for a in awbs:
        s, html = get(f'{pre}/track?numbers={a}')
        m = re.search(r'<article class="form-card.*?</article>', html, re.S)
        if m:
            (OUT / 'track/r' / f'{(l + "-") if l else ""}{a}.html').write_text(clean(m.group(0)).replace(SHIM, ''), encoding='utf-8')
for a in awbs:
    s, html = get(f'/t/{a}')
    if s == 200: save(f'/t/{a}', clean(html))

# ---------------------------------------------------------------- customer / team portals need the full platform
_, shell = get('/contact')
shell = clean(shell)
portal_main = '''<main id="main"><section class="page-hero compact"><div class="container"><span class="kicker on-dark">Customer portal</span>
<h1 class="mt-3 mb-3">Book, track and pay, in one place.</h1><p class="lead mb-0">The customer portal runs on the full BAAZ platform. This demo website shows the public site only.</p></div></section>
<section class="section"><div class="container"><div class="row g-4">
<div class="col-lg-5"><h2 class="h3">What business customers get</h2><ul class="check-list mt-3">
<li>Book shipments and get an AWB instantly</li><li>Track every shipment on a live journey map</li><li>Download PODs and GST invoices; pay online</li>
<li>E-way bills with expiry alerts</li><li>MIS reports in Excel or CSV</li><li>API keys for your ERP or store</li></ul>
<p class="mt-4">For a live demo of the portal, call <a href="tel:18002102229">1800 210 2229</a> or <a href="/contact">contact us</a>.</p></div>
<div class="col-lg-7 d-grid gap-3"><img class="ratio-photo shadow" src="/images/demo/portal-card.webp" alt="Shipment card in the customer portal" loading="lazy">
<img class="ratio-photo shadow" src="/images/demo/portal-dashboard.webp" alt="Customer portal dashboard" loading="lazy"></div></div></div></section></main>'''
portal = re.sub(r'<main.*?</main>', lambda _: portal_main, shell, count=1, flags=re.S)
for p in ['/portal', '/portal/login']:
    save(p, portal)

s, html = get('/this-page-does-not-exist')
(OUT / '404.html').write_text(clean(html), encoding='utf-8')

# ---------------------------------------------------------------- assets
shutil.copytree(PUB / 'build', OUT / 'build')
shutil.copytree(PUB / 'images', OUT / 'images')
shutil.copy(PUB / 'favicon.svg', OUT / 'favicon.svg')
(OUT / 'static-data').mkdir()
for f in ['pincodes.json', 'rates.json', 'vehicles.json']:
    shutil.copy(DATA / f, OUT / 'static-data' / f)
shutil.copy(ROOT / 'tools/static/baaz-static.js', OUT / 'baaz-static.js')

from PIL import Image
demo = OUT / 'images/demo'; demo.mkdir(parents=True)
for name in ['portal-card', 'portal-dashboard']:
    src = ROOT / f'brochure/shots/{name}.png'
    if src.exists():
        im = Image.open(src).convert('RGB'); im.thumbnail((1400, 1400)); im.save(demo / f'{name}.webp', 'WEBP', quality=78)

# film: small frames as they are, large frames re-encoded lighter
fr = OUT / 'frames'; (fr / 'sm').mkdir(parents=True); (fr / 'lg').mkdir()
shutil.copy(PUB / 'frames/manifest.json', fr / 'manifest.json')
for f in sorted((PUB / 'frames/sm').glob('*.webp')):
    shutil.copy(f, fr / 'sm' / f.name)
for f in sorted((PUB / 'frames/lg').glob('*.webp')):
    im = Image.open(f).convert('RGB')
    if im.width > args.lg_width:
        im = im.resize((args.lg_width, round(im.height * args.lg_width / im.width)), Image.LANCZOS)
    im.save(fr / 'lg' / f.name, 'WEBP', quality=args.lg_quality, method=6)

# ---------------------------------------------------------------- host files
site = args.site.rstrip('/')
(OUT / 'robots.txt').write_text(f'User-agent: *\nAllow: /\nDisallow: /track/r/\nSitemap: {site}/sitemap.xml\n')
locs = ''.join(f'<url><loc>{site}{p if p != "/" else "/"}</loc></url>\n' for p in paths)
(OUT / 'sitemap.xml').write_text(f'<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n{locs}</urlset>\n')
(OUT / 'render.yaml').write_text('''services:
  - type: web
    name: baaz-logistics
    runtime: static
    buildCommand: ""
    staticPublishPath: .
    pullRequestPreviewsEnabled: false
    headers:
      - path: /*
        name: X-Frame-Options
        value: SAMEORIGIN
      - path: /*
        name: X-Content-Type-Options
        value: nosniff
      - path: /*
        name: Referrer-Policy
        value: strict-origin-when-cross-origin
      - path: /build/*
        name: Cache-Control
        value: public, max-age=31536000, immutable
      - path: /frames/*
        name: Cache-Control
        value: public, max-age=2592000
      - path: /images/*
        name: Cache-Control
        value: public, max-age=2592000
''')
(OUT / '.gitignore').write_text('.DS_Store\n')
total = sum(f.stat().st_size for f in OUT.rglob('*') if f.is_file() and '.git' not in f.parts)
print(f'done: {OUT}  ({total / 1e6:.1f} MB, {sum(1 for _ in OUT.rglob("index.html"))} pages)')
