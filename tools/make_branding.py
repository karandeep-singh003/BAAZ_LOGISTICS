"""Container side branding decal for the Cycles renders.

Reads BRAND (name / sub / containerAddress / letteringColor) from src/config/content.ts and draws the
lettering in Archivo Black (the website font, OFL) on a transparent PNG that the container side
walls use as a decal (it follows the corrugation because it is projected in the shader).

    python3 tools/make_branding.py          ->  cinematic/data/branding_side.png

The PNG covers the side wall area between the rails: WALL_W x WALL_H metres (see truck_model.py).
"""
import os, re
from PIL import Image, ImageDraw, ImageFont

ROOT = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..'))
WALL_W, WALL_H = 11.6, 2.3            # metres covered by the image (must match truck_model.py)
PX_PER_M = 360
src = open(os.path.join(ROOT, 'src', 'config', 'content.ts'), encoding='utf-8').read()
brand = src[src.index('export const BRAND'):src.index('};', src.index('export const BRAND'))]
def field(k):
    return re.search(k + r":\s*'([^']*)'", brand).group(1)
name, sub, address, colour = field('name'), field('sub'), field('containerAddress'), field('letteringColor')
rgb = tuple(int(colour[i:i + 2], 16) for i in (1, 3, 5))

W, H = int(WALL_W * PX_PER_M), int(WALL_H * PX_PER_M)
img = Image.new('RGBA', (W, H), (0, 0, 0, 0))
d = ImageDraw.Draw(img)
font_path = os.path.join(ROOT, 'src', 'assets', 'fonts', 'ArchivoBlack-Regular.ttf')

def fit(text, height_m, tracking=0.0):
    """Font size so the capital height is height_m metres."""
    size = int(height_m * PX_PER_M / 0.72)
    return ImageFont.truetype(font_path, size), tracking

def draw_centered(text, font, cy, tracking_m=0.0):
    track = tracking_m * PX_PER_M
    widths = [d.textlength(ch, font=font) for ch in text]
    total = sum(widths) + track * (len(text) - 1)
    x = (W - total) / 2
    asc, desc = font.getmetrics()
    for ch, w in zip(text, widths):
        d.text((x, cy), ch, font=font, fill=(*rgb, 255), anchor='lm')
        x += w + track

f_name, _ = fit(name, 1.15)
f_sub, _ = fit(sub, 0.28)
f_addr, _ = fit(address, 0.11)
draw_centered(name, f_name, H * 0.40, 0.06)
draw_centered(sub, f_sub, H * 0.735, 0.16)
draw_centered(address, f_addr, H * 0.895, 0.02)
out = os.path.join(ROOT, 'cinematic', 'data', 'branding_side.png')
img.save(out)
print('branding', name, '/', sub, '/', address, '->', out, img.size)
