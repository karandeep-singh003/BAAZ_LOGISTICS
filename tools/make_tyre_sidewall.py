"""Generic truck-tyre sidewall lettering (no real brand) used as a raised-letter bump map in the Cycles renders.

    python3 tools/make_tyre_sidewall.py   ->  cinematic/data/tyre_sidewall.png

The image wraps once around the sidewall: x = angle (0..360 deg), y = radius band (top = outer edge).
"""
import os
from PIL import Image, ImageDraw, ImageFont

ROOT = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..'))
W, H = 8192, 256
img = Image.new('L', (W, H), 0)
d = ImageDraw.Draw(img)
font_path = os.path.join(ROOT, 'src', 'assets', 'fonts', 'ArchivoBlack-Regular.ttf')
big = ImageFont.truetype(font_path, 150)
small = ImageFont.truetype(font_path, 62)

# two big legends opposite each other + small technical text between them (what real sidewalls carry)
items = [(0.02, 'RADIAL  TUBELESS', big), (0.30, '295/80 R22.5   152/148 M', small), (0.52, 'RADIAL  TUBELESS', big),
         (0.80, 'STEEL BELTED   LOAD RANGE H', small)]
for u, text, f in items:
    track = 10 if f is big else 6
    x = u * W
    for ch in text:
        d.text((x, H * (0.52 if f is big else 0.5)), ch, font=f, fill=255, anchor='lm')
        x += d.textlength(ch, font=f) + track
# thin concentric ribs at the band edges
d.rectangle((0, 6, W, 14), fill=200); d.rectangle((0, H - 14, W, H - 6), fill=200)
out = os.path.join(ROOT, 'cinematic', 'data', 'tyre_sidewall.png')
img.save(out)
print('sidewall ->', out, img.size)
