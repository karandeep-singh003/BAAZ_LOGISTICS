"""Find and download Unsplash photos through the official API (key: UNSPLASH_ACCESS_KEY in baaz-platform/.env).

  python3 tools/fetch_unsplash.py search            # 6 candidates per slot -> .devtools/unsplash_review (+ contact sheets)
  python3 tools/fetch_unsplash.py pick name=3 ...   # download the chosen candidate per slot at full size
                                                    # -> assets/stock/unsplash/<name>.jpg + credits.json
Then run: python3 tools/web_images.py  (makes the WebP sizes the site uses).

Licence: Unsplash License (free for commercial use, no permission or credit needed). Photos are self-hosted.
Each pick triggers the API's download endpoint; credits.json is kept as an internal licence record only.
"""
import json, sys, urllib.parse, urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
REVIEW = ROOT / '.devtools/unsplash_review'
OUT = ROOT / 'assets/stock/unsplash'
CREDITS = OUT / 'credits.json'

SLOTS = {
    'svc-express': 'cargo airplane loading freight',
    'svc-warehousing': 'warehouse interior racks forklift',
    'svc-cold-chain': 'refrigerated truck reefer',
    'svc-forwarding': 'container ship port cranes',
    'svc-customs': 'shipping containers port terminal',
    'svc-ptl': 'workers loading boxes truck',
    'ind-pharma': 'pharmaceutical medicine boxes warehouse',
    'ind-fmcg': 'supermarket shelves products aisle',
    'ind-ecommerce': 'parcels packages sorting warehouse',
    'ind-auto': 'car factory assembly line robots',
    'careers-driver': 'truck driver cab india',
    'esg-solar': 'solar panels warehouse roof',
    'esg-ev': 'electric delivery van charging',
    'about-ops': 'operations center monitors team',
}


def key():
    for line in (ROOT / 'baaz-platform/.env').read_text().splitlines():
        if line.startswith('UNSPLASH_ACCESS_KEY='):
            return line.split('=', 1)[1].strip()
    sys.exit('UNSPLASH_ACCESS_KEY missing in baaz-platform/.env')


def api(path, params=None):
    url = 'https://api.unsplash.com' + path + ('?' + urllib.parse.urlencode(params) if params else '')
    req = urllib.request.Request(url, headers={'Authorization': 'Client-ID ' + key(), 'Accept-Version': 'v1'})
    with urllib.request.urlopen(req, timeout=30) as r:
        return json.loads(r.read())


def fetch(url, dest):
    with urllib.request.urlopen(url, timeout=60) as r:
        dest.write_bytes(r.read())


def search(only=None):
    from PIL import Image, ImageDraw
    REVIEW.mkdir(parents=True, exist_ok=True)
    meta = json.loads((REVIEW / 'meta.json').read_text()) if only and (REVIEW / 'meta.json').exists() else {}
    for name, query in SLOTS.items():
        if only and name not in only:
            continue
        res = api('/search/photos', {'query': query, 'per_page': 6, 'orientation': 'landscape', 'content_filter': 'high'})
        meta[name] = []
        for i, p in enumerate(res['results']):
            fetch(p['urls']['raw'] + '&w=480&q=70&fm=jpg', REVIEW / f'{name}_{i}.jpg')
            meta[name].append({'id': p['id'], 'user': p['user']['name'], 'username': p['user']['username'], 'alt': p.get('alt_description'),
                               'raw': p['urls']['raw'], 'download_location': p['links']['download_location'], 'html': p['links']['html']})
        print(name, len(meta[name]), 'candidates')
    (REVIEW / 'meta.json').write_text(json.dumps(meta, indent=2))
    names = list(SLOTS)
    for s in range(0, len(names), 4):
        rows = names[s:s + 4]
        sheet = Image.new('RGB', (6 * 240, len(rows) * 175), 'white')
        d = ImageDraw.Draw(sheet)
        for r, name in enumerate(rows):
            for i in range(len(meta[name])):
                im = Image.open(REVIEW / f'{name}_{i}.jpg').convert('RGB')
                im.thumbnail((236, 150))
                sheet.paste(im, (i * 240, r * 175 + 22))
                d.text((i * 240 + 4, r * 175 + 4), f'{name} #{i}', fill='black')
        sheet.save(REVIEW / f'sheet_{s // 4}.jpg', quality=85)
    print('contact sheets in', REVIEW)


def pick(choices):
    meta = json.loads((REVIEW / 'meta.json').read_text())
    OUT.mkdir(parents=True, exist_ok=True)
    credits = json.loads(CREDITS.read_text()) if CREDITS.exists() else {}
    for c in choices:
        name, idx = c.split('=')
        p = meta[name][int(idx)]
        fetch(p['raw'] + '&w=2000&q=82&fm=jpg&fit=max', OUT / f'{name}.jpg')
        dl = urllib.request.Request(p['download_location'], headers={'Authorization': 'Client-ID ' + key()})
        urllib.request.urlopen(dl, timeout=30).read()  # required by the Unsplash API guidelines
        credits[name] = {'photographer': p['user'], 'profile': f"https://unsplash.com/@{p['username']}?utm_source=baaz_logistics&utm_medium=referral",
                         'photo': p['html'] + '?utm_source=baaz_logistics&utm_medium=referral', 'alt': p['alt'], 'licence': 'Unsplash License'}
        print('saved', name, 'by', p['user'])
    CREDITS.write_text(json.dumps(credits, indent=2, ensure_ascii=False))


if __name__ == '__main__':
    if len(sys.argv) > 1 and sys.argv[1] == 'pick':
        pick(sys.argv[2:])
    else:
        search(sys.argv[2:] or None)  # search [slot ...] re-runs only those slots
