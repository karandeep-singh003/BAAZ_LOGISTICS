"""Make website images (WebP, 3 widths) from BAAZ Blender renders and any photos in assets/stock.

Usage (from the project root):
    python3 tools/web_images.py

Writes baaz-platform/public/images/site/<name>-{640,1024,1600}.webp. The <name> is what the
database / Blade views refer to (e.g. image = "fleet-front"). To use a stock photo instead of a
render, put it in assets/stock/<anything>/<name>.jpg: a stock file with the same name wins.
"""
from pathlib import Path
from PIL import Image, ImageEnhance

ROOT = Path(__file__).resolve().parent.parent
OUT = ROOT / 'baaz-platform/public/images/site'
WIDTHS = (640, 1024, 1600)

# name -> (source render, crop box as fractions (l, t, r, b) or None)
RENDERS = {
    'hero-poster': ('cinematic/step4/final_warm/0001.png', None),
    'fleet-front': ('cinematic/step3/step3_truck_front_final_1432.png', (0.0, 0.05, 1.0, 0.95)),
    'fleet-side': ('cinematic/step3/step3_truck_side_final_1455.png', (0.0, 0.08, 1.0, 0.92)),
    'fleet-rear': ('cinematic/step3/step3_truck_rear_final_1432.png', (0.0, 0.05, 1.0, 0.95)),
    'fleet-cab': ('cinematic/step3/step3_truck_cab_final_1421.png', None),
    'fleet-wheel': ('cinematic/step3/step3_truck_wheel_final_1455.png', None),
    'yard-docks': ('cinematic/step4/final_warm/0300.png', (0.08, 0.12, 1.0, 0.86)),
    'yard-empty': ('cinematic/step2/step2_detail_empty_final_1402.png', (0.05, 0.1, 1.0, 0.85)),
    'gate-barrier': ('cinematic/step4/final_warm/0200.png', (0.0, 0.08, 1.0, 0.9)),
    'road-truck': ('cinematic/step4/final_warm/0170.png', (0.0, 0.1, 1.0, 0.9)),
    'road-dawn': ('cinematic/step4/final_warm/0060.png', None),
    'gate-real': ('cinematic/step2/step2_detail_real-gate_final_1500_graded.png', None),
}


def save(im: Image.Image, name: str) -> None:
    OUT.mkdir(parents=True, exist_ok=True)
    for w in WIDTHS:
        h = round(im.height * w / im.width)
        im.resize((w, h), Image.LANCZOS).save(OUT / f'{name}-{w}.webp', 'WEBP', quality=78, method=6)


def main() -> None:
    stock = {p.stem: p for p in (ROOT / 'assets/stock').rglob('*') if p.suffix.lower() in {'.jpg', '.jpeg', '.png', '.webp'}}
    for name, (src, crop) in RENDERS.items():
        path = stock.get(name) or ROOT / src
        im = Image.open(path).convert('RGB')
        if crop and path == ROOT / src:
            l, t, r, b = crop
            im = im.crop((int(l * im.width), int(t * im.height), int(r * im.width), int(b * im.height)))
        if 'step3' in str(path):  # studio renders are a touch flat next to the graded scene
            im = ImageEnhance.Contrast(im).enhance(1.06)
        save(im, name)
        print('ok', name, '<-', path.relative_to(ROOT))
    for name, path in stock.items():  # extra stock photos with new names
        if name not in RENDERS:
            save(Image.open(path).convert('RGB'), name)
            print('ok', name, '<- stock')
    credits = ROOT / 'assets/stock/unsplash/credits.json'
    if credits.exists():  # shown on /photo-credits
        (OUT / 'credits.json').write_text(credits.read_text())


if __name__ == '__main__':
    main()
